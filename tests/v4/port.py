#!/usr/bin/env python3
"""The Port, through its real pages: the timetable, finding out, shares, jobs in the dark, sending, tips, boats, and
above all that nothing on a ship can be had twice, however many people reach for it at once.

    python3 tests/v4/port.py        (needs a fresh game from tools/dev/setup.php)
"""
import json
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
NAMES = {2: "player1", 3: "player2", 4: "player3"}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    r = one(q)
    return int(float(r)) if r not in (None, "", "NULL") else 0


def together(jobs):
    """run every job at the same moment and return what each gave back"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """run a few lines inside the game, as player 2, and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def token(page):
    m = re.search(r"<form action='port\.php.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def fit():
    """everybody well, rich, at the harbour and with a clean day; the lamps lit, and fog on the water"""
    sql(f"UPDATE users SET level = 20, exp = 0, money = 1000000, energy = 500, maxenergy = 500, brave = 100, maxbrave = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, location = {HOME} WHERE userid IN (2, 3, 4)")
    sql("DELETE FROM v4_port_me")
    sql("DELETE FROM v4_port_jobs")
    sql("DELETE FROM v4_heat")
    sql("DELETE FROM v4_port_wary")


def post(s, data, page="/port.php"):
    """one form, with a token fetched for it"""
    return s.get(page, dict(data, verf=token(s.get(page)[2])))[2]


def race(people, data, each=1, page="/port.php"):
    """the same form sent by several logins at the same moment, each with a good token of its own"""
    ready = [(s, token(s.get(page)[2])) for s in people for _ in range(each)]
    return together([lambda s=s, t=t: s.get(page, dict(data, verf=t))[2] for s, t in ready])


def boxed():
    """a ship alongside for the next five hours with her six containers untouched: [call, [box ids]]"""
    call = num("SELECT id FROM v4_port_calls WHERE state = 'due' ORDER BY eta DESC LIMIT 1")
    sql(f"UPDATE v4_port_calls SET city = {HOME}, next_city = {AWAY}, state = 'in', eta = UNIX_TIMESTAMP() - 600, leaves = UNIX_TIMESTAMP() + 18000, lands = UNIX_TIMESTAMP() + 60000, opens = 0, tipster = 0, deck = 3, room = 120 WHERE id = {call}")
    boxes = [int(r[0]) for r in sql(f"SELECT id FROM v4_port_boxes WHERE call_id = {call} ORDER BY slot")]
    sql(f"UPDATE v4_port_boxes SET loads = 12, shares = 12, state = 'aboard' WHERE call_id = {call}")
    for t in ("shares", "known"):
        sql(f"DELETE FROM v4_port_{t} WHERE box IN ({','.join(map(str, boxes))})")
    return call, boxes


def land(call):
    """the ship is at sea, and this is the moment she lands"""
    sql(f"UPDATE v4_port_calls SET state = 'gone', leaves = UNIX_TIMESTAMP() - 100, lands = UNIX_TIMESTAMP() - 5 WHERE id = {call}")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_port_due'")


BOOK = r"""
$bad = []; $sets = [];
foreach (port_scenes() as $id => $s) {
    $free = 0;
    foreach ((array)($s['by'] ?? ['']) as $by) { $sets[$s['set'] . '.' . $by] = ($sets[$s['set'] . '.' . $by] ?? 0) + 1; }
    foreach ($s['ways'] as $k => $w) {
        $free += port_tags($w['ask'] ?? '') === [] ? 1 : 0;
        if ($w['win'] === '' || $w['lose'] === '' || !preg_match('/^\d \d$/', $w['f2']) || !in_array($w['stat'], ['agility', 'strength', 'guard', 'labour', 'IQ'], true)) { $bad[] = "$id $k"; }
    }
    if (count($s['ways']) !== 3 || $free < 2 || $s['text'] === '' || preg_match('/[^\x20-\x7e]/', $s['title'] . $s['text'])) { $bad[] = $id; }
}
foreach (['in.fence', 'in.gate', 'in.water', 'watch.', 'lock.', 'out.foot', 'out.car', 'out.boat', 'slip.', 'lane.shore', 'lane.traffic', 'lane.open', 'patrol.', 'land.', 'down.', 'up.'] as $k) {
    if (($sets[$k] ?? 0) < 2) { $bad[] = "few $k"; }
}
echo count(port_scenes()), ' ', implode(', ', $bad) ?: 'fine';
"""

TIMES = r"""
$now = time(); $bad = [];
foreach (array_keys(port_cities()) as $city) {
    $a = port_board($city, 72, $now); $b = port_board($city, 72, $now + 1800);
    $was = array_column($a, 'eta', 'ship'); $is = array_column(array_reverse($b), 'eta', 'ship');
    foreach ($a as $c) {
        if ($c['leaves'] <= $c['eta']) { $bad[] = "$city {$c['ship']}"; }
        $again = array_filter($b, fn ($d) => $d['ship'] === $c['ship'] && $d['cycle'] === $c['cycle'] && $d['eta'] === $c['eta']);
        if ($c['leaves'] > $now + 1800 && !$again) { $bad[] = "moved $city {$c['ship']}"; }
    }
    if (count($a) < 3) { $bad[] = "quiet $city"; }
}
echo implode(', ', $bad) ?: 'fine';
"""


def paper(s, more):
    call, boxes = boxed()
    these = "(" + ",".join(map(str, boxes)) + ")"
    fit()
    page = f"/port.php?ship={call}"
    body = s.get(page)[2]
    check(body.count("class='cargo") == 6 and "Walk along her" in body, "a ship alongside shows her six containers")
    true = [r[0] for r in sql(f"SELECT what FROM v4_port_boxes WHERE call_id = {call}")]
    hidden = php(f"foreach (port_call({call}, 2)['boxes'] as $b) {{ if ($b['kind'] !== 'goods') {{ echo port_thing($b['what'])[0], \"\\n\"; }} }}").splitlines()
    check(len(true) == 6 and not any(h and re.search(re.escape(h), body, re.I) for h in hidden), "and the page never lets slip what is really in them", hidden)
    body = s.get(page, {"do": "walk", "call": call})[2]
    check(num("SELECT energy FROM users WHERE userid = 2") == 500 and num("SELECT COUNT(*) FROM v4_port_known WHERE userid = 2 AND box IN " + these) == 0, "a form without its token does nothing")
    race(more[2], {"do": "walk", "call": call}, page=page)
    check(num("SELECT energy FROM users WHERE userid = 2") == 480 and num("SELECT COUNT(*) FROM v4_port_known WHERE userid = 2 AND bits & 1 AND box IN " + these) == 4, "one walk from three logins at once costs one walk, and shows the four on deck", one("SELECT energy FROM users WHERE userid = 2"))
    before = num("SELECT money FROM users WHERE userid = 2")
    post(s, {"do": "clerk", "call": call, "box": boxes[0]}, page)
    post(s, {"do": "clerk", "call": call, "box": boxes[0]}, page)
    paid = before - num("SELECT money FROM users WHERE userid = 2")
    price = int(php(f"echo port_clerk_price(20, (int)$db->value('SELECT ship FROM v4_port_calls WHERE id = {call}'));"))
    check(paid == price > 0, "the clerk is paid once for one answer", (paid, price))
    post(s, {"do": "diver", "call": call}, page)
    check(num("SELECT COUNT(*) FROM v4_port_known WHERE userid = 2 AND bits & 4 AND box IN " + these) == 2, "the diver knows what is in both below deck")
    r = post(s, {"do": "friend", "call": call, "box": boxes[1]}, page)
    check(num("SELECT COUNT(*) FROM v4_port_known WHERE userid = 2 AND bits & 8 AND box IN " + these) == 0, "nobody in customs talks to a stranger", r[-300:])
    sql("UPDATE v4_port_me SET customs = 4 WHERE userid = 2")
    post(s, {"do": "friend", "call": call, "box": boxes[1]}, page)
    check(num("SELECT COUNT(*) FROM v4_port_known WHERE userid = 2 AND bits & 8 AND box IN " + these) >= 1 and num("SELECT customs FROM v4_port_me WHERE userid = 2") == 2, "a friend there does, and it uses up the friendship")


def shares(s, more):
    call, boxes = boxed()
    fit()
    page = f"/port.php?ship={call}"
    # three players, three logins each, and two shares left between them
    sql(f"UPDATE v4_port_boxes SET shares = 2 WHERE id = {boxes[0]}")
    before = num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)")
    race(more[2] + more[3] + more[4], {"do": "buy", "call": call, "box": boxes[0], "n": 1}, page=page)
    sold, cost = num(f"SELECT SUM(n) FROM v4_port_shares WHERE box = {boxes[0]}"), num(f"SELECT SUM(cost) FROM v4_port_shares WHERE box = {boxes[0]}")
    check(sold == 2 and num(f"SELECT shares FROM v4_port_boxes WHERE id = {boxes[0]}") == 0, "nine requests at once for the last two shares: two are sold", sold)
    check(before - num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)") == cost > 0, "and only those two are paid for", cost)
    fit()
    race(more[2] + more[3] + more[4], {"do": "buy", "call": call, "box": boxes[1], "n": 4}, page=page)
    check(num(f"SELECT SUM(n) FROM v4_port_shares WHERE box = {boxes[1]}") + num(f"SELECT shares FROM v4_port_boxes WHERE id = {boxes[1]}") == 12
          and num(f"SELECT MAX(n) FROM v4_port_shares WHERE box = {boxes[1]}") == 4, "nobody gets more than four of one container, however many windows they have open")
    fit()
    for n in (0, 5, 99, "x", ""):
        post(s, {"do": "buy", "call": call, "box": boxes[2], "n": n}, page)
    other = num(f"SELECT id FROM v4_port_boxes WHERE call_id <> {call} LIMIT 1")
    post(s, {"do": "buy", "call": call, "box": other, "n": 1}, page)
    check(num(f"SELECT COUNT(*) FROM v4_port_shares WHERE box IN ({boxes[2]}, {other})") == 0 and num("SELECT money FROM users WHERE userid = 2") == 1000000, "nought, nonsense, too many, and a container off another ship are all refused")
    sql(f"UPDATE users SET location = {AWAY} WHERE userid = 2")
    post(s, {"do": "buy", "call": call, "box": boxes[2], "n": 1}, page)
    check(num(f"SELECT COUNT(*) FROM v4_port_shares WHERE box = {boxes[2]}") == 0, "and so is somebody in another city")
    # she lands: everybody is paid once
    fit()
    good = num(f"SELECT id FROM v4_port_boxes WHERE call_id = {call} AND id NOT IN ({boxes[0]}, {boxes[1]}) LIMIT 1")
    sql(f"UPDATE v4_port_boxes SET kind = 'goods', what = paper WHERE id = {good}")
    post(s, {"do": "buy", "call": call, "box": good, "n": 2}, page)
    sql("UPDATE users SET money = 0 WHERE userid IN (2, 3, 4)")
    land(call)
    together([lambda x=x: x.get("/port.php") for x in more[2] + more[3] + more[4]])
    s.get("/port.php")
    due = num(f"SELECT SUM(pays) FROM v4_port_shares s JOIN v4_port_boxes b ON b.id = s.box WHERE b.call_id = {call}")
    got = num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)")
    check(got == due > 0 and num("SELECT COUNT(*) FROM v4_port_shares WHERE state <> 'paid'") == 0, "nine people watching her land: every share is paid once", (got, due))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%landed at%'") >= 1, "and the holders hear of it")
    # insured against the sea only when it was taken up in full
    r = php("$b = ['id' => 1, 'slot' => 1, 'kind' => 'goods', 'what' => 'spice', 'paper' => 'spice', 'state' => 'lost', 'loads' => 0, 'shares' => 0]; echo port_share_pays($b, %d, date('Y-m-d')) > 0 ? 1 : 0, port_share_pays(['shares' => 1] + $b, %d, date('Y-m-d'));" % (AWAY, AWAY))
    check(r == "10", "a container lost at sea pays only if it was taken up in full", r)


