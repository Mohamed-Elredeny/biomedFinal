<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use App\Nova\Actions\CheckIn;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\FormData;
use App\Nova\Actions\CheckOut;
use Laravel\Nova\Fields\Select;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\BelongsTo;
use App\Nova\Actions\AttendanceExport;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;
class Monthlyreport extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Monthlyreport>
     */
    public static $model = \App\Models\Monthlyreport::class;


     /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Completion Rate Reports');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Completion Rate Report');
    }

      public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

    public static function authorizedToCreate(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        if (!$user) return false;

        // Engineers create reports for themselves.
        // Admin / superadmin / engineer_manager can create on behalf of any engineer.
        return (bool) $user->engineer
            || $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager');
    }

    /**
     * Force a sane redirect target after create — guards against the
     * `Nova.visit(undefined) → reading 'url' of undefined` TypeError when
     * the resource's getKey() ever resolves to null mid-flight.
     */
    public static function redirectAfterCreate(NovaRequest $request, $resource)
    {
        $key = $resource->resource->getKey();
        return $key
            ? '/resources/' . static::uriKey() . '/' . $key
            : '/resources/' . static::uriKey();
    }

    public function authorizedToUpdate(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        if (!$user) return false;

        // Engineer can edit only their own report.
        if ($user->engineer && $this->engineer_id === $user->engineer->id) {
            return true;
        }

        // Admin / superadmin can edit any report (e.g. to add notes).
        return $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public function authorizedToDelete(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        if (!$user) return false;
        return $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();

        // Admin / superadmin / engineer_manager see all reports.
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return $query;
        }

        // Engineer sees only their own.
        if ($user->hasRole('engineer')) {
            return $user->engineer
                ? $query->where('engineer_id', $user->engineer->id)
                : $query->whereRaw('0 = 1');
        }

        return $query->whereRaw('0 = 1');
    }

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'id';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id',
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        // Monthly reports are tracked per month/year only — the day is irrelevant,
        // so we capture Month + Year and store the 1st of that month in `date`.
        $months = [];
        foreach (range(1, 12) as $m) {
            $months[$m] = \Illuminate\Support\Carbon::create(null, $m, 1)->format('F');
        }
        $years = [];
        foreach (range((int) now()->year - 5, 2060) as $y) {
            $years[$y] = (string) $y;
        }

        return [
            ID::make()->sortable(),

            // Index/detail — show month + year only (no day).
            Date::make(__('Report Date'), 'date')
                ->displayUsing(fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('F Y') : '-')
                ->sortable()
                ->filterable()
                ->exceptOnForms(),

            // Create/edit — Month + Year, composed into `date` (1st of the month).
            Select::make(__('Month'), 'report_month')
                ->options($months)
                ->displayUsingLabels()
                ->onlyOnForms()
                ->rules('required')
                ->resolveUsing(fn () => $this->date ? (int) \Illuminate\Support\Carbon::parse($this->date)->month : (int) now()->month)
                ->fillUsing(fn () => null), // the Year field composes both into `date`

            Select::make(__('Year'), 'report_year')
                ->options($years)
                ->displayUsingLabels()
                ->onlyOnForms()
                ->rules('required')
                ->resolveUsing(fn () => $this->date ? (int) \Illuminate\Support\Carbon::parse($this->date)->year : (int) now()->year)
                ->fillUsing(function ($request, $model) {
                    $month = (int) $request->input('report_month', now()->month);
                    $year  = (int) $request->input('report_year', now()->year);
                    if ($month < 1 || $month > 12) {
                        $month = (int) now()->month;
                    }
                    $model->date = \Illuminate\Support\Carbon::create($year, $month, 1)->toDateString();
                }),

            BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)
                ->nullable()
                ->sortable()
                ->filterable()
                // Engineers don't pick — their own engineer is auto-assigned on create.
                // Admin / superadmin / engineer_manager can pick any engineer.
                ->hideWhenCreating(fn ($request) => (bool) $request->user()?->engineer)
                ->rules(function ($request) {
                    return $request->user()?->engineer ? [] : ['required'];
                })
                ->readonly(fn ($request) => (bool) $this->resource->id),

            // Region — drives the per-region "ملخص إنجاز العمل" rollup. Left blank
            // it auto-fills from the engineer's region on save (Monthlyreport model).
            BelongsTo::make(__('Region'), 'site', Site::class)
                ->nullable()
                ->sortable()
                ->filterable()
                ->help(__('Leave empty to auto-fill from the engineer\'s region.')),

            File::make(__('Monthly Report'), 'monthpdf')
                ->disk('public')
                ->path('monthreports'),

            Number::make(__('Completion Rate'), 'completion_rate')
                ->min(0)
                ->max(100)
                ->step(1)
                ->rules('nullable', 'integer', 'between:0,100')
                ->help(__('Enter a whole number between 0 and 100 (e.g. 20 for 20%)'))
                ->displayUsing(fn ($v) => $v === null ? '-' : $v . '%')
                ->sortable()
                ->filterable(),

            // Reason for not reaching 100% — revealed on the form only when the
            // completion rate is below 100, and required in that case (server-side
            // via the closure rule so it holds even if dependsOn is bypassed).
            Textarea::make(__('Reason for not reaching 100%'), 'completion_reason')
                ->rows(3)
                ->nullable()
                ->hideFromIndex()
                ->help(__('Required when the completion rate is below 100% — explain why.'))
                ->hide()
                ->dependsOn(['completion_rate'], function (Textarea $field, NovaRequest $request, FormData $form) {
                    $rate = $form->completion_rate;
                    if ($rate !== null && $rate !== '' && (int) $rate < 100) {
                        $field->show();
                    }
                })
                ->rules(function (NovaRequest $request) {
                    // Required only when a completion rate below 100% is submitted.
                    $rate = $request->input('completion_rate');

                    return ($rate !== null && $rate !== '' && (int) $rate < 100)
                        ? ['required', 'string']
                        : ['nullable', 'string'];
                }),

            Trix::make(__('Note'), 'note')->nullable()->alwaysShow(),
        ];
    }

    /**
     * Get the cards available for the request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function cards(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function filters(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function lenses(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function actions(NovaRequest $request)
    {
        return [
               (new DownloadExcel)->withHeadings(),
            new DownloadPdf,

            // "Print All" → opens the per-region ملخص إنجاز العمل for a chosen
            // month, pre-filled from these reports. Admin / EM only.
            (new \App\Nova\Actions\GenerateCompletionSummary)
                ->canSee(fn ($request) => $request->user()
                    && ($request->user()->hasRole('admin')
                        || $request->user()->hasRole('superadmin')
                        || $request->user()->hasRole('engineer_manager'))),
        ];
    }
}
