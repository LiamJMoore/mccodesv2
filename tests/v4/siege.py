#!/usr/bin/env python3
"""Nights over a precinct: calling one, the stake, signing on, orders, ground, preparations, scouting, the rounds, the end of it,
the limits, and the mob coming back, end to end over HTTP.

    python3 tests/v4/siege.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Lanterns and player2 is a member; player3 leads the Ninth Street.
Time is moved by moving the moments in the tables. Who wins is chance, so the test checks what is true whichever way it falls.
"""
import json
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = ("Critical Error", "Fatal error", "<b>Warning</b>", "<b>Notice</b>", "<b>Deprecated</b>", "QUERY ERROR", "Uncaught ", "Something broke")
A, B, R = 1, 2, 3
P1, P2, P3 = 2, 3, 4
OURS, CREW, FOLK = [9011, 9012, 9013], [9001, 9002, 9003, 9004], [9021, 9022, 9023]
POOL = {}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body))[-300:]


def login(srv, who, n=0):
    if (who, n) not in POOL:
        s = POOL[who, n] = Session(srv.base)
        s.login(who, "adminpass1" if who == "admin" else who.replace("player", "playerpass"))
    return POOL[who, n]


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; while (ob_get_level()) ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def token(s):
    # any form of the page has it: the call form, or one on the night they are in
    for page in ("/siege.php?ground=10", "/siege.php"):
        m = re.search(r"<form action='siege.php' method='post'.*?name='verf' value='([^']+)'", s.get(page)[2], re.S)
        if m:
            return m.group(1)
    return "x"


def do(srv, who, what, /, **data):
    s = login(srv, who)
    code, _, body = s.get("/siege.php", dict(data, do=what, verf=token(s)))
    if code != 200 or [b for b in BAD if b in body]:
        check(False, f"siege.php answers {what} {data}", (code, [b for b in BAD if b in body], said(body)))
    return body


def direct(code):
    """an order by somebody made for the test, who has no login: what the page would have called"""
    out = php("echo json_encode(" + code + ");")
    if not out or out[0] not in "[{\"":
        check(False, f"{code} runs", out)
    return out


