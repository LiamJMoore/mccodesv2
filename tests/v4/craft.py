#!/usr/bin/env python3
"""How fast people learn, and the craft of crime, through the real pages.  python3 tests/v4/craft.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def php(script):
    global failed
    r = subprocess.run(["php", "tests/v4/" + script], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout + r.stderr, end="")
    failed += 1 if r.returncode else 0


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def pace(srv, s):
    print("Pace")
    php("craft_pace.php")
    sql("UPDATE users SET level = 30, exp = 0, pace_seen = 0, pace_had = 0, pace_day = 0, brave = 50, maxbrave = 63, jail = 0, hospital = 0 WHERE userid = 2")
    body = s.get("/criminal.php")[2]
    check("until midnight" not in body, "a fresh day says nothing about itself")
    sql("UPDATE users SET exp = 30000 WHERE userid = 2")
    body = s.get("/criminal.php")[2]
    check("until midnight" in body and int(one("SELECT pace_had FROM users WHERE userid = 2")) > 400, "after a lot of learning the crimes page says what the rest of the day is worth", one("SELECT pace_had FROM users WHERE userid = 2"))
    sql("UPDATE users SET level = 1, exp = 0, pace_seen = 0, pace_had = 0 WHERE userid = 2")


def token(b):
    m = re.search(r"name='verf' value='([^']+)'", b)
    return m.group(1) if m else ""


def together(base, post, n=8):
    """n logins of player1, each with a good token, sending the same thing at one moment"""
    ready = []
    for _ in range(n):
        s = Session(base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s.get("/criminal.php")[2])))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get("/criminal.php", dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def queries(b):
    return int(re.search(r'class="foot">(\d+) queries', b).group(1))


def seq(b):
    return re.search(r"name='seq' value='(\d+)'", b).group(1)


def jobs(srv, s):
    print("The craft of crime")
    php("craft_jobs.php")
    for t in ("v4_craft", "v4_heat", "v4_chases", "v4_crime_streak", "v4_crime_mastery"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    sql("UPDATE users SET level = 10, exp = 0, pace_seen = 0, brave = 50, maxbrave = 50, money = 5000, jail = 0, hospital = 0, hp = 600, maxhp = 600 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 230, agility = 2300, guard = 230, labour = 150, IQ = 45 WHERE userid = 2")
    sql("INSERT INTO crimegroups (cgID, cgNAME, cgORDER) VALUES (91, 'After Hours', 91)")
    sql("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeSUCCESSITEM, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP, crimeHOURS) VALUES "
        "(911, 'The <i>big</i> one', 24, '70', 1000, 0, 91, 'In.', 'You take {money}.', 'Out.', 'Cuffs.', 7, 'Caught', 1, ''), (912, 'Tiny', 1, '70', 10, 0, 91, 'a', 'b', 'c', 'd', 1, '', 1, '')")
    b = s.get("/criminal.php")[2]
    big, tiny = (re.search(rf"<li class='crime[^>]*id='crime-{i}'>.*?</li>", b, re.S).group(0) for i in (911, 912))
    check("Take your time" in big and "Take your time" not in tiny and "New housebreaker" in b and "Agility and labour <b>+" in b, "a bigger crime has a second button, and the trade says what your stats are doing")
    n = int(re.search(r"--v:(\d+)'><span>", big).group(1))
    check(70 < n <= 76 and f"{(100 - n) / 2:g}% risk of" in big and "10% to keep part of it" in big, "ten times the agility shows on the dial", (n, big))
    check(queries(b) <= 25, f"the list needs 25 queries or fewer: {queries(b)}", queries(b))
    t = token(s.get("/criminal.php", {"do": "plan", "c": 911, "verf": "0" * 32})[2])
    check(one("SELECT COUNT(*) FROM v4_craft WHERE userid = 2 AND job != ''") == "0", "nothing is planned without the page's token")
    b = s.get("/criminal.php", {"do": "plan", "c": 911, "verf": t})[2]
    check("Decision 1 of 3" in b and "The &lt;i&gt;big&lt;/i&gt; one" in b and "Up to <b>$1,000</b>" in b and len(re.findall(r"name='way' value='[012]'", b)) == 3 and "7 min in jail" in b and one("SELECT brave FROM users WHERE userid = 2") == "50",
          "taking your time opens the first decision and costs nothing yet")
    b = s.get("/criminal.php")[2]
    check("Decision 1 of 3" in b, "and it is still there on the next visit")
    check(queries(b) <= 25, f"a scene needs 25 queries or fewer: {queries(b)}", queries(b))
    out = together(srv.base, {"do": "choose", "seq": seq(b), "way": "look"})
    check(one("SELECT brave FROM users WHERE userid = 2") == "48" and sum("You take a look" in x for x in out) == 1 and "Be ready for" in s.get("/criminal.php")[2], "eight looks at one moment are one look")
    b = s.get("/criminal.php")[2]
    out = together(srv.base, {"do": "choose", "seq": seq(b), "way": "0"})
    did = sum(bool(re.search(r"data-outcome='(?!info)\w+'", x)) for x in out)          # the others are told it has passed or, if it went badly, find themselves in a cell
    check(one("SELECT brave FROM users WHERE userid = 2") == "24" and did == 1, "and eight ways in at once are one, paid for once", [one("SELECT brave FROM users WHERE userid = 2"), did])

    ends = set()
    for go in range(60):
        if go == 15:          # practice makes them good, and then being caught is rare: from here it is a harder crime, and no gift for it
            sql("UPDATE userstats SET strength = 1, agility = 1, guard = 1, labour = 1, IQ = 1 WHERE userid = 2")
            sql("UPDATE crimes SET crimePERCFORM = '35' WHERE crimeID = 911")
        sql("UPDATE users SET brave = 50, jail = 0, money = 0, hp = 600 WHERE userid = 2")
        for t in ("v4_heat", "v4_chases", "v4_crime_streak", "v3_progress"):
            sql(f"DELETE FROM {t} WHERE userid = 2")
        b = s.get("/criminal.php")[2]
        if "class='caper'" not in b:
            b = s.get("/criminal.php", {"do": "plan", "c": 911, "verf": token(b)})[2]
        for i in range(4):
            way = "leave" if i and "Leave with what" in b and len(ends & {"You know when to leave"}) == 0 else "2" if "value='2'" in b else "1"
            b = s.get("/criminal.php", {"do": "choose", "seq": seq(b), "way": way, "verf": token(b)})[2]
            if "class='caper'" not in b:
                break
        h = re.search(r"data-outcome='\w+'.*?<h4>(.*?)</h4>", b, re.S)
        if h:
            title = h.group(1).split(",")[0].replace("Done", "Done properly") if h.group(1).startswith("Done, but") else h.group(1).split(",")[0]
            if title in ("Done properly", "You know when to leave") and title not in ends:
                money = int(one("SELECT money FROM users WHERE userid = 2"))
                check(money > 0 and f"{money:,}" in b, f"{title.lower()}: the money is what the card says", (money, h.group(0)))
            ends.add(title)
        if len(ends) == 4:
            break
    check(ends == {"Done properly", "You know when to leave", "You run", "Caught"}, "played through the page it can end four ways", ends)
    sql("UPDATE crimes SET crimePERCFORM = '70' WHERE crimeID = 911")
    sql("UPDATE userstats SET strength = 230, agility = 2300, guard = 230, labour = 150, IQ = 45 WHERE userid = 2")

    sql("UPDATE users SET jail = 0, money = 5000, brave = 50 WHERE userid = 2")
    sql("UPDATE v4_craft SET job = '', kit = '{}' WHERE userid = 2")
    price = int(re.search(r"<span>roll of picks</span> <b>\$([\d,]+)", s.get("/criminal.php")[2]).group(1).replace(",", ""))
    together(srv.base, {"do": "kit", "trade": "locks"})
    b = s.get("/criminal.php")[2]
    check(int(one("SELECT money FROM users WHERE userid = 2")) == 5000 - price and "Roll of picks <b>+3</b>" in b and "100% left" in b, "eight orders for a kit are one kit, and it shows")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    b = a.get("/staff_crimes.php?action=editcrimegroup")[2] + a.get("/staff_crimes.php?action=newcrimegroup")[2]
    check("Go by its name" in b and "Leaning" in b, "staff can choose the trade of a group")
    check("Your trades" in s.get("/criminal.php")[2] and one("SELECT COUNT(*) FROM v4_faults") == "0", "and no fault was written down on the way", sql("SELECT * FROM v4_faults LIMIT 2"))
    sql("DELETE FROM crimes WHERE crimeID IN (911, 912)")
    sql("DELETE FROM crimegroups WHERE cgID = 91")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8100"))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        pace(srv, s)
        jobs(srv, s)
    print("All good." if not failed else f"{failed} FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
