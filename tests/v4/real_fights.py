#!/usr/bin/env python3
"""LMCodes: real players first where people fight, lie in bed or sit in a cell: targets, the hospital, the jail and the hitlist (engine/mods/ResidentMatch.php,
ResidentLists.php, Locked.php).  python3 tests/v4/real_fights.py  (needs a fresh game from tools/dev/setup.php)"""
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
WIN = ("This should be short work", "You have the better of it")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def rows(part):
    return re.findall(r"<li\b.*?</li>", part, re.S)


def section(body, name):
    m = re.search(rf"<section class='{name}'.*?</section>", body, re.S)
    return m.group(0) if m else ""


def who(li):
    return re.search(r"viewuser\.php\?u=(\d+)", li).group(1)


print("Sums")
got = json.loads(php("""echo json_encode(['kind' => resident_match_pick([1 => 1, 2 => 9, 3 => 0.6, 4 => 0.7, 5 => 1.4, 6 => 0.1, 7 => 30], [], 2), 'enough' => resident_match_pick([1 => 1, 2 => 9, 3 => 1.4, 4 => 1.5], [], 2),
    'far' => resident_match_pick([1 => 9, 2 => 0.1, 3 => 0.2], [1], 2), 'poor' => resident_match_pick([1 => 0.1, 2 => 0.2, 3 => 9, 4 => 0.3]), 'none' => resident_match_pick([], [], 2)]);"""))
