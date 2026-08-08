<?php

namespace App\Nova\Actions;

use App\Models\Equipment;
use App\Models\Site;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\MultiSelect;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * What one account may see and do — set by an admin, for ANY user.
 *
 * Three grants, all stored per user:
 *   · work-order TYPES  → view / approve, plus the Supply sub-types
 *   · ZONES             → which regions this person covers (user_zones)
 *   · SECTIONS          → which Central-Lab sections (user_lab_sections)
 *
 * Saving writes a row for EVERY work-order type, including the unticked ones.
 * That is what tells "configured, and denied" apart from "never configured" —
 * and User's readers treat the latter as unrestricted, so that distinction is
 * the difference between a locked-down account and an open one.
 *
 * Zones and sections are ADDITIVE on top of the account's own site and
 * specialty: leaving them empty changes nothing, and the person's own zone is
 * always included whatever is ticked here.
 */
class ManageUserAccess extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'إدارة الصلاحيات / Manage Access';

    public $confirmButtonText = 'حفظ / Save';

    public $cancelButtonText = 'إلغاء / Cancel';

    public function authorizedToRun(\Illuminate\Http\Request $request, $model): bool
    {
        return $request->user()
            && ($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $user) {
            DB::transaction(function () use ($fields, $user) {
                $this->saveWorkorderTypes($fields, $user);
                $this->saveZones($fields, $user);
                $this->saveLabSections($fields, $user);
            });

            $user->forgetAccessCache();
        }

        return Action::message(__('Access updated successfully!'));
    }

    private function saveWorkorderTypes(ActionFields $fields, User $user): void
    {
        DB::table('user_workorder_access')->where('user_id', $user->id)->delete();

        $subtypes = $this->pickedSupplySubtypes($fields, $user);
        $inkTypes = $this->pickedInkTypes($fields);

        foreach (User::WORKORDER_TYPES as $type) {
            $key = strtolower($type);

            // A row per type, ticked or not — an all-unticked save must mean
            // "denied", not "never configured".
            DB::table('user_workorder_access')->insert([
                'user_id'         => $user->id,
                'workorder_type'  => $type,
                'can_view'        => (bool) ($fields->{'view_' . $key} ?? false),
                'can_approve'     => (bool) ($fields->{'approve_' . $key} ?? false),
                'supply_subtypes' => $type === 'Supply' ? json_encode($subtypes) : null,
                'ink_types'       => $type === 'Supply' ? json_encode($inkTypes) : null,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }
    }

    /**
     * An empty tick-list means "everything this person's site offers" rather
     * than "nothing" — an admin who wants Supply denied unticks Supply itself.
     */
    private function pickedSupplySubtypes(ActionFields $fields, User $user): array
    {
        $picked = [];

        foreach (User::ALL_SUPPLY_TYPES as $subtype) {
            if ($fields->{'supply_sub_' . $subtype} ?? false) {
                $picked[] = $subtype;
            }
        }

        return $picked ?: $user->allowedSupplyTypes();
    }

    private function pickedInkTypes(ActionFields $fields): array
    {
        return match ($fields->ink_type_selection ?? 'all') {
            'device' => ['device'],
            'office' => ['office'],
            default  => User::ALL_INK_TYPES,
        };
    }

    private function saveZones(ActionFields $fields, User $user): void
    {
        DB::table('user_zones')->where('user_id', $user->id)->delete();

        $siteIds = array_filter(array_map('intval', (array) ($fields->zones ?? [])));

        foreach (array_unique($siteIds) as $siteId) {
            DB::table('user_zones')->insert([
                'user_id'    => $user->id,
                'site_id'    => $siteId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function saveLabSections(ActionFields $fields, User $user): void
    {
        DB::table('user_lab_sections')->where('user_id', $user->id)->delete();

        $sections = array_intersect(
            (array) ($fields->lab_sections ?? []),
            Equipment::labSectionKeys()
        );

        foreach (array_unique($sections) as $section) {
            DB::table('user_lab_sections')->insert([
                'user_id'     => $user->id,
                'lab_section' => $section,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }

    public function fields(NovaRequest $request)
    {
        $user = $this->targetUser($request);

        $access = $user
            ? DB::table('user_workorder_access')->where('user_id', $user->id)->get()->keyBy('workorder_type')
            : collect();

        // Never configured -> show everything ticked, which is what the system
        // actually does for such an account. Showing it all unticked would read
        // as "this person has no access", which is the opposite of the truth.
        $fresh = $access->isEmpty();

        $supplyRow = $access->get('Supply');
        $subtypes = $supplyRow && $supplyRow->supply_subtypes
            ? (json_decode($supplyRow->supply_subtypes, true) ?: [])
            : ($user ? $user->allowedSupplyTypes() : User::ALL_SUPPLY_TYPES);

        $inkTypes = $supplyRow && $supplyRow->ink_types
            ? (json_decode($supplyRow->ink_types, true) ?: [])
            : User::ALL_INK_TYPES;

        $zones = $user
            ? DB::table('user_zones')->where('user_id', $user->id)->pluck('site_id')->map(fn ($id) => (string) $id)->all()
            : [];

        $labSections = $user
            ? DB::table('user_lab_sections')->where('user_id', $user->id)->pluck('lab_section')->all()
            : [];

        return array_merge(
            [$this->header($user, $fresh)],
            $this->workorderTypeFields($access, $fresh),
            $this->supplySubtypeFields($subtypes, $inkTypes),
            $this->zoneFields($zones, $labSections, $user)
        );
    }

    /** The user this action was opened on — Nova hands the id over several ways. */
    private function targetUser(NovaRequest $request): ?User
    {
        $id = null;

        if ($request->resources) {
            $id = is_array($request->resources) ? $request->resources[0] : $request->resources;
        } elseif ($raw = $request->input('resources')) {
            $id = is_array($raw) ? $raw[0] : $raw;
        } elseif ($request->route('resourceId')) {
            $id = $request->route('resourceId');
        } elseif ($request->resourceId) {
            $id = $request->resourceId;
        }

        if (is_string($id) && str_contains($id, ',')) {
            $id = explode(',', $id)[0];
        }

        return $id ? User::find($id) : null;
    }

    private function workorderTypeFields($access, bool $fresh): array
    {
        $meta = [
            'Corrective' => ['🔧', 'تصحيحي', '#ef4444', 'rgba(239,68,68,0.08)'],
            'PPM'        => ['📋', 'صيانة وقائية', '#eab308', 'rgba(234,179,8,0.08)'],
            'Supply'     => ['📦', 'توريد مستهلكات', '#f97316', 'rgba(249,115,22,0.08)'],
            'Services'   => ['🛠️', 'انظمه ال IT', '#10b981', 'rgba(16,185,129,0.08)'],
        ];

        $fields = [];

        foreach (User::WORKORDER_TYPES as $type) {
            $row = $access->get($type);
            $canView = $fresh ? true : (bool) ($row->can_view ?? false);
            $canApprove = $fresh ? true : (bool) ($row->can_approve ?? false);
            $key = strtolower($type);

            [$icon, $labelAr, $color, $bg] = $meta[$type];

            $fields[] = Heading::make($this->typeCard($icon, __($type), $labelAr, $color, $bg))->asHtml();
            $fields[] = Boolean::make(__('View') . ' / عرض', 'view_' . $key)
                ->default($canView)->withMeta(['value' => $canView]);
            $fields[] = Boolean::make(__('Approve') . ' / اعتماد', 'approve_' . $key)
                ->default($canApprove)->withMeta(['value' => $canApprove]);
        }

        return $fields;
    }

    private function supplySubtypeFields(array $subtypes, array $inkTypes): array
    {
        $labels = [
            'gas'        => __('Gas') . ' / غازات',
            'ink'        => __('Ink') . ' / أحبار',
            'consumable' => __('Consumable') . ' / مستهلكات',
            'other'      => __('Other') . ' / أخرى',
        ];

        $fields = [
            Heading::make($this->subCard('📂', __('Supply Sub-Types') . ' / أنواع المستلزمات الفرعية', '#fb923c', 20))->asHtml(),
        ];

        // «أخرى» is Central-Lab only, and it used to be missing here entirely —
        // which meant narrowing someone's sub-types silently hid every «أخرى»
        // request from them with no way to grant it back.
        foreach ($labels as $subtype => $label) {
            $on = in_array($subtype, $subtypes);
            $fields[] = Boolean::make($label, 'supply_sub_' . $subtype)
                ->default($on)->withMeta(['value' => $on]);
        }

        $inkSelection = match (true) {
            $inkTypes === ['device'] => 'device',
            $inkTypes === ['office'] => 'office',
            default                  => 'all',
        };

        $fields[] = Heading::make($this->subCard('🖨️', __('Ink Type') . ' / نوع الأحبار', '#a855f7', 36))->asHtml();
        $fields[] = Select::make(__('Ink Type') . ' / نوع الأحبار', 'ink_type_selection')
            ->options([
                'all'    => __('All') . ' / الكل (أجهزة + مكتبية)',
                'device' => __('Device Only') . ' / أجهزة فقط',
                'office' => __('Office Only') . ' / مكتبية فقط',
            ])
            ->default($inkSelection)
            ->withMeta(['value' => $inkSelection]);

        return $fields;
    }

    private function zoneFields(array $zones, array $labSections, ?User $user): array
    {
        $siteOptions = Site::orderBy('name_en')->pluck('name_en', 'id')
            ->map(fn ($name) => (string) $name)->toArray();

        $sectionOptions = [];
        foreach (Equipment::LAB_SECTIONS as $key => $label) {
            $sectionOptions[$key] = $label . ' / ' . (Equipment::LAB_SECTION_LABELS_EN[$key] ?? $key);
        }

        $homeZone = $user?->site?->name_en ?? '—';
        $homeSection = $user && $user->specialty ? $user->specialty : '—';

        return [
            Heading::make($this->typeCard('🗺️', __('Zones'), 'المناطق', '#3b82f6', 'rgba(59,130,246,0.08)'))->asHtml(),

            MultiSelect::make(__('Zones') . ' / المناطق', 'zones')
                ->options($siteOptions)
                ->default($zones)
                ->withMeta(['value' => $zones])
                ->help(__('اتركها فارغة = المنطقة الأساسية فقط. منطقة المستخدم الأساسية') . " ({$homeZone}) " . __('مشمولة دائماً')),

            Heading::make($this->typeCard('🧪', __('Central-Lab Sections'), 'أقسام المختبر المركزي', '#8b5cf6', 'rgba(139,92,246,0.08)'))->asHtml(),

            MultiSelect::make(__('Sections') . ' / الأقسام', 'lab_sections')
                ->options($sectionOptions)
                ->default($labSections)
                ->withMeta(['value' => $labSections])
                ->help(__('اتركها فارغة = التخصص المسجل على الحساب فقط') . " ({$homeSection})"),
        ];
    }

    private function header(?User $user, bool $fresh): Heading
    {
        $who = $user ? e($user->name) : __('User');
        $note = $fresh
            ? __('هذا الحساب غير مقيّد حالياً — الحفظ سيثبّت الاختيارات أدناه كصلاحيات صريحة')
            : __('Configure what this account can see and approve');

        return Heading::make(
            '<div style="background:linear-gradient(135deg,#1e1b4b,#312e81);padding:16px 20px;border-radius:12px;border:1px solid rgba(129,140,248,0.2);margin-bottom:8px;">'
            . '<div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">'
            . '<span style="font-size:20px;">⚙️</span>'
            . '<span style="color:#a5b4fc;font-weight:800;font-size:16px;letter-spacing:-0.3px;">' . __('Access Permissions') . ' — ' . $who . '</span>'
            . '</div>'
            . '<div style="color:#818cf8;font-size:12px;padding-right:30px;">' . $note . '</div>'
            . '</div>'
        )->asHtml();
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

    private function subCard(string $icon, string $label, string $color, int $indent): string
    {
        return '<div style="margin:4px 0 2px ' . $indent . 'px;padding:8px 14px;border-radius:8px;background:rgba(0,0,0,0.04);border:1px dashed ' . $color . '55;">'
            . '<span style="color:' . $color . ';font-weight:700;font-size:12px;letter-spacing:0.5px;">' . $icon . ' ' . $label . '</span>'
            . '</div>';
    }
}
