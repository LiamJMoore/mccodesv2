#!/usr/bin/env python3
"""LMCodes: what Old Man Harrow tells the Dons, below the page.  python3 tests/v4/harrow_orders.py  (reinstalls the game it is run in, with --world)"""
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
r = php("tests/v4/harrow_orders_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "harrow_orders_engine.php passes", r.stderr or r.stdout[-300:])

raw = open(os.path.join(ROOT, "engine/harrow/orders.php"), "rb").read()
words = raw.split(b"return [")[1].decode("latin-1")
check(all(b < 128 for b in raw), "the lines are plain letters")
public = words[words.index("'city' => [\n"):words.index("'thanks' =>")]
bad = re.findall(r"\b(staff|admin\w*|harrow|moderator|owner of the game)\b", re.sub(r"/\*.*?\*/", "", words, flags=re.S), re.I)
check(not bad and "vault" not in public.lower() and "tribute" not in public.lower(), "none of them says who he is, and what the city reads does not say who asked", bad)
long = [x for x in re.findall(r"'((?:[^'\\]|\\.)*)'", public) if len(x) > 300] + [x for x in re.findall(r"'((?:[^'\\]|\\.)*)'", words.replace(words[words.index("'letters' =>"):words.index("'letter_end' =>")], "")) if len(x) > 190]
check(not long, "and none is too long to keep", long)
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
