#!/usr/bin/env python3
"""The great events: the control room, shifts, the vote, the crate, the staff page, and everybody pressing at once.

    MCC_TEST_PORT=8853 python3 tests/v4/raid.py        (wipes the crises of the game it is run in)
"""
import concurrent.futures as cf
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "8853"))
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE|Something broke)"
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


def token(page, name):
    """the token of the form that has a button or field of this name"""
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        if re.search(rf"name='{name}'", form):
            return re.search(r"name='verf' value='([^']+)'", form).group(1)
    return ""


def said(page):
    m = re.search(r"data-outcome='(\w+)' role='status'><h4>(.*?)</h4>(.*?)</section>", page, re.S)
    return (m.group(1), re.sub("<[^>]+>", " ", m.group(2) + " " + m.group(3))) if m else ("", "")


def rested():
    sql("UPDATE users SET energy = maxenergy, brave = maxbrave, will = maxwill, hp = maxhp, hospital = 0, jail = 0")


def go(s, post, name="go", page=None):
    page = page or s.get("/crisis.php")[2]
    form = {"id": re.search(r"name='id' value='(\d+)'", page), "phase": re.search(r"name='phase' value='(\d+)'", page)}
    data = {k: v.group(1) for k, v in form.items() if v}
    return s.get("/crisis.php", {**data, "verf": token(page, name), **post})[2]


def together(calls):
    with cf.ThreadPoolExecutor(len(calls)) as pool:
        return [f.result() for f in [pool.submit(c) for c in calls]]


def log_in(srv, user, password):
    s = Session(srv.base)
    ok, detail = s.login(user, password)
    if not ok:
        raise SystemExit(f"FAIL  {user} cannot log in: {detail}")
    return s


