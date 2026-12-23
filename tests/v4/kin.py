#!/usr/bin/env python3
"""Company (welcome, mentors, coming back), the ladders and catching up, the player API, the players' paper and the year, over HTTP."""
import json
import os
import re
import subprocess
import sys
import threading
import time
import traceback

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
DAY = 86400


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:1100]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "(nothing said)"


def token(s, page):
    return re.search(r"name='tk' value='([^']+)'", s.get(page)[2]).group(1)


def do(s, page, tk_from=None, **post):
    code, headers, body = s.get(page, dict(post, tk=token(s, tk_from or page)))
    assert code in (200, 303) and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def at_once(srv, page, n, tk_from=None, **post):
    """n logins of player1 send the same action at the same moment"""
    ready, out = [], []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s, tk_from or page)))
    gate = threading.Barrier(n)

    def go(s, tk):
        gate.wait()
        out.append(said(s.get(page, dict(post, tk=tk))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def api(s, query, key=None):
    code, headers, body = s.get("/api.php?" + query + (f"&key={key}" if key else ""))
    return code, json.loads(body), headers


def login(srv, n):
    s = Session(srv.base)
    s.login(f"player{n}", f"playerpass{n}")
    s.get("/index.php")
    return s


def company(srv, s):
    sql(f"UPDATE users SET signedup = {NOW} - 2 * {DAY}, level = 1, exp = 0, gang = 0, location = 1, energy = 5, maxenergy = 100, will = 100, money = 50000, crystals = 0 WHERE userid = 2")
    sql(f"UPDATE users SET signedup = {NOW} - 400 * {DAY}, level = 20, laston = {NOW}, money = 50000, crystals = 0, lastip = '198.51.100.3', lastip_login = '198.51.100.3', lastip_signup = '198.51.100.3', email = 'three@example.com' WHERE userid = 3")
    sql("UPDATE users SET email = 'two@example.com' WHERE userid = 2")
    sql("DELETE FROM v3_progress WHERE userid = 2")
    sql("DELETE FROM v4_prompts")
    s.get("/index.php")
    check(num("SELECT COUNT(*) FROM v4_prompts") == 0 and "It is easier with company" not in s.get("/index.php")[2], "a newcomer who has done nothing yet is left alone")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'gym', 4), (2, 'crimes', 3)")
    s.form("/gym.php", {"stat": "Strength", "amnt": "1"})
    s.form("/gym.php", {"stat": "Strength", "amnt": "1"})
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%welcome.php%'") == 1, "after a few deeds they are told about company, once")
    body = s.get("/index.php")[2]
    check("It is easier with company" in body, "and there is one card at home")
    sql("UPDATE events SET evREAD = 1")
    sql("UPDATE users SET new_events = 0")            # with news waiting the bell asks four more
    body = s.get("/index.php")[2]                     # the first page after a while also does the city's chores
    check(int(re.search(r'class="foot">(\d+) queries', body).group(1)) <= 24, "home still takes 24 queries or fewer", re.search(r'class="foot">(\d+) queries', body).group(0))

    mentor = login(srv, 2)
    out, _ = do(s, "/mentors.php", tk_from="/apidocs.php", do="offer", words="I know it all", places=1)
    check("level 10" in out and num("SELECT COUNT(*) FROM v4_mentors WHERE userid = 2") == 0, "a newcomer cannot offer to mentor", out)
    out, _ = do(mentor, "/mentors.php", do="offer", words="<b>Ask me</b> &#128512;", places=9)
    check("between 1 and" in out, "nor can anybody take on nine", out)
    out, _ = do(mentor, "/mentors.php", do="offer", words="<b>Ask me</b>", places=1)
    check("on the list" in out, "somebody who has been around puts their name down", out)
    body = s.get("/welcome.php")[2]
    check("&lt;b&gt;Ask me&lt;/b&gt;" in body and "<b>Ask me" not in body, "their words are shown as words, never as HTML")

    sql("UPDATE users SET lastip_signup = '198.51.100.3' WHERE userid = 2")
    out, body = do(s, "/mentors.php", tk_from="/apidocs.php", do="take", who=3)
    check("cannot take anybody" in out and "Pick them" not in body, "two accounts from one address cannot be paired", out)
    sql("UPDATE users SET lastip_signup = '127.0.0.1', email = 'th.ree+x@example.com' WHERE userid = 2")
    out, _ = do(s, "/mentors.php", tk_from="/apidocs.php", do="take", who=3)
    check("cannot take anybody" in out, "nor two with one mailbox", out)
    sql("UPDATE users SET email = 'two@example.com' WHERE userid = 2")
    out, _ = do(s, "/mentors.php", tk_from="/apidocs.php", do="take", who=2)
    check("cannot take anybody" in out, "nobody mentors themselves", out)
    s.get("/mentors.php", {"do": "take", "who": 3})
    s.get("/mentors.php", {"do": "take", "who": 3, "tk": "nonsense"})
    check(num("SELECT COUNT(*) FROM v4_mentoring") == 0, "nothing happens without the right token")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'crimes', 30) ON DUPLICATE KEY UPDATE amount = 30")
    m = money()
    outs = at_once(srv, "/mentors.php", 5, do="take", who=3)
    check(sum("You have a mentor" in o for o in outs) == 1 and num("SELECT COUNT(*) FROM v4_mentoring WHERE live = 2") == 1, "asked for from five logins at once, there is one mentor", outs)
    check(money() == m and one("SELECT paid FROM v4_mentor_steps WHERE newcomer = 2 AND step = 'crimes'") == "2", "signing up pays nothing, and neither does what was already done")
    check("cannot take anybody" in do(login(srv, 3), "/mentors.php", tk_from="/apidocs.php", do="take", who=3)[0], "a full mentor is not offered")

    sql("UPDATE v3_progress SET amount = 99 WHERE userid = 2 AND stat = 'gym'")
    sql("UPDATE users SET energy = 50 WHERE userid = 2")
    t = money(3)
    s.form("/gym.php", {"stat": "Strength", "amnt": "1"})
    s.form("/gym.php", {"stat": "Strength", "amnt": "1"})
    mentor.get("/mentors.php")
    got = num("SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND wallet = 'money' AND note = 'milestone'")
    check(got == 2000 and money(3) - t == 1500, "a milestone pays the newcomer and the mentor, once each", (got, money(3) - t))
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 3 AND note = 'mentoring'") == 1, "and the ledger says what for")
    sql("INSERT INTO v4_mentor_steps VALUES (2, 'missions', 3, UNIX_TIMESTAMP(), 0)")
    sql("UPDATE users SET lastip = '198.51.100.3' WHERE userid = 3")
    sql("UPDATE users SET lastip_signup = '198.51.100.3' WHERE userid = 2")
    t = money(3)
    mentor.get("/mentors.php")
    check(money(3) == t and one("SELECT paid FROM v4_mentor_steps WHERE newcomer = 2 AND step = 'missions'") == "2", "if the two come to share an address, the mentor's pay stops")
    sql("UPDATE users SET lastip_signup = '127.0.0.1' WHERE userid = 2")
    pair = one("SELECT id FROM v4_mentoring WHERE live = 2")
    out, _ = do(login(srv, 3), "/mentors.php", tk_from="/apidocs.php", do="end", id=pair)
    check("already ended" in out and num("SELECT COUNT(*) FROM v4_mentoring WHERE live = 2") == 1, "a stranger cannot end it", out)
    out, _ = do(s, "/mentors.php", do="ignore", who=3)
    check("mentoring is over" in out and num("SELECT COUNT(*) FROM v4_mentoring WHERE live = 2") == 0 and num("SELECT COUNT(*) FROM blacklist WHERE bl_ADDER = 2 AND bl_ADDED = 3") == 1, "ignoring a mentor ends it too", out)
    check("cannot take anybody" in do(s, "/mentors.php", tk_from="/apidocs.php", do="take", who=3)[0], "and they are not offered again")
    sql("DELETE FROM blacklist")
    out, _ = do(s, "/mentors.php", tk_from="/apidocs.php", do="bar", who=3, on=1)
    check("for staff" in out and one("SELECT barred FROM v4_mentors WHERE userid = 3") == "0", "a player cannot bar anybody", out)

    code, headers, _ = s.get("/prompt.php", {"p": "welcome-off", "tk": token(s, "/index.php")})
    check(code == 303 and "It is easier with company" not in s.get("/index.php")[2], "the card can be put away for good")
    s.get("/prompt.php", {"p": "x' OR 1", "tk": token(s, "/chat.php?room=all")})
    check(num("SELECT COUNT(*) FROM v4_prompts WHERE userid = 2") == 2, "and nothing else can be written there")

    # coming back
    check("not been away" in s.get("/back.php")[2], "somebody who never left has nothing to catch up on")
    sql(f"UPDATE users SET laston = {NOW} - 16 * {DAY}, money = 777 WHERE userid = 2")
    sql(f"REPLACE INTO v3_daily (userid, last_claim, streak, best, claims) VALUES (2, DATE(NOW() - INTERVAL 17 DAY), 6, 6, 6)")
    body = s.get("/index.php")[2]
    check("Good to see you" in body and "16 days" in body and "777" in body, "sixteen days away: one kind card, and nothing is gone")
    page = s.get("/back.php")[2]
    check(page.count("<li><a href='") >= 3 and "carries on from day 6" in page, "three easy things, and the daily streak is still there")
    s.get("/daily.php")
    s.form("/daily.php", {})
    check(one("SELECT streak FROM v3_daily WHERE userid = 2") == "7", "which the next claim carries on", one("SELECT streak FROM v3_daily WHERE userid = 2"))
    s.get("/prompt.php", {"p": "back", "tk": token(s, "/chat.php?room=all")})
    check("Good to see you" not in s.get("/index.php")[2], "and the card closes")


