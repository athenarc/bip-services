#!/usr/bin/env python3
# Python 3.6-compatible helpers for visualize-traffic.sh
from __future__ import print_function

import gzip
import os
import re
import subprocess
import sys
import time
from collections import defaultdict
from datetime import datetime, timedelta


MONTHS = {m: i for i, m in enumerate(
    "Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec".split(), 1)}


def parse_ts(line):
    i = line.find("[")
    j = line.find("]", i)
    if i < 0 or j < 0:
        return None
    stamp = line[i + 1:j]
    try:
        day_s, rest = stamp.split("/", 1)
        mon_s, rest = rest.split("/", 1)
        year_s, rest = rest.split(":", 1)
        hms, _tz = rest.rsplit(" ", 1)
        hh, mm, ss = hms.split(":")
        return datetime(
            int(year_s), MONTHS[mon_s], int(day_s),
            int(hh), int(mm), int(ss),
        )
    except Exception:
        return None


def bar_chart(rows, title, width=50):
    """rows: list of (label, value). Prints ASCII horizontal bars."""
    print(title)
    print("=" * len(title))
    if not rows:
        print("(no data)")
        print()
        return
    max_v = max(v for _, v in rows) or 1
    max_label = max(len(str(l)) for l, _ in rows)
    max_label = min(max_label, 28)
    for label, value in rows:
        lab = str(label)[:max_label].ljust(max_label)
        n = int(round(width * float(value) / max_v)) if max_v else 0
        bar = "#" * n
        if value >= 1000000:
            vstr = "%.1fM" % (value / 1000000.0)
        elif value >= 1000:
            vstr = "%.1fK" % (value / 1000.0)
        else:
            vstr = str(int(value))
        print("%s | %s %s" % (lab, bar, vstr))
    print()


def parse_iptables_count(s):
    """Parse iptables -v counts like 164K, 28M, 949K."""
    s = s.strip()
    if not s:
        return 0
    mult = 1
    if s[-1] in ("K", "k"):
        mult = 1000
        s = s[:-1]
    elif s[-1] in ("M", "m"):
        mult = 1000000
        s = s[:-1]
    elif s[-1] in ("G", "g"):
        mult = 1000000000
        s = s[:-1]
    try:
        return int(float(s) * mult)
    except ValueError:
        return 0


def cmd_requests(logdir, days):
    days = int(days)
    cutoff = datetime.now() - timedelta(days=days)
    # day -> count
    by_day = defaultdict(int)
    files = []
    for name in sorted(os.listdir(logdir)):
        if not name.startswith("bip-access.log"):
            continue
        path = os.path.join(logdir, name)
        try:
            if os.path.getmtime(path) < time.mktime(cutoff.timetuple()) - 86400:
                continue
        except OSError:
            continue
        files.append(path)

    for path in files:
        opener = gzip.open if path.endswith(".gz") else open
        try:
            f = opener(path, "rt")
        except OSError as e:
            sys.stderr.write("skip %s: %s\n" % (path, e))
            continue
        with f:
            for line in f:
                dt = parse_ts(line)
                if dt is None or dt < cutoff:
                    continue
                by_day[dt.strftime("%Y-%m-%d")] += 1

    # fill missing days with 0 for a continuous chart
    rows = []
    total = 0
    for i in range(days - 1, -1, -1):
        d = (datetime.now() - timedelta(days=i)).strftime("%Y-%m-%d")
        v = by_day.get(d, 0)
        total += v
        rows.append((d, v))

    print("BIP HTTP requests (access log) — last %d days" % days)
    print("Total in window: %s" % ("{:,}".format(total)))
    print("Log files scanned: %d" % len(files))
    print()
    bar_chart(rows, "1) Requests per day", width=40)
    return 0


def cmd_blocked(top_n):
    top_n = int(top_n)
    try:
        out = subprocess.check_output(
            ["iptables", "-L", "INPUT", "-n", "-v"],
            stderr=subprocess.STDOUT,
            universal_newlines=True,
        )
    except (subprocess.CalledProcessError, OSError) as e:
        sys.stderr.write("iptables failed (need root?): %s\n" % e)
        return 1

    rows = []
    # pkts bytes target ... source destination
    # 164K 9831K DROP ... 47.254.0.0/16 0.0.0.0/0
    for line in out.splitlines():
        if "DROP" not in line:
            continue
        parts = line.split()
        if len(parts) < 8:
            continue
        # find DROP index
        try:
            di = parts.index("DROP")
        except ValueError:
            continue
        pkts = parse_iptables_count(parts[0])
        # source is usually after "all -- * *" → look for IP-like token
        source = None
        for p in parts[di + 1:]:
            if re.match(r"^\d+\.\d+\.\d+\.\d+(\/\d+)?$", p):
                source = p
                break
        if not source or source in ("0.0.0.0/0", "0.0.0.0"):
            continue
        rows.append((source, pkts))

    rows.sort(key=lambda x: x[1], reverse=True)
    total = sum(v for _, v in rows)
    print("Firewall DROP counters (iptables INPUT)")
    print("NOTE: cumulative since each rule was added / counters last cleared —")
    print("      NOT a calendar 'last month' series (iptables does not keep history).")
    print("Total DROP packets (listed rules): %s" % ("{:,}".format(total)))
    print()
    bar_chart(rows[:top_n], "2) Blocked packets by source (top %d)" % top_n, width=40)
    return 0


def main():
    if len(sys.argv) < 2:
        sys.stderr.write("usage: visualize_traffic_lib.py requests|blocked ...\n")
        sys.exit(2)
    cmd = sys.argv[1]
    if cmd == "requests":
        sys.exit(cmd_requests(sys.argv[2], sys.argv[3]))
    if cmd == "blocked":
        sys.exit(cmd_blocked(sys.argv[2] if len(sys.argv) > 2 else "25"))
    sys.stderr.write("unknown command\n")
    sys.exit(2)


if __name__ == "__main__":
    main()
