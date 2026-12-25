#!/usr/bin/env python3
"""Houses and money when two things happen at the same moment: the row that decides is held by a connection of our own, both sides are really waiting, then it is let go. And sums past two thousand million."""
import json
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, config, sql  # noqa: E402

ENGINE = ["php", "-d", "display_errors=1", "tests/v4/hole_money_engine.php"]
PRICES = {100: 0, 150: 12000, 220: 40000, 1000: 2700000, 4400: 120000000, 5000: 175000000}
BIG = 10 ** 12
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


class Hold:
    """a connection of our own. It holds what it has touched until go()"""

    def __init__(self, *statements):
        self.p = subprocess.Popen(ENGINE + ["hold"], cwd=ROOT, stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
        for q in statements:
            self.do(q)

    def do(self, q):
        self.p.stdin.write(q + "\n")
        self.p.stdin.flush()
        line = self.p.stdout.readline()
        assert line == "ok\n", (q, line)

    def go(self, last="COMMIT"):
        self.do(last)
        self.p.stdin.close()
        self.p.wait(20)
        self.p.stdout.close()


class Call:
    """one of the game's functions in a process of its own"""

    def __init__(self, name, *args):
        self.p = subprocess.Popen(ENGINE + ["call", name, json.dumps(args)], cwd=ROOT, stdout=subprocess.PIPE, text=True, encoding="latin-1")

    def over(self):
        return self.p.poll() is not None

    def said(self):
        out = self.p.communicate(timeout=40)[0]
        assert self.p.returncode == 0, out[-600:]
        return json.loads(out)


class Post:
    """a form sent from a browser of its own"""

    def __init__(self, s, path, post):
        self.t = threading.Thread(target=lambda: setattr(self, "body", s.get(path, post)[2]))
        self.t.start()

    def over(self):
        return not self.t.is_alive()

    def said(self):
        self.t.join(40)
        m = re.search(r"<section class='outcome.*?</section>", self.body, re.S)
        return " ".join(re.sub(r"<[^>]+>", " ", m.group(0) if m else self.body[-800:]).split())


def waiting(n, on, *who):
    """true once n connections have stood on a statement with these words in it for a while. If one of $who ends instead it never had to wait, and the sums will say what came of that"""
    db, stood, until = config()["database"], {}, time.time() + 20
    while time.time() < until and not any(w.over() for w in who):
        now = {}
        for r in sql("SHOW FULL PROCESSLIST"):
            if r[3] == db and r[4] in ("Query", "Execute") and "PROCESSLIST" not in r[7] and re.search(on, r[7]):
                now[r[0], r[7]] = stood.get((r[0], r[7]), 0) + 1
        stood = now
        if len(stood) >= n and all(times >= 5 for times in stood.values()):
            return True
        time.sleep(0.03)
    return False


def held(n, on, *who):
    """for a gate that is no use unless somebody stands at it"""
    ok = waiting(n, on, *who)
    if not ok:
        check(False, "somebody waits where the check needs them to", (on, sql("SHOW FULL PROCESSLIST")))


def reset(**homes):
    """everybody at home, unmarried, without debts; reset(p2=5000) gives player 2 a house"""
    for t in ("v4_deeds", "v4_mortgages", "v4_lodgings", "v3_spouses", "v3_joint", "v4_families", "v4_home", "v4_home_fittings", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET level = 95, money = 1000, bankmoney = 0, maxwill = 100, will = 100, jail = 0, hospital = 0, lastip = CONCAT('10.9.', userid, '.1'), lastip_login = CONCAT('10.9.', userid, '.1'), lastip_signup = CONCAT('10.9.', userid, '.1') WHERE userid IN (2, 3, 4, 5)")
    for who, will in homes.items():
        sql(f"UPDATE users SET maxwill = {will} WHERE userid = {who[1:]}")


def deed(owner, will, more=""):
    sql(f"INSERT INTO v4_deeds SET owner = {owner}, will = {will}, at = 1{more}")
    return num("SELECT MAX(id) FROM v4_deeds")


def marry(a, b, a_own="NULL"):
    sql(f"INSERT INTO v3_spouses (userid, spouse, since, own_will) VALUES ({a}, {b}, 1, {a_own}), ({b}, {a}, 1, NULL)")


def owns(uid):
    """every house somebody has, the one they call home among them"""
    home = num(f"SELECT COALESCE((SELECT own_will FROM v4_deeds WHERE tenant = {uid}), (SELECT own_will FROM v3_spouses WHERE userid = {uid}), (SELECT maxwill FROM users WHERE userid = {uid}))")
    return sorted([home] + [int(r[0]) for r in sql(f"SELECT will FROM v4_deeds WHERE owner = {uid}")])


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def worth(uid=2):
    return money(uid) + sum(PRICES[h] for h in owns(uid))


LOCK = "BEGIN", "SELECT userid FROM users WHERE userid = 2 FOR UPDATE"


def deeds():
    # two moves at once
    reset(p2=5000)
    a, b = deed(2, 150), deed(2, 220)
    h = Hold(*LOCK)
    c = [Call("deed_move", 2, a), Call("deed_move", 2, b)]
    held(2, "users.*FOR UPDATE", *c)
    h.go()
    out = [x.said() for x in c]
    check(owns(2) == [150, 220, 5000] and out == [None, None], "somebody who moves into two houses at once has the houses they had", (owns(2), out))

    # a move and a sale, with the bank's money in the house that is left
    reset(p2=5000)
    d = deed(2, 150)
    sql("INSERT INTO v4_mortgages SET userid = 2, deed = 0, borrowed = 100000000, owed = 100000000, since = UNIX_TIMESTAMP(), due = UNIX_TIMESTAMP() + 600000, at = 1")
    h, was = Hold(*LOCK), worth()
    c = [Call("deed_move", 2, d)]
    held(1, "users.*FOR UPDATE", *c)
    c.append(Call("deed_sell", 2, d))
    held(2, "users.*FOR UPDATE", *c)
    h.go()
    out = [x.said() for x in c]
    check(worth() == was and 5000 in owns(2), "a house with a mortgage on it is not sold in the middle of moving out of it", (out, money(), owns(2)))
    check(num("SELECT COUNT(*) FROM v4_mortgages AS m LEFT JOIN v4_deeds AS d ON d.id = m.deed WHERE m.state = 'on' AND m.deed > 0 AND d.id IS NULL") == 0, "and the debt is on a house that is there", sql("SELECT deed, state FROM v4_mortgages"))

    # moving in with a spouse and signing a lease
    reset(p3=4400)
    marry(2, 3)
    sql("UPDATE users SET money = 5000000 WHERE userid = 2")
    rent = PRICES[5000] * 60 // 10000
    d = deed(4, 5000, f", listed = 1, rent = {rent}, days = 7")
    h = Hold(*LOCK)
    c = [Call("marriage_move_in", 2)]
    held(1, "FOR UPDATE", *c)
    c.append(Call("deed_rent", 2, d, 0, rent, 7, False))
    held(2, "FOR UPDATE", *c)
    h.go()
    out = [x.said() for x in c]
    check(out.count(None) == 1 and num("SELECT (SELECT COUNT(*) FROM v4_deeds WHERE tenant = 2) + (SELECT COUNT(*) FROM v3_spouses WHERE userid = 2 AND own_will IS NOT NULL)") == 1 and owns(2) == [100],
          "nobody is a guest in one house and the tenant of another", (out, owns(2), sql("SELECT tenant, own_will FROM v4_deeds")))

    # a guest goes home while their host moves up
    reset(p2=1000, p3=1000)
    marry(3, 2, 100)
    d = deed(2, 5000)
    h = Hold("BEGIN", "UPDATE v3_spouses SET own_will = NULL WHERE userid = 3", "UPDATE users SET maxwill = 100 WHERE userid = 3")
    c = Call("deed_move", 2, d)
    held(1, "v3_spouses.*FOR UPDATE|UPDATE `users` SET `maxwill`", c)
    h.go()
    c.said()
    check(owns(3) == [100] and owns(2) == [1000, 5000], "a guest who has gone home does not take the new house along", (owns(3), owns(2)))

    # the bank takes a guest's own house as they move back into it
    reset(p2=5000, p3=5000)
    marry(2, 3, 1000)
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    sql("INSERT INTO v4_mortgages SET userid = 2, deed = 0, borrowed = 1000000, owed = 1000000, since = UNIX_TIMESTAMP(), due = 1, missed = 2, at = 1")
    h = Hold("BEGIN", "UPDATE v3_spouses SET own_will = NULL WHERE userid = 2", "UPDATE users SET maxwill = 1000 WHERE userid = 2")
    c = Call("mortgages_tick")
    held(1, "users.*FOR UPDATE", c)
    h.go()
    c.said()
    check(sql("SELECT state FROM v4_mortgages") == [["taken"]] and owns(2) == [100] and num("SELECT COUNT(*) FROM v3_spouses WHERE own_will IS NOT NULL") == 0 and money() > 0,
          "a house the bank has sold is gone, wherever its owner slept that night", (owns(2), money(), sql("SELECT userid, own_will FROM v3_spouses")))

    # an heir may not sell yet, and an heir is what they have just become
    reset(p2=100)
    d = deed(2, 1000)
    h = Hold(*LOCK, "UPDATE users SET level = 1 WHERE userid = 2", "INSERT INTO v4_families (userid, name, crest, founded, generation, born) VALUES (2, 'Heir', '', 1, 2, 1)")
    c = Call("deed_sell", 2, d)
    held(1, "users.*FOR UPDATE", c)
    h.go()
    out = c.said()
    check(owns(2) == [100, 1000] and money() == 1000 and "lawyer" in str(out), "a house that came with the name is not sold on the way to the lawyer", out)

    # retiring, with somebody else at home than when they set out
    reset()
    marry(2, 3)
    papers = json.dumps({"trait": "hardhead", "start": ["docks"], "place": "sea", "wish": "races", "name": "", "words": ""})
    sql(f"INSERT INTO v4_families (userid, name, crest, founded, generation, born, papers, signed) VALUES (2, 'Old', '', 1, 1, 1, '{papers}', UNIX_TIMESTAMP() - 172800)")
    h = Hold(*LOCK, "DELETE FROM v3_spouses", "INSERT INTO v3_spouses (userid, spouse, since) VALUES (2, 4, 1), (4, 2, 1)")
    c = Call("family_retire", 2, 1, "player1")
    held(1, "users.*FOR UPDATE", c)
    h.go()
    out = c.said()
    check("at home" in str(out) and num("SELECT generation FROM v4_families WHERE userid = 2") == 1 and num("SELECT COUNT(*) FROM v3_spouses") == 2, "whoever retires does so from the marriage they are in", out)


def agent(srv):
    """the estate agent's page, stopped between looking at who lives where and paying"""
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    top = num("SELECT hID FROM houses WHERE hWILL = 5000")

    # a lease signed, or a move in with their spouse, for a house of the size they have: neither is theirs to sell, nor to keep by buying a bigger one
    for path, cash, does in (("/estate.php?sellhouse", 1000, "sold"), (f"/estate.php?property={top}", 200000000, "kept by buying another")):
        for whose in ("rented house", "spouse's house"):
            reset(p2=1000, p3=1000)
            marry(2, 3)
            sql(f"UPDATE users SET money = {cash} WHERE userid = 2")
            t = token(s, "/estate.php")
            h = Hold("LOCK TABLES houses WRITE")
            p = Post(s, path, {"verf": t})
            held(1, "hPRICE.*FROM `houses`", p)
            if whose == "rented house":
                sql("INSERT INTO v4_deeds SET owner = 0, will = 1000, at = 1, listed = 1, rent = 1, days = 7, tenant = 2, own_will = 1000, began = 1, paid = 2000000000, ends = 2000000000")
            else:
                sql("UPDATE v3_spouses SET own_will = 1000 WHERE userid = 2")
            h.go("UNLOCK TABLES")
            out = p.said()
            check(money() == cash and owns(2) == [1000] and num("SELECT maxwill FROM users WHERE userid = 2") == 1000 and ("lease" in out or "spouse" in out), f"a {whose} is not {does}", (out, money(), owns(2)))

    # the mortgage came along with a move into a house of the same size
    reset(p2=1000)
    d = deed(2, 1000)
    sql(f"INSERT INTO v4_mortgages SET userid = 2, deed = {d}, borrowed = 1000000, owed = 1000000, since = UNIX_TIMESTAMP(), due = UNIX_TIMESTAMP() + 600000, at = 1")
    t = token(s, "/estate.php")
    page = Hold("LOCK TABLES houses WRITE")                   # first a stop inside the sale, or the head of the page would be the one that waits
    p = Post(s, "/estate.php?sellhouse", {"verf": t})
    held(1, "hPRICE.*FROM `houses`", p)
    h = Hold(*LOCK, "UPDATE v4_mortgages SET deed = 0 WHERE userid = 2")
    page.go("UNLOCK TABLES")
    held(1, "FOR UPDATE|UPDATE `users`", p)
    h.go()
    out = p.said()
    check(money() == 1000 and owns(2) == [1000, 1000] and "bank has the deed" in out, "the bank's house is not sold, however it came to be the one they live in", (out, money()))

    # and what is theirs is sold and bought as ever
    reset(p2=1000)
    out = Post(s, "/estate.php?sellhouse", {"verf": token(s, "/estate.php")}).said()
    check(money() == 1000 + PRICES[1000] and owns(2) == [100], "a house of their own is sold for its price", (out, money()))
    sql("UPDATE users SET money = 175000000, maxwill = 1000 WHERE userid = 2")
    out = Post(s, f"/estate.php?property={top}", {"verf": token(s, "/estate.php")}).said()
    check(money() == 0 and owns(2) == [1000, 5000], "and whoever buys a better one keeps it", (out, money(), owns(2)))


def moved(srv):
    """staff give a house another will bar and another price while somebody sells theirs: the page has read the list of houses, and then has to wait"""
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    reset()
    d = deed(2, 1000)
    t = token(s, "/deeds.php")
    page = Hold("LOCK TABLES houses WRITE")
    p = Post(s, "/deeds.php", {"verf": t, "do": "sell", "deed": str(d)})
    held(1, "FROM `houses` ORDER BY", p)
    h = Hold(*LOCK)
    page.go("UNLOCK TABLES")
    held(1, "users.*FOR UPDATE", p)
    h.do("UPDATE houses SET hWILL = 1100, hPRICE = 2600000 WHERE hWILL = 1000")
    h.do("UPDATE v4_deeds SET will = 1100 WHERE will = 1000")
    h.go()
    out = p.said()
    check(money() == 1000 + 2600000 and num("SELECT COUNT(*) FROM v4_deeds") == 0 and "2,600,000" in out, "a house that changes while it is being sold is paid for, and the page says what was paid", (out, money()))
    sql(f"UPDATE houses SET hWILL = 1000, hPRICE = {PRICES[1000]} WHERE hWILL = 1100")


def credited(srv, admin):
    """the same credit from two of the staff's windows, while something else is going on with that player"""
    reset()
    sql("DELETE FROM v4_staff_once")
    two = Session(srv.base)
    two.login("admin", "adminpass1")
    path = "/staff_users.php?action=creditsub"
    form = [{"user": "player1", "money": "777", "crystals": "0", "verf": token(s, "/staff_users.php?action=creditform")} for s in (admin, two)]
    h = Hold(*LOCK)
    p = [Post(admin, path, form[0])]
    held(1, "^SELECT .*users.*FOR UPDATE", *p)                # one after the other, or the test server may have the same worker take both
    p.append(Post(two, path, form[1]))
    stood = waiting(2, "^SELECT .*users.*FOR UPDATE", *p)
    h.go()
    [x.said() for x in p]
    check(stood and money() == 1777, "the same credit sent twice waits for the player, and is given once", (stood, money()))


def torn_down(admin):
    """staff take a house off the map while its owner is selling it"""
    reset(p2=1000)
    house = num("SELECT hID FROM houses WHERE hWILL = 1000")
    t = token(admin, f"/staff_houses.php?action=delhouse&ID={house}")
    h = Hold(*LOCK)
    p = Post(admin, f"/staff_houses.php?action=delhouse&ID={house}", {"verf": t})
    held(1, "users", p)
    h.do(f"UPDATE users SET maxwill = 100, money = money + {PRICES[1000]} WHERE userid = 2")
    h.go()
    p.said()
    check(num("SELECT COUNT(*) FROM houses WHERE hWILL = 1000") == 0 and money() == 1000 + PRICES[1000] and owns(2) == [100], "a house that is torn down as it is sold is paid for once", (money(), owns(2)))
    sql(f"INSERT INTO houses (hWILL, hPRICE, hNAME) VALUES (1000, {PRICES[1000]}, 'Lock House')")


def too_late(admin):
    """staff take a house off the map, or give it another price, while somebody signs for it"""
    rent = PRICES[1000] * 120 // 10000
    asks = {"bought to own": lambda: Call("deed_buy", 2, 1000), "bought with a mortgage": lambda: Call("mortgage_buy", 2, 1000), "rented from the city": lambda: Call("deed_rent", 2, 0, 1000, rent, 7, False),
            "bought at the agent's": lambda: Call("estate_buy", 2, num("SELECT hID FROM houses WHERE hWILL = 1000"))}
    for torn in (True, False):
        reset()
        sql("UPDATE users SET money = 50000000 WHERE userid = 2")
        house = num("SELECT hID FROM houses WHERE hWILL = 1000")
        path = f"/staff_houses.php?action=delhouse&ID={house}"
        t = token(admin, path)
        h = Hold(*LOCK)
        if torn:
            p = Post(admin, path, {"verf": t})
            held(1, "users", p)                         # it is the first in the queue
        c = [ask() for ask in asks.values()]
        held(len(c) + torn, "FOR UPDATE", *c)
        if not torn:
            sql("UPDATE houses SET hPRICE = hPRICE + 1000 WHERE hWILL = 1000")
        h.go()
        said = {what: str(x.said()) for what, x in zip(asks, c)}
        if torn:
            p.said()
        for what, out in said.items():
            check(("no such house" if torn else "price has just changed") in out, f"a house that {'is torn down' if torn else 'gets another price'} is not {what}", out)
        check(money() == 50000000 and num("SELECT COUNT(*) FROM v4_deeds") == 0 and num("SELECT COUNT(*) FROM v4_mortgages") == 0 and owns(2) == [100], "and nobody pays for it", (money(), sql("SELECT owner, will FROM v4_deeds"), owns(2)))
        sql("DELETE FROM houses WHERE hWILL = 1000")
        sql(f"INSERT INTO houses (hWILL, hPRICE, hNAME) VALUES (1000, {PRICES[1000]}, 'Lock House')")
    reset()
    sql("UPDATE users SET money = 5000000 WHERE userid = 2")
    out = [Call("deed_buy", 2, 1000).said(), money(), owns(2)]
    check(out == [None, 5000000 - PRICES[1000], [100, 1000]], "and one that is there is bought as ever", out)


def lots():
    """ten auctions and no more"""
    reset()
    sql("DELETE FROM v3_auctions")
    item = num("SELECT MIN(itmid) FROM items")
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 2, 5)")
    row = num("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    lot = f"INSERT INTO v3_auctions (seller, item, qty, start_bid, ends, status, created) VALUES (2, {item}, 1, 5, 2000000000, 'open', 1)"
    for _ in range(9):
        sql(lot)
    h = Hold(*LOCK)
    c = Call("auction_list", 2, row, 1, 5, 24)
    waiting(1, "users.*FOR UPDATE", c)
    h.do(lot)
    h.go()
    out = c.said()
    check(num("SELECT COUNT(*) FROM v3_auctions WHERE seller = 2 AND status = 'open'") == 10 and num("SELECT inv_qty FROM inventory WHERE inv_userid = 2") == 5 and "already have 10" in str(out), "the tenth auction is the last, whoever was quicker", out)
    sql("DELETE FROM v3_auctions WHERE id = (SELECT x FROM (SELECT MIN(id) AS x FROM v3_auctions) AS y)")
    check(isinstance(Call("auction_list", 2, row, 1, 5, 24).said(), int), "and there is room for one again when one is over")
    sql("DELETE FROM v3_auctions")


def rich(srv, admin):
    """a million million on the pages, sent and put away"""
    reset()
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    sql(f"UPDATE users SET money = {BIG}, bankmoney = {BIG}, cybermoney = {BIG}, crystals = {BIG} WHERE userid = 2")
    sql("UPDATE users SET money = 5000000000, crystals = 0 WHERE userid = 3")
    broken = []
    for path in ("/index.php", "/bank.php", "/cyberbank.php", "/books.php", "/sendcash.php?ID=3", "/sendcrys.php?ID=3", "/estate.php", "/stocks.php", "/invest.php", "/viewuser.php?u=2", "/api.php"):
        code, _, body = s.get(path)
        if "<b>Warning" in body or "Critical Error" in body or code >= 500 or "2,147,483,647" in body:
            broken.append((path, code))
    check(not broken, "the pages can say what somebody very rich has", broken)
    check("1,000,000,000,000" in s.get("/bank.php")[2], "and say all of it")
    s.form("/bank.php?action=deposit", {"amount": "300000000000", "deposit": "300000000000"}, token_from="/bank.php")
    put = BIG - money()
    check(put == 300000000000 and num("SELECT bankmoney FROM users WHERE userid = 2") >= BIG + put - 3000000, "a sum of that size is paid in whole, less the fee", (put, num("SELECT bankmoney FROM users WHERE userid = 2")))
    sql(f"UPDATE users SET money = {BIG} WHERE userid = 2")
    sql("DELETE FROM cashxferlogs")
    s.form("/sendcash.php?ID=3", {"money": "3000000000", "amount": "3000000000"}, token_from="/sendcash.php?ID=3")
    check(money() == BIG - 3000000000 and money(3) == 8000000000 and num("SELECT MAX(cxAMOUNT) FROM cashxferlogs") == 3000000000, "three thousand million is sent, arrives, and is written down as that", (money(), money(3), sql("SELECT cxAMOUNT FROM cashxferlogs")))
    # staff
    everybody = num("SELECT COUNT(*) FROM users")
    was = num("SELECT SUM(money) FROM users")
    admin.form("/staff_users.php?action=masscreditsub", {"money": "777", "crystals": "0"}, token_from="/staff_users.php?action=masscredit")
    check(num("SELECT SUM(money) FROM users") == was + 777 * everybody, "a payment to everybody takes nothing from the richest", (was, num("SELECT SUM(money) FROM users"), everybody))
    (_, _, page), _ = admin.form("/staff_users.php?action=edituserform", {"user": "player2"}, token_from="/staff_users.php?action=edituser")
    form = re.search(r"<form[^>]*editusersub.*?</form>", page, re.S).group(0)
    admin.get("/staff_users.php?action=editusersub", {"userid": "3", "money": "4000000000", "was_money": str(money(3)), "verf": re.search(r"name='verf' value='([^']+)'", form).group(1)})
    check(money(3) == 4000000000, "and staff can put such a purse right by hand", money(3))
    sql("UPDATE users SET crystals = 4000000000 WHERE userid = 3")
    (_, _, page), _ = admin.form("/staff_users.php?action=creditsub", {"user": "player2", "money": "1000", "crystals": "7"}, token_from="/staff_users.php?action=creditform")
    check(money(3) == 4000001000 and num("SELECT crystals FROM users WHERE userid = 3") == 4000000007, "or give them something", (money(3), re.sub(r"<[^>]+>", " ", page)[-600:]))
    # and a gang's vault
    sql("DELETE FROM gangs WHERE gangNAME = 'The Deep'")
    sql("INSERT INTO gangs (gangNAME, gangDESC, gangAMENT, gangMONEY, gangCRYSTALS, gangPRESIDENT) VALUES ('The Deep', '', '', 5000000000, 5000000000, 3)")
    gang = num("SELECT MAX(gangID) FROM gangs")
    vault = lambda: sql(f"SELECT gangMONEY, gangCRYSTALS FROM gangs WHERE gangID = {gang}")[0]
    admin.form(f"/staff_gangs.php?action=gcredit&gang={gang}", {"gang": str(gang), "money": "1000", "crystals": "7", "reason": "a check"}, token_from=f"/staff_gangs.php?action=gcredit&gang={gang}")
    check(vault() == ["5000001000", "5000000007"], "staff can put something in a full vault", vault())
    path = f"/staff_gangs.php?action=gedit_finances&gang={gang}"
    admin.form(path, {"money": "4000000000", "was_money": vault()[0], "crystals": "3000000000", "was_crystals": vault()[1], "reason": "a check"}, token_from=path)
    check(vault() == ["4000000000", "3000000000"], "and set what is in it", vault())
    sql(f"DELETE FROM gangs WHERE gangID = {gang}")


def wages():
    """the host stops PHP before a day's wages have got anywhere, and does it again and again"""
    sql("DELETE FROM v4_cron_left; DELETE FROM v4_career; DELETE FROM v3_ledger; DELETE FROM jobs WHERE jID = 90; DELETE FROM jobranks WHERE jrID = 90")
    sql("INSERT INTO jobs (jID, jNAME, jFIRST, jDESC, jOWNER) VALUES (90, 'Packing', 90, '', '')")
    sql("INSERT INTO jobranks (jrID, jrNAME, jrJOB, jrPAY, jrIQG, jrLABOURG, jrSTRG, jrIQN, jrLABOURN, jrSTRN) VALUES (90, 'Packer', 90, 100, 0, 0, 0, 0, 0, 0)")
    sql("UPDATE users SET job = 0, jobrank = 0; UPDATE users SET job = 90, jobrank = 90, money = 0, bankmoney = 1000000, donatordays = 9, daysold = 0 WHERE userid IN (2, 3, 4)")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE cron_times SET last_run = DATE(NOW()) - INTERVAL 1 DAY WHERE name = 'day-1'")
    page = ("$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_flush(); $set = get_site_settings(); const SILENT_CRONS = true; "
            "$dies = $argv[1] === 'dies'; bonus_provide(function (int $id, string $kind) use ($dies): int { $dies && $kind === 'job_pay' && posix_kill(getmypid(), 9); return 0; }); "
            "backstage(function (): void { require 'crons/cronless_crons.php'; });")
    ends = [subprocess.run(["php", "-d", "display_errors=1", "-r", page, how], cwd=ROOT, capture_output=True).returncode for how in ["dies"] * 6 + ["lives"] * 2]
    has = sql("SELECT money >= 100, bankmoney, donatordays, daysold, (SELECT COUNT(*) FROM v3_ledger AS l WHERE l.userid = users.userid AND l.note = 'wages' AND l.delta = users.money) FROM users WHERE userid IN (2, 3, 4)")
    check(ends == [-9] * 6 + [0] * 2 and num("SELECT COUNT(*) FROM v4_cron_left") == 0 and has == [["1", "1000054", "8", "1", "1"]] * 3, "a day that is cut off six times over is still paid, all of it and once", (ends, has, sql("SELECT method, message FROM logs_cron_fails")))
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE users SET job = 0, jobrank = 0, donatordays = 0; DELETE FROM jobs WHERE jID = 90; DELETE FROM jobranks WHERE jrID = 90")


with Server(int(os.environ.get("MCC_TEST_PORT", "8990"))) as SRV:
    sql("DELETE FROM houses")
    for n, (will, price) in enumerate(PRICES.items()):
        sql(f"INSERT INTO houses (hWILL, hPRICE, hNAME) VALUES ({will}, {price}, 'House {n}')")
    boss = Session(SRV.base)
    boss.login("admin", "adminpass1")
    boss.get("/index.php")
    deeds()
    agent(SRV)
    moved(SRV)
    torn_down(boss)
    too_late(boss)
    credited(SRV, boss)
    lots()
    r = subprocess.run(ENGINE, cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.strip())
    failed += r.stdout.count("FAIL  ")
    check(r.returncode == 0 and "Warning" not in r.stdout, "the sums hold", (r.stdout + r.stderr)[-400:])
    rich(SRV, boss)
    wages()
print("All house and money checks passed." if not failed else f"{failed} FAILED.")
sys.exit(1 if failed else 0)
