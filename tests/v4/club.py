#!/usr/bin/env python3
"""LMCodes: Your Club, end to end over HTTP, checked against the database."""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"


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


def club(col, uid=2):
    return one(f"SELECT `{col}` FROM v4_clubs WHERE userid = {uid}")


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "(nothing said)"


def token(body):
    m = re.search(r"name='verf' value='([^']+)'", body)
    return m.group(1) if m else ""


def act(s, page="/club.php", **post):
    body = s.get(page)[2]
    code, _, body = s.get(page, dict(post, verf=token(body)))
    assert code == 200 and "Something broke" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def logins(srv, n, who="player1", pool={}):                 # noqa: B006
    """n devices of one player, signed in once and kept"""
    have = pool.setdefault(who, [])
    while len(have) < n:
        s = Session(srv.base)
        s.login(who, who.replace("player", "playerpass"))
        have.append(s)
    return have[:n]


def look_at_once(srv, n, page, who="player1"):
    ready = [threading.Thread(target=x.get, args=(page,)) for x in logins(srv, n, who)]
    [t.start() for t in ready]
    [t.join() for t in ready]


def at_once(srv, n, page="/club.php", who="player1", **post):
    out = []
    ready = [(s, token(s.get(page)[2])) for s in logins(srv, n, who)]
    gate = threading.Barrier(n)

    def go(s, t):
        gate.wait()
        out.append(said(s.get(page, dict(post, verf=t))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def opening(srv, s, s2):
    print("Opening")
    sql("UPDATE users SET level = 20, money = 100000, location = 1 WHERE userid = 2")
    was = token(s.get("/club.php")[2])
    sql("UPDATE users SET level = 4 WHERE userid = 2")
    out = said(s.get("/club.php", {"do": "found", "name": "The Lit Match", "verf": was})[2])
    check("level 5" in out and club("name") is None, "nobody under level 5 opens a club", out)
    sql("UPDATE users SET level = 20, money = 19999 WHERE userid = 2")
    out, _ = act(s, do="found", name="The Lit Match")
    check("do not have it" in out and money() == 19999, "the keys have to be paid for", out)
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    out = [act(s, do="found", name=n)[0] for n in ("!", "x" * 40, "the second WIFE")]
    check("letters" in out[0] and "letters" in out[1] and "of that name" in out[2] and club("name") is None, "a name has to fit, and not be taken", out)
    s.get("/club.php", {"do": "found", "name": "Stolen", "verf": "nonsense"})
    check(club("name") is None and money() == 1000000, "without the token nothing is opened")
    out = at_once(srv, 5, do="found", name="A <b>Lit</b> Match", style="cut", colour="#6DB9F2", motif="cat", frame="nonsense", dead="3")
    check(sum("has its lights" in o for o in out) == 1 and money() == 980000 and num("SELECT COUNT(*) FROM v4_club_rooms WHERE userid = 2") == 2, "opened five times at once, it is opened and paid for once", (out, money()))
    body = s.get("/club.php")[2]
    check("<b>Lit" not in body and "&lt;b&gt;" in body, "the name is shown as it was typed, and not as HTML")
    sign = json.loads(club("sign"))
    check(sign["style"] == "cut" and sign["frame"] == "none" and sign["dead"] == 3, "the sign is what was chosen, without what is not on the list", sign)
    sql("UPDATE users SET level = 9, money = 100000, location = 1 WHERE userid = 3")
    out, _ = act(s2, do="found", name="a blitb MATCH")
    check("of that name" in out, "the same letters with other spaces are the same name", out)
    out, _ = act(s, "/club.php?p=house", do="sign", name="The Lit Match", style="tube", colour="#F5B73B", frame="arch", motif="cat", dead="0")
    check("sign is up" in out and club("name") == "The Lit Match", "a new name can be bought", out)


def building(srv, s):
    print("The building")
    page = "/club.php?p=house"
    before = money()
    out = [act(s, page, do="fit", kind=k, room=r)[0] for k, r in (("cellar", 3), ("roof", 1), ("booth", 9), ("pool", 1), ("office", 3))]
    check("goes in the cellar" in out[0] and "top floor" in out[1] and "no such room" in out[2] and "heard of" in out[3] and "needs its bar" in out[4] and money() == before, "rooms go where they can, and the bar is not built over", out)
    act(s, page, do="fit", kind="cellar", room=1)
    act(s, page, do="fit", kind="office", room=2)
    check(money() == before - 12000 and num("SELECT COUNT(*) FROM v4_club_rooms WHERE userid = 2") == 4, "two rooms are built for $12,000", money())
    act(s, page, do="fit", kind="bar", room=2)
    check(num("SELECT room FROM v4_club_rooms WHERE userid = 2 AND kind = 'bar'") == 2 and num("SELECT room FROM v4_club_rooms WHERE userid = 2 AND kind = 'office'") == 3 and money() == before - 12000, "a room that is moved onto another swaps with it, free")
    out, _ = act(s, page, do="better", kind="bar", **{"from": 1})
    check("bigger" in out or "will not take" in out, "a small house takes nothing better", out)
    out, _ = act(s, page, do="bigger", **{"from": 1})
    check("better name" in out, "the bank wants a name before it lends the corner house", out)
    sql("UPDATE v4_clubs SET standing = 120 WHERE userid = 2")
    before = money()
    out = at_once(srv, 4, page, do="bigger", **{"from": 1})
    check(club("tier") == "2" and money() == before - 150000, "built four times at once, it is built and paid for once", (out, money()))
    out = at_once(srv, 4, page, do="better", kind="bar", **{"from": 1})
    check(num("SELECT level FROM v4_club_rooms WHERE userid = 2 AND kind = 'bar'") == 2 and money() == before - 210000, "so is a better bar", out)


def running(srv, s):
    print("People, and what they drink")
    page = "/club.php?p=staff"
    offered = re.findall(r"name='kind' value='(\w+)'", s.get(page)[2])
    out, _ = act(s, page, do="hire", kind=offered[0])
    check("works for you" in out and offered[0] in club("staff"), "somebody who is looking for work is hired", out)
    every = ["gethin", "mags", "bishop", "lenny", "ivo"]
    out, _ = act(s, page, do="hire", kind=[w for w in every if w not in offered][0])
    check("not looking" in out, "somebody who is not, is not", out)
    out, _ = act(s, page, do="cases", n=500)
    out2, _ = act(s, page, do="cases", n=20)
    out3, _ = act(s, page, do="cases", n=4)
    check("how many" in out and "room for 14 more" in out2 and json.loads(club("stock"))["rail"] == 12, "cases are bought up to what the cellar holds", (out, out2, out3))
    sql(f"INSERT INTO v4_barrels (userid, state, grain, cask, proof, laid, peak, top, cost, grade) VALUES (2, 'bottled', 'salt', 'oak', 'straight', {NOW}, 1, 1, 1, 80), (3, 'bottled', 'salt', 'oak', 'straight', {NOW}, 1, 1, 1, 80)")
    mine, theirs = one("SELECT MAX(id) FROM v4_barrels WHERE userid = 2"), one("SELECT MAX(id) FROM v4_barrels WHERE userid = 3")
    out, _ = act(s, page, do="load", barrel=theirs)
    check("not carrying" in out, "nobody brings in another player's load", out)
    out = at_once(srv, 4, page, do="load", barrel=mine)
    stock = json.loads(club("stock"))
    check(sum(b["n"] for b in stock["own"]) == 5 and one(f"SELECT state FROM v4_barrels WHERE id = {mine}") == "sold", "a load from the still makes five cases, once", (out, stock))
    sql("REPLACE INTO v3_trade_cargo (userid, good, qty, paid) VALUES (2, 'caviar', 6, 600)")
    out, _ = act(s, page, do="goods", kind="caviar", n=3)
    check(one("SELECT CONCAT(qty, ' ', paid) FROM v3_trade_cargo WHERE userid = 2 AND good = 'caviar'") == "3 300" and json.loads(club("stock"))["fine"]["caviar"] == 3, "goods from the trading post go into the cellar", out)
    sql("UPDATE v4_clubs SET stock = JSON_SET(stock, '$.rail', 2) WHERE userid = 2")
    out, _ = act(s, page, do="goods", kind="caviar", n=4)
    check("not carrying" in out, "and no more of them than are carried", out)
    sql("UPDATE v4_clubs SET till = 5000 WHERE userid = 2")
    before = money()
    out = at_once(srv, 4, do="till", way="out", amount="")
    check(money() == before + 5000 and club("till") == "0", "the till is emptied once", out)
    out, _ = act(s, do="till", way="in", amount=900000)
    check("float" in out and money() == before + 5000, "the till is not a bank", out)
    act(s, do="till", way="in", amount=20000)
    check(club("till") == "20000", "a float goes in")


def night(srv, s):
    print("A night")
    offers = re.findall(r"name='kind' value='(\w+)'", s.get("/club.php?p=acts")[2])
    out, _ = act(s, "/club.php?p=acts", do="book", kind=offers[0])
    check("booked" in out and club("act") == offers[0], "an act that is in town is booked", out)
    famous = [a for a in re.findall(r"^        '(\w+)' => \[", open(os.path.join(ROOT, "engine/club/cast.php"), encoding="latin-1").read(), re.M)][:24]
    sql(f"INSERT INTO v4_acts (act, fame, was, week) VALUES ('{famous[-1]}', 990, 990, 'x') ON DUPLICATE KEY UPDATE fame = 990")
    out, _ = act(s, "/club.php?p=acts", do="book", kind=famous[-1])
    check(club("act") == offers[0], "somebody far too famous is not", out)
    sql("DELETE FROM v4_acts")
    act(s, do="decide", step=0, way="a")
    check(one("SELECT COUNT(*) FROM v4_club_nights") == "0", "nothing is decided before the doors are open")
    out = at_once(srv, 5, do="open", theme="black", door="open", price="fair", pour="own", treat="caviar", orders="evil")
    n = sql("SELECT state, step, data FROM v4_club_nights WHERE userid = 2")
    d = json.loads(n[0][2])
    check(len(n) == 1 and sum("doors are open" in o for o in out) == 1 and num("SELECT till FROM v4_clubs WHERE userid = 2") < 20000, "opened five times at once, the doors open and are paid for once", out)
    check(d["plan"]["theme"] == "black" and d["plan"]["orders"] == "careful" and len(d["deck"]) == 3 and all(d["deck"]), "the night has its plan and three cards", d)
    body = s.get("/club.php")[2]
    check(all(f"value='{k}'" in body for k in "ab") and re.search(r"\d+%|Certain", body), "the choices are shown with their chances")
    out, _ = act(s, do="decide", step=0, way="z")
    check(num("SELECT step FROM v4_club_nights WHERE userid = 2") == 0, "a way that is not offered is refused", out)
    at_once(srv, 5, do="decide", step=0, way="a")
    check(num("SELECT step FROM v4_club_nights WHERE userid = 2") == 1 and len(json.loads(one("SELECT data FROM v4_club_nights WHERE userid = 2"))["log"]) == 1, "decided five times at once, it is decided once")
    act(s, do="decide", step=1, way="a")
    out, body = act(s, do="decide", step=2, way="a")
    check("late enough" in out and num("SELECT step FROM v4_club_nights WHERE userid = 2") == 2, "the small hours have to be waited for", out)
    sql("UPDATE v4_club_nights SET next_at = 0")
    till = num("SELECT till FROM v4_clubs WHERE userid = 2")
    out = at_once(srv, 5, do="decide", step=2, way="b")
    n = sql("SELECT state, buzz, guests, net, data FROM v4_club_nights WHERE userid = 2")[0]
    total = json.loads(n[4])["sum"]
    check(n[0] == "done" and num("SELECT till FROM v4_clubs WHERE userid = 2") == till + total["in"] and club("nights") == "1", "the night ends once, and what it took is in the till", (n[:4], total))
    check(num("SELECT nights FROM v4_club_acts WHERE userid = 2") == 1 and num("SELECT points FROM v4_club_weeks WHERE userid = 2") == int(n[1]), "the act has played, and the week has a point for each point of the night")
    check(json.loads(n[4])["tale"]["title"] in s.get("/club.php")[2].replace("&#039;", "'").replace("&apos;", "'"), "the page tells how it went")
    out, _ = act(s, do="open", theme="black")
    check("once today" in out and num("SELECT COUNT(*) FROM v4_club_nights") == 1, "there is one night in a day", out)


def away(srv, s, s2):
    print("Away")
    sql("DELETE FROM v4_club_nights")
    sql("UPDATE v4_clubs SET till = 90000, day = CURDATE() - INTERVAL 10 DAY, plot = '' WHERE userid = 2")
    sql("DELETE FROM events WHERE evUSER = 2")
    before, heat = money(), num("SELECT points FROM v4_heat WHERE userid = 2")
    look_at_once(srv, 4, "/club.php?u=2", "player2")
    n = num("SELECT COUNT(*) FROM v4_club_nights WHERE state = 'done' AND live = 0")
    check(n == 3 and club("day") == one("SELECT CURDATE() - INTERVAL 1 DAY"), "three missed nights are run and no more, whoever looks first", (n, club("day")))
    check(money() == before and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%without you%'") == 1, "the owner is told once, and the money waits in the till")
    check(num("SELECT points FROM v4_heat WHERE userid = 2") <= heat, "nights without the owner bring no heat")
    sql("DELETE FROM v4_club_nights")
    sql("UPDATE v4_clubs SET till = 0, day = CURDATE() - INTERVAL 3 DAY WHERE userid = 2")
    s.get("/club.php")
    check(num("SELECT COUNT(*) FROM v4_club_nights") == 0 and money() == before, "with nothing in the till the lamps stay off, and it costs nothing")
    act(s, do="dark", way="off")
    sql("UPDATE v4_clubs SET till = 90000, day = CURDATE() - INTERVAL 3 DAY WHERE userid = 2")
    s.get("/club.php")
    out, _ = act(s, do="open")
    check(num("SELECT COUNT(*) FROM v4_club_nights") == 0 and "lamps are off" in out, "a dark club has no nights", out)
    act(s, do="dark", way="on")


def others(srv, s, s2):
    print("Other people")
    page = "/club.php?u=2"
    sql("UPDATE users SET will = 10, maxwill = 100, location = 1, money = 100000 WHERE userid = 3")
    till = club("till")
    out, _ = act(s2, page, do="plan", theme="rain")
    check("not your club" in out, "a visitor does not write the plan", out)
    sql("DELETE FROM v4_club_guests")
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    check("Travel" in s2.get(page)[2], "a visitor has to be in the city")
    s2.get(page, {"do": "visit", "turn": "round", "verf": "bad"})
    sql("UPDATE users SET location = 1 WHERE userid = 3")
    out = at_once(srv, 5, page, "player2", do="visit", turn="round", note="<script>hello</script>")
    check(sum("one of yours" in o for o in out) == 1 and num("SELECT will FROM users WHERE userid = 3") == 20 and money(3) < 100000 and club("till") == till, "a round is stood once: the visitor's will goes up, the money goes, and none of it to the owner", (out, money(3)))
    check(num("SELECT COUNT(*) FROM v4_club_guests") == 1, "one line in the book")
    body = s.get("/club.php?p=book")[2]
    check("<script>hello" not in body and "&lt;script&gt;hello" in body, "what they wrote is shown as text")
    out, _ = act(s, do="visit", turn="dance")
    check("own floor" in out, "the owner does not count as company", out)
    line = one("SELECT id FROM v4_club_guests")
    act(s2, "/club.php?u=2", do="unnote", line=line)
    check(one("SELECT note FROM v4_club_guests") != "", "a visitor cannot take a line down")
    out, _ = act(s, "/club.php?p=book", do="unnote", line=line)
    check(one("SELECT note FROM v4_club_guests") == "", "the owner can", out)
    sql("DELETE FROM v4_club_guests")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (2, 3, '')")
    ready = s2.get(page)[2]
    out = said(s2.get(page, {"do": "visit", "turn": "dance", "verf": token(ready)})[2])
    check("another list" in out and num("SELECT COUNT(*) FROM v4_club_guests") == 0, "somebody on the owner's blacklist is turned away", out)
    sql("DELETE FROM blacklist")


def town(srv, s):
    print("The town")
    page = "/club.php?p=chart"
    out = at_once(srv, 4, page, do="strike", kind="swans")
    check(sum("Once a week" in o for o in out) == 3, "the rival is visited once a week", out)
    sql("DELETE FROM v4_club_weeks")
    sql("INSERT INTO v4_club_weeks (userid, week, city, best, points) VALUES (2, '2020-W01', 1, '100,100,100,100,100', 500)")
    sql("UPDATE users SET crystals = 0 WHERE userid = 2")
    sql("UPDATE v4_clubs SET week_done = '' WHERE userid = 2")
    look_at_once(srv, 4, "/club.php")
    check(num("SELECT crystals FROM users WHERE userid = 2") == 3 and club("plaques") == "1" and one("SELECT place FROM v4_club_weeks WHERE week = '2020-W01'") == "1", "the first club of a week is paid three crystals once", one("SELECT crystals FROM users WHERE userid = 2"))
    sql("UPDATE v4_clubs SET plot = '{\"id\":\"poach\",\"due\":\"2099-01-01\",\"way\":\"\",\"who\":\"sal\"}' WHERE userid = 2")
    out, _ = act(s, do="answer", way="b")
    out2, _ = act(s, do="answer", way="a")
    check("in hand" in out and '"way":"b"' in club("plot"), "a plot is answered once", (out, out2))

    # the books
    sql("DELETE FROM v4_heat WHERE userid = 2")
    sql(f"INSERT INTO v4_heat (userid, points, at, file, boons) VALUES (2, 3000, {NOW}, '[]', '[]')")
    out, _ = act(s, do="cool")
    check("had been a night" in out or "to have been a night" in out, "there is nothing to put through the books without a night", out)
    sql("INSERT INTO v4_club_nights (userid, day, city, state, guests, data) VALUES (2, CURDATE() - INTERVAL 1 DAY, 1, 'done', 60, '{\"d\":0}')")
    sql(f"UPDATE v4_clubs SET cooled_at = 0 WHERE userid = 2")
    out, _ = act(s, "/club.php?p=acts", do="cool")
    heat = float(one("SELECT points FROM v4_heat WHERE userid = 2")) / 100
    out2, _ = act(s, "/club.php?p=acts", do="cool")
    check(21 <= heat <= 22.1 and "a day" in out2 and float(one("SELECT points FROM v4_heat WHERE userid = 2")) / 100 >= 21, "the books take 8 off the owner's heat, once a day", (out, heat, out2))
    sql("DELETE FROM v4_club_nights")

    # a lead shows in the chance of a crime
    sql("UPDATE v4_clubs SET `lead` = '', lead_until = 0 WHERE userid = 2")
    sql("DELETE FROM v4_heat WHERE userid = 2")
    chances = []
    for until in ("0", f"{NOW}+900"):
        sql(f"UPDATE v4_clubs SET `lead` = 'crime', lead_until = {until}, lead_text = 'The window.' WHERE userid = 2")
        chances.append([int(x) for x in re.findall(r"class='dial' style='--v:(\d+)'", s.get("/criminal.php")[2])])
    check(chances[0] and len(chances[0]) == len(chances[1]) and max(b - a for a, b in zip(*chances)) == 3, "a tip about a crime adds three points to the chance", chances)

    # somebody becomes a star
    sql("DELETE FROM v4_acts")
    sql("DELETE FROM v4_club_acts")
    sql("INSERT INTO v4_acts (act, fame, was, week, stage) VALUES ('rook', 598, 598, 'x', 2)")
    sql("INSERT INTO v4_club_acts (userid, act, nights, bond, gave) VALUES (2, 'rook', 9, 40, 300)")
    sql("UPDATE v4_clubs SET act = 'rook', standing = 900, till = 90000, lead_until = 0, day = CURDATE() - INTERVAL 1 DAY WHERE userid = 2")
    before = money()
    act(s, do="open", theme="rain", door="knock", price="free")
    d = json.loads(one("SELECT data FROM v4_club_nights WHERE userid = 2"))
    d["start"] = 100
    sql("UPDATE v4_club_nights SET data = '" + json.dumps(d).replace("\\", "\\\\").replace("'", "''") + "'")
    act(s, do="leave")
    r = sql("SELECT fame, stage, made_by, away_until > UNIX_TIMESTAMP() + 5 * 86400 FROM v4_acts WHERE act = 'rook'")[0]
    check(int(r[0]) >= 600 and list(r[1:]) == ["3", "2", "1"], "an act that reaches 600 is a star, goes on tour, and knows who made it", r)
    check(money() > before and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%making of them%'") == 1, "whoever was the making of them hears about it, once")


def pages(srv, s, s2):
    print("Pages")
    for p in ("", "?p=house", "?p=acts", "?p=staff", "?p=chart", "?p=book"):
        body = s.get("/club.php" + p)[2]
        q = int((re.search(r'class="foot">(\d+) queries', body) or [0, 999])[1])
        check(q <= 24 and "Something broke" not in body and "Warning" not in body, f"club.php{p} needs 24 queries or fewer", q)
    q = int(re.search(r'class="foot">(\d+) queries', s2.get("/club.php?u=2")[2]).group(1))
    check(q <= 24, "so does a visit", q)
    check("No such club" in s.get("/club.php?u=999999")[2], "a club that is not there says so")
    sql(f"INSERT IGNORE INTO v4_cellars (userid, city, paid_until, heat_at, checked, opened) VALUES (2, 1, {NOW} + 90000, {NOW}, {NOW}, {NOW})")
    check("club.php" in s.get("/backroom.php")[2] and "club.php" in s.get("/still.php")[2], "the back room and the still lead to it")
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    st = num("SELECT standing FROM v4_clubs WHERE userid = 2")
    out, _ = act(s, "/club.php?p=house", do="move")
    check(club("city") == "2" and num("SELECT standing FROM v4_clubs WHERE userid = 2") == st * 75 // 100, "a club can be moved, and leaves a quarter of its name behind", out)


def main():
    r = subprocess.run(["php", os.path.join(ROOT, "tests/v4/club_engine.php")], capture_output=True, text=True)
    print(r.stdout, end="")
    check(r.returncode == 0, "the cards and the numbers", r.stderr)
    with Server(int(os.environ.get("MCC_TEST_PORT", 8844))) as srv:
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        s, s2 = Session(srv.base), Session(srv.base)
        check(s.login("player1", "playerpass1")[0] and s2.login("player2", "playerpass2")[0], "two players log in")
        s.get("/index.php")
        s2.get("/index.php")
        for part, who in ((opening, (srv, s, s2)), (building, (srv, s)), (running, (srv, s)), (night, (srv, s)), (away, (srv, s, s2)), (others, (srv, s, s2)), (town, (srv, s)), (pages, (srv, s, s2))):
            try:
                part(*who)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
