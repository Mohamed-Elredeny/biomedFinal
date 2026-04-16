<?php

namespace App\Nova\Dashboards;

use App\Models\Supply;
use App\Models\Workorder;
use App\Nova\Metrics\DelayedSupplyWorkorder;
use App\Nova\Metrics\MonthlyProgressSupplyWorkorders;
use App\Nova\Metrics\OpenSupplyWorkorders;
use Coroowicaksono\ChartJsIntegration\BarChart;
use Coroowicaksono\ChartJsIntegration\PieChart;
use Laravel\Nova\Dashboard;

class WarehouseSupplyDashboard extends Dashboard
{
                public function name()
                {
                                return __('Warehouse Supply Dashboard');
                }

                /**
                 * Get the cards for the dashboard.
                 *
                 * @return array
                 */
                public function cards()
                {
                                // Supply stock data
                                $outOfStock = Supply::where('qty', '<=', 0)->count();
                                $lowStock = Supply::where('qty', '>', 0)->where('qty', '<=', \DB::raw('min_qty'))->count();
                                $inStock = Supply::where('qty', '>', \DB::raw('min_qty'))->count();

                                // Monthly supply workorder stats
                                $supplyNew = Workorder::where('type', 'Supply')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'New')->count();
                                $supplyInProcess = Workorder::where('type', 'Supply')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'In Process')->count();
                                $supplyComplete = Workorder::where('type', 'Supply')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'Complete')->count();
                                $supplyClosed = Workorder::where('type', 'Supply')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'Closed')->count();

                                // Top 5 most requested supplies (by supply_qty sum)
                                $topSupplies = Workorder::where('type', 'Supply')
                                                ->whereNotNull('supply_id')
                                                ->where('wo_date', '>=', now()->startOfMonth())
                                                ->selectRaw('supply_id, SUM(supply_qty) as total_qty')
                                                ->groupBy('supply_id')
                                                ->orderByDesc('total_qty')
                                                ->limit(5)
                                                ->get();

                                $topNames = [];
                                $topQtys = [];
                                foreach ($topSupplies as $item) {
                                                $supply = Supply::find($item->supply_id);
                                                $topNames[] = $supply ? $supply->name_en : 'Unknown';
                                                $topQtys[] = (int) $item->total_qty;
                                }

                                return [
                                                // Value metrics
                                                OpenSupplyWorkorders::make(),
                                                DelayedSupplyWorkorder::make(),
                                                MonthlyProgressSupplyWorkorders::make(),

                                                // Stock status pie chart
                                                (new PieChart())
                                                                ->title(__('Supply Stock Status'))
                                                                ->series([
                                                                                [
                                                                                                'data' => [$inStock, $lowStock, $outOfStock],
                                                                                                'backgroundColor' => ['#88d8b0', '#ffcc5c', '#ff6f69'],
                                                                                ]
                                                                ])
                                                                ->options([
                                                                                'xaxis' => [
                                                                                                'categories' => [__('In Stock'), __('Low Stock'), __('Out of Stock')],
                                                                                ],
                                                                ])->width('1/3'),

                                                // Monthly supply WO status pie chart
                                                (new PieChart())
                                                                ->title(__('Monthly Supply WO Status'))
                                                                ->series([
                                                                                [
                                                                                                'data' => [$supplyNew, $supplyInProcess, $supplyComplete, $supplyClosed],
                                                                                                'backgroundColor' => ['#ffcc5c', '#91e8e1', '#ff6f69', '#88d8b0'],
                                                                                ]
                                                                ])
                                                                ->options([
                                                                                'xaxis' => [
                                                                                                'categories' => [__('New'), __('In Process'), __('Complete'), __('Closed')],
                                                                                ],
                                                                ])->width('1/3'),

                                                // Top requested supplies bar chart
                                                (new BarChart())
                                                                ->title(__('Top Requested Supplies (This Month)'))
                                                                ->series([
                                                                                [
                                                                                                'barPercentage' => 0.5,
                                                                                                'label' => __('Quantity Requested'),
                                                                                                'data' => $topQtys,
                                                                                                'backgroundColor' => '#36A2EB',
                                                                                ]
                                                                ])
                                                                ->options([
                                                                                'xaxis' => [
                                                                                                'categories' => $topNames,
                                                                                ],
                                                                ])->width('1/3'),
                                ];
                }

                /**
                 * Get the URI key for the dashboard.
                 *
                 * @return string
                 */
                public function uriKey()
                {
                                return 'warehouse-supply-dashboard';
                }
}
