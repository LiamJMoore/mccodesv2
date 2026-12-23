#!/usr/bin/env python3
"""People talking to each other: the chat, the mail, and the pages about players.

    python3 tests/v4/talk.py          (needs a fresh game from tools/dev/setup.php)
"""
import html
import json
import os
import re
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NASTY = "<script>alert(1)</script> &#128640; O'Brien \"x\""
NASTY_SHOWN = "&lt;script&gt;alert(1)&lt;/script&gt; &#128640; O&#039;Brien &quot;x&quot;"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def token(s):
    return re.search(r"data-tk='(\w+)'", s.get("/chat.php")[2]).group(1)


def say(s, tk, text, room="all", **more):
    code, _, body = s.get(f"/chat.php?room={room}&json=1", {"tk": tk, "text": text, **more})
    return code, json.loads(body)


def act(s, tk, **fields):
    code, _, body = s.get("/chat.php?room=all&json=1", {"tk": tk, **fields})
    return code, json.loads(body)


def poll(s, after=0, room="all", key="all", more=""):
    return json.loads(s.get(f"/chat.php?after={after}&room={room}&key={key}{more}")[2])


def texts(answer):
    return " ".join(m["html"] for m in answer.get("messages", []))


def together(sessions, request):
    """every session sends its request at the same moment"""
    gate, out = threading.Barrier(len(sessions)), []

    def go(s):
        gate.wait()
        out.append(request(s))
    threads = [threading.Thread(target=go, args=(s,)) for s in sessions]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def outcome(page):
    m = re.search(r"class='outcome.*?</section>", page, re.S)
    return html.unescape(re.sub(r"<[^>]+>", " ", m.group(0))) if m else ""


