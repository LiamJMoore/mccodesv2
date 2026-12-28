#!/usr/bin/env python3
"""LMCodes: residents at City Hall: they stand, vote and govern, and a player can beat them.  python3 tests/v4/resident_hall.py  (reinstalls the game it is run in, with --world)"""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '1000' WHERE conf_name = 'resident_target'")
r = php("tools/dev/residents.php", "--days=0.04")
check(int(sql("SELECT COUNT(*) FROM v4_residents WHERE state = 1")[0][0]) >= 900, "and a thousand residents", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
r = php("tests/v4/resident_hall_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_hall_engine.php passes", r.stderr or r.stdout[-300:])

# the page, with player1 in the third city's office and four others at the table
ids = [row[0] for row in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid LIMIT 5")]
week = sql("SELECT conf_value FROM settings WHERE conf_name = 'engine_hall_week'")[0][0]
sql(f"UPDATE v4_hall_terms SET userid = 0, soul = '', party = '', stance = '', stance_at = 0, ousted = 0 WHERE week = '{week}'; DELETE FROM v4_hall_gov")
for city, who, party in ((1, ids[1], "gate"), (2, ids[2], "gate"), (3, 2, ""), (4, ids[3], "door"), (5, ids[4], "lamp")):
    sql(f"UPDATE v4_hall_terms SET userid = {who}, party = '{party}' WHERE city = {city} AND week = '{week}'")
sql(f"INSERT INTO v4_hall_gov (week, state, kind, party, partners, head, seats, outof, began, formed, next, line) VALUES ('{week}', 1, 'coalition', 'gate', 'door', {ids[1]}, 3, 5, 1, UNIX_TIMESTAMP(), 4000000000, 'The Locked Gate and the Back Door govern together.')")
sql("UPDATE users SET level = 20, location = 3, gang = 0 WHERE userid IN (2, 3)")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    body = p.get("/power.php")[2]
    head = re.search(r"<p>Leads the government</p>.*?</div>", body, re.S)
    head = head.group(0) if head else ""
    check(head.count("The Locked Gate") == 1 and ", with The Back Door" in head, "whoever governs does not govern with themselves", head)
    p.get("/cityhall.php")
    most, size = 0, 0
    for city in (1, 2, 3, 14):
        body = p.get(f"/cityhall.php?city={city}")[2]
        n = re.search(r"(\d+) queries", body)
        most, size = max(most, int(n.group(1)) if n else 0), max(size, len(gzip.compress(body.encode("latin-1"))))
        check(not re.search(r"Warning:|Notice:|Fatal error|lights went out", body), f"City Hall in city {city} is whole")
    check(0 < most <= 24 and size <= 24000, "at most 24 queries and 24000 bytes", (most, size))
    body = p.get("/cityhall.php?city=3")[2]
    part = re.search(r"<section class='upper'.*?</section>", body, re.S)
    part = part.group(0) if part else ""
    check("Don of Dons" in part and "govern together" in part and part.count("class='in'") == 3 and "The Low Lamp" in part, "it says who governs, and has a chair for every Don", part[:500])
    check("name='stance'" in part, "a player who is Don has a say")
    check("neither stand nor vote" not in body and "count 3, as much as one player" in body, "and the rules of the count are the ones that are used")
    token = re.search(r"name='verf' value='([^']+)'", part)
    p.get("/cityhall.php?city=3", {"do": "say", "party": "lamp", "stance": "back", "verf": "nonsense"})
    check(sql(f"SELECT party FROM v4_hall_terms WHERE city = 3 AND week = '{week}'")[0][0] == "", "not without the page's own token")
    token = re.search(r"name='verf' value='([^']+)'", p.get("/cityhall.php?city=3")[2])
    said = p.get("/cityhall.php?city=3", {"do": "say", "party": "gate", "stance": "back", "verf": token.group(1) if token else ""})[2]
    check("The others have been told" in said and sql(f"SELECT party FROM v4_hall_terms WHERE city = 3 AND week = '{week}'")[0][0] == "gate", "they pick a party", re.findall(r"data-outcome.{0,300}", said, re.S)[:1])
    check(sql("SELECT seats FROM v4_hall_gov WHERE state = 1")[0][0] == "4", "and the government counts one more chair")
    q = Session(srv.base)
    q.login("player2", "playerpass2")
    body = q.get("/cityhall.php?city=3")[2]
    check("name='stance'" not in body and "class='upper'" in body, "a player who is not Don reads it and has no say")
    check("(resident)" in q.get(f"/cityhall.php?city=1")[2] or "resident" in q.get("/cityhall.php?city=1")[2], "residents carry their mark there")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
