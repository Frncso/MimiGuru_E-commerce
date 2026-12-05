<?php
// wrong-password tracking for login.php (table from sql/12_login_attempts.sql)
// 5 wrong tries for the same username from the same place = wait 15 minutes
// 20 wrong tries from one place for any usernames = same wait (someone trying lots of accounts)
// it goes by username + ip on purpose, so a stranger can't lock the owner out from somewhere else

const LOGIN_MAX_PER_USER = 5;
const LOGIN_MAX_PER_IP   = 20;
const LOGIN_LOCK_MINUTES = 15;

// the visitor's ip. on vercel the real one is in x-real-ip (vercel sets it, people can't fake it there)
function client_ip(): string
{
    if (getenv('VERCEL') === '1' && !empty($_SERVER['HTTP_X_REAL_IP'])) {
        return substr((string) $_SERVER['HTTP_X_REAL_IP'], 0, 64);
    }
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 64);
}

function login_is_locked(string $username, string $ip): bool
{
    $row = db_one(
        "SELECT count(*) FILTER (WHERE lower(username) = lower(:username)) AS for_user, count(*) AS for_ip
         FROM login_attempts
         WHERE ip = :ip AND attempted_at > now() - make_interval(mins => :mins)",
        ['username' => $username, 'ip' => $ip, 'mins' => LOGIN_LOCK_MINUTES]
    );
    return (int) $row['for_user'] >= LOGIN_MAX_PER_USER || (int) $row['for_ip'] >= LOGIN_MAX_PER_IP;
}

function login_record_failure(string $username, string $ip): void
{
    db_exec(
        'INSERT INTO login_attempts (username, ip) VALUES (:username, :ip)',
        ['username' => mb_substr($username, 0, 30), 'ip' => $ip]
    );
    // old rows aren't needed anymore
    db_exec("DELETE FROM login_attempts WHERE attempted_at < now() - interval '1 day'");
}

function login_clear_failures(string $username, string $ip): void
{
    db_exec(
        'DELETE FROM login_attempts WHERE lower(username) = lower(:username) AND ip = :ip',
        ['username' => $username, 'ip' => $ip]
    );
}