def ladders(srv, s):
    sql("DELETE FROM v4_week_ladder")
    sql("UPDATE users SET energy = 50, level = 4 WHERE userid = 2")
    s.form("/gym.php", {"stat": "Agility", "amnt": "3"})
    check(sql("SELECT band, points FROM v4_week_ladder WHERE userid = 2") == [["0", "3"]], "three sessions in the gym are three points", sql("SELECT * FROM v4_week_ladder"))
    sql("UPDATE users SET level = 5, energy = 50 WHERE userid = 2")
    s.form("/gym.php", {"stat": "Agility", "amnt": "1"})
    check(sql("SELECT band, points FROM v4_week_ladder WHERE userid = 2") == [["0", "4"]], "and a player stays in the band they started the week in")
    body = s.get("/ladders.php")[2]
    check("1st" in body and "Levels 1 to 4" in body, "the page says where they stand")
    # catching up: the middle of the city is far above player1
    sql(f"UPDATE users SET level = 40, laston = {NOW} WHERE userid IN (3, 4)")
    sql("UPDATE userstats SET strength = 90000 WHERE userid IN (3, 4)")
    sql("UPDATE settings SET conf_value = '0:0:0:1' WHERE conf_name = 'engine_middle'")
    s.get("/ladders.php")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_middle'").startswith("40:90"), "the middle of the city is found by itself", one("SELECT conf_value FROM settings WHERE conf_name = 'engine_middle'"))
    body = s.get("/ladders.php")[2]
    check("+25%" in body and "+15%" in body, "a player far below it is shown the whole boost")
    check("No boost" in login(srv, 2).get("/ladders.php")[2], "one who is there gets none")
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    # a new week
    sql("UPDATE v4_week_ladder SET week = '2020-W01'")
    sql("UPDATE settings SET conf_value = '2020-W01' WHERE conf_name = 'engine_week_ladder'")
    threads = [threading.Thread(target=lambda: Session.get(x, "/ladders.php")) for x in [login(srv, 1), login(srv, 2), login(srv, 3)]]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%best week in town%'") == 1, "when the week turns, its best are on the Wire once")


