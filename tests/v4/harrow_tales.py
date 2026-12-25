#!/usr/bin/env python3
"""LMCodes: what the city hears of Old Man Harrow, and what it never does.  python3 tests/v4/harrow_tales.py  (reinstalls the game it is run in, with --world)"""
import glob
import json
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/harrow_tales_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "harrow_tales_engine.php passes", r.stderr or r.stdout[-300:])

# two hands on the one button
sql("UPDATE v4_harrow SET shown = 0, shown_as = 0")
sql("DELETE FROM v4_wire")
two = [subprocess.Popen(["php", "tests/v4/harrow_tales_engine.php", "name"], cwd=ROOT, stdout=subprocess.PIPE, text=True) for _ in range(2)]
said = sorted(str(json.loads(p.communicate()[0].strip().splitlines()[-1])) for p in two)
n = php("-r", "echo 1;").stdout and sql("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'is Old Man Harrow%'")
check(said == ["None", "The city knows already."] and re.findall(r"\d+", str(n))[-1:] == ["1"], "two hands on the button at once, and it is said once", [said, n])

# where it is known who he is
who = []
for f in glob.glob(os.path.join(ROOT, "*.php")) + glob.glob(os.path.join(ROOT, "engine/**/*.php"), recursive=True):
    name = os.path.relpath(f, ROOT)
    if re.search(r"shown_as|v4_harrow_log", open(f, encoding="latin-1").read()) and not re.match(r"engine/schema/|engine/mods/Harrow|staff_harrow", name):
        who.append(name)
check(not who, "nothing outside his own files reads whose chair it is, or his book", who)
words = open(os.path.join(ROOT, "engine/harrow/words.php"), "rb").read()
check(all(b < 128 for b in words), "the words are plain letters")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
