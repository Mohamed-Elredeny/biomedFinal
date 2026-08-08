<?php

namespace App\Nova;

use App\Nova\Actions\ConfirmPpmItem;
use App\Nova\Actions\ExportPpmReport;
use App\Nova\Actions\RemindPpmEngineers;
use App\Nova\Actions\ReportPpmIssue;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class PpmCycleItem extends Resource
{
    public static $model = \App\Models\PpmCycleItem::class;

    public static $title = 'id';
    public static $search = ['id'];
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [25, 50, 100];

    public static $group = 'PPM';

    public static function label()
    {
        // Shown in sidebar — engineer-facing device list for the current month.
        return __('Current Month PPM');
    }

    public static function singularLabel()
    {
        return __('PPM Device');
    }

    public static function authorizedToCreate(Request $request)
    {
        return false;
    }

    public function authorizedToDelete(Request $request)
    {
        $user = $request->user();
        return $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));
    }

    /**
     * Engineer / admin / EM all view; site-scoped users see only their site.
     */
    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();
        if (!$user) return $query->whereRaw('0 = 1');

        // Default scope: current month only (latest cycle) so engineer sees
        // a small focused list, not the full historical archive.
        $query->whereHas('cycle', fn($c) => $c->where('year', now()->year)->where('month', now()->month));

        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return $query;
        }

        if ($user->hasRole('engineer') && $user->engineer) {
            return $query->where('engineer_id', $user->engineer->id);
        }

        return $query->whereRaw('0 = 1');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable()->hideFromIndex(),

            // ── INDEX COLUMNS ──
            Text::make(__('Equipment'), function () {
                $eq = $this->resource->equipment;
                if (!$eq) return '-';
                $name = $eq->equipname?->name_en ?? $eq->name_en ?? '-';
                return '<div><strong>' . e($eq->code) . '</strong><br>'
                    . '<span style="font-size:11px;color:#64748b">' . e($name) . '</span></div>';
            })->asHtml()->sortable(),

            Text::make(__('Site'), function () {
                return $this->resource->equipment?->site?->name_en ?? '-';
            })->sortable(),

            BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)
                ->nullable()
                ->sortable()
                ->filterable(),

            Badge::make(__('Status'), function () {
                $s = $this->resource->status;
                if ($s === 'confirmed') return 'confirmed';
                if ($s === 'issue')     return 'issue';
                return $this->resource->status_color === 'red' ? 'overdue' : 'pending';
            })->map([
                'confirmed' => 'success',
                'pending'   => 'warning',
                'overdue'   => 'danger',
                'issue'     => 'danger',
            ])->labels([
                'confirmed' => __('Confirmed'),
                'pending'   => __('Pending'),
                'overdue'   => __('Overdue'),
                'issue'     => __('Issue'),
            ])->sortable(),

            Text::make(__('Yearly PPM Status'), function () {
                return $this->renderYearlyCalendar();
            })->asHtml(),

            Text::make(__('Quick Actions'), function () {
                return $this->renderQuickActions();
            })->asHtml()->onlyOnIndex(),

            // ── DETAIL ──
            BelongsTo::make(__('Cycle'), 'cycle', PpmCycle::class)
                ->onlyOnDetail(),

            DateTime::make(__('Confirmed At'), 'confirmed_at')
                ->exceptOnForms()
                ->nullable(),

            BelongsTo::make(__('Confirmed By'), 'confirmedBy', User::class)
                ->exceptOnForms()
                ->nullable(),

            Textarea::make(__('Notes'), 'notes')
                ->exceptOnForms()
                ->alwaysShow()
                ->nullable(),

            Textarea::make(__('Issue'), 'issue_note')
                ->exceptOnForms()
                ->alwaysShow()
                ->nullable(),

            DateTime::make(__('Issue Reported At'), 'issue_reported_at')
                ->exceptOnForms()
                ->nullable(),

            BelongsTo::make(__('Issue Reported By'), 'issueReportedBy', User::class)
                ->exceptOnForms()
                ->nullable(),

            Image::make(__('Photo'), 'photo')
                ->disk('public')
                ->exceptOnForms()
                ->nullable(),
        ];
    }

    /**
     * 12-month calendar strip for THIS row's equipment, colored by:
     *   green  — month has a confirmed PpmCycleItem
     *   yellow — current month + pending + before day 28
     *   red    — overdue (past month not confirmed, or day ≥ 28 still pending, or issue)
     *   blue   — future month scheduled for PPM
     *   gray   — month not scheduled and no item
     */
    protected function renderYearlyCalendar(): string
    {
        $equipment = $this->resource->equipment;
        if (!$equipment) return '<span style="color:#9ca3af">—</span>';

        $months = [
            1 => ['jan', 'Jan'], 2 => ['feb', 'Feb'], 3 => ['march', 'Mar'],
            4 => ['april', 'Apr'], 5 => ['may', 'May'], 6 => ['june', 'Jun'],
            7 => ['july', 'Jul'], 8 => ['aug', 'Aug'], 9 => ['sep', 'Sep'],
            10 => ['oct', 'Oct'], 11 => ['nov', 'Nov'], 12 => ['dec', 'Dec'],
        ];

        $now          = now();
        $currentYear  = (int) $now->format('Y');
        $currentMonth = (int) $now->format('m');
        $today        = $now->day;

        $items = \App\Models\PpmCycleItem::query()
            ->where('equipment_id', $equipment->id)
            ->whereHas('cycle', fn($q) => $q->where('year', $currentYear))
            ->with('cycle:id,year,month')
            ->get()
            ->keyBy(fn($i) => (int) $i->cycle->month);

        $cells = [];
        foreach ($months as $num => [$col, $label]) {
            $scheduled = (bool) $equipment->{$col};
            $item      = $items->get($num);

            [$bg, $icon, $tip] = (function () use ($scheduled, $item, $num, $currentMonth, $today) {
                if (!$scheduled && !$item) {
                    return ['#e5e7eb', '—', 'Not scheduled'];
                }
                if ($item && $item->status === 'confirmed') {
                    return ['#10b981', '✓', 'Confirmed'];
                }
                if ($item && $item->status === 'issue') {
                    return ['#dc2626', '!', 'Issue reported'];
                }
                if ($num < $currentMonth) {
                    return ['#ef4444', '✗', 'Overdue (past month)'];
                }
                if ($num === $currentMonth) {
                    if ($today >= 28) {
                        return ['#ef4444', '!', 'Overdue (' . $today . 'th, still pending)'];
                    }
                    return ['#f59e0b', '●', 'In progress this month'];
                }
                return ['#3b82f6', '·', 'Scheduled (upcoming)'];
            })();

            $cells[] = '<span title="' . $label . ' — ' . $tip . '" '
                . 'style="display:inline-flex;align-items:center;justify-content:center;'
                . 'width:34px;height:24px;margin:1px;border-radius:5px;'
                . 'background:' . $bg . ';color:#fff;font-size:10px;font-weight:700;'
                . 'letter-spacing:0.3px">'
                . '<span style="margin-right:2px">' . $icon . '</span>'
                . $label
                . '</span>';
        }

        return '<div style="display:flex;flex-wrap:wrap;gap:0;max-width:480px">'
            . implode('', $cells)
            . '</div>';
    }

    /**
     * Inline Confirm + Issue buttons rendered on the index row.
     * Engineer (or admin/EM) clicks once → POST to controller → reloads.
     */
    protected function renderQuickActions(): string
    {
        $user = auth()->user();
        if (!$user || !$this->resource->id) return '';

        $canAct = $this->canUserActOnItem($user, $this->resource);
        if (!$canAct) {
            // Show read-only status text.
            return '<span style="color:#9ca3af;font-style:italic;font-size:11px">'
                . __('No actions') . '</span>';
        }

        if ($this->resource->status === 'confirmed') {
            return '<span style="color:#10b981;font-weight:600;font-size:12px">&#10003; ' . __('Done') . '</span>';
        }

        $id    = (int) $this->resource->id;
        $token = csrf_token();
        $btn   = 'display:inline-block;padding:6px 14px;border:none;border-radius:6px;cursor:pointer;font-weight:600;font-size:12px;font-family:inherit;margin:2px';
        $green = $btn . ';background:#10b981;color:#fff';
        $amber = $btn . ';background:#f59e0b;color:#fff';

        $issuePrompt = addslashes(__('Describe the issue (min 5 chars):'));

        $html  = '<form method="POST" action="/ppm-items/' . $id . '/confirm" style="display:inline-block">'
            . '<input type="hidden" name="_token" value="' . $token . '">'
            . '<button type="submit" style="' . $green . '" title="' . __('Confirm Maintenance') . '">&#10003; ' . __('Confirm') . '</button>'
            . '</form>';

        $html .= '<form method="POST" action="/ppm-items/' . $id . '/issue" style="display:inline-block" '
            . 'onsubmit="var n=prompt(\'' . $issuePrompt . '\');if(!n||n.length<5){alert(\'' . addslashes(__('Need at least 5 characters.')) . '\');return false;}this.querySelector(\'[name=issue_note]\').value=n;">'
            . '<input type="hidden" name="_token" value="' . $token . '">'
            . '<input type="hidden" name="issue_note" value="">'
            . '<button type="submit" style="' . $amber . '" title="' . __('Report Issue') . '">&#9888; ' . __('Issue') . '</button>'
            . '</form>';

        return $html;
    }

    protected function canUserActOnItem($user, $item): bool
    {
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return true;
        }
        return $user->hasRole('engineer')
            && $user->engineer
            && (int) $item->engineer_id === (int) $user->engineer->id;
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new ConfirmPpmItem)->showInline()->showOnDetail(),
            (new ReportPpmIssue)->showInline()->showOnDetail(),
            (new RemindPpmEngineers),
            (new ExportPpmReport),
        ];
    }

    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request)  { return []; }
    public function cards(NovaRequest $request)   { return []; }
}
