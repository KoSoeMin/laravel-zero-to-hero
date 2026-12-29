# Deployment Guide

This guide covers a secure, provider-independent production deployment of the Student Task Management System. The application is a standard Laravel application: any environment that can run PHP 8.4.1+, MySQL, a web server, cron, and a queue worker can host it.

## Production Checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, and an HTTPS `APP_URL`
- [ ] Unique, backed-up `APP_KEY`
- [ ] Dedicated, least-privilege MySQL user and non-empty database password
- [ ] HTTPS enforced at the web server or load balancer
- [ ] Secure session settings enabled (database driver, encryption, secure/HTTP-only cookies)
- [ ] `TRUSTED_PROXIES` set only if the application is behind a reverse proxy or load balancer
- [ ] Frontend assets built and current
- [ ] Database backed up before migrations
- [ ] `php artisan migrate --force` run for the release
- [ ] Config, route, view, and event caches refreshed
- [ ] Queue worker running under a process supervisor
- [ ] Scheduler cron entry installed
- [ ] `/up` health check monitored
- [ ] Logs, disk usage, database, queue, and backups monitored
- [ ] Demo accounts not seeded; administrator created with `php artisan admin:create`

## 1. Server Requirements

- PHP 8.4.1 or newer with the extensions required by Laravel and MySQL: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, and `xml`
- Composer 2
- MySQL 8+ or a compatible MariaDB release
- Nginx or Apache
- Node.js and npm for building frontend assets (CI uses Node 24); Node is not needed at runtime after the build
- Cron and a process supervisor such as systemd or Supervisor for the queue worker

Point the web server document root at the `public/` directory. Do not serve the application root or expose `.env`, `storage/`, `vendor/`, or other application files directly. Deny access to hidden files, and allow only the web server process to write to `storage/` and `bootstrap/cache/`.

Example Nginx server block shape:

```nginx
server {
    listen 443 ssl;
    http2 on;
    server_name tasks.example.com;

    ssl_certificate /etc/ssl/certs/tasks.example.com.crt;
    ssl_certificate_key /etc/ssl/private/tasks.example.com.key;

    root /var/www/student-task-manager/current/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        # Adjust to the installed PHP-FPM version/socket, e.g. php8.5-fpm.sock.
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

`http2 on;` requires Nginx 1.25.1 or newer; use the HTTP/2 configuration supported by older Nginx versions. Replace the example certificate paths and PHP-FPM socket with values for the server's certificate and installed PHP version (for example, `php8.5-fpm.sock`).

Terminate TLS at the web server or a trusted load balancer, redirect HTTP to HTTPS, and use HSTS after HTTPS is verified.

## 2. Environment and Secrets

Create the production environment file from the tracked template on the server or in the platform secret store:

```bash
cp .env.production.example .env
```

Set real values for `APP_URL`, `APP_KEY`, database credentials, mail credentials, and any infrastructure-specific settings. Never commit `.env` or real secrets. Restrict `.env` permissions to the deployment user and the PHP-FPM group.

Key settings:

- **Application key:** Generate once with `php artisan key:generate --show`, then place the complete value in `APP_KEY`. Back it up securely. Changing `APP_KEY` invalidates encrypted sessions, cookies, and any encrypted payloads; do not regenerate it during routine deploys.
- **Debug mode:** Keep `APP_ENV=production` and `APP_DEBUG=false`. Never enable debug mode on a public deployment.
- **Database:** Use a dedicated MySQL user with only the privileges the application needs rather than `root`. Use a strong password, and configure database TLS if your provider requires it. The deployment user needs schema privileges for migrations; the runtime user can be more restricted if the same credentials are not used for deploys.
- **Sessions:** Keep `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and `SESSION_SAME_SITE=lax`. The session cookie is only sent over HTTPS.
- **Logging:** `LOG_STACK=daily` and `LOG_LEVEL=warning` keep production logs bounded and avoid logging debug noise. Monitor log volume and set up rotation or retention through the daily channel (default 14 days).
- **Queue and cache:** The database queue and cache stores are used by default and rely on the framework tables created by the migrations. Confirm both settings match your infrastructure.
- **Maintenance mode:** `APP_MAINTENANCE_DRIVER=file` works for a single server. Use a shared store such as `cache`/`database` when multiple application servers must see the same maintenance state.
- **Mail:** Configure SMTP credentials with `MAIL_MAILER=smtp` and real sender values. Do not leave production mail on the `log` driver if email delivery matters.

After changing `.env`, rebuild cached configuration with `php artisan optimize` (or `php artisan config:cache`) and restart PHP-FPM and queue workers so long-running processes do not keep old values.

