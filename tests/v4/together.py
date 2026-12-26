#!/usr/bin/env python3
"""LMCodes: where the big features meet, so that one does not undo or trip over another (tests/v4/together_engine.php).  python3 tests/v4/together.py  (reinstalls the game it is run in, with --world)"""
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
for s in ["together_engine.php"]:
    print(f"### {s}")
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world", "--residents=200")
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
