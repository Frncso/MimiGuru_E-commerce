<?php
/**
 * addresses table (the address book). Owner: database developer.
 * Every function takes $userId so one user can never read or change another user's address.
 *
 * Row: id, user_id, label, recipient_name, phone, street, barangay, city, province, postal_code, is_default
 */

/** @return array default address first, then newest */
function addresses_for_user(int $userId): array
{
    todo('addresses_for_user (DB)');
}

function address_find(int $id, int $userId): ?array
{
    todo('address_find (DB)');
}

/**
 * Insert when $id is null, otherwise update (only if it belongs to $userId).
 * If is_default is true, clear is_default on the user's other addresses.
 * @return int the address id
 */
function address_save(int $userId, array $data, ?int $id = null): int
{
    todo('address_save (DB)');
}

function address_delete(int $id, int $userId): void
{
    todo('address_delete (DB)');
}

/** One line for order snapshots and display: "Unit 2, 12 Mabini St, Brgy San Roque, Marikina, Metro Manila 1800" */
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
