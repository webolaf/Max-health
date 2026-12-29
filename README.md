# MAX HEALTH CARE: B2B Medicine Ordering Portal

This is a private ordering portal for **M/s. MAX HEALTH CARE**, wholesale medicine distributors in Kharagpur. Registered medical stores (retailers) browse the catalogue and place orders. The Super Admin manages retailers, products, stock availability, orders, supplier purchase orders, reports and settings.

- There are exactly two roles: **Super Admin** and **Retailer**. Nobody can register publicly; only the Super Admin creates retailer accounts.
- The portal handles orders only. It takes no payments, keeps no wallet or ledger, and produces no GST tax invoices. The order PDF is titled "RETAILER ORDER".
- The portal uses Laravel 13, Blade, Bootstrap 5, vanilla JavaScript and MySQL/MariaDB. All front-end libraries are served locally, so there are no CDN calls.

---

## 1. Requirements

| Item | Version / note |
|---|---|
| PHP | **8.4.1 or newer**. The installed packages (Symfony 8) require it. |
| MySQL / MariaDB | MySQL 8+ or MariaDB 10.6+ (XAMPP ships MariaDB) |
| Composer | 2.x |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `ctype`, `tokenizer`, `xml`, `curl`, **`gd`**, **`zip`**, **`intl`**, **`sodium`** |

XAMPP leaves `gd`, `zip`, `intl` and `sodium` disabled by default. To enable them, open `C:\xampp\php\php.ini`, remove the leading `;` from each of these lines, and restart Apache:

```ini
extension=gd
extension=intl
extension=sodium
extension=zip
```

Check with `php -m`. Each of the four names must appear in the list.

---

## 2. Local installation (Windows + XAMPP)

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Create the database in phpMyAdmin (or the MySQL console):
   ```sql
   CREATE DATABASE max_health_care CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Put the project in `C:\xampp\htdocs\max-health-care`, then run these commands from that folder:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
4. Edit `.env`. The defaults suit XAMPP: database `max_health_care`, user `root`, empty password.
   > The empty `root` password is for **local XAMPP development only**. Never use it on a server.

   To use `mysqldump` for faster backups, set `MYSQLDUMP_PATH=C:/xampp/mysql/bin/mysqldump.exe` with forward slashes and no quotes. If you leave it empty, a built-in PHP exporter is used instead.
5. Create the tables and the default data (company settings, 12 companies, 30 categories):
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
6. Create the first Super Admin. The command asks for the name, username, e-mail and password. The application contains no default password.
   ```bash
   php artisan app:create-super-admin
   ```
7. Run the application:
   ```bash
   php artisan serve
   ```
   - Super Admin: <http://127.0.0.1:8000/admin/login>
   - Retailer: <http://127.0.0.1:8000/retailer/login>

   To run it through Apache instead, point a virtual host's DocumentRoot at `C:\xampp\htdocs\max-health-care\public`. Never point it at the project root.

### First sign-in as Super Admin

On the first sign-in you are asked to set up **two-factor authentication** with an authenticator app such as Google Authenticator or Microsoft Authenticator. This is required by default, and you can switch the requirement off under **Settings → System & Security**. After that:

1. Under **Settings**, check the company details. Enter the drug licence numbers there: they were deliberately left blank because they were not supplied. Upload the logo, signature and stamp for purchase-order PDFs.
2. Under **Companies**, upload each company's logo. Until you do, the portal shows the company's initials.
3. Add products, either one at a time or by Excel import (**Products → Import**, which offers a template download).
4. Add retailers under **Retailers → Add Retailer**. You set a temporary password, and the retailer must change it at first login.

### Optional demo data

To fill an empty local database with sample products, a sample supplier and a demo retailer, run:

```bash
php artisan db:seed --class=DemoDataSeeder
```

The command prints the demo retailer's temporary password once. It refuses to run when `APP_ENV=production`.

---

## 3. Background processes

### Queue worker (e-mail notifications)

```bash
php artisan queue:work --tries=3
```

In-app notifications work without a worker. You need it only if **Settings → System & Security → E-mail notifications** is on.

### Scheduler (scheduled announcements every minute, daily backup at 02:00, licence-expiry alerts at 08:00, clean-up)

Scheduled announcements are sent only while the scheduler runs. The Announcements page shows a warning when it has not run in the last few minutes.

- **During development:** run `php artisan schedule:work` in a separate terminal.
- **On Windows (Task Scheduler):** create a task that runs every minute:
  - Program: `C:\xampp\php\php.exe`
  - Arguments: `artisan schedule:run`
  - Start in: `C:\xampp\htdocs\max-health-care`
  - Trigger: Daily, repeat every 1 minute for a duration of 1 day
- **On Linux (cron):**
  ```cron
  * * * * * cd /path/to/max-health-care && php artisan schedule:run >> /dev/null 2>&1
  ```

---

## 4. Useful commands

| Command | Purpose |
|---|---|
| `php artisan app:create-super-admin` | Create a Super Admin account (interactive) |
| `php artisan app:reset-admin-2fa {username}` | Turn off two-factor authentication for an admin who has lost their phone. They must set it up again at the next login. |
| `php artisan app:backup-database` | Create a database backup now (`--prune` also deletes old backups) |
| `php artisan app:check-license-expiry` | Send drug-licence expiry alerts now (also runs daily) |
| `php artisan test` | Run the automated tests (uses the separate database `max_health_care_test`) |

---

## 5. Backups and restore

- Backups are gzip-compressed SQL files in `storage/app/private/backups`, outside the public web folder. They are created daily by the scheduler, or manually from **Admin → Backups**. Backups older than `BACKUP_RETENTION_DAYS` (default 30) are deleted.
- Admins can download and delete backups. **There is deliberately no web upload or restore**, because restoring a database through a web form is a serious security risk.
- Copy the backup files to another place regularly, such as an external drive or cloud storage. A backup that lives only on the same server is lost along with that server.

### Restoring a backup (administrator procedure)

1. Put the site into maintenance mode: `php artisan down`
2. Take a fresh backup of the current state first: `php artisan app:backup-database`
3. Restore the chosen file with the MySQL client:
   ```bash
   # Linux / macOS
   gunzip < storage/app/private/backups/mhc-backup-YYYY-MM-DD_HHMMSS.sql.gz | mysql -u USER -p max_health_care
   ```
   ```powershell
   # Windows: first extract the .sql file with 7-Zip, then:
   C:\xampp\mysql\bin\mysql.exe -u root max_health_care < C:\path\to\mhc-backup-....sql
   ```
4. Run `php artisan migrate --force` in case the backup is older than the current code.
5. Run `php artisan optimize:clear`, then `php artisan up`.

---

## 6. Running the tests

1. Create the test database once:
   ```sql
   CREATE DATABASE max_health_care_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Run:
   ```bash
   php artisan test
   ```

