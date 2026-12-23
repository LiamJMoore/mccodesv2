#!/usr/bin/env python3
"""Buying orders, what things really sell for, and one search over everything for sale: the rules (up_want_engine.php), then the real pages, and
the same thing asked for, sold into and called off by several browsers at once."""
import gzip
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
P1, P2, P3 = ("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(float(r[0][0])) if r and r[0][0] not in ("NULL", "") else 0


def cash(who):
    return num(f"SELECT money FROM users WHERE userid = {who}")


def has(who, item):
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}")


def held():
    return num("SELECT COALESCE(SUM(left_n * price), 0) FROM v4_wants WHERE state = 'open'")


def said(html):
    m = re.search(r"class='outcome[^>]*>(.*?)</section>", html, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(1))).strip() if m else ""


def tok(html):
    m = re.search(r"name='verf' value='([^']+)'", html)
    return m.group(1) if m else ""


def make(name, buy=1000, sell=400):
    sql("INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) "
        f"VALUES (1, '{name}', '', {buy}, {sell}, 1, 0, '', 0, '', 0, '', 0, 0)")
    return num(f"SELECT MAX(itmid) FROM items WHERE itmname = '{name}'")


def give(who, item, qty):
    sql(f"DELETE FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}; INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, {who}, {qty})")
    return num(f"SELECT inv_id FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}")


