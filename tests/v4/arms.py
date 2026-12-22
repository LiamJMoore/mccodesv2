#!/usr/bin/env python3
"""Perpetua Grist's: papers, parts, wear, repairs, giving, the wall, and the legends with their trails and claims, over the
real pages. The sums about how much a piece may be worth are in tests/v4/arms_fights.php, which this runs first.

    python3 tests/v4/arms.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)
"""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def tok(html):
    m = re.search(r"action='arms\.php[^>]*><input type='hidden' name='verf' value='([^']*)'", html)
    return m.group(1) if m else ""


def do(s, what, at="/arms.php", **more):
    """one press of a button on Grist's page; the page that comes back"""
    page = s.get(at)[2]
    return s.get(at, dict(more, do=what, verf=tok(page)))[2]


def said(html):
    m = re.search(r"class='outcome[^>]*>(.*?)</(?:section|div)>", html, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(1)).strip() if m else ""


def together(sessions, request):
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, i):
        gate.wait()
        out.append(request(s, i))
    threads = [threading.Thread(target=go, args=(s, i)) for i, s in enumerate(sessions)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def race(sessions, what, at="/arms.php", **more):
    """the same press from every login at once"""
    toks = [tok(s.get(at)[2]) for s in sessions]
    return together(sessions, lambda s, i: s.get(at, dict(more, do=what, verf=toks[i]))[2])


GUN = COAT = 0


def fresh(level=20):
    for t in ("v4_arms", "v4_arms_log", "v4_arms_smith", "v4_arms_trails", "v4_arms_claims", "v4_fights", "v4_wire", "attacklogs", "events", "inventory", "v3_travel", "v3_progress", "itemxferlogs"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE v4_arms_legends SET piece = 0, holder = 0, since = 0, safe = 0, hand = ''")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_arms_due'")
    hp = 50 + 50 * level
    sql(f"UPDATE users SET attacking = 0, hospital = 0, jail = 0, gang = 0, level = {level}, exp = 0, maxhp = {hp}, hp = {hp}, energy = 12, maxenergy = 12, will = 50, maxwill = 100, location = 1, money = 1000000, new_events = 0, laston = UNIX_TIMESTAMP(), equip_primary = 0, equip_secondary = 0, equip_armor = 0, user_level = IF(userid = 1, 2, 1)")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10")


def stack(uid, item):
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = {uid} AND inv_itemid = {item}")


def give(uid, item, n=1):
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, {uid}, {n})")


def piece(uid, item, place="bag", **more):
    cols = dict(dict(quality=50, maker="none", cond=100, fitted="", have="", name="", wins=0, past="A tale.", spot=0), **more)
    sql("INSERT INTO v4_arms (item, owner, place, born, " + ", ".join(cols) + f") VALUES ({item}, {uid}, '{place}', UNIX_TIMESTAMP(), " + ", ".join(f"'{v}'" for v in cols.values()) + ")")
    if place.startswith("equip"):
        sql(f"UPDATE users SET {place} = {item} WHERE userid = {uid}")
    return num("SELECT MAX(id) FROM v4_arms")


