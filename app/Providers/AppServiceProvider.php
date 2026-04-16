<?php

namespace App\Providers;

use App\Models\Equipment;
use App\Models\Sparepart;
use App\Models\Workorder;
use App\Models\SparepartTakepart;
use App\Observers\EquipmentObserver;
use App\Observers\SparepartObserver;
use App\Observers\WorkorderObserver;

use Illuminate\Support\ServiceProvider;
use App\Observers\SparepartTakepartObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Workorder::observe(WorkorderObserver::class);
        Sparepart::observe(SparepartObserver::class) ;
        SparepartTakepart::observe(SparepartTakepartObserver::class) ;
        Equipment::observe(EquipmentObserver::class);
    }
}
