#!/usr/bin/env python3
"""LMCodes: the city's clock: clock.php, who winds it when it is not there, and what the staff page says.  python3 tests/v4/clock.py  (needs a fresh game from tools/dev/setup.php)"""
import concurrent.futures as cf
import os
import re
import subprocess
import sys
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def setting(name, value=None):
    if value is None:
        return one(f"SELECT conf_value FROM settings WHERE conf_name = '{name}'")
    sql(f"UPDATE settings SET conf_value = '{value}' WHERE conf_name = '{name}'")


def cli(*args, script="clock.php"):
    r = subprocess.run(["php", script, *args], cwd="/", capture_output=True, text=True, errors="replace") if script.startswith("/") else subprocess.run(["php", os.path.join(ROOT, script), *args], cwd="/", capture_output=True, text=True, errors="replace")
    return r.returncode, r.stdout + r.stderr


CODE = re.search(r"'code' => '([^']+)'", open(os.path.join(ROOT, "config.php"), encoding="latin-1").read()).group(1)
SAID = r"^\d\d:\d\d:\d\d, \d+ ms: \d+ turns for residents, \d+ told\n$"
WRONG = "SELECT (SELECT COUNT(*) FROM v4_faults) + (SELECT COUNT(*) FROM logs_cron_fails)"


