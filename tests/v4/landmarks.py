#!/usr/bin/env python3
"""The landmarks: the rules (landmarks_engine.php), then the page in every city, and pressing things from several browsers at once."""
import gzip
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
PAGE = "/landmark.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def key(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def together(srv, form, times=4):
    """The same form sent by several browsers of one player at the same moment."""
    ready, out = [], []
    for _ in range(times):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, key(b.get(PAGE)[2])))
    gate = threading.Barrier(times)

    def go(b, k):
        gate.wait()
        out.append(b.get(PAGE, {**form, "verf": k})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


r = subprocess.run(["php", "tests/v4/landmarks_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "landmarks done" in r.stdout else max(1, r.stdout.count("FAIL"))

with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    sql("DELETE FROM v4_landmarks; DELETE FROM v4_landmark_marks; DELETE FROM v4_landmark_places; DELETE FROM v3_perks WHERE userid = 2 AND perk = 'landmark'; DELETE FROM v3_progress WHERE userid = 2 AND stat = 'landmarks'")
    sql("UPDATE users SET level = 20, money = 1000000, jail = 0, hospital = 0, hp = 100, maxhp = 100 WHERE userid = 2")
    odd, seen, big = [], set(), 0
    for c in range(1, 16):
        sql(f"UPDATE users SET location = {c} WHERE userid = 2")
        code, _, page = s.get(PAGE)[:3]
        name = re.search(r"<h3>([^<]+)</h3>", page)
        seen.add(name.group(1) if name else "")
        big = max(big, len(gzip.compress(page.encode("latin-1", "replace"))))
        if code != 200 or "lm-scene" not in page or "class='lm-card'" not in page or re.search(r"Warning|Fatal error", page):
            odd.append((c, code))
    check(not odd and len(seen) == 15, "every city has a page of its own, and one of the owner's has the milestone", (odd, seen))
    check(big < 24000, f"and none is heavy ({big} bytes)")

    sql("UPDATE users SET location = 9 WHERE userid = 2")
    s.get(PAGE, {"do": "send", "v": 1, "verf": "nope"})
    check(num("SELECT COUNT(*) FROM v4_landmarks WHERE userid = 2") == 0 and num("SELECT money FROM users WHERE userid = 2") == 1000000, "a forged form does nothing")
    together(srv, {"do": "send", "v": 1})
    paid = 1000000 - num("SELECT money FROM users WHERE userid = 2")
    check(num("SELECT uses FROM v4_landmarks WHERE userid = 2 AND city = 9") == 1 and paid > 0, "four browsers send one tub down")
    sql("UPDATE v4_landmarks SET state = '{\"at\":1000,\"props\":1}', ready = 1 WHERE userid = 2")
    check("Your tub is full" in s.get("/monorail.php")[2], "the list of stops says what is waiting, and where")
    money = num("SELECT money FROM users WHERE userid = 2")
    out = together(srv, {"do": "wind"})
    got = num("SELECT money FROM users WHERE userid = 2") - money
    check(got > paid and num("SELECT uses FROM v4_landmarks WHERE userid = 2 AND city = 9") == 2 and sum("Full to the brim" in o for o in out) == 1, "and wind it up once", got)

    sql("UPDATE users SET location = 12 WHERE userid = 2")
    together(srv, {"do": "begin"})
    check(num("SELECT tries FROM v4_landmark_marks WHERE userid = 2") == 1, "one go begins")
    page = s.get(PAGE)[2]
    check("hid" not in re.findall(r"<section class='lm .*?</section>", page, re.S)[0].replace("hidden", "") and "How it is done" in page, "the page does not give away where the barge is")
    together(srv, {"do": "move", "v": 20, "n": 0})
    run = sql("SELECT run FROM v4_landmark_marks WHERE userid = 2")[0][0]
    check('"n":1' in run and "Short" in s.get(PAGE)[2], "and one shell is fired", run)

    sql("UPDATE users SET location = 6, username = '<i>player1' WHERE userid = 2")
    k = key(s.get(PAGE)[2])
    page = s.get(PAGE, {"do": "light", "v": 2, "n": 99999999, "verf": k})[2]
    check("Up in lights" in page and "<i>player1" not in page.lower() and "&lt;I&gt;PLAYER1" in page, "a name goes up on the sign as it is written")
    sql("UPDATE users SET username = 'player1' WHERE userid = 2")
    check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'landmarks'") == 3 and "<b>3</b> of" in page, "three places are three stamps")

    sql("UPDATE users SET jail = 10 WHERE userid = 2")
    s.get(PAGE, {"do": "light", "v": 1, "n": 99999999, "verf": k})
    check("lm-scene" not in s.get(PAGE)[2] and num("SELECT total FROM v4_landmark_places WHERE city = 6") == 1, "nobody sees the sights from a cell")
    sql("UPDATE users SET jail = 0, location = 1 WHERE userid = 2")
    page = s.get("/monorail.php")[2]
    check(page.count("class='stop-mark'") >= 2, "every stop on the line says what is there")

    check("postmarks" in s.get("/plates.php")[2], "the nameplate for all fourteen is on the wall")
print("landmarks: " + ("all passed" if failed == 0 else f"{failed} FAILED"))
sys.exit(1 if failed else 0)
