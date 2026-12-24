#!/usr/bin/env python3
"""LMCodes: what other modules build on in the residents: their hooks, their story book, and what a gang of theirs leaves behind.  python3 tests/v4/residents_base.py  (needs a fresh game from tools/dev/setup.php)"""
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


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    sql("UPDATE users SET level = 50, money = 90000000 WHERE userid = 2")
    body = p.form("/business.php", {"do": "open", "kind": "stand", "name": "Corner (resident)"}, "/business.php?k=stand")[0][2]
    check("Only residents carry that mark" in body and sql("SELECT COUNT(*) FROM v4_firms")[0][0] == "0", "a player's firm cannot carry the residents' mark", re.findall(r"data-outcome.{0,300}", body, re.S)[:1])
    body = p.form("/stall.php", {"do": "open", "name": "Corner (resident)"}, "/stall.php?mine")[0][2]
    check("without the mark residents carry" in body and sql("SELECT COUNT(*) FROM v3_stalls")[0][0] == "0", "nor their stall")
    p.form("/stall.php", {"do": "open", "name": "Corner"}, "/stall.php?mine")
    p.form("/stall.php", {"do": "rename", "name": "Corner (residents)"}, "/stall.php?mine")
    check(sql("SELECT name FROM v3_stalls")[0][0] == "Corner", "nor by a new name later")
    sql("DELETE FROM v3_stalls")

r = subprocess.run(["php", "tests/v4/residents_base_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "residents_base_engine.php passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
