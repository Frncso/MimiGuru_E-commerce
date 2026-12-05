<?php
// settings. this file is on github so NO passwords here
// vercel: set them in Project -> Settings -> Environment Variables
// local: copy config.local.sample.php to config.local.php (that file is ignored by git)
$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

$env = static function (string $key, $default = null) use ($local) {
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    return $local[$key] ?? $default;
};

return [
    'APP_ENV'  => $env('APP_ENV', 'local'),          // local or production
    'BASE_URL' => $env('BASE_URL', null),            // leave empty, bootstrap.php figures it out

    // supabase -> Connect -> Session pooler (not the direct one)
    'DB_HOST' => $env('DB_HOST', ''),
    'DB_PORT' => $env('DB_PORT', '5432'),
    'DB_NAME' => $env('DB_NAME', 'postgres'),
    'DB_USER' => $env('DB_USER', ''),                // postgres.<project-ref>
    'DB_PASS' => $env('DB_PASS', ''),
    'DB_SSLMODE' => $env('DB_SSLMODE', 'require'),   // supabase needs require, your own local postgres uses disable

    // files = php's normal session files (xampp), database = app_sessions table (vercel, see includes/session.php)
    'SESSION_STORE' => $env('SESSION_STORE', 'files'),

    // for image uploads. keep the secret key on the server only
    'SUPABASE_URL'        => rtrim((string) $env('SUPABASE_URL', ''), '/'),
    'SUPABASE_SECRET_KEY' => $env('SUPABASE_SECRET_KEY', ''),

    // the shop's InstaPay QR (works with GCash, Maya and most bank apps). the buyer types the amount.
    // empty = use assets/img/payment/store-qr.png (the cropped one, no owner name on it)
    'STORE_QR_URL' => $env('STORE_QR_URL', ''),

    // shown on checkout when the buyer picks Pickup. sample until the owner gives the real one
    'PICKUP_ADDRESS' => $env('PICKUP_ADDRESS', 'MimiGuru Crafts, 123 Anywhere Street, Anytown City (sample)'),

    // the shop's pages (from the MIMIGURU tab). public links, ok to be on github
    // footer shows these, and reviews go to the facebook page
    'SOCIALS' => [
        'Facebook'  => 'https://www.facebook.com/share/18S4sE4muv/',
        'Instagram' => 'https://www.instagram.com/mimiguru.crafts',
        'TikTok'    => 'https://www.tiktok.com/@mimigurucrafts',
        'RaketPH'   => 'https://raket.ph/mimigurucrafts',
    ],
];