check(got["kind"] == [5, 2, 1, 3, 4], "for a newcomer two they should win come first, the nearer one before the easier, and then the even ones", got["kind"])
check(got["enough"] == [3, 4, 1], "real fights that lean their way will do for that", got["enough"])
check(got["far"] == [3, 2, 1] and got["none"] == [], "nobody is sent to another city for an easy one", got)
check(got["poor"] == [3, 4, 2], "when there is no real fight for anybody, one that is won stands before two that are lost", got["poor"])

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    check(php("for ($n = 0; $n < 60; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');") == "60", "sixty residents have moved in")
    ids = [int(r[0]) for r in sql("SELECT userid FROM v4_residents ORDER BY userid")]
    inn = lambda some: ",".join(map(str, some))
    gun = one("SELECT itmid FROM items WHERE weapon > 0 ORDER BY weapon, itmid LIMIT 1")
    old = "UNIX_TIMESTAMP() - 86400 * 90"
    sql(f"UPDATE users SET signedup = {old}, laston = 0, level = 60, location = 1, money = 500 WHERE userid IN (1, 3, 4)")
    # forty a level up, armed, and on paper this player's equals; six weak ones, who are the only fights to be won with bare hands
    hard, weak, rest = ids[:40], ids[40:46], ids[46:]
    sql(f"UPDATE users SET location = 1, hospital = 0, jail = 0, gang = 0, equip_secondary = 0, equip_armor = 0, equip_primary = {gun}, level = 2, maxhp = 400, hp = 400 WHERE userid IN ({inn(hard)})")
    sql(f"UPDATE userstats SET strength = 11, agility = 11, guard = 11 WHERE userid IN ({inn(hard)})")
    sql(f"UPDATE users SET location = 1, hospital = 0, jail = 0, gang = 0, equip_secondary = 0, equip_armor = 0, equip_primary = 0, level = 1, maxhp = 60, hp = 60 WHERE userid IN ({inn(weak)})")
    sql(f"UPDATE userstats SET strength = 4, agility = 4, guard = 4 WHERE userid IN ({inn(weak)})")
    sql(f"UPDATE users SET level = 90 WHERE userid IN ({inn(rest)})")
    sql(f"UPDATE users SET level = 1, location = 1, hospital = 0, jail = 0, gang = 0, hp = 100, maxhp = 100, equip_primary = 0, equip_secondary = 0, equip_armor = 0, signedup = UNIX_TIMESTAMP(), money = 100 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10 WHERE userid = 2")

    print("Somebody to fight")
    b = page_of(p.get("/targets.php")[2])
    near = section(b, "tg-near")
    lines = [(int(who(li)), re.search(r"<b class='t-\w+'>(.*?)\.</b>", li).group(1)) for li in rows(near)]
    check(3 <= len(lines) <= 6 and [x[1] in WIN for x in lines[:2]] == [True, True] and {x[0] for x in lines[:2]} <= set(weak), "at level 1 with nothing on, the first two are fights to be won, though forty others are nearer on paper", lines)
    check("nothing in your hands" in b and "inventory.php" in b.split("nothing in your hands")[1][:200] and "shops.php" in b, "and they are told to put a weapon on")
    check("tg-folk" not in b and "Players near your level" not in b, "with no player near, nothing is said of players")
    check(b.index("tg-near") < b.index("Nobody in mind") and "class='empty'" not in b, "with a list of their own that is empty, the suggestions come first")
    sql(f"UPDATE users SET equip_primary = {gun} WHERE userid = 2")
    check("nothing in your hands" not in p.get("/targets.php")[2], "with one in hand that is not said")
    sql(f"UPDATE users SET hospital = 5 WHERE userid IN ({inn(weak)})")
    b = page_of(p.get("/targets.php")[2])
    check(not set(map(who, rows(section(b, "tg-near")))) & set(map(str, weak)), "nobody in hospital is offered")
    sql(f"UPDATE users SET hospital = 0 WHERE userid IN ({inn(weak)})")
    check("targets.php#near" in p.get("/battletent.php")[2], "the tent sends people straight to it")

    print("Behind for their level")
    # level 30, a weapon in hand, and no stronger than on the first day: everybody near their level would flatten them
    sql(f"UPDATE users SET level = 30, location = 1 WHERE userid IN ({inn(hard)})")
    sql(f"UPDATE userstats SET strength = 9000, agility = 9000, guard = 9000 WHERE userid IN ({inn(hard)})")
    sql("UPDATE users SET level = 30 WHERE userid = 2")
    b = page_of(p.get("/targets.php")[2])
    said = b.split("tg-bare")[1].split("</p>")[0] if "tg-bare" in b else ""
    check(len(rows(section(b, "tg-near"))) == 3 and "fight to take yet" in said and "gym.php" in said and "battletent.php" in said and "to=23" in said, "an armed player who would lose to everybody near their level is told what to do first", said)
    door = php("$r = faces_fight($db->row('SELECT * FROM `users` WHERE `userid` = 2')); echo $r['userid'] ?? 'none', isset($r['tent']) ? ' tent' : '';")
    check(door.isdigit() and int(door) in weak, "and the fight door has one of them behind it", door)
    away = weak[0]
    sql(f"INSERT INTO v3_travel (userid, dest, left_at, arrives, way, event, choice, note) VALUES ({away}, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 9000, 'rail', '', '', '')")
    sql(f"UPDATE users SET jail = 30 WHERE userid = {weak[1]}")
    sql(f"UPDATE users SET hospital = 30 WHERE userid = {weak[2]}")
    sql(f"UPDATE v4_residents SET state = 2 WHERE userid = {weak[3]}")
    sql(f"UPDATE users SET hp = 1 WHERE userid = {weak[4]}")
    pool = json.loads(php("echo json_encode(array_map('intval', array_column(resident_match_pool($db->row('SELECT * FROM `users` WHERE `userid` = 2'), true), 'userid')));"))
    check(set(pool) & set(weak) == {weak[5]}, "nobody on a journey, in a cell, in bed, gone for good or out cold is drawn", (pool, weak))
    sql("UPDATE users SET hp = 20 WHERE userid = 2")
    check("You are hurt" in page_of(p.get("/targets.php")[2]), "and something else when they are hurt")
    sql("DELETE FROM v3_travel")
    sql(f"UPDATE v4_residents SET state = 1 WHERE userid = {weak[3]}")
    sql(f"UPDATE users SET jail = 0, hospital = 0, hp = maxhp WHERE userid IN ({inn(weak)})")
    sql(f"UPDATE users SET level = 2 WHERE userid IN ({inn(hard)})")
    sql(f"UPDATE userstats SET strength = 11, agility = 11, guard = 11 WHERE userid IN ({inn(hard)})")
    sql("UPDATE users SET level = 1, hp = 100 WHERE userid = 2")

    print("Players near your level")
    folk = lambda: section(page_of(p.get("/targets.php")[2]), "tg-folk")
    sql("UPDATE users SET level = 3, laston = UNIX_TIMESTAMP() - 300, signedup = UNIX_TIMESTAMP() WHERE userid = 3")
    f = folk()
    check([who(li) for li in rows(f)] == ["3"] and "class='real'" in f and "New in town" in f and "Say hello" in f and "attack.php" not in f, "one who is new in town is somebody to greet", f)
    b = page_of(p.get("/targets.php")[2])
    check(b.index("tg-folk") < b.index("tg-near"), "and stands above the residents")
    sql(f"UPDATE users SET signedup = {old} WHERE userid = 3")
    f = folk()
    check("Say hello" in f and "attack.php" not in f, "whoever is new themselves is not sent to throw that away", f)
    sql(f"UPDATE users SET signedup = {old} WHERE userid = 2")
    f = folk()
    check("attack.php?ID=3'" in f and "<b class='t-" in f, "after that it says how the fight would go, with a button", f)
    sql("UPDATE users SET level = 2, laston = UNIX_TIMESTAMP() - 300 WHERE userid = 4")
    sql("INSERT INTO v4_fair (userid, rest_from, rest_to) VALUES (4, UNIX_TIMESTAMP() - 60, UNIX_TIMESTAMP() + 7200)")
    f = folk()
    check([who(li) for li in rows(f)] == ["3", "4"] and "Left alone for now" in f and "attack.php?ID=4'" not in f, "somebody resting comes after them, to greet", f)
    sql("DELETE FROM v4_fair")
    there = one("SELECT cityname FROM cities WHERE cityid = 2")
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    f = folk()
    check(f"In {there}." in f and "attack.php?ID=3'" not in f, "one in another city: it says which", f)
    sql("INSERT INTO v4_heat (userid, file, low_until) VALUES (3, '', UNIX_TIMESTAMP() + 900) ON DUPLICATE KEY UPDATE low_until = VALUES(low_until)")
    f = folk()
    check(there not in f and "Not to be found" in f, "unless they are lying low", f)
    sql("UPDATE v4_heat SET low_until = 0")
    sql("UPDATE users SET location = 1 WHERE userid = 3")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (3, 2, '')")
    check([who(li) for li in rows(folk())] == ["4"], "nobody who has them on a black list")
    sql("DELETE FROM blacklist")
    php("perk_set(3, 'unnamed', '1');")
    check([who(li) for li in rows(folk())] == ["4"], "nor somebody who has asked not to be named")
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")
    sql("UPDATE users SET level = 60 WHERE userid = 4")
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 86400 * 20 WHERE userid = 3")
    check(folk() == "", "nobody far off in level, nor who has not been in for weeks")
    sql("INSERT INTO v4_targets (tg_ADDER, tg_ADDED) VALUES (2, 3)")
    b = page_of(p.get("/targets.php")[2])
    check(b.index("In reach") < b.index("id='near'") and "Nobody in mind" not in b, "targets of their own come first")
    [gone, trip, mate] = weak[:3]
    sql(f"INSERT INTO v4_targets (tg_ADDER, tg_ADDED) VALUES (2, {gone}), (2, {trip}), (2, {mate})")
    sql(f"INSERT INTO v3_travel (userid, dest, left_at, arrives, way, event, choice, note) VALUES ({trip}, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 9000, 'rail', '', '', '')")
    sql(f"UPDATE users SET location = 0 WHERE userid = {gone}")
    sql(f"UPDATE v4_residents SET state = 2 WHERE userid = {gone}")
    sql(f"UPDATE users SET gang = 77 WHERE userid IN (2, {mate})")
    b = page_of(p.get("/targets.php")[2]).split("id='near'")[0]
    check("Has left the city" in b and "Out of town" in b and "In your own gang" in b and not any(f"attack.php?ID={i}'" in b for i in (gone, trip, mate)), "on your own list there is no Attack for one who has left, is on a journey, or is in your gang", b[-1500:])
    b = page_of(p.get(f"/viewuser.php?u={gone}")[2])
    check("will not be back" in b and "attack.php" not in b and "bounties.php?target" not in b and "action=add" not in b, "nor on the profile of one who has left")
    sql("DELETE FROM v4_targets")
    sql("UPDATE users SET gang = 0")

    print("The jail")
    sql(f"UPDATE users SET jail = 50 + userid % 7, jail_reason = 'Loitering' WHERE userid IN ({inn(ids)})")
    for n, i in enumerate(ids):
        sql(f"UPDATE users SET level = {n + 1} WHERE userid = {i}")
    sql("UPDATE users SET jail = 2, level = 90, jail_reason = 'Loitering' WHERE userid = 4")
    sql("UPDATE users SET crimexp = 200, energy = maxenergy, money = 100, level = 5 WHERE userid = 2")
    b = page_of(p.get("/jail.php")[2])
    li = rows(b.split("class='cells'", 1)[1])
    lv = [int(re.search(r"Level (\d+)", x).group(1)) for x in li]
    odds = [int(m.group(1)) if (m := re.search(r"Bust, (\d+)%", x)) else 0 for x in li]
    check("1 player and 60 residents behind bars" in b and b.index("<h4>Players</h4>") < b.index("<h4>Residents</h4>") and who(li[0]) == "4" and "class='real'" in b, "the player comes first, under a heading, with two minutes to go", lv)
    check(len(li) == 13 and odds[1:] == sorted(odds[1:], reverse=True) and odds[1] == 94 and min(odds[1:]) >= 5, "then a dozen residents, the best chances first and nobody hopeless", (lv, odds))
    check(lv[1:4] == [10, 9, 8], "and of those that are as good as each other, whoever teaches most", lv)
    check("And 48 more residents" in b, "the others are counted", b[-700:])
    gold = re.findall(r"<button class=''>Bust, (\d+)%", b)
    check(gold == ["94"] and "<button class='ghost'>Bust, 2%" in li[0], "one gold button, for a good chance; a player can be tried for at any odds, quietly", gold)
    sql("UPDATE users SET crimexp = 0 WHERE userid = 2")
    b = page_of(p.get("/jail.php")[2])
    li = rows(b.split("class='cells'", 1)[1])
    check(len(li) == 5 and "Bust," not in b and [int(re.search(r"Level (\d+)", x).group(1)) for x in li[1:]] == [1, 2, 3, 4] and "And 56 more residents" in b, "somebody who could get nobody out sees four of them, the cheapest", len(li))
    sql("UPDATE users SET money = 12000 WHERE userid = 2")
    b = page_of(p.get("/jail.php")[2])
    check(len(rows(b.split("class='cells'", 1)[1])) == 7 and " disabled>Bail" in b, "with money for six bails there are six", len(rows(b.split("class='cells'", 1)[1])))
    sql("UPDATE users SET jail = 0")

    print("The hospital")
    gang = one("SELECT gangID FROM gangs LIMIT 1") or "77"
    sql(f"UPDATE users SET hospital = 200 - level, hospreason = CONCAT('Hospitalized by <a href=\\'viewuser.php?u={ids[0]}\\'>', (SELECT * FROM (SELECT username FROM users WHERE userid = {ids[0]}) x), '</a>') WHERE userid IN ({inn(ids)})")
    sql(f"UPDATE users SET gang = {gang} WHERE userid IN (2, {ids[-1]})")
    sql("UPDATE users SET hospital = 2, hospreason = 'Tripped' WHERE userid = 3")
    b = page_of(p.get("/hospital.php")[2])
    li = rows(b.split("class='ward'", 1)[1])
    check(len(li) == 9 and who(li[0]) == "3" and "class='real'" in b and "And 52 more residents" in b and "1 player and 60 residents" in b, "the player first, eight residents, and the others in one line", len(li))
    check(who(li[1]) == str(ids[-1]) and sorted(int(re.search(r"Level (\d+)", x).group(1)) for x in li[2:]) == [2, 3, 4, 5, 6, 7, 8], "of the residents your own gang, and then those near your level", [who(x) for x in li])
    check(all(len(re.findall(r"\(resident\)|>resident<", re.sub(r"alt='[^']*'", "", x))) == 1 for x in li[1:]), "each is marked once", li[1])
    sql("UPDATE users SET hospital = 9 WHERE userid = 2")
    b = page_of(p.get("/hospital.php")[2])
    check(re.search(r"<h4>Who else is in</h4><ul class='ward'>", b) and "u=2'" not in b.split("Who else is in")[1], "from a bed the heading stands over the others, and they are not one of them")
    sql("UPDATE users SET hospital = 0, gang = 0")

    print("The hitlist")
    sql(f"UPDATE users SET level = 5 WHERE userid IN (2, 3, {ids[0]}, {ids[2]}, {ids[3]})")
    sql(f"UPDATE users SET level = 70 WHERE userid IN (4, {ids[1]})")
    for target, placer, amount in ((ids[0], 3, 2000), (ids[1], ids[5], 100), (ids[2], ids[5], 90), (ids[3], ids[5], 900000), (4, 3, 5000), (3, 4, 1500)):
        sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status, reason, reason_n, ends) VALUES ({target}, {placer}, {amount}, UNIX_TIMESTAMP(), 'open', '', 0, UNIX_TIMESTAMP() + 9999)")
    b = page_of(p.get("/bounties.php")[2])
    boards = re.findall(r"<h4>([^<]*)</h4><ul class='board'>(.*?)</ul>", b, re.S)
    order = [[who(x) for x in rows(x[1])] for x in boards]
    check([x[0] for x in boards] == ["Put up by players", "Put up by residents"] and order == [["4", "3", str(ids[0])], [str(ids[3]), str(ids[1]), str(ids[2])]], "what players put up has a board of its own, on players first; residents' prices have the next", (order, ids[:4]))
    check("<q>From player2.</q>" in boards[0][1], "a player's price with no reason says whose it is", re.findall(r'<q.*?</q>', b))
    but = {who(x): re.search(r"<a class='(btn[^']*)' href='attack", x).group(1) for part in boards for x in rows(part[1])}
    check([but[str(k)] for k in (4, 3, ids[0], ids[1], ids[2], ids[3])] == ["btn ghost", "btn", "btn", "btn ghost", "btn", "btn ghost"], "Attack is quiet for somebody far above them, or a price that would not be paid", but)
    check(b.count("class='poster'") == 6 and b.count(" class='real'") == 2, "nobody is lost between the two, and the players are marked")
    # and a seventh; of them one is in your gang, one on a journey, one out cold
    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status, reason, reason_n, ends) VALUES ({trip}, 2, 700, UNIX_TIMESTAMP(), 'open', '', 0, UNIX_TIMESTAMP() + 9999)")
    sql(f"UPDATE users SET gang = 77 WHERE userid IN (2, {ids[0]})")
    sql(f"UPDATE users SET hp = 1 WHERE userid = {ids[2]}")
    b = page_of(p.get("/bounties.php")[2])
    card = {who(x): x for x in rows(b.split("class='desk'")[0])}
    check("<span class='act'>In your gang</span>" in card[str(ids[0])] and "attack.php" not in card[str(ids[0])], "the board has no Attack on your own gang-mate, and says why", card[str(ids[0])])
    their = page_of(p.get(f"/viewuser.php?u={ids[0]}")[2])
    check("attack.php" not in their and "bounties.php?target" in their, "nor has their profile")
    check("Out of town" in card[str(trip)] and "attack.php" not in card[str(trip)] + card[str(ids[2])] and "attack.php?ID=3'" in card["3"], "nor on somebody on a journey or out cold", card[str(trip)])
    check(b.count('value="Withdraw"') + b.count("value='Withdraw'") == 1 and "$700" in b.split("Your open bounties")[1][:400], "your own open prices are listed from what the board has read")
    sql(f"UPDATE users SET gang = 0, hp = maxhp, location = 1")
    sql("DELETE FROM v3_travel")
    sql(f"UPDATE v4_residents SET state = 1 WHERE userid = {gone}")
    sql("DELETE FROM v3_bounties")

    print("The races")
    for a, c, back in ((3, 4, 9000), (ids[0], ids[1], 100), (ids[2], ids[3], 90), (ids[4], ids[5], 80), (ids[6], ids[7], 70)):
        sql(f"INSERT INTO v4_motor_duels (from_user, to_user, day, course, stake, car, plan, expires, status, winner, closed, run) VALUES ({a}, {c}, CURDATE(), 1, 100, 0, 'hard', UNIX_TIMESTAMP() + 9000 - {back}, 'done', {c}, UNIX_TIMESTAMP() - {back}, '')")
    races = lambda: [re.findall(r"u=(\d+)", x) for x in rows(p.get("/motors.php?v=race")[2].split("<h5>Raced lately</h5>")[1].split("</ul>")[0])]
    r = races()
    check(r == [["4", "3"], [str(ids[7]), str(ids[6])], [str(ids[5]), str(ids[4])]], "two players' race comes before those the residents have had since", r)
    sql("INSERT INTO v3_perks (userid, perk, value, bought) VALUES (4, 'unnamed', '1', 1)")
    r = races()
    check(len(r) == 3 and "4" not in sum(r, []), "unless one of them has asked not to be named", r)
    sql("DELETE FROM v3_perks")
    sql("DELETE FROM v4_motor_duels; UPDATE users SET money = 0 WHERE userid = 2; INSERT INTO v4_motor_duels (from_user, to_user, day, course, stake, car, plan, expires, status) VALUES (2, 3, CURDATE(), 1, 90000000, 0, 'hard', 1, 'open')")
    bay = re.search(r"<button[^>]*>Rent bay", p.get("/motors.php?v=garage")[2])
    check(bay and "disabled" not in bay.group(0) and one("SELECT money FROM users WHERE userid = 2") == "90000000", "a stake that comes back as the page opens is there to be used on it", bay and bay.group(0))
    sql("DELETE FROM v4_motor_duels")

    print("After a fight, and before the first house")
    sql("UPDATE users SET level = 1, energy = maxenergy, hp = maxhp WHERE userid = 2")
    sql(f"UPDATE userstats SET strength = 900000, agility = 900000, guard = 900000 WHERE userid = {ids[0]}")
    at = f"/attack.php?ID={ids[0]}"

    def bout():
        body = p.form(at, {"do": "start"}, at)[0][2]
        fight = one("SELECT MAX(id) FROM v4_fights WHERE attacker = 2")
        for _ in range(60):
            if one(f"SELECT state FROM v4_fights WHERE id = {fight}") != "on":
                break
            body = p.form(at, {"do": "turn", "move": "strike", "fight": fight, "turn": one(f"SELECT turn FROM v4_fights WHERE id = {fight}")}, at)[0][2]
        return body, one(f"SELECT state FROM v4_fights WHERE id = {fight}")
    body, state = bout()
    check(state == "lost" and "targets.php#near'>Somebody easier" in body, "whoever loses is shown to somebody easier", state)
    sql("UPDATE users SET hospital = 0, energy = maxenergy, hp = maxhp")
    sql("UPDATE userstats SET strength = 90000000, agility = 90000000, guard = 90000000 WHERE userid = 2")
    body, state = bout()
    check(state == "won" and "It is not a win until you choose." in body, "whoever wins is told that it wants an ending", state)
    b = page_of(p.get("/prowl.php")[2])
    check("From level 4 you may" in b and "stood about enough" not in b, "the street does not tell somebody too young for it that they have had enough")

    print("What it costs")
    sql("DELETE FROM v4_fights")
    sql("UPDATE users SET attacking = 0, laston = UNIX_TIMESTAMP() - 300, level = 2 WHERE userid IN (2, 3, 4)")
    sql(f"UPDATE users SET jail = 20 WHERE userid IN ({inn(ids[:20])})")
    sql(f"UPDATE users SET hospital = 20 WHERE userid IN ({inn(ids[20:40])})")
    for page in ("targets.php", "jail.php", "hospital.php", "bounties.php", "battletent.php"):
        p.get("/" + page)
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and n <= 24 and size <= 24000 and not BAD.search(b), f"{page}: {n} queries, {size} bytes", BAD.findall(b))
    # somebody with everything a profile has room for: a gang, a company, a price, perks, a follower, a family and a gun with papers; and a car
    sql("INSERT INTO gangs (gangNAME, gangDESC, gangPREF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ('The Marked Cards', '', 'MC', 100, 3, 3, 9, '')")
    mob = one("SELECT MAX(gangID) FROM gangs")
    boss = ids[0]
    sql(f"INSERT INTO gangs (gangNAME, gangDESC, gangPREF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ('The Night Post (residents)', '', 'NP', 100, {boss}, {boss}, 9, '')")
    sql(f"UPDATE users SET gang = {mob} WHERE userid IN (2, 3)")
    sql(f"UPDATE users SET gang = (SELECT MAX(gangID) FROM gangs), hospital = 0, jail = 0 WHERE userid = {boss}")
    php(f"foreach ([2, 3, {boss}] as $i) {{ $db->exec('UPDATE `users` SET `money` = 90000000, `level` = 40 WHERE `userid` = ?', [$i]); $GLOBALS['ir'] = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$i]); firm_open($i, 'stand', \"Number {{$i}} Paper\", 1); }}")
    check(one(f"SELECT COUNT(*) FROM v4_firms WHERE owner IN (2, 3, {boss})") == "3", "each has a company", sql("SELECT owner, name FROM v4_firms LIMIT 9"))
    for i in (2, 3, boss):
        sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status, reason, reason_n, ends) VALUES ({i}, 4, 5000, UNIX_TIMESTAMP(), 'open', '', 0, UNIX_TIMESTAMP() + 9999)")
        sql(f"INSERT INTO v3_perks (userid, perk, value, bought) VALUES ({i}, 'name_colour', '#FFC857', 1)")
        sql(f"INSERT INTO v4_museum_sets (setkey, userid, at) SELECT 'line', {i}, 1")
        sql(f"INSERT INTO v4_follow (userid, kind, target, name, since) VALUES (4, 'p', {i}, 'x', 1)")
        sql(f"INSERT INTO v4_motor_cars (userid, model, cond, ceiling, paint, taken) VALUES ({i}, 'pico', 90, 95, 'tan', 1)")
        sql(f"INSERT INTO v4_families (userid, name, crest, founded, born) VALUES ({i}, 'Lott', '', 1, 1) ON DUPLICATE KEY UPDATE name = 'Lott'")
        sql(f"INSERT INTO v4_arms (item, owner, place, quality, maker, fitted, have, name, past, born, engraved, cities) VALUES ({gun}, {i}, 'equip_primary', 80, '', '', '', '', '', 1, '', '')")
    for page, says in (("viewuser.php?u=3", "$5,000 on their head"), (f"viewuser.php?u={boss}", "$5,000 on their head"), ("viewuser.php?u=2", "Your nameplate"), ("motors.php?v=race", "Challenge a driver")):
        p.get("/" + page)
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and says in b and n <= 24 and size <= 24000 and not BAD.search(b), f"{page} of somebody with all of it: {n} queries, {size} bytes", (says in b, BAD.findall(b)))
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL|fault", log), "and nothing went wrong behind them", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL|fault).*", log)[:3])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
