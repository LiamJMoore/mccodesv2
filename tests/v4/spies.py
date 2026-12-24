#!/usr/bin/env python3
"""Double agents and treaties: a spy from the asking to the way out, the desk that looks for one, hearings, and treaties signed,
kept, broken, called on and written in the book, end to end over HTTP.

    python3 tests/v4/spies.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Lanterns, player2 is a member and the spy, player3 leads the
Ninth Street, with four members made for the test. Time is moved by moving the moments in the tables; where the game would
choose at random, the test checks what is true whichever way it falls.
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
A, B, R = 1, 2, 3                       # the Lanterns, the Ninth Street, a gang of residents
P1, P2, P3 = 2, 3, 4
CREW = [9001, 9002, 9003, 9004]
OURS = [9011, 9012]
FOLK = [9021, 9022, 9023, 9024, 9025]
POOL = {}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body))[-300:]


def login(srv, who, n=0):
    if (who, n) not in POOL:
        s = POOL[who, n] = Session(srv.base)
        s.login(who, "adminpass1" if who == "admin" else who.replace("player", "playerpass"))
    return POOL[who, n]


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; while (ob_get_level()) ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def token(sess, page):
    """the page's token: from any form of its own, or from the page as it would be with one"""
    m = re.search(r"<form action='" + page + r"'.*?name='verf' value='([^']+)'", sess.get("/" + page)[2], re.S)
    return m.group(1) if m else "x"


def post(sess, page, /, **data):
    code, _, body = sess.get("/" + page, dict(data, verf=token(sess, page)))
    if code != 200 or [b for b in BAD if b in body]:
        check(False, f"{page} answers {data}", (code, [b for b in BAD if b in body]))
    return body


def spy(srv, who, /, **data):
    return post(login(srv, who), "spy.php", **data)


def pact(srv, who, /, **data):
    return post(login(srv, who), "pacts.php", **data)


def at_once(srv, page, jobs):
    """[(who, data)], each on a login of its own, all let go at the same moment"""
    ready = [(login(srv, w, n), d) for n, (w, d) in enumerate(jobs)]
    ready = [(s, dict(d, verf=token(s, page))) for s, d in ready]
    gate, out = threading.Barrier(len(ready)), []

    def go(s, d):
        gate.wait()
        code, _, body = s.get("/" + page, d)
        out.append(body if code == 200 else f"{code}")
    threads = [threading.Thread(target=go, args=a) for a in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    if [b for b in out if len(b) < 9]:
        check(False, f"{page} answers {jobs[0]} sent at once", [b for b in out if len(b) < 9])
    return out


def reset():
    for t in [r[0] for r in sql("SHOW TABLES LIKE 'v4\\_gang%'")] + [r[0] for r in sql("SHOW TABLES LIKE 'v4\\_sp%'") if r[0].startswith("v4_spies") or r[0].startswith("v4_spy_")] + ["v4_pacts", "v4_pact_calls", "v4_pact_book", "v4_resident_gangs",
              "v4_wars", "gangs", "gangwars", "gangevents", "events", "applications", "v4_blocks", "v4_leans", "v4_block_pay"]:
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM users WHERE userid BETWEEN 9000 AND 9100")
    sql("UPDATE users SET gang = 0, daysingang = 0, money = 10000, energy = 1000, maxenergy = 1000, hospital = 0, jail = 0, level = 20, laston = UNIX_TIMESTAMP(), signedup = UNIX_TIMESTAMP() - 90 * 86400, daysold = 90 WHERE userid <= 4")
    for ids, gang, kind, tag in ((CREW, B, 1, "Crew"), (OURS, A, 1, "Ours"), (FOLK, R, 0, "Folk")):
        for i, u in enumerate(ids):
            name = f"{'AZKT'[i % 4]}{tag}{i}" + (" (resident)" if kind == 0 else "")
            sql(f"SET SESSION sql_mode = ''; INSERT INTO users (userid, username, login_name, level, user_level, gang, daysingang, money, energy, maxenergy, location, laston, email, display_pic, signedup) VALUES ({u}, '{name}', 'test{u}', {4 + i * 9}, {kind}, {gang}, {i * 20}, 5000, 100, 100, {1 + i % 2}, UNIX_TIMESTAMP(), 'none{u}@example.invalid', '', 1)")
    for gid, name, boss in ((A, "Lanterns", P1), (B, "Ninth Street", P3), (R, "Test Clerks (residents)", FOLK[0])):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangPREF, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', '', 'Words', 100, {boss}, 0, 12, 400000, 100, '')")
        sql(f"INSERT INTO v4_gang (gang, week) VALUES ({gid}, '')")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, feud) VALUES ({R}, 'tally', 1, 1, 2000000000)")
    sql(f"UPDATE users SET gang = {A}, daysingang = 33 WHERE userid = {P2}")
    # the clocks are run by the test, not by whichever page is opened
    sql("UPDATE settings SET conf_value = '2000000000' WHERE conf_name IN ('engine_spies_due', 'engine_pacts_due')")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")


def money():
    """every dollar the test can see: in vaults, in purses, and held by the city"""
    return num("SELECT SUM(gangMONEY) FROM gangs") + num("SELECT COALESCE(SUM(IF(state = 'over', refund, purse)), 0) FROM v4_spies WHERE home > 0") + num("SELECT COALESCE(SUM(held_a + held_b + held_d), 0) FROM v4_pacts")


def vault(g):
    return num(f"SELECT gangMONEY FROM gangs WHERE gangID = {g}")


def pages(srv, when):
    most = {}
    for who in ("player1", "player2", "player3", "admin"):
        s = login(srv, who)
        for page in ("spy.php", "pacts.php", f"pacts.php?gang={R}", f"gangs.php?action=view&ID={A}"):
            code, _, body = s.get("/" + page)
            q = re.search(r"(\d+) quer", body)
            n = int(q.group(1)) if q else -1
            if n > 24:                                 # this load may also have done the city's timed work
                body = s.get("/" + page)[2]
                n = int(re.search(r"(\d+) quer", body).group(1))
            most[page] = max(n, most.get(page, 0))
            if code != 200 or n > 24 or n < 0 or [b for b in BAD if b in body]:
                check(False, f"{when}: {page} opens for {who} in 24 queries or fewer", (code, n, [b for b in BAD if b in body]))
    check(True, f"{when}: the pages open for everybody in 24 queries or fewer ({max(most.values())} at most)")


def sending(srv):
    before = money()
    r = spy(srv, "player2", do="ask", who=OURS[0], target=B, purse=100)
    check("Not" in r or "think better" in r, "a member without the rank cannot send anybody", said(r))
    r = spy(srv, "player1", do="ask", who=CREW[0], target=B, purse=100)
    check(num("SELECT COUNT(*) FROM v4_spies") == 0, "nor can somebody else's member be sent", said(r))
    for bad, what in (({"purse": 99999999}, "a purse has a ceiling"), ({"purse": "-5"}, "and is not negative"), ({"target": A}, "your own gang is no target"), ({"target": 999}, "nor is one that is not there")):
        spy(srv, "player1", **dict({"do": "ask", "who": P2, "target": B, "purse": 100}, **bad))
        check(num("SELECT COUNT(*) FROM v4_spies") == 0 and vault(A) == 400000, what)
    login(srv, "player1").get("/spy.php", {"do": "ask", "who": P2, "target": B, "purse": 100, "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_spies") == 0, "nothing happens without the token")
    at_once(srv, "spy.php", [("player1", {"do": "ask", "who": P2, "target": B, "purse": 3000})] * 4)
    check(num("SELECT COUNT(*) FROM v4_spies") == 1 and vault(A) == 397000, "asked four times at once, one job and one purse", vault(A))
    check("Walk out" in login(srv, "player2").get("/spy.php")[2], "and the one who was asked can read it")
    check("Ninth Street" not in re.sub(r"<select.*?</select>", "", login(srv, "admin").get("/spy.php")[2], flags=re.S), "nobody else can")
    at_once(srv, "spy.php", [("player2", {"do": "yes"})] * 4)
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == 0 and one("SELECT state FROM v4_spies") == "out", "they walk out, really")
    # in through the ordinary door
    s = login(srv, "player2")
    page = s.get(f"/gangs.php?action=view&ID={B}")[2]
    tk = re.search(r"name='tk' value='([^']+)'", page)
    s.get(f"/gangs.php?action=apply&ID={B}", {"application": "I can carry.", "tk": tk.group(1) if tk else ""})
    app = num(f"SELECT appID FROM applications WHERE appUSER = {P2} AND appGANG = {B}")
    php(f"gang_answer_application({B}, {P3}, {app}, true);")
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == B, "and are taken in through the ordinary door")
    check("Day 1 in Ninth Street" in s.get("/spy.php")[2] and one("SELECT state FROM v4_spies") == "in", "the page knows that they are inside")
    check(money() == before, "no money has been made or lost", (before, money()))


