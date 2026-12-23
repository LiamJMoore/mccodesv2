#!/usr/bin/env python3
"""The profile: what it shows for somebody with everything, for somebody with nothing, and what it never shows.

    python3 tests/v4/showcase.py          (needs a fresh game from tools/dev/setup.php)

Player numbers in here: 1 admin, 2 player1 (who gets one of everything), 3 player2 (who has nothing), 4000 up a crowd to be ranked among.
"""
import os
import re
import sys
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
EVIL = "<b>x</b>&\\'\"><i>"
KINDS = ["gang", "firm", "club", "island", "loft", "car", "horse", "pet", "boat", "hunter", "drafts", "cards", "stall", "rail", "office", "job", "coins", "craft", "house", "minder"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def fill(table, row):
    """a row, with something harmless in every column that has no default"""
    given = dict(row)
    for name, kind in sql(f"SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '{table}' AND column_default IS NULL AND is_nullable = 'NO' AND extra NOT LIKE '%auto_increment%'"):
        given.setdefault(name, "2026-01-01" if kind == "date" else ("''" if "char" in kind or "text" in kind else 0))
    val = lambda v: str(v) if isinstance(v, int) else ("''" if v == "''" else "'" + v + "'")
    sql(f"REPLACE INTO `{table}` ({', '.join('`' + k + '`' for k in given)}) VALUES ({', '.join(val(v) for v in given.values())})")


def everything(now):
    fill("gangs", {"gangID": 77, "gangNAME": "Lantern Boys", "gangPREF": "LSB", "gangRESPECT": 4820, "gangPRESIDENT": 1, "gangVICEPRES": 1})
    fill("v4_gang", {"gang": 77, "emblem": "shield-oxblood-brass-crown"})
    sql("UPDATE users SET gang = 77 WHERE userid = 2")
    fill("v4_firms", {"id": 901, "owner": 2, "class": 1, "kind": "cart", "name": EVIL, "city": 1, "opened": now, "day": now // 86400, "tended": now, "st": "{}", "stars": 7})
    fill("v4_clubs", {"userid": 2, "name": "Blue Canary", "name_key": "bluecanary", "sign": '{"style":"tube","colour":"#5FC8F0","frame":"arch","motif":"moon"}', "city": 1, "tier": 1, "nights": 3})
    fill("v4_islands", {"userid": 2, "seed": 5, "name": "Nobody Asked", "house": 1, "vault": 987654321, "guards": 2})
    fill("v4_lofts", {"userid": 2, "city": 1, "shape": "pent", "name": "Over the Rain", "door": "shut"})
    fill("v4_motor_garage", {"userid": 2, "races": 9, "wins": 4, "rating": 1100})
    fill("v4_motor_cars", {"id": 901, "userid": 2, "model": "marlin", "paint": "oxblood", "trim": "plain", "cond": 90, "taken": now, "hot_until": now + 9999})
    fill("v4_track_horses", {"id": 901, "name": "Slow Poke", "sex": "m", "owner": 2, "coat": "bay", "runs": 5, "wins": 2})
    fill("v3_pets", {"userid": 2, "name": "Biscuit", "type": "greyhound", "level": 5, "last_fed": now})
    fill("v4_port_boats", {"userid": 2, "type": "cutter", "name": "Second Thoughts", "paint": "black"})
    fill("v4_hunters", {"userid": 2, "standing": 300, "brought": 8})
    fill("v4_draft_people", {"userid": 2, "rep": 40, "beaten": 3})
    fill("v4_table_people", {"userid": 2, "rep": 40, "hands": 60})
    fill("v3_stalls", {"userid": 2, "name": "Odds and Ends"})
    fill("v4_rail_players", {"userid": 2, "safe": 6, "took": 5} if one("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'v4_rail_players' AND column_name = 'took'") else {"userid": 2, "safe": 6})
    sql("REPLACE INTO v4_coins (id, symbol, price, prev, start) VALUES (901, 'TST', 250000000, 250000000, 250000000)")
    fill("v4_coin_held", {"userid": 2, "coin": 901, "qty": 5000000000, "cold": 7000000000})
    sql("UPDATE users SET maxwill = (SELECT MAX(hWILL) FROM houses) WHERE userid = 2")
    if one("SELECT COUNT(*) FROM houses") in ("0", "1", 0, 1):
        fill("houses", {"hNAME": "A Better House", "hPRICE": 5000, "hWILL": 5000})
        sql("UPDATE users SET maxwill = 5000 WHERE userid = 2")
    fill("v4_guard_men", {"userid": 2, "born": 1, "seed": 7, "name": "Big <b>Al</b>", "trade": "door", "temper": "calm", "flaw": "vain", "against": "", "grade": 3, "top": 4, "wage": 100, "post": "street", "hired": int(time.time()) - 864000, "paid_until": int(time.time()) + 864000, "settled": int(time.time())})
    fill("v4_craft", {"userid": 2, "skill": '{"touch": 50000}', "kit": "{}", "finds": "{}", "seen": "[]", "job": ""})
    fill("jobs", {"jID": 901, "jNAME": "Harbour Yard", "jFIRST": 901})
    fill("jobranks", {"jrID": 901, "jrJOB": 901, "jrNAME": "Rope Hand", "jrPAY": 350})
    sql("UPDATE users SET job = 901, jobrank = 901 WHERE userid = 2")
    fill("v4_hall_terms", {"city": 1, "week": now // 604800, "userid": 2})


def shown(page):
    return set(re.findall(r"<li(?: id='sc-\w+')? class='sc-(\w+)", page))


def form(page):
    m = re.search(r"<form action='viewuser\.php[^>]*data-play>.*?name='showcase'.*?</form>", page, re.S)
    f = m.group(0) if m else ""
    return re.search(r"name='verf' value='([^']+)'", f).group(1) if f else "", f


def main():
    now = int(one("SELECT UNIX_TIMESTAMP()"))
    with Server(int(os.environ.get("MCC_TEST_PORT", 18971))) as srv:
        p1, p2 = Session(srv.base), Session(srv.base)
        p1.login("player1", "playerpass1")
        p2.login("player2", "playerpass2")

        for s in (p1, p2):
            s.get("/index.php")               # the first page after an update brings the database up to date
        body = p1.get("/viewuser.php?u=3")[2]
        check("sc-hero" in body and "bare=1" in body and shown(body) == set() and "sc-none" not in body and "sc-hang" not in body, "somebody with nothing still has a picture, and nobody else is told what is missing")
        own = p2.get("/viewuser.php?u=3")[2]
        sql("REPLACE INTO v3_travel (userid, dest, left_at, arrives) VALUES (3, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 600)")
        away = p1.get("/viewuser.php?u=3")[2]
        sql("UPDATE v3_travel SET dest = 0 WHERE userid = 3")
        isle = p1.get("/viewuser.php?u=3")[2]
        sql("DELETE FROM v3_travel WHERE userid = 3")
        check(f", on the way to {one('SELECT cityname FROM cities WHERE cityid = 1')}." in away and ", on the way to a private island." in isle and "on the way to" not in body, "somebody travelling is on the way, not still in the city they left")
        check("Nothing to show yet" in own, "their own page tells them where to start")

        everything(now)
        body = p2.get("/viewuser.php?u=2")[2]
        got = shown(body)
        check(got == set(KINDS), "one of everything gives one card of each kind", got ^ set(KINDS))
        icons = re.search(r"<ul class='sc-icons'>(.*?)</ul>", body, re.S).group(1)
        check(icons.count("<li>") == len(KINDS) and all(f"href='#sc-{k}'" in icons and f"id='sc-{k}'" in body for k in KINDS), "and a little icon for each, which leads to it")
        check("<b>x</b>" not in body and "&lt;b&gt;x&lt;/b&gt;" in body, "a company's name is printed as text, wherever it appears")
        ids = re.findall(r"\bid='([^']+)'", body)
        check(len(ids) == len(set(ids)), "nothing on the page has the same id twice", [i for i in set(ids) if ids.count(i) > 1])
        check("Between cars" in body and "Marlin" not in body, "a car the police are looking for is not on it")
        check("987654321" not in body and "987,654,321" not in body, "nor what is in the island's vault")
        p2.get("/viewuser.php?u=1")               # where somebody stands in the city is counted once in ten minutes, on top
        q = [int(re.search(r"(\d+) queries", s.get(f"/viewuser.php?u={u}")[2]).group(1)) for s, u in ((p2, 2), (p1, 2), (p2, 1), (p1, 1))]
        check(max(q) <= 28, "all that stays within twenty-eight queries", q)

        cols = [r[0] for r in sql("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' ORDER BY ordinal_position")]
        take = {"userid": "4000 + n", "username": "CONCAT('crowd', n)", "login_name": "CONCAT('crowd', n)", "email": "CONCAT('c', n, '@example.com')", "level": "1 + n % 9", "money": "10 + n", "user_level": "1", "gang": "0"}
        crowd = "(SELECT a.d * 10 + b.d AS n FROM (" + " UNION ALL ".join(f"SELECT {d} AS d" for d in range(4)) + ") a CROSS JOIN (" + " UNION ALL ".join(f"SELECT {d} AS d" for d in range(10)) + ") b)"
        sql(f"INSERT INTO users ({', '.join('`' + c + '`' for c in cols)}) SELECT {', '.join(take.get(c, 'u.`' + c + '`') for c in cols)} FROM users u CROSS JOIN {crowd} k WHERE u.userid = 4")
        sql("INSERT INTO userstats (userid, strength, agility, guard, labour, IQ) SELECT userid, 10, 10, 10, 10, 10 FROM users WHERE userid >= 4000")
        sql("UPDATE users SET level = 60, money = 5 WHERE userid = 2; UPDATE users SET level = 40 WHERE userid = 3; UPDATE userstats SET strength = 9000000 WHERE userid = 2")
        for ach, holders in (("fights_250", 1), ("gym_1000", 20)):
            sql(f"INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, '{ach}', {now} FROM users WHERE userid = 2 OR (userid >= 4000 AND userid < 4000 + {holders - 1})")
        sql("UPDATE v4_showcase SET ranked = 0")
        body = p2.get("/viewuser.php?u=2")[2]
        check("Highest level in the city" in body and "Strongest in the city" in body and "9,000,000" not in body and "9000000" not in body, "the best in the city is told so, and nobody is told the number")
        check("cash" not in re.search(r"<ul class='sc-claims'>.*?</ul>", body, re.S).group(0), "being behind is never mentioned")
        check("Nobody else has it" in body and body.index("Nobody else has it") < body.index("Gym Rat"), "the medal nobody else holds comes first")
        name = re.search(r"Known as <b>(.*?)</b>", body)
        check(name is not None, "and they are known by it")
        own = p2.get("/viewuser.php?u=3")[2]
        check("is the next one above you, by 20 levels" in own and "sc-next" not in body, "your own page says who is next above you, and nobody else sees that")

        verf, f = form(p1.get("/viewuser.php?u=2")[2])
        check(f != "" and form(p2.get("/viewuser.php?u=2")[2])[1] == "", "only the owner can arrange it")
        keep = [("show[]", k) for k in KINDS + ["post"] if k not in ("boat", "firm")]
        post = [("verf", verf), ("showcase", "1"), ("back", "island"), ("lead", "horse"), ("title", "none")] + keep
        body = p1.get("/viewuser.php?u=2", post)[2]
        check("That is how it hangs now" in body, "it can be arranged")
        body = p2.get("/viewuser.php?u=2")[2]
        got = shown(body)
        check("boat" not in got and "firm" not in got and "#sc-boat" not in body and "Second Thoughts" not in body and "&lt;b&gt;x" not in body, "what is hidden is hidden: card, icon and name", got)
        check(re.search(r"<ul class='sc-wall'><li id='sc-horse'", body) is not None and "sc-hero own" in body and "Known as" not in body, "the first card, the picture behind them and the name are as chosen")
        verf, _ = form(p1.get("/viewuser.php?u=2")[2])
        bad = p1.get("/viewuser.php?u=2", {"verf": verf, "showcase": "1", "back": "city9", "lead": "", "title": ""})[2]
        verf, _ = form(p1.get("/viewuser.php?u=2")[2])
        bad2 = p1.get("/viewuser.php?u=2", {"verf": verf, "showcase": "1", "back": "", "lead": "", "title": "level_100"})[2]
        check("Not kept" in bad and "Not kept" in bad2 and one("SELECT back FROM v4_showcase WHERE userid = 2") == "island", "a backdrop that is not on the list, or a medal they do not hold, is refused")
        p1.get("/viewuser.php?u=2", {"verf": "no", "showcase": "1", "back": "", "lead": "", "title": ""})
        p1.get("/viewuser.php?u=3", {"verf": verf, "showcase": "1", "back": "firm", "lead": "", "title": ""})
        check(one("SELECT back FROM v4_showcase WHERE userid = 2") == "island" and one("SELECT back FROM v4_showcase WHERE userid = 3") in ("", None), "nor without the token, nor on somebody else's page")

        code = open(os.path.join(ROOT, "engine/mods/Showcase.php"), encoding="latin-1").read()
        secret = re.findall(r"`(v4_(?:under|contract|hit|dark|spy|spies|funny|score|dirt)\w*)`", code)
        check(secret == [], "the profile never asks for anything a player would not want known", secret)
        who = one("SELECT u.userid FROM v4_residents r INNER JOIN users u ON u.userid = r.userid LIMIT 1")
        if who:
            check("sc-hero" in p1.get(f"/viewuser.php?u={who}")[2], "a resident has one too")
        check("Nobody by that number" in p1.get("/viewuser.php?u=999999")[2], "a number nobody has says so")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
