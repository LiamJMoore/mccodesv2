#!/usr/bin/env python3
"""LMCodes: coming back, with real people first: the bell, the login page, home, events.php, back.php and what the city did (engine/mods/Notify.php,
Home.php, Affairs.php, CityDigest.php).  python3 tests/v4/real_back.py  (needs a fresh game from tools/dev/setup.php)"""
import html
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
DAY = 86400
NOW = "UNIX_TIMESTAMP()"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def one(q):
    return sql(q)[0][0]


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def plain(part):
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", part)))


def order(text, *words):
    """whether they are all there, in that order"""
    at = [text.find(w) for w in words]
    return -1 not in at and at == sorted(at)


def page(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def event(text, ago, read=0):
    text = text.replace("'", "\\'")
    sql(f"INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, {NOW} - {ago}, {read}, '{text}')")


def count():
    sql("UPDATE users SET new_events = (SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evREAD = 0), new_mail = (SELECT COUNT(*) FROM mail WHERE mail_to = 2 AND mail_read = 0) WHERE userid = 2")


def away(seconds):
    sql(f"UPDATE users SET laston = {NOW} - {seconds} WHERE userid = 2")


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    check(php("for ($n = 0; $n < 6; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents`');") == "6", "six residents have moved in")
    npc = sql("SELECT userid, username FROM users WHERE username LIKE '%(resident)' ORDER BY userid LIMIT 6")
    sql(f"UPDATE users SET level = 7, signedup = {NOW} - 90 * {DAY}, gang = 0 WHERE userid IN (2, 3, 4)")
    s = Session(srv.base)
    check(s.login("player1", "playerpass1")[0], "logged in")
    s.get("/index.php")
    for t in ("events", "mail", "v4_wire", "v4_resident_news", "v4_chat", "v4_chat_seen", "v4_away", "v3_bounties", "attacklogs", "v3_ledger"):
        sql(f"DELETE FROM {t}")
    p2, p3 = (one(f"SELECT username FROM users WHERE userid = {i}") for i in (3, 4))
    link = lambda i, name: f"<a href='viewuser.php?u={i}'>{name}</a>"
    sold = lambda i, name, n, price, where="the market": f"{link(i, name)} bought your Black Coffee x{n} from {where} for {price}."

    print("Whose doing it was")
    rank = lambda *texts: json.loads(php("echo json_encode(array_map(fn ($t) => event_rank($t, 2), json_decode(" + repr(json.dumps(texts)) + ", true)));"))
    npc_id, npc_name = npc[0]
    texts = [f"{link(3, p2)} attacked you and lost.", f"{link(npc_id, npc_name)} attacked you and lost.", "A barrel is ready.", sold(npc_id, npc_name, 2, "$1,200"), sold(3, p2, 2, "$1,200"),
             f"{link(npc_id, npc_name)} bought 3 x Brick from your stall for $90.", f"{link(2, 'player1')} is you.", sold(npc_id, npc_name, 1, "4 crystals"), f"{link(npc_id, npc_name)} and {link(3, p2)} had words."]
    got = rank(*texts)
    check(got == [0, 1, 1, 2, 0, 2, 1, 2, 0], "a player's doing, nobody's, and a resident's shopping are told apart", got)
    got = php("echo event_sales(array_map(fn ($t) => ['text' => $t], json_decode(" + repr(json.dumps([texts[3], texts[5], texts[7]])) + ", true)));")
    check(got == "Residents bought 6 of your things for $1,290 and 4 crystals.", "what they bought is one line, with the right sum", got)

    print("The bell, the login page and home")
    event(f"{link(3, p2)} attacked you and left you lying outside the hospital.", 5 * DAY)
    event(f"{link(4, p3)} sent you $500.", 4 * DAY)
    event("Hollis Wash had not seen you for two days and has given up your post. You were paid $90 for the last of it.", 3 * DAY)
    for i, (rid, name) in enumerate(npc):
        event(sold(rid, name, 2, f"$1,00{i}"), 2 * DAY - i * 3600)
    sql(f"INSERT INTO mail (mail_read, mail_from, mail_to, mail_time, mail_subject, mail_text) VALUES (0, 4, 2, {NOW} - {DAY}, 'Come <b>round</b>', 'x'), (0, 4, 2, {NOW} - {2 * DAY}, 'Older', 'x')")
    sql(f"INSERT INTO v4_chat (room, kind, userid, at, text) VALUES ('all', 0, 3, {NOW} - 4000, 'You <i>settling</i> in?')")
    sql(f"INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status, ends) VALUES (2, 4, 20000, 0, {NOW} - 1000, 'open', {NOW} + 900000), (2, 3, 700, 1, {NOW} - 1000, 'open', {NOW} + 900000)")
    sql(f"INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES (3, 2, 'won', {NOW} - {5 * DAY}, 0, ''), (3, 2, 'won', {NOW} - {4 * DAY}, 0, ''), (4, 2, 'lost', {NOW} - {4 * DAY}, 0, ''), ({npc_id}, 2, 'won', {NOW} - {4 * DAY}, 0, ''), (4, 2, 'won', {NOW} - {40 * DAY}, 0, '')")
    count()
    j = json.loads(s.get("/api.php?do=notifications")[2])["data"]
    said = [i["text"] for i in j["items"]]
    check(j["events"] == 9 and j["mail"] == 2 and j["total"] == 11, "every one of them is counted", j)
    check(len(said) == 6 and "Come round" in said[0] and "Older" in said[1] and "$500" in said[2] and "attacked you" in said[3] and "given up your post" in said[4] and said[5] == "Residents bought 12 of your things for $6,015.", "the bell: players first, however long ago, and six sales are the last line", said)
    away(8 * DAY)
    body = s.get("/loggedin.php")[2]
    news = plain(re.search(r"<ul class='news'>.*?</ul>", body, re.S).group(0))
    check(order(news, "wrote to you: Come round", "sent you $500", "attacked you", "in the chat: \"You <i>settling</i> in?\" Answer", "given up your post", "Residents bought 12"), "the login page: who wrote, what they did, what was said in the chat, and the sales last", news)
    check("Older" not in news and "mailbox.php?with=4" in body and "chat.php?room=all'>Answer" in body and "<i>settling" not in body, "one line for each who wrote, with a way to answer, and nothing they typed is HTML")
    check(re.search(r"<b>\d+</b> of 3 players", body) is not None or "of " + one("SELECT COUNT(*) FROM users WHERE user_level <> 0") + " players" in body, "a rank says out of how many, and counts players alone", re.findall(r"Where you stand.{0,200}", body, re.S))
    check(queries(body) <= 24, "within the budget", queries(body))
    check("<a href='back.php'>How you stand</a>" in body.split("</p>")[0] + page(body), "and the way to how they stand is there, though something is waiting", page(body)[:400])
    home = s.get("/index.php")[2]
    card = re.search(r"<div class='home-slot'>.*?</section>", home, re.S).group(0)
    check("back.php" in card and home.count("How you stand") == 1, "as it is on the first card at home", plain(card))
    feed = plain(re.search(r"<section class='feed'>.*?</section>", home, re.S).group(0))
    check(order(feed, "wrote to you", "sent you $500", "attacked you", "in the chat", "given up your post") and "bought" not in feed, "home, with five lines, the same", feed)
    check("of " + one("SELECT COUNT(*) FROM users WHERE user_level <> 0") + "</dd>" in home and queries(home) <= 24, "and its rank is among players", queries(home))

    print("How they stand")
    body = s.get("/back.php")[2]
    needs, rest = page(body).split("What it cost you")
    check("Nothing is waiting on you" not in body and order(plain(needs), f"{p3} wrote to you", "Come round And 1 more before it", "There is a price on your head", "$20,700") and "mailbox.php?with=4" in needs, "a letter and a price on their head are what needs them", plain(needs))
    check(p3 in needs.split("price on your head")[1] and "somebody who gave no name" in needs and p2 not in needs, "who put it there is named, unless they asked not to be", plain(needs))
    lost = plain(rest.split("Still yours")[0])
    check(f"{p2} came for you and won twice." in lost and f"{p3} came" not in lost and "Residents came for you and won." in lost and "given up your post" in lost and "Nothing. No" not in lost, "who beat them while they were out, and the post that went", lost)
    check(body.count("price on your head") == 1 and "in the chat" in plain(rest) and "came for you.</span>" not in rest, "and nothing is asked for twice")
    check(queries(body) <= 24, "within the budget", queries(body))
    sql(f"INSERT INTO v3_loans (userid, principal, repaid, taken, due, chased) VALUES (2, 10000, 0, {NOW} - {9 * DAY}, {NOW} + {DAY}, 0)")
    sql(f"INSERT INTO v4_mortgages (userid, deed, borrowed, owed, since, due, missed, state, at) VALUES (2, 0, 100000, 90000, {NOW} - {DAY}, {NOW} + {2 * DAY}, 2, 'on', 1)")
    body = s.get("/back.php")[2]
    check(order(plain(body), "wrote to you", "The loan shark", "mortgage payment") and queries(body) <= 24, "with a loan and a mortgage besides, people still come first and the budget holds", queries(body))
    sql("DELETE FROM v3_loans; DELETE FROM v4_mortgages")

    print("The chat, when there is nothing new")
    line = lambda: "in the chat: " in s.get("/index.php")[2]
    check(line(), "it is said until it is read")
    s.get("/chat.php?room=all")
    check(not line(), "and not after")
    sql(f"INSERT INTO v4_chat (room, kind, userid, at, text) VALUES ('all', 0, 2, {NOW}, 'mine')")
    check(not line(), "nor are their own words")
    sql(f"INSERT INTO v4_chat (room, kind, userid, at, text) VALUES ('all', 0, 3, {NOW}, 'again')")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (2, 3, '')")
    check(not line(), "nor those of somebody they ignore")
    sql("DELETE FROM blacklist")
    check(line(), "but somebody else's are")
    sql(f"INSERT INTO v4_chat (room, kind, userid, at, text) VALUES ('all', 0, 4, {NOW}, 'honest words'), ('all', 0, 3, {NOW}, 'buy gold at my site')")
    for bar in ("fedjail", "mailban"):
        sql(f"UPDATE users SET {bar} = 5 WHERE userid = 3")
        body = s.get("/index.php")[2]
        check("buy gold" not in body and "honest words" in body, f"nor what somebody under {bar} said last: it is the line before it")
        sql(f"UPDATE users SET {bar} = 0 WHERE userid = 3")
    check("buy gold" in s.get("/index.php")[2], "which is only so while they are barred")
    sql(f"UPDATE v4_chat SET at = {NOW} - {4 * DAY}")
    check(not line(), "unless it was days ago")

    print("Events")
    body = page(s.get("/events.php?by=players")[2])
    check(body.count("class='new real'") == 2 and "Residents bought" not in body and "given up" not in body and "Delete every event" not in body, "what players did, by itself", plain(body))
    count_before = one("SELECT COUNT(*) FROM events WHERE evUSER = 2")
    sql("UPDATE events SET evREAD = 0 WHERE evUSER = 2")
    # all of the sales on one day, whatever the hour is now
    sql(f"UPDATE events SET evTIME = {NOW} - {2 * DAY} WHERE evTEXT LIKE '%from the market%'")
    count()
    body = page(s.get("/events.php")[2])
    fold = re.search(r"<details class='ev-sales'>.*?</details>", body, re.S)
    check(fold is not None and "Residents bought 12 of your things for $6,015." in fold.group(0) and fold.group(0).count("name='id'") == 6 and body.count("Residents bought") == 1, "a day's sales are one line that opens, and each can still be deleted", body[-900:])
    check(body.count("class='new real'") == 2 and "From players <small>2</small>" in body, "and a player's doing is marked", re.findall(r"<nav class='tabs'.*?</nav>", body))
    tk = re.search(r"name='tk' value='([^']+)'", body).group(1)
    eid = one("SELECT evID FROM events WHERE evTEXT LIKE '%sent you $500%'")
    check("action='events.php?by=players&amp;p=1'" in s.get("/events.php?by=players")[2] and p2 in page(s.get("/events.php?by=players&p=1", {"tk": tk, "do": "delete", "id": eid})[2]) and one("SELECT COUNT(*) FROM events WHERE evUSER = 2") == str(int(count_before) - 1), "deleting one there leaves them there")
    sql("DELETE FROM events WHERE evTEXT NOT LIKE '%from the market%'")
    check("Nothing from other players" in s.get("/events.php?by=players")[2] and "By=" not in s.get("/events.php?by=nonsense")[2] and "class='tabs'" not in page(s.get("/events.php")[2]), "no tabs where there is nothing to choose between")
    feed = plain(re.search(r"<section class='feed'>.*?</section>", s.get("/index.php")[2], re.S).group(0))
    check(feed.count("Residents bought 12") == 1 and "Black Coffee" not in feed, "sales that have been read are one line on the home page too", feed)

    print("One rule for whose doing it was")
    sql("DELETE FROM events")
    texts = [f"Your bounty of $5,000 on {link(npc_id, npc_name)} was collected by {link(3, p2)}.", f"{link(npc_id, npc_name)} attacked you and lost.", f"{link(2, 'player1')} and {link(npc_id, npc_name)} had words.", f"{link(22, 'Two of Them')} sent you $1.", "A barrel is ready.",
             f"{link(npc_id, 'The Lot (residents)')} came round."]
    for i, t in enumerate(texts):
        event(t, 1000 + i)
    got = php("echo implode(',', array_map(fn ($r) => (int)$r['r'] . (int)(event_rank($r['t'], 2) === 0), $db->all('SELECT `evTEXT` AS `t`, ' . event_real_sql(2) . ' AS `r` FROM `events` ORDER BY `evTIME` DESC')));")
    check(got == "11,00,00,11,00,00", "the database and event_rank() agree about each", got)
    body = page(s.get("/events.php?by=players")[2])
    check("From players <small>2</small>" in body and "was collected by" in body and body.count("real'") == 2, "so what is marked as a player's is under From players", plain(body))
    sql("DELETE FROM events")
    for i in range(41):
        event("A barrel is ready.", 10 + i)
    event(texts[0], 9 * DAY)
    got = php("echo events_ranked(array_filter(notify_waiting(2), fn ($r) => $r['type'] === 'event'))[0]['text'];")
    check("was collected by" in got, "and no number of other events keeps it from the bell", got)
    sql("DELETE FROM events")

    print("A person who did something for them is named")
    sql("UPDATE users SET money = 900000, level = 20 WHERE userid IN (2, 3)")
    said = lambda who: one(f"SELECT COALESCE(MAX(evTEXT), '') FROM events WHERE evUSER = {who} AND evID = (SELECT MAX(evID) FROM events WHERE evUSER = {who})")
    p1 = one("SELECT username FROM users WHERE userid = 2")
    firm = php("$r = firm_open(3, 'cart', 'Red Hots'); echo is_array($r) ? $r['id'] : $r;")
    news = sql("SELECT userid, text FROM v4_wire WHERE text LIKE 'opened %'")
    check(news == [["3", "opened Red Hots, a hot dog cart, and is looking for people"]], "a player's hot dog cart is news, in the words of a resident's", news)
    check("Red Hots" in plain(re.search(r"<section class='wire-home'>.*?</section>", s.get("/index.php")[2], re.S).group(0)), "and stands on the home page of others")
    post, wage = php(f"$f = firm_get({firm}); $p = array_key_first(array_filter(firm_places($f['kind'], $f['size']))); echo $p, ' ', intdiv(MCC_FIRMS['cart']['posts'][$p][4], 2);").split()
    php(f"firm_ask(2, {firm}, '{post}', {wage});")
    check(said(3).startswith(link(2, p1) + " wants to work at Red Hots."), "who wants to work there", said(3))
    php(f"firm_take_on(firm_get({firm}), 3, (int)$db->value('SELECT `id` FROM `v4_firm_asks` WHERE `userid` = 2'), {wage});")
    check(said(2).startswith(link(3, p2) + " took you on at Red Hots as "), "who took them on", said(2))
    php(f"$f = firm_get({firm}); firm_crew_change($f, 'raise', 2, {wage} + 1);")
    check(said(2).startswith(link(3, p2) + " raised your wage at Red Hots to "), "who raised their wage", said(2))
    sql("DELETE FROM v4_firm_staff")
    php(f"firm_invite(firm_get({firm}), 3, '{p1}', '{post}', {wage});")
    check(said(2).startswith(link(3, p2) + " offers you ") and "at Red Hots" in said(2), "who offers them a post", said(2))
    sql("INSERT INTO gangs (gangNAME, gangDESC, gangPREF, gangSUFF, gangMONEY, gangCRYSTALS, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangCRIME, gangCHOURS, gangAMENT) VALUES ('The Real Ones', '', '', '', 5000, 0, 100, 3, 3, 5, 0, 0, '')")
    gang = one("SELECT MAX(gangID) FROM gangs")
    sql(f"UPDATE users SET gang = {gang} WHERE userid = 3; INSERT INTO applications (appUSER, appGANG, appTEXT) VALUES (2, {gang}, 'please')")
    php(f"gang_answer_application({gang}, 3, (int)$db->value('SELECT MAX(`appID`) FROM `applications`'), true);")
    check(f"to join The Real Ones was accepted by {link(3, p2)}." in said(2), "who let them into a gang", said(2))
    php(f"gang_pay({gang}, 3, 2, 100, 0);")
    check(said(2) == f"You were given $100 from your gang by {link(3, p2)}.", "and who gave them money from its vault", said(2))
    body = page(s.get("/events.php?by=players")[2])
    check(body.count("real'") == 5, "all five are under From players", plain(body))
    sql(f"UPDATE users SET gang = 0 WHERE userid IN (2, 3); DELETE FROM gangs WHERE gangID = {gang}; DELETE FROM v4_firm_asks; DELETE FROM v4_firms; DELETE FROM v4_wire; DELETE FROM events; UPDATE users SET level = 7 WHERE userid IN (2, 3)")
    count()

    print("The first page of a day, and the order of home")
    sql("DELETE FROM v3_missions WHERE userid = 2; DELETE FROM v4_prompts WHERE userid = 2 AND prompt = 'new-face'")
    body = s.get("/index.php")[2]
    check(queries(body) <= 24 and one("SELECT COUNT(*) FROM v3_missions WHERE userid = 2") == "3" and body.count("href='missions.php'") >= 3, "the day's missions are dealt within the budget", queries(body))
    sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('level', 4, 0, 'reached level 5', {NOW} - 60)")
    php(f"$db->run(\"INSERT INTO `v4_tales` (`kind`, `src`, `ref`, `at`, `weight`, `who`, `head`, `body`, `watch`) VALUES ('climb', 'n', 999999, ?, 90, ?, 'A resident climbs', 'Up they went.', '')\", [time(), {npc_id}]);")
    body = s.get("/index.php")[2]
    check(order(page(body), "class='feed'", "reached level 5", "st-card"), "what happened to them, what players did, and only then the story of the day", re.findall(r"class='(?:feed|wire-home|st-card)'", body))
    away(5 * 3600)
    body = s.get("/loggedin.php")[2]
    check(order(page(body), "reached level 5", "to catch up on"), "and the same after logging in")
    sql("DELETE FROM v4_tales; DELETE FROM v4_wire")

    print("What the city did")
    sql("DELETE FROM mail")
    count()
    sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('arrival', 3, 0, 'is new in town', {NOW} - 7000), ('level', 4, 0, 'reached level 5', {NOW} - 6000), ('event', 0, 0, 'Rain.', {NOW} - 100)")
    for i, (rid, name) in enumerate(npc):
        sql(f"INSERT INTO v4_resident_news (at, kind, a, b, big, text) VALUES ({NOW} - {900 - i}, 'jail', {rid}, 0, 2, 'is in a cell, number {i}')")
    sql(f"INSERT INTO v4_resident_bonds (resident, userid, at) VALUES ({npc[0][0]}, 2, {NOW})")
    away(5 * 3600)
    body = s.get("/loggedin.php")[2]
    d = re.search(r"<section class='digest'>.*?</section>", body, re.S).group(0)
    check(order(plain(d), f"{p2} has got off the train. Say hello", "reached level 5", "Rain.", "Among the residents") and "mailbox.php?with=3'>Say hello" in d, "who is new, by name and with a way to greet them, then players, then the city, then residents", plain(d))
    check(d.count("is in a cell") == 1 and "number 0" in d, "one cell is enough, and it is that of somebody they know", plain(d))
    full = s.get("/wire.php?since=" + re.search(r"since=(\d+)", d).group(1))[2]
    check(full.count("is in a cell") == 2 and "number 0" in full and order(plain(page(full)), "off the train", "reached level 5", "The city", "Rain.", "Among the residents"), "and two on the page that has all of it", plain(page(full)))
    names = php("echo strip_tags(digest_arrivals([3 => 'Dot', 4 => 'Nell', 5 => 'Finch', 6 => 'Wren', 7 => 'Pip'])), '|', strip_tags(digest_arrivals([3 => 'Dot', 4 => 'Nell'])), '|', digest_arrivals([]);")
    check(names == "Dot, Nell, Finch and 2 more have got off the train. Say hello|Dot and Nell have got off the train. Say hello|", "many are three names and a number", names)
    sql("UPDATE users SET laston = 0 WHERE userid = 2; DELETE FROM v4_wire; DELETE FROM v4_resident_news")

    print("No event for a button they have just pressed")
    sql("DELETE FROM v3_daily WHERE userid = 2; DELETE FROM events")
    s.form("/daily.php", {})
    check(one("SELECT COUNT(*) FROM v3_daily WHERE userid = 2 AND claims > 0") == "1" and one("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%daily reward%'") == "0", "the daily reward is paid, and says so once")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
