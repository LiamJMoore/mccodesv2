#!/usr/bin/env python3
"""Housebreaking: the rules (prowl_engine.php), then the pages, a night pressed through to the end, and the same presses from several browsers at once."""
import gzip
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


def key(page):
    return re.search(r"name='verf' value='([^']+)'", page).group(1)


r = subprocess.run(["php", "tests/v4/prowl_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "prowl done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too


def together(srv, path, form, times=4):
    """The same form sent by several browsers of one player at the same moment."""
    ready, out = [], []
    for _ in range(times):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, key(b.get(path)[2])))
    gate = threading.Barrier(times)

    def go(b, k):
        gate.wait()
        out.append(b.get(path, {**form, "verf": k})[2])
    threads = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    for t in ("v4_prowl", "v4_prowl_doors", "v4_prowl_jobs", "v4_prowl_things", "v4_heat", "v4_chases"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET level = 20, energy = 200, maxenergy = 200, brave = 60, maxbrave = 60, hp = 500, maxhp = 500, jail = 0, hospital = 0, money = 100000, location = 1 WHERE userid = 2")
    page = s.get("/prowl.php")[2]
    check(page.count("class='pw-h") == 12 and page.count("name='q'") == 12 and "Septimus" not in page, "twelve doors, three places to stand, four parts of a day")
    check(len(gzip.compress(page.encode("latin-1", "replace"))) < 24000, "the street is not a heavy page", len(gzip.compress(page.encode("latin-1", "replace"))))
    check(num("SELECT COUNT(*) FROM v4_prowl") + num("SELECT COUNT(*) FROM v4_prowl_doors") == 0, "looking writes nothing")
    s.get("/prowl.php", {"do": "watch", "used": 0, "spot": 0, "q": 3, "verf": "nope"})
    check(num("SELECT energy FROM users WHERE userid = 2") == 200, "a forged form does nothing")
    out = together(srv, "/prowl.php", {"do": "watch", "used": 0, "spot": 0, "q": 3})
    check(num("SELECT energy FROM users WHERE userid = 2") == 194 and num("SELECT used FROM v4_prowl WHERE userid = 2") == 1 and sum("The constable goes by" in o for o in out) == 1, "watched once from four browsers")
    # a door that somebody lives behind
    door = next(d for d in range(1, 13) if "The night</h4>" in s.get(f"/prowl.php?d={d}")[2])
    page = s.get(f"/prowl.php?d={door}")[2]
    check(page.count("name='hour'") == 24 and page.count("name='tools[]'") == 7 and "class='pw-week'" in page, "a day of hours, seven tools, a page of the notebook")
    page = s.get(f"/prowl.php?d={door}", {"do": "ask", "who": "milk", "used": 1, "verf": key(page)})[2]
    check("The milkman" in page and num("SELECT used FROM v4_prowl WHERE userid = 2") == 2 and "The milkman would know" not in page, "the milkman tells")
    for bad in (0, 13, 99, -4):
        check("Fatal" not in s.get(f"/prowl.php?d={bad}")[2] and s.get(f"/prowl.php?d={bad}")[0] == 200, f"door {bad} is only the street")
    page = s.get(f"/prowl.php?d={door}")[2]
    hour = re.findall(r"name='hour' value='(\d+)'", page)[3]
    page = s.get(f"/prowl.php?d={door}", {"do": "start", "hour": int(hour) - 5 * 3600, "verf": key(page)})[2]
    check("That hour has gone by" in page and num("SELECT COUNT(*) FROM v4_prowl_jobs") == 0 and num("SELECT brave FROM users WHERE userid = 2") == 60, "an hour that has gone by costs nothing", re.findall(r"data-outcome.{0,200}", page))
    out = together(srv, f"/prowl.php?d={door}", {"do": "start", "hour": hour, "tools[]": "picks"})
    check(sql("SELECT JSON_VALUE(scene, '$.at') FROM v4_prowl_jobs")[0][0] == hour, "and it is the hour that was on the button")
    check(num("SELECT COUNT(*) FROM v4_prowl_jobs") == 1 and num("SELECT brave FROM users WHERE userid = 2") == 48, "one night from four browsers", num("SELECT COUNT(*) FROM v4_prowl_jobs"))
    page = s.get("/prowl.php")[2]
    check("Their own way in" in page and "Go home" in page and "Round the back" in page, "on the step")
    # press through a night, always the first button that does something, until it is over
    job = num("SELECT id FROM v4_prowl_jobs")
    # nobody at home and no constable: in the lodging house the easy way in is the front door, and if he is passing he is inside before the first room is searched
    sql(f"""UPDATE v4_prowl_jobs SET scene = JSON_SET(scene, '$.people', JSON_ARRAY(), '$.dog', NULL, '$.beat', JSON_ARRAY(), '$.beside', JSON_ARRAY()) WHERE id = {job}""")
    page = s.get("/prowl.php")[2]

    def press(act, what=""):
        global page
        step = re.search(r"name='step' value='(\d+)'", page).group(1)
        page = s.get("/prowl.php", {"do": "press", "job": job, "step": step, "act": act, "what": what, "verf": key(page)})[2]

    press("enter", "weak")
    check("class='pw-map'" in page and "Search slowly" in page and len(gzip.compress(page.encode("latin-1", "replace"))) < 24000, "in, with the plan of the house")
    press("slow")
    took = 0
    while took < 3 and (m := re.search(r"name='act' value='take' /><input type='hidden' name='what' value='(\d+)'", page)):
        press("take", m.group(1))
        took += 1
    check(took > 0 and "The bag:" in page, "something in the bag", (took, sql("SELECT state, scene FROM v4_prowl_jobs"), re.findall(r"name='act' value='(\w+)'", page)))
    way = re.search(r"name='act' value='leave'", page)
    check(way is not None, "and a way out of the room they came in by")
    step = re.search(r"name='step' value='(\d+)'", page).group(1)
    out = together(srv, "/prowl.php", {"do": "press", "job": job, "step": step, "act": "leave", "what": ""})
    ended = sql(f"SELECT state FROM v4_prowl_jobs WHERE id = {job}")[0][0]
    got = num("SELECT COUNT(*) FROM v4_prowl_things")
    check((ended == "clear" and got <= took and sum("On the kitchen table" in o for o in out) >= 1) or ended == "on", "home, once, from four browsers", (ended, got, took))
    if ended == "on":                                                        # the constable was at the front door at that very minute
        page = s.get("/prowl.php")[2]
        press("drop")
        check("The police" in "".join(out), "or into the arms of the constable, which is told")
    # Mr. Orle, with something of known worth
    sql("DELETE FROM v4_prowl_things")
    sql("INSERT INTO v4_prowl_things (userid, job, thing, kind, city, door, stay, worth, hot, at) VALUES (2, 1, 'opal', 'sergeant', 1, 0, 1, 1000, 0, UNIX_TIMESTAMP())")
    tid = num("SELECT id FROM v4_prowl_things")
    page = s.get("/prowl.php?at=orle")[2]
    check("Septimus Orle" in page and "Sell for" in page, "Mr. Orle has a price")
    before = num("SELECT money FROM users WHERE userid = 2")
    together(srv, "/prowl.php?at=orle", {"do": "sell", "id": tid})
    paid = num("SELECT paid FROM v4_prowl_things")
    check(0 < paid < 1000 and num("SELECT money FROM users WHERE userid = 2") == before + paid, "sold once from four browsers", (before, paid))
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("You are in jail" in s.get("/prowl.php")[2], "not from a cell")
    sql("UPDATE users SET jail = 0, level = 1 WHERE userid = 2")
    page = s.get(f"/prowl.php?d={door}")[2]
    check("Go out</button>" not in page, "and not before level 4")
    for t in ("v4_prowl", "v4_prowl_doors", "v4_prowl_jobs", "v4_prowl_things", "v4_heat", "v4_chases"):
        sql(f"DELETE FROM {t}")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)", log), "nothing in the server's log", re.findall(r"PHP (?:Warning|Fatal|Notice|Deprecated).*", log)[:2])

print("all good" if failed == 0 else f"{failed} failed")
sys.exit(1 if failed else 0)
