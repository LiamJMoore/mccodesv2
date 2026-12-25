#!/usr/bin/env python3
"""LMCodes: how the cities get on, as it looks: nations.php for everybody and staff_nations.php for an administrator, with a stand-in for the five parts that gives every kind of card.
python3 tests/v4/nation_pages.py  (reinstalls the game it is run in, with --world)"""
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
STAND = os.path.join(ROOT, "engine/mods/NationZzTest.php")
PUBLIC = ["", "?city=1", "?city=3", "?city=10", "?a=3&b=9", "?a=1&b=2", "?at=on", "?at=on&part=war", "?at=on&part=laws", "?at=on&part=unrest", "?at=on&part=rising", "?at=on&part=ties", "?at=record"]
STAFF = ["", "?city=1", "?city=3", "?a=3&b=9", "?a=1&b=2", "?at=ties", "?at=war", "?at=laws", "?at=unrest", "?at=rising", "?at=book"]
ODD = ["?city=999", "?city[]=1", "?city=-1", "?a=3&b=3", "?a=3", "?a=3&b=999", "?at=nowhere", "?at[]=war", "?at=on&part=%27%3Cb%3E", "?city=1%27%22%3E", "?a=1%3Cb%3E&b=2"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def num(q):
    return int(sql(q)[0][0])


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


def inside(page):
    """the part that is ours"""
    m = re.search(r"<div class='nx[ '].*", page, re.S)
    if not m:
        return ""
    depth, at = 0, 0
    for t in re.finditer(r"<(/?)div\b", m.group(0)):
        depth += -1 if t.group(1) else 1
        if depth == 0:
            at = t.end()
            break
    return m.group(0)[:at] + ">"


def looks(s, file, asks, when):
    out, wrong = {}, []
    for at in asks:
        code, _, page = s.get(f"/{file}{at}")
        ours = inside(page)
        w = Whole()
        w.feed(ours)
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1")))
        if code != 200 or not ours or re.search(r"<b>(Warning|Notice|Fatal error|Deprecated)|Uncaught|lights went out", page) or w.open or w.bad or len(set(w.ids)) != len(w.ids) or not set(w.fields) <= set(w.labels) or n > 24 or size > 24000:
            wrong.append((at, code, w.open, w.bad[:4], [i for i in w.ids if w.ids.count(i) > 1][:4], n, size))
        out[at] = ours
    check(not wrong, f"{file} {when}: every corner whole, in 24 queries and 24000 bytes", wrong)
    return out


def said(page):
    m = re.search(r"data-outcome='([a-z]+)'.*?<h4>(.*?)</h4>(?:<p>(.*?)</p>)?", page, re.S)
    return m.groups() if m else ("", "", "")


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", inside(page))
    return m.group(1) if m else ""


def post(s, path, data, good=True):
    """sent from the page itself, and read where it leads"""
    code, heads, page = s.get(path, dict(data, **({"verf": token(s.get(path)[2])} if good else {})))
    if code == 303:
        return said(s.get("/" + heads["Location"])[2]), heads["Location"]
    return said(page), page


if os.path.exists(STAND):
    os.unlink(STAND)
c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])

