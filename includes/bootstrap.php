<?php
// include this at the top of every page
// from admin/ or actions/ use: require __DIR__ . '/../includes/bootstrap.php';
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['app_config'] = require APP_ROOT . '/config.php';

function config(string $key, $default = null)
{
    return $GLOBALS['app_config'][$key] ?? $default;
}

// which folder the site is in, ex. '/MimiGuru' on xampp, '' on render
// compares the project folder with apache's htdocs folder
function detect_base_url(): string
{
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = realpath(APP_ROOT);
    if (!$docRoot || !$appRoot) {
        return '';
    }
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRoot = str_replace('\\', '/', $appRoot);
    if (stripos($appRoot, $docRoot) !== 0) {
        return '';
    }
    return rtrim(substr($appRoot, strlen($docRoot)), '/');
}

$baseUrl = $GLOBALS['app_config']['BASE_URL'];
$GLOBALS['app_config']['BASE_URL'] = ($baseUrl === null || $baseUrl === '') ? detect_base_url() : rtrim($baseUrl, '/');

function is_local(): bool
{
    return config('APP_ENV') === 'local';
}

error_reporting(E_ALL);
ini_set('display_errors', is_local() ? '1' : '0');
date_default_timezone_set('Asia/Manila');

// render runs behind https so we check the forwarded header too
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => (config('BASE_URL') ?: '') . '/',
    'httponly' => true,
    'secure'   => $https,
    'samesite' => 'Lax',
]);
session_name('mimiguru_session');
session_start();

require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/validation.php';
require APP_ROOT . '/includes/db.php';
require APP_ROOT . '/includes/order_status.php';
require APP_ROOT . '/includes/storage.php';

// all the sql functions
foreach (glob(APP_ROOT . '/includes/repo/*.php') as $repoFile) {
    require $repoFile;
}

require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/cart.php';

// show a proper error page instead of a white screen
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $message = is_local()
        ? get_class($e) . ': ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine()
        : 'Something went wrong on our side. Please try again in a moment.';
    render('errors/error', ['code' => 500, 'message' => $message]);
});
