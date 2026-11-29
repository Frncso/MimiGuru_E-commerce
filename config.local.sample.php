<?php
// copy this to config.local.php and fill it in. DON'T commit config.local.php
return [
    'APP_ENV'  => 'local',
    // 'BASE_URL' => '/MimiGuru', // only if the auto detect gets it wrong

    'DB_HOST' => 'aws-0-ap-southeast-1.pooler.supabase.com', // supabase -> Connect -> Session pooler
    'DB_PORT' => '5432',
    'DB_NAME' => 'postgres',
    'DB_USER' => 'postgres.your-project-ref',
    'DB_PASS' => 'your-database-password',

    'SUPABASE_URL'        => 'https://your-project-ref.supabase.co',
    'SUPABASE_SECRET_KEY' => 'your-service-role-or-secret-key',

    'STORE_QR_URL' => '',
];
