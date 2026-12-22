#!/usr/bin/env python3
"""Signing in, payments, scheduled jobs, the bag, the markets, jail and the staff pages for game content, through the real pages.
python3 tests/v4/eng3.py  (needs a fresh game from tools/dev/setup.php)"""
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


def said(body):
    m = re.search(r"data-outcome='(\w+)'[^>]*>(.*?)</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(2)) if m else ""


def token(sess, path):
    m = re.search(r"name='verf' value='([^']+)'", sess.get(path)[2])
    return m.group(1) if m else ""


def login(srv, user="player1", password="playerpass1"):
    s = Session(srv.base)
    s.login(user, password)
    return s


def together(jobs):
    """run these at the same moment; their results"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(f):
        gate.wait()
        out.append(f())
    ts = [threading.Thread(target=go, args=(f,)) for f in jobs]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def bag(srv, s):
    print("The bag, the shops and the markets")
    sql("DELETE FROM inventory; DELETE FROM itemmarket; DELETE FROM crystalmarket")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (2, 2, 5)")
    sql("UPDATE users SET money = 0, crystals = 0, equip_primary = 0, equip_secondary = 0, location = 1 WHERE userid IN (2, 3)")
    i = one("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    for path, post in (("itemsell.php", {"qty": "1"}), ("itemsend.php", {"user": "3", "qty": "1"}), ("equip_weapon.php", {"type": "equip_primary"}), ("imadd.php", {"QTY": "1", "price": "5", "currency": "money"})):
        s.get(f"/{path}?ID={i}", dict(post, verf="wrong"))
        s.get(f"/{path}?ID={i}")
    check(one("SELECT inv_qty FROM inventory WHERE inv_userid = 2") == "5" and one("SELECT COUNT(*) FROM itemmarket") == "0", "selling, sending, equipping and listing need the page's token")
    (_, _, body), _ = s.form(f"/itemsell.php?ID={i}", {"qty": "2"}, token_from=f"/inventory.php?ID={i}")
    check("You sold 2" in body and 'data-live="money">$1,000<' in body and one("SELECT inv_qty FROM inventory WHERE inv_userid = 2") == "3", "selling two pays for two, and the answer carries the new money in the player card", said(body))
    (_, _, body), _ = s.form(f"/itemsend.php?ID={i}", {"user": "player2", "qty": "1"}, token_from=f"/inventory.php?ID={i}")
    check("You sent 1" in body and one("SELECT inv_qty FROM inventory WHERE inv_userid = 3") == "1", "an item can be sent by name", said(body))
    (_, _, body), _ = s.form(f"/itemsend.php?ID={i}", {"user": "player1", "qty": "1"}, token_from=f"/inventory.php?ID={i}")
    check("yourself" in body, "but not to yourself")
    other = one("SELECT inv_id FROM inventory WHERE inv_userid = 3")
    (_, _, body), _ = s.form(f"/itemsell.php?ID={other}", {"qty": "1"}, token_from=f"/inventory.php?ID={i}")
    check("Invalid item" in body and one("SELECT inv_qty FROM inventory WHERE inv_userid = 3") == "1", "another player's stack cannot be sold", said(body))
    sql("UPDATE users SET money = 2000000000 WHERE userid = 2")
    (_, _, body), _ = s.form("/itembuy.php?ID=2", {"qty": "9223372036854775"}, token_from="/shops.php?shop=1")
    check(one("SELECT money FROM users WHERE userid = 2") == "2000000000", "a quantity too big for the sum is refused", said(body))
    s.form(f"/imadd.php?ID={i}", {"QTY": "2", "price": "700", "currency": "money"}, token_from=f"/inventory.php?ID={i}")
    lid = one("SELECT imID FROM itemmarket")
    b = login(srv, "player2", "playerpass2")
    sql("UPDATE users SET money = 5000 WHERE userid = 3")
    (_, _, body), _ = b.form(f"/itemmarket.php?action=gift2&ID={lid}", {"user": "player3", "QTY": "1"}, token_from=f"/itemmarket.php?action=gift1&ID={lid}")
    check(one("SELECT SUM(inv_qty) FROM inventory WHERE inv_userid = 4") == "1" and one("SELECT money FROM users WHERE userid = 3") == "4300", "a market buy can go to somebody else as a gift", said(body))
    sql("INSERT INTO itemmarket (imITEM, imADDER, imPRICE, imCURRENCY, imQTY) VALUES (1, 4, 50, 'money', 3)")
    dear = b.get("/itemmarket.php?sort=dear")[2]
    cheap = b.get("/itemmarket.php?sort=price")[2]
    check(dear.index("$700") < dear.index("$50<") and cheap.index("$50<") < cheap.index("$700"), "the market sorts by price both ways")
    check("Nothing like that" in b.get("/itemmarket.php?q=%27%20OR%201%3D1%20--%20")[2] and b.get("/itemmarket.php?sort=imID;DROP")[0] == 200, "its search and sort take nothing for SQL")
    # the seller takes the listing back while a buyer buys it
    st, bt = token(s, "/itemmarket.php"), token(b, "/itemmarket.php")
    together([lambda: s.get(f"/itemmarket.php?action=remove&ID={lid}", {"verf": st}), lambda: b.get(f"/itemmarket.php?action=buy&ID={lid}", {"QTY": "1", "verf": bt})])
    check(one("SELECT SUM(inv_qty) FROM inventory WHERE inv_itemid = 2") == "3" and one("SELECT COUNT(*) FROM itemmarket WHERE imITEM = 2") == "0", "taking a listing back while it is bought: the item ends up with one of the two", sql("SELECT * FROM inventory"))


def locked(srv, s):
    print("Jail, hospital, houses, casino")
    sql("UPDATE users SET jail = 30, jail_reason = 'Attacked by <a href=\\'viewuser.php?u=2\\'>player1</a><script>alert(1)</script>' WHERE userid = 3")
    sql("UPDATE users SET money = 50000, energy = 12, crimexp = 1000000, jail = 0, maxwill = 100 WHERE userid = 2")
    body = s.get("/jail.php")[2]
    check("<script>alert" not in body and "<a href='viewuser.php?u=2'>player1</a>" in body, "a jail reason keeps its link to a player and nothing else")
    for path in ("/jailbail.php?ID=3", "/jailbust.php?ID=3", "/estate.php?property=2", "/lucky.php?open=1", "/slotsmachine.php?tresde=500", "/roulette.php?tresde=500"):
        s.get(path)
        s.get(path, {"bet": "5", "number": "1", "verf": "wrong"})
    # the clock may refill energy and take minutes off the jail meanwhile: a bust would cost energy, and bail would empty the cell
    money, energy, will = sql("SELECT money, energy, maxwill FROM users WHERE userid = 2")[0]
    cell = one("SELECT jail FROM users WHERE userid = 3")
    check(money == "50000" and int(energy) >= 12 and will == "100" and 25 <= int(cell) <= 30, "bail, busting, houses, boxes, slots and roulette do nothing from a link or without a token", (money, energy, will, cell))
    (_, _, body), _ = s.form("/slotsmachine.php", {"bet": "251"}, token_from="/slotsmachine.php")
    check("over the max bet" in body and one("SELECT money FROM users WHERE userid = 2") == "50000", "a bet over the limit is refused")
    (_, _, body), _ = s.form("/roulette.php", {"bet": "5", "number": "37"}, token_from="/roulette.php")
    check("0 - 36" in body and one("SELECT money FROM users WHERE userid = 2") == "50000", "a number that is not on the table is refused")
    sql("UPDATE users SET jail = 0 WHERE userid = 3")


def staff(srv, s):
    print("Staff pages")
    a = login(srv, "admin", "adminpass1")
    pages = {"houses": ("addhouse", {"hNAME": "X", "hPRICE": "1", "hWILL": "900"}), "cities": ("addcity", {"cityname": "X", "citydesc": "X", "cityminlevel": "1"}),
             "shops": ("newshop", {"shopNAME": "X", "shopDESCRIPTION": "X", "shopLOCATION": "1"}), "courses": ("addcourse", {"crNAME": "X"}), "jobs": ("newjob", {"jNAME": "X"}),
             "crimes": ("newcrimegroup", {"cgNAME": "X", "cgORDER": "1"}), "items": ("newitemtype", {"itmtypename": "X"}), "battletent": ("addbot", {"userid": "2", "money": "1"})}
    tables = ("houses", "cities", "shops", "courses", "jobs", "crimegroups", "itemtypes", "challengebots")
    count = lambda: [one(f"SELECT COUNT(*) FROM {t}") for t in tables]  # noqa: E731
    was = count()
    tk = token(s, "/inventory.php")
    for page, (action, post) in pages.items():
        s.get(f"/staff_{page}.php?action={action}", dict(post, verf=tk))
        a.get(f"/staff_{page}.php?action={action}", dict(post, verf="wrong"))
    s.get("/staff_items.php?action=giveitem", {"user": "2", "item": "1", "qty": "5", "verf": tk})
    check(count() == was, "a player, or a staff form without its token, changes nothing on any of the eight pages", (was, count()))

    def send(path, post):
        return said(a.form(path, post, token_from=path)[0][2])
    # houses
    w = send("/staff_houses.php?action=addhouse", {"hNAME": "Villa", "hPRICE": "-5", "hWILL": "900"})
    check("Price must be" in w and one("SELECT COUNT(*) FROM houses WHERE hWILL = 900") == "0", "a price below zero is refused, not turned round", w)
    w = send("/staff_houses.php?action=addhouse", {"hNAME": "<img src=x>", "hPRICE": "5", "hWILL": "900"})
    check("cannot hold" in w and one("SELECT COUNT(*) FROM houses WHERE hWILL = 900") == "0", "a name with a tag in it is refused", w)
    send("/staff_houses.php?action=addhouse", {"hNAME": "Al's Villa", "hPRICE": "7000", "hWILL": "900"})
    hid = one("SELECT hID FROM houses WHERE hWILL = 900")
    check(hid is not None and "Al&#039;s Villa" in a.get("/staff_houses.php?action=edithouse")[2], "a name with an apostrophe is kept and printed safely")
    sql("UPDATE users SET maxwill = 900, will = 900, money = 0 WHERE userid = 2")
    send(f"/staff_houses.php?action=edithouse&ID={hid}", {"hNAME": "Villa", "hPRICE": "8000", "hWILL": "950"})
    check(one("SELECT maxwill FROM users WHERE userid = 2") == "950", "changing a house's will bar moves those who live there with it")
    w = send(f"/staff_houses.php?action=edithouse&ID={hid}", {"hNAME": "Villa", "hPRICE": "8000", "hWILL": "150"})
    check("same will bar" in w, "two houses cannot share a will bar", w)
    # player2 lives at player1's: a guest must not be refunded for a house they do not own
    sql("DELETE FROM v3_spouses; INSERT INTO v3_spouses VALUES (2, 3, 1, NULL), (3, 2, 1, 150)")
    sql("UPDATE users SET maxwill = 950, will = 100, money = 0 WHERE userid = 3")
    two = [a, login(srv, "admin", "adminpass1")]
    t1 = [(x, token(x, f"/staff_houses.php?action=delhouse&ID={hid}")) for x in two]
    together([lambda x=x, t=t: x.get(f"/staff_houses.php?action=delhouse&ID={hid}", {"verf": t}) for x, t in t1])
    check(sql("SELECT money, maxwill FROM users WHERE userid IN (2, 3) ORDER BY userid") == [["8000", "100"], ["0", "150"]], "deleting a house twice at once refunds its owner once, and a guest goes home without a refund",
          sql("SELECT money, maxwill FROM users WHERE userid IN (2, 3)"))
    sql("DELETE FROM v3_spouses")
    w = send("/staff_houses.php?action=delhouse&ID=1", {})
    check("cannot be deleted" in w and one("SELECT COUNT(*) FROM houses WHERE hID = 1") == "1", "the first house stays", w)
    # cities and shops
    send("/staff_cities.php?action=addcity", {"cityname": "Nowhere", "citydesc": "Dust.", "cityminlevel": "3"})
    cid = one("SELECT cityid FROM cities WHERE cityname = 'Nowhere'")
    send("/staff_shops.php?action=newshop", {"shopNAME": "Dust Shop", "shopDESCRIPTION": "Dust.", "shopLOCATION": cid})
    sid = one("SELECT shopID FROM shops WHERE shopNAME = 'Dust Shop'")
    for _ in range(2):
        send("/staff_shops.php?action=newstock", {"shop": sid, "item": "2"})
    check(one(f"SELECT COUNT(*) FROM shopitems WHERE sitemSHOP = {sid}") == "1", "a shop stocks an item once")
    sql(f"UPDATE users SET location = {cid} WHERE userid = 2; REPLACE INTO v3_travel (userid, dest, left_at, arrives) VALUES (3, {cid}, 1, 2000000000)")
    send(f"/staff_cities.php?action=delcity&ID={cid}", {})
    check(one("SELECT location FROM users WHERE userid = 2") == "1" and one("SELECT dest FROM v3_travel WHERE userid = 3") == "1" and one(f"SELECT shopLOCATION FROM shops WHERE shopID = {sid}") == "1",
          "deleting a city moves the players in it, those on the way and its shops to the first one")
    sql("DELETE FROM v3_travel")
    w = send("/staff_cities.php?action=delcity&ID=1", {})
    check("cannot be deleted" in w and one("SELECT COUNT(*) FROM cities WHERE cityid = 1") == "1", "the first city stays", w)
    # jobs
    send("/staff_jobs.php?action=newjob", {"jNAME": "Docker", "jDESC": "Lift.", "jOWNER": "Sal", "jrNAME": "Hand", "jrPAY": "20", "jrSTRG": "1", "jrLABOURG": "1", "jrIQG": "0", "jrSTRN": "0", "jrLABOURN": "0", "jrIQN": "0"})
    job, first = (sql("SELECT jID, jFIRST FROM jobs WHERE jNAME = 'Docker'") or [[0, 0]])[0]
    check(int(first) > 0 and one(f"SELECT jrJOB FROM jobranks WHERE jrID = {first}") == job, "a new job comes with its first rank")
    rank = {"jrJOB": job, "jrNAME": "Boss", "jrPAY": "50", "jrSTRG": "1", "jrLABOURG": "1", "jrIQG": "0", "jrSTRN": "5", "jrLABOURN": "5", "jrIQN": "5"}
    w = send("/staff_jobs.php?action=newjobrank", dict(rank, jrJOB="1 OR 1=1"))
    check("choose one from the list" in w, "a rank for a job that is not one is refused", w)
    send("/staff_jobs.php?action=newjobrank", rank)
    boss = one("SELECT jrID FROM jobranks WHERE jrNAME = 'Boss'")
    sql(f"UPDATE users SET job = {job}, jobrank = {boss} WHERE userid = 2")
    w = send(f"/staff_jobs.php?action=jobrankdele&ID={first}", {})
    check("first rank" in w and one(f"SELECT COUNT(*) FROM jobranks WHERE jrID = {first}") == "1", "the first rank of a job cannot be deleted from under it", w)
    send(f"/staff_jobs.php?action=jobrankdele&ID={boss}", {})
    check(one("SELECT jobrank FROM users WHERE userid = 2") == first, "deleting a rank puts its holders back on the first one")
    send(f"/staff_jobs.php?action=jobdele&ID={job}", {})
    check(sql("SELECT job, jobrank FROM users WHERE userid = 2") == [["0", "0"]] and one(f"SELECT COUNT(*) FROM jobranks WHERE jrJOB = {job}") == "0", "deleting a job lets its workers go and takes its ranks along")
    # crimes
    send("/staff_crimes.php?action=newcrimegroup", {"cgNAME": "Big jobs", "cgORDER": "9"})
    gid = one("SELECT cgID FROM crimegroups WHERE cgNAME = 'Big jobs'")
    crime = {"crimeNAME": "Rob a van", "crimeGROUP": gid, "crimeBRAVE": "3", "crimePERCFORM": "system(1)", "crimeSUCCESSMUNY": "0", "crimeSUCCESSCRYS": "0", "crimeSUCCESSITEM": "0", "crimeXP": "0",
             "crimeJAILTIME": "0", "crimeJREASON": "Robbed a van", "crimeITEXT": "a", "crimeSTEXT": "b", "crimeFTEXT": "c", "crimeJTEXT": "d"}
    w = send("/staff_crimes.php?action=newcrime", crime)
    check("formula cannot be used" in w and one("SELECT COUNT(*) FROM crimes WHERE crimeNAME = 'Rob a van'") == "0", "a crime with a formula that is not a sum is refused", w)
    send("/staff_crimes.php?action=newcrime", dict(crime, crimePERCFORM="LEVEL*2"))
    cr = one("SELECT crimeID FROM crimes WHERE crimeNAME = 'Rob a van'")
    check(cr is not None, "with a good one it is made, and it may pay nothing")
    w = send(f"/staff_crimes.php?action=delcrimegroup&ID={gid}", {"crimeGROUP2": gid})
    check("another group" in w and one(f"SELECT COUNT(*) FROM crimegroups WHERE cgID = {gid}") == "1", "a group with crimes in it is not deleted without a place for them", w)
    before = sql("SELECT cgID, cgORDER FROM crimegroups")
    a.get("/staff_crimes.php?action=reorder", {"verf": token(a, "/staff_crimes.php?action=reorder"), "submit": "1", "order1=1, cgNAME": "1", "group": "1 OR 1=1", "way": "x"})
    send("/staff_crimes.php?action=reorder", {"group": gid, "way": "up"})
    check(len(before) == int(one("SELECT COUNT(*) FROM crimegroups")) and one("SELECT cgID FROM crimegroups ORDER BY cgORDER DESC LIMIT 1") != gid or len(before) == 1, "groups move up and down, and a made-up field name does nothing", sql("SELECT * FROM crimegroups"))
    other = one(f"SELECT cgID FROM crimegroups WHERE cgID <> {gid} LIMIT 1")
    send(f"/staff_crimes.php?action=delcrimegroup&ID={gid}", {"crimeGROUP2": other})
    check(one(f"SELECT crimeGROUP FROM crimes WHERE crimeID = {cr}") == other, "its crimes move to the group chosen")
    # items
    it = {"itmname": "Tonic", "itmtype": one("SELECT itmtypeid FROM itemtypes LIMIT 1"), "itmdesc": "Fizzy.", "itmbuyprice": "10", "itmsellprice": "20", "itmbuyable": "1", "weapon": "0", "armor": "5",
          "effect1on": "1", "effect1stat": "user_level", "effect1dir": "pos", "effect1type": "figure", "effect1amount": "3", "effect2amount": "0", "effect3amount": "0"}
    w = send("/staff_items.php?action=newitem", it)
    check("free money" in w and one("SELECT COUNT(*) FROM items WHERE itmname = 'Tonic'") == "0", "an item a shop buys back for more than it asks is refused", w)
    w = send("/staff_items.php?action=newitem", dict(it, itmsellprice="5", effect1amount="-3"))
    check("Effect 1" in w, "an effect by less than nothing is refused", w)
    send("/staff_items.php?action=newitem", dict(it, itmsellprice="5"))
    tid = one("SELECT itmid FROM items WHERE itmname = 'Tonic'")
    check(tid is not None and "user_level" not in one(f"SELECT effect1 FROM items WHERE itmid = {tid}"), "an effect can only change what is on the list")
    w = send("/staff_items.php?action=giveitem", {"user": "player1", "item": tid, "qty": "4"})
    check(one(f"SELECT inv_qty FROM inventory WHERE inv_userid = 2 AND inv_itemid = {tid}") == "4", "staff can give an item by a player's name", w)
    sql(f"UPDATE users SET equip_armor = {tid} WHERE userid = 2; INSERT INTO v3_auctions (seller, item, qty, start_bid, ends, status, created) VALUES (3, {tid}, 1, 1, 2000000000, 'open', 1)")
    w = send(f"/staff_items.php?action=killitem&ID={tid}", {})
    check("auction" in w and one(f"SELECT COUNT(*) FROM items WHERE itmid = {tid}") == "1", "an item that is up for auction cannot be deleted", w)
    sql("DELETE FROM v3_auctions")
    send(f"/staff_items.php?action=killitem&ID={tid}", {})
    check(one("SELECT equip_armor FROM users WHERE userid = 2") == "0" and one(f"SELECT COUNT(*) FROM inventory WHERE inv_itemid = {tid}") == "0", "deleting an item takes it off those who wear it too")
    # courses and bots
    send("/staff_courses.php?action=addcourse", {"crNAME": "Judo", "crDESC": "Throw.", "crCOST": "10", "crENERGY": "0", "crDAYS": "2", "crSTR": "1", "crAGIL": "0", "crGUARD": "0", "crLABOUR": "0", "crIQ": "0"})
    co = one("SELECT crID FROM courses WHERE crNAME = 'Judo'")
    sql(f"UPDATE users SET course = {co}, cdays = 2 WHERE userid = 2")
    w = send(f"/staff_courses.php?action=editcourse&ID={co}%20OR%201%3D1", {"crNAME": "All"})
    check(one("SELECT COUNT(*) FROM courses WHERE crNAME = 'All'") == "0", "the course number takes nothing for SQL", w)
    send(f"/staff_courses.php?action=delcourse&ID={co}", {})
    check(sql("SELECT course, cdays FROM users WHERE userid = 2") == [["0", "0"]], "deleting a course sends its students home")
    sql("UPDATE users SET user_level = 0 WHERE userid = 4")
    w = send("/staff_battletent.php?action=addbot", {"userid": "2", "money": "10"})
    t2 = [(x, token(x, "/staff_battletent.php?action=addbot")) for x in two]
    together([lambda x=x, t=t: x.get("/staff_battletent.php?action=addbot", {"userid": "4", "money": "10", "verf": t}) for x, t in t2])
    check("NPC" in w and sql("SELECT * FROM challengebots") == [["4", "10"]], "only an NPC can be a challenge bot, and is added once", (w, sql("SELECT * FROM challengebots")))
    send("/staff_battletent.php?action=delbot", {"userid": "4"})
    sql("UPDATE users SET user_level = 1 WHERE userid = 4")
    check(int(one("SELECT COUNT(*) FROM stafflog WHERE user = 1")) > 15, "every change is in the staff log")


def scheduled():
    print("Scheduled jobs")
    code = re.search(r"'code'\]?\s*(?:=>|=)\s*'([^']*)'", open(os.path.join(ROOT, "config.php")).read())
    code = code.group(1) if code else ""
    run = lambda c, k: subprocess.run(["php", "crons/CronHandler.php", f"cron={c}", f"code={k}"], cwd=ROOT, capture_output=True, text=True).stdout  # noqa: E731
    sql("INSERT INTO courses (crNAME, crDESC, crCOST, crDAYS, crSTR) VALUES ('Boxing', 'Hit.', 1, 1, 7)")
    co = one("SELECT crID FROM courses WHERE crNAME = 'Boxing'")
    sql(f"UPDATE users SET course = {co}, cdays = 1 WHERE userid IN (2, 3); UPDATE userstats SET strength = 10 WHERE userid IN (2, 3); DELETE FROM coursesdone; DELETE FROM events")
    sql("UPDATE cron_times SET last_run = '2000-01-01 00:00:00'")
    run("day-1", "not the code")
    check(one("SELECT course FROM users WHERE userid = 2") == co, "a scheduled job does not run without the code")
    together([lambda: run("day-1", code) for _ in range(4)])
    st = [float(x[0]) for x in sql("SELECT strength FROM userstats WHERE userid IN (2, 3)")]
    check(st == [17.0, 17.0] and one("SELECT COUNT(*) FROM coursesdone") == "2" and one("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%Boxing%'") == "2",
          "the daily job started four times at once finishes each course once and tells both players", (st, sql("SELECT * FROM coursesdone"), sql("SELECT evTEXT FROM events")))


def payments():
    print("Payments")
    r = subprocess.run(["php", "tests/v4/eng3_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout, end="")
    check(r.returncode == 0, "the payment checks ran to the end", r.stdout[-300:] + r.stderr[-300:])
    sql("UPDATE users SET crystals = 0 WHERE userid = 2")
    out = together([lambda: subprocess.run(["php", "tests/v4/eng3_engine.php", "pay", re.search(r"order (\d+)", r.stdout).group(1)], cwd=ROOT, capture_output=True, text=True).stdout for _ in range(5)])
    check(sorted(out) == ["already credited"] * 4 + ["credited"] and one("SELECT COUNT(*) FROM v4_paypal WHERE txn = 'ATONCE'") == "1", "paypal: one message delivered five times at once is credited once", out)


def signing(srv):
    print("Signing up and in")
    new = {"username": "Newcomer", "password": "secretpass", "cpassword": "secretpass", "email": "new@game.test", "gender": "Male"}
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'regcap_on'")
    Session(srv.base).get("/register.php", new)
    check(one("SELECT COUNT(*) FROM users WHERE username = 'Newcomer'") == "0", "signing up needs the form's token")
    ready = []
    for _ in range(5):
        n = Session(srv.base)
        ready.append((n, token(n, "/register.php")))
    out = together([lambda n=n, t=t: n.get("/register.php", dict(new, verf=t))[2] for n, t in ready])
    check(one("SELECT COUNT(*) FROM users WHERE username = 'Newcomer'") == "1" and one("SELECT COUNT(*) FROM userstats") == one("SELECT COUNT(*) FROM users"), "the same name taken five times at once makes one player", out[0][-300:])
    n = Session(srv.base)
    check(n.login("Newcomer", "secretpass")[0], "and they can log in")
    n = Session(srv.base)
    code, _, _ = n.get("/register.php", {"username[]": "x", "verf": token(n, "/register.php")})
    check(code == 200, "a list sent for a name does not break the page")
    _, head, _ = login(srv).get("/macro2.php", {"refer": "https://evil.test/"})
    check(head.get("Location") == "index.php", "the macro check does not send a player to another site", head.get("Location"))
    # guesses: logging in to one's own account in between does not reset the count
    sql("DELETE FROM login_attempts")
    for _ in range(40):
        Session(srv.base).login("player2", "wrong")
    one_right = Session(srv.base).login("player3", "playerpass3")[0]
    right = Session(srv.base).login("player2", "playerpass2")[0]
    check(not right and not one_right, "after too many wrong passwords from one address even the right one has to wait")
    sql("DELETE FROM login_attempts")
    check(Session(srv.base).login("player2", "playerpass2")[0], "later it works again")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18820))) as srv:
        s = login(srv)
        s.get("/index.php")
        bag(srv, s)
        locked(srv, s)
        staff(srv, s)
        payments()
        scheduled()
        signing(srv)
    print("Everything passed." if not failed else f"{failed} check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
