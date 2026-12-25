#!/usr/bin/env python3
"""The staff again: what a rank with a limit may give, whose decision a punishment is, what is private, and who a deleted player leaves behind.

    python3 tests/v4/hole_staff.py          (needs a fresh game from tools/dev/setup.php)

Player numbers in here: 1 admin, 2 player1, 3 player2 (whose rank changes), 4 player3, 5 player4 (who is deleted), 6 player5 and 7 player6.
"""
import os
import re
import shutil
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, config, sql  # noqa: E402

failed = 0
CLEAN = "UPDATE users SET fedjail = 0, mailban = 0, forumban = 0, mb_reason = '', fb_reason = '', force_logout = 0; DELETE FROM fedjail; DELETE FROM v4_chat_mutes; DELETE FROM v4_staff_acts; DELETE FROM v4_staff_asks; DELETE FROM v4_staff_appeals; DELETE FROM v4_staff_claims; DELETE FROM v4_staff_once"
PLACE = "/staff_punit.php?action="


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    n = one(query)
    return 0 if n in (None, "NULL") else int(n)


def words(page):
    """what the page says in answer to a form"""
    page = page[page.find("<body"):]
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page))


def token(s, page, holds):
    """the token of the first form on a page that has this in it"""
    body = s.get(page)[2]
    for form in re.findall(r"<form\b.*?</form>", body, re.S):
        t = re.search(r"name='verf' value='([^']+)'", form)
        if t and holds in form:
            return t.group(1)
    raise RuntimeError(f"no form with {holds} on {page}: {words(body)[:300]}")


def send(s, page, holds, post, to=None):
    """load the page, then send one of its forms"""
    return s.get(to or page, dict(post, verf=token(s, page, holds)))[2]


def rank(user, name):
    sql(f"DELETE FROM users_roles WHERE userid = {user}; DELETE FROM v4_staff_people WHERE userid = {user}")
    if name:
        sql(f"INSERT INTO users_roles (userid, staff_role) SELECT {user}, id FROM staff_roles WHERE name = '{name}'")


def file_act(s, target, act, amount=0, reason="Because"):
    return send(s, f"/staff_player.php?u={target}", "name='act'", {"act": act, "amount": amount, "reason": reason})


def edit(s, user, **new):
    """the player's edit form, with some of its boxes changed"""
    page = f"/staff_users.php?action=edituserform&u={user}"
    was = {f"was_{k}": one(f"SELECT `{k}` FROM users INNER JOIN userstats USING (userid) WHERE userid = {user}") for k in new}
    return send(s, page, "was_level", {"userid": user, **was, **new}, "/staff_users.php?action=editusersub")


def pardon(s, kind, user):
    """lift one from its own page, which has no form while nobody is under it"""
    form, to = {"mail": ("unmailform", "unmailsub"), "forum": ("unforumform", "unforumsub"), "fed": ("unfedform", "unfedsub")}[kind]
    return send(s, PLACE + form, "name='user'", {"user": user}, PLACE + to) if "name='user'" in s.get(PLACE + form)[2] else ""


