#!/usr/bin/env python3
"""LMCodes: the wiretap, the owner's room under the city: who may come in, what it shows, that each thing done there is done once and written down once, and that nobody else can tell.
python3 tests/v4/underworld_room.py  (reinstalls the game it is run in, with --world)"""
import gzip
import html
import html.parser
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PAGE = "/staff_under.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def fresh():
    c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    return r


def num(q):
    return int(sql(q)[0][0])


def logged():
    return num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'The underworld:%'")


def token(page):
    return re.search(r"name='verf' value='([^']+)'", page.split("class='ux ")[1]).group(1)


def room(page):
    return page.split("class='ux ")[1].split("</center>")[0]


def said(page):
    m = re.search(r"data-outcome='([a-z]+)'.*?<h4>(.*?)</h4>(?:<p>(.*?)</p>)?", page, re.S)
    return m.groups() if m else ("", "", page[-300:])


def act(s, **post):
    sql("DELETE FROM v4_staff_once")
    return said(s.get(PAGE, dict(post, verf=token(s.get(PAGE + "?at=ties")[2])))[2])


def together(sessions, post):
    sql("DELETE FROM v4_staff_once")
    tokens = [token(s.get(PAGE + "?at=ties")[2]) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t):
        gate.wait()
        out.append(said(s.get(PAGE, dict(post, verf=t))[2]))
    threads = [threading.Thread(target=go, args=x) for x in zip(sessions, tokens)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return sorted(x[0] for x in out), out


class Whole(html.parser.HTMLParser):
    """every tag that opens closes, in order; no id twice; every field has a label"""
    VOID = {"input", "br", "img", "meta", "link", "hr", "wbr"}

    def __init__(self):
        super().__init__()
        self.open, self.bad, self.ids, self.fields, self.labels = [], [], [], [], []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        "id" in a and self.ids.append(a["id"])
        if tag == "label":
            self.labels.append(a.get("for"))
        if tag in ("select", "textarea") or (tag == "input" and a.get("type") != "hidden"):
            self.fields.append(a.get("id"))
        tag in self.VOID or self.open.append(tag)

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)
        tag in self.VOID or self.open.pop()

    def handle_endtag(self, tag):
        if not self.open or self.open.pop() != tag:
            self.bad.append(tag)


def looks(s, when, gang=0, most=34):
    """every part of it as it stands. A staff page asks for eight or so by itself, and for what a part asks see the engine's test"""
    pages, wrong = [], []
    for at in ["", "?at=ties", "?at=law", "?at=book"] + ([f"?at=board&g={gang}"] if gang else []):
        code, _, page = s.get(PAGE + at)
        pages.append(page)
        w = Whole()
        w.feed("<div class='ux " + room(page) if "class='ux " in page else "<x>")
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1")))
        if code != 200 or re.search(r"<b>(Warning|Notice|Fatal error|Deprecated)|Uncaught", page) or w.open or w.bad or len(set(w.ids)) != len(w.ids) or not set(w.fields) <= set(w.labels) or n > most or size > 24000:
            wrong.append((at, code, w.open, w.bad, [i for i in w.ids if w.ids.count(i) > 1], n, size, re.findall(r"<b>(?:Warning|Notice|Fatal error|Deprecated).{0,200}", page)[:2]))
    check(not wrong, f"it stands {when}: every part whole, and none of them asks for much", wrong)
    return pages


