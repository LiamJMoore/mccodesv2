#!/usr/bin/env python3
"""LMCodes: pages that tell the truth about residents: a gang for a newcomer, the day on the city page, a word about you, and players'
money apart from theirs.  python3 tests/v4/res2_pages.py  (needs a fresh game from tools/dev/setup.php)"""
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


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def cost(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1)), len(gzip.compress(body.encode("latin-1")))


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_places_old'")
    p, a = Session(srv.base), Session(srv.base)
    p.login("player1", "playerpass1")
    a.login("admin", "adminpass1")
    sql("UPDATE users SET level = 1, gang = 0, location = 1 WHERE userid = 2")
    sql("DELETE FROM v4_resident_book")
    b = p.get("/welcome.php")[2]
    check("No gang has a place open" in b, "with no gang anywhere the page says so")
    check("city-today" not in p.get("/explore.php")[2], "and the city page says nothing of residents who are not there")

    php("for ($n = 0; $n < 60; $n++) { resident_arrive($n); } for ($i = 0; $i < 20; $i++) { resident_gangs_form(60); }")
    gang = one("SELECT gang FROM v4_resident_gangs WHERE charter = 'lamps'")
    b = p.get("/welcome.php")[2]
    row = re.search(rf"<li><div><b><a href='gangs.php\?action=view&amp;ID={gang}'.*?</li>", b, re.S)
    check(row and "(residents)" in row.group(0) and "Run by residents" in row.group(0) and "seen this week" not in row.group(0) and "Any level" in row.group(0), "a lone player at level 1 is offered a gang residents run, and told so", row and row.group(0))
    check("mate.php" not in b.split("<h4>The chat</h4>")[1].split("</section>")[0], "nobody is sent to a door that is shut at their level")
    b = p.get(f"/gangs.php?action=apply&ID={gang}")[2]
    form = next((f for f in re.findall(r"<form\b.*?</form>", b, re.S) if "<textarea" in f), "")
    names = dict(re.findall(r"<input type='hidden' name='(\w+)' value='([^']*)'", form))
    names[re.search(r"<textarea[^>]*name='(\w+)'", form).group(1) if form else "application"] = "I can hold a ladder."
    p.get("/" + (re.search(r"action='([^']+)'", form).group(1).replace("&amp;", "&") if form else ""), names)
    check(one(f"SELECT COUNT(*) FROM applications WHERE appUSER = 2 AND appGANG = {gang}") == "1", "and one press and a line later has asked to join it", form[:500])
    check(one("SELECT COUNT(*) FROM v4_gang h JOIN v4_resident_gangs x USING (gang) WHERE h.open > 0") == "0", "no card of theirs says it is a players' gang looking for people")
    sql("DELETE FROM applications")
    sql("UPDATE users SET level = 2 WHERE userid = 2")
    b = p.get("/welcome.php")[2]
    check("mate.php" in b.split("<h4>The chat</h4>")[1].split("</section>")[0], "from level 2 a quiet chat has somewhere else to go")
    n, size = cost(b)
    check(n <= 24 and size <= 24000, f"welcome.php: {n} queries, {size} bytes")

    sql("DELETE FROM v4_resident_book")
    sql("INSERT INTO v4_resident_book (day, kind, n, money) VALUES (CURDATE(), 'wages', 62, 41200), (CURDATE(), 'fights', 9, 0), (CURDATE(), 'arrived', 60, 999999)")
    b = p.get("/explore.php")[2]
    check("62 shifts worked for $41,200, 9 fights." in b and "999,999" not in b, "the city page has their day in one line", re.findall(r"<p class='quiet city-today.*?</p>", b))
    check(b.count("city-today") == 1 and not any("city-today" in p.get("/explore.php?" + q)[2] for q in ("see=all", "see=map", "d=market")), "there and nowhere else")
    n, size = cost(p.get("/explore.php")[2])
    check(n <= 24 and size <= 24000, f"explore.php: {n} queries, {size} bytes")

    b = a.get("/staff_dashboard.php")[2]
    b = a.get("/staff_dashboard.php")[2]
    part = re.search(r"<section class='db-money'>.*?</section>", b, re.S)
    check(part and part.group(0).count("<dt>") == 4, "staff have four figures for players' money", part and part.group(0))
    check("Players&#39; money" in a.get("/staff.php")[2], "and the desk says whose money it draws")
    check("Rent paid to players" in a.get("/staff_residents.php")[2], "rent is among what residents have paid")
    check("db-money" not in p.get("/staff_dashboard.php")[2], "players do not see it")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL", log), "and nothing went wrong behind the pages", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL).*", log)[:3])

out = subprocess.run(["php", os.path.join(ROOT, "tests", "v4", "res2_pages_engine.php")], capture_output=True, text=True, cwd=ROOT)
print((out.stdout + out.stderr).strip())
failed += 0 if out.returncode == 0 else 1
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
