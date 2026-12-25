#!/usr/bin/env python3
"""What residents buy, on the ready-made city: the sums, the orders and their shelf (res2_market_engine.php), then the pages, and several browsers selling into
one order at the same moment.  python3 tests/v4/res2_market.py  (it installs the ready-made city over the game in config.php)"""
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


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def quiet():
    """nobody moves by themselves while pages are compared"""
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'; UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'; "
        "DELETE FROM settings WHERE conf_name IN ('engine_happening', 'engine_living', 'engine_weather'); INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_happening', 'off', 'string'), ('engine_living', 'off', 'string'), ('engine_weather', 'off', 'string')")


def token(html):
    m = re.search(r"name='verf' value='([^']+)'", html)
    return m.group(1) if m else ""


conf = {k: v for k, v in re.findall(r"'(hostname|username|password|database)'\s*=>\s*'([^']*)'", open(os.path.join(ROOT, "config.php"), encoding="latin-1").read())}
r = subprocess.run(["php", "tools/dev/setup.php", f"--host={conf['hostname']}", f"--user={conf['username']}", f"--pass={conf['password']}", f"--db={conf['database']}", "--players=3", "--world", "--force"], cwd=ROOT, capture_output=True, text=True)
check(r.returncode == 0, "the ready-made city is in", r.stdout[-300:] + r.stderr[-300:])
quiet()
for command in ("tools/dev/residents.php", "tests/v4/res2_market_engine.php"):
    r = subprocess.run(["php", command], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.replace("\nall good\n", "").rstrip(), flush=True)
    check(r.returncode == 0 and "Warning" not in r.stdout + r.stderr, f"{command} passes", r.stderr or r.stdout[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    def login(user="player1", password="playerpass1"):
        s = Session(srv.base)
        s.login(user, password)
        return s

    quiet()
    a = login()
    a.get("/index.php")
    sql("DELETE FROM events; DELETE FROM v4_wants; DELETE FROM inventory WHERE inv_userid = 2; DELETE FROM itemmarket; DELETE FROM v3_stall_stock; DELETE FROM v3_auctions; DELETE FROM v4_resident_sales; UPDATE users SET level = 1, money = 100, jail = 0, hospital = 0 WHERE userid = 2")
    umbrella = num("SELECT itmid FROM items WHERE itmname = 'Good Umbrella'")
    bid = num(f"SELECT bid FROM v4_resident_prices WHERE item = {umbrella}")
    who = num("SELECT MIN(userid) FROM v4_residents WHERE state = 1")

    # ---- the first thing a newcomer brings home
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({umbrella}, 2, 40)")
    inv = num(f"SELECT inv_id FROM inventory WHERE inv_userid = 2 AND inv_itemid = {umbrella}")
    line = f"Residents give up to ${bid} for this at the item market."
    item, bag = a.get(f"/iteminfo.php?ID={umbrella}")[2], a.get(f"/inventory.php?ID={inv}")[2]
    check(line in item and "Nobody has an order up for one." in item and line in bag, "with no order up its page and the bag say what residents would give")
    check(num("SELECT COUNT(*) FROM v4_resident_sales") == 0, "and looking counts nothing")
    sql(f"INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) VALUES ({who}, {umbrella}, {bid}, 40, 40, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 90000)")
    lot = num("SELECT MAX(id) FROM v4_wants")
    item, board = a.get(f"/iteminfo.php?ID={umbrella}")[2], a.get("/itemmarket.php?see=wanted")[2]
    check(line not in item and "on the spot" in item and "Nobody has an order up" not in item, "with one up they say that instead")
    check("Good Umbrella" in board and "(resident)" in board and f"action=fill&amp;ID={lot}" in board, "and the board has somebody by name who wants it, and a button")
    fill = f"/itemmarket.php?action=fill&ID={lot}"
    a.get(fill, {"QTY": "1", "verf": "x" * 20})
    a.get(fill, {"QTY": "-3", "verf": token(board)})
    check(num("SELECT money FROM users WHERE userid = 2") == 100, "nothing is sold without a token, or less than one of")

    # ---- eight browsers at once, for more than the day's limit has room for
    cap = 525
    sell = num(f"SELECT itmsellprice FROM items WHERE itmid = {umbrella}")
    charge = lambda n: min(n * bid, max(3 * n * (bid - sell), -(-n * bid // 10)))
    ready = [(s := login(), token(s.get("/itemmarket.php?see=wanted")[2])) for _ in range(8)]
    gate = threading.Barrier(8)

    def go(s, t):
        gate.wait()
        s.get(fill, {"QTY": "3", "verf": t})
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    n = 40 - num(f"SELECT inv_qty FROM inventory WHERE inv_id = {inv}")
    check(n % 3 == 0 and charge(n) <= cap < charge(n) + charge(3) and num("SELECT spent FROM v4_resident_sales WHERE userid = 2") == charge(n) and num("SELECT money FROM users WHERE userid = 2") == 100 + n * bid,
          "eight browsers sell into one order at once: together they stop at the day's limit, and are paid for what went", (n, charge(n)))

    # ---- players' things first
    sql("DELETE FROM itemmarket; UPDATE users SET money = 500000, level = 30 WHERE userid = 2")
    names = [r[0] for r in sql("SELECT itmid FROM items ORDER BY itmname")]
    for i, seller, price in ((names[0], who, 50), (names[5], who, 70), (names[-1], 3, 70), (names[-2], 3, 90)):
        sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) VALUES ({i}, {seller}, {price}, 'money', 1)")

    def order(query=""):
        page = a.get("/itemmarket.php" + query)[2]
        return re.findall(r"<td><div class='ware'>.*?iteminfo\.php\?ID=(\d+)", page), page
    got, page = order()
    check(got == [names[-2], names[-1], names[0], names[5]] and page.count("From residents, who are played by the computer") == 1 and page.index(f"iteminfo.php?ID={names[-1]}") < page.index("From residents") < page.index(f"iteminfo.php?ID={names[0]}"), "players' things come first, then residents' under their own heading", got)
    got, page = order("?sort=price")
    check(got == [names[0], names[-1], names[5], names[-2]] and "From residents" not in page, "by price it is by price, and only at the same price a player's comes first", got)
    check(order("?sort=dear")[0] == [names[-2], names[-1], names[5], names[0]], "from the top as well")
    sql("INSERT INTO v4_wants (userid, item, price, asked, left_n, made, ends) VALUES (3, %s, 60, 5, 5, 1, UNIX_TIMESTAMP() + 90000), (%d, %s, 60, 5, 5, 1, UNIX_TIMESTAMP() + 90000)" % (names[8], who, names[9]))
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    board = a.get("/itemmarket.php?see=wanted")[2].split("id='board'")[1]
    check(re.findall(r"<h4><a href='iteminfo\.php\?ID=(\d+)", board)[0] == names[8], "on the board too, a player's order stands before residents'")

    # ---- the budget, and staff
    sql(f"INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) SELECT itmid, {who} + itmid % 20, 500 + itmid, 'money', 3 FROM items ORDER BY itmid LIMIT 120")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({names[20]}, 2, 1), ({umbrella}, 2, 2)")
    sql("DELETE FROM v4_wants")
    inv = num(f"SELECT inv_id FROM inventory WHERE inv_userid = 2 AND inv_itemid = {umbrella}")
    for path in ("/itemmarket.php", "/itemmarket.php?p=2", "/itemmarket.php?see=wanted", f"/iteminfo.php?ID={umbrella}", f"/inventory.php?ID={inv}"):
        sql("DELETE FROM v4_sold_now")
        body = a.get(path)[2]
        q, size = int((re.search(r"(\d+) queries", body) or [0, 99])[1]), len(gzip.compress(body.encode("latin-1"), 6))
        check(q <= 24 and size <= 24000 and "Warning" not in body and "Deprecated" not in body, f"{path.split('?')[0]} keeps to its budget: {q} queries, {size} bytes")
    staff = login("admin", "adminpass1").get("/staff_residents.php")[2]
    check("Counts for" in staff and "three times over" in staff and "Their limit" not in staff, "the staff page says what the figures are")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
