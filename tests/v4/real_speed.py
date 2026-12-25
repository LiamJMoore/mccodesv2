#!/usr/bin/env python3
"""LMCodes: speed with three thousand residents in the game: how much the pages before and in a fight ask, that what is asked for all at once is what each
source says by itself, who the minute's work touches, and that the counts and the lists go by a key.  python3 tests/v4/real_speed.py  (needs a fresh game from tools/dev/setup.php)

How much is read is told by the database's own counters for one connection (Handler_read_...), not by how long it took."""
import html
import json
import os
import re
import subprocess
import sys
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")
MANY = 3000


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    return int(float(sql(q)[0][0] or 0))


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; "
                        # how many rows of tables and keys this connection has read since the last time it was asked
                        "$rows = function () use ($db): int { static $was = 0; $n = 0; foreach ($db->all(\"SHOW SESSION STATUS LIKE 'Handler_read%'\") as $r) { $n += (int)array_values($r)[1]; } $new = $n - $was; $was = $n; return $new; }; "
                        + code, ROOT], capture_output=True, text=True, errors="replace", cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def told(code):
    out = php(code)
    try:
        return json.loads(out)
    except ValueError:
        return {"wrong": out}


def asked(body):
    m = re.search(r'class="foot">(\d+) queries', body)
    return int(m.group(1)) if m else -1


def words(body):
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body.split('<div class="page">')[-1])))


print("A throng")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
sql("DELETE FROM v4_residents")
sql(f"DELETE FROM settings WHERE conf_name IN ('resident_target', 'resident_paused')")
sql(f"SET sql_mode = ''; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('resident_target', '{MANY}', 'string'), ('resident_paused', '1', 'int')")          # nobody comes, goes or moves while we look
base = num("SELECT MAX(userid) FROM users")
cities = [int(r[0]) for r in sql("SELECT cityid FROM cities ORDER BY cityid")]
away = f"IF(MOD(n, 5) = 0, {cities[-1]}, {cities[0]})"          # four in five are in the first city
n = " CROSS JOIN ".join(f"(SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) AS t{i}" for i in range(4))
seq = f"(SELECT t0.d + 10 * t1.d + 100 * t2.d + 1000 * t3.d + 1 AS n FROM {n}) AS s WHERE n <= {MANY}"
sql("SET sql_mode = ''; INSERT INTO users (userid, username, login_name, userpass, pass_salt, email, user_level, level, money, crystals, bankmoney, energy, maxenergy, will, maxwill, brave, maxbrave, hp, maxhp, location, gang, gender, laston, signedup, hospreason, jail_reason, new_events, new_mail)"
    f" SELECT {base} + n, CONCAT('Test Lodger ', n, ' (resident)'), CONCAT('lodger', n), '', '', CONCAT('lodger', n, '@example.invalid'), 0, 1 + MOD(n, 60), 100, 0, -1, 100, 100, 100, 100, 10, 10, 100, 100, {away}, 0, 'Male', 0, 1000, '', '', 0, 0 FROM {seq}")
sql(f"SET sql_mode = ''; INSERT INTO userstats (userid, strength, agility, guard, labour, IQ) SELECT userid, 10 + level * 5, 10 + level * 5, 10 + level * 5, 10, 10 FROM users WHERE userid > {base}")
sql(f"SET sql_mode = ''; INSERT INTO v4_residents (userid, state, due, trade, temper, ambition, starts, home, came) SELECT userid, 1, 4000000000, 'docks', 'kind', 'shop', MOD(userid, 24), IF(MOD(userid, 50) = 0, {cities[-1]}, location), 1000 FROM users WHERE userid > {base}")
sql(f"UPDATE users SET hospital = 1 + MOD(userid, 9) WHERE userid > {base} AND MOD(userid, 100) = 0")
sql(f"UPDATE users SET jail = 1 + MOD(userid, 9) WHERE userid > {base} AND MOD(userid, 150) = 1")
sql("ANALYZE TABLE users, v4_residents, userstats")
check(num("SELECT COUNT(*) FROM v4_residents WHERE state = 1") == MANY, f"{MANY} residents are in the game")
sql("UPDATE users SET level = 20, hp = 400, maxhp = 400, energy = 100, maxenergy = 100, hospital = 0, jail = 0, laston = UNIX_TIMESTAMP(), signedup = 1000 WHERE userid IN (1, 2, 3, 4)")
sql(f"UPDATE users SET location = {cities[0]} WHERE userid IN (1, 2, 3, 4)")
sql("UPDATE userstats SET strength = 1000, agility = 1000, guard = 1000 WHERE userid IN (1, 2, 3, 4)")

