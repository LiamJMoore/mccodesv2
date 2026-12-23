#!/usr/bin/env python3
"""The getaway car, and other players' runs on the start line.

    python3 tests/v4/up_wheels.py          (or through tests/run.py)

A car picked out in the Lock-up is the one that is chased: its points are on the page and in the odds, it is dented once
for each turning, and it cannot be sold from under the chase. Without one, nothing is different. A run on the start line is
a real one, near enough to a regular's time to make no difference, and nobody hears twice that they were beaten.
"""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
sys.path.insert(0, os.path.join(ROOT, "tests", "v4"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
RACE = "/motors.php?v=race&no=2"           # the one course that is run at any hour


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
    """run a few lines inside the game, as player 2, and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def token(s):
    for page in ("/motors.php?v=garage", "/motors.php?v=race", "/motors.php"):
        m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
        if m:
            return m.group(1)
    raise RuntimeError("no form with a token anywhere on motors.php")


def act(s, do, page="/motors.php?v=garage", **post):
    return s.get(page, dict(post, do=do, verf=token(s)))[2]


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    ts = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def all_act(sessions, do, page="/motors.php?v=garage", **post):
    """the same action from every session at the same moment"""
    ready = [(s, dict(post, do=do, verf=token(s))) for s in sessions]
    return together([lambda s=s, d=d: s.get(page, d)[2] for s, d in ready])


def car(uid=2, model="vesper", cond=80, **more):
    data = dict(dict(userid=uid, model=f"'{model}'", paint="'navy'", cond=cond, taken=1), **more)
    sql(f"INSERT IGNORE INTO v4_motor_garage (userid) VALUES ({uid})")
    sql(f"INSERT INTO v4_motor_cars ({','.join(data)}) VALUES ({','.join(str(v) for v in data.values())})")
    return int(one("SELECT MAX(id) FROM v4_motor_cars"))


def clean():
    for t in ("cars", "jobs", "races", "duels", "garage", "weeks"):
        sql(f"DELETE FROM v4_motor_{t}")
    for t in ("v4_chases", "blacklist", "v4_marks", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, level = 20, exp = 0, brave = 60, maxbrave = 60, jail = 0, hospital = 0, hp = maxhp, location = 1 WHERE userid IN (1, 2, 3, 4)")


def cond(cid):
    return num(f"SELECT cond FROM v4_motor_cars WHERE id = {cid}")


def getaway(uid=2):
    return num(f"SELECT getaway FROM v4_motor_garage WHERE userid = {uid}")


def chase(car=0, of=0, turn="c_market", gap=4, step=0, ride="car", uid=2):
    sql(f"DELETE FROM v4_chases WHERE userid = {uid}")
    turns = json.dumps({"car": [turn] * 6, "foot": [turn] * 6})
    sql(f"INSERT INTO v4_chases (userid, step, gap, heat, ride, car, car_of, city, why, turns, log, result, started, touched) VALUES ({uid}, {step}, {gap}, 2, '{ride}', {car}, {of}, 1, '', '{turns}', '[]', '[]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
    return num("SELECT MAX(id) FROM v4_chases")


def chances(page):
    return [int(x) for x in re.findall(r">(\d+)%<", page.split("class='count'")[0].split("name='step'")[-1])]


def choice(a, many):
    """which car, and who may say so"""
    print("\n# picking one out")
    clean()
    mine, other, theirs = car(cond=80), car(model="six", cond=20), car(uid=3)
    page = a.get(f"/motors.php?v=garage&car={mine}")[2]
    check("class='flee'" in page and "getaway" in page and getaway() == 0, "the bench says what a car is worth with the law behind it, and none is picked out")
    act(a, "getaway", car=mine, keep=1)
    page = a.get("/motors.php?v=garage")[2]
    check(getaway() == mine and "Getaway car" in page, "one is picked out, and its bay says so")
    act(a, "getaway", car=theirs, keep=1)
    check(getaway() == mine and getaway(3) == 0, "somebody else's car cannot be picked out")
    a.get("/motors.php?v=garage", {"do": "getaway", "car": other, "keep": 1})
    check(getaway() == mine, "nor anything without the page's token")
    act(a, "getaway", car="x' OR 1", keep="yes")
    check(getaway() in (0, mine), "nonsense picks out nothing new", getaway())
    act(a, "getaway", car=mine, keep=1)
    show = "function w() { return json_encode(chase_wheels(2)); }\n"
    check(php(show + "echo w();") == json.dumps({"ride": "car", "car": mine, "of": 2}, separators=(",", ":")), "it is the car a chase starts in", php(show + "echo w();"))
    sql(f"UPDATE v4_motor_cars SET duel = 5 WHERE id = {mine}")
    entered = php(show + "echo w();")
    sql(f"UPDATE v4_motor_cars SET duel = 0, cond = 24 WHERE id = {mine}")
    wreck = php(show + "echo w();")
    sql(f"UPDATE v4_motor_cars SET cond = 80, userid = 3 WHERE id = {mine}")
    gone = php(show + "echo w();")
    old = php("echo json_encode(['ride' => chase_ride(2), 'car' => 0, 'of' => 0]);")
    check(entered == wreck == gone == old, "entered in a race, a wreck, or somebody else's by now: then it is whatever you would have had before", (entered, wreck, gone, old))
    sql(f"UPDATE v4_motor_cars SET userid = 2 WHERE id = {mine}")
    act(a, "getaway", car=mine, keep=0)
    check(getaway() == 0, "and it can be put back to none")


def figures():
    """the sums, without any luck in them"""
    print("\n# what a car is worth")
    out = json.loads(php("""$c = fn (string $m, int $cond): array => ['model' => $m, 'cond' => $cond, 'engine' => 'stock', 'tyres' => 'stock', 'brakes' => 'stock', 'frame' => 'stock', 'paint' => 'navy', 'trim' => 'plain', 'ceiling' => 100];
        $all = []; foreach (MCC_MOTORS_MODELS as $m => $_) foreach ([100, 80, 50, 25] as $n) $all["{$m} {$n}"] = array_values(chase_points($c($m, $n)));
        $way = ['stat' => '', 'odds' => 50, 'foot' => false, 'cost' => 0.0, 'car' => 'corner']; $me = ['level' => 20, 'money' => 100, 'agility' => 10, 'strength' => 10, 'guard' => 10];
        $at = ['heat' => 2, 'ride' => 'car', 'city' => 0, 'userid' => 2]; $w = ['points' => ['speed' => 1, 'pull' => 2, 'corner' => 5, 'stop' => -3, 'tough' => 4]];
        $o = fn (array $c, array $y): int => chase_odds($c + $at, $y + $way, $me)['chance'];
        echo json_encode(['all' => $all, 'most' => MCC_CHASE_CAR[0], 'none' => $o([], []), 'corner' => $o(['wheels' => $w], []), 'stop' => $o(['wheels' => $w], ['car' => 'stop']), 'plain' => $o(['wheels' => $w], ['car' => '']), 'foot' => $o(['ride' => '', 'wheels' => $w], [])]);"""))
    most = out["most"]
    check(all(-most <= x <= most for p in out["all"].values() for x in p), f"no car there is, in any state, is worth more than {most} points either way on a turning")
    check(all(abs(x) <= 2 for x in out["all"]["six 80"]), "an ordinary car in fair order is worth about nothing", out["all"]["six 80"])
    check(all(sum(out["all"][f"{m} 25"]) < sum(out["all"][f"{m} 100"]) for m in {k.split()[0] for k in out["all"]}), "a worn one is worse than the same one mended, whatever it is")
    check((out["corner"] - out["none"], out["stop"] - out["none"], out["plain"] - out["none"], out["foot"] - out["none"]) == (5, -3, 0, 0), "a way goes by the one figure it asks for, and by none on foot", out)
    n = php("$n = 0; foreach (chase_turns() + meet_turns() as $t) foreach ($t['ways'] as $w) if (($w['car'] ?? '') !== '' && !isset(MCC_MOTORS_STATS[$w['car']])) $n++; echo $n;")
    check(n == "0", "every way that asks something asks for a figure cars have", n)


def dents(a, many):
    """a chase in it"""
    print("\n# the chase")
    clean()
    mine = car(cond=80)
    sql(f"UPDATE v4_motor_garage SET getaway = {mine} WHERE userid = 2")
    cid = chase(0)
    plain = a.get("/chase.php")[2]
    check("class='dash'" not in plain and "nobody's in particular" in plain, "a chase in no car in particular looks as it did, and says how to have one")
    was = chances(plain)
    chase(mine, 2)
    page = a.get("/chase.php")[2]
    pts = json.loads(php(f"echo json_encode(chase_car({mine}, 2)['points']);"))
    here = php("foreach (chase_turns()['c_market']['ways'] as $w) echo $w['car'], ' ';").split()
    check("class='dash'" in page and "Vesper Roadster" in page and [b - w for b, w in zip(chances(page), was)] == [pts[k] for k in here], "in your own, the odds on the page move by just what the car is good for", (was, chances(page), pts, here))
    # not from under them
    m = num("SELECT money FROM users WHERE userid = 2")
    for do, post in (("sell", dict(car=mine, price=1)), ("strip", dict(car=mine)), ("mend", dict(car=mine)), ("fit", dict(car=mine, slot="tyres", option="soft"))):
        act(a, do, **post)
    act(a, "race", page=RACE, car=mine, plan="save", no=2, day=php("echo date('Y-m-d');"))
    check(cond(mine) == 80 and num("SELECT COUNT(*) FROM v4_motor_cars WHERE id = %d" % mine) == 1 and num("SELECT money FROM users WHERE userid = 2") == m, "while the police are behind it, it is not sold, stripped, mended, fitted or raced")
    said = php(f"echo motors_sell(2, {mine}, 1);")
    check("police behind it" in said, "and it says why", said)
    # the same turning from eight logins
    for way, asks in zip("abc", here):
        sql(f"UPDATE v4_motor_cars SET cond = 80 WHERE id = {mine}")
        cid = chase(mine, 2)
        verf = re.search(r"name='verf' value='([^']+)'", a.get("/chase.php")[2]).group(1)
        ready = [(s, re.search(r"name='verf' value='([^']+)'", s.get("/chase.php")[2]).group(1)) for s in many]
        together([lambda s=s, v=v: s.get("/chase.php", {"verf": v, "chase": cid, "step": 0, "way": way}) for s, v in ready])
        step, log, lost = sql(f"SELECT step, log, dents FROM v4_chases WHERE id = {cid}")[0]
        ok = json.loads(log)[0][2]
        want = php(f"$c = $db->row('SELECT * FROM v4_motor_cars WHERE id = {mine}'); $c['cond'] = 80; $n = MCC_CHASE_DENTS['{asks}' === 'tough' ? ({ok} ? 'ram' : 'rammed') : ({ok} ? 'won' : 'lost')]; echo $n === 0 ? 0 : max(1, $n - intdiv(max(0, motors_stats($c)['stats']['tough'] - 50), MCC_CHASE_DENT_TOUGH));")
        check(int(step) == 1 and int(lost) == 80 - cond(mine) == int(want), f"eight logins take the same turning at once ({asks}): it is one turning, and one set of dents", (step, lost, 80 - cond(mine), want, verf != ""))
    # every kind of dent, with no luck in it
    out = json.loads(php(f"""$r = []; foreach (['none' => ['', false, true, false], 'won' => ['speed', false, true, false], 'lost' => ['speed', false, false, false], 'ram' => ['tough', false, true, false], 'rammed' => ['tough', false, false, false], 'left' => ['', true, true, false], 'caught' => ['speed', false, false, true]] as $k => [$c, $f, $ok, $got]) {{
        $db->exec('UPDATE v4_motor_cars SET cond = 60 WHERE id = {mine}'); $car = $db->row('SELECT * FROM v4_motor_cars WHERE id = {mine}'); $car['tyres'] = $car['frame'] = 'stock'; $r[$k] = [chase_dent($car, ['car' => $c, 'foot' => $f], $ok, $got), 60 - (int)$db->value('SELECT cond FROM v4_motor_cars WHERE id = {mine}')]; }}
        $db->exec('UPDATE v4_motor_cars SET cond = 6 WHERE id = {mine}'); $r['last'] = [chase_dent(['cond' => 6] + $car, ['car' => 'tough', 'foot' => true], false, true), 6 - (int)$db->value('SELECT cond FROM v4_motor_cars WHERE id = {mine}')]; echo json_encode($r);"""))
    check(all(x == y for x, y in out.values()) and out["none"][0] == out["won"][0] == 0 < out["ram"][0] < out["rammed"][0] < out["caught"][0] and out["lost"][0] > 0 and out["left"][0] > 0, "what goes right costs nothing, what goes wrong a few points, and what is said is what is taken", out)
    check(out["last"][0] == 1, "and a car is never dented away to nothing", out["last"])
    # it may be gone by the next turning
    for what, change in (("sold", f"UPDATE v4_motor_cars SET userid = 3 WHERE id = {mine}"), ("entered in a race", f"UPDATE v4_motor_cars SET duel = 9 WHERE id = {mine}")):
        sql(f"UPDATE v4_motor_cars SET userid = 2, duel = 0, cond = 80 WHERE id = {mine}")
        cid = chase(mine, 2)
        sql(change)
        page = a.get("/chase.php")[2]
        a.get("/chase.php", {"verf": re.search(r"name='verf' value='([^']+)'", page).group(1), "chase": cid, "step": 0, "way": "b"})
        check(chances(page) == was and cond(mine) == 80 and num(f"SELECT step FROM v4_chases WHERE id = {cid}") == 1, f"if it has been {what} since, the chase goes on as in any old car", (chances(page), was, cond(mine)))
    # the end of one
    sql(f"UPDATE v4_motor_cars SET userid = 2, duel = 0, cond = 71 WHERE id = {mine}")
    cid = chase(mine, 2, step=5, gap=3)
    sql(f"UPDATE v4_chases SET dents = 9, state = 'scrape', result = '{{\"money\":0,\"exp\":0,\"hp\":0,\"jail\":0,\"item\":\"\"}}' WHERE id = {cid}")
    page = a.get("/chase.php")[2]
    check("lost 9 points of condition" in page and "71%" in page, "the end of it says what it cost the car")
    # who never picked one out
    clean()
    mine = car(cond=80)
    cid = chase(0, ride="van")
    page = a.get("/chase.php")[2]
    a.get("/chase.php", {"verf": re.search(r"name='verf' value='([^']+)'", page).group(1), "chase": cid, "step": 0, "way": "b"})
    check(cond(mine) == 80 and num(f"SELECT dents FROM v4_chases WHERE id = {cid}") == 0 and num(f"SELECT step FROM v4_chases WHERE id = {cid}") == 1, "with none picked out no car of yours is touched")


def jobs(a):
    """the car brought to a big job, and a hunt"""
    print("\n# after a job, and after somebody else")
    clean()
    mine, theirs = car(cond=80), car(uid=3, model="payroll", cond=90)
    sql(f"UPDATE v4_motor_garage SET getaway = {mine} WHERE userid = 2")
    s = lambda van, preps: php(f"echo json_encode(score_wheels(['prep' => {van}], ['preps' => {preps}], 2));")
    check(json.loads(s(f"['van' => ['car' => {theirs}, 'by' => 3]]", "['van']")) == {"ride": "car", "car": theirs, "of": 3}, "a big job is driven away from in the car that was brought, whoever is at the wheel")
    check(json.loads(s("['van' => ['paid' => 5]]", "['van']"))["car"] == 0, "a bought van is any old van")
    check(s(f"['van' => ['car' => {theirs}, 'by' => 3]]", "[]") == "null", "and with none ready the driver has what they usually have")
    sql(f"UPDATE v4_motor_cars SET cond = 90 WHERE id = {theirs}")
    chase(theirs, 3, turn="c_market")
    out = php("$c = chase_get(2); echo chase_choose(2, $c['id'], 0, 'b');")
    check(out == "" and cond(theirs) < 90 and cond(mine) == 80 and num("SELECT dents FROM v4_chases WHERE userid = 2") == 90 - cond(theirs), "the dents go on that car, not on the driver's own", (out, cond(theirs), cond(mine)))
    said = php(f"echo motors_sell(3, {theirs}, 1);")
    check("police behind it" in said and num(f"SELECT COUNT(*) FROM v4_motor_cars WHERE id = {theirs}") == 1, "and its owner cannot sell it while somebody else is being chased in it", said)
    import hunter as h
    h.fresh()
    sql("DELETE FROM v4_chases")
    sql("UPDATE users SET level = 20, energy = maxenergy, jail = 0, hospital = 0 WHERE userid = 2")
    sql("DELETE FROM cities")                         # a hunt needs somewhere to run to
    sql("INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES " + ", ".join(f"({i + 1}, '{n}', '', {lv})" for i, (n, lv) in enumerate(h.CITIES)))
    sql("DELETE FROM v4_hunters")
    hunt = h.take(a)
    turns = {"car": ["u_market", "u_bridge", "u_level", "u_tram", "u_hill", "u_quay"], "foot": ["u_roof", "u_crowd", "u_alley", "u_tunnel", "u_yard", "u_wash"], "brawl": ["b_table"] * 6}
    page = h.near(hunt, "run", gap=4, ride="car", car=mine, dents=0, turns=turns, turn=0, last=None)
    body = a.get(page)[2]
    asks = php("foreach (meet_turns()['u_market']['ways'] as $w) echo $w['car'] ?: '-', $w['foot'] ? 'f' : '', ' ';").split()
    check("your car's " in body, "running somebody down leans on the same car", body[-1500:])
    way = next("abcd"[i] for i, w in enumerate(asks) if w not in ("-", "-f"))
    sql(f"UPDATE v4_motor_cars SET cond = 80 WHERE id = {mine}")
    h.act(a, c=hunt["id"], do="way", step="run", way=way, n=0, token_from=page)
    met = h.hunt()["play"]["met"]
    check(met["dents"] == 80 - cond(mine) and met["turn"] == 1, "and dents it the same way", (met.get("dents"), cond(mine)))


def usual(cls):
    return json.loads(php(f"$c = weather_course(motors_courses()[2], 1); echo json_encode([date('Y-m-d'), (int)$c['rain'], array_column(motors_run($c, motors_rivals($c, {cls}), false), 'total')]);"))


def ran(uid, cls, total, day, rain, more=None):
    """a run of somebody's from earlier today"""
    model = {1: "six", 3: "vesper", 4: "payroll"}[cls]
    times = [total // 5] * 4 + [total - total // 5 * 4]
    kept = php("$c = weather_course(motors_courses()[2], 1); $e = motors_entrant('You', ['model' => '%s', 'paint' => 'navy', 'trim' => 'plain', 'cond' => 90, 'engine' => 'stock', 'tyres' => 'stock', 'brakes' => 'stock', 'frame' => 'stock'], 'save'); $r = motors_run($c, [$e]); $r[0]['times'] = %s; $r[0]['total'] = %d; echo motors_keep($c, $r, 0);" % (model, json.dumps(times), total))
    data = dict(dict(userid=uid, day=f"'{day}'", course=2, week="'" + php('echo turf_week();') + "'", place=2, points=0, paid=0, run="'" + kept.replace("\\", "\\\\").replace("'", "''") + "'", at=1, rain=rain, total=total), **{"class": cls})
    data.update(more or {})
    sql("INSERT INTO v4_motor_races (`" + "`,`".join(data) + "`) VALUES (" + ",".join(str(v) for v in data.values()) + ")")
    return num("SELECT MAX(id) FROM v4_motor_races")


def line(cls=3):
    """who would stand on the line for player 2 in this class"""
    out = php(f"$r = motors_real(2, weather_course(motors_courses()[2], 1), [{cls}])[{cls}] ?? null; echo $r === null ? 0 : $r['userid'];")
    return int(out) if out.isdigit() else out


def lines(a, b, many):
    """whose run gets on the line, and what comes of it"""
    print("\n# the start line")
    clean()
    day, rain, t = usual(3)
    check(t == usual(3)[2], "what the regulars do on an ordinary night is the same every time it is asked")
    near, slow, quick = t[0], max(t) + max(t) * 3 // 100, min(t) - min(t) * 6 // 100
    for what, who, args, more in (("nobody has run", 0, None, {}), ("a run like a regular's", 3, (3, 3, near, day, rain), {}), ("your own", 0, (2, 3, near, day, rain), {}), ("a friend's slow time", 0, (3, 3, slow, day, rain), {}),
                                  ("one far too quick", 0, (3, 3, quick, day, rain), {}), ("one in other weather", 0, (3, 3, near, day, 1 - rain), {}), ("one in another class", 0, (3, 4, near, day, rain), {}), ("one from another day", 0, (3, 3, near, "2001-02-03", rain), {}),
                                  ("one from before there were times", 0, (3, 3, near, day, rain), {"class": 0, "total": 0}), ("one that cannot be read", 0, (3, 3, near, day, rain), {"run": "'{}'"})):
        sql("DELETE FROM v4_motor_races")
        if args:
            ran(*args, more)
        got = line()
        check(got == who, f"{what}: {'on the line' if who else 'not on the line'}", got)
    sql("DELETE FROM v4_motor_races")
    ran(3, 3, near, day, rain)
    for adder, added in ((2, 3), (3, 2)):
        sql(f"INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES ({adder}, {added}, '')")
        check(line() == 0, "not when " + ("you have" if adder == 2 else "they have") + " blocked the other")
        sql("DELETE FROM blacklist")
    # the page, and the race
    mine = car(cond=90)
    page = a.get(RACE)[2]
    check("Ran it today, and waiting" in page and "player2" in page.split("class='waits'")[1].split("</ul>")[0], "they are on the page, waiting, before you enter")
    sql("UPDATE v4_motor_races SET told = 0")
    m = num("SELECT money FROM users WHERE userid = 2")
    all_act(many, "race", page=RACE, car=mine, plan="save", no=2, day=day)
    r = sql("SELECT run, total, place, paid, class, rain FROM v4_motor_races WHERE userid = 2")
    rows = json.loads(r[0][0])["rows"]
    who = [x for x in rows if len(x) > 6 and x[6] == 3]
    check(len(r) == 1 and len(rows) == 4 and len(who) == 1 and sum(who[0][1]) == near, "eight entries at once are one race: you, two regulars, and their own run, to the hundredth", (len(r), [x[0] for x in rows]))
    total, place, paid = int(r[0][1]), int(r[0][2]), int(r[0][3])
    fee, purse = (int(x) for x in php("$c = weather_course(motors_courses()[2], 1); echo MCC_MOTORS_FEE[3], ' ', MCC_MOTORS_PURSE[$c['grade']];").split())
    want = 1 + sum(sum(x[1]) < total for x in rows if x[4] != 1)
    check(place == want and paid == {1: fee * purse, 2: 2 * fee}.get(place, 0) and num("SELECT money FROM users WHERE userid = 2") == m - fee + paid, "the entry and the purse are what they always were", (place, want, paid, fee, purse))
    met, held, told = (int(x) for x in sql("SELECT met, held, told FROM v4_motor_races WHERE userid = 3")[0])
    beat = total < near
    check((met, held, told) == (1, int(not beat), int(beat)) and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%beat your time%'") == int(beat), "their run was met once, and they hear of it only if it was beaten", (met, held, told, beat))
    page = a.get(RACE)[2]
    check("Ran it earlier today" in page and "viewuser.php?u=3" in page, "the result says who that was")
    check(cond(mine) < 90, "and the car is worn by it, as ever")


def news(a, b, many):
    """hearing that you were beaten"""
    print("\n# beaten")
    clean()
    day, rain, t = usual(3)
    heard = lambda uid: num(f"SELECT COUNT(*) FROM events WHERE evUSER = {uid} AND evTEXT LIKE '%beat your time%'")
    first = ran(3, 3, 90000, day, rain)                 # the best there is, and anybody can beat it
    for uid in (1, 2, 4):
        car(uid=uid)
    go = f"motors_race(%d, '{day}', 2, (int)$db->value('SELECT id FROM v4_motor_cars WHERE userid = %d'), 'save');"
    out = together([lambda u=u: php("$r = " + go % (u, u) + " echo is_array($r) ? 'ran' : $r;") for u in (1, 2, 4)])
    check(out == ["ran"] * 3 and heard(3) == 1 and num(f"SELECT told FROM v4_motor_races WHERE id = {first}") == 1, "three beat the same time in the same moment, and its driver hears once", (out, heard(3)))
    sql("DELETE FROM v4_motor_races")
    first = ran(3, 3, 90000, day, rain)
    act(b, "hush", page=RACE, hush=1)
    check(num("SELECT hush FROM v4_motor_garage WHERE userid = 3") == 1, "a driver can ask not to be told")
    php(go % (2, 2))
    check(heard(3) == 1 and num("SELECT COUNT(*) FROM v4_motor_races WHERE userid = 2") == 1, "and is not")
    act(b, "hush", page=RACE, hush=0)
    check(num("SELECT hush FROM v4_motor_garage WHERE userid = 3") == 0, "until they ask again")
    page = a.get(RACE)[2]
    best = num("SELECT MIN(total) FROM v4_motor_races WHERE class = 3")
    shown = f"{best // 6000}:{best % 6000 / 100:05.2f}"
    check("Best times today" in page and shown in page.split("Best times today")[1], "the best time of the day is up", shown)
    sql("DELETE FROM v4_motor_races")
    sql("UPDATE v4_motor_cars SET cond = 80")
    ran(3, 3, 100, day, rain)
    php(go % (2, 2))
    check(heard(3) == 1, "a time nobody has beaten brings no news")
    page = php("event_add(2, 'x'); echo 'y';")
    check(page == "y", "and the news still works for everything else", page)


def anybody(a, b, c, many_b, many_c):
    """a challenge to whoever comes"""
    print("\n# to anybody")
    clean()
    day = usual(3)[0]
    mine, his, hers = car(uid=2), car(uid=3), car(uid=4)
    cash = lambda: num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)")
    put = dict(page=RACE, no=2, day=day, car=mine, plan="save", stake=5000)
    act(a, "challenge", name="", **put)
    check(num("SELECT COUNT(*) FROM v4_motor_duels") == 0 and cash() == 300000, "no name and no tick is no challenge")
    act(a, "challenge", name="", any=1, **put)
    d = num("SELECT MAX(id) FROM v4_motor_duels")
    check(sql("SELECT to_user, status, stake FROM v4_motor_duels") == [["0", "open", "5000"]] and cash() == 295000 and num(f"SELECT duel FROM v4_motor_cars WHERE id = {mine}") == d, "one goes up, with the stake and the car held", sql("SELECT * FROM v4_motor_duels"))
    spare = car(uid=2)
    act(a, "challenge", name="", any=1, **dict(put, car=spare))
    check(num("SELECT COUNT(*) FROM v4_motor_duels") == 1 and cash() == 295000, "one at a time")
    act(a, "accept", page=RACE + f"&duel={d}", duel=d, car=spare, plan="save")
    check(one("SELECT status FROM v4_motor_duels") == "open" and cash() == 295000, "not to be taken by whoever put it up")
    listed = lambda s: f"duel={d}'>Look at it" in s.get(RACE)[2]
    check(listed(b) and not listed(a), "everybody else sees it up")
    no = lambda uid, cid: php(f"$r = motors_accept({uid}, {d}, {cid}, 'save'); echo is_array($r) ? 'ran' : $r;")
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('same', 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()), ('same', 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
    check("same device" in no(3, his), "nor by somebody on the same device")
    sql("DELETE FROM v4_marks")
    sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (2, 3, '')")
    check("Not with them" in no(3, his) and not listed(b), "nor by somebody they have blocked, who does not see it either")
    sql("DELETE FROM blacklist")
    sql("UPDATE users SET level = 1 WHERE userid = 3")
    sql("UPDATE v4_motor_duels SET stake = 60000")
    check("your limit" in no(3, his), "nor for more than their level may race for", no(3, his))
    sql("UPDATE users SET level = 20 WHERE userid = 3")
    sql("UPDATE v4_motor_duels SET stake = 5000")
    check("no such" in php(f"echo motors_decline(3, {d});") and one("SELECT status FROM v4_motor_duels") == "open", "and nobody else can call it off")
    # sixteen logins of two players take it at once
    ready = [(s, dict(do="accept", duel=d, car=cid, plan="save", verf=token(s))) for ss, cid in ((many_b, his), (many_c, hers)) for s in ss]
    together([lambda s=s, p=p: s.get(RACE + f"&duel={d}", p) for s, p in ready])
    to, status, winner = sql("SELECT to_user, status, winner FROM v4_motor_duels")[0]
    left = 300000 - (0 if winner == "0" else 500)       # the man who holds the stakes keeps a twentieth
    check(status == "done" and to in ("3", "4") and winner in ("0", "2", to) and cash() == left and num(f"SELECT duel FROM v4_motor_cars WHERE id = {mine}") == 0, "two players take it at once from sixteen logins: one of them races, once, and the money adds up", (to, status, winner, cash()))
    sat = 4 if to == "3" else 3
    check(num(f"SELECT money FROM users WHERE userid = {sat}") == 100000 and num(f"SELECT races FROM v4_motor_garage WHERE userid = {sat}") == 0, "and the other one has lost nothing")
    # nobody comes
    was = cash()
    sql(f"UPDATE v4_motor_cars SET cond = 80 WHERE id = {mine}")
    act(a, "challenge", name="", any=1, **put)
    sql("UPDATE v4_motor_duels SET expires = 5 WHERE status = 'open'")
    together([lambda s=s: s.get("/motors.php?v=race") for s in many_b])
    check(cash() == was and num("SELECT COUNT(*) FROM v4_motor_duels WHERE status = 'expired'") == 1 and num(f"SELECT duel FROM v4_motor_cars WHERE id = {mine}") == 0, "if nobody comes, the stake and the car are given back, once")
    act(a, "challenge", name="", any=1, **put)
    d = num("SELECT MAX(id) FROM v4_motor_duels")
    all_act([a], "decline", page=RACE, duel=d)
    check(cash() == was and one(f"SELECT status FROM v4_motor_duels WHERE id = {d}") == "cancelled", "and it can be called off by whoever put it up")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8871))) as srv:
        a = Session(srv.base)
        a.login("player1", "playerpass1")
        a.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE userstats SET strength = 200, agility = 200, guard = 200 WHERE userid IN (1, 2, 3, 4)")

        def logins(n, who):
            out = []
            for _ in range(n):
                s = Session(srv.base)
                s.login(f"player{who}", f"playerpass{who}")
                out.append(s)
            return out
        many, many_b, many_c = logins(8, 1), logins(8, 2), logins(8, 3)
        b, c = many_b[0], many_c[0]
        choice(a, many)
        figures()
        dents(a, many)
        lines(a, b, many)
        news(a, b, many)
        anybody(a, b, c, many_b, many_c)
        jobs(a)
        clean()
    log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
    errs = [x for x in log.splitlines() if "PHP " in x and "Development Server" not in x]
    check(not errs, "no PHP error or warning in all of that", errs[:3])
    print("\nThe wheels hold." if not failed else f"\n{failed} check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
