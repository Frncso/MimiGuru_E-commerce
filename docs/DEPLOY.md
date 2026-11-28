# Deploying

## Where: Render (free Web Service, Docker)

Picked because it allows outbound connections to Supabase, builds PHP with `pdo_pgsql` from our `Dockerfile`, gives HTTPS, and redeploys on every push to `main`.

Known limits on the free plan:

- **Sleeps after 15 minutes without visitors.** The first visit after that takes about a minute. Open the site 2 minutes before the demo and before QA starts.
- **The disk is wiped on every deploy and restart.** That's why product photos and QR images go to Supabase Storage, never to the server. It also means sessions reset: people get logged out after a restart. Carts of logged-in users are safe in the database.
- 750 free instance hours a month per workspace, enough for one service running all month.

InfinityFree is not an option: users on its forum report that outbound `pdo_pgsql` connections to external databases fail.

### First deploy (lead, about 10 minutes)

1. Push the repo to GitHub.
2. render.com → New → Web Service → connect the GitHub repo.
3. Runtime: **Docker**. Branch: `main`. Instance type: **Free**.
4. Environment variables (Environment tab), same names as `config.local.php`:
   `APP_ENV=production`, `BASE_URL` (leave empty), `DB_HOST`, `DB_PORT=5432`, `DB_NAME=postgres`, `DB_USER`, `DB_PASS`, `SUPABASE_URL`, `SUPABASE_SECRET_KEY`, `STORE_QR_URL`
5. Create. When the build finishes, open `https://<service>.onrender.com/health.php`. You want `"database": "ok …"`.
6. Log in with both demo accounts. Open `/admin/` as the customer: it must show 403.

After that, every merge to `main` deploys by itself. Check `/health.php` after each one.

## Backup host: alwaysdata (free plan)

Use it only if Render fails. Classic PHP hosting (Apache, `.htaccess`, SSH/SFTP), 1 GB disk, always on, no credit card. Site address is `<account>.alwaysdata.net` (no custom domain on free). Whether its free plan allows outbound connections to Supabase isn't documented: upload the project and open `/health.php` before relying on it. Settings go in `config.local.php` on the server, because there's no environment-variable screen on that plan.

## Before submission (Dec 6)

- [ ] `/health.php` OK on the live URL
- [ ] Both demo accounts work on the live URL
- [ ] Images, CSS and JS load (check the browser console for 404s)
- [ ] Database export saved for submission (database dev)
- [ ] Live URL, demo accounts and setup steps sent to Eichii for the docs
- [ ] Supabase project opened in the last week, so it isn't paused on presentation day
