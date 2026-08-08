<?php
namespace App\Nova\Dashboards;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use App\Nova\Metrics\BudgetSpent;
use App\Nova\Metrics\BudgetValue;
use App\Nova\Metrics\DelayedPpm;
use App\Nova\Metrics\DelayedWorkorder;
use App\Nova\Metrics\MonthlyProgressCorWorkorders;
use App\Nova\Metrics\MonthlyProgressPpmWorkorders;
use App\Nova\Metrics\OpenCorWorkorders;
use App\Nova\Metrics\OpenPpmWorkorders;
use App\Nova\Metrics\OpenSupplyWorkorders;
use App\Nova\Metrics\DelayedSupplyWorkorder;
use App\Nova\Metrics\MonthlyProgressSupplyWorkorders;
use App\Nova\Metrics\OpenServicesWorkorders;
use App\Nova\Metrics\DelayedServicesWorkorder;
use App\Nova\Metrics\MonthlyProgressServicesWorkorders;
use App\Nova\Metrics\HoldWorkorders;
use App\Nova\Metrics\PendingApprovalWorkorders;
use App\Nova\Metrics\LowStockSupplies;
use App\Nova\Metrics\PpmCompletionRate;
use App\Nova\Metrics\MTTR;
use App\Nova\Metrics\MTBF;
use App\Nova\Metrics\SLACompliance;
use App\Nova\Metrics\EquipmentFailureCount;
use App\Nova\Metrics\PredictiveMaintenanceAlerts;
use App\Nova\Metrics\UrgentWorkorder;
use App\Nova\Metrics\UserOpenCorWorkorders;
use App\Nova\Metrics\UserOpenSupplyWorkorders;
use App\Nova\Metrics\UserOpenServicesWorkorders;
use App\Nova\Metrics\UserTotalEquipment;
use App\Nova\Metrics\EngineerOpenCorWorkorders;
use App\Nova\Metrics\EngineerOpenPPMWorkorders;
use App\Nova\Metrics\EngineerOpenSupplyWorkorders;
use App\Nova\Metrics\EngineerOpenServicesWorkorders;
use App\Nova\Metrics\ClosedWorkorders;
use Coroowicaksono\ChartJsIntegration\PieChart;
use Coroowicaksono\ChartJsIntegration\DoughnutChart;
use Coroowicaksono\ChartJsIntegration\BarChart;
use Laravel\Nova\Dashboards\Main as Dashboard;

class Main extends Dashboard
{
    public function cards()
    {
        $user = auth()->user();
        if (!$user) {
            return [];
        }
        
        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        return match (true) {
            in_array($role, ['user', 'manager']) => $this->userCards(),
            $role === 'engineer' => $this->engineerCards(),
            $role === 'engineer_manager' => $this->engineerManagerCards(),
            $role === 'admin_sector' => $this->sectorCards(),
            $role === 'admin_site' => $this->siteCards(),
            default => $this->adminCards(),
        };
    }

    protected function notUser($request): bool
    {
        $user = auth()->user();
        return !$user || (!$user->hasRole('user') && !$user->hasRole('manager'));
    }

    protected function userCards(): array
    {
        return [
            // Open
            new UserOpenCorWorkorders,
            new UserOpenSupplyWorkorders,
            new UserOpenServicesWorkorders,
            new UserTotalEquipment,
            // Closed
            new ClosedWorkorders('Corrective'),
            new ClosedWorkorders('Supply'),
            new ClosedWorkorders('Services'),
        ];
    }

    protected function engineerCards(): array
    {
        return [
            // Open
            new EngineerOpenCorWorkorders,
            new EngineerOpenPPMWorkorders,
            new EngineerOpenSupplyWorkorders,
            new EngineerOpenServicesWorkorders,
            // Closed
            new ClosedWorkorders('Corrective'),
            new ClosedWorkorders('PPM'),
            new ClosedWorkorders('Supply'),
            new ClosedWorkorders('Services'),
            // Other
            new UserTotalEquipment,
        ];
    }

    protected function engineerManagerCards(): array
    {
        return [
            // Open
            new EngineerOpenCorWorkorders,
            new EngineerOpenPPMWorkorders,
            new EngineerOpenSupplyWorkorders,
            new EngineerOpenServicesWorkorders,
            // Closed
            new ClosedWorkorders('Corrective'),
            new ClosedWorkorders('PPM'),
            new ClosedWorkorders('Supply'),
            new ClosedWorkorders('Services'),
            // Delayed / Status
            new PendingApprovalWorkorders,
            new HoldWorkorders,
            new UrgentWorkorder,
        ];
    }

