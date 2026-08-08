<?php

namespace App\Support;

use App\Models\Purchaseorder;
use App\Models\SparepartTakepart;
use Illuminate\Support\Facades\DB;

/**
 * The 5M annual maintenance budget — single source of truth.
 *
 * Money is only ever drawn down by a **Corrective** work order: once its cost
 * is approved, both the spare parts issued against it and the purchase orders
 * raised for it are spend. Parts/POs attached to PPM, Supply or Services work
 * orders are NOT part of this budget.
 *
 * Both the printed work-order report and the dashboard budget card read from
 * here, so the two can never drift apart again — the dashboard card used to
 * count purchase orders ONLY (ignoring spare parts entirely, which is where
 * nearly all the spend actually lives), so it kept showing the full 5M.
 */
class MaintenanceBudget
{
    /** Annual ceiling, in SR. */
    public const TOTAL = 5000000;

    /**
     * Value of spare parts issued against Corrective work orders.
     *
     * `sparepart_takepart` has no aggregate-friendly total column, so the
     * per-row taken_price × taken_qty is summed in the database.
     */
    public static function spentOnParts(?int $year = null, ?DashboardFilters $filters = null): float
    {
        $q = SparepartTakepart::query()
            ->whereHas('workorder', fn ($w) => $w->where('type', 'Corrective'));

        self::scope($q, $year, $filters, 'sparepart_takepart.created_at');

        return (float) $q->sum(DB::raw('COALESCE(taken_price, 0) * COALESCE(taken_qty, 0)'));
    }

    /** Value of purchase orders raised for Corrective work orders. */
    public static function spentOnPurchaseOrders(?int $year = null, ?DashboardFilters $filters = null): float
    {
        $q = Purchaseorder::query()
            ->where('po_status', '<>', 'Canceled')
            ->whereHas('workorder', fn ($w) => $w->where('type', 'Corrective'));

        self::scope($q, $year, $filters, 'purchaseorders.created_at');

        return (float) $q->sum('po_price');
    }

    /**
     * Full budget picture: total / spent / remaining / parts / po / percent.
     *
     * @param  int|null  $year  defaults to the current year
     * @param  DashboardFilters|null  $filters  optional zone + date narrowing
     *                                          (a date range overrides $year)
     */
    public static function summary(?int $year = null, ?DashboardFilters $filters = null): array
    {
        $parts = self::spentOnParts($year, $filters);
        $po    = self::spentOnPurchaseOrders($year, $filters);
        $spent = $parts + $po;

        return [
            'total'     => self::TOTAL,
            'spent'     => $spent,
            // Deliberately NOT clamped at zero — an overrun has to stay visible
            // on both the report and the dashboard card.
            'remaining' => self::TOTAL - $spent,
            'parts'     => $parts,
            'po'        => $po,
            'percent'   => self::TOTAL > 0 ? round($spent / self::TOTAL * 100, 1) : 0,
        ];
    }

    /**
     * Narrow a spend query by year, and by the dashboard's zone/date filters
     * when present. An explicit date range wins over the year.
     */
    private static function scope($q, ?int $year, ?DashboardFilters $filters, string $dateColumn): void
    {
        // Role scope + zone, both resolved through the parent work order —
        // so an admin_site sees their site's drawdown, not the national one.
        $filters?->applyViaWorkorder($q);

        if ($filters?->hasDateRange()) {
            if ($filters->from) {
                $q->where($dateColumn, '>=', $filters->from);
            }
            if ($filters->to) {
                $q->where($dateColumn, '<=', $filters->to);
            }

            return;
        }

        $q->whereYear($dateColumn, $year ?: now()->year);
    }
}
