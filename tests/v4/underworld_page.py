#!/usr/bin/env python3
"""LMCodes: the underworld's page for everybody (underworld.php): empty, new and full; what it shows, what it never shows, what it costs, and the ways to it.
python3 tests/v4/underworld_page.py  (reinstalls the game it is run in, with --world)"""
import gzip
import html.parser
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
ROOMS = ["", "?at=gangs", "?at=sides", "?at=law", "?at=talk"]
BROKEN = re.compile(r"<b>(?:Warning|Notice|Fatal error|Deprecated)|Uncaught|PHP (?:Warning|Notice|Fatal|Deprecated)")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


class Whole(html.parser.HTMLParser):
    """every tag that opens closes, in order, and no id twice"""
    VOID = {"input", "br", "img", "meta", "link", "hr", "wbr"}

    def __init__(self):
        super().__init__()
        self.open, self.bad, self.ids = [], [], []

    def handle_starttag(self, tag, attrs):
        "id" in dict(attrs) and self.ids.append(dict(attrs)["id"])
        tag in self.VOID or self.open.append(tag)

    def handle_startendtag(self, tag, attrs):
        "id" in dict(attrs) and self.ids.append(dict(attrs)["id"])

    def handle_endtag(self, tag):
        if not self.open or self.open.pop() != tag:
            self.bad.append(tag)


def room(page):
    return "<div class='uv " + page.split("<div class='uv ")[1].split('<div class="foot"')[0].split('class="foot"')[0] if "<div class='uv " in page else ""


def text(page):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", room(page))).replace(" ,", ",").replace(" .", ".")


def part(page, title):
    """one section, by its heading"""
    return next((s for s in re.split(r"(?=<section)", room(page)) if f"<h4>{title}</h4>" in s), "")


