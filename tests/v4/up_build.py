#!/usr/bin/env python3
"""What a player is known for, and what the gym says of a stat: the rules (up_build_engine.php), the sums (tools/dev/ability_sim.php), then the
pages, and several browsers at once."""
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
BAD = r"Critical Error|<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|Uncaught \w+|QUERY ERROR|mysqli_sql_exception"
LINES = {"shadow": ["fingers", "shoes", "eye", "lawyer", "blueprints", "inside", "ghost"], "money": ["clock", "study", "fence", "ladder", "pockets", "books", "house"]}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(float((r[0][0] if r else 0) or 0))


def have(who, *skills):
    sql(f"DELETE FROM v4_skills WHERE userid = {who}")
    for k in skills:
        k, n = (k.split(":") + ["1"])[:2]
        sql(f"INSERT INTO v4_skills VALUES ({who}, '{k}', {n})")


def fresh(who=2):
    sql(f"DELETE FROM v4_abilities WHERE userid = {who}; DELETE FROM v3_perk_uses WHERE userid = {who}")


def key(page, action, value=""):
    """the token of the form that posts to this address and holds this text"""
    for f in re.findall(r"<form\b.*?</form>", page, re.S):
        if f"action='{action}'" in f and value in f:
            return re.search(r"name='verf' value='([^']+)'", f).group(1)
    return ""


