<?php

namespace App\Nova\Actions;

use App\Models\Engineer;
use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Notifications\NovaNotification;

/**
 * The admin (or the engineer manager, on the orders he can see) hands a work order to an engineer of his choosing — the first
 * assignment (when routing found nobody, or sent it to the engineer manager)
 * or a change of the engineer already on it.
 */
class ChangeWorkorderEngineer extends Action
{
    /** Stages where the order has not been picked up yet: a new engineer starts from confirmation. */
    private const NOT_STARTED = ['New', 'Awaiting Confirmation', 'Escalated to Engineer Manager'];

    public function name()
    {
        return 'تعيين / تغيير المهندس — Assign engineer';
    }

    public $confirmText = 'سيُسند أمر العمل للمهندس المختار ويظهر عنده لتأكيده.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $engineer = Engineer::with('user')->find($fields->engineer_id);
        if (! $engineer) {
            return Action::danger('اختر المهندس / choose an engineer.');
        }

        foreach ($models as $workorder) {
            if (in_array($workorder->wo_status, ['Closed', 'Rejected'], true) || $workorder->approval_status === 'Rejected') {
                return Action::danger('أمر العمل رقم ' . $workorder->id . ' مغلق أو مرفوض.');
            }
            if ($workorder->type !== 'PPM' && ! $workorder->approved_at_manager) {
                return Action::danger('أمر العمل رقم ' . $workorder->id . ' لم يُعتمد بعد — اعتمده أولاً ثم عيّن المهندس.');
            }

            $workorder->engineer_id = $engineer->id;
            $workorder->assigned_to_engineer_at = now();
            $workorder->assigned_to_engineer_by_id = auth()->id();

            if (in_array($workorder->wo_status, self::NOT_STARTED, true)) {
                // Taken back from the engineer manager's queue (or from nobody).
                $workorder->engineer_manager_id = null;
                $workorder->assigned_to_engineer_manager_at = null;
                $workorder->wo_status = 'Awaiting Confirmation';
            }

            $workorder->save();

            try {
                $engineer->user?->notify(
                    NovaNotification::make()
                        ->message('تم إسناد أمر العمل رقم ' . $workorder->id . ' إليك')
                        ->action('فتح / Open', \Laravel\Nova\URL::remote(Inventory::workorderUrl($workorder)))
                        ->icon('user')
                        ->type('info')
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Assign-engineer notification failed for WO ' . $workorder->id . ': ' . $e->getMessage());
            }
        }

        return Action::message('تم تعيين المهندس: ' . ($engineer->name_ar ?: $engineer->name_en));
    }

    public function fields(NovaRequest $request)
    {
        $engineers = Engineer::where('eng_status', true)->with('site')->orderBy('name_en')->get()
            ->mapWithKeys(function ($engineer) {
                $name = $engineer->name_ar ?: $engineer->name_en;
                $site = $engineer->site?->name_ar ?: $engineer->site?->name_en;

                return [$engineer->id => $site ? $name . ' — ' . $site : $name];
            })->all();

        return [
            Select::make('المهندس / Engineer', 'engineer_id')->options($engineers)->searchable()
                ->displayUsingLabels()->rules('required'),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')));
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if (! $this->authorizedToSee($request)
            || in_array($model->wo_status, ['Closed', 'Rejected'], true)
            || $model->approval_status === 'Rejected') {
            return false;
        }

        $user = $request->user();
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return true;
        }

        // The engineer manager: only on orders inside his own access.
        return \App\Models\Workorder::query()->withinAccessOf($user)->whereKey($model->getKey())->exists();
    }
}
