#!/bin/bash
# Snapshot of who is filling workers. Run: sudo bash /data/www/bip/tmp/analyse-now.sh [minutes]
# Writes /tmp/bip-now-report.txt (world-readable).
set -uo pipefail
MIN=${1:-10}
LOG=/var/log/apache2/bip-access.log
OUT=/tmp/bip-now-report.txt
PATTERNS=()
for ((i=0; i<MIN; i++)); do
  PATTERNS+=("$(date -d "$i minutes ago" '+%d/%b/%Y:%H:%M')")
done

{
  echo "=== BIP load snapshot ==="
  echo "Generated: $(date)"
  echo "workers: $(pgrep -c apache2)  load: $(cut -d' ' -f1-3 /proc/loadavg)"
  echo "window: last ~${MIN} min"
  echo "patterns: ${PATTERNS[*]}"
  echo

  TMP=$(mktemp)
  awk -v pats="${PATTERNS[*]}" '
  BEGIN{n=split(pats,p," ")}
  { for(i=1;i<=n;i++) if (index($0, "[" p[i])>0) { print; next } }
  ' "$LOG" > "$TMP"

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
  iptables -L INPUT -n -v 2>/dev/null | grep -E '43\.(172|173)\.|87\.|46\.18\.90|146\.103|162\.141|5\.135\.131' | head -20 \
    || echo '(no matching rules or no access)'
  echo
  echo DONE
  rm -f "$TMP"
} | tee "$OUT"

chmod a+r "$OUT"
echo "Wrote $OUT"
