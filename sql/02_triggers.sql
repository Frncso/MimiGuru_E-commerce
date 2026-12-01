-- triggers: rules the database checks by itself, even if the php forgets
-- error codes (php can catch these by SQLSTATE):
--   MG001 not enough stock   MG002 bad status change   MG003 bad input   MG004 not found / not yours

-- keep updated_at fresh
create or replace function touch_updated_at() returns trigger
language plpgsql set search_path = public as $$
begin
    new.updated_at := now();
    return new;
end $$;

create trigger users_touch     before update on users     for each row execute function touch_updated_at();
create trigger addresses_touch before update on addresses for each row execute function touch_updated_at();
create trigger products_touch  before update on products  for each row execute function touch_updated_at();

-- clean up user input + check the email (Jiro's trg_users_before_insert/update)
create or replace function users_clean() returns trigger
language plpgsql set search_path = public as $$
begin
    new.email := lower(btrim(new.email));
    new.username := btrim(new.username);
    if new.email !~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$' then
        raise exception 'Invalid email format.' using errcode = 'MG003';
    end if;
    return new;
end $$;

create trigger users_clean before insert or update of email, username on users
    for each row execute function users_clean();

-- products: a new price makes the old QR wrong (it has the old amount baked in), so drop it
create or replace function products_before_update() returns trigger
language plpgsql set search_path = public as $$
begin
    if new.price <> old.price and new.qr_image_url is not distinct from old.qr_image_url then
        new.qr_image_url := null;
    end if;
    return new;
end $$;

create trigger products_before_update before update on products
    for each row execute function products_before_update();

-- archiving a product takes it out of everyone's cart
create or replace function products_after_archive() returns trigger
language plpgsql set search_path = public as $$
begin
    delete from cart_items where product_id = new.id;
    return null;
end $$;

create trigger products_after_archive after update of is_active on products
    for each row when (old.is_active and not new.is_active)
    execute function products_after_archive();

-- order_items: line_total is always price x qty (Jiro's trg_order_items_before_insert)
create or replace function order_items_line_total() returns trigger
language plpgsql set search_path = public as $$
begin
    new.line_total := new.unit_price * new.qty;
    return new;
end $$;

create trigger order_items_line_total before insert or update of unit_price, qty on order_items
    for each row execute function order_items_line_total();

-- new orders always start as pending, pickup orders don't keep an address (Jiro's trg_orders_before_insert)
create or replace function orders_before_insert() returns trigger
language plpgsql set search_path = public as $$
begin
    new.status := 'pending';
    new.placed_at := now();
    new.status_changed_at := now();
    new.completed_at := null;
    if new.fulfillment = 'pickup' then
        new.address_text := null;
        new.delivery_notes := '';
    end if;
    return new;
end $$;

create trigger orders_before_insert before insert on orders
    for each row execute function orders_before_insert();

-- only allowed status changes go through (Jiro's trg_orders_before_update, plus cancelling)
--   pending          -> preparing, cancelled
--   preparing        -> ready_for_pickup (pickup) / out_for_delivery (delivery), cancelled
--   ready_for_pickup -> completed, cancelled
--   out_for_delivery -> completed, cancelled
create or replace function orders_before_update() returns trigger
language plpgsql set search_path = public as $$
declare
    ok boolean;
begin
    if new.status = old.status then
        return new;
    end if;

    ok := case old.status
        when 'pending'          then new.status in ('preparing', 'cancelled')
        when 'preparing'        then new.status = 'cancelled'
                                  or (new.status = 'ready_for_pickup' and new.fulfillment = 'pickup')
                                  or (new.status = 'out_for_delivery' and new.fulfillment = 'delivery')
        when 'ready_for_pickup' then new.status in ('completed', 'cancelled')
        when 'out_for_delivery' then new.status in ('completed', 'cancelled')
        else false
    end;

    if not ok then
        raise exception 'Can''t change a % order from % to %.', new.fulfillment, old.status, new.status
            using errcode = 'MG002';
    end if;

    new.status_changed_at := now();
    if new.status = 'completed' then
        new.completed_at := coalesce(new.completed_at, now());
    end if;
    return new;
end $$;

create trigger orders_before_update before update on orders
    for each row execute function orders_before_update();

-- every status change gets logged (Jiro's trg_orders_after_insert/update)
-- who did it comes from set_config('mimiguru.actor_id') inside the functions in 04_functions.sql
create or replace function orders_log_status() returns trigger
language plpgsql set search_path = public as $$
begin
    if tg_op = 'UPDATE' and new.status = old.status then
        return null;
    end if;

    insert into order_status_log (order_id, from_status, to_status, changed_by, note)
    values (
        new.id,
        case when tg_op = 'UPDATE' then old.status end,
        new.status,
        nullif(current_setting('mimiguru.actor_id', true), '')::bigint,
        coalesce(current_setting('mimiguru.note', true), '')
    );

    -- cancelled orders give the stock back
    if new.status = 'cancelled' then
        update products p
           set stock = p.stock + oi.qty
          from order_items oi
         where oi.order_id = new.id and p.id = oi.product_id;
    end if;
    return null;
end $$;

create trigger orders_log_status after insert or update of status on orders
    for each row execute function orders_log_status();
