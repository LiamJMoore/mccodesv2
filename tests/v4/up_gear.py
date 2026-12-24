#!/usr/bin/env python3
"""Things of your own: kept off the pile, named, engraved, carried, given and sold with their history; the clothes of the
High Street on the figure, hangers in the bag, and what people say when they see somebody.

    python3 tests/v4/up_gear.py        (needs a fresh game from tools/dev/setup.php)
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
DAY = 86400
LIGHTER, TOOTH, BAT, SPIRIT, PILL = 9201, 9202, 9203, 9204, 9205


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    r = one(q)
    return 0 if r in (None, "NULL") else int(float(r))


def php(code, user=2):
    """run a few lines inside the game and return what they print, read as JSON"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = %d; ob_end_flush();\n" % (ROOT, user)
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    try:
        return json.loads(r.stdout)
    except ValueError:
        return r.stdout + r.stderr


def words(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html))


def said(html):
    """what the page says about the thing just pressed"""
    m = re.search(r"class=['\"][^'\"]*outcome[^>]*>(.*?)</(?:section|div)>", html, re.S)
    return words(m.group(1)) if m else words(html)[:400]


def token(s, page, name="verf"):
    m = re.search(rf"name=['\"]{name}['\"] value=['\"]([^'\"]+)", s.get(page)[2])
    return m.group(1) if m else ""


def do(s, piece, what, **more):
    """press a button on the page of a thing; the token is taken from a page of mine that always has one"""
    return s.get(f"/iteminfo.php?piece={piece}&do={what}", {"do": what, "verf": token(s, f"/iteminfo.php?piece={piece}"), **more})[2]


