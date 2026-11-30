<?php

namespace App\Nova\Filters;

use App\Support\Inventory;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class InventoryCategory extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'الفئة / Category';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return $value === 'general'
            ? $query->where(fn ($q) => $q->where('category', 'general')->orWhereNull('category'))
            : $query->where('category', $value);
    }

    public function options(NovaRequest $request)
    {
        return array_flip(Inventory::CATEGORIES);
    }
}
