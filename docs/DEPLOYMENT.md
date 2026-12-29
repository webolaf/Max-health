# Production Deployment: MAX HEALTH CARE Portal

This guide covers deploying the portal to a live server, either **cPanel shared hosting** or a **VPS** (Ubuntu with Nginx or Apache). For local XAMPP setup, see the [README](../README.md).

---

## 1. Checklist before going live

- [ ] PHP 8.4+ with the extensions listed in the README (`gd`, `zip`, `intl`, `sodium`, `bcmath`, `fileinfo`, `pdo_mysql`, `mbstring`, `openssl`)
- [ ] An SSL certificate (HTTPS) is active on the domain
- [ ] A **dedicated database user** with a strong password, with rights only on this database. Never use `root`.
- [ ] The web server's document root points to the project's **`public/`** folder
- [ ] `.env` is configured as shown in section 2
- [ ] Cron is set for the scheduler (section 5)
- [ ] A Super Admin has been created with `php artisan app:create-super-admin`, and 2FA has been set up at first login
- [ ] Off-server copies of the backups are arranged

---

## 2. Production `.env`

Start from `.env.example` and change these values:

```dotenv
APP_ENV=production
APP_DEBUG=false                 # never true in production: it exposes internals
APP_URL=https://your-domain.in
FORCE_HTTPS=true                # redirect to and generate https:// URLs

DB_HOST=127.0.0.1
DB_DATABASE=max_health_care
DB_USERNAME=mhc_app             # dedicated user, not root
DB_PASSWORD=<long random password>

SESSION_SECURE_COOKIE=true      # cookies only over HTTPS
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

LOG_LEVEL=warning

MAIL_MAILER=smtp                # only if e-mail notifications are enabled in Settings
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=maxhealthcare.kgp@gmail.com

MYSQLDUMP_PATH=/usr/bin/mysqldump   # optional; leave empty to use the built-in exporter
BACKUP_RETENTION_DAYS=30
```

Generate a fresh key on the server with `php artisan key:generate`. Do not copy the key from a development machine.

Create the database user (MySQL console):

```sql
CREATE DATABASE max_health_care CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mhc_app'@'localhost' IDENTIFIED BY '<long random password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES ON max_health_care.* TO 'mhc_app'@'localhost';
FLUSH PRIVILEGES;
```

---

## 3. Installing the code

```bash
cd /path/to/max-health-care
composer install --no-dev --optimize-autoloader
cp .env.example .env        # then edit as in section 2
php artisan key:generate
php artisan migrate --seed --force
php artisan storage:link
php artisan app:create-super-admin

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

**After every code update**, run:

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```

---

## 4. Web server and folder protection

Only `public/` may be reachable from the web. `.env`, `storage/`, `vendor/`, `database/` and the backups must never be reachable.

### cPanel

cPanel serves `public_html`, so use **one** of these two options:

- **Preferred:** upload the project to `/home/USER/max-health-care` (outside `public_html`). Then, in **Domains**, set the domain's document root to `/home/USER/max-health-care/public`.
- **If the document root cannot be changed:** keep the project outside `public_html`, copy the contents of `public/` into `public_html`, and edit `public_html/index.php` so that both paths point to the project folder:
  ```php
  require __DIR__.'/../max-health-care/vendor/autoload.php';
  $app = require_once __DIR__.'/../max-health-care/bootstrap/app.php';
  ```
  Re-create the storage link so that it points to `../max-health-care/storage/app/public`.

In **MultiPHP Manager**, select PHP 8.4+. In **Select PHP Version → Extensions**, enable the extensions listed in section 1.

### Nginx (VPS)

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.in;
    root /var/www/max-health-care/public;
    index index.php;

    client_max_body_size 12M;          # largest allowed upload is the 10 MB import file

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
server { listen 80; server_name your-domain.in; return 301 https://$host$request_uri; }
```

### Apache (VPS)

Point the `DocumentRoot` at `/var/www/max-health-care/public` and set `AllowOverride All` so that the `public/.htaccess` shipped with the project is used.

### Permissions (Linux)

```bash
sudo chown -R deploy:www-data /var/www/max-health-care
sudo find /var/www/max-health-care -type f -exec chmod 644 {} \;
sudo find /var/www/max-health-care -type d -exec chmod 755 {} \;
sudo chmod -R ug+rwx /var/www/max-health-care/storage /var/www/max-health-care/bootstrap/cache
chmod 640 /var/www/max-health-care/.env
```

---

## 5. Scheduler and queue

Cron runs once a minute. On cPanel, add it under **Cron Jobs**; on a VPS, run `crontab -e`:

```cron
* * * * * cd /path/to/max-health-care && php artisan schedule:run >> /dev/null 2>&1
```

The cron line runs these tasks: the database backup with pruning at 02:00, licence-expiry alerts at 08:00, and weekly and daily clean-up.

**The queue is needed only for e-mail notifications.**

- On a VPS, use Supervisor:
  ```ini
  [program:mhc-queue]
  command=php /var/www/max-health-care/artisan queue:work --sleep=3 --tries=3 --max-time=3600
  user=www-data
  autostart=true
  autorestart=true
  stopwaitsecs=3600
  ```
- On cPanel without Supervisor, add a second cron entry:
  ```cron
  * * * * * cd /path/to/max-health-care && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
  ```

---

## 6. Backups

- Backups are written to `storage/app/private/backups`, which is outside `public/`. A `.htaccess` file in that folder also denies direct access.
- **Copy them off the server.** Use the hosting provider's backup feature or a nightly `rsync` or `rclone` job to other storage. A backup kept only on the same server does not protect you if the server is lost.
- To restore, follow the administrator procedure in the README. Restoring is never done through the website.

---

## 7. After go-live

- Sign in to `/admin/login`, complete the 2FA setup, and check **Settings**: company details, drug licence numbers, logo, signature and stamp.
- Visit `https://your-domain.in/.env` and `https://your-domain.in/storage/../.env`. Both must return **404 / 403**.
- Confirm that `APP_DEBUG=false`: an unknown URL must show the portal's own 404 page, not a stack trace.
- Create one test retailer, place an order, download the order PDF, then archive the test retailer.
- Review **Audit Logs** and **Login Logs** regularly.
