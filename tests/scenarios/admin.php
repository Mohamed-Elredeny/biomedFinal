<?php
// The admin walks a CORRECTIVE order through every step alone, on both paths. Rolled back.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Workorder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }

$call = function (User $user, string $method, string $path, array $data = [], array $files = []) use ($app, $kernel) {
    $request = Request::create($path, $method, $data, [], $files, ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser($user);
    auth()->shouldUse('web');
    $response = $kernel->handle($request);
    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true)];
};
$actions = function (User $user, int $id) use ($call) {
    [, $json] = $call($user, 'GET', "/nova-api/corrective-workorders/actions?resourceId={$id}&resources={$id}&display=detail");
    $out = [];
    foreach ($json['actions'] ?? [] as $a) { $out[$a['name']] = $a['uriKey']; }
    return $out;
};
$find = function (array $actions, string $needle) { foreach ($actions as $name => $key) { if (str_contains($name, $needle)) return $key; } return null; };
$run = function (User $user, int $id, string $needle, array $data = [], array $files = []) use ($call, $actions, $find) {
    $key = $find($actions($user, $id), $needle);
    if (! $key) { return [0, ['danger' => "action «{$needle}» not offered"]]; }
    return $call($user, 'POST', "/nova-api/corrective-workorders/action?action={$key}", ['resources' => (string) $id] + $data, $files);
};
$pdf = function () { $p = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'adm_' . uniqid() . '.pdf'; file_put_contents($p, "%PDF-1.4\n"); return new UploadedFile($p, 'r.pdf', 'application/pdf', null, true); };
$stored = [];

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    $requester = User::where('site_id', 14)->whereHas('roles', fn ($q) => $q->where('name', 'user'))->first(); // Riyadh
    $eq = App\Models\Equipment::where('site_id', 14)->whereNotNull('engineer_id')->first();

    $step = function (string $label, Workorder $wo, string $expectStatus, array $result) {
        [$status, $json] = $result;
        $wo->refresh();
        ok(str_pad($label, 44) . "→ {$wo->wo_status}" . (isset($json['danger']) ? '  [' . mb_substr($json['danger'], 0, 80) . ']' : ''),
            $status === 200 && ! isset($json['danger']) && $wo->wo_status === $expectStatus);
    };

    // ── Path A: no spare parts — approve → confirm → resolve → close, all by the admin
    $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'admin path A', 'priority' => 'Normal']);
    $wo->refresh();
    say('Path A (regional, no parts) — offered to the admin on a new request: ' . implode(' · ', array_keys($actions($admin, $wo->id))));
    $step('admin approves (no manager approval yet)', $wo, 'Awaiting Confirmation', $run($admin, $wo->id, __('Approve'), ['electronic_signature' => '1', 'notes' => 'ok']));
    $step('admin confirms as the engineer', $wo, 'In Process', $run($admin, $wo->id, (new \App\Nova\Actions\ConfirmWorkorder)->name()));
    $r = $run($admin, $wo->id, __('Resolve (Zone Engineer)'), ['engineer_comment' => 'Replaced the fuse and tested.'], ['engineer_report_pdf' => $pdf()]);
    $step('admin resolves as the zone engineer', $wo, 'Complete', $r);
    $stored[] = $wo->engineer_report_pdf;
    $step('admin closes', $wo, 'Closed', $run($admin, $wo->id, 'Confirm & Close'));

    // ── Path B: spare parts — escalate → EM confirm → needs parts → quotation → approve → installed → close
    $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'admin path B', 'priority' => 'Normal']);
    $wo->refresh();
    $step('admin approves', $wo, 'Awaiting Confirmation', $run($admin, $wo->id, __('Approve'), ['electronic_signature' => '1']));
    $step('admin confirms as the engineer', $wo, 'In Process', $run($admin, $wo->id, (new \App\Nova\Actions\ConfirmWorkorder)->name()));
    DB::table('workorders')->where('id', $wo->id)->update(['confirmed_by_engineer_at' => now()->subHours(2)]); // escalation opens after 1h
    $acts = $actions($admin, $wo->id);
    say('   offered now: ' . implode(' · ', array_keys($acts)));
    $step('admin escalates to the engineer manager', $wo, 'Escalated to Engineer Manager', $run($admin, $wo->id, __('Escalate to Engineer Manager'), ['escalation_reason' => 'needs central support', 'engineer_comment' => 'needs central support', 'notes' => 'x']));
    $emBefore = $wo->engineer_manager_id;
    $step('admin confirms as the engineer manager', $wo, 'Escalated to Engineer Manager', $run($admin, $wo->id, (new App\Nova\Actions\ConfirmByEngineerManager)->name(), ['electronic_signature' => '1']));
    ok('   …and it is marked confirmed', $wo->confirmed_by_engineer_manager_at !== null);
    $step('admin resolves «needs spare parts»', $wo, 'Need Parts', $run($admin, $wo->id, (new App\Nova\Actions\EngineerManagerResolve)->name(), ['resolution' => 'needs_parts', 'hold_reason' => 'Waiting for spare parts', 'engineer_comment' => 'Pump seal is worn out.']));
    ok('   …without the admin becoming the order\'s engineer manager', (int) $wo->engineer_manager_id !== $admin->id || $emBefore === null);
    $part = App\Models\Sparepart::first();
    $step('admin submits the parts quotation', $wo, 'Parts Under Review', $run($admin, $wo->id, (new App\Nova\Actions\SubmitPartsQuotation)->name(), ['parts_json' => json_encode([['sparepart_id' => (string) $part->id, 'name_en' => $part->name_en, 'part_price' => 120, 'need_qty' => 1, 'has_tax' => false]]), 'notes' => '']));
    $acts = $actions($admin, $wo->id);
    say('   offered now: ' . implode(' · ', array_keys($acts)));
    $approveKey = (new App\Nova\Actions\ApprovePartsQuotation)->name();
    $r = $approveKey ? $run($admin, $wo->id, $approveKey, ['action' => 'approve', 'decision' => 'approve', 'notes' => 'ok']) : [0, ['danger' => 'no approve-quotation action']];
    $step('admin approves the quotation', $wo, 'Parts Approved', $r);
    $step('admin confirms parts installed', $wo, 'Parts Installed', $run($admin, $wo->id, (new App\Nova\Actions\ConfirmPartsInstalled)->name(), ['install_note' => 'done']));
    $step('admin closes', $wo, 'Closed', $run($admin, $wo->id, 'Confirm & Close'));

    // ── reject is available to the admin on a new corrective request
    $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'admin reject', 'priority' => 'Normal']);
    $wo->refresh();
    [$status, $json] = $run($admin, $wo->id, __('Reject'), ['notes' => 'duplicate']);
    $wo->refresh();
    ok('admin rejects a new corrective request', $status === 200 && $wo->approval_status === 'Rejected');
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    while (ob_get_level() > 0) { ob_end_clean(); }
    DB::rollBack();
    foreach (array_filter($stored) as $path) { Storage::disk('public')->delete($path); }
}
