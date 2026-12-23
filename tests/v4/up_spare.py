#!/usr/bin/env python3
"""Long efforts are not thrown away: spare days for the daily reward, last month's season rewards for a week, the newer work counted, and weeks won for good."""
import json
import os
import re
import subprocess
import sys
import tempfile
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BOOT = '$MCC_BOOT = "public"; require "engine/boot.php"; while (ob_get_level()) { ob_end_clean(); } '


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:1100]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    v = one(query)
    return int(v) if v not in (None, "NULL") else 0


def start(code, at=None):
    clock = f"$GLOBALS['mcc_season_now'] = strtotime('{at}'); " if at else ""
    return subprocess.Popen(["php", "-r", clock + BOOT + code], cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)


def php(code, at=None):
    """run something in the engine, with the season's clock at a given moment; it prints JSON"""
    out, err = start("echo json_encode((function () { global $db, $set; " + code + " })());", at).communicate(timeout=60)
    try:
        return json.loads(out)
    except ValueError:
        raise RuntimeError((out + err)[-900:])


def crowd(code, n, at=None):
    """the same thing from n requests at one moment: each waits for the same tick of the clock"""
    code = "$db->row('SELECT 1'); usleep((int)max(0, (GO - microtime(true)) * 1e6)); echo json_encode((function () { global $db; " + code + " })());"
    go = float(subprocess.run(["date", "+%s"], capture_output=True, text=True).stdout) + 2.5
    jobs = [start(code.replace("GO", str(go)), at) for _ in range(n)]
    return [json.loads(j.communicate(timeout=60)[0]) for j in jobs]


def login(base, who):
    s = Session(base)
    s.login(who, who.replace("player", "playerpass"))
    return s


def form(body, action):
    """the hidden fields of the form that goes to an address"""
    m = re.search(rf"<form[^>]*action='{re.escape(action)}'.*?</form>", body, re.S)
    return dict(re.findall(r"name='(\w+)' value='([^']*)'", m.group(0))) if m else None


def text(body):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body))


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return text(m.group(0)) if m else "(nothing said)"


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def spares():
    def row(last, streak, held):
        sql(f"REPLACE INTO v3_daily (userid, last_claim, streak, best, claims, spares) VALUES (2, '{last}', {streak}, {streak}, {streak}, {held})")

    def claim(day):
        return php(f"return daily_claim(2, 5, '{day}');")
    sql("DELETE FROM v3_daily WHERE userid = 2")
    r = php("$out = []; for ($i = 0; $i < 95; $i++) { $p = daily_claim(2, 1, date('Y-m-d', strtotime(\"2026-01-01 12:00 +$i day\"))); if (isset($p['spare'])) { $out[] = [$p['day'], $p['spare']['left'], $p['spare']['earned']]; } } return $out;")
    check(r == [[30, 1, True], [60, 2, True]] and num("SELECT spares FROM v3_daily WHERE userid = 2") == 2, "thirty days earn a spare, sixty a second, and ninety no third", r)
    r = claim("2026-04-07")                                    # the last was 5 April: the 6th was missed
    check(r["day"] == 96 and r["spare"] == {"missed": 1, "earned": False, "left": 1}, "a missed day uses one, and the run goes on without counting it", r)
    st = php("return [daily_status(2, 1, '2026-04-09'), daily_status(2, 1, '2026-04-10')];")
    check(st[0]["next"] == 97 and st[0]["missed"] == 1 and st[0]["spares"] == 0 and st[1]["next"] == 1, "looking says the same as claiming will, and changes nothing", st)
    r = claim("2026-04-10")
    check(r["day"] == 1 and "spare" not in r and num("SELECT spares FROM v3_daily WHERE userid = 2") == 1, "two days missed with one spare: the run starts over, and the spare is still theirs", r)
    row("2026-03-26", 59, 2)
    r = claim("2026-03-29")                                    # across the night the clocks change, in countries where they do
    check(r["day"] == 60 and r["spare"] == {"missed": 2, "earned": True, "left": 1}, "both can go at once, and the sixtieth day still earns one", r)
    row("2026-05-01", 45, "NULL")
    r = claim("2026-05-03")
    check(r["day"] == 46 and r["spare"]["left"] == 0, "a run from before there were spares has the ones it earned", r)
    row("2026-05-01", 400, "NULL")
    check(php("return daily_status(2, 1, '2026-05-02')['spares'];") == 2, "however long it was, it is two")
    row("2026-05-01", 45, "NULL")
    r = claim("2026-05-09")
    check(r["day"] == 1 and num("SELECT spares FROM v3_daily WHERE userid = 2") == 0, "a run that was over already earns nothing afterwards", r)
    row("2026-05-01", 12, 0)
    check(claim("2026-05-03")["day"] == 1, "without a spare it is as it always was")
    # a rate for the whole thing: how much a month's rewards can grow by, when nothing is ever missed
    check(php("return [array_sum(array_map(fn ($d) => daily_reward($d, 10)['money'], range(1, 30)))];")[0] == php("$s = 0; for ($i = 0; $i < 30; $i++) { $s += daily_reward($i + 1, 10)['money']; } return [$s];")[0], "and what a day pays has not moved")