def play(s, best=True):
    """go through the job in hand by the page alone, taking the likeliest way each time"""
    for _ in range(25):
        body = s.get("/port.php")[2]
        ways = []
        for f in re.findall(r"<form\b.*?</form>", body, re.S):
            m = re.search(r"id='way-(\w+)'>", f)
            if m:
                ways.append((m.group(1), re.search(r"<em>(\d*)", f).group(1)))
        if not ways:
            return
        step = re.search(r"name='step' value='(\d+)'", body).group(1)
        serial = re.search(r"name='serial' value='(\d+)'", body).group(1)
        keys = {k: int(p or 0) for k, p in ways}
        key = "go" if "go" in keys else max(keys, key=keys.get)
        s.get("/port.php", {"do": "choose", "serial": serial, "step": step, "key": key, "verf": token(body)})


def jobs(s, more):
    call, boxes = boxed()
    fit()
    box, dock = boxes[0], f"/port.php?ship={call}&part=aboard"
    race(more[2], {"do": "lift", "box": box, "by": "fence"}, page=dock)
    check(num("SELECT COUNT(*) FROM v4_port_jobs WHERE userid = 2 AND state = 'on'") == 1 and num("SELECT jobs FROM v4_port_me WHERE userid = 2") == 1, "three tries at once to go aboard: one job is begun")
    spent = 100 - num("SELECT brave FROM users WHERE userid = 2")
    check(0 < spent <= 30, "and paid for once", spent)
    body = s.get("/port.php")[2]
    check("Getting in" in body and body.count("class='way'") == 3 and "The harbour board" not in body, "a job in hand is all there is to see")
    serial = num("SELECT serial FROM v4_port_jobs WHERE userid = 2")
    sql("UPDATE v4_port_jobs SET edge = 0 WHERE userid = 2")
    race(more[2], {"do": "choose", "serial": serial, "step": 0, "key": "a"})
    check(len(json.loads(one("SELECT log FROM v4_port_jobs WHERE userid = 2"))) == 1, "a choice sent three times at once is made once", one("SELECT log FROM v4_port_jobs WHERE userid = 2"))
    post(s, {"do": "choose", "serial": serial, "step": 1, "key": "zz"})
    post(s, {"do": "choose", "serial": serial, "step": 1, "key": "go"})
    post(s, {"do": "choose", "serial": serial + 5, "step": 1, "key": "a"})
    check(len(json.loads(one("SELECT log FROM v4_port_jobs WHERE userid = 2"))) == 1, "a choice that is not offered is not made")
    post(s, {"do": "choose", "serial": serial, "step": 1, "key": "leave"})
    check(one("SELECT state FROM v4_port_jobs WHERE userid = 2") == "left" and num(f"SELECT loads FROM v4_port_boxes WHERE id = {box}") == 12 and num("SELECT COUNT(*) FROM v4_port_shed WHERE userid = 2") == 0, "walking away leaves with nothing, and nothing is gone")

    # three players with their hands in the same container, and three loads left in it
    fit()
    sql(f"UPDATE v4_port_boxes SET loads = 3 WHERE id = {box}")
    people = [x for w in (2, 3, 4) for x in more[w]]
    for w in (2, 3, 4):
        post(more[w][0], {"do": "lift", "box": box, "by": "fence"}, dock)
    scenes = one("SELECT scenes FROM v4_port_jobs WHERE userid = 2")
    inside = scenes and json.loads(scenes).index("*")
    sql(f"UPDATE v4_port_jobs SET step = {inside}, edge = 60, noise = 0, room = 4, log = '[]' WHERE userid IN (2, 3, 4)")
    for r in range(4):
        ready = [(x, token(x.get("/port.php")[2]), w) for w in (2, 3, 4) for x in more[w]]
        at = {w: (num(f"SELECT serial FROM v4_port_jobs WHERE userid = {w}"), len(json.loads(one(f"SELECT log FROM v4_port_jobs WHERE userid = {w}")))) for w in (2, 3, 4)}
        together([lambda x=x, t=t, w=w: x.get("/port.php", {"do": "choose", "serial": at[w][0], "step": at[w][1], "key": "1", "verf": t}) for x, t, w in ready])
    held = num("SELECT SUM(loads) FROM v4_port_jobs WHERE userid IN (2, 3, 4) AND state = 'on'")
    left = num(f"SELECT loads FROM v4_port_boxes WHERE id = {box}")
    check(left == 0 and held <= 3, "three crews reaching into a container with three loads in it, nine windows, four times: three loads come out", (held, left))
    check(held == 3 or num("SELECT COUNT(*) FROM v4_port_jobs WHERE state = 'caught'") > 0, "and none of them is lost on the way", (held, left))

    # to the end, by the page
    away = caught = lifts = 0
    while lifts < 4 or (away < 1 and lifts < 30):                                        # now and then the first four are all caught
        lifts += 1
        fit()
        sql(f"UPDATE v4_port_boxes SET loads = 12, kind = 'contra', what = 'silver', crew = 1 WHERE id = {box}")
        sql("DELETE FROM v4_port_shed")
        post(s, {"do": "lift", "box": box, "by": "gate"}, dock)
        play(s)
        state = one("SELECT state FROM v4_port_jobs WHERE userid = 2")
        shed = num("SELECT SUM(loads) FROM v4_port_shed WHERE userid = 2")
        gone = 12 - num(f"SELECT loads FROM v4_port_boxes WHERE id = {box}")
        away += state == "away"
        caught += state == "caught"
        ok = (state == "away" and 0 < shed <= gone) or (state == "caught" and shed == 0 and num("SELECT jail FROM users WHERE userid = 2") > 0) or (state == "left" and shed == 0)
        if not ok:
            check(False, "a lift ends as it says", (state, shed, gone))
    check(away >= 1, f"{lifts} lifts by the page alone: {away} away, {caught} caught, and the shed agrees with every one")
    check(num("SELECT score FROM v4_port_grudges WHERE userid = 2 AND crew = 1") < 0, "and the crew whose silver it was has noticed")

    # daylight, and a fourth job
    fit()
    sql("INSERT INTO v4_port_me (userid, habits, day, jobs) VALUES (2, '', CURDATE(), 3) ON DUPLICATE KEY UPDATE jobs = 3, day = CURDATE()")
    post(s, {"do": "lift", "box": box, "by": "fence"}, dock)
    check(num("SELECT COUNT(*) FROM v4_port_jobs WHERE userid = 2 AND state = 'on'") == 0, "three jobs is a day")
    # nobody came back to it
    fit()
    post(s, {"do": "lift", "box": box, "by": "fence"}, dock)
    sql("UPDATE v4_port_jobs SET touched = 100 WHERE userid = 2")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_port_due'")
    s.get("/index.php")
    check(one("SELECT state FROM v4_port_jobs WHERE userid = 2") == "left", "a job left standing is over in twenty minutes")


