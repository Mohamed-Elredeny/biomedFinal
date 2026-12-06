<?php

namespace App\Http\Controllers;

use App\Exports\ArrayReportExport;
use App\Models\Workorder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Exports one work order's workflow timeline — every stage with who acted and
 * when — together with its spare parts, as an Excel sheet.
 */
class WorkorderTimelineController extends Controller
{
    private const RESOURCES = [
        'Corrective' => \App\Nova\CorrectiveWorkorder::class,
        'Supply'     => \App\Nova\SupplyWorkorder::class,
        'Services'   => \App\Nova\ServicesWorkorder::class,
        'PPM'        => \App\Nova\PPMWorkorder::class,
    ];

    public function export(Request $request, Workorder $workorder)
    {
        abort_unless($this->mayView($request, $workorder), 403);

        $resourceClass = self::RESOURCES[$workorder->type] ?? \App\Nova\CorrectiveWorkorder::class;
        $stages = (new $resourceClass($workorder))->timelineStages();

        $rows = [];
        foreach ($stages as $i => $stage) {
            $date = $stage['date'] ?? null;
            if ($date instanceof \DateTimeInterface) {
                $date = $date->format('Y-m-d H:i');
            }

            $rows[] = [
                'Timeline / سجل المسار',
                $i + 1,
                trim(strip_tags((string) ($stage['name'] ?? ''))),
                ! empty($stage['completed']) ? 'تم / Done' : 'بانتظار / Pending',
                trim(strip_tags((string) ($stage['action'] ?? ''))),
                trim(strip_tags((string) ($stage['by'] ?? ''))),
                $date ? (string) $date : '',
                '', '', '',
            ];
        }

        foreach (\App\Support\Inventory::eventsFor($workorder) as $i => $event) {
            $rows[] = [
                'Inventory / المخزون',
                $i + 1,
                $event['event'],
                ['done' => 'تم / Done', 'pending' => 'بانتظار / Pending', 'short' => 'غير متوفر / Short', 'rejected' => 'مرفوض / Rejected'][$event['state']] ?? $event['state'],
                $event['detail'],
                $event['by'],
                $event['at'] ? $event['at']->format('Y-m-d H:i') : '',
                '', '', '',
            ];
        }

        foreach ($workorder->needparts()->get() as $i => $part) {
            $rows[] = [
                'Spare parts / قطع الغيار',
                $i + 1,
                $part->name_en,
                '', '', '', '',
                (int) $part->need_qty,
                (float) $part->part_price,
                (float) ($part->total_part_price ?: $part->part_price * $part->need_qty),
            ];
        }

        return Excel::download(
            new ArrayReportExport(
                ['Section / القسم', '#', 'Stage or part / المرحلة أو القطعة', 'State / الحالة', 'Action / الإجراء', 'By / بواسطة',
                    'Date / التاريخ', 'Qty / الكمية', 'Unit price / سعر الوحدة', 'Total / الإجمالي'],
                $rows
            ),
            'workorder-' . $workorder->id . '-timeline.xlsx'
        );
    }

    /** Same people who can open the order in Nova. */
    private function mayView(Request $request, Workorder $workorder): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return true;
        }

        if ($user->hasRole('engineer_manager')) {
            return Workorder::query()->whereKey($workorder->id)->withinAccessOf($user)->exists();
        }

        if ($user->hasRole('engineer')) {
            return $user->engineer && (int) $workorder->engineer_id === (int) $user->engineer->id;
        }

        if ((int) $workorder->user_id === (int) $user->id) {
            return true;
        }

        return $user->hasRole('manager')
            && $user->site_id
            && (int) $workorder->user?->site_id === (int) $user->site_id
            && $workorder->isInDepartmentOf($user);
    }
}
