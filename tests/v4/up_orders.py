#!/usr/bin/env python3
"""LMCodes: standing orders (stance.php), the Battle Tent's habits and return matches, and the words of a fight, over the real pages.

    python3 tests/v4/up_orders.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)

What a set of orders is worth is played in orders_odds.php, and the parts without a page are in orders_engine.php; both are run from here.
Where a fight has to end one way the figures of the two are so far apart that no luck can turn it.
"""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def field(page, name):
    m = re.search(rf"name='{name}' value='([^']*)'", page)
    return m.group(1) if m else ""


def queries(page):
    m = re.search(r'class="foot">(\d+) queries', page)
    return int(m.group(1)) if m else 999


def together(sessions, request):
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, i):
        gate.wait()
        out.append(request(s, i))
    threads = [threading.Thread(target=go, args=(s, i)) for i, s in enumerate(sessions)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def fresh(level=5):
    for t in ("v4_fights", "attacklogs", "events", "gangs", "v3_travel", "v3_progress", "v3_achievements", "v3_missions", "challengebots", "challengesbeaten", "v4_fight_orders", "v4_tent_habits", "v4_tent_returns", "v4_fair"):
        sql(f"DELETE FROM {t}")
    hp = 50 + 50 * level
    sql(f"UPDATE users SET attacking = 0, hospital = 0, jail = 0, gang = 0, level = {level}, exp = 0, maxhp = {hp}, hp = {hp}, energy = 100, maxenergy = 100, location = 1, money = 10000, equip_primary = 2, equip_secondary = 0, equip_armor = 0, signedup = 1000000000 WHERE userid IN (2, 3, 4)")      # nobody new, whom nobody may start on (engine/mods/Fair.php)
    sql("UPDATE userstats SET strength = 300, agility = 300, guard = 300 WHERE userid IN (2, 3, 4)")


def stats(uid, n):
    sql(f"UPDATE userstats SET strength = {n}, agility = {n}, guard = {n} WHERE userid = {uid}")


def post(s, target, page, do, at="", **more):
    data = {k: field(page, k) for k in ("verf", "fight", "turn")}
    return s.get(f"/attack.php?ID={target}{at}", dict(data, do=do, **more))[2]


def start(s, target=3, at=""):
    return post(s, target, s.get(f"/attack.php?ID={target}{at}")[2], "start", at)


def play(s, target, page, moves=60):
    for _ in range(moves):
        if "id='mv-strike'" not in page:
            break
        page = post(s, target, page, "turn", move="strike", slot="primary")
    return page


def leave(s, *plans, do="leave", **other):
    page = s.get("/stance.php")[2]
    return s.get("/stance.php", {"do": do, "verf": field(page, "verf"), **dict(zip(("first", "hurt", "them"), plans)), **other})[2]


def standing(uid=3):
    r = sql(f"SELECT first, hurt, them FROM v4_fight_orders WHERE userid = {uid}")
    return r[0] if r else None


def kit():
    return json.loads(one("SELECT kit FROM v4_fights ORDER BY id DESC LIMIT 1"))


def leaving(b, more):
    print("Leaving orders")
    fresh()
    page = b.get("/stance.php")[2]
    check("Standing Orders" in page and page.count("type='radio'") == 12 and page.count("value='mixed' checked") == 3 and "Nobody, in seven days" in page, "three moments with four plans each, and nothing chosen for you")
    b.get("/stance.php")
    check(queries(b.get("/stance.php")[2]) <= 24, "in 24 questions to the database at most", queries(page))
    page = leave(b, "guard", "spot", "hard")
    check("Understood" in page and standing() == ["guard", "spot", "hard"] and len(re.findall(r"value='(guard|spot|hard)' checked", page)) == 3, "they are kept, and shown", standing())
    for what, kw in (("a plan that is not one", {"first": "best"}), ("a plan left out", {"them": ""}), ("something typed", {"hurt": "'\"><script>"})):
        p = leave(b, "hard", "hard", "hard", **kw)
        check("Those are not orders you can leave" in p and "<script>'" not in p and standing() == ["guard", "spot", "hard"], f"{what} changes nothing")
    p = leave(b, "hard", "hard", "hard", verf="nope")
    b.get("/stance.php?do=leave&first=hard&hurt=hard&them=hard")
    check("Understood" not in p and standing() == ["guard", "spot", "hard"], "nor does a form without its token, or a link")
    pages = [x.get("/stance.php")[2] for x in more]
    plans = ["guard", "hard", "spot", "guard", "hard", "spot"]
    together(more, lambda x, i: x.get("/stance.php", {"do": "leave", "first": plans[i], "hurt": plans[i], "them": plans[i], "verf": field(pages[i], "verf")}))
    now = standing()
    check(num("SELECT COUNT(*) FROM v4_fight_orders") == 1 and len(set(now)) == 1 and now[0] in plans, "six windows at once leave one whole set, not a mixture", now)
    p = leave(b, "hard", "hard", "hard", do="none")
    check("No orders" in p and "You have left none" in p and "Take them all back" not in p, "and they can all be taken back")


def fighting(a, b, c, lots):
    print("A fight by orders")
    fresh()
    start(a)
    check("orders" not in kit()["d"], "somebody who has left none brings none")
    sql("DELETE FROM v4_fights")
    leave(b, "mixed", "mixed", "mixed")
    start(a)
    check("orders" not in kit()["d"], "and all of them mixed is the same as none")
    fresh()
    sql("UPDATE users SET hp = 7300, maxhp = 7300 WHERE userid = 2")       # figures nobody else has
    leave(b, "guard", "spot", "hard")
    leave(a, "hard", "hard", "hard")
    page = start(a)
    k = kit()
    check(k["d"]["orders"] == {"first": "guard", "hurt": "spot", "them": "hard"} and "orders" not in k["a"], "the orders of whoever is attacked are in the fight, and only theirs", k)
    check("Stay behind your guard" not in page and "orders" not in re.sub(r"<nav.*?</nav>", "", page, flags=re.S).lower().replace("borders", ""), "and the attacker is not told")
    leave(b, "hard", "hard", "hard")
    check(kit()["d"]["orders"]["first"] == "guard", "a change of mind does not reach a fight that has begun")
    sql("UPDATE v4_fights SET pace = 0.02")
    page = play(a, 3, a.get("/attack.php?ID=3")[2], 6)
    fid = one("SELECT id FROM v4_fights")
    check(num("SELECT turn FROM v4_fights") == 6, "six rounds of it")
    check("not in the book" in b.get(f"/stance.php?fight={fid}")[2] and "Round by round" not in b.get(f"/stance.php?fight={fid}")[2], "while it goes on there is nothing to see")
    again = [re.search(r"<section class='rounds'>.*?</section>", a.get("/attack.php?ID=3")[2], re.S).group(0) for _ in range(3)]
    check(len(set(again)) == 1 and again[0].count("<p class='rl-") == 12, "the words are the same however often the page is opened", again[0][:300])
    sql("UPDATE v4_fights SET pace = 1")
    stats(2, 90000000)
    sql("UPDATE v4_fights SET kit = JSON_SET(kit, '$.a.strength', 90000000, '$.a.agility', 90000000, '$.a.guard', 90000000)")
    page = play(a, 3, a.get("/attack.php?ID=3")[2])
    check("value='mug'" in page, "then they are put down")
    data = {k: field(page, k) for k in ("verf", "fight")}
    pages = [x.get("/attack.php?ID=3")[2] for x in lots]
    together(lots, lambda x, i: x.get("/attack.php?ID=3", {"do": "finish", "how": "mug", "verf": field(pages[i], "verf"), "fight": data["fight"]}))
    told = sql("SELECT evTEXT FROM events WHERE evUSER = 3")
    turns = num("SELECT turn FROM v4_fights")
    text = told[0][0] if told else ""
    check(len(told) == 1 and f"Your orders held for {turns} rounds" in text and f"stance.php?fight={fid}" in text and "mugged you and stole" in text, "the message comes once, says how they held and where to see it", told)
    log = one("SELECT attacklog FROM attacklogs ORDER BY log_id DESC LIMIT 1")
    check("player1 hits player2 with their" in log, "staff still read the plain wording", log[:300])

    print("Seeing it afterwards")
    page = b.get(f"/stance.php?fight={fid}")[2]
    check("The Fight You Missed" in page and "They mugged you" in page and "id='film'" in page and "How your orders held" in page and page.count("<p class='rl-") == turns * 2 - 1, "whoever was attacked can go through it blow by blow", page.count("<p class='rl-"))
    film = page[page.index("id='film'"):page.index("How your orders held")]
    check("/ 100</span>" in film and "data-max='300'" in film and "data-max='100'" in film, "their own health in figures, the other's as a share", film[:800])
    log = json.loads(one("SELECT log FROM v4_fights"))
    real = {x["left"] for x in log if x["side"] == "d" }
    shown = {int(x["hp"]) for x in json.loads(film[film.index("data-blows='") + 12:].split("'")[0].replace("&quot;", '"')) if x["s"] == "d"}
    check(max(shown | {0}) <= 100 and min(real) > 5000 and not any(re.search(rf"\b{n}\b|\b{n:,}\b", film) for n in real | {7300}), "and nowhere in the picture the real figure", (real, shown))
    check("90000000" not in page and "90,000,000" not in page, "nor what they are made of")
    for who, s in (("the attacker", a), ("somebody else", c)):
        p = s.get(f"/stance.php?fight={fid}")[2]
        check("not in the book" in p and "id='film'" not in p, f"{who} cannot open it here")
    for bad in ("0", "-1", "99999", "1'x", "abc"):
        check("id='film'" not in b.get(f"/stance.php?fight={bad}")[2], f"fight={bad} shows nothing")
    p = b.get("/stance.php")[2]
    check("Who came for you this week" in p and f"stance.php?fight={fid}" in p and "They mugged you" in p, "it is in the week's list")
    b.get(f"/stance.php?fight={fid}")
    check(queries(b.get(f"/stance.php?fight={fid}")[2]) <= 25, "in 25 questions at most", queries(p))
    sql(f"UPDATE v4_fights SET ended = ended - 8 * 86400 WHERE id = {fid}")
    check(f"stance.php?fight={fid}" not in b.get("/stance.php")[2], "for a week")

    print("The other endings")
    fresh()
    stats(2, 1)
    stats(3, 90000000)
    leave(b, "hard", "hard", "hard")
    play(a, 3, start(a))
    text = one("SELECT evTEXT FROM events WHERE evUSER = 3 ORDER BY evID DESC LIMIT 1")
    check("attacked you and lost" in text and "Your orders saw them off in" in text and "stance.php?fight=" in text, "somebody seen off by your orders", text)
    fresh()
    page = start(a)
    sql("UPDATE v4_fights SET pace = 0.02")
    page = play(a, 3, a.get("/attack.php?ID=3")[2], 2)
    post(a, 3, page, "walk")
    text = one("SELECT evTEXT FROM events WHERE evUSER = 3 ORDER BY evID DESC LIMIT 1")
    check("walked away from it" in text and "You lasted 2 rounds" in text and "orders" not in text, "without orders the message does not claim any", text)


def tent(a, lots, staff):
    print("Habits")
    fresh()
    if num("SELECT COUNT(*) FROM users WHERE username = 'Dusty Pete'") == 0:             # a game without the world: four of its fighters, made after player3
        for i, name in enumerate(("Dusty Pete", "Tuppence", "Nell the Knuckle", "Stoker Bill")):
            uid = 900 + i
            sql(f"CREATE TEMPORARY TABLE one_more SELECT * FROM users WHERE userid = 4; UPDATE one_more SET userid = {uid}, username = '{name}', login_name = 'fighter{i}', email = 'fighter{i}@example.com', user_level = 0; INSERT INTO users SELECT * FROM one_more")
            sql(f"CREATE TEMPORARY TABLE one_more SELECT * FROM userstats WHERE userid = 4; UPDATE one_more SET userid = {uid}; INSERT INTO userstats SELECT * FROM one_more")
    npcs = [int(r[0]) for r in sql("SELECT userid FROM users WHERE user_level = 0 AND username IN ('Dusty Pete', 'Tuppence', 'Nell the Knuckle', 'Stoker Bill') ORDER BY userid")]
    check(len(npcs) == 4, "the world has its fighters", npcs)
    for n in npcs:
        sql(f"INSERT INTO challengebots VALUES ({n}, 700)")
        sql(f"UPDATE users SET location = 1, hospital = 0, jail = 0, hp = maxhp WHERE userid = {n}")
    pete = num("SELECT userid FROM users WHERE username = 'Dusty Pete'")
    page = a.get("/battletent.php")[2]
    check("canvas behind them has been patched" in page and "Always winding up" not in page and "another go" not in page, "before you have beaten somebody there is only talk, and nobody wants a return match")
    check("What they say" in a.get(f"/attack.php?ID={pete}")[2], "and as much across the ring")
    before = sql(f"SELECT level, hp, maxhp FROM users WHERE userid = {pete}")[0]
    stats(2, 90000000)
    page = start(a, pete)
    check(kit()["d"].get("habit") == "swinger", "the habit is in the fight", kit())
    page = play(a, pete, page)
    post(a, pete, page, "finish", how="leave")
    sql(f"UPDATE users SET hospital = 0, hp = maxhp WHERE userid = {pete}")
    page = a.get("/battletent.php")[2]
    check("Always winding up" in page and "Cover up when the big one comes" in page, "afterwards you know, and what to do about it")
    check(page.count("again=1") == 1 and "One of them wants another go" in page, "and they would like another go")

    print("Return matches")
    sql("DELETE FROM v4_tent_returns")
    for n in npcs:
        sql(f"DELETE FROM challengesbeaten WHERE npcid = {n}")
        sql(f"INSERT INTO challengesbeaten (userid, npcid) VALUES (2, {n})")
    together(lots, lambda x, i: x.get("/battletent.php"))
    asked = [int(r[0]) for r in sql("SELECT npcid FROM v4_tent_returns WHERE userid = 2 AND state = 'asked'")]
    check(len(asked) == 3 and num("SELECT COUNT(*) FROM v4_tent_returns") == 3, "six looks at the tent at once settle three for the week, not more", asked)
    a.get("/battletent.php")
    check(sorted(asked) == sorted(int(r[0]) for r in sql("SELECT npcid FROM v4_tent_returns")), "and the same three when you look again")
    left = [n for n in npcs if n not in asked][0]
    p = a.get(f"/attack.php?ID={left}&again=1")[2]
    check("Nobody is asking" in p and "Start the return match" not in p, "the fourth is not asking")
    check("Nobody is asking" in a.get("/attack.php?ID=3&again=1")[2], "nor is another player")
    n = asked[0]
    stats(2, 5000)
    sql(f"UPDATE users SET hospital = 30, hp = 1 WHERE userid = {n}")
    sql("UPDATE users SET energy = 100, hp = maxhp WHERE userid = 2")
    row = sql(f"SELECT level, hp, maxhp, hospital, money FROM users WHERE userid = {n}")[0]
    p = a.get(f"/attack.php?ID={n}&again=1")[2]
    check("Start the return match" in p and "no experience" in p, "one of the three is, whatever state somebody else has left them in")
    pages = [x.get(f"/attack.php?ID={n}&again=1")[2] for x in lots]
    together(lots, lambda x, i: post(x, n, pages[i], "start", "&again=1"))
    k = kit()
    check(num("SELECT COUNT(*) FROM v4_fights WHERE state = 'on'") == 1 and one("SELECT energy FROM users WHERE userid = 2") == "50" and num("SELECT COUNT(*) FROM v4_tent_returns WHERE state = 'on'") == 1, "six windows start it once, for half the energy once")
    size = (k["d"]["strength"] * k["d"]["agility"] * k["d"]["guard"]) ** (1 / 3) / 5000
    check(1.04 < size < 1.08 and k["d"]["max"] == 300 and k["d"]["level"] == 5 and k["d"].get("again") == 1 and "habit" in k["d"], "they are your size and a little over, for this one fight", (size, k["d"]))
    sql("UPDATE v4_fights SET pace = 0.02 WHERE state = 'on'")
    play(a, n, a.get(f"/attack.php?ID={n}")[2], 3)
    check(sql(f"SELECT level, hp, maxhp, hospital, money FROM users WHERE userid = {n}")[0] == row and num("SELECT turn FROM v4_fights WHERE state = 'on'") == 3, "three rounds of it take nothing from the fighter everybody else sees")
    sql("UPDATE v4_fights SET pace = 1, d_hp = 20, kit = JSON_SET(kit, '$.a.strength', 90000000, '$.a.agility', 90000000) WHERE state = 'on'")
    was = num("SELECT money FROM users WHERE userid = 2")
    xp = one("SELECT exp FROM users WHERE userid = 2")
    for _ in range(30):                       # the last blow, from six windows, until it lands
        pages = [x.get(f"/attack.php?ID={n}")[2] for x in lots]
        if "id='mv-strike'" not in pages[0]:
            break
        out = together(lots, lambda x, i: post(x, n, pages[i], "turn", move="strike", slot="primary"))
        if num("SELECT COUNT(*) FROM v4_fights WHERE state = 'on'") == 0:
            break
    paid = num(f"SELECT paid FROM v4_tent_returns WHERE npcid = {n}")
    check(one(f"SELECT state FROM v4_tent_returns WHERE npcid = {n}") == "won" and paid == 250 and num("SELECT money FROM users WHERE userid = 2") == was + paid, "the last blow from six windows pays the prize once", (was, paid, one("SELECT money FROM users WHERE userid = 2")))
    check(sum("The return match is yours" in o for o in out) == 1 and "mark beside" in "".join(out), "and one of them says so")
    check(num("SELECT COUNT(*) FROM attacklogs WHERE stole = -2 AND result = 'won'") == 2 and one("SELECT attacking FROM users WHERE userid = 2") == "0" and one("SELECT exp FROM users WHERE userid = 2") == xp, "it is in the staff's log, leaves nobody fighting and teaches nothing")
    check(sql(f"SELECT level, hp, maxhp, hospital, money FROM users WHERE userid = {n}")[0] == row, "the fighter's own row is as it was")
    check("Nobody is asking" in a.get(f"/attack.php?ID={n}&again=1")[2], "nobody gets a second return match out of them this week")
    page = a.get("/battletent.php")[2]
    check("1 return match won" in page and "$250 paid" in page, "and there is a mark by the name")
    check(queries(page) <= 25, "in 25 questions at most", queries(page))

    n = asked[1]
    sql("UPDATE users SET energy = 100, hp = maxhp WHERE userid = 2")
    was = num("SELECT money FROM users WHERE userid = 2")
    page = start(a, n, "&again=1")
    post(a, n, page, "walk")
    check(one(f"SELECT state FROM v4_tent_returns WHERE npcid = {n}") == "lost" and num("SELECT money FROM users WHERE userid = 2") == was, "walking away from one is losing it, and pays nothing", page[-300:])
    n = asked[2]
    sql("UPDATE users SET energy = 100, hp = maxhp WHERE userid = 2")
    start(a, n, "&again=1")
    sql("UPDATE v4_fights SET kit = JSON_SET(kit, '$.d.strength', 90000000, '$.d.agility', 90000000, '$.d.guard', 90000000) WHERE state = 'on'")
    page = play(a, n, a.get(f"/attack.php?ID={n}")[2])
    check(one(f"SELECT state FROM v4_tent_returns WHERE npcid = {n}") == "lost" and one("SELECT hp FROM users WHERE userid = 2") == "0" and num("SELECT money FROM users WHERE userid = 2") <= was, "so is losing it", (sql("SELECT state, ending, turn, a_hp, d_hp FROM v4_fights ORDER BY id DESC LIMIT 1"), sql("SELECT npcid, state FROM v4_tent_returns"), sql("SELECT hospital, hp, money FROM users WHERE userid = 2"), was, page[-1500:]))
    sql("UPDATE v4_tent_returns SET week = week - 1")
    sql("UPDATE users SET hospital = 0, hp = maxhp, energy = 100 WHERE userid = 2")
    page = a.get("/battletent.php")[2]
    check("Three of them want another go" in page and num("SELECT COUNT(*) FROM v4_tent_returns WHERE state = 'asked'") == 3 and "1 return match won" in page, "another week, another three, and the mark stays")
    sql("DELETE FROM v4_tent_returns")
    sql("UPDATE users SET level = 4 WHERE userid = 2")
    check("another go" not in a.get("/battletent.php")[2] and num("SELECT COUNT(*) FROM v4_tent_returns") == 0, "nobody asks somebody below level 5")

    print("Staff")
    page = staff.get("/staff_battletent.php")[2]
    check("Habit in the ring" in page and "Let the game pick" in page and page.count("<dt>Habit</dt>") == 4, "staff see every habit and can pick one")
    form = next((f for f in re.findall(r"<form\b.*?</form>", page, re.S) if f"value='{pete}'" in f and "name='habit'" in f), "")
    hidden = dict(re.findall(r"name='([a-z_A-Z]+)' value='([^']*)'", form))
    action = re.search(r"action='([^']*)'", form)
    at = "/" + action.group(1).replace("&amp;", "&") if action else "/staff_battletent.php"
    staff.get(at, dict(hidden, money="700", habit="picker"))
    check(one(f"SELECT habit FROM v4_tent_habits WHERE npcid = {pete}") == "picker", "what they pick is kept", (at, hidden))
    page = staff.get("/staff_battletent.php")[2]
    hidden["verf"] = field(page, "verf")
    staff.get(at, dict(hidden, money="700", habit="unbeatable"))
    check(one(f"SELECT habit FROM v4_tent_habits WHERE npcid = {pete}") is None, "something that is not a habit leaves it to the game")
    for n in npcs:
        sql(f"UPDATE users SET hospital = 0, hp = maxhp WHERE userid = {n}")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8812))) as srv:
        def login(name, password):
            s = Session(srv.base)
            s.login(name, password)
            return s
        a = login("player1", "playerpass1")
        a.get("/index.php")                      # brings the database up to date
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        b, c, staff = login("player2", "playerpass2"), login("player3", "playerpass3"), login("admin", "adminpass1")
        for s in (b, c, staff):
            s.get("/index.php")
        for script in ("orders_engine.php", "orders_odds.php"):
            r = subprocess.run(["php", os.path.join(ROOT, "tests", "v4", script)], capture_output=True, text=True)
            print(r.stdout.strip())
            check(r.returncode == 0 and "Warning" not in r.stdout, f"{script} has nothing to complain about", r.stdout[-400:] + r.stderr[-400:])
        leaving(b, [login("player2", "playerpass2") for _ in range(6)])
        lots = [login("player1", "playerpass1") for _ in range(6)]
        fighting(a, b, c, lots)
        tent(a, lots, staff)
        fresh()
    with open(os.path.join(ROOT, ".smoke-server.log"), errors="replace") as f:
        said = [x for x in f if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|LMCodes fault", x)]
    check(not said, "and the server had nothing to say about any of it", said[:3])
    sql("UPDATE cron_times SET last_run = NOW()")
    print("\nAll checks of orders and the tent passed." if not failed else f"\n{failed} check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
