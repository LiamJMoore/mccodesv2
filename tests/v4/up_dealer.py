#!/usr/bin/env python3
"""The showroom: what is for sale, what it costs, what is owed, and what nobody can get out of it.

    python3 tests/v4/up_dealer.py          (or through tests/run.py)

A price is worked out here and never taken from the browser. One press sent twice buys one car, pays one week and gives one
nod. A debt ends with the car. The list goes by who has waited, plates by who asked first, and a car stolen to order uses one
of the four jobs of the day. Wherever a day of the week matters, the day is handed to the rule and not waited for.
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
DAY = 86400
SUNDAY = "strtotime('2026-03-08 12:00:00')"       # a Sunday; its Monday is SUNDAY + DAY
RARE = ("cavallo", "phantasm", "veloce")
TABLES = ("cars", "plates", "people", "list", "weeks", "meet", "nods")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def php(code):
    """run a few lines inside the game and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def js(code):
    """the same, for one value"""
    said = php(f"echo json_encode({code});")
    try:
        return json.loads(said)
    except ValueError:
        raise RuntimeError(said[:900])


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    ts = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def token(s):
    m = re.search(r"name='verf' value='([^']+)'", s.get("/showroom.php?v=back")[2])
    return m.group(1) if m else ""


def act(s, do, view="papers", **post):
    return s.get(f"/showroom.php?v={view}", dict(post, do=do, verf=token(s)))[2]


def at_once(sessions, do, view="papers", **post):
    ready = [(s, dict(post, do=do, verf=token(s))) for s in sessions]
    return together([lambda s=s, d=d: s.get(f"/showroom.php?v={view}", d)[2] for s, d in ready])


def money(uid=2):
    return num(f"SELECT money + bankmoney FROM users WHERE userid = {uid}")


def rich(uid=2, pocket=100000000, bank=0, level=50):
    sql(f"UPDATE users SET money = {pocket}, bankmoney = {bank}, level = {level}, exp = 0, brave = 90, maxbrave = 90, jail = 0, hospital = 0, hp = maxhp, location = 1 WHERE userid = {uid}")


def clean():
    for t in TABLES:
        sql(f"DELETE FROM v4_showroom_{t}")
    for t in ("cars", "jobs", "garage"):
        sql(f"DELETE FROM v4_motor_{t} WHERE userid IN (1, 2, 3, 4)")
    sql("DELETE FROM events")
    for u in (1, 2, 3, 4):
        sql(f"INSERT INTO v4_motor_garage (userid, bays) VALUES ({u}, 5)")
        rich(u)


def old_car(uid=2, model="pup", cond=80, hot=0):
    sql(f"INSERT INTO v4_motor_cars (userid, model, paint, cond, hot_until, taken) VALUES ({uid}, '{model}', 'navy', {cond}, {hot}, 1)")
    return num("SELECT MAX(id) FROM v4_motor_cars")


def cars(uid=2):
    return num(f"SELECT COUNT(*) FROM v4_motor_cars WHERE userid = {uid}")


def newest(uid=2):
    return num(f"SELECT MAX(id) FROM v4_motor_cars WHERE userid = {uid}")


def field(what, cid):
    return one(f"SELECT {what} FROM v4_showroom_cars WHERE car = {cid}")


def total(model, **p):
    picks = json.dumps(p)
    return js(f"(function () {{ $f = showroom_floor(); $p = showroom_picks('{model}', json_decode('{picks}', true)); return showroom_bill('{model}', $p, '{model}' === $f['star'] ? $f['coat'] : '')['total']; }})()")


def buy(s, model, bill, how="cash", have=None, uid=2, **p):
    post = dict({"how": how, "total": bill, "have": cars(uid) if have is None else have}, **p)
    extras = post.pop("extras", [])
    post.update({f"extras[{i}]": x for i, x in enumerate(extras)})
    return act(s, "buy", f"car&m={model}", **post)


def before():
    """a database from before any of this, brought up to date by the first page that is asked for"""
    print("\n# coming from before")
    car = old_car(cond=61)
    for t in TABLES:
        sql(f"DROP TABLE v4_showroom_{t}")
    sql("UPDATE settings SET conf_value = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', conf_value, ','), ',385,', ',')) WHERE conf_name = 'engine_schema_steps'")
    sql("UPDATE settings SET conf_value = '344' WHERE conf_name = 'engine_schema' AND CAST(conf_value AS UNSIGNED) > 344")
    php("echo count(schema_upgrade());")
    check(num("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'v4\\_showroom\\_%'") == 7, "the seven tables are made")
    check(num(f"SELECT cond FROM v4_motor_cars WHERE id = {car}") == 61, "and a car somebody had is as it was")
    said = php("foreach (require 'engine/schema/385-showroom.php' as $q) { $db->exec($q); } echo 'twice';")
    check(said.endswith("twice"), "the step can be started twice", said)


def pages(a, b):
    print("\n# with nothing in it")
    clean()
    for v in ("", "?v=papers", "?v=plates", "?v=list", "?v=meet", "?v=back", "?v=drive", "?v=car&m=pico", "?v=car&m=veloce", "?v=car&m=nonsense", "?v[]=x&m[]=y", "?v=car&m=pico&coat=x'&rims[]=1&extras=stars&seats=%3Cb%3E"):
        code, _, page = a.get("/showroom.php" + v)
        check(code == 200 and "<h3>The showroom</h3>" in page and "</html>" in page, f"showroom.php{v} is a page", code)
    for v in ("?v=papers", "", "?v=meet"):
        check("showroom.php" in b.get("/showroom.php" + v)[2], f"and {v or 'the floor'} for somebody else")
    page = Session(a.base).get("/showroom.php")
    check("Ringway" not in page[2], "but not for somebody who has not come in", page[0])
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("sr-window" not in a.get("/showroom.php")[2], "nor for somebody in a cell")
    clean()


