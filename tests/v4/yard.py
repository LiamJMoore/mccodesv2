#!/usr/bin/env python3
"""Blackmoor: the wing, its people, the trade, the cell, two players together, the hatch in the gate, and a night over the wall."""
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def text(page):
    m = re.search(r"<div class=\"page\">(.*)</main>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(1) if m else page))


def tone(page):
    m = re.search(r"data-outcome='(\w+)'", page)
    return m.group(1) if m else ""


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


def together(jobs):
    """jobs is [(session, path, post)]; tokens are fetched first, then everything is sent at the same moment"""
    ready = [(s, p, dict(post, verf=token(s, p))) for s, p, post in jobs]
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p, post):
        gate.wait()
        out[i] = s.get(p, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out



IN = "/inside.php"
BELL = 600


def act(s, tab, **post):
    """press something inside, as the page stands now"""
    uid = s.uid
    p = s.get(f"{IN}?t={tab}")[2]
    m = re.search(r"name='verf' value='([^']+)'", p)
    return s.get(f"{IN}?t={tab}", dict(post, turn=one(f"SELECT turn FROM v4_inside WHERE userid = {uid}"), verf=m.group(1) if m else ""))[2]


def y(col, uid=2):
    return one(f"SELECT `{col}` FROM v4_yard WHERE userid = {uid}")


def ins(col, uid=2):
    return num(f"SELECT `{col}` FROM v4_inside WHERE userid = {uid}")


def jail(uid=2):
    return num(f"SELECT jail FROM users WHERE userid = {uid}")


def lock_up(uid, minutes, smokes=20, nerve=12):
    """a new sentence, looked at once so that the game knows of it"""
    sql(f"UPDATE users SET jail = {minutes}, hospital = 0 WHERE userid = {uid}")
    sql(f"UPDATE v4_inside SET seen_jail = 0, seen_at = 0, smokes = {smokes}, day_smokes = 0 WHERE userid = {uid}")


def settle_in(uid, smokes=20, nerve=12):
    sql(f"UPDATE v4_inside SET smokes = {smokes}, nerve = {nerve}, day_smokes = 0, heat = 0 WHERE userid = {uid}")
    sql(f"UPDATE v4_yard SET trouble = '', note = NULL WHERE userid = {uid}")
    sql("DELETE FROM v3_perk_uses WHERE perk LIKE 'yard%' OR perk LIKE 'spring%'")


def the_wing(s, many):
    sql("UPDATE users SET jail = 0, hospital = 0, level = 10, money = 100000 WHERE userid IN (2, 3, 4)")
    p = s.get(f"{IN}?t=wing")[2]
    check("You are out" in p and "The hatch in the gate" in p and "Go to the yard" not in p, "outside: the hatch in the gate, and not the wing")
    before = money()
    act(s, "wing", do="go", place="yard")
    check(num("SELECT COUNT(*) FROM v4_yard WHERE userid = 2 AND at_bell > 0") == 0, "outside: nobody can walk about in there")
    sql("UPDATE users SET jail = 60 WHERE userid = 2")
    p = s.get(f"{IN}?t=wing")[2]
    check(all(x in p for x in ("Go to the yard", "Go to the laundry", "Go to the library", "Go to the exercise pen", "The Window Table", "The Steam", "The Choir")) and y("sentence") == "1", "inside: four places to go and three tables to eat at")
    check(num(f"SELECT known FROM v4_yard WHERE userid = 2") > 0, "inside: whoever was on the gate is remembered")
    settle_in(2)
    act(s, "wing", do="go", place="roof")
    check(y("at_bell") == "0", "there is no such place as the roof")
    together([(x, IN, {"do": "go", "place": pl, "turn": ins("turn")}) for x, pl in zip(many, ("yard", "laundry", "library", "pen", "yard"))])
    key = y("scene")
    check(key != "" and ins("turn") == 1, "five logins going to four places at once are in one of them", (key, ins("turn")))
    act(s, "wing", do="go", place="pen")
    check(y("scene") == key, "and stay there until the bell")
    act(s, "wing", do="take", scene="newman" if key != "newman" else "queue", way=0)
    act(s, "wing", do="take", scene=key, way=9)
    check(y("scene") == key and y("scenes") == "0", "a scene somebody is not in, or a way it does not have, does nothing")
    sql("UPDATE v4_yard SET goods = '{\"tea\":2,\"sugar\":2}' WHERE userid = 2")
    was = jail()
    out = together([(x, IN, {"do": "take", "scene": key, "way": 0, "turn": ins("turn")}) for x in many])
    check(y("scenes") == "1" and y("scene") == "" and sum(tone(o[2]) in ("win", "lose") for o in out) == 1, "five logins taking it at once take it once", (y("scenes"), [tone(o[2]) for o in out]))
    check(jail() == was and money() == before, "it moves no minutes and no money")
    p = s.get(f"{IN}?t=wing")[2]
    check("The next bell goes" in p and "Go to the yard" not in p, "then nothing until the next bell")
    sql("UPDATE v4_yard SET bell = bell - 1, at_bell = at_bell - 1 WHERE userid = 2")
    check("Go to the yard" in s.get(f"{IN}?t=wing")[2], "when it rings there are four places again")
    # dinner
    settle_in(2)
    sql("UPDATE v4_yard SET dined = 0, dined_in = 0, sat = '', c_window = 0, c_steam = 0, c_choir = 0 WHERE userid = 2")
    together([(x, IN, {"do": "dine", "table": "steam", "turn": ins("turn")}) for x in many])
    check(y("sat") == "s" and y("c_steam") == "5" and int(y("c_choir")) < 0, "dinner: one place, at one table, and another table minds", (y("sat"), y("c_steam"), y("c_choir")))
    act(s, "wing", do="dine", table="choir")
    check(y("sat") == "s", "dinner: once until they ring again")
    sql("UPDATE v4_yard SET dined = 1, sat = 'sss' WHERE userid = 2")
    p = act(s, "wing", do="dine", table="steam")
    check("You have a place at this table" in p, "dinner: the fourth time, there is a place kept", text(p)[:300])
    # trouble
    sql("UPDATE v4_yard SET trouble = 'choir', c_choir = -40, bell = 0, at_bell = 0 WHERE userid = 2")
    sql("UPDATE v4_inside SET smokes = 9 WHERE userid = 2")
    p = act(s, "wing", do="go", place="yard")
    check(ins("smokes") == 8 and "Stand up to them" in p, "a table that leans on you takes a smoke each time", ins("smokes"))
    act(s, "wing", do="answer", how="pay")
    check(ins("smokes") == 4 and y("trouble") == "", "and can be paid to stop")


def the_people(s):
    settle_in(2)
    sql("UPDATE v4_yard SET folk = '{}', talks = 0 WHERE userid = 2")
    p = act(s, "people", do="talk", who="vetch", step=1, way=0)
    check(y("talks") == "0", "people: nobody tells the second part first")
    p = act(s, "people", do="talk", who="vetch", step=0, way=0)
    check(y("talks") == "1" and tone(p) == "win" and "remembers that you" in text(p), "people: a conversation, and she remembers it", text(p)[:200])
    act(s, "people", do="talk", who="vetch", step=1, way=0)
    check(y("talks") == "1", "people: once a sentence with each of them")
    act(s, "people", do="talk", who="gussie", step=0, way=0)
    act(s, "people", do="talk", who="oddy", step=0, way=0)
    check(y("talks") == "2", "people: and two in all")
    sql("UPDATE v4_yard SET folk = '{\"oddy\":{\"s\":60,\"k\":2,\"ks\":0}}', talks = 0 WHERE userid = 2")
    settle_in(2)
    p = act(s, "people", do="talk", who="oddy", step=2, way=0)
    check("k_oddy" in y("cell") and tone(p) == "jackpot" and "Mrs Oddy&#039;s socks" in s.get(f"{IN}?t=cell")[2], "people: the last of it leaves something in the cell", y("cell"))


def the_cell(s):
    settle_in(2, smokes=30)
    act(s, "cell", do="fit", what="poster", which="elephant")
    act(s, "cell", do="fit", what="brick")
    act(s, "cell", do="fit", what="brick")
    check(ins("smokes") == 22 and "brick" in y("cell"), "cell: a loose brick, once", (ins("smokes"), y("cell")))
    act(s, "cell", do="name", name="Bert")
    check(y("mouse") == "", "cell: a mouse that is not there cannot be named")
    sql("UPDATE v4_yard SET crumbs = 3 WHERE userid = 2")
    lock_up(2, 40)
    s.get(IN)
    check(y("mouse") == "?" and y("sentence") == "2", "cell: three lots of crumbs, and next time there is a mouse")
    act(s, "cell", do="name", name="<b>Rat</b>")
    check(y("mouse") == "?", "cell: it is not called that")
    act(s, "cell", do="name", name="Bert")
    check(y("mouse") == "Bert" and "Bert" in s.get(f"{IN}?t=cell")[2] and "Bert" not in s.get("/viewuser.php?u=2")[2], "cell: it is called Bert, and only you know")


def the_trade(s, many):
    settle_in(2, smokes=30)
    sql("UPDATE v4_yard SET goods = '', bought_bell = 0, sold_bell = 0, known = 0 WHERE userid = 2")
    together([(x, IN, {"do": "get", "good": "tea", "n": 2, "turn": ins("turn")}) for x in many])
    paid = 30 - ins("smokes")
    check(2 <= paid <= 12 and paid % 2 == 0, "trade: five logins buying at once buy two", paid)
    sql("UPDATE v4_yard SET goods = '{\"tea\":2}' WHERE userid = 2")
    act(s, "trade", do="sell", to="steam", good="tea", n=1)
    check(y("goods") == '{"tea":2}', "trade: nothing is sold at the bell it was bought")
    sql("UPDATE v4_yard SET bought_bell = 0 WHERE userid = 2")
    for post in ({"to": "steam", "good": "valves", "n": 1}, {"to": "steam", "good": "tea", "n": 3}, {"to": "nobody", "good": "tea", "n": 1}, {"to": "steam", "good": "tea", "n": 0}):
        act(s, "trade", do="sell", **post)
    check(y("goods") == '{"tea":2}' and y("sold_bell") == "0", "trade: nor what you have not got, nor to nobody")
    act(s, "trade", do="sell", to="steam", good="tea", n=2)
    check(y("sold_bell") != "0" and '"tea":2' not in y("goods"), "trade: and at the next it is", y("goods"))
    sql("UPDATE v4_yard SET goods = '{\"tea\":2}', sold_bell = 0, bought_bell = 0 WHERE userid = 2")
    sql("UPDATE v4_inside SET day_smokes = 40, smokes = 5 WHERE userid = 2")
    act(s, "trade", do="sell", to="steam", good="tea", n=2)
    check(ins("smokes") == 5 and y("goods") == '{"tea":2}', "trade: not past forty smokes a day")
    sql("UPDATE v4_yard SET cell = '{}' WHERE userid = 2")
    lock_up(2, 60)
    s.get(IN)
    check(y("goods") in ("[]", "", "{}"), "trade: pockets are empty the next time, without a brick", y("goods"))


def two_players(s, s2, s3, twice):
    sql("DELETE FROM v4_yard_tables")
    lock_up(3, 60)
    s2.get(IN)
    settle_in(2, smokes=10)
    settle_in(3, smokes=10)
    p = s.get(f"{IN}?t=with")[2]
    check("player2" in p and "player3" not in p, "together: who else is in, and only them")
    together([(x, IN, {"do": "sit", "n": 5, "table": 0, "turn": ins("turn")}) for x in twice])
    check(num("SELECT COUNT(*) FROM v4_yard_tables") == 1 and ins("smokes") == 5, "cards: one table, one stake", ins("smokes"))
    t = num("SELECT id FROM v4_yard_tables")
    p = s2.get(f"{IN}?t=with")[2]
    act(s2, "with", do="sit", n=5, table=t)
    check(one("SELECT state FROM v4_yard_tables") == "deal" and ins("smokes", 3) == 10, "cards: nobody sits down before the cards are laid")
    sql(f"UPDATE v4_yard_tables SET a = '98765' WHERE id = {t}")
    act(s, "with", do="lay", table=t, l0=0, l1=0, l2=1)
    check(one("SELECT state FROM v4_yard_tables") == "deal", "cards: not the same card twice")
    act(s, "with", do="lay", table=t, l0=1, l1=0, l2=2)
    check(sql("SELECT state, a FROM v4_yard_tables") == [["open", "897"]], "cards: three, face down", sql("SELECT state, a FROM v4_yard_tables"))
    act(s, "with", do="sit", n=5, table=t)
    check(ins("smokes") == 5, "cards: nobody plays themselves")
    act(s2, "with", do="sit", n=99, table=t)
    p = s2.get(f"{IN}?t=with")[2]
    p = re.sub(r"[0-9A-Za-z+/=_-]{16,}|\d{4,}|\bd='[^']*'", "", p)      # a form's code, a time or a drawing may have any three digits in it
    check(ins("smokes", 3) == 5 and "897" not in p, "cards: the other sits down for the same stake, and is not shown", ins("smokes", 3))
    sql(f"UPDATE v4_yard_tables SET b = '11111' WHERE id = {t}")
    x = Session(s2.base)
    x.login("player2", "playerpass2")
    together([(q, IN, {"do": "lay", "table": t, "l0": 0, "l1": 1, "l2": 2, "turn": ins("turn", 3)}) for q in (s2, x)])
    check(ins("smokes") == 15 and ins("smokes", 3) == 5 and one("SELECT result FROM v4_yard_tables") == "a", "cards: turned over once, and the winner has both stakes", (ins("smokes"), ins("smokes", 3)))
    # a table that nobody comes to
    act(s, "with", do="sit", n=4, table=0)
    t = num("SELECT MAX(id) FROM v4_yard_tables")
    sql(f"UPDATE v4_yard_tables SET until = 1 WHERE id = {t}")
    s.get(f"{IN}?t=with")
    s.get(f"{IN}?t=with")
    check(sql(f"SELECT state, what FROM v4_yard_tables WHERE id = {t}") == [["done", "regular"]] and ins("smokes") in (11, 15, 19), "cards: a regular takes an empty chair, once", ins("smokes"))
    # a job for two
    settle_in(2)
    settle_in(3)
    act(s, "with", do="plan", what="stores", watch="whistle", **{"with": ""})
    t = num("SELECT id FROM v4_yard_tables WHERE kind = 'job'")
    act(s, "with", do="join", table=t, hands="slow")
    check(ins("nerve") == 10 and one(f"SELECT state FROM v4_yard_tables WHERE id = {t}") == "open", "job: it takes two")
    was = jail(2), jail(3)
    together([(q, IN, {"do": "join", "table": t, "hands": "slow", "turn": ins("turn", 3)}) for q in (s2, x)])
    r = one(f"SELECT result FROM v4_yard_tables WHERE id = {t}")
    same = ins("smokes") == ins("smokes", 3) and ins("heat") == ins("heat", 3)
    check(r in ("won", "lost") and same and ins("nerve", 3) == 10 and (ins("smokes") == 25) == (r == "won") and (jail(2), jail(3)) == was, "job: both get the same, whichever way it goes, and no more time", (r, ins("smokes"), ins("smokes", 3), ins("heat"), ins("heat", 3)))
    act(s, "with", do="plan", what="post", watch="talk", **{"with": "tick"})
    check(num("SELECT COUNT(*) FROM v4_yard_tables WHERE kind = 'job'") == 1 and ins("nerve") == 10, "job: a prisoner who does not know you will not do it")
    act(s, "with", do="plan", what="post", watch="talk", **{"with": ""})
    sql("UPDATE v4_yard_tables SET until = 1 WHERE kind = 'job' AND state = 'open'")
    s.get(f"{IN}?t=with")
    check(ins("nerve") == 10, "job: nobody came, and the nerve is back", ins("nerve"))
    # standing up
    sql("UPDATE v4_yard SET trouble = 'steam', c_steam = -40 WHERE userid = 3")
    was = int(y("c_steam"))
    p = act(s, "with", do="stand", who=3)
    check(y("trouble", 3) == "" and y("stood") == "1" and int(y("c_steam")) == was - 6 and ins("nerve") == 9, "standing by somebody settles it, and costs you with the ones who were leaning", (tone(p), y("trouble", 3), y("c_steam")))
    act(s, "with", do="stand", who=3)
    check(y("stood") == "1", "once")


def the_gate(s3):
    settle_in(2, smokes=5)
    sql("UPDATE users SET money = 100000, jail = 0 WHERE userid = 4")
    sql("UPDATE users SET hp = 10, maxhp = 100 WHERE userid = 2")
    sql("DELETE FROM v4_yard_parcels")
    G = f"{IN}?t=gate&u=2"

    def send(s, to=2, **post):
        path = f"{IN}?t=gate&u={to}"
        m = re.search(r"action='inside.php\?t=gate&amp;u=\d+'[^>]*><input type='hidden' name='verf' value='([^']+)'", s.get(G)[2])
        return s.get(path, dict(post, verf=m.group(1) if m else ""))[2]
    p = s3.get(G)[2]
    check("Send it in" in p and "looked after" in p, "gate: what can be sent, and the price of it")
    send(s3, do="send", kind="file", note="chin")
    send(s3, do="send", kind="tin", note="rude")
    send(s3, to=4, do="send", kind="tin", note="chin")
    check(num("SELECT COUNT(*) FROM v4_yard_parcels") == 0 and money(4) == 100000, "gate: nothing that is not on the list, no words of your own, and not to yourself")
    p = send(s3, do="send", kind="tin", note="chin")
    price = 100000 - money(4)
    check(ins("smokes") == 10 and price > 0 and num("SELECT day_smokes FROM v4_inside WHERE userid = 2") == 5, "gate: a tin of five, under the day's limit like any other", (ins("smokes"), price))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Keep your chin up%'") == 1, "gate: and the note is read")
    send(s3, do="send", kind="pie", note="dog")
    send(s3, do="send", kind="pie", note="dog")
    check(num("SELECT COUNT(*) FROM v4_yard_parcels") == 2 and num("SELECT hp FROM users WHERE userid = 2") == 30, "gate: two parcels a day and no more", num("SELECT hp FROM users WHERE userid = 2"))
    was, minutes, m2 = money(4), jail(2), money(2)
    send(s3, do="mind")
    paid = was - money(4)
    send(s3, do="mind")
    check(y("minder") == "1" and paid > 0 and was - money(4) == paid and jail(2) == minutes and money(2) == m2, "gate: looked after, paid for once, and not a minute shorter", (paid, was - money(4)))
    check(num("SELECT money FROM users WHERE userid = 4") + price <= 100000, "gate: the money is gone, and not to the prisoner")


B = "/breakout.php"


def go(s, **post):
    m = re.search(r"action='breakout.php'[^>]*><input type='hidden' name='verf' value='([^']+)'", s.get(B)[2])
    return s.get(B, dict(post, verf=m.group(1) if m else ""))[2]


def spring(col):
    return one(f"SELECT `{col}` FROM v4_springs ORDER BY id DESC LIMIT 1")


def a_night(s, s2, s3, twice):
    sql("DELETE FROM v4_springs")
    sql("DELETE FROM v4_spring_crew")
    sql("UPDATE users SET jail = 0, hospital = 0, level = 10, money = 100000, energy = maxenergy WHERE userid IN (2, 3, 4)")
    sql("UPDATE v4_yard SET folk = '{}', springing = 0, rest_until = 0 WHERE userid IN (2, 3, 4)")
    p = s.get(B)[2]
    check("somebody who trusts you" in p and "Tell them" not in p, "over the wall: not without somebody who trusts you", text(p)[:300])
    sql("UPDATE v4_yard SET folk = '{\"tick\":{\"s\":40}}' WHERE userid = 2")
    p = s.get(B)[2]
    night = re.search(r"<option value='(\d+)'>", p).group(1)
    check("40 minutes in a cell" in p and "30 more" in p, "over the wall: the price of being caught is on the page before anybody says yes")
    for bad in ({"who": "vetch"}, {"way": "tunnel"}, {"part": "boss"}, {"night": "12345"}):
        go(s, **dict({"do": "open", "who": "tick", "way": "roof", "part": "wall", "night": night}, **bad))
    check(num("SELECT COUNT(*) FROM v4_springs") == 0 and money() == 100000, "over the wall: only what is on the page can be chosen")
    together([(x, B, {"do": "open", "who": "tick", "way": "roof", "part": "wall", "night": night}) for x in twice])
    cost = 100000 - money()
    check(num("SELECT COUNT(*) FROM v4_springs") == 1 and cost > 0, "over the wall: one plan, paid for once", cost)
    n = num("SELECT id FROM v4_springs")
    go(s2, do="answer", id=n, part="front")
    check(num("SELECT COUNT(*) FROM v4_spring_crew") == 1, "over the wall: nobody comes in without being asked")
    go(s, do="ask", id=n, name="player2")
    p = s2.get(B)[2]
    check("wants to get Tick out" in p and "40 minutes in a cell" in p and y("springing", 3) in ("0", None), "over the wall: asked, and told the price, and not in it yet")
    go(s2, do="answer", id=n, part="wall")
    check(num("SELECT COUNT(*) FROM v4_spring_crew WHERE part <> ''") == 1, "over the wall: that part has gone")
    go(s2, do="answer", id=n, part="front")
    check(y("springing", 3) == str(n), "over the wall: and in")
    # getting ready
    had = num("SELECT energy FROM users WHERE userid = 2")
    together([(x, B, {"do": "errand", "id": n, "turn": "yard", "how": "careful"}) for x in twice])
    check('"yard":1' in spring("ready") and num("SELECT energy FROM users WHERE userid = 2") < had, "ready: one errand, however often it is pressed", spring("ready"))
    go(s, do="errand", id=n, turn="wall", how="careful")
    check('"wall":0' in spring("ready"), "ready: and not another for three hours")
    go(s, do="errand", id=n, turn="landing", how="careful")
    go(s, do="now", id=n)
    check(spring("state") == "plan", "it is not the night yet")
    # the night, with one of them in jail
    lock_up(3, 100)
    s2.get(IN)
    sql("UPDATE v4_springs SET night = UNIX_TIMESTAMP() - 60, ready = '{\"count\":3,\"lock\":3,\"yard\":3,\"wall\":3,\"road\":3}'")
    was = money()
    together([(x, B, {"do": "now", "id": n}) for x in twice])
    check(spring("state") == "night" and spring("spare") == "3" and money() < was, "now: the hired hands are paid", (spring("state"), spring("spare")))
    paid = was - money()
    p = s2.get(B)[2]
    check("The count" in p and money() == was - paid, "the count comes first")
    go(s3, do="act", id=n, i=0, how="sure")
    check(spring("turn") == "0", "nobody who is not in on it can touch it")
    together([(x, B, {"do": "act", "id": n, "i": 0, "how": "sure"}) for x in twice])
    check(spring("turn") == "1" and spring("spare") == "2", "a turn is taken once", (spring("turn"), spring("spare")))
    go(s, do="act", id=n, i=1, how="sure")
    go(s2, do="act", id=n, i=2, how="sure")
    check(spring("turn") == "2", "the yard is not theirs to do while the one who has it is here")
    go(s, do="act", id=n, i=2, how="sure")
    go(s, do="act", id=n, i=3, how="sure")
    check(spring("turn") == "3" and spring("spare") == "0", "the sure way runs out")
    # what it comes down to
    sql("UPDATE v4_springs SET turn = 5, state = 'end', trouble = 3, due = UNIX_TIMESTAMP() + 300")
    go(s2, do="choose", id=n, what="leave")
    check(spring("state") == "end", "the end is for whoever planned it to choose")
    p = go(s, do="choose", id=n, what="hold")
    check(spring("ending") == "door" and "held the door" in p and "player1" in p, "holding the door: told by name", text(p)[:300])
    check(jail(2) == 40 and jail(3) == 0, "whoever holds it stays, for the stated price, and the one who was in there walks out", (jail(2), jail(3)))
    check('"o":' in y("folk") and "o_tick" in y("cell") and "o_tick" in y("cell", 3), "Tick is out, for both of them")
    check(num("SELECT COUNT(*) FROM v4_yard_post") == 2 and num("SELECT CAST(conf_value AS UNSIGNED) FROM settings WHERE conf_name = 'engine_yard_due'") > time.time(), "two letters are on their way")
    m = money(3)
    sql("UPDATE v4_yard_post SET due = 1")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_yard_due'")
    together([(x, IN, {"do": "nothing"}) for x in twice])
    s.get("/index.php")
    s.get("/index.php")
    got = money(3) - m
    check(got > 0 and num("SELECT COUNT(*) FROM v4_yard_post") == 0 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%A letter, from Tick%'") == 1, "and come once, with something folded up in them", got)
    p = s.get(B)[2]
    check("How it went" in p and "held the door" in p, "the night can be read again")
    check("How it went" not in s3.get(f"{B}?n={n}")[2], "by those who were there")
    # nobody turns up
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    sql(f"INSERT INTO v4_springs (by_id, who, way, state, made, night, ready) VALUES (2, 'fisk', 'gate', 'plan', 1, UNIX_TIMESTAMP() - 20000, '{{\"count\":0,\"lock\":0,\"landing\":0,\"yard\":0,\"road\":0}}')")
    n = num("SELECT MAX(id) FROM v4_springs")
    sql(f"INSERT INTO v4_spring_crew (spring, userid, part) VALUES ({n}, 2, 'wall')")
    sql(f"UPDATE v4_yard SET springing = {n}, rest_until = 0 WHERE userid = 2")
    for i in range(2):
        sql(f"UPDATE v4_springs SET night = UNIX_TIMESTAMP() - 20000 WHERE id = {n}")
        sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_yard_due'")
        s.get("/index.php")
        if i == 0:
            check(spring("state") == "plan" and spring("put_off") == "1" and num("SELECT night > UNIX_TIMESTAMP() FROM v4_springs ORDER BY id DESC LIMIT 1") == 1, "a night that nobody came to is put off a day", (spring("state"), spring("put_off")))
    check(spring("state") == "off" and y("springing") == "0" and jail(2) == 0, "and the second time it is off, and nobody is worse for it")
    # caught
    sql("INSERT INTO v4_springs (by_id, who, way, state, made, night, ready, due, trouble) VALUES (2, 'fisk', 'gate', 'end', 1, 0, '{\"count\":0}', 1, 9)")
    n = num("SELECT MAX(id) FROM v4_springs")
    lock_up(3, 50)
    s2.get(IN)
    sql(f"INSERT INTO v4_spring_crew (spring, userid, part) VALUES ({n}, 2, 'wall'), ({n}, 3, 'front'), ({n}, 4, '')")
    sql(f"UPDATE v4_yard SET springing = {n} WHERE userid IN (2, 3)")
    for _ in range(40):
        sql(f"UPDATE v4_springs SET state = 'end', ending = '', due = 1 WHERE id = {n}")
        sql("UPDATE users SET jail = 0 WHERE userid IN (2, 4)")
        sql("UPDATE users SET jail = 50 WHERE userid = 3")
        sql("UPDATE v4_inside SET seen_jail = 50, seen_at = UNIX_TIMESTAMP() WHERE userid = 3")
        sql(f"UPDATE v4_yard SET springing = {n} WHERE userid IN (2, 3)")
        go(s, do="choose", id=n, what="run")
        if spring("ending") == "caught":
            break
    check(spring("ending") == "caught" and (jail(2), jail(3), jail(4)) == (40, 80, 0), "caught: forty minutes, thirty more, and nothing for somebody who never said yes", (spring("ending"), jail(2), jail(3), jail(4)))


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18990))) as srv:
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("DELETE FROM v4_yard")
        sql("DELETE FROM v4_inside")

        def login(n):
            x = Session(srv.base)
            ok, body = x.login(f"player{n}", f"playerpass{n}")
            x.uid = n + 1
            if not ok:
                print("FAIL  could not log in", body)
                sys.exit(1)
            return x
        s, s2, s3 = login(1), login(2), login(3)
        many = [s] + [login(1) for _ in range(4)]
        for n in (2, 3, 4):
            sql(f"UPDATE users SET lastip = '10.0.{n}.1', lastip_login = '10.0.{n}.1', lastip_signup = '10.0.{n}.1' WHERE userid = {n}")
        # a bell that rings in the middle of a check would look like a fault
        left = BELL - time.time() % BELL
        if left < 45:
            time.sleep(left + 1)
        the_wing(s, many)
        the_people(s)
        the_cell(s)
        the_trade(s, many)
        two_players(s, s2, s3, many[:3])
        the_gate(s3)
        a_night(s, s2, s3, many[:3])
        for path in ("inside.php", "inside.php?t=gate&u=99999", "inside.php?t=nothing", "breakout.php?n=99999"):
            code, _, body = s3.get("/" + path)
            check(code == 200 and not re.search(r"(Warning|Notice|Fatal error|Deprecated)</b>:", body), f"{path} opens")
        said = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in said.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|LMCodes fault", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))


r = subprocess.run(["php", "tests/v4/yard_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.strip() or r.stderr.strip())
failed += r.stdout.count("FAIL  ") or (1 if r.returncode else 0)
main()
print("\nAll of the yard held." if not failed else f"\n{failed} failed.")
sys.exit(1 if failed else 0)
