#!/usr/bin/env python3
"""Nameplates, subjects at school, your edge and a new level: the rules (plates_engine.php), then the pages, and buying from several browsers at once."""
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


r = subprocess.run(["php", "tests/v4/plates_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "plates done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too

with Server(int(os.environ.get("MCC_TEST_PORT", 8196))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("DELETE FROM v3_perks WHERE userid = 2; UPDATE users SET crystals = 200, level = 20, exp = 0, money = 500, course = 0, jail = 0, hospital = 0 WHERE userid = 2; UPDATE users SET jail = 0, hospital = 0 WHERE userid = 3")
    page = s.get("/plates.php")[2]
    check(all(w in page for w in ("Rooftops", "To be earned", "For gold", "Royal Box")), "plates.php lists what is yours, what can be earned and what is for sale")
    s.get("/plates.php", {"do": "buy", "plate": "neon", "verf": "nope"})
    check(num("SELECT crystals FROM users WHERE userid = 2") == 200, "a forged form buys nothing")
    ready, out = [], []
    for _ in range(4):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, re.search(r"name='verf' value='([^']+)'", b.get("/plates.php")[2]).group(1)))
    gate = threading.Barrier(len(ready))

    def go(b, key):
        gate.wait()
        out.append(b.get("/plates.php", {"do": "buy", "plate": "neon", "verf": key})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT crystals FROM users WHERE userid = 2") == 110 and num("SELECT COUNT(*) FROM v3_perks WHERE userid = 2 AND perk = 'plate:neon'") == 1, "four browsers at once buy it once", num("SELECT crystals FROM users WHERE userid = 2"))
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    sql("UPDATE users SET jail = 30 WHERE userid = 2")
    jail = other.get("/jail.php")[2]
    sql("UPDATE users SET jail = 0, hospital = 30 WHERE userid = 2")
    ward = other.get("/hospital.php")[2]
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    worn = re.search(r"<span class='plate' style='background-image:url\(images/plates/neon.svg\?\d+\)'><span>player1</span></span>", other.get("/userlist.php")[2])[0]
    where = {"jail": jail, "hospital": ward, **{p: other.get(f"/{p}.php")[2] for p in ("userlist", "usersonline", "halloffame")}}
    check(all(worn in b for b in where.values()) and "images/plates/neon.svg" in other.get("/viewuser.php?u=2")[2], "everybody else sees it in jail, in hospital, in the lists and on the profile", [k for k, b in where.items() if worn not in b])
    check("PHP" not in "".join(where.values()), "with no errors")

    page = s.get("/education.php")[2]
    n = num("SELECT COUNT(*) FROM courses")
    check(page.count("<details class='subject") == 2 and len(re.findall(r"aria-label='(?:Enrol|Too dear|Busy)", page)) + page.count("class='had'") == n, "the school has a room for each subject, with every course in one of them", page.count("class='had'"))
    course = re.search(r"name='course' value='(\d+)'", page).group(1)
    key = re.search(r"class='play[^>]*><input type='hidden' name='verf' value='([^']+)'", page).group(1)
    page = s.get("/education.php", {"course": course, "verf": key})[2]
    check("You are enrolled" in page and "You are on this now" in page and num("SELECT course FROM users WHERE userid = 2") == int(course), "and a course can be begun from there")

    sql("REPLACE INTO v3_perks (userid, perk, value, bought) VALUES (2, 'school:guard', '1', 1)")
    page = s.get("/edge.php")[2]
    check("What school taught you" in page and "Better guard" in page, "edge.php says where a bonus comes from")

    sql("UPDATE users SET exp = 900000, level = 14 WHERE userid = 2")
    first, second = s.get("/criminal.php")[2], s.get("/criminal.php")[2]
    check("class='lvup'" in first and "Level 15" in first and "Enforcer" in first, "a level opens the next page")
    check("Level 15" not in second, "and is not shown again")

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
