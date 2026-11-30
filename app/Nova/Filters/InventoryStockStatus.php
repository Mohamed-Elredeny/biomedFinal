<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class InventoryStockStatus extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'حالة المخزون / Stock status';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return match ($value) {
            'out'   => $query->where('qty', '<=', 0),
            'low'   => $query->where('qty', '>', 0)->whereColumn('qty', '<=', 'min_qty'),
            'in'    => $query->where('qty', '>', 0)->whereColumn('qty', '>', 'min_qty'),
            default => $query,
        };
    }

    public function options(NovaRequest $request)
    {
        return [
            'متوفر / In stock'        => 'in',
            'منخفض / Low stock'       => 'low',
            'غير متوفر / Out of stock' => 'out',
        ];
    }
}
