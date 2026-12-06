<?php
// Requester notification / reminder / auto-close, first-approved-first-served stock, timeline + new Excel exports.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Supply;
use App\Models\User;
use App\Models\Workorder;
use App\Support\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }

$get = function (User $user, string $path, string $method = 'GET', array $data = []) use ($app, $kernel) {
    $request = Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser($user);
    auth()->shouldUse('web');
    $level = ob_get_level(); ob_start();
    $response = $kernel->handle($request);
    if ($response instanceof Symfony\Component\HttpFoundation\BinaryFileResponse) { $body = file_get_contents($response->getFile()->getPathname()); }
    else { $body = (string) $response->getContent(); }
    while (ob_get_level() > $level) { ob_end_clean(); }
    return [$response->getStatusCode(), $body, (string) $response->headers->get('content-type')];
};
$notes = fn (User $u) => DB::table('nova_notifications')->where('notifiable_id', $u->id)->count();

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    $requester = User::where('site_id', 14)->whereHas('roles', fn ($q) => $q->where('name', 'user'))->first();
    $eq = App\Models\Equipment::where('site_id', 14)->whereNotNull('engineer_id')->first();
    auth()->guard('web')->setUser($admin);
    config(['workorders.auto_close_days' => 7]);

    // ── 1. requester is told the moment the work is finished
    $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'closure test', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $wo->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'wo_status' => 'In Process', 'confirmed_by_engineer_at' => now()]);
    $wo->refresh();
    $before = $notes($requester);
    $wo->update(['wo_status' => 'Need Parts', 'hold_reason' => 'x']);
    ok('no notice while the order is still in work', $notes($requester) === $before && $wo->fresh()->awaiting_requester_at === null);
    $wo->update(['wo_status' => 'Complete', 'repair' => 'fixed', 'wo_finish' => now()]);
    $wo->refresh();
    ok('finishing notifies the requester and starts the wait', $notes($requester) === $before + 1 && $wo->awaiting_requester_at !== null);
    $last = DB::table('nova_notifications')->where('notifiable_id', $requester->id)->where('data', 'like', '%corrective-workorders%' . $wo->id . '%')->first();
    ok('…with a link to the order', $last !== null);

    // back into work → the wait is cancelled; finished again → notified again
    $wo->update(['wo_status' => 'Need Parts']);
    ok('sent back into work: the wait is cancelled', $wo->fresh()->awaiting_requester_at === null);
    $wo->update(['wo_status' => 'Parts Installed', 'parts_installed_at' => now()]);
    ok('finished again: notified again', $notes($requester) === $before + 2 && $wo->fresh()->awaiting_requester_at !== null);

    // ── 2. reminder half-way, automatic close at the end
    Artisan::call('workorders:auto-close-finished');
    ok('day 0: nothing happens', $wo->fresh()->wo_status === 'Parts Installed' && $wo->fresh()->requester_reminded_at === null);
    DB::table('workorders')->where('id', $wo->id)->update(['awaiting_requester_at' => now()->subDays(4)]);
    Artisan::call('workorders:auto-close-finished', ['--dry-run' => true]);
    ok('dry run changes nothing', $wo->fresh()->requester_reminded_at === null);
    Artisan::call('workorders:auto-close-finished');
    ok('day 4 of 7: reminded once', $wo->fresh()->requester_reminded_at !== null && $notes($requester) === $before + 3 && $wo->fresh()->wo_status !== 'Closed');
    Artisan::call('workorders:auto-close-finished');
    ok('…and not reminded twice', $notes($requester) === $before + 3);
    DB::table('workorders')->where('id', $wo->id)->update(['awaiting_requester_at' => now()->subDays(8)]);
    Artisan::call('workorders:auto-close-finished');
    $wo->refresh();
    ok('day 8: closed automatically and marked as such', $wo->wo_status === 'Closed' && $wo->auto_closed_at !== null && $wo->closed_at !== null && $notes($requester) === $before + 4);

    // an order the requester closes himself is not touched, and one back in work is skipped
    $wo2 = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'closure test 2', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $wo2->id)->update(['wo_status' => 'Need Parts', 'awaiting_requester_at' => now()->subDays(30)]);
    Artisan::call('workorders:auto-close-finished');
    ok('an order that is back in work is never auto-closed', $wo2->fresh()->wo_status === 'Need Parts');
    config(['workorders.auto_close_days' => 0]);
    DB::table('workorders')->where('id', $wo2->id)->update(['wo_status' => 'Complete']);
    Artisan::call('workorders:auto-close-finished');
    ok('auto_close_days = 0 switches it off', $wo2->fresh()->wo_status === 'Complete');
    config(['workorders.auto_close_days' => 7]);

    // ── 3. stock: first approved, first served
    $helium = Supply::where('category', 'gas')->where('item_key', 'helium')->first();
    Inventory::setQuantity($helium, 10);
    $mk = function (int $qty, $approvedAt) use ($requester) {
        $w = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $requester->id, 'complain' => 't', 'priority' => 'Normal']);
        DB::table('workorders')->where('id', $w->id)->update([
            'gas_items' => json_encode([['equipment_id' => 1, 'gases' => [['gas_type' => 'Helium', 'quantity' => $qty]]]]),
            'approved_at_manager' => $approvedAt, 'approval_status' => 'Manager Approved', 'wo_status' => 'In Process',
        ]);
        return $w->fresh();
    };
    $older = $mk(8, now()->subHours(5));
    $newer = $mk(8, now()->subHours(1));
    Inventory::setEnforced(true);
    ok('older request (8 of 10 on hand) may close', Inventory::blockingMessage($older) === null);
    ok('newer request is held back: only 2 are left for it', Inventory::blockingMessage($newer) !== null && Inventory::availability($newer)[0]['available'] === 2);
    ok('partial issue gives the newer one only its 2', Inventory::dispense($newer, true) === 2 && (int) $helium->fresh()->qty === 8);
    $older->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    ok('the older one still gets its full 8', Inventory::isDispensed($older) && (int) $helium->fresh()->qty === 0);
    Inventory::setEnforced(false);

    // ── 4. exports
    [$s, $body, $type] = $get($admin, "/workorders/{$wo->id}/timeline-export");
    ok("timeline export ({$s}) is an Excel file", $s === 200 && str_contains($type, 'spreadsheet') && strlen($body) > 3000);
    $tmp = sys_get_temp_dir() . '/tl_' . uniqid() . '.xlsx'; file_put_contents($tmp, $body);
    $sheet = PhpOffice\PhpSpreadsheet\IOFactory::load($tmp)->getActiveSheet()->toArray(); @unlink($tmp);
    say('   timeline rows: ' . (count($sheet) - 1) . ' — first: ' . mb_substr(implode(' | ', array_map('strval', $sheet[1] ?? [])), 0, 150));
    ok('timeline has stages', count($sheet) > 3);
    $otherUser = User::whereHas('roles', fn ($q) => $q->where('name', 'user'))->where('site_id', '!=', 14)->first();
    [$s] = $get($otherUser, "/workorders/{$wo->id}/timeline-export");
    ok("another region's user is refused the timeline ({$s})", $s === 403);
    [$s] = $get($requester, "/workorders/{$wo->id}/timeline-export");
    ok("the requester may export his own ({$s})", $s === 200);

    [$s, $body, $type] = $get($admin, '/reports/leave-requests-print?from=2026-01-01&to=2026-12-31&type=all&format=xlsx');
    ok("leave report as Excel ({$s})", $s === 200 && str_contains($type, 'spreadsheet'));
    [$s, $body, $type] = $get($admin, '/reports/completion-summary/print', 'POST', ['format' => 'xlsx', 'claim_no' => '9']);
    ok("completion summary as Excel ({$s})", $s === 200 && str_contains($type, 'spreadsheet'));

    // ── 5. engineer manager's menu
    $em = User::find(67);
    [$s, $body] = $get($em, '/dashboards/main');
    ok('engineer manager menu has the inventory links', str_contains($body, 'resources\/supplies') && str_contains($body, 'resources\/stock-requests'));
    [$s] = $get($em, '/nova-api/supplies?perPage=5');
    ok("…and the list opens for him ({$s})", $s === 200);
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    while (ob_get_level() > 0) { ob_end_clean(); }
    DB::rollBack();
}
