<?php
// where php keeps logins, flash messages and the guest cart
// SESSION_STORE=files (default, xampp/render): php's normal session files
// SESSION_STORE=database (vercel): the app_sessions table, because every request
// can run on a fresh vercel server that doesn't have the file from the last request

class DbSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        return (string) db_value('SELECT data FROM app_sessions WHERE id = :id', ['id' => $id]);
    }

    public function write(string $id, string $data): bool
    {
        db_exec(
            'INSERT INTO app_sessions (id, data, updated_at) VALUES (:id, :data, now())
             ON CONFLICT (id) DO UPDATE SET data = excluded.data, updated_at = now()',
            ['id' => $id, 'data' => $data]
        );
        return true;
    }

    public function destroy(string $id): bool
    {
        db_exec('DELETE FROM app_sessions WHERE id = :id', ['id' => $id]);
        return true;
    }

    // php calls this now and then to clear old logins
    public function gc(int $maxLifetime): int|false
    {
        return db_exec("DELETE FROM app_sessions WHERE updated_at < now() - make_interval(secs => :secs)", ['secs' => $maxLifetime]);
    }
}

function session_boot(bool $https): void
{
    if (config('SESSION_STORE') === 'database') {
        session_set_save_handler(new DbSessionHandler(), true);
        // logins last a week of not visiting, the cookie goes when the browser closes
        ini_set('session.gc_maxlifetime', (string) (7 * 86400));
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (config('BASE_URL') ?: '') . '/',
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_name('mimiguru_session');
    session_start();
}
