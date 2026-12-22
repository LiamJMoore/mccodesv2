#!/usr/bin/env python3
"""Gangs and forums: yourgang.php, creategang.php, gangwars.php, forums.php, end to end over HTTP.

    python3 tests/v4/eng1.py

Needs a fresh game from tools/dev/setup.php. player1 leads a gang, player2 is a member, player3 is an outsider, admin moderates.
"""
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = ("Critical Error", "Fatal error", "<b>Warning</b>", "<b>Notice</b>", "<b>Deprecated</b>", "QUERY ERROR", "Uncaught ")
STAFF = "/yourgang.php?action=staff&act2="


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def text(body):
    """the words of the page content, for showing what a failed check saw"""
    m = re.search(r'<div class="page">(.*)<footer', body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(1) if m else body))[:300]


def login(srv, who):
    s = Session(srv.base)
    s.login("admin" if who == "admin" else who, "adminpass1" if who == "admin" else who.replace("player", "playerpass"))
    return s


def token(sess, page, action):
    """the token on the form that posts to this address"""
    _, _, body = sess.get(page)
    for form in re.findall(r"<form\b.*?</form>", body, re.S | re.I):
        a = re.search(r"action=['\"]([^'\"]*)['\"]", form)
        t = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)['\"]", form)
        if a and t and a.group(1).replace("&amp;", "&") == action.lstrip("/"):
            return t.group(1)
    return ""


def post(sess, action, data, page=None):
    return sess.get(action, dict(data, verf=token(sess, page or action, action)))[2]


def at_once(srv, who, n, action, data, page=None):
    """n logins of one player (or one login of each player in a list), the same request at the same moment"""
    people = [login(srv, w) for w in (who if isinstance(who, list) else [who] * n)]
    ready = [dict(data, verf=token(s, page or action, action)) for s in people]
    gate, out = threading.Barrier(len(people)), []

    def go(s, d):
        gate.wait()
        out.append(s.get(action, d)[2])
    threads = [threading.Thread(target=go, args=a) for a in zip(people, ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def reset_gangs():
    for t in ("gangs", "gangwars", "gangevents", "events", "applications", "surrenders", "oclogs", "mail", "forum_forums", "forum_topics", "forum_posts", "orgcrimes", "attacklogs"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, daysingang = 0, money = 10000, crystals = 50, new_mail = 0, new_events = 0, forumban = 0, mailban = 0, posts = 0, forums_signature = ''")
    for gid, name, boss in ((1, "Reds", 2), (2, "Blues", 1)):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', 'Some words', 100, {boss}, {boss}, 5, 1000000, 100, '')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql("UPDATE users SET gang = 1 WHERE userid = 3")


def pages(srv):
    print("Every room of the gang page")
    reset_gangs()
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (1, 1, 2, 1700000000)")
    sql("INSERT INTO surrenders (surWAR, surWHO, surTO, surMSG) VALUES (1, 2, 1, 'Enough')")
    sql("INSERT INTO applications (appUSER, appGANG, appTEXT) VALUES (4, 1, '&lt;b&gt;Let me in&lt;/b&gt;')")
    sql("INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES (2, 1, 'won', 1700000000, 5, '')")
    boss, member = login(srv, "player1"), login(srv, "player2")
    for who, s in (("the president", boss), ("a member", member)):
        bad = []
        for a in ["", "?action=summary", "?action=members", "?action=donate", "?action=warview", "?action=crimes", "?action=atklogs", "?action=leave", "?action=nonsense", "?action=donate2", "?action=kick"] \
                + ["?action=staff"] + ["?action=staff&act2=" + x for x in "idx apps vault vicepres pres upgrade declare surrender viewsurrenders crimes massmailer desc ament name tag masspayment".split()]:
            code, _, body = s.get("/yourgang.php" + a)
            if code != 200 or "</html>" not in body or any(b in body for b in BAD):
                bad.append((a, code, [b for b in BAD if b in body]))
        check(not bad, f"every address of the gang page opens for {who}, with a war on", bad)
    _, _, body = boss.get(STAFF + "apps")
    check("<b>Let me in" not in body and "Let me in" in body, "an application's words are shown as text")
    check(STAFF.lstrip("/").replace("&", "&amp;") not in member.get("/yourgang.php")[2], "a member is not offered the staff forms")
    code, _, body = login(srv, "player3").get("/yourgang.php")
    check(code == 200 and "not in a gang" in body, "a player with no gang is told so")
    code, _, body = boss.get("/gangwars.php")
    check("Reds" in body and "Blues" in body, "the war is listed for everyone")


def permission(srv):
    print("Who may do what")
    reset_gangs()
    sql("UPDATE gangs SET gangVICEPRES = 3 WHERE gangID = 1")
    sql("UPDATE users SET gang = 1 WHERE userid = 4")
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (9, 2, 1, 1700000000)")
    sql("INSERT INTO surrenders (surID, surWAR, surWHO, surTO, surMSG) VALUES (9, 9, 2, 1, 'Enough')")
    state = "SELECT gangNAME, gangDESC, gangPREF, gangMONEY, gangCRYSTALS, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangCRIME, gangAMENT FROM gangs ORDER BY gangID"
    counts = "SELECT (SELECT COUNT(*) FROM gangwars), (SELECT COUNT(*) FROM surrenders), (SELECT COUNT(*) FROM mail), (SELECT COUNT(*) FROM users WHERE gang > 0), (SELECT SUM(money) FROM users)"
    sql("INSERT INTO orgcrimes (ocID, ocNAME, ocUSERS, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY) VALUES (1, 'Small job', 1, '', '', '', 1, 2), (2, 'Big job', 20, '', '', '', 1, 2)")
    before = sql(state), sql(counts)
    everything = [("apps", {"app": "1", "what": "accept"}), ("vault", {"who": "4", "money": "10"}), ("vicepres", {"subm": "1", "vp": "4"}), ("pres", {"subm": "1", "pres": "4"}), ("upgrade", {"membs": "1"}),
                  ("declare", {"subm": "1", "gang": "2"}), ("surrender", {"subm": "1", "war": "9", "msg": "x"}), ("viewsurrenders", {"subm": "1", "sur": "9"}), ("crimes", {"crime": "1"}), ("massmailer", {"text": "hello"}),
                  ("desc", {"subm": "1", "desc": "x"}), ("ament", {"subm": "1", "ament": "x"}), ("name", {"subm": "1", "name": "Xxx"}), ("tag", {"subm": "1", "tag": "X"}), ("masspayment", {"amt": "10"}), ("disband", {})]
    boss, vice, member = login(srv, "player1"), login(srv, "player2"), login(srv, "player3")
    for act, data in everything:
        member.get(STAFF + act, dict(data, verf="x"))
        boss.get(STAFF + act, data)                       # the president, but with no token
        vice.get(STAFF + act, dict(data, verf="wrong"))
    member.get("/yourgang.php?action=kick", {"ID": "3", "verf": "x"})
    boss.get("/yourgang.php?action=kick", {"ID": "3"})
    boss.get("/yourgang.php?action=donate2", {"money": "10"})
    check((sql(state), sql(counts)) == before, "a member, or a leader without the form's token, changes nothing", (sql(state), sql(counts), before))
    # the vice-president knows the addresses of the president's own forms: borrow a token the page did give them
    for act, data in (("pres", {"subm": "1", "pres": "4"}), ("declare", {"subm": "1", "gang": "2"}), ("surrender", {"subm": "1", "war": "9", "msg": "x"}), ("viewsurrenders", {"subm": "1", "sur": "9"}),
                      ("massmailer", {"text": "hello"}), ("name", {"subm": "1", "name": "Xxx"}), ("disband", {})):
        post(vice, STAFF + act, data)
    check((sql(state), sql(counts)) == before, "a vice-president cannot declare or end wars, mail the gang, rename it or hand it over by going straight to the address", (sql(state), sql(counts), before))
    body = post(boss, STAFF + "crimes", {"crime": "2"})
    check(one("SELECT gangCRIME FROM gangs WHERE gangID = 1") == "0", "a job for twenty cannot be started by a gang of three, whatever the form says", text(body))
    body = post(vice, STAFF + "crimes", {"crime": "1"})
    check(sql("SELECT gangCRIME, gangCHOURS FROM gangs WHERE gangID = 1") == [["1", "24"]], "a job the gang is big enough for is started, 24 hours ahead", text(body))
    sql("UPDATE gangs SET gangCHOURS = 3")
    post(vice, STAFF + "crimes", {"crime": "1"})
    check(one("SELECT gangCHOURS FROM gangs WHERE gangID = 1") == "3", "a second job cannot be started over the first")
    # records of another gang, by number
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (20, 2, 77, 1700000000)")
    sql("INSERT INTO surrenders (surID, surWAR, surWHO, surTO, surMSG) VALUES (20, 20, 77, 2, 'x')")
    sql("INSERT INTO applications (appID, appUSER, appGANG, appTEXT) VALUES (20, 4, 2, 'x')")
    post(boss, STAFF + "viewsurrenders", {"subm": "1", "sur": "20"})
    post(boss, STAFF + "surrender", {"subm": "1", "war": "20", "msg": ""})
    post(boss, STAFF + "apps", {"app": "20", "what": "decline"})
    post(boss, STAFF + "vault", {"who": "1", "money": "10"})
    post(boss, "/yourgang.php?action=kick", {"ID": "1"}, "/yourgang.php?action=members")
    check(sql("SELECT (SELECT COUNT(*) FROM gangwars WHERE warID = 20), (SELECT COUNT(*) FROM surrenders), (SELECT COUNT(*) FROM applications), (SELECT gang FROM users WHERE userid = 1), (SELECT money FROM users WHERE userid = 1)")
          == [["1", "2", "1", "2", "10000"]], "another gang's wars, surrenders, applications and members cannot be touched by number")


def joining(srv):
    print("Applications, kicking, leaving, handing over")
    reset_gangs()
    sql("UPDATE gangs SET gangCAPACITY = 3 WHERE gangID = 1")
    sql("INSERT INTO applications (appID, appUSER, appGANG, appTEXT) VALUES (1, 4, 1, 'x'), (2, 4, 2, 'x'), (3, 1, 1, 'x')")
    boss, vice = login(srv, "player1"), login(srv, "player2")
    post(boss, STAFF + "apps", {"app": "3", "what": "accept"})
    check(one("SELECT gang FROM users WHERE userid = 1") == "2", "somebody already in a gang (its president, here) is not pulled out of it by an old application")
    out = at_once(srv, "player1", 5, STAFF + "apps", {"app": "1", "what": "accept"})
    check(one("SELECT gang FROM users WHERE userid = 4") == "1" and one("SELECT COUNT(*) FROM events WHERE evUSER = 4") == "1" and one("SELECT COUNT(*) FROM gangevents WHERE gevGANG = 1") == "1",
          "an application accepted by five logins at once is accepted once", (sql("SELECT gang FROM users WHERE userid = 4"), sql("SELECT gevTEXT FROM gangevents"), text(out[0])))
    check(one("SELECT COUNT(*) FROM applications WHERE appUSER = 4") == "0", "the applications a new member made elsewhere go with it")
    # the last place, wanted by two
    sql("UPDATE users SET gang = 0 WHERE userid IN (1, 4)")
    sql("DELETE FROM applications")
    sql("INSERT INTO applications (appID, appUSER, appGANG, appTEXT) VALUES (5, 4, 1, 'x'), (6, 1, 1, 'x')")
    a, b = login(srv, "player1"), login(srv, "player1")
    jobs = [(a, {"app": "5", "what": "accept"}), (b, {"app": "6", "what": "accept"})]
    jobs = [(s, dict(d, verf=token(s, STAFF + "apps", STAFF + "apps"))) for s, d in jobs]
    ts = [threading.Thread(target=s.get, args=(STAFF + "apps", d)) for s, d in jobs]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one("SELECT COUNT(*) FROM users WHERE gang = 1") == "3", "two applications accepted at once for the last place: one gets it", one("SELECT COUNT(*) FROM users WHERE gang = 1"))
    sql("UPDATE users SET gang = 2 WHERE userid = 1")
    sql("UPDATE users SET gang = 1 WHERE userid = 4")
    # a vice-president who is kicked is no longer vice-president
    post(boss, STAFF + "vicepres", {"subm": "1", "vp": "3"})
    check(one("SELECT gangVICEPRES FROM gangs WHERE gangID = 1") == "3", "the president names a vice-president")
    post(vice, "/yourgang.php?action=kick", {"ID": "2"}, "/yourgang.php?action=members")
    check(one("SELECT gang FROM users WHERE userid = 2") == "1", "the president cannot be kicked")
    sql("DELETE FROM events")
    at_once(srv, "player1", 5, "/yourgang.php?action=kick", {"ID": "3"}, "/yourgang.php?action=members")
    check(one("SELECT gang FROM users WHERE userid = 3") == "0" and one("SELECT gangVICEPRES FROM gangs WHERE gangID = 1") != "3" and one("SELECT COUNT(*) FROM events WHERE evUSER = 3") == "1",
          "a vice-president kicked by five clicks at once is out once, and loses the title too", sql("SELECT gangVICEPRES FROM gangs WHERE gangID = 1"))
    # leaving
    post(boss, "/yourgang.php?action=leave", {"submit": "Yes, leave!"})
    boss.get("/yourgang.php?action=leave", {"submit": "Yes, leave!", "verf": "x"})
    check(one("SELECT gang FROM users WHERE userid = 2") == "1", "the president cannot walk out on the gang")
    m = login(srv, "player3")
    m.get("/yourgang.php?action=leave", {"submit": "Yes, leave!"})
    check(one("SELECT gang FROM users WHERE userid = 4") == "1", "leaving needs the form's token")
    # the presidency handed to somebody at the moment they leave: whichever comes first, the gang has a president who is in it
    t1, t2 = token(boss, STAFF + "pres", STAFF + "pres"), token(m, "/yourgang.php?action=leave", "/yourgang.php?action=leave")
    ts = [threading.Thread(target=boss.get, args=(STAFF + "pres", {"subm": "1", "pres": "4", "verf": t1})), threading.Thread(target=m.get, args=("/yourgang.php?action=leave", {"submit": "Yes, leave!", "verf": t2}))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one("SELECT COUNT(*) FROM gangs AS g INNER JOIN users AS u ON u.userid = g.gangPRESIDENT AND u.gang = g.gangID WHERE g.gangID = 1") == "1",
          "the presidency given to a member who is leaving that moment never lands outside the gang", sql("SELECT gangPRESIDENT FROM gangs WHERE gangID = 1"))
    check(one("SELECT COUNT(*) FROM gangs WHERE gangID = 1") == "1" and one("SELECT gangPRESIDENT FROM gangs WHERE gangID = 1") in ("2", "4"), "the gang still stands")
    # a gang of one: the president can close it, once the vault is empty
    sql("UPDATE users SET gang = 0 WHERE userid IN (3, 4)")
    sql("UPDATE gangs SET gangPRESIDENT = 2, gangVICEPRES = 2, gangMONEY = 5 WHERE gangID = 1")
    post(boss, STAFF + "disband", {})
    check(one("SELECT COUNT(*) FROM gangs WHERE gangID = 1") == "1", "a gang with money in the vault is not closed")
    sql("UPDATE gangs SET gangMONEY = 0, gangCRYSTALS = 0 WHERE gangID = 1")
    body = post(boss, STAFF + "disband", {})
    check(one("SELECT COUNT(*) FROM gangs WHERE gangID = 1") == "0" and one("SELECT gang FROM users WHERE userid = 2") == "0" and one("SELECT COUNT(*) FROM gangs") == "1", "the last member can close an empty gang, and only that gang goes", text(body))


def vault(srv):
    print("The vault")
    reset_gangs()
    sql("DELETE FROM v3_ledger")
    boss = login(srv, "player1")
    total = "SELECT (SELECT SUM(money) FROM users) + (SELECT SUM(gangMONEY) FROM gangs)"
    was = one(total)
    out = at_once(srv, "player1", 5, "/yourgang.php?action=donate2", {"money": "1000", "crystals": "5"}, "/yourgang.php?action=donate")
    check(sum("You donated" in x for x in out) == 1 and sql("SELECT gangMONEY, gangCRYSTALS FROM gangs WHERE gangID = 1") == [["1001000", "105"]], "a donation sent five times at once arrives once", sql("SELECT gangMONEY, gangCRYSTALS FROM gangs WHERE gangID = 1"))
    out = at_once(srv, "player1", 5, STAFF + "vault", {"who": "3", "money": "700", "crystals": "1"})
    check(sum("was given" in x for x in out) == 1 and one("SELECT money FROM users WHERE userid = 3") == "10700", "a payment to a member sent five times at once is made once, though the vault could cover all five", one("SELECT money FROM users WHERE userid = 3"))
    at_once(srv, "player1", 5, STAFF + "masspayment", {"amt": "100"})
    check(sql("SELECT money FROM users WHERE userid IN (2, 3)") == [["9100"], ["10800"]], "a mass payment sent five times at once is made once", sql("SELECT money FROM users WHERE userid IN (2, 3)"))
    at_once(srv, "player1", 5, STAFF + "upgrade", {"membs": "1"})
    check(sql("SELECT gangCAPACITY, gangMONEY FROM gangs WHERE gangID = 1") == [["6", "900100"]], "a new place bought by five clicks at once is bought once", sql("SELECT gangCAPACITY, gangMONEY FROM gangs WHERE gangID = 1"))
    check(int(one(total)) == int(was) - 100000, "no money was made or lost", (one(total), was))
    check(one("SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE wallet = 'money' AND userid = 2") == "-900" and one("SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE wallet = 'money' AND userid = 3") == "800",
          "what went in and came out is in the players' ledgers", sql("SELECT userid, wallet, delta FROM v3_ledger"))
    before = sql("SELECT gangMONEY, gangCRYSTALS, gangCAPACITY FROM gangs WHERE gangID = 1")
    for act, page, data in (("/yourgang.php?action=donate2", "/yourgang.php?action=donate", {"money": "-50", "crystals": "0"}), ("/yourgang.php?action=donate2", "/yourgang.php?action=donate", {"money": "99999999", "crystals": "0"}),
                            (STAFF + "vault", None, {"who": "3", "money": "99999999"}), (STAFF + "vault", None, {"who": "3", "money": "-5"}), (STAFF + "masspayment", None, {"amt": "900000"}), (STAFF + "upgrade", None, {"membs": "999999999999"}),
                            (STAFF + "upgrade", None, {"membs": "-1"})):
        body = post(boss, act, data, page)
        if any(b in body for b in BAD):
            check(False, f"{act} {data} answers without an error", text(body))
    check(sql("SELECT gangMONEY, gangCRYSTALS, gangCAPACITY FROM gangs WHERE gangID = 1") == before, "negative amounts, more than there is, and a payment the vault cannot cover for everyone all move nothing",
          (sql("SELECT gangMONEY, gangCRYSTALS, gangCAPACITY FROM gangs WHERE gangID = 1"), before))


def wars(srv):
    print("Wars")
    reset_gangs()
    boss, other = login(srv, "player1"), login(srv, "admin")
    at_once(srv, "player1", 5, STAFF + "declare", {"subm": "1", "gang": "2"})
    check(one("SELECT COUNT(*) FROM gangwars") == "1" and one("SELECT COUNT(*) FROM gangevents WHERE gevGANG = 2") == "1", "war declared five times at once is one war", one("SELECT COUNT(*) FROM gangwars"))
    post(other, STAFF + "declare", {"subm": "1", "gang": "1"})
    post(boss, STAFF + "declare", {"subm": "1", "gang": "1"})
    check(one("SELECT COUNT(*) FROM gangwars") == "1", "the same war cannot be declared again from the other side, nor on your own gang")
    war = one("SELECT warID FROM gangwars")
    at_once(srv, "admin", 5, STAFF + "surrender", {"subm": "1", "war": war, "msg": "We're <b>done</b>"})
    check(one("SELECT COUNT(*) FROM surrenders") == "1", "an offer to surrender sent five times at once is one offer", one("SELECT COUNT(*) FROM surrenders"))
    _, _, body = boss.get(STAFF + "viewsurrenders")
    check("<b>done" not in body and "done" in body, "its message is shown as text")
    sur = one("SELECT surID FROM surrenders")
    post(other, STAFF + "viewsurrenders", {"subm": "1", "sur": sur})
    check(one("SELECT COUNT(*) FROM gangwars") == "1", "the side that offered cannot accept its own offer")
    sql("DELETE FROM gangevents")
    at_once(srv, "player1", 5, STAFF + "viewsurrenders", {"subm": "1", "sur": sur})
    check(sql("SELECT (SELECT COUNT(*) FROM gangwars), (SELECT COUNT(*) FROM surrenders), (SELECT COUNT(*) FROM gangevents)") == [["0", "0", "2"]], "a surrender accepted five times at once ends the war once",
          sql("SELECT (SELECT COUNT(*) FROM gangwars), (SELECT COUNT(*) FROM surrenders), (SELECT COUNT(*) FROM gangevents)"))


def running(srv):
    print("Running the gang")
    reset_gangs()
    boss = login(srv, "player1")
    post(boss, STAFF + "desc", {"subm": "1", "desc": "Line one\nTwo <script>alert(9)</script> & O'Neil"})
    post(boss, STAFF + "ament", {"subm": "1", "ament": "Meet <i>tonight</i>"})
    _, _, body = boss.get("/yourgang.php")
    check("<script>alert(9)" not in body and "Meet &lt;i&gt;tonight" in body and "<script>" not in one("SELECT gangDESC FROM gangs WHERE gangID = 1"), "the announcement and description are kept and shown as text")
    _, _, body = login(srv, "player3").get("/gangs.php?action=view&ID=1")
    check("Line one" in body and "O&#039;Neil" in body and "&amp;#039;" not in body, "the gang's public page still reads the description as written")
    post(boss, STAFF + "name", {"subm": "1", "name": "Blues"})
    post(boss, STAFF + "name", {"subm": "1", "name": "   "})
    check(one("SELECT gangNAME FROM gangs WHERE gangID = 1") == "Reds", "a gang cannot take another's name, or none at all", one("SELECT gangNAME FROM gangs WHERE gangID = 1"))
    post(boss, STAFF + "name", {"subm": "1", "name": "R & D"})
    check(one("SELECT gangNAME FROM gangs WHERE gangID = 1") == "R &amp; D", "a new name is taken", one("SELECT gangNAME FROM gangs WHERE gangID = 1"))
    post(boss, STAFF + "tag", {"subm": "1", "tag": "RD"})
    check(one("SELECT gangPREF FROM gangs WHERE gangID = 1") == "RD", "and a tag")
    at_once(srv, "player1", 5, STAFF + "massmailer", {"text": "Be <b>there</b>"})
    check(one("SELECT COUNT(*) FROM mail WHERE mail_to = 3") == "1" and one("SELECT new_mail FROM users WHERE userid = 3") == "1" and one("SELECT COUNT(*) FROM mail WHERE mail_to = 1") == "0" and "<b>" not in one("SELECT mail_text FROM mail LIMIT 1"),
          "a letter to the gang sent five times at once reaches each member once, and their mail counter shows it", sql("SELECT mail_to, mail_text FROM mail"))
    sql("DELETE FROM mail")
    sql("UPDATE users SET mailban = 3 WHERE userid = 2")
    post(boss, STAFF + "massmailer", {"text": "And another"})
    check(one("SELECT COUNT(*) FROM mail") == "0", "a player banned from mail cannot write through the gang")
    sql("UPDATE users SET mailban = 0")
    # founding
    out = login(srv, "player3")
    sql("UPDATE users SET money = 499999 WHERE userid = 4")
    post(out, "/creategang.php", {"submit": "1", "name": "Greens", "desc": "x"})
    sql("UPDATE users SET money = 1000000 WHERE userid = 4")
    out.get("/creategang.php", {"submit": "1", "name": "Greens", "desc": "x"})
    post(out, "/creategang.php", {"submit": "1", "name": "Blues", "desc": "x"})
    post(out, "/creategang.php", {"submit": "1", "name": " ", "desc": "x"})
    check(one("SELECT COUNT(*) FROM gangs") == "2" and one("SELECT money FROM users WHERE userid = 4") == "1000000", "no gang is founded without the money, the token, or a name of its own")
    at_once(srv, "player3", 5, "/creategang.php", {"submit": "1", "name": "Greens", "desc": "x"})
    check(one("SELECT COUNT(*) FROM gangs") == "3" and sql("SELECT u.money, g.gangNAME FROM users AS u INNER JOIN gangs AS g ON g.gangID = u.gang AND g.gangPRESIDENT = u.userid WHERE u.userid = 4") == [["500000", "Greens"]],
          "founded by five clicks at once: one gang, paid for once")
    # the gang's forum
    code, headers, _ = boss.get("/yourgang.php?action=forums")
    at_once(srv, ["player1", "player2", "player1", "player2"], 0, "/yourgang.php?action=forums", {})
    fid = one("SELECT ff_id FROM forum_forums WHERE ff_auth = 'gang' AND ff_owner = 1")
    check(code in (301, 302) and f"viewforum={fid}" in (headers.get("Location") or "") and one("SELECT COUNT(*) FROM forum_forums") == "1", "the gang has one forum, made the first time it is opened", headers.get("Location"))


def forums(srv):
    print("Forums: who may read and write")
    reset_gangs()
    sql("INSERT INTO forum_forums (ff_id, ff_name, ff_desc, ff_lp_poster_name, ff_lp_t_name, ff_auth, ff_owner) VALUES (1, 'News', '', 'N/A', 'N/A', 'public', 0), (5, 'General', 'Talk', 'N/A', 'N/A', 'public', 0), "
        "(6, 'Office', 'x', 'N/A', 'N/A', 'staff', 0), (7, 'Reds', '', 'N/A', 'N/A', 'gang', 1)")
    p1, p2, p3, mod = (login(srv, w) for w in ("player1", "player2", "player3", "admin"))
    new = lambda s, f, name, words: post(s, f"/forums.php?act=newtopic&forum={f}", {"ft_name": name, "ft_desc": "", "fp_text": words}, f"/forums.php?act=newtopicform&forum={f}")
    new(mod, 6, "Private office", "Office secret")
    new(p1, 7, "Private gang", "Gang secret")
    new(p1, 5, "Hello", "First words")
    tid = {n: one(f"SELECT ft_id FROM forum_topics WHERE ft_name = '{n}'") for n in ("Private office", "Private gang", "Hello")}
    pid = {n: one(f"SELECT MIN(fp_id) FROM forum_posts WHERE fp_topic_id = {t}") for n, t in tid.items()}
    check(None not in tid.values(), "topics can be started in a public forum, by staff in theirs and by a gang in its own", tid)
    leaks = []
    for a in ("", "?viewforum=6", "?viewforum=7", f"?viewtopic={tid['Private office']}", f"?viewtopic={tid['Private gang']}", f"?act=quote&viewtopic={tid['Hello']}&post={pid['Private office']}", f"?act=quote&viewtopic={tid['Private gang']}&post={pid['Private gang']}",
              f"?act=edit&topic={tid['Hello']}&post={pid['Private gang']}", f"?act=quote&viewtopic={tid['Private office']}&quotename=x&quotetext=y", "?act=newtopicform&forum=6", "?act=newtopicform&forum=7", f"?reply={tid['Private gang']}"):
        _, _, body = p3.get("/forums.php" + a)
        if "Office secret" in body or "Gang secret" in body or "Private office" in body or "Private gang" in body:  # the menu has a Private Island and secrets.php
            leaks.append(a)
    check(not leaks, "a player outside sees neither the staff forum nor the gang's, by any address", leaks)
    new(p3, 1, "Fake news", "x")
    check(one("SELECT COUNT(*) FROM forum_topics WHERE ft_forum_id = 1") == "0", "only moderators start topics in the news forum, whatever address is used")
    sql(f"UPDATE forum_topics SET ft_locked = 1 WHERE ft_id = {tid['Hello']}")
    p2.get(f"/forums.php?reply={tid['Hello']}", {"fp_subject": "", "fp_text": "Sneaky", "verf": "x"})
    sql(f"UPDATE forum_topics SET ft_locked = 0 WHERE ft_id = {tid['Hello']}")
    tk = token(p2, f"/forums.php?viewtopic={tid['Hello']}", f"/forums.php?reply={tid['Hello']}")
    ek = token(p1, f"/forums.php?act=edit&topic={tid['Hello']}&post={pid['Hello']}", f"/forums.php?act=editsub&topic={tid['Hello']}&post={pid['Hello']}")
    sql(f"UPDATE forum_topics SET ft_locked = 1 WHERE ft_id = {tid['Hello']}")
    p2.get(f"/forums.php?reply={tid['Hello']}", {"fp_subject": "", "fp_text": "Sneaky", "verf": tk})
    p1.get(f"/forums.php?act=editsub&topic={tid['Hello']}&post={pid['Hello']}", {"fp_subject": "", "fp_text": "Changed after", "verf": ek})
    check(one("SELECT COUNT(*) FROM forum_posts WHERE fp_text = 'Sneaky'") == "0" and one(f"SELECT fp_text FROM forum_posts WHERE fp_id = {pid['Hello']}") == "First words", "a locked topic takes no replies and no edits, even on a form opened before it was locked")
    sql(f"UPDATE forum_topics SET ft_locked = 0 WHERE ft_id = {tid['Hello']}")
    # editing
    edit = f"/forums.php?act=editsub&topic={tid['Hello']}&post={pid['Hello']}"
    p1.get(edit, {"fp_subject": "", "fp_text": "Forged"})
    check(one(f"SELECT fp_text FROM forum_posts WHERE fp_id = {pid['Hello']}") == "First words", "a post is not edited without the form's token (another site could have rewritten it)")
    ek = token(p1, edit.replace("editsub", "edit"), edit)
    p2.get(edit, {"fp_subject": "", "fp_text": "Not mine", "verf": ek})
    check(one(f"SELECT fp_text FROM forum_posts WHERE fp_id = {pid['Hello']}") == "First words", "nor by somebody else")
    post(p1, edit, {"fp_subject": "x' autofocus onfocus='alert(1)", "fp_text": "Better words"}, edit.replace("editsub", "edit"))
    check(one(f"SELECT fp_text FROM forum_posts WHERE fp_id = {pid['Hello']}") == "Better words", "its author can edit it")
    _, _, body = mod.get(edit.replace("editsub", "edit"))
    check("onfocus='alert" not in body and "Better words" in body, "a subject with a quote in it cannot break out of the moderator's edit form")
    # out of the gang: the gang forum is closed to you, even your own posts through another topic's address
    sql("UPDATE users SET gang = 0 WHERE userid = 2")
    sneaky = f"/forums.php?act=editsub&topic={tid['Hello']}&post={pid['Private gang']}"
    post(p1, sneaky, {"fp_subject": "", "fp_text": "Vandal"}, sneaky.replace("editsub", "edit"))
    check(one(f"SELECT fp_text FROM forum_posts WHERE fp_id = {pid['Private gang']}") == "Gang secret", "somebody who has left the gang cannot rewrite posts in its forum by naming a public topic")
    sql("UPDATE users SET gang = 1 WHERE userid = 2")

    print("Forums: posting")
    reply = f"/forums.php?reply={tid['Hello']}"
    view = f"/forums.php?viewtopic={tid['Hello']}"
    at_once(srv, "player2", 5, reply, {"fp_subject": "", "fp_text": "Said once"}, view)
    check(one("SELECT COUNT(*) FROM forum_posts WHERE fp_text = 'Said once'") == "1" and one(f"SELECT ft_posts FROM forum_topics WHERE ft_id = {tid['Hello']}") == "2" and one("SELECT ff_posts FROM forum_forums WHERE ff_id = 5") == "2",
          "a reply sent five times at once is posted once, and the counts agree", sql(f"SELECT ft_posts FROM forum_topics WHERE ft_id = {tid['Hello']}"))
    at_once(srv, "player2", 5, "/forums.php?act=newtopic&forum=5", {"ft_name": "Only one", "ft_desc": "", "fp_text": "x"}, "/forums.php?act=newtopicform&forum=5")
    check(one("SELECT COUNT(*) FROM forum_topics WHERE ft_name = 'Only one'") == "1", "a topic started five times at once is started once", one("SELECT COUNT(*) FROM forum_topics WHERE ft_name = 'Only one'"))
    n = one("SELECT COUNT(*) FROM forum_posts")
    post(p2, reply, {"fp_subject": "", "fp_text": "   "}, view)
    new(p2, 5, "", "No name")
    p2.get(reply, {"fp_subject": "", "fp_text": "No token"})
    check(one("SELECT COUNT(*) FROM forum_posts") == n, "nothing is posted with no words, no title or no token")
    body = post(p2, reply, {"fp_subject": "", "fp_text": "[userbox]2[/userbox] [/quote][/quote]<i>raw</i> [quote=A' onclick='x]q[/quote] [ul][quote]a[/ul][/quote] [img]https://example.com/a.png[/img] caf\xe9"}, view)
    code, _, body = p3.get(view + "&lastpost=1")
    check(code == 200 and "</html>" in body and not any(b in body for b in BAD), "a post with a [userbox] in it no longer breaks the topic for everybody", text(body))
    check("<i>raw" not in body and "onclick='x" not in body and "https://example.com/a.png" in body, "raw HTML and quote marks in a tag stay text, and a picture still shows")
    inner = re.search(r"<div class=['\"]page['\"]>(.*)<footer", body, re.S)
    check(inner is not None and inner.group(1).count("<div") + 1 == inner.group(1).count("</div"), "stray [/quote] tags cannot close the page around them", (inner.group(1).count("<div"), inner.group(1).count("</div")) if inner else body[-200:])
    _, _, body = p3.get(f"/forums.php?act=quote&viewtopic={tid['Hello']}&post={pid['Hello']}")
    check("[quote=player1]Better words[/quote]" in body, "quoting a post puts its words in the reply box", text(body))
    _, _, body = p3.get(f"/forums.php?act=quote&viewtopic={tid['Hello']}&quotename=Bob&quotetext=%3C/textarea%3E%3Cb%3Eout")
    check("[quote=Bob]" in body and "</textarea><b>out" not in body, "the old quote address still works, and is still text")
    # paging
    sql(f"INSERT INTO forum_posts (fp_topic_id, fp_forum_id, fp_poster_id, fp_poster_name, fp_time, fp_subject, fp_text, fp_editor_name) SELECT {tid['Hello']}, 5, 2, 'player1', 1000 + seq, '', CONCAT('Old post no ', seq, ' end'), '' FROM seq_1_to_45")
    sql(f"UPDATE forum_topics SET ft_posts = (SELECT COUNT(*) FROM forum_posts WHERE fp_topic_id = {tid['Hello']}) WHERE ft_id = {tid['Hello']}")
    first, last = p3.get(view)[2], p3.get(view + "&lastpost=1")[2]
    second = p3.get(view + "&st=20")[2]
    check("Old post no 1 end" in first and "Old post no 21 end" in second and "Old post no 1 end" not in second and "Said once" in last and "Old post no 1 end" not in last, "twenty posts a page; st= and lastpost= still find their place")
    code, _, body = p3.get(view + "&st=99999999999999")
    check(code == 200 and not any(b in body for b in BAD) and "Said once" in body, "a page past the end shows the last one")

    print("Forums: moderating")
    page = mod.get(view)[2]
    tk = re.search(r"tk=([0-9a-f]{32})", page).group(1)
    fourth = one("SELECT fp_id FROM forum_posts WHERE fp_text = 'Said once'")
    p3tk = re.search(r"tk=([0-9a-f]{32})", p3.get(view)[2])
    check(p3tk is None, "a player's page carries no moderator links")
    p3.get(f"/forums.php?act=delepost&post={fourth}&tk={tk}")
    check(one(f"SELECT COUNT(*) FROM forum_posts WHERE fp_id = {fourth}") == "1", "a moderator's token is no use to anybody else")
    mod.get(f"/forums.php?act=delepost&post={fourth}&tk={tk}")
    check(one(f"SELECT COUNT(*) FROM forum_posts WHERE fp_id = {fourth}") == "0" and one(f"SELECT ft_posts FROM forum_topics WHERE ft_id = {tid['Hello']}") == one(f"SELECT COUNT(*) FROM forum_posts WHERE fp_topic_id = {tid['Hello']}"), "a moderator deletes a post, and the counts follow")
    mods = [login(srv, "admin") for _ in range(4)]
    pins = [re.search(r"act=pin&amp;[^'\"]*", m.get(view)[2]).group(0).replace("&amp;", "&") for m in mods]
    ts = [threading.Thread(target=m.get, args=("/forums.php?" + p, {})) for m, p in zip(mods, pins)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one(f"SELECT ft_pinned FROM forum_topics WHERE ft_id = {tid['Hello']}") == "1", "a topic pinned by four clicks at once stays pinned (each used to undo the last)")
    # a moderator without the staff forum: neither read it nor bring it into the open
    sql("INSERT INTO staff_roles (id, name, manage_forums) VALUES (50, 'Forum only', 1)")
    sql("INSERT INTO users_roles (userid, staff_role) VALUES (4, 50)")
    tk3 = re.search(r"tk=([0-9a-f]{32})", p3.get(view)[2]).group(1)
    p3.get(f"/forums.php?act=move&topic={tid['Private office']}&tk={tk3}", {"forum": "5"})
    p3.get(f"/forums.php?act=deletopic&topic={tid['Private office']}&tk={tk3}")
    check(one(f"SELECT ft_forum_id FROM forum_topics WHERE ft_id = {tid['Private office']}") == "6", "a moderator who may not read the staff forum cannot move its topics into the open, or delete them")
    sql("DELETE FROM users_roles WHERE userid = 4")
    sql("DELETE FROM staff_roles WHERE id = 50")
    lone = one("SELECT fp_id FROM forum_posts INNER JOIN forum_topics ON ft_id = fp_topic_id WHERE ft_name = 'Only one'")
    mod.get(f"/forums.php?act=delepost&post={lone}&tk={tk}")
    only = one("SELECT ft_id FROM forum_topics WHERE ft_name = 'Only one'")
    code, _, body = p3.get(f"/forums.php?viewtopic={only or 999999}&lastpost=1")
    check(code == 200 and not any(b in body for b in BAD) and one("SELECT COUNT(*) FROM forum_topics WHERE ft_name = 'Only one'") == "0", "deleting a topic's only post takes the empty topic with it, and its address does not break", text(body))
    sql("UPDATE users SET forumban = 2, fb_reason = '<b>Rude</b>' WHERE userid = 3")
    n = one("SELECT COUNT(*) FROM forum_posts")
    _, _, body = p2.get(view)
    p2.get(reply, {"fp_text": "Still here", "verf": "x"})
    check("Better words" not in body and "Old post" not in body and one("SELECT COUNT(*) FROM forum_posts") == n, "a player banned from the forums can neither read nor post")
    reset_gangs()
    sql("UPDATE users SET fb_reason = ''")


if __name__ == "__main__":
    with Server(int(os.environ.get("MCC_TEST_PORT", 8818))) as srv:
        login(srv, "player1").get("/index.php")
        for part in (pages, permission, joining, vault, wars, running, forums):
            try:
                part(srv)
            except Exception as e:                        # one broken part should not hide the rest
                check(False, f"{part.__name__} ran to the end", repr(e))
    print("\n" + (f"{failed} FAILED" if failed else "all passed"))
    sys.exit(1 if failed else 0)
