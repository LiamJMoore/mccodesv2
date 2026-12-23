#!/usr/bin/env python3
"""Fights that stay fair, and a price that has a reason and an answer (engine/mods/Fair.php, Bounties.php), over the real pages.

    python3 tests/v4/up_fair.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)
"""
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
DAY = 86400


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); "
                        "$u = fn (int $i): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$i]);" + code, ROOT], capture_output=True, text=True, cwd=ROOT, errors="replace")
    return (r.stdout + r.stderr).strip()


def fresh(level=20):
    for t in ("v4_fair", "v4_fights", "v4_bounty_tries", "v3_bounties", "attacklogs", "events", "gangs", "gangwars", "v4_wars", "v4_war_hits", "v3_travel", "v3_progress", "v3_achievements", "v3_missions", "v4_marks", "v4_breakins", "v4_wire"):
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() - 90 * {DAY}, attacking = 0, hospital = 0, jail = 0, gang = 0, level = {level}, exp = 0, hp = 1000, maxhp = 1000, energy = 100, maxenergy = 100, money = 10000, location = 1, "
        "equip_primary = 2, equip_secondary = 0, equip_armor = 0, lastip = '127.0.0.1', lastip_login = '127.0.0.1', lastip_signup = '127.0.0.1' WHERE userid <= 4")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10 WHERE userid <= 4")


def up(uid):
    sql(f"UPDATE users SET hospital = 0, hp = maxhp, energy = maxenergy, attacking = 0 WHERE userid = {uid}")


def field(page, name):
    m = re.search(rf"name='{name}' value='([^']*)'", page)
    return m.group(1) if m else ""


def post(s, target, page, do, **more):
    return s.get(f"/attack.php?ID={target}", dict({k: field(page, k) for k in ("verf", "fight", "turn")}, do=do, **more))[2]


def start(s, target):
    return post(s, target, s.get(f"/attack.php?ID={target}")[2], "start")


def beat(s, me, target, how="hospitalise"):
    """a whole fight over the page, which the one who starts it is sure to win"""
    sql(f"UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = {me}")
    up(me)
    page = start(s, target)
    for _ in range(40):
        if "value='mug'" in page:
            page = post(s, target, page, "finish", how=how)
            break
        page = post(s, target, page, "turn", move="strike", slot="primary")
    sql(f"UPDATE userstats SET strength = 10, agility = 10, guard = 10 WHERE userid = {me}")
    return page


def board(s, do, **more):
    """press a button on the board: the token is the one on that button's own form"""
    page = s.get("/bounties.php")[2]
    m = re.search(rf"name='verf' value='([^']+)' /><input type='hidden' name='do' value='{do}'", page)
    return s.get("/bounties.php", dict(more, do=do, verf=m.group(1) if m else "none"))[2]


def lose(s, me, target):
    """...and one they are sure to lose"""
    sql(f"UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = {target}")
    up(me)
    up(target)
    page = start(s, target)
    for _ in range(40):
        if "put you down" in page or "id='mv-strike'" not in page:
            break
        page = post(s, target, page, "turn", move="strike", slot="primary")
    sql(f"UPDATE userstats SET strength = 10, agility = 10, guard = 10 WHERE userid = {target}")
    return page


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), [None] * len(jobs)

    def go(i):
        gate.wait()
        out[i] = jobs[i]()
    threads = [threading.Thread(target=go, args=(i,)) for i in range(len(jobs))]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def log(attacker, attacked, ago, stole=-1):
    sql(f"INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES ({attacker}, {attacked}, 'won', UNIX_TIMESTAMP() - {ago}, {stole}, '')")


def why(s, target):
    page = s.get(f"/attack.php?ID={target}")[2]
    m = re.search(r"<h4>Not now</h4><p>(.*?)</p>", page, re.S)
    return m.group(1) if m else ("open" if "Start the fight" in page else page[-400:])


