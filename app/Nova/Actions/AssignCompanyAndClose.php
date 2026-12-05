<?php

namespace App\Nova\Actions;

use App\Models\Calibration;
use App\Models\CalibrationDevice;
use App\Notifications\CalibrationStatusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Final EM step: enter the calibration company, upload its attachment,
 * and set a per-device expiry date. On submit the request transitions
 * to 'completed' and each pivot row gets calibration_date=today.
 */
class AssignCompanyAndClose extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'إغلاق الطلب';

    public function name()
    {
        return __('Assign Company & Close');
    }

    public function fields(NovaRequest $request)
    {
        $fields = [
            Text::make(__('Calibration Company'), 'company_name')
                ->rules('required', 'min:2'),

            File::make(__('Company Attachment (PDF)'), 'attachment')
                ->disk('public')
                ->path('calibrations')
                ->rules('required'),
        ];

        // Dynamically add a Date field per device on the calibration.
        // For auxiliary requests with many devices, we offer a SINGLE date
        // applied to all (saves the EM from typing 30+ identical dates).
        // We capture the *calibration date*; the expiry date is derived as
        // +1 year from that on save.
        $cal = $this->resolveCalibration($request);
        if ($cal) {
            $devices = $cal->devices()->with(['equipment', 'auxiliaryInstrument'])->get();

            if ($cal->type === Calibration::TYPE_AUXILIARY && $devices->count() > 5) {
                $fields[] = Date::make(__('Calibration Date (applied to all auxiliary devices)'), 'calibration_all')
                    ->default(now()->toDateString())
                    ->rules('required', 'date')
                    ->help(__('Expiry date is generated automatically as one year after this date.'));
            } else {
                foreach ($devices as $dev) {
                    $label = $dev->label . ' — ' . __('Calibration Date');
                    $fields[] = Date::make($label, 'calibration_' . $dev->id)
                        ->default(now()->toDateString())
                        ->rules('required', 'date')
                        ->help(__('Expiry date is generated automatically as one year after this date.'));
                }
            }
        }

        return $fields;
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user  = auth()->user();
        $count = 0;

        foreach ($models as $cal) {
            if (!in_array($cal->status, [Calibration::STATUS_ON_HOLD, Calibration::STATUS_EM_ACCEPTED], true)) {
                continue;
            }

            // Save per-device calibration dates; expiry is auto-set to +1 year.
            // If "calibration_all" was given (auxiliary batch), apply it to every device.
            $bulkCal = $fields->calibration_all ?? null;
            foreach ($cal->devices as $dev) {
                $calDate = $bulkCal ?: ($fields->{'calibration_' . $dev->id} ?? null);
                if (!$calDate) continue;

                $calCarbon = \Carbon\Carbon::parse($calDate);
                $dev->update([
                    'calibration_date' => $calCarbon->toDateString(),
                    'expiry_date'      => $calCarbon->copy()->addYear()->toDateString(),
                ]);
            }

            $cal->update([
                'status'                   => Calibration::STATUS_COMPLETED,
                'calibration_company_name' => $fields->company_name,
                'company_attachment_pdf'   => \App\Support\ActionUpload::store($fields->attachment, 'calibrations'),
                'hold_resumed_at'          => now(),
            ]);

            if ($requester = $cal->requestedBy) {
                $requester->notify(new CalibrationStatusNotification($cal, 'completed'));
            }
            $count++;
        }

        return $count
            ? Action::message(__('Request completed — :count calibration(s) closed.', ['count' => $count]))
            : Action::danger(__('Requests must be on hold (waiting for company) first.'));
    }

    protected function resolveCalibration(NovaRequest $request): ?Calibration
    {
        $id = $request->input('resources');
        if (is_array($id)) $id = $id[0] ?? null;
        $id = $id ?: $request->route('resourceId') ?: $request->input('resourceId');

        return $id ? Calibration::with('devices.equipment')->find($id) : null;
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && (
            $user->hasRole('engineer_manager')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin')
        );
    }

    public function authorizedToRun(Request $request, $model)
    {
        return in_array($model->status, [Calibration::STATUS_ON_HOLD, Calibration::STATUS_EM_ACCEPTED], true)
            && $this->authorizedToSee($request);
    }
}
