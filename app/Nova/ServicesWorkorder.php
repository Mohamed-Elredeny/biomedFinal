<?php
namespace App\Nova;

use App\Nova\Actions\ApproveWorkorder;
use App\Nova\Actions\RejectWorkorder;
use App\Nova\Actions\ConfirmByEngineerManager;
use App\Nova\Actions\RejectByEngineerManager;
use App\Nova\Actions\EngineerManagerResolve;
use App\Nova\Actions\ResumeFromHold;
use App\Nova\Actions\EscalateToEngineerManager;
use App\Nova\Actions\PrintWorkorder;
use App\Nova\Actions\WorkorderExport;
use App\Nova\Actions\ConfirmWorkorder;
use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\ChangeWorkorderStatus;
use App\Nova\Actions\CloseWorkorderRequest;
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
use App\Nova\Usedpart;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class ServicesWorkorder extends Resource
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
        return __('IT Systems WO');
    }

    public static function singularLabel()
    {
        return __('IT Systems Workorder');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $query = $query->where('type', 'Services');

        // Dashboard card drill-down (quick_status + zone/date), no-op when absent.
        \App\Support\DashboardFilters::applyDrilldown($query, $request);

        $user = $request->user();

        // An admin can deny this work-order type to ANY account, not just to
        // كبير المهندسين (Users → Actions → «إدارة الصلاحيات»). Unconfigured
        // accounts are unrestricted, so this is a no-op for almost everyone.
        if (! $user->canViewWorkorderType('Services')) {
            return $query->whereRaw('0 = 1');
        }

        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
            case 'admin':
            case 'admin_sector':
            case 'admin_site':
                break;
            case 'engineer':
                // Zone Engineer - only sees assigned WOs after manager approval
                if ($user->engineer) {
                    return $query->where('engineer_id', $user->engineer->id)
                        ->whereNotNull('approved_at_manager');
                }
                return $query->whereRaw('0 = 1');
            case 'engineer_manager':
                // Sees every zone unless an admin narrowed them to some.
                return $query->inZonesOf($user)->inSectionOf($user);
            case 'user':
            case 'manager':
                [$hUserIds, ] = static::getHandoverIds($user);
                // Own zone, plus any extra zones an admin granted (user_zones).
                $siteIds = $user->allowedSiteIds() ?: ($user->site ? [$user->site->id] : []);
                if ($siteIds) {
                    return $query->where(function ($q) use ($user, $siteIds, $hUserIds) {
                        $q->where('user_id', $user->id)
                          ->orWhereHas('user', fn($u) => $u->whereIn('site_id', $siteIds))
                          ->orWhereHas('equipment', fn($eq) => $eq->whereIn('site_id', $siteIds));
                        if ($hUserIds->isNotEmpty()) {
                            $q->orWhereIn('user_id', $hUserIds);
                        }
                    })
                        // Inside the Central Lab the chain runs per section, not per site.
                        ->inSectionOf($user);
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

    /** Service requests are raised by the requesting side only (never engineers). */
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

    protected function buildSummaryInfo(): array
    {
        $wo = $this->resource;

        $duration = '-';
        if ($wo->wo_date && $wo->closed_at) {
            $d = (int) $wo->wo_date->diffInDays($wo->closed_at);
            $duration = $d . ' ' . __('days');
        } elseif ($wo->wo_date) {
            $d = (int) $wo->wo_date->diffInDays(now());
            $duration = '<span style="color:#f59e0b">' . $d . ' ' . __('days') . ' (' . __('Open') . ')</span>';
        }

        return [
            'wo_no' => $wo->id,
            'type' => $wo->type ?? '-',
            'status' => $wo->wo_status ?? 'New',
            'priority' => $wo->priority ?? 'Normal',
            'approval' => $wo->approval_status ?? 'Pending',
            'service_item' => $wo->service_item ?? '-',
            'eq_code' => $wo->equipment?->code ?? '-',
            'eq_name' => $wo->equipment?->equipname?->name_en ?? '-',
            'eq_site' => $wo->equipment?->site?->name_en ?? '-',
            'eq_dept' => $wo->equipment?->department?->name_en ?? '-',
            'user' => $wo->user?->name ?? '-',
            'date' => $wo->wo_date ? $wo->wo_date->format('Y-m-d H:i') : '-',
            'engineer' => $wo->engineer?->name_en ?? '-',
            'duration' => $duration,
        ];
    }

    protected function getResourceUri(): string
    {
        return 'services-workorders';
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
            $emAction = $cResolved ? __('Resolved') : '-';
            $cResolvedByName = $wo->centralEngineerResolvedBy->name ?? ($wo->centralEngineer->name_en ?? ($wo->engineerManager->name ?? '-'));
            $stages[] = $this->makeStage(__('Engineer Manager'), $cResolved, $emAction, $cResolvedByName, $cResolved ? $wo->central_engineer_resolved_at : null);
        }

        foreach ($this->buildHoldStages($wo) as $holdStage) {
            $stages[] = $holdStage;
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

            Text::make(__('Service Item'), function () {
                return $this->resource->service_item ?? '-';
            })->onlyOnIndex()->sortable(),

            Text::make(__('Equipment'), function () {
                $eq = $this->resource->equipment;
                return $eq ? ($eq->code . ' - ' . ($eq->equipname?->name_en ?? '')) : '-';
            })->onlyOnIndex()->sortable(),

            Badge::make(__('Priority'), 'priority')->map([
                'Normal' => 'success',
                'Urgent' => 'danger',
            ])->onlyOnIndex()->sortable()->filterable(),

            Badge::make(__('Workorder Status'), 'wo_status')->map([
                'New' => 'info',
                'Awaiting Confirmation' => 'warning',
                'In Process' => 'info',
                'Hold' => 'warning',
                'Escalated to Engineer Manager' => 'warning',
                'Engineer Manager Resolved' => 'success',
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
                ->default('Services')
                ->withMeta(['extraAttributes' => ['readonly' => true]])
                ->fillUsing(fn($request, $model, $attribute) => $model->{$attribute} = 'Services')
                ->hideFromIndex()
                ->hideFromDetail(),

            DateTime::make(__('Work Date'), 'wo_date')
                ->hideFromIndex()->required()->filterable()->default(now())->showOnPreview(),

            // Equipment — select with all items visible + search (before Service Item)
            Select::make(__('Equipment'), 'equipment_id')
                ->options(function () {
                    // Scoped to the request (requester's site + lab section),
                    // not to whoever opened the screen, so every role editing
                    // the same order is offered the same devices.
                    // See Equipment::scopeForWorkorderOf().
                    return \App\Models\Equipment::query()
                        ->forWorkorderOf($this->resource, auth()->user())
                        ->with('equipname:id,name_en')->orderBy('code')->get()
                        ->mapWithKeys(fn($eq) => [
                            $eq->id => $eq->code . ' - ' . ($eq->equipname?->name_en ?? ''),
                        ])->toArray();
                })
                ->searchable()
                ->rules('required')
                ->hideFromIndex()
                ->help(__('اختر الجهاز')),

            Select::make(__('Device Type'), 'device_type')
                ->options([
                    'Computer' => __('Computer - كمبيوتر'),
                    'Printer' => __('Printer - طابعة'),
                    'Scanner' => __('Scanner - ماسح ضوئي'),
                    'Barcode' => __('Barcode - باركود'),
                    'Cable' => __('Cable - كيبل'),
                    'Screen' => __('Screen - شاشة'),
                    'Other' => __('Other - أخرى'),
                ])
                ->rules('required')
                ->hideFromIndex()
                ->help(__('اختر نوع الجهاز')),

            Text::make(__('Device Type (Other)'), 'device_type_text')
                ->rules('required_if:device_type,Other', 'max:255')
                ->help(__('اكتب نوع الجهاز'))
                ->hideFromIndex()
                ->hide()
                ->dependsOn(['device_type'], function (Text $field, NovaRequest $request, $formData) {
                    if (($formData->device_type ?? null) === 'Other') {
                        $field->show();
                    }
                }),

            Select::make(__('Service Item'), 'service_item')
                ->options([
                    'Motherboard' => __('Motherboard - لوحة أم'),
                    'RAM' => __('RAM - ذاكرة عشوائية'),
                    'Power Supply' => __('Power Supply - مزود طاقة'),
                    'Hard Disk' => __('Hard Disk - قرص صلب'),
                    'Processor' => __('Processor - معالج'),
                    'Battery' => __('Battery - بطارية'),
                    'Print Head' => __('Print Head - رأس الطباعة'),
                    'Drum Unit' => __('Drum Unit - وحدة الأسطوانة'),
                    'Fuser Assembly' => __('Fuser Assembly - وحدة الصهر'),
                    'Roller System (Pickup/Feed)' => __('Roller System (Pickup/Feed) - نظام البكرات'),
                    'Transfer Belt/Roller' => __('Transfer Belt/Roller - حزام/بكرة النقل'),
                    'Main Board' => __('Main Board - اللوحة الرئيسية'),
                    'Power Supply Unit' => __('Power Supply Unit - وحدة الطاقة'),
                ])
                ->searchable()
                ->rules('required')
                ->hideFromIndex()
                ->help(__('اختر نوع القطعة المطلوب صيانتها')),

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

                // File upload disabled
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — STATUS & ENGINEER (Show only after engineer action)
            // ══════════════════════════════════════
            new Panel(__('Status & Engineer'), [
                Select::make(__('Workorder Status'), 'wo_status')->options([
                    'New' => __('New'),
                    'Awaiting Confirmation' => __('Awaiting Confirmation'),
                    'In Process' => __('In Process'),
                    'Hold' => __('Hold'),
                    'Escalated to Engineer Manager' => __('Escalated to Engineer Manager'),
                    'Complete' => __('Complete'),
                    'Closed' => __('Closed'),
                ])->hideFromIndex()->hideWhenCreating()->filterable()
                    ->canSee(fn($request) =>
                        ($this->isAdmin($request) || $request->user()->hasRole('engineer') || $request->user()->hasRole('engineer_manager'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)
                    ->nullable()->sortable()->filterable()
                    ->hideWhenCreating()->hideFromIndex()
                    ->readonly(fn($request) => !$this->isAdmin($request))
                    ->relatableQueryUsing(fn(NovaRequest $request, Builder $query) => $query->where('eng_status', true))
                    ->canSee(fn($request) =>
                        ($this->isAdmin($request) || $request->user()->hasRole('engineer') || $request->user()->hasRole('engineer_manager'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),

                Textarea::make(__('Rejection / Hold Reason'), 'hold_reason')
                    ->onlyOnDetail()->alwaysShow()
                    ->canSee(fn($r) => !in_array($this->resource->wo_status, ['New', null])),

                Text::make(__('Engineer Comment'), 'engineer_comment')
                    ->onlyOnDetail()->canSee(fn($r) => !$this->isUserOrManager($r) && !in_array($this->resource->wo_status, ['New', null])),

                Textarea::make(__('Repair / Resolution Description'), 'repair')
                    ->hideFromIndex()->hideWhenCreating()->alwaysShow()
                    ->help(__('Required when marking the workorder as Complete or Closed'))
                    ->canSee(fn($request) =>
                        ($this->isAdmin($request) || $request->user()->hasRole('engineer') || $request->user()->hasRole('engineer_manager'))
                        && !in_array($this->resource->wo_status, ['New', null])
                    ),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — DOCUMENTS
            // ══════════════════════════════════════
            new Panel(__('Documents & Attachments'), [
                // Extra documents — attachable at any stage, closed included
                // (action «إضافة مستند / Add Document»).
                Text::make('مستندات إضافية / Additional documents', function () {
                    return $this->additionalDocumentsHtml();
                })->asHtml()->onlyOnDetail(),
                File::make(__('Work Order File'), 'wopdf')
                    ->path('workorders')->hideWhenCreating()->hideFromIndex(),

                File::make(__('Agent Work Order File'), 'agentpdf')
                    ->path('workorders')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => !$this->isUserOrManager($r)),

                File::make(__('Shipping Bill - بوليصة الشحن'), 'shipping_bill')
                    ->disk('public')->path('workorders/shipping-bills')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => !empty($this->resource->shipping_bill)),
            ]),

            // ── RELATED DATA ──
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
            (new \App\Nova\Actions\ExportWorkorderTimeline),
            (new ChangeWorkorderStatus),
            (new ChangeWorkorderEngineer),
            (new EscalateToEngineerManager),
            (new ConfirmByEngineerManager),
            (new RejectByEngineerManager),
            (new EngineerManagerResolve),
            (new ResumeFromHold),
            (new CloseWorkorderRequest),
            (new \App\Nova\Actions\AddWorkorderDocument),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return $this->filteredActions($request, $this->getWorkorderActions());
    }
}
