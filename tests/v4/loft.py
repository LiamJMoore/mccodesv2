#!/usr/bin/env python3
"""LMCodes: homes in the round, end to end over HTTP, checked against the database."""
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
WON = "bearrug"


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


def loft(col, uid=2):
    return one(f"SELECT `{col}` FROM v4_lofts WHERE userid = {uid}")


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))) if m else "(nothing said)"


def token(body):
    m = re.search(r"name='verf' value='([^']+)'", body)
    return m.group(1) if m else ""


def lasting(body):
    m = re.search(r"name='tk' value='([^']+)'", body) or re.search(r"data-tk='([^']+)'", body)
    return m.group(1) if m else ""


FREE = ("put", "step", "box", "undo", "report", "unkey", "unsign")


def act(s, page="/loft.php?see=address", **post):
    body = s.get("/loft.php?see=things" if post["do"] in FREE and "u=" not in page else page)[2]
    code, _, body = s.get(page, dict(post, **({"tk": lasting(body)} if post["do"] in FREE else {"verf": token(body)})))
    assert code == 200 and "Something broke" not in body and "<b>Warning" not in body, body[-600:]
    return said(body)


def quiet(s, **post):
    """as the room itself asks: the answer is a line of JSON"""
    body = s.get("/loft.php")[2]
    body = s.get("/loft.php", dict(post, quiet=1, tk=lasting(body)))[2]
    return json.loads(re.search(r"id='loft-word'>([^<]*)<", body).group(1))


def logins(srv, n, who="player1", pool={}):                 # noqa: B006
    have = pool.setdefault(who, [])
    while len(have) < n:
        s = Session(srv.base)
        s.login(who, who.replace("player", "playerpass"))
        have.append(s)
    return have[:n]