    protected function adminCards(): array
    {
        $filters = new DashboardFilters();

        $corData = $this->getStatusCounts('Corrective', null, $filters);
        $ppmData = $this->getStatusCounts('PPM', null, $filters);
        $supplyData = $this->getStatusCounts('Supply', ['New', 'In Process', 'Complete', 'Closed'], $filters);
        $servicesData = $this->getStatusCounts('Services', ['New', 'In Process', 'Complete', 'Closed'], $filters);

        $corTotal      = $filters->applyWorkorder(Workorder::where('type', 'Corrective'))->count();
        $ppmTotal      = $filters->applyWorkorder(Workorder::where('type', 'PPM'))->count();
        $supplyTotal   = $filters->applyWorkorder(Workorder::where('type', 'Supply'))->count();
        $servicesTotal = $filters->applyWorkorder(Workorder::where('type', 'Services'))->count();

        $vis = fn($r) => $this->notUser($r);

        return [
            // ── ROW 1: OPEN WORKORDERS ──
            OpenCorWorkorders::make()->canSee($vis),
            OpenPpmWorkorders::make()->canSee($vis),
            OpenSupplyWorkorders::make()->canSee($vis),
            OpenServicesWorkorders::make()->canSee($vis),

            // ── ROW 2: CLOSED WORKORDERS ──
            (new ClosedWorkorders('Corrective'))->canSee($vis),
            (new ClosedWorkorders('PPM'))->canSee($vis),
            (new ClosedWorkorders('Supply'))->canSee($vis),
            (new ClosedWorkorders('Services'))->canSee($vis),

            // ── ROW 3: DELAYED WORKORDERS ──
            DelayedWorkorder::make()->canSee($vis),
            DelayedPpm::make()->canSee($vis),
            DelayedSupplyWorkorder::make()->canSee($vis),
            DelayedServicesWorkorder::make()->canSee($vis),

            // ── ROW 4: MONTHLY PROGRESS ──
            MonthlyProgressCorWorkorders::make()->canSee($vis),
            MonthlyProgressPpmWorkorders::make()->canSee($vis),
            MonthlyProgressSupplyWorkorders::make()->canSee($vis),
            MonthlyProgressServicesWorkorders::make()->canSee($vis),

            // ── ROW 5: KPI ──
            PendingApprovalWorkorders::make()->canSee($vis),
            HoldWorkorders::make()->canSee($vis),
            UrgentWorkorder::make()->canSee($vis),
            LowStockSupplies::make()->canSee($vis),

            // ── ROW 6: BUDGET ──
            // What is left of the 5M after every Corrective work order with
            // approved costs (parts + purchase orders). Same figure as the
            // printed work-order report — see App\Support\MaintenanceBudget.
            BudgetValue::make()->canSee($vis),
            BudgetSpent::make()->canSee($vis),

            // ── ROW 6: PERFORMANCE ──
            MTTR::make()->canSee($vis),
            MTBF::make()->canSee($vis),
            SLACompliance::make()->canSee($vis),
            PpmCompletionRate::make()->canSee($vis),
            EquipmentFailureCount::make()->canSee($vis),
            PredictiveMaintenanceAlerts::make()->canSee($vis),

            // ── CHARTS ──
            (new DoughnutChart())
                ->title(__('Monthly Workorder Distribution'))
                ->series([[
                    'data' => [$corTotal, $ppmTotal, $supplyTotal, $servicesTotal],
                    'backgroundColor' => ['#ef4444', '#3b82f6', '#f59e0b', '#10b981'],
                ]])
                ->options(['xaxis' => ['categories' => [
                    __('Corrective'), __('PPM'), __('Supply'), __('Services'),
                ]]])
                ->width('1/3')->canSee($vis),

            (new PieChart())
                ->title(__('Corrective WO Status (This Month)'))
                ->series([[
                    'data' => array_values($corData),
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#f59e0b', '#f97316', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), array_keys($corData))]])
                ->width('1/3')->canSee($vis),

            (new PieChart())
                ->title(__('PPM WO Status (This Month)'))
                ->series([[
                    'data' => array_values($ppmData),
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#f59e0b', '#f97316', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), array_keys($ppmData))]])
                ->width('1/3')->canSee($vis),

            (new BarChart())::make()->canSee($vis)
                ->title(__('Monthly Workorder Trends'))
                ->series([
                    ['barPercentage' => 0.6, 'label' => __('Corrective'), 'backgroundColor' => '#ef4444',
                     'data' => $this->getLast6MonthsCounts('Corrective', $filters)],
                    ['barPercentage' => 0.6, 'label' => __('PPM'), 'backgroundColor' => '#3b82f6',
                     'data' => $this->getLast6MonthsCounts('PPM', $filters)],
                    ['barPercentage' => 0.6, 'label' => __('Supply'), 'backgroundColor' => '#f59e0b',
                     'data' => $this->getLast6MonthsCounts('Supply', $filters)],
                    ['barPercentage' => 0.6, 'label' => __('Services'), 'backgroundColor' => '#10b981',
                     'data' => $this->getLast6MonthsCounts('Services', $filters)],
                ])
                ->options(['xaxis' => ['categories' => $this->getLast6MonthsLabels()]])
                ->width('full'),

            (new PieChart())
                ->title(__('Supply WO Status (This Month)'))
                ->series([[
                    'data' => array_values($supplyData),
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), array_keys($supplyData))]])
                ->width('1/2')->canSee($vis),

            (new PieChart())
                ->title(__('Services WO Status (This Month)'))
                ->series([[
                    'data' => array_values($servicesData),
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), array_keys($servicesData))]])
                ->width('1/2')->canSee($vis),
        ];
    }

    protected function sectorCards(): array
    {
        return $this->buildScopedCards(new DashboardFilters());
    }

    protected function siteCards(): array
    {
        return $this->buildScopedCards(new DashboardFilters());
    }

    protected function buildScopedCards(DashboardFilters $filters): array
    {
        $corData = $this->getStatusCounts('Corrective', null, $filters);
        $ppmData = $this->getStatusCounts('PPM', null, $filters);

        $corTotal = $filters->applyWorkorder(Workorder::where('type', 'Corrective'))->count();
        $ppmTotal = $filters->applyWorkorder(Workorder::where('type', 'PPM'))->count();

        $vis = fn($r) => $this->notUser($r);

        return [
            // Open
            OpenCorWorkorders::make()->canSee($vis),
            OpenPpmWorkorders::make()->canSee($vis),
            // Closed
            (new ClosedWorkorders('Corrective'))->canSee($vis),
            (new ClosedWorkorders('PPM'))->canSee($vis),
            // Delayed
            DelayedWorkorder::make()->canSee($vis),
            DelayedPpm::make()->canSee($vis),
            // Progress
            MonthlyProgressCorWorkorders::make()->canSee($vis),
            MonthlyProgressPpmWorkorders::make()->canSee($vis),
            // Budget — role-scoped, so a sector/site admin sees their own
            // drawdown rather than the national figure.
            BudgetValue::make()->canSee($vis),
            BudgetSpent::make()->canSee($vis),

            (new DoughnutChart())
                ->title(__('Monthly Workorder Distribution'))
                ->series([[
                    'data' => [$corTotal, $ppmTotal],
                    'backgroundColor' => ['#ef4444', '#3b82f6'],
                ]])
                ->options(['xaxis' => ['categories' => [__('Corrective'), __('PPM')]]])
                ->width('1/3')->canSee($vis),

            (new PieChart())
                ->title(__('Corrective WO Status (This Month)'))
                ->series([[
                    'data' => array_values($corData),
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), array_keys($corData))]])
                ->width('1/3')->canSee($vis),

            (new PieChart())
                ->title(__('PPM WO Status (This Month)'))
                ->series([[
                    'data' => array_values($ppmData),
                    'backgroundColor' => ['#3b82f6', '#06b6d4', '#10b981', '#6366f1'],
                ]])
                ->options(['xaxis' => ['categories' => array_map(fn($s) => __($s), array_keys($ppmData))]])
                ->width('1/3')->canSee($vis),

            UrgentWorkorder::make()->canSee($vis),
        ];
    }

