<?php

namespace App\Nova\Actions;

use PDF;
use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * V1-034: Print Spare Parts Request as PDF.
 */
class PrintSparePartsRequest extends Action
{
                use InteractsWithQueue, Queueable;

                public $name = 'Print Spare Parts';

                public function handle(ActionFields $fields, Collection $models)
                {
                                $project = Project::first();
                                $model = $models->first();

                                $needparts = \App\Models\Needpart::where('workorder_id', $model->id)->get();
                                $count = $needparts->count();
                                $print = max(0, 5 - $count);
                                $total = $needparts->sum('total_part_price');

                                $pdf = PDF::loadView('workorders.spareparts', [
                                                'workorder' => $model,
                                                'project' => $project,
                                                'needparts' => $needparts,
                                                'count' => $count,
                                                'print' => $print,
                                                'total' => $total,
                                ]);

                                $path = '/tmp/' . 'SparePartsRequest_' . $model->id . '.pdf';
                                $pdf->save(public_path($path));

                                return Action::download(url($path), 'SparePartsRequest.pdf', 'SparePartsRequest.pdf');
                }

                public function fields(NovaRequest $request)
                {
                                return [];
                }
}
