# Local setup (XAMPP on Windows)

About 15 minutes. Do this once.

## 1. Get the code

Clone the GitHub repo into `E:\xampp\htdocs\MimiGuru` (or your own `htdocs\MimiGuru`), so the site opens at `http://localhost/MimiGuru/`.

## 2. Turn on PostgreSQL in XAMPP's PHP

XAMPP ships with the Postgres driver switched off.

1. Open `E:\xampp\php\php.ini` (XAMPP Control Panel → Apache → Config → PHP (php.ini)).
2. Find these two lines and remove the `;` at the start:
   ```
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Image uploads to Supabase use HTTPS through curl. If uploads fail with "SSL certificate problem", download `cacert.pem` from https://curl.se/docs/caextract.html into `E:\xampp\php\extras\ssl\` and set:
   ```
   curl.cainfo = "E:\xampp\php\extras\ssl\cacert.pem"
   openssl.cafile = "E:\xampp\php\extras\ssl\cacert.pem"
   ```
4. Restart Apache in the XAMPP Control Panel.

Check it worked:

```powershell
E:\xampp\php\php.exe -m | Select-String pgsql
```

You should see `pdo_pgsql` and `pgsql`.

## 3. Add your settings

```powershell
Copy-Item config.local.sample.php config.local.php
```

Fill `config.local.php` with the values the lead sends you privately. Where they come from:

| Setting | Supabase dashboard |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_USER` | Connect → **Session pooler** (not "Direct connection": that one needs IPv6) |
| `DB_PASS` | The database password chosen when the project was created |
| `SUPABASE_URL` | Project Settings → API → Project URL |
| `SUPABASE_SECRET_KEY` | Project Settings → API Keys → secret / `service_role` key. **Server only. Never in JavaScript, never in Git.** |
| `STORE_QR_URL` | Public URL of the store QR in the `payment-qr` bucket |

`config.local.php` is in `.gitignore`. Run `git status` before every commit to make sure it never shows up.

## 4. Check the connection

Open `http://localhost/MimiGuru/health.php`. You want:

```json
"pdo_pgsql": true,
"database": "ok (…)",
"tables": 8
```

Then log in at `http://localhost/MimiGuru/login` with a demo account from the README.

## 5. Front-end only: preview views without a database

`http://localhost/MimiGuru/dev/preview.php` renders every view with sample data from `dev/fixtures.php`.

## Troubleshooting

| You see | Fix |
|---|---|
| `could not find driver` | Step 2: extension still commented out, or Apache not restarted |
| `Network is unreachable` / timeout | You used the Direct connection host. Use the Session pooler host. |
| `password authentication failed` | `DB_USER` must be the pooler username, `postgres.<project-ref>`, not just `postgres` |
| `Tenant or user not found` | Wrong region in the pooler host. Copy it again from Connect → Session pooler. |
| Every page is 404 except `index.php` | `mod_rewrite` off: in `E:\xampp\apache\conf\httpd.conf` make sure `LoadModule rewrite_module` has no `#`, and `AllowOverride All` is set for htdocs |
| Project is "paused" | Supabase pauses free projects after a week without activity. Restore it from the dashboard. |