BOARD = "/itemmarket.php?see=wanted"
r = subprocess.run(["php", "tests/v4/up_want_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "want done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too

with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
    def login(who):
        s = Session(srv.base)
        s.login(*who)
        return s

    def post(s, path, form, at=""):
        return s.get(path, {**form, "verf": tok(s.get(at or f"{BOARD}&item={lens}")[2])})[2]

    def together(jobs):
        """[(session, path, form)], every one sent at the same moment, each with a token of its own"""
        ready = [(s, path, {**form, "verf": tok(s.get(f"{BOARD}&item={lens}")[2])}) for s, path, form in jobs]
        gate, out = threading.Barrier(len(ready)), [None] * len(ready)

        def go(i, s, path, form):
            gate.wait()
            out[i] = s.get(path, form)[2]
        threads = [threading.Thread(target=go, args=(i, *j)) for i, j in enumerate(ready)]
        [t.start() for t in threads]
        [t.join() for t in threads]
        return [said(x) for x in out]

    login(P1).get("/index.php")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'; UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    sql("DELETE FROM events; DELETE FROM v4_wants; DELETE FROM inventory; DELETE FROM itemmarket; DELETE FROM v3_stall_stock; DELETE FROM v3_auctions; DELETE FROM v4_sold; DELETE FROM v4_sold_now; DELETE FROM v4_sold_pairs; "
        "UPDATE users SET money = 20000, jail = 0, hospital = 0, level = 5 WHERE userid IN (2, 3, 4)")
    # each of the three is somebody: another device each, and no address to share
    a, b, c = login(P1), login(P2), login(P3)
    lens = make("Zebra Lens")

    # ---- asking
    page = a.get(f"{BOARD}&q=zebra")[2]
    check("Ask for one" in page and f"see=wanted&amp;item={lens}" in page, "looking for a thing nobody has leads to asking for one")
    page = a.get(f"{BOARD}&item={lens}")[2]
    check("For each I pay" in page and "$20,000" in page and "A shop gives <b>$400</b>" in page, "the form says what you have and what a shop gives")
    want = {"qty": "10", "price": "900", "days": "3"}
    a.get(f"{BOARD}&action=want&item={lens}", {**want, "verf": "nope"})
    check(num("SELECT COUNT(*) FROM v4_wants") == 0 and cash(2) == 20000, "a forged form asks for nothing")
    out = together([(login(P1), f"{BOARD}&action=want&item={lens}", want) for _ in range(5)])
    check(num("SELECT COUNT(*) FROM v4_wants") == 1 and cash(2) == 11000 and held() == 9000, "five browsers put the same order up at once: one order, paid once", out)
    lot = num("SELECT id FROM v4_wants")
    page = post(a, f"{BOARD}&action=want&item={make('Zebra Glass')}", {"qty": "100", "price": "900", "days": "3"})
    check("do not have that on you" in page and "value='100'" in page and cash(2) == 11000, "what cannot be paid is refused, and what was typed is still there", said(page))

    # ---- selling into it
    page = b.get(BOARD)[2]
    check("Zebra Lens" in page and "10 wanted" in page and "You have none to sell" in page and f"action=fill&amp;ID={lot}" not in page, "everybody sees it, and it offers no button to somebody with none")
    give(3, lens, 8)
    give(4, lens, 8)
    page = b.get(BOARD)[2]
    check(f"action=fill&amp;ID={lot}" in page and "max='8'" in page, "whoever holds some can sell on the spot")
    bag = b.get(f"/inventory.php?ID={num(f'SELECT inv_id FROM inventory WHERE inv_userid = 3 AND inv_itemid = {lens}')}")[2]
    check("$900" in bag and "on the spot" in bag and f"see=wanted&amp;ID={lot}" in bag, "the bag says so too")
    out = together([(login(P2), f"/itemmarket.php?action=fill&ID={lot}", {"QTY": "8"}), (login(P3), f"/itemmarket.php?action=fill&ID={lot}", {"QTY": "8"})])
    check(sorted([has(3, lens), has(4, lens)]) == [0, 8] and has(2, lens) == 8 and cash(3) + cash(4) == 47200 and held() == 1800, "two people sell eight each into the last ten at once: one does, the other keeps theirs", out)
    rich, late = (3, 4) if cash(3) > cash(4) else (4, 3)
    who = P2 if late == 3 else P3
    out = together([(login(who), f"/itemmarket.php?action=fill&ID={lot}", {"QTY": "2"}) for _ in range(5)])
    check(has(late, lens) == 6 and has(2, lens) == 10 and cash(late) == 21800 and held() == 0 and num(f"SELECT state = 'done' AND left_n = 0 FROM v4_wants WHERE id = {lot}") == 1, "five browsers sell the last two at once: sold once, and the order is done", out)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%for your buying order%'") == 2 and "bought Zebra Lens" in sql("SELECT imbCONTENT FROM imbuylogs ORDER BY imbID DESC LIMIT 1")[0][0], "the buyer hears of each, and staff can read it")

    # ---- calling it off, and the end
    post(a, f"{BOARD}&action=want&item={lens}", {"qty": "4", "price": "500", "days": "1"})
    lot = num("SELECT MAX(id) FROM v4_wants")
    check("Call it off" in a.get(BOARD)[2] and "Nothing to call off" in post(b, f"{BOARD}&action=off&ID={lot}", {}) and held() == 2000, "only whose it is can call it off")
    before = cash(2) + held() + cash(late)
    out = together([(login(P1), f"{BOARD}&action=off&ID={lot}", {}) for _ in range(3)] + [(login(who), f"/itemmarket.php?action=fill&ID={lot}", {"QTY": "4"}) for _ in range(2)])
    check(held() == 0 and cash(2) + cash(late) == before and has(2, lens) + has(late, lens) == 16 and has(late, lens) in (2, 6), "called off three times while two sell into it: one or the other, and no dollar more or less", out)
    post(a, f"{BOARD}&action=want&item={lens}", {"qty": "3", "price": "500", "days": "1"})
    sql("UPDATE v4_wants SET ends = 5 WHERE state = 'open'; UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_city_due'")
    before = cash(2)
    eager = [login(P2) for _ in range(5)]
    gate = threading.Barrier(5)

    def look(s):
        gate.wait()
        s.get(BOARD)
    ts = [threading.Thread(target=look, args=(s,)) for s in eager]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(cash(2) == before + 1500 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%buying order for Zebra Lens is over%'") == 1, "five people open the board as an order ends: the rest comes back once", cash(2) - before)
    post(a, f"{BOARD}&action=want&item={lens}", {"qty": "3", "price": "500", "days": "1"})
    sql("UPDATE v4_wants SET ends = 5 WHERE state = 'open'; UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_city_due'")
    c.get("/index.php")
    check(held() == 0 and cash(2) == before + 1500, "and it comes back by the city's clock when nobody opens the market at all")

    sql(f"INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) SELECT 2, {lens}, 10, 5, 5, 1, 5 FROM seq_1_to_60; UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_city_due'")
    before = cash(2)
    q = [int((re.search(r"(\d+) queries", a.get(BOARD)[2]) or [0, 999])[1]) for _ in range(2)]
    check(max(q) <= 24 and held() == 0 and cash(2) == before + 3000, "sixty orders end at once: all are paid back, and the page that is opened then does not do that work itself", (q, cash(2) - before))

    # ---- a star, and a shared device
    post(a, f"{BOARD}&action=want&item={lens}", {"qty": "2", "price": "500", "days": "1"})
    lot = num("SELECT MAX(id) FROM v4_wants")
    give(3, lens, 5)
    sql(f"INSERT INTO v4_kit_stars (userid, item) VALUES (3, {lens})")
    check("has a star on" in b.get(BOARD)[2] and "star on it" in post(b, f"/itemmarket.php?action=fill&ID={lot}", {"QTY": "1"}) and has(3, lens) == 5, "what has a star on is not sold, whatever is sent")
    sql("DELETE FROM v4_kit_stars")
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('same', 2, 1, UNIX_TIMESTAMP()), ('same', 3, 1, UNIX_TIMESTAMP())")
    check("too close" in post(b, f"/itemmarket.php?action=fill&ID={lot}", {"QTY": "1"}) and has(3, lens) == 5 and held() == 1000, "two accounts on one device cannot pay each other this way")
    sql("DELETE FROM v4_marks WHERE mark = 'same'")

    # ---- prices from every place
    sql("DELETE FROM v4_sold; DELETE FROM v4_sold_pairs; DELETE FROM v4_sold_now; UPDATE users SET money = 90000 WHERE userid IN (2, 3, 4); DELETE FROM v3_stalls")
    cup = make("Zebra Cup")
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) VALUES ({cup}, 3, 800, 'money', 5), ({cup}, 3, 7, 'crystals', 1); UPDATE users SET crystals = 50 WHERE userid = 2")
    sql(f"INSERT INTO v3_stalls (userid, name, opened) VALUES (4, 'Third Stall', 1); INSERT INTO v3_stall_stock (userid, item, qty, price) VALUES (4, {cup}, 5, 820)")
    sql(f"INSERT INTO v3_auctions (seller, item, qty, start_bid, bid, bidder, ends, status, created) VALUES (3, {cup}, 2, 1600, 1680, 4, UNIX_TIMESTAMP() + 9000, 'open', 1)")
    one, gold, stall, auct = num("SELECT MIN(imID) FROM itemmarket"), num("SELECT MAX(imID) FROM itemmarket"), num("SELECT MAX(id) FROM v3_stall_stock"), num("SELECT MAX(id) FROM v3_auctions")
    page = a.get("/itemmarket.php?q=zebra")[2]
    check(all(x in page for x in ("$800", "7 crystals", "$820", "at their stall", "at auction", "$882", "Go and bid", f"stall.php?u=4", f"auction.php?lot={auct}")) and page.count("<tr") == 5, "one search finds it on the market, at a stall and at auction")
    check(all(page.index(x) < page.index(y) for x, y in (("$800", "$820"), ("$820", "$882"))) and "to buy things like that" in b.get("/itemmarket.php?q=zebra")[2] and "at auction" not in a.get("/itemmarket.php?q=zebra&at=s")[2], "cheapest first, orders for it are mentioned, and one place can be asked alone")
    post(a, f"/itemmarket.php?action=buy&ID={one}", {"QTY": "1"}, "/itemmarket.php")
    post(a, f"/itemmarket.php?action=buy&ID={gold}", {"QTY": "1"}, "/itemmarket.php")
    post(a, "/stall.php?u=4", {"do": "buy", "line": stall, "qty": "1", "price": "820"}, "/stall.php?u=4")
    sql(f"UPDATE v3_auctions SET ends = 5 WHERE id = {auct}")
    a.get("/auction.php")
    post(c, f"{BOARD}&action=want&item={cup}", {"qty": "2", "price": "810", "days": "1"})
    post(a, f"/itemmarket.php?action=fill&ID={num('SELECT MAX(id) FROM v4_wants')}", {"QTY": "1"})
    check(num("SELECT SUM(pairs) FROM v4_sold") == 3 and num("SELECT SUM(n) FROM v4_sold") == 5 and num("SELECT SUM(money) FROM v4_sold") == 800 + 820 + 1680 + 810, "a sale at each of the four is noted at what it really brought, one for gold is not, and the two who dealt twice count once", sql("SELECT * FROM v4_sold"))
    page = a.get(f"/iteminfo.php?ID={cup}")[2]
    fig = re.search(r"class=\"fig\"><b>\$(\d+)", page)
    check(fig and 800 <= int(fig.group(1)) <= 840 and "usually sells for" in page and "trail tall" in page, "the item's own page shows the usual price and the line", fig and fig.group(1))
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) VALUES ({cup}, 4, 80000, 'money', 1)")
    post(b, f"/itemmarket.php?action=buy&ID={num('SELECT MAX(imID) FROM itemmarket')}", {"QTY": "1"}, "/itemmarket.php")
    again = re.search(r"class=\"fig\"><b>\$(\d+)", a.get(f"/iteminfo.php?ID={cup}")[2])
    check(num("SELECT COUNT(*) FROM v4_sold WHERE step > 100") == 1 and again and 800 <= int(again.group(1)) <= 840, "somebody pays a hundred times too much, and it does not move", again and again.group(1))
    inv = give(2, cup, 3)
    pages = [a.get(f"/inventory.php?ID={inv}")[2], a.get("/auction.php")[2], a.get(f"{BOARD}&item={cup}")[2], a.get("/itemmarket.php?q=zebra")[2]]
    check(["sually" in p or "the usual" in p for p in pages] == [True] * 4 and "sually" in a.get("/stall.php?u=4")[2], "it stands beside listing, putting up for auction, asking, buying and a stall's price", ["sually" in p or "the usual" in p for p in pages])

    # ---- what people type, and the budget
    check("Nothing like that" in a.get("/itemmarket.php?q=%27%20OR%201%3D1%20--%20&at=x")[2] and a.get(BOARD + "&q=%25%27&type=9999999&p=99999999&item=-4&ID=77777")[0] == 200, "the search takes nothing for SQL")
    bad = a.get("/itemmarket.php?see=wanted&q=%3Cscript%3Ealert(1)%3C/script%3E")[2]
    check("<script>alert(1)" not in bad, "nor for a page")
    sql("DELETE FROM v4_sold_now; DELETE FROM v4_wants")
    sql("INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) SELECT itmid, 3, 500 + itmid, 'money', 3 FROM items")
    sql("INSERT INTO v3_stall_stock (userid, item, qty, price) SELECT 4, itmid, 3, 600 + itmid FROM items ON DUPLICATE KEY UPDATE qty = 3")
    sql("INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) SELECT 3 + (itmid % 2), itmid, 700, 5, 5, 1, UNIX_TIMESTAMP() + 90000 FROM items")
    sql("INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) SELECT 2, itmid, 700, 5, 5, 1, UNIX_TIMESTAMP() + 90000 FROM items LIMIT 10")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) SELECT itmid, 2, 4 FROM items")
    sql("INSERT IGNORE INTO v4_sold (item, day, step, pairs, n, money) SELECT i.itmid, CURDATE() - INTERVAL seq DAY, 60 + seq % 8, 2, 2, 1200 FROM items AS i, seq_0_to_27")
    for at in ("/itemmarket.php", "/itemmarket.php?q=a&p=2", BOARD, f"{BOARD}&item={cup}", f"{BOARD}&q=a&p=2", f"/iteminfo.php?ID={cup}", f"/inventory.php?ID={inv}", "/auction.php", "/stall.php?mine"):
        sql("UPDATE events SET evREAD = 0 WHERE evUSER = 2 ORDER BY evID DESC LIMIT 3")          # with something new under the bell, which the header asks more for
        sql("DELETE FROM v4_sold_now")
        cold = a.get(at)[2]
        warm = a.get(at)[2]
        q = [int((re.search(r"(\d+) queries", p) or [0, 99])[1]) for p in (cold, warm)]
        size = len(gzip.compress(warm.encode("latin-1"), 6))
        check(max(q) <= 24 and size <= 24000 and "Warning" not in cold and "Deprecated" not in cold, f"with a full market {at} keeps to its budget", (q, size))

print("up_want: " + ("everything passed" if not failed else f"{failed} failed"))
sys.exit(1 if failed else 0)
