-- Public image buckets. Anyone can VIEW the images (the shop needs that);
-- only PHP, using the secret key, can upload.
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values
    ('product-images', 'product-images', true, 2097152, array['image/jpeg', 'image/png', 'image/webp']),
    ('payment-qr',     'payment-qr',     true, 2097152, array['image/jpeg', 'image/png', 'image/webp'])
on conflict (id) do nothing;

-- After running this: upload the owner's open-amount store QR to payment-qr/store/ in the dashboard
-- and put its public URL in STORE_QR_URL.