def accounts(admin, head):
    """what a new account starts with, and what the edit form can turn into money"""
    new = {"login_name": "", "email": "x@example.test", "userpass": "secret", "user_level": 1, "gender": "Male", "level": 1, "money": 100, "crystals": 0, "donatordays": 0, "strength": 10, "agility": 10, "guard": 10, "labour": 10, "iq": 10}

    def make(s, name, **more):
        return send(s, "/staff_users.php?action=newuser", "name='userpass'", {**new, "username": name, "login_name": name, **more}, "/staff_users.php?action=newusersub")
    for i, more in enumerate(({"money": 5000000}, {"crystals": 400}, {"donatordays": 90}, {"level": 100})):
        make(head, f"rich{i}", **more)
        check(num(f"SELECT COUNT(*) FROM users WHERE username = 'rich{i}'") == 0, f"a rank with a limit makes no account with {next(iter(more))} of its own choosing")
    out = make(head, "plain")
    check(num("SELECT money FROM users WHERE username = 'plain'") == 100, "it still makes an ordinary one", words(out)[:300])
    out = make(admin, "richer", money=5000000, crystals=7, level=9)
    check(sql("SELECT money, crystals, level FROM users WHERE username = 'richer'") == [["5000000", "7", "9"]], "an administrator sets what they like", words(out)[:300])
    sql("UPDATE users SET maxwill = 100, will = 100, level = 5 WHERE userid = 2")
    edit(head, 2, maxwill=250)
    check(num("SELECT maxwill FROM users WHERE userid = 2") == 100, "a rank with a limit gives nobody a dearer house")
    edit(head, 2, level=100)
    check(num("SELECT level FROM users WHERE userid = 2") == 5, "nor a level, with the medals that come with it")
    edit(admin, 2, maxwill=250, level=6)
    check(sql("SELECT maxwill, level FROM users WHERE userid = 2") == [["250", "6"]], "an administrator gives both")
    edit(head, 2, maxwill=150, level=5)
    check(sql("SELECT maxwill, level FROM users WHERE userid = 2") == [["150", "5"]], "and a rank with a limit still puts either down")
    sql("UPDATE users SET maxwill = 100, will = 100, level = 1 WHERE userid = 2")


def bans(admin, mod):
    """a ban or a mute from above is not made shorter from below, nor lifted afterwards"""
    for kind, col in (("mail", "mailban"), ("forum", "forumban")):
        sql(CLEAN)
        file_act(admin, 2, kind, 90, "From above")
        out = send(mod, f"{PLACE}{kind}form", "name='days'", {"user": 2, "days": 1, "reason": "Shorter"}, f"{PLACE}{kind}sub")
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 90, f"a Moderator does not shorten an administrator's {kind} ban", words(out)[:200])
        pardon(mod, kind, 2)
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 90, "nor lift it after trying")
        # one that is longer than what is left may be given, but it does not hand over the one beneath it
        sql(f"UPDATE users SET {col} = 2 WHERE userid = 2")
        file_act(mod, 2, kind, 3, "Longer")
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 3, "a longer one may still be given")
        pardon(mod, kind, 2)
        act = one(f"SELECT MAX(id) FROM v4_staff_acts WHERE kind = '{kind}'")
        mod.get("/staff_player.php?u=2", {"undo": act, "verf": token(mod, "/staff_player.php?u=2", "name='act'")})
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 3, "and taking that one back does not lift the first", sql("SELECT id, `by`, kind, amount, undone FROM v4_staff_acts"))
        pardon(admin, kind, 2)
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 0, "an administrator lifts it")
    sql(CLEAN)
    file_act(admin, 2, "mute", 1400, "From above")
    before = num("SELECT until FROM v4_chat_mutes WHERE userid = 2")
    file_act(mod, 2, "mute", 10, "Shorter")
    check(num("SELECT until FROM v4_chat_mutes WHERE userid = 2") == before, "nor does a Moderator shorten an administrator's mute")
    sql(CLEAN)
    file_act(mod, 2, "mail", 3, "Mine")
    file_act(mod, 2, "mail", 1, "Mine, shorter")
    check(num("SELECT mailban FROM users WHERE userid = 2") == 1, "their own they shorten")
    pardon(mod, "mail", 2)
    check(num("SELECT mailban FROM users WHERE userid = 2") == 0, "and lift")
    # an old one that has run out binds nobody
    sql(CLEAN + "; INSERT INTO v4_staff_acts (`by`, target, kind, amount, reason, at) VALUES (1, 2, 'mail', 2, 'Long ago', 1000)")
    file_act(mod, 2, "mail", 2, "Mine again")
    pardon(mod, "mail", 2)
    check(num("SELECT mailban FROM users WHERE userid = 2") == 0, "one from long ago that has run out stands in nobody's way")


def asked_shorter(admin, mod, senior):
    """what is asked for and approved goes by the same rule"""
    sql(CLEAN)
    file_act(mod, 2, "mail", 10, "Ten please")
    file_act(admin, 2, "mail", 90, "From above")
    ask = one("SELECT id FROM v4_staff_asks")
    send(senior, "/staff.php", f"name='ref' value='{ask}'", {"case": "ask", "ref": ask, "do": "approve"})
    check(num("SELECT mailban FROM users WHERE userid = 2") == 90, "a shorter one is not approved over it either", sql("SELECT state FROM v4_staff_asks"))