print("\nAll at once")
# three players with something in most places a bonus comes from
now = "UNIX_TIMESTAMP()"
sql("SET sql_mode = ''; REPLACE INTO v4_families (userid, name, crest, founded, born, start, papers, favour_week, wish) VALUES (2, 'Kettle', '', 1, 1, '', '', '', ''), (3, 'Pike', '', 1, 1, '', '', '', '')")
sql(f"SET sql_mode = ''; REPLACE INTO v3_travel (userid, dest, arrives) VALUES (4, {cities[-1]}, {now} + 90000)")
sql(f"SET sql_mode = ''; REPLACE INTO v4_islands (userid, seed, name, bought, paid_until, shoot) VALUES (3, 5, 'Rock', 1, {now} + 900000, 2)")
got = told("""
    foreach ([2, 3] as $id) {
        foreach (array_slice(array_keys(MCC_FAMILY_TRAITS), $id - 2, 5) as $t) { $db->run('REPLACE INTO v4_family_traits (userid, trait, generation) VALUES (?, ?, 1)', [$id, $t]); }
        foreach (array_keys(MCC_SKILLS) as $i => $s) { if ($i % 3 === $id - 2) { $db->run('REPLACE INTO v4_skills (userid, skill, ranks) VALUES (?, ?, 2)', [$id, $s]); } }
        $k = array_keys(MCC_CAREERS);
        $db->run("SET sql_mode = ''"); $db->run("REPLACE INTO v4_career (userid, job, trade, perk, left_trade, left_perk, way, told, shift) VALUES (?, 1, ?, 1, ?, 2, '', '', '')", [$id, $k[$id - 2], $k[$id]]);
        $db->run("REPLACE INTO v4_home (userid, will, crop) SELECT userid, maxwill, '' FROM users WHERE userid = ?", [$id]);
        foreach (array_slice(array_keys(MCC_FITTINGS), $id - 2, 4) as $i => $f) { $db->run('REPLACE INTO v4_home_fittings (userid, kind, level, room) VALUES (?, ?, 2, ?)', [$id, $f, $i + 1]); }
        $db->run("REPLACE INTO v3_perks (userid, perk, value, bought) VALUES (?, 'landmark', ?, 1)", [$id, array_keys(MCC_LANDMARK_KINDS)[$id] . ':3:' . (time() + 90000) . ':2']);
    }
    echo json_encode(['sources' => count($GLOBALS['mcc_beside_sources'])]);""")
check(got.get("sources", 0) >= 10, "the sources say what they read", got)
ask = "$tell = function (array $ids): array { $o = []; foreach ($ids as $id) { foreach (array_keys(MCC_BONUS_KINDS) as $k) { $o[$id][$k] = [bonus_percent($id, $k), bonus_parts($id, $k)]; } } return $o; }; "
one = told(ask + "$q = $db->num_queries; $kinds = $tell([2]); echo json_encode(['q' => $db->num_queries - $q, 'k' => $kinds]);")
alone = dict(one.get("k", {}))
for i in (3, 4):
    alone.update(told(ask + f"echo json_encode($tell([{i}]));"))
both = told(ask + "bonus_prime([2, 3, 4]); $q = $db->num_queries; $kinds = $tell([2, 3, 4]); echo json_encode(['q' => $db->num_queries - $q, 'k' => $kinds]);")
some = sum(1 for k in alone.get("2", {}).values() if k[1])
check(some >= 5 and both.get("k") == alone, "every bonus of three players is the same, asked for at once or one by one, and so is where it comes from", (some, [(i, k, alone[i][k], both["k"][i][k]) for i in alone for k in alone[i] if "k" in both and both["k"][i][k] != alone[i][k]][:4] or both))
check(both.get("q", 99) < 2 * one.get("q", 0), "asked for all at once, three players take less than two would one by one", (both.get("q"), one.get("q")))
again = told(ask + "bonus_prime([2, 3]); bonus_prime([2, 3]); $a = $tell([2, 3]); bonus_prime([3, 2, 4]); echo json_encode(['same' => $a === $tell([2, 3]), 'none' => beside_read([], ['family']), 'nobody' => bonus_percent(99999999, 'crime_pay')]);")
check(again == {"same": True, "none": [], "nobody": 0}, "read twice it stays the same, and nobody is no trouble", again)
kits = told("$q = $db->num_queries; $a = fight_fighters([2, 3]); $q = $db->num_queries - $q; $b = fight_fighters([2, 3]); $why = fight_refusal($a[2], $a[3]); $road = fight_refusal(fight_fighters([4])[4], $a[3]); echo json_encode(['q' => $q, 'same' => $a === $b, 'why' => $why, 'road' => $road]);")
check(kits.get("same") is True and kits.get("road") == "You are travelling.", "whoever is on the road is told so, and not fought", kits)