def floor():
    print("\n# the floor")
    r = js("""(function () {
        $seen = $by = []; $bad = 0; $star = 0;
        for ($w = 0; $w < 60; $w++) {
            $f = showroom_floor(turf_week(strtotime('2026-11-30 12:00:00') + $w * 604800));
            $n = [];
            foreach ($f['cars'] as $k => $coat) { $seen[$k] = true; $n[] = MCC_MODERN_CARS[$k][3]; $bad += in_array($k, MCC_SHOWROOM_RARE, true) || !isset(MCC_SHOWROOM_COATS[$coat]) ? 1 : 0; }
            $bad += $n === [1, 1, 2, 2, 3, 3, 4, 4, 5] ? 0 : 1;
            $star += isset($f['cars'][$f['star']]) && $f['cars'][$f['star']] === $f['coat'] ? 0 : 1;
            $by[] = implode(',', array_keys($f['cars']));
        }
        $same = 0;
        for ($i = 1; $i < 60; $i++) { $same += $by[$i] === $by[$i - 1] ? 1 : 0; }
        return [count($seen), count(MCC_MODERN_CARS) - 3, $bad, $star, $same];
    })()""")
    check(r[0] == r[1], "everything but the three rarest has its week on the floor inside a year", r)
    check(r[2] == 0 and r[3] == 0, "nine cars each week, two of a class and one of the dearest, and none of the rarest", r)
    check(r[4] == 0, "and no two weeks running are the same", r)


def buying(a, many, floor_now):
    print("\n# buying one")
    clean()
    model = next(k for k in floor_now["cars"] if k != floor_now["star"])
    away = js("array_key_first(array_diff_key(MCC_MODERN_CARS, showroom_floor()['cars'], array_flip(MCC_SHOWROOM_RARE)))")
    plain, full = total(model), total(model, coat="plum", rims="gold", seats="cream", extras=["stars", "tint"])
    listed = js(f"MCC_MODERN_CARS['{model}'][4]")
    check(plain == listed < full, "nothing chosen is the price on the card, and anything chosen is more", (listed, plain, full))
    was = money()
    page = buy(a, model, full, coat="plum", rims="gold", seats="cream", extras=["stars", "tint"])
    cid = newest()
    check(cars() == 1 and was - money() == full, "it is paid for to the dollar", (cars(), was - money(), full))
    check((field("coat", cid), field("wheels", cid), field("seats", cid), field("extras", cid)) == ("plum", "gold", "cream", "tint,stars"), "and it is the one that was chosen", field("extras", cid))
    check(num(f"SELECT cond FROM v4_motor_cars WHERE id = {cid}") == 100 and num(f"SELECT hot_until FROM v4_motor_cars WHERE id = {cid}") == 0, "new, and nobody is looking for it")
    check(num("SELECT shown FROM v4_showroom_people WHERE userid = 2") == cid, "the first is the one that people are shown")
    check(num("SELECT SUM(amount) FROM v4_ledger WHERE userid = 2 AND note LIKE 'bought a %'") == -full if one("SHOW TABLES LIKE 'v4_ledger'") else True, "the book has it")

    print("\n# what a browser may not say")
    was, had = money(), cars()
    for what, args in (("a price of one dollar", dict(bill=1)), ("no price", dict(bill="")), ("yesterday's price", dict(bill=plain - 10)), ("a price without the extra that is asked for", dict(bill=plain, extras=["stars"])),
                       ("a price with a letter in it", dict(bill="x1"))):
        buy(a, model, **args)
        check((money(), cars()) == (was, had), f"{what} buys nothing", (money() - was, cars() - had))
    buy(a, model, -plain)                                     # the sign is not read, so this is the right price or none
    check((was - money(), cars() - had) in ((0, 0), (plain, 1)), "and a minus sign does not turn it round", (was - money(), cars() - had))
    was, had = money(), cars()
    buy(a, away, total(away))
    check((money(), cars()) == (was, had), "nor does the right price for one that is not on the floor")
    buy(a, "veloce", total("veloce"))
    check((money(), cars()) == (was, had), "nor for one that has a list")
    buy(a, model, plain, how="free")
    check((money(), cars()) == (was, had) or (was - money() == plain), "a way of paying that there is not is not a way of not paying", (was - money(), cars() - had))
    rich(level=1)
    top = next(k for k in floor_now["cars"] if js(f"MCC_MODERN_CARS['{k}'][3]") == 5)
    had = cars()
    buy(a, top, total(top))
    check(cars() == had, "somebody at level 1 does not drive off in the dearest")
    rich()
    was = money()
    a.get(f"/showroom.php?v=car&m={model}", {"do": "buy", "how": "cash", "total": plain, "have": cars()})
    check(money() == was, "and nothing is sold without the page's token")
    r = js(f"showroom_picks('{model}', ['coat' => 'gold plated', 'rims' => ['a'], 'extras' => ['stars', 'stars', 'free', '<b>', 'tint', 'line', 'sound', 'heat', 'glow', 'hook']])")
    check(r["coat"] == "slate" and r["rims"] == "plain" and len(r["extras"]) == 5 and "free" not in r["extras"], "colours that there are not are the plain one, and five extras are five", r)

    print("\n# short, full, and twice at once")
    clean()
    rich(pocket=plain - 1)
    buy(a, model, plain)
    check(cars() == 0 and money() == plain - 1, "a dollar short is short, and nothing moves")
    rich(pocket=100, bank=plain - 100)
    buy(a, model, plain)
    check(cars() == 1 and money() == 0, "the bank makes up what the pocket has not got")
    clean()
    sql("UPDATE v4_motor_garage SET bays = 1 WHERE userid = 2")
    old_car()
    was = money()
    buy(a, model, plain)
    check(cars() == 1 and money() == was, "a full lock-up buys nothing and pays nothing")
    clean()
    was = money()
    ready = dict(how="cash", total=plain, have=0)
    at_once(many, "buy", f"car&m={model}", **ready)
    check(cars() == 1 and was - money() == plain, "eight presses at once buy one car and pay for one", (cars(), was - money()))

    print("\n# the old one against it")
    clean()
    mine, theirs, hot = old_car(cond=90), old_car(uid=3), old_car(hot=4000000000)
    worth = js(f"showroom_trade(motors_car(2, {mine}))")
    was = money()
    buy(a, model, plain, trade=theirs, **{f"worth_{theirs}": 1})
    check(cars() == 2 and money() == was and cars(3) == 1, "somebody else's car is not theirs to give")
    buy(a, model, plain, trade=hot, **{f"worth_{hot}": 1})
    check(cars() == 2 and money() == was, "a hot one is not wanted")
    buy(a, model, plain, trade=mine, **{f"worth_{mine}": worth + 1})
    check(cars() == 2 and money() == was, "and it is not worth more for having been told so")
    sql("UPDATE v4_motor_garage SET bays = 2 WHERE userid = 2")
    at_once(many, "buy", f"car&m={model}", how="cash", total=plain, have=2, trade=mine, **{f"worth_{mine}": worth})
    check(num(f"SELECT COUNT(*) FROM v4_motor_cars WHERE id = {mine}") == 0 and cars() == 2, "it goes, and the new one has its bay", cars())
    check(was - money() == plain - worth, "for what the fence would have given, once", (was - money(), plain - worth))


