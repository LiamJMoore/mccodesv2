#!/usr/bin/env python3
"""The Tip and the pawnbroker: the rules (tip_engine.php), then the pages, and digging and paying from several browsers at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
WHO = ("player1", "playerpass1")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


r = subprocess.run(["php", "tests/v4/tip_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "tip done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too

def together(srv, path, form, times=4):
    """The same form sent by several browsers of one player at the same moment."""
    ready, out = [], []
    for _ in range(times):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, re.search(r"name='verf' value='([^']+)'", b.get(path)[2]).group(1)))
    gate = threading.Barrier(times)

    def go(b, key):
        gate.wait()
        out.append(b.get(path, {**form, "verf": key})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    sql("DELETE FROM v4_tip_days; DELETE FROM v4_pawns; UPDATE users SET energy = 100, maxenergy = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, money = 0, location = 1 WHERE userid = 2")
    page = s.get("/tip.php")[2]
    seen = re.findall(r"name='heap' value='(\d)' /><input type='hidden' name='seen' value='(\d+)'", page)
    check(len(seen) == 6 and "to find a nail" in page and "<b>6</b>" in page, "six heaps, with their chances written on them", seen)
    s.get("/tip.php", {"heap": seen[0][0], "seen": seen[0][1], "verf": "nope"})
    check(num("SELECT energy FROM users WHERE userid = 2") == 100, "a forged form digs nothing")
    out = together(srv, "/tip.php", {"heap": seen[0][0], "seen": seen[0][1]})
    check(num("SELECT energy FROM users WHERE userid = 2") == 95 and num("SELECT digs FROM v4_tip_days WHERE userid = 2") == 1 and num("SELECT digs FROM v4_tip_heaps WHERE city = 1 AND heap = 0") == 1,
          "the same spadeful from four browsers is one spadeful", sql("SELECT energy FROM users WHERE userid = 2"))
    item = num("SELECT itmid FROM items WHERE itmsellprice >= 100 ORDER BY itmid LIMIT 1")
    sql(f"DELETE FROM inventory WHERE inv_userid = 2; INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 2, 2)")
    inv = num("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    money = num("SELECT money FROM users WHERE userid = 2")
    key = re.search(r"name='verf' value='([^']+)'", s.get("/tip.php")[2]).group(1)
    page = s.get("/tip.php?do=throw", {"throw": inv, "qty": 1, "verf": key})[2]
    check("luck now" in page and num("SELECT COUNT(*) FROM v4_tip WHERE city = 1 AND `by` = 2") == 1 and num("SELECT inv_qty FROM inventory WHERE inv_userid = 2") == 1, "a thing thrown away is on the tip")
    together(srv, "/pawn.php", {"do": "in", "id": inv})
    loan = num("SELECT SUM(loan) FROM v4_pawns WHERE userid = 2")
    check(num("SELECT COUNT(*) FROM v4_pawns") == 1 and num("SELECT money FROM users WHERE userid = 2") == money + loan and loan > 0, "one thing pawned from four browsers is lent on once", loan)
    page = s.get("/pawn.php")[2]
    check("7 days left" in page and "Have it back" in page, "the ticket is on the page")
    sql("UPDATE users SET money = 100000000 WHERE userid = 2")
    together(srv, "/pawn.php", {"do": "out", "id": num("SELECT id FROM v4_pawns")})
    paid = 100000000 - num("SELECT money FROM users WHERE userid = 2")
    check(loan < paid <= loan * 1.15 + 1 and num("SELECT inv_qty FROM inventory WHERE inv_userid = 2") == 1, "and paid for once", (loan, paid))
    for page in ("/tip.php", "/pawn.php"):
        _, head, body = s.get(page)
        check("Warning" not in body and "LMCodes fault" not in body, page + " has nothing wrong with it")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("jail" in s.get("/tip.php")[2].lower() and "name='heap'" not in s.get("/tip.php")[2], "nobody digs from a cell")

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
