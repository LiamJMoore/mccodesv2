#!/usr/bin/env python3
"""The festivals, each with a thing of its own to do, and the happenings, with something to go and do and a turn half way, over HTTP."""
import os
import re
import subprocess
import sys
import threading
import traceback

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:1100]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def setting(name, value):
    sql(f"INSERT INTO settings (conf_name, conf_value, data_type) SELECT '{name}', '', 'string' FROM (SELECT 1) AS x WHERE NOT EXISTS (SELECT 1 FROM settings WHERE conf_name = '{name}')")
    sql(f"UPDATE settings SET conf_value = {value} WHERE conf_name = '{name}'")


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))) if m else "(nothing said)"


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def token(s):
    return re.search(r"name='tk' value='([^']+)'", s.get("/apidocs.php")[2]).group(1)


def send(s, page, **post):
    code, _, body = s.get(page, dict({"tk": token(s)}, **post))
    assert code in (200, 303) and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body)


def at_once(jobs):
    """[(session, page, post), ...], every one of them sent at the same moment. What each was told, in that order"""
    jobs = [(s, page, dict(post, tk=token(s))) for s, page, post in jobs]
    gate, out = threading.Barrier(len(jobs)), [None] * len(jobs)

    def go(i, s, page, post):
        gate.wait()
        out[i] = said(s.get(page, post)[2])
    threads = [threading.Thread(target=go, args=(i, *j)) for i, j in enumerate(jobs)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def login(srv, n):
    s = Session(srv.base)
    assert s.login(f"player{n}", f"playerpass{n}")[0]
    s.get("/index.php")
    return s


def festival(key):
    """Put a festival on, whatever the date, with nothing done at it yet. Its id."""
    for t in ("v4_year", "v4_year_acts", "v4_year_places", "v4_year_city", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET jail = 0, hospital = 0, new_events = 0")
    setting("engine_year", f"CONCAT('{key}:', {NOW} + 2 * 86400)")
    return key + "-" + one("SELECT YEAR(FROM_UNIXTIME(UNIX_TIMESTAMP() + 2 * 86400))")


def tomorrow():
    """What was done today was done yesterday"""
    sql("UPDATE v4_year_acts SET day = DATE_FORMAT(FROM_UNIXTIME(at - 86400), '%Y%m%d'), at = at - 86400")
    sql("UPDATE v4_year SET acted = 20000101")


def acts(uid=2):
    return num(f"SELECT COUNT(*) FROM v4_year_acts WHERE userid = {uid}")


def midwinter(srv, p):
    ev = festival("midwinter")
    a, b, c = p[1], p[2], p[3]
    page = a.get("/year.php")[2]
    files = re.findall(r"name='pick' value='(\d+)'", page)
    check(len(files) == 3 and "nobody you know in the cells" in page and queries(page) <= 24, "Midwinter: three files on the desk, in 24 queries or fewer", (files, queries(page)))
    a.get("/year.php", {"do": "act", "event": ev, "pick": files[0]})
    check(acts() == 0, "nothing is signed without the token")
    check("been and gone" in send(a, "/year.php", do="act", event="midwinter-1999", pick=files[0]) and acts() == 0, "a page left open since last year signs nothing")
    check("Not on the desk" in send(a, "/year.php", do="act", event=ev, pick=99) and acts() == 0, "nor does a file that is not there")
    wallet = "SELECT CONCAT(money, ' ', crystals, ' ', exp, ' ', energy, ' ', brave, ' ', will) FROM users WHERE userid = 2"
    before = one(wallet)
    outs = at_once([(login(srv, 1), "/year.php", dict(do="act", event=ev, pick=files[i % 3])) for i in range(6)])
    check(sum("is going home" in o for o in outs) == 1 and acts() == 1 and num("SELECT n FROM v4_year_city") == 1 and num("SELECT acts FROM v4_year WHERE userid = 2") == 1, "six signatures at once from one player are one", outs)
    check(one(wallet) == before, "it pays nothing and costs nothing by itself", (before, one(wallet)))
    page = a.get("/year.php")[2]
    check("Today you signed for" in page and not re.search(r"name='pick' value='\d", page) and "15%" in page, "the page says what they did today, and that it is worth a day of the keepsake")
    tomorrow()
    check("What came of" in a.get("/year.php")[2], "the day after, they read what came of it")

    # somebody real
    sql("UPDATE users SET jail = 30, lastip = '198.51.100.4', lastip_login = '198.51.100.4', lastip_signup = '198.51.100.4', email = 'four@example.com' WHERE userid = 4")
    check("It is on the desk" in send(c, "/year.php", do="act", event=ev, what="plea", pick=1), "a prisoner puts in a plea")
    check("Nothing to plead" in send(a, "/year.php", do="act", event=ev, what="plea", pick=1), "and nobody else does")
    check("Not from in here" in send(c, "/year.php", do="act", event=ev, pick=files[0]) and acts(4) == 0, "nobody signs from a cell")
    page = a.get("/year.php")[2]
    check(">player3</a>" in page and "name='who' value='4'" in page, "the prisoner is on the desk")
    check("Sign for them, free" in a.get("/jail.php")[2], "and can be signed for at the jail")
    outs = at_once([(a, "/year.php", dict(do="act", event=ev, who=4)), (b, "/year.php", dict(do="act", event=ev, who=4))])
    check(sum("player3 is going home" in o for o in outs) == 1 and num("SELECT jail FROM users WHERE userid = 4") == 0 and num("SELECT COUNT(*) FROM v4_year_acts WHERE who = 4") == 1, "two people sign for one prisoner at once: one signature counts", outs)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 4 AND evTEXT LIKE '%signed for you%'") == 1, "and the prisoner hears of it once")
    late = b if "player3 is going home" in outs[0] else a
    sql("UPDATE users SET jail = 30 WHERE userid = 4")
    check("Once is kind" in send(late, "/year.php", do="act", event=ev, who=4) and num("SELECT jail FROM users WHERE userid = 4") == 30, "nobody is sent home twice in a day")
    tomorrow()
    sql("UPDATE users SET fedjail = 1 WHERE userid = 4")
    check("name='who' value='4'" not in a.get("/year.php")[2] and "Not that one" in send(a, "/year.php", do="act", event=ev, who=4) and num("SELECT jail FROM users WHERE userid = 4") == 30, "somebody the staff have locked up stays there")
    sql("UPDATE users SET fedjail = 0 WHERE userid = 4")
    sql("UPDATE users SET lastip_login = '198.51.100.77' WHERE userid IN (2, 4)")
    check("Not that one" in send(a, "/year.php", do="act", event=ev, who=4) and num("SELECT jail FROM users WHERE userid = 4") == 30, "nor does one player sign for their own other account")
    sql("UPDATE users SET jail = 0, lastip_login = '127.0.0.1'")

    # the drawing
    ev = festival("midwinter")
    whole = "998 - FLOOR(1000 * 0.4 * 5 / 7)"                    # two days of the seven are left, so the city has done five sevenths of its part
    sql(f"INSERT INTO v4_year_city (event, n, goal) VALUES ('{ev}', {whole}, 1000)")
    wires = num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'Midwinter Amnesty.%'")
    fill = [(s, "/year.php", dict(do="act", event=ev, pick=re.findall(r"name='pick' value='(\d+)'", s.get("/year.php")[2])[0])) for s in (a, b, c)]
    outs = at_once(fill)
    check(sum("last one it needed" in o for o in outs) == 1 and num("SELECT done_at > 0 FROM v4_year_city") == 1 and num("SELECT COUNT(*) FROM v4_year_acts") == 3, "three at once at the last cell: all three count, and one of them fills it", (outs, sql("SELECT * FROM v4_year_city")))
    credit = sorted(int(r[0]) for r in sql("SELECT acts FROM v4_year"))
    check(credit[-1] == 2 and set(credit) <= {1, 2}, "whoever had a hand in it has a day more, once", credit)
    check(num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'Midwinter Amnesty.%'") == wires + 1, "and the Wire says so once")
    check("and it is done" in a.get("/year.php")[2], "the drawing says that it is full")

    # the keepsake
    ev = festival("midwinter")
    sql("DELETE FROM v4_keepsakes")
    sql(f"INSERT INTO v4_year (event, userid, acts) VALUES ('{ev}', 2, 6)")
    m = num("SELECT money FROM users WHERE userid = 2")
    check("Nothing to collect" in send(a, "/year.php", do="collect") and num("SELECT money FROM users WHERE userid = 2") == m, "six days of seven do not earn the keepsake")
    sql("UPDATE v4_year SET acts = 7")
    s2 = [login(srv, 1) for _ in range(4)]
    outs = at_once([(s, "/year.php", dict(do="collect")) for s in s2])
    level = num("SELECT level FROM users WHERE userid = 2")
    check(num("SELECT COUNT(*) FROM v4_keepsakes WHERE userid = 2") == 1 and num("SELECT money FROM users WHERE userid = 2") - m == 1500 * max(1, level), "seven do, and four who collect at once are paid what it always paid, once", (outs, num("SELECT money FROM users WHERE userid = 2") - m, level))


def firstlight(srv, p):
    ev = festival("firstlight")
    a, b = p[1], p[2]
    check("Nobody by that name" in send(a, "/year.php", do="act", event=ev, pick=1, says=0, name="Nobody At All") and "already heard" in send(a, "/year.php", do="act", event=ev, pick=1, says=0, name="player1") and acts() == 0, "First Light: a rocket for nobody, or for oneself, is still in its box")
    check("did not light" in send(a, "/year.php", do="act", event=ev, pick=77, says=0) and acts() == 0, "nor does a colour there is not go up")
    check("Up it goes" in send(a, "/year.php", do="act", event=ev, pick=1, says=2, name="player2"), "a rocket goes up for player2")
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%sent up a rocket%'") == 1 and num("SELECT who FROM v4_year_acts WHERE userid = 2") == 3, "who hears what it said")
    check("sent up a" in b.get("/year.php")[2], "and it is in the sky for everybody")
    tomorrow()
    sql("DELETE FROM events")
    sql("INSERT INTO v4_year_acts (event, userid, day, who, at) SELECT '" + ev + "', 9000 + n, DATE_FORMAT(NOW(), '%Y%m%d'), 3, UNIX_TIMESTAMP() FROM (" + " UNION ".join(f"SELECT {i} AS n" for i in range(12)) + ") AS t")
    check("Up it goes" in send(a, "/year.php", do="act", event=ev, pick=1, says=2, name="player2") and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 0, "after a dozen in a day the bell stays quiet")
    sql("DELETE FROM v4_year_acts WHERE userid > 9000")


def longtable(srv, p):
    ev = festival("longtable")
    a, b, c = p[1], p[2], p[3]
    page = a.get("/year.php")[2]
    chairs = re.findall(r"name='spot' value='(\d+)'", page)
    check(len(chairs) == 4 and all(int(x) % 3 != 1 for x in chairs), "the Long Table: four chairs to choose from, none of them kept", chairs)
    check("That chair is kept" in send(a, "/year.php", do="act", event=ev, what="sit", spot=4) and "Take a chair first" in send(a, "/year.php", do="act", event=ev, side=0, says=0), "a kept chair is kept, and nobody toasts standing up")
    outs = at_once([(s, "/year.php", dict(do="act", event=ev, what="sit", spot=2)) for s in (a, b, c)])
    check(num("SELECT COUNT(*) FROM v4_year_places WHERE spot = 2") == 1 and num("SELECT COUNT(*) FROM v4_year_places") == 1 and sum("sat down first" in o for o in outs) == 2, "three for one chair at once: one of them has it", outs)
    first = num("SELECT userid FROM v4_year_places")
    outs = at_once([(login(srv, first - 1), "/year.php", dict(do="act", event=ev, what="sit", spot=x)) for x in (3, 5, 6)])
    check(num("SELECT COUNT(*) FROM v4_year_places") == 1, "and nobody has two", outs)
    sql("DELETE FROM v4_year_places")
    send(a, "/year.php", do="act", event=ev, what="sit", spot=2)
    check("still empty" in send(a, "/year.php", do="act", event=ev, side=1, says=0) and acts() == 0, "a glass to an empty chair is not raised")
    check("player1" in send(b, "/year.php", do="act", event=ev, what="sit", spot=3), "player2 sits down beside player1")
    page = b.get("/year.php")[2]
    check("act-seats" in page and ">player1</a>" in page and queries(page) <= 24, "and sees who that is", queries(page))
    outs = at_once([(a, "/year.php", dict(do="act", event=ev, side=1, says=0)), (b, "/year.php", dict(do="act", event=ev, side=1, says=1))])
    check(sum("You raise a glass to" in o for o in outs) == 2 and sum("meet" in o for o in outs) == 1 and num("SELECT SUM(ok) FROM v4_year_acts") == 1, "both raise a glass to the other at the same moment: both count, and the second one meets the first", outs)
    check(num("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%raised a glass%'") == 2, "and each of them hears of it")


def masks(srv, p):
    ev = festival("masks")
    a, b, c = p[1], p[2], p[3]
    sql(f"UPDATE users SET laston = {NOW} WHERE userid < 5")
    outs = at_once([(login(srv, 1), "/year.php", dict(do="act", event=ev, what="mask", pick=0)) for _ in range(4)])
    check(num("SELECT COUNT(*) FROM v4_year_places WHERE userid = 2") == 1 and acts() == 1 and sum("You are The" in o for o in outs) == 1, "Night of Masks: four at once from one player are one mask", outs)
    spot, data = sql("SELECT spot, REPLACE(data, '\\n', '|') FROM v4_year_places WHERE userid = 2")[0]
    ids = [int(x) for x in data.split("|")[0].split(",")]
    check(2 in ids and ids == sorted(ids) and len(set(ids)) == len(ids) <= 5, "the names on the card hold the right one, in an order that says nothing", data)
    page = b.get("/year.php")[2]
    card = re.search(r"<ul class='act-masks'>.*?</ul>", page, re.S).group(0)
    check(f"name='mask' value='{spot}'" in card and "viewuser" not in card and queries(page) <= 24, "others see the mask, and no way through to whoever has it on", card[:600])
    check("Not one of them" in send(b, "/year.php", do="act", event=ev, mask=spot, who=99999) and acts(3) == 0, "a name that is not on the card uses nothing up")
    check("takes it off" in send(b, "/year.php", do="act", event=ev, mask=spot, who=2) and num("SELECT found_by FROM v4_year_places WHERE userid = 2") == 3 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%said your name%'") == 1, "the right name takes it off, and its owner hears who it was")
    check("Too late" in send(c, "/year.php", do="act", event=ev, mask=spot, who=2) and acts(4) == 0, "after that it is off, and nobody has lost their go")
    tomorrow()
    sql("UPDATE v4_year_places SET found_by = 0")
    outs = at_once([(s, "/year.php", dict(do="act", event=ev, mask=spot, who=2)) for s in (b, c)])
    check(sum("takes it off" in o for o in outs) == 1 and sum("Too late" in o for o in outs) == 1 and num("SELECT COUNT(*) FROM v4_year_acts WHERE ok = 1 AND day = DATE_FORMAT(NOW(), '%Y%m%d')") == 1, "two say it at the same moment: the first has it, the other can still go", outs)
    tomorrow()
    sql("UPDATE v4_year_places SET found_by = 0")
    wrong = next(i for i in ids if i != 2)
    check("It is not" in send(b, "/year.php", do="act", event=ev, mask=spot, who=wrong) and num("SELECT found_by FROM v4_year_places WHERE userid = 2") == 0 and acts(3) >= 1, "a wrong name is a day's go, and the mask stays on")
    sql("UPDATE v4_year_places SET found_by = 3 WHERE userid = 2")
    r = subprocess.run(["php", "tests/v4/up_year_engine.php", "past", *ev.split("-")], cwd=ROOT, capture_output=True, text=True)
    check("The masks are off" in r.stdout and ">player1</a>. Seen by player2." in r.stdout, "when it is over all the masks come off, and it says who knew", r.stdout[:900] + r.stderr[:300])


def others(srv, p):
    a = p[1]
    for key in ("longfrost", "alibi", "highwater", "fools", "whistle", "nightraces", "shortnight", "dogdays", "lanterns"):
        ev = festival(key)
        page = a.get("/year.php")[2]
        ways = re.findall(r"name='pick' value='(\d+)'", page)
        outs = at_once([(a, "/year.php", dict(do="act", event=ev, pick=1)), (login(srv, 1), "/year.php", dict(do="act", event=ev, pick=2))])
        done = a.get("/year.php")[2]
        tomorrow()
        after = a.get("/year.php")[2]
        check(ways == ["0", "1", "2"] and acts() == 1 and sum("Once a day" in o for o in outs) == 1 and "Today you" in done and "Since yesterday" in after and max(queries(page), queries(done), queries(after)) <= 24, f"{key}: three things to do, one a day, and the next day it shows", (ways, outs))
    home = a.get("/index.php")[2]
    check("year.php#today" in home, "home says that there is something to do today")


def happening(key, left, opened, turn=-1, by=0):
    """Put a happening on that somebody first saw so long ago. Its mark."""
    sql("DELETE FROM v4_tonight")
    sql("UPDATE users SET jail = 0, hospital = 0, energy = 100, maxenergy = 100, level = 10")
    to = num(f"SELECT {NOW}") + left
    setting("engine_happening", f"'{key}:{to}'")
    setting("engine_happening_said", f"'{key}{to}'")
    setting("engine_tonight", f"'{key}{to}:{turn}:{by}:{num(f'SELECT {NOW}') - opened}'")
    setting("engine_city_due", f"'{num(f'SELECT {NOW}') + 9999}'")
    return f"{key}{to}"


def wire():
    return [r[0] for r in sql("SELECT text FROM v4_wire ORDER BY id DESC LIMIT 6")]


def tonight(srv, p):
    a, b, c = p[1], p[2], p[3]
    setting("engine_year", "'off'")
    mark = happening("docks", 9000, 60)
    page = a.get("/wire.php?go=1")[2]
    check(len(re.findall(r"name='way' value='(\d)'", page)) == 3 and queries(page) <= 24, "a happening has a place to go to and three things to do there", queries(page))
    check("wire.php?go=1" in a.get("/wire.php")[2], "and the Wire has the way to it")
    a.get("/wire.php?go=1", {"mark": mark, "part": 0, "way": 0})
    check(num("SELECT COUNT(*) FROM v4_tonight") == 0, "nothing is done without the token")
    check("It is over" in send(a, "/wire.php?go=1", mark="docks123", part=0, way=0) and num("SELECT COUNT(*) FROM v4_tonight") == 0, "an old page does nothing in a new one")
    check("It has turned" in send(a, "/wire.php?go=1", mark=mark, part=1, way=0) and num("SELECT COUNT(*) FROM v4_tonight") == 0, "nobody can do the second thing before it has turned")
    m = num("SELECT money FROM users WHERE userid = 2")
    kinds = re.findall(r"(Comes off [^<]*)<", page)
    safe = next(i for i, k in enumerate(kinds) if "every time" in k)
    pays = int(re.findall(r"Pays \$([\d,]+)", page)[safe].replace(",", ""))
    outs = at_once([(login(srv, 1), "/wire.php?go=1", dict(mark=mark, part=0, way=safe)) for _ in range(6)])
    check(num("SELECT COUNT(*) FROM v4_tonight WHERE userid = 2") == 1 and num("SELECT energy FROM users WHERE userid = 2") == 95 and num("SELECT money FROM users WHERE userid = 2") - m == pays > 0, "six at once from one player: done once, paid once what the page said, and one lot of energy", (outs, pays, num("SELECT money FROM users WHERE userid = 2") - m))
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND note LIKE 'Out in the city%'") >= 1 or num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page LIKE 'Out in the city%'") >= 1, "the book of accounts says where it came from")
    sql("UPDATE users SET energy = 1 WHERE userid = 3")
    check("Too tired" in send(b, "/wire.php?go=1", mark=mark, part=0, way=0) and num("SELECT COUNT(*) FROM v4_tonight WHERE userid = 3") == 0, "without the energy nothing happens, and the turn is still theirs")
    sql("UPDATE users SET jail = 5 WHERE userid = 3")
    check("Not from in here" in send(b, "/wire.php?go=1", mark=mark, part=0, way=0), "nor from a cell")

    # what most people did decides it, and it turns once
    for way in (0, 1, 2):
        mark = happening("fog", 4000, 3600)
        sql(f"INSERT INTO v4_tonight (mark, userid, part, way, ok, at) VALUES ('{mark}', 2, 0, {way}, 1, {NOW} - 90), ('{mark}', 3, 0, {way}, 0, {NOW} - 80), ('{mark}', 4, 0, {(way + 1) % 3}, 1, {NOW} - 5)")
        setting("engine_city_due", "'0'")
        said_before = num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'tipped it.%'")
        gate = threading.Barrier(3)
        th = [threading.Thread(target=lambda s=s: (gate.wait(), s.get("/index.php"))) for s in (a, b, c)]
        [t.start() for t in th]
        [t.join() for t in th]
        state = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_tonight'").split(":")
        check(state[:3] == [mark, str(way), "2"] and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'tipped it.%'") == said_before + 1, f"two of three went way {way}: it turns that way, with three pages open at once, and the Wire says so once", (state, wire()))
    page = a.get("/wire.php?go=1")[2]
    check(len(re.findall(r"name='way' value='(\d)'", page)) == 2 and "You tipped it" in page and "that holds whichever way" in page.lower(), "there are two more things to do, whoever tipped it is told, and the bonus has not moved")
    check("It has turned" in send(a, "/wire.php?go=1", mark=mark, part=0, way=0), "the first things are over")
    send(a, "/wire.php?go=1", mark=mark, part=1, way=0)
    check("You have had your turn" in send(a, "/wire.php?go=1", mark=mark, part=1, way=1) and num("SELECT COUNT(*) FROM v4_tonight WHERE userid = 2") == 2, "one of them, once")

    # with nobody about, the date decides; with no time left, or a crisis on, nothing does
    mark = happening("fog", 4000, 3600)
    setting("engine_city_due", "'0'")
    a.get("/index.php")
    first = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_tonight'").split(":")
    want = int(subprocess.run(["php", "-r", f"echo crc32('{mark}') % 3;"], capture_output=True, text=True).stdout)
    check(first[1:3] == [str(want), "0"], "with nobody there the date decides", first)
    mark = happening("fog", 1500, 60)
    setting("engine_city_due", "'0'")
    a.get("/index.php")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_tonight'").split(":")[1] == "9" and len(re.findall(r"name='way'", a.get("/wire.php?go=1")[2])) == 3, "opened too late to turn, it keeps its first three things to the end")

    # the end of it
    mark = happening("gala", 4000, 3600, 1, 2)
    sql(f"INSERT INTO v4_tonight (mark, userid, part, way, ok, money, at) VALUES ('{mark}', 2, 0, 0, 1, 50, {NOW}), ('{mark}', 3, 1, 1, 1, 900, {NOW}), ('{mark}', 4, 0, 1, 0, 0, {NOW})")
    setting("engine_happening", f"'docks:{num(f'SELECT {NOW}') + 9000}'")
    setting("engine_city_due", "'0'")
    a.get("/index.php")
    text = " | ".join(wire())
    check("3 people went out in it and did 3 things, of which 2 came off" in text and "had the best of it" in text and num("SELECT userid FROM v4_wire WHERE text LIKE 'had the best of it%' ORDER BY id DESC LIMIT 1") == 3, "when it is over the Wire says how the city did and who had the best of it", text)
    setting("engine_happening", "'off'")
    page = a.get("/wire.php?go=1")[2]
    check("name='way'" not in page and queries(page) <= 24, "with nothing on, the place says so")


def main():
    r = subprocess.run(["php", "tests/v4/up_year_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print(r.stdout.rstrip())
    check(r.returncode == 0, "the books, the sums and the drawings hold", r.stdout + r.stderr)
    with Server(int(os.environ.get("MCC_TEST_PORT", 8822))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        for n in (1, 2, 3):                            # three people who are not each other's second account
            sql(f"UPDATE users SET signedup = {NOW} - 90 * 86400, lastip_signup = '198.51.100.{n}', email = 'p{n}@example.com' WHERE username = 'player{n}'")
        p = {n: login(srv, n) for n in (1, 2, 3)}
        for part in (midwinter, firstlight, longtable, masks, others, tonight):
            try:
                part(srv, p)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e) + traceback.format_exc()[-900:])
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
