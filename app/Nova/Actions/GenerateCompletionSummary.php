<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Actions\ActionResponse;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Standalone "ملخص إنجاز العمل" action on the Completion Rate Reports
 * (Monthlyreport) resource. Picks a Month + Year, then opens the Work
 * Completion Summary form pre-filled with each region's completion rate
 * (averaged from that region's engineers' monthly reports).
 */
class GenerateCompletionSummary extends Action
{
    use InteractsWithQueue, Queueable;

    /** Runs without selecting any rows — it's a "print the summary" button. */
    public $standalone = true;

    public $name = 'ملخص إنجاز العمل (طباعة)';

    public function handle(ActionFields $fields, Collection $models)
    {
        $month = (int) $fields->month;
        $year  = (int) $fields->year;

        return ActionResponse::openInNewTab(
            route('reports.completion-summary', ['month' => $month, 'year' => $year])
        );
    }

    public function fields(NovaRequest $request)
    {
        $months = [];
        foreach (range(1, 12) as $m) {
            $months[$m] = Carbon::create(null, $m, 1)->format('F');
        }
        $years = [];
        foreach (range((int) now()->year - 5, 2060) as $y) {
            $years[$y] = (string) $y;
        }

        return [
            Select::make(__('Month'), 'month')
                ->options($months)
                ->default((string) now()->month)
                ->rules('required'),

            Select::make(__('Year'), 'year')
                ->options($years)
                ->default((string) now()->year)
                ->rules('required'),
        ];
    }
}