def at_once(srv, who, n, page, action, value, post):
    """the same form, sent by n browsers of one player at the same moment, each with a token of its own"""
    ready, out = [], []
    for _ in range(n):
        b = Session(srv.base)
        b.login(*who)
        ready.append((b, key(b.get(page)[2], action, value)))
    check(all(k for _, k in ready), f"{n} browsers have the form at {action}")
    gate = threading.Barrier(n)

    def go(b, k):
        gate.wait()
        out.append(b.get("/" + action, dict(post, verf=k))[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


for cmd, end in ((["tests/v4/up_build_engine.php"], "build done"), (["tools/dev/ability_sim.php", "6000"], "Steady.")):
    r = subprocess.run(["php", *cmd], cwd=ROOT, capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and end in r.stdout else max(1, r.stdout.count("FAIL"))

ME = ("player1", "playerpass1")
with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*ME)
    s.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    for t in ("v4_gym_weeks", "v4_chases", "v4_heat"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    sql("DELETE FROM v4_fights")

    # ---- choosing
    fresh()
    have(2, "fingers:3")
    sql("UPDATE users SET level = 70, jail = 0, hospital = 0, money = 100000, crystals = 500 WHERE userid = 2")
    page = s.get("/skills.php")[2]
    check("The end of the line" in page and page.count("class='ab-one'") == 6 and "Be known for this" not in page and page.index("id='end'") > page.index("sk-tabs"), "everybody can read what is at the end of the lines, under the map")
    have(2, *[f"{k}:3" for k in LINES["shadow"][:-1]], "ghost", *[f"{k}:3" for k in LINES["money"][:-1]], "house")
    page = s.get("/skills.php")[2]
    check(page.count("Be known for this") == 4 and page.index("id='end'") < page.index("sk-tabs") and "<b>32</b>" in page, "somebody who has been there for months may choose at once, and is shown it first", page.count("Be known for this"))
    s.get("/skills.php?do=be", {"do": "be", "a": "talk"})
    s.get("/skills.php?do=be", {"do": "be", "a": "talk", "verf": "nope"})
    s.get("/skills.php?do=be&a=talk")
    check(num("SELECT COUNT(*) FROM v4_skills WHERE userid = 2 AND skill LIKE 'do!_%' ESCAPE '!'") == 0, "a forged form, a missing one and a link choose nothing")
    out = at_once(srv, ME, 4, "/skills.php", "skills.php?do=be", "value='talk'", {"do": "be", "a": "talk"})
    check(sum("You are known for Silver Tongue" in x for x in out) == 1 and sql("SELECT skill, ranks FROM v4_skills WHERE userid = 2 AND skill LIKE 'do!_%' ESCAPE '!'") == [["do_talk", "1"]], "four browsers choose at once: one choice", [len(x) for x in out])
    (_, _, body), _ = s.form("/skills.php?do=be", {"do": "be", "a": "bill"})
    check("People need a week to forget" in body and num("SELECT COUNT(*) FROM v4_skills WHERE userid = 2 AND skill = 'do_bill'") == 0, "and not another one the same week")
    page = s.get("/skills.php")[2]
    check("You are known for" in page and "Not used yet today." in page and page.count("Yours now") == 1, "the skills page says so")
    t = Session(srv.base)
    t.login("player2", "playerpass2")
    page = t.get("/viewuser.php?u=2")[2]
    check("Known for" in page and "Silver Tongue" in page, "and so does the profile, to anybody")

    out = at_once(srv, ME, 4, "/skills.php", "skills.php?do=way", "name='a' value='talk'", {"do": "way", "a": "talk", "way": "2"})
    check(sum("yours for good" in x for x in out) == 1 and "<b>27</b>" in s.get("/skills.php")[2], "four browsers learn another way at once: five points, once")
    s.form("/skills.php?do=turn", {"do": "turn", "way": "3"})
    check(num("SELECT ranks FROM v4_skills WHERE userid = 2 AND skill = 'do_talk'") == 1, "a way that was not learned is not there to use")
    s.form("/skills.php?do=turn", {"do": "turn", "way": "2"})
    check(num("SELECT ranks FROM v4_skills WHERE userid = 2 AND skill = 'do_talk'") == 2, "and one that was is a press away")
    sql("UPDATE users SET level = 39 WHERE userid = 2")
    (_, _, body), _ = s.form("/skills.php", {"do": "learn", "skill": "road"})
    check(num("SELECT COUNT(*) FROM v4_skills WHERE userid = 2 AND skill = 'road'") == 0, "points spent on it are spent")

    # ---- after a crime
    crime = num("SELECT crimeID FROM crimes WHERE crimeSUCCESSMUNY > 0 AND crimeBRAVE = (SELECT MIN(crimeBRAVE) FROM crimes WHERE crimeSUCCESSMUNY > 0) ORDER BY crimeID LIMIT 1")
    sql(f"UPDATE crimes SET crimePERCFORM = '-900', crimeSUCCESSMUNY = 1000 WHERE crimeID = {crime}")
    have(2, "ghost", "do_talk")

    def attempt(want):
        """the same crime until it ends as asked: it cannot come off with that formula, and half of the time it ends in a cell"""
        for _ in range(60):
            sql("UPDATE users SET brave = 100, maxbrave = 100, jail = 0, hospital = 0, energy = 100 WHERE userid = 2; DELETE FROM v4_chases WHERE userid = 2")
            (_, _, body), _ = s.form("/criminal.php", {"c": str(crime)})
            if (num("SELECT jail FROM users WHERE userid = 2") > 0) == (want == "jail"):
                return body
        return ""
    body = attempt("jail")
    check("A quiet word" in body and "action='skills.php?do=use'" in body, "an arrest, and the card with it")
    check("A quiet word" in s.get("/inside.php")[2], "which is in the cell too")
    out = at_once(srv, ME, 5, "/inside.php", "skills.php?do=use", "", {"do": "use", "a": "talk", "back": "jail.php"})
    check(sum("You ask how his knee is" in x for x in out) == 1 and num("SELECT jail FROM users WHERE userid = 2") == 0 and num("SELECT uses FROM v3_perk_uses WHERE userid = 2 AND perk = 'ability'") == 1
          and num("SELECT points FROM v4_heat WHERE userid = 2") > 1000, "five browsers talk at once: out once, one use, one lot of heat")
    check("A quiet word" not in attempt("jail"), "and nothing the second time that day")

    fresh()
    have(2, "house", "do_bill")
    sql("DELETE FROM v4_heat WHERE userid = 2")
    body = attempt("fail")
    check("Send the bill" in body and "$300" in body, "a job that came to nothing, and what the bill comes to")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    k = key(body, "skills.php?do=use")
    s.get("/skills.php?do=use", {"do": "use", "a": "wait", "verf": k})
    check(num("SELECT money FROM users WHERE userid = 2") == 0, "somebody else's ability is not yours to use")
    k = key(attempt("fail"), "skills.php?do=use")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    body = s.get("/skills.php?do=use", {"do": "use", "a": "bill", "back": "criminal.php", "verf": k})[2]
    check("Paid in full" in body and num("SELECT money FROM users WHERE userid = 2") == 300 and sql("SELECT note FROM v3_ledger WHERE userid = 2 ORDER BY id DESC LIMIT 1")[0][0].startswith("a bill for"), "paid, and the ledger says what for", num("SELECT money FROM users WHERE userid = 2"))

    # ---- a take left with somebody
    fresh()
    have(2, "house", "do_wait")
    sql(f"UPDATE crimes SET crimePERCFORM = '900' WHERE crimeID = {crime}")
    sql("UPDATE users SET money = 0, brave = 100, jail = 0 WHERE userid = 2")
    (_, _, body), _ = s.form("/criminal.php", {"c": str(crime)})
    took = num("SELECT money FROM users WHERE userid = 2")
    check(took > 0 and "Leave it with him" in body, "a job that paid, and somebody who can do better for it")
    body = s.get("/skills.php?do=use", {"do": "use", "a": "wait", "back": "criminal.php", "verf": key(body, "skills.php?do=use")})[2]
    check("He has it under his arm" in body and num("SELECT money FROM users WHERE userid = 2") == 0 and "Your buyer has it" in body, "he takes it all")
    due = num("SELECT kept + kept_more FROM v4_abilities WHERE userid = 2")
    sql("UPDATE v4_abilities SET kept_at = 5 WHERE userid = 2")
    out = at_once(srv, ME, 5, "/skills.php", "skills.php?do=fetch", "", {"do": "fetch"})
    check(due > took and sum("He counts it out twice" in x for x in out) == 1 and num("SELECT money FROM users WHERE userid = 2") == due, "five browsers fetch it at once: it is fetched once", (took, due, num("SELECT money FROM users WHERE userid = 2")))

    # ---- a chase
    fresh()
    have(2, "ghost", "do_side")
    ids = re.findall(r"^# *(\w+) \|.*mode=(\w+)", open(os.path.join(ROOT, "engine/streets/chase.php"), encoding="latin-1").read(), re.M)
    turns = {}
    for i, m in ids:
        turns.setdefault(m, []).append(i)
    turns = json.dumps({m: v[:6] for m, v in turns.items()})
    sql(f"INSERT INTO v4_chases (userid, gap, heat, ride, city, why, turns, log, result, started, touched) VALUES (2, 3, 4, '', 1, 'x', '{turns}', '[]', '[]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
    page = s.get("/chase.php")[2]
    check("Through the kitchen" in page, "the side door is there before the chase begins")
    s.get("/skills.php?do=use", {"do": "use", "a": "side", "back": "chase.php", "verf": key(page, "skills.php?do=use")})
    page = s.get("/chase.php")[2]
    check(sql("SELECT state FROM v4_chases WHERE userid = 2") == [["scrape"]] and "They missed you" in page and "bruised" not in page, "and it is told as what it was")

    # ---- fights: one player with the ability, and two who would finish them in the same second
    sql("UPDATE users SET level = 10, energy = 100, maxenergy = 100, hp = 550, maxhp = 550, jail = 0, hospital = 0, gang = 0, location = 1 WHERE userid IN (2, 3, 4)")
    sql("UPDATE userstats SET strength = 1000000000, agility = 1000000000, guard = 1000000000 WHERE userid IN (2, 4)")
    sql("UPDATE userstats SET strength = 1, agility = 1, guard = 1 WHERE userid = 3")
    have(3, "standing", "do_rise")
    fresh(3)
    u = Session(srv.base)
    u.login("player3", "playerpass3")
    page = s.get("/attack.php?ID=3")[2]
    check("gets up again.</b>" in page and page.index("ab-warn") < page.index("Start the fight"), "whoever is about to fight them is told first")
    pages = []
    for b in (s, u):
        pages.append(b.form("/attack.php?ID=3", {"do": "start"}, "/attack.php?ID=3")[0][2])
    check(all("class='moves'" in p for p in pages), "two fights with the same player are on")
    for _ in range(40):                                        # a blow may miss, so both go on until the fights are over
        ready = []
        for b in (s, u):
            p = b.get("/attack.php?ID=3")[2]
            m = re.search(r"<form\b(?:(?!</form>).)*class='moves'.*?</form>", p, re.S)
            if m:
                ready.append((b, dict(re.findall(r"name='(verf|fight|turn|do)' value='([^']*)'", m.group(0))), re.search(r"action='([^']+)'", m.group(0)).group(1)))
        if not ready:
            break
        gate = threading.Barrier(len(ready))

        def hit(b, post, to):
            gate.wait()
            b.get("/" + to.replace("&amp;", "&"), dict(post, move="strike", slot="primary"))
        threads = [threading.Thread(target=hit, args=r) for r in ready]
        [x.start() for x in threads]
        [x.join() for x in threads]
    logs = [json.loads(r[0]) for r in sql("SELECT log FROM v4_fights WHERE defender = 3")]
    rose = sum(1 for log in logs for b in log if b.get("rise"))
    check(len(logs) == 2 and rose == 1 and num("SELECT uses FROM v3_perk_uses WHERE userid = 3 AND perk = 'ability'") == 1, "two fights end in the same second: they get up once", (len(logs), rose))
    states = sorted(r[0] for r in sql("SELECT state FROM v4_fights WHERE defender = 3"))
    check(states in (["void", "won"], ["won", "won"]), "and somebody who is down after that is down: the other fight is won too, or has nobody left in it", states)

    # ---- the gym
    sql("UPDATE users SET energy = 50, maxenergy = 50, will = 100, maxwill = 100, level = 20, jail = 0, hospital = 0 WHERE userid = 2; UPDATE userstats SET strength = 10, agility = 100000, guard = 3000, labour = 10 WHERE userid = 2; DELETE FROM v4_gym_weeks")
    page = s.get("/gym.php")[2]
    check("id='diary'" not in page and page.count("<h5>Crimes</h5>") == 4 and "Far behind</b> for level 20" in page and "Far ahead</b> for level 20" in page and "&minus;" in page and "One more point for" in page, "the gym says what each stat does, for good and bad")
    s.form("/gym.php", {"stat": "Strength", "amnt": "5"})
    s.form("/gym.php", {"stat": "Labour", "amnt": "3"})
    s.form("/gym.php", {"stat": "Labour", "amnt": "500"})
    row = sql("SELECT sessions, ROUND(gain - (strength - 10) - (labour - 10), 6), (SELECT COUNT(*) FROM v4_gym_weeks WHERE userid = 2) FROM v4_gym_weeks WHERE userid = 2")[0]
    check(row[0] == "8" and abs(float(row[1])) < 0.001 and row[2] == "1", "one row for the week, with what was really put on", row)
    out = at_once(srv, ME, 5, "/gym.php", "gym.php", "Weights", {"stat": "Guard", "amnt": "2"})
    page = s.get("/gym.php")[2]
    check(num("SELECT sessions FROM v4_gym_weeks WHERE userid = 2") == 18 and "in 18 sessions." in page and "It is your best week so far." in page, "five browsers train at once, and all of it is in the diary")
    page = s.get("/index.php")[2]
    check(page.count("class='stat-line") == 5 and "For your level" in page, "the front page measures you against your level")
    for p in ("/skills.php", "/gym.php", "/index.php", "/criminal.php", "/viewuser.php?u=3", "/attack.php?ID=3", "/helptutorial.php"):
        check(not re.search(BAD, s.get(p)[2]), f"{p} is in order")

print(f"{failed} FAILED" if failed else "all passed", flush=True)
sys.exit(1 if failed else 0)
