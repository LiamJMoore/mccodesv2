#!/usr/bin/env python3
"""LMCodes: where new players stop, contests more people can win, what stands between a player and the "Start something" doors, and what
can be done at once with a thing just bought.

    python3 tests/v4/up_drop.py

Needs a fresh game from tools/dev/setup.php.
"""
import base64
import html
import json
import os
import re
import subprocess
import sys
import threading
import time

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18480))
BOOT = "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); $set = get_site_settings(); "
DAY = 86400
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def php(code):
    r = subprocess.run(["php", "-r", BOOT + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def php_together(codes):
    """each in a process of its own, all let go at the same moment"""
    at = time.time() + 5            # starting twelve of them takes a while when the machine is busy
    ps = [subprocess.Popen(["php", "-r", BOOT + f"if (microtime(true) < {at}) {{ time_sleep_until({at}); }} " + c, gamelib.ROOT], stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True, cwd=gamelib.ROOT) for c in codes]
    return [p.communicate()[0].strip() for p in ps]


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def text(page):
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", re.sub(r"<style.*?</style>", "", page, flags=re.S))))


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return text(m.group(0)) if m else ""


def login(srv, name, password):
    s = Session(srv.base)
    ok, why = s.login(name, password)
    if not ok:
        raise RuntimeError(f"{name} cannot log in: {why}")
    return s


def act(s, page, **post):
    t = token(s.get("/" + page)[2])
    return s.get("/" + page, dict(post, verf=t))[2]


def at_once(jobs):
    """[(session, path, post or None), ...] let go together"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(s, path, post):
        gate.wait()
        out.append(s.get(path, post)[2])
    threads = [threading.Thread(target=go, args=j) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def queries(page):
    m = re.search(r'class="foot">(\d+) queries', page) or re.search(r"(\d+) queries, and", page)
    return int(m.group(1)) if m else 999


def newcomers(admin, clerk, crowd):
    """crowd: accounts that belong to nobody else in this test"""
    now = int(time.time())
    a, b, c, d, res, dev, named = crowd[:7]
    sql(f"UPDATE users SET signedup = {now - 400 * DAY} WHERE userid NOT IN ({','.join(map(str, crowd[:7]))})")
    sql(f"UPDATE users SET signedup = {now - 10 * DAY}, laston = {now - 60}, level = 1 WHERE userid IN ({','.join(map(str, crowd[:7]))})")
    sql(f"UPDATE users SET user_level = 0 WHERE userid = {res}; DELETE FROM v3_progress WHERE userid IN ({a}, {b}, {c}, {d}); DELETE FROM v4_newcomer_steps; UPDATE settings SET conf_value = '{now - 30 * DAY}' WHERE conf_name = 'engine_newcomers_from'")
    sql(f"INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('{'d' * 32}', 1, {now}, {now}), ('{'d' * 32}', {dev}, {now}, {now})")
    sql(f"INSERT INTO v4_invites (friend, `by`, at) VALUES ({b}, 2, {now})")
    # a does crimes and then the gym, and is gone; b, by a friend's link, is still about after a week with crimes; c never did anything
    php(f"progress_add({a}, 'crimes', 2);")
    check(num(f"SELECT COUNT(*) FROM v4_newcomer_steps WHERE userid = {a}") == 0, "a step is not written down before it is finished")
    php(f"progress_add({a}, 'crimes', 1); progress_add({a}, 'crimes', 5); progress_add({b}, 'crimes', 4);")
    check(sql(f"SELECT userid, step FROM v4_newcomer_steps ORDER BY userid") == [[str(x), "crime"] for x in sorted((a, b))], "and once when it is")
    sql(f"UPDATE v4_newcomer_steps SET at = {now - 9 * DAY}")
    php(f"progress_add({a}, 'gym', 5);")
    sql(f"UPDATE v4_newcomer_steps SET at = {now - 8 * DAY} WHERE step = 'gym'")
    php(f"progress_add({a}, 'story', 1);")
    sql(f"UPDATE v4_newcomer_steps SET at = {now - 9 * DAY - 50} WHERE step = 'story'; UPDATE users SET laston = {now - 8 * DAY} WHERE userid IN ({a}, {c}); UPDATE users SET laston = signedup + 60 WHERE userid = {d}")
    # the night after they came: d was not about, the others were
    sql(f"UPDATE users SET laston = signedup + {DAY} WHERE userid IN ({a}, {b}, {res})")
    due = php(f"$d = (int)$db->value('SELECT signedup FROM users WHERE userid = {a}'); newcomers_day(date('Y-m-d', $d + 86400), date('Y-m-d', $d + 2 * 86400)); newcomers_day(date('Y-m-d', $d + 86400), date('Y-m-d', $d + 2 * 86400));")
    back = [r[0] for r in sql("SELECT userid FROM v4_newcomer_steps WHERE step = 'back' ORDER BY userid")]
    check(due == "" and back == [str(x) for x in sorted((a, b))], "who was about on the day after they came is written down once, and no resident", (due, back))
    sql(f"UPDATE users SET laston = {now - 60} WHERE userid IN ({b}, {named}, {dev}); UPDATE users SET laston = signedup + {2 * DAY} WHERE userid = {a}")
    read = lambda: json.loads(php("$w = newcomers_weeks(); echo json_encode(['both' => newcomers_sum(array_column($w, 'both')), 'link' => newcomers_sum(array_column($w, 'link')), 'own' => newcomers_sum(array_column($w, 'own'))]);"))
    f = read()
    check(f["both"]["n"] == 5 and f["link"]["n"] == 1 and f["own"]["n"] == 4, "residents, staff and whoever shares a browser with staff are not counted; a friend's link is", f)
    page = act(admin, "staff_dashboard.php", do="out", who=str(named))
    f = read()
    check("left out" in said(page) and f["both"]["n"] == 4, "an account the owner names is left out", (said(page), f["both"]["n"]))
    check(f["both"]["done"]["crime"] == 2 and f["both"]["done"]["gym"] == 1 and f["both"]["done"]["story"] == 1 and f["both"]["done"]["fight"] == 0, "how many finished each step", f["both"]["done"])
    check(f["both"]["last"]["gym"] == 1 and f["both"]["last"]["crime"] == 1 and f["both"]["last"][""] == 2 and f["both"]["stop"]["gym"] == 1 and f["both"]["stop"]["crime"] == 0, "the last step is the last one done, not the furthest down, and whoever is still about has not stopped", f["both"])
    check((f["both"]["day"], f["both"]["day_of"]) == (2, 4) and (f["both"]["week"], f["both"]["week_of"]) == (1, 4) and f["both"]["month_of"] == 0, "back the next day, after a week, and too soon to say for a month", f["both"])
    page = admin.get("/staff_dashboard.php")[2]
    check("Where new players stop" in page and "4 players came in the last 8 weeks" in text(page) and "written down since" in page, "the owner's page says so, and since when", text(page)[:400])
    cost = php("$n = $db->num_queries; newcomers_weeks(); echo $db->num_queries - $n;")
    check(cost == "1", "all of the figures are one question to the database", cost)
    check("One player came in the last 8 weeks by a friend" in text(admin.get("/staff_dashboard.php?by=link")[2]) and "Where new players stop" in admin.get("/staff_dashboard.php?by=%27&week=x")[2], "by a friend's link, and nonsense in the address is nothing")
    check("Where new players stop" not in clerk.get("/staff_dashboard.php")[2], "staff who are not administrators do not see it")
    act(admin, "staff_dashboard.php", do="in", who=str(named))
    check(read()["both"]["n"] == 5, "and an account can be counted again")
    admin.get("/staff_dashboard.php", {"do": "out", "who": str(named), "verf": "x"})
    check(read()["both"]["n"] == 5, "not without the page's own token")
    sql(f"DELETE FROM v4_marks WHERE mark = '{'d' * 32}'; UPDATE users SET user_level = 1 WHERE userid = {res}")


def quiet():
    """no contest at all"""
    sql("DELETE FROM v4_contests; DELETE FROM v4_contest_scores; DELETE FROM v4_contest_wins")
    php("contest_keep();")


def over(cid):
    """the contest ended a minute ago, and the clock is due"""
    past = int(time.time()) - 60
    sql(f"UPDATE v4_contests SET starts = {past - 7200}, ends = {past} WHERE id = {cid}")
    php("contest_keep();")
    sql(f"UPDATE settings SET conf_value = '{past + 5}' WHERE conf_name = 'engine_contest_due'")


def contests(srv, admin, twin, p1, p2, crowd):
    ready = json.loads(php("echo json_encode(MCC_CONTEST_READY);"))
    # every ready-made one can be started, as it stands
    bad = []
    for key in ready:
        quiet()
        r = php(f"echo json_encode(contest_again('{key}', 1));")
        if not r.isdigit():
            bad.append((key, r))
    check(len(ready) >= 6 and not bad, "every ready-made contest is within the bounds of the form", bad)
    quiet()
    page = admin.get("/staff_contests.php")[2]
    t = token(page)
    out = at_once([(s, "/staff_contests.php", {"do": "again", "from": "ladders", "hours": "72", "when": "now", "verf": token(s.get("/staff_contests.php")[2])}) for s in (admin, twin)])
    check(num("SELECT COUNT(*) FROM v4_contests") == 1 and sum("The contest is set" in x for x in out) == 1, "two staff starting a ready-made one at once make one", [said(x) for x in out])
    row = sql("SELECT id, kind, mark, mark_cap, ends - starts FROM v4_contests")[0]
    cid = row[0]
    check(row[1:] == ["band", "8", "60", str(72 * 3600)] and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Set up contest%Four ladders%'") == 1, "it is the one that was asked for, and staff's log has it", row)
    check("Something that counts the same" in admin.get("/staff_contests.php")[2] and queries(admin.get("/staff_contests.php?from=ladders")[2]) <= 24, "it cannot be started twice over")

    # bands: who is in which, and that they stay there
    low, mid, high = crowd[0:2], crowd[2:4], crowd[4:5]
    for who, level in ((low, 4), (mid, 15), (high, 60)):
        sql(f"UPDATE users SET level = {level}, gang = 0 WHERE userid IN ({','.join(map(str, who))})")
    sql("UPDATE users SET level = 5, gang = 0 WHERE userid IN (2, 3)")
    php(f"progress_add({low[0]}, 'fights_won', 3); progress_add({low[1]}, 'fights_won', 5); progress_add({mid[0]}, 'fights_won', 2); progress_add({mid[1]}, 'fights_won', 1); progress_add({high[0]}, 'fights_won', 1); progress_add(2, 'fights_won', 4); progress_add(1, 'fights_won', 50);")
    sql(f"UPDATE users SET level = 30 WHERE userid = {low[1]}")
    php(f"progress_add({low[1]}, 'fights_won', 1);")
    bands = json.loads(php(f"echo json_encode(array_map(fn ($b) => array_column($b, 'userid'), contest_bands({cid}, 3)));"))
    check(bands["1"] == [low[1], 2, low[0]] and bands["2"] == [mid[0], mid[1]] and bands["3"] == [] and bands["4"] == [high[0]], "a board for each band, and whoever climbs out of theirs stays in it to the end", bands)
    page = p1.get("/contests.php")[2]
    board = re.search(r"data-contest.*?</section>", page, re.S).group(0)
    check("Levels 1 to 9" in board and "number 2</b>" in board and "leads with 2 fights" in board and "Nobody yet" in board and queries(page) <= 24, "a player sees their own band's board, and who leads the others", (queries(page), text(board)))
    had = {r[0]: int(r[1]) for r in sql("SELECT userid, money FROM users")}
    over(cid)
    at_once([(s, "/index.php", None) for s in (p1, p2, admin, twin)])
    got = {r[0]: int(r[1]) - had[r[0]] for r in sql("SELECT userid, money FROM users")}
    wins = sql(f"SELECT place, userid FROM v4_contest_wins WHERE contest = {cid} ORDER BY place")
    check(wins == [["11", str(low[1])], ["12", "2"], ["13", str(low[0])], ["21", str(mid[0])], ["22", str(mid[1])], ["41", str(high[0])]], "at the end each band has its own winners", wins)
    check([got[str(w)] for w in (low[1], 2, low[0], mid[0], high[0])] == [40000, 20000, 10000, 40000, 40000] and got["1"] == 0, "four pages opened as it ends pay each of them once", {k: v for k, v in got.items() if v})
    check("Levels 10 to 24" in text(p1.get("/contests.php")[2]), "and the page says who won which")

    # the mark: twelve people reach it at the same moment, and there are five to give
    now = int(time.time())
    many = crowd[5:17]
    quiet()
    cid = php("echo contest_make('Mark', '', 'crimes', time(), time() + 7200, [1 => ['money' => 100]], 1, null, ['mark' => 3, 'mark_prize' => ['money' => 700, 'crystals' => 2], 'mark_cap' => 5]);")
    sql(f"UPDATE users SET money = 0, crystals = 0 WHERE userid IN ({','.join(map(str, many))})")
    out = php_together([f"progress_add({u}, 'crimes', 2); progress_add({u}, 'crimes', 2); progress_add({u}, 'crimes', 2);" for u in many])
    paid = num(f"SELECT COUNT(*) FROM users WHERE userid IN ({','.join(map(str, many))}) AND money = 700 AND crystals = 2")
    rows = sql(f"SELECT COUNT(*), SUM(marked > 0) FROM v4_contest_scores WHERE contest = {cid}")
    check(paid == 5 and num(f"SELECT mark_paid FROM v4_contests WHERE id = {cid}") == 5 and rows == [["12", "5"]] and num(f"SELECT SUM(money) FROM users WHERE userid IN ({','.join(map(str, many))})") == 3500, "twelve at once for five prizes: five are paid, once each", (paid, rows, out))
    check(num(f"SELECT COUNT(*) FROM v3_ledger WHERE note = 'the mark in Mark' AND wallet = 'money' AND delta = 700") == 5, "and the ledger says what for")
    # one player, asked by six pages at the same moment
    sql(f"UPDATE v4_contests SET mark_cap = 60 WHERE id = {cid}; UPDATE users SET money = 0 WHERE userid = 2")
    php("$GLOBALS['x'] = 1; progress_add(2, 'crimes', 2);")
    sql(f"UPDATE v4_contest_scores SET score = 9 WHERE contest = {cid} AND userid = 2")
    out = php_together([f"echo (int)contest_mark({cid}, 2, 3);" for _ in range(6)])
    check(sorted(out) == ["0"] * 5 + ["1"] and num("SELECT money FROM users WHERE userid = 2") == 700, "six pages at once pay one player once", out)
    # not twice to one person; not to staff; not to whoever set it up; and yes to two people of one household
    sql(f"INSERT IGNORE INTO v4_marks (mark, userid, first_at, last_at) VALUES ('{'e' * 32}', 2, {now}, {now}), ('{'e' * 32}', 3, {now}, {now}); UPDATE users SET money = 0 WHERE userid IN (1, 3)")
    php("progress_add(3, 'crimes', 9); progress_add(1, 'crimes', 9);")
    check(num("SELECT SUM(money) FROM users WHERE userid IN (1, 3)") == 0 and "another account played from the same browser" in p2.get("/contests.php")[2] and "Staff cannot have it" in admin.get("/contests.php")[2], "a second account of the same browser is not paid, and is told why; nor are staff")
    sql(f"DELETE FROM v4_marks WHERE mark = '{'e' * 32}'")
    php("progress_add(3, 'crimes', 1);")
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 3 AND note = 'the mark in Mark' AND wallet = 'money' AND delta = 700") == 1 and "Yours." in p2.get("/contests.php")[2], "somebody who is on their own is", (sql(f"SELECT userid, score, marked, barred FROM v4_contest_scores WHERE contest = {cid}"), sql("SELECT mark, userid FROM v4_marks"), one("SELECT money FROM users WHERE userid = 3")))
    # the page the second account is on had begun its reading before the first was paid: what it read is old, and it must not go by it
    sql(f"UPDATE users SET money = 0 WHERE userid IN (2, 3); DELETE FROM v4_contest_scores WHERE contest = {cid} AND userid IN (2, 3); INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('{'f' * 32}', 2, {now}, {now}), ('{'f' * 32}', 3, {now}, {now})")
    other = base64.b64encode((BOOT + "progress_add(2, 'crimes', 3);").encode()).decode()
    out = php(f"$db->transaction(function () use ($db, $argv) {{ $db->all('SELECT COUNT(*) FROM v4_contest_scores'); shell_exec('php -r ' . escapeshellarg(base64_decode('{other}')) . ' ' . escapeshellarg($argv[1])); progress_add(3, 'crimes', 3); }});")
    check(sql("SELECT userid, money FROM users WHERE userid IN (2, 3) ORDER BY userid") == [["2", "700"], ["3", "0"]], "nor when both get there in the same moment", (out, sql(f"SELECT userid, score, marked FROM v4_contest_scores WHERE contest = {cid} AND userid IN (2, 3)")))
    sql(f"DELETE FROM v4_marks WHERE mark = '{'f' * 32}'")
    php(f"contest_cancel({cid});")
    check("Whoever got to the mark keeps what they had" in (one("SELECT text FROM v4_wire WHERE text LIKE '%Mark has been called off%' ORDER BY id DESC LIMIT 1") or ""), "called off after some were paid, the Wire does not say that nobody was")
    quiet()
    # bounds
    make = lambda more, prizes="[1 => ['money' => 100]]": php(f"echo contest_make('Bounds', '', 'gym', time(), time() + 7200, {prizes}, 1, null, {more});")
    wrong = [make(*x) for x in (("['mark' => 3, 'mark_prize' => ['money' => 50001], 'mark_cap' => 100]",), ("['mark' => 3, 'mark_prize' => ['money' => 5], 'mark_cap' => 201]",), ("['mark' => 3, 'mark_cap' => 5]",), ("['mark_prize' => ['money' => 5], 'mark_cap' => 5]",),
             ("['mark' => 3, 'mark_prize' => ['money' => -5], 'mark_cap' => 5]",), ("['kind' => 'x']",), ("['kind' => 'band']", "[1 => ['money' => 1250001]]"), ("['kind' => 'gang']", "[1 => ['item' => 1, 'qty' => 1]]"))]
    check(not any(w.isdigit() for w in wrong) and num("SELECT COUNT(*) FROM v4_contests WHERE name = 'Bounds'") == 0, "eight ways past the bounds are refused", wrong)

    # as many contests as there can be, all of the dearest kind to draw, with a score in each
    for n, stat in enumerate(("crimes", "gym", "missions")):
        php(f"contest_make('Full {n}', '', '{stat}', time(), time() + 7200, [1 => ['money' => 100]], 1, null, ['kind' => 'band', 'mark' => 3, 'mark_prize' => ['money' => 1], 'mark_cap' => 5]); progress_add(2, '{stat}', 1); progress_add(3, '{stat}', 1);")
    p1.get("/contests.php")
    page = p1.get("/contests.php")[2]
    check(page.count("data-contest=") == 3 and queries(page) <= 24, "three boards on one page stay within what a page may ask the database", queries(page))

    # one that was running before this version: the short form of the setting, and nothing in the new columns
    quiet()
    cid = php("echo contest_make('Old', '', 'crimes', time(), time() + 7200, [1 => ['money' => 100]], 1);")
    kept = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_contests'")
    php("progress_add(2, 'crimes', 1);")
    check(kept.count(":") == 3 and sql(f"SELECT score, band, gang FROM v4_contest_scores WHERE contest = {cid}") == [["1", "0", "0"]] and "out in front" in p1.get("/contests.php")[2], "a contest from before carries on as it was", kept)
    over(cid)
    p1.get("/index.php")
    # run it again: from the form it is the same contest, with its prizes, and at once from two browsers it is one
    out = at_once([(s, "/staff_contests.php", {"do": "again", "from": cid, "verf": token(s.get("/staff_contests.php")[2])}) for s in (admin, twin)])
    rows = sql("SELECT name, stat, prizes, ends - starts FROM v4_contests ORDER BY id")
    check(len(rows) == 2 and rows[0] == rows[1] and sum("The contest is set" in x for x in out) == 1, "an old one is run again as it was, once", (rows, [said(x) for x in out]))
    check("value='Old'" in admin.get(f"/staff_contests.php?from={cid}")[2] and "no such contest" in said(act(admin, "staff_contests.php", do="again", **{"from": "999999"})), "or its form filled in to be changed; one that never was is refused")
    n = num("SELECT COUNT(*) FROM v4_contests")
    p1.get("/staff_contests.php", {"do": "again", "from": "house", "verf": "x"})
    admin.get("/staff_contests.php", {"do": "again", "from": "house", "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_contests") == n, "a player cannot, and nobody can without the page's own token")


def gangs(admin, twin, p1, p2, crowd):
    quiet()
    big, small = crowd[0:7], crowd[7:9]
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangAMENT, gangPREF, gangPRESIDENT, gangCAPACITY) VALUES (801, 'The Crowd', '', '', 'a', %d, 20), (802, 'The Pair', '', '', 'b', %d, 20), (803, 'The House', '', '', 'c', 1, 20)" % (big[0], small[0]))
    sql(f"UPDATE users SET gang = 801 WHERE userid IN ({','.join(map(str, big))}); UPDATE users SET gang = 802 WHERE userid IN ({','.join(map(str, small))}, 2); UPDATE users SET gang = 803 WHERE userid = 3")
    cid = php("echo contest_again('house', 1);")
    php("".join(f"progress_add({u}, 'crimes', 10); " for u in big) + "".join(f"progress_add({u}, 'crimes', 20); " for u in small) + "progress_add(2, 'crimes', 11); progress_add(3, 'crimes', 99);")
    rows = json.loads(php(f"echo json_encode(array_map(fn ($r) => [(int)$r['gang'], (int)$r['score'], (int)$r['n']], contest_gangs({cid})));"))
    check(rows == [[802, 51, 3], [801, 50, 5]], "the best five of a gang count, so three beat seven; a gang led by staff is not placed", rows)
    # changing sides: what was scored stays behind, and what comes after counts for nobody
    sql(f"UPDATE users SET gang = 801 WHERE userid = {small[0]}")
    php(f"progress_add({small[0]}, 'crimes', 30);")
    mine = sql(f"SELECT score, gang, given FROM v4_contest_scores WHERE contest = {cid} AND userid = {small[0]}")
    check(mine == [["50", "802", "20"]], "whoever changes gang takes nothing with them", mine)
    # what is said to somebody whose gang is not the one they scored for
    sql(f"UPDATE users SET gang = 0 WHERE userid = 2")
    left = text(p1.get("/contests.php")[2])
    sql(f"UPDATE v4_contest_scores SET gang = 0, given = 0 WHERE contest = {cid} AND userid = 2; UPDATE users SET gang = 802 WHERE userid = 2")
    joined = text(p1.get("/contests.php")[2])
    sql(f"UPDATE v4_contest_scores SET gang = 802, given = 11 WHERE contest = {cid} AND userid = 2")
    check("no other can have you this time" in left and "Find a gang , and" not in left and "What you do from now on counts for it" in joined and "another gang first" not in joined, "whoever left is not told to find another gang, and whoever joined after scoring is told that it counts from now on", (left[-900:-300], joined[-900:-300]))
    page = p1.get("/contests.php")[2]
    check("The Pair" in page and "out in front" in page and "You have given it 11 crimes" in text(page) and queries(page) <= 24, "a player sees how their gang does, and what they have given", queries(page))
    over(cid)
    was = {r[0]: int(r[1]) for r in sql("SELECT gangID, gangMONEY FROM gangs")}
    at_once([(s, "/index.php", None) for s in (p1, p2, admin, twin)])
    now = {r[0]: int(r[1]) - was[r[0]] for r in sql("SELECT gangID, gangMONEY FROM gangs")}
    check((now["802"], now["801"], now["803"]) == (400000, 200000, 0), "four pages opened as it ends pay each vault once", now)
    wins = sql(f"SELECT place, gang, gang_name FROM v4_contest_wins WHERE contest = {cid} ORDER BY place")
    check(wins == [["101", "802", "The Pair"], ["102", "801", "The Crowd"]] and "The Pair" in text(p1.get("/contests.php")[2]) and num("SELECT COUNT(*) FROM v4_gang_book WHERE kind = 'prize' AND gang = 802") >= 1, "the page and the gang's own book say so", wins)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Your gang came first%'") == 1 and num(f"SELECT COUNT(*) FROM events WHERE evUSER = {small[0]} AND evTEXT LIKE '%Your gang came first%'") == 0, "whoever scored for it and is still in it is told")
    sql("UPDATE users SET gang = 0")
    quiet()


def doors(p1):
    def start():
        page = p1.get("/explore.php")[2]
        fold = re.search(r"<details class='nav-group nav-fold'[^>]*><summary><b>Start something.*?</details>", page, re.S).group(0)
        return {m[0]: re.sub(r".*nav-badge'>|</em>", "", m[1]) if "nav-badge" in m[1] else "" for m in re.findall(r"<a href='([^']+)'.*?</span>(.*?)</a>", fold, re.S)}
    sql("UPDATE users SET level = 1, money = 100 WHERE userid = 2")
    s = start()
    check((s["club.php"], s["island.php"], s["business.php"], s["vehicles.php"], s["pet.php"]) == ("level 5", "level 15", "level 3", "$50K", "$5,000"), "somebody new sees the level or the price beside each door", s)
    check(s["gangcentral.php"] == s["firms.php"] == s["stocks.php"] == "", "and nothing beside what they can start today", s)
    sql("UPDATE users SET level = 20, money = 60000 WHERE userid = 2")
    s = start()
    check(s["island.php"] == "$350K" and s["club.php"] == s["vehicles.php"] == s["pet.php"] == "", "a badge goes when it can be paid for", s)
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    check(start()["hunter.php"] == "", "work that costs nothing to begin has no price on it", start())
    sql("UPDATE users SET money = 5000000 WHERE userid = 2")
    check(not [k for k, v in start().items() if v], "with enough of both there are none", start())
    low = json.loads(php("$o = []; foreach (['business.php', 'club.php', 'outfit.php', 'island.php', 'bodyguards.php', 'family.php', 'hunter.php'] as $p) { $o[$p] = menu_wants($p, 1, PHP_INT_MAX); } echo json_encode($o);"))
    check(all(v.startswith("level ") for v in low.values()), "a level that is short comes before the price", low)


def receipts(p1):
    sql("UPDATE users SET level = 5, money = 100000, equip_primary = 0, equip_secondary = 0, equip_armor = 0, energy = 1, hospital = 0, jail = 0, location = 1 WHERE userid = 2; DELETE FROM inventory WHERE inv_userid = 2; DELETE FROM v4_arms WHERE owner = 2")
    wakes = 'a:4:{s:4:"stat";s:6:"energy";s:3:"dir";s:3:"pos";s:8:"inc_type";s:6:"figure";s:10:"inc_amount";i:2;}'
    sql("INSERT INTO shops (shopID, shopLOCATION, shopNAME, shopDESCRIPTION) VALUES (700, 1, 'The Counter', '')")
    for n, (name, weapon, armour, effect) in enumerate((("Leather Cosh", 7, 0, ""), ("Broken Bottle", 4, 0, ""), ("Leather Jacket", 0, 4, ""), ("Black Coffee", 0, 0, wakes), ("Red Carnation", 0, 0, ""))):
        sql(f"INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) VALUES ({700 + n}, 1, '{name}', '', 100, 50, 1, {1 if effect else 0}, '{effect}', 0, '', 0, '', {weapon}, {armour})")
        sql(f"INSERT INTO shopitems (sitemSHOP, sitemITEMID) VALUES (700, {700 + n})")
    stock = {r[1]: (r[0], r[2]) for r in sql("SELECT si.sitemID, i.itmname, i.itmid FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID INNER JOIN shops s ON s.shopID = si.sitemSHOP WHERE s.shopID = 700")}

    def buy(name):
        page = p1.get(f"/itembuy.php?ID={stock[name][0]}")[2]
        return p1.get(f"/itembuy.php?ID={stock[name][0]}", {"qty": "1", "verf": token(re.search(r"<form action='itembuy.*?</form>", page, re.S).group(0))})[2]

    def offer(page):
        m = re.search(r"<form action='([^']+)'[^>]*class='play at-once'>.*?</form>", page, re.S)
        return (html.unescape(m.group(1)), m.group(0)) if m else ("", "")
    page = buy("Leather Cosh")
    go, form = offer(page)
    check("You bought 1 Leather Cosh" in page and go.startswith("equip_weapon.php") and "Your hit" in form and "better" in form, "a weapon's receipt offers to carry it, and says what it does to your hit", text(form))
    cost = php(f"$ir = $db->row('SELECT * FROM users INNER JOIN userstats USING (userid) WHERE userid = 2'); $n = $db->num_queries; shop_at_once(2, {stock['Leather Cosh'][1]}); echo $db->num_queries - $n;")
    check(cost.isdigit() and int(cost) <= 7, "for no more than seven questions to the database, on the page after a purchase only", cost)
    out = at_once([(p1, "/" + go, {"type": "equip_primary", "verf": token(form)}) for _ in range(4)])
    left = num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid = {stock['Leather Cosh'][1]}")
    check(one("SELECT equip_primary FROM users WHERE userid = 2") == stock["Leather Cosh"][1] and left == 0, "pressed four times at once, it is in the hand once and gone from the bag", (left, [said(x) for x in out]))
    check("carrying one of these already" in text(buy("Leather Cosh")) and offer(buy("Broken Bottle"))[1].count("Carry it as your second") == 1, "one of the same is not offered, and a worse one is for the other hand")
    go, form = offer(buy("Leather Jacket"))
    check(go.startswith("equip_armor.php") and "A hit on you" in form and "Wear it now" in form, "armour says what it does to a hit on you", text(form))
    p1.get("/" + go, {"type": "equip_armor", "verf": token(form)})
    check(one("SELECT equip_armor FROM users WHERE userid = 2") == stock["Leather Jacket"][1], "and is worn from the receipt")
    page = buy("Black Coffee")
    go, form = offer(page)
    check(go.startswith("itemuse.php") and "Use one" in form and "energy" in form, "something to be used offers that", text(form))
    out = at_once([(p1, "/" + go, {"verf": token(form)}) for _ in range(4)])
    check(num("SELECT energy FROM users WHERE userid = 2") == 3 and num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid = {stock['Black Coffee'][1]}") == 0, "pressed four times at once, one coffee is one coffee", [said(x) for x in out])
    page = buy("Red Carnation")
    check("You bought" in page and "at-once" not in page, "what can be neither worn nor used has no button")


def main():
    with Server(PORT) as srv:
        p1, p2 = login(srv, "player1", "playerpass1"), login(srv, "player2", "playerpass2")
        clerk = login(srv, "player3", "playerpass3")
        admin, twin = login(srv, "admin", "adminpass1"), login(srv, "admin", "adminpass1")
        crowd = json.loads(php("""$out = [];
            for ($i = 0; $i < 20; $i++) {
                $id = $db->insert('users', ['username' => "Crowd{$i}", 'login_name' => "Crowd{$i}", 'userpass' => 'x', 'pass_salt' => 'x', 'email' => "crowd{$i}@example.test", 'gender' => 'Male', 'level' => 1, 'money' => 0, 'user_level' => 1,
                    'signedup' => time(), 'laston' => time(), 'location' => 1, 'hp' => 100, 'maxhp' => 100, 'energy' => 12, 'maxenergy' => 12, 'brave' => 5, 'maxbrave' => 5, 'will' => 100, 'maxwill' => 100]);
                $db->insert('userstats', ['userid' => $id, 'strength' => 10, 'agility' => 10, 'guard' => 10, 'labour' => 10, 'IQ' => 10]);
                $out[] = $id;
            }
            echo json_encode($out);"""))
        sql("INSERT INTO staff_roles (name, view_logs) VALUES ('Clerk', 1); INSERT INTO users_roles (userid, staff_role) VALUES (4, LAST_INSERT_ID()); DELETE FROM v4_marks")
        p1.get("/index.php")
        newcomers(admin, clerk, crowd)
        sql("DELETE FROM users_roles WHERE userid = 4; DELETE FROM v4_marks")
        contests(srv, admin, twin, p1, p2, crowd)
        gangs(admin, twin, p1, p2, crowd)
        doors(p1)
        receipts(p1)
    print("\nAll good." if not failed else f"\n{failed} failed.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
