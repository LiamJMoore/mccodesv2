#!/usr/bin/env python3
"""Careers over HTTP: a first shift, pressing things twice, a promotion, an offer, a job staff made, and what the page may and may not say. The sums are in careers_engine.php."""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return float(one(q) or 0)


def token(s):
    m = re.search(r"name='verf' value='([^']+)'", s.get("/job.php")[2])
    return m.group(1) if m else ""


def together(srv, post, n=8):
    """n logins of player1 pressing the same button at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s)))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get("/job.php", dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def titles(body):
    return re.findall(r"data-outcome='\w+'.*?<h4>(.*?)</h4>", body, re.S)


def queries(body):
    m = re.search(r"(\d+) queries", body)
    return int(m.group(1)) if m else 0


def pages(srv, s):
    page = s.get("/job.php")[2]
    check(page.count("Take the job") == 4 and "Harbour Yard" in page and "Lorna Pike (strict)" in page and queries(page) <= 24, "a beginner has several jobs to choose from", queries(page))
    yard = one("SELECT jID FROM jobs WHERE jNAME = 'Harbour Yard'")
    s.form("/job.php", {"do": "start"})
    check(num("SELECT COUNT(*) FROM v4_career") == 0, "no shift without a job")
    s.form("/job.php", {"do": "join", "job": yard})
    page = s.get("/job.php")[2]
    check("Start your shift" in page and "30 of 100" in page and "Lorna Pike" in page and queries(page) <= 24, "hired: a boss, a standing and a shift waiting", queries(page))
    s.get("/job.php", {"do": "start"})
    s.get("/job.php", {"do": "start", "verf": "bad"})
    s.get("/job.php?do=start")
    check(num("SELECT total FROM v4_career WHERE userid = 2") == 0, "not without the token, nor from a link")

    together(srv, {"do": "start"})
    check(num("SELECT total FROM v4_career WHERE userid = 2") == 1, "eight logins starting a shift: one shift")
    page = s.get("/job.php")[2]
    check(page.count("class='way'") + page.count('class="way"') == 3 and len(re.findall(r"</i>\d+%", page)) == 3, "three ways to deal with it, and the chance of each")
    before = num("SELECT strength + agility + guard + labour + IQ FROM userstats WHERE userid = 2")
    out = together(srv, {"do": "act", "step": "0", "way": "0"})
    won = sum(t[0] in ("It comes off", "It does not come off") for t in map(titles, out))
    check(won == 1 and num("SELECT strength + agility + guard + labour + IQ FROM userstats WHERE userid = 2") > before, "eight logins doing the same thing: done once", [titles(b) for b in out])
    for step, way in (("1", "7"), ("0", "1"), ("5", "1")):
        s.form("/job.php", {"do": "act", "step": step, "way": way})
    s.form("/job.php", {"do": "offer", "take": "yes"})
    check(num("SELECT here FROM v4_career WHERE userid = 2") == 0 and num("SELECT money FROM users WHERE userid = 2") == 0, "a way, a step or an offer that is not on the page does nothing")
    out = together(srv, {"do": "act", "step": "1", "way": "1"})
    check(sum("shift" in " ".join(titles(b)[1:]) for b in out) == 1, "the shift ends once", [titles(b) for b in out])
    check(num("SELECT here FROM v4_career WHERE userid = 2") == 1 and num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'job.php'") == 1 and num("SELECT money FROM users WHERE userid = 2") > 0, "one lot of pay, with its line in the ledger")

    sql("UPDATE v4_career SET total = 9, shift = '' WHERE userid = 2")
    page = s.get("/job.php")[2]
    check("You have done your shift" in page and "Start your shift" not in page, "one a day after that")

    # up a rung
    sql("UPDATE userstats SET strength = 100, labour = 100 WHERE userid = 2")
    sql("UPDATE v4_career SET here = 9, standing = 100 WHERE userid = 2")
    page = s.get("/job.php")[2]
    check("Show your record" in page and "95%" in page and "looks up" in page, "ready to ask: three ways, with chances")
    for _ in range(12):
        sql("UPDATE v4_career SET asked = 0, standing = 100 WHERE userid = 2")
        (_, _, page), _ = s.form("/job.php", {"do": "promote", "way": "record"})
        if "You have been promoted" in page:
            break
    check("Docker" in "".join(re.findall(r"class='badge'>.*?</div>", page, re.S)) and num("SELECT here FROM v4_career WHERE userid = 2") == 0, "promoted, and the badge says so")

    # an offer, taken by eight at once
    sql("""UPDATE v4_career SET standing = 60, shift = '{"step":2,"what":[0,1],"offer":0,"sum":3,"learned":[]}' WHERE userid = 2""")
    page = s.get("/job.php")[2]
    check("On your way out" in page and "that it comes out" in page, "an offer says what it risks")
    out = together(srv, {"do": "offer", "take": "yes"})
    check(sum(titles(b)[0] in ("Nobody saw", "You were seen") for b in out) == 1, "and is taken once", [titles(b) for b in out])

    # what staff write is shown as they wrote it
    admin = Session(srv.base)
    admin.login("admin", "adminpass1")
    page = admin.get("/staff_jobs.php?action=newjob")[2]
    check("Kind of work" in page and "Show business" in page, "staff choose the kind of work")
    sql("INSERT INTO jobs (jNAME, jFIRST, jDESC, jOWNER, jTRADE) VALUES ('<i>Zoo</i>', 0, 'x', '<b>Kay</b>', 'gone')")
    zoo = one("SELECT MAX(jID) FROM jobs")
    sql(f"INSERT INTO jobranks (jrNAME, jrJOB, jrPAY, jrIQG, jrLABOURG, jrSTRG, jrIQN, jrLABOURN, jrSTRN) VALUES ('<u>Keeper</u>', {zoo}, 0, 0, 0, 0, 0, 0, 0)")
    rank = one("SELECT MAX(jrID) FROM jobranks")
    sql(f"UPDATE jobs SET jFIRST = {rank} WHERE jID = {zoo}")
    s.form("/job.php", {"do": "quit"})
    a = s.get("/job.php")[2]
    s.form("/job.php", {"do": "join", "job": zoo})
    sql("UPDATE v4_career SET shift_day = 0 WHERE userid = 2")
    b = s.get("/job.php")[2]
    s.form("/job.php", {"do": "start"})
    c = s.get("/job.php")[2]
    check(all(x not in p for p in (a, b, c) for x in ("<i>Zoo", "<b>Kay", "<u>Keeper")) and "&lt;b&gt;Kay" in b and "class='ways'" in c, "a job staff made, with one rank, no pay and a trade that is gone, works and is escaped")
    check(all(not re.search(r"\b(Warning|Notice|Deprecated|Fatal error)\b:", p) for p in (a, b, c)), "no complaints from PHP")
    sql(f"DELETE FROM jobs WHERE jID = {zoo}")
    page = s.get("/job.php")[2]
    s.form("/job.php", {"do": "quit"})
    check("Clear your desk" in page and num("SELECT job FROM users WHERE userid = 2") == 0, "and can be left when it is gone, in the middle of a shift")

    # staff delete a firm, or a rung of one, with somebody at the top of it
    kept = lambda: sql("SELECT u.job, c.job, c.trade, c.perk, c.left_trade, c.left_perk FROM users u JOIN v4_career c USING (userid) WHERE u.userid = 2")[0]
    for what in ("rung", "firm", "lost"):
        sql(f"INSERT INTO jobs (jNAME, jFIRST, jDESC, jOWNER, jTRADE) VALUES ('Deep Pit', 0, 'x', 'Kay', 'pit')")
        pit = one("SELECT MAX(jID) FROM jobs")
        for i in (1, 2, 3):
            sql(f"INSERT INTO jobranks (jrNAME, jrJOB, jrPAY, jrIQG, jrLABOURG, jrSTRG, jrIQN, jrLABOURN, jrSTRN) VALUES ('Rung {i}', {pit}, {i * 10}, 0, 0, 0, 0, 0, 0)")
        top = one("SELECT MAX(jrID) FROM jobranks")
        sql(f"UPDATE jobs SET jFIRST = {int(top) - 2} WHERE jID = {pit}")
        sql(f"UPDATE users SET job = {pit}, jobrank = {top} WHERE userid = 2")
        sql("UPDATE v4_career SET left_trade = '', left_perk = 0 WHERE userid = 2")
        s.get("/job.php")
        check([str(x) for x in kept()[2:4]] == ["pit", "2"], f"at the top of a pit ({what})", kept())
        if what == "lost":
            sql(f"DELETE FROM jobs WHERE jID = {pit}")
        path = f"/staff_jobs.php?action=jobdele&ID={pit}" if what == "firm" else f"/staff_jobs.php?action=jobrankdele&ID={top}"
        admin.form(path, {"sure": "1"}, path)
        row = [str(x) for x in kept()]
        check(row == ([pit, pit, "pit", "0", "", "0"] if what == "rung" else ["0", "0", "", "0", "pit", "2"]), {"rung": "a rung is deleted: they are at the bottom, and it lends what the bottom does",
              "firm": "a firm is deleted: whoever worked there keeps half, as anybody who left", "lost": "and so does the holder of a rung whose firm was gone already"}[what], row)
        s.form("/job.php", {"do": "quit"})
        sql(f"DELETE FROM jobs WHERE jID = {pit}")
        sql(f"DELETE FROM jobranks WHERE jrJOB = {pit}")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18375))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        sql("DELETE FROM v4_career")
        sql("UPDATE users SET money = 0, job = 0, jobrank = 0, jail = 0, hospital = 0 WHERE userid = 2")
        sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10, labour = 10, IQ = 10 WHERE userid = 2")
        sql("DELETE FROM v3_ledger WHERE userid = 2")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # nothing pays or heals while we count
        r = subprocess.run(["php", "tests/v4/careers_engine.php", "--city"], cwd=ROOT, capture_output=True, text=True)
        check(num("SELECT COUNT(*) FROM jobs") == 12, "the ready-made jobs are in", r.stdout + r.stderr)
        pages(srv, s)
        for cmd in (["tests/v4/careers_engine.php"], ["tools/dev/careers_sim.php", "--n=10"]):
            r = subprocess.run(["php", *cmd], cwd=ROOT, capture_output=True, text=True)
            print(r.stdout if "engine" in cmd[0] or r.returncode else "", end="")
            check(r.returncode == 0 and "Warning" not in r.stdout, f"{cmd[0]} is happy", (r.stdout + r.stderr)[-900:])
    print(f"\n{failed} failed." if failed else "\nEverything passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
