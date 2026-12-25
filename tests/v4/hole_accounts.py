#!/usr/bin/env python3
"""One person with several accounts: what is made for each account must not be made again for each name somebody goes by
(engine/mods/Accounts.php, Loan.php, Daily.php, Guide.php, Syndicate.php, GangHq.php, Turf.php).  The parts that need no page are in hole_accounts_engine.php.

    python3 tests/v4/hole_accounts.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)
"""
import datetime
import http.client
import os
import re
import shutil
import subprocess
import sys
import threading
import time
import urllib.request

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


class From(urllib.request.HTTPHandler):
    """a browser at another address: this machine answers to all of 127.*, and only 127.0.0.1 says nothing about who somebody is"""

    def __init__(self, ip):
        super().__init__()
        self.ip = ip

    def http_open(self, req):
        return self.do_open(lambda host, **k: http.client.HTTPConnection(host, source_address=(self.ip, 0), **k), req)


def browser(srv, ip, name=""):
    s = Session(srv.base)
    s.open = urllib.request.build_opener(From(ip), urllib.request.HTTPCookieProcessor(s.jar), type("Stay", (urllib.request.HTTPRedirectHandler,), {"redirect_request": lambda *a: None})()).open
    name and s.login(name, name.replace("player", "playerpass"))
    return s