check(0 < kits.get("q", 99) <= 10, "two fighters with everything that counts for them are read in at most ten queries", kits)

print("\nPages")
sql("DELETE FROM v3_travel")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "a player comes in")
    them = num(f"SELECT userid FROM users WHERE userid > {base} AND hospital = 0 AND jail = 0 AND level = 20 AND location = {cities[0]} LIMIT 1")
    seen = {}
    for page, has in ((f"attack.php?ID={them}", "Test Lodger"), ("attack.php?ID=3", ""), ("attack.php?ID=2", "yourself"), ("battletent.php", ""), ("targets.php", ""), ("wanted.php", ""), ("edge.php", ""), ("showroom.php", ""), ("showroom.php?v=meet", ""),
                      ("explore.php", ""), ("monorail.php", ""), ("weather.php", ""), ("fedjail.php", ""), ("userlist.php?who=all", "Test Lodger"), ("usersonline.php", ""), ("hospital.php", "Test Lodger"), ("jail.php", "Test Lodger"), ("residents.php", "Test Lodger")):
        p.get("/" + page)                                            # the first look of the day may have something to settle
        code, _, body = p.get("/" + page)
        seen[page] = asked(body)
        check(code == 200 and not BAD.search(body) and has in body and 0 < seen[page] <= 24, f"{page.replace(str(them), 'a resident')} opens in at most 24 queries", (code, seen[page], words(body)[:200]))
    # the first blow and the ones after it
    face = p.get(f"/attack.php?ID={them}")[2]
    tok = re.search(r"name='verf' value='([^']+)'", face)
    start = re.search(r"name='do' value='(\w+)'", face)
    check(tok is not None and start is not None, "there is somebody to fight", words(face)[:300])
    if tok and start:
        fight = p.get(f"/attack.php?ID={them}", {"do": start.group(1), "verf": tok.group(1)})[2]
        on = num("SELECT COUNT(*) FROM v4_fights WHERE attacker = 2 AND state = 'on'")
        body = p.get("/attack.php")[2] if on else fight
        check(on == 1 and not BAD.search(body) and 0 < asked(body) <= 24, "a fight that is on opens in at most 24 queries", (on, asked(body), words(fight)[:300]))
    far = num(f"SELECT COUNT(*) FROM users WHERE userid > {base} AND location = {cities[0]}")
    text = words(p.get(f"/monorail.php")[2])
    check(f"{far:,} residents there" in text, "the line counts who is in a city, not who lives there", (far, re.findall(r"[\d,]+ residents there", text)))

print("\nBy a key")
sql("DELETE FROM v4_fights; UPDATE users SET attacking = 0")
tent = num("SELECT COUNT(*) FROM challengebots")
truth = {c: num(f"SELECT COUNT(*) FROM users WHERE user_level = 0 AND location = {c} AND username LIKE '%(resident)'") for c in cities}
sql("SET sql_mode = ''; INSERT INTO challengebots (cb_npcid, cb_money) SELECT 999999, 1 FROM (SELECT 1) AS x")          # a fighter who is gone counts for nobody
got = told("$o = []; foreach (travel_cities() as $c => $r) { $o['t'][$c] = $r['folk']; $o['s'][$c] = city_state($c)['folk']; } $rows(); city_state(" + str(cities[-1]) + "); $o['read'] = $rows(); $o['line'] = count(travel_cities(false)); $o['plain'] = $rows(); echo json_encode($o);")
check(got.get("t") == {str(c): n for c, n in truth.items()} == got.get("s"), "both counts of the residents in a city are right", (truth, got))
check(got.get("read", MANY) < truth[cities[-1]] + 600, "and one city is counted by reading the key for that city", got.get("read"))
check(got.get("line") == len(cities) and got.get("plain", MANY) < 200, "a page that only needs the cities counts nobody", got)
sql("DELETE FROM challengebots WHERE cb_npcid = 999999")
got = told("""$o = []; $me = fight_fighters([2])[2]; $row = $db->row('SELECT `u`.*, `s`.* FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = 2'); $rows();
    $f = fight_fighters([2, %d]); $o['fighters'] = $rows();
    fight_refusal($f[2], $f[%d]); $o['refusal'] = $rows();
    bonus_prime([2, 3, 4]); $o['bonus'] = $rows();
    resident_some(1, '1 = 1', []); $o['drawn'] = $rows();
    echo json_encode($o);""" % (them, them))
