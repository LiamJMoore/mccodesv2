#!/usr/bin/env python3
"""Cabs: the rules (cabs_engine.php), then rides and shifts through the page, reloaded, forged, and pressed in several browsers at once."""
import gzip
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
WHO = ("player1", "playerpass1")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


r = subprocess.run(["php", "tests/v4/cabs_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "cabs done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too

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



CLEAN = """DELETE FROM v4_cabs; DELETE FROM v4_cab_known; UPDATE users SET energy = 100, maxenergy = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, money = 1000000, location = 1, level = 20 WHERE userid = 2"""


def seq():
    return num("SELECT seq FROM v4_cabs WHERE userid = 2")


def held(what="ride"):
    r = sql(f"SELECT HEX({what}) FROM v4_cabs WHERE userid = 2")
    return json.loads(bytes.fromhex(r[0][0])) if r and r[0][0] else {}


def money():
    return num("SELECT money FROM users WHERE userid = 2")


def verf(page):
    return re.search(r"name='verf' value='([^']+)'", page).group(1)


def post(s, form, page=None):
    return s.get("/taxi.php?do=" + form["do"], {**form, "verf": verf(page or s.get("/taxi.php")[2])})[2]


def scene(page):
    """What there is to answer, without the picture and the tokens."""
    return re.findall(r"<section class='happens'>.*?</section>|name='way' value='\w+'.*?</button>", page, re.S)


def ride(s, pay="a", first="a", to=None):
    """One whole ride with whoever is first on the rank."""
    page = s.get("/taxi.php?do=rank")[2]
    who = re.search(r"name='who' value='(\w+)'", page).group(1)
    to = to or re.search(r"name='to' value='(\w+)' checked", page).group(1)
    page = post(s, {"do": "hail", "who": who, "to": to, "seq": seq()}, page)
    for step, way in enumerate((first, first, pay)):
        page = post(s, {"do": "say", "seq": seq(), "step": step, "way": way}, page)
    return who, to, page


with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    for q in CLEAN.split("; "):
        sql(q)
    page = s.get("/taxi.php")[2]
    who = re.findall(r"name='who' value='(\w+)'", page)
    places = re.findall(r"name='to' value='(\w+)'", page)
    check(len(who) == 3 and len(places) == 9 and "You are here" in page and "Take the keys" in page, "three cabs, nine districts, and the keys to one", (who, places))
    s.get("/taxi.php?do=hail", {"do": "hail", "who": who[0], "to": "docks", "seq": 0, "verf": "nope"})
    check(money() == 1000000 and num("SELECT COUNT(*) FROM v4_cab_known") == 0, "a forged form hails nothing")
    for form, what in (({"who": "nobody", "to": "docks"}, "somebody who is not there"), ({"who": who[0], "to": "square"}, "where you are"), ({"who": who[0], "to": "moon"}, "nowhere"), ({"who": who[0], "to": "docks", "seq": 9}, "an old page")):
        post(s, {"do": "hail", "seq": 0, **form})
        check(money() == 1000000 and not held(), "no ride: " + what)
    sql("UPDATE users SET money = 1 WHERE userid = 2")
    check("have not got that on you" in post(s, {"do": "hail", "who": who[0], "to": "docks", "seq": 0}) and money() == 1, "no money, no ride")
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")

    out = together(srv, "/taxi.php", {"do": "hail", "who": who[0], "to": "docks", "seq": 0})
    r = held()
    fare = r.get("fare", 0)
    check(fare > 0 and money() == 1000000 - fare and num("SELECT rides FROM v4_cabs WHERE userid = 2") == 1 and num("SELECT rides FROM v4_cab_known WHERE userid = 2") == 1, "one cab hailed from four browsers is one cab, and one fare", (fare, money()))
    a, b = s.get("/taxi.php")[2], s.get("/taxi.php?do=rank")[2]
    check(scene(a) == scene(b) and len(scene(a)) == 5 and held() == r, "looking again changes nothing", len(scene(a)))
    check("name='who'" not in a and "Get in" not in b, "nobody gets into a second cab from the first")
    together(srv, "/taxi.php", {"do": "say", "seq": seq(), "step": 0, "way": "a"})
    r = held()
    check(r["step"] == 1 and len(r["log"]) == 1, "one answer from four browsers is one answer", r)
    post(s, {"do": "say", "seq": seq(), "step": 2, "way": "a"})
    post(s, {"do": "say", "seq": seq(), "step": 1, "way": "z"})
    check(held() == r, "no jumping ahead, and nothing that was not offered")
    liked = num("SELECT liking FROM v4_cab_known WHERE userid = 2")
    check(liked == r["log"][0]["liked"] and s.get("/taxi.php")[2].count("name='way'") >= 2, "and the driver remembers it", liked)
    post(s, {"do": "say", "seq": seq(), "step": 1, "way": "a"})
    had = money()
    together(srv, "/taxi.php", {"do": "say", "seq": seq(), "step": 2, "way": "a"})
    r = held()
    check(money() == had + r["log"][2]["gains"]["money"] and money() < had and num("SELECT tips FROM v4_cabs WHERE userid = 2") == (1 if "tip" in r["over"] else 0), "paid once, and told once at most", r)
    page = s.get("/taxi.php")[2]
    check("cab-doors" in page and "port.php" in page and sql("SELECT place FROM v4_cabs WHERE userid = 2")[0][0] == "docks", "the ride ends at the doors of the Docks")

    # everything a day can hold: friends all round, generous every time
    tips, kinds = 0, []
    for _ in range(9):
        sql("UPDATE v4_cab_known SET liking = 100")
        if num("SELECT rides FROM v4_cabs WHERE userid = 2") >= 6:
            break
        ride(s, to="docks" if sql("SELECT place FROM v4_cabs WHERE userid = 2")[0][0] != "docks" else "market")
        o = held().get("over", {})
        if "tip" in o:
            kinds.append(o["tip"]["kind"])
            tips += 1
    d = sql("SELECT rides, tips, jobs, gifts, cools FROM v4_cabs WHERE userid = 2")[0]
    d = [int(x) for x in d]
    check(d[0] == 6 and d[1] <= 3 and d[2] <= 1 and d[3] <= 1 and d[4] <= 1 and len(kinds) == len(set(kinds)), "six rides, three tips, one favour each way: that is a day", (d, kinds))
    before = money()
    page = s.get("/taxi.php?do=rank")[2]
    check("enough for" in page, "and the page says so")
    post(s, {"do": "hail", "who": who[0], "to": "yard", "seq": seq()}, page)
    check(money() == before, "a seventh is refused")
    sql("UPDATE v4_cabs SET day = '2026-01-01' WHERE userid = 2")
    check("<b>6</b> rides" in s.get("/taxi.php?do=rank")[2], "tomorrow is another day")

    # a story: a part a day, in order, and half fare at the end of it
    sql("DELETE FROM v4_cabs")
    sql("DELETE FROM v4_cab_known")
    sql(f"INSERT INTO v4_cab_known (userid, driver, rides, liking, last) VALUES (2, '{who[0]}', 4, 100, UNIX_TIMESTAMP())")
    parts = []
    for n in range(6):
        sql("UPDATE v4_cab_known SET part_day = '', liking = 100")
        sql("UPDATE v4_cabs SET day = '2026-01-01'")
        page = s.get("/taxi.php?do=rank")[2]
        if who[0] not in re.findall(r"name='who' value='(\w+)'", page):
            break                                                           # the rank changed while we were at it
        to = re.search(r"name='to' value='(\w+)' checked", page).group(1)
        page = post(s, {"do": "hail", "who": who[0], "to": to, "seq": seq()}, page)
        page = post(s, {"do": "say", "seq": seq(), "step": 0, "way": "c"}, page)
        parts.append(re.search(r"part (\d) of 6", page))
        page = post(s, {"do": "say", "seq": seq(), "step": 1, "way": "b"}, page)
        post(s, {"do": "say", "seq": seq(), "step": 2, "way": "b"}, page)
    k = sql("SELECT part, picks FROM v4_cab_known")[0]
    if len(parts) == 6:
        check([int(p.group(1)) if p else 0 for p in parts] == [1, 2, 3, 4, 5, 6] and k[1] == "bbbbbb" and "Half fare" in s.get("/taxi.php?do=rank")[2], "a story is told in six parts, in order, and ends in half fare", (k, parts))

    # a good turn is a bonus like any other, and runs out
    boon = subprocess.run(["php", "tests/v4/cabs_boon.php"], cwd=ROOT, capture_output=True, text=True)
    check("boon done" in boon.stdout, "a good turn counts, and runs out", boon.stdout + boon.stderr)

    # another city, a cell, a ward
    sql("DELETE FROM v4_cabs")
    page = s.get("/taxi.php")[2]
    on = re.search(r"name='who' value='(\w+)'", page).group(1)
    page = post(s, {"do": "hail", "who": on, "to": "docks", "seq": 0}, page)
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    check("Where to?" in s.get("/taxi.php")[2], "a cab does not follow you to another city")
    sql("UPDATE users SET location = 1, jail = 5 WHERE userid = 2")
    before = held()
    s.get("/taxi.php?do=say", {"do": "say", "seq": seq(), "step": 0, "way": "a", "verf": verf(page)})
    check("name='way'" not in s.get("/taxi.php")[2] and held() == before, "nobody rides about in a cell")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")

    # a shift
    for q in CLEAN.split("; "):
        sql(q)
    together(srv, "/taxi.php", {"do": "keys", "seq": 0})
    check(num("SELECT energy FROM users WHERE userid = 2") == 90 and num("SELECT shifts FROM v4_cabs WHERE userid = 2") == 1 and held("shift")["stage"] == "kerb", "the keys taken from four browsers are taken once", sql("SELECT energy FROM users WHERE userid = 2"))
    a, was = s.get("/taxi.php")[2], held("shift")
    check(scene(a) == scene(s.get("/taxi.php")[2]) and held("shift") == was, "the same person is at the kerb however often you look")
    # the taxi page itself, without the menu around it: there is a pawnBROKEr in that
    taxi = a.split('<main', 1)[1].split('</main>', 1)[0]
    taxi = taxi[re.search(r"<h3\b", taxi).start():]
    hidden = re.sub(r"<svg.*?</svg>", "", taxi, flags=re.S)
    told = re.findall(r".{0,60}(?:broke|queue).{0,40}", hidden)
    check("At the wheel" in hidden, "the taxi page is what is looked at", hidden[:200])
    check(not told, "whether they can pay is not in the page", told)
    page = post(s, {"do": "hail", "who": who[0], "to": "docks", "seq": seq()}, a)
    check(not held(), "nobody is driven while driving")
    for n in range(80):
        t = held("shift")
        if "over" in t:
            break
        if n == 0:
            together(srv, "/taxi.php", {"do": "drive", "seq": seq(), "step": 0, "way": "a"})
            check(len(held("shift")["log"]) == 1, "one turn of the wheel from four browsers is one", len(held("shift")["log"]))
            continue
        page = post(s, {"do": "drive", "seq": seq(), "step": len(t["log"]), "way": "a"})
    t = held("shift")
    check("over" in t and money() == 1000000 + t["take"] and t["take"] > 0, "a shift comes to an end, and what was in the tin is in your pocket", (t.get("take"), money()))
    slip = s.get("/taxi.php")[2]
    check("End of shift" in slip and "In your pocket" in slip, "with a slip")
    s.get("/taxi.php?do=drive", {"do": "drive", "seq": seq(), "step": len(t["log"]), "way": "a", "verf": verf(slip)})
    s.get("/taxi.php?do=in", {"do": "drive", "seq": seq(), "step": len(t["log"]) - 1, "way": "keys", "verf": verf(s.get("/taxi.php")[2])})
    check(money() == 1000000 + t["take"], "nobody is paid for it again")
    post(s, {"do": "keys", "seq": seq()})
    # money in the tin when the last keys are handed in by four browsers
    sh = held("shift")
    sh["take"] = 500
    sql("UPDATE v4_cabs SET shift = UNHEX('" + json.dumps(sh).encode().hex() + "') WHERE userid = 2")
    had = money()
    together(srv, "/taxi.php", {"do": "drive", "seq": seq(), "step": len(sh["log"]), "way": "keys"})
    check(money() == had + 500, "keys handed in from four browsers are paid for once", money() - had)
    had = num("SELECT energy FROM users WHERE userid = 2")
    page = post(s, {"do": "keys", "seq": seq()})
    check(num("SELECT energy FROM users WHERE userid = 2") == had and num("SELECT shifts FROM v4_cabs WHERE userid = 2") == 2 and "No more today" in page, "two shifts are a day")

    # every page of it, looked at by the owner, who is told how many queries it took
    o = Session(srv.base)
    o.login("admin", "adminpass1")
    sql("UPDATE users SET energy = 100, maxenergy = 100, money = 1000000, jail = 0, hospital = 0 WHERE userid = 1")
    most, big, broken = 0, 0, []

    def look(body):
        global most, big
        most = max(most, int((re.search(r"(\d+) queries", body) or [0, 999])[1]))
        big = max(big, len(gzip.compress(body.encode("latin-1"), 6)))
        if "Warning" in body or "LMCodes fault" in body:
            broken.append(body[:300])

    def n1():
        return num("SELECT seq FROM v4_cabs WHERE userid = 1")
    page = o.get("/taxi.php")[2]
    look(page)
    on = re.search(r"name='who' value='(\w+)'", page).group(1)
    page = post(o, {"do": "hail", "who": on, "to": "fields", "seq": 0}, page)
    for step in range(3):
        look(o.get("/taxi.php")[2])
        page = post(o, {"do": "say", "seq": n1(), "step": step, "way": "a"}, page)
    look(o.get("/taxi.php")[2])
    page = post(o, {"do": "keys", "seq": n1()}, o.get("/taxi.php?do=rank")[2])
    for n in range(4):
        look(o.get("/taxi.php")[2])
        page = post(o, {"do": "drive", "seq": n1(), "step": n, "way": "a"}, page)
    look(o.get("/taxi.php")[2])
    check(most <= 24, "no page of it asks the database more than 24 things", most)
    check(big <= 24000, "or weighs more than 24000 bytes", big)
    check(broken == [], "and nothing is wrong with any of them", broken)

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
