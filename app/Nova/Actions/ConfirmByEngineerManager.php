<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Engineer Manager confirms an escalated workorder before doing anything else.
 * Counterpart to RejectByEngineerManager. Until confirmation is set, no other
 * engineer_manager actions (resolve, request external parts, quote, etc.) are
 * available on the workorder.
 */
class ConfirmByEngineerManager extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Confirm Workorder');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();

        if (!$fields->electronic_signature) {
            $msg = app()->getLocale() === 'ar'
                ? 'يجب الموافقة على التوقيع الإلكتروني أولاً'
                : 'Electronic signature is required to confirm';
            return Action::danger($msg);
        }

        foreach ($models as $workorder) {
            if (!$user->canViewWorkorderType($workorder->type)) {
                return Action::danger(__('You are not authorized to confirm this workorder type.'));
            }

            if ($workorder->confirmed_by_engineer_manager_at) {
                return Action::danger(__('This workorder has already been confirmed.'));
            }

            $workorder->update([
                'confirmed_by_engineer_manager_id' => $user->id,
                'confirmed_by_engineer_manager_at' => now(),
                'engineer_manager_id' => $workorder->engineer_manager_id ?: $user->id,
            ]);
        }

        return Action::message(__('Workorder confirmed by Engineer Manager.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Heading::make(
                (function () {
                    $isAr = app()->getLocale() === 'ar';
                    $title = $isAr ? 'التوقيع الإلكتروني' : 'Electronic Signature';
                    $desc = $isAr
                        ? 'بالتأكيد أدناه، أقر بأنني تسلمت هذا الـ workorder وسأتولى المتابعة'
                        : 'By confirming below, I acknowledge taking ownership of this workorder';
                    $dir = $isAr ? 'rtl' : 'ltr';
                    return '<div style="margin:4px 0;padding:12px 16px;border-radius:10px;border:1px solid rgba(16,185,129,0.25);background:rgba(16,185,129,0.06);display:flex;align-items:center;gap:12px;">'
                        . '<span style="font-size:20px;">&#9989;</span>'
                        . '<div style="flex:1;" dir="' . $dir . '">'
                        . '<span style="color:#10b981;font-weight:700;font-size:13px;">' . $title . '</span><br>'
                        . '<span style="color:#a1a1aa;font-size:11px;line-height:1.6;">' . $desc . '</span>'
                        . '</div>'
                        . '</div>';
                })()
            )->asHtml(),

            Boolean::make(
                app()->getLocale() === 'ar' ? 'أؤكد استلام أمر العمل' : 'I Confirm & Sign',
                'electronic_signature'
            )
                ->rules('required', function ($attribute, $value, $fail) {
                    if (!$value) {
                        $fail(app()->getLocale() === 'ar'
                            ? 'يجب الموافقة على التوقيع الإلكتروني'
                            : 'Electronic signature is required');
                    }
                })
                ->withMeta(['value' => false]),

            Textarea::make(__('Notes'), 'notes')->nullable(),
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
        // Admin override on all non-Corrective types so the request never gets stuck.
        // The admin runs the system: every step, on every work-order type.
        $isAdminOverride = $user->hasRole('admin') || $user->hasRole('superadmin');

        if (!$isEM && !$isAdminOverride) {
            return false;
        }

        if ($isEM && !$user->canViewWorkorderType($model->type)) {
            return false;
        }

        if ($model->wo_status !== 'Escalated to Engineer Manager') {
            return false;
        }

        if ($model->confirmed_by_engineer_manager_at !== null) {
            return false;
        }

        return true;
    }
}
