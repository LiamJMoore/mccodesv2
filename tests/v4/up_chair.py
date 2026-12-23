#!/usr/bin/env python3
"""A gang whose president has gone quiet, the news in its chat, and the city it goes for, end to end over HTTP.

    python3 tests/v4/up_chair.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Harriers, player2 is the vice-president, player3 a member, and four
people of the city are in it too. Days go by by taking them off what is stored (days()), so nothing here waits, and nothing depends
on the date or on luck.
"""
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = ("Critical Error", "Fatal error", "<b>Warning</b>", "<b>Notice</b>", "<b>Deprecated</b>", "QUERY ERROR", "Uncaught ")
GANG = "/yourgang.php?action="
G, H = 8801, 8802
P1, P2, P3 = 2, 3, 4
OTHERS = [8811, 8812, 8813, 8814]
ALL = [P1, P2, P3] + OTHERS
POOL = {}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(said nothing)"


def login(srv, who, n=0):
    if (who, n) not in POOL:
        s = POOL[who, n] = Session(srv.base)
        s.login(who, who.replace("player", "playerpass"))
    return POOL[who, n]


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def token(sess, order, page):
    for form in re.findall(r"<form\b.*?</form>", sess.get(page)[2], re.S):
        if f"action={order}'" in form or f"act2={order}'" in form or f"value='{order}'" in form:
            m = re.search(r"name='verf' value='([^']+)'", form)
            if m:
                return m.group(1)
    return ""


def at_once(jobs):
    out = [None] * len(jobs)

    def go(i):
        out[i] = jobs[i]()
    ts = [threading.Thread(target=go, args=(i,)) for i in range(len(jobs))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


# ---- a gang to go quiet

def fresh(money=1000000, gold=100):
    """the Harriers, as on a day when everybody is about"""
    ids = ",".join(map(str, ALL))
    for t in ("v4_gang_chair", "v4_gang_chair_says", "v4_gang_past", "v4_gang_house", "v4_gang_table"):
        sql(f"DELETE FROM {t} WHERE gang IN ({G},{H})")
    sql(f"DELETE FROM gangs WHERE gangID IN ({G},{H})")
    sql(f"DELETE FROM gangevents WHERE gevGANG IN ({G},{H})")
    sql(f"DELETE FROM v4_chat WHERE room IN ('g{G}','g{H}')")
    sql(f"DELETE FROM events WHERE evUSER IN ({ids})")
    sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangAMENT, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS) VALUES ({G}, 'Harriers', '', '', 100, {P1}, {P2}, 20, {money}, {gold})")
    sql(f"UPDATE users SET gang = {G}, daysingang = 100, laston = UNIX_TIMESTAMP(), jail = 0, hospital = 0, fedjail = 0, money = 0, new_events = 0 WHERE userid IN ({ids})")
    sql(f"UPDATE users SET daysingang = 200 WHERE userid = {P3}")
    book()


def book():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_chair_due'")


def days(n, boss=True, about=True):
    """n days go by: whoever is about is still about, and the president is not"""
    s = int(n * 86400)
    sql(f"UPDATE users SET daysingang = daysingang + {int(n)} WHERE gang = {G}")
    if boss:
        sql(f"UPDATE users SET laston = laston - {s} WHERE userid = {P1}")
    if about:
        sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() WHERE gang = {G} AND userid <> {P1}")
    past = ", ".join(f"`{c}` = IF(`{c}` > 0, `{c}` - {s}, 0)" for c in ("since", "told", "before", "sat", "seated", "next_at", "due", "counted"))
    sql(f"UPDATE v4_gang_chair SET {past} WHERE gang = {G} AND live = 1")
    sql(f"UPDATE v4_gang_past SET at = at - {s} WHERE gang = {G}")
    sql(f"UPDATE gangevents SET gevTIME = gevTIME - {s} WHERE gevGANG = {G}")
    book()


def step():
    """what the next page does"""
    book()
    php("chair_tick();")


def case(col="state"):
    return one(f"SELECT `{col}` FROM v4_gang_chair WHERE gang = {G} ORDER BY id DESC LIMIT 1")


def seat():
    return [num(f"SELECT {c} FROM gangs WHERE gangID = {G}") for c in ("gangPRESIDENT", "gangVICEPRES", "gangACTING")]