def sentence(admin, mod):
    """whoever changes a sentence has decided it"""
    sql(CLEAN + "; DELETE FROM events")
    file_act(mod, 2, "fed", 1, "A day")
    first = one("SELECT id FROM v4_staff_acts")
    send(admin, PLACE + "fedeform", "name='days'", {"user": 2, "days": 50, "reason": "Much worse"}, PLACE + "fedesub")
    check(one("SELECT fed_days FROM fedjail WHERE fed_userid = 2") == "50", "an administrator makes a sentence longer")
    check(num("SELECT COUNT(*) FROM v4_staff_acts WHERE kind = 'fed' AND `by` = 1 AND amount = 50 AND target = 2") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%decisions.php?id=%'") == 2, "it is on the record, and the player can appeal")
    pardon(mod, "fed", 2)
    check(num("SELECT fedjail FROM users WHERE userid = 2") == 1, "the Moderator who gave the first one cannot end it")
    mod.get("/staff_player.php?u=2", {"undo": first, "verf": token(mod, "/staff_player.php?u=2", "name='act'")})
    check(num("SELECT fedjail FROM users WHERE userid = 2") == 1, "nor by taking the first one back")
    pardon(admin, "fed", 2)
    check(num("SELECT fedjail FROM users WHERE userid = 2") == 0, "an administrator can")


def form_bans(admin, head):
    """the edit form goes by the rule of the page that lifts bans"""
    for kind, col, why in (("mail", "mailban", "mb_reason"), ("forum", "forumban", "fb_reason")):
        sql(CLEAN)
        file_act(admin, 2, kind, 90, "From above")
        for new in ({col: 0}, {col: 5}, {why: "Nothing much"}):
            edit(head, 2, **new)
        check(sql(f"SELECT {col}, {why} FROM users WHERE userid = 2") == [["90", "From above"]], f"the edit form does not lift, shorten or reword a {kind} ban from above", sql(f"SELECT {col}, {why} FROM users WHERE userid = 2"))
        edit(admin, 2, **{col: 0})
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM v4_staff_acts WHERE undone = 0") == 0, "an administrator lifts it there, and the record says so")
        edit(admin, 2, **{col: 40, why: "On the form"})
        edit(head, 2, **{col: 0})
        pardon(head, kind, 2)
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == 40 and one("SELECT reason FROM v4_staff_acts WHERE undone = 0") == "On the form", "one given on the form has a giver too")
    sql(CLEAN)
    file_act(head, 2, "mail", 9, "Mine")
    edit(head, 2, mailban=0)
    check(num("SELECT mailban FROM users WHERE userid = 2") == 0, "their own they lift")


def approvals(head):
    """what is approved comes out of the day of whoever approves it"""
    for kind, col, each in (("money", "money", 60000), ("crystals", "crystals", 30)):
        sql(CLEAN + "; UPDATE users SET money = 0, crystals = 0; " + "; ".join(f"INSERT INTO v4_staff_asks (`by`, target, kind, amount, reason, at) VALUES (4, 2, '{kind}', {each + i}, 'Lost {i}', {100 + i})" for i in range(2)))
        for ask in [r[0] for r in sql("SELECT id FROM v4_staff_asks ORDER BY id")]:
            out = send(head, "/staff.php", f"name='ref' value='{ask}'", {"case": "ask", "ref": ask, "do": "approve"})
            sql(f"UPDATE v4_staff_acts SET at = {int(time.time()) + 90000}")          # so that midnight makes no difference
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == each and [r[0] for r in sql("SELECT state FROM v4_staff_asks ORDER BY id")] == ["given", "waiting"], f"two requests for {kind}, together more than a day: one is approved, the other waits", (sql("SELECT * FROM v4_staff_asks"), words(out)[:200]))
        give = {"money": 50000, "crystals": 25}[kind]
        file_act(head, 2, kind, give, "And my own")
        check(num(f"SELECT {col} FROM users WHERE userid = 2") == each, "and what they give themselves is added to it")
    sql(CLEAN)


