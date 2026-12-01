# Running it on your laptop (XAMPP + PostgreSQL)

Takes around 20 to 30 minutes, only once.

There are 2 ways to get a database. Pick one:

| | A) Your own Postgres | B) The shared Supabase database |
|---|---|---|
| Good for | DB and BE work, testing anything that changes data | quick checks, FE work with real data |
| Needs internet | no | yes |
| Can you break it | only your copy, reset anytime | everyone sees it, be careful |
| Setup | install PostgreSQL 17 (step 3A) | Ezekiel DMs you the login (step 3B) |

Our project used to be MySQL/MariaDB in XAMPP. **We don't use MySQL anymore.** The XAMPP MySQL button can stay off. phpMyAdmin won't see our database.

## 1. Get the code

Clone the repo into `htdocs\MimiGuru` so it opens at `http://localhost/MimiGuru/`. Any other folder name works too, the site figures out its own folder.

## 2. Turn on Postgres in XAMPP's PHP

XAMPP comes with the PHP side of Postgres turned off.

1. Open `php.ini` (XAMPP Control Panel → Apache → Config → PHP (php.ini)).
2. Find these 2 lines and delete the `;` at the start:
   ```
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Save, then Stop and Start Apache.

Check (change `E:\xampp` if yours is on another drive):

```powershell
E:\xampp\php\php.exe -m | Select-String pgsql
```

You should see `pdo_pgsql` and `pgsql`.

If image uploads later say "SSL certificate problem": download `cacert.pem` from https://curl.se/docs/caextract.html into `E:\xampp\php\extras\ssl\`, add these to php.ini, and restart Apache:

```
curl.cainfo = "E:\xampp\php\extras\ssl\cacert.pem"
openssl.cafile = "E:\xampp\php\extras\ssl\cacert.pem"
```

## 3A. Your own Postgres (option A)

### Install PostgreSQL 17

Supabase runs version 17, so use the same one.

1. Download the Windows installer from https://www.postgresql.org/download/windows/ (the "EDB" one), version **17**.
2. Run it and keep the defaults, except:
   - **Password:** pick one for the `postgres` user and write it down. You need it in every step after this.
   - **Port:** keep `5432`.
   - **Stack Builder** at the end: untick it, we don't need it.
3. pgAdmin 4 gets installed too. That's the Postgres version of phpMyAdmin.

Postgres starts by itself with Windows, you don't start it from XAMPP.

### Let PowerShell find `psql`

`psql` is the command line tool for Postgres. Add it to your PATH once:

```powershell
[Environment]::SetEnvironmentVariable('Path', [Environment]::GetEnvironmentVariable('Path', 'User') + ';C:\Program Files\PostgreSQL\17\bin', 'User')
```

Close PowerShell and open a new one, then check:

```powershell
psql --version
```

It should say `psql (PostgreSQL) 17.x`.

### Make the database and load our SQL

Open PowerShell **in the repo folder** (`htdocs\MimiGuru`). Each command asks for the password you picked when installing.

1. Make an empty database called `mimiguru`:
   ```powershell
   createdb -U postgres mimiguru
   ```
2. Load everything (tables, triggers, views, functions, security, sample data):
   ```powershell
   psql -U postgres -d mimiguru -f sql/local_setup.sql
   ```
   It ends with `tables` and `8`. If it stops with `ERROR`, read the line above it (see Problems at the bottom).
3. Peek inside to check:
   ```powershell
   psql -U postgres -d mimiguru -c "select id, username, role from users"
   ```
   You should see `owner` and `demo_buyer`.

`sql/local_setup.sql` runs files 01 to 05 and 08 for you, in order. It skips 06 (image buckets) and 07 (pg_cron) because those only exist on Supabase. Without pg_cron, orders don't auto-complete after 7 days on your laptop. The PHP backup (`orders_auto_complete()`) still works.

### Reset your database

Messed up your data, or someone changed the SQL files? Pull, then run step 2 again. It wipes your local database and rebuilds it with fresh sample data.

```powershell
psql -U postgres -d mimiguru -f sql/local_setup.sql
```

### Rather click than type? (pgAdmin)

1. Open pgAdmin 4, log in with your password, then Servers → PostgreSQL 17 → right click **Databases** → Create → Database → name it `mimiguru`.
2. Right click `mimiguru` → **Query Tool**.
3. Paste this and run it (F5) once, it makes 2 roles that `05_security.sql` needs:
   ```sql
   create role anon nologin;
   create role authenticated nologin;
   ```
4. For each of these files, in this order: **01, 02, 03, 04, 05, 08**:
   Open File (folder icon) → pick the file in `sql/` → run it (F5) → wait for "Query returned successfully".
5. Don't run 06 and 07 locally.

### Point the site at it

```powershell
Copy-Item config.local.sample.php config.local.php
```

Open `config.local.php`, keep block **A**, delete block B, and put your Postgres password in `DB_PASS`. It should look like:

```php
'DB_HOST'    => '127.0.0.1',
'DB_PORT'    => '5432',
'DB_NAME'    => 'mimiguru',
'DB_USER'    => 'postgres',
'DB_PASS'    => 'your postgres password',
'DB_SSLMODE' => 'disable',
```

Go to step 4.

## 3B. The shared Supabase database (option B)

```powershell
Copy-Item config.local.sample.php config.local.php
```

Open `config.local.php`, delete block A, remove the `//` in front of block B, and fill it in with what Ezekiel sends you by DM. Where they come from in Supabase:

