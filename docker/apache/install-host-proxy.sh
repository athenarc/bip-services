#!/usr/bin/env bash
# Install Apache proxy_fcgi routing for BIP + Inspired + bip-covid-19 → Docker PHP 8.5-FPM.
# Safe to invoke via symlink (resolves real script dir).
set -euo pipefail

SELF="$(readlink -f "$0")"
SRC="$(dirname "$SELF")/bip-php85-fpm.conf"
cp "$SRC" /etc/apache2/conf-available/bip-php85-fpm.conf
a2enmod proxy proxy_fcgi setenvif
a2enconf bip-php85-fpm
apache2ctl configtest
systemctl reload apache2
echo "Enabled bip-php85-fpm (bip, inspired, bip-covid-19 → 127.0.0.1:9008)"
