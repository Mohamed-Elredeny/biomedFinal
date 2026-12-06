<?php
// Inventory log under the timeline + the "nobody to assign" dead end. Rolled back.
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
use App\Support\WorkorderRouting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }
$get = function (User $user, string $path) use ($app, $kernel) {
    $request = Request::create($path, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser($user);
    auth()->shouldUse('web');
    $level = ob_get_level(); ob_start();
    $response = $kernel->handle($request);
    $body = $response instanceof Symfony\Component\HttpFoundation\BinaryFileResponse ? file_get_contents($response->getFile()->getPathname()) : (string) $response->getContent();
    while (ob_get_level() > $level) { ob_end_clean(); }
    return [$response->getStatusCode(), $body];
};
$show = function (Workorder $wo) {
    foreach (Inventory::eventsFor($wo) as $e) {
        say('     ' . str_pad($e['at'] ? $e['at']->format('H:i') : '--:--', 6) . str_pad('[' . $e['state'] . ']', 11) . $e['event'] . '  ·  ' . mb_substr($e['detail'], 0, 70) . '  ·  ' . $e['by']);
    }
};

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    auth()->guard('web')->setUser($admin);

    // ── the screenshot's case: a request the admin raises and approves himself
    $wo = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $admin->id, 'complain' => 'log test', 'priority' => 'Normal']);
    $wo->gas_items = [['equipment_id' => 1, 'gases' => [['gas_type' => 'Helium', 'quantity' => 4], ['gas_type' => 'Argon', 'quantity' => 2]]]];
    $wo->save();
    $wo->refresh();
    $helium = Supply::where('category', 'gas')->where('item_key', 'helium')->first();
    $argon = Supply::where('category', 'gas')->where('item_key', 'argon')->first();
    Inventory::setQuantity($helium, 3);
    Inventory::setQuantity($argon, 5);

    ok('before approval the log already says what is waiting', collect(Inventory::eventsFor($wo))->contains(fn ($e) => str_contains($e['event'], 'Awaiting issue')));

    $wo->approval_status = 'Admin Approved';
    $wo->approved_by_manager = $admin->id;
    $wo->approved_at_manager = now();
    WorkorderRouting::assignAfterManagerApproval($wo, $admin);
    $wo->save();
    $wo->refresh();
    ok('a request with nobody to assign goes to the engineer manager instead of sticking (' . $wo->wo_status . ')', $wo->wo_status === 'Escalated to Engineer Manager' && $wo->engineer_manager_id !== null);

    say('   after approval:');
    $show($wo);
    $ev = collect(Inventory::eventsFor($wo));
    ok('log: stock reserved (2 items, 6 units)', $ev->contains(fn ($e) => str_contains($e['event'], 'Stock reserved') && str_contains($e['detail'], '6')));
    ok('log: a stock request for the missing helium', $ev->contains(fn ($e) => str_contains($e['event'], 'Stock request') && str_contains($e['detail'], '× 1')));
    ok('log: awaiting issue, flagged as short', $ev->contains(fn ($e) => str_contains($e['event'], 'Awaiting issue') && $e['state'] === 'short'));

    Inventory::dispense($wo, true);
    Inventory::move($helium->fresh(), 5, 'in');
    $wo->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    $wo->refresh();
    say('   after partial issue and close:');
    $show($wo);
    $ev = collect(Inventory::eventsFor($wo));
    ok('log: the partial issue is ONE row listing both items', $ev->filter(fn ($e) => str_contains($e['event'], 'جزئي'))->count() === 1 && str_contains($ev->first(fn ($e) => str_contains($e['event'], 'جزئي'))['detail'], '،'));
    ok('log: the final issue at closing', $ev->filter(fn ($e) => str_contains($e['event'], 'Issued') && ! str_contains($e['event'], 'جزئي'))->count() === 1);
    ok('log: nothing left waiting once everything is issued', ! $ev->contains(fn ($e) => str_contains($e['event'], 'Awaiting issue')));

    [$s, $body] = $get($admin, "/nova-api/supply-workorders/{$wo->id}");
    ok("order page ({$s}) shows the inventory log under the timeline", $s === 200 && str_contains($body, 'Inventory log') && str_contains($body, 'Stock reserved'));
    [$s, $body] = $get($admin, "/workorders/{$wo->id}/timeline-export");
    $tmp = sys_get_temp_dir() . '/tl_' . uniqid() . '.xlsx'; file_put_contents($tmp, $body);
    $sheet = PhpOffice\PhpSpreadsheet\IOFactory::load($tmp)->getActiveSheet()->toArray(); @unlink($tmp);
    ok('timeline export includes the inventory rows', collect($sheet)->contains(fn ($r) => str_contains((string) $r[0], 'Inventory')));

    // ── an order the warehouse has nothing to say about shows no empty table
    $svc = Workorder::where('type', 'Services')->first();
    [$s, $body] = $get($admin, "/nova-api/services-workorders/{$svc->id}");
    ok("a services order ({$s}) shows no inventory log", $s === 200 && ! str_contains($body, 'Inventory log'));

    // ── repair order with parts
    $requester = User::where('site_id', 14)->whereHas('roles', fn ($q) => $q->where('name', 'user'))->first();
    $eq = App\Models\Equipment::where('site_id', 14)->whereNotNull('engineer_id')->first();
    $part = App\Models\Sparepart::find(1);
    $cor = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'log test', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $cor->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'wo_status' => 'Need Parts']);
    App\Models\Needpart::create(['workorder_id' => $cor->id, 'sparepart_id' => $part->id, 'name_en' => $part->name_en, 'part_price' => 10, 'need_qty' => 2]);
    $cor->refresh();
    $cor->update(['wo_status' => 'Parts Approved']);
    $cor->update(['wo_status' => 'Parts Installed']);
    say('   repair order with parts:');
    $show($cor->fresh());
    [$s, $body] = $get($admin, "/nova-api/corrective-workorders/{$cor->id}");
    ok("repair order page ({$s}) logs the parts issue", $s === 200 && str_contains($body, 'Inventory log') && str_contains($body, 'Issued'));

    // regional requests still go to their zone engineer
    $w2 = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $requester->id, 'complain' => 't', 'priority' => 'Normal']);
    $w2->refresh();
    WorkorderRouting::assignAfterManagerApproval($w2, $admin);
    ok('a regional request still goes to its zone engineer', $w2->wo_status === 'Awaiting Confirmation' && $w2->engineer_id !== null);
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    while (ob_get_level() > 0) { ob_end_clean(); }
    DB::rollBack();
}
