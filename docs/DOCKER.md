# Run WAYGO with Docker (optional)

The primary install stays XAMPP (`README.md`). Docker is here for anyone who wants
MySQL, a cache and a queue worker running without installing them by hand.

```bash
docker compose up --build
# open http://localhost:8080
```

What starts:

| Service | What it is |
| --- | --- |
| `app` | PHP 8.3 + Apache, serving `public/`, MySQL driver, GD, intl |
| `queue` | the same image running `php artisan queue:work` |
| `db` | MySQL 8, database `waygo`, exposed on host port 3307 |
| `redis` | cache and queue backend |

The entrypoint waits for MySQL, runs `php artisan migrate --force`, seeds the demo
data once (marker file `storage/framework/waygo-docker-seeded`) and then starts Apache.
Set `WAYGO_SEED_DEMO_ACCOUNTS=false` to start with an empty database.

Demo accounts are the same as the XAMPP path; see `docs/LAN_RUN.md`.

Caveat, stated plainly: this compose file has been checked for syntax and file
layout, but MySQL was not available in the build environment, so the MySQL path is
still unverified end to end. SQLite is what every test run used.
