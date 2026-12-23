#!/usr/bin/env python3
"""A gang war for the whole gang: who may be declared on and why not, asking a gang that is too young, telling everybody once, the last day,
what scores beside fights, whom you can hit now, a war from before, and the list of what is on tonight. End to end over HTTP.

    python3 tests/v4/up_war.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Lanterns and player2 is a member; player3 leads the Ninth Street.
Time is moved by moving the moments in the tables; nothing here depends on the hour or on luck.
"""
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = ("Critical Error", "Fatal error", "<b>Warning</b>", "<b>Notice</b>", "<b>Deprecated</b>", "QUERY ERROR", "Uncaught ", "Something broke")
A, B, WEAK, STRONG, YOUNG, RES = 1, 2, 3, 4, 5, 6
P1, P2, P3 = 2, 3, 4
DAY = 86400
ROOM = "/yourgang.php?action=warview"
STAFF = "/yourgang.php?action=staff&act2="
POOL = {}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def words(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html)).strip()


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return words(m.group(0)) if m else "(said nothing) " + words(body)[-200:]


def login(srv, who, n=0):
    if (who, n) not in POOL:
        s = POOL[who, n] = Session(srv.base)
        s.login(who, "adminpass1" if who == "admin" else who.replace("player", "playerpass"))
    return POOL[who, n]


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; while (ob_get_level()) ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def php_at_once(codes):
    out = [None] * len(codes)
    threads = [threading.Thread(target=lambda i=i, c=c: out.__setitem__(i, php(c))) for i, c in enumerate(codes)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def token(s, order):
    for form in re.findall(r"<form\b.*?</form>", s.get(ROOM)[2], re.S):
        a = re.search(r"action='([^']*)'", form)
        t = re.search(r"name='verf' value='([^']+)'", form)
        if a and t and a.group(1).replace("&amp;", "&") == order.lstrip("/"):
            return t.group(1)
    return "x"


def post(s, act, data, verf=None):
    code, _, body = s.get(STAFF + act, dict(data, verf=verf or token(s, STAFF + act)))
    if code != 200 or [b for b in BAD if b in body]:
        check(False, f"the page answers {act} {data}", (code, [b for b in BAD if b in body]))
    return body


def at_once(jobs):
    """[(login, address, data)], all let go at the same moment"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(s, a, d):
        gate.wait()
        out.append(s.get(a, d)[2])
    threads = [threading.Thread(target=go, args=j) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def clear():
    """no war, nothing said, nothing asked, everybody well"""
    for t in ("gangwars", "surrenders", "v4_wars", "v4_war_hits", "v4_war_news", "v4_war_asks", "events", "gangevents", "v4_chat", "v4_gang_left", "v4_dirt_truces", "v4_heat", "v3_bounties", "v4_rolls", "v4_pacts", "v4_sieges", "v4_siege_men", "v4_gang_ops", "v4_op_crew"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET hospital = 0, jail = 0, hp = maxhp, energy = maxenergy, brave = maxbrave, laston = UNIX_TIMESTAMP(), location = 1, new_events = 0 WHERE userid <= 4 OR userid >= 9000")
    sql("UPDATE gangs SET gangRESPECT = 1000, gangMONEY = 400000")
    due(4000000000)


def due(at=1):
    """the clock of the wars goes off on the next page anybody opens, or not"""
    sql(f"UPDATE settings SET conf_value = '{at}' WHERE conf_name = 'engine_war_due'")


GANGS = {A: ("Lanterns", P1), B: ("Ninth Street", P3), WEAK: ("Paper Hats", 9031), STRONG: ("Iron Yard", 9041), YOUNG: ("New Broom", 9051), RES: ("Test Clerks (residents)", 9061)}
FOLK = {A: [(9011, 18), (9012, 22)], B: [(9021, 20), (9022, 30), (9023, 44), (9024, 4), (9025, 21), (9026, 19)], WEAK: [(9031, 11)], STRONG: [(9041, 90), (9042, 90), (9043, 90)], YOUNG: [(9051, 40), (9052, 30)], RES: [(9061, 20), (9062, 15)]}


def reset():
    for t in ("gangs", "v4_resident_gangs", "v4_gang_house"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM users WHERE userid BETWEEN 9000 AND 9100")
    sql("UPDATE users SET gang = 0, money = 100000, energy = 1000, maxenergy = 1000, brave = 100, maxbrave = 100, hp = 100, maxhp = 100, level = 20, exp = 0, signedup = UNIX_TIMESTAMP() - 90 * 86400 WHERE userid <= 4")
    # addresses of their own, or the city takes them for one person
    sql("UPDATE users SET lastip = CONCAT('10.9.', userid, '.1'), lastip_login = CONCAT('10.9.', userid, '.1'), lastip_signup = CONCAT('10.9.', userid, '.1') WHERE userid <= 4")
    for gang, people in FOLK.items():
        for u, level in people:
            name = f"Man{u}" + (" (resident)" if gang == RES else "")
            sql(f"SET SESSION sql_mode = ''; INSERT INTO users (userid, username, login_name, level, user_level, gang, money, energy, maxenergy, brave, maxbrave, hp, maxhp, location, laston, email, display_pic, signedup, lastip, lastip_login, lastip_signup) VALUES "
                f"({u}, '{name}', 'test{u}', {level}, {0 if gang == RES else 1}, {gang}, 5000, 100, 100, 50, 50, 100, 100, 1, UNIX_TIMESTAMP(), 'test{u}@example.com', '', 1, '10.8.{u - 9000}.1', '10.8.{u - 9000}.1', '10.8.{u - 9000}.1')")
            sql(f"REPLACE INTO userstats (userid, strength, agility, guard, labour, IQ) VALUES ({u}, 10, 10, 10, 10, 10)")
    for gid, (name, boss) in GANGS.items():
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangPREF, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', '', 'Words', 1000, {boss}, 0, 20, 400000, 100, '')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, feud) VALUES ({RES}, 'eels', 1, 1, 2000000000)")
    sql(f"UPDATE users SET gang = {A} WHERE userid = {P2}")
    sql("UPDATE settings SET conf_value = '2000000000' WHERE conf_name IN ('engine_spies_due', 'engine_pacts_due', 'engine_house_due')")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    clear()


def founded(gang, days):
    sql(f"SET SESSION sql_mode = ''; REPLACE INTO v4_gang_house (gang, begun, founded, next) VALUES ({gang}, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() - {days} * 86400, 4000000000)")


def war():
    return num("SELECT COALESCE(MAX(id), 0) FROM v4_wars WHERE state = 'on'")


def told(kind, gang=None):
    """how many of each gang's players had an event with these words: {number of events: people}"""
    ids = "2, 3, 4, 9011, 9012, 9021, 9022, 9023, 9024, 9025, 9026" if gang is None else ", ".join(str(u) for u in {A: [2, 3, 9011, 9012], B: [4, 9021, 9022, 9023, 9024, 9025, 9026]}[gang])
    out = {}
    for r in sql(f"SELECT u.userid, COUNT(e.evID) FROM users u LEFT JOIN events e ON e.evUSER = u.userid AND e.evTEXT LIKE '%{kind}%' WHERE u.userid IN ({ids}) GROUP BY u.userid"):
        out[int(r[1])] = out.get(int(r[1]), 0) + 1
    return out


def fair(srv):
    print("Whom you may declare on")
    s = login(srv, "player1")
    founded(YOUNG, 3)
    body = s.get(ROOM)[2]
    start = words(body[body.index("id='declare'"):body.index("id='war-rules'")])
    pick = re.findall(r"<input type='radio' name='gang' value='(\d+)'", body)
    check("Your strength is 80" in start and "from 40 to 240" in start, "the range is stated before the button", start[:400])
    check(sorted(pick) == [str(B), str(RES)], "only those in range can be picked", pick)
    check(all(w in start for w in ("Paper Hats are too weak for you: 11, and you are 80", "Iron Yard are too strong for you: 270, and you are 80")), "the others are listed, with the reason", start)
    for g, why in ((WEAK, "too weak"), (STRONG, "too strong"), (YOUNG, "New Broom are new"), (A, "your own gang"), (777, "no such gang")):
        out = said(post(s, "declare", {"gang": g, "stake": 1000}))
        check(why in out and war() == 0 and num(f"SELECT gangMONEY FROM gangs WHERE gangID = {A}") == 400000, f"refused, and no stake taken: {why}", out)
    s.get(STAFF + "declare", {"gang": B, "stake": 0})
    check(war() == 0, "nor without the page's token")
    # a gang does not get smaller by sending somebody out of the room
    sql("UPDATE users SET level = 60, gang = 0 WHERE userid = 9012")
    sql(f"INSERT INTO v4_gang_left (userid, gang, at) VALUES (9012, {A}, UNIX_TIMESTAMP())")
    b = php(f"echo json_encode(array_intersect_key(war_bar({A}, {YOUNG}), ['mine' => 1, 'strength' => 1]));")
    check(b == '{"strength":70,"mine":118}', "somebody who left within the fortnight still counts for the gang that declares", b)
    sql(f"UPDATE users SET level = 22, gang = {A} WHERE userid = 9012")
    sql("DELETE FROM v4_gang_left")
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 15 * 86400 WHERE userid = 9042")
    check(php(f"$b = war_bars({A}); echo $b[{STRONG}]['strength'], ' ', $b[{RES}]['strength'];") == "180 35", "nobody counts who has not been seen for two weeks, and residents always do")
    sql(f"UPDATE users SET gang = 0 WHERE userid IN ({P2}, 9011, 9012)")
    out = php(f"foreach (war_bars({A}) as $b) echo $b['id'], $b['why'] === null ? '+' : '-', ' ';")
    check(f"{WEAK}+" in out and f"{STRONG}-" in out, "the smallest gangs can still fight each other", out)
    sql(f"UPDATE users SET gang = {A} WHERE userid IN ({P2}, 9011, 9012)")


def begun(srv):
    print("A war begins")
    clear()
    boss = login(srv, "player1")
    t = token(boss, STAFF + "declare")
    five = [login(srv, "player1", n) for n in range(5)]
    at_once([(s, STAFF + "declare", {"gang": B, "stake": 50000, "verf": token(s, STAFF + "declare")}) for s in five])
    w = war()
    check(t != "x" and num("SELECT COUNT(*) FROM v4_wars") == 1 and num(f"SELECT gangMONEY FROM gangs WHERE gangID = {A}") == 350000 and one(f"SELECT rules FROM v4_wars WHERE id = {w}") == "2", "five at once make one war, one stake, by today's rules")
    check(told("declared war on") == {1: 11}, "everybody in both gangs is told, and told once", told("declared war on"))
    check(num("SELECT COUNT(*) FROM v4_chat WHERE kind = 2 AND tags = 'war' AND room IN ('g1', 'g2')") == 2 and num("SELECT COUNT(*) FROM v4_war_news WHERE done = 0") == 0, "and each chat has a line, once")
    chat = login(srv, "player3").get("/chat.php?room=gang")[2]
    check("Lanterns have declared war on us." in chat and re.search(r"declared war on us\.[^<]*<a href='yourgang\.php\?action=warview'>The war room</a>", chat) is not None, "with a link to the war room", words(chat)[:300])
    check(num("SELECT new_events FROM users WHERE userid = 9022") == 1, "their bell rings for it")
    # three clocks and two pages at once say a waiting line once
    sql("DELETE FROM events")
    php(f"war_news({w}, {B}, 'begun', 'A test line for all of you.', 'A test line.');")
    due()
    php_at_once(["war_news_out();"] * 3 + ["war_tick();"] * 2)
    check(told("A test line", B) == {1: 7} and num("SELECT COUNT(*) FROM v4_chat WHERE text = 'A test line.'") == 1, "five at once say one line once", (told("A test line", B), one("SELECT COUNT(*) FROM v4_chat WHERE text = 'A test line.'")))
    return w


def room(srv, w):
    print("The war room")
    sql("UPDATE users SET hospital = 20 WHERE userid = 9021")
    sql("UPDATE users SET jail = 20 WHERE userid = 9022")
    sql("UPDATE users SET location = 2 WHERE userid = 9026")
    sql("UPDATE users SET gang = 2, level = 21 WHERE userid = 9025")
    sql("INSERT INTO v3_bounties (target, placer, amount, placed) VALUES (9025, 9031, 500, UNIX_TIMESTAMP())")
    s = login(srv, "player1")

    def lists():
        b = s.get(ROOM)[2]
        b = b[b.index("Whom you can hit now"):b.index("What each of you has done")]
        m = re.search(r"<ul class='yw-foes'>(.*?)</ul>", b, re.S)
        n = re.search(r"<ul class='yw-not'>(.*?)</ul>", b, re.S)
        return (m.group(1) if m else ""), {words(x).split(" level")[0]: words(x) for x in re.findall(r"<li>.*?</li>", n.group(1) if n else "", re.S)}, words(b)
    now, rest, text = lists()
    check(re.findall(r"attack\.php\?ID=(\d+)", now) == ["4"], "only somebody here, fit, and near your level can be hit now, with a button", re.findall(r"ID=(\d+)", now))
    city2 = php("echo city_name(2);")
    check("In hospital" in rest["Man9021"] and "In jail" in rest["Man9022"] and city2 in rest["Man9026"] and "Far above you" in rest["Man9023"] and "Far below you" in rest["Man9024"], "the others are there with the reason", rest)
    check(rest["Man9025"].endswith("Nobody will say where"), "somebody who is hidden is hidden, though they are in this very city", rest["Man9025"])
    sql("UPDATE users SET location = 2 WHERE userid = 9025")
    check(lists()[1]["Man9025"] == rest["Man9025"] and city2 not in lists()[1]["Man9025"], "and it says the same when they are not")
    sql("UPDATE users SET location = 1 WHERE userid = 9025")
    sql("DELETE FROM v3_bounties")
    check("ID=9025" in lists()[0], "once nobody is after them they are on the list again")
    sql(f"INSERT INTO v4_dirt_truces (a, b, until) VALUES (2, 9025, UNIX_TIMESTAMP() + 5000)")
    check("You have given your word" in lists()[1]["Man9025"], "a promise between the two of you counts")
    for _ in range(3):
        php(f"$db->transaction(fn () => gang_war_hit({A}, {B}, 2, 4, 1, 2));")
    check("Beaten 3 times today" in lists()[1]["player3"], "somebody beaten three times today is no use any more")
    sql("UPDATE users SET energy = 0 WHERE userid = 2")
    sql("DELETE FROM v4_dirt_truces")
    now, _, text = lists()
    check("A fight takes half your energy bar" in text and "attack.php" not in now and "Man9025" in now, "somebody too tired to fight is told so first, and gets no button", text[:200])
    sql("UPDATE users SET energy = maxenergy WHERE userid = 2")
    body = s.get(ROOM)[2]
    text = words(body)
    check("You lead by 6" in text and re.search(r"with 6 days 23 hours left", text) is not None, "how it stands, and how long is left", text[text.find("You lead"):][:120])
    done = words(body[body.index("What each of you has done"):body.index("Their best")])
    check("player1 3 wins, 3 without losing 6" in done and "Nothing yet from" in done and all(n in done for n in ("player2", "Man9011", "Man9012")), "what each member has scored, and who has not", done)
    mine = words(login(srv, "player2").get(ROOM)[2])
    check("Nothing yet from you" in mine and "Declare war Your" not in mine, "a member sees it too, and does not start wars")


def beside(srv, w):
    print("What scores beside fights")
    sql("DELETE FROM v4_war_hits")
    sql(f"UPDATE v4_wars SET a_score = 0, b_score = 0 WHERE id = {w}")
    score = lambda: tuple(int(x) for x in sql(f"SELECT a_score, b_score FROM v4_wars WHERE id = {w}")[0])
    side = lambda kind, won, lost, x, y: f"echo $db->transaction(fn () => gang_war_side('{kind}', {won}, {lost}, {x}, {y}, 1));"
    # a real block, taken on the page
    s = login(srv, "player1")
    s.get("/turf.php")
    b = num("SELECT MIN(id) FROM v4_blocks WHERE city = 1")
    sql(f"UPDATE v4_blocks SET userid = 4, since = UNIX_TIMESTAMP(), at = UNIX_TIMESTAMP(), orders = 'terms', good = 1000, safe_until = 0, raid_at = 0, mob_at = UNIX_TIMESTAMP() + 900000, inc = '', inc_at = UNIX_TIMESTAMP() + 900000, next_at = UNIX_TIMESTAMP() + 90000, tended = UNIX_TIMESTAMP() WHERE id = {b}")
    sql("DELETE FROM v4_leans")
    sql(f"INSERT INTO v4_leans (block, by_user, by_name, against, moves, dmg, opens, log, started, live) VALUES ({b}, 2, 'player1', 4, 1, 400, UNIX_TIMESTAMP() - 5, '[]', UNIX_TIMESTAMP() - 60, 1)")
    out = said(s.form("/turf.php", {"do": "lean", "move": "muscle", "block": str(b)}, token_from=f"/turf.php?block={b}")[0][2])
    check("is yours" in out and "4 points in the war" in out and score() == (4, 0), "a block taken from one of theirs scores four, and the page says so", (out, score()))
    check("player1 has taken a block from Ninth Street. 4 points in the war." in (one("SELECT text FROM v4_chat WHERE room = 'g1' ORDER BY id DESC LIMIT 1") or ""), "and the gang hears of it")
    # a real lorry, robbed on the road
    for i in range(1, 7):
        if num(f"SELECT COUNT(*) FROM cities WHERE cityid = {i}") == 0:
            sql(f"INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES ({i}, 'Town {i}', '', 1)")
    sql("UPDATE users SET money = 1000000 WHERE userid = 4")
    php(f"convoy_yard_open({B}, 0);")
    lorry, driver = one(f"SELECT id FROM v4_convoy_lorries WHERE gang = {B} ORDER BY slot LIMIT 1"), one(f"SELECT id FROM v4_convoy_drivers WHERE gang = {B} ORDER BY slot LIMIT 1")
    p3 = login(srv, "player3")
    form = {"do": "send", "yard": "gang", "from": 2, "to": 4, "good": "drink", "size": "full", "way": 0, "man": 0, "delay": 3600, "share": "gang", "stop": "brake", "look": "calm", "take": "keys", "lie": 1, "law": "papers", "strangers": "pass", "trouble": "careful", "ask": 1,
            "lorry[1]": lorry, "driver[1]": driver, "load[1]": "goods"}
    v = re.search(r"name='verf' value='([^']+)'", p3.get("/convoy.php?see=send&from=2&to=4&good=drink&yard=gang")[2])
    p3.get("/convoy.php", dict(form, verf=v.group(1) if v else "x"))
    r = num("SELECT COALESCE(MAX(id), 0) FROM v4_convoy_runs WHERE leader = 4")
    check(r > 0, "player3 has a lorry loading", r)
    front = words(login(srv, "player3").get("/yourgang.php")[2])
    check(re.search(r"Lorries on the night roads Loading until \d\d:\d\d\. You are in\. (\d shares? left|All shares are taken)", front) is not None, "the front page has it, with what is left", front[front.find("On tonight"):][:400])
    sql(f"UPDATE v4_convoy_runs SET listed = 1 WHERE id = {r}")          # a small gang's load is not always talked about
    rob = lambda pct: (f"echo json_encode([convoy_wait(2, '{r}', convoy_runs('`id` = ?', [{r}])[{r}]['plan']['way'][0], ['trick' => 'tree', 'post' => 'behind', 'cut' => 1, 'read' => 'low', 'end' => 'bag'], 'none'),"
                       f" convoy_locked('{r}', function (array &$r): ?string {{ $w = end($r['waits']); if (!$w) {{ return 'nobody waits'; }} convoy_hold($r, $w, time()); $r['fight'] = ['over' => 'away', 'bag' => {pct}] + $r['fight']; $w = $r['waits'][$w['id']]; convoy_parted($r, $w, time()); return null; }})]);")
    out = php(rob(40))
    check(out == "[null,null]" and score() == (8, 0) and one("SELECT CONCAT_WS(' ', kind, winner, loser, points) FROM v4_war_hits ORDER BY id DESC LIMIT 1") == "lorry 2 4 4", "a lorry of theirs robbed of four parts in ten scores four", (out, score()))
    theirs = login(srv, "player3").get(ROOM)[2]
    best = words(theirs[theirs.index("Their best"):theirs.index("Points from")])
    check("a block" in best and "a lorry" not in best and " 4" in best, "the other side is not told who had it: only the points", best)
    ours = words(s.get(ROOM)[2])
    check("a lorry, a block 8" in ours and "Lorries 4 0" in ours and "That is 2 lorries or blocks in a day" in ours, "the robber's own gang is, and is told that is all for today", ours[ours.find("What each"):][:500])
    # somebody who has fought for both of them
    sql(f"INSERT INTO v4_war_hits (war, at, side, winner, loser, city, points) VALUES ({w}, UNIX_TIMESTAMP(), 'b', 9012, 2, 1, 3), ({w}, UNIX_TIMESTAMP(), 'a', 9012, 4, 1, 2)")
    b = words(s.get(ROOM)[2])
    ours, best = b[b.index("What each"):b.index("Their best")], b[b.index("Their best"):b.index("Points from")]
    check("Man9012 1 win 2" in ours and "Man9012 1 win 3" in best, "somebody who changed sides has, on each, what they did for it", (ours, best))
    sql("DELETE FROM v4_war_hits WHERE winner = 9012")
    # caps
    check(php(side("block", A, B, 3, 9021)) == "0" and score() == (8, 0), "a third in a day scores nothing")
    check(php(side("lorry", B, A, 4, 2)) == "4" and score() == (8, 4), "the other gang has its own count")
    sql("UPDATE v4_war_hits SET at = at - 90000")
    check(php(side("block", A, B, 3, 4)) == "0", "the same loser scores once for each kind in a war, whoever does it")
    out = php_at_once([side("block", A, B, 3, 9021 + i) for i in range(4)])
    check(sorted(out) == ["0", "0", "4", "4"] and score() == (16, 4), "four at once: two count", (out, score()))
    sql("UPDATE v4_war_hits SET at = at - 90000")
    out = [php(side("lorry", A, B, 3, 9021 + i)) for i in range(3)]
    check(out == ["4", "0", "0"] and score() == (20, 4), "five in a war and never more", (out, score()))
    sql(f"DELETE FROM v4_war_hits WHERE side = 'b'")
    sql("UPDATE users SET lastip = '10.77.1.1', lastip_login = '10.77.1.1', lastip_signup = '10.77.1.1' WHERE userid IN (4, 9011)")
    check(php(side("lorry", B, A, 4, 9011)) == "0", "nothing between two accounts that look like one person's")
    check([php(side("lorry", x, y, 4, 2)) for x, y in ((B, B), (0, A), (B, 0), (B, WEAK))] == ["0"] * 4, "nor within a gang, without one, or where there is no war")
    # a war from before carries on by its own rules
    sql(f"UPDATE v4_wars SET rules = 1 WHERE id = {w}")
    check(php(side("lorry", B, A, 4, 3)) == "0", "in a war from before today's rules only fights and nights score")
    old = words(s.get(ROOM)[2])
    check("began under the old rules" in old and "of theirs would score" not in old, "and the room says so")
    sql(f"UPDATE v4_wars SET rules = 2 WHERE id = {w}")
    sql("DELETE FROM v4_convoy_runs")
    sql("DELETE FROM v4_convoy_crew")


def last_day(srv, w):
    print("The last day, and the end")
    sql("DELETE FROM events")
    sql("DELETE FROM v4_chat")
    sql("DELETE FROM v4_war_hits")
    sql(f"UPDATE v4_wars SET a_score = 5, b_score = 3, ends = UNIX_TIMESTAMP() + 200000 WHERE id = {w}")
    hit = lambda won, lost, x, y, n: php(f"$db->transaction(fn () => gang_war_hit({won}, {lost}, {x}, {y}, 1, {n}));")
    any_page = lambda n=0: login(srv, "admin", n).get("/index.php")
    hit(B, A, 4, 2, 3)
    any_page()
    check(num("SELECT COUNT(*) FROM events") == 0, "a change of lead before the last day is no news")
    sql(f"UPDATE v4_wars SET a_score = 5, b_score = 3, ends = UNIX_TIMESTAMP() + 80000 WHERE id = {w}")
    due()
    any_page()
    check(sql(f"SELECT bell, `lead` FROM v4_wars WHERE id = {w}") == [["1", "a"]] and num("SELECT COUNT(*) FROM v4_chat WHERE text LIKE 'The last day of the war with %'") == 2 and num("SELECT COUNT(*) FROM events") == 0, "the last day is rung in, in both chats and nobody's pocket")
    check(num("SELECT conf_value FROM settings WHERE conf_name = 'engine_war_due'") <= num(f"SELECT ends FROM v4_wars WHERE id = {w}"), "and the clock is set for the end")
    hit(B, A, 4, 2, 2)
    any_page()
    check(num("SELECT COUNT(*) FROM events") == 0, "level is not a lead")
    hit(B, A, 4, 3, 1)
    at_once([(login(srv, "admin", n), "/index.php", None) for n in range(4)])
    check(told("taken the lead") == {1: 11} and num("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%Ninth Street</a> have taken the lead in the war with your gang, 5 to 6%'") == 4, "when the lead changes everybody is told once, with the score their way round", told("taken the lead"))
    hit(A, B, 2, 4, 3)
    any_page()
    check(told("taken the lead") == {1: 11} and one(f"SELECT `lead` FROM v4_wars WHERE id = {w}") == "b", "changing back within the half hour waits")
    sql(f"UPDATE v4_wars SET lead_at = lead_at - 2000 WHERE id = {w}")
    due()
    any_page()
    check(told("taken the lead") == {2: 11} and one(f"SELECT `lead` FROM v4_wars WHERE id = {w}") == "a", "and is told by the clock if it still holds", told("taken the lead"))
    # the end, by whoever's page comes first
    money = num("SELECT SUM(gangMONEY) FROM gangs") + 50000
    sql(f"UPDATE v4_wars SET ends = UNIX_TIMESTAMP() - 1 WHERE id = {w}")
    due()
    at_once([(login(srv, "admin", n), "/index.php", None) for n in range(4)] + [(login(srv, "player1", 1), ROOM, None), (login(srv, "player3"), "/gangwars.php", None)])
    any_page()
    check(one(f"SELECT state FROM v4_wars WHERE id = {w}") == "a" and num("SELECT SUM(gangMONEY) FROM gangs") == money, "a war ends by itself, on anybody's page, and pays once")
    check(told("has won the war with", A) == {1: 4} and told("has lost the war with", B) == {1: 7}, "everybody is told how it ended, once", (told("won the war", A), told("lost the war", B)))
    e = one(f"SELECT evTEXT FROM events WHERE evUSER = 3 AND evTEXT LIKE '%has won%'")
    check("8 to 6" in e and "$50,000 is in the vault" in e and "Nobody did more for it than player1: 3 points." in e, "with the score, the pot and who did most", e)


def again(srv):
    print("Not again so soon")
    s, t = login(srv, "player1"), login(srv, "player3")
    check("truce" in said(post(s, "declare", {"gang": B, "stake": 0}, "x" if token(s, STAFF + "declare") == "x" else None)), "a truce holds both for two days")
    sql("UPDATE v4_wars SET ended = ended - 3 * 86400")
    out = said(post(s, "declare", {"gang": B, "stake": 0}))
    check("You declared the last war on Ninth Street" in out and war() == 0, "whoever declared it waits a fortnight before the next on the same gang", out)
    post(t, "declare", {"gang": A, "stake": 0})
    check(war() > 0, "the other side can answer sooner")
    php(f"gang_war_call_off({war()});")
    clear()
    sql(f"INSERT INTO v4_wars (id, a, b, a_name, b_name, started, ends, state, how, ended) VALUES (900, {A}, {B}, 'x', 'y', 1, 2, 'a', 'time', UNIX_TIMESTAMP() - 15 * 86400)")
    check(php(f"var_export(war_bar({A}, {B})['why']);") == "NULL", "after two weeks they can")
    # an ally who is called keeps their word
    out = php(f"$r = gang_declare({A}, 2, {STRONG}, 0); $q = gang_declare({A}, 2, {STRONG}, 0, true); echo (int)$r['ok'], (int)$q['ok'];")
    check(out == "01", "an ally who is called may come, whatever the range", out)


def asked(srv):
    print("A war by agreement")
    clear()
    s = login(srv, "player1")
    sql(f"UPDATE gangs SET gangPRESIDENT = 4 WHERE gangID = {YOUNG}")
    sql(f"UPDATE users SET gang = {YOUNG} WHERE userid = 4")
    code = token(s, STAFF + "war_ask")
    five = [login(srv, "player1", n) for n in range(4)]
    at_once([(x, STAFF + "war_ask", {"gang": YOUNG, "verf": token(x, STAFF + "war_ask")}) for x in five])
    q = num("SELECT MAX(id) FROM v4_war_asks")
    check(code != "x" and num("SELECT COUNT(*) FROM v4_war_asks") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 4 AND evTEXT LIKE '%ask your gang for a war%'") == 1, "a young gang can be asked: four at once ask once")
    check(war() == 0 and "no need to ask" in said(post(s, "war_ask", {"gang": B})) and "need to ask" not in said(post(s, "war_ask", {"gang": 777})), "nobody else is")
    check("Asked" in words(s.get(ROOM)[2]), "and the list says so")
    t = login(srv, "player3")
    body = t.get(ROOM)[2]
    check("Lanterns ask for a war" in words(body) and "Their strength is 80, and yours is 90. Nothing would be staked on it" in words(body), "they see it in their war room")
    logins = [login(srv, "player3", n) for n in range(4)]
    at_once([(x, STAFF + "war_answer", {"ask": q, "what": "yes", "verf": token(x, STAFF + "war_answer")}) for x in logins])
    w = war()
    check(num("SELECT COUNT(*) FROM v4_wars") == 1 and sql(f"SELECT a, b, stake, rules FROM v4_wars WHERE id = {w}") == [[str(A), str(YOUNG), "0", "2"]], "four yeses at once begin one war, with nothing on it", sql("SELECT * FROM v4_wars"))
    check(num("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%have agreed on a war%'") == 7, "and everybody is told", one("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%have agreed on a war%'"))
    clear()
    php(f"war_ask({A}, 2, {YOUNG});")
    post(t, "war_answer", {"ask": num("SELECT MAX(id) FROM v4_war_asks"), "what": "no"})
    out = php(f"echo war_ask({A}, 2, {YOUNG})['why'];")
    check(war() == 0 and "said no" in out, "a no is a no, for a week", out)
    sql("DELETE FROM v4_war_asks")
    # a treaty signed since they asked: a yes would have cost whoever asked their bond
    php(f"war_ask({A}, 2, {YOUNG});")
    q = num("SELECT MAX(id) FROM v4_war_asks")
    sql(f"SET SESSION sql_mode = ''; INSERT INTO v4_pacts (a, b, a_name, b_name, state, terms, length, bond, held_a, held_b, signed, ends, respect_a, respect_b) VALUES ({A}, {YOUNG}, 'Lanterns', 'New Broom', 'on', '{{\"war\":1}}', 14, 40000, 40000, 40000, UNIX_TIMESTAMP(), 4000000000, 1000, 1000)")
    out = said(post(t, "war_answer", {"ask": q, "what": "yes"}))
    check("There is a treaty between you" in out and war() == 0 and one("SELECT state FROM v4_pacts") == "on" and num(f"SELECT gangMONEY FROM gangs WHERE gangID = {YOUNG}") == 400000, "an old question cannot be used to break a new treaty for them", out)
    sql("DELETE FROM v4_war_asks")
    check("treaty between you" in php(f"echo war_ask({A}, 2, {YOUNG})['why'];"), "nor is a gang asked that there is a treaty with")
    sql(f"UPDATE v4_pacts SET b = {B}")
    b = words(s.get(ROOM)[2])
    check("Ninth Street Strength" in b and "You have a treaty with them: this breaks it, and costs your bond" in b, "the list says what declaring on an ally costs")
    sql("DELETE FROM v4_pacts")
    php(f"war_ask({A}, 2, {YOUNG});")
    q = num("SELECT MAX(id) FROM v4_war_asks")
    sql("UPDATE v4_war_asks SET until = UNIX_TIMESTAMP() - 1")
    due()
    s.get("/index.php")
    check(one("SELECT state FROM v4_war_asks") == "gone" and php(f"echo (int)war_answer({YOUNG}, 4, {q}, true)['ok'];") == "0" and war() == 0, "one that nobody answers lapses")
    sql(f"UPDATE gangs SET gangPRESIDENT = 9051 WHERE gangID = {YOUNG}")
    sql(f"UPDATE users SET gang = {B} WHERE userid = 4")


def broken(srv):
    print("A gang that breaks, and residents")
    clear()
    php(f"gang_declare({A}, 2, {B}, 0);")
    sql("DELETE FROM events")
    php(f"$db->transaction(function () use ($db) {{ $p = gang_close_people({B}); gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $p); $g = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [{A}, {B}]); gang_close($g[{B}]); }});")
    due()
    login(srv, "admin").get("/index.php")
    check(told("Your gang has been broken in the war with", B) == {1: 7} and told("Your gang wins the war", A) == {1: 4}, "somebody whose gang is no more is told all the same", (told("broken", B), told("wins the war", A)))
    reset()
    founded(YOUNG, 0)
    founded(A, 0)
    out = php("for ($i = 0; $i < 12; $i++) { resident_gang_feud(%d, 9061); } foreach ($db->all('SELECT `b` FROM `v4_wars`') as $w) { echo $w['b'], ' '; }" % RES)
    check(set(out.split()) <= {str(B)}, "residents start only where it is fair, and leave a new gang alone", out)


def tonight(srv):
    print("On tonight")
    clear()
    s = login(srv, "player1")
    front = s.get("/yourgang.php")[2]
    check("On tonight" in front and "Nothing yet." in words(front[front.index("On tonight"):]), "a quiet night says what could be started")
    php(f"gang_declare({A}, 2, {B}, 0);")
    sql(f"INSERT INTO v4_sieges (precinct, city, a, b, a_name, b_name, called, starts, state, next_at, seed, a_plan, b_plan, night) VALUES (11, 1, {A}, {B}, 'Lanterns', 'Ninth Street', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 30000, 'called', UNIX_TIMESTAMP() + 30000, 5, '', '', '')")
    n = num("SELECT MAX(id) FROM v4_sieges")
    sql(f"SET SESSION sql_mode = ''; INSERT INTO v4_siege_men (siege, userid, side, level, name) VALUES ({n}, 3, 'a', 20, 'player2')")
    plan = php("echo array_key_first(MCC_SYN_PLANS);")
    seats = int(php("echo count(syn_plan(array_key_first(MCC_SYN_PLANS))['crew']);"))
    php(f"$db->insert('v4_gang_ops', ['gang' => {A}, 'plan' => '{plan}', 'name' => 'The Test Job', 'state' => 'crew', 'live' => 1, 'at' => time() + 5000, 'began' => time()]);")
    text = words(s.get("/yourgang.php")[2])
    text = text[text.index("On tonight"):][:900]
    check(all(x in text for x in ("War with Ninth Street", "Level at 0", "Whom to hit", "A night against Ninth Street", "14 places left Stand with them", "Organised crime: The Test Job", f"{seats} places left.", "Take a place")), "the war, the night and the operation are on one list, with places and a button", text)
    mine = words(login(srv, "player2").get("/yourgang.php")[2])
    check("You are standing. 14 places left The plan" in mine, "somebody who is in it already is told so")
    sql(f"UPDATE v4_sieges SET state = 'on', starts = UNIX_TIMESTAMP() - 60, next_at = 4000000000 WHERE id = {n}")
    late = words(s.get("/yourgang.php")[2])
    check("It is being fought now. 1 of yours is there Go there" in late and "14 places left" not in late, "once it has begun it offers no places", late[late.index("On tonight"):][:500])
    sql(f"UPDATE v4_sieges SET state = 'called', starts = UNIX_TIMESTAMP() + 30000, next_at = UNIX_TIMESTAMP() + 30000 WHERE id = {n}")
    body = s.get("/yourgang.php")[2]
    check("The next operation" not in body and "<h4>War</h4>" not in body, "and nothing on it is said twice")


def pages(srv):
    print("The pages")
    most, big = 0, 0
    # as much as there can be: four wars, somebody scored who is in neither gang any more, wars before
    for g in (WEAK, STRONG, RES):
        php(f"gang_declare({A}, 2, {g}, 0, true);")
    for w in sql("SELECT id FROM v4_wars WHERE state = 'on'"):
        sql(f"INSERT INTO v4_war_hits (war, at, side, winner, loser, city, points) VALUES ({w[0]}, UNIX_TIMESTAMP(), 'a', 1, 4, 1, 3)")
    for who in ("player1", "player2", "player3"):
        for page in ("/yourgang.php", ROOM, "/gangwars.php"):
            for _ in range(3):                         # a load may also have done the city's timed work
                code, head, body = login(srv, who).get(page)
                q = re.search(r"(\d+) quer", body)
                q = int(q.group(1)) if q else -1
                if 0 <= q <= 24:
                    break
            most = max(most, q)
            if code != 200 or q < 0 or q > 24 or [b for b in BAD if b in body]:
                check(False, f"{page} opens for {who} in 24 queries or fewer", (code, q, [b for b in BAD if b in body]))
    check(True, f"the pages open ({most} queries at most)")


def main():
    reset()
    with Server(int(os.environ.get("MCC_TEST_PORT", "8000"))) as srv:
        for who in ("player1", "player2", "player3", "admin"):
            login(srv, who)
        fair(srv)
        w = begun(srv)
        room(srv, w)
        beside(srv, w)
        last_day(srv, w)
        again(srv)
        asked(srv)
        broken(srv)
        tonight(srv)
        pages(srv)
    print(f"\n{failed} failed" if failed else "\nall passed")
    sys.exit(1 if failed else 0)


main()
