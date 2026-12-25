#!/usr/bin/env python3
"""The races, through the real pages: the card, betting, owning, sharing, breeding and the crooked side.

    python3 tests/v4/track.py

Needs a fresh game from tools/dev/setup.php. Time is moved by changing dates in the database; everything else is what a
player's browser would send.
"""
import json
import os
import re
import subprocess
import sys
import threading
import time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else ""


def login(srv, n):
    s = Session(srv.base)
    ok, why = s.login(f"player{n}", f"playerpass{n}")
    if not ok:
        raise RuntimeError(f"player{n} cannot log in: {why}")
    return s


def act(s, page, **post):
    """do something the way the page's own form does: fetch it, take its token, post; returns what the page said"""
    html = s.get("/" + page)[2]
    _, _, out = s.get("/" + page, dict(post, verf=token(html) or token(s.get("/track.php?t=stable")[2])))
    return said(out)


def together(sessions, page, posts):
    """each session has its own valid token, and all of them post at the same moment"""
    tokens = [token(s.get("/" + page)[2]) for s in sessions]
    if not all(tokens):
        check(False, f"{page}: every login has a token")
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t, post):
        gate.wait()
        out.append(said(s.get("/" + page, dict(post, verf=t))[2]))
    threads = [threading.Thread(target=go, args=(s, t, p)) for s, t, p in zip(sessions, tokens, posts)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def due():
    """the next page has the races' work to do"""
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_track_due'")


def run(s, race):
    """bring a race to its off, let it be run, then let it be paid; returns the page while it was running"""
    sql(f"UPDATE v4_track_races SET off = UNIX_TIMESTAMP() - 1 WHERE id = {race}")
    due()
    live = s.get(f"/track.php?t=race&r={race}")[2]
    sql(f"UPDATE v4_track_races SET off = UNIX_TIMESTAMP() - 60 WHERE id = {race}")
    due()
    s.get("/track.php")
    return live


def prices(page, horse):
    return tuple(int(re.search(rf"name='{k}{horse}' value='(\d+)'", page).group(1)) for k in "wp")


def seen(page, do):
    """the price in the hidden field of one form"""
    for f in re.findall(r"<form.*?</form>", page, re.S):
        if f"name='do' value='{do}'" in f:
            m = re.search(r"name='seen' value='(\d+)'", f)
            return int(m.group(1)) if m else 0
    return -1


def betting(p1, p2, same):
    page = p1.get("/track.php")[2]
    check("Next off" in page and "The Thousand Lamps" in page, "the card is published and says what is next", page[-400:])
    check(num("SELECT COUNT(*) FROM v4_track_meetings") in (6, 7) and num("SELECT COUNT(DISTINCT city) FROM v4_track_meetings") > 2, "a day of meetings, in several cities")
    n = num("SELECT COUNT(*) FROM v4_track_horses")
    due()
    ts = [threading.Thread(target=s.get, args=("/track.php",)) for s in same]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(num("SELECT COUNT(*) FROM v4_track_horses") == n and num("SELECT COUNT(*) FROM v4_track_races") == 5 * num("SELECT COUNT(*) FROM v4_track_meetings"), "six pages doing the day's work at once do it once")

    wait = num("SELECT MIN(starts) - UNIX_TIMESTAMP() FROM v4_track_meetings") - 10000
    if num("SELECT COUNT(*) FROM v4_track_races WHERE state = 'open'") == 0 and wait > 0:
        # begun in the hour between one meeting's start and the next one's entries closing: bring the next one forward
        first = num("SELECT MIN(slot) FROM v4_track_meetings")
        sql(f"UPDATE v4_track_races SET off = off - {wait} WHERE slot = {first}; UPDATE v4_track_meetings SET starts = starts - {wait} WHERE slot = {first}")
        due()
        p1.get("/track.php")
    # the closest races first: behind a runaway favourite the fourth horse can be at more than 50/1, where $100 is over what the house will owe
    ids = sorted((int(x[0]) for x in sql("SELECT id FROM v4_track_races WHERE state = 'open' ORDER BY id")),
                 key=lambda r: num(f"SELECT win FROM v4_track_runners WHERE race = {r} ORDER BY win LIMIT 3, 1"))
    race = ids[0]
    url = f"track.php?t=race&r={race}"
    page = p1.get("/" + url)[2]
    field = [int(x[0]) for x in sql(f"SELECT horse FROM v4_track_runners WHERE race = {race} ORDER BY win")]
    check(len(field) == 8 and page.count("class='tk-run") == 8, "eight run, all in the paper")
    check(num(f"SELECT SUM(pos) + SUM(official) + SUM(behind) FROM v4_track_runners WHERE race = {race}") == 0, "no result exists anywhere before the off")
    check("data-race" not in page and "score" not in page.split("class='tk'")[-1], "and nothing in the page tells")
    back = field[3]
    win, place = prices(page, back)
    before = money()
    limit = num("SELECT level FROM users WHERE userid = 2") * 500
    out = act(p1, url, do="bet", kind="win", horse=back, stake=100, **{f"w{back}": win + 25})
    check("moved" in out and money() == before, "a price that is not the one on the board is refused", out)
    out = act(p1, url, do="bet", kind="win", horse=back, stake=limit + 100, **{f"w{back}": win})
    check(money() == before, "no more than the house lets you stake", out)
    for bad in (dict(kind="show", horse=back, stake=100), dict(kind="win", horse=999999, stake=100), dict(kind="win", horse=back, stake=0), dict(kind="two", horse=back, second=back, stake=100), dict(kind="win", horse="x", stake="1e3")):
        out = act(p1, url, do="bet", **bad, **{f"w{back}": win})
        check(money() == before and out != "", f"refused: {bad}", out)
    p1.get("/" + url, dict(do="bet", kind="win", horse=back, stake=100, **{f"w{back}": win}))
    check(money() == before, "no token, no bet")
    outs = together(same, url, [dict(do="bet", kind="win", horse=back, stake=100, **{f"w{back}": win})] * 6)
    check(money() == before - 100 and num("SELECT COUNT(*) FROM v4_track_bets") == 1, "the same slip from six logins is one slip", outs)
    page = p1.get("/backroom.php?t=book")[2]
    check("The races" in page, "the Back Room's book shows it")

    # a pair is priced first and taken after
    a, b = field[0], field[1]
    page = p1.get("/" + url)[2]
    out = p1.get("/" + url, dict(do="bet", kind="two", horse=a, second=b, stake=100, verf=token(page)))[2]
    price = seen(out, "sure")
    check(price > 100, "first and second is quoted before it is written", said(out))
    act(p1, url, do="sure", kind="two", horse=a, second=b, stake=100, seen=price)
    check(money() == before - 200, "and taken at that quote")

    # one loss limit for the whole house
    sql("UPDATE v4_back_players SET cap = 250 WHERE userid = 2") if one("SHOW TABLES LIKE 'v4_back_players'") else None
    r2 = ids[1]
    f2 = [int(x[0]) for x in sql(f"SELECT horse FROM v4_track_runners WHERE race = {r2} ORDER BY win")]
    p1.get("/backroom.php?t=book")
    act(p1, "backroom.php?t=book", do="limit", limit=200, cap=200)
    page = p1.get(f"/track.php?t=race&r={r2}")[2]
    w2 = prices(page, f2[2])[0]
    out = act(p1, f"track.php?t=race&r={r2}", do="bet", kind="win", horse=f2[2], stake=100, **{f"w{f2[2]}": w2})
    check(money() == before - 200 and "loss limit" in page, "the Back Room's own limit stops a bet at the races", out)

    # the race itself, once, then the money, once
    held = money()
    live = run(p1, race)
    m = re.search(r"data-race='([^']+)'", live)
    data = json.loads(m.group(1).replace("&#039;", "'")) if m else {}
    check(len(data.get("field", [])) == 8 and data["secs"] in range(25, 36), "the race is played for about half a minute")
    check("<summary>The result</summary>" in live and "class='tk-result' id='tk-result' open" not in live, "with the result under a lid")
    order = {int(x[0]): int(x[1]) for x in sql(f"SELECT horse, official FROM v4_track_runners WHERE race = {race}")}
    check(sorted(order.values()) == list(range(1, 9)), "every runner has a place")
    ends = {x["pos"]: x["path"][-1] for x in data["field"]}
    check([ends[k] for k in sorted(ends)] == sorted(ends.values()) and ends[1] == 0, "and the horses drawn finish in the order they finished")
    won = (100 * win // 100 if order[back] == 1 else 0) + (100 * price // 100 if order[a] == 1 and order[b] == 2 else 0)
    due()
    ts = [threading.Thread(target=s.get, args=("/track.php",)) for s in same]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(money() == held + won and num("SELECT COUNT(*) FROM v4_track_bets WHERE state = 'open'") == 0, "slips are settled at the price on them, once", (money(), held, won))
    out = act(p1, url, do="bet", kind="win", horse=field[4], stake=100, **{f"w{field[4]}": 500})
    check(money() == held + won, "nobody bets on a race that has been run", out)

    # a sure winner, to see the paying
    page = p2.get(f"/track.php?t=race&r={r2}")[2]
    w2, pl2 = prices(page, f2[2])
    start = money(3)
    act(p2, f"track.php?t=race&r={r2}", do="bet", kind="win", horse=f2[2], stake=100, **{f"w{f2[2]}": w2})
    page = p2.get(f"/track.php?t=race&r={r2}")[2]
    pl2 = prices(page, f2[2])[1]
    act(p2, f"track.php?t=race&r={r2}", do="bet", kind="place", horse=f2[2], stake=100, **{f"p{f2[2]}": pl2})
    check(money(3) == start - 200, "two bets on one horse")
    sql(f"UPDATE v4_track_runners SET score = 900000 WHERE race = {r2} AND horse = {f2[2]}")
    run(p2, r2)
    check(money(3) == start - 200 + w2 + pl2, "both pay at the price on the slip", (money(3) - start, w2, pl2))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%came in%'") == 2, "and say so in the events")
    return ids[2:]


def owning(p1, p2, p3, same):
    sql("UPDATE users SET money = 5000000 WHERE userid IN (2, 3, 4)")
    page = p1.get("/track.php?t=sales")[2]
    check(page.count("class='lot'") == 8, "eight lots in the ring")
    h = num("SELECT id FROM v4_track_horses WHERE lot > 0 AND mark BETWEEN 45 AND 64 ORDER BY mark LIMIT 1")
    url = f"track.php?t=horse&h={h}"
    price = seen(p1.get("/" + url)[2], "buy")
    before = money()
    out = act(p1, url, do="buy", horse=h, seen=1)
    check(money() == before and "price" in out, "a price of your own is refused", out)
    both = same[:3] + [p2, p3]
    outs = together(both, url, [dict(do="buy", horse=h, seen=price)] * 5)
    spent = 15000000 - num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)")
    check(spent == price and num(f"SELECT SUM(n) FROM v4_track_shares WHERE horse = {h}") == 10, "five hands up, one buyer", (spent, price, outs))
    sql(f"UPDATE v4_track_horses SET owner = 2 WHERE id = {h}")
    sql(f"DELETE FROM v4_track_shares WHERE horse = {h}")
    sql(f"INSERT INTO v4_track_shares (horse, userid, n) VALUES ({h}, 2, 10)")
    sql("UPDATE users SET money = 5000000 WHERE userid IN (2, 3, 4)")

    out = act(p1, url, do="name", horse=h, name="<b>Nag</b>")
    check("letters" in out, "a name with tags in it is refused", out)
    act(p1, url, do="name", horse=h, name="O'Malley's Hat")
    page = p1.get("/" + url)[2]
    check("O&#039;Malley&#039;s Hat" in page or "O&#39;Malley&#39;s Hat" in page, "a name is kept, and printed safely")
    for who, do in ((p2, dict(do="name", name="Mine Now")), (p2, dict(do="work", work="gallop")), (p2, dict(do="sell", seen=1)), (p2, dict(do="retire", to="stud")), (p2, dict(do="offer", who="player2", n=3))):
        out = act(who, url, horse=h, **do)
        check(num(f"SELECT owner FROM v4_track_horses WHERE id = {h}") == 2 and "not yours" in out or "already" in out, f"nobody else may {do['do']} it", out)

    b = money()
    outs = together(same, url, [dict(do="work", horse=h, work="gallop")] * 6)
    row = sql(f"SELECT owed, worked = CURDATE() FROM v4_track_horses WHERE id = {h}")[0]
    check(b - money() == int(row[0]) > 0 and row[1] == "1", "six gallops at once are one gallop", (b - money(), row, outs))

    # partners
    out = act(p1, url, do="offer", horse=h, who="player2", n=8)
    check("at most" in out, "whoever holds the reins keeps three", out)
    act(p1, url, do="offer", horse=h, who="player2", n=3)
    share = seen(p2.get("/" + url)[2], "shares")
    a, c = money(2), money(3)
    twin = [p2, login(p2_srv, 2), login(p2_srv, 2)]
    together(twin, url, [dict(do="shares", horse=h, n=3, seen=share)] * 3)
    check(money(3) == c - share and money(2) == a + share and num(f"SELECT n FROM v4_track_shares WHERE horse = {h} AND userid = 3") == 3, "shares are bought once and paid for at the printed price", (money(3) - c, money(2) - a, share))
    out = act(p3, url, do="shares", horse=h, n=2, seen=share)
    check("offered" in out and num(f"SELECT COUNT(*) FROM v4_track_shares WHERE horse = {h} AND userid = 4") == 0, "nobody buys what they were not offered", out)

    # a trainer's horse: four at most, and out again at a loss
    t = num("SELECT id FROM v4_track_horses WHERE owner = 0 AND state = 'in' AND lot = 0 AND entered = 0 AND mark < 60 AND foaled > UNIX_TIMESTAMP() - 80 * 86400 LIMIT 1")
    turl = f"track.php?t=horse&h={t}"
    page = p3.get("/" + turl)[2]
    s1 = int(re.search(r"name='seen1' value='(\d+)'", page).group(1))
    b = money(4)
    out = act(p3, turl, do="shares", horse=t, n=5, seen=5 * s1, seen5=5 * s1)
    check(money(4) == b, "no more than four shares of a trainer's horse", out)
    act(p3, turl, do="shares", horse=t, n=4, seen4=4 * s1)
    check(money(4) == b - 4 * s1, "four are sold")
    back = seen(p3.get("/" + turl)[2], "cashout")
    act(p3, turl, do="cashout", horse=t, seen=back)
    act(p3, turl, do="cashout", horse=t, seen=back)
    check(money(4) == b - 4 * s1 + back and back < 4 * s1, "sold back once, for less than they cost", (back, 4 * s1))

    # into a race
    page = p1.get("/" + url)[2]
    races = [int(x) for x in re.findall(r"name='race' value='(\d+)'", page)]
    if not races:
        check(False, "there is a race for it", page[-300:])
        return h
    closed = num("SELECT id FROM v4_track_races WHERE state = 'open' LIMIT 1")
    high = num("SELECT r.id FROM v4_track_races r JOIN v4_track_meetings m ON m.slot = r.slot WHERE r.state = 'card' AND r.kind = 'juvenile' OR r.class = 0 LIMIT 1")
    out = act(p1, url, do="enter", horse=h, race=closed, jockey=3, orders="s")
    check("closed" in out, "a race whose entries have closed takes no more", out)
    b = money()
    together(same, url, [dict(do="enter", horse=h, race=races[-1 - (i % 2)], jockey=3, orders="s") for i in range(6)])
    check(num(f"SELECT COUNT(*) FROM v4_track_runners WHERE horse = {h}") == 1 and b > money(), "entered once, for one race")
    out = act(p1, url, do="sell", horse=h, seen=1)
    check("down to run" in out, "not sold while it is down to run", out)
    act(p1, url, do="scratch", horse=h)
    check(num(f"SELECT entered FROM v4_track_horses WHERE id = {h}") == 0, "and taken out again")
    race = races[0]
    act(p1, url, do="enter", horse=h, race=race, jockey=3, orders="s")
    slot = num(f"SELECT slot FROM v4_track_races WHERE id = {race}")
    sql(f"UPDATE v4_track_races SET off = UNIX_TIMESTAMP() + 5000 + no WHERE slot = {slot}")
    sql(f"UPDATE v4_track_meetings SET starts = UNIX_TIMESTAMP() + 5001 WHERE slot = {slot}")
    due()
    page = p1.get(f"/track.php?t=race&r={race}")[2]
    check("O&#039;Malley&#039;s Hat" in page and "(yours)" not in page and "tk-run me" in page, "the entries close and it is in the paper")
    out = act(p1, url, do="scratch", horse=h)
    check("It runs" in out, "too late to take it out", out)
    crooked(p1, p2, race, h)

    # win: costs come back first, then tenths
    owed = num(f"SELECT owed FROM v4_track_horses WHERE id = {h}")
    purse = num(f"SELECT purse FROM v4_track_races WHERE id = {race}")
    sql(f"UPDATE v4_track_runners SET score = 900000, fix = 0 WHERE race = {race} AND horse = {h}")
    sql(f"UPDATE v4_track_plots SET state = 'clear' WHERE race = {race} AND kind IN ('ringer', 'nobble')")
    b2, b3 = money(2), money(3)
    run(p1, race)
    prize = purse * 60 // 100
    split = prize - min(owed, prize)
    want = [split * 7 // 10 + min(owed, prize), split * 3 // 10]
    got = [num(f"SELECT due FROM v4_track_shares WHERE horse = {h} AND userid = {u}") for u in (2, 3)]
    check(got == want, "the prize pays what the horse cost, then each their part", (got, want))
    together(same, "track.php?t=stable", [dict(do="collect")] * 6)
    check(money(2) == b2 + want[0], "collected once", (money(2) - b2, want[0]))
    act(p2, "track.php?t=stable", do="collect")
    check(money(3) == b3 + want[1], "and by the partner")
    out = act(p1, url, do="retire", horse=h, to="stud")
    check("Others own" in out, "not retired over a partner's head", out)
    return h


def crooked(p1, p2, race, h):
    url = f"track.php?t=race&r={race}"
    city = num(f"SELECT city FROM v4_track_races WHERE id = {race}")
    sql(f"UPDATE users SET location = {city % 5 + 1} WHERE userid = 2")
    fix = num(f"SELECT SUM(ABS(fix)) FROM v4_track_runners WHERE race = {race}")
    out = act(p1, url, do="nobble")
    check(num(f"SELECT SUM(ABS(fix)) FROM v4_track_runners WHERE race = {race}") == fix and "at the course" in out, "nobody is nobbled from another city", out)
    b = money()
    act(p1, url, do="tip", lad=1)
    act(p1, url, do="tip", lad=1)
    price = b - money()
    check(price > 0 and num(f"SELECT COUNT(*) FROM v4_track_plots WHERE race = {race} AND kind = 'tip1' AND userid = 2") == 1, "a tip is sold once")
    out = act(p1, url, do="tip", lad=7)
    check(b - money() == price, "there is no eighth stable boy", out)
    out = act(p2, url, do="ringer")
    check("nothing in that race" in out, "a ringer needs a horse of your own", out)
    act(p1, url, do="ringer")
    act(p1, url, do="ringer")
    check(num(f"SELECT fix FROM v4_track_runners WHERE race = {race} AND horse = {h}") == 10000, "a ringer goes in once")
    fav = sql(f"SELECT horse, owner FROM v4_track_runners WHERE race = {race} ORDER BY win, p DESC LIMIT 1")[0]
    sql(f"UPDATE users SET location = {city}, brave = maxbrave WHERE userid = 2")
    sql("UPDATE v4_track_people SET file = 0")
    act(p1, url, do="nobble")
    act(p1, url, do="nobble")
    jail = num("SELECT jail FROM users WHERE userid = 2")
    hit = num(f"SELECT fix FROM v4_track_runners WHERE race = {race} AND horse = {fav[0]}")
    check(int(fav[1]) > 0 or jail > 0 or hit in (-15000, -5000), "the favourite is nobbled once, or you are caught at it", (fav, jail, hit))
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def stewards(p1, race):
    """somebody who is caught: no prize, a fine, slips void, warned off"""
    f = [int(x[0]) for x in sql(f"SELECT horse FROM v4_track_runners WHERE race = {race} AND owner = 0 ORDER BY win")]
    h = f[3]
    sql("DELETE FROM v4_track_bets")
    sql(f"UPDATE v4_track_runners SET owner = 2, score = 900000 WHERE race = {race} AND horse = {h}")
    sql(f"INSERT INTO v4_track_plots (race, kind, userid, horse, at) VALUES ({race}, 'ringer', 2, {h}, UNIX_TIMESTAMP())")
    sql("INSERT INTO v4_track_people (userid, file, file_at) VALUES (2, 100, UNIX_TIMESTAMP()) ON DUPLICATE KEY UPDATE file = 100, file_at = UNIX_TIMESTAMP()")
    sql(f"INSERT INTO v4_track_bets (userid, race, kind, horse, stake, price, day, at) VALUES (2, {race}, 'win', {h}, 100, 500, CURDATE(), UNIX_TIMESTAMP())")
    b = money()
    run(p1, race)
    r = sql(f"SELECT pos, official FROM v4_track_runners WHERE race = {race} AND horse = {h}")[0]
    state = one(f"SELECT state FROM v4_track_bets WHERE race = {race}")
    if state == "void" and r[1] != "1":
        check(money() < b and num("SELECT warned > UNIX_TIMESTAMP() FROM v4_track_people WHERE userid = 2") == 1, "a ringer found out: placed last, fined, slip void, warned off", (r, state))
        page = p1.get("/track.php")[2]
        check("warned off every course" in page, "and told so")
        second = num(f"SELECT official FROM v4_track_runners WHERE race = {race} AND pos = 2")
        check(second == 1, "the next one home gets the race")
    else:
        check(r[1] == "1" and state == "won" and money() == b + 500, "a ringer not found out keeps the race", (r, state, money() - b))
    sql("UPDATE v4_track_people SET warned = 0, file = 0")


def breeding(p1, same):
    m = num("SELECT id FROM v4_track_horses WHERE sex = 'f' AND owner = 0 AND entered = 0 AND state = 'in' AND lot = 0 AND foaled BETWEEN UNIX_TIMESTAMP() - 120 * 86400 AND UNIX_TIMESTAMP() - 50 * 86400 AND id NOT IN (SELECT horse FROM v4_track_shares) LIMIT 1")
    sql(f"UPDATE v4_track_horses SET owner = 2 WHERE id = {m}")
    sql(f"INSERT INTO v4_track_shares (horse, userid, n) VALUES ({m}, 2, 10)")
    act(p1, f"track.php?t=horse&h={m}", do="retire", horse=m, to="stud")
    check(one(f"SELECT state FROM v4_track_horses WHERE id = {m}") == "mare", "a mare is retired to breed")
    page = p1.get("/track.php?t=stud")[2]
    s = num("SELECT id FROM v4_track_horses WHERE state = 'stud' AND owner = 0 ORDER BY mark LIMIT 1")
    fee = int(re.search(rf"name='stud' value='{s}'.*?name='seen' value='(\d+)'", page, re.S).group(1))
    b = money()
    together(same, "track.php?t=stud", [dict(do="breed", horse=m, stud=s, seen=fee)] * 6)
    check(money() == b - fee and num(f"SELECT due > 0 FROM v4_track_horses WHERE id = {m}") == 1, "one stud fee for one foal", (b - money(), fee))
    sql(f"UPDATE v4_track_horses SET due = UNIX_TIMESTAMP() - 5 WHERE id = {m}")
    due()
    ts = [threading.Thread(target=x.get, args=("/track.php",)) for x in same]
    [t.start() for t in ts]
    [t.join() for t in ts]
    foals = sql(f"SELECT id, sire, state FROM v4_track_horses WHERE dam = {m}")
    check(len(foals) == 1 and int(foals[0][1]) == s, "one foal, with its father's name in the book", foals)
    f = foals[0][0]
    out = act(p1, f"track.php?t=horse&h={f}", do="breakin", horse=f)
    check("too young" in out, "a foal is not ridden", out)
    sql(f"UPDATE v4_track_horses SET foaled = foaled - 15 * 86400 WHERE id = {f}")
    act(p1, f"track.php?t=horse&h={f}", do="breakin", horse=f)
    check(one(f"SELECT state FROM v4_track_horses WHERE id = {f}") == "in", "two weeks on it goes into training")
    out = act(p1, f"track.php?t=horse&h={f}", do="retire", horse=f, to="island")
    check("island" in out and one(f"SELECT state FROM v4_track_horses WHERE id = {f}") == "in", "no island, no retirement on it", out)
    sell = seen(p1.get(f"/track.php?t=horse&h={f}")[2], "sell")
    check(0 < sell <= 3000 < fee + 1, "an unraced foal sells for less than it cost to make", (sell, fee))
    b = money()
    together(same, f"track.php?t=horse&h={f}", [dict(do="sell", horse=f, seen=sell)] * 6)
    check(money() == b + sell, "and is sold once", (money() - b, sell))


def pages(p1):
    for t in ("card", "stable", "sales", "stud", "hall"):
        _, _, page = p1.get(f"/track.php?t={t}")
        q = re.search(r"(\d+) quer", page)
        check("class='tk'" in page and (q is None or int(q.group(1)) <= 24), f"{t}: opens, within 24 queries", q and q.group(0))
    check("No such race" in p1.get("/track.php?t=race&r=99999999")[2] and "No such horse" in p1.get("/track.php?t=horse&h=99999999")[2], "a race or a horse that is not there says so")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    h = num("SELECT id FROM v4_track_horses WHERE owner = 2 AND state = 'mare' LIMIT 1")
    out = act(p1, f"track.php?t=horse&h={h}", do="name", horse=h, name="Cell Block")
    check(num("SELECT COUNT(*) FROM v4_track_horses WHERE name = 'Cell Block'") == 0, "nothing is done from jail", out)
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def fairness():
    r = subprocess.run(["php", os.path.join(ROOT, "tools/dev/track_odds.php"), "--quick"], capture_output=True, text=True, cwd=ROOT)
    try:
        x = json.loads(r.stdout)
    except ValueError:
        return check(False, "the prices can be simulated", r.stdout + r.stderr)
    check(x["best"] <= 0.9651 and x["knows"] < 0.98, "no price anywhere returns more than 96.5% of the stake", x)
    check(x["guess"] < x["reader"] and x["liar"] < x["honest"] < 1, "reading the paper beats guessing, and a true tip beats a lie, but nothing beats the house", x)
    check(x["guess"] > 0.7, "a guess is not robbery either", x)


p2_srv = None


def main():
    global p2_srv
    with Server(int(os.environ.get("MCC_TEST_PORT", 18099))) as srv:
        p2_srv = srv
        p1 = login(srv, 1)
        p1.get("/index.php")                      # the first page load brings the database up to date
        for _ in range(40):                       # on a busy machine another page may still be at it
            if num("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema'") >= 105:
                break
            time.sleep(1)
            p1.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE users SET money = 100000 WHERE userid IN (2, 3, 4)")
        p2, p3 = login(srv, 2), login(srv, 3)
        same = [p1] + [login(srv, 1) for _ in range(5)]
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'horses_won_1', 1 FROM users")
        left = betting(p1, p2, same)
        owning(p1, p2, p3, same)
        stewards(p1, left[0])
        breeding(p1, same)
        pages(p1)
        fairness()
        srv.log.flush()
        log = open(srv.log.name, encoding="latin-1").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Deprecated|Fatal|Parse)|LMCodes fault", x)]
        check(not bad, "no PHP errors were logged", bad[:3])
    print(f"\n{failed} FAILED" if failed else "\nThe races: all good.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