def hands_off():
    sql(f"INSERT INTO v4_gang_ranks (id, gang, name, can, money, crystals) VALUES (77, {B}, 'Clerk', 'vault,armoury,war,kick,build', 100000, 100)")
    sql(f"REPLACE INTO v4_gang_posts (userid, gang, `rank`) VALUES ({P2}, {B}, 77)")
    r = php(f"echo json_encode([gang_pay({B}, {P2}, {P2}, 1000, 0)['ok'], gang_declare({B}, {P2}, {R})['ok']]);")
    check(r == "[false,false]" and vault(B) == 400000, "a spy with a rank cannot touch the vault or start a war", r)
    sql("DELETE FROM v4_gang_posts")
    sql("DELETE FROM v4_gang_ranks")


def writing(srv):
    out = at_once(srv, "spy.php", [("player2", {"do": "report", "kind": "vault"})] * 4)
    check(num("SELECT COUNT(*) FROM v4_spy_reports") == 1 and num("SELECT points FROM v4_spies") == 1, "four letters at once are one letter", [said(b) for b in out])
    check(num("SELECT COUNT(*) FROM v4_spy_traces") == 1, "and it leaves one trace")
    spy(srv, "player2", do="report", kind="roster")
    check(num("SELECT COUNT(*) FROM v4_spy_reports") == 1, "the next has to wait")
    sql("UPDATE v4_spies SET report_at = 0")
    spy(srv, "player2", do="report", kind="vault")
    check(num("SELECT COUNT(*) FROM v4_spy_reports") == 1, "and the same news is not news")
    spy(srv, "player2", do="report", kind="users")
    spy(srv, "player2", do="report", kind="block", ref=101)
    check(num("SELECT COUNT(*) FROM v4_spy_reports") == 1, "a kind that does not exist, and a block that nobody holds, are refused")
    sql(f"SET SESSION sql_mode = ''; INSERT INTO v4_blocks (id, userid, since) VALUES (101, {CREW[1]}, UNIX_TIMESTAMP())")
    energy = num(f"SELECT energy FROM users WHERE userid = {P2}")
    spy(srv, "player2", do="report", kind="block", ref=101, careful=1)
    text = one("SELECT text FROM v4_spy_reports WHERE kind = 'block'") or ""
    check("Standing orders" in text and num("SELECT COUNT(*) FROM v4_spy_traces") == 2 and num(f"SELECT energy FROM users WHERE userid = {P2}") < energy, "a careful one about a block costs more energy and leaves one trace", text)
    truth = [r for r in sql("SELECT fits FROM v4_spy_traces") if str(P2) not in r[0].split(",")]
    check(not truth, "every trace is true of whoever left it", truth)
    words = " ".join(r[0] for r in sql("SELECT text FROM v4_spy_reports")).lower()
    check("words" not in words and "@" not in words, "and a letter has nothing in it that anybody wrote")
    body = login(srv, "player1").get("/spy.php")[2]
    check("Standing orders" in body, "whoever sent them reads it")
    check("Standing orders" not in login(srv, "admin").get("/spy.php")[2], "nobody else does")
    desk = login(srv, "player3").get("/spy.php")[2]
    check("Who it could be" in desk and "Ruled out" not in desk and "Lanterns" not in re.sub(r"<select.*?</select>|<option.*?</option>", "", desk, flags=re.S), "the desk sees the traces and the members, and not the answer")


def stories(srv):
    r = spy(srv, "player3", do="plant", bait="van", **{f"who[{P2}]": 0, f"who[{CREW[0]}]": 0})
    check(num("SELECT COUNT(*) FROM v4_spy_stories") == 0, "a story told one way only is refused", said(r))
    spy(srv, "player2", do="plant", bait="van", **{f"who[{CREW[1]}]": 0, f"who[{CREW[0]}]": 1})
    check(num("SELECT COUNT(*) FROM v4_spy_stories") == 0, "a member without the rank tells none")
    at_once(srv, "spy.php", [("player3", {"do": "plant", "bait": "van", f"who[{P2}]": 0, f"who[{CREW[0]}]": 0, f"who[{CREW[1]}]": 1, f"who[{CREW[2]}]": 2, f"who[{P1}]": 1})] * 3)
    check(num("SELECT COUNT(*) FROM v4_spy_stories") == 1 and vault(B) == 398000, "told to four, once, for four drinks; an outsider does not count", vault(B))
    told = num("SELECT id FROM v4_spy_told WHERE state = 'new'")
    spy(srv, "player1", do="told", id=told, way="send")
    check(one(f"SELECT state FROM v4_spy_told WHERE id = {told}") == "new", "somebody else's secret cannot be passed on")
    r = spy(srv, "player2", do="told", id=told, way="ask")
    check("It is a story" in r and num("SELECT COUNT(*) FROM v4_spy_traces WHERE kind = 'asking'") == 1, "asking around tells a spy that it was planted, and leaves a trace", said(r))
    at_once(srv, "spy.php", [("player2", {"do": "told", "id": told, "way": "send"})] * 3)
    fits = one("SELECT fits FROM v4_spy_traces WHERE kind = 'story'")
    check(fits is not None and sorted(fits.split(",")) == sorted([str(P2), str(CREW[0])]) and num("SELECT COUNT(*) FROM v4_spy_traces WHERE kind = 'story'") == 1, "passed on all the same, it comes back once, with the two who heard it like that", fits)
    check("This one turned up" not in login(srv, "player3").get("/spy.php")[2], "but not at once")
    sql("UPDATE v4_spy_stories SET back_at = UNIX_TIMESTAMP() - 1")
    sql("UPDATE v4_spy_traces SET at = UNIX_TIMESTAMP() - 1 WHERE kind = 'story'")
    check("This one turned up" in login(srv, "player3").get("/spy.php")[2], "some hours later the desk hears of it")


def way_out(srv):
    sql("UPDATE v4_spies SET joined = UNIX_TIMESTAMP() - 14 * 86400")
    before, cash = money(), num(f"SELECT money FROM users WHERE userid = {P2}")
    at_once(srv, "spy.php", [("player2", {"do": "out"})] * 4)
    pay = num("SELECT pay FROM v4_spies")
    check(pay > 0 and num(f"SELECT money FROM users WHERE userid = {P2}") == cash + pay, "out in good time, they are paid once", pay)
    check(pay <= 3000 and money() == before - pay and num("SELECT SUM(refund) FROM v4_spies") == 0, "out of the purse, and the rest is back in the vault", (pay, before, money()))
    check(sql(f"SELECT gang, daysingang FROM users WHERE userid = {P2}")[0] == [str(A), "33"], "and their own chair is as they left it")
    spy(srv, "player1", do="ask", who=P2, target=B, purse=0)
    check(num("SELECT COUNT(*) FROM v4_spies WHERE live = 1") == 0, "a face needs some days to be forgotten")
    sql("DELETE FROM v4_spies")


def inside(role="spy", home=A, traces=2, target=B, who=P2, purse=5000):
    """put somebody inside, with traces that point at them"""
    sql(f"UPDATE users SET gang = {target}, daysingang = 8 WHERE userid = {who}")
    if role == "spy":
        sql(f"INSERT INTO v4_spies (userid, home, handler, target, home_name, target_name, state, asked, went, joined, level, purse, points, days) VALUES ({who}, {home}, {P1 if home == A else 0}, {target}, 'Lanterns', 'Ninth Street', 'in', 1, UNIX_TIMESTAMP() - 9 * 86400, UNIX_TIMESTAMP() - 8 * 86400, 20, {purse}, 5, 33)")
    for _ in range(traces):
        sql(f"INSERT INTO v4_spy_traces (gang, spy, at, kind, clue, text, fits) VALUES ({target}, 0, UNIX_TIMESTAMP() - 60, 'vault', 'over', 'A trace.', '{who},{CREW[0]}')")


def clear():
    for t in ("v4_spies", "v4_spy_traces", "v4_spy_hearings", "v4_spy_votes", "v4_spy_told", "v4_spy_stories", "v4_spy_reports"):
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET gang = {A}, money = 10000, hospital = 0, daysingang = 33 WHERE userid = {P2}")
    sql(f"UPDATE gangs SET gangMONEY = 400000 WHERE gangID IN ({A}, {B})")


