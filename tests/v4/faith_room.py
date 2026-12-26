#!/usr/bin/env python3
"""LMCodes: the desk they pray to (staff_faith.php): who may sit at it, what it shows from nothing at all to as much as there can be, that each thing is done once, that no player pays for it, and that nobody in the city learns whose hand it was.
python3 tests/v4/faith_room.py  (reinstalls the game it is run in, with --world)"""
import gzip
import html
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

failed = done = 0
PAGE = "/staff_faith.php"
VIEWS = ["", "?v=faiths", "?v=faiths&f=2", "?v=chapels", "?v=omens", "?v=done"]


def check(ok, what, detail=""):
    global failed, done
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1
    done += 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def town(*args):
    r = php("tests/v4/faith_room_engine.php", *map(str, args))
    if r.returncode or "Warning" in r.stdout + r.stderr:
        check(False, f"the town: {args[:2]}", r.stdout[-500:] + r.stderr[-500:])
    try:
        return json.loads(r.stdout)
    except ValueError:
        return {}


def num(q):
    return int(sql(q)[0][0])


def logged():
    return num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Faith:%'")


def acts():
    return num("SELECT COUNT(*) FROM v4_faith_acts")


def whole(page):
    """the desk with the slips' own footers in it"""
    return page.split("<div class='fr", 1)[1].split('class="foot"')[0] if "<div class='fr" in page else ""


def token(page):
    return re.search(r"name='verf' value='([^']+)'", whole(page)).group(1)


def said(page):
    m = re.search(r"data-outcome='([a-z]+)'.*?<h4>(.*?)</h4>(?:<p>(.*?)</p>)?", page, re.S)
    return tuple(html.unescape(x or "") for x in m.groups()) if m else ("", "", page[-300:])


def act(s, at="", **post):
    return said(s.get(PAGE + at, dict(post, verf=token(s.get(PAGE + "?v=omens")[2] if num("SELECT COUNT(*) FROM v4_prayers WHERE state = 0") == 0 else s.get(PAGE)[2])))[2])


def together(sessions, at, post):
    """the same button from two places in the same moment"""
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
        if (tag in ("select", "textarea") or (tag == "input" and a.get("type") != "hidden")) and "label" not in self.open:
            self.fields.append(a.get("id"))
        tag in self.VOID or self.open.append(tag)

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)
        tag in self.VOID or self.open.pop()

    def handle_endtag(self, tag):
        if not self.open or self.open.pop() != tag:
            self.bad.append(tag)


def looks(s, when, views=VIEWS):
    pages, wrong, most = {}, [], [0, 0]
    for at in views:
        code, _, page = s.get(PAGE + at)
        pages[at] = page
        w = Whole()
        w.feed("<div class='fr" + whole(page).split("</center>")[0])
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1", "replace")))
        most = [max(most[0], n), max(most[1], size)]
        if code != 200 or re.search(r"<b>(Warning|Notice|Fatal error|Deprecated)|Uncaught|lights went out", page) or w.open or w.bad or len(set(w.ids)) != len(w.ids) or not set(w.fields) <= set(w.labels) or n > 24 or size > 24000 or any(ord(c) > 126 for c in whole(page)):
            wrong.append((at, code, w.open, w.bad, [i for i in w.ids if w.ids.count(i) > 1], sorted(set(map(str, w.fields)) - set(map(str, w.labels))), n, size, re.findall(r"<b>(?:Warning|Notice|Fatal error|Deprecated).{0,200}", page)[:2]))
    check(not wrong, f"the desk stands {when}: every view whole, in 24 queries and 24000 bytes (at most {most[0]} and {most[1]})", wrong)
    return pages


def players():
    """everything a player has"""
    own = sql("SELECT userid, username, money, crystals, bankmoney, level, exp, gang, location, job, jobrank, jail, hospital, hp, maxhp, energy, will, user_level FROM users WHERE user_level <> 0 ORDER BY userid")
    also = [sql(q) for q in ("SELECT * FROM users WHERE userid = 4", "SELECT s.* FROM userstats s INNER JOIN users u ON u.userid = s.userid WHERE u.user_level <> 0 ORDER BY s.userid",
                             "SELECT inv_userid, inv_itemid, inv_qty FROM inventory i INNER JOIN users u ON u.userid = i.inv_userid WHERE u.user_level <> 0 ORDER BY inv_id",
                             "SELECT id, owner, till, state FROM v4_firms WHERE npc = 0 ORDER BY id", "SELECT * FROM v4_faith_players ORDER BY userid")]
    return [own, also]


