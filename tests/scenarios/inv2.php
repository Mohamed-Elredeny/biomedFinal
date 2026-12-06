<?php
// Reservation, partial issue, consolidation, suggested minimums — rolled back.
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\StockRequest;
use App\Models\Supply;
use App\Models\User;
use App\Models\Workorder;
use App\Support\Inventory;
use Illuminate\Support\Facades\DB;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }

DB::beginTransaction();
try {
    auth()->login(User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first());
    $helium = Supply::where('category', 'gas')->where('item_key', 'helium')->first();
    Inventory::setQuantity($helium, 10);

    $newGas = function (int $qty, bool $approved) {
        $wo = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => 26, 'complain' => 't', 'priority' => 'Normal']);
        $wo->gas_items = [['equipment_id' => 1, 'gases' => [['gas_type' => 'Helium', 'quantity' => $qty]]]];
        if ($approved) {
            $wo->approved_at_manager = now();
            $wo->approval_status = 'Manager Approved';
            $wo->wo_status = 'In Process';
        }
        $wo->save();
        return $wo->fresh();
    };

    // ── reservation
    $a = $newGas(6, false);
    ok('an unapproved request reserves nothing', (Inventory::reserved()[$helium->id] ?? 0) === 0);
    $a->update(['approved_at_manager' => now(), 'approval_status' => 'Manager Approved', 'wo_status' => 'In Process']);
    ok('approval reserves its quantity (6)', (Inventory::reserved()[$helium->id] ?? 0) === 6);
    ok('the form now shows 4 available, not 10', Inventory::stockMap()['gas|helium'] === 4);
    ok('no shortage request while stock covers it', StockRequest::where('workorder_id', $a->id)->count() === 0);

    $b = $newGas(7, true);
    $rowB = Inventory::availability($b)[0];
    ok('second request: 10 on hand but only 4 available to it, so it is short', $rowB['on_hand'] === 10 && $rowB['available'] === 4 && $rowB['short'] === true);
    $reqB = StockRequest::where('workorder_id', $b->id)->first();
    ok('…so a stock request is raised for the 3 it cannot be given', $reqB && (int) $reqB->items()->first()->qty_requested === 3);
    ok('both reservations add up (13)', Inventory::reserved()[$helium->id] === 13);

    // ── partial issue
    Inventory::setEnforced(true);
    Inventory::setQuantity($helium, 4);
    $issued = Inventory::dispense($a, true);
    $rowA = Inventory::availability($a)[0];
    ok('partial issue hands over the 4 on hand', $issued === 4 && $rowA['issued'] === 4 && $rowA['remaining'] === 2 && (int) $helium->fresh()->qty === 0);
    ok('order is partly, not fully, dispensed', Inventory::isPartlyDispensed($a) && ! Inventory::isDispensed($a));
    ok('only the remaining 2 stays reserved for it', (Inventory::reserved($b->id)[$helium->id] ?? 0) === 2);
    ok('a second partial issue with an empty shelf issues nothing', Inventory::dispense($a, true) === 0);
    ok('cannot close while 2 are still owed and none on hand', Inventory::blockingMessage($a) !== null);

    Inventory::move($helium, 5, 'in');
    ok('after stock arrives it may close', Inventory::blockingMessage($a) === null);
    $a->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    $rowA = Inventory::availability($a)[0];
    ok('closing issues only the remaining 2 (6 in total, never 8)', $rowA['issued'] === 6 && (int) $helium->fresh()->qty === 3 && Inventory::isDispensed($a));
    ok('a closed order holds no reservation', (Inventory::reserved()[$helium->id] ?? 0) === 7);

    $a->update(['wo_status' => 'In Process']);
    ok('reopening returns all 6', (int) $helium->fresh()->qty === 9 && ! Inventory::isPartlyDispensed($a));

    // ── consolidation
    $argon = Supply::where('category', 'gas')->where('item_key', 'argon')->first();
    Inventory::requestItems([$helium->id => 5, $argon->id => 2], 'manual 1');
    Inventory::requestItems([$helium->id => 1], 'manual 2');
    $pendingBefore = StockRequest::where('status', 'pending')->count();
    $merged = Inventory::consolidateRequests();
    $lines = $merged->items()->pluck('qty_requested', 'supply_id');
    ok("consolidation folds {$pendingBefore} pending requests into one", StockRequest::where('status', 'pending')->count() === 1);
    ok('quantities per item are added up (helium 3+5+1 = 9, argon 2)', (int) $lines[$helium->id] === 9 && (int) $lines[$argon->id] === 2);
    ok('nothing to consolidate when only one is pending', Inventory::consolidateRequests() === null);

    // ── suggested minimums: 12 argon closed over the last months → 2/month at 6 months
    $c = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => 26, 'complain' => 't', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $c->id)->update([
        'gas_items' => json_encode([['equipment_id' => 1, 'gases' => [['gas_type' => 'Argon', 'quantity' => 12]]]]),
        'wo_status' => 'Closed', 'closed_at' => now()->subMonth(), 'approval_status' => 'Manager Approved',
    ]);
    Inventory::$muted = true; $argon->min_qty = 0; $argon->save(); Inventory::$muted = false;
    $monthly = Inventory::monthlyConsumption(6);
    ok('monthly consumption of argon is 2/month', ($monthly[$argon->id] ?? 0) == 2.0);
    Inventory::applySuggestedMinimums(6, 1.5, false);
    ok('minimum suggested = 2 × 1.5 months = 3', (int) $argon->fresh()->min_qty === 3);
    Inventory::$muted = true; $argon->min_qty = 50; $argon->save(); Inventory::$muted = false;
    Inventory::applySuggestedMinimums(6, 1, false);
    ok('a hand-entered minimum is kept unless overwrite is ticked', (int) $argon->fresh()->min_qty === 50);
    Inventory::applySuggestedMinimums(6, 1, true);
    ok('…and replaced when it is', (int) $argon->fresh()->min_qty === 2);
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    DB::rollBack();
}
