<?php

namespace App\Nova\Metrics;

use App\Models\Supply;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

/**
 * V1-013/V1-020: Dashboard metric showing low stock supply items.
 */
class LowStockSupplies extends Value
{
                public $refreshWhenActionRuns = true;
                public function calculate(NovaRequest $request)
                {
                                $count = Supply::whereColumn('qty', '<=', 'min_qty')->count();

                                return $this->result($count)->format('0,0');
                }

                public $icon = 'exclamation';

                public function cacheFor()
                {
                                return now()->addMinute();
                }

                public function name()
                {
                                return __('Low Stock Supplies');
                }
}
