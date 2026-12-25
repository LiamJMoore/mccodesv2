#!/usr/bin/env python3
"""LMCodes: residents worth fighting: how strong, what they carry, orders on both sides, and medicine.  python3 tests/v4/res2_fights.py  (reinstalls the game it is run in, with --world)"""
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


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = json.loads(php("-r", "require 'config.php'; echo json_encode($_CONFIG);").stdout)
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
check(r.returncode == 0, "a whole world, with shops to fill", r.stdout[-300:] + r.stderr[-300:])
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a, p, q = Session(srv.base), Session(srv.base), Session(srv.base)
    check(a.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0] and q.login("player2", "playerpass2")[0], "logged in")
    p.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    r = php("tests/v4/res2_fights_engine.php")
    print(r.stdout.replace("\nall good\n", "").rstrip())
    check(r.returncode == 0 and "Warning" not in r.stdout, "res2_fights_engine.php passes", r.stderr or r.stdout[-300:])

    # what the player sees: orders left on the page, a turn of a resident's, and the fight afterwards
    x = one("SELECT r.userid FROM v4_residents r WHERE r.state = 1 ORDER BY r.userid LIMIT 1")
    name = one(f"SELECT username FROM users WHERE userid = {x}")
    sql("DELETE FROM v4_fights")
    sql("DELETE FROM v4_fight_orders")
    sql("DELETE FROM v4_resident_bonds")
    sql("DELETE FROM v4_fair")
    sql(f"UPDATE users SET level = 10, maxhp = 550, hp = 550, energy = 30, maxenergy = 30, hospital = 0, jail = 0, location = 1, gang = 0, attacking = 0, equip_primary = 0, equip_secondary = 0, equip_armor = 0, signedup = 1000000000, new_events = 0 WHERE userid IN (2, {x})")
    sql(f"UPDATE userstats SET strength = 270, agility = 270, guard = 270 WHERE userid IN (2, {x})")
    body = p.get("/stance.php")[2]
    check("whether it is a player or one of the city's residents" in body and "do not wait to hear" not in body, "the page says that orders hold for residents too")
    p.form("/stance.php", {"do": "leave", "first": "guard", "hurt": "guard", "them": "hard"}, "/stance.php")
    check(one("SELECT CONCAT(first, hurt, them) FROM v4_fight_orders WHERE userid = 2") == "guardguardhard", "orders are left")
    hour = php("-r", "echo date('G');").stdout
    sql(f"UPDATE v4_residents SET starts = {hour} WHERE userid = {x}")
    sql(f"INSERT INTO v4_resident_bonds (resident, userid, standing, note, hit, revenge, at) VALUES ({x}, 2, -3, 'beat', 0, UNIX_TIMESTAMP() - 60, UNIX_TIMESTAMP())")
    p.get("/index.php")
    php = open(os.path.join(ROOT, "tests", "v4", "res2_fights_engine.php")).read()
    boot = php[php.index("chdir("):php.index("$failed = 0;")]
    r = subprocess.run(["php"], input="<?php\n" + boot.replace("dirname(__DIR__, 2)", "'.'") + f"resident_turn({x});\n", cwd=ROOT, capture_output=True, text=True)
    check(one("SELECT COUNT(*) FROM v4_fights WHERE defender = 2") == "1", "somebody with a score to settle came for them", r.stdout + r.stderr)
    fight = one("SELECT id FROM v4_fights WHERE defender = 2")
    body = p.get("/stance.php")[2]
    check(f"stance.php?fight={fight}" in body and name in body, "it is under who came for you this week, with the resident's mark")
    code, _, body = p.get(f"/stance.php?fight={fight}")
    check(code == 200 and "How your orders held" in body and "Stay behind your guard" in body and name in body and "Watch it from the start" in body, "and can be watched, with how the orders held")
    check(f"stance.php?fight={fight}" in p.get("/events.php")[2], "the message about it links there")
    check("That fight is not in the book" in q.get(f"/stance.php?fight={fight}")[2] and "That fight is not in the book" in a.get(f"/stance.php?fight={fight}")[2], "nobody else can read it")
    check(one("SELECT attacking FROM users WHERE userid = 2") == "0", "the player has no fight to finish")
    a.get("/staff_residents.php")
    sql("INSERT INTO v4_resident_book (day, kind, n, money) VALUES (CURDATE(), 'medicine', 1, -900), (CURDATE(), 'gear', 1, -900) ON DUPLICATE KEY UPDATE n = n + 1")
    body = a.get("/staff_residents.php")[2]
    check("Spent on medicine" in body and "Spent on weapons and coats" in body, "staff see what they spend on both")
    check(re.search(r"From level 8 up they are not all alike", p.get("/helptutorial.php?t=folk")[2]) is not None, "the guide says that some are harder than others")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not [x for x in log.splitlines() if "Residents:" in x or "fault" in x or "PHP Warning" in x], "and the server had nothing to say about it", log[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
