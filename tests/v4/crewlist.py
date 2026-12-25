#!/usr/bin/env python3
"""Finding a gang: the doors and what they say, the three ways in, the list of people looking, the limits, and all of it at once from several browsers."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
DOOR, DESK, POST = "/gangcentral.php", "/gangcentral.php?view=desk", "/gangcentral.php?view=letters"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def said(page):
    m = re.search(r"class='out[^>]*>.*?</(?:div|section)>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0) if m else page[page.find("<h3>"):][:500])


def token(s, do, page):
    """the token of a form on gangcentral.php"""
    m = re.search(r"action='gangcentral\.php\?do=" + do + r"(?:&amp;[^']*)?' [^>]*><input type='hidden' name='verf' value='([^']+)'", s.get(page)[2])
    return m.group(1) if m else ""


def act(s, do, data, page=DOOR):
    return s.get(f"/gangcentral.php?do={do}", dict(data, verf=token(s, do, page)))[2]


def ask(s, gang, text="I can carry things."):
    page = s.get(f"/gangs.php?action=view&ID={gang}")[2]
    m = re.search(r"name='tk' value='([^']+)'", page) or re.search(r"name='tk' value='([^']+)'", s.get("/preport.php")[2])
    return s.get(f"/gangs.php?action=apply&ID={gang}", {"application": text, "tk": m.group(1)})[2]


def together(calls):
    gate, out = threading.Barrier(len(calls)), []

    def go(f):
        gate.wait()
        out.append(f())
    threads = [threading.Thread(target=go, args=(f,)) for f in calls]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def queries(page):
    m = re.search(r"([0-9]+) queries", page)
    return int(m.group(1)) if m else 0


def reset():
    for t in ("gangs", "v4_gang", "v4_gang_letters", "v4_gang_left", "v4_gang_ranks", "v4_gang_posts", "v4_gang_deeds", "v4_gang_ops", "v4_gang_rooms", "v4_resident_gangs", "v4_seekers", "v4_wars", "gangwars", "gangevents", "events", "applications", "blacklist", "preports", "v4_talk_reports", "v4_spies"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, daysingang = 0, money = 1000, level = 10, exp = 0, hospital = 0, jail = 0, laston = UNIX_TIMESTAMP(), new_events = 0")
    # 1 the Reds, led by player2 (userid 3); 2 the Blues, led by the admin (userid 1). player1 (2) and player3 (4) have nobody
    for gid, name, boss, room in ((1, "Reds &amp; Sons", 3, 5), (2, "Blues", 1, 2)):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangPREF, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', '', 'Words', {100 * gid}, {boss}, {boss}, {room}, 0, 0, '')")
        sql(f"INSERT INTO v4_gang (gang, week) VALUES ({gid}, '2020-W01')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")


def card(gang, **v):
    sql(f"UPDATE v4_gang SET {', '.join(f'{k} = {x!r}' for k, x in v.items())} WHERE gang = {gang}")


with Server(int(os.environ.get("MCC_TEST_PORT", 8903))) as srv:
    def login(name, word):
        s = Session(srv.base)
        s.login(name, word)
        return s
    one = login("player1", "playerpass1")
    one.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    boss, two, admin = login("player2", "playerpass2"), login("player3", "playerpass3"), login("admin", "adminpass1")
    mine = [login("player1", "playerpass1") for _ in range(4)]

    print("The doors")
    reset()
    sql("DELETE FROM gangs"); sql("UPDATE users SET gang = 0")
    page = one.get(DOOR)[2]
    check("The street is empty" in page and "creategang.php" in page and "Your name here" in page, "with no gang in the city the page still leads somewhere: your own")
    reset()
    page = one.get(DOOR)[2]
    check(page.index("Blues") < page.index("Reds &amp; Sons") and page.count("<article") == 3 and "No card" in page and "Warning" not in page, "every gang has its front, the most respected first, and a lot to let at the end")
    check(boss.get(DOOR)[2].count("Your gang") >= 1 and "Your name here" not in boss.get(DOOR)[2], "a member finds their own, and no lot")
    sql("INSERT INTO v4_wars (id, a, b, started, state, ended) VALUES (1, 1, 2, 1, 'a', 2), (2, 2, 1, 1, 'b', 2), (3, 1, 2, 1, 'b', 2)")
    page = one.get(DOOR)[2]
    check("Won 2 of 3 wars." in page and "Won 1 of 3 wars." in page, "wars are counted from both sides")
    act(boss, "card", {"door": "ask", "pitch": "We <i>share</i> &#128512;", "level": 12, "hours": "eve", "lang": "fr"}, DESK)
    page = one.get(DOOR)[2]
    check("We &lt;i&gt;share&lt;/i&gt; &#128512;" in page and "Level 12 and up, Evenings, French" in page and "You are 10" in page, "the card is on the door as typed, escaped, with what it asks for", sql("SELECT * FROM v4_gang"))
    names = lambda q: re.findall(r"id='gang-(\d+)'", one.get(DOOR + q)[2])
    check(names("?taking=1") == ["2", "1"] and names("?fit=1") == ["2"], "the filters: who is taking people, a gang that never said among them, and who would take you", (names("?taking=1"), names("?fit=1")))
    sql("UPDATE v4_gang SET open = -1 WHERE gang = 2")
    check(names("?taking=1") == ["1"] and names("?fit=1") == [], "not one that has shut its door", (names("?taking=1"), names("?fit=1")))
    card(1, want_level=10); card(2, open=2)
    check(names("?fit=1") == ["2", "1"] and names("?size=mid") == [] and names("?size=small&sort=wars") == ["1", "2"] and names("?sort=new") == ["2", "1"] and names("?sort=x&size=%27&p=99") == ["2", "1"], "and by size and order; nonsense is ignored",
          [names(q) for q in ("?fit=1", "?size=mid", "?size=small&sort=wars", "?sort=new", "?sort=x&size=%27&p=99")])
    sql("UPDATE gangs SET gangCAPACITY = 1 WHERE gangID = 2")
    check(names("?taking=1") == ["1"] and "No chair free" in one.get(DOOR)[2], "a full gang is not taking people, whatever its card says")
    sql("INSERT INTO v4_resident_gangs (gang, charter, city, made, feud) VALUES (2, 'eels', 1, 1, 2000000000)")
    page = one.get(DOOR)[2]
    check("<ul class='crew-lines'>" in page and "<span>Full</span>" in page and "Level 8, and a strong stomach." not in page, "a residents' gang with nobody who could give up a chair is folded to a line")
    page = one.get(DOOR + "?who=residents")[2]
    check("Residents</b>" in page and "Level 8, and a strong stomach." in page, "a residents' gang is labelled, and its charter is its card")

    reset()
    week, city = php("echo turf_week();"), sql("SELECT cityid, cityname FROM cities ORDER BY cityid LIMIT 1")[0]
    sql("DELETE FROM v3_turf"); sql("DELETE FROM v4_blocks WHERE id > 900000")
    sql(f"INSERT INTO v3_turf (city, gang, week, points) VALUES ({city[0]}, 1, '{week}', 500), ({city[0]}, 2, '{week}', 9)")
    for i in range(3):
        sql(f"INSERT INTO v4_blocks (id, city, userid, racket, memory) VALUES ({900001 + i}, {city[0]}, 3, 'numbers', '')")
    sql("INSERT INTO v4_gang_ops (gang, live, plan, name, state, cut, `by`, made, at) VALUES (2, NULL, 'x', 'x', 'clean', 0, 1, 1, 1), (2, NULL, 'x', 'x', 'flop', 0, 1, 1, 1)")
    got = php("$k = crew_known([['gangID' => 1, 'won' => 0, 'lost' => 0, 'rung' => 0], ['gangID' => 2, 'won' => 0, 'lost' => 0, 'rung' => 0]]); echo json_encode($k);")
    check(f'"known":["Holding {city[1]} this week.","3 blocks in {city[1]}, mostly the numbers."]' in got and '"blocks":3' in got and '"known":["Pulled off a big job together."]' in got, "turf, blocks and big jobs are what a gang is known for, and failed jobs are not", got)
    check(f"Holding {city[1]} this week." in one.get(DOOR)[2], "and the door says it")
    sql("DELETE FROM v3_turf"); sql("DELETE FROM v4_blocks WHERE id > 900000")

    print("The card")
    reset()
    before = sql("SELECT open, pitch FROM v4_gang ORDER BY gang")
    one.get("/gangcentral.php?do=card", {"door": "open", "pitch": "Mine", "verf": "x"})
    boss.get("/gangcentral.php?do=card", {"door": "open", "pitch": "Forged", "verf": "x"})
    check(sql("SELECT open, pitch FROM v4_gang ORDER BY gang") == before, "nobody writes one without the form or the gang")
    sql("UPDATE users SET gang = 1 WHERE userid = 4")
    check('"ok":false' in php("echo json_encode(gang_set_card(1, 4, 'open', 0, '', '', 'Mine'));") and "Taking people in" not in two.get(DOOR)[2], "a member with no say cannot write it, and has no desk")
    sql("INSERT INTO v4_gang_ranks VALUES (5, 1, 'Doorman', 'invite', 0, 0)"); sql("INSERT INTO v4_gang_posts VALUES (4, 1, 5)")
    act(two, "card", {"door": "open", "pitch": "Come in", "level": 1}, DESK)
    check(sql("SELECT open, pitch, card_by FROM v4_gang WHERE gang = 1") == [["2", "Come in", "4"]], "somebody whose rank takes people in can")
    out = [act(boss, "card", dict({"door": "ask", "pitch": "x"}, **bad), DESK) for bad in ({"pitch": ""}, {"pitch": "y" * 121}, {"hours": "tea"}, {"lang": "xx"}, {"level": 9999})]
    check(num("SELECT open FROM v4_gang WHERE gang = 1") == 2 and all("No deal" in x for x in out), "an empty line, a long one, or a choice that is not there is refused")
    check("Report the card" in one.get("/gangs.php?ID=1")[2] and "Take the card down" not in one.get("/gangs.php?ID=1")[2], "somebody outside can report it")
    tk = re.search(r"name='tk' value='([^']+)'", one.get("/gangs.php?ID=1")[2]).group(1)
    one.get("/gangs.php?action=report&ID=1", {"tk": tk}); one.get("/gangs.php?action=report&ID=1", {"tk": tk}); one.get("/gangs.php?action=strike&ID=1", {"tk": tk})
    r = sql("SELECT prREPORTER, prREPORTED, prTEXT FROM preports")
    check(len(r) == 1 and r[0][:2] == ["2", "4"] and "Come in" in r[0][2] and num("SELECT open FROM v4_gang WHERE gang = 1") == 2, "it reaches the staff once, with the words and who wrote them; a player cannot take it down", r)
    tk = re.search(r"name='tk' value='([^']+)'", admin.get("/gangs.php?ID=1")[2]).group(1)
    admin.get("/gangs.php?action=strike&ID=1", {"tk": tk})
    check(sql("SELECT open, pitch FROM v4_gang WHERE gang = 1") == [["0", ""]] and num("SELECT COUNT(*) FROM events WHERE evUSER = 4 AND evTEXT LIKE 'Staff took%'") == 1, "staff can, and whoever wrote it is told")

    print("By letter")
    reset()
    card(1, open=1, pitch="Ask", want_level=11)
    ask(one, 1)
    check(num("SELECT COUNT(*) FROM applications") == 0, "below the level they ask for, no application goes in")
    card(1, want_level=5, open=-1)
    ask(one, 1)
    check(num("SELECT COUNT(*) FROM applications") == 0 and "They are not taking anybody" in one.get("/gangs.php?ID=1")[2], "nor through a shut door")
    card(1, open=1)
    together([lambda s=s: ask(s, 1, "Let me <b>in</b>") for s in mine])
    check(num("SELECT COUNT(*) FROM applications") == 1 and num("SELECT COUNT(*) FROM v4_gang_letters") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 1, "four browsers at once send one, and the president hears of it once")
    page = one.get(POST)[2]
    check("Let me in" in page and "Let me <b>" not in page and "Take it back" in page and "They have your application" in one.get(DOOR)[2], "the player sees it, on the letters and on the door")
    app = num("SELECT appID FROM applications")
    act(two, "unask", {"app": app}, DOOR)
    two.get("/gangcentral.php?do=unask", {"app": app, "verf": token(two, "look", POST)})
    check(num("SELECT COUNT(*) FROM applications") == 1, "nobody else can take it back")
    out = php(f"echo json_encode(crew_unask(4, {app}));")
    check('"ok":false' in out and num("SELECT COUNT(*) FROM applications") == 1, "not even by calling for it by number", out)
    ready = [(s, token(s, "unask", POST)) for s in mine]
    together([lambda s=s, t=t: s.get("/gangcentral.php?do=unask", {"app": app, "verf": t}) for s, t in ready])
    check(num("SELECT COUNT(*) FROM applications") == 0 and one.get(POST)[2].count("Taken back") == 1 and num("SELECT COUNT(*) FROM gangevents WHERE gevTEXT LIKE '%took back%'") == 1, "taken back once")
    check("ask them again in" in ask(one, 1) and num("SELECT COUNT(*) FROM applications") == 0, "and not sent again the same day")
    sql("UPDATE v4_gang_letters SET ended = ended - 90000")
    ask(one, 1)
    app = num("SELECT appID FROM applications")
    page = boss.get("/yourgang.php?action=staff&act2=apps")[2]
    t = re.search(r"act2=apps' [^>]*><input type='hidden' name='verf' value='([^']+)'", page).group(1)
    boss.get("/yourgang.php?action=staff&act2=apps", {"app": app, "what": "decline", "why": "hours", "verf": t})
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%declined%different hours%'") == 1 and "You keep different hours. You can ask again in 3 days." in one.get(POST)[2], "a no comes with its reason, in an event and on the letters", sql("SELECT evTEXT FROM events"))
    check("They said no" in ask(one, 1), "and holds for three days")
    sql("UPDATE v4_gang_letters SET ended = ended - 4 * 86400")
    ask(one, 1); ask(one, 2)
    app = num("SELECT appID FROM applications WHERE appGANG = 1")
    php(f"gang_answer_application(1, 3, {app}, true);")
    check(num("SELECT gang FROM users WHERE userid = 2") == 1 and num("SELECT COUNT(*) FROM applications") == 0 and sql("SELECT gang, state FROM v4_gang_letters WHERE app > 0 ORDER BY id DESC LIMIT 2") == [["2", "gone"], ["1", "yes"]], "a yes lets them in, and the rest of their letters lapse", sql("SELECT * FROM v4_gang_letters"))
    reset()
    for g in range(3, 9):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ({g}, 'Gang {g}', '', 1, 99999, 0, 5, '')")
        out = php(f"echo json_encode(crew_ask(2, {g}, 'Hello'));")
    check(num("SELECT COUNT(*) FROM applications") == 5 and "5 applications waiting" in out, "five at once is the most", out)
    sql("DELETE FROM applications"); sql("UPDATE v4_gang_letters SET state = 'no', ended = 5"); sql("INSERT INTO v4_gang_letters (userid, gang, kind, at, state, ended) SELECT 2, 99, 'ask', UNIX_TIMESTAMP(), 'back', 5 FROM gangs LIMIT 3")
    check("8 times in a day" in php("echo json_encode(crew_ask(2, 8, 'Hello'));"), "and eight in a day")
    reset()
    ask(one, 1)
    php("gang_disband(1, 3);")
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Reds &amp; Sons%broke up%'") == 1 and "The gang broke up." in one.get(POST)[2] and num("SELECT COUNT(*) FROM applications") == 0, "a gang that closes tells whoever was waiting", sql("SELECT evUSER, evTEXT FROM events"))

    print("Through an open door")
    reset()
    card(1, open=2, pitch="Come in", want_level=11)
    check("They want level 11" in one.get(DOOR)[2] and '"ok":false' in php("echo json_encode(crew_walk(2, 1));"), "not below the level")
    card(1, want_level=5)
    check('"ok":false' in php("echo json_encode(crew_walk(2, 2));"), "nor where the door is not open")
    sql("INSERT INTO v4_gang_left (userid, gang, at) VALUES (2, 1, UNIX_TIMESTAMP() - 86400)")
    check("not long ago" in one.get(DOOR)[2] and '"ok":false' in php("echo json_encode(crew_walk(2, 1));"), "nor back in a day after being thrown out")
    sql("DELETE FROM v4_gang_left"); sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED) VALUES (3, 2)")
    check('"ok":false' in php("echo json_encode(crew_walk(2, 1));"), "nor past a president who has them on their black list")
    sql("DELETE FROM blacklist"); sql("UPDATE gangs SET gangCAPACITY = 2 WHERE gangID = 1")
    ready = [(s, token(s, "walk", DOOR)) for s in mine[:3] + [two, login("player3", "playerpass3")]]
    together([lambda s=s, t=t: s.get("/gangcentral.php?do=walk", {"gang": 1, "verf": t}) for s, t in ready])
    check(num("SELECT COUNT(*) FROM users WHERE gang = 1") == 2 and num("SELECT COUNT(*) FROM v4_gang_letters WHERE kind = 'walk'") == 1 and num("SELECT COUNT(*) FROM gangevents") == 1, "two players at five browsers for the last chair: one gets it, once", sql("SELECT userid, gang FROM users WHERE userid < 5"))
    sql("UPDATE users SET gang = 0 WHERE userid IN (2, 4)"); sql("UPDATE gangs SET gangCAPACITY = 9"); card(2, open=2, pitch="x")
    who = num("SELECT userid FROM v4_gang_letters")
    check("one gang already today" in php(f"echo json_encode(crew_walk({who}, 2));"), "one open door a day")

    print("People looking")
    reset()
    check("Nobody on the list tonight" in boss.get(DESK)[2], "an empty list says so")
    act(one, "look", {"after": "war", "hours": "night", "lang": "pl"}, POST)
    check("After wars. Small hours. Polish." in boss.get(DESK)[2] and "Your name is up" in one.get(POST)[2], "a name put up is read by those who take people in")
    act(one, "look", {"after": "<b>", "hours": "night"}, POST)
    check(sql("SELECT after, hours FROM v4_seekers") == [["war", "night"]] and "ask them in" not in two.get(DOOR)[2].lower(), "nothing typed gets on it, and nobody else reads it")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED) VALUES (2, 3)")
    check("Small hours. Polish." not in boss.get(DESK)[2] and '"ok":false' in php("echo json_encode(crew_bid(1, 3, 2));"), "nor do those the player will have nothing to do with")
    sql("DELETE FROM blacklist"); sql("UPDATE v4_seekers SET until = UNIX_TIMESTAMP() - 5")
    check("Small hours. Polish." not in boss.get(DESK)[2] and "Put my name up" in one.get(POST)[2], "it runs out by itself")
    sql("UPDATE v4_seekers SET until = UNIX_TIMESTAMP() + 5000")
    check('"ok":false' in php("echo json_encode(crew_bid(1, 3, 4));"), "somebody who is not on it cannot be asked")
    desks = [login("player2", "playerpass2") for _ in range(4)]
    ready = [(s, token(s, "bid", DESK)) for s in desks]
    together([lambda s=s, t=t: s.get("/gangcentral.php?do=bid", {"who": 2, "verf": t}) for s, t in ready])
    check(num("SELECT COUNT(*) FROM v4_gang_letters WHERE kind = 'bid'") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2") == 1, "asked four times at once, one invitation")
    letter = num("SELECT id FROM v4_gang_letters")
    page = one.get(POST)[2]
    check("They want you" in page and "Somebody wants you" in one.get(DOOR)[2] and '"ok":false' in php(f"echo json_encode(crew_reply(4, {letter}, true));"), "the player can answer it, and nobody else")
    act(boss, "unbid", {"letter": letter}, DESK)
    check("They want you" not in one.get(POST)[2] and '"ok":false' in php(f"echo json_encode(crew_reply(2, {letter}, true));") and "already this week" in php("echo json_encode(crew_bid(1, 3, 2));"), "taken back, it is no good, and there is not another that week")
    sql("DELETE FROM v4_gang_letters")
    php("crew_bid(1, 3, 2); crew_bid(2, 1, 2);")
    a, b = [int(x[0]) for x in sql("SELECT id FROM v4_gang_letters ORDER BY gang")]
    ready = [(s, i, token(s, "reply", POST)) for s, i in zip(mine, (a, b, a, b))]
    together([lambda s=s, i=i, t=t: s.get("/gangcentral.php?do=reply", {"letter": i, "say": "yes", "verf": t}) for s, i, t in ready])
    check(num("SELECT gang FROM users WHERE userid = 2") > 0 and num("SELECT COUNT(*) FROM v4_gang_letters WHERE state = 'yes'") == 1 and num("SELECT COUNT(*) FROM v4_gang_letters WHERE state = 'open'") == 0 and num("SELECT COUNT(*) FROM v4_seekers") == 0,
          "yes to two gangs at once is yes to one, and the name comes off the list", sql("SELECT * FROM v4_gang_letters"))
    sql("UPDATE users SET gang = 0 WHERE userid = 2"); sql("DELETE FROM v4_gang_letters"); sql("UPDATE gangs SET gangCAPACITY = 2 WHERE gangID = 1")
    php("crew_look(2, 'any', '', ''); crew_look(4, 'any', '', ''); crew_bid(1, 3, 2); crew_bid(1, 3, 4);")
    sql("UPDATE users SET gang = 1 WHERE userid = 4")
    out = act(one, "reply", {"letter": num("SELECT id FROM v4_gang_letters WHERE userid = 2"), "say": "yes"}, POST)
    check("The gang is full" in out and num("SELECT gang FROM users WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM v4_gang_letters WHERE userid = 2 AND state = 'open'") == 1, "a yes to a gang that has filled up leaves the invitation as it was", said(out))
    out = act(one, "reply", {"letter": num("SELECT id FROM v4_gang_letters WHERE userid = 2"), "say": "no"}, POST)
    check(num("SELECT COUNT(*) FROM v4_gang_letters WHERE userid = 2 AND state = 'no'") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%said no%'") == 1, "and a no is heard")
    act(one, "unlook", {}, POST)
    check(num("SELECT COUNT(*) FROM v4_seekers WHERE userid = 2") == 0, "a name can be taken down")

    print("Room for a city")
    reset()
    for g in range(3, 20):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ({g}, 'Gang {g}', '', {g}, 1, 0, 5, '')")
        sql(f"INSERT INTO v4_gang (gang, week, open, pitch) VALUES ({g}, '', 2, 'Come and see us')")
    for s, path in ((one, DOOR), (one, DOOR + "?fit=1&p=2"), (one, POST), (one, "/gangs.php?ID=1"), (boss, DOOR), (boss, DESK)):
        s.get(path)
        n = queries(s.get(path)[2])
        check(0 < n <= 24, f"{path} in two dozen queries or fewer", n)
    page = one.get(DOOR)[2]
    check(page.count("<article") == 13 and "Page 1 of 2" in page and "Gang 3<" in one.get(DOOR + "?p=2")[2], "twelve doors to a page")

print("crewlist done" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
