# Deployment

First run the [pre-deployment checklist](../README.md#testing--pre-deployment-checklist)
locally. Everything below assumes `composer check` passes and `docker compose up --build` works.

## Which hosting?

| Option | Cost | Best when | Notes |
|---|---|---|---|
| **A. VPS + Docker + Caddy** (recommended) | ~US$5–6/mo | You want full control, automatic HTTPS and the same image you tested | DigitalOcean, Hetzner, Vultr, Contabo. SQLite lives in a Docker volume. |
| **B. Shared cPanel hosting** | ~US$2–5/mo | You already have hosting (common with Ghanaian hosts) | Needs PHP 8.4+ and SSH or the File Manager. Use SQLite or the host's MySQL. |
| **C. Container PaaS** (Render, Fly.io, Railway) | ~US$5–10/mo | You want git-push deploys | Needs a **persistent disk/volume** mounted at `/var/www/html/storage`, or use MySQL. |

## Production `.env`

Create `.env.production` (never commit it):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://carekar.com.gh
APP_TIMEZONE=Africa/Accra
TRUST_PROXY=true                 # true behind Caddy/nginx/PaaS load balancer, false otherwise

DB_CONNECTION=sqlite
DB_DATABASE=storage/database/carekar.sqlite

MAILER_DSN=smtp://USERNAME:PASSWORD@smtp.your-provider.com:587
MAIL_FROM=no-reply@carekar.com.gh
MAIL_FROM_NAME="CareKar Auto Service"
SHOP_NOTIFY_EMAIL=bookings@carekar.com.gh

SESSION_SECURE=true
LOG_CHANNEL=stderr               # 'file' on shared hosting
LOG_LEVEL=info
SEED_DEMO_DATA=false

ADMIN_NAME="Your Name"
ADMIN_EMAIL=you@carekar.com.gh
ADMIN_PASSWORD=<a long unique passphrase>
```

**Email:** any SMTP provider works, such as Brevo, Mailgun, Amazon SES, Postmark, Zoho Mail or
your host's mailbox. Set up **SPF and DKIM** for your domain so confirmations don't land in spam.
URL-encode special characters in the password (`@` becomes `%40`).

---

## A. VPS with Docker and Caddy (recommended)

1. **Create a server:** Ubuntu 24.04 LTS, 1 GB RAM is plenty. Point your domain's `A` record at
   its IP.
2. **Install Docker:**
   ```bash
   curl -fsSL https://get.docker.com | sh
   sudo usermod -aG docker $USER && newgrp docker
   ```
3. **Get the code and configure it:**
   ```bash
   git clone https://github.com/Daten7/CareKar-Incorporation-Website.git carekar && cd carekar
   nano .env.production          # contents above
   ```
4. **Create `compose.prod.yaml`:**
   ```yaml
   services:
     app:
       build: .
       env_file: .env.production
       volumes: [carekar-storage:/var/www/html/storage]
       restart: unless-stopped
     caddy:
       image: caddy:2
       ports: ["80:80", "443:443"]
       command: caddy reverse-proxy --from carekar.com.gh --to app:80
       volumes: [caddy-data:/data]
       restart: unless-stopped
   volumes:
     carekar-storage:
     caddy-data:
   ```
   Caddy gets and renews the Let's Encrypt certificate automatically.
5. **Start it:**
   ```bash
   docker compose -f compose.prod.yaml up -d --build
   docker compose -f compose.prod.yaml logs -f app      # watch for "Database ready"
   curl https://carekar.com.gh/health                   # {"status":"ok",...}
   ```
6. **Firewall:** `sudo ufw allow OpenSSH && sudo ufw allow 80 && sudo ufw allow 443 && sudo ufw enable`

**Updating:**
`git pull && docker compose -f compose.prod.yaml up -d --build`. Migrations run automatically
on start.

---

## B. Shared cPanel hosting

1. In cPanel → **Select PHP Version**, choose **8.4 or newer** and enable `pdo_sqlite` (and
   `pdo_mysql` if using MySQL), `mbstring` and `curl`.
2. Build locally: `composer install --no-dev --optimize-autoloader`, then upload the whole project
   **including `vendor/`** to a folder *outside* `public_html`, e.g. `~/carekar`.
3. Point the domain's **document root** at `~/carekar/public` (cPanel → Domains → Manage). If you
   can't change it, copy the contents of `public/` into `public_html/` and edit
   `public_html/index.php` so both `dirname(__DIR__)` paths point to `/home/USER/carekar`.
4. Upload `.env` (production values, `LOG_CHANNEL=file`) to `~/carekar/.env`.
5. Make `~/carekar/storage` writable (755 or 775).
6. With SSH: `cd ~/carekar && php bin/migrate.php && php bin/seed.php`. Without SSH, add a
   one-off cron job in cPanel that runs `php /home/USER/carekar/bin/migrate.php`, then remove it.
7. Turn on **AutoSSL / Let's Encrypt** in cPanel and force HTTPS.

For MySQL, create a database and user in cPanel → MySQL Databases, then set `DB_CONNECTION=mysql`
and the credentials.

### nginx (VPS without Docker)
```nginx
server {
    server_name carekar.com.gh;
    root /var/www/carekar/public;
    index index.php;
    location / { try_files $uri /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~* \.(css|js|webp|jpg|svg|woff2)$ { expires 1y; add_header Cache-Control "public, immutable"; }
}
```

---

## C. Render / Fly.io / Railway

- Deploy from the `Dockerfile` (the container listens on port 80, and the health check path is `/health`).
- Add the variables from `.env.production` in the platform dashboard.
- **Attach a persistent volume at `/var/www/html/storage`**. Otherwise the SQLite database and
  sessions are wiped on every deploy. If the platform has no volumes, use a managed MySQL instead.
- Set `TRUST_PROXY=true` (these platforms terminate HTTPS for you).

---

## Backups

The data is the SQLite file (or the MySQL database). Back it up daily:

```bash
# Docker / VPS: consistent online backup (VACUUM INTO), keep 14 days
mkdir -p ~/backups
docker compose -f compose.prod.yaml exec -T app php -r '
    @unlink("storage/backup.sqlite");
    (new PDO("sqlite:storage/database/carekar.sqlite"))->exec("VACUUM INTO \"storage/backup.sqlite\"");'
docker compose -f compose.prod.yaml cp app:/var/www/html/storage/backup.sqlite ~/backups/carekar-$(date +%F).sqlite
find ~/backups -name 'carekar-*.sqlite' -mtime +14 -delete
```
Put that in a daily cron job and copy `~/backups` off the server (for example with `rclone` to
cloud storage). For MySQL use `mysqldump --single-transaction carekar > carekar-$(date +%F).sql`.
**Test a restore** now and then.

## Monitoring & logs

- Point a free uptime monitor (UptimeRobot, Better Stack) at `https://your-domain/health`. It
  returns 503 if the database is unreachable.
- Logs: `docker compose -f compose.prod.yaml logs app` (JSON lines on stderr), or
  `storage/logs/app.log` on shared hosting. Look for `"level":"error"` and `Email failed`.

## Post-launch checklist

- [ ] `https://` works and `http://` redirects to it
- [ ] `/health` returns 200
- [ ] Make a test booking and confirm both emails arrive (customer + `SHOP_NOTIFY_EMAIL`)
- [ ] Sign in as admin, change the password, create real staff accounts
- [ ] Demo accounts do **not** exist (`SEED_DEMO_DATA=false`)
- [ ] Error pages show no stack traces (`APP_DEBUG=false`)
- [ ] Submit `https://your-domain/sitemap.xml` to Google Search Console and create a Google Business Profile
- [ ] Daily backups are running and a restore has been tested
