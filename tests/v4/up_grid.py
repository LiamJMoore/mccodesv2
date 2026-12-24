#!/usr/bin/env python3
"""LMCodes: the Grid. The system by itself on half hours that never change (up_grid_engine.php), what plant pays (tools/dev/grid_sim.php), then the pages:
buying, telling, taking and selling, the same thing asked for from several browsers at once, and figures forged in the browser.

    python3 tests/v4/up_grid.py

Needs a fresh game from tools/dev/setup.php.
"""
import gzip
import html
import os
import re
import subprocess
import sys
import threading
import time

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18810))
BOOT = "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); $set = get_site_settings(); "
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def php(code):
    r = subprocess.run(["php", "-r", BOOT + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def php_together(codes):
    at = time.time() + 4
    ps = [subprocess.Popen(["php", "-r", BOOT + f"if (microtime(true) < {at}) {{ time_sleep_until({at}); }} " + c, gamelib.ROOT], stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True, cwd=gamelib.ROOT) for c in codes]
    return [p.communicate()[0].strip() for p in ps]


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def text(page):
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page)))


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return text(m.group(0)) if m else "(nothing said)"


def login(srv, name, password):
    s = Session(srv.base)
    ok, why = s.login(name, password)
    if not ok:
        raise RuntimeError(f"{name} cannot log in: {why}")
    return s


def any_token(s):
    """from whichever page has a form on it: a player with six has none in the yard, one with nothing has none of their own"""
    return token(s.get("/grid.php?t=yard")[2]) or token(s.get("/grid.php?t=mine")[2])


def act(s, page="/grid.php?t=mine", **post):
    t = any_token(s)
    code, _, body = s.get(page, dict(post, verf=t))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body, body[-900:]
    assert "had expired" not in body, "the test lost its token"
    return said(body)


def together(sessions, **post):
    ready = [(s, dict(post, verf=any_token(s))) for s in sessions]
    gate, out = threading.Barrier(len(ready)), []

    def go(s, p):
        gate.wait()
        out.append(said(s.get("/grid.php?t=mine", p)[2]))
    ts = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def money(u=2):
    return num(f"SELECT money FROM users WHERE userid = {u}")


def fresh(cash=1000000, level=30):
    sql(f"DELETE FROM v4_grid_plants; UPDATE users SET money = {cash}, level = {level}, jail = 0, hospital = 0 WHERE userid = 2")


def add(**with_):
    row = dict(userid=2, kind="'nuke'", size=0, city=2, kw=1000, paid=100000, bought=1, mode="'spot'", plan="''", settled="(SELECT slot FROM v4_grid_house WHERE id = 1)")
    row.update(with_)
    sql(f"INSERT INTO v4_grid_plants ({', '.join(row)}) VALUES ({', '.join(str(v) for v in row.values())})")
    return num("SELECT MAX(id) FROM v4_grid_plants")


def clear_of_the_edge():
    """a half hour that ends in the middle of a sum would change the sum: let it go by first"""
    left = 1800 - int(time.time()) % 1800
    if left < 110:
        time.sleep(left + 2)


def upgrade(s):
    print("A game from before")
    sql("DROP TABLE v4_grid_house, v4_grid_slots, v4_grid_plants, v4_grid_deeds; DELETE FROM settings WHERE conf_name LIKE 'engine_grid%'")
    had = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    sql("UPDATE settings SET conf_value = '" + ",".join(n for n in had.split(",") if n != "350") + "' WHERE conf_name = 'engine_schema_steps'")
    was = sql("SELECT SUM(money), COUNT(*) FROM users")
    code, _, body = s.get("/index.php")
    code2, _, page = s.get("/grid.php")
    check(code == 200 and code2 == 200 and "class='living" in page and num("SELECT COUNT(*) FROM v4_grid_slots") == 96, "the tables come by themselves, with two days behind them", (code, code2, text(page)[:300]))
    check(sql("SELECT SUM(money), COUNT(*) FROM users") == was and num("SELECT COUNT(*) FROM v4_grid_plants") == 0, "and nobody has gained or lost anything")
    out = php("foreach (require 'engine/schema/350-grid.php' as $q) { $db->change_table($q); } echo $db->value(\"SELECT COUNT(*) FROM settings WHERE conf_name LIKE 'engine_grid%'\"), ' ', $db->value('SELECT COUNT(*) FROM v4_grid_slots');")
    check(out == "2 96", "started twice, the step does nothing the second time", out)


