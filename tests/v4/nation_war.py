#!/usr/bin/env python3
"""LMCodes: a short war between two cities, fought by residents.  python3 tests/v4/nation_war.py  (reinstalls the game it is run in, with --world)"""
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
r = php("tests/v4/nation_war_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "nation_war_engine.php passes", r.stderr or r.stdout[-300:])

words = open(os.path.join(ROOT, "engine/nation/war.php"), "rb").read()
code = open(os.path.join(ROOT, "engine/mods/NationWar.php"), "rb").read()
said = re.sub(rb"'war_\w+' =>", b"", words.split(b"return [", 1)[1].lower())
check(all(b < 128 for b in words + code), "plain letters only")
check(not re.search(rb"staff|administrator|admin\b|a game|the game|player|computer|harrow", said), "the lines do not say who asked for it, nor that anybody plays")
city = "Harrow Cross Junction"          # longer than any there is
who = "Bartholomew Featherstonehaugh"
long = []
for x in re.findall(r"'((?:[^'\\]|\\.)*)'", words.decode().split("return [", 1)[1]):
    x = re.sub(r"\{(win|lose)\} (?=of|met|held|got)", who + " ", x)
    x = x.replace("{why}", "something a mayor is said to have said at dinner").replace("{demand}", "a trade deal on its own terms").replace("{money}", "$1,000,000").replace("{n}", "1,000").replace("{place}", "the bottom of Station Road")
    x = re.sub(r"\{\w+\}", city, x)
    if len(x) > 190:
        long.append((len(x), x))
check(not long, "and none is too long to print", long)
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
