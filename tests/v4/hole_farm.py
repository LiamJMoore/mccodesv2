#!/usr/bin/env python3
"""What medals, the season and the board count, when somebody has bought it by the armful or asks for it several times at once
(engine/Progress.php, engine/mods/Bounties.php).  The parts that need no page are in hole_farm_engine.php.

    python3 tests/v4/hole_farm.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)
"""
import datetime
import os
import shutil
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, config, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(r[0][0]) if r and r[0][0] != "NULL" else 0


class Held:
    """A third hand on the same rows: begins, runs the statement given, and keeps what it locked until release()."""

    def __init__(self, statement):
        c = config()
        client = shutil.which("mariadb") or shutil.which("mysql")
        self.p = subprocess.Popen([client, "-h", c["hostname"], "-u", c["username"], f"-p{c['password']}", c["database"], "-N", "-B", "--unbuffered"],
                                  stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, text=True)
        self.say("START TRANSACTION", statement, "SELECT 'held'")
        while self.p.stdout.readline().strip() != "held":
            if self.p.poll() is not None:
                raise RuntimeError("the lock could not be taken")

    def say(self, *statements):
        self.p.stdin.write("".join(s + ";\n" for s in statements))
        self.p.stdin.flush()

    def release(self, end="COMMIT"):
        self.say(end)
        self.p.stdin.close()
        self.p.wait(20)


def waiting(sign):
    """how many of this game's own statements have been standing in the database, by a piece of their text"""
    db = config()["database"]
    return sum(sign in "\t".join(r[7:]) for r in sql("SHOW FULL PROCESSLIST") if len(r) > 7 and r[3] == db and r[4] != "Sleep" and "PROCESSLIST" not in r[7])


def together(calls, held, sign):
    """start all of these against a held row and let go when every one of them stands before it; what each gave back, and whether all of them stood there"""
    out = [""] * len(calls)

    def go(i, call):
        out[i] = call()
    ts = [threading.Thread(target=go, args=(i, c)) for i, c in enumerate(calls)]
    [t.start() for t in ts]
    stood, end = False, time.time() + 12
    while not stood and time.time() < end and any(t.is_alive() for t in ts):
        stood = waiting(sign) >= len(calls)
        stood or time.sleep(0.05)
    held.release()
    [t.join() for t in ts]
    return out, stood


def side_door(code):
    """a line of PHP inside the game. A page would write to the row of whoever asks for it first, and the test server may stand two of them behind one another"""
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); echo " + code + ";", ROOT], capture_output=True, text=True, cwd=ROOT, errors="replace")
    return (r.stdout + r.stderr).strip()


def place():
    return side_door("bounty_place(2, 3, 10000) ?? 'placed'")


def bought():
    return side_door("progress_add(2, 'shop_buy', 20)")


def board():
    print("Several posters at once")
    sql("DELETE FROM v3_bounties")
    sql("UPDATE users SET signedup = 1, level = 20, money = 1000000 WHERE userid IN (2, 3, 4)")
    for _ in range(9):
        sql("INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status, ends) VALUES (4, 2, 10000, 0, 1, 'open', 4000000000)")
    out, stood = together([place] * 3, Held("SELECT userid FROM users WHERE userid = 2 FOR UPDATE"), "FOR UPDATE")
    check(stood, "three hands before the same board", out)
    n = num("SELECT COUNT(*) FROM v3_bounties WHERE placer = 2 AND status = 'open'")
    check(n == 10, "the tenth goes up, and no eleventh", n)
    check(num("SELECT money FROM users WHERE userid = 2") == 1000000 - 11000, "and only what hangs there is paid for", sql("SELECT money FROM users WHERE userid = 2"))
    check(sum("already have 10 bounties out" in o for o in out) == 2, "the others are told why", out)

    # the price is bought down while another of the same is on its way up
    sql("DELETE FROM v3_bounties")
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    sql("INSERT INTO v3_bounties (id, target, placer, amount, anonymous, placed, status, ends) VALUES (900, 3, 2, 10000, 0, 1, 'open', 4000000000)")
    held = Held("SELECT userid FROM users WHERE userid = 2 FOR UPDATE; UPDATE v3_bounties SET status = 'bought', closed = UNIX_TIMESTAMP() WHERE id = 900")
    out, stood = together([place], held, "FOR UPDATE")
    check(stood and num("SELECT COUNT(*) FROM v3_bounties WHERE status = 'open'") == 0 and num("SELECT money FROM users WHERE userid = 2") == 1000000, "a price just taken down does not go straight up again", out)
    check("price of yours taken down" in out[0], "and it says when it may", out)


def counter():
    print("Several purchases at once")
    today = datetime.date.today().isoformat()
    for t in ("v3_perk_uses", "v3_progress", "v3_achievements", "v3_season"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'shop_buy', 100)")
    out, stood = together([bought] * 3, Held(f"INSERT INTO v3_perk_uses (userid, day, perk, uses) VALUES (2, '{today}', 'shop_buy:counts', 0)"), "v3_perk_uses")
    check(stood, "three purchases before the same page of the book", out)
    check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'shop_buy'") == 160, "all of them are on the record")
    check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'shop_buy:counts'") == 125, "and what was there before, with twenty-five of today's, goes towards the medal", sql("SELECT stat, amount FROM v3_progress WHERE userid = 2"))
    check(num("SELECT SUM(xp) FROM v3_season WHERE userid = 2") == 50, "as it does for the season", sql("SELECT xp FROM v3_season WHERE userid = 2"))


def pages(s):
    print("What the pages say")
    body = s.get("/achievements.php")[2]
    check("counting the first 25 of each day, and reach level 10" in body and "125 of 500" in body, "a medal says what counts, and how much of it there is")
    check(":counts" not in body + s.get("/record.php")[2], "and nothing of how it is kept shows")
    check("up to 50 a day" in s.get("/ladders.php")[2], "the week's ladder says what a day holds")
    body = s.get("/season.php")[2]
    check("up to 50 a day" in body and "up to 100 a day" in body and "up to 300 a day" in body, "the season says what a day holds")


def main():
    r = subprocess.run(["php", "-d", "display_errors=1", "tests/v4/hole_farm_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.rstrip())
    check(r.returncode == 0, "hole_farm_engine.php passes", r.stderr or r.stdout[-300:])
    sql("UPDATE users SET jail = 0, hospital = 0, lastip = '127.0.0.1', level = 5, signedup = 1")
    board()
    left = 86400 - (time.time() - time.mktime(datetime.date.today().timetuple()))
    left < 40 and time.sleep(left + 1)                          # a day must not end in the middle of this
    counter()
    with Server(int(os.environ.get("MCC_TEST_PORT", 18099))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        pages(s)
    print("\nEverything passed." if not failed else f"\n{failed} failed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