def the_api(srv, s):
    out, body = do(s, "/apidocs.php", do="make", name="", **{"scopes[]": "bars"})
    check("name" in out and num("SELECT COUNT(*) FROM v4_api_keys WHERE userid = 2") == 0, "a key needs a name", out)
    out, body = do(s, "/apidocs.php", do="make", name="<i>Widget</i>", **{"scopes[]": "bars"})
    key = re.search(r"value='([0-9a-f]{40})'", body).group(1)
    check("<i>Widget" not in body and key not in s.get("/apidocs.php")[2] and num(f"SELECT COUNT(*) FROM v4_api_keys WHERE key_hash = '{key}'") == 0, "a key is shown once and never stored")
    out = Session(srv.base)
    code, r, h = api(out, "do=bars", key)
    check(code == 200 and set(r["data"]) == {"energy", "will", "brave", "health"} and h.get("Access-Control-Allow-Origin") == "*", "it reads what it was given", r)
    codes = [api(out, f"do={x}", key)[0] for x in ("stats", "ledger", "inventory", "gang", "profile")]
    check(codes == [403] * 5, "and nothing it was not", codes)
    _, r, _ = api(out, "do=me", key)
    check("bars" in r["data"] and not {"money", "bank", "stats", "gang"} & set(r["data"]) and "money" in r["data"]["withheld"], "do=me leaves out what the key may not read", list(r["data"]))
    check([api(out, f"do={x}", key)[0] for x in ("live", "notifications")] == [403, 403], "the browser's own questions are closed to keys")
    _, r, _ = api(out, "do=player&id=3", key)
    check(not {"money", "stats", "bars", "email", "bank", "lastip", "unread"} & set(r["data"]), "of somebody else it sees what a profile shows", r)
    for q in ("wire&limit=5", "prices&city=1", "wanted", "turf", "calendar", "ladders", "top", "hitlist", "game"):
        code, r, _ = api(out, f"do={q}")
        check(code == 200 and r["ok"] and "@example.com" not in json.dumps(r) and "198.51.100" not in json.dumps(r), f"anybody can ask: {q}", r)
    check(api(out, "do=ledger")[0] == 401 and api(out, "do=ledger", "f" * 40)[0] == 401 and api(out, "do=drop")[0] == 400, "no key, a made-up key and a made-up question are refused")
    if time.time() % 60 > 35:
        time.sleep(60.5 - time.time() % 60)          # the limit is by the clock's minute: ask them all inside one
    codes = [out.get("/api.php?do=game")[0] for _ in range(35)]
    check(codes[-1] == 429, "without a key there is a limit by the minute", codes)
    check(api(out, "do=bars", key)[0] == 200, "which does not touch those who have one")
    code, r, _ = api(s, "do=ledger&limit=500&before=zzz")
    check(code == 200 and 0 < len(r["data"]) <= 100 and all(x["what"] for x in r["data"]), "the statement, at most 100 lines at a time")
    code, r, _ = api(s, "do=gang")
    check(code == 200 and r["data"] == {"gang": None}, "no gang is said plainly", r)
    sql("DELETE FROM gangs WHERE gangID = 77")
    sql("SET sql_mode = ''; INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangCAPACITY, gangPRESIDENT, gangVICEPRES) VALUES (77, 'Lamps &amp; Co', 'x', 'L', 5, 3, 3)")
    sql("UPDATE users SET gang = 77 WHERE userid IN (2, 3)")
    boss = login(srv, 2)
    a, b = api(s, "do=gang")[1]["data"], api(boss, "do=gang")[1]["data"]
    check(a["gang"]["name"] == "Lamps & Co" and "asking_to_join" not in a and "asking_to_join" in b and len(a["members"]) == 2, "a gang's answer goes by rank", (a, b))
    sql("UPDATE users SET gang = 0 WHERE userid IN (2, 3)")
    sql("DELETE FROM gangs WHERE gangID = 77")
    outs = at_once(srv, "/apidocs.php", 7, do="make", name="Many", **{"scopes[]": "bars"})
    check(num("SELECT COUNT(*) FROM v4_api_keys WHERE userid = 2") == 5, "seven keys asked for at once stop at five", outs)
    mine = one("SELECT MIN(id) FROM v4_api_keys WHERE userid = 2")
    do(boss, "/apidocs.php", do="drop", id=mine)
    check(num(f"SELECT COUNT(*) FROM v4_api_keys WHERE id = {mine}") == 1, "nobody can take back somebody else's key")
    do(s, "/apidocs.php", do="drop", id=mine)
    check(api(out, "do=bars", key)[0] == 401, "a key taken back stops working")


