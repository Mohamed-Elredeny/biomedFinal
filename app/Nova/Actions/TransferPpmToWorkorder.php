<?php

namespace App\Nova\Actions;

use App\Models\Workorder;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class TransferPpmToWorkorder extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Transfer to PPM Workorder');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $month = (int) now()->format('m');
        $year = (int) now()->format('Y');
        $created = 0;
        $skipped = 0;

        foreach ($models as $model) {
            // Skip if WO already exists for this equipment+month+year
            $exists = Workorder::where('equipment_id', $model->id)
                ->where('type', 'PPM')
                ->where('ppm_month', $month)
                ->where('ppm_year', $year)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $engineer = $model->engineer;

            Workorder::create([
                'equipment_id' => $model->id,
                'engineer_id'  => $engineer?->id,
                'enggroup_id'  => $engineer?->enggroup_id ?? 1,
                'type'         => 'PPM',
                'complain'     => 'PPM - ' . now()->format('F Y'),
                'wo_date'      => now(),
                'ppm_month'    => $month,
                'ppm_year'     => $year,
            ]);

            $created++;
        }

        if ($skipped > 0) {
            return Action::message(__(':created workorder(s) created, :skipped skipped (already exist).', [
                'created' => $created,
                'skipped' => $skipped,
            ]));
        }

        return Action::message(__(':created PPM workorder(s) created successfully.', ['created' => $created]));
    }

    public function fields(NovaRequest $request)
    {
        return [];
    }
}
