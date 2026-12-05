<?php
// dashboard numbers + sales report
// "sale" = order with status completed

// LOW_STOCK_AT (the 5 for low stock) is in includes/states.php

// sales_this_month, pending_count, to_fulfil_count, low_stock_count,
// total_orders, total_products, total_sales, unpaid_count (from sql/10_admin.sql)
function dashboard_stats(): array
{
    return db_one('SELECT * FROM v_dashboard_stats') ?? [];
}

// exactly 30 rows (oldest first, ending today), days with no sales = 0
// rows: day (Y-m-d), order_count, total
function sales_last_30_days(): array
{
    return db_all('SELECT * FROM v_sales_30_days');
}

// dashboard "Order Status Overview": every status => count (0 if none)
function order_status_counts(): array
{
    $counts = array_fill_keys(array_keys(ORDER_STATUSES), 0);
    foreach (db_all('SELECT status, count(*)::int AS n FROM orders GROUP BY status') as $row) {
        $counts[$row['status']] = (int) $row['n'];
    }
    return $counts;
}

// dashboard "Monthly Sales": completed sales this month (PH time) split into weeks
// week 1 = days 1-7, week 2 = 8-14 ... week 5 = 29 to the end. rows: week, total
function sales_by_week_this_month(): array
{
    $rows = db_all(
        "SELECT least(((extract(day FROM completed_at AT TIME ZONE 'Asia/Manila')::int - 1) / 7) + 1, 5) AS week,
                sum(total)::numeric(12,2) AS total
           FROM orders
          WHERE status = 'completed'
            AND completed_at >= date_trunc('month', now() AT TIME ZONE 'Asia/Manila') AT TIME ZONE 'Asia/Manila'
          GROUP BY 1"
    );
    $weeks = array_fill(1, 5, '0.00');
    foreach ($rows as $row) {
        $weeks[(int) $row['week']] = $row['total'];
    }
    return $weeks;
}

// sales report side card: product_id, product_name, qty_sold
function top_products_30_days(int $limit = 5): array
{
    return db_all('SELECT * FROM v_top_products_30_days LIMIT :limit', ['limit' => $limit]);
}
