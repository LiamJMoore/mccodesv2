#!/usr/bin/env python3
"""Operations, loans, the vault's book and issued kit, end to end over HTTP (engine/mods/Syndicate*.php).

    python3 tests/v4/syndicate.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Reds, player2 and player3 are members, the admin leads the Blues.
"""
import datetime
import json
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
WEEK = datetime.date.today().strftime("%G-W%V")
GANG = "/yourgang.php?action="
STAFF = "/yourgang.php?action=staff&act2="
CRIMES = STAFF + "crimes"
KNIFE, VEST = 901, 902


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
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(said nothing)"


POOL = {}


def login(srv, who, n=0):
    """a login of this player's; the same n is the same login, kept for the whole run"""
    if (who, n) in POOL:
        return POOL[who, n]
    s = POOL[who, n] = Session(srv.base)
    s.login(who, "adminpass1" if who == "admin" else who.replace("player", "playerpass"))
    return s


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


PAGE = {"crimes": "crimes", "op": "crimes", "loan": "loans", "repay": "loans", "arm": "armoury", "borrow": "armoury"}


def token_for(sess, order):
    """a token this player holds for an order, from any form of it on the pages that could have one"""
    key = order.split("=")[-1]
    for page in dict.fromkeys((PAGE.get(key) or PAGE.get(key.split("_")[0]) or "donate", "crimes", "loans", "armoury", "members", "donate")):
        for form in re.findall(r"<form\b.*?</form>", sess.get(GANG + page)[2], re.S):
            a = re.search(r"action='([^']*)'", form)
            t = re.search(r"name='verf' value='([^']+)'", form)
            if a and t and a.group(1).replace("&amp;", "&") == order.lstrip("/"):
                return t.group(1)
    return ""


def post(who, order, data, n=0):
    s = login(SRV, who, n)
    return said(s.get(order, dict(data, verf=token_for(s, order)))[2])


