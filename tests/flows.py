#!/usr/bin/env python3
"""Flow tests: things a player does, end to end, checked against the database.

    python3 tests/flows.py

Needs a fresh game from tools/dev/setup.php. Each flow sets the player's balances, uses the real pages through a real
login, and checks both what the page said and what the database holds afterwards. The "at once" checks log the same
player in on several devices and send the same request from all of them together: money must never be made or lost.
"""
import os
import re
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def balances(uid=2):
    r = sql(f"SELECT money, bankmoney, crystals, cybermoney FROM users WHERE userid = {uid}")[0]
    return dict(zip(("money", "bank", "crystals", "cyber"), map(int, r)))


def at_once(base, user, password, n, request):
    """n logins of the same player, all sending request(session) at the same moment; returns each one's answer"""
    sessions = []
    for _ in range(n):
        s = Session(base)
        s.login(user, password)
        sessions.append(s)
    prepared = [request(s, prepare=True) for s in sessions]
    gate, out = threading.Barrier(n), []

    def go(s, p):
        gate.wait()
        out.append(request(s, prepared=p))
    threads = [threading.Thread(target=go, args=(s, p)) for s, p in zip(sessions, prepared)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def bank(srv):
    s = Session(srv.base)
    check(s.login("player1", "playerpass1")[0], "player1 logs in")
    sql("UPDATE users SET money = 60000, bankmoney = -1 WHERE userid = 2")
    _, _, page = s.get("/bank.php")
    check("Open a bank account today" in page and "name='verf'" in page, "with no account, the bank offers one, on a form with a token")
    code, _, body = s.get("/bank.php?buy")
    check(balances()["bank"] == -1 and balances()["money"] == 60000, "following the old ?buy link changes nothing: buying needs the form")
    (_, _, body), _ = s.form("/bank.php?action=buy", {})
    check("you bought a bank account" in body and balances() == dict(balances(), money=10000, bank=0), "buying an account takes $50,000 and opens it", balances())
    (_, _, body), _ = s.form("/bank.php?action=deposit", {"deposit": "10000"})
    check("is added to your account" in body and balances()["money"] == 0 and balances()["bank"] == 8500, "depositing $10,000 costs the 15% fee: $8,500 reaches the bank", balances())
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    s.form("/bank.php?action=deposit", {"deposit": "100000"})
    check(balances()["bank"] == 8500 + 97000 and balances()["money"] == 0, "the fee is capped at $3,000 on a large deposit", balances())
    (_, _, body), _ = s.form("/bank.php?action=deposit", {"deposit": "1"})
    check("do not have enough money" in body and balances()["bank"] == 105500, "depositing more than you hold is refused and changes nothing")
    (_, _, body), _ = s.form("/bank.php?action=withdraw", {"withdraw": "5500"})
    check("hands it over" in body and balances()["money"] == 5500 and balances()["bank"] == 100000, "withdrawing has no fee", balances())
    (_, _, body), _ = s.form("/bank.php?action=withdraw", {"withdraw": "100001"})
    check("do not have enough banked money" in body and balances()["bank"] == 100000, "withdrawing more than the balance is refused")
    for bad in ("-500", "abc", "", "1e9", "5 OR 1=1"):
        s.form("/bank.php?action=withdraw", {"withdraw": bad})
    b = balances()
    check(b["money"] + b["bank"] == 105500 and b["money"] >= 0 and b["bank"] >= 0, "odd amounts (negative, words, empty, SQL) never create or destroy money", b)
    before = balances()
    code, _, body = s.get("/bank.php?action=withdraw", {"withdraw": "1000"})
    check(balances() == before and "hands it over" not in body, "a withdrawal sent without the form's token does nothing")
    code, _, body = s.get("/bank.php?action=withdraw", {"withdraw": "1000", "verf": "0" * 32})
    check(balances() == before, "a withdrawal with a made-up token does nothing")

    # the v2 cheat: one balance, withdrawn from ten logins at the same moment
    sql("UPDATE users SET money = 0, bankmoney = 1000 WHERE userid = 2")

    def withdraw(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/bank.php")
            import re
            return re.search(r"withdraw' method='post'[^>]*><input type='hidden' name='verf' value='([^']+)'", page).group(1)
        _, _, body = sess.get("/bank.php?action=withdraw", {"withdraw": "1000", "verf": prepared})
        return "hands it over" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, withdraw)
    b = balances()
    check(sum(out) == 1 and b["money"] == 1000 and b["bank"] == 0, "ten logins withdrawing the same $1,000 at once: exactly one is paid, and the bank never goes below zero", (sum(out), b))

    sql("UPDATE users SET money = 1000, bankmoney = 0 WHERE userid = 2")

    def deposit(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/bank.php")
            import re
            return re.search(r"deposit' method='post'[^>]*><input type='hidden' name='verf' value='([^']+)'", page).group(1)
        _, _, body = sess.get("/bank.php?action=deposit", {"deposit": "1000", "verf": prepared})
        return "is added to your account" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, deposit)
    b = balances()
    check(sum(out) == 1 and b["money"] == 0 and b["bank"] == 850, "ten logins depositing the same $1,000 at once: it is banked once", (sum(out), b))


def cyberbank(srv):
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    sql("UPDATE users SET money = 12000000, cybermoney = -1 WHERE userid = 2")
    s.get("/cyberbank.php?buy")
    check(balances()["cyber"] == -1, "the Cyber Bank's old ?buy link changes nothing by itself")
    (_, _, body), _ = s.form("/cyberbank.php?action=buy", {})
    check("you bought a bank account" in body and balances()["money"] == 2000000 and balances()["cyber"] == 0, "opening a Cyber Bank account takes $10,000,000", balances())
    (_, _, body), _ = s.form("/cyberbank.php?action=deposit", {"deposit": "2000000"})
    check(balances()["money"] == 0 and balances()["cyber"] == 1700000, "a $2,000,000 deposit pays the 15% fee: $1,700,000 is banked", balances())
    (_, _, body), _ = s.form("/cyberbank.php?action=withdraw", {"withdraw": "1000000"})
    b = balances()
    check("hands it over" in body and b["cyber"] == 700000 and b["money"] == 925000, "a $1,000,000 withdrawal leaves the bank whole and pays out less the 7.5% fee ($925,000)", b)
    (_, _, body), _ = s.form("/cyberbank.php?action=withdraw", {"withdraw": "700001"})
    check("do not have enough banked money" in body and balances()["cyber"] == 700000, "withdrawing more than the Cyber Bank holds is refused")
    sql("UPDATE users SET money = 0, cybermoney = 1000000 WHERE userid = 2")
    import re

    def withdraw(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/cyberbank.php")
            return re.search(r"withdraw' method='post'[^>]*><input type='hidden' name='verf' value='([^']+)'", page).group(1)
        _, _, body = sess.get("/cyberbank.php?action=withdraw", {"withdraw": "1000000", "verf": prepared})
        return "hands it over" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, withdraw)
    b = balances()
    check(sum(out) == 1 and b["cyber"] == 0 and b["money"] == 925000, "ten logins emptying the Cyber Bank at once: one is paid", (sum(out), b))


def sending(srv):
    """player1 (id 2) sends to player2 (id 3): cash, crystals, bank to bank, cyber to cyber"""
    import re
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    cases = [("sendcash", "money", "money", "money"), ("sendcrys", "crystals", "crystals", "crystals"), ("sendbank", "xfer", "bankmoney", "bank"), ("sendcyber", "xfer", "cybermoney", "cyber")]
    for page, field, column, key in cases:
        sql(f"UPDATE users SET money = 0, crystals = 0, bankmoney = 0, cybermoney = 0 WHERE userid IN (2, 3)")
        sql(f"UPDATE users SET {column} = 500 WHERE userid = 2")
        (_, _, body), tokens = s.form(f"/{page}.php?ID=3", {field: "200"}, token_from=f"/{page}.php?ID=3")
        check(balances(2)[key] == 300 and balances(3)[key] == 200, f"{page}: sending 200 takes it from the sender and gives it to the receiver", (balances(2), balances(3), body[-200:]))
        (_, _, body), _ = s.form(f"/{page}.php?ID=3", {field: "301"}, token_from=f"/{page}.php?ID=3")
        check(balances(2)[key] == 300 and balances(3)[key] == 200 and "Not enough" in body, f"{page}: sending more than you hold is refused and nothing moves", body[-160:])
        (_, _, body), _ = s.form(f"/{page}.php?ID=2", {field: "10"}, token_from=f"/{page}.php?ID=2")
        (_, _, body2), _ = s.form(f"/{page}.php?ID=999999", {field: "10"}, token_from=f"/{page}.php?ID=999999")
        check(balances(2)[key] == 300 and "exist" in body2, f"{page}: you cannot send to yourself or to a player who does not exist, and nothing is lost")

        def send(sess, prepare=False, prepared=None, page=page, field=field):
            if prepare:
                _, _, html = sess.get(f"/{page}.php?ID=3")
                return re.search(r"name='verf' value='([^']+)'", html).group(1)
            _, _, body = sess.get(f"/{page}.php?ID=3", {field: "300", "verf": prepared})
            return "You sent" in body or "sent" in body.lower() and "not enough" not in body.lower()
        out = at_once(srv.base, "player1", "playerpass1", 8, send)
        a, b = balances(2), balances(3)
        check(a[key] == 0 and b[key] == 500 and a[key] + b[key] == 500, f"{page}: eight logins sending the same 300 at once: it arrives once, and the total between the two players is unchanged", (sum(out), a[key], b[key]))
    sql("UPDATE users SET bankmoney = 500 WHERE userid = 2")
    sql("UPDATE users SET bankmoney = -1 WHERE userid = 3")
    (_, _, body), _ = s.form("/sendbank.php?ID=3", {"xfer": "100"}, token_from="/sendbank.php?ID=3")
    check(balances(2)["bank"] == 500 and balances(3)["bank"] == -1, "sendbank: money is not sent into a bank account the receiver has not opened", body[-200:])


def inv(uid, item):
    r = sql(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = {uid} AND inv_itemid = {item}")
    return int(r[0][0])


def shop(srv):
    import re
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    sql("DELETE FROM inventory")
    sql("UPDATE users SET money = 2500, location = 1 WHERE userid = 2")
    (_, _, body), tokens = s.form("/itembuy.php?ID=2", {"qty": "2"}, token_from="/shops.php?shop=1")
    check("You bought 2 Baseball Bat" in body and balances()["money"] == 500 and inv(2, 2) == 2, "the shop: two bats at $1,000 take $2,000 and put two bats in the inventory", (body[-200:], balances(), tokens[:1]))
    (_, _, body), _ = s.form("/itembuy.php?ID=2", {"qty": "1"}, token_from="/shops.php?shop=1")
    check("enough money" in body and balances()["money"] == 500 and inv(2, 2) == 2, "buying what you cannot afford is refused: no money taken, no item given")
    code, _, body = s.get("/itembuy.php?ID=1", {"qty": "1"})
    check(balances()["money"] == 500 and inv(2, 1) == 0, "a purchase sent without the shop page's token buys nothing")
    (_, _, body), _ = s.form("/itembuy.php?ID=4", {"qty": "1"}, token_from="/shops.php?shop=1")
    (_, _, body2), _ = s.form("/itembuy.php?ID=5", {"qty": "1"}, token_from="/shops.php?shop=1")
    check(balances()["money"] == 500 and "other cities" in body and "can\'t be bought" in body2.replace("&#039;", "'").replace("'", "\'"), "an item in another city's shop, or one that is not for sale, cannot be bought and costs nothing", (body[-120:], body2[-120:]))
    sql("UPDATE users SET money = 1000 WHERE userid = 2")

    def buy(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/shops.php?shop=1")
            return re.search(r"name='verf' value='([^']+)'", page).group(1)
        _, _, body = sess.get("/itembuy.php?ID=2", {"qty": "1", "verf": prepared})
        return "You bought" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, buy)
    check(sum(out) == 1 and balances()["money"] == 0 and inv(2, 2) == 3, "ten logins buying a $1,000 bat with $1,000 at once: one bat is bought and the money never goes below zero", (sum(out), balances()["money"], inv(2, 2)))

    # selling back
    row = sql("SELECT inv_id FROM inventory WHERE inv_userid = 2 AND inv_itemid = 2")[0][0]
    (_, _, body), _ = s.form(f"/itemsell.php?ID={row}", {"qty": "1"}, token_from=f"/itemsell.php?ID={row}")
    check("You sold 1" in body and balances()["money"] == 500 and inv(2, 2) == 2, "selling one bat back pays its $500 sell price and removes one", (body[-150:], balances()["money"], inv(2, 2)))
    (_, _, body), _ = s.form(f"/itemsell.php?ID={row}", {"qty": "3"}, token_from=f"/itemsell.php?ID={row}")
    check("more than you have" in body and balances()["money"] == 500 and inv(2, 2) == 2, "selling more than you hold is refused")

    def sell(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get(f"/itemsell.php?ID={row}")
            return re.search(r"name='verf' value='([^']+)'", page).group(1)
        _, _, body = sess.get(f"/itemsell.php?ID={row}", {"qty": "2", "verf": prepared})
        return "You sold" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, sell)
    check(sum(out) == 1 and balances()["money"] == 1500 and inv(2, 2) == 0, "ten logins selling the same two bats at once: they are sold once", (sum(out), balances()["money"], inv(2, 2)))


def markets(srv):
    import re
    seller, buyer = Session(srv.base), Session(srv.base)
    seller.login("player1", "playerpass1")
    buyer.login("player2", "playerpass2")
    sql("DELETE FROM inventory; DELETE FROM itemmarket; DELETE FROM crystalmarket")
    sql("UPDATE users SET money = 0, crystals = 0 WHERE userid IN (2, 3)")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (2, 2, 3)")
    row = sql("SELECT inv_id FROM inventory WHERE inv_userid = 2")[0][0]
    (_, _, body), _ = seller.form(f"/imadd.php?ID={row}", {"price": "400", "QTY": "3", "currency": "money"}, token_from=f"/imadd.php?ID={row}")
    listing = sql("SELECT imID, imQTY, imPRICE FROM itemmarket WHERE imADDER = 2")
    check(len(listing) == 1 and listing[0][1:] == ["3", "400"] and inv(2, 2) == 0, "item market: listing three bats takes them out of the seller's inventory", (listing, body[-150:]))
    lid = listing[0][0]
    sql("UPDATE users SET money = 1000 WHERE userid = 3")
    (_, _, body), _ = buyer.form(f"/itemmarket.php?action=buy&ID={lid}", {"QTY": "2"}, token_from=f"/itemmarket.php?action=buy&ID={lid}")
    check(balances(3)["money"] == 200 and balances(2)["money"] == 800 and inv(3, 2) == 2 and sql(f"SELECT imQTY FROM itemmarket WHERE imID = {lid}") == [["1"]],
          "buying two of the three: $800 goes from buyer to seller, two bats arrive, one stays listed", (balances(3), balances(2), inv(3, 2), body[-200:]))
    (_, _, body), _ = buyer.form(f"/itemmarket.php?action=buy&ID={lid}", {"QTY": "1"}, token_from=f"/itemmarket.php?action=buy&ID={lid}")
    check(balances(3)["money"] == 200 and inv(3, 2) == 2 and sql(f"SELECT imQTY FROM itemmarket WHERE imID = {lid}") == [["1"]], "a buyer who cannot afford it gets nothing and the listing stays")
    sql("UPDATE users SET money = 4000 WHERE userid = 3")

    def buy(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get(f"/itemmarket.php?action=buy&ID={lid}")
            return re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", page).group(1)
        _, _, body = sess.get(f"/itemmarket.php?action=buy&ID={lid}", {"QTY": "1", "verf": prepared})
        return "bought" in body.lower() and "error" not in body.lower()
    out = at_once(srv.base, "player2", "playerpass2", 10, buy)
    check(inv(3, 2) == 3 and balances(3)["money"] == 3600 and balances(2)["money"] == 1200 and sql(f"SELECT COUNT(*) FROM itemmarket WHERE imID = {lid}") == [["0"]],
          "ten logins buying the last bat at once: it is bought once, paid for once, and the listing is gone", (sum(out), inv(3, 2), balances(3)["money"], balances(2)["money"]))

    # the crystal market
    sql("UPDATE users SET crystals = 50, money = 0 WHERE userid = 2")
    sql("UPDATE users SET crystals = 0, money = 10000 WHERE userid = 3")
    seller.get("/cmarket.php?action=add", {"amnt": "40", "price": "100"})
    check(balances(2)["crystals"] == 50 and one("SELECT COUNT(*) FROM crystalmarket") == "0", "crystal market: a listing sent without the page's token is refused")
    seller.form("/cmarket.php?action=add", {"amnt": "40", "price": "100"}, token_from="/cmarket.php")
    listing = sql("SELECT cmID, cmQTY, cmPRICE FROM crystalmarket WHERE cmADDER = 2")
    check(len(listing) == 1 and listing[0][1:] == ["40", "100"] and balances(2)["crystals"] == 10, "crystal market: listing 40 crystals takes them from the seller", listing)
    seller.form("/cmarket.php?action=add", {"amnt": "11", "price": "100"}, token_from="/cmarket.php")
    check(balances(2)["crystals"] == 10 and sql("SELECT SUM(cmQTY) FROM crystalmarket") == [["40"]], "listing more crystals than you hold is refused")
    cid = listing[0][0]
    buyer.get(f"/cmarket.php?action=buy&ID={cid}", {"QTY": "10"})
    check(balances(3)["money"] == 10000, "crystal market: a purchase sent without the page's token is refused")
    buyer.form(f"/cmarket.php?action=buy&ID={cid}", {"QTY": "10"}, token_from="/cmarket.php")
    check(balances(3) == dict(balances(3), money=9000, crystals=10) and balances(2)["money"] == 1000 and sql(f"SELECT cmQTY FROM crystalmarket WHERE cmID = {cid}") == [["30"]],
          "buying 10 at $100: $1,000 moves to the seller, 10 crystals arrive, 30 stay listed", (balances(3), balances(2)))

    def cbuy(sess, prepare=False, prepared=None):
        if prepare:
            return re.search(r"name='verf' value='([^']+)'", sess.get("/cmarket.php")[2]).group(1)
        _, _, body = sess.get(f"/cmarket.php?action=buy&ID={cid}", {"QTY": "30", "verf": prepared})
        return "You bought" in body
    out = at_once(srv.base, "player2", "playerpass2", 10, cbuy)
    total_crystals = balances(2)["crystals"] + balances(3)["crystals"] + int(sql("SELECT COALESCE(SUM(cmQTY), 0) FROM crystalmarket")[0][0])
    check(balances(3)["crystals"] == 40 and balances(3)["money"] == 6000 and balances(2)["money"] == 4000 and total_crystals == 50,
          "ten logins buying the last 30 crystals at once: bought once, and no crystals are made or lost", (sum(out), balances(3), balances(2), total_crystals))
    sql("UPDATE users SET crystals = 20 WHERE userid = 2")
    seller.form("/cmarket.php?action=add", {"amnt": "20", "price": "5"}, token_from="/cmarket.php")
    cid2 = sql("SELECT cmID FROM crystalmarket WHERE cmADDER = 2")[0][0]

    def cremove(sess, prepare=False, prepared=None):
        if prepare:
            return re.search(r"name='verf' value='([^']+)'", sess.get("/cmarket.php")[2]).group(1)
        _, _, body = sess.get(f"/cmarket.php?action=remove&ID={cid2}", {"verf": prepared})
        return "removed from market" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, cremove)
    check(balances(2)["crystals"] == 20 and sql("SELECT COUNT(*) FROM crystalmarket") == [["0"]], "ten logins taking the same listing back at once: the 20 crystals come back once", (sum(out), balances(2)["crystals"]))


def daily(srv):
    print("Daily reward")
    sql("DELETE FROM v3_daily")
    sql("UPDATE users SET money = 0, crystals = 0, level = 1 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/daily.php")
    check(re.search(r"href='daily.php'>.{0,900}<em class='hot'>claim</em>", s.get("/hub.php?at=you")[2]) and "Today is <b>day 1</b>" in body, "the menu and the page show the reward is waiting")
    s.get("/daily.php", {"verf": "wrong"})
    check(balances(2)["money"] == 0, "a claim without the form's token pays nothing")

    def claim(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/daily.php")
            return re.search(r"name='verf' value='([^']+)'", page).group(1)
        _, _, body = sess.get("/daily.php", {"verf": prepared})
        return "Day 1 claimed" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, claim)
    check(sum(out) == 1 and balances(2)["money"] == 500, "ten logins claiming at once: paid once", (sum(out), balances(2)["money"]))
    _, _, body = s.get("/daily.php")
    check("Claimed for today" in body and "nav-badge'>claim" not in body, "the page and the menu then show it as claimed")
    sql("UPDATE v3_daily SET last_claim = CURDATE() - INTERVAL 1 DAY WHERE userid = 2")
    (_, _, body), _ = s.form("/daily.php", {})
    check("Day 2 claimed" in body and balances(2)["money"] == 1200, "the next day continues the streak", balances(2)["money"])
    sql("DELETE FROM v3_daily")
    sql("UPDATE users SET money = 100, crystals = 10 WHERE userid = 2")


def one(query):
    return sql(query)[0][0]


def token(sess, path):
    _, _, page = sess.get(path)
    return re.search(r"name='verf' value='([^']+)'", page).group(1)


def gym(srv):
    print("Gym")
    sql("UPDATE users SET energy = 10, will = 100, jail = 0, hospital = 0 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 10 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.get("/gym.php", {"stat": "Strength", "amnt": "5", "verf": "wrong"})
    check(one("SELECT energy FROM users WHERE userid = 2") == "10", "training without the form's token uses no energy")
    (_, _, body), _ = s.form("/gym.php", {"stat": "Strength", "amnt": "11"})
    check("do not have enough energy" in body and one("SELECT energy FROM users WHERE userid = 2") == "10", "training more times than you have energy is refused")
    (_, _, body), _ = s.form("/gym.php", {"stat": "Strength", "amnt": "4"})
    check("data-gain='strength'" in body and one("SELECT energy FROM users WHERE userid = 2") == "6" and float(one("SELECT strength FROM userstats WHERE userid = 2")) > 10,
          "training spends the energy and raises the stat")
    sql("UPDATE users SET energy = 10, will = 100 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 10 WHERE userid = 2")

    def train(sess, prepare=False, prepared=None):
        if prepare:
            return token(sess, "/gym.php")
        _, _, body = sess.get("/gym.php", {"stat": "Strength", "amnt": "10", "verf": prepared})
        return "data-gain='strength'" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, train)
    check(sum(out) == 1 and one("SELECT energy FROM users WHERE userid = 2") == "0", "ten logins spending the same 10 energy at once: one trains, and energy never goes below zero",
          (sum(out), one("SELECT energy FROM users WHERE userid = 2")))
    sql("UPDATE users SET energy = 12, will = 100 WHERE userid = 2")


def crimes(srv):
    print("Crimes")
    sql("UPDATE users SET brave = 5, money = 0, crystals = 0, exp = 0, crimexp = 0, jail = 0, hospital = 0 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    sql("DELETE FROM v4_crime_mastery")
    sql("DELETE FROM v4_crime_streak")
    code, head, _ = s.get("/docrime.php?c=1")
    check(code == 302 and head.get("Location") == "criminal.php?c=1#crime-1" and balances(2)["money"] == 0 and one("SELECT brave FROM users WHERE userid = 2") == "5", "an old crime link leads to the crime and commits nothing")
    (_, _, body), _ = s.form("/criminal.php", {"c": "1"})
    b = balances(2)
    check("You find 80 dollars" in body and b["money"] == 80 and b["crystals"] == 1 and one("SELECT brave FROM users WHERE userid = 2") == "4",
          "a crime that always succeeds pays its money and crystals and costs its brave", (b, body[-300:]))
    (_, _, body), _ = s.form("/criminal.php", {"c": "3"})
    check("not been set up correctly" in body and "uid=" not in body and one("SELECT brave FROM users WHERE userid = 2") == "4",
          "a crime whose formula is PHP code is not run, and costs nothing")
    (_, _, body), _ = s.form("/criminal.php", {"c": "999"})
    check("Invalid crime" in body, "a crime that does not exist is refused")
    sql("UPDATE users SET brave = 1, money = 0, crystals = 0, exp = 0, level = 1 WHERE userid = 2")
    sql("DELETE FROM v4_crime_streak")

    def crime(sess, prepare=False, prepared=None):
        if prepare:
            return token(sess, "/criminal.php")
        _, _, body = sess.get("/criminal.php", {"c": "1", "verf": prepared})
        return "You find 80 dollars" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, crime)
    check(sum(out) == 1 and balances(2)["money"] == 80 and one("SELECT brave FROM users WHERE userid = 2") == "0",
          "ten logins committing a crime on the last point of brave: one crime, one payout", (sum(out), balances(2)["money"]))
    sql("UPDATE users SET brave = 5, money = 100, crystals = 10, exp = 0, crimexp = 0, jail = 0 WHERE userid = 2")


def temple(srv):
    print("Crystal temple")
    price, iq, cash = (int(one(f"SELECT conf_value FROM settings WHERE conf_name = '{n}'")) for n in ("ct_refillprice", "ct_iqpercrys", "ct_moneypercrys"))
    sql(f"UPDATE users SET crystals = {price}, energy = 0, money = 0 WHERE userid = 2")
    sql("UPDATE userstats SET IQ = 10 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.get("/crystaltemple.php?spend=refill2", {"verf": "wrong"})
    check(balances(2)["crystals"] == price, "a refill without the form's token takes nothing")

    def refill(sess, prepare=False, prepared=None):
        if prepare:
            return token(sess, "/crystaltemple.php?spend=refill")
        _, _, body = sess.get("/crystaltemple.php?spend=refill2", {"verf": prepared})
        return "to refill your energy bar" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, refill)
    check(sum(out) == 1 and balances(2)["crystals"] == 0 and one("SELECT energy = maxenergy FROM users WHERE userid = 2") == "1",
          "ten logins buying a refill with crystals for one: one refill, and crystals never go below zero", (sum(out), balances(2)["crystals"]))

    sql("UPDATE users SET crystals = 10, money = 0 WHERE userid = 2")
    s.get("/crystaltemple.php?spend=IQ2", {"crystals": "10", "verf": token(s, "/crystaltemple.php")})
    check(balances(2)["crystals"] == 10, "crystals do not buy IQ unless the owner has set a rate")
    sql("UPDATE settings SET conf_value = '5' WHERE conf_name = 'ct_iqpercrys'")
    iq = 5

    def swap_iq(sess, prepare=False, prepared=None):
        if prepare:
            return token(sess, "/crystaltemple.php?spend=IQ")
        _, _, body = sess.get("/crystaltemple.php?spend=IQ2", {"crystals": "10", "verf": prepared})
        return "You traded" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, swap_iq)
    got = float(one("SELECT IQ FROM userstats WHERE userid = 2"))
    check(sum(out) == 1 and balances(2)["crystals"] == 0 and got == 10 + 10 * iq, "ten logins swapping the same 10 crystals for IQ at once: the IQ is given once", (sum(out), got))

    sql("UPDATE users SET crystals = 10, money = 0 WHERE userid = 2")

    def swap_cash(sess, prepare=False, prepared=None):
        if prepare:
            return token(sess, "/crystaltemple.php?spend=money")
        _, _, body = sess.get("/crystaltemple.php?spend=money2", {"crystals": "10", "verf": prepared})
        return "You traded" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, swap_cash)
    b = balances(2)
    check(sum(out) == 1 and b["crystals"] == 0 and b["money"] == 10 * cash, "ten logins swapping the same 10 crystals for money at once: the money is given once", (sum(out), b))
    (_, _, body), _ = s.form("/crystaltemple.php?spend=money2", {"crystals": "1"}, token_from="/crystaltemple.php?spend=money")
    check("do not have enough gold" in body and balances(2)["money"] == 10 * cash, "swapping crystals you do not have is refused")
    sql("UPDATE users SET crystals = 10, money = 100, energy = 12 WHERE userid = 2")
    sql("UPDATE userstats SET IQ = 10 WHERE userid = 2")