def at_once(srv, jobs):
    ready = [(login(srv, w, n), dict(d)) for n, (w, d) in enumerate(jobs)]
    for s, d in ready:
        d["verf"] = token(s)
    gate, out = threading.Barrier(len(ready)), []

    def go(s, d):
        gate.wait()
        code, _, body = s.get("/siege.php", d)
        out.append(body if code == 200 else f"{code}")
    threads = [threading.Thread(target=go, args=a) for a in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def clear():
    for t in ("v4_sieges", "v4_siege_men", "v4_siege_log", "v4_siege_looks", "v4_siege_marks", "v4_precincts", "v4_pacts", "gangwars", "v4_wars", "v4_war_hits", "v3_turf", "events", "v4_look_marks"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_siege_due'")
    sql("UPDATE users SET hospital = 0, jail = 0, energy = maxenergy, brave = maxbrave, laston = UNIX_TIMESTAMP() WHERE userid <= 4 OR userid >= 9000")
    sql("UPDATE gangs SET gangMONEY = 400000, gangRESPECT = 100")


def reset():
    for t in ("gangs", "gangevents", "v4_resident_gangs", "v4_blocks"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM users WHERE userid BETWEEN 9000 AND 9100")
    sql("UPDATE users SET gang = 0, money = 100000, energy = 1000, maxenergy = 1000, brave = 100, maxbrave = 100, level = 20, exp = 0, location = 1, signedup = UNIX_TIMESTAMP() - 90 * 86400 WHERE userid <= 4")
    # addresses of their own, or the city takes them for one person
    sql("UPDATE users SET lastip = CONCAT('10.9.', userid, '.1'), lastip_login = CONCAT('10.9.', userid, '.1'), lastip_signup = CONCAT('10.9.', userid, '.1') WHERE userid <= 4")
    for ids, gang, kind, tag in ((CREW, B, 1, "Crew"), (OURS, A, 1, "Ours"), (FOLK, R, 0, "Folk")):
        for i, u in enumerate(ids):
            name = f"{tag}{i}" + (" (resident)" if kind == 0 else "")
            sql(f"SET SESSION sql_mode = ''; INSERT INTO users (userid, username, login_name, level, user_level, gang, money, energy, maxenergy, brave, maxbrave, hp, maxhp, location, laston, email, display_pic, signedup) VALUES ({u}, '{name}', 'test{u}', {18 + i}, {kind}, {gang}, 5000, 100, 100, 50, 50, 100, 100, 1, UNIX_TIMESTAMP(), 'none{u}@example.invalid', '', 1)")
    for gid, name, boss in ((A, "Lanterns", P1), (B, "Ninth Street", P3), (R, "Test Clerks (residents)", FOLK[0])):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangPREF, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', '', 'Words', 100, {boss}, 0, 20, 400000, 100, '')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, feud) VALUES ({R}, 'eels', 1, 1, 2000000000)")
    sql(f"UPDATE users SET gang = {A} WHERE userid = {P2}")
    sql("UPDATE settings SET conf_value = '2000000000' WHERE conf_name IN ('engine_spies_due', 'engine_pacts_due')")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    clear()


def vault(g):
    return num(f"SELECT gangMONEY FROM gangs WHERE gangID = {g}")


def last():
    return num("SELECT COALESCE(MAX(id), 0) FROM v4_sieges")


def state(n):
    return one(f"SELECT state FROM v4_sieges WHERE id = {n}")


def night(n):
    return json.loads(one(f"SELECT night FROM v4_sieges WHERE id = {n}").replace("\\\\", "\\"))


def due(n):
    """the next step of a night is now, and the round after it is not"""
    sql(f"UPDATE v4_sieges SET next_at = UNIX_TIMESTAMP(), starts = IF(state = 'called', UNIX_TIMESTAMP(), starts) WHERE id = {n}")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_siege_due'")


def play(srv, n, times=9):
    for _ in range(times):
        if state(n) not in ("called", "on"):
            break
        due(n)
        login(srv, "player1").get("/index.php")


def call(srv, **more):
    return do(srv, "player1", "call", **dict(dict(ground=11, foe=B, day=2, hour=20, pace="hour", reason="ground", stake=0), **more))


PLACES = []


def calling(srv):
    s = login(srv, "player1")
    code, _, body = s.get("/siege.php", dict(do="call", ground=11, foe=B, day=2, hour=20, pace="hour", reason="ground", stake=0))
    check(last() == 0, "a call without the page's token is not made")
    for what, more in (("a precinct that is not there", dict(ground=9999)), ("a day too soon", dict(day=0)), ("a day too far", dict(day=30)), ("an hour that is not one", dict(hour=77)), ("a reason of their own", dict(reason="<b>x")),
                       ("more than a quarter of the vault", dict(stake=100001)), ("your own gang", dict(foe=A)), ("a gang that is not there", dict(foe=777)), ("money against a mob", dict(foe=0, stake=500))):
        call(srv, **more)
        check(last() == 0 and vault(A) == 400000, f"refused: {what}")
    do(srv, "player2", "call", ground=11, foe=B, day=2, hour=20, pace="hour", reason="ground", stake=0)
    check(last() == 0, "somebody without the right to declare war cannot call one")
    sql(f"SET SESSION sql_mode = ''; INSERT INTO v4_pacts (a, b, state, terms) VALUES ({A}, {B}, 'on', '{{\"war\":1}}')")
    has = num("SELECT COUNT(*) FROM v4_pacts")
    body = call(srv)
    check(has == 1 and last() == 0 and "treaty" in said(body), "a treaty against war covers it", said(body))
    sql("DELETE FROM v4_pacts")
    sql(f"UPDATE users SET level = 4 WHERE gang = {B}")
    call(srv)
    check(last() == 0, "a gang of newcomers cannot be called out at all")
    sql(f"UPDATE users SET level = 18 WHERE gang = {B}")
    sql(f"UPDATE users SET gang = 0 WHERE userid IN ({', '.join(map(str, CREW[1:]))})")
    sql(f"UPDATE users SET level = 90 WHERE userid = {P1}")
    body = call(srv)
    check(last() == 0 and "nearer" in said(body), "nor one whose best is nowhere near yours", said(body))
    sql(f"UPDATE users SET level = 20 WHERE userid = {P1}")
    sql(f"UPDATE users SET laston = 1 WHERE userid = {CREW[0]}")
    call(srv)
    check(last() == 0, "nor one with nobody about")
    sql(f"UPDATE users SET gang = {B}, laston = UNIX_TIMESTAMP() WHERE userid IN ({', '.join(map(str, CREW))})")
    out = at_once(srv, [("player1", dict(do="call", ground=11, foe=B, day=2, hour=20, pace="hour", reason="ground", stake=50000))] * 4)
    check(num("SELECT COUNT(*) FROM v4_sieges") == 1 and vault(A) == 350000, "called once from four logins at the same moment, and the stake left the vault once", (num("SELECT COUNT(*) FROM v4_sieges"), vault(A), [said(b) for b in out]))
    check(num(f"SELECT COUNT(*) FROM events WHERE evUSER IN ({P3}, {P2}) AND evTEXT LIKE '%siege.php%'") == 2, "both gangs are told")
    call(srv, ground=10)
    check(last() == num("SELECT MIN(id) FROM v4_sieges"), "one night at a time")


def preparing(srv):
    n = last()
    out = at_once(srv, [("player3", dict(do="meet", night=n))] * 3)
    check(vault(B) == 350000 and num("SELECT met FROM v4_sieges") == 1, "the stake is met once", (vault(B), [said(b) for b in out]))
    do(srv, "player1", "meet", night=n)
    check(vault(A) == 350000, "and not by the side that put it up")
    do(srv, "admin", "sign", night=n)
    check(num("SELECT COUNT(*) FROM v4_siege_men") == 0, "a stranger cannot sign on")
    at_once(srv, [("player1", dict(do="sign", night=n, stance="push"))] * 3)
    check(num("SELECT COUNT(*) FROM v4_siege_men") == 1 and num(f"SELECT energy FROM users WHERE userid = {P1}") == 800, "signing on costs a fifth of the bar, once")
    do(srv, "player2", "sign", night=n, post="nowhere", stance="fly", fall="up")
    check(one(f"SELECT CONCAT(stance, fall, quiet) FROM v4_siege_men WHERE userid = {P2}") == "holdbackhelp" and one(f"SELECT post FROM v4_siege_men WHERE userid = {P2}") in PLACES, "orders nobody has heard of become sensible ones")
    do(srv, "player3", "sign", night=n, post=PLACES[4], stance="hold")
    for u in OURS + CREW:
        direct(f"siege_sign({u}, {n}, ['stance' => 'hold'])")
    check(num("SELECT COUNT(*) FROM v4_siege_men") == 10, "ten people are down for it")
    do(srv, "player1", "name", night=n, g0=PLACES[0], g1=PLACES[0], g2=PLACES[1])
    check(one("SELECT a_plan FROM v4_sieges") == "{}", "three places means three different ones")
    do(srv, "player2", "name", night=n, g0=PLACES[0], g1=PLACES[1], g2=PLACES[2])
    check(one("SELECT a_plan FROM v4_sieges") == "{}", "a member does not choose the ground")
    do(srv, "player1", "name", night=n, g0=PLACES[0], g1=PLACES[1], g2=PLACES[3])
    check(PLACES[3] in one("SELECT a_plan FROM v4_sieges"), "whoever leads does")
    s = login(srv, "player3").get("/siege.php")[2]
    check("Named by" not in s and "How many have signed on is theirs to know" in s, "the other side is told neither the ground nor the numbers")
    check("data-until" in s, "both see the clock")
    was = vault(A)
    at_once(srv, [("player1", dict(do="prep", night=n, kind="block", at=PLACES[3]))] * 3)
    spent = was - vault(A)
    check(spent > 0 and one("SELECT a_plan FROM v4_sieges").count("block") == 1, "a barricade is paid for once", spent)
    do(srv, "player1", "prep", night=n, kind="hide")
    do(srv, "player1", "prep", night=n, kind="eyes")
    check(was - vault(A) == 2 * spent and "eyes" not in one("SELECT a_plan FROM v4_sieges"), "two preparations for the side that called it, and no third")
    at_once(srv, [("player3", dict(do="look", night=n, at=PLACES[3]))] * 4)
    check(num("SELECT COUNT(*) FROM v4_siege_looks") == 2 and num(f"SELECT looks FROM v4_siege_men WHERE userid = {P3}") == 2, "somebody can go and look twice, not four times")
    seen = one("SELECT text FROM v4_siege_looks LIMIT 1")
    check("wall of crates" in seen, "and sees the wall", seen)
    check("wall of crates" not in login(srv, "player1").get("/siege.php")[2], "what they saw is not shown to the side they were looking at")
    do(srv, "player1", "orders", night=n, who=P3, post=PLACES[0])
    check(one(f"SELECT post FROM v4_siege_men WHERE userid = {P3}") == PLACES[4], "nobody gives orders to the other side")
    do(srv, "player2", "orders", night=n, who=P1, post=PLACES[5])
    check(one(f"SELECT post FROM v4_siege_men WHERE userid = {P1}") != PLACES[5], "nor a member to the president")
    do(srv, "player1", "all", night=n, **{f"post[{P2}]": PLACES[3], f"way[{P2}]": "wait", f"post[{P3}]": PLACES[0]})
    check(one(f"SELECT CONCAT(post, stance) FROM v4_siege_men WHERE userid = {P2}") == PLACES[3] + "wait" and one(f"SELECT post FROM v4_siege_men WHERE userid = {P3}") == PLACES[4], "whoever leads places their own people in one go, and only those")
    do(srv, "player1", "brave", night=n, what="stand")
    do(srv, "player2", "leave", night=n)
    check(num(f"SELECT COUNT(*) FROM v4_siege_men WHERE userid = {P2}") == 0 and num(f"SELECT brave FROM users WHERE userid = {P1}") == 100, "a name can come off the list, and nobody is brave before it begins")
    sql(f"UPDATE users SET energy = 5 WHERE userid = {P2}")
    do(srv, "player2", "sign", night=n)
    check(num(f"SELECT COUNT(*) FROM v4_siege_men WHERE userid = {P2}") == 0, "somebody with no energy stays at home")
    sql(f"UPDATE users SET energy = 1000 WHERE userid = {P2}")
    do(srv, "player2", "sign", night=n, post=PLACES[3])
    do(srv, "player1", "auto", night=n)
    check(num(f"SELECT COUNT(*) FROM v4_siege_men WHERE side = 'a' AND post IN ('{PLACES[0]}', '{PLACES[1]}', '{PLACES[3]}')") >= 4, "or somebody who knows how places them round the ground that was named")
    pages(srv, "before", n)


def fighting(srv):
    n = last()
    sql(f"UPDATE users SET hospital = 30 WHERE userid = {OURS[2]}")
    sql(f"INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES ({A}, {B}, UNIX_TIMESTAMP())")
    due(n)
    at_once(srv, [("player1", dict(do="nothing")), ("player2", dict(do="nothing")), ("player3", dict(do="nothing"))])
    s = night(n)
    check(state(n) == "on" and s["round"] == 0 and num(f"SELECT COUNT(*) FROM v4_siege_log WHERE siege = {n} AND kind = 'open'") == 1, "it begins once, whoever's page was first", (state(n), s["round"]))
    check(str(OURS[2]) not in s["men"] and num(f"SELECT COUNT(*) FROM v4_siege_log WHERE siege = {n} AND kind = 'missing'") == 1, "somebody in hospital is missed, and said to be")
    do(srv, "player1", "name", night=n, g0=PLACES[5], g1=PLACES[6], g2=PLACES[7])
    do(srv, "player1", "prep", night=n, kind="law", at=PLACES[5])
    do(srv, "admin", "brave", night=n, what="stand")
    check(PLACES[5] not in json.dumps(night(n)["a"]), "it is too late to choose other ground")
    at_once(srv, [("player1", dict(do="brave", night=n, what="stand"))] * 3)
    check(num(f"SELECT brave FROM users WHERE userid = {P1}") == 85 and night(n)["men"][str(P1)]["act"] == "stand", "one brave thing, paid for once", num(f"SELECT brave FROM users WHERE userid = {P1}"))
    do(srv, "player1", "orders", night=n, who=P2, post=PLACES[9], stance="push")
    check(night(n)["men"][str(P2)]["post"] == PLACES[9], "people can be moved between rounds")
    due(n)
    at_once(srv, [("player1", dict(do="nothing")), ("player2", dict(do="nothing")), ("player3", dict(do="nothing"))])
    check(night(n)["round"] == 1, "a round is played once")
    s = night(n)
    s["men"][str(P2)].update(out="hurt", wounds=2)
    s["men"][str(P1)].update(out="", idle=0)
    sql("UPDATE v4_sieges SET night = '" + json.dumps(s).replace("\\", "\\\\").replace("'", "\\'") + f"' WHERE id = {n}")
    do(srv, "player3", "drag", night=n, who=P2)
    check(night(n)["men"][str(P2)]["out"] == "hurt", "the other side does not drag your friends about")
    body = login(srv, "player1").get("/siege.php")[2]
    check("Drag player2 out" in body, "a friend who is down can be seen to be")
    at_once(srv, [("player1", dict(do="drag", night=n, who=P2))] * 2)
    s = night(n)
    check(s["men"][str(P2)]["out"] == "dragged" and s["men"][str(P1)]["idle"] == 1 and num(f"SELECT COUNT(*) FROM v4_siege_log WHERE siege = {n} AND kind = 'drag'") == 1, "and is dragged out once, for a round of your own")
    do(srv, "player2", "orders", night=n, who=P2, post=PLACES[0])
    check(night(n)["men"][str(P2)]["out"] == "dragged", "somebody carried off has no more orders")
    pages(srv, "during it", n)
    pot, before = 100000, vault(A) + vault(B)
    exp = num(f"SELECT exp FROM users WHERE userid = {P1}")
    play(srv, n, 9)
    check(state(n) == "over" and num(f"SELECT COUNT(*) FROM v4_siege_log WHERE siege = {n} AND kind = 'end'") == 1, "and it ends", state(n))
    won = one(f"SELECT winner FROM v4_sieges WHERE id = {n}")
    winner, loser = (A, B) if won == "a" else (B, A)
    check(vault(A) + vault(B) == before + pot * 9 // 10, "the stakes come back to one vault, less a tenth", (vault(A) + vault(B) - before))
    check(num(f"SELECT hospital FROM users WHERE userid = {P2}") == 8, "a friend dragged out has eight minutes in hospital", num(f"SELECT hospital FROM users WHERE userid = {P2}"))
    check(num(f"SELECT MAX(hospital) FROM users WHERE userid <> {OURS[2]} AND (userid <= 4 OR userid >= 9000)") <= 20, "and nobody more than twenty")
    check(num(f"SELECT exp FROM users WHERE userid = {P1}") > exp and num(f"SELECT money FROM users WHERE userid = {P1}") == 100000, "whoever stood learned from it, and two gangs of players are paid nothing by the city")
    check(num(f"SELECT gang FROM v4_precincts WHERE id = 11") == winner, "the flag is the winner's")
    check(num(f"SELECT {'a' if winner == A else 'b'}_score FROM v4_wars") == 10 and num(f"SELECT gangRESPECT FROM gangs WHERE gangID = {loser}") == 95, "it is a turning point in the war")
    check(num(f"SELECT points FROM v3_turf WHERE gang = {winner} AND city = 1") >= 15, "and tells in the territory")
    story = login(srv, "admin").get(f"/siege.php?night={n}")[2]
    check("Who stood" in story and "class='strip'" in story and "player1" in story, "anybody can read the story, place by place")
    pages(srv, "afterwards", n)
    logs = num("SELECT COUNT(*) FROM v4_siege_log")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_siege_due'")
    login(srv, "player1").get("/index.php")
    check(num("SELECT COUNT(*) FROM v4_siege_log") == logs, "a night that is over is over")
    call(srv, ground=10)
    check(last() == n, "the same gang does not call another the same day")


def mobs(srv):
    clear()
    body = call(srv, foe=0)
    n = last()
    check(state(n) == "called", "two people can call out a mob", said(body))
    for who in ("player1", "player2"):
        do(srv, who, "sign", night=n)
    due(n)
    login(srv, "player1").get("/index.php")
    s = night(n)
    check(len([m for m in s["men"].values() if m["side"] == "b"]) == 2, "and the mob brings two")
    cash = num(f"SELECT money FROM users WHERE userid = {P1}")
    play(srv, n)
    won = one(f"SELECT winner FROM v4_sieges WHERE id = {n}")
    got = num(f"SELECT money FROM users WHERE userid = {P1}") - cash
    want = json.loads(php("echo json_encode([siege_purse(20, true)['money'], siege_purse(20, false)['money']]);"))
    check(got == want[0 if won == "a" else 1], "the city pays each of them by their own level, once", (got, want, won))
    check(num(f"SELECT gang FROM v4_precincts WHERE id = 11") == (A if won == "a" else 0), "the precinct has the flag it should")
    # the mob comes back for it
    clear()
    sql(f"INSERT INTO v4_precincts (id, gang, name, since, siege, back_at) VALUES (11, {A}, 'Lanterns', 1, 0, 1)")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_siege_due'")
    at_once(srv, [("player1", dict(do="nothing")), ("player2", dict(do="nothing")), ("player3", dict(do="nothing"))])
    n = last()
    check(num("SELECT COUNT(*) FROM v4_sieges") == 1 and num("SELECT a FROM v4_sieges") == 0 and num("SELECT starts - UNIX_TIMESTAMP() FROM v4_sieges") >= 86300, "a mob comes back for what it lost, and says so a day before")
    check("coming for your gang" in (one(f"SELECT GROUP_CONCAT(evTEXT) FROM events WHERE evUSER = {P2}") or ""), "and everybody is told")
    money = vault(A)
    play(srv, n)
    check(one(f"SELECT CONCAT(winner, how) FROM v4_sieges WHERE id = {n}") == "awalk" and num("SELECT gang FROM v4_precincts WHERE id = 11") == 0 and vault(A) == money and num(f"SELECT hospital FROM users WHERE userid = {P1}") == 0,
          "if nobody turns up the flag goes back, and that is all")


def others(srv):
    clear()
    body = call(srv, foe=R, ground=10)
    n = last()
    check(num(f"SELECT b FROM v4_sieges WHERE id = {n}") == R and one("SELECT temper FROM v4_sieges") == "sly", "a gang of residents can be called out, and fights as its charter would", said(body))
    page = login(srv, "player1").get("/siege.php")[2]
    check("You will not see them until you are among them" in page, "and the page says what is known of them")
    for u in OURS:
        direct(f"siege_sign({u}, {n}, [])")
    due(n)
    login(srv, "player1").get("/index.php")
    check(all(str(u) in night(n)["men"] for u in FOLK), "their own people stand in it")
    play(srv, n)
    check(state(n) == "over", "to the end")
    # a gang closes in the middle of one
    clear()
    call(srv, stake=50000)
    do(srv, "player3", "meet", night=last())
    was = vault(A)
    out = php(f"global $db; $db->transaction(function () use ($db) {{ $g = $db->row('SELECT * FROM gangs WHERE gangID = {B} FOR UPDATE'); echo siege_fold({B}); }});")
    check(out == "50000" and vault(A) == was + 50000 and state(last()) == "off", "a gang that closes has its stake back, and so has the other", (out, vault(A), state(last())))
    # shut by the staff
    s = login(srv, "admin").get("/siege.php")
    check(s[0] == 200, "the page opens for somebody with no gang")
    body = php("print_r(array_keys(MCC_CITY_FEATURES));")
    check("siege" in body, "and is on the staff's switchboard")


def told(user):
    return one(f"SELECT GROUP_CONCAT(evTEXT SEPARATOR ' / ') FROM events WHERE evUSER = {user}") or ""


def fair(srv):
    """what must not be done to the other side, or to your own"""
    # somebody who is out of the gang is out of its plans
    clear()
    call(srv)
    n = last()
    do(srv, "player2", "sign", night=n)
    direct(f"siege_sign({OURS[0]}, {n}, [])")
    do(srv, "player1", "name", night=n, g0=PLACES[0], g1=PLACES[1], g2=PLACES[2])
    page = login(srv, "player2").get(f"/siege.php?night={n}")[2]
    check("Keep it to yourself" in page and "Who is standing" in page, "a member reads the plan")
    direct(f"gang_kick({A}, {P1}, {P2})")
    check(num(f"SELECT COUNT(*) FROM v4_siege_men WHERE userid = {P2}") == 0 and num("SELECT COUNT(*) FROM v4_siege_men") == 1, "somebody sacked is off the list, and nobody else is")
    # gone some other way, with the name still down
    sql(f"REPLACE INTO v4_siege_men (siege, userid, side, name, level, at) VALUES ({n}, {P2}, 'a', 'player2', 20, 1)")
    for gang, where in ((0, "out in the street"), (B, "with the enemy")):
        sql(f"UPDATE users SET gang = {gang} WHERE userid = {P2}")
        page = login(srv, "player2").get(f"/siege.php?night={n}")[2]
        check("Keep it to yourself" not in page and "Ours0" not in page, f"and does not read it {where}")
    sql(f"UPDATE users SET gang = {A} WHERE userid = {P2}")
    # hospital does not win a night
    clear()
    call(srv, stake=100000)
    n = last()
    do(srv, "player3", "meet", night=n)
    do(srv, "player1", "sign", night=n)
    do(srv, "player3", "sign", night=n)
    for u in CREW[:3]:
        direct(f"siege_sign({u}, {n}, [])")
    sql(f"UPDATE users SET hospital = 2 WHERE gang = {B}")
    sql(f"UPDATE users SET jail = 30 WHERE userid = {CREW[2]}")
    due(n)
    login(srv, "player1").get("/index.php")
    men = night(n)["men"] if state(n) == "on" else {}
    check(sorted(men) == sorted(map(str, [P1, P3] + CREW[:2])) and [men[str(u)]["wounds"] for u in (P1, P3, CREW[0])] == [0, 1, 1], "a side with everybody in hospital comes as it is, hurt; somebody in jail does not", (state(n), men))
    check(num(f"SELECT COUNT(*) FROM v4_siege_log WHERE siege = {n} AND text LIKE '%straight from the hospital%'") == 1, "and the story says so")
    play(srv, n)
    check(one(f"SELECT how FROM v4_sieges WHERE id = {n}") == "fought", "so it is fought")
    check("You could not be there." in told(CREW[2]) and "Lower Candle" in told(CREW[2]), "and whoever could not come is told how it went", told(CREW[2]))
    # nobody there at all: the president hears of it, and a stake is a stake
    clear()
    call(srv, stake=100000)
    n = last()
    do(srv, "player3", "sign", night=n)
    play(srv, n)
    check(one(f"SELECT CONCAT(winner, how) FROM v4_sieges WHERE id = {n}") == "bwalk" and vault(A) == 300000 and vault(B) == 490000, "a stake nobody met is lost by staying away, as the other side was told", (vault(A), vault(B)))
    check("nobody came to stop them" in told(P1), "and the president who lost it hears", told(P1))
    # a night nobody comes to
    clear()
    call(srv, stake=100000)
    n = last()
    play(srv, n)
    check(state(n) == "off" and vault(A) == 400000, "if nobody comes the stake goes home")
    body = call(srv)
    check(last() == n and "boots" in said(body), "but it was a night, and the caller waits like anybody", said(body))
    sql(f"UPDATE v4_sieges SET called = called - 2 * 86400, ended = ended - 2 * 86400 WHERE id = {n}")
    body = call(srv)
    check(last() == n and "had one lately" in said(body), "the gang that was called has its rest", said(body))
    sql(f"UPDATE v4_sieges SET ended = ended - 2 * 86400 WHERE id = {n}")
    body = call(srv)
    check(last() == n and "less than a week" in said(body), "and a week of peace from that one", said(body))
    sql(f"UPDATE v4_sieges SET how = 'folded', called = UNIX_TIMESTAMP(), ended = UNIX_TIMESTAMP() WHERE id = {n}")
    call(srv)
    check(last() > n, "one that was put an end to by a gang closing does not count")
    # a precinct somebody has
    clear()
    sql(f"INSERT INTO v4_precincts (id, gang, name, since, siege, back_at) VALUES (11, {B}, 'Ninth Street', 1, 0, UNIX_TIMESTAMP() + 500000)")
    page = login(srv, "player1").get("/siege.php?ground=11")[2]
    check("Ninth Street, who have it" in page and "Test Clerks" not in page, "on ground a gang has won, the page offers that gang only")
    body = call(srv, foe=R)
    check(last() == 0 and "It is them you would have to call" in said(body), "and nobody can lose it in a night between two others", said(body))
    call(srv)
    check(last() > 0, "they can be called for it themselves")
    # newcomers who have one
    clear()
    sql(f"INSERT INTO v4_precincts (id, gang, name, since, siege, back_at) VALUES (11, {B}, 'Ninth Street', 1, 0, 1)")
    sql(f"UPDATE users SET level = 4 WHERE gang = {B}")
    direct("[siege_tick()]")
    check(num("SELECT gang FROM v4_precincts") == B and num(f"SELECT COUNT(*) FROM v4_sieges WHERE a = 0 AND b = {B}") == 1 and "are coming for your gang" in told(P3), "a mob gives a gang of newcomers its night and its day's notice too", told(P3))
    clear()
    sql(f"INSERT INTO v4_precincts (id, gang, name, since, siege, back_at) VALUES (11, {B}, 'Ninth Street', 1, 0, 1)")
    sql(f"UPDATE users SET laston = 1 WHERE gang = {B}")
    direct("[siege_tick()]")
    check(num("SELECT gang FROM v4_precincts") == 0 and last() == 0, "and walks in where nobody plays any more")
    sql(f"UPDATE users SET level = 18, laston = UNIX_TIMESTAMP() WHERE gang = {B}")
    # two gangs, one precinct, one moment
    twice = []
    for _ in range(4):
        clear()
        at_once(srv, [(w, dict(do="call", ground=10, foe=0, day=2, hour=20, pace="hour", reason="ground", stake=0)) for w in ("player1", "player3")])
        twice.append(num("SELECT COUNT(*) FROM v4_sieges"))
    check(twice == [1] * 4, "two gangs that call the same precinct at the same moment: one has it", twice)


def pages(srv, when, n):
    most = 0
    for who in ("player1", "player3", "admin"):
        s = login(srv, who)
        for page in (f"siege.php?night={n}", "siege.php?ground=11", "turf.php", "gangwars.php"):
            for _ in range(2):                         # a load may also have done the city's timed work
                code, _, body = s.get("/" + page)
                q = re.search(r"(\d+) quer", body)
                q = int(q.group(1)) if q else -1
                if q <= 24:
                    break
            most = max(most, q)
            if code != 200 or q < 0 or q > 24 or [b for b in BAD if b in body]:
                check(False, f"{when}: {page} opens for {who} in 24 queries or fewer", (code, q, [b for b in BAD if b in body]))
    check(True, f"{when}: the pages open ({most} queries at most)")


def main():
    global PLACES
    PLACES = json.loads(php("echo json_encode(array_keys(siege_ground(11)['places']));"))
    reset()
    with Server(int(os.environ.get("MCC_TEST_PORT", "8000"))) as srv:
        calling(srv)
        preparing(srv)
        fighting(srv)
        mobs(srv)
        others(srv)
        fair(srv)
    print(f"\n{failed} failed" if failed else "\nall passed")
    sys.exit(1 if failed else 0)


main()
