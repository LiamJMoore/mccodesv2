#!/usr/bin/env python3
"""The money pages and the item pictures, end to end over HTTP, checked against the database."""
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def money(uid=2):
    return int(sql(f"SELECT money FROM users WHERE userid = {uid}")[0][0])


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return " ".join(re.sub(r"<[^>]+>", " ", m.group(0)).split()) if m else "(nothing said)"


def act(s, page, **post):
    _, _, body = s.get(page)
    token = re.search(r"name='verf' value='([^']+)'", body)
    code, _, body = s.get(page, dict(post, verf=token.group(1) if token else ""))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def at_once(srv, page, n, **post):
    """n logins of player1 send the same action at the same moment; returns what each was told"""
    ready, out = [], []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, re.search(r"name='verf' value='([^']+)'", s.get(page)[2]).group(1)))
    gate = threading.Barrier(n)

    def go(s, token):
        gate.wait()
        out.append(said(s.get(page, dict(post, verf=token))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))


def php(code):
    r = subprocess.run(["php", "-d", "display_errors=1", "-d", "error_reporting=-1", "-r", "chdir($argv[1]);" + code, ROOT], capture_output=True, text=True)
    return (r.stdout + r.stderr).strip()


def reset():
    for t in ("v3_auctions", "v4_auction_bids", "v3_bounties", "v3_investments", "v3_loans", "v3_stock_holdings", "v3_stalls", "v3_stall_stock", "inventory", "v3_ledger", "events", "v3_perks", "v3_perk_uses"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, bankmoney = 50000, cybermoney = -1, crystals = 200, level = 10, signedup = 1, hp = maxhp, jail = 0, hospital = 0, location = 1 WHERE userid IN (2, 3, 4)")


def bank(s):
    print("Banks")
    text, _ = act_on(s, "/bank.php", "deposit", deposit="1000")
    check("$850" in text and money() == 99000 and bal("bankmoney") == 50850, "a deposit pays 15% and the page says so", text)
    text, _ = act_on(s, "/bank.php", "withdraw", withdraw="850")
    check(money() == 99850 and bal("bankmoney") == 50000, "taking it out is free", text)
    for bad in ("0", "1e9", "abc", "", "5.5", "9" * 25):
        act_on(s, "/bank.php", "withdraw", withdraw=bad)
        act_on(s, "/bank.php", "deposit", deposit=bad)
    check(money() == 99850 and bal("bankmoney") == 50000, "an amount that is not a whole number above nothing moves nothing")
    act_on(s, "/bank.php", "withdraw", withdraw="-500")
    check(money() == 100350 and bal("bankmoney") == 49500, "a minus sign is dropped, as everywhere in the game: it never turns a withdrawal round", (money(), bal("bankmoney")))
    act_on(s, "/bank.php", "withdraw", withdraw="-99999999")
    check(money() == 100350 and bal("bankmoney") == 49500, "and never takes out more than is there")
    sql("UPDATE users SET money = 99850, bankmoney = 50000 WHERE userid = 2")
    s.get("/bank.php?action=withdraw", {"withdraw": "100"})
    s.get("/bank.php?action=withdraw&withdraw=100")
    check(money() == 99850, "without the form's token nothing moves")
    _, _, body = s.get("/bank.php")
    check("2% a year" in body and "each day" not in body, "the page gives the interest the nightly job pays")
    text, _ = act_on(s, "/cyberbank.php", "buy")
    check("do not have enough" in text and bal("cybermoney") == -1, "the Cyber Bank is not opened on credit", text)


def invest_loan(s):
    print("Investments and the loan shark")
    text, _ = act(s, "/invest.php", do="open", amount="20000", days="8")
    check("one of the terms" in text and money() == 99850, "a term that is not offered is refused", text)
    act(s, "/invest.php", do="open", amount="20000", days="30")
    sql("UPDATE v3_investments SET matures = UNIX_TIMESTAMP() - 1, rate = 180")
    out = at_once(SRV, "/invest.php", 5, do="close")
    check(sum("Paid out" in x for x in out) == 1 and money() == 103450, "five logins collecting at once: 18% on $20,000 is paid once", (out, money()))
    text, body = act(s, "/loanshark.php", do="borrow", amount="10000")
    check("counts it out" in text and "$10,500" in body and "$13,500" in body, "the climb shows what is owed today and on the seventh day")
    text, _ = act(s, "/loanshark.php", do="borrow", amount="10000")
    check("No" in text and money() == 113450, "one loan at a time", text)
    act(s, "/loanshark.php", do="repay", amount="99999999")
    check(one("SELECT COUNT(*) FROM v3_loans") == "0" and money() == 102950, "paying too much takes only what is owed", money())


def stocks(s):
    print("Stocks")
    sql("UPDATE settings SET conf_value = UNIX_TIMESTAMP() DIV 60 WHERE conf_name = 'engine_stock_tick'")       # a tick far ahead: no price moves between reading it and paying it
    sid, price = sql("SELECT id, price FROM v3_stocks WHERE symbol = 'PAWN'")[0]
    before = money()
    text, body = act(s, f"/stocks.php?s={sid}", do="buy", stock=sid, shares="10")
    cost = int(price) * 10
    fee = -(-cost * 15 // 1000)
    check("Bought 10" in text and money() == before - cost - fee, "ten shares cost ten prices and the fee", (text, before - money()))
    check("Golden Pawn Holdings" in body and "<dt>You hold</dt><dd>10</dd>" in body, "the page stays on the company that was traded")
    for bad in ("-9999999", "0", "9999999", "2000000001", "9999999999999"):
        act(s, "/stocks.php", do="buy", stock=sid, shares=bad)
    act(s, "/stocks.php", do="sell", stock=sid, shares="11")
    act(s, "/stocks.php", do="buy", stock="99999", shares="1")
    check(one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}") == "10" and money() == before - cost - fee, "no negative lots, nothing that cannot be paid for, nothing sold that is not held")
    code, _, body = s.get("/stocks.php?s=99999&d=55")
    check(code == 200 and "class='company'" in body, "a company or range that does not exist shows one that does")
    said_twice = php("""require "engine/mods/Stocks.php"; require "engine/mods/StockFloor.php"; $s = ["symbol" => "NEON", "swing" => 45]; mt_srand(3); $p = []; $x = 850; $t0 = 1700000000 - 1700000000 % 900;
        for ($i = 0; $i < 400; $i++) { $x = max(1, (int)round($x * (1 + mt_rand(-450, 450) / 10000))); $p[] = [$t0 + $i * 900, $x]; }
        $ok = true; $n = 0;
        for ($cut = 60; $cut < 400; $cut += 17) { $now = $p[$cut][0] + 5; $a = stock_news($s, array_slice($p, 0, $cut + 1), 50, $now); $q = $p; for ($i = $cut + 1; $i < 400; $i++) { $q[$i][1] = 5000 - $q[$i][1]; }
            $later = array_values(array_filter(stock_news($s, $p, 500, $p[399][0] + 5), fn ($l) => intdiv($l["at"], 21600) < intdiv($now, 21600)));
            $ok = $ok && $a === array_slice($later, 0, 50); $n += count($a); foreach ($a as $l) { $ok = $ok && $l["at"] < $now && $l["text"] !== ""; } }
        echo $ok && $n > 50 ? "same" : "different";""")
    check(said_twice == "same", "the paper is the same whatever happens next: a story never depends on a later price", said_twice)


def auction(s, b, c):
    print("Auction house")
    reset()
    item = one("SELECT itmid FROM items ORDER BY itmid LIMIT 1")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 4, 3)")
    inv = one("SELECT inv_id FROM inventory")
    act(c, "/auction.php", do="list", inv=inv, qty="2", start="1000", hours="1")
    lot = one("SELECT id FROM v3_auctions")
    state = b.get("/auction.php?live=1")[2]
    check('"state"' in state, "the page can ask whether anything changed", state)
    act(b, "/auction.php", do="bid", id=lot, amount="1000")
    check(b.get("/auction.php?live=1")[2] != state, "and a bid is a change")
    out = at_once(SRV, "/auction.php", 6, do="bid", id=lot, amount="1100")
    check(sum("highest bidder." in x and "held" not in x.lower().split("highest")[0] and "already" not in x for x in out) == 1 and money() == 98900 and money(3) == 100000, "six logins with the same bid at once: it stands once, and the bid it beat goes back", (out, money(), money(3)))
    check(one(f"SELECT GROUP_CONCAT(CONCAT(bidder, ':', amount) ORDER BY id) FROM v4_auction_bids WHERE auction = {lot}") == "3:1000,2:1100", "the lot keeps the story of both bids, and of nothing that was refused")
    _, _, body = b.get(f"/auction.php?lot={lot}")
    check("player1 went over you" in re.sub(r"<[^>]+>", "", body) and "value='1155'" in body, "the player who was beaten is told by whom, and what it would take")
    text, _ = act(c, "/auction.php", do="cancel", id=lot)
    check("someone has bid" in text and one(f"SELECT status FROM v3_auctions WHERE id = {lot}") == "open", "a lot with a bid on it stays up", text)
    s.get("/auction.php", {"do": "bid", "id": lot, "amount": "99999"})
    check(one(f"SELECT bid FROM v3_auctions WHERE id = {lot}") == "1100", "a bid without the form's token does not count")


def bench(s):
    print("Workshop")
    reset()
    # a fresh game has no recipes: two sandwiches and a bat, somehow, make a jacket
    sql("DELETE FROM v3_recipes")
    sql("DELETE FROM v3_recipe_parts")
    sql("INSERT INTO v3_recipes (name, result_item, result_qty, min_level, cost, enabled) VALUES ('Patched jacket', 3, 1, 1, 250, 1)")
    sql("INSERT INTO v3_recipe_parts (recipe, item, qty) SELECT id, 1, 2 FROM v3_recipes")
    sql("INSERT INTO v3_recipe_parts (recipe, item, qty) SELECT id, 2, 1 FROM v3_recipes")
    r, cost = sql("SELECT id, cost FROM v3_recipes WHERE enabled = 1 AND min_level <= 10 ORDER BY id LIMIT 1")[0]
    parts = sql(f"SELECT item, qty FROM v3_recipe_parts WHERE recipe = {r}")
    _, _, body = s.get("/craft.php")
    check("Missing something" in body and "class='gone'" in body and ("sold here at" in body or "sold at" in body), "what is missing is shown, with where to buy it")
    for i, q in parts:
        sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({i}, 2, {int(q) * 2})")
    text, _ = act(s, "/craft.php", recipe=r, times="3")
    check("Not made" in text and one("SELECT SUM(inv_qty) FROM inventory") == str(sum(int(q) * 2 for _, q in parts)), "three cannot be made from parts for two, and nothing is lost trying", text)
    out = at_once(SRV, "/craft.php", 5, recipe=r, times="2")
    made = one(f"SELECT result_qty * 2 FROM v3_recipes WHERE id = {r}")
    check(sum("Made!" in x for x in out) == 1 and sql("SELECT delta FROM v3_ledger WHERE page = 'craft.php' AND delta < 0") == [[str(-2 * int(cost))]] and one(f"SELECT SUM(inv_qty) FROM inventory WHERE inv_itemid = (SELECT result_item FROM v3_recipes WHERE id = {r})") == made, "five logins making the last two at once: two are made", out)


def stalls(s, b):
    print("Stalls")
    reset()
    item = one("SELECT itmid FROM items WHERE itmbuyprice > 0 ORDER BY itmid LIMIT 1")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 2, 5)")
    act(s, "/stall.php?mine", do="open", name="Odds & <b>Ends</b> 'n' Co")
    act(s, "/stall.php?mine", do="add", inv=one("SELECT inv_id FROM inventory"), qty="5", price="700")
    _, _, body = b.get("/stall.php")
    check("Odds &amp; Ends &#039;n&#039; Co" in body or "Odds &amp; Ends &#39;n&#39; Co" in body, "a stall's name is shown as words, never as markup")
    line = one("SELECT id FROM v3_stall_stock")
    text, _ = act(b, "/stall.php?u=2", do="buy", line=line, qty="2", price="1")
    check("price has changed" in text and money(3) == 100000, "a buyer cannot name their own price", text)
    act(b, "/stall.php?u=2", do="buy", line=line, qty="2", price="700")
    _, _, body = s.get("/stall.php?mine")
    check(money(3) == 98600 and money() == 76400 and "<dd>$1,400</dd>" in body, "a sale goes straight to the owner and into the week's takings", (money(3), money()))


