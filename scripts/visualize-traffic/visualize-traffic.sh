#!/bin/bash
# Terminal ASCII charts:
#   1) BIP HTTP requests per day (access log) for the last N days
#   2) Firewall DROP packet counts by source (iptables — cumulative)
#
# Usage:
#   sudo bash /data/www/bip/scripts/visualize-traffic/visualize-traffic.sh [days]
# Default days: 30
#
# Note: iptables does not store daily history. Chart 2 is lifetime counters
# for each DROP rule (since insert / last iptables -Z).

set -euo pipefail

DAYS="${1:-30}"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PYLIB="$SCRIPT_DIR/visualize_traffic_lib.py"
LOGDIR=/var/log/apache2
OUT=/tmp/bip-traffic-viz.txt

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Run with sudo (needs access logs + iptables): sudo bash $0 $*" >&2
  exit 1
fi

if ! [[ "$DAYS" =~ ^[0-9]+$ ]] || [[ "$DAYS" -lt 1 ]]; then
  echo "days must be a positive integer" >&2
  exit 1
fi

{
  echo "=== BIP traffic visualization ==="
  echo "Generated: $(date)"
  echo "workers: $(pgrep -c apache2)  load: $(cut -d' ' -f1-3 /proc/loadavg)"
  echo
  python3 "$PYLIB" requests "$LOGDIR" "$DAYS"
  python3 "$PYLIB" blocked 25
} | tee "$OUT"

chmod a+r "$OUT"
echo "Wrote $OUT"
