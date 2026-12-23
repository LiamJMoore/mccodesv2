#!/usr/bin/env python3
"""The meter: a bill nobody is hurt by, the deals, the house, Miss Quorn, the cellar and the railway.

    python3 tests/v4/up_load.py          (needs a fresh game from tools/dev/setup.php)

The sums are tried in the game's own code at dates of our choosing, never today's. What is left to chance is played until each way has come up.
Player numbers in here: 2 player1 (signs, pays, and does the rest), 3 player2 (never signs), 4 player3 (helps on the railway).
"""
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


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def php(code):
    """a line of the game's own code. $T is an afternoon in March, a Wednesday"""
    r = subprocess.run(["php", "-r", "$MCC_BOOT = 'public'; $_SERVER['SCRIPT_NAME'] = '/x.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; require 'engine/boot.php'; $userid = 2; ob_end_flush(); $T = strtotime('2026-03-04 15:00:00'); " + code],
                       cwd=ROOT, capture_output=True, text=True, encoding="latin-1")
    return (r.stdout + r.stderr).strip()


def js(code):
    out = php("echo json_encode((function () use ($db, $T) { " + code + " })());")
    try:
        return json.loads(out)
    except ValueError:
        return {"broken": out}


def words(page):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page[page.find("<body"):]))


def token(s, page):
    m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
    return m.group(1) if m else ""


def send(s, page, **post):
    return s.get(page, dict(post, verf=token(s, page)))[2]


