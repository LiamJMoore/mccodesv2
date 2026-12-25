#!/usr/bin/env python3
"""LMCodes: companies residents run, and the players who work in them.  python3 tests/v4/resident_firms.py  (needs a fresh game from tools/dev/setup.php)"""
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


r = subprocess.run(["php", "tests/v4/resident_firms_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "resident_firms_engine.php passes", r.stderr or r.stdout[-300:])


def php(code):
    """A line of the game's own, with everything loaded: the same start as the engine check."""
    boot = open(os.path.join(ROOT, "tests", "v4", "resident_firms_engine.php")).read().split("/** Writes down")[0].replace("dirname(__DIR__, 2)", repr(ROOT))
    out = subprocess.run(["php", "-r", boot[5:] + "$db = new database(); $db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']); $db->connect(); " + code], cwd=ROOT, capture_output=True, text=True, errors="replace")
    return out.stdout + out.stderr


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    for t in ("v4_firms", "v4_firm_staff", "v4_firm_asks", "v4_firm_owed", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET level = 40, hospital = 0, jail = 0 WHERE user_level = 0")
    sql("UPDATE users SET level = 5, money = 0, laston = UNIX_TIMESTAMP(), location = 1 WHERE userid = 2")
    print(php("resident_firm_open('garage'); resident_firm_open('stand');").strip())
    firm, name = sql("SELECT id, name FROM v4_firms WHERE kind = 'garage'")[0]
    page = p.get("/firms.php")[2]
    check(html.escape(name, quote=False).replace("'", "&#39;") in page or name in html.unescape(page), "a player alone in the city finds companies on the list", text(page)[:400])
    check("Pays you up to $" in page and "run by the computer" in page and "somebody like you" not in page, "with what they pay, and who runs them")
    page = p.get(f"/firms.php?f={firm}")[2]
    paid = php("echo resident_post_wage('garage', 'mechanic', 5);").strip()
    check("computer plays the owner" in page and f"Mechanic, ${int(paid):,} a day" in html.unescape(page), "its page says so, and what you would get", paid)
    check('type="number"' not in page and "type='number'" not in page, "there is nothing to haggle over")
    body = p.form("/firms.php", {"do": "ask", "n": firm, "post": "mechanic", "f": firm, "x": "9999"}, f"/firms.php?f={firm}")[0][2]
    check("no more" in body and sql("SELECT COUNT(*) FROM v4_firm_asks")[0][0] == "0", "a wage put into the form by hand is turned down", text(body)[:300])
    body = p.form("/firms.php", {"do": "ask", "n": firm, "post": "mechanic", "f": firm, "x": "0"}, f"/firms.php?f={firm}")[0][2]
    check("within half an hour" in body and [list(x) for x in sql("SELECT userid, wage FROM v4_firm_asks")] == [["2", paid]], "asking takes one press", text(body)[:300])
    p.get("/firms.php", {"do": "drop", "n": sql("SELECT id FROM v4_firm_asks")[0][0], "f": firm})
    check(sql("SELECT COUNT(*) FROM v4_firm_asks")[0][0] == "1", "and nothing is done without the page's own token")
    sql("UPDATE v4_firm_asks SET at = at - 1300")
    print(php("$m = ['firm' => PHP_INT_MAX]; resident_firms_step($m);").strip())
    check(sql("SELECT firm, post, wage FROM v4_firm_staff WHERE userid = 2")[0][1] == "mechanic", "and the owner says yes")
    page = p.get("/firms.php?t=post")[2]
    check(name in html.unescape(page) and "Mechanic at" in text(page), "the post has its page", text(page)[:300])
    page = p.get(f"/business.php?f={firm}&t=crew")[2]
    check("Who is here" in page and "have never been asked" in page, "and so have the people one works with", text(page)[:300])
    check("You start at" in p.get("/events.php")[2], "and word of it is among the events")
    page = p.get(f"/firms.php?f={firm}")[2]
    check("Your post here" in page and "Ask for a post" not in page, "who works there is not asked again")
    sql(f"UPDATE v4_firms SET day = day - 1 WHERE id = {firm}")
    sql("UPDATE v4_firm_staff SET since = since - 172800")
    php("$m = ['firm' => PHP_INT_MAX]; resident_firms_step($m);")
    check(sql("SELECT money FROM users WHERE userid = 2")[0][0] == paid, "the wage comes at midnight", sql("SELECT money FROM users WHERE userid = 2"))
    leave = p.form("/firms.php", {"do": "leave"}, "/firms.php?t=post")[0][2]
    check(sql("SELECT COUNT(*) FROM v4_firm_staff WHERE userid = 2")[0][0] == "0", "and one can leave", text(leave)[:300])
    sql("UPDATE v4_firms SET hiring = ''")
    check("not taking anybody on" in p.get(f"/firms.php?f={firm}")[2], "one with no card in the window says so")
    sql("UPDATE users SET level = 60, money = 90000000 WHERE userid = 2")
    p.form("/business.php", {"do": "open", "kind": "garage", "name": "Real People"}, "/business.php?k=garage")
    page = p.get("/firms.php?t=all")[2]
    check(0 < page.find("Real People") < page.find("(residents)</b>"), "players' companies stand first", [page.find("Real People"), page.find("(residents)</b>")])
    for url in ("/firms.php?t=trades", "/firms.php?k=garage", "/job.php", "/business.php"):
        st, _, b = p.get(url)[:3]
        check(st == 200 and "LMCodes fault" not in b and "Something broke" not in b, f"{url} is there")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
