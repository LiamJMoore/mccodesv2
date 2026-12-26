#!/usr/bin/env python3
"""LMCodes: the Eye and the world map: the count, the two pages, and what a player is not told.  python3 tests/v4/eye.py  (reinstalls the game it is run in)"""
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/eye_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "eye_engine.php passes", r.stderr or r.stdout[-300:])


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def world(page, extra=""):
    code, _, body = page.get("/world.php" + extra)
    return code, body


sql("UPDATE users SET gang = 0, laston = UNIX_TIMESTAMP() - 60, location = 1 WHERE user_level > 0")
ids = {n: num(f"SELECT userid FROM users WHERE username = '{n}'") for n in ("admin", "player1", "player2", "player3")}
port = int(os.environ.get("MCC_TEST_PORT", 8765))
with Server(port) as srv:
    a, p = Session(srv.base), Session(srv.base)
    check(a.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0], "they are in")

    print("# the pages")
    for s, page in ((a, "/staff_eye.php"), (p, "/world.php")):
        s.get(page)                                            # the first page of a new game winds a good many clocks
        last = num("SELECT MAX(hour) FROM v4_eye_hour")
        for q in ("", f"?at={last - 48}", *(f"?city=2&in={k}" for k in ("blocks", "firms", "gangs", "people")), f"?at={last - 48}&city=1&in=people"):
            code, _, b = s.get(page + q)
            check(code == 200 and 'id=\'ey\'' in b and queries(b) <= 24, f"{page}{q} opens in {queries(b)} questions", b[-300:])
        for q in ("?at[]=1", "?at=-5", "?at=99999999999999999999", "?city=99999", "?city=1&in=<b>", "?in[]=people&city=1"):
            code, _, b = s.get(page + q)
            check(code == 200 and "id='ey'" in b and "in=<b>" not in b, f"{page}{q} is nothing to it")
        code, h, b = s.get(page + f"?live=1&at={last - 48}")
        d = json.loads(b)
        check(h.get("Content-Type", "").startswith("application/json") and d["hour"] == last - 48 and d["then"] is True and d["last"] == last and "<svg" in d["map"], f"{page} gives the pieces of another hour")
        check("(now " in d["words"], "with what it is now beside what it was")
        check(json.loads(s.get(page + "?live=1")[2])["then"] is False, "and of the last one")

    print("# who may look")
    code, _, b = p.get("/staff_eye.php")
    check("id='ey'" not in b, "a player has no Eye", b[:200])
    for q in ("?live=1", "?live=now"):
        code, _, b = p.get("/staff_eye.php" + q)
        check(code == 403 and "ey-" not in b and "quarter of an hour" not in b, f"nor by {q}", (code, b[:200]))
    code, _, b = Session(srv.base).get("/world.php")
    check("id='ey'" not in b, "and nobody who is not logged in sees a map")
    live = json.loads(a.get("/staff_eye.php?live=now")[2])
    check("quarter of an hour" in live["live"] and isinstance(live["ways"], list), "an administrator gets this minute", live)

    print("# what a player is not told")
    b = page_of(world(p)[1])
    check(not re.search(r"\d+ players?\b|carrying|Harrow has|administrator|convoy|quarter of an hour", b), "no count of players, no sickness, no convoys, nothing about who else is looking", re.findall(r".{40}(?:\d+ players?\b|carrying|administrator|convoy).{40}", b)[:3])
    at = "/world.php?city=1&in=people"
    who = f"viewuser.php?u={ids['player2']}'"
    check(who in p.get(at)[2] and who in a.get("/staff_eye.php?city=1&in=people")[2], "somebody who has nothing to hide is in the list of the city")
    now = "UNIX_TIMESTAMP()"
    u = ids["player2"]
    for what, hide, undo, why in (
        ("lies low", f"REPLACE INTO v4_heat (userid, low_until, file) VALUES ({u}, {now} + 9000, '')", f"DELETE FROM v4_heat WHERE userid = {u}", "lying low"),
        ("has a price on their head", f"INSERT INTO v3_bounties (target, placer, amount, placed, ends) VALUES ({u}, 1, 5000, {now}, {now} + 90000)", f"DELETE FROM v3_bounties WHERE target = {u}", "price on their head"),
        ("laid a false trail", f"REPLACE INTO v4_covers (userid, trail_until, trail_city) VALUES ({u}, {now} + 9000, 4)", f"DELETE FROM v4_covers WHERE userid = {u}", "false trail"),
        ("has a double", f"REPLACE INTO v4_covers (userid, double_until) VALUES ({u}, {now} + 9000)", f"DELETE FROM v4_covers WHERE userid = {u}", "double"),
        ("is on the road", f"REPLACE INTO v3_travel (userid, dest, left_at, arrives, origin) VALUES ({u}, 3, {now}, {now} + 9000, 1)", f"DELETE FROM v3_travel WHERE userid = {u}", "travelling to"),
    ):
        sql(hide)
        mine, theirs = p.get(at)[2], a.get("/staff_eye.php?city=1&in=people")[2]
        check(who not in mine and "Hidden" not in mine, f"a player who {what} is not there, and nobody says that somebody is missing")
        check(who in theirs and why in theirs, "and an administrator is told why", why)
        sql(undo)
    check(who in p.get(at)[2], "afterwards they are back")
    p.get("/turf.php?city=1")                                  # looking at the streets writes them down
    sql(f"UPDATE v4_blocks SET userid = {u}, till = 777700 WHERE city = 1 LIMIT 1")
    mine, theirs = p.get("/world.php?city=1&in=blocks")[2], a.get("/staff_eye.php?city=1&in=blocks")[2]
    check("7,777" not in mine and "in the till" not in mine and "till" in theirs, "a block has a holder for everybody and a till for administrators")

    print("# the way there")
    check("world.php'" in page_of(p.get("/hub.php?at=people")[2]) and '"world.php"' in p.get("/explore.php")[2] and "staff_eye.php" in a.get("/staff_items.php")[2], "the menu, the search box and the control room lead to it")
    check("world.php" in p.get("/helptutorial.php?q=world+map")[2] or "t=world" in p.get("/helptutorial.php?q=world+map")[2], "and so does the guide")

    print("# in a browser")
    r = subprocess.run(["node", "tests/v4/eye_page.js", srv.base], cwd=ROOT, capture_output=True, text=True, timeout=240)
    print(r.stdout.rstrip())
    check(r.returncode == 0 and "FAIL" not in r.stdout and "ok" in r.stdout, "eye_page.js passes", r.stderr[-400:])
check(num("SELECT COUNT(*) FROM v4_faults") == 0, "nothing broke", sql("SELECT * FROM v4_faults LIMIT 3"))
print(f"{failed} failed" if failed else "all good")
sys.exit(1 if failed else 0)
