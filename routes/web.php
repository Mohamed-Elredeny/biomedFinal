<?php

use App\Http\Controllers\PartsQuotationController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/parts-quotation/{workorder}', [PartsQuotationController::class, 'show'])->name('parts-quotation.show');
    Route::post('/parts-quotation/{workorder}', [PartsQuotationController::class, 'store'])->name('parts-quotation.store');
});

Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
Route::get('/reports/monthly2', [ReportController::class, 'monthly2'])->name('reports.monthly2');
Route::get('/reports/monthly3', [ReportController::class, 'monthly3'])->name('reports.monthly3');
Route::get('/reports/monthly4', [ReportController::class, 'monthly4'])->name('reports.monthly4');
Route::get('/reports/monthly5', [ReportController::class, 'monthly5'])->name('reports.monthly5');
Route::get('/reports/delayedwo', [ReportController::class, 'delayedwo'])->name('reports.delayedwo');
Route::get('/reports/urgentwo', [ReportController::class, 'urgentwo'])->name('reports.urgentwo');
Route::get('/reports/warrantyeq', [ReportController::class, 'warrantyeq'])->name('reports.warrantyeq');
Route::get('/reports/lowstockparts', [ReportController::class, 'lowstockparts'])->name('reports.lowstockparts');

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

Route::middleware(['auth'])->group(function () {
    Route::post('/workorders/{workorder}/quick-approve', [\App\Http\Controllers\WorkorderQuickActionController::class, 'approve'])->name('workorders.quick-approve');
    Route::post('/workorders/{workorder}/quick-reject', [\App\Http\Controllers\WorkorderQuickActionController::class, 'reject'])->name('workorders.quick-reject');
    Route::get('/workorders/{workorder}/print', [\App\Http\Controllers\WorkorderQuickActionController::class, 'print'])->name('workorders.print');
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