def hitlist(s, b):
    print("Hitlist")
    text, _ = act(s, "/bounties.php", do="place", target="player2", amount="5000")
    check("Bounty placed" in text and one("SELECT target FROM v3_bounties") == "3", "a bounty can be placed by name", text)
    for who in ("nobody at all", "player1", "0", "-3", "' OR 1=1 -- "):
        act(s, "/bounties.php", do="place", target=who, amount="5000")
    act(s, "/bounties.php", do="place", target="player2", amount="999")
    check(one("SELECT COUNT(*) FROM v3_bounties") == "1", "not on nobody, not on yourself, not for less than the least")
    _, _, body = b.get("/bounties.php")
    check("on your own head" in body, "the board tells you when it is you")


def crystals(s):
    print("Crystal shop and store")
    sql("UPDATE users SET brave = 0 WHERE userid = 2")
    for what in ("money", "level", "", "brave`=99 -- "):
        act(s, "/crystalshop.php", do="refill", what=what)
    act(s, "/crystalshop.php", do="show", what="kingpin")
    check(bal("crystals") == 200 and one("SELECT COUNT(*) FROM v3_perks") == "0", "only what is on the shelf can be bought, only what is owned can be worn")
    text, _ = act(s, "/crystalshop.php", do="refill", what="brave")
    check("Done." in text and bal("crystals") == 192, "a refill costs its price", text)
    _, _, body = s.get("/store.php")
    shown = [int(x) for x in re.findall(r"<span>gold</span><strong>&pound;(\d+)\.99", body)]
    till = re.search(r"<form class='till'.*?</form>", s.get("/store.php?buy=1")[2], re.S).group(0)
    check(shown == [1, 4, 9, 19, 49] and "data-play" not in till and "data-left" not in body.split('class="page"')[-1], "the store shows its five prices, hands over to the payment page plainly, and has no clock", shown)


