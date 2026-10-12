#!/bin/bash
# Append current apache2 worker count (and load) once.
# Intended for cron every minute:
#
#   * * * * * /data/www/bip/scripts/log-workers/log-workers.sh
#
# Or run as a loop (no cron):
#   bash /data/www/bip/scripts/log-workers/log-workers.sh --loop
#
# Log file: /data/www/bip/tmp/logs/apache-workers.log
# Format: YYYY-MM-DD HH:MM:SS  workers  load1 load5 load15

set -euo pipefail

LOG_DIR=/data/www/bip/tmp/logs
LOG_FILE="$LOG_DIR/apache-workers.log"

mkdir -p "$LOG_DIR"

log_once() {
  local ts workers load
  ts=$(date '+%Y-%m-%d %H:%M:%S')
  workers=$(pgrep -c apache2 2>/dev/null || echo 0)
  load=$(cut -d' ' -f1-3 /proc/loadavg)
  echo "$ts $workers $load" >> "$LOG_FILE"
}

if [[ "${1:-}" == "--loop" ]]; then
  echo "Logging workers every 60s -> $LOG_FILE (Ctrl+C to stop)"
  while true; do
    log_once
    sleep 60
  done
fi

log_once
