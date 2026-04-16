<?php
namespace App\Nova;

use App\Nova\Actions\DownloadPdf;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Allsubcontract extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Subcontract>
     */
    public static $model = \App\Models\Subcontract::class;

    //      public static function indexQuery(NovaRequest $request, $query)
    // {

    //     //   $role=$request->user()->roles()->first()? $request->user()->roles()->first()->name :'user';

    //      $query= $query->where('sub_status', true);

    // }

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Subcontracts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Subcontract');
    }

    // public static $tableStyle='tight' ;
    // public static $showColumnBorders = true;
    // public static $perPageOptions=[20 ,50 ,100];

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'contract_no';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'contract_no',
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
            ID::make(__('ID'), 'id')->sortable(),
            Text::make(__('Contract No'), 'contract_no')
                ->rules('required', 'max:255'),
            BelongsTo::make(__('Company'), 'company', Company::class),
            Date::make(__('Contract Start Date'), 'start_date')->rules('required'),
            Date::make(__('Contract End Date'), 'end_date')->rules('required'),

            Number::make(__('Equipment NO'), 'equipment_count')->rules('required'),
            Number::make(__('Contract Price'), 'price')->rules('required'),
            Boolean::make(__('Subcontract Status'), 'sub_status'),
            // Select::make(__('Status'),'status')->options([
            //                                 'Active' => 'Active',
            //                                 'Not Active' => 'Not Active',

            //                                 ])->hideFromIndex()->hideWhenCreating()->filterable(),
            Trix::make(__('Note'), 'note'),
            File::make(__('Contract Pdf'), 'contract_pdf'),
            Text::make('Contract Preview', function () {
                if ($this->contract_pdf) {
                    $pdfUrl = asset('storage/' . $this->contract_pdf);

                    return "
                    <div>
                        <p class='mb-4'>Click the button below to open PDF in a new tab:</p>
                        <a href='{$pdfUrl}' target='_blank' class='btn btn-primary'>
                            📄 Open PDF in New Tab
                        </a>
                        <div class='mt-4'>
                            <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                        </div>
                    </div>
                ";
                }
                return '<p>No PDF file uploaded</p>';
            })->asHtml()->onlyOnDetail(),
            BelongsToMany::make(__('Equipment'), 'equipment', Equipment::class)->fields(function ($request, $relatedModel) {
                return [
                    Number::make('Equipment Cost', 'equip_price'),
                ];
            })->withSubtitles()->searchable(),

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

        ];
    }
}
