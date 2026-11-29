-- supabase has a public api for every table. this turns it off for our tables
-- (our php connects as postgres so it still works)

alter table users            enable row level security;
alter table addresses        enable row level security;
alter table categories       enable row level security;
alter table products         enable row level security;
alter table cart_items       enable row level security;
alter table orders           enable row level security;
alter table order_items      enable row level security;
alter table order_status_log enable row level security;

-- no policies = public api gets nothing
revoke all on all tables    in schema public from anon, authenticated;
revoke all on all sequences in schema public from anon, authenticated;
