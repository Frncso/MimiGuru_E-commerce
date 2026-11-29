# Tasks

Everyone's tickets are in their own file:

| Role | Who | File | Tickets | Hours (rough) |
|---|---|---|---|---|
| Database | Christian + Ronel | [tasks/database.md](tasks/database.md) | DB-01 to DB-12 | ~29 |
| Back-end (+ lead) | Ezekiel | [tasks/backend.md](tasks/backend.md) | BE-01 to BE-11 | ~37 |
| Front-end (coding) | Ezekiel, lead takes it over | [tasks/frontend.md](tasks/frontend.md) | FE-01 to FE-12 | ~36 |

The schedule as a chart is in [flowcharts/4-task-schedule.mmd](flowcharts/4-task-schedule.mmd) (paste it into mermaid.live).

Other people's deadlines: Sebastian's ERD on **Nov 30**, Clarence and Mercado's mockups on **Dec 2** (design only, they don't code), Eichii's docs on **Dec 6**, Shanley's QA on **Dec 7 to 8**. We submit on **Dec 8**.

## How it fits together

- **DB** writes the functions in `includes/repo/`. **BE** calls them in the pages and actions. **FE** makes the views those pages show.
- FE doesn't have to wait for anyone: use `dev/preview.php` with the fake data in `dev/fixtures.php`.
- BE mostly waits on DB. Look at "Waiting on" in your file. If it's not done by the time you need it, message them right away.
- On Dec 1 the handoffs happen on the same day (DB-03/04 into BE-02/03), so Christian, push those by lunch.

## Heads up

- **BE and FE coding are both on Ezekiel now**, and Dec 4 is the heaviest day for both. Christian and Ronel, if DB is ahead, ask Ezekiel which BE or FE ticket you can take.
- Christian has the lightest Dec 5, so DB-11 takes 2 admin pages off Ezekiel. Ask first so nobody does the same page twice.
- Hours are rough guesses. If a ticket is taking twice as long, say so in the GC.

## Checkpoints

| When | What should work | Who checks |
|---|---|---|
| Dec 1 night | Live site loads, demo accounts can log in | Ezekiel |
| Dec 3 night | Guest adds to cart, logs in, cart is still there, places a pickup order | Ezekiel + Ronel |
| Dec 5 night | Order goes all the way to Completed and shows up in the sales report, on the live site | everyone |
| Dec 6 noon | Feature freeze. Only bug fixes after this. | Ezekiel |

## Every day

- Pull `main` in the morning, work on your own branch, open a pull request when a ticket is done.
- Before you sleep, post 3 lines in the GC: what you finished, what's next, what you're stuck on.
