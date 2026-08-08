<?php

namespace App\Nova;

use App\Models\AuxiliaryInstrument;
use App\Models\Calibration;
use App\Models\Equipment as EquipmentModel;
use App\Nova\Actions\AcceptCalibrationByEM;
use App\Nova\Actions\ApproveCalibrationByManager;
use App\Nova\Actions\AssignCompanyAndClose;
use App\Nova\Actions\RejectCalibrationByEM;
use App\Nova\Actions\RejectCalibrationByManager;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class CalibrationResource extends Resource
{
    public static $model = Calibration::class;
    public static $title = 'id';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];
    public static $search = ['id', 'calibration_company_name'];

    public static function label()       { return __('Calibration Requests'); }
    public static function singularLabel(){ return __('Calibration Request'); }

    /**
     * Calibration requests live under the Quality section — only users
     * stationed at the Central Lab (site #5) may create them.
     * Roles allowed: `user` and `engineer` (zone) — both must be at Central Lab.
     * Admin/superadmin override regardless of site.
     */
    public const CENTRAL_LAB_SITE_ID = 5;

    public static function authorizedToCreate(Request $request)
    {
        $user = $request->user();
        if (!$user) return false;
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) return true;

        if ((int) $user->site_id !== self::CENTRAL_LAB_SITE_ID) {
            return false;
        }
        return $user->hasRole('user') || $user->hasRole('engineer');
    }

    /**
     * Hide the resource from sidebar for everyone except: Central Lab users,
     * managers (they review), engineer_manager (they close), admins.
     */
    public static function availableForNavigation(Request $request)
    {
        $user = $request->user();
        if (!$user) return false;

        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return true;
        }

        // Manager of Central Lab can see requests they approve.
        if ($user->hasRole('manager') && (int) $user->site_id === self::CENTRAL_LAB_SITE_ID) {
            return true;
        }

        // User / engineer in Central Lab can create + see their own.
        if ((int) $user->site_id === self::CENTRAL_LAB_SITE_ID && ($user->hasRole('user') || $user->hasRole('engineer'))) {
            return true;
        }

        return false;
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();
        if (!$user) return $query->whereRaw('0 = 1');

        // Admin / EM see everything.
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return $query;
        }

        // Manager of Central Lab: all requests (all originate there).
        if ($user->hasRole('manager') && (int) $user->site_id === self::CENTRAL_LAB_SITE_ID) {
            return $query;
        }

        // Central Lab user / engineer: only their own requests.
        if ((int) $user->site_id === self::CENTRAL_LAB_SITE_ID) {
            return $query->where('requested_by_user_id', $user->id);
        }

        return $query->whereRaw('0 = 1');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable()->hideFromDetail(),

            Select::make(__('Type'), 'type')
                ->options([
                    Calibration::TYPE_ANALYSIS  => __('طلب معايرة أجهزة تحليل (Analysis)'),
                    Calibration::TYPE_AUXILIARY => __('طلب معايرة أجهزة مساندة (Auxiliary — Central Lab)'),
                ])
                ->displayUsingLabels()
                ->rules('required')
                ->sortable()
                ->filterable()
                ->hideFromDetail()
                ->readonly(fn() => $this->resource->exists && !in_array($this->resource->status, [Calibration::STATUS_PENDING_MANAGER], true)),

            Select::make(__('Specialty'), 'specialty')
                ->options(collect(EquipmentModel::LAB_SECTIONS)->map(fn($l) => __($l))->all() + [
                    // Legacy keys kept so old records still render:
                    'examinations' => __('الفحوص (Legacy)'),
                    'foundations'  => __('القواعد (Legacy)'),
                ])
                ->displayUsingLabels()
                ->nullable()
                ->hideFromDetail()
                ->help(__('Required for analysis & auxiliary requests — filters the device list by specialty'))
                ->dependsOn(['type'], function (Select $field, NovaRequest $r, FormData $form) {
                    if (!in_array($form->type ?? null, [Calibration::TYPE_ANALYSIS, Calibration::TYPE_AUXILIARY], true)) {
                        $field->hide();
                    } else {
                        $field->rules('required');
                    }
                }),

            Badge::make(__('Status'), 'status')->map([
                Calibration::STATUS_PENDING_MANAGER  => 'warning',
                Calibration::STATUS_MANAGER_APPROVED => 'info',
                Calibration::STATUS_REJECTED_MANAGER => 'danger',
                Calibration::STATUS_EM_ACCEPTED      => 'info',
                Calibration::STATUS_ON_HOLD          => 'warning',
                Calibration::STATUS_REJECTED_EM      => 'danger',
                Calibration::STATUS_COMPANY_ASSIGNED => 'info',
                Calibration::STATUS_COMPLETED        => 'success',
            ])->labels([
                Calibration::STATUS_PENDING_MANAGER  => __('Pending Manager'),
                Calibration::STATUS_MANAGER_APPROVED => __('Manager Approved'),
                Calibration::STATUS_REJECTED_MANAGER => __('Rejected (Manager)'),
                Calibration::STATUS_EM_ACCEPTED      => __('Accepted by EM'),
                Calibration::STATUS_ON_HOLD          => __('On Hold — Waiting for Company'),
                Calibration::STATUS_REJECTED_EM      => __('Rejected (EM)'),
                Calibration::STATUS_COMPANY_ASSIGNED => __('Company Assigned'),
                Calibration::STATUS_COMPLETED        => __('Completed'),
            ])->onlyOnIndex()->sortable()->filterable(),

            BelongsTo::make(__('Requested By'), 'requestedBy', User::class)
                ->onlyOnIndex()
                ->nullable(),

            // Device picker — requester chooses which devices this request
            // covers. The hidden input + dynamic container are wired up by
            // public/js/calibration-devices.js (mirrors the printer picker on
            // SupplyWorkorder). On save, the Calibration model `saving` hook
            // reads `selected_devices_json` and syncs the calibration_devices
            // pivot (including the per-row quantity for auxiliary picks).
            Heading::make($this->buildDevicePickerHtml())
                ->asHtml()
                ->onlyOnForms()
                ->canSee(function () {
                    // New request, or still awaiting the manager — the editor sees the picker.
                    if (!$this->resource->exists
                        || $this->resource->status === Calibration::STATUS_PENDING_MANAGER) {
                        return true;
                    }
                    // The engineer manager (and admin) may keep editing the device
                    // list until the EM formally accepts the request.
                    $u = auth()->user();
                    $isEmOrAdmin = $u && ($u->hasRole('engineer_manager') || $u->hasRole('admin') || $u->hasRole('superadmin'));
                    return $isEmOrAdmin && in_array($this->resource->status, [
                        Calibration::STATUS_MANAGER_APPROVED,
                    ], true);
                }),

            Textarea::make(__('Notes'), 'notes')->nullable()->alwaysShow()->onlyOnForms(),

            // ── Request Summary card (status, type, dates, manager/EM/company info) ──
            new Panel(__('Request Summary'), [
                Text::make(' ', function () {
                    return $this->renderCalibrationSummary();
                })->asHtml()->onlyOnDetail(),
            ]),

            // ── Attached Devices (per-device certificates table) ──
            new Panel(__('Devices'), [
                Text::make(' ', function () {
                    return $this->renderAttachedDevices();
                })->asHtml()->onlyOnDetail(),
            ]),

            // ── Workflow Timeline + Action Buttons (state-gated) ──
            new Panel(__('Workflow Timeline'), [
                Text::make(' ', function () {
                    return $this->renderCalibrationTimeline() . $this->renderCalibrationActionButtons();
                })->asHtml()->onlyOnDetail(),
            ]),
        ];
    }

    /**
     * Rich summary card shown at the top of the detail page — mirrors the
     * SupplyWorkorder layout (header badges + section grids).
     */
    protected function renderCalibrationSummary(): string
    {
        $c = $this->resource;

        $statusMeta = [
            Calibration::STATUS_PENDING_MANAGER  => ['#f59e0b', '#451a03', __('Pending Manager')],
            Calibration::STATUS_MANAGER_APPROVED => ['#3b82f6', '#1e3a8a', __('Manager Approved')],
            Calibration::STATUS_REJECTED_MANAGER => ['#ef4444', '#7f1d1d', __('Rejected (Manager)')],
            Calibration::STATUS_EM_ACCEPTED      => ['#3b82f6', '#1e3a8a', __('Accepted by EM')],
            Calibration::STATUS_ON_HOLD          => ['#f59e0b', '#78350f', __('On Hold — Waiting for Company')],
            Calibration::STATUS_REJECTED_EM      => ['#ef4444', '#7f1d1d', __('Rejected (EM)')],
            Calibration::STATUS_COMPANY_ASSIGNED => ['#3b82f6', '#1e3a8a', __('Company Assigned')],
            Calibration::STATUS_COMPLETED        => ['#10b981', '#064e3b', __('Completed')],
        ];
        [$sFg, $sBg, $sLabel] = $statusMeta[$c->status] ?? ['#71717a', '#27272a', $c->status];

        $typeLabel = $c->type === Calibration::TYPE_AUXILIARY
            ? __('Auxiliary (Central Lab)')
            : __('Analysis');
        $typeIcon = $c->type === Calibration::TYPE_AUXILIARY ? '&#9881;' : '&#129514;';

        $specialtyMap = collect(EquipmentModel::LAB_SECTIONS)->map(fn($l) => __($l))->all() + [
            'examinations' => __('الفحوص (Legacy)'),
            'foundations'  => __('القواعد (Legacy)'),
        ];
        $specialtyLabel = $c->specialty ? ($specialtyMap[$c->specialty] ?? $c->specialty) : '-';

        $duration = '-';
        if ($c->created_at) {
            $endRef = $c->status === Calibration::STATUS_COMPLETED
                ? ($c->hold_resumed_at ?? now())
                : now();
            $d = (int) $c->created_at->diffInDays($endRef);
            $duration = $c->status === Calibration::STATUS_COMPLETED
                ? $d . ' ' . __('days')
                : '<span style="color:#f59e0b">' . $d . ' ' . __('days') . ' (' . __('Open') . ')</span>';
        }

        $devicesCount = $c->devices()->count();

        $css = <<<'CSS'
<style>
.cal-sum{background:var(--panel-bg-inner);border-radius:12px;border:1px solid var(--panel-border);overflow:hidden;margin:0;width:100%}
.cal-sum-hdr{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:18px 22px;border-bottom:1px solid var(--panel-border)}
.cal-sum-id{font-size:22px;font-weight:800;color:var(--panel-text);letter-spacing:.5px}
.cal-sum-badge{display:inline-block;padding:4px 14px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
.cal-sum-section{border-bottom:1px solid var(--panel-border)}
.cal-sum-section-title{padding:12px 22px 6px;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;display:flex;align-items:center;gap:8px;color:#a1a1aa}
.cal-sum-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0}
.cal-sum-cell{padding:12px 22px;border-left:1px solid var(--panel-border)}
.cal-sum-cell:first-child{border-left:none}
.cal-sum-lbl{font-size:10px;color:var(--panel-text-dim);text-transform:uppercase;letter-spacing:.8px;margin-bottom:3px;font-weight:700}
.cal-sum-val{font-size:14px;color:var(--panel-text);font-weight:500;word-break:break-word}
.cal-sum-desc{padding:14px 22px;border-bottom:1px solid var(--panel-border)}
.cal-sum-attach{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;background:#451a03;color:#fbbf24}
@media(max-width:768px){.cal-sum-grid{grid-template-columns:1fr 1fr}.cal-sum-cell{border-left:none;border-bottom:1px solid var(--panel-border)}}
</style>
CSS;

        $html = $css . '<div class="cal-sum">';

        // Header
        $html .= '<div class="cal-sum-hdr">';
        $html .= '<span class="cal-sum-id">#' . e($c->id) . '</span>';
        $html .= '<span class="cal-sum-badge" style="background:#27272a;color:#a1a1aa">' . $typeIcon . ' ' . e($typeLabel) . '</span>';
        $html .= '<span class="cal-sum-badge" style="background:' . $sBg . ';color:' . $sFg . '">' . e($sLabel) . '</span>';
        $printUrl = route('calibration-requests.print', $c->id);
        $html .= '<a href="' . $printUrl . '" target="_blank" class="cal-sum-attach" style="background:#1e3a8a;color:#fff;margin-inline-start:auto">&#128424; ' . __('Print Request') . '</a>';
        $html .= '</div>';

        // Request details
        $html .= '<div class="cal-sum-section">';
        $html .= '<div class="cal-sum-section-title">' . __('Request Details') . '</div>';
        $html .= '<div class="cal-sum-grid">';
        $html .= $this->summaryCell(__('Type'), $typeLabel);
        if ($c->type === Calibration::TYPE_AUXILIARY) {
            $html .= $this->summaryCell(__('Specialty'), $specialtyLabel);
        }
        $html .= $this->summaryCell(__('Devices'), $devicesCount);
        $html .= $this->summaryCell(__('Requested By'), $c->requestedBy?->name ?? '-');
        $html .= $this->summaryCell(__('Created'), $c->created_at ? $c->created_at->format('Y-m-d H:i') : '-');
        $html .= $this->summaryCell(__('Duration'), $duration, true);
        $html .= '</div></div>';

        // Notes
        $notes = trim((string) $c->notes);
        if ($notes !== '') {
            $html .= '<div class="cal-sum-desc">';
            $html .= '<div class="cal-sum-lbl">' . __('Notes') . '</div>';
            $html .= '<div class="cal-sum-val">' . nl2br(e($notes)) . '</div>';
            $html .= '</div>';
        }

        // Manager review (only once acted on)
        if ($c->manager_approved_at || $c->manager_rejection_note) {
            $html .= '<div class="cal-sum-section">';
            $html .= '<div class="cal-sum-section-title">' . __('Manager Review') . '</div>';
            $html .= '<div class="cal-sum-grid">';
            $html .= $this->summaryCell(__('By'), $c->managerApprovedBy?->name ?? '-');
            $html .= $this->summaryCell(__('At'), $c->manager_approved_at ? $c->manager_approved_at->format('Y-m-d H:i') : '-');
            $html .= '</div>';
            if ($c->manager_rejection_note) {
                $html .= '<div class="cal-sum-desc" style="border-right:3px solid #ef4444">';
                $html .= '<div class="cal-sum-lbl" style="color:#ef4444">' . __('Rejection Note') . '</div>';
                $html .= '<div class="cal-sum-val">' . nl2br(e($c->manager_rejection_note)) . '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }

        // Engineer Manager action
        if ($c->em_action_at || $c->em_rejection_note || $c->hold_started_at) {
            $html .= '<div class="cal-sum-section">';
            $html .= '<div class="cal-sum-section-title">' . __('Engineer Manager Action') . '</div>';
            $html .= '<div class="cal-sum-grid">';
            $html .= $this->summaryCell(__('By'), $c->emActor?->name ?? '-');
            $html .= $this->summaryCell(__('At'), $c->em_action_at ? $c->em_action_at->format('Y-m-d H:i') : '-');
            if ($c->hold_started_at) {
                $html .= $this->summaryCell(__('Hold Started'), $c->hold_started_at->format('Y-m-d H:i'));
            }
            if ($c->hold_resumed_at) {
                $html .= $this->summaryCell(__('Hold Resumed'), $c->hold_resumed_at->format('Y-m-d H:i'));
            }
            $html .= '</div>';
            if ($c->em_rejection_note) {
                $html .= '<div class="cal-sum-desc" style="border-right:3px solid #ef4444">';
                $html .= '<div class="cal-sum-lbl" style="color:#ef4444">' . __('Rejection Note') . '</div>';
                $html .= '<div class="cal-sum-val">' . nl2br(e($c->em_rejection_note)) . '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }

        // Company / closure
        if ($c->calibration_company_name || $c->company_attachment_pdf) {
            $html .= '<div class="cal-sum-section">';
            $html .= '<div class="cal-sum-section-title">' . __('Calibration Company') . '</div>';
            $html .= '<div class="cal-sum-grid">';
            $html .= $this->summaryCell(__('Company Name'), $c->calibration_company_name ?? '-');
            $html .= '</div>';
            if ($c->company_attachment_pdf) {
                $url = asset('storage/' . $c->company_attachment_pdf);
                $html .= '<div style="padding:12px 22px"><a href="' . $url . '" target="_blank" class="cal-sum-attach">&#128206; ' . __('Company Attachment') . '</a></div>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    private function summaryCell(string $label, $value, bool $rawHtml = false): string
    {
        $val = $rawHtml ? $value : e((string) $value);
        return '<div class="cal-sum-cell"><div class="cal-sum-lbl">' . $label . '</div><div class="cal-sum-val">' . $val . '</div></div>';
    }

    /**
     * Workflow timeline rendered with the same look as the workorder
     * resources (dark table, status badges, current-stage highlight).
     */
    protected function renderCalibrationTimeline(): string
    {
        $c = $this->resource;

        $isCompleted        = $c->status === Calibration::STATUS_COMPLETED;
        $managerActed       = in_array($c->status, [
            Calibration::STATUS_MANAGER_APPROVED,
            Calibration::STATUS_REJECTED_MANAGER,
            Calibration::STATUS_EM_ACCEPTED,
            Calibration::STATUS_REJECTED_EM,
            Calibration::STATUS_ON_HOLD,
            Calibration::STATUS_COMPANY_ASSIGNED,
            Calibration::STATUS_COMPLETED,
        ], true);
        $managerRejected    = $c->status === Calibration::STATUS_REJECTED_MANAGER;
        $emActed            = in_array($c->status, [
            Calibration::STATUS_EM_ACCEPTED,
            Calibration::STATUS_REJECTED_EM,
            Calibration::STATUS_ON_HOLD,
            Calibration::STATUS_COMPANY_ASSIGNED,
            Calibration::STATUS_COMPLETED,
        ], true);
        $emRejected         = $c->status === Calibration::STATUS_REJECTED_EM;
        $onHoldStill        = $c->status === Calibration::STATUS_ON_HOLD;
        $holdReached        = in_array($c->status, [
            Calibration::STATUS_ON_HOLD,
            Calibration::STATUS_COMPANY_ASSIGNED,
            Calibration::STATUS_COMPLETED,
        ], true);

        $stages = [];

        $stages[] = [
            'name'      => __('Request Submitted'),
            'completed' => true,
            'action'    => __('Created'),
            'by'        => $c->requestedBy?->name ?? '-',
            'date'      => $c->created_at,
            'type'      => null,
        ];

        $stages[] = [
            'name'      => __('Manager Review'),
            'completed' => $managerActed,
            'action'    => $managerRejected ? __('Rejected') : ($managerActed ? __('Approved') : '-'),
            'by'        => $c->managerApprovedBy?->name ?? '-',
            'date'      => $c->manager_approved_at,
            'type'      => $managerRejected ? 'rejected' : null,
        ];

        if (!$managerRejected) {
            $stages[] = [
                'name'      => __('Engineer Manager'),
                'completed' => $emActed,
                'action'    => $emRejected ? __('Rejected') : ($emActed ? __('Accepted') : '-'),
                'by'        => $c->emActor?->name ?? '-',
                'date'      => $c->em_action_at,
                'type'      => $emRejected ? 'rejected' : null,
            ];

            if (!$emRejected) {
                $stages[] = [
                    'name'      => __('Waiting for Company'),
                    'completed' => $holdReached && !$onHoldStill,
                    'action'    => $onHoldStill ? __('On Hold') : ($holdReached ? __('Resumed') : '-'),
                    'by'        => $c->emActor?->name ?? '-',
                    'date'      => $c->hold_started_at,
                    'type'      => $onHoldStill ? 'on_hold' : null,
                ];

                $stages[] = [
                    'name'      => __('Completed'),
                    'completed' => $isCompleted,
                    'action'    => $isCompleted ? __('Completed') : '-',
                    'by'        => $c->emActor?->name ?? '-',
                    'date'      => $c->hold_resumed_at,
                    'type'      => null,
                ];
            }
        }

        // Promote earlier stages: if any later stage is complete (or current is on_hold),
        // every preceding non-rejected stage must show as Done.
        $onHoldIdx = null;
        foreach ($stages as $i => $s) {
            if (($s['type'] ?? null) === 'on_hold') { $onHoldIdx = $i; break; }
        }
        if ($onHoldIdx !== null) {
            for ($i = 0; $i < $onHoldIdx; $i++) {
                if (!$stages[$i]['completed'] && ($stages[$i]['type'] ?? null) !== 'rejected') {
                    $stages[$i]['completed'] = true;
                    if ($stages[$i]['action'] === '-') $stages[$i]['action'] = __('Done');
                }
            }
        }

        $currentIdx = $onHoldIdx;
        if ($currentIdx === null) {
            foreach ($stages as $i => $s) {
                if (!$s['completed'] && ($s['type'] ?? null) !== 'rejected') {
                    $currentIdx = $i;
                    break;
                }
            }
        }

        $css = <<<'CSS'
<style>
@keyframes cal-pulse{0%,100%{opacity:1}50%{opacity:.6}}
.cal-timeline{overflow-x:auto;margin:0;border-radius:10px;border:1px solid var(--panel-border);width:100%;background:var(--panel-bg-inner)}
.cal-timeline table{width:100%;border-collapse:collapse;font-size:13px}
.cal-timeline th{padding:12px 14px;font-weight:600;background:var(--panel-bg-inner);color:var(--panel-text-muted);border-bottom:2px solid var(--panel-border);white-space:nowrap}
.cal-timeline td{padding:10px 14px;border-bottom:1px solid var(--panel-border);color:var(--panel-text)}
.cal-timeline .badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600;white-space:nowrap}
.cal-timeline .badge-done{background:#10b981;color:#fff}
.cal-timeline .badge-current{background:#d97706;color:#fff;animation:cal-pulse 2s infinite}
.cal-timeline .badge-hold{background:#f59e0b;color:#000;animation:cal-pulse 2s infinite}
.cal-timeline .badge-pending{background:var(--panel-border);color:var(--panel-text-muted)}
.cal-timeline .badge-rejected{background:#dc2626;color:#fff}
:root:not(.dark) .cal-timeline .row-done{background:#f3faf6;color:#065f46}
:root:not(.dark) .cal-timeline .row-current{background:linear-gradient(135deg,#d1fae5,#a7f3d0);color:#065f46}
:root:not(.dark) .cal-timeline .row-hold{background:linear-gradient(135deg,#fef3c7,#fde68a);color:#78350f}
:root:not(.dark) .cal-timeline .row-pending{background:var(--panel-bg-inner);color:var(--panel-text-dim)}
:root:not(.dark) .cal-timeline .row-rejected{background:#fee2e2;color:#991b1b}
.dark .cal-timeline .row-done{background:#18181b;color:#e4e4e7}
.dark .cal-timeline .row-current{background:linear-gradient(135deg,#064e3b,#065f46);color:#a7f3d0}
.dark .cal-timeline .row-hold{background:linear-gradient(135deg,#78350f,#92400e);color:#fde68a}
.dark .cal-timeline .row-pending{background:#111113;color:#71717a}
.dark .cal-timeline .row-rejected{background:#450a0a;color:#fca5a5}
.cal-timeline .mono{font-family:ui-monospace,monospace;font-size:12px}
.cal-timeline .icon{font-size:16px;text-align:center}
</style>
CSS;

        $html = $css . '<div class="cal-timeline">';
        $html .= '<table>';
        $html .= '<thead><tr>';
        $html .= '<th style="width:30px;text-align:center">#</th>';
        $html .= '<th>' . __('Stage') . '</th>';
        $html .= '<th style="text-align:center">' . __('Status') . '</th>';
        $html .= '<th>' . __('Action') . '</th>';
        $html .= '<th>' . __('By') . '</th>';
        $html .= '<th>' . __('Date & Time') . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($stages as $i => $stage) {
            $isCurrent  = ($i === $currentIdx);
            $isRejected = ($stage['type'] ?? null) === 'rejected';
            $isOnHold   = ($stage['type'] ?? null) === 'on_hold';
            $isCompleted = $stage['completed'];

            if (!$isCompleted && !$isCurrent && !$isRejected && !$isOnHold) continue;

            if ($isRejected) {
                $rowClass = 'row-rejected';
                $icon = '<span style="color:#ef4444">✕</span>';
                $badge = '<span class="badge badge-rejected">' . __('Rejected') . '</span>';
            } elseif ($isOnHold) {
                $rowClass = 'row-hold';
                $icon = '<span style="color:#f59e0b">⏸</span>';
                $badge = '<span class="badge badge-hold">' . __('On Hold') . '</span>';
            } elseif ($isCompleted) {
                $rowClass = 'row-done';
                $icon = '<span style="color:#10b981">✓</span>';
                $badge = '<span class="badge badge-done">' . __('Completed') . '</span>';
            } else {
                $rowClass = 'row-current';
                $icon = '<span style="color:#fbbf24">●</span>';
                $badge = '<span class="badge badge-current">' . __('Current Stage') . '</span>';
            }

            $dateObj = $stage['date'];
            $dateStr = '-';
            if ($dateObj && !is_string($dateObj)) {
                $dateStr = $dateObj->format('Y-m-d H:i');
            }

            $html .= '<tr class="' . $rowClass . '">';
            $html .= '<td class="icon">' . $icon . '</td>';
            $html .= '<td style="font-weight:600;white-space:nowrap">' . $stage['name'] . '</td>';
            $html .= '<td style="text-align:center">' . $badge . '</td>';
            $html .= '<td>' . $stage['action'] . '</td>';
            $html .= '<td style="white-space:nowrap">' . $stage['by'] . '</td>';
            $html .= '<td class="mono" style="white-space:nowrap">' . $dateStr . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        $html .= '</div>';

        return $html . $this->calibrationFullWidthScript();
    }

    /**
     * Render only the actions whose `authorizedToRun` matches the current
     * state — so an EM only sees Accept/Reject when the request is at
     * `manager_approved`, and only sees Assign Company & Close when it's on
     * hold. Buttons trigger the existing Nova actions through `_woTrigger`.
     */
    protected function renderCalibrationActionButtons(): string
    {
        $c = $this->resource;
        if (!$c || !$c->exists) return '';

        $user = auth()->user();
        if (!$user) return '';

        $request = request();
        $allActions = $this->buildCalibrationActions();

        $buttons = [];
        foreach ($allActions as $action) {
            try {
                if ($action->authorizedToSee($request) && $action->authorizedToRun($request, $c)) {
                    $buttons[] = [
                        'label'  => $action->name(),
                        'uriKey' => $action->uriKey(),
                    ];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        $editAuthorized = $this->canEditCalibration($c, $user);

        if (empty($buttons) && !$editAuthorized) {
            return '';
        }

        $html = '<style>'
            . '.cal-ab{display:inline-flex;align-items:center;gap:6px;padding:8px 18px;border-radius:8px;border:1px solid var(--panel-border);font-size:13px;font-weight:600;background:var(--panel-bg-inner);color:var(--panel-text);cursor:pointer;transition:all .15s;text-decoration:none;white-space:nowrap;font-family:inherit}'
            . '.cal-ab:hover{border-color:rgba(245,158,11,.45);color:#d97706}'
            . '.cal-ab-edit{background:#1e3a8a;border-color:rgba(96,165,250,.35);color:#bfdbfe}'
            . '.cal-ab-edit:hover{background:#1e40af;border-color:rgba(96,165,250,.7);color:#fff}'
            . '.cal-action-bar{padding:14px 20px;display:flex;flex-wrap:wrap;gap:8px;justify-content:center;align-items:center;border:1px solid var(--panel-border);border-top:none;border-radius:0 0 10px 10px;background:var(--panel-bg-inner);margin-top:-1px}'
            . '</style>';

        $html .= '<div class="cal-action-bar">';

        if ($editAuthorized) {
            $editUrl = '/resources/' . static::uriKey() . '/' . $c->id . '/edit';
            $html .= '<a href="' . $editUrl . '" class="cal-ab cal-ab-edit">&#9998; ' . __('Edit Request') . '</a>';
        }

        foreach ($buttons as $btn) {
            $uk = $btn['uriKey'];
            $label = htmlspecialchars($btn['label'], ENT_QUOTES, 'UTF-8');
            $html .= '<button type="button" onclick="if(window._woTrigger)window._woTrigger(\'' . $uk . '\')" class="cal-ab">' . $label . '</button>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * The full action list (used by both the timeline buttons and Nova's
     * native action dropdown). Defined once so the two stay in sync.
     */
    protected function buildCalibrationActions(): array
    {
        return [
            (new ApproveCalibrationByManager)->showInline()->showOnDetail(),
            (new RejectCalibrationByManager)->showInline()->showOnDetail(),
            (new AcceptCalibrationByEM)->showInline()->showOnDetail(),
            (new RejectCalibrationByEM)->showInline()->showOnDetail(),
            (new AssignCompanyAndClose)->showInline()->showOnDetail(),
        ];
    }

    /**
     * Edit button visibility — only the requester (or admins) can edit a
     * pending request; once it has moved past manager review it's locked.
     */
    protected function canEditCalibration($c, $user): bool
    {
        if ($c->status !== Calibration::STATUS_PENDING_MANAGER) return false;
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) return true;
        return (int) $c->requested_by_user_id === (int) $user->id;
    }

    /**
     * Hidden JSON input + dynamic container consumed by
     * public/js/calibration-devices.js. The `data-options` attribute holds
     * every available device grouped by type/specialty so the JS can swap
     * the visible list when the user changes `type` or `specialty`.
     */
    protected function buildDevicePickerHtml(): string
    {
        $auxiliary = [];
        foreach (array_keys(AuxiliaryInstrument::SECTIONS) as $section) {
            $auxiliary[$section] = AuxiliaryInstrument::where('section', $section)
                ->orderBy('instrument_name')
                ->get()
                ->map(fn($i) => [
                    'id'          => $i->id,
                    'label'       => $i->instrument_name,
                    'default_qty' => (int) $i->quantity,
                ])
                ->all();
        }

        // Analysis devices = Central-Lab equipment, grouped by lab_specialty so
        // the picker can filter by the selected specialty. Driven by
        // Equipment::LAB_SECTIONS — NOT the auxiliary instrument sections above,
        // which are a separate, shorter list. Shared (section-less) lab devices
        // appear under every section; see Equipment::sectionPickerOptions().
        $analysis = EquipmentModel::sectionPickerOptions();

        $optionsJson = htmlspecialchars(
            json_encode(['auxiliary' => $auxiliary, 'analysis' => $analysis]),
            ENT_QUOTES,
            'UTF-8'
        );

        // Pre-populate picks on edit.
        $existing = '';
        if ($this->resource && $this->resource->exists) {
            $isAux = $this->resource->type === Calibration::TYPE_AUXILIARY;
            $rows = $this->resource->devices()
                ->with(['auxiliaryInstrument', 'equipment.equipname'])
                ->get()
                ->map(function ($d) use ($isAux) {
                    if ($isAux) {
                        $inst = $d->auxiliaryInstrument;
                        if (!$inst) return null;
                        return [
                            'id'          => $inst->id,
                            'label'       => $inst->instrument_name,
                            'qty'         => (int) ($d->quantity ?? $inst->quantity),
                            'default_qty' => (int) $inst->quantity,
                            'isAux'       => true,
                        ];
                    }
                    $eq = $d->equipment;
                    if (!$eq) return null;
                    return [
                        'id'    => $eq->id,
                        'label' => $eq->code . ' — ' . ($eq->equipname?->name_en ?? $eq->name_en ?? '-'),
                        'qty'   => 1,
                        'isAux' => false,
                    ];
                })
                ->filter()
                ->values()
                ->all();
            $existing = htmlspecialchars(json_encode($rows), ENT_QUOTES, 'UTF-8');
        }

        // Admins may add brand-new devices inline (see
        // public/js/calibration-devices.js): auxiliary devices go to the
        // AuxiliaryInstrument catalogue, analysis devices create a central-lab
        // Equipment row. Non-admins only pick from the existing catalogue.
        $user = auth()->user();
        $canManage = $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));
        $storeUrl = route('calibration.auxiliary-instruments.store');
        $analysisStoreUrl = route('calibration.central-lab-devices.store');

        return '<input type="hidden" id="selected_devices_json_field" name="selected_devices_json" value="' . $existing . '">'
            . '<div id="calibration-devices-container"'
            . ' data-options="' . $optionsJson . '"'
            . ' data-can-manage="' . ($canManage ? '1' : '0') . '"'
            . ' data-store-url="' . e($storeUrl) . '"'
            . ' data-analysis-store-url="' . e($analysisStoreUrl) . '"'
            . ' style="display:none;"></div>';
    }

    /**
     * Render the attached device list for the detail page. Auxiliary shows
     * the per-request quantity (falls back to the instrument default);
     * analysis shows equipment code + name.
     */
    protected function renderAttachedDevices(): string
    {
        $rows = $this->resource->devices()
            ->with(['auxiliaryInstrument', 'equipment.equipname'])
            ->get();

        if ($rows->isEmpty()) {
            return '<div style="color:#9ca3af;font-style:italic">'
                . __('No devices attached yet — set the request type to populate the list.') . '</div>';
        }

        $isAux = $this->resource->type === Calibration::TYPE_AUXILIARY;

        $css = <<<'CSS'
<style>
.cal-attached{border:1px solid var(--panel-border);border-radius:8px;overflow:hidden;width:100%;background:var(--panel-bg-inner)}
.cal-attached table{width:100%;border-collapse:collapse;font-size:13px}
.cal-attached th{padding:10px 14px;text-align:left;background:var(--panel-bg-inner);color:var(--panel-text-muted);font-weight:700;border-bottom:2px solid var(--panel-border)}
.cal-attached td{padding:10px 14px;border-top:1px solid var(--panel-border);color:var(--panel-text)}
.cal-attached tfoot td{background:var(--panel-bg-inner);font-weight:700;color:var(--panel-text)}
.cal-attached .num{color:var(--panel-text-dim)}
.cal-attached .qty{text-align:center;font-weight:700;color:var(--panel-accent)}
</style>
CSS;

        $html  = $css . '<div class="cal-attached">';
        $html .= '<table>';
        $html .= '<thead><tr>'
            . '<th style="width:40px">#</th>'
            . '<th>' . __('Device') . '</th>'
            . ($isAux ? '<th style="text-align:center">' . __('Quantity') . '</th>' : '<th>' . __('Site') . '</th>')
            . '<th>' . __('Calibration Date') . '</th>'
            . '<th>' . __('Expiry Date') . '</th>'
            . '</tr></thead><tbody>';

        $totalQty = 0;
        $cellLabel = '';
        foreach ($rows as $i => $row) {
            $cal = $row->calibration_date ? $row->calibration_date->format('Y-m-d') : '—';
            $exp = $row->expiry_date ? $row->expiry_date->format('Y-m-d') : '—';

            if ($isAux) {
                $inst = $row->auxiliaryInstrument;
                if (!$inst) continue;
                $qty = (int) ($row->quantity ?? $inst->quantity);
                $totalQty += $qty;
                $cellLabel = e($inst->instrument_name);
                $rightCol  = '<td class="qty">' . $qty . '</td>';
            } else {
                $eq = $row->equipment;
                if (!$eq) continue;
                $name = $eq->equipname?->name_en ?? $eq->name_en ?? '-';
                $cellLabel = '<strong>' . e($eq->code) . '</strong> — ' . e($name);
                $rightCol  = '<td>' . e($eq->site?->name_en ?? '-') . '</td>';
            }

            $html .= '<tr>'
                . '<td class="num">' . ($i + 1) . '</td>'
                . '<td style="font-weight:500">' . $cellLabel . '</td>'
                . $rightCol
                . '<td>' . $cal . '</td>'
                . '<td>' . $exp . '</td>'
                . '</tr>';
        }

        if ($isAux) {
            $html .= '<tfoot><tr>'
                . '<td colspan="2">' . __('Total') . '</td>'
                . '<td class="qty">' . $totalQty . '</td>'
                . '<td colspan="2"></td></tr></tfoot>';
        }

        $html .= '</tbody></table></div>';
        return $html . $this->calibrationFullWidthScript();
    }

    /**
     * Force the .cal-sum / .cal-timeline / .cal-attached panels to span the
     * full panel width by hiding Nova's label column. Mirrors the
     * HasWorkflowTimeline trait's fullWidthScript() but targets calibration
     * classes instead.
     */
    protected function calibrationFullWidthScript(): string
    {
        return '<img src="x" onerror="setTimeout(function(){
var sels=[\'.cal-sum\',\'.cal-timeline\',\'.cal-attached\'];
sels.forEach(function(s){
  document.querySelectorAll(s).forEach(function(el){
    var node=el,flexRow=null;
    while(node&&node.parentElement){
      node=node.parentElement;
      var dk=node.getAttribute?node.getAttribute(\'dusk\'):\'\';
      var cn=typeof node.className===\'string\'?node.className:\'\';
      if(dk===\'ComputedField\'||cn.indexOf(\'md:flex-row\')!==-1){flexRow=node;break;}
    }
    if(!flexRow)return;
    flexRow.style.cssText=\'display:block!important;padding:0!important;margin:0!important\';
    for(var i=0;i<flexRow.children.length;i++){
      var ch=flexRow.children[i];
      if(ch.querySelector&&(ch.querySelector(s)||ch.querySelector(\'.cal-action-bar\'))){
        ch.style.cssText=\'width:100%!important;max-width:100%!important;padding:0!important\';
      }else{
        ch.style.display=\'none\';
      }
    }
    var panel=flexRow.parentElement;
    if(panel){panel.style.cssText+=\';padding:0!important;margin:0!important\';}
  });
});
},100)" style="display:none">';
    }

    /**
     * On the detail page, only return actions whose state-gating matches the
     * current record — so the Nova "actions" dropdown shows the same buttons
     * the user already sees under the workflow timeline (no unreachable
     * actions appear). On the index page, fall back to the role-level
     * visibility check so bulk operations still work.
     */
    public function actions(NovaRequest $request)
    {
        $allActions = $this->buildCalibrationActions();

        $resourceId = $request->resourceId ?? $request->route('resourceId');

        if ($resourceId) {
            $cal = Calibration::find($resourceId);
            if ($cal) {
                return array_values(array_filter($allActions, function ($action) use ($request, $cal) {
                    try {
                        return $action->authorizedToSee($request)
                            && $action->authorizedToRun($request, $cal);
                    } catch (\Throwable $e) {
                        return false;
                    }
                }));
            }
        }

        return array_values(array_filter($allActions, function ($action) use ($request) {
            try {
                return $action->authorizedToSee($request);
            } catch (\Throwable $e) {
                return false;
            }
        }));
    }

    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request)  { return []; }
    public function cards(NovaRequest $request)   { return []; }
}
