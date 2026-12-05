-- builds the whole database on your own laptop in one go (see docs/SETUP.md, option A)
-- same as supabase, minus the image buckets (06) and pg_cron (07), those only exist on supabase
-- plus 09_test_data.sql: more products, customers and orders so you can click around like a real buyer
-- run it from the repo folder:
--   psql -U postgres -d mimiguru -f sql/local_setup.sql
-- running it again wipes your local data and starts fresh

\set ON_ERROR_STOP on
\echo 'Building the MimiGuru database...'

-- supabase already has these 2 roles. 05_security.sql takes permissions away from them, so they need to exist
do $$
begin
    if not exists (select from pg_roles where rolname = 'anon') then
        create role anon nologin;
    end if;
    if not exists (select from pg_roles where rolname = 'authenticated') then
        create role authenticated nologin;
    end if;
end $$;

\ir 01_schema.sql
\ir 02_triggers.sql
\ir 03_views.sql
\ir 04_functions.sql
\ir 05_security.sql
\ir 08_seed.sql
\ir 09_test_data.sql
\ir 10_admin.sql
\ir 11_states.sql
\ir 12_login_attempts.sql

\echo 'Done. Tables:'
select count(*) as tables from information_schema.tables where table_schema = 'public' and table_type = 'BASE TABLE';
