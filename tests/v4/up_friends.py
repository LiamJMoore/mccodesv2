#!/usr/bin/env python3
"""Friends for everybody: asking, what nobody is told, what a member gets besides; and what is between two people: the record, rivals, and a week's peace."""
import os
import re
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
BAD = r"(?:Warning|Notice|Fatal error|Deprecated|Parse error)\b.{0,160}"
PAGE = "/friendslist.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def login(srv, n):
    s = Session(srv.base)
    s.login(f"player{n}", f"playerpass{n}")
    return s


def said(page):
    """what the page says came of it"""
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m[0])).strip() if m else ""


def token(s, page):
    """the token of the form this page has for us (a profile has others)"""
    body = s.get(page)[2]
    want = "name='between'" if "viewuser" in page else "action='friendslist.php'"
    for form in re.findall(r"<form\b.*?</form>", body, re.S):
        if want in form:
            return re.search(r"name='verf' value='([^']+)'", form)[1]
    return "none"


def act(s, page=PAGE, **post):
    return said(s.get(page, {**post, "verf": token(s, page)})[2])


def at_once(jobs):
    """[(session, page, post)], each with its token in hand, all sent at the same moment"""
    ready = [(s, page, {**post, "verf": token(s, page)}) for s, page, post in jobs]
    gate, out = threading.Barrier(len(ready)), []

    def run(s, page, post):
        gate.wait()
        out.append(said(s.get(page, post)[2]))
    ts = [threading.Thread(target=run, args=r) for r in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def clean():
    for t in ("friendslist", "blacklist", "v4_friends", "v4_friend_asks", "v4_friend_prefs", "v4_peace", "events", "attacklogs", "v3_bounties", "gangwars", "v4_heist_crew", "v4_heists", "v4_fights"):
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET friend_count = 0, enemy_count = 0, donatordays = 0, gang = 0, jail = 0, hospital = 0, hp = maxhp, energy = maxenergy, attacking = 0, location = 1, laston = {NOW}, level = 10 WHERE userid IN (2, 3, 4)")


def crowd():
    sql(f"SET sql_mode = ''; REPLACE INTO users (userid, username, login_name, user_level, level, display_pic, staffnotes, hospreason, jail_reason, signedup, laston) SELECT 7100 + seq, CONCAT('Crowd ', seq), CONCAT('crowd', seq), 1, 5, '', '', '', '', 1, {NOW} FROM seq_1_to_40")


def counts():
    return [int(r[0]) for r in sql("SELECT friend_count FROM users WHERE userid IN (2, 3, 4) ORDER BY userid")]


def pairs():
    return sorted((int(a), int(b)) for a, b in sql("SELECT fl_ADDER, fl_ADDED FROM friendslist"))


def events(who):
    return " | ".join(r[0] for r in sql(f"SELECT evTEXT FROM events WHERE evUSER = {who} ORDER BY evID"))


def fought(attacker, attacked, result="won", ago=3600, stole=0, times=1):
    for _ in range(times):
        sql(f"INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES ({attacker}, {attacked}, '{result}', {NOW} - {ago}, {stole}, '')")


def between(s, who):
    """the section on a profile, and the words in it"""
    body = s.get(f"/viewuser.php?u={who}")[2]
    m = re.search(r"<section class='between'.*?<div class='bt-do'>.*?</section>", body, re.S)
    part = m[0] if m else ""
    return part, re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", part))


def forms_gone(part):
    return re.sub(r"name='verf' value='[^']*'", "", re.sub(r"(<time[^>]*>)[^<]*", r"\1", re.sub(r"(datetime|title)='[^']*'", "", part)))


def asking(srv, a, b, c, more_a, more_b):
    print("Asking")
    clean()
    page = a.get(PAGE)[2]
    check("members only" not in page.lower() and not re.search(BAD, page), "the page is open to somebody who is not a member", re.findall(BAD, page))
    out = at_once([(s, PAGE, {"do": "add", "who": "player2"}) for s in more_a])
    check(sum(x.startswith("Asked") for x in out) == 1 and num("SELECT COUNT(*) FROM v4_friend_asks") == 1 and events(3).count("would like to be friends") == 1 and pairs() == [], "asked by name from five browsers at once: one ask, one message, and nobody on a list yet", (out, events(3)))
    page = b.get(PAGE)[2]
    check("fr-asks" in page and "player1" in page, "the other sees who is asking")
    out = at_once([(s, PAGE, {"do": "yes", "who": 2}) for s in more_b])
    check(sum(x.startswith("You are friends Each") or x.startswith("You are friends player1") for x in out) == 1 and pairs() == [(2, 3), (3, 2)] and counts() == [1, 1, 0] and num("SELECT COUNT(*) FROM v4_friends") == 1, "yes from five browsers at once: each on the other's list, once", (out, pairs(), counts()))
    check(events(2).count("said yes") == 1 and num("SELECT COUNT(*) FROM v4_friend_asks") == 0, "and whoever asked hears of it once")
    check("already" in act(a, do="add", who=3) and "own friend" in act(a, do="add", who=2) and "nobody" in act(a, do="add", who="no such name"), "not twice, not yourself, not nobody")
    sql("SET sql_mode = ''; INSERT INTO users (userid, username, login_name, user_level, level, display_pic, staffnotes, hospreason, jail_reason, signedup) SELECT 7001, 'House Fighter', 'hf', 0, 5, '', '', '', '', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE userid = 7001)")
    check("computer-run" in act(a, do="add", who=7001), "nor somebody computer-run")

    entry = one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 2")
    a.get(PAGE, {"do": "remove", "entry": entry, "verf": "wrong"})
    act(b, do="remove", entry=entry)
    check(len(pairs()) == 2, "a forged form removes nobody, and neither does somebody else's entry")
    theirs = one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 3")
    before = events(3) + events(2)
    out = at_once([(s, PAGE, {"do": "remove", "entry": entry}) for s in more_a[:3]] + [(s, PAGE, {"do": "remove", "entry": theirs}) for s in more_b[:3]])
    check(sum("Nobody is told" in x for x in out) == 1 and pairs() == [] and counts() == [0, 0, 0] and events(3) + events(2) == before, "removed by both at once: gone from both lists, counted down once, and nobody is told", (out, counts()))

    for i in range(3):
        clean()
        out = at_once([(a, PAGE, {"do": "add", "who": 3}), (b, PAGE, {"do": "add", "who": 2})])
        check(pairs() == [(2, 3), (3, 2)] and counts() == [1, 1, 0] and sorted(x.split()[0] for x in out) == ["Asked", "You"], f"each asks the other at the same moment, {i + 1} of 3: friends, once", (out, pairs(), counts()))


def told(srv, a, b, c):
    print("What nobody is told")
    clean()
    act(a, do="add", who=3)                             # will be refused
    act(a, do="add", who=4)                             # will not be answered
    act(b, do="no", who=2)
    sent = re.search(r"<section class='fr-sent'>.*?</section>", a.get(PAGE)[2], re.S)[0]
    check(events(2) == "" and "player2" in sent and "player3" in sent and sent.count("Take it back") == 2, "a no is not told, and both asks look as if nobody had answered", sent)
    one_, two_ = (forms_gone(between(a, n)[0]).replace(f"u={n}", "u=N").replace(f"player{n - 1}", "NAME") for n in (3, 4))
    check(one_ == two_ and "up to them" in one_, "the two profiles say the same as well", (one_, two_))
    check(act(a, do="add", who=3) == act(a, do="add", who=4), "and so does asking again")
    check("fr-asks" not in b.get(PAGE)[2] and events(3).count("would like") == 1, "the one who said no is not shown it again")
    act(a, do="back", who=3)
    check(act(a, do="add", who=3).startswith("Asked") and "fr-asks" not in b.get(PAGE)[2] and events(3).count("would like") == 1, "taking it back and asking again does not go round a no", events(3))
    act(a, do="back", who=4)
    act(a, do="add", who=4)
    check(events(4).count("would like") == 1 and "fr-asks" in c.get(PAGE)[2], "asked, taken back and asked again: it is there, with one message")

    clean()
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (3, 2, '')")
    check(act(a, do="add", who=3).startswith("Asked player2 can say yes or no") and events(3) == "" and "fr-asks" not in b.get(PAGE)[2], "somebody on a black list is told what everybody is told, and is not passed on")
    check("black list" in act(b, do="add", who=2), "nobody asks somebody they have on their own black list")
    clean()
    act(a, do="add", who=3)
    act(b, do="yes", who=2)
    b.get("/mailbox.php?with=2")
    sql("UPDATE users SET donatordays = 5 WHERE userid = 3")
    b.form("/blacklist.php", {"do": "add", "who": "2"})
    check(num("SELECT COUNT(*) FROM blacklist") == 1 and pairs() == [] and counts() == [0, 0, 0] and num("SELECT COUNT(*) FROM v4_friends") == 0, "going on a black list ends the friendship, on both sides", (pairs(), counts()))

    clean()
    act(b, do="prefs", about=1)
    check("not taking asks" in act(a, do="add", who=3) and num("SELECT COUNT(*) FROM v4_friend_asks") == 0, "asks can be switched off")
    act(b, do="add", who=2)
    check(act(a, do="add", who=3).startswith("You are friends"), "but not against somebody who asked first")

    clean()
    sql(f"INSERT INTO v4_friend_prefs (userid, day, sent) VALUES (2, CURDATE(), 9)")
    check(act(a, do="add", who=3).startswith("Asked") and "today" in act(a, do="add", who=4) and num("SELECT COUNT(*) FROM v4_friend_asks") == 1, "ten asks a day and no more")
    sql("UPDATE v4_friend_prefs SET day = CURDATE() - INTERVAL 1 DAY")
    check(act(a, do="add", who=4).startswith("Asked"), "and ten more tomorrow")
    sql(f"UPDATE v4_friend_asks SET at = {NOW} - 15 * 86400")
    check("not there any more" in act(b, do="yes", who=2) and pairs() == [], "an ask left for a fortnight is gone")


def old_and_members(a, b, c):
    print("Old lists, and members")
    clean()
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (2, 3, 'owes me <b>'), (3, 2, '')")
    sql("UPDATE users SET friend_count = 1 WHERE userid IN (2, 3)")
    page = a.get(PAGE)[2]
    check("player2" in page and "An old entry of yours" in page and "owes me &lt;b&gt;" in page and "name='comment'" not in page, "an entry from before is there, note and all, for whoever made it")
    check("player1" in b.get(PAGE)[2] and not re.search("has you|in their album", page), "and it does not say whether the other has one")
    act(a, do="remove", entry=one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 2"))
    check(pairs() == [(3, 2)] and counts() == [1, 0, 0], "taking an old one out leaves the other's alone", (pairs(), counts()))
    sql("UPDATE friendslist SET fl_COMMENT = 'kept'")
    act(b, do="add", who=2)
    act(a, do="yes", who=3)
    check(pairs() == [(2, 3), (3, 2)] and counts() == [1, 1, 0] and one("SELECT fl_COMMENT FROM friendslist WHERE fl_ADDER = 3") == "kept", "asking over an old entry keeps it, and what is written on it", (pairs(), counts()))

    e = one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 2")
    check("for members" in act(a, do="dress", entry=e, comment="x", tint=2) and one(f"SELECT fl_COMMENT FROM friendslist WHERE fl_ID = {e}") == "", "notes and mounts are for members")
    sql("UPDATE users SET donatordays = 5 WHERE userid = 2")
    act(a, do="dress", entry=e, comment="<i>pal</i>", tint=2)
    check(sql(f"SELECT fl_COMMENT, fl_TINT FROM friendslist WHERE fl_ID = {e}") == [["pal", "2"]] and "<li class='t2'>" in a.get(PAGE)[2], "a member writes on the back and picks a mount")
    act(a, do="dress", entry=e, comment="pal", tint=99)
    check(one(f"SELECT fl_TINT FROM friendslist WHERE fl_ID = {e}") == "0", "a mount that there is none of is cream")
    check("not in your album" in act(a, do="dress", entry=one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 3"), comment="x"), "and nobody writes in somebody else's album")

    clean()
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (2, 3, 'one'), (2, 3, 'two')")
    sql("UPDATE users SET friend_count = 2 WHERE userid = 3")
    act(b, do="add", who=2)
    act(a, do="yes", who=3)
    act(b, do="remove", entry=one("SELECT fl_ID FROM friendslist WHERE fl_ADDER = 3"))
    check(pairs() == [] and counts() == [0, 0, 0], "somebody who was on an old list twice is counted down twice", (pairs(), counts()))

    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) SELECT 2, 500000 + seq, '' FROM seq_1_to_40")
    check(act(a, do="add", who=3).startswith("Asked"), "accounts that are gone take up no room in an old album")
    clean()
    crowd()
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) SELECT 2, 7100 + seq, '' FROM seq_1_to_40")
    check("full, at 40" in act(a, do="add", who=3), "forty friends for everybody")
    sql("UPDATE users SET donatordays = 5 WHERE userid = 2")
    check(act(a, do="add", who=3).startswith("Asked"), "and more for a member")
    sql("UPDATE users SET donatordays = 0 WHERE userid = 2")
    check("album is full" in act(b, do="yes", who=2) and num("SELECT COUNT(*) FROM v4_friend_asks WHERE state = 'open'") == 1 and num("SELECT COUNT(*) FROM friendslist WHERE fl_ADDER = 2") == 40, "no yes past a full album; the ask waits, and nobody is thrown out of a long one")
    page = a.get(PAGE)[2]
    q = re.search(r"(\d+) queries", page)
    check(page.count("class='fr-face'") == 24 and "And 16 more" in page and page.count("class='pic'") == 40 and int(q[1]) <= 24, "with forty about, the bar has the first of them and says how many more, in 24 queries or fewer", q and q[0])
    sql("DELETE FROM users WHERE userid BETWEEN 7101 AND 7140")


def deleted(srv, a, b):
    print("An account that is deleted")
    clean()
    sql("SET sql_mode = ''; INSERT INTO users (userid, username, login_name, user_level, level, display_pic, staffnotes, hospreason, jail_reason, signedup) VALUES (7002, 'Going Soon', 'gs', 1, 5, '', '', '', '', 1)")
    sql(f"INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (2, 7002, ''), (7002, 2, ''), (7002, 3, '')")
    sql(f"INSERT INTO v4_friends (a, b, at) VALUES (2, 7002, {NOW})")
    sql(f"INSERT INTO v4_friend_asks (asker, target, at) VALUES (7002, 3, {NOW})")
    sql(f"INSERT INTO v4_peace (a, b, state, `by`, at) VALUES (2, 7002, 'ask', 7002, {NOW})")
    sql("UPDATE users SET friend_count = 1 WHERE userid IN (2, 3)")
    yes = {"do": "yes", "who": 7002, "verf": token(b, PAGE)}
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    page = boss.get("/staff_users.php?action=deluser&step=2", {"user": "7002", "verf": re.search(r"step=2.*?name='verf' value='([^']+)'", boss.get("/staff_users.php?action=deluser")[2], re.S)[1]})[2]
    boss.get("/staff_users.php?action=deluser&step=3", {"userid": "7002", "yesorno": "Yes", "verf": re.search(r"step=3.*?name='verf' value='([^']+)'", page, re.S)[1]})
    left = [num(f"SELECT COUNT(*) FROM {t}") for t in ("friendslist", "v4_friends", "v4_friend_asks", "v4_peace")]
    check(num("SELECT COUNT(*) FROM users WHERE userid = 7002") == 0 and left == [0, 0, 0, 0] and counts() == [0, 0, 0], "is out of every album, with what it asked and offered, and the counts come down", (left, counts()))
    check("not there any more" in said(b.get(PAGE, yes)[2]) and pairs() == [], "and a yes that comes too late makes no friend of nobody")


def about(a, b, c):
    print("Who is about, and what to do")
    clean()
    act(a, do="add", who=3)
    act(b, do="yes", who=2)

    def bar():
        m = re.search(r"<section class='fr-bar.*?</section>", a.get(PAGE)[2], re.S)
        return m[0]
    city = one("SELECT cityname FROM cities WHERE cityid = 1")
    x = bar()
    check("viewuser.php?u=3" in x and city in x and "mailbox.php?action=compose&amp;ID=3" in x and "heist.php" in x and "loft.php" not in x and "con.php" not in x, "a friend who is about, where, and only what there is to do", x)
    act(b, do="prefs", asks=1)
    page = a.get(PAGE)[2]
    check("viewuser.php?u=3" not in bar() and "Keeps their hours to themselves" in page and "About now</span>" not in page, "somebody who hides it is not said to be about, nor when they were last")
    act(b, do="prefs", asks=1, about=1)
    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status) VALUES (3, 4, 10, {NOW}, 'open')")
    x = bar()
    check("viewuser.php?u=3" in x and city not in x and "Nobody will say where" in x, "with a price on their head the page does not say where they are", x)
    sql("DELETE FROM v3_bounties")
    sql(f"REPLACE INTO v4_lofts (userid, city, `undo`, seen, opened, door) VALUES (3, 1, '', {NOW}, {NOW}, 'shut')")
    check("loft.php" not in bar(), "a door that is shut is not a place to go")
    sql("UPDATE v4_lofts SET door = 'friends' WHERE userid = 3")
    check("loft.php?u=3" in bar(), "one that is open to friends is")

    check("no crew" in act(a, do="call", who=3), "nobody is called to nothing")
    sql(f"INSERT INTO v4_heists (id, job, leader, city, share, state, log, created, touched) VALUES (901, 'pawn', 2, 1, 'none', 'lobby', '[]', {NOW}, {NOW})")
    sql(f"INSERT INTO v4_heist_crew (heist, role, userid, joined) VALUES (901, 'mastermind', 2, {NOW})")
    x = bar()
    check("not open to them" in act(a, do="call", who=3) and "Call them" not in x and "Open your crew to them" in x, "nor to a crew they could not join, and the page does not offer it", x)
    sql("UPDATE v4_heists SET share = 'city'")
    sql("DELETE FROM events")
    sql("UPDATE users SET jail = 5 WHERE userid = 3")
    x = bar()
    check("Get them out of jail" in x and "Call them" not in x, "somebody in jail is got out first", x)
    sql("UPDATE users SET jail = 0 WHERE userid = 3")
    check("Call them to your crew" in bar() and act(a, do="call", who=3).startswith("Called") and "Lucky Star" in events(3) and "this hour" in act(a, do="call", who=3) and events(3).count("crew") >= 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 1, "a friend is called to a crew, once an hour", events(3))
    check("Only a friend" in act(a, do="call", who=4) and events(4) == "", "and only a friend")
    check("Join their crew" in b.get(PAGE)[2], "who sees the crew on their own page")
    sql("DELETE FROM v4_lofts WHERE userid = 3")


def record(a, b, c):
    print("Between two people")
    clean()
    part, words = between(a, 3)
    check("Nothing yet" in words and "Offer peace" not in words, "between strangers there is nothing, and it says so", words)
    fought(2, 3, stole=250, times=2)
    fought(3, 2, ago=7200)
    fought(3, 2, "lost", ago=9000)
    sql(f"INSERT INTO cashxferlogs (cxFROM, cxTO, cxAMOUNT, cxTIME) VALUES (3, 2, 1200, {NOW} - 500), (3, 2, 300, {NOW} - 400)")
    sql(f"INSERT INTO itemxferlogs (ixFROM, ixTO, ixITEM, ixQTY, ixTIME) VALUES (2, 3, 1, 4, {NOW} - 300)")
    sql(f"INSERT INTO imbuylogs (imbADDER, imbBUYER, imbTIME, imbCONTENT) VALUES (3, 2, {NOW} - 200, '')")
    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status) VALUES (3, 2, 4321, {NOW}, 'open')")
    sql(f"INSERT INTO v4_breakins (burglar, owner, state, scene, at, ended, take) VALUES (2, 3, 'done', '', {NOW}, {NOW}, 8765)")
    part, mine = between(a, 3)
    theirs = between(b, 2)[1]
    check("You came out on top 3" in mine and "player2 did 1" in mine and "player1 did 3" in theirs and "You came out on top 1" in theirs, "the score, the same from both sides", (mine, theirs))
    check("You took $500 off them, in 2 muggings" in mine and "player2 sent you $1,500" in mine and "You sent them 4 things" in mine and "You bought from player2" in mine, "what was taken, sent and bought", mine)
    check("player1 took $500 off you" in theirs and "You sent them $1,500" in theirs and "player1 sent you 4 things" in theirs and "player1 bought from you" in theirs, "and the other side of each", theirs)
    check(all(x not in theirs + mine for x in ("4,321", "8,765", "house", "burgl")), "not a price on a head, nor a burglary", theirs)
    other = c.get("/viewuser.php?u=3")[2]
    check("$500" not in other and "$1,500" not in other, "and nobody else sees any of it")
    check("Rivals" not in mine, "three to one is not a rivalry")
    fought(3, 2, times=1, ago=100)
    check("Rivals" in between(a, 3)[1] and "Rivals" in between(b, 2)[1], "three to two this week is, for both of them")
    sql(f"UPDATE attacklogs SET time = time - 20 * 86400")
    check("Rivals" not in between(a, 3)[1] and "Offer peace" in between(a, 3)[1], "but not once it has gone quiet")
    a.get("/viewuser.php?u=3")                          # what is worked out once a while is worked out
    page = a.get("/viewuser.php?u=3")[2]
    q = re.search(r"(\d+) queries", page)
    check(not re.search(BAD, page) and (q is None or int(q[1]) <= 24), "the profile is whole, in 24 queries or fewer", (re.findall(BAD, page), q and q[0]))
    check("bt-" not in a.get("/viewuser.php?u=2")[2], "your own profile has no such part")
    quiet = a.get("/viewuser.php?u=7001")[2]
    fought(2, 7001)
    part = a.get("/viewuser.php?u=7001")[2]
    check("Between you two" not in quiet and "bt-slate" in part and "name='between'" not in part, "somebody computer-run has a score, and is not asked to be friends or for peace")


