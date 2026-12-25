#!/usr/bin/env python3
"""The exchange: prices that move by themselves, dividends, orders, big holdings and the three pages, against the database."""
import os
import re
import subprocess
import sys
import threading
import time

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


def stop_clock():
    """a tick far ahead: no price moves while sums are compared"""
    sql("UPDATE settings SET conf_value = UNIX_TIMESTAMP() DIV 60 WHERE conf_name = 'engine_stock_tick'")


def start_clock(behind):
    # prices move every quarter of an hour by the clock on the wall: one of those in the middle of a check would be a move nobody had counted on
    left = 900 - time.time() % 900
    if left < 30:
        time.sleep(left + 1)
    sql(f"UPDATE settings SET conf_value = UNIX_TIMESTAMP() DIV 900 - {behind} WHERE conf_name = 'engine_stock_tick'")


def queries(body):
    m = re.search(r"(\d+) queries", body)
    return int(m.group(1)) if m else 999


def clean():
    for t in ("v3_stock_holdings", "v4_share_orders", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 1000000, bankmoney = 1000000, level = 20 WHERE userid IN (2, 3)")


def hold(symbol, shares, cost, due=0, since=0, uid=2):
    sql(f"REPLACE INTO v3_stock_holdings (userid, stock, shares, cost, due, big_since) SELECT {uid}, id, {shares}, {cost}, {due}, {since} FROM v3_stocks WHERE symbol = '{symbol}'")


def clock(s):
    """prices move on any page, and only once however many ask"""
    clean()
    start_clock(3)
    top = int(one("SELECT MAX(at) FROM v3_stock_history WHERE stock = 0"))
    sql(f"DELETE FROM v3_stock_history WHERE at > {top} - 2700")
    news = int(one("SELECT COUNT(*) FROM v4_share_news"))
    ready = []
    for _ in range(6):
        x = Session(s.base)
        x.login("player1", "playerpass1")
        ready.append(x)
    start_clock(3)
    sql("DELETE FROM v3_stock_history WHERE at > UNIX_TIMESTAMP() - 3600")
    gate = threading.Barrier(6)

    def go(x):
        gate.wait()
        x.get("/index.php")
    threads = [threading.Thread(target=go, args=(x,)) for x in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    r = sql("SELECT stock, COUNT(*) FROM v3_stock_history WHERE at > UNIX_TIMESTAMP() - 3600 GROUP BY stock")
    check(len(r) == 21 and {int(x[1]) for x in r} == {3}, "six pages at once: the three moves that were due are made, once, without anybody on the stock page", r)
    check(int(one("SELECT COUNT(*) FROM v4_share_news")) - news <= 45 and one("SELECT conf_value = UNIX_TIMESTAMP() DIV 900 FROM settings WHERE conf_name = 'engine_stock_tick'") == "1", "and the clock stands at now")
    stop_clock()


def trading(s):
    clean()
    sid, price = sql("SELECT id, price FROM v3_stocks WHERE symbol = 'BRIX'")[0]
    price = int(price)
    page = f"/stocks.php?s={sid}"
    text, _ = act(s, page, do="spend", stock=sid, sum="10000")
    got = int(one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}"))
    spent = 1000000 - money()
    check("Bought" in text and spent <= 10000 and (got + 1) * price * 1.015 > 10000 - 1, "a sum buys what it buys, and never costs more", (text, got, spent))
    text, _ = act(s, page, do="spend", stock=sid, sum="1")
    check("does not buy one share" in text and 1000000 - money() == spent, "a dollar buys nothing", text)
    text, body = act(s, page, do="sell", stock=sid, shares=str(got))
    check("Sold" in text and int(one(f"SELECT made FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}")) == money() - 1000000 + (spent - got * price), "what a sale made or lost is kept", text)
    clean()
    out = at_once(SRV, page, 6, do="buy", stock=sid, shares="300")
    n = int(one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}"))
    check(n == 1800 and sum("Bought" in x for x in out) == 6 and 1000000 - money() == 6 * (300 * price + -(-300 * price * 15 // 1000)), "six orders at once are all filled and all paid for: there is no most a player may hold", (n, out, money()))
    check(one(f"SELECT price FROM v3_stocks WHERE id = {sid}") == str(price), "and no trade moves a price")
    s.get(page, dict(do="buy", stock=sid, shares="10", verf="wrong"))
    code, _, body = s.get(page, dict(do="collect", verf=""))
    check(one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}") == "1800" and code == 200, "nothing is done without the form's own token")
    # a pocket held 2,147,483,647 once, and what went over was lost
    clean()
    sql("UPDATE users SET money = 2147000000 WHERE userid = 2")
    hold("BRIX", 9000000, 9000000, due=9000000)
    text, _ = act(s, page, do="sell", stock=sid, shares="9000000")
    s.get(page, dict(do="collect", verf=re.search(r"name='verf' value='([^']+)'", s.get(page)[2]).group(1)))
    value = 9000000 * price
    check("Sold" in text and money() == 2147000000 + value - -(-value * 15 // 1000) + 9000000 and sql(f"SELECT shares, due FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}")[0] == ["0", "0"], "a big sale and its dividends are paid whole into a full pocket", (text, money()))
    clean()
    hold("BRIX", 1800, 1)


def dividends(s):
    clean()
    hold("BRIX", 100, 12000, 777)
    hold("IRON", 10, 5000, 23)
    hold("IRON", 10, 5000, 9999, uid=3)
    _, _, body = s.get("/stocks.php")
    check("$800" in body and "value='collect'" in body, "what is waiting is on the page")
    out = at_once(SRV, "/stocks.php", 5, do="collect")
    check(money() == 1000800 and sum("Nothing waiting" in x for x in out) == 4, "five hands collect it once", (money(), out))
    check(one("SELECT SUM(due) FROM v3_stock_holdings WHERE userid = 3") == "9999", "and nobody else's")


def orders(s, b):
    clean()
    sid, price = sql("SELECT id, price FROM v3_stocks WHERE symbol = 'IRON'")[0]
    price = int(price)
    page = f"/stocks.php?s={sid}"
    text, body = act(s, page, do="order", stock=sid, kind="buy", many="5", at=str(price - 20), purse="money")
    check("Left with the broker" in text and one("SELECT CONCAT(kind, shares, ':', price) FROM v4_share_orders") == f"buy5:{price - 20}" and money() == 1000000, "an order is left, and no money is taken for it", text)
    oid = one("SELECT id FROM v4_share_orders")
    check(f"name='order' value='{oid}'" in body and f"name='order' value='{oid}'" in s.get("/stocks.php?v=own")[2], "it is on the company's page and on yours")
    act(b, "/stocks.php", do="drop", order=oid)
    check(one("SELECT COUNT(*) FROM v4_share_orders") == "1", "somebody else cannot take it back")
    act(s, "/stocks.php?v=own", do="drop", order=oid)
    check(one("SELECT COUNT(*) FROM v4_share_orders") == "0", "whoever left it can")
    for bad in (dict(kind="buy", many="5", at="0"), dict(kind="gift", many="5", at="5"), dict(kind="buy", many="99999", at="5"), dict(kind="buy", many="5", at="5", purse="crystals")):
        act(s, page, do="order", stock=sid, **bad)
    r = sql("SELECT kind, purse FROM v4_share_orders")
    check(all(x[1] in ("money", "bankmoney") for x in r) and len(r) <= 1, "nonsense is not written down", r)
    # carried out by the clock, for somebody who is not there
    sql("DELETE FROM v4_share_orders")
    sql(f"INSERT INTO v4_share_orders (userid, stock, kind, shares, price, until) VALUES (3, {sid}, 'buy', 7, {price * 5}, 4000000000)")
    start_clock(1)
    s.get("/index.php")
    check(one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 3 AND stock = {sid}") == "7" and "broker bought you 7" in (one("SELECT evTEXT FROM events WHERE evUSER = 3") or ""), "the next move of the board carries an order out, on anybody's page, and a letter says so")
    stop_clock()


def pages(s):
    clean()
    sql("UPDATE v3_stocks SET name = 'Iron <i>& Sons' WHERE symbol = 'IRON'")
    for n, x in enumerate(("IRON", "TILL", "WING", "RUSH", "VLT", "CURE")):
        hold(x, 500, 100000, 50, "UNIX_TIMESTAMP() - 2000000")
    sid = one("SELECT id FROM v3_stocks WHERE symbol = 'IRON'")
    for i in range(6):
        sql(f"INSERT INTO v4_share_orders (userid, stock, kind, shares, price, until) VALUES (2, {sid}, 'up', 0, {90000 + i}, 4000000000)")
    worst, broken = {}, []
    for q in ["", "?v=own", "?v=sheet"] + [f"?s={sid}&d={d}" for d in (1, 3, 7, 30, 90, 365)] + ["?v=nothing&d=-4&s=abc", "?v[]=1&d[]=2&s[]=3"]:
        code, _, body = s.get("/stocks.php" + q)
        worst[q] = queries(body)
        if code != 200 or "<b>Warning" in body or "Critical Error" in body or "Stock Market" not in body or "<i>& Sons" in body:
            broken.append(q)
    check(not broken, "every view and range opens, and a company's name is escaped", broken)
    check(max(worst.values()) <= 24, "none asks the database more than 24 times", worst)
    _, _, body = s.get(f"/stocks.php?s={sid}&d=90")
    check("class='vol'" in body and "class='also'" in body and body.count("data-points") >= 1, "the chart has the volume and the index in it")
    _, _, own = s.get("/stocks.php?v=own")
    check(own.count("<b>Yours.</b>") == 3 and "$200.00 each" in own and "Dividends collected" in own, "the portfolio has the average price and the three perks", own.count("<b>Yours.</b>"))
    _, _, sheet = s.get("/stocks.php?v=sheet")
    check(all(x in sheet for x in ("Today&rsquo;s best", "Today&rsquo;s worst", "Trade by trade", "How yesterday closed", "Coming up", "What has happened")), "the day in figures is all there")
    tell = [w for w in ("nerves", "engine_share_state", "drift") if any(w in x for x in (body, own, sheet))]
    ahead = [int(x) for x in re.findall(r"\[(\d{10}),", body)]
    check(not tell and ahead and max(ahead) <= int(one("SELECT UNIX_TIMESTAMP()")) + 2, "nothing on a page is later than now", tell)
    sql("UPDATE v3_stocks SET name = 'Ironworks Gym Group' WHERE symbol = 'IRON'")


with Server(int(os.environ.get("MCC_TEST_PORT", "8990"))) as SRV:
    s = Session(SRV.base)
    s.login("player1", "playerpass1")
    s.get("/index.php")
    b = Session(SRV.base)
    b.login("player2", "playerpass2")
    b.get("/index.php")
    s.get("/stocks.php")
    clock(s)
    trading(s)
    dividends(s)
    orders(s, b)
    pages(s)
    clean()
    r = subprocess.run(["php", "-d", "display_errors=1", "tests/v4/shares_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.strip())
    failed += r.stdout.count("FAIL  ")
    check(r.returncode == 0 and "Warning" not in r.stdout, "the exchange's own sums hold", (r.stdout + r.stderr)[-400:])
print("All share checks passed." if not failed else f"{failed} FAILED.")
sys.exit(1 if failed else 0)