try:
    with Server(int(os.environ.get("MCC_TEST_PORT", 28260))) as srv:
        a, p, q = Session(srv.base), Session(srv.base), Session(srv.base)
        check(a.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0] and q.login("player2", "playerpass2")[0], "the owner and two players")
        a.get("/nations.php")

        print("# before anything has happened, with the parts as they are")
        looks(p, "nations.php", PUBLIC, "on the first day")
        looks(a, "staff_nations.php", STAFF, "on the first day")
        r = php("tests/v4/nation_pages_engine.php", "town")
        check(r.returncode == 0 and "Warning" not in r.stdout + r.stderr, "some history", r.stdout[-400:] + r.stderr[-400:])
        looks(p, "nations.php", PUBLIC, "with history, to a player who is Don")
        looks(q, "nations.php", PUBLIC, "with history, to one who is not")
        looks(a, "staff_nations.php", STAFF, "with history")
        r = php("tests/v4/nation_pages_engine.php", "now")
        now = json.loads(r.stdout) if r.returncode == 0 else [r.stderr]
        check(len(now) == 4 and now[0].endswith(".") and "speaking terms" in now[0] and now[1] <= 2 and now[2] and now[3], "the door in the hub says so in a sentence, for two queries", now)

        print("# with everything going on at once")
        with open(STAND, "w") as f:
            f.write(php("tests/v4/nation_pages_engine.php", "part").stdout)
        mine = looks(p, "nations.php", PUBLIC, "to a player who is Don")
        others = looks(q, "nations.php", PUBLIC, "to a player who is not")
        his = looks(a, "staff_nations.php", STAFF, "for an administrator")
        everything = "".join([*mine.values(), *others.values(), *his.values()])
        check(not re.search(r"<(s|u|b)>(?:rained|cost|of them|coat|soap|war|are)|<i>day|Odo <s>|army\.</?s>|no <s>", everything) and "&lt;b&gt;soap" in mine["?a=3&b=9"] and "&lt;b&gt;are" in mine["?at=record"], "whatever a part says is words, and never markup")
        check("he knows whose" not in "".join([*mine.values(), *others.values()]) and "He settled it" not in mine["?at=record"] and "he knows whose" in his["?at=war"] and "He settled it" in his["?at=book"], "what only the administrator knows is only on his page")
        check("staff_nations" not in "".join([*mine.values(), *others.values()]) and "lever" not in "".join([*mine.values(), *others.values()]), "and no player's page leads there")

        print("# the map says what the list says")
        body = mine[""]
        ring = re.search(r"<svg class='nx-ring'.*?</svg>", body, re.S).group(0)
        drawn = {m: len(re.findall(rf"<path class='m-{m}'", ring)) for m in ("foe", "sour", "warm", "ally")}
        listed = {m: len(re.findall(r"<li>", re.search(rf"m-{m}' viewBox='0 0 18 18'.*?<ul class='nx-pairs'>(.*?)</ul>", body, re.S).group(1))) for m in drawn}
        check(ring.count("?city=") == 14 and drawn == listed == {"foe": 1, "sour": 1, "warm": 1, "ally": 1}, "fourteen cities, and a line for each pair that is on the list", (drawn, listed))
        check(len(re.findall(r"\?a=\d+&amp;b=\d+", body)) == 91, "all ninety-one pairs are there to be opened", len(re.findall(r"\?a=\d+&amp;b=\d+", body)))
        check("class='out'" in ring and "?city=10'" in ring, "a city that has left the union is drawn as one")
        one = mine["?city=3"]
        check(len(re.findall(r"\?a=\d+&amp;b=\d+'><svg", one)) == 13 and "Cold war" in one and "&minus;100" in one, "one city has its thirteen others", len(re.findall(r"\?a=\d+&amp;b=\d+'><svg", one)))
        check("About to do something" in p.get("/nations.php?city=6")[2] and "Has left it" in mine["?city=10"] and ", a player" in mine["?city=1"], "how angry they are, who is in the union, and whose office it is")
        two = mine["?a=3&b=9"]
        weights = [int(x.replace("&minus;", "-").replace("+", "")) for x in re.findall(r"</span><b>([^<]+)</b></li>", two)]
        check(sorted(weights) == [-60, -55] and "<b>&minus;115</b>, and it stops at &minus;100" in two, "two of them have every reason with its weight, and what it comes to", weights)
        check("take anything from you" in p.get("/nations.php")[2], "it says that none of it takes anything from a player")
        broken = [x for x in ODD for f, s in (("nations.php", p), ("staff_nations.php", a)) if not inside(s.get(f"/{f}{x}")[2]) or "'<b>" in s.get(f"/{f}{x}")[2]]
        check(not broken, "an address that makes no sense is the map", broken)

        print("# what is on")
        war = mine["?at=on&part=war"]
        check("class='nx-front'" in war and "class='nx-along'" in mine["?at=on&part=laws"] and "184,000" in war and "Slagworth" in war, "a war has a front, and the rest has a measure")
        check("Vote for it" in war and "Vote for another city" not in war and "Any Don may say this" in war and "Offer war" in war and "Cheer war" in war, "a Don has a Don's words, for that city only")
        no = others["?at=on&part=war"]
        check("Vote for it" not in no and "Any Don" not in no and "Offer war" not in no and "Say a word for peace" in no and "Cheer war" in no, "and nobody else is shown them")
        check("On a page of its own" in mine["?at=on"] and "part=ties" in mine["?at=on"], "what does not fit is a link and not another ten queries")

        print("# what a player says")
        (tone, _, why), to = post(p, "/nations.php?at=on&part=war", {"do": "say", "say": "war_vote", "a": 1, "id": 7, "arg": "yes"})
        check(tone == "win" and "&lt;b&gt;vote" in why and to == "nations.php?at=on&part=war" and num("SELECT COUNT(*) FROM v4_nation_log WHERE line = 'vote:7:yes'") == 1, "it is done, and shown after by the page it was said on", (tone, why, to))
        check(said(p.get("/nations.php?at=on&part=war")[2])[0] == "", "which says so once")
        n = num("SELECT COUNT(*) FROM v4_nation_log")
        no = [post(q, "/nations.php", d)[0][0] for d in ({"do": "say", "say": "war_vote", "a": 1, "id": 7, "arg": "yes"}, {"do": "say", "say": "war_nothing"}, {"do": "say"}, {"do": "say", "say": "war_cheer", "a": 99}, {"do": "say", "say[]": "war_word"})]
        bad = post(q, "/nations.php", {"do": "say", "say": "war_word", "id": 7, "verf": "wrong"}, False)[0][0]
        check(no == ["info"] * 5 and bad == "info" and num("SELECT COUNT(*) FROM v4_nation_log") == n, "nothing comes of what is not theirs to say, of nonsense, or of an old form", (no, bad))
        t = token(p.get("/nations.php")[2])
        p.get("/nations.php", {"do": "say", "say": "war_word", "id": 8, "verf": t})
        p.get("/nations.php", {"do": "say", "say": "war_word", "id": 8, "verf": t})
        check(num("SELECT COUNT(*) FROM v4_nation_log WHERE line = 'word:8:'") == 1, "two clicks are one")

        print("# his page")
        body = his[""]
        cells = re.findall(r"<td class='m-(\w+)( up| down)?'>", body)
        check(len(cells) == 182 and sum(1 for x in cells if x[1]) == 8 and body.count("class='self'") == 14, "every pair is on it from both sides, and what moved is marked", (len(cells), [x for x in cells if x[1]]))
        check(body.count("<svg class='nx-i") == 4 and "From 0 to &minus;100" in body, "what moved since yesterday is said in words")
        page = his["?a=3&b=9"]
        check(page.count("name='way'") >= 5 and "Begin war" in page and "Pass a rumour" not in page, "a pair has the levers that take two, either way round")
        check("no &lt;s&gt;army" in inside(a.get("/staff_nations.php?a=2&b=3")[2]) and "They stopped a minute ago" in his["?at=war"], "and what cannot be done says why")
        check("Pass a rumour" in his["?city=3"] and "Begin war" not in his["?city=3"] and "a player&rsquo;s" in body, "a city has the levers that take one")
        n = num("SELECT COUNT(*) FROM stafflog")
        (tone, title, _), look = post(a, "/staff_nations.php?a=3&b=9", {"do": "pull", "lever": "war_start", "way": "9-3"})
        check("id='look'" in look and "About 300 go &lt;s&gt;." in look and "Slagworth, to Vesper" in look and num("SELECT COUNT(*) FROM v4_nation_log WHERE line LIKE 'start%'") == 0 and num("SELECT COUNT(*) FROM stafflog") == n, "a heavy one is asked twice, and nothing is done by the first")
        (tone, title, why), to = post(a, "/staff_nations.php?a=3&b=9", {"do": "pull", "lever": "war_start", "a": 9, "b": 3, "sure": 1})
        check(tone == "win" and to == "staff_nations.php?a=3&b=9" and sql("SELECT a, b FROM v4_nation_log WHERE line LIKE 'start%'") == [["9", "3"]] and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Nations: Begin war, Slagworth and Vesper%'") == 1, "the second does it, the right way round, with one line in the staff log", (tone, to, sql("SELECT action FROM stafflog ORDER BY id DESC LIMIT 2")))
        no = post(a, "/staff_nations.php?at=war", {"do": "pull", "lever": "war_start", "a": 2, "b": 3})[0], post(a, "/staff_nations.php?at=war", {"do": "pull", "lever": "war_stuck", "id": 7})[0], post(a, "/staff_nations.php", {"do": "pull", "lever": "nothing"})[0], post(a, "/staff_nations.php", {"do": "pull", "lever": "war_start", "way": "3-3", "sure": 1})[0]
        check([x[0] for x in no] == ["info"] * 4 and "&lt;s&gt;army" in no[0][2] and "a minute ago" in no[1][2], "what cannot be done is not", no)
        got = post(a, "/staff_nations.php?at=laws", {"do": "pull", "lever": "laws_gift", "a": 5, "arg": "bad"})
        check(got[0][0] == "win" and num("SELECT COUNT(*) FROM v4_nation_log WHERE a = 5 AND line = 'gift:0:bad'") == 1, "a light one is done at once", got[0])
        sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
        page = inside(a.get("/staff_nations.php?at=war")[2])
        check("standing still" in page and page.count("disabled") >= 3, "while the residents stand still it says so, and nothing can be pressed")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'")

        print("# who may come in")
        n = num("SELECT COUNT(*) FROM v4_nation_log")
        leaks = [x for at in STAFF for x in [p.get(f"/staff_nations.php{at}")[2]] if "nx-staff" in x]
        p.get("/staff_nations.php", {"do": "pull", "lever": "war_gift", "a": 5, "arg": "bad", "verf": token(p.get("/nations.php")[2])})
        sql("INSERT INTO staff_roles (name, manage_users, view_logs) VALUES ('Clerk', 1, 1); INSERT INTO users_roles (userid, staff_role) VALUES (3, LAST_INSERT_ID()); UPDATE users SET user_level = 2 WHERE userid = 3")
        clerk = q.get("/staff_nations.php")[2]
        check(not leaks and "nx-staff" not in clerk and "Not your department" in clerk and num("SELECT COUNT(*) FROM v4_nation_log") == n, "a player sees none of his page and can do none of it, nor can staff who are not administrators")
        check("staff_nations.php" in a.get("/staff_residents.php")[2] and "staff_nations.php" in a.get("/staff_find.php?q=embargo")[2], "it is in the staff menu, and the search box finds it")
        sql("UPDATE users SET level = 5 WHERE userid = 2")
        check("nations.php?city=1" in p.get("/cityhall.php?city=1")[2] and "nations.php'" in p.get("/hub.php?at=people")[2].replace('"', "'") and "Foreign affairs" in p.get("/helptutorial.php?q=embargo+border")[2] + p.get("/helptutorial.php?t=nations")[2], "City Hall, the menu and the guide lead to the public one")
finally:
    if os.path.exists(STAND):
        os.unlink(STAND)

print("# the files")
for f in ("nations.php", "staff_nations.php", "engine/mods/NationView.php", "css/page/nations.css", "css/page/staff_nations.css"):
    text = open(os.path.join(ROOT, f), "rb").read()
    check(all(x < 128 for x in text), f"{f} is plain ASCII")
    if f.endswith(".css"):
        s = text.decode()
        check(s.count("{") == s.count("}") and len(gzip.compress(text)) < 9000 and not re.search(r"font:[^;}]*\b(?:[0-9]|1[0-2])px", s), f"{f} is closed, light, and has no small print")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
