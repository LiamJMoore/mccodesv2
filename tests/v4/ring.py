#!/usr/bin/env python3
"""The fight page and the Battle Tent, over the real pages: starting, turns, every ending, and the same request at once.

    python3 tests/v4/ring.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)
"""
import json
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def user(uid, cols="hp, energy, exp, money, attacking"):
    return dict(zip(cols.replace(" ", "").split(","), sql(f"SELECT {cols} FROM users WHERE userid = {uid}")[0]))


def fresh(level=1):
    """players 2 and 3 as equals with a bat each, nothing going on"""
    for t in ("v4_fair", "v4_fights", "v4_wire", "attacklogs", "events", "gangs", "gangwars", "v3_travel", "v3_progress", "v3_achievements", "v3_missions", "challengebots", "challengesbeaten"):
        sql(f"DELETE FROM {t}")
    hp = 50 + 50 * level
    sql(f"UPDATE users SET attacking = 0, hospital = 0, jail = 0, gang = 0, level = {level}, exp = 0, maxhp = {hp}, hp = {hp}, energy = 12, maxenergy = 12, location = 1, money = 10000, new_events = 0, signedup = 1700000000, equip_primary = 2, equip_secondary = 0, equip_armor = 0, user_level = IF(userid = 1, 2, 1)")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10")


def field(page, name):
    m = re.search(rf"name='{name}' value='([^']*)'", page)
    return m.group(1) if m else ""


def post(s, target, page, do, **more):
    data = {k: field(page, k) for k in ("verf", "fight", "turn")}
    return s.get(f"/attack.php?ID={target}", dict(data, do=do, **more))[2]


def start(s, target=3):
    return post(s, target, s.get(f"/attack.php?ID={target}")[2], "start")


def row():
    cols = "state, turn, a_hp, d_hp, ending, tell, log"
    r = sql(f"SELECT {cols} FROM v4_fights ORDER BY id DESC LIMIT 1")
    return dict(zip(cols.split(", "), r[0])) if r else None


