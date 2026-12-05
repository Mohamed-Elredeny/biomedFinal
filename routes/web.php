<?php

use App\Http\Controllers\PartsQuotationController;
use App\Http\Controllers\PpmQuickActionController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/parts-quotation/{workorder}', [PartsQuotationController::class, 'show'])->name('parts-quotation.show');
    Route::post('/parts-quotation/{workorder}', [PartsQuotationController::class, 'store'])->name('parts-quotation.store');

    Route::post('/ppm-items/{item}/confirm', [PpmQuickActionController::class, 'confirm'])->name('ppm-items.confirm');
    Route::post('/ppm-items/{item}/issue',   [PpmQuickActionController::class, 'reportIssue'])->name('ppm-items.issue');

    Route::get('/dashboard-filters/data', function () {
        $isAr = str_starts_with(strtolower(app()->getLocale()), 'ar');
        $sites = \App\Support\DashboardFilters::availableSites();
        return response()->json([
            'sites'         => $sites->map(fn($s) => [
                'id'   => $s->id,
                'name' => $isAr ? ($s->name_ar ?: $s->name_en) : ($s->name_en ?: $s->name_ar),
            ])->values(),
            'show'          => \App\Support\DashboardFilters::shouldShow(),
            'site_enabled'  => \App\Support\DashboardFilters::siteFilterEnabled(),
        ]);
    })->name('dashboard-filters.data');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('/reports/monthly2', [ReportController::class, 'monthly2'])->name('reports.monthly2');
    Route::get('/reports/monthly3', [ReportController::class, 'monthly3'])->name('reports.monthly3');
    Route::get('/reports/monthly4', [ReportController::class, 'monthly4'])->name('reports.monthly4');
    Route::get('/reports/monthly5', [ReportController::class, 'monthly5'])->name('reports.monthly5');
    Route::get('/reports/delayedwo', [ReportController::class, 'delayedwo'])->name('reports.delayedwo');
    Route::get('/reports/urgentwo', [ReportController::class, 'urgentwo'])->name('reports.urgentwo');
    Route::get('/reports/warrantyeq', [ReportController::class, 'warrantyeq'])->name('reports.warrantyeq');

    Route::get('/reports/test', [ReportController::class, 'test'])->name('reports.test');

    // Report Selection Pages
    Route::get('/reports/select/workorders', function () {
        return view('reports.select-date');
    })->name('reports.select.workorders');

    Route::get('/reports/select/consumables', function () {
        return view('reports.select-date-consumables');
    })->name('reports.select.consumables');

    Route::get('/reports/select/engineers', function () {
        return view('reports.select-date-engineers');
    })->name('reports.select.engineers');

    // Actual Reports
    Route::get('/reports/workorders', [ReportController::class, 'workordersReport'])->name('reports.workorders');
    Route::get('/reports/equipment', [ReportController::class, 'equipmentReport'])->name('reports.equipment');
    Route::get('/reports/consumables', [ReportController::class, 'consumablesReport'])->name('reports.consumables');
    Route::get('/reports/engineers', [ReportController::class, 'engineersReport'])->name('reports.engineers');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/workorders/{workorder}/quick-approve', [\App\Http\Controllers\WorkorderQuickActionController::class, 'approve'])->name('workorders.quick-approve');
    Route::post('/workorders/{workorder}/quick-reject', [\App\Http\Controllers\WorkorderQuickActionController::class, 'reject'])->name('workorders.quick-reject');
    Route::get('/workorders/{workorder}/print', [\App\Http\Controllers\WorkorderQuickActionController::class, 'print'])->name('workorders.print');

    Route::post('/leave-requests/{leaveRequest}/admin-approve', [\App\Http\Controllers\LeaveRequestQuickActionController::class, 'adminApprove'])->name('leave-requests.admin-approve');
    Route::post('/leave-requests/{leaveRequest}/admin-reject', [\App\Http\Controllers\LeaveRequestQuickActionController::class, 'adminReject'])->name('leave-requests.admin-reject');
    Route::post('/leave-requests/{leaveRequest}/accept-handover', [\App\Http\Controllers\LeaveRequestQuickActionController::class, 'acceptHandover'])->name('leave-requests.accept-handover');
    Route::post('/leave-requests/{leaveRequest}/reject-handover', [\App\Http\Controllers\LeaveRequestQuickActionController::class, 'rejectHandover'])->name('leave-requests.reject-handover');

    Route::get('/my-attendance', [\App\Http\Controllers\AttendanceQuickActionController::class, 'page'])->name('my-attendance.page');
    Route::post('/my-attendance/check-in', [\App\Http\Controllers\AttendanceQuickActionController::class, 'checkIn'])->name('my-attendance.check-in');
    Route::post('/my-attendance/check-out', [\App\Http\Controllers\AttendanceQuickActionController::class, 'checkOut'])->name('my-attendance.check-out');

    // Unified Reports Center — single hub page that merges all report links + filters
    Route::get('/reports/center', [ReportController::class, 'center'])->name('reports.center');

    Route::get('/reports/attendance-print', [\App\Http\Controllers\ReportPrintController::class, 'attendance'])->name('reports.attendance-print');
    Route::get('/reports/attendance-people', [\App\Http\Controllers\ReportPrintController::class, 'attendancePeople'])->name('reports.attendance-people');
    Route::get('/reports/leave-requests-print', [\App\Http\Controllers\ReportPrintController::class, 'leaveRequests'])->name('reports.leave-requests-print');
    Route::get('/reports/workorders-print', [\App\Http\Controllers\ReportPrintController::class, 'workorders'])->name('reports.workorders-print');
    Route::get('/reports/consumption-print', [\App\Http\Controllers\ReportPrintController::class, 'consumption'])->name('reports.consumption-print');
    // Inventory (المخزون) — full warehouse sheet; re-imported from the Nova «Supplies» resource
    Route::get('/inventory/export', [\App\Http\Controllers\InventoryController::class, 'export'])->name('inventory.export');
    Route::get('/workorders/{workorder}/timeline-export', [\App\Http\Controllers\WorkorderTimelineController::class, 'export'])->name('workorders.timeline-export');
    Route::get('/reports/inventory-print', [\App\Http\Controllers\ReportPrintController::class, 'inventory'])->name('reports.inventory-print');
    Route::get('/reports/ppm-print',[\App\Http\Controllers\ReportPrintController::class, 'ppm'])->name('reports.ppm-print');

    // Work Completion Summary (ملخص إنجاز العمل) — editable per-region claim form
    // → "Print All" renders the official نموذج إنجاز العمل PDF.
    Route::get('/reports/completion-summary',        [\App\Http\Controllers\ReportPrintController::class, 'completionSummaryForm'])->name('reports.completion-summary');
    Route::post('/reports/completion-summary/print', [\App\Http\Controllers\ReportPrintController::class, 'completionSummary'])->name('reports.completion-summary-print');

    // Admin-only inline creation of auxiliary calibration devices (from the
    // calibration request device picker — see public/js/calibration-devices.js).
    Route::post('/calibration/auxiliary-instruments', [\App\Http\Controllers\AuxiliaryInstrumentController::class, 'store'])
        ->name('calibration.auxiliary-instruments.store');

    // Admin-only inline creation of Central-Lab *analysis* devices (from the
    // calibration analysis picker and the quality-form picker — see
    // public/js/calibration-devices.js & public/js/quality-form-devices.js).
    Route::post('/calibration/central-lab-devices', [\App\Http\Controllers\CentralLabDeviceController::class, 'store'])
        ->name('calibration.central-lab-devices.store');

    // Calibration request print (auxiliary / analysis) — devices + approvals.
    Route::get('/calibration-requests/{calibration}/print',       [\App\Http\Controllers\CalibrationFormPrintController::class, 'requestPrint'])->name('calibration-requests.print');

    // Admin-only calibration form printers (templates under public/nmazg el m3aira/)
    Route::get('/calibration-forms',                              [\App\Http\Controllers\CalibrationFormPrintController::class, 'index'])->name('calibration-forms.index');

    // Form 1 — static print
    Route::get('/calibration-forms/print/form1',                  [\App\Http\Controllers\CalibrationFormPrintController::class, 'form1'])->name('calibration-forms.form1');

    // Form 2 — editable per specialty
    Route::get('/calibration-forms/form2/{specialty}/edit',       [\App\Http\Controllers\CalibrationFormPrintController::class, 'form2Edit'])->name('calibration-forms.form2-edit');
    Route::post('/calibration-forms/form2/{specialty}/save',      [\App\Http\Controllers\CalibrationFormPrintController::class, 'form2Save'])->name('calibration-forms.form2-save');
    Route::get('/calibration-forms/print/form2/{specialty}',      [\App\Http\Controllers\CalibrationFormPrintController::class, 'form2'])->name('calibration-forms.form2'); // legacy direct print

    // Form 3 — editable provider blocks
    Route::get('/calibration-forms/form3/edit',                   [\App\Http\Controllers\CalibrationFormPrintController::class, 'form3Edit'])->name('calibration-forms.form3-edit');
    Route::post('/calibration-forms/form3/save',                  [\App\Http\Controllers\CalibrationFormPrintController::class, 'form3Save'])->name('calibration-forms.form3-save');
    Route::get('/calibration-forms/print/form3',                  [\App\Http\Controllers\CalibrationFormPrintController::class, 'form3'])->name('calibration-forms.form3'); // legacy direct print

    // Quality Form (calibration CAL-001/2/3) — collective 1027/1·2·3 forms,
    // editable then printable, scoped to the request's selected devices.
    Route::get('/quality-forms/{form}/collective/edit',           [\App\Http\Controllers\QualityFormController::class, 'collectiveEdit'])->name('quality-forms.collective-edit');
    Route::post('/quality-forms/{form}/collective/save',          [\App\Http\Controllers\QualityFormController::class, 'collectiveSave'])->name('quality-forms.collective-save');
    Route::get('/quality-forms/{form}/collective/print',          [\App\Http\Controllers\QualityFormController::class, 'collectivePrint'])->name('quality-forms.collective-print');

    // Quality Form (1011/7) — central-engineer evaluation + per-device print
    Route::get('/quality-forms/{form}',                           [\App\Http\Controllers\QualityFormController::class, 'show'])->name('quality-forms.show');
    Route::get('/quality-forms/devices/{device}/edit',            [\App\Http\Controllers\QualityFormController::class, 'editDevice'])->name('quality-forms.device-edit');
    Route::post('/quality-forms/devices/{device}/save',           [\App\Http\Controllers\QualityFormController::class, 'saveDevice'])->name('quality-forms.device-save');
    Route::get('/quality-forms/devices/{device}/print',           [\App\Http\Controllers\QualityFormController::class, 'printDevice'])->name('quality-forms.device-print');

    // Quality Form (1011/6) — Monthly Maintenance Report (corrective workorders)
    Route::get('/quality-forms/{form}/report-print',              [\App\Http\Controllers\QualityFormController::class, 'printReport'])->name('quality-forms.report-print');

    // Quality Form (1011/1 طلب إصلاح + 1011/2 تقرير فني) — per closed-corrective-workorder
    // edit (engineer fills) → print. Scoped to the request's central-lab devices.
    Route::get('/quality-forms/{form}/workorders/{workorder}/edit',  [\App\Http\Controllers\QualityFormController::class, 'woEdit'])->name('quality-forms.wo-edit');
    Route::post('/quality-forms/{form}/workorders/{workorder}/save', [\App\Http\Controllers\QualityFormController::class, 'woSave'])->name('quality-forms.wo-save');
    Route::get('/quality-forms/{form}/workorders/{workorder}/print', [\App\Http\Controllers\QualityFormController::class, 'woPrint'])->name('quality-forms.wo-print');

    // Quality Form (1011/4) — Annual Plan: save the editable 48-week grid
    Route::post('/quality-forms/{form}/plan-save',                [\App\Http\Controllers\QualityFormController::class, 'savePlan'])->name('quality-forms.plan-save');

    // Quality Form — editable header date (top-right of every maintenance print).
    Route::post('/quality-forms/{form}/header-date',              [\App\Http\Controllers\QualityFormController::class, 'saveHeaderDate'])->name('quality-forms.header-date');

    // Quality Form (1041/2) — Open Purchase Order: save the editable fields + signatures.
    Route::post('/quality-forms/{form}/po-save',                  [\App\Http\Controllers\QualityFormController::class, 'savePo'])->name('quality-forms.po-save');
});