def boats(s, more):
    fit()
    sql("DELETE FROM v4_port_boats")
    sql("DELETE FROM v4_port_shed")
    page = "/port.php?at=yours"
    post(s, {"do": "boat", "type": "launch", "name": "<script>x</script>"}, page)
    post(s, {"do": "boat", "type": "yacht", "name": "Grand"}, page)
    check(num("SELECT COUNT(*) FROM v4_port_boats") == 0 and num("SELECT money FROM users WHERE userid = 2") == 1000000, "no boat with tags in her name, and none that is not for sale")
    race(more[2], {"do": "boat", "type": "launch", "name": "Second Thoughts"}, page=page)
    price = 1000000 - num("SELECT money FROM users WHERE userid = 2")
    check(num("SELECT COUNT(*) FROM v4_port_boats WHERE userid = 2") == 1 and price == int(php("echo MCC_PORT_BOATS['launch'][1];")), "three orders at once buy one launch", price)
    sql("UPDATE v4_port_boats SET hull = 40")
    race(more[2], {"do": "mend"}, page=page)
    check(num("SELECT hull FROM v4_port_boats") == 100, "she can be mended")
    body = s.get(page)[2]
    check("Second Thoughts" in body, "and has her name on her")

    # a run: what lands is what was aboard, once
    won = 0
    for i in range(3):
        fit()
        sql("UPDATE v4_port_boats SET hull = 100")
        sql("DELETE FROM v4_port_shed")
        sql(f"INSERT INTO v4_port_shed (userid, city, what, loads, worth) VALUES (2, {HOME}, 'rum', 6, 6000)")
        race(more[2], {"do": "run", "to": AWAY, "by": "traffic", "n": 4}, page="/port.php?at=run")
        if i == 0:
            check(num("SELECT SUM(loads) FROM v4_port_shed WHERE userid = 2") == 2 and num("SELECT loads FROM v4_port_jobs WHERE userid = 2") == 4, "three casts off at once load her once, and leave the rest in the shed")
        play(s)
        state, money = one("SELECT state FROM v4_port_jobs WHERE userid = 2"), num("SELECT money FROM users WHERE userid = 2") - 1000000
        won += state == "away"
        if not ((state == "away" and money <= 4000) or (state == "caught" and money <= 0)):
            check(False, "a run ends as it says", (state, money))
    check(won >= 1, f"three runs: {won} landed, and none was paid for more than was aboard")
    fit()
    sql("DELETE FROM v4_port_shed")
    for d in ({"to": AWAY, "n": 1}, {"to": HOME, "n": 1}, {"to": 9999, "n": 1}, {"to": AWAY, "n": 0}):
        post(s, dict(d, do="run", by="traffic"), "/port.php?at=run")
    check(num("SELECT COUNT(*) FROM v4_port_jobs WHERE state = 'on'") == 0, "nothing to carry, nowhere to go and nothing at all are all refused")

    # selling from the shed
    sql(f"INSERT INTO v4_port_shed (userid, city, what, loads, worth) VALUES (2, {HOME}, 'rum', 3, 3000)")
    race(more[2], {"do": "fence", "what": "rum", "n": 3}, page=page)
    got = num("SELECT money FROM users WHERE userid = 2") - 1000000
    check(got == 1650 and num("SELECT COUNT(*) FROM v4_port_shed WHERE userid = 2 AND loads > 0") == 0, "three loads offered to the fence three times at once are sold once, at 55 in the hundred", got)

    # the bottom of the harbour
    fit()
    sql(f"INSERT INTO v4_port_wrecks (box, city, ship, what, loads, until) VALUES (4000000001, {HOME}, 1, 'silk', 2, UNIX_TIMESTAMP() + 9000)")
    w = num("SELECT id FROM v4_port_wrecks WHERE box = 4000000001")
    check("is on the bottom" in s.get("/port.php")[2], "a container on the bottom is on the page")
    for p in (2, 3):
        post(more[p][0], {"do": "dive", "box": w})
    sql("UPDATE v4_port_jobs SET step = 1, edge = 60, noise = 0, log = '[]'")
    for _ in range(4):
        ready = [(x, token(x.get("/port.php")[2]), p) for p in (2, 3) for x in more[p]]
        at = {p: (num(f"SELECT serial FROM v4_port_jobs WHERE userid = {p}"), len(json.loads(one(f"SELECT log FROM v4_port_jobs WHERE userid = {p}")))) for p in (2, 3)}
        together([lambda x=x, t=t, p=p: x.get("/port.php", {"do": "choose", "serial": at[p][0], "step": at[p][1], "key": "1", "verf": t}) for x, t, p in ready])
    check(num("SELECT SUM(loads) FROM v4_port_jobs WHERE kind = 'dive'") + num(f"SELECT loads FROM v4_port_wrecks WHERE id = {w}") == 2, "two divers and two loads: two come up")
    sql("DELETE FROM v4_port_wrecks WHERE box = 4000000001")