def ledger(s):
    print("Statement")
    reset()
    act_on(s, "/bank.php", "deposit", deposit="1000")
    sql("INSERT INTO v3_ledger (userid, wallet, delta, at, page, note) VALUES (2, 'money', 4321, UNIX_TIMESTAMP(), 'criminal.php', '<i>A job</i>'), (3, 'money', 7777, UNIX_TIMESTAMP(), 'criminal.php', '')")
    _, _, body = s.get("/ledger.php")
    check("<strong>$4,321</strong>" in body and "<strong>Nothing</strong>" in body, "the week counts what was earned, and not what was moved to the bank")
    check("&lt;i&gt;A job" in body and "7,777" not in body, "notes are shown as words, and only your own lines")


def pictures(s):
    print("Item pictures")
    out = php(r"""require "engine/ItemArt.php"; $w = require "engine/world/items.php"; $bad = []; $kinds = [];
        foreach ($w["items"] as $v) { $k = item_art_kind(["itmname" => $v[1], "weapon" => $v[5]["weapon"] ?? 0, "armor" => $v[5]["armor"] ?? 0]); $kinds[$k] = 1; }
        foreach (array_merge(MCC_ITEM_PHRASES, MCC_ITEM_HOLDERS, array_combine(array_keys(MCC_ITEM_WORDS), array_keys(MCC_ITEM_WORDS))) as $k) { if ($k !== null && !isset(MCC_ITEM_SHAPES[$k])) { $bad[] = $k; } }
        foreach (MCC_ITEM_SHAPES as $k => $_) { $x = simplexml_load_string("<svg xmlns=\"http://www.w3.org/2000/svg\">" . item_art_draw($k, 1) . "</svg>"); if ($x === false || preg_match("/ (fill|stroke)=''/", item_art_draw($k, 1))) { $bad[] = $k; } }
        foreach ([[], ["itmname" => ""], ["itmname" => "\xe9\xff<script>"], ["itmname" => "Zorblax", "weapon" => 500], ["itmname" => "Thing", "armor" => 3], ["itmname" => null, "itmid" => null]] as $i) { if (!str_contains(item_art($i), "<svg") || str_contains(item_art($i), "script")) { $bad[] = "odd"; } }
        echo count(MCC_ITEM_SHAPES) >= 60 && count($kinds) >= 55 && !$bad ? "fine" : "bad: " . implode(" ", $bad) . " " . count($kinds);""")
    check(out == "fine", "every shape draws, every word leads to one, and an item nobody has heard of still gets a picture", out)
    reset()
    # a bag with one of everything the ready-made city sells
    cols = ", ".join(c[0] for c in sql("SHOW COLUMNS FROM items") if c[0] not in ("itmid", "itmname"))
    names = php("""$w = require "engine/world/items.php"; echo implode("|", array_column($w["items"], 1));""").split("|")
    for name in names[:120]:
        sql(f"INSERT INTO items (itmname, {cols}) SELECT '" + name.replace("'", "''") + f"', {cols} FROM items WHERE itmid = 1")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) SELECT itmid, 2, 1 FROM items")
    _, _, body = s.get("/auction.php")
    ids = re.findall(r"<g id='(ia-[^']+)'", body)
    check(len(ids) == len(set(ids)) and len(ids) > 40 and set(re.findall(r"href='#(ia-[^']+)'", body)) <= set(ids), "a full bag draws each picture once and points to it after that", len(ids))


