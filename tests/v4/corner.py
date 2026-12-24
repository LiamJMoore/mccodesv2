#!/usr/bin/env python3
"""The Corner: signing, training, matches, the bout itself, tickets, fixes and callers, over HTTP and against the database."""
import json
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PAGE = "/corner.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    v = one(query)
    return 0 if v in (None, "", "NULL") else int(v)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def kept(query):
    """a column of JSON; the client prints a backslash as two"""
    v = one(query)
    return json.loads(v.replace("\\\\", "\\")) if v not in (None, "", "NULL") else {}


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "(nothing said)"


def token(body):
    m = re.search(r"name='verf' value='([^']+)'", body)
    return m.group(1) if m else ""


def act(s, page=PAGE, **post):
    t = next((t for t in (token(s.get(p)[2]) for p in (page, PAGE + "?do=find", PAGE + "?do=nights")) if t), "")
    code, _, body = s.get(PAGE, dict(post, verf=t))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body and "Something broke" not in body, body[-600:]
    return said(body), body


def at_once(srv, n, player=("player1", "playerpass1"), page=PAGE, **post):
    """n logins of one player send the same thing at the same moment"""
    ready, out = [], []
    for _ in range(n):
        s = Session(srv.base)
        s.login(*player)
        ready.append((s, token(s.get(page)[2])))
    gate = threading.Barrier(n)

    def go(s, t):
        gate.wait()
        out.append(s.get(PAGE, dict(post, verf=t))[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def picks(body):
    return re.findall(r"name='night' value='([\d-]+)' /><input type='hidden' name='pick' value='(\w+)'", body)


def fight(s, bout, word="box", most=14):
    """to the end; returns the last page"""
    body = ""
    for _ in range(most):
        if one(f"SELECT state FROM v4_corner_bouts WHERE id = {bout}") == "done":
            break
        step = num(f"SELECT step FROM v4_corner_bouts WHERE id = {bout}")
        _, body = act(s, f"{PAGE}?bout={bout}", act="bell", id=bout, step=step, word=word)
    return body


def stable(srv, s):
    for page in ("", "?do=nights", "?do=ranks", "?do=find", "?do=ranks&w=99", "?f=999999", "?bout=999999", "?do[]=x"):
        code, _, body = s.get(PAGE + page)
        check(code == 200 and "Something broke" not in body and "<b>Warning" not in body, f"corner.php{page} opens")
    check(num("SELECT COUNT(*) FROM v4_corner_fighters WHERE state = 'house' AND stable > 0") == 60, "the town has sixty fighters, made once")
    check(num("SELECT COUNT(*) FROM v4_corner_belts WHERE fighter > 0") == 10, "every belt has somebody in it")
    check("corner.php" in s.get("/gym.php")[2], "the gym has a door to it")

    before = money()
    cost = int(re.search(r"Sign for \$([\d,]+)", s.get(PAGE + "?do=find")[2]).group(1).replace(",", ""))
    out = at_once(srv, 4, page=PAGE + "?do=find", act="sign", who="gym")
    check(num("SELECT COUNT(*) FROM v4_corner_fighters WHERE userid = 2") == 1 and before - money() == cost, "four logins sign the same person once, for one fee", [said(b) for b in out])
    f = num("SELECT id FROM v4_corner_fighters WHERE userid = 2")
    act(s, act="sign", who="street")
    text, _ = act(s, act="sign", who="jail")
    check("nowhere to put them" in text and num("SELECT COUNT(*) FROM v4_corner_fighters WHERE userid = 2 AND state = 'own'") == 2, "two beds, two fighters", text)
    text, _ = act(s, act="sign", who="find")
    check("nobody like that" in text, "a find has to be found", text)

    code, _, body = s.get(PAGE, {"act": "focus", "id": f, "focus": "road"})
    check("too long" in said(body) and one(f"SELECT focus FROM v4_corner_fighters WHERE id = {f}") == "bag", "nothing happens without a token", said(body))
    act(s, act="focus", id=f, focus="road")
    check(one(f"SELECT focus FROM v4_corner_fighters WHERE id = {f}") == "road", "the routine is changed")
    text, _ = act(s, act="focus", id=f, focus="opera")
    check("no such thing" in text and one(f"SELECT focus FROM v4_corner_fighters WHERE id = {f}") == "road", "but not to anything", text)
    npc = num("SELECT id FROM v4_corner_fighters WHERE state = 'house' LIMIT 1")
    text, _ = act(s, act="focus", id=npc, focus="rest")
    check("Nobody by that name" in text, "nor for somebody else's fighter", text)

    sql(f"UPDATE v4_corner_fighters SET camp_at = camp_at - 86400 * 2, wind = 300, ceiling = 700, habit = '', gift = '', fresh = 900, `over` = 20 WHERE id = {f}")
    s.get(f"{PAGE}?f={f}")
    act(s, act="focus", id=f, focus="bag")
    w, over, fresh = (int(x) for x in sql(f"SELECT wind, `over`, fresh FROM v4_corner_fighters WHERE id = {f}")[0])
    check(340 <= w <= 380 and over == -4 and fresh == 700, "two days on the road, worked out when somebody looks", (w, over, fresh))

    sql("UPDATE users SET energy = maxenergy WHERE userid = 2")
    e = num("SELECT energy FROM users WHERE userid = 2")
    was = num(f"SELECT craft FROM v4_corner_fighters WHERE id = {f}")
    at_once(srv, 4, page=f"{PAGE}?f={f}", act="pads", id=f, stat="craft")
    cost = -(-num("SELECT maxenergy FROM users WHERE userid = 2") * 10 // 100)
    check(e - num("SELECT energy FROM users WHERE userid = 2") == cost and num(f"SELECT craft FROM v4_corner_fighters WHERE id = {f}") > was, "the pads are held once a day, however often they are asked for")
    text, _ = act(s, act="pads", id=f, stat="ceiling")
    check("cannot teach" in text, "only what can be taught is taught", text)
    text, _ = act(s, act="hang", id=f, **{"as": "trainer"})
    check("fewer than five" in text, "nobody listens to a beginner", text)
    return f


def bout(srv, s, f):
    sql(f"UPDATE v4_corner_fighters SET fresh = 950, `over` = 0, trust = 60 WHERE id = {f}")
    body = s.get(f"{PAGE}?f={f}")[2]
    offers = picks(body)
    check(len(offers) == 3, "three matches to choose from", offers)
    night, pick = offers[0]
    text, _ = act(s, act="book", id=f, night=night, pick="h1x")
    check("has gone" in text, "a match that was not offered is not made", text)
    text, _ = act(s, act="book", id=f, night="20200101-0", pick=pick)
    check("night is over" in text, "nor one on an old night", text)
    at_once(srv, 4, page=f"{PAGE}?f={f}", act="book", id=f, night=night, pick=pick)
    check(num(f"SELECT COUNT(*) FROM v4_corner_bouts WHERE a = {f}") == 1, "four logins sign the contract once")
    b = num(f"SELECT id FROM v4_corner_bouts WHERE a = {f}")
    them = num(f"SELECT b FROM v4_corner_bouts WHERE id = {b}")
    check(num(f"SELECT COUNT(*) FROM v4_corner_fighters WHERE id IN ({f}, {them}) AND booked > 0") == 2, "and both of them are booked")

    # betting: your own, or not at all
    sql(f"UPDATE v4_corner_bouts SET fix = '', opens = UNIX_TIMESTAMP() - 60, closes = UNIX_TIMESTAMP() + 80000 WHERE id = {b}")
    text, _ = act(s, act="bet", id=b, on=them, stake=20)
    check("against your own" in text, "no ticket against your own fighter", text)
    text, _ = act(s, act="bet", id=b, on=f, stake=10 ** 9)
    check("The house takes from" in text, "the house has a limit", text)
    before = money()
    at_once(srv, 4, act="bet", id=b, on=f, stake=20)
    check(before - money() == 20 and num(f"SELECT COUNT(*) FROM v4_corner_bets WHERE bout = {b}") == 1, "one ticket on one bout")

    text, _ = act(s, act="bell", id=b, step=0, word="kick")
    check("Nobody in the corner knows" in text, "a word that means nothing", text)
    text, _ = act(s, act="bell", id=b, step=0, word="dive")
    check("Nobody has asked" in text, "nobody goes down unasked", text)
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    text, _ = act(other, act="bell", id=b, step=0, word="box")
    check("bout is over" in text and num(f"SELECT step FROM v4_corner_bouts WHERE id = {b}") == 0, "somebody else cannot shout from your corner", text)
    sql("UPDATE users SET hospital = 5 WHERE userid = 2")
    text, _ = act(s, act="bell", id=b, step=0, word="box")
    check("hospital" in text, "nor can you, from hospital", text)
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    at_once(srv, 5, page=f"{PAGE}?bout={b}", act="bell", id=b, step=0, word="box")
    state, step = sql(f"SELECT state, step FROM v4_corner_bouts WHERE id = {b}")[0]
    log = kept(f"SELECT log FROM v4_corner_bouts WHERE id = {b}")
    check(int(step) == 1 and len(log) == 1, "five logins ring the bell and one round is fought", (state, step))
    body = s.get(f"{PAGE}?bout={b}")[2]
    data = kept(f"SELECT data FROM v4_corner_bouts WHERE id = {b}")
    check(state == "done" or ("cn-sign-say" in body and data["next"] and "'next'" not in body), "the trainer says something, and the page does not say more than the trainer")
    check(s.get(f"{PAGE}?bout={b}")[2].split("cn-sign-say")[-1][:120] == body.split("cn-sign-say")[-1][:120], "looking twice does not change what is seen")
    check(len(re.findall(r"<li class='t-", body)) >= 5, "the round is told")

    before, own = money(), num(f"SELECT purse FROM v4_corner_bouts WHERE id = {b}")
    done = state == "done"
    body = fight(s, b)
    win, how = sql(f"SELECT winner, how FROM v4_corner_bouts WHERE id = {b}")[0]
    after = kept(f"SELECT after FROM v4_corner_bouts WHERE id = {b}")
    u = after["users"][0]
    pays = num(f"SELECT pays FROM v4_corner_bets WHERE bout = {b}")
    ticket = 20 * pays // 100 if int(win) == f else (20 if int(win) == 0 else 0)
    want = own if int(win) == f else (own * 7 // 10 if int(win) == 0 else own * 40 // 100)
    check(u["money"] == want and (done or money() - before == want + ticket), "the purse and the ticket are paid, and nothing else", (u["money"], want, money() - before, ticket))
    r = [int(x) for x in sql(f"SELECT won + lost + drawn, booked, rested_until > UNIX_TIMESTAMP(), fresh FROM v4_corner_fighters WHERE id = {f}")[0]]
    check(r[0] == 1 and r[1] == 0 and r[2] == 1 and r[3] < 750, "it is on the record, and in the legs", r)
    check(num(f"SELECT booked FROM v4_corner_fighters WHERE id = {them}") == 0, "the other one is free again")
    check(num("SELECT won + lost FROM v4_corner_managers WHERE userid = 2") == (0 if int(win) == 0 else 1), "and on yours")
    text, _ = act(s, act="bell", id=b, step=num(f"SELECT step FROM v4_corner_bouts WHERE id = {b}"), word="box")
    check("bout is over" in text, "a bout is fought once", text)
    check(how in ("ko", "tko", "cut", "points", "split", "draw"), "it ended somehow", how)
    return b


def made(f, uid=2, fix="", fix_round=2, power=500, chin=500, them="", closes=80000):
    """a bout for a test, open now"""
    night = one("SELECT DATE_FORMAT(NOW(), '%Y%m%d')")
    sql(f"UPDATE v4_corner_fighters SET power = {power}, chin = {chin}, fresh = 950, `over` = 0, trust = 100, heart = 100, booked = {night}, rested_until = 0, injury_until = 0, habit = '', state = 'own' WHERE id = {f}")
    o = num(f"SELECT o.id FROM v4_corner_fighters o INNER JOIN v4_corner_fighters m ON m.id = {f} WHERE o.state = 'house' AND o.stable > 0 AND o.booked = 0 AND o.last <> m.last AND o.id NOT IN (SELECT fighter FROM v4_corner_belts) LIMIT 1")
    sql(f"UPDATE v4_corner_fighters SET booked = {night}, rested_until = 0 {them} WHERE id = {o}")
    sql(f"INSERT INTO v4_corner_bouts SET card = {night}, slot = 0, city = (SELECT location FROM users WHERE userid = {uid}), tier = 'club', opens = UNIX_TIMESTAMP() - 90000 + {closes}, closes = UNIX_TIMESTAMP() + {closes}, weight = 3, rounds = 4, a = {f}, b = {o}, a_user = {uid}, purse = 1000, chance = 500, fix = '{fix}', fix_round = {fix_round}, fix_pay = {3000 if fix else 0}")
    return num("SELECT MAX(id) FROM v4_corner_bouts")


def crooked(srv, s, f):
    weak = ", power = 100, speed = 100"
    b = made(f, fix="offered", chin=900, them=weak)
    body = s.get(f"{PAGE}?bout={b}")[2]
    check("Mr Pym" in body and "cn-list" not in body, "Mr Pym is answered before the first bell")
    at_once(srv, 3, page=f"{PAGE}?bout={b}", act="fix", id=b, yes=1)
    text, _ = act(s, act="fix", id=b, yes=0)
    check(one(f"SELECT fix FROM v4_corner_bouts WHERE id = {b}") == "taken" and "does not ask twice" in text, "he asks once", text)
    text, _ = act(s, act="bet", id=b, on=f, stake=20)
    check("Mr Pym" in text, "no ticket on a bout that you know the end of", text)
    heat, honour = num("SELECT points FROM v4_heat WHERE userid = 2"), num("SELECT honour FROM v4_corner_managers WHERE userid = 2")
    act(s, act="bell", id=b, step=0, word="box")
    cash = money()
    for _ in range(4):
        if one(f"SELECT state FROM v4_corner_bouts WHERE id = {b}") == "done":
            break
        act(s, act="bell", id=b, step=num(f"SELECT step FROM v4_corner_bouts WHERE id = {b}"), word="dive")
    won = one(f"SELECT winner FROM v4_corner_bouts WHERE id = {b}")
    u = kept(f"SELECT after FROM v4_corner_bouts WHERE id = {b}")["users"][0]
    if int(won) != f:
        check(money() - cash == 400 + u.get("fix", 0) and u.get("fix", 0) in (0, 1500, 3000), "the envelope is what was said, or half", (money() - cash, u))
        check(num("SELECT honour FROM v4_corner_managers WHERE userid = 2") < honour, "and it costs a good name")
    else:
        check(u.get("crossed") is True and num("SELECT COUNT(*) FROM v4_corner_knocks WHERE userid = 2 AND kind = 'visit'") == 1, "somebody who would not go down, and somebody who will call about it", u)
    if int(won) != f and "heat" in u:
        check(num("SELECT points FROM v4_heat WHERE userid = 2") > heat, "and the law noticed")

    b = made(f, fix="taken", power=960, chin=960, them=weak + ", chin = 80, heart = 80")
    sql("DELETE FROM v4_corner_knocks")
    cash = money()
    fight(s, b, "bomb")
    check(money() - cash == 1000 and num("SELECT COUNT(*) FROM v4_corner_knocks WHERE userid = 2 AND kind = 'visit' AND at > UNIX_TIMESTAMP()") == 1, "take his word and win: no envelope, and a visit to come", money() - cash)
    sql("UPDATE v4_corner_knocks SET at = UNIX_TIMESTAMP() - 5")
    sql("UPDATE v4_corner_managers SET knock_day = 20990101")
    k = num("SELECT id FROM v4_corner_knocks WHERE kind = 'visit'")
    body = s.get(PAGE)[2]
    check("Mr Pym would like a moment" in body and "{" not in re.search(r"<section class='cn-knock'.*?</section>", body, re.S).group(0), "it comes, and knows everybody's name")
    text, _ = act(s, act="door", id=k, way="c")
    check("They have gone" in text and one(f"SELECT state FROM v4_corner_knocks WHERE id = {k}") == "open", "there are two answers", text)
    cash = money()
    at_once(srv, 4, act="door", id=k, way="a")
    paid = cash - money()
    check(paid > 0 and one(f"SELECT state FROM v4_corner_knocks WHERE id = {k}") == "a", "and one of them is paid for once", paid)
    text, _ = act(s, act="door", id=k, way="b")
    check("They have gone" in text and cash - money() == paid, "nobody waits for a second answer", text)


def away(srv, s, f):
    act(s, act="note", early="box", middle="body", late="press")
    check(one("SELECT note FROM v4_corner_managers WHERE userid = 2") == "box,body,press", "a note for the wall")
    text, _ = act(s, act="note", early="dive", middle="body", late="press")
    check("does not know" in text, "in words that the trainer has", text)
    b = made(f, closes=-10)
    cash = money()
    at_once(srv, 1)
    logins = []
    for _ in range(4):
        x = Session(srv.base)
        x.login("player1", "playerpass1")
        logins.append(x)
    threads = [threading.Thread(target=x.get, args=(PAGE,)) for x in logins]
    [t.start() for t in threads]
    [t.join() for t in threads]
    pay = kept(f"SELECT after FROM v4_corner_bouts WHERE id = {b}")
    check(one(f"SELECT state FROM v4_corner_bouts WHERE id = {b}") == "done" and money() - cash == pay["users"][0]["money"], "a bout nobody came to is fought by the note, once", (money() - cash, pay))
    check(s.get(f"{PAGE}?bout={b}")[2].count("Round") >= 1, "and can be read")

    # the undercard, in person
    sql("UPDATE users SET energy = maxenergy, hp = maxhp WHERE userid = 2")
    text, _ = act(s, act="enter", style="ballet")
    check("how you mean to fight" in text, "you have to know how you fight", text)
    at_once(srv, 4, page=PAGE + "?do=nights", act="enter", style="boxer")
    n = num("SELECT COUNT(*) FROM v4_corner_bouts b INNER JOIN v4_corner_fighters f ON f.id = b.a WHERE f.state = 'self' AND f.userid = 2")
    check(n == 1, "four logins and you are on the undercard once", n)
    b = num("SELECT MAX(b.id) FROM v4_corner_bouts b INNER JOIN v4_corner_fighters f ON f.id = b.a WHERE f.state = 'self'")
    body = fight(s, b, "counter")
    check("You won" in body or "You lost" in body or "A draw" in body, "you box, and are told how it went", body[-300:])
    sql("UPDATE users SET energy = maxenergy, hp = maxhp, hospital = 0 WHERE userid = 2")
    text, _ = act(s, act="enter", style="boxer")
    check("once tonight" in text, "once a night", text)


def others(srv, s, f):
    o = Session(srv.base)
    o.login("player2", "playerpass2")
    act(o, act="sign", who="gym")
    g = num("SELECT id FROM v4_corner_fighters WHERE userid = 3 AND state = 'own'")
    sql(f"UPDATE v4_corner_fighters SET weight = 3, standing = 300, booked = 0, rested_until = 0, injury_until = 0, miles = 5, state = 'own' WHERE id IN ({f}, {g})")
    text, _ = act(s, act="ask", id=g, mine=f)
    b = num("SELECT MAX(id) FROM v4_corner_bouts WHERE slot = 9")
    check(one(f"SELECT state FROM v4_corner_bouts WHERE id = {b}") == "asked", "a match is asked for", text)
    text, _ = act(s, act="answer", id=b, yes=1)
    check(one(f"SELECT state FROM v4_corner_bouts WHERE id = {b}") == "asked", "and not answered by whoever asked", text)
    check("Another manager wants a match" in o.get(PAGE)[2], "the other manager is told")
    at_once(srv, 3, ("player2", "playerpass2"), act="answer", id=b, yes=1)
    check(one(f"SELECT state FROM v4_corner_bouts WHERE id = {b}") == "booked" and num(f"SELECT COUNT(*) FROM v4_corner_fighters WHERE id IN ({f}, {g}) AND booked > 0") == 2, "and says yes")
    text, _ = act(s, act="bet", id=b, on=f, stake=20)
    check("does not take bets" in text, "the house takes nothing on two players", text)
    text, _ = act(s, act="ask", id=g, mine=f)
    check("already" in text or "this week" in text, "not twice", text)

    # and the town's night with it: a ticket on two of the town's own
    n = num("SELECT id FROM v4_corner_bouts WHERE a_user = 0 AND state = 'booked' ORDER BY id LIMIT 1")
    on = num(f"SELECT a FROM v4_corner_bouts WHERE id = {n}")
    text, _ = act(s, act="bet", id=n, on=on, stake=20)
    check("You have a ticket" in text, "a ticket on the town's own", text)
    before = [money(2), money(3)]
    sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'bouts_5', 1 FROM users")       # the medal for a fifth win pays too, and who wins is luck: had already, so the sums below are the night's own
    sql("UPDATE v4_corner_bouts SET opens = UNIX_TIMESTAMP() - 10 WHERE state = 'booked'")
    sql("UPDATE v4_corner_town SET due = UNIX_TIMESTAMP() - 5")
    logins = [Session(srv.base) for _ in range(4)]
    [x.login("player3", "playerpass3") for x in logins]
    threads = [threading.Thread(target=x.get, args=(PAGE,)) for x in logins]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT COUNT(*) FROM v4_corner_bouts WHERE state = 'booked' AND opens <= UNIX_TIMESTAMP() AND (a_user = 0 OR b_user > 0)") == 0, "the town's night is fought when the next person looks")
    users = {u["user"]: u for u in kept(f"SELECT after FROM v4_corner_bouts WHERE id = {b}")["users"]}
    state, pays = sql(f"SELECT state, pays FROM v4_corner_bets WHERE bout = {n}")[0]
    back = {"won": 20 * int(pays) // 100, "back": 20, "lost": 0}[state]
    check([money(2) - before[0], money(3) - before[1]] == [users[2]["money"] + back, users[3]["money"]], "each manager has their own purse, once", (money(2) - before[0], money(3) - before[1], users, back))
    check(num("SELECT COUNT(*) FROM v4_corner_bouts WHERE a_user = 0 AND state = 'done' AND log IS NULL") == 0, "and every bout can be read")

    sql(f"UPDATE v4_corner_fighters SET won = 9, booked = 0 WHERE id = {f}")
    act(s, act="hang", id=f, **{"as": "trainer"})
    body = s.get(PAGE)[2]
    check(one(f"SELECT state FROM v4_corner_fighters WHERE id = {f}") == "trainer" and "Trains the others" in body, "an old fighter stays on as the trainer")
    b2 = num("SELECT id FROM v4_corner_fighters WHERE userid = 2 AND state = 'own' LIMIT 1")
    sql(f"UPDATE v4_corner_fighters SET won = 9, booked = 0 WHERE id = {b2}")
    act(s, act="hang", id=b2, **{"as": "door"})
    check("harder to hurt" in s.get(PAGE)[2], "and another on the door")
    for page in ("", "?do=nights", "?do=ranks", "?do=find", f"?bout={b}", f"?f={g}"):
        body = s.get(PAGE + page)[2]
        q = re.search(r"(\d+) queries", body)
        check("Something broke" not in body and "{a}" not in body and "{A}" not in body and (q is None or int(q.group(1)) <= 24), f"corner.php{page} still opens, in {q.group(1) if q else '?'} queries")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8848))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE users SET money = 100000 WHERE userid IN (2, 3)")
        f = None
        for part in (stable, bout, crooked, away, others):
            try:
                f = part(srv, s) if part is stable else (part(srv, s, f), f)[1]
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