def contests(admin, gm):
    """prizes are giving too"""
    ends = time.strftime("%Y-%m-%dT%H:%M", time.localtime(time.time() + 3 * 86400))
    dear, cheap = one("SELECT itmid FROM items WHERE itmname = 'Leather Jacket'"), one("SELECT itmid FROM items WHERE itmname = 'Sandwich'")
    sql(CLEAN + "; DELETE FROM v4_contests; INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) "
        "SELECT itmtype, 'Purse', 'Heavy', 5, 2, 0, 1, 'a:4:{s:4:\"stat\";s:5:\"money\";s:3:\"dir\";s:3:\"pos\";s:8:\"inc_type\";s:6:\"figure\";s:10:\"inc_amount\";i:900000;}', 0, '', 0, '', 0, 0 FROM items LIMIT 1")
    purse = one("SELECT itmid FROM items WHERE itmname = 'Purse'")

    def make(s, **more):
        base = {"do": "make", "name": "Night run", "words": "", "stat": "crimes", "kind": "one", "starts": "", "ends": ends, "money1": 100}
        return send(s, "/staff_contests.php", "name='mark_money'", {**base, **more})
    n = lambda: num("SELECT COUNT(*) FROM v4_contests")  # noqa: E731
    for what, more in (("a mark that pays out millions", {"mark": 1, "mark_cap": 1, "mark_money": 5000000}), ("more gold than its day", {"crystals1": 11}), ("a prize for a hundred, each of them small", {"mark": 5, "mark_cap": 100, "mark_money": 300}),
                       ("things worth more than its day", {"item1": dear, "qty1": 40}), ("a thing that is money inside", {"item1": purse, "qty1": 1}), ("a prize in every band", {"kind": "band", "money1": 24000})):
        out = make(gm, **more)
        check(n() == 0, f"a Game Master sets up no contest with {what}", words(out)[:300])
    out = make(gm, money1=15000, crystals1=4, item1=cheap, qty1=10)
    check(n() == 1 and num("SELECT SUM(amount) FROM v4_staff_acts WHERE kind = 'prizes'") == 16000 and num("SELECT SUM(amount) FROM v4_staff_acts WHERE kind = 'goldprizes'") == 4, "one within the day is set up, and counted with what is in it", (words(out)[:300], sql("SELECT kind, amount FROM v4_staff_acts")))
    sql(f"UPDATE v4_staff_acts SET at = {int(time.time()) + 90000}")
    first = one("SELECT id FROM v4_contests")
    sql("UPDATE v4_contests SET status = 'cancelled'")          # so that only the day stands in the way of the next
    make(gm, name="Second run", money1=15000)
    send(gm, "/staff_contests.php", "value='again'", {"do": "again", "from": first, "hours": 0, "when": "now"})
    check(n() == 1, "a second one, or the same again, is more than the day has left")
    file_act(gm, 2, "money", 15000, "From the same day")
    check(num("SELECT COUNT(*) FROM v4_staff_acts WHERE kind = 'money'") == 0, "and so is giving money after it")
    ready = re.search(r"name='from' value='([a-z_]+)'", gm.get("/staff_contests.php")[2])
    out = send(gm, "/staff_contests.php", "value='again'", {"do": "again", "from": ready.group(1) if ready else "", "hours": 0, "when": "now"})
    check(ready is not None and n() == 2, "the ready ones are always open to them", words(out)[:300])
    sql("UPDATE v4_contests SET status = 'cancelled'")
    out = make(admin, name="Big night", money1=4000000)
    check(num("SELECT COUNT(*) FROM v4_contests WHERE name = 'Big night'") == 1 and num("SELECT COUNT(*) FROM v4_staff_acts WHERE `by` = 1") == 0, "an administrator puts up what they like", (words(out)[:600], sql("SELECT id, name, status FROM v4_contests"), sql("SELECT `by`, kind, amount FROM v4_staff_acts")))
    sql(CLEAN + "; DELETE FROM v4_contests")
    send(gm, "/staff_items.php?action=giveitem", "name='qty'", {"user": 2, "item": purse, "qty": 1})
    check(num(f"SELECT COUNT(*) FROM inventory WHERE inv_itemid = {purse}") == 0, "nor is a thing given for its price when there is money inside")
    send(admin, "/staff_items.php?action=giveitem", "name='qty'", {"user": 2, "item": purse, "qty": 1})
    check(num(f"SELECT COUNT(*) FROM inventory WHERE inv_itemid = {purse}") == 1, "an administrator still gives it")


