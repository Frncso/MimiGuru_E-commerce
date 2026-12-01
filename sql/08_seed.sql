-- sample data, all fake (no real customer info per the project rules)
-- replace the products once we get the real list from the owner
--
-- demo accounts:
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

-- 3 sample orders so the dashboard and sales report aren't empty
-- made with the real functions (the triggers only let orders start as pending), then moved back in time
do $$
declare
    buyer   bigint := (select id from users where username = 'demo_buyer');
    admin   bigint := (select id from users where username = 'owner');
    bear    bigint := (select id from products where name = 'Mimi Bear Plushie (Small)');
    chain   bigint := (select id from products where name = 'Mini Bear Keychain');
    tote    bigint := (select id from products where name = 'Granny Square Tote');
    o1 bigint; o2 bigint; o3 bigint;
begin
    -- completed pickup order, 5 days ago
    o1 := order_place(buyer, 'pickup', 'cash_pickup', null, 'Juana Dela Cruz', '09170000002', null, '',
        jsonb_build_array(
            jsonb_build_object('product_id', bear,  'qty', 2, 'buyer_note', 'One pink ribbon, one blue please'),
            jsonb_build_object('product_id', chain, 'qty', 1)), false);
    perform order_set_status(o1, 'pending', 'preparing', admin, 'admin');
    perform order_set_status(o1, 'preparing', 'ready_for_pickup', admin, 'admin');
    perform order_set_status(o1, 'ready_for_pickup', 'completed', admin, 'admin');
    update orders set placed_at = now() - interval '6 days', status_changed_at = now() - interval '5 days',
                      completed_at = now() - interval '5 days'
     where id = o1;
    update order_status_log set changed_at = now() - case to_status
            when 'pending'          then interval '6 days'
            when 'preparing'        then interval '6 days' - interval '2 hours'
            when 'ready_for_pickup' then interval '5 days' + interval '3 hours'
            else interval '5 days' end
     where order_id = o1;

    -- delivery order being prepared
    o2 := order_place(buyer, 'delivery', 'ewallet', '1009 234 567890', 'Juana Dela Cruz', '09170000002',
        '12 Sampaguita St, Brgy San Roque, Marikina, Metro Manila 1801', 'Leave with the guard',
        jsonb_build_array(jsonb_build_object('product_id', tote, 'qty', 1)), false);
    perform order_set_status(o2, 'pending', 'preparing', admin, 'admin');
    update orders set placed_at = now() - interval '1 day', status_changed_at = now() - interval '20 hours' where id = o2;
    update order_status_log set changed_at = now() - case to_status when 'pending' then interval '1 day' else interval '20 hours' end
     where order_id = o2;

    -- fresh pending order
    o3 := order_place(buyer, 'pickup', 'ewallet', '1009 876 543210', 'Juana Dela Cruz', '09170000002', null, '',
        jsonb_build_array(jsonb_build_object('product_id', chain, 'qty', 3)), false);
end $$;
