<?php
/**
 * Dashboard numbers and the sales report. Owner: database developer.
 * A "sale" is an order with status 'completed'. Dates are Asia/Manila (db.php sets the session time zone).
 */

const LOW_STOCK_AT = 5;

/**
 * Dashboard summary cards.
 * @return array sales_this_month (sum of completed totals this calendar month), pending_count,
 *               to_fulfil_count (preparing + ready_for_pickup + out_for_delivery), low_stock_count (active, stock <= LOW_STOCK_AT)
 */
function dashboard_stats(): array
{
    todo('dashboard_stats (DB)');
}

/**
 * Sales report graph: exactly 30 rows, oldest first, one per day ending today, zero-filled
 * (generate_series LEFT JOIN orders on date(completed_at)).
 * @return array day (Y-m-d), order_count, total
 */
function sales_last_30_days(): array
{
    todo('sales_last_30_days (DB)');
}
