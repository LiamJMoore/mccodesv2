#!/usr/bin/env python3
"""LMCodes: residents on the race wall and in the pawnbroker's window.  python3 tests/v4/res2_races.py  (needs a fresh game from tools/dev/setup.php)"""
import html
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
RACE = "/motors.php?v=race"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(r[0][0]) if r and r[0][0] not in (None, "NULL") else 0


def token(sess, page, form):
    m = re.search(r"action='" + form + r"[^']*'[^>]*>.*?name='verf' value='([^']+)'", sess.get(page)[2], re.S)
    return m.group(1) if m else ""


def together(jobs):
    gate = threading.Barrier(len(jobs))

    def go(s, path, post):
        gate.wait()
        s.get(path, post)
    ts = [threading.Thread(target=go, args=j) for j in jobs]
    [t.start() for t in ts]
    [t.join() for t in ts]


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    r = subprocess.run(["php", "tests/v4/res2_races_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print(r.stdout, end="")
    check(r.returncode == 0, "the rules below the pages", r.stderr or r.stdout[-300:])
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")

    def who(name, n):
        out = []
        for _ in range(n):
            s = Session(srv.base)
            s.login(name, name.replace("player", "playerpass"))
            out.append(s)
        return out
    a, b = who("player1", 5), who("player2", 5)
    a[0].get("/index.php")
    print("\n# the wall")
    sql("DELETE FROM v4_motor_duels; DELETE FROM v4_motor_races; UPDATE v4_motor_cars SET duel = 0, cond = 90")
    sql("UPDATE users SET level = 8, money = 10000, jail = 0, hospital = 0 WHERE userid IN (2, 3)")
    cars = [r[0] for r in sql("SELECT id FROM v4_motor_cars WHERE userid = 2 ORDER BY id")]
    folk = sql("SELECT u.userid, u.username, MAX(c.id) FROM users u INNER JOIN v4_residents r ON r.userid = u.userid AND r.state = 1 INNER JOIN v4_motor_cars c ON c.userid = u.userid WHERE u.level BETWEEN 5 AND 12 GROUP BY u.userid, u.username ORDER BY u.userid LIMIT 5")
    duels = []
    for uid, name, cid in folk[:4]:
        sql(f"INSERT INTO v4_motor_duels (from_user, to_user, day, course, stake, car, plan, expires) VALUES ({uid}, 0, CURDATE(), 1, 300, {cid}, 'save', UNIX_TIMESTAMP() + 80000)")
        duels.append(num("SELECT MAX(id) FROM v4_motor_duels"))
        sql(f"UPDATE v4_motor_cars SET duel = {duels[-1]} WHERE id = {cid}")
    sql(f"UPDATE v4_motor_duels SET status = 'done', to_user = {folk[4][0]}, winner = {folk[4][0]}, closed = UNIX_TIMESTAMP() - 60, run = '{{}}' WHERE id = {duels[3]}")
    page = html.unescape(a[0].get(RACE)[2])
    check(all(f"duel={d}'>Look at it" in page for d in duels[:3]) and all(f[1] in page for f in folk[:3]), "their challenges are on the page, by name and with their mark")
    check("Raced lately" in page and f"{folk[4][1]}</a> beat" in page and "One race a day with a resident" in page, "and who raced whom")
    offer = html.unescape(a[0].get(f"{RACE}&duel={duels[0]}")[2])
    check("Race for $300" in offer, "one is looked at")
    jobs = [(s, f"{RACE}&duel={d}", dict(do="accept", duel=d, car=cars[i % 2], plan="save", verf=token(s, f"{RACE}&duel={d}", "motors.php"))) for i, (s, d) in enumerate(zip(a, duels[:3] + duels[:2]))]
    check(all(j[2]["verf"] for j in jobs), "five windows are ready")
    together(jobs)
    ran = num("SELECT COUNT(*) FROM v4_motor_duels WHERE status = 'done' AND to_user = 2")
    win = num("SELECT winner FROM v4_motor_duels WHERE to_user = 2")
    check(ran == 1 and num("SELECT money FROM users WHERE userid = 2") == {2: 10270, 0: 10000}.get(win, 9700), "three residents' challenges taken at once from five windows: one race", (ran, win))
    page = a[0].get(RACE)[2]
    check("Will race anybody" not in page and "Raced lately" in page, "after which the wall offers no more of theirs")
    check(len(re.findall(r"Look at it</a>", b[0].get(RACE)[2])) == 2, "though it does the other two to somebody else")
    n = [int(re.search(r'class="foot">(\d+) queries', s.get(p)[2]).group(1)) for s, p in ((a[0], RACE), (b[0], RACE), (b[0], "/pawn.php"))]
    check(max(n) <= 24, "neither page asks more than 24 queries", n)

    print("\n# the window")
    item, ask, name = sql("SELECT r.item, r.ask, i.itmname FROM v4_resident_prices r INNER JOIN items i ON i.itmid = r.item WHERE r.ask BETWEEN 500 AND 5000 AND i.weapon > 0 ORDER BY r.ask LIMIT 1")[0]
    ask = int(ask)
    sql(f"DELETE FROM v4_pawns; DELETE FROM inventory WHERE inv_itemid = {item} AND inv_userid IN (2, 3); UPDATE users SET money = {5 * ask}, equip_primary = 0 WHERE userid IN (2, 3)")
    sql(f"INSERT INTO v4_pawns (userid, item, loan, price, due) VALUES ({folk[0][0]}, {item}, 0, {ask}, UNIX_TIMESTAMP() - 60), (1, {item}, 7, 3, UNIX_TIMESTAMP() - 60)")
    first, second = num("SELECT id FROM v4_pawns WHERE loan = 0"), num("SELECT id FROM v4_pawns WHERE loan = 7")
    page = html.unescape(a[0].get("/pawn.php")[2])
    window = page.split("In the window")[1].split("</section>")[0]
    check(f"Left by {folk[0][1]}" in window and window.count("Left by") == 1 and "admin" not in window.lower(), "a resident is named, and a player never")
    check(window.count(f"${ask:,}</button>") == 2 and "$3</button>" not in window, "a player's thing is asked as much for as a resident's")
    jobs = [(s, "/pawn.php", dict(do="buy", id=first, price=ask, verf=token(s, "/pawn.php", "pawn.php"))) for s in a + b]
    together(jobs)
    check(num(f"SELECT SUM(inv_qty) FROM inventory WHERE inv_itemid = {item} AND inv_userid IN (2, 3)") == 1 and num("SELECT SUM(money) FROM users WHERE userid IN (2, 3)") == 9 * ask, "two players want one thing from ten windows: one has it, and pays once")
    b[0].get("/pawn.php", dict(do="buy", id=second, price=3, verf=token(b[0], "/pawn.php", "pawn.php")))
    check(num(f"SELECT COUNT(*) FROM v4_pawns WHERE id = {second}") == 1, "naming your own price buys nothing")
    sql(f"INSERT INTO v4_pawns (userid, item, loan, price, due) VALUES ({folk[0][0]}, {item}, 0, {ask}, UNIX_TIMESTAMP() - 5 * 86400)")
    check("Left by" not in a[0].get("/pawn.php")[2], "what has been there too long is not shown")
print("done" if not failed else f"{failed} FAILED")
sys.exit(1 if failed else 0)
