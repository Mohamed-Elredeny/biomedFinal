<?php

namespace App\Nova\Actions;

use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/** Downloads the selected order's workflow timeline and spare parts as Excel. */
class ExportWorkorderTimeline extends Action
{
    public $withoutConfirmation = true;

    public function name()
    {
        return 'تصدير سجل المسار / Export timeline';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $workorder = $models->first();

        if ($models->count() > 1) {
            return Action::danger('اختر أمر عمل واحد فقط / Select a single work order.');
        }

        return Action::openInNewTab(url('/workorders/' . $workorder->id . '/timeline-export'));
    }
}
