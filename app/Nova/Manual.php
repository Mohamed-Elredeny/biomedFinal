<?php
namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Manual extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Manual>
     */
    public static $model = \App\Models\Manual::class;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'name';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'name',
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
            Text::make(__('Manual Description'), 'name')
                ->sortable()
                ->rules('required', 'max:255'),
            Select::make(__('Manual Type'), 'manual_type')->options([
                'Operation' => 'Operation',
                'Service'   => 'Service',
                'Other'     => 'Other',
            ])->rules('required'),

            File::make(__('Manual File'), 'manual_pdf')->path('manuals')->rules('required'),

            // Text::make('Manual Preview', function () {
            //     if ($this->manual_pdf) {
            //         $pdfUrl = asset('storage/' . $this->manual_pdf);

            //         return "
            //         <div>
            //             <p class='mb-4'>Click the button below to open PDF in a new tab:</p>
            //             <a href='{$pdfUrl}' target='_blank' class='btn btn-primary'>
            //                 📄 Open PDF in New Tab
            //             </a>
            //             <div class='mt-4'>
            //                 <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
            //             </div>
            //         </div>
            //     ";
            //     }
            //     return '<p>No PDF file uploaded</p>';
            // })->asHtml()->onlyOnDetail(),

            BelongsTo::make(__('Department'), 'department', Department::class)->sortable()->filterable()->nullable(),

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
        return [];
    }
}