check(len(got) == 4 and all(v < 700 for v in got.values()), "two fighters, whether they may fight, every bonus and one resident drawn by lot are found without reading everybody", got)

print("\nThe minute")
who = f"userid > {base} AND (hospital > 0 OR jail > 0)"
was = {int(u): (int(h), int(j)) for u, h, j in sql(f"SELECT userid, hospital, jail FROM users WHERE {who}")}
sql("UPDATE users SET hospital = 2, jail = 7 WHERE userid = 3")
sql("UPDATE users SET hospital = 5 WHERE userid = 4")
code = """define('CRON_OVERRIDE', true); require_once 'crons/CronHandler.php'; require_once 'crons/classes/CronOneMinute.php';
    $c = CronOneMinute::getInstance($db); (new ReflectionProperty('CronHandler', 'pendingIncrements'))->setValue($c, %d); $rows(); $q = $db->num_queries; $c->updateJailHospitalTimes(); $q = $db->num_queries - $q; echo json_encode(['read' => $rows(), 'q' => $q]);"""
got = told(code % 3)
now_in = {int(u): (int(h), int(j)) for u, h, j in sql(f"SELECT userid, hospital, jail FROM users WHERE userid > {base} AND userid IN ({','.join(map(str, was))})")}
check(now_in == {u: (max(0, h - 3), max(0, j - 3)) for u, (h, j) in was.items()} and len(was) >= 40, "three minutes come off everybody who is in, and nobody goes below nothing", len(was))
check([list(map(int, r)) for r in sql("SELECT hospital, jail FROM users WHERE userid IN (3, 4) ORDER BY userid")] == [[0, 4], [2, 0]], "off a player in both places from both")
check([list(r) for r in sql("SELECT conf_name, conf_value FROM settings WHERE conf_name IN ('hospital_count', 'jail_count') ORDER BY conf_name")] == [["hospital_count", "1"], ["jail_count", "1"]], "the two numbers in the menu count players")
check(got.get("read", MANY) < MANY / 2 and got.get("q", 99) <= 6, "it reads those who are in, not the whole city, in a handful of statements", got)
check(num(f"SELECT COUNT(*) FROM users WHERE userid > {base} AND (hospital < 0 OR jail < 0)") == 0 and num(f"SELECT COUNT(*) FROM users WHERE {who}") < len(was), "the rest of the city is as it was")
sql("UPDATE users SET hospital = 0, jail = 0")
got = told(code % 1)
check(got.get("q", 99) <= 5 and got.get("read", MANY) < MANY, "with nobody in, there is nothing to change", got)

print("\nA black eye")
sql("DELETE FROM v4_look_marks")
got = told("""$f = fn (int $a, int $d): array => ['attacker' => $a, 'defender' => $d]; $o = [];
    foreach ([[%d, %d], [%d, 2], [3, %d]] as [$a, $d]) {
        $two = fight_fighters([$a, $d]); $id = $db->insert('v4_fights', ['attacker' => $a, 'defender' => $d, 'city' => 1, 'state' => 'on', 'turn' => 1, 'a_hp' => 1, 'a_max' => 9, 'd_hp' => 1, 'd_max' => 9, 'kit' => '{}', 'log' => '[]', 'started' => time(), 'acted' => time()]);
        $db->transaction(fn () => fight_lose(fight_get($a, $id, true), $two[$a], $two[$d]));
    }
    echo json_encode(array_map('intval', array_column($db->all('SELECT userid FROM v4_look_marks ORDER BY userid'), 'userid')));""" % (base + 1, base + 2, base + 3, base + 1))
check(got == [3, base + 3], "goes to whoever starts on somebody and loses, but not between two residents: every fresh face is told on every page", got)

