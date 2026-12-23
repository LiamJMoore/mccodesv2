#!/usr/bin/env python3
"""The trades of the city: a page for each, what a day at a post teaches (once, for a whole day, and only to somebody who is about),
and who made the most of a trade in the last week."""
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
NOW = "UNIX_TIMESTAMP()"
DAY = "FLOOR(UNIX_TIMESTAMP() / 86400)"
TABLES = ["v4_firms", "v4_firm_books", "v4_firm_weeks", "v4_firm_staff", "v4_firm_asks", "v4_firm_owed", "v4_firm_skill", "v4_firm_log", "v4_firm_market", "events"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return float(one(query) or 0)


def php(code):
    return json.loads(subprocess.run(["php", "-r", code], cwd=ROOT, capture_output=True, text=True).stdout)


def fresh():
    for t in TABLES:
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET level = 50, maxenergy = 110, maxwill = 1000, laston = {NOW}, money = 1000000, hospital = 0, jail = 0 WHERE userid IN (2, 3, 4)")
    sql("UPDATE userstats SET strength = 2000, agility = 2000, guard = 2000, labour = 2000, IQ = 200 WHERE userid IN (2, 3, 4)")


def make(owner, kind, cls=1, size=1, behind=1, name="A Place", hiring="", state="open"):
    """a company whose books are `behind` days short"""
    st = subprocess.run(["php", "-r", f"foreach (['FirmKinds', 'FirmMarket', 'FirmDay'] as $f) require \"engine/mods/$f.php\"; echo json_encode(firm_state_new('{kind}', {size}));"], cwd=ROOT, capture_output=True, text=True).stdout
    assert st.startswith("{"), st
    sql(f"INSERT INTO v4_firms (owner, class, kind, name, city, state, opened, till, day, tended, size, hiring, st) VALUES ({owner}, {cls}, '{kind}', '{name}', 1, '{state}', {NOW} - 86400 * 40, 5000000, {DAY} - 1 - {behind}, {DAY}, {size}, '{hiring}', 0x{st.encode().hex()})")
    return int(num("SELECT MAX(id) FROM v4_firms"))


def post(uid, fid, what, days=5):
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES ({uid}, {fid}, '{what}', 1000, ({DAY} - {days}) * 86400 - 60)")


def look(s, page):
    code, _, body = s.get(page)
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body and "<b>Fatal" not in body and "Deprecated" not in body, page + body[-500:]
    return body


def text(body):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body))


def stat(uid, name):
    return num(f"SELECT {name} FROM userstats WHERE userid = {uid}")


