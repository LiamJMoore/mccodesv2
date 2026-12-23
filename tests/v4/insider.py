#!/usr/bin/env python3
"""The insider over HTTP: a first thing in the locker, selling it once with eight logins, a request answered without a name, a big job from
the first loose screw to the night, and what the page may and may not say. The rules themselves are in insider_engine.php."""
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
PAGE = "/insider.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return float(one(q) or 0)


def titles(body):
    return re.findall(r"data-outcome='\w+'.*?<h4>(.*?)</h4>", body, re.S)


def queries(body):
    m = re.search(r"(\d+) queries", body)
    return int(m.group(1)) if m else 0


def fine(body):
    return "</html>" in body and not re.search(r"<b>(Warning|Notice|Deprecated|Fatal error)</b>|Uncaught |QUERY ERROR|Critical Error", body)


def light(what, s, uid, see=""):
    """the page as the owner would see it, who is told how many queries it took"""
    size = len(gzip.compress(s.get(PAGE + see)[2].encode("latin-1")))
    sql(f"UPDATE users SET user_level = 2 WHERE userid = {uid}")
    page = s.get(PAGE + see)[2]
    sql(f"UPDATE users SET user_level = 1 WHERE userid = {uid}")
    check(fine(page) and 0 < queries(page) <= 24 and size <= 24000, f"{what}: whole, light, and few questions", (queries(page), size))


def token(s, see=""):
    m = re.search(r"action='insider.php'.*?name='verf' value='([^']+)'", s.get(PAGE + see)[2], re.S)
    return m.group(1) if m else ""


