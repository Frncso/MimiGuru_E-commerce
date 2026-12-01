-- views: ready-made reads for the php (Jiro's vw_* views, renamed to our columns)
-- security_invoker = the view follows the caller's permissions, so it can't leak through the public api

-- every product with its category name (filter is_active yourself, admin needs archived ones too)
create or replace view v_products with (security_invoker = true) as
select p.id, p.category_id, c.name as category_name, p.name, p.description, p.price, p.stock,
       p.image_url, p.qr_image_url, p.is_active, p.created_at, p.updated_at
from products p
join categories c on c.id = p.category_id;

-- units sold per product (completed orders only)
create or replace view v_best_sellers with (security_invoker = true) as
select oi.product_id, sum(oi.qty)::int as units_sold
from order_items oi
join orders o on o.id = oi.order_id
where o.status = 'completed'
group by oi.product_id;

-- cart page lines
create or replace view v_cart_lines with (security_invoker = true) as
select ci.user_id, ci.product_id, p.name, p.image_url, p.price as unit_price, ci.qty,
       p.price * ci.qty as line_total, ci.buyer_note, p.stock, p.is_active, ci.added_at
from cart_items ci
join products p on p.id = ci.product_id;

-- orders with customer info (admin dashboard + order details)
create or replace view v_orders_admin with (security_invoker = true) as
select o.*,
       u.username as customer_username,
       u.first_name || ' ' || u.last_name as customer_name,
       u.email as customer_email,
       u.contact_number as customer_phone
from orders o
join users u on u.id = o.user_id;

-- inventory page, with a stock label (5 matches the low stock rule in the dashboard)
create or replace view v_inventory with (security_invoker = true) as
select v.*,
       case when v.stock = 0 then 'out_of_stock'
            when v.stock <= 5 then 'low_stock'
            else 'in_stock' end as stock_status
from v_products v;

-- the 4 dashboard cards. "this month" is in Philippine time
create or replace view v_dashboard_stats with (security_invoker = true) as
select
    (select coalesce(sum(total), 0) from orders
      where status = 'completed'
        and completed_at >= date_trunc('month', now() at time zone 'Asia/Manila') at time zone 'Asia/Manila') as sales_this_month,
    (select count(*) from orders where status = 'pending')::int as pending_count,
    (select count(*) from orders where status in ('preparing', 'ready_for_pickup', 'out_for_delivery'))::int as to_fulfil_count,
    (select count(*) from products where is_active and stock <= 5)::int as low_stock_count;

-- sales report: always 30 rows, oldest first, ending today, empty days = 0
-- counted on the day the order was completed (that's when the money is in)
create or replace view v_sales_30_days with (security_invoker = true) as
with days as (
    select generate_series((now() at time zone 'Asia/Manila')::date - 29,
                           (now() at time zone 'Asia/Manila')::date,
                           interval '1 day')::date as day
)
select d.day,
       count(o.id)::int as order_count,
       coalesce(sum(o.total), 0)::numeric(10,2) as total
from days d
left join orders o
       on o.status = 'completed'
      and (o.completed_at at time zone 'Asia/Manila')::date = d.day
group by d.day
order by d.day;

-- admin customers page
create or replace view v_customers with (security_invoker = true) as
select u.id, u.username, u.first_name, u.last_name, u.email, u.contact_number, u.is_active, u.created_at,
       count(o.id)::int as order_count,
       coalesce(sum(o.total) filter (where o.status = 'completed'), 0)::numeric(10,2) as total_spent
from users u
left join orders o on o.user_id = u.id
where u.role = 'customer'
group by u.id;

-- status history with names, for the order details
create or replace view v_order_history with (security_invoker = true) as
select l.order_id, l.from_status, l.to_status, l.changed_at, l.note,
       coalesce(u.first_name || ' ' || u.last_name, 'System') as changed_by_name
from order_status_log l
left join users u on u.id = l.changed_by;