## 3. Trusted Proxies

`TRUSTED_PROXIES` in `.env` is a comma-separated list of IP addresses and CIDR ranges for the reverse proxies or load balancers that connect to the application:

```dotenv
TRUSTED_PROXIES=10.0.0.10,10.0.0.0/24,2001:db8::/32
```

Rules for operating this setting:

- Set it only to exact proxy addresses or ranges you control. Never use `*` or trust arbitrary clients.
- Leave it blank when the application is not behind a trusted proxy. Blank configuration explicitly trusts no proxy addresses on any hosting platform.
- Invalid IP addresses, malformed CIDRs, and IPv4 prefixes above `/32` or IPv6 prefixes above `/128` are rejected when the configuration loads. Fix the value before restarting; do not weaken validation.
- Restrict the application server firewall so it accepts HTTP traffic only from the trusted proxy tier, not directly from the internet.
- On Laravel Cloud, Forge, and Vapor, blank configuration does not trigger the framework's wildcard proxy fallback. Set `TRUSTED_PROXIES` to the explicit proxy IP addresses or CIDR ranges for the platform when the application runs behind its proxies.

The parsed value lives in `config/trustedproxy.php` and is safe to cache with `php artisan config:cache`.

## 4. First Deployment

1. Provision the server, database, and non-root database user.
2. Place the release files outside the web root and point the web server document root at `public/`.
3. Create `.env` from `.env.production.example`, fill in secrets, and generate `APP_KEY`.
4. Install production PHP dependencies and build frontend assets:

   ```bash
   composer install --no-dev --no-interaction --optimize-autoloader
   npm ci
   npm run build
   ```

5. Ensure `storage/` and `bootstrap/cache/` are writable by the web server and queue user, and that `.env` is readable only by the deployment user and PHP-FPM group.
6. Run migrations:

   ```bash
   php artisan migrate --force
   ```

   Always make a database backup before the first migration of a deployment. Never use `migrate:fresh`, `migrate:reset`, `db:wipe`, or `db:seed` in production.

7. Cache framework metadata:

   ```bash
   php artisan optimize
   ```

8. Create the first administrator interactively:

   ```bash
   php artisan admin:create
   ```

9. Install the queue worker and scheduler cron entry described below, then verify the health endpoint and log in with the administrator account.

## 5. Creating Administrators Safely

Do not seed production with demo accounts. `DatabaseSeeder` only runs in the `local` and `testing` environments and throws a `RuntimeException` in production, staging, or any other environment, even when `--force` is passed.

Create real administrators with the interactive command:

```bash
php artisan admin:create
```

It prompts for:

