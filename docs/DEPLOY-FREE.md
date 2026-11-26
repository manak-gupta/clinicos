# Free deployment (Render + Neon)

The public demo runs at no cost: one container on Render's free tier and a free Neon Postgres.
For production (php-fpm, queue worker, scheduler and MySQL as separate services), see
`docker-compose.prod.yml`.

```
Browser ──HTTPS──> Render (one container)
                     FrankenPHP :$PORT (Caddy + PHP) ──> Neon Postgres
                     schedule:work (reminders, nightly demo reset)
```

The schema is database-agnostic and CI runs the whole test suite on both MySQL and PostgreSQL.
The double-booking guard (generated `slot_taken` column + unique index) works the same on both.

## Steps
1. **Neon** (neon.tech): create a database named `clinicos` and copy its **direct** connection string (host without `-pooler`).
2. **Render** (render.com): New → Blueprint → this repo. Fill in `DB_URL` (the Neon string),
   `APP_URL` (the service URL, e.g. `https://clinicos.onrender.com`) and `APP_KEY`
   (`php artisan key:generate --show`).
3. Deploy. On boot the container caches config, runs migrations and loads fresh demo data.

## Free-tier trade-offs
- The service sleeps after 15 minutes without traffic; the first request then takes ~30–60 s.
- Queued jobs run synchronously (`QUEUE_CONNECTION=sync`): there is no separate worker.
- The demo resets to clean data on each boot and nightly, so visitors always see a tidy demo.
- WhatsApp and email use the log drivers: nothing is sent to real people.
