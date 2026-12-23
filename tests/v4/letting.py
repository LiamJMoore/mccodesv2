#!/usr/bin/env python3
"""Deeds, rents and mortgages: the rules with the clock in our own hands (letting_engine.php), then the pages, and what happens when everybody presses at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
WHO = {"p1": ("player1", "playerpass1"), "p2": ("player2", "playerpass2"), "p3": ("player3", "playerpass3"), "admin": ("admin", "adminpass1")}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


def together(base, jobs):
    """each job is its own browser, so that nothing but the database decides who was first"""
    ready = []
    for who, path, post in jobs:
        s = Session(base)
        s.login(*WHO[who])
        ready.append((s, path, dict(post, verf=token(s, path))))
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, path, post):
        gate.wait()
        out[i] = s.get(path, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


r = subprocess.run(["php", "tests/v4/letting_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 else max(1, r.stdout.count("FAIL"))

D, B = "/deeds.php", "/deeds.php?at=board"
with Server(int(os.environ.get("MCC_TEST_PORT", 8194))) as srv:
    s = {k: Session(srv.base) for k in WHO}
    for k in WHO:
        s[k].login(*WHO[k])
    for t in ("v4_deeds", "v4_mortgages", "v3_spouses"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET level = 20, money = 1000000, maxwill = 100, will = 100, jail = 0, hospital = 0 WHERE userid IN (2, 3, 4)")
    for u in (D, B):
        check(s["p1"].get(u)[0] == 200, f"{u} opens")
    together(srv.base, [("p1", D, {"do": "buy", "will": 450})] * 4)
    n = num("SELECT COUNT(*) FROM v4_deeds WHERE owner = 2")
    check(n * 280000 + money(2) == 1000000, "every house that was bought was paid for", (n, money(2)))
    deed = num("SELECT MIN(id) FROM v4_deeds WHERE owner = 2")
    sql(f"DELETE FROM v4_deeds WHERE id <> {deed}")
    s["p1"].form(D, {"do": "list", "deed": deed, "rent": 1680, "days": 7}, token_from=D)
    check("player1" in s["p2"].get(B)[2], "a house on the board is seen by somebody else")
    check(s["p2"].get(D, {"do": "rent", "deed": deed, "rent": 1680, "days": 7, "verf": "no"})[0] == 200 and num("SELECT COUNT(*) FROM v4_deeds WHERE tenant IS NOT NULL") == 0, "a forged form signs nothing")
    post = {"do": "rent", "deed": deed, "rent": 1680, "days": 7}
    sql("UPDATE users SET lastip_signup = '81.2.69.160' WHERE userid IN (2, 3)")
    s["p2"].form(B, post, token_from=B)
    check(num("SELECT COUNT(*) FROM v4_deeds WHERE tenant IS NOT NULL") == 0, "two players at one address do not rent to each other")
    sql("UPDATE users SET lastip_signup = CONCAT('81.2.70.', userid) WHERE userid IN (2, 3)")
    city = {"do": "rent", "deed": 0, "will": 450, "rent": 3360, "days": 7, "whole": 1}
    a = money(3)
    together(srv.base, [("p2", B, city)] * 4)
    check(num("SELECT COUNT(*) FROM v4_deeds WHERE tenant = 3") == 1 and a - money(3) == 7 * 3360 and num("SELECT maxwill FROM users WHERE userid = 3") == 450, "four signatures are one lease", (a - money(3),))
    page = s["p2"].get("/estate.php")[2]
    check("You rent it" in page and "sellhouse" not in page, "a tenant is not offered the owner's house to sell")
    before = money(3)
    s["p2"].form("/estate.php?sellhouse", {}, token_from="/estate.php")
    check(money(3) == before and num("SELECT maxwill FROM users WHERE userid = 3") == 450, "and cannot sell it by asking")
    a = money(2)
    together(srv.base, [("p1", D, {"do": "sell", "deed": deed})] * 4)
    check(money(2) - a == 280000 and num("SELECT COUNT(*) FROM v4_deeds WHERE owner = 2") == 0, "a deed is sold once", money(2) - a)
    # moving up at the agent's keeps the house they came from
    sql("UPDATE users SET money = 5000000, maxwill = 220 WHERE userid = 2")
    house = num("SELECT hID FROM houses WHERE hWILL = 450")
    together(srv.base, [("p1", f"/estate.php?property={house}", {})] * 3)
    check(money(2) == 5000000 - 280000 and num("SELECT will FROM v4_deeds WHERE owner = 2") == 220 and num("SELECT COUNT(*) FROM v4_deeds WHERE owner = 2") == 1, "whoever moves up keeps the old house, once", (money(2), sql("SELECT will FROM v4_deeds WHERE owner = 2")))
    # the bank
    M = "/deeds.php?at=bank"
    sql("DELETE FROM v4_deeds")
    sql("UPDATE users SET money = 1000000, maxwill = 100, level = 20 WHERE userid = 2")
    together(srv.base, [("p1", M, {"do": "borrow", "will": 450})] * 4)
    n = num("SELECT COUNT(*) FROM v4_mortgages WHERE userid = 2")
    check(1 <= n <= 2 and money(2) == 1000000 - 84000 * n and num("SELECT COUNT(*) FROM v4_deeds WHERE owner = 2") == n, "every mortgage has its deposit and its house, and there are no more than two", (n, money(2)))
    sql("DELETE FROM v4_mortgages WHERE id <> (SELECT x FROM (SELECT MIN(id) AS x FROM v4_mortgages) AS y)")
    loan, a = num("SELECT id FROM v4_mortgages"), money(2)
    together(srv.base, [("p1", M, {"do": "pay", "loan": loan, "amount": 500000})] * 4)
    check(196000 <= a - money(2) <= 196100 and sql("SELECT state FROM v4_mortgages")[0][0] == "paid", "it is paid off once", a - money(2))
    for u in (M, D, B, "/house.php", "/estate.php"):
        q = int((re.search(r"(\d+) queries", s["admin"].get(u)[2]) or [0, 99])[1])
        check(q <= 24, f"{u} is drawn in two dozen queries or fewer", q)

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
