#!/usr/bin/env python3
"""Called card games: nobody pays before they sit, one entry and one chair each however many press, the pot is the players' own money, and it goes out once.
Dice: a regular plays for nothing and knows only what it should, a friend is asked by name, the same again meets in the middle, and money between two players has a limit."""
import json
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
CALL, WALL, DICE = "/cardroom.php?t=call", "/cardroom.php?t=wall", "/backroom.php?t=dice"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def tone(page):
    m = re.search(r"data-outcome='(\w+)'", page)
    return m.group(1) if m else ""


def said(page):
    m = re.search(r"data-outcome='.*?</(?:section|div|article)>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0) if m else page[:300]))


def token(s, path):
    page = s.get(path)[2]
    return (re.search(r"name='verf' value='([^']+)'", page) or re.search(r"data-verf='([^']+)'", page)).group(1)      # the second when there is no form to press just now


def act(s, path, **post):
    return s.get(path, dict(post, verf=token(s, path)))[2]


def together(jobs):
    ready = [(s, p, dict(post, verf=token(s, p))) for s, p, post in jobs]
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p, post):
        gate.wait()
        out[i] = s.get(p, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """run a line of PHP inside the game, as the minute's upkeep would"""
    r = subprocess.run(["php", "-r", "global $db; $MCC_BOOT = 'public'; $_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => 'localhost']; $_SERVER['PHP_SELF'] = '/test.php'; require 'engine/boot.php'; " + code],
                       cwd=ROOT, capture_output=True, text=True)
    return r.stdout + r.stderr


def table(tid):
    r = sql(f"SELECT status, step, due, HEX(state), HEX(secret), room FROM v4_tables WHERE id = {tid}")[0]
    return {"status": r[0], "step": int(r[1]), "due": int(r[2]), "s": json.loads(bytes.fromhex(r[3])), "x": json.loads(bytes.fromhex(r[4]) or "[]"), "room": r[5]}


def put(tid, t):
    sql(f"UPDATE v4_tables SET state = 0x{json.dumps(t['s']).encode().hex()}, secret = 0x{json.dumps(t['x']).encode().hex()} WHERE id = {tid}")


def chair(t, uid):
    return next((n for n, p in enumerate(t["s"]["seats"]) if p and p["k"] == "u" and p["id"] == uid), -1)


def live(s, tid, step=0, post=None):
    return s.get(f"/cardroom_live.php?table={tid}&step={step}", post)


def hurry(tid):
    """let whatever is due next happen now"""
    sql(f"UPDATE v4_tables SET due = ROUND(UNIX_TIMESTAMP(NOW(3)) * 1000) - 5 WHERE id = {tid} AND due > 0")


def fresh():
    for t in ("tables", "table_chairs", "table_regulars", "table_ties", "table_people", "table_flow", "table_famous", "table_hands", "table_hand_of", "table_entries", "table_cups", "table_markers", "table_calls", "table_guests",
              "backroom_days", "backroom_players", "backroom_duels", "marks"):
        sql(f"DELETE FROM v4_{t}")
    sql("DELETE FROM events")
    sql("DELETE FROM blacklist")
    sql("UPDATE users SET money = 100000, level = 20, jail = 0, hospital = 0, exp = 0, gang = 0, lastip = '127.0.0.1', lastip_login = '127.0.0.1'")


def robot_():
    """a computer player to try to ask"""
    if num("SELECT COUNT(*) FROM users WHERE user_level = 0") == 0:
        php("$db->insert('users', ['username' => 'Tin Man', 'login_name' => 'tinman', 'level' => 9, 'money' => 5000, 'user_level' => 0, 'userpass' => 'x', 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);")
    return num("SELECT userid FROM users WHERE user_level = 0 ORDER BY userid LIMIT 1")


def purses():
    """how far the regulars' purses are, together, from what they were before anybody played"""
    return php("$rows = $db->all('SELECT * FROM `v4_table_regulars`'); $db->exec('DELETE FROM `v4_table_regulars`'); $full = regulars_state(array_map('intval', array_column($rows, 'id')), time()); $off = 0; foreach ($rows as $r) { $off += abs((int)$r['purse'] - $full[(int)$r['id']]['purse']); $db->insert('v4_table_regulars', $r); } echo $off;")


def events(uid, like):
    return num(f"SELECT COUNT(*) FROM events WHERE evUSER = {uid} AND evTEXT LIKE '%{like}%'")


def staked():
    return num("SELECT COALESCE(SUM(staked), 0) FROM v4_backroom_days")


def hour():
    return (int(time.time()) // 3600 + 3) * 3600


def game():
    return dict(zip(("id", "host", "state", "table", "people", "pot", "winner", "won"), [int(x) if x.lstrip("-").isdigit() else x for x in sql("SELECT id, host, state, table_id, people, pot, winner, won FROM v4_table_calls ORDER BY id DESC LIMIT 1")[0]]))


def said_yes(gid):
    return num(f"SELECT COUNT(*) FROM v4_table_guests WHERE game = {gid} AND state = 'yes'")


def tick():
    return php("tables_call_tick();")


def door(minutes=10):
    """bring the hour near, and let the minute's upkeep see it"""
    sql(f"UPDATE v4_table_calls SET starts = UNIX_TIMESTAMP() + {minutes * 60} WHERE state = 'open'")
    return tick()


def deal(g):
    """let the hour come"""
    hurry(g["table"])
    php(f"tables_with({g['table']}, function (array &$t) {{ tables_catch_up($t, tables_ms()); }});")


def calling(s, many, s2, s3):
    fresh()
    good = {"do": "call", "starts": hour(), "fee": 500, "list": "asked", "names": "player2"}
    s.get(CALL, good)
    check(num("SELECT COUNT(*) FROM v4_table_calls") == 0, "no token, no game called")
    robot = robot_()
    check(robot > 0, "there is a computer player to try")
    for what, bad in (("an entry that is not on the list", {"fee": 501}), ("an hour gone by", {"starts": int(time.time()) - 60}), ("an hour next week", {"starts": int(time.time()) + 7 * 86400}), ("nobody asked", {"names": ""}),
                      ("a name nobody has", {"names": "player2, no such soul"}), ("a computer player", {"names": str(robot)}), ("a gang from somebody who has none", {"list": "gang"}), ("a made-up list", {"list": "zz"})):
        page = act(s, CALL, **dict(good, **bad))
        check(num("SELECT COUNT(*) FROM v4_table_calls") == 0 and "Nothing doing" in page, f"refused: {what}", said(page))
    sql("UPDATE users SET level = 4 WHERE userid = 2")
    act(s, CALL, **good)
    check(num("SELECT COUNT(*) FROM v4_table_calls") == 0, "the entry is held to $100 a level")
    sql("UPDATE users SET level = 20 WHERE userid = 2")
    page = act(s, CALL, **dict(good, names="no such <b>soul</b>"))
    check("<b>soul" not in page and "&lt;b&gt;soul" in page, "what was typed comes back as text")

    out = together([(x, CALL, dict(good, names="player2, 3, player2")) for x in many])
    g = game()
    check(num("SELECT COUNT(*) FROM v4_table_calls") == 1 and sum("The word is out" in x[2] for x in out) == 1, "five logins calling at once call one game")
    check(sql(f"SELECT userid, state, paid FROM v4_table_guests WHERE game = {g['id']} ORDER BY userid") == [["2", "yes", "0"], ["3", "asked", "0"]], "the caller is coming, the friend is asked once however often they are named")
    check(events(3, "asks you to a card game") == 1 and money() == 100000 and staked() == 0, "they are told once, and nobody has paid anything")
    act(s, CALL, **dict(good, starts=hour() + 3600))
    check(num("SELECT COUNT(*) FROM v4_table_calls") == 1, "one game at a time")

    check("player1&#39;s game" in s2.get(CALL)[2] and "player1&#39;s game" not in s3.get(CALL)[2], "somebody who was not asked does not see it")
    act(s3, CALL, do="yes", game=g["id"])
    check(said_yes(g["id"]) == 1, "nor can they say yes to it")
    together([(s2, CALL, {"do": "yes", "game": g["id"]}) for _ in range(3)])
    act(s2, CALL, do="no", game=g["id"])
    act(s2, CALL, do="yes", game=g["id"])
    check(said_yes(g["id"]) == 2 and events(2, "is coming to") == 1 and money(3) == 100000, "yes, no and yes again: the caller hears it once, and it costs nothing")
    act(s2, CALL, **dict(good, names="player3"))
    check(num("SELECT COUNT(*) FROM v4_table_calls") == 1, "whoever has said yes to one that day does not call another")
    act(s, CALL, do="no", game=g["id"])
    act(s2, CALL, do="off", game=g["id"])
    check(said_yes(g["id"]) == 2 and game()["state"] == "open", "only the caller calls it off")
    act(s, CALL, do="off", game=g["id"])
    check(game()["state"] == "off" and events(3, "called off") == 1, "called off, and those who were coming are told")
    act(s, CALL, **good)
    act(s, CALL, do="off", game=game()["id"])
    act(s, CALL, **good)
    check(num("SELECT COUNT(*) FROM v4_table_calls") == 2, "two a day and no more, so nobody is pestered")

    fresh()
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (3, 2, '')")
    act(s, CALL, **dict(good, names="player2, player3"))
    check(events(3, "card game") == 0 and events(4, "card game") == 1 and num("SELECT COUNT(*) FROM v4_table_guests WHERE userid = 3") == 1, "whoever ignores the caller hears nothing of it, and the caller only sees no answer")
    fresh()
    gang = num("SELECT COALESCE(MAX(gangID), 0) FROM gangs") + 1
    sql(f"UPDATE users SET gang = {gang} WHERE userid IN (2, 3)")
    act(s, CALL, **dict(good, list="gang", names=""))
    check("player1&#39;s game" in s2.get(CALL)[2] and "player1&#39;s game" not in s3.get(CALL)[2] and "Card Game" in s2.get("/index.php")[2], "a gang's game is seen by the gang, on the menu too, and by nobody else")


def last_chair(s, s2, s3):
    fresh()
    act(s, CALL, do="call", starts=hour(), fee=100, list="open")
    g = game()
    for i in range(1, 5):
        sql(f"INSERT INTO v4_table_guests (game, userid, state) VALUES ({g['id']}, {900000 + i}, 'yes')")
    together([(s2, CALL, {"do": "yes", "game": g["id"]}), (s3, CALL, {"do": "yes", "game": g["id"]})])
    check(said_yes(g["id"]) == 6, "two reaching for the last chair at once: one has it", said_yes(g["id"]))


def played(s, many, s2, s3):
    fresh()
    act(s, CALL, do="call", starts=hour(), fee=500, list="open", names="player2")
    g = game()
    act(s2, CALL, do="yes", game=g["id"])
    act(s, CALL, do="chair", game=g["id"])
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_tables") == 0, "nobody sits before the door opens")
    sql("UPDATE v4_table_calls SET starts = UNIX_TIMESTAMP() + 600")
    ts = [threading.Thread(target=tick) for _ in range(4)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    g = game()
    check(num("SELECT COUNT(*) FROM v4_tables") == 1 and g["state"] == "door" and events(2, "door is open") == 1 and events(3, "door is open") == 1, "the door opens once, and those who are coming are told once", g)
    page = s2.get("/index.php")[2]
    check("player1&rsquo;s Card Game" in page and "sit down" in page, "it is on the menu when it is time to sit")

    # five of six chairs kept: a stranger waits until two minutes before
    for i in range(1, 5):
        sql(f"INSERT INTO v4_table_guests (game, userid, state) VALUES ({g['id']}, {900000 + i}, 'yes')")
    act(s3, CALL, do="chair", game=g["id"])
    check(money(4) == 100000, "chairs are kept for those who said yes")
    sql("DELETE FROM v4_table_guests WHERE userid > 900000")

    out = together([(x, CALL, {"do": "chair", "game": g["id"]}) for x in many])
    t = table(g["table"])
    check(money() == 99500 and staked() == 500 and num("SELECT COUNT(*) FROM v4_table_chairs") == 1 and sum(1 for p in t["s"]["seats"] if p) == 1, "five logins sitting down at once pay once and get one chair", (money(), [said(o[2]) for o in out]))
    path = f"/cardroom.php?table={g['table']}"
    act(s, path, do="deal")
    check(table(g["table"])["due"] == t["due"], "nothing is dealt to one player")
    together([(x, path, {"do": "leave"}) for x in many])
    check(money() == 100000 and table(g["table"])["status"] == "wait" and num("SELECT tries FROM v4_table_entries WHERE userid = 2") == 0, "getting up before the deal gives the entry back, once, and the table still stands")
    act(s, CALL, do="chair", game=g["id"])
    check(money() == 99500, "and they may sit down again")

    sql("UPDATE users SET lastip_login = '10.9.8.7' WHERE userid IN (2, 4)")
    act(s3, CALL, do="chair", game=g["id"])
    check(money(4) == 100000, "two accounts from one address do not sit down together")
    sql("UPDATE users SET lastip_login = '127.0.0.1'")
    sql("INSERT INTO v4_table_flow (day, a, b, amount, hands, odd) VALUES ((SELECT day FROM v4_backroom_players WHERE userid = 2), 2, 4, 999999, 1, 0)")
    act(s3, CALL, do="chair", game=g["id"])
    check(money(4) == 100000, "nor two between whom enough has gone today")
    sql("DELETE FROM v4_table_flow")
    act(s3, CALL, do="chair", game=g["id"])
    act(s, path, do="deal")
    check(money(4) == 99500 and table(g["table"])["status"] == "wait", "the caller cannot deal while somebody who said yes is still on the way")
    act(s2, CALL, do="chair", game=g["id"])
    act(s2, path, do="deal")
    check(table(g["table"])["due"] > int(time.time() * 1000) + 60000, "only the caller deals early")
    act(s, path, do="deal")
    deal(g)
    t, g = table(g["table"]), game()
    seats = [p for p in t["s"]["seats"] if p]
    check(g["state"] == "on" and g["people"] == 3 and g["pot"] == 1425 and t["s"]["cup"]["pay"] == [927, 498], "three at $500, less five percent: 65 and 35 of $1,425", (g, t["s"]["cup"]))
    check(len(seats) == 6 and sum(p["k"] == "r" for p in seats) == 3 and purses() == "0", "regulars fill the other three chairs, and put nothing in")
    act(s3, CALL, do="chair", game=g["id"])
    page = s.get(path)[2]
    check("player1&#039;s game" in page or "player1&#39;s game" in page, "the table has the game's name on it")

    # player3 is out, then player2; the regulars still have chips, and that does not matter
    for uid in (4, 3):
        t = table(g["table"])
        n = chair(t, uid)
        reg = next(i for i, p in enumerate(t["s"]["seats"]) if p and p["k"] == "r")
        t["s"]["seats"][reg]["chips"] += t["s"]["seats"][n]["chips"]
        t["s"]["seats"][n]["chips"] = 0
        t["s"].update(next="deal", turn=-1)
        put(g["table"], t)
        hurry(g["table"])
        step = table(g["table"])["step"]
        ts = [threading.Thread(target=live, args=(x, g["table"], step)) for x in many]
        [x.start() for x in ts]
        [x.join() for x in ts]
    g = game()
    check(g["state"] == "done" and g["winner"] == 2 and g["won"] == 927 and table(g["table"])["status"] == "closed", "the last player in has won, whichever regulars are left", g)
    check((money(2), money(3), money(4)) == (100427, 99998, 99500), "the pot goes out once, for five browsers at once", (money(2), money(3), money(4)))
    check(money(2) + money(3) + money(4) == 300000 - 75, "and all three together are poorer by the house's five percent, no more and no less")
    flow = sql("SELECT a, b, amount FROM v4_table_flow ORDER BY a")
    check(flow == [["3", "2", "1"], ["4", "2", "426"]] or flow == [["3", "2", "1"], ["4", "2", "425"]] or flow == [["3", "2", "1"], ["4", "2", "427"]], "who lost what to whom is written down for the limits and for staff", flow)
    check(num("SELECT called FROM v4_table_people WHERE userid = 2") == 1 and events(3, "player1") >= 1 and events(4, " won ") == 1 and events(2, " won ") == 0, "it is on the winner's name, and the others are told")
    check("player1</a>" in s3.get(WALL)[2] and "won their own game" in s3.get(WALL)[2], "and on the wall")
    act(s2, CALL, do="call", starts=int(sql("SELECT starts FROM v4_table_calls")[0][0]) + 900, fee=100, list="open")
    one_day = num("SELECT COUNT(*) FROM v4_table_calls") == 1
    crossed = one("SELECT DATE(FROM_UNIXTIME(starts)) <> DATE(FROM_UNIXTIME(starts + 900)) FROM v4_table_calls LIMIT 1") == "1"
    check(one_day or crossed, "one called game a day, played")


def alone(s, s2):
    fresh()
    act(s, CALL, do="call", starts=hour(), fee=1000, list="asked", names="player2")
    act(s2, CALL, do="yes", game=game()["id"])
    door()
    g = game()
    act(s, CALL, do="chair", game=g["id"])
    check(money() == 99000, "sat down for $1,000")
    deal(g)
    t = table(g["table"])
    check(money() == 100000 and money(3) == 100000 and t["s"]["cup"]["solo"] == 1 and num("SELECT SUM(tries) FROM v4_table_entries") == 0, "nobody else came: the entry goes back, the one who stayed away has paid nothing, and it was not their game for the day")
    for n, p in enumerate(t["s"]["seats"]):
        if p and p["k"] == "r":
            p["chips"] = 0
    t["s"].update(next="deal", turn=-1)
    put(g["table"], t)
    hurry(g["table"])
    live(s, g["table"])
    g = game()
    check(g["state"] == "done" and g["winner"] == 0 and money() == 100000 and num("SELECT COALESCE(SUM(called), 0) FROM v4_table_people") == 0 and num("SELECT COUNT(*) FROM v4_table_chairs") == 0, "beating the regulars alone wins nothing", (g, money()))

    fresh()
    act(s, CALL, do="call", starts=hour(), fee=500, list="open")
    door()
    g = game()
    deal(g)
    check(game()["state"] == "off" and events(2, "Nobody came") == 1 and table(g["table"])["status"] == "closed", "nobody at all: no game, and the caller is told")
    fresh()
    act(s, CALL, do="call", starts=hour(), fee=500, list="open")
    sql("UPDATE v4_table_calls SET starts = UNIX_TIMESTAMP() - 3600")
    tick()
    check(game()["state"] == "off" and num("SELECT COUNT(*) FROM v4_tables") == 0, "if the upkeep was asleep at the hour, there is no game")


def right_through(s, s2):
    """a called game played to the end by its own rules, with both players sent out of the room"""
    fresh()
    act(s, CALL, do="call", starts=hour(), fee=500, list="asked", names="player2")
    act(s2, CALL, do="yes", game=game()["id"])
    door()
    g = game()
    act(s, CALL, do="chair", game=g["id"])
    act(s2, CALL, do="chair", game=g["id"])
    deal(g)
    t = table(g["table"])
    for p in t["s"]["seats"]:
        if p and p["k"] == "u":
            p["chips"] = 60
    put(g["table"], t)
    out = php(f"for ($i = 0; $i < 4000 && $db->value('SELECT `status` FROM `v4_tables` WHERE `id` = ?', [{g['table']}]) === 'open'; $i++) {{ $db->run('UPDATE `v4_tables` SET `due` = 1 WHERE `id` = ?', [{g['table']}]); tables_with({g['table']}, function (array &$t) {{ $t['now'] = tables_ms(); tables_step($t); }}); }} echo $i;")
    g = game()
    check(g["state"] == "done" and g["won"] == 950 and money(2) + money(3) == 199950, "played through by the clock alone it comes to an end, and the winner of two has the whole pot", (g, out[-300:], money(2), money(3)))
    check(num("SELECT COUNT(*) FROM v4_table_hands WHERE room = 'call'") > 0 and purses() == "0", "its hands are kept for staff, and the regulars are no richer")


def regulars(s, many, s2):
    fresh()
    duel = lambda: dict(zip(("id", "a", "b", "stake", "status", "turn", "step", "claims", "a_dice", "b_dice", "winner", "ended", "regular"),
                            sql("SELECT id, a, b, stake, status, turn, step, claims, a_dice, b_dice, winner, ended, regular FROM v4_backroom_duels ORDER BY id DESC LIMIT 1")[0]))
    page = s.get(DICE)[2]
    at_bar = re.findall(r"name='who' value='(\d+)'", page)
    check(len(set(at_bar)) == 4 and "played by the computer" in page, "there are four regulars at the bar, and the page says what they are", at_bar)
    together([(x, DICE, {"do": "practice", "who": at_bar[0], "id": 0}) for x in many])
    d = duel()
    check(num("SELECT COUNT(*) FROM v4_backroom_duels") == 1 and d["regular"] == at_bar[0] and d["stake"] == "0" and money() == 100000, "five logins sitting down with one at once start one game, for nothing", d)
    act(s, DICE, do="practice", who=9999, id=d["id"])
    check(duel()["id"] == d["id"], "nobody of that number is at the bar")
    sql(f"UPDATE v4_backroom_duels SET a_dice = '66666', b_dice = '11111', claims = '', turn = 2, step = 1 WHERE id = {d['id']}")
    page = s.get(DICE)[2]
    felt = lambda p: re.sub(r"name='verf' value='\w+'", "", re.search(r"<section class='felt duel'.*?</section>", p, re.S).group(0))
    sql(f"UPDATE v4_backroom_duels SET b_dice = '35424' WHERE id = {d['id']}")
    other = s.get(DICE)[2]
    sql(f"UPDATE v4_backroom_duels SET b_dice = '11111' WHERE id = {d['id']}")
    check(felt(page).count("A hidden die") == 5 and "11111" not in page and felt(page) == felt(other) and len(felt(page)) > 2000, "its dice are not on your page: with other dice in its hand, not a letter is different")
    act(s2, DICE, do="claim", id=d["id"], step=1, count=1, face=1)
    check(duel()["claims"] == "", "nobody else can move in it")
    together([(x, DICE, {"do": "claim", "id": d["id"], "step": 1, "count": 10, "face": 6}) for x in many])
    d = duel()
    check(d["claims"] == "aa6" and d["status"] == "done" and d["winner"] == "-" + at_bar[0] and d["ended"] == "call", "ten sixes: it must call, and it is right", d)
    page = s.get(DICE)[2]
    check("A hidden die" not in page and "Same again" in page and money() == 100000 and staked() == 0 and num("SELECT COUNT(*) FROM v4_table_flow") == 0, "then both sides show; no money, no limit used, nothing in the books")
    together([(x, DICE, {"do": "again", "id": d["id"]}) for x in many])
    check(num("SELECT COUNT(*) FROM v4_backroom_duels") == 2 and duel()["regular"] == at_bar[0], "same again, pressed five times at once, is one new game with the same regular")
    sql("UPDATE v4_backroom_duels SET a_dice = '66666', b_dice = '66666', claims = '', turn = 2, step = 1 WHERE status = 'live'")
    act(s, DICE, do="claim", id=duel()["id"], step=1, count=10, face=6)
    check(duel()["winner"] == "2" and money() == 100000, "ten sixes that are there: you win, and win nothing", duel())

    act(s, DICE, do="again", id=duel()["id"])
    act(s, DICE, do="offer", stake=1000, who="player2")
    check(money() == 99000 and num("SELECT COUNT(*) FROM v4_backroom_duels WHERE status = 'offer' AND asked = 3") == 1, "a game with a regular does not stop you asking a friend, by name")
    sql("UPDATE v4_backroom_duels SET until = 1 WHERE status = 'live'")
    s.get(DICE)
    check(one("SELECT ended FROM v4_backroom_duels WHERE regular > 0 ORDER BY id DESC LIMIT 1") == "left" and money() == 99000, "a game with a regular that is left alone costs nothing")

    # the regular is a function of its own dice, the claims and its character: nothing it is given could tell it more
    r = subprocess.run(["php", "-r", """require 'engine/helpers.php'; require 'engine/mods/Backroom.php'; require 'engine/mods/TablesRegulars.php'; require 'engine/mods/BackroomDice.php';
        echo implode(',', array_map(fn ($p) => $p->getName(), (new ReflectionFunction('backroom_dice_think'))->getParameters())), '|';
        $l = array_sum(array_map(fn (int $k): float => backroom_dice_least($k, 5, 1 / 6) - backroom_dice_least($k + 1, 5, 1 / 6), range(0, 5))); echo abs($l - 1) < 1e-9 && abs(backroom_dice_least(1, 5, 1 / 6) - (1 - (5 / 6) ** 5)) < 1e-9 ? 'sums' : 'no', '|';
        $ok = 0; foreach (regulars() as $w) { for ($i = 0; $i < 50; $i++) { $ok += backroom_dice_think('11111', [['who' => 'a', 'count' => 9, 'face' => 6]], 'b', $w)['count'] === 0 ? 1 : 0; } } echo $ok;"""], cwd=ROOT, capture_output=True, text=True)
    check(r.stdout == "mine,claims,side,who|sums|1000", "a regular is told its own dice, the claims, its side and its character; its odds add up; nine sixes against five ones is always called", r.stdout + r.stderr)
    r = subprocess.run(["php", "tools/dev/dice_sim.php", "60"], cwd=ROOT, capture_output=True, text=True)
    check(r.returncode == 0 and "\n0 moves that were not allowed" in r.stdout, "3,600 games played by the regulars: no claim that is not one", (r.stdout + r.stderr)[-400:])


def friends(s, s2, s3):
    fresh()
    act(s, DICE, do="offer", stake=1000, who="nobody at all")
    robot = robot_()
    check(robot > 0, "there is a computer player to try")
    act(s, DICE, do="offer", stake=1000, who=robot)
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (3, 2, '')")
    act(s, DICE, do="offer", stake=1000, who="player2")
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_backroom_duels") == 0, "a name nobody has, a computer player and somebody who ignores you: no offer, no stake")
    sql("DELETE FROM blacklist")

    def finish(winner_dice="66666"):
        sql(f"UPDATE v4_backroom_duels SET a_dice = '{winner_dice}', b_dice = '11111', claims = 'a16', turn = b, step = 2 WHERE status = 'live' AND regular = 0")
        d = sql("SELECT id, b FROM v4_backroom_duels WHERE status = 'live' AND regular = 0")[0]
        act({"2": s, "3": s2, "4": s3}[d[1]], DICE, do="call", id=d[0], step=2)
        return d[0]
    act(s, DICE, do="offer", stake=1000, who="player2")
    act(s2, DICE, do="take", id=one("SELECT id FROM v4_backroom_duels"))
    d = finish()
    check((money(2), money(3)) == (100960, 99000) and sql("SELECT a, b, amount, odd FROM v4_table_flow") == [["3", "2", "1000", "0"]], "a game won is written down for the limits and for staff", sql("SELECT * FROM v4_table_flow"))
    act(s3, DICE, do="again", id=d)
    check(money(4) == 100000 and num("SELECT COUNT(*) FROM v4_backroom_duels") == 1, "only the two who played may ask for it again")
    for turn in range(3):
        out = together([(s, DICE, {"do": "again", "id": d}), (s2, DICE, {"do": "again", "id": d})])
        live_, offers = num("SELECT COUNT(*) FROM v4_backroom_duels WHERE status = 'live'"), num("SELECT COUNT(*) FROM v4_backroom_duels WHERE status = 'offer'")
        check((live_, offers) == (1, 0) and num("SELECT 200000 - 40 * (SELECT COUNT(*) FROM v4_backroom_duels WHERE status = 'done') - 2000") == money(2) + money(3), f"both ask for the same again at once: one game, one stake each ({turn + 1})", (live_, offers, [said(o[2]) for o in out]))
        d = finish()
    sql(f"UPDATE v4_table_flow SET amount = 0")
    act(s, DICE, do="again", id=d)
    act(s, DICE, do="drop", id=one("SELECT MAX(id) FROM v4_backroom_duels"))
    had = events(3, "roll dice with you")
    act(s, DICE, do="again", id=d)
    check(events(3, "roll dice with you") == had, "asked again and again after one game, they are told once")
    act(s, DICE, do="drop", id=one("SELECT MAX(id) FROM v4_backroom_duels"))

    day = one("SELECT day FROM v4_backroom_players WHERE userid = 2")
    limit = int(php("echo tables_pair_limit(20, 20);"))
    sql("DELETE FROM v4_table_flow")
    sql(f"INSERT INTO v4_table_flow (day, a, b, amount, hands, odd) VALUES ('{day}', 2, 3, {limit - 500}, 1, 0)")
    n = num("SELECT COUNT(*) FROM v4_backroom_duels")
    act(s, DICE, do="offer", stake=1000, who="player2")
    act(s, DICE, do="again", id=d)
    check(num("SELECT COUNT(*) FROM v4_backroom_duels") == n, "when enough has gone between two players in a day, no more dice between them")
    act(s, DICE, do="offer", stake=1000, who="")
    act(s2, DICE, do="take", id=one("SELECT MAX(id) FROM v4_backroom_duels"))
    check(one("SELECT status FROM v4_backroom_duels ORDER BY id DESC LIMIT 1") == "offer", "nor by way of an offer to anybody")
    act(s3, DICE, do="take", id=one("SELECT MAX(id) FROM v4_backroom_duels"))
    sql("UPDATE v4_backroom_duels SET a_dice = '11111', b_dice = '66666', claims = 'b56a66', turn = 4, step = 3 WHERE status = 'live'")
    sql("UPDATE v4_backroom_duels SET a_dice = '16666' WHERE status = 'live'")
    act(s3, DICE, do="call", id=one("SELECT MAX(id) FROM v4_backroom_duels"), step=3)
    check(one("SELECT odd FROM v4_table_flow WHERE a = 4 AND b = 2") == "0", "a call that could have been right is not odd")
    act(s, DICE, do="offer", stake=1000, who="player3")
    act(s3, DICE, do="take", id=one("SELECT MAX(id) FROM v4_backroom_duels"))
    sql("UPDATE v4_backroom_duels SET a_dice = '12345', b_dice = '66666', claims = 'a36', turn = 4, step = 2 WHERE status = 'live'")
    act(s3, DICE, do="call", id=one("SELECT MAX(id) FROM v4_backroom_duels"), step=2)
    check(one("SELECT odd FROM v4_table_flow WHERE a = 4 AND b = 2") == "1", "calling three sixes with five in your own hand is marked for staff", sql("SELECT * FROM v4_table_flow"))


def staff(srv, s):
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    now = int(time.time())
    sql(f"INSERT INTO v4_table_calls (id, host, fee, starts, state, people, pot, winner, won, made) VALUES (990001, 3, 500, {now}, 'done', 2, 950, 2, 950, {now})")
    sql("INSERT INTO v4_table_guests (game, userid, state, paid, place, prize) VALUES (990001, 2, 'yes', 500, 1, 950), (990001, 3, 'yes', 500, 2, 0)")
    p = boss.get("/staff_tables.php")[2]
    check("The last called games" in p and "$500 from 2" in p and "$950" in p, "staff see the last called games and who won them")
    check("$500 from 2" in boss.get("/staff_tables.php?a=2&b=3")[2] and "last called games" not in s.get("/staff_tables.php")[2], "and those between two players; players do not")
    q = {p: int(re.search(r"(\d+) queries", s.get(p)[2]).group(1)) for p in (CALL, WALL, DICE)}
    check(max(q.values()) <= 24, f"no page takes more than 24 queries: {q}")
    before = sql("SHOW CREATE TABLE v4_table_calls"), sql("SHOW CREATE TABLE v4_backroom_duels")
    r = subprocess.run(["php", "-r", "echo count(require 'engine/schema/299-called-games.php') + count(require 'engine/schema/300-dice-regulars.php');"], cwd=ROOT, capture_output=True, text=True)
    check(r.stdout == "5" and before == (sql("SHOW CREATE TABLE v4_table_calls"), sql("SHOW CREATE TABLE v4_backroom_duels")), "the schema steps are there", r.stdout + r.stderr)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18990))) as srv:
        many = [Session(srv.base) for _ in range(5)]
        check(all(x.login("player1", "playerpass1")[0] for x in many), "player1 logs in")
        s, s2, s3 = many[0], Session(srv.base), Session(srv.base)
        s2.login("player2", "playerpass2")
        s3.login("player3", "playerpass3")
        [x.get("/index.php") for x in (s, s2, s3)]
        calling(s, many, s2, s3)
        last_chair(s, s2, s3)
        played(s, many, s2, s3)
        alone(s, s2)
        right_through(s, s2)
        regulars(s, many, s2)
        friends(s, s2, s3)
        staff(srv, s)
        fresh()
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