def gangs(admin, head):
    """a gang's organised crime pays into its vault"""
    sql(CLEAN + "; DELETE FROM orgcrimes; INSERT INTO orgcrimes (ocID, ocNAME, ocUSERS, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY) VALUES (12, 'The mint', 1, 'a', 'b', 'c', 1000000, 2000000); "
        "INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangAMENT, gangPRESIDENT, gangVICEPRES, gangCAPACITY) VALUES (77, 'The Seven', '', 'S', '', 4, 4, 5)")

    def crime(s, now, crime, hours):
        return send(s, "/staff_gangs.php?action=gedit_crime&gang=77", "name='chours'", {"gang": 77, "was_crime": now[0], "was_chours": now[1], "crime": crime, "chours": hours, "reason": "Why not"})

    def state():
        return sql("SELECT gangCRIME, gangCHOURS FROM gangs WHERE gangID = 77")[0]
    out = crime(head, (0, 0), 12, 0)
    check(state() == ["0", "0"], "a rank with a limit gives a gang no crime that is ready to pay", words(out)[:300])
    crime(admin, (0, 0), 12, 20)
    check(state() == ["12", "20"], "an administrator does")
    crime(head, (12, 20), 12, 1)
    check(state() == ["12", "20"], "nor does a rank with a limit bring one nearer")
    crime(head, (12, 20), 12, 24)
    check(state() == ["12", "24"], "it may put one off")
    crime(head, (12, 24), 0, 0)
    check(state() == ["0", "0"], "or clear it away")
    at = int(time.time()) + 5 * 86400
    sql(f"INSERT INTO v4_gang_ops (gang, name, plan, state, cut, `by`, made, at, live) VALUES (77, 'The van', 'x', 'prep', 10, 4, 1, {at}, 1)")
    op = one("SELECT id FROM v4_gang_ops WHERE gang = 77")
    send(head, "/staff_gangs.php?action=gops", "name='hours'", {"what": "move", "op": op, "hours": 0})
    check(num(f"SELECT at FROM v4_gang_ops WHERE id = {op}") == at, "an operation is not brought nearer either")
    send(head, "/staff_gangs.php?action=gops", "name='hours'", {"what": "move", "op": op, "hours": 200})
    check(num(f"SELECT at FROM v4_gang_ops WHERE id = {op}") > at, "it may be put off")
    send(admin, "/staff_gangs.php?action=gops", "name='hours'", {"what": "move", "op": op, "hours": 1})
    check(num(f"SELECT at FROM v4_gang_ops WHERE id = {op}") < at, "and an administrator brings it nearer")
    sql("DELETE FROM v4_gang_ops WHERE gang = 77; DELETE FROM gangs WHERE gangID = 77")