- Name
- Email address (trimmed and normalized to lowercase)
- Password and confirmation (hidden; validated with the application's password rules)

It uses the same validation rules as registration, rejects duplicate email addresses without modifying an existing user, does not accept passwords as CLI options, and never prints or logs the password. It requires an interactive terminal; non-interactive invocations fail cleanly. Run it while authenticated to the production server with a strong, unique password stored in a password manager.

## 6. Subsequent Releases

A simple single-server release sequence:

```bash
php artisan down --retry=60

# Back up the database before running migrations.
# Update the application files to the new release.
composer install --no-dev --no-interaction --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart

php artisan up
```

Notes:

- Reload PHP-FPM after changing application files or environment configuration so OPcache serves the new release.
- Keep `public/build/` from the current release available; missing built assets cause Vite manifest errors.
- For multi-server deployments, use backward-compatible expand-and-contract migrations and roll workers and application servers in a controlled order. All servers must see shared database, cache, queue, session, and maintenance storage.
- `php artisan queue:restart` signals workers to exit after their current job; the process supervisor must restart them.
- Do not commit build artifacts, `.env`, or dependencies; generate them from the locked dependency files during deployment.

## 7. Queue Worker

Queue jobs run through the `database` queue connection by default. A Supervisor example for a single worker:

```ini
[program:student-task-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/student-task-manager/current/artisan queue:work --sleep=3 --tries=3 --timeout=60 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/student-task-manager/current/storage/logs/worker.log
stopwaitsecs=3600
```

- Keep `--timeout` below the queue connection's `retry_after` value in `config/queue.php` (90 seconds by default) so a job is not retried while still running.
- Use `php artisan queue:restart` after each deployment so workers pick up new code.
- Monitor failed jobs (`php artisan queue:failed`) and storage/database capacity.
- If no queued work exists yet, keep the worker configured so future jobs are processed immediately.

## 8. Scheduler

Add the Laravel scheduler to the deployment user's crontab:

```cron
* * * * * cd /var/www/student-task-manager/current && php artisan schedule:run >> /dev/null 2>&1
```

Confirm scheduled commands with `php artisan schedule:list`. Run the cron entry as a user that can write to `storage/logs` and read the production environment.

## 9. Health Checks and Monitoring

Laravel registers a health endpoint at `/up`. Point your load balancer or uptime monitor at:

```bash
curl -fsS https://tasks.example.com/up
```

A `200` response confirms the application boots; it does not prove the database, queue, or scheduler are healthy. Also monitor:

- HTTP availability of `/` and `/login`, and response status of `/up`
- Application logs in `storage/logs/laravel-*.log` and worker logs
- Database availability, connections, latency, and disk space
- Failed jobs and queue backlog
- Disk usage for logs, sessions, cache, and backups
- Certificate expiration and HTTPS redirect behavior
- Backup completion and restore drills

Keep `APP_DEBUG=false` so users receive generic error pages without stack traces or secrets.

## 10. Backups and Restore

Back up at least:

- The MySQL database (scheduled daily and immediately before every migration)
- The production `.env` and `APP_KEY` in a restricted secret vault or encrypted backup; losing `APP_KEY` prevents decrypting encrypted payloads and invalidates sessions
- Any generated files under `storage/` that the application needs

Use `mysqldump` with credentials stored in a protected defaults file rather than passing passwords on the command line:

```bash
mysqldump --defaults-extra-file=/etc/student-task-manager/backup.cnf \
  --single-transaction --routines --triggers student_task_manager \
  > /var/backups/student-task-manager/database-$(date +%F-%H%M%S).sql
```

Store backups off the application server, encrypt them, restrict access, and apply a retention policy that matches your recovery requirements. Test restoring into a staging database regularly:

```bash
mysql --defaults-extra-file=/etc/student-task-manager/restore.cnf student_task_manager < backup.sql
```

A backup that has never been restored is not verified.

## 11. Rollback

Prepare the rollback path before deploying:

1. Keep the previous release files and built frontend assets available.
2. Take a database backup before migrating.
3. Deploy schema changes that are backward compatible when possible; avoid destructive column/table drops in the same release as application changes.

If a release fails:

1. Put the application in maintenance mode if needed: `php artisan down --retry=60`.
2. Switch application files and frontend assets back to the previous release.
3. Roll back migrations only when the migration is known to be reversible without data loss, for example `php artisan migrate:rollback --step=1 --force`. Otherwise restore the pre-deployment database backup.
4. Rebuild configuration and caches: `php artisan optimize` (clear first with `php artisan optimize:clear` if old cached metadata persists).
5. Restart PHP-FPM and run `php artisan queue:restart`.
6. Run `php artisan up`, verify `/up`, test login and key pages, and monitor logs.

Do not use destructive Git operations or database resets on production. Restore from a verified backup when data integrity is uncertain.

## 12. Continuous Integration

`.github/workflows/ci.yml` runs on pushes to `main`, pull requests targeting `main`, and manual dispatches. It has read-only repository permissions and does not deploy or require production secrets:

- **Tests** on PHP 8.4 and 8.5: Composer validation and install, ephemeral `.env` and `APP_KEY`, then `php artisan test --compact`
- **Code style** on PHP 8.4: `vendor/bin/pint --test`
- **Frontend build** on Node 24: `npm ci` and `npm run build`

Require the CI checks to pass before merging. Run `php artisan test` and `vendor/bin/pint --dirty --format agent` locally before pushing.

## 13. Security Checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Unique `APP_KEY` backed up; never committed
- [ ] HTTPS enforced with secure, encrypted, HTTP-only session cookies
- [ ] Dedicated least-privilege database user with a strong password
- [ ] `.env` and secret backups protected; no secrets in git, CI logs, or error output
- [ ] `TRUSTED_PROXIES` limited to exact controlled proxies; no wildcard
- [ ] Firewall limits application server access to proxies and administrative paths
- [ ] Web server document root points only to `public/`; dotfiles and application directories are denied
- [ ] `storage/` and `bootstrap/cache/` writable only by required service accounts
- [ ] Demo data never seeded; administrator created via `php artisan admin:create` with a strong password and MFA at the edge where available
- [ ] Config, route, view, and event caches built for each release
- [ ] Queue worker supervised and scheduler cron installed
- [ ] Health checks, logs, failed jobs, disk usage, and backups monitored
- [ ] Backups encrypted, offsite, and restore-tested
- [ ] PHP, Composer packages, Node build dependencies, and the operating system kept patched
