#!/usr/bin/env python3
"""LMCodes: residents in the cells and on the hitlist.  python3 tests/v4/resident_crime.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def token(sess):
    m = re.search(r"action='jailb\w+\.php[^>]*>.*?name='verf' value='([^']+)'", sess.get("/jail.php")[2], re.S)
    return m.group(1) if m else ""


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a, p = Session(srv.base), Session(srv.base)
    check(p.login("player1", "playerpass1")[0] and a.login("admin", "adminpass1")[0], "logged in")
    p.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    tok = re.search(r"name='verf' value='([^']+)'", a.get("/staff_residents.php")[2]).group(1)
    a.get("/staff_residents.php", {"do": "target", "target": "20", "verf": tok})
    a.form("/staff_residents.php", {"do": "move"}, "/staff_residents.php")
    a.form("/staff_residents.php", {"do": "pause"}, "/staff_residents.php")
    ids = [r[0] for r in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid")]
    check(len(ids) == 20, "twenty residents", len(ids))
    sql("UPDATE users SET level = 10, location = 1, jail = 90, jail_reason = 'Fare irregularities' WHERE user_level = 0")
    sql("UPDATE users SET level = 4, energy = 100, maxenergy = 100, crimexp = 0, jail = 0, money = 20000 WHERE userid = 2")

    # somebody who has never done a crime
    body = p.get("/jail.php")[2]
    check(body.count("Fare irregularities") == 12 and "And 8 more residents" in body and "(resident)" in body, "residents are in the cells, with their mark and the charge")
    check("jailbust.php" not in body and "never done a crime" in body and "jailbail.php" in body, "whoever has no chance is offered no bust, and told why")
    check("inside.php?t=gate" not in body, "nothing can be sent in to them, so nobody is asked to")
    body = p.get(f"/jailbust.php?ID={ids[0]}", {"verf": token(p)})[2]
    check("Not a chance" in body and one("SELECT CONCAT(energy, ',', jail) FROM users WHERE userid = 2") == "100,0", "asked for all the same, it costs nothing")

    # three a day, from eight places at once
    ready = []
    sql("UPDATE users SET crimexp = 1000000 WHERE userid = 2")
    check("Bust, 94%" in p.get("/jail.php")[2], "with some behind you there is a button")
    for _ in range(8):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s)))
    sql("UPDATE users SET energy = 100, jail = 0 WHERE userid = 2")
    gate, out = threading.Barrier(8), []

    def go(s, t, who):
        gate.wait()
        out.append(s.get(f"/jailbust.php?ID={who}", {"verf": t})[2])
    ts = [threading.Thread(target=go, args=(s, t, ids[i])) for i, (s, t) in enumerate(ready)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    won = sum("You successfully busted" in o for o in out)
    got = int(one("SELECT crimexp FROM users WHERE userid = 2")) - 1000000
    check(got == 20 * min(won, 3) and got <= 60, f"eight at once: three of them teach something, at their own level ({won} out)", got)
    sql("UPDATE users SET energy = 100, jail = 0 WHERE userid = 2")
    sql("UPDATE v3_perk_uses SET uses = 3 WHERE userid = 2 AND perk = 'bust_resident'")
    sql("INSERT IGNORE INTO v3_perk_uses (userid, day, perk, uses) VALUES (2, CURDATE(), 'bust_resident', 3)")
    was = one("SELECT crimexp FROM users WHERE userid = 2")
    for who in ids[8:]:
        sql("UPDATE users SET energy = 100, jail = 0 WHERE userid = 2")
        body = p.get(f"/jailbust.php?ID={who}", {"verf": token(p)})[2]
        if "You successfully busted" in body:
            break
    check("You have learned all that residents can teach you today" in body and one("SELECT crimexp FROM users WHERE userid = 2") == was, "after three they get out, and that is all")

    # the board
    sql("UPDATE users SET jail = 0, hospital = 0 WHERE user_level = 0 OR userid = 2")
    sql("UPDATE users SET level = 10 WHERE userid = 2")
    now = "UNIX_TIMESTAMP()"
    for target, placer, amount in ((ids[0], ids[1], 1000), (ids[2], ids[3], 9000), (ids[4], 3, 500)):
        sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status, reason, reason_n, ends) VALUES ({target}, {placer}, {amount}, {now}, 'open', 'beat', 2, {now} + 9999)")
    body = p.get("/bounties.php")[2]
    board = "".join(re.findall(r"<ul class='board'>.*?</ul>", body, re.S))
    names = re.findall(r"viewuser\.php\?u=(\d+)", board)
    check(names == [ids[4], ids[2], ids[0]], "on the board, what a player wants comes first", names)
    check(board.count("More than residents will pay you today") == 1 and "They put me in hospital twice." in board, "and a price that would not be paid says so before anybody walks there")
    sql(f"INSERT INTO v4_resident_sales (userid, day, spent) VALUES (2, CURDATE(), 1000)")
    check(p.get("/bounties.php")[2].count("More than residents will pay you today") == 2, "what they have been paid for goods counts too")
    sql(f"UPDATE v3_bounties SET status = 'expired', closed = {now}")
    body = p.get("/bounties.php")[2]
    check(body.count("was never collected") == 1, "old prices of residents do not push out those of players", body.count("was never collected"))
    check("Paid to players for prices on heads" in a.get("/staff_residents.php")[2], "staff see what it comes to")

r = subprocess.run(["php", "tests/v4/resident_crime_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_crime_engine.php passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
