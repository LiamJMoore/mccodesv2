#!/usr/bin/env python3
"""Your house: the vault and the locks cost what they say, a break-in takes no more than it may, every button counts once, and the owner can answer."""
import json
import os
import re
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PORT = int(os.environ.get("MCC_TEST_PORT", "8193"))


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def text(page):
    m = re.search(r"<div class=\"page\">(.*)</main>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(1) if m else page))


def tone(page):
    m = re.search(r"data-outcome='(\w+)'", page)
    return m.group(1) if m else ""


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


def act(s, path, **post):
    return s.form(path, post, token_from=path)[0][2]


def together(jobs):
    """each job is its own browser: the same player signed in again, so that nothing but the database decides who was first"""
    again = []
    for s, p, post in jobs:
        t = Session(s.base)
        t.login(*s.who)
        again.append((t, p, post))
    jobs = again
    ready = [(s, p, dict(post, verf=token(s, p))) for s, p, post in jobs]
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p, post):
        gate.wait()
        out[i] = s.get(p, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def estate(uid):
    r = sql(f"SELECT vault, cash, locks, alarm, camera, dog, lights, panic, quiet_until FROM v4_estate WHERE userid = {uid}")
    return dict(zip(("vault", "cash", "locks", "alarm", "camera", "dog", "lights", "panic", "quiet"), map(int, r[0]))) if r else None


def job(uid):
    r = sql(f"SELECT id, owner, state, take, traces, scene FROM v4_breakins WHERE burglar = {uid} ORDER BY id DESC LIMIT 1")
    if not r:
        return None
    return {"id": int(r[0][0]), "owner": int(r[0][1]), "state": r[0][2], "take": int(r[0][3]), "traces": int(r[0][4]), "scene": json.loads(r[0][5].replace("\\\\", "\\"))}


def scene(uid, **change):
    """put a night where the check needs it"""
    j = job(uid)
    x = dict(j["scene"], **change)
    state = "case" if x["stage"] == "case" else "in"
    sql(f"UPDATE v4_breakins SET state = '{state}', ended = 0, scene = '{json.dumps(x).replace(chr(92), chr(92) * 2).replace(chr(39), chr(39) * 2)}' WHERE id = {j['id']}")
    return j["id"], x["step"]


def clear():
    sql("DELETE FROM v4_breakins")
    sql("UPDATE v4_estate SET quiet_until = 0")
    sql("UPDATE users SET jail = 0, hospital = 0, energy = maxenergy, laston = UNIX_TIMESTAMP(), location = 1, signedup = UNIX_TIMESTAMP() - 9000000 WHERE userid < 5")


V, G, B = "/house.php?at=vault", "/house.php?at=guard", "/breakin.php"
with Server(PORT) as srv:
    base = srv.base
    p1, p2, p3, admin = (Session(base) for _ in range(4))
    p1.who = ("player1", "playerpass1")
    p1.login(*p1.who)
    p2.who = ("player2", "playerpass2")
    p2.login(*p2.who)
    p3.who = ("player3", "playerpass3")
    p3.login(*p3.who)
    admin.who = ("admin", "adminpass1")
    admin.login(*admin.who)
    sql("DELETE FROM v3_spouses")
    sql("UPDATE users SET level = 30, money = 1000000, maxwill = 100, will = 100 WHERE userid IN (2, 3, 4)")
    clear()

    # ---- the vault
    page = p1.get("/house.php")[2]
    check(p1.get("/house.php")[0] == 200 and "Will bar 100" in page and page.count("es-tabs") == 1, "a new player's house is shown, with one way round it", text(page)[:300])
    check(all(p1.get(u)[0] == 200 for u in (V, G, "/estate.php", "/home.php", "/loft.php", B)), "every part of it opens")
    act(p1, V, do="vault", **{"from": 0})
    check(estate(2) is None or estate(2)["vault"] == 0, "no vault goes into a room over a pub")
    sql("UPDATE users SET maxwill = 850, will = 850 WHERE userid IN (2, 3)")
    before = money(2)
    out = together([(p1, V, {"do": "vault", "from": 0})] * 4)
    check(estate(2)["vault"] == 1 and before - money(2) == 60000, "four presses buy one vault, once", (estate(2), before - money(2)))
    act(p1, V, do="money", way="in", amount=999999999)
    check(estate(2)["cash"] == 0 or estate(2)["cash"] + money(2) == before - 60000, "a sum nobody has does not appear", (estate(2), money(2)))
    sql("UPDATE v4_estate SET cash = 0 WHERE userid = 2")
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    together([(p1, V, {"do": "money", "way": "in", "amount": 700000})] * 3)
    check(estate(2)["cash"] == 700000 and money(2) == 300000, "the same money goes in once, whoever pushes", (estate(2), money(2)))
    act(p1, V, do="money", way="in", amount=300001)
    check(estate(2)["cash"] <= 1000000 and estate(2)["cash"] + money(2) == 1000000, "it holds what it holds", (estate(2), money(2)))
    sql("UPDATE v4_estate SET cash = 700000 WHERE userid = 2")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    together([(p1, V, {"do": "money", "way": "out", "amount": 500000})] * 3)
    check(estate(2)["cash"] == 200000 and money(2) == 500000, "and comes out once", (estate(2), money(2)))
    sql("UPDATE users SET money = 5000000 WHERE userid = 2")
    act(p1, V, do="vault", **{"from": 1})
    check(estate(2)["vault"] == 2 and money(2) == 5000000 - 350000 + 30000 and estate(2)["cash"] == 200000, "the old one is taken in part exchange and the money moves across", (estate(2), money(2)))
    was = money(2)
    act(p1, G, do="install", what="locks", **{"from": 0})
    act(p1, G, do="install", what="locks", **{"from": 0})
    check(estate(2)["locks"] == 1 and was - money(2) == 8000, "a lock is fitted once, and an old button does not fit the next", (estate(2), was - money(2)))
    act(p1, G, do="install", what="panic", **{"from": 0})
    check(estate(2)["panic"] == 0, "a panic room needs a bigger house")
    check(tone(p1.get(V, {"do": "money", "way": "out", "amount": 1, "verf": "wrong"})[2]) != "win" and estate(2)["cash"] == 200000, "a forged form moves nothing")
    sql("UPDATE users SET maxwill = 100, will = 100 WHERE userid = 2")
    act(p1, V, do="money", way="in", amount=1000)
    stuck = estate(2)["cash"]
    act(p1, V, do="money", way="out", amount=1000)
    check(stuck == 200000 and estate(2)["cash"] == 199000, "in a smaller house it cannot be filled, and can always be emptied", (stuck, estate(2)))
    sql("UPDATE users SET maxwill = 850, will = 850 WHERE userid = 2")

    # ---- who can be broken into
    sql("REPLACE INTO v4_estate (userid, vault, cash) VALUES (3, 2, 4000000)")
    clear()
    fits = lambda: "player2" in text(p1.get(B)[2])
    check(fits(), "somebody with money in a vault is on the list", text(p1.get(B)[2])[:900])
    for what, change, back in (("below the level", "UPDATE users SET level = 11 WHERE userid = 3", "UPDATE users SET level = 30 WHERE userid = 3"),
                               ("a good deal lower than the burglar", "UPDATE users SET level = 60 WHERE userid = 2", "UPDATE users SET level = 30 WHERE userid = 2"),
                               ("new to the city", "UPDATE users SET signedup = UNIX_TIMESTAMP() - 86400 WHERE userid = 3", "UPDATE users SET signedup = 1 WHERE userid = 3"),
                               ("away", "UPDATE users SET laston = UNIX_TIMESTAMP() - 500000 WHERE userid = 3", "UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid = 3"),
                               ("in another city", "UPDATE users SET location = 2 WHERE userid = 3", "UPDATE users SET location = 1 WHERE userid = 3"),
                               ("with little in the vault", "UPDATE v4_estate SET cash = 20000 WHERE userid = 3", "UPDATE v4_estate SET cash = 4000000 WHERE userid = 3"),
                               ("broken into already this week", "UPDATE v4_estate SET quiet_until = UNIX_TIMESTAMP() + 1000 WHERE userid = 3", "UPDATE v4_estate SET quiet_until = 0 WHERE userid = 3")):
        sql(change)
        listed = fits()
        act(p1, B, do="start", owner=3)
        check(not listed and job(2) is None, f"nobody breaks in on a player who is {what}", (listed, job(2)))
        sql(back)
        sql("DELETE FROM v4_breakins")
    sql("INSERT INTO v3_spouses (userid, spouse, since) VALUES (2, 3, 1), (3, 2, 1)")
    act(p1, B, do="start", owner=3)
    check(job(2) is None, "or on their own spouse")
    sql("DELETE FROM v3_spouses")
    act(p1, B, do="start", owner=2)
    check(job(2) is None, "or on themselves")

    # ---- a night
    together([(p1, B, {"do": "start", "owner": 3}), (p3, B, {"do": "start", "owner": 3}), (p1, B, {"do": "start", "owner": 3})])
    check(num("SELECT COUNT(*) FROM v4_breakins") == 1, "one burglar at a time across the street", sql("SELECT burglar, owner, state FROM v4_breakins"))
    if job(2) is None:
        sql("DELETE FROM v4_breakins")
        act(p1, B, do="start", owner=3)
    page = p1.get(B)[2]
    check(page.count("<i>?</i>") == 4, "nothing is known until it has been looked at", page.count("<i>?</i>"))
    e0 = num("SELECT energy FROM users WHERE userid = 2")
    j = job(2)
    together([(p1, B, {"do": "look", "job": j["id"], "step": 0, "what": "street"})] * 4)
    check(job(2)["scene"]["step"] == 1 and num("SELECT energy FROM users WHERE userid = 2") < e0 and len(job(2)["scene"]["looked"]) == 1, "four presses at once are one look", job(2)["scene"]["step"])
    act(p1, B, do="look", job=j["id"], step=1, what="bell")
    act(p1, B, do="look", job=j["id"], step=2, what="paper")
    page = p1.get(B)[2]
    check(len(re.findall(r"<i>\d+%</i>", page)) == 4, "and then the odds are written on all four ways in")
    act(p1, B, do="vault", job=j["id"], step=3, what="turn")
    check(job(2)["scene"]["stage"] == "case", "the cellar cannot be reached from the street")
    # the shelves, with the house asleep
    purse, vault = money(2), estate(3)["cash"]
    i, step = scene(2, stage="vault", way="door", dial=2, mins=0, alert=0)
    for k in range(5):
        x = job(2)["scene"]
        if x["stage"] != "vault" or job(2)["state"] != "in":
            break
        act(p1, B, do="vault", job=i, step=x["step"], what="turn")
    j = job(2)
    day = 149400
    check(j["state"] == "hot" and j["take"] == vault - estate(3)["cash"], "what is taken is what is missing", (j["state"], j["take"], vault - estate(3)["cash"]))
    check(j["take"] <= vault * 6 // 100 and j["take"] <= day * 1.05, "no more than six percent, or a day", (j["take"], vault))
    check(money(2) == purse, "and it cannot be spent yet")
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%in your house%'") == 1, "the owner is told, once")
    check(num("SELECT quiet_until FROM v4_estate WHERE userid = 3") > time.time() + 4 * 86400, "nobody else comes for days")
    act(p1, B, do="fence", job=i)
    check(money(2) == purse, "nobody will change it today")
    act(p1, B, do="start", slot=0)
    check(job(2)["id"] == i, "one job a night")

    # ---- the morning after
    R = f"{B}?r={i}"
    sql(f"UPDATE v4_breakins SET traces = 30, asked = 0 WHERE id = {i}")
    check("player1" not in text(p2.get(R)[2]) and "Ask about it" in p2.get(R)[2], "with little to go on there is no name", text(p2.get(R)[2])[:500])
    check("no such night" in p3.get(R)[2] and "no such night" in p1.get(R)[2], "and only the owner is shown any of it")
    together([(p2, R, {"do": "ask", "which": 0})] * 3)
    t = job(2)["traces"]
    check(40 <= t <= 54, "a question is asked once", t)
    sql(f"UPDATE v4_breakins SET traces = 80 WHERE id = {i}")
    page = p2.get(R)[2]
    check("player1" in page and "attack.php?ID=2" in page and "bounties.php?target=2" in page, "with enough they have a name, and what to do about it")
    purse3 = money(3)
    act(p2, R, do="back")
    check(money(3) == purse3 and job(2)["state"] == "hot", "nobody hands it over for the asking")
    sql("INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES (3, 2, 'won', UNIX_TIMESTAMP() + 1, 0, '')")
    sql(f"UPDATE v4_breakins SET ended = UNIX_TIMESTAMP() - 86395 WHERE id = {i}")
    sql(f"UPDATE attacklogs SET time = UNIX_TIMESTAMP() WHERE attacker = 3 AND attacked = 2")
    a, b = money(2), money(3)
    together([(p2, R, {"do": "back"})] * 3 + [(p1, B, {"do": "fence", "job": i})] * 3)
    got2, got3 = money(2) - a, money(3) - b
    take = job(2)["take"]
    check((got2, got3) in ((0, take), (take * 80 // 100, 0)), "it goes back or it is changed, never both and never twice", (got2, got3, take))
    sql(f"UPDATE v4_breakins SET state = 'hot', ended = UNIX_TIMESTAMP() - 90000 WHERE id = {i}")
    a = money(2)
    together([(p1, B, {"do": "fence", "job": i})] * 4)
    check(money(2) - a == take * 80 // 100, "a day later it is changed, once, for four fifths", (money(2) - a, take))

    # ---- the city's own, and how it goes wrong
    clear()
    act(p1, B, do="start", slot=1)
    j = job(2)
    check(j and j["owner"] == 0, "the city has houses of its own")
    a = money(2)
    i, step = scene(2, stage="vault", dial=3, mins=5, alert=0)
    act(p1, B, do="vault", job=i, step=step, what="go")
    check(0 < money(2) - a <= day * 9 // 100 and money(2) - a == job(2)["take"], "which pay on the night, and not much", money(2) - a)
    seen = set()
    for k in range(60):
        sql("UPDATE users SET jail = 0 WHERE userid = 2")
        i, step = scene(2, stage="run", mins=0, end=None, **{"def": dict(j["scene"]["def"], lights=3, camera=3)})
        sql(f"UPDATE v4_breakins SET scene = JSON_REMOVE(scene, '$.end') WHERE id = {i}")
        act(p1, B, do="run", job=i, step=step, what="bag")
        seen.add(job(2)["state"])
        if seen >= {"jail", "seen"}:
            break
    check(seen == {"jail", "seen"}, "running ends in the street or in jail", seen)
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    clear()
    act(p1, B, do="start", owner=3)
    i, step = scene(2, stage="vault", dial=2, mins=2, alert=10, last=int(time.time()) - 4000)
    cash = estate(3)["cash"]
    p1.get(B)
    check(job(2)["state"] == "away" and estate(3)["cash"] == cash and num("SELECT quiet_until FROM v4_estate WHERE userid = 3") > time.time(), "a burglar who falls asleep goes home with nothing", job(2)["state"])
    clear()
    act(p1, B, do="start", owner=3)
    act(p1, B, do="vault", job=job(2)["id"], step=0, what="go")
    check(job(2)["state"] == "off" and num("SELECT quiet_until FROM v4_estate WHERE userid = 3") == 0 and num(f"SELECT COUNT(*) FROM v4_breakins WHERE owner = 3 AND state NOT IN ('off')") == 0, "walking on by is nothing at all")

    # ---- the great houses, dearer than an INT can say
    top = sql("SELECT hID, hPRICE, hWILL FROM houses ORDER BY hWILL DESC LIMIT 1")
    if not top or int(top[0][2]) < 5400:                         # the small city of the tests has none
        sql("INSERT INTO houses (hNAME, hPRICE, hWILL) VALUES ('Next Door to Old Man Harrow', 20000000000, 8500)")
        top = sql("SELECT hID, hPRICE, hWILL FROM houses ORDER BY hWILL DESC LIMIT 1")
    hid, price, will = map(int, top[0])
    sql("DELETE FROM v4_deeds WHERE owner = 2 OR tenant = 2")
    sql(f"UPDATE users SET level = 95, maxwill = 100, will = 100, money = {price - 1} WHERE userid = 2")
    act(p1, f"/estate.php?property={hid}", **{})
    check(price == 20000000000 and num("SELECT maxwill FROM users WHERE userid = 2") == 100, "a dollar short of twenty billion is short", (price, money(2)))
    rent = price * 120 // 10000
    act(p1, "/deeds.php?at=board", do="rent", deed=0, will=will, rent=rent, days=7, whole=0)
    check(num("SELECT maxwill FROM users WHERE userid = 2") == 100 and "Next Door to Old Man" not in text(p1.get("/deeds.php?at=board")[2]).split("From the city")[1], "the city does not let a great house, whatever is posted")
    sql(f"UPDATE users SET money = {price + 7} WHERE userid = 2")
    together([(p1, f"/estate.php?property={hid}", {})] * 3)
    check(num("SELECT maxwill FROM users WHERE userid = 2") == will and money(2) == 7, "it is bought once, for all of it", money(2))
    check(num(f"SELECT COUNT(*) FROM v4_power_log WHERE kind = 'mansion' AND who = 2 AND amount = {price}") == 1, "and the city hears about it, once")
    sql("REPLACE INTO v4_estate (userid, vault, cash) VALUES (2, 5, 1000)")
    sql("UPDATE users SET money = 20000000000 WHERE userid = 2")
    act(p1, V, do="vault", **{"from": 5})
    act(p1, V, do="vault", **{"from": 6})
    left = 20000000000 - (150000000 - 20000000) - (600000000 - 75000000)
    check(estate(2)["vault"] == 7 and money(2) == left, "a bullion room, then a mint, each with the old one in part exchange", (estate(2), money(2)))
    act(p1, V, do="money", way="in", amount=14999999000)
    check(estate(2)["cash"] == 15000000000, "which holds fifteen billion", estate(2))
    check("Fatal" not in p1.get("/house.php")[2] and "10 rooms" in text(admin.get("/estate.php")[2]), "ten rooms to fit out")
    spare = money(2)
    act(p1, "/estate.php?sellhouse", **{})
    check(money(2) == spare + price, "and it sells for what it cost", money(2) - spare)

    # ---- Blackfin Rock (engine/mods/Rock.php)
    sql("UPDATE users SET level = 95, maxwill = 100, will = 100, money = 200000000000, hp = maxhp, energy = maxenergy, hospital = 0, jail = 0, location = 1 WHERE userid = 2")
    act(p1, "/estate.php", rock="take")
    check(num("SELECT maxwill FROM users WHERE userid = 2") == 100 and "Blackfin" not in p1.get("/estate.php")[2] + p1.get("/deeds.php")[2] + p1.get("/deeds.php?at=bank")[2], "nobody else can have it, or hears that it can be had")
    sql("DELETE FROM v4_deeds WHERE owner = 1")
    sql("UPDATE users SET maxwill = 850, will = 850, money = 5, level = 90, hp = maxhp, hospital = 0, jail = 0, location = 1 WHERE userid = 1")
    check("$100,000,000,000" in admin.get("/estate.php")[2], "whoever it was built for is shown it")
    together([(admin, "/estate.php", {"rock": "take"})] * 3)
    check(num("SELECT maxwill FROM users WHERE userid = 1") == 12000 and num("SELECT rock FROM v4_harrow") == 1 and money(1) == 5, "the keys change hands, and no money does")
    check(num("SELECT COUNT(*) FROM v4_deeds WHERE owner = 1 AND will = 850") == 1 and num("SELECT COUNT(*) FROM houses WHERE hWILL = 12000") == 1, "the old house is kept, once")
    check(num("SELECT COUNT(*) FROM v4_power_log WHERE kind = 'mansion' AND who = 1") == 1 and num("SELECT COUNT(*) FROM v4_power_log WHERE kind = 'mansion' AND who = 1 AND text LIKE '%Harrow%'") == 0, "the city hears once, and hears nothing of Old Man Harrow")
    check("Nobody can touch you here" in admin.get("/estate.php")[2] and "Blackfin Rock" in p1.get("/viewuser.php?u=1")[2], "it is theirs, and their profile says so")
    act(admin, "/estate.php?sellhouse", **{})
    rid = num("SELECT hID FROM houses WHERE hWILL = 12000")
    sql("UPDATE users SET money = 200000000000 WHERE userid = 2")
    act(p1, f"/estate.php?property={rid}", **{})
    act(p1, "/deeds.php", do="buy", will=12000)
    act(p1, "/deeds.php?at=bank", do="borrow", will=12000)
    check(money(1) == 5 and money(2) == 200000000000 and num("SELECT maxwill FROM users WHERE userid = 1") == 12000 and num("SELECT COUNT(*) FROM v4_deeds WHERE will = 12000") == 0 and num("SELECT maxwill FROM users WHERE userid = 2") == 100, "it is neither sold nor bought, by anybody, in any way")
    check("Blackfin" not in p1.get("/estate.php")[2] + p1.get("/deeds.php")[2] + p1.get("/deeds.php?at=board")[2], "and still in nobody's window")
    sql("DELETE FROM v4_fights")
    face = text(p1.get("/attack.php?ID=1")[2])
    act(p1, "/attack.php?ID=1", do="start")
    check(num("SELECT COUNT(*) FROM v4_fights WHERE defender = 1") == 0 and re.search("Blackfin Rock|machine guns", face) is not None and num("SELECT energy = maxenergy FROM users WHERE userid = 2") == 1, "nobody can start on them, and it costs nothing to find out")
    act(p1, "/bounties.php", do="place", target="1", amount=1000000)
    check(num("SELECT COUNT(*) FROM v3_bounties WHERE target = 1") == 0 and money(2) == 200000000000, "or put a price on them")
    house = num("SELECT id FROM v4_deeds WHERE owner = 1 AND will = 850")
    act(admin, "/deeds.php", do="move", deed=house)
    check(num("SELECT maxwill FROM users WHERE userid = 1") == 850 and num("SELECT rock FROM v4_harrow") == 0 and num("SELECT COUNT(*) FROM v4_deeds WHERE owner = 1") == 0, "moving out gives the keys back, and leaves nothing to sell")
    act(admin, "/estate.php", rock="take")
    act(admin, "/estate.php", rock="leave")
    check(num("SELECT maxwill FROM users WHERE userid = 1") == 100 and num("SELECT rock FROM v4_harrow") == 0 and money(1) == 5, "so does giving them back")
    check("Blackfin Rock" not in text(p1.get("/attack.php?ID=1")[2]), "and then they can be touched again")

    # ---- it is counted
    sql("UPDATE users SET maxwill = 850 WHERE userid = 1")
    admin.get("/index.php")                                     # what is only asked once, on the first page of a day
    for u in ("/house.php", V, G, B, "/estate.php"):
        q = int((re.search(r"(\d+) queries", admin.get(u)[2]) or [0, 99])[1])
        check(q <= 24, f"{u} is drawn in two dozen queries or fewer", q)

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
