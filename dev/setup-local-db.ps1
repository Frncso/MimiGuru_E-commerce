# one command local database setup (docs/SETUP.md, option A)
# run it from the repo folder in PowerShell:
#   powershell -ExecutionPolicy Bypass -File dev\setup-local-db.ps1
#
# what it does:
#   1. finds psql (PostgreSQL 17 has to be installed already, see docs/SETUP.md)
#   2. asks for your postgres password (the one from the installer)
#   3. makes the "mimiguru" database if it's not there yet
#   4. loads sql/local_setup.sql (tables, functions, demo + test data). this WIPES your local data
#   5. writes config.local.php for you if you don't have one yet (it's git-ignored, never commit it)
#
# run it again any time to reset your local database to fresh test data

$ErrorActionPreference = 'Stop'
$repo = Split-Path -Parent $PSScriptRoot
Set-Location $repo

# 1. psql
$psql = (Get-Command psql -ErrorAction SilentlyContinue).Source
if (-not $psql) {
    $guess = Get-ChildItem 'C:\Program Files\PostgreSQL\*\bin\psql.exe' -ErrorAction SilentlyContinue |
        Sort-Object FullName -Descending | Select-Object -First 1
    if ($guess) { $psql = $guess.FullName }
}
if (-not $psql) {
    Write-Host 'PostgreSQL is not installed (no psql found). Install PostgreSQL 17 first, see docs/SETUP.md step 3A.' -ForegroundColor Red
    exit 1
}
$bin = Split-Path -Parent $psql
Write-Host "Using $psql"

# 2. password, only kept in this window
$secure = Read-Host 'Your postgres password (from the installer)' -AsSecureString
$env:PGPASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure))
$env:PGHOST = '127.0.0.1'
$env:PGUSER = 'postgres'

& $psql -d postgres -tAc 'select 1' | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Host "Can't log in to Postgres. Check the password, and that the postgresql-x64-17 service is running." -ForegroundColor Red
    exit 1
}

# 3. database
$exists = & $psql -d postgres -tAc "select 1 from pg_database where datname = 'mimiguru'"
if ($exists -ne '1') {
    & (Join-Path $bin 'createdb.exe') mimiguru
    Write-Host 'Made the mimiguru database.'
}

# 4. load everything
& $psql -d mimiguru -v ON_ERROR_STOP=1 -q -f sql/local_setup.sql
if ($LASTEXITCODE -ne 0) {
    Write-Host 'Loading the SQL failed, read the ERROR line above.' -ForegroundColor Red
    exit 1
}

# 5. config.local.php
$config = Join-Path $repo 'config.local.php'
if (Test-Path $config) {
    Write-Host 'config.local.php already exists, left it alone. Make sure block A (local) is the one in use.'
} else {
    $escaped = $env:PGPASSWORD.Replace('\', '\\').Replace("'", "\'")
    $php = @"
<?php
// made by dev/setup-local-db.ps1. DON'T commit this file
return [
    'APP_ENV'    => 'local',

    // your own postgres (docs/SETUP.md, option A)
    'DB_HOST'    => '127.0.0.1',
    'DB_PORT'    => '5432',
    'DB_NAME'    => 'mimiguru',
    'DB_USER'    => 'postgres',
    'DB_PASS'    => '$escaped',
    'DB_SSLMODE' => 'disable',

    // image uploads, ask Ezekiel by DM if you need them
    'SUPABASE_URL'        => '',
    'SUPABASE_SECRET_KEY' => '',
    'STORE_QR_URL'        => '',
];
"@
    [IO.File]::WriteAllText($config, $php, (New-Object Text.UTF8Encoding $false))
    Write-Host 'Wrote config.local.php.'
}

Remove-Item Env:PGPASSWORD
Write-Host ''
Write-Host 'Done! Start Apache in XAMPP and open http://localhost/MimiGuru/' -ForegroundColor Green
Write-Host 'Log in as demo_buyer / Buyer#Mimi2026 (has an order in every status), or owner / Owner#Mimi2026 for admin.'
