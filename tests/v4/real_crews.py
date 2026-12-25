#!/usr/bin/env python3
"""LMCodes: gangs and companies with players first in them: both lists, the gang for beginners in the first city, a chair in a full one, a small job for a
player who joined, posts from level 1, who is first among the members.  python3 tests/v4/real_crews.py  (needs a fresh game from tools/dev/setup.php)"""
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


def words(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html))


def look(who, path):
    body = who.get(path)[2]
    n = re.search(r"(\d+) queries", body)
    if n and int(n.group(1)) > 24:                       # the first look of the week draws up the ladder and the slate
        body = who.get(path)[2]
        n = re.search(r"(\d+) queries", body)
    check(not BAD.search(body) and n is not None and int(n.group(1)) <= 24, f"{path}: sound, and within 24 queries", n.group(0) if n else body[-300:])
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def turn(gang):
    """One round, with that gang the only one that has business."""
    sql("UPDATE v4_resident_gangs SET due = UNIX_TIMESTAMP() + 864000, feud = UNIX_TIMESTAMP() + 864000")
    sql(f"UPDATE v4_resident_gangs SET due = 1 WHERE gang = {gang}")
    return php("$m = ['fell' => time()]; resident_quietly(function () use (&$m) { resident_gangs_round($m); });")


def make(owner, name, door, level, pitch):
    return int(php(f"""$g = $db->insert('gangs', ['gangNAME' => '{name}', 'gangDESC' => '', 'gangPREF' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => {owner}, 'gangVICEPRES' => {owner}, 'gangCAPACITY' => 5, 'gangAMENT' => '']);
        $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$g, {owner}]); {f"$card = gang_set_card($g, {owner}, '{door}', {level}, '', 'en', '{pitch}'); $card['ok'] || exit('no card: ' . $card['why']);" if door else "$db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);"} echo $g;"""))


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    ids = {n: int(one(f"SELECT userid FROM users WHERE username = '{n}'")) for n in ("player1", "player2", "player3")}
    P1, P2, P3 = ids.values()
    p1, p2, p3 = (Session(srv.base) for _ in ids)
    for s, n in zip((p1, p2, p3), (1, 2, 3)):
        s.login(f"player{n}", f"playerpass{n}")

    print("A young city")
    php("for ($n = 0; $n < 40; $n++) { resident_arrive($n); }")
    check(one("SELECT COUNT(*) FROM v4_residents WHERE state = 1") == "40", "forty residents have moved in")
    first = one("SELECT cityid FROM cities ORDER BY cityminlevel, cityid LIMIT 1")
    # whatever other limits say: every charter for beginners is resting, and no gang is due to be founded for want of people
    php("foreach (resident_words()['gangs'] as $k => $_) { $db->exec('REPLACE INTO `v4_resident_charters` (`charter`, `rest`) VALUES (?, ?)', [$k, time() + 86400]); } resident_gangs_form(1);")
    rows = sql(f"SELECT x.gang, x.charter FROM v4_resident_gangs x WHERE x.city = {first}")
    check(len(rows) == 1, "the first round puts a gang in the first city", rows)
    R, charter = int(rows[0][0]), rows[0][1]
    check(php(f"echo (int)resident_gang_any('{charter}');") == "1", "one that takes level 1 and asks for nothing first", charter)
    php("resident_gangs_form(1);")
    check(one("SELECT COUNT(*) FROM v4_resident_gangs") == "1", "and with that one standing the usual limits hold")
    other = one(f"SELECT cityid FROM cities WHERE cityid <> {first} LIMIT 1")
    if other is not None:
        week = php("echo turf_week();")
        sql(f"UPDATE v4_resident_gangs SET city = {other}, week = '{week}', turf = 20")
        sql(f"INSERT INTO v3_turf (city, gang, week, points) VALUES ({other}, {R}, '{week}', 23), ({first}, {R}, '{week}', 1)")
        php("resident_gangs_form(1);")
        check(one(f"SELECT COUNT(*) FROM v4_resident_gangs WHERE city = {first}") == "1", "if it stands elsewhere, there is one in the first city again")
        halls = php("echo implode(' ', resident_gang_halls());").split()
        sql(f"DELETE FROM v4_resident_gangs WHERE gang <> {R}")
        sql(f"UPDATE v4_resident_gangs SET city = {other}, charter = '{halls[0]}'")
        for n, key in enumerate(halls[1:]):                  # the others stand elsewhere as well, so one has to move: the one with the humblest people
            sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, near, feud, due) VALUES ({9000 + n}, '{key}', {other}, 1, 250, 4000000000, 4000000000)")
        php("resident_gangs_form(1);")
        got = sql(f"SELECT city, turf FROM v4_resident_gangs WHERE gang = {R}")
        turf = dict(sql(f"SELECT city, points FROM v3_turf WHERE gang = {R}"))
        check(got == [[first, "0"]] and turf == {other: "3", first: "1"}, "when they all stand elsewhere one moves, and what the residents gathered there is gone", (got, turf))
        sql("DELETE FROM v3_turf")
        sql("DELETE FROM v4_resident_gangs WHERE gang >= 9000")
        sql(f"UPDATE v4_resident_gangs SET city = {first}, charter = '{charter}' WHERE gang = {R}")

    print("Posts")
    sql("UPDATE users u INNER JOIN v4_residents r USING (userid) SET u.level = GREATEST(u.level, 20 + u.userid % 9) WHERE u.gang = 0")
    got = json.loads(php("""$free = fn (): int => array_sum(array_map(fn (array $k): int => array_sum(array_column($k, 'free')), resident_firm_places()));
        $out = resident_quietly(function () use ($free) { $m = ['firm' => time() + 600]; $n = 0; while ($free() < 4 && $n < 8) { resident_firms_step($m); $n++; } $a = $free(); $m['firm'] = time() + 600; $was = count(resident_firm_places());
            resident_firms_step($m); return [$n, $a, count(resident_firm_places()) - $was]; }); echo json_encode($out);"""))
    check(got[1] >= 4 and got[0] <= 5, "four posts for players within a few minutes, though the next company was not due", got)
    check(got[2] == 0, "and after that the clock is kept", got)
    sql("DELETE FROM v4_firms WHERE npc = 1 LIMIT 1")
    before = one("SELECT COUNT(*) FROM v4_firms")
    php("$m = ['firm' => PHP_INT_MAX]; resident_firms_step($m);")
    check(one("SELECT COUNT(*) FROM v4_firms") == before, "a clock somebody has stopped stays stopped")

    print("The list of companies")
    sql(f"UPDATE users SET level = 30, money = 9000000 WHERE userid = {P1}")
    sql(f"UPDATE users SET level = 1, money = 100 WHERE userid = {P3}")
    php(f"firm_open({P1}, 'cart', 'Plain Carts');")
    b = look(p3, "/firms.php")
    t = words(b)
    check("Plain Carts" in t and "No card up. Ask anyway." in t, "a player's company with a place free is in the hiring tab without a card", t[:600])
    check(-1 < t.find("Run by players") < t.find("Plain Carts") < t.find("Run by residents"), "first, and under its own heading", t[:600])
    b = look(p3, "/firms.php?who=players")
    check("Plain Carts" in b and "Run by residents" not in b and b.count("<li") == 1, "and the filter leaves nothing else", words(b)[:500])
    check("Plain Carts" not in look(p3, "/firms.php?who=residents"), "or only the others")

    print("The list of gangs")
    A = make(P1, "Quay Street", "ask", 25, "Bring a coat.")
    b = look(p3, "/gangcentral.php")
    t = words(b)
    check(-1 < t.find("Run by players") < t.find("Quay Street") < t.find("Run by residents"), "a player's gang is first, under its own heading", t[:700])
    name = php(f"echo resident_plain($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = {R}'));").replace("'", "&#039;")
    front = [a for a in re.findall(r"<article.*?</article>", b, re.S) if name in a]
    town = one(f"SELECT cityname FROM cities WHERE cityid = {first}")
    check(len(front) == 1 and "Ask to join" in front[0] and re.search(re.escape(town) + r", levels? \d", words(front[0])), "the residents' that would take level 1 is shown in full, with its city and the levels in it", words(front[0]) if front else t[:900])
    t = words(look(p3, "/gangcentral.php?who=players"))
    check("Quay Street" in t and name not in t, "the players' alone, if one likes")
    sql("INSERT INTO cities (cityname, citydesc, cityminlevel) VALUES ('Far End', '', 40)")
    far = one("SELECT MAX(cityid) FROM cities")
    sql(f"UPDATE v4_resident_gangs SET city = {far} WHERE gang = {R}")
    b = look(p3, "/gangcentral.php")
    line = re.search(r"<ul class='crew-lines'>.*?</ul>", b, re.S)
    check(line is not None and name in line.group(0) and "From level 40" in line.group(0) and not any(name in a for a in re.findall(r"<article.*?</article>", b, re.S)), "one that meets where the reader may not go is a line, with the level it takes", words(b)[:900])
    page = look(p3, "/gangcentral.php?who=residents")
    card = [a for a in re.findall(r"<article.*?</article>", page, re.S) if name in a]
    check(len(card) == 1 and "From level 40, when Far End lets you in" in card[0] and "They want level 40. You are 1." in card[0] and "Ask to join" not in card[0] and "Any level" not in card[0], "in full it says the same, and has no button", words(card[0]) if card else page[:500])
    got = php(f"echo json_encode(crew_ask({P3}, {R}, 'Hello.'));")
    check('"ok":false' in got and "level 40" in got and one("SELECT COUNT(*) FROM applications") == "0", "and a letter to it is not sent", got)
    check(php("echo json_encode(kin_gangs(3, 1));") == "[]" and f'"id":{R},' in php("echo json_encode(kin_gangs(3, 40));"), "nor is a newcomer pointed there, though somebody of level 40 is")
    sql(f"UPDATE v4_resident_gangs SET city = {first} WHERE gang = {R}")
    sql(f"DELETE FROM cities WHERE cityid = {far}")
    b = look(p3, "/gangcentral.php")
    check(b.count("Your name here") == 1 and b.index("Your name here") > b.index(name) and ("crew-lines" not in b or b.index("Your name here") > b.rindex("crew-lines")), "the lot to let stands after every gang", words(b)[-600:])

    print("A gang without a card")
    B = make(P2, "Bare Door", "", 0, "")
    ids_ = lambda me, level=1: [g["id"] for g in json.loads(php(f"echo json_encode(array_values(kin_gangs(9, {level}, {me})));"))]
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid IN ({P1}, {P2})")
    check(ids_(P3) == [B, R], "a players' gang that never said comes before the residents'", ids_(P3))
    check(ids_(P3, 25) == [A, B, R], "and after one with a card", ids_(P3, 25))
    t = look(p3, "/gangcentral.php?fit=1")
    check("Bare Door" in t and "Quay Street" not in t and "Bare Door" in look(p3, "/gangcentral.php?taking=1"), "it is among those that would take the reader", words(t)[:500])
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 8 * 86400 WHERE userid = {P2}")
    check(ids_(P3) == [R] and "Bare Door" not in look(p3, "/gangcentral.php?taking=1"), "not when nobody has been in it for a week", ids_(P3))
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid = {P2}")
    sql(f"UPDATE v4_gang SET open = -1 WHERE gang = {B}")
    check(ids_(P3) == [R] and "Bare Door" not in look(p3, "/gangcentral.php?taking=1"), "nor when its door is shut", ids_(P3))
    sql(f"UPDATE v4_gang SET open = 0 WHERE gang = {B}")
    for gang, rest in ((B, [R]), (R, [B])):
        sql(f"INSERT INTO v4_gang_letters (userid, gang, kind, at, state, why, ended) VALUES ({P3}, {gang}, 'ask', 1, 'no', 'level', UNIX_TIMESTAMP() - 60)")
        check(ids_(P3) == rest and ids_(P1) == [B, R], "one that said no is not named to whoever it said it to while they have to wait", (gang, ids_(P3)))
        sql(f"INSERT INTO v4_gang_letters (userid, gang, kind, at, state, why, ended) VALUES ({P3}, {gang}, 'ask', 1, 'no', 'full', UNIX_TIMESTAMP() - 60)")
        check(ids_(P3) == [B, R], "but is after a no for want of a chair", (gang, ids_(P3)))
        sql(f"UPDATE v4_gang_letters SET state = 'back', why = '' WHERE gang = {gang}")
        check(ids_(P3) == rest, "a letter taken back is a day's wait", (gang, ids_(P3)))
        sql(f"UPDATE v4_gang_letters SET ended = ended - 86400 WHERE gang = {gang}")
        check(ids_(P3) == [B, R], "and then it is over", (gang, ids_(P3)))
        sql("DELETE FROM v4_gang_letters")
    b = look(p2, "/gangcentral.php?view=desk")
    check("Nobody on the list tonight" in b and "href=\"search.php?in=no&amp;seen=week\"" in b, "an empty desk leads on to players in no gang", words(b)[-400:])

    print("Wars")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangAMENT, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY) VALUES (9001, 'Loud Lot (residents)', '', '', '', 9000, 0, 0, 5), (9002, 'Large Lot (residents)', '', '', '', 9000, 0, 0, 5)")
    sql("INSERT INTO v4_resident_gangs (gang, charter, city, made, feud, due) VALUES (9001, 'glass', 1, 1, 4000000000, 4000000000), (9002, 'supper', 1, 1, 4000000000, 4000000000)")
    sql(f"INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES (9001, 9002, UNIX_TIMESTAMP()), (9001, {B}, UNIX_TIMESTAMP())")
    b = look(p2, "/gangwars.php")
    check(-1 < b.find("Bare Door") < b.find("Large Lot"), "a war with players in it stands above the residents' own, however big", words(b)[:500])
    sql(f"DELETE FROM gangwars; DELETE FROM v4_resident_gangs WHERE gang > 9000; DELETE FROM gangs WHERE gangID > 9000 OR gangID = {B}; DELETE FROM v4_gang WHERE gang = {B}; UPDATE users SET gang = 0 WHERE userid = {P2}")

    print("A chair in a full gang")
    n = int(one(f"SELECT COUNT(*) FROM users WHERE gang = {R}"))
    sql(f"UPDATE gangs SET gangCAPACITY = {n} WHERE gangID = {R}")
    b = look(p3, "/gangcentral.php")
    check(any(name in a and "Ask to join" in a for a in re.findall(r"<article.*?</article>", b, re.S)), "a full one still asks people in")
    office = sql(f"SELECT gangPRESIDENT, gangVICEPRES FROM gangs WHERE gangID = {R}")[0]
    top = one(f"SELECT userid FROM users WHERE gang = {R} AND userid NOT IN ({office[0]}, {office[1]}) ORDER BY level DESC, userid LIMIT 1")
    php(f"crew_ask({P3}, {R}, 'I can carry things.');")
    out = turn(R)
    check(one(f"SELECT gang FROM users WHERE userid = {P3}") == str(R), "the player is in after one round", out)
    check(one(f"SELECT gang FROM users WHERE userid = {top}") == "0" and one(f"SELECT COUNT(*) FROM users WHERE gang = {R}") == str(n), "and the highest of the residents got up for them, nobody else", out)
    check(sql(f"SELECT gangPRESIDENT, gangVICEPRES FROM gangs WHERE gangID = {R}")[0] == office, "the two who run it stay")

    print("Something to do")
    op = sql(f"SELECT id, plan, state FROM v4_gang_ops WHERE gang = {R} AND live = 1")
    if not op:
        turn(R)
        op = sql(f"SELECT id, plan, state FROM v4_gang_ops WHERE gang = {R} AND live = 1")
    check(len(op) == 1 and op[0][2] == "crew", "a small job is on, with places in it", op)
    b = look(p3, "/yourgang.php")
    check("Take a place" in b, "and the newcomer's front page offers one", words(b)[:700])
    turn(R)
    check(one(f"SELECT COUNT(*) FROM v4_gang_ops WHERE gang = {R}") == "1" and one(f"SELECT state FROM v4_gang_ops WHERE gang = {R}") == "crew", "nobody begins it without them, and there is one at a time")
    if op:
        php(f"syn_join({R}, {P3}, 0);")
        sql(f"UPDATE v4_gang_ops SET made = made - 7200 WHERE id = {op[0][0]}")
        level = one(f"SELECT level FROM users WHERE userid = {P3}")
        boss = one(f"SELECT gangPRESIDENT FROM gangs WHERE gangID = {R}")
        sql(f"CREATE TABLE keep_op SELECT * FROM v4_gang_ops WHERE id = {op[0][0]}; CREATE TABLE keep_crew SELECT * FROM v4_op_crew WHERE op = {op[0][0]}")
        had = one(f"SELECT gangMONEY FROM gangs WHERE gangID = {R}")
        sql(f"UPDATE users SET level = 100 WHERE userid = {P3}; UPDATE users SET money = 5000 WHERE userid = {boss}; UPDATE gangs SET gangMONEY = 0 WHERE gangID = {R}")
        turn(R)
        got = one(f"SELECT state FROM v4_gang_ops WHERE id = {op[0][0]}"), one(f"SELECT money FROM users WHERE userid = {boss}")
        check(got == ("off", "5000"), "one they could never pay the hand for is called off at once, and costs the president nothing", got)
        sql(f"DELETE FROM v4_gang_ops WHERE id = {op[0][0]}; DELETE FROM v4_op_crew WHERE op = {op[0][0]}; INSERT INTO v4_gang_ops SELECT * FROM keep_op; INSERT INTO v4_op_crew SELECT * FROM keep_crew; DROP TABLE keep_op, keep_crew; UPDATE gangs SET gangMONEY = {had} WHERE gangID = {R}")
        sql(f"UPDATE users SET level = 50 WHERE userid = {P3}")                     # the hand beside them asks for more than the vault holds
        sql(f"UPDATE users SET money = 200000 WHERE userid = {boss}")
        turn(R)
        sql(f"UPDATE users SET level = {level} WHERE userid = {P3}")
        check(one(f"SELECT state FROM v4_gang_ops WHERE id = {op[0][0]}") != "crew", "with the player in it, it begins, whatever their level", sql(f"SELECT * FROM v4_gang_ops WHERE gang = {R}"))

    print("The members")
    b = look(p3, "/yourgang.php?action=members")
    order = [int(x) for x in re.findall(r"<li class='(?:real|npc)'>.*?viewuser\.php\?u=(\d+)", b, re.S)]
    lead = list(dict.fromkeys(int(x) for x in office))
    check(order[:len(lead) + 1] == [*lead, P3] and len(order) == n, "the two in office, then the player, then the rest", (order, lead, P3))
    check(f"{n} of you, one a player" in words(b), "and how many are players", words(b)[:500])
    b = look(p1, f"/gangs.php?action=view&ID={R}")
    m = b[b.index("id='members'"):]
    check(f"{n} of them, one a player" in words(m), "the public page says so too", words(m)[:400])
    order = list(dict.fromkeys(int(x) for x in re.findall(r"viewuser\.php\?u=(\d+)", m)))
    check(order[:len(lead) + 1] == [*lead, P3] and m.index(f"u={P3}") < m.index(">Residents<"), "in the same order, with a line drawn after the players", order)

    print("Full, and no wait")
    sql(f"UPDATE gangs SET gangCAPACITY = 1 WHERE gangID = {A}")
    sql(f"UPDATE users SET level = 30 WHERE userid = {P2}")
    php(f"crew_ask({P2}, {A}, 'Hello.');")
    app = one(f"SELECT appID FROM applications WHERE appUSER = {P2} AND appGANG = {A}")
    php(f"gang_answer_application({A}, {P1}, {app}, false, 'full');")
    b = words(look(p2, "/gangcentral.php?view=letters"))
    check("You can ask again whenever you like" in b, "no for want of a chair is no reason to wait", b[:700])
    got = php(f"echo json_encode(crew_ask({P2}, {A}, 'Me again.'));")
    check('"ok":true' in got, "and they can ask again at once", got)
    app = one(f"SELECT appID FROM applications WHERE appUSER = {P2} AND appGANG = {A}")
    php(f"gang_answer_application({A}, {P1}, {app}, false, 'level');")
    got = php(f"echo json_encode(crew_ask({P2}, {A}, 'And again.'));")
    check('"ok":false' in got, "any other no still has its three days", got)

    print("On tonight")
    php(f"$db->exec('UPDATE `gangs` SET `gangCAPACITY` = 5 WHERE `gangID` = {A}'); $db->exec('UPDATE `users` SET `gang` = {A} WHERE `userid` = {P2}');")
    b = look(p2, "/yourgang.php")
    part = b[b.index("On tonight"):b.index("</section>", b.index("On tonight"))]
    check("send a lorry" in part and "plan an operation" not in part and "siege.php" not in part, "a member is told only of what a member can start", words(part))
    b = look(p1, "/yourgang.php")
    part = b[b.index("On tonight"):b.index("</section>", b.index("On tonight"))]
    check("plan an operation" in part and "siege.php" in part, "and the president of all of it", words(part))

    print("Treaties")
    b = look(p1, "/pacts.php")
    check("class='seat mine'" in b and "Quay Street" in b, "the table stands")

    print("A crowd at the door")
    # stand-ins for players: residents of no gang, marked as people for as long as this takes
    crowd = [int(r[0]) for r in sql("SELECT u.userid FROM users u INNER JOIN v4_residents r USING (userid) WHERE u.gang = 0 ORDER BY u.userid LIMIT 16")]
    kind = php(f"echo $db->value('SELECT `charter` FROM `v4_resident_gangs` WHERE `gang` = {R}');")
    folk = [int(r[0]) for r in sql(f"SELECT userid FROM users WHERE gang = {R} AND user_level = 0")]
    sql(f"UPDATE users SET gang = 0 WHERE gang = {R} AND userid NOT IN ({office[0]}, {office[1]})")
    extra = [u for u in folk if str(u) not in office][:4] + crowd[12:]
    sql(f"UPDATE users SET gang = {R} WHERE userid IN ({', '.join(map(str, extra[:6 - len(set(office))]))})")      # six residents, the two in office among them
    sql(f"UPDATE gangs SET gangCAPACITY = 6 WHERE gangID = {R}")
    sql(f"UPDATE users SET user_level = 1, level = 1 WHERE userid IN ({', '.join(map(str, crowd[:12]))})")
    state = lambda: tuple(int(x) for x in sql(f"SELECT (SELECT COUNT(*) FROM users WHERE gang = {R} AND user_level = 0), (SELECT COUNT(*) FROM users WHERE gang = {R} AND user_level <> 0), gangCAPACITY FROM gangs WHERE gangID = {R}")[0])
    join = lambda who: php(f"$db->transaction(function () use ($db): void {{ resident_gang_room({R}, {office[0]}, {who}); $db->exec('UPDATE `users` SET `gang` = {R} WHERE `userid` = {who} AND (SELECT `n` FROM (SELECT COUNT(*) AS `n` FROM `users` WHERE `gang` = {R}) AS `t`) < (SELECT `gangCAPACITY` FROM `gangs` WHERE `gangID` = {R})'); }});")
    check(state() == (6, 0, 6), "six residents on six chairs", state())
    sql(f"UPDATE v4_resident_gangs SET charter = 'tally' WHERE gang = {R}")
    for who in crowd[:5]:
        join(who)
    check(state() == (3, 3, 6), "residents get up for players until half of the gang are players, and no further", state())
    least = php("echo resident_charter('tally')[4];")
    full = lambda: php(f"$g = crew_gangs(['id' => {R}], 90)[0][0]; echo crew_closed($g, 90), '|', count(array_filter(kin_gangs(9, 90, {P3}), fn (array $k): bool => $k['id'] === {R})), '|', count(array_filter(crew_gangs(['fit' => true, 'npc' => true], 90)[0], fn (array $k): bool => (int)$k['gangID'] === {R}));")
    check(full() == "Full|0|0", "every list then says it is full", full())
    sql(f"UPDATE v4_resident_gangs SET charter = '{halls[0] if other is not None else kind}' WHERE gang = {R}")
    check(full() == "|1|1", "but the newcomers' hall never is", full())
    sql(f"UPDATE users SET gang = 0 WHERE userid = {P3}")
    sql(f"UPDATE gangs SET gangCAPACITY = {sum(state())  - state()[2]} WHERE gangID = {R}")
    for who in crowd[3:8]:
        join(who)
    s = state()
    check(s[1] >= 8 and s[0] == 3 and s[2] == s[0] + s[1], "a chair is brought in for each player instead", s)
    t = look(p3, "/gangcentral.php")
    check(any(name in a and "Ask to join" in a for a in re.findall(r"<article.*?</article>", t, re.S)) and ids_(P3) == [R], "and a level 1 can still ask", words(t)[:700])
    sql(f"UPDATE v4_resident_gangs SET rent_at = UNIX_TIMESTAMP() - 86400 - 10, broke = 1, near = 2, kitty = 10000000 WHERE gang = {R}")
    php(f"$x = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT` AS `boss`, `g`.`gangRESPECT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = {R}'); resident_gang_keep($x);")
    paid, due = 10000000 - int(one(f"SELECT kitty FROM v4_resident_gangs WHERE gang = {R}")), int(php(f"echo resident_gang_rent({s[0]}, (int)$db->value('SELECT `near` FROM `v4_resident_gangs` WHERE `gang` = {R}'));"))
    check(paid == due > 0, "the residents pay rent for themselves, not for the crowd", (paid, due))
    php(f"resident_gang_fold({R}, true);")
    got = sql(f"SELECT gangCAPACITY, gangMONEY, (SELECT COUNT(*) FROM users WHERE gang = {R}) FROM gangs WHERE gangID = {R}")[0]
    check(got[0] == php("echo MCC_GANG_START_ROOM;") and got[1] == "0" and int(got[2]) == s[1], "whoever inherits it has the chairs and the vault of a new gang, and everybody keeps their seat", got)

print(f"\n{failed} failed" if failed else "\nAll good.")
sys.exit(1 if failed else 0)