def together(srv, post, see="", n=8):
    """n logins of player1 pressing the same button at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s, see)))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get(PAGE, dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def plan():
    return json.loads(one("SELECT plan FROM v4_insider WHERE userid = 2") or "{}")


def seq():
    return one("SELECT seq FROM v4_insider WHERE userid = 2")


def alter(**k):
    p = plan()
    p.update(k)
    sql("UPDATE v4_insider SET plan = '" + json.dumps(p).replace("\\", "\\\\").replace("'", "''") + "' WHERE userid = 2")


def pages(srv, s, other):
    for q in ("", "?see=big", "?see=asks"):
        page = s.get(PAGE + q)[2]
        check(fine(page), f"without a job the page still stands {q}")
    yard = one("SELECT jID FROM jobs WHERE jNAME = 'Harbour Yard'")
    sql(f"UPDATE users SET level = 20, money = 100000, job = {yard}, jobrank = (SELECT jFIRST FROM jobs WHERE jID = {yard}), energy = maxenergy, brave = maxbrave WHERE userid = 2")
    s.get("/job.php")
    sql("DELETE FROM v4_insider")
    sql("UPDATE v4_career SET total = 1, here = 9, standing = 100 WHERE userid = 2")
    page = s.get(PAGE)[2]
    check(titles(page) == ["Something turned up"] and "Use it once" in page and "Mrs Bell Tarrant" in page and "The bonded shed" in page, "the first shift puts something in the locker", titles(page))
    light("the locker", s, 2)
    k = one("SELECT id FROM v4_insider_know WHERE userid = 2")
    post = {"do": "use", "k": k, "how": "sell", "with": "bell"}
    s.get(PAGE, post)
    s.get(PAGE, dict(post, verf="bad"))
    s.get(f"{PAGE}?do=use&k={k}&how=sell&with=bell")
    check(num("SELECT money FROM users WHERE userid = 2") == 100000, "nothing is sold without the token, nor from a link")
    other.form(PAGE, post)
    check(num("SELECT money FROM users WHERE userid = 2") == 100000 and one(f"SELECT state FROM v4_insider_know WHERE id = {k}") == "held", "nobody sells what is in somebody else's locker")
    out = together(srv, post)
    got = num("SELECT money FROM users WHERE userid = 2") - 100000
    check(sum("Sold" in titles(b) for b in out) == 1 and 0 < got < 5000, "eight logins selling it: sold once", (got, [titles(b) for b in out]))
    for odd in ({"how": "sell", "with": "nobody"}, {"how": "fly"}, {"how": ""}, {"k": "-1"}, {"k[]": "1"}, {"how": "mine", "with": "9"}):
        (code, _, page), _ = s.form(PAGE, dict(post, **odd))
        if not (code == 200 and fine(page) and "Not now" in titles(page)):
            check(False, "tampered with, it says no", (odd, code, titles(page)))
    s.form(PAGE, {"do": "spot", "n": 2})
    check(one("SELECT eye FROM v4_insider WHERE userid = 2") == "2", "they look somewhere else")
    s.form(PAGE, {"do": "spot", "n": 7})
    check(one("SELECT eye FROM v4_insider WHERE userid = 2") == "2", "and not where there is nothing")


def stairs(srv, s, other):
    sql("UPDATE users SET level = 20, money = 100000, job = 0 WHERE userid = 3")
    light("the back stairs", other, 3, "?see=asks")
    other.form(PAGE, {"do": "ask", "trade": "docks", "form": "key", "pay": 1, "see": "asks"}, PAGE + "?see=asks")
    ask = one("SELECT id FROM v4_insider_asks WHERE userid = 3")
    held = 100000 - num("SELECT money FROM users WHERE userid = 3")
    check(ask is not None and held > 0, "a request is paid for in advance", held)
    page = s.get(PAGE + "?see=asks")[2]
    notes = page[page.index("class='notes'"):page.index('class="own"')]
    check("Wanted: a key" in notes and "player2" not in notes and "u=3" not in notes, "it is pinned up, and does not say whose it is")
    sql("INSERT INTO v4_insider_know (userid, what, got, until) VALUES (2, 'docks.0.0', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 300000)")
    book = subprocess.run(["php", "-r", "$b = require 'engine/insider/book.php'; foreach ($b['docks']['spots'] as $s => $x) foreach ($x[2] as $i => $p) if ($p[0] === 'key') { echo \"docks.$s.$i\"; exit; }"], cwd=ROOT, capture_output=True, text=True).stdout
    sql(f"UPDATE v4_insider_know SET what = '{book}' WHERE userid = 2 AND state = 'held'")
    k = one("SELECT id FROM v4_insider_know WHERE userid = 2 AND state = 'held' ORDER BY id DESC LIMIT 1")
    sql("DELETE FROM v4_marks")
    sql("UPDATE users SET lastip = '', lastip_login = '' WHERE userid IN (2, 3)")
    was = num("SELECT money FROM users WHERE userid = 2")
    out = together(srv, {"do": "answer", "n": ask, "k": k, "see": "asks"}, "?see=asks")
    got = num("SELECT money FROM users WHERE userid = 2") - was
    check(sum("Left where they will find it" in titles(b) for b in out) == 1 and got == held * .9, "eight logins answering it: answered once, for what was held less a tenth", (got, held, [titles(b) for b in out]))
    page = other.get(PAGE)[2]
    check("left for you by somebody" in page and "player1" not in page[page.index("class='rooms'"):page.index("</main>") if "</main>" in page else None] and "Or sell it" not in page, "it is in their locker, with no name on it, and not for sale")
    page = other.get(PAGE + "?see=asks")[2]
    check("They have not said who they are" in page, "and nobody has said who it was")
    s.form(PAGE, {"do": "unmask", "n": ask, "see": "asks"}, PAGE + "?see=asks")
    check("Answered by" in other.get(PAGE + "?see=asks")[2] and "player1" in other.get(PAGE + "?see=asks")[2], "until they choose to")
    other.form(PAGE, {"do": "ask", "trade": "ward", "form": "coat", "pay": 0, "see": "asks"}, PAGE + "?see=asks")
    ask = one("SELECT id FROM v4_insider_asks WHERE userid = 3 AND state = 'open'")
    was = num("SELECT money FROM users WHERE userid = 3")
    s.form(PAGE, {"do": "unask", "n": ask, "see": "asks"}, PAGE + "?see=asks")
    check(num("SELECT COUNT(*) FROM v4_insider_asks WHERE state = 'open'") == 1, "nobody takes back what somebody else asked")
    other.form(PAGE, {"do": "unask", "n": ask, "see": "asks"}, PAGE + "?see=asks")
    other.form(PAGE, {"do": "unask", "n": ask, "see": "asks"}, PAGE + "?see=asks")
    check(num("SELECT money FROM users WHERE userid = 3") - was == num(f"SELECT pay FROM v4_insider_asks WHERE id = {ask}"), "taken back, the money comes back once")


def big(srv, s):
    page = s.get(PAGE + "?see=big")[2]
    check("The strongroom of the Marigold" in page and "Start getting ready" in page, "the big one is described before it starts")
    together(srv, {"do": "begin", "seq": seq(), "see": "big"}, "?see=big")
    p = plan()
    check(p.get("step") == "prep" and p.get("hours") == 1 and len(p.get("men", [])) == 4, "begun, once", p)
    light("getting ready", s, 2, "?see=big")
    e = num("SELECT energy FROM users WHERE userid = 2")
    out = together(srv, {"do": "ready", "n": 1, "bold": 0, "seq": seq(), "see": "big"}, "?see=big")
    p = plan()
    check(p["pips"] == [0, 1, 0] and p["hours"] == 0 and len(p["log"]) == 1 and e - num("SELECT energy FROM users WHERE userid = 2") <= -(-e // 10), "eight logins using one hour: one step, one trace, one lot of energy", (p, [titles(b) for b in out]))
    s.form(PAGE, {"do": "go", "seq": seq(), "see": "big"}, PAGE + "?see=big")
    check(plan()["step"] == "prep", "nobody goes before it is ready")
    alter(pips=[3, 3, 3], you=30, ask=2)
    page = s.get(PAGE + "?see=big")[2]
    check("They are going to take" in page and "Say nothing" in page and "Tonight." not in page, "a colleague about to be taken comes before anything")
    s.form(PAGE, {"do": "speak", "n": 1, "seq": seq(), "see": "big"}, PAGE + "?see=big")
    check(plan()["you"] == 45 and plan()["ask"] is None, "speaking up is on the page as it says")
    (_, _, page), _ = s.form(PAGE, {"do": "go", "seq": seq(), "see": "big"}, PAGE + "?see=big")
    check(plan()["step"] == "night" and "Going in" in page, "tonight", titles(page))
    light("the night", s, 2, "?see=big")
    was = seq()
    together(srv, {"do": "moment", "n": 0, "seq": was, "see": "big"}, "?see=big")
    check(plan()["moment"] == 1, "eight logins at one moment: one moment")
    alter(step="after", took=100, left=2, hours=1, you=0, night_at=int(num("SELECT UNIX_TIMESTAMP()")))
    page = s.get(PAGE + "?see=big")[2]
    light("looking surprised", s, 2, "?see=big")
    check("in 100</b> that the name is yours" in page and "Leave now" in page, "it says how likely they are to be named")
    sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) VALUES (2, 'inside_jobs_1', 1)")          # the medal for the first pays too
    was = num("SELECT money FROM users WHERE userid = 2")
    out = together(srv, {"do": "leave", "seq": seq(), "see": "big"}, "?see=big")
    got = num("SELECT money FROM users WHERE userid = 2") - was
    check(sum("Rich, and gone" in titles(b) for b in out) == 1 and got == round(53000 * 4 * .8, -1) and one("SELECT job FROM users WHERE userid = 2") == "0", "eight logins leaving with it: paid once, and out of a job", (got, [titles(b) for b in out]))
    check(num("SELECT COUNT(*) FROM v4_insider_jobs WHERE userid = 2") == 1 and "Rich, and gone" in s.get(PAGE + "?see=big")[2], "and it is remembered")
    # an old tab, with one more shift done since: the button says no, and the page says how it ended
    yard = one("SELECT jID FROM jobs WHERE jNAME = 'Harbour Yard'")
    ends = []
    for _ in range(8):
        sql("UPDATE v4_insider SET rest = 0, talk = 0, plan = '' WHERE userid = 2")
        sql(f"UPDATE users SET job = {yard}, jobrank = (SELECT jFIRST FROM jobs WHERE jID = {yard}), jail = 0, hospital = 0 WHERE userid = 2")
        s.get("/job.php")
        sql("UPDATE v4_career SET here = 9, standing = 100, barred = 0 WHERE userid = 2")
        s.get(PAGE)
        s.form(PAGE, {"do": "begin", "seq": seq(), "see": "big"}, PAGE + "?see=big")
        alter(step="after", took=100, left=0, last=True, you=55, night_at=int(num("SELECT UNIX_TIMESTAMP()")))
        t = token(s)
        sql("UPDATE v4_career SET total = total + 1 WHERE userid = 2")
        jobs = num("SELECT COUNT(*) FROM v4_insider_jobs WHERE userid = 2")
        page = s.get(PAGE, {"do": "spot", "n": 1, "verf": t})[2]
        how = one("SELECT how FROM v4_insider_jobs WHERE userid = 2 ORDER BY id DESC LIMIT 1")
        want = {"stay": "Rich, and still employed", "sacked": "Shown the door", "court": "A hand on your shoulder"}[how]
        ends.append((num("SELECT COUNT(*) FROM v4_insider_jobs WHERE userid = 2") - jobs == 1 and plan() == {} and titles(page).count(want) == 1 and ("Not now" in titles(page)) == (how != "stay") and fine(page), how, titles(page)))
    check(all(x[0] for x in ends), "an old tab pressed after the last shift: one verdict, and the page tells it", ends)
    for t in ("seq", "n", "k", "do", "how"):
        (code, _, page), _ = s.form(PAGE, {"do": "ready", t: "'\"><b>x"})
        if code != 200 or not fine(page) or "<b>x" in page:
            check(False, "nonsense in " + t, code)


def main():
    port = int(os.environ.get("MCC_TEST_PORT", "8870"))
    with Server(port) as srv:
        s, other = Session(srv.base), Session(srv.base)
        ok, _ = s.login("player1", "playerpass1")
        check(ok, "player1 is in")
        s.get("/index.php")
        other.login("player2", "playerpass2")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # nothing pays or heals while we count
        sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_insider_due'")
        if num("SELECT COUNT(*) FROM jobs WHERE jNAME = 'Harbour Yard'") == 0:
            subprocess.run(["php", "tests/v4/careers_engine.php", "--city"], cwd=ROOT, capture_output=True, text=True)
        pages(srv, s, other)
        stairs(srv, s, other)
        big(srv, s)
        for cmd in (["tests/v4/insider_engine.php"], ["tools/dev/insider_sim.php", "--n=20"]):
            r = subprocess.run(["php", *cmd], cwd=ROOT, capture_output=True, text=True)
            print(r.stdout if "engine" in cmd[0] or r.returncode else "", end="")
            check(r.returncode == 0 and "Warning" not in r.stdout, f"{cmd[0]} is happy", (r.stdout + r.stderr)[-900:])
    print(f"\n{failed} failed." if failed else "\nEverything passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