def price(target, placer, amount, more="", vals=""):
    fee = amount // 10
    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, purse, purse_all, ends{more}) VALUES ({target}, {placer}, {amount}, UNIX_TIMESTAMP(), {fee // 2}, {fee // 2}, UNIX_TIMESTAMP() + {DAY}{vals})")
    return num("SELECT MAX(id) FROM v3_bounties")


def newcomers(p1, p2):
    print("New in town")
    fresh()
    sql(f"UPDATE users SET level = 2, signedup = UNIX_TIMESTAMP() - {DAY} WHERE userid = 3")
    said = why(p1, 3)
    check("new in town" in said and re.search(r"another (4 days|3 days and 23 hours)", said), "nobody can start on somebody who came yesterday, and the page says for how long", said)
    token = "x"
    sql("UPDATE users SET level = 20 WHERE userid = 3")
    token = field(p1.get("/attack.php?ID=3")[2], "verf")
    sql("UPDATE users SET level = 2 WHERE userid = 3")
    body = p1.get("/attack.php?ID=3", {"do": "start", "verf": token})[2]
    check("new in town" in body and num("SELECT COUNT(*) FROM v4_fights") == 0 and num("SELECT energy FROM users WHERE userid = 2") == 100, "a start that was already on its way is refused too, and costs nothing")
    check("new in town" in p1.get("/viewuser.php?u=3")[2], "their profile says so")
    check("You are new in town" in p2.get("/hospital.php")[2], "and they can read it about themselves")
    for change, what in (("money = 100001", "with a fat wallet they are fair game, so nobody hides money with a second account"), ("level = 8", "from level 8 it is over"), (f"signedup = UNIX_TIMESTAMP() - 5 * {DAY} - 1", "after five days it is over")):
        sql(f"UPDATE users SET level = 2, money = 10000, signedup = UNIX_TIMESTAMP() - {DAY} WHERE userid = 3")
        sql(f"UPDATE users SET {change} WHERE userid = 3")
        check(why(p1, 3) == "open", what)
    sql(f"UPDATE users SET level = 2, money = 100000, signedup = UNIX_TIMESTAMP() - {DAY} WHERE userid = 3")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangSUFF, gangMONEY, gangCRYSTALS, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangCRIME, gangCHOURS, gangAMENT) VALUES (1,'Reds','','','',0,0,100,2,2,5,0,0,''),(2,'Blues','','','',0,0,100,3,3,5,0,0,'')")
    sql("INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES (1, 2, UNIX_TIMESTAMP())")
    sql("UPDATE users SET gang = userid - 1 WHERE userid IN (2, 3)")
    check("new in town" in why(p1, 3), "a war does not lift it")
    board(p1, "place", target="3", amount="2000")
    check(num("SELECT COUNT(*) FROM v3_bounties") == 0 and money(2) == 10000, "nor can a price be put on them")
    page = p2.get("/attack.php?ID=2")[2]
    check("that is over for good" in page and "Start the fight" in page, "before they start on a player they are told what it costs")
    start(p2, 2)
    check(num("SELECT broke FROM v4_fair WHERE userid = 3") > 0 and why(p1, 3) == "open", "once they have, it is over")
    fresh()
    sql(f"UPDATE users SET level = 2, signedup = UNIX_TIMESTAMP() - {DAY} WHERE userid = 3")
    board(p2, "place", target="2", amount="2000")
    check(num("SELECT COUNT(*) FROM v3_bounties") == 1 and why(p1, 3) == "open", "putting a price on a player ends it as well")
    fresh()
    sql(f"UPDATE users SET level = 2, signedup = UNIX_TIMESTAMP() - {DAY} WHERE userid = 3")
    sql("UPDATE users SET user_level = 0 WHERE userid = 4")
    board(p2, "place", target="4", amount="2000")
    check(num("SELECT COUNT(*) FROM v3_bounties") == 1 and "new in town" in why(p1, 3), "one on a resident does not")
    sql("UPDATE users SET user_level = 1 WHERE userid = 4")


def rest(p1, p2, p3):
    print("Rest")
    fresh()
    page = beat(p1, 2, 3)
    f = sql("SELECT rest_to - rest_from, beats, rest_from - beaten, (SELECT hospital FROM users WHERE userid = 3) FROM v4_fair WHERE userid = 3")[0]
    check("Message delivered" in page and f[:2] == ["1800", "1"] and int(f[2]) == 60 * int(f[3]) and int(f[3]) >= 50, "the first beating buys half an hour, counted from the end of the hospital stay", (f, page[-300:]))
    check("nobody can start on you for 30 minutes" in (one("SELECT evTEXT FROM events WHERE evUSER = 3 ORDER BY evID DESC LIMIT 1") or ""), "and they are told")
    check("Then you have 30 minutes to yourself" in p2.get("/hospital.php")[2], "the ward says what comes after")
    up(3)
    now = lambda frm, to: sql(f"UPDATE v4_fair SET rest_from = UNIX_TIMESTAMP() + {frm}, rest_to = UNIX_TIMESTAMP() + {to} WHERE userid = 3")      # noqa: E731
    now(-30, 1770)
    said = why(p3, 3)
    check("another 30 minutes" in said and "getting back on their feet" in said, "a stranger is refused, with the time left", said)
    check("Nobody can start on you for 30 minutes" in p2.get("/index.php")[2] and "Nobody can start on you for 30 minutes" in p2.get("/hospital.php")[2] and "getting back on their feet" in p3.get("/viewuser.php?u=3")[2], "home, the ward and the profile say it too")
    b = price(3, 1, 19999)
    check("another 30 minutes" in why(p3, 3), "a token price on their head changes nothing")
    sql(f"UPDATE v3_bounties SET amount = 20000 WHERE id = {b}")
    said = why(p3, 3)
    check("another 10 minutes" in said and "without that price" in said and "for 10 minutes" in p2.get("/hospital.php")[2], "a real one leaves a third of it, and both sides are told so", said)
    now(-700, 1100)
    check(why(p3, 3) == "open", "and then the hunter may start")
    sql("DELETE FROM v3_bounties")
    price(3, 4, 900000)
    check("getting back" in why(p3, 3), "a price of your own opens no doors for you")
    sql("DELETE FROM v3_bounties")
    now(-30, 1770)
    sql("INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES (1, 2, UNIX_TIMESTAMP())")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangSUFF, gangMONEY, gangCRYSTALS, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangCRIME, gangCHOURS, gangAMENT) VALUES (1,'Reds','','','',0,0,100,4,4,5,0,0,''),(2,'Blues','','','',0,0,100,3,3,5,0,0,'')")
    sql("UPDATE users SET gang = IF(userid = 4, 1, 2) WHERE userid IN (3, 4)")
    check("another 10 minutes" in why(p3, 3) and "at war" in why(p3, 3), "a war leaves a third as well")
    sql("UPDATE users SET gang = 0")
    log(3, 4, 5000)
    said = why(p3, 3)
    check("another 10 minutes" in said and "come for you first" in said, "so does a score to settle", said)
    sql("DELETE FROM attacklogs")
    sql(f"INSERT INTO v4_breakins (burglar, owner, state, scene, at, ended, take, traces) VALUES (3, 4, 'hot', '', UNIX_TIMESTAMP() - 900, UNIX_TIMESTAMP() - 800, 5000, 75)")
    check(why(p3, 3) == "open", "and somebody whose house they robbed may come for it at once")
    log(4, 3, 60)
    check("getting back" in why(p3, 3), "once: after that it is settled")
    sql("DELETE FROM v4_breakins")
    sql("DELETE FROM attacklogs")
    # out of bed early
    fresh()
    beat(p1, 2, 3)
    up(3)
    check("another 30 minutes" in why(p3, 3) and "for 30 minutes" in p2.get("/hospital.php")[2], "pills get you out of bed sooner, and buy no more than the same half hour", why(p3, 3))
    check(num("SELECT rest_to <= UNIX_TIMESTAMP() + 1800 FROM v4_fair WHERE userid = 3") == 1, "which runs from the first time anybody looks")
    # it keeps happening
    lasts = []
    for _ in range(5):
        up(3)
        now(-9000, -1)
        beat(p1, 2, 3)
        sql("DELETE FROM attacklogs")
        lasts.append(num("SELECT (rest_to - rest_from) / 60 FROM v4_fair WHERE userid = 3"))
    check(lasts == [60, 120, 240, 240, 240], "it is longer each time, to four hours and no more", lasts)
    up(3)
    sql(f"UPDATE v4_fair SET beaten = beaten - {DAY} - 9, rest_to = 0 WHERE userid = 3")
    beat(p1, 2, 3)
    check(num("SELECT (rest_to - rest_from) / 60 FROM v4_fair WHERE userid = 3") == 30, "after a quiet day it starts again from half an hour")
    # it ends when they start on somebody
    up(3)
    now(-30, 1770)
    check("Start this and that is over" in p2.get("/attack.php?ID=4")[2], "whoever is resting is warned before they start on a player")
    start(p2, 4)
    check(num("SELECT rest_to FROM v4_fair WHERE userid = 3") == 0 and why(p1, 3) == "open", "and it is over at once when they do")
    # two hands of one person
    fresh()
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('m', 2, 1, UNIX_TIMESTAMP()), ('m', 3, 1, UNIX_TIMESTAMP())")
    beat(p1, 2, 3)
    check(num("SELECT hospital FROM users WHERE userid = 3") > 0 and num("SELECT COUNT(*) FROM v4_fair WHERE userid = 3") == 0, "a beating from your own second account buys nothing")
    # a fight won and then left
    fresh()
    sql("UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = 2")
    page = start(p1, 3)
    for _ in range(40):
        if "value='mug'" in page:
            break
        page = post(p1, 3, page, "turn", move="strike", slot="primary")
    sql("UPDATE v4_fights SET acted = acted - 601")
    p1.get("/index.php")
    check(num("SELECT (rest_to - rest_from) / 60 FROM v4_fair WHERE userid = 3") == 30 and num("SELECT COUNT(*) FROM attacklogs WHERE result = 'won'") == 1, "leaving a beaten player where they fell is no way round it")