def at_once(srv, n, page="/loft.php?see=address", who="player1", **post):
    out = []
    ready = [(s, s.get("/loft.php?see=things" if post["do"] in FREE else page)[2]) for s in logins(srv, n, who)]
    gate = threading.Barrier(n)

    def go(s, body):
        gate.wait()
        out.append(said(s.get(page, dict(post, **({"tk": lasting(body)} if post["do"] in FREE else {"verf": token(body)})))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def things(uid=2, more=""):
    return num(f"SELECT COUNT(*) FROM v4_loft_things WHERE userid = {uid} {more}")


def at(tid):
    return [int(x) for x in sql(f"SELECT placed, x, y, turn FROM v4_loft_things WHERE id = {tid}")[0]]


def opening(srv, s, s2):
    print("Opening")
    sql("UPDATE users SET level = 20, money = 100000, location = 1, will = 10, maxwill = 1000 WHERE userid IN (2, 3, 4)")
    look = [threading.Thread(target=x.get, args=("/loft.php",)) for x in logins(srv, 4)]
    [t.start() for t in look]
    [t.join() for t in look]
    check(things(more="AND how = 'first'") == 8 and loft("shape") == "rented", "the door is opened once, on the room and what was left in it", things())
    sql("DELETE FROM v4_loft_calls")
    sql(f"UPDATE v4_lofts SET called = {NOW} + 90000")
    body = s.get("/loft.php")[2]
    scene = json.loads(re.search(r"class='loft-json'>(.*?)</script>", body, re.S).group(1))
    check(len(scene["things"]) == 8 and scene["w"] == 9 and scene["people"][0][3] == "host" and "loft-drawn" in body, "the page has the room as a drawing and for the real one")
    check(all(os.path.exists(os.path.join(ROOT, f.split("?")[0])) for f in re.search(r"data-loft='([^']+)'", body).group(1).split()), "the files of the real one are there")


def buying(srv, s):
    print("Buying")
    page = "/loft.php?see=book&g=seats"
    sql("UPDATE users SET money = 249 WHERE userid = 2")
    out = act(s, page, do="buy", kind="kitchen", col=0)
    check("do not have that" in out and money() == 249, "a chair has to be paid for", out)
    sql("UPDATE users SET money = 24000 WHERE userid = 2")
    n = things()
    out = at_once(srv, 5, page, do="buy", kind="chester", col=1)
    check(sum("Chesterfield" in o for o in out) == 1 and money() == 0 and things() == n + 1, "with money for one sofa, five orders at once buy one", (out, money()))
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    out = [act(s, page, do="buy", kind=k, col=c) for k, c in ((WON, 0), ("trophyshelf", 0), ("nonsense", 0), ("chester", 77))]
    check(all("Nobody sells" in o for o in out) and money() == 100000, "what is won, what is your own and what does not exist cannot be bought", out)
    s.get(page, {"do": "buy", "kind": "stool", "col": 0, "verf": "nonsense"})
    check(money() == 100000, "nothing is bought without the token")
    tid = num("SELECT id FROM v4_loft_things WHERE userid = 2 AND kind = 'chester'")
    out = at_once(srv, 5, f"/loft.php?see=things&thing={tid}", do="sell", thing=tid)
    check(money() == 109600 and at_gone(tid), "sold five times at once, it is paid for once, at two fifths", (out, money()))
    first = num("SELECT id FROM v4_loft_things WHERE userid = 2 AND kind = 'trophyshelf'")
    out = act(s, f"/loft.php?see=things&thing={first}", do="sell", thing=first)
    check("not for sale" in out and not at_gone(first), "the shelf for trophies stays", out)
    act(s, page, do="buy", kind="kitchen", col=0)
    tid = num("SELECT MAX(id) FROM v4_loft_things WHERE userid = 2")
    m = money()
    out = act(s, f"/loft.php?see=things&thing={tid}", do="paint", thing=tid, col=1)
    check(money() == m - 25 and one(f"SELECT col FROM v4_loft_things WHERE id = {tid}") == "1", "another colour is a tenth of the price", out)


def at_gone(tid):
    return num(f"SELECT COUNT(*) FROM v4_loft_things WHERE id = {tid}") == 0


def moving(srv, s, s2):
    print("Moving things")
    sql("DELETE FROM v4_loft_things WHERE userid = 2 AND how = 'new'")
    sql("UPDATE v4_lofts SET `undo` = '' WHERE userid = 2")
    tid = num("SELECT id FROM v4_loft_things WHERE userid = 2 AND kind = 'crate'")
    was = at(tid)
    r = quiet(s, do="put", thing=tid, x=1, y=6, turn=1)
    check(r["ok"] and at(tid) == [1, 1, 6, 1] and [tid, "crate", 0, 1, 1, 6, 1] in r["things"], "the room moves a thing, and is told how all of it stands", r["why"])
    r = quiet(s, do="put", thing=tid, x=0, y=3, turn=0)
    check(not r["ok"] and "stove" in r["why"] and at(tid) == [1, 1, 6, 1], "not into the stove", r["why"])
    r = [quiet(s, do="put", thing=tid, x=x, y=y, turn=t)["ok"] for x, y, t in ((99, 0, 0), (-1, 2, 0), ("a", 0, "b"))]
    check(at(tid)[1] < 9 and at(tid)[2] < 8 and r[0] is False, "nor through the wall, whatever is sent", (r, at(tid)))
    sql(f"UPDATE v4_loft_things SET x = 1, y = 6, turn = 1 WHERE id = {tid}")
    r = quiet(s2, do="put", thing=tid, x=2, y=6, turn=0)
    check(not r["ok"] and at(tid) == [1, 1, 6, 1], "nobody moves another player's things", r["why"])
    s.get("/loft.php", {"do": "put", "thing": tid, "x": 2, "y": 6, "turn": 0, "quiet": 1, "tk": "nonsense"})
    check(at(tid) == [1, 1, 6, 1], "or yours without the token")
    act(s, "/loft.php?see=things", do="step", thing=tid, way="r")
    check(at(tid) == [1, 2, 6, 1], "from the list, a step to the right", at(tid))
    act(s, "/loft.php?see=things", do="put", thing=tid, across=1, down=7, turn=0)
    check(at(tid) == [1, 0, 6, 0], "and to a square by its number", at(tid))
    act(s, "/loft.php?see=things", do="box", all=1)
    check(things(more="AND placed = 1") == 0 and things() == 8, "everything can be boxed, and none of it is lost")
    for _ in range(4):
        quiet(s, do="undo")
    r = quiet(s, do="undo")
    check(things(more="AND placed = 1") == 8 and at(tid) == was, "every move can be taken back, one at a time, to where it began", (at(tid), was, r["why"]))
    a, b = [num(f"SELECT id FROM v4_loft_things WHERE userid = 2 AND kind = '{k}'") for k in ("crate", "kitchen")]
    ready = [(x, lasting(x.get("/loft.php")[2]), t) for x, t in zip(logins(srv, 4), (a, b, a, b))]
    go = [threading.Thread(target=x.get, args=("/loft.php", {"do": "put", "thing": t, "x": 1, "y": 6, "turn": 0, "quiet": 1, "tk": tk})) for x, tk, t in ready]
    [t.start() for t in go]
    [t.join() for t in go]
    check(num(f"SELECT COUNT(*) FROM v4_loft_things WHERE id IN ({a}, {b}) AND placed = 1 AND x = 1 AND y = 6") == 1, "two things sent to one square at once: one gets there")


def address(srv, s):
    print("The address")
    sql("UPDATE users SET money = 44999 WHERE userid = 2")
    out = act(s, do="move", shape="flat")
    check(loft("shape") == "rented" and money() == 44999, "a flat has to be paid for", out)
    sql("UPDATE users SET money = 300000 WHERE userid = 2")
    out = at_once(srv, 5, do="move", shape="studio")
    check(loft("shape") == "studio" and money() == 60000, "five moves at once are one move, paid for once", (out, money()))
    act(s, do="move", shape="flat")
    act(s, do="move", shape="studio")
    check(money() == 60000 and things() == 8, "going back down and up again is free, and nothing is lost", money())
    act(s, do="finish", finish="wall:stripe")
    check(loft("wall") == "stripe" and money() == 54000, "paper is paid for")
    act(s, do="finish", finish="wall:white")
    check(loft("wall") == "white" and money() == 54000, "what the place came with is free")
    act(s, do="plate", name="The <b>Top</b> Step", door="latch")
    body = s.get("/loft.php")[2]
    check("<b>Top" not in body and "&lt;b&gt;Top" in body and loft("door") == "latch", "a name on the door is text, not HTML")
    sql("UPDATE users SET mailban = 5 WHERE userid = 2")
    out = act(s, do="plate", name="Rude", door="latch")
    check("not allowed" in out and loft("name") != "Rude", "who may not write to people may not write on the door", out)
    sql("UPDATE users SET mailban = 0 WHERE userid = 2")
    out = act(s, do="claim", kind=WON)
    check("not earned" in out and things(more="AND kind = '" + WON + "'") == 0, "what is won has to be won", out)


def company(srv, s, s2):
    print("Company")
    sql("DELETE FROM v4_loft_visits")
    sql("DELETE FROM friendslist WHERE fl_ADDER = 2")
    page = "/loft.php?u=2"
    act(s, do="plate", name="The Top Step", door="shut")
    check("shut" in s2.get(page)[2] and num("SELECT COUNT(*) FROM v4_loft_visits WHERE visitor = 3") == 0, "a shut door is shut")
    act(s, "/loft.php?see=people", do="key", name="player2")
    check("loft-json" in s2.get(page)[2], "a key opens it")
    act(s, "/loft.php?see=people", do="unkey", guest=3)
    check("loft-json" not in s2.get(page)[2], "until it is given back")
    act(s, do="plate", name="The Top Step", door="friends")
    check("loft-json" not in s2.get(page)[2], "open to friends is not open to all")
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (2, 3, '')")
    check("loft-json" in s2.get(page)[2], "but it is to a friend")
    act(s, do="plate", name="The Top Step", door="latch")
    scene = json.loads(re.search(r"class='loft-json'>(.*?)</script>", s.get("/loft.php")[2], re.S).group(1))
    check(any(p[0] == "r3" for p in scene["people"]), "the host sees who is standing there", scene["people"])
    sql(f"UPDATE users SET signedup = {NOW} - 90 * 86400 WHERE userid IN (2, 3, 4)")
    marks()
    out = at_once(srv, 4, page, "player2", do="rate", stars=5)
    check(loft("votes") == "1" and loft("stars") == "5", "a mark counts once, however often it is sent", (out, loft("votes")))
    act(s2, page, do="rate", stars=3)
    check(loft("votes") == "1" and loft("stars") == "3", "and can be changed", loft("stars"))
    marks(2, 3)
    act(s2, page, do="rate", stars=5)
    check(loft("votes") == "0" and loft("stars") == "0", "from the same device it is worth nothing", loft("votes"))
    marks()
    out = act(s2, page, do="rate", stars=9)
    check(loft("stars") == "0", "nine out of five is not a mark", out)
    sql("DELETE FROM v4_loft_gifts")
    sql("UPDATE users SET money = 10000 WHERE userid = 3")
    kind = re.search(r"<option value='(\w+)'", s2.get(page)[2]).group(1)
    out = at_once(srv, 4, page, "player2", do="leave", kind=kind)
    check(sum("You left it" in o for o in out) == 1 and things(more="AND how = 'gift' AND by_id = 3") == 1 and money(3) < 10000, "one present a day to a home", out)
    tid = num("SELECT id FROM v4_loft_things WHERE userid = 2 AND how = 'gift' AND by_id = 3")
    m = money()
    act(s, f"/loft.php?see=things&thing={tid}", do="sell", thing=tid)
    check(money() == m and at_gone(tid), "a present can be thrown out, and is worth nothing", money() - m)
    out = act(s2, page, do="leave", kind="chester")
    check("do not sell" in out, "only what is on the list can be left", out)
    sql("DELETE FROM v4_home_book")
    out = act(s2, page, do="sign", text="<script>alert(1)</script> nice lamp")
    body = s.get("/loft.php?see=people")[2]
    check("nice lamp" in body and "<script>alert" not in body, "the book is signed, in plain text", out)
    line = num("SELECT id FROM v4_home_book ORDER BY id DESC LIMIT 1")
    s3 = logins(srv, 1, "player3")[0]
    n = num("SELECT COUNT(*) FROM preports")
    act(s3, page, do="report", line=line)
    act(s3, page, do="report", line=line)
    check(num("SELECT COUNT(*) FROM preports") == n + 1, "a line can be reported, once")
    act(s2, "/loft.php?see=people", do="unsign", line=line)
    check(num(f"SELECT gone FROM v4_home_book WHERE id = {line}") == 0, "nobody tears a page out of another's book")
    act(s, "/loft.php?see=people", do="unsign", line=line)
    check(num(f"SELECT COUNT(*) FROM v4_home_book WHERE id = {line} AND gone = 0") == 0, "the owner can")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (2, 3, '')")
    body = s2.get(page)[2]
    check("Nobody comes to the door" in body and "loft-json" not in body, "somebody on the black list does not get in, latch or not")
    s2.get(page, {"do": "sign", "text": "let me in", "verf": token(body)})
    check(num("SELECT COUNT(*) FROM v4_home_book WHERE text = 'let me in'") == 0, "or write in the book")
    sql("DELETE FROM blacklist WHERE bl_ADDER = 2")
    check("The Top Step" in s2.get("/loft.php?see=homes")[2], "a door on the latch is among the homes to look at")
    act(s, do="plate", name="The Top Step", door="shut")
    check("The Top Step" not in s2.get("/loft.php?see=homes")[2], "and one that is shut is not")


def marks(*same):
    """the devices these players have used: one for all of them, or none that is known"""
    sql("DELETE FROM v4_marks WHERE userid IN (2, 3, 4)")
    for uid in same:
        sql(f"INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('{'a' * 32}', {uid}, {NOW}, {NOW})")


def evening(srv, s, s2):
    print("An evening")
    page = "/loft.php?u=2"
    sql("DELETE FROM v4_loft_parties")
    sql("DELETE FROM v4_loft_guests")
    sql("UPDATE users SET money = 1000000, will = 10, maxwill = 1000 WHERE userid IN (2, 3, 4)")
    out = at_once(srv, 4, "/loft.php?see=evening", do="evening", **{"in": 0, "list": "latch", "pour": "bottles"})
    check(num("SELECT COUNT(*) FROM v4_loft_parties") == 1 and sum("arranged" in o and "one arranged" not in o for o in out) == 1, "four evenings at once are one evening", out)
    paid = 1000000 - money()
    check(0 < paid < 100000, "and the drink is paid for once", paid)
    check("loft-json" in s2.get(page)[2], "an open evening opens a shut door")
    at_once(srv, 4, page, "player2", do="come")
    check(num("SELECT COUNT(*) FROM v4_loft_guests WHERE guest = 3") == 1 and num("SELECT will FROM users WHERE userid = 3") == 90, "a guest comes in once, and gets 8% of their will", num("SELECT will FROM users WHERE userid = 3"))
    act(s2, page, do="act", act="toast")
    act(s2, page, do="act", act="dance")
    check(one("SELECT act FROM v4_loft_guests WHERE guest = 3") == "toast", "one turn each")
    s3 = logins(srv, 1, "player3")[0]
    marks(2, 4)
    act(s3, page, do="come")
    r = sql("SELECT votes FROM v4_loft_guests WHERE guest = 4")
    check([list(x) for x in r] == [["0"]], "the host's other account is let in and counts for nothing", r)
    check(num("SELECT will FROM users WHERE userid = 4") == 10, "and gets nothing")
    sql(f"UPDATE v4_loft_parties SET starts = {NOW} - 8000, ends = {NOW} - 10")
    sql("UPDATE users SET will = 10 WHERE userid = 2")
    look = [threading.Thread(target=x.get, args=("/loft.php",)) for x in logins(srv, 4)]
    [t.start() for t in look]
    [t.join() for t in look]
    will = num("SELECT will FROM users WHERE userid = 2")
    check(10 < will <= 60 and num("SELECT told FROM v4_loft_parties") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%came to your evening%'") == 1, "it is added up once: one guest who counts is worth 4% at most", will)
    out = act(s, "/loft.php?see=evening", do="evening", **{"in": 0, "list": "latch", "pour": "punch"})
    check(num("SELECT COUNT(*) FROM v4_loft_parties") == 1, "three days between evenings", out)


def callers(srv, s):
    print("Callers")
    sql("DELETE FROM v4_loft_calls")
    sql(f"UPDATE v4_lofts SET called = {NOW} - 5, seen = {NOW} - 100 WHERE userid = 2")
    look = [threading.Thread(target=x.get, args=("/loft.php",)) for x in logins(srv, 4)]
    [t.start() for t in look]
    [t.join() for t in look]
    check(num("SELECT COUNT(*) FROM v4_loft_calls WHERE userid = 2") == 1, "somebody calls, once, however many are looking", num("SELECT COUNT(*) FROM v4_loft_calls WHERE userid = 2"))
    call = num("SELECT id FROM v4_loft_calls WHERE userid = 2")
    out = act(s, "/loft.php", do="answer", call=call, answer="wish")
    wish = loft("wish").split(":")
    check(len(wish) == 3 and wish[1] != "", "asked, they say what is missing", (out, wish))
    out = act(s, "/loft.php?see=address", do="answer", call=call, answer="drink")
    check("have gone" in out, "one answer to a call", out)
    sql(f"INSERT INTO v4_loft_things (userid, kind, col, placed, x, y, turn, how, got) VALUES (2, '{wish[1]}', 0, 1, 5, 5, 0, 'new', {NOW})")
    sql(f"UPDATE v4_lofts SET called = {NOW} - 5 WHERE userid = 2")
    s.get("/loft.php")
    r = sql("SELECT who, about, granted, gift <> '' FROM v4_loft_calls WHERE userid = 2 ORDER BY id DESC LIMIT 1")[0]
    check(list(r) == [wish[0], wish[1], "1", "1"], "and come back to see it, with something in their hand", r)


def pages(srv, s, s2):
    print("Pages")
    house = one("SELECT userid FROM v4_residents LIMIT 1")
    for p in ["", "?see=things", "?see=book", "?see=book&g=won", "?see=address", "?see=people", "?see=evening", "?see=homes", "?see=shows", "?show=augusta", "?show=imogen"] + ([f"?u={house}"] if house else []):
        code, _, body = s.get("/loft.php" + p)
        q = int((re.search(r'class="foot">(\d+) queries', body) or [0, 999])[1])
        check(code == 200 and q <= 24 and "Something broke" not in body and "<b>Warning" not in body, f"loft.php{p} needs 24 queries or fewer", q)
    check("no such number" in s.get("/loft.php?u=999999")[2] and "no such number" in s.get("/loft.php?show=nobody")[2], "a home that is not there says so")
    check("loft.php" in s.get("/home.php")[2], "the place they live in leads up to it")
    page = open(os.path.join(ROOT, "js/page/loft.js"), encoding="latin-1").read()
    room = open(os.path.join(ROOT, "js/loft/room.js"), encoding="latin-1").read()
    check("if (marked()) { offer(" in page and page.index("if (marked())") < page.index("mark('try');") < page.index("load().then"), "a browser that died in the room last time is shown the drawn one, and asked")
    check("R.onlost = function () { shut(); up = false; if (stage && !gone) { offer(" in page, "graphics that stop are not started again by themselves")
    check("shade(99)" not in room and ": 99)" not in room, "the first shadows are not worked out all in one go")


def main():
    r = subprocess.run(["php", os.path.join(ROOT, "tests/v4/loft_engine.php")], capture_output=True, text=True)
    print(r.stdout, end="")
    check(r.returncode == 0, "the book, the show homes and the rules", r.stderr)
    with Server(int(os.environ.get("MCC_TEST_PORT", 8844))) as srv:
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        s, s2 = Session(srv.base), Session(srv.base)
        check(s.login("player1", "playerpass1")[0] and s2.login("player2", "playerpass2")[0], "two players log in")
        s.get("/index.php")
        s2.get("/index.php")
        s2.get("/loft.php")
        for part, who in ((opening, (srv, s, s2)), (buying, (srv, s)), (moving, (srv, s, s2)), (address, (srv, s)), (company, (srv, s, s2)), (evening, (srv, s, s2)), (callers, (srv, s)), (pages, (srv, s, s2))):
            try:
                part(*who)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
