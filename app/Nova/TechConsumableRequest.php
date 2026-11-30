<?php

namespace App\Nova;

use App\Nova\Actions\ApproveTechConsumable;
use App\Nova\Actions\CloseInkRequest;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class TechConsumableRequest extends Resource
{
    public static $model = \App\Models\TechConsumableRequest::class;
    public static $title = 'request_no';
    public static $search = ['id', 'request_no', 'consumable_type'];

    public static function label()
    {
        return __('Tech Consumables');
    }

    public static function singularLabel()
    {
        return __('Tech Consumable Request');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Request No'), 'request_no')
                ->readonly()
                ->sortable()
                ->exceptOnForms(),

            Select::make(__('Consumable Type'), 'consumable_type')
                ->options([
                    'Gloves' => __('Gloves'),
                    'Masks' => __('Masks'),
                    'Syringes' => __('Syringes'),
                    'Tubes' => __('Tubes'),
                    'Reagents' => __('Reagents'),
                    'Filters' => __('Filters'),
                    'Cables' => __('Cables'),
                    'Adapters' => __('Adapters'),
                    'Batteries' => __('Batteries'),
                    'Cleaning Supplies' => __('Cleaning Supplies'),
                    'Other' => __('Other'),
                ])
                ->displayUsingLabels()
                ->rules('required')
                ->sortable(),

            Number::make(__('Quantity'), 'quantity')
                ->default(1)
                ->rules('required', 'integer', 'min:1'),

            Badge::make(__('Status'), 'status')->map([
                'Pending' => 'info',
                'Manager Approved' => 'warning',
                'Engineer Approved' => 'success',
                'Qty Modified' => 'warning',
                'Rejected' => 'danger',
                'Hold' => 'warning',
                'Closed' => 'success',
            ])->sortable(),

            Number::make(__('Modified Qty'), 'modified_qty')
                ->readonly()
                ->hideFromIndex()
                ->showOnDetail(function () {
                    return $this->modified_qty !== null;
                }),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->readonly()
                ->hideFromIndex()
                ->showOnDetail(function () {
                    return $this->rejection_reason !== null;
                }),

            Text::make(__('Hold Reason'), 'hold_reason')
                ->readonly()
                ->hideFromIndex()
                ->showOnDetail(function () {
                    return $this->hold_reason !== null;
                }),

            File::make(__('Invoice PDF'), 'invoice_pdf')
                ->disk('public')
                ->path('tech-consumable-invoices')
                ->nullable()
                ->hideFromIndex(),

            BelongsTo::make(__('Requested By'), 'user', User::class)
                ->readonly()
                ->exceptOnForms(),

            new Panel(__('Approval Timeline'), [
                DateTime::make(__('Submitted At'), 'user_submitted_at')
                    ->readonly()
                    ->hideFromIndex()
                    ->exceptOnForms(),

                BelongsTo::make(__('Manager'), 'manager', User::class)
                    ->readonly()
                    ->nullable()
                    ->hideFromIndex()
                    ->exceptOnForms(),

                DateTime::make(__('Manager Approved At'), 'manager_approved_at')
                    ->readonly()
                    ->hideFromIndex()
                    ->exceptOnForms(),

                BelongsTo::make(__('Engineer'), 'engineer', User::class)
                    ->readonly()
                    ->nullable()
                    ->hideFromIndex()
                    ->exceptOnForms(),

                DateTime::make(__('Engineer Approved At'), 'engineer_approved_at')
                    ->readonly()
                    ->hideFromIndex()
                    ->exceptOnForms(),

                DateTime::make(__('Closed At'), 'closed_at')
                    ->readonly()
                    ->hideFromIndex()
                    ->exceptOnForms(),
            ]),
        ];
    }

    public function cards(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request) { return []; }

    public function actions(NovaRequest $request)
    {
        return [
            (new ApproveTechConsumable)->showInline(),
            (new CloseInkRequest)->showInline()->withName(__('Close Request')),
        ];
    }
}
