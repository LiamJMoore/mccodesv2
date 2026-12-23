#!/usr/bin/env python3
"""Lost bags in the tunnels, the museum's directions, its swap board and visiting shows: the rules (up_relics_engine.php),
then the real pages, with several browsers and several players at once.  python3 tests/v4/up_relics.py  (needs a fresh game from tools/dev/setup.php)"""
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
P1, P2, P3 = ("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3")        # users 2, 3 and 4


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def token(sess, path):
    m = re.search(r"name='verf' value='([^']+)'", sess.get(path)[2])
    return m.group(1) if m else ""


def act(sess, path, **post):
    return sess.get(path, dict(post, verf=token(sess, path)))[2]


def at_once(srv, jobs):
    """each (who, path, form) from a browser of its own, all sent at the same moment"""
    ready = []
    for who, path, form in jobs:
        s = Session(srv.base)
        s.login(*who)
        ready.append((s, path, form, token(s, path)))
    gate, out = threading.Barrier(len(ready)), []

    def go(s, path, form, t):
        gate.wait()
        out.append(s.get(path, dict(form, verf=t))[2])
    ts = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def q(v):
    return "'" + json.dumps(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def way(danger="", find="none", what=0, lost=0):
    return {"look": 0, "long": False, "danger": danger, "find": find, "what": what, "miss": "smell", "lost": lost, "signs": {"sound": ["quiet", 0], "smell": ["old", 1], "draught": ["steady", 0]}}


def below(ways, uid=2, bag=None, **row):
    """put a player on a trip we know the inside of"""
    r = dict(live=1, city=1, level=10, trouble="'gas'", step=50, depth=2, oil=8, knocks=0, heard=0, kit="''", bag=q(bag or {"money": 500, "relics": []}), trail=q([["", 0, "none"], ["", 0, "scrap"]]))
    r.update(row)
    sql(f"INSERT IGNORE INTO v4_under (userid, day, ways, bag, trail) VALUES ({uid}, CURDATE(), '[]', '[]', '[]')")
    sql(f"UPDATE v4_under SET ways = {q(ways)}, " + ", ".join(f"`{k}` = {v}" for k, v in r.items()) + f" WHERE userid = {uid}")


def clean():
    sql("UPDATE users SET level = 10, money = 1000, energy = 100, maxenergy = 100, hp = 100, maxhp = 100, hospital = 0, jail = 0, location = 1 WHERE userid IN (2, 3, 4)")
    for t in ("v4_under_bags", "v4_under_chalk", "v4_relics", "v4_museum_offers", "v4_museum_sets", "v4_museum_loans"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM events")                                     # the rules, tested before, told people things too
    sql("DELETE FROM v4_residents")                               # and brought a resident to town, who would use the board
    sql("DELETE FROM v3_perk_uses WHERE perk = 'lost_bag'")


def lost_bags(srv, s, p2):
    clean()
    below([way("gas")], depth=5, knocks=1, bag={"money": 900, "relics": []}, uid=3)
    page = act(p2, "/under.php", do="go", way=0, step=50)
    bag = sql("SELECT id, owner, depth, money, state FROM v4_under_bags")
    check("Carried out" in page and "Your name is in the flap" in page and len(bag) == 1 and bag[0][1:] == ["3", "6", "900", "lying"], "the tunnels beat a player: the bag lies where they fell", bag)
    sql("UPDATE users SET hospital = 0 WHERE userid = 3")
    check("Still there, as far as anybody knows" in p2.get("/under.php")[2], "and they can see that it does")
    bid = num("SELECT id FROM v4_under_bags")

    # two players come to it at the same moment
    below([way("", "scrap", 2000, 1)], depth=4)
    below([way("", "scrap", 2000, 1)], depth=4, uid=4)
    at_once(srv, [(P1, "/under.php", {"do": "go", "way": 0, "step": 50}), (P3, "/under.php", {"do": "go", "way": 0, "step": 50})])
    bags = {int(u): json.loads(b) for u, b in sql("SELECT userid, bag FROM v4_under WHERE userid IN (2, 4)")}
    has = [u for u in bags if bags[u].get("lost")]
    worth = {u: bags[u]["money"] + (bags[u]["lost"]["money"] if bags[u].get("lost") else 0) for u in bags}
    check(len(has) == 1 and num(f"SELECT finder FROM v4_under_bags WHERE id = {bid}") == has[0] and worth == {2: 2500, 4: 2500}, "two players come across one bag at once: one has it, and both have found the same amount", bags)
    # hand it on, whoever had it, so that the rest is about player1
    sql(f"UPDATE v4_under_bags SET state = 'lying', finder = 0, cut = 0 WHERE id = {bid}")
    sql("DELETE FROM v3_perk_uses WHERE perk = 'lost_bag'")
    below([way("", "scrap", 2000, 1)], depth=4)
    page = act(s, "/under.php", do="go", way=0, step=50)
    check("Somebody&#039;s bag" in page and "It says <b>player2</b>" in page and "$1,100 of scrap" in page, "the finder reads the name in it")
    act(s, "/under.php", do="back", bag=bid)
    check(one("SELECT state FROM v4_under_bags") == "carried" and num("SELECT money FROM users WHERE userid = 2") == 1000, "nothing can be done with it before the walk out")
    page = act(s, "/under.php", do="leave", step=51)
    check("This is not your bag" in page and one("SELECT state FROM v4_under_bags") == "held" and num("SELECT money FROM users WHERE userid = 2") == 2600, "at the grating they are asked, and only their own scrap is paid")
    sql("UPDATE v4_under SET trips = 0 WHERE userid = 2")
    page = act(s, "/under.php", do="enter")
    check(num("SELECT live FROM v4_under WHERE userid = 2") == 0 and num("SELECT money FROM users WHERE userid = 2") == 2600, "there is no going down again without an answer")
    s.get("/under.php", {"do": "keep", "bag": bid})
    act(p2, "/under.php", do="keep", bag=bid)
    check(one("SELECT state FROM v4_under_bags") == "held", "a post without the page's token, or from somebody else, decides nothing")
    at_once(srv, [(P1, "/under.php", {"do": "back" if i % 2 else "keep", "bag": bid}) for i in range(6)])
    state = one("SELECT state FROM v4_under_bags")
    a, b = num("SELECT money FROM users WHERE userid = 2"), num("SELECT money FROM users WHERE userid = 3")
    check((state, a, b) in (("back", 2900, 1600), ("kept", 3500, 1000)), "kept and handed back from six browsers at once: one of the two, once", (state, a, b))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%the bag you lost under%'") == 1, "and its owner hears which, once")

    sql("UPDATE v4_under_bags SET state = 'held', relic = 'eye', money = 0, cut = 0")
    page = act(s, "/under.php", do="back", bag=bid)
    check("Handed in" in page and num("SELECT qty FROM v4_relics WHERE userid = 3 AND relic = 'eye'") == 1 and num("SELECT COALESCE(SUM(qty), 0) FROM v4_relics WHERE userid = 2") == 0, "a relic handed in goes to the one who lost it")
    at_once(srv, [(P2, "/under.php", {"do": "thank", "bag": bid})] * 4)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%You gave them their bag back%'") == 1, "thanks are heard once")

    below([way("", "scrap", 100, 1)], depth=4)
    page = act(s, "/under.php", do="chalk", mark="<b>", step=50)
    check(num("SELECT COUNT(*) FROM v4_under_chalk") == 0, "chalk writes nothing that is not on the list")
    act(s, "/under.php", do="chalk", mark="good", step=50)
    below([way()], depth=4, uid=4)
    p3 = Session(srv.base)
    p3.login(*P3)
    page = p3.get("/under.php")[2]
    check("<q>Something good was here</q>" in page and "player1" in page[page.index("class='chalked'"):page.index("class='ways")], "the next player through reads it, and who wrote it")
    sql("UPDATE v4_under SET live = 0")


def board(srv, s, p2):
    clean()
    t = "/museum.php?t=trade"
    sql("INSERT INTO v4_relics (userid, relic, qty, shown) VALUES (3, 'chip', 1, 1), (2, 'eye', 1, 1), (4, 'eye', 1, 0), (2, 'token', 1, 0)")
    act(s, t, do="board", relic="token", want="chip")
    s.get(t, {"do": "board", "relic": "eye", "want": "chip"})
    check(num("SELECT COUNT(*) FROM v4_museum_offers") == 0, "your only one does not go on the board, nor anything without the page's token")
    at_once(srv, [(P2, t, {"do": "board", "relic": "chip", "want": "eye"})] * 5)
    check(num("SELECT COUNT(*) FROM v4_museum_offers WHERE receiver = 0") == 1, "a spare put up from five browsers at once is up once")
    o = num("SELECT id FROM v4_museum_offers")
    page = s.get("/museum.php")[2]
    check("House chip is on the swap board, for your Glass eye" in page and "find=chip#board" in page, "the gap in the case says that somebody has it, and for what")
    page = s.get(t + "&find=chip")[2]
    check(f"id='swap-{o}'" in page and "You need this" in page and f"id='swap-{o}'" not in p2.get(t)[2] and f"id='down-{o}'" in p2.get(t)[2], "the one who needs it can swap there and then, the one who offers it can take it down")
    act(p2, t, do="swap", offer=o)
    act(s, t, do="down", offer=o)
    check(one("SELECT state FROM v4_museum_offers") == "open", "and neither can do the other's part")
    at_once(srv, [(P1, t, {"do": "swap", "offer": o})] * 3 + [(P3, t, {"do": "swap", "offer": o})] * 3)
    r = {(int(u), k): int(n) for u, k, n in sql("SELECT userid, relic, qty FROM v4_relics WHERE relic IN ('chip', 'eye')")}
    won = [u for u in (2, 4) if r.get((u, "chip"), 0) == 1]
    lost = 4 if won == [2] else 2
    check(len(won) == 1 and r[(won[0], "eye")] == 0 and r[(lost, "eye")] == 1 and r[(3, "chip")] == 0 and r[(3, "eye")] == 1 and num("SELECT receiver FROM v4_museum_offers") == won[0], "two players say yes at once, three browsers each: one swap, both halves", r)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%took your offer: House chip for Glass eye%'") == 1, "and whoever put it up is told")

    sql("UPDATE v4_relics SET qty = 1 WHERE relic IN ('chip', 'eye')")
    sql("DELETE FROM v4_museum_offers")
    sql("INSERT INTO v4_museum_offers (sender, receiver, `give`, want, at) VALUES (3, 0, 'chip', 'eye', UNIX_TIMESTAMP()), (3, 0, 'chip', 'token', UNIX_TIMESTAMP())")
    a, b = [int(x[0]) for x in sql("SELECT id FROM v4_museum_offers ORDER BY id")]
    before = sql("SELECT relic, SUM(qty) FROM v4_relics WHERE relic IN ('chip', 'eye', 'token') GROUP BY relic ORDER BY relic")
    at_once(srv, [(P1, t, {"do": "swap", "offer": b}), (P3, t, {"do": "swap", "offer": a}), (P1, t, {"do": "swap", "offer": a}), (P2, t, {"do": "down", "offer": a})])
    check(num("SELECT qty FROM v4_relics WHERE userid = 3 AND relic = 'chip'") == 0 and num("SELECT COUNT(*) FROM v4_museum_offers WHERE state = 'accepted'") == 1
          and before == sql("SELECT relic, SUM(qty) FROM v4_relics WHERE relic IN ('chip', 'eye', 'token') GROUP BY relic ORDER BY relic"), "one spare up for two different things goes once, and no relic appears or is lost", sql("SELECT id, state, receiver FROM v4_museum_offers"))


def cases(srv, s, p2):
    clean()
    sql("INSERT INTO v4_relics (userid, relic, qty, shown) SELECT 2, r, 1, 1 FROM (SELECT 'token' r UNION SELECT 'punch' UNION SELECT 'sign' UNION SELECT 'lantern' UNION SELECT 'watch') x")
    sql("INSERT INTO v4_relics (userid, relic, qty, shown) VALUES (2, 'eye', 5, 0), (2, 'valve', 0, 1), (2, 'headset', 0, 1), (2, 'coin', 0, 1), (2, 'book', 0, 1)")
    sql("INSERT INTO v4_museum_sets (setkey, userid, at) VALUES ('line', 2, 1700000000)")
    page = s.get("/museum.php")[2]
    order = re.findall(r"id='case-(\w+)'", page)
    check(order[0] == "wire" and order[-1] == "line" and len(order) == 8 and "One piece to go: Cipher wheel" in page, "the case with one piece to go stands first, the finished one last", order)
    named = {k: v for k, v in re.findall(r"id='case-(\w+)'.*?under <b>(.*?)</b>", page, re.S)}
    cities = [x[0] for x in sql("SELECT cityname FROM cities ORDER BY cityid")]
    sets = ["line", "dry", "stage", "mint", "saints", "wire", "ring", "zoo"]
    check(all(named[k] == cities[sets.index(k) % len(cities)] for k in sets[1:]), "every case that is not full names the city to look under", named)
    money = num("SELECT money FROM users WHERE userid = 2")
    asked = re.search(r"would like a spare <b>(.*?)</b>", page).group(1)
    at_once(srv, [(P1, "/museum.php", {"do": "lend", "set": "line"})] * 5)
    paid = num("SELECT money FROM users WHERE userid = 2") - money
    check(paid in (500, 1875) and num("SELECT COUNT(*) FROM v4_museum_loans") == 1 and num("SELECT SUM(qty) FROM v4_relics WHERE userid = 2") == 9, "a spare sent to the show from five browsers at once goes once and is paid once", paid)
    page = s.get("/museum.php")[2]
    check("Lent from this case" in page and asked + ", to &quot;" in page and "id='lend-line'" not in page, "the plaque has a line about it, and the show has had its one")
    page = p2.get("/museum.php?u=2")[2]
    check("The cases of" in page and "Lent from this case" in page and page.count("class='case'") == 2 and "Glass eye" not in page and "action='museum.php" not in page, "anybody can walk round them, and sees only what is on display")
    check("museum.php?u=2" in p2.get("/viewuser.php?u=2")[2] and "No such cases" in p2.get("/museum.php?u=999999")[2], "from the profile, and nobody's cases are nobody's")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18790))) as srv:
        s = Session(srv.base)
        check(s.login(*P1)[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
        r = subprocess.run(["php", "tests/v4/up_relics_engine.php"], cwd=ROOT, capture_output=True, text=True)
        print((r.stdout + r.stderr).strip(), flush=True)
        check(r.returncode == 0 and "relics done" in r.stdout, "the rules hold")
        p2 = Session(srv.base)
        p2.login(*P2)
        lost_bags(srv, s, p2)
        board(srv, s, p2)
        cases(srv, s, p2)
    print("\nLost bags, the swap board and the museum's guide work." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
