-- runs auto_complete_orders() (in 04_functions.sql) every hour
-- if the next line errors, enable pg_cron in supabase -> Database -> Extensions
create extension if not exists pg_cron;

-- remove the old job first so running this twice doesn't make 2 jobs
select cron.unschedule(jobid) from cron.job where jobname = 'auto-complete-orders';
select cron.schedule('auto-complete-orders', '0 * * * *', $$select public.auto_complete_orders()$$);

-- the php backup (orders_auto_complete) just calls: select auto_complete_orders();
