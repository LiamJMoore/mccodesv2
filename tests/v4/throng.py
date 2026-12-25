#!/usr/bin/env python3
"""LMCodes: ten thousand residents: when they come and go, how often they have a turn, and that no page goes through all of them.  python3 tests/v4/throng.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


r = subprocess.run(["php", "tests/v4/throng_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "throng_engine.php passes", r.stderr or r.stdout[-300:])

# the pages that list them, with a throng in the game (the engine's checks leave one)
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "a player comes in")
    pages = ["residents.php", "residents.php?city=1", "residents.php?p=2", "userlist.php", "userlist.php?who=all&st=50", "userlist.php?who=all&by=laston&ord=asc", "usersonline.php", "search.php?folk=residents", "search.php?folk=residents&state=free",
             "search.php?folk=residents&name=a", "targets.php", "explore.php", "explore.php?d=docks", "monorail.php", "itemmarket.php", "showroom.php?v=meet", "blackout.php", "dirt.php", "loft.php?see=homes", "funny.php", "stocks.php"]
    bad = []
    for page in pages:
        code, _, body = p.get("/" + page)
        if code != 200 or re.search(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out", body):
            bad.append((page, code))
    check(bad == [], f"{len(pages)} pages that show residents open", bad)
    for page in ("residents.php", "userlist.php?who=all", "usersonline.php", "search.php?folk=residents"):
        body = p.get("/" + page)[2]
        n = int(re.search(r'class="foot">(\d+) queries', body).group(1))
        check("(resident)" in body and n <= 24, f"{page} has some of them, in at most 24 queries", n)
    body = a.get("/staff_battletent.php?action=addbot")[2]
    check("(resident)" not in body, "the list of who can fight in the tent leaves them out: ten thousand names are no use in a menu")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
