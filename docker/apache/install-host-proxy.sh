#!/usr/bin/env bash
# Install Apache proxy_fcgi routing for BIP + Inspired → Docker PHP 8.5-FPM.
set -euo pipefail
SRC="$(cd "$(dirname "$0")" && pwd)/bip-php85-fpm.conf"
cp "$SRC" /etc/apache2/conf-available/bip-php85-fpm.conf
a2enmod proxy proxy_fcgi setenvif
a2enconf bip-php85-fpm
apache2ctl configtest
systemctl reload apache2
echo "Enabled bip-php85-fpm (bip, inspired → 127.0.0.1:9008)"
