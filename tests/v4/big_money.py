#!/usr/bin/env python3
"""LMCodes: big money among the residents: the page that shows it, taking a side in a robbery, and everything below the page.  python3 tests/v4/big_money.py  (reinstalls the game it is run in, with --world)"""
import concurrent.futures as cf
import gzip
import os
import re
import subprocess
import sys
import tempfile
import urllib.error
import urllib.parse
import urllib.request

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


def fresh():
    c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    return r


def one(q):
    r = sql(q)
    return r[0][0] if r else None


r = fresh()
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/big_money_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "big_money_engine.php passes", r.stderr or r.stdout[-300:])


def press(s, data, number):
    """a side, as js/play.js sends it: with a number for the press"""
    req = urllib.request.Request(s.base + "/follow.php?city=1", data=urllib.parse.urlencode(data).encode(), headers={"X-MCC-Press": number})
    try:
        r = s.open(req, timeout=30)
        return r.status, r.read().decode("latin-1")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("latin-1")


fresh()
tally = tempfile.mkdtemp()                               # what every request asks of the database, posts included, is written down when it is over
with open(os.path.join(tally, "tally.php"), "w") as f:
    f.write("<?php register_shutdown_function(fn () => register_shutdown_function(function () { isset($GLOBALS['db']->num_queries) && file_put_contents(__DIR__ . '/asked', $_SERVER['REQUEST_METHOD'] . ' ' . ($GLOBALS['db']->num_queries - (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0)) . \"\\n\", FILE_APPEND); }));")
with open(os.path.join(tally, "tally.ini"), "w") as f:
    f.write(f"auto_prepend_file={tally}/tally.php\n")
