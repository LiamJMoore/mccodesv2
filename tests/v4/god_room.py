#!/usr/bin/env python3
"""LMCodes: the room of The Hand (staff_god.php): who may come in, what it shows, that each thing done there is done once and written down once, and that nobody else ever hears of it.
python3 tests/v4/god_room.py  (reinstalls the game it is run in, with --world)"""
import gzip
import html
import html.parser
import json
import os
import re
import subprocess
import sys
import threading
import time
import urllib.parse

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PAGE = "/staff_god.php"
DOORS = os.path.join(ROOT, "engine", "mods", "ZzTestDoors.php")          # doors of other people's making, for as long as they are tested
INSIDE = "<div class='gd "


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def num(q):
    return int(sql(q)[0][0])


def logged():
    return num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'The Hand:%'")


def room(page):
    return page.split(INSIDE)[1].split("</center>")[0] if INSIDE in page else ""


def plain(text):
    return " ".join(html.unescape(re.sub(r"<[^>]+>", " ", text)).split())


def token(s, at="?at=chosen"):
    for x in (at, "?at=chosen", "?who=%d" % spare[0]):
        m = re.search(r"name='verf' value='([^']+)'", room(s.get(PAGE + x)[2]))
        if m:
            return m.group(1)
    return ""


def said(page):
    m = re.search(r"data-outcome='([a-z]+)'.*?<h4>(.*?)</h4>(?:<p>(.*?)</p>)?", page, re.S)
    return m.groups() if m else ("", "", page[-300:])


def act(s, at="", whole=False, **post):
    page = s.get(PAGE + at, dict(post, verf=token(s)))[2]
    return page if whole else said(page)


def together(sessions, at, post):
    tokens = [token(s) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t):
        gate.wait()
        out.append(said(s.get(PAGE + at, dict(post, verf=t))[2]))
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


FAULT = r"<b>(?:Warning|Notice|Fatal error|Deprecated)|Uncaught|DomainException|Something broke|mysqli"


def looks(s, when, views, most=24):
    """every view as it stands: whole, and within its means"""
    pages, wrong, worst = {}, [], [0, 0]
    for at in views:
        code, _, page = s.get(PAGE + at)
        pages[at] = page
        w = Whole()
        w.feed(INSIDE + room(page) if room(page) else "<x>")
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1")))
        worst = [max(worst[0], n), max(worst[1], size)]
        if code != 200 or re.search(FAULT, page) or w.open or w.bad or len(set(w.ids)) != len(w.ids) or not set(w.fields) <= set(w.labels) or n > most or size > 24000:
            wrong.append((at, code, w.open, w.bad, [i for i in w.ids if w.ids.count(i) > 1], [f for f in w.fields if f not in w.labels], n, size, re.findall(f"(?:{FAULT}).{{0,200}}", page)[:2]))
    check(not wrong, f"the room stands {when}: {len(views)} views, every one whole, {worst[0]} queries (of {most}) and {worst[1]} bytes (of 24000) at most", wrong)
    return pages


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
spare = [1]

