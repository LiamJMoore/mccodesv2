#!/usr/bin/env python3
"""The Hard Bench: the rules (mission_engine.php), then the page, and giving, stealing and eating from several browsers at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PAGE = "/hardbench.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def key(page):
    m = re.search(r"action='hardbench\.php.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def together(srv, form, who=(1, 1, 1, 1)):
    """The same form sent at the same moment by a browser for each of these players."""
    ready, out = [], []
    for n in who:
        b = Session(srv.base)
        b.login(f"player{n}", f"playerpass{n}")
        ready.append((b, key(b.get(PAGE)[2])))
    gate = threading.Barrier(len(who))

    def go(b, k):
        gate.wait()
        out.append(b.get(PAGE + "?do=" + form["do"], {**form, "verf": k})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.get("/index.php")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    r = subprocess.run(["php", "tests/v4/mission_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and "bench done" in r.stdout else max(1, r.stdout.count("FAIL"))

    sql("UPDATE users SET level = 20, money = 100000, bankmoney = -1, hp = 40, maxhp = 100, jail = 0, hospital = 0 WHERE userid IN (2, 3, 4); DELETE FROM inventory WHERE inv_userid = 2")
    page = s.get(PAGE)[2]
    check("The box" in page and "Edda Cope" in page and "Bare boards" in page and "times in 100 you are seen" in page and "Warning" not in page, "the hall is open, and the odds are written down")
    s.get(PAGE, {"do": "give", "sum": 500, "verf": "nope"})
    check(num("SELECT money FROM users WHERE userid = 2") == 100000, "a forged form gives nothing")
    page = s.get(PAGE + "?do=give", {"do": "give", "sum": "-700", "verf": key(s.get(PAGE)[2])})[2]
    check(num("SELECT money FROM users WHERE userid = 2") <= 100000, "nobody is paid by a sum below nothing")
    sql("DELETE FROM v4_bench_givers; DELETE FROM v4_bench_given; DELETE FROM v4_bench_weeks; UPDATE users SET money = 1000 WHERE userid = 2")
    together(srv, {"do": "give", "sum": 700})
    check(num("SELECT money FROM users WHERE userid = 2") == 300 and num("SELECT open_sum FROM v4_bench_givers WHERE userid = 2") == 700, "money there is for one gift is one gift, from four browsers")
    page = s.get(PAGE)[2]
    check("player1" in page.split("The wall</h4>")[1] and "$700" in page, "the name is on the wall")
    s.get(PAGE + "?do=name", {"do": "name", "verf": key(page)})
    check("$700</b>" not in s.get(PAGE)[2], "and comes down when asked")

    sql("UPDATE users SET money = 100000 WHERE userid = 3")
    q = Session(srv.base)
    q.login("player2", "playerpass2")
    page = q.get(PAGE + "?do=give", {"do": "give", "sum": 777, "quiet": 1, "verf": key(q.get(PAGE)[2])})[2]
    check("Nobody will hear of it" in page and num("SELECT money FROM users WHERE userid = 3") == 99223, "a gift without a name")
    wall = re.sub(r"[0-9A-Za-z+/=_-]{16,}|\d{9,}", "", s.get(PAGE)[2].split("The wall</h4>")[1])     # a form's code may have any digits in it
    check("player2" not in wall and "777" not in wall and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%777%'") == 0, "nobody else can tell")

    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    count = lambda: min(int(re.search(r"(\d+) queries", boss.get(PAGE)[2]).group(1)) for _ in range(4))     # one load in many does the city's clocks as well
    count()
    few = count()
    sql("INSERT IGNORE INTO v4_bench_givers (userid, sum, share, open_sum, open_share) SELECT userid, 9000 + userid, 9000 - userid, 9000 + userid, 9000 - userid FROM users WHERE userid > 4 LIMIT 12")
    many = count()
    check(many <= min(24, few + 1), "a full wall costs no more to read than a bare one", (few, many))
    sql("DELETE FROM v4_bench_givers WHERE userid > 4")

    # a shelf that several people fill at the same moment is filled once, and two shelves at once do not lose each other's good
    sql("UPDATE v4_bench_weeks SET target = 6000, tins = 1590, marks = 0; UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_bench_good'; DELETE FROM v4_wire; UPDATE users SET money = 100000 WHERE userid IN (2, 3, 4)")
    together(srv, {"do": "give", "sum": 1000}, (1, 2, 3))
    check(num("SELECT marks FROM v4_bench_weeks") == 1 and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'The soup shelf%'") == 1, "three people at once fill one shelf once")
    check("Now, until" in s.get(PAGE)[2] and "The Hard Bench" in s.get("/edge.php")[2], "the good it does is on the page, and where every bonus is listed")

    item = num("SELECT i.itmid FROM items i JOIN itemtypes t ON t.itmtypeid = i.itmtype WHERE t.itmtypename LIKE '%food%' AND i.itmsellprice BETWEEN 1 AND 100 LIMIT 1")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 2, 1)")
    inv = num("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    check(f"name='inv' value='{inv}'" in s.get(PAGE)[2], "what is in the bag is on the counter")
    page = q.get(PAGE + "?do=bring", {"do": "bring", "inv": inv, "verf": key(q.get(PAGE)[2])})[2]
    check("have not got that" in page and num("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2") == 1, "nobody gives what is in another bag")
    together(srv, {"do": "bring", "inv": inv})
    check(num("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2") == 0 and num("SELECT things FROM v4_bench_givers WHERE userid = 2") == 1, "one thing is given once")
    together(srv, {"do": "bowl"})
    check(num("SELECT hp FROM users WHERE userid = 2") == 55, "one bowl", num("SELECT hp FROM users WHERE userid = 2"))

    sql("DELETE FROM v4_bench_plate; UPDATE v4_bench_givers SET stole = 0, barred = 0, owes = 0; UPDATE users SET money = 0 WHERE userid IN (2, 3, 4)")
    together(srv, {"do": "steal"}, (1, 1, 2, 2, 3, 3))
    got = num("SELECT SUM(money > 0) FROM users WHERE userid IN (2, 3, 4)")
    check(num("SELECT COUNT(*) FROM v4_bench_plate") == 1 and got == 1 - num("SELECT caught FROM v4_bench_plate") and num("SELECT SUM(stole > 0) FROM v4_bench_givers") == 1, "six hands, and one of them had the plate", got)
    sql("UPDATE v4_bench_givers SET owes = 900, barred = UNIX_TIMESTAMP() + 90000, stole = UNIX_TIMESTAMP() WHERE userid = 2; UPDATE users SET money = 2000 WHERE userid = 2")
    check("Put back $900" in s.get(PAGE)[2] and "name='sum'" not in s.get(PAGE)[2], "somebody who was seen finds the door shut")
    together(srv, {"do": "back"})
    check(num("SELECT money FROM users WHERE userid = 2") == 1100 and "name='sum'" in s.get(PAGE)[2], "and pays once to open it")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("name='sum'" not in s.get(PAGE)[2], "nobody gives from a cell")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