def hearings(srv):
    clear()
    inside(traces=1)
    spy(srv, "player3", do="accuse", who=P2, sentence="fine")
    check(num("SELECT COUNT(*) FROM v4_spy_hearings") == 0, "one trace is a feeling and not a case")
    inside(role="", traces=1)
    spy(srv, "player2", do="accuse", who=CREW[0], sentence="fine")
    spy(srv, "player3", do="accuse", who=P1, sentence="fine")
    spy(srv, "player3", do="accuse", who=P2, sentence="hang")
    check(num("SELECT COUNT(*) FROM v4_spy_hearings") == 0, "nor can a member without the rank call one, or on an outsider, or for a sentence there is not")
    at_once(srv, "spy.php", [("player3", {"do": "accuse", "who": P2, "sentence": "fine"})] * 3)
    h = num("SELECT id FROM v4_spy_hearings")
    check(num("SELECT COUNT(*) FROM v4_spy_hearings") == 1, "with two traces there is a hearing, and one of it")
    spy(srv, "player2", do="vote", id=h, guilty=0)
    spy(srv, "player1", do="vote", id=h, guilty=0)
    check(num("SELECT COUNT(*) FROM v4_spy_votes") == 0, "the accused has no vote, and nor has an outsider")
    spy(srv, "player2", do="answer", id=h, answer="calm")
    check(one("SELECT answer FROM v4_spy_hearings") == "calm", "but they can answer")
    at_once(srv, "spy.php", [("player3", {"do": "vote", "id": h, "guilty": 1})] * 4)
    check(sql("SELECT yes, no FROM v4_spy_hearings")[0] == ["1", "0"], "one member, one vote")
    sql(f"INSERT INTO v4_spy_votes VALUES ({h}, {CREW[0]}, 1)")
    sql("UPDATE v4_spy_hearings SET yes = 2")
    before = money()
    php(f"spy_hearing_settle({h}); spy_hearing_settle({h});")
    fine = num("SELECT sum FROM v4_spy_hearings")
    check(one("SELECT state FROM v4_spy_hearings") == "guilty" and num(f"SELECT gang FROM users WHERE userid = {P2}") == 0, "found out: they are out of the gang")
    check(0 < fine <= 1000 and num(f"SELECT money FROM users WHERE userid = {P2}") == 10000 - fine, "the fine is a tenth of what they had on them at most", fine)
    check(money() == before + fine and num("SELECT pay FROM v4_spies") == 0, "nothing is paid, and the purse goes home", (before, fine, money()))
    check("Lanterns" in login(srv, "admin").get("/spy.php")[2], "and everybody can see who had sent them")
    check("Go home" in login(srv, "player2").get("/spy.php")[2], "their own chair has been kept")
    at_once(srv, "spy.php", [("player2", {"do": "home"})] * 3)
    check(sql(f"SELECT gang, daysingang FROM users WHERE userid = {P2}")[0] == [str(A), "33"], "and they go back to it")
    # the wrong person
    clear()
    inside(role="", traces=2)
    spy(srv, "player3", do="accuse", who=P2, sentence="ward")
    h = num("SELECT id FROM v4_spy_hearings")
    sql("UPDATE v4_spy_hearings SET yes = 3, ends = UNIX_TIMESTAMP() - 1")
    before, cash = vault(B), num(f"SELECT money FROM users WHERE userid = {P2}")
    login(srv, "player3").get("/spy.php")
    sorry = num("SELECT sum FROM v4_spy_hearings")
    check(one("SELECT state FROM v4_spy_hearings") == "wrong" and sql(f"SELECT gang, hospital FROM users WHERE userid = {P2}")[0] == [str(B), "0"], "somebody honest keeps their place, whatever the vote")
    check(sorry > 0 and vault(B) == before - sorry and num(f"SELECT money FROM users WHERE userid = {P2}") == cash + sorry and sorry <= before // 10, "and the vault says sorry", sorry)
    sql("UPDATE v4_spy_hearings SET ends = ends - 3 * 86400")
    spy(srv, "player3", do="accuse", who=CREW[0], sentence="door")
    check(num("SELECT COUNT(*) FROM v4_spy_hearings") == 1, "whoever got it wrong holds their tongue for a week")
    # gone before the vote
    clear()
    inside(traces=2)
    spy(srv, "player3", do="accuse", who=P2, sentence="ward")
    full = int(php("echo spy_worth($db->row('SELECT * FROM v4_spies'), 'home');"))
    spy(srv, "player2", do="out")
    check(one("SELECT how FROM v4_spies") == "ran" and 0 < num("SELECT pay FROM v4_spies") < full, "with the chairs out they can still run, for less")
    php("$db->exec('UPDATE v4_spy_hearings SET ends = 1'); spies_tick();")
    check(one("SELECT state FROM v4_spy_hearings") == "ran" and num(f"SELECT hospital FROM users WHERE userid = {P2}") == 0, "and nothing happens to them afterwards")


def residents(srv):
    clear()
    sql(f"UPDATE users SET gang = 0 WHERE userid = {P2}")
    spy(srv, "player2", do="hire", target=B)
    check(num("SELECT COUNT(*) FROM v4_spies") == 0, "Mrs Ambler sends nobody into a players' gang")
    at_once(srv, "spy.php", [("player2", {"do": "hire", "target": R})] * 3)
    check(sql("SELECT COUNT(*), MAX(home) FROM v4_spies")[0] == ["1", "0"], "she does into one that residents run, once")
    clear()
    inside(target=R, home=0, traces=0, purse=0)
    r = php(f"""$m = spy_live({P2}); $now = time();
        foreach ([1, 2, 3, 4, 5] as $i) $db->insert('v4_spy_traces', ['gang' => {R}, 'spy' => $m['id'], 'at' => $now - $i, 'kind' => 'vault', 'clue' => 'over', 'text' => 'x', 'fits' => '{P2}']);
        for ($i = 0; $i < 200 && spy_hearing({R}) === null; $i++) spy_resident_desk($m, $now); $h = spy_hearing({R}); echo $h['accused'], ' ';
        $t = spy_gang_traces({R}); echo spy_mood($h, $t, 0) > 50 ? 'guilty ' : 'clear ', spy_mood(['answer' => 'work'] + $h, $t, 120) > 50 ? 'guilty' : 'clear';""")
    check(r == f"{P2} guilty clear", "residents put the chairs out when it comes down to somebody, and hard work speaks for them", r)
    h = num("SELECT id FROM v4_spy_hearings")
    php(f"spy_hearing_settle({h});")
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == 0 and num(f"SELECT hospital FROM users WHERE userid = {P2}") <= 60, "and throw them out for it")
    # a resident in a players' gang
    clear()
    inside(home=R, who=FOLK[4], target=B, traces=2)
    sql("UPDATE v4_spies SET handler = 0, purse = 0")
    r = php(f"$n = (int)$db->value('SELECT COUNT(*) FROM v4_spy_traces'); spy_resident_turn($db->row('SELECT * FROM v4_spies'), time(), 'vault'); echo $db->value('SELECT COUNT(*) FROM v4_spy_traces') - $n;")
    check(r == "1", "a resident who writes home leaves traces as well", r)
    sql("UPDATE v4_spies SET report_at = 0")
    spy(srv, "player3", do="accuse", who=FOLK[4], sentence="door")
    sql("UPDATE v4_spy_hearings SET yes = 3, ends = 1")
    sql("UPDATE v4_spies SET report_at = 0")                 # busy with a letter: once in thirty, a resident who is accused runs before the vote
    respect = num(f"SELECT gangRESPECT FROM gangs WHERE gangID = {B}")
    php("spies_tick();")
    check(one("SELECT state FROM v4_spy_hearings") == "guilty" and num(f"SELECT gangRESPECT FROM gangs WHERE gangID = {B}") == respect + 5 and num(f"SELECT gang FROM users WHERE userid = {FOLK[4]}") == R, "found out, they go home, and it is worth some respect",
          (sql("SELECT state, yes, live, ends FROM v4_spy_hearings"), respect, num(f"SELECT gangRESPECT FROM gangs WHERE gangID = {B}"), num(f"SELECT gang FROM users WHERE userid = {FOLK[4]}"), R, sql("SELECT state, how FROM v4_spies")))


DEAL = {"do": "offer", "war": 1, "blocks": 1, "spies": 1, "arms": "def", "cut": 10, "cut_by": "us", "days": 14, "bond": 20000, "penalty": 50, "dowry": 10000, "dowry_by": "us"}


