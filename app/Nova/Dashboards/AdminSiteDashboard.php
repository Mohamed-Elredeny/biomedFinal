<?php
namespace App\Nova\Dashboards;

use App\Models\Workorder;
use App\Nova\Metrics\DelayedPpm;
use App\Nova\Metrics\DelayedWorkorder;
use App\Nova\Metrics\MonthlyProgressCorWorkorders;
use App\Nova\Metrics\MonthlyProgressPpmWorkorders;
use App\Nova\Metrics\OpenCorWorkorders;
use App\Nova\Metrics\OpenPpmWorkorders;
use App\Nova\Metrics\UrgentWorkorder;
use App\Nova\Metrics\UserOpenCorWorkorders;
use App\Nova\Metrics\UserTotalEquipment;
use Coroowicaksono\ChartJsIntegration\PieChart;
use Laravel\Nova\Dashboard;

class AdminSiteDashboard extends Dashboard
{
    /**
     * Get the cards for the dashboard.
     *
     * @return array
     */

    public function cards()
    {
        $site           = Auth()->user->site->id;
        $workorder_site = Workorder::where('type', 'Corrective')->where('wo_date', '>=', now()->startOfMonth())
            ->whereHas('equipment', function ($query) use ($site
            ) {
                $query->where('site_id', $site
                );
            });

        // $workorder_cor_new = Workorder::where('type', 'Corrective')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'New')
        //     ->whereHas('equipment', function ($query) use ($site
        //     ) {
        //         $query->where('site_id', $site
        //         );
        //     })
        //     ->count();

        $workorder_cor_new = $workorder_site::where('wo_status', 'New')->count();

        $workorder_cor_inprocess = Workorder::where('type', 'Corrective')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'In Process')->count();
        $workorder_cor_complete  = Workorder::where('type', 'Corrective')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'Complete')->count();
        $workorder_cor_closed    = Workorder::where('type', 'Corrective')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'Closed')->count();

        $workorder_ppm_new       = Workorder::where('type', 'PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'New')->count();
        $workorder_ppm_inprocess = Workorder::where('type', 'PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'In Process')->count();
        $workorder_ppm_complete  = Workorder::where('type', 'PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'Complete')->count();
        $workorder_ppm_closed    = Workorder::where('type', 'PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status', 'Closed')->count();

        $workorder_cor = Workorder::where('type', 'Corrective')->where('wo_date', '>=', now()->startOfMonth())->count();
        $workorder_ppm = Workorder::where('type', 'PPM')->where('wo_date', '>=', now()->startOfMonth())->count();

        return [
            // new Help,
            //  new NewCorrectiveWorkorders(),
            OpenCorWorkorders::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }), //->width('1/4'),

            //     UrgentWorkorder::make()->canSee(function ($request) {
            //  if ($request->user()->hasRole ('user')) {return false ;}  else {return true ;} ;  })->width('1/4'),

            DelayedWorkorder::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }), //->width('1/4'),

            MonthlyProgressCorWorkorders::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager') or $request->user()->hasRole('manager') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }), //->width('1/2'),

            //    (new TotalEquipment)->route('nova.pages.index', ['resource' => 'equipment'])

            OpenPpmWorkorders::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user')) {return false;} else {return true;}
            }), //->width('1/4'),

            DelayedPpm::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }), //->width('1/4'),

            MonthlyProgressPpmWorkorders::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }), //->width('1/2'),

            (new PieChart())
                ->title('Monthly Cor Workorder status')
                ->series([[
                    'data'            => [$workorder_cor_new, $workorder_cor_inprocess, $workorder_cor_complete, $workorder_cor_closed],
                    'backgroundColor' => ["#ffcc5c", "#91e8e1", "#ff6f69", "#88d8b0"], //,"#b088d8","#d8b088", "#88b0d8", "#6f69ff"
                ]])
                ->options([
                    'xaxis' => [
                        'categories' => ['New', 'In Process', 'Complete', 'Closed'],
                    ],
                ])->width('1/3')->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }),

            (new PieChart())
                ->title('Monthly PPM Workorder status')
                ->series([[
                    'data'            => [$workorder_ppm_new, $workorder_ppm_inprocess, $workorder_ppm_complete, $workorder_ppm_closed],
                    'backgroundColor' => ["#ffcc5c", "#91e8e1", "#ff6f69", "#88d8b0"], //,"#b088d8","#d8b088", "#88b0d8", "#6f69ff"
                ]])
                ->options([
                    'xaxis' => [
                        'categories' => ['New', 'In Process', 'Complete', 'Closed'],
                    ],
                ])->width('1/3')->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }),

            (new PieChart())
                ->title('Monthly Workorder Type')
                ->series([[
                    'data'            => [$workorder_cor, $workorder_ppm],
                    'backgroundColor' => ["#ff6f69", "#88d8b0"], //,"#b088d8","#d8b088", "#88b0d8", "#6f69ff"
                ]])
                ->options([
                    'xaxis' => [
                        'categories' => ['Corrective', 'PPM'],
                    ],
                ])->width('1/3')->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return false;} else {return true;}
            }),

            //////////

            UrgentWorkorder::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user')) {return false;} else {return true;}
            }), //->width('1/4'),

            ///// user metrics

            UserOpenCorWorkorders::make()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return true;} else {return false;}
            }), //->width('1/4'),

            (new UserTotalEquipment)->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {return true;} else {return false;}
            }),

        ];
    }

    /**
     * Get the URI key for the dashboard.
     *
     * @return string
     */
    public function uriKey()
    {
        return 'admin-site-dashboard';
    }
}
