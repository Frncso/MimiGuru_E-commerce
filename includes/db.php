<?php
// database connection (supabase postgres)
// ALWAYS use prepared statements, never put variables directly in the sql string
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('The pdo_pgsql PHP extension is not enabled. See docs/SETUP.md, step 2.');
    }
    if (config('DB_HOST') === '' || config('DB_USER') === '') {
        throw new RuntimeException('Database settings are missing. Copy config.local.sample.php to config.local.php and fill it in.');
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        config('DB_HOST'),
        config('DB_PORT'),
        config('DB_NAME'),
        config('DB_SSLMODE')
    );

    $pdo = new PDO($dsn, config('DB_USER'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 10,
    ]);
    // supabase is in UTC by default, we want PH time for the sales report
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");

    return $pdo;
}

// all rows
function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// first row or null
function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

// single value, ex. a count or a new id from RETURNING id
function db_value(string $sql, array $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

// insert/update/delete, returns how many rows changed
function db_exec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

// if anything inside throws, everything gets rolled back
function db_transaction(callable $work)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// our sql functions raise errors with codes MG001-MG004 and a message that's already readable
// returns that message, or null if it's some other error (then let it throw)
function db_user_error(Throwable $e): ?string
{
    if (!$e instanceof PDOException || !str_starts_with((string) ($e->errorInfo[0] ?? ''), 'MG')) {
        return null;
    }
    // errorInfo[2] looks like "ERROR:  Only 2 left.\nDETAIL: ..."
    $text = (string) ($e->errorInfo[2] ?? $e->getMessage());
    $text = preg_replace('/^ERROR:\s*/', '', strtok($text, "\n"));
    return trim($text);
}
