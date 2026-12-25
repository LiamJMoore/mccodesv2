#!/usr/bin/env python3
"""Gang headquarters: rooms, the armoury, ranks, the week, wars with a stake, rolls and the ladder, end to end over HTTP.

    python3 tests/v4/hq.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Reds, player2 is a member, player3 leads the Blues or stands
outside. Fights are finished through fight_win() from the command line, which is what the fight page calls.
"""
import datetime
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = ("Critical Error", "Fatal error", "<b>Warning</b>", "<b>Notice</b>", "<b>Deprecated</b>", "QUERY ERROR", "Uncaught ")
WEEK = datetime.date.today().strftime("%G-W%V")
GANG = "/yourgang.php?action="
STAFF = "/yourgang.php?action=staff&act2="
KNIFE, VEST, SALVE, JUNK = 901, 902, 903, 904
TABS = ["", "building", "armoury", "members", "donate", "warview", "ladder", "crimes", "log", "atklogs", "staff"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(said nothing)"


POOL = {}


def login(srv, who, n=0):
    """a login of this player's; the same n is the same login, kept for the whole run"""
    if (who, n) in POOL:
        return POOL[who, n]
    s = POOL[who, n] = Session(srv.base)
    s.login(who, "adminpass1" if who == "admin" else who.replace("player", "playerpass"))
    return s


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def fights(*wins):
    """finish these fights, each (winner, loser, how), all in one process"""
    return php("foreach (json_decode('" + str([list(w) for w in wins]).replace("'", '"') + "') as [$w, $l, $how]) { $db->exec('UPDATE users SET hp = 100, hospital = 0 WHERE userid = ?', [$l]); "
               "fight_win($db->row('SELECT * FROM users WHERE userid = ?', [$w]), $l, $how); } echo 'done';")


def token_for(sess, order):
    """any token this player holds for an order: from the form if there is one, else made by asking the same page as the president would"""
    key = order.split("=")[-1]
    first = {"shift": "building", "goods": "building", "arm_put": "armoury", "borrow": "armoury", "loan_end": "armoury", "dose": "armoury", "arm_give": "armoury", "kick": "members", "leave": "members", "vault": "donate", "masspayment": "donate",
             "declare": "warview", "meet": "warview", "viewsurrenders": "warview"}.get(key, "staff" if order.startswith(STAFF) else "building")
    for page in dict.fromkeys((first, "building", "staff")):
        for form in re.findall(r"<form\b.*?</form>", sess.get(GANG + page)[2], re.S):
            a = re.search(r"action='([^']*)'", form)
            t = re.search(r"name='verf' value='([^']+)'", form)
            if a and t and a.group(1).replace("&amp;", "&") == order.lstrip("/"):
                return t.group(1)
    return ""


def post(sess, order, data):
    return sess.get(order, dict(data, verf=token_for(sess, order)))[2]


def at_once(srv, jobs):
    """[(who, order, data)], each on a login of its own, all let go at the same moment"""
    people = [(login(srv, w, n), o, d) for n, (w, o, d) in enumerate(jobs)]
    ready = [(s, o, dict(d, verf=token_for(s, o))) for s, o, d in people]
    gate, out = threading.Barrier(len(ready)), []

    def go(s, o, d):
        gate.wait()
        out.append(s.get(o, d)[2])
    threads = [threading.Thread(target=go, args=a) for a in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def reset():
    tables = [r[0] for r in sql("SHOW TABLES LIKE 'v4\\_gang%'")] + ["v4_wars", "v4_war_hits", "v4_rolls", "v4_roll_hits", "v4_ladder", "gangs", "gangwars", "gangevents", "events", "applications", "surrenders", "forum_forums",
                                                                       "forum_topics", "forum_posts", "attacklogs", "inventory"]
    for t in tables:
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, daysingang = 0, money = 10000, crystals = 50, energy = 100, maxenergy = 100, hp = 100, maxhp = 100, hospital = 0, jail = 0, level = 10, equip_primary = 0, equip_secondary = 0, equip_armor = 0, lastip = '127.0.0.1', laston = UNIX_TIMESTAMP()")
    sql("DELETE FROM items WHERE itmid BETWEEN 901 AND 904")
    heal = 'a:4:{s:4:"stat";s:2:"hp";s:3:"dir";s:3:"pos";s:8:"inc_type";s:6:"figure";s:10:"inc_amount";i:30;}'
    for i, name, price, weapon, armour, on in ((KNIFE, "Test knife", 500, 40, 0, 0), (VEST, "Test vest", 800, 0, 25, 0), (SALVE, "Test salve", 100, 0, 0, 1), (JUNK, "Test nails", 100, 0, 0, 0)):
        sql(f"INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) VALUES ({i}, 1, '{name}', '', 1000, {price}, 1, {on}, '{heal if on else ''}', 0, '', 0, '', {weapon}, {armour})")
    for gid, name, boss in ((1, "Reds", 2), (2, "Blues", 4)):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', 'Words', 100, {boss}, {boss}, 9, 1000000, 100, '')")
        sql(f"INSERT INTO v4_gang (gang, week) VALUES ({gid}, '{WEEK}')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql("UPDATE users SET gang = 1 WHERE userid = 3")
    sql(f"UPDATE settings SET conf_value = '{WEEK}' WHERE conf_name = 'engine_ladder_week'")


def rooms(**levels):
    for room, level in levels.items():
        sql(f"REPLACE INTO v4_gang_rooms VALUES (1, '{room}', {level})")


def upgrade():
    print("A game from before this")
    for t in [r[0] for r in sql("SHOW TABLES LIKE 'v4\\_gang%'")] + ["v4_wars", "v4_war_hits", "v4_rolls", "v4_roll_hits", "v4_ladder"]:
        sql(f"DROP TABLE {t}")
    sql("ALTER TABLE gangs MODIFY gangMONEY INT NOT NULL DEFAULT 0")
    for t in ("gangs", "gangwars", "applications", "surrenders"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM settings WHERE conf_name = 'engine_ladder_week'")
    for gid, boss, vice in ((1, 2, 3), (2, 4, 4)):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, 'Old {gid}', '', 100, {boss}, {vice}, 5, 777, 3, 'Hello')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid IN ({boss}, {vice})")
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (7, 2, 1, 1700000000)")
    sql("INSERT INTO surrenders (surWAR, surWHO, surTO, surMSG) VALUES (7, 2, 1, 'Enough')")
    sql("INSERT INTO applications (appUSER, appGANG, appTEXT) VALUES (1, 1, 'Hire me')")
    out = php("$db->exec(\"DELETE FROM settings WHERE conf_name = 'engine_schema_steps'\"); $db->exec(\"UPDATE settings SET conf_value = '53' WHERE conf_name = 'engine_schema'\"); schema_upgrade(); echo $db->value(\"SELECT conf_value FROM settings WHERE conf_name = 'engine_schema'\");")
    check(out.isdigit() and int(out) >= 66 and num("SELECT COUNT(*) FROM v4_gang") == 2, "the tables arrive, and every gang has its row", out)
    check(sql("SELECT a, b, a_name, ends, stake, state FROM v4_wars") == [["2", "1", "Old 2", "0", "0", "on"]], "a war that was on keeps its terms: no end, no stake", sql("SELECT * FROM v4_wars"))
    check(sql("SELECT gangMONEY, gangCRYSTALS, gangRESPECT, gangVICEPRES, gangAMENT FROM gangs WHERE gangID = 1") == [["777", "3", "100", "3", "Hello"]] and num("SELECT COUNT(*) FROM applications") == 1 and num("SELECT COUNT(*) FROM surrenders") == 1, "nothing a gang had has changed")
    check(php("schema_upgrade(); echo 'fine';") == "fine", "running it twice does no harm")


def tabs(srv):
    print("Every room, and what it costs to look")
    boss, member = login(srv, "player1"), login(srv, "player2")
    boss.get(GANG + "log")                          # the first look of the week, by anybody in the city, also draws the ladder
    member.get("/index.php")                        # and somebody's first page ever tells the city they have arrived
    for who, s in (("president", boss), ("vice-president", member)):
        for t in TABS:
            code, _, body = s.get(GANG + t)
            q = re.search(r"(\d+) quer", body)
            n = int(q.group(1)) if q else -1
            if code == 200 and n > 24:                  # this load may also have done the city's timed work: what the room itself costs is the next one
                code, _, again = s.get(GANG + t)
                body += again
                q = re.search(r"(\d+) quer", again)
                n = int(q.group(1)) if q else -1
            if code != 200 or any(b in body for b in BAD) or n > 24:
                check(False, f"{t or 'home'} opens for the {who} in 24 queries or fewer", (code, n, [b for b in BAD if b in body]))
                break
        else:
            check(True, f"every tab opens for the {who} in 24 queries or fewer, in a gang from before the upgrade")
    body = boss.get("/yourgang.php")[2]
    check("class='hq'" in body and body.index("class='hq'") < body.index("On the wall") and body.count("class='hq-room'") == 8, "the building is the first thing there, with eight rooms in it")
    bare = body.split("class='hq'")[1].split("</svg>")[0]
    sql("INSERT INTO v4_gang_rooms (gang, room, level) VALUES (1, 'bar', 2) ON DUPLICATE KEY UPDATE level = 2")
    sql("DELETE FROM v3_turf"); sql("INSERT INTO v3_turf (city, gang, week, points) VALUES (1, 1, '" + php("echo turf_week();").strip() + "', 500)")
    body = boss.get("/yourgang.php")[2]
    check(body.split("class='hq'")[1].split("</svg>")[0] != bare and "None this week" not in body.split("Cities you hold")[1][:200], "a room that is built is drawn built, and a city that is held is named", body.split("Cities you hold")[1][:200])
    sql("DELETE FROM v3_turf"); sql("DELETE FROM v4_gang_rooms WHERE room = 'bar'")
    out = post(boss, STAFF + "viewsurrenders", {"sur": one("SELECT surID FROM surrenders"), "what": "accept"})
    check("You have accepted the surrender" in out and one("SELECT state FROM v4_wars WHERE id = 7") == "b" and num("SELECT COUNT(*) FROM gangwars") == 0, "a surrender offered before the upgrade can be accepted after it", said(out))
    sql("DELETE FROM gangs WHERE gangID = 2"); sql("UPDATE users SET gang = 0, money = 90000000 WHERE userid = 4")
    s = login(srv, "player3")
    form = s.get("/creategang.php")[2]
    s.get("/creategang.php?submit=1", {"name": "New Lot", "desc": "x", "verf": re.search(r"name='verf' value='([^']+)'", form).group(1)})
    n = [int((re.findall(r"(\d+) quer", s.get(GANG + t)[2]) or [99])[0]) for t in TABS]
    check(num("SELECT COUNT(*) FROM v4_gang WHERE gang > 2") == 1 and max(n) <= 24, "a brand new gang's first look round takes no more", n)
    code, _, body = login(srv, "admin").get("/staff_gangs.php?action=gedit")
    check(code == 200 and not any(b in body for b in BAD), "the staff's gang pages open", code)


def building(srv):
    print("Building")
    reset()
    before = num("SELECT gangMONEY FROM gangs WHERE gangID = 1")
    at_once(srv, [("player1", GANG + "works_start", {"room": "armoury"})] * 5)
    check(num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == before - 25000 and num("SELECT COUNT(*) FROM v4_gang_works") == 1, "five orders at once pay the builders once", sql("SELECT * FROM v4_gang_works"))
    member = login(srv, "player2")
    sql("UPDATE v4_gang_works SET shifts_need = 50")
    out = post(member, GANG + "shift", {"n": 11})
    sql("UPDATE v4_gang_works SET shifts_need = 10")
    check(num("SELECT shifts FROM v4_gang_works") == 0 and "left in you today" in out, "a player cannot do more than a day's shifts", said(out))
    sql("UPDATE v4_gang_works SET shifts = 0"); sql("DELETE FROM v4_gang_shifts"); sql("DELETE FROM v4_gang_deeds"); sql("UPDATE users SET energy = 100 WHERE userid = 3")
    at_once(srv, [("player2", GANG + "shift", {"n": 7})] * 5)
    n, energy = num("SELECT shifts FROM v4_gang_works"), num("SELECT energy FROM users WHERE userid = 3")
    check(n == 7 and energy == 65 and num("SELECT n FROM v4_gang_shifts WHERE userid = 3") == 7, "five at once put in one lot of shifts and spend the energy once", (n, energy))
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({JUNK}, 3, 50)")
    out = post(login(srv, "player1"), GANG + "shift", {"n": 9})
    check("only needs 3" in out and num("SELECT shifts FROM v4_gang_works") == 7, "more than is needed is refused, not trimmed", said(out))
    post(login(srv, "player1"), GANG + "shift", {"n": 3})
    check(num("SELECT shifts FROM v4_gang_works") == 10 and num("SELECT energy FROM users WHERE userid = 2") == 85, "three more finish the hands", sql("SELECT * FROM v4_gang_works"))
    out = post(member, GANG + "goods", {"item": JUNK, "n": 50})
    check(num("SELECT inv_qty FROM inventory WHERE inv_userid = 3") == 50, "nor are more goods than they could use", said(out))
    at_once(srv, [("player2", GANG + "goods", {"item": JUNK, "n": 6})] * 5)
    check(num("SELECT inv_qty FROM inventory WHERE inv_userid = 3") == 44 and num("SELECT goods FROM v4_gang_works") == 600, "five at once hand goods over once", sql("SELECT * FROM v4_gang_works"))
    out = post(member, GANG + "goods", {"item": JUNK, "n": 4})
    check(num("SELECT inv_qty FROM inventory WHERE inv_userid = 3") == 40 and num("SELECT level FROM v4_gang_rooms WHERE room = 'armoury'") == 1 and num("SELECT COUNT(*) FROM v4_gang_works") == 0, "with hands and goods the room is finished", said(out))
    rooms(garage=5)
    out = login(srv, "player1").get(GANG + "building")[2]
    check("Build it" not in out, "a house with no floor space left is offered nothing")
    out = php("echo json_encode(hq_start(1, 2, 'bar'));")
    check("no floor space" in out, "and the builders cannot be sent for", out)
    post(login(srv, "player1"), GANG + "knock", {"room": "garage", "from": 5})
    check(num("SELECT level FROM v4_gang_rooms WHERE room = 'garage'") == 4, "a level can be knocked down for the space")
    out = php("echo hq_bonus(3, 'heist_pay'), ' ', hq_bonus(4, 'heist_pay'), ' ', hq_bonus(3, 'crime_pay');")
    check(out == "12 0 0", "a room helps the gang that has it, and nobody else", out)
    rooms(war=3)
    check(php("echo hq_bonus(2, 'fight_damage');") == "0", "the war room gives nothing in peace")
    sql("INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES (1, 2, UNIX_TIMESTAMP())")
    check(php("echo hq_bonus(2, 'fight_damage');") == "6", "and something in war")
    sql("DELETE FROM gangwars"); sql("DELETE FROM v4_gang_rooms WHERE room IN ('garage', 'war')")
    post(login(srv, "player1"), GANG + "works_start", {"room": "bar"})
    before = num("SELECT gangMONEY FROM gangs WHERE gangID = 1")
    at_once(srv, [("player1", GANG + "works_stop", {})] * 5)
    check(num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == before + 25000, "calling it off five times at once refunds it once")


def count_all(item):
    """how many of an item there are, in pockets and on the armoury's books"""
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_itemid = {item}") + num(f"SELECT COALESCE(SUM(qty), 0) FROM v4_gang_stock WHERE item = {item}")


def arm(who):
    return php(f"$f = fight_fighters([{who}])[{who}]; echo json_encode([array_column($f['kit']['weapons'], 0), $f['kit']['armour']]);")


def armoury(srv):
    print("The armoury")
    reset()
    rooms(armoury=2, infirmary=1)
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({KNIFE}, 2, 3), ({VEST}, 2, 1), ({SALVE}, 2, 4), ({KNIFE}, 4, 1)")
    total = count_all(KNIFE)
    boss, member = login(srv, "player1"), login(srv, "player2")
    at_once(srv, [("player1", GANG + "arm_put", {"item": KNIFE, "n": 1})] * 5)
    check(num(f"SELECT SUM(qty) FROM v4_gang_stock WHERE item = {KNIFE}") == 1 and count_all(KNIFE) == total, "five at once put one knife in once", count_all(KNIFE))
    at_once(srv, [("player2", GANG + "borrow", {"item": KNIFE, "hours": 4}), ("player2", GANG + "borrow", {"item": KNIFE, "hours": 4}), ("player1", GANG + "borrow", {"item": KNIFE, "hours": 4}), ("player1", GANG + "borrow", {"item": KNIFE, "hours": 4})])
    check(num("SELECT COUNT(*) FROM v4_gang_loans WHERE back = 0") == 1, "one knife is lent to one of the two who reach for it", sql("SELECT userid, item FROM v4_gang_loans"))
    who = num("SELECT userid FROM v4_gang_loans WHERE back = 0")
    check(arm(who) == f"[[{KNIFE}],0]" and num(f"SELECT COUNT(*) FROM inventory WHERE inv_userid = {who} AND inv_itemid = {KNIFE} AND {who} = 3") == 0 and num(f"SELECT equip_primary FROM users WHERE userid = {who}") == 0,
          "it is in their hands in a fight, and never in their pockets", arm(who))
    sql("DELETE FROM v4_gang_loans"); post(member, GANG + "borrow", {"item": KNIFE, "hours": 4})
    # the borrower tries every way there is of getting rid of it: they own none, so there is nothing to act on
    refused = []
    for call in (f"item_take(3, {KNIFE}, 1)", f"armoury_put(1, 3, {KNIFE}, 1)['ok']"):
        refused.append(php(f"var_export({call});"))
    check(refused == ["false", "false"], "every sale, gift and trade takes an item with item_take(), and that finds nothing to take", refused)
    page = member.get("/inventory.php")[2]
    check("Test knife" not in page, "so the inventory, where all of them start, does not list it")
    check(count_all(KNIFE) == total, "and there are as many knives as there were")
    out = post(boss, GANG + "arm_give", {"item": KNIFE, "who": 2})
    check(num(f"SELECT SUM(qty) FROM v4_gang_stock WHERE item = {KNIFE}") == 1, "what is lent cannot be given away for good", said(out))
    loan = num("SELECT id FROM v4_gang_loans WHERE back = 0")
    at_once(srv, [("player1", GANG + "loan_end", {"loan": loan})] * 3 + [("player2", GANG + "loan_end", {"loan": loan})] * 2)
    check(num("SELECT COUNT(*) FROM v4_gang_moves WHERE what IN ('back', 'called')") == 1 and arm(3) == "[[0],0]", "called back and brought back at once, it comes back once and is out of their hands", sql("SELECT what, userid, other FROM v4_gang_moves"))
    post(member, GANG + "borrow", {"item": KNIFE, "hours": 4})
    sql("UPDATE v4_gang_loans SET until = UNIX_TIMESTAMP() - 5 WHERE back = 0")
    check(arm(3) == "[[0],0]", "a loan that has run out is worth nothing, before anybody has swept it up")
    out = post(boss, GANG + "borrow", {"item": KNIFE, "hours": 4})
    check(num("SELECT userid FROM v4_gang_loans WHERE back = 0") == 2 and num("SELECT COUNT(*) FROM v4_gang_moves WHERE what = 'late'") == 1, "and somebody else can have it", said(out))
    sql("DELETE FROM v4_gang_loans")
    post(member, GANG + "borrow", {"item": KNIFE, "hours": 24})
    post(boss, GANG + "kick", {"ID": 3})
    check(num("SELECT gang FROM users WHERE userid = 3") == 0 and num("SELECT COUNT(*) FROM v4_gang_loans WHERE back = 0") == 0 and arm(3) == "[[0],0]" and count_all(KNIFE) == total, "a borrower who is thrown out leaves it behind")
    sql("UPDATE users SET gang = 1 WHERE userid = 3")
    member = login(srv, "player2")
    post(member, GANG + "borrow", {"item": KNIFE, "hours": 24})
    post(member, GANG + "leave", {"submit": "Yes, leave!"})
    check(num("SELECT gang FROM users WHERE userid = 3") == 0 and num("SELECT COUNT(*) FROM v4_gang_loans WHERE back = 0") == 0 and count_all(KNIFE) == total, "and so does one who walks out")
    sql("UPDATE users SET gang = 1 WHERE userid = 3")
    sql(f"INSERT INTO v4_gang_loans (gang, item, userid, kind, taken, until) VALUES (1, {KNIFE}, 9999, 'weapon', 1, UNIX_TIMESTAMP() + 9999)")
    out = post(boss, GANG + "borrow", {"item": KNIFE, "hours": 4})
    check(num("SELECT userid FROM v4_gang_loans WHERE back = 0") == 2, "a borrower who has been deleted does not keep it", said(out))
    sql("DELETE FROM v4_gang_loans")
    post(boss, GANG + "arm_put", {"item": SALVE, "n": 4})
    sql("UPDATE users SET hp = 50 WHERE userid = 3")
    at_once(srv, [("player2", GANG + "dose", {"item": SALVE})] * 5)
    check(num("SELECT hp FROM users WHERE userid = 3") == 80 and count_all(SALVE) == 3, "one dose a day at the first level, five at once or not", (num("SELECT hp FROM users WHERE userid = 3"), count_all(SALVE)))
    at_once(srv, [("player1", GANG + "arm_give", {"item": KNIFE, "who": 3})] * 5)
    check(num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 3 AND inv_itemid = {KNIFE}") == 1 and count_all(KNIFE) == total, "given for good five times at once, it changes hands once")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({KNIFE}, 2, 90)")
    out = php(f"echo json_encode(armoury_put(1, 2, {KNIFE}, 60));")
    check("room for" in out, "it holds what the room holds and no more", out)
    out = post(boss, GANG + "arm_put", {"item": JUNK, "n": 1})
    check(num(f"SELECT COUNT(*) FROM v4_gang_stock WHERE item = {JUNK}") == 0, "it takes weapons, armour and medicine only", said(out))
    # the end of the gang
    post(login(srv, "player2"), GANG + "arm_put", {"item": KNIFE, "n": 1})
    post(boss, GANG + "arm_put", {"item": VEST, "n": 1})
    total, vests, salve = count_all(KNIFE), count_all(VEST), count_all(SALVE)
    sql("UPDATE users SET gang = 0 WHERE userid = 3"); sql("UPDATE gangs SET gangMONEY = 0, gangCRYSTALS = 0 WHERE gangID = 1")
    sql("INSERT INTO applications (appUSER, appGANG, appTEXT) VALUES (1, 1, 'x')")
    boss.get("/yourgang.php?action=forums")
    post(boss, STAFF + "disband", {})
    check(num("SELECT COUNT(*) FROM gangs WHERE gangID = 1") == 0 and [count_all(i) for i in (KNIFE, VEST, SALVE)] == [total, vests, salve] and num(f"SELECT inv_qty FROM inventory WHERE inv_userid = 3 AND inv_itemid = {KNIFE}") == 1,
          "when the gang closes everything goes back to whoever put it in, including one who has left", sql("SELECT * FROM inventory"))
    left = [t for t in [r[0] for r in sql("SHOW TABLES LIKE 'v4\\_gang%'")] if t != "v4_gang_shifts" and num(f"SELECT COUNT(*) FROM {t} WHERE gang = 1")]
    check(not left and num("SELECT COUNT(*) FROM applications") == 0 and num("SELECT COUNT(*) FROM forum_forums WHERE ff_auth = 'gang'") == 0, "and nothing of it is left behind", left)


# every order that takes a permission: key => (address, what to send)
ORDERS = {
    "invite": (STAFF + "apps", {"app": 1, "what": "accept"}), "kick": (GANG + "kick", {"ID": 1}), "vault": (STAFF + "vault", {"who": 3, "money": 100, "crystals": 0}),
    "armoury": (GANG + "arm_give", {"item": KNIFE, "who": 3}), "jobs": (STAFF + "crimes", {"crime": 1}), "war": (STAFF + "declare", {"gang": 2, "stake": 0}), "board": (STAFF + "ament", {"ament": "Mine"}), "build": (GANG + "works_start", {"room": "bar"}),
}


def state():
    return (sql("SELECT gangMONEY, gangCRYSTALS, gangCRIME, gangAMENT, gangPRESIDENT, gangVICEPRES FROM gangs WHERE gangID = 1"), sql("SELECT userid, gang FROM users ORDER BY userid"), sql("SELECT * FROM gangwars"), sql("SELECT * FROM v4_gang_works"), sql("SELECT * FROM v4_gang_stock"),
            sql("SELECT * FROM v4_gang_ranks"), sql("SELECT * FROM v4_gang_posts"), sql("SELECT * FROM applications"), sql("SELECT gang, plan, cut FROM v4_gang_ops"))


def ranks(srv):
    print("Ranks")
    funcs = {
        "invite": "gang_answer_application(1, 3, 1, true)", "kick": "gang_kick(1, 3, 1)", "vault": "gang_pay(1, 3, 3, 100, 0)", "armoury": f"armoury_give(1, 3, 3, {KNIFE})", "jobs": "syn_start(1, 3, 'oc1', 40)", "war": "gang_declare(1, 3, 2)",
        "board": "gang_write(1, 3, 'ament', 'Mine')", "build": "hq_start(1, 3, 'bar')",
    }

    def setup(can):
        reset()
        rooms(armoury=1)
        sql(f"INSERT INTO v4_gang_stock VALUES (1, {KNIFE}, 2, 1)")
        sql("UPDATE users SET gang = 1 WHERE userid = 1")
        sql("INSERT INTO applications (appID, appUSER, appGANG, appTEXT) VALUES (1, 4, 1, 'x')")
        sql("UPDATE users SET gang = 0 WHERE userid = 4"); sql("UPDATE gangs SET gangPRESIDENT = 9 WHERE gangID = 2")
        sql("UPDATE users SET level = 5")                    # the other gang is empty: near enough in strength to be declared on
        sql("DELETE FROM orgcrimes"); sql("INSERT INTO orgcrimes (ocID, ocNAME, ocUSERS, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY) VALUES (1, 'Job', 1, '', '', '', 1, 2)")
        sql(f"INSERT INTO v4_gang_ranks VALUES (5, 1, 'Test', '{can}', 1000, 2)"); sql("INSERT INTO v4_gang_posts VALUES (3, 1, 5)")
    wrong = []
    for key, call in funcs.items():
        setup(",".join(k for k in funcs if k != key))       # everything but this
        before = state()
        out = php(f"echo json_encode({call});")
        if state() != before or '"ok":false' not in out:
            wrong.append((key, "allowed without it", out))
        setup(key)                                          # this alone
        out = php(f"echo json_encode({call});")
        if '"ok":true' not in out:
            wrong.append((key, "refused with it", out))
    check(not wrong, "each of the eight permissions opens its own door and no other, inside the function that does it", wrong)
    # by direct request: the president's own form tokens are no use to a member, and neither is one from their own session
    setup("")
    member, before, answers = login(srv, "player2"), None, []
    own = token_for(member, GANG + "shift") or token_for(member, STAFF + "donate2") or "x"
    before = state()
    for key, (address, data) in list(ORDERS.items()) + [("ranks", (STAFF + "rank_save", {"rank": 5, "name": "Boss", "can[]": "vault", "money": 9999})), ("rank_give", (STAFF + "rank_give", {"who": 3, "rank": 5})), ("rank_drop", (STAFF + "rank_drop", {"rank": 5})),
                                                        ("emblem", (STAFF + "emblem", {"shape": "round", "field": "wine", "mark": "bone", "charge": "eye"})), ("open", (STAFF + "open", {"open": 1, "pitch": "x"})), ("disband", (STAFF + "disband", {})), ("letter", (STAFF + "massmailer", {"text": "x"}))]:
        body = member.get(address, dict(data, verf=own))[2]
        answers += [] if "Not your call" in body else [(key, said(body))]
    check(state() == before and not answers, "a member with a title and nothing else is refused every order they post", answers)
    # a daily limit, and two logins trying to get under it at once
    setup("vault")
    at_once(srv, [("player2", STAFF + "vault", {"who": 3, "money": 600 + n, "crystals": 0}) for n in range(5)])
    paid = 1000000 - num("SELECT gangMONEY FROM gangs WHERE gangID = 1")
    check(600 <= paid <= 604 and num("SELECT money FROM users WHERE userid = 3") == 10000 + paid, "five payments at once cannot get past a daily limit between them", paid)
    member = login(srv, "player2")
    out = post(member, STAFF + "vault", {"who": 3, "money": 1001 - paid, "crystals": 0})
    check(1000000 - num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == paid and "over the limit" in out, "the rest of the day's limit is the rest and no more", said(out))
    out = post(member, STAFF + "masspayment", {"amt": 200})
    check(1000000 - num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == paid, "paying everybody counts the whole sum against it", said(out))
    setup("kick")
    sql("INSERT INTO v4_gang_posts VALUES (1, 1, 5)")
    check('"ok":false' in php("echo json_encode(gang_kick(1, 3, 1));") and num("SELECT gang FROM users WHERE userid = 1") == 1, "somebody with a rank cannot throw out somebody with a rank")
    boss = login(srv, "player1")
    post(boss, STAFF + "rank_drop", {"rank": 5})
    check(num("SELECT COUNT(*) FROM v4_gang_posts") == 0 and '"ok":false' in php("echo json_encode(gang_kick(1, 3, 1));"), "a rank done away with is gone from everybody who held it")
    body = post(boss, STAFF + "rank_save", {"rank": 0, "name": "<b>Fixer</b>", "can[]": "board", "money": 0, "crystals": 0})
    rank = num("SELECT id FROM v4_gang_ranks")
    post(boss, STAFF + "rank_give", {"who": 3, "rank": rank})
    member = login(srv, "player2")
    out = post(member, STAFF + "ament", {"ament": "From the Fixer"})
    check("<b>Fixer" not in body and "&lt;b&gt;Fixer" in member.get(GANG + "members")[2] and one("SELECT gangAMENT FROM gangs WHERE gangID = 1") == "From the Fixer", "a president can make a rank, give it, and it works; its name is only ever text", said(out))
    post(boss, STAFF + "vicepres", {"vp": 3})
    check(num("SELECT gangVICEPRES FROM gangs WHERE gangID = 1") == 3 and num("SELECT COUNT(*) FROM v4_gang_posts") == 0, "taking office ends a rank")
    wrong = [k for k in ("invite", "kick", "vault", "jobs", "armoury", "build") if "true" != php(f"$g = gang_get(1); var_export(gang_can(gang_powers($g, 3), '{k}'));")] + [k for k in ("war", "board", "president") if "false" != php(f"$g = gang_get(1); var_export(gang_can(gang_powers($g, 3), '{k}'));")]
    check(not wrong, "a vice-president can do what one always could, and still not what they could not", wrong)


def week(srv):
    print("The week, and the emblem")
    reset()
    boss = login(srv, "player1")
    boss.get("/yourgang.php")
    stat, target, pays = sql("SELECT stat, target, money FROM v4_gang_goals WHERE gang = 1")[0]
    sql(f"REPLACE INTO v4_gang_deeds VALUES (1, '{WEEK}', 3, '{stat}', {target})")
    before = num("SELECT gangMONEY FROM gangs WHERE gangID = 1")
    logins = [login(srv, "player1", n) for n in range(5)]
    threads = [threading.Thread(target=s.get, args=("/yourgang.php",)) for s in logins]
    [t.start() for t in threads]; [t.join() for t in threads]
    check(num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == before + int(pays) and num("SELECT xp FROM v4_gang WHERE gang = 1") == 200, "a goal that is met is paid once, however many open the page", (before, pays))
    sql("UPDATE v4_gang SET week = '2020-W01' WHERE gang = 1"); sql("REPLACE INTO v4_gang_deeds VALUES (1, '2020-W01', 3, 'crimes', 5000)")
    threads = [threading.Thread(target=s.get, args=("/yourgang.php",)) for s in logins]
    [t.start() for t in threads]; [t.join() for t in threads]
    check(num("SELECT xp FROM v4_gang WHERE gang = 1") == 300, "a finished week is added to the level once, and 5,000 crimes count for 100 points", one("SELECT xp FROM v4_gang WHERE gang = 1"))
    out = php("$ir = null; progress_add(3, 'missions', 2); echo $db->value(\"SELECT amount FROM v4_gang_deeds WHERE gang = 1 AND userid = 3 AND stat = 'missions'\");")
    check(out == "2", "what a member does anywhere in the game is counted for the gang", out)
    check(php("echo gang_level(499)[0], gang_level(500)[0], gang_level(1500)[0], gang_level(99999999)[0];") == "12325", "the levels are where they should be")
    post(boss, STAFF + "emblem", {"shape": "hex", "field": "plum", "mark": "tin", "charge": "anchor"})
    check(one("SELECT emblem FROM v4_gang WHERE gang = 1") == "hex-plum-tin-anchor" and "#57406B" in boss.get("/yourgang.php")[2], "an emblem is kept and shown")
    post(boss, STAFF + "emblem", {"shape": "hex", "field": "'><script>", "mark": "tin", "charge": "anchor"})
    check(one("SELECT emblem FROM v4_gang WHERE gang = 1") == "hex-plum-tin-anchor", "and one that is not on the list is not")
    post(boss, STAFF + "open", {"open": 1, "pitch": "We <i>share</i>"})
    out = php("echo json_encode(gangs_recruiting(5));")
    check('"id":1' in out and '"pitch":"We <i>share<' in out and '"members":2' in out and '"active":2' in out and '"id":2' not in out, "gangs_recruiting() gives the open gangs and nobody else", out)


def money():
    """everything the gangs and their wars hold"""
    return num("SELECT SUM(gangMONEY) FROM gangs") + num("SELECT COALESCE(SUM(stake * (1 + met)), 0) FROM v4_wars WHERE state = 'on'") + num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)")


def war(srv):
    print("War")
    reset()
    total = money()
    boss, blue = login(srv, "player1"), login(srv, "player3")
    at_once(srv, [("player1", STAFF + "declare", {"gang": 2, "stake": 50000})] * 5)
    check(num("SELECT COUNT(*) FROM gangwars") == 1 and num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == 950000 and money() == total, "five declarations at once make one war, with one stake")
    w = num("SELECT id FROM v4_wars WHERE state = 'on'")
    at_once(srv, [("player3", STAFF + "meet", {"war": w})] * 5)
    check(num("SELECT gangMONEY FROM gangs WHERE gangID = 2") == 950000 and money() == total, "the stake is met once")
    fights((2, 4, "hospitalise"), (2, 4, "mug"), (2, 4, "leave"), (2, 4, "hospitalise"), (4, 3, "mug"))
    a, b = sql(f"SELECT a_score, b_score FROM v4_wars WHERE id = {w}")[0]
    r = [int(x[0]) for x in sql("SELECT gangRESPECT FROM gangs ORDER BY gangID")]
    check((a, b) == ("6", "2") and num("SELECT COUNT(*) FROM v4_war_hits") == 5, "wins score, and the fourth by one player over another in a day does not", (a, b))
    check(r[0] - num("SELECT COALESCE(SUM(respect), 0) FROM v4_rolls WHERE gang = 1") - 100 == 7 and r[1] == 93, "respect moves with every win, as it always has", r)
    body = boss.get(GANG + "warview")[2]
    check("yg-map" in body and "Day by day" in body and "$100,000 goes to the winner" in body, "the war room shows the map, the days and the pot")
    total = money()
    sql(f"UPDATE v4_wars SET ends = UNIX_TIMESTAMP() - 1 WHERE id = {w}")
    check(php("var_export(fight_at_war(1, 2));") == "false", "a war whose time is up is over at once")
    logins = [login(srv, p, n) for n, p in enumerate(("player1", "player1", "player3", "player3", "player2"))]
    threads = [threading.Thread(target=s.get, args=(p,)) for s, p in zip(logins, ("/yourgang.php", "/gangwars.php") * 3)]
    [t.start() for t in threads]; [t.join() for t in threads]
    check(one(f"SELECT state FROM v4_wars WHERE id = {w}") == "a" and num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == 1050000 and money() == total and num("SELECT COUNT(*) FROM gangwars") == 0, "the better score takes the pot, once")
    out = post(boss, STAFF + "declare", {"gang": 2, "stake": 0})
    check(num("SELECT COUNT(*) FROM gangwars") == 0 and "truce" in out, "there is a truce after it", said(out))
    sql("DELETE FROM v4_wars")
    post(boss, STAFF + "declare", {"gang": 2, "stake": 70000})
    w = num("SELECT id FROM v4_wars")
    php(f"gang_war_call_off({w});")
    check(num("SELECT gangMONEY FROM gangs WHERE gangID = 1") == 1050000 and one("SELECT state FROM v4_wars") == "draw", "called off by staff, the stake goes back")
    # a gang broken in war
    sql("DELETE FROM v4_wars")
    rooms(armoury=1)
    post(boss, STAFF + "declare", {"gang": 2, "stake": 1000})
    sql("UPDATE users SET gang = 2 WHERE userid = 1")
    sql("UPDATE gangs SET gangRESPECT = 3, gangMONEY = 501, gangCRYSTALS = 4 WHERE gangID = 2")
    sql(f"INSERT INTO v4_gang_stock VALUES (2, {KNIFE}, 4, 2)"); sql("INSERT INTO v4_gang_works VALUES (2, 'bar', 1, 25000, 0, 10, 0, 1000, 1, 4)")
    sql("INSERT INTO applications (appUSER, appGANG, appTEXT) VALUES (3, 2, 'x')"); sql("INSERT INTO surrenders (surWAR, surWHO, surTO, surMSG) SELECT warID, 2, 1, 'x' FROM gangwars")
    blue = login(srv, "player3")
    blue.get("/yourgang.php?action=forums")
    f = num("SELECT ff_id FROM forum_forums WHERE ff_auth = 'gang' AND ff_owner = 2")
    held = num("SELECT money FROM users WHERE userid = 1") + num("SELECT money FROM users WHERE userid = 4")
    fights((2, 4, "hospitalise"))
    left = [t for t, q in (("gangs", "gangID = 2"), ("applications", "appGANG = 2"), ("surrenders", "surWHO = 2 OR surTO = 2"), ("forum_forums", "ff_owner = 2 AND ff_auth = 'gang'"), ("gangwars", "1"), ("users", "gang = 2"), ("v4_gang", "gang = 2"), ("v4_gang_stock", "gang = 2"), ("v4_gang_works", "gang = 2")) if num(f"SELECT COUNT(*) FROM {t} WHERE {q}")]
    check(f > 0 and not left, "a gang broken in war leaves nothing behind: no applications, offers or forum", left)
    check(num("SELECT money FROM users WHERE userid = 1") + num("SELECT money FROM users WHERE userid = 4") == held + 25501 and count_all(KNIFE) == 2 and one("SELECT state FROM v4_wars") == "a", "its vault is shared among its members to the last dollar, its armoury goes home, and the other side has won")
    # and one that is out of respect but at peace
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (3, 'Meek', '', 0, 4, 4, 5, '')"); sql("UPDATE users SET gang = 3 WHERE userid = 4")
    fights((2, 4, "mug"))
    check(num("SELECT COUNT(*) FROM gangs WHERE gangID = 3") == 1, "a gang with no respect is not finished by a fight that has nothing to do with a war")


def roll(srv):
    print("Rolls")
    reset()
    sql("DELETE FROM users WHERE username LIKE 'mark%'")
    cols = ",".join(f"`{r[0]}`" for r in sql("SHOW COLUMNS FROM users") if r[0] not in ("userid", "username", "login_name", "gang"))
    for n in range(12):
        sql(f"INSERT INTO users (username, login_name, gang, {cols}) SELECT 'mark{n}', 'mark{n}', 0, {cols} FROM users WHERE userid = 3")
    marks = [int(r[0]) for r in sql("SELECT userid FROM users WHERE username LIKE 'mark%' ORDER BY userid")]
    sql("INSERT INTO userstats (userid, strength, agility, guard, labour, IQ) SELECT u.userid, 10, 10, 10, 10, 10 FROM users u LEFT JOIN userstats s ON s.userid = u.userid WHERE u.username LIKE 'mark%' AND s.userid IS NULL")
    sql(f"UPDATE users SET level = 4 WHERE userid = {marks[0]}"); sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 900000 WHERE userid = {marks[1]}")
    q = "SELECT quarters FROM v4_rolls WHERE gang = 1 ORDER BY id DESC LIMIT 1"
    fights((2, marks[0], "leave"), (2, marks[1], "leave"), (2, 3, "leave"))
    check(num("SELECT COUNT(*) FROM v4_rolls") == 0, "a newcomer, somebody long gone and one of your own do not start a roll")
    fights((2, marks[2], "leave"), (2, marks[2], "leave"))
    check(num(q) == 4, "one person counts once", one(q))
    sql("UPDATE v4_rolls SET until = until - 600")
    until = num("SELECT until FROM v4_rolls")
    fights((3, marks[1], "leave"), (3, marks[0], "leave"))
    check(num(q) == 5 and num("SELECT until FROM v4_rolls") == until, "somebody long gone is worth a quarter and leaves the clock alone; a newcomer is worth nothing", (one(q), sql("SELECT * FROM v4_roll_hits")))
    sql("UPDATE v4_rolls SET quarters = 12")
    before = [int(r[0]) for r in sql("SELECT money FROM users WHERE userid IN (2, 3) ORDER BY userid")]
    sql("UPDATE users SET money = 0 WHERE username LIKE 'mark%'")
    code = "$db->exec('UPDATE users SET hp = 100, hospital = 0 WHERE userid = ?', [{m}]); fight_win($db->row('SELECT * FROM users WHERE userid = ?', [{w}]), {m}, 'leave');"
    threads = [threading.Thread(target=php, args=(code.format(m=m, w=w),)) for m, w in zip(marks[3:9], (2, 3, 2, 3, 2, 3))]
    [t.start() for t in threads]; [t.join() for t in threads]
    after = [int(r[0]) for r in sql("SELECT money FROM users WHERE userid IN (2, 3) ORDER BY userid")]
    check(num(q) == 36, "six wins at the same moment by two members are all counted", one(q))
    check([a - b for a, b in zip(after, before)] == [500, 500], "a milestone pays everybody who took part the same, once", (before, after))
    check(num("SELECT respect FROM v4_rolls") == 5 and num("SELECT gangRESPECT FROM gangs WHERE gangID = 1") == 105, "from five on, each win brings respect", sql("SELECT * FROM v4_rolls"))
    boss = login(srv, "player1")
    body = boss.get("/gym.php")[2]
    check("on a roll: 9" in body and "data-until=" in body, "the whole gang sees the count and the clock, wherever they are")
    check("on a roll" not in login(srv, "player3").get("/gym.php")[2], "and nobody else does")
    sql("UPDATE v4_rolls SET until = UNIX_TIMESTAMP() - 1")
    fights((2, marks[3], "leave"))
    check(num("SELECT COUNT(*) FROM v4_rolls") == 1, "somebody beaten within the day cannot start the next one")
    fights((2, marks[9], "leave"))
    check(num(q) == 4 and num("SELECT COUNT(*) FROM v4_rolls") == 2 and "by 2 people" in boss.get(GANG + "ladder")[2], "when the clock runs out the next win starts again, and the old one is in the book")
    sql(f"DELETE FROM userstats WHERE userid IN ({','.join(map(str, marks))})"); sql("DELETE FROM users WHERE username LIKE 'mark%'")


def ladder(srv):
    print("The ladder")
    reset()
    tick = "ladder_tick();"
    last = "2020-W01"

    def turn():
        sql(f"UPDATE settings SET conf_value = '{last}' WHERE conf_name = 'engine_ladder_week'"); sql(f"DELETE FROM v4_ladder WHERE week = '{WEEK}'")
        threads = [threading.Thread(target=php, args=(tick,)) for _ in range(5)]
        [t.start() for t in threads]; [t.join() for t in threads]
    turn()
    check(sql(f"SELECT gang, rival FROM v4_ladder WHERE week = '{WEEK}' ORDER BY gang") == [["1", "2"], ["2", "1"]], "two gangs are matched with each other", sql("SELECT * FROM v4_ladder"))
    sql("DELETE FROM v4_ladder"); sql(f"INSERT INTO v4_ladder (week, gang, rival, rung) VALUES ('{last}', 1, 2, 4), ('{last}', 2, 1, 4)"); sql("UPDATE v4_gang SET rung = 4")
    sql(f"INSERT INTO v4_gang_deeds VALUES (1, '{last}', 2, 'crimes', 50), (2, '{last}', 4, 'crimes', 30)")
    turn()
    check([r[0] for r in sql("SELECT rung FROM v4_gang ORDER BY gang")] == ["5", "3"] and [r[0] for r in sql("SELECT gangMONEY FROM gangs ORDER BY gangID")] == ["1015000", "1000000"], "the better week goes up and is paid once, the other goes down, five at once or not",
          (sql("SELECT rung FROM v4_gang ORDER BY gang"), sql("SELECT gangMONEY FROM gangs")))
    check("to beat" in login(srv, "player1").get(GANG + "ladder")[2], "the page opens after it")
    sql("UPDATE users SET laston = 1 WHERE userid = 4")
    turn()
    check(num(f"SELECT COUNT(*) FROM v4_ladder WHERE week = '{WEEK}'") == 0 and "not on the card" in login(srv, "player2").get(GANG + "ladder")[2], "with one gang about it waits, and says so")
    out = php("""$bad = 0;
foreach ([0, 1, 2, 3, 7, 40, 199, 200] as $n) {
    $g = [];
    for ($i = 1; $i <= $n; $i++) { $g[$i] = ['rung' => $i % 15, 'last' => $i * 7 % 300, 'met' => 0, 'alone' => false]; }
    for ($w = 0; $w < 4; $w++) {
        $p = ladder_pairs($g); $odd = 0;
        if (count($p) !== ($n < 2 ? 0 : $n)) { $bad++; }
        foreach ($p as $a => $b) {
            if ($b === 0) { $odd++; $bad += $g[$a]['alone'] && $n > 1 ? 1 : 0; }
            elseif ($p[$b] !== $a || $a === $b || $n > 6 && abs($g[$a]['rung'] - $g[$b]['rung']) > 3) { $bad++; }
        }
        $bad += $odd === ($n < 2 ? 0 : $n % 2) ? 0 : 1;
        foreach ($g as $i => $x) { $g[$i]['met'] = $p[$i] ?? 0; $g[$i]['alone'] = ($p[$i] ?? 1) === 0; }
    }
}
echo $bad;""")
    check(out == "0", "with 2 gangs or 200, everybody has one rival near their own rung, and nobody is left over twice running", out)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18195))) as srv:
        login(srv, "player1").get("/index.php")          # does the first-time work
        upgrade()
        tabs(srv)
        building(srv)
        armoury(srv)
        ranks(srv)
        week(srv)
        war(srv)
        roll(srv)
        ladder(srv)
        check(not [b for b in BAD if b in login(srv, "player1").get("/yourgang.php")[2]], "and the page still opens")
    print(f"\n{failed} failed" if failed else "\nall passed")
    sys.exit(1 if failed else 0)


main()