def spares_page(srv):
    sql("REPLACE INTO v3_daily (userid, last_claim, streak, best, claims, spares) VALUES (2, CURDATE() - INTERVAL 2 DAY, 34, 34, 34, 1)")
    sql("DELETE FROM events WHERE evUSER = 2")
    crew = [login(srv.base, "player1") for _ in range(5)]
    body = crew[0].get("/daily.php")[2]
    check("You missed yesterday. A spare day has stood in for you" in text(body) and "day 35" in text(body) and "They cannot be bought" in text(body), "the page says what the spare did before anything is claimed", text(body)[-900:])
    forms = [form(s.get("/daily.php")[2], "daily.php") for s in crew]
    before = num("SELECT money FROM users WHERE userid = 2")
    out = together([lambda s=s, f=f: s.get("/daily.php", f)[2] for s, f in zip(crew, forms)])
    pay = php("return daily_reward(35, (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = 2'))['money'];")
    row = sql("SELECT streak, claims, spares FROM v3_daily WHERE userid = 2")
    check(row == [["35", "35", "0"]] and num("SELECT money FROM users WHERE userid = 2") == before + pay, "five claims at once are one day, one spare and one payment", (row, before, pay))
    check(sum("Day 35 claimed" in said(b) for b in out) == 1 and sum("a spare day stood in for you. There are none left" in said(b) for b in out) == 1, "and one of them is told so", [said(b) for b in out])
    ev = [r[0] for r in sql("SELECT evTEXT FROM events WHERE evUSER = 2 AND evTEXT LIKE '%spare day stood in%'")]
    check(len(ev) == 1, "with one line kept of it", ev)


