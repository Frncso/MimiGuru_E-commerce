<?php
/**
 * App settings. Committed to Git, so it holds NO secrets.
 *
 * Values come from, in order:
 *   1. Environment variables (Render dashboard → Environment)
 *   2. config.local.php (your machine only, git-ignored; copy config.local.sample.php)
 *   3. The defaults below
 */
$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

$env = static function (string $key, $default = null) use ($local) {
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    return $local[$key] ?? $default;
};

return [
    'APP_ENV'  => $env('APP_ENV', 'local'),          // local | production
    'BASE_URL' => rtrim((string) $env('BASE_URL', ''), '/'), // '/MimiGuru' on XAMPP, '' on Render

    // Supabase Postgres via the Session Pooler (IPv4). Dashboard → Connect → Session pooler.
    'DB_HOST' => $env('DB_HOST', ''),
    'DB_PORT' => $env('DB_PORT', '5432'),
    'DB_NAME' => $env('DB_NAME', 'postgres'),
    'DB_USER' => $env('DB_USER', ''),                // looks like postgres.<project-ref>
    'DB_PASS' => $env('DB_PASS', ''),

    // Supabase Storage (product photos and payment QR images). Server-side only.
    'SUPABASE_URL'        => rtrim((string) $env('SUPABASE_URL', ''), '/'),
    'SUPABASE_SECRET_KEY' => $env('SUPABASE_SECRET_KEY', ''),

    // Open-amount GCash/Maya QR used when an order is not exactly one unit of one product.
    'STORE_QR_URL' => $env('STORE_QR_URL', ''),
];