fresh()
r = php("tests/v4/underworld_room_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "underworld_room_engine.php passes", r.stderr or r.stdout[-300:])

r = fresh()
check(r.returncode == 0, "a whole world again, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
with Server(int(os.environ.get("MCC_TEST_PORT", 21640))) as srv:
    a, twin, p = Session(srv.base), Session(srv.base), Session(srv.base)
    check(a.login("admin", "adminpass1")[0] and twin.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0], "the owner, twice, and a player")

    print("# the first evening")
    board, ties, law, book = looks(a, "with nobody on the line")
    check("Nobody is on the line" in board and "Nobody has a friend" in ties and "There is no file open" in law and "nothing about that in the book" in book, "and says so")
    check("href='staff_under.php'" in a.get("/staff_residents.php")[2] and "staff_under.php" in a.get("/staff_find.php?q=betrayal")[2], "it is in the staff menu, and the search box finds it")

    r = php("-r", """require 'tests/v4/underworld_base.php'; $g = uw_test_city([[1, 16, 900000], [1, 14, 900000], [2, 12, 900000], [3, 11, 900000]]); $db->exec("DELETE FROM `v4_uw_ties`");
        uw_plan_start($g[0], 'revenge', ['target' => $g[1]], time()); uw_case_add($g[1], 'job', 12, 'Somebody saw a van'); uw_bureau_found(time()); uw_case_open($g[1], time(), 'A quiet word'); uw_hand_cop(uw_case($g[1])['cop'], 'bend', $g[1], 1);
        $db->exec("INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`) VALUES (?, ?, 'friend', 60, 1), (?, ?, 'foe', -70, 1)", [$g[0], $g[2], $g[0], $g[1]]); uw_turn_plan($g[2], $g[0], time() + 90000); uw_ear_plant($g[1], 'law', 0, time());
        $db->exec("UPDATE `gangs` SET `gangNAME` = '&lt;i&gt;Thin&lt;/i&gt; O&#039;Row (residents)' WHERE `gangID` = ?", [$g[3]]); echo implode(' ', $g);""")
    check(re.fullmatch(r"\d+ \d+ \d+ \d+", r.stdout) is not None and not r.stderr, "(an underworld for it)", r.stdout + r.stderr)
    g = [int(x) for x in r.stdout.split()]
    names = [re.sub(r" \(residents\)$", "", x[0]) for x in sql("SELECT gangNAME FROM gangs WHERE gangID IN (%s) ORDER BY gangID" % ",".join(map(str, g[:3])))]
    before = sql("SELECT * FROM users WHERE user_level <> 0 AND userid <> 1") + sql("SELECT * FROM events") + sql("SELECT * FROM userstats WHERE userid = 2")

    print("# who may come in")
    look = "SELECT gang, grip, heir, arms FROM v4_uw_gangs ORDER BY gang"
    was, n = sql(look), logged()
    leaks = [x for at in ("", "?at=ties", "?at=law", "?at=book", f"?at=board&g={g[0]}") for x in [p.get(PAGE + at)[2]] if "class='ux" in x or names[0] in x]
    leaks += [x for post in ({"do": "loose", "gang": g[0]}, {"do": "drop", "gang": g[1]}, {"do": "table"}) for x in [p.get(PAGE, post)[2]] if "class='ux" in x]
    sql("INSERT INTO staff_roles (name, manage_users, view_logs) VALUES ('Clerk', 1, 1); INSERT INTO users_roles (userid, staff_role) VALUES (3, LAST_INSERT_ID()); UPDATE users SET user_level = 2 WHERE userid = 3")
    clerk = Session(srv.base)
    clerk.login("player2", "playerpass2") if not clerk.login("player2", "playerpass1")[0] else None
    page = clerk.get(PAGE)[2] + clerk.get(PAGE, {"do": "loose", "gang": g[0]})[2]
    check(not leaks and was == sql(look) and logged() == n and num("SELECT COUNT(*) FROM v4_uw_cases WHERE ended = 0") == 1, "a player sees none of it and can do none of it", leaks[:1])
    check("Not your department" in page and "class='ux" not in page and "staff_under.php'" not in clerk.get("/staff.php")[2], "nor does staff who are not administrators", page[-600:])
    out = act(a, do="firm", gang=g[0])
    mine = a.get("/staff_logs.php?action=stafflogs")[2]
    theirs = clerk.get("/staff_logs.php?action=stafflogs")[2] + clerk.get("/staff_logs.php?action=stafflogs&q=underworld")[2]
    check(out[0] == "win" and "The underworld:" in mine and "The underworld:" not in theirs, "and the staff log keeps these lines for administrators", (out, re.findall("The underworld:.{80}", theirs)[:1]))
    sql("DELETE FROM users_roles WHERE userid = 3; UPDATE users SET user_level = 1 WHERE userid = 3; UPDATE v4_uw_gangs SET grip = 60")

    print("# what it shows")
    board, ties, law, book, one = looks(a, "with a city in it", g[0])
    plain = lambda x: re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", room(x))))  # noqa: E731
    check(f"{names[2]} will go back on {names[0]}" in plain(board) and "It stands at" in plain(board) and "one of them talks" in plain(board) and room(board).count("class='rim'") == 4 and "class='turn'" in board, "the board: who wants what, who talks, and who will go back on whom", plain(board)[:700])
    check("<i>Thin" not in board + ties + law + book and "&lt;i&gt;Thin&lt;/i&gt;" in board, "a name is written as it is spelt, and never as markup")
    check(f"{names[2]} will go back on it" in plain(ties) and "Not speaking" in plain(ties) and "There is no table laid" in plain(ties), "the lines: friends, foes, and the table")
    check("Somebody saw a van" in law and "A quiet word" in plain(law) and f"Paid by {names[1]}" in plain(law) and "They take envelopes" in plain(law), "the law: a file with all that is in it, and who is paid by whom", plain(law)[:900])
    check("means to go back" in plain(book) or "mean to go back" in plain(book), "and the book has what nobody was told")
    want = {"aim", "help", "spoil", "arm", "firm", "loose", "heir", "coup", "split", "ear", "tip", "apart", "peace"}
    has = set(re.findall(r"name='do' value='([a-z]+)'", one))
    check(want <= has and "warn" not in has and "raid" not in has, "one gang: everything that can be done to it, and nothing that cannot", want ^ has)
    law1 = a.get(PAGE + f"?at=board&g={g[1]}")[2]
    check({"warn", "raid", "drop"} <= set(re.findall(r"name='do' value='([a-z]+)'", law1)) and "on their payroll" in law1, "with a file there is more, and it says what a raid would find", re.findall(r"name='do' value='([a-z]+)'", law1))
    lines = [x for x in re.findall(r"<li class='(\w*)'><time>.*?</li>", a.get(PAGE + "?at=book&kind=hand")[2])]
    check(lines and set(lines) == {"hand"}, "the book can be asked for one kind of thing", lines)
    check(names[2] not in plain(a.get(PAGE + f"?at=book&g={g[3]}&kind=wants")[2]).split("Look it up")[1] and a.get(PAGE + "?at=book&g=x&kind=nonsense&before=-4")[0] == 200, "or for one gang")
    sql("INSERT INTO v4_uw_log (at, kind, line, open, gang, other, city, who, money, staff) SELECT UNIX_TIMESTAMP(), 'wing', CONCAT('Line ', seq, '.'), 0, 0, 0, 0, 0, 0, 0 FROM seq_1_to_150")
    first = a.get(PAGE + "?at=book&kind=cells")[2]
    older = html.unescape(re.search(r"href='(staff_under\.php\?at=book[^']*before=\d+)'", first).group(1))
    second = a.get("/" + older)[2]
    got = [re.findall(r"Line (\d+)\.", x) for x in (first, second)]
    check(got[0] == [str(x) for x in range(150, 90, -1)] and got[1] == [str(x) for x in range(90, 30, -1)], "a page at a time, with nothing left out", got)
    sql("DELETE FROM v4_uw_log WHERE kind = 'wing'")

    print("# what is done, once")
    n, was = logged(), sql(look)
    page = a.get(PAGE, {"do": "loose", "gang": g[0], "verf": "wrong"})[2]
    check(was == sql(look) and logged() == n and "class='ux" in page, "nothing without a good token")
    sql("DELETE FROM v4_staff_once")
    t = token(a.get(PAGE + "?at=ties")[2])
    one = said(a.get(PAGE, {"do": "loose", "gang": g[0], "verf": t})[2])
    sql("DELETE FROM v4_staff_once")
    a.get(PAGE, {"do": "loose", "gang": g[0], "verf": t})
    check(one[0] == "win" and num(f"SELECT grip FROM v4_uw_gangs WHERE gang = {g[0]}") == 45 and logged() == n + 1, "and a token is good for one thing", (one, sql(look)))
    kinds, out = together([a, twin], {"do": "tip", "gang": g[2]})
    check(kinds == ["info", "win"] and logged() == n + 2 and num(f"SELECT COUNT(*) FROM v4_uw_cases WHERE gang = {g[2]}") == 1, "two hands on the telephone at once, and it rings once", out)
    kinds, out = together([a, twin], {"do": "loose", "gang": g[0]})
    check(any("The grip is 30 in a hundred." in x[2] for x in out), "and whoever does it is told what came of it", out)
    check(kinds == ["info", "win"] and num(f"SELECT grip FROM v4_uw_gangs WHERE gang = {g[0]}") == 30 and logged() == n + 3, "nor is anything said twice on the stairs", out)
    kitty = num(f"SELECT kitty FROM v4_resident_gangs WHERE gang = {g[3]}")
    honest = num("SELECT id FROM v4_uw_cops WHERE state = 'on' AND bent = 0 ORDER BY id LIMIT 1")
    kinds, out = together([a, twin], {"do": "cop", "who": honest, "to": f"bend:{g[3]}"})
    check(kinds == ["info", "win"] and kitty - num(f"SELECT kitty FROM v4_resident_gangs WHERE gang = {g[3]}") == num(f"SELECT purse FROM v4_uw_cops WHERE id = {honest}") > 0, "and one envelope is one envelope", out)
    n = logged()
    who = num(f"SELECT userid FROM users WHERE gang = {g[0]} AND userid NOT IN (SELECT gangPRESIDENT FROM gangs) ORDER BY userid LIMIT 1")
    todo = [dict(do="aim", gang=g[3], aim=f"revenge:{g[1]}"), dict(do="help", gang=g[3]), dict(do="spoil", gang=g[3]), dict(do="arm", gang=g[3], to="lent"), dict(do="heir", gang=g[0], who=who), dict(do="coup", gang=g[0], who=who), dict(do="ear", gang=g[3], to="law"),
            dict(do="apart", gang=g[1], other=g[3]), dict(do="peace", gang=g[3], other=g[1], days=14), dict(do="table", city=0), dict(do="clear"), dict(do="warn", gang=g[1]), dict(do="raid", gang=g[1]), dict(do="drop", gang=g[1]), dict(do="cop", who=honest, to="straight"), dict(do="cop", who=honest, to="out")]
    out = [(x["do"], act(a, **x)) for x in todo]
    check(all(o[1][0] == "win" for o in out) and logged() == n + len(todo), "everything else the page can ask for is done, and each is one line in the log", [o for o in out if o[1][0] != "win"] + [logged() - n])
    sql(f"INSERT INTO v4_uw_ties (a, b, kind, trust, since) VALUES ({g[1]}, {g[2]}, 'friend', 60, 1) ON DUPLICATE KEY UPDATE kind = 'friend', trust = 60, turn = 0")
    sql(f"UPDATE v4_resident_gangs SET kitty = 6000000 WHERE gang = {g[1]}; UPDATE users SET money = 40000, jail = 0 WHERE gang = {g[1]}; DELETE FROM gangwars")
    who = num(f"SELECT userid FROM users WHERE gang = {g[1]} AND userid NOT IN (SELECT gangPRESIDENT FROM gangs) ORDER BY userid LIMIT 1")
    out = [act(a, do="betray", gang=g[1], other=g[2]), act(a, do="split", gang=g[1], who=who)]
    check([x[0] for x in out] == ["win", "win"], "and the two that want a friend and a full kitty", out)
    n = logged()
    out = [act(a, **x) for x in (dict(do="nonsense"), dict(do=""), dict(do="tip", gang="x"), dict(do="aim", gang=g[3], aim="gold:1"), dict(do="aim", gang=g[3], aim=""), dict(do="arm", gang=g[3], to="'"), dict(do="ear", gang=g[3], to=""), dict(do="cop", who=0, to="up"), dict(do="heir", gang=g[3], who=2), dict(do="peace", gang=g[3], other=g[3], days=7), dict(do="peace", gang=g[3], other=g[0], days=9999))]
    check(all(x[0] == "info" and x[2] for x in out) and logged() == n, "nonsense is refused, with a reason, and is not worth a line", out)
    looks(a, "after all of that", g[0])

    print("# where a player is")
    sql(f"UPDATE users SET gang = {g[3]} WHERE userid = 3")
    one = a.get(PAGE + f"?at=board&g={g[3]}")[2]
    has = set(re.findall(r"name='do' value='([a-z]+)'", one))
    check("There is a player in it" in one and has <= {"drop"}, "there is nothing to press, and a sentence that says why", has)
    was = sql(look)
    out = [act(a, do=x, gang=g[3], other=g[0], to="lent", days=7) for x in ("firm", "loose", "arm", "tip", "peace", "apart")]
    check(all(x[0] == "info" and "player" in x[2] for x in out) and was == sql(look), "and whoever asks anyway is told", out)
    check("a player is near" in a.get(PAGE)[2], "the board says it as well")
    sql("UPDATE users SET gang = 0 WHERE userid = 3")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    out = act(a, do="firm", gang=g[0])
    check(out[0] == "info" and "standing still" in out[2], "with the residents paused nothing is done", out)
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'")

    print("# what others can see")
    cols = "userid, money, crystals, bankmoney, gang, level, jail, hospital, hp, location, user_level, username"
    now = sql(f"SELECT {cols} FROM users WHERE user_level <> 0 AND userid <> 1")
    names_of = [r[0] for r in sql("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' ORDER BY ORDINAL_POSITION")]
    index = [names_of.index(c.strip()) for c in cols.split(",")]
    then = [[r[i] for i in index] for r in before if len(r) == len(names_of)]
    check(now == then and sql("SELECT * FROM events") == [r for r in before if len(r) == 5], "every player has what they had, and no letter about it", (now, then))
    seen = []
    for x in ("/index.php", "/explore.php", "/cityhall.php", "/power.php", "/residents.php", "/wire.php", "/newspaper.php", "/gangs.php?action=view&ID=" + str(g[0]), "/gangs.php?action=view&ID=" + str(g[1]), "/underworld.php", "/bureau.php"):
        code, _, page = p.get(x)
        text = re.sub(r"<(script|style)\b.*?</\1>", "", page, flags=re.S)
        if re.search(r"staff_under|class='ux|wiretap|your hand|The underworld:|call box|A quiet word|had a hand", text, re.I):
            seen.append((x, code))
    check(not seen, "no page of the game has a door to it, or a word of it", seen)
    lines = [r[0] for r in sql("SELECT line FROM v4_power_log UNION ALL SELECT text FROM v4_wire UNION ALL SELECT gevTEXT FROM gangevents")]
    bad = [x for x in lines if re.search(r"\b(staff|admin\w*|call box|lent|the owner)\b", x, re.I)]
    check(len(lines) > 5 and not bad, "and what the city has read came from the people in it", bad)

for f in ("staff_under.php", "engine/mods/UnderworldRoom.php", "engine/mods/UnderworldHand.php", "css/page/staff_under.css"):
    raw = open(os.path.join(ROOT, f), "rb").read()
    check(all(b < 128 for b in raw), f"{f} is plain letters")
view = open(os.path.join(ROOT, "engine/mods/UnderworldRoom.php")).read()
check(not re.search(r"\b(INSERT|UPDATE|DELETE|REPLACE)\b\s", view) and not re.search(r"->(insert|exec|run|transaction)\(", view), "what shows the room changes nothing in it")
css = open(os.path.join(ROOT, "css/page/staff_under.css")).read()
check("animation:" not in re.sub(r"@media \(prefers-reduced-motion:no-preference\)\{.*?\n\}", "", css, flags=re.S), "and nothing in it moves for whoever asked for less")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
