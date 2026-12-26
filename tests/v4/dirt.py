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
    for i in range(600):                  # on a day when the grocer hardly looks, 150 of them can go by with nobody caught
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

    # ---- every answer, with real logins, several at once, and both sides' money and heat
    many = []
    for i in range(3):
        x = Session(srv.base)
        x.login("player2", "playerpass2")
        many.append(x)
    p2 = many[0]

    def rush(*jobs):
        """these posts, each with its own token, all sent at the same moment"""
        ready = [(x, dict(d, verf=token(x, "/dirt.php"))) for x, d in jobs]
        gate, out = threading.Barrier(len(ready)), []

        def go(x, d):
            gate.wait()
            out.append(x.get("/dirt.php", d)[2])
        ts = [threading.Thread(target=go, args=j) for j in ready]
        [t.start() for t in ts], [t.join() for t in ts]
        bad = [b for b in out if broken(b)]
        check(not bad, "no error in a rush", bad[:1])

    def sheet():
        sql(f"UPDATE users SET energy=100, brave=50, jail=0, hospital=0, location=1, laston=UNIX_TIMESTAMP() WHERE userid IN ({A},{B})")
        return money(A), money(B)

    def clear_heat(a=0, b=0):
        sql(f"DELETE FROM v4_heat WHERE userid IN ({A},{B})")
        sql(f"INSERT INTO v4_heat (userid, points, at, file, boons) VALUES ({A},{a * 100},UNIX_TIMESTAMP(),'',''), ({B},{b * 100},UNIX_TIMESTAMP(),'','')")

    def hot(u):
        return round(num(f"SELECT points FROM v4_heat WHERE userid={u}") / 100)

    def printed():
        return num(f"SELECT COUNT(*) FROM events WHERE evUSER={B} AND evTEXT LIKE 'You are in the paper%'")

    rested()
    sql("UPDATE v4_dirt_asks SET state='lapsed' WHERE state IN ('open','doing','wait')")
    sql("DELETE FROM v4_dirt WHERE target > 0")
    d, ma, mb = print_of(B, A), *sheet()
    rush(*[(p1, dict(do="send", p=d, want="money2", line=1, hide=3))] * 3)
    if not num(f"SELECT COUNT(*) FROM v4_dirt_asks WHERE dirt={d}"):
        post(p1, "/dirt.php", do="send", p=d, want="money2", line=1, hide=3)
    check(num(f"SELECT COUNT(*) FROM v4_dirt_asks WHERE dirt={d}") == 1 and (money(A), money(B)) == (ma, mb), "one envelope, however often it is sent, and asking moves no money")

    # pay
    a = num(f"SELECT MAX(id) FROM v4_dirt_asks WHERE dirt={d}")
    s = num(f"SELECT sum FROM v4_dirt_asks WHERE id={a}")
    rush(*[(x, dict(do="yes", a=a)) for x in many])
    check(state(a) == "paid" and (money(A) - ma, mb - money(B)) == (s - -(-s // 10), s), "pay, from three logins at once: one leaves, nine tenths arrive", (state(a), money(A) - ma, mb - money(B), s))
    d, a, _ = demand("money1")
    sql(f"UPDATE users SET money=1 WHERE userid={B}")
    check("do not have that on you" in post(p2, "/dirt.php", do="yes", a=a) and state(a) == "open" and money(B) == 1, "and with an empty pocket, nothing")
    sql(f"UPDATE users SET money=1000000 WHERE userid={B}")

    # everything at once: whichever comes first, only that one
    for i in range(3):
        d, a, _ = demand("money2", hide=2)
        ma, mb = sheet()
        clear_heat()
        n, s = printed(), num(f"SELECT sum FROM v4_dirt_asks WHERE id={a}")
        rush((many[0], dict(do="yes", a=a)), (many[1], dict(do="no", a=a)), (many[2], dict(do="steal", a=a, hide=2)))
        st, moved = state(a), (money(A) - ma, mb - money(B))
        want = {"paid": ((s - -(-s // 10), s), 0, 0), "refused": ((0, 0), 1, 13), "taken": ((0, 0), 0, 0)}.get(st)
        check(want is not None and (moved, printed() - n, hot(B)) == want, f"yes, no and a window, at once: only one of them happened ({st})", (st, moved, printed() - n, hot(B)))

    # the favours
    d, a, _ = demand("blame")
    ma, mb = sheet()
    clear_heat(60, 10)
    rush(*[(x, dict(do="yes", a=a)) for x in many])
    check(state(a) == "done" and (hot(A), hot(B)) == (44, 18) and (money(A), money(B)) == (ma, mb), "the blame: once, eight on and sixteen off, and no money", (hot(A), hot(B)))
    d, a, _ = demand("noise")
    ma, mb = sheet()
    clear_heat(60, 0)
    post(p2, "/dirt.php", do="yes", a=a)
    crime = one("SELECT crimeID FROM crimes ORDER BY crimeBRAVE, crimeID LIMIT 1")
    n0 = num(f"SELECT from_n FROM v4_dirt_asks WHERE id={a}")
    c = many[1]
    for i in range(12):
        sql(f"UPDATE users SET brave=50, jail=0, hospital=0 WHERE userid={B}")
        c.form("/criminal.php", {"c": crime}, "/criminal.php")
        sql(f"UPDATE v4_chases SET state='scrape' WHERE userid={B} AND state='on'")
    done = num(f"SELECT COALESCE(SUM(amount),0) FROM v3_progress WHERE userid={B} AND stat='crimes'") - n0
    if done < 12:
        sql(f"UPDATE v4_dirt_asks SET need={max(done, 1)} WHERE id={a}")
    clear_heat(60, 0)
    sql(f"UPDATE users SET jail=0, hospital=0 WHERE userid={B}")
    ma = money(A)
    rush(*[(x, dict(do="done", a=a)) for x in many])
    check(done > 0 and state(a) == "done" and hot(A) == 46 and money(A) == ma, f"the noise: {done} crimes really done and counted, and fourteen points off, once", (done, state(a), hot(A)))
    d, a, _ = demand("carry")
    ma, _ = sheet()
    sql(f"DELETE FROM v4_funny WHERE userid={A}")
    post(p2, "/dirt.php", do="yes", a=a)
    check("not done yet" in post(p2, "/dirt.php", do="done", a=a), "a journey not made is not made")
    page = p2.get("/monorail.php")[2]
    to = re.search(r"name='to' value='(\d+)'", page)
    post(p2, "/monorail.php", to=to.group(1) if to else 2, way=(re.search(r"name='way' value='(\w+)'", page) or [0, "own"])[1])
    sql(f"UPDATE v3_travel SET arrives=UNIX_TIMESTAMP()-1 WHERE userid={B}")
    p2.get("/index.php")
    sql(f"UPDATE v4_chases SET state='scrape' WHERE userid={B} AND state='on'")
    rush(*[(x, dict(do="done", a=a)) for x in many])
    check(state(a) == "done" and num(f"SELECT paper FROM v4_funny WHERE userid={A}") == 25 and money(A) == ma, "a journey really made: 25 sheets, once", (state(a), num(f"SELECT COALESCE(MAX(paper),0) FROM v4_funny WHERE userid={A}")))

    # a truce, which holds both ways, and is not for ever
    d, a, _ = demand("truce")
    ma, mb = sheet()
    rush(*[(x, dict(do="yes", a=a)) for x in many])
    check(state(a) == "done" and (money(A), money(B)) == (ma, mb) and "given your word" in p1.get(f"/attack.php?ID={B}")[2] and "given your word" in p2.get(f"/attack.php?ID={A}")[2], "a truce holds both ways", state(a))
    sql("UPDATE v4_dirt_truces SET until=UNIX_TIMESTAMP()-1")
    check("given your word" not in p1.get(f"/attack.php?ID={B}")[2], "until it is over")

    # refuse
    d, a, _ = demand("money3")
    ma, mb = sheet()
    clear_heat()
    n = printed()
    rush(*[(x, dict(do="no", a=a)) for x in many])
    check((state(a), printed() - n, hot(B), money(A), money(B)) == ("refused", 1, 13, ma, mb), "refuse: printed once, thirteen points once, no money either way", (state(a), printed() - n, hot(B)))

    # find out who, by asking, and only then
    names = 0
    for i in range(25):
        d, a, _ = demand("money2", hide=5)
        sheet()
        for k in range(3):
            post(p2, "/dirt.php", do="ask", a=a, what="who")
        body = p2.get("/dirt.php")[2]
        mat = body[body.find("class='mat'"):body.find("Out with the camera")]
        known = num(f"SELECT known FROM v4_dirt_asks WHERE id={a}")
        names += ("player1" in mat) != (known == 2)
        if known == 2:
            break
    e0 = num(f"SELECT energy FROM users WHERE userid={B}")
    check(known == 2 and names == 0 and num(f"SELECT after FROM v4_dirt_people WHERE userid={B}") == A and e0 < 100, "who it is shows when it has been found out, and never before", (known, names))
    rush(*[(x, dict(do="report", a=a)) for x in many])
    check(num(f"SELECT COUNT(*) FROM preports WHERE prREPORTER={B} AND prREPORTED={A} AND prTEXT LIKE '%number {a} %'") == 1 and state(a) == "open", "reported once from three logins, and still to be answered")
    who = [x[0] for x in sql(f"SELECT evTEXT FROM events WHERE evUSER={A} ORDER BY evID DESC LIMIT 3")]
    check(not any("report" in x.lower() for x in who), "and whoever sent it is not told")

    # steal it back
    for i in range(12):
        d, a, _ = demand("money3", hide=5)
        ma, mb = sheet()
        rush(*[(x, dict(do="steal", a=a, hide=5)) for x in many])
        if state(a) == "taken":
            break
    check(state(a) == "taken" and one(f"SELECT state FROM v4_dirt WHERE id={d}") == "back" and (money(A), money(B)) == (ma, mb) and num(f"SELECT brave FROM users WHERE userid={B}") == 42, "stolen back: one try from three logins, paid for once", (state(a), num(f"SELECT brave FROM users WHERE userid={B}")))

    # ---- an odd note, out of a real till
    sql("DELETE FROM v4_funny")
    sql("DELETE FROM v4_funny_city")
    sql("INSERT INTO v4_funny_city (city, about, at) VALUES (1, 9000, UNIX_TIMESTAMP())")
    sql("DELETE FROM settings WHERE conf_name='engine_funny_odds'")
    sql("INSERT INTO settings (conf_name, conf_value) VALUES ('engine_funny_odds', '0')")
    stock = one("SELECT si.sitemID FROM shopitems si INNER JOIN shops s ON s.shopID=si.sitemSHOP INNER JOIN items i ON i.itmid=si.sitemITEMID WHERE s.shopLOCATION=1 AND i.itmbuyable=1 ORDER BY i.itmbuyprice LIMIT 1")
    shop = one(f"SELECT sitemSHOP FROM shopitems WHERE sitemID={stock}")

    def strays():
        return json.loads(one(f"SELECT strays FROM v4_funny WHERE userid={A}") or "[]")

    def shopping(odds=100, fresh_day=True):
        """buy something, then let the hour come round; what it cost beyond the price of it"""
        sheet()
        sql(f"UPDATE settings SET conf_value='{odds}' WHERE conf_name='engine_funny_odds'")
        if fresh_day:
            sql("UPDATE v4_funny SET stray_day='2000-01-01'")
        n = num(f"SELECT COUNT(*) FROM itembuylogs WHERE ibUSER={A}")
        p1.form(f"/itembuy.php?ID={stock}", {"qty": 1}, f"/shops.php?shop={shop}")
        if num(f"SELECT COUNT(*) FROM itembuylogs WHERE ibUSER={A}") != n + 1:
            check(False, "something is bought")
        m = money(A)
        sql("UPDATE settings SET conf_value='0' WHERE conf_name='engine_dirt_hour'")
        tick(p3)
        return m - money(A)

    sql("DELETE FROM itembuylogs")
    check(shopping(0) == 0 and strays() == [], "shopping by itself does nothing to anybody")
    cost = shopping()
    check(len(strays()) == 1 and cost == strays()[0]["v"] > 0, "an odd note comes with the change, in place of a real one", (cost, strays()))
    check("odd-looking note" in (one(f"SELECT evTEXT FROM events WHERE evUSER={A} ORDER BY evID DESC LIMIT 1") or "") and "In your change" in p1.get("/funny.php?at=change")[2], "it is said, and it is there to be looked at")
    check(shopping(fresh_day=False) == 0 and len(strays()) == 1, "one a day")
    shopping(), shopping()
    check(len(strays()) == 3 and shopping() == 0 and len(strays()) == 3, "three at once, and never a fourth", strays())
    sql(f"UPDATE v4_funny SET strays='[]' WHERE userid={A}")
    sql(f"UPDATE users SET level=5 WHERE userid={A}")
    check(shopping() == 0 and strays() == [], "none for a beginner")
    sql(f"UPDATE users SET level=20 WHERE userid={A}")
    sql("DELETE FROM settings WHERE conf_name='engine_funny_odds'")

    # ---- the health page
    d, a, _ = demand("money1")
    sql("UPDATE settings SET conf_value=UNIX_TIMESTAMP()+600 WHERE conf_name='engine_dirt_due'")
    health = lambda: re.sub(r"<[^>]+>", " ", boss.get("/staff_health.php")[2])
    check("open, and settled when they are due" in health(), "the health page says that demands are being settled")
    sql(f"UPDATE v4_dirt_asks SET due=UNIX_TIMESTAMP()-20000 WHERE id={a}")
    check("clock has stood still" in health(), "and says so when they are not")
    sql(f"UPDATE v4_dirt_asks SET due=UNIX_TIMESTAMP()+20000 WHERE id={a}")
    sql("UPDATE settings SET conf_value=UNIX_TIMESTAMP()-20000 WHERE conf_name='engine_dirt_due'")
    check("clock has stood still" in health(), "or when its clock has stopped")
    sql("UPDATE users SET laston=UNIX_TIMESTAMP()-20000 WHERE user_level=1")
    check("clock has stood still" not in health(), "but not because nobody has been playing")
    sheet()
    sql(f"UPDATE users SET laston=UNIX_TIMESTAMP() WHERE userid={C}")

    # ---- somebody's account is deleted, at every stage and on either side: nobody pays, the print goes, and the clock runs on for the others
    X, Y = 9901, 9902
    sql(f"UPDATE settings SET conf_value=FLOOR(UNIX_TIMESTAMP()/3600) WHERE conf_name='engine_dirt_hour'")

    def somebody(u):
        sql(f"DELETE FROM users WHERE userid={u}")
        sql(f"SET SESSION sql_mode=''; INSERT INTO users (userid, username, login_name, level, user_level, money, maxenergy, energy, maxbrave, brave, location, laston, email, display_pic, signedup) VALUES ({u}, 'Gone{u}', 'gone{u}', 20, 1, 50000, 100, 100, 50, 50, 1, UNIX_TIMESTAMP(), 'none{u}@example.invalid', '', 1)")

    def ask_row(d, holder, target, **k):
        f = dict(dict(dirt=d, holder=holder, target=target, npc="''", want="'money'", step=1, sum=500, line=0, hide=1, clues=1, state="'open'", sent=1, seen=1, due=2), **k)
        sql(f"INSERT INTO v4_dirt_asks ({', '.join('`' + x + '`' for x in f)}) VALUES ({', '.join(str(v) for v in f.values())})")
        return num("SELECT MAX(id) FROM v4_dirt_asks")

    def faults():
        return num("SELECT COALESCE(SUM(times),0) FROM v4_faults WHERE what LIKE 'The darkroom%'")

    def clean():
        rested()
        sql("DELETE FROM v4_dirt_asks")
        sql("DELETE FROM v4_dirt WHERE target > 0 OR deed = 'folk'")
        sql(f"UPDATE users SET laston=UNIX_TIMESTAMP(), jail=0, hospital=0 WHERE userid IN ({A},{B},{C})")

    def clock():
        """the clock, on somebody's page: the page is whole, and nobody has a line about money"""
        sql("UPDATE settings SET conf_value='0' WHERE conf_name='engine_dirt_due'")
        c, _, body = p1.get("/index.php")
        return c == 200 and not broken(body) and "lights went out" not in body
    stages = {"open": ("out", dict(due=1)), "open, not due": ("out", dict(due="UNIX_TIMESTAMP()+90000")), "a favour under way": ("out", dict(state="'doing'", want="'noise'", need=12, due=1)), "held": ("held", None), "on the counter": ("sale", None), "in the paper": ("paper", None)}
    f0, wrong = faults(), []
    for stage, (st, k) in stages.items():
        for side in ("target", "holder"):
            clean()
            somebody(X)
            t, o = (X, A) if side == "target" else (B, X)
            d = print_of(t, o, state=st, price=700 if st == "sale" else 0)
            a = ask_row(d, o, t, **k) if k else 0
            after = ask_row(print_of(C, B, state="out"), B, C)              # somebody else's, due after it
            m = [money(u) for u in (A, B, C)]
            sql(f"DELETE FROM users WHERE userid={X}")
            held = [s.get("/dirt.php")[2] for s in (p1, p2)]
            fine = clock()
            got = (fine, not any(broken(x) or "lights went out" in x for x in held), one(f"SELECT state FROM v4_dirt WHERE id={d}"), state(a) if a else None, state(after), [money(u) for u in (A, B, C)] == m)
            if got != (True, True, "paper" if st == "paper" else "void", "void" if a else None, "refused", True):
                wrong.append((stage, side, got))
    check(not wrong and faults() == f0, "either one deleted, at every stage: the page is whole, the print goes, nobody pays, and the next demand is settled", (wrong, faults() - f0))
    # a character who is thinking, about somebody who has gone; a resident who has gone; one that a character holds
    clean()
    d = [print_of(0, X, deed="soul", who="con", state="out"), print_of(0, A, deed="folk", who="r9902", state="out"), print_of(X, 0)]
    a = [ask_row(d[0], X, 0, state="'wait'"), ask_row(d[1], A, 0, state="'wait'")]
    m = money(A)
    fine = clock()
    check(fine and [state(x) for x in a] == ["void"] * 2 and num(f"SELECT COUNT(*) FROM v4_dirt WHERE id IN ({d[0]},{d[1]},{d[2]}) AND state='void'") == 3 and money(A) == m, "and with a character or a resident on the other side", [state(x) for x in a])
    # answered before the clock comes round
    wrong = []
    for do in ("yes", "no", "ask", "steal", "square", "report"):
        clean()
        d = print_of(B, X, state="out")
        a, m = ask_row(d, X, B, due="UNIX_TIMESTAMP()+90000"), money(B)
        body = post(p2, "/dirt.php", do=do, a=a, what="who", hide=1)
        if "left town" not in body or state(a) != "void" or money(B) != m or one(f"SELECT state FROM v4_dirt WHERE id={d}") != "void":
            wrong.append((do, state(a), said(body)))
    clean()
    d = print_of(X, C, state="sale", price=700)
    m = money(A)
    body = p1.get("/dirt.php")[2]
    post(p1, "/dirt.php", do="counter", p=d)
    check(not wrong and money(A) == m and num(f"SELECT holder FROM v4_dirt WHERE id={d}") == C, "an answer to somebody who has gone costs nothing and ends it, and a picture of them is not sold", wrong)
    # deleted by staff, on the page they do it on
    clean()
    somebody(Y)
    a = ask_row(print_of(Y, A, state="out"), A, Y, due=1)
    tok = lambda body: (re.findall(r"name='verf' value='([^']+)'", body) or ["x"])[-1]
    body = boss.get(f"/staff_users.php?action=deluser&XID={Y}")[2]
    body = boss.get("/staff_users.php?action=deluser&step=2", {"user": Y, "verf": tok(body)})[2]
    boss.get("/staff_users.php?action=deluser&step=3", {"userid": Y, "yesorno": "Yes", "verf": tok(body)})
    check(num(f"SELECT COUNT(*) FROM users WHERE userid={Y}") == 0 and clock() and state(a) == "void", "deleted on the staff page, and the city goes on", state(a))
    # a row that is simply broken: contained, written down, put off, and the rest goes on
    clean()
    f0 = faults()
    bad = ask_row(99999999, A, 0, state="'wait'", due=1)
    good = ask_row(print_of(C, B, state="out"), B, C)
    sql(f"REPLACE INTO v4_funny (userid,hand,quality,cut_at,city,run_n,run_at,run_due,told) VALUES ({X},'abel',70,1,1,9,1,2,0), ({A},'abel',70,1,1,9,1,2,0)")
    e = num(f"SELECT COUNT(*) FROM events WHERE evUSER={A} AND evTEXT LIKE 'The ink has dried%'")
    fine = clock()
    check(fine and state(good) == "refused" and state(bad) == "wait" and num(f"SELECT due > UNIX_TIMESTAMP()+3000 FROM v4_dirt_asks WHERE id={bad}") == 1 and faults() == f0 + 1, "one bad row takes no page down and holds nobody else up: it is written down for staff and put off for an hour", (fine, state(good), state(bad), faults() - f0))
    check(num(f"SELECT COUNT(*) FROM events WHERE evUSER={A} AND evTEXT LIKE 'The ink has dried%'") == e + 1 and num(f"SELECT COUNT(*) FROM events WHERE evUSER={X} AND evTEXT LIKE 'The ink%'") == 0 and num("SELECT COUNT(*) FROM v4_funny WHERE told=0") == 0, "funny.php's clock too: the ink of somebody who has gone dries unremarked, and the next is told")
    check(num("SELECT conf_value > UNIX_TIMESTAMP() FROM settings WHERE conf_name='engine_dirt_due'"), "and the clock is set for the next thing")
    # the odd note: one shopper's row is broken, the other still gets theirs
    sql("DELETE FROM itembuylogs")
    sql(f"INSERT INTO itembuylogs (ibUSER, ibITEM, ibTOTALPRICE, ibQTY, ibTIME, ibCONTENT) VALUES ({A},1,1,1,UNIX_TIMESTAMP(),''), ({B},1,1,1,UNIX_TIMESTAMP(),''), ({X},1,1,1,UNIX_TIMESTAMP(),'')")
    sql(f"REPLACE INTO v4_funny (userid,hand,strays,stray_day) VALUES ({A},'','5','2000-01-01'), ({B},'','[]','2000-01-01')")
    sql("REPLACE INTO v4_funny_city (city,about,at) VALUES (1,9000,UNIX_TIMESTAMP())")
    sql("INSERT INTO settings (conf_name, conf_value) VALUES ('engine_funny_odds', '100')")
    sql("UPDATE settings SET conf_value='1' WHERE conf_name='engine_dirt_hour'")
    f0 = faults()
    fine = clock()
    check(fine and num(f"SELECT JSON_LENGTH(strays) FROM v4_funny WHERE userid={B}") == 1 and faults() == f0 + 1, "a shopper whose row is broken does not keep the next from their change", (fine, one(f"SELECT strays FROM v4_funny WHERE userid={B}"), faults() - f0))
    sql("DELETE FROM v4_faults WHERE what LIKE 'The darkroom%dirt_npc(): Argument%' OR what LIKE 'The darkroom%count(): Argument%'")      # the two made here on purpose; tests/run.py looks for any other
    sql("DELETE FROM settings WHERE conf_name='engine_funny_odds'")
    sql("DELETE FROM v4_funny")
    clean()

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

# ---- every deed of a player, done and looked for
out = subprocess.run(["php", os.path.join(ROOT, "tests/v4/dirt_deeds.php"), str(B), str(A), str(C)], capture_output=True, text=True)
print(out.stdout.rstrip())
check(out.returncode == 0 and out.stdout.count("ok  ") == 18, "all thirteen deeds can be seen, by the right people, and a truce reaches as far as it should", (out.stdout + out.stderr)[-400:])

print("\n" + ("All good." if not failed else f"{failed} failed."))
sys.exit(1 if failed else 0)
