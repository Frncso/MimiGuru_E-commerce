# MimiGuru Crafts

Online shop for MimiGuru Crafts' handmade crochet goods. Customers browse, add to cart, and order for pickup or delivery, paying by GCash/Maya QR or cash on pickup. The owner manages orders, inventory, categories and customers, and sees a 30-day sales report.

Group 3 final project for WebDev and DbAd.

**Stack:** PHP 8.2 (no framework), HTML/CSS/JS, PostgreSQL on Supabase (database + image storage), hosted on Render.

## Demo accounts

Made-up accounts for testing and grading. Created by `sql/05_seed.sql`.

| Role | Username | Password |
|---|---|---|
| Admin (owner) | `owner` | `Owner#Mimi2026` |
| Customer | `demo_buyer` | `Buyer#Mimi2026` |

## Start here

| Doc | For |
|---|---|
| [docs/SETUP.md](docs/SETUP.md) | Running it on your machine with XAMPP |
| [docs/TASKS.md](docs/TASKS.md) | Who builds what, day by day (tickets in docs/tasks/) |
| [docs/CONTRACTS.md](docs/CONTRACTS.md) | Routes, view variables, form fields, business rules |
| [docs/CONTRIBUTING.md](docs/CONTRIBUTING.md) | Git workflow and code rules |
| [docs/DEPLOY.md](docs/DEPLOY.md) | Putting it online |
| [docs/flowcharts/](docs/flowcharts/) | Customer, owner and roadmap flowcharts (Mermaid) |

## Folder map

```
config.php               settings (no secrets); reads env vars or config.local.php
includes/                bootstrap, helpers, db, auth, validation, order rules, storage
includes/repo/           all SQL, one file per area          (database dev)
*.php, admin/, actions/  controllers and POST handlers       (back-end dev)
views/, assets/          templates, CSS, JS                  (front-end dev)
sql/                     schema, security, storage, cron, seed (run in order)
dev/                     view previews with sample data (local only)
```
