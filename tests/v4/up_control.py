#!/usr/bin/env python3
"""The control room and the field, over HTTP: a shift is paid once however it is pressed, nothing that a browser says about itself is believed, nothing that is still to come is on the page, and who may do what. The physics and the rules of the four games are in up_control_engine.php."""
import gzip
import json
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
PAGE = "/control.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def engine(*a):
    r = subprocess.run(["php", "tests/v4/up_control_engine.php", *map(str, a)], cwd=ROOT, capture_output=True, text=True)
    return r.stdout


def made(what, rank=0, seed=5):
    return json.loads(engine("make", what, rank, seed))


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(nothing said)"


def verf(body):
    m = re.search(r"name='verf' value='([^']+)'", body)
    return m.group(1) if m else ""


def clean(body):
    return not re.search(r"\b(Warning|Notice|Deprecated|Fatal error)\b:|Critical Error|\{(mw|n|homes|about|who|side|next)\}", body)


def queries(body):
    m = re.search(r"(\d+) queries", body)
    return int(m.group(1)) if m else 999


def seq():
    return num("SELECT seq FROM v4_control WHERE userid = 2")


def row(what="desk, van, points, grade, desks, vans, clean_desk, clean_van, earned"):
    r = sql(f"SELECT {what} FROM v4_control WHERE userid = 2")
    return [int(x) for x in r[0]] if r else []


def shift():
    raw = one("SELECT HEX(shift) FROM v4_control WHERE userid = 2")
    return json.loads(bytes.fromhex(raw)) if raw else {}


def fresh(shift=None, memo=None, **cols):
    """player1 as somebody who has just walked in, or is in the middle of the given shift"""
    sql("DELETE FROM v4_control; DELETE FROM v4_control_log; UPDATE users SET energy = 100, maxenergy = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, money = 100000, level = 20 WHERE userid = 2")
    h = lambda x: "0x" + json.dumps(x).encode().hex() if x else "''"                                       # noqa: E731
    cols = {"day": f"'{TODAY}'", "shift": h(shift), "memo": h(memo), **cols}
    sql(f"INSERT INTO v4_control (userid, {', '.join(f'`{k}`' for k in cols)}) VALUES (2, {', '.join(map(str, cols.values()))})")


TODAY = subprocess.run(["php", "-r", "require 'config.php'; date_default_timezone_set(@$_CONFIG['timezone'] ?: date_default_timezone_get()); echo date('Y-m-d');"], cwd=ROOT, capture_output=True, text=True).stdout.strip()[-10:]


def send(s, form, page=None):
    return s.get(f"{PAGE}?do={form.get('do', 'act')}", {"do": "act", "seq": seq(), "verf": verf(page or s.get(PAGE)[2]), **form})[2]