def season():
    sql("DELETE FROM v3_season WHERE userid IN (2, 3)")
    sql("DELETE FROM v3_season_claims WHERE userid IN (2, 3)")
    at = "2026-11-30 23:59:58"
    r = php("season_add(2, 12000 - 5); $a = season_badges(2); season_add(2, 5); $b = season_badges(2); season_add(2, 700); return [$a, $b, season_badges(2), season_status(2)['tier']];", at)
    check(r[0] == [] and len(r[1]) == 1 and r[1][0]["season"] == "2026-11" and r[1] == r[2] and r[3] == 30, "the last stop leaves a badge, dated once", r)
    sql("INSERT INTO v3_season (userid, season, xp, premium, gym_day, gym_points) VALUES (3, '2026-11', 11999, 0, '2026-11-30', 299)")
    r = php("season_progress(3, 'gym', 50, 50); season_progress(3, 'gym', 50, 50); return [season_status(3)['xp'], count(season_badges(3))];", at)
    check(r == [12000, 1], "by way of the gym too, which still counts only so far in a day", r)
    sql("DELETE FROM v3_season WHERE userid = 3")

    r = php("season_add(2, 400); $s = season_status(2); return [$s['season'], $s['tier'], $s['late'], season_waiting(2, $s)];", "2026-12-01 00:00:03")
    check(r[0] == "2026-12" and r[1] == 1 and r[2]["season"] == "2026-11" and r[2]["tier"] == 30 and r[3] == 31, "after midnight there is a new line, and the old one's thirty rewards are still waiting", r)
    r = php("return [season_status(2)['late'] !== null, season_payable('2026-11')];", "2026-12-07 23:59:59")
    q = php("return [season_status(2)['late'] !== null, season_payable('2026-11'), season_claim_all(2, '2026-11')['tiers'], season_waiting(2)];", "2026-12-08 00:00:00")
    check(r == [True, True] and q == [False, False, 0, 1], "for seven days, and not a second more", (r, q))
    check(php("return [season_claim_all(2, '2026-10')['tiers'], season_claim_all(2, '2027-01')['tiers']];", "2026-12-02 10:00") == [0, 0], "no other month can be asked for, before or after")
    gold = num("SELECT crystals FROM users WHERE userid = 2")
    sql("UPDATE users SET crystals = 1000 WHERE userid = 2")
    r = php("return [season_buy(2, '2026-11'), (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = 2')];", "2026-12-01 00:00:05")
    check("Nothing was taken" in str(r[0]) and r[1] == 1000 and num("SELECT COUNT(*) FROM v3_season WHERE userid = 2 AND premium = 1") == 0, "a pass cannot be bought for a month that is over, nor the wrong one by a page left open", r)
    sql(f"UPDATE users SET crystals = {gold} WHERE userid = 2")
    want = php("$l = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = 2'); $s = 0; foreach (range(1, 30) as $t) { $s += season_reward($t, $l)['free']['money']; } return $s;")
    before = num("SELECT money FROM users WHERE userid = 2")
    out = crowd("return season_claim_all(2, '2026-11');", 6, "2026-12-03 12:00")
    check(sum(o["tiers"] for o in out) == 30 and num("SELECT money FROM users WHERE userid = 2") == before + want and num("SELECT COUNT(*) FROM v3_season_claims WHERE userid = 2 AND season = '2026-11'") == 30,
          "six late claims at once pay each stop once", (out, want))
    names = php("return array_unique(array_map(fn ($m) => season_name(sprintf('2026-%02d', $m)), range(1, 12)));")
    check(len(names) == 12, "every month has a name of its own", names)
    check(php("return [season_name('2027-01'), strlen(season_badge_svg('2027-01')) > 200, strlen(season_badge_svg('2027-01', 50, false)) > 200];") == ["The Coal Line", True, True], "and it is the same one next year")


def season_page(srv):
    """for this one the server has its season clock on the 2nd of January, 2031"""
    sql("DELETE FROM v3_season WHERE userid = 2")
    sql("DELETE FROM v3_season_claims WHERE userid = 2")
    sql("INSERT INTO v3_season (userid, season, xp, premium, done) VALUES (2, '2030-12', 1300, 0, 0), (2, '2031-01', 850, 0, 0), (2, '2030-08', 12600, 0, UNIX_TIMESTAMP('2030-08-20'))")
    crew = [login(srv.base, "player1") for _ in range(3)]
    body = crew[0].get("/season.php")[2]
    t = text(body)
    check("The Tinsel Line still owes you 3 rewards" in t and "The Coal Line" in t and "Collect 2 rewards" in t, "the page keeps the two months apart", t[-1500:])
    check("One line, ridden to the end" in t and "The Carnival Line" in t and "20 Aug 2030" in t, "and has the row of badges on it", t[-1500:])
    forms = [form(s.get("/season.php")[2], "season.php?of=last") for s in crew]
    check(forms[0] and forms[0].get("season") == "2030-12", "the late button says which month it means", forms[0])
    out = [said(b) for b in together([lambda s=s, f=f: s.get("/season.php?of=last", f)[2] for s, f in zip(crew, forms)])]
    check(sum(int(n) for o in out for n in re.findall(r"Collected (\d+) reward", o)) == 3 and any("From December 2030" in o for o in out) and num("SELECT COUNT(*) FROM v3_season_claims WHERE userid = 2 AND season = '2030-12'") == 3 and num("SELECT COUNT(*) FROM v3_season_claims WHERE userid = 2 AND season = '2031-01'") == 0,
          "three presses at once collect each stop once between them, and leave this month's alone", out)
    check("still owes you" not in crew[0].get("/season.php")[2], "and then it is gone from the page")
    f = form(crew[0].get("/season.php")[2], "season.php")
    b = crew[0].get("/season.php", dict(f, season="2030-08"))[2]
    check("Too late for those" in said(b) and num("SELECT COUNT(*) FROM v3_season_claims WHERE season = '2030-08'") == 0, "a month long gone is refused politely", said(b))