def terms(a, many, floor_now):
    print("\n# paying by the week")
    clean()
    model = "x"
    model = next(k for k in floor_now["cars"] if js(f"MCC_MODERN_CARS['{k}'][3]") == 3)
    bill = total(model)
    t = js(f"showroom_terms({bill})")
    check(t["down"] >= bill / 4 and t["loan"] == bill - t["down"] and t["owed"] >= t["loan"] and 7 * t["weekly"] < t["owed"] <= 8 * t["weekly"], "a quarter down, and the rest is eight weeks", t)
    was = money()
    buy(a, model, bill, how="terms")
    cid = newest()
    check(was - money() == t["now"] and num(f"SELECT owed FROM v4_showroom_cars WHERE car = {cid}") == t["owed"], "the deposit is paid today and the rest is owed")
    had = cars()
    buy(a, model, bill, how="terms")
    check(cars() == had, "one at a time")
    was = money()
    for f, w in (("motors_sell(2, %d, 0)", "sold"), ("motors_strip(2, %d)", "stripped")):
        r = js(f % cid)
        check(isinstance(r, str) and "to pay on it" in r and cars() == had and money() == was, f"it cannot be {w} until it is paid for", r)
    check(js(f"showroom_ties({cid})") is not None and js(f"showroom_ties({cid}, 'parts')") is not None and js("showroom_ties(0)") is None, "whoever asks is told the same")
    act(a, "pay", car=cid, sum=t["weekly"], owed=t["owed"] + 1)
    act(a, "pay", car=cid, sum=1, owed=t["owed"])
    act(a, "pay", car=cid, sum=0, owed=t["owed"], all=1)
    check(money() == was, "a week costs what a week costs, whatever the page says")
    at_once(many, "pay", car=cid, sum=t["weekly"], owed=t["owed"])
    check(was - money() == t["weekly"] and num(f"SELECT owed FROM v4_showroom_cars WHERE car = {cid}") == t["owed"] - t["weekly"], "one press eight times pays one week", was - money())

    due = num(f"SELECT due FROM v4_showroom_cars WHERE car = {cid}")
    was = money()
    together([lambda: php(f"showroom_tick({due}, 2);") for _ in range(4)])
    check(was - money() == t["weekly"], "and the week that falls due is taken once, however many jobs run", was - money())
    check(num(f"SELECT COUNT(*) FROM events WHERE evUSER = 2") == 1, "with one letter to say so", num("SELECT COUNT(*) FROM events WHERE evUSER = 2"))

    print("\n# not paying by the week")
    owed = num(f"SELECT owed FROM v4_showroom_cars WHERE car = {cid}")
    rich(pocket=5)
    for n in (1, 2):
        due = num(f"SELECT due FROM v4_showroom_cars WHERE car = {cid}")
        php(f"showroom_tick({due - 1}, 2); showroom_tick({due}, 2);")
        check(num(f"SELECT missed FROM v4_showroom_cars WHERE car = {cid}") == n and num(f"SELECT owed FROM v4_showroom_cars WHERE car = {cid}") == owed and cars() == had, f"miss {n}: a letter, three more days, and nothing added")
    check("written twice" in a.get("/showroom.php?v=papers")[2], "their papers say how it stands")
    php(f"$db->exec('UPDATE `v4_showroom_cars` SET `due` = 1 WHERE `car` = {cid}'); $set['city_off'] = 'showroom'; showroom_hour();")
    check(cars() == had and num(f"SELECT missed FROM v4_showroom_cars WHERE car = {cid}") == 2, "and while staff have the showroom shut nothing falls due and no car goes back")
    sql(f"UPDATE v4_showroom_cars SET due = {due} WHERE car = {cid}")
    due = num(f"SELECT due FROM v4_showroom_cars WHERE car = {cid}")
    php(f"showroom_tick({due}, 2);")
    check(cars() == had - 1 and num("SELECT COUNT(*) FROM v4_showroom_cars WHERE userid = 2 AND owed > 0") == 0 and money() >= 5, "the third time it goes back, and nothing is owed", (cars(), money()))
    check(num("SELECT money FROM users WHERE userid = 2") >= 0 and num("SELECT bankmoney FROM users WHERE userid = 2") >= 0, "nobody is left with less than nothing")
    rich()
    n = cars()
    buy(a, model, bill, how="terms")
    check(cars() == n, "no more finance for a month")
    buy(a, model, bill)
    check(cars() == n + 1, "but their money is good")

    print("\n# done with it early, and a car that is gone")
    clean()
    buy(a, model, bill, how="terms")
    cid = newest()
    off = js(f"showroom_off(['owed' => {t['owed']}])")
    check(t["loan"] <= off <= t["loan"] + 1, "all of it today is what was lent, and none of the charge", (off, t["loan"]))
    was = money()
    at_once(many, "pay", car=cid, sum=off, owed=t["owed"], all=1)
    check(was - money() == off and num(f"SELECT owed + due FROM v4_showroom_cars WHERE car = {cid}") == 0, "and that is the end of it, once", was - money())
    check(js(f"showroom_ties({cid})") is None, "now it is theirs to sell")
    clean()
    buy(a, model, bill, how="terms")
    cid = newest()
    sql(f"DELETE FROM v4_motor_cars WHERE id = {cid}")
    was = money()
    php(f"showroom_tick(time() + 8 * {DAY}, 2);")
    check(num(f"SELECT COUNT(*) FROM v4_showroom_cars WHERE car = {cid}") == 0 and money() == was, "a car that is no longer anywhere takes its debt with it")
    r = js("(function () { $o = []; foreach (MCC_MODERN_CARS as $k => $c) { for ($w = 0; $w < 8; $w++) { $t = showroom_terms($c[4]); $o[] = max(0, intdiv($c[4] * MCC_SHOWROOM_BACK, 100) - showroom_off(['owed' => $t['owed'] - $w * $t['weekly']])) - $t['down'] - $w * $t['weekly']; } } return max($o); })()")
    check(r < 0, "and no car handed back at any week gives back what was paid on it", r)
    clean()
    buy(a, model, bill, how="terms")
    cid = newest()
    w = js("worth_of($db->row('SELECT * FROM users WHERE userid = 2'))['parts']['cars'] ?? 0")
    worth = js(f"motors_price($db->row('SELECT * FROM v4_motor_cars WHERE id = {cid}'))")
    check(w == max(0, worth - t["loan"]), "in the books it is worth what it would fetch, less what is owed on it", (w, worth))
    sql(f"UPDATE v4_showroom_cars SET missed = 2 WHERE car = {cid}")
    rich(pocket=100)
    r = js(f"motors_challenge(2, '', date('Y-m-d'), 1, {cid}, 'hard', 100)")
    php(f"showroom_tick({num(f'SELECT due FROM v4_showroom_cars WHERE car = {cid}')}, 2);")
    check(isinstance(r, dict) and cars() == 0 and money() == 100 and one(f"SELECT status FROM v4_motor_duels WHERE id = {r['id']}") == "cancelled", "putting it up for a race does not keep it from going back, and the stake is returned", (r, cars(), money()))
    clean()
    buy(a, model, bill)
    w = js("worth_of($db->row('SELECT * FROM users WHERE userid = 2'))['parts']['cars'] ?? 0")
    check(w == js(f"motors_price($db->row('SELECT * FROM v4_motor_cars WHERE id = {newest()}'))"), "and one that is paid for counts for what its papers are worth", w)
    clean()
    rich(level=5)
    r = js(f"showroom_bars(2, 5, ordinary_day(5) * 15)")
    check(isinstance(r, str) and "lends" in r and isinstance(js("showroom_bars(2, 4, 1)"), str), "nobody is lent more than two weeks of days, and nobody new is lent anything", r)


