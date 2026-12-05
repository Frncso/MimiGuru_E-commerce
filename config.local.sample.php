<?php
// copy this to config.local.php and fill it in. DON'T commit config.local.php
// pick ONE of the 2 database blocks below and delete the other
return [
    'APP_ENV'  => 'local',
    // 'BASE_URL' => '/MimiGuru', // only if the auto detect gets it wrong

    // A) your own postgres on your laptop (docs/SETUP.md, option A)
    'DB_HOST'    => '127.0.0.1',
    'DB_PORT'    => '5432',
    'DB_NAME'    => 'mimiguru',
    'DB_USER'    => 'postgres',
    'DB_PASS'    => 'the password you picked when installing postgres',
    'DB_SSLMODE' => 'disable',

    // B) the shared supabase database (docs/SETUP.md, option B). Ezekiel sends these by DM
    // 'DB_HOST'    => 'aws-0-ap-southeast-1.pooler.supabase.com', // supabase -> Connect -> Session pooler
    // 'DB_PORT'    => '5432',
    // 'DB_NAME'    => 'postgres',
    // 'DB_USER'    => 'postgres.your-project-ref',
    // 'DB_PASS'    => 'your-database-password',
    // 'DB_SSLMODE' => 'require',

    // image uploads go to supabase storage either way
    'SUPABASE_URL'        => 'https://your-project-ref.supabase.co',
    'SUPABASE_SECRET_KEY' => 'your-service-role-or-secret-key',

    'STORE_QR_URL' => '',

    // 'SESSION_STORE' => 'database', // only to test vercel-style logins on your laptop, needs 11_states.sql
];
