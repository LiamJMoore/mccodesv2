#!/usr/bin/env python3
"""The local school: the rules (school_engine.php), then the classroom, an examination and a degree on their pages, and the same press from several browsers at once."""
import gzip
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
WHO = ("player1", "playerpass1")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def verf(page):
    return re.search(r"name='verf' value='([^']+)'", page).group(1)


def seq():
    return num("SELECT seq FROM v4_scholars WHERE userid = 2")


r = subprocess.run(["php", "tests/v4/school_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "school done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too


def together(srv, path, form, times=4):
    """The same form sent by several browsers of one player at the same moment."""
    ready, out = [], []
    for _ in range(times):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, verf(b.get(path)[2])))
    gate = threading.Barrier(times)

    def go(b, key):
        gate.wait()
        out.append(b.get(path, {**form, "verf": key})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    sql("UPDATE users SET jail = 0, hospital = 0, money = 100000, level = 20, course = 0, cdays = 0 WHERE userid = 2; DELETE FROM coursesdone WHERE userid = 2; DELETE FROM v4_scholars; DELETE FROM v4_school_papers")
    ids = {k: num(f"SELECT crID FROM courses WHERE crNAME LIKE '{w}' LIMIT 1") for k, w in {"anatomy": "Anatomy", "chem": "Chemistry%", "law": "Contract%"}.items()}
    page = s.get("/education.php")[2]
    check("A bargain in court costs you a tenth less" in page and "Better work in a company as" in page, "what a course leaves you able to do is on it before it is bought")
    check("No class for you yet" in s.get("/education.php?v=class")[2] and "Nothing to sit yet" in s.get("/education.php?v=exam")[2], "with no course there is no class, and it says so")
    sql(f"UPDATE users SET course = {ids['anatomy']}, cdays = 5 WHERE userid = 2")
    check("Matron Isolde Karr is teaching this evening" in s.get("/education.php")[2], "the course you are on says who is teaching")
    page = s.get("/education.php?v=class")[2]
    check(page.count("value='attend'") == 3 and "0 of 5 pages of notes" in page and num("SELECT COUNT(*) FROM v4_scholars") == 0, "a lesson with three ways to go, and looking writes nothing")
    s.get("/education.php?v=class", {"do": "attend", "seq": 0, "c": ids["anatomy"], "way": 0, "verf": "nope"})
    check(num("SELECT COUNT(*) FROM v4_school_papers") == 0, "a forged form attends nothing")
    out = together(srv, "/education.php?v=class", {"do": "attend", "seq": 0, "c": ids["anatomy"], "way": 0})
    check(num("SELECT lessons FROM v4_school_papers WHERE userid = 2") == 1 and num("SELECT notes FROM v4_school_papers WHERE userid = 2") == 1 and seq() == 1, "the same answer from four browsers is one lesson", sql("SELECT * FROM v4_school_papers"))
    page = s.get("/education.php?v=class")[2]
    check("On the board" in page and page.count("value='board'") == 3, "then there is something on the board")
    s.get("/education.php?v=class", {"do": "board", "seq": seq(), "pick": 1, "verf": verf(page)})
    check("That is all for today" in s.get("/education.php?v=class")[2], "and that is all for the day")

    sql(f"UPDATE users SET course = 0, cdays = 0 WHERE userid = 2; INSERT INTO coursesdone VALUES (2, {ids['chem']}); INSERT INTO v4_school_papers (userid, course, notes) VALUES (2, {ids['chem']}, 2)")
    page = s.get(f"/education.php?v=exam&c={ids['chem']}")[2]
    check("Four settings" in page and "caretaker" in page and "Each is seen" in page, "the examination says what it is, and what cheating risks")
    together(srv, f"/education.php?v=exam&c={ids['chem']}", {"do": "sit", "seq": seq(), "c": ids["chem"]})
    check(num(f"SELECT tries FROM v4_school_papers WHERE userid = 2 AND course = {ids['chem']}") == 1, "sitting down from four browsers is one sitting")
    book = json.loads(sql("SELECT book FROM v4_scholars WHERE userid = 2")[0][0])
    code = book["x"]["x"]["code"]
    page = s.get("/education.php?v=exam")[2]
    check("Try 1 of 7" in page and json.dumps(code) not in page and "".join(map(str, code)) not in re.sub(r"[0-9a-f]{32}", "", page) and "code" not in re.search(r"<article class='sch-sit.*?</article>", page, re.S).group(0), "the settings are not on the page")
    before = num(f"SELECT agility + strength + guard + labour + IQ FROM userstats WHERE userid = 2")
    form = {"do": "move", "seq": seq(), **{f"s{i}": v for i, v in enumerate(code)}}
    together(srv, "/education.php?v=exam", form)
    worth = num(f"SELECT FLOOR(crLABOUR * 3 / 100) + FLOOR(crIQ * 3 / 100) FROM courses WHERE crID = {ids['chem']}")
    check(num(f"SELECT grade FROM v4_school_papers WHERE userid = 2 AND course = {ids['chem']}") == 3 and num("SELECT agility + strength + guard + labour + IQ FROM userstats WHERE userid = 2") - before == worth, "a first is paid once, from four browsers", worth)
    page = s.get("/education.php?v=exam")[2]
    check("First. Four settings" in page and "You have sat one today" in page, "and the certificate is on the wall")
    page = s.get("/viewuser.php?u=2")[2]
    check("At the local school" in page and "1 first" in page, "and on the profile")

    sql("INSERT IGNORE INTO v3_perks VALUES (2, 'school:ring', '1', 0), (2, 'school:hands', '1', 0), (2, 'know:anatomy', '1', 0), (2, 'know:cards', '1', 0); UPDATE users SET money = 1000000 WHERE userid = 2")
    together(srv, "/education.php?v=degree", {"do": "begin", "seq": seq(), "key": "arms"})
    fee = 1000000 - num("SELECT money FROM users WHERE userid = 2")
    page = s.get("/education.php?v=degree")[2]
    check(0 < fee < 100000 and "Evening 1 of 3" in page and page.count("value='answer'") == 3, "a degree is begun and paid for once", fee)
    sql("UPDATE users SET hospital = 60 WHERE userid = 2")
    page = s.get("/hospital.php")[2]
    key = re.search(r"value='([^']+)' /><input type='hidden' name='mend'", page).group(1)
    page = s.get("/hospital.php", {"mend": 1, "verf": key})[2]
    check("You have set yourself right" in page and num("SELECT hospital FROM users WHERE userid = 2") == 45 and "name='mend'" not in page, "in hospital, whoever did anatomy can set themselves right")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2; DELETE FROM v3_loans WHERE userid = 2; INSERT IGNORE INTO v3_perks VALUES (2, 'know:figures', '1', 0); "
        "INSERT INTO v3_loans (userid, principal, repaid, taken, due, chased) VALUES (2, 20000, 0, UNIX_TIMESTAMP() - 345600, UNIX_TIMESTAMP() + 259200, 0)")
    page = s.get("/loanshark.php")[2]
    form = [f for f in re.findall(r"<form.*?</form>", page, re.S) if "Check his sums" in f]
    check(len(form) == 1, "whoever can read figures can check the shark's sums")
    page = s.get("/loanshark.php", {"do": "sums", "verf": verf(form[0])})[2] if form else ""
    check(num("SELECT repaid FROM v3_loans WHERE userid = 2") > 0 and "Check his sums" not in page, "once in each loan", sql("SELECT * FROM v3_loans"))
    sql("DELETE FROM v3_loans WHERE userid = 2; INSERT INTO coursesdone SELECT 2, crID FROM courses WHERE crID NOT IN (SELECT courseid FROM coursesdone WHERE userid = 2)")
    sql("DELETE FROM coursesdone WHERE userid = 1; INSERT INTO coursesdone SELECT 1, crID FROM courses")
    boss = Session(srv.base)                                                # the owner is told how many queries a page took
    boss.login("admin", "adminpass1")
    for page in ("", "?v=class", "?v=exam", "?v=degree", "?v=people", f"?v=class&c={ids['law']}", f"?v=exam&c={ids['law']}"):
        boss.get("/education.php" + page)
        body = boss.get("/education.php" + page)[2]
        asked = int((re.search(r"(\d+) queries", body) or [0, 999])[1])
        size = len(gzip.compress(body.encode("latin-1", "replace")))
        check("Warning" not in body and "LMCodes fault" not in body and size <= 24000 and asked <= 24, f"education.php{page} has nothing wrong with it, and is small enough", (size, asked))
    sql("DELETE FROM v3_perks WHERE userid = 2 AND (perk LIKE 'school:%' OR perk LIKE 'know:%'); DELETE FROM coursesdone")

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
