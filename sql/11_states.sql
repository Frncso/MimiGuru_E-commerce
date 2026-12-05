-- added Dec 5. safe to run more than once. run it after 10_admin.sql
-- 1) payment can be 'refunded' (an order that was paid, then cancelled, and the owner sent the money back)
-- 2) the database checks payment moves the same way includes/states.php does (PAYMENT_FLOW)
-- 3) app_sessions: php logins are saved here on vercel, where each request can land on a fresh server

-- ---------- payment ----------
alter table orders drop constraint if exists orders_payment_status_check;
alter table orders add constraint orders_payment_status_check check (payment_status in ('unpaid', 'paid', 'refunded'));

-- unpaid   -> paid      (order not cancelled)
-- paid     -> unpaid    (owner undoes a mistake, order not cancelled)
-- paid     -> refunded  (order cancelled)
-- refunded -> nothing
create or replace function orders_payment_guard() returns trigger
language plpgsql set search_path = public as $$
declare
    ok boolean;
begin
    if new.payment_status = old.payment_status then
        return new;
    end if;

    ok := case old.payment_status
        when 'unpaid' then new.payment_status = 'paid' and new.status <> 'cancelled'
        when 'paid'   then (new.payment_status = 'unpaid' and new.status <> 'cancelled')
                          or (new.payment_status = 'refunded' and new.status = 'cancelled')
        else false
    end;

    if not ok then
        raise exception 'Can''t change a % % order''s payment from % to %.', new.status, new.payment_method, old.payment_status, new.payment_status
            using errcode = 'MG002';
    end if;
    return new;
end $$;

-- runs after orders_cash_paid (before-triggers go in name order), so cash marked paid on pickup passes through here too
drop trigger if exists orders_payment_guard on orders;
create trigger orders_payment_guard before update on orders
    for each row execute function orders_payment_guard();

revoke execute on function orders_payment_guard() from public, anon, authenticated;

-- ---------- sessions ----------
-- only used when SESSION_STORE=database (vercel). xampp keeps using php's normal session files
create table if not exists app_sessions (
    id          varchar(128) primary key,
    data        text        not null default '',
    updated_at  timestamptz not null default now()
);
create index if not exists app_sessions_updated_idx on app_sessions (updated_at);

alter table app_sessions enable row level security;
revoke all on app_sessions from anon, authenticated;
