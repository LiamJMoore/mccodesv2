#!/usr/bin/env python3
"""Pets that differ, crimes that end in more than one way, and an outfit with a day of its own: the rules (up_work_engine.php), what it
pays (tools/dev/pet_sim.php and outfit_sim.php), then the pages, and the same thing asked for from several browsers at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def money():
    return int(one("SELECT money FROM users WHERE userid = 2"))


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "(nothing said)"


def token(body):
    m = re.search(r"name='verf' value='([^']+)'", body)
    return m.group(1) if m else ""


def act(s, page, **post):
    _, _, body = s.get(page)
    code, _, body = s.get(page, dict(post, verf=token(body)))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def at_once(srv, page, posts):
    """each of the posts from a login of its own, all at the same moment"""
    ready, out = [], []
    for post in posts:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, dict(post, verf=token(s.get(page)[2]))))
    gate = threading.Barrier(len(posts))

    def go(s, post):
        gate.wait()
        out.append(said(s.get(page, post)[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def pets(srv, s):
    print("Pets")
    page = "/pet.php"
    sql("DELETE FROM v3_pets WHERE userid = 2")
    sql("DELETE FROM v3_perk_uses WHERE userid = 2")
    sql("UPDATE users SET money = 100000, energy = 12, maxenergy = 12, jail = 0, hospital = 0 WHERE userid = 2")
    _, _, body = s.get(page)
    check(body.count("Likes ") == 6 and "Likes mud and the middle distance, and is quick away" in body, "each animal in the pound says what it likes")
    act(s, page, do="adopt", type="python", name="Mabel")
    out, _ = act(s, page, do="change", type="hawk")
    check(sql("SELECT type, swap FROM v3_pets WHERE userid = 2") == [["python", "0"]] and "No change" in out, "whoever could read the label has no change to make", out)

    # an owner from before the animals differed
    sql("UPDATE v3_pets SET type = 'greyhound', level = 7, xp = 40, speed = 60, stamina = 58, races = 31, wins = 4, swap = 1, last_trained = 0 WHERE userid = 2")
    _, _, body = s.get(page)
    check("really a greyhound" in body, "somebody whose animal used not to matter is offered another, once")
    out = at_once(srv, page, [dict(do="change", type=t) for t in ("hawk", "ferret", "hawk", "ferret")])
    after = sql("SELECT type, name, level, xp, speed, stamina, races, wins, swap FROM v3_pets WHERE userid = 2")[0]
    check(sum("No change" not in x for x in out) == 1 and after[0] in ("hawk", "ferret") and after[1:] == ["Mabel", "7", "40", "60", "58", "31", "4", "0"], "asked for four times at once: changed once, and nothing else about it is", (after, out))
    check("really a" not in s.get(page)[2], "and then the offer is gone")

    out = at_once(srv, page, [dict(do="train", what="stamina")] * 4)
    after = sql("SELECT speed, stamina, xp FROM v3_pets WHERE userid = 2")[0]
    check(after[0] == "60" and 59 <= int(after[1]) <= 61 and after[2] == "50" and one("SELECT energy FROM users WHERE userid = 2") == "7", "the owner says what to train, and four at once are one session", (after, out))

    # the card
    _, _, body = s.get(page + "?race=1")
    seen = re.search(r"name='seen' value='([^']+)'", body).group(1)
    field = re.findall(r"<li class='w-(\w+)'>.*?<b>([^<]+)</b>", body)
    check(seen.endswith(":1:0") and len(field) == 5 and field == re.findall(r"<li class='w-(\w+)'>.*?<b>([^<]+)</b>", s.get(page + "?race=1")[2]), "the same five wait at the line on every look", field)
    before = money()
    out = at_once(srv, page, [dict(do="race", race=1, way="save", seen=seen)] * 5)
    row = sql("SELECT races, way, form, xp > 50 FROM v3_pets WHERE userid = 2")[0]
    ran = [x for x in out if "Entry $1,000" in x]
    prize = int(re.search(r"prize \$([\d,]+)", ran[0]).group(1).replace(",", "")) if ran else -1
    check(len(ran) == 1 and sum("That one has been run" in x for x in out) == 4 and row[:2] == ["32", "save"] and len(row[2]) == 1 and money() == before - 1000 + prize, "one race entered five times at once is run once, and paid for once", (row, before - money(), out))
    _, _, body = s.get(page + "?race=1")
    check(field != re.findall(r"<li class='w-(\w+)'>.*?<b>([^<]+)</b>", body) and "1 of 4 in this one" in body, "and then there are others at the line")
    out = at_once(srv, page, [dict(do="race", race=1, way="fast")] * 6)
    check(sum("Entry $" in x for x in out) == 3 and one("SELECT uses FROM v3_perk_uses WHERE userid = 2 AND perk = 'pet_race_1'") == "4" and one("SELECT uses FROM v3_perk_uses WHERE userid = 2 AND perk = 'pet_race'") == "4", "no more than four runs in the same race", out)
    act(s, page, do="race", race=2, way="backwards")
    check(sql("SELECT races, way FROM v3_pets WHERE userid = 2") == [["36", "fast"]], "an order nobody has heard of is the last one it had")
    act(s, page, do="race", race=77)
    act(s, page, do="race")
    check(one("SELECT GROUP_CONCAT(uses ORDER BY perk) FROM v3_perk_uses WHERE userid = 2 AND perk LIKE 'pet\\_race\\_%'") in ("1,4,2", "2,4,1"), "and a race that is not on the card, or none named, is one that is")
    before = money()
    s.get(page, {"do": "race", "race": 2, "way": "fast"})
    check(money() == before and one("SELECT races FROM v3_pets WHERE userid = 2") == "38", "without the form's token nothing runs")


def crimes(s):
    print("Crimes")
    sql("DELETE FROM crimes WHERE crimeID IN (940, 941)")
    sql("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeSUCCESSITEM, crimeSUCCESSCRYS, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP) VALUES "
        "(940, 'Ring a bell', 0, '100', 80, 0, 0, 1, 'You ring.', 'It rings for {money}.\\n---\\nIt chimes for {money}.\\n---\\nIt tolls for {money}.', 'f', 'j', 0, 'x', 0)")
    _, _, body = s.get("/criminal.php")
    verf = re.search(r"name='verf' value='([^']+)'", body).group(1)
    button = re.search(r"<form[^>]*>(?:(?!</form>).)*?name='c' value='940'.*?</form>", body, re.S) or re.search(r"<button[^>]*value='940'[^>]*>", body)
    name = re.search(r"name='(\w+)' value='940'", body)
    check(button is not None and name is not None, "the crime is on the board")
    told = []
    for _ in range(8):
        _, _, body = s.get("/criminal.php", {name.group(1): 940, "do": "press", "verf": verf})
        m = re.search(r"It (rings|chimes|tolls) for 8\d\.", body)
        told.append(m.group(1) if m else said(body))
        verf = token(body) or verf
    check(set(told) == {"rings", "chimes", "tolls"} and all(a != b for a, b in zip(told, told[1:])) and "---" not in body, "a crime with three endings tells them all, and never the same one twice running", told)
    sql("DELETE FROM crimes WHERE crimeID = 940")


def person(**kw):
    d = dict(userid=2, hired_from=f"'t{os.urandom(4).hex()}'", face=500000001, name="'Test Hand'", trade="'bruiser'", strength="'steady'", flaw="'homebody'", level=10, loyalty=80, hired=1, paid_until=f"{NOW}+90000")
    d.update(kw)
    sql(f"INSERT INTO v4_outfit ({', '.join(d)}) VALUES ({', '.join(map(str, d.values()))})")
    return one("SELECT MAX(id) FROM v4_outfit")


def outfit(srv, s):
    print("The outfit")
    page = "/outfit.php"
    sql("DELETE FROM v4_outfit")
    sql("DELETE FROM v3_perk_uses WHERE userid = 2")
    sql("UPDATE users SET level = 42, money = 0, location = 1 WHERE userid = 2")
    back = dict(errand="'collect'", hours=1, ends=f"{NOW}-5", day="CURDATE()", day_hours=1)
    a, b = person(name="'Ada <i>'", **back), person(name="'Bert Two'", **back)
    out = person(name="'Cora Three'", errand="'collect'", hours=8, ends=f"{NOW}+9000")
    theirs = person(userid=3, **back)
    _, _, body = s.get(page)
    check("Hear them all, 2 back" in body and "Same again" not in body, "with two back there is one button to hear them")
    lines = int(one("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'outfit.php' AND delta > 0"))
    done = int(one("SELECT COALESCE(SUM(amount), 0) FROM v3_progress WHERE userid = 2 AND stat = 'errands'"))
    said_ = at_once(srv, page, [dict(do="hear")] * 5)
    held = int(one("SELECT COUNT(*) FROM v4_outfit WHERE userid = 2 AND cells_until > 0"))
    paid = int(one("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'outfit.php' AND delta > 0")) - lines
    counted = int(one("SELECT COALESCE(SUM(amount), 0) FROM v3_progress WHERE userid = 2 AND stat = 'errands'")) - done
    check(sum("2 back, and heard" in x for x in said_) == 1 and sum("Nobody is back yet" in x for x in said_) == 4 and paid == counted == 2 - held and (money() > 0) == (paid > 0),
          "heard from five places at once: each of them pays once", (said_, paid, counted, held))
    check(sql(f"SELECT errand, was, was_hours FROM v4_outfit WHERE id IN ({a}, {b})") == [["", "collect", "1"]] * 2 and one(f"SELECT errand FROM v4_outfit WHERE id = {theirs}") == "collect" and one(f"SELECT errand FROM v4_outfit WHERE id = {out}") == "collect",
          "what they did is remembered, and nobody else was heard")
    sql(f"UPDATE v4_outfit SET cells_until = 0 WHERE id = {a}")
    sql(f"UPDATE v4_outfit SET cells_until = 0, loyalty = 12 WHERE id = {b}")
    _, _, body = s.get(page)
    check("Same again" in body and "Ada &lt;i&gt;" in body and "Ada <i>" not in body and "restless" in body, "then one to send them again, which says who stays and why")
    said_ = at_once(srv, page, [dict(do="again")] * 5)
    check(sum("is on the way" in x for x in said_) == 1 and sql(f"SELECT errand, hours, day_hours FROM v4_outfit WHERE id = {a}")[0] == ["collect", "1", "2"] and one(f"SELECT errand FROM v4_outfit WHERE id = {b}") == "",
          "sent from five places at once: one errand each, and one hour of the day", (said_, sql(f"SELECT errand, hours, day_hours FROM v4_outfit WHERE id = {a}")))

    # the jobs of the day
    sql(f"UPDATE v4_outfit SET errand = '', loyalty = 80, day_hours = 0 WHERE id IN ({a}, {b})")
    _, _, body = s.get(page + f"?m={a}")
    jobs = re.findall(r"value='job:(\w+)'", body)
    check(len(jobs) == 3 and body.count("value='collect:") == 3, "three jobs of the day, and the five errands as they were", jobs)
    said_ = at_once(srv, page, [dict(do="send", m=m, go=f"job:{jobs[0]}") for m in (a, b, a, b)])
    row = sql(f"SELECT job, job_pay <> 0, errand <> '' FROM v4_outfit WHERE id IN ({a}, {b}) AND job <> ''")
    check(sum("is on the way" in x for x in said_) == 1 and row == [[jobs[0], "1", "1"]], "one job, two people, four tries at once: one of them has it", (said_, row))
    free = b if one(f"SELECT errand FROM v4_outfit WHERE id = {a}") else a
    act(s, page, do="send", m=free, go="job:nosuch")
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    there = re.findall(r"value='job:(\w+)'", s.get(page + f"?m={free}")[2])
    here_only = [j for j in jobs if j not in there]
    if here_only:
        act(s, page, do="send", m=free, go=f"job:{here_only[-1]}")
    check(one(f"SELECT errand FROM v4_outfit WHERE id = {free}") == "", "a job that is not going where you are cannot be taken")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    sql("UPDATE v3_perk_uses SET uses = 3 WHERE userid = 2 AND perk = 'outfit_jobs'")
    said_, _ = act(s, page, do="send", m=free, go=f"job:{jobs[1]}")
    check("jobs of the day already" in said_ and one("SELECT COUNT(*) FROM v3_perk_uses WHERE userid = 2 AND perk LIKE 'outfit\\_job\\_%' AND uses > 0") == "1", "three a day are all there are, and a job refused is not used up", said_)

    # the question
    sql(f"UPDATE v4_outfit SET errand = 'collect', hours = 4, ends = {NOW}+7000, job = '', job_pay = 0, job_risk = 0, ask = 'police', ask_at = {NOW}-10, answer = 0, loyalty = 50 WHERE id = {free}")
    _, _, body = s.get(page)
    check("same bootlace three times" in body and body.count("name='way'") == 2 and "Asks</span>" in body, "whoever wants an answer is the one in front")
    said_ = at_once(srv, page, [dict(do="answer", m=free, way=w) for w in (2, 2, 1, 2, 1)])
    row = sql(f"SELECT answer, job_pay, job_risk, loyalty FROM v4_outfit WHERE id = {free}")[0]
    check(sum("has your answer Walk" in re.sub(r"\s+", " ", x) or "has your answer Go" in re.sub(r"\s+", " ", x) for x in said_) == 1 and row in (["1", "18", "3", "50"], ["2", "-6", "0", "51"]), "two answers from five places at once: the first one is the answer", (said_, row))
    check("bootlace" not in s.get(page + f"?m={free}")[2], "and the question is not asked again")
    sql(f"UPDATE v4_outfit SET ends = {NOW}-5 WHERE id = {free}")
    act(s, page, do="collect", m=free)
    check(sql(f"SELECT ask, answer, job_pay, job_risk, errand FROM v4_outfit WHERE id = {free}")[0] == ["", "0", "0", "0", ""], "and once they are back it is over")
    for post in (dict(do="hear"), dict(do="again"), dict(do="answer", m=free, way=1)):
        s.get(page, post)
    check(one(f"SELECT errand FROM v4_outfit WHERE id = {free}") == "", "without the form's token nobody goes anywhere")
    sql("DELETE FROM v4_outfit")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8822))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        for script in ("tests/v4/up_work_engine.php", "tools/dev/pet_sim.php", "tools/dev/outfit_sim.php"):
            r = subprocess.run(["php", script], cwd=ROOT, capture_output=True, text=True)
            if script.startswith("tests"):
                print(r.stdout.rstrip())
            check(r.returncode == 0, f"{script} is content", r.stdout[-300:] + r.stderr[-300:])
        for part in (lambda: pets(srv, s), lambda: crimes(s), lambda: outfit(srv, s)):
            part()
    print("All good." if not failed else f"{failed} failed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