try:
    with Server(int(os.environ.get("MCC_TEST_PORT", 21640))) as srv:
        a, twin, p = Session(srv.base), Session(srv.base), Session(srv.base)
        check(a.login("admin", "adminpass1")[0] and twin.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0], "the owner, twice, and a player")

        print("# before anybody lives here")
        a.get(PAGE)                                    # the first page of a day does the day's housekeeping as well
        pages = looks(a, "with nobody in the city", ["", "?at=chosen", "?at=book", "?q=", "?q=anybody", "?who=2", "?who=1", "?act=1"])
        check("Nobody lives here yet" in pages[""] and "Nobody is chosen" in pages["?at=chosen"], "and says so")
        check("staff_god.php" in a.get("/staff_residents.php")[2] and "staff_god.php" in a.get("/staff_find.php?q=hand")[2], "it is in the staff menu, and the search box finds it")

        r = php("tests/v4/god_room_town.php")
        if r.returncode or "{" not in r.stdout:
            check(False, "the town", r.stdout[-900:] + r.stderr)
            sys.exit(1)
        town = json.loads(r.stdout.strip().splitlines()[-1])
        ids, busy, nib = town["ids"], town["busy"], town["nib"]
        spare = ids[200:230]
        check(town["chosen"] and town["live"] >= 35 and all(town["old"]) and all(town["on"][:3]), f"a city of residents, with {town['live']} stories on", town["no"][:6])

        print("# a busy city")
        heavy, fields = town["heavy"], [k for k in town["keys"] if k not in ("bless", "curse")]
        views = ["", "?at=chosen", "?at=book", "?at=book&st=20", "?at=book&st=40", "?at=book&st=900", "?q=T", "?q=Pendlebury", f"?who={busy}", f"?who={nib}", f"?who={town['gone']}", f"?who={ids[0]}", f"?who={ids[40]}", f"?who={ids[60]}", f"?who={ids[143]}", "?who=2", "?who=99999999",
                 *(f"?act={x}" for x in town["old"] + town["on"] if x), "?act=99999999", *(f"?who={spare[0]}&do={k}" for k in fields), f"?who={spare[0]}&do=nope", "?at=nope", "?who[]=1&q[]=2&at[]=3&act[]=4"]
        pages = looks(a, "with all of it going on", views)
        hub, life = room(pages[""]), room(pages[f"?who={busy}"])
        check(plain(hub).count("to go") >= 35 and "The doors" in hub and all(f"href='{x}'" in hub for x in ("staff_strings.php", "staff_harrow.php", "staff_harrow.php?at=desk", "staff_residents.php", "staff_twelve.php")), "the world has every story that is on, and all the doors")
        check(f"?at=chosen'" in hub and "gd-one" in hub, "and the chosen one, on the map and at the top")
        everything = "".join(room(x) for x in pages.values())
        check("&lt;i&gt;Nib&lt;/i&gt; O&#039;Dare" in everything and "<i>Nib" not in everything and "<b>Alder<" not in everything and "Alder" in everything and "& Sons" not in everything, "names are written as they are spelt, and never as markup")
        check(not re.search(r"\(residents?\)", everything), "and nobody is called a resident in brackets, nor any gang", re.findall(r".{60}\(residents?\).{20}", everything)[:3])
        parties = ("The Day Rate", "The Low Lamp", "The Locked Gate", "The Back Door", "The Ninth Bell")
        dons = room(pages[""]).split("gd-cities")[-1]
        check(any(f"<small>{x}<br>" in dons for x in parties) and "--p:#" in dons, "a Don is shown with the party they sit for", plain(dons)[:400])
        check(all(f"id='gd-{g}'" in life for g in ("gift", "trial", "pair", "raise", "idea")) and plain(life).count("On now") >= 3, "a life has five fingers over it, and says what is on now")
        check(f"value='bless'" not in life and "do=curse" not in life and "value='curse'" in life, "there is no button for what is on already")
        check("Buttons" not in life and "A talent" in life, "and what they are good at is known")
        gone = room(pages[f"?who={town['gone']}"])
        check("name='key'" not in gone and "value='choose'" not in gone and "What was done to them" in gone, "whoever has left can be looked at, and nothing more", plain(gone)[:400])
        check(all("no resident" in plain(room(pages[x])) for x in ("?who=2", "?who=99999999")), "a player is not in it at all")
        over, on = room(pages[f"?act={town['old'][0]}"]), room(pages[f"?act={town['on'][0]}"])
        check("How it went" in over and "Before and after" in over and "value='stop'" not in over and over.count("<time>") >= 3, "a story that is over is told, with a before and an after", plain(over)[:500])
        check("How it is going" in on and "value='stop'" in on, "and one that is on can be let go of")
        check("gd-pages" in pages["?at=book"] and pages["?at=book"] != pages["?at=book&st=20"], "the book has pages")

        print("# finding somebody")
        two = room(a.get(PAGE + "?q=Pendlebury")[2])
        check(f"who={ids[124]}'" in two and f"who={ids[125]}'" in two, "by surname")
        check(f"who={ids[7]}'" in room(a.get(PAGE + f"?q=%23{ids[7]}")[2]) and f"who={ids[121]}'" in room(a.get(PAGE + "?q=Twin+Whitlock")[2]) and f"who={ids[122]}'" not in room(a.get(PAGE + "?q=Twin+Whitlock")[2]), "by number, and by the whole name")
        odd = [x for q in ("%", "_", "\\", "'", '"', "<script>", "player1", "admin", "1", "2", "0", "-1", "999999999999", "a" * 300, "\x00", "\xe9") for x in [a.get(PAGE + "?q=" + urllib.parse.quote(q, encoding="latin-1"))[2]] if re.search(FAULT, x) or "<script>" in room(x) or "who=1'" in x or "who=2'" in x or "who=3'" in x]
        check(not odd, "nonsense finds nobody, and neither does a player's name", [plain(room(x))[:200] for x in odd])
        rows = room(a.get(PAGE + "?q=T")[2]).split("Or one of these")[0].count("<li")
        check(rows <= 12, "never more than twelve", rows)

        print("# who may come in")
        before = [sql("SELECT COUNT(*), SUM(ended = 0) FROM v4_god_acts"), sql("SELECT userid FROM v4_god_chosen WHERE slot = 1"), logged()]
        now = lambda: [sql("SELECT COUNT(*), SUM(ended = 0) FROM v4_god_acts"), sql("SELECT userid FROM v4_god_chosen WHERE slot = 1"), logged()]  # noqa: E731
        posts = [{"do": "power", "key": "bless"}, {"do": "power", "key": "poor", "confirm": 1}, {"do": "stop", "act": town["on"][0]}, {"do": "choose"}, {"do": "unchoose"}]
        good = token(a)
        leaks = [x for at in views[:12] for x in [p.get(PAGE + at)[2]] if INSIDE in x] + [x for post in posts for x in [p.get(PAGE + f"?who={spare[1]}", dict(post, verf=good))[2]] if INSIDE in x]
        sql("INSERT INTO staff_roles (name, manage_users, view_logs) VALUES ('Clerk', 1, 1); INSERT INTO users_roles (userid, staff_role) VALUES (3, LAST_INSERT_ID()); UPDATE users SET user_level = 2 WHERE userid = 3")
        clerk = Session(srv.base)
        clerk.login("player2", "playerpass2") if not clerk.login("player2", "playerpass1")[0] else None
        page = clerk.get(PAGE)[2]
        leaks += [x for post in posts for x in [clerk.get(PAGE + f"?who={spare[1]}", dict(post, verf=good))[2]] if INSIDE in x]
        check(not leaks and before == now(), "a player sees none of it and can do none of it", (len(leaks), before, now()))
        check("Not your department" in page and INSIDE not in page and "staff_god.php" not in clerk.get("/staff.php")[2] and "staff_god.php" not in clerk.get("/staff_find.php?q=hand")[2], "nor does staff who are not administrators, and nothing tells them of it", page[-600:])
        sql("INSERT INTO stafflog (user, time, action, ip) VALUES (1, UNIX_TIMESTAMP(), 'Counted the chairs', '127.0.0.1')")
        mine, theirs = a.get("/staff_logs.php?action=stafflogs")[2], "".join(clerk.get("/staff_logs.php?action=stafflogs" + x)[2] for x in ("", "&q=The+Hand%3A", "&q=Hand", "&st=20"))
        check("The Hand:" in mine and "Counted the chairs" in mine and "Counted the chairs" in theirs and "The Hand:" not in re.sub(r"<input[^>]*>", "", theirs), "the staff log keeps its lines for administrators", re.findall(r"The Hand:[^<]*", theirs)[:2])
        sql("DELETE FROM users_roles WHERE userid = 3; UPDATE users SET user_level = 1 WHERE userid = 3")
        out = Session(srv.base)
        leaks = [x for at in views[:12] for x in [out.get(PAGE + at)] if INSIDE in x[2] or x[0] == 200 and "The Hand" in x[2]] + [x for post in posts for x in [out.get(PAGE + f"?who={spare[1]}", dict(post, verf=good))] if INSIDE in x[2]]
        check(not leaks and before == now(), "nor does anybody who has not logged in", leaks[:1])
        for post in posts:
            a.get(PAGE + "?" + urllib.parse.urlencode(dict(post, who=spare[1], verf=token(a))))
        check(before == now(), "and an address does nothing by itself, not even with a good token in it", (before, now()))
        bad = [x for post in posts for v in ("wrong", "") for x in [a.get(PAGE + f"?who={spare[1]}", dict(post, verf=v))[2]] if INSIDE not in x or said(x)[0] == "win"]
        check(not bad and before == now(), "nothing is done without a good token", (before, now()))
        sql("UPDATE v4_god_acts SET ended = began, slot = NULL WHERE ended = 0 AND id > %d" % max(town["on"]))        # room for more

        print("# what is done, once, and written down once")
        n = logged()
        kinds, out = together([a, twin], f"?who={spare[2]}", {"do": "power", "key": "bless"})
        check(kinds == ["info", "win"] and logged() == n + 1 and num(f"SELECT COUNT(*) FROM v4_god_acts WHERE who = {spare[2]}") == 1, "two hands on one life at once, and it is touched once", out)
        story = num(f"SELECT id FROM v4_god_acts WHERE who = {spare[2]}")
        out = act(a, f"?who={spare[2]}", do="power", key="bless")
        check(out[0] == "info" and logged() == n + 1, "and not again while it is on", out)
        kinds, out = together([a, twin], "", {"do": "stop", "act": story})
        check(kinds == ["info", "win"] and logged() == n + 2 and num(f"SELECT ended FROM v4_god_acts WHERE id = {story}") > 0, "it is let go of once", out)
        kinds, out = together([a, twin], f"?who={spare[3]}", {"do": "choose"})
        check(kinds == ["info", "win"] and logged() == n + 3 and num("SELECT userid FROM v4_god_chosen WHERE slot = 1") == spare[3], "somebody else is chosen, once", out)
        looks(a, "with somebody chosen this minute", ["", "?at=chosen"])
        kinds, out = together([a, twin], "?at=chosen", {"do": "unchoose"})
        check(kinds == ["info", "win"] and logged() == n + 4 and num("SELECT COUNT(*) FROM v4_god_chosen WHERE slot = 1") == 0, "and nobody, once", out)
        page = looks(a, "with nobody chosen", ["", "?at=chosen"])["?at=chosen"]
        check("Those before" in page and page.count("value='choose'") >= 1, "with those before, and a few to choose from")
        for who in (2, 1, 99999999, town["gone"]):
            for post in posts[:2] + posts[3:4]:
                out = act(a, f"?who={who}", **post)
                if out[0] == "win":
                    check(False, "a player or nobody is reached", (who, post, out))
        check(logged() == n + 4, "players, and whoever has left, are out of reach")

        print("# think about it once more")
        for key in heavy:
            who = spare[5 + heavy.index(key)]
            n, had = logged(), sql(f"SELECT money, jail, hospital, gang FROM users WHERE userid = {who}")
            form = room(a.get(PAGE + f"?who={who}&do={key}")[2])
            arg = re.search(r"name='arg' value='([^']*)' checked", form)
            post = {"do": "power", "key": key, "sum": "200,000", "arg": arg.group(1) if arg else ""}
            page = act(a, f"?who={who}", True, **post)
            hidden = dict(re.findall(r"name='(\w+)' value='([^']*)'", room(page).split("once more")[-1]))
            told = re.findall(r"<li>(.*?)</li>", room(page).split("once more")[-1].split("</ul>")[0])
            check("Think about it once more" in page and hidden.get("confirm") == "1" and len(told) >= 1 and logged() == n and had == sql(f"SELECT money, jail, hospital, gang FROM users WHERE userid = {who}"), f"{key}: what would come of it, in {len(told)} lines, and nothing has happened", plain(room(page))[:600])
            kinds, out = together([a, twin], f"?who={who}", {**post, "confirm": 1})
            check(kinds == ["info", "win"] and logged() == n + 1, f"{key}: then it is done, once", out)
        n = logged()
        for total in ("12 dollars", "-5", "1.5", "$", "9" * 19):
            page = act(a, f"?who={spare[15]}", True, do="power", key="rich", sum=total, confirm=1)
            if said(page)[0] != "info" or "id='gd-sum'" not in page:
                check(False, "a sum that is none is not guessed at", (total, said(page)))
        for post in ({"key": "nope"}, {"key": ""}, {"key": "talent", "arg": "nope"}, {"key": "talent"}, {"key": "ill", "arg": "' OR 1"}, {"key": "whisper", "arg": "nope"}):
            page = act(a, f"?who={spare[15]}", True, do="power", confirm=1, **post)
            if said(page)[0] != "info" or re.search(FAULT, page):
                check(False, "what there is not is not done", (post, said(page)))
        check(logged() == n, "nonsense comes to nothing, and the form is there again")

        print("# the other one")
        sql(f"UPDATE users SET level = 45, location = 1 WHERE userid IN ({ids[121]}, {ids[122]}, {spare[16]}, {spare[17]})")
        page = act(a, f"?who={spare[16]}", True, do="power", key="against", other="Twin")
        check(said(page)[0] == "info" and page.count("name='pick'") == 3 and logged() == n, "three go by that, and the page asks which", said(page))
        for other in ("", "player1", "2", "Nobody Atall", str(spare[16]), "<b>"):
            page = act(a, f"?who={spare[16]}", True, do="power", key="against", other=other)
            if said(page)[0] != "info" or logged() != n or "value='<" in page:
                check(False, "nobody is not the other one", (other, said(page)))
        kinds, out = together([a, twin], f"?who={spare[16]}", {"do": "power", "key": "against", "pick": ids[122]})
        check(kinds == ["info", "win"] and logged() == n + 1 and num(f"SELECT other FROM v4_god_acts WHERE who = {spare[16]} ORDER BY id DESC LIMIT 1") == ids[122], "the one that was picked, once", out)

        lone = [int(x[0]) for x in sql(f"SELECT userid FROM users INNER JOIN v4_residents USING (userid) WHERE state = 1 AND gang = 0 AND hospital = 0 AND jail = 0 AND userid NOT IN (SELECT who FROM v4_god_acts) AND userid NOT IN (SELECT userid FROM v4_god_ideas) ORDER BY userid DESC LIMIT 2")]
        sql(f"UPDATE users SET location = 1, level = 20 WHERE userid = {lone[0]}; UPDATE users SET location = 14, level = 20 WHERE userid = {lone[1]}; UPDATE cities SET cityminlevel = 60 WHERE cityid = 14")
        n = logged()
        page = act(a, f"?who={lone[0]}", True, do="power", key="whisperof", other=str(lone[1]), arg="fight")
        check(said(page)[0] == "info" and "with those two" in said(page)[2] and "id='gd-other'" in page and page.count("name='arg'") >= 1 and logged() == n, "when there is nothing to be said about the other one, the form is there for another", (said(page), plain(room(page))[-300:]))

        print("# doors of other people's making")
        open(DOORS, "w").write("""<?php
declare(strict_types=1);
$GLOBALS['mcc_god_doors'] = [7, null, 'x', [], ['name' => 'No page'], ['name' => 'Off the map', 'page' => 'index.php'], ['name' => 'Up the stairs', 'page' => '../staff_x.php'], ['name' => 'Not there', 'page' => 'staff_nowhere.php'], ['name' => 'Script', 'page' => "staff_strings.php?a='><script>"],
    ['name' => 'Line end', 'page' => "staff_strings.php\\n"], ['name' => ['x'], 'page' => 'staff_strings.php'],
    ['name' => 'The <Strings> & more', 'line' => '<u>Mine</u>', 'page' => 'staff_strings.php', 'icon' => 'bolt', 'now' => fn (): string => '<u>Storm</u> on'],
    ['name' => 'Throws', 'line' => 5, 'page' => 'staff_strings.php?a=1', 'icon' => 'nope', 'now' => function (): string { throw new Error('secret <b>words</b>'); }],
    ['name' => 'Odd', 'page' => 'staff_strings.php?a=2', 'icon' => 5, 'now' => fn (): array => [1]], ['name' => 'Loud', 'page' => 'staff_strings.php?a=3', 'now' => function (): string { echo 'shouting'; return ''; }], ['name' => 'Mute', 'page' => 'staff_strings.php?a=4', 'now' => 'no_such_function_at_all'],
    ...array_map(fn (int $i): array => ['name' => "Asks {$i}", 'line' => 'A question.', 'page' => "staff_strings.php?q={$i}", 'icon' => 'key', 'now' => fn (): string => (string)$GLOBALS['db']->value('SELECT ?', ["asked {$i}"])], range(1, 9))];
""")
        faults = num("SELECT COUNT(*) FROM v4_faults")
        hub = room(looks(a, "with every kind of door in it", [""])[""])
        check(not any(x in hub for x in ("No page", "Off the map", "Up the stairs", "Not there", "Script", "Line end", "<script", "secret", "shouting")), "a door that leads nowhere is not there, and none says more than it should")
        check("The &lt;Strings&gt; &amp; more" in hub and "&lt;u&gt;Storm&lt;/u&gt; on" in hub and "Weather, war" not in hub and "<u>" not in hub and hub.count("href='staff_strings.php'") == 1, "one with the page of an old one is there in its place, spelt as it was given")
        check(all(x in hub for x in ("Throws", "Odd", "Loud", "Mute", "Asks 9")), "one that cannot say what goes on behind it is still a door")
        check("asked 1<" in hub and "asked 9<" not in hub and "Have a look" in hub, "and nobody is asked any more once the page has asked enough", re.findall(r"asked \d", hub))
        check(num("SELECT COUNT(*) FROM v4_faults") > faults, "what went wrong behind one is on the health page")

        def doors(costs):
            """a door for each number, which asks as many questions as that. The server looks at a file again after two seconds"""
            open(DOORS, "w").write("<?php\ndeclare(strict_types=1);\n$GLOBALS['mcc_god_doors'] = array_map(fn (int $i, int $n): array => ['name' => \"Door {$i}\", 'page' => \"staff_strings.php?d={$i}\", 'icon' => 'key', 'now' => function () use ($i, $n): string { for (; $n > 0; $n--) { $GLOBALS['db']->value('SELECT ?', [$n]); } return \"said {$i}!\" . chr(233); }], range(1, %d), %s);\n" % (len(costs), json.dumps(costs)))
            time.sleep(3)

        kept = lambda: "".join(x[0] for x in sql("SELECT conf_value FROM settings WHERE conf_name = 'god_doors'"))  # noqa: E731

        def look():
            page = a.get(PAGE)[2]
            return int(re.search(r'class="foot">(\d+) queries', page)[1]), {int(x) for x in re.findall(r"said (\d+)!&eacute;<", room(page))}, page

        act(a, f"?who={busy}", do="choose")                      # the hub as it is at its dearest
        sql("DELETE FROM settings WHERE conf_name = 'god_doors'")
        doors([1 + i % 3 for i in range(14)])
        many = [look() for _ in range(14)]
        check(max(x[0] for x in many) <= 24 and many[-1][1] == set(range(1, 15)) and "gd-list" in many[-1][2].split("In your hand now")[0], "fourteen doors of one to three questions: never more than 24, and every one has its say within a few looks", [(x[0], len(x[1])) for x in many])
        sql("UPDATE settings SET conf_value = REPLACE(conf_value, '\"said ', '\"told ') WHERE conf_name = 'god_doors'")
        for _ in range(16):
            last = look()
        check(last[1] == set(range(1, 15)), "and is asked again in its turn", sorted(last[1]))
        bad = ["", "null", "7", "[1,2]", "{", '"x"', '{"staff_strings.php?d=1":[1]}', '{"staff_strings.php?d=1":["x",5,"y"]}', '{"staff_strings.php?d=1":[9999999999,"<script>x</script>",0]}', '{"staff_strings.php?d=1":{"a":[[[]]]}}', "\\xff"]
        wrong = []
        for x in bad:
            sql("UPDATE settings SET conf_value = '%s' WHERE conf_name = 'god_doors'" % x.replace("'", "''"))
            q, _, page = look()
            again = max(look()[0] for _ in range(3))
            if q > 24 or again > 24 or INSIDE not in page or "<script>x" in page or re.search(FAULT, page) or not kept().startswith("{"):
                wrong.append((x, q, again, kept()[:80]))
        check(not wrong, "whatever is found where the answers are kept, the hub stands", wrong)
        sql("DELETE FROM settings WHERE conf_name = 'god_doors'")
        doors([12, 1, 1, 1, 1])
        many = [look() for _ in range(6)]
        check(max(x[0] for x in many[1:]) <= 24 and many[-1][1] >= {2, 3, 4, 5}, "one that asks far too much is found out once, and the others do not wait for it", [(x[0], sorted(x[1])) for x in many])
        sql("DELETE FROM settings WHERE conf_name = 'god_doors'")
        doors([1])
        many = [look() for _ in range(3)]
        check(kept() == "" and many[-1][1] == {1}, "when all of them can be asked there is nothing to keep, and nothing is written", kept())
        os.remove(DOORS)
        sql("DELETE FROM settings WHERE conf_name = 'god_doors'")
        sql(f"UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'; UPDATE v4_residents SET userid = 8000001 WHERE userid = {busy}")
        page = room(a.get(PAGE + "?at=chosen")[2])
        sql(f"UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'; UPDATE v4_residents SET userid = {busy} WHERE userid = 8000001")
        check("They are not in the city any more." in page and "Reach into this life" not in page and "value='unchoose'" in page, "somebody chosen who has left can be let go of, and there is no way into a life that is not there", plain(page)[:300])
        act(a, "?at=chosen", do="unchoose")
        sql("DELETE FROM v4_faults WHERE what LIKE '%secret%' OR what LIKE '%Array to string%' OR what LIKE '%no_such_function%'")

        print("# standing still")
        sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
        page = looks(a, "with the residents paused", ["", f"?who={spare[20]}", "?at=chosen", f"?who={spare[20]}&do=rich"])[f"?who={spare[20]}"]
        n = logged()
        out = act(a, f"?who={spare[20]}", do="power", key="bless")
        check("The residents are paused" in page and "value='bless'" not in page and out[0] == "info" and logged() == n, "nothing is offered that would come to nothing, or done if it is asked for", out)
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'")

        print("# what others can see")
        seen = [(x, m.group(0)) for x in ("/index.php", "/explore.php", "/cityhall.php", "/power.php", "/residents.php", "/wire.php", f"/viewuser.php?u={busy}", f"/viewuser.php?u={nib}", "/helptutorial.php", "/usersonline.php", "/gangs.php") for m in [re.search(r"staff_god|class='gd-(hub|life|nav|act)|The Hand\b|chosen one", p.get(x)[2])] if m]
        check(not seen, "no page of the game knows of it", seen)
        check(sql("SELECT COUNT(*) FROM v4_faults") == [["0"]], "and nothing went wrong that nobody saw", sql("SELECT what, place, page FROM v4_faults LIMIT 3"))
