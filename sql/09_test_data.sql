-- more test data, LOCAL ONLY (sql/local_setup.sql runs it after 08). don't run this on supabase
-- everything here is made up: names, emails, numbers and addresses aren't real people
--
-- what you get:
--   - 2 more categories and 17 more products (some low stock, 1 sold out, 1 archived)
--   - 6 more customers, all with the password  Test#Mimi2026
--   - demo_buyer has an order in EVERY status, 2 addresses and 2 things in the cart,
--     so every screen (order tracking, address book, cart) has something to show
--   - about 45 orders from the other customers over the last 30 days, for the sales report and best sellers
--
-- test accounts (password Test#Mimi2026 for all of these):
--   bea_santos, migs_reyes, carla_mendoza, paolo_garcia, nina_villanueva, jm_bautista

-- ---------- catalog ----------

insert into categories (name) values ('Hats & Beanies'), ('Flowers & Bouquets');

insert into products (category_id, name, description, price, stock)
select c.id, p.name, p.description, p.price, p.stock
from (values
  ('Hats & Beanies',     'Frog Bucket Hat',          E'Green bucket hat with little frog eyes on top.\nFits most adults, stretchy cotton blend.', 650.00, 9),
  ('Hats & Beanies',     'Strawberry Bucket Hat',    E'Red bucket hat with tiny white seeds and a leafy brim.', 650.00, 6),
  ('Hats & Beanies',     'Leaf-Top Beanie',          'Chunky ribbed beanie with a little sprout on top.',                 550.00, 14),
  ('Hats & Beanies',     'Cat Ear Beanie',           'Warm beanie with pointy cat ears. Ask for any color in the note.',  520.00, 3),
  ('Flowers & Bouquets', 'Tulip Bouquet (3 stems)',  'Three crochet tulips wrapped in kraft paper. They never wilt.',      380.00, 20),
  ('Flowers & Bouquets', 'Rose Bouquet (6 stems)',   'Six roses with leaves and a satin ribbon. Good for monthsaries.',   720.00, 8),
  ('Flowers & Bouquets', 'Sunflower Single Stem',    'One big sunflower, about 35 cm long.',                             150.00, 40),
  ('Flowers & Bouquets', 'Lily of the Valley Pot',   'Small potted lily of the valley for your desk.',                    300.00, 5),
  ('Crochet Plushies',   'Octopus Plushie',          'Palm-size octopus with curly legs.',                                380.00, 18),
  ('Crochet Plushies',   'Frog Plushie',             'Chubby frog that sits on your monitor.',                            420.00, 11),
  ('Keychains',          'Mini Tulip Keychain',      'One tiny tulip on a keyring.',                                      120.00, 35),
  ('Bags & Pouches',     'Phone Sling Bag',          'Crossbody bag that fits most phones, adjustable strap.',            450.00, 7),
  ('Bags & Pouches',     'Bucket Bag',               'Drawstring bucket bag with a cotton lining.',                     1150.00, 2),
  ('Bags & Pouches',     'Cloud Coin Purse',         'Cloud-shaped coin purse with a zipper.',                            250.00, 12),
  ('Hair Accessories',   'Claw Clip Cover',          'Daisy cover for your claw clip.',                                    90.00, 50),
  ('Hair Accessories',   'Bandana Kerchief',         'Triangle kerchief with ties, lacy edges.',                          280.00, 10),
  ('Home Decor',         'Cup Cozy',                 'Sleeve for your iced coffee cup, keeps your hands dry.',            160.00, 0)
) as p(category, name, description, price, stock)
join categories c on c.name = p.category;

-- archived product, so the "no longer available" bits can be tested
insert into products (category_id, name, description, price, stock, is_active)
select id, 'Christmas Tree Ornament', 'Last season''s ornament.', 180.00, 4, false
from categories where name = 'Home Decor';

-- ---------- customers ----------

insert into users (username, first_name, last_name, email, contact_number, password_hash) values
  ('bea_santos',      'Bea',      'Santos',     'bea.santos@mimiguru.test',      '09171234501', '$2y$10$O7t8gxXtQbjj72TlM4bttO/TndGQxPXXlcsTOxB0Vy6HUjvoH8pGy'),
  ('migs_reyes',      'Miguel',   'Reyes',      'migs.reyes@mimiguru.test',      '09181234502', '$2y$10$O7t8gxXtQbjj72TlM4bttO/TndGQxPXXlcsTOxB0Vy6HUjvoH8pGy'),
  ('carla_mendoza',   'Carla',    'Mendoza',    'carla.mendoza@mimiguru.test',   '09191234503', '$2y$10$O7t8gxXtQbjj72TlM4bttO/TndGQxPXXlcsTOxB0Vy6HUjvoH8pGy'),
  ('paolo_garcia',    'Paolo',    'Garcia',     'paolo.garcia@mimiguru.test',    '09201234504', '$2y$10$O7t8gxXtQbjj72TlM4bttO/TndGQxPXXlcsTOxB0Vy6HUjvoH8pGy'),
  ('nina_villanueva', 'Nina',     'Villanueva', 'nina.villanueva@mimiguru.test', '09211234505', '$2y$10$O7t8gxXtQbjj72TlM4bttO/TndGQxPXXlcsTOxB0Vy6HUjvoH8pGy'),
  ('jm_bautista',     'John Mark','Bautista',   'jm.bautista@mimiguru.test',     '09221234506', '$2y$10$O7t8gxXtQbjj72TlM4bttO/TndGQxPXXlcsTOxB0Vy6HUjvoH8pGy');

-- spread the sign up dates out a bit
update users set created_at = now() - (interval '1 day' * (40 - id)) where role = 'customer';

insert into addresses (user_id, label, recipient_name, phone, street, barangay, city, province, postal_code, is_default)
select u.id, a.label, a.recipient, a.phone, a.street, a.barangay, a.city, a.province, a.postal, a.is_default
from (values
  ('demo_buyer',      'Office', 'Juana Dela Cruz',   '09170000002', 'Unit 5B, 88 Ortigas Ave', 'San Antonio',   'Pasig',          'Metro Manila', '1605', false),
  ('bea_santos',      'Home',   'Bea Santos',        '09171234501', '45 Kamias Rd',            'Pinyahan',      'Quezon City',    'Metro Manila', '1100', true),
  ('migs_reyes',      'Home',   'Miguel Reyes',      '09181234502', '7 Rizal St',              'Poblacion',     'Taytay',         'Rizal',        '1920', true),
  ('migs_reyes',      'Dorm',   'Miguel Reyes',      '09181234502', 'Rm 304, 1200 P. Noval St','Sampaloc',      'Manila',         'Metro Manila', '1008', false),
  ('carla_mendoza',   'Home',   'Carla Mendoza',     '09191234503', '19 Acacia Lane',          'Talon Dos',     'Las Pinas',      'Metro Manila', '1747', true),
  ('paolo_garcia',    'Home',   'Paolo Garcia',      '09201234504', 'Blk 3 Lot 12, Villa Verde','Molino III',   'Bacoor',         'Cavite',       '4102', true),
  ('nina_villanueva', 'Home',   'Nina Villanueva',   '09211234505', '221 Mabini St',           'Barangay 2',    'San Fernando',   'Pampanga',     '2000', true),
  ('jm_bautista',     'Mom',    'Liza Bautista',     '09221234599', '3 Narra St',              'Malanday',      'Marikina',       'Metro Manila', '1805', true)
) as a(username, label, recipient, phone, street, barangay, city, province, postal, is_default)
join users u on u.username = a.username;

-- ---------- orders ----------

-- moves an order's dates back in time. the status log entries get spread out between placed and the last change
create function pg_temp.backdate(p_order bigint, p_placed interval, p_changed interval) returns void
language plpgsql as $$
declare
    n int;
begin
    update orders
       set placed_at = now() - p_placed,
           status_changed_at = now() - p_changed,
           completed_at = case when status = 'completed' then now() - p_changed end
     where id = p_order;

    select count(*) into n from order_status_log where order_id = p_order;
    update order_status_log l
       set changed_at = now() - p_placed + (p_placed - p_changed) * (r.pos - 1) / greatest(n - 1, 1)
      from (select id, row_number() over (order by id) as pos from order_status_log where order_id = p_order) r
     where l.id = r.id;
end $$;

do $$
declare
    admin  bigint := (select id from users where username = 'owner');
    buyer  bigint := (select id from users where username = 'demo_buyer');
    office text   := '12 Sampaguita St, Brgy San Roque, Marikina, Metro Manila 1801';
    o      bigint;
begin
    -- demo_buyer: one order per status that 08 doesn't have yet

    -- pending delivery with 3 items (like the mockup)
    o := order_place(buyer, 'delivery', 'ewallet', '1012 345 678901', 'Juana Dela Cruz', '09170000002', office, 'Please call when you''re outside',
        jsonb_build_array(
            jsonb_build_object('product_id', (select id from products where name = 'Frog Bucket Hat'),         'qty', 1, 'buyer_note', 'Green'),
            jsonb_build_object('product_id', (select id from products where name = 'Tulip Bouquet (3 stems)'), 'qty', 2, 'buyer_note', 'Pink'),
            jsonb_build_object('product_id', (select id from products where name = 'Leaf-Top Beanie'),         'qty', 3, 'buyer_note', 'Dark green')), false);
    perform pg_temp.backdate(o, interval '2 hours', interval '2 hours');

    -- out for delivery for 2 days, so it says "auto-completes in 5 days"
    o := order_place(buyer, 'delivery', 'ewallet', '1012 222 333444', 'Juana Dela Cruz', '09170000002', office, '',
        jsonb_build_array(
            jsonb_build_object('product_id', (select id from products where name = 'Octopus Plushie'), 'qty', 1, 'buyer_note', 'Purple'),
            jsonb_build_object('product_id', (select id from products where name = 'Mini Tulip Keychain'), 'qty', 2)), false);
    perform order_set_status(o, 'pending', 'preparing', admin, 'admin');
    perform order_set_status(o, 'preparing', 'out_for_delivery', admin, 'admin');
    perform pg_temp.backdate(o, interval '4 days', interval '2 days');

    -- ready for pickup
    o := order_place(buyer, 'pickup', 'cash_pickup', null, 'Juana Dela Cruz', '09170000002', null, '',
        jsonb_build_array(jsonb_build_object('product_id', (select id from products where name = 'Rose Bouquet (6 stems)'), 'qty', 1, 'buyer_note', 'Red with white ribbon')), false);
    perform order_set_status(o, 'pending', 'preparing', admin, 'admin');
    perform order_set_status(o, 'preparing', 'ready_for_pickup', admin, 'admin');
    perform pg_temp.backdate(o, interval '3 days', interval '1 day');

    -- completed delivery, confirmed by the buyer
    o := order_place(buyer, 'delivery', 'ewallet', '1011 999 888777', 'Juana Dela Cruz', '09170000002', office, '',
        jsonb_build_array(jsonb_build_object('product_id', (select id from products where name = 'Strawberry Bucket Hat'), 'qty', 1, 'buyer_note', 'Red')), false);
    perform order_set_status(o, 'pending', 'preparing', admin, 'admin');
    perform order_set_status(o, 'preparing', 'out_for_delivery', admin, 'admin');
    perform order_set_status(o, 'out_for_delivery', 'completed', buyer, 'customer');
    perform pg_temp.backdate(o, interval '12 days', interval '9 days');

    -- cancelled by the buyer
    o := order_place(buyer, 'pickup', 'ewallet', '1010 111 222333', 'Juana Dela Cruz', '09170000002', null, '',
        jsonb_build_array(jsonb_build_object('product_id', (select id from products where name = 'Cat Ear Beanie'), 'qty', 1, 'buyer_note', 'Black')), false);
    perform order_set_status(o, 'pending', 'cancelled', buyer, 'customer');
    perform pg_temp.backdate(o, interval '15 days', interval '15 days' - interval '30 minutes');

    -- cart
    perform cart_add(buyer, (select id from products where name = 'Frog Plushie'), 1, 'Light green please');
    perform cart_add(buyer, (select id from products where name = 'Sunflower Single Stem'), 3, '');
end $$;

-- the other customers: random but the same every time (setseed)
do $$
declare
    admin     bigint := (select id from users where username = 'owner');
    cust      record;
    o         bigint;
    lines     jsonb;
    days_ago  numeric;
    roll      double precision;
    is_pickup boolean;
    addr      text;
    i         int;
begin
    perform setseed(0.42);

    for i in 1..45 loop
        select u.id, u.first_name || ' ' || u.last_name as name, u.contact_number
          into cust
          from users u
         where u.role = 'customer' and u.username <> 'demo_buyer'
         order by random() limit 1;

        -- 1 to 3 different in-stock products
        select jsonb_agg(jsonb_build_object('product_id', p.id, 'qty', 1 + floor(random() * 2)::int))
          into lines
          from (select id from products where is_active and stock >= 6 order by random() limit 1 + floor(random() * 3)::int) p;

        is_pickup := random() < 0.4;
        select street || ', Brgy ' || barangay || ', ' || city || ', ' || province || ' ' || coalesce(postal_code, '')
          into addr
          from addresses where user_id = cust.id and is_default;

        o := order_place(cust.id,
            case when is_pickup then 'pickup' else 'delivery' end,
            case when is_pickup and random() < 0.5 then 'cash_pickup' else 'ewallet' end,
            '10' || lpad(floor(random() * 1e11)::bigint::text, 11, '0'),
            cust.name, cust.contact_number,
            case when is_pickup then null else addr end,
            '', lines, false);
        -- cash orders don't have a ref number
        update orders set payment_ref = null where id = o and payment_method = 'cash_pickup';

        days_ago := 1 + floor(random() * 29);
        roll := random();

        if roll < 0.10 then
            perform order_set_status(o, 'pending', 'cancelled', admin, 'admin');
            perform pg_temp.backdate(o, interval '1 day' * days_ago, interval '1 day' * days_ago - interval '3 hours');
        else
            perform order_set_status(o, 'pending', 'preparing', admin, 'admin');
            if is_pickup then
                perform order_set_status(o, 'preparing', 'ready_for_pickup', admin, 'admin');
                perform order_set_status(o, 'ready_for_pickup', 'completed', admin, 'admin');
            else
                perform order_set_status(o, 'preparing', 'out_for_delivery', admin, 'admin');
                perform order_set_status(o, 'out_for_delivery', 'completed', cust.id, 'customer');
            end if;
            perform pg_temp.backdate(o, interval '1 day' * days_ago, interval '1 day' * greatest(days_ago - 2, 0) + interval '5 hours');
        end if;
    end loop;

    -- a few still in progress so the admin dashboard has work to do
    for cust in select id, first_name || ' ' || last_name as name, contact_number from users
                 where username in ('bea_santos', 'migs_reyes', 'carla_mendoza') loop
        o := order_place(cust.id, 'pickup', 'ewallet', '1013 ' || cust.id || '00 112233', cust.name, cust.contact_number, null, '',
            jsonb_build_array(jsonb_build_object('product_id', (select id from products where name = 'Tulip Bouquet (3 stems)'), 'qty', 1)), false);
        perform pg_temp.backdate(o, interval '5 hours', interval '5 hours');
    end loop;
end $$;