def looks(s, when, more=()):
    """every room as it stands: whole, and not too dear"""
    pages, wrong = {}, []
    for at in [*ROOMS, *more]:
        code, _, page = s.get("/underworld.php" + at)
        pages[at] = page
        w = Whole()
        body = room(page).split("</center>")[0]
        w.feed(body or "<x>")
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1", "replace")))
        if code != 200 or BROKEN.search(page) or w.bad or len(set(w.ids)) != len(w.ids) or n > 24 or size > 24000 or re.search(r"[^\x00-\x7f]", body):
            wrong.append((at, code, w.open, w.bad, [i for i in w.ids if w.ids.count(i) > 1], n, size, BROKEN.findall(page)[:2]))
    check(not wrong, f"{when}: every room is whole, in 24 queries and 24000 bytes", wrong)
    return pages


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 21700))) as srv:
    p, q = Session(srv.base), Session(srv.base)
    check(p.login("player1", "playerpass1")[0] and q.login("player3", "playerpass3")[0] | q.login("player3", "playerpass1")[0], "two players")
    out = Session(srv.base).get("/underworld.php")
    check("class='uv" not in out[2], "nobody sees it without an account")

    print("# before anything has happened")
    [p.get("/underworld.php" + at) for at in ROOMS]                  # a new game winds a good many clocks
    e = looks(p, "with nobody in it", ("?city=5",))
    check("There is no big one yet" in text(e[""]) and room(e[""]).count(">nobody</text>") == 28 and "Nobody has any influence here" in text(e[""]), "the map is there, and nobody is on it")
    check("Nobody is big enough" in e["?at=gangs"] and "Nobody to fall out with" in e["?at=sides"] and "There is no bureau yet" in e["?at=law"] and "Nobody has said anything" in e["?at=talk"], "and the other rooms say so in their own way")
    check("<h4>Highmere</h4>" in e["?city=5"], "a city can be looked at all the same")

    print("# with something of everything")
    t = php("tests/v4/underworld_page_engine.php")
    check(t.returncode == 0 and t.stdout.startswith("{") and "Warning" not in t.stderr, "a town is made", (t.stdout + t.stderr)[-600:])
    x = json.loads(t.stdout)
    g = x["g"]
    f = looks(p, "with plenty going on", ("?city=1", "?city=3", "?at=talk&p=2", "?at=talk&p=99", "?city=999", "?city=-1", "?at[]=x&city[]=2", "?at=%3Cb%3E&p=x"))
    m, body = text(f[""]), room(f[""])
    check("Two wars are on." in m and f"{x['elder']} has a table laid in Harrow Cross." in m and "Candle Row are on trial." in m and "Your gang leads in one city." in m, "what is on is at the top", m[:500])
    check(all(body.count(f">{n}</text>") == 2 for n in ("54%", "61%", "all of it", "88%")) and body.count(">nobody</text>") == 4 and "aria-label=\"Harrow Cross: Pewter Row lead with 54%\"" in body and "Vesper: Thimble Row have all of it" in body, "the map says who leads and by how much, and who has all of one, in both its shapes")
    check(len(re.findall(r"class='out'", body)) > 20 and len(re.findall(r"class='in'", body)) >= 2, "there is a line where the ground of one gang ends")
    key = part(f[""], "Who holds what")
    check(re.search(r"Pewter Row</a></b><p><a href='underworld.php\?city=1#city'>Harrow Cross</a> 54%, .*?Skerrin</a> 80%, .*?Aldervane</a> 70%", key) and "Vesper</a> <b>all of it</b>" in key, "and so does the list under it", key[:500])
    check("Player One and Sons</a> <b class='uv-you'>Your gang</b>" in key and "Carrow</a> 60%. A gang of players" in key and part(q.get("/underworld.php")[2], "Who holds what").count("The Other Players</a> <b class='uv-you'>") == 1, "a player's own gang is marked, for that player")
    check("The Other Players" in m and "<i>Other</i>" not in f[""], "a name with a tag in it is only a name", re.findall(r".{30}Other.{30}", f[""])[:2])
    one = part(f["?city=1"], "Harrow Cross")
    check("lead here with 54% of the influence, 8 points ahead of" in one and one.count("firms.php?f=") == 8 and "Whistle Garage" in one and "Five shops pay them" in one and "turf.php?city=1" in one, "one city: by how much, and the shops that pay, by name", one[:600])
    all_of = text(f["?city=3"])
    check("Thimble Row have all of Vesper. It has been so since" in all_of and "Gravel Row and Marrow Row pay them by the week" in all_of, "one that is ruled, and what the others do about it", all_of[600:1400])
    pays = part(f[""], "Who pays whom")
    check("5 to Pewter Row, 3 to Lantern Row." in pays and "4 to Thimble Row, 1 to Gravel Row." in pays and pays.count("<i style=") == 22 and "Nobody pays anybody in" in pays, "who pays whom, city by city, a shop at a time")

    gangs = text(f["?at=gangs"])
    check(all(w in gangs for w in ("Not to be moved", "Firm", "Holding", "Loose", "Nearly out of it")) and not re.search(r"\b(92|74|55|31)\b", gangs), "how a boss sits is said in words, and never as a number")
    rumours = json.loads(php("-r", "require 'tests/v4/underworld_base.php'; echo json_encode(array_map(uw_rumour(...), array_values(uw_plans())));").stdout)
    check(len(rumours) == 4 and all(r in gangs for r in rumours) and f["?at=gangs"].count("Nothing is being said about them") == 6, "what is said about what they want, and nothing where nothing is", rumours)

    sides = f["?at=sides"]
    pair = lambda title: re.findall(r"<li class='(?:war|friend|foe|truce)'>.*?ID=(\d+).*?ID=(\d+)", part(sides, title), re.S)
    is_ = lambda *all_: [(str(g[a]), str(g[b])) for a, b in all_]
    check(pair("At war") == is_((0, 1), (8, 9)) and "17<small>to</small>9" in sides and "Player One" not in sides, "the wars with one of them in it, and no war of players", pair("At war"))
    check(pair("Friends") == is_((0, 2), (1, 3)) and "On paper since" in sides and "An understanding since" in sides, "friends, with a paper or without", pair("Friends"))
    check(pair("Not speaking") == is_((2, 3)) and pair("Under a truce") == is_((6, 7)), "two who do not speak, unless there is a war to say so, and a truce until it has run out", (pair("Not speaking"), pair("Under a truce")))
    table = part(sides, "A table is laid")
    check(x["elder"] in table and table.count("<circle") == 7 and "Gravel Row</a> is not coming" in table and "Marrow Row</a> has been asked" in table and "The terms</h5>" not in table and "8,765" not in table and "The table in Saltgate broke up" in sides, "the table: who was asked, who comes, and no terms before they are read")

    law = f["?at=law"]
    files = re.findall(r"<article.*?</article>", law, re.S)
    check(len(files) == 3 and "Day 2 of 3" in files[0] and f"<b>{x['boss']}</b> is charged with the robbery of the Whistle Garage" in files[0] and files[0].count("<circle") == 7 and "Operation Damp Biscuit" in law and "3 sure and 4 not" in law, "the files, the trial day by day with its jury, and what is over", files[:1])
    check(law.count("<li><svg viewBox='0 0 368 66'") == 3 and "Seven residents are on it" in law and "for <a href='gangs.php?action=view&amp;ID=%d'>Pewter Row" % g[0] in law and "Nobody runs it" in law, "three landings, and whoever runs them")
    check(len(re.findall(r"<li><b>(?:Constable|Sergeant|Inspector|Superintendent|Chief) ", law)) == 9 and "Two convictions" in law, "and everybody at the bureau")

    talk = f["?at=talk"]
    said = lambda page: [int(n) for n in re.findall(r"That is number (\d+)", page)]
    check(said(room(talk)) == list(range(69, 39, -1)) and said(room(f["?at=talk&p=2"])) == list(range(39, 9, -1)) and said(room(f["?at=talk&p=99"])) == list(range(9, -1, -1)) and "Page 1 of 3" in talk, "what is being said, the newest first, thirty at a time")
    check(re.search(r"<a href='gangs\.php\?action=view&amp;ID=%d'>Harbour Row</a> have been seen carrying a piano past <a href='gangs\.php\?action=view&amp;ID=%d'>Gravel Row</a>" % (g[9], g[2]), talk), "with the gangs in it as links")

    print("# what is nobody's business")
    everything = "".join(f.values())
    check("ZEBRA" not in everything and "zebra" not in everything.lower(), "nothing that was kept from the city is on any of it", re.findall(r".{60}ZEBRA.{40}", everything)[:3])
    check(not re.search(r"\b(staff|admin|administrator|warrant|informer|bribe|bent|envelope|7,?654)\b", " ".join(text(v) for v in f.values()), re.I), "nor a word about staff, a warrant, an ear or a bent officer")
    view = lambda: ["".join(room(p.get("/underworld.php" + at)[2])) for at in ROOMS]
    was = view()
    check(was == view(), "the page is the same when it is asked for twice")
    for what, do, undo in (
            ("whom a plan is against, where, and why", f"UPDATE v4_uw_plans SET city = 5, target = {g[8]}, score = 90 WHERE gang IN ({g[0]}, {g[1]})", f"UPDATE v4_uw_plans SET city = 2, target = {g[1]}, score = 50"),
            ("that a plan has gone on to its next step", f"UPDATE v4_uw_plans SET stage = stage + 1 WHERE gang IN ({g[0]}, {g[1]})", f"UPDATE v4_uw_plans SET stage = stage - 1 WHERE gang IN ({g[0]}, {g[1]})"),
            ("that somebody means to go back on a friend", f"UPDATE v4_uw_ties SET turn = a, turn_at = 4000000000, trust = trust - 5 WHERE a = {g[1]} AND b = {g[3]}", f"UPDATE v4_uw_ties SET turn = 0, turn_at = 0, trust = trust + 5 WHERE a = {g[1]} AND b = {g[3]}"),
            ("a quiet treaty", f"DELETE FROM v4_uw_ties WHERE a = {g[5]} AND b = {g[9]}", ""),
            ("that there is a warrant", f"UPDATE v4_uw_cases SET stage = 'warrant', evidence = 90 WHERE id = {x['asks']}", f"UPDATE v4_uw_cases SET stage = 'open', evidence = 10 WHERE id = {x['asks']}"),
            ("that there is no warrant any more", f"UPDATE v4_uw_cases SET stage = 'build', evidence = 9 WHERE id = {x['warrant']}", ""),
            ("which officer is paid", f"UPDATE v4_uw_cops SET bent = 0, purse = 0 WHERE id = {x['cop']}", ""),
            ("who talks", "DELETE FROM v4_uw_ears", "")):
        sql(do)
        now = view()
        check(now == was, f"it cannot be told from the page {what}", [ROOMS[i] for i in range(5) if now[i] != was[i]])
        undo and sql(undo)
    check(view() == was, "and it is all as it was")

    print("# odd days")
    sql(f"UPDATE users SET user_level = 1 WHERE userid = (SELECT gangPRESIDENT FROM gangs WHERE gangID = {g[0]})")
    odd = looks(p, "with a player in the chair of one of them")
    check("No resident has the chair just now" in odd["?at=gangs"] and "Not to be moved" not in odd["?at=gangs"], "whose name is not told")
    sql(f"UPDATE users SET user_level = 0 WHERE userid = (SELECT gangPRESIDENT FROM gangs WHERE gangID = {g[0]})")
    sql(f"UPDATE users SET gang = {g[3]} WHERE userid = 2")
    odd = looks(p, "for a player who is in one of theirs")
    check(re.search(r"<ul class='uv-gangs'><li id='g%d'>" % g[3], odd["?at=gangs"]) and "uv-you" in odd["?at=sides"], "it comes first, and is marked")
    sql(f"UPDATE users SET gang = {x['ours']} WHERE userid = 2")
    sql("UPDATE v4_uw_tables SET st = REPLACE(st, '\"stage\":\"ask\"', '\"stage\":\"terms\"') WHERE slot = 'on'")
    terms = part(p.get("/underworld.php?at=sides")[2], "A table is laid")
    check("The terms</h5>" in terms and "8,765" in terms and "is at the table" in terms, "terms that have been read are there to be read")
    # three closed files and four open ones, each with an officer of its own; and two gangs that are not there any more, which the house has not noticed yet
    sql(f"INSERT INTO v4_uw_cases (gang, name, cop, city, stage, began, next, ended, how, st) SELECT {x['theirs']}, CONCAT('Operation ', id), id, 1, 'closed', 5, 0, UNIX_TIMESTAMP() - id, 'dropped', '{{}}' FROM v4_uw_cops WHERE id > 1 ORDER BY id LIMIT 2")
    sql(f"INSERT INTO v4_uw_cases (slot, gang, name, cop, city, stage, began, next, st) VALUES ({g[8]}, {g[8]}, 'Operation Fourth', 1, 1, 'open', 5, 4000000000, '{{}}')")
    sql("SET @n = 0; UPDATE v4_uw_cases SET cop = (@n := @n + 1) WHERE ended = 0 ORDER BY id")
    looks(p, "with as many files as there can be")
    sql(f"DELETE FROM v4_resident_gangs WHERE gang IN ({g[5]}, {g[9]})")
    odd = looks(p, "with one of them gone since this morning")
    check("a gang that has gone" not in text(odd["?at=law"]) and "ID=%d'" % g[5] not in odd["?at=law"] and odd["?at=law"].count("<article") == 3 and "on trial" not in text(odd[""]), "whoever has the number now is not the one before the jury", re.findall(r".{80}that has gone.{40}", odd["?at=law"] + odd[""])[:3])
    sql("INSERT INTO cities (cityname, citydesc, cityminlevel) VALUES ('A <b>', '', 1), ('Long Name upon the Water', '', 1), ('Third', '', 1)")
    odd = looks(p, "with three more cities than anybody drew")
    check(room(odd[""]).count("class='ground'") == 34 and "A <b>" not in odd[""], "they are on the map as well")
    sql("DELETE FROM cities WHERE cityid > 1")
    odd = looks(p, "in a game with one city")
    check(room(odd[""]).count("class='ground'") == 2, "one is enough for a map")

    print("# the ways to it")
    check(all("underworld.php" in p.get(at)[2] for at in ("/power.php", "/turf.php", "/helptutorial.php?q=underworld")) and "t=underworld" in p.get("/underworld.php")[2], "power, territory and the guide lead to it, and it leads to the guide")
    sql("UPDATE users SET level = 5 WHERE userid = 2")
    check("underworld.php" in p.get("/hub.php?at=gang")[2], "and so does the menu")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not BROKEN.search(log), "and nothing went wrong behind the pages", BROKEN.findall(log)[:3])
css = open(os.path.join(ROOT, "css/page/underworld.css"), "rb").read()
check(len(gzip.compress(css)) <= 9000 and css.count(b"{") == css.count(b"}"), "its style is small", len(gzip.compress(css)))
plain = b"".join(open(os.path.join(ROOT, n), "rb").read() for n in ("underworld.php", "engine/mods/UnderworldView.php", "css/page/underworld.css"))
check(not re.search(rb"[^\x00-\x7f]", plain), "and all of it is plain ASCII")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
