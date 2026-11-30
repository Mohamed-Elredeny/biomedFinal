<?php

namespace App\Nova;

use App\Models\StockRequestItem as StockRequestItemModel;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Http\Requests\NovaRequest;

/** A line (بند) of a stock request. Managed from inside its request. */
class StockRequestItem extends Resource
{
    public static $model = StockRequestItemModel::class;

    public static $title = 'id';

    public static $search = ['id'];

    public static $displayInNavigation = false;

    public static $with = ['supply', 'stockRequest'];

    public static function label()
    {
        return 'بنود الطلب / Request items';
    }

    public static function singularLabel()
    {
        return 'بند / Item';
    }

    private static function isAdmin(Request $request): bool
    {
        $user = $request->user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('superadmin')));
    }

    private function requestIsOpen(): bool
    {
        return ! $this->resource->exists || (bool) $this->resource->stockRequest?->isOpen();
    }

    public static function authorizedToViewAny(Request $request)
    {
        return static::isAdmin($request) || (bool) $request->user()?->hasRole('engineer_manager');
    }

    public function authorizedToView(Request $request)
    {
        return static::authorizedToViewAny($request);
    }

    public static function authorizedToCreate(Request $request)
    {
        return static::isAdmin($request);
    }

    // Once a request is received its lines are history — stock was booked from them.
    public function authorizedToUpdate(Request $request)
    {
        return static::isAdmin($request) && $this->requestIsOpen();
    }

    public function authorizedToDelete(Request $request)
    {
        return static::isAdmin($request) && $this->requestIsOpen();
    }

    public function authorizedToReplicate(Request $request)
    {
        return false;
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('الطلب / Request', 'stockRequest', StockRequest::class)->hideFromIndex(),

            BelongsTo::make('الصنف / Item', 'supply', Supply::class)->searchable()->withoutTrashed(),

            Number::make('المتوفر الآن / In stock', function () {
                return (int) ($this->resource->supply?->qty ?? 0);
            })->exceptOnForms(),

            Number::make('الكمية المطلوبة / Qty requested', 'qty_requested')->min(1)->rules('required', 'integer', 'min:1'),

            Number::make('الكمية المستلمة / Qty received', 'qty_received')->min(0)->nullable()
                ->rules('nullable', 'integer', 'min:0')
                ->help('اتركها فارغة لاستلام الكمية المطلوبة كاملة / leave empty to receive the full requested quantity'),
        ];
    }
}
