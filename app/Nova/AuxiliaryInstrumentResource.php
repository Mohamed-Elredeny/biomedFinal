<?php

namespace App\Nova;

use App\Models\AuxiliaryInstrument;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Admin-only catalogue of Central Lab auxiliary devices (الأجهزة المساندة),
 * grouped by specialty/section. Admins add, rename, re-quantity, or remove
 * devices here; the calibration request picker reads the same table, so new
 * devices become immediately selectable for that specialty.
 *
 * Deletion is blocked while a device is attached to any calibration request
 * (see authorizedToDelete + the model's deleting guard) to avoid orphaning
 * historical certificates.
 */
class AuxiliaryInstrumentResource extends Resource
{
    public static $model = AuxiliaryInstrument::class;
    public static $title = 'instrument_name';
    public static $search = ['id', 'instrument_name'];

    public static function label()        { return __('Auxiliary Devices'); }
    public static function singularLabel(){ return __('Auxiliary Device'); }

    protected static function isAdmin(Request $request): bool
    {
        $u = $request->user();
        return $u && ($u->hasRole('admin') || $u->hasRole('superadmin'));
    }

    public static function authorizedToCreate(Request $request)     { return static::isAdmin($request); }
    public static function availableForNavigation(Request $request) { return static::isAdmin($request); }

    public function authorizedToUpdate(Request $request) { return static::isAdmin($request); }

    public function authorizedToDelete(Request $request)
    {
        if (!static::isAdmin($request)) {
            return false;
        }

        // Don't allow removing a device that's referenced by a calibration
        // request — there's no FK cascade, so it would orphan past records.
        return !($this->resource->exists && $this->resource->calibrationDevices()->exists());
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        if (!static::isAdmin($request)) {
            return $query->whereRaw('0 = 1');
        }

        return $query->orderBy('section')->orderBy('instrument_name');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable()->hideFromIndex(),

            Select::make(__('Specialty'), 'section')
                ->options(AuxiliaryInstrument::SECTIONS)
                ->displayUsingLabels()
                ->rules('required', Rule::in(array_keys(AuxiliaryInstrument::SECTIONS)))
                ->sortable()
                ->filterable(),

            Text::make(__('Device Name'), 'instrument_name')
                ->rules('required', 'string', 'max:255')
                // Unique per specialty — matches the (instrument_name, section)
                // unique key on the table so we fail validation cleanly instead
                // of throwing a DB integrity error.
                ->creationRules([
                    Rule::unique('auxiliary_instruments', 'instrument_name')
                        ->where(fn ($q) => $q->where('section', $request->input('section'))),
                ])
                ->updateRules([
                    Rule::unique('auxiliary_instruments', 'instrument_name')
                        ->where(fn ($q) => $q->where('section', $request->input('section')))
                        ->ignore($request->resourceId),
                ])
                ->sortable(),

            Number::make(__('Default Quantity'), 'quantity')
                ->min(1)->step(1)
                ->default(1)
                ->rules('required', 'integer', 'min:1')
                ->help(__('Pre-filled quantity when this device is added to a request (can be overridden per request).')),

            Number::make(__('In Use (requests)'), function () {
                return $this->resource->calibrationDevices()->count();
            })->exceptOnForms()
              ->help(__('Number of calibration request lines using this device. Devices in use cannot be deleted.')),
        ];
    }

    public function actions(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request)  { return []; }
    public function cards(NovaRequest $request)   { return []; }
}
