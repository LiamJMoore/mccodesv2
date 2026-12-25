#!/usr/bin/env python3
"""LMCodes: trade with ten thousand residents about, players first: who has first pick of what a player puts up, who bids on their lots, and the market, the
board, the auction house and an item's page.  python3 tests/v4/real_trade.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")
APART = "From residents, who are played by the computer"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(float(r[0][0])) if r and r[0][0] not in (None, "NULL") else 0


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


# nobody moves by themselves while things are compared
sql("INSERT INTO settings (conf_name, conf_value, data_type) SELECT 'resident_paused', '1', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE conf_name = 'resident_paused'); UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
got = json.loads(php("""
$type = (int)$db->value('SELECT MIN(`itmtypeid`) FROM `itemtypes`');
$ids = [];
foreach (['Real Lamp', 'Real Kettle', 'Real Umbrella'] as $name) {
    $ids[] = $i = $db->insert('items', ['itmtype' => $type, 'itmname' => $name, 'itmdesc' => 'x', 'itmbuyprice' => 100, 'itmsellprice' => 40, 'itmbuyable' => 1, 'effect1' => '', 'effect2' => '', 'effect3' => '']);
    $db->insert('shopitems', ['sitemSHOP' => 1, 'sitemITEMID' => $i]);
}
for ($n = 0; $n < 6; $n++) { resident_arrive($n); }
resident_prices_keep();
echo json_encode(['items' => $ids, 'who' => array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid')), 'price' => $db->row('SELECT `bid`, `ask` FROM `v4_resident_prices` WHERE `item` = ?', [$ids[0]])]);"""))
lamp, kettle, brolly = got["items"]
who, bid, ask = got["who"], int(got["price"]["bid"]), int(got["price"]["ask"])
check(len(who) == 6 and 40 < bid < ask <= 100, "six residents, and prices they go by", got)
sql("UPDATE v4_residents SET doing = 'train'; UPDATE users SET money = 5000 WHERE user_level = 0")

DAY, HOUR = 86400, 3600


def folk(*about):
    """the players of these numbers have been about today, and no other"""
    sql("UPDATE users SET laston = 0 WHERE user_level <> 0")
    for u in about:
        sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 3600 WHERE userid = {u}")


def clear():
    sql("DELETE FROM itemmarket; DELETE FROM v3_auctions; DELETE FROM v4_auction_bids; DELETE FROM v4_wants; DELETE FROM v3_stall_stock; DELETE FROM v4_resident_sales; DELETE FROM inventory; UPDATE users SET money = 5000 WHERE user_level = 0")


def listing(age, seller=2):
    """what is left of three lamps at a fair price, listed so long ago, when a resident comes by"""
    clear()
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY, imTIME) VALUES ({lamp}, {seller}, {bid}, 'money', 3, UNIX_TIMESTAMP() - {age})")
    said = php(f"$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [{who[0]}]); resident_as($u, fn () => resident_market($u, ['seen' => [(int)$db->value('SELECT MAX(`imID`) FROM `itemmarket`'), 0, 0]]));")
    return num(f"SELECT COALESCE(SUM(imQTY), 0) FROM itemmarket WHERE imADDER = {seller} AND imITEM = {lamp}") if said == "" else said


def order(age, buyer=2):
    """how many of three lamps a player asked for so long ago a resident brings"""
    clear()
    sql(f"INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) VALUES ({buyer}, {lamp}, {ask}, 3, 3, UNIX_TIMESTAMP() - {age}, UNIX_TIMESTAMP() + 90000)")
    said = php(f"$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [{who[0]}]); resident_as($u, fn () => want_resident_brings($u));")
    return 3 - num("SELECT left_n FROM v4_wants") if said == "" else said


def lot(ends, length, start=0, bid_=0, bidder=0, seller=2, resident=0):
    """who leads a player's lot after a resident has been in: 0 for nobody"""
    clear()
    sql(f"INSERT INTO v3_auctions (seller, item, qty, start_bid, bid, bidder, ends, status, created) VALUES ({seller}, {lamp}, 1, {start or bid - 5}, {bid_}, {bidder}, UNIX_TIMESTAMP() + {ends}, 'open', UNIX_TIMESTAMP() + {ends} - {length})")
    said = php(f"$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [{who[resident]}]); resident_as($u, fn () => resident_auction($u));")
    return num(f"SELECT bidder FROM v3_auctions WHERE seller = {seller}") if said == "" else said


print("First pick")
sql("UPDATE users SET level = 20, money = 100000 WHERE userid IN (2, 3, 4)")
folk(2)
check(listing(HOUR) < 3 and order(HOUR) > 0, "alone in the city a player sells and is brought things as quickly as ever")
folk(2, 3)
check(listing(HOUR) == 3 and listing(11 * HOUR) == 3 and order(HOUR) == 0 and order(11 * HOUR) == 0, "with somebody else about, what one puts up is left for the other for half a day")
check(listing(13 * HOUR) < 3 and order(13 * HOUR) > 0, "and then residents deal, so nobody waits a day")
folk(3)
check(listing(HOUR) == 3 and listing(HOUR, 3) < 3, "the one who has been about has first pick of the other's things, and none is kept for them of their own")
folk(2, 3)
sql("UPDATE users SET level = 4 WHERE userid = 2")
check(listing(HOUR) < 3 and order(HOUR) > 0, "a newcomer's do not wait: they need the money tonight")
sql("UPDATE users SET level = 20 WHERE userid = 2")
check(num("SELECT COUNT(*) FROM v4_resident_sales WHERE spent > 0") <= 1 and php(f"$db->exec('UPDATE `v4_resident_sales` SET `spent` = 0'); echo resident_cap(20);").isdigit(), "within the limits of the day, as before")

print("Lots")
check(lot(20 * HOUR, DAY) == 0 and lot(4 * HOUR, DAY) == 0, "a player's lot is not bid on by residents while others may come")
check(lot(2 * HOUR, DAY) == who[0], "near its end, when nobody has come, one gives the starting price")
check(lot(50 * 60, HOUR) == 0 and lot(20 * 60, HOUR) == who[0], "of a lot of an hour that is the second half")
check(lot(20 * 60, DAY, 10, 40, 3) == 3 and lot(20 * 60, DAY, 10, 39, 3) == 3 and lot(10 * HOUR, DAY, 10, 40, 3) == 3, "once a player has bid what a shop pays, or so near it that the next bid is above it, no resident goes over them")
check(lot(20 * 60, DAY, 10, 20, 3) == who[0] and num("SELECT bid FROM v3_auctions") == 40, "a player who would have it for less is gone over once, to what a shop pays and no further", sql("SELECT bid, bidder FROM v3_auctions"))
check(lot(10 * HOUR, DAY, 10, 20, 3) == 3, "but not before other players have had their time")
check(lot(20 * 60, DAY, 1) == who[0] and num("SELECT bid FROM v3_auctions") == 40, "and a lot nobody has bid on is not had for the dollar it starts at")
check(lot(20 * 60, DAY, 30) == who[0] and num("SELECT bid FROM v3_auctions") == 30, "a start that is not so far under is taken as meant", sql("SELECT bid FROM v3_auctions"))
lot(20 * 60, DAY, 1)
sql(f"UPDATE v3_auctions SET qty = 10, bid = 1, bidder = 3; UPDATE users SET money = 1000 WHERE userid = 3; DELETE FROM v4_resident_sales; DELETE FROM v4_auction_bids")
turn = lambda n: php(f"$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [{who[n]}]); resident_as($u, fn () => resident_auction($u));")
state = lambda: [num("SELECT bid FROM v3_auctions WHERE seller = 2"), num("SELECT bidder FROM v3_auctions WHERE seller = 2"), num("SELECT spent FROM v4_resident_sales WHERE userid = 2")]
turn(0)
first = state()
again = php("echo json_encode(auction_bid(3, (int)$db->value('SELECT `id` FROM `v3_auctions` WHERE `seller` = 2'), 420));")
turn(1)
check(first == [400, who[0], 40] and again == "null" and state() == [420, 3, 0], "two who work together get a shop's price out of it and no more: a tenth counts for the day, it is given back when a player goes higher, and nobody answers that", [first, again, state()])
paid = php("$db->exec('UPDATE `v3_auctions` SET `bid` = 400, `bidder` = %d, `ends` = 5 WHERE `seller` = 2'); $had = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2'); auction_settle(); echo (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2') - $had;" % who[0])
check(paid.isdigit() and 0 < int(paid) < 400, "which is less than the shop itself would have given, for the house keeps its cut", paid)
lot(20 * 60, DAY, bid + 1)
sql(f"INSERT INTO v3_auctions (seller, item, qty, start_bid, bid, bidder, ends, status, created) VALUES (4, {lamp}, 1, 1, 5, 3, UNIX_TIMESTAMP() + 1800, 'open', UNIX_TIMESTAMP() - 80000); UPDATE v3_auctions SET start_bid = 1, bid = 5, bidder = 3; REPLACE INTO v4_resident_sales (userid, day, spent) VALUES (2, '{php("echo date('Y-m-d');")}', {php("echo resident_cap(20);")})")
turn(0)
check(state()[1] == 3 and num("SELECT bidder FROM v3_auctions WHERE seller = 4") == who[0], "a seller who has had their day's worth is left alone, and does not keep residents from the next one's lot", sql("SELECT seller, bidder, bid FROM v3_auctions"))
check(lot(20 * 60, DAY, 10, 20, who[1]) == who[1], "nor over each other")
check(lot(20 * 60, DAY, bid + 1) == 0, "and never above what they give for the thing")
folk(2)
check(lot(10 * HOUR, DAY) == who[0], "with nobody else about they come early, as they always did")

print("Goods added, and the shelf")
folk(2, 3)


def added(age, there, more):
    """how old, in minutes, a listing of so many is once more have been added to it"""
    clear()
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY, imTIME) VALUES ({lamp}, 2, {bid}, 'money', {there}, UNIX_TIMESTAMP() - {age}); INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({lamp}, 2, {more})")
    said = php(f"$ir = $GLOBALS['ir'] = $db->row('SELECT * FROM `users` WHERE `userid` = 2'); echo strip_tags(market_list(2, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2'), {more}, {bid}, 'money'));")
    return num("SELECT (UNIX_TIMESTAMP() - imTIME) / 60 FROM itemmarket") if num("SELECT COUNT(*) FROM itemmarket") == 1 and num("SELECT imQTY FROM itemmarket") == there + more else said