def again(p1, p2):
    print("The same person again")
    fresh()
    log(2, 3, 2 * DAY)
    log(2, 3, 1.5 * DAY)
    check(why(p1, 3) == "open", "twice in three days is allowed")
    log(2, 3, 3600)
    said = why(p1, 3)
    check("3 times in 3 days" in said and re.search(r"another (1 day|23 hours and 59 minutes)", said), "after the third they are left alone until the first is three days old", said)
    b = price(3, 4, 20000)
    check(why(p1, 3) == "open", "with a real price on them only the last day counts")
    log(2, 3, 3000)
    log(2, 3, 2000)
    said = why(p1, 3)
    check("3 times in a day" in said and "another 23 hours" in said, "and the same three are the most in a day", said)
    sql(f"DELETE FROM v3_bounties WHERE id = {b}")
    log(3, 2, 100)
    check(why(p1, 3) == "open", "somebody who has come for you since can always be answered")
    sql("UPDATE users SET level = 40, pace_day = 0, pace_had = 0, pace_seen = 0 WHERE userid = 2")          # high enough that what a day can teach (engine/mods/Pace.php) does not come into it
    out = php("""
        $go = function (int $before, int $level, string $how) use ($db, $u): array {
            $db->exec('DELETE FROM attacklogs');
            $db->exec('UPDATE users SET hp = 500, hospital = 0, money = 1000000, level = ? WHERE userid = 3', [$level]);
            for ($i = 0; $i < $before; $i++) { $db->insert('attacklogs', ['attacker' => 2, 'attacked' => 3, 'result' => 'won', 'time' => time() - 50, 'stole' => 0, 'attacklog' => '']); }
            return fight_win($u(2), 3, $how);
        };
        $at = fn(int $n, int $l): float => ($db->exec('DELETE FROM attacklogs') || 1) && (function () use ($db, $n) { for ($i = 0; $i < $n; $i++) { $db->insert('attacklogs', ['attacker' => 2, 'attacked' => 3, 'result' => 'won', 'time' => time() - 50, 'stole' => 0, 'attacklog' => '']); } return true; })() ? fair_share(['level' => 20] + $u(2), ['level' => $l] + $u(3)) : 0;
        echo implode(',', [$at(0, 20), $at(1, 20), $at(2, 20), $at(3, 20), $at(9, 20), $at(0, 10), $at(0, 9), $at(1, 9)]), '|';
        [$a, $b, $c, $d] = [$go(0, 20, 'leave'), $go(1, 20, 'leave'), $go(2, 20, 'leave'), $go(5, 20, 'leave')];
        echo implode(',', array_column([$a, $b, $c, $d], 'exp')), '|';
        [$a, $b, $c] = [$go(0, 20, 'hospitalise'), $go(2, 20, 'hospitalise'), $go(5, 20, 'hospitalise')];
        echo implode(',', array_column([$a, $b, $c], 'hospital')), '|', $go(5, 20, 'mug')['stole'];
    """)
    parts = out.split("|")
    check(parts[0] == "1,0.5,0.25,0.1,0.1,1,0.5,0.25", "each win over the same player is worth half, a quarter, then a tenth; one far below you, half again", out)
    e, h = [int(x) for x in parts[1].split(",")], [int(x) for x in parts[2].split(",")]
    check(4000 <= e[0] <= 8800 and 2000 <= e[1] <= 4400 and 1000 <= e[2] <= 2200 and 400 <= e[3] <= 880, "the experience follows", e)
    check(70 <= h[0] <= 170 and 17 <= h[1] <= 43 and 7 <= h[2] <= 17, "so does the time in bed", h)
    check(200 <= int(parts[3]) <= 5500, "and what comes out of the pocket", parts[3])
    # residents teach by their own rules, and are always there
    fresh()
    sql("UPDATE users SET user_level = 0 WHERE userid = 4")
    for _ in range(6):
        log(2, 4, 100)
    sql("INSERT INTO v4_fair (userid, rest_to) VALUES (4, UNIX_TIMESTAMP() + 5000)")
    check(why(p1, 4) == "open", "none of it covers residents or the tent")
    sql("UPDATE users SET user_level = 1 WHERE userid = 4")


