#!/bin/bash
# Snapshot of who is filling workers.
# Run: sudo bash /data/www/bip/scripts/analyse-now/analyse-now.sh [window]
#
# Window examples:
#   10      last 10 minutes (default)
#   120     last 120 minutes
#   24h     last 24 hours
#   1d      last 1 day (= 24h)
#
# Writes /tmp/bip-now-report.txt (world-readable).
set -uo pipefail

ARG=${1:-10}
LOGDIR=/var/log/apache2
OUT=/tmp/bip-now-report.txt

# Resolve window to minutes + human label + match granularity
if [[ "$ARG" =~ ^([0-9]+)[dD]$ ]]; then
  MIN=$(( ${BASH_REMATCH[1]} * 24 * 60 ))
  LABEL="${BASH_REMATCH[1]}d"
  GRAIN=hour
elif [[ "$ARG" =~ ^([0-9]+)[hH]$ ]]; then
  MIN=$(( ${BASH_REMATCH[1]} * 60 ))
  LABEL="${BASH_REMATCH[1]}h"
  GRAIN=hour
elif [[ "$ARG" =~ ^[0-9]+$ ]]; then
  MIN=$ARG
  LABEL="${MIN} min"
  if [[ "$MIN" -ge 180 ]]; then
    GRAIN=hour
  else
    GRAIN=minute
  fi
else
  echo "Usage: $0 [minutes|Nh|Nd]  e.g. 10, 24h, 1d" >&2
  exit 1
fi

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Run with sudo (needs access logs + iptables): sudo bash $0 $*" >&2
  exit 1
fi

PATTERNS=()
if [[ "$GRAIN" == "hour" ]]; then
  HOURS=$(( (MIN + 59) / 60 ))
  for ((i=0; i<HOURS; i++)); do
    PATTERNS+=("$(date -d "$i hours ago" '+%d/%b/%Y:%H')")
  done
else
  for ((i=0; i<MIN; i++)); do
    PATTERNS+=("$(date -d "$i minutes ago" '+%d/%b/%Y:%H:%M')")
  done
fi

# Current + recent rotated (plain or gz)
LOGS=()
for f in "$LOGDIR"/bip-access.log "$LOGDIR"/bip-access.log.1 "$LOGDIR"/bip-access.log.1.gz; do
  [[ -f "$f" ]] && LOGS+=("$f")
done
# For multi-day, include a few more rotated files
if [[ "$MIN" -ge 1440 ]]; then
  for f in "$LOGDIR"/bip-access.log.[2-5] "$LOGDIR"/bip-access.log.[2-5].gz; do
    [[ -f "$f" ]] && LOGS+=("$f")
  done
fi

