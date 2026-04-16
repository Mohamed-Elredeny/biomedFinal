<?php

namespace App\Nova;

use App\Nova\Actions\ApproveInkRequest;
use App\Nova\Actions\CloseInkRequest;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class InkRequest extends Resource
{
    public static $model = \App\Models\InkRequest::class;
    public static $title = 'request_no';
    public static $search = ['id', 'request_no', 'beneficiary_name', 'ink_color'];

    public static function label()
    {
        return __('Ink Requests');
    }

    public static function singularLabel()
    {
        return __('Ink Request');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Request No'), 'request_no')
                ->readonly()
                ->sortable()
                ->exceptOnForms(),

            Select::make(__('Ink Type'), 'ink_type')
                ->options([
                    'device' => __('Device'),
                    'office' => __('Office'),
                ])
                ->displayUsingLabels()
                ->rules('required')
                ->sortable(),

            // Device ink fields
            BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)
                ->searchable()
                ->nullable()
                ->hideFromIndex(),

            Text::make(__('Lab Number'), 'lab_number')
                ->nullable()
                ->hideFromIndex(),

            BelongsTo::make(__('Department'), 'department', Department::class)
                ->nullable()
                ->hideFromIndex(),

            // Office ink fields
            Text::make(__('Beneficiary Name'), 'beneficiary_name')
                ->nullable()
                ->hideFromIndex(),

            Text::make(__('Office Number'), 'office_number')
                ->nullable()
                ->hideFromIndex(),

            // Common fields
            Number::make(__('Quantity'), 'quantity')
                ->default(1)
                ->rules('required', 'integer', 'min:1'),

            Text::make(__('Ink Color'), 'ink_color')
                ->nullable(),

            Image::make(__('Ink Level Image'), 'ink_level_image')
                ->disk('public')
                ->path('ink-requests')
                ->rules('required')
                ->prunable(),

            Badge::make(__('Status'), 'status')->map([
                'Pending' => 'info',
                'Manager Approved' => 'warning',
                'Engineer Approved' => 'success',
                'Qty Modified' => 'warning',
                'Rejected' => 'danger',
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

            File::make(__('Invoice PDF'), 'invoice_pdf')
                ->disk('public')
                ->path('ink-invoices')
                ->nullable()
                ->hideFromIndex(),

            BelongsTo::make(__('Requested By'), 'user', User::class)
                ->readonly()
                ->exceptOnForms(),

            new Panel(__('Approval Timeline'), [
                DateTime::make(__('User Approved At'), 'user_approved_at')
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
            (new ApproveInkRequest)->showInline(),
            (new CloseInkRequest)->showInline(),
        ];
    }
}