def at_once(srv, p1, p2, p3):
    print("Two at once")
    fresh()
    # both have started before either has won
    sql("UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid IN (2, 4)")
    a, b = start(p1, 3), start(p3, 3)
    pages = [a, b]
    for _ in range(30):
        got = together([lambda i=i, s=s: post(s, 3, pages[i], "finish", how="hospitalise") if "value='mug'" in pages[i] else post(s, 3, pages[i], "turn", move="strike", slot="primary") for i, s in enumerate((p1, p3))])
        pages = got
        if num("SELECT hospital FROM users WHERE userid = 3") > 0:
            break
    check(num("SELECT COUNT(*) FROM attacklogs WHERE result = 'won'") == 1 and num("SELECT beats FROM v4_fair WHERE userid = 3") == 1, "two players on one: one beating, one rest", pages[0][-300:])
    # the slower one does not get to go on when the first is done and the bed is empty
    fresh()
    page = start(p3, 3)
    sql("UPDATE v4_fights SET started = started - 5")
    beat(p1, 2, 3)
    up(3)
    body = post(p3, 3, page, "turn", move="strike", slot="primary")
    check("got to player2 first" in body and one("SELECT state FROM v4_fights WHERE attacker = 4") == "void", "a fight begun before that beating is off, even with them back on their feet", body[-700:])
    # nor does one who has won already, and waits until they are out of bed again to say how it ends
    fresh()
    sql("UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = 4")
    page = start(p3, 3)
    for _ in range(40):
        if "value='mug'" in page:
            break
        page = post(p3, 3, page, "turn", move="strike", slot="primary")
    b = price(3, 2, 10000)
    board(p2, "off", id=b)
    check("value='mug'" in page and one("SELECT status FROM v3_bounties") == "open" and money(3) == 10000, "a price cannot be paid off with the hunter standing over you")
    up(3)
    sql("UPDATE v4_fights SET started = started - 5")
    beat(p1, 2, 3)
    up(3)
    post(p3, 3, page, "finish", how="hospitalise")
    check(num("SELECT hospital FROM users WHERE userid = 3") == 0 and num("SELECT COUNT(*) FROM attacklogs WHERE result = 'won'") == 1, "a win kept back does not put somebody in bed twice")
    # a price paid off, taken back and paid off again in the same moment
    fresh()
    b = price(3, 2, 5000)
    logins = []
    for _ in range(4):
        s = Session(srv.base)
        s.login("player2", "playerpass2")
        logins.append(s)
    tok = lambda s, do: re.search(rf"name='verf' value='([^']+)' /><input type='hidden' name='do' value='{do}'", s.get("/bounties.php")[2]).group(1)      # noqa: E731
    offs = [(s, tok(s, "off")) for s in logins]
    back = tok(p1, "withdraw")
    together([lambda s=s, t=t: s.get("/bounties.php", {"do": "off", "id": b, "verf": t}) for s, t in offs] + [lambda: p1.get("/bounties.php", {"do": "withdraw", "id": b, "verf": back})])
    how = one("SELECT status FROM v3_bounties")
    check(money(2) == 15000 and money(3) == 10000 - (1250 if how == "bought" else 0) and how in ("bought", "withdrawn"), "paid off from four logins while whoever placed it takes it back: it comes down once and goes back once", (how, money(2), money(3)))
    # the due ones, from several places at once
    fresh()
    for _ in range(3):
        price(3, 2, 5000)
    sql("UPDATE v3_bounties SET ends = UNIX_TIMESTAMP() - 5")
    together([lambda: php("echo bounty_sweep();") for _ in range(3)])
    check(money(2) == 25000 and num("SELECT COUNT(*) FROM v3_bounties WHERE status = 'expired'") == 3, "prices nobody collected go back once each", money(2))
    sql("UPDATE users SET bankmoney = 100 WHERE userid = 2")
    price(3, 2, 5000)
    sql("UPDATE v3_bounties SET ends = UNIX_TIMESTAMP() - 5 WHERE status = 'open'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_bounty_due'")
    p3.get("/gym.php")
    check(num("SELECT COUNT(*) FROM v3_bounties WHERE status = 'open'") == 0 and num("SELECT conf_value FROM settings WHERE conf_name = 'engine_bounty_due'") > time.time(), "and nobody has to visit the board for it")
    check(money(2) == 25000 and num("SELECT bankmoney FROM users WHERE userid = 2") == 5100, "whoever has a bank account finds it there, and not in a pocket that can be picked while they are away")
    sql("UPDATE users SET bankmoney = -1 WHERE userid = 2")
    # a small price, far down a long board
    fresh()
    who = num("SELECT MAX(userid) FROM users")
    sql("INSERT INTO users (username, userpass, level, money, crystals, laston, lastip, job, energy, will, maxwill, brave, maxbrave, maxenergy, hp, maxhp, location, hospital, jail, fedjail, user_level, gender, signedup, email, display_pic, duties, staffnotes, user_notepad, voted) VALUES "
        + ", ".join(f"('filler{n}', '', 1, 0, 0, 0, '', 0, 1, 1, 1, 1, 1, 1, 1, 1, 1, 0, 0, 0, 1, 'Male', 1, '', '', '', '', '', '')" for n in range(52)))
    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, ends) SELECT userid, 2, 90000, 1, UNIX_TIMESTAMP() + {DAY} FROM users WHERE userid > {who}")
    price(3, 2, 1000)
    check("on your own head" in p2.get("/bounties.php")[2], "somebody with a small price sees their own, however long the board is")
    sql(f"DELETE FROM users WHERE userid > {who}")


