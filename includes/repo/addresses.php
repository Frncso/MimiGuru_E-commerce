<?php
// address book
// every function needs $userId so users can't see or edit someone else's address
//
// row: id, user_id, label, recipient_name, phone, street, barangay, city, province, postal_code, is_default

// default address first, then newest
function addresses_for_user(int $userId): array
{
    todo('addresses_for_user (DB)');
}

function address_find(int $id, int $userId): ?array
{
    todo('address_find (DB)');
}

// $id null = insert, else update (only if it's theirs)
// if is_default is true, unset is_default on their other addresses -> select address_save(...)
function address_save(int $userId, array $data, ?int $id = null): int
{
    todo('address_save (DB)');
}

function address_delete(int $id, int $userId): void
{
    todo('address_delete (DB)');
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
