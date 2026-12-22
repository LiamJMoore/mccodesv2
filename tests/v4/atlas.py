#!/usr/bin/env python3
"""The ready-made city with everything in it: the data makes sense, installs whole, and the pages can show it.

    python3 tests/v4/atlas.py        (reinstalls the game it is run in, with --world)
"""
import html
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, config, sql  # noqa: E402

failed = 0
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE)"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def rows(q):
    return [tuple(r) for r in sql(q)]


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def data():
    global failed
    r = php("tests/v4/atlas_data.php")
    print(r.stdout, end="")
    failed += r.stdout.count("FAIL  ")
    check(r.returncode == 0 and r.stdout.count("ok    ") + r.stdout.count("FAIL  ") == 17 and not r.stderr, "every question about the data was asked", r.stdout[-300:] + r.stderr)
    r = php("tools/dev/economy.php")
    days = re.search(r"Level 100 after (\d+) days", r.stdout)
    waits = re.search(r"nearest of the three: ([\d.]+) days", r.stdout)
    check(r.returncode == 0 and days and 300 <= int(days.group(1)) <= 900, "a steady player who does nothing but the basics gets to level 100 in one to two and a half years", r.stdout[-300:] + r.stderr)
    check(waits and float(waits.group(1)) <= 30, "and is never more than a month from the next thing worth buying", waits and waits.group(0))


def installed(w):
    items = {i[1]: (i[2], i[3], len(i[4]), (i[5] or {}).get("weapon", 0) if isinstance(i[5], dict) else 0, (i[5] or {}).get("armor", 0) if isinstance(i[5], dict) else 0) for i in w["items"].values()}
    there = {html.unescape(r[0]): tuple(int(float(x)) for x in r[1:]) for r in rows("SELECT itmname, itmbuyprice, itmsellprice, CHAR_LENGTH(itmdesc), weapon, armor FROM items")}
    check(items == there, "every item is in the game with the price, strength and text it was given", [k for k in items if items[k] != there.get(k)][:8])
    crimes = {c[0]: (c[1], c[2], c[4]) for g in w["crimes"].values() for c in g}
    there = {html.unescape(r[0]): (int(r[1]), int(r[2]), int(r[3])) for r in rows("SELECT crimeNAME, crimeBRAVE, crimeSUCCESSMUNY, crimeJAILTIME FROM crimes")}
    check(crimes == there, "so is every crime", [k for k in crimes if crimes[k] != there.get(k)][:8])
    houses = {(h[1], h[2]) for h in w["houses"]}
    check(houses == {(int(r[0]), int(r[1])) for r in rows("SELECT hPRICE, hWILL FROM houses")}, "and every house")
    check(sum(len(s[3]) for s in w["shops"]) == int(sql("SELECT COUNT(*) FROM shopitems")[0][0]) and int(sql("SELECT COUNT(*) FROM shopitems LEFT JOIN items ON itmid = sitemITEMID LEFT JOIN shops ON shopID = sitemSHOP WHERE itmid IS NULL OR shopID IS NULL")[0][0]) == 0, "every shelf is stocked")
    stories = " ".join(r[0] for r in rows("SELECT CONCAT(crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT) FROM crimes"))
    check("&amp;#" not in stories and "\\'" not in stories, "no story is escaped twice")


def pages(srv, w):
    s = Session(srv.base)
    ok, said = s.login("player1", "playerpass1")
    check(ok, "a player logs in", said)
    s.get("/index.php")
    sql("UPDATE users SET level = 100, money = 2000000000, brave = 203, maxbrave = 203, energy = 210, maxenergy = 210, will = 100, maxwill = 100, hp = 5050, maxhp = 5050, hospital = 0, jail = 0, location = 1 WHERE userid = 2")

    def look(path):
        code, head, body = s.get(path)
        bad = re.search(BAD, body)
        return html.unescape(body), None if code == 200 and not bad else (path, code, head.get("Location"), bad.group(0) if bad else "")
    broken, missing = [], []

    def see(path, names):
        body, wrong = look(path)
        broken.extend([wrong] if wrong else [])
        missing.extend((path, n) for n in names if n not in body)
        return body
    shop = {(int(r[1]), html.unescape(r[2])): r[0] for r in rows("SELECT shopID, shopLOCATION, shopNAME FROM shops")}
    for city in (int(k) for k in w["cities"]):
        sql(f"UPDATE users SET location = {city} WHERE userid = 2")
        see("/shops.php", [x[1] for x in w["shops"] if x[0] == city])
        for x in w["shops"]:
            if x[0] == city:
                see(f"/shops.php?shop={shop[city, x[1]]}", [w["items"][k][1] for k in x[3]])
        if city in (1, 6, 9, 14):
            see("/battletent.php", [b[0] for b in w["bots"]])
            see("/explore.php", [])
            see("/monorail.php", [c[0] for k, c in w["cities"].items() if int(k) != city])
    check(not broken, "the shops in all fourteen cities open, and the map, monorail and battle tent in four of them", broken)
    check(not missing, "every shop shows all it sells, the monorail goes everywhere and the tent names every bot", missing)
    broken, missing = [], []
    see("/criminal.php", [c[0] for g in w["crimes"].values() for c in g])
    see("/estate.php", [h[0] for h in w["houses"] if h[2] > 100])
    see("/education.php", [c[0] for c in w["courses"]])
    see("/job.php", [j[0] for j in w["jobs"]])
    see("/craft.php", [r[0] for r in w["recipes"]])
    for table, col, path in (("jobs", "jID", "/job.php?interview="),):
        for r in rows(f"SELECT {col} FROM {table}"):
            see(path + r[0], [])
    check(not broken, "crimes, estate, school, jobs and the workshop open without an error", broken)
    check(not missing, "and show everything there is", missing)
    # one of everything in the bag
    broken, missing = [], []
    sql("DELETE FROM inventory WHERE inv_userid = 2; INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) SELECT itmid, 2, 1 FROM items")
    see("/inventory.php", [i[1] for i in w["items"].values()])
    for r in rows("SELECT itmid FROM items WHERE itmid % 9 = 1"):
        see("/iteminfo.php?ID=" + r[0], [])
    check(not broken and not missing, "a bag with one of everything opens and lists it all", (broken, missing[:6]))


def main():
    data()
    c = config()
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
    check(r.returncode == 0 and "Ready-made city" in r.stdout, "it installs into an empty game", r.stdout + r.stderr)
    if r.returncode:
        return
    w = json.loads(php("-r", "require 'engine/world/World.php'; echo json_encode(world_data());").stdout)
    with Server(int(os.environ.get("MCC_TEST_PORT", "8799"))) as srv:
        installed(w)
        pages(srv, w)


main()
print("\n" + (f"{failed} FAILED" if failed else "all passed"))
sys.exit(1 if failed else 0)
