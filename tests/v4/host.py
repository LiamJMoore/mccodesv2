#!/usr/bin/env python3
"""What a cheap host does to a game, and what the game makes of it: a day's jobs stopped half way through, a database that lets nobody in,
a row that somebody holds too long (crons/CronHandler.php, class/class_db_mysqli.php, engine/DbPrepared.php)."""
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "18198"))
CONFIG = os.path.join(ROOT, "config.php")
failed = 0


def check(ok, what, seen=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok else f": {str(seen)[:900]}"), flush=True)
    failed += not ok


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    top = f"$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir({ROOT!r}); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_flush(); global $db, $set, $_CONFIG; $set = get_site_settings(); define('SILENT_CRONS', true);\n"
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return r.stdout + r.stderr


CRONS = "backstage(function (): void { require 'crons/cronless_crons.php'; });"          # as a page does it
FAR = "UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY"


def worker(n):
    return f"(SELECT delta FROM v3_ledger WHERE userid = {n} AND note = 'wages')"


def day():
    print("A day's jobs, stopped half way")
    code = open(CONFIG, encoding="latin-1").read()
    # five hundred people in work, a hundred of them with money in the bank
    sql("INSERT INTO jobs (jID, jNAME, jFIRST, jDESC, jOWNER) VALUES (90, 'Packing', 90, '', '')" if not one("SELECT 1 FROM jobs WHERE jID = 90") else "SELECT 1")
    sql("INSERT INTO jobranks (jrID, jrNAME, jrJOB, jrPAY, jrIQG, jrLABOURG, jrSTRG, jrIQN, jrLABOURN, jrSTRN) VALUES (90, 'Packer', 90, 100, 0, 0, 0, 0, 0, 0)")
    sql("INSERT INTO users (userid, username, login_name, userpass, level, money, user_level, job, jobrank, location, gender, bankmoney, display_pic, staffnotes, voted, user_notepad, energy, maxenergy, will, maxwill, brave, maxbrave, hp, maxhp, daysold)"
        " SELECT 5000 + seq, CONCAT('Packer', seq), CONCAT('packer', seq), 'x', 1, 0, 1, 90, 90, 1, 'Male', IF(seq <= 100, 1000000, -1), '', '', '', '', 12, 12, 100, 100, 5, 5, 100, 100, 0 FROM seq_1_to_500")
    sql("INSERT INTO userstats (userid, strength, agility, guard, labour, IQ) SELECT 5000 + seq, 10, 10, 10, 10, 10 FROM seq_1_to_500")
    sql(FAR + "; UPDATE cron_times SET last_run = DATE(NOW()) - INTERVAL 1 DAY WHERE name = 'day-1'")
    # the process dies while it pays the third lot: as when the host kills it, nothing after that line is run
    out = php("$GLOBALS['n'] = 0; bonus_provide(function (int $id, string $kind): int { if ($kind === 'job_pay' && ++$GLOBALS['n'] === 450) { posix_kill(getmypid(), 9); } return 0; });" + CRONS)
    paid = int(one("SELECT COUNT(*) FROM users WHERE userid > 5000 AND money > 0"))
    check(paid == 400 and one("SELECT COUNT(*) FROM v4_cron_left WHERE method = 'payJobWages'") == "1", "some are paid when it dies, and it is known who", (paid, out[-300:], sql("SELECT * FROM v4_cron_left")))
    check(one("SELECT COUNT(*) FROM users WHERE userid > 5000 AND bankmoney > 1000000") == "0", "and what comes after has not begun")
    php(CRONS)
    check(one("SELECT CONCAT(MIN(money), ' ', MAX(money)) FROM users WHERE userid > 5000") == "100 100", "the next one pays the rest, and nobody twice", one("SELECT CONCAT(MIN(money), ' ', MAX(money)) FROM users WHERE userid > 5000"))
    check(one("SELECT CONCAT(COUNT(*), ' ', COUNT(DISTINCT userid)) FROM v3_ledger WHERE userid > 5000 AND note = 'wages'") == "500 500", "the ledger says the same")
    check(one("SELECT CONCAT(COUNT(DISTINCT bankmoney), ' ', MIN(bankmoney) > 1000000) FROM users WHERE userid BETWEEN 5001 AND 5100") == "1 1" and one("SELECT COUNT(*) FROM v4_cron_left") == "0", "the bank's interest follows, and then nothing is left")
    check(one("SELECT CONCAT(MIN(daysold), ' ', MAX(daysold)) FROM users WHERE userid > 5000") == "1 1", "everybody is one day older")
    bank = one("SELECT bankmoney FROM users WHERE userid = 5001")
    php(CRONS)
    check(one("SELECT bankmoney FROM users WHERE userid = 5001") == bank and one("SELECT MAX(money) FROM users WHERE userid > 5000") == "100", "and the day is not done again")

    print("Several pages at midnight")
    sql("UPDATE cron_times SET last_run = DATE(NOW()) - INTERVAL 2 DAY WHERE name = 'day-1'; UPDATE users SET money = 0 WHERE userid > 5000")
    ts = [threading.Thread(target=php, args=(CRONS,)) for _ in range(5)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one("SELECT CONCAT(MIN(money), ' ', MAX(money)) FROM users WHERE userid > 5000") == "200 200", "two days that were missed are paid once, by one of them", one("SELECT CONCAT(MIN(money), ' ', MAX(money)) FROM users WHERE userid > 5000"))

    print("One of the jobs goes wrong")
    sql("UPDATE cron_times SET last_run = DATE(NOW()) - INTERVAL 1 DAY WHERE name = 'day-1'; UPDATE users SET money = 0 WHERE userid > 5000; RENAME TABLE v4_career TO v4_career_away; DELETE FROM logs_cron_fails")
    php(CRONS)
    check(one("SELECT GROUP_CONCAT(method) FROM logs_cron_fails") == "payJobWages" and one("SELECT GROUP_CONCAT(method) FROM v4_cron_left") == "payJobWages" and one("SELECT bankmoney FROM users WHERE userid = 5001") > bank, "the others are done all the same, staff can see it, and it is kept", sql("SELECT method, message FROM logs_cron_fails"))
    sql("RENAME TABLE v4_career_away TO v4_career")
    php(CRONS)
    check(one("SELECT MAX(money) FROM users WHERE userid > 5000") == "0", "it waits a minute")
    sql("UPDATE v4_cron_left SET due = 0")
    php(CRONS)
    check(one("SELECT CONCAT(MIN(money), ' ', MAX(money)) FROM users WHERE userid > 5000") == "100 100" and one("SELECT COUNT(*) FROM v4_cron_left") == "0", "and then they have their wages")
    sql("INSERT INTO v4_cron_left (method, n, tries) VALUES ('payJobWages', 1, 3); DELETE FROM logs_cron_fails")
    php(CRONS)
    check(one("SELECT CONCAT(message, ' ', (SELECT COUNT(*) FROM v4_cron_left)) FROM logs_cron_fails") == "Given up after three tries. 0", "after three tries it is given up, and says so")
    sql("DELETE FROM logs_cron_fails; " + FAR)

    print("One that others wait for")
    # somebody's course ends today, if the day is counted first
    sql("INSERT INTO courses (crID, crNAME, crDESC, crCOST, crDAYS, crSTR, crGUARD, crLABOUR, crAGIL, crIQ) VALUES (90, 'Packing', '', 0, 1, 0, 0, 0, 0, 0)")
    sql("DELETE FROM coursesdone WHERE userid = 5001; UPDATE users SET course = 90, cdays = 1, daysold = 0 WHERE userid = 5001; UPDATE cron_times SET last_run = DATE(NOW()) - INTERVAL 1 DAY WHERE name = 'day-1'; UPDATE users SET money = 0 WHERE userid > 5000")
    sql("ALTER TABLE users RENAME COLUMN mailban TO mailban_away")
    php(CRONS)
    sql("ALTER TABLE users RENAME COLUMN mailban_away TO mailban")
    left = one("SELECT GROUP_CONCAT(method ORDER BY id) FROM v4_cron_left WHERE due > 0")
    check((left or "").startswith("updateDailyTicks,processCourses") and "patronDay" in left and one("SELECT course > 0 FROM users WHERE userid = 5001") == "1", "when the day could not be counted, what goes by the count waits as well", left)
    sql("UPDATE v4_cron_left SET due = 0")
    php(CRONS)
    check(one("SELECT CONCAT(course, ' ', cdays) FROM users WHERE userid = 5001") == "0 0" and one("SELECT COUNT(*) FROM coursesdone WHERE userid = 5001") == "1" and one("SELECT COUNT(*) FROM v4_cron_left") == "0", "and the course ends the same day after all", sql("SELECT method, due FROM v4_cron_left"))
    sql("DELETE FROM logs_cron_fails; " + FAR)

    print("Wages that come a day late")
    today = int(php("echo career_day();"))
    sql(f"REPLACE INTO v4_career (userid, job, seen, standing) VALUES (5001, 90, {today - 3}, 50); UPDATE users SET money = 0 WHERE userid = 5001")
    sql(f"INSERT INTO v4_cron_left (method, n, day) VALUES ('payJobWages', 1, {today - 1})")
    php(CRONS)
    check(one("SELECT CONCAT(money, ' ', (SELECT standing FROM v4_career WHERE userid = 5001)) FROM users WHERE userid = 5001").split()[1] == "50" and int(one("SELECT money FROM users WHERE userid = 5001")) >= 100, "are what they were on the day they were for", sql("SELECT money FROM users WHERE userid = 5001") + sql("SELECT standing FROM v4_career WHERE userid = 5001"))

    print("A game with the four old lines and no more")
    sql("UPDATE users SET money = 0 WHERE userid > 5000; DELETE FROM v4_career WHERE userid = 5001; INSERT INTO v4_cron_left (method, n) VALUES ('payJobWages', 1)")
    secret = re.search(r"'code' => '(\w+)'", code).group(1)
    subprocess.run(["php", os.path.join(ROOT, "crons", "CronHandler.php"), "cron=minute-1", "code=" + secret], capture_output=True)
    check(one("SELECT CONCAT(MIN(money), ' ', MAX(money)) FROM users WHERE userid > 5000") == "100 100" and one("SELECT COUNT(*) FROM v4_cron_left") == "0", "does not wait until tomorrow for what is left of today")

    print("The turns that are owed")
    # the last five seconds of a turn: claim() already takes the next one, so it has to be counted too. The second at which this is asked is given
    sql("UPDATE users SET jail = 100, jail_reason = '' WHERE userid = 5001")
    for at, turns in ((57, 2), (10, 1)):
        out = php("$db->run(\"SET timestamp = UNIX_TIMESTAMP('2026-06-01 12:01:%02d')\"); $db->run(\"UPDATE cron_times SET last_run = '2026-06-01 12:00:00' WHERE name = 'minute-1'\"); $was = (int)$db->value('SELECT jail FROM users WHERE userid = 5001');"
                  "%s echo $was - (int)$db->value('SELECT jail FROM users WHERE userid = 5001'), ' ', $db->value(\"SELECT last_run FROM cron_times WHERE name = 'minute-1'\");" % (at, CRONS))
        check(out == f"{turns} 2026-06-01 12:0{turns}:00", f"at {at} seconds past, as many minutes come off a sentence as the clock moves on: {turns}", out)
    sql(FAR + "; UPDATE users SET jail = 0 WHERE userid = 5001")
    assert open(CONFIG, encoding="latin-1").read() == code


