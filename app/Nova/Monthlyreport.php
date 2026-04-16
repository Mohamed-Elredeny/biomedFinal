<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use App\Nova\Actions\CheckIn;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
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
        return __('Monthlyreports');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Monthlyreport');
    }

      public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

      public static function indexQuery(NovaRequest $request, $query)
    {
       
        $role  = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';
       
        switch ($role) {
            case 'superadmin':
            case 'admin':

                break;

           

            case 'engineer':
                if ($request->user()->engineer) {
                    $eng = $request->user()->engineer->id;

                    return $query->where('engineer_id', $eng);
                } else {
                    return $query->whereRaw('0 = 1');
                }

                break;
           
        }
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
        return [
            ID::make()->sortable(),
              Date::make(__('Report Date'), 'date')->sortable()->filterable()->default(now()),
            BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->nullable()->sortable()->filterable()->hideWhenCreating()->readonly(function ($request) {
                   return true ;
                }),
                BelongsTo::make(__('Site'), 'site', Site::class)->nullable()->sortable()->filterable(),

               File::make(__('Monthly Report'), 'monthpdf')->path('monthreports'),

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
        ];
    }
}
