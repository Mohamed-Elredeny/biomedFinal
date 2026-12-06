<?php

namespace App\Nova\Traits;

trait HasWorkflowTimeline
{
    protected function makeStage(string $name, bool $completed, string $action, string $by, $date, ?string $type = null): array
    {
        return compact('name', 'completed', 'action', 'by', 'date', 'type');
    }

    /**
     * Did this work order go straight from the manager to كبير المهندسين,
     * skipping the zone-engineer layer? (Central Laboratory requests do.)
     *
     * See App\Support\WorkorderRouting.
     */
    protected function routedStraightToEngineerManager($wo): bool
    {
        return (bool) $wo->assigned_to_engineer_manager_at;
    }

    /** Is كبير المهندسين involved at all — by escalation OR by direct routing? */
    protected function engineerManagerInvolved($wo): bool
    {
        return (bool) $wo->escalated_to_central_at || $this->routedStraightToEngineerManager($wo);
    }

    /**
     * The stages that sit between manager approval and كبير المهندسين.
     *
     * The regions get the usual three: assignment → confirmation → zone
     * engineer. A Central-Lab request never had a zone engineer, so three
     * permanently blank rows would read as "stalled" when nothing is; one
     * hand-off row says what actually happened instead.
     */
    protected function buildEngineerStages($wo): array
    {
        if ($this->routedStraightToEngineerManager($wo)) {
            return [$this->makeStage(
                __('Engineer Manager Assignment'),
                true,
                __('Assigned'),
                $wo->engineerManager->name ?? '-',
                $wo->assigned_to_engineer_manager_at
            )];
        }

        $eAssigned = (bool) $wo->engineer_id;
        $assignedByName = $wo->assignedToEngineerBy->name ?? ($wo->engineer->name_en ?? '-');

        $awaitingConfirm = $wo->wo_status === 'Awaiting Confirmation';
        $confirmed = (bool) $wo->confirmed_by_engineer_at;
        $confirmedByName = $wo->confirmedByEngineer->name ?? ($wo->engineer->name_en ?? '-');

        $zResolved = (bool) $wo->zone_engineer_resolved_at;
        $escalated = (bool) $wo->escalated_to_central_at;
        $zoneByName = $zResolved
            ? ($wo->zoneEngineerResolvedBy->name ?? ($wo->engineer->name_en ?? '-'))
            : ($escalated ? ($wo->escalatedToCentralBy->name ?? ($wo->engineer->name_en ?? '-')) : ($wo->engineer->name_en ?? '-'));

        return [
            $this->makeStage(__('Engineer Assignment'), $eAssigned, $eAssigned ? __('Assigned') : '-', $assignedByName, $wo->assigned_to_engineer_at),
            $this->makeStage(__('Engineer Confirmation'), $confirmed, $confirmed ? __('Confirmed') : ($awaitingConfirm ? __('Pending') : '-'), $confirmedByName, $wo->confirmed_by_engineer_at),
            $this->makeStage(__('Zone Engineer'), $zResolved || $escalated, $zResolved ? __('Resolved') : ($escalated ? __('Escalated') : '-'), $zoneByName, $zResolved ? $wo->zone_engineer_resolved_at : ($escalated ? $wo->escalated_to_central_at : null)),
        ];
    }

    /**
     * Map a stored hold_reason key (or raw value) to a human label.
     */
    protected function holdReasonLabel(?string $reason): string
    {
        if (!$reason) {
            return '';
        }
        $map = [
            'awaiting_vendor_diagnosis'   => __('Awaiting vendor diagnosis'),
            'awaiting_spare_part_arrival' => __('Awaiting spare parts arrival'),
            'awaiting_po_issuance'        => __('Waiting for PO Issuance'),
            'awaiting_vendor_supply'      => __('Waiting for Supply from Vendor'),
            'awaiting_budget_approval'    => __('Waiting for Budget Approval'),
            'stock_unavailable'           => __('Stock Unavailable'),
            'other'                       => __('Other'),
        ];
        return $map[$reason] ?? $reason;
    }

