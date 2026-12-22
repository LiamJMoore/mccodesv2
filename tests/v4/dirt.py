#!/usr/bin/env python3
"""Dirt and funny money over HTTP: photographs, demands and every answer to one, who is left alone, a plate, a run, the counters and the odd note in the change."""
import json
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
PORT = int(os.environ.get("MCC_TEST_PORT", 8904))


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    if isinstance(r, str):
        r = [x.split("\t") for x in r.strip("\n").split("\n") if x]
    return r[0][0] if r and r[0] else None


def num(q):
    return int(float(one(q) or 0))


def said(page):
    m = re.search(r"class='outcome.*?</(?:div|section)>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else page[:200]


def broken(page):
    return re.search(r"(Warning|Fatal error|Deprecated|Notice)</b>?:|Uncaught", page)


def token(s, page):
    _, _, p = s.get(page)
    m = re.search(r"name='verf' value='([^']+)'", p[p.find("<h3>"):])
    return m.group(1) if m else ""


def post(who, page, **data):
    r = who.get(page, dict(data, verf=token(who, page)))
    if broken(r[2]):
        check(False, f"no error from {page} {data}", r[2][r[2].find("Warning") - 50:][:400])
    return r[2]


def tick(s):
    sql("UPDATE settings SET conf_value='0' WHERE conf_name='engine_dirt_due'")
    s.get("/index.php")


def print_of(target, holder, deed="press", sharp=3, who="", state="held", price=0):
    ref = num("SELECT COALESCE(MAX(ref),0)+1 FROM v4_dirt")
    sql(f"INSERT INTO v4_dirt (deed,ref,target,who,city,at,got,holder,npc,sharp,seed,state,stale,price) VALUES ('{deed}',{ref},{target},'{who}',1,UNIX_TIMESTAMP()-900,UNIX_TIMESTAMP()-600,{holder},'',{sharp},5,'{state}',UNIX_TIMESTAMP()+400000,{price})")
    return num("SELECT MAX(id) FROM v4_dirt")


def rested():
    sql("UPDATE v4_dirt_people SET squeezed=0, asks=0, papers=0, prints=0, looks=0, watch='', after=0")


def money(u):
    return num(f"SELECT money FROM users WHERE userid={u}")


def state(ask):
    return one(f"SELECT state FROM v4_dirt_asks WHERE id={ask}")


with Server(PORT) as srv:
    p1, p2, p3, boss = (Session(srv.base) for _ in range(4))
    ok = p1.login("player1", "playerpass1")[0]
    p1.get("/index.php")
    ok = ok and p2.login("player2", "playerpass2")[0] and p3.login("player3", "playerpass3")[0] and boss.login("admin", "adminpass1")[0]
    check(ok, "everybody is in")
    ids = {n: num(f"SELECT userid FROM users WHERE username='{n}'") for n in ("player1", "player2", "player3", "admin")}
    A, B, C = ids["player1"], ids["player2"], ids["player3"]
    sql("UPDATE settings SET conf_value='0' WHERE conf_name='use_timestamps_over_crons'")
    sql("UPDATE settings SET conf_value='4000000000' WHERE conf_name='engine_dirt_due'")
    sql(f"UPDATE users SET level=20, money=1000000, maxenergy=100, energy=100, maxbrave=50, brave=50, jail=0, hospital=0, location=1, signedup=1700000000, laston=UNIX_TIMESTAMP(), user_level=1 WHERE userid IN ({A},{B},{C})")
    for t in ("v4_dirt", "v4_dirt_asks", "v4_dirt_people", "v4_dirt_truces", "v4_funny", "v4_funny_city", "blacklist"):
        sql(f"DELETE FROM {t}")
    for s, page in ((p1, "/dirt.php"), (p1, "/funny.php")):
        c, _, body = s.get(page)
        q = re.search(r"(\d+) quer", body)
        check(c == 200 and not broken(body) and q and int(q.group(1)) <= 24, f"{page} opens, on {q.group(1) if q else '?'} queries")

    # ---- a lookout, played to the end as often as it takes
    got = shapes = late = 0
    for i in range(40):
        rested()
        sql(f"UPDATE users SET energy=100 WHERE userid={A}")
        body = post(p1, "/dirt.php", do="look", spot="cafe")
        w = one(f"SELECT watch FROM v4_dirt_people WHERE userid={A}")
        if not w:
            continue
        shapes += num(f"SELECT energy FROM users WHERE userid={A}") == 92
        s = num(f"SELECT serial FROM v4_dirt_people WHERE userid={A}")
        body = post(p1, "/dirt.php", do="take", s=s, step=2)
        late += "moment has gone" in body
        post(p1, "/dirt.php", do="closer", s=s, step=1)
        post(p1, "/dirt.php", do="take", s=s, step=2)
        got = num(f"SELECT COUNT(*) FROM v4_dirt WHERE holder={A} AND target=0 AND sharp=2")
        if got:
            break
    check(late > 0, "a step that is not the one shown is refused")
    check(got == 1 and shapes > 0, "out with the camera: energy is spent, closer is sharper, and the print hangs on the line", (got, shapes))
    rested()
    sql(f"UPDATE v4_dirt_people SET looks=4, day=CURDATE() WHERE userid={A}")
    check("enough standing about" in post(p1, "/dirt.php", do="look", spot="cafe"), "four times a day, and no more")
    rested()

    # ---- what players do can be seen from the right doorway, and only that
    sql(f"INSERT INTO v4_funny (userid,hand,quality,cut_at,city,run_at) VALUES ({B},'abel',70,UNIX_TIMESTAMP()-5000,1,UNIX_TIMESTAMP()-600)")
    caught = {}
    for spot in ("quay", "rail", "steps", "lane"):
        for i in range(30 if spot == "lane" else 2):
            rested()
            sql(f"UPDATE users SET energy=100 WHERE userid={A}")
            body = post(p1, "/dirt.php", do="look", spot=spot)
            w = json.loads(one(f"SELECT watch FROM v4_dirt_people WHERE userid={A}") or "{}")
            caught.setdefault(spot, set()).add(w.get("target", 0))
            if spot == "lane" and w.get("target") == B:
                break
    check(caught["lane"] >= {B} and not any(B in caught[x] for x in ("quay", "rail", "steps")), "a press in a cellar is seen from the lane, and from nowhere else", caught)
    sql(f"DELETE FROM v4_funny WHERE userid={B}")
    rested()

    # ---- a character is asked, and answers by the clock
    soul = num(f"SELECT id FROM v4_dirt WHERE holder={A} AND target=0")
    check("not one of the things" in post(p1, "/dirt.php", do="send", p=soul, want="truce", line=0, hide=0), "a character is asked for money and nothing else")
    m = money(A)
    post(p1, "/dirt.php", do="send", p=soul, want="money1", line=0, hide=0)
    ask, total = num("SELECT MAX(id) FROM v4_dirt_asks"), num("SELECT sum FROM v4_dirt_asks ORDER BY id DESC LIMIT 1")
    check(state(ask) == "wait" and money(A) == m and total > 0, "a demand on a character waits for its answer")
    tick(p1)
    check(state(ask) == "wait", "and no page load hurries it")
    sql(f"UPDATE v4_dirt_asks SET due=1 WHERE id={ask}")
    sql("UPDATE settings SET conf_value='0' WHERE conf_name='engine_dirt_due'")
    ts = [threading.Thread(target=x.get, args=("/index.php",)) for x in (p1, p2, p3, p1, p2)]
    [t.start() for t in ts], [t.join() for t in ts]
    st = state(ask)
    check(st in ("paid", "refused") and money(A) - m == (total if st == "paid" else 0), f"then it comes once, whoever's page it is ({st})", (st, money(A) - m, total))

    # ---- between players: money
    def demand(want, hide=1, line=0, frm=p1, holder=A, target=B, **k):
        rested()
        sql("UPDATE v4_dirt_asks SET state='lapsed' WHERE state IN ('open','doing','wait')")
        sql("DELETE FROM v4_dirt WHERE target > 0")
        d = print_of(target, holder, **k)
        body = post(frm, "/dirt.php", do="send", p=d, want=want, line=line, hide=hide)
        a = num(f"SELECT COALESCE(MAX(id),0) FROM v4_dirt_asks WHERE dirt={d}")
        return d, a, body

    d, a, body = demand("money3")
    check(a > 0 and state(a) == "open", "a demand on a player is on their mat", said(body))
    mat = p2.get("/dirt.php")[2]
    check("A friend" in mat and "player1" not in mat[mat.find("class='mat'"):mat.find("Out with the camera")], "it has no name on it")
    check("envelope on your mat" in (one(f"SELECT evTEXT FROM events WHERE evUSER={B} ORDER BY evID DESC LIMIT 1") or ""), "and there is an event")
    check("nothing like that" in post(p3, "/dirt.php", do="yes", a=a), "nobody else can answer it")
    r = p2.get("/dirt.php", {"do": "yes", "a": a})
    check(state(a) == "open", "an answer without a token is no answer")
    ma, mb, s = money(A), money(B), num(f"SELECT sum FROM v4_dirt_asks WHERE id={a}")
    twins = [Session(srv.base) for _ in range(5)]
    for x in twins:
        x.jar = p2.jar
        x.open = p2.open
    tk = token(p2, "/dirt.php")
    ts = [threading.Thread(target=x.get, args=("/dirt.php", {"do": "yes", "a": a, "verf": tk})) for x in twins]
    [t.start() for t in ts], [t.join() for t in ts]
    if state(a) == "open":
        post(p2, "/dirt.php", do="yes", a=a)
    cut = -(-s // 10)
    check(state(a) == "paid" and mb - money(B) == s and money(A) - ma == s - cut, "paid once, however often it is pressed, less a tenth", (state(a), mb - money(B), money(A) - ma, s))
    day = float(subprocess.run(["php", "-r", f"require '{ROOT}/engine/helpers.php'; require '{ROOT}/engine/mods/Payday.php'; echo ordinary_day(20);"], capture_output=True, text=True).stdout or 0)
    check(day > 0 and s <= day * 0.0505, "and it is never more than a twentieth of a day", (s, day))
    check(one(f"SELECT state FROM v4_dirt WHERE id={d}") == "used" and "over and done" in post(p1, "/dirt.php", do="send", p=d, want="money1", line=0, hide=0), "a print is good for one use")
    sql(f"UPDATE v4_dirt_asks SET state='lapsed' WHERE state='open'")
    d2 = print_of(B, C)
    check("within the last" in post(p3, "/dirt.php", do="send", p=d2, want="money1", line=0, hide=0), "nobody is asked twice in a few days, whoever it is that asks")

    # ---- tampered
    d, a, body = demand("money9")
    check(a == 0, "a price that is not on the list is refused")
    check(demand("money3", sharp=1)[1] == 0, "a blur cannot ask for much")
    check(demand("money1", line=99)[1] == 0 and demand("money1", hide=9)[1] == 0, "a line or a place that is not on the list is refused")
    d = print_of(B, C)
    check("do not have that" in post(p1, "/dirt.php", do="send", p=d, want="money1", line=0, hide=0), "somebody else's print cannot be used")

    # ---- the ones who are left alone
    for what, on, off in (("somebody new", "signedup=UNIX_TIMESTAMP()-86400", "signedup=1700000000"), ("somebody under level 8", "level=7", "level=20"), ("staff", "user_level=2", "user_level=1")):
        sql(f"UPDATE users SET {on} WHERE userid={B}")
        check(demand("money1")[1] == 0, f"nothing is asked of {what}")
        sql(f"UPDATE users SET {off} WHERE userid={B}")
    sql(f"UPDATE users SET laston=UNIX_TIMESTAMP()-400000 WHERE userid={B}")
    check(demand("money1")[1] == 0, "nor of somebody who has been away for days")
    sql(f"UPDATE users SET laston=UNIX_TIMESTAMP() WHERE userid={B}")
    for x, y in ((A, B), (B, A)):
        sql(f"INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES ({x},{y},'')")
        check(demand("money1")[1] == 0, "nor across a black list, either way")
        sql("DELETE FROM blacklist")

    sql(f"UPDATE users SET lastip_login='203.0.113.7' WHERE userid IN ({A},{B})")
    check(demand("money1")[1] == 0, "nor between two accounts that look like one person's")
    sql(f"UPDATE users SET lastip_login='127.0.0.1' WHERE userid IN ({A},{B})")

    # ---- the other answers
    heat = f"SELECT COALESCE(MAX(points),0) FROM v4_heat WHERE userid={B}"
    d, a, _ = demand("money2")
    h0, m0 = num(heat), money(B)
    post(p2, "/dirt.php", do="no", a=a)
    check(state(a) == "refused" and money(B) == m0 and 0 < num(heat) - h0 <= 1300, "no: it is printed, there is some heat, and nothing else", (state(a), num(heat) - h0))
    d, a, _ = demand("truce")
    post(p2, "/dirt.php", do="yes", a=a)
    check(state(a) == "done" and num("SELECT COUNT(*) FROM v4_dirt_truces WHERE until > UNIX_TIMESTAMP()") == 1, "a truce is given")
    body = p1.get(f"/attack.php?ID={B}")[2]
    check("given your word" in body, "and neither can start a fight", said(body))
    sql("DELETE FROM v4_dirt_truces")
    d, a, _ = demand("blame")
    h0 = num(heat)
    post(p2, "/dirt.php", do="yes", a=a)
    check(state(a) == "done" and num(heat) - h0 in (799, 800), "taking the blame takes the heat", num(heat) - h0)
    d, a, _ = demand("noise")
    post(p2, "/dirt.php", do="yes", a=a)
    check(state(a) == "doing" and "not done yet" in post(p2, "/dirt.php", do="done", a=a), "a favour is not done by saying so")
    sql(f"UPDATE v4_dirt_asks SET need=0 WHERE id={a}")
    post(p2, "/dirt.php", do="done", a=a)
    check(state(a) == "done", "and is over when it is")

    # ---- getting it back
    d, a, _ = demand("money3", hide=4)
    sql(f"UPDATE users SET energy=100, brave=50 WHERE userid={B}")
    for i in range(4):
        body = post(p2, "/dirt.php", do="ask", a=a, what="who")
    known = num(f"SELECT known FROM v4_dirt_asks WHERE id={a}")
    check(num(f"SELECT asked FROM v4_dirt_asks WHERE id={a}") == 3 or known == 2, "three times asking about, and no more")
    sql(f"UPDATE v4_dirt_asks SET known=2 WHERE id={a}")
    check("player1" in p2.get("/dirt.php")[2], "a name, once it is known")
    check("nothing on them" in post(p2, "/dirt.php", do="square", a=a), "quits needs something to put on the table")
    mine = print_of(A, B)
    post(p2, "/dirt.php", do="square", a=a)
    check(state(a) == "square" and one(f"SELECT state FROM v4_dirt WHERE id={mine}") == "square", "and ends both")
    taken = 0
    for i in range(12):
        d, a, _ = demand("money3", hide=4)
        sql(f"UPDATE users SET brave=50 WHERE userid={B}")
        if i == 0:
            post(p2, "/dirt.php", do="steal", a=a, hide=2)
            check(state(a) == "open" and num(f"SELECT brave FROM users WHERE userid={B}") < 50 and "had your try" in post(p2, "/dirt.php", do="steal", a=a, hide=4), "one try at stealing it back, and it costs")
            continue
        post(p2, "/dirt.php", do="steal", a=a, hide=4)
        if state(a) == "taken":
            taken = 1
            break
    check(taken == 1 and one(f"SELECT state FROM v4_dirt WHERE id={d}") == "back", "the right place, and it is gone from there")

    # ---- the clock, and nobody home
    d, a, _ = demand("money1")
    sql(f"UPDATE v4_dirt_asks SET sent=UNIX_TIMESTAMP()-200000, due=1 WHERE id={a}")
    sql(f"UPDATE users SET laston=UNIX_TIMESTAMP()-300000 WHERE userid={B}")
    tick(p1)
    check(state(a) == "open" and num(f"SELECT due FROM v4_dirt_asks WHERE id={a}") > time.time(), "whoever has not been home is waited for")
    sql(f"UPDATE v4_dirt_asks SET sent=UNIX_TIMESTAMP()-800000, due=1 WHERE id={a}")
    h0 = num(heat)
    sql(f"UPDATE users SET laston=UNIX_TIMESTAMP()-900000 WHERE userid={B}")
    tick(p1)
    check(state(a) == "lapsed" and num(heat) == h0, "and in the end it lapses, and costs them nothing", state(a))
    d, a, _ = 0, 0, sql(f"UPDATE users SET laston=UNIX_TIMESTAMP() WHERE userid={B}")
    d, a, _ = demand("money1")
    sql(f"UPDATE v4_dirt_asks SET sent=UNIX_TIMESTAMP()-200000, due=1 WHERE id={a}")
    sql(f"UPDATE users SET laston=UNIX_TIMESTAMP()-60 WHERE userid={B}")
    tick(p1)
    check(state(a) == "open" and num(f"SELECT due FROM v4_dirt_asks WHERE id={a}") - time.time() > 80000, "somebody who has just come in has a day to think")
    sql(f"UPDATE v4_dirt_asks SET due=1 WHERE id={a}")
    tick(p1)
    check(state(a) == "refused", "after that, silence is a no")

    # ---- the counter, the paper, staff
    rested()
    sql("DELETE FROM v4_dirt WHERE target > 0")
    d = print_of(C, A)
    post(p1, "/dirt.php", do="up", p=d)
    price = num(f"SELECT price FROM v4_dirt WHERE id={d}")
    ma, mb, mc = money(A), money(B), money(C)
    ts = [threading.Thread(target=x.get, args=("/dirt.php", {"do": "counter", "p": d, "verf": token(x, "/dirt.php")})) for x in (p2, p3)]
    [t.start() for t in ts], [t.join() for t in ts]
    paid = (mb - money(B)) + (mc - money(C))
    check(price > 0 and paid == price and 0 < money(A) - ma < price, "from the counter, to one of two who want it at once", (price, paid, money(A) - ma))
    rested()
    sql("DELETE FROM v4_dirt WHERE target > 0")
    d, ma = print_of(B, A), money(A)
    post(p1, "/dirt.php", do="paper", p=d)
    check(money(A) > ma and one(f"SELECT state FROM v4_dirt WHERE id={d}") == "paper", "the paper pays, and prints it")
    d = print_of(B, A)
    check("within the last" in post(p1, "/dirt.php", do="paper", p=d), "but not about the same person every day")
    post(p1, "/dirt.php", do="give", p=d)
    check(one(f"SELECT state FROM v4_dirt WHERE id={d}") == "given", "a print can be given back")
    d, a, _ = demand("money3")
    post(p2, "/dirt.php", do="report", a=a)
    check(num(f"SELECT COUNT(*) FROM preports WHERE prREPORTED={A} AND prTEXT LIKE '%number {a} %'") == 1, "a demand can be reported")
    body = post(boss, "/staff_dirt.php", do="void", id=d)
    check(state(a) == "void" and one(f"SELECT state FROM v4_dirt WHERE id={d}") == "void", "and staff can take it away")
    check(p1.get("/staff_dirt.php")[2].find("Held by") < 0, "which players cannot")

    # ---- computer-run people write too
    rested()
    sql("DELETE FROM v4_dirt WHERE target > 0")
    sql("UPDATE v4_dirt_asks SET state='lapsed' WHERE state IN ('open','doing','wait')")
    sql(f"INSERT INTO v4_dirt (deed,ref,target,who,city,at,got,holder,npc,sharp,seed,state,stale) VALUES ('car',1,{B},'',1,1,1,0,'mags',2,5,'held',UNIX_TIMESTAMP()+400000)")
    sql("UPDATE settings SET conf_value='0' WHERE conf_name='engine_dirt_hour'")
    tick(p1)
    a = num(f"SELECT COALESCE(MAX(id),0) FROM v4_dirt_asks WHERE target={B} AND holder=0 AND state='open'")
    check(a > 0, "somebody computer-run has seen something, and writes")
    ma = money(B)
    want, s = one(f"SELECT want FROM v4_dirt_asks WHERE id={a}"), num(f"SELECT sum FROM v4_dirt_asks WHERE id={a}")
    post(p2, "/dirt.php", do="yes", a=a)
    check(state(a) == ("paid" if want == "money" else "done" if want == "blame" else "doing") and ma - money(B) == s, "and can be paid like anybody", (want, state(a)))

    # ---- a plate, a proof, a run
    sql("UPDATE v4_dirt_asks SET state='lapsed' WHERE state IN ('open','doing','wait')")
    ma = money(A)
    post(p1, "/funny.php", do="plate", hand="abel")
    check(num(f"SELECT quality FROM v4_funny WHERE userid={A}") > 60 and money(A) < ma, "a plate is cut, and paid for")
    seed = num(f"SELECT seed FROM v4_funny WHERE userid={A}")
    php = f"foreach (['helpers','Art','Bonus','Progress','Combat','mods/Payday','mods/Souls','mods/Dirt','mods/DirtAsk','mods/Funny'] as $f) require_once '{ROOT}/engine/'.$f.'.php'; "
    wrong = json.loads(subprocess.run(["php", "-r", php + f"echo json_encode(funny_wrong({seed}, 3));"], capture_output=True, text=True).stdout)
    q = num(f"SELECT quality FROM v4_funny WHERE userid={A}")
    tk = token(p1, "/funny.php")
    p1.get("/funny.php", [("do", "proof"), ("verf", tk)] + [("mark[]", x) for x in wrong])
    check(num(f"SELECT quality FROM v4_funny WHERE userid={A}") == min(97, q + 15), "a good eye makes a better plate", (q, wrong))
    check("corrected once" in p1.get("/funny.php", [("do", "proof"), ("verf", token(p1, "/funny.php")), ("mark[]", "bird")])[2], "once")
    check("That takes 12 sheets" in post(p1, "/funny.php", do="run", n=12, pace="slow"), "no paper, no notes")
    post(p1, "/funny.php", do="paper")
    check("twelve at a time" in post(p1, "/funny.php", do="run", n=5000, pace="slow"), "nor as many as somebody types")
    post(p1, "/funny.php", do="run", n=12, pace="slow")
    check(num(f"SELECT run_n FROM v4_funny WHERE userid={A}") == 12 and "ink is wet" in post(p1, "/funny.php", do="collect"), "a run takes its time")
    sql(f"UPDATE v4_funny SET run_due=UNIX_TIMESTAMP()-1 WHERE userid={A}")
    tick(p2)
    check("ink has dried" in (one(f"SELECT evTEXT FROM events WHERE evUSER={A} ORDER BY evID DESC LIMIT 1") or ""), "and says when it is dry")
    tk = token(p1, "/funny.php")
    ts = [threading.Thread(target=p1.get, args=("/funny.php", {"do": "collect", "verf": tk})) for _ in range(5)]
    [t.start() for t in ts], [t.join() for t in ts]
    if num(f"SELECT notes FROM v4_funny WHERE userid={A}") == 0:
        post(p1, "/funny.php", do="collect")
    check(num(f"SELECT notes FROM v4_funny WHERE userid={A}") == 12, "twelve notes, however often it is pressed")

    # ---- the counters
    def passing(n=3, place="grocer"):
        _, _, body = p1.get("/funny.php")
        f = [x for x in re.findall(r"<form.*?</form>", body, re.S) if f"value='{place}'" in x]
        sign = re.search(r"name='sign' value='(\w+)'", f[0]).group(1) if f else "x"
        verf = re.search(r"name='verf' value='([^']+)'", f[0]).group(1) if f else ""
        return p1.get("/funny.php", {"do": "pass", "place": place, "n": n, "sign": sign, "verf": verf})[2]

    check("Look again" in post(p1, "/funny.php", do="pass", place="grocer", n=3, sign="nonsense"), "what was seen from the door has to be what is there")
    seen = {}
    for i in range(150):
        sql(f"UPDATE v4_funny SET notes=40, passes='{{}}', notes_quality={90 if i % 2 else 5} WHERE userid={A}")
        sql("DELETE FROM v4_funny_city")
        sql(f"DELETE FROM v4_heat WHERE userid={A}")
        sql(f"UPDATE users SET jail=0, hospital=0 WHERE userid={A}")
        ma = money(A)
        body = passing()
        st = (json.loads(one(f"SELECT passes FROM v4_funny WHERE userid={A}") or "{}") or {}).get("grocer")
        left, dm, about = num(f"SELECT notes FROM v4_funny WHERE userid={A}"), money(A) - ma, num("SELECT COALESCE(SUM(about),0) FROM v4_funny_city")
        good = {1: left == 37 and dm > 0 and about == 300, 2: left == 39 and dm == 0 and about == 0, 3: left in (37, 18) and dm == 0}.get(st, False)
        seen[st] = seen.get(st, True) and good
        if set(seen) >= {1, 2, 3}:
            break
    check(set(seen) == {1, 2, 3} and all(seen.values()), "taken, handed back and caught each do what they say, and nothing more", seen)
    sql(f"UPDATE users SET jail=0 WHERE userid={A}")
    check(money(A) > 0 and "today" in p1.get("/funny.php")[2] and not re.search(r"<form[^>]*>(?:(?!</form>).)*value='grocer'", p1.get("/funny.php")[2], re.S), "one visit to a counter a day")
    sql(f"UPDATE v4_funny SET passes='{{\"a\":1,\"b\":1,\"c\":1}}' WHERE userid={A}")
    check("hands start to look guilty" in post(p1, "/funny.php", do="pass", place="stall", n=3, sign="x") or "Look again" in post(p1, "/funny.php", do="pass", place="stall", n=3, sign="x"), "three counters a day")
    text = "".join(open(os.path.join(ROOT, "engine/mods", f), encoding="latin-1").read() for f in ("Funny.php", "Dirt.php", "DirtAsk.php"))
    check(not re.search(r"mail|chat|forum|lastip|email", re.sub(r"/\*.*?\*/|//[^\n]*", "", text, flags=re.S), re.I), "nothing in it reads mail, chat, forums or addresses")

    # ---- the odd note
    sql(f"UPDATE v4_funny SET strays='[{{\"k\":4242,\"f\":1,\"v\":390,\"l\":0,\"at\":1}},{{\"k\":77,\"f\":0,\"v\":390,\"l\":0,\"at\":1}}]' WHERE userid={A}")
    wrong = json.loads(subprocess.run(["php", "-r", php + "echo json_encode(funny_wrong(4242, 2));"], capture_output=True, text=True).stdout)
    p1.get("/funny.php", [("do", "look"), ("k", 4242), ("verf", token(p1, "/funny.php"))] + [("mark[]", x) for x in wrong])
    ma = money(A)
    post(p1, "/funny.php", do="hand", k=4242)
    check(money(A) - ma == 468, "a false note handed in, by somebody who can say why, is paid for", money(A) - ma)
    ma = money(A)
    post(p1, "/funny.php", do="hand", k=77)
    post(p1, "/funny.php", do="hand", k=77)
    check(money(A) - ma == 390, "a good one is changed for another, once")

    # ---- the switch
    d, a, _ = demand("money1")
    sql(f"UPDATE v4_dirt_asks SET sent=1, due=1, seen=1 WHERE id={a}")
    sql("DELETE FROM settings WHERE conf_name='city_off'")
    sql("INSERT INTO settings (conf_name, conf_value) VALUES ('city_off', 'dirt')")
    tick(p1)
    shut = p1.get("/dirt.php")[2] + p1.get("/funny.php")[2]
    check(state(a) == "open" and "Out with the camera" not in shut and "class='tills'" not in shut and 'class="tills"' not in shut, "the owner's switch closes both pages, and stops the clock")
    sql("UPDATE settings SET conf_value='' WHERE conf_name='city_off'")
    tick(p1)
    check(state(a) != "open" and "Out with the camera" in p1.get("/dirt.php")[2], "and opens them again")

print("\n" + ("All good." if not failed else f"{failed} failed."))
sys.exit(1 if failed else 0)