print("\nCounted once")
sql(f"UPDATE users SET hospital = 1 + MOD(userid, 9) WHERE userid > {base} AND MOD(userid, 100) = 0; UPDATE users SET jail = 1 + MOD(userid, 9) WHERE userid > {base} AND MOD(userid, 150) = 1; UPDATE users SET jail = 3 WHERE userid > {base} AND MOD(userid, 300) = 0")
up = {h: num(f"SELECT COUNT(*) FROM users AS u INNER JOIN v4_residents AS r ON r.userid = u.userid WHERE r.state = 1 AND u.hospital = 0 AND u.jail = 0 AND MOD({h} + 24 - r.starts, 24) < 15") for h in range(24)}
hours = "$h = []; foreach (range(0, 23) as $i) { $h[$i] = resident_up_count($i); } "
kept = "$set = get_site_settings(); "
sql("UPDATE settings SET conf_value = JSON_REMOVE(conf_value, '$.starts') WHERE conf_name = 'resident_marks'")
got = told(kept + hours + "echo json_encode(['h' => $h, 'n' => resident_here_told()]);")
check(got == {"h": list(up.values()), "n": MANY}, "with no round to go by, those who are up at any hour are counted", (got, up))
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'")
hour = "$s = resident_settings()['marks']; $s['starts_at'] = intdiv(time(), 3600); resident_marks_keep($s); $rows(); "      # a round reads the hours again when the clock has struck, which is not what is asked here
got = told("$rows(); resident_run(0.0, 0, $more, 0); $first = $rows(); " + hour + " resident_run(0.0, 0, $more, 0); $o = ['first' => $first, 'again' => $rows()]; " + kept + hours + "$rows(); $o['h'] = $h; resident_up_count(12); $o['up'] = $rows(); $o['n'] = resident_here_told(); $o['told'] = $rows(); echo json_encode($o);")
sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
check(got.get("h") == list(up.values()) and got.get("n") == MANY, "a round leaves how many there are, and a page that goes by it says the same", (got, up))
check(got.get("told", MANY) < 50 and got.get("up", MANY) < 700, "without reading everybody", got)
check(got.get("again", 9 * MANY) < 2 * MANY, "and a round in which nobody comes or goes counts them once", got)
got = told("""$o = []; $q = fn (): int => $db->num_queries; $o['a'] = resident_here_count(); $n = $q(); $o['b'] = resident_here_count(); $o['asked'] = $q() - $n;
    $id = resident_depart(); $o['gone'] = resident_here_count(); $o['back'] = resident_arrive(0) === $id; $o['c'] = resident_here_count(); echo json_encode($o);""")
check(got == {"a": MANY, "b": MANY, "asked": 0, "gone": MANY - 1, "back": True, "c": MANY}, "how many are here is counted once, and again when one has gone or come", got)
got = told("""$o = []; foreach ($db->all('EXPLAIN SELECT STRAIGHT_JOIN `u`.`userid` FROM `v4_residents` AS `r` FORCE INDEX (`lately`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE ' . resident_up_sql('r', 'u') . ' ORDER BY `r`.`did_at` DESC, `r`.`userid` DESC LIMIT 6', [12]) as $r) { $o[$r['table']] = $r['possible_keys']; } echo json_encode($o);""")
check(got.get("u") == "PRIMARY", "whether somebody is on their feet is never looked up by a key that ten thousand share", got)
sold = num("SELECT MIN(k.sitemITEMID) FROM shopitems AS k INNER JOIN shops AS s ON s.shopID = k.sitemSHOP INNER JOIN cities AS c ON c.cityid = s.shopLOCATION WHERE c.cityminlevel <= 1")
sql("DELETE FROM v3_recipes; DELETE FROM v3_recipe_parts")
some = []
for n, name, least, parts in ((901, "One is not sold", 1, (sold, 99999)), (902, "Later", 50, (sold,)), (903, "All sold", 1, (sold,))):
    sql(f"INSERT INTO v3_recipes (id, name, result_item, min_level) VALUES ({n}, '{name}', 1, {least}); INSERT INTO v3_recipe_parts (recipe, item, qty) VALUES " + ", ".join(f"({n}, {i}, 1)" for i in parts))
    some.append(told("echo json_encode(array_map(fn (int $l): bool => mission_facts(2, $l)['recipes'] > 0, [1, 34, 99]));"))
check(some == [[False] * 3, [False, False, True], [True] * 3], "a mission to make something is given only when the parts of something can be bought", some)

print("\nWho does the minute")
CODE = re.search(r"'code' => '([^']+)'", open(os.path.join(ROOT, "config.php"), encoding="latin-1").read()).group(1)


def setting(name, value):
    sql(f"UPDATE settings SET conf_value = '{value}' WHERE conf_name = '{name}'")