    /**
     * Build the Hold stage row(s) for the timeline. Returns an array of stages
     * (the Hold itself, plus a Resume row when the WO has been released).
     *
     * The Hold stage persists in the timeline once recorded, even after the WO
     * has moved past the Hold state, so the workflow history stays visible.
     */
    protected function buildHoldStages($wo): array
    {
        $stages = [];

        $hasHoldHistory = $wo->hold_at || ($wo->hold_reason && in_array($wo->wo_status, ['Hold', 'Need Parts', 'Waiting Parts']));
        if (!$hasHoldHistory) {
            return $stages;
        }

        $stillOnHold = $wo->wo_status === 'Hold';
        $reasonLabel = $this->holdReasonLabel($wo->hold_reason);
        $comment     = trim((string) $wo->engineer_comment);

        $actionLines = [];
        if ($reasonLabel !== '') {
            $actionLines[] = '<strong>' . __('Reason') . ':</strong> ' . e($reasonLabel);
        }
        if ($comment !== '') {
            $actionLines[] = '<span style="color:#a1a1aa"><strong>' . __('Comment') . ':</strong> ' . nl2br(e($comment)) . '</span>';
        }
        $actionHtml = $actionLines === [] ? '-' : implode('<br>', $actionLines);

        $byName = $wo->holdBy?->name ?? ($wo->engineerManager?->name ?? ($wo->engineer->name_en ?? '-'));

        $stages[] = $this->makeStage(
            __('Hold'),
            !$stillOnHold,
            $actionHtml,
            $byName,
            $wo->hold_at,
            $stillOnHold ? 'on_hold' : null   // ← drives orange "On Hold" badge + always-visible
        );

        if ($wo->hold_resumed_at) {
            $resumedBy = $wo->holdResumedBy?->name ?? '-';
            $stages[] = $this->makeStage(
                __('Resumed from Hold'),
                true,
                __('Resumed'),
                $resumedBy,
                $wo->hold_resumed_at
            );
        }

        return $stages;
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
.wo-summary-cell{padding:14px 20px;text-align:center;border-left:1px solid #27272a}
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
        $this->capturedStages = $stages;

        // ── A stage of type 'on_hold' is the active state: every earlier
        //    stage auto-completes, and the hold row becomes "current".
        $onHoldIdx = null;
        foreach ($stages as $i => $s) {
            if (($s['type'] ?? null) === 'on_hold') {
                $onHoldIdx = $i;
                break;
            }
        }
        if ($onHoldIdx !== null) {
            for ($i = 0; $i < $onHoldIdx; $i++) {
                if (!$stages[$i]['completed'] && ($stages[$i]['type'] ?? null) !== 'rejected') {
                    $stages[$i]['completed'] = true;
                    if ($stages[$i]['action'] === '-') {
                        $stages[$i]['action'] = __('Done');
                    }
                }
            }
        }

        // Normalize: if a later stage is completed, all earlier stages must be too
        $lastCompletedIdx = -1;
        foreach ($stages as $i => $s) {
            if ($s['completed'] || in_array($s['type'] ?? null, ['rejected', 'on_hold'], true)) {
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

        // Pick the "current" stage. The on-hold stage wins if present;
        // otherwise the first non-completed non-rejected stage.
        $currentIdx = $onHoldIdx;
        if ($currentIdx === null) {
            foreach ($stages as $i => $s) {
                if (!$s['completed'] && ($s['type'] ?? null) !== 'rejected') {
                    $currentIdx = $i;
                    break;
                }
            }
        }

        $currentLabel = __('Current Stage');

        $css = <<<'CSS'
<style>
@keyframes wo-pulse{0%,100%{opacity:1}50%{opacity:.6}}
.wo-timeline{overflow-x:auto;margin:0;border-radius:10px;border:1px solid #27272a;width:100%}
.wo-timeline table{width:100%;border-collapse:collapse;font-size:13px}
.wo-timeline th{padding:12px 14px;font-weight:600;background:#111113;color:#a1a1aa;border-bottom:2px solid #27272a;white-space:nowrap}
.wo-timeline td{padding:10px 14px;border-bottom:1px solid #27272a;word-break:normal;overflow-wrap:break-word;vertical-align:top}
.wo-timeline .inv-hint{margin-top:8px;padding:8px 10px;border-radius:8px;border-inline-start:3px solid #f59e0b;background:rgba(245,158,11,.10);font-size:12px;line-height:1.8}
.wo-timeline .badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600;white-space:nowrap}
.wo-timeline .badge-done{background:#059669;color:#fff}
.wo-timeline .badge-current{background:#d97706;color:#fff;animation:wo-pulse 2s infinite}
.wo-timeline .badge-hold{background:#f59e0b;color:#000;animation:wo-pulse 2s infinite}
.wo-timeline .badge-pending{background:#27272a;color:#a1a1aa}
.wo-timeline .badge-rejected{background:#dc2626;color:#fff}
.wo-timeline .row-done{background:#18181b;color:#e4e4e7}
.wo-timeline .row-current{background:linear-gradient(135deg,#064e3b,#065f46);color:#a7f3d0}
.wo-timeline .row-hold{background:linear-gradient(135deg,#78350f,#92400e);color:#fde68a}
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

            $isOnHoldStage = ($stage['type'] ?? null) === 'on_hold';

            if (!$isCompleted && !$isCurrent && !$isRejected && !$isOnHoldStage) {
                continue;
            }

            $isOnHold = ($stage['type'] ?? null) === 'on_hold';

            if ($isRejected) {
                $rowClass = 'row-rejected';
                $icon = '<span style="color:#ef4444">✕</span>';
                $badge = '<span class="badge badge-rejected">' . __('Rejected') . '</span>';
            } elseif ($isOnHold) {
                $rowClass = 'row-hold';
                $icon = '<span style="color:#f59e0b">⏸</span>';
                $badge = '<span class="badge badge-hold">' . __('On Hold') . '</span>';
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
        
        // What the warehouse did for this order (hold, stock requests, issues).
        $html .= $this->inventoryLogHtml();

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
        $editAuthorized = $this->canShowEdit($wo, $user);

        if (empty($buttons) && !$editAuthorized) {
            return '';
        }

        $resourceUri = $this->getResourceUri();

        // Colour says what a button does: green moves the order forward, red
        // rejects, amber manages it, grey only prints / exports.
        $html = '<style>'
            . '.wo-ab{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;border:1px solid transparent;font-size:13px;font-weight:700;cursor:pointer;transition:filter .15s,box-shadow .15s;text-decoration:none;white-space:nowrap;font-family:inherit;color:#fff}'
            . '.wo-ab:hover{filter:brightness(1.12);box-shadow:0 2px 8px rgba(0,0,0,.25)}'
            . '.wo-ab-go{background:#059669}'
            . '.wo-ab-danger{background:#dc2626}'
            . '.wo-ab-manage{background:#d97706}'
            . '.wo-ab-edit{background:#2563eb}'
            . '.wo-ab-export{background:transparent;border-color:rgba(148,163,184,.55);color:inherit;font-weight:600;padding:7px 14px;font-size:12px}'
            . '.wo-ab-export:hover{background:rgba(148,163,184,.18);box-shadow:none;filter:none}'
            . '.wo-ab-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 20px;border-top:1px solid rgba(148,163,184,.25)}'
            . '.wo-ab-title{font-size:12px;font-weight:700;opacity:.7;min-width:110px}'
            . '</style>';

        // JS loaded via Nova::script('wo-actions') in NovaServiceProvider
        // window._woTrigger(uriKey) is available globally

        $groups = ['main' => [], 'export' => []];
        if ($editAuthorized) {
            $editUrl = url(rtrim(config('nova.path'), '/') . '/resources/' . $resourceUri . '/' . $woId . '/edit');
            $groups['main'][] = [0, '<a href="' . e($editUrl) . '" class="wo-ab wo-ab-edit">&#9998; ' . e(__('Edit Workorder')) . '</a>'];
        }

        $order = ['go' => 1, 'manage' => 2, 'danger' => 3, 'export' => 4];
        foreach ($buttons as $btn) {
            $kind = $btn['kind'] ?? 'manage';
            $groups[$kind === 'export' ? 'export' : 'main'][] = [
                $order[$kind] ?? 2,
                '<button type="button" onclick="if(window._woTrigger)window._woTrigger(\'' . e($btn['uriKey']) . '\')" class="wo-ab wo-ab-' . $kind . '">'
                    . e($btn['label']) . '</button>',
            ];
        }

        $html .= '<div id="wo-action-bar">';
        foreach (['main' => 'Actions', 'export' => 'Print & Export'] as $key => $title) {
            if (! $groups[$key]) {
                continue;
            }
            // Stable sort: forward steps first, rejection last.
            $items = $groups[$key];
            usort($items, fn ($x, $y) => $x[0] <=> $y[0]);
            $html .= '<div class="wo-ab-row"><span class="wo-ab-title">' . e(__($title)) . '</span>'
                . implode('', array_column($items, 1)) . '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    /** What an action does, for the colour of its button. */
    protected static function actionKind(object $action): string
    {
        $class = class_basename($action);

        if (preg_match('/^(PrintWorkorder|WorkorderExport|DownloadPdf|ExportWorkorderTimeline)$/', $class)) {
            return 'export';
        }
        if (str_starts_with($class, 'Reject')) {
            return 'danger';
        }
        if (preg_match('/^(Confirm|Approve|Resolve|Close|Submit)|^(EngineerManagerResolve|ResumeFromHold)$/', $class)) {
            return 'go';
        }

        return 'manage';
    }

    /**
     * One language per button. Actions named "عربي / English" (or with a dash)
     * show the half that matches the interface language.
     */
    protected static function actionLabel(string $name): string
    {
        $parts = preg_split('/\s+(?:\/|—)\s+/u', $name);
        if (count($parts) < 2) {
            return (string) __($name); // names that were never passed through __()
        }
        $arabic = array_values(array_filter($parts, fn ($part) => preg_match('/\p{Arabic}/u', $part)));
        $latin = array_values(array_filter($parts, fn ($part) => ! preg_match('/\p{Arabic}/u', $part)));
        // "تعيين / تغيير المهندس — Assign engineer": both Arabic halves belong together.
        $wanted = app()->getLocale() === 'ar' ? $arabic : $latin;

        return $wanted ? implode(' / ', $wanted) : $name;
    }

    /**
     * Whether the Edit button should be visible in the timeline action bar.
     * Closed workorders are read-only. Otherwise, anyone with admin / engineer /
     * engineer_manager / manager privileges can navigate to the edit form.
     */
    protected function canShowEdit($wo, $user): bool
    {
        if (in_array($wo->wo_status, ['Closed'])) {
            return false;
        }
        return $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('admin_sector')
            || $user->hasRole('admin_site')
            || $user->hasRole('engineer_manager')
            || $user->hasRole('engineer')
            || $user->hasRole('manager');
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
                        'label' => static::actionLabel((string) $action->name()),
                        'uriKey' => $action->uriKey(),
                        'kind' => static::actionKind($action),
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
        if (!$user->hasRole('engineer') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) return false;
        return !empty($wo->confirmed_by_engineer_at) && in_array($wo->wo_status, ['In Process', 'Need Parts']);
    }

    protected function canShowEngManagerResolve($wo, $user): bool
    {
        if (!$user->hasRole('engineer_manager') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) return false;
        return $wo->wo_status === 'Escalated to Engineer Manager';
    }

    protected function canShowPartsQuotation($wo, $user): bool
    {
        if ($wo->type !== 'Corrective') return false;
        if (!$user->hasRole('engineer_manager') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) return false;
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

    /**
     * The order's warehouse log, under the workflow timeline. Rendered inside
     * the same `.wo-timeline` block, so it uses that table's own cells, badges
     * and fonts instead of bringing a look of its own.
     */
    protected function inventoryLogHtml(): string
    {
        try {
            $events = $this->resource ? \App\Support\Inventory::eventsFor($this->resource) : [];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Inventory log could not be built for WO ' . ($this->resource->id ?? '?') . ': ' . $e->getMessage());

            return '';
        }

        if (! $events) {
            return '';
        }

        // Same badge classes as the timeline rows above.
        $badges = [
            'done'     => ['badge-done', 'مكتمل', '<span style="color:#10b981">&#10003;</span>'],
            'pending'  => ['badge-current', 'بانتظار', '<span style="color:#f59e0b">&#9679;</span>'],
            'short'    => ['badge-rejected', 'غير متوفر', '<span style="color:#ef4444">&#9679;</span>'],
            'rejected' => ['badge-rejected', 'مرفوض', '<span style="color:#ef4444">&#10005;</span>'],
        ];

        $html = '<table style="margin-top:0">'
            . '<thead><tr>'
            . '<th style="width:30px;text-align:center">&#128230;</th>'
            . '<th>سجل المخزون / Inventory log</th>'
            . '<th style="text-align:center;width:110px">' . __('Status') . '</th>'
            . '<th style="width:50%">التفاصيل / Details</th>'
            . '<th>' . __('By') . '</th>'
            . '<th>' . __('Date & Time') . '</th>'
            . '</tr></thead><tbody>';

        foreach ($events as $event) {
            [$class, $label, $icon] = $badges[$event['state']] ?? $badges['pending'];

            // One item per line reads better than a long comma-separated run.
            $detail = $event['detail'] === '-' || $event['detail'] === ''
                ? '-'
                : implode('', array_map(fn ($line) => '<div dir="auto">' . e(trim($line)) . '</div>', explode('،', $event['detail'])));

            if (! empty($event['hint'])) {
                $detail .= '<div class="inv-hint" dir="auto">' . e($event['hint']) . '</div>';
            }
            if (! empty($event['url'])) {
                $detail .= '<div style="margin-top:4px"><a class="link-default" style="font-weight:600" href="' . e($event['url']) . '">'
                    . e($event['link'] ?? 'فتح / Open') . ' &larr;</a></div>';
            }

            // row-done = the timeline's neutral row (and its light-theme override).
            $html .= '<tr class="row-done">'
                . '<td class="icon">' . $icon . '</td>'
                . '<td dir="auto" style="font-weight:600;white-space:nowrap">' . e($event['event']) . '</td>'
                . '<td style="text-align:center"><span class="badge ' . $class . '" style="animation:none">' . $label . '</span></td>'
                . '<td style="min-width:320px;line-height:1.7">' . $detail . '</td>'
                . '<td style="white-space:nowrap">' . e($event['by']) . '</td>'
                . '<td class="mono" style="white-space:nowrap">' . ($event['at'] ? e($event['at']->format('Y-m-d H:i')) : '-') . '</td>'
                . '</tr>';
        }

        return $html . '</tbody></table>';
    }

    /** Needed parts against the warehouse: requested / issued / still owed / on hand. */
    protected function partsStockHtml(): string
    {
        $wo = $this->resource;
        $rows = $wo ? \App\Support\Inventory::availability($wo) : [];
        if (! $rows) {
            return '<span style="color:#9ca3af">لا توجد قطع غيار مطلوبة لهذا الأمر / no parts requested</span>';
        }

        $th = 'padding:8px 10px;text-align:start;font-size:12px;border-bottom:1px solid rgba(148,163,184,.35)';
        $td = 'padding:8px 10px;font-size:13px;border-bottom:1px solid rgba(148,163,184,.18)';

        $html = '<table style="width:100%;border-collapse:collapse"><thead><tr>'
            . '<th style="' . $th . '">القطعة / Part</th>'
            . '<th style="' . $th . '">المطلوب / Needed</th>'
            . '<th style="' . $th . '">المصروف / Issued</th>'
            . '<th style="' . $th . '">بالمخزن / On hand</th>'
            . '<th style="' . $th . '">الحالة / Status</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            if ($row['remaining'] === 0) {
                [$label, $color] = ['تم الصرف / Issued', '#10b981'];
            } elseif ($row['remaining'] > $row['on_hand']) {
                [$label, $color] = ['غير متوفر بالمخزن / Not in stock', '#ef4444'];
            } elseif ($row['held_back']) {
                [$label, $color] = ['محجوز لأمر أقدم رقم ' . implode('، ', $row['held_by']), '#f59e0b'];
            } else {
                [$label, $color] = ['متوفر / In stock', '#10b981'];
            }

            $html .= '<tr><td style="' . $td . '">' . e($row['name']) . '</td>'
                . '<td style="' . $td . '">' . $row['requested'] . '</td>'
                . '<td style="' . $td . '">' . $row['issued'] . '</td>'
                . '<td style="' . $td . ';font-weight:600;color:' . ($row['on_hand'] <= 0 ? '#ef4444' : 'inherit') . '">' . $row['on_hand'] . '</td>'
                . '<td style="' . $td . ';font-weight:600;color:' . $color . '">' . $label . '</td></tr>';
        }

        return $html . '</tbody></table>'
            . '<div style="margin-top:6px;font-size:12px;color:#9ca3af">تُحجز القطع عند اعتماد عرض السعر وتُخصم من المخزن عند تأكيد التركيب. / Held when the quotation is approved, issued when installation is confirmed.</div>';
    }

    /**
     * Documents attached through «إضافة مستند / Add Document», newest first.
     * A row whose file was never really stored (uploads made before the fix
     * saved PHP's temp name) is shown as unavailable instead of a dead link.
     */
    protected function additionalDocumentsHtml(): string
    {
        $docs = $this->resource->documents()->with('uploader:id,name')->latest()->get();

        if ($docs->isEmpty()) {
            return '<span style="color:#9ca3af">لا يوجد — أضف من قائمة الإجراءات «إضافة مستند» / none yet</span>';
        }

        return $docs->map(function ($doc) {
            $meta = ' <span style="color:#9ca3af;font-size:12px">— ' . e($doc->uploader?->name ?? '') . ' · '
                . e($doc->created_at?->format('Y-m-d H:i')) . '</span>';

            if (! \App\Support\ActionUpload::isStoredPath($doc->file)) {
                return '<div style="margin-bottom:6px"><span style="color:#ef4444">&#128206; ' . e($doc->title)
                    . ' — الملف غير متوفر، أعد رفعه / file missing, please re-upload</span>' . $meta . '</div>';
            }

            return '<div style="margin-bottom:6px"><a class="link-default" target="_blank" href="'
                . e(asset('storage/' . $doc->file)) . '">&#128206; ' . e($doc->title) . '</a>' . $meta . '</div>';
        })->implode('');
    }

    /** " — closes automatically in N days", for an order waiting on its requester. */
    protected function autoCloseHint($wo): string
    {
        $days = (int) config('workorders.auto_close_days', 7);
        if ($days <= 0 || ! $wo->awaiting_requester_at) {
            return '';
        }

        $left = max(0, $days - (int) $wo->awaiting_requester_at->diffInDays(now()));

        return " — يُغلق تلقائياً بعد {$left} يوم";
    }

    /**
     * The workflow stages of this order as data (name, done?, action, who,
     * when) — what the timeline table shows, for export.
     */
    public function timelineStages(): array
    {
        $this->capturedStages = [];
        $this->workflowTimelineHtml();

        return $this->capturedStages;
    }

    /** @var array<int, array> filled by renderTimelineTable() */
    protected array $capturedStages = [];

    protected function getCurrentStageLabel(): string
    {
        $wo = $this->resource;

        if ($wo->closed_at || $wo->wo_status === 'Closed')
            return __('Closed') . ($wo->auto_closed_at ? ' (تلقائياً / auto)' : '');
        if ($wo->wo_status === 'Complete')
            return $wo->type === 'Corrective'
                ? 'بانتظار إغلاق مقدم الطلب / Awaiting requester' . $this->autoCloseHint($wo)
                : __('Complete');
        if ($wo->wo_status === 'Hold')
            return __('Hold');

        if ($wo->wo_status === 'Parts Installed')
            return $wo->type === 'Corrective'
                ? 'بانتظار إغلاق مقدم الطلب / Awaiting requester' . $this->autoCloseHint($wo)
                : __('Awaiting Closure');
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
            'wo_no' => $wo->id,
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