def told(words, who=None):
    return num(f"SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%{words}%'" + (f" AND evUSER = {who}" if who else f" AND evUSER IN ({','.join(map(str, ALL))})"))


def act(who, call):
    """an order given to the engine: 'ok' or why not"""
    return php(f"$r = {call.replace('ME', str(who))}; echo is_array($r) ? ($r['ok'] ? 'ok' : $r['why']) : $r;")


def quiet_to_seat():
    fresh()
    days(10.1)
    step()
    days(4.1)
    step()


def quiet_to_vote():
    quiet_to_seat()
    days(16.1)
    step()


# ---- what it proves

def the_warning(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    fresh()
    days(9.8)
    at_once([lambda: b.get("/index.php"), lambda: c.get("/index.php")])
    check(case() is None and told("minds your gang") == 0, "nine days without the president is nobody's business")
    days(0.4)
    r = at_once([lambda: b.get("/index.php"), lambda: c.get("/index.php"), lambda: b.get("/turf.php"), lambda: c.get(GANG + "members")])
    check(num(f"SELECT COUNT(*) FROM v4_gang_chair WHERE gang = {G}") == 1 and case() == "told" and seat() == [P1, P2, 0], "after ten days it is written down once, whoever opens a page, and nothing has changed hands", sql("SELECT * FROM v4_gang_chair"))
    check(told("somebody minds your gang") == len(ALL) - 1 and told("somebody else minds your chair", P1) == 1, "everybody is told once with the day, and so is the president", sql("SELECT evUSER, evTEXT FROM events ORDER BY evID DESC LIMIT 12"))
    check(num(f"SELECT COUNT(*) FROM v4_chat WHERE room = 'g{G}' AND kind = 2 AND tags = 'chair'") == 1 and num(f"SELECT COUNT(*) FROM gangevents WHERE gevGANG = {G} AND gevTEXT LIKE '%Nobody has seen%'") == 1, "it is in the chat and in the log")
    check(num(f"SELECT next_at - told FROM v4_gang_chair WHERE gang = {G}") >= 4 * 86400 - 30000, "with four days to come back in", case("next_at"))
    a.get("/index.php")
    check(case() == "back" and seat() == [P1, P2, 0] and told("The chair is yours, as before", P1) == 1, "the president opens a page and it is over", (case(), seat()))

    # a gang that has been left for a year is told first all the same
    fresh()
    days(400)
    step()
    check(case() == "told" and seat()[2] == 0 and num(f"SELECT next_at - UNIX_TIMESTAMP() FROM v4_gang_chair WHERE gang = {G} AND live = 1") > 3.9 * 86400, "a gang left for a year before this came in has the same four days' notice")
    days(4.1)
    step()
    check(case() == "held" and num(f"SELECT next_at - UNIX_TIMESTAMP() FROM v4_gang_chair WHERE gang = {G} AND live = 1") > 9.9 * 86400, "and whoever sits down has minded it ten days before anybody is asked about them")


def the_seat(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    quiet_to_seat()
    check(case() == "held" and seat() == [P1, P2, P2] and told("is minding the president", P3) == 1 and told("is minding your gang while you are out", P1) == 1, "after a fortnight the vice-president minds it, and the president is still the president", (case(), seat()))
    refused = []
    for call in ("gang_rename(%d, ME, 'Mine')", "gang_disband(%d, ME)", "gang_appoint(%d, ME, ME, 'president')", f"gang_appoint(%d, ME, {P3}, 'vice')", "gang_set_rank(%d, ME, 0, 'Pal', ['vault'], 0, 0)", f"gang_kick(%d, ME, {P1})"):
        refused.append(act(P2, call % G))
    check("ok" not in refused and "" not in refused and seat() == [P1, P2, P2] and one(f"SELECT gangNAME FROM gangs WHERE gangID = {G}") == "Harriers", "whoever minds it cannot rename, close or hand over the gang, make ranks or another vice-president", refused)

    # the vault
    pay = lambda s, n: s.get("/yourgang.php?action=staff&act2=vault", {"verf": token(s, "vault", GANG + "donate"), "who": P3, "money": n, "crystals": 0})[2]
    first = pay(b, 40000)
    vault = lambda: num(f"SELECT gangMONEY FROM gangs WHERE gangID = {G}")
    check(vault() == 960000, "they can pay out of the vault", said(first))
    body = pay(b, 60001)
    check(vault() == 960000 and "not to be touched" in body, "but not below nine tenths of what was in it, and are told so", said(body))
    t2 = token(b, "vault", GANG + "donate")
    r = at_once([lambda: b.get("/yourgang.php?action=staff&act2=vault", {"verf": t2, "who": P3, "money": 40000, "crystals": 0})[2], lambda: act(P2, f"gang_pay({G}, ME, {OTHERS[0]}, 40000, 0)")])
    check(vault() == 920000, "two payments at once, each of which would do alone: one goes through", (vault(), said(r[0]), r[1]))
    check(act(P2, f"gang_pay({G}, ME, {P3}, 0, 11)") != "ok" and act(P2, f"gang_pay({G}, ME, {P3}, 0, 10)") == "ok", "the gold as well")
    sql(f"INSERT INTO v4_gang_ranks (gang, name, can, money, crystals) VALUES ({G}, 'Purse', 'vault', 900000, 0)")
    rank = num(f"SELECT id FROM v4_gang_ranks WHERE gang = {G}")
    sql(f"INSERT INTO v4_gang_posts (gang, userid, `rank`) VALUES ({G}, {P3}, {rank})")
    check(act(P3, f"gang_pay({G}, ME, {OTHERS[0]}, 30000, 0)") != "ok" and vault() == 920000, "nor can anybody else with a key, while it lasts")
    sql(f"DELETE FROM v4_gang_posts WHERE gang = {G}")
    sql(f"DELETE FROM v4_gang_ranks WHERE gang = {G}")

    # what they see
    body = b.get(GANG + "chair")[2]
    check("You are minding it" in body and "$900,000 and 90 gold of the vault stays" in body and not any(x in body for x in BAD), "the room says what they may do and what is not to be touched", said(body))
    check("Minding the chair" in c.get(GANG + "members")[2] and "chair-line" in c.get(GANG + "log")[2], "and everybody can see who minds it")
    a.get("/index.php")
    check(case() == "back" and seat() == [P1, P2, 0] and told("Your gang kept your chair for you", P1) == 1, "the president walks in, and sits down", (case(), seat()))
    body = a.get(GANG + "chair")[2]
    check("While you were out" in body and "was given $40,000 from the vault" in body, "and can read what was done")
    check(act(P2, f"gang_pay({G}, ME, {P3}, 100000, 0)") == "ok", "after which the vault is what it was")

    # a plain member, when the vice-president has gone as well
    fresh()
    days(10.1)
    step()
    days(4.1)
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 20 * 86400 WHERE userid = {P2}")
    sql(f"UPDATE users SET daysingang = 3 WHERE userid = {OTHERS[0]}")
    step()
    check(seat() == [P1, P2, P3], "with the vice-president away it is whoever has been there longest", seat())
    check(act(P3, f"gang_pay({G}, ME, {OTHERS[0]}, 90000, 0)") == "ok" and act(P3, f"gang_pay({G}, ME, {OTHERS[0]}, 20000, 0)") != "ok" and act(P3, f"gang_write({G}, ME, 'ament', 'Carry on.')") == "ok"
          and act(P3, f"gang_declare({G}, ME, {H}, 0)") != "ok" and act(P3, f"gang_kick({G}, ME, {OTHERS[1]})") != "ok" and act(P2, f"gang_kick({G}, ME, {P3})") != "ok", "they can pay and write on the wall, and cannot start a war or throw anybody out, nor be thrown out")
    c.get(GANG + "chair_up", {"verf": token(c, "chair_up", GANG + "chair")})
    check(seat()[2] in OTHERS and seat()[2] != OTHERS[0] and str(P3) in case("refused"), "they can get up, and whoever is next, and was there before, sits down", (seat(), case("refused")))


def the_vote(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    quiet_to_seat()
    sql(f"UPDATE users SET daysingang = 2 WHERE userid = {OTHERS[3]}")
    days(15)
    step()
    check(case() == "held", "nobody is asked before a month is up")
    days(1.1)
    at_once([lambda: b.get("/index.php"), lambda: c.get("/index.php"), lambda: b.get("/gym.php")])
    check(case() == "vote" and told("has to say whether", P3) == 1 and told("should have your chair for good", P1) == 1, "after a month the gang is asked, once", (case(), told("has to say whether", P3)))
    check("this is not yours to say" in php(f"$GLOBALS['userid'] = {OTHERS[3]}; function yg_form() {{ return 'A FORM'; }} echo yc_vote(chair_live({G}), ['members' => [['userid' => {OTHERS[3]}]]], time());")
          and act(OTHERS[3], f"chair_say({G}, ME, true)") != "ok" and act(P1, f"chair_say({G}, ME, false)") != "ok", "somebody who came after has no say")
    t = token(c, "chair_say", GANG + "chair")
    c.get(GANG + "chair_say", {"verf": t, "yes": 0})
    t = token(c, "chair_say", GANG + "chair")
    r = at_once([lambda: c.get(GANG + "chair_say", {"verf": t, "yes": 1})[2], lambda: act(P3, f"chair_say({G}, ME, true)")])
    check(sql(f"SELECT yes FROM v4_gang_chair_says WHERE userid = {P3}") == [["1"]], "a word can be changed, and is one word", (said(r[0]), r[1]))
    for u in [P2] + OTHERS[:1]:
        act(u, f"chair_say({G}, ME, true)")
    n = php(f"echo json_encode(chair_count(chair_live({G}), $db->all('SELECT * FROM users WHERE gang = {G}'), time()));")
    check(n == '{"yes":3,"no":0,"of":5}', "three of the five who were there before", n)
    days(7.1, about=False)
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() WHERE gang = {G} AND userid <> {P1}")
    at_once([lambda: b.get("/index.php"), lambda: c.get("/index.php"), lambda: b.get(GANG + "log")])
    check(case() == "won" and seat() == [P1, P2, P2] and told("Your gang has decided", P3) == 1 and told("decided to give your chair", P1) == 1, "more than half, and there is still a week in which the president can come back", (case(), seat()))
    days(6.5)
    step()
    check(case() == "won", "not an hour before")
    days(0.6)
    at_once([lambda: b.get("/index.php"), lambda: c.get("/index.php"), lambda: b.get(GANG + "log"), lambda: c.get("/gym.php")])
    check(case() == "passed" and seat() == [P2, P2, 0] and told("is president of your gang now", P3) == 1 and told("Your place in it was kept", P1) == 1, "then the chair changes hands, once, and the old president keeps a place", (case(), seat()))
    check(num(f"SELECT gang FROM users WHERE userid = {P1}") == G and num(f"SELECT COUNT(*) FROM v4_gang_past WHERE gang = {G} AND kind = 'boss'") == 1 and "Old boss" in b.get(GANG + "members")[2] and num(f"SELECT gangMONEY FROM gangs WHERE gangID = {G}") == 1000000,
          "the past says so, the list says whose it was, and the vault is as it was")
    body = a.get(GANG + "chair")[2]
    check("It was yours" in body and "3 for and 0 against out of 5" in body and seat()[0] == P2, "coming back later changes nothing, and it is all written down", said(body))


def the_last_minute(srv):
    """The old president walks in at the moment it is to change hands: they have it, or the other does, and never half of each."""
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    seen, bad = set(), []
    for i in range(6):
        quiet_to_vote()
        for u in (P2, P3, OTHERS[0], OTHERS[1]):
            act(u, f"chair_say({G}, ME, true)")
        days(7.1)
        step()
        days(7.1)
        jobs = [lambda: a.get("/index.php"), lambda: b.get("/index.php"), lambda: c.get("/index.php")]
        at_once(jobs if i % 2 else jobs[1:] + jobs[:1])
        step()
        now = (case(), *seat())
        seen.add(now)
        if now not in (("back", P1, P2, 0), ("passed", P2, P2, 0)) or told("You are the president, as before", P1) != (1 if now[0] == "back" else 0) or told("is president of your gang now", P3) != (1 if now[0] == "passed" else 0):
            bad.append((now, case("acting")))
    check(not bad, "the president back at the very last moment: one of them has it, and everybody hears the same", bad or seen)


def not_a_way_in(srv):
    quiet_to_vote()
    act(P2, f"chair_say({G}, ME, true)")
    act(P3, f"chair_say({G}, ME, false)")
    for u in (P3, OTHERS[0], OTHERS[1], OTHERS[2]):
        php(f"gang_kick({G}, {P2}, {u});")
    check(num(f"SELECT COUNT(*) FROM users WHERE gang = {G}") == 3, "somebody who throws out whoever would say no", sql(f"SELECT userid, gang FROM users WHERE userid IN ({','.join(map(str, ALL))})"))
    days(7.1)
    step()
    check(case() == "held" and seat() == [P1, P2, P2] and case("of") == "6", "has not won anything by it", (case(), case("yes"), case("of")))
    left = num(f"SELECT next_at - UNIX_TIMESTAMP() FROM v4_gang_chair WHERE gang = {G} AND live = 1")
    check(13.9 * 86400 < left <= 14 * 86400, "and is not asked about again for a fortnight", left)

    # one door, one voice
    quiet_to_vote()
    for u in (P3, OTHERS[0], OTHERS[1]):
        act(u, f"chair_say({G}, ME, true)")
    cols = [r[0] for r in sql("SHOW COLUMNS FROM v4_devices")] if sql("SHOW TABLES LIKE 'v4_devices'") else []
    n = php(f"""$u = [{P3}, {OTHERS[0]}, {OTHERS[1]}]; $db->exec("UPDATE users SET lastip = '10.9.8.7' WHERE userid IN (" . implode(',', $u) . ")");
        echo json_encode([count(accounts_shared($u)), chair_count(chair_live({G}), $db->all('SELECT * FROM users WHERE gang = {G}'), time())]);""")
    check(re.match(r'\[[1-9]\d*,\{"yes":1,"no":0,"of":4\}\]$', n) is not None, "three accounts behind one door are one voice", (n, cols))

    # turned down
    quiet_to_vote()
    for u in (P3, *OTHERS):
        act(u, f"chair_say({G}, ME, false)")
    days(7.1)
    step()
    check(case() == "held" and seat() == [P1, P2, P3] and case("refused") == str(P2), "if most say no it is somebody else's turn, and not theirs again", (case(), seat(), case("refused")))
    # the gang's own doing
    act(P1, f"gang_appoint({G}, ME, {OTHERS[0]}, 'president')")
    check(case() == "off" and seat()[0] == OTHERS[0] and seat()[2] == 0, "a president who hands it over by their own hand settles it", (case(), seat()))
    # whoever minds it walks out
    quiet_to_seat()
    sql(f"UPDATE gangs SET gangVICEPRES = 0, gangACTING = {P3} WHERE gangID = {G}")
    sql(f"UPDATE v4_gang_chair SET acting = {P3} WHERE gang = {G} AND live = 1")
    act(P3, f"gang_leave({G}, ME)")
    step()
    check(seat()[2] not in (0, P3), "whoever minds it leaves the gang, and somebody else sits down", seat())
    # nobody to do it
    fresh()
    sql(f"UPDATE users SET daysingang = 5 WHERE gang = {G} AND userid <> {P1}")
    days(10.1)
    sql(f"UPDATE users SET daysingang = 3 WHERE gang = {G} AND userid <> {P1}")
    step()
    days(4.1)
    step()
    check(case() == "told" and seat()[2] == 0, "a gang of people who have only just come is not theirs for the taking", (case(), seat()))
    # a gang the city runs, and a president with nobody else left
    fresh()
    sql(f"UPDATE users SET gang = 0 WHERE userid IN ({P2},{P3},{','.join(map(str, OTHERS))})")
    days(30)
    step()
    check(case() is None, "with nobody else in it there is nobody to ask")
    fresh()
    sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made) VALUES ({G}, 'x', 1, 0)")
    days(30)
    step()
    check(case() is None, "and the gangs the city runs see to themselves")
    sql(f"DELETE FROM v4_resident_gangs WHERE gang = {G}")
    # the phone
    quiet_to_seat()
    sql(f"DELETE FROM v4_push WHERE userid = {P1}")
    php(f"push_choose({P1}, ['people'], 0, 0, 3, 'UTC');")
    days(16.1)
    step()
    r = php(f"echo json_encode([chair_ring({G}), chair_ring({G})]);")
    check(r.startswith(f'[[{P1},') and r.endswith(",null]") and "Walk in" in r, "a president away too long for the usual round is rung once", r)
    php(f"$db->exec(\"UPDATE v4_gang_chair SET rung = ''\"); $h = (int)gmdate('G'); push_choose({P1}, ['people'], $h, ($h + 2) % 24, 3, 'UTC');")
    check(php(f"echo json_encode(chair_ring({G}));") == "null" and case("rung") == "", "and not in their quiet hours")
    sql(f"DELETE FROM v4_push WHERE userid = {P1}")
    php(f"$db->transaction(function () use ($db) {{ gang_close($db->row('SELECT * FROM gangs WHERE gangID = {G} FOR UPDATE')); }});")
    check(num(f"SELECT COUNT(*) FROM v4_gang_chair WHERE gang = {G}") + num(f"SELECT COUNT(*) FROM v4_gang_chair_says WHERE gang = {G}") == 0, "a gang that closes takes it with it")


def the_news(srv):
    b, c = login(srv, "player2"), login(srv, "player3")
    fresh()
    sql(f"DELETE FROM v4_chat_seen WHERE room = 'g{G}'")
    b.get("/chat.php?room=gang")
    unread = lambda u: php(f"echo json_encode(chat_unread(['userid' => {u}, 'location' => 1, 'gang' => {G}])['gang']);")
    check(unread(P2) == "false", "nothing new in the gang's chat")
    php(f"chat_notice('g{G}', 'The gang <b>did</b> a thing.', 'jobs');")
    check(unread(P2) == "true" and "<span class='tag'>new</span></a><a href='yourgang.php?action=forums'" in b.get(GANG + "log")[2], "news waits there as words do, and the gang's rooms say so")
    body = b.get("/chat.php?room=gang")[2]
    line = re.search(r"<li [^>]*class='notice'.*?</li>", body, re.S).group(0)
    check("href='yourgang.php?action=crimes'>The operation</a>" in line and "&lt;b&gt;did" in line, "with a way to it, and its words are only words", line)
    check(unread(P2) == "false", "and once read it is read")
    php(f"chat_notice('g{G}', 'Elsewhere.', 'https://example.test/');")
    line = re.findall(r"<li [^>]*class='notice'.*?</li>", b.get("/chat.php?room=gang")[2], re.S)[-1]
    check("Elsewhere." in line and "href" not in line, "nothing else can be a way anywhere", line)
    sql(f"DELETE FROM v4_chat WHERE room = 'g{G}'")
    php(f"foreach ([10, 15, 20] as $n) {{ chat_notice('g{G}', \"The roll is at {{$n}}.\", 'roll'); }}")
    live = lambda: [r[0] for r in sql(f"SELECT text FROM v4_chat WHERE room = 'g{G}' AND kind = 2 AND gone = 0 ORDER BY id")]
    check(live() == ["The roll is at 20."] and num(f"SELECT COUNT(*) FROM v4_chat WHERE room = 'g{G}' AND kind = 1") == 2, "the same news again takes the place of the last, on open pages too", live())
    sql(f"INSERT INTO v4_chat (room, kind, userid, at, tags, text) VALUES ('g{G}', 0, {P3}, UNIX_TIMESTAMP(), '', 'Well done')")
    php(f"chat_notice('g{G}', 'The roll is at 25.', 'roll'); chat_notice('g{G}', 'One.', 'table'); chat_notice('g{G}', 'Two.', 'table');")
    check(live() == ["The roll is at 20.", "The roll is at 25.", "One.", "Two."], "but never once somebody has answered it, and other news stands on its own", live())
    bad = php(r"""foreach (MCC_CHAT_DOORS as $k => $d) { if (strlen($k) > 12 || !preg_match('~^([a-z]+\.php)(\?action=(\w+))?(#\w+)?$~', $d[0], $m) || !is_file($m[1])) { echo $k; }
        if (($m[3] ?? '') !== '' && !str_contains(file_get_contents('yourgang.php'), "'{$m[3]}' =>")) { echo $k; } }""")
    check(bad == "", "every way out of the chat is a page of the game", bad)


def the_city(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    fresh()
    week, w1, w2 = php("echo turf_week(), ' ', date('o-\\\\WW', strtotime('-21 days')), ' ', date('o-\\\\WW', strtotime('-14 days'));").split()
    for t in ("v3_turf", "v4_turf_by", "v4_turf_aim", "v4_turf_told", "v3_turf_wins"):
        sql(f"DELETE FROM {t}")
    sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangAMENT, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY) VALUES ({H}, 'Magpies', '', '', 100, {OTHERS[3]}, {OTHERS[3]}, 5)")
    sql(f"UPDATE users SET gang = {H} WHERE userid = {OTHERS[3]}")
    sql(f"UPDATE users SET location = 1 WHERE userid IN ({P1},{P2},{P3})")
    before = php("echo json_encode([turf_payout(10), MCC_TURF_POINTS, MCC_RACKET_INFLUENCE, MCC_SIEGE_TURF, MCC_TURF_MIN_POINTS]);")
    check(before == '[{"money":60000,"crystals":10},{"crimes":1,"fights_won":5},2,[15,8],10]', "a city pays what it paid, and a crime, a fight, a till and a night count what they counted", before)
    php(f"$ir = null; progress_add({P2}, 'crimes', 4); progress_add({P2}, 'fights_won', 1); progress_add({P3}, 'crimes', 2); turf_add(1, {G}, 8); turf_add(1, {H}, 30, null, {OTHERS[3]});")
    check(sql(f"SELECT userid, points FROM v4_turf_by WHERE gang = {G} ORDER BY userid") == [[str(P2), "9"], [str(P3), "2"]] and num(f"SELECT points FROM v3_turf WHERE gang = {G}") == 19, "what each member earned has their name on it, and the gang's count is what it was", sql("SELECT * FROM v4_turf_by"))
    sql(f"UPDATE v4_blocks SET userid = {P3}, since = 1 WHERE city = 1 ORDER BY id LIMIT 3")
    check(php(f"$p = turf_plan({G}, {P2}); $s = turf_streets()[{G}]; echo $s['blocks'] === $p['blocks'] && $s['money'] === $p['money'] && $s['blocks'] > 0 ? 'the same' : json_encode([$s, $p]);") == "the same", "the page says what the streets will pay, as Monday does")
    sql(f"UPDATE v4_blocks SET userid = 0 WHERE userid = {P3}")
    check(act(P3, f"turf_aim({G}, ME, 1)") != "ok", "a plain member does not make the plan")
    t = token(b, "aim", "/turf.php")
    body = b.get("/turf.php", {"verf": t, "do": "aim", "to": 1})[2]
    check("That is the plan" in body and num(f"SELECT city FROM v4_turf_aim WHERE gang = {G}") == 1, "the vice-president picks a city", said(body))
    for s in (c, b):
        body = s.get("/turf.php")[2]
        check("11 short" in body and "Magpies" in body and ">You</a>" in body and "8 of it has nobody&#039;s name on it" in body and not any(x in body for x in BAD), "the gang sees how far off it is, who has been at it, and what nobody signed", re.sub("<[^>]+>", " ", body[body.find("id='aim'"):])[:500])
    sql(f"UPDATE users SET gang = {H} WHERE userid = {P3}")
    body = c.get("/turf.php")[2]
    check("This week your gang goes for" not in body and "No plan this week" in body and "nobody&#039;s name" not in body, "and no other gang does")
    sql(f"UPDATE users SET gang = {G} WHERE userid = {P3}")
    php(f"turf_add(1, {G}, 12, null, {P3});")
    check("Yours, by 1." in b.get("/turf.php")[2] and "short" not in php(f"echo turf_race({G}, 1, [{G} => [1 => 31], {H} => [1 => 30]])['by'];"), "one more than the others takes it")
    race = php(f"echo json_encode(array_map(fn ($p) => turf_race({G}, 1, $p)['by'], [[{G} => [1 => 30], {H} => [1 => 30]], [{G} => [1 => 30], 5 => [1 => 30]], [{G} => [1 => 9]], [{G} => [1 => 10]], []]));")
    check(race == "[0,-1,-1,10,-10]", "a tie is the older gang's, and nobody holds a city on nine", race)

    # Monday
    sql(f"DELETE FROM events")
    for t in ("v3_turf", "v4_turf_by", "v4_turf_aim"):
        sql(f"UPDATE {t} SET week = '{w1}'")
    pay = php("echo turf_payout((int)$db->value('SELECT cityminlevel FROM cities WHERE cityid = 1'))['money'];")
    at_once([lambda: php(f"turf_pay('{w1}');"), lambda: php(f"turf_pay('{w1}');"), lambda: php(f"turf_pay('{w1}');")])
    check(num(f"SELECT gangMONEY FROM gangs WHERE gangID = {G}") == 1000000 + int(pay), "the vault is paid once")
    mine = one(f"SELECT evTEXT FROM events WHERE evUSER = {P3} AND evTEXT LIKE '%last week%'") or ""
    check(told("last week") == 6 and "and took it, with 31 influence" in mine and "You brought 14 of it" in mine, "and every member hears once how it went and what they brought", (told("last week"), mine))
    check(told("Your gang", OTHERS[3]) == 0 and num(f"SELECT COUNT(*) FROM v4_chat WHERE room = 'g{G}' AND tags = 'turf'") == 1, "a gang with no plan and no city is left in peace")
    sql(f"UPDATE v4_turf_aim SET week = '{w2}'")
    sql(f"INSERT INTO v3_turf (city, gang, week, points) VALUES (1, {G}, '{w2}', 12), (1, {H}, '{w2}', 40)")
    php(f"turf_pay('{w2}');")
    check(told("fell 28 short", P2) == 1 and num(f"SELECT COUNT(*) FROM events WHERE evUSER = {OTHERS[3]} AND evTEXT LIKE 'Your gang held %last week.%'") == 1, "whoever fell short is told by how much", sql("SELECT evUSER, evTEXT FROM events ORDER BY evID DESC LIMIT 4"))
    check(num("SELECT COUNT(*) FROM v3_turf_wins") == 2 and num(f"SELECT gangMONEY FROM gangs WHERE gangID = {G}") == 1000000 + int(pay), "and nothing is paid for a plan")

    # a stand-in makes it too, and it survives being asked twice at once
    php(f"$db->exec('UPDATE gangs SET gangVICEPRES = 0, gangACTING = {P3} WHERE gangID = {G}');")
    r = at_once([lambda: act(P3, f"turf_aim({G}, ME, 1)"), lambda: act(P3, f"turf_aim({G}, ME, 1)")])
    check(sorted(r)[1] == "ok" and r.count("ok") == 1 and num(f"SELECT COUNT(*) FROM v4_turf_aim WHERE week = '{week}'") == 1, "whoever minds the chair can pick the city, once", r)
    sql(f"UPDATE gangs SET gangACTING = 0 WHERE gangID = {G}")


def pages(srv):
    """every state of the room, for everybody, without a fault or too many questions"""
    b, c = login(srv, "player2"), login(srv, "player3")
    fresh()
    out = []
    for state, go in (("none", lambda: None), ("told", lambda: (days(10.1), step())), ("held", lambda: (days(4.1), step())), ("vote", lambda: (days(16.1), step()))):
        go()
        for s in (b, c):
            for page in (GANG + "chair", GANG + "members", "/yourgang.php"):
                code, _, body = s.get(page)[:3]
                if code != 200 or any(x in body for x in BAD):
                    out.append((state, page, code))
        out += [] if case() == (None if state == "none" else state) else [(state, case())]
    check(not out, "the rooms open whatever is going on", out)
    faults = sql("SELECT page, LEFT(what, 160) FROM v4_faults")
    check(faults == [], "nothing went wrong behind a page", faults)


def main():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("DELETE FROM v4_faults")
    for i, u in enumerate(OTHERS):
        sql(f"INSERT IGNORE INTO users (userid, username, login_name, userpass, pass_salt, email, user_level, level, laston, location, gang) VALUES ({u}, 'Harrier{i}', 'harrier{i}', '', '', 'h{i}@example.test', 1, 10, UNIX_TIMESTAMP(), 1, 0)")
        sql(f"INSERT IGNORE INTO userstats (userid) VALUES ({u})")
    with Server(int(os.environ.get("MCC_TEST_PORT", 9600))) as srv:
        for part in (the_warning, the_seat, the_vote, the_last_minute, not_a_way_in, the_news, the_city, pages):
            part(srv)
    print(f"\n{'ALL PASSED' if not failed else str(failed) + ' FAILED'}")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
