#!/usr/bin/env python3
"""LMCodes: city projects: the engine, and then City Hall for a Don, a visitor and an administrator.  python3 tests/v4/city_projects.py  (reinstalls the game it is run in, with --world)"""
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


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def form(body, words):
    """the form that has these words in it"""
    return next((f for f in re.findall(r"<form.*?</form>", body, re.S) if words in f), "")


def token(f):
    return (re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", f) or [None, ""])[1]


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '1000' WHERE conf_name = 'resident_target'")
r = php("tools/dev/residents.php", "--days=0.04")
check(int(sql("SELECT COUNT(*) FROM v4_residents WHERE state = 1")[0][0]) >= 900, "and a thousand residents", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
r = php("tests/v4/city_projects_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "city_projects_engine.php passes", r.stderr or r.stdout[-300:])

print("\n# the page")
P = "/cityhall.php?city=1"
sql("UPDATE users SET level = 40, location = 1, signedup = 1, jail = 0, hospital = 0 WHERE userid IN (1, 2, 3)")
week = sql("SELECT MAX(week) FROM v4_hall_terms WHERE city = 2")[0][0]
sql(f"INSERT INTO v4_hall_terms (city, week, userid, promise, policy) VALUES (1, '{week}', 2, 'wage', 'wage') ON DUPLICATE KEY UPDATE userid = 2, soul = '', ousted = 0")
sql("INSERT INTO v4_hall_fund (city, balance) VALUES (1, 9000000) ON DUPLICATE KEY UPDATE balance = 9000000")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a, p, q = (Session(srv.base) for _ in range(3))
    check(all((a.login("admin", "adminpass1")[0], p.login("player1", "playerpass1")[0], q.login("player2", "playerpass2")[0])), "they are in")
    body = p.get(P)[2]
    f = form(body, "value='estate'")
    check("City projects" in body and "$4,000,000" in f and "disabled" not in f, "the Don can sign for an estate", f)
    check("value='lots'" not in body, "and is not shown the other way of doing it")
    out = p.get(P, {"do": "project", "kind": "estate", "verf": token(f)})[2]
    check("signed and paid for" in out and "Opens in 3 days" in out and "pj-art" in out and int(sql("SELECT balance FROM v4_hall_fund WHERE city = 1")[0][0]) == 5000000, "signed, paid, and there is a crane", re.sub(r"<[^>]+>", " ", out)[-600:])
    f = form(out, "value='ward'")
    money = int(sql("SELECT money FROM users WHERE userid = 2")[0][0])
    out = p.get(P, {"do": "bent", "size": "lots", "verf": token(f)})[2]
    check("It fits under a coat" not in out and int(sql("SELECT balance FROM v4_hall_fund WHERE city = 1")[0][0]) == 5000000 and int(sql("SELECT money FROM users WHERE userid = 2")[0][0]) == money, "a player who asks for it anyway is looked at", out[-300:])
    out = p.get(P, {"do": "project", "kind": "ward", "verf": "0" * 32})[2]
    check(int(sql("SELECT COUNT(*) FROM v4_city_projects WHERE city = 1")[0][0]) == 1, "a wrong token signs nothing")
    body = q.get(P)[2]
    check("Housing estate" in body and "value='ward'" not in body and "What a Don can sign for" in body, "a visitor sees what there is, and signs for nothing")
    who = sql("SELECT userid FROM v4_residents WHERE state = 1 AND home = 1 LIMIT 1")[0][0]
    sql(f"INSERT INTO v4_city_bent (city, week, who, amount, odds, at, due) VALUES (1, '{week}', {who}, 400000, 30, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 9999)")
    check("Only you can read this" in a.get(P)[2] and "Only you can read this" not in q.get(P)[2] and "Only you can read this" not in p.get(P)[2], "only an administrator knows who has had some of it")
    for s, name, most in ((p, "the Don", 32), (q, "a visitor", 28)):
        body = s.get(P)[2]
        n = int((re.search(r"(\d+) queries", body) or [0, 0])[1])
        size = len(gzip.compress(body.encode("latin-1", "replace")))
        check(not re.search(r"Warning:|Notice:|Fatal error|lights went out", body) and 0 < n <= most and size < 28000, f"the page is whole for {name}, and not too heavy", (n, size))
    print("\n# one of the Twelve asks, and he answers")
    sql("UPDATE v4_harrow SET vault = 50000000 WHERE id = 1")
    sql(f"UPDATE v4_hall_terms SET userid = 3 WHERE city = 1 AND week = '{week}'")
    sql("DELETE FROM v4_city_asks")
    sql("UPDATE users SET money = 0, bankmoney = 100000000 WHERE userid = 3")
    check("Ask Old Man Harrow" not in q.get(P)[2], "nobody else finds the form")
    sql("UPDATE settings SET conf_value = '3' WHERE conf_name = 'cast_ids'")
    body = q.get(P)[2]
    f = form(body, "id='ask-line'")
    check(bool(f) and "id='put'" in body, "they do", f)
    out = q.get(P, {"do": "put", "amount": "2000000", "verf": token(f)})[2]
    check("In the city fund" in out and int(sql("SELECT bankmoney FROM users WHERE userid = 3")[0][0]) == 98000000, "they put in their own")
    out = q.get(P, {"do": "ask", "for": "city", "amount": "4000000", "line": "Six <b>streets</b> of houses.", "verf": token(form(out, "id='ask-line'"))})[2]
    check("under his door" in out and "has your last letter" in out, "and write to him", re.sub(r"<[^>]+>", " ", out)[-400:])
    check("asking you for money" in a.get("/staff_harrow.php")[2], "he hears of it by the fire")
    D = "/staff_harrow.php?at=desk"
    body = a.get(D)[2]
    f = form(body, "askyes")
    fund = int(sql("SELECT balance FROM v4_hall_fund WHERE city = 1")[0][0])
    ask = re.search(r"name='ask' value='(\d+)'", f)
    check(bool(ask) and "$4,000,000" in body and "<b>streets</b>" not in body and "&lt;b&gt;streets" in body, "the letter is on his desk, in plain words", f)
    q.get(D, {"do": "askyes", "ask": ask[1], "sum": "4000000", "verf": token(f)})
    check(int(sql("SELECT balance FROM v4_hall_fund WHERE city = 1")[0][0]) == fund, "nobody else can answer it")
    out = a.get(D, {"do": "askyes", "ask": ask[1], "sum": "4000000", "verf": token(f)})[2]
    n = int((re.search(r"(\d+) queries", out) or [0, 99])[1])
    check("It has gone over" in out and "You gave" in out and int(sql("SELECT balance FROM v4_hall_fund WHERE city = 1")[0][0]) == fund + 4000000 and int(sql("SELECT vault FROM v4_harrow WHERE id = 1")[0][0]) == 46000000, "he says yes, and it is in the fund", n)
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'cast_ids'")
print("\nall good" if failed == 0 else f"\n{failed} FAILED")
sys.exit(1 if failed else 0)
