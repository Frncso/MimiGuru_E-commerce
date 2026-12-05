# Deploying

## Vercel (what we use now)

Vercel runs our PHP with the community `vercel-php` runtime (PHP 8.3, has pdo_pgsql). Every request except `/assets/*` goes to `api/index.php`, which picks the right page file (same routes as `.htaccess`, new pretty url? add it to both). Settings are in `vercel.json`, files Vercel shouldn't upload are in `.vercelignore`.

Things to know:

- **No sleeping**, unlike Render. First visit after a while is still a bit slow (cold start), about a second.
- **Every request can land on a fresh server.** So logins live in the database (`SESSION_STORE=database`, table `app_sessions` from `sql/11_states.sql`), and photos go to Supabase Storage. Nothing gets saved to the server's disk.
- Region `sin1` (Singapore), same place as our Supabase, so the database is close.
- Use the Supabase **Session pooler** (port 5432), not the Transaction pooler (6543). The transaction one breaks `SET TIME ZONE` and prepared statements.

### Already done (Dec 5)

- Vercel project `mimiguru` in the `mimi-guru` team, region sin1
- Env vars that aren't secret: `APP_ENV=production`, `SESSION_STORE=database`, `BASE_URL=/`, `DB_PORT=5432`, `DB_NAME=postgres`, `DB_USER`, `DB_SSLMODE=require`, `SUPABASE_URL`
- `sql/11_states.sql` ran on Supabase

### Still to do (Ezekiel)

1. Vercel → project `mimiguru` → Settings → Git → connect `Frncso/MimiGuru_E-commerce` (the Vercel GitHub app needs access to the repo first).
2. Settings → Environment Variables, add as **Sensitive**: `DB_HOST` (Supabase → Connect → Session pooler host), `DB_PASS`, `SUPABASE_SECRET_KEY`. Optional: `STORE_QR_URL`, `PICKUP_ADDRESS`.
3. Settings → Deployment Protection: Vercel turns on "Vercel Authentication" by default, so only team members can open the site. Turn it off for production if buyers should see it.
4. Push to `main`. Open `https://<project>.vercel.app/health.php`, it should say `"database": "ok …"`.
5. Log in as the owner. Change the owner password right away, the starting one is in `sql/08_seed.sql` on GitHub.

After that, every push to `main` deploys by itself.

`robots.txt` and `sitemap.xml` have the vercel.app address typed in. If we get our own domain, change it in both.

`sql/12_login_attempts.sql` already ran on Supabase (Dec 5). Login locks after too many wrong passwords, see `docs/CONTRACTS.md`.

**Content-Security-Policy** is in **report-only** mode (in `vercel.json` and `.htaccess`, keep them the same). It blocks nothing; the browser only writes a warning in the console (F12) when something breaks the rules. Once a week of real use shows no warnings, rename the header to `Content-Security-Policy` in both files to turn it on. Things to know:
- The little inline script in `views/layout.php` `<head>` is allowed by its sha256. Change that line and the hash has to change too.
- Loading something from a new site (another CDN, a font, an embed)? Add the site to the right part of the header first.

## Render (old plan, still works)

We use Render because it can connect to Supabase (InfinityFree can't, people on their forum say Postgres connections get blocked). It builds from our `Dockerfile`, gives us https, and redeploys every time we merge into `main`.

Things to know about the free plan:

- **It sleeps after 15 minutes with no visitors.** The first visit after that takes about a minute. Open the site a couple of minutes before the demo and before QA.
- **The server's files reset on every deploy.** That's why photos and QR images go to Supabase Storage. It also means everyone gets logged out after a deploy, but carts of logged-in users are saved in the database so they're fine.
- 750 free hours a month, enough for 1 site running all month.

### First time (Ezekiel)

1. Push the repo to GitHub.
2. render.com → New → Web Service → connect the GitHub repo.
3. Runtime **Docker**, branch `main`, instance type **Free**.
4. Environment tab, same names as `config.local.php`:
   `APP_ENV=production`, `DB_HOST`, `DB_PORT=5432`, `DB_NAME=postgres`, `DB_USER`, `DB_PASS`, `SUPABASE_URL`, `SUPABASE_SECRET_KEY`, `STORE_QR_URL`
   (no need for `BASE_URL`, it figures it out)
5. Create it. When it's done, open `https://<name>.onrender.com/health.php`. It should say `"database": "ok …"`.
6. Log in with both demo accounts. As the customer, `/admin/` should show 403.

After that, every merge to `main` deploys by itself. Open `/health.php` after each one.

## Backup: alwaysdata (free)

Only if Render doesn't work out. It's normal PHP hosting (Apache, `.htaccess`, SFTP), 1 GB, always on, no credit card. The address is `<account>.alwaysdata.net`. We don't know yet if it can connect to Supabase, so upload it and check `/health.php` first. There are no environment variables on the free plan, so put the settings in `config.local.php` on the server.

## Before we submit (Dec 6)

- [ ] `/health.php` is ok on the live site
- [ ] Both demo accounts work on the live site
- [ ] Images, CSS and JS load (no 404s in the browser console)
- [ ] Database export saved (Christian)
- [ ] Live URL, demo accounts and setup steps sent to Eichii
- [ ] Opened the Supabase project in the last week so it isn't paused on presentation day
