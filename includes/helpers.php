<?php
/** Small helpers every page uses. Owner: lead/back-end. */

/** Escape for HTML output. Use on EVERY value you print:  <?= e($product['name']) ?> */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** App URL that works both at /MimiGuru on XAMPP and at / on Render:  url('products/5') */
function url(string $path = ''): string
{
    return config('BASE_URL') . '/' . ltrim($path, '/');
}

/** Asset URL with a cache-busting version:  asset('css/app.css') */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = APP_ROOT . '/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . $path) . '?v=' . $version;
}

/** Redirect to an internal path and stop. Never pass user input that could be an outside URL. */
function redirect(string $path = ''): never
{
    header('Location: ' . url($path));
    exit;
}

/** Send the user back to the page they came from (same site only), or to $fallback. */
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

/** The current path relative to BASE_URL, e.g. 'products/5?x=1'. */
function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = config('BASE_URL');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return ltrim($uri, '/');
}

/** Accept a ?next= value only if it is a path on this site. Blocks open redirects. */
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

/** Trimmed POST value. */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Positive integer from GET/POST/route, or null. */
function int_param(string $key, string $source = 'GET'): ?int
{
    $bag = $source === 'POST' ? $_POST : $_GET;
    $value = filter_var($bag[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $value === false ? null : $value;
}

/** Peso amount:  money(1250) → ₱1,250.00 */
function money($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** Date/time for display:  nice_date($order['placed_at']) → Dec 3, 2026 2:15 PM */
function nice_date(?string $timestamp, string $format = 'M j, Y g:i A'): string
{
    return $timestamp ? date($format, strtotime($timestamp)) : '';
}

/* ---------- Flash messages (success / error / info), shown once by the layout ---------- */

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

/* ---------- CSRF: put csrf_field() in every POST form, call verify_csrf() first in every POST handler ---------- */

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

/* ---------- Views ---------- */

/**
 * Render views/{$view}.php inside a layout. Variables in $data become local variables in the view.
 *   render('products/index', ['products' => $products]);
 *   render('admin/inventory', [...], 'admin/layout');
 */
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

/** Send JSON (for fetch() calls, e.g. live cart totals) and stop. */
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

/** Stop with an error page: abort(404), abort(403), abort(419, 'message'). */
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

/** Marks a function that has a contract but no body yet. */
function todo(string $what): never
{
    throw new LogicException("Not built yet: {$what}");
}
