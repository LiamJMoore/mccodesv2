#!/usr/bin/env python3
"""City Hall with somebody to beat, and great works built by many hands: the sums (up_ballot_engine.php), then the pages, and several logins at once.

    python3 tests/v4/up_ballot.py

Needs a fresh game from tools/dev/setup.php. The week of the election is moved by changing the weeks in the database, so it does not matter which day it is.
"""
import datetime
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def setting(name, value):
    sql(f"UPDATE settings SET conf_value = '{value}' WHERE conf_name = '{name}'")


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "nothing was said"


def act(s, page, **post):
    return said(s.get(page, {**post, "verf": token(s.get(page)[2])})[2])


def together(sessions, page, posts):
    """every login has a good token of its own, and all of them press at the same moment"""
    tokens = [token(s.get(page)[2]) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t, post):
        gate.wait()
        out.append(said(s.get(page, {**post, "verf": t})[2]))
    threads = [threading.Thread(target=go, args=x) for x in zip(sessions, tokens, posts)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def engine(*args):
    return subprocess.run(["php", os.path.join(ROOT, "tests", "v4", "up_ballot_engine.php"), ROOT, *map(str, args)], capture_output=True, text=True, cwd=ROOT)


def weeks():
    today = datetime.datetime.now(datetime.timezone.utc).date()
    monday = today + datetime.timedelta(days=7 - today.weekday())
    return "%d-W%02d" % today.isocalendar()[:2], "%d-W%02d" % monday.isocalendar()[:2]


def standing(page):
    return re.findall(r"name='folk' value='(\w+)'", page)


def poster(week, uid, city, policy="wage"):
    sql(f"INSERT INTO v4_hall_candidates (week, userid, city, pledge, policy, deposit, at) VALUES ('{week}', {uid}, {city}, 'Drains', '{policy}', 25000, {uid})")


def election(p1, p2, p3, same):
    now, nxt = weeks()
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_hall_new'") == nxt, "a game with no posters up has the new rules from the next election")

    # ---- one that had begun before
    setting("engine_hall_new", "9999-W01")
    poster(nxt, 3, 1)
    page = p1.get("/cityhall.php")[2]
    check(standing(page) == [] and "class='crowds'" not in page and "by the rules it began with" in page and "Vote for player2" in page, "an election that was running already goes on without characters or crowds, and says so")
    check("not on the ballot" in act(p1, "/cityhall.php", do="vote", folk="mags") and num("SELECT COUNT(*) FROM v4_hall_votes") == 0, "nobody can vote for one, whatever they send")
    sql("DELETE FROM v4_hall_candidates")

    # ---- one of the new sort
    setting("engine_hall_new", "2020-W01")
    page = p1.get("/cityhall.php")[2]
    both = standing(page)
    check(len(both) == 2 and "Vote for" in page and page.count("not a player") == 2 and page.count("<div class='placard'>") == 4, "with nobody standing, two of the city's own do, marked as what they are, before four crowds", both)
    check("at the count, " not in page, "and the count is hidden until you have voted")
    poster(nxt, 3, 1)
    page = p1.get("/cityhall.php")[2]
    left = standing(page)
    check(len(left) == 1 and "has stepped back" in page, "a player stands, and one of them steps back", left)
    gone = [x for x in both if x not in left][0]
    check("stepped back" in act(p1, "/cityhall.php", do="vote", folk=gone), "whoever has stepped back cannot be voted for")
    check("not on the ballot" in act(p1, "/cityhall.php", do="vote", folk="solly") and "not on the ballot" in act(p1, "/cityhall.php", do="vote", folk="' OR 1"), "nor somebody from another city, nor nobody at all")
    out = together(same, "/cityhall.php", [{"do": "vote", "folk": left[0]} if i % 2 else {"do": "vote", "for": 3} for i in range(6)])
    check(sum("in the box" in x for x in out) == 1 and num("SELECT COUNT(*) FROM v4_hall_votes") == 1, "six votes from one player at once, for a character and a player: one is counted", out)
    page = p1.get("/cityhall.php")[2]
    check("at the count, " in page and "Your vote" in page and "1 voter" in page, "and now the count shows")
    sql("DELETE FROM v4_hall_votes")
    check("in the box" in act(p1, "/cityhall.php", do="vote", folk=left[0]) and num("SELECT candidate FROM v4_hall_votes") < 0 and num(f"SELECT warm FROM v4_souls_known WHERE userid = 2 AND who = '{left[0]}'") > 0,
          "a vote for a character is a vote like another, and they hear about it")

    # ---- the crowds: a day's worth, however many at once
    sql("DELETE FROM v4_hall_favour")
    day = int(time.time()) // 86400 * 86400 + 43200
    jobs = [subprocess.Popen(["php", os.path.join(ROOT, "tests", "v4", "up_ballot_engine.php"), ROOT, "favour", "1", "heists", str(day)]) for _ in range(4)]
    [j.wait() for j in jobs]
    check(sql("SELECT crowd, pts, today FROM v4_hall_favour") == [["night", "8", "8"]], "four things done for a crowd at once, worth twenty: eight count, which is the most in a day", sql("SELECT * FROM v4_hall_favour"))
    sql("UPDATE v4_hall_favour SET day = '2020-01-01', pts = 30")
    engine("favour", 1, "heists", day)
    engine("favour", 2, "heists", day)
    check(sql("SELECT city, crowd, pts, today FROM v4_hall_favour ORDER BY city") == [["1", "night", "35", "5"]], "the next day there is room again, and only crowds that city has take notice", sql("SELECT * FROM v4_hall_favour"))
    sql("DELETE FROM v4_hall_favour")
    crime = one("SELECT crimeID FROM crimes ORDER BY crimeBRAVE, crimeID LIMIT 1")
    for _ in range(12):
        sql("UPDATE users SET brave = maxbrave, jail = 0, hospital = 0 WHERE userid = 2")
        p1.get(f"/docrime.php?c={crime}", {"verf": token(p1.get("/criminal.php")[2])})
        if num("SELECT COUNT(*) FROM v4_hall_favour"):
            break
    did = num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'crimes'")
    check(num("SELECT COALESCE(SUM(pts), 0) FROM v4_hall_favour WHERE crowd = 'night'") == min(8, did), "a crime that comes off is noticed by the night people", (did, sql("SELECT * FROM v4_hall_favour")))

    # ---- the count: player1 has two crowds in the first city, player3 has a vote and nothing else in the third, and nobody plays in the rest
    sql("UPDATE users SET jail = 0, hospital = 0, money = 100000")
    for t in ("candidates", "votes", "favour", "terms", "works"):
        sql(f"DELETE FROM v4_hall_{t}")
    poster(now, 2, 1)
    poster(now, 4, 3)
    sql(f"INSERT INTO v4_hall_votes VALUES ('{now}', 2, 1, 2, 1), ('{now}', 4, 3, 4, 1)")
    sql(f"INSERT INTO v4_hall_favour (week, city, crowd, userid, pts, today, day) VALUES ('{now}', 1, 'docks', 2, 56, 8, '2020-01-01'), ('{now}', 1, 'night', 2, 56, 8, '2020-01-01')")
    sql("UPDATE v4_hall_fund SET balance = 300000, taxed = 0, gifts = 0")
    sql("UPDATE v4_hall_fund SET balance = 1000 WHERE city = 3")
    setting("engine_hall_week", "2020-W01")
    gate = threading.Barrier(len(same))

    def load(s):
        gate.wait()
        s.get("/index.php")
    threads = [threading.Thread(target=load, args=(s,)) for s in same]
    [t.start() for t in threads]
    [t.join() for t in threads]
    t = sql("SELECT userid, soul, policy, votes, turnout, score, outof, backed FROM v4_hall_terms WHERE city = 1")
    check(t == [["2", "", "wage", "1", "1", "7", "11", "docks,night"]], "six page loads on Monday: a vote and two crowds beat the character, and it is counted once", t)
    check(money() == 125000 and money(4) == 125000, "both had a tenth of the count, so both deposits come back once", (money(), money(4)))
    t = sql("SELECT userid, soul <> '', score FROM v4_hall_terms WHERE city = 3")
    check(t == [["0", "1", "8"]] and num("SELECT COUNT(*) FROM events WHERE evUSER = 4 AND evTEXT LIKE 'You lost. 3 of 11 at the count%'") == 1, "one player's own vote does not win a city, and they are told by how much", t)
    check(num("SELECT COUNT(*) FROM v4_hall_terms WHERE soul <> '' AND userid = 0 AND tax = 0 AND policy = promise AND policy <> 'steady'") == num("SELECT COUNT(*) FROM cities") - 1 == num("SELECT COUNT(*) FROM v4_hall_terms") - 1, "everywhere else a character has the office, with a policy and no cut")
    check(num("SELECT COUNT(*) FROM v4_hall_works WHERE city = 2 AND userid = 0") == 1 and num("SELECT COUNT(*) FROM v4_hall_works WHERE city IN (1, 3)") == 0 and num("SELECT COUNT(*) FROM v4_hall_fund WHERE city = 2 AND spent > 0 AND balance + spent = 300000") == 1 and num("SELECT balance FROM v4_hall_fund WHERE city = 3") == 26000,
          "each signs for one public work, paid from the fund, and not where the fund cannot pay", sql("SELECT city, balance, spent FROM v4_hall_fund"))
    page = p2.get("/cityhall.php?city=2")[2]
    soul = one("SELECT soul FROM v4_hall_terms WHERE city = 2")
    check("Don of " in page and "at the count" in page and "The caretaker</h4>" not in page and "Only the Don" in act(p2, "/cityhall.php?city=2", do="tax", tax=5), "the page says who, and nobody else has the desk")
    pay = {"wage": "job_pay", "curfew": "hospital_time", "school": "exp_gain", "fights": "gym_gain"}[one("SELECT policy FROM v4_hall_terms WHERE city = 2")]
    sql("UPDATE users SET location = 2 WHERE userid > 1")
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; ob_start(); require 'engine/boot.php'; ob_end_clean(); echo hall_bonus(3, $argv[2]) > 0 ? 'yes' : 'no';", "--", ROOT, pay], capture_output=True, text=True, cwd=ROOT).stdout
    check(r == "yes", "their policy works on everybody in the city, as a Don's does", (soul, pay, r))
    for s in (p1, p2, p3):
        last = act(s, "/cityhall.php?city=2", do="recall")
    check("The Don is out" in last and num("SELECT ousted FROM v4_hall_terms WHERE city = 2") > 0 and "The caretaker" in p1.get("/cityhall.php?city=2")[2], "three names put a character out like anybody else", last)
    sql("UPDATE v4_hall_terms SET closed = 1, week = '2020-W05' WHERE city = 3")
    check("Thrown out" not in p1.get("/cityhall.php?city=3")[2] and "Kept their word" in p1.get("/cityhall.php?city=3")[2], "and they hang on the stairs with the others")
    sql("UPDATE users SET location = 1")


def works(p1, p2, p3, same, admin):
    page = "/works.php"
    sql("UPDATE users SET level = 3, money = 100000, energy = 100, maxenergy = 100, jail = 0, hospital = 0 WHERE userid > 1")
    out = together(same, page, [{"do": "found", "kind": "fountain", "as": "me", "builder": "firm"}] * 6)
    check(sum("ground is broken" in x for x in out) == 1 and money() == 92800 and sql("SELECT site, size, raised FROM v4_works") == [["corner", "100", "7200"]], "a level 3 player starts a fountain, once, for $7,200", (out, money()))
    check("below level 15" in act(p1, page, do="found", kind="statue", **{"as": "me"}, builder="firm") and money() == 92800, "a statue wants level 15 in a small city")
    f = num("SELECT id FROM v4_works")

    # ---- shifts
    sql("DELETE FROM v4_hall_favour")
    out = together(same, page, [{"do": "shift", "work": f, "done": 0}] * 6)
    check(sum("A shift done" in x for x in out) == 1 and num("SELECT energy FROM users WHERE userid = 2") == 95 and money() == 92800 and sql(f"SELECT raised, hands FROM v4_works WHERE id = {f}") == [["9700", "2500"]], "one shift sent from six logins at once is one shift: five energy, and no money either way", out)
    check(sql("SELECT crowd, pts FROM v4_hall_favour WHERE userid = 2 ORDER BY crowd") == [["docks", "2"], ["homes", "2"]], "and the dockers and the tenants noticed", sql("SELECT * FROM v4_hall_favour"))
    for i in (1, 2, 3):
        act(p1, page, do="shift", work=f, done=i)
    check("done your 4" in act(p1, page, do="shift", work=f, done=4) and num("SELECT energy FROM users WHERE userid = 2") == 80 and "4 of 4 done today" in p1.get(page)[2], "four a day is all")
    sql("UPDATE users SET energy = 4 WHERE userid = 3")
    check("do not have it" in act(p2, page, do="shift", work=f, done=0) and num("SELECT COUNT(*) FROM v4_work_shifts WHERE userid = 3") == 0, "and it takes the energy")
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    check("have to be in" in act(p2, page + "?city=2", do="shift", work=f, done=0), "and being there")
    sql("UPDATE users SET location = 1, energy = 100 WHERE userid = 3")

    # ---- materials
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    for name, qty, buy in (("Bag of Nails", 50, 120), ("Old Newspaper", 9, 100)):
        sql(f"SET sql_mode = ''; INSERT INTO items (itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable) SELECT 1, '{name}', '', {buy}, 40, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM items WHERE itmname = '{name}')")
        sql(f"UPDATE items SET itmbuyprice = {buy} WHERE itmname = '{name}'")
        sql(f"INSERT INTO inventory (inv_userid, inv_itemid, inv_qty) SELECT 2, MIN(itmid), {qty} FROM items WHERE itmname = '{name}'")
    nails, paper = one("SELECT MIN(itmid) FROM items WHERE itmname = 'Bag of Nails'"), one("SELECT MIN(itmid) FROM items WHERE itmname = 'Old Newspaper'")
    left = lambda i: num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid = {i}")  # noqa: E731
    was = num(f"SELECT raised FROM v4_works WHERE id = {f}")
    out = together(same, page, [{"do": "bring", "work": f, "what": f"{nails}:50", "qty": 20}] * 6)
    check(sum("Signed for" in x for x in out) == 1 and left(nails) == 30 and num(f"SELECT raised FROM v4_works WHERE id = {f}") == was + 2400, "twenty bags of nails handed over from six logins at once are twenty bags, at what a shop asks", (left(nails), out))
    check("no use" in act(p1, page, do="bring", work=f, what=f"{paper}:9", qty=1) and "between 1 and 30" in act(p1, page, do="bring", work=f, what=f"{nails}:30", qty=31) and "Nothing was taken" in act(p1, page, do="bring", work=f, what=f"{nails}:30", qty=-5) and left(nails) == 30 and left(paper) == 9,
          "newspaper is no use to a builder, and you cannot give more than you have, or less than one")

    # ---- the stage ends with a shift
    sql(f"UPDATE v4_works SET raised = 71000 WHERE id = {f}")
    check("A shift done" in act(p2, page, do="shift", work=f, done=0) and sql(f"SELECT state, raised FROM v4_works WHERE id = {f}") == [["building", "72000"]] and num("SELECT total FROM v4_work_givers WHERE userid = 3") == 1000, "a last shift does what is left and no more, and the builders start", sql("SELECT * FROM v4_works"))
    sql(f"UPDATE v4_works SET state = 'raising' WHERE id = {f}")
    held = token(p2.get(page)[2])                 # a page left open since before the builders came
    sql(f"UPDATE v4_works SET state = 'building' WHERE id = {f}")
    check("rather you stood" in said(p2.get(page, {"do": "shift", "work": f, "done": 1, "verf": held})[2]) and num("SELECT n FROM v4_work_shifts WHERE userid = 3") == 1, "who want no more hands until the next stage")
    sql(f"UPDATE v4_works SET until = 1, trouble = '' WHERE id = {f}")
    setting("engine_works_due", 1)
    p3.get("/index.php")
    check(sql(f"SELECT state, stage, raised, hands FROM v4_works WHERE id = {f}") == [["raising", "2", "0", "0"]], "the next stage starts from nothing")
    sql(f"UPDATE v4_works SET state = 'building', stage = 3, until = 1 WHERE id = {f}")
    setting("engine_works_due", 1)
    p3.get("/index.php")
    page_now = p3.get(page)[2]
    check("w=fountain4" in p3.get("/index.php")[2] and "Built by" in page_now and "4 shifts" in page_now and "player2" in page_now, "it opens, it stands in the skyline, and everybody who worked on it is on the brass")

    # ---- the size of a city
    sql("UPDATE users SET level = 15, money = 5000000 WHERE userid IN (2, 3)")
    check("ground is broken" in act(p1, page, do="found", kind="statue", **{"as": "city"}, builder="firm") and money() == 5000000 - 60000, "in a small city a statue is $2,000,000, and $60,000 breaks the ground", money())
    s = num("SELECT id FROM v4_works WHERE kind = 'statue'")
    sql("SET sql_mode = ''; INSERT INTO users (username, userpass, login_name, email, level, user_level, laston, signedup) SELECT CONCAT('crowd', seq), '', CONCAT('crowd', seq), '', 1, 1, UNIX_TIMESTAMP(), 1 FROM seq_1_to_120")
    now = p1.get(page)[2]
    check("$45,000,000" not in now and "$350,000,000" in now and "of $600,000 for this stage" in now, "when a hundred play, a new bridge is full price, and the statue is what it was on the day it was begun")
    check("below level 40" in act(p1, page, do="found", kind="bridge", **{"as": "me"}, builder="firm"), "and it takes level 40 to start one again")
    sql("DELETE FROM users WHERE username LIKE 'crowd%'")

    # ---- hands do half of it at the most
    sql(f"UPDATE v4_works SET hands = 299000, raised = 359000 WHERE id = {s}")
    sql("UPDATE v4_work_shifts SET n = 0")
    act(p2, page, do="shift", work=s, done=0)
    check(sql(f"SELECT hands, raised FROM v4_works WHERE id = {s}") == [["300000", "360000"]] and "all that hands can do" in act(p2, page, do="shift", work=s, done=1), "half of a large work's stage can be done by hand, and the rest has to be paid for")
    act(p1, page, do="give", work=s, amount=5000)
    act(p1, page, do="bring", work=s, what=f"{nails}:30", qty=10)
    sql(f"UPDATE v4_works SET state = 'open', stage = 3, kept = 5, shut = 1 WHERE id = {s}")
    was = money()
    act(p1, page, do="keep", work=s, kept=5)
    check(was - money() == 10000, "a week of its upkeep is a tenth too", was - money())
    sql(f"UPDATE v4_works SET state = 'raising', stage = 1 WHERE id = {s}")

    # ---- staff
    gift = lambda kind: num(f"SELECT id FROM v4_work_gifts WHERE work = {s} AND kind = '{kind}' ORDER BY id DESC LIMIT 1")  # noqa: E731
    was = (money(3), left(nails))
    admin.get("/staff_legacy.php")
    act(admin, "/staff_legacy.php", do="refund", id=gift("shift"))
    check(money(3) == was[0] and num(f"SELECT shifts FROM v4_work_givers WHERE work = {s} AND userid = 3") == 0 and num(f"SELECT hands FROM v4_works WHERE id = {s}") == 299000, "staff can cross out a shift, and it is not paid for")
    paid = num(f"SELECT SUM(amount) FROM v4_work_gifts WHERE work = {s} AND gone = 0 AND kind = ''")
    cash = money()
    act(admin, "/staff_legacy.php", do="remove", id=s, sure=1)
    check(money() - cash == paid and left(nails) == was[1] + 10 and num(f"SELECT COUNT(*) FROM v4_works WHERE id = {s}") == 0, "a work taken down gives back money as money and nails as nails", (money() - cash, paid, left(nails)))


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 16400))) as srv:
        def login(n):
            s = Session(srv.base)
            ok, why = s.login(f"player{n}", f"playerpass{n}")
            if not ok:
                raise RuntimeError(why)
            return s
        p1 = login(1)
        p1.get("/index.php")                      # the first page load brings the database up to date
        setting("use_timestamps_over_crons", 0)
        r = engine()
        print(r.stdout, end="")
        check(r.returncode == 0 and "FAIL" not in r.stdout and r.stdout.count("ok  ") >= 18, "the sums hold", r.stderr or r.stdout[-300:])
        p2, p3 = login(2), login(3)
        same = [p1] + [login(1) for _ in range(5)]
        admin = Session(srv.base)
        admin.login("admin", "adminpass1")
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'votes_1', 1 FROM users")
        sql("UPDATE users SET level = 10, money = 100000, signedup = 1, location = 1 WHERE userid > 1")
        election(p1, p2, p3, same)
        works(p1, p2, p3, same, admin)
        srv.log.flush()
        bad = [x for x in open(srv.log.name, encoding="latin-1") if re.search(r"PHP (Warning|Notice|Deprecated|Fatal|Parse)|LMCodes (fault|notice)", x)]
        check(not bad, "no PHP errors were logged", bad[:3])
    print(f"\n{failed} failed" if failed else "\nall good")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
