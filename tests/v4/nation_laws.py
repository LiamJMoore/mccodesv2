#!/usr/bin/env python3
"""LMCodes: what the government of Dons proposes, argues over and passes.  python3 tests/v4/nation_laws.py  (reinstalls the game it is run in, with --world)"""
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
r = php("tests/v4/nation_laws_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "nation_laws_engine.php passes", r.stderr or r.stdout[-300:])

words = open(os.path.join(ROOT, "engine/nation/laws.php"), "rb").read()
code = open(os.path.join(ROOT, "engine/mods/NationLaws.php"), "rb").read()
check(all(b < 128 for b in words + code), "the words and the laws are plain letters")
check(not re.search(rb"\b(staff|administrator|admin|game|player|computer)", words.split(b"return [")[1].lower()), "and no line for the street says who else might have asked")
with_names = {"don": "Bartholomew Featherstonhaugh", "other": "Bartholomew Featherstonhaugh", "city": "Halcyon Sound", "a": "Halcyon Sound", "b": "Port Meridian", "law": "the Right of Meeting Act", "until": "Wednesday 30 September",
              "yes": "10", "nay": "10", "need": "10", "what": "blankets and soup", "money": "$1,234,567", "thing": "first call on the good cranes", "why": "People are in the streets, and something has to be done."}
long = []
for x in re.findall(r"(?<=[\[ ])'((?:[^'\\]|\\.)*)'(?=[,\]])", words.decode().split("return [")[1]):
    said = re.sub(r"\{(\w+)\}", lambda m: with_names[m[1]], x.replace("\\'", "'"))
    if len(said) > 190:
        long.append((len(said), said))
check(not long, "and none is too long to print, with the longest names there are", long)
r = php("tools/dev/income.php")
check("Within bounds." in r.stdout and "A law on wages" in r.stdout, "what a law adds to a day's pay is in the sums, and within bounds", r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