Route::middleware(['auth'])->get('/api/activity-timeline', function () {
    $skip = ['updated_at', 'created_at', 'id'];

    $logs = \App\Models\ActivityLog::with('user')
        ->orderBy('created_at', 'desc')
        ->paginate(50);

    return response()->json([
        'data' => $logs->map(function ($log) use ($skip) {
            $changes = [];
            $old = is_array($log->old_values) ? $log->old_values : [];
            $new = is_array($log->new_values) ? $log->new_values : [];

            if ($log->action === 'created') {
                foreach ($new as $k => $v) {
                    if (in_array($k, ['updated_at', 'created_at', 'id']))
                        continue;
                    if ($v === null || $v === '')
                        continue;
                    $changes[] = ['field' => $k, 'old' => null, 'new' => $v];
                }
            } elseif ($log->action === 'updated') {
                foreach ($new as $k => $v) {
                    if (in_array($k, ['updated_at', 'created_at']))
                        continue;
                    $oldVal = $old[$k] ?? null;
                    if ($oldVal != $v) {
                        $changes[] = ['field' => $k, 'old' => $oldVal, 'new' => $v];
                    }
                }
            } elseif ($log->action === 'deleted') {
                foreach ($old as $k => $v) {
                    if (in_array($k, ['updated_at', 'created_at', 'id']))
                        continue;
                    if ($v === null || $v === '')
                        continue;
                    $changes[] = ['field' => $k, 'old' => $v, 'new' => null];
                }
            }

            return [
                'id' => $log->id,
                'user' => $log->user ? $log->user->name : 'System',
                'action' => $log->action,
                'model_type' => class_basename($log->model_type),
                'model_id' => $log->model_id,
                'date' => $log->created_at->format('Y-m-d'),
                'time' => $log->created_at->format('H:i A'),
                'ago' => $log->created_at->diffForHumans(),
                'changes' => $changes,
            ];
        }),
        'next_page_url' => $logs->nextPageUrl(),
        'current_page' => $logs->currentPage(),
        'last_page' => $logs->lastPage(),
    ]);
});