finally:
    os.path.exists(DOORS) and os.remove(DOORS)

for f in ("staff_god.php", "engine/mods/GodView.php", "engine/mods/GodHtml.php", "css/page/staff_god.css", "tests/v4/god_room_town.php"):
    raw = open(os.path.join(ROOT, f), "rb").read()
    check(all(b < 128 for b in raw) and b"\r" not in raw, f"{f} is plain letters")
for f in ("GodView.php", "GodHtml.php"):
    view = open(os.path.join(ROOT, "engine", "mods", f)).read()
    check(not re.search(r"\b(INSERT|UPDATE|DELETE|REPLACE)\b\s", view) and not re.search(r"->(insert|exec|run|transaction)\(", view), f"{f} changes nothing")
css = open(os.path.join(ROOT, "css/page/staff_god.css")).read()
check("animation:" not in re.sub(r"@media \(prefers-reduced-motion:no-preference\)\{.*?\n\}", "", css, flags=re.S), "nothing in it moves for whoever asked for less")
knob = sum(int(x) for x in (re.search(r"\.gd-leaf::after\{[^}]*bottom:(\d+)px;[^}]*height:(\d+)px", css) or re.match("(9)(99)", "999")).groups())
leaves = [[int(x) for x in re.findall(r"(\d+)px", m)] for m in re.findall(r"\.gd-leaf\{[^}]*?padding:([^;}]+)", css)]
check(len(leaves) == 2 and all(x[2] > knob for x in leaves), "no door has its knob on what is written on it, wide or narrow", (knob, leaves))
check(len(gzip.compress(css.encode())) < 9000, "and it is under 9000 bytes on the way", len(gzip.compress(css.encode())))
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
