<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * V1-005: Manage which workorder types an Engineer Manager can view/approve.
 */
class ManageWorkorderTypes extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'إدارة أنواع أوامر العمل / Manage WO Types';

    public $confirmButtonText = 'حفظ / Save';
    public $cancelButtonText = 'إلغاء / Cancel';

    public function authorizedToRun(\Illuminate\Http\Request $request, $model): bool
    {
        return $request->user() &&
            ($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $user) {
            if (!$user->hasRole('engineer_manager')) {
                return Action::danger(__('This action is only for Engineer Manager users.'));
            }

            DB::table('eng_mngr_wo_types')->where('engineer_manager_id', $user->id)->delete();

            $types = ['Corrective', 'PPM', 'Supply', 'Services'];

            foreach ($types as $type) {
                $viewField = 'view_' . strtolower($type);
                $approveField = 'approve_' . strtolower($type);

                $canView = $fields->$viewField ?? false;
                $canApprove = $fields->$approveField ?? false;

                if ($canView || $canApprove) {
                    $data = [
                        'engineer_manager_id' => $user->id,
                        'workorder_type' => $type,
                        'can_view' => $canView,
                        'can_approve' => $canApprove,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // For Supply, save sub-type selections + ink types
                    if ($type === 'Supply' && $canView) {
                        $subtypes = [];
                        if ($fields->supply_sub_gas ?? false) $subtypes[] = 'gas';
                        if ($fields->supply_sub_ink ?? false) $subtypes[] = 'ink';
                        if ($fields->supply_sub_consumable ?? false) $subtypes[] = 'consumable';

                        if (empty($subtypes)) {
                            $subtypes = ['gas', 'ink', 'consumable'];
                        }
                        $data['supply_subtypes'] = json_encode($subtypes);

                        // Save ink types if ink is selected
                        if (in_array('ink', $subtypes)) {
                            $inkType = $fields->ink_type_selection ?? 'all';
                            $inkTypes = [];
                            if ($inkType === 'all') {
                                $inkTypes = ['device', 'office'];
                            } elseif ($inkType === 'device') {
                                $inkTypes = ['device'];
                            } elseif ($inkType === 'office') {
                                $inkTypes = ['office'];
                            }
                            $data['ink_types'] = json_encode($inkTypes);
                        }
                    }

                    DB::table('eng_mngr_wo_types')->insert($data);
                }
            }

            return Action::message(__('Workorder type permissions updated successfully!'));
        }
    }

    public function fields(NovaRequest $request)
    {
        $userId = null;
        $existing = [];
        $supplySubtypes = [];
        $inkTypes = [];

        // Try multiple ways to get the resource ID
        if ($request->resources) {
            $userId = is_array($request->resources) ? $request->resources[0] : $request->resources;
        } elseif ($request->input('resources')) {
            $r = $request->input('resources');
            $userId = is_array($r) ? $r[0] : $r;
        } elseif ($request->route('resourceId')) {
            $userId = $request->route('resourceId');
        } elseif ($request->resourceId) {
            $userId = $request->resourceId;
        }

        if (is_string($userId) && str_contains($userId, ',')) {
            $userId = explode(',', $userId)[0];
        }

        if ($userId) {
            $rows = DB::table('eng_mngr_wo_types')
                ->where('engineer_manager_id', $userId)
                ->get();

            foreach ($rows as $row) {
                $key = strtolower($row->workorder_type);
                $existing['view_' . $key] = (bool) $row->can_view;
                $existing['approve_' . $key] = (bool) $row->can_approve;

                if ($row->workorder_type === 'Supply') {
                    if (!empty($row->supply_subtypes)) {
                        $supplySubtypes = json_decode($row->supply_subtypes, true) ?? [];
                    }
                    if (!empty($row->ink_types)) {
                        $inkTypes = json_decode($row->ink_types, true) ?? [];
                    }
                }
            }
        }

        // Defaults
        $hasSupplyView = $existing['view_supply'] ?? false;
        if ($hasSupplyView && empty($supplySubtypes)) {
            $supplySubtypes = ['gas', 'ink', 'consumable'];
        }
        if (in_array('ink', $supplySubtypes) && empty($inkTypes)) {
            $inkTypes = ['device', 'office'];
        }

        // Determine ink type selection value
        $inkTypeSelection = 'all';
        if (count($inkTypes) === 1 && in_array('device', $inkTypes)) {
            $inkTypeSelection = 'device';
        } elseif (count($inkTypes) === 1 && in_array('office', $inkTypes)) {
            $inkTypeSelection = 'office';
        }

        $vc = $existing['view_corrective'] ?? false;
        $ac = $existing['approve_corrective'] ?? false;
        $vp = $existing['view_ppm'] ?? false;
        $ap = $existing['approve_ppm'] ?? false;
        $vs = $existing['view_supply'] ?? false;
        $as = $existing['approve_supply'] ?? false;
        $vv = $existing['view_services'] ?? false;
        $av = $existing['approve_services'] ?? false;

        return [
            // ── Header ──
            Heading::make(
                '<div style="background:linear-gradient(135deg,#1e1b4b,#312e81);padding:16px 20px;border-radius:12px;border:1px solid rgba(129,140,248,0.2);margin-bottom:8px;">'
                . '<div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">'
                . '<span style="font-size:20px;">⚙️</span>'
                . '<span style="color:#a5b4fc;font-weight:800;font-size:16px;letter-spacing:-0.3px;">' . __('Workorder Type Permissions') . '</span>'
                . '</div>'
                . '<div style="color:#818cf8;font-size:12px;padding-right:30px;">' . __('Configure which workorder types this Engineer Manager can view and approve') . '</div>'
                . '</div>'
            )->asHtml(),

            // ── Corrective ──
            Heading::make($this->typeCard('🔧', __('Corrective'), 'تصحيحي', '#ef4444', 'rgba(239,68,68,0.08)'))->asHtml(),
            Boolean::make(__('View') . ' / عرض', 'view_corrective')
                ->default($vc)->withMeta(['value' => $vc]),
            Boolean::make(__('Approve') . ' / اعتماد', 'approve_corrective')
                ->default($ac)->withMeta(['value' => $ac]),

            // ── PPM ──
            Heading::make($this->typeCard('📋', __('PPM'), 'صيانة وقائية', '#eab308', 'rgba(234,179,8,0.08)'))->asHtml(),
            Boolean::make(__('View') . ' / عرض', 'view_ppm')
                ->default($vp)->withMeta(['value' => $vp]),
            Boolean::make(__('Approve') . ' / اعتماد', 'approve_ppm')
                ->default($ap)->withMeta(['value' => $ap]),

            // ── Supply ──
            Heading::make($this->typeCard('📦', __('Supply'), 'توريد مستهلكات', '#f97316', 'rgba(249,115,22,0.08)'))->asHtml(),
            Boolean::make(__('View') . ' / عرض', 'view_supply')
                ->default($vs)->withMeta(['value' => $vs]),
            Boolean::make(__('Approve') . ' / اعتماد', 'approve_supply')
                ->default($as)->withMeta(['value' => $as]),

            // Supply sub-types
            Heading::make(
                '<div style="margin:4px 0 2px 20px;padding:8px 14px;border-radius:8px;background:rgba(249,115,22,0.05);border:1px dashed rgba(249,115,22,0.3);">'
                . '<span style="color:#fb923c;font-weight:700;font-size:12px;letter-spacing:0.5px;">📂 ' . __('Supply Sub-Types') . ' / أنواع المستلزمات الفرعية</span>'
                . '</div>'
            )->asHtml(),
            Boolean::make(__('Gas') . ' / غازات', 'supply_sub_gas')
                ->default(in_array('gas', $supplySubtypes))
                ->withMeta(['value' => in_array('gas', $supplySubtypes)]),
            Boolean::make(__('Ink') . ' / أحبار', 'supply_sub_ink')
                ->default(in_array('ink', $supplySubtypes))
                ->withMeta(['value' => in_array('ink', $supplySubtypes)]),
            Boolean::make(__('Consumable') . ' / مستهلكات', 'supply_sub_consumable')
                ->default(in_array('consumable', $supplySubtypes))
                ->withMeta(['value' => in_array('consumable', $supplySubtypes)]),

            // Ink type selection (office / device)
            Heading::make(
                '<div style="margin:4px 0 2px 36px;padding:6px 12px;border-radius:6px;background:rgba(168,85,247,0.05);border:1px dashed rgba(168,85,247,0.3);">'
                . '<span style="color:#a855f7;font-weight:700;font-size:11px;letter-spacing:0.5px;">�️ ' . __('Ink Type') . ' / نوع الأحبار (اختر نوع الأحبار المسموح بها)</span>'
                . '</div>'
            )->asHtml(),
            Select::make(__('Ink Type') . ' / نوع الأحبار', 'ink_type_selection')
                ->options([
                    'all'    => __('All') . ' / الكل (أجهزة + مكتبية)',
                    'device' => __('Device Only') . ' / أجهزة فقط',
                    'office' => __('Office Only') . ' / مكتبية فقط',
                ])
                ->default($inkTypeSelection)
                ->withMeta(['value' => $inkTypeSelection])
                ->help(__('Select which ink types this manager can see: device printers, office printers, or both')),

            // ── Services ──
            Heading::make($this->typeCard('🛠️', __('Services'), 'انظمه ال IT', '#10b981', 'rgba(16,185,129,0.08)'))->asHtml(),
            Boolean::make(__('View') . ' / عرض', 'view_services')
                ->default($vv)->withMeta(['value' => $vv]),
            Boolean::make(__('Approve') . ' / اعتماد', 'approve_services')
                ->default($av)->withMeta(['value' => $av]),
        ];
    }

    private function typeCard(string $icon, string $labelEn, string $labelAr, string $color, string $bg): string
    {
        return '<div style="display:flex;align-items:center;gap:10px;padding:12px 16px;border-radius:10px;border-right:4px solid ' . $color . ';background:' . $bg . ';margin-top:12px;">'
            . '<span style="font-size:22px;line-height:1;">' . $icon . '</span>'
            . '<div>'
            . '<span style="color:' . $color . ';font-weight:800;font-size:14px;">' . e($labelEn) . '</span>'
            . '<span style="color:' . $color . ';font-weight:600;font-size:12px;opacity:0.7;margin-right:8px;"> / ' . $labelAr . '</span>'
            . '</div>'
            . '</div>';
    }
}
