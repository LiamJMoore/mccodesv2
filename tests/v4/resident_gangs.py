#!/usr/bin/env python3
"""LMCodes: the residents' gangs: ten of them, a player who joins one, their wars and how they end.  python3 tests/v4/resident_gangs.py  (reinstalls the game it is run in, with --world)"""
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
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '1000' WHERE conf_name = 'resident_target'")
r = php("tools/dev/residents.php", "--days=0.04")
check(sql("SELECT COUNT(*) FROM v4_resident_gangs")[0][0] != "0", "there are gangs", r.stdout[-300:] + r.stderr[-300:])
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    sql("UPDATE users SET level = 60, user_level = 2, gang = 0 WHERE userid = 2")
    sql("UPDATE v4_resident_gangs SET due = UNIX_TIMESTAMP() + 86400")
    most, broken = (0, ""), []

    def look(path):
        global most
        body = p.get(path)[2]
        n = re.search(r"(\d+) queries", body)
        if n and int(n.group(1)) > 24:                       # the first look of the week draws up the ladder and the slate: what the page itself costs is the next one
            n = re.search(r"(\d+) queries", p.get(path)[2])
        most = max(most, (int(n.group(1)) if n else 0, path))
        if re.search(r"Warning:|Notice:|Fatal error|lights went out", body):
            broken.append(path)
        return body

    gang, near = sql("SELECT gang, city FROM v4_resident_gangs WHERE charter NOT IN ('choir') ORDER BY gang LIMIT 1")[0]
    choir = sql("SELECT gang FROM v4_resident_gangs WHERE charter = 'choir'")
    if choir:
        check("they would say no" in look(f"/gangs.php?action=view&ID={choir[0][0]}"), "a gang that wants to know people first says so on its page")
    body = look(f"/gangs.php?action=view&ID={gang}")
    check("Ask to join" in body and "run by residents" in body and "they would say no" not in body, "another takes applications, and says who runs it")
    token = re.search(r"name='tk' value='([^']+)'", body)
    said = p.get(f"/gangs.php?action=apply&ID={gang}", {"application": "I can hold a ladder.", "tk": token.group(1) if token else ""})[2]
    check(sql("SELECT COUNT(*) FROM applications WHERE appUSER = 2")[0][0] == "1", "a letter goes in", re.findall(r"data-outcome.{0,300}", said, re.S)[:1])
    check("They answer within the half hour" in look("/gangcentral.php?view=letters"), "and the page of letters says when to expect an answer")
    sql(f"UPDATE v4_resident_gangs SET due = 1 WHERE gang = {gang}")
    php("tests/v4/resident_gangs_round.php")
    check(sql("SELECT gang FROM users WHERE userid = 2")[0][0] == gang, "they are in")
    check("was accepted" in look("/events.php") and "Congrats" not in look("/events.php"), "and were told")
    for act in ("", "house", "building", "armoury", "members", "vault", "wars", "ladder", "events", "forums"):
        look("/yourgang.php" + (f"?action={act}" if act else ""))
    body = look("/yourgang.php?action=members")
    check("Never seen" not in body and body.count("(resident)") + body.count(">resident<") >= 5, "the members' page does not call residents missing")
    for path in ("/gangcentral.php", "/residents.php", "/pacts.php", "/spy.php", "/siege.php", "/turf.php", f"/gangs.php?action=view&ID={gang}"):
        look(path)
    check(0 < most[0] <= 24, "no page asks for more than 24 things", most)
    check(not broken, "and none is broken", broken)
    sql("UPDATE users SET gang = 0, user_level = 1 WHERE userid = 2")

r = php("tests/v4/resident_gangs_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_gangs_engine.php passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
