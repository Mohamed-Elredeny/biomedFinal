<?php
// The screenshot's case: an older open order holds 1 nitrogen; a newer order's own stock request is received.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\StockRequest;
use App\Models\Supply;
use App\Models\User;
use App\Models\Workorder;
use App\Support\Inventory;
use App\Support\WorkorderRouting;
use Illuminate\Support\Facades\DB;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    auth()->guard('web')->setUser($admin);
    $n2 = Supply::where('category', 'gas')->where('item_key', 'nitrogen')->first();
    // nobody else may be holding nitrogen in this test
    Workorder::where('type', 'Supply')->whereNotIn('wo_status', ['Closed', 'Rejected'])->update(['wo_status' => 'Closed']);
    Inventory::setQuantity($n2, 0);

    $make = function (int $qty, $when) use ($admin) {
        $wo = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $admin->id, 'complain' => 'earmark test', 'priority' => 'Normal']);
        $wo->gas_items = [['equipment_id' => 1, 'gases' => [['gas_type' => 'Nitrogen', 'quantity' => $qty]]]];
        $wo->save(); $wo->refresh();
        $wo->approval_status = 'Admin Approved';
        $wo->approved_by_manager = $admin->id;
        $wo->approved_at_manager = $when;
        WorkorderRouting::assignAfterManagerApproval($wo, $admin);
        $wo->save();
        return $wo->fresh();
    };
    $old = $make(1, now()->subDay());
    $new = $make(13, now());
    $req = StockRequest::where('workorder_id', $new->id)->first();
    ok('the newer order raised its own stock request for 13', $req && (int) $req->items()->sum('qty_requested') === 13);

    Inventory::receiveRequest($req);
    $row = Inventory::availability($new->fresh())[0];
    say('   new order after receive: ' . json_encode(array_intersect_key($row, array_flip(['requested', 'issued', 'remaining', 'on_hand', 'available', 'short', 'held_back']))));
    ok('all 13 went to the order they were bought for', $row['issued'] === 13 && $row['remaining'] === 0);
    ok('shelf is back to 0, older order still waits for its 1', (int) $n2->fresh()->qty === 0 && Inventory::availability($old->fresh())[0]['remaining'] === 1);
    ok('the newer order is fully dispensed and not blocked', Inventory::isDispensed($new->fresh()) && Inventory::blockingMessage($new->fresh()) === null);
    $log = collect(Inventory::eventsFor($new->fresh()));
    ok('log shows the issue as coming from the stock request', $log->contains(fn ($e) => str_contains($e['event'], 'من طلب المخزون')));
    ok('log no longer says awaiting issue', ! $log->contains(fn ($e) => str_contains($e['event'], 'Awaiting issue')));
    $new->fresh()->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    ok('closing does not issue a second time', (int) Inventory::issuedFor($new->fresh())[$n2->id] === 13 && (int) $n2->fresh()->qty === 0);

    // held back: 1 on the shelf, the older order owns it, a third order wants 1
    Inventory::move($n2->fresh(), 1, 'in');
    $third = $make(1, now()->addMinute());
    $row = Inventory::availability($third)[0];
    ok('third order: on the shelf but held for the older order #' . $old->id, $row['held_back'] && $row['held_by'] === [$old->id] && $row['on_hand'] === 1);
    $ev = collect(Inventory::eventsFor($third))->first(fn ($e) => str_contains($e['event'], 'Awaiting issue'));
    say('   hint: ' . ($ev['hint'] ?? '-'));
    ok('its log names the older order instead of "add stock"', $ev && $ev['state'] === 'pending' && str_contains($ev['hint'], (string) $old->id) && empty($ev['url']));
    ok('older order itself is NOT held back', ! Inventory::availability($old->fresh())[0]['held_back'] && ! Inventory::availability($old->fresh())[0]['short']);

    // rejected after a partial issue: stock returns
    Inventory::dispense($old->fresh(), true);
    ok('older order took its 1', (int) $n2->fresh()->qty === 0);
    $old->fresh()->update(['approval_status' => 'Rejected', 'wo_status' => 'Closed', 'closed_at' => now()]);
    ok('rejecting it returns the 1 to the shelf', (int) $n2->fresh()->qty === 1);

    // admin / engineer manager may serve a newer order first
    $a = $make(1, now()->addMinutes(2));   // older of the two, holds the 1 on the shelf
    $b = $make(1, now()->addMinutes(3));
    ok('plain partial issue respects the older hold', Inventory::dispense($b->fresh(), true) === 0);
    ok('override issue hands it over anyway', Inventory::dispense($b->fresh(), true, true) === 1 && Inventory::isDispensed($b->fresh()) && (int) $n2->fresh()->qty === 0);
    ok('log calls it a direct issue', collect(Inventory::eventsFor($b->fresh()))->contains(fn ($e) => str_contains($e['event'], 'Issued')));

    // the same from the stock-requests screen
    $reqA = StockRequest::where('workorder_id', $a->id)->first();
    $action = new App\Nova\Actions\IssueStockRequestToWorkorder;
    ok('order A raised a request and can be issued from it', $reqA && App\Nova\Actions\IssueStockRequestToWorkorder::canIssue($reqA));
    Inventory::move($n2->fresh(), 1, 'in');
    $action->handle(new Laravel\Nova\Fields\ActionFields(collect(), collect()), collect([$reqA->fresh()]));
    ok('issuing from the stock request served order A', Inventory::isDispensed($a->fresh()) && ! App\Nova\Actions\IssueStockRequestToWorkorder::canIssue($reqA->fresh()));
    $em = User::whereHas('roles', fn ($q) => $q->where('name', 'engineer_manager'))->first();
    $r = Illuminate\Http\Request::create('/'); $r->setUserResolver(fn () => $em);
    ok('engineer manager sees both issue actions', $action->authorizedToSee($r) && (new App\Nova\Actions\PartialIssueSupply)->authorizedToSee($r));
} catch (Throwable $e) {
    say('EXCEPTION ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
}
ob_end_clean();
DB::rollBack();
