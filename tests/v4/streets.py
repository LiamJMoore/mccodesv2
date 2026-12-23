#!/usr/bin/env python3
"""Crimes, the gym, jobs and school, through the real pages.  python3 tests/v4/streets.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def user(cols, uid=2):
    return [float(x) for x in sql(f"SELECT {cols} FROM users u JOIN userstats s USING (userid) WHERE userid = {uid}")[0]]


def token(sess, path):
    m = re.search(r"name='verf' value='([^']+)'", sess.get(path)[2])
    return m.group(1) if m else ""


def together(srv, path, post, n=8):
    """n logins of player1 each holding a good token, all sending at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s, path)))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get(path, dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def stage(body):
    m = re.search(r"data-outcome='(\w+)'.*?<h4>(.*?)</h4>", body, re.S)
    return m.groups() if m else ("", "")


def clean():
    for t in ("v4_crime_mastery", "v4_crime_streak", "v4_wire", "v3_progress", "v3_achievements", "v3_ledger", "events", "coursesdone"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 0, crystals = 0, exp = 0, level = 1, crimexp = 0, brave = 50, maxbrave = 50, energy = 12, maxenergy = 12, will = 100, maxwill = 100, jail = 0, hospital = 0, job = 0, jobrank = 0, course = 0, cdays = 0 WHERE userid = 2")
    sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10, labour = 10, IQ = 10 WHERE userid = 2")
    sql("DELETE FROM inventory WHERE inv_userid = 2")


def crimes(srv, s):
    print("Crimes")
    clean()
    sql("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeSUCCESSITEM, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP) VALUES "
        "(50, 'Doomed <b>plan</b>', 1, '0-50', 100, 0, 1, 'In you go. ', 'Won.', 'You slip away.', 'Cuffs on.', 7, 'Bad planning', 1), (51, 'Sure thing', 60, '100', 100, 4, 77, 'a', 'b', 'c', 'd', 0, '', 1)")
    code, _, page = s.get("/criminal.php")
    rows = {int(m.group(1)): m.group(0) for m in re.finditer(r"<li class='crime[^>]*id='crime-(\d+)'>.*?</li>", page, re.S)}
    check(code == 200 and set(rows) == {1, 2, 3, 50, 51} and "100<i>%</i>" in rows[1] and "No risk of jail" in rows[1] and "32<i>%</i>" in rows[2] and "34% risk of 10 min in jail" in rows[2] and "Petty crime" in page,
          "every crime shows its real chance and its risk of jail", {k: re.sub("<[^>]+>", " ", v)[:120] for k, v in rows.items()})
    check("Unavailable" in rows[3] and "do-3" not in rows[3] and "system" not in page and "&lt;b&gt;plan" in rows[50] and "0<i>%</i>" in rows[50], "a broken crime is shown as unavailable, names are plain text, and the chance never leaves 0 to 100")
    check("Need 10 more" in rows[51] and "disabled" in rows[51] and "Rare Trophy" in rows[51] and "Odd jobs" in page, "a crime you lack the brave for says how much; one without a group is still listed")
    for path, post in (("/docrime.php?c=1", None), ("/docrime.php", {"c": "1"}), ("/criminal.php?c=1", None), ("/criminal.php", {"c": "1"}), ("/criminal.php", {"c": "1", "verf": "0" * 32})):
        s.get(path, post)
    check(user("money, brave") == [0, 50], "links, posts to the old page, and posts with no token or a made-up one commit nothing")
    s.get("/criminal.php")
    (_, _, body), tk = s.form("/criminal.php", {"c": "1"})          # a jackpot is a find, which one clean job in two hundred turns up
    check(stage(body) in (("win", "It came off"), ("jackpot", "It came off")) and "You lift the cushions.  You find 80 dollars." in body and 'data-live="money">$80<' in body and "<em>49/50</em>" in body and user("money, crystals, exp, crimexp, brave") == [80, 1, 10, 2, 49],
          "a crime plays out in place in staff's own words, and the menu shows the new money and brave", stage(body))
    s.get("/criminal.php", {"c": "1", "verf": tk[0]})
    check(user("brave") == [49], "the same token does not work twice")
    out = [s.form("/criminal.php", {"c": c})[0][2] for c in ("0", "-1x", "1 OR 1=1", "99999")]
    check(all(stage(x)[1] == "No such crime" for x in out) and user("brave") == [49], "made-up crimes are refused", [stage(x) for x in out])
    (_, _, body), _ = s.form("/criminal.php", {"c": "3"})
    check("not been set up correctly" in body and "uid=" not in body and user("brave") == [49], "a broken formula costs nothing")
    (_, _, body), _ = s.form("/criminal.php", {"c": "51"})
    check(stage(body)[1] == "Not enough brave" and user("money") == [80], "a crime beyond your brave is refused")

    # the streak and mastery
    sql("INSERT INTO v4_crime_streak VALUES (2, 25, 25) ON DUPLICATE KEY UPDATE streak = 25, best = 25")
    sql("UPDATE v4_crime_mastery SET done = 49 WHERE userid = 2")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    page = s.get("/criminal.php")[2]
    (_, _, body), _ = s.form("/criminal.php", {"c": "1"})
    check("$90" in page and user("money") == [90] and stage(body) == ("jackpot", "You are now a regular") and "Rank 2 of 5" in body, "a long streak pays 10% and no more, rank one adds 2%, the page showed that price, and a new rank is announced", (user("money"), stage(body)))
    check(sql("SELECT streak, best FROM v4_crime_streak WHERE userid = 2") == [["26", "26"]] and sql("SELECT done FROM v4_crime_mastery WHERE userid = 2 AND crime = 1") == [["50"]] and one("SELECT COUNT(*) FROM v4_wire") == "0",
          "both tallies move on, and an ordinary rank is not news")
    seen = {}
    for _ in range(40):
        if len(seen) == 2:
            break
        sql("UPDATE users SET jail = 0, brave = 50 WHERE userid = 2")
        sql("UPDATE v4_crime_streak SET streak = 5 WHERE userid = 2")
        (_, _, body), _ = s.form("/criminal.php", {"c": "50"})
        seen[stage(body)[1]] = (body, user("jail"), one("SELECT streak FROM v4_crime_streak WHERE userid = 2"))
    b, j, k = seen.get("Caught", ("", [], ""))
    check("In you go.  Cuffs on." in b and j == [7] and k == "0" and "In jail" in b and "<button id='do-1' disabled" in b and one("SELECT jail_reason FROM users WHERE userid = 2") == "Bad planning", "caught: jail, the reason, the streak gone, and no more crimes offered", j)
    b, j, k = seen.get("It went wrong", ("", [], ""))
    check("In you go.  You slip away." in b and j == [0] and k == "0", "a failure can also be walked away from, but ends the streak", j)
    sql("UPDATE users SET jail = 0, brave = 50 WHERE userid = 2")
    tk = token(s, "/criminal.php")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    body = s.get("/criminal.php", {"c": "1", "verf": tk})[2]
    check("You are in jail" in body and user("brave") == [50], "no crimes from a cell")

    sql("UPDATE users SET jail = 0, brave = 3, money = 0 WHERE userid = 2")
    sql("DELETE FROM v4_crime_streak")
    sql("UPDATE v4_crime_mastery SET done = 998 WHERE userid = 2 AND crime = 1")
    out = together(srv, "/criminal.php", {"c": "1"})
    paid = sum(int(x) for b in out for x in re.findall(r"You find (\d+) dollars", b))
    check(sum(stage(b)[0] in ("win", "jackpot") for b in out) == 3 and user("money, brave") == [paid, 0] and one("SELECT done FROM v4_crime_mastery WHERE userid = 2 AND crime = 1") == "1001" and one("SELECT streak FROM v4_crime_streak WHERE userid = 2") == "3",
          "eight logins on three brave: three crimes, three payouts, three on each tally", (paid, user("money, brave")))
    check(sql("SELECT kind, userid, text FROM v4_wire WHERE kind = 'crime'") == [["crime", "2", "has mastered a crime: Search the sofa"]], "the top rank goes on the Wire, once", sql("SELECT * FROM v4_wire"))
    sql("UPDATE users SET brave = 60, maxbrave = 60 WHERE userid = 2")
    (_, _, body), _ = s.form("/criminal.php", {"c": "51"})
    check("Rare Trophy" in body and one("SELECT SUM(inv_qty) FROM inventory WHERE inv_userid = 2 AND inv_itemid = 4") == "1", "a crime that pays an item hands it over")
    q = int(re.search(r'class="foot">(\d+) queries', s.get("/criminal.php")[2]).group(1))
    check(q <= 25, "the page needs 25 queries or fewer", q)
    sql("UPDATE users SET exp = 16, level = 1, brave = 5 WHERE userid = 2")
    (_, _, body), _ = s.form("/criminal.php", {"c": "1"})
    check("You are now level 2." in body and 'data-live="level">2<' in body, "a level earned by a crime is given and said at once")
    sql("DELETE FROM crimes WHERE crimeID IN (50, 51)")


def gym(srv, s):
    print("Gym")
    clean()
    page = s.get("/gym.php")[2]
    check(all(f"value='{x}'" in page for x in ("Strength", "Agility", "Guard", "Labour")) and re.findall(r"name='amnt' value='(\d+)'", page) == ["1", "5", "6", "12"], "four stats to pick from, and one, five, half or all of your energy")
    (_, _, body), _ = s.form("/gym.php", {"stat": "Labour", "amnt": "5"})
    en, will, lab, st = user("energy, will, labour, strength")
    check(stage(body)[0] == "win" and en == 7 and 85 <= will <= 95 and lab > 13 and st == 10 and "value='Labour' checked" in body and one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'gym'") == "5",
          "training spends energy, wears will down, raises that stat only, and stays on it", (en, will, lab, st))
    check(not re.search(r"\d\.\d{3,}", re.sub("<[^>]+>", " ", body.split('class="page"')[1])), "no long decimals anywhere on the page")
    before = user("energy, will, labour")
    for post in ({"stat": "Labour", "amnt": "1"}, {"stat": "Labour", "amnt": "1", "verf": "x"}):
        s.get("/gym.php", post)
    for stat, n in (("IQ", "1"), ("strength = 9999", "1"), ("Labour", "0"), ("Labour", "8"), ("Labour", "abc"), ("Labour", "1e3")):
        s.form("/gym.php", {"stat": stat, "amnt": n})
    check(user("energy, will, labour") == before and user("strength, IQ") == [10, 10], "no token, a stat that is not trained, too much, nothing, or nonsense: nothing happens", user("energy, will, labour"))
    sql("UPDATE users SET energy = 9, jail = 5 WHERE userid = 2")
    page = s.get("/gym.php")[2]
    out = together(srv, "/gym.php", {"stat": "Guard", "amnt": "3"})
    check("Jail Gym" in page and sum(stage(b)[0] == "win" for b in out) == 3 and user("energy") == [0] and one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'gym'") == "14", "eight logins on energy for three: three train, in jail too", user("energy"))
    sql("UPDATE users SET hospital = 5, jail = 0, energy = 5 WHERE userid = 2")
    check("You are in hospital" in s.get("/gym.php")[2], "no training from a hospital bed")


def jobs(srv, s):
    print("Jobs")
    clean()
    sql("DELETE FROM jobs")
    sql("DELETE FROM jobranks")
    code, _, page = s.get("/job.php")
    check(code == 200 and "Nobody is hiring" in page and "criminal.php" in page.split('class="page"')[1], "a game with no jobs says so and points somewhere useful")
    sql("INSERT INTO jobs (jID, jNAME, jFIRST, jDESC, jOWNER) VALUES (1, 'Dock & yard', 1, 'Crates.', 'Mr Voss'), (2, 'Morgue', 4, 'Quiet.', 'Dr Lind')")
    sql("INSERT INTO jobranks (jrID, jrNAME, jrJOB, jrPAY, jrIQG, jrLABOURG, jrSTRG, jrIQN, jrLABOURN, jrSTRN) VALUES (1, 'Loader', 1, 250, 0, 2, 1, 0, 0, 0), (2, 'Driver', 1, 700, 1, 3, 1, 10, 12, 0), (3, 'Master', 1, 2500, 4, 3, 1, 80, 60, 0), (4, 'Porter', 2, 500, 2, 0, 0, 40, 0, 0)")
    page = s.get("/job.php")[2]
    check("Dock &amp; yard" in page and "$250" in page and "30 to go" in page and "Take the job" in page, "openings show the wage and what is missing")
    for path, post in (("/job.php?interview=1", None), ("/job.php", {"do": "join", "job": "1"}), ("/job.php", {"do": "join", "job": "1", "verf": "bad"})):
        s.get(path, post)
    s.form("/job.php", {"do": "join", "job": "2"})
    s.form("/job.php", {"do": "join", "job": "77"})
    check(user("job") == [0], "the old link, a missing token, a job you do not qualify for and one that does not exist: still out of work")
    out = together(srv, "/job.php", {"do": "join", "job": "1"})
    check(sum(stage(b)[1] == "You are hired" for b in out) == 1 and user("job, jobrank") == [1, 1], "eight logins taking the job: hired once")
    s.get("/job.php?action=promote")
    s.get("/job.php?action=quit")
    check(user("job, jobrank") == [1, 1], "the old promote and quit links do nothing")
    (_, _, body), _ = s.form("/job.php", {"do": "promote", "way": "record"})
    check(stage(body)[1] == "Not yet" and user("jobrank") == [1] and "2 to go" in body, "a promotion needs the stats, and the ladder says which", stage(body))
    sql("UPDATE userstats SET labour = 12.5 WHERE userid = 2")
    out = together(srv, "/job.php", {"do": "promote", "way": "record"})
    check(user("jobrank") == [1], "the stats alone are not enough: there are shifts to work first")
    sql("UPDATE v4_career SET here = 30, standing = 100 WHERE userid = 2")
    for _ in range(12):                         # the best chance there is still fails one time in twenty
        sql("UPDATE v4_career SET asked = 0, standing = 100 WHERE userid = 2")
        out = together(srv, "/job.php", {"do": "promote", "way": "record"})
        if any(stage(b)[0] == "jackpot" for b in out):
            break
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    sql("UPDATE v4_career SET standing = 50 WHERE userid = 2")
    check(sum(stage(b)[0] == "jackpot" for b in out) == 1 and user("jobrank") == [2], "eight logins asking for one promotion: promoted once, to the rank you qualify for", [stage(b) for b in out])

    # the day turns while eight pages load at once
    sql("UPDATE userstats SET labour = 10, IQ = 10, strength = 10 WHERE userid = 2")
    sql("UPDATE cron_times SET last_run = last_run - INTERVAL 1 DAY WHERE name = 'day-1'")
    together(srv, "/gym.php", {})
    check(user("money, labour, IQ, strength") == [700, 13, 11, 11] and one("SELECT CONCAT(COUNT(*), ' ', SUM(delta)) FROM v3_ledger WHERE userid = 2 AND page = 'job.php' AND note = 'wages'") == "1 700", "payday: one wage, one lot of stats, one line in the ledger", user("money, labour, IQ, strength"))
    out = together(srv, "/job.php", {"do": "quit"})
    check(sum("You have quit your job" in b for b in out) == 1 and user("job, jobrank") == [0, 0], "quitting works, once")
    sql("UPDATE users SET job = 9, jobrank = 9 WHERE userid = 2")
    page = s.get("/job.php")[2]
    s.form("/job.php", {"do": "quit"})
    check("Clear your desk" in page and user("job") == [0], "a job that no longer exists can be left")


def school(srv, s):
    print("School")
    clean()
    sql("DELETE FROM courses")
    check("School is out" in s.get("/education.php")[2], "a game with no courses says so")
    sql("INSERT INTO courses (crID, crNAME, crDESC, crCOST, crDAYS, crIQ, crGUARD) VALUES (1, 'Book<i>keeping', 'Sums.', 500, 2, 10, 3), (2, 'Lockpicking', 'Theory.', 900, 14, 0, 0)")
    page = s.get("/education.php")[2]
    check("Book&lt;i&gt;keeping" in page and "$500" in page and "2 days" in page and "+3 guard, 10 IQ" in page and "Too dear" in page, "courses show their cost, length and what they give")
    s.form("/education.php", {"course": "1"})
    sql("UPDATE users SET money = 2000 WHERE userid = 2")
    s.get("/education.php?cstart=1")
    s.get("/education.php", {"course": "1", "verf": "no"})
    s.form("/education.php", {"course": "44"})
    check(user("money, course") == [2000, 0], "no money, the old link, a bad token or an unknown course: not enrolled, nothing paid")
    out = together(srv, "/education.php", {"course": "1"})
    check(sum(stage(b)[1] == "You are enrolled" for b in out) == 1 and user("money, course, cdays") == [1500, 1, 2] and one("SELECT SUM(delta) FROM v3_ledger WHERE userid = 2 AND page = 'education.php'") == "-500", "eight logins enrolling: one fee, one course", user("money, course, cdays"))
    s.form("/education.php", {"course": "2"})
    page = s.get("/education.php")[2]
    check(user("money, course") == [1500, 1] and "2 days to go" in page and "0 of 2 days done" in page, "one course at a time, with its progress")
    day = "UPDATE cron_times SET last_run = last_run - INTERVAL 1 DAY WHERE name = 'day-1'"
    sql(day)
    page = s.get("/education.php")[2]
    check(user("course, cdays, IQ") == [1, 1, 10] and "Finishes at midnight" in page and "1 of 2 days done" in page, "a day passes")
    sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'courses_1', 1 FROM users")       # the first one's medal pays too: had already, so the sums below are the page's own
    sql(day)
    together(srv, "/gym.php", {})
    check(user("course, cdays, IQ, guard") == [0, 0, 20, 13] and one("SELECT COUNT(*) FROM coursesdone WHERE userid = 2") == "1" and one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'courses'") == "1"
          and "&lt;i&gt;keeping course and gained 3 guard, 10 IQ." in (one("SELECT evTEXT FROM events WHERE evUSER = 2") or ""), "the last day passes under eight page loads: one certificate, one lot of stats, counted once", user("course, cdays, IQ, guard"))
    (_, _, body), _ = s.form("/education.php", {"course": "1"})
    check("already done this course" in body and user("money, course") == [1500, 0] and "<li class=\"done\">" in body, "a course cannot be taken twice")


if __name__ == "__main__":
    with Server(int(os.environ.get("MCC_TEST_PORT", 18311))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY WHERE name <> 'day-1'")      # nothing regenerates while we count
        sql("UPDATE cron_times SET last_run = DATE(NOW()) WHERE name = 'day-1'")
        for part in (crimes, gym, jobs, school):
            part(srv, s)
        r = subprocess.run(["php", "tests/v4/streets_engine.php"], cwd=ROOT, capture_output=True, text=True)
        print(r.stdout + r.stderr)
        failed += r.returncode != 0
    print("Everything passed." if not failed else f"{failed} FAILED.")
    sys.exit(1 if failed else 0)
