<?php
namespace App\Nova;

use App\Nova\Actions\ApproveWorkorder;
use App\Nova\Actions\RejectWorkorder;
use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\ChangeWorkorderStatus;
use App\Nova\Actions\PrintWorkorder;

use App\Nova\Actions\WorkorderExport;
use App\Nova\Actions\ResolveByZoneEngineer;
use App\Nova\Actions\EscalateToEngineerManager;
use App\Nova\Actions\RequestExternalParts;
use App\Nova\Actions\ConfirmByEngineerManager;
use App\Nova\Actions\RejectByEngineerManager;
use App\Nova\Actions\EngineerManagerResolve;
use App\Nova\Actions\ResumeFromHold;
use App\Nova\Actions\SubmitPartsQuotation;
use App\Nova\Actions\ApprovePartsQuotation;
use App\Nova\Actions\ApproveExternalParts;
use App\Nova\Actions\ConfirmWorkorder;
use App\Nova\Filters\Site;
use App\Nova\Filters\WorkorderStatusScope;
use App\Nova\Traits\HasWorkflowTimeline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use App\Nova\Needpart;
use App\Nova\Usedpart;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class CorrectiveWorkorder extends Resource
{
    use HasWorkflowTimeline;
    use Traits\HandoverVisibility;

    public static $model = \App\Models\Workorder::class;
    public static $title = 'id';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];
    public static $search = ['id', 'no'];

    public static function label()
    {
        return __('Corrective WO');
    }

    public static function singularLabel()
    {
        return __('Corrective Workorder');
    }

    public static function redirectedFrom()
    {
        return '/resources/corrective-workorders';
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $query = $query->where('type', 'Corrective');

        // Dashboard card drill-down (quick_status + zone/date), no-op when absent.
        \App\Support\DashboardFilters::applyDrilldown($query, $request);

        $user = $request->user();

        // An admin can deny this work-order type to ANY account, not just to
        // كبير المهندسين (Users → Actions → «إدارة الصلاحيات»). Unconfigured
        // accounts are unrestricted, so this is a no-op for almost everyone.
        if (! $user->canViewWorkorderType('Corrective')) {
            return $query->whereRaw('0 = 1');
        }

        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        // Handover: get IDs of users on leave who handed over to current user
        [$handoverUserIds, $handoverEngineerIds] = static::getHandoverIds($user);

        switch ($role) {
            case 'superadmin':
            case 'admin':
            case 'admin_sector':
            case 'admin_site':
                break;
            case 'engineer':
                if ($user->engineer) {
                    $query->where(function ($q) use ($user, $handoverEngineerIds) {
                        $q->where(function ($sub) use ($user) {
                            $sub->where('engineer_id', $user->engineer->id)
                                ->whereNotNull('approved_at_manager');
                        });
                        if ($handoverEngineerIds->isNotEmpty()) {
                            $q->orWhereIn('engineer_id', $handoverEngineerIds);
                        }
                    });
                    return $query;
                }
                return $query->whereRaw('0 = 1');
            case 'engineer_manager':
                // Sees every zone unless an admin narrowed them to some.
                return $query->inZonesOf($user)->inSectionOf($user);
            case 'user':
            case 'manager':
                // Own zone, plus any extra zones an admin granted (user_zones).
                $siteIds = $user->allowedSiteIds() ?: ($user->site ? [$user->site->id] : []);

                $query->where(function ($q) use ($user, $siteIds, $handoverUserIds) {
                    if ($siteIds) {
                        $q->whereHas('equipment', fn($eq) => $eq->whereIn('site_id', $siteIds));
                    } elseif ($dep = $user->department) {
                        $q->whereHas('equipment', fn($eq) => $eq->where('department_id', $dep->id));
                    }
                    if ($handoverUserIds->isNotEmpty()) {
                        $q->orWhereIn('user_id', $handoverUserIds);
                    }
                });

                // Inside the Central Lab the chain runs per section, not per site.
                return $query->inSectionOf($user);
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

    /**
     * A corrective request is opened by the department that owns the device —
     * never by an engineer.
     *
     * Central-Lab section users open corrective requests like everyone else;
     * what narrows them is the DEVICE list, not the resource — the Equipment
     * picker below runs through Equipment::scopeVisibleTo(), so a chemistry user
     * only ever sees chemistry devices.
     */
    public static function authorizedToCreate(Request $request)
    {
        return (bool) $request->user()?->canCreateWorkorderRequest();
    }

    private function isAdmin($request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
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

        foreach ($this->buildEngineerStages($wo) as $engineerStage) {
            $stages[] = $engineerStage;
        }

        $escalated = $this->engineerManagerInvolved($wo);

        if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved', 'Need Parts'])) {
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

        if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved', 'Need Parts'])) {
            $cResolved = (bool) $wo->central_engineer_resolved_at;
            $pRequested = (bool) $wo->external_parts_requested_at;
            $needParts = $wo->wo_status === 'Need Parts';
            $emAction = $cResolved ? __('Resolved') : ($needParts ? __('Needs Spare Parts') : ($pRequested ? __('Parts Requested') : '-'));
            $cResolvedByName = $wo->centralEngineerResolvedBy->name ?? ($wo->centralEngineer->name_en ?? ($wo->engineerManager->name ?? '-'));
            $stages[] = $this->makeStage(__('Engineer Manager'), $cResolved || $pRequested || $needParts, $emAction, $cResolvedByName, $cResolved ? $wo->central_engineer_resolved_at : ($pRequested ? $wo->external_parts_requested_at : null));
        }

        foreach ($this->buildHoldStages($wo) as $holdStage) {
            $stages[] = $holdStage;
        }

        if ($wo->external_parts_requested_at || in_array($wo->wo_status, ['External Parts Requested', 'Parts Under Review', 'Parts Approved'])) {
            $stages[] = $this->makeStage(__('Engineer Manager') . ' - ' . __('Parts Quotation'), (bool) $wo->parts_under_review_at, $wo->parts_under_review_at ? __('Submitted') : '-', $wo->engineerManager->name ?? '-', $wo->parts_under_review_at);
        }

        if ($wo->parts_under_review_at || in_array($wo->wo_status, ['Parts Under Review', 'Parts Approved', 'Parts Installed'])) {
            $stages[] = $this->makeStage(__('Admin Approval'), (bool) $wo->parts_approved_at, $wo->parts_approved_at ? __('Approved') : '-', $wo->approvedByAdmin->name ?? '-', $wo->parts_approved_at);
        }

        if ($wo->parts_approved_at || in_array($wo->wo_status, ['Parts Approved', 'Parts Installed'])) {
            $installed = (bool) $wo->parts_installed_at;
            $stages[] = $this->makeStage(
                __('Engineer Manager') . ' - ' . __('Parts Installation'),
                $installed,
                $installed ? __('Installed') : __('Awaiting parts arrival & installation'),
                $wo->partsInstalledBy->name ?? ($wo->engineerManager->name ?? '-'),
                $wo->parts_installed_at
            );
        }

        $closedByName = $wo->closedByUser->name ?? '-';
        $stages[] = $this->makeStage(__('Closure'), (bool) $wo->closed_at, $wo->closed_at ? __('Closed') : '-', $closedByName, $wo->closed_at);

        return $this->renderTimelineTable($stages);
    }

    protected function renderAvailableActionsHtml()
    {
        return '';
    }

    protected function hasActions()
    {
        $user = auth()->user();
        if (!$user) return false;
        
        $wo = $this->resource;
        if (!$wo || !$wo->id) return false;
        
        $isEngineer = $user->hasRole('engineer');
        $isAdmin = $user->hasRole('admin') || $user->hasRole('superadmin');
        $isManager = $user->hasRole('manager');
        $isEngineerManager = $user->hasRole('engineer_manager');
        $isConfirmed = $wo->confirmed_by_engineer_at !== null;
        $isAwaitingConfirmation = $wo->wo_status === 'Awaiting Confirmation';

        if ($isEngineer && $isAwaitingConfirmation && !$isConfirmed) return true;
        if ($isAdmin || $isManager || $isEngineerManager) return true;
        if ($isAdmin) return true;
        if ($isEngineer && $isConfirmed) {
            if ($wo->confirmed_by_engineer_at && $wo->confirmed_by_engineer_at->diffInHours(now()) >= 2) return true;
        }
        if ($isEngineerManager) return true;
        
        return false;
    }

    protected function renderActionButtonsHtml()
    {
        return $this->renderActionButtons();
    }

    public function fields(NovaRequest $request)
    {
        return [

            // ── INDEX COLUMNS ──
            ID::make(__('WO'), 'id')->sortable()->showOnPreview()->hideWhenCreating(),

            Text::make(__('Equip Code'), function () {
                return $this->resource->equipment->code ?? '-';
            })->onlyOnIndex()->sortable(),

            Text::make(__('Equip Name'), function () {
                return $this->resource->equipment->equipname->name_en ?? '-';
            })->onlyOnIndex()->sortable(),

            Text::make(__('Site'), function () {
                return $this->resource->equipment->site->name_en ?? '-';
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
                'Hold' => 'warning',
                'Escalated to Engineer Manager' => 'warning',
                'Escalated to Central' => 'warning',
                'External Parts Requested' => 'warning',
                'Parts Under Review' => 'warning',
                'Parts Approved' => 'info',
                'Parts Installed' => 'success',
                'Engineer Manager Resolved' => 'success',
                'Central Engineer Resolved' => 'success',
                'Complete' => 'success',
                'Closed' => 'success',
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

            Date::make(__('Work Date'), 'wo_date')->sortable()->onlyOnIndex()->filterable(),
            Date::make(__('Closed At'), 'closed_at')->sortable()->onlyOnIndex()->filterable(),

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
            Text::make(__('Type'), 'type')
                ->default('Corrective')
                ->withMeta(['extraAttributes' => ['readonly' => true]])
                ->fillUsing(fn($request, $model, $attribute) => $model->{$attribute} = 'Corrective')
                ->hideFromIndex()
                ->hideFromDetail(),

            DateTime::make(__('Work Date'), 'wo_date')
                ->hideFromIndex()->required()->filterable()->default(now())->showOnPreview(),

            Select::make(__('Equipment'), 'equipment_id')
                ->nullable()->hideFromIndex()
                ->options(function () {
                    $user = auth()->user();
                    $query = \App\Models\Equipment::with(['equipname', 'site', 'building', 'floor', 'department'])
                        ->visibleTo($user);
                    if ($user->hasRole('user') || $user->hasRole('manager') || $user->hasRole('engineer')) {
                        if ($site = $user->site) {
                            $query->where('site_id', $site->id);
                        }
                    }
                    return $query->get()->map(function ($eq) {
                        return [
                            'label' => $eq->code . ' - ' . ($eq->equipname->name_en ?? ''),
                            'value' => $eq->id
                        ];
                    })->toArray();
                })
                ->rules('required', function ($attribute, $value, $fail) {
                    if (
                        $value && \App\Models\Workorder::where('equipment_id', $value)
                            ->where('type', 'Corrective')
                            ->whereNotIn('wo_status', ['Closed', 'Complete'])
                            ->exists()
                    ) {
                        $fail(__('This equipment already has an open corrective workorder.'));
                    }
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
                    ->rules('required')->alwaysShow()->showOnPreview(),

                Text::make(__('User Attachment'), function () {
                    if ($this->resource->user_attachment) {
                        return '<a href="' . asset('storage/' . $this->resource->user_attachment) . '" target="_blank" class="text-blue-500 hover:underline">' . __('Download Current File') . '</a>';
                    }
                    return '-';
                })->asHtml()->onlyOnDetail(),

                // File upload removed - use main Workorder resource
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — STATUS & ENGINEER (Show only after engineer action)
            // ══════════════════════════════════════
            new Panel(__('Status & Engineer'), [
                Select::make(__('Workorder Status'), 'wo_status')->options([
                    'New' => __('New'),
                    'Awaiting Confirmation' => __('Awaiting Confirmation'),
                    'In Process' => __('In Process'),
                    'Need Parts' => __('Need Parts'),
                    'Waiting Parts' => __('Waiting Parts'),
                    'Hold' => __('Hold'),
                    'Escalated to Engineer Manager' => __('Escalated to Engineer Manager'),
                    'Complete' => __('Complete'),
                    'Closed' => __('Closed'),
                ])->hideFromIndex()->hideWhenCreating()->filterable()
                    ->canSee(fn($request) => 
                        ($this->isAdmin($request) || $request->user()->hasRole('engineer'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)
                    ->nullable()->sortable()->filterable()
                    ->hideWhenCreating()->hideFromIndex()
                    ->readonly(fn($request) => !$this->isAdmin($request))
                    ->relatableQueryUsing(fn(NovaRequest $request, Builder $query) => $query->where('eng_status', true))
                    ->canSee(fn($request) => 
                        ($this->isAdmin($request) || $request->user()->hasRole('engineer'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                Textarea::make(__('Rejection / Hold Reason'), 'hold_reason')
                    ->onlyOnDetail()->alwaysShow()
                    ->canSee(fn($r) => !in_array($this->resource->wo_status, ['New', null])),

                Text::make(__('Engineer Comment'), 'engineer_comment')
                    ->onlyOnDetail()->canSee(fn($r) => !$this->isUserOrManager($r) && !in_array($this->resource->wo_status, ['New', null])),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — EXTERNAL PARTS
            // ══════════════════════════════════════
            new Panel(__('External Parts'), [
                Textarea::make(__('External Parts Request'), 'external_parts_request')
                    ->onlyOnDetail()->alwaysShow()
                    ->canSee(fn($r) => !$this->isUserOrManager($r)),

                Text::make(__('Engineer Manager'), function () {
                    return $this->resource->engineerManager->name ?? '-';
                })->onlyOnDetail()
                    ->canSee(fn($r) => !$this->isUserOrManager($r)),

                Textarea::make(__('Parts Quotation'), 'parts_quotation')
                    ->onlyOnDetail()->alwaysShow()
                    ->canSee(fn($r) => $this->isAdmin($r) || $request->user()->hasRole('engineer_manager')),

                // File::make(__('Admin Approval Document'), 'admin_approval_document')
                //     ->disk('public')->path('workorder-documents')
                //     ->onlyOnDetail()
                //     ->canSee(fn($r) => $this->isAdmin($r)),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — REPORT TEMPLATES
            // ══════════════════════════════════════
            new Panel(__('Report Templates'), [
                Text::make(__('Available Templates'), function () {
                    $templates = \App\Models\ReportTemplate::active()
                        ->forType($this->resource->type ?? 'Corrective')
                        ->get();
                    if ($templates->isEmpty()) {
                        return '<span style="color:#71717a">' . __('No templates available') . '</span>';
                    }
                    $html = '<div style="display:flex;flex-wrap:wrap;gap:10px;">';
                    foreach ($templates as $tpl) {
                        $url = asset('storage/' . $tpl->file_path);
                        $label = $tpl->name_ar ? ($tpl->name . ' / ' . $tpl->name_ar) : $tpl->name;
                        $html .= '<a href="' . $url . '" target="_blank" download style="display:inline-flex;align-items:center;gap:6px;background:#451a03;color:#fbbf24;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:600;">&#128196; ' . e($label) . '</a>';
                    }
                    $html .= '</div>';
                    return $html;
                })->asHtml()->onlyOnDetail()
                    ->canSee(fn($r) => !$this->isUserOrManager($r)),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — DOCUMENTS
            // ══════════════════════════════════════
            new Panel(__('Documents & Attachments'), [
                File::make(__('Work Order File'), 'wopdf')
                    ->disk('public')->path('workorders')->hideWhenCreating()->hideFromIndex(),

                File::make(__('Agent Work Order File'), 'agentpdf')
                    ->disk('public')->path('workorders')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => !$this->isUserOrManager($r)),

                File::make(__('Shipping Bill - بوليصة الشحن'), 'shipping_bill')
                    ->disk('public')->path('workorders/shipping-bills')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => !empty($this->resource->shipping_bill)),

                // Extra documents — attachable at any stage, closed included
                // (action «إضافة مستند / Add Document»).
                Text::make('مستندات إضافية / Additional documents', function () {
                    $docs = $this->resource->documents()->with('uploader:id,name')->latest()->get();
                    if ($docs->isEmpty()) {
                        return '<span style="color:#9ca3af">لا يوجد — أضف من قائمة الإجراءات «إضافة مستند» / none yet</span>';
                    }

                    return $docs->map(fn ($doc) => '<div style="margin-bottom:6px"><a class="link-default" target="_blank" href="'
                        . e(asset('storage/' . $doc->file)) . '">&#128206; ' . e($doc->title) . '</a>'
                        . ' <span style="color:#9ca3af;font-size:12px">— ' . e($doc->uploader?->name ?? '') . ' · '
                        . e($doc->created_at?->format('Y-m-d H:i')) . '</span></div>')->implode('');
                })->asHtml()->onlyOnDetail(),

                Text::make('حسم قيمة / Value deduction', function () {
                    if (! $this->resource->deduction_value) {
                        return '<span style="color:#9ca3af">—</span>';
                    }

                    return '<strong style="color:#ef4444">' . number_format((float) $this->resource->deduction_value, 2) . ' SAR</strong>'
                        . ($this->resource->deduction_reason ? ' — ' . e($this->resource->deduction_reason) : '');
                })->asHtml()->onlyOnDetail()
                    ->canSee(fn($r) => !$this->isUserOrManager($r)),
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
            HasMany::make(__('Usedparts'), 'usedparts', Usedpart::class),
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new WorkorderStatusScope(),
            new Site(),
        ];
    }

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    protected function getWorkorderActions(): array
    {
        return [
            (new PrintWorkorder),
            (new ConfirmWorkorder),
            (new ApproveWorkorder),
            (new RejectWorkorder),
            (new WorkorderExport)->withName('تصدير Excel / Export Excel'),
            (new WorkorderExport)->withWriterType(\Maatwebsite\Excel\Excel::CSV)->withFilename('workorders.csv')->withName('تصدير CSV / Export CSV'),
            (new \App\Nova\Actions\DownloadPdf)->withName('تصدير PDF / Export PDF'),
            (new ChangeWorkorderStatus),
            (new ChangeWorkorderEngineer),
            (new ResolveByZoneEngineer),
            (new EscalateToEngineerManager),
            (new RequestExternalParts),
            (new SubmitPartsQuotation),
            (new ApprovePartsQuotation),
            (new \App\Nova\Actions\ConfirmPartsInstalled),
            (new \App\Nova\Actions\CloseWorkorderRequest),
            (new \App\Nova\Actions\CloseByRequester),
            (new \App\Nova\Actions\AddWorkorderDocument),
            (new \App\Nova\Actions\SetWorkorderDeduction),
            (new ApproveExternalParts),
            (new ConfirmByEngineerManager),
            (new RejectByEngineerManager),
            (new EngineerManagerResolve),
            (new ResumeFromHold),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return $this->filteredActions($request, $this->getWorkorderActions());
    }
}