def race(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def bag(who, item):
    return num(f"SELECT SUM(inv_qty) FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}")


def give(who, item, n):
    sql(f"DELETE FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}")
    if n:
        sql(f"INSERT INTO inventory (inv_userid, inv_itemid, inv_qty) VALUES ({who}, {item}, {n})")


def cash(who=2):
    return num(f"SELECT money FROM users WHERE userid = {who}")


def purse(who, n):
    sql(f"UPDATE users SET money = {n}, jail = 0, hospital = 0, hp = maxhp WHERE userid = {who}")


def made(who, item, place="bag", **more):
    cols = {"item": item, "owner": who, "place": place, "quality": 50, "maker": "none", "born": 1, **more}
    sql("INSERT INTO v4_arms (%s) VALUES (%s)" % (", ".join(cols), ", ".join(repr(v) for v in cols.values())))
    return num("SELECT MAX(id) FROM v4_arms")


def total(item):
    """how many of a kind there are, on the piles and with papers"""
    return num(f"SELECT SUM(inv_qty) FROM inventory WHERE inv_itemid = {item}") + num(f"SELECT COUNT(*) FROM v4_arms WHERE item = {item} AND place <> 'gone'")


def items():
    line = "(%d, 7, '%s', '', 900, 400, 0, '', '', '', %d)"
    sql("INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1, effect2, effect3, weapon) VALUES "
        + ", ".join(line % x for x in ((LIGHTER, "Test Lighter", 0), (TOOTH, "Test Tooth", 0), (BAT, "Test Baseball Bat", 12), (SPIRIT, "Test Spirit", 0))))
    sql(f"INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2, effect3, weapon) SELECT {PILL}, itmtype, 'Test Pill', '', 90, 40, 0, 1, effect1, '', '', 0 FROM items WHERE effect1_on = 1 AND weapon = 0 AND armor = 0 LIMIT 1")
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log; UPDATE users SET level = 20, equip_primary = 0, equip_secondary = 0, equip_armor = 0 WHERE userid IN (2, 3, 4)")


def keeping(s, more):
    give(2, LIGHTER, 3)
    purse(2, 100000)
    page = s.get(f"/iteminfo.php?ID={LIGHTER}")[2]
    price = php(f"echo json_encode(gear_price($db->row('SELECT * FROM items WHERE itmid = {LIGHTER}'), 2));")
    check("Make one yours" in page and f"${price:,}" in page, "a plain thing in the bag can be kept, for the price on the button", price)
    give(2, PILL, 2)
    check("Make one yours" not in s.get(f"/iteminfo.php?ID={PILL}")[2], "a thing that is swallowed is not offered")
    keep = f"/iteminfo.php?ID={LIGHTER}&do=keep"
    tk = [token(x, f"/iteminfo.php?ID={LIGHTER}") for x in more]
    race([lambda x=x, t=t: x.get(keep, {"do": "keep", "verf": t, "price": 1}) for x, t in zip(more, tk)])
    n = num("SELECT COUNT(*) FROM v4_arms WHERE owner = 2")
    check(bag(2, LIGHTER) == 0 and n == 3 and cash() == 100000 - 3 * price, "five presses at once on a pile of three: three kept, three paid at the game's price, none left over and none made", (bag(2, LIGHTER), n, cash()))
    s.get(f"/iteminfo.php?ID={PILL}&do=keep", {"do": "keep", "verf": token(s, f"/iteminfo.php?piece={num('SELECT MIN(id) FROM v4_arms')}")})
    check(bag(2, PILL) == 2 and num(f"SELECT COUNT(*) FROM v4_arms WHERE item = {PILL}") == 0, "a pill is not kept, whatever the browser asks for")
    give(2, TOOTH, 1)
    purse(2, price - 1)
    s.get(f"/iteminfo.php?ID={TOOTH}&do=keep", {"do": "keep", "verf": token(s, f"/iteminfo.php?ID={TOOTH}")})
    check(bag(2, TOOTH) == 1 and cash() == price - 1, "one coin short: it stays on the pile and nothing is paid")
    s.get(f"/iteminfo.php?ID={TOOTH}&do=keep", {"do": "keep", "verf": "x"})
    check(bag(2, TOOTH) == 1, "nor without the form")
    shelf = s.get("/iteminfo.php?mine=1")[2]
    check(shelf.count("Test Lighter") >= 3 and int(re.search(r"(\d+) queries", shelf).group(1)) <= 24, "all three stand on the shelf")
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log")
    check("nothing on the shelf" in s.get("/iteminfo.php?mine=1")[2] and "Nobody has that" in s.get("/iteminfo.php?piece=99999")[2] and "Nobody has that" in s.get("/iteminfo.php?piece=-1")[2], "an empty shelf and a thing that is not there are pages, not errors")


def marking(s, s2, more, boss):
    """names and engraving"""
    p = made(2, LIGHTER)
    purse(2, 100000)
    price = 100 + 40 * 20
    dirty = "<b>\"O'Neil\" & co</b>"
    html = do(s, p, "engrave", text=dirty, price=1, cost=0)
    seen = s2.get(f"/iteminfo.php?piece={p}")[2]
    check(cash() == 100000 - price, "the engraver takes her own price and not the browser's", cash())
    check("<b>\"O'Neil" not in seen + html and "O&#039;Neil" in seen and "&lt;b&gt;" in seen and "&amp;lt;" not in seen, "what is cut in is shown to others as it was typed, and is nothing but letters", re.findall(r".{60}O&.{60}", seen))
    check("preport.php" in seen and "do=engrave" not in seen, "somebody else can report it, and has no tools")
    do(s, p, "engrave", text="x" * 61)
    check("x" * 61 not in s.get(f"/iteminfo.php?piece={p}")[2] and cash() == 100000 - price, "sixty letters and no more")
    do(s, p, "engrave", text=dirty)
    check(cash() == 100000 - price, "the same words again cost nothing")
    no = [do(s, p, "engrave", text="&#128512;" * 40), do(s, p, "name", name="&#128512;" * 20)]
    r = sql(f"SELECT engraved, name FROM v4_arms WHERE id = {p}")[0]
    check("Neil" in r[0] and not r[1] and cash() == 100000 - price and all("will not fit" in x for x in no), "more emoji than there is room to keep are refused, not cut in half and paid for", (r, cash()))
    s2.get(f"/iteminfo.php?piece={p}&do=engrave", {"do": "engrave", "text": "mine now", "verf": token(s2, f"/iteminfo.php?piece={made(3, TOOTH)}")})
    check("Neil" in one(f"SELECT engraved FROM v4_arms WHERE id = {p}"), "nobody engraves what is not theirs")
    t = [token(x, f"/iteminfo.php?piece={p}") for x in more]
    race([lambda x=x, k=k: x.get(f"/iteminfo.php?piece={p}&do=engrave", {"do": "engrave", "text": "Ada", "verf": k}) for x, k in zip(more, t)])
    check(cash() == 100000 - 2 * price and num(f"SELECT COUNT(*) FROM v4_arms_log WHERE piece = {p} AND what = 'cut'") == 2, "five at once cut the same words once", cash())
    do(s, p, "name", name="<i>Old Faithful</i>")
    seen = s2.get(f"/iteminfo.php?piece={p}")[2]
    check("&lt;i&gt;Old Faithful" in seen and "<i>Old Faithful" not in seen, "a name is letters too")
    purse(2, price - 1)
    do(s, p, "engrave", text="Eve")
    check(one(f"SELECT engraved FROM v4_arms WHERE id = {p}") == "Ada" and cash() == price - 1, "no money, no engraving")
    s2.get(f"/iteminfo.php?piece={p}&do=wipe", {"do": "wipe", "verf": token(s2, f"/iteminfo.php?piece={num('SELECT id FROM v4_arms WHERE owner = 3')}")})
    check(one(f"SELECT engraved FROM v4_arms WHERE id = {p}") == "Ada", "a player cannot press the button of the staff")
    do(boss, p, "wipe")
    r = sql(f"SELECT name, engraved, engraver FROM v4_arms WHERE id = {p}")[0]
    check([x or "" for x in r] == ["", "", "0"] and "Old Faithful" not in s2.get(f"/iteminfo.php?piece={p}")[2] and num(f"SELECT COUNT(*) FROM stafflog WHERE action LIKE '%engraving of piece {p}%'") == 1, "the staff clear both, from the story too, and it is written down", r)
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log")


def carrying(s, more):
    a, b = made(2, LIGHTER), made(2, TOOTH)
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    t = [token(x, f"/iteminfo.php?piece={a}") for x in more]
    race([lambda x=x, k=k, p=p: x.get(f"/iteminfo.php?piece={p}&do=pocket", {"do": "pocket", "verf": k}) for x, k, p in zip(more, t, (a, b, a, b, a))])
    check(num("SELECT COUNT(*) FROM v4_arms WHERE owner = 2 AND place = 'pocket'") == 1, "one pocket, one thing in it, however they are pressed")
    do(s, b, "unpocket")
    do(s, a, "pocket")
    check(sql(f"SELECT place, cities, since > 0 FROM v4_arms WHERE id = {a}")[0] == ["pocket", "1", "1"], "it knows the city it is in and starts wearing in", sql(f"SELECT place, cities, since FROM v4_arms WHERE id = {a}"))
    php("$db->run('UPDATE users SET location = 2 WHERE userid = 2'); progress_add(2, 'travel', 1); progress_add(2, 'travel', 1);")
    check(one(f"SELECT cities FROM v4_arms WHERE id = {a}") == "1,2" and one(f"SELECT cities FROM v4_arms WHERE id = {b}") in ("", None, "1"), "another city, one more sticker, once", one(f"SELECT cities FROM v4_arms WHERE id = {a}"))
    sql(f"UPDATE v4_arms SET since = since - {12 * DAY + 60} WHERE id = {a}")
    do(s, a, "unpocket")
    check(num(f"SELECT carried FROM v4_arms WHERE id = {a}") // DAY == 12 and num(f"SELECT since FROM v4_arms WHERE id = {a}") == 0 and "Worn in" in s.get(f"/iteminfo.php?piece={a}")[2], "twelve days in the pocket stay with it, and the page says it is worn in")
    # fights won with it along
    do(s, a, "pocket")
    beat = "gear_beat(['userid' => 2], ['userid' => 3], 'mug', []);"
    php(beat * 3 + "gear_beat(['userid' => 2], ['userid' => 4], 'mug', []);")
    check(num(f"SELECT wins FROM v4_arms WHERE id = {a}") == 2, "a win counts once a day for each opponent", num(f"SELECT wins FROM v4_arms WHERE id = {a}"))
    # no power, and none of the ways round by which a gun is a gun
    kit = php(f"$x = kit_me(2); $db->run(\"UPDATE v4_arms SET place = 'bag' WHERE id = {a}\"); arms_forget(2); $y = kit_me(2); echo json_encode([kit_hit($x['now'], $x['now'], 'equip_primary', $x['pace']), kit_hit($y['now'], $y['now'], 'equip_primary', $y['pace'])]);")
    check(isinstance(kit, list) and kit[0] == kit[1], "nothing about a fight changes for having it along", kit)
    out = php(f"$p = 0; echo json_encode([arms_wear_it(2, {a}, 'equip_primary'), arms_show(2, {a}, $p), arms_hang(2, {a}, 1), arms_wear_it(2, {a}, 'pocket')]);")
    check(isinstance(out, list) and all(out) and one(f"SELECT place FROM v4_arms WHERE id = {a}") == "bag" and one("SELECT equip_primary FROM users WHERE userid = 2") == "0", "it cannot be worn as a weapon, shown to Grist for money or hung with the guns", out)
    made(2, BAT)
    grist = s.get("/arms.php")[2]
    check("Test Baseball Bat" in grist and "Test Lighter" not in grist, "she lists the bat with papers and not the lighter")
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log")


def passing(s, s2, more):
    """given, sold, and put back: one thing stays one thing"""
    give(2, LIGHTER, 1)
    purse(2, 100000)
    purse(3, 100000)
    s.get(f"/iteminfo.php?ID={LIGHTER}&do=keep", {"do": "keep", "verf": token(s, f"/iteminfo.php?ID={LIGHTER}")})
    p = num("SELECT MAX(id) FROM v4_arms")
    do(s, p, "engrave", text="From Ada")
    do(s, p, "pocket")
    do(s, p, "give", who="player2")
    check(one(f"SELECT owner FROM v4_arms WHERE id = {p}") == "2", "it has to come out of the pocket first")
    do(s, p, "unpocket")
    sql(f"UPDATE v4_arms SET carried = {40 * DAY}, wins = 7 WHERE id = {p}")
    before = total(LIGHTER)
    t = [token(x, f"/iteminfo.php?piece={p}") for x in more]
    race([lambda x=x, k=k, w=w: x.get(f"/iteminfo.php?piece={p}&do=give", {"do": "give", "who": w, "verf": k}) for x, k, w in zip(more, t, ("player2", "player3", "player2", "player3", "player2"))])
    r = sql(f"SELECT owner, owners, wins, engraved, carried FROM v4_arms WHERE id = {p}")[0]
    check(r[0] in ("3", "4") and r[1:] == ["2", "7", "From Ada", str(40 * DAY)] and total(LIGHTER) == before == 1 and num("SELECT COUNT(*) FROM v4_arms_log WHERE what = 'given'") == 1, "given to two people at once it goes to one of them, with all it has been through", r)
    check(num(f"SELECT COUNT(*) FROM itemxferlogs WHERE ixITEM = {LIGHTER}") == 1, "and the log the staff read has it once")
    sql(f"UPDATE v4_arms SET owner = 3 WHERE id = {p}; UPDATE v4_arms_log SET whom = 3 WHERE piece = {p} AND what = 'given'")
    page = s.get(f"/iteminfo.php?piece={p}")[2]
    check("player1" in page and "player2" in page and "From Ada" in page and "Whose it has been" in page and "do=give" not in page, "the page tells whose it was and whose it is, to anybody")

    # sold in a deal: the price goes into the history
    sql("DELETE FROM v4_deals; DELETE FROM v4_deal_lines")
    s2.get("/deal.php?do=open", {"who": 2, "tk": token(s2, "/deal.php?with=2", "tk")})
    d = one("SELECT id FROM v4_deals WHERE state = 'open'")

    def act(x, press, **post):
        return x.get(f"/deal.php?id={d}&do={press}", dict(post, tk=token(x, f"/deal.php?id={d}", "tk")))[2]
    check(f"piece-{p}" in s2.get(f"/deal.php?id={d}")[2], "a kept thing can go on the table")
    act(s2, "mine", what=f"piece-{p}")
    act(s, "purse", side=2, money=1234)
    v = one(f"SELECT ver FROM v4_deals WHERE id = {d}")
    was = cash(2), cash(3)
    act(s2, "yes", ver=v)
    tk = [token(x, f"/deal.php?id={d}", "tk") for x in more[:4]]
    race([lambda x=x, k=k: x.get(f"/deal.php?id={d}&do=yes", {"ver": v, "tk": k}) for x, k in zip(more, tk)])
    r = sql(f"SELECT owner, owners, best FROM v4_arms WHERE id = {p}")[0]
    check(r == ["2", "3", "1234"] and (cash(2), cash(3)) == (was[0] - 1234, was[1] + 1234) and total(LIGHTER) == 1, "sold once for one price, which it remembers", (r, was, cash(2), cash(3)))
    check("$1,234" in s2.get(f"/iteminfo.php?piece={p}")[2], "and tells")
    # back on the pile
    t = [token(x, f"/iteminfo.php?piece={p}") for x in more]
    race([lambda x=x, k=k: x.get(f"/iteminfo.php?piece={p}&do=back", {"do": "back", "verf": k}) for x, k in zip(more, t)])
    check(bag(2, LIGHTER) == 1 and total(LIGHTER) == 1 and num(f"SELECT COUNT(*) FROM v4_arms_log WHERE piece = {p}") == 0, "put back five times at once it is one lighter again, like any other", (bag(2, LIGHTER), total(LIGHTER)))
    # a weapon with papers does all this too, and is not twice in the ways goods are counted
    give(2, BAT, 1)
    b = made(2, BAT, name="Agnes")
    row = php(f"$n = 0; foreach (kit_stacks(2) as $i) {{ $n += (int)$i['itmid'] === {BAT} ? (int)$i['inv_qty'] : 0; }} echo json_encode($n);")
    check(row == 1, "the pile in the bag counts what is on the pile and not the one with a name", row)
    do(s, b, "engrave", text="Mind your head")
    check(one(f"SELECT engraved FROM v4_arms WHERE id = {b}") == "Mind your head", "a bat takes engraving like a lighter")
    known = php(f"$db->run(\"UPDATE v4_arms SET place = 'equip_primary' WHERE id = {b}\"); $db->run('UPDATE users SET equip_primary = {BAT} WHERE userid = 2'); arms_forget(2); echo json_encode(gear_known(2));")
    check(f"piece={b}" in s2.get("/viewuser.php?u=2")[2] and "Agnes" in str(known), "a profile says in one line what somebody carries", known)
    check(php("echo json_encode(gear_known(4));") == "", "and nothing for somebody with nothing")
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log; UPDATE users SET equip_primary = 0 WHERE userid = 2")


def clothes(s, more):
    r = php("""$street = array_filter(MCC_CLOTHES, fn ($c) => $c[6] === 'street'); $bad = []; $look = person_from(5);
        foreach (MCC_CLOTHES as $k => $c) {
            foreach ([person_svg(['wear' => [$c[0] => $k]] + $look), figure_svg(['wear' => [$c[0] => $k]] + $look, 'walk', 'plain'), figure_svg(['wear' => [$c[0] => $k]] + $look, 'hip', 'plain')] as $svg) {
                $x = @simplexml_load_string($svg); if ($x === false || preg_match('/NAN|INF|[=\\' ]L-?\\d+ *R|MX|LX/', $svg)) { $bad[] = $k; } } }
        $plain = figure_svg(['wear' => []] + $look, 'hip', 'plain'); $same = array_keys(array_filter($street, fn ($c, $k) => figure_svg(['wear' => [$c[0] => $k]] + $look, 'hip', 'plain') === $plain, ARRAY_FILTER_USE_BOTH));
        $w = look_window(1, '2031-05-04'); $rail = look_rail(1, '2031-05-04'); $all = [];
        foreach (range(1, 120) as $n) { $all += look_rail(1, date('Y-m-d', $n * 86400)); }
        echo json_encode(['street' => count($street), 'bad' => array_unique($bad), 'same' => $same, 'rail' => $rail, 'in' => array_intersect_key($w, $rail) === $rail, 'again' => $rail === look_rail(1, '2031-05-04'), 'other' => $rail !== look_rail(2, '2031-05-04'), 'all' => count($all),
            'prices' => array_filter($rail, fn ($p, $k) => $p !== MCC_CLOTHES[$k][7] || $p < 1, ARRAY_FILTER_USE_BOTH), 'old' => array_slice(array_keys(MCC_CLOTHES), 0, 1)]);""")
    check(isinstance(r, dict) and r["street"] >= 30 and not r["bad"] and not r["same"], "every garment draws, at a glance and at full length, and is seen", r)
    check(len(r["rail"]) == 6 and r["in"] and r["again"] and r["other"] and not r["prices"], "six of them on the rail each day, at their price, others in another city", r)
    check(r["all"] == r["street"], "and all of them turn up sooner or later", (r["all"], r["street"]))
    purse(2, 1000000)
    sql("DELETE FROM v4_wardrobe WHERE userid = 2; DELETE FROM v4_outfits WHERE userid = 2; UPDATE users SET location = 1 WHERE userid = 2")
    php("look_save(2, array_intersect_key(person_from(77), MCC_PERSON), ['coat' => 'suit_black']);")
    rail = php("echo json_encode(look_rail(1));")
    off = php("echo json_encode(array_values(array_diff(array_keys(array_filter(MCC_CLOTHES, fn ($c) => $c[6] === 'street')), array_keys(look_rail(1))))[0]);")
    piece, price = list(rail.items())[0]
    path = "/looks.php?at=tailor"
    page = s.get(path)[2]
    check("On the rail by the door" in page and all(f"value='{p}'" in page for p in rail) and int(re.search(r"(\d+) queries", page).group(1)) <= 24, "the tailor has a rail by the door")
    t = [token(x, path) for x in more]
    race([lambda x=x, k=k: x.get(path, {"do": "buy", "piece": piece, "price": 1, "verf": k}) for x, k in zip(more, t)])
    check(cash() == 1000000 - price and num(f"SELECT COUNT(*) FROM v4_wardrobe WHERE userid = 2 AND piece = '{piece}'") == 1, "bought once at its own price, whatever the browser says", cash())
    s.get(path, {"do": "buy", "piece": off, "verf": token(s, path)})
    check(cash() == 1000000 - price and num(f"SELECT COUNT(*) FROM v4_wardrobe WHERE userid = 2 AND piece = '{off}'") == 0, "what is not on the rail today is not for sale")
    # hangers in the bag
    page = s.get("/inventory.php")[2]
    check("Hang up an outfit" in page and "name='hanger'" not in page, "with nothing on the hangers the bag says where they are")
    slot = php(f"echo json_encode(MCC_CLOTHES['{piece}'][0]);")
    sql(f"INSERT INTO v4_outfits (userid, n, name, wear) VALUES (2, 1, '<u>Sunday</u>', '{json.dumps({slot: piece})}'), (2, 2, 'Stolen', '{json.dumps({'hat': 'crown'})}'), (2, 3, 'Broken', 'not json')")
    page = s.get("/inventory.php")[2]
    check("&lt;u&gt;Sunday" in page and "<u>Sunday" not in page and page.count("name='hanger'") == 3 and int(re.search(r"(\d+) queries", page).group(1)) <= 24, "outfits hang in the bag by name")
    s.get("/inventory.php?do=hanger", {"hanger": 1, "verf": token(s, "/inventory.php")})
    check(json.loads(one("SELECT wear FROM v4_looks WHERE userid = 2")) == {slot: piece}, "one press and it is on")
    s.get("/inventory.php?do=hanger", {"hanger": 2, "verf": token(s, "/inventory.php")})
    now = one("SELECT wear FROM v4_looks WHERE userid = 2")
    check("crown" not in now, "clothes that are not in the wardrobe do not go on, whatever hangs there", now)
    for n in (3, 5, 99, -1, "x"):
        r = s.get("/inventory.php?do=hanger", {"hanger": n, "verf": token(s, "/inventory.php")})
        check(r[0] == 200 and "Inventory" in r[2], f"hanger {n} is an answer and not an error", r[0])


def remarks(srv, s):
    r = php("""$bad = []; $s = array_flip(array_column(MCC_CLOTHES, 2));
        foreach (MCC_GEAR_SAID as $k => [$w, $see, $t]) { $what = substr($see, 2);
            $ok = match ($see[0]) { 'y' => isset($s[$what]), 'p' => isset(MCC_CLOTHES[$what]), 'a' => isset(MCC_LOOK_AIRS[$what]), 'c' => isset(MCC_ARMS_CLASSES[$what]), default => in_array($see, ['k', 'n'], true) };
            if (!$ok || !in_array($w, ['s', 't', 'b'], true) || strlen($k) > 16 || str_contains($t, '--') || ($see === 'k') !== str_contains($t, '{thing}')) { $bad[] = $k; } }
        $none = array_filter(['s', 't'], fn ($w) => !gear_remarks([], $w));
        echo json_encode(['bad' => $bad, 'n' => count(MCC_GEAR_SAID), 'same' => count(array_unique(array_column(MCC_GEAR_SAID, 2))), 'none' => $none, 'hood' => array_keys(gear_remarks(['coat' => 'hood_black'], 's')), 'junk' => count(gear_remarks(['coat' => 'nothing'], 't'))]);""")
    check(isinstance(r, dict) and not r["bad"] and r["same"] == r["n"] >= 60 and not r["none"] and r["junk"] > 0, "every remark is about something that exists, and no two are the same", r)
    check("hood1" in r["hood"] and "hood2" not in r["hood"] and "none1" not in r["hood"], "a hood in a shop gets what is said about a hood in a shop", r["hood"])
    sql("DELETE FROM v4_gear_heard; DELETE FROM v4_arms")
    made(2, LIGHTER, "pocket")
    lines = php("""$look = ['coat' => 'hood_black', 'hat' => 'cap_ball', 'legs' => 'joggers_grey']; $db->run('UPDATE v4_looks SET made = 1, wear = ? WHERE userid = 2', [json_encode($look)]);
        $out = []; for ($i = 0; $i < 30; $i++) { unset($_SESSION['gear_hush']); $db->run('UPDATE v4_gear_heard SET at = at - 7201 WHERE userid = 2'); $out[] = gear_remark(2, 's'); }
        $can = count(gear_remarks($look, 's', '', true)); $db->run('UPDATE v4_gear_heard SET at = at - ?', [MCC_GEAR_SAME]); unset($_SESSION['gear_hush']); $later = gear_remark(2, 's'); $n = (int)$db->value('SELECT COUNT(*) FROM v4_gear_heard WHERE userid = 2');
        $soon = gear_remark(2, 's'); unset($_SESSION['gear_hush']); $still = gear_remark(2, 's');
        echo json_encode(['out' => array_values(array_filter($out)), 'can' => $can, 'later' => $later, 'n' => $n, 'soon' => $soon, 'still' => $still]);""")
    check(isinstance(lines, dict) and len(lines["out"]) == len(set(lines["out"])) == lines["can"] >= 5, "each is heard once and then nothing, however often one looks", lines)
    check(any("test lighter" in x for x in lines["out"]), "the thing in the pocket is noticed by name")
    check(lines["later"] != "" and lines["n"] == 1, "after a week they may say it again, and the old ones are thrown away", lines)
    check(lines["soon"] == "" == lines["still"], "and not within two hours, in this visit or in another")
    check(php("echo json_encode([gear_remark(999999, 's'), gear_remark(4, 't')]);", 4)[0] == "", "nobody says anything to somebody who is not there")
    sql("UPDATE v4_looks SET made = 0 WHERE userid = 4")
    check(php("echo json_encode(gear_remark(4, 't'));", 4) == "", "or who has no face yet")
    # on the page itself
    sql("DELETE FROM v4_gear_heard")
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    pages = {p: a.get(p) for p in ("/shops.php", "/streets.php", "/inventory.php")}
    check(all(c == 200 for c, _, _ in pages.values()) and num("SELECT COUNT(*) FROM v4_gear_heard WHERE userid = 2") <= 1, "at most one remark over a walk through the shops and the streets")
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log")


def deleted(boss):
    """what happens to kept things when staff change or delete what they are"""
    a, b = made(2, TOOTH, "pocket"), made(2, TOOTH)
    keep = made(2, LIGHTER)
    sql(f"INSERT INTO v4_arms_log (piece, at, what, who, whom) VALUES ({a}, 5, 'kept', 2, 0), ({keep}, 5, 'kept', 2, 0); UPDATE items SET weapon = 3 WHERE itmid = {TOOTH}")
    out = php(f"echo json_encode([arms_down(2, {a}), arms_wear_it(2, {a}, 'equip_primary'), arms_down(2, {a})]);")
    check(out == [None, None, None] and one(f"SELECT place FROM v4_arms WHERE id = {a}") == "bag" and one("SELECT equip_primary FROM users WHERE userid = 2") == "0", "a keepsake that staff made a weapon of comes out of the pocket and can be worn", out)
    page = f"/staff_items.php?action=killitem&ID={TOOTH}"
    html = boss.get(page)[2]
    check("2 that people have kept" in html, "staff are told how many are kept before they delete a thing", words(html)[-600:])
    boss.get(page, {"verf": token(boss, page)})
    check(num(f"SELECT COUNT(*) FROM items WHERE itmid = {TOOTH}") == 0 and num("SELECT COUNT(*) FROM v4_arms WHERE owner = 2") == 1 and num("SELECT COUNT(*) FROM v4_arms_log") == 1, "a deleted thing leaves no papers behind to take up room that nobody can see, and the others stay", sql("SELECT id, item, place FROM v4_arms"))
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log")


def upgraded():
    """a database from before: the columns, the table and the keys are not there, pieces and their log are"""
    p = made(2, BAT, "equip_primary")
    q = made(3, BAT)
    sql(f"INSERT INTO v4_arms_log (piece, at, what, who, whom) VALUES ({q}, 5, 'papers', 2, 0), ({q}, 6, 'given', 2, 4), ({q}, 7, 'took', 3, 4)")
    cols = ("engraved", "engraver", "carried", "since", "owners", "best", "cities")
    sql("ALTER TABLE v4_arms " + ", ".join(f"DROP COLUMN {c}" for c in cols))
    sql("DROP TABLE v4_gear_heard; ALTER TABLE itembuylogs DROP KEY gear_buyer; ALTER TABLE imbuylogs DROP KEY gear_buyer; ALTER TABLE itemxferlogs DROP KEY gear_got")
    run = """foreach (['395-things-of-yours', '396-heard', '397-where-from'] as $f) { foreach (require "engine/schema/{$f}.php" as $q) { str_starts_with($q, 'ALTER') ? $db->change_table($q) : $db->run($q); } } echo json_encode('done');"""
    first = php(run)
    rows = sql(f"SELECT id, owners, since > 0, engraved, best FROM v4_arms WHERE id IN ({p}, {q}) ORDER BY id")
    again = php(run)
    check(first == again == "done" and rows == [[str(p), "1", "1", rows[0][3], "0"], [str(q), "3", "0", rows[1][3], "0"]] and rows == sql(f"SELECT id, owners, since > 0, engraved, best FROM v4_arms WHERE id IN ({p}, {q}) ORDER BY id"),
          "an old database gets there, twice over with the same result, and earlier owners are counted from the history", (first, again, rows))
    page = php(f"ob_start(); $ir = $db->row('SELECT * FROM users WHERE userid = 2'); gear_page(2, {q}, false); $o = ob_get_clean(); echo json_encode(str_contains($o, 'Whose it has been') && !str_contains($o, 'Warning'));")
    check(page is True, "a piece from before has its page", page)
    sql("DELETE FROM v4_arms; DELETE FROM v4_arms_log")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18990))) as srv:
        many = [Session(srv.base) for _ in range(5)]
        check(all(x.login("player1", "playerpass1")[0] for x in many), "player1 logs in")
        s, s2, boss = many[0], Session(srv.base), Session(srv.base)
        s2.login("player2", "playerpass2")
        boss.login("admin", "adminpass1")
        [x.get("/index.php") for x in (s, s2, boss)]
        items()
        keeping(s, many)
        marking(s, s2, many, boss)
        carrying(s, many)
        passing(s, s2, many)
        clothes(s, many)
        remarks(srv, s)
        deleted(boss)
        upgraded()
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
