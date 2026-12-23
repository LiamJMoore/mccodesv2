#!/usr/bin/env python3
"""Flights, timed goods and private islands, over HTTP: a player's round trip, what is refused, the same press from
many logins at once, and where every dollar and every crate went. island_engine.php checks the rules with the clock in
its own hands, and island_sums.php plays out what a day's trading is worth."""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
TABLES = ("v3_travel", "v3_vehicles", "v3_trade_stock", "v3_trade_cargo", "v3_perk_uses", "v4_travellers", "v4_trade_glut", "v4_trade_lots",
          "v4_trade_lot_buys", "v4_runs", "v4_islands", "v4_island_store", "v4_island_guests", "v3_ledger", "events")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def money(uid=2):
    return int(one(f"SELECT money FROM users WHERE userid = {uid}"))


def fresh(**user):
    for t in TABLES:
        sql(f"DELETE FROM {t}")
    row = {"money": 1000000, "location": 1, "level": 50, "jail": 0, "hospital": 0, "hp": 100, "maxhp": 100, **user}
    sql("UPDATE users SET " + ", ".join(f"{k} = {v}" for k, v in row.items()) + " WHERE userid IN (2, 3)")


def press(sessions, path, post):
    """the same press from every login at the same moment"""
    token = [re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t):
        gate.wait()
        out.append(s.get(path, {**post, "verf": t})[2])
    ts = [threading.Thread(target=go, args=p) for p in zip(sessions, token)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def flying(crowd, a, b):
    print("Flying")
    fresh()
    _, _, body = a.get("/monorail.php?to=2")
    check(all(x in body for x in ("Departures", "class='chart'", "Scheduled flight", "Charter", "Monorail")) and "Launch" not in body, "the chart, and three ways to go that anybody can pay for")
    a.get("/monorail.php", {"to": "2", "way": "seat"})
    check(one("SELECT COUNT(*) FROM v3_travel") == "0" and money() == 1000000, "no token, no flight")
    (_, _, body), _ = a.form("/monorail.php", {"to": "2", "way": "own"})
    check("no vehicle" in body, "nobody flies a plane they do not own")
    (_, _, body), _ = a.form("/monorail.php", {"to": "0"})
    check("no island" in body and one("SELECT COUNT(*) FROM v3_travel") == "0" and money() == 1000000, "nor to an island they do not have")
    out = press(crowd, "/monorail.php", {"to": "2", "way": "seat"})
    fare = 1000000 - money()
    check(any("class='crossing sky'" in x and "class='flyer'" in x for x in out) and one("SELECT COUNT(*) FROM v3_travel") == "1" and int(one("SELECT fare FROM v3_travel")) == fare > 1200, "six departures at once: one flight, one fare, and a plane on the chart", fare)
    check("Trading post" in a.get("/trade.php?v=plan")[2] and "On the road" in a.get("/gym.php")[2], "the planner works from a seat, the gym does not")
    sql("UPDATE v3_travel SET event = 'storm', choice = ''")
    left = int(one("SELECT arrives FROM v3_travel"))
    cash = money()
    out = press(crowd, "/monorail.php", {"do": "decide", "choice": "climb"})
    paid = cash - money()
    check("Weather ahead" not in a.get("/monorail.php")[2] and 200 < paid < 1200 and int(one("SELECT arrives FROM v3_travel")) < left and one("SELECT COUNT(*) FROM v3_ledger WHERE note LIKE 'climbing%'") == "1", "weather is answered once, however many times it is sent", paid)
    sql("UPDATE v3_travel SET arrives = UNIX_TIMESTAMP() - 1")
    [s.get("/index.php") for s in crowd[:2]]
    check(one("SELECT location FROM users WHERE userid = 2") == "2" and one("SELECT trips FROM v4_travellers WHERE userid = 2") == "1", "it lands once, in the right city")
    fresh(money=60000)
    a.form("/vehicles.php", {"do": "buy", "vehicle": "bike"})
    press(crowd, "/vehicles.php", {"do": "fit"})
    check(one("SELECT fitted FROM v3_vehicles") == "0" and money() == 10000, "a compartment is not built on credit")
    sql("UPDATE users SET money = 60000 WHERE userid = 2")
    press(crowd, "/vehicles.php", {"do": "fit"})
    check(one("SELECT fitted FROM v3_vehicles") == "1" and money() == 45000, "six orders for a compartment build and charge for one", money())
    (_, _, body), _ = a.form("/monorail.php", {"to": "2"})
    check("class='rail road'" in body and money() == 45000, "a motorbike owner still rides for nothing")


def trading(crowd, a, b):
    print("Trading")
    fresh()
    both = crowd[:4] + [b]
    sql("INSERT INTO v3_trade_stock (city, good, stock, at) VALUES (1, 'silk', 20, UNIX_TIMESTAMP())")
    press(both, "/trade.php", {"do": "buy", "good": "silk", "qty": "9"})
    got = int(one("SELECT COALESCE(SUM(qty), 0) FROM v3_trade_cargo"))
    left = int(one("SELECT stock FROM v3_trade_stock WHERE good = 'silk'"))
    spent = 2000000 - money(2) - money(3)
    check(got == 18 and left == 2 and spent == int(one("SELECT SUM(paid) FROM v3_trade_cargo")), "two players and five presses for 20 crates: 18 sold, none of them twice, every dollar accounted for", (got, left, spent))
    for bad in ({"good": "silk", "qty": "-5"}, {"good": "silk", "qty": "0"}, {"good": "coffee", "qty": "1"}, {"good": "nothing", "qty": "1"}, {"good": "watches", "qty": "1"}, {"good": "silk", "qty": "99999"}):
        (_, _, body), _ = a.form("/trade.php", {"do": "buy", **bad})
        if "Not bought" not in body:
            check(False, "a tampered order is refused", bad)
    check(int(one("SELECT SUM(qty) FROM v3_trade_cargo")) == 18, "less than none, what is not sold here, what is above your level: all refused")
    sql("DELETE FROM v3_trade_cargo")
    sql("DELETE FROM v3_perk_uses")
    # a lot, in now: the clock cannot be moved here, so sell the one that is open if there is one
    body = a.get("/trade.php?v=lots")[2]
    check(3 <= len(re.findall(r"<div class='when'>", body)) <= 6 and "crates" in body, "the next lot from each city is on the board")
    fresh()
    sql("INSERT INTO v3_trade_cargo (userid, good, qty, paid) VALUES (2, 'silk', 30, 27000), (2, 'gin', 10, 6000)")
    sql("INSERT INTO v3_travel (userid, dest, left_at, arrives, way, origin, fare, event, chance) VALUES (2, 2, 1, UNIX_TIMESTAMP() + 90, 'rail', 1, 1000, 'customs', 100)")
    body = a.get("/monorail.php")[2]
    check("Customs want a word" in body and "100% chance" in body, "customs call ahead, and say what the chance is")
    press(crowd, "/monorail.php", {"do": "decide", "choice": "bribe"})
    check(money() == 1000000 - 720 and one("SELECT chance FROM v3_travel") == "33", "six bribes at once: one is paid, and the chance falls to a third", (money(), one("SELECT chance FROM v3_travel")))
    sql("UPDATE v3_travel SET chance = 0, arrives = UNIX_TIMESTAMP() - 1")
    a.get("/index.php")
    out = press(crowd, "/trade.php", {"do": "sell", "good": "silk", "qty": "30"})
    made = money() - (1000000 - 720)
    check(sum("<b>Sold 30</b>" in x for x in out) == 1 and one("SELECT COALESCE(SUM(qty), 0) FROM v3_trade_cargo WHERE good = 'silk'") == "0" and made == int(one("SELECT got FROM v4_runs")), "six sales of the same 30 at once: sold once", made)
    check(one("SELECT profit FROM v4_runs") == str(made - 28000) and "player1" in a.get("/trade.php?v=runs")[2], "the run is in the log and on the board, after its fare")
    check(one("SELECT (SELECT COUNT(*) FROM v3_trade_stock WHERE stock < 0) + (SELECT COUNT(*) FROM v3_trade_cargo WHERE qty < 0 OR paid < 0)") == "0", "nothing is ever below zero")


def island(crowd, a, b):
    print("The island")
    fresh(money=349999)
    (_, _, body), _ = a.form("/island.php", {"do": "deed", "name": "Rock"})
    check("No deed" in body and one("SELECT COUNT(*) FROM v4_islands") == "0", "a dollar short is short")
    fresh(money=3000000, level=70)
    a.get("/island.php", {"do": "deed", "name": "Rock"})
    check(one("SELECT COUNT(*) FROM v4_islands") == "0", "no token, no island")
    press(crowd, "/island.php", {"do": "deed", "name": "Low Rock"})
    check(one("SELECT COUNT(*) FROM v4_islands") == "1" and money() == 2650000 and "bought an island" in a.get("/wire.php")[2], "six deeds signed at once: one island, paid for once, and on the Wire", money())
    press(crowd, "/island.php", {"do": "build", "part": "jetty", "from": "0"})
    check(one("SELECT jetty FROM v4_islands") == "1" and money() == 2590000, "six orders for a jetty build one", money())
    for post in ({"part": "jetty", "from": "0"}, {"part": "vault", "from": "0"}, {"part": "seed", "from": "2"}, {"part": "safe", "from": "3"}):
        a.form("/island.php", {"do": "build", **post})
    check(money() == 2590000 and one("SELECT safe FROM v4_islands") == "0", "a stale or made-up order builds nothing")
    a.form("/island.php", {"do": "build", "part": "safe", "from": "0"})
    a.form("/island.php", {"do": "build", "part": "store", "from": "0"})
    a.form("/island.php", {"do": "build", "part": "house", "from": "0"})
    cash = money()
    (_, _, body), _ = a.form("/island.php", {"do": "in", "amount": "1000"})
    check("have to be on the island" in body and money() == cash == 2260000, "the vault cannot be reached from the city", cash)
    (_, _, body), _ = a.form("/monorail.php", {"to": "0"})
    check("On your way to Low Rock" in body and "class='crossing sky'" in body and money() == cash - 500, "the launch leaves for the island")
    sql("UPDATE v3_travel SET arrives = UNIX_TIMESTAMP() - 1")
    body = a.get("/island.php")[2]
    check("You are here" in body and "art.php?k=isle" in body and one("SELECT location FROM users WHERE userid = 2") == "1", "and lands there, with the city it left still on the books")
    check("Your bonuses add 5%" in a.get("/gym.php")[2], "the gym is open, and counts the island")
    check("back in the city" in a.get("/criminal.php")[2] and "Low Rock" in a.get("/index.php")[2], "the city's business waits")
    sql("UPDATE users SET energy = maxenergy, hp = maxhp WHERE userid = 3")
    check("on their island and out of reach" in b.get("/attack.php?ID=2")[2], "nobody can be attacked there")
    sql("UPDATE users SET money = 700000 WHERE userid = 2")
    press(crowd, "/island.php", {"do": "in", "amount": "700000"})
    check(money() == 0 and one("SELECT vault FROM v4_islands") == "700000", "six deposits of the same $700,000: it goes in once")
    press(crowd, "/island.php", {"do": "out", "amount": "400000"})
    check(money() == 400000 and one("SELECT vault FROM v4_islands") == "300000", "six withdrawals of $400,000 from $700,000: one fits", money())
    for post in ({"do": "in", "amount": "-5"}, {"do": "out", "amount": "-5"}, {"do": "in", "amount": "900000"}, {"do": "out", "amount": "9e9"}):
        a.form("/island.php", post)
    b.form("/island.php?u=2", {"do": "out", "amount": "1"}, token_from="/island.php")
    check(money() == 400000 and one("SELECT vault FROM v4_islands") == "300000", "no minus signs, no overdraft, and nobody else's hands")
    check(one("SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND wallet = 'vault'") == "300000", "the statement has the vault's side of it too")
    sql("INSERT INTO v3_trade_cargo (userid, good, qty, paid) VALUES (2, 'silk', 40, 36000)")
    press(crowd, "/island.php", {"do": "store", "good": "silk", "qty": "25"})
    check(sql("SELECT qty, paid FROM v4_island_store WHERE userid = 2") == [["25", "22500"]] and one("SELECT qty FROM v3_trade_cargo WHERE userid = 2") == "15", "six times 25 of 40 crates into the warehouse: once")
    press(crowd, "/island.php", {"do": "take", "good": "silk", "qty": "20"})
    check(one("SELECT qty FROM v4_island_store") == "5" and sql("SELECT qty, paid FROM v3_trade_cargo WHERE userid = 2") == [["35", "31500"]], "and out again: once, with what was paid for them")
    sql("UPDATE users SET will = 0 WHERE userid = 2")
    press(crowd, "/island.php", {"do": "rest", "which": "house"})
    check(int(one("SELECT will FROM users WHERE userid = 2")) == -(-int(one("SELECT maxwill FROM users WHERE userid = 2")) // 10), "one rest a day", one("SELECT will FROM users WHERE userid = 2"))
    sql("UPDATE v4_islands SET paid_until = 1")
    ts = [threading.Thread(target=s.get, args=("/island.php",)) for s in crowd]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one("SELECT vault FROM v4_islands") == str(300000 - 5000 - 390000 * 5 // 1000), "the week's upkeep comes out of the vault once, whoever looks", one("SELECT vault FROM v4_islands"))
    # guests
    body = b.get("/island.php?u=2")[2]
    check("What you can see cost" in body and "Low Rock" in body and "value='swim'" not in body and "They are here" not in body and "Warehouse" not in body and "id='gang" not in body and "/island.php?u=2" not in re.findall(r"action='([^']+)'", body),
          "a stranger can look from the water, and is told nothing of the vault, the warehouse or who is in")
    (_, _, body), _ = b.form("/island.php?u=2", {"do": "swim"}, token_from="/island.php")
    check("not on the list" in body and one("SELECT COUNT(*) FROM v3_perk_uses WHERE perk = 'island_swim'") == "0", "but not land")
    a.form("/island.php", {"do": "door", "shut": "1"})
    check("may look at" in b.get("/island.php?u=2")[2] and "Low Rock" not in b.get("/island.php")[2], "a closed island is on nobody's list")
    a.form("/island.php", {"do": "ask", "who": "player2"})
    sql("UPDATE users SET will = 0 WHERE userid = 3")
    body = b.get("/island.php?u=2")[2]
    check("Go for a swim" in body and "name='amount'" not in body and "Low Rock" in b.get("/events.php")[2], "a friend who is asked can, and is told")
    friends = [Session(a.base) for _ in range(4)]
    [s.login("player2", "playerpass2") for s in friends]
    press(friends, "/island.php?u=2", {"do": "swim"})
    check(int(one("SELECT will FROM users WHERE userid = 3")) == -(-int(one("SELECT maxwill FROM users WHERE userid = 3")) // 10), "four swims at once: one a day")
    a.form("/island.php", {"do": "door", "shut": "0"})
    sql("UPDATE v4_islands SET jetty = 2, house = 2, garden = 1, airstrip = 1, vault = 50000 WHERE userid = 2")
    sql("UPDATE users SET money = 100000000, level = 85 WHERE userid = 2")
    had = money()
    press(crowd, "/island.php", {"do": "hire", "who": "doctor"})
    check(had - money() == 12000 and one("SELECT doctor FROM v4_islands WHERE userid = 2") == "1", "six times taken on, one doctor and one day's wages", had - money())
    had = money()
    press(crowd, "/island.php", {"do": "build", "part": "yacht", "from": "0"})
    check(had - money() == 6000000 and one("SELECT yacht FROM v4_islands WHERE userid = 2") == "1" and "One mast" in a.get("/island.php")[2], "one yacht, however often she is ordered")
    sql("UPDATE v4_islands SET wages_until = 1 WHERE userid = 2")
    ts = [threading.Thread(target=s.get, args=("/island.php",)) for s in crowd]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one("SELECT vault FROM v4_islands WHERE userid = 2") == "38000", "a day's wages leave the vault once, however many pages ask", one("SELECT vault FROM v4_islands WHERE userid = 2"))
    sql("UPDATE v4_islands SET there = 0 WHERE userid = 2")             # nobody on their island can be hurt
    sql("UPDATE users SET hospital = 60 WHERE userid = 2")
    check("Send for your doctor" in a.get("/hospital.php")[2], "from a hospital bed there is somebody to send for")
    press(crowd, "/hospital.php", {"doctor": "1"})
    left = int(one("SELECT hospital FROM users WHERE userid = 2"))
    check(left == 30 and "Send for your doctor" not in a.get("/hospital.php")[2], "who comes once, and halves it", left)
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    sql("UPDATE v4_islands SET there = UNIX_TIMESTAMP() WHERE userid = 2")
    page = a.get("/island.php")[2]
    check("Who works here" in page and "For pleasure" in page and "Worth rowing past" in page and "Let them go" in page, "the people, the pleasures and the grandest are on the page")
    check("href='island.php?u=2'" in b.get("/viewuser.php?u=2")[2], "and the postcard on the profile leads there")
    (_, _, body), _ = a.form("/island.php", {"do": "name", "name": "<script>alert(1)</script>"})
    check("<script>alert" not in body and one("SELECT name FROM v4_islands") == "scriptalert1script", "a name is only a name", one("SELECT name FROM v4_islands"))
    (_, _, body), _ = a.form("/monorail.php", {"to": "2", "way": "boat"})
    check("On your way to" in body and one("SELECT there FROM v4_islands") == "0" and one("SELECT origin FROM v3_travel") == "0", "from the island to any city")
    sql("DELETE FROM v3_travel")
    sql("UPDATE v4_islands SET there = UNIX_TIMESTAMP() - 3601")
    check("back in the city" not in a.get("/criminal.php")[2], "after an hour the launch has brought them home")


def small(a):
    print("One city")
    fresh()
    sql("CREATE TABLE cities_kept AS SELECT * FROM cities")
    sql("DELETE FROM cities WHERE cityid > 1")
    try:
        pages = [a.get(p) for p in ("/monorail.php", "/trade.php", "/trade.php?v=plan", "/vehicles.php", "/island.php", "/explore.php", "/index.php")]
        check(all(p[0] == 200 and "</html>" in p[2] for p in pages) and "only one city" in pages[1][2] and pages[0][2].count("You are here") >= 1, "with a single city every page still opens")
        a.form("/island.php", {"do": "deed", "name": "Only"})
        (_, _, body), _ = a.form("/monorail.php", {"to": "0"})
        check("On your way to Only" in body, "and there is still an island to go to")
    finally:
        sql("INSERT INTO cities SELECT * FROM cities_kept WHERE cityid > 1")
        sql("DROP TABLE cities_kept")


def sums():
    print("What it is worth")
    r = json.loads(subprocess.run(["php", "tests/v4/island_sums.php"], cwd=ROOT, capture_output=True, text=True).stdout)
    check(r["standing_still"] > 0, "a month of prices never pays for standing still", r["standing_still"])
    hours = {(lv, way): r[lv][way]["clean"]["day"] / r[lv]["crimes"] for lv in ("10", "25", "50", "100") for way in r[lv] if way != "crimes"}
    rail = [hours[lv, "rail"] for lv in ("10", "25", "50", "100")]
    check(all(1.0 <= x <= 1.7 for x in rail), "by rail, a whole day's allowance is worth one to 1.7 hours of crimes", rail)
    late = {k: round(v, 2) for k, v in hours.items() if k[0] != "10"}
    check(max(late.values()) <= 2.6 and all(v <= 2.0 for k, v in late.items() if k[0] in ("50", "100")), "in the best aircraft, never more than 2.6 at level 25, or 2 from level 50", late)


def main():
    global failed
    with Server(int(os.environ.get("MCC_TEST_PORT", 8827))) as srv:
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        crowd = [Session(srv.base) for _ in range(6)]
        check(crowd[0].login("player1", "playerpass1")[0], "player1 logs in")
        crowd[0].get("/index.php")                       # brings the database up to date
        [s.login("player1", "playerpass1") for s in crowd[1:]]
        b = Session(srv.base)
        b.login("player2", "playerpass2")
        flying(crowd, crowd[0], b)
        trading(crowd, crowd[0], b)
        island(crowd, crowd[0], b)
        small(crowd[0])
        r = subprocess.run(["php", "tests/v4/island_engine.php"], cwd=ROOT, capture_output=True, text=True)
        print(r.stdout + r.stderr)
        failed += r.returncode != 0
        sums()
    sql("UPDATE cron_times SET last_run = NOW()")
    print("\nThe island: everything passed." if not failed else f"\n{failed} island check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
