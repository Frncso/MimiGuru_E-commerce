<?php
/**
 * users table. Owner: database developer.
 * Finished as the reference example: copy this style for the other repo files.
 *   - one function per question the app asks
 *   - named placeholders only
 *   - return arrays (rows) or scalars, never PDOStatement
 */

function users_find(int $id): ?array
{
    return db_one('SELECT * FROM users WHERE id = :id', ['id' => $id]);
}

function users_find_by_username(string $username): ?array
{
    return db_one('SELECT * FROM users WHERE lower(username) = lower(:username)', ['username' => $username]);
}

function users_username_taken(string $username, ?int $exceptId = null): bool
{
    return (bool) db_value(
        'SELECT EXISTS (SELECT 1 FROM users WHERE lower(username) = lower(:username) AND id <> :except)',
        ['username' => $username, 'except' => $exceptId ?? 0]
    );
}

function users_email_taken(string $email, ?int $exceptId = null): bool
{
    return (bool) db_value(
        'SELECT EXISTS (SELECT 1 FROM users WHERE lower(email) = lower(:email) AND id <> :except)',
        ['email' => $email, 'except' => $exceptId ?? 0]
    );
}

/**
 * @param array $data username, first_name, last_name, email, contact_number, password_hash
 * @return int new user id
 */
function users_create(array $data): int
{
    return (int) db_value(
        'INSERT INTO users (username, first_name, last_name, email, contact_number, password_hash)
         VALUES (:username, :first_name, :last_name, lower(:email), :contact_number, :password_hash)
         RETURNING id',
        [
            'username'       => $data['username'],
            'first_name'     => $data['first_name'],
            'last_name'      => $data['last_name'],
            'email'          => $data['email'],
            'contact_number' => $data['contact_number'],
            'password_hash'  => $data['password_hash'],
        ]
    );
}

/** Profile page. @param array $data first_name, last_name, email, contact_number */
function users_update_profile(int $id, array $data): void
{
    todo('users_update_profile (DB)');
}

/* ---------- Admin: Customers page ---------- */

/**
 * @return array rows: id, username, first_name, last_name, email, contact_number, is_active,
 *               created_at, order_count, total_spent (completed orders only)
 */
function customers_list(): array
{
    todo('customers_list (DB)');
}

function customer_set_active(int $id, bool $active): void
{
    todo('customer_set_active (DB)');
}
