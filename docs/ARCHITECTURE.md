# Architecture

CareKar is a server-rendered PHP 8.4+ application with no framework. It has a small kernel,
plain PHP templates, and PDO repositories. Everything is meant to be readable top to bottom.

## Request flow

```
Browser ──► public/index.php ──► App::handle(Request)
                                   │
                                   ├─ legacy .html URL? → 301 redirect
                                   ├─ Router::match()   → 404 / 405
                                   ├─ start session (unless route is 'stateless')
                                   ├─ middleware: CSRF on POST · idle timeout · guest/auth/role
                                   ├─ Controller method → Response (HTML via View, JSON, CSV, redirect)
                                   ├─ exceptions → logged + friendly 500 page (details only if APP_DEBUG)
                                   └─ security headers (CSP, nosniff, frame, HSTS…)
```

- **Routes**: `src/Routes.php` lists every URL with its middleware (`stateless`, `guest`, `auth`,
  `role:customer`, `role:staff,admin`, `role:admin`).
- **Controllers** (`src/Controllers`) stay thin: they validate input, call a service or
  repository, then render or redirect.
  Each successful POST ends in a redirect (Post/Redirect/Get). Validation errors and old input are
  flashed into the session for one request.
- **Services** (`src/Services`) hold the business rules: `BookingService` (opening hours, holidays,
  slots, capacity, references), `MaintenancePlanner`, and `Auth`.
- **Repositories** (`src/Repositories`) are the only place with SQL. Every query uses prepared
  statements, and dates are computed in PHP so the same SQL runs on SQLite and MySQL.
- **Views** (`templates/`) are plain PHP. A template can set `$title`, `$description`, `$noindex`,
  `$layout`, `$bodyClass` and `$portal` to talk to the layout. Always escape with `e()`.
- **Emails** are plain-text templates in `templates/emails/`, sent by `Support\Mailer`
  (Symfony Mailer). A failed email is logged and never breaks the request.

## Data model

```
users ──< vehicles
  │          │
  │          └──< bookings >── users (technician_id)
  └──< bookings (user_id, null for guests)
users ──< time_entries
messages · subscribers · throttles
```

| Table | Key columns |
|---|---|
| `users` | `role` ∈ customer/staff/admin, `password_hash` (Argon2id), `is_active` |
| `vehicles` | owner `user_id`, make, model, year, plate, mileage, last_service_date |
| `bookings` | `reference` (CK-XXXXXX), contact + vehicle snapshot, `service` slug, date, time, `status` ∈ pending/confirmed/in_progress/completed/cancelled, `technician_id`, `work_notes` |
| `time_entries` | `clock_in`, `clock_out` (NULL while on shift) |
| `messages` | contact-form messages, `is_read` |
| `subscribers` | newsletter emails (unique) |
| `throttles` | hashed rate-limit keys + timestamps |

Bookings keep a **copy** of the customer and vehicle details, so history stays correct even if
a car is later edited or deleted. Schema files: `database/schema.sqlite.sql` and
`database/schema.mysql.sql`. `php bin/migrate.php` is idempotent.

## Booking rules (BookingService)

- Bookings are allowed from **tomorrow** up to `BOOKING_DAYS_AHEAD` days.
- Slots come from `config/site.php → hours`: one every `slot_minutes`, with the last slot
  `last_slot_before_close` minutes before closing (weekdays 08:00–16:00, Saturdays 09:00–12:00).
- The workshop is closed on Sundays, on `closed_yearly` (Ghana's fixed public holidays) and on
  `closed_dates`.
- Each slot takes up to `BOOKING_SLOT_CAPACITY` cars. Pending, confirmed and in-progress
  bookings count; cancelled and completed ones don't.
- When a signed-in customer picks a saved car, its details come from the database, and only if
  that customer owns the car.
- Customers can cancel pending or confirmed bookings until the day before.
- When a job is completed, the linked car's mileage (it never goes down) and last-service date
  are updated.

## Maintenance planner

`config/site.php → maintenance` lists each item with an interval in km and in months. For a
mileage reading, each item is marked:

- **due** if a km interval was just passed (within 5%), or if the months since the last service
  reach its interval
- **soon** if it's within 1,500 km of the next interval
- **ok** otherwise

Results are sorted most urgent first.

## Front end

- `public/assets/css/app.css`: one stylesheet in sections (tokens, base, layout, components,
  pages, portal, utilities). Colour tokens meet WCAG AA contrast.
- `public/assets/js/app.js`: progressive enhancement only (mobile nav, slot availability from
  `/api/slots`, saved-car fields, confirm dialogs, double-submit guard, reveal animation).
- No inline scripts or styles, so the strict CSP works. Icons are an inline SVG sprite
  (`templates/partials/icons.php`), used via `icon('name')`.
- Asset URLs are versioned by file modification time (`asset()`), and Apache caches them for a
  year.

## Common changes

| I want to… | Do this |
|---|---|
| Change phone, hours, services, team, FAQs | Edit `config/site.php` |
| Add a service | Add an entry to `services` in `config/site.php` (pick an `icon` from the sprite and an `image` in `public/assets/img/`) |
| Add a page | Add a route in `src/Routes.php`, a method in `PageController`, a template in `templates/pages/`, and a nav link in `templates/layouts/main.php` |
| Add a database column | Add it to both schema files with an `ALTER TABLE` step (e.g. a new `bin/migrations` script), then update the repository |
| Change email wording | Edit `templates/emails/*.php` |
| Change colours | Edit the custom properties at the top of `app.css` |
