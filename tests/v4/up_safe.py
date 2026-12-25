#!/usr/bin/env python3
"""Being left alone, proof that is kept, and deals nobody can be cheated in.

    python3 tests/v4/up_safe.py          (needs a fresh game from tools/dev/setup.php)

Player numbers in here: 1 admin, 2 player1 (does the blocking, and one side of every deal), 3 player2 (the other), 4 player3, who joins
the staff for the middle part.
"""
import json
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def php(code):
    """run a line of the game's own code for player1, and give back what it prints"""
    r = subprocess.run(["php", "-r", "$MCC_BOOT = 'public'; $_SERVER['SCRIPT_NAME'] = '/x.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; require 'engine/boot.php'; $userid = 2; ob_end_flush(); " + code], cwd=ROOT, capture_output=True, text=True, encoding="latin-1")
    return (r.stdout + r.stderr).strip()


def words(page):
    page = page[page.find("<body"):]
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page))


def token(s, page, holds):
    body = s.get(page)[2]
    for form in re.findall(r"<form\b.*?</form>", body, re.S):
        t = re.search(r"name='(?:verf|tk)' value='([^']+)'", form)
        if t and holds in form:
            return t.group(1)
    raise RuntimeError(f"no form with {holds} on {page}: {words(body)[:300]}")


def send(s, page, holds, post, to=None):
    t = token(s, page, holds)
    return s.get(to or page, dict(post, verf=t, tk=t))[2]


