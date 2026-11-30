<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Number;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Http\Requests\NovaRequest;

class Project extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Project>
     */
    public static $model = \App\Models\Project::class;
    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Projects');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Project');
    }
    
    public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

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
        return [
            ID::make()->sortable(),
            Text::make(__('Country Name En'), 'country_en')->rules('required'),
            Text::make(__('Country Name Ar'), 'country_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Ministry Name En'), 'ministry_en')->rules('required'),
            Text::make(__('Ministry Name Ar'), 'ministry_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Project Name En'), 'project_en')->rules('required'),
            Text::make(__('Project Name Ar'), 'project_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Department Name En'), 'department_en')->rules('required'),
            Text::make(__('Department Name Ar'), 'department_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Contractor Name En'), 'contractor_en'),
            Text::make(__('Contractor Name Ar'), 'contractor_ar')->hideFromIndex(),
            Image::make(__('Project Image'),'image')->path('project')->hideFromIndex(),
            Text::make(__('Project Type'),'type'),
            Number::make(__('PPM Month'), 'ppm_month')->min(1)->max(12),
            // Work-order print signatures (مدير شعبة الإسناد الفني + المعتمِد).
            Text::make(__('Support Technical Rank'), 'support_rank')->rules('required')->hideFromIndex(),
            Text::make(__('Support Technical Name'), 'support_name')->rules('required')->hideFromIndex(),
            Text::make(__('WO Approver Rank'), 'wo_director_rank')->hideFromIndex()
                ->help(__('Approver rank shown on work-order prints — separate from the calibration forms.')),
            Text::make(__('WO Approver Name'), 'wo_director_name')->hideFromIndex()
                ->help(__('Approver name shown on work-order prints — separate from the calibration forms.')),

            // Calibration-forms signer #1 — الإسناد الفني (position + rank + name).
            Text::make(__('Calibration Support Title'), 'cal_support_title')->hideFromIndex()
                ->help(__('First signer position shown on calibration prints — e.g. مدير شعبة الإسناد الفني.')),
            Text::make(__('Calibration Support Rank'), 'cal_support_rank')->hideFromIndex()
                ->help(__('Optional rank for the الإسناد الفني signer — prints only when filled.')),
            Text::make(__('Calibration Support Name'), 'cal_support_name')->hideFromIndex()
                ->help(__('Optional name for the الإسناد الفني signer — prints only when filled.')),

            // Calibration-forms signer #2 — division manager (مدير الشعبة), used
            // by the 3-signer calibration forms (1027/1).
            Text::make(__('Calibration Division Title'), 'cal_division_title')->hideFromIndex()
                ->help(__('Middle signer position on 3-signer calibration forms — e.g. مدير الشعبة.')),
            Text::make(__('Calibration Division Rank'), 'cal_division_rank')->hideFromIndex()
                ->help(__('Optional rank for the مدير الشعبة signer — prints only when filled.')),
            Text::make(__('Calibration Division Name'), 'cal_division_name')->hideFromIndex()
                ->help(__('Optional name for the مدير الشعبة signer — prints only when filled.')),

            // Contract value — the base figure of the المستخلصات (contract payments) screen.
            \Laravel\Nova\Fields\Currency::make('قيمة العقد / Contract Value', 'contract_value')->currency('SAR')
                ->nullable()->hideFromIndex()
                ->help('تُحسب عليها المستخلصات: المصروف، المستحق والمتبقي من العقد.'),

            // Quality-form position titles (printed without personal names).
            Text::make('مسمى مدير قسم الصيانة / Maintenance Manager Title', 'qf_maintenance_title')->hideFromIndex()
                ->help('أول توقيع في نموذجي 1011/4 و 1027/1 — يُطبع المسمى فقط بدون اسم.'),
            Text::make('مسمى مدير قسم الدعم الفني / Technical Support Manager Title', 'qf_support_title')->hideFromIndex()
                ->help('توقيع نموذج الإخطار 1011/5.'),

            // Calibration-forms signer #3 — approver (مدير إدارة المختبرات الجنائية).
            Text::make(__('Director Title'), 'director_title')->hideFromIndex()
                ->help(__('Approver position shown on calibration forms — e.g. مدير إدارة المختبرات الجنائية.')),
            Text::make(__('Director Rank'), 'director_rank')->rules('required')->hideFromIndex()
                ->help(__('Approver rank shown on calibration forms (1027/x).')),
            Text::make(__('Director Name'), 'director_name')->rules('required')->hideFromIndex()
                ->help(__('Approver name shown on calibration forms (1027/x).')),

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
            //   new DownloadPdf ,
        ];
    }
}
