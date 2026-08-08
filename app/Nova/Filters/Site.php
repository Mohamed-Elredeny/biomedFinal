<?php

namespace App\Nova\Filters;

use App\Models\Site as SiteModel;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Site filter for Workorder index pages.
 *
 * A workorder is matched to a site through:
 *   - its directly linked equipment (equipment.site_id), OR
 *   - the requester user's site (user.site_id) when the WO has no equipment
 *     (e.g., office-ink Supply WOs).
 */
class Site extends Filter
{
    public $name = 'Site';

    public $component = 'select-filter';

    public function apply(NovaRequest $request, $query, $value)
    {
        if (empty($value)) {
            return $query;
        }

        return $query->where(function ($q) use ($value) {
            $q->whereHas('equipment', fn($eq) => $eq->where('site_id', $value))
                ->orWhere(function ($sub) use ($value) {
                    $sub->whereDoesntHave('equipment')
                        ->whereHas('user', fn($u) => $u->where('site_id', $value));
                });
        });
    }

    public function options(NovaRequest $request)
    {
        $user = $request->user();
        if (!$user) {
            return [];
        }

        $isAr = str_starts_with(strtolower(app()->getLocale()), 'ar');
        $label = fn($s) => $isAr
            ? ($s->name_ar ?: $s->name_en ?: '—')
            : ($s->name_en ?: $s->name_ar ?: '—');

        $query = SiteModel::query();

        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            // see all sites
        } elseif ($user->hasRole('admin_sector') && $user->sector_id) {
            $query->where('sector_id', $user->sector_id);
        } elseif ($user->site_id) {
            $query->where('id', $user->site_id);
        } else {
            return [];
        }

        return $query
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar'])
            ->mapWithKeys(fn($s) => [$label($s) => $s->id])
            ->toArray();
    }
}
