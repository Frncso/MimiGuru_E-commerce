<?php
/**
 * One PDO connection to Supabase Postgres, opened on first use.
 *   $stmt = db()->prepare('SELECT * FROM products WHERE id = :id');
 *   $stmt->execute(['id' => $id]);
 *
 * Rules: always prepared statements with named placeholders. Never put a variable inside the SQL string.
 */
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
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
        config('DB_HOST'),
        config('DB_PORT'),
        config('DB_NAME')
    );

    $pdo = new PDO($dsn, config('DB_USER'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 10,
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");

    return $pdo;
}

/** Run a query and return all rows. */
function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Run a query and return the first row, or null. */
function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/** Run a query and return the first column of the first row. */
function db_value(string $sql, array $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

/** Run INSERT/UPDATE/DELETE; returns affected row count. */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Run $work inside a transaction. Rolls back if anything throws.
 *   $orderId = db_transaction(fn () => ...);
 */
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
