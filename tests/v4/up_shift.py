#!/usr/bin/env python3
"""Something to do at a post, over HTTP: one a day however it is pressed, what it does to the worker at once and to the company at night, who may not, and the owner saying thank you once. The sums are in up_shift_engine.php."""
import gzip
import json
import os
import re
import subprocess
import sys
import threading
import traceback

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
DAY = "FLOOR(UNIX_TIMESTAMP() / 86400)"
FIRM = 77
POST = "/firms.php?t=post"
CREW = f"/business.php?f={FIRM}&t=crew"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return float(one(q) or 0)


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(nothing said)"


def field(body, name):
    m = re.search(rf"name='{name}' value='([^']*)'", body)
    return m.group(1) if m else ""


def clean(body):
    return not re.search(r"\b(Warning|Notice|Deprecated|Fatal error)\b:|Critical Error|\{(hand|boss|firm|thing|goods|many|one|place)\}", body)


def queries(body):
    m = re.search(r"(\d+) queries", body)
    return int(m.group(1)) if m else 999


def ways(body):
    """what the forms of today's matter would send"""
    return [dict(re.findall(r"type='hidden' name='(\w+)' value='([^']*)'", f)) for f in re.findall(r"<form[^>]*way-form.*?</form>", body, re.S)]


def together(calls):
    gate, out = threading.Barrier(len(calls)), [None] * len(calls)

    def go(i, s, page, post):
        gate.wait()
        out[i] = said(s.get(page, post)[2])
    ts = [threading.Thread(target=go, args=(i, *c)) for i, c in enumerate(calls)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def state(**changes):
    st = json.loads(bytes.fromhex(one(f"SELECT HEX(st) FROM v4_firms WHERE id = {FIRM}")).decode() or "{}")
    st.update(changes)
    sql(f"UPDATE v4_firms SET st = 0x{json.dumps(st).encode().hex()} WHERE id = {FIRM}")


def fresh():
    for t in ("v4_firms", "v4_firm_staff", "v4_firm_turns", "v4_firm_skill", "v4_firm_asks", "v4_firm_log", "v4_firm_owed", "v4_firm_books", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, level = 20, jail = 0, hospital = 0 WHERE userid IN (2, 3, 4)")
    sql("UPDATE userstats SET labour = 200, IQ = 40, strength = 100, agility = 100, guard = 100 WHERE userid IN (2, 3, 4)")
    for fid, owner in ((FIRM, 2), (FIRM + 1, 1)):
        sql(f"INSERT INTO v4_firms (id, owner, class, kind, name, city, opened, till, day, tended, st, size, rep, cond) VALUES ({fid}, {owner}, 1, 'garage', 'Bay {fid}', 1, UNIX_TIMESTAMP() - 864000, 90000, {DAY} - 1, {DAY}, '', 2, 500, 800)")
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {FIRM}, 'mechanic', 1500, UNIX_TIMESTAMP() - 172800), (4, {FIRM}, 'desk', 1200, UNIX_TIMESTAMP() - 172800)")


def before(uid, post, want):
    """put somebody in front of a matter whose choices are like this: g a gamble, s one that teaches the trade, n neither. Returns the place of that choice"""
    out = subprocess.run(["php", "tests/v4/up_shift_engine.php", "key", str(uid), "garage", post, "0"], cwd=ROOT, capture_output=True, text=True).stdout
    for line in out.splitlines():
        i, _, how = line.split()
        if want in how.split(","):
            sql(f"UPDATE v4_firm_staff SET since = UNIX_TIMESTAMP() - {i} * 86400 WHERE userid = {uid}")
            return how.split(",").index(want)
    raise AssertionError("nothing like that: " + out[:300])


def worker(srv, boss, all_, desk):
    s = all_[0]
    pick = before(3, "mechanic", "s")
    s.get(POST)                                    # the first page of the day draws the bench, the weather and the rest of it
    body = s.get(POST)[2]
    w = ways(body)
    check(clean(body) and 2 <= len(w) <= 3 and "One a day, if you like" in body and "class='time-card'" in body and "class='does'" in body, "the post shows what has come up, the ways to go with their reasons, and the card", w)
    check(queries(body) <= 24, "and does not ask the database too much", queries(body))
    check("Something has come up there today" in s.get("/job.php")[2] or num("SELECT job FROM users WHERE userid = 3") == 0, "the city job knows that there is something at the post")
    check("Something has come up at your post" in s.get(CREW)[2], "and so does the company, from where a worker stands")
    ver = num(f"SELECT ver FROM v4_firms WHERE id = {FIRM}")
    s.get(POST, dict(w[0], verf=""))
    s.get(POST, dict(w[0], verf="0" * 32))
    bad = []
    for change in ({"n": 9}, {"n": 3}, {"k": "zz"}, {"k": "a99"}, {"x": int(w[0]["x"]) - 1}, {"x": int(w[0]["x"]) + 1}):
        bad.append(said(s.get(POST, dict(w[0], verf=ways(s.get(POST)[2])[0]["verf"], **change))[2]))
    check(num("SELECT COUNT(*) FROM v4_firm_turns") == 0, "without a token, or with another day, another matter or a choice that is not there, nothing happens", bad)
    till, purse = num(f"SELECT till FROM v4_firms WHERE id = {FIRM}"), num("SELECT money FROM users WHERE userid = 3")
    out = together([(x, POST, ways(x.get(POST)[2])[pick]) for x in all_])
    row = sql("SELECT pick, does, closed, learned FROM v4_firm_turns WHERE userid = 3")
    check(len(row) == 1 and sum("seen to today already" in o for o in out) == len(all_) - 1, "six logins pressing at once: it is dealt with once", out)
    check(num("SELECT skill FROM v4_firm_skill WHERE userid = 3") == 1 and "+1% of the trade" in row[0][3], "and it taught one percent of the trade, once", row)
    check(num(f"SELECT till FROM v4_firms WHERE id = {FIRM}") == till and num("SELECT money FROM users WHERE userid = 3") == purse, "it paid nobody anything")
    check(num(f"SELECT ver FROM v4_firms WHERE id = {FIRM}") == ver and num(f"SELECT rep * 10000 + cond FROM v4_firms WHERE id = {FIRM}") == 5000800, "the company is as it was until the books close, and the owner's open page is still good")
    body = s.get(POST)[2]
    check("Seen to today" in body and not ways(body) and "class='hole'" in body, "the page says what was done, and has punched the card")

    # leaving and starting again elsewhere is not another go
    tok = lambda x: field(x.get(POST)[2], "verf")                                       # noqa: E731
    s.get(POST, {"do": "leave", "verf": tok(s)})
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {FIRM + 1}, 'mechanic', 1500, UNIX_TIMESTAMP())")
    body = s.get(POST)[2]
    check("It was at another company" in body and not ways(body), "walking out and starting somewhere else does not bring a second one", said(body))
    sql("DELETE FROM v4_firm_staff WHERE userid = 3")
    sql(f"INSERT INTO v4_firm_asks (firm, userid, post, wage, side, at) VALUES ({FIRM}, 3, 'mechanic', 1500, 'invited', 1)")
    page = s.get(POST)[2]
    out = said(s.get("/firms.php", {"do": "accept", "n": one("SELECT id FROM v4_firm_asks WHERE userid = 3"), "x": 1500, "verf": field(page, "verf")})[2])
    check(num(f"SELECT turn_day FROM v4_firm_staff WHERE userid = 3 AND firm = {FIRM}") == num(f"SELECT {DAY}") and "Something has come up at your post" not in s.get(CREW)[2], "and hired back on the same day, nothing says that there is", out)
    sql("DELETE FROM v4_firm_staff WHERE userid = 3")
    body = s.get(POST)[2]
    check(clean(body) and "You have no post" in body, "somebody without a post is told so")
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {FIRM}, 'mechanic', 1500, UNIX_TIMESTAMP() - 172800)")

    # a gamble, and what stops it
    pick = before(4, "desk", "g")
    body = desk.get(POST)[2]
    m = re.search(r"<b>(\d+)%</b> comes off", body)
    check(m and 10 <= int(m.group(1)) <= 90 and "If not:" in body, "a gamble has its chance and its cost on the button")
    w = ways(body)[pick]
    state(shut=2)
    shut = desk.get(POST)[2]
    check("closed by order" in shut and not ways(shut) and "closed by order" in said(desk.get(POST, w | {"verf": tok(desk)})[2]), "nothing comes up behind doors that are closed by order")
    check("Something has come up at your post" not in desk.get(CREW)[2], "and nothing anywhere says that it has")
    state(shut=0, strike=1, thread={"key": "strike", "n": 1, "until": 99999, "day": 1, "says": {"4": ["picket", 0, "player3", 0, 0]}})
    check("in front with the others" in said(desk.get(POST, w | {"verf": tok(desk)})[2]), "nor for whoever is standing in front of them")
    state(strike=0, thread=None)
    sql(f"UPDATE v4_firms SET state = 'quiet' WHERE id = {FIRM}")
    check(clean(desk.get(POST)[2]) and "shutters" in said(desk.get(POST, w | {"verf": tok(desk)})[2]), "nor behind shutters")
    sql(f"UPDATE v4_firms SET state = 'open' WHERE id = {FIRM}")
    desk.get(POST, w | {"verf": tok(desk)})
    check(num("SELECT won FROM v4_firm_turns WHERE userid = 4") in (0, 1) and num("SELECT COUNT(*) FROM v4_firm_turns WHERE userid = 4") == 1, "and open again it is played, and comes off or does not")

    # leaving and choosing at the same moment
    sql("DELETE FROM v4_firm_turns")
    w = ways(s.get(POST)[2])[0]
    out = together([(all_[1], POST, w | {"verf": tok(all_[1])}), (s, POST, {"do": "leave", "verf": tok(s)})])
    check(num("SELECT COUNT(*) FROM v4_firm_staff WHERE userid = 3") == 0 and num("SELECT COUNT(*) FROM v4_firm_turns WHERE userid = 3") <= 1 and all("nothing said" not in o for o in out), "walking out and choosing at the same moment: both are answered, and they are gone", out)

    # whoever knows it all is taught the other thing
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {FIRM}, 'mechanic', 1500, UNIX_TIMESTAMP())")
    sql("DELETE FROM v4_firm_turns")
    sql("UPDATE v4_firm_skill SET skill = 100 WHERE userid = 3")
    pick = before(3, "mechanic", "s")
    was = num("SELECT labour FROM userstats WHERE userid = 3")
    s.get(POST, ways(s.get(POST)[2])[pick])
    more = num("SELECT labour FROM userstats WHERE userid = 3") - was
    check(0 < more < 40 and num("SELECT skill FROM v4_firm_skill WHERE userid = 3") == 100, "somebody who knows the whole trade has part of a lesson instead", more)