| Setting | Where |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_USER` | Connect → **Session pooler** (NOT direct connection) |
| `DB_PASS` | the database password from when the project was made |
| `DB_SSLMODE` | keep `require` |

Don't run any SQL on Supabase yourself. The database is already set up there, and `01_schema.sql` deletes all the data.

## Both options: image uploads

These are the same for A and B. Ezekiel sends them by DM:

| Setting | Where |
|---|---|
| `SUPABASE_URL` | Project Settings → API → Project URL |
| `SUPABASE_SECRET_KEY` | Project Settings → API Keys → secret / service_role key. Server only, never in JS or Git |
| `STORE_QR_URL` | link of the store QR in the `payment-qr` bucket |

You can leave these empty if you're not working on uploads.

`config.local.php` is git-ignored. Still, check GitHub Desktop before every commit. It should never show up there.

## 4. Check it

Start Apache in XAMPP (MySQL can stay off), then open `http://localhost/MimiGuru/health.php`. You want:

```json
"pdo_pgsql": true,
"database": "ok (…)",
"tables": 8
```

Then open `http://localhost/MimiGuru/` and log in with a demo account from the README.

## FE: no database needed

`http://localhost/MimiGuru/dev/preview.php` shows every view with fake data.

## Handy commands (option A)

| What | Command |
|---|---|
| Open a SQL prompt | `psql -U postgres -d mimiguru` (type `\q` to leave) |
| List tables and views | inside psql: `\d` |
| See a table's columns | inside psql: `\d orders` |
| Run one query | `psql -U postgres -d mimiguru -c "select * from v_dashboard_stats"` |
| Reset everything | `psql -U postgres -d mimiguru -f sql/local_setup.sql` |
| Delete the database | `dropdb -U postgres mimiguru` |

Tired of typing the password? Set it for the current PowerShell window only: `$env:PGPASSWORD = 'your password'`. Don't put it in any file in the repo.

## Problems

| You see | Fix |
|---|---|
| `could not find driver` | step 2 again, and restart Apache |
| `psql` is not recognized | do "Let PowerShell find psql", then open a NEW PowerShell window |
| `password authentication failed for user "postgres"` (option A) | wrong password in `config.local.php` or in the command. It's the one from the installer |
| `server does not support SSL` | `DB_SSLMODE` should be `disable` for option A |
| `database "mimiguru" does not exist` | run `createdb -U postgres mimiguru` first |
| `role "anon" does not exist` (pgAdmin) | you skipped pgAdmin step 3 |
| `relation "..." does not exist` while loading | the files ran out of order, run `sql/local_setup.sql` again (it does them in order) |
| `could not connect to server` / `Connection refused` | Postgres isn't running: Windows search → Services → `postgresql-x64-17` → Start |
| `Network is unreachable` or it times out (option B) | you used the direct connection host, use the Session pooler one |
| `password authentication failed` (option B) | `DB_USER` should be `postgres.<project-ref>`, not just `postgres` |
| `Tenant or user not found` (option B) | wrong region in the host, copy it again from Session pooler |
| "isn't built yet" page | normal, that page's ticket isn't done yet |
| a page you just built says Not Found | check the route is in `.htaccess`, and that `LoadModule rewrite_module` in `E:\xampp\apache\conf\httpd.conf` has no `#` in front |
| links go to `localhost/products` instead of `localhost/MimiGuru/products` | add `'BASE_URL' => '/MimiGuru'` to `config.local.php` |
| project is "paused" (option B) | Supabase pauses free projects after a week of no use, restore it in the dashboard |