def private(admin, mod):
    """what the player's file refuses, no other page shows"""
    sql(CLEAN + "; DELETE FROM mail; INSERT INTO mail (mail_read, mail_from, mail_to, mail_time, mail_subject, mail_text) VALUES (0, 1, 4, 10, 'Owner writes', 'Secret one'), (0, 2, 1, 11, 'To the owner', 'Secret two'), (0, 2, 4, 12, 'Between players', 'Plain words'), (0, 1, 3, 13, 'To me', 'My own letter')")
    page = mod.get("/staff_logs.php?action=maillogs")[2]
    check(not any(t in page for t in ("Secret one", "Secret two", "Owner writes", "To the owner")), "the mail log keeps a superior's letters from a Moderator")
    check("Plain words" in page and "My own letter" in page, "and shows the players', and their own")
    page = admin.get("/staff_logs.php?action=maillogs")[2]
    check("Secret one" in page and "Secret two" in page, "an administrator reads them all")
    page = send(mod, "/staff_player.php?u=2&tab=mail", "value='mail'", {"read": "mail"})
    check("Plain words" in page and "Secret two" not in page, "a player's own file keeps their letters to a superior back too")
    sql("DELETE FROM itemxferlogs; DELETE FROM cashxferlogs; INSERT INTO itemxferlogs (ixFROM, ixTO, ixITEM, ixQTY, ixTIME, ixFROMIP, ixTOIP) VALUES (1, 2, 1, 1, 5, '10.9.8.1', '10.9.8.2'); INSERT INTO cashxferlogs (cxFROM, cxTO, cxAMOUNT, cxTIME, cxFROMIP, cxTOIP) VALUES (1, 2, 5, 5, '10.9.8.1', '10.9.8.2'); "
        "DELETE FROM v4_deals; INSERT INTO v4_deals (a, b, state, made, touched, ip_a, ip_b) VALUES (1, 2, 'done', 5, 5, '10.9.8.1', '10.9.8.2')")
    for log in ("itmlogs", "cashlogs", "deals"):
        page, all_of_it = (s.get(f"/staff_logs.php?action={log}")[2] for s in (mod, admin))
        check("10.9.8.1" not in page and "10.9.8.2" in page, f"{log}: an address is shown as the player's file would show it")
        check("10.9.8.1" in all_of_it, "and an administrator sees both")
    rank(3, "Senior Moderator")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) SELECT itmid, u.userid, 1 FROM items, (SELECT 1 AS userid UNION SELECT 4) AS u WHERE itmname = 'Rare Trophy'")
    seen = [send(mod, "/staff_users.php?action=invbeg", "name='user'", {"user": u}, "/staff_users.php?action=invuser") for u in (1, 4)]
    check("Rare Trophy" not in seen[0] and "Rare Trophy" in seen[1], "nor does the inventory page open a superior's bag")
    check("Rare Trophy" in send(admin, "/staff_users.php?action=invbeg", "name='user'", {"user": 1}, "/staff_users.php?action=invuser"), "an administrator opens any")


class Holder:
    """another connection, holding a lock of the database's by name"""

    def __init__(self, name):
        c = config()
        self.p = subprocess.Popen([shutil.which("mariadb") or shutil.which("mysql"), "-h", c["hostname"], "-u", c["username"], f"-p{c['password']}", c["database"], "-N", "-B", "-n"], stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, text=True)
        self.p.stdin.write(f"SELECT GET_LOCK(CONCAT('{name}', '_', LEFT(MD5(DATABASE()), 16)), 5);\n")
        self.p.stdin.flush()
        self.has = self.p.stdout.readline().strip() == "1"

    def let_go(self):
        self.p.stdin.close()
        self.p.wait()


def one_day(gm):
    """a gift of things waits for a gift of money"""
    sql(CLEAN)
    item = one("SELECT itmid FROM items WHERE itmname = 'Sandwich'")
    has = f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 4 AND inv_itemid = {item}"
    before, verf = num(has), token(gm, "/staff_items.php?action=giveitem", "name='qty'")
    other = Holder("mcc_staff_3")
    t = threading.Thread(target=gm.get, args=("/staff_items.php?action=giveitem", {"user": 4, "item": item, "qty": 1, "verf": verf}))
    t.start()
    waits = False
    while t.is_alive() and not waits:
        waits = num("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB = DATABASE() AND ID <> CONNECTION_ID() AND INFO LIKE 'SELECT GET_LOCK(%'") > 0
        time.sleep(0.05)
    given = num(has) - before
    other.let_go()
    t.join()
    check(other.has and waits and given == 0, "while one gift is being added up, another waits its turn", (other.has, waits, given))
    check(num(has) == before + 1, "and is given after it")


