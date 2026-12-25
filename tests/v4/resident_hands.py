#!/usr/bin/env python3
"""LMCodes: the ordinary hands of residents' companies, below the pages and on them.  python3 tests/v4/resident_hands.py  (needs a fresh game from tools/dev/setup.php)"""
import html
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


def text(page):
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", page)))


r = subprocess.run(["php", "tests/v4/resident_hands_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_hands_engine.php passes", r.stderr or r.stdout[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    firm = sql("SELECT id FROM v4_firms WHERE npc = 1 AND state = 'open' AND kind = 'ships'")[0][0]
    sql("DELETE FROM v4_resident_hands")
    sql(f"""INSERT INTO v4_resident_hands (userid, firm, wage, since) SELECT r.userid, {firm}, 1700, 5 FROM v4_residents r WHERE r.state = 1 AND NOT EXISTS (SELECT 1 FROM v4_firms f WHERE f.owner = r.userid)
        AND NOT EXISTS (SELECT 1 FROM v4_firm_staff s WHERE s.userid = r.userid) ORDER BY r.userid LIMIT 9""")
    page = text(p.get(f"/firms.php?f={firm}")[2])
    check("9 residents work here as ordinary hands, for about $1,700 a day" in page and "And 3 more" in page, "the company's page says how many there are, and shows a few", page[-1500:])
    check("free;" in page, "and there are posts for a player beside them")
    hand = sql("SELECT MIN(userid) FROM v4_resident_hands")[0][0]
    raw = p.get(f"/viewuser.php?u={hand}")[2]
    check("Works at" in text(raw) and f"firms.php?f={firm}" in raw and "Hand, $1,700 a day" in text(raw), "their own page says where they work", text(raw)[:900])
    staff = sql(f"SELECT userid FROM v4_firm_staff WHERE firm = {firm} LIMIT 1")
    if staff:
        check("Works at" in text(p.get(f"/viewuser.php?u={staff[0][0]}")[2]), "and so does that of somebody at a post")
    boss = sql(f"SELECT owner FROM v4_firms WHERE id = {firm}")[0][0]
    check("Works at" not in text(p.get(f"/viewuser.php?u={boss}")[2]), "but not the owner's")
    sql("DELETE FROM v4_resident_hands")
    check("Nobody beyond the posts" in text(p.get(f"/firms.php?f={firm}")[2]), "a company without any says that")

print("\nall good" if not failed else f"\n{failed} FAILED")
sys.exit(1 if failed else 0)