os.environ["PHP_INI_SCAN_DIR"] = os.environ.get("PHP_INI_SCAN_DIR", "") + ":" + tally
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    sql("UPDATE users SET level = 20, user_level = 1, gang = 0, location = 1, energy = 100, maxenergy = 100, hospital = 0, jail = 0 WHERE userid IN (2, 3)")
    seen, broken = [], []

    def look(path, data=None):
        body = p.get(path, data)[2]
        n = re.search(r'class="foot">(\d+) queries', body) or re.search(r"(\d+) queries", body)
        seen.append((int(n.group(1)) if n else 0, len(gzip.compress(body.encode("latin-1"))), path))
        if re.search(r"Warning:|Notice:|Deprecated:|Fatal error|lights went out", body):
            broken.append(path)
        return body

    print("\n# a city with nothing in it")
    body = look("/follow.php")
    check("Nobody to rob" in body and "<svg class='wide'" not in body, "says so")
    for odd in ("?city=999", "?city[]=1", "?city=", "?city=-1", "?city=1%27%22%3E"):
        check("Follow the Money" in look("/follow.php" + odd), f"{odd} is only a city nobody knows")

    print("\n# one where things happen, with names nobody should have been allowed")
    bad = "<b>Rag\\'s</b>"
    for i in range(1, 9):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangSUFF, gangMONEY, gangCRYSTALS, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangCRIME, gangCHOURS, gangAMENT) VALUES ({900 + i}, '{bad if i == 1 else 'Gang ' + str(i)}', '', 'T', '', 60000, 0, 100, 1, 1, 15, 0, 0, '')")
        sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, feud, size, due) VALUES ({900 + i}, 't{i}', 1, 1, 4000000000, 6, 4000000000)")
    now = "UNIX_TIMESTAMP()"
    sql(f"INSERT INTO v4_big_pulse (city, mood, state, since, at, why) VALUES (1, -52, 'slump', {now}, {now}, '[[\"There were 2 robberies\",-34],[\"The Hall gave out work, and paid for it\",16]]')")
    for i in range(1, 31):
        g = 901 + i % 8
        sql(f"INSERT INTO v4_big_flows (at, city, kind, a, a_id, a_name, b, b_id, b_name, money, fear, text) VALUES ({now} - {i * 60}, 1, 'cover', 'firm', {i}, '{bad if i == 1 else 'Shop ' + str(i)}', 'gang', {g}, '{bad if g == 901 else 'Gang ' + str(g - 900)}', {i * 1000}, 40, '{bad} paid.')")
    sql(f"INSERT INTO v4_big_flows (at, city, kind, a, a_id, a_name, b, b_id, b_name, money, fear, text) VALUES ({now}, 1, 'work', 'hall', 1, 'The Hall', 'firm', 30, 'Shop 30', 5, 0, 'Work.')")
    for n in (1, 2, 3):
        sql(f"INSERT INTO v4_big_jobs (id, kind, city, gang, gang_name, target, name, leader, at, due) VALUES ({n}, 'vault', {1 if n < 3 else 2}, 901, '{bad}', {901 + n}, 'Gang {n + 1}', 1, {now}, {now} + 50000)")
    body = look("/follow.php?city=1")
    check("<b>Rag" not in body and "&lt;b&gt;Rag" in body, "markup in a name stays words")
    check("svg class='wide'" in body and "svg class='narrow'" in body, "the drawing is there for a desk and for a telephone")
    for which, most in (("wide", 6), ("narrow", 3)):
        svg = re.search(rf"<svg class='{which}'.*?</svg>", body, re.S)
        svg = svg.group(0) if svg else ""
        check(svg.count("class='k-firm'") == most and "firms.php?f=30'" in svg and svg.count("class='money'") >= 2 and svg.count("class='fear'") >= 1, f"the {which} one has its companies, whoever the Hall paid among them, and lines of both kinds")
    check("in 100" in body and "Bad trade: half the watchmen" in body, "a robbery shows its odds and what makes them")
    check("more" in body and "not drawn" in body, "and it says how many it leaves out")

    print("\n# a side")
    token = re.search(r"name='verf' value='([^']+)'", body)
    check(token is not None, "the form has a token")
    p.get("/follow.php?city=1", {"do": "crew", "job": 1})
    p.get("/follow.php?city=1", {"do": "crew", "job": 1, "verf": "wrong"})
    check(one("SELECT COUNT(*) FROM v4_big_sides") == "0" and one("SELECT energy FROM users WHERE userid = 2") == "100", "without a token nothing happens")
    for data in ({"do": "both", "job": 1}, {"do": "crew", "job": 77}, {"do": "crew", "job": 3}, {"do[]": "crew", "job[]": 1}):
        p.form("/follow.php?city=1", data)
    check(one("SELECT COUNT(*) FROM v4_big_sides") == "0" and one("SELECT energy FROM users WHERE userid = 2") == "100", "nor with a side, a robbery or a city that is not there")
    others = [Session(srv.base) for _ in range(6)]
    tokens = []
    for s in others:                                     # six browsers, so that PHP's own lock on a session does not do the work
        s.login("player1", "playerpass1")
        t = re.search(r"name='verf' value='([^']+)'", s.get("/follow.php?city=1")[2])
        tokens.append(t.group(1) if t else "")
    with cf.ThreadPoolExecutor(6) as pool:
        list(pool.map(lambda x: x[1].get("/follow.php?city=1", {"do": ("crew", "law")[x[0] % 2], "job": 1 + x[0] % 2, "verf": tokens[x[0]]}), enumerate(others)))
    check(all(tokens) and one("SELECT COUNT(*) FROM v4_big_sides WHERE userid = 2") == "1" and one("SELECT energy FROM users WHERE userid = 2") == "90", "six at once make one side and cost one evening's energy", sql("SELECT * FROM v4_big_sides"))
    p.login("player1", "playerpass1")
    body = look("/follow.php?city=1")
    check("You will hear how it went" in body and "taken a side today already" in body, "the page knows which")
    sql("UPDATE v4_big_sides SET day = CURDATE() - INTERVAL 1 DAY")
    body = look("/follow.php?city=1")
    check("You will hear how it went" in body and body.count("name='do' value='crew'") + body.count('name="do" value="crew"') <= 1, "and still knows it after midnight, when another may be taken in the other")
    sql("UPDATE v4_big_sides SET day = CURDATE()")
    q = Session(srv.base)
    q.login("player2", "playerpass2")
    t = re.search(r"name='verf' value='([^']+)'", q.get("/follow.php?city=1")[2])
    code, heads, _ = q.get("/follow.php?city=1", {"do": "law", "job": 77, "verf": t.group(1) if t else ""})
    check(code == 303 and heads.get("Location") == "follow.php?city=1", "a side is taken first and shown after, by another page", (code, heads.get("Location")))
    first, second = (q.get("/follow.php?city=1")[2] for _ in range(2))
    check("Nobody knows of any such business" in first and "Nobody knows of any such business" not in second, "which says how it went, once")
    t = re.search(r"name='verf' value='([^']+)'", second)
    sql("DELETE FROM v4_marks WHERE userid IN (2, 3)")
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES (REPEAT('a', 32), 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()), (REPEAT('a', 32), 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
    job = one("SELECT job FROM v4_big_sides WHERE userid = 2")
    said = q.get("/follow.php?city=1", {"do": "law", "job": job, "verf": t.group(1) if t else ""})[2]
    check(one("SELECT COUNT(*) FROM v4_big_sides") == "1", "a second account at the same computer does not get the other side of the same robbery", said[-300:])

    print("\n# a press, from end to end")
    sql("DELETE FROM v4_big_sides")
    sql("DELETE FROM v4_marks")
    sql("UPDATE users SET energy = 100, lastip = CONCAT('10.2.0.', userid), lastip_login = CONCAT('10.2.0.', userid) WHERE userid IN (2, 3)")
    sql("INSERT INTO v4_big_sides (userid, day, job, side) SELECT userid, CURDATE(), 1, 'law' FROM users WHERE user_level = 0 ORDER BY userid LIMIT 12")
    t = re.search(r"name='verf' value='([^']+)'", q.get("/follow.php?city=1")[2])
    open(os.path.join(tally, "asked"), "w").close()
    code, _ = press(q, {"do": "crew", "job": 1, "verf": t.group(1) if t else ""}, "a" * 20)
    asked = [int(x.split()[1]) for x in open(os.path.join(tally, "asked")) if x.startswith("POST")]
    check(code == 303 and one("SELECT side FROM v4_big_sides WHERE userid = 3") == "crew" and len(asked) == 1 and asked[0] <= 24, "with a dozen others in it, taking a side asks for no more than a page may", (code, asked))
    check("from the doorway opposite" in (one("SELECT card FROM v4_presses WHERE userid = 3 AND n = REPEAT('a', 20)") or ""), "the card is kept, for a player whose signal goes just then")
    code, body = press(q, {"do": "crew", "job": 1, "verf": "whatever"}, "a" * 20)
    check(code == 200 and body.count("from the doorway opposite") == 1, "a press that arrives twice is shown it once", (code, body.count("from the doorway opposite")))
    t = re.search(r"name='verf' value='([^']+)'", q.get("/follow.php?city=1")[2])
    press(q, {"do": "law", "job": 2, "verf": t.group(1) if t else ""}, "b" * 20)
    q.login("player1", "playerpass1")
    body = q.get("/follow.php?city=1")[2]
    check("player1" in body and "Not today" not in body, "and nobody is shown what somebody else was told at the same computer")

    print("\n# the budgets")
    for path in ("/places.php", "/guide.php?topic=bigmoney", "/follow.php?city=1"):
        look(path)
    check(0 < max(s[0] for s in seen) <= 24, "no page asks for more than 24 things", max(seen))
    check(max(s[1] for s in seen) <= 24000, "none is over 24000 bytes on the line", max(s[1] for s in seen))
    check(len(gzip.compress(open(os.path.join(ROOT, "css/page/follow.css"), "rb").read())) <= 9000, "nor its style over 9000")
    check(not broken, "and none is broken", broken)
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
