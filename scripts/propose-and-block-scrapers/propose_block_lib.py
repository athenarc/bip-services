#!/usr/bin/env python3
# Helpers for propose-and-block-scrapers.sh (Python 3.6 compatible).
from __future__ import print_function

import gzip
import ipaddress
import os
import re
import subprocess
import sys
import time
from collections import defaultdict
from datetime import datetime


def cmd_collect(hours, logdir, outdir):
    cutoff = time.time() - int(hours) * 3600
    months = {m: i for i, m in enumerate(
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
            hms, tz = rest.rsplit(" ", 1)
            hh, mm, ss = hms.split(":")
            dt = datetime(
                int(year_s), months[mon_s], int(day_s),
                int(hh), int(mm), int(ss),
            )
            return dt.timestamp()
        except Exception:
            return None

    candidates = []
    for name in sorted(os.listdir(logdir)):
        if not name.startswith("bip-access.log"):
            continue
        path = os.path.join(logdir, name)
        try:
            if os.path.getmtime(path) < cutoff - 86400:
                continue
        except OSError:
            continue
        candidates.append(path)

    out_path = os.path.join(outdir, "window.txt")
    n = 0
    with open(out_path, "w") as out:
        for path in candidates:
            opener = gzip.open if path.endswith(".gz") else open
            try:
                f = opener(path, "rt")
            except OSError as e:
                sys.stderr.write("skip %s: %s\n" % (path, e))
                continue
            with f:
                for line in f:
                    ts = parse_ts(line)
                    if ts is None or ts < cutoff:
                        continue
                    out.write(line)
                    n += 1
    print("log files scanned: %d" % len(candidates))
    print("lines in window: %d" % n)


def is_subnet_of(a, b):
    return (
        int(a.network_address) >= int(b.network_address)
        and int(a.broadcast_address) <= int(b.broadcast_address)
    )


def dig_txt(name):
    try:
        out = subprocess.check_output(
            ["dig", "+time=2", "+tries=1", "+short", name, "TXT"],
            stderr=subprocess.DEVNULL,
            universal_newlines=True,
        )
    except (subprocess.CalledProcessError, OSError):
        return ""
    line = out.strip().splitlines()[0] if out.strip() else ""
    return line.strip().strip('"')


def dig_ptr(ip):
    try:
        out = subprocess.check_output(
            ["dig", "+time=2", "+tries=1", "+short", "-x", ip],
            stderr=subprocess.DEVNULL,
            universal_newlines=True,
        )
    except (subprocess.CalledProcessError, OSError):
        return ""
    for line in out.strip().splitlines():
        line = line.strip().rstrip(".")
        if line and not line.startswith(";;"):
            return line
    return ""


def lookup_net_meta(sample_ip, top_ua):
    """Country / ASN org / bot hint via Team Cymru DNS + PTR (no whois pkg)."""
    parts = sample_ip.split(".")
    if len(parts) != 4:
        return "?", "?", "-"
    rev = "%s.%s.%s.%s" % (parts[3], parts[2], parts[1], parts[0])
    origin = dig_txt("%s.origin.asn.cymru.com" % rev)
    # "132203 | 43.172.0.0/18 | SG | apnic | 1989-02-21"
    country = "?"
    asn = ""
    if origin:
        bits = [b.strip() for b in origin.split("|")]
        if bits:
            asn = bits[0].split()[0]
        if len(bits) >= 3:
            country = bits[2] or "?"

    org = "?"
    if asn:
        peer = dig_txt("AS%s.asn.cymru.com" % asn)
        # "132203 | CN | apnic | 2012-03-13 | TENCENT-NET-AP-CN - Tencent ..."
        if peer:
            bits = [b.strip() for b in peer.split("|")]
            if len(bits) >= 5:
                org = bits[4]
            elif len(bits) >= 2:
                org = bits[1]
    # shorten org for table column (must fit Org width in shell printf)
    if len(org) > 24:
        org = org[:21] + "..."

    ptr = dig_ptr(sample_ip)
    ua_l = (top_ua or "").lower()
    ptr_l = ptr.lower()
    org_l = org.lower()

    bot_keys = (
        "bot", "crawl", "spider", "scrape", "petal", "semrush", "ahrefs",
        "bytespider", "amazonbot", "keenable", "sleepbot", "dotbot",
    )
    cloud_keys = (
        "tencent", "alibaba", "aliyun", "huawei", "byteplus", "volcano",
        "onebroadband", "oneca", "digitalocean", "choopa", "wowrack",
    )

    hint = "-"
    if any(k in ptr_l for k in bot_keys) or any(k in ua_l for k in bot_keys):
        hint = "bot-likely"
        if ptr:
            hint = "bot:" + ptr.split(".")[0][:12]
    elif any(k in org_l for k in cloud_keys):
        hint = "cloud-scrape?"
    elif ptr:
        hint = "ptr:" + ptr[:12]

    if len(hint) > 16:
        hint = hint[:13] + "..."

    return country, org, hint


def cmd_propose(window, already_path, out_path):
    already = set()
    with open(already_path) as f:
        for line in f:
            s = line.strip()
            if not s:
                continue
            try:
                already.add(str(ipaddress.ip_network(s, strict=False)))
            except ValueError:
                pass

    never_prefixes = [
        "104.16.0.0/12",
        "104.28.0.0/15",
        "172.64.0.0/13",
        "162.158.0.0/15",
        "141.101.64.0/18",
        "195.251.63.0/24",
        "66.249.0.0/16",
        "40.77.0.0/16",
        "52.167.0.0/16",
        "207.46.0.0/16",
        "17.0.0.0/8",
        "127.0.0.0/8",
    ]
    never_nets = [ipaddress.ip_network(p) for p in never_prefixes]

    def is_never(net):
        for n in never_nets:
            if is_subnet_of(net, n) or net == n:
                return True
        return False

    def already_covers(net):
        for a in already:
            try:
                an = ipaddress.ip_network(a)
            except ValueError:
                continue
            if is_subnet_of(net, an) or net == an:
                return True
        return False

    heavy_re = re.compile(
        r"^/(site/(details|download-bibtex|get-pdf-link|get-versions)|details)(/|$)"
    )
    line_re = re.compile(
        r'^(\S+) \S+ \S+ \[[^\]]+\] "(\S+) ([^ ]+) [^"]*" (\d+) \S+ "([^"]*)" "([^"]*)"'
    )

    stats = defaultdict(lambda: {
        "heavy": 0, "heavy_noref": 0, "heavy_openaire": 0,
        "ips": set(), "uas": defaultdict(int), "paths": defaultdict(int),
    })

    with open(window) as f:
        for line in f:
            m = line_re.match(line)
            if not m:
                continue
            ip_s, method, path, status, ref, ua = m.groups()
            path = path.split("?", 1)[0]
            if not heavy_re.match(path):
                continue
            if status != "200":
                continue
            try:
                ip = ipaddress.ip_address(ip_s)
            except ValueError:
                continue
            if ip.version != 4:
                continue
            net24 = ipaddress.ip_network("%s/24" % ip_s, strict=False)
            key = str(net24)
            st = stats[key]
            st["heavy"] += 1
            st["ips"].add(ip_s)
            st["paths"][path] += 1
            st["uas"][ua[:80]] += 1
            if ref in ("-", ""):
                st["heavy_noref"] += 1
            elif "openaire.eu" in ref.lower():
                st["heavy_openaire"] += 1

    proposals = []
    for key, st in stats.items():
        net = ipaddress.ip_network(key)
        if is_never(net) or already_covers(net):
            continue
        heavy = st["heavy"]
        if heavy < 30:
            continue
        noref_ratio = st["heavy_noref"] / float(heavy)
        oa_ratio = st["heavy_openaire"] / float(heavy)
        if oa_ratio >= 0.4:
            continue
        if noref_ratio < 0.5 and heavy < 80:
            continue
        if noref_ratio < 0.35:
            continue

        top_ua = max(st["uas"].items(), key=lambda x: x[1])[0] if st["uas"] else ""
        top_path = max(st["paths"].items(), key=lambda x: x[1])[0] if st["paths"] else ""
        ul = top_ua.lower()
        if any(x in ul for x in (
            "googlebot", "bingbot", "applebot", "duckduckbot", "yandexbot",
        )):
            continue

        score = heavy * (0.5 + noref_ratio) * (1 + 0.05 * len(st["ips"]))
        sample_ip = sorted(st["ips"])[0]
        # score, cidr, heavy, noref, ips, oa, path, ua, sample_ip
        proposals.append((
            score, key, heavy, st["heavy_noref"], len(st["ips"]),
            st["heavy_openaire"], top_path, top_ua, sample_ip,
        ))

    proposals.sort(reverse=True)
    proposals = proposals[:40]

    sys.stderr.write("Looking up ASN/country/PTR for %d nets...\n" % len(proposals))
    with open(out_path, "w") as out:
        for i, row in enumerate(proposals, 1):
            score, cidr, heavy, noref, nips, oa, path, ua, sample_ip = row
            country, org, hint = lookup_net_meta(sample_ip, ua)
            ua_col = ua.replace("\t", " ")[:48]
            # tabs: num cidr score heavy noref nips oa country org hint path ua
            out.write("%d\t%s\t%.1f\t%d\t%d\t%d\t%d\t%s\t%s\t%s\t%s\t%s\n" % (
                i, cidr, score, heavy, noref, nips, oa,
                country, org, hint, path, ua_col,
            ))
    print("proposals: %d" % len(proposals))


def cmd_expand(sel, path):
    max_n = sum(1 for _ in open(path))
    chosen = set()
    if sel.strip().lower() == "all":
        chosen = set(range(1, max_n + 1))
    else:
        for part in sel.split(","):
            part = part.strip()
            if not part:
                continue
            if "-" in part:
                a, b = part.split("-", 1)
                a, b = int(a), int(b)
                chosen.update(range(min(a, b), max(a, b) + 1))
            else:
                chosen.add(int(part))
    for n in sorted(chosen):
        if 1 <= n <= max_n:
            print(n)


def main():
    if len(sys.argv) < 2:
        sys.stderr.write(
            "usage: propose_block_lib.py collect|propose|expand ...\n"
        )
        sys.exit(2)
    cmd = sys.argv[1]
    if cmd == "collect":
        cmd_collect(sys.argv[2], sys.argv[3], sys.argv[4])
    elif cmd == "propose":
        cmd_propose(sys.argv[2], sys.argv[3], sys.argv[4])
    elif cmd == "expand":
        cmd_expand(sys.argv[2], sys.argv[3])
    else:
        sys.stderr.write("unknown command: %s\n" % cmd)
        sys.exit(2)


if __name__ == "__main__":
    main()
