<?php

namespace App\Support;

use App\Models\Site;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Reads the dashboard filter query params (site_id, from, to) and applies
 * them — together with the user's role-based base scope — to any Eloquent
 * query.
 *
 * Default behavior: every query is first scoped to what the current user is
 * allowed to see by their role; any explicit filter narrows on top of that.
 */
class DashboardFilters
{
    public ?int $siteId = null;
    public ?Carbon $from = null;
    public ?Carbon $to = null;

    public function __construct(?Request $request = null)
    {
        $request = $request ?: request();

        // Read from this request's query string first. If it's empty (true for
        // every Nova metric AJAX call), parse the Referer header — that's the
        // dashboard URL the request originated from, always reflecting the
        // current filter state.
        $site = $request->query('site_id');
        $from = $request->query('from');
        $to   = $request->query('to');

        if ($site === null && $from === null && $to === null) {
            $referer = $request->headers->get('referer');
            if ($referer) {
                $parts = parse_url($referer);
                if (!empty($parts['query'])) {
                    parse_str($parts['query'], $qs);
                    $site = $qs['site_id'] ?? null;
                    $from = $qs['from'] ?? null;
                    $to   = $qs['to'] ?? null;
                }
            }
        }

        if ($site !== null && $site !== '' && $site !== 'all') {
            $this->siteId = (int) $site;
        }

        try {
            $this->from = $from ? Carbon::parse($from)->startOfDay() : null;
            $this->to   = $to   ? Carbon::parse($to)->endOfDay()    : null;
        } catch (\Throwable) {
            $this->from = null;
            $this->to = null;
        }
    }

    /**
     * Apply role-based base scope + explicit filters to a Workorder query.
     */
    public function applyWorkorder(Builder $q, string $dateColumn = 'wo_date'): Builder
    {
        $this->applyWorkorderRoleScope($q);

        if ($this->from) $q->where($dateColumn, '>=', $this->from);
        if ($this->to)   $q->where($dateColumn, '<=', $this->to);

        if ($this->siteId) {
            $sid = $this->siteId;
            $q->where(function ($qq) use ($sid) {
                $qq->where('site_id', $sid)
                   ->orWhereHas('equipment', fn($e) => $e->where('site_id', $sid));
            });
        }

        return $q;
    }

    /**
     * Apply role-based base scope + explicit filters to an Equipment query.
     */
    public function applyEquipment(Builder $q, ?string $dateColumn = null): Builder
    {
        $this->applyEquipmentRoleScope($q);

        if ($dateColumn) {
            if ($this->from) $q->where($dateColumn, '>=', $this->from);
            if ($this->to)   $q->where($dateColumn, '<=', $this->to);
        }

        if ($this->siteId) {
            $q->where('site_id', $this->siteId);
        }

        return $q;
    }

    /**
     * Apply role-based base scope + explicit filters to a Purchaseorder query.
     * Scoped via the parent workorder. Date applies to the PO's own column.
     */
    public function applyPurchaseorder(Builder $q, string $dateColumn = 'created_at'): Builder
    {
        $this->applyPurchaseorderRoleScope($q);

        if ($this->from) $q->where($dateColumn, '>=', $this->from);
        if ($this->to)   $q->where($dateColumn, '<=', $this->to);

        if ($this->siteId) {
            $sid = $this->siteId;
            $q->whereHas('workorder', function ($w) use ($sid) {
                $w->where(function ($qq) use ($sid) {
                    $qq->where('site_id', $sid)
                       ->orWhereHas('equipment', fn($e) => $e->where('site_id', $sid));
                });
            });
        }

        return $q;
    }

    /**
     * Scope any model that belongs to a Workorder (purchase orders, taken
     * parts, …) by the parent work order's role scope + the zone filter.
     *
     * Dates are deliberately left to the caller — those models carry their own
     * date column, which is rarely the work order's `wo_date`.
     */
    public function applyViaWorkorder(Builder $q): Builder
    {
        $sid = $this->siteId;

        $q->whereHas('workorder', function ($w) use ($sid) {
            $this->applyWorkorderRoleScope($w);

            if ($sid) {
                $w->where(function ($qq) use ($sid) {
                    $qq->where('site_id', $sid)
                       ->orWhereHas('equipment', fn($e) => $e->where('site_id', $sid));
                });
            }
        });

        return $q;
    }

    public function hasDateRange(): bool
    {
        return $this->from !== null || $this->to !== null;
    }

    /**
     * Dashboard card drill-down: when a main-dashboard KPI card is clicked it
     * opens the matching work-order resource index carrying `quick_status`
     * (open/closed/delayed — matching the metric definitions) plus the same
     * zone/date the dashboard was filtered by. Applied ON TOP of the resource's
     * own role scope, and a no-op when none of the params are present so normal
     * browsing is unaffected. See public/js/dashboard-clicks.js.
     */
    public static function applyDrilldown(Builder $q, ?Request $request = null): void
    {
        $request = $request ?: request();

        $status = $request->query('quick_status');
        if ($status === 'open') {
            $q->where('wo_status', '!=', 'Closed');
        } elseif ($status === 'closed') {
            $q->where('wo_status', 'Closed');
        } elseif ($status === 'delayed') {
            $q->where('wo_status', '!=', 'Closed')
              ->where('wo_date', '<', now()->subDays(5)->toDateString());
        }

        $site = $request->query('site_id');
        if ($site !== null && $site !== '' && $site !== 'all') {
            $sid = (int) $site;
            $q->where(function ($qq) use ($sid) {
                $qq->where('site_id', $sid)
                   ->orWhereHas('equipment', fn ($e) => $e->where('site_id', $sid));
            });
        }

        try {
            if ($from = $request->query('from')) {
                $q->where('wo_date', '>=', Carbon::parse($from)->startOfDay());
            }
            if ($to = $request->query('to')) {
                $q->where('wo_date', '<=', Carbon::parse($to)->endOfDay());
            }
        } catch (\Throwable) {
            // ignore unparseable dates
        }
    }

