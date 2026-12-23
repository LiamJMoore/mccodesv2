#!/usr/bin/env python3
"""The Big Blackout: its sums, how it is planned, a night from the day before to the morning after, and two hundred people at one bell.

    MCC_TEST_PORT=8853 python3 tests/v4/blackout.py        (wipes the blackouts of the game it is run in)
"""
import concurrent.futures as cf
import json
import os
import re
import subprocess
import sys
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "8853"))
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE|Something broke)"
TABLES = ["v4_blackouts", "v4_blackout_bells", "v4_blackout_tally", "v4_blackout_moves", "v4_blackout_people", "v4_blackout_gangs"]
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def php(*a):
    r = subprocess.run(["php", "tests/v4/blackout_engine.php", *map(str, a)], cwd=ROOT, capture_output=True, text=True, errors="replace")
    return r.stdout.strip() or r.stderr


def inside(*a):
    out = php(*a)
    try:
        for ok, what, detail in json.loads(out):
            check(ok, what, detail)
    except ValueError:
        check(False, f"the {a[0]} ran", out)


def together(jobs):
    with cf.ThreadPoolExecutor(len(jobs)) as pool:
        return list(pool.map(lambda j: j(), jobs))


def token(page, name):
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        if re.search(rf"name='{name}'", form):
            return re.search(r"name='verf' value='([^']+)'", form).group(1)
    return ""


def said(page):
    m = re.search(r"data-outcome='(\w+)' role='status'><h4>(.*?)</h4>(.*?)</section>", page, re.S)
    return (m.group(1), re.sub("<[^>]+>", " ", m.group(2) + " " + m.group(3))) if m else ("", "")


def press(s, night, name, post, bell=0, page=None):
    page = page or s.get("/blackout.php?next=1")[2]
    return s.get("/blackout.php", {"verf": token(page, name), "id": night, "bell": bell, **post})[2]


def wipe():
    for t in TABLES:
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM v4_keepsakes WHERE kind LIKE 'bo%'")
    sql("DELETE FROM v4_wire WHERE kind = 'event'")
    for k in ("engine_blackout", "engine_blackout_next", "engine_blackout_left"):
        php("set", k, "")
    sql("UPDATE settings SET conf_value = UNIX_TIMESTAMP() + 864000 WHERE conf_name = 'engine_blackout_due'")


