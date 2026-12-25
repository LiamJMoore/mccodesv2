#!/usr/bin/env python3
"""LMCodes: residents, through the real pages.  python3 tests/v4/residents.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def token(sess, path, form):
    for f in re.findall(r"<form\b.*?</form>", sess.get(path)[2], re.S):
        m = re.search(r"name='verf' value='([^']+)'", f)
        if m and f"action='{form}'" in f:
            return m.group(1)
    return ""


def together(srv, path, post, page, n=8):
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s, page, path)))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get("/" + path, dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def heading(body):
    m = re.search(r"data-outcome='\w+'.*?<h4>(.*?)</h4>", body, re.S)
    return m.group(1) if m else ""


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p, a = Session(srv.base), Session(srv.base)
    check(p.login("player1", "playerpass1")[0] and a.login("admin", "adminpass1")[0], "logged in")
    p.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    check(one("SELECT COUNT(*) FROM v4_residents") == "0", "a game set up for tests has no residents unless it asks for them")
    check("Nobody lives here" in p.get("/residents.php")[2], "the page says so")

    # staff
    code, _, body = p.get("/staff_residents.php")
    check("Residents in an empty city" not in body, "a player cannot open the staff page")
    a.get("/staff_residents.php", {"do": "target", "target": "50"})
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'resident_target'") == "0", "the staff page does nothing without its token")

    def staff(**post):
        return a.get("/staff_residents.php", dict(post, verf=token(a, "/staff_residents.php", "staff_residents.php")))[2]
    staff(do="target", target="9999")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'resident_target'") == "1000", "there is a most it will take")
    staff(do="target", target="40")
    staff(do="move")
    check(one("SELECT COUNT(*) FROM v4_residents WHERE state = 1") == "40", "forty can be moved in at one press")
    # a payment to everybody is for players
    was, theirs = one("SELECT SUM(money) FROM users WHERE user_level > 0"), one("SELECT SUM(money) FROM users WHERE user_level = 0")
    a.get("/staff_users.php?action=masscreditsub", {"money": "7", "crystals": "0", "verf": token(a, "/staff_users.php?action=masscredit", "staff_users.php?action=masscreditsub")})
    check(int(one("SELECT SUM(money) FROM users WHERE user_level > 0")) == int(was) + 7 * int(one("SELECT COUNT(*) FROM users WHERE user_level > 0")) and one("SELECT SUM(money) FROM users WHERE user_level = 0") == theirs, "a payment to every player pays the players, and no resident")
    staff(do="pause")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'resident_paused'") == "1" and "Set them going" in a.get("/staff_residents.php")[2], "and stopped at one press")
    staff(do="go")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'resident_paused'") == "0", "and set going again")

    # shown honestly
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.location = 1, r.home = 1")
    who = one("SELECT userid FROM v4_residents ORDER BY userid LIMIT 1")
    name = one(f"SELECT username FROM users WHERE userid = {who}")
    body = p.get(f"/viewuser.php?u={who}")[2]
    check(name.endswith("(resident)") and name in body and "played by the computer" in body, "a profile says it is played by the computer")
    check("mailbox.php?action=compose" not in body and "Propose" not in body and "Send cash" not in body and "st-on" not in body, "and offers no letters, money or marriage, and nobody is online")
    check("Fights won" not in body and "Crimes" not in body.split("played by the computer")[0].split('class="page"')[-1] and f"achievements.php?u={who}" not in body, "nor a player's card of fights, crimes and medals, which are not kept for them")
    check(name.replace(" (resident)", "") in p.get("/residents.php")[2], "they are at home on the residents' page")
    body = p.get("/userlist.php?who=all")[2]
    check("(resident)" in body and "Players <small>4</small>" in body and "Residents <small>40</small>" in body and "Residents are played by the computer" in body, "the list of everybody has them in it, counted apart from players", re.findall(r"<nav class='tabs folk-tabs'.*?</nav>", body))
    only = p.get("/userlist.php")[2]
    check("(resident)" not in only and "player1" in only and "player1" not in re.search(r"<ol class='people'.*?</ol>", p.get("/userlist.php?who=residents")[2], re.S)[0], "or only the one kind")
    sql(f"UPDATE v4_residents SET did_at = UNIX_TIMESTAMP(), doing = 'train', starts = HOUR(FROM_UNIXTIME(UNIX_TIMESTAMP())) WHERE userid = {who}")
    sql(f"UPDATE v4_residents SET did_at = UNIX_TIMESTAMP(), starts = MOD(userid, 24) WHERE userid <> {who}")      # some of them up from every hour of the day
    about = p.get("/usersonline.php")[2]
    check("Residents about" in about and "(resident)" not in about.split("Residents about")[0], "those who are up are shown under the players who are online, never among them")
    check("(resident)" not in p.get("/halloffame.php")[2], "and they are not in the hall of fame")
    check("(resident)" in p.get("/searchlocation.php?location=1")[2], "in the city they are to be seen, with the mark")

    # a job
    sql("UPDATE users SET level = 10, money = 1000 WHERE userid = 2")
    sql(f"INSERT IGNORE INTO v4_resident_prices (item, bid, ask, cost) VALUES (1, 60, 90, 100)")
    offers = [r for (r,) in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid") if "name='do' value='take'" in p.get(f"/viewuser.php?u={r}")[2]]
    check(len(offers) > 5, f"some have a job going ({len(offers)})")
    p.get("/residents.php", {"do": "take", "who": offers[0]})
    p.get("/residents.php", {"do": "take", "who": offers[0], "verf": "x" * 20})
    check(one("SELECT COUNT(*) FROM v4_resident_jobs") == "0", "it is not taken without a token")
    for bad in ("2", "999999", "-1", "1 OR 1=1", ""):
        p.form("/residents.php", {"do": "take", "who": bad}, f"/viewuser.php?u={offers[0]}")
    check(one("SELECT COUNT(*) FROM v4_resident_jobs WHERE resident NOT IN (SELECT userid FROM v4_residents)") == "0", "only a resident hands out jobs")
    sql("DELETE FROM v4_resident_jobs")
    out = together(srv, "residents.php", {"do": "take", "who": offers[0]}, f"/viewuser.php?u={offers[0]}")
    check(sum(heading(o) == "You said yes" for o in out) == 1 and one("SELECT COUNT(*) FROM v4_resident_jobs") == "1", "taken from eight places at once, it is taken once", [heading(o) for o in out])
    body = p.form("/residents.php", {"do": "take", "who": offers[1]}, f"/viewuser.php?u={offers[1]}")[0][2]
    check(heading(body) == "Not today", "one at a time", heading(body))
    # make it a known one: two sandwiches, for 700
    sql("UPDATE v4_resident_jobs SET kind = 'fetch', ref = 1, qty = 2, pay = 700")
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    body = p.form("/residents.php", {"do": "done"}, "/residents.php")[0][2]
    check(heading(body) == "Not yet" and one("SELECT money FROM users WHERE userid = 2") == "1000", "no goods, no money", heading(body))
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (1, 2, 5)")
    out = together(srv, "residents.php", {"do": "done"}, "/residents.php")
    check(one("SELECT money FROM users WHERE userid = 2") == "1700" and one("SELECT inv_qty FROM inventory WHERE inv_userid = 2 AND inv_itemid = 1") == "3", "handed in from eight places at once, it is paid once", [heading(o) for o in out])
    check(one(f"SELECT standing FROM v4_resident_bonds WHERE resident = {offers[0]} AND userid = 2") == "2", "and they think better of you")
    body = p.form("/residents.php", {"do": "take", "who": offers[1]}, f"/viewuser.php?u={offers[1]}")[0][2]
    check(heading(body) == "Not today" and "tomorrow" in body, "one job a day", heading(body))
    sql("UPDATE v4_resident_jobs SET state = 'open', kind = 'settle', ref = %s, taken = UNIX_TIMESTAMP()" % offers[2])
    check(heading(p.form("/residents.php", {"do": "done"}, "/residents.php")[0][2]) == "Not yet", "a fight not won is not paid for")
    body = p.form("/residents.php", {"do": "drop"}, "/residents.php")[0][2]
    check(heading(body) == "You let it go" and one("SELECT state FROM v4_resident_jobs") == "late", "a job can be let go")

    # riding on a page
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'use_timestamps_over_crons'")
    hour = subprocess.run(["php", "-r", "echo date('G');"], capture_output=True, text=True).stdout
    sql(f"UPDATE v4_residents SET due = 1, starts = {hour}")               # all of them up: those who are not go to bed together
    sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 2 MINUTE")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_resident_due'")
    code, _, body = p.get("/index.php")
    check(code == 200 and "player1" in body and int(one("SELECT COUNT(*) FROM v4_residents WHERE due > 1") or 0) in range(1, 5), "a page the timed jobs ride on gives one of them a turn, and is still the player's own page")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check("Residents:" not in log and "fault" not in log, "and nothing went wrong behind it", [x for x in log.splitlines() if "Residents:" in x or "fault" in x][:3])

for command in (["php", "tools/dev/residents.php"], ["php", "tests/v4/residents_engine.php"]):
    sql("DELETE FROM v4_resident_jobs")
    r = subprocess.run(command, cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.replace("\nall good\n", "").rstrip())
    check(r.returncode == 0, " ".join(command[1:]) + " passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