def chat(a, b, c, admin, more):
    ta, tb, tc, tm = (token(s) for s in (a, b, c, admin))
    code, r = say(a, ta, NASTY)
    check(code == 200 and r["ok"] and NASTY_SHOWN in r["html"], "a message is posted, and comes back escaped, with its emoji", r)
    first = r["id"]
    seen = poll(b)
    check(seen["ok"] and seen["last"] == first and NASTY_SHOWN in texts(seen) and "<script" not in texts(seen), "another player's poll brings it, with no tag in it", seen)
    check(poll(b, first)["messages"] == [], "a poll after that message brings nothing twice")
    check(NASTY_SHOWN in b.get("/chat.php")[2], "the page shows it without any script")
    check(a.get("/chat.php?room=all&json=1", {"text": "no token"})[0] == 403 and one("SELECT COUNT(*) FROM v4_chat") == "1", "without the token nothing is posted")
    check(not say(a, ta, "x" * 301)[1]["ok"] and not say(a, ta, "   ")[1]["ok"], "too long, or empty, is refused")
    check(not say(a, ta, NASTY)[1]["ok"], "saying the same thing again is refused")
    check(Session(a.base).get("/chat.php?after=0&room=all&key=all")[0] in (401, 403, 302), "a stranger who is not logged in reads nothing")

    sql("DELETE FROM events")
    say(b, tb, "hello @player1 are you there")
    say(b, tb, "@player1 answer me")
    check(one("SELECT COUNT(*) FROM events WHERE evUSER = 2") == "1", "@name rings that player's bell, once, not at every message")
    check("viewuser.php?u=2" in texts(poll(c, first)), "and links to them")

    # rooms
    sql("INSERT INTO gangs (gangNAME, gangDESC, gangPREF, gangSUFF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ('Night &amp; Co', 'We do not talk.', 'NC', '', 10, 2, 0, 5, '')")
    gang = one("SELECT MAX(gangID) FROM gangs")
    sql(f"UPDATE users SET gang = {gang} WHERE userid IN (2, 3)")
    say(a, ta, "the plan is tonight", "gang")
    check("the plan is tonight" in texts(poll(b, 0, "gang", f"g{gang}")), "a gang member reads the gang's room")
    r = poll(c, 0, "gang", f"g{gang}")
    check(not r["ok"] and "plan" not in json.dumps(r), "a player outside it does not, whatever the address says", r)
    r = poll(c, 0, "all", f"g{gang}")
    check("plan" not in json.dumps(r), "nor by naming the room's key beside another room", r)
    check(not say(c, tc, "let me in", "gang")[1]["ok"], "nor can they post there")
    plan = one("SELECT id FROM v4_chat WHERE text LIKE 'the plan%'")
    check(not act(c, tc, do="report", id=plan)[1]["ok"], "nor touch a message in it by its number")
    sql("UPDATE users SET gang = 0 WHERE userid = 3")
    check(not poll(b, 0, "gang", f"g{gang}")["ok"], "someone who leaves the gang is out of the room at the next poll")
    say(a, ta, "rain again", "city")
    check("rain again" in texts(poll(b, 0, "city", "c1")), "the city's room is read by who is in it")
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    r = poll(b, 0, "city", "c1")
    check(not r["ok"] and r.get("moved") and "rain" not in json.dumps(r), "and not by who has moved away", r)
    sql("UPDATE users SET location = 1 WHERE userid = 3")

    # bans
    sql("UPDATE users SET mailban = 2, mb_reason = 'spam' WHERE userid = 3")
    check(not say(b, tb, "banned but talking")[1]["ok"], "a player banned from the mail cannot post")
    sql("UPDATE users SET mailban = 0, mb_reason = '', fedjail = 1 WHERE userid = 3")
    check(not say(b, tb, "jailed but talking")[1]["ok"] and one("SELECT COUNT(*) FROM v4_chat WHERE text LIKE '%but talking'") == "0", "nor one in federal jail")
    sql("UPDATE users SET fedjail = 0 WHERE userid = 3")

    # ignore, report, staff
    check(act(c, tc, do="ignore", id=first)[1]["ok"] and "alert(1)" not in texts(poll(c)), "a player who is ignored is not seen")
    check(act(c, tc, do="hear", who=2)[1]["ok"] and "alert(1)" in texts(poll(c)), "until they are heard again")
    check(act(c, tc, do="report", id=first)[1]["ok"] and not act(c, tc, do="report", id=first)[1]["ok"] and one("SELECT COUNT(*) FROM preports WHERE prREPORTED = 2") == "1", "a message is reported once by one player")
    check(not act(b, tb, do="delete", id=first)[1]["ok"] and not act(b, tb, do="mute", id=first, minutes=60)[1]["ok"] and one(f"SELECT gone FROM v4_chat WHERE id = {first}") == "0", "a player who is not staff can neither delete nor mute")
    last = poll(b)["last"]
    logs = int(one("SELECT COUNT(*) FROM stafflog"))
    check(act(admin, tm, do="delete", id=first)[1]["ok"] and first in poll(b, last)["gone"] and "alert(1)" not in texts(poll(b)), "staff delete a message, and open pages are told to drop it")
    r = act(admin, tm, do="mute", id=plan, minutes=60, reason="loud")[1]
    check(not r["ok"], "staff cannot act on a gang's room unless a message there was reported", r)
    rain = one("SELECT id FROM v4_chat WHERE text = 'rain again'")
    check(act(admin, tm, do="mute", id=rain, minutes=60, reason="loud")[1]["ok"] and not say(a, ta, "still here")[1]["ok"], "staff mute a player, who then cannot post")
    check(int(one("SELECT COUNT(*) FROM stafflog")) == logs + 2, "both are in the staff log")
    act(admin, tm, do="unmute", who=2)

    # at once
    sql("DELETE FROM v4_chat")
    out = together(more, lambda s: say(s, s.tk, "only once please"))
    check(one("SELECT COUNT(*) FROM v4_chat WHERE text = 'only once please'") == "1", "the same words from five logins at once are one message", out)
    sql("DELETE FROM v4_chat")
    n = iter(range(100))
    burst = [say(a, ta, f"burst {next(n)}")[1]["ok"] for _ in range(7)]
    check(burst.count(True) == 5, "five messages in ten seconds, then a wait", burst)
    live = json.loads(b.get("/api.php?do=live")[2])
    check(live["data"].get("chat"), "the bell's own request says which rooms have something new", live)


