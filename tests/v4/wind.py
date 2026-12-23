#!/usr/bin/env python3
"""Second wind: the rules with the clock in our own hands (wind_engine.php), then the gym, and taking it from several browsers at once."""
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


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


r = subprocess.run(["php", "tests/v4/wind_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "clock done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too

G = "/gym.php"
with Server(int(os.environ.get("MCC_TEST_PORT", 8196))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    sql("UPDATE users SET energy = 0, maxenergy = 100, jail = 0, hospital = 0 WHERE userid = 2; REPLACE INTO v4_second_wind VALUES (2, 40.5)")
    page = s.get(G)[2]
    check("40 of 100 saved" in page and "Use it <i>+40</i>" in page, "the gym says what is saved")
    s.get(G, {"wind": 1, "verf": "nope"})
    check(num("SELECT energy FROM users WHERE userid = 2") == 0, "a forged form takes nothing")
    ready, out = [], []
    for _ in range(4):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, re.search(r"class='play gym-wind'><input type='hidden' name='verf' value='([^']+)'", b.get(G)[2]).group(1)))
    gate = threading.Barrier(len(ready))

    def go(b, key):
        gate.wait()
        out.append(b.get(G, {"wind": 1, "verf": key})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT energy FROM users WHERE userid = 2") == 40 and sum("shake your arms out" in x for x in out) == 1, "four browsers at once take it once", [len(x) for x in out])
    sql("UPDATE users SET energy = maxenergy WHERE userid = 2; UPDATE v4_second_wind SET kept = 12 WHERE userid = 2")
    page = s.get(G)[2]
    check("Your energy is full</button>" in page, "with a full bar there is nothing to press")
    q = int(re.search(r"(\d+) queries", page)[1])
    check(q <= 24, "the gym is drawn in two dozen queries or fewer", q)

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
