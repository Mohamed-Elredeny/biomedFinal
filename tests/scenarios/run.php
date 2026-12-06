<?php
/**
 * Scenario checks for the workflow and inventory rules.
 *
 *   php tests/scenarios/run.php            run every scenario
 *   php tests/scenarios/run.php earmark    run one (file name without .php)
 *   php tests/scenarios/crawl.php . admin  open every screen as a role (read-only)
 *
 * Each scenario runs against the configured database inside a transaction it
 * rolls back, so nothing is left behind — but it needs real data to work on
 * (roles, sites, equipment, the seeded stock catalogue). Run it on a
 * development copy, not on production.
 */
$root = dirname(__DIR__, 2);
$only = $argv[1] ?? null;
$php = PHP_BINARY;

$files = array_filter(glob(__DIR__ . '/*.php'), fn ($file) => ! in_array(basename($file), ['run.php', 'crawl.php'], true));
sort($files);

$passed = 0;
$failed = [];

foreach ($files as $file) {
    $name = basename($file, '.php');
    if ($only && $only !== $name) {
        continue;
    }

    $output = [];
    exec(escapeshellarg($php) . ' ' . escapeshellarg($file) . ' ' . escapeshellarg($root) . ' 2>&1', $output);

    $ok = count(array_filter($output, fn ($line) => str_starts_with($line, 'PASS')));
    $bad = array_values(array_filter($output, fn ($line) => preg_match('/^(FAIL|EXC|EXCEPTION|PHP Fatal|Fatal)/', $line)));

    $passed += $ok;
    echo str_pad($name, 14) . ' pass=' . $ok . ' fail=' . count($bad) . PHP_EOL;
    foreach ($bad as $line) {
        echo '    ' . $line . PHP_EOL;
        $failed[] = $name . ': ' . $line;
    }
    if ($ok === 0 && ! $bad) {
        echo '    (no checks ran)' . PHP_EOL;
        $failed[] = $name . ': no checks ran';
    }
}

echo PHP_EOL . $passed . ' passed, ' . count($failed) . ' failed' . PHP_EOL;
exit($failed ? 1 : 0);