def once(s):
    print("Once")
    last = num("SELECT slot FROM v4_grid_house")
    keep = sql(f"SELECT * FROM v4_grid_slots WHERE slot <= {last - 5} ORDER BY slot")
    sql(f"DELETE FROM v4_grid_slots WHERE slot > {last - 5}; UPDATE v4_grid_house SET slot = {last - 5}; UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_grid_due'")
    out = php_together(["echo grid_tick();"] * 6)
    check(sorted(out) == ["0"] * 5 + ["5"] and num("SELECT COUNT(*) FROM v4_grid_slots") == 96, "six requests at once, and one of them works out the five half hours that were owed", out)
    check(sql(f"SELECT * FROM v4_grid_slots WHERE slot <= {last - 5} ORDER BY slot") == keep, "what is written down stays as it was")
    check(php("echo grid_tick();") == "0", "and there is nothing more to do")
    cost = php("$n = $db->num_queries; $g = grid_now(); echo $db->num_queries - $n, ' ', json_encode(array_keys($g)), ' ', $g['state'], ' ', gettype($g['hz']), gettype($g['price']), gettype($g['demand']), gettype($g['supply']);")
    # laboratories may ask one of their own when they are joined, but only for a half hour nobody has written down
    check(re.match(r'1 \["hz","price","demand","supply","state","why"\] (easy|tight|short) doubleintegerintegerinteger$', cost) is not None, "grid_now() says what was agreed, for one question", cost)
    out = php("$db->exec('DELETE FROM v4_grid_slots WHERE slot = ?', [grid_slot_of(time())]); $g = grid_now(); echo $g['demand'] > 5000 && $g['why'] !== '' ? 'yes' : 'no', ' ', grid_now(1700000000)['demand'] > 5000 ? 'yes' : 'no';")
    check(out == "yes yes", "and still answers when the half hour has no row", out)
    sql(f"UPDATE v4_grid_house SET slot = {last - 1}")
    php("grid_tick();")
    out = php("grid_deed(2, 'balanced', 3); grid_deed(2, 'balanced', 4); grid_deed(2, 'nonsense', 4); grid_deed(2, 'stolen', -5); grid_deed(2, 'stolen', 0); echo json_encode($db->all('SELECT what, userid, n FROM v4_grid_deeds'));")
    check(re.sub(r'"(\d+)"', r"\1", out) == '[{"what":"balanced","userid":2,"n":7}]', "a deed is added to the day's, and nonsense is not", out)
    sql("DELETE FROM v4_grid_deeds")


