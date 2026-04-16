<?php
namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Certificate extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Certificate>
     */
    public static $model = \App\Models\Certificate::class;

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
            Text::make(__('Certificate Description'), 'name')
                ->sortable()
                ->rules('required', 'max:255'),
            BelongsTo::make(__('Staff'), 'staff', Staff::class)->sortable()->filterable(),
            File::make(__('Certificate File'), 'certificate_pdf')->path('certificates'),

        //     Text::make('Certificate Preview', function () {
        //         if ($this->certificate_pdf) {
        //             $pdfUrl = asset('storage/' . $this->certificate_pdf);

        //             return "
        //     <div>
        //         <div class='mb-3 flex space-x-2'>
        //             <a href='{$pdfUrl}' target='_blank' class='btn btn-primary btn-sm'>
        //                 Open Separately
        //             </a>
        //             <a href='{$pdfUrl}' download class='btn btn-default btn-sm'>
        //                 Download
        //             </a>
        //         </div>
        //         <div class='mt-4'>
        //             <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
        //         </div>
        //     </div>
        // ";
        //         }
        //         return '<span class="text-gray-400">—</span>';
        //     })->asHtml()->onlyOnDetail(),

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
