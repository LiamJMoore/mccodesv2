#!/usr/bin/env python3
"""LMCodes: residents worth the walk: who is on the list under the targets, what is said of each, and what a resident's profile tells of their
fights (engine/mods/ResidentMatch.php).  python3 tests/v4/res2_match.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def near(sess):
    """The list on the page: [(number, the line, attack or city)], and the whole of it."""
    part = re.search(r"<section class='tg-near'.*?</section>", sess.get("/targets.php")[2], re.S)
    part = part.group(0) if part else ""
    return [(int(re.search(r"viewuser\.php\?u=(\d+)", li).group(1)), re.search(r"<b class='t-\w+'>(.*?)\.</b>", li).group(1), "attack.php?ID=" in li) for li in re.findall(r"<li\b.*?</li>", part, re.S)], part


def like(level):
    """player1 at this level, and as strong and as well armed as the middling resident of it."""
    who = one(f"SELECT userid FROM users JOIN v4_residents USING (userid) JOIN userstats USING (userid) WHERE v4_residents.state = 1 ORDER BY ABS(CAST(level AS SIGNED) - {level}), strength + agility + guard, userid LIMIT 1")
    sql(f"UPDATE users m JOIN users r ON r.userid = {who} SET m.level = {level}, m.maxhp = r.maxhp, m.hp = r.maxhp, m.equip_primary = r.equip_primary, m.equip_secondary = 0, m.equip_armor = r.equip_armor WHERE m.userid = 2")
    sql(f"UPDATE userstats m JOIN userstats r ON r.userid = {who} SET m.strength = r.strength, m.agility = r.agility, m.guard = r.guard WHERE m.userid = 2")


print("Sums")
got = json.loads(php("""echo json_encode(['six' => resident_match_pick([1 => 1, 2 => 9, 3 => 0.5, 4 => 2.1, 5 => 1.2, 6 => 0.1, 7 => 0.9, 8 => 1, 9 => 1]),
    'far' => resident_match_pick([1 => 90, 2 => 1, 3 => 0.4, 4 => 0.001, 5 => 2.3], [2, 5]), 'few' => resident_match_pick([1 => 90, 2 => 1, 3 => 0.4, 4 => 0.001, 5 => 2.3]), 'none' => resident_match_pick([]), 'zero' => resident_match_pick([7 => 0.0, 8 => 1e12]),
    'ends' => array_map(function (float $r): string {
        $k = ['level' => 1, 'strength' => 1000.0, 'agility' => 1000.0, 'guard' => 1000.0, 'max' => 1000, 'weapons' => ['primary' => [1, 100]], 'armour_id' => 0, 'armour' => 0, 'damage_bonus' => 0, 'guard_bonus' => 0];
        return fight_read($k, $k, (int)round(100000 * $r), 100000)[0];
    }, [0.499, 0.501, 2.199, 2.201])]);"""))
check(got["six"] == [1, 3, 4, 5, 7, 8], "six real fights at most, in the order they came, and no foregone one", got["six"])
check(got["few"] == [2, 5, 3] and got["none"] == [] and sorted(got["zero"]) == [7, 8], "with one real fight, the two least foregone make it three", got)
check(got["far"] == [2, 3, 1], "a train is worth taking for a real fight, not for a foregone one", got["far"])
check(got["ends"][0] == "You will probably lose" and got["ends"][1] == "They have the edge" and got["ends"][2] == "You have the better of it" and got["ends"][3] == "This should be short work", "a foregone one is one of the two lines at the ends of fight_read()", got["ends"])

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    check("No resident near your level" in p.get("/targets.php")[2], "with no residents it says so")
    check(php("for ($n = 0; $n < 600; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');") == "600", "six hundred have moved in")
    sql("UPDATE users SET location = 1 WHERE userid = 2")

    print("Who is on it")
    for level in (1, 20, 90):
        like(level)
        rows, part = near(p)
        ids = ",".join(str(r[0]) for r in rows) or "0"
        lv = [int(x) for (x,) in sql(f"SELECT level FROM users WHERE userid IN ({ids})")]
        low, high = (1, 3) if level == 1 else (level * 4 // 5, level * 5 // 4)
        check(3 <= len(rows) <= 6 and len({r[0] for r in rows}) == len(rows) and all(low <= x <= high for x in lv), f"level {level}: {len(rows)} of them, from {min(lv or [0])} to {max(lv or [0])}", (rows, lv))
        real = [r for r in rows if r[1] not in ("This should be short work", "You will probably lose")]
        sure = [r for r in rows[:2] if level < 10 and r[1] == "This should be short work"]        # a newcomer's list begins with two they should win: tests/v4/real_fights.py
        check(len(real) + len(sure) == len(rows) or len(rows) == 3, f"level {level}: {len(real)} real fights, and foregone ones only to make up three", rows)
        if not any(r[2] for r in rows):             # by chance they all live elsewhere: bring them here, and look again
            sql(f"UPDATE users SET location = 1 WHERE userid IN ({ids})")
            rows, part = near(p)
        # against the page where the energy is spent, in a city with no weather to speak of and a player with no skills
        here = [r for r in rows if r[2]]
        there = [re.search(r"class='verdict v-\w+'><h4>(.*?)</h4>", p.get(f"/attack.php?ID={r[0]}")[2]).group(1) for r in here[:3]]
        order = ["You will probably lose", "They have the edge", "It could go either way", "You have the better of it", "This should be short work"]
        check(here and all(abs(order.index(a[1]) - order.index(b)) <= 1 for a, b in zip(here, there)), f"level {level}: the attack page says about the same", (here[:3], there))
        check(near(p)[0] == rows, f"level {level}: looking again does not deal again")
    like(20)
    sql("UPDATE userstats SET strength = 1, agility = 1, guard = 1 WHERE userid = 2")
    rows, part = near(p)
    check(len(rows) == 3 and all(r[1] == "You will probably lose" for r in rows), "somebody far too weak gets three, and is not flattered", rows)
    like(20)
    was = near(p)[0]
    sql("UPDATE users SET hp = 2 WHERE userid = 2")
    now = near(p)[0]
    check([r[0] for r in now] == [r[0] for r in was] and all(r[1] == "You will probably lose" for r in now), "hurt, the same people are on it, and the lines are about a hurt player", (was, now))
    sql("UPDATE users SET hp = maxhp WHERE userid = 2")
    check("first two you beat in a day" in part and part.count("(resident)") + part.count("resident</") >= 3, "what a third win in a day is worth is said, and all are marked", part[:400])

    print("Who is not")
    near_sql = "SELECT u.userid FROM users u JOIN v4_residents r USING (userid) WHERE u.level BETWEEN 16 AND 24"
    # everybody in reach is put in the first city or the second, so that those taken out would otherwise be on the list
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.location = IF(u.userid % 4 = 0, 2, 1) WHERE u.level BETWEEN 16 AND 24")
    away = one("SELECT cityname FROM cities WHERE cityid = 2")
    sql("UPDATE cities SET cityminlevel = 1 WHERE cityid = 2")
    gang = one("SELECT gangID FROM gangs LIMIT 1") or "77"
    out = {}
    for why, do, undo in (
            ("in hospital", "UPDATE users SET hospital = 9 WHERE userid = {}", "UPDATE users SET hospital = 0 WHERE userid = {}"),
            ("in jail", "UPDATE users SET jail = 9 WHERE userid = {}", "UPDATE users SET jail = 0 WHERE userid = {}"),
            ("half dead", "UPDATE users SET hp = 5 WHERE userid = {}", "UPDATE users SET hp = maxhp WHERE userid = {}"),
            ("with a price on them", "INSERT INTO v3_bounties (target, placer, amount, status, placed, ends) VALUES ({}, 3, 5000, 'open', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 86400)", "DELETE FROM v3_bounties WHERE target = {}"),
            ("on a train", "INSERT INTO v3_travel (userid, dest, left_at, arrives) VALUES ({}, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 900)", "DELETE FROM v3_travel WHERE userid = {}"),
            ("lying low", "INSERT INTO v4_heat (userid, file, low_until) VALUES ({}, '', UNIX_TIMESTAMP() + 900) ON DUPLICATE KEY UPDATE low_until = VALUES(low_until)", "UPDATE v4_heat SET low_until = 0 WHERE userid = {}"),
            ("gone from the city", "UPDATE v4_residents SET state = 0 WHERE userid = {}", "UPDATE v4_residents SET state = 1 WHERE userid = {}"),
            ("in your own gang", f"UPDATE users SET gang = {gang} WHERE userid IN (2, {{}})", "UPDATE users SET gang = 0 WHERE userid IN (2, {})")):
        rows = near(p)[0]
        who = rows[0][0]
        sql(do.format(who))
        rows = near(p)[0]
        check(rows and who not in [r[0] for r in rows], f"nobody {why}", (who, rows))
        sql(undo.format(who))
    # and one in the other city, which would be named
    sql(f"UPDATE users SET location = 2 WHERE userid IN (SELECT userid FROM (SELECT u.userid FROM users u JOIN v4_residents r USING (userid) WHERE u.level BETWEEN 16 AND 24) x)")
    rows, part = near(p)
    check(rows and not any(r[2] for r in rows) and part.count(">" + away + "</a>") == len(rows) and "attack.php" not in part, "with nobody in this city, it says which city they are in, and has no button that cannot work", part[:500])
    who = rows[0][0]
    sql(f"INSERT INTO v3_bounties (target, placer, amount, status, placed, ends) SELECT u.userid, 3, 5000, 'open', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 86400 FROM users u JOIN v4_residents r USING (userid) WHERE u.level BETWEEN 16 AND 24")
    check(away not in re.sub(r"<option.*?</option>", "", p.get("/targets.php")[2]) and "No resident near your level" in p.get("/targets.php")[2], "with a price on all of them the page does not say the name of that city")
    sql("DELETE FROM v3_bounties")
    sql("UPDATE cities SET cityminlevel = 50 WHERE cityid = 2")
    check(away not in "".join(near(p)[1]), "nor is anybody sent to a city they are not let into yet")
    sql("UPDATE cities SET cityminlevel = 1 WHERE cityid = 2")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.location = 1 WHERE u.level BETWEEN 16 AND 24")

    print("One list")
    b = p.get("/residents.php")[2]
    check("targets.php#near" in b and "tg-near" not in b and "id='near'" in p.get("/targets.php")[2], "the residents' page points at it and does not have another")
    sql("INSERT INTO v4_targets (tg_ADDER, tg_ADDED) SELECT 2, userid FROM users WHERE userid IN (3, 4)")
    b = p.get("/targets.php")[2]
    check(b.index("In reach") < b.index("Residents worth the walk"), "a player's own targets come first")

    print("On a profile")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.equip_primary = (SELECT MIN(itmid) FROM items WHERE weapon > 0) WHERE u.equip_primary = 0 AND u.level BETWEEN 16 AND 24")      # one here and there has none
    a, c = [r[0] for r in near(p)[0]][:2]
    name = lambda i: one(f"SELECT username FROM users WHERE userid = {i}").replace(" (resident)", "")
    panel = lambda i: re.search(r"<section class='rp'>.*?</section>", p.get(f"/viewuser.php?u={i}")[2], re.S).group(0)
    b = panel(a)
    worn = [r[0] for r in sql(f"SELECT itmname FROM users JOIN items ON itmid IN (equip_primary, equip_secondary, equip_armor) WHERE userid = {a}")]
    check(worn and all(w in b.replace("&#039;", "'").replace("&amp;", "&") for w in worn) and "<dt>Carries</dt>" in b and "<dt>Lately</dt>" not in b, "what they carry, and nothing about fights that they have not had", (worn, b[:300]))
    log = lambda x, y, how, ago: sql(f"INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES ({x}, {y}, '{how}', UNIX_TIMESTAMP() - {ago}, 0, '')")
    sql("UPDATE users SET username = 'Loudmouth' WHERE userid = 3")
    log(3, a, "won", 9000)
    log(a, 4, "won", 8000)
    log(3, a, "lost", 7000)
    lately = re.findall(r"<li>(.*?)<small>", re.search(r"<ul class='rp-lately'>.*?</ul>", panel(a), re.S).group(0))
    check(lately == ["Saw off somebody", "Beat somebody", "Beaten by somebody"], "the last three, the latest first, from both sides", lately)
    check("Loudmouth" not in panel(a) and "player3" not in panel(a) and "u=3'" not in panel(a) and "u=4'" not in panel(a), "and no other player's name or number")
    log(a, c, "lost", 60)
    log(2, a, "won", 30)
    lately = re.search(r"<ul class='rp-lately'>.*?</ul>", panel(a), re.S).group(0)
    check(lately.count("<li>") == 3 and "Beaten by you" in lately and "and got nowhere" in lately and name(c) in lately and f"u={c}'" in lately, "another resident is named, and you are you", lately)
    sql(f"UPDATE users SET equip_primary = 0, equip_secondary = 0, equip_armor = 0 WHERE userid = {c}")
    check("Nothing but their hands" in panel(c), "somebody with nothing has nothing")
    sql(f"INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES (999999, {c}, 'won', UNIX_TIMESTAMP(), 0, '')")
    check("Beaten by somebody" in panel(c), "nor does a player who has been deleted break it")

    print("What it costs")
    sql("UPDATE users SET signedup = UNIX_TIMESTAMP() - 86400 * 30 WHERE userid = 2")
    sql(f"INSERT INTO v3_bounties (target, placer, amount, status, placed, ends) VALUES ({a}, 3, 5000, 'open', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 86400)")
    sql(f"INSERT INTO v4_resident_bonds (resident, userid, standing, note, beaten) VALUES ({a}, 2, 3, 'beat', 2)")
    car = one("SELECT c.userid FROM v4_motor_cars c JOIN v4_residents r USING (userid) JOIN users u USING (userid) WHERE r.state = 1 LIMIT 1") or a
    for page in ("targets.php", "residents.php", *(f"viewuser.php?u={i}" for i in sorted({a, c, int(car)}))):
        p.get("/" + page)
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and n <= 24 and size <= 24000 and not BAD.search(b), f"{page}: {n} queries, {size} bytes", BAD.findall(b))
    n = php("$me = $db->row('SELECT * FROM `users` WHERE `userid` = 2'); $q = $db->num_queries; $n = count(resident_matches($me)); echo $db->num_queries - $q, ' ', $n > 0 ? 'some' : 'none';")
    check(n.split()[0] <= "5" and n.endswith("some"), "twenty-five people are weighed up in five queries", n)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL|fault", log), "and nothing went wrong behind it", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL|fault).*", log)[:3])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
