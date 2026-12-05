-- added Dec 5. safe to run more than once. run it after 11_states.sql
-- wrong passwords get written here so login.php can slow down people guessing passwords
-- (see includes/repo/login_attempts.php for the limits). a good login clears that user's rows

create table if not exists login_attempts (
    id            bigserial primary key,
    username      varchar(30) not null,
    ip            varchar(64) not null,
    attempted_at  timestamptz not null default now()
);
create index if not exists login_attempts_user_ip_idx on login_attempts (lower(username), ip, attempted_at);
create index if not exists login_attempts_ip_idx      on login_attempts (ip, attempted_at);

-- only our php (postgres role) reads this, never supabase's public api
alter table login_attempts enable row level security;
revoke all on login_attempts from anon, authenticated;