def lessons(srv, a, b, c):
    fresh()
    fid = make(2, "garage")
    post(3, fid, "mechanic")
    post(4, fid, "desk")
    owner = sql("SELECT strength, agility, guard, labour, IQ FROM userstats WHERE userid = 2")
    many = []
    for _ in range(5):
        s = Session(srv.base)
        s.login("player2", "playerpass2")
        many.append(s)
    gate = threading.Barrier(len(many))

    def go(s):
        gate.wait()
        s.get("/firms.php?t=post")
    threads = [threading.Thread(target=go, args=(s,)) for s in many]
    [t.start() for t in threads]
    [t.join() for t in threads]
    # one bar of 110 at 1,000 will: 2 * (will + 20) / 150 a session, will falling by two; 6 percent of it for somebody new
    bar = sum(2 * (1000 - 2 * i + 20) / 150 for i in range(110))
    got = stat(3, "labour") - 2000
    check(abs(got - bar * .06) < .02, "a day's lesson is 6 percent of a bar in the gym, once, however many ask", (got, bar * .06))
    iq = stat(4, "IQ") - 200
    check(abs(iq - round(6 * .25 / (1 + 200 / 60), 2)) < .01, "IQ has its own, smaller, rule", iq)
    check([stat(3, k) for k in ("strength", "agility", "guard", "IQ")] == [2000, 2000, 2000, 200] and sql("SELECT strength, agility, guard, labour, IQ FROM userstats WHERE userid = 2") == owner, "only the post's own stat moves, and the owner learns nothing")
    page = text(look(b, "/firms.php?t=post"))
    check("What it teaches you" in page and f"+{got:.1f} Labour last night" in page.replace("+%.0f " % got, f"+{got:.1f} "), "the post says what last night taught", page[page.find("What it teaches"):][:200])
    # three days behind, taken in one go
    sql(f"UPDATE v4_firms SET day = {DAY} - 4 WHERE id = {fid}")
    sql(f"UPDATE v4_firm_staff SET lesson_day = {DAY} - 4, taught = 0, since = {NOW} - 20 * 86400")
    before = stat(3, "labour")
    look(a, f"/business.php?f={fid}")
    check(num(f"SELECT lesson_day FROM v4_firm_staff WHERE userid = 3") == num(f"SELECT {DAY} - 1") and abs(num("SELECT taught FROM v4_firm_staff WHERE userid = 3") - (stat(3, "labour") - before)) < .1 and stat(3, "labour") - before > bar * .17, "three nights behind are three lessons", stat(3, "labour") - before)

    # who does not get one
    def night(uid=3):
        sql(f"UPDATE v4_firms SET day = {DAY} - 2 WHERE id = {fid}")
        had = stat(uid, "labour")
        look(a, f"/business.php?f={fid}")
        assert num(f"SELECT day = {DAY} - 1 FROM v4_firms WHERE id = {fid}") == 1
        return stat(uid, "labour") - had
    check(night() == 0, "a day that has been taught is not taught again, whatever becomes of the books")
    sql(f"UPDATE v4_firm_staff SET lesson_day = 0, since = ({DAY} - 1) * 86400 + 5")
    check(night() == 0, "somebody who came after midnight has to wait for a whole day")
    sql(f"UPDATE v4_firm_staff SET lesson_day = 0, since = ({DAY} - 1) * 86400 - 5")
    check(night() > 0, "somebody who came before it does not")
    sql(f"UPDATE v4_firm_staff SET lesson_day = 0")
    sql(f"UPDATE users SET laston = {NOW} - 6 * 86400 WHERE userid = 3")
    check(night() == 0, "nobody learns while they are away for days")
    sql(f"UPDATE users SET laston = {NOW} WHERE userid = 3")
    st = json.loads(bytes.fromhex(one(f"SELECT HEX(st) FROM v4_firms WHERE id = {fid}")).decode())
    st["shut"] = 1
    sql(f"UPDATE v4_firms SET st = 0x{json.dumps(st).encode().hex()} WHERE id = {fid}")
    check(night() == 0, "nor from a door that was closed by order")
    # walking out and starting again the same day
    sql(f"UPDATE v4_firm_staff SET lesson_day = {DAY} - 1")
    other = make(4, "laundry", behind=0)
    body = look(b, "/firms.php?t=post")
    b.get("/firms.php?t=post", {"do": "leave", "verf": re.search(r"name='verf' value='([^']+)'", body).group(1)})
    sql(f"INSERT INTO v4_firm_asks (firm, userid, post, wage, side, at) VALUES ({other}, 3, 'presser', 500, 'invited', {NOW})")
    body = look(b, "/firms.php?t=post")
    b.get("/firms.php?t=post", {"do": "accept", "n": int(num("SELECT id FROM v4_firm_asks WHERE userid = 3")), "x": 500, "verf": re.search(r"name='verf' value='([^']+)'", body).group(1)})
    check(num("SELECT firm FROM v4_firm_staff WHERE userid = 3") == other and num("SELECT since FROM v4_firm_staff WHERE userid = 3") > num(f"SELECT {NOW} - 60") and num("SELECT lesson_day + taught FROM v4_firm_staff WHERE userid = 3") == 0, "a new post starts from nothing, and from now")
    door = re.search(r"href='(business\.php\?f=\d+&amp;t=crew)'", look(b, "/firms.php?t=post"))
    check(door is not None and "You work here" in text(look(b, "/" + door.group(1).replace("&amp;", "&"))), "and has a way to the others who work there")
    check("Your first lesson comes when" in look(b, "/firms.php?t=post"), "and says when the first lesson comes")