def left(page, clock, ago):
    """Open a page with the minute, the coins and the residents' round due for so many seconds, when clock.php last ran so long ago: which of the three it left alone.
    Slow machines: what took so long that the answer could be another is done again."""
    for _ in range(9):
        t = int(time.time())
        setting("engine_clock_at", t - clock)
        for k in ("engine_coin_due", "engine_resident_due"):
            setting(k, t - ago)
        sql(f"UPDATE cron_times SET last_run = NOW() - INTERVAL {60 + ago} SECOND WHERE name = 'minute-1'")
        was = sql("SELECT last_run FROM cron_times WHERE name = 'minute-1'")
        p.get(page)
        out = {"minute": sql("SELECT last_run FROM cron_times WHERE name = 'minute-1'") == was, "coins": num("SELECT conf_value FROM settings WHERE conf_name = 'engine_coin_due'") == t - ago, "round": num("SELECT conf_value FROM settings WHERE conf_name = 'engine_resident_due'") == t - ago}
        if time.time() - t < 12:
            break
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    p.get("/index.php")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    setting("use_timestamps_over_crons", 1)
    check(left("/index.php", 30, 3) == {"minute": True, "coins": True, "round": True}, "while clock.php runs, a page leaves it what has only just fallen due")
    check(left("/live.php", 30, 3)["round"] and left("/live.php", 30, 3)["minute"], "and so does an open tab")
    got = left("/index.php", 30, 60)
    check(not got["minute"] and not got["coins"], "what it does not come for, a page does after all", got)
    check(not left("/live.php", 30, 60)["round"], "or an open tab")
    got = left("/index.php", 3600, 3)
    check(not got["minute"] and not got["coins"], "and where it has stopped, or never ran, nobody waits for it", got)
    check(not left("/live.php", 3600, 3)["round"], "nor does an open tab")
    setting("use_timestamps_over_crons", 0)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    setting("engine_resident_due", 4000000000)

    # the lists
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangAMENT, gangRESPECT, gangCAPACITY, gangPRESIDENT) VALUES (900, 'Lamp Lodge 9 (residents)', '', '', '', 100, 5, 2); UPDATE users SET gang = 900 WHERE userid = 2")
    body = p.get("/userlist.php")[2]
    row = next((r for r in re.findall(r"<li class='real.*?</li>", body, re.S) if "Lamp Lodge 9" in r), "")
    check(row != "" and "resident" not in words(row), "a player in a residents' gang has nothing in their row that says they are one", row)
    check(f">Residents <small>{MANY:,}<" in body, "the list knows how many residents there are")
    now_up = p.get("/usersonline.php")[2]
    check("text-overflow" not in open(os.path.join(ROOT, "css", "page", "usersonline.css"), encoding="latin-1").read() and "faces" in now_up, "no name is cut short on the page of who is about")
    sql("UPDATE users SET gang = 0 WHERE userid = 2; DELETE FROM gangs WHERE gangID = 900")

# a page has the residents' lock when clock.php comes: it waits a moment, or that minute's turns are lost
hour = php("echo date('G');")
sql(f"UPDATE v4_residents SET due = 4000000000, starts = {hour}; UPDATE v4_residents SET due = 1 ORDER BY userid LIMIT 3")
setting("resident_paused", 0)
hold = subprocess.Popen(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; $db->value(\"SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 9)\"); echo \"held\\n\"; fgets(STDIN);", ROOT], stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True, cwd=ROOT)
hold.stdout.readline()
code = "define('MCC_CITY_CLOCK', true); echo json_encode(['turns' => resident_run(9000.0, 3, $more, 0)]);"
clock = subprocess.Popen(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; echo \"here\\n\"; ob_implicit_flush(); " + code, ROOT], stdout=subprocess.PIPE, text=True, cwd=ROOT)
clock.stdout.readline()
for _ in range(400):                                             # until it stands in the line, or has gone away
    if clock.poll() is not None or num("SELECT COUNT(*) FROM information_schema.processlist WHERE db = DATABASE() AND info LIKE '%GET_LOCK%mcc_residents%' AND id <> CONNECTION_ID()"):
        break
    time.sleep(0.01)
hold.stdin.write("\n")
hold.stdin.flush()
said = clock.communicate(timeout=60)[0]
hold.wait()
check('"turns":3' in said, "a page that is at it when clock.php comes does not cost the residents their minute", said)
setting("resident_paused", 1)

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
