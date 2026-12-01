-- mimiguru schema (supabase / postgres)
-- based on Jiro's MySQL design + ERD, ported to postgres and matched to our php names
-- run the files in order: 01 schema, 02 triggers, 03 views, 04 functions, 05 security, 06 storage, 07 cron, 08 seed
-- WARNING: running this again deletes all the data

drop table if exists order_status_log, order_items, orders, cart_items, addresses, products, categories, users cascade;

create table users (
    id              bigint generated always as identity primary key,
    username        varchar(30)  not null check (username ~ '^[A-Za-z0-9_]{3,30}$'),
    first_name      varchar(50)  not null,
    last_name       varchar(50)  not null,
    email           varchar(120) not null,
    contact_number  varchar(11)  not null check (contact_number ~ '^09[0-9]{9}$'),
    password_hash   varchar(255) not null,
    role            varchar(10)  not null default 'customer' check (role in ('customer', 'admin')),
    is_active       boolean      not null default true,   -- false = admin deactivated them, can't log in
    created_at      timestamptz  not null default now(),
    updated_at      timestamptz  not null default now()
);
create unique index users_username_key on users (lower(username));
create unique index users_email_key    on users (lower(email));

create table addresses (
    id              bigint generated always as identity primary key,
    user_id         bigint       not null references users (id) on delete cascade,
    label           varchar(30)  not null default 'Home',
    recipient_name  varchar(100) not null,
    phone           varchar(11)  not null check (phone ~ '^09[0-9]{9}$'),
    street          varchar(150) not null,
    barangay        varchar(80)  not null,
    city            varchar(80)  not null,
    province        varchar(80)  not null,
    postal_code     varchar(4)   check (postal_code ~ '^[0-9]{4}$'),
    is_default      boolean      not null default false,
    created_at      timestamptz  not null default now(),
    updated_at      timestamptz  not null default now()
);
create index addresses_user_idx on addresses (user_id);
-- only 1 default address per user
create unique index addresses_one_default on addresses (user_id) where is_default;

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
    price         numeric(10,2) not null check (price > 0),
    stock         integer       not null default 0 check (stock >= 0),
    image_url     text,
    qr_image_url  text,          -- owner's gcash/maya QR with the price already set (for 1 pc)
    is_active     boolean       not null default true,  -- false = archived
    created_at    timestamptz   not null default now(),
    updated_at    timestamptz   not null default now()
);
create index products_category_idx on products (category_id);
create index products_active_idx   on products (created_at desc) where is_active;

create table cart_items (
    id          bigint generated always as identity primary key,
    user_id     bigint       not null references users (id) on delete cascade,
    product_id  bigint       not null references products (id) on delete cascade,
    qty         integer      not null check (qty > 0),
    buyer_note  varchar(255) not null default '',
    added_at    timestamptz  not null default now(),
    unique (user_id, product_id)
);
create index cart_items_product_idx on cart_items (product_id);

create table orders (
    id                 bigint generated always as identity primary key,
    user_id            bigint        not null references users (id) on delete restrict,
    status             varchar(20)   not null default 'pending'
                       check (status in ('pending', 'preparing', 'ready_for_pickup', 'out_for_delivery', 'completed', 'cancelled')),
    fulfillment        varchar(10)   not null check (fulfillment in ('pickup', 'delivery')),
    payment_method     varchar(15)   not null check (payment_method in ('ewallet', 'cash_pickup')),
    payment_ref        varchar(50),
    recipient_name     varchar(100)  not null,
    phone              varchar(11)   not null check (phone ~ '^09[0-9]{9}$'),
    address_text       text,          -- copied from the address book, null if pickup
    delivery_notes     varchar(255)  not null default '',
    total              numeric(10,2) not null default 0 check (total >= 0),
    placed_at          timestamptz   not null default now(),
    status_changed_at  timestamptz   not null default now(),
    completed_at       timestamptz,
    -- rules so bad data can't get in even if the php misses it
    constraint cash_only_for_pickup   check (payment_method <> 'cash_pickup' or fulfillment = 'pickup'),
    constraint delivery_needs_address check (fulfillment <> 'delivery' or nullif(btrim(address_text), '') is not null),
    constraint ewallet_needs_ref      check (payment_method <> 'ewallet' or nullif(btrim(payment_ref), '') is not null),
    constraint status_matches_type    check (
        (status <> 'ready_for_pickup' or fulfillment = 'pickup') and
        (status <> 'out_for_delivery' or fulfillment = 'delivery')),
    constraint completed_has_date     check (status <> 'completed' or completed_at is not null)
);
create index orders_user_idx      on orders (user_id, placed_at desc);
create index orders_status_idx    on orders (status);
create index orders_placed_idx    on orders (placed_at desc);
create index orders_completed_idx on orders (completed_at) where status = 'completed';

create table order_items (
    id            bigint generated always as identity primary key,
    order_id      bigint        not null references orders (id) on delete cascade,
    product_id    bigint        not null references products (id) on delete restrict,  -- archive products instead of deleting
    product_name  varchar(100)  not null,   -- copied so old orders stay the same
    unit_price    numeric(10,2) not null check (unit_price > 0),   -- even if the price changes later
    qty           integer       not null check (qty > 0),
    line_total    numeric(10,2) not null,   -- set by a trigger
    buyer_note    varchar(255)  not null default ''
);
create index order_items_order_idx   on order_items (order_id);
create index order_items_product_idx on order_items (product_id);

-- filled by triggers, never insert into this by hand
create table order_status_log (
    id           bigint generated always as identity primary key,
    order_id     bigint      not null references orders (id) on delete cascade,
    from_status  varchar(20),                       -- null on the first entry
    to_status    varchar(20) not null,
    changed_by   bigint      references users (id) on delete set null,  -- null = system (auto complete)
    note         varchar(255) not null default '',
    changed_at   timestamptz not null default now()
);
create index order_status_log_order_idx on order_status_log (order_id, changed_at);
create index order_status_log_user_idx  on order_status_log (changed_by);