def sending(s, more):
    sql("DELETE FROM v4_port_sent")
    call, boxes = boxed()
    fit()
    page = f"/port.php?ship={call}&part=send"
    # one place left on deck and three cars wanting it
    sql(f"UPDATE v4_port_calls SET deck = 1 WHERE id = {call}")
    sql("DELETE FROM v4_motor_cars")
    model = php("echo array_key_first(MCC_MOTORS_MODELS);")
    cars = {}
    for w in (2, 3, 4):
        sql(f"INSERT INTO v4_motor_cars (userid, model, paint, cond, hot_until, taken) VALUES ({w}, '{model}', 'black', 90, UNIX_TIMESTAMP() + 90000, UNIX_TIMESTAMP())")
        cars[w] = num(f"SELECT id FROM v4_motor_cars WHERE userid = {w}")
    ready = [(x, token(x.get(page)[2]), w) for w in (2, 3, 4) for x in more[w]]
    together([lambda x=x, t=t, w=w: x.get(page, {"do": "car", "call": call, "car": cars[w], "verf": t}) for x, t, w in ready])
    check(num("SELECT COUNT(*) FROM v4_port_sent WHERE kind = 'car'") == 1 and num("SELECT COUNT(*) FROM v4_motor_cars") == 2 and num(f"SELECT deck FROM v4_port_calls WHERE id = {call}") == 0, "three cars, one place on deck, nine requests: one goes aboard and two stay in their lock-ups")
    sql(f"UPDATE v4_port_calls SET deck = 3 WHERE id = {call}")
    mine = num("SELECT id FROM v4_motor_cars LIMIT 1")
    owner = num(f"SELECT userid FROM v4_motor_cars WHERE id = {mine}")
    post(more[2 if owner != 2 else 3][0], {"do": "car", "call": call, "car": mine}, page)
    check(num(f"SELECT COUNT(*) FROM v4_motor_cars WHERE id = {mine}") == 1, "somebody else's car stays where it is")
    # goods and a load from the shed
    good = php("foreach (trade_origins() as $g => $c) { if ($c !== %d) { echo $g; break; } }" % AWAY)
    sql(f"INSERT INTO v3_trade_cargo (userid, good, qty, paid) VALUES (2, '{good}', 10, 1000) ON DUPLICATE KEY UPDATE qty = 10, paid = 1000")
    sql(f"INSERT INTO v4_port_shed (userid, city, what, loads, worth) VALUES (2, {HOME}, 'pelts', 5, 5000) ON DUPLICATE KEY UPDATE loads = 5, worth = 5000")
    race(more[2], {"do": "goods", "call": call, "what": good, "n": 10}, page=page)
    race(more[2], {"do": "lot", "call": call, "what": "pelts", "n": 5}, page=page)
    check(num("SELECT SUM(qty) FROM v4_port_sent WHERE userid = 2 AND kind = 'goods'") == 10 and num(f"SELECT COALESCE(SUM(qty), 0) FROM v3_trade_cargo WHERE userid = 2 AND good = '{good}'") == 0, "ten crates sent by three windows at once are ten crates")
    check(num("SELECT SUM(qty) FROM v4_port_sent WHERE userid = 2 AND kind = 'lot' AND what = 'pelts'") == 5, "and five loads from the shed are five")
    # somebody has a word with customs, and she lands
    post(more[3][0], {"do": "tip", "call": call, "box": 0}, page)
    check(num(f"SELECT tipster FROM v4_port_calls WHERE id = {call}") == 3, "customs can be told to meet her")
    sql("UPDATE users SET money = 0 WHERE userid IN (2, 3, 4)")
    land(call)
    together([lambda x=x: x.get("/port.php") for x in more[2] + more[3] + more[4]])
    s.get("/port.php")
    due = num("SELECT SUM(pays) FROM v4_port_sent WHERE what <> 'word'")
    word = num("SELECT COUNT(*) FROM v4_port_sent WHERE what = 'word' AND fate = 'sold'") * int(php("echo port_price(20, MCC_PORT_TIP_PAYS);"))
    got = num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)")
    check(got == due + word and num("SELECT COUNT(*) FROM v4_port_sent WHERE state <> 'paid'") == 0, "she lands in front of nine people, and everything aboard is settled once", (got, due, word))
    check(num("SELECT COUNT(*) FROM v4_port_sent WHERE kind = 'goods' AND fate <> 'sold'") == 0, "honest goods always arrive")
    r = php("$bad = []; foreach (MCC_TRADE_GOODS as $g => $row) { $risk = port_sent_risk(['kind' => 'goods', 'what' => $g]); if (($risk > 0) !== ($row[4] === 'hot') || isset(MCC_PORT_CONTRA[$g]) || isset(MCC_PORT_ODD[$g])) { $bad[] = $g; } }"
            " $g = array_key_first(trade_homes()); $n = trade_homes()[$g]; echo port_goods_price($g, $n) === null ? implode(' ', $bad) ?: 'fine' : 'home';")
    check(r == "fine", "contraband from the trading post is contraband at sea, nothing has two names, and nothing is sold where it is made", r)

    # tips on a container
    call, boxes = boxed()
    fit()
    page = f"/port.php?ship={call}"
    sql(f"UPDATE v4_port_boxes SET kind = 'contra', what = 'rifles', crew = 2 WHERE id = {boxes[0]}")
    sql(f"UPDATE v4_port_boxes SET kind = 'goods', what = paper WHERE id = {boxes[1]}")
    race(more[2] + more[3] + more[4], {"do": "tip", "call": call, "box": boxes[0]}, page=page)
    paid = num("SELECT SUM(money) FROM users WHERE userid IN (2, 3, 4)") - 3000000
    check(paid == int(php("echo port_price(20, MCC_PORT_TIP_PAYS);")) and one(f"SELECT state FROM v4_port_boxes WHERE id = {boxes[0]}") == "seized", "nine words about the same rifles are paid for once", paid)
    before = num("SELECT money FROM users WHERE userid = 3")
    post(more[3][0], {"do": "tip", "call": call, "box": boxes[1]}, page)
    check(num("SELECT money FROM users WHERE userid = 3") < before, "and a wrong one is fined")


