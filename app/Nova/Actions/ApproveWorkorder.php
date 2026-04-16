<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * V1-029 / V2-003/V2-009: Approve or reject a work order.
 * Enforced approval chain — nobody can work before the previous step completes.
 *
 * Flow (all types: Corrective, PPM, Services, Supply):
 * User → Manager → Zone Engineer → Engineer Manager (only after escalation)
 * → Admin (for external parts approval)
 */
class ApproveWorkorder extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Approve / Reject');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $decision = $fields->decision;
        $notes = $fields->notes;

        foreach ($models as $workorder) {
            if ($decision === 'approve') {
                // Require electronic signature for approval
                if (!$fields->electronic_signature) {
                    $msg = app()->getLocale() === 'ar'
                        ? 'يجب الموافقة على التوقيع الإلكتروني أولاً'
                        : 'Electronic signature is required to approve';
                    return Action::danger($msg);
                }
                if ($user->hasRole('manager')) {
                    if ($workorder->approval_status !== 'Pending') {
                        return Action::danger(__('This workorder has already been approved by a manager.'));
                    }
                    $workorder->approval_status = 'Manager Approved';
                    $workorder->approved_by_manager = $user->id;
                    $workorder->approved_at_manager = now();

                    if (!$workorder->engineer_id) {
                        if ($workorder->equipment_id) {
                            $workorder->engineer_id = $workorder->equipment->engineer_id ?? null;
                        }

                        if (!$workorder->engineer_id && $workorder->type === 'Supply') {
                            $creatorSiteId = $workorder->user?->site_id;
                            if ($creatorSiteId) {
                                $siteEngineer = \App\Models\Engineer::where('eng_status', true)
                                    ->whereHas('user', fn($q) => $q->where('site_id', $creatorSiteId))
                                    ->first();
                                $workorder->engineer_id = $siteEngineer?->id;
                            }
                        }

                        if ($workorder->engineer_id) {
                            $workorder->assigned_to_engineer_at = now();
                            $workorder->wo_status = 'Awaiting Confirmation';
                        }
                    }
                } elseif ($user->hasRole('engineer_manager')) {
                    if (!$user->canApproveWorkorderType($workorder->type)) {
                        return Action::danger(__('You are not authorized to approve this workorder type.'));
                    }
                    if (!$workorder->approved_at_manager) {
                        return Action::danger(__('Manager must approve first before Engineer Manager can approve.'));
                    }
                    return Action::danger(__('This workorder type does not require Engineer Manager approval via this action.'));
                } elseif ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('admin_sector') || $user->hasRole('admin_site')) {
                    if (!$workorder->approved_at_manager) {
                        return Action::danger(__('Manager must approve first.'));
                    }
                    $workorder->approval_status = 'Admin Approved';
                    $workorder->approved_by_admin = $user->id;
                    $workorder->approved_at_admin = now();

                    if ($workorder->type === 'Supply' && $workorder->supply_id && $workorder->supply_qty) {
                        $takeNo = 'TS-' . (\App\Models\Takesupply::count() + 1);
                        $takesupply = \App\Models\Takesupply::create([
                            'take_no' => $takeNo,
                            'take_date' => now(),
                            'workorder_id' => $workorder->id,
                            'created_by' => $user->id,
                        ]);

                        $supply = \App\Models\Supply::find($workorder->supply_id);
                        if ($supply) {
                            $takesupply->supplies()->attach($supply->id, [
                                'taken_qty' => $workorder->supply_qty,
                                'taken_price' => $supply->price ?? 0,
                                'workorder_id' => $workorder->id,
                                'equipment_id' => $workorder->equipment_id,
                            ]);
                            $supply->decrement('qty', $workorder->supply_qty);
                        }
                    }
                }
            } elseif ($decision === 'reject') {
                $workorder->approval_status = 'Rejected';
                $workorder->hold_reason = $notes;
                $workorder->wo_status = 'Closed';
                $workorder->closed_at = now();

                if ($user->hasRole('manager')) {
                    $workorder->approved_by_manager = $user->id;
                    $workorder->approved_at_manager = now();
                } elseif ($user->hasRole('engineer_manager')) {
                    $workorder->approved_by_engineer_manager = $user->id;
                    $workorder->approved_at_engineer_manager = now();
                } elseif ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('admin_sector') || $user->hasRole('admin_site')) {
                    $workorder->approved_by_admin = $user->id;
                    $workorder->approved_at_admin = now();
                }
            }

            $workorder->save();
        }

        $msg = ($decision === 'reject')
            ? __('Work order(s) rejected and closed.')
            : __('Work order(s) approved successfully.');

        return Action::message($msg);
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Decision'), 'decision')
                ->options([
                    'approve' => __('Approve'),
                    'reject' => __('Reject'),
                ])
                ->rules('required'),

            Heading::make(
                (function () {
                    $isAr = app()->getLocale() === 'ar';
                    $title = $isAr ? 'التوقيع الإلكتروني' : 'Electronic Signature';
                    $desc = $isAr
                        ? 'بالموافقة أدناه، أقر بأن هذا يعتبر توقيعاً إلكترونياً رسمياً مني'
                        : 'By approving below, I confirm this serves as my official electronic signature';
                    $dir = $isAr ? 'rtl' : 'ltr';
                    return '<div style="margin:4px 0;padding:12px 16px;border-radius:10px;border:1px solid rgba(16,185,129,0.25);background:rgba(16,185,129,0.06);display:flex;align-items:center;gap:12px;">'
                        . '<span style="font-size:20px;">&#9997;&#65039;</span>'
                        . '<div style="flex:1;" dir="' . $dir . '">'
                        . '<span style="color:#10b981;font-weight:700;font-size:13px;">' . $title . '</span><br>'
                        . '<span style="color:#a1a1aa;font-size:11px;line-height:1.6;">' . $desc . '</span>'
                        . '</div>'
                        . '</div>';
                })()
            )->asHtml(),

            Boolean::make(
                app()->getLocale() === 'ar' ? 'أوافق وأوقع إلكترونياً' : 'I Approve & Sign',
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

            Textarea::make(__('Reason / Notes'), 'notes')
                ->nullable()
                ->help(__('Required when rejecting — manager will see this reason')),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        // Only managers and admins can approve/reject
        return $user->hasRole('manager') || $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if ($request->user()->hasRole('engineer_manager')) {
            return false;
        }

        // Only show when WO is New and pending approval
        if ($model->wo_status !== 'New') {
            return false;
        }

        if ($model->approval_status !== 'Pending') {
            return false;
        }

        if ($model->approved_at_manager !== null) {
            return false;
        }

        return true;
    }
}
