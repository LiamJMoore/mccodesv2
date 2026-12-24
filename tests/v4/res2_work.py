#!/usr/bin/env python3
"""LMCodes: work going today, through the real pages (engine/mods/ResidentWork.php).  python3 tests/v4/res2_work.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")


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


def work(body):
    m = re.search(r"<section class='rs-work' id='work'>.*?</section>", body, re.S)
    return m.group(0) if m else ""


def heading(body):
    m = re.search(r"data-outcome='\w+'.*?<h4>(.*?)</h4>", body, re.S)
    return m.group(1) if m else ""


def job():
    r = sql("SELECT kind, state, resident FROM v4_resident_jobs WHERE userid = 2")
    return r[0] if r else None


TAKE = re.compile(r"name='who' value='(\d+)' /><input type='hidden' name='job' value='([\w-]+)' /><button>Take it, for \$([\d,]+)</button>")

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    sql("UPDATE users SET level = 10, location = 1, money = 0, brave = 0, energy = 0 WHERE userid = 2")
    print("With nobody")
    check("Work going today" not in p.get("/residents.php")[2] and "has work for you" not in p.get("/index.php")[2], "nobody has work in an empty city, and nothing says so")

    print("With sixty")
    php("for ($n = 0; $n < 60; $n++) { resident_arrive($n); } resident_prices_keep();")
    sql("UPDATE v4_residents SET starts = HOUR(NOW()), did_at = UNIX_TIMESTAMP(), doing = 'market'")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.location = 1")
    body = p.get("/residents.php")[2]
    box = work(body)
    offers = TAKE.findall(box)
    check(len(offers) == 3 and box.count("<button") == 3 and box.count("(resident)") == 3, "three residents want something, each with the pay and one button", box[:600])
    check("One job a day" in box and body.index("id='work'") < body.index("rs-house"), "above the lodging house")
    check(TAKE.findall(work(p.get("/residents.php")[2])) == offers, "looking again does not change them")
    who, what, pay = offers[0]
    check((who, what, pay) in TAKE.findall(p.get(f"/viewuser.php?u={who}")[2]), "their own page asks for the same")
    check("Somebody has work for you" in p.get("/index.php")[2] and "residents.php#work" in p.get("/index.php")[2], "home points there")
    for level, seen in ((1, False), (2, True), (15, True), (16, False)):
        got = php(f"$ir = $db->row('SELECT * FROM users WHERE userid = 2'); $ir['level'] = {level}; echo in_array('Somebody has work for you', array_column(home_suggestions($ir), 'title'), true) ? 1 : 0;")
        check(got == str(int(seen)), f"level {level}: " + ("it does" if seen else "it does not"), got)

    print("Saying yes")
    p.get("/residents.php", {"do": "take", "who": who, "job": what})
    check(job() is None, "not without a token")
    b = p.form("/residents.php", {"do": "take", "who": who, "job": "fetch-1-99"}, "/residents.php")[0][2]
    check(heading(b) == "Not today" and "something else" in b and job() is None, "nobody says yes to a job that was not the one they saw", heading(b))
    b = p.form("/residents.php", {"do": "take", "who": who, "job": what}, "/residents.php")[0][2]
    check(heading(b) == "You said yes" and tuple(job()[1:]) == ("open", who) and "The job you have on" in b and not work(b), "one press takes it, and the rest are gone from the page", heading(b))
    check(one("SELECT pay FROM v4_resident_jobs WHERE userid = 2") == pay.replace(",", ""), "for what the button said")
    h = p.get("/index.php")[2]
    check("You have a job on" in h and "has work for you" not in h, "home says there is a job on")
    b = p.form("/residents.php", {"do": "take", "who": offers[1][0], "job": offers[1][1]}, "/residents.php")[0][2]
    check(heading(b) == "Not today" and one("SELECT COUNT(*) FROM v4_resident_jobs") == "1", "one at a time", heading(b))
    p.form("/residents.php", {"do": "drop"}, "/residents.php")
    b = p.form("/residents.php", {"do": "take", "who": offers[1][0], "job": offers[1][1]}, "/viewuser.php?u=" + offers[1][0])[0][2]
    check(heading(b) == "Not today" and "tomorrow" in b and one("SELECT COUNT(*) FROM v4_resident_jobs") == "1", "and one a day", heading(b))
    h = p.get("/index.php")[2]
    check(not work(p.get("/residents.php")[2]) and "has work for you" not in h and "You have a job on" not in h, "with today's over, neither page brings it up again")

    print("Each kind, on the page")
    item = one("SELECT item FROM v4_resident_prices WHERE cost > 0 LIMIT 1")
    for kind, ref, says, link in (("make", item, "Make ", "craft.php"), ("race", 0, "Run one of", "motors.php?v=race"), ("house", 0, "Do a house", "prowl.php")):
        sql(f"UPDATE v4_resident_jobs SET state = 'open', kind = '{kind}', ref = {ref}, qty = 1, taken = UNIX_TIMESTAMP(), ends = UNIX_TIMESTAMP() + 5000")
        b = p.get("/residents.php")[2]
        card = re.search(r"<section class='rs-job'>.*?</section>", b, re.S).group(0)
        check(says in card and f"href='{link}'" in card and p.get("/" + link)[0] == 200, f"{kind}: the card says what to do and where", card[:300])
        b = p.form("/residents.php", {"do": "done"}, "/residents.php")[0][2]
        check(heading(b) == "Not yet" and "on their feet" not in b and one("SELECT money FROM users WHERE userid = 2") == "0", f"{kind}: not done, not paid", heading(b))
    sql(f"UPDATE v4_resident_jobs SET kind = 'make', ref = {item}")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 2, 1)")
    b = p.form("/residents.php", {"do": "done"}, "/residents.php")[0][2]
    check(heading(b).startswith("Paid") and one("SELECT money FROM users WHERE userid = 2") == pay.replace(",", "") and one(f"SELECT COUNT(*) FROM inventory WHERE inv_userid = 2 AND inv_itemid = {item}") == "0", "done, it is paid and the thing is theirs", heading(b))

    print("Lately")
    check("rs-strip" in p.get("/itemmarket.php")[2] and "rs-strip" not in p.get("/gym.php")[2], "the market says who was in, and the gym does not when nobody was")
    sql("UPDATE v4_residents SET doing = 'train'")
    check("rs-strip" in p.get("/gym.php")[2] and "rs-strip" not in p.get("/itemmarket.php")[2], "and the other way about")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("rs-strip" not in p.get("/gym.php")[2], "nobody calls at the gym in the jail")

    print("What it costs")
    sql("UPDATE users SET jail = 0, level = 30 WHERE userid = 2")
    sql("DELETE FROM v4_resident_jobs")
    sql("UPDATE v4_residents SET doing = IF(userid % 2, 'market', 'train')")
    sql("INSERT INTO v4_motor_cars (userid, model, paint, cond, taken) SELECT 2, model, paint, 90, 1 FROM v4_motor_cars LIMIT 1")
    who = TAKE.findall(work(p.get("/residents.php")[2]))[0][0]
    for page in ("residents.php", "index.php", f"viewuser.php?u={who}", "itemmarket.php", "itemmarket.php?q=a&type=1", "itemmarket.php?see=wanted", "gym.php", "explore.php", "hub.php", "loggedin.php"):
        p.get("/" + page)
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and n <= 24 and size <= 24000 and not BAD.search(b), f"{page}: {n} queries, {size} bytes", BAD.findall(b))
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL|fault", log), "and nothing went wrong behind them", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL|fault).*", log)[:3])

r = subprocess.run(["php", "tests/v4/res2_work_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "res2_work_engine.php passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