def race():
    print("Two names, one hand, both at once")
    for t in ("v3_loans", "v3_daily", "v4_marks", "v4_household_members", "v3_progress", "v3_achievements"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 0, crystals = 0, level = 5, signedup = 1, lastip = '198.51.100.7', lasthome = '198.51.100.7' WHERE userid IN (2, 3)")
    out, stood = together([lambda: side_door("loan_take(2, 25000, 5) ?? 'lent'"), lambda: side_door("loan_take(3, 25000, 5) ?? 'lent'")],
                          Held("SELECT userid FROM v3_loans WHERE userid IN (2, 3) FOR UPDATE"), "INTO `v3_loans`")
    check(stood, "two in front of the loan shark", out)
    check(sorted(o == "lent" for o in out) == [False, True] and num("SELECT COUNT(*) FROM v3_loans") == 1 and num("SELECT SUM(money) FROM users WHERE userid IN (2, 3)") == 25000, "one of them has a loan", out)

    sql("UPDATE users SET money = 0 WHERE userid IN (2, 3)")
    sql("INSERT INTO v3_daily (userid, last_claim, streak, best, claims, spares) VALUES (2, '2031-02-28', 6, 6, 6, 0), (3, '2031-02-28', 6, 6, 6, 0)")
    whole = int(side_door("daily_reward(7, 5)['money']"))
    out, stood = together([lambda: side_door("daily_claim(2, 5, '2031-03-01')['money']"), lambda: side_door("daily_claim(3, 5, '2031-03-01')['money']")],
                          Held("SELECT userid FROM v3_daily WHERE userid IN (2, 3) FOR UPDATE"), "INTO `v3_daily`")
    check(stood, "two with a hand out for the envelope", out)
    check(sorted(out) == sorted([str(whole), str(whole // 10)]), "one has it, and the other what is left", out)

    twelve = list(range(2, 14))
    for t in ("v4_guide", "v3_progress"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 0, crystals = 0, level = 3, laston = UNIX_TIMESTAMP(), lastip = '198.51.100.7', lasthome = '198.51.100.7' WHERE userid BETWEEN 2 AND 13")
    side_door("(function () { global $db; foreach (MCC_GUIDE_STEPS as $s) { $s['stat'] !== 'level' && $db->exec('INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) SELECT `userid`, ?, ? FROM `users` WHERE `userid` BETWEEN 2 AND 13', [$s['stat'], $s['need']]); } })()")
    whole, gold = [int(x) for x in side_door("array_sum(array_column(MCC_GUIDE_STEPS, 'pay')) . ' ' . MCC_GUIDE_CRYSTALS").split()]
    out, stood = together([lambda n=n: side_door(f"json_encode(guide_collect($db->row('SELECT * FROM `users` WHERE `userid` = {n}')))") for n in twelve],
                          Held("SELECT userid FROM users WHERE userid BETWEEN 2 AND 13 FOR UPDATE"), "FOR UPDATE")
    check(stood, "twelve newcomers at one address collect together", out)
    paid = [(int(r[0]), int(r[1])) for r in sql("SELECT money, crystals FROM users WHERE userid BETWEEN 2 AND 13")]
    check(all(re.fullmatch(r"\{.*\}", o) for o in out) and num("SELECT COUNT(*) FROM v4_guide WHERE step = 'all'") == 12, "and nobody is turned away by the others", out)
    check(sum(g for _, g in paid) == gold and sum(m for m, _ in paid) == whole + 11 * (whole // 10), "each thing on the list is paid for in full once, and the gold once", paid)

    crowd = list(range(2, 15))
    sql("DELETE FROM v3_loans")
    sql("DELETE FROM v3_progress")
    sql("UPDATE users SET level = 5, signedup = 1, laston = UNIX_TIMESTAMP(), lastip = '198.51.100.7', lasthome = '198.51.100.7' WHERE userid BETWEEN 2 AND 14")
    sql("INSERT INTO v3_loans (userid, principal, taken, due) SELECT userid, 500, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 86400 FROM users WHERE userid BETWEEN 2 AND 5")
    out, stood = together([lambda n=n: side_door(f"loan_take({n}, 500, 5) ?? 'lent'") for n in crowd[4:8]], Held("SELECT userid FROM users WHERE userid BETWEEN 2 AND 14 FOR UPDATE"), "FOR UPDATE")
    check(stood and out.count("lent") == 1 and num("SELECT COUNT(*) FROM v3_loans") == 5, "four of a crowd ask him for the last of what he lends there, and one has it", out)
    for t in ("v3_loans", "v4_guide", "v3_progress"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET lastip = '127.0.0.1', lasthome = '' WHERE userid > 3")


    for t in ("v4_hall_votes", "v4_hall_candidates", "v3_progress"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET location = 1 WHERE userid IN (2, 3, 4)")
    noon = 1930564800                                           # a Thursday
    week = side_door(f"hall_next_week({noon})")
    sql(f"INSERT INTO v4_hall_candidates (week, userid, city, pledge, policy, deposit, at) VALUES ('{week}', 4, 1, 'Lamps for everybody', 'fights', 0, 1)")
    out, stood = together([lambda: side_door(f"hall_vote(2, 4, {noon}) ?? 'counted'"), lambda: side_door(f"hall_vote(3, 4, {noon}) ?? 'counted'")],
                          Held(f"SELECT userid FROM v4_hall_candidates WHERE week = '{week}' AND userid = 4 FOR UPDATE"), "v4_hall_candidates")
    check(stood, "two in front of the box at City Hall", out)
    check(sorted(o == "counted" for o in out) == [False, True] and num("SELECT COUNT(*) FROM v4_hall_votes") == 1, "one of them has voted", out)
    sql("DELETE FROM v4_hall_votes")
    sql("DELETE FROM v4_hall_candidates")


def pages(srv):
    print("What the pages say")
    for t in ("v3_loans", "v3_daily", "v4_marks"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET lastip = '127.0.0.1', lasthome = ''")
    sql("UPDATE users SET money = 100, level = 1, signedup = UNIX_TIMESTAMP(), jail = 0, hospital = 0 WHERE userid IN (2, 3)")
    s, t = Session(srv.base), Session(srv.base)
    s.login("player1", "playerpass1")
    t.login("player2", "playerpass2")
    s.get("/index.php")
    t.get("/index.php")
    body = s.get("/loanshark.php")[2]
    check("people of level 5 or higher" in body and "Take his money" not in body, "a newcomer is told who he lends to, and has nothing to press")
    sql("UPDATE users SET level = 5 WHERE userid IN (2, 3)")
    check("You are new in town" in s.get("/loanshark.php")[2], "and so is one who has got on quickly")
    sql("UPDATE users SET signedup = 1 WHERE userid IN (2, 3)")
    s.form("/loanshark.php", {"do": "borrow", "amount": "20000"})
    check(num("SELECT principal FROM v3_loans WHERE userid = 2") == 20000, "a player he knows can borrow", num("SELECT principal FROM v3_loans WHERE userid = 2"))
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES (REPEAT('b', 32), 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()), (REPEAT('b', 32), 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
    body = t.get("/loanshark.php")[2]
    check("at your address already" in body and "Take his money" not in body and "household" in body, "the same player by another name is told no before they ask, and who can put it right", body[-600:])
    body = t.form("/loanshark.php", {"do": "borrow", "amount": "20000"})[0][2]
    check("at your address already" in body and num("SELECT COUNT(*) FROM v3_loans") == 1, "and cannot")
    sql("UPDATE v3_daily SET last_claim = '2001-01-01', streak = 0, spares = 0")
    whole = int(side_door("daily_reward(1, 5)['money']"))
    before = t.get("/daily.php")[2]
    check(f"${whole:,}" in before and "at your address" not in before, "the envelope is a whole one while nobody has had theirs")
    s.form("/daily.php", {})
    before = t.get("/daily.php")[2]
    check(f"${whole // 10:,}" in before and f"${whole:,}" not in before and "Somebody at your address" in before and "household" in before, "and when one of them has, the other sees what is left, and why, before they press", re.findall(r"\$[\d,]+", before))
    sql("DELETE FROM v3_daily")
    first, second = s.form("/daily.php", {})[0][2], t.form("/daily.php", {})[0][2]
    check("Day 1 claimed" in first and "at your address" not in first and "Somebody at your address" in second, "and is told why the envelope is thin")
    for table in ("v4_guide", "v3_progress", "v3_achievements"):
        sql(f"DELETE FROM {table}")
    sql("UPDATE users SET level = 1 WHERE userid IN (2, 3)")
    first = side_door("array_key_first(MCC_GUIDE_STEPS)")
    pay = int(side_door("MCC_GUIDE_STEPS[array_key_first(MCC_GUIDE_STEPS)]['pay']"))
    side_door("(function () { global $db; $s = MCC_GUIDE_STEPS[array_key_first(MCC_GUIDE_STEPS)]; foreach ([2, 3] as $id) { $db->run('INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (?, ?, ?)', [$id, $s['stat'], $s['need']]); } })()")
    sql(f"INSERT INTO v4_guide (userid, step, at) VALUES (2, '{first}', UNIX_TIMESTAMP())")
    pages = [t.get(p)[2] for p in ("/index.php", "/helptutorial.php", "/daily.php")]
    due = [re.findall(r"Collect (\$[\d,]+)", p) for p in pages]
    check(all(d and set(d) == {f"${pay // 10:,}"} for d in due[:2]) and f"${pay:,}" not in "".join(due[2]) and all("Somebody at your address was paid" in p for p in pages[:2]), "the list says what it will really pay, and why", due)
    sql("DELETE FROM v4_guide")
    check(re.findall(r"Collect (\$[\d,]+)", t.get("/index.php")[2])[:1] == [f"${pay:,}"], "and the whole of it when nobody was paid before")
    sql("DELETE FROM v3_progress")

    for table in ("gangs", "v4_gang_deeds", "v4_marks", "v4_gang_ops"):
        sql(f"DELETE FROM {table}")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (1, 'Reds', '', 100, 2, 2, 20, '')")
    sql("UPDATE users SET gang = IF(userid BETWEEN 2 AND 11, 1, 0), laston = UNIX_TIMESTAMP(), level = 5")
    sql(f"INSERT INTO v4_gang_deeds (gang, week, userid, stat, amount) VALUES (1, '{side_door('turf_week()')}', 2, 'crimes', 5)")
    house = side_door("implode(' ', array_map(fn (int $n): string => money_formatter((int)round(MCC_SYN_HOUSE * $n * ($p = array_values(array_filter(syn_plans(), fn (array $p): bool => !isset($p['money']) && $p['level'] <= 1))[0])['hours'] / 24 * $p['mult'], -2)), [1, 10]))").split()
    body = s.get("/yourgang.php?action=crimes")[2]
    check(f"up to {house[0]}," in body and f"up to {house[1]}," not in body, "the operations page counts who is about as the night will", (house, re.findall(r"up to \$[\d,]+", body)[:4]))
    sql("DELETE FROM gangs")
    sql("DELETE FROM v4_gang_deeds")
    sql("UPDATE users SET gang = 0")

    sql("UPDATE users SET lastip = '', lasthome = '', lastip_login = '127.0.0.1', lasthome_login = ''")
    one = browser(srv, "127.0.0.9", "player3")
    one.get("/index.php")
    row = sql("SELECT lastip, lasthome, lastip_login, lasthome_login FROM users WHERE userid = 4")[0]
    check(row == ["127.0.0.9"] * 4, "the home is written with the address, at the door and on every page", row)
    made = side_door("(function () { $_SERVER['REMOTE_ADDR'] = '2001:db8:5:6::7'; $id = account_create('Nobody Yet', 'nobodypass1', 'nobody@example.test', 'Male', 100); global $db; return is_int($id) ? implode(' ', $db->row('SELECT `lastip`, `lasthome` FROM `users` WHERE `userid` = ?', [$id])) : $id; })()")
    check(made == "2001:db8:5:6::7 2001:db8:5:6::/64", "and with a new account", made)
    sql("DELETE FROM users WHERE username = 'Nobody Yet'")
    # one browser, and three names one after another: the petition against a Don nobody voted for
    for table in ("v4_hall_recall", "v4_hall_terms", "v4_household_members", "v4_marks"):
        sql(f"DELETE FROM {table}")
    sql("UPDATE users SET level = 5, location = 1, signedup = 1, lastip = '127.0.0.1', lastip_login = '127.0.0.1', money = 20000 WHERE userid IN (2, 3, 4)")
    sql(f"INSERT INTO v4_hall_terms (city, week, userid, votes) VALUES (1, '{side_door('turf_week()')}', 1, 0)")
    one, said = Session(srv.base), []
    for n in (1, 2, 3):
        one.get("/logout.php")
        one.login(f"player{n}", f"playerpass{n}")
        one.get("/index.php")
        said.append(one.form("/cityhall.php?city=1", {"do": "recall"})[0][2])
    check("You signed" in said[0] and all("under your roof has signed" in x for x in said[1:]) and num("SELECT COUNT(*) FROM v4_hall_recall") == 1 and num("SELECT ousted FROM v4_hall_terms WHERE city = 1") == 0,
          "three names in one browser are one name on the petition", (num("SELECT COUNT(*) FROM v4_hall_recall"), num("SELECT ousted FROM v4_hall_terms WHERE city = 1")))
    sql("DELETE FROM v4_hall_recall")
    sql("DELETE FROM v4_hall_terms")

    fund = "SELECT IFNULL(SUM(balance), 0) FROM v4_hall_fund"
    before = num(fund)
    cash = num("SELECT money FROM users WHERE userid = 2")
    body = s.form("/cityhall.php?city=1", {"do": "give", "amount": "-5000"})[0][2]
    check("Nothing given" in body and num("SELECT money FROM users WHERE userid = 2") == cash and num(fund) == before, "a minus sign in the gift box puts nothing in it", (cash - num("SELECT money FROM users WHERE userid = 2"), num(fund) - before))
    s.form("/cityhall.php?city=1", {"do": "give", "amount": "5000"})
    check(num("SELECT money FROM users WHERE userid = 2") == cash - 5000 and num(fund) == before + 5000, "and five thousand puts in five thousand")

    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'resident_power'")
    code, _, body = s.get("/power.php")
    kept = (sql("SELECT conf_value FROM settings WHERE conf_name = 'resident_power'") or [[""]])[0][0]
    check(code == 200 and '"here"' in kept and '"rich"' in kept, "who has the power is counted once, and not again for whoever looks next", kept[:200])

    for table in ("v3_turf", "v4_turf_by", "v4_resident_gangs", "gangs"):
        sql(f"DELETE FROM {table}")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (1, 'Reds', '', 100, 2, 2, 5, '')")
    sql("UPDATE users SET gang = 1 WHERE userid = 2")
    two = [int(r[0]) for r in sql("SELECT cityid FROM cities ORDER BY cityminlevel, cityid LIMIT 2")]
    week = side_door("turf_week()")
    for city, n in zip(two, (40, 12)):
        sql(f"INSERT INTO v3_turf (city, gang, week, points) VALUES ({city}, 1, '{week}', {n})")
        sql(f"INSERT INTO v4_turf_by (week, gang, city, userid, points) VALUES ('{week}', 1, {city}, 2, {n})")
    pays = [int(side_door(f"turf_payout((int)$db->value('SELECT cityminlevel FROM cities WHERE cityid = {c}'))['money']")) for c in two]
    body = s.get("/turf.php")[2]
    check(f"<b>${pays[0]:,}</b><span>and 10 gold" in body and f"<b>${pays[1] // 5:,}</b><span>and 2 gold" in body, "the page says what Monday will pay", (pays, re.findall(r"Pays on Monday</small>.*?gold", body)[:4]))


def main():
    r = subprocess.run(["php", "-d", "display_errors=1", "tests/v4/hole_accounts_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.rstrip())
    check(r.returncode == 0, "hole_accounts_engine.php passes", r.stderr or r.stdout[-300:])
    sql("UPDATE users SET jail = 0, hospital = 0, gang = 0, laston = UNIX_TIMESTAMP()")
    left = 86400 - (time.time() - time.mktime(datetime.date.today().timetuple()))
    left < 40 and time.sleep(left + 1)                          # a day must not end in the middle of this
    race()
    with Server(int(os.environ.get("MCC_TEST_PORT", 18099))) as srv:
        pages(srv)
    print("\nEverything passed." if not failed else f"\n{failed} failed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