def world(s, more):
    fit()
    # a pilot
    sql("INSERT INTO v4_port_boats (userid, type, name, bought) VALUES (2, 'tug', 'Ox', 0), (3, 'tug', 'Bull', 0) ON DUPLICATE KEY UPDATE type = 'tug', hull = 100")
    call = num("SELECT id FROM v4_port_calls WHERE state = 'due' ORDER BY eta LIMIT 1")
    sql(f"UPDATE v4_port_calls SET city = {HOME}, eta = UNIX_TIMESTAMP() + 1800, pilot = 0 WHERE id = {call}")
    race(more[2] + more[3], {"do": "pilot", "call": call}, page="/port.php?at=yours")
    who = num(f"SELECT pilot FROM v4_port_calls WHERE id = {call}")
    check(who in (2, 3) and num("SELECT SUM(pilots) FROM v4_port_me") == 1, "two tugs, one ship: one of them has the rope", who)
    sql("UPDATE users SET money = 0 WHERE userid IN (2, 3)")
    sql(f"UPDATE v4_port_calls SET eta = UNIX_TIMESTAMP() - 5, leaves = UNIX_TIMESTAMP() + 9000 WHERE id = {call}")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_port_due'")
    together([lambda x=x: x.get("/port.php") for x in more[2] + more[3]])
    paid, plain, storm = num("SELECT SUM(money) FROM users WHERE userid IN (2, 3)"), int(php("echo port_price(20, MCC_PORT_PILOT[0]);")), int(php("echo port_price(20, MCC_PORT_PILOT[0] * 1.6);"))
    rough = php(f"$c = $db->row('SELECT city, eta FROM v4_port_calls WHERE id = {call}'); echo port_sea((int)$c['city'], (int)$c['eta'])['key'];") == "storm"
    check(paid == (storm if rough else plain), "and is paid once, when she is tied up, and more if it was through a storm", (paid, plain, storm, rough))
    # days later: a crew comes round
    fit()
    sql("DELETE FROM v4_port_grudges")
    sql("DELETE FROM v4_port_shed")
    sql("INSERT INTO v4_port_grudges (userid, crew, score, due) VALUES (2, 1, -4, 100)")
    n = num("SELECT COUNT(*) FROM events WHERE evUSER = 2")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_port_due'")
    together([lambda x=x: x.get("/index.php") for x in more[2] + more[3]])
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2") == n + 1 and num("SELECT score FROM v4_port_grudges WHERE userid = 2") == -1, "a crew with a grudge comes round once, whatever page anybody is on")
    post(s, {"do": "peace", "n": 1}, "/port.php?at=yours")
    check(num("SELECT COALESCE(MAX(score), 0) FROM v4_port_grudges WHERE userid = 2 AND crew = 1") >= 0 and num("SELECT money FROM users WHERE userid = 2") < 1000000, "and can be bought a drink")
    # a week with nobody about
    r = php("$t = time(); for ($i = 1; $i <= 7 * 24; $i++) { $set['engine_port_due'] = 1; $db->run(\"UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_port_due'\"); port_tick($t + $i * 3600); }"
            " echo (int)$db->value('SELECT COUNT(*) FROM v4_port_boxes WHERE loads > 12 OR shares > 12'), ' ', (int)$db->value(\"SELECT COUNT(*) FROM v4_port_calls WHERE state = 'in' AND leaves <= ?\", [$t + 7 * 86400]), ' ', count($db->all(\"SELECT 1 FROM v4_port_calls WHERE state = 'due'\")) > 8 ? 'more to come' : 'dry', ' ', (int)$db->value('SELECT COUNT(*) FROM v4_port_calls') < 200 ? 'tidy' : 'untidy', ' ', (int)$db->value('SELECT COUNT(DISTINCT crew) FROM v4_port_talk WHERE crew > 0');")
    check(re.fullmatch(r"0 0 more to come tidy [1-5]", r) is not None, "a week by itself: ships come and go, the crews work, and old calls are cleared away", r)


