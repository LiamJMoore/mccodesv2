#!/usr/bin/env python3
"""Halls full of machines: the rules (up_lab_engine.php), then the real pages, with several browsers at once, prices and choices
from the browser, names, empty rows, and a game from before there were any.  python3 tests/v4/up_lab.py  (needs a fresh game from tools/dev/setup.php)"""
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
P1, P2, P3 = ("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3")        # users 2, 3 and 4
LAB = "/lab.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def page(s, path=LAB):
    return s.get(path)[2]


def fields(html):
    """the token and the number of changes the page was drawn from"""
    v, n = re.search(r"name='verf' value='([^']+)'", html), re.search(r"name='ver' value='(\d+)'", html)
    return {"verf": v.group(1) if v else "", "ver": n.group(1) if n else "0"}


def act(s, path=LAB, **post):
    return s.get(path, dict(fields(page(s, path)), **post))[2]


def said(html):
    m = re.search(r"class='outcome.*?</section>", html, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(nothing)"


def at_once(srv, many, who=P1, path=LAB, **post):
    """n browsers of one player, each with the page open, all pressing at the same moment"""
    ready = []
    for _ in range(many):
        s = Session(srv.base)
        s.login(*who)
        ready.append((s, dict(fields(page(s, path)), **post)))
    gate, out = threading.Barrier(many), []

    def go(s, p):
        gate.wait()
        out.append(s.get(path, p)[2])
    ts = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def broken(html):
    return re.search(r"Critical Error|<b>(Fatal error|Warning|Notice|Deprecated)</b>|Something broke", html) is not None


def cash(u=2):
    return num(f"SELECT money FROM users WHERE userid = {u}")


def today():
    return int(php("echo firm_today();"))


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def lab(uid=2, racks='{"2":[8,0,1]}', **row):
    d = today()
    r = dict(city=1, place=1, cool=2, till=50000, day=d - 1, seen=d, opened=d - 9, diary="'[]'")
    r.update(row)
    for t in ("v4_labs", "v4_lab_lets", "v4_lab_models", "v4_lab_clients"):
        sql(f"DELETE FROM {t} WHERE userid = {uid}")
    sql(f"INSERT INTO v4_labs (userid, racks, " + ", ".join(f"`{k}`" for k in r) + f") VALUES ({uid}, '{racks}', " + ", ".join(str(v) for v in r.values()) + ")")


def model(uid=2, **row):
    r = dict(name="'Beryl'", trade="'words'", source="'press'", manner="'plain'", state="'shelf'", done=400, skill=70, seed=7, habits="'pr1,a2'", made=today())
    r.update(row)
    sql(f"INSERT INTO v4_lab_models (userid, " + ", ".join(f"`{k}`" for k in r) + f") VALUES ({uid}, " + ", ".join(str(v) for v in r.values()) + ")")
    return num("SELECT MAX(id) FROM v4_lab_models")


def before(srv, s):
    """a game installed long ago, with none of it"""
    had = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    sql("DROP TABLE v4_labs, v4_lab_lets, v4_lab_models, v4_lab_clients, v4_lab_bench")
    sql("DELETE FROM settings WHERE conf_name LIKE 'engine_lab_%'")
    sql("UPDATE settings SET conf_value = '" + ",".join(x for x in had.split(",") if x not in ("365", "366", "367")) + "' WHERE conf_name = 'engine_schema_steps'")
    code, _, html = s.get(LAB)
    check(code == 200 and not broken(html) and num("SELECT COUNT(*) FROM settings WHERE conf_name LIKE 'engine_lab_%'") == 2 and one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'") == had, "a game from before is given its tables by the first page anybody opens")
    out = php("foreach ([365, 366, 367] as $n) { foreach (require glob(\"engine/schema/{$n}-*.php\")[0] as $q) { $db->change_table($q); } } echo 'fine', $db->value(\"SELECT COUNT(*) FROM settings WHERE conf_name LIKE 'engine_lab_%'\");")
    check(out == "fine2", "and the steps can be run again without harm", out)
    check(php("$set['engine_lab_mw'] = ''; echo lab_power(); unset($set['engine_lab_mw']); echo lab_power();") == "3838", "the grid is told a figure even where nobody has a lab")


def opening(srv, s):
    sql("UPDATE users SET level = 11, money = 20000, location = 3 WHERE userid = 2")
    html = page(s)
    check("before level 12" in html and "do' value='open'" not in html and "Vantage" in html, "too early for a lab, but the bench can be read")
    out = act(s, do="open")
    check(num("SELECT COUNT(*) FROM v4_labs") == 0 and cash() == 20000, "and asking for one anyway opens nothing", said(out))
    sql("UPDATE users SET level = 12 WHERE userid = 2")
    s.get(LAB, {"do": "open"})
    check(num("SELECT COUNT(*) FROM v4_labs") == 0, "nor does a post without the page's token")
    outs = at_once(srv, 5, do="open")
    check(num("SELECT COUNT(*) FROM v4_labs") == 1 and cash() == 14000 and num("SELECT COUNT(*) FROM v4_lab_models") == 1 and num("SELECT city FROM v4_labs") == 3, "five browsers at once: one unit, paid for once, with Derek in it", [said(o) for o in outs])
    html = page(s, "/lab.php?t=models")
    check("Derek" in html and "Asks after somebody called Brian" in html and html.count("Hire it out") == 3, "Derek can be hired out on the first day")
    d = num("SELECT id FROM v4_lab_models")
    act(s, "/lab.php?t=models", do="hire", id=d, client="cards")
    check(one("SELECT state FROM v4_lab_models") == "hired" and num("SELECT fee FROM v4_lab_models") > 10, "to a maker of greeting cards")


def money(srv, s):
    lab()
    sql("UPDATE users SET level = 20, money = 100000 WHERE userid = 2")
    g = int(php("echo lab_gen(firm_today());"))
    price = int(php(f"echo lab_rack_price({g}, firm_today());"))
    at_once(srv, 6, do="buy", gen=g, n=2, price=1, sum=1)
    racks = json.loads(one("SELECT racks FROM v4_labs WHERE userid = 2"))
    check(racks[str(g)][0] == 2 and cash() == 100000 - 2 * price, "two racks from six browsers at once: two, at the city's price and not the browser's", (racks, cash()))
    at = cash()
    for bad in (dict(gen=g + 1, n=1), dict(gen=0, n=1), dict(n=1), dict(gen=g, n=0), dict(gen=g, n=999), dict(gen=g, n="1e9")):
        act(s, do="buy", **bad)
    act(s, do="sell", gen=2, n=9)
    act(s, do="sell", n=1)
    act(s, do="cool", to=9)
    act(s, do="place", to=3)
    check(cash() == at and num("SELECT place FROM v4_labs WHERE userid = 2") == 1, "racks not yet made, too many, none, or a hall too large for the player: nothing", cash())
    resale = int(php("echo lab_rack_resale(2, 0, firm_today());"))
    owns = 50000 + 8 * resale + 2 * int(php(f"echo lab_rack_resale({g}, 0, firm_today());"))
    check(int(php("echo worth_of($db->row('SELECT * FROM users WHERE userid = 2'))['parts']['lab'] ?? 0;")) == owns, "racks and till are in the player's books: money put into a hall is not money gone", owns)
    at_once(srv, 5, do="sell", gen=2, n=8)
    check(cash() == at + 8 * resale and "2" not in json.loads(one("SELECT racks FROM v4_labs WHERE userid = 2")), "eight sold from five browsers: eight are paid for")
    lab()
    act(s, do="staff", post="sales", who=1)
    act(s, do="staff", post="sales", who=0)
    check(num("SELECT till FROM v4_labs WHERE userid = 2") == 50000 - 85 and num("SELECT sales FROM v4_labs WHERE userid = 2") == 0, "somebody taken on for a minute is paid for the day")
    lab(till=20, sales=1)
    act(s, do="staff", post="sales", who=2)
    check(num("SELECT till FROM v4_labs WHERE userid = 2") == 20 and num("SELECT sales FROM v4_labs WHERE userid = 2") == 1, "and does not go, or make way, without it")
    lab(till=700)
    at = cash()
    at_once(srv, 6, do="take", sum=700)
    check(cash() == at + 700 and num("SELECT till FROM v4_labs WHERE userid = 2") == 0, "the till is emptied once")
    act(s, do="take", sum=1)
    act(s, do="take", sum=-500)
    act(s, do="put", sum=99999999999999)
    act(s, do="put", sum=10 ** 8)
    check(cash() == at + 700 and num("SELECT till FROM v4_labs WHERE userid = 2") == 0, "nothing comes out of an empty one, and nobody puts in what they have not got")
    lab(till=-300)
    html = page(s)
    act(s, do="buy", gen=g, n=1)
    check("The lights are off" in html and cash() == at + 700, "with the lights off nothing can be bought")
    act(s, do="put", sum=300)
    check(num("SELECT till FROM v4_labs WHERE userid = 2") == 0 and "The lights are off" not in page(s), "until what is owing is paid")


def work(srv, s, p2):
    lab()
    act(s, do="let", slot=0)
    sql("DELETE FROM v4_lab_lets")
    small = min(range(3), key=lambda i: int(php(f"echo lab_offers(lab_of(2), firm_today())[{i}]['thrums'];")))
    at_once(srv, 6, do="let", slot=small, thrums=1, rate=999, days_left=99)
    rows = sql("SELECT thrums, rate, days_left FROM v4_lab_lets WHERE userid = 2")
    check(len(rows) == 1 and int(rows[0][0]) > 1 and int(rows[0][1]) < 160 and int(rows[0][2]) <= 5, "a customer let in from six browsers is in once, on their own terms", rows)
    act(s, do="let", slot=small)
    act(s, do="let", slot=7)
    act(s, do="let")
    check(num("SELECT COUNT(*) FROM v4_lab_lets WHERE userid = 2") == 1, "the same one does not come twice in a day, and nobody comes who was not at the door")

    # lessons
    lab()
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    good = dict(do="train", source="press", trade="words", manner="plain", days=5, share=50, name="Our Kevin")
    outs = at_once(srv, 5, path="/lab.php?t=train", **good, cost=0, skill=99)
    m = sql("SELECT name, state, thrums, skill, days_left, done FROM v4_lab_models WHERE userid = 2")
    cost = int(php(f"echo lab_data_cost('press', {m[0][2] if m else 0}, 5);"))
    check(len(m) == 1 and m[0][:2] == ["Our Kevin", "training"] and 60 < int(m[0][3]) < 70 and cash() == 100000 - cost and cost > 0, "one model begins, whatever the browsers say it costs and is worth", (m, cash(), [said(o) for o in outs]))
    for bad in (dict(name="<script>x"), dict(name="A"), dict(name="x" * 60), dict(name="Bob\"'><b>"), dict(source="gold"), dict(days=3), dict(share=300), dict(trade="law"), dict(manner=""), dict(source="self"), dict(share=100, name="Caf\xe9")):
        act(s, "/lab.php?t=train", **dict(good, **bad))
    left = [r[0] for r in sql("SELECT name FROM v4_lab_models WHERE userid = 2 ORDER BY id")]
    check(left[:1] == ["Our Kevin"] and all(re.fullmatch(r"[A-Za-z][A-Za-z '.-]{1,23}", n) for n in left) and len(left) <= 2, "no strange names, sources, terms or trades, and no copy of a model that does not exist", left)

    # a night to decide about, then a letter
    sql("DELETE FROM v4_lab_models")
    i = model(state="'training'", thrums=20, days_left=3, made=0, ask="'q1'", done=20)
    html = page(s)
    act(p2, do="ask", id=i, way="on")
    act(s, do="ask", id=i, way="perhaps")
    at_once(srv, 6, do="ask", id=i, way="back")
    act(s, do="ask", id=i, way="on")
    check("the word &quot;marrow&quot;" in html and sql(f"SELECT ask, days_left, skill FROM v4_lab_models WHERE id = {i}") == [["q1!", "4", "70"]], "what came up in the night is decided once, by its owner", sql("SELECT ask, days_left, skill FROM v4_lab_models"))
    sql("DELETE FROM v4_lab_models")
    i = model(state="'claimed'", claim=900, source="'bins'")
    at = cash()
    check("A dentist in Vesper" in page(s), "a letter about what it read")
    at_once(srv, 6, do="claim", id=i, way="pay", claim=1)
    check(cash() == at - 900 and one(f"SELECT state FROM v4_lab_models WHERE id = {i}") == "shelf", "is paid once, in full")
    sql(f"UPDATE v4_lab_models SET state = 'claimed', claim = 900 WHERE id = {i}")
    at_once(srv, 6, do="claim", id=i, way="fight")
    check(num("SELECT till FROM v4_labs WHERE userid = 2") in (50000, 48560) and cash() == at - 900, "or fought once, and then costs nothing or what the page said")

    # hiring out
    sql(f"UPDATE v4_lab_models SET state = 'shelf', claim = 0 WHERE id = {i}")
    act(s, "/lab.php?t=models", do="hire", id=i, client="desk")
    act(p2, "/lab.php?t=models", do="hire", id=i, client="courier")
    check(one(f"SELECT state FROM v4_lab_models WHERE id = {i}") == "shelf", "the police do not hire a writer, and nobody hires out somebody else's")
    at_once(srv, 6, path="/lab.php?t=models", do="hire", id=i, client="courier", fee=999999, days=99)
    fee = num(f"SELECT fee FROM v4_lab_models WHERE id = {i}")
    check(sql(f"SELECT state, client, days_left FROM v4_lab_models WHERE id = {i}") == [["hired", "courier", "7"]] and 100 < fee < 5000, "hired from six browsers, at the client's own fee", fee)
    j = model()
    act(s, "/lab.php?t=models", do="hire", id=j, client="courier")
    sql(f"INSERT INTO v4_lab_clients (userid, client, sour) VALUES (2, 'cards', {today() + 5})")
    act(s, "/lab.php?t=models", do="hire", id=j, client="cards")
    act(s, "/lab.php?t=models", do="gone", id=i)
    check([r[0] for r in sql("SELECT state FROM v4_lab_models ORDER BY id")] == ["hired", "shelf"], "one client takes one, a sour one takes none, and one at work cannot be switched off")
    act(s, "/lab.php?t=models", do="back", id=i)
    act(s, "/lab.php?t=models", do="gone", id=i)
    check(num(f"SELECT COUNT(*) FROM v4_lab_models WHERE id = {i} AND state = 'gone'") == 1 and "href='lab.php?t=models" in page(s), "called back, it can be")

    # its own company
    d = today()
    sql("DELETE FROM v4_firms WHERE owner IN (2, 3)")
    for u in (2, 3):
        sql(f"INSERT INTO v4_firms (owner, class, kind, name, opened, till, `day`, tended, st) VALUES ({u}, 1, 'stand', 'Late Final {u}', 1, 500, {d - 1}, {d - 2}, '{{}}')")
    mine, theirs = [num(f"SELECT id FROM v4_firms WHERE owner = {u}") for u in (2, 3)]
    act(s, "/lab.php?t=models", do="mind", id=j, firm=theirs)
    check(one(f"SELECT state FROM v4_lab_models WHERE id = {j}") == "shelf" and num(f"SELECT tended FROM v4_firms WHERE id = {theirs}") <= d, "it does not mind somebody else's shop")
    at_once(srv, 5, path="/lab.php?t=models", do="mind", id=j, firm=mine)
    check(num(f"SELECT tended FROM v4_firms WHERE id = {mine}") == d + 7 and one(f"SELECT client FROM v4_lab_models WHERE id = {j}") == "own" and num(f"SELECT till FROM v4_firms WHERE id = {mine}") == 500, "in its owner's own it does, for a week, and touches no money")
    php(f"firm_change({mine}, 2, 'x', (int)$db->value('SELECT ver FROM v4_firms WHERE id = {mine}'), fn (array &$f): array => ['ok']);")
    check(num(f"SELECT tended FROM v4_firms WHERE id = {mine}") == d + 7, "and its owner changing something there does not send it home")
    act(s, "/lab.php?t=models", do="back", id=j)
    check(num(f"SELECT tended FROM v4_firms WHERE id = {mine}") == d and one(f"SELECT state FROM v4_lab_models WHERE id = {j}") == "shelf", "called back on the first day, the week in the chair goes with it")
    html = s.get(f"/business.php?id={mine}")
    check(html[0] == 200 and not broken(html[2]), "and the company's own page is none the worse")
    sql("DELETE FROM v4_firms WHERE owner IN (2, 3)")


def midnight(srv, s):
    """days that ended while nobody looked are closed once, though six pages ask at the same moment"""
    d = today()
    lab(day=d - 3, seen=d - 2, till=5000)
    sql(f"INSERT INTO v4_lab_lets (userid, day, slot, who, thrums, rate, days_left) VALUES (2, {d - 3}, 0, 'bakers', 20, 100, 1)")
    ready = [Session(srv.base) for _ in range(6)]
    [x.login(*P1) for x in ready]
    ts = [threading.Thread(target=page, args=(x,)) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    book = json.loads(one("SELECT diary FROM v4_labs WHERE userid = 2"))
    keep = 5000 + sum(b["let"] + b["spill"] + b["hire"] - b["rent"] - b["staff"] - b["power"] for b in book)
    check(len(book) == 2 and book[1]["let"] == 660 and book[0]["let"] == 0 and num("SELECT till FROM v4_labs WHERE userid = 2") == keep and num("SELECT COUNT(*) FROM v4_lab_lets WHERE userid = 2") == 0, "two midnights, closed once each, and the till agrees with the book", (book, keep))
    old = fields(page(s))
    sql(f"UPDATE v4_labs SET day = {d - 2} WHERE userid = 2")
    at = cash()
    out = s.get(LAB, dict(old, do="buy", gen=int(php("echo lab_gen(firm_today());")), n=1))[2]
    check(cash() == at and "The day turned" in out, "a page from before midnight buys nothing at the new day's price", said(out))

    # power has the Grid's price, it is paid from the till and never from the meter at home, and the Grid hears of a model that is ready
    lab(day=d - 3, seen=d - 2, till=5000)
    model(state="'training'", thrums=20, days_left=1, made=0, done=380)
    sql("DELETE FROM v4_grid_deeds; DELETE FROM v4_meter_use")
    out = php("lab_do(2, null, null); lab_do(2, null, null); $t = firm_today(); echo json_encode([lab_price($t) === min(400, (int)grid_now(firm_midnight($t) - 43200)['price']), (int)$db->value('SELECT COUNT(*) FROM v4_meter_use')]);")
    book = json.loads(one("SELECT diary FROM v4_labs WHERE userid = 2"))
    keep = 5000 + sum(b["let"] + b["spill"] + b["hire"] - b["rent"] - b["staff"] - b["power"] for b in book)
    check(out == "[true,0]" and all(b["power"] > 0 for b in book) and num("SELECT till FROM v4_labs WHERE userid = 2") == keep and sql("SELECT userid, what FROM v4_grid_deeds") == [["2", "trained"]], "power has the Grid's price and is paid from the till once, never on the meter at home, and the Grid hears that a model is ready", (out, book, keep))

    # the bench is marked once a week, whoever comes first
    sql("DELETE FROM v4_lab_bench")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_lab_week'")
    sql("DELETE FROM v4_lab_models")
    m = model(skill=97, done=100, cups=0)
    sql("DELETE FROM events WHERE evUSER = 2")
    ts = [threading.Thread(target=page, args=(x, "/lab.php?t=bench")) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(num(f"SELECT cups FROM v4_lab_models WHERE id = {m}") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%came first%'") == 1, "six come to the bench on Monday morning: one cup, and word of it once")
    html = page(s, "/lab.php?t=bench")
    check("mine p1" in html and "Beryl" in html and "preport.php" in html, "it is on the board, and a bad name can be reported")


def odd(srv, s):
    """rows as nobody left them, and somebody else's words"""
    fine = []
    d = today()
    for racks, diary in (("", "''"), ("null", "'null'"), ("[]", "'[1, null, {}]'"), ('{"2":[3]}', '\'[{"d":1,"notes":["<script>alert(1)</script>",[1]]}]\''), ('{"900":[2,99999,1],"x":"y"}', "'{'")):
        lab(racks=racks, diary=diary, place=9, cool=9)
        model(name="'<i>x</i>'", habits="'zz,,a1'", up=5, up_until=d + 1)
        model(trade="'gone'")
        model(state="'training'", source="'exam'", thrums=5, days_left=2, made=0, ask="'zz'")
        model(state="'hired'", client="'nobody'", days_left=3)
        sql(f"INSERT INTO v4_lab_lets (userid, day, slot, who, thrums, rate, days_left) VALUES (2, {d}, 0, 'nobody', 2, 100, 3)")
        for t in ("", "?t=models", "?t=train", "?t=bench", "?t[]=1&m=x&q=sum", "?t=zz"):
            html = page(s, LAB + t)
            fine.append(not broken(html) and "<script>alert" not in html and "<i>x</i>" not in html)
    check(all(fine), "empty, broken and strange rows are drawn without fault, and nothing is printed as it was typed", fine)
    lab(day=d - 2, seen=d - 1, racks='{"2":[8,0,1]}')
    model(state="'hired'", client="'nobody'", days_left=1)
    sql(f"INSERT INTO v4_lab_lets (userid, day, slot, who, thrums, rate, days_left) VALUES (2, {d - 1}, 0, 'nobody', 2, 100, 1)")
    check(not broken(page(s)) and num("SELECT day FROM v4_labs WHERE userid = 2") == d - 1, "and a day with them in it can be closed")

    # asking
    lab()
    m = model()
    qs = [page(s, f"/lab.php?t=models&m={m}&q={q}") for q in ("warm", "sum", "day", "bars", "power", "count", "me", "wrong")]
    check(all("<blockquote>" in x and ("And it is so." in x or "It is not so." in x) for x in qs) and "<blockquote>" not in page(s, f"/lab.php?t=models&m={m}&q=<b>"), "a model answers each of its questions, and the page says how it really is")

    # what a full page costs
    lab(racks='{"3":[20,100,1],"2":[4,0,1]}', night=1, sales=2)
    for i in range(4):
        model(seed=i + 1, trade=["'words'", "'sums'", "'faces'", "'odds'"][i], habits="'pr1,a2,b4'")
    for t in ("", "?t=models", "?t=train", "?t=bench"):
        n, size = [], 0
        for _ in range(3):
            html = page(s, LAB + t)
            n.append(int(re.search(r'class="foot">(\d+) queries', html).group(1)))
            size = len(gzip.compress(html.encode("latin-1")))
        check(min(n) <= 24 and size <= 24000, f"lab.php{t}: {min(n)} queries, {size} bytes", (n, size))
    for f in ("css/page/lab.css", "js/page/lab.js"):
        check(len(gzip.compress(open(os.path.join(ROOT, f), "rb").read())) <= 9000, f"{f} is within its budget")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("You are in jail" in page(s), "not from a cell")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8767"))) as srv:
        s, p2 = Session(srv.base), Session(srv.base)
        s.login(*P1)
        s.get("/index.php")
        p2.login(*P2)
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE users SET money = 100000, level = 20 WHERE userid = 3")
        before(srv, s)
        opening(srv, s)
        money(srv, s)
        lab(3)
        work(srv, s, p2)
        midnight(srv, s)
        odd(srv, s)
        r = subprocess.run(["php", "tests/v4/up_lab_engine.php"], capture_output=True, text=True, cwd=ROOT)
        print(r.stdout.strip() + r.stderr.strip())
        check(r.returncode == 0, "the rules")
    print("\nall fine" if not failed else f"\n{failed} FAILED")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
