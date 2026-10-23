# Migrate BIP PHP 8.5 Docker stack to carolina

On **carolina** the app lives at **`/data/www/bip`** only (no `sbip` / `vbip` trees).

Same architecture as andrea: **host Apache** + **Docker PHP 8.5.12-FPM** on `127.0.0.1:9008`.
Other sites stay on host `mod_php` 7.4.

```text
Browser → host Apache
           ├─ /data/www/bip  →  fcgi://127.0.0.1:9008  (Docker php:8.5.12-fpm)
           └─ everything else →  mod_php 7.4
```

Ensure carolina’s `/data/www/bip` includes this repo’s `docker/` tree and `docker-compose.php85.yml`
(copied/synced from andrea’s upgraded tree). Before starting, adjust compose volumes and Apache
conf for **bip-only** (see step 0).

---

## Prerequisites (check first)

- Docker Engine + Compose plugin installed and usable by the deploy user
- Apache 2 with ability to enable `proxy`, `proxy_fcgi`, `setenvif`
- App + docker files at `/data/www/bip`

```bash
docker --version
docker compose version
apache2ctl -v
ls -la /data/www/bip
ls -la /data/www/bip/docker-compose.php85.yml /data/www/bip/docker/php85 /data/www/bip/docker/apache
```

---

## Steps for Cursor / operator on carolina

Run from a shell on **carolina** with sudo available for the Apache step.

### 0. Carolina-specific compose + Apache (bip only)

Edit `/data/www/bip/docker-compose.php85.yml` so volumes are only bip (drop sbip/vbip mounts):

```yaml
volumes:
  - /data/www/bip:/data/www/bip
  - /data/www/bip/docker/php85/php.ini:/usr/local/etc/php/conf.d/bip.ini:ro
  - /data/www/bip/docker/php85/zz-listen.conf:/usr/local/etc/php-fpm.d/zz-listen.conf:ro
```

Also set Dockerfile `WORKDIR` usage is fine; runtime working dir can stay `/data/www/bip`
(optional: change `WORKDIR` in `docker/php85/Dockerfile` to `/data/www/bip`).

Use a bip-only Apache conf (create if missing):

```bash
sudo tee /etc/apache2/conf-available/bip-php85-fpm.conf >/dev/null <<'EOF'
# Route /data/www/bip PHP to Docker PHP 8.5-FPM (127.0.0.1:9008).
<Directory /data/www/bip>
    <FilesMatch "\.php$">
        SetHandler "proxy:fcgi://127.0.0.1:9008"
    </FilesMatch>
</Directory>
EOF
```

Or copy from repo and rewrite Directory paths to `/data/www/bip` only.

### 1. Start PHP 8.5.12-FPM

```bash
cd /data/www/bip
docker compose -f docker-compose.php85.yml up -d --build
docker compose -f docker-compose.php85.yml ps
docker compose -f docker-compose.php85.yml logs --tail=50 php85
```

Expect container `bip-php85-fpm` running and listening on `127.0.0.1:9008`.

### 2. Composer (if vendor is missing / outdated)

```bash
cd /data/www/bip
docker compose -f docker-compose.php85.yml exec -w /data/www/bip php85 composer install
```

### 3. Enable Apache → FPM proxy (needs root)

```bash
sudo a2enmod proxy proxy_fcgi setenvif
sudo a2enconf bip-php85-fpm
sudo apache2ctl configtest && sudo systemctl reload apache2
```

### 4. Verify

```bash
printf '<?php header("Content-Type: text/plain"); echo PHP_VERSION, " ", php_sapi_name(), "\n";' \
  | sudo tee /data/www/bip/web/_php85_probe.php >/dev/null

curl -sk "https://carolina.imsi.athenarc.gr/bip/web/_php85_probe.php"
# expect: 8.5.x fpm-fcgi

# optional: confirm non-BIP paths still use host PHP
printf '<?php header("Content-Type: text/plain"); echo PHP_VERSION, " ", php_sapi_name(), "\n";' \
  | sudo tee /data/www/_host_php_probe.php >/dev/null
curl -sk "https://carolina.imsi.athenarc.gr/_host_php_probe.php"
# expect: 7.4.x apache2handler
```

Remove probes when done:

```bash
sudo rm -f /data/www/bip/web/_php85_probe.php /data/www/_host_php_probe.php
```

### 5. Useful day-2 commands

```bash
cd /data/www/bip
docker compose -f docker-compose.php85.yml logs -f php85
docker compose -f docker-compose.php85.yml exec php85 bash
docker compose -f docker-compose.php85.yml restart
docker compose -f docker-compose.php85.yml down    # stop FPM only; Apache stays up
```

---

## Rollback

```bash
sudo a2disconf bip-php85-fpm
sudo systemctl reload apache2
cd /data/www/bip && docker compose -f docker-compose.php85.yml down
```

`/data/www/bip` then uses host PHP 7.4 again.

---

## Notes for Cursor agents

1. On carolina the only app path is **`/data/www/bip`** — do not assume `/data/www/sbip`.
2. Do **not** put Apache inside Docker; host Apache must proxy to `127.0.0.1:9008`.
3. `network_mode: host` is required so MySQL/Solr on `127.0.0.1` keep working unchanged.
4. Compose volumes and Apache `<Directory>` must reference `/data/www/bip` only.
5. Andrea multi-tree ops: [`README-php85.md`](README-php85.md).
