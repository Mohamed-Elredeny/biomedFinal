<?php

namespace App\Nova;

use App\Nova\Actions\ApproveGasRequest;
use App\Nova\Actions\CloseInkRequest;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class GasRequestResource extends Resource
{
    public static $model = \App\Models\GasRequest::class;
    public static $title = 'request_no';
    public static $search = ['id', 'request_no'];

    public static function label()
    {
        return __('Gas Requests');
    }

    public static function singularLabel()
    {
        return __('Gas Request');
    }

    public static function uriKey()
    {
        return 'gas-requests';
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Request No'), 'request_no')
                ->readonly()
                ->sortable()
                ->exceptOnForms(),

            BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)
                ->searchable()
                ->rules('required'),

            Badge::make(__('Status'), 'status')->map([
                'Pending' => 'info',
                'Engineer Approved' => 'success',
                'Qty Modified' => 'warning',
                'Rejected' => 'danger',
                'Closed' => 'success',
            ])->sortable(),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->readonly()
                ->hideFromIndex()
                ->showOnDetail(function () {
                    return $this->rejection_reason !== null;
                }),

            File::make(__('Invoice PDF'), 'invoice_pdf')
                ->disk('public')
                ->path('gas-invoices')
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

                BelongsTo::make(__('Gas Engineer'), 'gasEngineer', User::class)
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

            HasMany::make(__('Gas Items'), 'items', GasRequestItemResource::class),
        ];
    }

    public function cards(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request) { return []; }

    public function actions(NovaRequest $request)
    {
        return [
            (new ApproveGasRequest)->showInline(),
            (new CloseInkRequest)->showInline()->withName(__('Close Request')),
        ];
    }
}