def everything_due():
    """A game nobody has opened for a while: lots, a war, a lottery and a week that are over, ten minutes in jail, shares standing still"""
    global began
    began = int(time.time())                    # prices move on the five minutes: what is due next is measured from here, not from whenever it is looked at
    sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 7 MINUTE WHERE name = 'minute-1'")
    for name, value in (("engine_lotto_day", "2026-01-01"), ("engine_auction_due", 0), ("engine_war_due", 0), ("engine_bounty_due", 0), ("engine_stock_tick", int(time.time()) // 900 - 3), ("engine_coin_due", 0), ("engine_city_due", 0), ("engine_resident_due", 0)):
        setting(name, value)
    now = int(time.time())
    sql("DELETE FROM v3_auctions; DELETE FROM v4_wars; DELETE FROM gangs; DELETE FROM v4_resident_gangs; DELETE FROM v3_lottery_tickets" if one("SHOW TABLES LIKE 'v3_lottery_tickets'") else "DELETE FROM v3_auctions; DELETE FROM v4_wars; DELETE FROM gangs; DELETE FROM v4_resident_gangs")
    sql("UPDATE users SET money = 0, jail = 10, hospital = 0, laston = 0; DELETE FROM inventory WHERE inv_userid = 3; DELETE FROM v3_loans")
    sql(f"INSERT INTO v3_auctions (seller, item, qty, start_bid, bid, bidder, ends, status, created) SELECT 2, (SELECT MIN(itmid) FROM items), 1, 100, 100, 3, {now - 60}, 'open', {now - 4000} FROM seq_1_to_40")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangAMENT, gangRESPECT, gangCAPACITY, gangPRESIDENT) VALUES (901, 'Ones', '', '', 100, 5, 2), (902, 'Twos', '', '', 100, 5, 3)")
    sql(f"INSERT INTO v4_wars (id, a, b, a_name, b_name, started, ends, stake, met, a_score, b_score) VALUES (77, 901, 902, 'Ones', 'Twos', {now - 90000}, {now - 60}, 1000, 1, 5, 3)")


def all_done():
    """What is not as it should be after one run"""
    bad = []
    n = int(one("SELECT COUNT(*) FROM v3_auctions WHERE status = 'sold'"))
    if n != 40:
        bad.append(f"{n} lots sold")
    if int(one("SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 3")) != 40:
        bad.append("goods " + str(sql("SELECT inv_itemid, inv_qty FROM inventory WHERE inv_userid = 3")))
    if int(one("SELECT money FROM users WHERE userid = 2")) != 40 * 95:
        bad.append("the seller has " + one("SELECT money FROM users WHERE userid = 2"))
    if one("SELECT CONCAT(state, how) FROM v4_wars WHERE id = 77") != "atime" or one("SELECT gangMONEY FROM gangs WHERE gangID = 901") != "2000" or one("SELECT gangMONEY FROM gangs WHERE gangID = 902") != "0":
        bad.append("the war " + str(sql("SELECT state, how FROM v4_wars")) + str(sql("SELECT gangID, gangMONEY FROM gangs")))
    if one("SELECT GROUP_CONCAT(DISTINCT jail) FROM users WHERE userid IN (2, 3, 4)") not in ("3", "2"):
        bad.append("jail " + str(one("SELECT GROUP_CONCAT(jail) FROM users WHERE userid IN (2, 3, 4)")))
    if setting("engine_lotto_day") != one("SELECT CURDATE()") or int(setting("engine_stock_tick")) < began // 900:
        bad.append("the lottery or the shares")
    if int(setting("engine_city_due")) <= began or int(setting("engine_coin_due")) <= began:
        bad.append("the weather or the coins")
    return bad


sql("DELETE FROM v4_faults; DELETE FROM logs_cron_fails")
setting("resident_target", 30)
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    s = Session(srv.base)

    # the door
    check([s.get(f"/clock.php{q}")[0] for q in ("", "?code=", "?code=nope", "?code[]=1", "?code[]=" + CODE)] == [403] * 5 and setting("engine_clock_at") == "0", "it wants its code, and does nothing without it")
    check(cli()[1] == "Access denied\n" and cli("code=nope")[1] == "Access denied\n", "from the command line too")
    code, _, body = s.get("/crons/CronHandler.php?cron=minute-1&code=" + CODE)
    check(code == 410 and "Fetch clock.php" in body and CODE not in body, "the old address says where to go, and no longer says nothing", (code, body[:200]))

    # one line and nobody in the game
    for how in ("cli", "http"):
        everything_due()
        rc, said = cli("code=" + CODE) if how == "cli" else (lambda r: (0 if r[0] == 200 else r[0], r[2]))(s.get("/clock.php?code=" + CODE))
        check(rc == 0 and re.match(SAID, said) is not None, f"{how}: it says one line", said)
        bad = all_done()
        check(bad == [], f"{how}: with nobody there lots close and are paid, a war ends, minutes missed are made up, the lottery is drawn, and shares, coins and weather move", bad)
        check(one(WRONG) == "0", "and nothing went wrong behind it", sql("SELECT page, what FROM v4_faults") + sql("SELECT cron, method, message FROM logs_cron_fails"))
    check(int(one("SELECT COUNT(*) FROM v4_residents WHERE state = 1")) > 0 and time.time() - int(setting("engine_clock_at")) < 30, "people have moved in, and it is noted that it ran")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_middle'")
    # an empty game, with every due time in the past
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name LIKE 'engine\\_%\\_due' AND conf_value <> '0' AND conf_name <> 'engine_grid_due'")          # the power market works by the half hour, and has had this one
    cli("code=" + CODE)
    cli("code=" + CODE)
    late = [r[0] for r in sql(f"SELECT conf_name FROM settings WHERE conf_name LIKE 'engine\\_%\\_due' AND conf_value = '1'")]
    check(late == [], "every clock of the city has been wound", late)
    check(one(WRONG) == "0", "each of them with nobody there", sql("SELECT page, what FROM v4_faults") + sql("SELECT cron, method, message FROM logs_cron_fails"))

    # beside players' pages
    players = [Session(srv.base) for _ in range(3)]
    check([p.login(f"player{i + 1}", f"playerpass{i + 1}")[0] for i, p in enumerate(players)] == [True] * 3, "three players come in")
    for again in range(2):
        everything_due()
        sql("UPDATE v4_residents SET due = 1")
        with cf.ThreadPoolExecutor(8) as pool:
            jobs = [pool.submit(cli, "code=" + CODE) for _ in range(2)] + [pool.submit(s.get, "/clock.php?code=" + CODE)] + [pool.submit(p.get, page) for p, page in zip(players, ("/index.php", "/auction.php", "/gangwars.php"))]
            got = [j.result() for j in jobs]
        cli("code=" + CODE)                                       # whatever was somebody else's a moment ago
        bad = [b for b in all_done() if not b.startswith("jail")]
        check(bad == [] and [g[0] for g in got[3:]] == [200] * 3, "three clocks and three pages at once: each thing is done once", (bad, [g[0] for g in got]))
        check(all(re.match(SAID, x) or x == "The last one is still at it\n" for x in (got[0][1], got[1][1], got[2][2])), "a second clock leaves the first to it", [g[1] for g in got[:2]])
    check(one(WRONG) == "0", "and nothing went wrong behind those either", sql("SELECT page, what FROM v4_faults") + sql("SELECT cron, method, message FROM logs_cron_fails"))

    # without it: an open tab winds the residents
    hour = subprocess.run(["php", "-r", "echo date('G');"], capture_output=True, text=True).stdout
    sql(f"UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE v4_residents SET due = 1, starts = {hour}")
    due = lambda: int(one("SELECT COUNT(*) FROM v4_residents WHERE state = 1 AND due = 1"))  # noqa: E731
    p = players[0]
    setting("engine_resident_due", int(time.time()) + 600)
    before = due()
    p.get("/live.php")
    check(before > 10 and due() == before, "before the round is due an open tab does nothing")
    setting("engine_resident_due", 0)
    code, _, body = p.get("/live.php")
    check(code == 200 and '"ok":true' in body and 1 <= before - due() <= 8 and time.time() < int(setting("engine_resident_due")) <= time.time() + 11, "then it gives a few of them their turn, and the next look is soon", (code, body[:80], before - due(), setting("engine_resident_due")))
    before = due()
    p.get("/live.php")
    check(due() == before, "a second tab at the same moment does not")
    setting("engine_resident_due", 0)
    setting("use_timestamps_over_crons", 0)
    p.get("/live.php")
    p.get("/index.php")
    check(due() == before, "nor any page, when the server is said to do it")
    setting("use_timestamps_over_crons", 1)
    # the minute's jobs and the round fall due together, as they do in every minute of a quiet game
    sql("UPDATE v4_residents SET due = 4000000000 WHERE due = 1; UPDATE v4_residents SET due = 1 WHERE state = 1 LIMIT 5; UPDATE settings SET conf_value = JSON_REMOVE(conf_value, '$.step') WHERE conf_name = 'resident_marks'; UPDATE cron_times SET last_run = NOW() - INTERVAL 2 MINUTE WHERE name = 'minute-1'")
    setting("engine_resident_due", 0)
    p.get("/live.php")
    check(due() < 5 and '"step"' in setting("resident_marks"), "an open tab that has the minute's jobs to do as well still gives the residents a proper round, with their gangs' and companies' business in it",(due(), setting("resident_marks")))
    sql("UPDATE v4_residents SET due = 1; UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    setting("engine_resident_due", 0)
    before = due()
    sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 2 MINUTE WHERE name = 'minute-1'")
    code, _, body = p.get("/index.php")
    check(code == 200 and "player1" in body and due() in (before, before - 1), "where a page cannot be sent first, it gives one of them a turn at most", before - due())
    sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 2 MINUTE WHERE name = 'minute-1'")
    before = due()
    cli("cron=minute-1", "code=" + CODE, script="crons/CronHandler.php")
    check(due() < before - 1 or due() == 0, "the old line for every minute still winds them", (before, due()))
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    setting("engine_resident_due", 4000000000)

    # what staff are told
    check(p.get("/staff_residents.php")[0] == 403, "players do not see the staff page")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    body = a.get("/staff_residents.php")[2]
    check("The server winds it" in body and "clock.php" in body and CODE in body and "* * * * *" in body and "&gt;/dev/null 2&gt;&amp;1" in body, "an administrator sees that it runs, and the line")
    line = re.search(r"\* \* \* \* \* (.*?)</pre>", body).group(1)
    line = line.replace("&#039;", "'").replace("&apos;", "'").replace("&gt;", ">").replace("&amp;", "&").replace(">/dev/null 2>&1", "")
    r = subprocess.run(["sh", "-c", line], cwd="/", capture_output=True, text=True)
    check(re.match(SAID, r.stdout) is not None, "and the line works as it is given", (line, r.stdout, r.stderr))
    body = a.get("/staff_health.php")[2]
    check("The city goes on with nobody in it" in body and CODE not in body, "the health page says so too, without the code")
    setting("engine_clock_at", int(time.time()) - 7200)
    sql(f"UPDATE v4_residents SET due = {int(time.time()) - 1200}")
    body = a.get("/staff_health.php")[2]
    check("clock.php has stopped: it last ran 2 hours ago" in body, "when it stops, that is said")
    body = a.get("/staff_residents.php")[2]
    check("Only visitors wind it" in body and "has stopped" in body and f"{int(one('SELECT COUNT(*) FROM v4_residents WHERE state = 1'))}</b> due for a turn now" in body, "and how many are waiting")
    setting("resident_target", 1000)
    check("1,000 residents want more than that" in a.get("/staff_residents.php")[2] and "value='1000'" in a.get("/staff_residents.php")[2].replace('"', "'"), "a thousand are allowed on any host, with a word about it")
    # more than a thousand only with the timer
    def ask(n):
        page = a.get("/staff_residents.php")[2]
        form = next(f for f in re.findall(r"<form.*?</form>", page, re.S) if "target" in f)
        a.get("/staff_residents.php", {"do": "target", "target": n, "verf": re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", form).group(1)})
        return setting("resident_target"), re.sub(r"<[^>]+>", " ", page)
    consts = dict(re.findall(r"const (MCC_RESIDENT_MOST(?:_ALONE)?) = (\d+);", open(os.path.join(ROOT, "engine", "mods", "Residents.php"), encoding="latin-1").read()))
    most, alone = int(consts["MCC_RESIDENT_MOST"]), int(consts["MCC_RESIDENT_MOST_ALONE"])
    got = ask(most)
    check(got[0] == str(alone) == "1000" and f"0 to {alone}." in got[1] and f"Up to {most:,} can be set while clock.php runs by itself" in got[1], "while clock.php is not running the staff page sets no more, and says what would let it", got[0])
    setting("engine_clock_at", int(time.time()))
    got = ask(most + 9999)
    check(got[0] == str(most) and f"0 to {most}." in got[1] and "only for a host that runs clock.php by itself" in got[1], "while it runs ten thousand can be set, and no more", got[0])
    setting("engine_clock_at", int(time.time()) - 7200)
    check([ask(most)[0], ask(1500)[0], ask(1800)[0], ask(900)[0], ask(1500)[0]] == [str(most), "1500", "1500", "900", "1000"], "when it stops the number there is stays, and can only come down")
    # a host whose timer comes round every five minutes
    page = a.get("/staff_residents.php")[2]
    a.get("/staff_residents.php", {"do": "move", "verf": re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", next(f for f in re.findall(r"<form.*?</form>", page, re.S) if re.search(r"value=['\"]move", f))).group(1)})
    took = []
    for ago in (300, 60):
        sql(f"UPDATE v4_residents SET due = 1, starts = {hour}")
        setting("engine_clock_at", int(time.time()) - ago)
        took.append(int(re.search(r"(\d+) turns", cli("code=" + CODE)[1]).group(1)))
    check(took[0] > 80 >= took[1] > 0, "a timer that comes every five minutes gives five minutes' worth of turns, and one that comes every minute gives one", took)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"Residents:|PHP (Warning|Fatal|Deprecated)", log), "nothing in the server's log", [x for x in log.splitlines() if re.search(r"Residents:|PHP (Warning|Fatal|Deprecated)", x)][:3])
    check(CODE not in str(sql("SELECT * FROM v4_faults")) + str(sql("SELECT * FROM v4_slow")), "and the code is written down nowhere")

sql("DELETE FROM v4_residents; DELETE FROM users WHERE user_level = 0 AND username LIKE '%(resident)'; DELETE FROM v4_wars; DELETE FROM gangs; DELETE FROM v4_resident_gangs; UPDATE users SET gang = 0, jail = 0")
r = subprocess.run(["php", "tests/v4/clock_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "clock_engine.php passes", r.stderr or r.stdout[-300:])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
