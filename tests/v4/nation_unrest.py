#!/usr/bin/env python3
"""LMCodes: protest, a general strike, a plot and a city that leaves the union.  python3 tests/v4/nation_unrest.py  (reinstalls the game it is run in, with --world)"""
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
r = php("tests/v4/nation_unrest_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "nation_unrest_engine.php passes", r.stderr or r.stdout[-300:])

words = open(os.path.join(ROOT, "engine/nation/unrest.php"), "rb").read()
code = open(os.path.join(ROOT, "engine/mods/NationUnrest.php"), "rb").read()
said = words.split(b"return [")[1]
check(all(b < 128 for b in words + code) and not re.search(rb"staff|administrator|admin\b|\bgame\b|player|computer|percent|%", said.lower()), "the lines are plain letters, and none says who he is or what he is not")
lines = [x.replace("\\'", "'") for x in re.findall(r"'((?:[^'\\]|\\.)*)'", said.decode()) if len(x) > 30]
room = {"city": "Halcyon Sound", "don": "Bartholomew Ravensworth", "who": "Bartholomew Ravensworth", "ask": "something built for once", "what": "the Hall has signed for a lawyer for everybody", "n": "1,234", "b": "Halcyon Sound"}
long = [x for x in lines if len(re.sub(r"\{(\w+)\}", lambda m: room[m[1]], x)) > 255 or len(x) > 190]
check(not long, "and none is too long to print", long)
keys = dict(re.findall(r"'(unrest_\w+)' => \[(.*?)\],\n", said.decode(), re.S))
used = set(re.findall(rb"nation_line\(['\"](unrest_\w+)['\"]", code))
check(all(k.decode() in keys for k in used), "every line that is asked for is there", used)
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
