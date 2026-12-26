#!/usr/bin/env python3
"""The modern things: what they are worth and where they come from (goods_data.php), how a game that was running before
them gets them once and keeps what its staff have done, and then buying, making and finding them on the real pages, with
several browsers at once.  python3 tests/v4/up_goods.py  (reinstalls the game it is run in, with --world)"""
import html
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, config, sql  # noqa: E402

failed = 0
P1, P2 = ("player1", "playerpass1"), ("player2", "playerpass2")        # users 2 and 3
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE)"
QUESTIONS = 13


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r and r[0][0] != "NULL" else None


def num(q):
    return int(float(one(q) or 0))


def php(*args):
    r = subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")
    return r.stdout + r.stderr


def tool(*args):
    return php("tests/v4/goods_tool.php", *map(str, args))


def item(name):
    return num(f"SELECT MIN(itmid) FROM items WHERE itmname = '{name}'")


def line(shop, name):
    return num(f"SELECT MIN(sitemID) FROM shopitems JOIN shops ON shopID = sitemSHOP JOIN items ON itmid = sitemITEMID WHERE shopNAME = '{shop}' AND itmname = '{name}'")


def holds(name, uid=2):
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory JOIN items ON itmid = inv_itemid WHERE inv_userid = {uid} AND itmname = '{name}'")


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def everything():
    """the whole of what the step may touch, told by names, so that it does not matter what number anything got"""
    return {
        "things": sorted(map(tuple, sql("SELECT itmname, COALESCE(itmtypename, '?'), itmdesc, itmbuyprice, itmsellprice, itmbuyable, weapon, armor, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3 FROM items LEFT JOIN itemtypes ON itmtypeid = itmtype"))),
        "kinds": sorted(map(tuple, sql("SELECT itmtypename FROM itemtypes"))),
        "shops": sorted(map(tuple, sql("SELECT shopNAME, shopDESCRIPTION, shopLOCATION FROM shops"))),
        "shelves": sorted(map(tuple, sql("SELECT shopNAME, itmname FROM shopitems JOIN shops ON shopID = sitemSHOP JOIN items ON itmid = sitemITEMID"))),
        "recipes": sorted(map(tuple, sql("SELECT r.name, m.itmname, r.result_qty, r.min_level, r.cost, r.enabled, p.itmname, k.qty FROM v3_recipes r JOIN items m ON m.itmid = r.result_item JOIN v3_recipe_parts k ON k.recipe = r.id JOIN items p ON p.itmid = k.item"))),
    }


def changed(a, b):
    return {k: (sorted(set(a[k]) - set(b[k]))[:3], sorted(set(b[k]) - set(a[k]))[:3]) for k in a if a[k] != b[k]}


