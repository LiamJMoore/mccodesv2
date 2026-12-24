#!/usr/bin/env python3
"""The machine that runs the grid: its rules (up_operator_engine.php), then the real page, with several browsers and several
players at once, and a database from before it.  python3 tests/v4/up_operator.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PAGE = "/operator.php"
P1, P2, P3 = ("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3")        # users 2, 3 and 4
TABLES = ("v4_operator", "v4_operator_people", "v4_operator_votes", "v4_operator_lists", "v4_operator_checks", "v4_operator_log")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def engine(*args):
    r = subprocess.run(["php", "tests/v4/up_operator_engine.php", ROOT, *map(str, args)], cwd=ROOT, capture_output=True, text=True)
    return r.stdout + r.stderr


def token(html, do):
    """the token of the form that does this: every form on the page has its own"""
    for form in re.findall(r"<form.*?</form>", html, re.S):
        if f"name='do' value='{do}'" in form:
            m = re.search(r"name='verf' value='([^']+)'", form)
            return m.group(1) if m else ""
    return ""


def act(s, do, **post):
    return s.get(PAGE, dict(post, do=do, verf=token(s.get(PAGE)[2], do)))[2]


def at_once(srv, jobs):
    """each (who, do, form) from a browser of its own, all sent at the same moment"""
    ready = []
    for who, do, form in jobs:
        s = Session(srv.base)
        s.login(*who)
        ready.append((s, dict(form, do=do, verf=token(s.get(PAGE)[2], do))))
    gate, out = threading.Barrier(len(ready)), []

    def go(s, form):
        gate.wait()
        out.append(s.get(PAGE, form)[2])
    ts = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def clean():
    for t in TABLES:
        sql(f"DELETE FROM {t}")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name IN ('engine_operator', 'engine_operator_left')")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_operator_due'")
    sql("DELETE FROM v4_residents")
    sql("DELETE FROM events")
    sql("UPDATE users SET level = 12, money = 1000, crystals = 0, energy = 100, maxenergy = 100, hospital = 0, jail = 0 WHERE userid IN (2, 3, 4)")


def upgrade(srv):
    """a game from before all this: no tables, no settings, the step not had"""
    for t in TABLES:
        sql(f"DROP TABLE {t}")
    sql("DELETE FROM settings WHERE conf_name LIKE 'engine_operator%'")
    had = [n for n in one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'").split(",") if n != "375"]
    sql(f"UPDATE settings SET conf_value = '{','.join(had)}' WHERE conf_name = 'engine_schema_steps'")
    before = num("SELECT COUNT(*) FROM users")
    s = Session(srv.base)
    check(s.login(*P1)[0] and s.get("/index.php")[0] == 200, "a game from before it opens as ever")
    check(all(num(f"SELECT COUNT(*) FROM {t}") == 0 for t in TABLES) and num("SELECT COUNT(*) FROM settings WHERE conf_name LIKE 'engine_operator%'") == 3 and num("SELECT COUNT(*) FROM users") == before, "and has its tables and settings, each once")
    check(num("SELECT conf_value FROM settings WHERE conf_name = 'engine_operator_due'") > time.time() + 3600, "and nothing begins until some hours after")
    sql(f"UPDATE settings SET conf_value = '{','.join(had)}' WHERE conf_name = 'engine_schema_steps'")
    s.get("/index.php")
    check(num("SELECT COUNT(*) FROM settings WHERE conf_name LIKE 'engine_operator%'") == 3, "the step run twice is the step run once")
    html = s.get(PAGE)[2]
    check("Good evening" in html and num("SELECT COUNT(*) FROM v4_operator") == 1 and "0 of 3 sheets" in html, "the first to look in begins it")


def page(srv):
    clean()
    at = [threading.Thread(target=engine, args=("tick",)) for _ in range(4)]
    [t.start() for t in at]
    [t.join() for t in at]
    check(num("SELECT COUNT(*) FROM v4_operator") == 1, "four at once begin one commission between them")
    s, p2 = Session(srv.base), Session(srv.base)
    s.login(*P1)
    p2.login(*P2)
    season, day, answer, other = engine("sheet", 2).split()
    html = s.get(PAGE)[2]
    check("What is always true of a good one" in html and "disabled" in html[html.index("id='question'"):html.index("id='line'")] and "You had it" not in html, "somebody new sees the sheet, the rules, and a question they can not answer yet")
    check(f"value='{answer}'" in html and "The rows come to" not in html and "rated for " in html, "and no word of what is wrong with it")

    # what a browser may not decide
    act(s, "read", season=season, day=int(day) - 1, row=answer)
    act(s, "read", season=season, day=day, row="<b>")
    act(s, "read", season=int(season) + 1, day=day, row=answer)
    s.get(PAGE, {"do": "read", "season": season, "day": day, "row": answer})
    act(s, "say", season=season, chapter=1, pick="a")
    act(s, "list", season=season, chapter=1, first="hill", last="ward")
    act(s, "take", season=season)
    s.get(PAGE, {"do": "lever", "lever": "turn", "at": f"{season}.1.on"})
    check(all(num(f"SELECT COUNT(*) FROM {t}") == 0 for t in TABLES[1:5]) and sql("SELECT money, crystals, energy, chapter FROM users, v4_operator WHERE userid = 2") == [["1000", "0", "100", "1"]], "yesterday's sheet, no sheet, another season's, no token, a voice before a sheet, a strip too early, the staff's lever: nothing happens")

    at_once(srv, [(P1, "read", {"season": season, "day": day, "row": answer, "money": 999999, "cost": 0}) for _ in range(6)])
    pay = num("SELECT money FROM users WHERE userid = 2") - 1000
    check(0 < pay < 1000 and num("SELECT energy FROM users WHERE userid = 2") == 96 and sql("SELECT days, caught FROM v4_operator_people") == [["1", "1"]] and num("SELECT signed FROM v4_operator") == 1, "one sheet handed in from six browsers at once is read once, paid once, at the game's price", pay)
    html = s.get(PAGE)[2]
    check("You had it" in html and "name='row'" not in html, "and is on the page as it was handed in")
    _, _, _, wrong = engine("sheet", 3).split()
    html = act(p2, "read", season=season, day=day, row=wrong)
    check("It was not that" in html and num("SELECT money FROM users WHERE userid = 3") == 1000 and sql("SELECT days, caught FROM v4_operator_people WHERE userid = 3") == [["1", "0"]], "a wrong one is told what it was, and has still been read")

    # voices
    html = s.get(PAGE)[2]
    check("voices, " not in html, "how it stands is not shown to somebody who has not said")
    at_once(srv, [(P1, "say", {"season": season, "chapter": 1, "pick": "ab"[i % 2]}) for i in range(6)] + [(P2, "say", {"season": season, "chapter": 1, "pick": "b"})])
    check(num("SELECT COUNT(*) FROM v4_operator_votes") == 2, "seven voices at once from two players are two voices")
    act(s, "say", season=season, chapter=1, pick="x")
    act(s, "say", season=season, chapter=2, pick="a")
    html = act(s, "say", season=season, chapter=1, pick="a")
    check(sql("SELECT chapter, userid, pick FROM v4_operator_votes ORDER BY userid") == [["1", "2", "a"], ["1", "3", "b"]] and "This is what you said" in html and "The Hospital" in html and re.search(r"1 of them players", html) is not None, "it can be changed, only to an answer that there is, and only in the chapter that is open")
    at_once(srv, [(P1, "line", {"season": season, "chapter": 1, "n": i % 3}) for i in range(6)])
    check(len(one("SELECT card FROM v4_operator_people WHERE userid = 2")) == 2, "six answers on one line at once: it writes down one")
    act(s, "list", season=season, chapter=1, first="docks", last="docks")
    html = act(s, "list", season=season, chapter=1, first="docks", last="ward")
    check(sql("SELECT userid, first, last FROM v4_operator_lists") == [["2", "docks", "ward"]] and re.search(r"name='first' value='docks' required checked", html) is not None, "their list is down, and shows")

    # escaping, and somebody who has gone
    sql("UPDATE users SET username = '<i>x</i>' WHERE userid = 2")
    sql(f"INSERT INTO v4_operator_log (season, at, tone, userid, text) VALUES ({season}, UNIX_TIMESTAMP(), 'good', 2, '<script>bad()</script>'), ({season}, UNIX_TIMESTAMP(), 'good', 99999, 'has gone')")
    html = p2.get(PAGE)[2]
    sql("UPDATE users SET username = 'player1' WHERE userid = 2")
    check("<i>x</i>" not in html and "<script>bad()" not in html and "&lt;script&gt;bad()" in html and "Somebody has gone" in html, "names and lines are written out, not run, and somebody who is gone does not break it")
    for ask in ("hz", "me", "dark", "want", "lie", "six", "<script>", ""):
        code, _, html = s.get(f"{PAGE}?ask={ask}")
        if code != 200 or "id='says'" not in html or "<script>'" in html or "{" in html[html.index("id='says'"):html.index("id='says'") + 900]:
            check(False, f"it answers {ask}", html[html.index("id='says'"):][:400] if "id='says'" in html else code)
            break
    else:
        check(True, "it has an answer to everything it can be asked, and none to anything else")
    html = p2.get(f"{PAGE}?ask=me")[2]
    check("player1" not in html[html.index("id='says'"):html.index("op-asks")], "and tells nobody about somebody else")
    check("href='operator.php'" in s.get("/index.php")[2], "the home page has its question")

    # the page turned by several at once, by staff, and by nobody else
    sql(f"UPDATE v4_operator SET chapter_began = chapter_began - 9 * 86400, chapter_ends = {int(time.time()) - 5}")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_operator_due'")
    at = [threading.Thread(target=engine, args=("tick",)) for _ in range(4)]
    [t.start() for t in at]
    [t.join() for t in at]
    check(num("SELECT chapter FROM v4_operator") == 2 and num("SELECT COUNT(*) FROM v4_operator_log WHERE tone = 'turn'") == 2, "a page that four of them turn at once is turned once", sql("SELECT chapter FROM v4_operator"))
    html = act(s, "say", season=season, chapter=1, pick="b")
    check(one("SELECT pick FROM v4_operator_votes WHERE userid = 2 AND chapter = 1") == "a", "a form left open since the last chapter changes nothing that was counted")
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    act(boss, "lever", lever="turn", at=f"{season}.1.on")
    check(num("SELECT chapter FROM v4_operator") == 2, "staff with an old page do not turn two")
    at_once(srv, [(("admin", "adminpass1"), "lever", {"lever": "turn", "at": f"{season}.2.on"})])
    check(num("SELECT chapter FROM v4_operator") == 3, "staff can turn the page")
    act(boss, "lever", lever="stop")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_operator'") == "off" and "Nobody at the desk" in s.get(PAGE)[2] and "operator.php" not in s.get("/index.php")[2].split("class='home'")[-1].split("</main>")[0], "or stop it, and then it is nowhere")
    act(boss, "lever", lever="start")
    check(num("SELECT COUNT(*) FROM v4_operator") == 2 and num("SELECT COUNT(*) FROM v4_operator WHERE state = 'on'") == 1 and "Tonight&#039;s sheet" in s.get(PAGE)[2].replace("Tonight's", "Tonight&#039;s"), "and start another")

    # the end, and what it leaves
    sql(f"UPDATE v4_operator SET state = 'rest', ending = 'two', chapter = 6, closed_at = {int(time.time())}, picks = '{{\"4\":{{\"pick\":\"a\",\"share\":60,\"close\":false}}}}' ORDER BY id DESC LIMIT 1")
    new = num("SELECT MAX(id) FROM v4_operator")
    sql(f"UPDATE settings SET conf_value = '{new}:governor:rest:6:0:50:60::0:two' WHERE conf_name = 'engine_operator'")
    sql(f"UPDATE settings SET conf_value = '{int(time.time()) + 86400}' WHERE conf_name = 'engine_operator_due'")
    sql(f"INSERT INTO v4_operator_people VALUES ({new}, 2, 7, 5, '1k2k', 0), ({new}, 3, 4, 4, '', 0)")
    html = s.get(PAGE)[2]
    check("Two Signatures" in html and "Take the strip" in html and "Take the strip" not in p2.get(PAGE)[2], "at the end there is the ending, and a strip for whoever was there for it")
    at_once(srv, [(P1, "take", {"season": new, "gold": 500}) for _ in range(6)])
    p2.get(PAGE, {"do": "take", "season": new, "verf": "x"})
    check(sql("SELECT crystals FROM users WHERE userid IN (2, 3) ORDER BY userid") == [["3"], ["0"]], "taken six times at once it is taken once")
    sql("DELETE FROM v4_operator_log")
    sql("DELETE FROM v4_operator_people")
    sql(f"UPDATE v4_operator SET picks = NULL, cuts = NULL WHERE id = {new}")
    check(s.get(PAGE)[0] == 200 and "Two Signatures" in s.get(PAGE)[2], "with every other table empty the page still stands")


def waiting(srv):
    """several who all asked for the page to be turned while somebody else had the lock"""
    clean()
    ready = [Session(srv.base) for _ in range(3)]
    for s, who in zip(ready, (P1, P2, P3)):
        s.login(*who)
        s.get("/index.php")

    def all_wait(jobs):
        hold = subprocess.Popen(["php", "tests/v4/up_operator_engine.php", ROOT, "hold"], cwd=ROOT)
        time.sleep(0.6)
        ts = [threading.Thread(target=j) for j in jobs]
        [t.start() for t in ts]
        [t.join() for t in ts]
        hold.wait()
    all_wait([lambda s=s: s.get(PAGE) for s in ready])
    check(sql("SELECT chapter, state FROM v4_operator") == [["1", "on"]] and num("SELECT COUNT(*) FROM v4_operator_log") == 1, "the first three to look in, all at once, begin it and do not turn a page", sql("SELECT chapter, state FROM v4_operator"))
    bosses = [Session(srv.base) for _ in range(3)]
    for b in bosses:
        b.login("admin", "adminpass1")
    now = one("SELECT CONCAT(id, '.1.on') FROM v4_operator")
    verf = [token(b.get(PAGE)[2], "lever") for b in bosses]
    all_wait([lambda b=b, v=v: b.get(PAGE, {"do": "lever", "lever": "turn", "at": now, "verf": v}) for b, v in zip(bosses, verf)])
    check(num("SELECT chapter FROM v4_operator") == 2, "three staff who turn the same page turn it once", num("SELECT chapter FROM v4_operator"))
    act(bosses[0], "lever", lever="start")
    check(num("SELECT chapter FROM v4_operator") == 2 and num("SELECT COUNT(*) FROM v4_operator") == 1, "starting what is running does nothing")
    engine("late")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_operator'") == "off" and num("SELECT COUNT(*) FROM v4_operator") == 1, "and what staff have stopped is not begun again by a page that is older than that")


def main():
    left = int(engine("night") or 0)
    if left < 240:
        time.sleep(left + 2)              # a sheet belongs to a day: do not begin one that is about to end
    with Server(int(os.environ.get("MCC_TEST_PORT", 18790))) as srv:
        s = Session(srv.base)
        check(s.login(*P1)[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
        out = engine()
        print(out.strip(), flush=True)
        check("operator done" in out and "FAIL" not in out and "Warning" not in out, "the rules hold")
        r = subprocess.run(["php", "tools/dev/operator_sim.php", "600"], cwd=ROOT, capture_output=True, text=True)
        check(r.returncode == 0, "it pays what it should, all six endings happen, and one player does not decide for everybody", r.stdout + r.stderr)
        upgrade(srv)
        page(srv)
        waiting(srv)
    print("\nMargin has everything in hand." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
