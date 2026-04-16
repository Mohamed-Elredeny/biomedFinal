<?php

namespace App\Nova\Actions;

use App\Models\Workorder;
use App\Models\Sparepart;
use App\Models\Purchaseorder;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Http\Requests\NovaRequest;
use Illuminate\Http\Request;

class RequestSpareParts extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Request Spare Parts';

    public function handle(ActionFields $fields, Collection $models): mixed
    {
        foreach ($models as $workorder) {
            $sparepart = Sparepart::find($fields->sparepart_id);
            
            $poNo = 'PO-' . (Purchaseorder::count() + 1);
            
            $purchaseOrder = Purchaseorder::create([
                'po_no' => $poNo,
                'workorder_id' => $workorder->id,
                'equipment_id' => $workorder->equipment_id,
                'company_id' => $fields->company_id,
                'total_price' => $fields->quantity * ($sparepart->price ?? 0),
                'status' => 'Pending',
                'po_date' => now(),
            ]);

            $workorder->update([
                'wo_status' => 'External Parts Requested',
                'external_parts_requested_at' => now(),
            ]);

            $workorder->needparts()->create([
                'sparepart_id' => $fields->sparepart_id,
                'qty' => $fields->quantity,
                'price' => $sparepart->price ?? 0,
                'purchaseorder_id' => $purchaseOrder->id,
            ]);
        }

        return Action::message(__('Spare parts request created successfully!'));
    }

    public function fields(NovaRequest $request): array
    {
        return [
            BelongsTo::make(__('Spare Part'), 'sparepart', Sparepart::class)
                ->rules('required')
                ->searchable(),

            Number::make(__('Quantity'), 'quantity')
                ->rules('required', 'min:1')
                ->min(1),

            BelongsTo::make(__('Supplier Company'), 'company', \App\Nova\Company::class)
                ->rules('required')
                ->searchable(),

            Text::make(__('Estimated Price'), function () {
                return 'Auto-calculated';
            })->onlyOnDetail(),

            Textarea::make(__('Notes'), 'notes')
                ->rows(3),
        ];
    }
}
