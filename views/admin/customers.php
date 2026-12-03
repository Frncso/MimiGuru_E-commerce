<?php
// vars: $customers [{id, username, first_name, last_name, email, contact_number, is_active, created_at, order_count, total_spent}], $q
?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div>
        <h1 class="admin-title">Customers</h1>
        <p class="admin-sub mb-0">Everyone with a shop account. Deactivated accounts can't log in.</p>
    </div>
    <form class="admin-search" method="get" action="<?= url('admin/customers') ?>" role="search">
        <i class="bi bi-search"></i>
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email or number" aria-label="Search customers">
    </form>
</div>

<section class="admin-card p-2 p-md-3">
    <?php if (!$customers): ?>
        <p class="text-center text-body-secondary py-5 mb-0"><?= $q !== '' ? 'No customers match "' . e($q) . '".' : 'No customers yet.' ?></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table admin-table--stack">
                <thead><tr><th>Customer</th><th>Contact</th><th>Joined</th><th>Orders</th><th>Spent</th><th class="text-end">Account</th></tr></thead>
                <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr class="<?= $c['is_active'] ? '' : 'is-archived' ?>">
                        <td><div class="fw-semibold"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div><div class="small text-body-secondary">@<?= e($c['username']) ?></div></td>
                        <td data-label="Contact"><div class="text-break"><?= e($c['email']) ?></div><div class="small"><?= e($c['contact_number']) ?></div></td>
                        <td data-label="Joined"><?= e(nice_date($c['created_at'], 'M j, Y')) ?></td>
                        <td data-label="Orders"><?= (int) $c['order_count'] ?></td>
                        <td data-label="Spent"><?= money_short($c['total_spent']) ?></td>
                        <td class="text-end">
                            <form method="post" action="<?= url('actions/admin/customer_toggle.php') ?>"
                                  data-confirm="<?= $c['is_active'] ? 'Deactivate @' . e($c['username']) . '? They get logged out and can\'t log in until you turn it back on.' : 'Turn @' . e($c['username']) . '\'s account back on?' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <?php if ($c['is_active']): ?>
                                    <button type="submit" class="btn btn-admin-del btn-sm">Deactivate</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-admin btn-sm">Activate</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
