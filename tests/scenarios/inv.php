<?php
// Run: php test_inv.php <project root>. Everything happens inside a rolled-back transaction.
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Supply;
use App\Models\SupplyMovement;
use App\Models\StockRequest;
use App\Models\Workorder;
use App\Support\Inventory;
use Illuminate\Support\Facades\DB;

function ok($label, $cond) { echo ($cond ? "PASS" : "FAIL") . "  $label\n"; }

echo "catalog rows by category: " . json_encode(Supply::selectRaw('category, count(*) c')->groupBy('category')->pluck('c', 'category')) . "\n";
ok('re-seed is idempotent', Inventory::seedCatalog() === 0);

DB::beginTransaction();
try {
    $admin = App\Models\User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    auth()->login($admin);

    // ---- an ink order in a non-closed state
    $wo = Workorder::where('type', 'Supply')->where('supply_type', 'ink')->where('wo_status', 'New')->whereNotNull('ink_printers')->first();
    echo "WO {$wo->id} ink_printers: " . json_encode($wo->ink_printers, JSON_UNESCAPED_UNICODE) . "\n";
    $lines = Inventory::linesFor($wo);
    echo "lines: " . json_encode(array_map(fn ($l) => [$l['key'], $l['qty']], array_values($lines)), JSON_UNESCAPED_UNICODE) . "\n";
    ok('ink order yields lines', count($lines) > 0);

    // shortage request (stock is 0)
    $req = Inventory::requestShortages($wo);
    ok('auto stock request raised with a line per short item', $req && $req->items()->count() === count($lines));
    $again = Inventory::requestShortages($wo);
    ok('second call reuses the same request', $again->id === $req->id && StockRequest::where('workorder_id', $wo->id)->count() === 1);

    // enforcement ON blocks the close
    Inventory::setEnforced(true);
    ok('enforced() reads back', Inventory::enforced());
    ok('blockingMessage when short', Inventory::blockingMessage($wo) !== null);
    $threw = false;
    try { $wo->update(['wo_status' => 'Closed']); } catch (Exception $e) { $threw = true; }
    ok('model refuses to close while short', $threw && $wo->fresh()->wo_status !== 'Closed');
    $wo = $wo->fresh();

    // rejection closes without touching stock, even when enforced
    $rej = Workorder::where('type', 'Supply')->where('wo_status', 'New')->where('id', '!=', $wo->id)->first();
    $rej->update(['approval_status' => 'Rejected', 'wo_status' => 'Closed', 'closed_at' => now()]);
    ok('rejected order closes and moves no stock', $rej->fresh()->wo_status === 'Closed' && SupplyMovement::where('workorder_id', $rej->id)->count() === 0);

    // receive the request -> stock in
    Inventory::receiveRequest($req->fresh());
    $first = Inventory::resolve(reset($lines), false);
    ok('receiving hands the shortfall straight to the order it was bought for', (int) $first->fresh()->qty === 0 && (int) (Inventory::issuedFor($wo)[$first->id] ?? 0) === reset($lines)['qty'] && $req->fresh()->status === 'received');
    ok('no longer blocked', Inventory::blockingMessage($wo) === null);

    // close -> dispense
    $wo->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    ok('closing dispenses', Inventory::isDispensed($wo) && (int) $first->fresh()->qty === 0);
    $outCount = SupplyMovement::where('workorder_id', $wo->id)->where('type', 'out')->count();
    Inventory::dispense($wo);
    ok('dispense is idempotent', SupplyMovement::where('workorder_id', $wo->id)->where('type', 'out')->count() === $outCount);

    // reopen -> restore
    $wo->update(['wo_status' => 'In Process']);
    ok('reopening returns the stock', ! Inventory::isDispensed($wo) && (int) $first->fresh()->qty === reset($lines)['qty']);

    // enforcement OFF: close with no stock -> negative balance, no exception
    Inventory::setEnforced(false);
    $gas = Workorder::where('type', 'Supply')->where('supply_type', 'gas')->where('wo_status', 'New')->get()->first(fn ($w) => count(Inventory::linesFor($w)) > 0);
    if (! $gas) { $gas = Workorder::where('type', 'Supply')->where('supply_type', 'gas')->where('wo_status', 'New')->first(); $gas->gas_items = [['equipment_id' => 1, 'gases' => [['gas_type' => 'Helium', 'quantity' => 2], ['gas_type' => 'Helium', 'quantity' => 1]]]]; $gas->save(); }
    $gl = Inventory::linesFor($gas);
    echo "gas lines: " . json_encode(array_map(fn ($l) => [$l['key'], $l['qty']], array_values($gl))) . "\n";
    $gas->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    $g = Inventory::resolve(reset($gl), false);
    ok('not enforced: closes and balance goes negative', (int) $g->qty === -reset($gl)['qty']);

    // manual edit through the model is logged
    $before = SupplyMovement::count();
    $g->update(['qty' => 40]);
    $m = SupplyMovement::latest('id')->first();
    ok('manual edit logs an adjust movement', SupplyMovement::count() === $before + 1 && $m->type === 'adjust' && $m->balance_after === 40);

    // ---- export / import round trip
    $file = storage_path('app/inv-test.xlsx');
    Maatwebsite\Excel\Facades\Excel::store(new App\Exports\InventoryExport(), 'inv-test.xlsx', 'local');
    $rows = Maatwebsite\Excel\Facades\Excel::toArray(new class implements Maatwebsite\Excel\Concerns\WithHeadingRow {}, 'inv-test.xlsx', 'local')[0];
    ok('export has every item', count($rows) === Supply::count());
    ok('export headings', array_keys($rows[0]) === App\Exports\InventoryExport::HEADINGS);

    // edit: set all qty = 7, add one new row, one row with only id+qty
    $sheet = PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::disk('local')->path('inv-test.xlsx'));
    $ws = $sheet->getActiveSheet();
    $last = $ws->getHighestRow();
    for ($r = 2; $r <= $last; $r++) { $ws->setCellValue("L$r", 7); }
    $ws->fromArray([null, 'other', null, null, 'Test Gloves', 'قفازات اختبار', null, 'Box', 'A1', 12.5, 3, 20], null, 'A' . ($last + 1));
    $ws->fromArray([999999, null, null, null, null, null, null, null, null, null, null, 5], null, 'A' . ($last + 2));
    PhpOffice\PhpSpreadsheet\IOFactory::createWriter($sheet, 'Xlsx')->save(Storage::disk('local')->path('inv-test2.xlsx'));

    $total = Supply::count();
    $import = new App\Imports\InventoryImport();
    Maatwebsite\Excel\Facades\Excel::import($import, 'inv-test2.xlsx', 'local');
    echo "import: updated={$import->updated} created={$import->created} qtyChanged={$import->quantitiesChanged} skipped={$import->skipped}\n";
    ok('import set every balance to 7', Supply::where('qty', 7)->count() === $total);
    $new = Supply::where('name_en', 'Test Gloves')->first();
    ok('import created the new item with its quantity', $new && (int) $new->qty === 20 && $new->category === 'other' && $new->unit === 'Box' && (int) $new->min_qty === 3);
    ok('unknown id is skipped, not created', $import->skipped === 1 && $import->created === 1);
    ok('stocktake movements written', SupplyMovement::where('type', 'stocktake')->count() === $import->quantitiesChanged);
    ok('a custom "other" request resolves to the imported item', Inventory::resolve(['category' => 'other', 'key' => Inventory::keyFor('other', null, null, 'قفازات اختبار', 'قفازات اختبار')], false)?->id === $new->id);

    // re-import the same file changes nothing
    $import2 = new App\Imports\InventoryImport();
    Maatwebsite\Excel\Facades\Excel::import($import2, 'inv-test2.xlsx', 'local');
    ok('re-import is a no-op', $import2->quantitiesChanged === 0 && $import2->created === 0);

    // stock map for the form
    $map = Inventory::stockMap();
    $n = Supply::where('category', 'gas')->where('item_key', 'nitrogen')->first();
    ok('stock map keyed category|key, showing on hand minus reserved', isset($map['gas|nitrogen']) && $map['gas|nitrogen'] === max(0, 7 - (int) (Inventory::reserved()[$n->id] ?? 0)));

    @unlink(Storage::disk('local')->path('inv-test.xlsx'));
    @unlink(Storage::disk('local')->path('inv-test2.xlsx'));
} catch (Throwable $e) {
    echo "EXCEPTION: " . get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n";
} finally {
    DB::rollBack();
}
echo "after rollback: movements=" . SupplyMovement::count() . " requests=" . StockRequest::count() . " enforced=" . var_export(Inventory::enforced(), true) . "\n";