def peace(srv, a, b, c, more_a, more_b):
    print("A week's peace")
    clean()
    p3, p2 = "/viewuser.php?u=3", "/viewuser.php?u=2"
    fought(3, 2)
    a.get(p3)
    check("not fought lately" in act(c, p3, between="offer") if "name='between'" in c.get(p3)[2] else False, "no peace between two who have not fought")
    out = at_once([(s, p3, {"between": "offer"}) for s in more_a])
    check(sum(x.startswith("Offered") for x in out) == 1 and events(3).count("days of peace") == 1, "offered from five browsers at once: once, with one message", (out, events(3)))

    def swing(s, who):
        body = s.get(f"/attack.php?ID={who}")[2]
        m = re.search(r"name='verf' value='([^']+)'[^>]*/><input type='hidden' name='do' value='start'", body)
        out = s.get(f"/attack.php?ID={who}", {"do": "start", "verf": m[1] if m else token_fight(s)})[2]
        n = num(f"SELECT COUNT(*) FROM v4_fights WHERE state = 'on'")
        sql("DELETE FROM v4_fights")
        sql("UPDATE users SET attacking = 0, energy = maxenergy, hp = maxhp WHERE userid IN (2, 3, 4)")
        return n, body + out

    def token_fight(s):
        # a page that offers no fight has no token for one: take one from a face-off with somebody else
        body = s.get("/attack.php?ID=4")[2]
        return re.search(r"name='verf' value='([^']+)'[^>]*/><input type='hidden' name='do' value='start'", body)[1]

    check(swing(b, 2)[0] == 1, "an offer stops nothing")
    out = at_once([(s, p2, {"between": "shake"}) for s in more_b])
    left = num("SELECT until - UNIX_TIMESTAMP() FROM v4_peace WHERE a = 2 AND b = 3 AND state = 'on'")
    check(sum(x.startswith("You shake") for x in out) == 1 and 7 * 86400 - 60 < left <= 7 * 86400 and events(2).count("shook on it") == 1, "accepted from five browsers at once: a week, and one message", (out, left, events(2)))
    n1, page = swing(a, 3)
    n2, _ = swing(b, 2)
    check(n1 == 0 and n2 == 0 and "There is peace between you and player2" in page, "neither can start a fight, whatever they send", (n1, n2, page[-900:]))
    check(num("SELECT energy = maxenergy FROM users WHERE userid = 2") == 1 and swing(a, 4)[0] == 1, "it costs nothing to be told, and it is between those two only")
    check("Peace until" in between(a, 3)[1] and "Peace until" in between(b, 2)[1], "both profiles say until when")

    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed, status) VALUES (3, 2, 5000, {NOW}, 'open')")
    check(swing(a, 3)[0] == 0, "a price you have put on them yourself does not get you out of it")
    sql("UPDATE v3_bounties SET placer = 4")
    check(swing(a, 3)[0] == 1 and swing(b, 2)[0] == 0, "somebody else's price comes before it, and only for the one it is on")
    sql("DELETE FROM v3_bounties")
    sql("DELETE FROM gangs WHERE gangID IN (71, 72)")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT, gangSUFF) VALUES (71, 'Ones', '', '', 100, 2, 2, 5, '', ''), (72, 'Twos', '', '', 100, 3, 3, 5, '', '')")
    sql("UPDATE users SET gang = 69 + userid WHERE userid IN (2, 3)")
    check(swing(a, 3)[0] == 0, "being in two gangs changes nothing")
    sql(f"INSERT INTO gangwars (warDECLARER, warDECLARED, warTIME) VALUES (71, 72, {NOW})")
    check(swing(a, 3)[0] == 1, "a war between them does")
    sql("DELETE FROM gangwars")
    sql("UPDATE users SET gang = 0 WHERE userid IN (2, 3)")
    sql("DELETE FROM gangs WHERE gangID IN (71, 72)")
    sql(f"UPDATE v4_peace SET until = {NOW} - 1")
    check(swing(a, 3)[0] == 1 and "Peace until" not in between(a, 3)[1], "after a week it is over by itself")

    print("Peace refused, and both at once")
    clean()
    fought(2, 3)
    act(a, p3, between="offer")
    act(b, p2, between="refuse")
    x = between(a, 3)[1]
    check("The offer stands until" in x and events(2) == "" and "offers 7 days" not in between(b, 2)[1], "a no is not told: the offer runs out by itself", x)
    check("up to them" in act(a, p3, between="offer") if "name='between'" in between(a, 3)[0] else False, "and it cannot be made again before it has")
    check("not there any more" in act(b, p2, between="shake") if "name='between'" in between(b, 2)[0] else False, "nor taken up after a no")
    check(swing(a, 3)[0] == 1, "and there is no peace")
    for i in range(3):
        clean()
        fought(2, 3)
        out = at_once([(a, p3, {"between": "offer"}), (b, p2, {"between": "offer"})])
        check(one("SELECT state FROM v4_peace") == "on" and num("SELECT COUNT(*) FROM v4_peace") == 1 and sorted(x.split()[0] for x in out) == ["Offered", "You"], f"each offers at the same moment, {i + 1} of 3: peace, once", out)
    clean()
    fought(2, 3)
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (3, 2, '')")
    check(act(a, p3, between="offer").startswith("Offered") and events(3) == "" and "offers 7 days" not in between(b, 2)[1], "an offer from somebody on a black list is not passed on, and does not say so")


with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
    a = login(srv, 1)
    a.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    b, c = login(srv, 2), login(srv, 3)
    more_a, more_b = [login(srv, 1) for _ in range(5)], [login(srv, 2) for _ in range(5)]
    asking(srv, a, b, c, more_a, more_b)
    told(srv, a, b, c)
    old_and_members(a, b, c)
    deleted(srv, a, b)
    about(a, b, c)
    record(a, b, c)
    peace(srv, a, b, c, more_a, more_b)
    clean()

print(f"\n{'all good' if not failed else str(failed) + ' failed'}")
sys.exit(1 if failed else 0)
