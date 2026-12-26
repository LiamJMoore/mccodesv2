#!/usr/bin/env python3
"""LMCodes: the economy, all of it. How a day is worked out (economy_engine.php), the Reserve (economy_bank_engine.php), moving, strikes and a month with every lever pulled (economy_people_engine.php),
and then the two pages, economy.php and staff_bank.php, on what that month has left behind.
python3 tests/v4/economy.py  (reinstalls the game it is run in, three times, the last of them with --world)"""
import gzip
import html.parser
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def before_midnight(seconds):
    """a day must not turn in the middle of a sum that counts in days"""
    left = 86400 - time.time() % 86400
    if left < seconds:
        time.sleep(left + 2)


def engine(name, last, fresh=()):
    """one of the three below the page, on a game of its own"""
    if fresh:
        c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
        r = subprocess.run(["php", "tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", *fresh], cwd=ROOT, capture_output=True, text=True, errors="replace")
        check(r.returncode == 0, "a fresh game", r.stdout[-300:] + r.stderr[-300:])
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
    before_midnight(150)
    print(f"\n## {name}", flush=True)
    r = subprocess.run(["php", f"tests/v4/{name}.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.rstrip(), flush=True)
    check(r.returncode == 0 and last in r.stdout, f"{name}.php went to its end", r.stderr[-600:])


engine("economy_engine", "economy done")
engine("economy_bank_engine", "", ["--force"])
engine("economy_people_engine", "people done", ["--force", "--world"])

print("\n## the pages")
sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
before_midnight(120)


class Whole(html.parser.HTMLParser):
    """every tag that opens closes, in order; no id twice"""
    VOID = {"input", "br", "img", "meta", "link", "hr", "wbr", "path", "rect", "circle", "use", "line", "polyline", "polygon", "ellipse"}

    def __init__(self):
        super().__init__()
        self.open, self.bad, self.ids = [], [], []

    def handle_starttag(self, tag, attrs):
        "id" in dict(attrs) and self.ids.append(dict(attrs)["id"])
        tag in self.VOID or self.open.append(tag)

    def handle_startendtag(self, tag, attrs):
        "id" in dict(attrs) and self.ids.append(dict(attrs)["id"])

    def handle_endtag(self, tag):
        if tag not in self.VOID and (not self.open or self.open.pop() != tag):
            self.bad.append(tag)


def body(page, title):
    """what is between the shell and the footer, from the page's own heading on"""
    at = page.find(title)
    return page[at:].split("<footer")[0] if at >= 0 else ""


def looks(s, paths, title, when):
    wrong, out = [], {}
    for path in paths:
        code, _, page = s.get(path)
        out[path] = body(page, title)
        n = int((re.search(r'class="foot">(\d+) queries', page) or [0, 999])[1])
        size = len(gzip.compress(page.encode("latin-1")))
        w = Whole()
        w.feed(out[path][len(title):].split("</main>")[0])
        broken = re.findall(r"<b>(?:Warning|Notice|Fatal error|Deprecated).{0,200}|Uncaught.{0,200}", page)[:2]
        if code != 200 or out[path] == "" or broken or n > 24 or size > 24000 or len(set(w.ids)) != len(w.ids) or w.open[1:]:
            wrong.append((path, code, len(out[path]), broken, n, size, [i for i in w.ids if w.ids.count(i) > 1], w.open, w.bad[:4]))
    check(not wrong, f"{len(paths)} looks {when}: each whole, in 24 queries and 24000 bytes", wrong)
    return out


OURS = ["v4_econ", "v4_econ_days", "v4_econ_acts", "v4_econ_banks", "v4_econ_strikes", "v4_econ_log"]


def ours():
    return [sql(f"SELECT * FROM {t} ORDER BY 1, 2") for t in OURS] + [sql("SELECT conf_value FROM settings WHERE conf_name LIKE 'engine_econ%'")]


def money():
    """what every player has, to the dollar, and what they have it in"""
    return [sql("SELECT userid, money, bankmoney, cybermoney, crystals, level FROM users WHERE user_level <> 0 ORDER BY userid"),
            sql("SELECT i.* FROM inventory AS i INNER JOIN users AS u ON u.userid = i.inv_userid AND u.user_level <> 0 ORDER BY i.inv_id"),
            sql("SELECT id, till, state FROM v4_firms WHERE npc = 0 ORDER BY id"),
            sql("SELECT s.firm, s.userid, s.post, s.wage FROM v4_firm_staff AS s INNER JOIN users AS u ON u.userid = s.userid AND u.user_level <> 0 ORDER BY s.userid"), sql("SELECT gangID, gangMONEY, gangCRYSTALS FROM gangs ORDER BY gangID")]


VIEWS = ["", "?v=cities", "?v=reserve", "?v=record", "?v=how", "?city=1", "?city=2", "?city=14"]
STAFF = r"\b(administrator|staff|moderator|admin|lever)\b"
HEAD, DESK = "The Cost of Living</h3>", "The Reserve"
num = lambda q: int(sql(q)[0][0])  # noqa: E731

with Server(int(os.environ.get("MCC_TEST_PORT", 21700))) as srv:
    a, twin, p, out = Session(srv.base), Session(srv.base), Session(srv.base), Session(srv.base)
    check(a.login("admin", "adminpass1")[0] and twin.login("admin", "adminpass1")[0] and p.login("player1", "playerpass1")[0], "the owner, twice, and a player")

    print("# what everybody reads")
    was, has = ours(), money()
    seen = looks(p, ["/economy.php" + v for v in VIEWS], HEAD, "after a month of it")
    odd = looks(p, ["/economy.php" + v for v in ("?city[]=1&v[]=x", "?city=9999", "?city=-1", "?v=%27%22%3Cx", "?v=record&before=3", "?v=record&before[]=x")], HEAD, "at nonsense")
    check(was == ours() and has == money(), "reading it changes nothing")
    said = [(k, m) for k, v in {**seen, **odd}.items() for m in re.findall(STAFF, re.sub(r"<[^>]*>", " ", v), re.I)]
    check(not said and not [v for v in odd.values() if "'\"<x" in v or "%27%22%3Cx" in v], "nowhere does it say that anybody has it done", said)
    check("You are never charged" in seen["/economy.php"] and "<svg" in seen["/economy.php"] and "<table" in seen["/economy.php"], "it says it is not their bill, and draws its lines with the same in figures beside them")
    check("The Orrery Savings House" in seen["/economy.php?v=reserve"] and "The Reserve" in seen["/economy.php?v=record"], "the savings houses are there, and the record")
    code, headers, page = out.get("/economy.php")
    check(HEAD not in page and code in (200, 302, 303), "whoever has not logged in sees none of it", code)
    check("economy.php" in p.get("/explore.php")[2], "it is on the map of the city")

    print("# who may touch it")
    leaks = [x for x in ("/staff_bank.php", "/staff_bank.php?pull=print&percent=8") if p.get(x)[0] != 403 or "rv-" in p.get(x)[2]]
    for post in ({"do": "pull", "lever": "rate", "rate": 5}, {"do": "stop", "id": 1}):
        code, _, page = p.get("/staff_bank.php", post)
        leaks += [post] if code != 403 or "rv-" in page else []
    sql("INSERT INTO staff_roles (name, manage_users, view_logs) VALUES ('Clerk', 1, 1); INSERT INTO users_roles (userid, staff_role) VALUES (3, LAST_INSERT_ID()); UPDATE users SET user_level = 2 WHERE userid = 3")
    clerk = Session(srv.base)
    clerk.login("player2", "playerpass2") if not clerk.login("player2", "playerpass1")[0] else None
    page = clerk.get("/staff_bank.php")[2]
    check(not leaks and was == ours(), "a player gets 403, looking or pressing, and nothing is changed", leaks)
    check("rv-" not in page and "staff_bank.php'" not in clerk.get("/staff.php")[2], "nor do staff who are not administrators", page[-400:])
    check("staff_bank.php" in a.get("/staff.php")[2] or "staff_bank.php" in a.get("/staff_residents.php")[2], "an administrator finds it in the menu")

    print("# the Reserve's own room")
    has = money()
    token = lambda page: re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", page)[1]  # noqa: E731
    desk = looks(a, ["/staff_bank.php", "/staff_bank.php?city=2", "/staff_bank.php?city[]=x"], DESK, "at the desk")["/staff_bank.php"]
    check(desk.count("name='pull'") + desk.count('name="pull"') >= 7 and "What was done before" in desk, "seven levers, and what was done before", desk.count("name='pull'"))
    sql("UPDATE v4_econ_acts SET at = at - 90 * 86400, `until` = `until` - 90, state = IF(state = 'on', 'off', state); UPDATE v4_econ_banks SET health = 30, state = 'open', cut = 0 WHERE id = 4; UPDATE v4_firms SET till = 10 WHERE npc = 1 AND city = 3")
    was = ours()
    asks = {"rate": "rate=7.5", "print": "percent=8", "burn": "percent=3", "cap": "good=bread&city=0&max=90&days=5", "bailout": "to=house:4", "holiday": "city=2&days=4", "fail": "bank=0", "bailout&": "to=firms:3"}
    docket = looks(a, [f"/staff_bank.php?pull={k}&{v}" for k, v in asks.items()], DESK, "at what a lever would do")
    check(was == ours() and not [k for k, v in docket.items() if "Pull it" not in v], "every lever says what it does before it is pulled, and looking pulls nothing", [re.findall(r"class='[^']*(?:bad|error)[^>]*>.{0,200}", v)[:2] for v in docket.values() if "Pull it" not in v])
    bad = ["rate=-5", "rate=20.1", "rate=7.55", "rate[]=7"] + ["", "percent=0&pull=print", "percent=16&pull=print", "percent=3%20OR%201&pull=print", "good=gold&city=0&max=90&days=5&pull=cap", "good=bread&city=77&max=90&days=5&pull=cap", "city=2&days=99&pull=holiday", "bank=9&pull=fail", "to=house:9&pull=bailout", "to[]=x&pull=bailout"]
    let = [q for q in bad if "Pull it" in a.get("/staff_bank.php?pull=rate&" + q if "pull=" not in q else "/staff_bank.php?" + q)[2]]
    check(not let, f"{len(bad)} kinds of nonsense are not offered to be pulled", let)

    form = {"do": "pull", "lever": "rate", "rate": 120}
    a.get("/staff_bank.php", form)
    a.get("/staff_bank.php", dict(form, verf="guessed"))
    check(was == ours(), "without the form's own token nothing is pulled")
    logs = num("SELECT COUNT(*) FROM stafflog")
    tokens = [token(s.get("/staff_bank.php?pull=rate&rate=12")[2]) for s in (a, twin)]
    gate, codes = threading.Barrier(2), []

    def press(s, t):
        gate.wait()
        codes.append(s.get("/staff_bank.php", dict(form, verf=t))[0])
    both = [threading.Thread(target=press, args=x) for x in zip((a, twin), tokens)]
    [t.start() for t in both]
    [t.join() for t in both]
    check(codes == [303, 303] and num("SELECT COUNT(*) FROM v4_econ_acts WHERE state = 'on' AND lever = 'rate'") == 1 and num("SELECT want FROM v4_econ") == 120 and num("SELECT COUNT(*) FROM stafflog") == logs + 1, "two press at once: it is pulled once, and logged once", (codes, sql("SELECT * FROM v4_econ_acts WHERE state = 'on'")))
    act = num("SELECT id FROM v4_econ_acts WHERE state = 'on' AND lever = 'rate'")
    a.get("/staff_bank.php", {"do": "stop", "id": act, "verf": token(a.get("/staff_bank.php")[2])})
    check(num("SELECT COUNT(*) FROM v4_econ_acts WHERE state = 'on'") == 0 and num("SELECT want = rate FROM v4_econ") == 1 and num("SELECT COUNT(*) FROM stafflog") == logs + 2, "it can be stopped, and that is logged too")
    check(money() == has, "and no player has a dollar more or less for any of it")
    check(not re.search(STAFF, " ".join(x[0] for x in sql("SELECT line FROM v4_econ_log")), re.I), "what the public hears of it is that the Reserve did it")

    print("# when there is little to say")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    looks(p, ["/economy.php", "/economy.php?v=cities"], HEAD, "with the residents standing still")
    still = looks(a, ["/staff_bank.php", "/staff_bank.php?pull=print&percent=8"], DESK, "at a desk with nobody to steer")
    check("Pull it" not in str(still) and "standing still" in str(still), "and no lever to pull")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_paused'")
    sql("DELETE FROM v4_econ_days WHERE day < (SELECT * FROM (SELECT MAX(day) FROM v4_econ_days) AS x)")
    looks(p, ["/economy.php" + v for v in VIEWS], HEAD, "on the first day")
    looks(a, ["/staff_bank.php"], DESK, "on the first day")
    for t in ("v4_econ_days", "v4_econ_acts", "v4_econ_log", "v4_econ_strikes"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM settings WHERE conf_name LIKE 'engine_econ%'")
    looks(p, ["/economy.php" + v for v in VIEWS], HEAD, "before it")
    looks(a, ["/staff_bank.php", "/staff_bank.php?city=2"], DESK, "before it")
    broken = [f for f in ("/trade.php", "/convoy.php", "/port.php") for x in [p.get(f)] if x[0] != 200 or re.search(r"<b>(?:Warning|Notice|Fatal error|Deprecated)|Uncaught", x[2])]
    check(not broken, "and freight is as it was, with no economy at all", broken)

print("# what is sent")
size = {f: len(gzip.compress(open(os.path.join(ROOT, "css/page", f), "rb").read())) for f in ("economy.css", "staff_bank.css")}
check(max(size.values()) < 9000, "neither page is heavy", size)
files = [os.path.join(ROOT, f) for f in ("economy.php", "staff_bank.php", "css/page/economy.css", "css/page/staff_bank.css")] + [os.path.join(ROOT, "engine/mods", f) for f in os.listdir(os.path.join(ROOT, "engine/mods")) if f.startswith("Economy")]
check(not [f for f in files if any(b > 126 for b in open(f, "rb").read())], "plain letters in every file")
view = open(os.path.join(ROOT, "engine/mods/EconomyView.php")).read() + open(os.path.join(ROOT, "engine/mods/EconomyBankView.php")).read()
check(not re.search(r"->(insert|exec|run|transaction)\(", view), "what draws the pages writes nothing")
names = [n for f in files if f.endswith(".php") for n in re.findall(r"^const (MCC_[A-Z_]+)|^function ([a-z_0-9]+)\(", open(f).read(), re.M)]
names = [x or y for x, y in names]
check(len(names) == len(set(names)), "no name is given twice", [n for n in set(names) if names.count(n) > 1])
print("\n" + (f"{failed} failed" if failed else "economy: all good"))
sys.exit(1 if failed else 0)
