<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * V1-025: Filter equipment by class (criticality).
 */
class EquipmentClass extends Filter
{
                public $name = 'Equipment Class';

                public function apply(NovaRequest $request, $query, $value)
                {
                                return $query->where('class', $value);
                }

                public function options(NovaRequest $request)
                {
                                return [
                                                'Class A (Critical)' => 'A',
                                                'Class B (Important)' => 'B',
                                                'Class C (Standard)' => 'C',
                                ];
                }
}
