<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PDF;

class ReportPrintController extends Controller
{
    public function attendance(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        [$from, $to, $label, $labelPretty] = $this->resolveRange($request);

        $query = Attendance::with(['engineer.site', 'engineer.enggroup', 'user.site'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        [$query, $scopeLabel] = $this->applyAttendanceScope($query, $user);

        // One person only: `person` = e-{engineer id} | u-{user id}. Applied on
        // top of the role scope, so it can narrow the report but never widen it.
        if (preg_match('/^([eu])-(\d+)$/', (string) $request->input('person'), $m)) {
            if ($m[1] === 'e') {
                $query->where('engineer_id', (int) $m[2]);
                $person = \App\Models\Engineer::find((int) $m[2]);
                $scopeLabel = 'Engineer: ' . ($person?->name_ar ?: $person?->name_en ?: '#' . $m[2]);
            } else {
                $query->where('user_id', (int) $m[2])->whereNull('engineer_id');
                $scopeLabel = 'User: ' . (\App\Models\User::find((int) $m[2])?->name ?: '#' . $m[2]);
            }
        }

        $attendances = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();

        if ($request->input('format') === 'xlsx') {
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\AttendanceReportExport($attendances),
                'attendance-report-' . $label . '.xlsx'
            );
        }

        $stats = [
            'total'         => $attendances->count(),
            'present'       => $attendances->where('status', 'Present')->count(),
            'late'          => $attendances->where('status', 'Late')->count(),
            'absent'        => $attendances->where('status', 'Absent')->count(),
            'leave'         => $attendances->where('status', 'Leave')->count(),
            'half'          => $attendances->where('status', 'Half Day')->count(),
            'unique_people' => $attendances
                ->filter(fn ($a) => $a->engineer_id || $a->user_id)
                ->groupBy(fn ($a) => $a->engineer_id ? 'e-' . $a->engineer_id : 'u-' . $a->user_id)
                ->count(),
            'days_covered'  => $from->diffInDays($to) + 1,
        ];

        $project = Project::first();

        $pdf = PDF::loadView('attendances.areport', [
            'attendances' => $attendances,
            'project'     => $project,
            'stats'       => $stats,
            'from'        => $from,
            'to'          => $to,
            'labelPretty' => $labelPretty,
            'scopeLabel'  => $scopeLabel,
        ], [], [
            'title'         => 'Attendance Report',
            'orientation'   => 'L',
            'mode'          => 'utf-8',
            'margin_top'    => 14,
            'margin_bottom' => 14,
        ]);

        return $pdf->download('attendance-report-' . $label . '.pdf');
    }

    /**
     * Inventory report (تقرير المخزون): every warehouse item with its balance,
     * what is reserved for approved requests, what came in and went out during
     * the chosen period, its value, and whether it is low / out / stagnant.
     * `view` narrows it (all | low | out | stagnant); `format=xlsx` for Excel.
     */
    public function inventory(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);
        abort_unless(\App\Support\Inventory::ready(), 503, 'Inventory tables are not installed.');

        [$from, $to, $label, $labelPretty] = $this->resolveRange($request);
        $categories = \App\Support\Inventory::CATEGORIES;
        $cat = array_key_exists((string) $request->input('cat'), $categories) ? $request->input('cat') : 'all';
        $views = [
            'all'      => 'كل الأصناف / All items',
            'low'      => 'المنخفضة فقط / Low stock only',
            'out'      => 'غير المتوفرة فقط / Out of stock only',
            'stagnant' => 'الراكدة فقط / No movement only',
        ];
        $view = array_key_exists((string) $request->input('view'), $views) ? $request->input('view') : 'all';

        $moves = \App\Models\SupplyMovement::whereBetween('created_at', [$from, $to])
            ->selectRaw('supply_id, SUM(CASE WHEN qty > 0 THEN qty ELSE 0 END) as qty_in, SUM(CASE WHEN qty < 0 THEN -qty ELSE 0 END) as qty_out')
            ->groupBy('supply_id')->get()->keyBy('supply_id');
        $lastMoves = \App\Models\SupplyMovement::selectRaw('supply_id, MAX(created_at) as last_at')
            ->groupBy('supply_id')->pluck('last_at', 'supply_id');
        $reserved = \App\Support\Inventory::reserved();

        $sections = [];
        $totals = ['items' => 0, 'value' => 0.0, 'in' => 0, 'out' => 0, 'low' => 0, 'out_of_stock' => 0, 'stagnant' => 0];

        $supplies = \App\Models\Supply::query()
            ->when($cat !== 'all', fn ($q) => $cat === 'general'
                ? $q->where(fn ($g) => $g->where('category', 'general')->orWhereNull('category'))
                : $q->where('category', $cat))
            ->orderBy('category')->orderBy('group_name')->orderBy('name_en')->get();

        foreach ($supplies as $supply) {
            $qty = (int) $supply->qty;
            $min = (int) $supply->min_qty;
            $held = (int) ($reserved[$supply->id] ?? 0);
            $in = (int) ($moves[$supply->id]->qty_in ?? 0);
            $out = (int) ($moves[$supply->id]->qty_out ?? 0);
            // Stagnant: stock sitting on the shelf that nothing touched in the period.
            $stagnant = $qty > 0 && $in === 0 && $out === 0;

            if ($qty <= 0) {
                [$status, $class, $kind] = ['غير متوفر', 'out', 'out'];
            } elseif ($qty <= $min) {
                [$status, $class, $kind] = ['منخفض', 'low', 'low'];
            } elseif ($stagnant) {
                [$status, $class, $kind] = ['راكد', 'muted', 'stagnant'];
            } else {
                [$status, $class, $kind] = ['متوفر', 'ok', 'ok'];
            }

            if ($view === 'stagnant' ? ! $stagnant : ($view !== 'all' && $kind !== $view)) {
                continue;
            }

            $value = max(0, $qty) * (float) $supply->price;
            $key = $supply->category ?: 'general';

            $sections[$key] ??= ['label' => $categories[$key] ?? $key, 'rows' => [], 'value' => 0.0];
            $sections[$key]['rows'][] = [
                'name'         => $supply->name_ar && $supply->name_ar !== $supply->name_en ? $supply->name_ar . ' / ' . $supply->name_en : $supply->name_en,
                'group'        => $supply->category === 'ink' ? null : $supply->group_name,
                'qty'          => $qty,
                'reserved'     => $held,
                'available'    => max(0, $qty - $held),
                'min'          => $min,
                'in'           => $in,
                'out'          => $out,
                'value'        => $value,
                'last_move'    => isset($lastMoves[$supply->id]) ? \Carbon\Carbon::parse($lastMoves[$supply->id])->format('Y-m-d') : null,
                'status'       => $status,
                'status_class' => $class,
            ];
            $sections[$key]['value'] += $value;

            $totals['items']++;
            $totals['value'] += $value;
            $totals['in'] += $in;
            $totals['out'] += $out;
            $totals['low'] += $kind === 'low' ? 1 : 0;
            $totals['out_of_stock'] += $kind === 'out' ? 1 : 0;
            $totals['stagnant'] += $stagnant ? 1 : 0;
        }

        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($sections as $section) {
                foreach ($section['rows'] as $row) {
                    $rows[] = [$section['label'], $row['name'], $row['group'], $row['qty'], $row['reserved'], $row['available'],
                        $row['min'], $row['in'], $row['out'], round($row['value'], 2), $row['last_move'], $row['status']];
                }
            }

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\ArrayReportExport(
                    ['Category / الفئة', 'Item / الصنف', 'Group / المجموعة', 'On hand / الرصيد', 'Reserved / محجوز', 'Available / متاح',
                        'Min / الحد الأدنى', 'In / وارد', 'Out / منصرف', 'Value SAR / القيمة', 'Last movement / آخر حركة', 'Status / الحالة'],
                    $rows
                ),
                'inventory-report-' . $label . '.xlsx'
            );
        }

        $pdf = PDF::loadView('reports.inventory-report', [
            'sections'    => array_values($sections),
            'totals'      => $totals,
            'catLabel'    => $cat === 'all' ? 'كل الفئات / All categories' : $categories[$cat],
            'viewLabel'   => $views[$view],
            'project'     => Project::first(),
            'labelPretty' => $labelPretty,
        ], [], [
            'title'         => 'Inventory Report',
            'orientation'   => 'L',
            'mode'          => 'utf-8',
            'margin_top'    => 14,
            'margin_bottom' => 14,
        ]);

        return $pdf->download('inventory-report-' . $cat . '-' . $label . '.pdf');
    }

    /**
     * Who the attendance report can be narrowed to — everyone with attendance
     * rows inside the requester's own scope. Feeds the picker in the modal.
     */
    public function attendancePeople(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        [$query] = $this->applyAttendanceScope(Attendance::query(), $user);

        $pairs = $query->select('engineer_id', 'user_id')->distinct()->get();

        $engineers = \App\Models\Engineer::whereIn('id', $pairs->pluck('engineer_id')->filter()->unique())
            ->get(['id', 'name_ar', 'name_en'])
            ->map(fn ($e) => ['id' => 'e-' . $e->id, 'name' => ($e->name_ar ?: $e->name_en) . ' — مهندس']);

        $users = \App\Models\User::whereIn('id', $pairs->whereNull('engineer_id')->pluck('user_id')->filter()->unique())
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => 'u-' . $u->id, 'name' => $u->name]);

        return response()->json($engineers->concat($users)->sortBy('name')->values());
    }

    /**
     * Admin work-order report — merges Repair (Corrective), Consumables
     * (Supply: ink/gas/consumable), IT (Services) and PPM orders, with spare
     * parts + cost against the 5M budget, and delayed/urgent flags. Styled
     * like the attendance report.
     */
    public function workorders(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

        [$from, $to, $label, $labelPretty] = $this->resolveRange($request);
        $typeFilter     = $request->input('wo_type', 'all');    // all|Corrective|Supply|Services|PPM
        $statusFilter   = $request->input('status', 'all');     // all|open|closed|delayed|urgent
        $priorityFilter = $request->input('priority', 'all');   // all|Urgent|Normal
        $siteId         = $request->input('site_id');

        $query = \App\Models\Workorder::with(['equipment.equipname', 'equipment.site', 'site', 'engineer', 'usedparts.sparepart'])
            ->whereBetween('wo_date', [$from, $to]);

        if (in_array($typeFilter, ['Corrective', 'Supply', 'Services', 'PPM'], true)) {
            $query->where('type', $typeFilter);
        }

        // Zone/site filter — match the workorder's own site_id OR its equipment's site.
        if ($siteId) {
            $query->where(function ($q) use ($siteId) {
                $q->where('site_id', $siteId)
                  ->orWhereHas('equipment', fn ($e) => $e->where('site_id', $siteId));
            });
        }

        if (in_array($priorityFilter, ['Urgent', 'Normal'], true)) {
            $query->where('priority', $priorityFilter);
        }

        // Open/closed can be filtered in SQL; delayed/urgent are computed below.
        if ($statusFilter === 'open') {
            $query->where('wo_status', '!=', 'Closed');
        } elseif ($statusFilter === 'closed') {
            $query->where('wo_status', 'Closed');
        }

        $workorders = $query->orderBy('wo_date', 'desc')->orderBy('id', 'desc')->get();

        // Per-workorder spare-parts cost (taken_price × taken_qty) + delayed flag.
        $fiveDaysAgo = now()->subDays(5);
        $monthStart  = now()->startOfMonth();
        $workorders->each(function ($wo) use ($fiveDaysAgo, $monthStart) {
            $wo->parts_cost  = $wo->usedparts->sum(fn ($p) => (float) $p->taken_price * (int) $p->taken_qty);
            $wo->parts_units = $wo->usedparts->sum('taken_qty');

            $open = $wo->wo_status !== 'Closed';
            $wo->is_delayed = $open && (
                ($wo->type === 'Corrective' && $wo->wo_date && $wo->wo_date->lt($fiveDaysAgo)) ||
                ($wo->type === 'PPM'        && $wo->wo_date && $wo->wo_date->lt($monthStart))
            );
            $wo->is_urgent = $wo->priority === 'Urgent' && $open;
        });

        // Computed-status filters applied after the delayed/urgent flags exist.
        if ($statusFilter === 'delayed') {
            $workorders = $workorders->filter->is_delayed->values();
        } elseif ($statusFilter === 'urgent') {
            $workorders = $workorders->filter->is_urgent->values();
        }

        // Active-filter summary for the report header.
        $zoneName = null;
        if ($siteId) {
            $site = \App\Models\Site::find($siteId);
            $zoneName = $site ? ($site->name_ar ?: $site->name_en ?: ('Site #' . $siteId)) : ('Site #' . $siteId);
        }
        $statusLabels = [
            'open' => 'Open / مفتوحة', 'closed' => 'Closed / مغلقة',
            'delayed' => 'Delayed / متأخرة', 'urgent' => 'Urgent / عاجلة',
        ];
        $activeFilters = [
            'zone'     => $zoneName,
            'status'   => $statusLabels[$statusFilter] ?? null,
            'priority' => in_array($priorityFilter, ['Urgent', 'Normal'], true) ? $priorityFilter : null,
        ];

        $byType = fn ($t) => $workorders->where('type', $t)->count();

        $stats = [
            'total'        => $workorders->count(),
            'repair'       => $byType('Corrective'),
            'consumables'  => $byType('Supply'),
            'it'           => $byType('Services'),
            'ppm'          => $byType('PPM'),
            'delayed'      => $workorders->where('is_delayed', true)->count(),
            'urgent'       => $workorders->where('is_urgent', true)->count(),
            'closed'       => $workorders->where('wo_status', 'Closed')->count(),
            'parts_cost'   => $workorders->sum('parts_cost'),
        ];

        // 5M maintenance budget (year-to-date). Only Corrective (Repair) work
        // orders draw down the budget — parts taken and purchase orders tied to
        // a non-corrective WO (PPM / Supply / Services) are excluded.
        // Shared with the dashboard card so both always show the same number.
        $budget = \App\Support\MaintenanceBudget::summary();

        $typeLabels = [
            'Corrective' => 'Repair / إصلاح',
            'Supply'     => 'Consumables / مستهلكات',
            'Services'   => 'IT / خدمات',
            'PPM'        => 'PPM / وقائية',
        ];

        // Excel twin of the PDF — same rows, same columns.
        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($workorders->values() as $i => $wo) {
                $woSite = $wo->site ?? optional($wo->equipment)->site;
                $rows[] = [
                    $i + 1,
                    $wo->id,
                    ($typeLabels[$wo->type] ?? $wo->type) . ($wo->type === 'Supply' && $wo->supply_type ? ' (' . $wo->supply_type . ')' : ''),
                    $wo->priority,
                    $wo->wo_status,
                    optional($wo->equipment)->code,
                    optional(optional($wo->equipment)->equipname)->name_en ?? optional($wo->equipment)->model,
                    $woSite ? ($woSite->name_ar ?: $woSite->name_en) : null,
                    optional($wo->wo_date)->format('Y-m-d'),
                    optional($wo->closed_at)->format('Y-m-d'),
                    optional($wo->engineer)->name_en,
                    $wo->parts_units ?: null,
                    $wo->parts_cost ?: null,
                    trim(($wo->is_delayed ? 'Delayed ' : '') . ($wo->is_urgent ? 'Urgent' : '')),
                ];
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['#', 'WO #', 'Type / النوع', 'Priority / الأولوية', 'Status / الحالة', 'Code / الكود', 'Equipment / الجهاز', 'Zone / المنطقة',
                    'Date / التاريخ', 'Closed / الإغلاق', 'Engineer / المهندس', 'Parts / القطع', 'Parts cost SAR / تكلفة القطع', 'Flags'],
                $rows
            ), 'workorders-report-' . $label . '.xlsx');
        }

        $pdf = PDF::loadView('reports.workorders-report', [
            'workorders'  => $workorders,
            'project'     => Project::first(),
            'stats'       => $stats,
            'budget'      => $budget,
            'typeLabels'  => $typeLabels,
            'from'          => $from,
            'to'            => $to,
            'labelPretty'   => $labelPretty,
            'typeFilter'    => $typeFilter,
            'activeFilters' => $activeFilters,
        ], [], [
            'title'         => 'Work Orders Report',
            'orientation'   => 'L',
            'mode'          => 'utf-8',
            'margin_top'    => 14,
            'margin_bottom' => 14,
        ]);

        return $pdf->download('workorders-report-' . $label . '.pdf');
    }

    /**
     * Admin consumption report — aggregates ACTUAL consumption from Supply work
     * orders (supply_type = gas / ink / consumable) per item: each gas type,
     * each ink cartridge+color, each consumable. Shows Requested (all supply
     * WOs in range) vs Delivered (Closed WOs) side by side, with an overall
     * totals table + a per-region breakdown, filterable by category and zone.
     */
    public function consumption(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

        [$from, $to, $label, $labelPretty] = $this->resolveRange($request);
        $cat    = $request->input('cat', 'all');   // all|gas|ink|consumable
        $siteId = $request->input('site_id');

        $categories = [
            'gas'        => 'الغازات / Gas',
            'ink'        => 'الأحبار / Ink',
            'consumable' => 'المستهلكات / Consumables',
        ];
        $catsToShow = array_key_exists($cat, $categories) ? [$cat] : array_keys($categories);

        $query = \App\Models\Workorder::with(['equipment.site', 'site'])
            ->where('type', 'Supply')
            ->whereIn('supply_type', $catsToShow)
            ->whereBetween('wo_date', [$from, $to]);

        if ($siteId) {
            $query->where(function ($q) use ($siteId) {
                $q->where('site_id', $siteId)
                  ->orWhereHas('equipment', fn ($e) => $e->where('site_id', $siteId));
            });
        }

        $workorders = $query->get();

        // totals[cat][itemKey] = ['req','del','req_wos'[],'del_wos'[]]
        // regionData[cat][regionId][itemKey] = ['req','del']
        $totals = [];
        $regionData = [];
        $regionNames = [];
        $woCount = 0;

        foreach ($workorders as $wo) {
            $st = $wo->supply_type;
            if (! in_array($st, $catsToShow, true)) {
                continue;
            }

            $lines = $this->consumptionLines($wo, $st);
            if (empty($lines)) {
                continue;
            }
            $woCount++;

            $delivered = $wo->wo_status === 'Closed';
            $rid = $wo->site_id ?: (optional($wo->equipment)->site_id ?: 0);
            if (! isset($regionNames[$rid])) {
                if ($rid === 0) {
                    $regionNames[$rid] = 'غير محدد / Unassigned';
                } else {
                    $site = $wo->site ?: optional($wo->equipment)->site;
                    $regionNames[$rid] = $site
                        ? ($site->name_ar ?: $site->name_en ?: ('Site #' . $rid))
                        : ('Site #' . $rid);
                }
            }

            foreach ($lines as $key => $qty) {
                if (! isset($totals[$st][$key])) {
                    $totals[$st][$key] = ['req' => 0, 'del' => 0, 'req_wos' => [], 'del_wos' => []];
                }
                $totals[$st][$key]['req'] += $qty;
                $totals[$st][$key]['req_wos'][$wo->id] = true;

                if (! isset($regionData[$st][$rid][$key])) {
                    $regionData[$st][$rid][$key] = ['req' => 0, 'del' => 0];
                }
                $regionData[$st][$rid][$key]['req'] += $qty;

                if ($delivered) {
                    $totals[$st][$key]['del'] += $qty;
                    $totals[$st][$key]['del_wos'][$wo->id] = true;
                    $regionData[$st][$rid][$key]['del'] += $qty;
                }
            }
        }

        // Shape into view-friendly, sorted sections.
        $sections = [];
        foreach ($catsToShow as $st) {
            $items = [];
            foreach (($totals[$st] ?? []) as $key => $v) {
                $items[] = [
                    'name'    => $key,
                    'req'     => $v['req'],
                    'del'     => $v['del'],
                    'req_wos' => count($v['req_wos']),
                    'del_wos' => count($v['del_wos']),
                ];
            }
            usort($items, fn ($a, $b) => $b['req'] <=> $a['req']);

            $regions = [];
            foreach (($regionData[$st] ?? []) as $rid => $itemMap) {
                $ritems = [];
                $rReq = 0;
                $rDel = 0;
                foreach ($itemMap as $key => $v) {
                    $ritems[] = ['name' => $key, 'req' => $v['req'], 'del' => $v['del']];
                    $rReq += $v['req'];
                    $rDel += $v['del'];
                }
                usort($ritems, fn ($a, $b) => $b['req'] <=> $a['req']);
                $regions[] = [
                    'name'  => $regionNames[$rid] ?? ('Site #' . $rid),
                    'items' => $ritems,
                    'req'   => $rReq,
                    'del'   => $rDel,
                ];
            }
            usort($regions, fn ($a, $b) => $b['req'] <=> $a['req']);

            $sections[$st] = [
                'label'     => $categories[$st],
                'items'     => $items,
                'regions'   => $regions,
                'total_req' => array_sum(array_column($items, 'req')),
                'total_del' => array_sum(array_column($items, 'del')),
            ];
        }

        $zoneName = null;
        if ($siteId) {
            $site = \App\Models\Site::find($siteId);
            $zoneName = $site ? ($site->name_ar ?: $site->name_en ?: ('Site #' . $siteId)) : ('Site #' . $siteId);
        }

        // Excel: one row per item (overall), then one per item per region.
        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($sections as $section) {
                foreach ($section['items'] as $item) {
                    $rows[] = [$section['label'], 'الكل / All regions', $item['name'], $item['req'], $item['del'], max(0, $item['req'] - $item['del'])];
                }
                foreach ($section['regions'] as $region) {
                    foreach ($region['items'] as $item) {
                        $rows[] = [$section['label'], $region['name'], $item['name'], $item['req'], $item['del'], max(0, $item['req'] - $item['del'])];
                    }
                }
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['Category / الفئة', 'Region / المنطقة', 'Item / الصنف', 'Requested / المطلوب', 'Delivered / المستلم', 'Pending / قيد التوريد'],
                $rows
            ), 'consumption-report-' . $cat . '-' . $label . '.xlsx');
        }

        $pdf = PDF::loadView('reports.consumption-report', [
            'sections'    => $sections,
            'categories'  => $categories,
            'cat'         => $cat,
            'catLabel'    => array_key_exists($cat, $categories) ? $categories[$cat] : 'الكل / All categories',
            'zoneName'    => $zoneName,
            'woCount'     => $woCount,
            'project'     => Project::first(),
            'from'        => $from,
            'to'          => $to,
            'labelPretty' => $labelPretty,
        ], [], [
            'title'         => 'Consumption Report',
            'orientation'   => 'P',
            'mode'          => 'utf-8',
            'margin_top'    => 14,
            'margin_bottom' => 14,
        ]);

        return $pdf->download('consumption-report-' . $cat . '-' . $label . '.pdf');
    }

    /**
     * Admin PPM (preventive-maintenance) report — the monthly PPM cycles that
     * fall within the period, each scheduled device with its status
     * (pending / confirmed / issue), engineer and region. Summary + a per-region
     * breakdown, filterable by zone and status. Data source = PpmCycle /
     * PpmCycleItem (the live PPM flow). See [[project_ppm_monthly_notification]].
     */
    public function ppm(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

        [$from, $to, $label, $labelPretty] = $this->resolveRange($request);
        $siteId       = $request->input('site_id');
        $statusFilter = $request->input('ppm_status', 'all'); // all|pending|confirmed|issue

        // Cycles whose month (1st of month) falls within the selected period.
        $cycleIds = \App\Models\PpmCycle::orderBy('year')->orderBy('month')->get()
            ->filter(function ($c) use ($from, $to) {
                $d = Carbon::create($c->year, $c->month, 1);
                return $d->betweenIncluded($from->copy()->startOfMonth(), $to->copy()->endOfMonth());
            })
            ->pluck('id');

        $items = collect();
        if ($cycleIds->isNotEmpty()) {
            $items = \App\Models\PpmCycleItem::whereIn('cycle_id', $cycleIds)
                ->with(['equipment.site', 'equipment.equipname', 'engineer', 'cycle'])
                ->get();
        }

        if ($siteId) {
            $items = $items->filter(fn ($i) => (int) optional($i->equipment)->site_id === (int) $siteId);
        }
        if (in_array($statusFilter, ['pending', 'confirmed', 'issue'], true)) {
            $items = $items->where('status', $statusFilter);
        }
        $items = $items->values();

        $stats = [
            'total'     => $items->count(),
            'confirmed' => $items->where('status', 'confirmed')->count(),
            'pending'   => $items->where('status', 'pending')->count(),
            'issue'     => $items->where('status', 'issue')->count(),
        ];
        $stats['completion'] = $stats['total'] > 0 ? round($stats['confirmed'] / $stats['total'] * 100, 1) : 0;

        // Per-region breakdown.
        $byRegion = [];
        foreach ($items as $it) {
            $site = optional($it->equipment)->site;
            $rid  = $site->id ?? 0;
            if (! isset($byRegion[$rid])) {
                $byRegion[$rid] = [
                    'name'      => $site ? ($site->name_ar ?: $site->name_en ?: ('Site #' . $rid)) : 'غير محدد / Unassigned',
                    'total'     => 0, 'confirmed' => 0, 'pending' => 0, 'issue' => 0,
                ];
            }
            $byRegion[$rid]['total']++;
            $byRegion[$rid][$it->status] = ($byRegion[$rid][$it->status] ?? 0) + 1;
        }
        $regions = array_values($byRegion);
        foreach ($regions as &$r) {
            $r['completion'] = $r['total'] > 0 ? round($r['confirmed'] / $r['total'] * 100, 1) : 0;
        }
        unset($r);
        usort($regions, fn ($a, $b) => $b['total'] <=> $a['total']);

        // Detail rows, grouped by region then equipment code.
        $rows = $items->sortBy([
            fn ($a, $b) => strcmp((string) optional(optional($a->equipment)->site)->name_ar, (string) optional(optional($b->equipment)->site)->name_ar),
            fn ($a, $b) => strcmp((string) optional($a->equipment)->code, (string) optional($b->equipment)->code),
        ])->values();

        $zoneName = null;
        if ($siteId) {
            $site = \App\Models\Site::find($siteId);
            $zoneName = $site ? ($site->name_ar ?: $site->name_en ?: ('Site #' . $siteId)) : ('Site #' . $siteId);
        }

        $statusLabels = [
            'all'       => 'الكل / All',
            'pending'   => 'قيد الانتظار / Pending',
            'confirmed' => 'مؤكدة / Confirmed',
            'issue'     => 'بها ملاحظة / Issue',
        ];

        if ($request->input('format') === 'xlsx') {
            $excel = [];
            foreach ($rows as $i => $it) {
                $eq = $it->equipment;
                $excel[] = [
                    $i + 1,
                    optional($eq)->code,
                    optional(optional($eq)->equipname)->name_en ?? optional($eq)->model,
                    optional(optional($eq)->site)->name_ar ?? optional(optional($eq)->site)->name_en,
                    optional($it->engineer)->name_ar ?? optional($it->engineer)->name_en,
                    optional($it->cycle)->label,
                    $statusLabels[$it->status] ?? $it->status,
                    $it->status === 'confirmed' && $it->confirmed_at ? \Carbon\Carbon::parse($it->confirmed_at)->format('Y-m-d') : null,
                    $it->status === 'issue' ? $it->issue_note : $it->notes,
                ];
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['#', 'Code / كود الجهاز', 'Device / اسم الجهاز', 'Region / المنطقة', 'Engineer / المهندس', 'Month / الشهر',
                    'Status / الحالة', 'Confirmed on / تاريخ التأكيد', 'Note / ملاحظة'],
                $excel
            ), 'ppm-report-' . $label . '.xlsx');
        }

        // A full year is 3,000+ rows — more HTML than mPDF's regex pass accepts
        // by default ("larger than pcre.backtrack_limit"), which was a 500.
        @ini_set('pcre.backtrack_limit', '20000000');
        @set_time_limit(300);

        $pdf = PDF::loadView('reports.ppm-report', [
            'rows'         => $rows,
            'regions'      => $regions,
            'stats'        => $stats,
            'zoneName'     => $zoneName,
            'statusFilter' => $statusFilter,
            'statusLabel'  => $statusLabels[$statusFilter] ?? $statusLabels['all'],
            'project'      => Project::first(),
            'from'         => $from,
            'to'           => $to,
            'labelPretty'  => $labelPretty,
        ], [], [
            'title'         => 'PPM Report',
            'orientation'   => 'L',
            'mode'          => 'utf-8',
            'margin_top'    => 14,
            'margin_bottom' => 14,
        ]);

        return $pdf->download('ppm-report-' . $label . '.pdf');
    }

    /**
     * Extract [itemKey => qty] consumed by a single supply work order, merged by
     * key. Gas → per gas type; Ink → per "cartridge — color"; Consumable → per
     * item name. Legacy ink records (single qty + extra black) fold into the
     * cartridge name. See [[project_workorder_supply_sync]].
     */
    private function consumptionLines($wo, string $st): array
    {
        $lines = [];

        if ($st === 'gas') {
            foreach ((array) $wo->gas_items as $group) {
                $gases = $group['gases'] ?? [];
                if (! empty($gases)) {
                    foreach ($gases as $g) {
                        $k = trim((string) ($g['gas_type'] ?? ''));
                        if ($k === '') {
                            continue;
                        }
                        $lines[$k] = ($lines[$k] ?? 0) + intval($g['quantity'] ?? 0);
                    }
                } elseif (! empty($group['gas_type'])) {
                    $k = trim((string) $group['gas_type']);
                    $lines[$k] = ($lines[$k] ?? 0) + intval($group['quantity'] ?? 0);
                }
            }
        } elseif ($st === 'ink') {
            foreach ((array) $wo->ink_printers as $entry) {
                $base = trim((string) ($entry['ink'] ?? '')) ?: '-';
                if (! empty($entry['colors']) && is_array($entry['colors'])) {
                    foreach ($entry['colors'] as $c) {
                        $k = $base . ' — ' . \App\Models\Workorder::inkColorLabel($c['color'] ?? '');
                        $lines[$k] = ($lines[$k] ?? 0) + intval($c['qty'] ?? 0);
                    }
                } else {
                    $q = intval($entry['qty'] ?? 0);
                    if (! empty($entry['extra_black'])) {
                        $q += intval($entry['extra_black_qty'] ?? 0);
                    }
                    if ($q > 0) {
                        $lines[$base] = ($lines[$base] ?? 0) + $q;
                    }
                }
            }
        } elseif ($st === 'consumable') {
            foreach ((array) $wo->consumable_items as $group) {
                foreach (($group['consumables'] ?? []) as $item) {
                    $k = trim((string) ($item['name'] ?? ''));
                    if ($k === '') {
                        continue;
                    }
                    $lines[$k] = ($lines[$k] ?? 0) + intval($item['quantity'] ?? 0);
                }
            }
        }

        return $lines;
    }

    /**
     * The 16 forensic regions in the official "نموذج إنجاز العمل" order, each
     * with its printed label and its fixed contract weight (النسبة المئوية
     * المقررة). Weights sum to 100. `site_id` links the row to a Site for
     * future auto-computation; the labels/weights are contract constants taken
     * from the approved template (نموذج انجاز عمل.doc).
     *
     * @return array<int, array{site_id:int, label:string, approved:float}>
     */
    private function completionRegions(): array
    {
        return [
            ['site_id' => 5,  'label' => 'الإدارة العامة للأدلة الجنائية',        'approved' => 28],
            ['site_id' => 6,  'label' => 'الأدلة بشرطة المنطقة الشرقية',          'approved' => 8],
            ['site_id' => 8,  'label' => 'الأدلة بشرطة محافظة جدة',               'approved' => 9],
            ['site_id' => 14, 'label' => 'الأدلة بشرطة منطقة الرياض',             'approved' => 7],
            ['site_id' => 10, 'label' => 'الأدلة بشرطة منطقة المدينة المنورة',     'approved' => 6],
            ['site_id' => 11, 'label' => 'الأدلة بشرطة العاصمة المقدسة',          'approved' => 4],
            ['site_id' => 13, 'label' => 'الأدلة بشرطة منطقة القصيم',             'approved' => 3],
            ['site_id' => 7,  'label' => 'الأدلة بشرطة منطقة حائل',               'approved' => 4],
            ['site_id' => 16, 'label' => 'الأدلة بشرطة محافظة الطائف',            'approved' => 4],
            ['site_id' => 2,  'label' => 'الأدلة بشرطة منطقة الباحة',             'approved' => 3],
            ['site_id' => 1,  'label' => 'الأدلة بشرطة منطقة عسير',               'approved' => 7],
            ['site_id' => 9,  'label' => 'الأدلة بشرطة منطقة جازان',              'approved' => 4],
            ['site_id' => 12, 'label' => 'الأدلة بشرطة منطقة نجران',              'approved' => 5],
            ['site_id' => 3,  'label' => 'الأدلة بشرطة منطقة الجوف',              'approved' => 3],
            ['site_id' => 4,  'label' => 'الأدلة بشرطة المنطقة الشمالية',          'approved' => 2],
            ['site_id' => 15, 'label' => 'الأدلة بشرطة منطقة تبوك',               'approved' => 3],
        ];
    }

    /**
     * Editable "ملخص إنجاز العمل" (Work Completion Summary / contractor claim)
     * form: every region pre-filled with its contract % and 100% completion.
     * The admin adjusts any cell + the claim metadata, then clicks Print All.
     */
    public function completionSummaryForm(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

        $project = Project::first();

        // Optional ?month&year (e.g. from the Completion Rate Reports action):
        // pull each region's completion rate from the engineers' monthly reports.
        $month = (int) $request->query('month');
        $year  = (int) $request->query('year');
        $hasPeriod   = $month >= 1 && $month <= 12 && $year >= 2000;
        $ratesBySite = $hasPeriod ? $this->regionRatesForMonth($year, $month) : [];

        // Each region's completion rate defaults to its rollup value when reports
        // exist for that month, otherwise 100% (still editable before printing).
        $regions = array_map(function ($r) use ($ratesBySite) {
            $r['rate'] = array_key_exists($r['site_id'], $ratesBySite) ? $ratesBySite[$r['site_id']] : 100;
            $r['auto'] = array_key_exists($r['site_id'], $ratesBySite);
            return $r;
        }, $this->completionRegions());

        $periodStart = $hasPeriod ? Carbon::create($year, $month, 1) : now();

        return view('reports.completion-summary-form', [
            'regions'   => $regions,
            'hasPeriod' => $hasPeriod,
            'selMonth'  => $hasPeriod ? $month : (int) now()->month,
            'selYear'   => $hasPeriod ? $year : (int) now()->year,
            'autoCount' => count($ratesBySite),
            'defaults'  => [
                'contract_no' => '251001195045',
                'from_g'      => $periodStart->copy()->startOfMonth()->format('Y/m/d') . 'م',
                'to_g'        => $periodStart->copy()->endOfMonth()->format('Y/m/d') . 'م',
                'pm_name'     => trim((string) (optional($project)->support_rank . ' ' . optional($project)->support_name)) ?: 'رائد / محمد بن عبدالله آل صقر',
                'div_name'    => 'عبدالله حشاش العنزي',
            ],
        ]);
    }

    /**
     * Per-region completion rate for a month, rolled up from the Completion Rate
     * Reports (Monthlyreport): the average `completion_rate` of the reports whose
     * region (report's own site, else the engineer's region) matches each site.
     *
     * @return array<int, float>  site_id => average rate (0-100)
     */
    private function regionRatesForMonth(int $year, int $month): array
    {
        $reports = \App\Models\Monthlyreport::with('engineer')
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->whereNotNull('completion_rate')
            ->get();

        $bySite = [];
        foreach ($reports as $report) {
            $siteId = $report->site_id ?: optional($report->engineer)->site_id;
            if (! $siteId) {
                continue;
            }
            $bySite[$siteId][] = (float) $report->completion_rate;
        }

        $out = [];
        foreach ($bySite as $siteId => $values) {
            $out[$siteId] = round(array_sum($values) / count($values), 2);
        }
        return $out;
    }

    /**
     * Render the "ملخص إنجاز العمل" PDF from the submitted form. نسبة الإنجاز
     * (achievement) = النسبة المقررة × معدل الإنجاز ÷ 100, per region; the totals
     * row sums the approved + achievement columns.
     */
    public function completionSummary(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

        $approved = (array) $request->input('approved', []);
        $rate     = (array) $request->input('rate', []);

        $rows = [];
        $totalApproved = 0.0;
        $totalAchieved = 0.0;
        foreach ($this->completionRegions() as $i => $region) {
            $ap = round((float) ($approved[$i] ?? $region['approved']), 2);
            $rt = round((float) ($rate[$i] ?? 100), 2);
            $ach = round($ap * $rt / 100, 2);
            $totalApproved += $ap;
            $totalAchieved += $ach;
            $rows[] = ['label' => $region['label'], 'approved' => $ap, 'rate' => $rt, 'achieved' => $ach];
        }

        $meta = [
            'claim_no'    => trim((string) $request->input('claim_no', '')),
            'contract_no' => trim((string) $request->input('contract_no', '')),
            'from_g'      => trim((string) $request->input('from_g', '')),
            'to_g'        => trim((string) $request->input('to_g', '')),
            'from_h'      => trim((string) $request->input('from_h', '')),
            'to_h'        => trim((string) $request->input('to_h', '')),
            'doc_no'      => trim((string) $request->input('doc_no', '')),
            'doc_date'    => trim((string) $request->input('doc_date', '')),
            'attachments' => trim((string) $request->input('attachments', '')),
            'pm_name'     => trim((string) $request->input('pm_name', '')),
            'div_name'    => trim((string) $request->input('div_name', '')),
        ];

        if ($request->input('format') === 'xlsx') {
            $excel = [];
            foreach ($rows as $i => $row) {
                $excel[] = [$i + 1, $row['label'], $row['approved'], $row['rate'], $row['achieved']];
            }
            $excel[] = ['', 'الإجمالي / Total', round($totalApproved, 2), '', round($totalAchieved, 2)];

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['#', 'Region / المنطقة', 'Approved % / النسبة المعتمدة', 'Completion rate % / نسبة الإنجاز', 'Achieved % / المنجز'],
                $excel
            ), 'completion-summary-' . ($meta['claim_no'] ?: 'claim') . '.xlsx');
        }

        $pdf = PDF::loadView('reports.completion-summary', [
            'rows'          => $rows,
            'meta'          => $meta,
            'totalApproved' => round($totalApproved, 2),
            'totalAchieved' => round($totalAchieved, 2),
            'project'       => Project::first(),
        ], [], ['format' => 'A4']);

        return $pdf->stream('completion-summary-' . ($meta['claim_no'] ?: 'claim') . '.pdf');
    }

    public function leaveRequests(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        [$from, $to, $label, $labelPretty] = $this->resolveRange($request);
        $type = $request->input('type', 'all');

        $query = LeaveRequest::with(['user.site', 'user.engineer', 'handoverUser', 'adminActor'])
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('date_from', [$from->toDateString(), $to->toDateString()])
                    ->orWhereBetween('date_to', [$from->toDateString(), $to->toDateString()])
                    ->orWhereBetween('permission_date', [$from->toDateString(), $to->toDateString()])
                    ->orWhereBetween('created_at', [$from, $to]);
            });

        if (in_array($type, ['vacation', 'permission'])) {
            $query->where('type', $type);
        }

        [$query, $scopeLabel] = $this->applyLeaveRequestScope($query, $user);

        $leaveRequests = $query->orderBy('created_at', 'asc')->get();

        $vacations   = $leaveRequests->where('type', 'vacation');
        $permissions = $leaveRequests->where('type', 'permission');

        $stats = [
            'total'                  => $leaveRequests->count(),
            'vacations'              => $vacations->count(),
            'permissions'            => $permissions->count(),
            'approved'               => $leaveRequests->where('status', 'admin_approved')->count(),
            'rejected'               => $leaveRequests->where('status', 'rejected')->count(),
            'pending'                => $leaveRequests->whereIn('status', ['pending', 'handover_accepted'])->count(),
            'handover_accepted'      => $leaveRequests->where('handover_status', 'accepted')->count(),
            'handover_rejected'      => $leaveRequests->where('handover_status', 'rejected')->count(),
            'unique_users'           => $leaveRequests->pluck('user_id')->unique()->count(),
            'vacation_days_approved' => $vacations->where('status', 'admin_approved')
                ->sum(fn ($lr) => ($lr->date_from && $lr->date_to) ? ($lr->date_from->diffInDays($lr->date_to) + 1) : 0),
        ];

        $project = Project::first();

        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($leaveRequests->values() as $i => $lr) {
                $rows[] = [
                    $i + 1,
                    $lr->user?->name,
                    $lr->user?->site?->name_en,
                    $lr->type === 'vacation' ? 'إجازة / Vacation' : 'استئذان / Permission',
                    optional($lr->date_from)->format('Y-m-d') ?: optional($lr->permission_date)->format('Y-m-d'),
                    optional($lr->date_to)->format('Y-m-d'),
                    ($lr->date_from && $lr->date_to) ? $lr->date_from->diffInDays($lr->date_to) + 1 : null,
                    $lr->handoverUser?->name,
                    $lr->handover_status,
                    $lr->status,
                    trim(strip_tags((string) $lr->reason)),
                ];
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['#', 'Name / الاسم', 'Site / المنطقة', 'Type / النوع', 'From / من', 'To / إلى', 'Days / الأيام',
                    'Handover to / المكلف', 'Handover / حالة التكليف', 'Status / الحالة', 'Reason / السبب'],
                $rows
            ), 'leave-requests-report-' . $label . '.xlsx');
        }

        $pdf = PDF::loadView('leaves.areport', [
            'leaveRequests' => $leaveRequests,
            'vacations'     => $vacations,
            'permissions'   => $permissions,
            'project'       => $project,
            'type'          => $type,
            'stats'         => $stats,
            'from'          => $from,
            'to'            => $to,
            'labelPretty'   => $labelPretty,
            'scopeLabel'    => $scopeLabel,
        ], [], [
            'title'         => 'Leave Requests Report',
            'orientation'   => 'L',
            'mode'          => 'utf-8',
            'margin_top'    => 14,
            'margin_bottom' => 14,
        ]);

        $filename = 'leave-requests-' . $type . '-' . $label . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Role-based scoping for Attendance queries.
     * Returns [$scopedQuery, $humanReadableScopeLabel].
     */
    protected function applyAttendanceScope($query, $user): array
    {
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return [$query, 'All records (Admin)'];
        }

        if ($user->hasRole('engineer_manager')) {
            return [$query->whereNotNull('engineer_id'), 'All engineers'];
        }

        if ($user->hasRole('manager')) {
            $siteId = $user->site_id;
            if (!$siteId) {
                return [$query->whereRaw('1 = 0'), 'No zone assigned'];
            }
            $query->where(function ($q) use ($siteId) {
                $q->whereHas('engineer', fn ($eq) => $eq->whereHas('site', fn ($sq) => $sq->where('id', $siteId)))
                  ->orWhereHas('user', fn ($uq) => $uq->where('site_id', $siteId));
            });
            $siteName = optional($user->site)->name_en ?? ('Site #' . $siteId);
            return [$query, 'Zone: ' . $siteName];
        }

        if ($user->hasRole('engineer') && $user->engineer) {
            $engineerName = $user->engineer->name_en ?? $user->name;
            return [$query->where('engineer_id', $user->engineer->id), 'Only: ' . $engineerName];
        }

        return [$query->where('user_id', $user->id), 'Only: ' . $user->name];
    }

    /**
     * Role-based scoping for LeaveRequest queries.
     * Returns [$scopedQuery, $humanReadableScopeLabel].
     */
    protected function applyLeaveRequestScope($query, $user): array
    {
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return [$query, 'All records (Admin)'];
        }

        if ($user->hasRole('engineer_manager')) {
            $query->where(function ($q) use ($user) {
                $q->whereHas('user.engineer')
                  ->orWhere('user_id', $user->id);
            });
            return [$query, 'All engineers'];
        }

        if ($user->hasRole('manager')) {
            $siteId = $user->site_id;
            if (!$siteId) {
                return [$query->whereRaw('1 = 0'), 'No zone assigned'];
            }
            $query->whereHas('user', fn ($q) => $q->where('site_id', $siteId));
            $siteName = optional($user->site)->name_en ?? ('Site #' . $siteId);
            return [$query, 'Zone: ' . $siteName];
        }

        return [$query->where('user_id', $user->id), 'Only: ' . $user->name];
    }

    /**
     * Resolve [from, to, slug, prettyLabel] from preset or custom from/to params.
     */
    protected function resolveRange(Request $request): array
    {
        if ($request->filled('from') && $request->filled('to')) {
            try {
                $from = Carbon::parse($request->input('from'))->startOfDay();
                $to   = Carbon::parse($request->input('to'))->endOfDay();
                if ($to->lt($from)) {
                    [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
                }
                $slug   = $from->format('Ymd') . '-' . $to->format('Ymd');
                $pretty = $from->format('d M Y') . ' — ' . $to->format('d M Y');
                return [$from, $to, $slug, $pretty];
            } catch (\Throwable $e) {
                // fall through to preset
            }
        }

        $range = $request->input('range', 'today');

        switch ($range) {
            case 'yesterday':
                $from = now()->subDay()->startOfDay();
                $to   = now()->subDay()->endOfDay();
                return [$from, $to, 'yesterday', 'Yesterday (' . $from->format('d M Y') . ')'];
            case 'week':
                $from = now()->startOfWeek();
                $to   = now()->endOfWeek();
                return [$from, $to, 'this-week', 'This Week (' . $from->format('d M') . ' — ' . $to->format('d M Y') . ')'];
            case 'last-week':
                $from = now()->subWeek()->startOfWeek();
                $to   = now()->subWeek()->endOfWeek();
                return [$from, $to, 'last-week', 'Last Week (' . $from->format('d M') . ' — ' . $to->format('d M Y') . ')'];
            case 'month':
                $from = now()->startOfMonth();
                $to   = now()->endOfMonth();
                return [$from, $to, 'this-month', 'This Month (' . $from->format('F Y') . ')'];
            case 'last-month':
                $from = now()->subMonth()->startOfMonth();
                $to   = now()->subMonth()->endOfMonth();
                return [$from, $to, 'last-month', 'Last Month (' . $from->format('F Y') . ')'];
            case 'year':
                $from = now()->startOfYear();
                $to   = now()->endOfYear();
                return [$from, $to, 'this-year', 'Year ' . $from->format('Y')];
            case 'today':
            default:
                $from = now()->startOfDay();
                $to   = now()->endOfDay();
                return [$from, $to, 'today', 'Today (' . $from->format('d M Y') . ')'];
        }
    }
}
