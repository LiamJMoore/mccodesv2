#!/usr/bin/env python3
"""The coin exchange and the wallet nobody can see into: prices, trades, orders, hiding, and what can reach what."""
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def n(query):
    return int(one(query) or 0)


def said(body):
    m = re.search(r"<section class='(?:outcome|four).*?</section>", body, re.S)
    return " ".join(re.sub(r"<[^>]+>", " ", m.group(0)).split()) if m else "(nothing said)"


def act(s, **post):
    _, _, body = s.get("/crypto.php")
    token = re.search(r"name='verf' value='([^']+)'", body)
    code, _, body = s.get("/crypto.php", dict(post, verf=token.group(1) if token else ""))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def at_once(srv, times, **post):
    ready, out = [], []
    for _ in range(times):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, re.search(r"name='verf' value='([^']+)'", s.get("/crypto.php")[2]).group(1)))
    gate = threading.Barrier(times)

    def go(s, token):
        gate.wait()
        out.append(said(s.get("/crypto.php", dict(post, verf=token))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


BOOT = """chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; require 'lib/basic_error_handler.php'; define('MONO_ON', 1);
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) { require_once "engine/{$f}.php"; }
foreach (glob('engine/mods/*.php') as $f) { require_once $f; }
require 'global_func.php'; require 'class/class_db_mysqli.php'; require 'config.php'; $db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']); $db->connect(); $set = get_site_settings();
"""


def php_command(code):
    return ["php", "-d", "display_errors=1", "-d", "error_reporting=-1", "-r", BOOT + code, ROOT]


def php(code):
    """code run inside the game, with the engine and the database"""
    r = subprocess.run(php_command(code), capture_output=True, text=True)
    return (r.stdout + r.stderr).strip()


def hold_prices():
    """no move of its own while sums are being compared"""
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_coin_due'")


def reset():
    for t in ("v4_coin_held", "v4_coin_moves", "v4_coin_orders", "v4_coin_wallets", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, bankmoney = 50000, level = 20, jail = 0, hospital = 0, location = 1, new_events = 0 WHERE userid IN (2, 3, 4)")
    sql("UPDATE v4_coin_house SET shut_until = 0")


def money(uid=2):
    return n(f"SELECT money FROM users WHERE userid = {uid}")


def qty(col="qty", uid=2, coin=2):
    return n(f"SELECT {col} FROM v4_coin_held WHERE userid = {uid} AND coin = {coin}")


def prices(s):
    print("Prices")
    _, _, body = s.get("/crypto.php")
    check(n("SELECT COUNT(*) FROM v4_coins WHERE state = 'live'") == 6 and n("SELECT COUNT(*) FROM v4_coin_candles WHERE span = 900 AND coin = 1") > 150, "a new game opens with six coins and a past to look at")
    check(len(set(re.findall(r"crypto\.php\?c=(\d+)", body))) == 6 and "Old Sovereign" in body and "class='wick up'" in body, "the page lists them and draws the candles")
    q = max(int(re.search(r'class="foot">(\d+) queries', s.get(f"/crypto.php?c=2&r={r}")[2]).group(1)) for r in "dwm")
    check(q <= 24, "in 24 queries or fewer", q)
    for real in ("bitcoin", "ethereum", "dogecoin", "solana", "ripple", "litecoin", "tether", "cardano"):
        check(real not in body.lower(), f"no {real}") if real in body.lower() else None
    before = sql("SELECT price FROM v4_coins ORDER BY id")
    out = php("coin_buy(3, 1, 1000); $t = intdiv(time(), 300) * 300; $n = 0; for ($i = 1; $i <= 12; $i++) { $db->exec(\"UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'\"); $n += coins_tick($t + 300 * $i); } echo $n;")
    check(out == "12" and sql("SELECT price FROM v4_coins ORDER BY id") != before, "they move by themselves, once every five minutes", out)
    out = php("$t = $db->value('SELECT tick FROM v4_coin_house') * 300; $db->exec(\"UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'\"); echo coins_tick($t + 60), ' '; "
              "$db->exec(\"UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'\"); echo coins_tick($t + 40 * 86400);")
    check(out == "0 288", "never twice for the same five minutes, and a month away is caught up with a day of them", out)
    # many requests at the moment they are due
    sql("UPDATE v4_coin_house SET tick = UNIX_TIMESTAMP() DIV 300 - 3")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'")
    procs = [subprocess.Popen(php_command("coins_tick();"), stdout=subprocess.PIPE, stderr=subprocess.STDOUT) for _ in range(6)]
    [p.communicate() for p in procs]
    check(n("SELECT tick FROM v4_coin_house") - n("SELECT UNIX_TIMESTAMP() DIV 300") in (0, -1), "six requests at once move them to now and no further")
    out = php("""
        $s = 0; $n = 0; $m = 1; $b = coin_book()['SHFT']; foreach (range(1, 60000) as $i) { $p = coin_step(1.0, $b, $m, coin_bell()); $s += $p; $n++; }
        echo abs($s / $n - 1) < 0.001 ? 'fair' : $s / $n;""")
    check(out == "fair", "a move is worth nothing on average, sudden death included", out)
    check(n("SELECT COUNT(*) FROM v4_coin_news WHERE at > UNIX_TIMESTAMP() + 41 * 86400") == 0, "the paper is dated")
    # the news never comes first: each move in the paper is one that a closed candle shows
    out = php("""
        $db->exec('DELETE FROM v4_coin_news'); $db->exec('UPDATE v4_coin_house SET shut_until = 0, launch_at = 4000000000');
        for ($d = 0; $d < 5; $d++) { $t = $db->value('SELECT tick FROM v4_coin_house') * 300; $db->exec("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'"); coins_tick($t + 86400); }
        $bad = 0; $n = 0; $end = $db->value('SELECT tick FROM v4_coin_house') * 300;
        foreach ($db->all('SELECT * FROM v4_coin_news WHERE coin > 0 AND now > 0 AND was > 0') as $x) {
            $c = $db->row('SELECT o, c FROM v4_coin_candles WHERE coin = ? AND span = 7200 AND at = ?', [$x['coin'], $x['at'] - 7200]);
            if ($c === null) { continue; }
            $n++; $bad += (int)($c['o'] != $x['was'] || $c['c'] != $x['now'] || $x['at'] > $end);
        }
        echo $n > 0 ? 'some ' : 'none ', $bad;""")
    check(out == "some 0", "what is in the paper has happened: a closed candle shows every word of it", out)


def fresh():
    """the board as it was on the first day, at round prices"""
    sql("DELETE FROM v4_coins")
    sql("DELETE FROM v4_coin_candles")
    sql("DELETE FROM v4_coin_news")
    sql("ALTER TABLE v4_coins AUTO_INCREMENT = 1")
    sql("UPDATE v4_coin_house SET tick = 0, shut_until = 0, launch_at = 0, biggest = '[]'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'")
    out = php("coins_tick();")
    hold_prices()
    reset()
    check(out == "" and n("SELECT price FROM v4_coins WHERE id = 2") == 31000000, "a clean board opens at its first prices", out)


def trades(srv, s):
    print("Buying and selling")
    text, body = act(s, do="buy", coin="2", sum="31000")
    check("100 LNTN is yours" in text and money() == 100000 - 31000 - 310 and qty() == 1000000 and qty("cost") == 31000, "$31,000 buys a hundred of a $310 coin, and the fee is 1%", (text, money(), qty()))
    check("You paid $310.00" in body and "$31,000</b><span>on the exchange" in body, "the page draws what they paid on the chart, and says what it is worth")
    sql("UPDATE v4_coins SET price = 62000000 WHERE id = 2")
    text, _ = act(s, do="sell", coin="2", sum="31000")
    check("Up $15,190" in text and qty() == 500000 and qty("cost") == 15500 and money() == 68690 + 31000 - 310, "half of it sold at twice the price is $15,190 up, and half the cost goes with it", (text, qty(), qty("cost"), money()))
    text, _ = act(s, do="all", coin="2")
    check(one("SELECT COUNT(*) FROM v4_coin_held WHERE userid = 2") == "0" and money() == 99380 + 30690, "the rest goes in one", (text, money()))
    was = money()
    for bad in ("0", "-5", "99", "1e9", "abc", "", "9" * 25, "5.5"):
        act(s, do="buy", coin="2", sum=bad)
        act(s, do="sell", coin="2", sum=bad)
    act(s, do="buy", coin="999", sum="5000")
    act(s, do="nonsense", coin="2", sum="5000")
    s.get("/crypto.php", {"do": "buy", "coin": "2", "sum": "5000", "verf": "wrong"})
    s.get("/crypto.php?do=buy&coin=2&sum=5000")
    check(money() == was and n("SELECT COUNT(*) FROM v4_coin_held") == 0, "nonsense, a coin there is not, and a stale form change nothing", (was, money()))
    cap = int(php("echo coin_cap(20);"))
    sql("UPDATE users SET money = 9000000 WHERE userid = 2")
    text, _ = act(s, do="buy", coin="2", sum=str(cap + 1))
    check("At level 20 you can have" in text and qty() == 0, "there is a most anybody can have in", text)
    at_once(srv, 6, do="buy", coin="2", sum=str(cap // 2))
    check(n("SELECT SUM(cost) FROM v4_coin_held WHERE userid = 2") == cap // 2 * 2, "and six at once cannot get past it", n("SELECT SUM(cost) FROM v4_coin_held WHERE userid = 2"))
    was, has = money(), qty()
    at_once(srv, 6, do="all", coin="2")
    worth = has * 62000000 // 10**9
    check(qty() == 0 and money() == was + worth - -(-worth // 100), "six at once sell it once", (money() - was, worth))
    check(n("SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND wallet = 'money' AND page = 'crypto.php'") == money() - 9000000 + 30070, "the statement has every dollar of it", (n("SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND wallet = 'money'"), money()))
    reset()
    sql("UPDATE v4_coins SET price = 31000000 WHERE id = 2")
    sql("UPDATE v4_coin_house SET shut_until = UNIX_TIMESTAMP() + 3000")
    text, body = act(s, do="buy", coin="2", sum="5000")
    check("shut for the moment" in text and "doors shut for another" in body and money() == 100000, "nothing is bought while the exchange is shut, and the page says so", text)
    sql("UPDATE v4_coin_house SET shut_until = 0")


def tick(times=1):
    # one move each, also when five minutes of the real clock have gone by since the last
    return php(f"for ($i = 0; $i < {times}; $i++) {{ $db->exec('UPDATE v4_coin_house SET tick = ?', [intdiv(time(), MCC_COIN_TICK) - 1]); $db->exec(\"UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_coin_due'\"); coins_tick(); }} "
               "$db->exec(\"UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_coin_due'\");")


def orders(s, other):
    print("Orders")
    reset()
    text, body = act(s, do="order", coin="2", act="buy", price="250", sum="10000")
    check("in the box" in text and "Buy $10,000 of LNTN" in body and one("SELECT up FROM v4_coin_orders") == "0", "an order waits for a price below", text)
    act(s, do="order", coin="2", act="sell", price="1,000.50", sum="5000")
    act(s, do="order", coin="2", act="tell", price="400")
    check(sql("SELECT act, up, at_price, sum FROM v4_coin_orders ORDER BY id") == [["buy", "0", "25000000", "10000"], ["sell", "1", "100050000", "5000"], ["tell", "1", "40000000", "0"]] or
          [list(map(str, r)) for r in sql("SELECT act, up, at_price, sum FROM v4_coin_orders ORDER BY id")] == [["buy", "0", "25000000", "10000"], ["sell", "1", "100050000", "5000"], ["tell", "1", "40000000", "0"]],
          "above or below is worked out from where it is", sql("SELECT act, up, at_price, sum FROM v4_coin_orders ORDER BY id"))
    for bad in ("", "0", "abc", "-3", "310", "99999", "1", "1e3"):
        act(s, do="order", coin="2", act="buy", price=bad, sum="10000")
    check(n("SELECT COUNT(*) FROM v4_coin_orders") == 3, "a price that makes no sense is not taken")
    oid = one("SELECT MIN(id) FROM v4_coin_orders")
    act(other, do="drop", order=oid)
    check(n("SELECT COUNT(*) FROM v4_coin_orders") == 3, "nobody else can tear one up")
    tick()
    check(n("SELECT COUNT(*) FROM v4_coin_orders") == 3 and money() == 100000, "a move that does not get there sets nothing off")
    sql("UPDATE v4_coins SET price = 20000000 WHERE id = 2")
    out = tick()
    p = n("SELECT price FROM v4_coins WHERE id = 2")
    check(out == "" and qty("cost") == 10000 and money() == 100000 - 10100 and qty() == 10000 * 10**9 // p, "one that does buys at the price it got to, once, with the fee", (out, qty(), p, money()))
    check("your order went through" in (one("SELECT evTEXT FROM events WHERE evUSER = 2 ORDER BY evID DESC LIMIT 1") or "") and n("SELECT COUNT(*) FROM v4_coin_orders") == 2, "and they are told")
    sql("UPDATE v4_coins SET price = 150000000 WHERE id = 2")
    tick()
    texts = " ".join(r[0] for r in sql("SELECT evTEXT FROM events WHERE evUSER = 2"))
    check("You asked to be told" in texts and "You sold" in texts and n("SELECT COUNT(*) FROM v4_coin_orders") == 0, "the bell rings and the sale is made", texts)
    act(s, do="order", coin="2", act="buy", price="1000", sum="50000")
    sql("UPDATE users SET money = 10 WHERE userid = 2")
    sql("UPDATE v4_coins SET price = 90000000 WHERE id = 2")
    tick()
    check(money() == 10 and "could not be carried out" in one("SELECT evTEXT FROM events WHERE evUSER = 2 ORDER BY evID DESC LIMIT 1") and n("SELECT COUNT(*) FROM v4_coin_orders") == 0, "with nothing in the pocket it is thrown out, and they are told why")
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    p = n("SELECT price FROM v4_coins WHERE id = 2") // 100000
    for i in range(10):
        act(s, do="order", coin="2", act="tell", price=str(p + 200 + i))
    check(n("SELECT COUNT(*) FROM v4_coin_orders") == 8, "eight slips at most")
    text, _ = act(s, do="drop", order=one("SELECT MIN(id) FROM v4_coin_orders"))
    check(n("SELECT COUNT(*) FROM v4_coin_orders") == 7, "their own they can tear up", text)
    sql("UPDATE v4_coins SET price = 31000000 WHERE id = 2")


def wallet(srv, s, other):
    print("The wallet")
    reset()
    act(s, do="buy", coin="2", sum="31000")
    text, _ = act(s, do="hide", coin="2", sum="31000")
    check("no wallet" in text and qty() == 1000000, "no wallet, nothing to hide in", text)
    cost = int(php("echo coin_wallet_price(20);"))
    was = money()
    text, body = act(s, do="wallet", coin="2")
    words = " ".join(re.findall(r"<li>([a-z]+)</li>", body))
    check(len(words.split()) == 4 and money() == was - cost, "a wallet comes with four words", text)
    check("data-reload" not in body, "and no clock on that page takes them away")
    check(words not in s.get("/crypto.php")[2] and all(w not in one("SELECT words FROM v4_coin_wallets WHERE userid = 2") for w in words.split()), "which are never shown again, and are not in the database")
    act(s, do="wallet", coin="2")
    check(money() == was - cost, "one each")
    seen = int(php("echo coins_open(2);"))
    text, body = act(s, do="hide", coin="2", sum="15500")
    check("On its way" in text and qty() == 500000 and qty("way") == 495000 and qty("cost") == 31000, "half goes in, less 1%", (text, qty(), qty("way")))
    check(seen == 31000 and php("echo coins_open(2), ' ', coins_hidden(2);") == "15500 15345", "what is on the way is already out of sight")
    act(s, do="show", coin="2", words=words, sum="100")
    check(qty("way") == 495000, "it cannot come back before it has arrived")
    sql("UPDATE v4_coin_moves SET lands = UNIX_TIMESTAMP() - 1")
    s.get("/crypto.php")
    check(qty("cold") == 495000 and qty("way") == 0 and n("SELECT COUNT(*) FROM v4_coin_moves") == 0, "three quarters of an hour later it is there")
    net = "$_ = $db->row('SELECT * FROM users WHERE userid = 2'); echo home_net_worth($_) - $_['money'] - max(0, $_['bankmoney']) - max(0, $_['cybermoney']);"
    check(php(net) == "15500", "the net worth has what is on the exchange and not what is in the wallet", php(net))
    tick()
    p = n("SELECT price FROM v4_coins WHERE id = 2")
    top = one("SELECT biggest FROM v4_coin_house")
    check(top == f"[[2,{500000 * p // 10**9}]]" and "The biggest accounts" in other.get("/crypto.php")[2], "and so has the wall", top)
    sql("UPDATE v4_coins SET price = 31000000 WHERE id = 2")
    # somebody breaks in
    php("$db->transaction(fn () => coins_hack(100, time()));")
    check(qty() == 450000 and qty("cold") == 495000 and "is gone" in one("SELECT evTEXT FROM events WHERE evUSER = 2 ORDER BY evID DESC LIMIT 1"), "a break-in takes its tenth from the exchange and nothing from the wallet", (qty(), qty("cold")))
    # a fine
    sql("UPDATE users SET money = 1000, bankmoney = 500 WHERE userid = 2")
    r = php("echo json_encode(law_fine(2, 5000));")
    left = 450000 - qty()
    check('"paid":5000,"minutes":0' in r and money() < 20 and 112000 < left < 114500, "a fine is taken from the pocket, the bank, then the exchange", (r, money(), left))
    r = php("echo json_encode(law_fine(2, 500000));")
    check(qty() == 0 and qty("cold") == 495000 and int(re.search(r'"minutes":(\d+)', r).group(1)) == 12 and one("SELECT bankmoney FROM users WHERE userid = 2") == "0", "a larger one empties the exchange, cannot find the wallet, and the rest is minutes", (r, money()))
    # the words
    text, _ = act(s, do="show", coin="2", words="wrong words entirely here", sum="100")
    check("not the words" in text and "4 more tries" in text and qty("way") == 0, "the wrong words open nothing", text)
    text, _ = act(s, do="show", coin="2", words="  " + words.upper().replace(" ", " , ") + " ", whole="1")
    check("On its way" in text and qty("way") == 495000 and qty("cold") == 0, "the right ones do, however they are typed", text)
    sql("UPDATE v4_coin_moves SET lands = 1")
    php("coins_land();")
    check(qty() == 495000 and php("echo coins_hidden(2);") == "0", "and it is back on the exchange, without another fee")
    sql("UPDATE v4_coin_house SET shut_until = 0")                    # it may have shut by itself: that has a check of its own
    text, _ = act(s, do="hide", coin="2", sum="999999999")
    check("On its way" in text and qty() == 0 and qty("way") > 0, "all of it goes in again", text)
    sql("UPDATE v4_coin_moves SET lands = 1")
    s.get("/crypto.php")
    for _ in range(5):
        text, _ = act(s, do="show", coin="2", words="no", sum="100")
    text2, body = act(s, do="show", coin="2", words=words, sum="100")
    check("stopped listening for an hour" in text and "stopped listening" in text2 and qty("way") == 0 and "Too many wrong words" in body, "five wrong and it stops listening, to anybody", (text, text2))
    # lost
    cold = qty("cold")
    text, _ = act(s, do="smith", coin="2")
    act(s, do="words", coin="2")
    check("3 days" in text and qty("cold") == cold, "the locksmith takes three days", text)
    sql("UPDATE v4_coin_wallets SET smith = UNIX_TIMESTAMP() - 1, wait = 0")
    text, body = act(s, do="words", coin="2")
    new = " ".join(re.findall(r"<li>([a-z]+)</li>", body))
    check(len(new.split()) == 4 and new != words and qty("cold") == cold - cold * 50 // 1000, "then there are new words, and he has his twentieth", (text, cold, qty("cold")))
    act(s, do="words", coin="2")
    check(qty("cold") == cold - cold * 50 // 1000, "once")
    text, _ = act(s, do="show", coin="2", words=words, sum="100")
    text2, _ = act(s, do="show", coin="2", words=new, sum="100")
    check("not the words" in text and "On its way" in text2, "the old ones are dead and the new ones work", (text, text2))
    # the same coins cannot be sent twice
    reset()
    act(s, do="wallet", coin="2")
    act(s, do="buy", coin="2", sum="31000")
    at_once(srv, 6, do="hide", coin="2", sum="31000")
    check(qty() == 0 and qty("way") == 990000 and n("SELECT COUNT(*) FROM v4_coin_moves") == 1, "six at once send it once", (qty(), qty("way")))


def ends(s):
    print("Coins come and go")
    reset()
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    act(s, do="wallet", coin="2")
    act(s, do="buy", coin="2", sum="31000")
    act(s, do="buy", coin="6", sum="10000")
    act(s, do="hide", coin="2", sum="15500")
    bank = n("SELECT bankmoney FROM users WHERE userid = 2")
    php("$db->exec(\"UPDATE v4_coins SET state = 'bought', price = 700000000 WHERE id = 2\"); $db->exec(\"UPDATE v4_coins SET state = 'dead', price = 0 WHERE id = 6\"); coins_settle(); coins_settle();")
    got = n("SELECT bankmoney FROM users WHERE userid = 2") - bank
    texts = " ".join(r[0] for r in sql("SELECT evTEXT FROM events WHERE evUSER = 2"))
    check(got == (500000 + 495000) * 700000000 // 10**9 and "bought up by a bank" in texts, "a coin that is bought up pays for every one of them, hidden and on the way too, once", got)
    check("is worth nothing" in texts and n("SELECT COUNT(*) FROM v4_coin_held") == 0 and n("SELECT COUNT(*) FROM v4_coin_moves") == 0 and n("SELECT COUNT(*) FROM v4_coins WHERE state = 'gone'") == 2, "one that dies pays nothing, and says so", texts)
    sql("UPDATE v4_coin_house SET launch_at = 0")
    tick()
    row = sql("SELECT symbol, price, start FROM v4_coins WHERE state = 'live' ORDER BY id DESC LIMIT 1")[0]
    check(n("SELECT COUNT(*) FROM v4_coins WHERE state = 'live'") == 5 and row[1] == row[2] and row[0] not in ("LNTN", "SHFT"), "a new one takes a place", row)
    code, _, body = s.get("/crypto.php")
    check(code == 200 and f"{row[0]}</b>" in body and "Been on the board" in s.get("/crypto.php?c=" + one("SELECT MAX(id) FROM v4_coins"))[2], "and can be looked at on its first day")
    sql("UPDATE v4_coins SET price = start DIV 20 + 1, start = start WHERE id = 3")
    for _ in range(60):
        tick()
        if one("SELECT state FROM v4_coins WHERE id = 3") != "live":
            break
        sql("UPDATE v4_coins SET price = start DIV 20 + 1 WHERE id = 3")
    check(one("SELECT state FROM v4_coins WHERE id = 3") == "gone" and n("SELECT COUNT(*) FROM v4_coin_news WHERE text LIKE '%taken off the board%'") >= 1, "one at a twentieth of its first price is taken off")
    check(n("SELECT COUNT(*) FROM v4_coins WHERE state = 'live' AND symbol IN (SELECT symbol FROM (SELECT symbol FROM v4_coins WHERE state = 'live' GROUP BY symbol HAVING COUNT(*) > 1) x)") == 0, "no coin is on the board twice")


def debts():
    print("The loan shark")
    reset()
    sql("DELETE FROM v3_loans")
    php("coin_buy(2, 1, 20000);")
    sql("INSERT INTO v3_loans (userid, principal, repaid, taken, due, chased) VALUES (2, 5000, 0, UNIX_TIMESTAMP() - 8 * 86400, UNIX_TIMESTAMP() - 86400, 0)")
    sql("UPDATE users SET money = 100, bankmoney = 100 WHERE userid = 2")
    had = qty("qty", 2, 1)
    out = php("echo json_encode(loan_collect(2));")
    check('"took"' in out and qty("qty", 2, 1) < had and "to pay what you owed" in " ".join(r[0] for r in sql("SELECT evTEXT FROM events WHERE evUSER = 2")), "his men know what is on the exchange, too", (out, had, qty("qty", 2, 1)))
    sql("DELETE FROM v3_loans")
    sql("UPDATE users SET hospital = 0, hp = maxhp WHERE userid = 2")


def places(s):
    print("Around the city")
    _, _, body = s.get("/explore.php?see=map")
    check("href='crypto.php'" in body.split("class='city at-")[1], "it is on the map")
    sql("UPDATE users SET location = 5 WHERE userid = 2")
    check("crypto.php" in s.get("/explore.php")[2], "and in the list in the fifth city, where the Cyber Bank has the plot")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    r = subprocess.run(["php", "tools/dev/coins_sim.php", "--runs=400"], cwd=ROOT, capture_output=True, text=True)
    check(r.returncode == 0 and "none of them comes out ahead" in r.stdout, "no way of trading comes out ahead (a short run of tools/dev/coins_sim.php)", r.stdout + r.stderr)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8990"))) as srv:
        s, other = Session(srv.base), Session(srv.base)
        s.login("player1", "playerpass1")
        other.login("player2", "playerpass2")
        prices(s)
        fresh()
        trades(srv, s)
        orders(s, other)
        wallet(srv, s, other)
        ends(s)
        debts()
        places(s)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="utf-8", errors="replace").read()
    bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Fatal|Notice|Deprecated|Parse)", x)]
    check(not bad, "no PHP warnings in the server's log", "\n".join(bad[:4]))
    print(f"\n{failed} FAILED" if failed else "\nAll coin checks passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
