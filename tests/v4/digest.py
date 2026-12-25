#!/usr/bin/env python3
"""LMCodes: what the city did while a player was out, players in front on every short list, feuds and retirements.  python3 tests/v4/digest.py  (needs a fresh game from tools/dev/setup.php)"""
import html
import os
import re
import subprocess
import sys
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def digest(body):
    m = re.search(r"<section class='digest'>.*?</section>", body, re.S)
    return m.group(0) if m else ""


r = subprocess.run(["php", "tests/v4/digest_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "digest_engine.php passes", r.stderr or r.stdout[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    sql("UPDATE users SET level = 20, signedup = UNIX_TIMESTAMP() - 90 * 86400 WHERE userid = 2")
    p.get("/index.php")

    def away(hours):
        sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - {hours} * 3600 - 60 WHERE userid = 2")
        return p.get("/loggedin.php")[2]

    body = away(2)
    check("While you were out" not in body and "quiet since" not in body, "two hours is not away, and nothing is claimed about them")
    check("What you missed" not in p.get("/index.php")[2], "nor offered on the home page")
    sql("DELETE FROM v4_wire")
    body = away(9)
    check("While you were out, 9 hours" in body and "Nobody did anything worth writing down." in digest(body), "nine hours is, and a quiet night is called one", digest(body))
    who = sql("SELECT u.userid, u.username FROM users u JOIN v4_residents r ON r.userid = u.userid WHERE r.state = 1 ORDER BY u.userid LIMIT 2")
    sql("INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('money', 3, 0, 'bought a boat they cannot park', UNIX_TIMESTAMP() - 7200)")
    for i in range(8):
        sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('event', {who[0][0]}, 0, 'did resident thing {i}', UNIX_TIMESTAMP() - {3600 - i})")
    sql(f"INSERT INTO v4_resident_news (at, kind, a, b, big, text) VALUES (UNIX_TIMESTAMP() - 5000, 'feud', {who[0][0]}, {who[1][0]}, 3, 'has settled things with {who[1][1]}, by 9 fights to 4')")
    body = away(9)
    d = digest(body)
    check("bought a boat" in d and "Among the residents" in d and f"viewuser.php?u={who[1][0]}'" in d and "resident thing" not in d, "players, then residents, with their names to click on", d)
    check(queries(body) <= 24, "within the page's budget", queries(body))
    since = re.search(r"wire\.php\?since=(\d+)", d).group(1)
    home = p.get("/index.php")[2]
    check(f"wire.php?since={since}'>What you missed, 9 hours" in home, "the home page has a way to it instead of the ordinary one")
    wire = re.search(r"<section class='wire-home'>.*?</section>", home, re.S).group(0)
    top = sql("SELECT MAX(id) FROM v4_wire")[0][0]
    lines = re.findall(r"<li class='w-.*?</li>", wire, re.S)
    check(len(lines) == 6 and any("bought a boat" in x for x in lines) and f"data-after='{top}'" in wire, "and a player's line among residents'", wire)
    check(queries(home) <= 24, "within the home page's budget", queries(home))
    full = p.get(f"/wire.php?since={since}")[2]
    check("bought a boat" in digest(full) and "9 fights to 4" in full and queries(full) <= 24, "all of it on a page of its own", queries(full))
    check("What you missed" not in p.get("/index.php")[2], "which is offered until it is read")
    for bad in ("0", "-5", "abc", "99999999999", "1", "1%27%20OR%201", "999999999999999999999"):
        code, _, body = p.get(f"/wire.php?since={bad}")
        check(code == 200 and "Warning" not in body and "class=\"foot\"" in body, f"since={bad} is only a page")
    body = p.get("/wire.php?since=1")[2]
    check("Before that is history" in body, "it says how far back it goes")

    # whose news
    body = p.get("/wire.php?who=players")[2]
    check("bought a boat" in body and "resident thing" not in body and "data-wire=" not in body, "players' news alone")
    body = p.get("/wire.php?who=residents")[2]
    check("bought a boat" not in body and len(set(re.findall(r"resident thing \d", body))) == 8, "residents' news alone", re.findall(r"[^>]*(?:bought a boat|resident thing)[^<]*", body))
    body = p.get("/wire.php?who=residents&kind=money")[2]
    check("Not a word from them" in body and "wire.php?kind=event&amp;who=residents" in body, "with a kind, and the links keep both", re.findall(r"wire\.php[^']*", body)[:14])
    check("data-wire=" in p.get("/wire.php?who=nobody")[2], "a made-up one shows everybody's")
    sql("INSERT INTO v4_wire (kind, userid, city, text, at) SELECT 'event', 3, 0, CONCAT('paged ', seq), UNIX_TIMESTAMP() - 9000 FROM seq_1_to_40")
    body = p.get("/wire.php?who=players")[2]
    older = html.unescape(re.search(r"wire\.php\?[^']*before=\d+", body).group(0))
    check("who=players" in older and "resident thing" not in p.get("/" + older)[2] and "paged" in p.get("/" + older)[2], "older news is still theirs", older)
    for i in range(8):
        sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('event', {who[0][0]}, 0, 'did late thing {i}', UNIX_TIMESTAMP() - 60)")
    front = Session(srv.base).get("/login.php")[2]
    news = re.search(r"<ul class='fd-news'>.*?</ul>", front, re.S)
    check(news is not None and news.group(0).count("(resident)") == 1, "one resident at the most on the front door", news and news.group(0))

    # a week and more
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 9 * 86400 WHERE userid = 2")
    body = p.get("/loggedin.php")[2]
    check("While you were out, 9 days" in body and "On <a href='wire.php'>the Wire</a>" not in body and queries(body) <= 24, "after nine days the news is there once", queries(body))
    body = p.get("/back.php")[2]
    check("What the city did" in body and "bought a boat" in body and "On <a href='wire.php'>the Wire</a>" not in body and queries(body) <= 24, "and beside how they stand", queries(body))
    who = sql("SELECT userid FROM v4_residents WHERE state = 2 LIMIT 1")[0][0]
    body = p.get(f"/viewuser.php?u={who}")[2]
    check("They hung up their coat on" in body, "somebody who has retired has a page that says so")
    for page in ("/newspaper.php", "/mate.php", "/press.php"):
        code, _, body = p.get(page)
        check(code == 200 and "Warning" not in body and "lights went out" not in body, f"{page} still opens")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
