<?php
// /admin/customers: every customer with how much they ordered, plus deactivate / activate
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$customers = customers_list();
if ($q !== '') {
    $customers = array_values(array_filter($customers, fn ($c) =>
        mb_stripos("{$c['username']} {$c['first_name']} {$c['last_name']} {$c['email']} {$c['contact_number']}", $q) !== false));
}

render('admin/customers', [
    'title'     => 'Customers · MimiGuru Admin',
    'customers' => $customers,
    'q'         => $q,
], 'admin/layout');