def night(srv, boss, all_, desk):
    fresh()
    sql(f"""INSERT INTO v4_firm_turns (userid, day, firm, kind, post, what, pick, won, does, mate, at) VALUES (3, {DAY} - 1, {FIRM}, 'garage', 'mechanic', 'k2', 0, -1, 'C2 M t', 'Nell Gant', 1), (4, {DAY} - 1, {FIRM}, 'garage', 'desk', 'a10', 1, 1, 'T2', 'Nell Gant', 2),
        (1, {DAY} - 1, {FIRM + 1}, 'garage', 'desk', 'a10', 1, 1, 'T2', 'Nell Gant', 2)""")
    sql(f"UPDATE v4_firms SET day = {DAY} - 2 WHERE id = {FIRM}")
    ready = [(x, POST, None) for x in all_[:4]] + [(boss, CREW, None), (desk, POST, None)]
    together(ready)
    rows = dict((r[0], r[1:]) for r in sql(f"SELECT userid, counted, closed FROM v4_firm_turns WHERE firm = {FIRM}"))
    check(rows == {"3": ["C2 M t", "1"], "4": ["", "1"]}, "the night takes what everybody did together, three points at most, and closes it once however many look in", rows)
    note = sql(f"SELECT text FROM v4_firm_log WHERE firm = {FIRM} AND text LIKE 'Seen to by your people%'")
    check(len(note) == 1 and "player2: place in much better shape, happier crew, trade -1%" in note[0][0] and "player3" not in note[0][0], "the diary says who, and what it was worth", note)
    check(num(f"SELECT closed FROM v4_firm_turns WHERE firm = {FIRM + 1}") == 0, "somebody else's company is not in it")
    body = desk.get(POST)[2]
    check(clean(body) and "It made no difference to the books" in body, "and a worker is told honestly when it did not count")

    # closed by order after somebody had seen to it: it is not in the books, and the page does not pretend
    fresh()
    sql(f"INSERT INTO v4_firm_turns (userid, day, firm, kind, post, what, pick, won, does, mate, at) VALUES (4, {DAY} - 1, {FIRM}, 'garage', 'desk', 'a10', 1, 1, 'T2', 'Nell Gant', 2), (3, {DAY}, {FIRM}, 'garage', 'mechanic', 'a10', 1, 1, 'T2', 'Nell Gant', 2)")
    sql(f"UPDATE v4_firms SET day = {DAY} - 2 WHERE id = {FIRM}")
    state(shut=3)
    body = desk.get(POST)[2]
    check(num("SELECT closed FROM v4_firm_turns WHERE userid = 4") == 0 and "did not trade that night" in body and "did not trade that night" in boss.get(CREW)[2] and "The doors have closed since" in all_[0].get(POST)[2], "what was seen to before the doors were closed by order is not counted, and the page says so")

    # an owner who was deleted, and a full house of fifteen with a week behind each of them
    sql("UPDATE users SET userid = 90002 WHERE userid = 2")
    state(shut=0)
    body = desk.get(POST)[2]
    sql("UPDATE users SET userid = 2 WHERE userid = 90002")
    check(clean(body) and len(ways(body)) >= 2, "a company whose owner is no longer in the city still has something for whoever works there")
    fresh()
    sql("DELETE FROM v4_firm_staff")
    copy = "".join(f"UPDATE c SET userid = {90010 + i}, username = 'crew{i}', login_name = 'crew{i}'; INSERT INTO users SELECT * FROM c; UPDATE d SET userid = {90010 + i}; INSERT INTO userstats SELECT * FROM d; " for i in range(15))
    sql("CREATE TEMPORARY TABLE c SELECT * FROM users WHERE userid = 4; CREATE TEMPORARY TABLE d SELECT * FROM userstats WHERE userid = 4; " + copy)
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) SELECT userid, {FIRM}, 'mechanic', 1500, 1700000000 FROM users WHERE userid >= 90010")
    for d in range(7):
        sql(f"INSERT INTO v4_firm_turns (userid, day, firm, kind, post, what, pick, won, does, mate, at) SELECT userid, {DAY} - {d}, {FIRM}, 'garage', 'mechanic', 'a{d}', 0, 1, 'T2', 'Nell Gant', 1 FROM v4_firm_staff")
    boss.get(CREW)
    page = boss.get(CREW)[2]
    many = int(num("SELECT COUNT(*) FROM v4_firm_staff"))
    check(many == 15 and page.count("Thank them for") == many and queries(page) <= 24 and len(gzip.compress(page.encode("latin-1", "replace"))) <= 24000, "a full house fits the owner's page, and any of them can be thanked", (many, page.count("Thank them for"), queries(page)))
    fresh()
    for t in ("users", "userstats"):
        sql(f"DELETE FROM {t} WHERE userid >= 90010")
    sql(f"INSERT INTO v4_firm_turns (userid, day, firm, kind, post, what, pick, won, does, mate, thanks, at) VALUES (3, {DAY} - 90, {FIRM}, 'garage', 'mechanic', 'k9', 7, -1, 'C', '', 1, 1), (4, {DAY} - 3, {FIRM}, 'gone', 'desk', 'x1', 0, -1, 'C', '', 0, 1)")
    check(clean(desk.get(POST)[2]) and "Saw to something" in desk.get(POST)[2] and clean(boss.get(CREW)[2]), "a line that is not in the book any more breaks no page")


