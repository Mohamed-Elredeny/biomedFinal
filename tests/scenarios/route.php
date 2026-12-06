<?php
// Central-Lab routing + department-manager scoping, in a rolled-back transaction.
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Workorder;
use App\Support\WorkorderRouting;
use Illuminate\Support\Facades\DB;

function say($s) { fwrite(STDERR, $s . "\n"); }
function ok($label, $cond) { say(($cond ? 'PASS' : 'FAIL') . '  ' . $label); }

function grant(int $userId, array $types, array $subtypes = []) {
    DB::table('user_workorder_access')->where('user_id', $userId)->delete();
    foreach (User::WORKORDER_TYPES as $type) {
        DB::table('user_workorder_access')->insert([
            'user_id' => $userId, 'workorder_type' => $type,
            'can_view' => in_array($type, $types), 'can_approve' => in_array($type, $types),
            'supply_subtypes' => $type === 'Supply' ? json_encode($subtypes ?: User::ALL_SUPPLY_TYPES) : null,
            'ink_types' => $type === 'Supply' ? json_encode(User::ALL_INK_TYPES) : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}

function ids($app, $kernel, $user, $path) {
    $request = Illuminate\Http\Request::create($path, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser($user);
    auth()->shouldUse('web');
    $json = json_decode((string) $kernel->handle($request)->getContent(), true);
    return array_map(fn ($r) => $r['id']['value'], $json['resources'] ?? []);
}

DB::beginTransaction();
ob_start();
try {
    // Three engineer managers, all moved to the lab for the test:
    // 54 "Shoebb" = spares/Corrective · 55 "Yunus" = gas + other · 67 "Adnan" = IT + ink
    User::whereIn('id', [54, 55, 67])->update(['site_id' => 5]);
    grant(54, ['Corrective', 'PPM']);
    grant(55, ['Supply'], ['gas', 'other']);
    grant(67, ['Services', 'Supply'], ['ink']);

    $requester = User::find(26); // chemistry user at the lab
    $make = fn (array $attrs) => (new Workorder(array_merge(['user_id' => $requester->id], $attrs)))->setRelation('user', $requester)->setRelation('equipment', null);

    $cases = [
        'Corrective → 54' => [$make(['type' => 'Corrective']), 54],
        'gas → 55'        => [$make(['type' => 'Supply', 'supply_type' => 'gas']), 55],
        'other → 55'      => [$make(['type' => 'Supply', 'supply_type' => 'other']), 55],
        'ink → 67'        => [$make(['type' => 'Supply', 'supply_type' => 'ink', 'ink_type' => 'office']), 67],
        'Services → 67'   => [$make(['type' => 'Services']), 67],
    ];
    foreach ($cases as $label => [$wo, $expected]) {
        $got = WorkorderRouting::engineerManagerFor($wo);
        ok("routing {$label} (got #" . ($got?->id ?? 'null') . ')', $got?->id === $expected);
    }

    // consumable is granted to nobody → falls back rather than dead-ending
    $got = WorkorderRouting::engineerManagerFor($make(['type' => 'Supply', 'supply_type' => 'consumable']));
    ok('ungranted sub-type still lands on someone (#' . ($got?->id ?? 'null') . ')', $got !== null);

    // real approval path: a pending central-lab gas order approved by the chemistry manager
    $manager = User::find(42);
    $gasWo = Workorder::create(['type' => 'Supply', 'supply_type' => 'gas', 'user_id' => 26, 'complain' => 'test', 'priority' => 'Normal']);
    $gasWo->refresh();
    auth()->login($manager);
    ok('chemistry manager may approve chemistry request', $gasWo->isInDepartmentOf($manager));
    ok('toxicology manager may NOT approve it', ! $gasWo->isInDepartmentOf(User::find(60)));
    WorkorderRouting::assignAfterManagerApproval($gasWo, $manager);
    ok('approved gas request goes to the gas engineer manager (#' . $gasWo->engineer_manager_id . ')', (int) $gasWo->engineer_manager_id === 55);
    $gasWo->approval_status = 'Manager Approved';
    $gasWo->approved_at_manager = now();
    $gasWo->save();

    // each engineer manager's list shows only his kind
    ok('gas EM (#55) sees it in his supply list', in_array($gasWo->id, ids($app, $kernel, User::find(55), '/nova-api/supply-workorders?perPage=100')));
    ok('ink/IT EM (#67) does not', ! in_array($gasWo->id, ids($app, $kernel, User::find(67), '/nova-api/supply-workorders?perPage=100')));
    ok('spares EM (#54) does not', ! in_array($gasWo->id, ids($app, $kernel, User::find(54), '/nova-api/supply-workorders?perPage=100')));

    // department managers: chemistry sees it, toxicology does not
    ok('chemistry manager lists it', in_array($gasWo->id, ids($app, $kernel, User::find(42), '/nova-api/supply-workorders?perPage=100')));
    ok('toxicology manager does not', ! in_array($gasWo->id, ids($app, $kernel, User::find(60), '/nova-api/supply-workorders?perPage=100')));

    // a corrective order on a SHARED lab device raised by toxicology: only toxicology's manager
    $shared = App\Models\Equipment::where('is_central_lab', true)->whereNull('lab_specialty')->first();
    if ($shared) {
        $cor = Workorder::create(['type' => 'Corrective', 'user_id' => 59, 'equipment_id' => $shared->id, 'complain' => 'test', 'priority' => 'Normal']);
        $corIds42 = ids($app, $kernel, User::find(42), '/nova-api/corrective-workorders?perPage=100');
        $corIds60 = ids($app, $kernel, User::find(60), '/nova-api/corrective-workorders?perPage=100');
        ok('shared-device request reaches its own department manager', in_array($cor->id, $corIds60));
        ok('…and not the other departments\' managers', ! in_array($cor->id, $corIds42));
    } else {
        say('SKIP  no shared central-lab device in this database');
    }

    // a support-department manager (no lab section) sees only his department
    $support = User::find(64);
    $support->specialty = 'الشؤون الإدارية';
    $support->save();
    $supIds = ids($app, $kernel, User::find(64), '/nova-api/supply-workorders?perPage=100');
    $foreign = Workorder::whereIn('id', $supIds)->with('user:id,specialty')->get()->filter(fn ($w) => $w->user?->specialty !== 'الشؤون الإدارية')->count();
    ok('support-department manager sees no other department\'s requests (' . count($supIds) . ' rows, ' . $foreign . ' foreign)', $foreign === 0);
} catch (Throwable $e) {
    say('EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
    ob_end_clean();
    DB::rollBack();
}
