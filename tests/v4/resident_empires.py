#!/usr/bin/env python3
"""LMCodes: how residents come by companies, and the list of them.  python3 tests/v4/resident_empires.py  (needs a fresh game from tools/dev/setup.php)"""
import html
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


def text(page):
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", page)))


r = subprocess.run(["php", "tests/v4/resident_empires_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_empires_engine.php passes", r.stderr or r.stdout[-300:])


def php(code):
    """A line of the game's own, with everything loaded: the same start as the engine check."""
    boot = open(os.path.join(ROOT, "tests", "v4", "resident_empires_engine.php")).read().split("$db = new database();")[0].replace("dirname(__DIR__, 2)", repr(ROOT))
    out = subprocess.run(["php", "-r", boot[5:] + "$db = new database(); $db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']); $db->connect(); " + code], cwd=ROOT, capture_output=True, text=True, errors="replace")
    return out.stdout + out.stderr


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    sql("DELETE FROM v4_firms")
    sql("UPDATE users SET level = 60, money = 90000000, location = 1 WHERE userid = 2")
    sql("UPDATE users SET level = 60, hospital = 0, jail = 0 WHERE user_level = 0")
    p.form("/business.php", {"do": "open", "kind": "garage", "name": "Real People"}, "/business.php?k=garage")
    print(php("for ($i = 0; $i < 75; $i++) { resident_firm_open(array_keys(MCC_RESIDENT_FIRM_TRADE)[$i % 14]); }").strip())
    there = int(sql("SELECT COUNT(*) FROM v4_firms WHERE state = 'open'")[0][0])
    first = html.unescape(p.get("/firms.php?t=all")[2])
    second = html.unescape(p.get("/firms.php?t=all&p=2")[2])
    check(there == 76 and first.count("(residents)</b>") == 39 and second.count("(residents)</b>") == 36, "forty to a page, and a second page", [there, first.count("(residents)</b>"), second.count("(residents)</b>")])
    check(-1 < first.find("Real People") < first.find("(residents)</b>") and "Real People" not in second, "players' companies stand first of all")
    check("Page 1 of 2" in text(first) and "p=2" in first, "with a way from one to the other", text(first)[-300:])
    check("Page" not in text(html.unescape(p.get("/firms.php?t=all&k=rig")[2])).split("Wants")[-1], "a short list has no pages")
    names = {n for (n,) in sql("SELECT name FROM v4_firms WHERE npc = 1")}
    check(len(names) == 75 and all(n in first + second for n in names), "every one of them is on it")
    for url in ("/firms.php?t=all&p=99", "/firms.php?t=hiring&p=-3", "/firms.php?t=sale&p=2", "/firms.php?t=trades"):
        st, _, b = p.get(url)[:3]
        check(st == 200 and "LMCodes fault" not in b and "Something broke" not in b, f"{url} is there")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