def thanks(srv, boss, all_, desk):
    fresh()
    sql(f"""INSERT INTO v4_firm_turns (userid, day, firm, kind, post, what, pick, won, does, mate, at) VALUES (3, {DAY}, {FIRM}, 'garage', 'mechanic', 'k2', 0, -1, 'C2 M t', 'Nell Gant', 1), (4, {DAY} - 1, {FIRM}, 'garage', 'desk', 'a10', 1, 1, 'T2', 'Nell Gant', 2),
        (4, {DAY} - 8, {FIRM}, 'garage', 'desk', 'a10', 1, 1, 'T2', 'Nell Gant', 2)""")
    page = boss.get(CREW)[2]
    check(clean(page) and "Who saw to what" in page and "Sawdust, and all hands" in page and "With $750 from the till" in page and queries(page) <= 24, "the owner sees who did what, and can say thank you", queries(page))
    day = int(one(f"SELECT {DAY}"))
    form = lambda x, who=3, d=day, k="purse": {"do": "thank", "f": FIRM, "t": "crew", "v": field(x.get(CREW)[2], "v"), "verf": field(x.get(CREW)[2], "verf"), "n": who, "x": d, "k": k}      # noqa: E731
    out = said(boss.get(CREW, form(boss, 4, day - 8))[2])
    check("nothing there to thank" in out and num("SELECT SUM(thanks) FROM v4_firm_turns") == 0, "what is more than a week old is past thanking for", out)
    sql(f"UPDATE v4_firms SET manager = 4 WHERE id = {FIRM}")
    out = said(desk.get(CREW, form(desk, 4, day - 1))[2])
    check("for the owner" in out and num("SELECT SUM(thanks) FROM v4_firm_turns") == 0 and "Thank them for" not in desk.get(CREW)[2], "a manager sees the rack, and cannot thank anybody, themselves least of all", out)
    sql(f"UPDATE v4_firms SET manager = 0 WHERE id = {FIRM}")
    sql(f"INSERT INTO v4_firm_owed (firm, userid, amount) VALUES ({FIRM}, 3, 100)")
    check("Those come first" in said(boss.get(CREW, form(boss))[2]), "no purse while wages are owed")
    sql("DELETE FROM v4_firm_owed")
    sql(f"UPDATE v4_firms SET till = 3000 WHERE id = {FIRM}")
    check("The till has tonight" in said(boss.get(CREW, form(boss))[2]), "nor out of tonight's wages")
    sql(f"UPDATE v4_firms SET till = 90000 WHERE id = {FIRM}")
    sql("UPDATE v4_firm_staff SET wage = 6000 WHERE userid = 3")
    check("as high as anybody may be paid" in said(boss.get(CREW, form(boss))[2]) and "With $750" not in boss.get(CREW)[2], "nor on top of the highest wage there is")
    sql("UPDATE v4_firm_staff SET wage = 1500 WHERE userid = 3")
    owners = [boss] + [Session(srv.base) for _ in range(4)]
    [x.login("player1", "playerpass1") for x in owners[1:]]
    out = together([(x, CREW, form(x)) for x in owners])
    got = [num("SELECT money FROM users WHERE userid = 3"), num(f"SELECT till FROM v4_firms WHERE id = {FIRM}"), num(f"SELECT wages FROM v4_firm_books WHERE firm = {FIRM}"), num("SELECT SUM(thanks) FROM v4_firm_turns"), num("SELECT COUNT(*) FROM events WHERE evUSER = 3")]
    check(got == [100750, 89250, 750, 2, 1], "five logins thanking at once: one purse, from the till, in the books as wages, and one word of it", (got, out))
    out = said(boss.get(CREW, form(boss, 4, day - 1, "word"))[2])
    check("thanked somebody today" in out and num("SELECT SUM(thanks) FROM v4_firm_turns WHERE userid = 4") == 0, "one person a day", out)
    state(thanked=day - 1)
    out = said(boss.get(CREW, form(boss, 3))[2])
    check("nothing there to thank" in out and num("SELECT money FROM users WHERE userid = 3") == 100750, "and once for each thing", out)
    boss.get(CREW, form(boss, 4, day - 1, "word"))
    check(num("SELECT thanks FROM v4_firm_turns WHERE userid = 4 AND thanks > 0") == 1 and num("SELECT money FROM users WHERE userid = 4") == 100000 and num(f"SELECT till FROM v4_firms WHERE id = {FIRM}") == 89250, "a word costs nothing and is on the card")
    check("class='st'" in desk.get(POST)[2] and "The owner thanked you" in desk.get(POST)[2], "where whoever earned it can see it")
    sql("DELETE FROM v4_firm_staff WHERE userid = 4")
    sql(f"INSERT INTO v4_firm_asks (firm, userid, post, wage, side, at) VALUES ({FIRM}, 4, 'desk', 1200, 'asks', 1)")
    page = boss.get(CREW)[2]
    check("Thanked once for their work" in page and "Bay" in page and clean(page), "and so can an owner they ask for a post")
    sql(f"UPDATE v4_firm_turns SET thanks = 0 WHERE userid = 4 AND day = {DAY} - 1")
    state(thanked=0)
    out = said(boss.get(CREW, form(boss, 4, day - 1))[2])
    check("do not work here any more" in out and num("SELECT money FROM users WHERE userid = 4") == 100000, "no purse for somebody who has gone", out)
    other = Session(srv.base)
    other.login("admin", "adminpass1")
    v = field(other.get(f"/business.php?f={FIRM + 1}&t=crew")[2], "v")
    out = said(other.get(CREW, {"do": "thank", "f": FIRM, "t": "crew", "v": v, "verf": field(other.get(f"/business.php?f={FIRM + 1}&t=crew")[2], "verf"), "n": 4, "x": day - 1, "k": "word"})[2])
    check(num(f"SELECT thanks FROM v4_firm_turns WHERE userid = 4 AND day = {DAY} - 1") == 0, "nobody thanks people for somebody else", out)

    name = one("SELECT username FROM users WHERE userid = 2")
    sql("UPDATE users SET username = 'O<i>x' WHERE userid = 2")
    sql(f"UPDATE v4_firms SET name = 'A <i>& B' WHERE id = {FIRM}")
    sql("DELETE FROM v4_firm_turns")
    bad = []
    order = subprocess.run(["php", "tests/v4/up_shift_engine.php", "key", "3", "garage", "mechanic", "0"], cwd=ROOT, capture_output=True, text=True).stdout.splitlines()
    for line in order:
        sql(f"UPDATE v4_firm_staff SET since = UNIX_TIMESTAMP() - {line.split()[0]} * 86400 WHERE userid = 3")
        body = all_[0].get(POST)[2]
        if not clean(body) or "<i>x" in body or "<i>&" in body or len(ways(body)) < 2:
            bad.append(line)
    check(not bad and len(order) >= 31, "every one of them stands on the page, whatever the owner and the company are called", bad)
    sql(f"UPDATE users SET username = '{name}' WHERE userid = 2")


def main():
    r = subprocess.run(["php", "tests/v4/up_shift_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print(r.stdout.rstrip())
    check(r.returncode == 0, "the sums of it hold", r.stderr[-400:])
    with Server(int(os.environ.get("MCC_TEST_PORT", 9450))) as srv:
        boss, desk = Session(srv.base), Session(srv.base)
        check(boss.login("player1", "playerpass1")[0] and desk.login("player3", "playerpass3")[0], "an owner and somebody on the desk log in")
        boss.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        all_ = [Session(srv.base) for _ in range(6)]
        [s.login("player2", "playerpass2") for s in all_]
        fresh()
        for part in (worker, night, thanks):
            try:
                part(srv, boss, all_, desk)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e) + " at line " + ", ".join(str(x.lineno) for x in traceback.extract_tb(e.__traceback__)))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
