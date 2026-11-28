-- Demo data. Made-up people and products only (professor's rule: no real customer data).
-- Replace the products with the real catalog when the owner sends it.
--
-- Demo accounts (also listed in README.md for the documentation):
--   Admin     username: owner        password: Owner#Mimi2026
--   Customer  username: demo_buyer   password: Buyer#Mimi2026

insert into users (username, first_name, last_name, email, contact_number, password_hash, role) values
  ('owner',      'Mimi',  'Guru',     'owner@mimiguru.test', '09170000001', '$2y$10$q/ce4igN7l3gAgBqXX.XdexmJg.tQJ/jm50YycQ9DK70l8io44S6K', 'admin'),
  ('demo_buyer', 'Juana', 'Dela Cruz', 'buyer@mimiguru.test', '09170000002', '$2y$10$wsxr8ZeFf5NtX/BUHPPVeOiiJguN9F7SREpvz2R/JRVWXE4ozRXAG', 'customer');

insert into addresses (user_id, label, recipient_name, phone, street, barangay, city, province, postal_code, is_default)
select id, 'Home', 'Juana Dela Cruz', '09170000002', '12 Sampaguita St', 'San Roque', 'Marikina', 'Metro Manila', '1801', true
from users where username = 'demo_buyer';

insert into categories (name) values
  ('Crochet Plushies'), ('Keychains'), ('Bags & Pouches'), ('Hair Accessories'), ('Home Decor');

insert into products (category_id, name, description, price, stock)
select c.id, p.name, p.description, p.price, p.stock
from (values
  ('Crochet Plushies', 'Mimi Bear Plushie (Small)',  'Hand-crocheted bear, about 15 cm tall.',          450.00, 12),
  ('Crochet Plushies', 'Mimi Bear Plushie (Large)',  'Hand-crocheted bear, about 30 cm tall.',          890.00,  4),
  ('Crochet Plushies', 'Bunny Amigurumi',            'Soft cotton bunny with a ribbon collar.',         520.00,  8),
  ('Keychains',        'Mini Bear Keychain',         'Pocket-size bear on a gold-tone ring.',           150.00, 30),
  ('Keychains',        'Strawberry Keychain',        'Crocheted strawberry charm.',                     120.00, 25),
  ('Bags & Pouches',   'Granny Square Tote',         'Roomy tote made from colorful granny squares.',   980.00,  3),
  ('Bags & Pouches',   'Coin Pouch',                 'Zippered pouch for coins and cards.',             220.00, 15),
  ('Hair Accessories', 'Crochet Scrunchie Set of 3', 'Three scrunchies in pastel colors.',              180.00, 20),
  ('Home Decor',       'Flower Coaster Set of 4',    'Daisy coasters for mugs and glasses.',            260.00, 10),
  ('Home Decor',       'Mini Succulent Pot',         'Crocheted succulent that never needs watering.',  200.00,  0)
) as p(category, name, description, price, stock)
join categories c on c.name = p.category;

-- Three sample orders so the dashboard and sales report have something to show.
do $$
declare
    buyer   bigint := (select id from users where username = 'demo_buyer');
    admin   bigint := (select id from users where username = 'owner');
    bear    products%rowtype;
    chain   products%rowtype;
    tote    products%rowtype;
    o1 bigint; o2 bigint; o3 bigint;
begin
    select * into bear  from products where name = 'Mimi Bear Plushie (Small)';
    select * into chain from products where name = 'Mini Bear Keychain';
    select * into tote  from products where name = 'Granny Square Tote';

    -- completed pickup order, 5 days ago
    insert into orders (user_id, status, fulfillment, payment_method, recipient_name, phone, total, placed_at, status_changed_at, completed_at)
    values (buyer, 'completed', 'pickup', 'cash_pickup', 'Juana Dela Cruz', '09170000002', bear.price * 2 + chain.price,
            now() - interval '6 days', now() - interval '5 days', now() - interval '5 days')
    returning id into o1;
    insert into order_items (order_id, product_id, product_name, unit_price, qty, line_total, buyer_note) values
      (o1, bear.id,  bear.name,  bear.price,  2, bear.price * 2, 'One pink ribbon, one blue please'),
      (o1, chain.id, chain.name, chain.price, 1, chain.price,    '');
    insert into order_status_log (order_id, from_status, to_status, changed_by, changed_at) values
      (o1, null, 'pending', buyer, now() - interval '6 days'),
      (o1, 'pending', 'preparing', admin, now() - interval '6 days' + interval '2 hours'),
      (o1, 'preparing', 'ready_for_pickup', admin, now() - interval '5 days' - interval '3 hours'),
      (o1, 'ready_for_pickup', 'completed', admin, now() - interval '5 days');

    -- delivery order being prepared
    insert into orders (user_id, status, fulfillment, payment_method, payment_ref, recipient_name, phone, address_text, delivery_notes, total, placed_at, status_changed_at)
    values (buyer, 'preparing', 'delivery', 'ewallet', '1009 234 567890', 'Juana Dela Cruz', '09170000002',
            '12 Sampaguita St, Brgy San Roque, Marikina, Metro Manila 1801', 'Leave with the guard', tote.price,
            now() - interval '1 day', now() - interval '20 hours')
    returning id into o2;
    insert into order_items (order_id, product_id, product_name, unit_price, qty, line_total) values
      (o2, tote.id, tote.name, tote.price, 1, tote.price);
    insert into order_status_log (order_id, from_status, to_status, changed_by, changed_at) values
      (o2, null, 'pending', buyer, now() - interval '1 day'),
      (o2, 'pending', 'preparing', admin, now() - interval '20 hours');

    -- fresh pending order
    insert into orders (user_id, status, fulfillment, payment_method, payment_ref, recipient_name, phone, total)
    values (buyer, 'pending', 'pickup', 'ewallet', '1009 876 543210', 'Juana Dela Cruz', '09170000002', chain.price * 3)
    returning id into o3;
    insert into order_items (order_id, product_id, product_name, unit_price, qty, line_total) values
      (o3, chain.id, chain.name, chain.price, 3, chain.price * 3);
    insert into order_status_log (order_id, from_status, to_status, changed_by) values
      (o3, null, 'pending', buyer);
end $$;