def together(*jobs):
    gate, out = threading.Barrier(len(jobs)), [None] * len(jobs)

    def go(i, job):
        gate.wait()
        out[i] = job()
    threads = [threading.Thread(target=go, args=(i, j)) for i, j in enumerate(jobs)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def purse(who, money=100000, crystals=50):
    sql(f"UPDATE users SET money = {money}, crystals = {crystals} WHERE userid = {who}")


def give(who, item, qty):
    sql(f"DELETE FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}; INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES ({item}, {who}, {qty})")


def bag(who, item):
    return num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = {who} AND inv_itemid = {item}")


def cash(who, what="money"):
    return num(f"SELECT {what} FROM users WHERE userid = {who}")


# ---- the black list

def blocking(p1, p2):
    sql("UPDATE users SET donatordays = 0")
    page = p1.get("/viewuser.php?u=3")[2]
    check(">Block</button>" in page and "Add as an enemy" not in page and "<dt>Enemies" not in page, "every profile has a Block button for somebody who has paid nothing, and says nothing of how many have blocked them")
    # something on its way first: a proposal with a ring
    ring = int(php("echo MCC_RING_PRICE;"))
    purse(3)
    sql("INSERT INTO v3_proposals (proposer, target, at) VALUES (3, 2, 1); INSERT INTO v4_deals (a, b, made, touched) VALUES (3, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
    body = send(p1, "/viewuser.php?u=3", "name='block'", {"block": 1})
    check(num("SELECT COUNT(*) FROM blacklist WHERE bl_ADDER = 2 AND bl_ADDED = 3") == 1 and ">Unblock</button>" in body and "On your black list" in body, "one press blocks them, free")
    check(num("SELECT COUNT(*) FROM v4_deals WHERE state = 'open'") == 0 and num("SELECT COUNT(*) FROM v3_proposals") == 0 and cash(3) == 100000 + ring, "calls off the deal they had open, and sends their proposal back with the price of its ring")
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 0, "nobody tells them")
    p1.get("/viewuser.php?u=3", {"block": 0, "tk": "nonsense"})
    check(num("SELECT COUNT(*) FROM blacklist WHERE bl_ADDER = 2") == 1, "a form without the login's token changes nothing")
    listed = p1.get("/blacklist.php")
    check(listed[0] == 200 and "player2" in listed[2] and "Most hated" not in listed[2] and "Write a note" not in listed[2], "the list opens for somebody who is no member, without a table of the most hated")
    # everything player2 can aim at player1
    knife = num("SELECT itmid FROM items WHERE weapon > 0 AND itmbuyprice > 0 ORDER BY itmid LIMIT 1")
    give(3, knife, 5)
    purse(2)
    purse(3)
    said = send(p2, "/sendcash.php?ID=2", "name='money'", {"money": 500})
    check(cash(3) == 100000 and cash(2) == 100000 and "not taking this" in words(said), "cash does not go, and does not leave the sender's pocket", words(said)[:300])
    row = one(f"SELECT inv_id FROM inventory WHERE inv_userid = 3 AND inv_itemid = {knife}")
    out = php(f"$GLOBALS['userid'] = 3; $ir = $db->row('SELECT * FROM users WHERE userid = 3'); echo item_send_some(3, {row}, $db->row('SELECT * FROM users WHERE userid = 2'), 2);")
    check(bag(3, knife) == 5 and bag(2, knife) == 0 and "not taking this" in out, "nor does a thing from the bag", out)
    sql(f"DELETE FROM v4_arms; INSERT INTO v4_arms (id, item, owner, place, maker, quality, cond, born) VALUES (60, {knife}, 3, 'bag', 'none', 50, 90, 1); INSERT INTO itemmarket (imID, imITEM, imADDER, imQTY, imPRICE, imCURRENCY) VALUES (600, {knife}, 4, 1, 10, 'money')")
    for name, call in {"a proposal": "marriage_propose(3, 2)", "a thing with papers": "arms_give(3, 60, '2')", "a present from the market": "market_buy(3, 600, 1, '2')", "a challenge at dice": "backroom_duel_offer(3, 20, 100, 2)",  "money from the bank": "(function () use ($db, &$why) { send_wallet(3, $db->row('SELECT * FROM users WHERE userid = 2'), 'crystals', 5, 'x', $why); return $why; })()"}.items():
        out = php(f"$ir = $GLOBALS['ir'] = $db->row('SELECT * FROM users WHERE userid = 3'); $GLOBALS['userid'] = 3; $why = null; echo {call};")
        check("not taking this" in out, f"nor {name}", out)
    check(cash(3, "crystals") == 50 and cash(3) == 100000 and one("SELECT owner FROM v4_arms WHERE id = 60") == "3" and num("SELECT COUNT(*) FROM itemmarket WHERE imID = 600") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2") == 0, "nothing moved, and nobody was rung")
    # the one rule, wherever a player can aim something at another
    for file, calls in {"Sending": 1, "Bag": 1, "Arms": 1, "Market": 1, "Marriage": 1, "Motors": 1, "Backroom": 1, "Island": 1, "SecretsGrand": 1, "Under": 1, "TrackYard": 1, "YardTogether": 1, "Deals": 1}.items():
        check(open(os.path.join(ROOT, f"engine/mods/{file}.php"), encoding="latin-1").read().count("talk_blocks(") >= calls, f"engine/mods/{file}.php asks the rule")
    check("talk_blocks" not in "".join(open(os.path.join(ROOT, f), encoding="latin-1").read() for f in ("attack.php", "engine/mods/Fight.php", "engine/mods/Bounties.php")), "a fight and a bounty never do: the list is no shield")
    # forum: folded, not gone
    forum = 900
    sql("INSERT INTO forum_forums (ff_id, ff_name, ff_desc, ff_lp_poster_name) VALUES (900, 'Hats', '', '')")
    sql(f"INSERT INTO forum_topics (ft_id, ft_forum_id, ft_name, ft_desc, ft_posts, ft_owner_id, ft_owner_name, ft_start_time, ft_last_id, ft_last_name, ft_last_time, ft_pinned, ft_locked) VALUES (900, {forum}, 'Hats', '', 1, 3, 'player2', 1, 3, 'player2', 1, 0, 0)")
    sql(f"INSERT INTO forum_posts (fp_id, fp_topic_id, fp_forum_id, fp_poster_id, fp_poster_name, fp_time, fp_subject, fp_text, fp_editor_name) VALUES (900, 900, {forum}, 3, 'player2', 1, 'Hats', 'My hat is best', '')")
    mine, theirs = p1.get("/forums.php?viewtopic=900")[2], p2.get("/forums.php?viewtopic=900")[2]
    check("fm-hid" in mine and "My hat is best" in mine and "fm-hid" not in theirs, "their posts are folded for whoever blocked them, and for nobody else", words(mine)[:200])
    # two presses at once, a full list, and letting go
    t = token(p1, "/viewuser.php?u=4", "name='block'")
    together(*[lambda: p1.get("/viewuser.php?u=4", {"block": 1, "tk": t}) for _ in range(5)])
    check(num("SELECT COUNT(*) FROM blacklist WHERE bl_ADDER = 2 AND bl_ADDED = 4") == 1 and num("SELECT enemy_count FROM users WHERE userid = 4") == 1, "five presses at once are one name on the list")
    send(p1, "/viewuser.php?u=4", "name='block'", {"block": 0})
    sql("DELETE FROM blacklist; INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) SELECT 2, 5000 + seq, '' FROM seq_1_to_200")
    out = php("echo contact_add('enemies', 2, 3), '|'; $db->exec('UPDATE users SET donatordays = 5 WHERE userid = 2'); echo contact_add('enemies', 2, 3) ?? 'added';")
    check(out == "This list is full (200).|added", "200 names for anybody, more for a member", out)
    sql("DELETE FROM blacklist; UPDATE users SET donatordays = 0, enemy_count = 0")
    said = send(p2, "/sendcash.php?ID=2", "name='money'", {"money": 500})
    check(cash(3) == 99500 and cash(2) == 100500, "once they are off the list the money goes again", words(said)[:200])


# ---- proof

def proof(admin, p1, p2, p3):
    sql("DELETE FROM preports; DELETE FROM events; DELETE FROM v4_chat; UPDATE users SET donatordays = 0")
    sql("INSERT INTO v4_chat (id, room, userid, at, text) VALUES " + ",".join(f"({i}, '{'city' if i != 104 else 'other'}', {3 if i in (103, 106) else 2}, UNIX_TIMESTAMP() - {200 - i}, 'line {i}{' you rat' if i == 106 else ''}')" for i in range(100, 113)))
    sql("UPDATE v4_chat SET gone = 1 WHERE id = 105")
    out = json.loads(php("echo proof_around(106, 'city');"))
    check([l[2] for l in out] == ["line 100", "line 101", "line 102", "line 103", "line 106 you rat", "line 107", "line 108", "line 109"] and [l[3] for l in out] == [0, 0, 0, 0, 1, 0, 0, 0],
          "a line of chat is kept with those before and after it, from its own room, and nothing that was taken down", out)
    php("talk_report('chat', 106, 2, 3, 'Chat: line 106 you rat', proof_around(106, 'city'));")
    php("talk_report('mail', 7, 2, 3, 'In a letter: I know where you live');")
    sql("DELETE FROM v4_chat")
    desk = admin.get("/staff_queue.php?kind=report")[2]
    if "case-report-3" not in desk:
        desk = admin.get("/staff.php")[2]
    check("case-report-3" in desk and "I know where you live" in desk, "the newest report is on the desk", words(desk)[:300])
    upto = one("SELECT MAX(prID) FROM preports")
    page = next(p for p in ("/staff_queue.php?kind=report", "/staff.php") if "case-report-3" in admin.get(p)[2])
    t = token(admin, page, "name='case'")
    together(*[lambda: admin.get(page, {"case": "report", "ref": 3, "do": "warn", "upto": upto, "reason": "Leave them be", "verf": t}) for _ in range(3)])
    act = one("SELECT MAX(id) FROM v4_staff_acts WHERE target = 3")
    check(num("SELECT COUNT(*) FROM v4_staff_acts WHERE target = 3") == 1 and num(f"SELECT COUNT(*) FROM preports WHERE prSTATE = 'acted' AND prACT = {act} AND prBY = 1 AND prDONE > 0") == 2, "answered three times at once it is one decision, and both reports are kept with it", sql("SELECT prID, prSTATE, prACT FROM preports"))
    told = one("SELECT GROUP_CONCAT(evTEXT) FROM events WHERE evUSER = 2") or ""
    check("something was done" in told and "warn" not in told.lower(), "whoever sent them hears that something was done, and not what", told)
    own = p2.get("/decisions.php")[2]
    check("line 106 you rat" in own and "where you live" not in own and "cannot show you" in own and "player1" not in own, "the player reads their own words from the chat, is told there is something else, and not who sent it", words(own)[:500])
    check("line 107" not in own, "nor what others said around it")
    # an appeal: the proof is in front of whoever hears it
    send(p2, "/decisions.php", f"value='{act}'", {"act": act, "text": "It was a joke"})
    check(num(f"SELECT COUNT(*) FROM v4_staff_appeals WHERE act = {act} AND state = 'waiting'") == 1, "they appeal")
    heard = admin.get("/staff_queue.php?kind=appeal")[2]
    heard = heard if "It was a joke" in heard else admin.get("/staff.php")[2]
    check("It was a joke" in heard and "I know where you live" in heard and "line 106 you rat" in heard and "line 107" in heard, "whoever hears the appeal has all of it in front of them", words(heard)[:400])
    # how long
    sql("UPDATE preports SET prDONE = UNIX_TIMESTAMP() - 366 * 86400")
    php("proof_forget();")
    check(num("SELECT COUNT(*) FROM preports") == 2, "proof is not deleted while an appeal waits on it")
    sql("UPDATE v4_staff_appeals SET state = 'stands'; INSERT INTO preports (prREPORTER, prREPORTED, prTEXT) VALUES (2, 4, 'Still open')")
    php("proof_forget();")
    check(num("SELECT COUNT(*) FROM preports") == 1 and one("SELECT prTEXT FROM preports") == "Still open", "after a year it goes, and one nobody has answered does not")
    # dismissed: kept as well, and counted for the sender
    sql("INSERT INTO preports (prREPORTER, prREPORTED, prTEXT) VALUES (2, 3, 'I do not like him')")
    upto = one("SELECT MAX(prID) FROM preports")
    admin.get(page, {"case": "report", "ref": 3, "do": "dismiss", "upto": upto, "verf": token(admin, page, "name='case'")})
    check(one(f"SELECT prSTATE FROM preports WHERE prID = {upto}") == "closed", "a report nothing came of is kept too")
    file = admin.get("/staff_player.php?u=2&tab=reports")[2]
    check("I do not like him" in file and "Nothing done" in file and "2 reports: 0 led to something, 1 did not, 1 still waiting" in words(file), "a player's file has the reports they sent, and what came of them", words(file)[-700:])
    # from the file, with the box ticked
    sql("INSERT INTO preports (prREPORTER, prREPORTED, prTEXT) VALUES (2, 3, 'Again')")
    upto = one("SELECT MAX(prID) FROM preports")
    check("name='reports'" in admin.get("/staff_player.php?u=3")[2], "the forms in the file offer to answer the report that waits")
    send(admin, "/staff_player.php?u=3", "name='act'", {"act": "warn", "amount": 0, "reason": "Second time", "reports": upto})
    act = one("SELECT MAX(id) FROM v4_staff_acts WHERE target = 3")
    check(one(f"SELECT CONCAT(prSTATE, prACT) FROM preports WHERE prID = {upto}") == f"acted{act}", "and it is kept with what was done there")
    # who may read
    sql("INSERT INTO preports (prREPORTER, prREPORTED, prTEXT) VALUES (3, 1, 'The admin is a crook')")
    check("is a crook" not in admin.get("/staff_player.php?u=1&tab=reports")[2] and "is a crook" not in admin.get("/staff_player.php?u=3&tab=reports")[2] and "is a crook" not in admin.get("/staff_users.php?action=reportsview")[2] and "is a crook" not in admin.get("/staff.php")[2], "nobody reads a report about themselves, by any door")
    code, _, body = p1.get("/staff_player.php?u=3&tab=reports")
    check("I do not like him" not in body, "and a player reads none")
    sql("DELETE FROM preports; DELETE FROM events")


# ---- deals

def lay(p1):
    """a new table between player1 and player2"""
    sql("DELETE FROM v4_deals; DELETE FROM v4_deal_lines; DELETE FROM cashxferlogs; DELETE FROM crystalxferlogs; DELETE FROM itemxferlogs; DELETE FROM events")
    send(p1, "/deal.php?with=3", "name='who'", {"who": 3}, "/deal.php?do=open")
    return one("SELECT id FROM v4_deals WHERE state = 'open'")


def act(s, deal, do, **post):
    return s.get(f"/deal.php?id={deal}&do={do}", dict(post, tk=token(s, "/deal.php", "name='tk'")))[2]


def ver(deal):
    return one(f"SELECT ver FROM v4_deals WHERE id = {deal}")


def yeses(deal):
    return one(f"SELECT CONCAT(yes_a, yes_b) FROM v4_deals WHERE id = {deal}")


def deals(admin, p1, p2, p3):
    a, b = 9101, 9102
    sql("INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1, effect2, effect3, weapon) VALUES (9101, 3, 'Test Cosh', '', 900, 400, 0, '', '', '', 12), (9102, 3, 'Test Razor', '', 700, 300, 0, '', '', '', 9)")

    def fresh():
        for who in (2, 3):
            purse(who)
            give(who, a, 0 if who == 3 else 5)
            give(who, b, 5 if who == 3 else 0)
        sql("DELETE FROM inventory WHERE inv_qty = 0; DELETE FROM v4_kit_stars")
    fresh()
    d = lay(p1)
    check(d is not None and one(f"SELECT CONCAT(a, '-', b) FROM v4_deals WHERE id = {d}") == "2-3", "a table is laid from a profile's link")
    check(num("SELECT COUNT(*) FROM events") == 0, "and rings nobody by itself")
    send(p2, "/deal.php?with=2", "name='who'", {"who": 2}, "/deal.php?do=open")
    check(num("SELECT COUNT(*) FROM v4_deals") == 1, "the other sitting down with them comes to the same table")
    check(p3.get(f"/deal.php?id={d}")[2].count("dl-table") == 0 and p3.get(f"/deal.php?live=1&id={d}")[2] == "null", "a third player sees nothing of it")
    act(p1, d, "mine", what=f"item-{a}", qty=2)
    act(p1, d, "purse", side=2, money=1000, crystals=0)
    check(ver(d) == "3" and cash(2) == 100000 and bag(2, a) == 5, "what is put in stays in the bag and the pocket")
    act(p1, d, "mine", what=f"item-{a}", qty=6)
    check(ver(d) == "3" and num(f"SELECT qty FROM v4_deal_lines WHERE deal = {d} AND kind = 'item'") == 2, "nobody puts in more than they have")
    said = act(p1, d, "yes", ver=3)
    check(yeses(d) == "00" and "Both sides need something" in words(said), "a present is not a deal")
    act(p1, d, "purse", side=3, money=0, crystals=7)
    check(one(f"SELECT CONCAT(qty, ':', asked) FROM v4_deal_lines WHERE deal = {d} AND side = 3") == "7:2", "and what they would like is asked for on the other side")
    act(p2, d, "mine", what=f"item-{b}", qty=1)
    v = ver(d)
    act(p1, d, "yes", ver=v)
    check(yeses(d) == "10" and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%deal for you%'") == 1, "the first yes waits, and the other is told")
    act(p2, d, "purse", side=3, crystals=6)
    check(yeses(d) == "00" and int(ver(d)) == int(v) + 1, "any change takes both answers back")
    act(p2, d, "yes", ver=v)
    check(yeses(d) == "00", "a yes to what was there before is refused")
    act(p2, d, "purse", side=3, crystals=6)
    check(int(ver(d)) == int(v) + 1, "saying the same again changes nothing")
    page = p2.get(f"/deal.php?id={d}")[2]
    check("Yes, to exactly this" in page and re.search(r"You give 6 gold and 1 x .+?\. You get \$1,000 and 2 x ", re.sub(r"\s+", " ", re.sub(r"<[^>]+>", "", page))), "the page says in one line what goes and what comes", words(page)[:800])
    act(p1, d, "yes", ver=ver(d))
    v = ver(d)
    t = token(p2, f"/deal.php?id={d}", "name='tk'")
    together(*[lambda: p2.get(f"/deal.php?id={d}&do=yes", {"ver": v, "tk": t}) for _ in range(6)])
    check((cash(2), cash(3), cash(2, "crystals"), cash(3, "crystals")) == (99000, 101000, 56, 44) and (bag(2, a), bag(3, a), bag(2, b), bag(3, b)) == (3, 2, 1, 4), "six yeses at once: it all changes hands, once",
          [(cash(2), cash(3), cash(2, "crystals"), cash(3, "crystals")), (bag(2, a), bag(3, a), bag(2, b), bag(3, b))])
    check([num("SELECT COUNT(*) FROM cashxferlogs"), num("SELECT COUNT(*) FROM crystalxferlogs"), num("SELECT COUNT(*) FROM itemxferlogs")] == [1, 1, 2], "each thing is in the logs staff read, like a sent one")
    check("$1,000" in admin.get("/staff_logs.php?action=deals")[2], "and the deal as a whole in one of its own")
    act(p1, d, "purse", side=2, money=5)
    check(one(f"SELECT state FROM v4_deals WHERE id = {d}") == "done" and num(f"SELECT qty FROM v4_deal_lines WHERE deal = {d} AND kind = 'money'") == 1000, "what is done is done")

    # both say yes at the same moment; and one says yes while the other changes something
    for i in range(6):
        fresh()
        d = lay(p1)
        act(p1, d, "mine", what=f"item-{a}", qty=1)
        act(p2, d, "purse", side=3, money=500)
        v, t1, t2 = ver(d), token(p1, f"/deal.php?id={d}", "name='tk'"), token(p2, f"/deal.php?id={d}", "name='tk'")
        if i < 3:
            together(lambda: p1.get(f"/deal.php?id={d}&do=yes", {"ver": v, "tk": t1}), lambda: p2.get(f"/deal.php?id={d}&do=yes", {"ver": v, "tk": t2}))
            ok = one(f"SELECT state FROM v4_deals WHERE id = {d}") == "done" and cash(2) == 100500 and bag(3, a) == 1
        else:
            act(p1, d, "yes", ver=v)
            together(lambda: p2.get(f"/deal.php?id={d}&do=yes", {"ver": v, "tk": t2}), lambda: p1.get(f"/deal.php?id={d}&do=put", {"side": 2, "kind": "item", "ref": a, "qty": 0, "tk": t1}))
            state = one(f"SELECT state FROM v4_deals WHERE id = {d}")
            ok = (state == "done" and cash(2) == 100500 and bag(3, a) == 1) or (state == "open" and yeses(d) == "00" and cash(2) == 100000 and bag(3, a) == 0)
        check(ok, "both saying yes at once makes one deal" if i < 3 else "a yes against a change at the same moment: the whole old deal, or nothing", sql(f"SELECT * FROM v4_deals WHERE id = {d}"))

    # the same knife on two tables, and money spent in between
    fresh()
    d = lay(p1)
    act(p1, d, "mine", what=f"item-{a}", qty=5)
    act(p2, d, "purse", side=3, money=500)
    act(p1, d, "yes", ver=ver(d))
    sql(f"UPDATE inventory SET inv_qty = 4 WHERE inv_userid = 2 AND inv_itemid = {a}")
    said = act(p2, d, "yes", ver=ver(d))
    check(yeses(d) == "00" and bag(3, a) == 0 and cash(3) == 100000 and "no longer have" in words(said), "if one no longer has it, nothing moves and both answers are taken back", words(said)[:300])
    act(p1, d, "mine", what=f"item-{a}", qty=4)
    act(p1, d, "yes", ver=ver(d))
    sql(f"INSERT INTO v4_kit_stars (userid, item) VALUES (2, {a})")
    act(p2, d, "yes", ver=ver(d))
    check(bag(2, a) == 4 and yeses(d) == "00", "a star put on it since keeps it at home")
    said = act(p1, d, "mine", what=f"item-{a}", qty=3)
    check(num(f"SELECT qty FROM v4_deal_lines WHERE deal = {d} AND side = 2") == 4 and bag(2, a) == 4, "and a starred thing cannot be put in")
    # more than a purse once held
    fresh()
    d = lay(p1)
    act(p1, d, "mine", what=f"item-{a}", qty=1)
    purse(2, 2147483000)
    act(p2, d, "purse", side=3, money=50000)
    act(p1, d, "yes", ver=ver(d))
    act(p2, d, "yes", ver=ver(d))
    check(cash(2) == 2147533000 and cash(3) == 50000 and bag(3, a) == 1, "money on top of a very full pocket does not vanish")
    # a piece with papers goes over with its papers; a legend does not
    fresh()
    sql(f"DELETE FROM v4_arms; INSERT INTO v4_arms (id, item, owner, place, maker, quality, cond, born) VALUES (70, {a}, 2, 'bag', 'none', 50, 90, 1), (71, {a}, 2, 'bag', 'none', 50, 90, 1), (72, {a}, 2, 'equip_primary', 'none', 50, 90, 1); UPDATE v4_arms SET legend = 'porter' WHERE id = 71")
    d = lay(p1)
    for piece in (70, 71, 72):
        act(p1, d, "mine", what=f"piece-{piece}")
    check([r[0] for r in sql(f"SELECT ref FROM v4_deal_lines WHERE deal = {d}")] == ["70"], "a thing with papers goes in, unless it is worn or a legend")
    act(p2, d, "purse", side=3, money=100)
    act(p1, d, "yes", ver=ver(d))
    act(p2, d, "yes", ver=ver(d))
    check(one("SELECT owner FROM v4_arms WHERE id = 70") == "3" and num("SELECT COUNT(*) FROM v4_arms_log WHERE piece = 70 AND what = 'given'") == 1, "and changes hands with its history")
    # gold when staff have switched it off, a list of blocked names, running out, calling off
    fresh()
    d = lay(p1)
    old = one("SELECT conf_value FROM settings WHERE conf_name = 'sendcrys_on'")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'sendcrys_on'")
    act(p1, d, "purse", side=2, crystals=5)
    act(p1, d, "put", side=2, kind="crystals", ref=0, qty=5)
    check(num(f"SELECT COUNT(*) FROM v4_deal_lines WHERE deal = {d}") == 0, "no gold where sending gold is switched off")
    sql(f"UPDATE settings SET conf_value = '{old}' WHERE conf_name = 'sendcrys_on'")
    act(p1, d, "purse", side=2, money=5)
    sql(f"UPDATE v4_deals SET touched = touched - 90000 WHERE id = {d}")
    v = ver(d)
    act2 = p1.get(f"/deal.php?id={d}")[2]
    p2.get(f"/deal.php?id={d}&do=purse", {"side": 3, "money": 5, "tk": token(p2, "/deal.php", "name='tk'")})
    check("It ran out" in act2 and ver(d) == v and cash(2) == 100000, "after a day it has run out, and nobody has lost anything")
    d = lay(p1)
    act(p2, d, "off")
    check(one(f"SELECT state FROM v4_deals WHERE id = {d}") == "off" and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%called off%'") == 1, "either can call it off, and whoever started it is told")
    out = php("contact_add('enemies', 3, 2); $GLOBALS['userid'] = 2; echo deal_open(2, '3');")
    check("not taking this" in out, "nobody lays a table for somebody who has blocked them", out)
    sql("DELETE FROM blacklist; DELETE FROM v4_deals")
    out = php("$t = []; for ($i = 0; $i < 11; $i++) { $db->exec('UPDATE v4_deals SET b = b + 1000 WHERE a = 2'); $t[] = deal_open(2, '3'); } echo $t[10];")
    check("started 10 deals" in out, "ten at a time", out)
    # names made to be mistaken for others
    sql("INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1, effect2, effect3) VALUES (9001, 1, 'Diamond Necklace', '', 5, 1, 0, '', '', ''), (9002, 1, 'Diamond Neckiace', '', 5, 1, 0, '', '', '')")
    check(php("echo deal_alike(9002, 'Diamond Neckiace'), '|', deal_item('diamond necklace'), '|', deal_item('Diamond Neck');") == "Diamond Necklace|9001|Which do you mean: Diamond Neckiace, Diamond Necklace?", "a thing named to look like another is pointed out")
    sql("DELETE FROM v4_deals; INSERT INTO v4_deals (id, a, b, state, made, touched) VALUES (801, 2, 3, 'done', 1, UNIX_TIMESTAMP() - 366 * 86400), (802, 2, 3, 'done', 1, UNIX_TIMESTAMP() - 300 * 86400), (803, 2, 3, 'off', 1, UNIX_TIMESTAMP() - 40 * 86400); INSERT INTO v4_deal_lines (deal, side, kind, qty) VALUES (801, 2, 'money', 1), (802, 2, 'money', 1)")
    php("deals_forget();")
    check([r[0] for r in sql("SELECT id FROM v4_deals")] == ["802"] and num("SELECT COUNT(*) FROM v4_deal_lines") == 1, "finished deals are kept a year, and the rest a month")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8811"))) as srv:
        out = []
        for user, password in (("admin", "adminpass1"), ("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3")):
            s = Session(srv.base)
            check(s.login(user, password)[0], f"{user} logs in")
            s.get("/index.php")
            out.append(s)
        admin, p1, p2, p3 = out
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'; UPDATE users SET level = 20, jail = 0, hospital = 0 WHERE userid < 5; DELETE FROM events")
        blocking(p1, p2)
        proof(admin, p1, p2, p3)
        deals(admin, p1, p2, p3)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
