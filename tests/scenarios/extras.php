<?php
// Issue-now on parts orders, engineer manager assigning, notifications, the stuck-orders command,
// and the two double-deduction guards. Rolled back.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Engineer;
use App\Models\Needpart;
use App\Models\Sparepart;
use App\Models\StockRequest;
use App\Models\Supply;
use App\Models\User;
use App\Models\Workorder;
use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\PartialIssueSupply;
use App\Support\Inventory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Fields\ActionFields;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }
$notes = fn (int $userId) => DB::table('nova_notifications')->where('notifiable_id', $userId)->count();
$req = fn (User $u) => tap(Illuminate\Http\Request::create('/'), fn ($r) => $r->setUserResolver(fn () => $u));

DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    $otherAdmin = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'superadmin']))->where('id', '!=', $admin->id)->first();
    $em = User::whereHas('roles', fn ($q) => $q->where('name', 'engineer_manager'))->first();
    $requester = User::where('site_id', 14)->whereHas('roles', fn ($q) => $q->where('name', 'user'))->first();
    $eq = App\Models\Equipment::where('site_id', 14)->whereNotNull('engineer_id')->first();
    auth()->guard('web')->setUser($admin);

    // ── issue now on a repair order
    $part = Sparepart::find(1);
    $row = Inventory::supplyForSparepart($part);
    Inventory::setQuantity($row, 10, 'stocktake');
    $wo = Workorder::create(['type' => 'Corrective', 'user_id' => $requester->id, 'equipment_id' => $eq->id, 'complain' => 'extras', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $wo->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'wo_status' => 'Need Parts']);
    Needpart::create(['workorder_id' => $wo->id, 'sparepart_id' => $part->id, 'name_en' => $part->name_en, 'part_price' => 10, 'need_qty' => 3]);
    $wo = $wo->fresh();
    $issue = new PartialIssueSupply;
    ok('repair order: issue-now is not offered before the parts are approved', ! $issue->authorizedToRun($req($admin), $wo));
    $wo->update(['wo_status' => 'Parts Approved', 'parts_approved_at' => now()]);
    $wo = $wo->fresh();
    ok('…offered once they are, to admin and engineer manager', $issue->authorizedToRun($req($admin), $wo) && $issue->authorizedToRun($req($em), $wo));

    $before = $notes($requester->id);
    $issue->handle(new ActionFields(collect(), collect()), collect([$wo]));
    ok('issuing hands over the 3 parts (10 → 7)', (int) $row->fresh()->qty === 7 && Inventory::isDispensed($wo->fresh()));
    ok('the requester is told', $notes($requester->id) === $before + 1);
    $wo->fresh()->update(['wo_status' => 'Parts Installed']);
    ok('«Parts Installed» afterwards does not take them again', (int) $row->fresh()->qty === 7);

    // ── the old take-part screen cannot take a needed part a second time
    $take = App\Models\Takepart::first();
    if ($take) {
        $threw = false;
        try {
            $pivot = new App\Models\SparepartTakepart(['takepart_id' => $take->id, 'sparepart_id' => $part->id, 'workorder_id' => $wo->id, 'taken_date' => now()->toDateString(), 'taken_qty' => 1, 'taken_price' => 0]);
            $pivot->setTable('sparepart_takepart');
            $pivot->save();
        } catch (Illuminate\Validation\ValidationException $e) { $threw = true; }
        ok('old «take part» refuses a part the order already gets from inventory', $threw && (int) $row->fresh()->qty === 7);
    }

    // ── approval no longer deducts on its own
    $gas = Supply::where('category', 'gas')->where('item_key', 'argon')->first();
    Inventory::setQuantity($gas, 5);
    $sw = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $requester->id, 'complain' => 'extras', 'priority' => 'Normal']);
    $sw->gas_items = [['equipment_id' => $eq->id, 'gases' => [['gas_type' => 'Argon', 'quantity' => 2]]]];
    $sw->save(); $sw->refresh();
    $src = file_get_contents($root . '/app/Nova/Actions/ApproveWorkorder.php') . file_get_contents($root . '/app/Http/Controllers/WorkorderQuickActionController.php');
    ok('both approval paths leave the deduction to the inventory module', substr_count($src, "if (! \\App\\Support\\Inventory::ready()) {") === 2);

    // ── stock-request notification
    $before = $otherAdmin ? $notes($otherAdmin->id) : 0;
    $mine = $notes($admin->id);
    Inventory::setQuantity($gas, 0);
    $sw->approval_status = 'Admin Approved'; $sw->approved_by_manager = $admin->id; $sw->approved_at_manager = now();
    App\Support\WorkorderRouting::assignAfterManagerApproval($sw, $admin);
    $sw->save();
    $sr = StockRequest::where('workorder_id', $sw->id)->first();
    ok('a shortage opens a stock request', (bool) $sr);
    ok('other admins are told, the one who caused it is not', (! $otherAdmin || $notes($otherAdmin->id) === $before + 1) && $notes($admin->id) === $mine);

    // ── engineer manager assigns
    $assign = new ChangeWorkorderEngineer;
    $eng = Engineer::where('eng_status', true)->whereNotNull('user_id')->first();
    $visible = Workorder::query()->withinAccessOf($em)->whereNotIn('wo_status', ['Closed', 'Rejected'])->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'Rejected'))->first();
    $hidden = Workorder::whereNotIn('id', Workorder::query()->withinAccessOf($em)->select('id'))->whereNotIn('wo_status', ['Closed', 'Rejected'])->first();
    ok('engineer manager sees the assign action', $assign->authorizedToSee($req($em)));
    ok('…can run it on an order inside his access', ! $visible || $assign->authorizedToRun($req($em), $visible));
    ok('…but not on one outside it' . ($hidden ? '' : ' (none to check)'), ! $hidden || ! $assign->authorizedToRun($req($em), $hidden));
    ok('an engineer does not see it', ! $assign->authorizedToSee($req($eng->user)));

    // ── stuck orders command
    $stuck = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $requester->id, 'complain' => 'stuck', 'priority' => 'Normal']);
    DB::table('workorders')->where('id', $stuck->id)->update(['approval_status' => 'Manager Approved', 'approved_at_manager' => now(), 'approved_by_manager' => $admin->id, 'wo_status' => 'New', 'engineer_id' => null]);
    Artisan::call('workorders:route-unassigned');
    ok('route-unassigned lists without changing', str_contains(Artisan::output(), '#' . $stuck->id) && $stuck->fresh()->wo_status === 'New');
    Artisan::call('workorders:route-unassigned', ['--apply' => true]);
    $stuck->refresh();
    ok('--apply moves it (' . $stuck->wo_status . ')', $stuck->wo_status !== 'New' && ($stuck->engineer_id || $stuck->engineer_manager_id));
} catch (Throwable $e) {
    say('EXCEPTION ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
}
ob_end_clean();
DB::rollBack();
