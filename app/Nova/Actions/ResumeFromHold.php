<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Engineer Manager (or admin override on Supply/Services/PPM) releases a
 * workorder from Hold and pushes it back into the workflow.
 */
class ResumeFromHold extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Resume from Hold');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = request()->user();

        foreach ($models as $workorder) {
            $existingComment = trim((string) $workorder->engineer_comment);
            $resumeNote = trim((string) $fields->resume_note);
            $stamp = '[' . __('Resumed from Hold') . ' @ ' . now()->format('Y-m-d H:i') . ']';
            $combined = $existingComment === ''
                ? $stamp . ($resumeNote !== '' ? ' ' . $resumeNote : '')
                : $existingComment . "\n\n" . $stamp . ($resumeNote !== '' ? ' ' . $resumeNote : '');

            $data = [
                'engineer_comment'                  => $combined,
                'hold_resumed_at'                   => now(),
                'hold_resumed_by_id'                => $user?->id,
                'engineer_manager_id'               => $workorder->engineer_manager_id ?: $user?->id,
            ];

            switch ($fields->resume_action) {
                case 'resolved':
                    $data['wo_status'] = 'In Process';
                    $data['central_engineer_resolved_at']    = now();
                    $data['central_engineer_resolved_by_id'] = $user?->id;
                    break;

                case 'escalated':
                    $data['wo_status'] = 'Escalated to Engineer Manager';
                    break;

                case 'in_process':
                default:
                    $data['wo_status'] = 'In Process';
                    break;
            }

            $workorder->update($data);
        }

        return Action::message(__('Workorder resumed from Hold.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Heading::make(
                '<div style="padding:10px 14px;border-radius:8px;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.25);color:#fbbf24;font-size:13px;line-height:1.5;">'
                . '&#9888;&#65039; ' . __('This workorder is on Hold. Choose how to resume the workflow.')
                . '</div>'
            )->asHtml(),

            Select::make(__('Resume Action'), 'resume_action')
                ->options([
                    'resolved'   => __('Mark as Resolved (push back to Zone Engineer for closure)'),
                    'in_process' => __('Return to In Process'),
                    'escalated'  => __('Re-escalate to Engineer Manager'),
                ])
                ->default('resolved')
                ->rules('required')
                ->help(__('Where the workorder should land after the hold is released')),

            Textarea::make(__('Resume Note'), 'resume_note')
                ->rules('required', 'min:5')
                ->help(__('Reason for resuming, or summary of what changed (min 5 chars)'))
                ->rows(4),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('engineer_manager')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();

        $isEM = $user->hasRole('engineer_manager');
        // The admin runs the system: every step, on every work-order type.
        $isAdminOverride = $user->hasRole('admin') || $user->hasRole('superadmin');

        if (!$isEM && !$isAdminOverride) {
            return false;
        }

        if ($isEM && !$user->canViewWorkorderType($model->type)) {
            return false;
        }

        return $model->wo_status === 'Hold';
    }
}
