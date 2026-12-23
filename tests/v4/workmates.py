#!/usr/bin/env python3
"""A working life over HTTP: the first morning, the people, the piece of work, the direction, a card from another firm, the book, players side by side, and pressing things twice. The sums are in workmates_engine.php."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
TABLES = ("v4_career", "v4_career_known", "v4_career_life", "v4_career_tale", "v4_career_house", "v4_career_record", "v4_career_mates")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return float(one(q) or 0)


def token(s):
    m = re.search(r"name='verf' value='([^']+)'", s.get("/job.php")[2])
    return m.group(1) if m else ""


def together(srv, post, n=6, who=1):
    """n logins of one player pressing the same button at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login(f"player{who}", f"playerpass{who}")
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


def clean(*pages):
    return all(p and not re.search(r"\b(Warning|Notice|Deprecated|Fatal error)\b:|\{(pal|rival|thief|old|kid|boss|firm|lead|who|mate|other|post)\}|1970", p) for p in pages)


def told(what, step=0, more=""):
    sql(f"UPDATE v4_career SET shift = '{{\"step\":{step},\"what\":{what},\"offer\":-1,\"sum\":3,\"learned\":[]{more}}}' WHERE userid = 2")


def pages(srv, s, other):
    yard = one("SELECT jID FROM jobs WHERE jNAME = 'Harbour Yard'")
    empty = s.get("/job.php?see=record")[2]
    check("There is nothing in it yet" in empty and clean(empty), "the book of somebody who has never worked is empty, and says so")
    s.form("/job.php", {"do": "join", "job": yard})
    page = s.get("/job.php")[2]
    check(all(n in page for n in ("Nell Barrow", "Dov Sharkey", "Pearl Quin", "Moss Tully", "Wren Attley")) and "A piece of work to show" not in page and queries(page) <= 24, "five people, each with a face and a line, and not too much else on the first morning", queries(page))
    has = os.path.isfile(os.path.join(ROOT, "insider.php"))
    check(("insider.php" in page) == has, "the insider has a door here if there is one")
    s.form("/job.php", {"do": "start"})
    page = s.get("/job.php")[2]
    check("Shift 1 of your first 3" in page and "class='tip'" in page and "class='speaks'" in page and re.search(r"class='up'>Nell \+\d", page) and clean(page), "the first shift is about somebody, and says how it works")
    (_, _, a), _ = s.form("/job.php", {"do": "act", "step": "0", "way": "0"})
    (_, _, b), _ = s.form("/job.php", {"do": "act", "step": "1", "way": "0"})
    check("What they make of you: " in a and num("SELECT shifts FROM v4_career_life WHERE userid = 2") == 1 and clean(a, b), "and what they make of it is told and kept")

    # the story
    sql("UPDATE v4_career SET total = 20, here = 8, standing = 70 WHERE userid = 2")
    sql(f"INSERT INTO v4_career_tale (userid, trade, job, part, due, a, b, c) VALUES (2, 'docks', {yard}, 7, 0, 1, 9, 2)")
    told('["s7",0]')
    page = s.get("/job.php")[2]
    check("aria-label='Part 8 of 8'" in page and page.count("class='way'") + page.count('class="way"') == 3 and clean(page), "a part of the story says which it is")
    out = together(srv, {"do": "act", "step": "0", "way": "1"})
    check(sum("And that is how it ends" in titles(p) for p in out) == 1 and num("SELECT times FROM v4_career_house") == 1 and clean(*out), "six logins ending it: it ends once", [titles(p) for p in out])
    page = s.get("/job.php")[2]
    check("Has the keys, since you had a hand in it" in page and re.search(r"class='boss'>.*?<b>Nell Barrow</b>", page, re.S) is not None, "and whoever has the keys is who you ask now")

    # a direction and a piece of work
    sql("UPDATE v4_career SET shift = '' WHERE userid = 2")
    (_, _, page), _ = s.form("/job.php", {"do": "fork", "way": "a"})
    check(one("SELECT way FROM v4_career WHERE userid = 2") == "" and "The work divides here" not in page, "no direction from the bottom rung")
    rung = one(f"SELECT jrID FROM jobranks WHERE jrJOB = {yard} ORDER BY jrPAY LIMIT 2, 1")
    sql(f"UPDATE users SET jobrank = {rung} WHERE userid = 2")
    page = s.get("/job.php")[2]
    check("Crane driver" in page and "Union hand" in page and "2% on your wages" in page and "3% less time in jail" in page and queries(page) <= 24, "at the middle one the work divides, and says what each half gives", queries(page))
    out = together(srv, {"do": "fork", "way": "b"})
    check(sum("Union hand" in titles(p) for p in out) == 1 and one("SELECT way FROM v4_career WHERE userid = 2") == "b", "six logins choosing: chosen once", [titles(p) for p in out])
    s.form("/job.php", {"do": "piece", "piece": "9"})
    check(num("SELECT piece FROM v4_career_life WHERE userid = 2") == 0, "there is no ninth piece of work")
    s.form("/job.php", {"do": "piece", "piece": "2"})
    sql("UPDATE v4_career_life SET quality = 80 WHERE userid = 2")
    s.form("/job.php", {"do": "piece", "piece": "2"})
    page = s.get("/job.php")[2]
    check(num("SELECT quality FROM v4_career_life WHERE userid = 2 AND piece = 2") == 80 and "Your piece of work" in page and "Dov&rsquo;s" in page and clean(page), "the piece that is being made is shown beside the rival's, and choosing it again does not undo it")

    # without the token
    s.get("/job.php?do=quit")
    s.get("/job.php", {"do": "quit"})
    s.get("/job.php", {"do": "piece", "piece": "1", "verf": "x"})
    check(num("SELECT job FROM users WHERE userid = 2") > 0 and num("SELECT piece FROM v4_career_life WHERE userid = 2") == 2, "nothing without the token, nor from a link")

    # others who work here
    for u in (3, 4):
        sql(f"UPDATE users SET job = {yard}, jobrank = {rung}, jail = 0, hospital = 0, fedjail = 0 WHERE userid = {u}")
    other.get("/job.php")
    page = s.get("/job.php")[2]
    check("Others who work here" in page and "viewuser.php?u=3" in page and queries(page) <= 24, "players at the same firm are there", queries(page))
    events = num("SELECT COUNT(*) FROM events WHERE evUSER = 3")
    out = together(srv, {"do": "mate", "kind": "word", "who": "3"})
    check(sum("You put in a word" in titles(p) for p in out) == 1 and num("SELECT COUNT(*) FROM v4_career_mates WHERE mate = 3") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == events + 1, "six logins putting in a word: one word, one line to them", [titles(p) for p in out])
    for bad in ({"kind": "word", "who": "2"}, {"kind": "word", "who": "1"}, {"kind": "x", "who": "3"}, {"kind": "with", "who": "999"}):
        s.form("/job.php", dict(bad, do="mate"))
    check(num("SELECT COUNT(*) FROM v4_career_mates") == 1, "not for yourself, nor for somebody who works elsewhere")
    check("Another player put in a word" in other.get("/job.php")[2], "and they can see that it will count")

    # a card from another firm
    card = one("SELECT jrID FROM jobranks WHERE jrNAME = 'Copy Runner'")
    told("[0,1]", 2, f',"poach":{card}')
    page = s.get("/job.php")[2]
    check("On your way out" in page and "Evening Courier" in page and "Put it in the stove" in page and clean(page), "a card under the cup")
    s.form("/job.php", {"do": "poach", "answer": "maybe"})
    out = together(srv, {"do": "poach", "answer": "go"})
    check(sum("at Evening Courier now" in " ".join(titles(p)) for p in out) == 1 and num("SELECT COUNT(*) FROM v4_career_record WHERE userid = 2 AND how = 'poached'") == 1
          and num("SELECT standing FROM v4_career WHERE userid = 2") == 45 and one("SELECT way FROM v4_career WHERE userid = 2") == "", "six logins going: gone once, with one page in the book", [titles(p) for p in out])

    # the way out, and the book
    sql("UPDATE v4_career SET standing = 80 WHERE userid = 2")
    sql("UPDATE v4_career_life SET shifts = 9, good = '<b>Jump</b>' WHERE userid = 2")
    check("your book would say &ldquo;left well&rdquo;" in s.get("/job.php")[2], "the page says what would be written")
    out = together(srv, {"do": "quit"})
    check(num("SELECT COUNT(*) FROM v4_career_record WHERE userid = 2") == 2 and num("SELECT ref FROM v4_career_record WHERE userid = 2 ORDER BY id DESC LIMIT 1") == 8 and sum("The reference says" in p for p in out) == 1, "leaving, by six at once: one reference", [titles(p) for p in out])
    sql("UPDATE v4_career_record SET firm = '<i>Zoo</i>', boss = '<b>Kay</b>' WHERE userid = 2 AND how = 'well'")
    a, b = s.get("/job.php")[2], s.get("/job.php?see=record")[2]
    check("class='ref'" in a and "+8 standing on your first day" in a and queries(a) <= 24, "looking for work, with a reference in hand", queries(a))
    check("class='ladders'" in b and b.count("class='stamp") == 2 and "Left well" in b and "Poached" in b and "The boat with no name" in b and queries(b) <= 24 and clean(a, b), "the book has a page for each of them, a drawing and the story", queries(b))
    check(all(x not in p for p in (a, b) for x in ("<i>Zoo", "<b>Kay", "<b>jump")) and "&lt;i&gt;Zoo" in b, "what was written is shown as it was written")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18375))) as srv:
        s, other = Session(srv.base), Session(srv.base)
        s.login("player1", "playerpass1")
        other.login("player2", "playerpass2")
        s.get("/index.php")
        r = subprocess.run(["php", "tests/v4/careers_engine.php", "--city"], cwd=ROOT, capture_output=True, text=True)
        check(num("SELECT COUNT(*) FROM jobs") == 12, "the ready-made jobs are in", r.stdout + r.stderr)
        for t in TABLES:
            sql(f"DELETE FROM {t}")
        sql("UPDATE users SET money = 0, job = 0, jobrank = 0, jail = 0, hospital = 0 WHERE userid IN (2, 3, 4)")
        sql("UPDATE userstats SET strength = 10, agility = 10, guard = 10, labour = 10, IQ = 10 WHERE userid IN (2, 3, 4)")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # nothing pays or heals while we count
        pages(srv, s, other)
        r = subprocess.run(["php", "tests/v4/workmates_engine.php"], cwd=ROOT, capture_output=True, text=True)
        print(r.stdout, end="")
        check(r.returncode == 0 and "Warning" not in r.stdout, "workmates_engine.php is happy", (r.stdout + r.stderr)[-900:])
    print(f"\n{failed} failed." if failed else "\nEverything passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
