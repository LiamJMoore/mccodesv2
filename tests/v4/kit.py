#!/usr/bin/env python3
"""A player's kit: the figure and what is on it, trying things on, the bag with three hundred kinds in it, selling and sending
several at once, stars, and the page about one item. All over the real pages, without JavaScript.

    python3 tests/v4/kit.py        (needs a fresh game from tools/dev/setup.php; port from MCC_TEST_PORT)
"""
import gzip
import os
import re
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


def num(q):
    r = sql(q)
    return int(r[0][0]) if r and r[0][0] != "NULL" else 0


def said(html):
    m = re.search(r"class='outcome[^>]*>(.*?)</(?:section|div)>", html, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(1))).strip() if m else ""


def tok(html):
    m = re.search(r"name='verf' value='([^']*)'", html)
    return m.group(1) if m else ""


def post(s, data, at="/inventory.php"):
    """data may hold several of one name, as pairs"""
    pairs = list(data.items()) if isinstance(data, dict) else list(data)
    return s.get(at, pairs + [("verf", tok(s.get("/inventory.php")[2]))])[2]


def picks(ids, **more):
    return [("pick[]", i) for i in ids] + list(more.items())


def tiles(html):
    m = re.search(r"<ul class='tiles[^>]*>(.*?)</ul>", html, re.S)
    return re.findall(r"<li data-k='(\d+)' data-w='(\d+)' data-n='(\d+)' data-i='(\d+)'.*?<b>(.*?)</b>", m.group(1) if m else html, re.S)


def stack(item, user=2):
    return num(f"SELECT COALESCE(MIN(inv_id), 0) FROM inventory WHERE inv_userid = {user} AND inv_itemid = {item}")


def has(item, user=2):
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = {user} AND inv_itemid = {item}")


def hours(page):
    m = re.search(r"name='hours' value='(\d+)'|value='(\d+)'[^>]*name='hours'", page)
    return (m.group(1) or m.group(2)) if m else 0


def give(item, qty, user=2):
    sql(f"DELETE FROM inventory WHERE inv_userid = {user} AND inv_itemid = {item}")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, {user}, {qty})")
    return stack(item, user)


def make(name, buy=100, sell=50, weapon=0, armor=0, buyable=1, effect="", kind=1):
    on = 1 if effect else 0
    sql("INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) "
        f"VALUES ({kind}, '{name}', '', {buy}, {sell}, {buyable}, {on}, '{effect}', 0, '', 0, '', {weapon}, {armor})")
    return num(f"SELECT MAX(itmid) FROM items WHERE itmname = '{name}'")


