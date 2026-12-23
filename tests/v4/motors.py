#!/usr/bin/env python3
"""The Lock-up over HTTP: taking cars, selling, stripping, fitting, racing, challenges and the weekly board.

    python3 tests/v4/motors.py          (or through tests/run.py)

Money and cars must never be made or lost, whatever is sent and however many logins send it together.
"""
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def money(uid=2):
    return int(one(f"SELECT money FROM users WHERE userid = {uid}"))


def token(s):
    """a fresh token, from whichever part of the page has a form just now; never quietly none"""
    for page in ("/motors.php", "/motors.php?v=race", "/motors.php?v=garage"):
        m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
        if m:
            return m.group(1)
    raise RuntimeError("no form with a token anywhere on motors.php")


def act(s, do, page="/motors.php?v=garage", **post):
    """fetch a fresh token and post one action"""
    return s.get(page, dict(post, do=do, verf=token(s)))[2]


def together(sessions, do, page="/motors.php?v=garage", **post):
    """the same action from every session at the same moment"""
    ready = [(s, dict(post, do=do, verf=token(s))) for s in sessions]
    gate, out = threading.Barrier(len(ready)), []

    def go(s, data):
        gate.wait()
        out.append(s.get(page, data)[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def car(uid=2, model="vesper", cond=80, **more):
    data = dict(dict(userid=uid, model=f"'{model}'", paint="'navy'", cond=cond, taken=1), **more)
    sql(f"INSERT INTO v4_motor_cars ({','.join(data)}) VALUES ({','.join(str(v) for v in data.values())})")
    return int(one("SELECT MAX(id) FROM v4_motor_cars"))


def clean():
    for t in ("cars", "jobs", "races", "duels", "garage", "weeks"):
        sql(f"DELETE FROM v4_motor_{t}")
    sql("UPDATE users SET money = 100000, crystals = 10, level = 20, exp = 0, brave = 60, maxbrave = 60, jail = 0, hospital = 0, location = 1 WHERE userid IN (2, 3, 4)")


def lifts(page):
    """the forms on the street, as (how, spot, model, slot, city)"""
    out = []
    for f in re.findall(r"<form\b.*?</form>", page, re.S):
        v = dict(re.findall(r"name='(\w+)' value='([^']*)'", f))
        if v.get("do") == "lift":
            out.append({k: v[k] for k in ("how", "spot", "model", "slot", "city")})
    return out


def street(a, many):
    clean()
    page = a.get("/motors.php")[2]
    jobs = lifts(page)
    check(len(jobs) == 8 and page.count("class='plot'") == 4 and "<svg class='car'" in page, "the street shows four parked cars, each with a quiet and a quick way", len(jobs))
    again = lifts(a.get("/motors.php")[2])
    check(jobs == again, "looking again does not change the cars")
    j = jobs[0]
    a.get("/motors.php?" + "&".join(f"{k}={v}" for k, v in dict(j, do="lift").items()).replace(" ", "%20"))
    a.get("/motors.php", dict(j, do="lift"))
    a.get("/motors.php", dict(j, do="lift", verf="0" * 32))
    check(one("SELECT COUNT(*) FROM v4_motor_jobs") == "0", "an address, a post with no token and a made-up token all do nothing")
    act(a, "lift", "/motors.php", **dict(j, model="carrow"))
    act(a, "lift", "/motors.php", **dict(j, slot="2020-01-01 day"))
    act(a, "lift", "/motors.php", **dict(j, city="2"))
    act(a, "lift", "/motors.php", **dict(j, spot="9"))
    act(a, "lift", "/motors.php", **dict(j, how="free"))
    check(one("SELECT COUNT(*) FROM v4_motor_jobs") == "0" and one("SELECT brave FROM users WHERE userid = 2") == "60", "a dearer car, an old street, another city, a spot that is not there: refused, nothing spent")
    sql("UPDATE users SET brave = 0 WHERE userid = 2")
    act(a, "lift", "/motors.php", **j)
    check(one("SELECT COUNT(*) FROM v4_motor_jobs") == "0", "with no brave the job is not begun")

    won = jail = 0
    for i in range(400):                                          # stops as soon as it has seen two of each
        sql("DELETE FROM v4_motor_jobs")
        sql("DELETE FROM v4_motor_cars")
        sql("UPDATE users SET brave = 60, jail = 0 WHERE userid = 2")
        body = act(a, "lift", "/motors.php", **jobs[i % 8])
        n, brave, cell = int(one("SELECT COUNT(*) FROM v4_motor_cars")), int(one("SELECT brave FROM users WHERE userid = 2")), int(one("SELECT jail FROM users WHERE userid = 2"))
        if n and "is yours" in body and brave < 60 and cell == 0:
            won += 1
        elif not n and cell > 0 and "You are in jail" in body and brave < 60:
            jail += 1
        elif n or cell or not ("No car" in body):
            check(False, "a job ended in a state that makes no sense", (n, cell, re.findall(r"<section class='outcome.*?</section>", body)))
            break
        if won > 1 and jail > 1:
            break
    check(won > 1 and jail > 1, "some jobs bring a car home and some end in a cell", (won, jail))
    check(int(one("SELECT COALESCE(MAX(amount), 0) FROM v3_progress WHERE userid = 2 AND stat = 'cars_stolen'")) == won, "each stolen car is counted once")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("name='verf'" not in a.get("/motors.php")[2], "there is nothing to press from a cell")

    sql("DELETE FROM v4_motor_jobs")
    sql("DELETE FROM v4_motor_cars")
    sql("UPDATE users SET brave = 60, jail = 0 WHERE userid = 2")
    together(many, "lift", "/motors.php", **j)
    cost = 60 - int(one("SELECT brave FROM users WHERE userid = 2"))
    check(one("SELECT COUNT(*) FROM v4_motor_jobs") == "1" and int(one("SELECT COUNT(*) FROM v4_motor_cars")) <= 1 and 0 < cost <= 20, "the same car from eight logins at once: one try, paid for once", cost)
    sql("UPDATE users SET jail = 0, brave = 60 WHERE userid = 2")
    sql("DELETE FROM v4_motor_cars")
    sql("DELETE FROM v4_motor_jobs")
    sql("INSERT INTO v4_motor_jobs (userid, slot, city, spot, day) VALUES (2,'x',1,1,CURDATE()),(2,'x',1,2,CURDATE()),(2,'x',1,3,CURDATE()),(2,'x',1,4,CURDATE())")
    body = act(a, "lift", "/motors.php", **j)
    check("Leave it until tomorrow" in body and one("SELECT COUNT(*) FROM v4_motor_jobs") == "4", "four jobs is a day's work")
    sql("DELETE FROM v4_motor_jobs")
    car(), car()
    body = act(a, "lift", "/motors.php", **j)
    check("lock-up is full" in body and one("SELECT brave FROM users WHERE userid = 2") == "60", "a full lock-up takes no more, and costs no brave")


def bays(a, b, many):
    clean()
    a.get("/motors.php"), b.get("/motors.php")
    c = car()
    page = a.get(f"/motors.php?v=garage&car={c}")[2]
    price = int(re.search(r"Sell for \$([\d,]+)", page).group(1).replace(",", ""))
    act(b, "sell", car=c)
    act(b, "strip", car=c)
    act(b, "repair", car=c)
    check(one(f"SELECT cond FROM v4_motor_cars WHERE id = {c} AND userid = 2") == "80" and money(3) == 100000, "another player cannot sell, strip or mend your car")
    body = act(a, "sell", car=c, price=price + 500)
    check("changed his mind" in body and one("SELECT COUNT(*) FROM v4_motor_cars") == "1", "the fence will not quietly pay less than the price shown")
    out = together(many, "sell", car=c, price=price)
    check(sum("Sold" in x for x in out) == 1 and money() == 100000 + price, "sold from eight logins at once: paid once", money())
    check(one(f"SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND note LIKE 'sold a%'") == str(price), "and there is one line in the ledger")
    hot = car(hot_until="UNIX_TIMESTAMP() + 9000")
    p2 = int(re.search(r"Sell for \$([\d,]+)", a.get(f"/motors.php?v=garage&car={hot}")[2]).group(1).replace(",", ""))
    check(abs(p2 - price * 0.75) <= 1, "a hot car goes for a quarter less", (p2, price))
    act(a, "fit", car=hot, part="tyres", option="soft")
    check(one(f"SELECT tyres FROM v4_motor_cars WHERE id = {hot}") == "stock", "no parts, no fitting")
    sql("UPDATE v4_motor_garage SET parts = 9 WHERE userid = 2")
    before = money()
    together(many, "fit", car=hot, part="tyres", option="soft")
    check(one(f"SELECT tyres FROM v4_motor_cars WHERE id = {hot}") == "soft" and one("SELECT parts FROM v4_motor_garage WHERE userid = 2") == "4" and before - money() == 560, "fitted from eight logins at once: five parts and $560, once", (before - money()))
    act(a, "fit", car=hot, part="cond", option="stock")
    act(a, "fit", car=hot, part="tyres", option="gutted")
    act(a, "fit", car=hot, part="userid", option="3")
    check(one(f"SELECT CONCAT(tyres, cond, userid) FROM v4_motor_cars WHERE id = {hot}") == "soft802", "a part that does not exist changes nothing")
    act(a, "paint", car=hot, paint="cream", trim="stripe")
    check(one(f"SELECT CONCAT(paint, trim, hot_until) FROM v4_motor_cars WHERE id = {hot}") == "creamstripe0", "a new colour takes the heat off")
    sql(f"UPDATE v4_motor_cars SET ceiling = 90 WHERE id = {hot}")
    before = money()
    together(many, "repair", car=hot)
    check(one(f"SELECT cond FROM v4_motor_cars WHERE id = {hot}") == "90" and before - money() == 980, "mended once, to the best it can be, for ten points' worth", before - money())
    out = together(many, "strip", car=hot)
    check(sum("Stripped to the axles" in x for x in out) == 1 and one("SELECT parts FROM v4_motor_garage WHERE userid = 2") == str(3 + 8 + 2), "stripped once: the parts in it, and half its fitting back", one("SELECT parts FROM v4_motor_garage WHERE userid = 2"))
    before = money()
    together(many, "bay", have=2)
    check(one("SELECT bays FROM v4_motor_garage WHERE userid = 2") == "3" and before - money() == 15000, "one more bay from eight logins at once is one bay", before - money())
    sql("UPDATE users SET money = 10 WHERE userid = 2")
    act(a, "bay", have=3)
    check(one("SELECT bays FROM v4_motor_garage WHERE userid = 2") == "3" and money() == 10, "no money, no bay")


def races(a, many):
    clean()
    c = car(model="six", cond=90)
    page = a.get("/motors.php?v=race&no=2")[2]
    day = re.search(r"name='day' value='([^']+)'", page).group(1)
    check("class='track'" in page and page.count("class='mini'") == 4 and "To the start line" in page, "four courses are drawn, and there is a start line")
    act(a, "race", car=c, no=2, day=day, plan="fly")
    act(a, "race", car=c, no=9, day=day, plan="save")
    act(a, "race", car=c, no=2, day="2020-01-01", plan="save")
    act(a, "race", car=99999, no=2, day=day, plan="save")
    check(one("SELECT COUNT(*) FROM v4_motor_races") == "0" and money() == 100000, "no plan, no such course, yesterday's course, no such car: no race and no fee")
    out = together(many, "race", "/motors.php?v=race&no=2", car=c, no=2, day=day, plan="save")
    r = sql("SELECT place, points, paid FROM v4_motor_races")
    check(len(r) == 1 and money() == 100000 - 200 + int(r[0][2]) and sum("data-run=" in x and "data-late=" in x for x in out) == 1, "entered from eight logins at once: one start, one fee, one result", (r, money()))
    place, points, paid = map(int, r[0])
    check((points, paid) == {1: (7, 1200), 2: (3, 400), 3: (1, 0), 4: (0, 0)}[place], "the place decides the points and the purse", r)
    check(int(one(f"SELECT cond FROM v4_motor_cars WHERE id = {c}")) < 90 and one(f"SELECT ceiling FROM v4_motor_cars WHERE id = {c}") == "99", "the race wears the car, and a point of that is for good")
    show = a.get("/motors.php?v=race&no=2")[2]
    check("data-run=" in show and "had your start here today" in show, "the race can be watched again")
    sql(f"UPDATE v4_motor_cars SET cond = 20 WHERE id = {c}")
    act(a, "race", car=c, no=1, day=day, plan="save")
    sql(f"UPDATE v4_motor_cars SET cond = 90 WHERE id = {c}")
    sql("UPDATE users SET money = 5 WHERE userid = 2")
    act(a, "race", car=c, no=1, day=day, plan="save")
    check(one("SELECT COUNT(*) FROM v4_motor_races") == "1" and money() == 5, "a wreck does not start, and nor does a driver who cannot pay")


def duels(a, b, many, many_b):
    clean()
    a.get("/motors.php"), b.get("/motors.php")
    mine, theirs, spare = car(2), car(3), car(3)
    day = re.search(r"name='day' value='([^']+)'", a.get("/motors.php?v=race&no=1")[2]).group(1)
    ask = dict(name="player2", car=mine, no=1, day=day, plan="save", stake=5000)
    for bad in (dict(ask, name="player1"), dict(ask, name="nobody<b>"), dict(ask, stake=99), dict(ask, stake=40001), dict(ask, stake="1e3"), dict(ask, car=theirs), dict(ask, plan="x")):
        act(a, "challenge", "/motors.php?v=race", **bad)
    check(one("SELECT COUNT(*) FROM v4_motor_duels") == "0" and money() == 100000, "yourself, nobody, silly stakes and somebody else's car are refused")
    together(many, "challenge", "/motors.php?v=race", **ask)
    check(one("SELECT COUNT(*) FROM v4_motor_duels") == "1" and money() == 95000, "one challenge, one stake held", money())
    d = one("SELECT MAX(id) FROM v4_motor_duels")
    act(a, "sell", car=mine)
    act(a, "strip", car=mine)
    check(one(f"SELECT duel FROM v4_motor_cars WHERE id = {mine}") == d, "a car entered in a race cannot be sold or stripped")
    act(a, "accept", "/motors.php?v=race", duel=d, car=mine, plan="save")
    c = Session(a.base)
    c.login("player3", "playerpass3")
    act(c, "decline", "/motors.php?v=race", duel=d)
    check(one("SELECT status FROM v4_motor_duels") == "open" and "Race for $" not in c.get(f"/motors.php?v=race&duel={d}")[2], "you cannot accept your own, and a stranger can neither see nor refuse it")
    page = b.get(f"/motors.php?v=race&duel={d}")[2]
    check("Race for $5,000" in page and "Save the tyres" in page and "Vesper" in page and "1 new" in page, "the other player sees the course and the stake")
    act(b, "accept", "/motors.php?v=race", duel=d, car=mine, plan="hard")
    check(one("SELECT status FROM v4_motor_duels") == "open" and money(3) == 100000, "nor can they race it in your car")
    out = together(many_b, "accept", f"/motors.php?v=race&duel={d}", duel=d, car=theirs, plan="hard")
    win = int(one("SELECT winner FROM v4_motor_duels"))
    total = money(2) + money(3)
    check(sum("data-run=" in x and "data-late=" in x and "The car lost" in x for x in out) == 1 and win in (0, 2, 3) and total == 200000 - (500 if win else 0) and (win == 0 or money(win) == 104500), "accepted from eight logins at once: one race, the pot paid once less 5%", (win, money(2), money(3)))
    check(sql("SELECT SUM(duel), MIN(ceiling) FROM v4_motor_cars WHERE id IN (%d, %d)" % (mine, theirs))[0] == ["0", "99"], "both cars are free again, and both are worn")
    check("data-run=" in a.get(f"/motors.php?v=race&duel={d}")[2] and "Watch the race" in one("SELECT evTEXT FROM events WHERE evUSER = 2 ORDER BY evID DESC LIMIT 1"), "the challenger is told, and can watch it")
    check(one("SELECT COALESCE(SUM(points), 0) FROM v4_motor_races") == "0", "a challenge earns nothing on the weekly board")

    for how, who in (("refused", many_b), ("cancelled", many)):
        sql("UPDATE users SET money = 100000 WHERE userid IN (2, 3)")
        act(a, "challenge", "/motors.php?v=race", **ask)
        d = one("SELECT MAX(id) FROM v4_motor_duels")
        held = money()
        together(who, "decline", "/motors.php?v=race", duel=d)
        check(held == 95000 and money() == 100000 and one(f"SELECT status FROM v4_motor_duels WHERE id = {d}") == how, f"{how} from eight logins at once: the stake comes back once", (held, money()))
    act(a, "challenge", "/motors.php?v=race", **ask)
    d = one("SELECT MAX(id) FROM v4_motor_duels")
    # accepted and called off at the same moment: one or the other, and the money adds up either way
    va, vb = token(a), token(b)
    ts = [threading.Thread(target=a.get, args=("/motors.php?v=race", dict(do="decline", duel=d, verf=va))),
          threading.Thread(target=b.get, args=("/motors.php?v=race", dict(do="accept", duel=d, car=theirs, plan="cut", verf=vb)))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    st, win = sql(f"SELECT status, winner FROM v4_motor_duels WHERE id = {d}")[0]
    check(st in ("done", "cancelled") and money(2) + money(3) == 200000 - (500 if win != "0" else 0), "called off and accepted at the same moment: one of the two", (st, money(2), money(3)))
    sql("UPDATE users SET money = 100000 WHERE userid IN (2, 3)")
    act(a, "challenge", "/motors.php?v=race", **ask)
    d = one("SELECT MAX(id) FROM v4_motor_duels")
    sql(f"UPDATE v4_motor_duels SET expires = 1 WHERE id = {d}")
    ts = [threading.Thread(target=s.get, args=("/motors.php",)) for s in many_b]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(money() == 100000 and one(f"SELECT status FROM v4_motor_duels WHERE id = {d}") == "expired" and one(f"SELECT duel FROM v4_motor_cars WHERE id = {mine}") == "0", "nobody answered in time: the stake comes back once", money())


def board(a, many):
    clean()
    for uid, pts in ((2, 8), (3, 6), (4, 1)):
        for n in (1, 2):
            sql(f"INSERT INTO v4_motor_races (userid, day, course, week, place, points, run, at) VALUES ({uid}, '2026-01-06', {n}, '2026-W02', 1, {pts}, '', 1)")
    ts = [threading.Thread(target=s.get, args=("/motors.php?v=board",)) for s in many]
    [t.start() for t in ts]
    [t.join() for t in ts]
    got = sql("SELECT money, crystals FROM users WHERE userid IN (2, 3, 4) ORDER BY userid")
    check(got == [["125000", "20"], ["115000", "16"], ["100000", "10"]], "last week is paid once however many open the page, and two points win nothing", got)
    page = a.get("/motors.php?v=board")[2]
    check("Past winners" in page and "player1" in page, "the board remembers who won")
    sql("DELETE FROM v4_motor_races")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8821))) as srv:
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # no timed update lands in the middle
        a = Session(srv.base)
        check(a.login("player1", "playerpass1")[0], "player1 logs in")
        a.get("/index.php")
        b = Session(srv.base)
        b.login("player2", "playerpass2")
        many, many_b = [], []
        for _ in range(8):
            for who, to in ((1, many), (2, many_b)):
                s = Session(srv.base)
                s.login(f"player{who}", f"playerpass{who}")
                to.append(s)
        street(a, many)
        bays(a, b, many)
        races(a, many)
        duels(a, b, many, many_b)
        board(a, many)
        clean()
        sql("UPDATE users SET level = 1, money = 100, brave = 5, maxbrave = 5 WHERE userid IN (2, 3, 4)")
        sql("UPDATE cron_times SET last_run = NOW()")
    log = open(os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), ".smoke-server.log"), errors="replace").read()
    errs = [x for x in log.splitlines() if "PHP " in x and "Development Server" not in x]
    check(not errs, "no PHP error or warning in all of that", errs[:3])
    print("\nThe Lock-up holds." if not failed else f"\n{failed} check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
