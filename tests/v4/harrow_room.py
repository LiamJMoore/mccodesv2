#!/usr/bin/env python3
"""LMCodes: Old Man Harrow's room: who may come in, what it shows in every state the city can be in, and that each thing done there is done once and written down once.
python3 tests/v4/harrow_room.py  (reinstalls the game it is run in, with --world)"""
import gzip
import html.parser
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
PAGE = "/staff_harrow.php"
CORNERS = ["", "?at=desk", "?at=box", "?at=book", "?at=plans", "?at=hcci"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def town(*args):
    r = php("tests/v4/harrow_room_engine.php", *map(str, args))
    if r.returncode or "Warning" in r.stdout + r.stderr:
        check(False, f"the town: {args}", r.stdout + r.stderr)
    return json.loads(r.stdout) if r.stdout.strip() else None


def num(q):
    return int(sql(q)[0][0])


def logged():
    return num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%Harrow%' OR action LIKE '%string%'")


def token(page):
    return re.search(r"name='verf' value='([^']+)'", page.split("class='hx ")[1]).group(1)


def room(page):
    return page.split("class='hx ")[1].split("<footer")[0]


def said(page):
    m = re.search(r"data-outcome='([a-z]+)'.*?<h4>(.*?)</h4>(?:<p>(.*?)</p>)?", page, re.S)
    return m.groups() if m else ("", "", page[-300:])


def act(s, at="", **post):
    _, _, page = s.get(PAGE)
    return said(s.get(PAGE + at, dict(post, verf=token(page)))[2])


def together(sessions, at, post):
    tokens = [token(s.get(PAGE)[2]) for s in sessions]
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


def looks(s, when, most=24):
    """all four corners as they stand"""
    pages, wrong = [], []
    for at in CORNERS:
        code, _, page = s.get(PAGE + at)
        pages.append(page)
        w = Whole()
        w.feed("<div class='hx " + room(page).split("</center>")[0] if "class='hx " in page else "<x>")
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1")))
        if code != 200 or re.search(r"<b>(Warning|Notice|Fatal error|Deprecated)|Uncaught", page) or w.open or w.bad or len(set(w.ids)) != len(w.ids) or not set(w.fields) <= set(w.labels) or n > most or size > 24000:
            wrong.append((at, code, w.open, w.bad, [i for i in w.ids if w.ids.count(i) > 1], n, size, re.findall(r"<b>(?:Warning|Notice|Fatal error|Deprecated).{0,200}", page)[:2]))
    check(not wrong, f"the room stands {when}: every corner whole, in {most} queries and 24000 bytes", wrong)
    return pages


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 21600))) as srv:
    a, twin, p = Session(srv.base), Session(srv.base), Session(srv.base)
    check(a.login("admin", "adminpass1")[0] and twin.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0], "the owner, twice, and a player")

    print("# the first evening")
    sql("DELETE FROM v4_harrow_payers")
    sql("DELETE FROM v4_harrow_takes")
    sql("DELETE FROM v4_harrow_log")
    sql("DELETE FROM v4_hall_terms")
    sql("UPDATE v4_harrow SET vault = 0, taken = 0, rate_at = 0")
    fire, desk, box, book, *_ = looks(a, "with nothing in it")
    check("Nothing has come in today" in fire and "Nobody has been asked yet" in fire and "not called on anybody" in fire and "No city has a Don" in desk and "There is a box" in box and "Have it taken over" not in box and "Nothing yet" in book, "and says so in its own way")
    check("href='staff_harrow.php'" in a.get("/staff_residents.php")[2] and "staff_harrow.php" in a.get("/staff_find.php?q=harrow")[2], "it is in the staff menu, and the search box finds it")

    print("# who may come in")
    ids = town("town")
    before = sql("SELECT rate, vault, shown FROM v4_harrow")
    leaks = [x for at in CORNERS for x in [p.get(PAGE + at)[2]] if "class='hx" in x]
    for post in ({"do": "rate", "rate": 11}, {"do": "name", "word": "HARROW"}, {"do": "spend", "kind": "rise", "to": ids[9], "sum": ""}, {"do": "order", "city": 1, "order": "build:lamps"}):
        leaks += [x for x in [p.get(PAGE, post)[2]] if "class='hx" in x]
    sql("INSERT INTO staff_roles (name, manage_users, view_logs) VALUES ('Clerk', 1, 1); INSERT INTO users_roles (userid, staff_role) VALUES (3, LAST_INSERT_ID()); UPDATE users SET user_level = 2 WHERE userid = 3")
    clerk = Session(srv.base)
    clerk.login("player2", "playerpass2") if not clerk.login("player2", "playerpass1")[0] else None
    page = clerk.get(PAGE)[2]
    check(not leaks and before == sql("SELECT rate, vault, shown FROM v4_harrow"), "a player sees none of it and can do none of it", leaks[:1])
    check("Not your department" in page and "staff_harrow.php'" not in clerk.get("/staff.php")[2], "nor does staff who are not administrators", page[-600:])
    a.get(PAGE, {"do": "rate", "rate": 11, "verf": token(a.get(PAGE)[2])})
    sql("INSERT INTO stafflog (user, time, action, ip) VALUES (1, UNIX_TIMESTAMP(), 'Counted the chairs', '127.0.0.1')")
    mine, theirs = a.get("/staff_logs.php?action=stafflogs")[2], clerk.get("/staff_logs.php?action=stafflogs")[2] + clerk.get("/staff_logs.php?action=stafflogs&q=Harrow%3A")[2]
    check("Old Man Harrow:" in mine and "Counted the chairs" in mine and "Counted the chairs" in theirs and "Old Man Harrow:" not in theirs, "and the staff log keeps his lines for administrators: whoever else may read it does not learn whose room it is", re.findall(r"Old Man Harrow:[^<]*", theirs)[:2])
    sql("UPDATE v4_harrow SET rate = 10, rate_at = 0")
    before = sql("SELECT rate, vault, shown FROM v4_harrow")
    sql("DELETE FROM users_roles WHERE userid = 3; UPDATE users SET user_level = 1 WHERE userid = 3")
    n = logged()
    page = a.get(PAGE, {"do": "rate", "rate": 11, "verf": "wrong"})[2]
    check(before == sql("SELECT rate, vault, shown FROM v4_harrow") and logged() == n and "class='hx" in page, "nothing is done without a good token")

    print("# an evening like another")
    fire, desk, box, book, plans, hcci = looks(a, "with a city in it")
    check("Central Intelligence" in hcci and "Open it, $1,000,000" in hcci and "HCCI" not in p.get(PAGE + "?at=hcci")[2], "the HCCI, not open yet, and nobody else hears of it")
    check(all(x in plans for x in ("Every company", "Every gang", "Every resident", "Good</h4>", "Bad</h4>", "Break every window")) and p.get(PAGE + "?at=plans")[2].count("Every company") == 0, "the plans, good and bad, and only for him")
    names = fire + desk + box
    check("&lt;i&gt;Nib&lt;/i&gt; O&#039;Dare" in names and "<i>Nib" not in names and "&lt;b&gt;Ferret&lt;/b&gt; &amp; Sons" in box and "<b>Ferret" not in names, "names are written as they are spelt, and never as markup")
    left = fire.split("Came in")[1].split("Paid most")[0]
    check(all(x in left for x in ("$700", "$5,300", "$20", "$6,020", "$77 was asked")), "the ledger adds up: what came, by kind, and what did not", left[:900])
    check("The dot is how it stands" in fire and "--now:" in fire and "At what you ask now" not in fire, "where the city stands is on the measure, next to what he asks")
    top = re.findall(r"<li><span>.*?<b>(\$[\d,]+)</b></li>", fire.split("Paid most")[1].split("</ol>")[0])
    check(len(top) == 10 and top[0] == "$9,000" and top[1:] == sorted(top[1:], reverse=True), "and ten names on the right, the most first", top)
    check("<b>1</b> refuses" in fire and "<b>1</b> is behind" in fire and "Nobody hides anything." in fire, "who pays and who does not, counted")
    check("a player" in desk.lower() and "hx-city-3" in desk and "hx-city-4" not in desk, "an envelope for each Don there is, and a player's is marked")
    ask3 = desk.split("id='hx-city-3'")[1].split("</details>")[0]
    check("tax_up" not in ask3 and "police:" not in ask3 and "policy:" not in ask3 and "tax_down:1" in ask3, "nobody can be asked to order a Don who is a player to take from other players", ask3[:600])

    print("# what is done, once, and written down once")
    n = logged()
    out = act(a, do="rate", rate=14)
    check(out[0] == "win" and num("SELECT rate FROM v4_harrow") == 14 and logged() == n + 1, "the rate goes up", out)
    out = act(a, do="rate", rate=15)
    check(out[0] == "info" and "Not up again before" in out[2] and logged() == n + 1, "and not again so soon, in his own words", out)
    page = a.get(PAGE)[2]
    options = re.findall(r"<option value='(\d+)'", page.split("id='hx-rate'")[1].split("</select>")[0])
    check(max(map(int, options)) == 13 and "Not up" not in options, "nor does the list offer it", options)
    for bad in ("", "99", "x", "-1"):
        act(a, do="rate", rate=bad)
    check(num("SELECT rate FROM v4_harrow") == 14, "nonsense is not a rate")
    n = logged()
    sql("UPDATE v4_harrow SET rate = 10, rate_at = 0")
    kinds, out = together([a, twin], "", {"do": "rate", "rate": 12})
    check(kinds == ["info", "win"] and logged() == n + 1, "two hands on it at once, and it is done once", out)

    n = logged()
    kinds, out = together([a, twin], "?at=desk", {"do": "order", "city": 1, "order": "tax_up:1"})
    check(kinds == ["info", "win"] and num("SELECT COUNT(*) FROM v4_harrow_orders WHERE city = 1") == 1 and logged() == n + 1, "an order goes out once", out)
    check("There is one out" in a.get(PAGE + "?at=desk")[2], "and the desk says that an answer is waited for")
    out = act(a, "?at=desk", do="order", city=3, order="tax_down:1")
    check(out[0] == "win" and "is a player" in out[2] and logged() == n + 2, "a letter to a player goes without a name on it", out)
    for order in ("", "tax_up", "tax_up:9", "gold:1", "policy:nope"):
        out = act(a, "?at=desk", do="order", city=2, order=order)
        if out[0] != "info":
            check(False, "an order nobody knows", (order, out))
    check(num("SELECT COUNT(*) FROM v4_harrow_orders") == 2, "what is not an order is not sent")
    town("answer")
    desk = a.get(PAGE + "?at=desk")[2]
    check("What went through their head" in desk and ("Nought or more" in desk or "Under nought" in desk), "the answer comes, with what went through their head")
    order = num("SELECT id FROM v4_harrow_orders WHERE city = 1")
    town("refuse", order)
    desk = looks(a, "with a no on the desk")[1]
    check("He said &lt;no&gt;." in desk and "said no to you &lt;b&gt;" in desk and desk.count("value='after'") == 4, "a no is read out to him, with the four things that can be done", desk.count("value='after'"))
    r = town("flood", "on")
    desk = looks(a, "with a city under water as well")[1]
    check(r["ok"] and "shut:" in desk and desk.count("value='after'") == 4, "and there are gates to give orders about", r)
    town("flood", "off")
    n = logged()
    kinds, out = together([a, twin], "?at=desk", {"do": "after", "order": order, "what": "forget"})
    check(kinds == ["info", "win"] and logged() == n + 1 and "Seen to: forget about it" in a.get(PAGE + "?at=desk")[2], "it is let go once", out)
    town("refuse", order)
    out = act(a, "?at=desk", do="after", order=order, what="sweeten")
    check(out[0] == "win" and logged() == n + 2 and num("SELECT spent FROM v4_harrow") > 0, "or paid for, from the vault", out)
    town("refuse", order)
    out = act(a, "?at=desk", do="after", order=order, what="scandal")
    check(out[0] == "win" and logged() == n + 3, "or there is a scandal, and the staff log has it once", out)

    print("# the strongbox")
    box = a.get(PAGE + "?at=box")[2]
    gang = re.search(r"<option value='(\d+)'", box.split("id='hx-to-gang'")[1]).group(1)
    n, spent = logged(), num("SELECT spent FROM v4_harrow")
    kinds, out = together([a, twin], "?at=box", {"do": "spend", "kind": "gang", "to": gang, "sum": "5000"})
    check(kinds == ["info", "win"] and num("SELECT spent FROM v4_harrow") == spent + 5000 and num(f"SELECT kitty FROM v4_resident_gangs WHERE gang = {gang}") == 5000 and logged() == n + 1, "a gift is given once", out)
    shops = box.split("id='hx-to-firm'")[1].split("</select>")[0]
    check("Broom" in shops and "Anvil" not in shops, "a shop that needs it is on the list, and one with a player in it is not", shops)
    sums = [int(x.replace(",", "")) for x in re.findall(r"takes up to \$([\d,]+)", box)]
    check(len(sums) == box.count("<option value=") and min(sums) >= 1, "everybody on the lists can take something, and it says how much", sums)
    for bad in ("12 dollars", "-5", "1.5", "$"):
        out = act(a, "?at=box", do="spend", kind="gang", to=gang, sum=bad)
        if out[0] != "info":
            check(False, "a sum that is none is not guessed at", (bad, out))
    check(logged() == n + 1, "a sum that cannot be read is no sum: nothing goes out")
    firm = re.search(r"<option value='(\d+)'", shops).group(1)
    out = act(a, "?at=box", do="spend", kind="firm", to=firm, sum="")
    check(out[0] == "win" and num(f"SELECT till FROM v4_firms WHERE id = {firm}") > 0 and logged() == n + 2, "and is kept open", out)
    n += 1
    man = re.findall(r"<option value='(\d+)'", a.get(PAGE + "?at=box")[2].split("id='hx-to-rise'")[1].split("</select>")[0])[0]
    had = num(f"SELECT saved FROM v4_resident_means WHERE userid = {man}")
    out = act(a, "?at=box", do="spend", kind="rise", to=man, sum="")
    got = num(f"SELECT saved FROM v4_resident_means WHERE userid = {man}") - had
    check(out[0] == "win" and got > 5000 and logged() == n + 2, "with no sum named they get as much as they can put to use", (out, got))
    richest = ids[-1]
    out = [act(a, "?at=box", do="spend", kind="rise", to=x, sum="5000") for x in (2, 1, richest, 99999)] + [act(a, "?at=box", do="spend", kind="rise", to=ids[40], sum="80000000"), act(a, "?at=box", do="spend", kind="gold", to=1, sum="")]
    check(all(x[0] == "info" and x[2] for x in out) and logged() == n + 2, "a player, the rich, nobody at all and too much are refused, with a reason", out)
    check(num("SELECT vault + spent + lost - taken FROM v4_harrow") == 0 and "to see" in a.get(PAGE + "?at=box")[2], "the box adds up, and says what it was for")

    print("# standing still")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    fire, desk, box, *_ = looks(a, "with the residents paused")
    check("clock on the mantel has stopped" in fire and "standing still" in desk and "Seal it" not in desk and "Have it taken over" not in box, "and nothing is offered that would come to nothing")
    out = act(a, "?at=box", do="spend", kind="rise", to=ids[41], sum="")
    check(out[0] == "info" and "standing still" in out[2], "or done if it is asked for", out)
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'")

    print("# people at the door")
    town("plot")
    fire, desk, *_ = looks(a, "in a plot")
    p1 = town("out")
    links = re.findall(r"(?:viewuser\.php\?u=|ID=)(\d+)", fire.split("id='plot'")[1].split("</section>")[0])
    door = fire.split("id='plot'")[1].split("</section>")[0]
    check(len(links) == 2 and all(k != "man" or name not in door for k, _, name in p1["dark"]) and door.count("Somebody in") == len(p1["dark"]) and " is plotting" not in fire.replace("Nobody is plotting", ""), "two names, and the others are somebody", (links, p1))
    everything = re.sub(r"\s+", " ", fire.split("id='minds'")[1].split("</section>")[0])
    check(not any(f">{name}<" in everything for _, _, name in p1["dark"]), "and nothing further down gives them away", everything[:500])
    check("people at the door" in desk and "Come down to" in door, "every corner says that there is somebody at the door")
    check("none has thought again" in door and "for 7 days" in door and "of what is there goes with it" in door and re.search(r"\$[\d,]+ of what is there", door), "it says what is at stake: how much, for how long, and that nobody has changed their mind yet", door[:900])
    check("a Don will say no to nearly everything" in fire, "and at such a rate, that his letters will come to nothing")
    price = looks(a, "with a price on the table", 24) and a.get(PAGE + f"?seat={p1['seats'][0]}")[2]
    n = int((re.search(r'class="foot">(\d+) queries', price) or [0, 999])[1])
    check(n <= 25 and "Fatal" not in price, "to ask the price of one of them is a page like the others", n)
    n = logged()
    kinds, out = together([a, twin], "", {"do": "deal", "what": "word", "plot": p1["id"], "seat": p1["seats"][0]})
    check(kinds == ["info", "win"] and logged() == n + 1, "somebody has a word, once", out)
    out = act(a, do="deal", what="word", plot=p1["id"], seat=99)
    check(out[0] == "info" and "do not know" in out[2], "nobody has a word with a somebody", out)
    if num("SELECT COUNT(*) FROM v4_harrow_plots WHERE slot = 'on'") == 0:
        check(False, "one word was enough to end it")
    town("strike")
    fire, desk, *_ = looks(a, "in a strike", 24)
    check("They have stopped paying" in fire and "Have a word" not in fire and "stopped paying you" in desk and "hx-torch" in fire, "and the window says it before the words do", (sql("SELECT rate, heat, strike FROM v4_harrow"), re.sub("<[^>]+>", " ", fire.split("id='plot'")[-1])[:600], "hx-torch" in fire, "stopped paying you" in desk))
    n = logged()
    kinds, out = together([a, twin], "", {"do": "deal", "what": "peace", "plot": p1["id"], "seat": 0})
    check(kinds == ["info", "win"] and logged() == n + 1, "he comes to terms once", out)
    fire, _, _, book, *_ = looks(a, "in a settlement")
    check("You have given your word" in fire and "You came to terms" in book, "his word is on the wall, and it is in the book")
    cap, rate = num("SELECT cap FROM v4_harrow"), num("SELECT rate FROM v4_harrow")
    options = re.findall(r"<option value='(\d+)'", fire.split("id='hx-rate'")[1].split("</select>")[0])
    check(max(map(int, options)) <= max(cap, rate), "and the list does not offer to break it", (options, cap, rate))

    print("# the mirror")
    n, wire = logged(), num("SELECT COUNT(*) FROM v4_wire")
    out = act(a, do="name", word="harrow")
    check(out[0] == "info" and num("SELECT shown FROM v4_harrow") == 0 and logged() == n, "it takes the word, as it is written", out)
    check("Be known" in a.get(PAGE)[2] and "Be known" not in a.get(PAGE + "?at=desk")[2] and a.get(PAGE)[2].rfind("<section") == a.get(PAGE)[2].find("<section class='hx-mirror'"), "it is the last thing by the fire, and nowhere else")
    kinds, out = together([a, twin], "", {"do": "name", "word": "HARROW"})
    check(kinds == ["info", "win"] and num("SELECT shown_as FROM v4_harrow") == 1 and num("SELECT COUNT(*) FROM v4_wire") == wire + 1 and logged() == n + 1, "and is done once, for good", out)
    fire = looks(a, "with the sheet off")[0]
    check("the whole city knows" in fire and "Be known" not in fire, "and there is no button any more")

    sql("UPDATE v4_harrow SET shown_as = 987654")
    check("There is nobody in it any more" in a.get(PAGE)[2] and "Be known" not in a.get(PAGE)[2], "nor is there one when the account is gone since")
    sql("UPDATE v4_harrow SET shown_as = 1")

    print("# what others can see")
    seen = [x for x in ("/index.php", "/explore.php", "/cityhall.php", "/power.php", "/residents.php", "/wire.php") if re.search(r"staff_harrow|class='hx", p.get(x)[2])]
    check(not seen, "no page of the game has a door to it", seen)

for f in ("staff_harrow.php", "engine/mods/HarrowView.php", "css/page/staff_harrow.css"):
    raw = open(os.path.join(ROOT, f), "rb").read()
    check(all(b < 128 for b in raw), f"{f} is plain letters")
view = open(os.path.join(ROOT, "engine/mods/HarrowView.php")).read()
check(not re.search(r"\b(INSERT|UPDATE|DELETE|REPLACE)\b\s", view) and not re.search(r"->(insert|exec|run|transaction)\(", view), "what shows the room changes nothing in it")
css = open(os.path.join(ROOT, "css/page/staff_harrow.css")).read()
check("animation:" not in re.sub(r"@media \(prefers-reduced-motion:no-preference\)\{.*?\n\}", "", css, flags=re.S), "and nothing in it moves for whoever asked for less")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