def buying(srv, s):
    print("The yard")
    fresh(cash=20000, level=30)
    body = s.get("/grid.php?t=yard")[2]
    check(body.count("<article id=") == 6 and "game&#39;s prices" in body, "six kinds, and what the prices are")
    out = act(s, do="buy", kind="solar", size=0, city=13, price=1, paid=1, kw=999999, userid=1)
    row = sql("SELECT userid, kind, city, kw, paid, cond, due FROM v4_grid_plants")
    check(row == [["2", "solar", "13", "130", "5000", "100000", "0"]] and money() == 15000, "the price, the size and the owner are the game's, whatever the browser says", (row, out))
    for bad in (dict(kind="solar", size=9, city=13), dict(kind="solar", size=0, city=14), dict(kind="tidal", size=0, city=1), dict(kind="wind", size=0), dict(kind="nuke", size="x", city=2)):
        act(s, do="buy", **bad)
    s.get("/grid.php", {"do": "buy", "kind[]": "solar", "size[]": "0", "city[]": "13", "verf": token(s.get("/grid.php?t=yard")[2])})
    check(num("SELECT COUNT(*) FROM v4_grid_plants") == 1 and money() == 15000, "what is not for sale is not sold")
    s.get("/grid.php", {"do": "buy", "kind": "solar", "size": 0, "city": 13, "verf": "x"})
    check(num("SELECT COUNT(*) FROM v4_grid_plants") == 1, "nor without the page's own token")
    check("You do not have" in act(s, do="buy", kind="wind", size=1, city=7) and money() == 15000, "nor without the money")
    six = [login(srv, "player1", "playerpass1") for _ in range(5)]
    fresh(cash=7000)
    out = together(six, do="buy", kind="solar", size=0, city=13)
    check(num("SELECT COUNT(*) FROM v4_grid_plants") == 1 and money() == 2000 and sum("It is yours" in o for o in out) == 1, "money for one, asked for five times at once: one", out)
    fresh()
    out = together(six, do="buy", kind="solar", size=0, city=13)
    check(num("SELECT COUNT(*) FROM v4_grid_plants") == 2 and money() == 990000, "two of a kind, and no more however fast it is asked", out)
    fresh(cash=10000000, level=5)
    cap = int(php("echo grid_cap(5);"))
    act(s, do="buy", kind="solar", size=1, city=13)
    out = act(s, do="buy", kind="peak", size=0, city=4)
    check(num("SELECT SUM(paid) FROM v4_grid_plants") == 40000 <= cap < 49000 and "At your level" in out, "no more than the level allows", (cap, out))
    fresh(cash=10000000, level=50)
    for k, c in (("solar", 13), ("solar", 1), ("wind", 7), ("wind", 5), ("batt", 1), ("peak", 4), ("nuke", 2)):
        out = act(s, do="buy", kind=k, size=0, city=c)
    check(num("SELECT COUNT(*) FROM v4_grid_plants") == 6 and "as many as one name can hold" in out, "and six in all", out)
    check(num("SELECT kw FROM v4_grid_plants WHERE city = 5") == 109, "where the wind is poorer the same money buys more")


def stopped(s):
    print("What owes all it may")
    fresh()
    c = add(kind="'cable'", plan="'oooo'", city=7, kw=1000000, due=-300001)
    draws = lambda: php("echo json_encode(grid_owned(grid_last() + 1)['cable']);")
    check(draws() == "[0,0,0,0]", "a cable that has stopped itself draws nothing, and moves nobody's price for nothing", draws())
    sql(f"UPDATE v4_grid_plants SET due = 0 WHERE id = {c}")
    check(draws() == "[-950,-950,-950,-950]", "and one that is running does", draws())
    fresh()


