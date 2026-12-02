<?php
// address book
// every function needs $userId so users can't see or edit someone else's address
//
// row: id, user_id, label, recipient_name, phone, street, barangay, city, province, postal_code, is_default

// default address first, then newest
function addresses_for_user(int $userId): array
{
    return db_all('SELECT * FROM addresses WHERE user_id = :user ORDER BY is_default DESC, created_at DESC, id DESC',
        ['user' => $userId]);
}

function address_find(int $id, int $userId): ?array
{
    return db_one('SELECT * FROM addresses WHERE id = :id AND user_id = :user', ['id' => $id, 'user' => $userId]);
}

// $id null = insert, else update (only if it's theirs)
// if is_default is true, unset is_default on their other addresses -> select address_save(...)
function address_save(int $userId, array $data, ?int $id = null): int
{
    return (int) db_value(
        'SELECT address_save(:user, :id, :label, :recipient_name, :phone, :street, :barangay, :city, :province, :postal_code, :is_default)',
        [
            'user'           => $userId,
            'id'             => $id,
            'label'          => (string) ($data['label'] ?? ''),
            'recipient_name' => (string) $data['recipient_name'],
            'phone'          => (string) $data['phone'],
            'street'         => (string) $data['street'],
            'barangay'       => (string) $data['barangay'],
            'city'           => (string) $data['city'],
            'province'       => (string) $data['province'],
            'postal_code'    => (string) ($data['postal_code'] ?? ''),
            'is_default'     => !empty($data['is_default']) ? 'true' : 'false',
        ]
    );
}

function address_delete(int $id, int $userId): void
{
    db_exec('SELECT address_delete(:id, :user)', ['id' => $id, 'user' => $userId]);
}

// one line version, gets copied into the order
function address_to_text(array $address): string
{
    $parts = array_filter([
        $address['street'] ?? '',
        isset($address['barangay']) && $address['barangay'] !== '' ? 'Brgy ' . $address['barangay'] : '',
        $address['city'] ?? '',
        trim(($address['province'] ?? '') . ' ' . ($address['postal_code'] ?? '')),
    ]);
    return implode(', ', $parts);
}
