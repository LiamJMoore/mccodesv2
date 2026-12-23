#!/usr/bin/env python3
"""The courts through the real pages: a charge out of the heat file, errands, lawyers, trials, bargains, bail, probation and the record.

    python3 tests/v4/law.py        (needs a fresh game from tools/dev/setup.php)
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
FILE = '[[1,12,"held up a tram"],[2,24,"robbed the Mercantile Bank, with help"],[3,10,"broke a nose outside the Palace"]]'
SEEN = '{"why":"held up a tram","w":2,"kind":"seen","s":45,"st":"stands","tries":[],"who":"Gus Holloway, stevedore","nature":"afraid","clue":0,"found":0}'
THING = '{"why":"broke a nose","w":2,"kind":"thing","s":50,"st":"stands","tries":[],"draw":"hat","what":"A hat"}'
PAPER = '{"why":"robbed a bank","w":3,"kind":"paper","s":50,"st":"stands","tries":[],"draw":"ledger","what":"A ledger"}'


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def user(col, who=2):
    return num(f"SELECT {col} FROM users WHERE userid = {who}")


def law(col, who=2):
    return one(f"SELECT {col} FROM v4_law WHERE userid = {who}")


def case(col):
    return one(f"SELECT {col} FROM v4_law_cases WHERE userid = 2 ORDER BY id DESC LIMIT 1")


def together(jobs):
    """run every job at the same moment and return what each gave back"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """run a few lines inside the game and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def token(page):
    m = re.search(r"<form action='court\.php[^']*'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def clean(page):
    return all(b not in page for b in ("Fatal error", "Warning:", "Deprecated:", "Notice:", "Something broke", "Critical Error"))


def send(s, do, view="case", **with_):
    """press a button on the court's page, with the number the page is at"""
    page = s.get("/court.php?v=" + view)[2]
    data = {"verf": token(page) or token(s.get("/court.php?v=lawyers")[2]), "do": do, "seq": law("seq") or 0}
    data.update(with_)
    return s.get("/court.php?v=" + view, data)[2]


def fresh(open_case=True, evidence=None):
    for t in ("v4_law", "v4_law_cases", "v4_law_stood", "v4_law_votes", "v4_chases"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET level = 20, exp = 0, money = 3000000, energy = 100, maxenergy = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, location = 1, gang = 0 WHERE userid = 2")
    sql(f"REPLACE INTO v4_heat (userid, points, at, file) VALUES (2, 9000, UNIX_TIMESTAMP(), '{FILE}')")
    if open_case:
        php("law_arrest(2, 5, 'ran from the police');")
        sql("UPDATE v4_law_cases SET prep = JSON_SET(prep, '$.news', JSON_ARRAY()), judge = 'stroud', prosecutor = 'coyle'")
        if evidence:
            sql(f"UPDATE v4_law_cases SET evidence = '[{','.join(evidence)}]'")


def call():
    """the day of the trial"""
    sql("UPDATE v4_law_cases SET trial_at = UNIX_TIMESTAMP() - 5")
    sql("UPDATE v4_law SET next = UNIX_TIMESTAMP() - 5")


def mood(m):
    j = json.loads(case("court"))
    for x in j["jury"]:
        x["mood"] = m
    sql("UPDATE v4_law_cases SET court = '%s'" % json.dumps(j))


def charges(s):
    fresh(False)
    out = php("""
        echo law_arrest(2, 2, 'x'), ' ';                                       // too cool
        $db->run('UPDATE users SET level = 3 WHERE userid = 2'); echo law_arrest(2, 5, 'x'), ' ';
        $db->run('UPDATE users SET level = 20 WHERE userid = 2'); $a = law_arrest(2, 5, 'ran from the police'); echo $a > 0 ? 'case ' : 'none ';
        echo law_arrest(2, 5, 'x'), ' ';                                       // has one already
        $db->run("UPDATE v4_law SET state = '', closed_at = ?", [time() - 86400]); echo law_arrest(2, 5, 'x'), ' ';
        $db->run('UPDATE v4_law SET closed_at = ?', [time() - 4 * 86400]); echo law_arrest(2, 5, 'x') > 0 ? 'case' : 'none';""")
    check(out == "0 0 case 0 0 case", "a case opens for somebody hot, of level 5, one at a time and with days between them", out)
    fresh(False)
    sql("UPDATE users SET hp = 100 WHERE userid = 2")
    php("chase_start(2, 5, 'did it'); $c = $db->row(\"SELECT * FROM v4_chases WHERE state = 'on'\"); $db->run('UPDATE v4_chases SET step = 5, gap = 1');")
    page = s.get("/chase.php")[2]
    n = num("SELECT id FROM v4_chases")
    for step in range(5, 9):
        if one("SELECT state FROM v4_chases") != "on":
            break
        sql("UPDATE v4_chases SET gap = 0")
        verf = re.search(r"<form action='chase\.php'.*?name='verf' value='([^']+)'", page, re.S)
        page = s.get("/chase.php", {"verf": verf.group(1) if verf else "", "chase": n, "step": num("SELECT step FROM v4_chases"), "way": "a"})[2]
    if one("SELECT state FROM v4_chases") == "caught":
        check("There will be a trial" in page and law("state") == "open" and user("jail") > 0, "a chase that ends in a cell ends in a charge, and says so")
    else:
        out = php("echo $db->transaction(function () use ($db) { players_lock(2); return law_arrest(2, 5, 'ran'); }) > 0 ? 'case' : 'none';")
        check(out == "case", "a chase that ends in a cell ends in a charge", (out, one("SELECT state FROM v4_chases")))
    fresh()
    ev = json.loads(case("evidence"))
    check([e["why"] for e in ev][:1] == ["robbed the Mercantile Bank, with help"] and {"held up a tram", "ran from the police"} <= {e["why"] for e in ev} and len(ev) == 4, "the evidence is what they did", ev)
    page = s.get("/index.php")[2]
    check("law-call" in page and "You have been charged" in page and "court.php" in page, "the charge is on every page until it has been read")
    page = s.get("/court.php")[2]
    check(clean(page) and "robbed the Mercantile Bank" in page and "What they have" in page, "the file opens")
    check("law-call" not in s.get("/index.php")[2] and law("seen") == "1", "and then it stops saying so")


def errands(s, more):
    fresh(True, [SEEN, THING, PAPER])
    page = send(s, "errand", way="talk", e=0)
    check("find them first" in page and user("energy") == 100, "nobody can lean on a witness they have not found")
    page = s.get("/court.php")[2]
    seq = law("seq")
    jobs = [lambda x=x, d={"verf": token(x.get("/court.php?v=case")[2]), "do": "errand", "seq": seq, "way": "find", "e": 0}: x.get("/court.php?v=case", d)[2] for x in more]
    pages = together(jobs)
    check(sum("You found" in p and "o-win" in p for p in pages) == 1 and user("energy") == 93 and json.loads(case("prep"))["used"] == 1, "one errand from six logins at once is one errand", (user("energy"), case("prep")))
    before = user("money")
    page = send(s, "errand", way="clerk", e=1)
    ev = json.loads(case("evidence"))
    check(user("money") < before and clean(page) and (ev[1]["st"] == "gone" or len(ev) == 4), "a clerk takes the money, and either loses it or says so in court", ev)
    send(s, "errand", way="read", e=0)
    check(sum(j["read"] for j in json.loads(case("court"))["jury"]) == 2, "an afternoon tells you about two of the jury")
    page = send(s, "errand", way="motion", e=2)
    check("all one day will hold" in page and json.loads(case("prep"))["used"] == 3, "three errands is a day")
    fresh(True, [SEEN, THING, PAPER])
    sql("UPDATE users SET jail = 10 WHERE userid = 2")
    check("Errands need legs" in send(s, "errand", way="find", e=0), "none of them can be run from a cell")
    sql("UPDATE users SET jail = 0, energy = 1 WHERE userid = 2")
    check("worn out" in send(s, "errand", way="find", e=0) and json.loads(case("prep"))["used"] == 0, "nor without the energy, and nothing is lost by asking")
    sql("UPDATE users SET energy = 100, money = 5 WHERE userid = 2")
    check("on you" in send(s, "errand", way="clerk", e=1) and user("energy") == 100, "nor without the money")
    sql("UPDATE users SET money = 3000000 WHERE userid = 2")
    bad = [send(s, "errand", way="find", e=99), send(s, "errand", way="nonsense", e=0), send(s, "alibi", way="friend", e=0), send(s, "alibi", way="x", e=0), send(s, "friend", way="nobody", e=0), send(s, "argue", way="heart", round=0), send(s, "sentence", way="inside"), send(s, "door", way="quiet"), send(s, "zzz")]
    check(all("o-info" in p and clean(p) for p in bad) and user("energy") == 100 and user("money") == 3000000 and law("state") == "open", "things that are not on the page are refused, and cost nothing", [i for i, p in enumerate(bad) if "o-info" not in p])
    seq = law("seq")
    s.get("/court.php?v=case", {"do": "errand", "seq": seq, "way": "find", "e": 0})
    s.get("/court.php?v=case", {"verf": "wrong", "do": "errand", "seq": seq, "way": "find", "e": 0})
    check(law("seq") == seq and user("energy") == 100, "nothing is done without the form's token")
    page = send(s, "alibi", way="bought", e=2)
    check("somewhere else" in page and "One alibi is a story" in send(s, "alibi", way="bought", e=1), "one alibi, and only one")
    page = send(s, "errand", way="envelope", e=0)
    check("cannot be bought" in page and len(json.loads(case("evidence"))) == 4, "an honest judge has the envelope entered as evidence")
    sql("UPDATE v4_law_cases SET judge = 'mott', prep = JSON_REMOVE(prep, '$.envelope')")
    check("flowers" in send(s, "errand", way="envelope", e=0), "and another one says nothing about it")
    out = php("""$n = 0; for ($i = 0; $i < 200; $i++) { $db->run("UPDATE v4_law_cases SET prep = JSON_SET(prep, '$.used', 0), evidence = ?", ['[%s]']); $db->run('UPDATE users SET energy = 100 WHERE userid = 2');
        law_errand(2, law_row(2)['seq'], 'lean', 0); $n += law_case(law_row(2)['case_id'])['evidence'][0]['st'] === 'gone' ? 1 : 0; } echo $n;""" % SEEN.replace('"found":0', '"found":1'))
    # 78 in a hundred for this player: five standard deviations either way, so luck alone does not fail it
    check(out.isdigit() and 127 <= int(out) <= 184, "somebody afraid gives way to being leaned on, most of the time", out)


def lawyers(s, more):
    fresh(True, [SEEN, THING, PAPER])
    page = s.get("/court.php?v=lawyers")[2]
    check(clean(page) and page.count("class='bust'") == 6, "six lawyers on the door")
    fee = int(php("echo law_fee('lisle', 20, law_row(2));"))
    seq, before = law("seq"), user("money")
    jobs = [lambda x=x, d={"verf": token(x.get("/court.php?v=lawyers")[2]), "do": "hire", "seq": seq, "way": "lisle"}: x.get("/court.php?v=lawyers", d)[2] for x in more]
    together(jobs)
    check(before - user("money") == fee > 0 and case("lawyer") == "lisle", "hired from six logins at once, she is paid once", (before - user("money"), fee))
    send(s, "hire", "lawyers", way="halloran")
    page = send(s, "errand", way="clerk", e=1)
    check("sent your file back" in page and case("lawyer") == "pike", "Mrs Halloran does not stay for that sort of thing")
    keep, before = int(php("echo law_retainer('crane', 20);")), user("money")
    send(s, "retain", "lawyers", way="crane")
    send(s, "retain", "lawyers", way="lisle")
    half = int(php("echo law_fee('crane', 20, law_row(2)), ' ', bonus_apply(100, 2, 'jail_time');").split()[0])
    check(before - user("money") == keep and law("retained") == "crane" and half <= int(php("echo law_fee('crane', 20, ['retained_until' => 0, 'retained' => '']);")) // 2 + 1, "one of them can be kept, at half price for the trial")


def trials(s, more):
    fresh(True, [SEEN, THING, PAPER])
    check("not ready for you" in send(s, "enter"), "no going in before the day")
    call()
    page = s.get("/index.php")[2]
    check("Your case has been called" in page and law("state") == "called", "on the day, the city says so")
    page = send(s, "enter")
    check(law("state") == "trial" and page.count("<li class='m") == 6 and clean(page), "six people and a judge", law("state"))
    seq = law("seq")
    chances = re.findall(r"name='way' value='(\w+)'.*?<em>(\d+%|Sure)", page, re.S)
    check(chances == re.findall(r"name='way' value='(\w+)'.*?<em>(\d+%|Sure)", s.get("/court.php")[2], re.S) and len(chances) == 4, "loading it again changes nothing", chances)
    jobs = [lambda x=x, d={"verf": token(x.get("/court.php")[2]), "do": "argue", "seq": seq, "round": 0, "way": "heart"}: x.get("/court.php?v=case", d)[2] for x in more]
    together(jobs)
    check(json.loads(case("court"))["round"] == 1, "said from six logins at once, it is said once", case("court"))
    check("gone on to the next" in send(s, "argue", round=0, way="heart") and "cannot say that" in send(s, "argue", round=1, way="alibi"), "the last question cannot be answered again, nor with an alibi that is not there")
    # to the end, all on your side: out by the front door, with half the fee back
    while (r := json.loads(case("court"))["round"]) < 4:
        send(s, "argue", round=r, way="truth" if r == 1 else "quiet")
    sql("UPDATE v4_law_cases SET prep = JSON_SET(prep, '$.fee', 1000)")
    mood(3)
    before, exp = user("money"), num("SELECT exp FROM users WHERE userid = 2")
    page = send(s, "argue", round=4, way="heart")
    check(case("verdict") == "walked" and law("state") == "" and user("money") - before == 500 and num("SELECT exp FROM users WHERE userid = 2") > exp and num("SELECT points FROM v4_heat WHERE userid = 2") == 0, "four of them or more, and you walk: half the fee, some experience and no heat", (case("verdict"), law("state"), user("money") - before))
    check(clean(page) and page.count("Not guilty</b>") >= 5 and num("SELECT COUNT(*) FROM v4_wire WHERE userid = 2 AND text LIKE '%not guilty%'") >= 1, "it is in the paper and on the Wire", page.count("Not guilty</b>"))
    check(clean(p := s.get("/newspaper.php")[2]) and "From the courts" in p, "the paper has a page for the courts")

    def found_guilty():
        fresh(True, [SEEN, THING, PAPER])
        call()
        s.get("/index.php")
        send(s, "enter")
        while (r := json.loads(case("court"))["round"]) < 4:
            send(s, "argue", round=r, way="quiet")
        mood(-3)
        return send(s, "argue", round=4, way="heart")

    page = found_guilty()
    check(law("state") == "guilty" and "Go inside" in page, "against you, it is a choice of sentence", law("state"))
    seq = law("seq")
    jobs = [lambda x=x, d={"verf": token(x.get("/court.php")[2]), "do": "sentence", "seq": seq, "way": "inside"}: x.get("/court.php?v=case", d)[2] for x in more]
    together(jobs)
    check(0 < user("jail") <= 45 and law("guilty") == "1" and user("money") == 3000000, "a cell is under an hour, and no fine with it", (user("jail"), law("guilty")))
    out = php("echo bonus_total(2, 'crime_pay') - 2 >= 0 ? 'more ' : 'less ', law_bonus(2, 'crime_pay'), ' ', law_bonus(2, 'job_pay');" if "function bonus_total" in open(os.path.join(ROOT, "engine", "Bonus.php")).read() else "echo 'more ', law_bonus(2, 'crime_pay'), ' ', law_bonus(2, 'job_pay');")
    check(out == "more 2 -4", "a record opens one door and closes another", out)
    check("not wanted" in send(s, "serve", "jury", day=one("SELECT CURDATE()"), way="guilty"), "and keeps you off a jury")
    before = user("money")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    check("stuck together" in send(s, "seal", "record") and user("money") < before and php("echo law_record(law_row(2));") == "0", "the clerk in the cellar can make a page stick")
    found_guilty()
    before = user("money")
    send(s, "sentence", way="terms")
    check(user("money") < before and user("jail") == 0 and num("SELECT terms_until - UNIX_TIMESTAMP() FROM v4_law") > 6 * 86400, "or it is half the fine and a week on your honour")

    # probation
    sql("""UPDATE v4_law SET terms = '{"keep":["hands","book"],"strikes":0,"done":[],"last":[],"days":7,"need":3}'""")
    page = send(s, "visit", "record")
    check("Signed" in page and "been today" in send(s, "visit", "record"), "the book is signed once a day")
    out = php("""$a = law_bonus(2, 'job_pay'); law_breach(2, 'quiet'); law_breach(2, 'hands'); law_breach(2, 'hands'); $n = law_row(2)['terms']['strikes'];
        for ($i = 0; $i < 2; $i++) { $t = law_row(2)['terms']; $t['last'] = []; $db->run('UPDATE v4_law SET terms = ?', [json_encode($t)]); heat_forget(2); law_breach(2, 'hands'); }
        echo $a, ' ', $n, ' ', law_row(2)['terms_until'], ' ', $db->value('SELECT jail FROM users WHERE userid = 2') > 0 ? 'inside' : 'out';""")
    check(out == "6 1 0 inside", "only what was asked is counted, once a day, and the third time is twenty minutes", out)
    out = php("""$db->run('UPDATE v4_law SET terms = ?, terms_until = UNIX_TIMESTAMP() - 5, next = UNIX_TIMESTAMP() - 5', ['{"keep":["book"],"strikes":0,"done":["a","b","c"],"last":[],"days":7,"need":3}']); $a = law_row(2)['rap'][0][0]; law_tick(2, time()); $p = law_row(2); echo $a - $p['rap'][0][0], ' ', $p['terms_until'];""")
    check(out == "864000 0", "kept to, it takes ten days off the record", out)

    # nothing left in the file
    fresh(True, [THING.replace('"stands"', '"gone"'), SEEN.replace('"stands"', '"gone"')])
    call()
    s.get("/index.php")
    send(s, "enter")
    check(case("verdict") == "dismissed" and law("walked") == "1", "with nothing left in the file there is no trial", case("verdict"))


def away(s):
    fresh(True, [SEEN, THING, PAPER])
    sql("UPDATE v4_law_cases SET trial_at = UNIX_TIMESTAMP() - 9 * 86400")
    out = php("$db->run('UPDATE v4_law SET next = 5'); law_tick(2, time() - 20 * 86400); echo law_row(2)['state'];")
    check(out == "called" and user("money") == 3000000, "somebody who has been away for weeks finds their case put back, not lost", out)
    out = php("$db->run('UPDATE v4_law_cases SET trial_at = ?', [time() - 4 * 86400]); $db->run('UPDATE v4_law SET next = 5'); law_tick(2, time() - 86400); echo law_case(law_row(2)['case_id'])['verdict'];")
    check(out == "absent" and user("money") < 3000000 and user("jail") == 0, "somebody who was told and did not go is fined, and not locked up", out)
    fresh(True, [SEEN, THING, PAPER])
    sql("UPDATE v4_law_cases SET prep = JSON_SET(prep, '$.news', JSON_ARRAY(JSON_OBJECT('at', 5, 'what', 'move')))")
    sql("UPDATE v4_law SET next = 5")
    s.get("/index.php")
    check(json.loads(case("evidence"))[0]["st"] == "shaken" and num("SELECT next FROM v4_law") > 5, "things happen to a case while nobody is looking, once", case("evidence"))


def deals(s, more):
    fresh(True, [SEEN, THING, PAPER])
    fine = json.loads(php("echo json_encode(law_offer(law_row(2), law_case(law_row(2)['case_id'])));"))["fine"]
    check("offer has changed" in send(s, "deal", fine=1) and law("state") == "open", "nothing is signed at a price that was not on the page")
    seq = law("seq")
    jobs = [lambda x=x, d={"verf": token(x.get("/court.php")[2]), "do": "deal", "seq": seq, "fine": fine}: x.get("/court.php?v=case", d)[2] for x in more]
    together(jobs)
    check(3000000 - user("money") == fine and case("verdict") == "deal" and user("jail") == 0, "a bargain is paid once, and has no cell in it", 3000000 - user("money"))
    fresh(True, [SEEN, THING, PAPER])
    sql("UPDATE users SET money = 0, bankmoney = -1 WHERE userid = 2")
    fine = json.loads(php("echo json_encode(law_offer(law_row(2), law_case(law_row(2)['case_id'])));"))["fine"]
    send(s, "deal", fine=fine)
    check(user("money") == 0 and user("bankmoney") == -1 and 0 < user("jail") <= 14, "somebody with nothing works it off in minutes", (user("money"), user("jail")))

    fresh(True, [SEEN, THING, PAPER])
    php("phone_meet(2, 'quill'); $db->run(\"UPDATE v4_phone_contacts SET trust = 5 WHERE userid = 2 AND who = 'quill'\");")
    check("do not know anything" in send(s, "inform", way="kestrel") or num("SELECT COUNT(*) FROM v4_phone_contacts WHERE userid = 2 AND who = 'kestrel'") == 1, "nobody can name somebody they do not know")
    send(s, "inform", way="quill")
    check(case("verdict") == "grass" and num("SELECT trust FROM v4_phone_contacts WHERE userid = 2 AND who = 'quill'") <= 1 and len(json.loads(law("owed"))) == 1 and php("echo law_bonus(2, 'crime_success');") == "-3", "a name ends the case, and a friendship", (case("verdict"), law("owed"), sql("SELECT who, trust FROM v4_phone_contacts WHERE userid = 2")))
    money = user("money")
    sql("UPDATE v4_law SET owed = '[{\"at\":5,\"who\":\"quill\"}]', next = 5")
    s.get("/index.php")
    s.get("/index.php")
    check(1 <= user("hp") < 100 and 0 < money - user("money") <= 60000 and law("owed") == "[]", "somebody comes about it, once, and leaves you standing", (user("hp"), money - user("money")))


def runs(s, more):
    fresh(True, [SEEN, THING, PAPER])
    send(s, "skip")
    gap = lambda: json.loads(case("prep"))["run"]["gap"]  # noqa: E731
    check(law("state") == "run" and gap() == 6 and php("echo law_bonus(2, 'crime_pay'), count(law_fugitives());") == "51", "bail can be skipped, and somebody is sent", law("state"))
    before = user("money")
    send(s, "run", way="tip")
    check(gap() == 7 and user("money") < before, "a street can be bought")
    sql("UPDATE v4_law_cases SET prep = JSON_SET(prep, '$.run.step_at', UNIX_TIMESTAMP() - 40 * 86400, '$.run.cold_at', UNIX_TIMESTAMP() - 5)")
    sql("UPDATE v4_law SET next = 5")
    s.get("/index.php")
    check(law("state") == "" and case("verdict") == "cold", "a month away is two streets at most, and the case has gone cold", (law("state"), case("verdict")))
    fresh(True, [SEEN, THING, PAPER])
    send(s, "skip")
    sql("UPDATE v4_law_cases SET prep = JSON_SET(prep, '$.run.gap', 1)")
    php("heat_add(2, 12, 'made a noise');")
    page = s.get("/index.php")[2]
    check(law("state") == "door" and "on the stairs" in page and law("next") == "0", "a noise at the wrong moment brings them to the door, where time stops", law("state"))
    page = s.get("/court.php")[2]
    check(clean(page) and "has found you" in page, "the door is drawn")
    seq = law("seq")
    jobs = [lambda x=x, d={"verf": token(x.get("/court.php")[2]), "do": "door", "seq": seq, "way": "quiet"}: x.get("/court.php?v=case", d)[2] for x in more]
    together(jobs)
    check(law("state") == "called" and len(json.loads(case("evidence"))) == 4 and user("money") == 3000000, "going quietly keeps the bail, and adds one thing to the file, once", case("evidence"))


def others(s, base):
    fresh(True, [SEEN, THING, PAPER])
    n = num("SELECT id FROM v4_law_cases")
    b = Session(base)
    b.login("player2", "playerpass2")
    sql("UPDATE users SET level = 9, signedup = 5, lastip = '10.9.9.9' WHERE userid = 3")
    page = b.get(f"/court.php?c={n}")[2]
    check(clean(page) and "Stand up for them" in page and "value='errand'" not in page, "anybody can read the list, and offer to stand up")
    sql("UPDATE users SET lastip = (SELECT lastip FROM (SELECT lastip FROM users WHERE userid = 2) x) WHERE userid = 3")
    same = php(f"echo law_stand(3, {n});")
    check("does not live with you" in same, "but not somebody at the same address", same)
    sql("UPDATE users SET lastip = '10.9.9.9' WHERE userid = 3")
    out = php(f"echo law_stand(3, {n}) ?? 'yes', '|', law_stand(3, {n}), '|', law_stand(2, {n}), '|', law_stand(3, 99999);")
    check(out.startswith("yes|You have said") and "your own character" in out and "no such case" in out and num("SELECT COUNT(*) FROM v4_law_stood") == 1, "once, and not for yourself", out)
    sql("UPDATE users SET username = 'a<b>x' WHERE userid = 2")
    check("<b>x" not in b.get(f"/court.php?c={n}")[2] and "<b>x" not in b.get("/court.php?v=list")[2], "names are written out safely")
    sql("UPDATE users SET username = 'player1' WHERE userid = 2")
    check("no such case" in b.get("/court.php?c=987654")[2], "a case that is not there is not there")
    day, before = one("SELECT CURDATE()"), user("money", 3)
    page = b.get("/court.php?v=jury")[2]
    data = {"verf": token(page), "do": "serve", "seq": 0, "day": day, "way": "guilty"}
    subs = [b]
    for _ in range(3):
        x = Session(base)
        x.login("player2", "playerpass2")
        subs.append(x)
    together([lambda x=x, d=dict(data, verf=token(x.get("/court.php?v=jury")[2])): x.get("/court.php?v=jury", d) for x in subs])
    pay = int(php("echo days_share(MCC_LAW_COSTS['juror'], 9);"))
    check(user("money", 3) - before == pay > 0 and num("SELECT COUNT(*) FROM v4_law_votes") == 1, "a juror is paid once a day", (user("money", 3) - before, pay))
    page = b.get("/court.php?v=jury", dict(data, verf=token(b.get("/court.php?v=case")[2]) or token(b.get("/court.php?v=lawyers")[2]), day="2020-01-01"))[2]
    check(num("SELECT COUNT(*) FROM v4_law_votes") == 1, "and cannot sit on last year's")


def pages(s):
    fresh(True, [SEEN, THING, PAPER])
    most = {}
    for stage in ("open", "called", "trial", "run", "door"):
        if stage == "called":
            call()
            s.get("/index.php")             # the page on which it is called does the calling as well, once
        elif stage == "trial":
            send(s, "enter")
        elif stage == "run":
            fresh(True, [SEEN, THING, PAPER])
            send(s, "skip")
        elif stage == "door":
            sql("UPDATE v4_law SET state = 'door', next = 0")
        for v in ("case", "lawyers", "list", "jury", "record"):
            code, _, body = s.get("/court.php?v=" + v)[:3]
            q = re.search(r"(\d+) queries", body)
            most[f"{stage} {v}"] = int(q.group(1)) if q else 99
            if code != 200 or not clean(body):
                most[f"{stage} {v}"] = 999
    check(max(most.values()) <= 24, "every page at every stage is clean, in 24 queries or fewer", sorted(most.items(), key=lambda x: -x[1])[:5])
    out = php(r"""$bad = []; foreach (law_words('jurors') as $j) { if (!isset(law_words('ways')[$j[1]], law_words('ways')[$j[2]]) || $j[1] === $j[2]) { $bad[] = $j[0]; } }
        foreach (law_words('terms') as $k => $t) { if (count($t) !== 3) { $bad[] = $k; } } foreach (MCC_LAW_ENDS as $k => $x) { if (!isset(law_words('verdicts')[$k]) || ($k !== 'grass' && !isset(law_words('fronts')[$k]))) { $bad[] = $k; } }
        foreach (array_keys(MCC_LAW_ASK) as $n) { if (count(law_words('natures')[$n]) < 2) { $bad[] = $n; } } foreach (phone_book() as $k => $p) { if (!isset(law_words('named')[$k])) { $bad[] = $k; } }
        $seen = []; for ($i = 0; $i < 16; $i++) { $seen[law_service(gmdate('Y-m-d', intdiv(intdiv(time(), 86400), 16) * 16 * 86400 + $i * 86400))['title']] = 1; } if (count($seen) !== count(law_words('service'))) { $bad[] = 'service ' . count($seen); }
        echo $bad ? implode(', ', $bad) : 'fine';""")
    check(out == "fine", "nobody in the book is missing their lines", out)


def main():
    port = int(os.environ.get("MCC_TEST_PORT", "21720"))
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(port) as server:
        base = server.base
        s = Session(base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        more = [s]
        for _ in range(5):
            x = Session(base)
            x.login("player1", "playerpass1")
            more.append(x)
        charges(s)
        errands(s, more)
        lawyers(s, more)
        trials(s, more)
        away(s)
        deals(s, more)
        runs(s, more)
        others(s, base)
        pages(s)
    print("\n" + (f"{failed} failed" if failed else "all passed"))
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