def paper(srv, s):
    text = "The bridge is out <script>alert(1)</script> again. " * 8
    sql("UPDATE users SET level = 5, mailban = 0, forumban = 0 WHERE userid = 2")
    out, body = do(s, "/press.php?see=write", do="send", kind="report", title="Bridge", body="Too short")
    check("at least 200" in out and "Too short" in body, "a short piece is refused and kept in the box", out)
    out, _ = do(s, "/press.php?see=write", do="send", kind="report", title="<b>Bridge</b>", body=text)
    check("editor" in out, "a piece goes to the editor's desk", out)
    piece = one("SELECT MAX(id) FROM v4_paper")
    check("is out &lt;script" not in login(srv, 2).get("/press.php")[2], "nobody sees it until it is approved")
    editor = login(srv, 2)
    seal = one(f"SELECT MD5(CONCAT(title, '\\n', body)) FROM v4_paper WHERE id = {piece}")
    out, _ = do(editor, "/press.php", tk_from="/apidocs.php", do="yes", id=piece, seen=seal)
    check("for editors" in out and "desk is for editors" in editor.get("/press.php?see=desk")[2], "somebody who is no editor cannot approve", out)
    do(editor, "/press.php", tk_from="/apidocs.php", do="hire", who=3)
    check(num("SELECT COUNT(*) FROM v4_paper_editors") == 0, "nor make themselves one")
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    boss.get("/index.php")
    do(boss, "/press.php?see=desk", do="hire", who=3)
    do(boss, "/press.php?see=desk", do="hire", who=2)
    out, _ = do(s, "/press.php?see=desk", tk_from="/apidocs.php", do="yes", id=piece, seen=seal)
    check("Another editor" in out, "an editor does not decide on their own piece", out)
    out, _ = do(editor, "/press.php?see=desk", do="yes", id=piece, seen="0" * 32)
    check("not the piece you read" in out, "a decision counts only for the words that were read", out)
    out, _ = do(editor, "/press.php?see=desk", do="no", id=piece, seen=seal, why="")
    check("why" in out and one(f"SELECT state FROM v4_paper WHERE id = {piece}") == "sent", "sending back needs a reason", out)
    body = editor.get("/press.php?see=desk")[2]
    check("&lt;script&gt;" in body and "<script>alert" not in body, "what players write is shown as text")
    do(editor, "/press.php?see=desk", do="yes", id=piece, seen=seal)
    check(one(f"SELECT state FROM v4_paper WHERE id = {piece}") == "approved" and "is out &lt;script" not in s.get("/press.php")[2], "approved, it waits for Monday")
    people = [login(srv, 3), s, editor, boss]
    was = num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND note = 'printed in the paper'")
    sql("UPDATE settings SET conf_value = '2020-W01' WHERE conf_name = 'engine_paper_week'")
    threads = [threading.Thread(target=lambda p=p: p.get("/press.php")) for p in people]
    [t.start() for t in threads]
    [t.join() for t in threads]
    paid = num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND note = 'printed in the paper'")
    check(one(f"SELECT state FROM v4_paper WHERE id = {piece}") == "printed" and paid - was == 1, "on the first page of a new week it is printed, and the writer is paid once, whoever opens it", (was, paid))
    check("is out &lt;script" in s.get("/press.php")[2] and "Bridge" in s.get("/newspaper.php")[2] and "week in figures" in s.get("/press.php")[2], "it is in the paper, with a line on the front page")
    # tips
    sql("UPDATE users SET money = 5000 WHERE userid IN (2, 3)")
    check("wrote it" in do(s, "/press.php", tk_from="/apidocs.php", do="tip", id=piece, amount=500)[0], "a writer cannot tip themselves")
    out, _ = do(editor, "/press.php", do="tip", id=piece, amount=499)
    check(money(3) == 5000 and "amounts" in out, "a tip is one of the amounts on the buttons", out)
    sql("UPDATE v4_paper SET userid = 3 WHERE id = " + piece)
    outs = at_once(srv, "/press.php", 5, tk_from="/apidocs.php", do="tip", id=piece, amount=500)
    check(money() == 4500 and money(3) == 5500, "one tip from each reader, however many times it is pressed", outs)
    out, _ = do(s, "/press.php", tk_from="/apidocs.php", do="report", id=piece)
    check("Reported" in out, "a printed piece can be reported", out)
    do(s, "/press.php", tk_from="/apidocs.php", do="pull", id=piece)
    check("is out &lt;script" not in s.get("/press.php")[2] and one(f"SELECT state FROM v4_paper WHERE id = {piece}") == "pulled", "an editor can take it out")
    sql("UPDATE users SET mailban = 3 WHERE userid = 2")
    check("cannot take anything" in do(s, "/press.php?see=write", tk_from="/apidocs.php", do="send", kind="report", title="x", body=text)[0], "somebody banned from writing cannot write here")
    sql("UPDATE users SET mailban = 0 WHERE userid = 2")
    check(s.get("/press.php?week=2026-W99'")[0] == 200 and s.get("/press.php?week[]=1")[0] == 200, "a made-up edition shows this week's")