def crons(srv):
    print("Timed updates (crons run by page loads)")
    sql("UPDATE users SET brave = 0, maxbrave = 5, energy = 0, maxenergy = 12, donatordays = 0 WHERE userid = 2")

    def load(sess, prepare=False, prepared=None):
        if prepare:             # everyone is logged in by now: make the update due
            sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 6 MINUTE WHERE name = 'minute-5'")
            sql("UPDATE users SET brave = 0 WHERE userid = 2")
            sql("DELETE FROM logs_cron_runtimes")
            return None
        return sess.get("/explore.php")[0] == 200
    out = at_once(srv.base, "player1", "playerpass1", 10, load)
    brave = one("SELECT brave FROM users WHERE userid = 2")
    runs = one("SELECT COUNT(*) FROM logs_cron_runtimes WHERE cron = 'minute-5'")
    check(all(out) and brave == "1" and runs == "1", "ten page loads arriving when a five-minute update is due: it runs once, so brave regenerates once", (brave, runs))
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    sql("UPDATE users SET brave = 5, energy = 12 WHERE userid = 2")

    # levelling up: level 1 needs 17 experience
    sql("UPDATE users SET level = 1, exp = 40, brave = 0, maxbrave = 5, energy = 0, maxenergy = 12 WHERE userid = 2")
    out = at_once(srv.base, "player1", "playerpass1", 10, lambda sess, prepare=False, prepared=None: None if prepare else sess.get("/explore.php")[0] == 200)
    lv = sql("SELECT level, exp, brave, maxbrave FROM users WHERE userid = 2")[0]
    check([float(x) for x in lv] == [2, 23, 2, 7], "ten page loads arriving when a level-up is due: one level, one set of bonuses, and the spare experience is kept", lv)
    sql("UPDATE users SET level = 1, exp = 0, brave = 5, maxbrave = 5, energy = 12, maxenergy = 12, hp = 100, maxhp = 100 WHERE userid = 2")


