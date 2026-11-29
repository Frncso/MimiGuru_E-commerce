-- auto complete orders after 7 days in ready_for_pickup / out_for_delivery
-- if the next line errors, enable pg_cron in supabase -> Database -> Extensions
create extension if not exists pg_cron;

create or replace function auto_complete_orders() returns integer language plpgsql as $$
declare
    done_count integer;
begin
    with due as (
        select id, status from orders
        where status in ('ready_for_pickup', 'out_for_delivery')
          and status_changed_at < now() - interval '7 days'
        for update
    ), updated as (
        update orders o
           set status = 'completed', completed_at = now(), status_changed_at = now()
          from due
         where o.id = due.id
        returning o.id
    )
    insert into order_status_log (order_id, from_status, to_status, changed_by, note)
    select due.id, due.status, 'completed', null, 'Auto-completed: no confirmation after 7 days'
      from due join updated on updated.id = due.id;

    get diagnostics done_count = row_count;
    return done_count;
end $$;

-- runs every hour
select cron.schedule('auto-complete-orders', '0 * * * *', $$select auto_complete_orders()$$);

-- the php backup (orders_auto_complete) just calls: select auto_complete_orders();
