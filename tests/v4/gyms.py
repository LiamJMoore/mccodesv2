#!/usr/bin/env python3
"""The gyms: the arithmetic (gyms_engine.php), then joining, moving and training through the page, and from several browsers at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
WHO = ("player1", "playerpass1")
G, JOIN, AT = "/gym.php", "/gym.php?do=join", "/gym.php?do=at"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def mine():
    return {r[0]: (int(r[1]), int(r[2])) for r in sql("SELECT gym, here, sessions FROM v4_gym_members WHERE userid = 2")}


def key(page, name):
    return re.search(rf"class='play {name}'><input type='hidden' name='verf' value='([^']+)'", page).group(1)


for cmd, end in ((["tests/v4/gyms_engine.php"], "gyms done"), (["tools/dev/gyms_sim.php"], "Steady.")):
    r = subprocess.run(["php", *cmd], cwd=ROOT, capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and end in r.stdout else max(1, r.stdout.count("FAIL"))

with Server(int(os.environ.get("MCC_TEST_PORT", 8196))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    s.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    sql("DELETE FROM v4_gym_members; DELETE FROM v3_progress WHERE userid = 2; UPDATE users SET energy = 50, maxenergy = 50, will = 100, maxwill = 100, money = 3499, jail = 0, hospital = 0 WHERE userid = 2; UPDATE userstats SET strength = 10, agility = 10, guard = 10, labour = 10 WHERE userid = 2")
    page = s.get(G)[2]
    check(page.count("<li class='floor") == 11 and "<li class='floor lit here' id='gym-cellar'" in page and "<li class='floor next' id='gym-boiler'><details open>" in page and "class='play yours'" not in page and page.count("name='join'") == 10,
          "a newcomer is in the cellar, sees every gym there is, and the next one open")
    check(page.index("class='play gym'") < page.index("class='play gym-wind'") < page.index("class='play way'"), "the form that trains comes first")
    s.form(G, {"stat": "Strength", "amnt": "5"})
    check(mine() == {"cellar": (1, 5)}, "sessions are counted where they are done", mine())

    sql("REPLACE INTO v3_progress VALUES (2, 'gym', 249)")
    (_, _, body), _ = s.form(JOIN, {"join": "boiler"})
    check("They want 250 sessions of training. You have 249." in body and "boiler" not in mine() and num("SELECT money FROM users WHERE userid = 2") == 3499, "one session short is short")
    (_, _, body), _ = s.form(G, {"stat": "Strength", "amnt": "1"})
    check("You have trained enough for The Boiler House." in body, "the page says when there has been enough")
    sql("UPDATE users SET money = 3499 WHERE userid = 2")         # an achievement may just have paid
    (_, _, body), _ = s.form(JOIN, {"join": "boiler"})
    check("$3,500 to join" in body and "boiler" not in mine(), "a dollar short is short", mine())
    sql("UPDATE users SET money = 20000 WHERE userid = 2")
    s.get(JOIN, {"join": "boiler", "verf": "nope"})
    for odd in ("zzz", "' OR 1", "ormolu", "press"):
        s.form(JOIN, {"join": odd})
    s.form(JOIN, {"join[]": "boiler"})
    check(set(mine()) == {"cellar"} and num("SELECT money FROM users WHERE userid = 2") == 20000, "a forged form, a gym that is not there and one far above cost nothing and open nothing", mine())

    ready, out = [], []
    for _ in range(5):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, key(b.get(G)[2], "way")))
    gate = threading.Barrier(len(ready))

    def go(b, k):
        gate.wait()
        out.append(b.get(JOIN, {"join": "boiler", "verf": k})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(sum("You are in</h4>" in x for x in out) == 1 and sum("joined it already" in x for x in out) == 4 and num("SELECT money FROM users WHERE userid = 2") == 16500 and mine()["boiler"] == (1, 0) and mine()["cellar"][0] == 0,
          "five browsers join at once: in once, paid once, and training there", (mine(), num("SELECT money FROM users WHERE userid = 2")))
    check(sql("SELECT delta, note FROM v3_ledger WHERE userid = 2 AND page = 'gym.php' ORDER BY id DESC LIMIT 1") == [["-3500", "joined The Boiler House"]], "the ledger says what for")

    page = s.get(G)[2]
    check("+2% here" in page and "e e-Labour" in page and "class='play yours'" in page and "your best for strength, labour" in page, "the page says what the gym is good for")
    s.form(G, {"stat": "Labour", "amnt": "3"})
    before = mine()
    s.form(AT, {"at": "chain"})
    s.get(AT, {"at": "cellar", "verf": "nope"})
    check(mine() == before and before["boiler"] == (1, 3), "no moving to a gym you have not joined, or by a forged form", mine())
    s.form(AT, {"at": "cellar"})
    check(mine()["cellar"][0] == 1 and mine()["boiler"][0] == 0, "back down to the cellar", mine())
    s.form(AT, {"at": "boiler"})
    check(mine()["cellar"][0] == 0 and mine()["boiler"] == (1, 3) and num("SELECT money FROM users WHERE userid = 2") == 16500, "and up again, for nothing", mine())

    sql("REPLACE INTO v3_progress VALUES (2, 'gym', 6000), (2, 'missions', 9); UPDATE users SET money = 900000 WHERE userid = 2; UPDATE userstats SET strength = 499, agility = 251, guard = 250 WHERE userid = 2")
    (_, _, body), _ = s.form(JOIN, {"join": "press"})
    (_, _, two), _ = s.form(JOIN, {"join": "church"})
    check("They want 50% of your strength" in body and "You have 49%." in body and "They want 10 missions done. You have 9." in two and len(mine()) == 2, "a room for one kind of fighter looks at you, and the verger wants his missions")
    sql("UPDATE userstats SET strength = 501 WHERE userid = 2")
    s.form(JOIN, {"join": "press"})
    check(mine().get("press") == (1, 0) and num("SELECT money FROM users WHERE userid = 2") == 650000, "half in strength, and the door opens", mine())
    sql("UPDATE userstats SET strength = 10 WHERE userid = 2")
    s.form(AT, {"at": "boiler"})
    s.form(AT, {"at": "press"})
    check(mine()["press"][0] == 1, "what you have joined stays yours, whatever you become")

    page = s.get(G)[2]
    q = int(re.search(r"(\d+) queries", page)[1])
    check(q <= 24, "drawn in two dozen queries or fewer", q)
    sql("UPDATE users SET jail = 9, energy = 40 WHERE userid = 2")
    page = s.get(G)[2]
    was = mine()
    s.form(G, {"stat": "Strength", "amnt": "4"})
    check("Jail Gym" in page and "class='floor" not in page and "class='play yours'" not in page and mine() == was and num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'gym'") == 6004, "in jail there is the jail gym and nothing else, and it is nobody's gym")

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
