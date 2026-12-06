<?php
// Smoke test: every Nova resource (index / first row detail / update form / create form /
// actions / filters / cards) + dashboards + plain GET web routes, as one role.
// Read-only: only GET requests are sent. Reports anything that is not 200/403/404-by-design.
$root = $argv[1];
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Laravel\Nova\Nova;

function say($s) { fwrite(STDERR, $s . "\n"); }

$role = $argv[2];
$user = App\Models\User::whereHas('roles', fn ($q) => $q->where('name', $role))->where('user_status', 1)->orderBy('id')->first();
if (! $user) { say("no active user with role {$role}"); exit; }

$get = function (string $path) use ($app, $kernel, $user) {
    $request = Request::create($path, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser($user);
    auth()->shouldUse('web');
    try {
        $level = ob_get_level();
        ob_start();
        $response = $kernel->handle($request);
        if ($response instanceof Symfony\Component\HttpFoundation\StreamedResponse) {
            $response->sendContent();
        }
        $streamed = '';
        while (ob_get_level() > $level) { $streamed = ob_get_clean() . $streamed; }
        $body = $response instanceof Symfony\Component\HttpFoundation\BinaryFileResponse ? '' : (string) $response->getContent();
        $json = json_decode($body, true);
        return [$response->getStatusCode(), $json, $json['message'] ?? ''];
    } catch (Throwable $e) {
        while (ob_get_level() > 1) { ob_end_clean(); }
        return [599, null, get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()];
    }
};

ob_start();
// Boot Nova's resources/dashboards the way a real request does.
$get('/nova-api/dashboards/main');

$stats = ['ok' => 0, 'denied' => 0, 'bad' => 0];
$problems = [];
$note = function (string $path, int $status, string $message) use (&$stats, &$problems) {
    if ($status === 200) { $stats['ok']++; return; }
    if (in_array($status, [401, 403], true)) { $stats['denied']++; return; }
    $stats['bad']++;
    $problems[] = str_pad((string) $status, 4) . $path . ($message ? '  ::  ' . mb_substr($message, 0, 220) : '');
};

$logFile = storage_path('logs/laravel.log');
$logSizeBefore = is_file($logFile) ? filesize($logFile) : 0;

foreach (Nova::$resources as $resource) {
    $key = $resource::uriKey();
    [$status, $json, $msg] = $get("/nova-api/{$key}?perPage=25");
    $note("/nova-api/{$key}", $status, $msg);
    if ($status !== 200) {
        continue; // not visible to this role (or broken — already noted)
    }

    foreach (['actions', 'filters', 'cards', 'lenses'] as $part) {
        [$s, , $m] = $get("/nova-api/{$key}/{$part}");
        $note("/nova-api/{$key}/{$part}", $s, $m);
    }

    [$s, , $m] = $get("/nova-api/{$key}/creation-fields?editing=true&editMode=create");
    $note("/nova-api/{$key}/creation-fields", $s, $m);

    // first, middle and last row of the first page: detail + edit form
    $rows = $json['resources'] ?? [];
    $picks = array_unique(array_filter([0, intdiv(count($rows), 2), count($rows) - 1], fn ($i) => $i >= 0 && isset($rows[$i])));
    foreach ($picks as $i) {
        $id = $rows[$i]['id']['value'] ?? null;
        if ($id === null) { continue; }
        [$s, , $m] = $get("/nova-api/{$key}/{$id}");
        $note("/nova-api/{$key}/{$id}", $s, $m);
        [$s, , $m] = $get("/nova-api/{$key}/{$id}/update-fields?editing=true&editMode=update");
        $note("/nova-api/{$key}/{$id}/update-fields", $s, $m);
        [$s, , $m] = $get("/nova-api/{$key}/actions?resourceId={$id}&resources={$id}&display=detail");
        $note("/nova-api/{$key}/actions?resourceId={$id}", $s, $m);
    }
}

// dashboards (page + cards)
foreach (['main', 'warehouse-supply-dashboard', 'sparepart-dashboard', 'subcontract-dashboard', 'warranty-dashboard', 'forensic-lab-dashboard', 'admin-site-dashboard'] as $dash) {
    [$s, , $m] = $get("/nova-api/dashboards/{$dash}");
    if ($s !== 404) { $note("/nova-api/dashboards/{$dash}", $s, $m); }
    [$s, , $m] = $get("/nova-api/dashboards/cards/{$dash}");
    if ($s !== 404) { $note("/nova-api/dashboards/cards/{$dash}", $s, $m); }
}

// plain web GET routes without parameters (reports, exports, pages)
foreach (app('router')->getRoutes() as $route) {
    $uri = $route->uri();
    if (! in_array('GET', $route->methods(), true) || str_contains($uri, '{')
        || preg_match('#^(nova|nova-api|nova-vendor|_ignition|sanctum|up|storage|livewire|logout|api)(/|$)#', $uri)
        || str_contains($uri, 'logout')) {
        continue;
    }
    [$s, , $m] = $get('/' . ltrim($uri, '/'));
    if (in_array($s, [301, 302], true)) { $stats['ok']++; continue; }
    $note('/' . ltrim($uri, '/'), $s, $m);
}
while (ob_get_level() > 0) { ob_end_clean(); }

clearstatcache();
$newLog = is_file($logFile) ? (string) file_get_contents($logFile, false, null, $logSizeBefore) : '';
preg_match_all('/^\[[^\]]+\] \w+\.(ERROR|CRITICAL|EMERGENCY): (.{0,260})/m', $newLog, $logged);

say("== {$role} (#{$user->id} {$user->name}): {$stats['ok']} ok, {$stats['denied']} denied by permission, {$stats['bad']} problem(s)");
foreach ($problems as $p) { say('   ' . $p); }
foreach (array_unique($logged[2] ?? []) as $line) { say('   LOG  ' . $line); }
