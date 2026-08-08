<?php

namespace App\Nova;

use App\Models\CalibrationDevice;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Http\Requests\NovaRequest;

class CalibrationDeviceResource extends Resource
{
    public static $model = CalibrationDevice::class;
    public static $title = 'id';
    public static $tableStyle = 'tight';
    public static $perPageOptions = [25, 50];

    public static function label()        { return __('Device Certificates'); }
    public static function singularLabel(){ return __('Device Certificate'); }

    public static function authorizedToCreate(Request $request)    { return false; }
    public function authorizedToDelete(Request $request)
    {
        $u = $request->user();
        return $u && ($u->hasRole('admin') || $u->hasRole('superadmin'));
    }

    public static function availableForNavigation(Request $request) { return false; }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->hideFromIndex(),

            BelongsTo::make(__('Calibration'), 'calibration', CalibrationResource::class),

            BelongsTo::make(__('Equipment'), 'equipment', Equipment::class),

            Date::make(__('Calibration Date'), 'calibration_date')
                ->help(__('Auto-stamped when the request is closed')),

            Date::make(__('Expiry Date'), 'expiry_date'),

            Badge::make(__('Validity'), function () {
                return $this->resource->calibration_status;
            })->map([
                'Valid'         => 'success',
                'Expiring Soon' => 'warning',
                'Expired'       => 'danger',
                'Pending'       => 'info',
            ]),
        ];
    }

    public function actions(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request)  { return []; }
    public function cards(NovaRequest $request)   { return []; }
}
