-- Lock the tables away from Supabase's public REST API.
-- PHP connects as the table owner (postgres) through the pooler, which is not affected by RLS.
-- Without this, anyone holding the project's anon key could read the users table over HTTPS.

alter table users            enable row level security;
alter table addresses        enable row level security;
alter table categories       enable row level security;
alter table products         enable row level security;
alter table cart_items       enable row level security;
alter table orders           enable row level security;
alter table order_items      enable row level security;
alter table order_status_log enable row level security;

-- No policies on purpose: anon and authenticated roles get nothing.
revoke all on all tables    in schema public from anon, authenticated;
revoke all on all sequences in schema public from anon, authenticated;
