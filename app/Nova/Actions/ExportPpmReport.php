<?php

namespace App\Nova\Actions;

use App\Exports\PpmPerformanceExport;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Actions\ActionResponse;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Admin/EM export action — generates an XLSX of PPM performance.
 *
 *   Single Month → flat list of devices with status/engineer/timestamps
 *   Full Year    → pivot with 12 month columns per device + completion %
 */
class ExportPpmReport extends Action
{
    use InteractsWithQueue, Queueable;

    public $standalone = true;

    public $confirmButtonText = 'تصدير Excel';

    public function name()
    {
        return __('Export PPM Report (Excel)');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Mode'), 'mode')
                ->options([
                    'month' => __('Single Month (flat list)'),
                    'year'  => __('Full Year (12-month pivot)'),
                ])
                ->default('month')
                ->rules('required'),

            Number::make(__('Year'), 'year')
                ->min(2024)
                ->max(2100)
                ->step(1)
                ->default((int) now()->format('Y'))
                ->rules('required', 'integer'),

            Select::make(__('Month'), 'month')
                ->options([
                    1 => 'January',   2 => 'February', 3 => 'March',
                    4 => 'April',     5 => 'May',      6 => 'June',
                    7 => 'July',      8 => 'August',   9 => 'September',
                    10 => 'October', 11 => 'November', 12 => 'December',
                ])
                ->default((int) now()->format('m'))
                ->help(__('Used only when Mode = Single Month')),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $mode  = $fields->mode ?: 'month';
        $year  = (int) ($fields->year ?: now()->year);
        $month = $mode === 'month' ? (int) ($fields->month ?: now()->month) : null;

        $name = $mode === 'year'
            ? "ppm-year-{$year}.xlsx"
            : sprintf('ppm-%04d-%02d.xlsx', $year, $month);

        // maatwebsite/excel needs a tmp path then we return as ActionResponse::download
        $export = new PpmPerformanceExport($mode, $year, $month);
        $tmpRel = 'exports/' . uniqid('ppm_') . '.xlsx';
        Excel::store($export, $tmpRel, 'public');

        $path = storage_path('app/public/' . $tmpRel);

        return ActionResponse::download($name, asset('storage/' . $tmpRel));
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && (
            $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager')
        );
    }

    public function authorizedToRun(Request $request, $model)
    {
        return $this->authorizedToSee($request);
    }
}