def lean(s):
    print("Every page")
    for page in ("bank", "cyberbank", "invest", "stocks", "auction", "craft", "stall", "crystalshop", "loanshark", "bounties", "ledger", "store", "purchases"):
        code, _, body = s.get(f"/{page}.php")
        m = re.search(r"(\d+) queries", body)
        n = int(m.group(1)) if m else -1
        if code == 200 and n > 24:                 # the first page after a quarter hour also moves the share prices, once: what the page itself costs is the next load
            code, _, body = s.get(f"/{page}.php")
            m = re.search(r"(\d+) queries", body)
            n = int(m.group(1)) if m else -1
        check(code == 200 and n <= 24 and "Warning" not in body and "Critical Error" not in body and "Deprecated" not in body, f"{page}.php is clean, with {n} queries" if m else f"{page}.php is clean")


def bal(column, uid=2):
    return int(sql(f"SELECT {column} FROM users WHERE userid = {uid}")[0][0])


def act_on(s, page, action, **post):
    """for the banks, where each counter has a form and a token of its own"""
    _, _, body = s.get(page)
    token = re.search(re.escape(f"?action={action}'") + r"[^>]*><input type='hidden' name='verf' value='([^']+)'", body)
    code, _, body = s.get(f"{page}?action={action}", dict(post, verf=token.group(1) if token else ""))
    assert code == 200 and "Critical Error" not in body, body[-600:]
    return said(body), body


with Server(int(os.environ.get("MCC_TEST_PORT", "8990"))) as SRV:
    people = []
    for n in (1, 2, 3):
        x = Session(SRV.base)
        x.login(f"player{n}", f"playerpass{n}")
        x.get("/index.php")
        people.append(x)
    s, b, c = people
    s.get("/stocks.php")
    reset()
    bank(s)
    invest_loan(s)
    stocks(s)
    auction(s, b, c)
    bench(s)
    stalls(s, b)
    hitlist(s, b)
    crystals(s)
    ledger(s)
    pictures(s)
    lean(s)
print("All money checks passed." if not failed else f"{failed} FAILED.")
sys.exit(1 if failed else 0)