    /**
     * Effective site for non-Workorder queries when no explicit filter set —
     * mainly used by callers that don't go through applyWorkorder().
     */
    public function effectiveSiteId(): ?int
    {
        if ($this->siteId) return $this->siteId;

        $user = auth()->user();
        if (!$user) return null;

        if ($user->hasRole('admin_site') && $user->site) {
            return $user->site->id;
        }

        return null;
    }

    // ──────────────────────────────────────────────────────────────────
    // Role-based base scopes — applied unconditionally so a metric only
    // ever sees the rows the user is entitled to. Filter inputs narrow.
    // ──────────────────────────────────────────────────────────────────

    protected function applyWorkorderRoleScope(Builder $q): void
    {
        $user = auth()->user();
        if (!$user) return;

        // Admin / superadmin / engineer_manager see everything by default.
        // Checked first so a multi-role user never falls through to a narrower scope.
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return;
        }

        // An engineer manager sees everything UNLESS an admin narrowed the
        // account (types / Supply sub-types / zones / sections) — then the
        // dashboard counts must match the lists, not the whole country.
        if ($user->hasRole('engineer_manager')) {
            if ($q->getModel() instanceof \App\Models\Workorder) {
                $q->withinAccessOf($user);
            }

            return;
        }

        if ($user->hasRole('admin_site') && $user->site) {
            $sid = $user->site->id;
            $q->where(function ($qq) use ($sid) {
                $qq->where('site_id', $sid)
                   ->orWhereHas('equipment', fn($e) => $e->where('site_id', $sid));
            });
            return;
        }

        if ($user->hasRole('admin_sector') && $user->sector_id) {
            $sectorId = $user->sector_id;
            $q->where(function ($qq) use ($sectorId) {
                $qq->whereHas('site', fn($s) => $s->where('sector_id', $sectorId))
                   ->orWhereHas('equipment.site', fn($s) => $s->where('sector_id', $sectorId));
            });
            return;
        }

        if ($user->hasRole('engineer') && $user->engineer) {
            $q->where('engineer_id', $user->engineer->id);
            return;
        }

        if ($user->hasRole('manager') && $user->site) {
            $sid = $user->site->id;
            $q->whereHas('user', fn($u) => $u->where('site_id', $sid));
            return;
        }

        if ($user->hasRole('user')) {
            $q->where('user_id', $user->id);
        }
        // Any other role: no extra scope — they see all (admin-equivalent fallback).
    }

    protected function applyEquipmentRoleScope(Builder $q): void
    {
        $user = auth()->user();
        if (!$user) return;

        if ($user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer')
            || $user->hasRole('engineer_manager')) {
            return;
        }

        if ($user->hasRole('admin_site') && $user->site) {
            $q->where('site_id', $user->site->id);
            return;
        }

        if ($user->hasRole('admin_sector') && $user->sector_id) {
            $sectorId = $user->sector_id;
            $q->whereHas('site', fn($s) => $s->where('sector_id', $sectorId));
            return;
        }

        if (($user->hasRole('user') || $user->hasRole('manager')) && $user->site) {
            $q->where('site_id', $user->site->id);
        }
    }

    protected function applyPurchaseorderRoleScope(Builder $q): void
    {
        $user = auth()->user();
        if (!$user) return;

        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return;
        }

        // Defer to Workorder scoping via the relation.
        $q->whereHas('workorder', function ($w) {
            $this->applyWorkorderRoleScope($w);
        });
    }

    // ──────────────────────────────────────────────────────────────────
    // Filter card metadata
    // ──────────────────────────────────────────────────────────────────

    public static function availableSites(): \Illuminate\Support\Collection
    {
        $user = auth()->user();
        if (!$user) return collect();

        $cols = ['id', 'name_ar', 'name_en'];
        $order = 'name_en';

        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return Site::orderBy($order)->get($cols);
        }

        if ($user->hasRole('admin_site') && $user->site) {
            return collect([$user->site]);
        }

        if ($user->hasRole('admin_sector') && $user->sector_id) {
            return Site::where('sector_id', $user->sector_id)->orderBy($order)->get($cols);
        }

        // Engineers / managers / users: usually their site only (if any).
        if ($user->site) {
            return collect([$user->site]);
        }

        return collect();
    }

    /**
     * Should the filter card be rendered at all?
     * Hidden for admin_site (their scope is fixed to one site).
     */
    public static function shouldShow(): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        return !$user->hasRole('admin_site');
    }

    /**
     * Whether the site dropdown should be enabled for this user.
     * Only roles with multiple sites available need the dropdown.
     */
    public static function siteFilterEnabled(): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        return $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager')
            || $user->hasRole('admin_sector');
    }
}
