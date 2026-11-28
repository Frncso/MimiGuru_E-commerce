<?php
/**
 * /health.php  — deployment check. Open it right after every deploy.
 * Shows whether PHP can reach Supabase. Prints no secrets.
 */
require __DIR__ . '/includes/bootstrap.php';

$checks = [
    'php'        => PHP_VERSION,
    'pdo_pgsql'  => extension_loaded('pdo_pgsql'),
    'curl'       => extension_loaded('curl'),
    'database'   => 'not tested',
    'tables'     => null,
    'storage'    => config('SUPABASE_URL') !== '' && config('SUPABASE_SECRET_KEY') !== '' ? 'configured' : 'missing settings',
];

$started = microtime(true);
try {
    db_value('SELECT 1');
    $checks['database'] = 'ok (' . round((microtime(true) - $started) * 1000) . ' ms)';
    $checks['tables'] = (int) db_value("SELECT count(*) FROM information_schema.tables WHERE table_schema = 'public'");
} catch (Throwable $e) {
    $checks['database'] = 'FAILED: ' . (is_local() ? $e->getMessage() : get_class($e) . ' (set APP_ENV=local to see details)');
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
