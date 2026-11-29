# Running it on your laptop (XAMPP)

Takes around 15 minutes, only once.

## 1. Get the code

Clone the repo into `htdocs\MimiGuru` so it opens at `http://localhost/MimiGuru/`. Any other folder name works too, the site figures out its own folder.

## 2. Turn on Postgres in XAMPP

XAMPP has it turned off by default.

1. Open `php.ini` (XAMPP Control Panel → Apache → Config → PHP (php.ini)).
2. Find these 2 lines and delete the `;` at the start:
   ```
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Restart Apache.

Check:

```powershell
E:\xampp\php\php.exe -m | Select-String pgsql
```

You should see `pdo_pgsql` and `pgsql`.

If image uploads later say "SSL certificate problem": download `cacert.pem` from https://curl.se/docs/caextract.html into `E:\xampp\php\extras\ssl\`, add these to php.ini, and restart Apache:

```
curl.cainfo = "E:\xampp\php\extras\ssl\cacert.pem"
openssl.cafile = "E:\xampp\php\extras\ssl\cacert.pem"
```

## 3. Add your settings

```powershell
Copy-Item config.local.sample.php config.local.php
```

Fill it in with what Ezekiel sends you by DM. Where they come from in Supabase:

| Setting | Where |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_USER` | Connect → **Session pooler** (NOT direct connection) |
| `DB_PASS` | the database password from when the project was made |
| `SUPABASE_URL` | Project Settings → API → Project URL |
| `SUPABASE_SECRET_KEY` | Project Settings → API Keys → secret / service_role key. Server only, never in JS or Git |
| `STORE_QR_URL` | link of the store QR in the `payment-qr` bucket |

`config.local.php` is git-ignored. Still, check GitHub Desktop before every commit. It should never show up there.

## 4. Check it

Open `http://localhost/MimiGuru/health.php`. You want:

```json
"pdo_pgsql": true,
"database": "ok (…)",
"tables": 8
```

Then log in with a demo account from the README.

## FE: no database needed

`http://localhost/MimiGuru/dev/preview.php` shows every view with fake data.

## Problems

| You see | Fix |
|---|---|
| `could not find driver` | step 2 again, and restart Apache |
| `Network is unreachable` or it times out | you used the direct connection host, use the Session pooler one |
| `password authentication failed` | `DB_USER` should be `postgres.<project-ref>`, not just `postgres` |
| `Tenant or user not found` | wrong region in the host, copy it again from Session pooler |
| "isn't built yet" page | normal, that page's ticket isn't done yet |
| a page you just built says Not Found | check the route is in `.htaccess`, and that `LoadModule rewrite_module` in `E:\xampp\apache\conf\httpd.conf` has no `#` in front |
| links go to `localhost/products` instead of `localhost/MimiGuru/products` | add `'BASE_URL' => '/MimiGuru'` to `config.local.php` |
| project is "paused" | Supabase pauses free projects after a week of no use, restore it in the dashboard |
