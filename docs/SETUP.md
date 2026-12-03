# Running it on your laptop (XAMPP + PostgreSQL)

Takes around 20 to 30 minutes, only once.

## Short version (most of us)

1. Clone the repo into `htdocs\MimiGuru` (step 1).
2. In `php.ini`, remove the `;` in front of `extension=pdo_pgsql` and `extension=pgsql`, then restart Apache (step 2).
3. Install PostgreSQL 17 and write down the password you pick (step 3A).
4. In PowerShell, in the repo folder, run `powershell -ExecutionPolicy Bypass -File dev\setup-local-db.ps1`. Type that password when it asks.
5. Start Apache, open `http://localhost/MimiGuru/health.php` and check it says `"tables": 8` (step 4).
6. Log in as `demo_buyer` / `Buyer#Mimi2026` and click around.

Your other XAMPP projects that use MySQL and phpMyAdmin keep working. See "Other projects that use MySQL" below.

The long version is below, if something goes wrong or you'd rather do it by hand.

There are 2 ways to get a database. Pick one:

| | A) Your own Postgres | B) The shared Supabase database |
|---|---|---|
| Good for | DB and BE work, testing anything that changes data | quick checks, FE work with real data |
| Needs internet | no | yes |
| Can you break it | only your copy, reset anytime | everyone sees it, be careful |
| Setup | install PostgreSQL 17 (step 3A) | Ezekiel DMs you the login (step 3B) |

Our project used to be MySQL/MariaDB in XAMPP. **This project doesn't use MySQL anymore.** The XAMPP MySQL button can stay off for MimiGuru, and phpMyAdmin won't see our database (use pgAdmin or `psql` instead).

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

Or install it from PowerShell (the same installer, it still asks for the password):

```powershell
winget install --id PostgreSQL.PostgreSQL.17 --exact
```

Windows asks "allow this app to make changes?". Say Yes, the installer needs it.

Postgres starts by itself with Windows, you don't start it from XAMPP. It's a separate program on port 5432, so it doesn't clash with XAMPP's MySQL (port 3306).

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

### The quick way: 1 script

From the repo folder:

```powershell
powershell -ExecutionPolicy Bypass -File dev\setup-local-db.ps1
```

It asks for your Postgres password, makes the `mimiguru` database, loads all our SQL with test data, and writes `config.local.php` for you. Then skip to step 4. Run it again any time to reset to fresh test data. It finds `psql` by itself, so you don't need the PATH step above for this.

The steps below do the same thing by hand.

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
   You should see `owner`, `demo_buyer` and 6 test customers.

`sql/local_setup.sql` runs files 01 to 05, 08 and 09 for you, in order. 09 is extra test data (more products, customers and orders) that only goes on laptops. It skips 06 (image buckets) and 07 (pg_cron) because those only exist on Supabase. Without pg_cron, orders don't auto-complete after 7 days on your laptop. The PHP backup (`orders_auto_complete()`) still works.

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
4. For each of these files, in this order: **01, 02, 03, 04, 05, 08, 09**:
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

What to try as a buyer (`demo_buyer` / `Buyer#Mimi2026`):

- **Products:** search, filter, add to cart, change qty in the cart
- **Orders:** one order in every status. Cancel the pending one, confirm the one that's out for delivery
- **Profile:** edit your details, add/edit/delete addresses, set a default, change your password
- **Checkout:** pickup or delivery, saved or new address, e-wallet (type any ref no. like `1234 5678 9012`, it's a test) or cash on pickup. Buy Now on a product skips the cart

What to try as the owner (`owner` / `Owner#Mimi2026`, it opens `/admin/`):

- **Orders:** filter by status, click a row, change its status, mark an e-wallet order paid (the "Unpaid" pill shows what still needs checking)
- **Inventory:** add a product with a photo, edit, delete (products in old orders get archived instead), restore. "Manage categories" is on that page
- **Customers / Sales Report:** deactivate a test customer and try logging in as them

Photos you upload on your laptop go to `assets/uploads/` (git ignores it) because there are no Supabase keys locally. Reset the database (run the script again) to get the test data back.

## Other projects that use MySQL / phpMyAdmin

You don't have to undo anything. MimiGuru and your MySQL projects can live in the same XAMPP:

- **The `php.ini` change only adds Postgres.** `mysqli` and `pdo_mysql` are still on, so PHP sites that use MySQL work like before.
- **Postgres and MySQL don't share anything.** Postgres runs on its own as a Windows service (port 5432). MySQL/MariaDB is still the MySQL button in XAMPP (port 3306). Both can run at the same time.
- **phpMyAdmin works like before.** Press Start on MySQL in the XAMPP Control Panel, then open `http://localhost/phpmyadmin`. It just won't show MimiGuru, which is in Postgres.

So for another project: start MySQL in XAMPP and go. For MimiGuru: start Apache (Postgres is already running).

Want to save memory when you're not working on MimiGuru? Windows search → Services → `postgresql-x64-17` → Stop. Set "Startup type" to Manual if you don't want it starting with Windows. Start it again from the same place before working on MimiGuru.

Want XAMPP exactly like before? Put the `;` back in front of `extension=pdo_pgsql` and `extension=pgsql` in `php.ini` and restart Apache. MimiGuru will stop working until you remove them again. To remove Postgres completely, uninstall "PostgreSQL 17" from Windows Settings → Apps.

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
| `setup-local-db.ps1 cannot be loaded because running scripts is disabled` | run it exactly as written, with `powershell -ExecutionPolicy Bypass -File ...` |
| the script says PostgreSQL is not installed | install it first (step 3A). If you installed it somewhere other than `C:\Program Files\PostgreSQL`, do "Let PowerShell find psql" with your folder |
| phpMyAdmin or a MySQL project stopped working | it wasn't this setup. Check MySQL is started in XAMPP. If port 3306 is busy, another MySQL is running, stop it in Services |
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
