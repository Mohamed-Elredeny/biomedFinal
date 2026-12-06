<?php
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Engineer, User, Workorder};
use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Support\WorkorderRouting;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Fields\ActionFields;
function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }
DB::beginTransaction();
ob_start();
try {
    $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
    auth()->guard('web')->setUser($admin);
    $eng = Engineer::where('eng_status', true)->whereNotNull('user_id')->first();
    $other = Engineer::where('eng_status', true)->whereNotNull('user_id')->where('id', '!=', $eng->id)->first();
    $action = new ChangeWorkorderEngineer;
    $run = fn ($wo, $e) => $action->handle(new ActionFields(collect(['engineer_id' => $e->id]), collect()), collect([$wo]));
    $req = fn (User $u) => tap(Illuminate\Http\Request::create('/'), fn ($r) => $r->setUserResolver(fn () => $u));

    $wo = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => $admin->id, 'complain' => 'assign test', 'priority' => 'Normal']);
    $wo->gas_items = [['equipment_id' => 1, 'gases' => [['gas_type' => 'Argon', 'quantity' => 1]]]];
    $wo->save(); $wo->refresh();

    $res = $run($wo, $eng);
    ok('not approved yet: refused, nothing changed', $wo->fresh()->engineer_id === null && str_contains(json_encode($res, JSON_UNESCAPED_UNICODE), 'اعتمده'));

    $wo->approval_status = 'Admin Approved'; $wo->approved_by_manager = $admin->id; $wo->approved_at_manager = now();
    WorkorderRouting::assignAfterManagerApproval($wo, $admin);
    $wo->save(); $wo->refresh();
    say('   after approval: ' . $wo->wo_status . ' engineer=' . json_encode($wo->engineer_id));

    $before = DB::table('nova_notifications')->where('notifiable_id', $eng->user_id)->count();
    $run($wo, $eng); $wo->refresh();
    ok('assigned: engineer set, awaiting his confirmation, out of the EM queue', (int) $wo->engineer_id === $eng->id && $wo->wo_status === 'Awaiting Confirmation' && $wo->engineer_manager_id === null && $wo->assigned_to_engineer_at && (int) $wo->assigned_to_engineer_by_id === $admin->id);
    ok('the engineer is notified', DB::table('nova_notifications')->where('notifiable_id', $eng->user_id)->count() === $before + 1);

    $wo->update(['wo_status' => 'In Progress']);
    $run($wo->fresh(), $other); $wo->refresh();
    ok('changing the engineer mid-work keeps the stage', (int) $wo->engineer_id === $other->id && $wo->wo_status === 'In Progress');

    ok('admin sees and can run it', $action->authorizedToSee($req($admin)) && $action->authorizedToRun($req($admin), $wo));
    $em = User::whereHas('roles', fn ($q) => $q->where('name', 'engineer_manager'))->first();
    ok('engineer manager sees it too, an engineer does not', $action->authorizedToSee($req($em)) && ! $action->authorizedToSee($req($eng->user)));
    $wo->update(['wo_status' => 'Closed', 'closed_at' => now()]);
    ok('not offered on a closed order', ! $action->authorizedToRun($req($admin), $wo->fresh()));
    ok('fields build (' . count($action->fields(app(Laravel\Nova\Http\Requests\NovaRequest::class))) . ')', true);
} catch (Throwable $e) {
    say('EXCEPTION ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
}
ob_end_clean();
DB::rollBack();
