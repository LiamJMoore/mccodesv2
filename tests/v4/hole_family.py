#!/usr/bin/env python3
"""Retiring, houses and marriages when something else happens at the same moment: the row that decides is held by a connection of our own, the other side is really waiting, then it is let go."""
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

ENGINE = ["php", "-d", "display_errors=1", "tests/v4/hole_family_engine.php"]
PRICES = {100: 0, 1000: 2700000, 5000: 175000000}
RIFLE = 990001
VEST = 990002
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


class Hold:
    """a connection of our own. It holds what it has touched until go()"""

    def __init__(self, *statements):
        self.p = subprocess.Popen(ENGINE + ["hold"], cwd=ROOT, stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
        for q in statements:
            self.do(q)

    def do(self, *statements):
        for q in statements:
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
    """a function of the game in a process of its own"""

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


def held(on, *who, n=1):
    """wait until n connections have stood on a statement with these words in it for a while. The checks are no use unless somebody does"""
    db, stood, until = config()["database"], {}, time.time() + 20
    while time.time() < until and not any(w.over() for w in who):
        now = {}
        for r in sql("SHOW FULL PROCESSLIST"):
            if r[3] == db and r[4] in ("Query", "Execute") and "PROCESSLIST" not in r[7] and re.search(on, r[7]):
                now[r[0], r[7]] = stood.get((r[0], r[7]), 0) + 1
        stood = now
        if len(stood) >= n and all(times >= 5 for times in stood.values()):
            return
        time.sleep(0.03)
    check(False, "somebody waits where the check needs them to", (on, sql("SHOW FULL PROCESSLIST")))


def reset(level=85, **more):
    """player 2 the first of their family, with nobody and nothing about them"""
    for t in ("v4_families", "v4_family_traits", "v3_loans", "v3_spouses", "v3_joint", "v4_deeds", "v4_mortgages", "v4_arms", "v3_bounties", "v4_fights", "attacklogs", "events", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM inventory WHERE inv_userid IN (2, 3, 4, 5)")
    sql("UPDATE users SET level = 85, signedup = UNIX_TIMESTAMP() - 8640000, money = 1000, bankmoney = 0, maxwill = 100, will = 100, energy = 12, maxenergy = 180, hp = 100, maxhp = 100, jail = 0, hospital = 0, gang = 0, equip_primary = 0, equip_secondary = 0, equip_armor = 0 WHERE userid IN (2, 3, 4, 5)")
    sql("INSERT INTO v4_families (userid, name, crest, founded, generation, born) VALUES (2, 'Old', '', 1, 1, 1)")
    for column, value in {"level": level, **more}.items():
        sql(f"UPDATE users SET {column} = {value} WHERE userid = 2")


LOCK = "BEGIN", "SELECT userid FROM users WHERE userid = 2 FOR UPDATE"
HEIR = "UPDATE users SET level = 1 WHERE userid = 2", "UPDATE v4_families SET generation = 2 WHERE userid = 2"


def as_heir(*call):
    """what comes of it when the retirement is carried out while this waits for the player's row"""
    h = Hold(*LOCK)
    c = Call(*call)
    held("FOR UPDATE|UPDATE `users`", c)
    h.do(*HEIR)
    h.go()
    return c.said()


def bag(item):
    sql(f"INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, 2, 1)")
    return num(f"SELECT inv_id FROM inventory WHERE inv_userid = 2 AND inv_itemid = {item}")


def heirs():
    """what the family keeps under lock for an heir stays there"""
    for item, slot, what in ((RIFLE, "equip_primary", "weapon"), (VEST, "equip_armor", "coat")):
        reset()
        row = bag(item)
        out = as_heir("item_equip", 2, row, slot)
        check(num(f"SELECT {slot} FROM users WHERE userid = 2") == 0 and num(f"SELECT inv_qty FROM inventory WHERE inv_id = {row}") == 1 and "The family lets you have it" in str(out), f"an heir does not wear the best {what} because it was asked for a moment too soon", out)
        reset()
        row = bag(item)
        out = Call("item_equip", 2, row, slot).said()
        check(num(f"SELECT {slot} FROM users WHERE userid = 2") == item and "equipped successfully" in str(out), f"and somebody of that level puts the {what} on as ever", out)

    # the loan shark goes by the level he sees, and lends nothing that the papers did not know of
    reset()
    out = as_heir("loan_take", 2, 400000, 85)
    check(num("SELECT COUNT(*) FROM v3_loans") == 0 and num("SELECT money FROM users WHERE userid = 2") == 1000 and "He will lend you" in str(out), "an heir is not lent what the old one could have had", out)
    reset()
    out = Call("loan_take", 2, 400000, 85).said()
    check(out is None and num("SELECT money FROM users WHERE userid = 2") == 401000 and num("SELECT principal FROM v3_loans WHERE userid = 2") == 400000, "and the old one is lent it", out)
    reset(level=80)
    papers = json.dumps({"trait": "hardhead", "start": ["docks"], "place": "sea", "wish": "races", "name": "", "words": ""})
    sql(f"UPDATE v4_families SET papers = '{papers}', signed = UNIX_TIMESTAMP() - 172800 WHERE userid = 2")
    h = Hold(*LOCK)
    old = Call("family_retire", 2, 1, "player1")
    held("users.*FOR UPDATE", old)
    loan = Call("loan_take", 2, 400000, 80)
    held("UPDATE", old, loan, n=2)
    h.go()
    out = [old.said(), loan.said()]
    check(out[0] is None and num("SELECT generation FROM v4_families WHERE userid = 2") == 2 and num("SELECT COUNT(*) FROM v3_loans") == 0, "nobody retires from a debt they are signing for", out)


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


def agent(srv):
    """the estate agent's page, stopped after its first look round"""
    s = Session(srv.base)
    s.login("player1", "playerpass1")

    def sent(path, *meanwhile):
        t = token(s, "/estate.php")
        page = Hold("LOCK TABLES houses WRITE")               # first a stop inside the sale, or the head of the page would be the one that waits
        p = Post(s, path, {"verf": t})
        held("hPRICE.*FROM `houses`", p)
        h = Hold(*LOCK, *meanwhile)
        page.go("UNLOCK TABLES")
        held("FOR UPDATE|UPDATE `users`", p)
        h.go()
        return p.said()

    reset(maxwill=5000)
    out = sent("/estate.php?sellhouse", *HEIR)
    check(num("SELECT maxwill FROM users WHERE userid = 2") == 5000 and num("SELECT money FROM users WHERE userid = 2") == 1000 and "lawyer" in out, "an heir does not sell the family home at the door of the lawyer's office", out)

    # the owner buys while their guest is on the way home
    reset(maxwill=1000, money=PRICES[5000])
    sql("INSERT INTO v3_spouses (userid, spouse, since, own_will) VALUES (2, 3, 1, NULL), (3, 2, 1, 100)")
    sql("UPDATE users SET maxwill = 1000 WHERE userid = 3")
    t = token(s, "/estate.php")
    h = Hold("BEGIN", "UPDATE v3_spouses SET own_will = NULL WHERE userid = 3", "UPDATE users SET maxwill = 100 WHERE userid = 3")
    p = Post(s, f"/estate.php?property={num('SELECT hID FROM houses WHERE hWILL = 5000')}", {"verf": t})
    held("v3_spouses.*FOR UPDATE|UPDATE `users` SET `maxwill`", p)
    h.go()
    out = p.said()
    check(sql("SELECT userid, maxwill FROM users WHERE userid IN (2, 3) ORDER BY userid") == [["2", "5000"], ["3", "100"]] and num("SELECT money FROM users WHERE userid = 2") == 0, "a guest who has left does not get the house that is bought that minute", (out, sql("SELECT userid, maxwill FROM users WHERE userid IN (2, 3)")))


def parted():
    """somebody moves in while the other one files for divorce: whichever comes first, the house stays with whoever owns it"""
    reset(money=100000)
    sql("INSERT INTO v3_spouses (userid, spouse, since) VALUES (2, 3, 1), (3, 2, 1)")
    sql("UPDATE users SET maxwill = 5000 WHERE userid = 3")
    h = Hold("BEGIN", "SELECT userid FROM v3_spouses WHERE userid = 3 FOR UPDATE")
    c = [Call("marriage_divorce", 2)]
    held("v3_spouses.*FOR UPDATE", *c)
    c.append(Call("marriage_move_in", 2))
    held("FOR UPDATE", *c, n=2)
    h.go()
    out = [x.said() for x in c]
    check(num("SELECT COUNT(*) FROM v3_spouses") == 0 and sql("SELECT maxwill FROM users WHERE userid IN (2, 3) ORDER BY userid") == [["100"], ["5000"]], "nobody takes the other's house along out of a marriage", (out, sql("SELECT userid, maxwill FROM users WHERE userid IN (2, 3)")))
    reset(money=100000, maxwill=5000)
    sql("INSERT INTO v3_spouses (userid, spouse, since, own_will) VALUES (2, 3, 1, 1000), (3, 2, 1, NULL)")
    sql("UPDATE users SET maxwill = 5000 WHERE userid = 3")
    out = Call("marriage_divorce", 2).said()
    check(out is None and sql("SELECT maxwill, money FROM users WHERE userid IN (2, 3) ORDER BY userid") == [["1000", "95000"], ["5000", "1000"]] and num("SELECT COUNT(*) FROM v3_spouses") == 0, "and a guest who files goes home", (out, sql("SELECT userid, maxwill, money FROM users WHERE userid IN (2, 3)")))
    # they are locked in the order everybody else locks them: nobody waits for a player with a marriage in hand
    reset()
    sql("INSERT INTO v3_spouses (userid, spouse, since) VALUES (2, 3, 1), (3, 2, 1)")
    sql("UPDATE users SET maxwill = 5000 WHERE userid = 3")
    h = Hold("BEGIN", "SELECT userid FROM users WHERE userid = 3 FOR UPDATE")
    c = Call("marriage_move_in", 2)
    held("users.*FOR UPDATE", c)
    free = sql("SELECT userid FROM v3_spouses WHERE userid IN (2, 3) ORDER BY userid FOR UPDATE SKIP LOCKED")
    h.go()
    out = c.said()
    check(free == [["2"], ["3"]] and out is None and num("SELECT maxwill FROM users WHERE userid = 2") == 5000 and num("SELECT own_will FROM v3_spouses WHERE userid = 2") == 100, "whoever moves in waits for both of them before the marriage is touched", (free, out))


def bounty():
    """it is too late to pay when the hunter has won"""
    for won in (True, False):
        reset(money=5000000)
        sql("INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status, ends) VALUES (2, 3, 1000000, 0, UNIX_TIMESTAMP(), 'open', UNIX_TIMESTAMP() + 600000)")
        sql("INSERT INTO v4_fights (attacker, defender, state, a_hp, a_max, d_hp, d_max, tell, kit, log, started, acted) VALUES (4, 2, 'on', 100, 100, 1, 100, 'x', '[]', '[]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
        h = Hold(*LOCK)
        c = Call("bounty_buy_off", 2, num("SELECT MAX(id) FROM v3_bounties"))
        held("users.*FOR UPDATE", c)
        if won:
            h.do("UPDATE v4_fights SET state = 'won', acted = UNIX_TIMESTAMP()")
        h.go()
        out = c.said()
        state = sql("SELECT status FROM v3_bounties")[0][0]
        paid = 5000000 - num("SELECT money FROM users WHERE userid = 2")
        check(state == "open" and paid == 0 and "standing over you" in str(out) if won else state == "bought" and paid > 0 and out is None,
              "a price is not paid off over the head of the hunter who has just won" if won else "before that, it can be", (state, paid, out))


def broken():
    """a gang is broken by a win that did not expect to: nobody loses what came into its armoury that minute"""
    reset()
    for t in ("gangs", "gangwars", "v4_wars", "v4_gang_stock"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangAMENT, gangRESPECT, gangCAPACITY, gangPRESIDENT) VALUES (901, 'Ones', '', '', 100, 5, 2), (902, 'Twos', '', '', 4, 5, 3)")
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (70, 901, 902, UNIX_TIMESTAMP())")
    sql("UPDATE users SET gang = IF(userid = 2, 901, 902) WHERE userid IN (2, 3, 4)")
    h = Hold("BEGIN", "SELECT gangID FROM gangs WHERE gangID = 902 FOR UPDATE")
    c = Call("family_test_win", 2, 3, "hospitalise")
    held("gangs.*FOR UPDATE", c)
    h.do("UPDATE gangs SET gangRESPECT = 1 WHERE gangID = 902", f"INSERT INTO v4_gang_stock (gang, item, giver, qty) VALUES (902, {VEST}, 4, 3)")
    h.go()
    out = c.said()
    check(out is True and num("SELECT COUNT(*) FROM gangs WHERE gangID = 902") == 0 and num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 4 AND inv_itemid = {VEST}") == 3, "whoever stocked the armoury has it back when the gang is broken",
          (out, sql("SELECT gangID, gangRESPECT FROM gangs"), sql("SELECT * FROM v4_gang_stock"), sql("SELECT inv_itemid, inv_qty FROM inventory WHERE inv_userid = 4")))


with Server(int(os.environ.get("MCC_TEST_PORT", "8990"))) as SRV:
    sql("DELETE FROM houses")
    for n, (will, price) in enumerate(PRICES.items()):
        sql(f"INSERT INTO houses (hWILL, hPRICE, hNAME) VALUES ({will}, {price}, 'House {n}')")
    sql(f"DELETE FROM items WHERE itmid IN ({RIFLE}, {VEST})")
    kind = num("SELECT MIN(itmtypeid) FROM itemtypes")
    for item, column in ((RIFLE, "weapon"), (VEST, "armor")):
        sql(f"INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1, effect2, effect3, {column}) VALUES ({item}, {kind}, 'Family {column}', '', 1, 1, 0, '', '', '', 478)")
    heirs()
    agent(SRV)
    parted()
    bounty()
    broken()
print("All family checks passed." if not failed else f"{failed} FAILED.")
sys.exit(1 if failed else 0)
