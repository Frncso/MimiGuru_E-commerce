-- image buckets. anyone can view (shop needs it), only our php can upload
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values
    ('product-images', 'product-images', true, 2097152, array['image/jpeg', 'image/png', 'image/webp']),
    ('payment-qr',     'payment-qr',     true, 2097152, array['image/jpeg', 'image/png', 'image/webp'])
on conflict (id) do nothing;

-- after this, upload the store QR (no fixed amount) to payment-qr/store/ and put its url in STORE_QR_URL