{
  echo "=== BIP load snapshot ==="
  echo "Generated: $(date)"
  echo "workers: $(pgrep -c apache2)  load: $(cut -d' ' -f1-3 /proc/loadavg)"
  echo "window: last ~${LABEL} (${MIN} min, grain=${GRAIN})"
  echo "logs: ${LOGS[*]}"
  echo "patterns: ${#PATTERNS[@]} keys"
  echo

  TMP=$(mktemp)
  # Stream matching lines from all logs
  {
    for f in "${LOGS[@]}"; do
      if [[ "$f" == *.gz ]]; then
        zcat -f -- "$f" 2>/dev/null || gzip -dc "$f"
      else
        cat -- "$f"
      fi
    done
  } | awk -v pats="${PATTERNS[*]}" '
  BEGIN{n=split(pats,p," ")}
  { for(i=1;i<=n;i++) if (index($0, "[" p[i])>0) { print; next } }
  ' > "$TMP"

  echo "lines in window: $(wc -l < "$TMP")"
  echo

  echo "=== status ==="
  awk -F\" '{split($3,a," "); print a[1]}' "$TMP" | sort | uniq -c | sort -rn
  echo

  echo "=== top routes (all) ==="
  awk -F\" '{print $2}' "$TMP" | awk '{print $2}' | sed 's/?.*//' | sort | uniq -c | sort -rn | head -25
  echo

  echo "=== top routes getting HTTP 200 ==="
  awk -F\" '{split($3,a," "); if(a[1]=="200") print $2}' "$TMP" \
    | awk '{print $2}' | sed 's/?.*//' | sort | uniq -c | sort -rn | head -25
  echo

  echo "=== heavy PHP: details|bibtex|pdf|versions|impact-chart|confirm-human ==="
  awk -F\" '$2 ~ /\/(site\/(details|download-bibtex|get-pdf-link|get-versions|confirm-human)|details|api\/impact-chart)/ {
    split($2,r," "); path=r[2]; sub(/\?.*/,"",path)
    split($3,a," "); code=a[1]
    print path, code
  }' "$TMP" | sort | uniq -c | sort -rn | head -40
  echo

  echo "=== referrer on heavy PHP ==="
  awk -F\" '$2 ~ /\/(site\/(details|download-bibtex|get-pdf-link|get-versions)|details|api\/impact-chart)/ {
    ref=$4
    if (ref=="-" || ref=="") empty++; else has++;
    total++
  }
  END{
    printf "total: %d  no-ref: %d (%.1f%%)  has-ref: %d (%.1f%%)\n",
      total+0, empty+0, (total?100*empty/total:0), has+0, (total?100*has/total:0)
  }' "$TMP"
  echo

  echo "=== top referrer hosts on heavy PHP (non-empty) ==="
  awk -F\" '$2 ~ /\/(site\/(details|download-bibtex|get-pdf-link|get-versions)|details|api\/impact-chart)/ {
    ref=$4
    if (ref=="-" || ref=="") next
    print ref
  }' "$TMP" | sed -E 's#https?://([^/]+).*#\1#' | sort | uniq -c | sort -rn | head -20
  echo

  echo "=== top 30 IPs overall (200) ==="
  awk -F\" '{split($3,a," "); if(a[1]=="200"){split($1,b," "); print b[1]}}' "$TMP" \
    | sort | uniq -c | sort -rn | head -30
  echo

  echo "=== top 30 IPs on heavy PHP (200) ==="
  awk -F\" '$2 ~ /\/(site\/(details|download-bibtex|get-pdf-link|get-versions)|details|api\/impact-chart)/ {
    split($3,a," "); if(a[1]!="200") next
    split($1,b," "); print b[1]
  }' "$TMP" | sort | uniq -c | sort -rn | head -30
  echo

  echo "=== top /24 on heavy PHP (200) ==="
  awk -F\" '$2 ~ /\/(site\/(details|download-bibtex|get-pdf-link|get-versions)|details|api\/impact-chart)/ {
    split($3,a," "); if(a[1]!="200") next
    split($1,b," "); ip=b[1]; n=split(ip,o,"."); print o[1]"."o[2]"."o[3]".0/24"
  }' "$TMP" | sort | uniq -c | sort -rn | head -25
  echo

  echo "=== top /24 overall (any status) ==="
  awk '{print $1}' "$TMP" | awk -F. '{print $1"."$2"."$3".0/24"}' | sort | uniq -c | sort -rn | head -25
  echo

  echo "=== top User-Agents on heavy PHP (200), truncated ==="
  awk -F\" '$2 ~ /\/(site\/(details|download-bibtex|get-pdf-link|get-versions)|details|api\/impact-chart)/ {
    split($3,a," "); if(a[1]!="200") next
    print $6
  }' "$TMP" | sed 's/\\$//' | cut -c1-120 | sort | uniq -c | sort -rn | head -20
  echo

  echo "=== confirm-human hits ==="
  grep -c 'confirm-human\|confirm_human\|Confirm you are human' "$TMP" || true
  awk -F\" '$2 ~ /confirm-human/ {
    split($3,a," "); print a[1]
  }' "$TMP" | sort | uniq -c | sort -rn
  echo

  echo "=== openaire / impact-chart ==="
  grep -cE 'beta\.explore\.openaire\.eu|/api/impact-chart' "$TMP" || true
  echo

  echo "=== 403 /24 (blocked but connecting) ==="
  awk -F\" '{split($3,a," "); if(a[1]=="403"){split($1,b," "); ip=b[1]; n=split(ip,o,"."); print o[1]"."o[2]"."o[3]".0/24"}}' "$TMP" \
    | sort | uniq -c | sort -rn | head -15
  echo

  echo "=== iptables DROP counters (scraper ranges) ==="
  iptables -L INPUT -n -v 2>/dev/null | grep -E 'DROP' | head -40 \
    || echo '(no matching rules or no access)'
  echo
  echo DONE
  rm -f "$TMP"
} | tee "$OUT"

chmod a+r "$OUT"
echo "Wrote $OUT"