def send(s, tk, **fields):
    return s.get("/mailbox.php", {"tk": tk, "do": "send", **fields})[2]


def mail(a, b, c, admin, more):
    ta, tb, tc = (token(s) for s in (a, b, c))
    sql("DELETE FROM mail")
    sql("UPDATE users SET new_mail = 0")
    page = send(a, ta, to="player2", text=NASTY + "\nsecond line https://example.com/?a=1&b=2")
    check(NASTY_SHOWN + "<br />" in page and "<script>alert" not in page, "a letter is sent by name, and shown back escaped", outcome(page))
    check(one("SELECT new_mail FROM users WHERE userid = 3") == "1", "the other player has one unread")
    check("1 new" in b.get("/mailbox.php")[2] and one("SELECT mail_read FROM mail") == "0", "their list says so, and looking at the list does not read it")
    page = b.get("/mailbox.php?with=2")[2]
    check(NASTY_SHOWN in page and "href='https://example.com/?a=1&amp;b=2'" in page and one("SELECT new_mail FROM users WHERE userid = 3") == "0", "opening the conversation reads it")
    letter = one("SELECT mail_id FROM mail")
    check("id='mail-text'" in b.get("/mailbox.php?action=compose&ID=2")[2], "the old compose link still opens a letter to that player")
    page = send(a, ta, to="nobody of that name", text="hi")
    check("no player called" in outcome(page) and ">hi</textarea>" in page, "a name nobody has is refused, and what was written is kept", outcome(page))
    check("name='to'" in a.get("/mailbox.php?with=2")[2] and one("SELECT COUNT(*) FROM mail") == "1", "there is no writing to yourself")
    send(a, ta, **{"with": "2", "text": "to myself"})
    send(a, "0" * 32, **{"with": "3", "text": "wrong token"})
    a.get("/mailbox.php", {"do": "send", "with": "3", "text": "no token"})
    send(a, ta, **{"with": "3", "text": "y" * 1001})
    send(a, ta, **{"with": "99999", "text": "ghost"})
    check(one("SELECT COUNT(*) FROM mail") == "1", "to yourself, without the token, too long, or to nobody: nothing is sent")

    # somebody else's mail
    a.get(f"/mailbox.php?action=delete&ID={letter}")
    a.get("/mailbox.php?action=delall2")
    a.get(f"/mailbox.php?tk={ta}&do=empty")
    check(one("SELECT COUNT(*) FROM mail") == "1" and one("SELECT COUNT(*) FROM v4_mail_hidden") == "0", "a link deletes nothing")
    for q in ("with=2", "with=3", f"with=2&before={int(letter) + 1}", "", "action=compose&ID=2"):
        check("alert(1)" not in c.get("/mailbox.php?" + q)[2], f"a third player does not see it at mailbox.php?{q}")
    check("alert(1)" not in c.get("/dlarchive.php?a=inbox")[2], "nor in the download")
    c.get("/mailbox.php", {"tk": tc, "do": "delete", "id": letter})
    before = one("SELECT COUNT(*) FROM preports")
    c.get("/mailbox.php", {"tk": tc, "do": "report", "id": letter})
    check(one("SELECT COUNT(*) FROM mail") == "1" and one("SELECT COUNT(*) FROM v4_mail_hidden") == "0" and one("SELECT COUNT(*) FROM preports") == before, "nor can they delete or report it by its number")
    b.get("/mailbox.php", {"tk": tb, "do": "report", "id": letter})
    b.get("/mailbox.php", {"tk": tb, "do": "report", "id": letter})
    check(one("SELECT COUNT(*) FROM preports WHERE prREPORTER = 3 AND prREPORTED = 2") == "1", "the player who got it reports it, once")
    b.get("/mailbox.php", {"tk": tb, "do": "delete", "id": letter})
    check("alert(1)" not in b.get("/mailbox.php?with=2")[2] and "alert(1)" in a.get("/mailbox.php?with=3")[2], "deleting it takes it from one side, not the other")
    check("alert(1)" not in b.get("/dlarchive.php?a=inbox")[2], "and from their download")
    a.get("/mailbox.php", {"tk": ta, "do": "drop", "with": "3"})
    check(one("SELECT COUNT(*) FROM mail") == "0" and one("SELECT COUNT(*) FROM v4_mail_hidden") == "0", "when both sides have deleted it, it is gone")

    # a letter from v2, and one from the game
    sql("INSERT INTO mail (mail_read, mail_from, mail_to, mail_time, mail_subject, mail_text) VALUES (0, 3, 2, 1300000000, 'Old &amp; dusty', 'line one<br />\\nit&#039;s &lt;b&gt;<img src=x onerror=alert(2)>'), (0, 0, 2, 1300000000, 'Notice', 'From the city')")
    page = a.get("/mailbox.php?with=3")[2]
    check("<b>Old &amp; dusty</b>" in page and "line one<br />" in page and "it&#039;s &lt;b&gt;" in page and "onerror" not in page, "a letter from v2 still reads as it did, without any tag")
    check("From the city" in a.get("/mailbox.php?with=0")[2], "and so does a notice from the game")

    sql("DELETE FROM mail")
    out = together(more, lambda s: send(s, s.tk, **{"with": "3", "text": "one copy only"}))
    check(one("SELECT COUNT(*) FROM mail") == "1" and one("SELECT new_mail FROM users WHERE userid = 3") == "1", "the same letter from five logins at once goes once", [outcome(x) for x in out])
    for i in range(12):
        send(a, ta, **{"with": "3", "text": f"letter {i}"})
    check(one("SELECT COUNT(*) FROM mail") == "8", "eight letters in a minute is the most", one("SELECT COUNT(*) FROM mail"))
    b.get("/mailbox.php", {"tk": tb, "do": "ignore", "with": "2"})
    sql("DELETE FROM mail")
    check("not taking mail" in outcome(send(a, ta, **{"with": "3", "text": "please"})) and one("SELECT COUNT(*) FROM mail") == "0", "a player who is ignored cannot write")
    b.get("/mailbox.php", {"tk": tb, "do": "hear", "with": "2"})
    sql("UPDATE users SET mailban = 3, mb_reason = 'spam' WHERE userid = 2")
    page = send(a, ta, **{"with": "3", "text": "banned"})
    check("banned from the mail" in page and one("SELECT COUNT(*) FROM mail") == "0", "a mail ban stops it")
    sql("UPDATE users SET mailban = 0, mb_reason = '' WHERE userid = 2")
    found = json.loads(a.get("/mailbox.php?find=play")[2])
    check([f["name"] for f in found] == ["player2", "player3"] and json.loads(a.get("/mailbox.php?find=%25%25")[2]) == [], "the name box finds players by the start of a name, and a % is only a %", found)


