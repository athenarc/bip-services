# Migrate BIP + Inspired PHP 8.5 Docker stack to carolina

On **carolina** the apps live at **`/data/www/bip`**, **`/data/www/inspired`**, and **`/data/www/bip-covid-19`** (no `sbip` / `vbip` trees).

Same architecture as andrea: **host Apache** + **Docker PHP 8.5.12-FPM** on `127.0.0.1:9008`.
Other sites stay on host `mod_php`.

```text
Browser → host Apache
           ├─ /data/www/bip           →  fcgi://127.0.0.1:9008  (Docker php:8.5.12-fpm)
           ├─ /data/www/inspired      →  fcgi://127.0.0.1:9008
           ├─ /data/www/bip-covid-19  →  fcgi://127.0.0.1:9008
           └─ everything else         →  mod_php
```

Ensure carolina’s `/data/www/bip` includes this repo’s `docker/` tree and `docker-compose.php85.yml`.

---

## Prerequisites (check first)

- Docker Engine + Compose plugin installed and usable by the deploy user
- Apache 2 with ability to enable `proxy`, `proxy_fcgi`, `setenvif`
- App + docker files at `/data/www/bip`; Inspired at `/data/www/inspired`

```bash
docker --version
docker compose version
apache2ctl -v
ls -la /data/www/bip /data/www/inspired
ls -la /data/www/bip/docker-compose.php85.yml /data/www/bip/docker/php85 /data/www/bip/docker/apache
```

---

## Steps for Cursor / operator on carolina

Run from a shell on **carolina** with sudo available for the Apache step.

### 0. Carolina-specific compose + Apache (bip + inspired)

[`docker-compose.php85.yml`](../docker-compose.php85.yml) volumes:

```yaml
volumes:
  - /data/www/bip:/data/www/bip
  - /data/www/inspired:/data/www/inspired
  - /data/www/bip-covid-19:/data/www/bip-covid-19
  - /run/mysqld:/run/mysqld
  - /data/www/bip/docker/php85/php.ini:/usr/local/etc/php/conf.d/bip.ini:ro
  - /data/www/bip/docker/php85/zz-listen.conf:/usr/local/etc/php-fpm.d/zz-listen.conf:ro
```

Apache conf source: [`docker/apache/bip-php85-fpm.conf`](apache/bip-php85-fpm.conf) (Directory blocks for `/data/www/bip`, `/data/www/inspired`, and `/data/www/bip-covid-19`).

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
sudo bash /data/www/bip/docker/apache/install-host-proxy.sh
```

### 4. Verify

```bash
printf '<?php header("Content-Type: text/plain"); echo PHP_VERSION, " ", php_sapi_name(), "\n";' \
  | sudo tee /data/www/bip/web/_php85_probe.php >/dev/null
curl -sk "https://bip.imsi.athenarc.gr/_php85_probe.php"
# expect: 8.5.x fpm-fcgi

printf '<?php header("Content-Type: text/plain"); echo PHP_VERSION, " ", php_sapi_name(), "\n";' \
  | sudo tee /data/www/inspired/web/_php85_probe.php >/dev/null
curl -sk "https://inspired-ris.catalogue.athenarc.gr/_php85_probe.php"
# expect: 8.5.x fpm-fcgi
```

Remove probes when done:

```bash
sudo rm -f /data/www/bip/web/_php85_probe.php /data/www/inspired/web/_php85_probe.php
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

`/data/www/bip` and `/data/www/inspired` then use host PHP again.

---

## Notes for Cursor agents

1. On carolina the app paths are **`/data/www/bip`** and **`/data/www/inspired`** — do not assume `/data/www/sbip`.
2. Do **not** put Apache inside Docker; host Apache must proxy to `127.0.0.1:9008`.
3. `network_mode: host` is required so MySQL/Solr on `127.0.0.1` keep working unchanged.
4. Compose volumes and Apache `<Directory>` must reference `/data/www/bip` and `/data/www/inspired` only.
5. Andrea multi-tree ops: [`README-php85.md`](README-php85.md).