def trades(srv, a, b, c):
    fresh()
    kinds = php("require 'engine/mods/FirmKinds.php'; echo json_encode(array_map(fn ($k) => [$k['name'], $k['price'], array_map(fn ($p) => [$p[0], $p[3]], array_values($k['posts']))], MCC_FIRMS));")
    g = make(2, "garage", size=1, behind=0, hiring="Hands wanted")
    post(3, g, "mechanic")
    make(4, "garage", size=1, behind=0, state="quiet")
    page = look(a, "/firms.php?t=trades")
    check(all(k[0] in page and f"${k[1]:,}" in page for k in kinds.values()) and page.count("t=trades&amp;k=") == len(kinds), "every trade is on the list, with its price")
    row = text(re.search(r"<a href='firms.php\?t=trades&amp;k=garage'>.*?</a>", page, re.S).group(0))
    check("2 places free" in row and "1 open, 1 hiring" in row, "with the places no player holds in the companies that are open", row)
    page = look(b, "/firms.php?t=trades&k=garage")
    free = [text(x).split()[0] for x in re.findall(r"<div class='l-free[^']*'>(.*?)</div>", page, re.S)]
    check(free == ["1", "1"], "and post by post on its own page", free)
    check("Nobody made anything out of this last week" in page and "level 8" in text(page).lower(), "with nobody on the rich list yet, and what level it takes")
    sizes = {}
    for kind, k in kinds.items():
        page = look(a, f"/firms.php?t=trades&k={kind}")
        n = int(re.search(r"class=\"foot\">(\d+) queries", page).group(1)) if "class=\"foot\"" in page else 0
        sizes[kind] = (n, len(gzip.compress(page.encode("latin-1", "replace"))))
        if not all(p[0] in page for p in k[2]) or page.count("a day, to you") != len(k[2]):
            check(False, f"{kind}: every post is there", text(page)[-600:])
    check(max(x[0] for x in sizes.values()) <= 24 and max(x[1] for x in sizes.values()) <= 24000, "all of them open, inside the budget", sizes)
    check(look(a, "/firms.php?t=trades&k=nothing%27").count("t=trades&amp;k=") == len(kinds), "a trade that is not there shows the list")


def rich(srv, a, b, c):
    fresh()
    first = make(2, "brewery", behind=0, name="Good Beer")
    second = make(3, "brewery", behind=0, name="Loud Beer", hiring="Come in")
    bad = make(4, "brewery", behind=0, name="Sour Beer")
    for fid, day, sales, goods in ((first, 1, 987654, 0), (first, 9, 9000000, 0), (second, 1, 9000000, 8400000), (second, 0, 7000000, 0), (bad, 1, 100, 5000)):
        sql(f"INSERT INTO v4_firm_books (firm, day, sales, goods, put, drawn, built) VALUES ({fid}, {DAY} - {day}, {sales}, {goods}, 70000000, 60000000, 1000)")
    page = look(c, "/firms.php?t=trades&k=brewery")
    part = text(page[page.index("id='rich'"):])
    check(part.index("Good Beer") < part.index("Loud Beer") and "Sour Beer" not in part, "ranked by a week's profit, not by sales, today or money put in; a loss is not listed", part[:400])
    check("$980,000" in part and "$600,000" in part and "987,6" not in page and "5,000,000" not in part, "rounded down: nobody's exact books are in the page", part[:400])
    check("Hiring" in part and "4 places free" in part and "of 10" in part, "with their standing, their places and who is hiring", part[:400])
    sql(f"UPDATE v4_firms SET state = 'quiet' WHERE id = {first}")
    part = text(look(c, "/firms.php?t=trades&k=brewery&p=1"))
    check("Good Beer" not in part and "Loud Beer" in part, "a place with its shutters down is off it")
    # more than a page
    sql("DELETE FROM v4_firm_books")
    for i in range(18):                                   # a player has one company of a class, so these are given classes of their own
        sql(f"INSERT INTO v4_firms (owner, class, kind, name, opened, day, tended, st) SELECT 2, {10 + i}, 'stand', 'Stand {i:02d}', 1, {DAY} - 1, {DAY}, st FROM v4_firms WHERE id = {second}")
        sql(f"INSERT INTO v4_firm_books (firm, day, sales) SELECT MAX(id), {DAY} - 2, {1000 + i * 100} FROM v4_firms")
    page, last = look(c, "/firms.php?t=trades&k=stand"), look(c, "/firms.php?t=trades&k=stand&p=2")
    check(page.count("class='r-at'") == 15 and "Page 1 of 2" in text(page) and "Stand 17" in page and last.count("class='r-at'") == 3 and "<b class='r-at'>18</b>" in last and "Stand 00" in last, "fifteen to a page, and the places go on counting", (page.count("r-at"), last.count("r-at"), re.findall(r"Stand \d\d", page), re.findall(r"Stand \d\d", last)))
    look(c, "/firms.php?t=trades&k=stand&p=99999999")
    look(c, "/firms.php?t=trades&k=stand&p=-3")


with Server(int(os.environ.get("MCC_TEST_PORT", 8909))) as srv:
    three = [Session(srv.base) for _ in range(3)]
    check(all(s.login(f"player{i + 1}", f"playerpass{i + 1}")[0] for i, s in enumerate(three)), "three players log in")
    three[0].get("/index.php")
    for part in (lessons, trades, rich):
        part(srv, *three)

print("trades: " + ("all good" if failed == 0 else f"{failed} failed"))
sys.exit(1 if failed else 0)
