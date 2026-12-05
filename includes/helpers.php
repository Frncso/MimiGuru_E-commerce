<?php
// small helper functions used everywhere

// escape before printing, use this on everything you echo
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// builds links so they work on xampp (/MimiGuru) and on vercel/render (/)
function url(string $path = ''): string
{
    return config('BASE_URL') . '/' . ltrim($path, '/');
}

// full address with https://host in front, for link previews (facebook needs the whole url)
function site_url(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

// css/js links, the ?v= part stops the browser from using an old cached file
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = APP_ROOT . '/assets/' . $path;
    // on vercel every deploy has its own address, so that's the version (file dates there aren't reliable)
    $version = getenv('VERCEL_DEPLOYMENT_ID') ?: getenv('VERCEL_URL') ?: (is_file($file) ? filemtime($file) : 0);
    return url('assets/' . $path) . '?v=' . $version;
}

// only for paths inside our site, don't pass user input here
function redirect(string $path = ''): never
{
    header('Location: ' . url($path));
    exit;
}

function redirect_back(string $fallback = ''): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $host) {
        header('Location: ' . $referer);
        exit;
    }
    redirect($fallback);
}

// current path without the base folder, ex. 'products/5'
function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = config('BASE_URL');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return ltrim($uri, '/');
}

// for ?next= after login. blocks links to other sites
function safe_next(?string $next): string
{
    $next = trim((string) $next);
    if ($next === '' || preg_match('#^(/{2,}|\\\\|[a-z][a-z0-9+.-]*:)#i', $next)) {
        return '';
    }
    return ltrim($next, '/');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

// returns null if it's not a positive whole number
function int_param(string $key, string $source = 'GET'): ?int
{
    $bag = $source === 'POST' ? $_POST : $_GET;
    $value = filter_var($bag[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $value === false ? null : $value;
}

function money($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

// big numbers on the admin cards: no centavos (₱15,800)
function money_short($amount): string
{
    return '₱' . number_format((float) $amount);
}

function nice_date(?string $timestamp, string $format = 'M j, Y g:i A'): string
{
    return $timestamp ? date($format, strtotime($timestamp)) : '';
}

// flash messages, shown once on the next page
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// csrf: put csrf_field() inside every POST form, call verify_csrf() first thing when handling POST
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_post() || !is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419, 'Your session expired. Go back, reload the page, and try again.');
    }
}

// render('products/index', ['products' => $products]);
// the array keys become variables inside the view
function render(string $view, array $data = [], ?string $layout = 'layout'): void
{
    $viewFile = APP_ROOT . '/views/' . $view . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException("View not found: views/{$view}.php");
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    if ($layout === null) {
        echo $content;
        return;
    }
    $title = $data['title'] ?? 'MimiGuru Crafts';
    require APP_ROOT . '/views/' . $layout . '.php';
}

// for fetch() requests like the cart qty update
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function abort(int $code, string $message = ''): never
{
    $defaults = [
        403 => "You don't have access to this page.",
        404 => "We couldn't find that page.",
        419 => 'Your session expired. Reload the page and try again.',
    ];
    http_response_code($code);
    if (wants_json()) {
        json_response(['ok' => false, 'error' => $message ?: ($defaults[$code] ?? 'Error')], $code);
    }
    render('errors/error', ['code' => $code, 'message' => $message ?: ($defaults[$code] ?? 'Something went wrong.')]);
    exit;
}

// placeholder for functions we haven't written yet
function todo(string $what): never
{
    throw new LogicException("Not built yet: {$what}");
}

// the shop's payment QR. there's only 1 and it has no fixed amount, so the buyer types the total themselves
// and the owner checks each payment by hand
function store_qr_url(): string
{
    return config('STORE_QR_URL') ?: asset('img/payment/store-qr.png');
}