def treaties(srv):
    clear()
    sql(f"UPDATE users SET gang = {A} WHERE userid = {P2}")
    total = money()
    pact(srv, "player2", to=B, **DEAL)
    check(num("SELECT COUNT(*) FROM v4_pacts") == 0, "only the president offers a treaty")
    for change, what in (({"bond": 200000}, "no more than a quarter of the vault goes into one"), ({"days": 9}, "the length is one of three"), ({"penalty": 1}, "and so is the penalty"), ({"to": A}, "not with yourself"),
                         ({"war": 0, "blocks": 0, "spies": 0, "arms": "", "cut": 0}, "it has to say something"), ({"cut": 99}, "a share is one of three")):
        r = pact(srv, "player1", **dict({"to": B}, **dict(DEAL, **change)))
        check(num("SELECT COUNT(*) FROM v4_pacts") == 0, what, said(r))
    at_once(srv, "pacts.php", [("player1", dict(DEAL, to=B, hidden=1))] * 3)
    check(num("SELECT COUNT(*) FROM v4_pacts") == 1 and vault(A) == 400000, "offered three times at once, one offer, and nothing paid yet")
    p = num("SELECT id FROM v4_pacts")
    pact(srv, "player1", do="sign", pact=p)
    check(one("SELECT state FROM v4_pacts") == "offer", "you cannot sign for the other side")
    at_once(srv, "pacts.php", [("player3", {"do": "sign", "pact": p})] * 4)
    check(one("SELECT state FROM v4_pacts") == "on" and vault(A) == 370000 and vault(B) == 380000 and money() == total, "signed once: bonds and dowry are held by the city", (vault(A), vault(B)))
    # quiet
    seen = login(srv, "admin").get("/pacts.php")[2]
    check("l-pact" not in seen and "l-quiet" not in seen, "a quiet treaty is on nobody's map")
    check("l-quiet" in login(srv, "player3").get("/pacts.php")[2], "but it is on theirs")
    # a block: a member is stopped, whoever decides on war breaks it
    sql(f"SET SESSION sql_mode = ''; INSERT INTO v4_blocks (id, userid, since) VALUES (102, {CREW[3]}, UNIX_TIMESTAMP())")
    r = php(f"echo pact_forbids({A}, {B}, {P2}) !== null ? 1 : 0, pact_forbids({A}, {B}, {P1}) === null ? 1 : 0, pact_warning({A}, {B}) !== '' ? 1 : 0, pact_forbids({A}, {R}, {P2}) === null ? 1 : 0;")
    check(r == "1111", "an ordinary member cannot break it at an ally's block, and whoever can is told the price", r)
    php(f"$db->insert('v4_leans', ['block' => 102, 'by_user' => {P1}, 'by_name' => 'player1', 'against' => {CREW[3]}, 'opens' => time() + 9999, 'log' => '[]', 'started' => time()]); pact_leaned({P1}, 102); pact_leaned({P1}, 102);")
    check(sql("SELECT how, broke, broke_term, paid FROM v4_pacts")[0] == ["broken", "a", "blocks", "10000"], "a move on it is a broken word", sql("SELECT how, broke, broke_term, paid FROM v4_pacts"))
    check(vault(A) == 380000 and vault(B) == 420000 and money() == total, "half the bond and the dowry go to the other side, and nothing is lost on the way", (vault(A), vault(B)))
    check(num(f"SELECT COUNT(*) FROM v4_pact_book WHERE gang = {A} AND kept = 0") == 1 and "0 promises kept, 1 broken" in login(srv, "admin").get(f"/gangs.php?action=view&ID={A}")[2], "it is in the book, and on the gang's page")
    pact(srv, "player1", to=B, **DEAL)
    check(num("SELECT COUNT(*) FROM v4_pacts") == 1, "and the two cannot sign again for a while")


def fresh(terms, **more):
    """a treaty in force between the Lanterns and the Ninth Street, with bonds of 20,000 held"""
    for t in ("v4_pacts", "v4_pact_calls", "v4_pact_book", "gangwars", "v4_wars", "v4_leans"):
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE gangs SET gangMONEY = 400000, gangRESPECT = 100")
    f = dict(dict(a=A, b=B, a_name="'Lanterns'", b_name="'Ninth Street'", by_a=P1, by_b=P3, state="'on'", terms=f"'{terms}'", length=14, bond=20000, penalty=100, held_a=20000, held_b=20000, offered=1, signed="UNIX_TIMESTAMP() - 7 * 86400", ends="UNIX_TIMESTAMP() + 7 * 86400"), **more)
    sql(f"INSERT INTO v4_pacts ({', '.join(f)}) VALUES ({', '.join(str(v) for v in f.values())})")
    return num("SELECT id FROM v4_pacts")


def endings(srv):
    fresh('{"war":1,"cut":[10,"a"]}', dowry=5000, held_d=5000, payer="'a'", ends="UNIX_TIMESTAMP() - 1", week="'x'")
    total = money()
    php("pacts_tick(); pacts_tick();")
    check(one("SELECT how FROM v4_pacts") == "kept" and vault(A) == 420000 and vault(B) == 425000 and money() == total, "one that runs its time pays the bonds back, and the dowry over", (vault(A), vault(B)))
    check(num("SELECT COUNT(*) FROM v4_pact_book WHERE kept = 1") == 4 and num("SELECT COUNT(*) FROM v4_pact_book WHERE kept = 0") == 0, "every promise kept is a line in the book")
    # the Monday share
    p = fresh('{"cut":[10,"a"]}', week="'2020-W01'")
    php(f"""$w = turf_week(); $db->exec("UPDATE settings SET conf_value = ? WHERE conf_name = 'engine_turf_week'", [$w]);
        $db->run("REPLACE INTO v4_block_pay (week, gang, blocks, money) VALUES ('2020-W02', {A}, 3, 30000)"); pact_cut({p}, time()); pact_cut({p}, time());""")
    check(vault(A) == 397000 and vault(B) == 403000, "a share of the streets is paid once for each week", (vault(A), vault(B)))
    # notice
    p = fresh('{"war":1}', dowry=14000, held_d=14000, payer="'b'")
    pact(srv, "player3", do="notice", pact=p)
    check(one("SELECT notice FROM v4_pacts") == "b" and one("SELECT state FROM v4_pacts") == "on", "notice leaves it in force for three days")
    sql("UPDATE v4_pacts SET ends = UNIX_TIMESTAMP() - 1")
    php("pacts_tick();")
    check(sql("SELECT how, broke FROM v4_pacts")[0] == ["notice", ""] and 426900 <= vault(A) <= 427100 and vault(A) + vault(B) == 854000, "then bonds go back, and the dowry by the days that were served", (vault(A), vault(B)))
    # torn up
    p = fresh('{"war":1}')
    at_once(srv, "pacts.php", [("player1", {"do": "tear", "pact": p})] * 3)
    check(vault(A) == 400000 and vault(B) == 440000 and num("SELECT COUNT(*) FROM v4_pact_book WHERE kept = 0") == 1, "torn up three times at once, it costs the bond once", (vault(A), vault(B)))
    # war on each other
    fresh('{"war":1}')
    sql(f"UPDATE users SET level = level + 20 WHERE gang = {A}")       # near enough in strength to be declared on
    php(f"gang_declare({B}, {P3}, {A});")
    sql(f"UPDATE users SET level = level - 20 WHERE gang = {A}")
    check(sql("SELECT how, broke, broke_term FROM v4_pacts")[0] == ["broken", "b", "war"], "war on an ally breaks it, by whoever declared")
    # a spy found out
    fresh('{"spies":1}')
    php(f"pact_spied({A}, {B}, 'player2');")
    check(sql("SELECT how, broke, broke_term FROM v4_pacts")[0] == ["broken", "a", "spies"], "so does a spy found out, where there was a promise about it")
    # a gang closes
    fresh('{"war":1}')
    r = php(f"echo pact_fold({A});")
    check(r == "20000" and vault(B) == 420000 and num("SELECT held_a + held_b FROM v4_pacts") == 0, "a gang that closes takes its own bond with it", (r, vault(B)))


def ask(srv, who=P2, target=B, purse=5000):
    """the Lanterns ask somebody to go; the number of the row"""
    spy(srv, "player1", do="ask", who=who, target=target, purse=purse)
    return num("SELECT MAX(id) FROM v4_spies")