new = [added(13 * HOUR, 1, 200), added(60 * DAY, 1, 200)]
check(all(isinstance(x, int) and x < 10 for x in new), "two hundred added to the one left over are new goods, and players have first pick of them again", new)
new = added(13 * HOUR, 200, 1)
check(isinstance(new, int) and new > 11 * 60, "one more added to two hundred does not start the wait afresh", new)
# three hundred things more, as a grown game has, of every shape there is a picture for. No resident deals in them: a shop gives too little
php("$t = (int)$db->value('SELECT MIN(`itmtypeid`) FROM `itemtypes`'); $k = array_keys(MCC_ITEM_SHAPES); for ($i = 0; $i < 300; $i++) { $db->insert('items', ['itmtype' => $t, 'itmname' => 'Spare ' . $k[$i % count($k)] . ' ' . $i, 'itmdesc' => 'x', 'itmbuyprice' => 30, 'itmsellprice' => 15, 'itmbuyable' => 0, 'effect1' => '', 'effect2' => '', 'effect3' => '']); }")
clear()
php("$ids = array_column($db->all('SELECT `itmid` FROM `items` WHERE `itmname` LIKE ? ORDER BY `itmid` LIMIT 80', ['Spare %%']), 'itmid'); foreach ($ids as $i => $item) { $db->insert('itemmarket', ['imITEM' => $item, 'imADDER' => %d, 'imPRICE' => 999, 'imCURRENCY' => 'money', 'imQTY' => 1, 'imTIME' => 1]); } for ($i = 0; $i < 60; $i++) { $db->insert('itemmarket', ['imITEM' => %d, 'imADDER' => 2, 'imPRICE' => 900000 + $i, 'imCURRENCY' => 'money', 'imQTY' => 1, 'imTIME' => 1]); }" % (who[1], lamp))
at = lambda: num("SELECT COUNT(*) FROM itemmarket WHERE imADDER = %d" % who[0])
shelve = lambda: php(f"$db->exec('UPDATE `v4_resident_prices` SET `ask` = 0 WHERE `item` <> {kettle}'); $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [{who[0]}]); resident_as($u, fn () => resident_lists($u)); resident_prices_keep();")
shelve()
check(num(f"SELECT COUNT(*) FROM itemmarket WHERE imADDER = {who[1]}") == 80 and at() == 1, "sixty listings of one thing by one player do not empty the residents' shelf", sql("SELECT imADDER, COUNT(*) FROM itemmarket GROUP BY imADDER"))

