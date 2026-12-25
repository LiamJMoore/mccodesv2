#!/usr/bin/env python3
"""LMCodes: residents who found gangs of their own, and the pages with a lot of them.  python3 tests/v4/resident_rise.py  (reinstalls the game it is run in, with --world)"""
import gzip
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
sql("UPDATE settings SET conf_value = '600' WHERE conf_name = 'resident_target'")
r = php("tools/dev/residents.php", "--days=0.03")
check(int(sql("SELECT COUNT(*) FROM v4_residents WHERE state = 1")[0][0]) >= 600, "six hundred residents", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/resident_rise_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_rise_engine.php passes", r.stderr or r.stdout[-300:])

# a hundred and fifty gangs, one of them with two hundred people in it, on every page that has gangs on it
sql("DELETE FROM gangs; DELETE FROM v4_resident_gangs; DELETE FROM v4_gang; DELETE FROM gangwars; UPDATE users SET gang = 0")
sql("; ".join(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ({3000 + i}, 'Gang number {i} (residents)', 'They keep minutes.', 'G{i}', {60 + i}, 0, 0, {300 if i == 0 else 9}, '')" for i in range(150)))
sql("; ".join(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, due, feud, members, near) VALUES ({3000 + i}, '+10g0u{3000 + i:06d}', {i % 9 + 1}, 1, 2000000000, 2000000000, {200 if i == 0 else 2}, 30)" for i in range(150)))
sql("INSERT INTO v4_gang (gang, week) SELECT gang, '' FROM v4_resident_gangs")
who = [r[0] for r in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid LIMIT 498")]
sql(f"UPDATE users SET gang = 3000 WHERE userid IN ({', '.join(who[:200])})")
sql("; ".join(f"UPDATE users SET gang = {3001 + i} WHERE userid IN ({who[200 + 2 * i]}, {who[201 + 2 * i]})" for i in range(149)))
sql("UPDATE gangs g SET gangPRESIDENT = (SELECT MIN(userid) FROM users u WHERE u.gang = g.gangID)")
sql("UPDATE users SET level = 60, user_level = 2, gang = 3000 WHERE userid = 2")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    slow, big, broken = [], [], []

    def look(path):
        p.get(path)                                          # the first look of the day draws things up: what the page itself costs is the next one
        body = p.get(path)[2]
        n = re.search(r"(\d+) queries", body)
        if n is None or int(n.group(1)) > 24:
            slow.append((path, n and n.group(1)))
        size = len(gzip.compress(body.encode("latin-1", "replace")))
        if size > 24000:
            big.append((path, size))
        if re.search(r"Warning:|Notice:|Fatal error|lights went out", body):
            broken.append(path)
        return body

    body = look("/residents.php")
    listed = re.search(r"<ul class='rs-gangs'>(.*?)</ul>", body, re.S)
    check(listed and listed.group(1).count("<li>") == 20 and "of 150." in body, "the residents' page has twenty of them, and says how many there are")
    body = look("/gangs.php?action=view&ID=3001")
    check("Gang number 1" in body and "Level 16." in body, "one they founded has a page like the others, and says who it takes", re.findall(r"Level \d+\.", body)[:3])
    for path in ("/gangcentral.php", "/gangcentral.php?p=3", "/gangcentral.php?fit=1", "/gangs.php?action=view&ID=3000", "/pacts.php", "/spy.php", "/siege.php", "/turf.php", "/stats.php", "/halloffame.php", "/yourgang.php"):
        look(path)
    for act in ("house", "members", "vault", "warview", "ladder", "log", "atklogs", "staff"):
        look(f"/yourgang.php?action={act}")
    # and for the president of a players' gang, who may start on any of them
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (2999, 'The Real People', 'x', 'REAL', 200, 2, 2, 10, '')")
    sql("INSERT INTO v4_gang (gang, week) VALUES (2999, ''); UPDATE users SET gang = 2999 WHERE userid = 2")
    for path in ("/yourgang.php?action=warview", "/yourgang.php?action=ladder", "/yourgang.php", "/pacts.php", "/spy.php", "/siege.php", "/gangs.php?action=view&ID=3000"):
        look(path)
    ladder = look("/yourgang.php?action=ladder")
    check("The Real People" in ladder and "Gang number" not in ladder, "the ladder of the best gangs is the players' own")
    war = look("/yourgang.php?action=warview")
    check("Gang number" in war, "but any gang of theirs can be fought", len(war))
    check(not slow, "with a hundred and fifty gangs no page asks for more than 24 things", slow)
    check(not big, "nor is more than 24,000 bytes", big)
    check(not broken, "and none is broken", broken)
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