def telling(s, other):
    print("Telling it what to do")
    fresh()
    b, w, p, c, n, z = (add(kind="'batt'", mode="'trade'", plan="'06-34'"), add(kind="'wind'", mode="'early'", city=7), add(kind="'peak'", mode="'run'", bid=110, city=4),
                        add(kind="'cable'", plan="'--i-'", city=7), add(), add(kind="'solar'", mode="'noon'", city=13))
    row = lambda i, what="mode, plan, bid": sql(f"SELECT {what} FROM v4_grid_plants WHERE id = {i}")[0]
    act(s, do="set", plant=b, mode="trade", in1=2, out1=36, in2="no", out2=0)
    check(row(b) == ["trade", "02-36", "0"], "a battery takes the hours it is given", row(b))
    # told afresh every half hour, by the price just gone, a cable made three times what the bank does, and a battery stood by between its rounds
    out = act(s, do="set", plant=b, mode="reserve")
    check(row(b) == ["trade", "02-36", "0"] and "One change a day" in out and "can be told again at" in text(s.get("/grid.php?t=mine")[2]), "and is told once a day", (row(b), out))
    check("Told" in act(s, do="set", plant=b, mode="trade", in1=2, out1=36, in2="no", out2=0), "saying the same again is not a change")
    tomorrow = lambda i: sql(f"UPDATE v4_grid_plants SET turned = turned - 48 WHERE id = {i}")
    tomorrow(b)
    act(s, do="set", plant=b, mode="trade", in1=2, out1=14, in2=24, out2=36)
    check(row(b)[1] == "02-14,24-36", "two rounds of them too", row(b))
    for bad in (dict(in1=2, out1=4), dict(in1=48, out1=20), dict(out1=20), dict(in1=2, out1=14, in2=15, out2=30), dict(in1="2,", out1="9')")):
        act(s, do="set", plant=b, mode="trade", **{**dict(in2="no"), **bad})
    check(row(b)[1] == "02-14,24-36", "not hours that are not there, or that run into each other", row(b))
    tomorrow(b)
    act(s, do="set", plant=b, mode="reserve")
    check(row(b)[0] == "reserve", "or it stands by")
    act(s, do="set", plant=p, mode="run", bid=155)
    for bid in (0, 100000, "x"):
        act(s, do="set", plant=p, mode="run", bid=bid)
    act(s, do="set", plant=p, mode="free", bid=1)
    check(row(p)[::2] == ["run", "155"], "a peaker takes a price, and not a silly one", row(p))
    act(s, do="set", plant=p, mode="reserve")
    check(row(p)[::2] == ["run", "155"], "and one a day", row(p))
    act(s, do="set", plant=w, mode="late")
    act(s, do="set", plant=w, mode="sideways")
    check(row(w)[0] == "late", "a turbine knows two ways to behave", row(w))
    act(s, do="set", plant=c, q0="i", q1="o", q2="-", q3="i")
    act(s, do="set", plant=c, q0="i", q1="z", q2="-", q3="i")
    act(s, do="set", plant=c, q0="i")
    act(s, do="set", plant=c, q0="o", q1="o", q2="o", q3="o")
    check(row(c)[1] == "io-i", "the cable, a way for each quarter of the day, chosen once in it", row(c))
    act(s, do="set", plant=z, mode="split")
    out = act(s, do="set", plant=z, mode="noon")
    check(row(z)[0] == "split" and "Once a day" in out, "panels are turned once a day", out)
    act(s, do="set", plant=n, mode="ahead", fix=99999, fix_to=9999999)
    fix, to = sql(f"SELECT fix, CAST(fix_to AS SIGNED) - CAST(settled AS SIGNED) FROM v4_grid_plants WHERE id = {n}")[0]
    check(0 < int(fix) < 400 and int(to) == 337, "a week ahead is sold at the desk's price, not the browser's", (fix, to))
    act(s, do="set", plant=n, mode="ahead")
    act(s, do="set", plant=n, mode="spot")
    out = act(s, do="sell", plant=n)
    check(row(n, "mode, fix") == ["ahead", fix] and "Whoever bought that" in out, "and cannot be taken back, or sold from under whoever bought it", out)
    was = sql("SELECT * FROM v4_grid_plants")
    for do in ("set", "works", "sell", "pay"):
        act(other, do=do, plant=w, mode="early", when="now")
    check(sql("SELECT * FROM v4_grid_plants") == was, "nobody else can touch any of it")


