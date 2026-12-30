#!/usr/bin/env python3
"""LMCodes: the group (engine/mods/RigGroup.php).  python3 tests/v4/rig_group.py  (reinstalls the game it is run in, with --world)"""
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


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/rig_group_engine.php")
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "group done" in r.stdout else max(1, r.stdout.count("FAIL"))

print("Over HTTP")
with Server(int(os.environ.get("MCC_TEST_PORT", 8360))) as srv:
    s = Session(srv.base)
    s.login("admin", "adminpass1")
    fid = num("SELECT id FROM v4_firms WHERE name = 'By Hand'")
    sql("UPDATE users SET money = 7000000000, bankmoney = 0, level = 60 WHERE userid = 1")
    url = f"/business.php?f={fid}"
    page = s.get(url)[2]
    check("Make it a group" in page, "a rig says what it could be")
    page = s.get(url + "&t=group")[2]
    check("Stop running it yourself" in page and "bn a week" in page, "and the tab says what that brings")
    ver = lambda: num(f"SELECT ver FROM v4_firms WHERE id = {fid}")
    s.get(url, {"do": "g-found", "f": fid, "v": ver(), "verf": "nope"})
    check(num("SELECT money FROM users WHERE userid = 1") == 7000000000, "a forged form buys nothing")
    for do, more, want in [("g-found", {}, "This is a group now"), ("g-board", {}, "You have a board"), ("g-all", {}, "All of it")]:
        page = s.form(url + "&t=group", {"do": do, "f": fid, "v": ver(), "t": "group", **more})[0][2]
        check(want in page, f"{do}: {want}", re.sub(r"<[^>]+>", " ", page)[:600])
    check("a week, as it stands" in page and "20<small> of 20" in page and "chief executive:" in page, "the page has all of it")
    check("earned today so far" in page and "at midnight, in" in page, "and says what today has made and when it is paid")
    sql(f"UPDATE v4_firms SET st = JSON_SET(st, '$.group.last', JSON_OBJECT('day', 20800, 'net', 9000000, 'paid', 9000000, 'bad', 0, 'grew', JSON_ARRAY())) WHERE id = {fid}")
    check("of it is in <a href='bank.php'>your bank</a>" in s.get(url + "&t=group")[2], "and where the last of it went")
    seat = s.get(url + "&t=group&seat=cfo")[2]
    m = re.search(r"name=.k. value=.cfo.[^>]*>.*?Hire for", seat, re.S)
    check(m is not None and "Show " in seat, "who else there is for a chair")
    two = Session(srv.base)
    two.login("player2", "playerpass2")
    money = num("SELECT money FROM users WHERE userid = 2")
    page = two.form(url, {"do": "g-rigs", "n": 1, "f": fid, "v": ver()}, token_from="/business.php?new")[0][2]
    check(num("SELECT money FROM users WHERE userid = 2") == money and num(f"SELECT COUNT(*) FROM v4_firms WHERE id = {fid} AND owner = 1") == 1, "somebody else can do nothing with it")
    check("star company" in two.get(f"/firms.php?f={fid}")[2], "but anybody can see what it is")
    check("star company" in two.get("/viewuser.php?u=1")[2], "and it is on the owner's page")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL", log), "nothing went wrong behind it", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL).*", log)[:3])
print("all passed" if failed == 0 else f"{failed} failed")
sys.exit(1 if failed else 0)