def doors(srv):
    print("A database that lets nobody in")
    s = Session(srv.base)
    check(s.login("player1", "playerpass1")[0], "a player is in the game")
    good = open(CONFIG, encoding="latin-1", newline="").read()
    try:
        with open(CONFIG, "w", encoding="latin-1", newline="") as f:
            f.write(re.sub(r"'hostname' => '[^']*'", "'hostname' => '127.0.0.1:9'", good))
        time.sleep(3)                                       # until PHP has read it again
        code, head, body = s.get("/index.php")
        check(code == 503 and "Busy just now" in body and "Nothing was done" in body and head.get("Retry-After") == "5" and head.get("Refresh") == "5", "a page says that it is busy, and asks again by itself", (code, dict(head), body[-300:]))
        code, head, body = s.get("/gym.php", {"stat": "strength", "amount": "1"})
        check(code == 503 and head.get("Retry-After") == "5" and head.get("Refresh") is None, "a form is not sent again by itself", (code, dict(head)))
        check("127.0.0.1:9" not in body and "2002" not in body, "and says nothing about the server")
    finally:
        with open(CONFIG, "w", encoding="latin-1", newline="") as f:
            f.write(good)
    time.sleep(3)
    check(s.get("/index.php")[0] == 200, "the player was not logged out by it")

    print("A row that is held too long")
    before = one("SELECT CONCAT(money, ' ', bankmoney) FROM users WHERE userid = 2")
    holder = threading.Thread(target=sql, args=("START TRANSACTION; SELECT money FROM users WHERE userid = 2 FOR UPDATE; SELECT SLEEP(20); ROLLBACK",))
    holder.start()
    time.sleep(1)
    at = time.time()
    out = php("$db->transaction(function () use ($db) { $db->run('UPDATE users SET money = money + 1 WHERE userid = 3'); $db->run('UPDATE users SET money = money + 1 WHERE userid = 2'); });")
    took = time.time() - at
    check("1205" in out and 8 < took < 14, "a page gives up after ten seconds, not fifty", (took, out[-300:]))
    holder.join()
    check(one("SELECT CONCAT(money, ' ', bankmoney) FROM users WHERE userid = 2") == before, "and has changed nothing")
    # the page broke inside a change: what is written as it stops is kept, and nobody waits for its rows
    out = php("register_shutdown_function(function () use ($db): void { $db->run(\"UPDATE settings SET conf_value = 'kept' WHERE conf_name = 'game_owner'\"); });"
              "$db->transaction(function () use ($db) { $db->run('UPDATE users SET money = money + 1000 WHERE userid = 3'); $db->run('SELECT nothing FROM nowhere'); });")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'game_owner'") == "kept" and one("SELECT money FROM users WHERE userid = 3") == one("SELECT money FROM users WHERE userid = 4"), "a page that breaks inside a change undoes it at once, and can still write down that it broke", out[-300:])
    check(int(one("SELECT COUNT(*) FROM v4_faults")) >= 2, "both are on the health page")
    sql("DELETE FROM v4_faults")


