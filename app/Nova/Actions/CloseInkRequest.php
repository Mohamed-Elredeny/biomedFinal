<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Http\Requests\NovaRequest;

class CloseInkRequest extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Close Request');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $inkRequest) {
            if ($fields->invoice_pdf) {
                $path = $fields->invoice_pdf->store('ink-invoices', 'public');
                $inkRequest->invoice_pdf = $path;
            }

            $inkRequest->status = 'Closed';
            $inkRequest->closed_at = now();
            $inkRequest->save();
        }

        return Action::message(__('Ink request(s) closed successfully.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            File::make(__('Invoice PDF'), 'invoice_pdf')
                ->rules('required')
                ->help(__('Upload the invoice PDF to close this request')),
        ];
    }
}