def main():
    global HOME, AWAY
    with Server(int(os.environ.get("MCC_TEST_PORT", 8828))) as server:
        s = Session(server.base)
        ok, detail = s.login("player1", "playerpass1")
        check(ok, "log in", detail)
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql(f"UPDATE settings SET conf_value = 'fog:{int(time.time()) + 90000}' WHERE conf_name = 'engine_happening'")
        if num("SELECT COUNT(*) FROM settings WHERE conf_name = 'engine_happening'") == 0:
            sql(f"INSERT INTO settings (conf_name, conf_value) VALUES ('engine_happening', 'fog:{int(time.time()) + 90000}')")
        for _ in range(4):                     # the first page brings the tables, and may have to wait its turn for that; the next brings the ships
            s.get("/port.php")
            if num("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'v4_port_calls'") and num("SELECT COUNT(*) FROM v4_port_calls"):
                break
        HOME, AWAY = (int(x) for x in php("$c = array_keys(port_cities()); echo $c[0], ' ', $c[1];").split())
        more = {2: [s], 3: [], 4: []}
        for w, name in NAMES.items():
            while len(more[w]) < 3:
                x = Session(server.base)
                x.login(name, name.replace("player", "playerpass"))
                more[w].append(x)
        fit()
        r = php(BOOK)
        check(r.endswith(" fine") and int(r.split()[0]) >= 50, "every scene is whole, and there are enough for every stage", r)
        r = php(TIMES)
        check(r == "fine", "the board keeps its word: a call on it now is there half an hour later, at the same time", r)
        paper(s, more)
        shares(s, more)
        jobs(s, more)
        boats(s, more)
        sending(s, more)
        call, boxes = boxed()
        fit()
        for w in (2,):
            sql(f"INSERT INTO v4_port_shed (userid, city, what, loads, worth) VALUES ({w}, {HOME}, 'rum', 3, 3000) ON DUPLICATE KEY UPDATE loads = 3")
            sql(f"INSERT IGNORE INTO v4_port_boats (userid, type, name, bought) VALUES ({w}, 'tug', 'Ox', 0)")
        for page in ("port.php", f"port.php?city={AWAY}", "port.php?city=99999", f"port.php?ship={call}", f"port.php?ship={call}&part=aboard", f"port.php?ship={call}&part=send", "port.php?at=run", "port.php?at=yours"):
            body = s.get("/" + page)[2]
            q = int((re.search(r"(\d+) queries", body) or [0, 999])[1])
            check(not re.search(r"Fatal|Warning:|Notice:|Deprecated:", body) and q <= 24, f"{re.sub('ship=[0-9]+', 'ship', page)} in {q} queries", body[:300] if q == 999 else q)
        check("port.php" in s.get("/trade.php")[2], "the trading post points the way")
        world(s, more)
        fit()
        sql("UPDATE users SET location = 999 WHERE userid = 2")
        body = s.get("/port.php")[2]
        check("The harbour board" in body and "you are here" not in body, "the board can be read from a city with no water")
        r = subprocess.run(["php", "tests/v4/port_odds.php", "80"], capture_output=True, text=True, cwd=ROOT)
        try:
            o = json.loads(r.stdout)
        except ValueError:
            o = None
        check(o is not None, "the odds can be played out", (r.stdout + r.stderr)[:400])
        if o:
            print("      " + r.stdout.strip())
            check(3 <= o["day_percent"] <= 10, "a full day at the Port adds no more than a tenth to a day", o["day_percent"])
            check(o["shares"]["blind"] < 100 < o["shares"]["wise"] < 125, "shares lose a little bought blind, and gain a little bought well", o["shares"])
            check(0.5 <= o["lift"]["away"] <= 0.95 and o["lift"]["caught"] > 0, "a lift is likely to come off, and may not", o["lift"])
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
