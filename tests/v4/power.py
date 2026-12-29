#!/usr/bin/env python3
"""LMCodes: the pecking order: who runs the place, the record of it, and tools/dev/society.php.  python3 tests/v4/power.py  (needs a fresh game from tools/dev/setup.php)"""
import glob
import gzip
import json
import os
import re
import subprocess
import sys
import tempfile

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


r = subprocess.run(["php", "tests/v4/power_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "power_engine.php passes", r.stderr or r.stdout[-300:])

print("The government")
have = php("echo function_exists('hall_government') ? 1 : 0;") == "1"
ids = [int(x[0]) for x in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid LIMIT 100, 5")]
week = php("echo turf_week();")
sql("DELETE FROM v4_hall_terms")
for city, who in ((1, ids[0]), (2, ids[1]), (3, 2)):
    sql(f"INSERT INTO v4_hall_terms (city, week, userid, policy) VALUES ({city}, '{week}', {who}, 'steady')")
sql(f"INSERT INTO v4_resident_sway (userid, clout, peak) VALUES ({ids[0]}, 1000, 1000) ON DUPLICATE KEY UPDATE clout = 1000")
if not have:                                                    # whatever shape the other file gives it
    shapes = {
        "a party's name for a seat": "['userid' => %d, 'name' => 'A', 'party' => 'Reds', 'coalition' => ['Blues'], 'seats' => [1 => 'Reds', 2 => 'Blues'], 'since' => 5]" % ids[0],
        "a row for a seat": "['userid' => %d, 'name' => 'A', 'party' => 'Reds', 'coalition' => 'Blues', 'seats' => [['city' => 1, 'party' => 'Reds'], ['city' => 2, 'party' => 'Blues', 'colour' => '#123456']], 'since' => 5]" % ids[0],
        "keys and a list of parties": "['userid' => %d, 'name' => 'A', 'party' => 'r', 'coalition' => ['b'], 'parties' => ['r' => ['name' => 'Reds'], 'b' => ['name' => 'Blues']], 'seats' => [1 => ['party' => 'r'], 2 => ['party' => 'b']]]" % ids[0],
        "nothing but numbers": "['seats' => [1 => 7, 2 => 8]]", "nothing": "[]"}
    for what, shape in shapes.items():
        g = json.loads(php("function hall_government(): array { return %s; } echo json_encode(power_government());" % shape))
        named = "number" not in what and what != "nothing"
        check(len(g["seats"]) == int(one("SELECT COUNT(*) FROM cities")) and g["seats"]["1"]["don"] == ids[0] and g["seats"]["3"]["player"] is True and g["party"] == ("Reds" if named else "") and g["parties"] == ({"Reds": 1, "Blues": 1} if named else [])
              and g["coalition"] == (["Blues"] if named else []) and g["seats"]["1"]["colour"] != g["seats"]["2"]["colour"] * named, f"told as {what}, it is read the same", g)
g = json.loads(php("echo json_encode(power_government());"))
check(g["seats"]["2"]["don"] == ids[1] and len(g["seats"]) == int(one("SELECT COUNT(*) FROM cities")), "every city is there")

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    sql("UPDATE users SET level = 20 WHERE userid = 2")
    print("The page")
    p.get("/power.php")                                         # the first page of a new game winds a good many clocks
    code, _, body = p.get("/power.php")
    page = page_of(body)
    check(code == 200 and not BAD.search(body) and "The Pecking Order" in page, "it opens")
    check(queries(body) <= 24, "in 24 queries at most", queries(body))
    check(len(gzip.compress(body.encode("latin-1", "replace"))) <= 24000, "and 24,000 bytes", len(gzip.compress(body.encode("latin-1", "replace"))))
    check(page.count("cityhall.php?city=") >= int(one("SELECT COUNT(*) FROM cities")) and "class='ours'" in page and "A player" in page, "every city has its hall, and a player's is marked as a player's")
    check("You run Vesper" in page or f"You run {one('SELECT cityname FROM cities WHERE cityid = 3')}" in page, "it says where you stand")
    check("viewuser.php?u=" in page and "gangs.php?action=view&amp;ID=" in page and "firms.php?f=" in page, "people, gangs and companies are links")
    dead = [h for h in set(re.findall(r"href='([a-z]+\.php)", page)) if not os.path.isfile(os.path.join(ROOT, h))]
    check(dead == [], "to pages that are there", dead)
    text = re.sub(r"<[^>]+>", " ", page)
    names = [x[0].replace(" (resident)", "") for x in sql(f"SELECT username FROM users WHERE userid IN (SELECT userid FROM v4_resident_sway WHERE clout > 0) OR userid IN ({ids[0]}, {ids[1]})")]
    check(all(re.search(re.escape(n) + r"\s+\(?resident\)?", text) for n in names if n in text) and any(n in text for n in names), "a resident is marked wherever the page names one", [n for n in names if n in text])
    check("<b>" not in re.findall(r"Line \d+ (.{0,20})", page)[0] and "&lt;b&gt;" in page, "a line of the record is words and not HTML")
    print("The record")
    b = page_of(p.get("/power.php?f=gang")[2])
    check("f-gang'" in b and "f-hall'" not in b and "f-firm'" not in b, "by what it is about")
    b = page_of(p.get("/power.php?all=1&p=2")[2])
    check("w1 " in b and "Page 2 of" in b and "pw-gov" not in b, "the second page is only the record")
    for odd in ("f=nonsense", "p=-4", "p=99999999", "f[]=x&p[]=2", "all=%27"):
        code, _, b = p.get("/power.php?" + odd)
        check(code == 200 and not BAD.search(b), f"?{odd} is a page like any other", code)
    print("Elsewhere")
    b = page_of(p.get(f"/viewuser.php?u={ids[0]}")[2])
    check("<dt>Power</dt>" in b and "runs " in b.lower() and "the pecking order" in b, "a profile says what they hold", re.findall(r"<dt>Power</dt>.{0,300}", b))
    check(all("power.php'" in page_of(p.get(at)[2]) for at in ("/residents.php", "/explore.php", "/hub.php?at=people")), "the lodging house, the city and the menu lead to it")
    check("power.php" in p.get("/helptutorial.php?q=clout")[2] or "t=order" in p.get("/helptutorial.php?q=clout")[2], "and so does the guide")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    sql("UPDATE settings SET conf_value = '9000' WHERE conf_name = 'resident_target'")
    b = page_of(a.get("/staff_residents.php")[2])
    check("Who has the power" in b and "of their money is with ten of them" in b and re.search(r"still to come", b) and "a few a minute" not in b, "the staff see how it is spread, and how many are to come", re.findall(r"sr-held.{0,200}", b))
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL", log), "nothing went wrong behind them", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL).*", log)[:3])

print("Living fast")
own = tempfile.mkdtemp()                             # a folder of its own: another game on this machine may be living fast as well
sql("UPDATE settings SET conf_value = '200' WHERE conf_name = 'resident_target'")
sql("DELETE FROM v4_power_log")
word = php("$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1'); echo json_encode(string_pull('trade', ['city' => 1, 'strength' => 1], 1));")
god = php("$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1'); echo json_encode(god_do('bless', (int)$db->value('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid` LIMIT 1'), 1));")
check(god.startswith('{"ok":true,'), "and is kind to somebody, which goes on for days", god)
check(word.startswith('{"ok":true,'), "somebody on the staff pulls a string, whose work is only done while there is one", word)
sql("UPDATE v4_harrow SET rock = 1 WHERE id = 1")
sql("UPDATE v4_rock_pipes SET open = 1 WHERE kind = 'people'")             # the pipes under the rock are only looked after while one is open
sql("UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid = 2")
php("among_wake(2);")
check(sql("SELECT 1 FROM v4_among_me WHERE userid = 2 AND next > 0")[0][0] == "1", "a player was about on the first day, and the residents who look after players have one to look after")
now = int(php("echo time();"))
r = subprocess.run(["php", "tools/dev/society.php", "--days=9", "--tick=60", "--turns=40", "--every=4", "--again=1"], cwd=ROOT, env=dict(os.environ, TMPDIR=own), capture_output=True, text=True, errors="replace")
out = r.stdout
check(r.returncode == 0 and "did not come back well" not in out and r.stderr == "", "nine days go by", (r.stderr[-300:], out[-500:]))
check(out.count("========") == 3 and "after 4 days" in out and "after 9 days: today" in out and "Most powerful:" in out and "Money:" in out and "What the work took" in out, "with a report every four and one at the end")
half = re.search(r"after 4 days: (\w+ \d+ \w+).*\nCity time: +(\w+ \d+ \w+)", out)
check(half and half.group(1) == half.group(2), "and half way it is told by the city's own calendar", half and half.groups())
steps = php("echo implode(' ', array_keys($GLOBALS['mcc_resident_steps']));").split()
lost = [s for s in steps if not re.search(rf"^  {s} +\d+ times", out, re.M)]
check(lost == [], "every piece of work there is has been done, whoever's it is", lost)
check(int(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_clock_at'")) <= int(php("echo time();")) and int(one("SELECT MAX(at) FROM v4_resident_news")) <= int(php("echo time();")), "it ends today and not later")
check(int(one(f"SELECT COUNT(DISTINCT week) FROM v4_hall_terms WHERE week <= '{week}'")) >= 2 and one("SELECT conf_value FROM settings WHERE conf_name = 'engine_hall_week'") == php("echo turf_week();"), "with a Monday behind it", sql("SELECT week, COUNT(*) FROM v4_hall_terms GROUP BY week"))
check(os.listdir(own) == [], "and clears up after itself", os.listdir(own))
sql("UPDATE users SET user_level = 1 WHERE user_level = 0 ORDER BY userid LIMIT 60")
r = subprocess.run(["php", "tools/dev/society.php", "--days=1"], cwd=ROOT, capture_output=True, text=True)
check("no game to move the clocks of" in r.stdout and "Ready in" not in r.stdout, "a game with people in it is left alone", r.stdout)
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