def new_offer(terms='{"spies":1}', bond=50000):
    p = fresh(terms, bond=bond, held_a=0, held_b=0, state="'offer'", offered="UNIX_TIMESTAMP()", signed=0, ends=0)
    return p


def bonds(srv):
    """a treaty that says no spies, and somebody asked, on the step or inside when it was signed"""
    clear()
    p = new_offer()
    sql(f"UPDATE users SET level = 20 WHERE userid = {OURS[0]}")
    row = ask(srv)
    decoy = ask(srv, who=OURS[0], target=R, purse=0)
    total = money()
    pact(srv, "player3", do="sign", pact=p)
    check(sql(f"SELECT state, how, refund FROM v4_spies WHERE id = {row}")[0] == ["over", "off", "0"] and vault(A) == 350000 and vault(B) == 350000 and money() == total, "signed: whoever was only asked is not to go, and the purse is back", (sql("SELECT state, how, refund FROM v4_spies"), vault(A), money(), total))
    check(one(f"SELECT state FROM v4_spies WHERE id = {decoy}") == "asked", "a job somewhere else is no business of the treaty")
    spy(srv, "player2", do="yes")
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == A, "it is too late to say yes")
    sql("DELETE FROM v4_spies")
    r = spy(srv, "player1", do="ask", who=P2, target=B, purse=0)
    check(num("SELECT COUNT(*) FROM v4_spies") == 0 and "no spies between you" in r, "and nobody new can be asked", said(r))
    # an asking the signing missed still does not let anybody go
    sql(f"INSERT INTO v4_spies (userid, home, handler, target, home_name, target_name, asked, level, purse) VALUES ({P2}, {A}, {P1}, {B}, 'Lanterns', 'Ninth Street', UNIX_TIMESTAMP(), 20, 0)")
    r = spy(srv, "player2", do="yes")
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == A and "signed something" in r, "nor go on an old asking", said(r))
    # a busy one, who was never told, is called off the same way
    clear()
    p = new_offer()
    sql(f"INSERT INTO v4_spies (userid, live, role, home, handler, target, home_name, target_name, asked, level, purse) VALUES ({P2}, NULL, 'busy', {A}, {P1}, {B}, 'Lanterns', 'Ninth Street', UNIX_TIMESTAMP(), 20, 700)")
    n = num(f"SELECT COUNT(*) FROM events WHERE evUSER = {P2}")
    pact(srv, "player3", do="sign", pact=p)
    check(one("SELECT how FROM v4_spies") == "off" and vault(A) == 350700 and num(f"SELECT COUNT(*) FROM events WHERE evUSER = {P2}") == n, "one that was never passed on comes back too, and its person hears nothing", (sql("SELECT state, how FROM v4_spies"), vault(A)))
    # somebody inside: said before signing, said again after, to the one side only
    clear()
    p = new_offer()
    inside(traces=2)
    sql("DELETE FROM events")
    mine, theirs = login(srv, "player1").get("/pacts.php")[2], login(srv, "player3").get("/pacts.php")[2]
    check("you have somebody in there" in mine and "You have somebody</a> at Ninth Street" in mine, "a gang about to sign is told that it has somebody inside")
    check("somebody in there" not in theirs and "You have somebody" not in theirs and "somebody in there" not in login(srv, "player2").get("/pacts.php")[2], "the other side is not, and nor is the spy's new gang")
    r = pact(srv, "player3", do="sign", pact=p)
    check(num(f"SELECT COUNT(*) FROM events WHERE evUSER = {P1} AND evTEXT LIKE '%Call them home%'") == 1 and num(f"SELECT COUNT(*) FROM events WHERE evUSER <> {P1} AND evTEXT LIKE '%Call them home%'") == 0 and "spies" not in said(r).lower(), "once it is signed, whoever sent them hears how long they have, and nobody else", said(r))
    check("Call this one home before" in login(srv, "player1").get("/spy.php")[2], "and the back office says so")
    # the recall
    row = num("SELECT id FROM v4_spies")
    sql(f"UPDATE gangs SET gangVICEPRES = {P2} WHERE gangID = {B}")
    spy(srv, "player3", do="recall", id=row)
    spy(srv, "player2", do="recall", id=row)
    check(one("SELECT state FROM v4_spies") == "in", "nobody else can call them home")
    total, cash = money(), num(f"SELECT money FROM users WHERE userid = {P2}")
    at_once(srv, "spy.php", [("player1", {"do": "recall", "id": row})] * 4)
    pay = num("SELECT pay FROM v4_spies")
    check(sql(f"SELECT gang, daysingang FROM users WHERE userid = {P2}")[0] == [str(A), "33"] and one("SELECT how FROM v4_spies") == "home" and num(f"SELECT gangVICEPRES FROM gangs WHERE gangID = {B}") == P3, "called home four times at once, they are in their old chair, once", sql("SELECT state, how, back FROM v4_spies"))
    check(pay > 0 and num(f"SELECT money FROM users WHERE userid = {P2}") == cash + pay and money() == total - pay and num("SELECT SUM(refund) FROM v4_spies") == 0, "paid once for what they sent, and the rest is in the vault", (pay, total, money()))
    seen = " ".join(x[0] for x in sql(f"SELECT gevTEXT FROM gangevents WHERE gevGANG = {B} ORDER BY gevID DESC LIMIT 1")).lower()
    check("left the gang" in seen and "home" not in seen and "spy" not in seen, "the gang they were in sees somebody leave, and no more", seen[-300:])
    # accused, called home, and the vote
    clear()
    fresh('{"spies":1}', signed="UNIX_TIMESTAMP() - 9 * 86400", bond=100000, held_a=100000, held_b=100000)
    inside(traces=2)
    spy(srv, "player3", do="accuse", who=P2, sentence="ward")
    spy(srv, "player1", do="recall", id=num("SELECT id FROM v4_spies"))
    sql("UPDATE v4_spy_hearings SET yes = 3, ends = 1")
    php("spies_tick();")
    check(one("SELECT how FROM v4_spies") == "ran" and one("SELECT state FROM v4_spy_hearings") == "ran" and one("SELECT state FROM v4_pacts") == "on" and num(f"SELECT hospital FROM users WHERE userid = {P2}") == 0, "called home with the chairs out, there is nobody to find, and the treaty holds")
    # asked, and on the step
    clear()
    sql("DELETE FROM v4_pacts")
    row = ask(srv)
    spy(srv, "player1", do="recall", id=row)
    check(one("SELECT how FROM v4_spies") == "off" and vault(A) == 400000 and num(f"SELECT COUNT(*) FROM events WHERE evUSER = {P2} AND evTEXT LIKE '%quiet job is off%'") == 1, "an asking can be taken back")
    row = ask(srv)
    spy(srv, "player2", do="yes")
    spy(srv, "player1", do="recall", id=row)
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == A and vault(A) == 400000 and one(f"SELECT how FROM v4_spies WHERE id = {row}") == "home", "and somebody on the step called back in", sql("SELECT state, how, refund FROM v4_spies"))
    # left in there on purpose: the word is broken, and it moves nothing across
    def found(signed):
        clear()
        fresh('{"spies":1}', signed=f"UNIX_TIMESTAMP() - {signed}", bond=100000, held_a=100000, held_b=100000)
        inside(traces=2, purse=0)
        spy(srv, "player3", do="accuse", who=P2, sentence="door")
        sql("UPDATE v4_spy_hearings SET yes = 3, ends = 1")
        php("spies_tick();")
    found(86400)
    check(one("SELECT state FROM v4_spy_hearings") == "guilty" and one("SELECT state FROM v4_pacts") == "on", "found out within the two days, nothing is broken")
    found(3 * 86400)
    check(sql("SELECT how, broke, paid FROM v4_pacts")[0] == ["broken", "a", "100000"] and vault(A) == 400000 and vault(B) == 500000, "found out after that, the bond is lost and the other side has only its own back", (sql("SELECT how, broke, paid FROM v4_pacts"), vault(A), vault(B)))
    check("was forfeit" in login(srv, "player3").get("/pacts.php")[2], "and the page says that it went to neither")
    # residents keep to it at once
    clear()
    fresh('{"spies":1}', a=R, a_name="'Test Clerks'", by_a=FOLK[0])
    inside(home=R, who=FOLK[4], traces=0)
    sql("UPDATE v4_spies SET handler = 0, purse = 0")
    php("spy_resident_turn($db->row('SELECT * FROM v4_spies'), time());")
    check(num(f"SELECT gang FROM users WHERE userid = {FOLK[4]}") == R, "residents who have signed call theirs home themselves")


