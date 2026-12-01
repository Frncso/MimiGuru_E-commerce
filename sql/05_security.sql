-- supabase has a public api for every table, view and function. this locks all of ours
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

-- functions are callable by everyone by default in postgres, so take that away too
revoke execute on all functions in schema public from public, anon, authenticated;

-- same for anything made later
alter default privileges in schema public revoke all on tables    from anon, authenticated;
alter default privileges in schema public revoke all on sequences from anon, authenticated;
alter default privileges in schema public revoke execute on functions from public, anon, authenticated;
