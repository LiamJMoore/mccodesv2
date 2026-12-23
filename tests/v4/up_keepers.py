#!/usr/bin/env python3
"""The people behind the counters: the books and the rules (up_keepers_engine.php), then the real pages, with several
browsers and several players at once.  python3 tests/v4/up_keepers.py  (needs a fresh game from tools/dev/setup.php)"""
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


def setting(name, value):
    sql(f"DELETE FROM settings WHERE conf_name = '{name}'")
    if value is not None:
        sql(f"INSERT INTO settings (conf_name, conf_value) VALUES ('{name}', '{value}')")


def fresh(money=50000):
    for t in ("v4_keepers_known", "v4_keepers_day", "v4_keepers_ties"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM inventory WHERE inv_userid IN (2, 3)")
    sql("DELETE FROM v4_heat WHERE userid IN (2, 3)")
    sql("DELETE FROM v4_chases WHERE userid IN (2, 3)")
    sql(f"UPDATE users SET money = {money}, brave = 20, maxbrave = 20, level = 10, location = 1, jail = 0, hospital = 0 WHERE userid IN (2, 3)")


def rows(table="v4_keepers_known"):
    return num(f"SELECT COUNT(*) FROM {table}")


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def held(item, uid=2):
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory v INNER JOIN items i ON i.itmid = v.inv_itemid WHERE v.inv_userid = {uid} AND i.itmname = '{item}'")


def pages(srv, s):
    fresh()
    sql("UPDATE shops SET shopKEEPER = ''")
    street = s.get("/shops.php")[2]
    check(street.count("class='minds'") == 4 and "Mr. Enoch Pike" in street and "Miss Constance Lamb" in street and "Miss Lamb and Mr. Pike" in street, "the street shows who is behind each counter, and what is between them")
    check(rows() == 0 and num("SELECT COUNT(*) FROM shops WHERE shopKEEPER <> ''") == 0, "looking at the street changes nothing")
    page = s.get("/shops.php?shop=1")[2]
    check("class='counter'" in page and "Mr. Enoch Pike" in page and "Has never seen you before" in page and "itembuy.php?ID=" in page, "inside there is somebody behind the counter, and the shelves are where they were")
    check(one("SELECT shopKEEPER FROM shops WHERE shopID = 1") == "pike", "from then on it is his shop")
    sql("UPDATE shops SET shopNAME = 'The Renamed Shop' WHERE shopID = 1")
    check("Mr. Enoch Pike" in s.get("/shops.php?shop=1")[2], "whatever staff call it")
    sql("UPDATE shops SET shopNAME = 'Pike and Daughter Pawnbrokers' WHERE shopID = 1")
    page = s.get("/shops.php?shop=4")[2]
    check("class='counter'" in page and "<b>Nobody" not in page and "&lt;b&gt;Nobody" in page and "<h4>" in page.split("class='who'")[1][:9], "a shop that staff made up has somebody too, and its name is only words")
    for do in ("talk", "news", "haggle", "back", "kept", "word", "pocket"):
        st, _, page = s.get(f"/shops.php?shop=1&do={do}")[:3]
        check(st == 200 and "class='counter'" in page and not re.search(r"Fatal|Warning|<i>Odd|\{\w+\}", page), f"asking for {do} is a whole page, with nothing typed let loose in it", re.findall(r"Fatal.*|Warning.*|\{\w+\}", page)[:2])
    check(rows() == 0, "and asking for any of them changes nothing yet")
    page = s.get("/shops.php?shop=5")[2]
    check("another city" in page and "class='counter'" not in page, "nobody talks to you from another city")
    page = s.get("/shops.php?shop=1&do=<script>&x[]=1")[2]
    check("class='counter'" in page and "<script>&" not in page and "class='doing'" not in page, "something else asked for is nothing asked for")


def buying(srv, s):
    fresh()
    stock = num("SELECT sitemID FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID WHERE sitemSHOP = 1 AND itmname = 'Clock'")
    out = act_from(s, "/shops.php?shop=1", f"/itembuy.php?ID={stock}", qty=2, quoted=1000)
    check("You bought 2 Clock" in out and held("Clock") == 2 and money() == 48000 and num("SELECT likes FROM v4_keepers_known") == 3, "buying off the shelf works as it did, and is noticed")
    page = s.get("/shops.php?shop=1&do=back")[2]
    check("name='slip' value='0'" in page and "name='quoted' value='900'" in page, "it can be brought back")
    at_once(srv, [(P1, "/shops.php?shop=1&do=back", {"slip": 0, "qty": 1, "quoted": 900})] * 5)
    check(held("Clock") == 1 and money() == 48900, "brought back from five browsers at once, one goes back and is paid for once", (held("Clock"), money()))
    sql("UPDATE v4_keepers_known SET back_day = 0")
    act(s, "/shops.php?shop=1&do=back", slip=0, qty=1, quoted=90000)
    act(s, "/shops.php?shop=1&do=back", slip=0, qty=0, quoted=900)
    act(s, "/shops.php?shop=1&do=back", slip=0, qty=50, quoted=900)
    act(s, "/shops.php?shop=2&do=back", slip=0, qty=1, quoted=900)
    check(held("Clock") == 1 and money() == 48900, "not for a price of the player's own, not fewer than one, not fifty, and not to somebody else's shop")


def act_from(s, page, path, **post):
    """press a button whose form is on another page"""
    return s.get(path, dict(post, verf=token(s, page)))[2]


def haggling(srv, s):
    fresh()
    stock = {n: int(i) for n, i in sql("SELECT itmname, sitemID FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID WHERE sitemSHOP = 1")}
    u = "/shops.php?shop=1&do=haggle"
    page = s.get(u)[2]
    check(f"value='{stock['Clock']}'" in page and f"value='{stock['Tight Thing']}'" not in page and "&lt;i&gt;Odd" in page, "the shelf is laid out for a haggle, without what has no room in its price")
    page = act(s, u, stock=stock["Clock"])
    hand = re.findall(r"name='claim' value='(\w+)'", page)
    check(len(hand) == 5 and "Take it for $1,000" in page, "five things to say, and the price on the ticket", hand)
    at_once(srv, [(P1, u, {"claim": "quiet"})] * 5)
    hag = json.loads(one("SELECT hag FROM v4_keepers_known"))
    check(len(hag["said"]) == 1 and hag["pct"] == 4, "one silence kept in five browsers is one silence", hag)
    for c in [c for c in hand if c in ("sold", "rival", "fresh")][:2]:
        page = act(s, u, claim=c)
    price = int(re.search(r"name='quoted' value='(\d+)'", page).group(1))
    check(880 <= price <= 930 and "three" not in re.sub(r"(?s).*id='doing'", "", page)[:40], "it has come down by about a tenth", price)
    act(s, u, quoted=1, take=1)
    act(s, u, quoted=price - 1, take=1)
    check(money() == 50000 and held("Clock") == 0, "a price from the browser is not a price")
    out = at_once(srv, [(P1, u, {"quoted": price, "take": 1})] * 5)
    check(sum("You bought 1 Clock" in o for o in out) == 1 and held("Clock") == 1 and money() == 50000 - price, "taken in five browsers at once, it is sold once", (held("Clock"), money()))
    check("No haggling" in act_from(s, "/shops.php?shop=1", u, stock=stock["Mug"]) and money() == 50000 - price, "and that was today's")
    two = "/shops.php?shop=2&do=haggle"
    other = num("SELECT sitemID FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID WHERE sitemSHOP = 2 AND itmname = 'Clock'")
    check("Not on the shelf" in act_from(s, "/shops.php?shop=2", two, stock=stock["Clock"]) and num("SELECT COUNT(*) FROM v4_keepers_known WHERE shop = 2") == 0, "nothing goes on this counter from another shop's shelf")
    act(s, two, stock=other)
    sql("UPDATE users SET money = 10 WHERE userid = 2")
    page = act(s, two, quoted=1000, take=1)
    check("do not have it on you" in page and money() == 10 and held("Clock") == 1, "nor out of an empty pocket")
    # the limit over a day holds for two shops at the same moment
    fresh(60000)
    for shop, st in ((1, stock["Clock"]), (2, other)):
        act(s, f"/shops.php?shop={shop}&do=haggle", stock=st)
        h = json.loads(one(f"SELECT hag FROM v4_keepers_known WHERE shop = {shop}"))
        h.update(pct=12, end="turns")
        sql(f"UPDATE v4_keepers_known SET hag = '{json.dumps(h)}' WHERE shop = {shop}")
    most = int(subprocess.run(["php", "-r", "require 'engine/helpers.php'; require 'engine/Bonus.php'; require 'engine/mods/Payday.php'; echo days_share(3.0, 10);"], cwd=ROOT, capture_output=True, text=True).stdout)
    day = num("SELECT hag_day FROM v4_keepers_known WHERE shop = 1")
    sql(f"INSERT INTO v4_keepers_day (userid, day, saved) VALUES (2, {day}, {most - 100})")
    at_once(srv, [(P1, "/shops.php?shop=1&do=haggle", {"quoted": 900, "take": 1}), (P1, two, {"quoted": 900, "take": 1})])
    check(num("SELECT saved FROM v4_keepers_day") == most and held("Clock") == 1 and money() == 59100, "with a hundred left of the day's bargains, two shops at once do not both give it", (one("SELECT saved FROM v4_keepers_day"), money()))


def talking(srv, s):
    fresh()
    u = "/shops.php?shop=2&do=talk"
    page = s.get(u)[2]
    scene = re.search(r"name='scene' value='(\w+)'", page).group(1)
    page = act(s, u, scene=scene, way=99)
    check(num("SELECT COUNT(*) FROM v4_keepers_known WHERE talk_day > 0") == 0, "an answer that is not on the page is not given")
    at_once(srv, [(P1, u, {"scene": scene, "way": w}) for w in (0, 1, 2, 0, 1)])
    likes = num("SELECT likes FROM v4_keepers_known WHERE shop = 2")
    check(num("SELECT COUNT(*) FROM v4_keepers_known") == 1 and -5 <= likes <= 9 and len(json.loads(one("SELECT heard FROM v4_keepers_known"))) == 1, "five answers at once are one answer", likes)
    check("You have had your talk today" in s.get(u)[2], "and that was the talk")
    s.get(u, {"scene": scene, "way": 0, "verf": "nonsense"})
    check(num("SELECT likes FROM v4_keepers_known WHERE shop = 2") == likes, "nothing is done for a form that is not ours")


def sleeves(srv, s):
    fresh()
    u = "/shops.php?shop=3&do=pocket"
    page = s.get(u)[2]
    ways = re.findall(r"name='when' value='(\w+)'", page)
    mug = num("SELECT sitemID FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID WHERE sitemSHOP = 3 AND itmname = 'Mug'")
    check(len(ways) == 3 and "safe" not in page.split("id='doing'")[1].split("</section>")[0], "three moments, and nothing in the page that says which", ways)
    piano = num("SELECT sitemID FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID WHERE sitemSHOP = 1 AND itmname = 'Piano'")
    act(s, u, stock=piano, when=ways[0])
    act(s, u, stock=mug, when="nonsense")
    check(num("SELECT brave FROM users WHERE userid = 2") == 20 and rows("v4_keepers_day") == 0, "a piano, and a moment that is not there, are not tried")
    # work it out as a player would, from what is lying about: whatever has a clue against it is not the one
    clues = json.loads(subprocess.run(["php", "-r", "$w = require 'engine/keepers/words.php'; echo json_encode(array_map(fn ($m) => $m[1], $w['moments']));"], cwd=ROOT, capture_output=True, text=True).stdout)
    plain = page.replace("&rsquo;", "'")
    left = [w for w in ways if not any(re.split(r"\{", c)[0][:30] in plain and re.split(r"\}", c)[-1][:40] in plain for c in clues[w])]
    check(len(left) == 1, "what is lying about leaves one", left)
    at_once(srv, [(P1, u, {"stock": mug, "when": left[0]})] * 5)
    check(held("Mug") == 1 and num("SELECT brave FROM users WHERE userid = 2") == 18, "five hands at once are one hand", (held("Mug"), one("SELECT brave FROM users WHERE userid = 2")))
    fresh()
    bad = [w for w in ways if w != left[0]][0]
    page = act(s, u, stock=mug, when=bad)
    check("Caught" in page and held("Mug") == 0 and num("SELECT barred > UNIX_TIMESTAMP() + 250000 FROM v4_keepers_known WHERE shop = 3") == 1 and num("SELECT points FROM v4_heat WHERE userid = 2") > 0, "the wrong one is being caught")
    sql("DELETE FROM v4_chases WHERE userid = 2")
    page = s.get("/shops.php?shop=3&do=talk")[2]
    check("does not speak to you" in page and "class='doings'" not in page and "itembuy.php?ID=" in page, "then there is no talk, and the shelves are still for sale")


def messages(srv, s, p2):
    fresh()
    page = act(s, "/shops.php?shop=1&do=word", carry=1)
    check("You have a message to carry" in page and one("SELECT word FROM v4_keepers_day") == "pike>lamb", "Mr. Pike has something to say to Miss Lamb")
    check("You have a message for Miss Lamb" in s.get("/shops.php")[2], "and the street says where to take it")
    act(p2, "/shops.php?shop=2&do=word", how="soft")
    act(s, "/shops.php?shop=2&do=word", how="marry")
    check(rows("v4_keepers_ties") == 0 and one("SELECT word FROM v4_keepers_day") == "pike>lamb", "nobody can deliver it for you, or in a way of their own")
    at_once(srv, [(P1, "/shops.php?shop=2&do=word", {"how": h}) for h in ("soft", "soft", "plain", "soft", "none")])
    check(num("SELECT val FROM v4_keepers_ties") in (-40 + 8, -40 - 6) or rows("v4_keepers_ties") == 1 and num("SELECT val FROM v4_keepers_ties") == -40, "delivered five times at once, it is delivered once", one("SELECT val FROM v4_keepers_ties"))
    # two players bring the last word at the same moment
    fresh()
    sql("DELETE FROM v4_wire WHERE text LIKE '%speaking again%'")
    sql("INSERT INTO v4_keepers_ties (pair, val, at) VALUES ('lamb-pike', 29, UNIX_TIMESTAMP())")
    for uid in (2, 3):
        sql(f"INSERT INTO v4_keepers_day (userid, day, word_day, word) VALUES ({uid}, 1, 1, 'pike>lamb')")
    out = at_once(srv, [(P1, "/shops.php?shop=2&do=word", {"how": "soft"}), (P2, "/shops.php?shop=2&do=word", {"how": "soft"})])
    check(sum("They are speaking" in o for o in out) == 1 and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%speaking again%'") == 1 and num("SELECT mended > 0 FROM v4_keepers_ties") == 1, "two peacemakers at once make one peace")


def off(s):
    fresh()
    setting("engine_keepers", "off")
    page, street = s.get("/shops.php?shop=1")[2], s.get("/shops.php")[2]
    stock = num("SELECT sitemID FROM shopitems si INNER JOIN items i ON i.itmid = si.sitemITEMID WHERE sitemSHOP = 1 AND itmname = 'Mug'")
    out = act_from(s, "/shops.php?shop=1", f"/itembuy.php?ID={stock}", qty=1, quoted=40)
    act_from(s, "/shops.php?shop=1", "/shops.php?shop=1&do=talk", scene="1", way=0)
    check("class='counter'" not in page and "class='minds'" not in street and "You bought 1 Mug" in out and rows() == 0, "staff can send them all home, and the shops are as they were")
    setting("engine_keepers", "")
    sql("UPDATE shops SET shopKEEPER = 'lamb' WHERE shopID = 2")
    # whatever day it is, Miss Lamb and Mr. Pike are not both off
    pages_ = [s.get(f"/shops.php?shop={n}")[2] for n in (1, 2, 3)]
    check(all("class='counter'" in p for p in pages_) and any("class='doings'" in p for p in pages_), "on an ordinary day some are in, and somebody is always behind the counter")
    setting("engine_keepers", "in")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18790))) as srv:
        s = Session(srv.base)
        check(s.login(*P1)[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
        r = subprocess.run(["php", "tests/v4/up_keepers_engine.php"], cwd=ROOT, capture_output=True, text=True)
        print((r.stdout + r.stderr).strip(), flush=True)
        check(r.returncode == 0 and "keepers done" in r.stdout, "the rules hold")
        setting("engine_keepers", "in")
        setting("engine_living", "off")
        setting("engine_weather", "clear:9999999999")
        p2 = Session(srv.base)
        p2.login(*P2)
        pages(srv, s)
        buying(srv, s)
        haggling(srv, s)
        talking(srv, s)
        sleeves(srv, s)
        messages(srv, s, p2)
        off(s)
    print("\nThere is somebody behind every counter." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
