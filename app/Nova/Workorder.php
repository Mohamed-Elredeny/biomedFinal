<?php
namespace App\Nova;

use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\ChangeWorkorderStatus;
use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\PrintWorkorder;
use App\Nova\Actions\PrintSparePartsRequest;
use App\Nova\Actions\ApproveWorkorder;
use App\Nova\Actions\RejectWorkorder;
use App\Nova\Actions\WorkorderExport;
use App\Nova\Actions\ResolveByZoneEngineer;
use App\Nova\Actions\EscalateToEngineerManager;
use App\Nova\Actions\ConfirmByEngineerManager;
use App\Nova\Actions\RejectByEngineerManager;
use App\Nova\Actions\EngineerManagerResolve;
use App\Nova\Actions\ResumeFromHold;
use App\Nova\Actions\ConfirmPpmMaintenance;
use App\Nova\Actions\ConfirmWorkorder;
use App\Nova\Actions\RequestExternalParts;
use App\Nova\Actions\SubmitPartsQuotation;
use App\Nova\Filters\Company;
use App\Nova\Filters\Equipname;
use App\Nova\Filters\Manufacturer;
use App\Nova\Filters\Site;
use App\Nova\Traits\HasWorkflowTimeline;
use Closure;
use EomPlus\NovaSignature\Signature;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\HasOne;
use Laravel\Nova\Fields\ID;
use App\Nova\Needpart;
use App\Nova\Usedpart;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class Workorder extends Resource
{
    use HasWorkflowTimeline;

    public static $model = \App\Models\Workorder::class;
    public static $title = 'id';

    public static function label()
    {
        return __('Workorders');
    }

    public static function singularLabel()
    {
        return __('Workorder');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();
        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
            case 'admin':
            case 'admin_sector':
            case 'admin_site':
                break;
            case 'engineer_manager':
                // Held to the admin's grants (types / sub-types / zones /
                // sections) — this generic list used to ignore them entirely.
                return $query->withinAccessOf($user);
            case 'engineer':
                if ($user->engineer) {
                    return $query->where('engineer_id', $user->engineer->id);
                }
                return $query->whereRaw('0 = 1');
            case 'user':
            case 'manager':
                if ($site = $user->site) {
                    return $query->where(function ($q) use ($site) {
                        $q->whereHas('equipment', fn($q2) => $q2->where('site_id', $site->id))
                          ->orWhere(function ($q2) use ($site) {
                              $q2->whereDoesntHave('equipment')
                                 ->whereHas('user', fn($q3) => $q3->where('site_id', $site->id));
                          });
                    });
                } elseif ($dep = $user->department) {
                    return $query->where(function ($q) use ($dep) {
                        $q->whereHas('equipment', fn($q2) => $q2->where('department_id', $dep->id))
                          ->orWhere(function ($q2) use ($dep) {
                              $q2->whereDoesntHave('equipment')
                                 ->whereHas('user', fn($q3) => $q3->where('department_id', $dep->id));
                          });
                    });
                }
                break;
        }

        return $query;
    }

    public static function redirectAfterCreate(NovaRequest $request, $resource)
    {
        return '/resources/' . static::uriKey();
    }

    public static function redirectAfterUpdate(NovaRequest $request, $resource)
    {
        return '/resources/' . static::uriKey();
    }

    private function isAdmin($request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
    }

    private function isAdminLike($request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin')
            || $request->user()->hasRole('admin_sector') || $request->user()->hasRole('admin_site');
    }

    private function isEngineer($request)
    {
        return $request->user()->hasRole('engineer') || $request->user()->hasRole('engineer_manager');
    }

    private function isUserOrManager($request)
    {
        return $request->user()->hasRole('user') || $request->user()->hasRole('manager');
    }

    protected function workflowTimelineHtml()
    {
        $wo = $this->resource;
        $stages = [];

        $stages[] = $this->makeStage(__('Request Created'), true, __('Created'), $wo->user->name ?? '-', $wo->created_at);

        $mDone = (bool) $wo->approved_at_manager;
        $mRejected = $wo->approval_status === 'Rejected';
        $stages[] = $this->makeStage(__('Manager Approval'), $mDone || $mRejected, $mRejected ? __('Rejected') : ($mDone ? __('Approved') : '-'), $wo->approvedByManager->name ?? '-', $wo->approved_at_manager, $mRejected ? 'rejected' : null);

        if ($mRejected && !$wo->engineer_id) {
            return $this->renderTimelineTable($stages);
        }

        // Central-Lab requests skip the engineer layer — one hand-off row instead.
        if ($this->routedStraightToEngineerManager($wo)) {
            $stages[] = $this->makeStage(__('Engineer Manager Assignment'), true, __('Assigned'), $wo->engineerManager->name ?? '-', $wo->assigned_to_engineer_manager_at);
        } elseif (in_array($wo->type, ['Corrective', 'Services', 'PPM'])) {
            $eAssigned = (bool) $wo->engineer_id;
            $assignedByName = $wo->assignedToEngineerBy->name ?? ($wo->engineer->name_en ?? '-');
            $stages[] = $this->makeStage(__('Engineer Assignment'), $eAssigned, $eAssigned ? __('Assigned') : '-', $assignedByName, $wo->assigned_to_engineer_at);
        }

        if ($wo->type === 'Corrective') {
            $zResolved = (bool) $wo->zone_engineer_resolved_at;
            $escalated = $this->engineerManagerInvolved($wo);
            $zoneByName = $zResolved
                ? ($wo->zoneEngineerResolvedBy->name ?? ($wo->engineer->name_en ?? '-'))
                : ($wo->escalatedToCentralBy->name ?? ($wo->engineer->name_en ?? '-'));
            if (! $this->routedStraightToEngineerManager($wo)) {
                $stages[] = $this->makeStage(__('Zone Engineer'), $zResolved || $escalated, $zResolved ? __('Resolved') : ($escalated ? __('Escalated') : '-'), $zoneByName, $zResolved ? $wo->zone_engineer_resolved_at : ($escalated ? $wo->escalated_to_central_at : null));
            }

            if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved'])) {
                $emConfirmed = (bool) $wo->confirmed_by_engineer_manager_at;
                $emRejected = $wo->approval_status === 'Rejected' && $wo->approved_at_engineer_manager && !$emConfirmed;
                $stages[] = $this->makeStage(
                    __('Engineer Manager Confirmation'),
                    $emConfirmed || $emRejected,
                    $emRejected ? __('Rejected') : ($emConfirmed ? __('Confirmed') : __('Pending')),
                    $wo->confirmedByEngineerManager?->name ?? ($wo->engineerManager?->name ?? '-'),
                    $emConfirmed ? $wo->confirmed_by_engineer_manager_at : ($emRejected ? $wo->approved_at_engineer_manager : null),
                    $emRejected ? 'rejected' : null
                );
            }

            if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved'])) {
                $cResolved = (bool) $wo->central_engineer_resolved_at;
                $pRequested = (bool) $wo->external_parts_requested_at;
                $cResolvedByName = $wo->centralEngineerResolvedBy->name ?? ($wo->centralEngineer->name_en ?? ($wo->engineerManager->name ?? '-'));
                $stages[] = $this->makeStage(__('Engineer Manager'), $cResolved || $pRequested, $cResolved ? __('Resolved') : ($pRequested ? __('Parts Requested') : '-'), $cResolvedByName, $cResolved ? $wo->central_engineer_resolved_at : ($pRequested ? $wo->external_parts_requested_at : null));
            }
        }

        if (in_array($wo->type, ['Services', 'PPM'])) {
            $started = (bool) $wo->wo_start;
            $stages[] = $this->makeStage(__('Engineer Work'), $started, $started ? __('In Progress') : '-', $wo->engineer->name_en ?? '-', $wo->wo_start);
        }

        if ($wo->type === 'Supply') {
            $inProcess = in_array($wo->wo_status, ['In Process', 'Complete', 'Closed']);
            $stages[] = $this->makeStage(__('Processing'), $inProcess, $inProcess ? __('In Progress') : '-', '-', $wo->wo_start);
        }

        if ($wo->external_parts_requested_at || in_array($wo->wo_status, ['External Parts Requested', 'Parts Under Review', 'Parts Approved'])) {
            $stages[] = $this->makeStage(__('Engineer Manager') . ' - ' . __('Parts Quotation'), (bool) $wo->parts_under_review_at, $wo->parts_under_review_at ? __('Submitted') : '-', $wo->engineerManager->name ?? '-', $wo->parts_under_review_at);
        }

        if ($wo->parts_under_review_at || in_array($wo->wo_status, ['Parts Under Review', 'Parts Approved'])) {
            $stages[] = $this->makeStage(__('Admin Approval'), (bool) $wo->parts_approved_at, $wo->parts_approved_at ? __('Approved') : '-', $wo->approvedByAdmin->name ?? '-', $wo->parts_approved_at);
        }

        foreach ($this->buildHoldStages($wo) as $holdStage) {
            $stages[] = $holdStage;
        }

        $stages[] = $this->makeStage(__('Closure'), (bool) $wo->closed_at, $wo->closed_at ? __('Closed') : '-', '-', $wo->closed_at);

        return $this->renderTimelineTable($stages);
    }

    public function fields(NovaRequest $request)
    {
        return [

            // ── INDEX COLUMNS ──
            ID::make(__('WO'), 'id')->hideWhenCreating()->sortable()->showOnPreview(),

            Date::make(__('Work Date'), 'wo_date')->sortable()->onlyOnIndex()->filterable(),
            Date::make(__('Closed At'), 'closed_at')->sortable()->onlyOnIndex()->filterable(),

            Text::make(__('Equip Code'), function () {
                return $this->resource->equipment->code ?? '-';
            })->onlyOnIndex()->sortable(),

            Text::make(__('Equip Name'), function () {
                return $this->resource->equipment ? ($this->resource->equipment->equipname->name_en ?? '-') : '-';
            })->onlyOnIndex()->sortable(),

            Text::make(__('Site'), function () {
                return $this->resource->equipment ? ($this->resource->equipment->site->name_en ?? '-') : '-';
            })->onlyOnIndex()->sortable(),

            Badge::make(__('Priority'), 'priority')->map([
                'Normal' => 'success',
                'Urgent' => 'danger',
            ])->onlyOnIndex()->sortable()->filterable(),

            Badge::make(__('Workorder Status'), 'wo_status')->map([
                'New' => 'info',
                'Awaiting Confirmation' => 'warning',
                'In Process' => 'info',
                'Need Parts' => 'warning',
                'Waiting Parts' => 'warning',
                'External Parts Requested' => 'warning',
                'Parts Under Review' => 'warning',
                'Parts Approved' => 'info',
                'Escalated to Engineer Manager' => 'warning',
                'Escalated to Central' => 'warning',
                'Hold' => 'warning',
                'Complete' => 'success',
                'Closed' => 'success',
                'Engineer Manager Resolved' => 'success',
                'Central Engineer Resolved' => 'success',
            ])->onlyOnIndex()->sortable()->filterable(),

            Text::make(__('Engineer'), function () {
                return $this->resource->engineer->name_en ?? '-';
            })->onlyOnIndex()->sortable(),

            Badge::make(__('Attachment'), function () {
                return $this->resource->user_attachment ? 'Yes' : 'No';
            })->map([
                        'Yes' => 'success',
                        'No' => 'warning',
                    ])->labels([
                        'Yes' => __('Yes'),
                        'No' => __('No'),
                    ])->onlyOnIndex(),

            Text::make(__('Complaint'), function () {
                $complain = $this->resource->complain ?? '';
                $plainText = trim(strip_tags($complain));
                $words = array_filter(explode(' ', $plainText));
                $preview = implode(' ', array_slice($words, 0, 3));
                if (count($words) > 3)
                    $preview .= '...';
                $full = e($plainText);
                return '<span title="' . $full . '" style="cursor:help">' . e($preview) . '</span>';
            })->onlyOnIndex()->asHtml(),

            Badge::make(__('Approval'), 'approval_status')->map([
                'Pending' => 'warning',
                'Manager Approved' => 'info',
                'Engineer Manager Approved' => 'info',
                'Admin Approved' => 'success',
                'Rejected' => 'danger',
            ])->onlyOnIndex()->sortable()->filterable(),

            Text::make(__('Current Stage'), function () {
                return '<span style="font-weight:600;color:#fbbf24">' . $this->getCurrentStageLabel() . '</span>';
            })->asHtml()->onlyOnIndex(),

            // ── CREATE FORM FIELDS ──
            DateTime::make(__('Work Date'), 'wo_date')->hideFromIndex()->required()->filterable()->default(now())->showOnPreview(),

            Select::make(__('Type'), 'type')->options([
                'Corrective' => __('Corrective'),
                'PPM' => __('PPM'),
                'Supply' => __('Supply'),
                'Services' => __('Services'),
            ])->rules('required')->sortable()->filterable()
                ->readonly(fn() => $this->resource->id ? true : false)
                ->canSee(fn($r) => !$this->isUserOrManager($r)),

            Select::make(__('Type'), 'type')->options([
                'Corrective' => __('Corrective'),
                'Supply' => __('Supply'),
                'Services' => __('Services'),
            ])->rules('required')
                ->canSee(fn($r) => $this->isUserOrManager($r)),

            Select::make(__('Equipment'), 'equipment_id')
                ->nullable()->hideFromIndex()->searchable()
                ->canSee(fn($r) => $this->isAdmin($r))
                ->options(function () {
                    return \App\Models\Equipment::with('equipname')->get()->map(function ($eq) {
                        return [
                            'label' => $eq->code . ' - ' . ($eq->equipname->name_en ?? ''),
                            'value' => $eq->id
                        ];
                    })->toArray();
                }),

            Select::make(__('Equipment'), 'equipment_id')
                ->nullable()->hideFromIndex()->searchable()
                ->canSee(fn($r) => $this->isUserOrManager($r) || $r->user()->hasRole('engineer'))
                ->options(function () {
                    $user = auth()->user();
                    $query = \App\Models\Equipment::with(['equipname', 'site']);
                    if ($user->site) {
                        $query->where('site_id', $user->site->id);
                    }
                    return $query->get()->map(function ($eq) {
                        return [
                            'label' => $eq->code . ' - ' . ($eq->equipname->name_en ?? ''),
                            'value' => $eq->id
                        ];
                    })->toArray();
                }),

            // ══════════════════════════════════════
            // DETAIL VIEW — SUMMARY CARD
            // ══════════════════════════════════════
            new Panel(__('Request Summary'), [
                Text::make(' ', function () {
                    return $this->renderDetailSummary($this->buildSummaryInfo());
                })->asHtml()->onlyOnDetail(),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — WORKFLOW TIMELINE
            // ══════════════════════════════════════
            new Panel(__('Workflow Timeline'), [
                Text::make(' ', function () {
                    return $this->workflowTimelineHtml();
                })->asHtml()->onlyOnDetail(),
            ]),

            // Actions are now rendered inside the Workflow Timeline via renderActionButtons()

            // ══════════════════════════════════════
            // DETAIL VIEW — COMPLAINT DETAILS
            // ══════════════════════════════════════
            new Panel(__('Complaint Details'), [
                Select::make(__('Priority'), 'priority')->options([
                    'Normal' => __('Normal'),
                    'Urgent' => __('Urgent'),
                ])->withMeta(['value' => 'Normal'])->hideFromIndex()->filterable(),

                BelongsTo::make(__('User'), 'user', User::class)
                    ->hideFromIndex()->hideWhenCreating()->readonly(),

                Trix::make(__('Complain'), 'complain')
                    ->rules('required')->alwaysShow()->showOnPreview()->hideFromIndex(),

                Text::make(__('User Attachment'), function () {
                    if ($this->resource->user_attachment) {
                        return '<a href="' . asset('storage/' . $this->resource->user_attachment) . '" target="_blank" class="text-blue-500 hover:underline">' . __('Download') . '</a>';
                    }
                    return '-';
                })->asHtml()->onlyOnDetail(),

                Text::make(__('Upload New Attachment'), 'user_attachment')
                    ->hideFromIndex()
                    ->onlyOnForms()
                    ->help(__('Enter file path or upload via file manager')),

                // File::make(__('Maintenance Request'), 'mreqpdf')->path('workorders')->hideFromIndex(),

                Select::make(__('Resolution Type'), 'resolution_type')
                    ->options([
                        'resolve' => __('Resolve Locally'),
                        'transfer_central_lab' => __('Transfer to Engineer Manager'),
                        'repair' => __('Repair'),
                        'needs_spare_parts' => __('Needs Spare Parts'),
                        'reject' => __('Reject'),
                    ])
                    ->displayUsingLabels()
                    ->hideFromIndex()->hideWhenCreating()->nullable()
                    ->canSee(fn($r) => $this->isAdmin($r) || $r->user()->hasRole('engineer')),

                Text::make(__('Hold Reason'), function () {
                    return '';
                })->asHtml()->onlyOnDetail()->fillUsing(function ($request, $model) {
                    if ($request->has('hold_reason_text')) {
                        $model->hold_reason = $request->hold_reason_text;
                    }
                }),

                Text::make(__('Hold Reason'), function () {
                    $currentResolution = $this->resource->resolution_type ?? '';
                    $currentHoldReason = $this->resource->hold_reason ?? '';
                    
                    $style = ($currentResolution === 'needs_spare_parts') ? '' : 'display:none;';
                    
                    return '<div id="hold_reason_container" style="margin-top: 10px; ' . $style . '">
                        <label style="display: block; font-weight: 600; margin-bottom: 6px; color: var(--primary);">Hold Reason / سبب التعليق</label>
                        <textarea 
                            name="hold_reason_text" 
                            rows="3" 
                            style="width: 100%; padding: 10px; border: 1px solid #27272a; border-radius: 6px; background: #18181b; color: #e4e4e7;"
                            placeholder="اختر سبب التعليق..."
                        >' . e($currentHoldReason) . '</textarea>
                        <select 
                            id="hold_reason_select" 
                            name="hold_reason_select"
                            style="width: 100%; padding: 10px; margin-top: 8px; border: 1px solid #27272a; border-radius: 6px; background: #18181b; color: #e4e4e7;"
                        >
                            <option value="">-- اختر سبب التعليق --</option>
                            <option value="قطع غيار غير متوفرة" ' . ($currentHoldReason === 'قطع غيار غير متوفرة' ? 'selected' : '') . '>قطع غيار غير متوفرة</option>
                            <option value="انتظار تشخيص العطل من الوكيل المعتمد" ' . ($currentHoldReason === 'انتظار تشخيص العطل من الوكيل المعتمد' ? 'selected' : '') . '>انتظار تشخيص العطل من الوكيل المعتمد</option>
                            <option value="انتظار وصول قطعة الغيار" ' . ($currentHoldReason === 'انتظار وصول قطعة الغيار' ? 'selected' : '') . '>انتظار وصول قطعة الغيار</option>
                            <option value="الجهاز غير مشمول بعقد الصيانة" ' . ($currentHoldReason === 'الجهاز غير مشمول بعقد الصيانة' ? 'selected' : '') . '>الجهاز غير مشمول بعقد الصيانة</option>
                            <option value="الجهاز خارج الخدمة أو تالف" ' . ($currentHoldReason === 'الجهاز خارج الخدمة أو تالف' ? 'selected' : '') . '>الجهاز خارج الخدمة أو تالف</option>
                        </select>
                    </div>
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            var resolutionSelect = document.querySelector(\'[name="resolution_type"]\');
                            var holdContainer = document.getElementById("hold_reason_container");
                            
                            function toggleHoldReason() {
                                var value = resolutionSelect ? resolutionSelect.value : "' . $currentResolution . '";
                                if (holdContainer) {
                                    holdContainer.style.display = (value === "needs_spare_parts") ? "block" : "none";
                                }
                            }
                            
                            if (resolutionSelect) {
                                resolutionSelect.addEventListener("change", toggleHoldReason);
                            }
                            toggleHoldReason();
                        });
                    </script>';
                })->onlyOnDetail(),

                Text::make(__('Rejection Reason'), function () {
                    return '';
                })->asHtml()->onlyOnDetail()->fillUsing(function ($request, $model) {
                    if ($request->has('rejection_reason_text')) {
                        $model->rejection_reason_type = $request->rejection_reason_text;
                    }
                }),

                Text::make(__('Rejection Reason'), function () {
                    $currentResolution = $this->resource->resolution_type ?? '';
                    $currentRejectionReason = $this->resource->rejection_reason_type ?? '';
                    
                    $style = ($currentResolution === 'reject') ? '' : 'display:none;';
                    
                    return '<div id="rejection_reason_container" style="margin-top: 10px; ' . $style . '">
                        <label style="display: block; font-weight: 600; margin-bottom: 6px; color: var(--primary);">Rejection Reason / سبب الرفض</label>
                        <select 
                            id="rejection_reason_select" 
                            name="rejection_reason_text"
                            style="width: 100%; padding: 10px; border: 1px solid #27272a; border-radius: 6px; background: #18181b; color: #e4e4e7;"
                        >
                            <option value="">-- اختر سبب الرفض --</option>
                            <option value="outside_maintenance_contract" ' . ($currentRejectionReason === 'outside_maintenance_contract' ? 'selected' : '') . '>Outside maintenance contract</option>
                            <option value="no_spare_parts" ' . ($currentRejectionReason === 'no_spare_parts' ? 'selected' : '') . '>No spare parts available</option>
                            <option value="other" ' . ($currentRejectionReason === 'other' ? 'selected' : '') . '>Other</option>
                        </select>
                    </div>
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            var resolutionSelect = document.querySelector(\'[name="resolution_type"]\');
                            var rejectionContainer = document.getElementById("rejection_reason_container");
                            
                            function toggleRejectionReason() {
                                var value = resolutionSelect ? resolutionSelect.value : "' . $currentResolution . '";
                                if (rejectionContainer) {
                                    rejectionContainer.style.display = (value === "reject") ? "block" : "none";
                                }
                            }
                            
                            if (resolutionSelect) {
                                resolutionSelect.addEventListener("change", toggleRejectionReason);
                            }
                            toggleRejectionReason();
                        });
                    </script>';
                })->onlyOnDetail(),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — STATUS & ENGINEER (Show only after engineer action)
            // ══════════════════════════════════════
            new Panel(__('Status & Engineer'), [
                Select::make(__('Workorder Status'), 'wo_status')
                    ->options([
                        'New' => __('New'),
                        'Awaiting Confirmation' => __('Awaiting Confirmation'),
                        'In Process' => __('In Process'),
                        'Need Parts' => __('Need Parts'),
                        'Waiting Parts' => __('Waiting Parts'),
                        'External Parts Requested' => __('External Parts Requested'),
                        'Parts Under Review' => __('Parts Under Review'),
                        'Parts Approved' => __('Parts Approved'),
                        'Escalated to Engineer Manager' => __('Escalated to Engineer Manager'),
                        'Hold' => __('Hold'),
                        'Complete' => __('Complete'),
                        'Closed' => __('Closed'),
                    ])
                    ->hideFromIndex()->hideWhenCreating()->filterable()
                    ->canSee(fn($r) => 
                        ($this->isAdminLike($r) || $r->user()->hasRole('engineer'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                Select::make(__('Workorder Status'), 'wo_status')
                    ->options([
                        'New' => __('New'),
                        'Awaiting Confirmation' => __('Awaiting Confirmation'),
                        'In Process' => __('In Process'),
                        'Need Parts' => __('Need Parts'),
                        'Waiting Parts' => __('Waiting Parts'),
                        'External Parts Requested' => __('External Parts Requested'),
                        'Parts Under Review' => __('Parts Under Review'),
                        'Parts Approved' => __('Parts Approved'),
                        'Escalated to Engineer Manager' => __('Escalated to Engineer Manager'),
                        'Hold' => __('Hold'),
                        'Complete' => __('Complete'),
                    ])
                    ->hideFromIndex()->hideWhenCreating()->filterable()
                    ->canSee(fn($r) => 
                        $r->user()->hasRole('engineer') 
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)
                    ->nullable()->sortable()->filterable()
                    ->hideWhenCreating()->hideFromIndex()
                    ->readonly(fn($r) => !$this->isAdminLike($r))
                    ->relatableQueryUsing(fn(NovaRequest $request, Builder $query) => $query->where('eng_status', true))
                    ->canSee(fn($r) => 
                        ($this->isAdminLike($r) || $r->user()->hasRole('engineer'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                BelongsTo::make(__('EngGroup'), 'enggroup', Enggroup::class)
                    ->nullable()->hideFromIndex()->hideWhenCreating()
                    ->readonly(fn($r) => $this->isUserOrManager($r) || $r->user()->hasRole('engineer'))
                    ->canSee(fn($r) => 
                        ($this->isAdminLike($r) || $r->user()->hasRole('engineer'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — ZONE / CENTRAL ENGINEER
            // ══════════════════════════════════════
            new Panel(__('Zone / Engineer Manager'), [
                BelongsTo::make(__('Zone Engineer'), 'zoneEngineer', Engineer::class)
                    ->nullable()->hideFromIndex()->hideWhenCreating()
                    ->readonly(fn($r) => !$this->isAdmin($r))
                    ->relatableQueryUsing(fn(NovaRequest $request, Builder $query) => $query->where('eng_status', true)),

                BelongsTo::make(__('Engineer Manager'), 'centralEngineer', Engineer::class)
                    ->nullable()->hideFromIndex()->hideWhenCreating()
                    ->readonly(fn($r) => !$this->isAdmin($r))
                    ->relatableQueryUsing(fn(NovaRequest $request, Builder $query) => $query->where('eng_status', true)),

                Textarea::make(__('Engineer Comment'), 'engineer_comment')
                    ->hideFromIndex()->hideWhenCreating()->readonly()->alwaysShow(),

                Text::make(__('Engineer Report'), function () {
                    if ($this->resource->engineer_report_pdf && !str_starts_with($this->resource->engineer_report_pdf, 'C:')) {
                        return '<a href="' . asset('storage/' . $this->resource->engineer_report_pdf) . '" target="_blank" class="text-blue-500 hover:underline">' . __('Download') . '</a>';
                    }
                    return '-';
                })->asHtml()->onlyOnDetail(),

                // File::make(__('Upload Engineer Report'), 'engineer_report_pdf')
                //     ->disk('public')
                //     ->path('workorders')
                //     ->hideFromIndex()
                //     ->onlyOnForms()
                //     ->help(__('Upload engineer report (PDF)')),

                DateTime::make(__('Escalated to Engineer Manager At'), 'escalated_to_central_at')->onlyOnDetail(),
                DateTime::make(__('Zone Engineer Resolved At'), 'zone_engineer_resolved_at')->onlyOnDetail(),
                DateTime::make(__('Engineer Manager Resolved At'), 'central_engineer_resolved_at')->onlyOnDetail(),
            ]),

            // ── RELATED DATA ──
            HasMany::make(__('Needed Part'), 'needparts', Needpart::class)
                ->canSee(fn($request) => in_array($this->resource->wo_status, [
                    'Need Parts', 
                    'Waiting Parts', 
                    'External Parts Requested', 
                    'Parts Under Review',
                    'Parts Approved'
                ])),

            new Panel(__('Needed Parts Files Signatures'), [
                // File::make(__('Maintenance Request Signed'), 'mreqsignedpdf')->path('workorders')->hideWhenCreating()->hideFromIndex(),
                // File::make(__('Qutaions'), 'qutationspdf')->path('workorders')->hideWhenCreating()->hideFromIndex(),

                Text::make(__('User Name'), 'req_name_user')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('user')),
                Date::make(__('Date'), 'req_date_user')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('user')),
                Signature::make(__('User Signature'), 'req_sign_user')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('user')),

                Text::make(__('Manager Name'), 'req_name_manager')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('manager')),
                Date::make(__('Date'), 'req_date_manager')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('manager')),
                Signature::make(__('Manager Signature'), 'req_sign_manager')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('manager')),
            ]),

            new Panel(__('Used Parts'), [
                HasOne::make(__('Takepart'), 'takepart', Takepart::class)->hideWhenCreating(),
            ]),
            HasMany::make(__('Usedparts'), 'usedparts', Usedpart::class),

            new Panel(__('Used Supplies'), [
                HasOne::make(__('Takesupply'), 'takesupply', Takesupply::class)->hideWhenCreating(),
            ]),
            HasMany::make(__('Usedsupplies'), 'usedsupplies', Usedsupply::class),

            new Panel(__('Complete Work Signatures'), [
                Text::make(__('Engineer Name'), 'name_eng')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('engineer') || $this->isAdmin($r)),
                Date::make(__('Date'), 'date_eng')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('engineer') || $this->isAdmin($r)),
                Signature::make(__('Engineer Signature'), 'sign_engineer')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('engineer') || $this->isAdmin($r)),

                Text::make(__('User Name'), 'name_user')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('user')),
                Date::make(__('Date'), 'date_user')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('user')),
                Signature::make(__('User Signature'), 'sign_user')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('user')),

                Text::make(__('Manager Name'), 'name_manager')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('manager')),
                Date::make(__('Date'), 'date_manager')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('manager')),
                Signature::make(__('Manager Signature'), 'sign_manager')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => $r->user()->hasRole('manager')),
            ]),

            new Panel(__('Activity Logs'), [
                HasMany::make(__('Activity Logs'), 'activityLogs', ActivityLog::class),
            ]),
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new Site(),
            new Equipname(),
            new Manufacturer(),
            new Company(),
            new \App\Nova\Filters\DelayedWorkorder(),
        ];
    }

    public function lenses(NovaRequest $request)
    {
        return [
            new \App\Nova\Lenses\MyPpmThisMonth,
        ];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new PrintWorkorder),
            (new PrintSparePartsRequest),
            (new WorkorderExport),
            (new DownloadPdf),
            (new ConfirmWorkorder),
            (new ConfirmPpmMaintenance),
            (new ChangeWorkorderStatus),
            (new ChangeWorkorderEngineer),
            (new ApproveWorkorder),
            (new RejectWorkorder),
            (new ResolveByZoneEngineer),
            (new EscalateToEngineerManager),
            (new SubmitPartsQuotation),
            (new ConfirmByEngineerManager),
            (new RejectByEngineerManager),
            (new EngineerManagerResolve),
            (new ResumeFromHold),
        ];
    }
}
