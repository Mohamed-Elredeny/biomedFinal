<?php

namespace App\Nova\Repeater;

use Laravel\Nova\Fields\Repeater\Repeatable;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\Sparepart;

class PartQuotationItem extends Repeatable
{
    public function fields(NovaRequest $request)
    {
        $spareparts = Sparepart::pluck('name_en', 'id')->toArray();
        $spareparts = ['' => '-- ' . __('Select Existing') . ' --'] + $spareparts;

        return [
            Select::make(__('Spare Part'), 'sparepart_id')
                ->options($spareparts)
                ->nullable()
                ->help(__('Choose from existing')),

            Text::make(__('Or New Name'), 'new_part_name')
                ->nullable()
                ->help(__('If not in list')),

            Number::make(__('Unit Price'), 'part_price')
                ->nullable()
                ->min(0)
                ->step(0.01),

            Number::make(__('Qty'), 'need_qty')
                ->default(1)
                ->min(1),

            Text::make(__('Note'), 'note')
                ->nullable(),
        ];
    }
}
