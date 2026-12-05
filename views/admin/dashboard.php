<?php
// vars: $admin, $stats (see dashboard_stats), $statusCounts [status => n], $orders (5 newest, with customer info),
//       $weeks [1..5 => total] completed sales this month
$cards = [
    ['Total Orders', number_format((int) $stats['total_orders']), 'bi-bag-fill'],
    ['Pending Orders', number_format((int) $stats['pending_count']), 'bi-clock-fill'],
    ['Total Products', number_format((int) $stats['total_products']), 'bi-box-seam-fill'],
    ['Total Sales', money_short($stats['total_sales']), 'bi-wallet-fill'],
];
// bar colors match the status pills
$barColors = [
    'pending' => '#f7deb2', 'preparing' => '#b0b532', 'ready_for_pickup' => '#fbcf4f',
    'out_for_delivery' => '#9f8e1f', 'completed' => '#4e4a24', 'cancelled' => '#d6d2c6',
];
$maxStatus = max(1, max($statusCounts));

// weeks that exist this month (4 or 5), y axis rounded up to a nice number
$daysInMonth = (int) date('t');
$weekCount = $daysInMonth > 28 ? 5 : 4;   // week 5 = day 29 to the end
$weeks = array_slice($weeks, 0, $weekCount, true);
$monthTotal = array_sum(array_map('floatval', $weeks));
$step = max(500, (int) ceil(max(array_map('floatval', $weeks)) / 3 / 500) * 500);
$axisMax = $step * 3;
?>
<h1 class="admin-title">Dashboard</h1>
<p class="admin-sub">Welcome back, <?= e($admin['first_name'] ?: 'Admin') ?>!</p>

<div class="row g-3 g-xl-4 mb-4">
    <?php foreach ($cards as [$label, $value, $icon]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="admin-card stat-card h-100">
                <span class="stat-icon"><i class="bi <?= $icon ?>"></i></span>
                <div class="min-w-0">
                    <p class="stat-label"><?= $label ?></p>
                    <p class="stat-value" data-count-up><?= e($value) ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 g-xl-4 mb-4">
    <div class="col-xl-5">
        <section class="admin-card h-100">
            <h2 class="admin-card-title mb-3"><i class="bi bi-bar-chart-line"></i>Order Status Overview</h2>
            <?php foreach ($statusCounts as $status => $n): ?>
                <?php if ($status === 'cancelled' && $n === 0) continue; ?>
                <a class="status-row" href="<?= url('admin/orders?status=' . $status) ?>">
                    <span><?= e(order_status_label($status)) ?></span>
                    <span class="status-bar" aria-hidden="true"><span style="width: <?= round($n / $maxStatus * 100, 1) ?>%; background: <?= $barColors[$status] ?>"></span></span>
                    <b><?= (int) $n ?></b>
                </a>
            <?php endforeach; ?>
        </section>
    </div>
    <div class="col-xl-7">
        <section class="admin-card h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="admin-card-title"><i class="bi bi-clock-history"></i>Recent Orders</h2>
                <a class="view-all" href="<?= url('admin/orders') ?>">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if (!$orders): ?>
                <p class="text-body-secondary mb-0">No orders yet. New ones will show up here.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table admin-table--tight">
                        <thead><tr><th>Order #</th><th>Customer</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td class="nowrap"><a class="text-reset text-decoration-none" href="<?= url('admin/orders?open=' . (int) $o['id'] . '#order-' . (int) $o['id']) ?>">#<?= e(order_code($o['id'])) ?></a></td>
                                <td><?= e($o['customer_name']) ?></td>
                                <td><span class="pill st-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                                <td class="text-end nowrap"><?= money_short($o['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="admin-card">
    <div class="row g-4 align-items-center">
        <div class="col-lg-8">
            <h2 class="admin-card-title"><i class="bi bi-bar-chart-line"></i>Monthly Sales</h2>
            <p class="ms-lg-5 ps-lg-2 mb-3" style="color: var(--mimi-rustic-thicket)">Completed orders · <?= date('F Y') ?></p>
            <div class="week-chart" role="img" aria-label="Sales per week this month">
                <div class="week-axis">
                    <?php for ($i = 0; $i <= 3; $i++): ?><span><?= money_short($step * $i) ?></span><?php endfor; ?>
                </div>
                <div class="week-plot">
                    <?php foreach ($weeks as $week => $total): ?>
                        <div class="week-bar" title="Week <?= $week ?>: <?= money($total) ?>">
                            <span style="height: <?= round(min(1, (float) $total / $axisMax) * 100, 1) ?>%"></span>
                            <em>Week <?= $week ?></em>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4 earned-side ps-lg-5">
            <h3 class="admin-card-title fs-4 mb-3">Total Earned</h3>
            <p class="earned-big mb-1"><?= money_short($monthTotal) ?></p>
            <p class="small text-body-secondary mb-0">This month, from completed orders. Full numbers on the <a href="<?= url('admin/sales') ?>">Sales Report</a>.</p>
        </div>
    </div>
</section>