def newer_work():
    kinds = ["prowls", "cons", "sittings", "roads", "nights", "sprung", "hunts", "insides", "inside_jobs", "lessons"]
    r = php("return array_values(array_filter(" + json.dumps(kinds) + ", fn ($k) => !isset(MCC_PROGRESS[$k], MCC_SEASON_POINTS[$k], MCC_LADDER_POINTS[$k])));")
    check(r == [], "each kind of the newer work is counted, on the season and on the ladder", r)
    for t in ("v3_season", "v4_week_ladder"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    r = php("foreach (" + json.dumps(kinds) + " as $k) { progress_add(2, $k); } return [season_status(2)['xp'], array_sum(array_intersect_key(MCC_SEASON_POINTS, array_flip(" + json.dumps(kinds) + "))), (int)$db->value('SELECT `points` FROM `v4_week_ladder` WHERE `userid` = 2 AND `week` = ?', [turf_week()]), array_sum(array_intersect_key(MCC_LADDER_POINTS, array_flip(" + json.dumps(kinds) + ")))];")
    check(r[0] == r[1] and r[2] == r[3], "and the points arrive", r)
    # the places that count them, by their real functions: so here only that the call is there; three of them are played below
    for f, what in (("Convoy.php", "'roads'"), ("Con.php", "'sittings'"), ("SchoolClass.php", "'lessons'"), ("Insider.php", "'insides'"), ("InsiderJob.php", "'inside_jobs'")):
        src = open(os.path.join(ROOT, "engine", "mods", f), encoding="latin-1").read()
        check(re.search(r"progress_add\(\$\w+, " + what, src) is not None, f"{f} counts {what}")

    # three of them played, by five requests at one moment: each happened once, and counts once
    for t in ("v4_con", "v4_con_known", "v4_scholars", "v4_school_papers", "v4_insider_know", "v3_progress"):
        sql(f"DELETE FROM {t} WHERE userid = 2") if one(f"SHOW TABLES LIKE '{t}'") else None
    sql("INSERT INTO courses (crNAME, crDESC, crCOST, crDAYS, crIQ) VALUES ('Anatomy', 'x', 100, 9, 5)")
    sql("UPDATE users SET level = 20, energy = maxenergy, money = 500000, course = (SELECT MAX(crID) FROM courses), cdays = 8 WHERE userid = 2")
    course = one("SELECT course FROM users WHERE userid = 2")
    sql("INSERT INTO v4_insider_know (userid, what, got, until) VALUES (2, 'docks.0.0', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 300000)")
    piece = one("SELECT MAX(id) FROM v4_insider_know WHERE userid = 2")
    mark = php("return array_values(array_filter(con_lobby(con_known(2), []), fn ($x) => $x['why'] === ''))[0]['mark'];")
    crowd(f"return con_begin(2, '{mark}', array_key_first(con_personas()));", 5)
    crowd(f"return is_array(school_attend(2, 0, {course}, 0));", 5)
    crowd(f"return is_array(insider_use(2, {piece}, 'sell', 'bell'));", 5)
    r = sql("SELECT stat, amount FROM v3_progress WHERE userid = 2 AND stat IN ('sittings', 'lessons', 'insides') ORDER BY stat")
    check(r == [["insides", "1"], ["lessons", "1"], ["sittings", "1"]], "a meeting, a lesson and something from work count once each, however many times they are pressed", r)
    sql("UPDATE users SET level = 10, course = 0, cdays = 0 WHERE userid = 2")

    # asked for only of those who have begun, and can finish today. The parts that depend on the hour are asked where the hour does not matter
    keys = ["prowl", "hunts", "night", "road", "spring", "marks", "lesson", "inside"]
    for t in ("v4_prowl", "v4_hunters", "v4_con", "v4_insider_know", "v4_siege_men", "v4_convoy_players", "v4_spring_crew", "v4_scholars", "v4_school_papers"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    facts = "$f = mission_facts(2, 30); return array_intersect_key($f, array_flip(" + json.dumps(keys) + "));"
    r = php(facts)
    check(set(r.values()) == {0} and len(r) == 8, "somebody who has opened none of it is asked for none of it", r)
    sql("INSERT INTO v4_prowl (userid, day, jobs, last, memo) VALUES (2, CURDATE(), 1, 0, '')")
    sql("INSERT INTO v4_hunters (userid, day, today, took, used) VALUES (2, CURDATE(), 1, 3, '')")
    sql("INSERT INTO v4_con (userid, mark, persona, state, met, last_day, data) VALUES (2, 'x', 'x', 'on', 1, CURDATE() - INTERVAL 1 DAY, '{}'), (2, 'y', 'x', 'on', 1, CURDATE(), '{}')")
    sql("INSERT INTO v4_insider_know (userid, what, got, until, state, mark) VALUES (2, 'x', 1, UNIX_TIMESTAMP() + 86400, 'held', 'zz')")
    r = php(facts)
    check(r["prowl"] == 1 and r["hunts"] == 1 and r["marks"] == 1 and r["inside"] == 1 and r["night"] == r["road"] == r["spring"] == r["lesson"] == 0, "begun and possible today is offered: what is left of today's evenings, and the one mark not yet seen today", r)
    r = php("$t = mission_facts(2, 30); $low = ['level' => 3] + $t; $out = []; foreach (['prowl', 'hunt', 'sitting', 'inside', 'night', 'road'] as $m) { $out[$m] = [mission_targets(MCC_MISSIONS[$m], $t), mission_targets(MCC_MISSIONS[$m], $low)]; } return $out;")
    flat = {k: [any(x) for x in v] for k, v in r.items()}
    check(flat["prowl"] == [True, False] and flat["hunt"] == [True, False] and flat["sitting"] == [True, False] and flat["inside"] == [True, True] and flat["night"] == [False, False] and flat["road"] == [False, False], "and never under the level it needs", r)
    for t in ("v4_prowl", "v4_hunters", "v4_con", "v4_insider_know"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    r = php("$out = []; foreach (MCC_MISSIONS as $k => $m) { if (isset($m['stat'], MCC_SEASON_POINTS[$m['stat']]) === false && in_array($m['stat'] ?? '', " + json.dumps(kinds) + ", true)) { $out[] = $k; } } return $out;")
    check(r == [], "no mission is for something the season does not know", r)


def weeks(srv):
    sql("DELETE FROM v4_ladder_wins")
    sql("DELETE FROM v4_week_ladder")
    sql("DELETE FROM v4_chronicle WHERE kind IN ('week', 'weekagain')")
    sql("DELETE FROM v4_chronicle_read WHERE source = 'weeks'") if one("SHOW TABLES LIKE 'v4_chronicle_read'") else None
    sql("DELETE FROM events WHERE evUSER IN (2, 3)")
    w = php("return array_map(fn ($i) => turf_week(time() - $i * 7 * 86400), range(0, 3));")
    sql(f"INSERT INTO v4_week_ladder (week, userid, band, points) VALUES ('{w[0]}', 3, 1, 9999), ('{w[1]}', 2, 1, 500), ('{w[1]}', 3, 1, 499), ('{w[1]}', 4, 2, 200), ('{w[2]}', 2, 1, 300), ('{w[2]}', 4, 2, 800), ('{w[3]}', 3, 1, 50)")
    # Monday, and everybody arrives at once
    out = crowd("return ladder_keep();", 6)
    rows = sql("SELECT week, band, userid, points, top FROM v4_ladder_wins ORDER BY week DESC, band")
    check(rows == [[w[1], "1", "2", "500", "1"], [w[1], "2", "4", "200", "0"], [w[2], "1", "2", "300", "0"], [w[2], "2", "4", "800", "1"], [w[3], "1", "3", "50", "1"]], "the weeks that are over are written down with their winners, and the one under way is not", rows)
    check(sorted(x for o in out for x in o) == sorted(w[1:4]), "six at once write each week once", out)
    ev = sql("SELECT evUSER FROM events WHERE evTEXT LIKE 'You won the week%'")
    check(ev == [["2"]] or sorted(ev) == [["2"], ["4"]], "whoever won last week is told, once, and nobody about older ones", ev)
    sql("DELETE FROM v4_week_ladder")
    check(php("return ladder_keep();") == [] and num("SELECT COUNT(*) FROM v4_ladder_wins") == 5, "the points are rubbed out and the names are not")
    r = php("return [turf_week(strtotime('2026-12-28 00:01:00') - MCC_LADDER_SHUT), turf_week(strtotime('2026-12-28 00:02:00') - MCC_LADDER_SHUT), ladder_week_ends('2026-W53')];")
    check(r[0] == "2026-W52" and r[1] == "2026-W53" and r[2][1] - r[2][0] in (601200, 604800, 608400), "last week is closed two minutes into Monday, so nothing done at midnight is lost", r)

    sql(f"UPDATE v4_ladder_wins SET userid = 987654 WHERE week = '{w[3]}'")          # somebody whose account is gone
    body = login(srv.base, "player1").get("/ladders.php")[2]
    t = text(body)
    check("The roll" in t and "Somebody who has left" in t and "Most weeks won" in t and "player1 (you)" in t, "the roll is on the page, with whoever has left", t[-1500:])
    body = login(srv.base, "player2").get("/viewuser.php?u=2")[2]
    check("Won the week twice, once over the whole town" in text(body), "and one line of it on a profile", text(body)[-1800:])
    sql("INSERT INTO v3_season (userid, season, xp, premium, done) VALUES (2, '2030-08', 12600, 0, 1) ON DUPLICATE KEY UPDATE done = 1")
    check("to its last stop in August 2030" in text(login(srv.base, "player2").get("/viewuser.php?u=2")[2]), "beside the last stops")
    check("pf-long" not in login(srv.base, "player2").get("/viewuser.php?u=1")[2], "and nothing on one that has neither")
    r = php("$q = fn () => $GLOBALS['db']->row('SELECT ' . season_profile_sql('2')); $a = $db->num_queries; $r = $q(); season_profile($r); return [$db->num_queries - $a, substr_count(season_profile(['rode' => '240:2030-08,2030-07,2030-06,2030-05', 'won' => '0:0:']), \"class='badge'\"), str_contains(season_profile(['rode' => '240:2030-08', 'won' => '0:0:']), '240 times')];")
    check(r == [1, 4, True], "it is read with the profile's own row, and twenty years of months still count right", r)

    r = php("$n = time(); chronicle_gather($n); chronicle_gather($n); return $db->all(\"SELECT `kind`, `who`, `data` FROM `v4_chronicle` WHERE `kind` IN ('week', 'weekagain') ORDER BY `at`\");")
    check([(x["kind"], int(x["who"])) for x in r if int(x["who"]) in (2, 4)] == [("week", 4), ("week", 2)], "the city's book has the best of each week, once", r)


def main():
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    sql("UPDATE users SET level = 10, jail = 0, hospital = 0 WHERE userid IN (2, 3)")
    port = int(os.environ.get("MCC_TEST_PORT", 8198))
    with tempfile.TemporaryDirectory() as d:                     # the server reads its season clock from a file, once there is one
        with open(os.path.join(d, "clock.php"), "w") as f:
            f.write("<?php if (is_file(__DIR__ . '/now')) { $GLOBALS['mcc_season_now'] = strtotime(file_get_contents(__DIR__ . '/now')); }")
        with open(os.path.join(d, "clock.ini"), "w") as f:
            f.write(f"auto_prepend_file={d}/clock.php\n")
        ini = os.environ.get("PHP_INI_SCAN_DIR")
        os.environ["PHP_INI_SCAN_DIR"] = (ini or "") + ":" + d
        with Server(port) as srv:
            del os.environ["PHP_INI_SCAN_DIR"]
            os.environ.update({"PHP_INI_SCAN_DIR": ini} if ini else {})
            login(srv.base, "player1").get("/explore.php")           # the first visit brings the database up to date
            check(num("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND ((table_name = 'v3_daily' AND column_name = 'spares') OR (table_name = 'v3_season' AND column_name = 'done') OR (table_name = 'v4_ladder_wins' AND column_name = 'kept'))") == 3, "the tables are there")
            r = php("foreach ([281, 282, 283] as $n) { foreach (schema_steps()[$n] as $q) { preg_match('/^\\s*(ALTER|CREATE)/', $q) ? $db->change_table($q) : $db->run($q); } } return true;")
            check(r is True, "and the steps can be started twice")
            spares()
            spares_page(srv)
            season()
            newer_work()
            weeks(srv)
            with open(os.path.join(d, "now"), "w") as f:
                f.write("2031-01-02 14:00")
            season_page(srv)
    print("\n" + ("all good" if not failed else f"{failed} failed"))
    sys.exit(1 if failed else 0)


main()
