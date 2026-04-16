<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class CalibrationResource extends Resource
{
    public static $model = \App\Models\Calibration::class;
    public static $title = 'id';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;

    public static $search = ['id', 'vendor_name', 'calibrated_by'];

    public static function label()
    {
        return __('Calibrations');
    }

    public static function singularLabel()
    {
        return __('Calibration');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)
                ->searchable()
                ->rules('required'),

            Date::make(__('Calibration Date'), 'calibration_date')
                ->rules('required')
                ->sortable(),

            Date::make(__('Expiry Date'), 'expiry_date')
                ->rules('required')
                ->sortable(),

            Badge::make(__('Status'), function () {
                return $this->calibration_status;
            })->map([
                'Valid' => 'success',
                'Expiring Soon' => 'warning',
                'Expired' => 'danger',
                'Unknown' => 'info',
            ])->onlyOnIndex(),

            Text::make(__('Calibrated By'), 'calibrated_by')->nullable(),
            Text::make(__('Vendor'), 'vendor_name')->nullable(),

            File::make(__('Certificate'), 'certificate_pdf')
                ->disk('public')
                ->path('calibrations')
                ->nullable(),

            Textarea::make(__('Notes'), 'notes')->nullable()->alwaysShow(),

            BelongsTo::make(__('Created By'), 'createdByUser', User::class)
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),
        ];
    }

    public static function afterCreate(NovaRequest $request, $model)
    {
        $equipment = $model->equipment;
        if ($equipment) {
            $equipment->update([
                'last_calibration_date' => $model->calibration_date,
                'next_calibration_date' => $model->expiry_date,
            ]);
        }
    }

    public function cards(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request) { return []; }
    public function actions(NovaRequest $request) { return []; }
}
