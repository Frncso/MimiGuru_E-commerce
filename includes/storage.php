<?php
/**
 * Uploads to Supabase Storage. Used for product photos and the owner's payment QR images.
 * Render's disk is wiped on every deploy, so uploaded files must NOT be saved to the server.
 *
 *   $url = storage_upload_image($_FILES['image'], 'product-images', 'products');
 *
 * Throws InvalidArgumentException for a bad file (show the message to the user)
 * and RuntimeException if Supabase refuses the upload.
 */
const STORAGE_MAX_BYTES = 2 * 1024 * 1024;
const STORAGE_ALLOWED_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** True when the form included a file in this field. */
function has_upload(string $field): bool
{
    return isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function storage_upload_image(array $file, string $bucket, string $folder): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The image did not upload. Try again with a JPG, PNG or WebP under 2 MB.');
    }
    if ($file['size'] > STORAGE_MAX_BYTES) {
        throw new InvalidArgumentException('The image is larger than 2 MB. Resize it and try again.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(STORAGE_ALLOWED_TYPES[$mime])) {
        throw new InvalidArgumentException('Only JPG, PNG or WebP images are allowed.');
    }

    $base = config('SUPABASE_URL');
    $key = config('SUPABASE_SECRET_KEY');
    if ($base === '' || $key === '') {
        throw new RuntimeException('Supabase Storage settings are missing (SUPABASE_URL, SUPABASE_SECRET_KEY).');
    }

    $path = trim($folder, '/') . '/' . date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . STORAGE_ALLOWED_TYPES[$mime];

    $ch = curl_init("{$base}/storage/v1/object/{$bucket}/{$path}");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => file_get_contents($file['tmp_name']),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'apikey: ' . $key,
            'Authorization: Bearer ' . $key,
            'Content-Type: ' . $mime,
            'x-upsert: false',
        ],
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($body === false || $status >= 300) {
        error_log("Supabase upload failed ({$status}): " . ($body ?: $curlError));
        throw new RuntimeException('The image could not be saved right now. Try again in a moment.');
    }

    return storage_public_url($bucket, $path);
}

function storage_public_url(string $bucket, string $path): string
{
    return config('SUPABASE_URL') . "/storage/v1/object/public/{$bucket}/{$path}";
}
