# ClinicOS

[![CI](https://github.com/manak-gupta/clinicos/actions/workflows/ci.yml/badge.svg)](https://github.com/manak-gupta/clinicos/actions/workflows/ci.yml)

**Live demo: [clinicos-0yrz.onrender.com](https://clinicos-0yrz.onrender.com)**. It runs on free hosting, so the first load can take about 40 seconds while the server wakes up.

**Multi-clinic software for small practices.** Every clinic gets a fast public website with online
booking, WhatsApp/email confirmations and reminders, and a staff portal where doctors write
encrypted visit notes, the front desk runs the day without ever seeing clinical records, and every
look at a patient's record is logged.

![Clinic dashboard: today's schedule with role-aware actions](docs/screenshots/03-dashboard.png)

**Stack:** Laravel 13 · PHP 8.4 · MySQL 8.4 · queues + scheduler · Blade + Tailwind v4 (zero JavaScript) ·
Docker (php-fpm + Caddy) · PHPUnit (138 tests) · GitHub Actions

**Try the demo:** one-click sign-in as *admin*, *doctor* or *receptionist* on the login page. Demo
data only, reset nightly.

---

## What it does

| Who | Can |
|---|---|
| **Patient** (no account) | Browse the clinic's site, pick a doctor and a free slot, book with consent, get a WhatsApp/email confirmation with a signed link to view or cancel, get a reminder 24 h before |
| **Receptionist** | Today's schedule, book phone/walk-in patients, confirm/cancel/mark no-show, search patients. **Never sees clinical notes** |
| **Doctor** | Their own appointments, mark visits done or missed, write visit notes (encrypted at rest), read patient history |
| **Clinic admin** | Everything above for the whole clinic, plus the **access log** of who opened which patient record |

| | |
|---|---|
| ![Public clinic website](docs/screenshots/01-clinic-site.png) | ![Online booking](docs/screenshots/02-booking.png) |
| ![Doctor's view: clinical notes, access logged](docs/screenshots/04-patient-doctor.png) | ![Receptionist's view of the same patient: notes withheld](docs/screenshots/05-patient-receptionist.png) |

## Architecture

```mermaid
flowchart LR
    P([Patient]) -->|HTTPS| C[Caddy<br/>static files, gzip/zstd,<br/>security headers, TLS]
    S([Staff]) -->|HTTPS| C
    C -->|FastCGI| A[Laravel app<br/>php-fpm + OPcache]
    A --> DB[(MySQL 8.4)]
    A -->|jobs table| Q[Queue worker]
    SCH[Scheduler<br/>every 5 min] -->|reminder job| DB
    SCH --> Q
    Q -->|WhatsApp| T[Twilio API<br/>or sandbox log]
    Q -->|Email| M[Mail]
```

One Docker image runs three roles (web app, queue worker, scheduler); a one-shot `migrate`
container runs before them. MySQL is not exposed outside the Docker network.

## Design decisions

**Multi-tenancy: one database, `clinic_id` on every row.** A global scope filters every query by the
current clinic. The `IdentifyClinic` middleware sets that clinic (from the URL for public pages, from
the user for staff) and is ordered *before* route-model binding, so `/app/patients/42` belonging to
another clinic is a **404**, not a 403 that would confirm it exists. Policies check `clinic_id` again
as a second layer. Why not a database per clinic: at tens of clinics it adds migrations and
connection management for no benefit; the trade-off is that isolation depends on the scope, which
is why it's tested from both sides.

**Double booking is impossible, not just unlikely.** Checking "is the slot free?" and then inserting
is a race: two patients can both pass the check. The real guard is the database:

```sql
slot_taken BOOLEAN AS (CASE WHEN status = 'cancelled' THEN NULL ELSE 1 END) STORED,
UNIQUE (doctor_id, starts_at, slot_taken)
```

MySQL allows any number of `NULL`s in a unique index, so cancelled appointments don't block the
slot, but two live ones can't exist. The loser of a race gets a friendly "slot just taken" message.

**Privacy (India's DPDP Act).** Consent is recorded with a version on every booking. Visit notes,
diagnoses and prescriptions use Laravel's `encrypted` cast (AES-256, ciphertext in the database), and
are hidden from serialisation. Receptionists' requests never *load* clinical notes (not just hide
them in the template). Every view of clinical records writes an access-log row that admins can
review. Demo data is fictional and reset nightly.

**Reminders are sent exactly once.** The scheduler runs the reminder job every five minutes. Each
appointment is *claimed* with a conditional update (`SET reminder_sent_at = now() WHERE id = ? AND
reminder_sent_at IS NULL`), and only the run that changed the row sends the message, so overlapping
runs or retries can't double-send. Notifications are queued *after the transaction commits*.

**Time zones.** Times are stored in UTC and shown in the clinic's timezone. A model trait converts
any date to UTC before saving, because Eloquent otherwise stores an IST time's wall-clock digits as
if they were UTC, an off-by-5:30 bug with no error (it happened in the seeder; the test now guards it).

**Appointment lifecycle is a state machine.** `Booked → Confirmed → Completed / No-show`, `Cancelled`
from either live state; Completed and Cancelled are final. Done/No-show only once the visit has
started. Doctors can only close out their own appointments. The buttons shown are exactly the
transitions the policy allows.

**Fast public pages.** Server-rendered Blade, no JavaScript, system fonts, one 5.8 KB (compressed)
stylesheet with a content hash cached for a year. The booking flow works with a plain GET form for
doctor/date and a POST for the slot. Each clinic page publishes schema.org JSON-LD (`Dentist`,
opening hours, doctors), encoded with `JSON_HEX_TAG` so a clinic name can't inject a `</script>`.

**Hardening.** Signed, expiring links for patient self-service · honeypot field + 6/min rate limit on
booking · 5/min login throttle per email+IP · server-side booking window · strict CSP, HSTS,
`X-Frame-Options` · Eloquent strict mode in development (catches N+1 queries and silently dropped
mass assignment; it found two real bugs) · phone numbers normalised to E.164 so returning patients
are matched however they type their number.

## Numbers

| Measure | Result |
|---|---|
| Tests | 138 PHPUnit tests (unit, feature, policy matrix, security), ~22 s on MySQL |
| Public page weight | 3 requests, ~9.5 KB transferred, 0 KB JavaScript |
| Lighthouse (desktop, local Docker) | Clinic page 100 · Booking 99 · Accessibility, Best practices, SEO: 100 on every public page |
| Accessibility | Every page, public and staff, passes axe WCAG 2 A/AA checks |
| Server time | 30–170 ms per page (php-fpm + OPcache, local Docker) |
| Booking → WhatsApp sent | ~180 ms in the queue worker |

Mobile PageSpeed scores are measured on the live deployment.

## Run it

Requirements: PHP 8.4, Composer, Node 22, Docker.

```bash
cp .env.example .env && php artisan key:generate
docker compose up -d                 # MySQL 8.4 on :3307 (dev + test databases)
composer install && npm install && npm run build
php artisan migrate --seed           # two demo clinics, staff, ~550 appointments
php artisan serve                    # http://localhost:8000
php artisan queue:work               # confirmations (WhatsApp goes to the log by default)
```

Set `CLINICOS_DEMO=true` in `.env` for the one-click demo logins. On Windows with Docker Desktop also
set `DB_EMULATE_PREPARES=true` (see the note in `config/database.php`; it makes queries ~25× faster there).

```bash
php artisan test --compact          # 138 tests against MySQL
vendor/bin/pint                      # code style
```

**Production:** copy `.env.production.example` to `.env.production`, fill it in, then

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build
docker compose -f docker-compose.prod.yml --env-file .env.production exec app php artisan clinicos:reset-demo
```

Real WhatsApp messages: set `WHATSAPP_DRIVER=twilio` with a (free sandbox) Twilio account.

Interview notes: [docs/INTERVIEW.md](docs/INTERVIEW.md).
