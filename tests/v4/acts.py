#!/usr/bin/env python3
"""LMCodes: acts of God: the engine of them, and then the page an administrator sends them from and the page a player works on.  python3 tests/v4/acts.py  (reinstalls the game it is run in, with --world)"""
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
if not c["database"].startswith("mcct_"):
    sys.exit("This wipes the game it is run in. Run it with tests/run.py --only acts.")
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/acts_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "acts_engine.php passes", r.stderr or r.stdout[-300:])


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def token(body, words):
    """the token of the form that has these words in it"""
    return next((re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", f).group(1) for f in re.findall(r"<form.*?</form>", body, re.S) if words in f and "verf" in f), "")


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def broken(body):
    return re.search(r"(Warning|Notice|Deprecated|Fatal error|Parse error)</?b?>?:|Something broke|\{[a-z_]+\}", body) is not None


ACTS = "SELECT COUNT(*) FROM v4_act"
PLAYERS = "SELECT GROUP_CONCAT(CONCAT_WS('/', userid, money, crystals, bankmoney, hospital, jail, gang, location, level) ORDER BY userid) FROM users WHERE user_level <> 0"
STAFF, P = "/staff_acts.php", "/disaster.php"
sql("UPDATE v4_act SET ended = id WHERE ended > 0")
sql("DELETE FROM v4_act_hands")
sql("UPDATE users SET jail = 0, hospital = 0, location = 1, energy = maxenergy, money = 100000 WHERE user_level <> 0")
sql("UPDATE v4_hall_terms SET ousted = 0, closed = 0 WHERE city = 3")
sql("UPDATE v4_hall_fund SET balance = 120000")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a, p, q = (Session(srv.base) for _ in range(3))
    check(all((a.login("admin", "adminpass1")[0], p.login("player1", "playerpass1")[0], q.login("player3", "playerpass3")[0])), "they are in")
    a.get("/index.php"), p.get("/index.php"), q.get("/index.php")

    print("\n# who may send one")
    n = num(ACTS)
    fire = {"do": "send", "kind": "fire", "city": 1, "strength": 2}
    check(p.get(STAFF)[0] == 403 and p.get(STAFF, dict(fire, confirm=1, verf="x"))[0] == 403 and p.get(STAFF + "?a=1")[0] == 403 and num(ACTS) == n, "a player sees none of it, and sends nothing")
    sql("INSERT INTO staff_roles (name, manage_items, view_logs, manage_gangs) VALUES ('Shopkeeper', 1, 1, 1)")
    role = one("SELECT MAX(id) FROM staff_roles")
    sql(f"INSERT INTO users_roles (userid, staff_role) VALUES (2, {role})")
    no, desk = p.get(STAFF)[2], p.get("/staff.php")[2]
    p.get(STAFF, dict(fire, confirm=1, verf="x"))
    check("Not your department" in no and "A great fire" not in no and num(ACTS) == n and "staff_acts" not in desk, "nor does staff who is not an administrator")
    sql(f"DELETE FROM users_roles WHERE staff_role = {role}")
    body = a.get(STAFF)[2]
    check(all(k in body for k in ("A great fire", "An earthquake", "A great storm", "A heatwave", "A hard winter", "A bad harvest", "A gold find", "A comet", "A good year")) and not broken(body), "an administrator has all nine", page_of(body)[:300])
    check("staff_acts.php" in a.get("/staff_residents.php")[2], "and a way in from the residents' page")

    print("\n# asked twice")
    a.get(STAFF, dict(fire, confirm=1))
    a.get(STAFF, dict(fire, confirm=1, verf="nonsense"))
    check(num(ACTS) == n, "nothing is sent without a token")
    look = a.get(STAFF, dict(fire, verf=token(a.get(STAFF)[2], "value='fire'")))[2]
    check(num(ACTS) == n and "Let it happen" in look and "residents live there" in look and re.search(r"name='confirm' value='1'", look) and not broken(look), "it is looked at first, and nothing has happened yet", page_of(look)[:400])
    for bad in ({"city": 999}, {"city": "1 OR 1=1"}, {"city": ""}, {"city[]": 1}, {"kind": "flood"}, {"kind": "", "city": 1}, {"strength": 77}, {"strength": 0}, {"city": 14}):
        send = {**fire, "confirm": 1, **bad, "verf": token(a.get(STAFF)[2], "value='fire'")}
        if "city[]" in bad:
            del send["city"]
        code, _, back = a.get(STAFF, send)
        if code != 200 or num(ACTS) != n or broken(back):
            check(False, f"it is not talked into {bad}", (code, num(ACTS) - n))
            break
    else:
        check(True, "and is not talked into a city, a kind or a strength that is not there")
    look = a.get(STAFF, dict(fire, verf=token(a.get(STAFF)[2], "value='fire'")))[2]
    sure = dict(fire, confirm=1, verf=token(look, "name='confirm'"))
    done = a.get(STAFF, sure)[2]
    fid = num("SELECT MAX(id) FROM v4_act")
    check(num(ACTS) == n + 1 and "A great fire in Harrow Cross" in done and num(f"SELECT ended FROM v4_act WHERE id = {fid}") == 0, "the second time it is meant")
    a.get(STAFF, sure)
    check(num(ACTS) == n + 1 and num("SELECT COUNT(*) FROM stafflog WHERE action = 'Sent an act of God: A great fire in Harrow Cross' AND user = 1") >= 1, "and once, and it is in the staff log")

    print("\n# the page of it")
    # it has burned, and there is something to do, whatever the clock has got round to
    sql(f"UPDATE v4_act SET stage = 'ashes', short = 30, watch = 0, fund = fund + 100000, next = 4000000000, st = JSON_SET(st, '$.x', 1) WHERE id = {fid}")
    sql(f"INSERT INTO v4_act_money (act, way, amount, at) VALUES ({fid}, 'gift', 100000, UNIX_TIMESTAMP())")
    sql(f"INSERT INTO v4_act_blocks (act, cell, harm, worst, fire, need, done) VALUES ({fid}, 1, 60, 60, 2, 12, 0), ({fid}, 5, 30, 30, 2, 6, 0) ON DUPLICATE KEY UPDATE harm = VALUES(harm), worst = VALUES(worst), fire = 2, need = VALUES(need), done = 0")
    page = p.get(P)[2]
    check("A great fire in Harrow Cross" in page and "What you can do" in page and not broken(page), "a player who is there finds it", page_of(page)[:300])
    check("A great fire in Harrow Cross" in p.get("/index.php")[2] or "disaster.php" in p.get("/index.php")[2], "and is told of it at home")
    before = one("SELECT CONCAT(money, '/', energy) FROM users WHERE userid = 2")
    work = {"do": "work", "act": fid, "job": "build", "cell": 1, "done": 0}
    p.get(P, dict(work))
    p.get(P, dict(work, verf="nonsense"))
    check(one("SELECT CONCAT(money, '/', energy) FROM users WHERE userid = 2") == before, "nothing is done without a token")
    p.get(P, dict(work, verf=token(p.get(P)[2], "value='build'")))
    check(num(f"SELECT done FROM v4_act_blocks WHERE act = {fid} AND cell = 1") == 2 and num(f"SELECT harm FROM v4_act_blocks WHERE act = {fid} AND cell = 1") < 60 and one("SELECT CONCAT(money, '/', energy) FROM users WHERE userid = 2") != before and num(f"SELECT SUM(n) FROM v4_act_hands WHERE act = {fid} AND userid = 2") == 1, "a turn is a turn: the block is the better for it, and so are they", sql(f"SELECT * FROM v4_act_hands WHERE act = {fid}"))
    p.get(P, dict(work, verf=token(p.get(P)[2], "value='build'")))
    check(num(f"SELECT SUM(n) FROM v4_act_hands WHERE act = {fid} AND userid = 2") == 1, "the back button does not make it two")
    for bad in ({"job": "nonsense"}, {"cell": 999}, {"act": 999999}, {"act": "1 OR 1=1"}, {"job": "dig"}, {"do": "end"}, {"job": "loot", "cell": -1}, {"done": 9999}):
        code, _, back = p.get(P, {**work, "done": 1, **bad, "verf": token(p.get(P)[2], "value='build'")})
        if code != 200 or broken(back) or num(f"SELECT SUM(n) FROM v4_act_hands WHERE act = {fid} AND userid = 2") != 1:
            check(False, f"nor is it talked into {bad}", (code, page_of(back)[:300]))
            break
    else:
        check(True, "nor is it talked into a job, a block or a fire that is not there")
    had, fund = num("SELECT money FROM users WHERE userid = 2"), num(f"SELECT fund FROM v4_act WHERE id = {fid}")
    for sum_ in ("-5000", "0", "99999999999", "x"):
        p.get(P, {"do": "give", "act": fid, "amount": sum_, "verf": token(p.get(P)[2], "value='give'")})
    check(num("SELECT money FROM users WHERE userid = 2") == had, "nobody gives less than nothing, or more than they have")
    p.get(P, {"do": "give", "act": fid, "amount": 7000, "verf": token(p.get(P)[2], "value='give'")})
    check(num("SELECT money FROM users WHERE userid = 2") == had - 7000 and num(f"SELECT fund FROM v4_act WHERE id = {fid}") == fund + 7000, "what is given goes from one to the other", (had, fund))
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    away = p.get(f"{P}?a={fid}")[2]
    check("You would have to be in" in away and token(away, "value='build'") == "" and token(away, "value='give'") != "", "from another city there is nothing to press but the money")
    sql("UPDATE users SET location = 1, jail = 30 WHERE userid = 2")
    check(p.get(P)[0] in (200, 302) and num(f"SELECT SUM(n) FROM v4_act_hands WHERE act = {fid} AND userid = 2") == 1, "and from a cell none")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")

    print("\n# a Don from somewhere else")
    towns = q.get(f"{P}?a={fid}")[2]
    fund = num("SELECT balance FROM v4_hall_fund WHERE city = 3")
    q.get(P, {"do": "town", "act": fid, "says": "help", "verf": token(towns, "value='town'")})
    check(one(f"SELECT CONCAT(answer, player) FROM v4_act_towns WHERE act = {fid} AND city = 3") == "help2" and num("SELECT balance FROM v4_hall_fund WHERE city = 3") == fund - fund // 10, "a player who is Don next door can send help", sql(f"SELECT * FROM v4_act_towns WHERE act = {fid} AND city = 3"))
    v = token(p.get(P)[2], "value='give'")
    p.get(P, {"do": "town", "act": fid, "says": "none", "verf": v})
    p.get(P, {"do": "don", "act": fid, "city": 1, "first": "open", "percent": 50, "verf": token(p.get(P)[2], "value='give'")})
    check(one(f"SELECT answer FROM v4_act_towns WHERE act = {fid} AND city = 3") == "help" and num("SELECT balance FROM v4_hall_fund WHERE city = 1") >= 120000 * 5 // 10 and token(p.get(P)[2], "value='don'") == "", "and nobody else can say or sign it for them")

    print("\n# every page")
    sql("UPDATE v4_strings SET ended = 1, slot = NULL")
    for kind, city in (("gold", 2), ("cold", 4)):
        back = a.get(STAFF, {"do": "send", "kind": kind, "city": city, "strength": 2, "confirm": 1, "verf": token(a.get(STAFF)[2], f"value='{kind}'")})[2]
    old = num("SELECT MIN(id) FROM v4_act WHERE ended > 0 AND kind = 'quake'")
    check(num("SELECT COUNT(*) FROM v4_act WHERE slot IS NOT NULL") == 3, "three at once", page_of(back)[:300])
    pages = {f"{who}{x}": s.get(x) for who, s, xs in (("", a, (STAFF, f"{STAFF}?a={fid}", f"{STAFF}?a={old}", f"{STAFF}?a=99999", f"{STAFF}?a[]=1")), ("player ", p, (P, f"{P}?a={fid}", f"{P}?a={old}", f"{P}?a=99999", f"{P}?city=2", f"{P}?city=4", f"{P}?b=5", f"{P}?a[]=1", "/weather.php", "/index.php")), ("Don ", q, (P,))) for x in xs}
    check(all(c == 200 and not broken(b) for c, _, b in pages.values()), "every page of it opens", {x: c for x, (c, _, b) in pages.items() if c != 200 or broken(b)})
    much = {x: queries(b) for x, (_, _, b) in pages.items() if "acts" in x or "disaster" in x}
    check(max(much.values()) <= 24, "in 24 queries at most", much)
    seen = " ".join(page_of(b) for x, (_, _, b) in pages.items() if x.startswith(("player", "Don")))
    check(not re.search(r"\b(staff_|sent by|administrator)", seen), "and no page a player sees says who sent it", re.findall(r".{60}\b(?:staff_|sent by|administrator).{40}", seen)[:3])
    phone = p.get("/phone.php")
    check(phone[0] == 200 and not broken(phone[2]), "the phone opens beside it")
    stop = a.get(STAFF)[2]
    for x in sql("SELECT id FROM v4_act WHERE slot IS NOT NULL"):
        a.get(STAFF, {"do": "stop", "id": x[0], "verf": token(a.get(STAFF)[2], "End it now")})
    check(num("SELECT COUNT(*) FROM v4_act WHERE slot IS NOT NULL") == 0 and num(f"SELECT how = 'stopped' FROM v4_act WHERE id = {fid}") == 1 and num("SELECT COALESCE(SUM(fund), 0) FROM v4_act") == 0, "each is ended by its button, and leaves no money behind", sql("SELECT id, kind, ended, how, fund FROM v4_act ORDER BY id DESC LIMIT 3"))
    over = p.get(f"{P}?a={fid}")[2]
    check("It is over" in over and "value='work'" not in over and "value='give'" not in over and "It is quiet" in p.get(P)[2], "afterwards there is nothing to press, and the page is quiet")

    print("\n# the switch")
    alone = "SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Acts of God: %'"
    m = num(alone)
    a.get(STAFF, {"do": "alone", "on": 0, "verf": token(a.get(STAFF)[2], "value='alone'")})
    off = a.get(STAFF)[2]
    a.get(STAFF, {"do": "alone", "on": 1, "verf": token(off, "value='alone'")})
    check("Nothing comes by itself" in off and "They may come by themselves" in a.get(STAFF)[2] and num(alone) == m + 2, "what comes by itself is switched off and on, and the staff log has both")
    check(num("SELECT COUNT(*) FROM v4_power_log WHERE CONCAT(' ', line) REGEXP '[^a-z](staff|administrator|act of god)'") == 0, "and the record still says nothing about it")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