def left_behind(srv, admin):
    """a deleted player leaves nobody tied to them"""
    def delete(user):
        body = send(admin, "/staff_users.php?action=deluser", "name='user'", {"user": user}, "/staff_users.php?action=deluser&step=2")
        verf = re.search(r"name='verf' value='([^']+)'", body[body.find("step=3"):]).group(1)
        return admin.get("/staff_users.php?action=deluser&step=3", {"userid": user, "yesorno": "Yes", "verf": verf})[2]
    p1, p3 = Session(srv.base), Session(srv.base)
    p1.login("player1", "playerpass1")
    p3.login("player3", "playerpass3")
    tie = "DELETE FROM v3_spouses; DELETE FROM v3_joint; DELETE FROM v3_proposals; DELETE FROM events; UPDATE users SET money = 0, maxwill = 100, will = 100, fedjail = 0, jail = 0, hospital = 0; UPDATE users SET maxwill = 250 WHERE userid = 2; "
    tie += "INSERT INTO v3_spouses (userid, spouse, since, own_will) VALUES (2, 5, 1, 150), (5, 2, 1, NULL); INSERT INTO v3_joint (a, b, balance) VALUES (2, 5, 901); INSERT INTO v3_proposals (proposer, target, at) VALUES (4, 5, 1), (5, 6, 1)"
    free = "SELECT (SELECT COUNT(*) FROM v3_spouses) + (SELECT COUNT(*) FROM v3_joint) + (SELECT COUNT(*) FROM v3_proposals)"
    sql(tie)
    out = delete(5)
    check(num("SELECT COUNT(*) FROM users WHERE userid = 5") == 0, "a married player is deleted", words(out)[:300])
    check(num(free) == 0, "their marriage, joint account and proposals go with them")
    check(sql("SELECT money, maxwill, will FROM users WHERE userid = 2") == [["901", "150", "100"]] and num("SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND delta = 901") == 901, "whoever they were married to has the joint account and their own house", sql("SELECT money, maxwill, will FROM users WHERE userid = 2"))
    check(num("SELECT money FROM users WHERE userid = 4") == 10000 and num("SELECT COUNT(*) FROM events WHERE evUSER IN (2, 4)") == 2, "a ring they had not answered is paid back, and both are told")
    # those left behind before now
    sql(tie)
    for _ in range(2):
        p1.get("/marriage.php")
        page = p3.get("/marriage.php")[2]
    check(num(free) == 0 and sql("SELECT money, maxwill FROM users WHERE userid IN (2, 4) ORDER BY userid") == [["901", "150"], ["10000", "100"]], "those left behind earlier are free the next time they look, once", (sql("SELECT * FROM v3_spouses"), sql("SELECT userid, money, maxwill FROM users WHERE userid IN (2, 4)")))
    check("value='propose'" in page, "and can ask somebody else")
    # the living keep theirs
    sql(tie.replace("5", "6"))
    p1.get("/marriage.php")
    check(num("SELECT COUNT(*) FROM v3_spouses") == 2 and num("SELECT COUNT(*) FROM v3_joint") == 1, "a marriage of two who are here is left alone")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "18302"))) as srv:
        def login(name, password):
            s = Session(srv.base)
            ok = s.login(name, password)[0]
            s.get("/index.php")               # the first page after an update brings the database up to date
            return s, ok
        (admin, ok), (p2, _), (p3, _) = login("admin", "adminpass1"), login("player2", "playerpass2"), login("player3", "playerpass3")
        check(ok, "the administrator logs in")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        send(admin, "/staff_roles.php", "Add", {}, "/staff_roles.php?action=ladder")
        rank(3, "Head of Staff")
        accounts(admin, p2)
        form_bans(admin, p2)
        rank(4, "Game Master")
        approvals(p2)
        rank(4, "")
        gangs(admin, p2)
        rank(3, "Moderator")
        bans(admin, p2)
        rank(4, "Senior Moderator")
        asked_shorter(admin, p2, p3)
        rank(4, "")
        sentence(admin, p2)
        private(admin, p2)
        rank(3, "Game Master")
        contests(admin, p2)
        one_day(p2)
        rank(3, "")
        sql(CLEAN)
        left_behind(srv, admin)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
