-- added Dec 4 for the admin dashboard. safe to run more than once
-- run it after 01-09 (supabase: paste it in the SQL Editor once, local: local_setup.sql already does it)

-- ---------- payment status ----------
-- the owner checks e-wallet payments by hand against payment_ref, then marks the order paid.
-- cash on pickup gets marked paid by itself when the order is picked up (completed)
alter table orders add column if not exists payment_status varchar(10) not null default 'unpaid';
alter table orders add column if not exists paid_at timestamptz;

do $$
begin
    if not exists (select 1 from pg_constraint where conname = 'orders_payment_status_check') then
        alter table orders add constraint orders_payment_status_check check (payment_status in ('unpaid', 'paid'));
    end if;
end $$;

create or replace function orders_cash_paid_on_pickup() returns trigger
language plpgsql set search_path = public as $$
begin
    if new.status = 'completed' and old.status <> 'completed'
       and new.payment_method = 'cash_pickup' and new.payment_status = 'unpaid' then
        new.payment_status := 'paid';
        new.paid_at := now();
    end if;
    return new;
end $$;

drop trigger if exists orders_cash_paid on orders;
create trigger orders_cash_paid before update of status on orders
    for each row execute function orders_cash_paid_on_pickup();

-- old completed orders were paid already
update orders set payment_status = 'paid', paid_at = coalesce(completed_at, now())
 where status = 'completed' and payment_status = 'unpaid';

-- v_orders_admin was made with o.*, which postgres expands when the view is created,
-- so it has to be made again to see the 2 new columns
drop view if exists v_orders_admin;
create view v_orders_admin with (security_invoker = true) as
select o.*,
       u.username as customer_username,
       u.first_name || ' ' || u.last_name as customer_name,
       u.email as customer_email,
       u.contact_number as customer_phone
from orders o
join users u on u.id = o.user_id;

-- ---------- dashboard cards from the Dec 4 mockup ----------
-- same 4 numbers as before, plus the ones the new dashboard shows (new columns go at the end)
create or replace view v_dashboard_stats with (security_invoker = true) as
select
    (select coalesce(sum(total), 0) from orders
      where status = 'completed'
        and completed_at >= date_trunc('month', now() at time zone 'Asia/Manila') at time zone 'Asia/Manila') as sales_this_month,
    (select count(*) from orders where status = 'pending')::int as pending_count,
    (select count(*) from orders where status in ('preparing', 'ready_for_pickup', 'out_for_delivery'))::int as to_fulfil_count,
    (select count(*) from products where is_active and stock <= 5)::int as low_stock_count,
    (select count(*) from orders)::int as total_orders,
    (select count(*) from products where is_active)::int as total_products,
    (select coalesce(sum(total), 0) from orders where status = 'completed')::numeric(12,2) as total_sales,
    (select count(*) from orders where payment_status = 'unpaid' and status <> 'cancelled')::int as unpaid_count;

-- top products for the sales report: units sold in completed orders, last 30 days
create or replace view v_top_products_30_days with (security_invoker = true) as
select oi.product_id, max(oi.product_name) as product_name, sum(oi.qty)::int as qty_sold
from order_items oi
join orders o on o.id = oi.order_id
where o.status = 'completed'
  and (o.completed_at at time zone 'Asia/Manila')::date > (now() at time zone 'Asia/Manila')::date - 30
group by oi.product_id
order by qty_sold desc, product_name;

revoke all on v_orders_admin, v_dashboard_stats, v_top_products_30_days from anon, authenticated;
revoke execute on function orders_cash_paid_on_pickup() from public, anon, authenticated;
