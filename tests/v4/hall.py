#!/usr/bin/env python3
"""City Hall and Your Place, through the real pages.

    python3 tests/v4/hall.py

Needs a fresh game from tools/dev/setup.php. The election is moved through its week by changing dates in the database;
everything else is what a player's browser would send.
"""
import datetime
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else ""


def login(srv, n):
    s = Session(srv.base)
    ok, why = s.login(f"player{n}", f"playerpass{n}")
    if not ok:
        raise RuntimeError(f"player{n} cannot log in: {why}")
    return s


def act(s, page, **post):
    """do something the way the page's own form does: fetch it, take its token, post; returns what the page said"""
    _, _, html = s.get("/" + page)
    _, _, out = s.get("/" + page, dict(post, verf=token(html)))
    return said(out)


def together(sessions, page, posts):
    """each session has its own valid token, and all of them post at the same moment"""
    tokens = [token(s.get("/" + page)[2]) for s in sessions]
    if not all(tokens):
        check(False, f"{page}: every login has a token")
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t, post):
        gate.wait()
        out.append(said(s.get("/" + page, dict(post, verf=t))[2]))
    threads = [threading.Thread(target=go, args=(s, t, p)) for s, t, p in zip(sessions, tokens, posts)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def bonus(uid, kind):
    """what the game would add, asked of the engine itself"""
    import subprocess
    from gamelib import ROOT
    code = ("chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; ob_start(); require 'engine/boot.php'; ob_end_clean(); "
            "echo bonus_percent((int)$argv[2], $argv[3]);")
    r = subprocess.run(["php", "-r", code, "--", ROOT, str(uid), kind], capture_output=True, text=True, cwd=ROOT)
    try:
        return int(r.stdout.strip())
    except ValueError:
        return r.stdout + r.stderr


def city_hall(srv, p1, p2, p3, same):
    today = datetime.datetime.now(datetime.timezone.utc).date()
    week = one("SELECT MAX(week) FROM v4_hall_terms")
    monday = today + datetime.timedelta(days=7 - today.weekday())
    nxt = "%d-W%02d" % monday.isocalendar()[:2]
    sunday = today.weekday() == 6
    _, _, page = p1.get("/cityhall.php")
    check("The caretaker" in page and "Business as Usual" in page and num("SELECT COUNT(*) FROM v4_hall_terms WHERE userid = 0") == num("SELECT COUNT(*) FROM cities"),
          "a new game has a caretaker in every city, and an open election")
    check(num("SELECT balance FROM v4_hall_fund WHERE city = 1") == 25000, "the city fund opens with its weekly grant")

    # ---- standing
    good = dict(do="stand", pledge="Fair pay <script>alert(1)</script>", policy="wage")
    check("level 5" in act(p1, "cityhall.php", **good) or sunday, "a level 1 player cannot stand")
    sql("UPDATE users SET level = 10, money = 100000 WHERE userid > 1")
    check("3 days" in act(p1, "cityhall.php", **good) or sunday, "a new account cannot stand")
    check("new in town" in act(p1, "cityhall.php", do="vote", **{"for": 2}), "or vote")
    sql("UPDATE users SET signedup = signedup - 864000 WHERE userid > 1")
    sql("UPDATE users SET money = 24999 WHERE userid = 2")
    check(("$25,000" in act(p1, "cityhall.php", **good) or sunday) and num("SELECT COUNT(*) FROM v4_hall_candidates") == 0 and money() == 24999, "without the deposit there is no poster and nothing is taken")
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    if sunday:
        check("too late" in act(p1, "cityhall.php", **good), "no new posters on a Sunday")
        sql(f"INSERT INTO v4_hall_candidates VALUES ('{nxt}', 2, 1, 'Fair pay <script>alert(1)</script>', 'wage', 25000, 1, 0, ''), ('{nxt}', 3, 1, 'Look away', 'blind', 25000, 2, 0, '')")
        sql("UPDATE users SET money = 75000 WHERE userid IN (2, 3)")
    else:
        check("Pick the policy" in act(p1, "cityhall.php", do="stand", pledge="Hello there", policy="steady") and "Write a pledge" in act(p1, "cityhall.php", do="stand", pledge="  a ", policy="wage"), "a made-up policy or an empty pledge is refused")
        _, _, out = p1.get("/cityhall.php", dict(good, verf="0" * 32))
        check("too long" in said(out) and money() == 100000, "a wrong token does nothing")
        out = together(same, "cityhall.php", [good] * len(same))
        check(sum("poster is up" in x for x in out) == 1 and money() == 75000 and num("SELECT COUNT(*) FROM v4_hall_candidates WHERE userid = 2") == 1, "standing from six logins at once: one poster, one deposit", (out, money()))
        act(p2, "cityhall.php", do="stand", pledge="Look away", policy="blind")
    check(money(3) == 75000, "a second player stands too")
    _, _, page = p3.get("/cityhall.php")
    check("&lt;script&gt;alert(1)" in page and "<script>alert(1)" not in page, "a pledge is shown as the text it is")
    check("class='tally'" not in page and "Vote for player1" in page, "the count is hidden until you have voted")

    # ---- voting
    check("not on the ballot" in act(p3, "cityhall.php", do="vote", **{"for": 4}), "you cannot vote for someone who is not standing")
    sql("UPDATE users SET location = 2 WHERE userid = 4")
    check("not on the ballot" in act(p3, "cityhall.php?city=1", do="vote", **{"for": 2}) and num("SELECT COUNT(*) FROM v4_hall_votes") == 0, "or vote in a city you are not in, whatever the address says")
    sql("UPDATE users SET location = 1 WHERE userid = 4")
    out = together(same, "cityhall.php", [{"do": "vote", "for": 2 + i % 2} for i in range(len(same))])
    check(sum("in the box" in x for x in out) == 1 and num("SELECT COUNT(*) FROM v4_hall_votes WHERE voter = 2") == 1, "six votes from one player at once, for two names: one is counted", out)
    check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'votes_cast'") == 1, "and the counter moves once")
    sql("UPDATE v4_hall_votes SET candidate = 2")
    act(p3, "cityhall.php", do="vote", **{"for": 2})
    check("class='tally'" in p3.get("/cityhall.php")[2] and "Your vote" in p3.get("/cityhall.php")[2], "having voted, you see the count and your own mark on it")

    # ---- the changeover: the election moves back a week, and the first page of the week settles it
    sql(f"UPDATE v4_hall_candidates SET week = '{week}'")
    sql(f"UPDATE v4_hall_votes SET week = '{week}'")
    sql("UPDATE v4_hall_terms SET week = '2020-W01'")
    sql("UPDATE v4_hall_terms SET userid = 4, promise = 'port', policy = 'port', votes = 1, turnout = 1 WHERE city = 2")
    sql("UPDATE v4_hall_fund SET works = 1, taxed = 500, gifts = 200, spent = 100 WHERE city = 2")
    sql("UPDATE settings SET conf_value = '2020-W01' WHERE conf_name = 'engine_hall_week'")
    before = num("SELECT crystals FROM users WHERE userid = 4")
    gate = threading.Barrier(len(same))

    def load(s):
        gate.wait()
        s.get("/index.php")
    threads = [threading.Thread(target=load, args=(s,)) for s in same]
    [t.start() for t in threads]
    [t.join() for t in threads]
    t = sql(f"SELECT userid, policy, votes, turnout FROM v4_hall_terms WHERE city = 1 AND week = '{week}'")
    check(t == [["2", "wage", "2", "2"]], "six page loads at the changeover: the poster with most votes has the office", t)
    check(money() == 100000 and money(3) == 75000, "the winner's deposit comes back once; a poster with no votes loses its own", (money(), money(3)))
    check(num("SELECT balance FROM v4_hall_fund WHERE city = 1") == 75000, "to the city fund, beside one weekly grant", one("SELECT balance FROM v4_hall_fund WHERE city = 1"))
    check(num("SELECT crystals FROM users WHERE userid = 4") == before + 10 and sql("SELECT raised, spent, works, closed FROM v4_hall_terms WHERE city = 2 AND week = '2020-W01'") == [["700", "100", "1", "1"]], "the Don who built something is paid once, and the week is written down")
    check(num(f"SELECT COUNT(*) FROM v4_hall_terms WHERE week = '{week}' AND userid = 0") == 2, "a city where nobody stood has a caretaker")
    check("has not had a Don" not in p1.get("/cityhall.php?city=2")[2] and "Kept their word" in p1.get("/cityhall.php?city=2")[2], "past Dons hang on the stairs")

    check("Don player1 runs it: Fair Wage" in p3.get("/index.php")[2], "the skyline of the city says who runs it")

    # ---- in office
    check(bonus(4, "job_pay") == 10 and bonus(4, "heist_pay") == -8, "the policy helps some and costs others, for everyone in the city", (bonus(4, "job_pay"), bonus(4, "heist_pay")))
    sql("UPDATE users SET location = 2 WHERE userid = 4")
    check(bonus(4, "job_pay") == 0, "and nobody outside it")
    sql("UPDATE users SET location = 1 WHERE userid = 4")
    check("Only the Don" in act(p3, "cityhall.php", do="tax", tax=5) and "Only the Don" in act(p3, "cityhall.php", do="build", work="lamps") and "Only the Don" in act(p3, "cityhall.php", do="decree", policy="port"), "nobody else can sign for anything")
    check("0% to 10%" in act(p1, "cityhall.php", do="tax", tax=50) and "0% to 10%" in act(p1, "cityhall.php", do="tax", tax="x"), "the cut has a ceiling")
    check("5%" in act(p1, "cityhall.php", do="tax", tax=5) and "less than a day" in act(p1, "cityhall.php", do="tax", tax=6) and bonus(4, "crime_pay") == -5, "the Don sets the cut, once a day, and crime pays that much less")
    fund = num("SELECT balance FROM v4_hall_fund WHERE city = 1")
    out = together(same, "cityhall.php", [{"do": "build", "work": "lamps"}] * len(same))
    check(sum("signed and paid" in x for x in out) == 1 and num("SELECT balance FROM v4_hall_fund WHERE city = 1") == fund - 40000 and bonus(4, "hospital_time") == 12, "a public work ordered from six logins at once is paid for once, and serves the city", out)
    check("fund does not hold" in act(p1, "cityhall.php", do="build", work="library") and "not on the list" in act(p1, "cityhall.php", do="build", work="villa"), "the Don cannot spend what is not there, or off the list")
    check("went back" in act(p1, "cityhall.php", do="decree", policy="port") and "already changed" in act(p1, "cityhall.php", do="decree", policy="blind") and "The poster promised" in p3.get("/cityhall.php")[2], "the policy can change once, and the page says so")

    # ---- gifts
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    fund = num("SELECT balance FROM v4_hall_fund WHERE city = 1")
    out = together(same, "cityhall.php", [{"do": "give", "amount": 60000}] * len(same))
    check(money() == 40000 and num("SELECT balance FROM v4_hall_fund WHERE city = 1") == fund + 60000, "one player giving $60,000 of $100,000 from six logins: it leaves once and arrives once", (money(), out))
    act(p1, "cityhall.php", do="give", amount="-500000")
    act(p1, "cityhall.php", do="give", amount="5")
    check(money() == 40000, "odd amounts do nothing")
    sql("UPDATE users SET energy = 0 WHERE userid > 1")
    act(p1, "cityhall.php", do="build", work="feast")
    check([r[0] for r in sql("SELECT energy FROM users WHERE userid > 1 ORDER BY userid")] == ["4", "4", "4"], "a street feast feeds everyone in the city", sql("SELECT energy FROM users"))

    # ---- no confidence: one more name than voted for them, and at least three
    sql("UPDATE v4_hall_terms SET votes = 1 WHERE userid = 2")
    check("against yourself" in act(p1, "cityhall.php", do="recall"), "a Don cannot sign against themself")
    check("You signed" in act(p2, "cityhall.php", do="recall") and "once this week" in act(p2, "cityhall.php", do="recall"), "one name each")
    act(p3, "cityhall.php", do="recall")
    check(num("SELECT ousted FROM v4_hall_terms WHERE userid = 2") == 0, "two names are not enough")
    sql("UPDATE users SET level = 10, signedup = signedup - 864000 WHERE userid = 1")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    check("The Don is out" in act(a, "cityhall.php", do="recall") and num("SELECT ousted FROM v4_hall_terms WHERE userid = 2") > 0 and bonus(4, "heist_pay") == 0, "the third puts the Don out, and the policy with them")
    check("Only the Don" in act(p1, "cityhall.php", do="build", work="legal"), "a Don who is out signs for nothing")


def place(srv, p1, p2, p3, same):
    sql("UPDATE users SET money = 1000000, maxwill = 100, will = 100 WHERE userid = 2")
    _, _, page = p1.get("/home.php")
    check("0 of 2 rooms" in page and page.count("Empty room") == 2, "the first house has two empty rooms")
    out = together(same, "home.php", [{"do": "fit", "kind": "gym", "room": 1 + i % 2} for i in range(len(same))])
    check(sum("fitted" in x for x in out) == 1 and money() == 980000 and num("SELECT COUNT(*) FROM v4_home_fittings") == 1, "a gym fitted from six logins at once, in two rooms: one gym, paid once", (out, money()))
    sql("UPDATE v4_home_fittings SET room = 1")
    check(bonus(2, "gym_gain") == 2, "it helps in the gym")
    check("something in that room" in act(p1, "home.php", do="fit", kind="study", room=1) and "no such room" in act(p1, "home.php", do="fit", kind="study", room=3) and "Nobody sells" in act(p1, "home.php", do="fit", kind="pool", room=2) and money() == 980000,
          "a taken room, a room you do not have, or a fitting that does not exist is refused")
    act(p1, "home.php", do="fit", kind="study", room=2)
    check(bonus(2, "exp_gain") == 0 and "next door is loud" in p1.get("/home.php")[2], "a level 1 study next to the gym does nothing, and the page says why")
    m = money()
    out = together(same, "home.php", [{"do": "upgrade", "kind": "study", "from": 1}] * len(same))
    check(sum("level 2" in x for x in out) == 1 and m - money() == 90000 and bonus(2, "exp_gain") == 1, "an upgrade sent from six logins at once is one level", (out, m - money()))
    check("bigger one" in act(p1, "home.php", do="upgrade", kind="study", **{"from": 2}) and "already" in act(p1, "home.php", do="upgrade", kind="study", **{"from": 1}), "a small house stops at level 2")
    _, _, out = p1.get("/home.php", {"do": "sell", "kind": "gym", "verf": "nope"})
    check("too long" in said(out) and num("SELECT COUNT(*) FROM v4_home_fittings") == 2, "a wrong token sells nothing")

    # ---- a bigger house, a smaller one
    sql("UPDATE users SET maxwill = 250 WHERE userid = 2")
    _, _, page = p1.get("/home.php")
    check("2 of 4 rooms" in page and num("SELECT will FROM v4_home WHERE userid = 2") == 250, "buying a bigger house moves everything along")
    check("moved" in act(p1, "home.php", do="move", kind="study", room=3) and bonus(2, "exp_gain") == 2, "the study moved away from the noise works in full")
    act(p1, "home.php", do="move", kind="study", room=1)
    check(sorted(sql("SELECT kind, room FROM v4_home_fittings WHERE userid = 2")) == [["gym", "3"], ["study", "1"]], "moving into a taken room swaps the two")
    p1.get("/estate.php?sellhouse", {"verf": token(p1.get("/estate.php")[2])})
    check(num("SELECT maxwill FROM users WHERE userid = 2") == 100 and bonus(2, "gym_gain") == 0, "once the house is sold the fittings do nothing, even before you have looked")
    events = num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%in storage%'")
    threads = [threading.Thread(target=s.get, args=("/home.php",)) for s in same]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT COUNT(*) FROM v4_home_fittings WHERE userid = 2 AND room IS NULL") == 2 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%in storage%'") == events + 1 and "In storage" in p1.get("/home.php")[2],
          "they are in storage, whole, and you are told once")
    m = money()
    act(p1, "home.php", do="fit", kind="study", room=1)
    check(m - money() == 12000 and one("SELECT level FROM v4_home_fittings WHERE kind = 'study'") == "2", "fitting one again costs a tenth of its worth and keeps its level", m - money())
    m = money()
    out = together(same, "home.php", [{"do": "sell", "kind": "gym"}] * len(same))
    check(money() - m == 10000 and num("SELECT COUNT(*) FROM v4_home_fittings WHERE kind = 'gym'") == 0, "a fitting sold from six logins at once is paid for once: half of what it cost", out)

    # ---- the safe
    act(p1, "home.php", do="fit", kind="safe", room=2)
    sql("UPDATE users SET money = 20000 WHERE userid = 2")
    out = together(same, "home.php", [{"do": "stash", "way": "in", "amount": 15000}] * len(same))
    check(money() == 5000 and num("SELECT stash FROM v4_home WHERE userid = 2") == 15000, "money put in the safe from six logins at once goes in once", (money(), out))
    sql("UPDATE users SET money = 50000 WHERE userid = 2")
    check("holds $25,000" in act(p1, "home.php", do="stash", way="in", amount=20000) and "still money" in act(p1, "home.php", do="sell", kind="safe"), "it has a limit, and is not sold with money in it")
    act(p1, "home.php", do="store", kind="safe")
    out = together(same, "home.php", [{"do": "stash", "way": "out", "amount": 15000}] * len(same))
    check(money() == 65000 and num("SELECT stash FROM v4_home WHERE userid = 2") == 0, "money comes out once, even from a safe in storage", (money(), out))

    # ---- the garden and the bar
    act(p1, "home.php", do="fit", kind="garden", room=2)
    act(p1, "home.php", do="plant", crop="tobacco")
    check("full" in act(p1, "home.php", do="plant", crop="mint") and "not ready" in act(p1, "home.php", do="pick"), "one crop at a time, and it takes its time")
    sql("UPDATE v4_home SET planted = planted - 72001 WHERE userid = 2")
    m = money()
    out = together(same, "home.php", [{"do": "pick"}] * len(same))
    got = money() - m
    check(875 <= got <= 1625 and sum("Picked" in x for x in out) == 1 and one("SELECT crop FROM v4_home WHERE userid = 2") == "", "a ripe crop picked from six logins at once is sold once, at the day's price", (got, out))
    act(p1, "home.php", do="store", kind="garden")
    act(p1, "home.php", do="fit", kind="bar", room=2)
    sql("UPDATE users SET brave = 0, maxbrave = 50, will = 100 WHERE userid = 2")
    out = together(same, "home.php", [{"do": "pour"}] * len(same))
    check(sql("SELECT brave, will FROM users WHERE userid = 2") == [["6", "80"]], "one drink a day, whoever is asking: brave up, will down", (sql("SELECT brave, will FROM users WHERE userid = 2"), out))

    # ---- living with a spouse
    sql("INSERT INTO v3_spouses (userid, spouse, since, own_will) VALUES (3, 2, 1, 100), (2, 3, 1, NULL)")
    sql("UPDATE v4_home_fittings SET room = NULL WHERE userid = 2")
    sql("INSERT INTO v4_home_fittings VALUES (2, 'radio', 2, 1)")
    check(bonus(3, "jail_time") == bonus(2, "jail_time") == 8, "someone living at their spouse's place has the good of its fittings", (bonus(3, "jail_time"), bonus(2, "jail_time")))
    check("your spouse's place" in p2.get("/home.php")[2], "and their own page says so")
    sql("DELETE FROM v3_spouses")

    # ---- visitors
    _, _, page = p3.get("/home.php?u=2")
    check("player1&rsquo;s place" in page and "Police radio" in page and "Put in storage" not in page and "In storage" not in page, "a visitor sees the rooms and cannot touch them")
    check("not your place" in act(p3, "home.php?u=2", do="sell", kind="radio") and num("SELECT COUNT(*) FROM v4_home_fittings WHERE kind = 'radio'") == 1, "even by asking")
    out = together([p3, login(srv, 3), login(srv, 3)], "home.php?u=2", [{"do": "sign", "text": "<b>Nice</b> place"}] * 3)
    check(sum("signed the book" in x for x in out) == 1 and num("SELECT COUNT(*) FROM v4_home_book") == 1, "a line sent three times at once is written once", out)
    _, _, page = p1.get("/home.php")
    check("&lt;b&gt;Nice&lt;/b&gt; place" in page and "<b>Nice</b>" not in page, "and shown as plain text")
    line = num("SELECT id FROM v4_home_book")
    check("not in your book" in act(p2, "home.php", do="unsign", line=line), "nobody else can tear it out")
    check("Torn out" in act(p1, "home.php", do="unsign", line=line) and "Nice&lt;" not in p1.get("/home.php")[2] and "today" in act(p3, "home.php?u=2", do="sign", text="Again"), "the owner can, and that does not buy the visitor another line")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (2, 3, '')")
    check("not welcome" in act(p2, "home.php?u=2", do="sign", text="Hello"), "someone on your black list cannot sign")
    sql("INSERT INTO v4_home_book (home, author, day, text, at) SELECT 100 + seq, 4, UTC_DATE(), 'x', 1 FROM seq_1_to_4")
    check("5 books" in act(p3, "home.php?u=3", do="sign", text="Hello"), "five lines a day is the limit")
    check("Nobody lives there" in p1.get("/home.php?u=99999")[2], "an address that does not exist says so")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18099))) as srv:
        p1 = login(srv, 1)
        p1.get("/index.php")                      # the first page load brings the database up to date
        p2, p3 = login(srv, 2), login(srv, 3)
        same = [p1] + [login(srv, 1) for _ in range(5)]
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'votes_1', 1 FROM users")       # the first one's medal pays too: had already, so the sums below are the page's own
        city_hall(srv, p1, p2, p3, same)
        place(srv, p1, p2, p3, same)
        srv.log.flush()
        log = open(srv.log.name, encoding="latin-1").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Deprecated|Fatal|Parse)", x)]
        check(not bad, "no PHP errors were logged", bad[:3])
    print(f"\n{failed} FAILED" if failed else "\nCity Hall and Your Place: all good.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
