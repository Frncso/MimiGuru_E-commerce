<?php
// image uploads to supabase storage (product photos + payment QRs)
// we can't save uploads on render because its disk resets every deploy
//
// $url = storage_upload_image($_FILES['image'], 'product-images', 'products');
// InvalidArgumentException = bad file (show the message), RuntimeException = supabase problem

const STORAGE_MAX_BYTES = 2 * 1024 * 1024;
const STORAGE_ALLOWED_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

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
    // check the real file type, not just the extension
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(STORAGE_ALLOWED_TYPES[$mime])) {
        throw new InvalidArgumentException('Only JPG, PNG or WebP images are allowed.');
    }

    $base = config('SUPABASE_URL');
    $key = config('SUPABASE_SECRET_KEY');
    $path = trim($folder, '/') . '/' . date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . STORAGE_ALLOWED_TYPES[$mime];

    if ($base === '' || $key === '') {
        // on your own laptop with no supabase keys: keep the file in assets/uploads/ (ignored by git)
        // render's disk resets every deploy, so production always needs the keys
        if (config('APP_ENV') === 'production') {
            throw new RuntimeException('Supabase Storage settings are missing (SUPABASE_URL, SUPABASE_SECRET_KEY).');
        }
        $target = APP_ROOT . "/assets/uploads/{$bucket}/{$path}";
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0775, true) || !move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('The image could not be saved in assets/uploads. Check the folder permissions.');
        }
        return url("assets/uploads/{$bucket}/{$path}");
    }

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