def public():
    """every line anybody in the city may read"""
    return [r[0] for q in ("SELECT line FROM v4_faith_log", "SELECT line FROM v4_power_log", "SELECT text FROM v4_life_lines", "SELECT line FROM v4_prayers", "SELECT said FROM v4_prayers", "SELECT * FROM v4_resident_news", "SELECT * FROM v4_wire")
            for r in [["\t".join(x)] for x in sql(q)]]


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])

with Server(int(os.environ.get("MCC_TEST_PORT", 21640))) as srv:
    a, twin, p = Session(srv.base), Session(srv.base), Session(srv.base)
    check(a.login("admin", "adminpass1")[0] and twin.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0], "the owner, twice, and a player")

    print("# with nobody in it")
    pages = looks(a, "with nobody in the city")
    check("Nobody is asking for anything" in pages[""] and "not a chapel in the city" in pages["?v=chapels"] and "have not lifted a finger" in pages["?v=done"] and "The Rent Book" in pages["?v=faiths"], "and says so in its own way")
    check("href='staff_faith.php'" in a.get("/staff_residents.php")[2] and all("staff_faith.php" in a.get("/staff_find.php?q=" + w)[2] for w in ("prayers", "prophet", "omen", "chapel")), "it is in the staff menu, on the residents' page, and the search box finds it by what it is for")

    who = town("town")
    print("# who may sit there")
    before = (acts(), sql("SELECT * FROM v4_faiths"), sql("SELECT * FROM v4_chapels"))
    posts = ({"do": "omen", "omen": "cat", "city": 0}, {"do": "found", "name": "The Spare Key", "creed": "tide", "line": "", "city": 1}, {"do": "prophet", "faith": 1, "who": who.get("rival", 0)}, {"do": "answer", "id": 1})
    leaks = [x for at in VIEWS for x in [p.get(PAGE + at)[2]] if whole(x)] + [x for post in posts for x in [p.get(PAGE, post)[2]] if whole(x)]
    sql("INSERT INTO staff_roles (name, manage_users, view_logs) VALUES ('Clerk', 1, 1); INSERT INTO users_roles (userid, staff_role) VALUES (3, LAST_INSERT_ID()); UPDATE users SET user_level = 2 WHERE userid = 3")
    clerk = Session(srv.base)
    clerk.login("player2", "playerpass2") if not clerk.login("player2", "playerpass1")[0] else None
    page = clerk.get(PAGE)[2]
    leaks += [x for post in posts for x in [clerk.get(PAGE, post)[2]] if whole(x)]
    check(not leaks, "a player sees none of it and can do none of it", leaks[:1])
    check("Not your department" in page and not whole(page) and "staff_faith.php'" not in clerk.get("/staff.php")[2] and "staff_faith.php'" not in clerk.get("/staff_find.php?q=prayers")[2], "nor does staff who are not administrators, and no menu tells them that it is there")
    page = a.get(PAGE + "?v=omens", {"do": "omen", "omen": "cat", "city": 0, "verf": "wrong"})[2]
    check(before == (acts(), sql("SELECT * FROM v4_faiths"), sql("SELECT * FROM v4_chapels")) and logged() == 0 and whole(page) and said(page)[0] != "win", "nothing is done without a good token", said(page))
    for post in ({}, {"do": "smite"}, {"do": "answer", "id": 999999}, {"do": "refuse", "id": -4}, {"do": "sign", "id": 0, "sign": "bird"}, {"do": "omen", "omen": "nope", "city": 0}, {"do": "omen", "omen": "cat", "city": 99999}, {"do": "prophet", "faith": 99, "who": 1}, {"do": "prophet", "faith": 1, "who": 1}):
        out = act(a, **post)
        if out[0] != "info" or not out[2]:
            check(False, "what makes no sense is refused with a reason", (post, out))
    check(acts() == 0 and logged() == 0, "what makes no sense is refused, and leaves nothing behind")

    print("# the tray")
    sql("UPDATE users SET money = 777, gang = 0 WHERE userid IN (2, 3)")
    was = players()
    ids = town("pray", "", json.dumps(who))
    check(len(ids) == 5 and all(ids.values()), "five of them pray, each about something that is really so", ids)
    can = town("can")
    check(can and can["asked"] <= 9 and all(x["facts"] and (x["why"] or x["answer"]) for x in can["can"].values()), "what an answer comes to is worked out for all of them at once", can)
    page = looks(a, "with five prayers in it")[""]
    body = whole(page)
    slips = {int(i): x for i, x in re.findall(r"<li class='fr-one' id='p(\d+)'>(.*?)</article></li>", body, re.S)}
    check(sorted(slips) == sorted(ids.values()) and "5 prayers are waiting" in body, "a slip for each", sorted(slips))
    for kind, i in ids.items():
        row = sql(f"SELECT p.line, u.username FROM v4_prayers p INNER JOIN users u ON u.userid = p.userid WHERE p.id = {i}")[0]
        text = html.unescape(slips.get(i, ""))
        told = can["can"].get(str(i), {})
        ok = row[0] in text and row[1].replace(" (resident)", "") in text and told.get("facts", "?") in text and (told["answer"] in text and "value='answer'" in text if told.get("why") is None else told["why"] in text and "value='answer'" not in text) and (not told.get("cost") or f"${told['cost']:,} from the old man's vault" in text)
        if not ok:
            check(False, f"the slip about {kind} says it all", (told, re.sub("<[^>]+>", " ", text)[:700]))
    check(all("fr-candle" in x and "left" in x and "Level 30" in x or "level 30" in x for x in slips.values()), "each has who it is, their words, what is so, what will be done, and a candle that burns down")
    check("&lt;i&gt;Nib" in body and "<i>Nib" not in body, "names are written as they are spelt, and never as markup")
    sql(f"UPDATE v4_prayers SET candles = 3 WHERE id = {ids['job']}")
    f, city = sql(f"SELECT faith, city FROM v4_prayers WHERE id = {ids['job']}")[0]
    sift = whole(a.get(PAGE + f"?kind=job&faith={f}&city={city}")[2])
    check(re.findall(r"id='p(\d+)'", sift) == [str(ids["job"])] and "3 players have lit a candle for it" in sift and f"action='staff_faith.php?kind=job&amp;faith={f}&amp;city={city}'" in sift, "it can be sifted by what, by faith and by city, and stays so after a button", re.findall(r"id='p(\d+)'|action='([^']*)'", sift))
    check("None of that sort is waiting" in a.get(PAGE + "?kind=love")[2] and whole(a.get(PAGE + "?kind[]=x&faith=zz&city=1.5&st=999&v=nope")[2]).count("class='fr-one'") == 5, "and nonsense in the address is no sieve at all", re.sub("<[^>]+>", " ", a.get(PAGE + "?kind[]=x&faith=zz&city=1.5&st=999&v=nope")[2])[-900:])

    print("# answering them")
    n = logged()
    kinds, out = together([a, twin], "", {"do": "answer", "id": ids["debt"]})
    check(kinds == ["info", "win"] and num(f"SELECT state FROM v4_prayers WHERE id = {ids['debt']}") == 1 and logged() == n + 1 and acts() == 1, "two hands on one button, and it is done once and written down once", out)
    check(num(f"SELECT due FROM v4_harrow_payers WHERE kind = 'man' AND id = {who['debt']}") == 0 and all(len(x[2]) > 20 for x in out), "the debt is gone, and it is told in words", out)
    out = act(a, do="answer", id=ids["debt"])
    check(out[0] == "info" and acts() == 1, "a second click says that it is done already", out)
    out = {k: act(a, do="answer", id=ids[k]) for k in ("rival", "sick", "jail", "job")}
    check(all(x[0] == "win" for x in out.values()) and logged() == n + 5, "a quarrel, a sickbed, a cell and somebody out of work", out)
    check(num(f"SELECT rival FROM v4_residents WHERE userid = {who['rival']}") == 0 and num(f"SELECT hospital FROM users WHERE userid = {who['sick_kin']}") == 0 and num(f"SELECT jail FROM users WHERE userid = {who['jail_kin']}") == 0
          and num(f"SELECT (SELECT COUNT(*) FROM v4_resident_hands WHERE userid = {who['job']}) + (SELECT COUNT(*) FROM v4_firm_staff WHERE userid = {who['job']})") == 1, "and each of them has what they asked for")
    check(num("SELECT vault + spent + lost - taken FROM v4_harrow") == 0, "the old man's box still adds up")
    check("Nobody is asking for anything" in a.get(PAGE)[2], "the tray is empty again")
    town("fill")
    first = [int(x) for x in re.findall(r"id='p(\d+)'", whole(a.get(PAGE)[2]))]
    check(len(first) == 12, "twelve on a page", first)
    page = a.get(PAGE)[2]
    out = said(a.get(PAGE, {"do": "refuse", "id": first[3], "verf": token(page)})[2])
    out2 = act(a, do="refuse", id=first[3])
    check(out[0] == "win" and out2[0] == "info" and num(f"SELECT state FROM v4_prayers WHERE id = {first[3]}") == 2, "one is refused, once", (out, out2))
    strain = sql(f"SELECT chapel, (SELECT strain FROM v4_chapels WHERE id = p.chapel) FROM v4_prayers p WHERE id = {first[4]}")[0]
    kinds, out = together([a, twin], "", {"do": "sign", "id": first[4], "sign": "umbrella"})
    check(kinds == ["info", "win"] and num(f"SELECT state FROM v4_prayers WHERE id = {first[4]}") == 3 and num(f"SELECT strain FROM v4_chapels WHERE id = {strain[0]}") > int(strain[1]), "one gets an umbrella nobody left, once, and the chapel cannot agree what it means", out)
    out = act(a, do="sign", id=first[5], sign="thunderbolt")
    check(out[0] == "info" and num(f"SELECT state FROM v4_prayers WHERE id = {first[5]}") == 0, "a sign nobody has heard of is not sent", out)

    print("# omens, a prophet, and a faith")
    omens = whole(a.get(PAGE + "?v=omens")[2])
    keys = re.findall(r"name='omen' value='([a-z]+)'", omens)
    check(len(keys) >= 10 and "No two of them will agree" in omens and "Three more can go out today" in omens, "ten omens or more, and one or two nobody can agree about", keys)
    out = [act(a, "?v=omens", do="omen", omen=k, city=x) for k, x in ((keys[0], 0), (keys[-1], who["cities"][0]), (keys[5], who["cities"][1]), (keys[1], 0))]
    check([x[0] for x in out] == ["win", "win", "win", "info"] and num("SELECT COUNT(*) FROM v4_faith_acts WHERE kind = 'omen'") == 3, "three of them, and a fourth would only be weather", out)
    omens = whole(a.get(PAGE + "?v=omens")[2])
    check("Come back tomorrow" in omens and "name='omen'" not in omens and "Sent since this time yesterday" in omens, "and then the page offers no more")
    faiths = whole(a.get(PAGE + "?v=faiths&f=2")[2])
    likely = re.findall(r"<option value='(\d+)'", faiths.split("name='who'")[1].split("</select>")[0])
    check(1 <= len(likely) <= 8 and all(num(f"SELECT user_level FROM users WHERE userid = {x}") == 0 for x in likely), "up to eight people it could fall on, all of them residents", likely)
    kinds, out = together([a, twin], "?v=faiths&f=2", {"do": "prophet", "faith": 2, "who": likely[0]})
    check(kinds == ["info", "win"] and num("SELECT prophet FROM v4_faiths WHERE id = 2") == int(likely[0]) and num("SELECT COUNT(*) FROM v4_faith_acts WHERE kind = 'prophet'") == 1, "somebody becomes a prophet, once", out)
    sql("UPDATE v4_faiths SET ended = 1 WHERE id > 6")
    sql(f"UPDATE v4_chapels SET ended = 1 WHERE faith = 4 AND city = {who['cities'][2]}")
    for name, why in (("X", "3 to 40"), ("The Tenants", "that name"), ("The Holy Lamp", "religion"), ("<b>Lamp</b>", "3 to 40")):
        page = a.get(PAGE + "?v=faiths", {"do": "found", "name": name, "creed": "lamp", "line": "It is on.", "city": who["cities"][2], "verf": token(a.get(PAGE)[2])})[2]
        if said(page)[0] != "info" or why not in said(page)[2] or f"value='{html.escape(name)}'" not in page:
            check(False, "a name that will not do is refused, and what was typed is still there", (name, said(page)))
    post = {"do": "found", "name": "The Landing Light", "creed": "lamp", "line": "Somebody has left it on for us.", "city": who["cities"][2]}
    kinds, out = together([a, twin], "?v=faiths", post)
    f = sql("SELECT id, souls FROM v4_faiths WHERE name = 'The Landing Light'")
    check(kinds == ["info", "win"] and len(f) == 1 and int(f[0][1]) >= 8 and num(f"SELECT COUNT(*) FROM v4_chapels WHERE faith = {f[0][0]} AND ended = 0") == 1, "a faith is founded, once, with a chapel and people in it", out)
    faiths = whole(a.get(PAGE + "?v=faiths")[2])
    check("The Landing Light" in faiths and "One a day is plenty" in faiths and "name='name'" not in faiths, "it is on the page, and there is no second one today")

    print("# what it all came to")
    after = players()
    check(was == after, "no player has a penny, a point, a post, a gang or a place more or less than before any of it", [x for x in zip(was[0] + was[1], after[0] + after[1]) if x[0] != x[1]][:2])
    lines = public()
    told = [x for x in lines if re.search(r"\b(staff|admin|administrators?|moderators?|the owner of the game|player[123])\b", x, re.I)]
    check(len(lines) > 20 and not told, "nothing anybody can read says or hints whose hand it was", told[:3])
    check(not [x for x in lines if re.search(r"\{\w+\}", x)], "and every one of them has its names filled in", [x for x in lines if re.search(r"\{\w+\}", x)][:3])
    seen = [x for x in ("/faith.php", "/faith.php?f=2", "/residents.php", "/wire.php", "/power.php", "/explore.php", f"/viewuser.php?u={who['debt']}") if re.search(r"staff_faith|v4_faith_acts|administrator|<div class='fr[ ']", p.get(x)[2])]
    check(not seen, "and no page of the game has a door to it", seen)
    sql("INSERT INTO stafflog (user, time, action, ip) VALUES (1, UNIX_TIMESTAMP(), 'Counted the chairs', '127.0.0.1')")
    mine, theirs = a.get("/staff_logs.php?action=stafflogs")[2], clerk.get("/staff_logs.php?action=stafflogs")[2] + clerk.get("/staff_logs.php?action=stafflogs&q=Faith%3A")[2]
    check("Faith:" in mine and "Counted the chairs" in theirs and "Faith: " not in theirs, "the staff log keeps those lines for administrators", re.findall(r"Faith: [^<]*", theirs)[:2])
    book = whole(a.get(PAGE + "?v=done")[2])
    check(book.count("<li><span class='fr-ic'>") == min(15, acts()) and "What came of it" in book and "by admin" in book and all(w in book for w in ("Answered", "Refused", "A sign", "An omen", "A prophet", "Founded")), "what was done is all in the book, with what came of it", (acts(), book.count("What came of it")))

    print("# as much as there can be")
    sql("DELETE FROM v4_faith_acts WHERE kind = 'found'")
    town("fill")
    pages = looks(a, "with sixty prayers, nine faiths and a chapel on every corner", VIEWS + ["?st=48", "?st=9999", "?kind=debt", "?v=done&st=15"])
    check("staff-pages" in pages[""] and "<b>asks</b>" not in pages[""] and "&lt;b&gt;asks" in pages[""] and "nobody can remember more than that" in pages["?v=faiths"], "in pages of twelve, and with no room for a tenth faith")
    chapels = whole(pages["?v=chapels"])
    check(chapels.count("<li id='c") == num("SELECT COUNT(*) FROM v4_chapels WHERE ended = 0") and "At odds with" in chapels and "class='fr-shame'" in chapels, "every chapel is there, with where its plate really goes")
    sql("UPDATE v4_faiths SET ended = 1 WHERE id = 3")
    looks(a, "with a faith gone from under its chapels")
    sql("UPDATE v4_faiths SET ended = 0 WHERE id = 3")

    print("# standing still")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    page = looks(a, "with the residents paused")[""]
    n, i = acts(), re.search(r"id='p(\d+)'", whole(page)).group(1)
    out = [act(a, do="answer", id=i), act(a, do="refuse", id=i), act(a, "?v=omens", do="omen", omen="cat", city=0)]
    check("standing still" in page and all(x[0] == "info" and x[2] for x in out) and acts() == n, "nothing is done while they stand still, and it says so", out)

for f in ("staff_faith.php", "engine/mods/FaithRoom.php", "css/page/staff_faith.css", "tests/v4/faith_room_engine.php"):
    raw = open(os.path.join(ROOT, f), "rb").read()
    check(all(b < 128 for b in raw), f"{f} is plain letters")
view = open(os.path.join(ROOT, "engine/mods/FaithRoom.php")).read()
check(not re.search(r"\b(INSERT|UPDATE|DELETE|REPLACE)\b\s", view) and not re.search(r"->(insert|exec|run|transaction)\(", view), "what shows the desk changes nothing on it")
css = open(os.path.join(ROOT, "css/page/staff_faith.css")).read()
check("animation:" not in re.sub(r"@media \(prefers-reduced-motion:no-preference\)\{.*?\n\}", "", css, flags=re.S), "and nothing on it moves for whoever asked for less")
print("\n" + (f"{failed} of {done} failed" if failed else f"all good ({done})"))
sys.exit(1 if failed else 0)
