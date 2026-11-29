# Deploying

## Render (free web service)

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