def questions():
    print("What the database is asked in an hour")
    file = os.path.join(ROOT, "engine", "Questions.php")
    good = open(file, encoding="latin-1", newline="").read()
    check("const MCC_QUESTIONS_EVERY = 5;" in good, "one page in five is written down")
    asked = lambda kind: int(one(f"SELECT COALESCE(SUM(n), 0) FROM v4_questions WHERE kind = '{kind}'"))
    try:
        with open(file, "w", encoding="latin-1", newline="") as f:
            f.write(good.replace("MCC_QUESTIONS_EVERY = 5;", "MCC_QUESTIONS_EVERY = 1;"))              # here all of them, so that luck has no part in it
        with Server(PORT) as srv:
            s = Session(srv.base)
            s.login("player1", "playerpass1")
            for _ in range(50):                             # it is written after the page has been sent
                if asked("page") > 10:
                    break
                time.sleep(0.1)
            check(asked("page") > 10 and asked("live") == 0, "a page is counted", sql("SELECT * FROM v4_questions"))
            time.sleep(0.5)
            pages = asked("page")
            s.get("/live.php")                              # it has news, so it goes on with the engine
            time.sleep(0.5)
            for _ in range(50):
                if asked("live") > 0:
                    break
                time.sleep(0.1)
            check(asked("live") > 10 and asked("page") == pages, "and so is a tab that asks for news", sql("SELECT * FROM v4_questions"))
    finally:
        with open(file, "w", encoding="latin-1", newline="") as f:
            f.write(good)
    sql("DELETE FROM v4_questions; INSERT INTO v4_questions VALUES (1, 'page', 9000000)")
    code = re.search(r"'code' => '(\w+)'", open(CONFIG, encoding="latin-1").read()).group(1)
    r = subprocess.run(["php", os.path.join(ROOT, "clock.php"), "code=" + code], cwd=ROOT, capture_output=True, text=True)
    check(asked("clock") > 10 and asked("page") == 0, "the clock counts itself, and forgets what is old", (r.stdout, r.stderr, sql("SELECT * FROM v4_questions")))
    # the database's own count of one connection: ten questions, the one that asks, and the one that writes it down
    sql("DELETE FROM v4_questions")
    out = php("$n = fn () => (int)$db->connection_id->query(\"SHOW SESSION STATUS LIKE 'Questions'\")->fetch_row()[1]; $a = $n(); for ($i = 0; $i < 10; $i++) { $db->value('SELECT ?', [$i]); }"
              "questions_note($db->connection_id, 'x', 1); echo (int)$db->value(\"SELECT n FROM v4_questions WHERE kind = 'x'\") - $a;")
    check(out == "12", "to the last one", out)
    out = php("""$db->exec('DELETE FROM v4_questions'); $h = intdiv(time(), 3600); echo questions_health(0)[0], '|';
        $db->run('INSERT INTO v4_questions VALUES (?, ?, 30000), (?, ?, 10000), (?, ?, 5000), (?, ?, 90000), (?, ?, 80000)', [$h - 2, 'page', $h - 2, 'clock', $h - 1, 'page', $h - 3, 'page', $h - 4, 'page']);
        foreach ([100000, 70000, 50000, 0, null] as $most) { $s = questions_health($most); echo $s[0], ' ', (int)str_contains($s[2], '40,000 in a busy hour'), (int)str_contains($s[2], '80% of the 50,000'), '|'; }
        // a tab that asks two: three with the one that looks. Twenty of them, one of which also writes it down
        echo questions_weigh(3, 20), '|', var_export(questions_limit(), true), '|', questions_limit_in("GRANT USAGE ON *.* TO `a`@`%` IDENTIFIED BY PASSWORD 'x' WITH MAX_QUERIES_PER_HOUR 60"), '|',
            questions_limit_in('CREATE USER `a`@`%` REQUIRE NONE WITH MAX_QUERIES_PER_HOUR 75 MAX_USER_CONNECTIONS 20 ACCOUNT UNLOCK'), '|', questions_limit_in('GRANT USAGE ON *.* TO `a`@`%`');""")
    check(out == "ok|ok 10|warn 10|bad 11|ok 10|ok 10|42|0|60|75|0", "the health page warns at half of what the host allows, and again near the end", out)


day()
with Server(PORT) as srv:
    doors(srv)
questions()
print("host: all good" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
