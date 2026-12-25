#!/usr/bin/env python3
"""LMCodes: the Kingmakers, on their page and on a resident's profile.  python3 tests/v4/kingmaker.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import html
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out|LMCodes fault|Something broke")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def text(body):
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", page_of(body))))


def light(body, what):
    n = int(re.search(r'class="foot">(\d+) queries', body).group(1))
    size = len(gzip.compress(body.encode("latin-1"), 6))
    check(n <= 24 and size <= 24000 and not BAD.search(body), f"{what}: {n} queries and {size} bytes", (n, size, BAD.search(body)))


def token(s, at="/kingmaker.php"):
    return (re.search(r"action='kingmaker\.php'.*?name='verf' value='([^']+)'", s.get(at)[2]) or [None, ""])[1]


def press(s, at, **what):
    return s.get("/kingmaker.php", {**what, "verf": token(s, at)})[2]


def clear():
    sql("INSERT INTO v4_resident_sway (userid, clout, peak) SELECT userid, 40, 40 FROM v4_residents ON DUPLICATE KEY UPDATE clout = 40")
    for t in ("patrons", "acts", "heard", "owed", "past"):
        sql(f"DELETE FROM v4_king_{t}")


r = subprocess.run(["php", "tests/v4/kingmaker_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "kingmaker_engine.php passes", r.stderr or r.stdout[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    print("The page")
    p, q = Session(srv.base), Session(srv.base)
    check(p.login("player1", "playerpass1")[0] and q.login("player1", "playerpass1")[0], "logged in, in two windows")
    clear()
    sql("UPDATE users SET level = 5, energy = 50, maxenergy = 50, money = 77, jail = 0, hospital = 0, location = 1, signedup = signedup - 864000 WHERE userid = 2")
    a, b = [int(x[0]) for x in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid LIMIT 2")]
    sql(f"UPDATE v4_residents SET rival = {b} WHERE userid = {a}")
    name = html.unescape(one(f"SELECT username FROM users WHERE userid = {a}")).replace(" (resident)", "")
    body = p.get("/kingmaker.php")[2]
    light(body, "the page, new to it")
    check("The chair is empty" in body and "On their way up" in body and "played by the computer" in body, "it says that you are behind nobody, who is climbing, and that they are the computer's", text(body)[:400])
    about = f"/kingmaker.php?about={a}"
    body = p.get(about)[2]
    light(body, "with somebody to talk about")
    check(name in text(body) and "Put your name to it" in body and "Run the errand" in body, "one of them, and what can be done")
    s = q.get("/kingmaker.php", {"do": "endorse", "who": a})[2] + q.get(f"/kingmaker.php?do=endorse&who={a}")[2] + q.get("/kingmaker.php", {"do": "endorse", "who": a, "verf": "forged"})[2]
    check(one("SELECT COUNT(*) FROM v4_king_acts") == "0" and not BAD.search(s), "nothing is done by a link or without the page's own token")
    body = press(p, about, do="back", who=a)
    check("You are behind them" in body and one("SELECT climber FROM v4_king_patrons WHERE userid = 2") == str(a), "standing behind somebody takes one press", text(body)[:300])
    check(f"kingmaker.php?about={a}'" in body and "#about" not in body, "and the way on is not taken for a jump on the page it is already on")
    # two windows at the same moment, four presses
    toks = [(w, t) for w in (p, q) for t in re.findall(r"name='verf' value='([^']+)'", w.get(about)[2])[:1]]
    gate = threading.Barrier(len(toks))

    def go(w, t):
        gate.wait()
        w.get("/kingmaker.php", {"do": "favour", "who": a, "verf": t})
    jobs = [threading.Thread(target=go, args=x) for x in toks]
    [j.start() for j in jobs]
    [j.join() for j in jobs]
    check(one("SELECT COUNT(*) FROM v4_king_acts") == "1" and one("SELECT energy FROM users WHERE userid = 2") == "45", "the same errand run in two windows at once is run once", sql("SELECT kind, resident FROM v4_king_acts"))
    body = press(p, f"/kingmaker.php?about={b}", do="endorse", who=b)
    check("You have said it" in body and "It is going round" in body, "and it is on its way", text(body)[:300])
    body = p.get(f"/kingmaker.php?about={b}")[2]
    check("Put your name to it" not in body and "done something about" in body, "after that there is nothing more to press")
    for junk in ({"do": "endorse", "who": "2"}, {"do": "endorse", "who": "-1"}, {"do": "endorse", "who": "x' OR 1"}, {"do": "call", "what": "money", "who": a}, {"do": "call", "what": "point", "who": a, "ref": "2"}, {"do": "leak", "who": b, "ref": "0"}, {"do": "sell"}, {"do": "sold", "who": a}):
        s = press(p, "/kingmaker.php" if token(p) else about, **junk)
        if BAD.search(s):
            check(False, "nonsense does no harm", junk)
    check(one("SELECT COUNT(*) FROM v4_king_acts") == "2" and one("SELECT money FROM users WHERE userid = 2") == "77" and one(f"SELECT climber FROM v4_king_patrons WHERE userid = 2") == str(a), "nonsense does nothing, and no money has moved")
    # everything on the page at once
    sql(f"UPDATE v4_king_acts SET state = 1, moved = push, heard = 1, `before` = 40, `after` = 43, lands = UNIX_TIMESTAMP() - 60, day = day - INTERVAL 1 DAY")
    sql(f"UPDATE v4_king_patrons SET done = 9, word = 40, seat = 'gang:1', seat_at = UNIX_TIMESTAMP() - 60, since = since - 864000 WHERE userid = 2")
    sql(f"INSERT INTO v4_king_owed (userid, resident, owed, at) SELECT 2, userid, 2, 1 FROM v4_residents WHERE state = 1 ORDER BY userid LIMIT 9 ON DUPLICATE KEY UPDATE owed = 2")
    sql(f"INSERT INTO v4_resident_news (at, kind, a, b, big, text) VALUES (UNIX_TIMESTAMP() - 99, 'jail', {b}, 0, 1, 'is in a cell for 9 minutes. The charge: <b>eggs</b> & \\'ham\\'')")
    sql(f"INSERT INTO v4_king_past (userid, resident, how, seat, at) VALUES (2, {b}, 'forgot', 'the head of <i>Us</i>', 99)")
    body = p.get(f"/kingmaker.php?about={b}")[2]
    light(body, "with somebody who has a story")
    check("Have it said" in body and "Pass this on" in body and "Back to everybody" in body, "what can be done against them", text(body)[:900])
    check("<b>eggs" not in body and "&lt;b&gt;eggs" in body, "a story is text, whatever is in it")
    sql("UPDATE users SET lastip = '198.51.100.7', lastip_login = '198.51.100.7' WHERE userid <> 2")
    sql("UPDATE users SET lastip_login = '198.51.100.7' WHERE userid = 2")
    sql(f"INSERT INTO v4_king_acts (userid, resident, kind, day, at, lands, push) SELECT userid, {b}, 'endorse', CURDATE(), 1, 4000000000, 3 FROM users WHERE userid > 2 LIMIT 30")
    town = one(f"SELECT cityid FROM cities WHERE cityid <> (SELECT home FROM v4_residents WHERE userid = {a}) LIMIT 1")
    light(p.get(f"/kingmaker.php?city={town or 1}")[2], "in another city, with a crowd at the same address that has been busy")
    light(p.get(f"/kingmaker.php?about={b}")[2], "and with one of them to talk about")
    sql("DELETE FROM v4_king_acts WHERE lands = 4000000000")
    body = p.get("/kingmaker.php")[2]
    light(body, "with everything on it")
    check("A word at the desk" in body and "Point them at" in body and "Sell " in body and "What is being said" in body and "from 40 to 43" in body, "with all there is to ask for, and what it did", text(body)[:900])
    check("<i>Us" not in body and "&lt;i&gt;Us" in body, "and so is a seat they had")
    print("The profile")
    body = p.get(f"/viewuser.php?u={a}")[2]
    light(body, "a resident's profile")
    sql(f"UPDATE v4_residents SET rival = {a} WHERE userid <> {a}")
    many = sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY EXISTS (SELECT 1 FROM v4_firms WHERE owner = userid) DESC, EXISTS (SELECT 1 FROM gangs WHERE gangPRESIDENT = userid) DESC, userid LIMIT 40")
    seen = [p.get(f"/viewuser.php?u={r[0]}")[2] for r in many]         # the first look at somebody costs most
    light(max(seen, key=lambda b: int(re.search(r'class="foot">(\d+) queries', b).group(1))), "the heaviest of forty, whatever they own and whatever job they have for somebody")
    check("Who is behind them" in body and "player1" in text(body) and "is the power behind them" in text(body) and f"kingmaker.php?about={a}" in body, "says who is behind them, and leads to the page", text(body)[:900])
    sql(f"INSERT INTO v4_king_acts (userid, resident, kind, day, at, lands, state, push, moved, heard) VALUES (3, {a}, 'leak', '2020-01-01', 1, UNIX_TIMESTAMP(), 1, -3, -3, 1), (3, {a}, 'quiet', '2020-01-02', 1, UNIX_TIMESTAMP(), 1, -2, -2, 1)")
    body = p.get(f"/viewuser.php?u={a}")[2]
    check("Somebody passed on a story" in body and "player2" not in text(body), "and not who told on them")
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    body = p.get(about)[2]
    check("Have a word" not in p.get("/kingmaker.php")[2] and "Two things today" not in p.get("/kingmaker.php")[2], "and is offered no buttons that would do nothing")
    check("below level 3" in text(body) and "Put your name to it" not in body and not BAD.search(body), "somebody new may look, and is told when")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
