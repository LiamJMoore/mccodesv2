#!/usr/bin/env python3
"""The old hands of the trades, what a job leaves behind it, and a name, through the real pages.  python3 tests/v4/trade.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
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


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def token(b):
    m = re.search(r"name='verf' value='([^']+)'", b)
    return m.group(1) if m else ""


def queries(b):
    return int(re.search(r'class="foot">(\d+) queries', b).group(1))


def quiet(s, path):
    """What a page asks for by itself. One load in many also does the city's clocks (the paper, the trains, the book), so the lowest of a few counts."""
    return min(queries(s.get(path)[2]) for _ in range(4))


def life(v):
    sql("UPDATE v4_craft SET job = '', life = '" + json.dumps(v).replace("'", "''") + "' WHERE userid = 2")


def now_life():
    return json.loads(one("SELECT COALESCE(life, '{}') FROM v4_craft WHERE userid = 2") or "{}")


def together(base, path, post, n=6):
    """n logins of player1, each with a good token, sending the same thing at one moment"""
    ready = []
    for _ in range(n):
        s = Session(base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s.get(path)[2])))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get(path, dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def main():
    global failed
    r = subprocess.run(["php", "tests/v4/trade_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout + r.stderr, end="")
    failed += 1 if r.returncode else 0
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(int(os.environ.get("MCC_TEST_PORT", "8100"))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        now = int(time.time())
        sql("UPDATE users SET level = 20, exp = 0, brave = 40, maxbrave = 43, money = 500000, jail = 0, hospital = 0, hp = 600, maxhp = 600 WHERE userid = 2")
        sql("DELETE FROM v4_craft WHERE userid = 2")
        s.get("/criminal.php")
        b = s.get("/criminal.php")[2]
        plain = quiet(s, "/criminal.php")
        check("Somebody to meet at level 5" in b and "turned-up" not in b and plain <= 25, f"whoever has never met one is told there is somebody: {plain} queries", (plain, b.count("Somebody to meet"), re.findall(r"<title>.*?</title>|turned-up|<h3>.*?</h3>", b)[:6]))
        check(s.get("/criminal.php?see=sea")[2].count("name='act'") == 0 and "You are at 0" in s.get("/criminal.php?see=sea")[2], "and a beginner can only hear about them")
        check(one("SELECT COUNT(*) FROM v4_craft WHERE userid = 2") == "0", "to look changes nothing")

        sql("INSERT INTO v4_craft (userid, skill, kit, finds, seen, job) VALUES (2, '{\"touch\":60000,\"talk\":60000}', '{}', '{}', '[]', '')")
        b = s.get("/criminal.php?see=touch")[2]
        check("The waiting room" in b and len(re.findall(r"name='way' value='\d'", b)) == 3 and "You can follow two of the eight" in b and "14 days" in b, "a meeting has three ways, and says what leaving would cost")
        s.get("/criminal.php?see=touch", {"do": "elder", "act": "meet", "way": 0, "verf": "0" * 32})
        check(now_life() == {}, "nothing happens without the page's token", now_life())
        out = together(srv.base, "/criminal.php?see=touch", {"do": "elder", "act": "meet", "way": 0})
        check(sum("Not today" in x for x in out) == 5 and now_life()["m"]["touch"]["s"] == "prove", "six meetings at one moment are one", [re.findall(r"data-outcome='(\w+)'", x) for x in out])
        check("The proving job" in s.get("/criminal.php?see=touch")[2] and "0 of 3 done" in s.get("/criminal.php")[2], "the job is on her page, and in the strip of the trade")

        me = {"s": "in", "r": 60, "k": 1, "at": now - 86400 * 9, "since": 1, "b": {"want": 0}}
        life({"m": {"touch": me}})
        fee = int(re.search(r"Learn it for \$([\d,]+)", s.get("/criminal.php?see=touch")[2]).group(1).replace(",", ""))
        together(srv.base, "/criminal.php?see=touch", {"do": "elder", "act": "learn"})
        check(int(one("SELECT money FROM users WHERE userid = 2")) == 500000 - fee and now_life()["m"]["touch"]["k"] == 2, "six lessons at one moment are one, paid for once", now_life())

        due = {"id": 3, "sc": "ring", "at": now - 60, "by": now + 90000, "c": 1, "t": "touch", "made": now - 90000, "w": "Halloran", "p": "the Hill"}
        life({"m": {"touch": me, "locks": dict(me, k=4)}, "due": [due], "name": {"quiet": 600}, "marks": {"1": [-5, "a dog", now + 90000]}})
        b = s.get("/criminal.php")[2]
        size = len(gzip.compress(b.encode("latin-1"), 6))
        check("class='turned-up'" in b and "The Empty Chair" in b and "A dog, &minus;5 until" in b, "what turned up, what they call you, and a dog are on the page", [x in b for x in ("class='turned-up'", "The Empty Chair", "A dog,")])
        cost = quiet(s, "/criminal.php")
        check(cost <= plain and size <= 24000, f"and it costs no query: {cost}, and {size} bytes", (plain, cost, size))
        b = s.get("/criminal.php?see=after")[2]
        check("Worth more to one person" in b and queries(b) <= 25 and len(re.findall(r"name='way' value='\d'", b)) == 4, f"it is a scene with four ways: {queries(b)} queries")
        out = together(srv.base, "/criminal.php?see=after", {"do": "after", "id": 3, "way": 0})
        check(sum("Halloran is about eighty" in x for x in out) == 1 and now_life()["name"]["kind"] == 40 and now_life()["due"] == [], "and is answered once", now_life())
        check("Nothing has turned up" in s.get("/criminal.php?see=after")[2], "then it is over")
        life({"m": {"touch": me}, "due": [dict(due, sc="dog", by=now - 5)]})
        s.get("/criminal.php")
        check(now_life()["marks"]["1"][0] == -5 and now_life()["due"] == [], "one that nobody answered has happened by itself", now_life())

        b = s.get("/criminal.php?see=name")[2]
        check(all(n in b for n in ("Minnie Quarles", "Colonel Everard Amory", "Josef Ketter", "Roz Tarpley", "Cyprian Ledge", "Big Martha Stope", "Captain Sorley Mabb", "Sixpence")) and queries(b) <= 25, "all eight are on the wall")
        for trade in ("touch", "talk", "locks", "wheels", "pen", "muscle", "sea", "odd"):
            pages = []
            for m in ({"s": "prove", "r": 22, "at": now, "k": 0, "b": {}, "job": {"rule": "win", "n": 0, "of": 4}}, dict(me, b={}), dict(me, k=2), dict(me, k=3, b={"want": 0, "row": 0}, at=now - 86400 * 20), dict(me, k=4, b={"want": 0, "row": 0, "need": 0}), dict(me, s="cold"), {"s": "left", "at": now, "r": 0, "k": 2, "b": {}}, {"s": "gone", "at": now, "r": 0, "k": 2, "b": {}}):
                life({"m": {trade: m}, "log": [[now, "want0", trade], [now, "in", trade], [now, "w:coat", 0, 1, "Rudge", "the Hill"]]})
                code, _, b = s.get(f"/criminal.php?see={trade}")
                pages.append(code == 200 and f"images/elders/{trade}.svg" in b and "Fatal" not in b and "Warning" not in b and s.get("/criminal.php?see=name")[0] == 200)
            check(all(pages), f"the room of {trade} is there at every stage", pages)
        check(s.get("/criminal.php?see=nonsense")[0] == 200 and "class='crimes-page'" in s.get("/criminal.php?see=nonsense")[2], "a room that is not there is the list")

        life({"m": {"touch": dict(me, k=4, b={"want": 0, "row": 0, "need": 0, "chair": 0})}})
        sql("INSERT INTO crimegroups (cgID, cgNAME, cgORDER) VALUES (93, 'Light Fingers', 93)")
        sql("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeSUCCESSITEM, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP, crimeHOURS) VALUES (931, 'Little', 1, '90', 10, 0, 93, 'a', 'b', 'c', 'd', 1, 'x', 1, '')")
        b = s.get("/criminal.php")[2]
        check("Take your time" in re.search(r"<li class='crime[^>]*id='crime-931'>.*?</li>", b, re.S).group(0), "somebody who is taught can take their time over a small one")
        s.get("/criminal.php", {"do": "plan", "c": 931, "verf": token(b)})
        b = s.get("/criminal.php")[2]
        check("value='touch1'" in b and "From Minnie" in b and queries(b) <= 25, f"and has a fourth way in: {queries(b)} queries")
        job = json.loads(one("SELECT job FROM v4_craft WHERE userid = 2"))
        for more, want in (({"step": 1, "paid": True}, "touch4"), ({"step": 1, "paid": True, "snag": "jail", "bad": "x"}, "touch3"), ({"step": 2, "paid": True, "done": 1}, "home")):
            sql("UPDATE v4_craft SET job = '" + json.dumps(dict(job, **more)).replace("'", "''") + "' WHERE userid = 2")
            b = s.get("/criminal.php")[2]
            check(f"value='{want}'" in b and "Fatal" not in b, f"the page offers {want} when it should")
        b = s.get("/criminal.php", {"do": "choose", "seq": re.search(r"name='seq' value='(\d+)'", b).group(1), "way": "home", "verf": token(b)})[2]
        check("Done properly" in b, "and going home ends it")
        sql(f"INSERT INTO v4_phone_msgs (userid, who, me, seen, at, text) VALUES (2, 'e_touch', 0, 0, {now - 5}, 'Come, and do not bring flowers.')")
        b = s.get("/phone.php")[2]
        check("who=e_touch" in b and "do not bring flowers" in s.get("/phone.php?who=e_touch")[2] and "criminal.php?see=touch" in s.get("/phone.php?who=e_touch")[2], "she rings, and the line leads to her door")
        life({"name": {"quiet": 600}})
        check("Known as the Empty Chair" in s.get("/viewuser.php?u=2")[2], "the name is on the profile, with the trade", re.findall(r"Criminal trade.{0,300}", s.get("/viewuser.php?u=2")[2], re.S))
        check(one("SELECT COUNT(*) FROM v4_faults") == "0", "and no fault was written down on the way", sql("SELECT * FROM v4_faults LIMIT 2"))
        sql("DELETE FROM crimes WHERE crimeID = 931")
        sql("DELETE FROM crimegroups WHERE cgID = 93")
    css = len(gzip.compress(open(os.path.join(ROOT, "css/page/criminal.css"), "rb").read(), 6))
    check(css <= 9000, f"the page's stylesheet is {css} bytes")
    art = {f: len(gzip.compress(open(os.path.join(ROOT, "images/elders", f), "rb").read(), 6)) for f in os.listdir(os.path.join(ROOT, "images/elders")) if f.endswith(".svg")}
    check(len(art) == 8 and max(art.values()) <= 6000, "eight rooms, none of them heavy", art)
    print("All good." if not failed else f"{failed} FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
