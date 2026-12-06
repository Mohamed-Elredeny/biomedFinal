<?php
// Spare parts as inventory: two-way sync, reservation on quotation approval, issue on installation. Rolled back.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Needpart;
use App\Models\Sparepart;
use App\Models\StockRequest;
use App\Models\Supply;
use App\Models\SupplyMovement;
use App\Models\User;
use App\Models\Workorder;
use App\Support\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Fields\ActionFields;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }
$get = function (User $user, string $path) use ($app, $kernel) {
    $request = Request::create($path, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser($user);
    auth()->shouldUse('web');
    $response = $kernel->handle($request);
    return [$response->getStatusCode(), (string) $response->getContent()];
};

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    auth()->guard('web')->setUser($admin);
    $requester = User::where('site_id', 14)->whereHas('roles', fn ($q) => $q->where('name', 'user'))->first();
    $eq = App\Models\Equipment::where('site_id', 14)->whereNotNull('engineer_id')->first();

    ok('every spare part has a warehouse row', Supply::where('category', 'sparepart')->count() === Sparepart::count());
    ok('running the sync again adds nothing', Inventory::syncAllSpareparts() === 0);

    // ── two-way sync
    $part = Sparepart::find(1);
    $row = Inventory::supplyForSparepart($part);
    $part->update(['qty' => 14, 'price' => 55]);
    $row->refresh();
    ok('editing the spare part updates the warehouse (qty 14, price 55)', (int) $row->qty === 14 && (float) $row->price === 55.0);
    ok('…and leaves an adjustment in the ledger', SupplyMovement::where('supply_id', $row->id)->latest('id')->first()?->type === 'adjust');
    Inventory::setQuantity($row, 10, 'stocktake');
    ok('a stocktake on the warehouse side updates the spare part (10)', (int) $part->fresh()->qty === 10);
    $n = SupplyMovement::where('supply_id', $row->id)->count();
    $part->fresh()->update(['location' => 'Shelf B']);
    ok('saving a part without changing its quantity writes no movement', SupplyMovement::where('supply_id', $row->id)->count() === $n && $row->fresh()->location === 'Shelf B');

    // a row added from the inventory side becomes a spare part
    $before = Sparepart::count();
    $new = Inventory::createItem(['category' => 'sparepart', 'item_key' => Inventory::keyFor('sparepart', null, null, 'Test Bearing 6204'), 'name_en' => 'Test Bearing 6204', 'name_ar' => 'Test Bearing 6204', 'qty' => 0]);
    $new->refresh();
    $linked = Sparepart::where('name_en', 'Test Bearing 6204')->first();
    ok('a spare part added from the inventory side appears in the spare-parts list', Sparepart::count() === $before + 1 && $linked && $new->item_key === 'sp:' . $linked->id);
    Inventory::setQuantity($new, 6, 'stocktake');
    ok('…and its quantity follows (6)', (int) $linked->fresh()->qty === 6);

    // a brand-new spare part created on its own screen gets a warehouse row
    $created = Sparepart::create(['name_en' => 'Test Fuse 5A', 'name_ar' => 'فيوز', 'qty' => 4, 'min_qty' => 1, 'price' => 3, 'unit' => 'Each']);
    $r2 = Supply::where('category', 'sparepart')->where('item_key', 'sp:' . $created->id)->first();
    ok('a new spare part gets its warehouse row with its quantity (4)', $r2 && (int) $r2->qty === 4);

    // legacy "take part" still works and is reflected
    $take = App\Models\Takepart::first();
    if ($take) {
        $wAny = Workorder::where('type', 'Corrective')->first();
        $pivot = new App\Models\SparepartTakepart(['takepart_id' => $take->id, 'sparepart_id' => $part->id, 'workorder_id' => $wAny->id, 'taken_date' => now()->toDateString(), 'taken_qty' => 2, 'taken_price' => 0]);
        $pivot->setTable('sparepart_takepart');
        $pivot->save();
        ok('the old «take part» screen still deducts, and the warehouse follows (10 → 8)', (int) $part->fresh()->qty === 8 && (int) $row->fresh()->qty === 8);
    }
    Inventory::setQuantity($row->fresh(), 10, 'stocktake');

    // ── a repair order's needed parts
    $mk = function (int $qty) use ($requester, $eq, $part) {
        $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'parts test', 'priority' => 'Normal']);
        DB::table('workorders')->where('id', $wo->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'wo_status' => 'Need Parts']);
        Needpart::create(['workorder_id' => $wo->id, 'sparepart_id' => $part->id, 'name_en' => $part->name_en, 'part_price' => 10, 'need_qty' => $qty]);
        return $wo->fresh();
    };
    $a = $mk(3);
    $lines = Inventory::linesFor($a);
    ok('the order\'s needed parts are its stock lines (3 of the part)', count($lines) === 1 && reset($lines)['qty'] === 3 && reset($lines)['key'] === 'sp:' . $part->id);
    ok('nothing is held before the quotation is approved', (Inventory::reserved()[$row->id] ?? 0) === 0);

    $a->update(['wo_status' => 'Parts Approved', 'parts_approved_at' => now()->subHours(3)]);
    ok('approving the quotation holds the 3 parts', (Inventory::reserved()[$row->id] ?? 0) === 3);

    // a later order wanting 9 of 10 while 3 are held
    $b = $mk(9);
    $short = Inventory::requestShortages($b);
    ok('a second order needing 9 is 2 short → stock request for 2', $short && (int) $short->items()->first()->qty_requested === 2);
    $b->update(['wo_status' => 'Parts Approved', 'parts_approved_at' => now()]);
    Inventory::setEnforced(true);
    ok('enforced: the earlier order may install', Inventory::blockingMessage($a) === null);
    ok('enforced: the later one may not (only 7 left for it)', Inventory::blockingMessage($b) !== null && Inventory::availability($b)[0]['available'] === 7);
    $threw = false;
    try { $b->update(['wo_status' => 'Parts Installed']); } catch (Exception $e) { $threw = true; }
    ok('…and the model refuses «Parts Installed» for it', $threw && $b->fresh()->wo_status === 'Parts Approved');

    $a->update(['wo_status' => 'Parts Installed']);
    ok('installing issues the parts: warehouse 10 → 7, spare part follows', (int) $row->fresh()->qty === 7 && (int) $part->fresh()->qty === 7 && Inventory::isDispensed($a));
    $mv = SupplyMovement::where('workorder_id', $a->id)->first();
    ok('…as an «out» movement tied to the order', $mv && $mv->type === 'out' && (int) $mv->qty === -3);
    $a->update(['wo_status' => 'Complete', 'repair' => 'done']);
    $a->update(['wo_status' => 'Closed']);
    ok('finishing and closing the order moves no more stock', (int) $row->fresh()->qty === 7);

    $c = $mk(2);
    $c->update(['wo_status' => 'Parts Approved']);
    // the model stamps the approval time itself; make this one the oldest claim
    DB::table('workorders')->where('id', $c->id)->update(['parts_approved_at' => now()->subHours(9)]);
    $c->refresh();
    $c->update(['wo_status' => 'Parts Installed']);
    $c->update(['wo_status' => 'Parts Approved']);
    ok('sent back from «installed»: the parts return (5 → 7)', (int) $row->fresh()->qty === 7);
    Inventory::setEnforced(false);

    // not enforced: installs anyway, balance goes negative, both sides agree
    $d = $mk(20);
    $d->update(['wo_status' => 'Parts Approved', 'parts_approved_at' => now()]);
    $d->update(['wo_status' => 'Parts Installed']);
    ok('not enforced: installs and the balance shows the shortfall on both sides', (int) $row->fresh()->qty === -13 && (int) $part->fresh()->qty === -13);

    // ── screens
    [$s, $body] = $get($admin, "/nova-api/corrective-workorders/{$b->id}");
    ok("repair order detail ({$s}) shows the parts-and-stock panel", $s === 200 && str_contains($body, 'On hand') && str_contains($body, 'Not in stock'));
    $em = User::find(67);
    DB::table('workorders')->where('id', $b->id)->update(['wo_status' => 'Need Parts', 'engineer_manager_id' => $em->id]);
    $key = null;
    [, $acts] = $get($em, "/nova-api/corrective-workorders/actions?resourceId={$b->id}&resources={$b->id}&display=detail");
    foreach (json_decode($acts, true)['actions'] ?? [] as $act) { if ($act['name'] === (new App\Nova\Actions\SubmitPartsQuotation)->name()) { $key = $act; } }
    $formHtml = $key ? (string) ($key['fields'][0]['value'] ?? '') : '';
    $formParts = preg_match('/data-sp="([^"]+)"/', $formHtml, $m) ? json_decode(base64_decode($m[1]), true) : null;
    ok('the quotation form carries each part\'s stock', is_array($formParts) && $formParts && collect($formParts)->every(fn ($p) => array_key_exists('stock', $p)));
    [$s, $body] = $get($admin, '/nova-api/supplies?perPage=100&filters=' . base64_encode(json_encode([['App\\Nova\\Filters\\InventoryCategory' => 'sparepart']])));
    ok("inventory list filtered to spare parts ({$s})", $s === 200 && str_contains($body, 'Test Bearing 6204'));
    [$s] = $get($admin, '/reports/inventory-print?range=month&cat=sparepart&format=xlsx');
    ok("inventory report for spare parts ({$s})", $s === 200);
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    while (ob_get_level() > 0) { ob_end_clean(); }
    DB::rollBack();
}
