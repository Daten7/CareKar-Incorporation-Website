# CareKar Auto Service: Car Repair & Maintenance Website

A modern website and workshop management app for **CareKar Auto Service**, a car repair and
maintenance garage in Taifa, Accra (Ghana).

- **Customers** can browse services, check what maintenance their car needs, book a time slot
  online, and keep a "garage" of their cars with service history.
- **Technicians** clock in and out and work through the day's job board.
- **Admins** manage bookings, messages, customers, staff accounts and timesheets.

> This is a full rebuild of the earlier static Bootstrap template and its PHP/MySQL scripts.
> The old site's links (`main.html`, `booking.html`, …) redirect to the new pages.

---

## Contents

1. [Features](#features)
2. [Tech stack](#tech-stack)
3. [Project structure](#project-structure)
4. [Setup](#setup)
5. [Running locally](#running-locally)
6. [Using the site](#using-the-site)
7. [Configuration](#configuration)
8. [Testing & pre-deployment checklist](#testing--pre-deployment-checklist)
9. [Deployment](#deployment)
10. [Troubleshooting](#troubleshooting)
11. [Security & privacy](#security--privacy)
12. [Before going live](#before-going-live)
13. [More documentation](#more-documentation)

---

## Features

### Public website
| Page | What it does |
|---|---|
| **Home** `/` | Hero with quick booking, featured services, "how it works", maintenance-planner teaser, reviews, FAQ |
| **Services** `/services` | 10 services with what's included and typical time, each with a "Book" button |
| **Book a service** `/book` | 4-step booking form: live slot availability, opening hours, public holidays, per-slot capacity, instant reference (e.g. `CK-7F3K9Q`), confirmation email |
| **Maintenance planner** `/maintenance` | Enter your mileage → see what is due now, due soon or not yet due (tuned for hot, dusty conditions) |
| **About** `/about` | Promise, team, workshop |
| **Contact** `/contact` | Call / WhatsApp / email cards, contact form, OpenStreetMap map |
| **Privacy** `/privacy` | Privacy notice template |
| Newsletter (footer) | Car-care tips sign-up |

### Customer accounts ("My garage")
- Register / sign in / sign out, profile and password change
- Save cars (make, model, year, plate, mileage, last service date)
- Per-car **maintenance plan**: what is due, worked out from mileage and last service
- Book for a saved car in one click; the visit then counts toward that car's **service history**
- See upcoming bookings and cancel them online (until the day before)
- Service history with the technicians' work notes

### Staff portal (`/staff`)
- **Clock in / clock out**, with today's and this week's hours
- **Job board**: today's bookings with customer, car and notes
- Start a job, add work notes and the odometer reading, then **complete & notify**. This emails
  the customer and updates their car's mileage and last-service date.
- Tomorrow's schedule

### Admin (`/admin`)
- Overview: today's bookings, bookings awaiting confirmation, bookings in progress, unread
  messages, customers, newsletter subscribers, who is on the clock, popular services this month
- **Bookings**: search (reference, name, phone, email, plate), filter (status, dates), paginate,
  **CSV export**
- Booking detail: change status, assign a technician, reschedule, add work notes, email the
  customer automatically
- **Messages** inbox (mark read or unread, delete)
- **Customers** list with car and booking counts
- **Staff**: create technician or admin accounts, deactivate or re-activate them
- **Timesheets**: by date range and staff member, with totals and CSV export
- Subscriber CSV export

### Under the hood
- Mobile-first, accessible layout (skip link, labels, focus states, `aria-live` updates,
  reduced-motion support) with no CSS or JS framework
- Works without JavaScript; JS only enhances (live slot availability, mobile menu, confirmations)
- SEO: unique titles and descriptions, canonical URLs, Open Graph, `AutoRepair` JSON-LD,
  `sitemap.xml`, `robots.txt`
- Email notifications (customer and workshop), logged locally or sent through any SMTP provider
- JSON-lines application log, `/health` endpoint, security headers, rate limiting

---

## Tech stack

| Kind | Name | Version | Purpose |
|---|---|---|---|
| **Languages (5)** | PHP | 8.6.0 (supports ≥ 8.4) | Server-side app |
| | SQL | SQLite / MySQL dialects | Schema & queries |
| | HTML | 5 | Templates |
| | CSS | modern CSS (custom properties, grid, `:has`) | Styling (`public/assets/css/app.css`) |
| | JavaScript | ES2022, no build step | Progressive enhancement (`public/assets/js/app.js`) |
| **Package manager (1)** | Composer | 2.11.3 | PHP dependencies & scripts |
| **Runtime libraries (2 direct, 19 incl. dependencies)** | symfony/mailer | 8.2.0 | Sending email (SMTP and other transports) |
| | vlucas/phpdotenv | 5.8.1 | Loads `.env` |
| **Dev libraries (1 direct)** | phpunit/phpunit | 13.5.1 | Unit tests |
| **Framework** | None (a small in-house kernel in `src/`) | – | Router, sessions, CSRF, views, validation (about 1,500 lines, easy to read) |
| **Databases (choose 1)** | SQLite | 3.x (tested 3.51) | Default: zero setup, a single file |
| | MySQL / MariaDB | MySQL 8.4+ / MariaDB 11.8 LTS (also tested 13.1) | Optional, for hosts that provide MySQL |
| **Web servers (2)** | PHP built-in server | – | Local development |
| | Apache (in Docker image) | 2.4 (tested 2.4.71) | Production |
| **Container images (4)** | php | `8.6-apache-bookworm` | App image |
| | composer | `2` | Build stage |
| | axllent/mailpit | `v1.34` | Catches email locally |
| | mariadb (optional) | `11.8` | MySQL-compatible database |
| **CI actions (3)** | actions/checkout | v7 | |
| | shivammathur/setup-php | v2 | |
| | actions/cache | v6 | |
| **Assets** | Lato font (self-hosted WOFF2) | 2.0, OFL | Typography |
| | Icons adapted from Lucide | ISC | Inline SVG sprite |
| **VS Code extensions (6)** | Intelephense, EditorConfig, PHPUnit, SQLite Viewer, Container Tools, GitHub Actions | see `.vscode/extensions.json` | Editing & tooling |

**Why this stack?** A local garage's website needs to be fast, cheap to host and easy to look
after. PHP runs on almost every host in Ghana and worldwide, from shared cPanel hosting to
Docker on a VPS. SQLite means no database server to manage, and switching to MySQL is a
one-line change. Without a heavy framework there are only 2 runtime dependencies to keep updated.

---

## Project structure

```
├── bin/                  Command-line scripts
│   ├── migrate.php         create/update database tables (idempotent)
│   ├── seed.php            first admin + optional demo data
│   ├── create-admin.php    create an admin or reset an admin's password
│   ├── lint.php            syntax-check every PHP file
│   └── smoke-test.php      end-to-end HTTP test of all key flows
├── config/site.php       ★ Business content: phone, hours, services, team, reviews, FAQs
├── database/             schema.sqlite.sql, schema.mysql.sql
├── docker/               Apache vhost, php.ini, container entrypoint
├── docs/                 Architecture and deployment guides
├── public/               Web root (only this folder is served)
│   ├── index.php           front controller
│   ├── .htaccess           Apache rewrites & caching
│   └── assets/             css, js, fonts, images (WebP)
├── src/                  Application code (namespace CareKar\)
│   ├── App.php             kernel: services, middleware, security headers, errors
│   ├── Routes.php          every URL in one place
│   ├── Controllers/        Page, Booking, Contact, Auth, Account, Staff, Admin
│   ├── Repositories/       SQL for users, vehicles, bookings, messages, time entries
│   ├── Services/           Auth, BookingService (slots/rules), MaintenancePlanner
│   ├── Http/               Request, Response, Router, Session
│   └── Support/            Validator, View, Mailer, Logger, Throttle
├── storage/              SQLite DB, logs, sessions (git-ignored, writable)
├── templates/            PHP templates: layouts, pages, auth, account, staff, admin, emails
├── tests/Unit/           PHPUnit tests
├── compose.yaml          Docker: app + Mailpit   (compose.mysql.yaml adds MariaDB)
├── Dockerfile            Production image
├── start.sh / start.ps1  One-command local start (macOS/Linux, Windows)
└── .env.example          All configuration options, documented
```

---

## Setup

### Prerequisites

| | macOS | Windows | Linux (Ubuntu/Debian) |
|---|---|---|---|
| PHP 8.4+ with `pdo_sqlite`, `mbstring`, `curl` | `brew install php` | `winget install PHP.PHP.8.4` (or download from windows.php.net), then enable `extension=pdo_sqlite`, `mbstring`, `curl`, `openssl` in `php.ini` | `sudo apt install php8.4-cli php8.4-sqlite3 php8.4-mbstring php8.4-curl php8.4-xml` (use the [ondrej/php PPA](https://launchpad.net/~ondrej/+archive/ubuntu/php) if your release lacks 8.4) |
| Composer 2 | `brew install composer` | [Composer-Setup.exe](https://getcomposer.org/Composer-Setup.exe) | [getcomposer.org/download](https://getcomposer.org/download/) |
| *Optional* Docker | Docker Desktop | Docker Desktop (WSL 2) | Docker Engine + Compose plugin |

### Install

```bash
git clone https://github.com/Daten7/CareKar-Incorporation-Website.git
cd CareKar-Incorporation-Website
composer setup        # composer install + copy .env + create tables + seed admin & demo data
```

`composer setup` runs `composer install`, copies `.env.example` to `.env`, creates the database
in `storage/database/carekar.sqlite`, and seeds:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@carekar.example` | `change-me-please-123` (from `ADMIN_PASSWORD` in `.env`) |
| Staff | `tech@carekar.example` | `demo-password-123` |
| Customer | `customer@carekar.example` | `demo-password-123` |

Demo data is for local use only. With `APP_ENV=production` the seeder skips it and logs a warning
(the site still starts, with only your admin account).

---

## Running locally

### Option A: one command (recommended)

```bash
./start.sh                 # macOS / Linux
.\start.ps1                # Windows PowerShell
```
Then open **http://127.0.0.1:8000**. The script installs dependencies, creates `.env`, migrates
and seeds if needed, then starts the server.

**Test on your phone:** `./start.sh --lan` (or `.\start.ps1 -Lan`) listens on your network
and prints the address to open on a phone connected to the same Wi-Fi.

### Option B: Composer scripts

```bash
composer start             # http://127.0.0.1:8000
composer start:lan         # 0.0.0.0:8000 for phones on the same network
```

### Option C: Docker (closest to production)

```bash
docker compose up --build
```
- App: **http://localhost:8080** (Apache + PHP 8.6, the same image as production)
- Mailpit (every email the app sends): **http://localhost:8025**

To use MariaDB instead of SQLite:
`docker compose -f compose.yaml -f compose.mysql.yaml up --build`

Stop with `Ctrl+C`, or run `docker compose down`. Add `-v` to also delete the data volume.

Run the end-to-end smoke test against the running container (needs a fresh volume, since it
registers accounts):
```bash
docker compose exec -u www-data -e ADMIN_PASSWORD=smoke-admin-password-1 app \
  php bin/create-admin.php "Smoke Admin" smoke-admin@example.com
SMOKE_BASE_URL=http://localhost:8080 composer smoke      # 56 checks (the PHP-warning check needs a local server)
docker compose logs app | grep -i "php warning"          # should print nothing
```
Tested with Docker Desktop 29.10 and Compose v5.8, on both SQLite and MariaDB 11.8.

### Where do emails go locally?

By default `MAILER_DSN=log://default` writes every email to `storage/logs/mail.log`, so you can
read booking confirmations without any mail server. Under Docker Compose, emails go to Mailpit.

---

## Using the site

1. **Book as a guest:** *Book a service* → pick a service, date and time → details → confirm.
   The reference appears on screen and in `storage/logs/mail.log`.
2. **Customer:** register (or use the demo customer) → *My garage* → *Add a car* → see its
   maintenance plan → *Book for this car* → cancel from *Upcoming bookings*.
3. **Staff:** sign in as the technician → *Clock in* → work through *Today's jobs* → *Complete &
   notify*.
4. **Admin:** sign in as admin → *Overview* → open a booking → set it to *Confirmed* and assign
   a technician (the customer is emailed) → *Export CSV* → *Staff* to add real technicians.

Create a real admin from the command line at any time:
```bash
php bin/create-admin.php "Your Name" you@yourdomain.com     # prompts for the password
```

---

## Configuration

All settings live in `.env` (copy from `.env.example`, where each option is documented):

| Variable | Default | Notes |
|---|---|---|
| `APP_ENV` | `local` | Use `production` live |
| `APP_DEBUG` | `true` | **Must be `false` in production** (hides error details) |
| `APP_URL` | `http://127.0.0.1:8000` | Public URL, used in emails, the sitemap and canonical links |
| `APP_TIMEZONE` | `Africa/Accra` | |
| `TRUST_PROXY` | `false` | `true` only behind a reverse proxy or load balancer you control |
| `DB_CONNECTION` | `sqlite` | `sqlite` or `mysql` |
| `DB_DATABASE` | `storage/database/carekar.sqlite` | SQLite file path, or the MySQL database name |
| `DB_HOST` / `DB_PORT` / `DB_USERNAME` / `DB_PASSWORD` | | MySQL only |
| `MAILER_DSN` | `log://default` | `smtp://user:pass@host:587` for real email |
| `MAIL_FROM`, `MAIL_FROM_NAME` | | Sender address |
| `SHOP_NOTIFY_EMAIL` | | Receives new bookings and contact messages |
| `SESSION_SECURE` | `auto` | Secure cookies over HTTPS |
| `SESSION_IDLE_MINUTES` | `120` | Auto sign-out after inactivity |
| `BOOKING_SLOT_CAPACITY` | `3` | Cars per time slot |
| `BOOKING_DAYS_AHEAD` | `60` | Booking window |
| `LOG_CHANNEL` / `LOG_LEVEL` | `file` / `debug` | `stderr` in containers |
| `SEED_DEMO_DATA` | `true` | Never `true` in production |
| `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` | | First admin, created by the seeder |

Real environment variables take priority over values in `.env`.

**Business content** (phone number, address, opening hours, booking slot length, public holidays,
services, maintenance intervals, team, reviews, FAQs) is all in **`config/site.php`**. Edit that
one file; no code changes are needed.

---

## Testing & pre-deployment checklist

```bash
composer check      # = composer lint + composer test + composer smoke
```

| Command | What it checks |
|---|---|
| `composer lint` | Every PHP file parses (`php -l`) |
| `composer test` | 43 PHPUnit tests: validation, booking slots, holidays, capacity, vehicle ownership, maintenance planner, password hashing, login throttling, routing |
| `composer smoke` | **57 end-to-end checks** over real HTTP against a temporary database: every page, 404s, legacy redirects, `/health`, security headers, cookie flags, booking (CSRF, validation, closed days, capacity, honeypot, HTML escaping), registration, cars, cancellation, access control (403/404), admin, staff, clock in/out, contact, newsletter, CSV exports, and **no PHP warnings or deprecations** |

Smoke-test against MariaDB/MySQL (the database must be **empty**):
`DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=carekar_test DB_USERNAME=… DB_PASSWORD=… composer smoke`

**Before every deployment, run locally:**

- [ ] `composer check` passes (lint, unit tests, smoke test)
- [ ] `docker compose up --build` starts and `http://localhost:8080/health` returns `{"status":"ok"}`
- [ ] Every page loads: `/`, `/services`, `/book`, `/maintenance`, `/about`, `/contact`, `/privacy`, `/login`, `/register`
- [ ] Make a booking end to end; the confirmation email appears in Mailpit
- [ ] Sign in as customer, staff and admin and click through each area
- [ ] Browser dev tools console shows no errors (pages load with a strict Content-Security-Policy)
- [ ] Check the layout on a phone (`./start.sh --lan`) and on desktop
- [ ] `.env` for production has `APP_ENV=production`, `APP_DEBUG=false`, `SEED_DEMO_DATA=false`, a real `MAILER_DSN` and a strong `ADMIN_PASSWORD`

CI (`.github/workflows/ci.yml`) runs all of this on every push and pull request against PHP 8.4
and 8.6. It also smoke-tests on MariaDB 11.8, then builds the Docker image, waits for `/health`
and runs the smoke test against the container (Apache + OPcache).

---

## Deployment

Recommended: **Docker on a small VPS** (for example DigitalOcean, Hetzner or Vultr from about
US$5–6 a month) with **Caddy** in front for automatic HTTPS. You get full control, low cost, and the
SQLite database persists in a Docker volume. Shared cPanel hosting also works.

Full step-by-step guides (VPS + Docker, cPanel shared hosting, Render/Fly.io, backups, SMTP) are
in **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

Quick version (VPS with Docker):
```bash
docker build -t carekar .
docker run -d --name carekar --restart unless-stopped -p 127.0.0.1:8080:80 \
  --env-file .env.production -v carekar-storage:/var/www/html/storage carekar
```
The container runs migrations on start, creates the admin from `ADMIN_EMAIL` and `ADMIN_PASSWORD`,
reports health at `/health`, and logs to stdout and stderr (`docker logs carekar`).

---

## Troubleshooting

| Problem | Fix |
|---|---|
| `Dependencies are missing. Run: composer install` | Run `composer install` in the project folder. |
| `could not find driver` | The PDO driver is missing. **macOS:** `brew reinstall php`. **Ubuntu:** `sudo apt install php8.4-sqlite3` (or `php8.4-mysql`). **Windows:** in `php.ini` uncomment `extension=pdo_sqlite` (and `extension=pdo_mysql`), then restart the terminal. Run `php -m` to confirm. |
| `Your requirements could not be resolved… php >=8.4` | Your PHP is too old: `php -v`. Upgrade (see Prerequisites). On macOS make sure `/opt/homebrew/bin` comes before `/usr/bin` in `PATH`. |
| Port 8000 already in use | **macOS/Linux:** `lsof -i :8000`, then stop that process, or run `php -S 127.0.0.1:8001 -t public public/index.php`. **Windows:** `netstat -ano \| findstr :8000`, then `taskkill /PID <pid> /F`. |
| `Permission denied` on `start.sh` | `chmod +x start.sh` (macOS/Linux). |
| PowerShell: "running scripts is disabled" | `powershell -ExecutionPolicy Bypass -File start.ps1` |
| `unable to open database file` / `attempt to write a readonly database` | The `storage/` folder must be writable. **macOS/Linux:** `chmod -R u+rwX storage`. **Docker:** the entrypoint fixes ownership; on a shared host, set `storage/` to 755 or 775. **Windows:** make sure the folder isn't read-only or inside a synced OneDrive folder that is locking it. |
| "Your session expired. Please try again." on every form | The session cookie isn't being kept. Use the same host you started with (`127.0.0.1` vs `localhost`), check `storage/sessions` is writable, and behind HTTPS keep `SESSION_SECURE=auto`. Behind a proxy that terminates TLS, set `TRUST_PROXY=true`. |
| Styles or JS missing in production | Point the web server's document root at `public/`, not the project root. On Apache, `mod_rewrite` must be enabled and `AllowOverride All` set. |
| Every page except `/` returns 404 on Apache | Enable rewrites: `sudo a2enmod rewrite && sudo systemctl reload apache2`, and allow `.htaccess` (`AllowOverride All`). On **nginx** use `try_files $uri /index.php?$query_string;` (see docs/DEPLOYMENT.md). |
| Emails not arriving | Locally they're in `storage/logs/mail.log` (or Mailpit). In production check `MAILER_DSN` (URL-encode special characters in the password) and look for "Email failed" in the logs. Use your provider's SMTP port 587. |
| Can't sign in: "Too many sign-in attempts" | Wait 15 minutes, or clear the limiter: `sqlite3 storage/database/carekar.sqlite "DELETE FROM throttles;"` |
| Forgot the admin password | `php bin/create-admin.php "Name" admin@yourdomain.com` resets it. |
| Map on the contact page is blank | The map loads from openstreetmap.org, so check your internet connection or ad blocker. Update the coordinates in `config/site.php`. |
| Docker: `Cannot connect to the Docker daemon` | Docker isn't running. **macOS/Windows:** start Docker Desktop (`open -a Docker` on macOS) and wait for it to say *running*. **Linux:** `sudo systemctl start docker`; add yourself to the `docker` group to skip `sudo`. |
| Docker build: `cp: cannot stat 'modules/*'` while installing `opcache` | OPcache is built into PHP 8.5+, so don't `docker-php-ext-install opcache`. The Dockerfile already only installs `pdo_mysql`. |
| Docker: container keeps restarting | Run `docker compose logs app`. Usually the database is unreachable (`Database not reachable, giving up`) or `.env` has a bad value. |
| Docker: forgot the admin password | `docker compose exec -u www-data app php bin/create-admin.php "Name" admin@yourdomain.com` (it prompts for a new password). |
| Docker: `port is already allocated` | Change `"8080:80"` in `compose.yaml`, or stop whatever is using the port. |
| Docker on Windows is very slow | Keep the project inside the WSL 2 filesystem (`\\wsl$\…`), not on `C:\`. |
| MySQL: `SQLSTATE[HY000] [2002]` | The database isn't reachable: check `DB_HOST`/`DB_PORT`, and that the database exists (`CREATE DATABASE carekar CHARACTER SET utf8mb4;`). With Docker, wait for the healthcheck; the entrypoint retries for 60 s. |

Logs: `storage/logs/app.log` (local) or `docker logs carekar` (container).

---

## Security & privacy

- Passwords hashed with **Argon2id** (bcrypt fallback) and rehashed automatically when settings change
- **CSRF tokens** on every form, **SameSite=Lax HttpOnly** session cookies (`__Host-` prefix + `Secure` over HTTPS), session ID regenerated on sign-in, idle timeout
- **Prepared statements** everywhere (the old site was vulnerable to SQL injection)
- All output HTML-escaped; strict **Content-Security-Policy** (no inline scripts), `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS
- **Rate limiting**: sign-in (5 per 15 min per IP + email), bookings, contact, registration, newsletter; honeypot field against bots
- Role-based access (customer / staff / admin); customers can only see and change their own cars and bookings
- CSV exports protected against formula injection
- Only `public/` is web-accessible; `.env`, code, database and logs are outside the web root
- Generic sign-in errors (no account enumeration); throttle keys are hashed (no raw IPs/emails stored)

---

## Before going live

These are **placeholders** that must be replaced with real details:

- [ ] Phone number, WhatsApp number, email and exact address in `config/site.php` (currently `+233 20 000 0000` and `hello@carekar.example`)
- [ ] Map coordinates (`geo`) in `config/site.php`
- [ ] Opening hours and moveable public holidays (`closed_dates`) for the coming year
- [ ] **Reviews** in `config/site.php` are sample text: replace them with genuine reviews (with the customers' permission) or remove them
- [ ] Team names and bios, company stats ("15+ years", "9,000+ cars") and about-page claims: make sure they are accurate
- [ ] Social media links
- [ ] Privacy notice: have it reviewed against Ghana's Data Protection Act, 2012 (Act 843)
- [ ] Photos: several come from iStock. Confirm you hold a licence for web use, or replace them with your own workshop photos (`public/assets/img/`, WebP, about 600–1,600 px wide)

---

## More documentation

- **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**: how a request flows, data model, booking rules, how to add a page or service
- **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**: production deployment, HTTPS, email, backups, updates