def together(sessions, request):
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, i):
        gate.wait()
        out.append(request(s, i))
    threads = [threading.Thread(target=go, args=(s, i)) for i, s in enumerate(sessions)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def figure(s, more):
    poor, good, coat = make("Kit Stick", weapon=6), make("Kit Cudgel", weapon=60), make("Kit Greatcoat", armor=40)
    sql("UPDATE users SET equip_primary = 0, equip_secondary = 0, equip_armor = 0 WHERE userid = 2")
    page = s.get("/inventory.php")[2]
    src = re.search(r"kitart\.php\?k=me[^'\"]*", page)
    check(src and page.count("Nothing</") >= 3 or page.count("Nothing") >= 3, "with nothing on, the figure stands beside three empty places")
    bare = src.group(0) if src else ""
    code, head, art = s.get("/" + bare.replace("&amp;", "&"))
    check(code == 200 and head["Content-Type"].startswith("image/svg") and art.count("<") > 40, "the figure is a drawing", (code, art[:200]))

    a, b, c = give(poor, 1), give(good, 1), give(coat, 1)
    page = s.get("/inventory.php?slot=equip_primary")[2]
    part = page[page.find("id='slot'"):]
    part = part[:part.find("</section>")]
    check("Kit Stick" in part and "Kit Cudgel" in part and "Kit Greatcoat" not in part, "a weapon place offers the weapons you own and no coats")
    check(part.find("Kit Cudgel") < part.find("Kit Stick"), "best first")
    said_ = post(s, {"wear": a, "slot": "equip_primary"}, "/inventory.php?do=wear")
    check(num("SELECT equip_primary FROM users WHERE userid = 2") == poor and has(poor) == 0, "one press puts it on", said(said_))
    page = s.get("/inventory.php?slot=equip_primary")[2]
    m = re.search(r"Kit Cudgel.*?class='chg([^']*)'(.*?)</li>", page, re.S)
    n = [int(x.replace(",", "")) for x in re.findall(r"\d[\d,]*", re.sub(r"<[^>]+>|&\w+;|&#\d+;", " ", m.group(2)))] if m else []
    check(m and "up" in m.group(1) and len(n) >= 2 and n[1] > n[0], "and says what the next one would change, now and then", (m and m.group(0)[:300], n))
    post(s, {"wear": b, "slot": "equip_primary"}, "/inventory.php?do=wear")
    check(num("SELECT equip_primary FROM users WHERE userid = 2") == good and has(poor) == 1, "putting on another gives the first one back")
    post(s, {"wear": c, "slot": "equip_primary"}, "/inventory.php?do=wear")
    check(num("SELECT equip_primary FROM users WHERE userid = 2") == good and has(coat) == 1, "a coat cannot be carried as a weapon")
    post(s, {"wear": c}, "/inventory.php?do=bag")
    check(num("SELECT equip_armor FROM users WHERE userid = 2") == coat, "and goes on from the bag in one press")
    page = s.get("/inventory.php")[2]
    now = re.search(r"kitart\.php\?k=me[^'\"]*", page).group(0)
    check(now != bare, "the figure changes with what is on it")
    s.get("/inventory.php?do=wear", {"wear": stack(poor), "slot": "equip_secondary"})
    check(num("SELECT equip_secondary FROM users WHERE userid = 2") == 0, "nothing moves without a token")

    # the same press from several browsers at once
    a = give(poor, 1)
    all_ = [s] + more
    toks = [tok(x.get("/inventory.php")[2]) for x in all_]
    together(all_, lambda x, i: x.get("/inventory.php?do=wear", {"wear": a, "slot": "equip_secondary", "verf": toks[i]}))
    check(num("SELECT equip_secondary FROM users WHERE userid = 2") == poor and has(poor) == 0, "pressed five times at once, one goes on and none is made", has(poor))
    theirs = give(good, 1, 3)
    post(s, {"wear": theirs, "slot": "equip_secondary"}, "/inventory.php?do=wear")
    check(has(good, 3) == 1 and num("SELECT equip_secondary FROM users WHERE userid = 2") == poor, "somebody else's things stay theirs")


def bag(s):
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    short = 300 - num("SELECT COUNT(*) FROM items")
    if short > 0:
        sql("INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) "
            f"SELECT 1 + seq % 3, CONCAT('Kit Spare Thing Number ', seq), '', 100, 50 + seq, 1, 0, '', 0, '', 0, '', IF(seq % 3 = 0, seq, 0), IF(seq % 3 = 1, seq, 0) FROM seq_1_to_{short}")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) SELECT itmid, 2, 1 + itmid % 7 FROM items")
    total = num("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2")
    for at in ("/inventory.php", "/inventory.php?slot=equip_primary", "/inventory.php?slot=equip_armor&all=1", f"/inventory.php?ID={stack(1)}", "/inventory.php?pick=1", "/iteminfo.php?ID=1"):
        s.get(at)
        page = s.get(at)[2]
        size = len(gzip.compress(page.encode("latin-1"), 6))
        q = re.search(r"(\d+) queries", page)
        check(size <= 24000 and (q is None or int(q.group(1)) <= 24) and "Warning" not in page, f"with {total} kinds, {at} keeps to its budget", (size, q and q.group(0)))
        if at == "/inventory.php":
            check(q is not None, "and the count of queries can be read", page[-600:])
    seen, at, pages = [], "/inventory.php", 0
    while at and pages < 12:
        page = s.get(at)[2]
        seen += [t[3] for t in tiles(page)]
        nxt = re.search(r"<a [^>]*class='[^']*next[^']*'[^>]*>|<a [^>]*from=\d+[^>]*>[^<]* more</a>", page)
        href = re.search(r"href='([^'#]*)", nxt.group(0)).group(1).replace("&amp;", "&") if nxt else ""
        at, pages = "/" + href if href else "", pages + 1
    check(len(seen) == total and len(set(seen)) == total, "page after page, every kind is there once", (len(seen), len(set(seen)), total, pages))
    code, _, bare = s.get("/inventory.php?tiles=1")
    check(code == 200 and len(tiles(bare)) == total and "<form" not in bare and "<html" not in bare, "the whole bag can be fetched as bare tiles", (len(tiles(bare)), total))

    name = sql("SELECT itmname FROM items WHERE itmid = 1")[0][0]
    got = tiles(s.get("/inventory.php?q=" + name.lower().replace(" ", "+"))[2])
    check(got and all(name.lower() in t[4].lower() for t in got), "search finds by name, whatever the case", got[:3])
    page = s.get("/inventory.php?q=%3Cscript%3Ealert(1)%3C/script%3E'%22")[2]
    check(not tiles(page) and "<script>alert(1)" not in page, "and shows nothing, safely, for nonsense")
    kind = tiles(s.get("/inventory.php")[2])[0][0]
    got = tiles(s.get(f"/inventory.php?kind={kind}")[2])
    check(got and {t[0] for t in got} == {kind}, "a kind shows only that kind")
    for sort, col in (("worth", 1), ("number", 2), ("new", 3)):
        got = [int(t[col]) for t in tiles(s.get(f"/inventory.php?sort={sort}")[2])]
        check(got and got == sorted(got, reverse=True), f"sorted by {sort}", got[:8])


