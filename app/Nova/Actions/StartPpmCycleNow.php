<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Manual trigger for the monthly PPM cycle. Admins can press this if the
 * day-1 scheduler missed for any reason — the underlying command is
 * idempotent (one cycle per year+month, one item per cycle+equipment).
 */
class StartPpmCycleNow extends Action
{
    use InteractsWithQueue, Queueable;

    public $standalone = true;

    public function name()
    {
        return __('Start PPM Cycle (current month)');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Boolean::make(__('Re-send notifications even if already sent'), 'force')
                ->help(__('Tick this if engineers reported they did not receive the original notification')),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $code = Artisan::call('ppm:start-cycle', $fields->force ? ['--force' => true] : []);
        $output = Artisan::output();

        if ($code !== 0) {
            return Action::danger(__('Failed to start PPM cycle. Check logs.'));
        }

        return Action::message(__('PPM cycle started.') . ' ' . trim($output));
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));
    }

    public function authorizedToRun(Request $request, $model)
    {
        return $this->authorizedToSee($request);
    }
}
