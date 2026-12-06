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
 * Approve a work order (manager / admin / superadmin).
 * Reject is a separate action — RejectWorkorder.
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
        return __('Approve');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $notes = $fields->notes;

        foreach ($models as $workorder) {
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

                // Regions -> zone engineer. Central Lab -> كبير المهندسين.
                \App\Support\WorkorderRouting::assignAfterManagerApproval($workorder, $user);
            } elseif ($user->hasRole('engineer_manager')) {
                if (!$user->canApproveWorkorderType($workorder->type)) {
                    return Action::danger(__('You are not authorized to approve this workorder type.'));
                }
                if (!$workorder->approved_at_manager) {
                    return Action::danger(__('Manager must approve first before Engineer Manager can approve.'));
                }
                return Action::danger(__('This workorder type does not require Engineer Manager approval via this action.'));
            } elseif ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('admin_sector') || $user->hasRole('admin_site')) {
                $isAdminOverride = true; // the admin may stand in for the manager on every type

                if (!$isAdminOverride && !$workorder->approved_at_manager) {
                    return Action::danger(__('Manager must approve first.'));
                }

                // Admin override on non-Corrective: act as manager too if not yet approved.
                if (!$workorder->approved_at_manager) {
                    $workorder->approved_by_manager = $user->id;
                    $workorder->approved_at_manager = now();

                    \App\Support\WorkorderRouting::assignAfterManagerApproval($workorder, $user);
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
                        // The inventory module issues stock itself (reserved on approval,
                        // deducted on issue / close) — deducting here as well took it twice.
                        if (! \App\Support\Inventory::ready()) {
                            $supply->decrement('qty', $workorder->supply_qty);
                        }
                    }
                }
            }

            $workorder->save();
        }

        return Action::message(__('Work order(s) approved successfully.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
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

            Textarea::make(__('Notes'), 'notes')->nullable(),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('manager') || $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if ($request->user()->hasRole('engineer_manager')) {
            return false;
        }

        // Inside the Central Lab a manager approves for their own section(s)
        // only — the index query already hides the rest, this stops a
        // hand-crafted request from getting past it.
        // Department managers: their own department's requests, nobody else's.
        if (! $model->isInDepartmentOf($request->user())) {
            return false;
        }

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
