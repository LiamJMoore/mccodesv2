#!/usr/bin/env python3
"""How fast people learn, through the real pages.  python3 tests/v4/craft.py  (needs a fresh game from tools/dev/setup.php)"""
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


def php(script):
    global failed
    r = subprocess.run(["php", "tests/v4/" + script], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout + r.stderr, end="")
    failed += 1 if r.returncode else 0


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def pace(srv, s):
    print("Pace")
    php("craft_pace.php")
    sql("UPDATE users SET level = 30, exp = 0, pace_seen = 0, pace_had = 0, pace_day = 0, brave = 50, maxbrave = 63, jail = 0, hospital = 0 WHERE userid = 2")
    body = s.get("/criminal.php")[2]
    check("until midnight" not in body, "a fresh day says nothing about itself")
    sql("UPDATE users SET exp = 30000 WHERE userid = 2")
    body = s.get("/criminal.php")[2]
    check("until midnight" in body and int(one("SELECT pace_had FROM users WHERE userid = 2")) > 400, "after a lot of learning the crimes page says what the rest of the day is worth", one("SELECT pace_had FROM users WHERE userid = 2"))
    sql("UPDATE users SET level = 1, exp = 0, pace_seen = 0, pace_had = 0 WHERE userid = 2")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8100"))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        pace(srv, s)
    print("All good." if not failed else f"{failed} FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
