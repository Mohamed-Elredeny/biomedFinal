<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Panel;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class ActivityLog extends Resource
{
    public static $model = \App\Models\ActivityLog::class;

    public static $title = 'id';

    public static $search = [
        'id',
        'action',
        'model_type',
    ];

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];

    public static function label()
    {
        return __('Activity Logs');
    }

    public static function singularLabel()
    {
        return __('Activity Log');
    }

    public static function authorizedToCreate(\Illuminate\Http\Request $request)
    {
        return false;
    }

    public function authorizedToUpdate(\Illuminate\Http\Request $request)
    {
        return false;
    }

    public function authorizedToDelete(\Illuminate\Http\Request $request)
    {
        return false;
    }

    public function fields(NovaRequest $request)
    {
        return [

            ID::make(__('ID'), 'id')->sortable(),

            Text::make(__('User'), function () {
                return $this->resource->user ? $this->resource->user->name : 'System';
            })->sortable(),

            Badge::make(__('Action'), 'action')->map([
                'created' => 'success',
                'updated' => 'info',
                'deleted' => 'danger',
            ])->sortable()->filterable(),

            Text::make(__('Model'), function () {
                $type = class_basename($this->resource->model_type);
                return "{$type} #{$this->resource->model_id}";
            })->sortable(),

            DateTime::make(__('Date'), 'created_at')->sortable()->filterable(),

            new Panel(__('Change Details') . ' / تفاصيل التغيير', [
                Text::make(' ', function () {
                    return $this->renderChangesTable();
                })->asHtml()->onlyOnDetail(),
            ]),
        ];
    }

    private function renderChangesTable(): string
    {
        $log = $this->resource;
        $old = is_array($log->old_values) ? $log->old_values : [];
        $new = is_array($log->new_values) ? $log->new_values : [];
        $action = $log->action;
        $skip = ['updated_at', 'created_at'];

        $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $allKeys = array_filter($allKeys, fn($k) => !in_array($k, $skip));
        sort($allKeys);

        if (empty($allKeys)) {
            return '<div style="color:#a1a1aa;padding:16px;text-align:center">No change details available</div>';
        }

        $actionColor = match ($action) {
            'created' => '#10b981',
            'deleted' => '#ef4444',
            default   => '#3b82f6',
        };
        $actionLabel = match ($action) {
            'created' => 'Created / إنشاء',
            'deleted' => 'Deleted / حذف',
            default   => 'Updated / تحديث',
        };

        $modelType = class_basename($log->model_type);
        $modelLink = "/resources/" . $this->slugifyModel($modelType) . "/{$log->model_id}";

        $html = <<<HTML
<style>
.al-detail-card{width:100%;border-radius:12px;overflow:hidden;border:1px solid rgba(255,255,255,0.06);background:rgba(0,0,0,0.15)}
.al-detail-header{padding:16px 20px;display:flex;align-items:center;gap:12px;border-bottom:1px solid rgba(255,255,255,0.06)}
.al-action-dot{width:12px;height:12px;border-radius:50%;flex-shrink:0}
.al-detail-title{font-size:15px;font-weight:600;color:#e4e4e7}
.al-detail-subtitle{font-size:12px;color:#71717a;margin-left:auto}
.al-changes-table{width:100%;border-collapse:collapse}
.al-changes-table th{text-align:left;padding:10px 16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:#71717a;background:rgba(0,0,0,0.2);border-bottom:1px solid rgba(255,255,255,0.06)}
.al-changes-table td{padding:10px 16px;font-size:13px;color:#cbd5e1;border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:top}
.al-changes-table tr:hover td{background:rgba(59,130,246,0.04)}
.al-field-cell{font-weight:600;color:#a1a1aa;white-space:nowrap;width:180px}
.al-old-cell{max-width:280px;word-break:break-word}
.al-new-cell{max-width:280px;word-break:break-word}
.al-val-tag{display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-family:monospace;max-width:100%;overflow:hidden;text-overflow:ellipsis}
.al-val-old-tag{background:rgba(239,68,68,0.12);color:#fca5a5;text-decoration:line-through}
.al-val-new-tag{background:rgba(16,185,129,0.12);color:#6ee7b7}
.al-val-empty{color:#475569;font-style:italic;font-size:12px}
.al-model-link{color:#60a5fa;text-decoration:none;font-weight:500}
.al-model-link:hover{text-decoration:underline}
</style>
<div class="al-detail-card">
  <div class="al-detail-header">
    <div class="al-action-dot" style="background:{$actionColor}"></div>
    <div class="al-detail-title">{$actionLabel}</div>
    <a href="{$modelLink}" class="al-model-link">{$modelType} #{$log->model_id} ↗</a>
    <div class="al-detail-subtitle">{$log->created_at->format('Y-m-d H:i:s')}</div>
  </div>
  <table class="al-changes-table">
    <thead>
      <tr>
        <th>Field / الحقل</th>
HTML;

        if ($action === 'updated') {
            $html .= '<th>Old Value / القيمة السابقة</th>';
            $html .= '<th>New Value / القيمة الجديدة</th>';
        } elseif ($action === 'created') {
            $html .= '<th>Value / القيمة</th>';
        } else {
            $html .= '<th>Value / القيمة</th>';
        }

        $html .= '</tr></thead><tbody>';

        $fieldLabels = [
            'wo_status' => 'Status / الحالة',
            'approval_status' => 'Approval / الاعتماد',
            'priority' => 'Priority / الأولوية',
            'complain' => 'Complaint / الشكوى',
            'engineer_comment' => 'Engineer Comment / تعليق المهندس',
            'repair' => 'Repair / الإصلاح',
            'wo_date' => 'Work Date / تاريخ العمل',
            'wo_finish' => 'Finished / انتهى في',
            'closed_at' => 'Closed / أُغلق في',
            'equipment_id' => 'Equipment / الجهاز',
            'engineer_id' => 'Engineer / المهندس',
            'user_id' => 'User / المستخدم',
            'type' => 'Type / النوع',
            'no' => 'Number / الرقم',
            'wo_no' => 'WO# / رقم أمر العمل',
            'name' => 'Name / الاسم',
            'email' => 'Email / البريد',
            'site_id' => 'Site / الموقع',
            'department_id' => 'Department / القسم',
            'status' => 'Status / الحالة',
            'hold_reason' => 'Hold Reason / سبب التعليق',
            'reject_reason' => 'Reject Reason / سبب الرفض',
            'quantity' => 'Quantity / الكمية',
            'escalated_to_central_at' => 'Escalated At / تاريخ التحويل',
            'zone_engineer_resolved_at' => 'Resolved At / تاريخ الحل',
            'approved_at_manager' => 'Manager Approved / موافقة المدير',
            'engineer_manager_id' => 'Engineer Manager / مدير المهندسين',
            'rejection_reason_type' => 'Rejection Reason / سبب الرفض',
            'central_engineer_resolved_at' => 'Eng. Manager Resolved / حل مدير المهندسين',
            'engineer_report_pdf' => 'Technical Report / التقرير الفني',
            'approved_at_engineer_manager' => 'Eng. Manager Approved / موافقة مدير المهندسين',
            'closed_by' => 'Closed By / أغلق بواسطة',
        ];

        foreach ($allKeys as $key) {
            $label = $fieldLabels[$key] ?? str_replace('_', ' ', ucfirst($key));
            $oldVal = $old[$key] ?? null;
            $newVal = $new[$key] ?? null;

            $html .= '<tr>';
            $html .= '<td class="al-field-cell">' . e($label) . '</td>';

            if ($action === 'updated') {
                $html .= '<td class="al-old-cell">' . $this->renderValue($oldVal, 'old') . '</td>';
                $html .= '<td class="al-new-cell">' . $this->renderValue($newVal, 'new') . '</td>';
            } elseif ($action === 'created') {
                $html .= '<td class="al-new-cell">' . $this->renderValue($newVal, 'new') . '</td>';
            } else {
                $html .= '<td class="al-old-cell">' . $this->renderValue($oldVal, 'old') . '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }

    private function renderValue($val, string $type): string
    {
        if ($val === null || $val === '') {
            return '<span class="al-val-empty">—</span>';
        }

        if (is_array($val)) {
            $val = json_encode($val, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        $display = e(mb_strlen((string)$val) > 200 ? mb_substr((string)$val, 0, 200) . '…' : (string)$val);
        $css = $type === 'old' ? 'al-val-old-tag' : 'al-val-new-tag';

        return '<span class="al-val-tag ' . $css . '">' . $display . '</span>';
    }

    private function slugifyModel(string $name): string
    {
        $map = [
            'Workorder' => 'workorders',
            'Equipment' => 'equipment',
            'User' => 'users',
            'Engineer' => 'engineers',
            'Supply' => 'supplies',
            'Sparepart' => 'spareparts',
            'Purchaseorder' => 'purchaseorders',
            'Attendance' => 'attendances',
        ];

        return $map[$name] ?? strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $name)) . 's';
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [];
    }

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new DownloadExcel)->withHeadings()->askForFilename()->askForWriterType(),
        ];
    }
}