def together(all_, form):
    """the same press from several browsers of one player at the same moment"""
    keys = [verf(s.get(PAGE)[2]) for s in all_]
    n, gate, out = seq(), threading.Barrier(len(all_)), [None] * len(all_)

    def go(i):
        gate.wait()
        out[i] = all_[i].get(f"{PAGE}?do={form['do']}", {"seq": n, **form, "verf": keys[i]})[2]
    ts = [threading.Thread(target=go, args=(i,)) for i in range(len(all_))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def front(srv, all_):
    s = all_[0]
    sql("DELETE FROM v4_control; DELETE FROM v4_control_log; UPDATE users SET level = 20 WHERE userid = 2")
    s.get(PAGE)
    body = s.get(PAGE)[2]
    check(clean(body) and "Today&rsquo;s sheet" in body and "Teatime" in body and "Trainee" in body and body.count("class='ct-face'") >= 6, "somebody who has never been there sees the room, the sheet, their card and the six people")
    check(num("SELECT COUNT(*) FROM v4_control") == 0, "and looking writes nothing down")
    check(queries(body) <= 24 and len(gzip.compress(body.encode("latin-1"))) <= 24000, "within what a page may cost", (queries(body), len(gzip.compress(body.encode("latin-1")))))
    sizes = [len(gzip.compress(open(os.path.join(ROOT, f), "rb").read())) for f in ("css/page/control.css", "js/page/control.js")]
    check(max(sizes) <= 9000, "and so are its style and its script", sizes)

    fresh()
    sql("UPDATE users SET level = 11 WHERE userid = 2")
    body = s.get(PAGE)[2]
    out = send(s, {"do": "start", "what": "desk"})
    check("Not your name on it, yet" in body and "They do not pay anybody below level 12" in said(out) and not shift() and num("SELECT energy FROM users WHERE userid = 2") == 100, "below level 12 there is no paid shift, whatever is sent", said(out))
    send(s, {"do": "start", "what": "tea", "practice": 1})
    check(shift().get("practice") is True and num("SELECT energy FROM users WHERE userid = 2") == 100, "but anybody may practise, for nothing")

    fresh()
    for form in ({"verf": ""}, {"verf": "0" * 32}, {"seq": 7}, {"seq": -1}, {"what": "storm"}, {"what": "tea"}, {"what": "<b>"}, {"do": "xx"}):
        send(s, {"do": "start", "what": "desk", **form})
    check(not shift() and row()[:2] == [0, 0], "no token, an old page, or something that is not on the sheet: nothing begins")
    send(s, {"do": "start", "what": "storm", "practice": 1})
    send(s, {"do": "start", "what": "bars", "practice": 1})
    send(s, {"do": "start", "what": "black", "practice": 1})
    check(not shift(), "and nobody practises what their rank does not open")
    send(s, {"do": "start", "what": "desk", "hour": "frost"})
    check(shift()["hour"] == "tea", "a trainee does not write the sheet", shift().get("hour"))
    for junk, memo in (("garbage", "{"), ('{"is":"desk"}', '{"crew":{}}'), ('{"is":"zz","with":"maureen"}', "[]"), ("", "null")):
        fresh()
        sql(f"UPDATE v4_control SET shift = 0x{junk.encode().hex() or '20'}, memo = 0x{memo.encode().hex()} WHERE userid = 2")
        body = s.get(PAGE)[2]
        check(clean(body) and "Today&rsquo;s sheet" in body, f"half a row ({junk[:14] or 'nothing'}) is an empty one")


def desk(srv, all_):
    s = all_[0]
    fresh()
    out = together(all_, {"do": "start", "what": "desk"})
    check(row()[0] == 1 and num("SELECT energy FROM users WHERE userid = 2") == 90 and sum("That moment has passed" in o for o in out) == len(all_) - 1, "six logins taking the desk at once: one shift, a tenth of the bar, once", [said(o) for o in out])
    check(shift()["steps"] == 8 and shift()["with"] == "maureen", "a trainee has a short hour, with Maureen")
    t = made("tea")
    fresh(t["shift"], desk=1)
    body = s.get(PAGE)[2]
    check(clean(body) and body.count("<fieldset") >= 7 and "Run five minutes" in body and queries(body) <= 24 and len(gzip.compress(body.encode("latin-1"))) <= 24000, "the desk stands on the page", (queries(body), len(gzip.compress(body.encode("latin-1")))))
    hidden = [k for k in ("events", "blind", "kettles", "&quot;off&quot;", "\"par\"", "trip") if k in re.sub(r"<style.*?</style>", "", body[body.index("ct-desk"):body.index("ct-foot")], flags=re.S)]
    check(not hidden, "and nothing on it says what is going to happen, or by how much the forecast is wrong", hidden)
    was = shift()
    send(s, {"act": "run", "gas": "99", "water": "5000", "cells": "-9999", "f": "50", "score": "100", "cost": "0", "t": "8", "over": "1"})
    now = shift()
    check((now["t"] == 1 or now["sec"] > 0) and now["u"]["water"] == was["u"]["water"] and now["u"]["cells"] == 0 and now["cost"] > 0 and not now["over"], "orders that do not exist and a score from the browser change nothing: five minutes are run as things stood", now["u"])
    n = len(shift()["log"])
    together(all_, {"do": "act", "act": "run", "gas": "1"})
    check(len(shift()["log"]) == n + 1, "six logins running the same five minutes: it is run once", len(shift()["log"]) - n)
    for _ in range(40):
        if shift()["over"]:
            break
        out = send(s, {"act": "run"})
    r = shift()["result"]
    want = int(engine("pay", r["score"], 0, 0, 20)) if r["grade"] != "dark" else 0
    check(shift()["over"] and r["pay"] == want and num("SELECT money FROM users WHERE userid = 2") == 100000 + want and row()[8] == want, "at the end it pays what the score is worth, to the dollar", (r["score"], r["pay"], want))
    check("ct-mark" in out and "by the kettle" in out and num("SELECT COUNT(*) FROM v4_control_log WHERE userid = 2") == 1, "the page says how it went, and Maureen has something to say", said(out))
    money = num("SELECT money FROM users WHERE userid = 2")
    send(s, {"act": "run"})
    out = send(s, {"do": "start", "what": "desk"})
    check(num("SELECT money FROM users WHERE userid = 2") == money and row()[0] == 1 and "until tomorrow" in said(out), "it cannot be run on, or begun again, today", said(out))
    sql("UPDATE v4_control SET day = day - INTERVAL 1 DAY WHERE userid = 2")
    send(s, {"do": "start", "what": "desk"})
    check(row()[0] == 1 and row()[4] == 1 and not shift()["over"], "tomorrow there is another")
    fresh()
    sql("UPDATE users SET energy = 9 WHERE userid = 2")
    out = send(s, {"do": "start", "what": "desk"})
    check(not shift() and row()[0] == 0 and num("SELECT energy FROM users WHERE userid = 2") == 9 and "energy" in said(out), "without the energy nothing begins, and nothing is taken", said(out))

    # the last five minutes, pressed by all of them
    last = made("tea", 0, 8)["shift"]
    last.update(t=last["steps"] - 1, events=[], big=False)
    fresh(last, desk=1, desks=3)
    together(all_, {"do": "act", "act": "run"})
    check(row()[4] == 4 and num("SELECT COUNT(*) FROM v4_control_log") == 1 and num("SELECT money FROM users WHERE userid = 2") == 100000 + shift()["result"]["pay"], "six logins at the end of a shift: one pay packet", row())
    fresh(made("tea")["shift"], desk=1)
    send(s, {"act": "stop"})
    check(shift()["over"] and shift()["result"]["pay"] == 0 and num("SELECT money FROM users WHERE userid = 2") == 100000 and row()[2] == 0, "walking out pays nothing")


def ladder(srv, all_):
    s = all_[0]
    j = made("oil")
    fresh(j["shift"], van=1, points=4, clean_desk=1, vans=1)
    page = send(s, {"act": "plan", "points[]": "<script>"})
    check(shift()["stage"] == "plan" and "<script>x" not in page and clean(page), "a plan with rubbish in it is not a plan")
    send(s, {"act": "op:zz"})
    check(shift()["n"] == 0 if "n" in shift() else True, "nor is there a switch called zz")
    body = s.get(PAGE)[2]
    s.get(f"{PAGE}?do=act", [("do", "act"), ("seq", seq()), ("verf", verf(body)), ("act", "plan")] + [("points[]", p) for p in j["points"]])
    check(shift()["stage"] == "field", "the right points, and it is signed", shift()["stage"])
    body = s.get(PAGE)[2]
    check(clean(body) and "live" not in re.sub(r"<[^>]+>", " ", body[body.index("ct-devs"):body.index("On paper")]) and queries(body) <= 24, "the page shows where the handles stand. What is live is for you to find out")
    for act in j["known"]:
        out = send(s, {"act": act})
    r = shift()["result"]
    check(r["score"] == 100 and r["grade"] == "clean" and r["up"] == 1 and row()[3] == 1 and row()[2] == 7, "a job done in its order is worth a hundred, and the step up comes with it", (r, row()))
    check("Second Engineer" in out and "by the kettle" in out, "and the page says so")
    check(num("SELECT money FROM users WHERE userid = 2") == 100000 + int(engine("pay", 100, 0, 0, 20)), "it pays by the rank they had when they went out")

    # the story: once
    before = json.loads(bytes.fromhex(one("SELECT HEX(memo) FROM v4_control WHERE userid = 2")))["crew"]["noor"]
    out = together(all_, {"do": "say", "pick": 0})
    after = json.loads(bytes.fromhex(one("SELECT HEX(memo) FROM v4_control WHERE userid = 2")))["crew"]["noor"]
    check(before[1] == 0 and after[1] == 1 and sum("ct-said" in o for o in out) >= 1, "Noor is answered once, however many logins speak at once", (before, after))
    send(s, {"do": "say", "pick": 1})
    send(s, {"do": "say", "pick": 9})
    check(json.loads(bytes.fromhex(one("SELECT HEX(memo) FROM v4_control WHERE userid = 2")))["crew"]["noor"] == after, "and not again")

    # the worst: handing over something live
    fresh(j["shift"], van=1)
    body = s.get(PAGE)[2]
    s.get(f"{PAGE}?do=act", [("do", "act"), ("seq", seq()), ("verf", verf(body)), ("act", "plan")] + [("points[]", p) for p in j["points"]])
    send(s, {"act": "call"})
    out = send(s, {"act": "permit"})
    memo = json.loads(bytes.fromhex(one("SELECT HEX(memo) FROM v4_control WHERE userid = 2")))
    check(shift()["over"] and shift()["result"]["grade"] == "dark" and shift()["result"]["pay"] == 0 and memo.get("held") == 1 and "Noor has taken your card" in out, "a permit for something live ends it: no pay, and Noor has your card", shift().get("result"))
    sql("UPDATE v4_control SET van = 0 WHERE userid = 2; UPDATE users SET hospital = 0 WHERE userid = 2")
    out = send(s, {"do": "start", "what": "switch"})
    check(shift()["over"] and row()[1] == 0 and "Noor has your card" in said(out), "without it there is no switching for pay", said(out))
    p = dict(j["shift"], practice=True)
    fresh(p, memo=memo)
    body = s.get(PAGE)[2]
    s.get(f"{PAGE}?do=act", [("do", "act"), ("seq", seq()), ("verf", verf(body)), ("act", "plan")] + [("points[]", x) for x in j["points"]])
    for act in j["known"]:
        out = send(s, {"act": act})
    check("held" not in json.loads(bytes.fromhex(one("SELECT HEX(memo) FROM v4_control WHERE userid = 2")) or b"{}") and num("SELECT money FROM users WHERE userid = 2") == 100000 and row()[2:6] == [0, 0, 0, 0] and "gives you your card back" in out, "one practice job in its order brings it back, and pays nothing", row())

    # hurt: closing a switch on to an earth
    x = json.loads(json.dumps(j["shift"]))
    fresh(x, van=1)
    body = s.get(PAGE)[2]
    s.get(f"{PAGE}?do=act", [("do", "act"), ("seq", seq()), ("verf", verf(body)), ("act", "plan")] + [("points[]", p) for p in j["points"]])
    send(s, {"act": "call"})
    out = send(s, {"act": "earth:" + ("w")})
    r = shift().get("result", {})
    hosp, hp = num("SELECT hospital FROM users WHERE userid = 2"), num("SELECT hp FROM users WHERE userid = 2")
    check(shift()["over"] and hosp > 0 and 0 < hp < 100 and hp == 100 - r["hp"] and "ct-mark" in out and clean(out), "an earth put on something live hurts, and whoever did it still reads what happened", (hosp, hp, said(out)))
    body = s.get(PAGE)[2]
    check("ct-mark" not in body and "ct-sheet" not in body, "after that, the ward")
    sql("UPDATE users SET hospital = 0, jail = 5 WHERE userid = 2")
    n = seq()
    out = s.get(f"{PAGE}?do=start", {"do": "start", "what": "desk", "seq": n, "verf": verf(s.get("/index.php")[2])})[2]
    check(row()[0] == 0 and seq() == n, "and nobody begins a shift from a cell")


def field(srv, all_):
    s = all_[0]
    f = made("fault", 0, 21)["shift"]
    fresh(f, van=1)
    body = s.get(PAGE)[2]
    part = body[body.index("ct-van"):body.index("ct-foot")]
    check(clean(body) and "ct-map" in part and "class='bad'" not in part and "broken length" not in part.replace("One length of cable between two huts is broken", "") and not re.search(r"dig\d", part), "the street is on the page, and where it is broken is not")
    check(queries(body) <= 24 and len(gzip.compress(body.encode("latin-1"))) <= 24000, "within what a page may cost", queries(body))
    for act in (f"dig{f['bad']}", "go99", "go-1", "b", "l0", "flagg", "<b>"):
        send(s, {"act": act})
    check(shift()["min"] == 0 and not shift()["over"] and len(shift()["log"]) == 0, "digging where the browser says, driving off the map: none of it happens", shift()["min"])
    n = 3
    send(s, {"act": f"go{n}"})
    t = shift()["min"]
    together(all_, {"do": "act", "act": "flag"})
    check(shift()["min"] == t + 1 and shift()["at"] == n, "the van drives, and one flag is read once by six logins", (t, shift()["min"]))
    out = send(s, {"act": "a"})
    check(shift()["bangs"] == 1 and "t-lose" in out, "closing on to it bangs, and the page is red about it")
    end = json.loads(json.dumps(f))
    end.update(at=f["bad"])
    # opened at both ends, and dug: the honest way out
    if f["bad"] > 0:
        end["st"][str(f["bad"])]["r"] = False
    end["st"][str(f["bad"] + 1)]["l"] = False
    end["a"] = f["bad"] > 0
    fresh(end, van=1)
    out = send(s, {"act": f"dig{f['bad']}"})
    check(shift()["over"] and shift()["result"]["parts"]["found"] == 25 and "The broken length is the red one" in out and clean(out), "the right hole ends it, and then the map shows where it was", shift().get("result"))

    b = made("black", 5, 3)["shift"]
    fresh(b, desk=1, grade=5)
    body = s.get(PAGE)[2]
    check(clean(body) and "ct-black" in body and "St Brannoc" in body and queries(body) <= 24 and len(gzip.compress(body.encode("latin-1"))) <= 24000, "black start stands on the page", queries(body))
    for act in (b["down"], "dial1", "zz"):
        send(s, {"act": act})
    check(shift()["t"] == 0, "a line that is down and a dial that is not there cannot be pressed")
    together(all_, {"do": "act", "act": "qh"})
    check(shift()["t"] == 1 and shift()["live"] == ["q", "h"], "six logins make one line live once", shift()["live"])
    d = dict(shift(), dial=[[-8, 0.6, True], [140, 2.5, False], [20, -0.7, False]])
    fresh(d, desk=1, grade=5)
    part = s.get(PAGE)[2]
    part = part[part.index("ct-dials"):part.index("ct-foot")]
    check(part.count("ct-sync") == 3 and "true" not in part and "right" not in part, "the three dials show three needles, and not which is the one")

    # asking whoever is on
    m = made("match", 0, 4)["shift"]
    fresh(m, desk=1)
    out = send(s, {"act": "ask"})
    check("asked_crew" not in shift() and "do not know you well enough" in said(out), "nobody helps a stranger", said(out))
    fresh(m, memo={"crew": {"maureen": [4, 2]}}, desk=1)
    together(all_, {"do": "act", "act": "ask"})
    check(shift().get("asked_crew") == 1 and shift()["help"] and len(shift()["log"]) == 0, "somebody who knows you does, once", shift().get("help"))
    out = send(s, {"act": "ask"})
    check("They have told you" in said(out), "and not twice", said(out))


def rest(srv, all_):
    s = all_[0]
    fresh()
    name = one("SELECT username FROM users WHERE userid = 2")
    sql("UPDATE users SET username = 'O<i>x\\'' WHERE userid = 2")
    sql("INSERT INTO v4_control_log (userid, kind, what, score, pay, at) VALUES (2, 'desk', 'tea', 93, 1, UNIX_TIMESTAMP()), (2, 'fault', 'fault', 41, 1, UNIX_TIMESTAMP()), (999999, 'desk', 'tea', 99, 1, UNIX_TIMESTAMP()), (3, 'desk', 'tea', 88, 1, UNIX_TIMESTAMP() - 700000)")
    body = s.get(PAGE)[2]
    chalk = body[body.index("ct-chalk"):]
    check("<i>x" not in body and "&lt;i&gt;x" in chalk and "93" in chalk and "41" in chalk and ">99<" not in chalk and ">88<" not in chalk, "a name with tags in it stands on the board as it is written. Last week and people who are gone do not")
    sql(f"UPDATE users SET username = '{name}' WHERE userid = 2")
    sql("DELETE FROM v4_control_log; INSERT IGNORE INTO users (userid, username, login_name) VALUES " + ", ".join(f"({i}, 'crowd{i}', 'crowd{i}')" for i in range(5000, 5250)))
    sql("INSERT INTO v4_control_log (userid, kind, what, score, pay, at) VALUES (2, 'desk', 'tea', 93, 1, UNIX_TIMESTAMP()), " + ", ".join(f"({i}, 'switch', 'oil', 100, 1, UNIX_TIMESTAMP())" for i in range(5000, 5250)))
    body = s.get(PAGE)[2]
    chalk = body[body.index("ct-chalk"):]
    check(">93<" in chalk and chalk.count(">100<") == 5 and "Nobody yet" not in chalk, "two hundred and fifty at a hundred in the van do not push the best at the desk off the board", chalk[:300])
    sql("DELETE FROM users WHERE userid BETWEEN 5000 AND 5249; DELETE FROM v4_control_log")

    # the top of the ladder writes the sheet, but not a storm
    fresh(grade=6, points=300, desks=1, memo={"black": 1, "big": 1})
    check("You write the sheet" in s.get(PAGE)[2], "a shift lead writes the sheet")
    send(s, {"do": "start", "what": "desk", "hour": "frost"})
    check(shift()["hour"] == "frost" and shift()["steps"] == 12, "and gets the hour they wrote", shift().get("hour"))
    fresh(grade=6, points=300, desks=1, memo={"black": 1, "big": 1})
    send(s, {"do": "start", "what": "desk", "hour": "storm"})
    check(shift()["hour"] != "storm" and shift()["big"] is False, "but nobody writes themselves a storm, which pays more")

    # a database from before
    steps = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    sql("DROP TABLE v4_control; DROP TABLE v4_control_log")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n != '355')}' WHERE conf_name = 'engine_schema_steps'")
    body = s.get(PAGE)[2]
    body = s.get(PAGE)[2]
    check(clean(body) and "Today&rsquo;s sheet" in body and num("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('v4_control', 'v4_control_log')") == 2, "a game from before all this makes its own tables, and opens the door")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n != '355')}' WHERE conf_name = 'engine_schema_steps'")
    fresh(points=9)
    s.get(PAGE)
    check(row()[2] == 9, "and doing it twice loses nothing")


def main():
    r = subprocess.run(["php", "tests/v4/up_control_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print(r.stdout.rstrip())
    check(r.returncode == 0 and "control done" in r.stdout, "the rules of it hold", r.stderr[-400:])
    with Server(int(os.environ.get("MCC_TEST_PORT", 9450))) as srv:
        first = Session(srv.base)
        check(first.login("player1", "playerpass1")[0], "somebody logs in")
        first.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        all_ = [Session(srv.base) for _ in range(6)]
        [s.login("player1", "playerpass1") for s in all_]
        for part in (front, desk, ladder, field, rest):
            try:
                part(srv, all_)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e) + " at line " + ", ".join(str(x.lineno) for x in traceback.extract_tb(e.__traceback__)))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
