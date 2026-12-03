<?php
// users table
// this file is already done, copy this style for the other repo files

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

// $data: username, first_name, last_name, email, contact_number, password_hash
// returns the new id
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

// profile page. $data: first_name, last_name, email, contact_number
function users_update_profile(int $id, array $data): void
{
    db_exec(
        'UPDATE users SET first_name = :first_name, last_name = :last_name, email = lower(:email), contact_number = :contact_number
          WHERE id = :id',
        [
            'id'             => $id,
            'first_name'     => $data['first_name'],
            'last_name'      => $data['last_name'],
            'email'          => $data['email'],
            'contact_number' => $data['contact_number'],
        ]
    );
}

// admin customers page
// rows: id, username, first_name, last_name, email, contact_number, is_active, created_at,
//       order_count, total_spent (completed orders only)
function customers_list(): array
{
    return db_all('SELECT * FROM v_customers ORDER BY created_at DESC, id DESC');
}

function customer_set_active(int $id, bool $active): void
{
    db_exec('SELECT customer_set_active(:id, :active)', ['id' => $id, 'active' => $active ? 'true' : 'false']);
}

// manage password tab on the profile page
function users_update_password(int $id, string $passwordHash): void
{
    db_exec('UPDATE users SET password_hash = :hash WHERE id = :id', ['id' => $id, 'hash' => $passwordHash]);
}