def stars(s):
    thing = make("Kit Keepsake")
    inv = give(thing, 4)
    money = num("SELECT money FROM users WHERE userid = 2")
    post(s, {"star": 1, "item": thing}, "/inventory.php?do=star")
    check(num(f"SELECT COUNT(*) FROM v4_kit_stars WHERE userid = 2 AND item = {thing}") == 1, "a thing can be starred")
    for path, data in ((f"/itemsell.php?ID={inv}", {"qty": 1}), (f"/itemsend.php?ID={inv}", {"qty": 1, "user": 3}), (f"/imadd.php?ID={inv}", {"QTY": 1, "price": 10, "currency": "money"})):
        s.get(path, dict(data, verf=tok(s.get(path)[2])))
        s.get(path, dict(data, verf=tok(s.get("/inventory.php")[2])))
    post(s, picks([inv], go="sell", sure=1, much="all"))
    post(s, picks([inv], go="send", sure=1, much="all", user=3))
    check(has(thing) == 4 and num("SELECT money FROM users WHERE userid = 2") == money, "and then is not sold, sent or listed, one at a time or several", has(thing))
    check([t[3] for t in tiles(s.get("/inventory.php?kind=-1")[2])] == [str(inv)], "the starred ones can be looked at by themselves")
    sql("INSERT IGNORE INTO v3_stalls (userid, name, opened) VALUES (2, 'Kit Stall', 1)")

    def offer():
        page = s.get("/auction.php")[2]
        s.get("/auction.php", {"do": "list", "inv": inv, "qty": 1, "start": 100, "hours": hours(page), "verf": tok(page[page.find("sell-form") - 300:])})
        page = s.get("/stall.php?mine")[2]
        s.get("/stall.php?mine", {"do": "add", "inv": inv, "qty": 1, "price": 100, "verf": tok(page)})
        return has(thing)
    check(offer() == 4, "nor auctioned, nor put on a stall", has(thing))
    post(s, {"star": 0, "item": thing}, "/inventory.php?do=star")
    check(offer() == 2, "with the star off it goes to both", has(thing))
    post(s, picks([inv], go="sell", sure=1, much="all"))
    check(has(thing) == 0, "and sells")


