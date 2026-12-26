#!/usr/bin/env python3
"""LMCodes: The Hand, below its room: every engine set there is (tests/v4/god_*_engine.php), each in a game of its own.  python3 tests/v4/god.py [part of a name ...]  (reinstalls the game it is run in, with --world)"""
import glob
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
sets = sorted(os.path.basename(f) for f in glob.glob(os.path.join(ROOT, "tests", "v4", "god_*_engine.php")))
sets = [s for s in sets if len(sys.argv) < 2 or any(a in s for a in sys.argv[1:])]
check(sets != [], "there are sets to run")
for s in sets:
    print(f"### {s}")
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
    if r.returncode:
        check(False, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
        continue
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    r = php(f"tests/v4/{s}")
    print(r.stdout.replace("\nall good\n", "").rstrip())
    check(r.returncode == 0 and r.stdout.rstrip().endswith("all good"), f"{s} passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
