-- functions = our stored procedures (Jiro's sp_*, ported to postgres)
-- php calls them like: select order_place(...)  /  select * from product_search(...)
-- a postgres function runs as one transaction: if it raises an error, nothing it did is saved
-- error codes: MG001 not enough stock, MG002 bad status change, MG003 bad input, MG004 not found / not yours

-- ---------- catalog ----------

-- shop page search (sp_search_products). sort: newest | price_asc | price_desc | best_selling
create or replace function product_search(p_q text, p_category_id bigint, p_sort text)
returns setof v_products
language sql stable set search_path = public as $$
    select v.*
    from v_products v
    left join v_best_sellers b on b.product_id = v.id
    where v.is_active
      and (p_category_id is null or v.category_id = p_category_id)
      and (coalesce(btrim(p_q), '') = ''
           or v.name ilike '%' || replace(replace(btrim(p_q), '%', '\%'), '_', '\_') || '%'
           or v.description ilike '%' || replace(replace(btrim(p_q), '%', '\%'), '_', '\_') || '%')
    order by
        case when p_sort = 'price_asc'    then v.price end asc,
        case when p_sort = 'price_desc'   then v.price end desc,
        case when p_sort = 'best_selling' then coalesce(b.units_sold, 0) end desc,
        v.created_at desc, v.id desc;
$$;

-- home page best sellers, falls back to newest when nothing has sold yet
create or replace function products_best_sellers(p_limit int default 8)
returns setof v_products
language sql stable set search_path = public as $$
    select v.*
    from v_products v
    left join v_best_sellers b on b.product_id = v.id
    where v.is_active
    order by coalesce(b.units_sold, 0) desc, v.created_at desc, v.id desc
    limit greatest(p_limit, 1);
$$;

-- false = still has products, so it wasn't deleted
create or replace function category_delete(p_id bigint) returns boolean
language plpgsql set search_path = public as $$
begin
    if exists (select 1 from products where category_id = p_id) then
        return false;
    end if;
    delete from categories where id = p_id;
    return found;
end $$;

-- false = it's in an old order, archive it instead (sp_delete_product, but safe)
create or replace function product_delete(p_id bigint) returns boolean
language plpgsql set search_path = public as $$
begin
    if exists (select 1 from order_items where product_id = p_id) then
        return false;
    end if;
    delete from products where id = p_id;
    return found;
end $$;

-- ---------- cart ----------

-- add to cart (sp_add_to_cart). adds up if it's already there, never more than the stock
-- a new note replaces the old one, an empty note keeps it. returns the qty after
create or replace function cart_add(p_user_id bigint, p_product_id bigint, p_qty int, p_note text default '')
returns int
language plpgsql set search_path = public as $$
declare
    v_stock  int;
    v_active boolean;
    v_qty    int;
begin
    if p_qty is null or p_qty < 1 then
        raise exception 'Quantity must be at least 1.' using errcode = 'MG003';
    end if;

    select stock, is_active into v_stock, v_active from products where id = p_product_id;
    if not found then
        raise exception 'Product not found.' using errcode = 'MG004';
    end if;
    if not v_active then
        raise exception 'This product is no longer available.' using errcode = 'MG004';
    end if;
    if v_stock < 1 then
        raise exception 'This product is sold out.' using errcode = 'MG001';
    end if;

    insert into cart_items (user_id, product_id, qty, buyer_note)
    values (p_user_id, p_product_id, least(p_qty, v_stock), left(coalesce(btrim(p_note), ''), 255))
    on conflict (user_id, product_id) do update
        set qty = least(cart_items.qty + excluded.qty, v_stock),
            buyer_note = case when excluded.buyer_note <> '' then excluded.buyer_note else cart_items.buyer_note end
    returning qty into v_qty;

    return v_qty;
exception
    when foreign_key_violation then
        raise exception 'User or product not found.' using errcode = 'MG004';
end $$;

-- set the exact qty (sp_update_cart_quantity). below 1 removes it, above the stock is capped. returns the qty after
create or replace function cart_set_qty(p_user_id bigint, p_product_id bigint, p_qty int)
returns int
language plpgsql set search_path = public as $$
declare
    v_qty int;
begin
    if p_qty is null or p_qty < 1 then
        delete from cart_items where user_id = p_user_id and product_id = p_product_id;
        return 0;
    end if;

    update cart_items ci
       set qty = least(p_qty, greatest(p.stock, 1))
      from products p
     where p.id = ci.product_id and ci.user_id = p_user_id and ci.product_id = p_product_id
    returning ci.qty into v_qty;

    if not found then
        raise exception 'That item isn''t in your cart.' using errcode = 'MG004';
    end if;
    return v_qty;
end $$;

-- ---------- orders ----------

-- place an order (sp_place_order). works for the cart and for buy now
-- p_lines: [{"product_id": 3, "qty": 2, "buyer_note": "pink"}, ...]
-- prices and names always come from the products table, never from the form
-- p_clear_cart = true removes the ordered products from the cart (normal checkout)
-- not enough stock -> MG001 with DETAIL {"product_name": ..., "available": ...}, nothing is saved
create or replace function order_place(
    p_user_id        bigint,
    p_fulfillment    text,
    p_payment_method text,
    p_payment_ref    text,
    p_recipient_name text,
    p_phone          text,
    p_address_text   text,
    p_delivery_notes text,
    p_lines          jsonb,
    p_clear_cart     boolean default true
) returns bigint
language plpgsql set search_path = public as $$
declare
    v_order_id   bigint;
    v_total      numeric(10,2) := 0;
    v_line       record;
    v_product    record;
    v_constraint text;
begin
    if not exists (select 1 from users where id = p_user_id and is_active) then
        raise exception 'Your account can''t place orders right now.' using errcode = 'MG004';
    end if;
    if p_lines is null or jsonb_typeof(p_lines) <> 'array' or jsonb_array_length(p_lines) = 0 then
        raise exception 'There''s nothing to order.' using errcode = 'MG003';
    end if;

    perform set_config('mimiguru.actor_id', p_user_id::text, true);
    perform set_config('mimiguru.note', '', true);

    insert into orders (user_id, fulfillment, payment_method, payment_ref, recipient_name, phone, address_text, delivery_notes)
    values (p_user_id, p_fulfillment, p_payment_method, nullif(btrim(p_payment_ref), ''),
            btrim(p_recipient_name), p_phone, nullif(btrim(p_address_text), ''), left(coalesce(btrim(p_delivery_notes), ''), 255))
    returning id into v_order_id;

    -- same product twice = 1 line. sorted by id so two checkouts lock rows in the same order
    for v_line in
        select (l->>'product_id')::bigint as product_id,
               sum((l->>'qty')::int)::int as qty,
               left(string_agg(nullif(btrim(l->>'buyer_note'), ''), ' / '), 255) as buyer_note
        from jsonb_array_elements(p_lines) l
        group by 1
        order by 1
    loop
        if v_line.qty is null or v_line.qty < 1 then
            raise exception 'Quantity must be at least 1.' using errcode = 'MG003';
        end if;

        update products
           set stock = stock - v_line.qty
         where id = v_line.product_id and is_active and stock >= v_line.qty
        returning name, price into v_product;

        if not found then
            select name, case when is_active then stock else 0 end as stock into v_product
              from products where id = v_line.product_id;
            if not found then
                raise exception 'A product in your order doesn''t exist anymore.' using errcode = 'MG004';
            end if;
            raise exception 'Only % left of %.', v_product.stock, v_product.name
                using errcode = 'MG001',
                      detail = jsonb_build_object('product_name', v_product.name, 'available', v_product.stock)::text;
        end if;

        insert into order_items (order_id, product_id, product_name, unit_price, qty, buyer_note)
        values (v_order_id, v_line.product_id, v_product.name, v_product.price, v_line.qty, coalesce(v_line.buyer_note, ''));

        v_total := v_total + v_product.price * v_line.qty;
    end loop;

    update orders set total = v_total where id = v_order_id;

    if p_clear_cart then
        delete from cart_items ci
         using jsonb_array_elements(p_lines) l
         where ci.user_id = p_user_id and ci.product_id = (l->>'product_id')::bigint;
    end if;

    return v_order_id;
exception
    -- turn the table rules from 01_schema.sql into messages people can read
    when check_violation then
        get stacked diagnostics v_constraint = constraint_name;
        raise exception '%', case v_constraint
                when 'cash_only_for_pickup'   then 'Cash payment is only for pickup orders.'
                when 'delivery_needs_address' then 'Delivery orders need an address.'
                when 'ewallet_needs_ref'      then 'Please enter the reference number from your e-wallet payment.'
                when 'orders_phone_check'     then 'Please enter a valid 11-digit mobile number (09XXXXXXXXX).'
                when 'orders_fulfillment_check'    then 'Choose pickup or delivery.'
                when 'orders_payment_method_check' then 'Choose a payment method.'
                else 'Some order details are invalid.' end
            using errcode = 'MG003';
    when not_null_violation then
        raise exception 'Some order details are missing.' using errcode = 'MG003';
end $$;

-- change an order's status (sp_update_order_status + sp_confirm_order_received + cancelling)
-- p_actor_role: 'admin' or 'customer'. customers can only:
--   cancel their own pending order, or mark their own ready_for_pickup / out_for_delivery order as received
-- returns false if the status wasn't p_from anymore (someone else changed it first, or a double click)
create or replace function order_set_status(
    p_order_id   bigint,
    p_from       text,
    p_to         text,
    p_actor_id   bigint,
    p_actor_role text
) returns boolean
language plpgsql set search_path = public as $$
declare
    v_owner bigint;
begin
    select user_id into v_owner from orders where id = p_order_id;
    if not found then
        raise exception 'Order not found.' using errcode = 'MG004';
    end if;

    if p_actor_role = 'admin' then
        if not exists (select 1 from users where id = p_actor_id and role = 'admin' and is_active) then
            raise exception 'Only an admin can do that.' using errcode = 'MG004';
        end if;
    elsif p_actor_role = 'customer' then
        if v_owner is distinct from p_actor_id then
            raise exception 'Order not found.' using errcode = 'MG004';
        end if;
        if not ((p_from = 'pending' and p_to = 'cancelled')
             or (p_from in ('ready_for_pickup', 'out_for_delivery') and p_to = 'completed')) then
            raise exception 'You can''t change this order to %.', p_to using errcode = 'MG002';
        end if;
    else
        raise exception 'Unknown role %.', p_actor_role using errcode = 'MG003';
    end if;

    perform set_config('mimiguru.actor_id', coalesce(p_actor_id::text, ''), true);
    perform set_config('mimiguru.note',
        case when p_actor_role = 'customer' and p_to = 'completed' then 'Received by buyer'
             when p_actor_role = 'customer' and p_to = 'cancelled' then 'Cancelled by buyer'
             else '' end, true);

    -- the triggers check the change is allowed, log it, and restock if cancelled
    update orders set status = p_to where id = p_order_id and status = p_from;
    return found;
end $$;

-- auto complete orders nobody confirmed after 7 days (sp_auto_complete_orders). pg_cron runs it every hour
create or replace function auto_complete_orders() returns integer
language plpgsql set search_path = public as $$
declare
    v_count integer;
begin
    perform set_config('mimiguru.actor_id', '', true);
    perform set_config('mimiguru.note', 'Auto-completed: no confirmation after 7 days', true);

    update orders
       set status = 'completed'
     where status in ('ready_for_pickup', 'out_for_delivery')
       and status_changed_at < now() - interval '7 days';

    get diagnostics v_count = row_count;
    return v_count;
end $$;

-- ---------- addresses ----------

-- add or edit an address (sp_add_address + sp_update_address). p_id null = new
-- the first address is always the default. returns the address id
create or replace function address_save(
    p_user_id        bigint,
    p_id             bigint,
    p_label          text,
    p_recipient_name text,
    p_phone          text,
    p_street         text,
    p_barangay       text,
    p_city           text,
    p_province       text,
    p_postal_code    text,
    p_is_default     boolean
) returns bigint
language plpgsql set search_path = public as $$
declare
    v_id      bigint;
    v_default boolean := coalesce(p_is_default, false)
                         or not exists (select 1 from addresses where user_id = p_user_id and id is distinct from p_id);
begin
    if p_id is not null and not exists (select 1 from addresses where id = p_id and user_id = p_user_id) then
        raise exception 'Address not found.' using errcode = 'MG004';
    end if;

    if v_default then
        update addresses set is_default = false where user_id = p_user_id and is_default and id is distinct from p_id;
    end if;

    if p_id is null then
        insert into addresses (user_id, label, recipient_name, phone, street, barangay, city, province, postal_code, is_default)
        values (p_user_id, coalesce(nullif(btrim(p_label), ''), 'Home'), btrim(p_recipient_name), p_phone, btrim(p_street),
                btrim(p_barangay), btrim(p_city), btrim(p_province), nullif(btrim(p_postal_code), ''), v_default)
        returning id into v_id;
    else
        update addresses
           set label = coalesce(nullif(btrim(p_label), ''), 'Home'), recipient_name = btrim(p_recipient_name),
               phone = p_phone, street = btrim(p_street), barangay = btrim(p_barangay), city = btrim(p_city),
               province = btrim(p_province), postal_code = nullif(btrim(p_postal_code), ''), is_default = v_default
         where id = p_id and user_id = p_user_id
        returning id into v_id;
    end if;

    return v_id;
exception
    when check_violation then
        raise exception 'Please check the mobile number (09XXXXXXXXX) and postal code (4 digits).' using errcode = 'MG003';
    when not_null_violation then
        raise exception 'Please fill in the whole address.' using errcode = 'MG003';
end $$;

-- delete an address (sp_delete_address). if it was the default, the newest one left becomes the default
create or replace function address_delete(p_id bigint, p_user_id bigint) returns void
language plpgsql set search_path = public as $$
declare
    v_was_default boolean;
begin
    delete from addresses where id = p_id and user_id = p_user_id returning is_default into v_was_default;
    if not found then
        raise exception 'Address not found.' using errcode = 'MG004';
    end if;

    if v_was_default then
        update addresses set is_default = true
         where id = (select id from addresses where user_id = p_user_id order by created_at desc, id desc limit 1);
    end if;
end $$;

-- ---------- customers ----------

-- admin turns a customer account on or off (admins can't be turned off here)
create or replace function customer_set_active(p_id bigint, p_active boolean) returns void
language plpgsql set search_path = public as $$
begin
    update users set is_active = p_active where id = p_id and role = 'customer';
    if not found then
        raise exception 'Customer not found.' using errcode = 'MG004';
    end if;
end $$;