def arm(pid, cols):
    r = sql(f"SELECT {cols} FROM v4_arms WHERE id = {pid}")
    return r[0] if r else None


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def papers(s, more):
    print("Papers")
    fresh()
    give(2, GUN, 3)
    check("No papers" in s.get("/arms.php")[2], "what has no papers is offered")
    before = money(2)
    page = do(s, "paper", item=GUN, **{"from": "bag"})
    r = sql("SELECT id, owner, item, place, quality, cond FROM v4_arms")
    check(len(r) == 1 and r[0][1:4] == ["2", str(GUN), "bag"] and 0 <= int(r[0][4]) <= 100 and r[0][5] == "100" and stack(2, GUN) == 2 and money(2) < before, "one comes off the pile, is paid for, and is one of a kind", (r, said(page)))
    pid = int(r[0][0])
    do(s, "unpaper", piece=pid)
    check(arm(pid, "id") is None and stack(2, GUN) == 3 and num("SELECT COUNT(*) FROM v4_arms_log") == 0, "papers torn up: back on the pile, none lost")
    before = money(2)
    race(more, "paper", item=GUN, **{"from": "bag"})
    n = num("SELECT COUNT(*) FROM v4_arms")
    check(1 <= n <= 3 and n + stack(2, GUN) == 3, "from several logins at once, pieces and pile still add up", (n, stack(2, GUN)))
    sql("DELETE FROM v4_arms")
    sql("DELETE FROM inventory")
    give(2, GUN, 1)
    race(more, "paper", item=GUN, **{"from": "bag"})
    check(num("SELECT COUNT(*) FROM v4_arms") == 1 and stack(2, GUN) == 0, "and the last one becomes one piece")
    pid = num("SELECT id FROM v4_arms")
    race(more, "unpaper", piece=pid)
    check(num("SELECT COUNT(*) FROM v4_arms") == 0 and stack(2, GUN) == 1, "and goes back once")
    food = num("SELECT itmid FROM items WHERE weapon = 0 AND armor = 0 LIMIT 1")
    give(2, food)
    page = do(s, "paper", item=food, **{"from": "bag"})
    check(num("SELECT COUNT(*) FROM v4_arms") == 0 and stack(2, food) == 1, "nothing but weapons and armour", said(page))
    do(s, "paper", item=COAT, **{"from": "bag"})
    do(s, "paper", item=GUN, **{"from": "equip_primary"})
    check(num("SELECT COUNT(*) FROM v4_arms") == 0, "nor what you do not have, nor what you do not wear")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    do(s, "paper", item=GUN, **{"from": "bag"})
    check(num("SELECT COUNT(*) FROM v4_arms") == 0 and stack(2, GUN) == 1, "without the money it stays on the pile")
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    s.get("/arms.php", {"do": "paper", "item": GUN, "from": "bag"})
    s.get("/arms.php", {"do": "paper", "item": GUN, "from": "bag", "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_arms") == 0, "no token, no papers")


