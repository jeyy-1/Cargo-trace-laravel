# Deployment guide

Target: a small Ubuntu 24.04 VPS (Nginx + PHP 8.2-FPM + MySQL 8 / MariaDB 10.4+). A shared-hosting
variant follows at the end.

## 1. Server packages

```bash
sudo apt update
sudo apt install -y nginx mysql-server git unzip \
  php8.2-fpm php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl \
  php8.2-bcmath php8.2-zip php8.2-intl php8.2-gd
```

Composer (system-wide):

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

Node.js is only needed to build the front-end assets; it can be installed temporarily and removed.

## 2. Database

```sql
CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cargotrace'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON cargotrace.* TO 'cargotrace'@'localhost';
FLUSH PRIVILEGES;
```

The `cargotrace_test` database is only required on machines where you run PHPUnit.

## 3. Application

```bash
sudo mkdir -p /var/www/cargotrace && sudo chown $USER:www-data /var/www/cargotrace
git clone <your-repository-url> /var/www/cargotrace
cd /var/www/cargotrace

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` for production:

```dotenv
APP_NAME=CargoTrace
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tracking.example.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=cargotrace
DB_PASSWORD=change-me

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
LOG_CHANNEL=stack
LOG_LEVEL=warning

GEOCODING_ENABLED=true
GEOCODING_USER_AGENT="CargoTrace production (ops@example.com)"
WEATHER_ENABLED=true
HTTP_TIMEOUT_SECONDS=8
```

Then:

```bash
npm ci && npm run build        # produces public/build/*
php artisan migrate --force
php artisan db:seed --force    # optional: demo world; skip on a real tenant
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **Never commit `.env`.** It is already listed in `.gitignore`. If the repository was ever pushed
> with a real `.env`, rotate the `APP_KEY`, database password and any API keys.

Permissions:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

## 4. Nginx virtual host

```nginx
server {
    listen 80;
    server_name tracking.example.com;
    root /var/www/cargotrace/public;

    index index.php;
    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ /\.(?!well-known).* { deny all; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~* \.(css|js|jpg|jpeg|png|svg|woff2?)$ {
        expires 30d;
        access_log off;
    }

    client_max_body_size 8M;
}
```

```bash
sudo ln -s /etc/nginx/sites-available/cargotrace /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

HTTPS with Let's Encrypt:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d tracking.example.com
```

## 5. Updating a deployment

```bash
cd /var/www/cargotrace
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl reload php8.2-fpm
```

## 6. External services

| Service | Endpoint | Notes |
| ------- | -------- | ----- |
| Geocoding | Nominatim (`GEOCODING_BASE_URL`) | Requires a descriptive `GEOCODING_USER_AGENT` per their usage policy; the route is throttled to 10 requests/min |
| Weather | Open-Meteo (`WEATHER_BASE_URL`) | Keyless; `WEATHER_API_KEY` is read but not required |

Both calls time out after `HTTP_TIMEOUT_SECONDS` and fail gracefully — the shipment page keeps
working and shows a "weather unavailable" notice when the upstream service is down. The server needs
outbound HTTPS access to both hosts.

## 7. Post-deployment checklist

1. `https://<host>/login` loads with compiled CSS/JS (no 404s in the browser console).
2. Log in as `admin@cargotrace.test` / `password`, then **change the demo passwords** or create new
   accounts and deactivate the demo ones (`/users`).
3. Open a seeded shipment: Leaflet tiles render, the timeline is chronological, the weather card
   loads (or reports the fallback message).
4. Record a tracking event and confirm the status advances and a notification appears.
5. API smoke test with a token:
   ```bash
   curl -s -X POST https://<host>/api/login \
     -H "Accept: application/json" -H "Content-Type: application/json" \
     -d '{"email":"admin@cargotrace.test","password":"password"}'
   ```
6. `php artisan config:show app` confirms `env=production`, `debug=false`.
7. `storage/logs/laravel.log` is writable and free of permission errors.

## 8. Shared hosting variant

If PHP-FPM, Composer and SSH are available:

1. Upload the project above `public_html` and point the domain's document root to
   `.../public` (or move `public/index.php` up one level and fix the two `require` paths).
2. `composer install --no-dev --optimize-autoloader` over SSH.
3. Run the build locally (`npm ci && npm run build`) and upload `public/build/` if Node is not
   available on the host.
4. Set `.env`, run `php artisan key:generate`, migrate, seed, `storage:link`, then cache.
5. Add a cron entry only if you later introduce scheduled jobs — CargoTrace itself does not need
   the scheduler.

## 9. Backups

```bash
mysqldump --single-transaction -u cargotrace -p cargotrace | gzip > cargotrace-$(date +%F).sql.gz
```

Keep the dump together with `storage/app/` (uploaded/exported files) and the `.env` in a secure
location, never in the repository.