def several(s, more):
    a, b, c = make("Kit Tin One", sell=100), make("Kit Tin Two", sell=200), make("Kit Tin Three", sell=300)
    ids = [give(a, 5), give(b, 1), give(c, 3)]
    sql("DELETE FROM inventory WHERE inv_userid = 3")
    page = post(s, picks(ids, go="sell", much="all"))
    check("id='sure'" in page and has(a) == 5 and has(b) == 1, "selling several asks first", said(page))
    page = post(s, picks(ids, go="send", much="spare", user="player2"))
    check("id='sure'" in page and "player2" in page and has(a) == 5, "so does sending")
    events = num("SELECT COUNT(*) FROM events WHERE evUSER = 3")
    page = post(s, picks(ids, go="send", much="spare", user=3, sure=1))
    check((has(a), has(b), has(c)) == (1, 1, 1) and (has(a, 3), has(b, 3), has(c, 3)) == (4, 0, 2), "all but one of each goes to the other player", said(page))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == events + 1, "who is told once")
    page = post(s, picks([stack(a)], go="send", much="all", user=2, sure=1))
    check(has(a) == 1, "you cannot send to yourself", said(page))
    page = post(s, picks([stack(a)], go="send", much="all", user="nobody at all", sure=1))
    check(has(a) == 1, "nor to nobody", said(page))
    theirs = stack(a, 3)
    page = post(s, picks([theirs, 999999999, "x"], go="sell", much="all", sure=1))
    check(has(a, 3) == 4, "nor sell what is not yours", said(page))
    s.get("/inventory.php", picks([stack(a)], go="sell", much="all", sure=1))
    check(has(a) == 1, "nor sell without a token")
    many = [r[0] for r in sql("SELECT inv_id FROM inventory WHERE inv_userid = 2 ORDER BY inv_id LIMIT 26")]
    before = num("SELECT SUM(inv_qty) FROM inventory WHERE inv_userid = 2")
    page = post(s, picks(many, go="sell", much="all", sure=1))
    check(len(many) == 26 and num("SELECT SUM(inv_qty) FROM inventory WHERE inv_userid = 2") == before, "twenty six kinds are too many at once", said(page))

    # five browsers press yes on the same sale
    ids = [give(a, 5), give(b, 2)]
    sql(f"DELETE FROM itemselllogs WHERE isUSER = 2 AND isITEM IN ({a}, {b})")
    money = num("SELECT money FROM users WHERE userid = 2")
    all_ = [s] + more
    toks = [tok(x.get("/inventory.php")[2]) for x in all_]
    together(all_, lambda x, i: x.get("/inventory.php?do=sure", picks(ids, go="sell", much="all", sure=1, verf=toks[i])))
    paid = num("SELECT money FROM users WHERE userid = 2") - money
    log = sql(f"SELECT COUNT(*), COALESCE(SUM(isTOTALPRICE), 0), COALESCE(SUM(isQTY), 0) FROM itemselllogs WHERE isUSER = 2 AND isITEM IN ({a}, {b})")[0]
    check(has(a) + has(b) == 0 and log[0] == "2" and log[2] == "7" and paid == int(log[1]) and paid > 0, "pressed five times at once, it is sold once and paid once", (paid, log))