def together(sessions, request):
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, i):
        gate.wait()
        out.append(request(s, i))
    threads = [threading.Thread(target=go, args=(s, i)) for i, s in enumerate(sessions)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def strong(uid=2):
    sql(f"UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = {uid}")


def win(s, target=3):
    page = start(s, target)
    for _ in range(30):
        if "value='mug'" in page:
            return page
        page = post(s, target, page, "turn", move="strike", slot="primary")
    return page


def face_off(s):
    print("The face-off")
    fresh()
    page = s.get("/attack.php?ID=3")[2]
    check(page.count("Start the fight") == 1 and "Baseball Bat" in page and "It could go either way" in page and "Costs 6 of your 12 energy" in page and "side-nav" in page,
          "it shows both players, their weapons, a fair read of the chances and the cost, inside the normal page")
    check(row() is None and user(2)["energy"] == "12", "looking costs nothing")
    strong(3)
    check("You will probably lose" in s.get("/attack.php?ID=3")[2], "against somebody far stronger it says so")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10")
    sql("UPDATE users SET equip_primary = 0 WHERE userid = 2")
    page = start(s)
    check("Fighting with <b>Fists</b>" in page and "id='mv-heavy'" in page, "with no weapon you fight with your fists")
    page = post(s, 3, page, "turn", move="strike", slot="primary")
    check(row()["turn"] == "1", "and a turn with them is played")
    for change, words, what in (("UPDATE users SET location = 2 WHERE userid = 3", "in the same city", "in another city"),
                                ("UPDATE users SET hospital = 5 WHERE userid = 3", "is in hospital", "in hospital"),
                                ("UPDATE users SET jail = 5 WHERE userid = 3", "is in jail", "in jail"),
                                ("UPDATE users SET hp = 1 WHERE userid = 3", "out cold", "unconscious"),
                                ("UPDATE users SET gang = 7 WHERE userid IN (2, 3)", "is in your gang", "in your own gang"),
                                ("INSERT INTO v3_travel (userid, dest, left_at, arrives) VALUES (3, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 300)", "out of reach", "travelling"),
                                ("UPDATE users SET energy = 5 WHERE userid = 2", "half your energy bar", "with too little energy"),
                                ("UPDATE users SET hp = 0 WHERE userid = 2", "You are out cold", "while you are unconscious")):
        fresh()
        token = field(s.get("/attack.php?ID=3")[2], "verf")
        sql(change)
        body = s.get("/attack.php?ID=3", {"do": "start", "verf": token})[2]
        check(words in body and row() is None and user(2)["attacking"] == "0", f"refused: {what}", body[-900:])
    for change, words in (("hospital = 5", "You are in hospital"), ("jail = 5", "You are in jail")):
        fresh()
        token = field(s.get("/attack.php?ID=3")[2], "verf")
        sql(f"UPDATE users SET {change} WHERE userid = 2")
        body = s.get("/attack.php?ID=3", {"do": "start", "verf": token})[2]
        check(words in body and row() is None and words in s.get("/attack.php?ID=3")[2], f"refused: {words.lower()}")
    fresh()
    check("cannot fight yourself" in s.get("/attack.php?ID=2")[2] and "Nobody there" in s.get("/attack.php?ID=99999")[2] and "Nobody there" in s.get("/attack.php?ID=3'x")[2], "not yourself, not nobody")
    s.get("/attack.php?ID=3", {"do": "start"})
    s.get("/attack.php?ID=3", {"do": "start", "verf": "0" * 32})
    s.get("/attack.php?ID=3&do=start")
    check(row() is None and user(2)["energy"] == "12", "no fight starts without the form's token, or from a link")


def turns(srv, s, logins):
    print("Turns")
    fresh(20)
    pages = [x.get("/attack.php?ID=3")[2] for x in logins]
    out = together(logins, lambda x, i: post(x, 3, pages[i], "start"))
    check(one("SELECT COUNT(*) FROM v4_fights") == "1" and user(2)["energy"] == "6" and user(2)["attacking"] == "3" and sum("id='mv-strike'" in b for b in out) == len(logins),
          "eight logins starting the same fight at once: one fight, paid for once, and all of them are in it", (user(2), one("SELECT COUNT(*) FROM v4_fights")))
    sql("UPDATE v4_fights SET pace = 0.05")            # damage follows a fighter's health, so only a slow fight is sure to outlast a run of lucky punches
    pages = [x.get("/attack.php?ID=3")[2] for x in logins]
    together(logins, lambda x, i: post(x, 3, pages[i], "turn", move="strike", slot="primary"))
    r = row()
    check(r["turn"] == "1" and len(json.loads(r["log"])) == 2, "the same turn from eight logins at once is played once", r)
    log = json.loads(r["log"])
    lost = [sum(b["damage"] for b in log if b["side"] == k) for k in "da"]
    check([int(user(2)["hp"]), int(user(3)["hp"])] == [1050 - lost[0], 1050 - lost[1]] == [int(r["a_hp"]), int(r["d_hp"])], "both players' health is down by exactly what the log says", (lost, r))
    page = pages[0]
    sess = logins[0]
    fight = field(page, "fight")
    token = field(sess.get("/attack.php?ID=3")[2], "verf")
    sess.get("/attack.php?ID=3", {"do": "turn", "fight": fight, "turn": "0", "move": "strike", "slot": "primary", "verf": token})
    check(row()["turn"] == "1", "a turn that has been played is not played again")
    for bad in ({"move": "nuke"}, {"move": ""}, {"turn": "7"}, {"turn": "-1x"}, {"verf": "nope"}):
        page = sess.get("/attack.php?ID=3")[2]
        sess.get("/attack.php?ID=3", dict({"do": "turn", "fight": fight, "turn": "1", "move": "strike", "slot": "primary", "verf": field(page, "verf")}, **bad))
        check(row()["turn"] == "1", f"tampered turn ignored: {bad}")
    sess.get("/attack.php?ID=3", {"do": "turn", "fight": fight, "turn": "1", "move": "strike"})
    check(row()["turn"] == "1", "a turn without a token is ignored")
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    mine = field(other.get("/attack.php?ID=4")[2], "verf")
    body = other.get("/attack.php?ID=4", {"do": "turn", "fight": fight, "turn": "1", "move": "strike", "verf": mine})[2]
    check("There is no such fight" in body and row()["turn"] == "1", "nobody can play a turn in somebody else's fight")
    page = post(sess, 3, sess.get("/attack.php?ID=3")[2], "turn", move="aim", slot="secondary")
    check(row()["turn"] == "2" and json.loads(row()["log"])[-2 if json.loads(row()["log"])[-1]["side"] == "d" else -1]["slot"] == "primary", "asking for a weapon you do not carry uses the one you do")
    sql("UPDATE v4_fights SET tell = 'heavy', a_edge = 0")
    page = post(sess, 3, sess.get("/attack.php?ID=3")[2], "turn", move="guard", slot="primary")
    check(one("SELECT a_edge FROM v4_fights") == "2" and "Big edge" in page and "covers up" not in json.dumps(json.loads(row()["log"])[-2:]) and json.loads(row()["log"])[-1]["move"] == "heavy",
          "the tell is honest: a heavy was promised and came, and guarding against it earns the big edge")
    # it waits
    before = user(2)["exp"]
    sql("UPDATE users SET exp = 5000 WHERE userid = 2")
    home = sess.get("/index.php")[2]
    check("Fight with player2" in home and "attack.php?ID=3" in home and user(2)["exp"].startswith("5000") and row()["state"] == "on", "opening another page costs nothing: the fight waits, and the header says so", before)
    check("One fight at a time" in sess.get("/attack.php?ID=4")[2], "you cannot start on somebody else meanwhile")
    check("id='mv-strike'" in sess.get("/attack.php?ID=3")[2], "and it is picked up where it was")
    sess.get("/logout.php")
    check(user(2)["exp"].startswith("5000"), "logging out in a fight costs nothing either")
    sess.login("player1", "playerpass1")
    # healing in the middle does not count
    sql("UPDATE v4_fights SET a_hp = 900")
    sql("UPDATE users SET hp = 1050 WHERE userid = 2")
    was = 900
    post(sess, 3, sess.get("/attack.php?ID=3")[2], "turn", move="strike", slot="primary")
    check(int(row()["a_hp"]) <= was, "health regained half way through does not count until the fight is over", (was, row()["a_hp"]))
    # left too long, from several pages at once
    sql("UPDATE v4_fights SET acted = acted - 601")
    together(logins, lambda x, i: x.get("/index.php"))
    exp = float(user(2)["exp"])
    check(row()["state"] == "walked" and exp == 5000 - round(21 ** 3 * 2.2 / 100) and user(2)["attacking"] == "0" and one("SELECT COUNT(*) FROM attacklogs") == "1" and one("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%walked away%'") == "1",
          "ten minutes without a turn is walking away: one percent of a level, taken once by eight pages at once", (exp, row()["state"], user(2)["attacking"], one("SELECT COUNT(*) FROM attacklogs"), sql("SELECT evTEXT FROM events WHERE evUSER = 3")))
    fresh()
    sql("UPDATE users SET attacking = 3, exp = 10 WHERE userid = 2")
    home = sess.get("/index.php")[2]
    check(user(2)["attacking"] == "0" and user(2)["exp"].startswith("10") and "lost all your EXP" not in home, "a player left marked as fighting from before the upgrade is let out at no cost")


def endings(s, logins):
    print("Endings")
    fresh()
    sql("UPDATE users SET exp = 10 WHERE userid = 2")
    page = start(s)
    page = post(s, 3, page, "walk")
    check("You walked away" in page and row()["state"] == "walked" and user(2)["exp"].startswith("9"), "walking away costs 1 EXP at level 1", user(2))
    # losing, eight at once
    fresh()
    sql("UPDATE users SET exp = 10, level = 3 WHERE userid = 2")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangSUFF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (1, 'Reds', '', '', '', 100, 2, 2, 5, ''), (2, 'Blues', '', '', '', 100, 3, 3, 5, '')")
    sql("INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES (1, 2, 1)")
    sql("UPDATE users SET gang = userid - 1 WHERE userid IN (2, 3)")
    strong(3)
    start(s)
    for _ in range(12):
        pages = [x.get("/attack.php?ID=3")[2] for x in logins]
        if "id='mv-strike'" not in pages[0]:
            break
        out = together(logins, lambda x, i: post(x, 3, pages[i], "turn", move="heavy", slot="primary"))
    check(row()["state"] == "lost" and user(2)["hp"] == "0" and user(2)["exp"].startswith("5") and user(2)["attacking"] == "0" and any("put you down" in b for b in out)
          and one("SELECT COUNT(*) FROM attacklogs WHERE result = 'lost'") == "1" and one("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%attacked you and lost%'") == "1"
          and sql("SELECT gangRESPECT FROM gangs ORDER BY gangID") == [["99"], ["101"]],
          "the losing turn from eight logins at once: one loss, 5 EXP, one log line, one message, one point of respect", (user(2), row()["state"], sql("SELECT gangRESPECT FROM gangs")))
    # each way to win
    for how, words, stay in (("mug", "Pockets emptied", (20, 40)), ("hospitalise", "Message delivered", (52, 152)), ("leave", "Lesson learned", (10, 20))):
        fresh()
        strong()
        sql("UPDATE users SET level = 5 WHERE userid IN (2, 3)")
        page = win(s)
        check("player2 is down" in page and user(3)["hp"] == "0", f"{how}: the fight is won and the choice is offered", page[-600:])
        check("One fight at a time" in s.get("/attack.php?ID=4")[2] and "player2 is down" in s.get("/index.php")[2], f"{how}: the choice waits too")
        s.get("/attack.php?ID=3", {"do": "finish", "fight": field(page, "fight"), "how": how})
        page = s.get("/attack.php?ID=3")[2]
        post(s, 3, page, "finish", how="rob")
        check(row()["state"] == "won", f"{how}: no token, or an ending that does not exist, does nothing")
        pages = [x.get("/attack.php?ID=3")[2] for x in logins]
        out = together(logins, lambda x, i: post(x, 3, pages[i], "finish", how=how))
        a, b = user(2), user(3, "hp, money, hospital")
        took = 10000 - int(b["money"])
        right = {"mug": 20 <= took <= 500 and float(a["exp"]) == 0, "hospitalise": took == 0 and float(a["exp"]) == 0, "leave": took == 0 and 62 <= float(a["exp"]) <= 125}[how]
        check(sum(words in x for x in out) == 1 and right and int(a["money"]) == 10000 + took + 500 and b["hp"] == "1" and stay[0] <= int(b["hospital"]) <= stay[1] and a["attacking"] == "0"
              and one("SELECT COUNT(*) FROM attacklogs WHERE result = 'won'") == "1" and one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'fights_won'") == "1",
              f"{how}: eight logins finishing at once: it happens once, and no money appears from nowhere", (sum(words in x for x in out), a, b))
    check("player1 hits player2 with their Baseball Bat" in re.sub(r"<[^>]+>", "", one("SELECT attacklog FROM attacklogs")), "staff can read the fight blow by blow in the attack logs", one("SELECT attacklog FROM attacklogs"))
    # somebody else gets there first
    fresh()
    strong()
    page = win(s)
    sql("UPDATE users SET hp = 1, hospital = 30 WHERE userid = 3")
    page = post(s, 3, page, "finish", how="mug")
    check("Somebody else got to" in page and user(2)["money"] == "10000" and user(3)["money"] == "10000" and user(2)["attacking"] == "0", "a loser somebody else has already dealt with cannot be mugged again")
    fresh(20)
    page = start(s)
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    page = post(s, 3, page, "turn", move="strike", slot="primary")
    check("got away" in page and row()["state"] == "void" and row()["turn"] == "0" and user(2)["attacking"] == "0", "a fight ends, at no cost, when the other player leaves the city")
    fresh()
    strong()
    win(s)
    sql("UPDATE v4_fights SET acted = acted - 601")
    check("came round and left" in s.get("/index.php")[2] and row()["state"] == "lapsed" and user(3, "hospital")["hospital"] == "0", "a win nobody decides about for ten minutes lapses, without a penalty")
    # two players at each other's throats: neither waits for the other for ever
    fresh(20)
    b = Session(s.base)
    b.login("player2", "playerpass2")
    mine, theirs = start(s, 3), start(b, 2)
    sql("UPDATE v4_fights SET pace = 0.1")
    for _ in range(6):
        out = together([s, b], lambda x, i: post(x, [3, 2][i], [mine, theirs][i], "turn", move="strike", slot="primary"))
        mine, theirs = s.get("/attack.php?ID=3")[2], b.get("/attack.php?ID=2")[2]
    check(sql("SELECT turn FROM v4_fights") == [["6"], ["6"]] and not any("Critical Error" in x for x in out), "two players fighting each other at the same moments: every turn is played", sql("SELECT turn FROM v4_fights"))


def news_and_tent(s, logins):
    print("The Battle Tent and the news")
    fresh()
    check("The tent is empty" in s.get("/battletent.php")[2], "with no fighters the tent says so")
    strong()
    sql("UPDATE users SET user_level = 0, money = 0 WHERE userid = 4")
    sql("INSERT INTO challengebots VALUES (4, 7000)")
    page = s.get("/battletent.php")[2]
    check("player3" in page and "$7,000" in page and "0 of 1" in page and "attack.php?ID=4" in page and "Challenge" in page and "Nobody has beaten them yet" in page, "a fighter is listed with their prize")
    win(s, 4)
    pages = [x.get("/attack.php?ID=4")[2] for x in logins]
    out = together(logins, lambda x, i: post(x, 4, pages[i], "finish", how="hospitalise"))
    check(sum("The Battle Tent pays you <b>$7,000</b>" in b for b in out) == 1 and user(2)["money"] == str(10000 + 7000 + 500) and one("SELECT text FROM v4_wire WHERE kind = 'fight'") == "beat player3 at the Battle Tent for $7,000",
          "beating one pays the prize once, and makes the news", (user(2), sql("SELECT text FROM v4_wire")))
    page = s.get("/battletent.php")[2]
    check("1 of 1" in page and "You won" in page and "Beaten by 1 player." in page and "In hospital for" in page, "and the tent shows them as beaten")
    sql("UPDATE users SET hp = maxhp, hospital = 0 WHERE userid = 4")
    sql("UPDATE users SET energy = 12 WHERE userid = 2")
    post(s, 4, win(s, 4), "finish", how="hospitalise")
    check(user(2)["money"] == "17500" and one("SELECT COUNT(*) FROM v4_wire WHERE kind = 'fight'") == "1", "a second win pays nothing and is not news")
    for money, news in ((10000, "0"), (20000000, "1")):
        fresh()
        strong()
        sql(f"UPDATE users SET money = {money} WHERE userid = 3")
        post(s, 3, win(s), "finish", how="mug")
        check(one("SELECT COUNT(*) FROM v4_wire WHERE kind = 'fight' AND text LIKE 'mugged player2 for $%'") == news, f"a mugging from ${money:,} {'makes' if news == '1' else 'is too small to make'} the news")
    sql("INSERT INTO users (username, userpass, level, money, crystals, donatordays, user_level, energy, maxenergy, will, maxwill, brave, maxbrave, hp, maxhp, location, gender, signedup, email, bankmoney, display_pic, staffnotes, voted, user_notepad) "
        "SELECT CONCAT('House ', seq), '', seq, 0, 0, 0, 0, 10, 10, 100, 100, 5, 5, 100, 100, 1, 'Male', 1, CONCAT('house', seq, '@x.example'), -1, '', '', '', '' FROM seq_1_to_20")
    sql("INSERT INTO userstats (userid, strength, agility, guard, labour, IQ) SELECT userid, 10, 10, 10, 10, 10 FROM users WHERE username LIKE 'House %'")
    sql("INSERT INTO challengebots (cb_npcid, cb_money) SELECT userid, 100 FROM users WHERE username LIKE 'House %'")
    q = re.search(r"class=\"foot\">(\d+) queries", s.get("/battletent.php")[2])
    check(q and int(q.group(1)) <= 25, "the page stays within its number of queries, with twenty more fighters on the bill", q and q.group(1))


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8812))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")                      # brings the database up to date
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        logins = []
        for _ in range(8):
            x = Session(srv.base)
            x.login("player1", "playerpass1")
            logins.append(x)
        face_off(s)
        turns(srv, s, logins)
        endings(s, logins)
        news_and_tent(s, logins)
        fresh()
    sql("UPDATE cron_times SET last_run = NOW()")
    print("\nAll fight checks passed." if not failed else f"\n{failed} fight check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