def at_once(srv, jobs):
    """[(who, order, data)], each on a login of its own, all let go at the same moment"""
    people = [(login(srv, w, n), o, d) for n, (w, o, d) in enumerate(jobs)]
    ready = [(s, o, dict(d, verf=token_for(s, o))) for s, o, d in people]
    gate, out = threading.Barrier(len(ready)), []

    def go(s, o, d):
        gate.wait()
        out.append(s.get(o, d)[2])
    threads = [threading.Thread(target=go, args=a) for a in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


SRV = None
MONEY = "SELECT (SELECT SUM(money) FROM users) + (SELECT SUM(gangMONEY) FROM gangs)"


def reset(xp=0):
    for t in [r[0] for r in sql("SHOW TABLES LIKE 'v4\\_gang%'")] + ["v4_op_crew", "v4_op_votes", "v4_wars", "gangs", "gangwars", "gangevents", "events", "orgcrimes", "attacklogs", "inventory", "v3_ledger"]:
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, daysingang = 9, money = 10000, crystals = 50, energy = 100, maxenergy = 100, hp = 100, maxhp = 100, hospital = 0, jail = 0, level = 10, exp = 0, equip_primary = 0, equip_secondary = 0, equip_armor = 0, lastip = '127.0.0.1', laston = UNIX_TIMESTAMP()")
    sql("UPDATE userstats SET strength = 100, agility = 100, guard = 100, labour = 100, IQ = 100")
    sql("DELETE FROM items WHERE itmid IN (901, 902)")
    for i, name, weapon, armour in ((KNIFE, "Test knife", 40, 0), (VEST, "Test vest", 0, 25)):
        sql(f"INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) VALUES ({i}, 1, '{name}', '', 1000, 500, 1, 0, '', 0, '', 0, '', {weapon}, {armour})")
    for gid, name, boss in ((1, "Reds", 2), (2, "Blues", 1)):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES ({gid}, '{name}', 'Words', 100, {boss}, {boss}, 9, 1000000, 100, '')")
        sql(f"INSERT INTO v4_gang (gang, week, xp) VALUES ({gid}, '{WEEK}', {xp})")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql("UPDATE users SET gang = 1 WHERE userid IN (3, 4)")
    sql(f"UPDATE settings SET conf_value = '{WEEK}' WHERE conf_name = 'engine_ladder_week'")
    due()


def due():
    """whatever is due is looked at on the next page"""
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_syn_due'")


def op(cols="*", live=True):
    r = sql(f"SELECT {cols} FROM v4_gang_ops WHERE gang = 1" + (" AND live = 1" if live else "") + " ORDER BY id DESC LIMIT 1")
    return r[0] if r else None


def vault():
    return num("SELECT gangMONEY FROM gangs WHERE gangID = 1")


def begin(plan="count", who=("player1", "player2"), cut=40):
    out = [post("player1", CRIMES, {"plan": plan, "cut": cut})]
    for seat, w in enumerate(who):
        out.append(post(w, GANG + "op_join", {"seat": seat}))
    return out


def tonight():
    sql("UPDATE v4_gang_ops SET at = 1 WHERE live = 1")
    due()
    login(SRV, "admin").get("/index.php")


def crew_stage():
    print("Finding a crew")
    reset()
    b = login(SRV, "player1").get(GANG + "crimes")[2]
    check("The Short Count" in b and "Six Crates of Nothing" in b and "gang level 16" in b, "a new gang sees its plans and what is to come")
    check(b.count("<form") == 2 and not [x for x in BAD if x in b], "and can start the two of its level", b.count("<form"))
    b = login(SRV, "player3").get(GANG + "crimes")[2]
    check("Put it on the table" not in b and "door is locked" not in b, "a member can look, and not start")
    check("level 2" in post("player1", CRIMES, {"plan": "choir", "cut": 40}) and "between" in post("player1", CRIMES, {"plan": "count", "cut": 95}) and "no such" in post("player1", CRIMES, {"plan": "nonsense", "cut": 40}) and op() is None, "a plan above its level, a cut out of bounds or a made-up plan is refused")
    sql("UPDATE gangs SET gangMONEY = 100 WHERE gangID = 1")
    login(SRV, "player1").get(GANG + "crimes")
    check(vault() == 100 and op() is None, "nothing begins that the vault cannot pay for")
    sql("UPDATE gangs SET gangMONEY = 1000000 WHERE gangID = 1")
    at_once(SRV, [("player1", CRIMES, {"plan": "count", "cut": 40})] * 4)
    check(num("SELECT COUNT(*) FROM v4_gang_ops") == 1 and vault() == 999600, "four orders at once put one plan on the table and pay for it once", vault())
    b = login(SRV, "player3").get(GANG + "crimes")[2]
    check(b.count("You: ") == 2 and "Give the place away" not in b, "a member sees how they would fit each place")
    at_once(SRV, [("player2", GANG + "op_join", {"seat": 0}), ("player3", GANG + "op_join", {"seat": 0})])
    check(num("SELECT COUNT(*) FROM v4_op_crew") == 1, "two people cannot have one place")
    has = one("SELECT userid FROM v4_op_crew")
    first, other = ("player2", "player3") if has == "3" else ("player3", "player2")
    at_once(SRV, [(first, GANG + "op_join", {"seat": 1})] * 3)
    check(num("SELECT COUNT(*) FROM v4_op_crew") == 1, "nor one person two")
    post(first, GANG + "op_out", {})
    check(num("SELECT COUNT(*) FROM v4_op_crew") == 0, "a place can be given up")
    post(first, GANG + "op_join", {"seat": 0})
    before = vault()
    post("player1", GANG + "op_go", {})
    check(op("state")[0] == "prep" and num("SELECT COUNT(*) FROM v4_op_crew WHERE userid = 0") == 1 and vault() < before, "one member and a hired hand are enough for the smallest", (op(), before - vault()))
    check(num("SELECT SUM(money) FROM v4_gang_book WHERE gang = 1") == vault() - 1000000, "the book has every dollar of it")
    b4 = vault()
    post("player1", GANG + "op_off", {})
    check(op() is None and vault() == b4 + 200, "called off after it began, half of the cost comes back", vault() - b4)
    begin("crates", ("player1",))
    sql("UPDATE v4_gang_ops SET at = 1 WHERE live = 1")
    b4 = vault()
    due()
    login(SRV, "player3").get("/index.php")
    check(op() is None and vault() == b4 + 1200, "a crew that never came together ends by itself, and the money comes back", (op(), vault() - b4))
    begin("count", ("player1",))
    sql("UPDATE v4_gang_ops SET at = 1 WHERE live = 1")
    due()
    login(SRV, "player3").get("/index.php")
    check(op() and op("state")[0] == "prep", "one that has enough goes on with hired hands")


def prep_stage():
    print("Getting ready")
    reset()
    begin()
    check(op("state")[0] == "prep", "the last place taken begins it", op())
    before = num("SELECT energy FROM users WHERE userid = 2")
    at_once(SRV, [("player1", GANG + "op_turn", {"strand": "tools"})] * 4)
    r = sql("SELECT turns FROM v4_op_crew WHERE userid = 2")[0][0]
    check(r == "1" and num("SELECT energy FROM users WHERE userid = 2") >= before - 5, "four turns at once are one turn", r)
    sql("UPDATE users SET energy = 0 WHERE userid = 3")
    login(SRV, "player2").get(GANG + "crimes")
    sql("UPDATE users SET energy = 0 WHERE userid = 3")
    post("player2", GANG + "op_turn", {"strand": "away"})
    check(one("SELECT turns FROM v4_op_crew WHERE userid = 3") == "0", "no turn without the energy for it")
    post("player3", GANG + "op_turn", {"strand": "away"})
    check(num("SELECT SUM(turns) FROM v4_op_crew") == 1, "nor for somebody who is not in it")
    check("not been away long enough" in post("player1", GANG + "op_drop", {"seat": 1}) or num("SELECT COUNT(*) FROM v4_op_crew WHERE userid = 3") == 1, "somebody who was there a moment ago is not replaced")
    sql("UPDATE v4_op_crew SET since = 1, last = 0 WHERE userid = 3")
    sql("UPDATE v4_gang_ops SET began = 1 WHERE live = 1")
    b4 = vault()
    post("player1", GANG + "op_drop", {"seat": 1})
    check(num("SELECT COUNT(*) FROM v4_op_crew WHERE userid = 3") == 0 and num("SELECT COUNT(*) FROM v4_op_crew WHERE userid = 0 AND live IS NULL") == 1 and vault() < b4, "somebody who vanished is, for a fee")
    reset()
    begin()
    post("player2", GANG + "leave", {"confirm": "1"})
    if num("SELECT gang FROM users WHERE userid = 3") == 1:
        php("gang_kick(1, 2, 3);")
    check(num("SELECT gang FROM users WHERE userid = 3") == 0 and sql("SELECT userid FROM v4_op_crew WHERE seat = 1") == [["0"]], "leaving the gang leaves the crew, and a hired hand steps in", sql("SELECT * FROM v4_op_crew"))


def night():
    print("The night")
    reset()
    begin()
    tonight()
    check(op("state")[0] == "night", "when the time is up it is tonight, done or not", op())
    b = login(SRV, "player1").get(GANG + "crimes")[2]
    check(b.count("class='syn-way'") == 3 and "syn-art" in b, "a scene and three ways through it")
    b = login(SRV, "player3").get(GANG + "crimes")[2]
    check("op_vote" not in b and "syn-way" in b, "somebody outside the crew watches")
    check("too late" in post("player1", GANG + "op_off", {}) or op() is not None, "it cannot be called off now")
    at_once(SRV, [("player1", GANG + "op_vote", {"beat": 0, "way": 1})] * 3)
    check(op("beat")[0] == "0" and num("SELECT COUNT(*) FROM v4_op_votes") == 1, "one person has one vote, however often")
    post("player1", GANG + "op_vote", {"beat": 0, "way": 2})
    check(one("SELECT way FROM v4_op_votes") == "2", "and can change it")
    at_once(SRV, [("player2", GANG + "op_vote", {"beat": 0, "way": 2})] * 4)
    check(op("beat")[0] == "1", "the last vote settles it, once", op())
    s = login(SRV, "player2")
    s.get(GANG + "op_vote", {"beat": 0, "way": 0, "verf": token_for(s, GANG + "op_vote")})
    check(op("beat")[0] == "1" and num("SELECT COUNT(*) FROM v4_op_votes WHERE beat = 1") == 0, "a vote for a moment that is over does not count for the next")
    tonight()
    check(op("beat")[0] == "2", "a crew that says nothing is taken through it all the same")
    start, books = num(MONEY), num("SELECT COALESCE(SUM(money), 0) FROM v4_gang_book")
    sql("UPDATE v4_gang_ops SET at = 1 WHERE live = 1")
    due()
    threads = [threading.Thread(target=login(SRV, w, 5).get, args=("/index.php",)) for w in ("player1", "player2", "player3", "admin")]
    [t.start() for t in threads]
    [t.join() for t in threads]
    r = op("state, log", live=False)
    did = json.loads(r[1])["did"]
    made = sum(c["pay"] for c in did["crew"]) + did["vault"]
    check(op() is None and num(MONEY) - start == made, "it ends once, and what was paid is what the report says", (r, num(MONEY) - start, made))
    check(num("SELECT COALESCE(SUM(money), 0) FROM v4_gang_book") - books == did["vault"], "the vault's part is in the book")
    check(num("SELECT COUNT(*) FROM v4_op_crew WHERE live = 1") == 0, "the crew is free again")
    b = login(SRV, "player3").get(GANG + f"crimes&op={op('id', live=False)[0]}")[2]
    check("Who was in it" in b and b.count("syn-art") == 3, "the report has the three scenes and who got what")
    b = login(SRV, "admin").get(GANG + f"crimes&op={op('id', live=False)[0]}")[2]
    check("Who was in it" not in b, "another gang cannot read it")
    print("How it can end")
    for trouble, part, want in ((0, 100, "clean"), (2, 80, "rough"), (3, 50, "thin"), (6, 20, "bust")):
        reset()
        begin()
        sql("UPDATE v4_op_crew SET turns = 1")
        if want == "rough":
            sql("UPDATE v4_op_crew SET turns = 0 WHERE userid = 3")
        out = php("$g = $db->row('SELECT * FROM gangs WHERE gangID = 1'); $op = syn_now(1); $op['trouble'] = %d; $op['part'] = %d * 100; $p = syn_plan($op['plan']); $db->transaction(fn () => syn_finish($g, $op, $p, syn_crew($op, $p))); echo 'done';" % (trouble, part))
        r = op("state, log", live=False)
        did = json.loads(r[1])["did"]
        pays = {c["userid"]: c["pay"] for c in did["crew"]}
        ok = {"clean": did["respect"] > 0 and pays[2] == pays[3] == did["share"] > 0, "rough": pays[2] > 0 and pays[3] == 0, "thin": pays[2] > 0 and did["respect"] == 0, "bust": pays[2] == 0 and did["vault"] == 0 and did["respect"] < 0 and num("SELECT COUNT(*) FROM users WHERE jail > 0") >= 1}[want]
        check(r[0] == want and ok, {"clean": "clean: equal shares, as agreed", "rough": "rough: and nothing for somebody who did nothing", "thin": "thin: a little", "bust": "a disaster: no money, less respect, and somebody in jail"}[want], (out, r))


def old_jobs():
    print("The old jobs")
    reset()
    sql("INSERT INTO orgcrimes (ocID, ocNAME, ocUSERS, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY) VALUES (1, 'Our own <b>job</b>', 2, 'Go', 'It worked', 'It did not', 500, 900)")
    sql("UPDATE gangs SET gangCRIME = 1, gangCHOURS = 5 WHERE gangID = 1")
    b = login(SRV, "player1").get(GANG + "crimes")[2]
    check("A job from before" in b and "Put it on the table" not in b, "one that is running is shown, and nothing starts over it")
    check(num("SELECT gangCRIME FROM gangs WHERE gangID = 1") == 1, "and it is left to finish")
    sql("UPDATE gangs SET gangCRIME = 0, gangCHOURS = 0 WHERE gangID = 1")
    b = login(SRV, "player1").get(GANG + "crimes")[2]
    check("Our own" in b and "<b>job</b>" not in b, "a job staff wrote is offered as a plan")
    post("player1", CRIMES, {"crime": "1"})
    check(op("plan")[0] == "oc1", "and can be planned", op())
    sql("DELETE FROM orgcrimes")
    b = login(SRV, "player1").get(GANG + "crimes")[2]
    check("struck from the list" in b, "one thrown away since says so")
    tonight()
    check(op() is None and vault() >= 1000000 - 1, "and ends with the money back", vault())


def staff():
    print("Staff")
    reset()
    begin()
    s = login(SRV, "admin")
    b = s.get("/staff_gangs.php?action=gops")[2]
    check("The Short Count" in b and "Reds" in b, "see what is being planned")
    toks = re.findall(r"name='verf' value='([^']+)'", b)
    i = op("id")[0]
    s.get("/staff_gangs.php?action=gops", {"what": "move", "op": i, "hours": "2", "verf": toks[0]})
    left = num("SELECT at FROM v4_gang_ops WHERE live = 1") - num("SELECT UNIX_TIMESTAMP()")
    check(7100 < left <= 7200, "can bring it nearer", left)
    b4 = vault()
    b = s.get("/staff_gangs.php?action=gops")[2]
    tok = [f for f in re.findall(r"<form\b.*?</form>", b, re.S) if "Call it off" in f]
    s.get("/staff_gangs.php?action=gops", {"what": "off", "op": i, "verf": re.search(r"name='verf' value='([^']+)'", tok[0]).group(1)})
    check(op() is None and vault() == b4 + 400, "and call it off, all of the cost going back", vault() - b4)
    check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%operation ID%'") >= 2, "both are in the staff log")
    b = login(SRV, "player1").get("/staff_gangs.php?action=gops")[2]
    check("Gang operations" not in b, "a player does not see the page")


TERMS = {"open": 1, "each": 5000, "total": 8000, "days": 7, "rate": 10, "late": 10, "wait": 2}


def debt(cols="*", who=3):
    r = sql(f"SELECT {cols} FROM v4_gang_debts WHERE userid = {who} ORDER BY id DESC LIMIT 1")
    return r[0] if r else None


def loans():
    print("Loans")
    reset()
    check("does not lend" in login(SRV, "player2").get(GANG + "loans")[2], "a gang lends nothing until its president says so")
    s = login(SRV, "player2")
    s.get(GANG + "loan_terms", dict(TERMS, verf="x"))
    s.get(GANG + "loan_ask", {"sum": 100, "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_gang_lending") + num("SELECT COUNT(*) FROM v4_gang_debts") == 0, "a member cannot set the terms, or borrow where nobody lends")
    for wrong in ({"rate": 90}, {"late": 99}, {"days": 0}, {"total": 10}, {"each": 0}):
        post("player1", GANG + "loan_terms", dict(TERMS, **wrong))
    check(num("SELECT COUNT(*) FROM v4_gang_lending") == 0, "terms out of bounds are refused")
    post("player1", GANG + "loan_terms", TERMS)
    sql("UPDATE users SET daysingang = 1 WHERE userid = 3")
    post("player2", GANG + "loan_ask", {"sum": 100, "cut": 0})
    sql("UPDATE users SET daysingang = 9 WHERE userid = 3")
    post("player2", GANG + "loan_ask", {"sum": 5001, "cut": 0})
    post("player2", GANG + "loan_ask", {"sum": 100, "cut": 90})
    check(debt() is None, "a newcomer, too much, or too large a share is refused")
    at_once(SRV, [("player2", GANG + "loan_ask", {"sum": 5000, "cut": 10, "why": "<i>Rent</i>"})] * 3)
    check(num("SELECT COUNT(*) FROM v4_gang_debts") == 1 and debt("sum, fee, state") == ["5000", "500", "asked"], "asking three times at once is asking once", debt())
    b = login(SRV, "player1").get(GANG + "loans")[2]
    check("&lt;i&gt;Rent" in b and "Loans (1)" in b, "the president reads why, as it was typed")
    i = debt("id")[0]
    s = login(SRV, "player3")
    s.get(GANG + "loan_answer", {"loan": i, "what": "yes", "verf": token_for(s, GANG + "loan_answer")})
    check(debt("state")[0] == "asked", "a member without the power cannot say yes")
    total, b4 = num(MONEY), vault()
    at_once(SRV, [("player1", GANG + "loan_answer", {"loan": i, "what": "yes"})] * 4)
    check(vault() == b4 - 5000 and num("SELECT money FROM users WHERE userid = 3") == 15000 and num(MONEY) == total, "said yes to four times at once, it is paid once", (b4 - vault(), debt()))
    post("player3", GANG + "loan_ask", {"sum": 4000, "cut": 0})
    out = post("player1", GANG + "loan_answer", {"loan": debt("id", 4)[0], "what": "yes"})
    check(debt("state", 4)[0] == "asked" and "$3,000 is left" in out, "never more out than the total", out)
    post("player3", GANG + "loan_unask", {})
    check(debt("state", 4)[0] == "no", "a request can be taken back")
    at_once(SRV, [("player2", GANG + "repay", {"sum": 1000})] * 3)
    check(debt("paid")[0] == "3000" and num("SELECT money FROM users WHERE userid = 3") == 12000 and num(MONEY) == total, "three payments at once are three payments, in full", debt())
    sql("UPDATE users SET money = 100 WHERE userid = 3")
    post("player2", GANG + "repay", {"sum": 2500})
    check(debt("paid")[0] == "3000" and num("SELECT money FROM users WHERE userid = 3") == 100, "nobody pays what they do not have")
    print("A share of what they make")
    sql("INSERT INTO v3_ledger (userid, wallet, delta, at, page, note) VALUES (3, 'money', 1000, UNIX_TIMESTAMP(), 'docrime.php', ''), (3, 'money', 9000, UNIX_TIMESTAMP(), 'sendcash.php', '')")
    sql("UPDATE users SET money = 10100 WHERE userid = 3")
    out = php("echo debt_collect(3), ',', debt_collect(3);")
    check(out == "100,0" and debt("paid")[0] == "3100", "a tenth of what a crime made, once, and nothing of what a friend sent", out)
    print("Late, and gone")
    sql("UPDATE v4_gang_debts SET due = UNIX_TIMESTAMP() - 10, next = 1, told = 1 WHERE live = 1")
    due()
    login(SRV, "admin").get("/index.php")
    due()
    login(SRV, "admin").get("/index.php")
    check(debt("late")[0] == "500", "being late costs a tenth, once", debt())
    sql("UPDATE v4_gang_debts SET next = 1 WHERE live = 1")
    due()
    login(SRV, "admin").get("/index.php")
    check(debt("late, told")[0:2] == ["500", "3"], "and only once, however long it takes", debt())
    sql("INSERT INTO v3_ledger (userid, wallet, delta, at, page, note) VALUES (3, 'money', 1000, UNIX_TIMESTAMP(), 'docrime.php', '')")
    sql("UPDATE users SET money = 150 WHERE userid = 3")
    check(php("echo debt_collect(3);") == "150" and num("SELECT money FROM users WHERE userid = 3") == 0, "then a fifth of what they make, and never more than is in their pocket")
    php("gang_kick(1, 2, 3);")
    b = login(SRV, "player2").get(GANG + "loans")[2]
    check(debt("state, live")[0:2] == ["owed", "1"] and "You owe Reds" in re.sub(r"<[^>]+>", "", b) and "not in a gang" in b, "thrown out, they still owe it, and can see it and pay", sql("SELECT gang FROM users WHERE userid = 3"))
    sql("UPDATE users SET money = 50000 WHERE userid = 3")
    b4 = vault()
    out = post("player2", GANG + "repay", {"sum": 50000})
    check(debt("state")[0] == "paid" and vault() - b4 == 6000 - 3250, "paying too much pays what is owed", (out, debt(), vault() - b4))
    sql("UPDATE users SET gang = 1, daysingang = 9 WHERE userid = 3")
    check("Settled" in login(SRV, "player1").get(GANG + "loans")[2], "and the book remembers")
    print("What an officer can and cannot do")
    sql("INSERT INTO v4_gang_ranks VALUES (5, 1, 'Purse', 'lend', 3000, 0)")
    sql("INSERT INTO v4_gang_posts VALUES (4, 1, 5)")
    post("player2", GANG + "loan_ask", {"sum": 4000, "cut": 0})
    i = debt("id")[0]
    post("player3", GANG + "loan_answer", {"loan": i, "what": "yes"})
    check(debt("state")[0] == "asked", "not lend more in a day than their rank can pay out")
    post("player2", GANG + "loan_unask", {})
    post("player2", GANG + "loan_ask", {"sum": 3000, "cut": 0})
    post("player3", GANG + "loan_answer", {"loan": debt("id")[0], "what": "yes"})
    check(debt("state")[0] == "owed", "lend up to it")
    post("player3", GANG + "loan_strike", {"loan": debt("id")[0]})
    check(debt("state")[0] == "owed", "not forgive it on top of that the same day")
    post("player3", GANG + "loan_ask", {"sum": 100, "cut": 0})
    sql("DELETE FROM v4_gang_paid")
    post("player3", GANG + "loan_answer", {"loan": debt("id", 4)[0], "what": "yes"})
    check(debt("state", 4)[0] == "asked", "not lend to themselves")
    post("player1", GANG + "loan_strike", {"loan": debt("id")[0]})
    check(debt("state")[0] == "struck", "the president can forgive")
    sql("UPDATE v4_gang_debts SET state = 'owed', live = 1, due = 1, next = 1 WHERE userid = 3 AND state = 'struck'")
    due()
    login(SRV, "admin").get("/index.php")
    check(debt("state")[0] == "lost", "sixty days late, it is over")


def book():
    print("The book")
    reset()
    post("player2", GANG + "donate2", {"money": 1000, "crystals": 2})
    post("player1", STAFF + "vault", {"who": 4, "money": 300, "crystals": 0})
    b = login(SRV, "player3").get(GANG + "book")[2]
    t = re.sub(r"\s+", " ", re.sub(r"<[^>]+>", "", b))
    check("player2 put in" in t and "player1 paid player3" in t and "$1,000 in, $0 out" in t, "says who put in and who was paid")
    check(num("SELECT SUM(money) FROM v4_gang_book") == vault() - 1000000 and num("SELECT SUM(crystals) FROM v4_gang_book") == 2, "and adds up to the vault")
    b = login(SRV, "player3").get(GANG + "book&way=in")[2]
    check("paid" not in re.sub(r"<[^>]+>", "", b[b.index("Every movement"):b.index("</ul>", b.index("syn-book"))]), "in alone, or out alone")


def armoury():
    print("Kit")
    reset()
    sql("REPLACE INTO v4_gang_rooms VALUES (1, 'armoury', 1)")
    sql(f"INSERT INTO v4_gang_stock VALUES (1, {KNIFE}, 2, 1), (1, {VEST}, 2, 2)")
    out = php(f"echo armoury_issue(1, 2, 3, {KNIFE}, 'war')['ok'] ? 'yes' : 'no', armoury_issue(1, 2, 3, {KNIFE}, 'op')['ok'] ? 'yes' : 'no';")
    check(out == "nono", "nothing is issued for a war there is not, or an operation somebody is not in", out)
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (9, 1, 2, UNIX_TIMESTAMP())")
    s = login(SRV, "player3")
    s.get(GANG + "arm_issue", {"item": KNIFE, "who": 4, "why": "war", "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_gang_loans") == 0, "a member cannot issue")
    at_once(SRV, [("player1", GANG + "arm_issue", {"item": KNIFE, "who": 3, "why": "war"})] * 3)
    check(num("SELECT COUNT(*) FROM v4_gang_loans WHERE back = 0") == 1 and num("SELECT COUNT(*) FROM v4_gang_kit") == 1, "issued for the war, once")
    check("for the war" in login(SRV, "player2").get(GANG + "armoury")[2], "and it says so")
    at_once(SRV, [("player3", GANG + "arm_want", {"item": KNIFE})] * 2)
    check(num("SELECT COUNT(*) FROM v4_gang_wants") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%would like Test knife%'") == 1, "somebody can ask for what is out, and whoever has it hears")
    php("gang_war_call_off(9);")
    check(num("SELECT COUNT(*) FROM v4_gang_loans WHERE back = 0") == 0 and num("SELECT COUNT(*) FROM v4_gang_kit") == 0, "when the war is over it is handed in")
    check(num("SELECT held FROM v4_gang_wants") > 0, "and kept for whoever was waiting")
    out = php(f"$r = armoury_borrow(1, 2, {KNIFE}, 4); echo $r['why'] ?? 'lent';")
    check("kept for somebody" in out, "nobody else can take it first", out)
    out = php(f"$r = armoury_borrow(1, 4, {KNIFE}, 4); echo $r['why'] ?? 'lent';")
    check(out == "lent" and num("SELECT COUNT(*) FROM v4_gang_wants") == 0, "they can", out)
    sql("INSERT INTO v4_gang_debts (gang, userid, live, state, sum, days, rate, extra, asked, due, next) VALUES (1, 3, 1, 'owed', 100, 7, 0, 0, 1, 5, 4000000000)")
    out = php(f"$r = armoury_borrow(1, 3, {VEST}, 4); echo $r['why'] ?? 'lent';")
    check("late" in out, "somebody late with a loan borrows nothing else", out)


def sizes():
    print("Pages")
    reset(200000)
    sql("INSERT INTO v4_gang_lending VALUES (1, 1, 5000, 9000, 7, 0, 0, 0)")
    worst = {}
    for stage in ("plans", "crew", "prep", "night"):
        if stage == "crew":
            post("player1", CRIMES, {"plan": "bridge", "cut": 40})
            post("player2", GANG + "op_join", {"seat": 0})
        elif stage == "prep":
            for w, seat in (("player1", 1), ("player3", 2)):
                post(w, GANG + "op_join", {"seat": seat})
            post("player1", GANG + "op_go", {})
        elif stage == "night":
            tonight()
        for page in ("", "crimes", "loans", "book", "donate", "armoury"):
            b = login(SRV, "player1").get(GANG + page)[2]
            b = login(SRV, "player1").get(GANG + page)[2]
            bad = [x for x in BAD if x in b]
            if bad:
                check(False, f"{stage}/{page} has {bad}")
            m = re.search(r"(\d+) queries", b)
            worst[stage, page] = int(m.group(1)) if m else 0
    top = max(worst.items(), key=lambda x: x[1])
    check(op("state")[0] == "night", "the biggest plan goes from the table to the night", op())
    check(0 < top[1] <= 25, f"no page asks more than 25 times (the most is {top[1]}, {'/'.join(top[0])})", worst)
    check(num("SELECT COUNT(*) FROM v4_faults WHERE place LIKE '%yndicate%' OR trace LIKE '%yndicate%'") == 0, "nothing went wrong behind the pages", sql("SELECT what, place FROM v4_faults LIMIT 5"))


def close():
    print("Closing")
    reset()
    sql("DELETE FROM v4_faults")
    post("player1", CRIMES, {"plan": "count", "cut": 40})
    sql("INSERT INTO v4_gang_debts (gang, userid, live, state, sum, days, rate, extra, asked) VALUES (1, 3, 1, 'asked', 100, 7, 0, 0, 1)")
    sql("INSERT INTO v4_gang_debts (gang, userid, live, state, sum, days, rate, extra, asked, due, next) VALUES (1, 4, 1, 'owed', 100, 7, 0, 0, 1, 4000000000, 4000000000)")
    sql("UPDATE users SET gang = 0 WHERE userid IN (3, 4)")
    sql("UPDATE gangs SET gangMONEY = 0, gangCRYSTALS = 0 WHERE gangID = 1")
    before = num(MONEY)
    out = php("echo json_encode(gang_disband(1, 2));")
    check("still owes" in out, "a gang is not closed over somebody's debt", out)
    php("debt_strike(1, 2, (int)$db->value('SELECT id FROM v4_gang_debts WHERE userid = 4'));")
    out = php("echo json_encode(gang_disband(1, 2));")
    check(num("SELECT COUNT(*) FROM gangs WHERE gangID = 1") == 0 and num(MONEY) == before + 400, "a gang that closes gets back what was on the table", (out, num(MONEY) - before))
    left = {t: num(f"SELECT COUNT(*) FROM {t} WHERE gang = 1") for t in ("v4_gang_ops", "v4_gang_book", "v4_gang_lending", "v4_gang_kit", "v4_gang_wants")}
    check(not any(left.values()) and num("SELECT COUNT(*) FROM v4_op_crew") == 0, "and nothing of it is left behind", left)


def main():
    global SRV
    with Server(int(os.environ.get("MCC_TEST_PORT", 18197))) as srv:
        SRV = srv
        login(srv, "player1").get("/index.php")          # does the first-time work
        for part in (crew_stage, prep_stage, night, old_jobs, staff, loans, book, armoury, close, sizes):
            part()
    print(f"\n{failed} failed" if failed else "\nall passed")
    sys.exit(1 if failed else 0)


main()