print("The market")
folk(2, 3, 4)
clear()
names = {lamp: "Real Lamp", kettle: "Real Kettle", brolly: "Real Umbrella"}
sql("INSERT INTO v3_stalls (userid, name, opened) VALUES (3, 'Real Stall', 1), (%d, 'Odd Lids', 1) ON DUPLICATE KEY UPDATE name = VALUES(name)" % who[2])
sql(f"""INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY, imTIME) VALUES ({lamp}, 3, 500, 'money', 1, 1000), ({brolly}, 4, 300, 'money', 1, 3000), ({kettle}, {who[0]}, 200, 'money', 1, 9000), ({lamp}, {who[1]}, 400, 'money', 1, 8000);
INSERT INTO v3_stall_stock (userid, item, qty, price, since) VALUES (3, {kettle}, 2, 350, 2000), ({who[2]}, {brolly}, 2, 250, 9500);""")
with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    a.get("/index.php")

    def rows(query=""):
        page = a.get("/itemmarket.php" + query)[2]
        return re.findall(r"<tr class='(real|npc)[^>]*><td>.*?iteminfo\.php\?ID=(\d+)", page), page
    P = lambda *x: [("real", str(i)) for i in x]
    R = lambda *x: [("npc", str(i)) for i in x]
    got, page = rows("?q=Real")
    check(got == P(kettle, lamp, brolly) + R(kettle, lamp, brolly) and page.count(APART) == 1, "players' offers first, then residents' under a heading", got or re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page))[-200:] + str(sql("SELECT itmid, itmname FROM items ORDER BY itmid DESC LIMIT 4")) + str(got) + str(names))
    got, page = rows("?q=Real&sort=new")
    check(got == P(brolly, kettle, lamp) + R(brolly, kettle, lamp) and page.count(APART) == 1, "the newest too, by the time they were really put up, stalls among them", got)
    got, page = rows("?q=Real&sort=seller")
    check([x[0] for x in got] == ["real"] * 3 + ["npc"] * 3 and page.count(APART) == 1, "and by who is selling", got)
    got, page = rows("?q=Real&sort=price")
    check(got == R(kettle, brolly) + P(brolly, kettle) + R(lamp) + P(lamp) and APART not in page, "by price it is by price, with a mark on every player's", got)
    check(all(re.search(rf"who={w}[^>]*>{t} <small>{n}<", page) for w, t, n in (("players", "Players", 3), ("residents", "Residents", 3))) and re.search(r"class='on'[^>]*>Everybody <small>6<", page), "how many are whose is said in two numbers")
    got, page = rows("?q=Real&sort=price&who=players")
    links = re.findall(r"href='(itemmarket\.php\?[^']*sort=[^']*)'", page) + re.findall(r"action='(itemmarket\.php\?action=buy[^']*)'", page)
    links = [x for x in links if "sort=price&amp;q=Real" != x.split("?")[1] and "who=residents" not in x]             # but for the two other choices themselves
    check(got == P(brolly, kettle, lamp) and "name='who' value='players'" in page and len(links) > 3 and all("who=players" in x for x in links), "players only, and every heading, button and search keeps to it", links)
    check("see=wanted" in page and "who=players" in re.search(r"href='([^']*see=wanted[^']*)'", page).group(1), "the board as well")
    check(rows("?q=Real&who=residents")[0] == R(kettle, lamp, brolly), "or residents only")
    check(a.get("/itemmarket.php?who=%27%3B--")[0] == 200 and rows("?q=Real&who=nobody")[0] == rows("?q=Real")[0], "anything else is everybody")
    strip = re.search(r"<p class='quiet rs-strip'>.*?</p>", page)
    check(strip and "about today" in strip.group(0) and "u=3'" in strip.group(0) and "(resident)" not in strip.group(0), "the line at the foot names players", strip and strip.group(0))
    folk(2)
    check("about today" not in a.get("/itemmarket.php")[2], "and none when none has been")
    folk(2, 3, 4)

    print("The board")
    sql("DELETE FROM itemmarket WHERE imADDER = 4")
    check("No player is selling anything like that" in a.get("/itemmarket.php?q=Umbrella&who=players")[2], "with no player selling one, it says that residents do")
    sql(f"INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) VALUES (3, {lamp}, 60, 5, 5, 1, UNIX_TIMESTAMP() + 90000), ({who[0]}, {kettle}, 60, 5, 5, 1, UNIX_TIMESTAMP() + 90000), ({who[1]}, {brolly}, 60, 5, 5, 1, UNIX_TIMESTAMP() + 90000)")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({kettle}, 2, 2)")
    notices = lambda q="": (re.findall(r"<li class='(can|cannot) (real|npc)'.*?iteminfo\.php\?ID=(\d+)", (b := a.get("/itemmarket.php?see=wanted" + q)[2])), b)
    got, page = notices()
    check(got == [("cannot", "real", str(lamp)), ("can", "npc", str(kettle)), ("cannot", "npc", str(brolly))] and page.count(APART) == 1, "a player's order, then residents' under a heading, first the one that can be filled", got)
    check([x[1] for x in notices("&who=players")[0]] == ["real"] and [x[1] for x in notices("&who=residents")[0]] == ["npc", "npc"], "and either alone")
    sql("DELETE FROM v4_wants WHERE userid = 3")
    check("See what residents want" in notices("&who=players")[1], "an empty choice points to the other")

    print("A thing's own page")
    ways = lambda i: re.sub(r"\s+", " ", re.search(r"<dl class='prices'>.*?</dl>", a.get(f"/iteminfo.php?ID={i}")[2], re.S).group(0))
    said = ways(kettle)
    check(re.search(r"Players ask</dt><dd><b>\$350</b><small><a href='stall\.php\?u=3'>[^<]+, at their stall</a>", said) and re.search(r"Residents ask</dt><dd><b>\$200</b>", said), "what a player asks at a stall and what a resident asks are two lines, with the way to the player", said)
    check("No player is selling one" in ways(brolly) and "Residents ask" in ways(brolly), "it says when no player has one", ways(brolly))

    print("The auction house")
    clear()
    sql(f"""INSERT INTO v3_auctions (id, seller, item, qty, start_bid, bid, bidder, ends, status, created) VALUES (901, {who[0]}, {lamp}, 1, 50, 60, {who[1]}, UNIX_TIMESTAMP() + 4000, 'open', 1), (902, {who[1]}, {kettle}, 1, 50, 0, 0, UNIX_TIMESTAMP() + 5000, 'open', 1),
        (903, 4, {brolly}, 1, 50, 0, 0, UNIX_TIMESTAMP() + 70000, 'open', 1), (904, 3, {lamp}, 1, 50, 0, 0, UNIX_TIMESTAMP() + 60000, 'open', 1), (905, 2, {lamp}, 1, 50, 0, 0, UNIX_TIMESTAMP() + 6000, 'open', 1),
        (906, 3, {lamp}, 1, 50, 60, 4, UNIX_TIMESTAMP() - 900000, 'sold', 1)""")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({lamp}, 2, 9)")
    sql("INSERT INTO v3_auctions (seller, item, qty, start_bid, bid, bidder, ends, status, created) VALUES " + ", ".join(f"({who[0]}, {kettle}, 1, 50, 60, {who[1]}, UNIX_TIMESTAMP() - {900 + n}, 'sold', 1)" for n in range(9)))
    page = a.get("/auction.php")[2]
    check("Lot 904<" in page, "another player's lot is on the block, though residents' close sooner and have bids")
    check(re.findall(r"auction\.php\?lot=(\d+)' data-lot", page) == ["905", "903", "901", "902"] and page.count(APART) == 1 and page.index("lot=903'") < page.index(APART) < page.index("lot=901'"), "then players' lots, and residents' under a heading")
    check(re.search(r"name='start' value=''", page) and re.search(r"name='inv' value='\d+' data-shop='40'", page), "the form does not start a lot at a price of its own")
    inv, verf = num("SELECT inv_id FROM inventory WHERE inv_userid = 2"), re.search(r"name='verf' value='([^']+)'", page[page.index("sell-form"):]).group(1)
    said = a.get("/auction.php", {"do": "list", "inv": inv, "qty": "3", "start": "", "hours": "24", "verf": verf})[2]
    lots = sql("SELECT start_bid, qty FROM v3_auctions WHERE seller = 2 ORDER BY id DESC LIMIT 1")[0]
    check("Your auction is open" in said and [int(x) for x in lots] == [120, 3], "with no price named it starts at what a shop pays for all of it", lots)
    row = lambda n: re.search(rf"lot={n}' data-lot>.*?</li>", page, re.S).group(0)
    name4 = sql("SELECT username FROM users WHERE userid = 4")[0][0]
    check(f"<em>{name4}</em>, no bids yet" in row(903) and "(resident)" in row(901) and "Yours" in row(905), "each says who is selling", row(903))
    fell = re.findall(r"<li>.*?</li>", page.split("<ul class='sold'>")[1].split("</ul>")[0], re.S)
    check(len(fell) == 8 and "Real Lamp" in fell[0] and name4 in fell[0], "what a player sold comes first where the hammer fell", fell[:1])
    street = (sql(f"INSERT INTO v3_stall_stock (userid, item, qty, price) VALUES (3, {lamp}, 1, 60), ({who[2]}, {lamp}, 1, 60)"), a.get("/stall.php")[2])[1]
    check(street.index("Real Stall") < street.index("Residents, who are played by the computer") < street.index("Odd Lids"), "and along the stalls")

    php(f"$col = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [{who[2]}]); for ($i = 0; $i < 20; $i++) {{ $c = $col; unset($c['userid']); $c['username'] = $c['login_name'] = \"Real Row{{$i}} (resident)\"; $c['email'] = \"row{{$i}}@example.invalid\"; $id = $db->insert('users', $c); $db->insert('v3_stalls', ['userid' => $id, 'name' => \"Row{{$i}}'s Lids (resident)\", 'opened' => 1]); $db->insert('v3_stall_stock', ['userid' => $id, 'item' => {lamp}, 'qty' => 1, 'price' => 60, 'since' => 1]); }}")
    street, whole = a.get("/stall.php")[2], a.get("/stall.php?all")[2]
    mark = lambda b: len(re.findall(r"<a href='stall\.php\?u=", b))
    check(mark(street) == 13 and "And 9 more" in street and mark(whole) == 22 and "more</a>" not in whole and "Real Stall" in street, "a player's stall, a dozen of the residents' and the rest behind a link", [mark(street), mark(whole)])
    check("Lids (resident)" not in street and "Lids</b>" in street and "Row0 (resident)" in street, "and only the owner carries the mark")

    print("What it costs")
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY, imTIME) SELECT itmid, IF(itmid % 5, {who[0]}, 3), 500 + itmid, 'money', 3, itmid FROM items ORDER BY itmid LIMIT 140")
    for path in ("/itemmarket.php", "/itemmarket.php?sort=new&who=players", "/itemmarket.php?see=wanted", "/auction.php", "/stall.php", f"/iteminfo.php?ID={lamp}", "/stocks.php"):
        sql("DELETE FROM v4_sold_now")
        body = a.get(path)[2]
        q, size = int((re.search(r"(\d+) queries", body) or [0, 99])[1]), len(gzip.compress(body.encode("latin-1"), 6))
        check(q <= 24 and size <= 24000 and not BAD.search(body), f"{path} keeps to its budget: {q} queries, {size} bytes", BAD.findall(body))
    sql("DELETE FROM inventory WHERE inv_userid = 2; INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) SELECT itmid, 2, 1 + itmid % 7 FROM items ORDER BY itmid DESC LIMIT 300; UPDATE users SET level = 60 WHERE userid = 2; REPLACE INTO v3_stalls (userid, name, opened) VALUES (2, 'Mine', 1)")
    php("$i = array_column($db->all('SELECT `itmid` FROM `items` ORDER BY `itmid` DESC'), 'itmid'); for ($n = 0; $n < 60; $n++) { $r = $db->insert('v3_recipes', ['name' => \"Real Recipe {$n}\", 'result_item' => $i[$n], 'result_qty' => 1, 'min_level' => 1, 'cost' => 10 + $n, 'enabled' => 1]); for ($k = 1; $k < 4; $k++) { $db->insert('v3_recipe_parts', ['recipe' => $r, 'item' => $i[$n + 7 * $k], 'qty' => $n % 2 ? 1 : 9]); } }")
    for path, first in (("/auction.php", "class='pick'"), ("/stall.php?mine", "class='pick'"), ("/craft.php", "class='parts'")):
        body = a.get(path)[2]
        q, size = int((re.search(r"(\d+) queries", body) or [0, 99])[1]), len(gzip.compress(body.encode("latin-1"), 6))
        check(q <= 24 and size <= 24000 and first in body and body[body.index(first):].count("class='item-art'") > 10 and not BAD.search(body), f"and with a full bag, {path}: {q} queries, {size} bytes", BAD.findall(body))

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
