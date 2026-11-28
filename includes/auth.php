<?php
/**
 * Login state and page guards. Owner: lead/back-end.
 *
 * Top of every customer-only page:   $user = require_login();
 * Top of every admin page/action:    $admin = require_admin();
 */

/** The logged-in user's row, or null for guests. Logs out deactivated accounts. */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $row = users_find((int) $id);
    if (!$row || !$row['is_active']) {
        logout_user();
        return null;
    }
    return $user = $row;
}

/** Same as current_user() but never throws. For the layout, so an error page can still render. */
function nav_user(): ?array
{
    try {
        return current_user();
    } catch (Throwable $e) {
        return null;
    }
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Guests are sent to login and brought back afterwards. */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (wants_json()) {
            json_response(['ok' => false, 'error' => 'Please log in first.', 'login' => url('login')], 401);
        }
        flash('info', 'Please log in to continue.');
        redirect('login?next=' . urlencode(current_path()));
    }
    return $user;
}

/** Guests go to login; logged-in customers get 403. Checked on the server, every request. */
function require_admin(): array
{
    $user = require_login();
    if (!is_admin($user)) {
        abort(403);
    }
    return $user;
}

/** Login and register pages: send already-logged-in users away. */
function redirect_if_logged_in(): void
{
    $user = current_user();
    if ($user !== null) {
        redirect(is_admin($user) ? 'admin/' : '');
    }
}
