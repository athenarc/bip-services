#!/bin/bash
# Analyse last N hours of BIP traffic, propose scraper CIDRs, let you pick by number,
# apply live iptables DROP, and persist into 50_bip_scrapers (repo + /etc).
#
# Usage:
#   sudo bash /data/www/bip/scripts/propose-and-block-scrapers/propose-and-block-scrapers.sh [hours]
# Default: 24 hours.
#
# At the prompt:  1,3,5-7   or  all   or  q

set -euo pipefail

HOURS="${1:-24}"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PYLIB="$SCRIPT_DIR/propose_block_lib.py"
LOGDIR=/var/log/apache2
REPO_LIST=/data/www/bip/scripts/propose-and-block-scrapers/50_bip_scrapers
ETC_LIST=/etc/iptables/rules/input/50_bip_scrapers
OUT=/tmp/bip-propose-block.txt
TMPDIR=$(mktemp -d)
trap 'rm -rf "$TMPDIR"' EXIT

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Run with sudo: sudo bash $0 $*" >&2
  exit 1
fi

if ! [[ "$HOURS" =~ ^[0-9]+$ ]] || [[ "$HOURS" -lt 1 ]]; then
  echo "hours must be a positive integer" >&2
  exit 1
fi

echo "=== BIP propose-and-block ==="
echo "Generated: $(date)"
echo "window: last ${HOURS}h"
echo "workers: $(pgrep -c apache2)  load: $(cut -d' ' -f1-3 /proc/loadavg)"
echo

python3 "$PYLIB" collect "$HOURS" "$LOGDIR" "$TMPDIR"

{
  iptables -S INPUT 2>/dev/null | awk '/-j DROP/ && /-s / {
    for (i=1;i<=NF;i++) if ($i=="-s") { print $(i+1); break }
  }'
  grep -E '^\s*iptables .* -s ' "$REPO_LIST" "$ETC_LIST" 2>/dev/null \
    | sed -E 's/.* -s ([^ ]+).*/\1/' || true
} | sort -u > "$TMPDIR/already.txt"

python3 "$PYLIB" propose "$TMPDIR/window.txt" "$TMPDIR/already.txt" "$TMPDIR/proposals.txt"

PROPOSALS="$TMPDIR/proposals.txt"
if [[ ! -s "$PROPOSALS" ]]; then
  echo "No scraper /24 candidates above threshold in the last ${HOURS}h."
  echo "(Already-blocked, Cloudflare, Bing/Google, and OpenAIRE-heavy nets are skipped.)"
  exit 0
fi

{
  echo "=== Proposed /24 blocks (heavy PHP: details/bibtex/pdf/versions, HTTP 200) ==="
  echo "Skipped: already in DROP list, Cloudflare, Bing/Google/Apple, IMIS, OpenAIRE-heavy."
  echo "CC/Org/Hint from Team Cymru DNS + reverse DNS (approx; one sample IP per /24)."
  echo
  printf "%-3s %-15s %7s %7s %6s %4s %-3s %-24s %-16s %-22s %s\n" \
    "#" "CIDR" "Reqs" "No-ref" "IPs" "OA" "CC" "Org" "Hint" "TOP_PATH" "UA"
  printf "%-3s %-15s %7s %7s %6s %4s %-3s %-24s %-16s %-22s %s\n" \
    "---" "---------------" "-------" "-------" "------" "----" "---" \
    "------------------------" "----------------" "----------------------" "----------------"
  while IFS="$(printf '\t')" read -r num cidr score heavy noref nips oa country org hint path ua; do
    printf "%-3s %-15s %7s %7s %6s %4s %-3s %-24s %-16s %-22s %s\n" \
      "$num" "$cidr" "$heavy" "$noref" "$nips" "$oa" "$country" "$org" "$hint" "$path" "$ua"
  done < "$PROPOSALS"
  echo
} | tee "$OUT"
chmod a+r "$OUT"

echo "Report also at $OUT"
echo
echo "Select numbers to block (e.g. 1,3,5-7), 'all', or 'q' to quit:"
read -r SELECTION

if [[ -z "$SELECTION" || "$SELECTION" == "q" || "$SELECTION" == "Q" ]]; then
  echo "Aborted; nothing blocked."
  exit 0
fi

NUMS_FILE="$TMPDIR/nums.txt"
python3 "$PYLIB" expand "$SELECTION" "$PROPOSALS" > "$NUMS_FILE"
if [[ ! -s "$NUMS_FILE" ]]; then
  echo "No valid selection."
  exit 1
fi

CHOSEN_CIDRS=()
while IFS="$(printf '\t')" read -r num cidr score heavy noref nips oa country org hint path ua; do
  while read -r n; do
    if [[ "$num" == "$n" ]]; then
      CHOSEN_CIDRS+=("$cidr")
    fi
  done < "$NUMS_FILE"
done < "$PROPOSALS"

if [[ ${#CHOSEN_CIDRS[@]} -eq 0 ]]; then
  echo "No matching CIDRs."
  exit 1
fi

echo
echo "Will DROP and persist:"
for cidr in "${CHOSEN_CIDRS[@]}"; do
  echo "  $cidr"
done
echo
read -r -p "Confirm? [y/N] " CONFIRM
if [[ ! "$CONFIRM" =~ ^[Yy]$ ]]; then
  echo "Aborted."
  exit 0
fi

persist_line() {
  local cidr="$1"
  local line="iptables -A INPUT -s ${cidr} -j DROP"
  local comment="# added $(date -Iseconds) via propose-and-block-scrapers.sh"
  for f in "$REPO_LIST" "$ETC_LIST"; do
    if [[ ! -f "$f" ]]; then
      echo "WARN: missing $f - creating" >&2
      mkdir -p "$(dirname "$f")"
      printf '%s\n' '#!/bin/bash' '# BIP scraper DROPs' '' > "$f"
      chmod +x "$f"
    fi
    if grep -qE "iptables -A INPUT -s ${cidr//./\\.} -j DROP" "$f" 2>/dev/null; then
      echo "  persist already: $cidr in $f"
      continue
    fi
    printf '\n%s\n%s\n' "$comment" "$line" >> "$f"
    echo "  persisted: $cidr -> $f"
  done
}

for cidr in "${CHOSEN_CIDRS[@]}"; do
  if iptables -C INPUT -s "$cidr" -j DROP 2>/dev/null; then
    echo "  live already: $cidr"
  else
    iptables -I INPUT 2 -s "$cidr" -j DROP
    echo "  live added:   $cidr"
  fi
  persist_line "$cidr"
done

chmod +x "$REPO_LIST" "$ETC_LIST" 2>/dev/null || true

echo
echo "Done. Live DROP + persisted in:"
echo "  $REPO_LIST"
echo "  $ETC_LIST"
echo "Workers now: $(pgrep -c apache2)"
echo
echo "Verify:"
echo "  sudo iptables -L INPUT -n -v | head -40"
