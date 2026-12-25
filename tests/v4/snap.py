#!/usr/bin/env python3
"""LMCodes: an election called for today: the engine, and then the button and City Hall while it is on.  python3 tests/v4/snap.py  (reinstalls the game it is run in, with --world)"""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def token(body, words):
    """the token of the form that has these words in it"""
    return next((re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", f).group(1) for f in re.findall(r"<form.*?</form>", body, re.S) if words in f), "")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '1000' WHERE conf_name = 'resident_target'")
r = php("tools/dev/residents.php", "--days=0.04")
check(int(sql("SELECT COUNT(*) FROM v4_residents WHERE state = 1")[0][0]) >= 900, "and a thousand residents", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
r = php("tests/v4/snap_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "snap_engine.php passes", r.stderr or r.stdout[-300:])

print("\n# the pages")
P = "/staff_strings.php"
sql("UPDATE users SET level = 40, money = 900000, location = 5, signedup = 1, jail = 0, hospital = 0 WHERE userid IN (2, 3)")
sql("DELETE FROM v4_hall_gov; UPDATE v4_hall_terms SET userid = 0, soul = '', stance = '' WHERE closed = 0")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a, p, q = (Session(srv.base) for _ in range(3))
    check(all((a.login("admin", "adminpass1")[0], p.login("player1", "playerpass1")[0], q.login("player2", "playerpass2")[0])), "they are in")
    n = int(sql("SELECT COUNT(*) FROM v4_strings")[0][0])
    body = a.get(P)[2]
    check("Call an election now" in body, "the button is there")
    late = "about to be counted" in body or "the last posters for Monday" in body                     # on a Sunday evening the page says so, and does not do it
    left = 7 * 86400 - int(sql("SELECT WEEKDAY(NOW()) * 86400 + TIME_TO_SEC(TIME(NOW()))")[0][0])
    check(not late or left < 900 + 3 * 3600 + 90000, "and says why not when it is too late in the week", left)
    if not late:
        ask = {"do": "pull", "kind": "vote", "strength": 1}
        body = a.get(P, dict(ask, verf=token(body, "value='vote'")))[2]
        check("An election in 14 cities" in body and "name='confirm' value='1'" in body and int(sql("SELECT COUNT(*) FROM v4_strings")[0][0]) == n, "it is looked at first", re.findall(r"st-look.{0,500}", body, re.S)[:1])
        p.get(P, dict(ask, confirm=1, verf="x"))
        check(int(sql("SELECT COUNT(*) FROM v4_strings")[0][0]) == n, "a player cannot call one")
        body = a.get(P, dict(ask, confirm=1, verf=token(body, "name='confirm'")))[2]
        check(int(sql("SELECT COUNT(*) FROM v4_strings WHERE kind = 'vote' AND ended = 0")[0][0]) == 1 and "Posters up" in body, "the second time it is meant")
        sid = sql("SELECT MAX(id) FROM v4_strings")[0][0]
    else:
        sql("INSERT INTO v4_strings (kind, slot, city, a, b, strength, title, began, next, ends, phase, staff, log_from, st, pic_was, pic_now) VALUES ('vote', 'vote', 0, 0, 0, 1, 'An election in 1 cities', UNIX_TIMESTAMP(), 4000000000, UNIX_TIMESTAMP() + 900, 'polls', 1, 0, '{\"cities\":[5],\"week\":\"x\",\"n\":0}', '[]', '')")
        sid = sql("SELECT MAX(id) FROM v4_strings")[0][0]
        sql(f"UPDATE settings SET conf_value = CONCAT('{sid}:', UNIX_TIMESTAMP(), ':', UNIX_TIMESTAMP() + 600, ':', UNIX_TIMESTAMP() + 900, ':5') WHERE conf_name = 'engine_hall_snap'")
    key = f"S{int(sid):07d}"
    body = p.get("/cityhall.php")[2]
    count = re.search(r"data-count='(\d+)'", body)
    check("Today's election" in body and count and int(count.group(1)) <= 900 and "Next week's Don" not in body, "City Hall is about today's election, with its own clock", count and count.group(0))
    check("An election has been called" in p.get("/index.php")[2] + p.get("/explore.php")[2], "and the other pages say there is one")
    said = p.get("/cityhall.php", {"do": "stand", "pledge": "Lamps that work", "policy": "wage", "verf": token(body, "name='pledge'")})[2]
    check("Your poster is up" in said and "The count is at" in said and sql(f"SELECT COUNT(*) FROM v4_hall_candidates WHERE week = '{key}' AND userid = 2")[0][0] == "1", "a player stands")
    body = q.get("/cityhall.php")[2]
    monday = q.get("/cityhall.php", {"do": "vote", "for": 2, "ballot": "2026-W01", "verf": token(body, "name='for' value='2'")})[2]
    check(f"name='ballot' value='{key}'" in body and "That was the other election" in monday and sql("SELECT COUNT(*) FROM v4_hall_votes WHERE voter = 3 AND week LIKE 'S%'")[0][0] == "0", "a vote from a page about another election is not counted in this one")
    body = q.get("/cityhall.php")[2]
    said = q.get("/cityhall.php", {"do": "vote", "for": 2, "ballot": key, "verf": token(body, "name='for' value='2'")})[2]
    check("Your vote is in the box" in said and "One election, one vote" in said and "You have voted" in said and sql(f"SELECT COUNT(*) FROM v4_hall_votes WHERE week = '{key}' AND voter = 3")[0][0] == "1", "and another votes for them", re.findall(r"data-outcome.{0,300}", said, re.S)[:1])
    again = q.get("/cityhall.php")[2]                       # as anybody opens it, with nothing sent
    seen = re.search(r"(\d+) queries", again)
    check(not re.search(r"Warning:|Notice:|Deprecated:|Fatal error|lights went out", said + body + again) and seen and int(seen.group(1)) <= 24, "the page is whole, in 24 queries at most", seen and seen.group(0))
    body = a.get(P)[2]
    a.get(P, {"do": "stop", "id": sid, "verf": token(body, "Call it off")})
    check(sql("SELECT money FROM users WHERE userid = 2")[0][0] == "900000" and "Next week's Don" in p.get("/cityhall.php")[2], "called off: the deposit is back, and City Hall is about next week again")
    check("0.02%" in p.get("/bars.php?b=exp")[2] if sql("UPDATE users SET level = 69, exp = 226, pace_seen = 226 WHERE userid = 2") is not None else True, "a little experience shows on a high level")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