def queue(a, b, many):
    print("\n# the list")
    clean()
    was = money()
    down = js("(int)ceil(MCC_MODERN_CARS['cavallo'][4] * MCC_SHOWROOM_LIST_DOWN / 100)")
    at_once(many, "join", "list", model="cavallo")
    check(num("SELECT COUNT(*) FROM v4_showroom_list WHERE userid = 2") == 1 and was - money() == down, "one name, one place, one deposit", was - money())
    act(a, "join", "list", model="pico")
    act(a, "join", "list", model="x' OR 1")
    check(num("SELECT COUNT(*) FROM v4_showroom_list") == 1, "there is a list for three cars and no others")
    at_once(many, "leave", "list", model="cavallo")
    check(money() == was, "a name taken off eight times has its money back once", money() - was)
    rich(3, level=10)
    act(b, "join", "list", model="cavallo")
    check(num("SELECT COUNT(*) FROM v4_showroom_list") == 0, "it starts at the level that the car does")

    rich(3)
    # eight strangers, then player 2: two go this week, two the next, and the ninth is still the ninth
    sql("INSERT INTO v4_showroom_list (id, userid, model, down, at) VALUES " + ",".join(f"({100 + i}, {900 + i}, 'cavallo', 10, 1)" for i in range(8)))
    act(a, "join", "list", model="cavallo")
    check("8 people before you" in a.get("/showroom.php?v=list")[2], "they are told how many are in front of them")
    sql("DELETE FROM v4_showroom_weeks")
    together([lambda: php(f"showroom_settle({SUNDAY} + {DAY});") for _ in range(4)])
    turns = [int(x) for x, in sql("SELECT userid FROM v4_showroom_list WHERE until > 0 ORDER BY id")]
    check(turns == [900, 901], "each week the two who have waited longest, however many times it is asked", turns)
    php(f"showroom_settle({SUNDAY} + 8 * {DAY} - 7200);")
    turns = [int(x) for x, in sql("SELECT userid FROM v4_showroom_list WHERE until > 0 ORDER BY id")]
    check(turns[-1] < 904 and 2 not in turns, "nobody is put in above them", turns)
    check(js("[showroom_share(0), showroom_share(12), showroom_share(60)]") == [2, 2, 10], "a long list goes faster: nobody waits more than six weeks or so")
    sql("DELETE FROM v4_showroom_list")
    sql(f"INSERT INTO v4_showroom_list (userid, model, down, at, until) VALUES (2, 'cavallo', {down}, 1, UNIX_TIMESTAMP() + 90000)")
    bill, was = total("cavallo"), money()
    buy(b, "cavallo", bill, uid=3)
    check(cars(3) == 0, "somebody else cannot have the one with their name on")
    at_once(many, "buy", "car&m=cavallo", how="cash", total=bill, have=0)
    check(cars() == 1 and was - money() == bill - down and num("SELECT COUNT(*) FROM v4_showroom_list") == 0, "their turn: one car, and the deposit comes off it", was - money())
    act(a, "join", "list", model="cavallo")
    check(num("SELECT COUNT(*) FROM v4_showroom_list") == 0, "somebody who has one does not go round again")
    sql(f"INSERT INTO v4_showroom_list (userid, model, down, at, until) VALUES (3, 'veloce', 320000, 1, 5)")
    was = money(3)
    together([lambda: php("showroom_settle();") for _ in range(4)])
    check(money(3) - was == 320000 and num("SELECT COUNT(*) FROM v4_showroom_list") == 0, "a turn that nobody comes for gives the deposit back, once", money(3) - was)