with Server(PORT) as game:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    us = [Session(game.base) for _ in range(3)]
    for i, s in enumerate(us):
        s.login(f"player{i + 1}", f"playerpass{i + 1}")
        s.get("/index.php")
    a, b, c = us
    sql("UPDATE settings SET conf_value = 'off' WHERE conf_name = 'engine_happening'")
    check("The power is steady" in a.get("/blackout.php")[2], "with the happenings off the page says so")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_happening'")
    wipe()
    inside("rules")
    inside("plan")
    wipe()
    page = a.get("/blackout.php")[2]
    check("The lights are on" in page and not re.search(BAD, page), "before there has ever been one the page has something to say")

    # ---- the day before
    sql("UPDATE users SET energy = maxenergy, brave = maxbrave, hp = maxhp, hospital = 0, jail = 0, money = 100000")
    night = int(php("tell", 3000))
    page = a.get("/blackout.php")[2]
    check("The power goes" in page and "It goes again on" in page and not re.search(BAD, page), "the day before: a countdown, and when the other one is", re.findall(BAD, page))
    page = press(a, night, "ready", {"ready": "name", "side": 0, "place": 3}, page=page)
    check(said(page)[0] == "win" and one(f"SELECT CONCAT(side, post, oil) FROM v4_blackout_people WHERE night = {night} AND userid = 2") == "031", "a name is put down for a side and a place", said(page))
    was = num("SELECT money FROM users WHERE userid = 2")
    press(a, night, "ready", {"ready": "oil"}, page=page)
    page = press(a, night, "ready", {"ready": "oil"})
    check(num("SELECT oil FROM v4_blackout_people WHERE userid = 2") == 2 and num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'blackout.php' AND delta < 0") == 1 and num("SELECT money FROM users WHERE userid = 2") < was, "one can of oil each, and it is paid for once", said(page))
    page = press(b, night, "ready", {"ready": "gang", "side": 1, "place": 3})
    check(said(page)[0] == "info", "nobody without a gang makes a plan for one", said(page))
    sql("DELETE FROM gangs WHERE gangNAME = 'Test Wicks'")
    sql("INSERT INTO gangs (gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ('Test Wicks', '', 100, 2, 2, 5, '')")
    gang = num("SELECT MAX(gangID) FROM gangs")
    sql(f"UPDATE users SET gang = {gang}, daysingang = 1 WHERE userid IN (2, 4)")
    page = press(a, night, "ready", {"ready": "gang", "side": 0, "place": 3})
    check(said(page)[0] == "win" and num(f"SELECT COUNT(*) FROM gangevents WHERE gevGANG = {gang}") >= 1, "the head of a gang says where it will be, and it is in the gang's log", said(page))
    page = press(c, night, "ready", {"ready": "gang", "side": 1, "place": 1}, page=page)
    check(num(f"SELECT side FROM v4_blackout_gangs WHERE gang = {gang}") == 0, "a member does not")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_blackout_due'")

    # ---- it goes dark, with nobody looking for the first five bells
    php("at", night, 6)
    page = a.get("/blackout.php")[2]
    check(f"data-bell='{night}.6'" in page and num(f"SELECT COUNT(*) FROM v4_blackout_bells WHERE night = {night}") == 6 and not re.search(BAD, page), "the first to look finds every bell since rung", re.findall(BAD, page))
    check(num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'It has gone dark%'") == 1, "and the wire says once that it has begun")
    check(page.count("class='bo-door'") == 9 and "disabled" not in page.split("class='bo-door'")[4], "nine districts, and something to do in each")
    asked = lambda page: int((re.search(r"(\d+) queries", page) or [0, 0])[1])
    check(0 < asked(a.get("/blackout.php")[2]) <= 24, "in no more than 24 queries")
    check("Whose side are you on" in b.get("/blackout.php")[2], "whoever has not said is asked for a side")
    press(b, night, "join", {"join": 1})
    check(num(f"SELECT side FROM v4_blackout_people WHERE night = {night} AND userid = 3") == 1, "and takes one")

    # ---- a turn, once, however often it is pressed
    before = sql("SELECT energy, exp FROM users WHERE userid = 2")[0]
    page = a.get("/blackout.php")[2]
    out = together([lambda: said(press(a, night, "go", {"go": "3.careful", "oil": 1}, 6, page)) for _ in range(6)])
    check(sum(1 for o in out if o[0] == "win") == 1 and num(f"SELECT COUNT(*) FROM v4_blackout_moves WHERE night = {night}") == 1, "six presses at once are one turn", out)
    after = sql("SELECT energy, exp FROM users WHERE userid = 2")[0]
    check(int(after[0]) == int(before[0]) - 1 and float(after[1]) > float(before[1]), "one lot of energy, and something learned", (before, after))
    check(one(f"SELECT CONCAT(n, ':', power) FROM v4_blackout_tally WHERE night = {night}") in ("1:12", "1:14") and num(f"SELECT oil FROM v4_blackout_people WHERE night = {night} AND userid = 2") == 1, "and one can of oil, which made it half as much again", sql(f"SELECT * FROM v4_blackout_tally WHERE night = {night}"))
    live = json.loads(b.get("/blackout.php?live=1")[2])
    check(live["bell"] == f"{night}.6" and live["hands"][3] == "1 and 0" and live["out"] == 1, "everybody else can see that somebody is there", live)
    check(said(press(b, night, "go", {"go": "3.careful"}, 5))[0] == "info", "a bell that has gone is gone")
    check(said(press(b, night, "go", {"go": "3.water"}, 6))[0] == "info", "there is no fire to fight where there is none")
    sql("UPDATE users SET jail = 5 WHERE userid = 3")
    page = b.get("/blackout.php")[2]
    x = said(press(b, night, "go", {"go": "3.careful"}, 6, page))
    y = said(press(b, night, "go", {"go": "7.guard"}, 6))
    check(x[0] == "info" and y[0] == "win", "from a cell you can guard the Square, and nothing else", (x, y))
    sql("UPDATE users SET jail = 0 WHERE userid = 3")

    # ---- two hundred at one bell
    php("at", night, 8)
    a.get("/blackout.php")
    first, last = json.loads(php("crowd", 200, night))
    php("at", night, 8)
    jobs = 20
    each = 200 // jobs
    start = time.time()
    got = [json.loads(x) for x in together([lambda i=i: php("turns", first + i * each, first + i * each + each - 1, night, 8) for i in range(jobs)])]
    took = time.time() - start
    ms = sorted(m for g in got for m in g["ms"])
    done = sum(g["ok"] for g in got)
    check(done == 200, "two hundred people take a turn at one bell, twenty at any moment, and none is turned away", [g["no"] for g in got if g["no"]][:3])
    print(f"      {took:.1f}s in all; a turn took {ms[len(ms) // 2]} ms in the middle, {ms[int(len(ms) * .95)]} at the 95th in a hundred, {ms[-1]} at the worst")
    check(one(f"SELECT CONCAT(SUM(n), ':', SUM(power)) FROM v4_blackout_tally WHERE night = {night} AND bell = 8") == one(f"SELECT CONCAT(COUNT(*), ':', SUM(power)) FROM v4_blackout_moves WHERE night = {night} AND bell = 8"), "and the counters say exactly what the turns do")
    php("at", night, 9)
    rung = together([lambda: json.loads(php("settle", night)) for _ in range(12)])
    check(all(r[0] == 8 for r in rung) and num(f"SELECT COUNT(*) FROM v4_blackout_bells WHERE night = {night}") == 9, "twelve pages at the bell ring it once, and all of them see it rung", rung)
    print(f"      ringing it, and waiting for it to be rung, took {max(r[2] for r in rung)} ms at the worst")
    page = a.get("/blackout.php")[2]
    check(re.search(r"crowd\d+", page) and not re.search(BAD, page), "the news names some of them")

    # ---- changing sides
    php("at", night, 20)
    page = press(b, night, "cross", {"cross": 1})
    check(num(f"SELECT side FROM v4_blackout_people WHERE night = {night} AND userid = 3") == 0 and "name='cross'" not in page, "you may change sides", said(page))
    page = press(b, night, "cross", {"cross": 1})
    check(num(f"SELECT side FROM v4_blackout_people WHERE night = {night} AND userid = 3") == 0, "once")
    s = json.loads(one(f"SELECT data FROM v4_blackout_bells WHERE night = {night} AND bell = 19").replace("\\\\", "\\"))
    check(s["m"] in ("march", "surge", "sale", "fire"), "the first act has turned into something", s["m"])

    # ---- a fire, and nothing left to fight it with
    kept = one(f"SELECT data FROM v4_blackout_bells WHERE night = {night} AND bell = 19").replace("\\\\", "\\")
    php("fire", night, 19)
    sql("UPDATE users SET energy = 0, brave = 0 WHERE userid = 2")
    page = a.get("/blackout.php")[2]
    at = re.search(r"name='at' id='bo\d' value='(\d)' checked", page)
    x = said(press(a, night, "go", {"go": "8.careful", "at": 8}, 20, page))
    y = said(press(a, night, "go", {"go": "0.look", "at": at.group(1) if at else ""}, 20))
    check(at and at.group(1) == "8" and x[0] == "info" and y[0] == "win", "oil can be looked for as the page stands, whatever is burning", (at and at.group(1), x, y))
    sql(f"UPDATE v4_blackout_people SET last = 0 WHERE night = {night} AND userid = 2; DELETE FROM v4_blackout_moves WHERE night = {night} AND bell = 20 AND userid = 2")
    y = said(press(a, night, "go", {"go": "0.look", "at": 5}, 20))
    check(y[0] == "win", "nor does it matter what has burnt down", y)
    sql(f"UPDATE v4_blackout_people SET turns = 1, last = 6 WHERE night = {night} AND userid = 2; DELETE FROM v4_blackout_moves WHERE night = {night} AND bell = 20; DELETE FROM v4_blackout_tally WHERE night = {night} AND bell = 20; UPDATE users SET energy = maxenergy, brave = maxbrave WHERE userid = 2")
    sql(f"UPDATE v4_blackout_bells SET data = '{kept}' WHERE night = {night} AND bell = 19")

    # ---- enough turns for a keepsake, and the end, with nobody there
    sql(f"UPDATE v4_blackout_people SET turns = 16, places = '0,0,0,16,0,0,0,0,0' WHERE night = {night} AND userid = 2")
    sql(f"UPDATE v4_blackout_people SET turns = 4 WHERE night = {night} AND userid = 3")
    php("at", night, 60)
    money = {i: num(f"SELECT money FROM users WHERE userid = {i}") for i in (2, 3, first, first + 1)}
    page = c.get("/index.php")[2]
    for _ in range(40):
        if one(f"SELECT state FROM v4_blackouts WHERE id = {night}") == "over":
            break
        time.sleep(.1)
    check(one(f"SELECT state FROM v4_blackouts WHERE id = {night}") == "over" and num(f"SELECT COUNT(*) FROM v4_blackout_bells WHERE night = {night}") == 49, "two hours in which nobody looks are made up by the next page anywhere")
    together([lambda: php("pay", night) for _ in range(6)])
    check(num(f"SELECT COUNT(*) FROM v4_blackout_people WHERE night = {night} AND paid = 0") == 0 and num(f"SELECT COUNT(*) FROM v3_ledger WHERE page = 'blackout.php' AND delta > 0 AND wallet = 'money' AND userid = 2") == 1, "six at once pay everybody, once")
    got = {i: num(f"SELECT money FROM users WHERE userid = {i}") - money[i] for i in money}
    check(got[2] > got[3] > 0 and got[first] > 0 and got[first + 1] > got[first] and num(f"SELECT gold FROM v4_blackout_people WHERE night = {night} AND userid = 2") == 2, "for turns taken, at the level of whoever took them", got)
    check(num("SELECT COUNT(*) FROM v4_keepsakes WHERE kind LIKE 'bo%'") == 2, "three turns or more get a keepsake, and one does not")
    page = a.get("/blackout.php")[2]
    check("Who was out" in page and "A brass burner" in page and "Your share was" in page and not re.search(BAD, page) and "[[p:" not in page and "[[g:" not in page, "the morning after there is a story, with names", re.findall(BAD, page))
    check(0 < asked(page) <= 24, "and sixty of them take no more questions than one", asked(page))
    check("A brass burner" in a.get("/viewuser.php?u=2")[2], "and the keepsake is on the profile")
    sql("INSERT INTO v3_perks (userid, perk, value, bought) VALUES (2, 'unnamed', '1', UNIX_TIMESTAMP())") if num("SELECT COUNT(*) FROM v3_perks WHERE userid = 2 AND perk = 'unnamed'") == 0 else None
    check(">player1<" not in re.search(r"<div class='bo-lower'>.*?</section></div>", b.get(f"/blackout.php?night={night}")[2], re.S).group(0), "whoever asked not to be named is not")
    sql("DELETE FROM v3_perks WHERE userid = 2 AND perk = 'unnamed'")
    left, points = json.loads(php("bonus"))
    check(left["id"] == night and points > 0, "it leaves something behind for a week", left)
    check(num(f"SELECT COUNT(*) FROM gangevents WHERE gevGANG = {gang} AND gevTEXT LIKE '%blackout.php?night={night}%'") == 1, "and the gang reads how its plan went")

    # ---- the second night counts towards the same share
    second = num("SELECT MAX(id) FROM v4_blackouts")
    php("at", second, 2)
    press(a, second, "join", {"join": 0})
    press(a, second, "go", {"go": "0.look"}, 2)
    check(one(f"SELECT CONCAT(`before`, ':', turns, ':', exp) FROM v4_blackout_people WHERE night = {second} AND userid = 2") == "16:1:0", "a whole share is a whole share, over both nights", sql(f"SELECT * FROM v4_blackout_people WHERE night = {second}"))

    # ---- the switchboard
    boss = Session(game.base)
    boss.login("admin", "adminpass1")
    page = boss.get("/staff.php")[2]
    check("The Big Blackout" in page, "it is on the switchboard")
    pull = lambda lever, **more: boss.get("/staff.php", {"verf": token(boss.get("/staff.php")[2], "lever"), "lever": lever, **more})[2]
    pull("night:call=off")
    check(one(f"SELECT state FROM v4_blackouts WHERE id = {second}") == "on", "stopping one is asked about first")
    pull("night:call=off", sure=1)
    check(one(f"SELECT state FROM v4_blackouts WHERE id = {second}") == "over" and num(f"SELECT COUNT(*) FROM v4_blackout_people WHERE night = {second} AND turns > 0") == 1, "then it ends as it stands")
    pull("night:call=on", hours=3)
    at = num("SELECT starts FROM v4_blackouts WHERE state = 'told'")
    check(abs(at - time.time() - 10800) < 30, "one can be called", at)
    pull("night:move=on", hours=12)
    at = num("SELECT starts FROM v4_blackouts WHERE state = 'told'")
    check(abs(at - time.time() - 43200) < 30, "and moved", at)
    says = lambda: [p for p in ("index.php", "gym.php", "phone.php") if re.search(r"href='blackout\.php'>(The power|Get ready|Go out)", a.get("/" + p)[2])]
    pull("night:move=on", hours=1)
    told = num("SELECT MAX(id) FROM v4_blackouts")
    before = says()
    pull("page:blackout=off")
    check(before == ["index.php", "gym.php", "phone.php"] and says() == [] and a.get("/blackout.php")[0] == 503, "shut on the switchboard, no page speaks of it", (before, says()))
    pull("night:move=on", hours=12)
    check(num(f"SELECT starts FROM v4_blackouts WHERE id = {told}") < time.time() + 7200, "and none is moved or called while it is")
    inside("shut", told)
    pull("page:blackout=on")
    pull("night:call=on", hours=12)
    check(says() == ["index.php", "gym.php", "phone.php"], "opened again, they do", says())
    pull("night:auto=off")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_blackout_auto'") == "0", "and kept from coming by itself")
    pull("night:auto=on")
    check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Switchboard: %Blackout%'") >= 4, "all of it is in the staff log")

    # ---- weights
    import gzip
    php("set", "engine_blackout_due", 0)
    for f in ("css/page/blackout.css", "js/page/blackout.js"):
        check(len(gzip.compress(open(os.path.join(ROOT, f), "rb").read())) <= 9000, f"{f} is light")
    third = num("SELECT MAX(id) FROM v4_blackouts")
    php("at", third, 40)
    press(a, third, "join", {"join": 1})
    page = a.get("/blackout.php")[2]
    size = len(gzip.compress(page.encode("latin-1", "replace")))
    check(size <= 24000, f"and so is the page, {size} bytes", size)

print("\nblackout:", "all good" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