def about(s):
    lone = make("Kit Lonely Thing", buyable=0)
    page = s.get(f"/iteminfo.php?ID={lone}")[2]
    check("Kit Lonely Thing" in page and "No shop sells it" in page and "Nobody is selling one" in page, "a thing from nowhere says so")
    part = make("Kit Loose Part", buy=70, sell=30)
    made = make("Kit Made Blade", weapon=25)
    shop, name, here = sql("SELECT shopID, shopNAME, shopLOCATION FROM shops ORDER BY shopLOCATION, shopID LIMIT 1")[0]
    sql(f"UPDATE users SET location = {here} WHERE userid = 2")
    sql(f"INSERT INTO shopitems (sitemSHOP, sitemITEMID) VALUES ({shop}, {part})")
    sql(f"INSERT INTO v3_recipes (result_item, result_qty, min_level, cost, enabled, name) VALUES ({made}, 1, 1, 5, 1, 'Kit Blade Recipe')")
    recipe = num("SELECT MAX(id) FROM v3_recipes")
    sql(f"INSERT INTO v3_recipe_parts (recipe, item, qty) VALUES ({recipe}, {part}, 3)")
    crime = sql("SELECT crimeID, crimeNAME, crimeSUCCESSITEM FROM crimes ORDER BY crimeID LIMIT 1")
    if crime:
        sql(f"UPDATE crimes SET crimeSUCCESSITEM = {part} WHERE crimeID = {crime[0][0]}")
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) VALUES ({part}, 3, 981, 'money', 2), ({part}, 3, 977, 'money', 1), ({part}, 3, 6, 'crystals', 1)")
    give(part, 5)
    page = s.get(f"/iteminfo.php?ID={part}")[2]
    check(f"shops.php?shop={shop}" in page, "a shop here that sells it is a way in")
    check("Kit Made Blade" in page, "what it goes into")
    check(not crime or crime[0][1].replace("'", "&#039;") in page or crime[0][1] in page, "a crime that pays in it")
    check("$977" in page and "6 crystals" in page and "$981" not in page, "the cheapest on the market, in money and in gold")
    check(re.search(r"In the city</dt><dd><b>9<", page), "how many there are: five in a bag and four for sale")
    check(f"inventory.php?ID={stack(part)}" in page, "and the way to your own")
    page = s.get(f"/iteminfo.php?ID={made}")[2]
    check("Kit Blade Recipe" in page and "Kit Loose Part" in page and "3" in page, "what it is made from")
    check("class='chg" in page and "If it were yours" in page, "and what it would change if you had it on")
    if crime:
        sql(f"UPDATE crimes SET crimeSUCCESSITEM = {crime[0][2]} WHERE crimeID = {crime[0][0]}")
    for bad in ("0", "999999", "x"):
        page = s.get(f"/iteminfo.php?ID={bad}")[2]
        check("Fatal" not in page and "Warning" not in page and "class='thing'" not in page, f"item {bad} is no item")


def art(base):
    s = Session(base)
    code, head, body = s.get("/kitart.php?k=sheet")
    check(code == 200 and body.count("<g id=") >= 5, "one sheet has every item's picture", (code, len(body)))
    page = Session(base)
    page.login("player1", "playerpass1")
    page = page.get("/inventory.php?tiles=1")[2]
    want = set(re.findall(r"#(ia-[\w-]+)", page))
    check(want and all(f"id='{w}'" in body for w in want), "and none that the bag points to is missing", [w for w in want if f"id='{w}'" not in body][:5])
    check(s.get("/kitart.php?k=room")[0] == 200, "the room is there")
    code, _, body = s.get("/kitart.php?k=me&p=%3Cscript%3E&s[]=1&a='&c=zz%22%3E&g=../x")
    check(code == 200 and "<script" not in body and "Warning" not in body and "Fatal" not in body, "a bent address still draws somebody", body[:200])
    check(s.get("/kitart.php?k=no")[0] == 404, "and an unknown one is not found")


def main():
    sql("UPDATE users SET level = 30, money = 100000 WHERE userid = 2")
    with Server(int(os.environ.get("MCC_TEST_PORT", "8850"))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "logged in")
        s.get("/index.php")
        more = [Session(srv.base) for _ in range(4)]
        [x.login("player1", "playerpass1") for x in more]
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        figure(s, more)
        bag(s)
        stars(s)
        several(s, more)
        about(s)
        art(srv.base)
    print("All good." if not failed else f"{failed} failed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