def together(sessions, page, **post):
    """the same press from several browsers at the same moment"""
    ready, out = threading.Barrier(len(sessions)), []
    keys = [token(s, page) for s in sessions]

    def go(s, key):
        ready.wait()
        out.append(s.get(page, dict(post, verf=key))[2])

    ts = [threading.Thread(target=go, args=(s, k)) for s, k in zip(sessions, keys)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def cash(u=2):
    return num(f"SELECT money FROM users WHERE userid = {u}")


def rich(u=2, n=1000000):
    sql(f"UPDATE users SET money = {n}, energy = maxenergy, brave = maxbrave, jail = 0, hospital = 0 WHERE userid = {u}")


def meter(**kw):
    sql("UPDATE v4_meter SET " + ", ".join(f"{k} = {v}" for k, v in kw.items()) + " WHERE userid = 2")


def fresh():
    sql("DELETE FROM v4_meter; DELETE FROM v4_meter_bills; DELETE FROM v4_meter_use; DELETE FROM v4_meter_prices; DELETE FROM v4_meter_streets; DELETE FROM v4_meter_hands; DELETE FROM v4_cellars WHERE userid = 2; DELETE FROM v4_barrels WHERE userid = 2")


# ---------------------------------------------------------------- the sums

def sums():
    r = js("""$n = []; foreach ([0, 91, 182, 273] as $d) { for ($i = 0; $i < 28 * 48; $i++) { $n[] = meter_model(strtotime("+{$d} days", strtotime('2025-12-29')) + $i * 1800); } }
        $h = fn (int $from, int $to): float => array_sum(array_filter($n, fn ($k): bool => $k % 48 >= $from && $k % 48 < $to, ARRAY_FILTER_USE_KEY)) / ($to - $from);
        return [array_sum($n) / count($n), min($n), max($n), $h(4, 8) < $h(20, 24), $h(34, 38) > $h(20, 24)];""")
    check(isinstance(r, list) and 40 < r[0] < 90 and -30 <= r[1] < 20 and 100 < r[2] <= 400 and r[3] and r[4], "a MWh costs what it does in the world: cheap in the small hours, dear at tea time, and never silly", r)
    r = js("""$a = meter_new(2); $u = ['home' => 1000, 'cellar' => 1000, 'late' => 1000]; $d = strtotime('2026-02-02'); $out = [];
        foreach (['board', 'fix', 'night', 'grid'] as $t) { $x = meter_days($a, $u, $d, 7, 0, $t); $out[$t] = [round(array_sum($x['kwh'])), meter_total($x)]; }
        foreach (['night', 'watch'] as $h) { $x = meter_days(['habit' => $h] + $a, $u, $d, 7, 0, $h === 'night' ? 'night' : 'grid'); $out[$h . '+'] = [round(array_sum($x['kwh'])), meter_total($x)]; }
        return $out;""")
    check(len({v[0] for v in r.values()}) == 1, "whoever sells it and whenever it is used, the same things use the same power", r)
    check(r["fix"][1] < r["board"][1] and r["night+"][1] < r["night"][1] and r["watch+"][1] < r["grid"][1], "the Board is dearer than Maureen, and doing the washing at night is worth something on a price that knows the time", r)
    r = js("""$a = ['habit' => 'any'] + meter_new(2); $u = ['home' => 1700]; $d = strtotime('2026-06-01'); $t = fn (array $b, string $as = 'board'): float => meter_total(meter_days($b + $a, $u, $d, 7, 0, $as));
        $sun = meter_days(['panels' => 4] + $a, $u, $d, 7); return [$t([]), $t(['lamps' => 1]), $t(['lag' => 3, 'lag_kwh' => 1700]), $t(['panels' => 2]), $t([], 'grid') - $t(['battery' => 2], 'grid'), $sun['sent'] > 0, meter_total($sun), $t(['battery' => 3])];""")
    check(r[1] < r[0] and r[2] < r[1] and r[3] < r[0] and r[4] > 0 and r[5] and r[6] == 0 and r[7] == r[0], "bulbs, walls, panels and a battery each take something off; no week comes to less than nothing, and a battery is worth nothing on one price", r)
    r = js("""return [meter_home(1), meter_home(100), meter_home(135) > 180, meter_home(99999), meter_days(meter_new(2), meter_uses(['maxwill' => 100, 'cellar' => null, 'firms' => [['kind' => 'nonsense', 'size' => 0, 'state' => 'open', 'name' => 'x']], 'coin' => null, 'isle' => null]), $T, 1)['days']];""")
    check(r == [180, 180, True, 180000, 1], "houses smaller and larger than any there is, and a company nobody has heard of, do not break it", r)
    out = subprocess.run(["php", "tools/dev/meter_sim.php"], cwd=ROOT, capture_output=True, text=True)
    check(out.returncode == 0 and "No week comes to more than 10%" in out.stdout, "over a year, nobody's week comes to more than a tenth of one day's work", out.stdout[-300:])
    # the grid's own price, once somebody has written it down
    r = js("""$GLOBALS['mcc_meter_test'] = 1; $m = strtotime('2026-02-09'); $was = meter_week($m); $GLOBALS['mcc_meter_weeks'] = []; $s = intdiv($m, 1800);
        for ($i = 0; $i < 48; $i++) { $db->exec('INSERT INTO v4_meter_prices (slot, price) VALUES (?, ?)', [$s + $i, 200]); } $is = meter_week($m); return [$is[$s], $is[$s + 100] / $was[$s + 100], count($is) === count($was)];""")
    check(isinstance(r, list) and r[0] == 200 and 1 < r[1] <= 2.5 and r[2], "a price that was written down is the price, and the half hours nobody looked in follow it", r)
    sql("DELETE FROM v4_meter_prices")
    r = js("""eval('function grid_now(?int $now = null): array { return ["hz" => 49.97, "price" => 144, "demand" => 1, "supply" => 1, "state" => "tight", "why" => ""]; } function grid_deed(int $u, string $w, int $n): void { $GLOBALS["deeds"][] = [$u, $w, $n]; }');
        meter_note_price($T); meter_note_price($T); cable_grid(2, 'restored'); return [meter_wholesale($T), (int)$db->value('SELECT COUNT(*) FROM v4_meter_prices'), $GLOBALS['deeds']];""")
    check(r == [144, 1, [[2, "restored", 1]]], "where there is a grid, its price is the one that counts, and it hears about the cable", r)
    sql("DELETE FROM v4_meter_prices")


# ---------------------------------------------------------------- one bill at a time

def bills():
    fresh()
    rich()
    r = js("return [meter_sign(2, $T), meter_sign(2, $T), meter_row(2)['since'] === strtotime('2026-03-05'), meter_look(2, $T + 3600)['acc']];")
    check(isinstance(r[0], dict) and isinstance(r[1], str) and r[2] and r[3] is None, "signed once, and it counts from midnight", r)
    r = js("""$a = meter_look(2, strtotime('2026-03-08 09:00')); $one = meter_sum_of($a['acc']); $b = meter_look(2, strtotime('2026-03-08 21:00')); $same = $a === $b;
        $c = meter_look(2, strtotime('2026-06-30 12:00')); return [$one['days'], $same, $c['due'] > 0, $c['mark'] === strtotime('2026-03-12'), (int)$db->value('SELECT COUNT(*) FROM v4_meter_bills WHERE userid = 2'), $c['due_sum']];""")
    check(r[:5] == [3, True, True, True, 1], "looking twice adds nothing, and somebody who was away for months has one bill, for one week", r)
    due = r[5]
    check(0 < due < 5300 and cash() == 1000000, "it is small, and nothing was taken while they were away", (due, cash()))
    r = js("$a = meter_look(2, strtotime('2026-12-01')); return [$a['due_sum'], (int)$db->value('SELECT COUNT(*) FROM v4_meter_bills WHERE userid = 2')];")
    check(r == [due, 1], "and five months later it has not grown", r)
    r = js("""$t = strtotime('2026-07-01 12:00'); $id = meter_row(2)['due']; $x = meter_pay(2, $id + 1, $t); $db->exec('UPDATE users SET money = 0 WHERE userid = 2'); $y = meter_pay(2, $id, $t); $m = (int)$db->value('SELECT money FROM users WHERE userid = 2');
        $db->exec('UPDATE users SET money = 100000 WHERE userid = 2'); $z = meter_pay(2, $id, $t); $a = meter_row(2); return [is_string($x), is_string($y), $m, $z, $a['due'], $a['since'] === strtotime('2026-07-02')];""")
    check(r[:3] == [True, True, 0] and r[3]["money"] == -due and r[4:] == [0, True] and cash() == 100000 - due, "another bill's number and an empty pocket pay nothing; the right one is paid, and the next week begins tonight", r)
    # the cap, and what others put on it
    r = js("""$cap = days_work(20) * 10; [$d, $s] = meter_bill(2, meter_add(meter_none(), ['kwh' => ['home' => 9e9], 'cents' => ['home' => 9e9], 'stand' => 0, 'panel' => 0, 'battery' => 0, 'sent' => 0, 'days' => 7]), 20);
        $n = meter_use(2, 'lab', 1.5); $more = meter_use(2, 'lab', 0.5) + meter_use(2, '<b>', 0.01); $none = [meter_use(2, 'lab', -4), meter_use(2, 'lab', NAN), meter_use(2, 'lab', INF)];
        return [$d * 100 == $cap, $s['off'] > 0, $n, $more > 0, $none, array_column($db->all('SELECT what FROM v4_meter_use WHERE userid = 2 ORDER BY what'), 'what')];""")
    check(r[0] and r[1] and 100 < r[2] < 1200 and r[3] and r[4] == [0, 0, 0] and r[5] == ["lab", "other"], "a week is let off above its cap, and other machines go on the same bill at the player's own price", r)
    r = js("meter_use(2, 'mate', 100000.0); $t = strtotime('2026-07-10'); $a = meter_look(2, $t); return [$a['due_sum'] === (int)(days_work(20) * 3), (int)$db->value('SELECT COUNT(*) FROM v4_meter_use WHERE userid = 2')];")
    check(r == [True, 0], "and with everything on it there is still a most", r)
    sql("UPDATE users SET level = 4 WHERE userid = 3")
    r = js("return [meter_use(3, 'lab', 5.0), is_string(meter_sign(3, $T)), (int)$db->value('SELECT COUNT(*) FROM v4_meter_use WHERE userid = 3'), meter_good(3), meter_lit(3), meter_bonus(3, 'hospital_time')];")
    check(r == [0, True, 0, True, False, 0], "under level 5 nothing is charged and nothing can be signed, and it is held against nobody", r)


def goods():
    """what a supply is good for, and when that stops"""
    meter(battery=1, lag=3, habit="'any'", due=0, due_sum=0, due_at=0, signed=1)
    check(js("return [meter_lit(2), meter_good(2), meter_bonus(2, 'hospital_time'), meter_bonus(2, 'crime_cash')];") == [True, True, 3, 0], "a battery keeps the window lit, and thick walls are three percent off a stay in hospital")
    meter(habit="'night'")
    check(js("return meter_bonus(2, 'hospital_time');") == 2, "two, for somebody up at three doing the washing")
    meter(due=5, due_sum=100, due_at=f"{NOW} - 86400")
    check(js("return [meter_lit(2), meter_good(2)];") == [True, True], "a new bill costs nobody anything")
    meter(due_at=f"{NOW} - 5 * 86400")
    check(js("return [meter_lit(2), meter_good(2), meter_bonus(2, 'hospital_time')];") == [False, False, 0], "one that has lain there five days turns the good things off, and that is all it does")
    meter(due=0, due_sum=0, due_at=0)
    # the oil, in a blackout: the row it goes on is made in blackout.php's own code
    src = open(os.path.join(ROOT, "engine", "mods", "Blackout.php"), encoding="latin-1").read()
    check(src.count("MCC_BO_OIL[0] + (meter_lit($userid) ? 1 : 0)") == 2, "both ways into a Big Blackout look for the battery")
    check(js("return [str_contains(meter_windows(2), 'Your window stays lit'), str_contains(meter_windows(3), 'So could yours')];") == [True, True], "and its page says whose window is lit")


# ---------------------------------------------------------------- in the browser

def page(p1, twin, p2):
    fresh()
    rich()
    body = p2.get("/meter.php")[2]
    check("there is nothing to sign" in body and "name='do' value='sign'" not in body and "deals" in body, "under level 5 the page says so, and has no button")
    check("Below level 5" in words(send(p2, "/meter.php?at=line", do="sign")) and num("SELECT COUNT(*) FROM v4_meter") == 0, "and pressing it anyway does nothing")
    body = p1.get("/meter.php")[2]
    check("It is not in your name" in body and num("SELECT COUNT(*) FROM v4_meter") == 0 and cash() == 1000000, "somebody who has only looked has signed nothing")
    for at in ("deals", "house", "quorn", "back", "line", "<script>", "front"):
        if p1.get(f"/meter.php?at={at}".replace("<", "%3C").replace(">", "%3E"))[0] != 200:
            check(False, f"meter.php?at={at} opens for somebody who has not signed")
    p1.get("/meter.php", {"do": "sign", "verf": "nonsense"})
    check(num("SELECT COUNT(*) FROM v4_meter") == 0, "a press without the page's token is not a press")
    out = together([p1, twin], "/meter.php", do="sign")
    check(sum("In your own name" in b for b in out) == 1 and num("SELECT COUNT(*) FROM v4_meter") == 1, "two browsers signing at once: one signature", [words(b)[:200] for b in out])

    # ---- a bill, paid twice at once
    sql("INSERT INTO v4_firms (class, owner, kind, name, opened, day, tended, st) VALUES (1, 2, 'laundry', 'Suds <script>alert(1)</script> & Co', 1, 0, 1, '{}')")
    meter(since=f"{NOW} - 9 * 86400", mark=f"{NOW} - 9 * 86400")
    body = p1.get("/meter.php")[2]
    due, bid = num("SELECT due_sum FROM v4_meter WHERE userid = 2"), num("SELECT due FROM v4_meter WHERE userid = 2")
    check(due > 0 and "Pay it" in body and "Suds &lt;script&gt;" in body and "<script>alert(1)" not in body, "the week is on the page, with a company's name in it that is only a name", words(body)[-900:])
    check("Your electricity bill" in p1.get("/index.php")[2], "and it is on the list at home")
    out = together([p1, twin], "/meter.php", do="pay", bill=bid, sum=1)
    check(cash() == 1000000 - due and sum("There is nothing to pay" in b for b in out) == 1 and num("SELECT COUNT(*) FROM v4_meter_bills WHERE paid > 0") == 1, "paid twice at once: once, whatever sum the browser says", (due, cash()))
    check(num("SELECT COUNT(*) FROM v4_meter_bills") == 1 and one("SELECT due FROM v4_meter WHERE userid = 2") == "0", "one bill, and it is gone")

    # ---- deals
    body = send(p1, "/meter.php?at=deals", do="deal", way="fix", seen=1)
    check("struck again since you looked" in body and one("SELECT tariff FROM v4_meter WHERE userid = 2") == "board", "a fixed price made up in the browser is not a price")
    check("Nobody sells that" in send(p1, "/meter.php?at=deals", do="deal", way="free", seen=0), "nor is a seller")
    seen = re.search(r"name='way' value='fix' /><input type='hidden' name='seen' value='(\d+)'", p1.get("/meter.php?at=deals")[2])
    check(seen is not None, "the price is on the page")
    out = together([p1, twin], "/meter.php?at=deals", do="deal", way="fix", seen=seen.group(1) if seen else 0)
    check(sum("You have changed hands" in b for b in out) == 1 and one("SELECT CONCAT(tariff, ' ', fixed) FROM v4_meter WHERE userid = 2") == f"fix {seen.group(1)}", "struck once, at the price that was on the page")
    was = cash()
    body = send(p1, "/meter.php?at=deals", do="deal", way="grid")
    fee = was - cash()
    check("You have changed hands" in body and fee == int(php("echo days_share(MCC_METER_LEAVE, 20);")) > 0, "leaving it early costs what the page says", fee)
    check("You can change once a week" in send(p1, "/meter.php?at=deals", do="deal", way="board") and cash() == was - fee, "and then not again for a week")
    check("What can wait will wait" in send(p1, "/meter.php?at=deals", do="habit", way="watch") and "You changed your ways today" in send(p1, "/meter.php?at=deals", do="habit", way="any"), "ways are changed once a day")

    # ---- the house
    lag = int(php("echo meter_kit(meter_row(2), meter_home((int)$db->value('SELECT maxwill FROM users WHERE userid = 2')))['lag']['price'];"))
    was = cash()
    out = together([p1, twin], "/meter.php?at=house", do="fit", way="lag", **{"from": 0, "seen": lag})
    check(was - cash() == lag and one("SELECT lag FROM v4_meter WHERE userid = 2") == "1", "draught strips bought from two browsers at once: one step, one price", (was - cash(), lag))
    for post in ({"way": "battery", "from": 0, "seen": 1}, {"way": "battery", "from": 2, "seen": 500}, {"way": "trust", "from": 0, "seen": 0}, {"way": "userid", "from": 2, "seen": 0}):
        send(p1, "/meter.php?at=house", do="fit", **post)
    check(was - cash() == lag and one("SELECT CONCAT(battery, trust < 5, userid) FROM v4_meter WHERE userid = 2") == "012", "a price, a step or a thing made up in the browser buys nothing")
    send(p1, "/meter.php?at=house", do="fit", way="battery", **{"from": 0, "seen": 500})
    body = p1.get("/meter.php?at=house&dark=1")[2]
    check(was - cash() == lag + 500 and "a battery in the garage" in body, "a battery is bought, and it is in the picture")
    sql("UPDATE users SET maxwill = maxwill * 6 WHERE userid = 2")
    check("for the bigger house" in p1.get("/meter.php?at=house")[2], "walls remember the size of the house they were done for")
    sql("UPDATE users SET maxwill = maxwill / 6 WHERE userid = 2")

    # ---- Miss Quorn
    meter(knock=0, trust=0, book="NULL")
    week = re.search(r"name='week' value='(\d+)'", p1.get("/meter.php?at=quorn")[2])
    check(week is not None and "A clean page" in p1.get("/meter.php?at=quorn")[2], "she is at the door, and the book is clean")
    out = together([p1, twin], "/meter.php?at=quorn", do="answer", week=week.group(1), pick=0)
    check(sum("She has gone" in b for b in out) == 1 and num("SELECT knock FROM v4_meter WHERE userid = 2") == int(week.group(1)), "she is answered once")
    meter(knock=0)
    check("not one of the answers" in send(p1, "/meter.php?at=quorn", do="answer", week=week.group(1), pick=7) and "She has gone" in send(p1, "/meter.php?at=quorn", do="answer", week=3, pick=0), "an answer she did not offer, and a week that is over, are nothing")
    meter(book="'[[1,\"signed\",0],[2,\"<b>x</b>\",0],[3,\"own\",9],\"x\"]'")
    body = p1.get("/meter.php?at=quorn")[2]
    check("Her book" in body and "<b>x</b>" not in body, "a page of the book that makes no sense is left out")
    meter(book="NULL", acc="'{broken'")
    check(p1.get("/meter.php")[0] == 200, "and a meter that makes no sense starts again")
    r = js("$bad = []; foreach (meter_words('knocks') as $k) { foreach ($k[2] as [$l, $t, $p, $after]) { if (!is_string($after) || $p > 2 || $p < -5 || abs($t) > 12 || $l === '') { $bad[] = $k[0]; } } } return $bad;")
    check(r == [], "no answer pays or costs more than a little", r)
    check(all(int(re.search(r'class="foot">(\d+) queries', p1.get(f"/meter.php?at={a}")[2]).group(1)) <= 24 for a in ("front", "deals", "house", "quorn", "back", "line")), "every tab keeps to 24 queries")


# ---------------------------------------------------------------- the cellar

def cellar(p1, twin):
    rich()
    sql(f"REPLACE INTO v4_cellars (userid, city, paid_until, heat_at, checked, opened) SELECT 2, location, {NOW} + 864000, {NOW}, {NOW}, {NOW} FROM users WHERE userid = 2")
    sql(f"INSERT INTO v4_barrels (userid, grain, cask, proof, laid, peak, top, cost) VALUES (2, 'corn', 'oak', 'straight', {NOW} - 90000, {NOW} + 90000, 900, 100), (2, 'corn', 'oak', 'straight', {NOW} - 80000, {NOW} + 90000, 900, 100)")
    meter(due=0, due_sum=0, due_at=0, trust=0, acc="NULL")
    price = int(php("echo days_share(MCC_BYPASS_PRICE, 20);"))
    uses = lambda: js("return isset(meter_uses(meter_facts(2))['cellar']);")
    heat = lambda: js("return still_heat_of('lay', 'straight', still_cellar(2));")
    check(uses() is True and heat() == 300, "a cellar is on the bill, and draws what it draws")
    was = cash()
    out = together([p1, twin], "/meter.php?at=back", do="wire")
    check(was - cash() == price and sum("It is in already" in b for b in out) == 1, "Cuddy is sent for from two browsers: he comes once", (was - cash(), price))
    check(uses() is False and heat() == 225, "the cellar is off the bill, and draws a quarter less")
    check("has not said anything yet" in send(p1, "/meter.php?at=back", do="end", way="own"), "nobody owns up to what has not been noticed")
    was = cash()
    check("Out" in send(p1, "/meter.php?at=back", do="end", way="out") and cash() == was and num("SELECT wire FROM v4_cellars WHERE userid = 2") == 0, "it is had out for nothing")
    # what goes on while nobody looks
    r = js("""$out = ['card' => 0, 'burnt' => 0, 'late' => 0, 'more' => 0]; $w = strtotime('2026-03-04 22:00'); $m = [];
        for ($i = 0; $i < 400 && ($out['card'] < 5 || $out['burnt'] < 1); $i++) {
            $db->exec('UPDATE v4_cellars SET wire = ?, wire_seen = ?, wire_card = 0 WHERE userid = 2', [$w, $w]); $db->exec("UPDATE v4_barrels SET state = 'ageing' WHERE userid = 2"); $db->exec('UPDATE v4_meter SET trust = 100 WHERE userid = 2');
            $c = bypass_look(2, still_cellar(2), $w + 90 * 86400); $lost = 2 - (int)$db->value("SELECT COUNT(*) FROM v4_barrels WHERE userid = 2 AND state = 'ageing'");
            if ((int)$c['wire_card'] > 0) { $out['card']++; $again = bypass_look(2, $c, $w + 400 * 86400); $out['late'] += $again !== $c || $lost !== 0 ? 1 : 0; }
            elseif ((int)$c['wire'] === 0) { $out['burnt']++; $out['late'] += $lost !== 1 ? 1 : 0; } else { $out['more']++; }
        } return $out;""")
    check(r.get("card", 0) >= 5 and r.get("burnt", 0) >= 1 and r["late"] == 0, "away for months: she leaves one card and waits, or it burns and takes one barrel, and never both or more", r)
    r = js("return [bypass_chance(1, 0), bypass_chance(5, 0) > bypass_chance(1, 0), bypass_chance(900, -100) <= 42, bypass_chance(5, 60) < bypass_chance(5, 0), bypass_chance(5, 0) < bypass_chance(5, -60)];")
    check(r == [4, True, True, True, True], "each night is likelier than the last, up to a point, and she remembers who she is dealing with", r)
    # the card, and the three things to do about it
    card = lambda: sql(f"UPDATE v4_cellars SET wire = {NOW} - 500000, wire_seen = {NOW}, wire_card = {NOW} WHERE userid = 2; UPDATE v4_meter SET trust = 0, book = NULL WHERE userid = 2; UPDATE users SET money = 1000000 WHERE userid = 2")
    fine = js("return array_map(fn ($p) => days_share($p, 20), MCC_BYPASS_FINE);")
    card()
    check(uses() is True and heat() == 300 and "A card through the door" in p1.get("/meter.php?at=back")[2] and "A card through the cellar door" in p1.get("/index.php")[2], "with a card there it is no use to anybody, and home says so")
    together([p1, twin], "/meter.php?at=back", do="end", way="own")
    check(cash() == 1000000 - fine["own"] and num("SELECT trust FROM v4_meter WHERE userid = 2") == 5, "owning up is one small fine, and she thinks better of them", cash())
    card()
    send(p1, "/meter.php?at=back", do="end", way="offer")
    check(cash() == 1000000 - fine["offer"] and num("SELECT trust FROM v4_meter WHERE userid = 2") == -22, "an envelope is the dearest thing there is", cash())
    r = js("""$out = []; for ($i = 0; $i < 300 && count($out) < 2; $i++) { $db->exec('UPDATE v4_cellars SET wire = 5, wire_seen = ?, wire_card = 9 WHERE userid = 2', [$T]); $db->exec('UPDATE v4_meter SET trust = 0 WHERE userid = 2');
        $x = bypass_end(2, 'out', $T); $out[(int)$x['found']] = [$x['money'], meter_row(2)['trust']]; } return [$out[0], $out[1]];""")
    check(r == [[0, -3], [-fine["out"], -14]], "taking it out and saying nothing works, or it does not", r)
    sql("UPDATE v4_cellars SET wire = 5, wire_card = 9 WHERE userid = 2; UPDATE users SET money = 7 WHERE userid = 2")
    send(p1, "/meter.php?at=back", do="end", way="offer")
    check(cash() == 0 and num("SELECT wire FROM v4_cellars WHERE userid = 2") == 0, "whoever has nothing pays what they have, and owes nobody", cash())
    check("Nobody has thought of that" in send(p1, "/meter.php?at=back", do="end", way="bribe"), "a way made up in the browser is not a way")
    check("meter by the hatch" in p1.get("/still.php")[2], "the Still points to it")
    for i in range(40):
        sql(f"UPDATE v4_cellars SET wire = {NOW} - 60 * 86400, wire_seen = {NOW} - 50 * 86400, wire_card = 0, paid_until = {NOW} + 864000 WHERE userid = 2; UPDATE v4_barrels SET state = 'ageing', cask = 'oak' WHERE userid = 2")
        body = p1.get("/still.php")[2]
        if num("SELECT wire_card FROM v4_cellars WHERE userid = 2"):
            break
    check("a card through the door" in body and heat() == 300, "and whoever only ever goes to the Still is noticed there just the same")


# ---------------------------------------------------------------- the railway

def railway(p1, twin, p3):
    fresh()
    rich()
    sql("INSERT INTO v4_meter (userid, signed, since, mark) VALUES (2, 1, 2000000000, 2000000000)")
    out = together([p1, p3], "/meter.php?at=line", do="none")
    check(num("SELECT COUNT(*) FROM v4_meter_streets") == 1, "the lads take one street between them, however many are looking")
    check("twenty-five thousand volts" in p1.get("/meter.php?at=line")[2], "what the wire is comes before what anything pays")
    r = js("""$seen = []; $wrong = 0; $odds = cable_odds('go', cable_night(meter_row(2), $T)[1], 20, 100); $gone = 0;
        for ($i = 0; $i < 600 && count($seen) < 3; $i++) {
            $db->exec('UPDATE users SET money = 0, brave = 100, maxbrave = 100, jail = 0, hospital = 0, hp = maxhp WHERE userid = 2'); $db->exec('UPDATE v4_meter SET line_at = 0, trust = 0 WHERE userid = 2');
            $n = (int)$db->value('SELECT COUNT(*) FROM v4_meter_streets'); $x = cable_go(2, 'go', cable_night(meter_row(2), $T)[0], $T); $u = $db->row('SELECT money, brave, jail, hospital, hp FROM users WHERE userid = 2');
            $dark = (int)$db->value('SELECT COUNT(*) FROM v4_meter_streets') - $n; $seen[$x['how']] = 1;
            $ok = match ($x['how']) { 'won' => (int)$u['money'] === $odds['pay'] && $dark === 1 && !$u['jail'] && !$u['hospital'], 'hurt' => (int)$u['hospital'] === 90 && !(int)$u['money'] && !$dark && (int)$u['hp'] >= 1, 'caught' => (int)$u['jail'] >= 35 && !(int)$u['money'] && !$dark };
            $wrong += $ok && (int)$u['brave'] === 100 - $odds['brave'] ? 0 : 1;
        } ksort($seen); return [array_keys($seen), $wrong, $odds['hurt'] >= 8];""")
    check(r == [["caught", "hurt", "won"], 0, True], "a night on the line ends one of three ways, each with its own price, and it is dangerous", r)
    rich()
    sql("DELETE FROM v4_meter_streets; UPDATE users SET brave = 5, maxbrave = 5 WHERE userid = 2")
    meter(line_at=0, trust=0)
    night = php("echo cable_night(meter_row(2), time())[0];")
    check("not that sort of night" in send(p1, "/meter.php?at=line", do="line", way="go", night=99), "the odds are those of the night on the page")
    out = together([p1, twin], "/meter.php?at=line", do="line", way="tell", night=night)
    check(sum("You made a call" in b for b in out) == 1 and num("SELECT trust FROM v4_meter WHERE userid = 2") == 8 and cash() == 1000000, "a call from the box is one call, and pays nothing")
    check("They have gone without you" in send(p1, "/meter.php?at=line", do="line", way="go", night=night), "and they do not come back for three days")
    sql("UPDATE users SET level = 6 WHERE userid = 2")
    meter(line_at=0)
    check("tell you to go home" in send(p1, "/meter.php?at=line", do="line", way="go", night=night), "nobody is taken along under level 8")
    sql("UPDATE users SET level = 20 WHERE userid = 2")
    # a gang gets something
    sql("REPLACE INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangSUFF, gangMONEY, gangCRYSTALS, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangCRIME, gangCHOURS, gangAMENT) VALUES (77, 'Red', '', '', '', 0, 0, 100, 2, 2, 5, 0, 0, '')")
    r = js("""$db->exec('UPDATE users SET gang = 77 WHERE userid = 2'); for ($i = 0; $i < 300; $i++) { $db->exec('UPDATE users SET brave = 100, maxbrave = 100, jail = 0, hospital = 0 WHERE userid = 2'); $db->exec('UPDATE v4_meter SET line_at = 0 WHERE userid = 2');
        $x = cable_go(2, 'watch', cable_night(meter_row(2), $T)[0], $T); if ($x['how'] === 'won') { return [$x['vault'] > 0, $x['vault'] === (int)$db->value('SELECT gangMONEY FROM gangs WHERE gangID = 77')]; } }""")
    check(r == [True, True], "and a gang's vault gets its share", r)
    sql("UPDATE users SET gang = 0 WHERE userid = 2; DELETE FROM gangs WHERE gangID = 77")
    # mending
    sql(f"DELETE FROM v4_meter_streets; DELETE FROM v4_meter_hands; INSERT INTO v4_meter_streets (id, street, at, until, hands) VALUES (500, 1, {NOW}, {NOW} + 80000, 2), (501, 2, {NOW} - 200000, {NOW} - 100000, 0), (502, 9999, {NOW} - 200000, {NOW} - 100000, 0)")
    check(js("return meter_levy(time());") == 75, "three streets nobody mended are 75 cents a day on every bill")
    rich()
    meter(trust=0)
    e = num("SELECT energy FROM users WHERE userid = 2")
    out = together([p1, twin], "/meter.php?at=line", do="mend", street=500)
    check(num("SELECT hands FROM v4_meter_streets WHERE id = 500") == 3 and num("SELECT energy FROM users WHERE userid = 2") < e and num("SELECT trust FROM v4_meter WHERE userid = 2") == 4, "one pair of hands counts once, from however many browsers", [words(b)[:300] for b in out])
    rich(4)
    body = send(p3, "/meter.php?at=line", do="mend", street=500)
    check("The lights came on" in body and js("return meter_levy(time());") == 50, "the fourth of them lights it, and it is off the bill")
    check("The lights are on there" in send(p1, "/meter.php?at=line", do="mend", street=501) and "The lights are on there" in send(p1, "/meter.php?at=line", do="mend", street=77777), "a street that is lit, or that is not there, needs nobody")


# ---------------------------------------------------------------- a game from before

def before(p1):
    """the database as it was before these steps: the first page anybody opens makes them, and once more does no harm"""
    fresh()
    had = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    sql(f"REPLACE INTO v4_cellars (userid, city, paid_until, heat_at, checked, opened, heat) VALUES (2, 1, {NOW} + 864000, {NOW}, {NOW}, {NOW}, 444)")
    sql("DROP TABLE v4_meter, v4_meter_bills, v4_meter_use, v4_meter_prices, v4_meter_streets, v4_meter_hands; ALTER TABLE v4_cellars DROP COLUMN wire, DROP COLUMN wire_seen, DROP COLUMN wire_card")
    sql("UPDATE settings SET conf_value = '" + ",".join(x for x in had.split(",") if x not in ("360", "361", "362")) + "' WHERE conf_name = 'engine_schema_steps'")
    code, _, body = p1.get("/meter.php")
    check(code == 200 and "It is not in your name" in body and one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'") == had, "a game from before opens the page, and has everything", (code, words(body)[:300]))
    check(one("SELECT CONCAT(heat, ' ', wire, ' ', wire_card) FROM v4_cellars WHERE userid = 2") == "444 0 0", "a cellar that was there is as it was")
    sql("UPDATE settings SET conf_value = '" + ",".join(x for x in had.split(",") if x not in ("360", "361", "362")) + "' WHERE conf_name = 'engine_schema_steps'")
    check(php("schema_upgrade(); echo 'fine';") == "fine" and one("SELECT heat FROM v4_cellars WHERE userid = 2") == "444", "and the steps run twice do no harm")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8812"))) as srv:
        out = []
        for user, password in (("player1", "playerpass1"), ("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3")):
            s = Session(srv.base)
            check(s.login(user, password)[0], f"{user} logs in")
            s.get("/index.php")
            out.append(s)
        p1, twin, p2, p3 = out
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'; UPDATE users SET level = 20, jail = 0, hospital = 0, gang = 0 WHERE userid IN (2, 4)")
        sums()
        bills()
        goods()
        page(p1, twin, p2)
        cellar(p1, twin)
        railway(p1, twin, p3)
        before(p1)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*|LMCodes fault[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
