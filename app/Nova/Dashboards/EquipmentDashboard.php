<?php

namespace App\Nova\Dashboards;

use App\Models\Equipment;
use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Dashboard;
use App\Nova\Metrics\TotalEquipment;
use App\Nova\Metrics\EquipmentByClass;
use App\Nova\Metrics\EquipmentByStatus;
use App\Nova\Metrics\EquipmentBreakdownFrequency;
use App\Nova\Metrics\TopBreakdownEquipment;
use App\Nova\Metrics\EquipmentBySite;
use App\Nova\Metrics\EquipmentCountBySite;
use App\Nova\Metrics\EquipmentWorkingBySite;
use App\Nova\Metrics\EquipmentUnderMaintenanceBySite;
use App\Nova\Metrics\InWarrantyEquipmentByDate;
use App\Nova\Metrics\InWarrantyEquipmentByFlag;
use App\Nova\Metrics\PurchaseordersValue;
use App\Nova\Metrics\BudgetValue;
use App\Nova\Metrics\DelayedPurchaseorders;
use App\Nova\Metrics\DeliveredPurchaseorders;
use App\Nova\Metrics\CanceledPurchaseorders;
use App\Nova\Metrics\WaitPartPurchaseorders;
use App\Nova\Metrics\PurchaseordersCount;
use App\Nova\Metrics\OverdueMaintenanceCount;
use App\Nova\Metrics\OverdueCalibrationCount;
use App\Nova\Metrics\CriticalEquipmentCount;
use Coroowicaksono\ChartJsIntegration\BarChart;
use Coroowicaksono\ChartJsIntegration\PieChart;
use Coroowicaksono\ChartJsIntegration\DoughnutChart;

class EquipmentDashboard extends Dashboard
{
    public function cards()
    {
        $user = auth()->user();
        $vis = fn($r) => !$user || !$user->hasRole('user');

        $filters = new DashboardFilters();
        $siteId = $filters->effectiveSiteId();

        $months = ['jan','feb','march','april','may','june','july','aug','sep','oct','nov','dec'];
        $monthLabels = [
            __('January'), __('February'), __('March'), __('April'),
            __('May'), __('June'), __('July'), __('August'),
            __('September'), __('October'), __('November'), __('December'),
        ];
        $ppmCounts = array_map(function ($m) use ($filters) {
            $q = Equipment::where($m, '<>', false);
            $filters->applyEquipment($q);
            return $q->count();
        }, $months);

        $corByMonth = [];
        $ppmByMonth = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $cor = Workorder::where('type', 'Corrective')->whereBetween('wo_date', [$start, $end]);
            $ppm = Workorder::where('type', 'PPM')->whereBetween('wo_date', [$start, $end]);
            if ($siteId) {
                $scope = function ($qq) use ($siteId) {
                    $qq->where('site_id', $siteId)
                       ->orWhereHas('equipment', fn($e) => $e->where('site_id', $siteId));
                };
                $cor->where($scope);
                $ppm->where($scope);
            }
            $corByMonth[] = $cor->count();
            $ppmByMonth[] = $ppm->count();
        }
        $last6Labels = [];
        for ($i = 5; $i >= 0; $i--) {
            $last6Labels[] = now()->subMonths($i)->format('M Y');
        }

        return [
            // ── KEY METRICS ──
            (new TotalEquipment)->canSee($vis),
            EquipmentBreakdownFrequency::make()->canSee($vis),
            TopBreakdownEquipment::make()->canSee($vis),

            // ── STATUS & DISTRIBUTION ──
            EquipmentByStatus::make()->canSee($vis),
            EquipmentBySite::make()->canSee($vis),
            EquipmentCountBySite::make()->canSee($vis),
            EquipmentWorkingBySite::make()->canSee($vis),
            EquipmentUnderMaintenanceBySite::make()->canSee($vis),
            EquipmentByClass::make()->canSee($vis),

            // ── ALERTS ──
            OverdueMaintenanceCount::make()->canSee($vis),
            OverdueCalibrationCount::make()->canSee($vis),
            CriticalEquipmentCount::make()->canSee($vis),

            // ── WARRANTY ──
            BudgetValue::make()->canSee($vis),
            new InWarrantyEquipmentByDate(),
            new InWarrantyEquipmentByFlag(),

            // ── PURCHASE ORDERS ──
            PurchaseordersValue::make()->canSee($vis),
            PurchaseordersCount::make()->canSee($vis),
            DeliveredPurchaseorders::make()->canSee($vis),
            WaitPartPurchaseorders::make()->canSee($vis),
            CanceledPurchaseorders::make()->canSee($vis),
            DelayedPurchaseorders::make()->canSee($vis),

            // ── CHARTS ──
            (new BarChart())::make()->canSee($vis)
                ->title(__('Corrective vs PPM Trends (Last 6 Months)'))
                ->series([
                    ['barPercentage' => 0.5, 'label' => __('Corrective'), 'backgroundColor' => '#ef4444', 'data' => $corByMonth],
                    ['barPercentage' => 0.5, 'label' => __('PPM'), 'backgroundColor' => '#3b82f6', 'data' => $ppmByMonth],
                ])
                ->options(['xaxis' => ['categories' => $last6Labels]])
                ->width('full'),

            (new BarChart())::make()->canSee($vis)->dynamicHeight()
                ->title(__('Yearly Preventive Maintenance Plan'))
                ->animations(['enabled' => true, 'easing' => 'easeinout'])
                ->series([[
                    'barPercentage' => 0.5,
                    'label' => __('PPM Count'),
                    'backgroundColor' => '#3b82f6',
                    'data' => $ppmCounts,
                ]])
                ->options(['xaxis' => ['categories' => $monthLabels]])
                ->width('full'),
        ];
    }

    public function uriKey()
    {
        return 'equipment-dashboard';
    }

    public function name()
    {
        return __('Equipment Dashboard');
    }
}
