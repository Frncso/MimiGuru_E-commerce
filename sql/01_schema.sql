-- MimiGuru Crafts — schema (PostgreSQL / Supabase)
-- Owner: database developer. Reconcile with Sebastian's ERD; the PHP contracts in includes/repo/ assume these names.
-- Run in Supabase → SQL Editor. Re-runnable: drops and recreates everything (wipes data!).

drop table if exists order_status_log, order_items, orders, cart_items, addresses, products, categories, users cascade;

create table users (
    id              bigint generated always as identity primary key,
    username        varchar(30)  not null,
    first_name      varchar(50)  not null,
    last_name       varchar(50)  not null,
    email           varchar(120) not null,
    contact_number  varchar(11)  not null,
    password_hash   varchar(255) not null,
    role            varchar(10)  not null default 'customer' check (role in ('customer', 'admin')),
    is_active       boolean      not null default true,
    created_at      timestamptz  not null default now()
);
create unique index users_username_key on users (lower(username));
create unique index users_email_key    on users (lower(email));

create table addresses (
    id              bigint generated always as identity primary key,
    user_id         bigint       not null references users (id) on delete cascade,
    label           varchar(30)  not null default 'Home',
    recipient_name  varchar(100) not null,
    phone           varchar(11)  not null,
    street          varchar(150) not null,
    barangay        varchar(80)  not null,
    city            varchar(80)  not null,
    province        varchar(80)  not null,
    postal_code     varchar(4),
    is_default      boolean      not null default false,
    created_at      timestamptz  not null default now()
);
create index addresses_user_idx on addresses (user_id);

create table categories (
    id          bigint generated always as identity primary key,
    name        varchar(50) not null,
    created_at  timestamptz not null default now()
);
create unique index categories_name_key on categories (lower(name));

create table products (
    id            bigint generated always as identity primary key,
    category_id   bigint        not null references categories (id) on delete restrict,
    name          varchar(100)  not null,
    description   text          not null default '',
    price         numeric(10,2) not null check (price >= 0),
    stock         integer       not null default 0 check (stock >= 0),
    image_url     text,
    qr_image_url  text,          -- owner's fixed-amount GCash/Maya QR for exactly 1 unit at this price
    is_active     boolean       not null default true,  -- false = archived (hidden from shop)
    created_at    timestamptz   not null default now(),
    updated_at    timestamptz   not null default now()
);
create index products_category_idx on products (category_id);

create table cart_items (
    id          bigint generated always as identity primary key,
    user_id     bigint       not null references users (id) on delete cascade,
    product_id  bigint       not null references products (id) on delete cascade,
    qty         integer      not null check (qty > 0),
    buyer_note  varchar(255) not null default '',
    added_at    timestamptz  not null default now(),
    unique (user_id, product_id)
);

create table orders (
    id                 bigint generated always as identity primary key,
    user_id            bigint        not null references users (id) on delete restrict,
    status             varchar(20)   not null default 'pending'
                       check (status in ('pending', 'preparing', 'ready_for_pickup', 'out_for_delivery', 'completed', 'cancelled')),
    fulfillment        varchar(10)   not null check (fulfillment in ('pickup', 'delivery')),
    payment_method     varchar(15)   not null check (payment_method in ('ewallet', 'cash_pickup')),
    payment_ref        varchar(50),
    recipient_name     varchar(100)  not null,
    phone              varchar(11)   not null,
    address_text       text,          -- copied from the address book at checkout; null for pickup
    delivery_notes     varchar(255)  not null default '',
    total              numeric(10,2) not null check (total >= 0),
    placed_at          timestamptz   not null default now(),
    status_changed_at  timestamptz   not null default now(),
    completed_at       timestamptz,
    -- business rules the database enforces too
    constraint cash_only_for_pickup   check (payment_method <> 'cash_pickup' or fulfillment = 'pickup'),
    constraint delivery_needs_address check (fulfillment <> 'delivery' or address_text is not null),
    constraint ewallet_needs_ref      check (payment_method <> 'ewallet' or payment_ref is not null),
    constraint status_matches_type    check (
        (status <> 'ready_for_pickup' or fulfillment = 'pickup') and
        (status <> 'out_for_delivery' or fulfillment = 'delivery'))
);
create index orders_user_idx      on orders (user_id);
create index orders_status_idx    on orders (status);
create index orders_placed_idx    on orders (placed_at desc);
create index orders_completed_idx on orders (completed_at) where status = 'completed';

create table order_items (
    id            bigint generated always as identity primary key,
    order_id      bigint        not null references orders (id) on delete cascade,
    product_id    bigint        not null references products (id) on delete restrict,  -- archive, don't delete
    product_name  varchar(100)  not null,   -- copied at checkout
    unit_price    numeric(10,2) not null,   -- copied at checkout
    qty           integer       not null check (qty > 0),
    line_total    numeric(10,2) not null,
    buyer_note    varchar(255)  not null default ''
);
create index order_items_order_idx   on order_items (order_id);
create index order_items_product_idx on order_items (product_id);

create table order_status_log (
    id           bigint generated always as identity primary key,
    order_id     bigint      not null references orders (id) on delete cascade,
    from_status  varchar(20),                       -- null when the order is first placed
    to_status    varchar(20) not null,
    changed_by   bigint      references users (id) on delete set null,  -- null = system (auto-complete)
    note         varchar(255) not null default '',
    changed_at   timestamptz not null default now()
);
create index order_status_log_order_idx on order_status_log (order_id);

-- keep products.updated_at current
create or replace function touch_updated_at() returns trigger language plpgsql as $$
begin
    new.updated_at := now();
    return new;
end $$;
create trigger products_touch before update on products for each row execute function touch_updated_at();