def year(srv, s):
    sql("DELETE FROM v4_year")
    sql("DELETE FROM v4_keepsakes")
    sql(f"UPDATE settings SET conf_value = CONCAT('longfrost:', {NOW} + 2 * {DAY}) WHERE conf_name = 'engine_year'")
    event = "longfrost-" + one(f"SELECT YEAR(NOW() + INTERVAL 2 DAY)")
    sql("UPDATE users SET energy = 50, level = 10, money = 5000, crystals = 0 WHERE userid = 2")
    s.form("/gym.php", {"stat": "Guard", "amnt": "5"})
    check(sql(f"SELECT a, b FROM v4_year WHERE event = '{event}' AND userid = 2") == [["5", "0"]], "work done during an event counts towards it", sql("SELECT * FROM v4_year"))
    out, _ = do(s, "/year.php", tk_from="/apidocs.php", do="collect")
    check("Nothing to collect" in out and money() == 5000, "not enough work, nothing to collect", out)
    sql("UPDATE v4_year SET a = 60, b = 3")
    body = s.get("/index.php")[2]
    check("The Long Frost" in body and "Collect" in body, "home says there is something to collect")
    s.get("/year.php", {"do": "collect"})
    check(money() == 5000, "nothing happens without the token")
    outs = at_once(srv, "/year.php", 6, tk_from="/apidocs.php", do="collect")
    check(money() == 5000 + 15000 and num("SELECT crystals FROM users WHERE userid = 2") == 3 and num("SELECT COUNT(*) FROM v4_keepsakes") == 1, "half of each is enough, and six logins at once collect once", outs)
    check("A snow globe" in s.get("/year.php")[2], "the keepsake is on the shelf")
    sql(f"UPDATE settings SET conf_value = 'off' WHERE conf_name = 'engine_year'")
    check("Staff have stopped" in s.get("/year.php")[2], "staff can stop the year")
    # their own day
    sql("DELETE FROM v4_prompts")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP(NOW() - INTERVAL 2 YEAR) - 3600, laston = {NOW}, money = 0, crystals = 0 WHERE userid = 2")
    check("2 years in this town" in s.get("/index.php")[2], "two years in town is noticed")
    outs = at_once(srv, "/year.php", 6, tk_from="/year.php", do="mine")
    check(money() == 20000 and num("SELECT crystals FROM users WHERE userid = 2") == 10, "and pays once a year, however many ask", outs)
    check("Nothing to collect" in do(login(srv, 3), "/year.php", tk_from="/apidocs.php", do="mine")[0], "a first year has to be lived first")
    s.get("/prompt.php", {"p": "year-off", "tk": token(s, "/year.php" if "name='tk'" in s.get("/year.php")[2] else "/apidocs.php")})
    check(num("SELECT COUNT(*) FROM v4_prompts WHERE prompt = 'year-off'") == 1, "the year's card can be put away for good")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_year'")


def main():
    r = subprocess.run(["php", "tests/v4/kin_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print(r.stdout.rstrip())
    check(r.returncode == 0, "the calendar and the curves hold", r.stdout + r.stderr)
    with Server(int(os.environ.get("MCC_TEST_PORT", 8822))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = 'off' WHERE conf_name = 'engine_year'")
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        for part in (company, ladders, the_api, paper, year):
            try:
                part(srv, s)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e) + traceback.format_exc()[:900])
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