def plates(a, b, many, many_b, staff):
    print("\n# plates")
    clean()
    bad = ["FUCK", "FVCK", "PHUCK1", "C0CK", "N1GGA", "N1GG3R", "H1TLER", "KKK", "1488", "SH1T", "5H1TE", "CVNT", "WANK3R", "RAP3", "ADM1N", "ST4FF", "NAZ1", "TW4T", "AR5E", "FUUCK", "SSHIT", "KIKES", "PEDOS", "RAPE99", "1SLAG", "N1G", "NEGRO", "H8JEWS"]
    r = js(f"array_values(array_filter({json.dumps(bad)}, fn (string $p): bool => showroom_plate_bars($p) === null))")
    check(r == [], "rude ones are refused, however they are spelt", r)
    good = ["BOSS", "A", "GR1N", "LUCKY7", "CLASS", "MR JAY", "SUNDAY", "GRAPE1", "SHIP5", "N1GHT", "PASS1", "COCOA", "TITAN", "DICKENS", "ESSEX", "SK8", "MASSIVE", "KNIGHT", "DICKSON", "NEGRONI", "NIGEL", "JEWEL", "DRAPER"]
    r = js(f"array_values(array_filter({json.dumps(good)}, fn (string $p): bool => showroom_plate_bars(showroom_stamp($p)) !== null))")
    check(r == [], "and harmless ones are not", r)
    forms = ["", "ABCDEFGH", "A-B", "<b>", "\u0410\u0412", "A\nB", "%41", "\u00c9T\u00c9", "A'B"]
    r = js(f"array_values(array_filter({json.dumps(forms)}, fn (string $p): bool => showroom_plate_bars(showroom_stamp($p)) === null))")
    check(r == [], "seven letters and figures, and no others", r)
    was = money()
    act(a, "plate", "plates", text="BOSS", sum=18000)
    act(a, "plate", "plates", text="BOSS", sum=0)
    check(num("SELECT COUNT(*) FROM v4_showroom_plates") == 0 and money() == was, "a short one is not to be had at the price of a long one")
    was3 = money(3)
    ready = [(s, dict(do="plate", text="boss", sum=180000, verf=token(s))) for s in many[:4] + many_b[:4]]
    together([lambda s=s, d=d: s.get("/showroom.php?v=plates", d) for s, d in ready])
    check(num("SELECT COUNT(*) FROM v4_showroom_plates WHERE plate = 'BOSS'") == 1 and was - money() + was3 - money(3) == 180000, "two people ask for one at the same moment: one has it, and one has paid", was - money() + was3 - money(3))
    sql("DELETE FROM v4_showroom_plates")
    act(a, "plate", "plates", text="BOSS", sum=180000)
    act(b, "plate", "plates", text="B0SS", sum=180000)
    check(num("SELECT COUNT(*) FROM v4_showroom_plates") == 1, "nor can somebody else have one that only looks the same")
    mine, other, theirs = old_car(), old_car(), old_car(uid=3)
    act(b, "fit", "plates", plate="BOSS", car=theirs)
    check(num("SELECT car FROM v4_showroom_plates") == 0, "somebody else's plate does not go on my car")
    act(a, "fit", "plates", plate="BOSS", car=theirs)
    check(num("SELECT car FROM v4_showroom_plates") == 0, "nor mine on somebody else's")
    act(a, "fit", "plates", plate="BOSS", car=mine)
    act(a, "show", car=mine)
    check(num("SELECT car FROM v4_showroom_plates") == mine and ">BOSS<" in b.get("/viewuser.php?u=2")[2], "it goes on a car, and people see it")
    act(a, "fit", "plates", plate="BOSS", car=other)
    check(num("SELECT car FROM v4_showroom_plates") == other, "and moves to another")
    sql(f"UPDATE v4_motor_cars SET hot_until = 4000000000 WHERE id = {mine}")
    act(a, "fit", "plates", plate="BOSS", car=mine)
    check(num("SELECT car FROM v4_showroom_plates") == other, "but not to a hot one")
    act(b, "pull", "meet", plate="BOSS")
    check(num("SELECT userid FROM v4_showroom_plates") == 2, "a player cannot take one off the road")
    was = money()
    at_once([staff], "pull", "meet", plate="BOSS")
    act(staff, "pull", "meet", plate="BOSS")
    check(num("SELECT userid FROM v4_showroom_plates") == 0 and money() - was == 180000, "staff can, and what was paid for it comes back once", money() - was)
    act(a, "plate", "plates", text="BOSS", sum=180000)
    check(num("SELECT userid FROM v4_showroom_plates WHERE plate = 'BOSS'") == 0, "and nobody has it again")
    for i in range(7):
        act(a, "plate", "plates", text=f"TEST{i}AB", sum=18000)
    check(num("SELECT COUNT(*) FROM v4_showroom_plates WHERE userid = 2") == 6, "six are enough for anybody")
    page = a.get("/showroom.php?v=plates&text=" + "%3Cscript%3Ex")[2]
    check("<script>x" not in page.lower(), "what is typed there is not written into the page")


