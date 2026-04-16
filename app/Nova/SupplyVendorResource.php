<?php

namespace App\Nova;

use Laravel\Nova\Fields\Email;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class SupplyVendorResource extends Resource
{
    public static $model = \App\Models\SupplyVendor::class;
    public static $title = 'company_name';
    public static $search = ['id', 'company_name', 'contact_person', 'email', 'supply_type'];

    public static function label()
    {
        return __('Supply Vendors');
    }

    public static function singularLabel()
    {
        return __('Supply Vendor');
    }

    public static function uriKey()
    {
        return 'supply-vendors';
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Company Name'), 'company_name')
                ->rules('required')
                ->sortable(),

            Text::make(__('Contact Person'), 'contact_person')
                ->nullable()
                ->sortable(),

            Text::make(__('Phone'), 'phone')
                ->nullable(),

            Email::make(__('Email'), 'email')
                ->nullable()
                ->sortable(),

            Text::make(__('Supply Type'), 'supply_type')
                ->nullable()
                ->sortable(),

            Textarea::make(__('Notes'), 'notes')
                ->nullable()
                ->alwaysShow(),
        ];
    }

    public function cards(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request) { return []; }
    public function actions(NovaRequest $request) { return []; }
}