def quiet_no(srv):
    """nobody learns from a refusal that there are spies about"""
    clear()
    sql("DELETE FROM v4_pacts")
    for u in OURS:
        sql(f"INSERT INTO v4_spies (userid, home, handler, target, home_name, target_name, state, asked, went, joined, level) VALUES ({u}, {R}, 0, {B}, 'x', 'Ninth Street', 'in', 1, 1, 1, 20)")
    full = spy(srv, "player1", do="ask", who=P2, target=B, purse=900)
    check("stranger" not in said(full) and one("SELECT role FROM v4_spies WHERE home = 1") == "busy" and vault(A) == 399100, "a house with two strangers in it: the asking goes out like any other", said(full))
    page = login(srv, "player1").get("/spy.php")[2]
    check("Has been asked, and has not answered" in page and "Walk out" not in login(srv, "player2").get("/spy.php")[2], "and looks like any other in the back office")
    sql("UPDATE v4_spies SET asked = asked - 86400 WHERE home = 1")
    php("spies_tick();")
    check(one("SELECT how FROM v4_spies WHERE home = 1") == "refused" and vault(A) == 400000, "until the answer is no, and the purse is back")
    sql("DELETE FROM v4_spies")
    empty = spy(srv, "player1", do="ask", who=P2, target=B, purse=900)
    check(said(empty) == said(full), "word for word what is said about an empty one", (said(full), said(empty)))
    clear()
    sql(f"UPDATE users SET gang = 0 WHERE userid = {P2}")
    for u in OURS:
        sql(f"INSERT INTO v4_spies (userid, home, handler, target, home_name, target_name, state, asked, went, joined, level) VALUES ({u}, 0, 0, {R}, 'x', 'Test Clerks', 'in', 1, 1, 1, 20)")
    spy(srv, "player2", do="hire", target=R)
    check(num(f"SELECT COUNT(*) FROM v4_spies WHERE userid = {P2}") == 1, "nor does Mrs Ambler say who else she has sent")


def purses(srv):
    """the gang that put a purse up closes before it comes back"""
    def purse_of():
        return num(f"SELECT SUM(money) FROM users WHERE userid IN ({P1}, {P2}, {P3}, {OURS[0]}, {OURS[1]})") + money()
    close = f"$db->transaction(function () use ($db) {{ gang_lock('SELECT userid FROM users WHERE userid IN (%s) ORDER BY userid FOR UPDATE', 'userid', gang_close_people({A})); gang_close($db->row('SELECT * FROM gangs WHERE gangID = {A} FOR UPDATE')); }}); spies_tick(); echo 'done';"

    def again():
        reset()
        clear()
        sql("DELETE FROM v4_pacts")
    for state in ("asked", "busy", "in", "refund"):
        again()
        if state in ("asked", "busy"):
            ask(srv)
            if state == "busy":
                sql("UPDATE v4_spies SET role = 'busy', live = NULL")
        else:
            inside(traces=0)
            if state == "refund":
                sql("UPDATE v4_spies SET live = NULL, state = 'over', how = 'gone', refund = 5000, ended = UNIX_TIMESTAMP()")
        before, cash = purse_of(), num(f"SELECT money FROM users WHERE userid = {P2}")
        r = php(close)
        check(r == "done" and purse_of() == before and num("SELECT COALESCE(SUM(refund), 0) FROM v4_spies") == 0 and num("SELECT COUNT(*) FROM v4_spies WHERE live = 1 OR state = 'asked'") == 0, f"a gang closes with a purse out ({state}): every dollar of it is somebody's", (r, before, purse_of(), sql("SELECT state, how, refund FROM v4_spies")))
        if state == "in":
            pay = num("SELECT pay FROM v4_spies")
            check(pay > 0 and num(f"SELECT money FROM users WHERE userid = {P2}") == cash + pay and num(f"SELECT gang FROM users WHERE userid = {P2}") == B, "the agent is paid for what they sent, and belongs where they are", (pay, cash))
            check(php(f"echo (int)spy_hands_off({P2}, {B});") == "1", "but keeps their hands off that vault for a while")
    pages(srv, "with the gang gone")
    # a gang that went some other way: to whoever put it up
    again()
    inside(traces=0)
    sql(f"UPDATE v4_spies SET live = NULL, state = 'over', how = 'gone', refund = 5000, ended = UNIX_TIMESTAMP()")
    sql(f"DELETE FROM gangs WHERE gangID = {A}")
    cash = num(f"SELECT money FROM users WHERE userid = {P1}")
    php("spies_tick(); spies_tick();")
    check(num(f"SELECT money FROM users WHERE userid = {P1}") == cash + 5000 and num("SELECT refund FROM v4_spies") == 0, "with no vault to go to, a purse goes to whoever put it up")
    reset()
    check("shared out with the vault" in login(srv, "player1").get("/spy.php")[2], "and the page says where it goes")


def deleted(srv):
    """at every stage, somebody or some gang that is not there any more"""
    boss = login(srv, "admin")

    def gone(u):
        """as staff do it: the two pages of staff_users.php"""
        t = re.search(r"name='verf' value='([^']+)'", boss.get(f"/staff_users.php?action=deluser&XID={u}")[2])
        page = boss.get("/staff_users.php?action=deluser&step=2", {"user": u, "verf": t.group(1) if t else "x"})[2]
        t = re.search(r"action='staff_users.php\?action=deluser&(?:amp;)?step=3'.*?name='verf' value='([^']+)'", page, re.S)
        boss.get("/staff_users.php?action=deluser&step=3", {"userid": u, "yesorno": "Yes", "verf": t.group(1) if t else "x"})
        if num(f"SELECT COUNT(*) FROM users WHERE userid = {u}"):
            check(False, f"staff delete player {u}", said(page))
    S, H = OURS                                         # the spy, and whoever sent them

    def scene(state):
        reset()
        clear()
        sql("DELETE FROM v4_pacts")
        sql(f"UPDATE users SET level = 20 WHERE userid IN ({S}, {H})")
        sql(f"INSERT INTO v4_spies (userid, live, role, home, handler, target, home_name, target_name, state, asked, went, joined, level, purse, points) VALUES ({S}, {'NULL' if state == 'busy' else 1}, '{'busy' if state == 'busy' else 'spy'}', {A}, {H}, {B}, 'Lanterns', 'Ninth Street', '{'asked' if state in ('asked', 'busy') else ('in' if state == 'hearing' else state)}', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 20, 5000, 5)")
        sql(f"UPDATE gangs SET gangMONEY = 395000 WHERE gangID = {A}")
        if state in ("out", "in", "hearing"):
            sql(f"UPDATE users SET gang = {B if state != 'out' else 0} WHERE userid = {S}")
        if state == "hearing":
            sql(f"INSERT INTO v4_spy_hearings (gang, accused, name, caller, caller_name, at, ends, sentence, yes) VALUES ({B}, {S}, 'Accused', {CREW[0]}, 'Caller', 1, UNIX_TIMESTAMP() + 9999, 'ward', 3)")
    for state in ("asked", "busy", "out", "in", "hearing"):
        scene(state)
        gone(S)
        php("spies_tick(); spies_tick();")
        if state == "busy":
            sql("UPDATE v4_spies SET asked = asked - 86400")
            php("spies_tick();")
        check(vault(A) == 400000 and num("SELECT COUNT(*) FROM v4_spies WHERE state <> 'over' OR live = 1 OR refund > 0") == 0, f"the spy deleted ({state}): it is over, and the whole purse is back", (vault(A), sql("SELECT state, how, refund FROM v4_spies")))
        pages(srv, f"the spy deleted ({state})")
        if state == "hearing":
            sql("UPDATE v4_spy_hearings SET ends = 1")
            php("spies_tick();")
            check(one("SELECT state FROM v4_spy_hearings") == "ran", "and the chairs are put away")
        scene(state)
        gone(H)
        pages(srv, f"whoever sent them deleted ({state})")
        row = num("SELECT id FROM v4_spies")
        spy(srv, "player1", do="recall", id=row)
        pay = num("SELECT pay FROM v4_spies")
        check(one("SELECT state FROM v4_spies") == "over" and vault(A) == 400000 - pay and num(f"SELECT gang FROM users WHERE userid = {S}") == A, f"whoever sent them deleted ({state}): somebody else can still call them home", (vault(A), pay, sql("SELECT state, how, refund FROM v4_spies")))
    # the accuser, and the owner of either gang, with a hearing on
    for who, what in ((CREW[0], "the accuser"), (P3, "the owner of the gang they are in"), (P1, "the owner of their own gang")):
        scene("hearing")
        if who in (P1, P3):                              # a test login is not to be deleted for real
            sql(f"UPDATE gangs SET gangPRESIDENT = 99999 WHERE gangID = {A if who == P1 else B}")
            sql(f"UPDATE users SET gang = 0 WHERE userid = {who}")
        else:
            gone(who)
        fresh('{"spies":1}', bond=100000, held_a=100000, held_b=100000)
        sql(f"UPDATE gangs SET gangMONEY = 395000 WHERE gangID = {A}")
        pages(srv, f"{what} deleted")
        sql("UPDATE v4_spy_hearings SET ends = 1")
        php("spies_tick(); pacts_tick();")
        state = "on" if who == P1 else "over"
        check(one("SELECT state FROM v4_spy_hearings") == "guilty" and num("SELECT SUM(refund) FROM v4_spies") == 0 and one("SELECT state FROM v4_pacts") == state and vault(A) == 400000, f"{what} deleted: the hearing still ends, and the purse goes home", (sql("SELECT state FROM v4_spy_hearings"), sql("SELECT state, how FROM v4_pacts"), vault(A)))
    # an offer from a gang whose owner has gone can still be signed, and one that runs out pays out
    reset()
    p = new_offer(bond=1000)
    sql(f"UPDATE gangs SET gangPRESIDENT = 99999 WHERE gangID = {A}")
    pact(srv, "player3", do="sign", pact=p)
    check(one("SELECT state FROM v4_pacts") == "on", "an offer whose writer has gone is still an offer")
    sql("UPDATE v4_pacts SET ends = 1")
    php("pacts_tick();")
    check((vault(A), vault(B)) == (400000, 400000), "and what the city held comes back", (vault(A), vault(B)))
    # a whole gang: gone without a word, at every stage
    for state in ("asked", "out", "in", "hearing"):
        for g in (A, B):
            scene(state)
            fresh('{"war":1}')
            sql(f"UPDATE gangs SET gangMONEY = 395000 WHERE gangID = {A}")
            sql(f"DELETE FROM gangs WHERE gangID = {g}")
            sql(f"UPDATE users SET gang = 0 WHERE gang = {g}")
            sql("UPDATE v4_spy_hearings SET ends = 1")
            for u in ("player1", "player2", "player3"):
                login(srv, u).get("/spy.php")
            cash = num(f"SELECT money FROM users WHERE userid = {H}") + num(f"SELECT money FROM users WHERE userid = {S}")
            php("spies_tick(); pacts_tick(); spies_tick(); $db->exec('UPDATE v4_spies SET asked = asked - 9 * 86400, went = went - 9 * 86400'); spies_tick();")
            left = num("SELECT COUNT(*) FROM v4_spies WHERE (state <> 'over' OR refund > 0)") if g == B or state == "asked" else num("SELECT COUNT(*) FROM v4_spies WHERE refund > 0")
            rest = vault(B) if g == A else vault(A)
            check(left == 0 and num("SELECT COUNT(*) FROM v4_spy_hearings WHERE live = 1") == 0 and one("SELECT how FROM v4_pacts") == "folded" and num("SELECT held_a + held_b FROM v4_pacts") == 0 and (rest == 420000 or g == B), f"{'their own gang' if g == A else 'the gang they went to'} gone ({state}): everything ends, and what was held comes back", (left, rest, sql("SELECT state, how, refund FROM v4_spies"), sql("SELECT state, how FROM v4_pacts")))
            if g == B:
                got = vault(A) + num(f"SELECT money FROM users WHERE userid = {H}") + num(f"SELECT money FROM users WHERE userid = {S}") - cash
                check(got == 420000, "and so does the purse, less what was earned", got)
            pages(srv, f"a gang gone ({state})")