def drive(a, many, floor_now):
    print("\n# a drive")
    clean()
    model = next(k for k in floor_now["cars"] if k != floor_now["star"])
    at_once(many, "drive", f"car&m={model}")
    d = json.loads(one("SELECT drive FROM v4_showroom_people WHERE userid = 2"))
    check(d["m"] == model and d["did"] == [], "they get in", d)
    seed = d["seed"]
    act(a, "drive", f"car&m={model}")
    check(json.loads(one("SELECT drive FROM v4_showroom_people WHERE userid = 2"))["seed"] == seed, "once: the road does not change by asking again")
    way = {"bexley": "quick", "priya": "cheeky", "clive": "smooth"}[d["who"]]
    act(a, "turn", "drive", step=0, way="sideways")
    act(a, "turn", "drive", step=2, way=way)
    check(json.loads(one("SELECT drive FROM v4_showroom_people WHERE userid = 2"))["did"] == [], "a turning that is not there is not taken")
    at_once(many, "turn", "drive", step=0, way=way)
    check(json.loads(one("SELECT drive FROM v4_showroom_people WHERE userid = 2"))["did"] == [way], "one press eight times is one turning")
    act(a, "turn", "drive", step=1, way=way)
    page = act(a, "turn", "drive", step=2, way=way)
    week = js("turf_week()")
    check(one("SELECT gift FROM v4_showroom_people WHERE userid = 2") == f"{week}|{model}" and "on the house" in page, "driven the way they like, the dearest extra is on the house")
    act(a, "drive", f"car&m={model}")
    check(len(json.loads(one("SELECT drive FROM v4_showroom_people WHERE userid = 2"))["did"]) == 3, "and that is the drive for today")
    bill = js(f"showroom_bill('{model}', showroom_picks('{model}', ['extras' => ['stars', 'line']]), '', true)['total']")
    paid, was = total(model, extras=["stars", "line"]), money()
    check(bill == total(model, extras=["line"]) < paid, "the dearest one, and only that")
    buy(a, model, bill, extras=["stars", "line"])
    check(cars() == 1 and was - money() == bill and one("SELECT gift FROM v4_showroom_people WHERE userid = 2") == "", "it is given once", was - money())
    was = money()
    buy(a, model, bill, extras=["stars", "line"])
    check(cars() == 1 and money() == was, "and not on the next")


