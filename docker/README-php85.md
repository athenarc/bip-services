# BIP on PHP 8.5 (Docker FPM), other sites on host PHP 7.4

**Carolina migration (copy/execute checklist):** see [`README-carolina-migrate.md`](README-carolina-migrate.md).

## Architecture

- **Host Apache** still serves `DocumentRoot /data/www`.
- **`sbip` / `bip` / `vbip` / `inspired` / `arc_registry`** `.php` requests go to Docker **PHP 8.5.12-FPM** on `127.0.0.1:9008`.
- All other paths keep **`mod_php` 7.4**.
- FPM uses **`network_mode: host`** so MySQL/`127.0.0.1` and host DNS keep working.

```text
Browser → Apache
           ├─ /sbip|/bip|/vbip|/inspired|/arc_registry  →  fcgi://127.0.0.1:9008  (Docker php:8.5.12-fpm)
           └─ everything else   →  mod_php 7.4
```

## Start / stop FPM

```bash
cd /data/www/sbip
docker compose -f docker-compose.php85.yml up -d --build
docker compose -f docker-compose.php85.yml ps
docker compose -f docker-compose.php85.yml logs -f php85
docker compose -f docker-compose.php85.yml down
```

Shell / Composer inside the container:

```bash
docker compose -f docker-compose.php85.yml exec php85 bash
docker compose -f docker-compose.php85.yml exec php85 composer install
```

## Apache proxy conf

Source files:

- [`docker/apache/bip-php85-fpm.conf`](apache/bip-php85-fpm.conf) — BIP trees + inspired + arc_registry
- [`docker/apache/install-host-proxy.sh`](apache/install-host-proxy.sh) — install/reload helper

Manual install (needs root):

```bash
sudo bash /data/www/sbip/docker/apache/install-host-proxy.sh
```

Or:

```bash
sudo cp /data/www/sbip/docker/apache/bip-php85-fpm.conf /etc/apache2/conf-available/
sudo a2enmod proxy proxy_fcgi setenvif
sudo a2enconf bip-php85-fpm
sudo apache2ctl configtest && sudo systemctl reload apache2
```

## Rollback to host PHP 7.4 for BIP

```bash
sudo a2disconf bip-php85-fpm
sudo systemctl reload apache2
# optional: stop the container
cd /data/www/sbip && docker compose -f docker-compose.php85.yml down
```

## Sync `bip` / `vbip` from upgraded `sbip`

Preserves `config/db.php`, `params.php`, `params-local.php`, `runtime/`, `web/assets/`:

```bash
bash /data/www/sbip/docker/sync-bip-trees.sh
```

## Verify

```bash
curl -sk https://andrea.imsi.athenarc.gr/sbip/web/_php85_probe.php   # expect 8.5.x fpm-fcgi
curl -sk https://andrea.imsi.athenarc.gr/_host_php_probe.php          # expect 7.4.x apache2handler
```

Remove probe files when done (`web/_php85_probe.php`, `/data/www/_host_php_probe.php`).
