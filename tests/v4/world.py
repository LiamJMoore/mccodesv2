#!/usr/bin/env python3
"""The Most Wanted, the city's happenings and the Wire, through the real pages.

    python3 tests/v4/world.py        (needs a fresh game from tools/dev/setup.php)
"""
import json
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q)))


def together(jobs):
    """run every job at the same moment and return what each gave back"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def setting(name, value):
    sql(f"UPDATE settings SET conf_value = {value} WHERE conf_name = '{name}'")


def logins(base, who):
    out = []
    for user, password in who:
        s = Session(base)
        s.login(user, password)
        out.append(s)
    return out


def token(page):
    m = re.search(r"<form action='wanted\.php'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def ready(s, way="press"):
    """open the page and return the hit, ready to send"""
    page = s.get("/wanted.php")[2]
    data = {"verf": token(page), "target": re.search(r"name='target' value='(\d+)'", page).group(1), "turn": re.search(r"name='turn' value='(\d+)'", page).group(1), "way": way}
    return lambda: s.get("/wanted.php", data)[2]


def boss(villain="tuesday", health=100000, most=None, began=60, ends=300000):
    """a target in a known state, nobody on it yet; returns its id"""
    sql("UPDATE v4_wanted SET status = 'escaped', ended = UNIX_TIMESTAMP() WHERE status = 'open'")
    sql(f"INSERT INTO v4_wanted (villain, city, health, maxhealth, players, pot, began, ends) VALUES ('{villain}', 1, {health}, {most or health}, 3, 10000, UNIX_TIMESTAMP() - {began}, UNIX_TIMESTAMP() + {ends})")
    return num("SELECT MAX(id) FROM v4_wanted")


def fit(energy=100):
    sql(f"UPDATE users SET energy = {energy}, maxenergy = 100, hp = 100, maxhp = 100, hospital = 0, jail = 0, exp = 0, location = 1 WHERE userid < 5")


def wanted(srv, s):
    check(num("SELECT COUNT(*) FROM v4_wanted WHERE status = 'open'") == 1 and num("SELECT COUNT(*) FROM v4_wire WHERE kind = 'boss'") == 1, "the first page anybody opens puts up one target and says so on the Wire")
    b = boss()
    fit()
    _, _, page = s.get("/wanted.php")
    check("Big Tuesday" in page and "mw-poster" in page and page.count("class='mw-way") == 3 and "Watching the street" in page, "the page shows the bill, the guard and three ways in")
    body = ready(s, "rush")()
    dealt = 100000 - num(f"SELECT health FROM v4_wanted WHERE id = {b}")
    row = sql(f"SELECT damage, hits, today FROM v4_wanted_hits WHERE boss = {b} AND userid = 2")
    check("data-outcome='win'" in body and dealt > 0 and row == [[str(dealt), "1", "1"]] and num("SELECT energy FROM users WHERE userid = 2") == 75, "a hit takes health off the target, a quarter of a bar of energy, and goes on the board", (dealt, row))
    check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'boss_damage'") == dealt and num("SELECT exp FROM users WHERE userid = 2") > 0, "it counts as boss damage and gives EXP")

    def state():
        return sql(f"SELECT health FROM v4_wanted WHERE id = {b}") + sql("SELECT energy, hp, exp FROM users WHERE userid = 2")
    before = state()
    s.get("/wanted.php", {"way": "rush", "target": b, "turn": 0})
    s.get("/wanted.php", {"way": "rush", "target": b, "turn": 0, "verf": "0" * 32})
    s.get(f"/wanted.php?way=rush&target={b}")
    check(state() == before, "without the form's token, with a made-up one, or as a link, nothing happens")
    page = s.get("/wanted.php")[2]
    for data in ({"way": "nuke", "target": b}, {"way": "", "target": b}, {"way": "rush", "target": 9999}, {"way": "rush", "target": "1 OR 1=1"}, {"way": "rush", "target": b - 1}):
        body = s.get("/wanted.php", dict(data, verf=token(page)))[2]
        page = body
    check(state() == before and "No swing" in body, "a made-up way in, a target that is not there, or one already gone, costs nothing")

    # habits and the guard
    b = boss("marrow")
    ready(s)()
    check(num("SELECT hp FROM users WHERE userid = 2") == 90, "Mother Marrow takes a tenth of your health for each hit")
    sql("UPDATE users SET hp = 10 WHERE userid = 2")
    body = s.form("/wanted.php", {"way": "press", "target": b})[0][2]
    check("too badly hurt" in body and num("SELECT hp FROM users WHERE userid = 2") == 10, "and will not be hit by somebody who could not stand it")
    fit()
    for turn, way in enumerate(("rush", "ambush", "press")):
        boss(began=turn * 1200 + 60)
        page = s.get("/wanted.php")[2]
        good = re.search(r"value='(\w+)' class='mw-way good'", page)
        check(good is not None and good.group(1) == way, f"guard {turn + 1} leaves '{way}' wide open")

    # refusals
    b = boss()
    for what, change in (("energy", "energy = 24"), ("hospital", "hospital = 5"), ("jail", "jail = 5")):
        fit()
        sql(f"UPDATE users SET {change} WHERE userid = 2")
        page = s.get("/wanted.php")[2]
        s.get("/wanted.php", {"way": "press", "target": b, "verf": token(page)})
        check("disabled" in page and num(f"SELECT health FROM v4_wanted WHERE id = {b}") == 100000, f"no hit without {what}" if what == "energy" else f"no hit from {what}")
    fit()
    ready(s)()
    sql(f"UPDATE v4_wanted_hits SET today = 8 WHERE boss = {b}")
    sql("UPDATE users SET energy = 100")
    page = s.get("/wanted.php")[2]
    h = num(f"SELECT health FROM v4_wanted WHERE id = {b}")
    body = s.get("/wanted.php", {"way": "press", "target": b, "verf": token(page)})[2]
    check("your 8 hits for today" in body and num(f"SELECT health FROM v4_wanted WHERE id = {b}") == h, "the ninth hit of the day is refused")
    sql(f"UPDATE v4_wanted_hits SET day = CURDATE() - INTERVAL 1 DAY WHERE boss = {b}")
    ready(s)()
    check(sql(f"SELECT hits, today FROM v4_wanted_hits WHERE boss = {b}") == [["2", "1"]], "a new day gives the hits back")

    # one bar, many logins
    many = logins(srv.base, [("player1", "playerpass1")] * 6)
    b = boss()
    fit(25)
    out = together([ready(x) for x in many])
    check(sum("data-outcome='win'" in x for x in out) == 1 and num(f"SELECT hits FROM v4_wanted_hits WHERE boss = {b}") == 1 and num("SELECT energy FROM users WHERE userid = 2") == 0, "six logins with energy for one hit, all at once: one hit")
    b = boss()
    fit()
    ready(s)()
    sql(f"UPDATE v4_wanted_hits SET today = 7 WHERE boss = {b}")
    out = together([ready(x) for x in many[:4]])
    check(sum("data-outcome='win'" in x for x in out) == 1 and num(f"SELECT today FROM v4_wanted_hits WHERE boss = {b}") == 8, "with one hit left for the day, four at once: one hit")

    # half way, and the end
    b = boss(health=50010, most=100000)
    sql("DELETE FROM v4_wire")
    fit()
    ready(s)()
    ready(s)()
    check(num("SELECT COUNT(*) FROM v4_wire WHERE kind = 'boss'") == 1 and "under half" in one("SELECT text FROM v4_wire"), "half health is on the Wire, once")
    b = boss(health=20, most=1000)
    sql(f"INSERT INTO v4_wanted_hits (boss, userid, damage, hits, day, last_at) VALUES ({b}, 3, 600, 6, CURDATE() - INTERVAL 1 DAY, 1), ({b}, 4, 380, 1, CURDATE() - INTERVAL 1 DAY, 1)")          # one hit, so that the last one, if it is theirs, makes two: still no helper
    fit()
    sql("UPDATE users SET money = 0, crystals = 0, new_events = 0")
    sql("DELETE FROM v4_wire")
    sql("DELETE FROM events")
    sql("DELETE FROM v3_ledger")
    crowd = many[:4] + logins(srv.base, [("player2", "playerpass2"), ("player2", "playerpass2"), ("player3", "playerpass3")])
    out = together([ready(x) for x in crowd])
    rows = {r[0]: list(map(int, r[1:])) for r in sql(f"SELECT userid, damage, hits, money, crystals, paid FROM v4_wanted_hits WHERE boss = {b}")}
    held = {r[0]: [int(r[1]), int(r[2])] for r in sql("SELECT userid, money, crystals FROM users WHERE userid < 5")}
    killer = one(f"SELECT last_hit FROM v4_wanted WHERE id = {b}")
    check(sum("data-outcome='jackpot'" in x for x in out) == 1 and sum(r[0] for r in rows.values()) == 1000 and one(f"SELECT status FROM v4_wanted WHERE id = {b}") == "fallen", "seven logins of three players at the last few points of health: one last hit, no damage past zero", rows)
    check(all(r[4] == 1 and held[u] == r[2:4] for u, r in rows.items()), "each helper holds exactly what the board says, once", (rows, held))
    total = sum(r[2] for r in rows.values())
    check(10490 <= total <= 10500 and rows["3"][2] >= 3000 + 4200 and rows["3"][3] >= 10 and rows[killer][3] >= 5, "the pot is shared by damage, with the even part, the top prize and the last hit on top", rows)
    check(num("SELECT SUM(delta) FROM v3_ledger WHERE wallet = 'money' AND page = 'wanted.php'") == total and num("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%Your share%'") == len(rows) and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'landed%'") == 1, "it is in the ledger, each helper is told once, and the Wire has it once")
    p2 = crowd[-2]
    together([lambda x=x: x.get("/wanted.php") for x in crowd[-3:-1]])
    page = p2.get("/wanted.php")[2]
    check(num("SELECT amount FROM v3_progress WHERE userid = 3 AND stat = 'bosses'") == 1 and "TAKEN DOWN" in page and "until the next face" in page, "the takedown goes on a helper's record once, and the page says it is over")
    check(sql("SELECT amount FROM v3_progress WHERE userid = 4 AND stat = 'bosses'") == [], "one hit, or two with the last, do not make a takedown")

    # a payment cut short is finished by whoever comes next
    sql(f"UPDATE v4_wanted_hits SET paid = 0 WHERE boss = {b} AND userid = 3")
    sql("UPDATE users SET money = 0")
    setting("engine_city_due", 0)
    together([lambda x=x: x.get("/index.php") for x in crowd])
    check(num("SELECT money FROM users WHERE userid = 3") == rows["3"][2] and num("SELECT SUM(money) FROM users WHERE userid IN (2, 4)") == 0, "a payment that was cut short is made by the next page anybody opens, once")

    # out of time
    b = boss(health=500, most=1000, ends=-5)
    sql(f"INSERT INTO v4_wanted_hits (boss, userid, damage, hits, day, last_at) VALUES ({b}, 3, 500, 6, CURDATE(), 1)")
    sql("UPDATE users SET money = 0")
    sql("DELETE FROM v4_wire")
    setting("engine_city_due", 0)
    together([lambda x=x: x.get("/index.php") for x in crowd])
    check(one(f"SELECT status FROM v4_wanted WHERE id = {b}") == "escaped" and num("SELECT money FROM users WHERE userid = 3") == 2000 and num("SELECT COUNT(*) FROM v4_wire WHERE kind = 'boss'") == 1, "out of time they get away, and helpers are paid two fifths of their share, once")
    check(num("SELECT MAX(id) FROM v4_wanted") == b, "nobody new goes up until the wall has been bare a while")
    sql(f"UPDATE v4_wanted SET ended = UNIX_TIMESTAMP() - 90000 WHERE id = {b}")
    setting("engine_city_due", 0)
    together([lambda x=x: x.get("/index.php") for x in crowd])
    r = sql(f"SELECT villain, status, health FROM v4_wanted WHERE id > {b}")
    lately = [x[0] for x in sql(f"SELECT villain FROM v4_wanted WHERE id > {b - 5} AND id <= {b}")]
    check(len(r) == 1 and r[0][1] == "open" and r[0][0] not in lately and int(r[0][2]) > 0, "then one new target goes up, with a face not seen lately", r)
    d = json.loads(s.get("/wanted.php?live=1")[2])
    check(d["state"].endswith("open") and d["share"] == "100%" and "board" in d, "the live figures answer for the page's script")


def happenings(s):
    sql("DELETE FROM v4_wire")
    setting("engine_happening", "'off'")
    check("Coming up" not in s.get("/wire.php")[2] and "class='hap" not in s.get("/wire.php")[2], "staff can switch happenings off")
    setting("engine_happening", "CONCAT('badblood:', UNIX_TIMESTAMP() + 3600)")
    setting("engine_city_due", 0)
    # the skyline has one line, and the grid's trouble or one of the city's secrets may have it for a few minutes: neither today
    setting("engine_grid_note", "''")
    setting("engine_grid_due", "UNIX_TIMESTAMP() + 86400")
    setting("engine_secrets_key", "''")
    page = s.get("/wire.php")[2]
    check("scene-where'>" in page and "Bad blood</a>" in page and re.search(r"hap-now.*?data-left='3[56]\d\d'", page, re.S) is not None, "one that is on shows on the skyline and on the Wire, with its clock", re.findall(r"scene-where'>.{0,300}", page))
    setting("engine_city_due", 0)
    s.get("/index.php")
    check(num("SELECT COUNT(*) FROM v4_wire WHERE kind = 'event'") == 1, "and is announced once")
    boss()
    fit()

    def about():
        return int(re.search(r"value='press'.*?About ([\d,]+) damage", s.get("/wanted.php")[2], re.S).group(1).replace(",", ""))
    much = about()
    setting("engine_happening", "'off'")
    little = about()
    check(abs(much - little * 1.15) <= 1, "Bad blood really does add 15% to a hit", (much, little))
    setting("engine_happening", "''")
    page = s.get("/wire.php")[2]
    check("After that" in page and page.count("<li><svg") >= 4 and "class='hap" in page, "left alone, the timetable shows what is coming")
    setting("engine_happening", "'off'")


def wire(srv, s):
    sql("DELETE FROM v4_wire")
    sql("INSERT INTO v4_wire (kind, userid, text, at) SELECT IF(seq % 2, 'heist', 'gang'), 2, CONCAT('line ', seq, ' end'), UNIX_TIMESTAMP() - 100 + seq FROM seq_1_to_70")
    sql("INSERT INTO v4_wire (kind, userid, text, at) VALUES ('money', 0, '<script>alert(1)</script>', UNIX_TIMESTAMP())")
    page = s.get("/wire.php")[2]
    check(page.count("data-id=") == 30 and "line 70 end" in page and "line 41 end" not in page and "Older news" in page, "the Wire shows the latest thirty")
    check("<script>alert" not in page and "&lt;script&gt;" in page, "news is printed as text, never as HTML")
    page = s.get("/wire.php?" + re.search(r"wire\.php\?(before=\d+)'", page).group(1))[2]
    check("line 41 end" in page and "line 42 end" not in page and "data-wire=" not in page, "older news follows on with nothing missed or repeated, and does not refresh itself")
    page = s.get("/wire.php?kind=heist")[2]
    check("line 69 end" in page and "line 70 end" not in page and "alert(1)" not in page, "one kind at a time")
    check(s.get("/wire.php?kind=heist'--&before=zzz")[2].count("data-id=") == 30, "a made-up kind shows everything")
    top = num("SELECT MAX(id) FROM v4_wire")
    code, _, body = s.get(f"/wire.php?after={top}")
    check(code == 200 and body == "", "asked for anything newer when there is nothing, it says nothing")
    sql("INSERT INTO v4_wire (kind, userid, text, at) VALUES ('fight', 3, 'won a fight', UNIX_TIMESTAMP())")
    body = s.get(f"/wire.php?after={top}")[2]
    check(body.startswith("<li") and "won a fight" in body and body.count("<li") == 1 and "<html" not in body, "and one new line comes back by itself")

    sql("DELETE FROM v4_wire")
    sql("UPDATE users SET level = 4, exp = 275 WHERE userid = 2")
    sql("REPLACE INTO v3_progress (userid, stat, amount) VALUES (2, 'level', 4)")
    together([lambda x=x: x.get("/index.php") for x in logins(srv.base, [("player1", "playerpass1")] * 4)])
    check(sql("SELECT userid, text FROM v4_wire WHERE kind = 'level'") == [["2", "reached level 5"]], "level 5 is news, once", sql("SELECT kind, text FROM v4_wire"))
    sql("UPDATE users SET exp = 500 WHERE userid = 2")
    s.get("/index.php")
    check(num("SELECT level FROM users WHERE userid = 2") == 6 and num("SELECT COUNT(*) FROM v4_wire WHERE kind = 'level'") == 1, "level 6 is not")
    new = logins(srv.base, [("player3", "playerpass3")] * 4)
    sql("DELETE FROM v4_wire")
    sql("UPDATE users SET laston = 0, signedup = UNIX_TIMESTAMP() WHERE userid = 4")
    together([lambda x=x: x.get("/index.php") for x in new])
    check(sql("SELECT userid, text FROM v4_wire WHERE kind = 'arrival'") == [["4", "is new in town"]], "a new player's first page puts them on the Wire, once")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8791))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        setting("engine_happening", "'off'")
        setting("engine_city_due", "UNIX_TIMESTAMP() + 9999")
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'bosses_1', 1 FROM users")       # the first one's medal pays too: had already, so the sums below are the page's own
        wanted(srv, s)
        happenings(s)
        wire(srv, s)
    print(f"\n{failed} FAILED" if failed else "\nAll passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
