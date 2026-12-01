<?php
// dashboard numbers + sales report
// "sale" = order with status completed

const LOW_STOCK_AT = 5;

// sales_this_month, pending_count,
// to_fulfil_count (preparing + ready_for_pickup + out_for_delivery),
// low_stock_count (active products with stock <= LOW_STOCK_AT)
function dashboard_stats(): array
{
    todo('dashboard_stats (DB)');
}

// exactly 30 rows (oldest first, ending today), days with no sales = 0
// just: select * from v_sales_30_days (dashboard_stats: select * from v_dashboard_stats)
// rows: day (Y-m-d), order_count, total
function sales_last_30_days(): array
{
    todo('sales_last_30_days (DB)');
}
