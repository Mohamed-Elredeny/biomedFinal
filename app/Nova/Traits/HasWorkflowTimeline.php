<?php

namespace App\Nova\Traits;

trait HasWorkflowTimeline
{
    protected function makeStage(string $name, bool $completed, string $action, string $by, $date, ?string $type = null): array
    {
        return compact('name', 'completed', 'action', 'by', 'date', 'type');
    }

    /**
     * Shared JS that forces .wo-summary and .wo-timeline to span the full panel width,
     * overriding Nova's label+value flex layout.
     */
    protected static function fullWidthScript(): string
    {
        // Walk up from .wo-summary / .wo-timeline to find the Nova flex-row
        // (identified by dusk="ComputedField" or class containing md:flex-row),
        // then hide the label column (md:w-1/4) and expand value column to 100%.
        return '<img src="x" onerror="setTimeout(function(){
var sels=[\'.wo-summary\',\'.wo-timeline\',\'.wos\'];
sels.forEach(function(s){
  document.querySelectorAll(s).forEach(function(el){
    var node=el,flexRow=null;
    while(node&&node.parentElement){
      node=node.parentElement;
      var dk=node.getAttribute?node.getAttribute(\'dusk\'):\'\';
      var cn=typeof node.className===\'string\'?node.className:\'\';
      if(dk===\'ComputedField\'||cn.indexOf(\'md:flex-row\')!==-1){flexRow=node;break;}
    }
    if(!flexRow)return;
    flexRow.style.cssText=\'display:block!important;padding:0!important;margin:0!important\';
    for(var i=0;i<flexRow.children.length;i++){
      var ch=flexRow.children[i];
      if(ch.querySelector&&ch.querySelector(s)){
        ch.style.cssText=\'width:100%!important;max-width:100%!important;padding:0!important\';
      }else{
        ch.style.display=\'none\';
      }
    }
    var panel=flexRow.parentElement;
    if(panel){panel.style.cssText+=\';padding:0!important;margin:0!important\';}
  });
});
},100)" style="display:none">';
    }

    protected function renderDetailSummary(array $info): string
    {
        $statusMap = [
            'New' => ['#f59e0b', '#451a03'],
            'In Process' => ['#f59e0b', '#451a03'],
            'Hold' => ['#f59e0b', '#78350f'],
            'Need Parts' => ['#f59e0b', '#78350f'],
            'Waiting Parts' => ['#f59e0b', '#78350f'],
            'Escalated to Engineer Manager' => ['#f59e0b', '#78350f'],
            'External Parts Requested' => ['#f59e0b', '#78350f'],
            'Parts Under Review' => ['#f59e0b', '#78350f'],
            'Parts Approved' => ['#10b981', '#064e3b'],
            'Parts Installed' => ['#10b981', '#064e3b'],
            'Complete' => ['#10b981', '#064e3b'],
            'Closed' => ['#10b981', '#064e3b'],
        ];
        $priorityMap = [
            'Normal' => ['#10b981', '#064e3b'],
            'Urgent' => ['#ef4444', '#7f1d1d'],
        ];

        $woNo = $info['wo_no'] ?? '-';
        $status = $info['status'] ?? 'New';
        $priority = $info['priority'] ?? 'Normal';
        $sColor = $statusMap[$status] ?? ['#71717a', '#27272a'];
        $pColor = $priorityMap[$priority] ?? ['#71717a', '#27272a'];

        $eqCode = $info['eq_code'] ?? '-';
        $eqName = $info['eq_name'] ?? '-';
        $eqSite = $info['eq_site'] ?? '-';
        $eqDept = $info['eq_dept'] ?? '-';
        $engineer = $info['engineer'] ?? '-';
        $user = $info['user'] ?? '-';
        $date = $info['date'] ?? '-';
        $duration = $info['duration'] ?? '-';
        $approval = $info['approval'] ?? '-';

        $approvalColors = [
            'Pending' => ['#f59e0b', '#78350f'],
            'Manager Approved' => ['#f59e0b', '#451a03'],
            'Admin Approved' => ['#10b981', '#064e3b'],
            'Rejected' => ['#ef4444', '#7f1d1d'],
        ];
        $aColor = $approvalColors[$approval] ?? ['#71717a', '#27272a'];

        $css = <<<'CSS'
<style>
.wo-summary{background:#111113;border-radius:10px;border:1px solid #27272a;overflow:hidden;margin:0;width:100%}
.wo-summary-header{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:16px 20px;background:#111113;border-bottom:1px solid #27272a}
.wo-summary-header .wo-num{font-size:20px;font-weight:700;color:#e4e4e7;letter-spacing:.5px}
.wo-summary-badge{display:inline-block;padding:4px 14px;border-radius:20px;font-size:12px;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
.wo-summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0;border-bottom:1px solid #27272a}
.wo-summary-cell{padding:14px 20px;border-left:1px solid #27272a}
.wo-summary-cell:first-child{border-left:none}
.wo-summary-label{font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px;font-weight:600}
.wo-summary-value{font-size:14px;color:#e4e4e7;font-weight:500}
@media(max-width:768px){.wo-summary-grid{grid-template-columns:1fr 1fr}.wo-summary-cell{border-left:none;border-bottom:1px solid #27272a}}
</style>
CSS;

        $html = $css . '<div class="wo-summary">';

        $html .= '<div class="wo-summary-header">';
        $html .= '<span class="wo-num">' . e($woNo) . '</span>';
        $html .= '<span class="wo-summary-badge" style="background:' . $sColor[1] . ';color:' . $sColor[0] . '">' . __($status) . '</span>';
        $html .= '<span class="wo-summary-badge" style="background:' . $pColor[1] . ';color:' . $pColor[0] . '">' . __($priority) . '</span>';
        $html .= '<span class="wo-summary-badge" style="background:' . $aColor[1] . ';color:' . $aColor[0] . '">' . __($approval) . '</span>';
        $html .= '</div>';

        $serviceItem = $info['service_item'] ?? '-';
        if ($serviceItem !== '-') {
            $html .= '<div class="wo-summary-grid">';
            $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Service Item') . '</div><div class="wo-summary-value">' . e($serviceItem) . '</div></div>';
            $html .= '</div>';
        } elseif ($eqCode !== '-' || $eqName !== '-') {
            $html .= '<div class="wo-summary-grid">';
            $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Equipment Code') . '</div><div class="wo-summary-value">' . e($eqCode) . '</div></div>';
            $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Equipment Name') . '</div><div class="wo-summary-value">' . e($eqName) . '</div></div>';
            $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Site') . '</div><div class="wo-summary-value">' . e($eqSite) . '</div></div>';
            $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Department') . '</div><div class="wo-summary-value">' . e($eqDept) . '</div></div>';
            $html .= '</div>';
        }

        $html .= '<div class="wo-summary-grid">';
        $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Submitted By') . '</div><div class="wo-summary-value">' . e($user) . '</div></div>';
        $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Work Date') . '</div><div class="wo-summary-value">' . e($date) . '</div></div>';
        $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Engineer') . '</div><div class="wo-summary-value">' . e($engineer) . '</div></div>';
        $html .= '<div class="wo-summary-cell"><div class="wo-summary-label">' . __('Duration') . '</div><div class="wo-summary-value">' . $duration . '</div></div>';
        $html .= '</div>';

        $html .= '</div>';

        return $html;
    }

    protected function renderTimelineTable(array $stages): string
    {
        // Normalize: if a later stage is completed, all earlier stages must be too
        $lastCompletedIdx = -1;
        foreach ($stages as $i => $s) {
            if ($s['completed'] || ($s['type'] ?? null) === 'rejected') {
                $lastCompletedIdx = $i;
            }
        }
        for ($i = 0; $i < $lastCompletedIdx; $i++) {
            if (!$stages[$i]['completed'] && ($stages[$i]['type'] ?? null) !== 'rejected') {
                $stages[$i]['completed'] = true;
                if ($stages[$i]['action'] === '-') {
                    $stages[$i]['action'] = __('Done');
                }
            }
        }

        $currentIdx = null;
        foreach ($stages as $i => $s) {
            if (!$s['completed'] && ($s['type'] ?? null) !== 'rejected') {
                $currentIdx = $i;
                break;
            }
        }

        $currentLabel = __('Current Stage');

        $css = <<<'CSS'
<style>
@keyframes wo-pulse{0%,100%{opacity:1}50%{opacity:.6}}
.wo-timeline{overflow-x:auto;margin:0;border-radius:10px;border:1px solid #27272a;width:100%}
.wo-timeline table{width:100%;border-collapse:collapse;font-size:13px}
.wo-timeline th{padding:12px 14px;font-weight:600;background:#111113;color:#a1a1aa;border-bottom:2px solid #27272a;white-space:nowrap}
.wo-timeline td{padding:10px 14px;border-bottom:1px solid #27272a}
.wo-timeline .badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600;white-space:nowrap}
.wo-timeline .badge-done{background:#059669;color:#fff}
.wo-timeline .badge-current{background:#d97706;color:#fff;animation:wo-pulse 2s infinite}
.wo-timeline .badge-pending{background:#27272a;color:#a1a1aa}
.wo-timeline .badge-rejected{background:#dc2626;color:#fff}
.wo-timeline .row-done{background:#18181b;color:#e4e4e7}
.wo-timeline .row-current{background:linear-gradient(135deg,#064e3b,#065f46);color:#a7f3d0}
.wo-timeline .row-pending{background:#111113;color:#71717a}
.wo-timeline .row-rejected{background:#450a0a;color:#fca5a5}
.wo-timeline .mono{font-family:ui-monospace,monospace;font-size:12px}
.wo-timeline .icon{font-size:16px;text-align:center}
</style>
CSS;

        $html = $css . '<div class="wo-timeline">';
        $html .= '<table>';
        $html .= '<thead><tr>';
        $html .= '<th style="width:30px;text-align:center">#</th>';
        $html .= '<th>' . __('Stage') . '</th>';
        $html .= '<th style="text-align:center">' . __('Status') . '</th>';
        $html .= '<th>' . __('Action') . '</th>';
        $html .= '<th>' . __('By') . '</th>';
        $html .= '<th>' . __('Date & Time') . '</th>';
        $html .= '<th>' . __('Duration') . '</th>';
        $html .= '</tr></thead><tbody>';

        $prevDate = null;
        foreach ($stages as $i => $stage) {
            $isCurrent = ($i === $currentIdx);
            $isCompleted = $stage['completed'];
            $isRejected = ($stage['type'] ?? null) === 'rejected';

            if (!$isCompleted && !$isCurrent && !$isRejected) {
                continue;
            }

            if ($isRejected) {
                $rowClass = 'row-rejected';
                $icon = '<span style="color:#ef4444">✕</span>';
                $badge = '<span class="badge badge-rejected">' . __('Rejected') . '</span>';
            } elseif ($isCompleted) {
                $rowClass = 'row-done';
                $icon = '<span style="color:#10b981">✓</span>';
                $badge = '<span class="badge badge-done">' . __('Completed') . '</span>';
            } else {
                $rowClass = 'row-current';
                $icon = '<span style="color:#fbbf24">●</span>';
                $badge = '<span class="badge badge-current">' . $currentLabel . '</span>';
            }

            $dateObj = $stage['date'];
            $dateStr = '-';
            if ($dateObj && !is_string($dateObj)) {
                $dateStr = $dateObj->format('Y-m-d H:i');
            } elseif (is_string($dateObj) && $dateObj !== '-') {
                $dateStr = $dateObj;
            }

            $duration = '-';
            if ($dateObj && !is_string($dateObj) && $prevDate) {
                $diffSec = abs($prevDate->diffInSeconds($dateObj));
                $diffMin = (int) floor($diffSec / 60);
                if ($diffMin < 60) {
                    $duration = $diffMin . ' ' . __('min');
                } elseif ($diffMin < 1440) {
                    $h = (int) floor($diffMin / 60);
                    $m = $diffMin % 60;
                    $duration = $h . ' ' . __('hrs') . ' ' . $m . ' ' . __('min');
                } else {
                    $d = (int) floor($diffMin / 1440);
                    $h = (int) floor(($diffMin % 1440) / 60);
                    $duration = $d . ' ' . __('days') . ' ' . $h . ' ' . __('hrs');
                }
            }

            if ($dateObj && !is_string($dateObj)) {
                $prevDate = $dateObj;
            }

            $html .= '<tr class="' . $rowClass . '">';
            $html .= '<td class="icon">' . $icon . '</td>';
            $html .= '<td style="font-weight:600;white-space:nowrap">' . $stage['name'] . '</td>';
            $html .= '<td style="text-align:center">' . $badge . '</td>';
            $html .= '<td>' . $stage['action'] . '</td>';
            $html .= '<td style="white-space:nowrap">' . $stage['by'] . '</td>';
            $html .= '<td class="mono" style="white-space:nowrap">' . $dateStr . '</td>';
            $html .= '<td style="white-space:nowrap">' . $duration . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        
        // Add action buttons section
        $html .= $this->renderActionButtons();
        
        $html .= '</div>';

        return $html;
    }

    protected function renderActionButtons(): string
    {
        $wo = $this->resource;
        $woId = $wo ? $wo->id : 0;

        if (!$wo || !$woId) {
            return '';
        }

        $user = auth()->user();
        if (!$user) {
            return '';
        }

        $buttons = $this->getActionButtonsForWorkorder($wo, $user);

        if (empty($buttons)) {
            return '';
        }

        $resourceUri = $this->getResourceUri();
        
        $html = '<style>.wo-ab{display:inline-flex;align-items:center;gap:6px;padding:8px 18px;border-radius:8px;border:1px solid #27272a;font-size:13px;font-weight:600;background:#18181b;color:#e4e4e7;cursor:pointer;transition:all .15s;text-decoration:none;white-space:nowrap;font-family:inherit}.wo-ab:hover{background:#27272a;border-color:rgba(245,158,11,.25);color:#f59e0b}</style>';

        // JS loaded via Nova::script('wo-actions') in NovaServiceProvider
        // window._woTrigger(uriKey) is available globally

        $html .= '<div id="wo-action-bar" style="padding:14px 20px;border-top:1px solid #27272a;display:flex;flex-wrap:wrap;gap:8px;justify-content:center;align-items:center;">';

        foreach ($buttons as $btn) {
            $uk = $btn['uriKey'];
            $label = htmlspecialchars($btn['label'], ENT_QUOTES, 'UTF-8');
            $html .= '<button type="button" onclick="if(window._woTrigger)window._woTrigger(\'' . $uk . '\')" class="wo-ab">' . $label . '</button>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Get available action buttons - uses the SAME action list as the resource's actions() method.
     * Override getWorkorderActions() in child resource if needed.
     */
    protected function getActionButtonsForWorkorder($wo, $user): array
    {
        $buttons = [];
        $request = request();

        // Use the resource's own registered actions (same as the dropdown)
        $actions = $this->getWorkorderActions();

        foreach ($actions as $action) {
            try {
                if ($action->authorizedToSee($request) && $action->authorizedToRun($request, $wo)) {
                    $buttons[] = [
                        'label' => $action->name(),
                        'uriKey' => $action->uriKey(),
                    ];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $buttons;
    }

    /**
     * Return the raw action instances for this resource.
     * Override in child classes if they have different action lists.
     */
    protected function getWorkorderActions(): array
    {
        return [];
    }

    protected function getResourceUri(): string
    {
        return 'corrective-workorders'; // Override in child classes
    }

    protected function canShowApprove($wo, $user): bool
    {
        if ($wo->wo_status === 'Closed') return false;
        return $user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('manager')
            || $user->hasRole('admin_sector') || $user->hasRole('admin_site');
    }

    protected function canShowConfirm($wo, $user): bool
    {
        if (!$user->hasRole('engineer')) return false;
        return $wo->wo_status === 'Awaiting Confirmation' && empty($wo->confirmed_by_engineer_at);
    }

    protected function canShowZoneResolve($wo, $user): bool
    {
        if (!$user->hasRole('engineer')) return false;
        return !empty($wo->confirmed_by_engineer_at);
    }

    protected function canShowEscalate($wo, $user): bool
    {
        if (!$user->hasRole('engineer')) return false;
        if (empty($wo->confirmed_by_engineer_at)) return false;
        $hours = $wo->confirmed_by_engineer_at->diffInHours(now());
        return $hours >= 1;
    }

    protected function canShowRequestExternalParts($wo, $user): bool
    {
        if ($wo->type !== 'Corrective') return false;
        if (!$user->hasRole('engineer')) return false;
        return !empty($wo->confirmed_by_engineer_at) && in_array($wo->wo_status, ['In Process', 'Need Parts']);
    }

    protected function canShowEngManagerResolve($wo, $user): bool
    {
        if (!$user->hasRole('engineer_manager')) return false;
        return $wo->wo_status === 'Escalated to Engineer Manager';
    }

    protected function canShowPartsQuotation($wo, $user): bool
    {
        if ($wo->type !== 'Corrective') return false;
        if (!$user->hasRole('engineer_manager')) return false;
        return in_array($wo->wo_status, ['Need Parts', 'External Parts Requested', 'Parts Under Review']);
    }

    protected function canShowApproveExternalParts($wo, $user): bool
    {
        if ($wo->type !== 'Corrective') return false;
        if (!($user->hasRole('admin') || $user->hasRole('superadmin'))) return false;
        return $wo->wo_status === 'Parts Under Review';
    }

    protected function canShowApprovePartsQuotation($wo, $user): bool
    {
        if ($wo->type !== 'Corrective') return false;
        if (!($user->hasRole('admin') || $user->hasRole('superadmin'))) return false;
        return in_array($wo->wo_status, ['Parts Under Review', 'Parts Approved']);
    }

    protected function canShowChangeEngineer($wo, $user): bool
    {
        if ($wo->wo_status === 'Closed') return false;
        return $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    protected function canShowChangeStatus($wo, $user): bool
    {
        if (!($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager'))) return false;
        return !in_array($wo->wo_status, ['Closed']);
    }

    protected function getCurrentStageLabel(): string
    {
        $wo = $this->resource;

        if ($wo->closed_at || $wo->wo_status === 'Closed')
            return __('Closed');
        if ($wo->wo_status === 'Complete')
            return __('Complete');
        if ($wo->wo_status === 'Hold')
            return __('Hold');

        if ($wo->wo_status === 'Parts Installed')
            return __('Awaiting Closure');
        if ($wo->wo_status === 'Parts Approved')
            return __('Parts Installation');
        if ($wo->wo_status === 'Parts Under Review')
            return __('Admin Approval');
        if ($wo->wo_status === 'External Parts Requested')
            return __('Engineer Manager');

        if ($wo->wo_status === 'Escalated to Engineer Manager')
            return __('Engineer Manager');
        if ($wo->wo_status === 'Engineer Manager Resolved')
            return __('Engineer Manager');

        if ($wo->wo_status === 'Need Parts' || $wo->wo_status === 'Waiting Parts')
            return __('Waiting Parts');

        if ($wo->type === 'Corrective') {
            if ($wo->zone_engineer_resolved_at)
                return __('Closure');
            if ($wo->engineer_id)
                return __('Zone Engineer');
            if ($wo->approved_at_manager)
                return __('Engineer Assignment');
            if ($wo->approval_status === 'Rejected')
                return __('Rejected');
            return __('Manager Approval');
        }

        if ($wo->type === 'PPM') {
            if ($wo->wo_start)
                return __('Engineer Work');
            if ($wo->engineer_id)
                return __('Engineer Work');
            return __('Engineer Assignment');
        }

        if ($wo->type === 'Services') {
            if ($wo->zone_engineer_resolved_at)
                return __('Closure');
            if ($wo->engineer_id)
                return __('Zone Engineer');
            if ($wo->approved_at_manager)
                return __('Engineer Assignment');
            if ($wo->approval_status === 'Rejected')
                return __('Rejected');
            return __('Manager Approval');
        }

        if ($wo->type === 'Supply') {
            if ($wo->zone_engineer_resolved_at)
                return __('Closure');
            if ($wo->engineer_id)
                return __('Zone Engineer');
            if ($wo->approved_at_manager)
                return __('Engineer Assignment');
            if ($wo->approval_status === 'Rejected')
                return __('Rejected');
            return __('Manager Approval');
        }

        return __('New');
    }

    protected function buildSummaryInfo(): array
    {
        $wo = $this->resource;
        $eq = $wo->equipment;

        $duration = '-';
        if ($wo->wo_date && $wo->closed_at) {
            $d = (int) $wo->wo_date->diffInDays($wo->closed_at);
            $duration = $d . ' ' . __('days');
        } elseif ($wo->wo_date) {
            $d = (int) $wo->wo_date->diffInDays(now());
            $duration = '<span style="color:#f59e0b">' . $d . ' ' . __('days') . ' (' . __('Open') . ')</span>';
        }

        return [
            'wo_no' => $wo->no ?? ('WO-' . $wo->id),
            'type' => $wo->type ?? '-',
            'status' => $wo->wo_status ?? 'New',
            'priority' => $wo->priority ?? 'Normal',
            'approval' => $wo->approval_status ?? 'Pending',
            'eq_code' => $eq?->code ?? '-',
            'eq_name' => $eq?->equipname?->name_en ?? ($eq?->name_en ?? '-'),
            'eq_site' => $eq?->site?->name_en ?? '-',
            'eq_dept' => $eq?->department?->name_en ?? '-',
            'user' => $wo->user?->name ?? '-',
            'date' => $wo->wo_date ? $wo->wo_date->format('Y-m-d H:i') : '-',
            'engineer' => $wo->engineer?->name_en ?? '-',
            'duration' => $duration,
        ];
    }

    /**
     * Filter actions array: on detail page, only return actions that are
     * authorized for the current model's state. On index, return all.
     */
    protected function filteredActions($request, array $allActions): array
    {
        $resourceId = $request->resourceId ?? $request->route('resourceId');

        if ($resourceId) {
            // Detail page: filter by authorizedToRun on this specific model
            $wo = \App\Models\Workorder::find($resourceId);
            if ($wo) {
                return array_values(array_filter($allActions, function ($action) use ($request, $wo) {
                    try {
                        if (method_exists($action, 'authorizedToRun')) {
                            return $action->authorizedToRun($request, $wo);
                        }
                        return true;
                    } catch (\Throwable $e) {
                        return true;
                    }
                }));
            }
        }

        // Index page: filter by authorizedToSee (role-based)
        return array_values(array_filter($allActions, function ($action) use ($request) {
            try {
                if (method_exists($action, 'authorizedToSee')) {
                    return $action->authorizedToSee($request);
                }
                return true;
            } catch (\Throwable $e) {
                return true;
            }
        }));
    }
}
