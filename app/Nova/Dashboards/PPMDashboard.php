<?php

namespace App\Nova\Dashboards;

use App\Models\Equipment;
use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Dashboard;
use App\Nova\Metrics\CurrentMonthPpm;
use App\Nova\Metrics\CalibrationStatus;
use App\Nova\Metrics\PpmCompletionRate;
use App\Nova\Metrics\PpmStatusIndicator;
use App\Nova\Metrics\OverdueMaintenanceCount;
use App\Nova\Metrics\OverdueCalibrationCount;
use App\Nova\Metrics\DelayedPpm;
use App\Nova\Metrics\OpenPpmWorkorders;
use Coroowicaksono\ChartJsIntegration\PieChart;
use Coroowicaksono\ChartJsIntegration\DoughnutChart;
use Coroowicaksono\ChartJsIntegration\BarChart;

class PPMDashboard extends Dashboard
{
    public function cards()
    {
        $filters = new DashboardFilters();
        $siteId = $filters->effectiveSiteId();

        $statuses = ['New', 'In Process', 'Need Parts', 'Waiting Parts', 'Complete', 'Closed'];
        $counts = [];
        foreach ($statuses as $s) {
            $q = Workorder::where('type', 'PPM')->where('wo_status', $s);
            $filters->applyWorkorder($q);
            $counts[] = $q->count();
        }

        $ppmByMonth = [];
        $monthLabels = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $q = Workorder::where('type', 'PPM')->whereBetween('wo_date', [$start, $end]);
            if ($siteId) {
                $q->where(function ($qq) use ($siteId) {
                    $qq->where('site_id', $siteId)
                       ->orWhereHas('equipment', fn($e) => $e->where('site_id', $siteId));
                });
            }
            $ppmByMonth[] = $q->count();
            $monthLabels[] = now()->subMonths($i)->format('M Y');
        }

        $closedByMonth = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $q = Workorder::where('type', 'PPM')
                ->where('wo_status', 'Closed')
                ->whereBetween('wo_date', [$start, $end]);
            if ($siteId) {
                $q->where(function ($qq) use ($siteId) {
                    $qq->where('site_id', $siteId)
                       ->orWhereHas('equipment', fn($e) => $e->where('site_id', $siteId));
                });
            }
            $closedByMonth[] = $q->count();
        }

        return [
            // ── KPI ROW ──
            new CurrentMonthPpm(),
            new PpmCompletionRate(),
            OpenPpmWorkorders::make(),
            DelayedPpm::make(),

            // ── STATUS INDICATORS ──
            new PpmStatusIndicator(),
            new CalibrationStatus(),
            OverdueMaintenanceCount::make(),
            OverdueCalibrationCount::make(),

            // ── CHARTS ──
            (new DoughnutChart())
                ->title(__('PPM WO Status (This Month)'))
                ->series([[
                    'data' => $counts,
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#f59e0b', '#f97316', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), $statuses)]])
                ->width('1/2'),

            (new BarChart())::make()
                ->title(__('PPM Workorders Trend (Last 6 Months)'))
                ->series([
                    ['barPercentage' => 0.5, 'label' => __('Total PPM'), 'backgroundColor' => '#3b82f6', 'data' => $ppmByMonth],
                    ['barPercentage' => 0.5, 'label' => __('Closed'), 'backgroundColor' => '#10b981', 'data' => $closedByMonth],
                ])
                ->options(['xaxis' => ['categories' => $monthLabels]])
                ->width('1/2'),
        ];
    }

    public function uriKey()
    {
        return 'p-p-m-dashboard';
    }

    public function name()
    {
        return __('PPM Dashboard');
    }
}