def rubbish(srv):
    """one bad row stops neither a page nor the clock"""
    reset()
    inside(traces=2)
    sql("UPDATE v4_spies SET talk_at = 0, trace_at = 0")
    sql(f"INSERT INTO v4_spy_stories (gang, userid, at, until, bait, told) VALUES ({B}, 1, 1, 2, 'nothing', '5'), ({B}, 1, 1, 2, 'van', '\"x\"')")
    sql(f"INSERT INTO v4_spy_hearings (gang, live, accused, name, caller, caller_name, at, ends, sentence, state) VALUES ({B}, NULL, 77777, 'x', 88888, 'y', 1, 2, 'zz', 'zz')")
    sql(f"INSERT INTO v4_spy_hearings (gang, accused, name, caller, caller_name, at, ends, sentence, answer) VALUES ({B}, {CREW[0]}, 'x', 88888, 'y', 1, 2000000000, 'zz', 'zz')")
    sql(f"INSERT INTO v4_spy_reports (spy, at, kind, points, text) SELECT id, 1, 'zz', 1, 'x' FROM v4_spies")
    for terms in ('5', '{"cut":7,"zz":1}', 'not json', '{"cut":[10,"q"]}'):
        p = fresh(terms, week="'x'")
    for i, terms in enumerate(('5', '{"cut":7}')):
        sql(f"INSERT INTO v4_pacts (a, b, a_name, b_name, by_a, state, terms, length, offered, signed, ends, week) VALUES ({A}, {R}, 'x', 'y', 1, 'on', '{terms}', 7, 1, 1, 2000000000, 'x')")
    pages(srv, "with bad rows about")
    # the first in the line throws whenever it is touched; the ones after it are still seen to
    r = php("""$n = 0; foreach ([1, 2, 3] as $i) { spy_try(function () use (&$n, $i, $db) { if ($i === 1) { $db->run('SELECT nothing FROM nowhere'); } if ($i === 2) { throw new TypeError('x'); } $n++; }); } echo '|', $n;""")
    check("|1" in r, "a row that cannot be read is noted, and the next is done", r)
    sql(f"INSERT INTO v4_spies (userid, home, handler, target, state, asked, went, joined, level, purse) VALUES ({OURS[0]}, {A}, {P1}, {B}, 'zz', 1, 1, 1, -5, 10), (77777, {A}, 88888, 99999, 'in', 1, 1, 1, 1, 10)")
    r = php("spies_tick(); pacts_tick(); echo '|done';")
    check("|done" in r and num("SELECT COUNT(*) FROM v4_spy_told") >= 1 and one("SELECT how FROM v4_spies WHERE userid = 77777") == "lost", "and the clock gets to the end of its list", r)
    reset()


def calls(srv):
    p = fresh('{"arms":"def"}')
    php(f"gang_declare({A}, {P1}, {R});")
    war = num("SELECT warID FROM gangwars")
    pact(srv, "player1", do="call", pact=p, war=war)
    check(num("SELECT COUNT(*) FROM v4_pact_calls") == 0, "nobody promised to come to a war you started yourself")
    sql("DELETE FROM gangwars")
    sql("DELETE FROM v4_wars")
    php(f"gang_declare({R}, {FOLK[0]}, {A});")
    war = num("SELECT warID FROM gangwars")
    at_once(srv, "pacts.php", [("player1", {"do": "call", "pact": p, "war": war})] * 3)
    check(num("SELECT COUNT(*) FROM v4_pact_calls WHERE state = 'open'") == 1, "called three times at once, one call")
    pact(srv, "player3", do="notice", pact=p)
    check(one("SELECT notice FROM v4_pacts") == "", "nobody gives notice while the bell is ringing")
    call = num("SELECT id FROM v4_pact_calls")
    pact(srv, "player1", do="come", call=call)
    check(num("SELECT COUNT(*) FROM gangwars") == 1, "only the gang that was called can answer")
    at_once(srv, "pacts.php", [("player3", {"do": "come", "call": call})] * 3)
    check(one("SELECT state FROM v4_pact_calls") == "met" and num(f"SELECT COUNT(*) FROM gangwars WHERE warDECLARER = {B} AND warDECLARED = {R}") == 1, "it comes, and is at war beside its ally")
    check(num(f"SELECT COUNT(*) FROM v4_pact_book WHERE gang = {B} AND term = 'arms' AND kept = 1") == 1, "which is a promise kept")
    # nobody comes
    p = fresh('{"arms":"def"}')
    php(f"gang_declare({R}, {FOLK[0]}, {A}); pact_call({A}, {P1}, {p}, (int)$db->value('SELECT warID FROM gangwars')); pacts_tick();")
    check(one("SELECT state FROM v4_pacts") == "on", "there is time to answer")
    php("$db->exec('UPDATE v4_pact_calls SET due = 1'); pacts_tick();")
    check(sql("SELECT how, broke, broke_term FROM v4_pacts")[0] == ["broken", "b", "arms"] and vault(A) == 440000, "and when it is up, the word is broken", sql("SELECT how, broke, broke_term FROM v4_pacts"))


