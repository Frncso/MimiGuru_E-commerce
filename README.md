# MimiGuru Crafts

Our online shop for MimiGuru Crafts (handmade crochet stuff). Customers can browse, add to cart, and order for pickup or delivery, then pay with GCash/Maya QR or cash on pickup. The owner can manage orders, products, categories and customers, and see sales for the last 30 days.

Group 3 final project for WebDev and DbAd.

**Built with:** PHP 8.2 (no framework), HTML/CSS/JS, Supabase (Postgres + image storage), hosted on Render.

## Demo accounts

Fake accounts for testing (from `sql/08_seed.sql`):

| Role | Username | Password |
|---|---|---|
| Admin (owner) | `owner` | `Owner#Mimi2026` |
| Customer | `demo_buyer` | `Buyer#Mimi2026` |

On your own local database (`sql/09_test_data.sql`) you also get 6 more customers with orders, all with the password `Test#Mimi2026`: `bea_santos`, `migs_reyes`, `carla_mendoza`, `paolo_garcia`, `nina_villanueva`, `jm_bautista`. `demo_buyer` has an order in every status there, so every order tracking screen can be tested.

## Read these

| File | What's in it |
|---|---|
| [docs/SETUP.md](docs/SETUP.md) | How to run it on your laptop: XAMPP plus your own Postgres or the shared Supabase |
| [docs/TASKS.md](docs/TASKS.md) | Who's doing what and when (tickets are in docs/tasks/) |
| [docs/CONTRACTS.md](docs/CONTRACTS.md) | Pages, what each view gets, form fields, rules |
| [docs/CONTRIBUTING.md](docs/CONTRIBUTING.md) | Git and code rules |
| [docs/DEPLOY.md](docs/DEPLOY.md) | Putting it online |
| [docs/flowcharts/](docs/flowcharts/) | Our flowcharts (Mermaid) |

## Folders

```
config.php               settings (no passwords), reads env vars or config.local.php
includes/                shared stuff: db, login, validation, helpers
includes/repo/           all the SQL                     (DB)
*.php, admin/, actions/  pages and form handlers         (BE)
views/, assets/          HTML, CSS, JS                   (FE)
sql/                     run these in order in Supabase
dev/                     preview pages with fake data (local only)
```
