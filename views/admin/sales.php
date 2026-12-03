<?php
// vars: $days [{day, order_count, total}] 30 rows oldest first, $totalEarned, $orderCount,
//       $topProducts [{product_id, product_name, qty_sold}]
// bars = number of completed orders per day (like the mockup), hover shows the peso amount
$maxCount = max(1, max(array_map(fn ($d) => (int) $d['order_count'], $days)));
$step = (int) ceil($maxCount / 4);
$axisMax = $step * 4;
$first = $days[0]['day'];
$last = end($days)['day'];
?>
<h1 class="admin-title">Sales Report</h1>
<p class="admin-sub">Last 30 days: <?= e(date('M j', strtotime($first))) ?> – <?= e(date('M j, Y', strtotime($last))) ?></p>

<div class="row g-3 g-xl-4">
    <div class="col-xl-8">
        <section class="admin-card h-100 p-4">
            <h2 class="admin-card-title">Number of sales</h2>
            <p class="mb-4" style="color: var(--mimi-rustic-thicket)">Completed orders per day, last 30 days</p>
            <div class="sales-chart" role="img" aria-label="Completed orders per day for the last 30 days">
                <div class="week-axis" style="padding-bottom: 1.8rem">
                    <?php for ($i = 0; $i <= 4; $i++): ?><span><?= $step * $i ?></span><?php endfor; ?>
                </div>
                <div class="sales-plot">
                    <?php foreach ($days as $i => $d): ?>
                        <?php $label = date('M j', strtotime($d['day'])); ?>
                        <div class="day" title="<?= e($label) ?>: <?= (int) $d['order_count'] ?> <?= (int) $d['order_count'] === 1 ? 'order' : 'orders' ?>, <?= money($d['total']) ?>">
                            <span style="height: <?= round((int) $d['order_count'] / $axisMax * 100, 1) ?>%"></span>
                            <?php if (($i % 7 === 0 && $i < count($days) - 4) || $i === count($days) - 1): ?><em><?= e($label) ?></em><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <details class="mt-4">
                <summary class="view-all">Show the numbers per day</summary>
                <div class="table-responsive mt-2">
                    <table class="admin-table admin-table--tight">
                        <thead><tr><th>Day</th><th>Orders</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php foreach (array_reverse($days) as $d): ?>
                            <tr><td><?= e(date('D, M j', strtotime($d['day']))) ?></td><td><?= (int) $d['order_count'] ?></td><td class="text-end"><?= money($d['total']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
    </div>
    <div class="col-xl-4 d-flex flex-column gap-3 gap-xl-4">
        <section class="earned-card">
            <h2 class="fs-4 fw-normal mb-0">Total Earned</h2>
            <p class="earned-big"><?= money_short($totalEarned) ?></p>
            <p class="mb-0">Last 30 days</p>
        </section>
        <section class="admin-card p-4">
            <h2 class="fs-5 fw-normal mb-2" style="color: var(--mimi-rustic-thicket)">Number of sales</h2>
            <p class="stat-value fs-1"><?= number_format($orderCount) ?></p>
        </section>
        <section class="admin-card p-4 flex-grow-1">
            <h2 class="admin-card-title mb-2">Top products</h2>
            <?php if (!$topProducts): ?>
                <p class="text-body-secondary mb-0">No completed sales in the last 30 days yet.</p>
            <?php else: ?>
                <ul class="top-list">
                    <?php foreach ($topProducts as $tp): ?>
                        <li><span><?= e($tp['product_name']) ?></span><b><?= (int) $tp['qty_sold'] ?></b></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
