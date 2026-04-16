<?php

namespace App\Nova\Actions;

use App\Models\Needpart;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

class ApprovePartsQuotation extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Approve Parts Quotation');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $workorder = $models->first();
        $decision = $fields->decision;

        if ($decision === 'approve') {
            $totalPrice = Needpart::where('workorder_id', $workorder->id)->sum('total_part_price');
            
            $workorder->update([
                'wo_status' => 'Parts Approved',
                'parts_approved_at' => now(),
            ]);

            return Action::message(__('Parts approved! Total: ') . number_format($totalPrice, 2) . ' EGP');
        } else {
            $workorder->update([
                'wo_status' => 'External Parts Requested',
                'parts_quotation' => null,
            ]);

            return Action::message(__('Parts quotation rejected. Status reverted to "External Parts Requested"'));
        }
    }


    public function fields(NovaRequest $request)
    {
        $workorderId = $request->resourceId ?? null;
        $total = 0;
        
        if ($workorderId) {
            $needparts = Needpart::where('workorder_id', $workorderId)->get();
            $total = $needparts->sum('total_part_price');
        }

        $fields = [];

        if ($total > 0) {
            $fields[] = \Laravel\Nova\Fields\Text::make(__('Total Parts Value'), function () use ($total) {
                return number_format($total, 2) . ' EGP';
            })->onlyOnForms();
        }

        $fields[] = Select::make(__('Decision'), 'decision')
            ->options([
                'approve' => __('Approve'),
                'reject' => __('Reject'),
            ])
            ->default('approve')
            ->required();

        return $fields;
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if (!$request->user()->hasRole('admin') && !$request->user()->hasRole('superadmin')) {
            return false;
        }

        if (in_array($model->wo_status, ['Closed', 'Complete'])) {
            return false;
        }

        return in_array($model->wo_status, ['Parts Under Review', 'Parts Approved']);
    }
}