def prices(p1, p2, p3):
    print("A price with a reason")
    fresh()
    log(3, 2, 5000)
    log(3, 2, 3000, -2)
    log(3, 2, 2000, 700)
    log(3, 2, 15 * DAY, 9000)
    page = p1.get("/bounties.php")[2]
    check("Who has it coming" in page and "Beat you 3 times" in page and "took $700" in page, "the board knows who has been at you")
    page = p1.get("/bounties.php?target=3")[2]
    check("They put me in hospital twice." in page and "They took $700 out of my pocket." in page and "value='war'" not in page and "value='house'" not in page, "it offers what the records bear out, and nothing else")
    board(p1, "place", target="3", amount="2000", reason="war")
    r = sql("SELECT reason, purse_all, ROUND((ends - placed) / 86400) FROM v3_bounties")[0]
    check(r == ["", "100", "14"], "a reason that is not true is left off", r)
    sql("DELETE FROM v3_bounties")
    board(p1, "place", target="3", amount="2000", reason="beat")
    r = sql("SELECT reason, reason_n, ROUND((ends - placed) / 86400) FROM v3_bounties")[0]
    seen = p3.get("/bounties.php")[2]
    check(r == ["beat", "2", "30"] and "They put me in hospital twice." in seen and "player1" in seen and "They put me in hospital twice." in p3.get("/viewuser.php?u=3")[2], "a true one is on the poster and on their profile, with a name", r)
    sql("DELETE FROM v3_bounties")
    sql("DELETE FROM events")
    board(p1, "place", target="3", amount="2000", reason="beat", anonymous="1")
    for s, page in ((p2, "/bounties.php"), (p3, "/bounties.php"), (p3, "/viewuser.php?u=3")):
        body = s.get(page)[2]
        check("They know what they did." in body and "in hospital twice" not in body and "player1" not in body and "viewuser.php?u=2'" not in body, f"unnamed, it gives away neither who nor what: {page}")
    check("player1" not in (one("SELECT GROUP_CONCAT(evTEXT) FROM events WHERE evUSER = 3") or ""), "nor does what they are told")

    print("And an answer")
    b = num("SELECT id FROM v3_bounties")
    have = money(2)
    check(php(f"echo bounty_buy_off(2, {b}) === null ? 'done' : 'no';") == "no" and num("SELECT COUNT(*) FROM v3_bounties WHERE status = 'open'") == 1 and money(2) == have, "nobody else can have it taken down")
    board(p2, "off", id=b)
    check(money(3) == 9000 and money(2) == have + 2000 and one("SELECT status FROM v3_bounties") == "bought", "paying it off costs half of one with a reason; whoever placed it gets back what they put up and not a dollar more", (money(3), money(2)))
    board(p1, "place", target="3", amount="2000")
    check(num("SELECT COUNT(*) FROM v3_bounties WHERE status = 'open'") == 0, "and cannot put up another that week")

    fresh()
    b = price(3, 2, 10000)
    lose(p3, 4, 3)
    check((money(3), num("SELECT purse FROM v3_bounties"), num("SELECT seen_off FROM v3_bounties")) == (10100, 400, 1) and "earned you $100" in one("SELECT evTEXT FROM events WHERE evUSER = 3 ORDER BY evID DESC LIMIT 1"),
          "a hunter who comes and loses pays the hunted a fifth of their half of the fee", (money(3), one("SELECT purse FROM v3_bounties"), one("SELECT GROUP_CONCAT(evTEXT) FROM events WHERE evUSER = 3")))
    lose(p3, 4, 3)
    lose(p1, 2, 3)
    check(money(3) == 10100 and num("SELECT seen_off FROM v3_bounties") == 1, "the same hunter counts once, and whoever placed it not at all", money(3))
    check("One came and lost" in p1.get("/bounties.php")[2] and "1 of 5 seen off" in p2.get("/bounties.php")[2], "the board keeps the score")
    for change, what in (("UPDATE users SET level = 11 WHERE userid = 4", "somebody far weaker does not count"), ("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('m', 4, 1, UNIX_TIMESTAMP()), ('m', 3, 1, UNIX_TIMESTAMP())", "nor does your own second account")):
        sql("DELETE FROM v4_bounty_tries")
        sql(change)
        lose(p3, 4, 3)
        check(money(3) == 10100 and num("SELECT COUNT(*) FROM v4_bounty_tries") == 0, what)
        sql("UPDATE users SET level = 20 WHERE userid = 4")
    sql("DELETE FROM v4_marks")
    # with a dare
    up(3)
    up(4)
    sql("INSERT INTO v4_fair (userid, rest_from, rest_to) VALUES (3, UNIX_TIMESTAMP() - 1, UNIX_TIMESTAMP() + 5000) ON DUPLICATE KEY UPDATE rest_to = VALUES(rest_to)")
    board(p2, "dare")
    city = one("SELECT cityname FROM cities WHERE cityid = 1")
    page = p3.get("/bounties.php")[2]
    check("Come and get it" in page and f"In {city}" in page and why(p3, 3) == "open", "a dare puts their city on the board and gives up their rest", why(p3, 3))
    sql("UPDATE v3_bounties SET seen_off = 2, purse = 300")
    lose(p3, 4, 3)
    r = sql("SELECT status, purse, seen_off FROM v3_bounties")[0]
    check(r == ["outlived", "134", "3"] and money(3) == 10266 and money(2) == 20000 and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%outlived%'") == 1, "the third under a dare brings it down: the price goes back, and the city hears of it", (r, money(3), money(2)))
    check("saw off 3 hunters" in p1.get("/bounties.php")[2], "and the board says how it ended")
    # everything one price can ever pay the hunted is less than the fee
    fresh()
    b = price(3, 2, 10000)
    out = php(f"for ($i = 100; $i < 120; $i++) {{ bounty_seen_off(['userid' => $i, 'level' => 20, 'user_level' => 0], $u(3)); }} echo 'x';")
    check(out == "x" and money(3) == 10500 and money(2) == 20000 and num("SELECT seen_off FROM v3_bounties") == 5, "however many come, the hunted gets half the fee and no more", (out, money(3), money(2)))
    # old rows, from before there were reasons
    sql("INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status) VALUES (3, 2, 7000, 0, 5, 'open')")
    lose(p3, 4, 3)
    check(money(3) == 10500 and num("SELECT COUNT(*) FROM v3_bounties WHERE status = 'open'") == 1 and "No reason given." in p2.get("/bounties.php")[2], "a price from before this stands as it was")


def main():
    port = int(os.environ.get("MCC_TEST_PORT", "8931"))
    with Server(port) as srv:
        s = []
        for n in (1, 2, 3):
            x = Session(srv.base)
            x.login(f"player{n}", f"playerpass{n}")
            x.get("/index.php")
            s.append(x)
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        newcomers(s[0], s[1])
        rest(*s)
        again(s[0], s[1])
        at_once(srv, *s)
        prices(*s)
    print("\nEverything passed." if not failed else f"\n{failed} failed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