def at_once(*jobs):
    gate = threading.Barrier(len(jobs))
    out = [None] * len(jobs)

    def go(i, job):
        gate.wait()
        out[i] = job()
    ts = [threading.Thread(target=go, args=x) for x in enumerate(jobs)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def data():
    global failed
    r = php("tests/v4/goods_data.php")
    print(r, end="")
    failed += r.count("FAIL  ")
    check(r.count("ok    ") + r.count("FAIL  ") == QUESTIONS and "Fatal" not in r, "every question about the things was asked", r[-400:])


def upgrade(srv, w):
    fresh = everything()
    there = [r[0] for r in fresh["things"]]
    check(all(there.count(i[1]) == 1 for i in w["items"].values()), "a new city has them from the start, one of each")
    six = [Session(srv.base) for _ in range(6)]
    for i, x in enumerate(six):
        x.login(*(P1, P2)[i % 2])
    anyone = six[0]

    # ---- an ordinary game from before
    tool("strip")
    before = everything()
    check(item("Cheeky Kebab") == 0 and len(before["shops"]) == len(fresh["shops"]) - len(w["shops"]) and "390" not in one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'").split(","), "a game from before the step has none of it", (len(before["shops"]), len(fresh["shops"])))
    pages = at_once(*[lambda x=x: x.get("/index.php") for x in six])
    after = everything()
    # on a slow machine those who wait longer than MCC_SCHEMA_WAIT are asked to come back, and nobody gets half a game
    check(any(p[0] == 200 for p in pages) and all(p[0] == 200 or (p[0] == 503 and "Nearly ready" in p[2]) for p in pages) and changed(fresh, after) == {}, "six people arrive at once: the game brings itself up to date, once, and is what a new one is", [p[0] for p in pages] + [changed(fresh, after)])
    check(all(x.get("/index.php")[0] == 200 for x in six), "and whoever was asked to come back gets in")
    check(num("SELECT COUNT(*) FROM settings WHERE conf_name = 'engine_schema_steps'") == 1 and one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'").split(",").count("390") == 1, "and remembers that it has")
    said = tool("step")
    check(said == "" and changed(after, everything()) == {}, "started a second time it does nothing", (said, changed(after, everything())))
    sql(f"DELETE FROM shopitems WHERE sitemITEMID IN ({item('Plinth Buds')}, {item('Quenby Bed')})")
    sql(f"DELETE FROM v3_recipe_parts WHERE item = {item('Mystery Cable')}")
    sql("DELETE FROM items WHERE itmname IN ('Quenby Bed', 'Plinth Buds')")
    tool("step")
    check(changed(after, everything()) == {}, "stopped half way and started again, it does the other half", changed(after, everything()))
    sql("DELETE FROM shopitems WHERE sitemITEMID = %d" % item("Quenby Bed"))
    sql("DELETE FROM items WHERE itmname = 'Quenby Bed'")
    anyone.get("/index.php")
    check(item("Quenby Bed") == 0, "but what staff throw out afterwards stays out")

    # ---- a game whose staff have been busy
    tool("strip")
    food = num("SELECT itmtype FROM items WHERE itmname = 'Jam Doughnut'")
    sql(f"UPDATE itemtypes SET itmtypename = 'Groceries' WHERE itmtypeid = {food}")
    vesper, carrow = one("SELECT cityname FROM cities WHERE cityid = 3"), one("SELECT cityname FROM cities WHERE cityid = 11")
    sql("UPDATE cities SET cityname = 'New Vesper' WHERE cityid = 3")
    sql("UPDATE cities SET cityid = 77, cityname = 'Elsewhere' WHERE cityid = 11")
    sql(f"INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) VALUES ({food}, 'Nearly Cola', 'Staff made this one.', 5, 900, 1, 0, '', 0, '', 0, '', 0, 0), ({food}, 'cheeky kebab', 'And this.', 70, 20, 1, 0, '', 0, '', 0, '', 0, 0), ({food}, 'The Drawer', 'Worth a fortune here.', 0, 5000000, 0, 0, '', 0, '', 0, '', 0, 0)")
    sql("INSERT INTO shops (shopLOCATION, shopNAME, shopDESCRIPTION) VALUES (6, 'Thumbs Up', 'A hitch-hiking supplies shop.')")
    sql("UPDATE items SET itmbuyprice = 7777 WHERE itmname = 'Jam Doughnut'")
    mine = everything()
    said = tool("step")
    now = everything()
    check(said == "" and all(set(mine[k]) <= set(now[k]) for k in mine), "nothing that staff have made, renamed or priced is touched", (said, changed(mine, now)))
    check(num("SELECT COUNT(*) FROM itemtypes WHERE itmtypename = 'Food and Drink'") == 0 and num("SELECT itmtype FROM items WHERE itmname = 'Nearly Bread'") == food, "food goes under what staff call food now")
    check(num("SELECT shopLOCATION FROM shops WHERE shopNAME = 'Maison Nigel'") == 3, "a city with a new name still gets its shop")
    check(num("SELECT COUNT(*) FROM shops WHERE shopNAME = 'Quenby of Carrow'") == 0 and item("Quenby Perpetual") > 0 and num("SELECT COUNT(*) FROM shopitems LEFT JOIN shops ON shopID = sitemSHOP LEFT JOIN items ON itmid = sitemITEMID WHERE shopID IS NULL OR itmid IS NULL") == 0, "a city that has gone gets none, and nothing is left on a shelf that is not there")
    check(num("SELECT COUNT(*) FROM items WHERE itmname = 'Nearly Cola'") == 1 and line("Nearly Local", "Nearly Cola") == 0 and line("Nearly Local", "Nearly Bread") > 0, "staff's own thing of the same name is not doubled, nor sold by a shop that would buy it back for more")
    check(num(f"SELECT COUNT(*) FROM shopitems WHERE sitemITEMID = {item('cheeky kebab')}") == 1 and num(f"SELECT itmbuyprice FROM items WHERE itmid = {item('cheeky kebab')}") == 70, "one that is sensibly priced is sold, at staff's price")
    check(num("SELECT COUNT(*) FROM shops WHERE shopNAME = 'Thumbs Up'") == 1 and num("SELECT COUNT(*) FROM shopitems JOIN shops ON shopID = sitemSHOP WHERE shopNAME = 'Thumbs Up'") == 0, "staff's own shop of the same name keeps its own shelves")
    check(num("SELECT COUNT(*) FROM v3_recipes WHERE name = 'The Drawer Everybody Has'") == 0 and num("SELECT COUNT(*) FROM v3_recipes WHERE name = 'A Quorum of Gnomes'") == 1, "a recipe that would make money out of staff's prices is not brought")
    loops = sql("SELECT itmname FROM shopitems JOIN items ON itmid = sitemITEMID WHERE itmbuyable = 1 AND itmsellprice >= itmbuyprice")
    check(loops == [], "nothing on any shelf sells for what it costs", loops)

    # ---- somebody's own game, and an empty one
    tool("strip")
    sql("DELETE FROM items WHERE itmname IN ('The Drawer')")
    sql("UPDATE items SET itmname = CONCAT('Zz ', itmname)")
    theirs = everything()
    tool("step")
    check(changed(theirs, everything()) == {}, "a game with a city of its own is left alone", changed(theirs, everything()))
    sql("UPDATE items SET itmname = SUBSTRING(itmname, 4)")
    sql("CREATE TABLE goods_kept AS SELECT * FROM items")
    sql("DELETE FROM items")
    tool("step")
    check(num("SELECT COUNT(*) FROM items") == 0 and num("SELECT COUNT(*) FROM shops WHERE shopNAME = 'Nearly Local'") == 0, "and so is an empty one, which is about to be filled")
    sql("INSERT INTO items SELECT * FROM goods_kept")
    sql("DROP TABLE goods_kept")

    # ---- as it was
    sql("UPDATE cities SET cityid = 11, cityname = '%s' WHERE cityid = 77" % carrow)
    sql(f"UPDATE cities SET cityname = '{vesper}' WHERE cityid = 3")
    sql(f"UPDATE itemtypes SET itmtypename = 'Food and Drink' WHERE itmtypeid = {food}")
    sql(f"DELETE FROM shopitems WHERE sitemITEMID = {item('cheeky kebab')}")
    sql("DELETE FROM items WHERE itmname IN ('Nearly Cola', 'cheeky kebab')")
    sql("DELETE FROM shops WHERE shopNAME = 'Thumbs Up'")
    sql("UPDATE items SET itmbuyprice = %d WHERE itmname = 'Jam Doughnut'" % [int(r[3]) for r in fresh["things"] if r[0] == "Jam Doughnut"][0])
    tool("strip")
    anyone.get("/index.php")
    check(changed(fresh, everything()) == {}, "put back as it was, it gets the lot", changed(fresh, everything()))


def pages(srv, s, w):
    wrong, seen = [], 0
    for city, name, says, stock in w["shops"]:
        sql(f"UPDATE users SET location = {city}, level = 60, money = 100000000 WHERE userid = 2")
        shop = num(f"SELECT shopID FROM shops WHERE shopNAME = '{name}'")
        code, _, page = s.get(f"/shops.php?shop={shop}")[:3]
        if code != 200 or re.search(BAD, page) or says not in html.unescape(page):
            wrong.append(name)
        for key in stock:
            seen += 1
            _, title, _, _, desc, _ = w["items"][key]
            if title not in page or desc not in html.unescape(page):
                wrong.append(f"{name}: {title}")
    check(not wrong and seen > 150, "every new shop opens, and shows everything on its shelves with its own words", wrong[:8])
    s.get("/shops.php")
    art = php("-r", "require 'engine/ItemArt.php'; foreach (array_keys(MCC_ITEM_MODERN) as $k) { $x = @simplexml_load_string(\"<svg xmlns:xlink='x'>\" . item_art_draw($k, 1) . '</svg>'); if ($x === false || str_contains($x->asXML(), 'NAN') || str_contains($x->asXML(), \"fill=''\")) { echo $k, ' '; } }")
    check(art == "", "every new drawing draws", art)


def buying(srv, s):
    sql("UPDATE users SET location = 2, level = 60, money = 100000 WHERE userid IN (2, 3)")
    sql("DELETE FROM inventory WHERE inv_userid IN (2, 3)")
    row = line("Elbow Grease Grill", "Large Doner With Everything")
    path = f"/itembuy.php?ID={row}"
    shop = "/shops.php?shop=%d" % num("SELECT shopID FROM shops WHERE shopNAME = 'Elbow Grease Grill'")
    page = s.get(shop)[2]
    form = re.search(r"<form[^>]*itembuy\.php\?ID=%d'.*?</form>" % row, page, re.S)
    quoted = int(re.search(r"name='quoted' value='(\d+)'", form.group(0)).group(1)) if form else 0
    base = num("SELECT itmbuyprice FROM items WHERE itmname = 'Large Doner With Everything'")
    check(form is not None and .5 * base < quoted < 2 * base, "the counter shows a price", quoted)

    def buy(sess=s, where=path, **post):
        return sess.get(where, dict({"verf": token(sess.get(shop)[2]), "qty": 1, "quoted": quoted}, **post))[2]
    buy(quoted=1)
    check(money() == 100000 and holds("Large Doner With Everything") == 0, "a price made up in the browser buys nothing")
    for qty in (0, "x", 10 ** 12, "1 OR 1"):
        buy(qty=qty)
    check(money() == 100000 and holds("Large Doner With Everything") == 0, "nor does none of it, a word, or more than there is money in the world")
    buy(qty=-5, quoted=0)
    check(holds("Large Doner With Everything") * base * .5 < 100000 - money(), "and less than none never brings money in", (holds("Large Doner With Everything"), money()))
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    buy(where="/itembuy.php?ID=%d" % line("Quenby of Carrow", "One Ninth of a Jet"), quoted=0)
    buy(where="/itembuy.php?ID=%d" % line("Nearly Local", "Bag for Life"), quoted=0)
    buy(where="/itembuy.php?ID=99999999", quoted=0)
    buy(where="/itembuy.php?ID=1%20OR%201", quoted=0, verf="wrong")
    check(money() == 100000 and num("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2") == 0, "nor can anything be had over the counter of another city, or without the page's own token")
    found = item("Gribbly With No Name")
    sql(f"INSERT INTO shopitems (sitemSHOP, sitemITEMID) SELECT shopID, {found} FROM shops WHERE shopNAME = 'Elbow Grease Grill'")
    buy(where="/itembuy.php?ID=%d" % line("Elbow Grease Grill", "Gribbly With No Name"), quoted=0)
    sql(f"DELETE FROM shopitems WHERE sitemITEMID = {found}")
    check(money() == 100000 and holds("Gribbly With No Name") == 0, "what is only found cannot be bought, even off a shelf it was put on by mistake")
    buy(qty=2, quoted=0)
    paid = 100000 - money()
    check(holds("Large Doner With Everything") == 2 and 0 < paid < 5 * base, "two are bought at the price of two", paid)

    # money for one, and two browsers that both want it
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    each = paid // 2
    sql(f"UPDATE users SET money = {int(each * 1.5)} WHERE userid = 2")
    two = []
    for _ in range(2):
        x = Session(srv.base)
        x.login(*P1)
        two.append((x, token(x.get(shop)[2])))
    at_once(*[lambda x=x, t=t: x.get(path, {"verf": t, "qty": 1, "quoted": 0}) for x, t in two])
    check(holds("Large Doner With Everything") == 1 and 0 <= money() < each, "two browsers, and money for one: one doner", (holds("Large Doner With Everything"), money()))

    # eaten, it does what it says and no more
    sql("UPDATE users SET energy = 1, maxenergy = 100, hp = 1, maxhp = 200, brave = 1, maxbrave = 50 WHERE userid = 2")
    inv = num("SELECT inv_id FROM inventory WHERE inv_userid = 2 LIMIT 1")
    use = [(x, token(x.get("/inventory.php")[2])) for x, _ in two]
    at_once(*[lambda x=x, t=t: x.get(f"/itemuse.php?ID={inv}", {"verf": t}) for x, t in use])
    e, hp, brave = map(int, sql("SELECT energy, hp, brave FROM users WHERE userid = 2")[0])
    check(holds("Large Doner With Everything") == 0 and 17 <= e < 30 and 51 <= hp < 90 and brave <= 2, "eaten from two browsers at once, it is eaten once, and gives no brave", (e, hp, brave, holds("Large Doner With Everything")))


def odd(srv, s):
    """what staff can do to a shop, and a player to a page"""
    nasty = "<script>alert(1)</script> & 'Nigel'"
    shop = num("SELECT shopID FROM shops WHERE shopNAME = 'Nearly Local'")
    sql("UPDATE users SET location = 1, money = 100000 WHERE userid = 2")
    keep = sql("SELECT itmname, itmdesc FROM items WHERE itmid = %d" % item("Nearly Bread"))[0]
    i = item("Nearly Bread")
    esc = nasty.replace("'", "''")
    sql(f"UPDATE items SET itmname = '{esc}', itmdesc = '{esc}' WHERE itmid = {i}")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({i}, 2, 1)")
    got = [s.get(p)[2] for p in (f"/shops.php?shop={shop}", "/craft.php", "/inventory.php", "/tip.php", f"/iteminfo.php?ID={i}")]
    check(all("<script>alert(1)" not in g and not re.search(BAD, g) for g in got) and "&lt;script&gt;" in got[0], "a name with a script in it is a name", [n for n, g in enumerate(got) if "<script>alert(1)" in g or re.search(BAD, g)])
    sql("UPDATE items SET itmname = '%s', itmdesc = '%s' WHERE itmid = %d" % (keep[0], keep[1].replace("'", "''"), i))
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    sql("CREATE TABLE goods_shelf AS SELECT * FROM shopitems WHERE sitemSHOP = %d" % shop)
    sql(f"DELETE FROM shopitems WHERE sitemSHOP = {shop}")
    code, _, page = s.get(f"/shops.php?shop={shop}")[:3]
    check(code == 200 and "Nearly Local" in page and not re.search(BAD, page), "with nothing on its shelves a shop is still a shop")
    sql("INSERT INTO shopitems SELECT * FROM goods_shelf")
    sql("DROP TABLE goods_shelf")


def making(srv, s, w):
    recipe = num("SELECT id FROM v3_recipes WHERE name = 'The Drawer Everybody Has'")
    parts = [int(r[0]) for r in sql(f"SELECT item FROM v3_recipe_parts WHERE recipe = {recipe}")]
    sql("UPDATE users SET level = 60, money = 1000, location = 1 WHERE userid = 2")
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    page = s.get("/craft.php")[2]
    check("Allen Key of Unknown Origin</b>, dug out of <a href='tip.php'>the Tip</a> (The builders&rsquo; heap)" in page, "the workshop says which heap the last piece of a set is in")
    s.get("/craft.php", {"recipe": recipe, "times": 1, "verf": token(page)})
    check(holds("The Drawer") == 0 and money() == 1000, "with nothing in your hands nothing is made, whatever the form says")
    for p in parts:
        sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({p}, 2, 1)")
    two = []
    for _ in range(2):
        x = Session(srv.base)
        x.login(*P1)
        two.append((x, token(x.get("/craft.php")[2])))
    at_once(*[lambda x=x, t=t: x.get("/craft.php", {"recipe": recipe, "times": 1, "verf": t}) for x, t in two])
    fee = num(f"SELECT cost FROM v3_recipes WHERE id = {recipe}")
    left = num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid IN ({','.join(map(str, parts))})")
    check((holds("The Drawer"), left, money()) == (1, 0, 1000 - fee), "one set of parts and two browsers: one drawer, one fee, no parts left", (holds("The Drawer"), left, money()))


def finding(srv, s, w):
    own = json.loads(php("-r", "require 'engine/mods/Tip.php'; echo json_encode(MCC_TIP_LOCAL);"))
    wrong = []
    for heap, names in enumerate(own):
        got = tool("dig", 2, heap, 3).split("\n")[:3]
        if any(g not in names for g in got):
            wrong.append((heap, got))
    check(not wrong, "at the bottom of every heap are the things that are its own", wrong)
    names = "', '".join(own[2])
    sql(f"UPDATE items SET itmname = CONCAT('Zz ', itmname) WHERE itmname IN ('{names}')")
    got = tool("dig", 2, 2, 2).split("\n")[:2]
    sql("UPDATE items SET itmname = SUBSTRING(itmname, 4) WHERE itmname LIKE 'Zz %'")
    check(len(got) == 2 and all(g.strip("- ") and g not in own[2] for g in got), "a game without them finds something else there", got)
    sql("DELETE FROM v4_tip_days")
    sql("UPDATE users SET energy = 100, maxenergy = 100, location = 1 WHERE userid = 2")
    page = s.get("/tip.php")[2]
    s.get("/tip.php", {"heap": 77, "seen": 0, "verf": token(page)})
    check(num("SELECT COALESCE(SUM(digs), 0) FROM v4_tip_days") == 0 and num("SELECT energy FROM users WHERE userid = 2") >= 99, "a heap made up in the browser is not there")


def main():
    c = config()
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
    check("Ready-made city" in r and "Installed a fresh game" in r, "the game installs with the whole city in it", r)
    w = json.loads(php("-r", "echo json_encode(require 'engine/world/more/modern.php');"))
    data()
    with Server(int(os.environ.get("MCC_TEST_PORT", 18790))) as srv:
        upgrade(srv, w)
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
        s = Session(srv.base)
        s.login(*P1)
        for medal in ("shop_10", "crafted_1"):                                   # their prizes would muddle the money below
            sql(f"INSERT IGNORE INTO v3_achievements (userid, ach, earned) VALUES (2, '{medal}', 1), (3, '{medal}', 1)")
        pages(srv, s, w)
        buying(srv, s)
        odd(srv, s)
        making(srv, s, w)
        finding(srv, s, w)
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