with Server(PORT) as srv:
    p1 = log_in(srv, "player1", "playerpass1")
    p1.get("/index.php")
    sql("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'use_timestamps_over_crons'")
    for t in ("v4_crises", "v4_crisis_fronts", "v4_crisis_help", "v4_crisis_log", "v4_crisis_watch"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name IN ('engine_crisis', 'engine_crisis_next', 'engine_crisis_scars')")
    p2, p3, admin = log_in(srv, "player2", "playerpass2"), log_in(srv, "player3", "playerpass3"), log_in(srv, "admin", "adminpass1")
    rested()
    sql("UPDATE users SET money = 100000 WHERE userid < 5")

    # ---- quiet
    page = p1.get("/crisis.php")[2]
    check("The control room" in page and "Stand watch" in page and not re.search(BAD, page), "with nothing on, the control room says so, and there are stores to fill", re.findall(BAD + ".{0,200}", page))
    page = go(p1, {"lay": "watch"}, "lay")
    check(said(page)[0] == "win" and num("SELECT SUM(points) FROM v4_crisis_watch WHERE userid = 2") == 6, "an hour on watch goes in the stores", said(page))
    check("stood your watch" in said(go(p1, {"lay": "watch"}, "lay"))[1], "once a day")
    before = num("SELECT money FROM users WHERE userid = 3")
    many = [log_in(srv, "player2", "playerpass2") for _ in range(4)]
    pages = [(s, s.get("/crisis.php")[2]) for s in many]
    out = together([lambda s=s, g=g: said(go(s, {"lay": "goods"}, "lay", g))[0] for s, g in pages])
    paid = before - num("SELECT money FROM users WHERE userid = 3")
    check(out.count("win") == 1 and paid > 0 and num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 3 AND page = 'crisis.php' AND delta < 0") == 1 and num("SELECT -delta FROM v3_ledger WHERE userid = 3 AND page = 'crisis.php' AND delta < 0") == paid,
          "four orders for a crate at once are one crate, paid for once", (out, paid))

    # ---- staff
    check("Start one now" not in p1.get("/staff_crisis.php")[2], "players cannot open the staff page")
    _, _, page = admin.get("/staff_crisis.php")
    check("Start one now" in page and not re.search(BAD, page), "staff can", re.findall(BAD + ".{0,200}", page))
    r = admin.get("/staff_crisis.php", {"do": "start", "what": "houses", "verf": token(page, "do")})[2]
    check("Tick the box" in said(r)[1] and num("SELECT COUNT(*) FROM v4_crises") == 0, "a start has to be meant")
    r = admin.get("/staff_crisis.php", {"do": "start", "what": "houses", "sure": "1"})[2]
    check(num("SELECT COUNT(*) FROM v4_crises") == 0, "and carry a token")
    staff = [log_in(srv, "admin", "adminpass1") for _ in range(3)]
    pages = [(s, s.get("/staff_crisis.php")[2]) for s in staff]
    out = together([lambda s=s, g=g: said(s.get("/staff_crisis.php", {"do": "start", "what": "houses", "sure": "1", "verf": token(g, "do")})[2])[0] for s, g in pages])
    check(out.count("win") == 1 and num("SELECT COUNT(*) FROM v4_crises") == 1 and num("SELECT COUNT(*) FROM v4_crisis_fronts") == 3, "three starts at once are one crisis", out)
    check(num("SELECT SUM(done) FROM v4_crisis_fronts") > 0 and num("SELECT effort FROM v4_crisis_help WHERE userid = 2") == 6, "it opens with what was in the stores")
    page = admin.get("/staff_crisis.php")[2]
    r = admin.get("/staff_crisis.php", {"do": "tune", "id": one("SELECT id FROM v4_crises"), "hours": "30", "percent": "400", "verf": token(page, "do")})[2]
    check(said(r)[0] == "win" and num("SELECT MIN(need) FROM v4_crisis_fronts") > 60, "staff can make it harder, and change the clock", said(r))
    page = admin.get("/staff_crisis.php")[2]
    r = admin.get("/staff_crisis.php", {"do": "tune", "id": one("SELECT id FROM v4_crises"), "hours": "9000", "percent": "0", "verf": token(page, "do")})[2]
    check(said(r)[0] == "info", "within reason")

    # ---- the page, and a shift
    status, _, page = p1.get("/crisis.php")
    queries = re.search(r"(\d+) quer", page)
    check(status == 200 and page.count("class='cr-pin") == 3 and page.count("name='go'") == 12 and not re.search(BAD, page), "the control room has three fronts with two jobs each, and two ways to do each", re.findall(BAD + ".{0,200}", page))
    check(queries and int(queries.group(1)) <= 24, "in 24 queries or fewer", queries and queries.group(1))
    for path in ("/index.php", "/newspaper.php", "/explore.php"):
        g = p1.get(path)[2]
        check("crisis.php" in g and not re.search(BAD, g), f"{path} says that something is on")
    e0 = num("SELECT energy FROM users WHERE userid = 2")
    effort = num("SELECT effort FROM v4_crisis_help WHERE userid = 2")
    button = re.search(r"Fighters\. <span>.*?value='(\d\.\d)\.steady'", page, re.S).group(1)
    r = go(p1, {"go": f"{button}.steady"})
    got = num("SELECT effort FROM v4_crisis_help WHERE userid = 2") - effort
    check(said(r)[0] == "win" and got >= 8 and num("SELECT energy FROM users WHERE userid = 2") < e0 and num("SELECT fight FROM v4_crisis_help WHERE userid = 2") >= 8 and num("SELECT exp FROM users WHERE userid = 2") > 0, "a steady shift costs energy and always helps", (said(r), got))
    now = lambda: (num("SELECT effort FROM v4_crisis_help WHERE userid = 2"), num("SELECT shifts FROM v4_crisis_help WHERE userid = 2"))  # noqa: E731
    was = now()
    for post, why in (({"go": "4.0.steady"}, "a front that is not there"), ({"go": "1.0.wild"}, "a way that is not there"), ({"go": "1.0.steady", "phase": "3"}, "another act"), ({"go": "1.0.steady", "id": "999999"}, "another crisis"), ({"go": "1.0.steady", "verf": "x"}, "a made-up token")):
        r = go(p1, post)
        check(said(r)[0] == "info" and now() == was and not re.search(BAD, r), f"{why} does nothing", said(r))
    p1.get("/crisis.php", {"go": "1.0.steady", "id": one("SELECT id FROM v4_crises"), "phase": "1"})
    check(now() == was, "nor does a shift with no token")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check(said(go(p1, {"go": "1.0.steady"}))[0] == "info" and now() == was, "nor one from a cell")
    rested()
    sql("UPDATE users SET energy = 0, brave = 0, will = 0 WHERE userid = 2")
    r = go(p1, {"go": "1.0.steady"})
    check("You need" in said(r)[1] and now() == was, "nor one with nothing left in you", said(r))
    rested()

    # ---- at once
    g = p1.get("/crisis.php")[2]
    out = together([lambda: said(go(p1, {"go": f"{button}.steady"}, "go", g))[0] for _ in range(6)])
    check(out.count("win") == 1 and now()[1] == was[1] + 1, "the same press sent six times is one shift", out)
    many = [log_in(srv, "player1", "playerpass1") for _ in range(8)]
    pages = [(s, s.get("/crisis.php")[2]) for s in many]
    out = together([lambda s=s, g=g: said(go(s, {"go": f"{button}.steady"}, "go", g)) for s, g in pages])
    check(num("SELECT today FROM v4_crisis_help WHERE userid = 2") <= 6 and num("SELECT energy FROM users WHERE userid = 2") >= 0 and [o[0] for o in out].count("win") == now()[1] - was[1] - 1, "eight logins at once cannot do more than a day's shifts, or spend energy they have not got", out)
    sql("UPDATE v4_crisis_help SET today = 6, day = CURDATE() WHERE userid = 2")
    sql("UPDATE v4_crisis_help SET day = DATE_FORMAT(FROM_UNIXTIME(UNIX_TIMESTAMP()), '%Y-%m-%d') WHERE userid = 2")
    rested()
    r = go(p1, {"go": "1.0.steady"})
    check("for today" in said(r)[1], "six shifts is a day", said(r))
    # everybody lands the last blow
    front = button[0]
    sql(f"UPDATE v4_crisis_fronts SET done = need - 1 WHERE front = {front}")
    two = [log_in(srv, "player2", "playerpass2"), log_in(srv, "player3", "playerpass3"), log_in(srv, "admin", "adminpass1")]
    pages = [(s, s.get("/crisis.php")[2]) for s in two]
    out = together([lambda s=s, g=g: said(go(s, {"go": f"{button}.steady"}, "go", g)) for s, g in pages])
    check([o[0] for o in out].count("jackpot") == 1 and num("SELECT COUNT(*) FROM v4_crisis_log WHERE userid > 0") == 1 and num(f"SELECT done = need AND held_at > 0 FROM v4_crisis_fronts WHERE front = {front}") == 1, "three last pushes at once: one of them finishes it, and it is said once", out)

    # ---- what you do elsewhere
    own = num("SELECT COALESCE(SUM(own), 0) FROM v4_crisis_help WHERE userid = 4")
    steal = num("SELECT COALESCE(SUM(steal), 0) FROM v4_crisis_help WHERE userid = 4")
    for _ in range(12):
        rested()
        g = p3.get("/criminal.php")[2]
        forms = re.findall(r"<form\b.*?</form>", g, re.S)
        f = next(f for f in forms if "name='c'" in f)
        p3.get("/criminal.php", {"verf": re.search(r"name='verf' value='([^']+)'", f).group(1), "c": re.search(r"name='c' value='(\d+)'", f).group(1)})
        if num("SELECT COALESCE(SUM(own), 0) FROM v4_crisis_help WHERE userid = 4") > own:
            break
    check(num("SELECT COALESCE(SUM(own), 0) FROM v4_crisis_help WHERE userid = 4") == own + 2 and num("SELECT steal FROM v4_crisis_help WHERE userid = 4") > steal, "a crime that comes off counts as thieves' work, wherever it was done")

    # ---- the vote
    rested()
    page = admin.get("/staff_crisis.php")[2]
    admin.get("/staff_crisis.php", {"do": "tune", "id": one("SELECT id FROM v4_crises"), "hours": "0", "percent": "100", "verf": token(page, "do")})
    p2.get("/crisis.php")
    check(num("SELECT phase FROM v4_crises") == 2 and num("SELECT COUNT(*) FROM v4_crisis_fronts WHERE phase = 2") == 3, "when the clock runs out the next page moves the story on")
    pages = [(s, s.get("/crisis.php")[2]) for s in many[:4]]
    out = together([lambda s=s, g=g, i=i: said(go(s, {"side": "ab"[i % 2]}, "side", g))[0] for i, (s, g) in enumerate(pages)])
    check(out.count("win") == 1 and num("SELECT COUNT(*) FROM v4_crisis_help WHERE vote <> ''") == 1, "four votes from one player at once are one vote", out)
    sql("UPDATE v4_crisis_help SET effort = 3, vote = '' WHERE userid = 3")
    g = p2.get("/crisis.php")[2]
    p2.get("/crisis.php", {"side": "a", "id": one("SELECT id FROM v4_crises"), "verf": token(g, "go")})
    check(num("SELECT COUNT(*) FROM v4_crisis_help WHERE vote <> '' AND userid = 3") == 0, "and nobody votes who has not worked")
    code, head, body = p1.get("/crisis.php?live=1")
    d = json.loads(body)
    check(code == 200 and len(d["fronts"]) == 3 and d["state"].split(".")[2] == "2" and "cr-log" in d["log"], "the page can be told how things stand without being drawn again", body[:300])

    # ---- called off, by three people at once
    sql("UPDATE v4_crisis_help SET effort = 60 WHERE userid = 2")
    was = {r[0]: int(r[1]) for r in sql("SELECT userid, money FROM users WHERE userid < 5")}
    pages = [(s, s.get("/staff_crisis.php")[2]) for s in staff]
    out = together([lambda s=s, g=g: said(s.get("/staff_crisis.php", {"do": "stop", "sure": "1", "id": one("SELECT id FROM v4_crises"), "verf": token(g, "do")})[2])[0] for s, g in pages])
    together([lambda s=s: s.get("/index.php") for s in (p1, p2, p3)])
    due = {r[0]: int(r[1]) for r in sql("SELECT userid, money FROM v4_crisis_help WHERE paid = 1")}
    now_ = {r[0]: int(r[1]) for r in sql("SELECT userid, money FROM users WHERE userid < 5")}
    check(out.count("win") == 1 and num("SELECT COUNT(*) FROM v4_crisis_help WHERE paid = 0") == 0 and due["2"] > 0 and all(now_[u] - was[u] == m for u, m in due.items()), "it can be called off, once, and everybody who worked is paid exactly once", (out, due, was, now_))
    page = p1.get("/crisis.php")[2]
    check("Stand watch" in page and not re.search(BAD, page), "and the control room is quiet again")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_crisis'") in ("", None), "with nothing left switched on")

r = subprocess.run(["php", "tests/v4/raid_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout, end="")
failed += r.stdout.count("FAIL  ")
check(r.returncode == 0 and r.stdout.count("ok    ") == 23, "every question about the engine was asked", r.stdout[-300:] + r.stderr[-500:])
print(f"{failed} failed" if failed else "all good")
sys.exit(1 if failed else 0)