def wearing(s, more):
    print("Wearing it, beside things off the pile")
    fresh()
    give(2, GUN, 2)
    pid = piece(2, GUN, cond=60)
    do(s, "wear", piece=pid, slot="equip_primary")
    check(arm(pid, "place") == ["equip_primary"] and num("SELECT equip_primary FROM users WHERE userid = 2") == GUN and stack(2, GUN) == 2, "in the hand, and the pile is as it was")
    inv = num("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    page = s.get("/inventory.php")[2]
    check(f"arms.php?piece={pid}" in page and "Condition 60" in page, "the inventory knows which one it is")
    bag = re.search(r"name='verf' value='([^']*)'", page).group(1)
    s.get(f"/equip_weapon.php?ID={inv}", {"type": "equip_primary", "verf": bag})
    check(arm(pid, "place, cond") == ["bag", "60"] and num("SELECT equip_primary FROM users WHERE userid = 2") == GUN and stack(2, GUN) == 1, "a plain one takes its place, and the piece is in the bag as itself", (arm(pid, "place, cond"), stack(2, GUN)))
    do(s, "wear", piece=pid, slot="equip_primary")
    check(stack(2, GUN) == 2 and arm(pid, "place") == ["equip_primary"], "and the other way round")
    bag = re.search(r"name='verf' value='([^']*)'", s.get("/inventory.php")[2]).group(1)
    s.get("/unequip.php?type=equip_primary", {"verf": bag})
    check(arm(pid, "place") == ["bag"] and stack(2, GUN) == 2 and num("SELECT equip_primary FROM users WHERE userid = 2") == 0, "taking it off makes no second one")
    do(s, "wear", piece=pid, slot="equip_primary")
    do(s, "wear", piece=pid, slot="equip_secondary")
    check(sql("SELECT equip_primary, equip_secondary FROM users WHERE userid = 2")[0] == ["0", str(GUN)], "it changes hands, and is in one of them")
    do(s, "wear", piece=pid, slot="equip_armor")
    do(s, "wear", piece=pid, slot="money")
    other = piece(3, COAT)
    do(s, "wear", piece=other, slot="equip_armor")
    check(num("SELECT equip_armor FROM users WHERE userid = 2") == 0 and arm(other, "owner, place") == ["3", "bag"], "not on your back, nor in your wallet, nor somebody else's")
    together(more, lambda x, i: do(x, "down", piece=pid) if i % 2 else do(x, "wear", piece=pid, slot="equip_primary"))
    where = arm(pid, "place")[0]
    slots = sql("SELECT equip_primary, equip_secondary FROM users WHERE userid = 2")[0]
    check(stack(2, GUN) == 2 and slots == [str(GUN) if where == "equip_primary" else "0", str(GUN) if where == "equip_secondary" else "0"], "on and off at once from several logins, it is in one place", (where, slots, stack(2, GUN)))


def bench(s, more):
    print("Parts, repairs and names")
    fresh()
    pid = piece(2, GUN, cond=40)
    page = s.get(f"/arms.php?piece={pid}")[2]
    q = re.search(r"(\d+) queries", page)
    check(q is None or int(q.group(1)) <= 24, "the bench keeps to 24 queries", q and q.group(1))
    before = money(2)
    race(more, "fit", piece=pid, part="heron")
    paid = before - money(2)
    check(arm(pid, "fitted, have") == ["heron", "heron"] and paid > 0 and num("SELECT COUNT(*) FROM v4_arms") == 1, "a part goes on once", (arm(pid, "fitted, have"), paid))
    one_price = paid
    do(s, "unfit", piece=pid, where="front")
    do(s, "fit", piece=pid, part="heron")
    check(before - money(2) == one_price and arm(pid, "fitted") == ["heron"], "off and on again costs nothing")
    page = do(s, "fit", piece=pid, part="hush")
    check(arm(pid, "fitted") == ["heron"] and "under the counter" in said(page), "some she keeps for people she knows", said(page))
    do(s, "fit", piece=pid, part="silk")
    do(s, "fit", piece=pid, part="nothing")
    check(arm(pid, "fitted") == ["heron"], "a coat's lining does not go in a gun")
    rough = piece(2, GUN, quality=5)
    for part in ("heron", "bone", "plain"):
        do(s, "fit", piece=rough, part=part)
    check(arm(rough, "fitted")[0].count(",") == 1, "a rough one takes two")
    do(s, "clean", piece=pid)
    do(s, "clean", piece=rough)
    do(s, "clean", piece=pid)
    check(arm(pid, "cond") == ["48"], "one cleaning a day", arm(pid, "cond"))
    before = money(2)
    race(more, "service", piece=pid)
    paid = before - money(2)
    check(arm(pid, "cond") == ["100"] and paid > 0 and num("SELECT regard FROM v4_arms_smith WHERE userid = 2") == 1, "put in order, paid for once", (paid, one("SELECT regard FROM v4_arms_smith WHERE userid = 2")))
    page = do(s, "name", piece=pid, name="<b>Aunt</b> & \"Co\"")
    check("<b>Aunt</b> &" not in page and "&lt;b&gt;Aunt" in page and arm(pid, "name") != [""], "a name is only words", arm(pid, "name"))
    do(s, "name", piece=pid, name="x" * 30)
    check("x" * 25 not in arm(pid, "name")[0], "and no longer than the brass")
    page = do(s, "wipe", piece=pid)
    check(arm(pid, "name") != [""], "only staff can take it off for you")
    sql(f"UPDATE v4_arms SET cond = 0 WHERE id = {pid}")
    before = money(2)
    do(s, "unpaper", piece=pid)
    check(arm(pid, "id") is None and stack(2, GUN) == 1 and money(2) < before, "tearing up papers does not wash off the wear")


def giving(s, s3, more):
    print("Giving, showing and the wall")
    fresh()
    pid = piece(2, GUN, name="Auntie", wins=7)
    race(more, "give", piece=pid, who="player2")
    check(arm(pid, "owner, name, wins") == ["3", "Auntie", "7"] and num("SELECT COUNT(*) FROM itemxferlogs") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 1, "given once, history and all", arm(pid, "owner, name, wins"))
    do(s, "give", piece=pid, who="player1")
    check(arm(pid, "owner") == ["3"], "and not again by somebody who has not got it")
    do(s3, "hang", piece=pid, spot=9)
    do(s3, "hang", piece=pid, spot=3)
    check(arm(pid, "place, spot") == ["wall", "3"], "hung up")
    b = piece(3, GUN)
    do(s3, "hang", piece=b, spot=3)
    check(arm(b, "place") == ["bag"], "one to a hook")
    page = s.get("/arms.php?wall=3")[2]
    check("Auntie" in page and "Take it down" not in page and "arms.php?wall=3" in s.get("/home.php?u=3")[2], "a visitor sees it and can only look")
    do(s, "down", "/arms.php", piece=pid)
    check(arm(pid, "place") == ["wall"], "and not touch")
    do(s3, "wear", piece=pid, slot="equip_primary")
    check(arm(pid, "place") == ["wall"], "it comes down before it is carried")
    do(s3, "sit", "/arms.php?tab=wall")
    do(s3, "sit", "/arms.php?tab=wall")
    check(num("SELECT will FROM users WHERE userid = 3") == 52, "one evening a day with the old ones", one("SELECT will FROM users WHERE userid = 3"))
    # one of these is what she wants to see, whatever day it is
    many = [piece(2, GUN, fitted=f) for f in ("heron,bone", "stub,cork,plain", "maw,ballast,hard", "hush,slow")] + [piece(2, COAT, fitted=f) for f in ("soot,gone,loose", "studs,slate,high", "slate")]
    m = re.search(r"id='show' name='piece'><option value='(\d+)'", s.get("/arms.php")[2])
    before = money(2)
    race(more, "show", piece=m.group(1) if m else many[0])
    got = money(2) - before
    check(m is not None and 0 < got < 2000 and num("SELECT regard FROM v4_arms_smith WHERE userid = 2") == 2, "she pays once a day to see what she asked for", (got, m and m.group(1)))


def fights(s):
    print("In a fight")
    fresh()
    sql("UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = 2")
    gun = piece(2, GUN, "equip_primary", name="Second Opinion")
    coat = piece(2, COAT, "equip_armor")
    theirs = piece(3, GUN, "equip_primary")
    page = s.get("/attack.php?ID=3")[2]
    check("Second Opinion" in page, "the face-off calls it by its name")

    def post(page, what, **more):
        data = {k: (re.search(rf"name='{k}' value='([^']*)'", page) or [0, ""])[1] for k in ("verf", "fight", "turn")}
        return s.get("/attack.php?ID=3", dict(data, do=what, **more))[2]
    page = post(page, "start")
    check(96 <= int(arm(gun, "cond")[0]) < 100, "starting a fight wears your things", arm(gun, "cond"))
    check(arm(theirs, "cond") == ["100"], "and not theirs")
    for _ in range(30):
        if "value='mug'" in page:
            break
        page = post(page, "turn", move="strike", slot="primary")
    check(num("SELECT COUNT(*) FROM v4_arms WHERE wins > 0") == 0, "nothing is won until it is over")
    post(page, "finish", how="leave")
    check(arm(gun, "wins") == ["1"] and arm(coat, "wins") == ["1"] and num(f"SELECT COUNT(*) FROM v4_arms_log WHERE piece = {gun} AND what = 'beat' AND whom = 3") == 1, "the win is on record")
    heat = s.get(f"/arms.php?piece={gun}")[2]
    check("beat <a href='viewuser.php?u=3'>" in heat, "and can be read there")


def legends(s, s3, more):
    print("Legends")
    fresh()
    at = "/arms.php?tab=legends"
    do(s, "follow", at, legend="word")
    check(num("SELECT COUNT(*) FROM v4_arms_trails") == 0, "she does not talk to just anybody")
    sql("INSERT INTO v4_arms_smith (userid, regard) VALUES (2, 10), (3, 10)")
    do(s, "follow", at, legend="nothing")
    race(more, "follow", at, legend="word")
    check(sql("SELECT userid, legend, step, state FROM v4_arms_trails") == [["2", "word", "1", "on"]], "one trail")
    page = do(s, "step", at, step=1)
    check(num("SELECT step FROM v4_arms_trails") == 1, "no step before its time", said(page))
    sql("UPDATE v4_arms_trails SET progress = target")
    race(more, "step", at, step=1)
    check(num("SELECT step FROM v4_arms_trails") == 2 and num("SELECT opens > UNIX_TIMESTAMP() + 3600 FROM v4_arms_trails") == 1, "a step is taken once, and the next word takes hours")
    sql("UPDATE v4_arms_trails SET progress = target")
    do(s, "step", at, step=2)
    check(num("SELECT step FROM v4_arms_trails") == 2, "and cannot be hurried")
    sql("UPDATE v4_arms_trails SET opens = UNIX_TIMESTAMP() - 10")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_arms_due'")
    together(more, lambda x, i: x.get("/arms.php")[0])
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Grist has word%'") == 1, "she sends for you once", one("SELECT COUNT(*) FROM events WHERE evUSER = 2"))
    do(s, "step", at, step=2)
    sql("UPDATE v4_arms_trails SET opens = 0")
    do(s, "step", at, step=3)
    check(num("SELECT step FROM v4_arms_trails") == 3, "the choice has to be made")
    do(s, "choose", at, way="b")
    do(s, "choose", at, way="a")
    check(one("SELECT way FROM v4_arms_trails") == "b", "and is made once")
    sql("UPDATE v4_arms_trails SET progress = target")
    do(s, "step", at, step=3)
    r = sql("SELECT step, stat, city, debt, debt_at > UNIX_TIMESTAMP() + 86400 FROM v4_arms_trails")[0]
    check(r[0] == "4" and r[1] == "city" and r[2] != "1" and r[3:] == ["b", "1"], "the next word is from another city, and the choice will come back", r)
    do(s, "step", at, step=4)
    check(num("SELECT step FROM v4_arms_trails") == 4, "you have to go there")
    sql(f"UPDATE users SET location = {r[2]} WHERE userid = 2")
    do(s, "step", at, step=4)
    sql("UPDATE v4_arms_trails SET opens = 0, progress = target, debt_at = 1")
    do(s, "claim", at, legend="word")
    check(num("SELECT holder FROM v4_arms_legends WHERE legend = 'word'") == 0, "no claim before the end of the trail")
    do(s, "step", at, step=5)
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_arms_due'")
    s.get("/arms.php")
    check(num("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%leaned on%'") == 1 and one("SELECT debt FROM v4_arms_trails") == "", "days later, somebody remembers")
    race(more, "claim", at, legend="word")
    r = sql("SELECT id, owner, legend FROM v4_arms")
    check(len(r) == 1 and r[0][1:] == ["2", "word"] and num("SELECT holder FROM v4_arms_legends WHERE legend = 'word'") == 2, "found once, by one player", r)
    pid = int(r[0][0]) if r else 0
    do(s, "give", piece=pid, who="player2")
    do(s, "unpaper", piece=pid)
    check(arm(pid, "owner") == ["2"] and stack(2, num(f"SELECT item FROM v4_arms WHERE id = {pid}")) == 0, "it cannot be given away or turned into a plain one")
    do(s, "wear", piece=pid, slot="equip_primary")
    check(arm(pid, "place") == ["equip_primary"] and "The Last Word" in s.get("/inventory.php")[2], "it can be carried")

    print("Claims")
    sql("INSERT INTO v4_arms_trails (userid, legend, state, step) VALUES (3, 'word', 'ready', 5)")
    hand = dict(h1="s", h2="s", h3="s", h4="s", h5="s")
    do(s3, "claim", at, legend="word", **hand)
    check(num("SELECT COUNT(*) FROM v4_arms_claims") == 0, "a new holder is left in peace")
    sql("UPDATE v4_arms_legends SET safe = 0")
    do(s3, "claim", at, legend="word", h1="s", h2="z")
    check(num("SELECT COUNT(*) FROM v4_arms_claims") == 0, "five moves, of the four there are")
    before = money(3)
    threes = [Session(s3.base) for _ in range(4)]
    [x.login("player2", "playerpass2") for x in threes]
    race(threes, "claim", at, legend="word", **hand)
    stake = before - money(3)
    check(num("SELECT COUNT(*) FROM v4_arms_claims") == 1 and stake > 0 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%laid a claim%'") == 1, "one claim, one stake, one letter", stake)
    page = s.get(at)[2]
    check("player2 has laid a claim" in page and "sssss" not in page and "class='cards'" not in page, "the holder is not shown the hand")
    do(s, "letgo", at, legend="word")
    check(num("SELECT holder FROM v4_arms_legends WHERE legend = 'word'") == 2, "nor may they drop it and run")
    # strike beats a weak spot, five times over; the claim is turned over at the holder's word, once
    race(more, "answer", at, now=1, h1="a", h2="a", h3="a", h4="a", h5="a")
    check(one("SELECT state FROM v4_arms_claims") == "took" and arm(pid, "owner, place") == ["3", "bag"] and num("SELECT equip_primary FROM users WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM v4_arms") == 1, "a better hand takes it off them, out of their hand", (one("SELECT state FROM v4_arms_claims"), arm(pid, "owner, place")))
    check(num("SELECT COUNT(*) FROM v4_arms_log WHERE what = 'took'") == 1 and num("SELECT rest > UNIX_TIMESTAMP() + 500000 FROM v4_arms_trails WHERE userid = 2") == 1, "it is written down once, and the loser waits a week")
    sql("UPDATE v4_arms_legends SET safe = 0")
    sql("UPDATE v4_arms_trails SET rest = 0 WHERE userid = 2")
    do(s3, "answer", at, h1="h", h2="h", h3="h", h4="h", h5="h")
    do(s, "claim", at, legend="word", **hand)
    sql("UPDATE v4_arms_claims SET due = 5 WHERE state = 'open'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_arms_due'")
    together(more, lambda x, i: x.get("/index.php")[0])
    check(num("SELECT COUNT(*) FROM v4_arms_claims WHERE state = 'held'") == 1 and arm(pid, "owner") == ["3"] and num("SELECT COUNT(*) FROM v4_arms_log WHERE what = 'held'") == 1, "a hand left with Grist answers while its owner is away", sql("SELECT state, answer FROM v4_arms_claims"))
    check("Hands turned over lately" in s.get(at)[2], "and both hands can be read afterwards")
    sql("UPDATE users SET laston = 1000 WHERE userid = 3")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_arms_due'")
    s.get("/index.php")
    check(num("SELECT holder FROM v4_arms_legends WHERE legend = 'word'") == 0 and arm(pid, "place") == ["gone"], "somebody who stays away for two weeks loses it to the city", (arm(pid, "owner, place"),))


def main():
    global GUN, COAT
    print("Sums")
    r = subprocess.run(["php", os.path.join(ROOT, "tests", "v4", "arms_fights.php"), "800"], capture_output=True, text=True)
    for line in r.stdout.splitlines():
        if line.startswith(("ok ", "FAIL")):
            check(line.startswith("ok"), line[6:])
    check(r.returncode == 0 and "arning" not in r.stdout + r.stderr, "the sums ran to the end", r.stdout[-300:] + r.stderr[-200:])
    GUN = num("SELECT itmid FROM items WHERE weapon > 5 AND armor = 0 ORDER BY weapon, itmid LIMIT 1 OFFSET 3")
    COAT = num("SELECT itmid FROM items WHERE armor > 0 AND weapon = 0 ORDER BY armor, itmid LIMIT 1")
    if not GUN or not COAT:
        sql("INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) VALUES (1, 'Test Revolver', '', 5000, 2000, 1, 0, '', 0, '', 0, '', 30, 0), (1, 'Test Overcoat', '', 5000, 2000, 1, 0, '', 0, '', 0, '', 0, 12)")
        GUN = GUN or num("SELECT itmid FROM items WHERE itmname = 'Test Revolver'")
        COAT = COAT or num("SELECT itmid FROM items WHERE itmname = 'Test Overcoat'")
    with Server(int(os.environ.get("MCC_TEST_PORT", "8850"))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        s3 = Session(srv.base)
        s3.login("player2", "playerpass2")
        more = [Session(srv.base) for _ in range(5)]
        [x.login("player1", "playerpass1") for x in more]
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        papers(s, more)
        wearing(s, more)
        bench(s, more)
        giving(s, s3, more)
        fights(s)
        legends(s, s3, more)
    print("All good." if not failed else f"{failed} failed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
