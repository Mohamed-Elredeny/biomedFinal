<?php
// Review fixes: action uploads really stored, corrective closed by the requester, documents on every WO type.
// Runs real Nova action requests in-process, inside a rolled-back transaction; uploaded test files are removed.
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
    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true), (string) $response->getContent()];
};
$actionKey = function (User $user, string $resource, int $id, string $needle) use ($call) {
    [, $json] = $call($user, 'GET', "/nova-api/{$resource}/actions?resourceId={$id}&resources={$id}&display=detail");
    foreach ($json['actions'] ?? [] as $a) { if (str_contains($a['name'], $needle)) return $a['uriKey']; }
    return null;
};
$tmpFile = function (string $name) {
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rev_' . uniqid() . '_' . $name;
    file_put_contents($path, "%PDF-1.4\n% review test\n");
    return new UploadedFile($path, $name, 'application/pdf', null, true);
};
$stored = [];

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    $em = User::find(67);                       // central-lab engineer manager
    $requester = User::find(26);                // central-lab chemistry user
    $manager = User::find(42);                  // chemistry manager
    $engineerUser = User::whereHas('roles', fn ($q) => $q->where('name', 'engineer'))->first();

    // ── a central-lab corrective order, approved and in the engineer manager's hands
    $eq = App\Models\Equipment::where('is_central_lab', true)->where('lab_specialty', 'chemistry')->first();
    $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'review test', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $wo->id)->update([
        'approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'approved_by_manager' => $manager->id,
        'wo_status' => 'Escalated to Engineer Manager', 'engineer_manager_id' => $em->id, 'assigned_to_engineer_manager_at' => now(),
        'confirmed_by_engineer_manager_at' => now(),
    ]);
    $wo->refresh();

    // 1. Add Document through the real action endpoint, with a real upload
    $key = $actionKey($em, 'corrective-workorders', $wo->id, 'Add Document');
    ok('engineer manager is offered «Add Document»', $key !== null);
    [$status, $json] = $call($em, 'POST', "/nova-api/corrective-workorders/action?action={$key}", ['resources' => (string) $wo->id, 'title' => 'Invoice 77'], ['file' => $tmpFile('invoice.pdf')]);
    $doc = $wo->documents()->first();
    $stored[] = $doc?->file;
    ok("action answered {$status}: " . ($json['message'] ?? $json['danger'] ?? ''), $status === 200 && isset($json['message']));
    ok('document path is a stored file, not a temp name (' . ($doc?->file) . ')', $doc && str_starts_with($doc->file, 'workorders/documents/') && Storage::disk('public')->exists($doc->file));
    [, , $body] = $call($em, 'GET', "/nova-api/corrective-workorders/{$wo->id}");
    ok('detail links to /storage/workorders/documents/…', str_contains($body, 'storage\/workorders\/documents\/'));

    // an old broken row is shown as "file missing", not as a dead link
    App\Models\WorkorderDocument::create(['workorder_id' => $wo->id, 'title' => 'Old broken', 'file' => '/tmp/phpyGqp2s', 'uploaded_by' => $em->id]);
    [, , $body] = $call($em, 'GET', "/nova-api/corrective-workorders/{$wo->id}");
    ok('a pre-fix temp-name row is flagged as missing', str_contains($body, 'file missing') && ! str_contains($body, 'phpyGqp2s'));

    // 2. engineer manager resolves "fixed" WITH a report → Complete (not Closed), report stored
    $key = $actionKey($em, 'corrective-workorders', $wo->id, __('Engineer Manager Resolution'));
    [$status, $json] = $call($em, 'POST', "/nova-api/corrective-workorders/action?action={$key}", ['resources' => (string) $wo->id, 'resolution' => 'fixed', 'engineer_comment' => 'Replaced the lamp and tested the device.'], ['engineer_report_pdf' => $tmpFile('report.pdf')]);
    $wo->refresh();
    $stored[] = $wo->engineer_report_pdf;
    ok("EM «fixed» answered {$status} and leaves it «Complete», not closed", $status === 200 && $wo->wo_status === 'Complete' && $wo->closed_at === null);
    ok('technical report stored as a real file (' . $wo->engineer_report_pdf . ')', str_starts_with((string) $wo->engineer_report_pdf, 'workorders/') && Storage::disk('public')->exists($wo->engineer_report_pdf));
    ok('EM has no «Close Request» on a corrective order', $actionKey($em, 'corrective-workorders', $wo->id, __('Close Request')) === null);

    // 3. requester closes
    $key = $actionKey($requester, 'corrective-workorders', $wo->id, 'Confirm & Close');
    ok('requester is offered «Confirm & Close»', $key !== null);
    [$status] = $call($requester, 'POST', "/nova-api/corrective-workorders/action?action={$key}", ['resources' => (string) $wo->id]);
    $wo->refresh();
    ok("requester closes it ({$status})", $wo->wo_status === 'Closed' && (int) $wo->closed_by === $requester->id);
    ok('document can still be added after closing', $actionKey($em, 'corrective-workorders', $wo->id, 'Add Document') !== null);

    // 4. parts path: Parts Installed → requester closes directly, EM cannot
    $wo2 = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'review test 2', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $wo2->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'wo_status' => 'Parts Installed', 'parts_installed_at' => now(), 'engineer_manager_id' => $em->id, 'confirmed_by_engineer_manager_at' => now()]);
    ok('after parts are installed: requester may close', $actionKey($requester, 'corrective-workorders', $wo2->id, 'Confirm & Close') !== null);
    ok('…and the engineer manager may not', $actionKey($em, 'corrective-workorders', $wo2->id, __('Close Request')) === null);
    $wo3 = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'review test 3', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $wo3->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'wo_status' => 'Need Parts']);
    ok('requester cannot close while parts are still needed', $actionKey($requester, 'corrective-workorders', $wo3->id, 'Confirm & Close') === null);

    // 5. Add Document on the other work-order types (PPM was the reported one)
    foreach (['PPM' => 'p-p-m-workorders', 'Supply' => 'supply-workorders', 'Services' => 'services-workorders'] as $type => $resource) {
        $other = Workorder::where('type', $type)->first();
        if (! $other) { say("SKIP  no {$type} order locally"); continue; }
        $key = $actionKey($admin, $resource, $other->id, 'Add Document');
        [$status, $json] = $key ? $call($admin, 'POST', "/nova-api/{$resource}/action?action={$key}", ['resources' => (string) $other->id, 'title' => "{$type} doc"], ['file' => $tmpFile('doc.pdf')]) : [0, []];
        $d = $other->documents()->latest('id')->first();
        $stored[] = $d?->file;
        [$ds, , $body] = $call($admin, 'GET', "/nova-api/{$resource}/{$other->id}");
        ok("{$type}: document added ({$status}) and shown on the detail page ({$ds})", $status === 200 && $d && Storage::disk('public')->exists($d->file) && str_contains($body, "{$type} doc"));
    }
    $ppm = Workorder::where('type', 'PPM')->first();
    ok('PPM: an engineer is offered «Add Document»', $ppm && (new App\Nova\Actions\AddWorkorderDocument)->authorizedToRun(tap(Request::create('/x'), fn ($r) => $r->setUserResolver(fn () => $engineerUser)), $ppm));

    // 6. supply close with a shipping bill → stored
    $sup = Workorder::where('type', 'Supply')->where('wo_status', 'In Process')->first();
    if ($sup) {
        $key = $actionKey($admin, 'supply-workorders', $sup->id, __('Close Request'));
        [$status, $json] = $call($admin, 'POST', "/nova-api/supply-workorders/action?action={$key}", ['resources' => (string) $sup->id, 'close_note' => 'done'], ['shipping_bill' => $tmpFile('bill.pdf')]);
        $sup->refresh();
        $stored[] = $sup->shipping_bill;
        ok("supply close ({$status}) stores the shipping bill (" . $sup->shipping_bill . ')', $sup->wo_status === 'Closed' && str_starts_with((string) $sup->shipping_bill, 'workorders/shipping-bills/') && Storage::disk('public')->exists($sup->shipping_bill));
    } else { say('SKIP  no In Process supply order locally'); }
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    while (ob_get_level() > 0) { ob_end_clean(); }
    DB::rollBack();
    foreach (array_filter($stored) as $path) { Storage::disk('public')->delete($path); }
}
