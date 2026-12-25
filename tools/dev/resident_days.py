#!/usr/bin/env python3
"""LMCodes: some weeks of residents' business in a few minutes, with the game's own code and a clock that is put forward.

    python3 tools/dev/resident_days.py --days=60 [--every=10] [--fresh]

It works on a COPY of the database in config.php, called <name>_days, which it makes itself (--fresh: anew), and leaves the game alone. Nothing but the companies happens in it:
levels stand still, and nobody fights. Needs faketime and mysqldump. Prints what there is every so many days, and at the end who came out of it with what.
"""
import glob
import json
import os
import re
import subprocess
import sys
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
opt = dict((a.lstrip("-").split("=") + ["1"])[:2] for a in sys.argv[1:])
days, every = int(opt.get("days", 60)), int(opt.get("every", 10))
conf = open(os.path.join(ROOT, "config.php"), encoding="latin-1").read()
host, user, word, name = (re.search(rf"'{k}'\s*=>\s*'([^']*)'", conf).group(1) for k in ("hostname", "username", "password", "database"))
copy = name + "_days"
who = ["-h", host, "-u", user]
env = dict(os.environ, MYSQL_PWD=word)
have = subprocess.run(["mysql", *who, "-N", "-e", f"SHOW DATABASES LIKE '{copy}'"], env=env, capture_output=True, text=True).stdout.strip()
if "fresh" in opt or not have:
    subprocess.run(["mysql", *who, "-e", f"DROP DATABASE IF EXISTS `{copy}`; CREATE DATABASE `{copy}` CHARACTER SET latin1"], env=env, check=True)
    dump = subprocess.Popen(["mysqldump", *who, "--single-transaction", "--skip-lock-tables", name], env=env, stdout=subprocess.PIPE)
    subprocess.run(["mysql", *who, copy], env=env, stdin=dump.stdout, check=True)
    if dump.wait():
        sys.exit("The game could not be copied.")
start = int(time.time()) // 86400 * 86400
at = os.path.join(ROOT, "tools", "dev", "resident_days.php")
marks = "{}"
fake = next(iter(glob.glob("/usr/lib/*/faketime/libfaketime.so.1") + glob.glob("/usr/*/lib/faketime/libfaketime.so.1")), None) or sys.exit("Needs faketime.")
if have and "fresh" not in opt:                      # go on from where the last run stopped
    r = subprocess.run(["mysql", *who, "-N", "-e", f"SELECT MAX(day) FROM `{copy}`.v4_firms WHERE npc = 1"], env=env, capture_output=True, text=True).stdout.strip()
    if r.isdigit():
        start = max(start, int(r) * 86400 + 86400)
for day in range(1, days + 1):
    for hour in (0.2, 4, 8, 11, 14, 17, 20, 23):
        t = start + day * 86400 + int(hour * 3600)
        show = "show" if hour == 23 and (day % every == 0 or day == days) else ""
        r = subprocess.run(["php", at, copy, "end" if show and day == days else show], input=marks, env=dict(os.environ, TZ="UTC", LD_PRELOAD=fake, FAKETIME=time.strftime("@%Y-%m-%d %H:%M:%S", time.gmtime(t)), DONT_FAKE_MONOTONIC="1"), capture_output=True, text=True, encoding="latin-1", cwd=ROOT)
        if r.returncode or r.stderr.strip():
            sys.exit(f"day {day}, {hour}: {r.stderr or r.stdout}")
        marks, _, said = r.stdout.partition("\n")
        json.loads(marks)
        if show:
            print(f"-- day {day}\n{said.rstrip()}", flush=True)