The suite covers the following:

- Admin login including two-factor authentication, retailer login, lockout, and the absence of public registration.
- Retailer creation, the forced password change at first login, and blocking of inactive accounts.
- Role and cross-retailer authorisation.
- Company, category and product management; search; availability; the cart and invalid quantities.
- Order submission, duplicate-order prevention and order numbering.
- Valid and invalid status changes, and order modification with retailer confirmation.
- PDF access control, upload validation, CSRF protection, and Excel import of valid and invalid rows.
- Licence-expiry restrictions, purchase orders, every report with its Excel and PDF export, settings, audit-log immutability and backups.

---

## 7. Security summary

- Session authentication with a single guard and role checks in middleware on every route. Hiding menu items is not relied on.
- Passwords are hashed with bcrypt, must meet a strength policy, and are never stored in plain text, logged, or shown back to the admin. Admins can only set a new temporary password.
- Five failed attempts lock an account for 15 minutes, and login routes are rate-limited. The session is regenerated at login and invalidated at logout. Deactivating a retailer or resetting their password ends all of their sessions.
- Two-factor authentication (TOTP) for admins, with replay protection.
- Security headers on every response: a strict Content-Security-Policy with no inline scripts, `X-Frame-Options`, `nosniff`, a Referrer-Policy and a Permissions-Policy.
- Uploads are checked by their **real content type**, not the file name. They are renamed randomly and size-limited, and SVG is refused. Retailer documents and signature/stamp images are stored privately and served only through admin-only controller routes.
- Excel exports neutralise formula injection. Imports validate every row before anything is saved.
- Audit logs cannot be edited or deleted from inside the application, and they never record passwords or tokens. Every login attempt is recorded in the login logs.

For production setup (cPanel or VPS), see **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.