def tempers(srv):
    fresh('{"war":1}')
    sql("DELETE FROM v4_pacts")
    r = pact(srv, "player1", do="offer", to=R, war=1, days=14, bond=0, penalty=100)
    check(one("SELECT how FROM v4_pacts") == "refused", "the Tally Clerks want something behind it", said(r))
    for charter in ("tally", "eels", "lamps", "widow"):
        sql(f"UPDATE v4_resident_gangs SET charter = '{charter}'; DELETE FROM v4_pacts")
        r = pact(srv, "player1", do="offer", to=R, war=1, arms="def", spies=1, days=14, bond=6000, penalty=100)
        check(one("SELECT how FROM v4_pacts") == "refused" and num("SELECT MAX(held_b) FROM v4_pacts") == 0, f"residents put up no more than $5,000 behind their word: {charter}", said(r))
    sql("UPDATE v4_resident_gangs SET charter = 'tally'; DELETE FROM v4_pacts")
    r = pact(srv, "player1", do="offer", to=R, war=1, days=14, bond=5000, penalty=100)
    check(num("SELECT COUNT(*) FROM v4_pacts WHERE state = 'on'") == 1, "and sign when there is", said(r))
    r = php("""$say = []; $p = ['signed' => time() - 9 * 86400, 'length' => 14, 'penalty' => 100, 'a' => 1, 'b' => 3, 'respect_a' => 100, 'respect_b' => 100] + $db->row("SELECT * FROM v4_pacts WHERE state = 'on'");
        foreach (['tally', 'lamps', 'choir', 'eels', 'widow'] as $c) $say[] = (int)pact_breaks($c, $p, 'b', time());
        $say[] = (int)pact_breaks('tally', ['penalty' => 25] + ['signed' => time() - 10 * 86400] + $p, 'b', time()); $say[] = (int)pact_breaks('choir', ['respect_a' => 1000] + $p, 'b', time()); echo implode($say);""")
    check(r == "0001011", "each breaks its word for its own reason, and for no other", r)
    sql("UPDATE v4_resident_gangs SET charter = 'eels'")
    sql("UPDATE v4_pacts SET signed = UNIX_TIMESTAMP() - 9 * 86400 WHERE state = 'on'")
    php("$set['resident_marks'] = '1'; $set['resident_paused'] = '0'; pact_residents(time());")
    check(num(f"SELECT COUNT(*) FROM v4_pact_book WHERE gang = {R} AND kept = 0") == 1 and num("SELECT COUNT(*) FROM v4_pacts WHERE state = 'on'") == 0, "the Eel Pie Regulars are good for about a week")


def secrets(srv):
    clear()
    fresh('{"war":1}', hidden=1, a=R, a_name="'Test Clerks'", by_a=FOLK[0])
    inside(traces=0)
    spy(srv, "player2", do="report", kind="pact")
    check("quiet treaty" in (one("SELECT text FROM v4_spy_reports") or ""), "a spy finds a quiet treaty", one("SELECT text FROM v4_spy_reports"))
    check("l-quiet" in login(srv, "player1").get("/pacts.php")[2] and "l-quiet" not in login(srv, "admin").get("/pacts.php")[2], "and it is on the map of whoever sent them, and nobody else")
    n = num("SELECT id FROM v4_spy_reports")
    spy(srv, "player3", do="expose", report=n)
    check(num("SELECT hidden FROM v4_pacts") == 1, "nobody else can give it to the paper")
    spy(srv, "player1", do="expose", report=n)
    check(num("SELECT hidden FROM v4_pacts") == 0, "they can")


def staff(srv):
    clear()
    boss = login(srv, "admin")

    def do(what, i):
        t = re.search(r"name='verf' value='([^']+)'", boss.get("/staff_spies.php")[2])
        return boss.get("/staff_spies.php", {"do": what, "id": i, "verf": t.group(1) if t else "x"})[2]
    check("staff-table" not in login(srv, "player1").get("/staff_spies.php")[2] and "Double agents" not in login(srv, "player1").get("/staff_spies.php")[2], "players cannot see the staff page")
    # somebody inside, made vice-president there, with letters written and a purse behind them
    inside(traces=2)
    sql(f"UPDATE v4_spies SET purse = 9000, points = 30, days = 33 WHERE live = 1")
    sql(f"UPDATE gangs SET gangVICEPRES = {P2} WHERE gangID = {B}")
    total, hand, home = money(), num(f"SELECT money FROM users WHERE userid = {P2}"), vault(A)
    page = boss.get("/staff_spies.php")[2]
    check(all(w in page for w in ("player2", "Lanterns", "Ninth Street", "Inside since", "$9,000", "End it")) and not [b for b in BAD if b in page], "staff see who is where, for whom, since when, and the purse")
    boss.get("/staff_spies.php", {"do": "end", "id": P2, "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_spies WHERE live = 1") == 1, "not without the token")
    r = do("end", P2)
    row = sql("SELECT how, pay, refund, back FROM v4_spies ORDER BY id DESC LIMIT 1")[0]
    check([str(x) for x in row] == ["void", "0", "0", "1"] and vault(A) == home + 9000 and money() == total and num(f"SELECT money FROM users WHERE userid = {P2}") == hand, "a stay is ended: nobody is paid, and the purse is back in the vault it came from", (row, vault(A), money(), total))
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == A and num(f"SELECT daysingang FROM users WHERE userid = {P2}") == 33 and num(f"SELECT gangVICEPRES FROM gangs WHERE gangID = {B}") == P3, "they are in their old chair, and the office is not left empty")
    check("letters" not in " ".join(x[0] for x in sql(f"SELECT gevTEXT FROM gangevents WHERE gevGANG = {B} ORDER BY gevID DESC LIMIT 1")).lower() and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Ended the stay of player%'") == 1, "the gang they were in is told only that they left, and it is in the staff log")
    do("end", P2)
    check(vault(A) == home + 9000 and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Ended the stay of player%'") == 1, "twice is once")
    # one who was only asked never left
    clear()
    sql(f"INSERT INTO v4_spies (userid, home, handler, target, home_name, target_name, state, asked, level, purse) VALUES ({P2}, {A}, {P1}, {B}, 'Lanterns', 'Ninth Street', 'asked', UNIX_TIMESTAMP(), 20, 700)")
    home = vault(A)
    do("end", P2)
    check(num(f"SELECT gang FROM users WHERE userid = {P2}") == A and vault(A) == home + 700, "somebody who had only been asked stays where they are")
    # a treaty, with both bonds and a dowry held, and somebody ringing the bell
    p = fresh('{"war":1,"arms":"any"}', dowry=5000, held_d=5000, payer="'b'", hidden=1)
    sql(f"INSERT INTO v4_pact_calls (pact, war, caller, called, enemy, enemy_name, at, due) VALUES ({p}, 1, {A}, {B}, {R}, 'x', 1, 2000000000)")
    total = money()
    page = boss.get("/staff_spies.php")[2]
    check("$45,000" in page and "$5,000 in dowry" in page and "A quiet one" in page, "staff see a treaty, and what the city holds for it")
    do("void", p)
    do("void", p)
    check((vault(A), vault(B)) == (420000, 425000) and money() == total and one("SELECT how FROM v4_pacts") == "void", "set aside, once: each side has back what it put up, the dowry too", (vault(A), vault(B), total, money()))
    check(num("SELECT COUNT(*) FROM v4_pact_book") == 0 and one("SELECT state FROM v4_pact_calls") == "void" and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Set aside treaty%'") == 1, "nobody broke it, nobody is waiting, and it is in the staff log")
    login(srv, "player1").get("/pacts.php")
    pages(srv, "after staff")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18203))) as srv:
        login(srv, "player1").get("/index.php")          # does the first-time work
        reset()
        pages(srv, "before")
        sending(srv)
        hands_off()
        writing(srv)
        stories(srv)
        pages(srv, "with a spy inside")
        way_out(srv)
        hearings(srv)
        residents(srv)
        treaties(srv)
        endings(srv)
        bonds(srv)
        quiet_no(srv)
        purses(srv)
        deleted(srv)
        rubbish(srv)
        clear()
        calls(srv)
        tempers(srv)
        secrets(srv)
        staff(srv)
        pages(srv, "afterwards")
    print(f"\n{failed} failed" if failed else "\nall passed")
    sys.exit(1 if failed else 0)


main()
