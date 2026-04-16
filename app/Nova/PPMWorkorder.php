<?php
namespace App\Nova;

use App\Nova\Actions\ApproveWorkorder;
use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\ChangeWorkorderStatus;
use App\Nova\Actions\EngineerManagerResolve;
use App\Nova\Actions\EscalateToEngineerManager;
use App\Nova\Actions\PrintWorkorder;
use App\Nova\Actions\ResolveByZoneEngineer;
use App\Nova\Actions\WorkorderExport;
use App\Nova\Actions\SubmitPartsQuotation;
use App\Nova\Actions\ApprovePartsQuotation;
use App\Nova\Actions\ApproveExternalParts;
use App\Nova\Actions\ConfirmWorkorder;
use App\Nova\Actions\RequestExternalParts;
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

class PPMWorkorder extends Resource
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
        return __('PPM WO');
    }

    public static function singularLabel()
    {
        return __('PPM Workorder');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $query = $query->where('type', 'PPM');

        $user = $request->user();
        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
            case 'admin':
            case 'admin_sector':
            case 'admin_site':
                break;
            case 'engineer':
                // Zone Engineer - only for Corrective, not PPM
                return $query->whereRaw('0 = 1');
            case 'engineer_manager':
                // Engineer Manager - sees ALL sites but only allowed WO types
                if (!$user->canViewWorkorderType('PPM')) {
                    return $query->whereRaw('0 = 1');
                }
                // No site filter - sees all PPM WOs across all sites
                break;
            case 'user':
            case 'manager':
                [$hUserIds, ] = static::getHandoverIds($user);
                if ($site = $user->site) {
                    $siteId = $site->id;
                    return $query->where(function ($q) use ($user, $siteId, $hUserIds) {
                        $q->where('user_id', $user->id)
                            ->orWhere(function ($sub) use ($siteId) {
                                $sub->where('type', 'PPM')
                                    ->whereHas('equipment', fn($eq) => $eq->where('site_id', $siteId));
                            });
                        if ($hUserIds->isNotEmpty()) {
                            $q->orWhereIn('user_id', $hUserIds);
                        }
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

    public static function authorizedToCreate(Request $request)
    {
        return $request->user() && ($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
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

    protected function getResourceUri(): string
    {
        return 'p-p-m-workorders';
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

        $eAssigned = (bool) $wo->engineer_id;
        $stages[] = $this->makeStage(__('Engineer Assignment'), $eAssigned, $eAssigned ? __('Assigned') : '-', $wo->engineer->name_en ?? '-', $wo->assigned_to_engineer_at);

        $awaitingConfirm = $wo->wo_status === 'Awaiting Confirmation';
        $confirmed = (bool) $wo->confirmed_by_engineer_at;
        $stages[] = $this->makeStage(__('Engineer Confirmation'), $confirmed, $confirmed ? __('Confirmed') : ($awaitingConfirm ? __('Pending') : '-'), $wo->engineer->name_en ?? '-', $wo->confirmed_by_engineer_at);

        $zResolved = (bool) $wo->zone_engineer_resolved_at;
        $escalated = (bool) $wo->escalated_to_central_at;
        $stages[] = $this->makeStage(__('Zone Engineer'), $zResolved || $escalated, $zResolved ? __('Resolved') : ($escalated ? __('Escalated') : '-'), $wo->engineer->name_en ?? '-', $zResolved ? $wo->zone_engineer_resolved_at : ($escalated ? $wo->escalated_to_central_at : null));

        if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved', 'Need Parts'])) {
            $cResolved = (bool) $wo->central_engineer_resolved_at;
            $pRequested = (bool) $wo->external_parts_requested_at;
            $needParts = $wo->wo_status === 'Need Parts';
            $emAction = $cResolved ? __('Resolved') : ($needParts ? __('Needs Spare Parts') : ($pRequested ? __('Parts Requested') : '-'));
            $stages[] = $this->makeStage(__('Engineer Manager'), $cResolved || $pRequested || $needParts, $emAction, $wo->centralEngineer->name_en ?? ($wo->engineerManager->name ?? '-'), $cResolved ? $wo->central_engineer_resolved_at : ($pRequested ? $wo->external_parts_requested_at : null));
        }

        if (in_array($wo->wo_status, ['Need Parts', 'Waiting Parts', 'Hold']) && $wo->hold_reason) {
            $holdReasonLabels = [
                'awaiting_vendor_diagnosis' => __('Awaiting vendor diagnosis'),
                'awaiting_spare_part_arrival' => __('Awaiting spare parts arrival'),
            ];
            $holdDisplay = $holdReasonLabels[$wo->hold_reason] ?? $wo->hold_reason;
            $stages[] = $this->makeStage(__('Hold / Need Parts'), false, $holdDisplay, $wo->engineerManager->name ?? ($wo->engineer->name_en ?? '-'), null);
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

    protected function renderActionButtonsHtml()
    {
        return $this->renderActionButtons();
    }

    public function fields(NovaRequest $request)
    {
        return [

            // ── INDEX COLUMNS ──
            ID::make(__('WO'), 'id')->sortable()->showOnPreview()->hideWhenCreating(),

            Text::make(__('WO No'), 'no')->onlyOnIndex()->sortable(),

            Text::make(__('Equip Code'), function () {
                return $this->resource->equipment->code ?? '-';
            })->onlyOnIndex()->sortable(),

            Text::make(__('Equipment Name'), function () {
                return $this->resource->equipment->equipname->name_en ?? ($this->resource->equipment->name_en ?? '-');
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
                ->default('PPM')
                ->withMeta(['extraAttributes' => ['readonly' => true]])
                ->fillUsing(fn($request, $model, $attribute) => $model->{$attribute} = 'PPM')
                ->hideFromIndex()
                ->hideFromDetail(),

            DateTime::make(__('Work Date'), 'wo_date')
                ->hideFromIndex()->required()->filterable()->default(now())->showOnPreview(),

            Select::make(__('Equipment'), 'equipment_id')
                ->nullable()->hideFromIndex()->searchable()->rules('required')
                ->options(function () {
                    $user = auth()->user();
                    $query = \App\Models\Equipment::with(['equipname', 'site', 'building', 'floor', 'department']);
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

                File::make(__('Upload Attachment'), 'user_attachment')
                    ->disk('public')
                    ->path('workorders')
                    ->hideFromIndex()
                    ->onlyOnForms()
                    ->help(__('Upload new attachment (images, PDF, documents)')),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — STATUS & ENGINEER (Show only after engineer action)
            // ══════════════════════════════════════
            new Panel(__('Status & Engineer'), [
                Select::make(__('Workorder Status'), 'wo_status')->options([
                    'New' => __('New'),
                    'Awaiting Confirmation' => __('Awaiting Confirmation'),
                    'In Process' => __('In Process'),
                    'External Parts Requested' => __('External Parts Requested'),
                    'Parts Under Review' => __('Parts Under Review'),
                    'Parts Approved' => __('Parts Approved'),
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

                Text::make(__('WO No'), 'no')->onlyOnDetail()
                    ->canSee(fn($r) => !in_array($this->resource->wo_status, ['New', null])),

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

                File::make(__('Admin Approval Document'), 'admin_approval_document')
                    ->disk('public')->path('workorder-documents')
                    ->onlyOnDetail()
                    ->canSee(fn($r) => $this->isAdmin($r)),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — DOCUMENTS
            // ══════════════════════════════════════
            new Panel(__('Documents & Attachments'), [
                File::make(__('Work Order File'), 'wopdf')
                    ->path('workorders')->hideWhenCreating()->hideFromIndex(),

                File::make(__('Agent Work Order File'), 'agentpdf')
                    ->path('workorders')->hideWhenCreating()->hideFromIndex()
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
        return [];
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
            (new WorkorderExport),
            (new ChangeWorkorderStatus),
            (new ChangeWorkorderEngineer),
            (new ResolveByZoneEngineer),
            (new EscalateToEngineerManager),
            (new RequestExternalParts),
            (new SubmitPartsQuotation),
            (new ApprovePartsQuotation),
            (new \App\Nova\Actions\ConfirmPartsInstalled),
            (new \App\Nova\Actions\CloseWorkorderRequest),
            (new ApproveExternalParts),
            (new EngineerManagerResolve),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return $this->filteredActions($request, $this->getWorkorderActions());
    }
}
