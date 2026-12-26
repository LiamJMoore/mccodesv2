#!/usr/bin/env python3
"""LMCodes: the strings an administrator can pull among the residents: the engine, and then the page and the gate of a player who is Don.  python3 tests/v4/strings.py  (reinstalls the game it is run in, with --world)"""
import concurrent.futures as cf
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
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("DELETE FROM settings WHERE conf_name = 'engine_acts_alone'")
sql("INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_acts_alone', '0', 'string')")        # no fire of its own accord in the weeks this plays through: a city that burns cannot be flooded
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/strings_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "strings_engine.php passes", r.stderr or r.stdout[-300:])

words = open(os.path.join(ROOT, "engine/strings/words.php"), "rb").read()
check(all(b < 128 for b in words) and b" staff" not in words.split(b"return [")[1].lower(), "the lines are plain letters, and none of them says who asked for it")
long = [x for x in re.findall(r"'((?:[^'\\]|\\.)*)'", words.decode().split("return [")[1]) if len(x) > 190]
check(not long, "and none is too long to print", long)


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def token(body, words):
    """the token of the form that has these words in it"""
    return next(re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", f).group(1) for f in re.findall(r"<form.*?</form>", body, re.S) if words in f and "verf" in f)


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


STRINGS = "SELECT COUNT(*) FROM v4_strings"
PLAYERS = "SELECT GROUP_CONCAT(CONCAT_WS('/', userid, money, crystals, bankmoney, hospital, jail, gang, location, level) ORDER BY userid) FROM users WHERE user_level <> 0"
P = "/staff_strings.php"
print("\n# the page")
sql("UPDATE v4_strings SET ended = 1, slot = NULL")
sql("UPDATE users SET jail = 0, hospital = 0")
sql("UPDATE v4_hall_terms SET ousted = 0, closed = 0 WHERE city = 3")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a, b, p, q = (Session(srv.base) for _ in range(4))
    check(all((a.login("admin", "adminpass1")[0], b.login("admin", "adminpass1")[0], p.login("player1", "playerpass1")[0], q.login("player3", "playerpass3")[0])), "they are in")
    n, was = num(STRINGS), one(PLAYERS)
    trade = {"do": "pull", "kind": "trade", "city": 1, "strength": 1}
    check(p.get(P)[0] == 403 and p.get(P, dict(trade, verf="x"))[0] == 403 and p.get(P + "?v=money")[0] == 403 and num(STRINGS) == n, "a player sees none of it")
    sql("INSERT INTO staff_roles (name, manage_items, view_logs, manage_gangs) VALUES ('Shopkeeper', 1, 1, 1)")
    role = one("SELECT MAX(id) FROM staff_roles")
    sql(f"INSERT INTO users_roles (userid, staff_role) VALUES (2, {role})")
    no, desk = p.get(P)[2], p.get("/staff.php")[2]
    p.get(P, dict(trade, verf="x"))
    check("Not your department" in no and "Flood a city" not in no and num(STRINGS) == n and "Not your department" in p.get(P + "?v=money")[2] and "staff_strings" not in desk, "nor does staff who is not an administrator")
    sql(f"DELETE FROM users_roles WHERE staff_role = {role}")
    body = a.get(P)[2]
    check("The Strings" in body and all(k in body for k in ("Flood a city", "Spread a sickness", "Take out a gang", "Bring down the government", "Send the police round")) and 'href="staff_strings.php"' in body.replace("'", '"'), "an administrator has all of the strings, and a way in from the menu")
    check("staff_strings.php" in a.get("/staff_residents.php")[2], "and one from the residents' page")
    a.get(P, dict(trade))
    a.get(P, dict(trade, verf="nonsense"))
    check(num(STRINGS) == n, "nothing is pulled without a token")
    logs = num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Pulled a string%'")

    t1, t2 = token(a.get(P)[2], "value='trade'"), token(b.get(P)[2], "value='trade'")
    with cf.ThreadPoolExecutor(2) as pool:
        got = list(pool.map(lambda x: x[0].get(P, dict(trade, verf=x[1]))[2], ((a, t1), (b, t2))))
    check(num(STRINGS) == n + 1 and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Pulled a string%'") == logs + 1 and sum("It is done" in g for g in got) == 1, "two administrators at the same moment pull it once, and it is logged once", [num(STRINGS) - n] + [page_of(g)[:300] for g in got])
    tid = num("SELECT MAX(id) FROM v4_strings")
    a.get(P, dict(trade, verf=t1))
    check(num(STRINGS) == n + 1, "the same form sent again does nothing")
    body = a.get(P)[2]
    a.get(P, {"do": "stop", "id": tid, "verf": token(body, "Leave it alone again")})
    check(num(f"SELECT ended FROM v4_strings WHERE id = {tid}") > 0 and f"?s={tid}" in a.get(P)[2], "the button ends it, and it is in the list of what is over")

    print("\n# asked twice")
    n = num(STRINGS)
    flood = {"do": "pull", "kind": "flood", "city": 1}
    body = a.get(P, dict(flood, verf=token(a.get(P)[2], "value='flood'")))[2]
    check(num(STRINGS) == n and "residents live there" in body and "name='confirm' value='1'" in body, "a flood is looked at first, and nothing has happened yet", [num(STRINGS) - n, re.findall(r"<[^>]*(?:notice|data-outcome)[^>]*>.*?</", body, re.S)[:3], sql("SELECT id, kind, slot, ended FROM v4_strings WHERE slot IS NOT NULL"), sql("SELECT home, COUNT(*) FROM v4_residents WHERE state = 1 GROUP BY home")])
    for bad in ({"city": 999}, {"city": "1 OR 1=1"}, {"city": ""}, {"city[]": 1}, {"kind": "earthquake"}, {"kind": "gang", "a": 999999, "strength": 3}, {"kind": "gang", "a": 1, "strength": 77}):
        code, _, back = a.get(P, {**flood, "city": 999, **bad, "confirm": 1, "verf": token(a.get(P)[2], "value='flood'")})
        if code != 200 or num(STRINGS) != n or "Warning" in back:
            check(False, f"it is not talked into {bad}", (code, num(STRINGS) - n))
            break
    else:
        check(True, "and is not talked into a city, a gang or a kind that is not there")
    body = a.get(P, dict(flood, verf=token(a.get(P)[2], "value='flood'")))[2]
    a.get(P, dict(flood, confirm=1, verf=token(body, "name='confirm'")))
    fid = num("SELECT MAX(id) FROM v4_strings WHERE kind = 'flood'")
    check(num(STRINGS) == n + 1 and num(f"SELECT ended FROM v4_strings WHERE id = {fid}") == 0, "the second time it is meant")
    body = a.get(P)[2]
    check("st-water" in body and body.count("st-gate'") == num(f"SELECT COUNT(*) FROM v4_string_gates WHERE string = {fid}") and "Let the water out" in body and "One of those is on already" in body, "the water is on the page, with a gate for every other city")
    # two hours of the count, whatever the clock has got round to
    sql("DELETE FROM v4_string_eco")
    for back, much in ((1, 100), (2, 90)):
        sql(f"INSERT INTO v4_string_eco (hour, city, folk, res_money, firms) SELECT UNIX_TIMESTAMP() DIV 3600 - {back}, cityid, {much}, {much}000, 3 FROM cities UNION ALL SELECT UNIX_TIMESTAMP() DIV 3600 - {back}, 0, {much} * 14, {much}000 * 14, 42")
    # and something else going on beside it: the page is at its dearest then
    a.get(P, {"do": "pull", "kind": "scandal", "city": 2, "verf": token(a.get(P)[2], "value='scandal'")})
    pages = {x: a.get(P + x) for x in ("", "?v=money", "?v=money&c=folk&city=1", "?v=money&c=nonsense&city=99", f"?s={fid}", f"?s={tid}", "?s=99999")}
    check(all(c == 200 and "Warning" not in b and "Fatal" not in b and "Deprecated" not in b for c, _, b in pages.values()), "every page of it opens", {x: c for x, (c, _, b) in pages.items()})
    check(all(queries(b) <= 24 for _, _, b in pages.values()), "in 24 queries at most", {x: queries(b) for x, (_, _, b) in pages.items()})
    story = page_of(pages[f"?s={fid}"][2])
    check(all(x in story for x in ("Before and now", "Whose word counts", "Who is rich", "The cities", "Gangs of residents", "What the others said", "On the record since")) and "(resident)" in story, "one of them has the city before it and now, and residents keep their mark")
    check("City by city" in pages["?v=money"][2] and "<polyline" in pages["?v=money"][2] and all(f">{x}<" in pages["?v=money"][2] for (x,) in sql("SELECT cityname FROM cities")), "the money has every city and a line")

    print("\n# a player who is Don")
    hall = q.get("/cityhall.php?city=3")[2]
    check("are at the gate" in hall and "are at the gate" not in q.get("/cityhall.php?city=2")[2] and "are at the gate" not in p.get("/cityhall.php?city=3")[2], "the Don has a word to say, in their own city and nobody else does", page_of(hall)[:300])
    q.get("/cityhall.php?city=3", {"do": "gate", "says": "guard", "verf": token(hall, "value='gate'")})
    check(num(f"SELECT player FROM v4_string_gates WHERE string = {fid} AND city = 3") < 2, "nobody can be shot at on a player's word")
    q.get("/cityhall.php?city=3", {"do": "gate", "says": "shut", "verf": token(q.get("/cityhall.php?city=3")[2], "value='gate'")})
    check(one(f"SELECT CONCAT(answer, player) FROM v4_string_gates WHERE string = {fid} AND city = 3") == "shut2", "what they say is done", one(f"SELECT CONCAT(answer, player) FROM v4_string_gates WHERE string = {fid} AND city = 3"))
    v = re.search(r"name='verf' value='([^']+)'", p.get("/cityhall.php?city=3")[2])
    p.get("/cityhall.php?city=3", {"do": "gate", "says": "in", "verf": v.group(1) if v else ""})
    check(one(f"SELECT answer FROM v4_string_gates WHERE string = {fid} AND city = 3") == "shut", "and nobody else can say it for them")
    a.get(P, {"do": "stop", "id": fid, "verf": token(a.get(P)[2], "Let the water out")})
    body = a.get(P)[2]
    check("Going home, or not" in body and "Let the water out" not in body and num(f"SELECT ended FROM v4_strings WHERE id = {fid}") == 0, "the water can be let out, and is gone from the page at once", page_of(body)[:300])
    check(one(PLAYERS) == was, "and no player is a dollar, a bed or a gang the worse for any of it", (was, one(PLAYERS)))
    check(num("SELECT COUNT(*) FROM v4_power_log WHERE CONCAT(' ', line) LIKE '% staff %' OR line LIKE '%administrator%'") == 0, "nor does the record say who asked for it", sql("SELECT kind, line FROM v4_power_log WHERE CONCAT(' ', line) LIKE '% staff %' OR line LIKE '%administrator%'"))

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