def reading(a, b, c, admin, more):
    ta, tb = token(a), token(b)
    sql("DELETE FROM events")
    sql("INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, UNIX_TIMESTAMP(), 0, 'yours'), (3, UNIX_TIMESTAMP(), 0, 'theirs')")
    sql("UPDATE users SET new_events = 1 WHERE userid = 2")
    page = a.get("/events.php")[2]
    check("yours" in page and "theirs" not in page and one("SELECT new_events FROM users WHERE userid = 2") == "0", "events: your own only, and reading clears the count")
    theirs = one("SELECT evID FROM events WHERE evUSER = 3")
    a.get(f"/events.php?delete={theirs}")
    a.get("/events.php?delall2=1")
    a.get("/events.php", {"do": "all"})
    a.get("/events.php", {"tk": ta, "do": "delete", "id": theirs})
    check(one("SELECT COUNT(*) FROM events") == "2", "events: no link, no missing token and no other player's number deletes one")
    a.get("/events.php", {"tk": ta, "do": "all"})
    check(one("SELECT GROUP_CONCAT(evTEXT) FROM events") == "theirs", "events: deleting all deletes yours")

    sql("INSERT INTO polls (active, question, choice1, choice2, choice3, choice4, choice5, choice6, choice7, choice8, choice9, choice10, hidden) VALUES ('1', 'Open <b>late</b>?', 'Yes', 'No', '', '', '', '', '', '', '', '', 0), ('1', 'Sealed?', 'Aye', 'Nay', '', '', '', '', '', '', '', '', 1), ('0', 'Closed?', 'Left', 'Right', '', '', '', '', '', '', '', '', 0)")
    p, sealed, closed = (one(f"SELECT id FROM polls WHERE question LIKE '{q}%'") for q in ("Open", "Sealed", "Closed"))
    vote = lambda s, tk, poll_id, choice: s.get("/polling.php", {"tk": tk, "poll": poll_id, "choice": choice})[2]
    for bad in ((p, 3), (p, 11), (p, 0), (closed, 1), (9999, 1)):
        vote(a, ta, *bad)
    a.get("/polling.php", {"poll": p, "choice": 1})
    check(one("SELECT SUM(votes) FROM polls") == "0", "polls: an empty or made-up answer, a closed poll, or no token: not counted")
    together(more, lambda s: vote(s, s.tk, p, 1))
    vote(a, ta, p, 2)
    check(sql(f"SELECT voted1, voted2, votes FROM polls WHERE id = {p}") == [["1", "0", "1"]], "polls: one vote from one player, however many arrive at once", sql(f"SELECT voted1, voted2, votes FROM polls WHERE id = {p}"))
    page = vote(a, ta, sealed, 2)
    section = page[page.index("Sealed?"):].split("</section>")[0]
    check("%" not in section and "sealed until" in section, "polls: a sealed poll does not show its count", section)
    sql(f"UPDATE polls SET active = '0', voted2 = 5, votes = 6 WHERE id = {p}")
    page = b.get("/polls_view.php")[2]
    check("No <span class='tag good'>Won</span>" in page and "<b>late" not in page, "polls: a finished one names its winner")
    sql("UPDATE users SET voted = '" + 'a:1:{i:%s;s:1:"1";}' % sealed + "' WHERE userid = 3")
    vote(b, tb, sealed, 1)
    check(one(f"SELECT votes FROM polls WHERE id = {sealed}") == "1", "polls: a vote cast before the upgrade still counts as cast")

    sql("DELETE FROM papercontent")
    sql("INSERT INTO papercontent VALUES ('Big news<script>alert(3)</script>\\nThe rest of it')")
    page = a.get("/newspaper.php")[2]
    check("<h4>Big news" in page and "The rest of it" in page and "<script>alert(3)" not in page, "newspaper: the staff's words are the front page, without tags")
    sql("INSERT INTO announcements VALUES ('Harbour &amp; docks open<br />at noon', UNIX_TIMESTAMP())")
    sql("UPDATE users SET new_announcements = 1 WHERE userid = 2")
    page = a.get("/announcements.php")[2]
    check("Harbour &amp; docks open<br />" in page and ">New</span>" in page and one("SELECT new_announcements FROM users WHERE userid = 2") == "0", "announcements: shown, marked new, and the count cleared")

    for path, want in (("userlist.php?st=0&by=level&ord=DESC", "player3"), ("userlist.php?by=(select 1)&ord=x&st=-5", "player3"), ("userlist.php?st=999999", "player3"), ("usersonline.php", "player1"), ("search.php", "Who are you looking for?"),
                       ("searchname.php?name=layer2", "viewuser.php?u=3"), ("searchname.php?name=%25%25", "Nobody by that name"), ("searchname.php?name=%27%20OR%201%3D1", "Nobody by that name"), ("searchlocation.php?location=1", "player2"),
                       ("searchlocation.php?location=77", "No such city"), ("stafflist.php", "Administrator"), ("stats.php", "How far people get"), ("gangcentral.php", "Night &amp; Co"), ("gangs.php?action=view&ID=99999", "No such gang"),
                       ("halloffame.php?action=respect", "Night &amp; Co"), ("halloffame.php?action=strength&filter=nodon", "player1"), ("halloffame.php?action=1;drop&filter[]=x", "podium"), ("viewuser.php?u=999999", "Nobody by that number"), ("viewuser.php", "Nobody by that number")):
        code, _, page = a.get("/" + path.replace(" ", "%20"))
        check(code == 200 and want in page and "Warning</b>" not in page and "Fatal error" not in page, f"{path.split('?')[0]}: {path.split('?')[1] if '?' in path else 'opens'}")
    b_name = "O'Neil<b>"
    sql("UPDATE users SET username = 'O\\'Neil<b>' WHERE userid = 3")
    leaks = [x for x in ("userlist.php", "usersonline.php", "searchname.php?name=neil", "halloffame.php", "viewuser.php?u=3", "mailbox.php?with=3", "gangs.php?ID=1") if b_name in a.get("/" + x)[2]]
    check(leaks == [], "a name with a tag in it is escaped everywhere", leaks)
    sql("UPDATE users SET username = 'player2' WHERE userid = 3")

    # apply to a gang, report a player
    gang = one("SELECT MAX(gangID) FROM gangs")
    sql("UPDATE users SET gang = 0 WHERE userid = 2")
    a.get(f"/gangs.php?action=apply&ID={gang}", {"application": "no token"})
    check(one("SELECT COUNT(*) FROM applications") == "0", "gangs: no token, no application")
    together(more, lambda s: s.get(f"/gangs.php?action=apply&ID={gang}", {"tk": s.tk, "application": NASTY}))
    check(one("SELECT COUNT(*) FROM applications") == "1" and one(f"SELECT COUNT(*) FROM gangevents WHERE gevGANG = {gang}") == "1", "gangs: five applications at once are one", one("SELECT COUNT(*) FROM applications"))
    sql("DELETE FROM preports")
    together(more, lambda s: s.get("/preport.php", {"tk": s.tk, "player": "3", "report": "He <i>cheats</i>"}))
    check(one("SELECT GROUP_CONCAT(prTEXT) FROM preports") == "He <i>cheats</i>", "reports: five at once are one, kept as typed")
    a.get("/preport.php", {"player": "4", "report": "no token"})
    a.get("/preport.php", {"tk": ta, "player": "2", "report": "myself"})
    a.get("/preport.php", {"tk": ta, "player": "77777", "report": "nobody"})
    check(one("SELECT COUNT(*) FROM preports") == "1" and "value='4'" in a.get("/preport.php?ID=4")[2], "reports: not without the token, on yourself, or on nobody; the link fills in who")

    check("lastip" not in a.get("/viewuser.php?u=3")[2] and "For staff" not in a.get("/viewuser.php?u=3")[2] and "For staff" in admin.get("/viewuser.php?u=3")[2], "profiles: only staff see addresses and notes")
    sql("UPDATE users SET display_pic = 'javascript:alert(1)' WHERE userid = 3")
    check("javascript:alert" not in a.get("/viewuser.php?u=3")[2], "profiles: a picture address that is not one is not shown")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18917))) as srv:
        def login(name, password):
            s = Session(srv.base)
            ok = s.login(name, password)[0]
            s.get("/index.php")               # the first page after an update brings the database up to date
            return s, ok
        (a, ok), (b, _), (c, _), (admin, _) = login("player1", "playerpass1"), login("player2", "playerpass2"), login("player3", "playerpass3"), login("admin", "adminpass1")
        check(ok, "player1 logs in")
        more = [login("player1", "playerpass1")[0] for _ in range(5)]
        for s in more:
            s.tk = token(s)
        for part in (chat, mail, reading):
            part(a, b, c, admin, more)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