    protected function getStatusCounts(string $type, ?array $statuses = null, ?DashboardFilters $filters = null): array
    {
        $statuses = $statuses ?? ['New', 'In Process', 'Need Parts', 'Waiting Parts', 'Complete', 'Closed'];
        $counts = [];
        foreach ($statuses as $status) {
            $q = Workorder::where('type', $type)->where('wo_status', $status);
            if ($filters) {
                $filters->applyWorkorder($q);
            } else {
                $q->where('wo_date', '>=', now()->startOfMonth());
            }
            $counts[$status] = $q->count();
        }
        return $counts;
    }

    protected function getLast6MonthsCounts(string $type, ?DashboardFilters $filters = null): array
    {
        $counts = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $q = Workorder::where('type', $type)->whereBetween('wo_date', [$start, $end]);
            if ($filters && $filters->effectiveSiteId()) {
                $sid = $filters->effectiveSiteId();
                $q->where(function ($qq) use ($sid) {
                    $qq->where('site_id', $sid)
                       ->orWhereHas('equipment', fn($e) => $e->where('site_id', $sid));
                });
            }
            $counts[] = $q->count();
        }
        return $counts;
    }

    protected function getLast6MonthsLabels(): array
    {
        $labels = [];
        for ($i = 5; $i >= 0; $i--) {
            $labels[] = now()->subMonths($i)->format('M Y');
        }
        return $labels;
    }
}