def paying(srv, s):
    print("Paying")
    six = [login(srv, "player1", "playerpass1") for _ in range(5)]
    fresh(cash=0)
    last = num("SELECT slot FROM v4_grid_house")
    a = add(settled=last - 60)
    sent = php(f"$p = grid_plant_row($db->row('SELECT * FROM v4_grid_plants WHERE id = {a}')); $r = array_map(grid_unpack(...), $db->all('SELECT * FROM v4_grid_slots ORDER BY slot')); echo grid_run($p, $r, {last})['earned'];")
    ts = [threading.Thread(target=x.get, args=("/grid.php?t=mine",)) for x in six]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(int(sent) != 0 and one("SELECT earned FROM v4_grid_plants") == sent == one("SELECT due FROM v4_grid_plants") and num("SELECT settled FROM v4_grid_plants") == last, "five pages at once pay sixty half hours up once", (sent, sql("SELECT earned, due, settled FROM v4_grid_plants")))
    sql("UPDATE v4_grid_plants SET due = 123456")
    out = together(six, do="take")
    check(money() == 1234 and num("SELECT due FROM v4_grid_plants") == 56 and sum("Paid for keeping" in o for o in out) == 1, "taking it, five at once, gives it once, and the cents stay", (money(), out))
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND delta = 1234") == 1, "it is in the ledger")
    # a debt stops it, and nothing comes out of a pocket by itself
    sql(f"UPDATE v4_grid_plants SET due = -300000, settled = {last - 10}")
    s.get("/grid.php?t=mine")
    body = s.get("/grid.php?t=mine")[2]
    check(num("SELECT due FROM v4_grid_plants") == -300000 and money() == 1234 and "Stopped. It owes $3,000" in text(body), "one that owes all it may has stopped, and no pocket was touched", text(body)[600:1200])
    act(s, do="pay", plant=a)
    check(num("SELECT due FROM v4_grid_plants") == -300000, "it is not paid with money that is not there")
    sql("UPDATE users SET money = 10000 WHERE userid = 2")
    together(six, do="pay", plant=a)
    check(num("SELECT due FROM v4_grid_plants") == 0 and money() == 7000, "and with it, once", money())
    # works
    t = add(kind="'wind'", mode="'early'", city=7, cond=50000)
    out = together(six, do="works", plant=t, when="night", price=1)
    check(money() == 7000 - 3500 and sql(f"SELECT out_why, CAST(out_to AS SIGNED) - CAST(out_from AS SIGNED) FROM v4_grid_plants WHERE id = {t}") == [["works", "24"]] and sum("Booked" in o for o in out) == 1, "the fitters are booked and paid once, at their own price", (money(), out))
    u = add(kind="'solar'", mode="'noon'", city=13, cond=50000)
    act(s, do="works", plant=u, when="yesterday")
    act(s, do="works", plant=a, when="now")
    check(num(f"SELECT COUNT(*) FROM v4_grid_plants WHERE out_why <> '' AND id <> {t}") == 0, "not for a time there is not, nor for a set that is not yours to take apart")
    # sold
    sql(f"UPDATE users SET money = 0 WHERE userid = 2; UPDATE v4_grid_plants SET due = 5000, cond = 100000, mode = 'spot' WHERE id = {a}")
    out = together(six, do="sell", plant=a, price=9999999)
    check(money() == 80050 and num(f"SELECT COUNT(*) FROM v4_grid_plants WHERE id = {a}") == 0, "sold once, for eighty percent and what was in it", (money(), out))
    worth = php("$w = worth_of($db->row('SELECT * FROM users WHERE userid = 2')); echo $w['parts']['grid'] ?? 0;")
    check(worth == str(2 * 60000), "the books count what the rest would fetch", worth)