def missions(srv):
    print("Missions and achievements")
    for t in ("v3_progress", "v3_achievements", "v3_missions"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET brave = 50, maxbrave = 50, money = 0, crystals = 0, exp = 0, level = 1, energy = 12 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/missions.php")
    check(body.count("In progress") == 3 and one("SELECT COUNT(*) FROM v3_missions WHERE userid = 2") == "3", "the missions page hands out three missions")
    sql("UPDATE v3_missions SET mission = 'crimes', stat = 'crimes', target = 2, reward = 700 WHERE userid = 2 AND slot = 1")
    sql("UPDATE v3_missions SET mission = 'gym', stat = 'gym', target = 3, reward = 800 WHERE userid = 2 AND slot = 2")
    sql("UPDATE v3_missions SET mission = 'shop', stat = 'shop_buy', target = 1, reward = 900 WHERE userid = 2 AND slot = 3")
    s.form("/criminal.php", {"c": "1"})
    s.form("/criminal.php", {"c": "1"})
    s.form("/gym.php", {"stat": "Agility", "amnt": "3"})
    money = balances(2)["money"]
    s.form("/itembuy.php?ID=1", {"qty": "1"}, token_from="/shops.php?shop=1")
    prog = sql("SELECT progress FROM v3_missions WHERE userid = 2 ORDER BY slot")
    check(prog == [["2"], ["3"], ["1"]] and one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'crimes'") == "2",
          "committing crimes, training and shopping through the real pages move the matching missions", prog)
    _, _, body = s.get("/missions.php")
    check(body.count("value='Collect'") == 3, "finished missions offer their reward")
    s.get("/missions.php", {"slot": "1", "verf": "wrong"})
    check(one("SELECT claimed FROM v3_missions WHERE userid = 2 AND slot = 1") == "0", "collecting without the form's token pays nothing")
    sql("UPDATE users SET money = 0, crystals = 0 WHERE userid = 2")

    def collect(sess, prepare=False, prepared=None):
        if prepare:
            return token(sess, "/missions.php")
        _, _, body = sess.get("/missions.php", {"slot": "1", "verf": prepared})
        return "Mission complete" in body
    out = at_once(srv.base, "player1", "playerpass1", 10, collect)
    check(sum(out) == 1 and balances(2)["money"] == 700, "ten logins collecting the same mission at once: paid once", (sum(out), balances(2)["money"]))

    # the last two collected at the same moment: both pay, the all-three bonus is paid once
    sessions = []

    def last_two(sess, prepare=False, prepared=None):
        if prepare:
            sessions.append(sess)
            return token(sess, "/missions.php")
        slot = "2" if sessions.index(sess) % 2 == 0 else "3"
        _, _, body = sess.get("/missions.php", {"slot": slot, "verf": prepared})
        return "Mission complete" in body
    out = at_once(srv.base, "player1", "playerpass1", 8, last_two)
    b = balances(2)
    check(sum(out) == 2 and b["money"] == 700 + 800 + 900 and b["crystals"] == 3, "the last two missions collected together: each pays once, and the bonus for all three is paid once", (sum(out), b))
    _, _, body = s.get("/missions.php")
    check("All done for today" in body, "the page then shows the day as done")

    sql("UPDATE users SET brave = 50, money = 0, crystals = 0 WHERE userid = 2")
    sql("UPDATE v3_progress SET amount = 9 WHERE userid = 2 AND stat = 'crimes'")
    out = at_once(srv.base, "player1", "playerpass1", 10, lambda sess, prepare=False, prepared=None:
                  token(sess, "/criminal.php") if prepare else int((re.findall(r"You find (\d+) dollars", sess.get("/criminal.php", {"c": "1", "verf": prepared})[2]) or [0])[0]))
    got = one("SELECT COUNT(*) FROM v3_achievements WHERE userid = 2 AND ach = 'crimes_10'")
    check(80 <= min(out) and max(out) <= 96 and len(out) == 10 and got == "1" and balances(2)["money"] == sum(out) + 1000, "ten crimes at once crossing an achievement's target: unlocked and paid once", (sum(out), got, balances(2)["money"]))
    _, _, body = s.get("/achievements.php")
    check("Petty Thief" in body and "Unlocked" in body and "Your Achievements" in body, "the achievements page shows what is unlocked")
    _, _, body = s.get("/achievements.php?u=3")
    check("Achievements of player2" in body, "you can look at another player's achievements")
    for t in ("v3_progress", "v3_achievements", "v3_missions"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    sql("UPDATE users SET brave = 5, maxbrave = 5, money = 100, crystals = 10, exp = 0, level = 1, energy = 12, maxenergy = 12, crimexp = 0 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 10, agility = 10 WHERE userid = 2")


def fight(sess, target, do, **more):
    """one post on the fight page, with the token and the fight it shows; returns the page that comes back"""
    page = getattr(sess, "ring", None) or sess.get(f"/attack.php?ID={target}")[2]
    found = {k: re.search(rf"name='{k}' value='([^']+)'", page) for k in ("verf", "fight", "turn")}
    sess.ring = sess.get(f"/attack.php?ID={target}", dict({k: m.group(1) for k, m in found.items() if m}, do=do, **more))[2]
    return sess.ring


def beat(sess, target):
    """fight until the loser is down and waiting to be dealt with. Several logins of one player share the one fight."""
    sess.ring = None
    if "Start the fight" in sess.get(f"/attack.php?ID={target}")[2]:
        fight(sess, target, "start")
    for _ in range(40):
        if "value='mug'" in (sess.ring or sess.get(f"/attack.php?ID={target}")[2]):
            sess.ring = None
            return True
        fight(sess, target, "turn", move="strike", slot="primary")
    return False


def fights(srv):
    print("Fights")
    for t in ("v3_progress", "v3_achievements", "v3_missions", "attacklogs", "events", "v4_fair"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET attacking = 0, hospital = 0, jail = 0, gang = 0, hp = 100, maxhp = 100, level = 1, exp = 0, signedup = signedup - 40 * 86400")      # nobody can start on somebody new in town: tests/v4/up_fair.py
    sql("UPDATE users SET money = 0, energy = 12, maxenergy = 12, equip_primary = 2, location = 1 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = 2")
    sql("UPDATE users SET money = 10000, location = 1 WHERE userid = 3")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.get("/attack.php?ID=3", {"do": "walk", "fight": "1", "verf": "x"})
    body = fight(s, 3, "walk", fight="1")
    check("There is no such fight" in body and one("SELECT COUNT(*) FROM events WHERE evUSER = 3") == "0" and one("SELECT COUNT(*) FROM attacklogs") == "0",
          "losing or leaving a fight does nothing unless you are in one")
    s.ring = None
    body = fight(s, 3, "finish", fight="1", how="mug")
    check("There is no such fight" in body and balances(3)["money"] == 10000, "mugging somebody does nothing unless you have just won that fight")

    def mug(sess, prepare=False, prepared=None):
        if prepare:
            return beat(sess, 3) and sess.get("/attack.php?ID=3")[2]
        sess.ring = prepared
        return "Pockets emptied" in fight(sess, 3, "finish", how="mug")
    out = at_once(srv.base, "player1", "playerpass1", 8, mug)
    a, b = balances(2)["money"], balances(3)["money"]
    check(sum(out) == 1 and a + b == 10000 + 500 and 10000 - b >= 20 and one("SELECT hp FROM users WHERE userid = 3") == "1"
          and one("SELECT COUNT(*) FROM attacklogs") == "1" and one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'fights_won'") == "1",
          "eight logins that each won the same fight, all mugging at once: the loser is mugged once and no money appears from nowhere", (sum(out), a, b))
    check(one("SELECT energy FROM users WHERE userid = 2") == "6", "starting the fight cost half the energy bar, once")
    for t in ("v3_progress", "v3_achievements", "v3_missions", "attacklogs", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET attacking = 0, hospital = 0, hp = 100, maxhp = 100, level = 1, exp = 0, money = 100, crystals = 10, energy = 12, equip_primary = 0, new_events = 0")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10")


def bounties(srv):
    print("Bounties")
    for t in ("v3_bounties", "v3_progress", "v3_achievements", "v3_missions", "attacklogs", "events", "v4_fair"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET attacking = 0, hospital = 0, jail = 0, gang = 0, hp = 100, maxhp = 100, level = 1, exp = 0, money = 0, location = 1, signedup = signedup - 40 * 86400")
    sql("UPDATE users SET money = 11000 WHERE userid = 4")
    placer = Session(srv.base)
    placer.login("player3", "playerpass3")
    placer.get("/bounties.php", {"do": "place", "target": "3", "amount": "5000", "verf": "wrong"})
    check(balances(4)["money"] == 11000, "placing a bounty without the form's token costs nothing")

    def place(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/bounties.php")
            return re.search(r"name='verf' value='([^']+)' /><input type='hidden' name='do' value='place'", page).group(1)
        _, _, body = sess.get("/bounties.php", {"do": "place", "target": "3", "amount": "5000", "verf": prepared})
        return "Bounty placed" in body
    out = at_once(srv.base, "player3", "playerpass3", 6, place)
    check(sum(out) == 2 and balances(4)["money"] == 0 and one("SELECT COALESCE(SUM(amount), 0) FROM v3_bounties WHERE status = 'open'") == "10000",
          "six logins each placing a 5,000 bounty with money for two: two are placed, and the pocket never goes below zero", (sum(out), balances(4)["money"]))
    _, _, body = placer.get("/bounties.php")
    check("player2" in body and "$10,000" in body and body.count("value='Withdraw'") == 2, "the hitlist shows the target and the total, and the placer can withdraw")
    bid = one("SELECT MIN(id) FROM v3_bounties")

    def withdraw(sess, prepare=False, prepared=None):
        if prepare:
            _, _, page = sess.get("/bounties.php")
            return re.search(r"name='verf' value='([^']+)' /><input type='hidden' name='do' value='withdraw'", page).group(1)
        _, _, body = sess.get("/bounties.php", {"do": "withdraw", "id": bid, "verf": prepared})
        return "Bounty withdrawn" in body
    out = at_once(srv.base, "player3", "playerpass3", 6, withdraw)
    check(sum(out) == 1 and balances(4)["money"] == 5000, "six logins withdrawing the same bounty at once: refunded once", (sum(out), balances(4)["money"]))

    # the hunter: player1 beats player2 and hospitalises them, from several logins at once
    sql("UPDATE users SET energy = 12, maxenergy = 12, equip_primary = 2 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 100000, agility = 100000, guard = 100000 WHERE userid = 2")

    def hunt(sess, prepare=False, prepared=None):
        if prepare:
            return beat(sess, 3) and sess.get("/attack.php?ID=3")[2]
        sess.ring = prepared
        return "Bounty collected" in fight(sess, 3, "finish", how="hospitalise")
    out = at_once(srv.base, "player1", "playerpass1", 6, hunt)
    m = balances(2)["money"]
    check(sum(out) == 1 and m == 5000 + 500 + 1000 and one("SELECT COUNT(*) FROM v3_bounties WHERE status = 'collected' AND collector = 2") == "1",
          "six logins finishing the same fight at once: the 5,000 bounty is paid once (plus the First Blood and Bounty Hunter rewards)", (sum(out), m))
    _, _, body = placer.get("/bounties.php")
    check("Recently collected" in body and "Nobody has a price on their head" in body, "the hitlist is then empty and shows the collection")
    for t in ("v3_bounties", "v3_progress", "v3_achievements", "v3_missions", "attacklogs", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET attacking = 0, hospital = 0, hp = 100, maxhp = 100, level = 1, exp = 0, money = 100, crystals = 10, energy = 12, equip_primary = 0, new_events = 0")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10")


def many(srv, user, password, n, path, data=None, token_path=None, token_re=None):
    """n logins sending the same request at once; returns the page bodies"""
    def go(sess, prepare=False, prepared=None):
        if prepare:
            if token_path is None:
                return None
            page = sess.get(token_path)[2]
            return re.search(token_re or r"name='verf' value='([^']+)'", page).group(1)
        d = None if data is None and prepared is None else dict(data or {}, **({"verf": prepared} if prepared else {}))
        return sess.get(path() if callable(path) else path, d)[2]
    return at_once(srv.base, user, password, n, go)


def town(srv):
    print("Casino, housing, jail, travel")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    # slots and roulette: one stake, many plays at once
    # (a win can pay for another play, so the test is that every play was paid for and the money adds up exactly)
    for page, extra, stake in (("slotsmachine.php", {}, 250), ("roulette.php", {"number": "7"}, 150)):
        sql(f"UPDATE users SET money = {stake}, level = 1 WHERE userid = 2")
        out = many(srv, "player1", "playerpass1", 10, f"/{page}", dict({"bet": str(stake)}, **extra), token_path=f"/{page}")
        played = sum("You bet" in b for b in out)
        refused = sum("more than you have" in b for b in out)
        # what each page says came back; what each line and each number should pay is counted in tests/v4/floor.py
        won = sum(int(m.replace(",", "")) for b in out for m in re.findall(r"You bet \$[\d,]+(?:\. It pays \d+ times that: | on \d+ and it came in\. )\$([\d,]+)", b))
        m = balances(2)["money"]
        check(played >= 1 and played + refused == 10 and m == stake - stake * played + won and (won > 0 or played == 1),
              f"{page}: ten plays at once on one stake: every play is paid for, and with no win there is exactly one play", (played, refused, won, m))
    # lucky boxes
    sql("UPDATE users SET money = 1000, boxes_opened = 0 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 10, "/lucky.php", {}, token_path="/lucky.php")
    opened = one("SELECT boxes_opened FROM users WHERE userid = 2")
    check(int(opened) >= 1 and balances(2)["money"] >= 0, "lucky boxes: ten opened at once with money for one: the pocket never goes below zero (a box can pay for the next)", (opened, balances(2)["money"]))
    # (at a level whose daily loss limit has room for five: the boxes count against it now)
    sql("UPDATE users SET money = 100000, boxes_opened = 0, level = 20 WHERE userid = 2")
    sql("UPDATE v4_backroom_players SET day = '2000-01-01' WHERE userid = 2")
    many(srv, "player1", "playerpass1", 10, "/lucky.php", {}, token_path="/lucky.php")
    check(one("SELECT boxes_opened FROM users WHERE userid = 2") == "5", "lucky boxes: ten opened at once with plenty of money: the daily limit of five holds")
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    # housing
    sql("UPDATE users SET money = 20000, maxwill = 100, will = 100 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 10, "/estate.php?property=2", {}, token_path="/estate.php")
    b = sql("SELECT money, maxwill FROM users WHERE userid = 2")[0]
    check(sum("Congrats" in x for x in out) == 1 and b == ["0", "150"], "estate agent: ten purchases of the same house at once: bought and paid for once", b)
    out = many(srv, "player1", "playerpass1", 10, "/estate.php?sellhouse", {}, token_path="/estate.php")
    b = sql("SELECT money, maxwill FROM users WHERE userid = 2")[0]
    check(sum("You sold your" in x for x in out) == 1 and b == ["20000", "100"], "estate agent: ten sales of the same house at once: sold once (v2 paid ten times)", b)
    # bail: player3 bails player2 out
    sql("UPDATE users SET jail = 30, level = 1 WHERE userid = 3")
    sql("UPDATE users SET money = 5000, jail = 0 WHERE userid = 4")
    out = many(srv, "player3", "playerpass3", 6, "/jailbail.php?ID=3", {}, token_path="/jail.php")
    check(sum("You successfully bailed" in x for x in out) == 1 and balances(4)["money"] == 3000 and one("SELECT jail FROM users WHERE userid = 3") == "0",
          "bail: six logins bailing the same prisoner at once: one bail is paid", balances(4)["money"])
    # bust
    sql("UPDATE users SET jail = 30 WHERE userid = 3")
    sql("UPDATE users SET energy = 10, crimexp = 1000000, jail = 0 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 6, "/jailbust.php?ID=3", {}, token_path="/jail.php")
    e = sql("SELECT energy, crimexp FROM users WHERE userid = 2")[0]
    check(sum("You successfully busted" in x for x in out) <= 1 and e[0] == "0" and int(float(e[1])) <= 1000005,
          "bust: six attempts at once on 10 energy: one attempt, and at most one reward", (e, [x[-120:] for x in out][:2]))
    # travel
    sql("UPDATE users SET money = 1000, location = 1, jail = 0, level = 1 WHERE userid = 2")
    sql("DELETE FROM v3_travel")
    s.get("/monorail.php?to=2")
    check(one("SELECT COUNT(*) FROM v3_travel") == "0", "travel: a link cannot send you on a journey")
    out = many(srv, "player1", "playerpass1", 6, "/monorail.php", {"to": "2"}, token_path="/monorail.php")
    b = [one("SELECT money FROM users WHERE userid = 2"), one("SELECT location FROM users WHERE userid = 2")]
    check(sum("On your way to" in x for x in out) >= 1 and one("SELECT COUNT(*) FROM v3_travel") == "1" and b == ["0", "1"], "travel: six departures at once on one fare: one ticket, one journey, not there yet", b)
    _, _, body = s.get("/gym.php")
    _, _, mail = s.get("/mailbox.php")
    check("On the road" in body and "On the road" not in mail and "Travelling" in mail, "travel: the city waits until you arrive, but you can read your mail")
    s3 = Session(srv.base)
    s3.login("player2", "playerpass2")
    sql("UPDATE users SET energy = maxenergy, hp = maxhp, jail = 0, hospital = 0 WHERE userid IN (2, 3)")
    _, _, body = s3.get("/attack.php?ID=2")
    check("out of reach" in body, "travel: a traveller cannot be attacked")
    sql("UPDATE v3_travel SET arrives = UNIX_TIMESTAMP() - 1")
    many(srv, "player1", "playerpass1", 6, "/index.php")
    check(one("SELECT location FROM users WHERE userid = 2") == "2" and one("SELECT COUNT(*) FROM v3_travel") == "0", "travel: six page loads after the arrival time: arrived once")
    sql("UPDATE users SET money = 60000 WHERE userid = 2")
    many(srv, "player1", "playerpass1", 6, "/vehicles.php", {"do": "buy", "vehicle": "bike"}, token_path="/vehicles.php")
    check(balances(2)["money"] == 10000 and one("SELECT vehicle FROM v3_vehicles WHERE userid = 2") == "bike", "garage: six purchases at once: one bike, paid for once", balances(2)["money"])
    many(srv, "player1", "playerpass1", 6, "/vehicles.php", {"do": "sell"}, token_path="/vehicles.php")
    check(balances(2)["money"] == 35000 and one("SELECT COUNT(*) FROM v3_vehicles") == "0", "garage: six sales at once: sold once", balances(2)["money"])
    sql("UPDATE users SET money = 5000 WHERE userid = 2")
    (_, _, body), _ = s.form("/monorail.php", {"to": "3"})
    check("cannot go there" in body or "Level too low" in body, "monorail: a city above your level is refused")
    sql("DELETE FROM v3_travel")
    sql("UPDATE users SET money = 100, crystals = 10, location = 1, jail = 0, energy = 12, crimexp = 0, maxwill = 100, will = 100, boxes_opened = 0, level = 1, exp = 0")


def items(srv):
    print("Using and sending items")
    sql("DELETE FROM inventory")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (1, 2, 1)")
    inv_id = one("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    sql("UPDATE users SET energy = 0, maxenergy = 12 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 10, f"/itemuse.php?ID={inv_id}", {}, token_path="/inventory.php")
    e = one("SELECT energy FROM users WHERE userid = 2")
    check(sum("used successfully" in x for x in out) == 1 and e == "5" and one("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2") == "0",
          "one sandwich eaten from ten logins at once: eaten once, energy rises once (v2: ten times)", (sum("used successfully" in x for x in out), e))
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (1, 2, 3)")
    inv_id = one("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    sql("UPDATE users SET energy = 10 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.get(f"/itemuse.php?ID={inv_id}")
    check(inv(2, 1) == 3, "a link cannot use up a player's things")
    s.form(f"/itemuse.php?ID={inv_id}", {}, token_from="/inventory.php")
    check(one("SELECT energy FROM users WHERE userid = 2") == "12", "an item cannot fill a bar past its maximum")
    out = many(srv, "player1", "playerpass1", 10, f"/itemsend.php?ID={inv_id}", {"user": "3", "qty": "2"}, token_path=f"/itemsend.php?ID={inv_id}")
    mine, theirs = inv(2, 1), inv(3, 1)
    check(sum("You sent 2" in x for x in out) == 1 and mine == 0 and theirs == 2, "two sandwiches sent from ten logins at once: they arrive once (v2: duplicated)", (mine, theirs))
    sql("DELETE FROM inventory")
    sql("DELETE FROM itemxferlogs")
    sql("DELETE FROM events")
    sql("UPDATE users SET energy = 12, new_events = 0")


def crafting(srv):
    print("Crafting")
    for t in ("v3_recipes", "v3_recipe_parts", "inventory", "v3_progress", "v3_achievements", "v3_missions", "events"):
        sql(f"DELETE FROM {t}")
    staff = Session(srv.base)
    staff.login("admin", "adminpass1")
    _, _, body = staff.get("/staff_crafting.php")
    check("There are no recipes yet" in body, "staff see the recipe page")
    tok = re.search(r"name='verf' value='([^']+)'", body).group(1)
    form = [("verf", tok), ("do", "save"), ("id", "0"), ("name", "Trophy from scraps"), ("result_qty", "1"), ("result_item", "4"),
            ("part_qty[]", "2"), ("part_item[]", "1"), ("part_qty[]", "1"), ("part_item[]", "2"), ("cost", "100"), ("min_level", "0"), ("enabled", "1")]
    req = urllib.request.Request(srv.base + "/staff_crafting.php", data=urllib.parse.urlencode(form).encode())
    body = staff.open(req, timeout=30).read().decode("latin-1")
    check("Recipe saved" in body and one("SELECT COUNT(*) FROM v3_recipe_parts") == "2", "staff can add a recipe with two ingredients")
    player = Session(srv.base)
    player.login("player1", "playerpass1")
    _, _, body = player.get("/staff_crafting.php")
    check("Trophy from scraps" not in body, "players cannot open the staff recipe page")
    rid = one("SELECT id FROM v3_recipes")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (1, 2, 2), (2, 2, 1)")
    sql("UPDATE users SET money = 100 WHERE userid = 2")
    _, _, body = player.get("/craft.php")
    check("Trophy from scraps" in body and "value='Make'" in body, "the workshop lists the recipe and offers to make it")
    out = many(srv, "player1", "playerpass1", 10, "/craft.php", {"recipe": rid, "times": "1"}, token_path="/craft.php")
    got = (inv(2, 4), inv(2, 1), inv(2, 2), balances(2)["money"])
    check(sum("Made!" in x for x in out) == 1 and got == (1, 0, 0, 500), "ten logins crafting at once with ingredients for one: one is made, and nothing is used twice", (sum("Made!" in x for x in out), got))
    _, _, body = player.get("/craft.php")
    check("Missing something" in body, "the workshop then shows what is missing")
    for t in ("v3_recipes", "v3_recipe_parts", "inventory", "v3_progress", "v3_achievements", "v3_missions", "events", "stafflog"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10, new_events = 0")


def gangs(srv):
    print("Gangs")
    for t in ("gangs", "gangwars", "gangevents", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, money = 0, crystals = 0")
    sql("UPDATE users SET money = 500000 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 6, "/creategang.php", {"submit": "1", "name": "Reds", "desc": "Test gang"}, token_path="/creategang.php")
    b = sql("SELECT money, gang FROM users WHERE userid = 2")[0]
    check(sum("Gang created" in x for x in out) == 1 and one("SELECT COUNT(*) FROM gangs") == "1" and b[0] == "0" and b[1] != "0",
          "six logins founding a gang at once with money for one: one gang, paid for once", (sum("Gang created" in x for x in out), one("SELECT COUNT(*) FROM gangs"), b))
    gid = one("SELECT gangID FROM gangs")
    sql(f"UPDATE users SET gang = {gid} WHERE userid = 3")
    sql("UPDATE users SET money = 1000, crystals = 5 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 6, "/yourgang.php?action=donate2", {"money": "1000", "crystals": "5"}, token_path="/yourgang.php?action=donate")
    v = sql("SELECT gangMONEY, gangCRYSTALS FROM gangs")[0]
    check(sum("You donated" in x for x in out) == 1 and v == ["1000", "5"] and balances(2)["money"] == 0 and balances(2)["crystals"] == 0,
          "six logins donating the same 1,000 and 5 crystals at once: the vault receives it once", (sum("You donated" in x for x in out), v))
    out = many(srv, "player1", "playerpass1", 6, "/yourgang.php?action=staff&act2=vault", {"who": "3", "money": "1000", "crystals": "5"}, token_path="/yourgang.php?action=staff&act2=vault", token_re=r"act2=vault' method='post'[^>]*><input type='hidden' name='verf' value='([^']+)'")
    v = sql("SELECT gangMONEY, gangCRYSTALS FROM gangs")[0]
    check(sum("was given" in x for x in out) == 1 and v == ["0", "0"] and balances(3)["money"] == 1000 and balances(3)["crystals"] == 5,
          "six logins paying a member the whole vault at once: paid once, and the vault never goes below zero", (sum("was given" in x for x in out), v, balances(3)))
    sql("UPDATE gangs SET gangMONEY = 300")
    sql("UPDATE users SET money = 0")
    out = many(srv, "player1", "playerpass1", 6, "/yourgang.php?action=staff&act2=masspayment", {"amt": "100"}, token_path="/yourgang.php?action=staff&act2=masspayment", token_re=r"act2=masspayment' method='post'[^>]*><input type='hidden' name='verf' value='([^']+)'")
    total = int(one("SELECT SUM(money) FROM users")) + int(one("SELECT gangMONEY FROM gangs"))
    check(total == 300 and int(one("SELECT gangMONEY FROM gangs")) >= 0, "six mass payments at once from a vault of 300: no more than 300 is ever paid out", (total, one("SELECT gangMONEY FROM gangs")))
    sql("UPDATE gangs SET gangMONEY = 100000, gangCAPACITY = 5")
    out = many(srv, "player1", "playerpass1", 6, "/yourgang.php?action=staff&act2=upgrade", {"membs": "1"}, token_path="/yourgang.php?action=staff&act2=upgrade", token_re=r"act2=upgrade' method='post'[^>]*><input type='hidden' name='verf' value='([^']+)'")
    g = sql("SELECT gangMONEY, gangCAPACITY FROM gangs")[0]
    check(g == ["0", "6"], "six capacity upgrades at once with money for one: one slot is added", g)
    for t in ("gangs", "gangwars", "gangevents", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, money = 100, crystals = 10, new_events = 0")


def api(srv):
    print("Notifications bell and the player API")
    import json
    for t in ("events", "mail", "v3_api_keys", "v3_progress", "v3_achievements"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET new_events = 0, new_mail = 0")

    def call(path, key=None, sess=None):
        req = urllib.request.Request(srv.base + path, headers={"X-Api-Key": key} if key else {})
        try:
            r = (sess.open if sess else urllib.request.urlopen)(req, timeout=30)
            return r.status, r.headers, json.loads(r.read().decode("utf-8"))
        except urllib.error.HTTPError as e:
            return e.code, e.headers, json.loads(e.read().decode("utf-8"))

    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/explore.php")
    check("id='mcc-bell'" in body and "Nothing new" in body and "js/notify.js" in body, "every game page carries the bell, empty when nothing is waiting")
    sql("INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, UNIX_TIMESTAMP(), 0, '<a href=\\'viewuser.php?u=3\\'>player2</a> sent you a test event')")
    sql("UPDATE users SET new_events = 1 WHERE userid = 2")
    _, _, body = s.get("/explore.php")
    check(">1</b>" in body and "player2 sent you a test event" in body, "an unread event shows in the bell with its count")
    code, headers, j = call("/api.php?do=notifications", sess=s)
    check(code == 200 and j["ok"] and j["data"]["total"] == 1 and j["data"]["items"][0]["text"] == "player2 sent you a test event" and "application/json" in headers.get("Content-Type", ""),
          "the page's own script can fetch the same list as JSON", j)
    s.get("/events.php")
    code, _, j = call("/api.php?do=notifications", sess=s)
    check(j["data"]["total"] == 0, "reading the events page clears the bell")
    code, _, j = call("/api.php?do=notifications")
    check(code == 401 and j["ok"] is False, "notifications are refused without a login")
    sql("UPDATE users SET money = 4321, crystals = 7, energy = 6, maxenergy = 12, brave = 2, maxbrave = 5 WHERE userid = 2")
    code, _, j = call("/api.php?do=live", sess=s)
    d = j.get("data") or {}
    check(code == 200 and d.get("money") == 4321 and d.get("money_text") == "$4,321" and d.get("crystals") == 7 and d["bars"]["energy"]["percent"] == 50 and d["bars"]["brave"]["label"] == "2/5"
          and "items" in d["notifications"], "the page's script can fetch the sidebar's figures and the bell in one request", d)
    check(call("/api.php?do=live")[0] == 401, "the live figures are refused without a login")
    sql("UPDATE users SET brave = 0, maxbrave = 5, energy = 12 WHERE userid = 2")
    sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 6 MINUTE WHERE name = 'minute-5'")
    code, _, j = call("/api.php?do=live", sess=s)
    check(one("SELECT brave FROM users WHERE userid = 2") == "1", "a player watching one page still regenerates: the timed update runs from the live request")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    sql("UPDATE users SET money = 100, crystals = 10, energy = 12, brave = 5 WHERE userid = 2")
    code, _, j = call("/api.php?do=me")
    check(code == 401, "do=me is refused without a key")
    code, _, j = call("/api.php?do=game")
    check(code == 200 and j["data"]["players"] == 4, "do=game needs no key")
    code, _, j = call("/api.php?do=top&by=level&limit=3")
    check(code == 200 and len(j["data"]["top"]) == 3 and j["data"]["top"][0]["rank"] == 1, "do=top needs no key")
    code, _, j = call("/api.php")
    check(code == 400 and "do=" in j["error"], "a request that asks for nothing is told what it can ask for")
    # make a key through the page
    ask = lambda **post: s.get("/apidocs.php", dict(post, tk=re.search(r"name='tk' value='([^']+)'", s.get("/apidocs.php")[2]).group(1)))[2]
    body = ask(do="make", name="Everything", **{f"scopes[{i}]": x for i, x in enumerate(("profile", "bars", "stats", "money", "items", "gang"))})
    key = re.search(r"value='([0-9a-f]{40})'", body)
    check(key is not None and "shown this once" in body, "a player can create a key, shown once")
    key = key.group(1)
    _, _, body = s.get("/apidocs.php")
    check(key not in body and "Take it back" in body, "the key is not shown again")
    code, _, j = call("/api.php?do=me", key=key)
    check(code == 200 and j["data"]["name"] == "player1" and j["data"]["money"] == balances(2)["money"], "do=me with the key gives the player's own data", j)
    code, _, j = call(f"/api.php?do=me&key={key}")
    check(code == 200 and j["data"]["id"] == 2, "the key also works in the address")
    code, _, j = call("/api.php?do=player&id=3", key=key)
    check(code == 200 and j["data"]["name"] == "player2" and "money" not in j["data"], "do=player gives another player's public details only")
    code, _, j = call("/api.php?do=player&id=99999", key=key)
    check(code == 404, "do=player for nobody is a 404")
    code, _, j = call("/api.php?do=notifications", key=key)
    check(code == 403, "a key cannot read the notifications list")
    check(call("/api.php?do=live", key=key)[0] == 403, "a key cannot read the live figures either")
    code, _, j = call("/api.php?do=me", key="0" * 40)
    check(code == 401, "a wrong key is refused")
    before = balances(2)
    anon = Session(srv.base)
    sent = [anon.get(f"{path}{'&' if '?' in path else '?'}key={key}")[0] for path in ("/sendcash.php?ID=3", "/bank.php", "/daily.php")]
    check(balances(2) == before and sent == [302, 302, 302], "a key does not log you in: game pages send it to the login page", sent)
    for _ in range(3):                      # the limit is by the minute on the clock, so all 65 have to fall inside one
        minute = time.time() // 60
        codes = [call("/api.php?do=game", key=key)[0] for _ in range(65)]
        if time.time() // 60 == minute:
            break
    check(codes.count(200) <= 60 and 429 in codes, "after 60 requests in a minute a key is told to slow down", (codes.count(200), codes.count(429)))
    body = ask(do="drop", id=re.search(r"name='id' value='(\d+)'", s.get("/apidocs.php")[2]).group(1))
    sql("UPDATE v4_api_keys SET window_calls = 0")
    code, _, j = call("/api.php?do=me", key=key)
    check("Key taken back" in body and code == 401, "a revoked key stops working")
    _, _, body = s.get("/record.php")
    check("Your Record" in body and "Leaderboards" in body, "the record page shows your counters and the leaderboards")
    _, _, body = s.get("/record.php?u=3&by=crimes")
    check("Record of player2" in body, "you can look at another player's record")
    for t in ("events", "mail", "v3_api_keys", "v3_progress", "v3_achievements"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET new_events = 0, new_mail = 0")


def dashboard(srv):
    print("Staff dashboard")
    sql("DELETE FROM v3_snapshots")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_snapshot_day'")
    out = many(srv, "player1", "playerpass1", 8, "/explore.php")
    check(one("SELECT COUNT(*) FROM v3_snapshots") == "1" and one("SELECT conf_value = CURDATE() FROM settings WHERE conf_name = 'engine_snapshot_day'") == "1",
          "the first page loads of the day, arriving together, record one snapshot of the game")
    staff = Session(srv.base)
    staff.login("admin", "adminpass1")
    _, _, body = staff.get("/staff_dashboard.php")
    check(all(x in body for x in ("Dashboard", "Books balance", "Worth a look", "Timed job", "Richest players")) and "mccodes.com" not in body, "an administrator sees the whole dashboard")
    _, _, body = staff.get("/staff.php")
    check("update_check" not in body and "<iframe" not in body, "the staff index no longer loads a page from another website")
    player = Session(srv.base)
    player.login("player1", "playerpass1")
    _, _, body = player.get("/staff_dashboard.php")
    check("Books balance" not in body and "Richest players" not in body, "a player cannot open the dashboard")
    sql("DELETE FROM logs_cron_runtimes")
    staff.get("/staff.php?action=fire-cron", {"submit": "1", "cron": "minute-5"})
    check(one("SELECT COUNT(*) FROM logs_cron_runtimes") == "0", "firing a cron without the form's token does nothing")
    (_, _, body), _ = staff.form("/staff.php?action=fire-cron", {"submit": "1", "cron": "minute-5"}, token_from="/staff.php?action=fire-cron")
    check("cron fired" in body and one("SELECT COUNT(*) FROM logs_cron_runtimes") == "1", "with the token, an administrator can fire a cron")
    sql("DELETE FROM v3_snapshots")
    sql("DELETE FROM stafflog")
    sql("UPDATE users SET brave = 5, energy = 12, will = 100, hp = 100")


def forums(srv):
    print("Forums")
    for t in ("forum_posts", "forum_topics", "forum_forums"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO forum_forums (ff_id, ff_name, ff_desc, ff_lp_poster_name, ff_lp_t_name, ff_auth) VALUES (5, 'General', 'Talk', 'N/A', 'N/A', 'public'), (6, 'Other', 'Elsewhere', 'N/A', 'N/A', 'public')")
    player = Session(srv.base)
    player.login("player1", "playerpass1")
    nasty = "[url=jav&#x61;script:alert(1)]click[/url] <script>alert(2)</script> [style=position:fixed;top:0;left:0;width:100%;height:100%]cover[/style] [b]fine[/b]"
    (_, _, body), _ = player.form("/forums.php?act=newtopic&forum=5", {"ft_name": "Hello", "ft_desc": "A topic", "fp_text": nasty}, token_from="/forums.php?act=newtopicform&forum=5")
    tid = one("SELECT COALESCE(MAX(ft_id), 0) FROM forum_topics")
    check(tid != "0", "a player can start a topic", body[-300:])
    _, _, body = player.get(f"/forums.php?viewtopic={tid}")
    check("<b>fine</b>" in body and "<a>click</a>" in body and "href='jav" not in body and "<script>alert(2)" not in body and "position:fixed" not in body and "<span>cover</span>" in body,
          "a post with a disguised script link, a script tag and a full-page overlay is shown with all three disarmed")
    check("act=deletopic" not in body and "act=lock" not in body, "a player is not offered the moderator links")
    # v2: any player could move a topic (the permission test was written the wrong way round)
    player.get(f"/forums.php?act=move&topic={tid}", {"forum": "6"})
    player.get(f"/forums.php?act=lock&topic={tid}")
    player.get(f"/forums.php?act=deletopic&topic={tid}")
    t = sql(f"SELECT ft_forum_id, ft_locked FROM forum_topics WHERE ft_id = {tid}")
    check(t == [["5", "0"]], "a player cannot move, lock or delete a topic", t)
    mod = Session(srv.base)
    mod.login("admin", "adminpass1")
    mod.get(f"/forums.php?act=lock&topic={tid}")
    mod.get(f"/forums.php?act=deletopic&topic={tid}")
    mod.get(f"/forums.php?act=move&topic={tid}", {"forum": "6"})
    t = sql(f"SELECT ft_forum_id, ft_locked FROM forum_topics WHERE ft_id = {tid}")
    check(t == [["5", "0"]], "a moderator's browser following a bare link (as another site could make it) changes nothing", t)
    _, _, body = mod.get(f"/forums.php?viewtopic={tid}")
    tk = re.search(r"act=lock&amp;topic=\d+&amp;tk=([0-9a-f]{32})", body)
    check(tk is not None, "the moderator's own page carries the links with a token")
    tk = tk.group(1)
    mod.get(f"/forums.php?act=lock&topic={tid}&tk={tk}")
    mod.get(f"/forums.php?act=move&topic={tid}&tk={tk}", {"forum": "6"})
    t = sql(f"SELECT ft_forum_id, ft_locked FROM forum_topics WHERE ft_id = {tid}")
    check(t == [["6", "1"]], "with the token the moderator can lock and move the topic", t)
    mod.get(f"/forums.php?empty=1&code=kill")
    check(one("SELECT COUNT(*) FROM forum_topics") == "1", "the old address that erased every forum does nothing")
    mod.get(f"/forums.php?act=deletopic&topic={tid}&tk={tk}")
    check(one("SELECT COUNT(*) FROM forum_topics") == "0", "with the token the moderator can delete the topic")
    for t in ("forum_posts", "forum_topics", "forum_forums", "stafflog"):
        sql(f"DELETE FROM {t}")


def equipping(srv):
    print("Equipping")
    sql("DELETE FROM inventory")
    sql("UPDATE users SET equip_primary = 2, equip_secondary = 0, equip_armor = 0 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 10, "/unequip.php?type=equip_primary", {}, token_path="/inventory.php")
    check(sum("successfully unequipped" in x for x in out) == 1 and inv(2, 2) == 1 and one("SELECT equip_primary FROM users WHERE userid = 2") == "0",
          "ten logins unequipping one weapon at once: one weapon comes back (v2: ten)", (sum("successfully unequipped" in x for x in out), inv(2, 2)))
    sql("UPDATE users SET equip_armor = 3 WHERE userid = 2")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (3, 2, 1)")
    # (item 3 is armour; equip a second jacket over the first: the old one must come back exactly once)
    sql("UPDATE items SET armor = 10 WHERE itmid = 4")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (4, 2, 1)")
    inv_id = one("SELECT inv_id FROM inventory WHERE inv_userid = 2 AND inv_itemid = 4")
    out = many(srv, "player1", "playerpass1", 10, f"/equip_armor.php?ID={inv_id}", {"type": "equip_armor"}, token_path="/inventory.php")
    got = (one("SELECT equip_armor FROM users WHERE userid = 2"), inv(2, 3), inv(2, 4))
    check(sum("equipped successfully" in x for x in out) == 1 and got == ("4", 2, 0), "ten logins swapping armour at once: the old piece comes back once and the new one is used once", (sum("equipped successfully" in x for x in out), got))
    inv_id = one("SELECT inv_id FROM inventory WHERE inv_userid = 2 AND inv_itemid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    (_, _, body), _ = s.form(f"/equip_weapon.php?ID={inv_id}", {"type": "equip_secondary"}, token_from="/inventory.php")
    check("equipped successfully" in body and one("SELECT equip_secondary FROM users WHERE userid = 2") == "2" and inv(2, 2) == 0, "a weapon can be equipped to the second slot")
    (_, _, body), _ = s.form(f"/equip_weapon.php?ID={inv_id}", {"type": "userpass"}, token_from="/inventory.php")
    check("equipped successfully" not in body, "a slot that is not a slot is refused")
    sql("DELETE FROM inventory")
    sql("UPDATE items SET armor = 0 WHERE itmid = 4")
    sql("UPDATE users SET equip_primary = 0, equip_secondary = 0, equip_armor = 0")


def season(srv):
    print("Season pass")
    for t in ("v3_season", "v3_season_claims"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO v3_season (userid, season, xp, premium) VALUES (2, DATE_FORMAT(NOW(), '%Y-%m'), 1200, 0)")
    sql("UPDATE users SET money = 0, crystals = 150 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/season.php")
    check(re.search(r"href='season.php'>.{0,900}<em class='hot'>3</em>", s.get("/hub.php?at=you")[2]) and "Collect 3 rewards" in body and "Unlock premium for 150 gold" in body, "the page and the menu show three rewards waiting and the premium offer")

    def grab(sess, prepare=False, prepared=None, do="claim"):
        if prepare:
            page = sess.get("/season.php")[2]
            return re.search(r"name='verf' value='([^']+)' /><input type='hidden' name='do' value='" + do + "'", page).group(1)
        return sess.get("/season.php", {"do": do, "verf": prepared})[2]
    out = at_once(srv.base, "player1", "playerpass1", 8, grab)
    check(balances(2)["money"] == 30 + 50 + 80 and one("SELECT COUNT(*) FROM v3_season_claims") == "3", "eight logins collecting at once: each reward is paid once", balances(2)["money"])
    out = at_once(srv.base, "player1", "playerpass1", 8, lambda sess, prepare=False, prepared=None: grab(sess, prepare, prepared, "buy"))
    check(sum("Premium unlocked" in x for x in out) == 1 and balances(2)["crystals"] == 0, "eight logins buying the pass at once: bought and paid for once", (sum("Premium unlocked" in x for x in out), balances(2)["crystals"]))
    s.get("/season.php", {"do": "claim", "verf": token(s, "/season.php")})
    check(balances(2)["crystals"] == 9 and balances(2)["money"] == 160 + 50 + 110 + 160, "the premium rewards for tiers already reached can then be collected", balances(2))
    for t in ("v3_season", "v3_season_claims"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10")


def store(srv):
    print("Store (Stripe: Apple Pay, Google Pay, cards)")
    import hashlib, hmac, json, time
    for t in ("v4_orders", "v4_order_log", "v4_first_buys", "v4_store_calls", "v3_perks"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM events")
    sql("UPDATE users SET crystals = 0, donatordays = 0, new_events = 0")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/store.php")
    check(len(re.findall(r"href='store.php\?buy=\d+'", body)) >= 16 and all(f"&pound;{x}" in body for x in ("1.99", "49.99", "2.99", "24.99")), "the store lists its packs with their prices")

    def order(good):
        """press Pay: with keys Stripe does not take, the order is made and nothing is charged"""
        _, _, page = s.get(f"/store.php?buy={good}")
        till = page.split("class='till'")[-1]
        post = {k: re.search(rf"name=['\"]{k}['\"] value=['\"]([^'\"]+)", till).group(1) for k in ("verf", "pence")}
        got = s.get("/store.php", dict(post, do="order", buy=good, adult="1", now="1", pay="once"))
        return got, sql("SELECT ref, pence FROM v4_orders ORDER BY id DESC LIMIT 1")[0]
    (code, _, body), (ref, pence) = order(11)
    check(code == 200 and "could not be opened" in body and "Nothing has been charged" in body, "with keys Stripe does not accept, the player is told nothing was charged")
    s.get(f"/purchases.php?o={ref}")
    check(balances(2)["crystals"] == 0, "opening the thank-you address credits nothing")

    def hook(payload, secret="whsec_devonly", t=None, sign=True):
        raw = json.dumps(payload).encode()
        t = t or int(time.time())
        sig = hmac.new(secret.encode(), f"{t}.".encode() + raw, hashlib.sha256).hexdigest()
        req = urllib.request.Request(srv.base + "/stripe_webhook.php", data=raw, headers={"Stripe-Signature": f"t={t},v1={sig}"} if sign else {})
        try:
            r = urllib.request.urlopen(req, timeout=30)
            return r.status, r.read().decode()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode()

    event = {"type": "checkout.session.completed", "data": {"object": {"id": "cs_test_1", "payment_status": "paid", "payment_intent": "pi_1", "amount_total": int(pence), "currency": "gbp",
                                                                      "metadata": {"order": ref}}}}
    check(hook(event, sign=False)[0] == 400 and hook(event, secret="whsec_wrong")[0] == 400 and hook(event, t=int(time.time()) - 4000)[0] == 400 and balances(2)["crystals"] == 0,
          "a payment message that is unsigned, signed with the wrong secret, or old is refused and credits nothing")
    cheap = json.loads(json.dumps(event))
    dear = order(5)[1][0]
    cheap["data"]["object"].update({"id": "cs_test_cheap", "metadata": {"order": dear}})
    check(hook(cheap) == (200, "mismatch") and balances(2)["crystals"] == 0, "paying the small price for the big pack credits nothing")
    results = []
    threads = [threading.Thread(target=lambda: results.append(hook(event))) for _ in range(8)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    answers = sorted(r[1] for r in results)
    check(answers.count("credited") == 1 and answers.count("already") == 7 and balances(2)["crystals"] == 50 + 30 and one("SELECT donatordays FROM users WHERE userid = 2") == "30",
          "the same payment delivered eight times at once is credited once", answers)
    _, _, body = s.get("/purchases.php")
    check("Your purchases" in body and "Insider" in body and "Delivered" in body, "the purchase shows in the player's history")
    staff = Session(srv.base)
    staff.login("admin", "adminpass1")
    _, _, body = staff.get("/staff_dashboard.php")
    check("Store, 30 days" in body and "5.99" in body, "the staff dashboard shows the takings")
    for t in ("v4_orders", "v4_order_log", "v4_first_buys", "v4_store_calls", "v3_perks"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM events")
    sql("UPDATE users SET crystals = 10, donatordays = 0, new_events = 0")


def crystalshop(srv):
    print("Crystal shop")
    for t in ("v3_perks", "v3_perk_uses", "v3_missions"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET crystals = 8, brave = 0, maxbrave = 5 WHERE userid = 2")
    # the shop's own form: a player who is short is offered crystals too, and closing that has a token of another kind
    mine = r"action='crystalshop\.php'.*?name='verf' value='([^']+)'"
    out = many(srv, "player1", "playerpass1", 8, "/crystalshop.php", {"do": "refill", "what": "brave"}, token_path="/crystalshop.php", token_re=mine)
    check(sum("<b>Done.</b>" in x for x in out) == 1 and balances(2)["crystals"] == 0 and one("SELECT brave FROM users WHERE userid = 2") == "5", "eight logins buying one refill at once: bought once", balances(2)["crystals"])
    sql("UPDATE users SET crystals = 60 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/crystalshop.php", {"do": "colour", "what": "Gold"}, token_path="/crystalshop.php", token_re=mine)
    check(balances(2)["crystals"] == 0 and one("SELECT value FROM v3_perks WHERE userid = 2 AND perk = 'name_colour'") == "#FBBF24", "eight logins buying a name colour at once: paid for once", balances(2)["crystals"])
    sql("UPDATE users SET crystals = 50 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/crystalshop.php", {"do": "badge", "what": "shark"}, token_path="/crystalshop.php", token_re=mine)
    check(balances(2)["crystals"] == 0, "eight logins buying a badge at once: paid for once", balances(2)["crystals"])
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/viewuser.php?u=2")
    check("color:#FBBF24" in body and ">Shark</span>" in body, "the profile shows the name in its colour with the badge")
    sql("UPDATE users SET crystals = 15 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/crystalshop.php", {"do": "mission", "what": ""}, token_path="/crystalshop.php", token_re=mine)
    check(balances(2)["crystals"] == 0 and one("SELECT COUNT(*) FROM v3_missions WHERE userid = 2") == "4", "eight logins adding an extra mission at once: one is added and paid for")
    for t in ("v3_perks", "v3_perk_uses", "v3_missions"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET crystals = 10, brave = 5")


def stocks(srv):
    print("Stock market")
    sql("DELETE FROM v3_stock_holdings")
    sql("UPDATE v3_stocks SET price = 100, prev = 100 WHERE symbol = 'BRIX'")
    sql(f"UPDATE settings SET conf_value = '{int(__import__('time').time()) // 900 + 4}' WHERE conf_name = 'engine_stock_tick'")   # no price move during the test
    sid = one("SELECT id FROM v3_stocks WHERE symbol = 'BRIX'")
    sql("UPDATE users SET money = 1015, level = 1 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/stocks.php")
    check(len(set(re.findall(r"stocks\.php\?s=(\d+)", body))) == 20 and "Brixton Scrap" in body and "name='do' value='buy'" in body, "the market lists twenty companies")
    out = many(srv, "player1", "playerpass1", 8, "/stocks.php", {"do": "buy", "stock": sid, "shares": "10"}, token_path="/stocks.php")
    held = one(f"SELECT COALESCE(SUM(shares), 0) FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}")
    check(sum("<b>Bought</b>" in x for x in out) == 1 and held == "10" and balances(2)["money"] == 0, "eight logins buying 10 shares at once with money for one lot: one lot is bought", (held, balances(2)["money"]))
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    many(srv, "player1", "playerpass1", 8, "/stocks.php", {"do": "buy", "stock": sid, "shares": "30"}, token_path="/stocks.php")
    held = one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}")
    check(held == "250" and balances(2)["money"] == 1000000 - 8 * 3045, "eight logins buying at once with plenty of money: each lot is bought and paid for, and there is no most", (held, balances(2)["money"]))
    sql(f"UPDATE v3_stock_holdings SET shares = 40, cost = 4000 WHERE userid = 2 AND stock = {sid}")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/stocks.php", {"do": "sell", "stock": sid, "shares": "40"}, token_path="/stocks.php")
    check(sum("<b>Sold</b>" in x for x in out) == 1 and balances(2)["money"] == 3940 and one(f"SELECT shares FROM v3_stock_holdings WHERE userid = 2 AND stock = {sid}") == "0",
          "eight logins selling the same 40 shares at once: sold once", balances(2)["money"])
    sql("DELETE FROM v3_stock_holdings")
    sql("UPDATE v3_stocks SET price = base, prev = base")
    sql("UPDATE users SET money = 100, level = 1")


def turf(srv):
    print("Gang territory")
    for t in ("v3_turf", "v3_turf_wins", "gangs", "gangevents"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (1, 'Reds', '', 100, 2, 2, 5, '')")
    sql("UPDATE users SET gang = 1, location = 1, brave = 50, maxbrave = 50, level = 1, exp = 0, jail = 0 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    for _ in range(12):
        s.form("/criminal.php", {"c": "1"})
    pts = one("SELECT COALESCE(SUM(points), 0) FROM v3_turf WHERE gang = 1 AND city = 1")
    _, _, body = s.get("/turf.php")
    check(pts == "12" and "<b>Your gang</b>" in body and "1. Reds: 12" in body, "twelve crimes through the real page give the gang 12 influence, and the city shows as theirs", pts)
    # the week turns over while eight pages load at once
    sql("UPDATE v3_turf SET week = '2026-W01'")
    sql("UPDATE settings SET conf_value = '2026-W01' WHERE conf_name = 'engine_turf_week'")
    many(srv, "player1", "playerpass1", 8, "/explore.php")
    pay = 30000 + 3000 * max(1, int(one("SELECT cityminlevel FROM cities WHERE cityid = 1")))
    check(one("SELECT gangMONEY FROM gangs WHERE gangID = 1") == str(pay) and one("SELECT COUNT(*) FROM v3_turf_wins") == "1", "eight page loads arriving as the week ends: the vault is paid once", one("SELECT gangMONEY FROM gangs WHERE gangID = 1"))
    _, _, body = s.get("/turf.php")
    check("Recent payouts" in body and "No influence yet" in body, "the page shows the payout, and the new week starts from nothing")
    for t in ("v3_turf", "v3_turf_wins", "gangs", "gangevents", "v3_progress", "v3_achievements", "v3_missions", "v3_season", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, brave = 5, maxbrave = 5, money = 100, crystals = 10, level = 1, exp = 0, crimexp = 0, new_events = 0, energy = 12, maxenergy = 12, hp = 100, maxhp = 100")


def lottery(srv):
    print("Lottery")
    for t in ("v3_lotto_tickets", "v3_lotto_draws", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE settings SET conf_value = CURDATE() WHERE conf_name = 'engine_lotto_day'")
    sql("UPDATE users SET money = 1000000, new_events = 0 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/lottery.php", {"tickets": "10"}, token_path="/lottery.php")
    mine = one("SELECT tickets FROM v3_lotto_tickets WHERE userid = 2")
    check(mine == "20" and balances(2)["money"] == 980000, "eight logins buying 10 tickets at once: the cap of 25 holds and each ticket is paid for", (mine, balances(2)["money"]))
    # yesterday's draw, settled by eight page loads at once
    sql("UPDATE v3_lotto_tickets SET day = CURDATE() - INTERVAL 1 DAY")
    sql("UPDATE settings SET conf_value = CURDATE() - INTERVAL 1 DAY WHERE conf_name = 'engine_lotto_day'")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    many(srv, "player1", "playerpass1", 8, "/explore.php")
    check(balances(2)["money"] == 20 * 800 and one("SELECT COUNT(*) FROM v3_lotto_draws") == "1", "eight page loads arriving after midnight: the draw is made and paid once", balances(2)["money"])
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/lottery.php")
    check("Recent draws" in body and "player1" in body, "the page shows the winner")
    for t in ("v3_lotto_tickets", "v3_lotto_draws", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, new_events = 0")


def pets(srv):
    print("Pets and races")
    for t in ("v3_pets", "v3_perk_uses"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 5000, energy = 12, maxenergy = 12 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/pet.php", {"do": "adopt", "type": "greyhound", "name": "Bolt"}, token_path="/pet.php")
    check(sum("Welcome home" in x for x in out) == 1 and balances(2)["money"] == 0 and one("SELECT COUNT(*) FROM v3_pets") == "1", "eight logins adopting at once: one pet, paid for once")
    out = many(srv, "player1", "playerpass1", 8, "/pet.php", {"do": "train"}, token_path="/pet.php")
    e = one("SELECT energy FROM users WHERE userid = 2")
    stats = one("SELECT speed + stamina FROM v3_pets WHERE userid = 2")
    check(sum("A good session" in x for x in out) == 1 and e == "7" and 21 <= int(stats) <= 23, "eight logins training at once: one session, one lot of energy", (e, stats))
    sql("UPDATE users SET money = 200 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/pet.php", {"do": "race"}, token_path="/pet.php")
    ran = sum("Entry $200" in x for x in out)
    check(ran >= 1 and one("SELECT races FROM v3_pets WHERE userid = 2") == str(ran) and balances(2)["money"] >= 0, "eight logins racing at once on one entry fee: every race run was paid for", (ran, balances(2)["money"]))
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/pet.php")
    check("Bolt" in body and "Greyhound" in body and "Champions" in body, "the page shows the pet and the champions table")
    for t in ("v3_pets", "v3_perk_uses"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, energy = 12")


def trading(srv):
    print("Travel trading, investments, profiles")
    for t in ("v3_trade_stock", "v3_trade_cargo", "v3_perk_uses", "v3_investments", "v3_profile_comments", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 1000000, location = 1, level = 1, hospital = 0, jail = 0 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/trade.php")
    good = re.search(r"name='do' value='buy' /><input type='hidden' name='good' value='(\w+)'", body).group(1)
    check(len(re.findall("class='good[ ']", body)) == 5 and "What the other cities make" in body, "the trading post lists everything made here: three staples, a lot and contraband")
    out = many(srv, "player1", "playerpass1", 8, "/trade.php", {"do": "buy", "good": good, "qty": "6"}, token_path="/trade.php")
    carried = one("SELECT COALESCE(SUM(qty), 0) FROM v3_trade_cargo WHERE userid = 2")
    check(sum("<b>Bought 6.</b>" in x for x in out) == 1 and carried == "6", "eight logins buying 6 at once with room for 11: one lot fits, so one lot is bought", carried)
    sql("UPDATE v3_trade_stock SET stock = 5")
    sql("UPDATE users SET level = 50 WHERE userid = 2")
    sql("DELETE FROM v3_trade_cargo")
    sql("DELETE FROM v3_perk_uses")
    out = many(srv, "player1", "playerpass1", 8, "/trade.php", {"do": "buy", "good": good, "qty": "5"}, token_path="/trade.php")
    check(sum("<b>Bought 5.</b>" in x for x in out) == 1 and one(f"SELECT stock FROM v3_trade_stock WHERE good = '{good}'") == "0", "eight logins buying the last 5 on the shelf at once: sold once")
    sql("UPDATE users SET location = 2, money = 0 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/trade.php", {"do": "sell", "good": good, "qty": "5"}, token_path="/trade.php")
    paid = int(one(f"SELECT paid FROM v3_trade_cargo WHERE userid = 2 AND good = '{good}'") or 0)
    check(sum("<b>Sold 5</b>" in x for x in out) == 1 and balances(2)["money"] > 0 and one("SELECT COALESCE(SUM(qty), 0) FROM v3_trade_cargo WHERE userid = 2") == "0", "eight logins selling the same 5 at once in another city: sold once", balances(2)["money"])
    # investments
    sql("UPDATE users SET money = 50000, level = 1, location = 1 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 8, "/invest.php", {"do": "open", "amount": "50000", "days": "7"}, token_path="/invest.php")
    check(sum("<b>Invested.</b>" in x for x in out) == 1 and balances(2)["money"] == 0 and one("SELECT COUNT(*) FROM v3_investments") == "1", "eight logins investing the same 50,000 at once: invested once")
    sql("UPDATE v3_investments SET matures = UNIX_TIMESTAMP() - 5")
    out = many(srv, "player1", "playerpass1", 8, "/invest.php", {"do": "close"}, token_path="/invest.php")
    check(sum("Paid out" in x for x in out) == 1 and balances(2)["money"] == 51500, "eight logins collecting a matured investment at once: paid once, with its interest", balances(2)["money"])
    # profiles
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    _, _, body = other.get("/viewuser.php?u=2")
    check("Days in the game" in body and "Nobody" in body and "No comments yet" in body, "a profile shows the rank, the age and an empty comments list")
    (_, _, body), _ = other.form("/viewuser.php?u=2", {"profile_do": "add", "text": "<img src=x onerror=alert(1)> good game"}, token_from="/viewuser.php?u=2")
    check("&lt;img src=x onerror=alert(1)&gt; good game" in body and "<img src=x onerror" not in body, "a comment is shown as plain text")
    cid = one("SELECT id FROM v3_profile_comments")
    third = Session(srv.base)
    third.login("player3", "playerpass3")
    third.form("/viewuser.php?u=2", {"profile_do": "delete", "id": cid}, token_from="/viewuser.php?u=2")
    check(one("SELECT COUNT(*) FROM v3_profile_comments") == "1", "another player cannot delete it")
    s.form("/viewuser.php?u=2", {"profile_do": "delete", "id": cid}, token_from="/viewuser.php?u=2")
    check(one("SELECT COUNT(*) FROM v3_profile_comments") == "0", "the profile's owner can")
    for t in ("v3_trade_stock", "v3_trade_cargo", "v3_perk_uses", "v3_investments", "v3_profile_comments", "events", "v3_progress", "v3_achievements", "v3_season", "v3_missions"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10, location = 1, level = 1, exp = 0, new_events = 0")


def home(srv):
    print("Dashboard")
    for t in ("events", "v3_daily", "v3_missions", "v3_bounties", "v3_investments", "v3_pets"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 30000, bankmoney = 5000, energy = 12, brave = 5, hp = 20, maxhp = 100, level = 4, gang = 0, new_events = 1 WHERE userid = 2")
    sql("INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, UNIX_TIMESTAMP(), 0, 'A test event for the feed')")
    sql("INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status) VALUES (2, 3, 7000, 0, UNIX_TIMESTAMP(), 'open')")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    _, _, body = s.get("/index.php")
    for needle, what in (("You are badly hurt", "low health"), ("There is a price on your head", "a bounty"), ("$7,000", "the bounty's size"), ("Claim your daily reward", "the unclaimed daily reward"),
                         ("You have brave to spend", "brave"), ("You have energy to train", "energy"), ("A test event for the feed", "the latest event"), ("$5,000", "the bank balance"),
                         ("Net worth", "net worth"), ("$35,000", "net worth as pocket plus bank")):
        check(needle in body, f"the dashboard shows {what}")
    check(body.index("You are badly hurt") < body.index("You have energy to train"), "the most pressing thing comes first")
    sql("UPDATE users SET hp = 100, energy = 0, brave = 0, money = 100 WHERE userid = 2")
    sql("DELETE FROM v3_bounties")
    s.form("/daily.php", {})
    _, _, body = s.get("/index.php")
    check("You are badly hurt" not in body and "price on your head" not in body and "Claim your daily reward" not in body and "You have brave" not in body and "You have energy" not in body,
          "when those things are dealt with, the dashboard stops suggesting them")
    _, _, css = s.get("/css/global.css")
    check("--acc:#D4AF37" in css and "css/global.css" in body, "the pages load the design tokens, and the accent is gold")
    for t in ("events", "v3_daily", "v3_missions", "v3_progress", "v3_achievements", "v3_season"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10, bankmoney = -1, energy = 12, brave = 5, hp = 100, level = 1, new_events = 0")


def ledger(srv):
    print("Ledger")
    sql("DELETE FROM v3_ledger")
    sql("UPDATE users SET money = 5000, bankmoney = 0, brave = 5 WHERE userid = 2")
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.form("/bank.php?action=deposit", {"deposit": "2000"}, token_from="/bank.php")
    sql("DELETE FROM v4_crime_streak")
    sql("DELETE FROM v4_crime_mastery")
    s.form("/criminal.php", {"c": "1"})
    _, _, body = s.get("/ledger.php")
    check("Your Statement" in body and "Bank</td>" in body and "&minus; $2,000" in body and "Crime: Search the sofa" in body and "+ $80" in body, "a player's statement lists a deposit and a crime's takings")
    total = int(one("SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE userid = 2 AND wallet = 'money'"))
    check(5000 + total == balances(2)["money"], "the statement adds up to the pocket", (total, balances(2)["money"]))
    _, _, body = s.get("/ledger.php?w=crystals")
    check("$2,000" not in body, "the statement can be narrowed to one account")
    _, _, body = s.get("/staff_ledger.php?u=2")
    check("criminal.php" not in body.split("class=\"page\"")[-1], "a player cannot open the staff ledger")
    staff = Session(srv.base)
    staff.login("admin", "adminpass1")
    _, _, body = staff.get("/staff_ledger.php?u=2")
    check("criminal.php" in body.split("class=\"page\"")[-1] and "bank.php" in body and "This player, last 90 days" in body, "staff can read a player's lines and totals")
    _, _, body = staff.get("/staff_ledger.php?min=1000")
    check("bank.php" in body and "criminal.php" not in body.split("class=\"page\"")[-1], "staff can filter by size")
    _, _, body = s.get("/index.php")
    q = int(re.search(r'class="foot">(\d+) queries', body).group(1))
    check(q <= 24, "the dashboard is drawn in two dozen database queries or fewer (it was 37)", q)
    for t in ("v3_ledger", "v3_progress", "v3_achievements", "v3_missions", "v3_season", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10, bankmoney = -1, brave = 5, exp = 0, level = 1, crimexp = 0, new_events = 0")


def couples(srv):
    print("Marriage and the auction house")
    for t in ("v3_proposals", "v3_spouses", "v3_joint", "v3_auctions", "inventory", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 10000, maxwill = 100, will = 100, hospital = 0, jail = 0")
    sql("UPDATE users SET maxwill = 150, will = 150, money = 0 WHERE userid = 3")
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    b = Session(srv.base)
    b.login("player2", "playerpass2")
    a.form("/marriage.php", {"do": "propose", "who": "3"})
    out = many(srv, "player2", "playerpass2", 6, "/marriage.php", {"do": "accept", "who": "2"}, token_path="/marriage.php")
    check(sum("You are married!" in x for x in out) == 1 and one("SELECT COUNT(*) FROM v3_spouses") == "2" and balances(2)["money"] == 0, "six logins accepting the same proposal at once: one marriage")
    sql("UPDATE users SET money = 5000 WHERE userid = 2")
    a.form("/marriage.php", {"do": "deposit", "amount": "5000"})
    out = many(srv, "player2", "playerpass2", 6, "/marriage.php", {"do": "draw", "amount": "5000"}, token_path="/marriage.php")
    check(sum("Taken from the joint account" in x for x in out) == 1 and balances(3)["money"] == 5000 and one("SELECT balance FROM v3_joint") == "0", "six logins emptying the joint account at once: it pays out once", balances(3)["money"])
    # the house: player1 moves in with player2 (will 150), then tries to sell it
    a.form("/marriage.php", {"do": "movein"})
    check(one("SELECT maxwill FROM users WHERE userid = 2") == "150", "the spouse with the lesser house moves in and takes on the better will bar")
    a.get("/estate.php?sellhouse")
    (_, _, body), _ = a.form("/estate.php?sellhouse", {}, token_from="/estate.php")
    check("living at your spouse" in body and balances(2)["money"] == 0 and one("SELECT maxwill FROM users WHERE userid = 2") == "150", "a guest cannot sell their spouse's house")
    b.form("/estate.php?sellhouse", {}, token_from="/estate.php")
    check(one("SELECT maxwill FROM users WHERE userid = 2") == "100" and one("SELECT maxwill FROM users WHERE userid = 3") == "100" and balances(3)["money"] == 25000,
          "when the owner sells, they are paid once and the guest is back in their own house", balances(3)["money"])
    _, _, body = a.get("/viewuser.php?u=3")
    check("Married to" in body and "player1" in body, "a profile names the spouse")
    # the auction house
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (4, 4, 1)")
    seller = Session(srv.base)
    seller.login("player3", "playerpass3")
    inv_id = one("SELECT inv_id FROM inventory WHERE inv_userid = 4")
    out = many(srv, "player3", "playerpass3", 6, "/auction.php", {"do": "list", "inv": inv_id, "qty": "1", "start": "1000", "hours": "1"}, token_path="/auction.php")
    check(sum("Your auction is open" in x for x in out) == 1 and one("SELECT COUNT(*) FROM v3_auctions") == "1" and inv(4, 4) == 0, "six logins listing the same item at once: one auction")
    aid = one("SELECT id FROM v3_auctions")
    sql("UPDATE users SET money = 3000 WHERE userid IN (2, 3)")
    sql("UPDATE users SET money = 0 WHERE userid = 4")
    out = many(srv, "player1", "playerpass1", 6, "/auction.php", {"do": "bid", "id": aid, "amount": "1000"}, token_path="/auction.php")
    check(sum("You are the highest bidder" in x for x in out) == 1 and balances(2)["money"] == 2000, "six logins making the same bid at once: one bid is taken", balances(2)["money"])
    b.form("/auction.php", {"do": "bid", "id": aid, "amount": "1500"})
    check(balances(2)["money"] == 3000 and balances(3)["money"] == 1500, "being outbid returns the first bid")
    sql("UPDATE v3_auctions SET ends = UNIX_TIMESTAMP() - 5")
    many(srv, "player1", "playerpass1", 6, "/auction.php")
    check(inv(3, 4) == 1 and balances(4)["money"] == 1425 and one("SELECT status FROM v3_auctions") == "sold", "six page loads arriving after the close: the winner gets the item and the seller is paid, once", balances(4)["money"])
    check(balances(2)["money"] + balances(3)["money"] + balances(4)["money"] == 3000 + 1500 + 1425, "no money appeared from nowhere")
    for t in ("v3_proposals", "v3_spouses", "v3_joint", "v3_auctions", "inventory", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10, maxwill = 100, will = 100, new_events = 0")



def lending(srv):
    print("The loan shark and support tickets")
    for t in ("v3_loans", "v3_tickets", "v3_ticket_posts", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 0, bankmoney = 0, hospital = 0, jail = 0, hp = 100, level = 5, signedup = signedup - 40 * 86400")      # he does not lend to anybody new in town
    out = many(srv, "player1", "playerpass1", 6, "/loanshark.php", {"do": "borrow", "amount": "5000"}, token_path="/loanshark.php")
    check(sum("He counts it out" in x for x in out) == 1 and balances(2)["money"] == 5000 and one("SELECT COUNT(*) FROM v3_loans") == "1", "six logins borrowing at once: one loan", balances(2)["money"])
    sql("UPDATE users SET money = 20000 WHERE userid = 2")
    out = many(srv, "player1", "playerpass1", 6, "/loanshark.php", {"do": "repay", "amount": "5250"}, token_path="/loanshark.php")
    check(sum("Paid $5,250" in x for x in out) == 1 and balances(2)["money"] == 14750 and one("SELECT COUNT(*) FROM v3_loans") == "0", "six logins paying it off at once: paid once", balances(2)["money"])
    # overdue: the collectors call when the debtor next loads a page
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    a.form("/loanshark.php", {"do": "borrow", "amount": "2000"})
    sql("UPDATE users SET money = 400, bankmoney = 0 WHERE userid = 2")
    sql("UPDATE v3_loans SET taken = taken - 8 * 86400, due = due - 8 * 86400")
    sql("DELETE FROM events")                    # what a player is told at level 5
    many(srv, "player1", "playerpass1", 6, "/explore.php")
    check(balances(2)["money"] == 0 and one("SELECT repaid FROM v3_loans") == "400" and one("SELECT hospital FROM users WHERE userid = 2") != "0" and one("SELECT COUNT(*) FROM events WHERE evUSER = 2") == "1",
          "six page loads by an overdue debtor: the collectors call once", one("SELECT repaid FROM v3_loans"))
    sql("DELETE FROM v3_loans")
    sql("UPDATE users SET hospital = 0, hp = 100, level = 1, signedup = signedup + 40 * 86400")
    sql("DELETE FROM events")
    # tickets
    a.form("/tickets.php", {"do": "open", "topic": "bug", "subject": "Gym <b>broken</b>", "text": "It ate my energy <img src=x onerror=alert(1)>"})
    tid = one("SELECT id FROM v3_tickets")
    _, _, body = a.get(f"/tickets.php?id={tid}")
    check(tid != "" and "<img src=x" not in body and "&lt;img" in body and "Gym &lt;b&gt;" in body, "a ticket opens and is shown as plain text")
    b = Session(srv.base)
    b.login("player2", "playerpass2")
    _, _, body = b.get(f"/tickets.php?id={tid}")
    check("It ate my energy" not in body, "another player cannot read it")
    b.form(f"/tickets.php?id={tid}", {"do": "reply", "text": "me too"}, token_from="/tickets.php")
    check(one("SELECT COUNT(*) FROM v3_ticket_posts") == "1", "nor add to it")
    _, _, body = b.get(f"/staff_tickets.php?id={tid}")
    check("It ate my energy" not in body, "nor reach it through the staff page")
    adm = Session(srv.base)
    adm.login("admin", "adminpass1")
    _, _, body = adm.get("/staff_tickets.php")
    check("Waiting on staff" in body and "Gym &lt;b&gt;" in body, "staff see it in the queue")
    adm.form(f"/staff_tickets.php?id={tid}", {"do": "reply", "text": "Fixed, thank you."}, token_from=f"/staff_tickets.php?id={tid}")
    check(one("SELECT status FROM v3_tickets") == "answered" and one("SELECT COUNT(*) FROM events WHERE evUSER = 2") == "1" and "support ticket" in one("SELECT GROUP_CONCAT(action) FROM stafflog"),
          "a staff reply marks it answered, tells the player, and is in the staff log")
    _, _, body = a.get(f"/tickets.php?id={tid}")
    check("Fixed, thank you." in body and "admin" not in body.split("Fixed, thank you.")[0].split("profile-comment")[-1], "the player sees the reply, signed Staff")
    for t in ("v3_loans", "v3_tickets", "v3_ticket_posts", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, bankmoney = 0, crystals = 10, hospital = 0, hp = 100, new_events = 0")



def lists(srv):
    print("Friends, enemies, contacts")
    for t in ("friendslist", "blacklist", "contactlist", "attacklogs"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET friend_count = 0, enemy_count = 0, donatordays = 0")
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    _, _, body = a.get("/friendslist.php")
    check("members only" not in body and "members only" not in a.get("/blacklist.php")[2], "friends and the black list are for everybody")
    b = Session(srv.base)
    b.login("player2", "playerpass2")
    # a friend has to say yes (tests/v4/up_friends.py is about that)
    out = many(srv, "player1", "playerpass1", 6, "/friendslist.php", {"do": "add", "who": "3"}, token_path="/friendslist.php")
    check(sum("<h4>Asked</h4>" in x for x in out) == 1 and one("SELECT COUNT(*) FROM v4_friend_asks") == "1" and one("SELECT COUNT(*) FROM friendslist") == "0", "six logins asking the same friend at once: asked once, and nobody is listed yet")
    out = many(srv, "player2", "playerpass2", 6, "/friendslist.php", {"do": "yes", "who": "2"}, token_path="/friendslist.php")
    check(one("SELECT COUNT(*) FROM friendslist") == "2" and one("SELECT friend_count FROM users WHERE userid = 3") == "1", "six logins saying yes at once: listed once on each side, counted once")
    sql("UPDATE users SET donatordays = 10 WHERE userid = 2")
    dress = one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 2")
    a.form("/friendslist.php", {"do": "dress", "entry": dress, "comment": "<i>pal</i>"})
    _, _, body = a.get("/friendslist.php?action=add&ID=4")
    check("value='4'" in body and "<i>pal" not in body and "pal" in body, "the profile's Add Friends link still fills in the form; comments are plain text")
    entry = dress
    # the old page removed an entry from a plain link, which any web page could trigger; now it must be a form with a token
    a.get(f"/friendslist.php?action=remove&f={entry}")
    check(one("SELECT COUNT(*) FROM friendslist") == "2", "a link cannot remove a friend")
    sql("UPDATE users SET donatordays = 10 WHERE userid = 3")
    b.form("/friendslist.php", {"do": "remove", "entry": entry})
    check(one("SELECT COUNT(*) FROM friendslist") == "2", "another player cannot remove it by the number of the entry")
    out = many(srv, "player1", "playerpass1", 6, "/friendslist.php", {"do": "remove", "entry": entry}, token_path="/friendslist.php")
    check(one("SELECT COUNT(*) FROM friendslist") == "0" and one("SELECT friend_count FROM users WHERE userid = 3") == "0", "six logins removing at once: the count comes down once", one("SELECT friend_count FROM users WHERE userid = 3"))
    a.form("/blacklist.php", {"do": "add", "who": "3"})
    a.form("/contactlist.php", {"do": "add", "who": "4"})
    _, _, body = a.get("/mailbox.php?action=compose")
    check(one("SELECT enemy_count FROM users WHERE userid = 3") == "1" and one("SELECT COUNT(*) FROM contactlist") == "1" and "player3" in body, "the black list counts, and a mail contact appears when writing a message")
    sql("INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES (3, 2, 'won', UNIX_TIMESTAMP() - 60, 4321, '')")
    _, _, body = a.get("/explore.php")
    check("Mugger of the hour" in body and "$4,321" in body and "player2" in body, "the city shows the mugger of the hour")
    for t in ("friendslist", "blacklist", "contactlist", "attacklogs"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET friend_count = 0, enemy_count = 0, donatordays = 0")



def merits(srv):
    print("Merits")
    sql("DELETE FROM v3_merits")
    sql("DELETE FROM v3_achievements")
    sql("INSERT INTO v3_achievements (userid, ach, earned) VALUES (2, 'crimes_10', 1), (2, 'gym_100', 1), (2, 'fights_1', 1)")
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    _, _, body = a.get("/merits.php")
    check("Creature of Habit" in body and "Upgrade for 1 merit" in body, "the merits page offers the upgrades")
    # 3 merits: level 1 (1) and level 2 (2) of one upgrade is all they buy, however many requests arrive together
    many(srv, "player1", "playerpass1", 8, "/merits.php", {"perk": "daily"}, token_path="/merits.php")
    a.form("/merits.php", {"perk": "loan"})
    check(one("SELECT level FROM v3_merits WHERE userid = 2 AND perk = 'daily'") == "2" and one("SELECT COALESCE(SUM(level), 0) FROM v3_merits WHERE userid = 2") == "2",
          "eight purchases at once, then another: never more merits spent than were earned", one("SELECT COALESCE(SUM(level), 0) FROM v3_merits WHERE userid = 2"))
    _, _, body = a.get("/merits.php")
    check("10% more" in body and "Needs 1 merit" in body, "the page shows what the upgrade now gives and that the merits are gone")
    sql("DELETE FROM v3_merits")
    sql("DELETE FROM v3_achievements")



def enterprise(srv):
    print("Businesses, market stalls, fame")
    tables = ("v4_firms", "v4_firm_books", "v3_stalls", "v3_stall_stock", "inventory", "events", "v3_ledger", "v3_travel")
    for t in tables:
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 150000, level = 5, hospital = 0, jail = 0, location = 1")
    out = many(srv, "player1", "playerpass1", 6, "/business.php", {"do": "open", "kind": "stand", "name": "Corner"}, token_path="/business.php?new&k=stand")
    check(sum("It is yours" in x for x in out) == 1 and balances(2)["money"] == 125000 and one("SELECT COUNT(*) FROM v4_firms") == "1", "six logins opening a company at once: one, paid for once", balances(2)["money"])
    f = lambda what: one(f"SELECT {what} FROM v4_firms WHERE owner = 2")  # noqa: E731
    sql("UPDATE v4_firms SET till = 8000")
    out = many(srv, "player1", "playerpass1", 6, "/business.php", {"do": "draw", "f": f("id"), "v": f("ver"), "n": 5000}, token_path="/business.php")
    check(sum("Out of the till" in x for x in out) == 1 and balances(2)["money"] == 130000 and f("till") == "3000", "six logins emptying the till at once: paid once", balances(2)["money"])
    sql("UPDATE v4_firms SET tended = tended - 1")
    a = Session(srv.base)
    a.login("player1", "playerpass1")
    _, _, body = a.get("/index.php")
    check("The books are in at Corner" in body, "the dashboard says when there is something to look at")
    a.get("/business.php")
    out = many(srv, "player1", "playerpass1", 6, "/business.php", {"do": "close", "sure": 1, "f": f("id"), "v": f("ver")}, token_path="/business.php")
    check(balances(2)["money"] == 130000 + 3000 + 12500 and one("SELECT COUNT(*) FROM v4_firms WHERE owner = 2") == "0", "six logins closing it at once: paid once", balances(2)["money"])
    # stalls
    sql("UPDATE users SET money = 30000")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (4, 2, 3)")
    out = many(srv, "player1", "playerpass1", 6, "/stall.php?mine", {"do": "open", "name": "Trophy <i>Cabinet</i>"}, token_path="/stall.php?mine")
    check(balances(2)["money"] == 5000 and one("SELECT name FROM v3_stalls") == "Trophy Cabinet", "six logins opening a stall at once: one pitch fee", balances(2)["money"])
    inv_id = one("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    out = many(srv, "player1", "playerpass1", 6, "/stall.php?mine", {"do": "add", "inv": inv_id, "qty": "3", "price": "2000"}, token_path="/stall.php?mine")
    check(one("SELECT qty FROM v3_stall_stock") == "3" and inv(2, 4) == 0, "six logins stocking the same three items at once: three on the stall", one("SELECT qty FROM v3_stall_stock"))
    line = one("SELECT id FROM v3_stall_stock")
    b = Session(srv.base)
    b.login("player2", "playerpass2")
    _, _, body = b.get("/stall.php")
    _, _, found = b.get("/stall.php?find=troph")
    check("Trophy Cabinet" in body and "$2,000" in found, "the market lists the stall and finds its goods by name")
    b.get(f"/stall.php?u=2&do=buy&line={line}&qty=1&price=2000")
    check(inv(3, 4) == 0, "a link cannot buy")
    # two buyers, six requests each, for a line of three at $2,000: at most three are sold, each paid for
    import threading as _t
    res = {}
    def go(name, user, pw):
        res[name] = many(srv, user, pw, 6, "/stall.php?u=2", {"do": "buy", "line": line, "qty": "2", "price": "2000"}, token_path="/stall.php?u=2")
    ts = [_t.Thread(target=go, args=("b", "player2", "playerpass2")), _t.Thread(target=go, args=("c", "player3", "playerpass3"))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    sold = inv(3, 4) + inv(4, 4)
    left = int(one("SELECT COALESCE(SUM(qty), 0) FROM v3_stall_stock"))
    check(sold == 2 and left == 1 and balances(2)["money"] == 5000 + 4000 and balances(3)["money"] + balances(4)["money"] == 60000 - 4000, "twelve purchases of two from a line of three: one sale, paid for once", (sold, left, balances(2)["money"]))
    _, _, body = a.get("/viewuser.php?u=2")
    _, _, fame = a.get("/fame.php")
    check("Runs a stall" in body and "Reputation" in body and "Your fame" in fame, "the profile shows the stall and reputation; the fame page loads")
    for t in tables:
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, crystals = 10, level = 1, new_events = 0")


# In order: a few flows use what an earlier one set up, so parts are cut from this list whole.
FLOWS = [crons, shop, markets, bank, cyberbank, sending, daily, gym, crimes,
         temple, missions, fights, bounties, town, items, crafting, gangs, api,
         dashboard, forums, equipping, season, store, crystalshop, stocks, turf, lottery,
         pets, trading, home, ledger, couples, lending, lists, merits, enterprise]


def main():
    """--part 2/4 runs the second quarter of the flows, so tests/run.py can run the quarters side by side"""
    part, parts = 0, 1
    if len(sys.argv) == 3 and sys.argv[1] == "--part":
        part, parts = (int(x) for x in sys.argv[2].split("/"))
        part -= 1
    with Server(int(os.environ.get("MCC_TEST_PORT", 8770))) as srv:
        sql("UPDATE users SET level = 1, exp = 0, maxbrave = 5, brave = 5, maxenergy = 12, energy = 12, will = 100, maxwill = 100, jail = 0, hospital = 0, hp = 100, maxhp = 100, attacking = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")      # no timed update lands in the middle of a flow
        first = Session(srv.base)                 # the first page a player loads brings the database up to date
        first.login("player1", "playerpass1")
        first.get("/index.php")
        for flow in FLOWS[part * len(FLOWS) // parts:(part + 1) * len(FLOWS) // parts]:
            flow(srv)
    sql("UPDATE cron_times SET last_run = NOW()")
    print("\nAll flows passed." if not failed else f"\n{failed} flow check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