def norris(a, many):
    print("\n# round the back")
    clean()
    down, rest = js("showroom_job_price('hexr')")
    was = money()
    act(a, "order", "back", model="veloce")
    act(a, "order", "back", model="lantern9")
    check(money() == was, "he does not take an order for one that has a list")
    at_once(many, "order", "back", model="hexr")
    check(was - money() == down and one("SELECT job FROM v4_showroom_people WHERE userid = 2") == "hexr", "an order is paid for once", was - money())
    r = js("showroom_job_go(2, 100)")
    check(isinstance(r, dict) and r["won"] is False and num("SELECT COUNT(*) FROM v4_motor_jobs WHERE userid = 2") == 1, "a try that fails is one of the car jobs of the day", r)
    sql("UPDATE users SET jail = 0, hospital = 0 WHERE userid = 2")
    check(isinstance(js("showroom_job_go(2, 1)"), str) and cars() == 0, "one try a day")
    sql("DELETE FROM v4_motor_jobs WHERE userid = 2")
    day = js("date('Y-m-d')")
    sql("INSERT INTO v4_motor_jobs (userid, slot, city, spot, day, won) VALUES " + ",".join(f"(2, '{day} {i}', 1, {i}, '{day}', 0)" for i in range(4)))
    r = js("showroom_job_go(2, 1)")
    check(isinstance(r, str) and "too many cars" in r and cars() == 0, "and not after four in the street", r)
    sql("DELETE FROM v4_motor_jobs WHERE userid = 2")
    bays = js("motors_garage(2)['bays'] + patron_extra(2, 'bay')")
    ids = [old_car() for _ in range(bays)]
    was, brave = money(), num("SELECT brave FROM users WHERE userid = 2")
    r = js("showroom_job_go(2, 100)")
    check(isinstance(r, str) and "full" in r and num("SELECT brave FROM users WHERE userid = 2") == brave and num("SELECT COUNT(*) FROM v4_motor_jobs WHERE userid = 2") == 0, "with nowhere to put it nobody is sent to be caught for it", r)
    sql("DELETE FROM v4_motor_cars WHERE userid = 2")
    together([lambda: php("showroom_job_go(2, 1);") for _ in range(5)])
    cid = newest()
    check(cars() == 1 and was - money() == rest and one("SELECT job FROM v4_showroom_people WHERE userid = 2") == "", "five goes at the same moment bring one car, and the other half is paid once", (cars(), was - money()))
    check(num("SELECT brave FROM users WHERE userid = 2") == brave - js("MCC_MOTORS_BRAVE['quiet'][2]"), "with the nerve of one job")
    cond = num(f"SELECT cond FROM v4_motor_cars WHERE id = {cid}")
    check(68 <= cond <= 80 and num(f"SELECT hot_until > UNIX_TIMESTAMP() FROM v4_motor_cars WHERE id = {cid}") == 1 and field("source", cid) == "order", "used, and hot", cond)
    sql(f"UPDATE v4_motor_cars SET hot_until = 0 WHERE id = {cid}")
    was = money()
    r = js(f"motors_sell(2, {cid}, 0)")
    check(isinstance(r, str) and "Norris" in r and money() == was and cars() == 1, "the fence will not have it", r)
    star = js("showroom_floor()")
    model = next(k for k in star["cars"] if k != star["star"])
    buy(a, model, total(model), trade=cid, **{f"worth_{cid}": 0})
    check(cars() == 1 and money() == was, "and nor will the showroom")
    check(js(f"showroom_ties({cid}, 'parts')") is None, "but it can be stripped")
    clean()
    act(a, "order", "back", model="hexr")
    was = money()
    at_once(many, "off", "back")
    check(money() - was == down - -(-down * 10 // 100), "called off eight times, nine tenths comes back once", money() - was)
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    act(a, "order", "back", model="toro")
    check(one("SELECT job FROM v4_showroom_people WHERE userid = 2") == "", "nobody orders what they are not up to")

    print("\n# his slate")
    clean()
    want = js("array_keys(showroom_slate(2, motors_class_for(50), ''))")
    check(len(set(want)) == 2, "two cars, and not the same one twice", want)
    ids = [old_car(model=want[0]), old_car(model=want[0]), old_car(model=want[1])]
    other = old_car(model=js(f"array_key_first(array_diff_key(MCC_MOTORS_MODELS, array_flip({json.dumps(want)}), MCC_MODERN_CARS))"))
    price, fence = js(f"[showroom_slate_price(motors_car(2, {ids[0]})), motors_price(motors_car(2, {ids[0]}))]")
    check(price == fence * 115 // 100, "he gives fifteen percent more than the fence", (price, fence))
    was = money()
    act(a, "slate", "back", car=ids[0], sum=price + 1)
    act(a, "slate", "back", car=other, sum=0)
    check(money() == was and cars() == 4, "not more than that, and not for something else")
    at_once(many, "slate", "back", car=ids[0], sum=price)
    check(money() - was == price and cars() == 3, "one car, paid for once", money() - was)
    act(a, "slate", "back", car=ids[1], sum=0)
    check(cars() == 3, "and one of each in a week")
    act(a, "slate", "back", car=ids[2], sum=0)
    check(cars() == 2, "the other he will still have")


def meet(a, b, admin):
    print("\n# Sunday")
    clean()
    mine, hot = old_car(), old_car(hot=4000000000)
    old_car(uid=3)
    check(isinstance(js(f"showroom_meet_enter(2, true, {SUNDAY})"), str), "somebody who shows no car has none to stand there")
    act(a, "show", car=hot)
    check(num("SELECT COALESCE(MAX(shown), 0) FROM v4_showroom_people WHERE userid = 2") == 0, "a hot car is not shown to anybody")
    act(a, "show", car=newest(3))
    check(num("SELECT COALESCE(MAX(shown), 0) FROM v4_showroom_people WHERE userid = 2") == 0, "nor somebody else's")
    act(a, "show", car=mine)
    check(num("SELECT shown FROM v4_showroom_people WHERE userid = 2") == mine, "their own is")
    page = b.get("/viewuser.php?u=2")[2]
    check("sc-ride" in page and "The car" not in page.split("sc-ride")[0][-20:], "and stands on their profile")
    check("sr-kerb" in a.get("/house.php")[2] and "sr-kerb" not in b.get("/house.php")[2], "and outside their house, and only theirs")
    check(isinstance(js(f"showroom_meet_enter(2, true, {SUNDAY} - 3 * {DAY})"), dict), "a space can be taken any day of the week")
    check(isinstance(js(f"showroom_nod(3, 2, {SUNDAY} - {DAY})"), str) and isinstance(js(f"showroom_nod(3, 2, {SUNDAY} + {DAY})"), str), "but nobody nods on a Saturday, or on a Monday")
    together([lambda: php(f"showroom_nod(3, 2, {SUNDAY});") for _ in range(6)])
    check(num("SELECT nods FROM v4_showroom_meet WHERE userid = 2") == 1 and num("SELECT nods FROM v4_showroom_people WHERE userid = 2") == 1, "six nods at the same moment from one head are one nod")
    check(isinstance(js(f"showroom_nod(2, 2, {SUNDAY})"), str) and isinstance(js(f"showroom_nod(2, 3, {SUNDAY})"), str), "nobody nods at their own, or at a car that is not there")
    php(f"showroom_meet_enter(2, false, {SUNDAY}); showroom_meet_enter(2, true, {SUNDAY});")
    check(isinstance(js(f"showroom_nod(3, 2, {SUNDAY})"), str) and num("SELECT nods FROM v4_showroom_meet WHERE userid = 2") == 1, "backing out and coming back does not make a second round of it")
    week = js(f"turf_week({SUNDAY})")
    sql(f"INSERT INTO v4_showroom_meet (week, userid, car, at) VALUES " + ",".join(f"('{week}', {950 + i}, 1, 1)" for i in range(7)))
    r = [js(f"showroom_nod(3, {950 + i}, {SUNDAY})") for i in range(7)]
    check(sum(isinstance(x, dict) for x in r) == 4, "five nods are all anybody has", r)
    check(money() == 100000000 and money(3) == 100000000, "and a nod is worth nothing")
    sql("DELETE FROM v4_showroom_weeks")
    sql(f"UPDATE v4_showroom_meet SET nods = 5 WHERE week = '{week}' AND userid = 2")
    wire = "SELECT COUNT(*) FROM v4_wire WHERE userid = 2 AND text LIKE '%car meet%'"
    before_ = num(wire) if one("SHOW TABLES LIKE 'v4_wire'") else None
    together([lambda: php(f"showroom_settle({SUNDAY} + {DAY});") for _ in range(4)])
    if before_ is not None:
        check(num(wire) - before_ == 1, "the most nodded at is in the news once", num(wire) - before_)
    # the page itself, whatever day this is run on
    php("showroom_meet_enter(2, true);")
    page = b.get("/showroom.php?v=meet")[2]
    check("player1" in page and "sr-lot" in page, "the line is there to be seen")
    sql("UPDATE users SET username = '<b>x' WHERE userid = 2")
    page = b.get("/showroom.php?v=meet")[2]
    check("<b>x" not in page.replace("<b>x</b>", "") or "&lt;b&gt;x" in page, "and a name with a tag in it is only a name")
    sql("UPDATE users SET username = 'player1' WHERE userid = 2")


def sizes(a, floor_now):
    print("\n# how much of it there is")
    import gzip
    clean()
    for k in list(floor_now["cars"])[:4]:
        buy(a, k, total(k), extras=["stars", "tint", "glow"])
    for v in ("", "?v=papers", f"?v=car&m={list(floor_now['cars'])[-1]}", "?v=meet", "?v=back", "?v=plates"):
        n = len(gzip.compress(a.get("/showroom.php" + v)[2].encode("latin-1")))
        check(n <= 24000, f"showroom.php{v} is small enough to send", n)
    for f in ("css/page/showroom.css", "js/page/showroom.js"):
        raw = open(os.path.join(ROOT, f), "rb").read()
        check(len(gzip.compress(raw)) <= 9000 and max(raw) < 128, f"so is {f}", len(gzip.compress(raw)))


def gone(staff):
    print("\n# a player who is deleted")
    clean()
    sql("SET sql_mode = ''; INSERT INTO users (userid, username, login_name, user_level, level, display_pic, staffnotes, hospreason, jail_reason, signedup) VALUES (7003, 'Going Soon', 'gs3', 1, 5, '', '', '', '', 1)")
    sql("INSERT INTO v4_showroom_plates (plate, seen, userid, paid, at) VALUES ('GONE1', 'G0NE1', 7003, 1, 1)")
    sql(f"INSERT INTO v4_showroom_list (userid, model, down, at) VALUES (7003, '{js('MCC_SHOWROOM_RARE[0]')}', 1, 1)")
    find = lambda step, h: re.search(rf"step={step}.*?name='verf' value='([^']+)'", h, re.S)[1]
    page = staff.get("/staff_users.php?action=deluser&step=2", {"user": "7003", "verf": find(2, staff.get("/staff_users.php?action=deluser")[2])})[2]
    staff.get("/staff_users.php?action=deluser&step=3", {"userid": "7003", "yesorno": "Yes", "verf": find(3, page)})
    check([num(f"SELECT COUNT(*) FROM {t} WHERE userid = 7003") for t in ("users", "v4_showroom_plates", "v4_showroom_list")] == [0, 0, 0], "leaves the plate for somebody else, and the place on the list")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8876))) as srv:
        first = Session(srv.base)
        first.login("player1", "playerpass1")
        first.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")

        def logins(n, who, pw):
            out = []
            for _ in range(n):
                s = Session(srv.base)
                s.login(who, pw)
                out.append(s)
            return out
        many, many_b = logins(8, "player1", "playerpass1"), logins(4, "player2", "playerpass2")
        staff = logins(1, "admin", "adminpass1")[0]
        a, b = many[0], many_b[0]
        before()
        pages(a, b)
        floor()
        now = js("showroom_floor()")
        buying(a, many, now)
        terms(a, many, now)
        queue(a, b, many)
        plates(a, b, many, many_b, staff)
        drive(a, many, now)
        norris(a, many)
        meet(a, b, staff)
        gone(staff)
        sizes(a, now)
        clean()
    log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
    errs = [x for x in log.splitlines() if "PHP " in x and "Development Server" not in x]
    check(not errs, "no PHP error or warning in all of that", errs[:3])
    print("\nThe showroom is open." if not failed else f"\n{failed} check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