def pages(s):
    print("The pages")
    fresh()
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    last = num("SELECT slot FROM v4_grid_house")
    for k, c in (("solar", 13), ("wind", 7), ("batt", 1), ("peak", 4), ("nuke", 2), ("cable", 7)):
        act(s, do="buy", kind=k, size=0, city=c)
    sql(f"UPDATE v4_grid_plants SET settled = {last - 90}")
    sql("UPDATE users SET username = '<i>Volt</i>&\"' WHERE userid = 3")
    add(userid=3, kw=999999)
    for t, needs in (("", ["class='living", "class='dial'", "class='ring'", "class='ladder'", "The last day"]), ("?t=mine", ["class='plan'", "Take it", "In the cells"]), ("?t=yard", ["Rooftop solar"]), ("?t=how", ["Black start", "230"]), ("?t=<script>", ["class='living"])):
        code, _, body = s.get("/grid.php" + t.replace("<", "%3C").replace(">", "%3E"))
        q = re.search(r'class="foot">(\d+) queries', body) or re.search(r"(\d+) queries", body)
        check(code == 200 and all(n in body for n in needs) and "<b>Warning" not in body and "Critical Error" not in body and q is not None and int(q.group(1)) <= 24, f"grid.php{t}: whole, and within 24 questions", (code, q and q.group(1), [n for n in needs if n not in body]))
        size = len(gzip.compress(body.encode("latin-1", "replace"), 6))
        check(size <= 24000, "and no heavier than a page may be", size)
        if t == "":
            check("<i>Volt" not in body and "&lt;i&gt;Volt" in body, "a name with markup in it is a name")
    sql("UPDATE users SET username = 'player2' WHERE userid = 3")
    # rows with nothing in them, or with something nobody knows
    sql("DELETE FROM v4_grid_plants")
    add(kind="'moon'", mode="''", kw=0, paid=0, city=0, settled=0)
    add(kind="'batt'", mode="''", plan="''", kw=0, paid=0, city=0, settled=last - 3)
    add(kind="'cable'", mode="''", plan="''", kw=1, paid=1, city=99, settled=last - 3)
    add(kind="'wind'", mode="''", kw=1, paid=1, city=99, settled=last - 3)
    code, _, body = s.get("/grid.php?t=mine")
    code2, _, body2 = s.get("/grid.php")
    check(code == code2 == 200 and "Critical" not in body + body2 and "<b>Warning" not in body + body2 and body.count("<article class='plant") == 3, "rows with nothing in them are no trouble", text(body)[-500:])
    # what the skyline says comes with the settings, and only for the half hour it is about
    now = int(php("echo grid_slot_of(time());"))
    sql(f"UPDATE settings SET conf_value = '{now}|free|-12|' WHERE conf_name = 'engine_grid_note'; UPDATE settings SET conf_value = '{(now + 1) * 1800}' WHERE conf_name = 'engine_grid_due'")
    line = php("$n = $db->num_queries; $a = grid_scene([]); $set['engine_grid_note'] = ($n0 = grid_slot_of(time()) - 1) . '|free|-12|'; echo $a !== '' ? 'said' : 'not', ' ', grid_scene([]) === '' ? 'over' : 'still', ' ', $db->num_queries - $n;")
    check(line == "said over 0", "the skyline has a line for a strange half hour, for as long as it lasts, for no question", line)
    code, _, body = s.get("/grid.php?t=how")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_grid_note'; UPDATE settings SET conf_value = '1' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("DELETE FROM v4_grid_house; DELETE FROM v4_grid_slots")
    code, _, body = s.get("/grid.php")
    check(code == 200 and "control room is locked" in body, "with nothing at all in its tables the page says so", text(body)[:200])
    sql("INSERT INTO v4_grid_house (id) VALUES (1)")


def main():
    r = subprocess.run(["php", os.path.join(HERE, "tests", "v4", "up_grid_engine.php")], capture_output=True, text=True, cwd=HERE)
    print(r.stdout, end="")
    check(r.returncode == 0, "the system by itself", r.stderr[-600:])
    r = subprocess.run(["php", os.path.join(HERE, "tools", "dev", "grid_sim.php"), "2"], capture_output=True, text=True, cwd=HERE)
    check(r.returncode == 0 and "Within bounds." in r.stdout, "two years of owning plant bring no more than the bank would, give or take a tenth", (r.stdout + r.stderr)[-600:])
    with Server(PORT) as srv:
        s = login(srv, "player1", "playerpass1")
        s.get("/index.php")
        other = login(srv, "player2", "playerpass2")
        clear_of_the_edge()
        upgrade(s)
        once(s)
        buying(srv, s)
        clear_of_the_edge()
        stopped(s)
        telling(s, other)
        paying(srv, s)
        pages(s)
    print("all well" if not failed else f"{failed} FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
