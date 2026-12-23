#!/usr/bin/env python3
"""The night roads, through their real pages: a load sent, called off, brought home and robbed, by players and by nobody at all; what each side
may know; and above all that it pays once, and never pays two friends to be on both sides.

    python3 tests/v4/convoy.py        (needs a fresh game from tools/dev/setup.php)
"""
import gzip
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
broke = []
OOPS = re.compile(r"(Fatal error|Warning|Notice|Deprecated|Parse error)</b>:|Uncaught|class='stop'>.*SQL", re.S)
TABLES = ("lorries", "drivers", "runs", "waits", "crew", "signs", "players")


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
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """run a few lines inside the game and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def clean():
    """nobody has any business on any road; everybody is well, rich and level 20, and lives in a house of their own"""
    for t in TABLES:
        sql(f"DELETE FROM v4_convoy_{t}")
    for t in ("v4_heat", "v4_marks", "events"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM gangs WHERE gangID IN (901, 902)")
    sql("UPDATE users SET level = 20, exp = 0, money = 1000000, energy = 500, maxenergy = 500, brave = 100, maxbrave = 100, hp = maxhp, jail = 0, hospital = 0, gang = 0, lastip = CONCAT('10.1.0.', userid), lastip_login = CONCAT('10.1.0.', userid) WHERE userid IN (2, 3, 4)")


def page(p, at=""):
    code, _, body = p.get("/convoy.php" + at)
    if code != 200 or OOPS.search(body):
        broke.append((at, code, body[:300]))
    return body


def token(body):
    m = re.search(r"<form action='convoy\.php[^>]*>.*?name='verf' value='([^']+)'", body, re.S)
    return m.group(1) if m else ""


def words(body):
    m = re.search(r"data-outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else ""


def post(p, data, verf=None):
    # any page of it with a form on it will do: the key is the same for all of them
    if verf is None:
        verf = token(page(p)) or token(page(p, "?see=yard"))
    code, _, body = p.get("/convoy.php", dict(data, verf=verf))
    if code != 200 or OOPS.search(body):
        broke.append((data, code, body[:300]))
    return body


ORDERS = {"stop": "brake", "look": "calm", "take": "keys", "lie": 1, "law": "papers", "strangers": "pass", "trouble": "careful", "ask": 1}
PARTY = {"trick": "tree", "post": "behind", "cut": 1, "read": "low", "end": "bag"}


def yard(gang=0, owner=2):
    php(f"convoy_yard_open({gang}, {owner});")
    who = f"gang = {gang} AND owner = {owner}"
    return [[int(r[0]) for r in sql(f"SELECT id FROM v4_convoy_{t} WHERE {who} ORDER BY slot")] for t in ("lorries", "drivers")]


def load(cars, **more):
    """the form of a run from Saltgate to Cinderford by the toll bridge and Bette's (way 0 or whichever it is)"""
    d = {"do": "send", "yard": "own", "from": 2, "to": 4, "good": "drink", "size": "full", "way": WAY, "man": 0, "delay": 3600, **ORDERS}
    for i, (lorry, driver, what) in enumerate(cars, 1):
        d.update({f"lorry[{i}]": lorry, f"driver[{i}]": driver, f"load[{i}]": what})
    d.update(more)
    return {k: v for k, v in d.items() if v is not None}


def run():
    return num("SELECT MAX(id) FROM v4_convoy_runs WHERE slot IS NULL")


def gone(r, leg=0, part=0, ago=0, due=100000, mid=0):
    """it is on the road, on this stretch, so far along it, and nothing has happened to it"""
    sql(f"UPDATE v4_convoy_runs SET state = 'road', leg = {leg}, part0 = {part}, time0 = UNIX_TIMESTAMP() - {ago}, mid = {mid}, ev = '', due = UNIX_TIMESTAMP() + {due}, leaves = LEAST(leaves, UNIX_TIMESTAMP() - 3600) WHERE id = {r}")


def due():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_convoy_due'")


def money(u):
    return num(f"SELECT money FROM users WHERE userid = {u}")


WAY = 0

BOOK = r"""
$bad = [];
$w = convoy_words();
array_walk_recursive($w, function ($v) use (&$bad) { if (is_string($v) && ($v === '' || preg_match('/[^\x20-\x7e]/', $v))) { $bad[] = "odd: $v"; } });
foreach (range(1, 6) as $a) { foreach (range(1, 6) as $b) { if ($a === $b) { continue; }
    $was = 0;
    foreach (convoy_ways($a, $b) as $way) {
        $t = $a; foreach ($way as $road) { $t = convoy_far($road, $t); }
        if ($t !== $b) { $bad[] = "way $a $b"; }
        if (convoy_minutes($way) < $was) { $bad[] = "order $a $b"; } $was = convoy_minutes($way);
    }
    if (count(convoy_ways($a, $b)) < 2) { $bad[] = "one way $a $b"; }
} }
foreach ($w['waiters'] as $k => $x) { foreach ([[], [1, 1, 0], [2, 0, 2]] as $known) { if (($no = convoy_party_wrong(convoy_waiter_plan($k, $known))) !== null) { $bad[] = "$k $no"; } } }
$n = convoy_slot();
for ($i = $n; $i < $n + 80; $i++) { $h = convoy_haulage($i); if (convoy_plan_wrong($h['origin'], $h['dest'], $h['plan'] + ['decoy' => []]) !== null) { $cars = $h['plan']['cars']; $bad[] = "haulier $i: " . convoy_plan_wrong($h['origin'], $h['dest'], $h['plan']); } }
// every hold-up ends, adds up, and every move that is offered is one that can be made
for ($i = 0; $i < 1500; $i++) {
    $n = random_int(1, 3); $cars = []; $full = random_int(1, $n);
    for ($k = 1; $k <= $n; $k++) { $cars[$k] = ['load' => $k === $full ? 100 : 0, 'man' => $k === 1 ? random_int(0, 1) : 0, 'road' => random_int(1, 5), 'nerve' => random_int(1, 5), 'heavy' => random_int(0, 1)]; }
    $p = ['trick' => array_rand(MCC_CONVOY_TRICKS), 'post' => array_rand(MCC_CONVOY_POSTS), 'cut' => random_int(1, 3), 'read' => array_rand(MCC_CONVOY_READS), 'end' => array_rand(MCC_CONVOY_ENDS)];
    $s = convoy_fight($cars, $p, ['road' => array_rand(MCC_CONVOY_ROADS), 'ahead' => random_int(0, 1), 'lie' => random_int(1, 3), 'cn' => 0, 'rn' => random_int(0, 1), 'dark' => 1, 'fog' => 0]);
    for ($t = 0; $t < 30 && $s['over'] === ''; $t++) { convoy_turn($s, (string)array_rand(convoy_moves_r($s)), (string)array_rand(convoy_moves_c($s))); }
    $got = convoy_haul_of($s);
    if ($s['over'] === '' || $got < 0 || $got > 100) { $bad[] = "endless or odd: {$s['over']} $got"; }
    foreach ($s['log'] as $l) { foreach (['c', 'r'] as $side) { if (!isset(convoy_words()['log'][$l[1]])) { $bad[] = "no words for {$l[1]}"; } } }
}
echo implode(', ', array_slice(array_unique($bad), 0, 6)) ?: 'fine';
"""


CITIES = ("Harrow Cross", "Saltgate", "Vesper", "Cinderford", "Highmere", "Port Meridian")


def main():
    global WAY
    had = {int(r[0]) for r in sql("SELECT cityid FROM cities")}
    few = php("echo convoy_any() ? 'any' : 'none';") == "none"
    for i, name in enumerate(CITIES, 1):
        if len(had) < 6 and i not in had:
            sql(f"INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES ({i}, '{name}', '', 1)")
        else:
            sql(f"UPDATE cities SET cityname = '{name}' WHERE cityid = {i}")
    check(few == (len(had) < 6), "a game with too few towns has no roads, and with six it has")
    check(php(BOOK) == "fine", "the roads, the words, the characters' plans and 1,500 hold-ups at random are all in order", php(BOOK))
    odds = subprocess.run(["php", os.path.join(ROOT, "tools", "dev", "convoy_sim.php"), "--n=400"], capture_output=True, text=True)
    check(odds.returncode == 0, "in the simulator a run pays, and robbing a friend loses the two of you money", odds.stdout[-900:] + odds.stderr)
    WAY = int(php("echo array_search(['bridge', 'cafe'], convoy_ways(2, 4), true);"))
    port = int(os.environ.get("MCC_TEST_PORT", "8937"))
    with Server(port) as server:
        p1, p2, p3 = Session(server.base), Session(server.base), Session(server.base)
        check(p1.login("player1", "playerpass1")[0] and p2.login("player2", "playerpass2")[0] and p3.login("player3", "playerpass3")[0], "three players log in")
        more = {2: [], 3: []}
        for who in (2, 3):
            for _ in range(2):
                more[who].append(Session(server.base))
                more[who][-1].login(f"player{who - 1}", f"playerpass{who - 1}")
        for p in (p1, p2, p3, *more[2], *more[3]):
            p.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        clean()

        # ---- looking
        sql("UPDATE users SET level = 2 WHERE userid = 4")
        new = page(p3) + page(p3, "?see=yard") + page(p3, "?see=send&from=2&to=4&good=drink")
        check("At level 5" in new and num("SELECT COUNT(*) FROM v4_convoy_lorries") == 0, "somebody new may listen, and is told when to come back")
        sql("UPDATE users SET level = 20 WHERE userid = 4")
        front = page(p1)
        q = re.search(r"(\d+) queries", front)
        check("cv-map" in front and "run by the game" in front, "there is a map, and there are loads run by the game on it, and it says so")
        check(q is None or int(q.group(1)) <= 24, "in 24 queries or fewer", q and q.group(0))
        check(num("SELECT COUNT(*) FROM v4_convoy_players") == 0 and num("SELECT COUNT(*) FROM v4_convoy_runs") == 0, "looking writes nothing down")
        odd = [page(p1, a) for a in ("?r=zzz", "?r=999999", "?r=h1", "?see[]=1", "?see=send&from=2&to=2&good=x", "?see=send&from=9&to=-1", "?see=yard&yard=gang", "?r[]=2")]
        check(all("cv-tabs" in x for x in odd), "odd addresses are only odd")

        # ---- sending
        lorries, drivers = yard()
        check(len(lorries) == 1 and len(drivers) == 1, "somebody alone has a van, and somebody to drive it")
        van = [(lorries[0], drivers[0], "goods")]
        theirs = yard(0, 3)
        refused = {
            "a road that does not go there": load(van, way=9),
            "stones and nothing else": load([(lorries[0], drivers[0], "stones")]),
            "somebody else's lorry": load([(theirs[0][0], drivers[0], "goods")]),
            "somebody else's driver": load([(lorries[0], theirs[1][0], "goods")]),
            "the same lorry twice": load(van * 2),
            "no lorry": load([]),
            "to where it is": load(van, to=2),
            "a good nobody sells": load(van, good="gold"),
            "a share of everything": load(van, size="all"),
            "in five seconds": load(van, delay=5),
            "orders nobody understands": load(van, take="dance"),
            "a gang's yard, without a gang": load(van, yard="gang"),
            "an empty one by the same road": load(van, decoy=WAY),
        }
        for what, d in refused.items():
            post(p1, d)
            if num("SELECT COUNT(*) FROM v4_convoy_runs") or money(2) != 1000000 or num("SELECT energy FROM users WHERE userid = 2") != 500:
                check(False, f"not {what}")
                sql("DELETE FROM v4_convoy_runs")
        check(money(2) == 1000000, f"{len(refused)} kinds of papers that make no sense cost nothing")
        post(p1, load(van), "wrong")
        check(num("SELECT COUNT(*) FROM v4_convoy_runs") == 0, "nothing leaves without the page's own key")
        sql("UPDATE users SET money = 100 WHERE userid = 2")
        said = words(post(p1, load(van)))
        check("in your hand" in said and num("SELECT energy FROM users WHERE userid = 2") == 500 and num("SELECT run FROM v4_convoy_lorries WHERE owner = 2") == 0, "nor without the money, and the energy is still there", said)
        sql("UPDATE users SET money = 1000000 WHERE userid = 2")

        keys = [(p, token(page(p, "?see=yard"))) for p in (p1, *more[2])]
        together([lambda p=p, k=k: post(p, load(van, insured=1, ahead=1), k) for p, k in keys])
        r = run()
        put, costs = [int(x) for x in sql(f"SELECT put, costs FROM v4_convoy_crew WHERE run = {r}")[0]]
        check(num("SELECT COUNT(*) FROM v4_convoy_runs") == 1 and money(2) == 1000000 - put - costs and put == int(php("echo convoy_put(20, 'full');")) and costs == put * 6 // 100, "three browsers load one van once, for what it said", (put, costs, money(2)))
        check(num("SELECT energy FROM users WHERE userid = 2") == 425, "and for the energy it said")
        check(num(f"SELECT listed FROM v4_convoy_runs WHERE id = {r}") == 0, "nobody hears of anybody's first run")
        other = page(p2)
        check(f"r={r}'" not in other and "nothing to be done" in page(p2, f"?r={r}"), "it is not on the board, and its address says nothing")
        post(p2, {"do": "wait", "r": r, "road": "cafe", **PARTY})
        check(num("SELECT COUNT(*) FROM v4_convoy_waits") == 0, "and nobody can wait for it")

        keys = [(p, token(page(p))) for p in (p1, *more[2])]
        together([lambda p=p, k=k: post(p, {"do": "unload", "r": r}, k) for p, k in keys])
        check(money(2) == 1000000 and num("SELECT run FROM v4_convoy_lorries WHERE owner = 2") == 0 and one(f"SELECT state FROM v4_convoy_runs WHERE id = {r}") == "off", "called off by three browsers, it gives the money back once", money(2))

        # ---- home, with nobody in the way
        post(p1, load(van))
        r = run()
        gone(r, 0, 100, 60)
        mine = page(p1)
        check("id='cv-lorry'" in mine and "to go" in mine, "the lorry is on the map")
        sql(f"UPDATE v4_convoy_players SET seen = CONCAT('{r}:0:0.02:', UNIX_TIMESTAMP() - 900) WHERE userid = 2")
        gone(r, 0, 460, 0)
        mine = page(p1)
        was = re.search(r"data-pos='([\d.]+)' data-was='([\d.]+)'", mine)
        check(was and float(was.group(2)) < float(was.group(1)) and "further on than when you last looked" in mine, "and has moved since they last looked", was and was.groups())
        gone(r, 1, 995, 100000, -1, 1)
        due()
        before = money(2)
        margin = num(f"SELECT margin FROM v4_convoy_runs WHERE id = {r}")
        together([lambda p=p: page(p) for p in (p1, p2, p3, *more[2], *more[3])])
        page(p1)
        home = num(f"SELECT paid FROM v4_convoy_crew WHERE run = {r}")
        put = num(f"SELECT put FROM v4_convoy_crew WHERE run = {r}")
        check(one(f"SELECT state FROM v4_convoy_runs WHERE id = {r}") == "done" and home == put * (100 + margin) // 100 - put and money(2) == before + put + home, "it comes in once, however many are looking, and pays what it said", (home, put, margin, money(2) - before))
        check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'roads'") == 1, "and counts once for the season and the missions")
        check(num("SELECT exp FROM users WHERE userid = 2") > 0 and "All of it arrived" in page(p1, f"?r={r}"), "with some experience, and a story to read again")
        check("All of it arrived" not in page(p2, f"?r={r}"), "which is theirs alone")
        said = words(post(p1, load(van)))
        check("fit for another" in said and run() == r, "one night on the road is enough", said)

        # ---- finding out
        sql("UPDATE v4_convoy_players SET free_at = 0 WHERE userid = 2")
        sql("INSERT INTO v4_convoy_lorries (gang, owner, slot, sort, name, tale) VALUES (0, 2, 2, 'lorry', 'The Test', '[]')")
        sql("INSERT INTO v4_convoy_drivers (gang, owner, slot, name, temper, tale) SELECT 0, 2, 2, 'Test Driver', temper, '[]' FROM v4_convoy_drivers WHERE owner = 2 AND slot = 1")
        lorries, drivers = yard()
        two = [(lorries[0], drivers[0], "stones"), (lorries[1], drivers[1], "goods")]
        post(p1, load(two, delay=900))
        r = run()
        check(num(f"SELECT listed FROM v4_convoy_runs WHERE id = {r}") == 1 and f"r={r}'" in page(p2), "their second run is on the board")
        look = page(p2, f"?r={r}")
        secret = ["meant for Cinderford", "The Test", "Test Driver", "cv-column"]
        check(not any(x in look for x in secret) and "way'" not in re.search(r"<svg class='cv-map.*?</svg>", look, re.S).group(0), "and says nothing of where it goes, or how, or in what", [x for x in secret if x in look])
        before = money(3)
        for what in ("to", "stones", "watch_moor", "watch_cafe", "man", "nonsense", "spy"):
            post(p2, {"do": "ask", "r": r, "what": what})
        known = dict(sql(f"SELECT what, said FROM v4_convoy_signs WHERE run = {r} AND userid = 3"))
        check(sorted(known) == ["stones", "to", "watch_moor"], "three questions, and no more", known)
        check("Cinderford" in known.get("to", "") and "first" in known.get("stones", "") and known.get("watch_moor", "").startswith("Nobody"), "and three true answers", known)
        tell = int(php("echo intdiv(convoy_haul(20) * MCC_CONVOY_TELL, 100);"))
        check(before - money(3) == 2 * tell and num("SELECT energy FROM users WHERE userid = 3") == 475, "for what they cost", before - money(3))
        check(not known or known["to"] not in page(p3, f"?r={r}"), "which nobody else gets to hear")

        # ---- waiting
        sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES (901, 'The Test Carriers', '', 100, 2, 2, 5, 500000, 0, '')")
        wait = {"do": "wait", "r": r, "road": "cafe", **PARTY}
        nobody = []
        for what, setup, undo in (
                ("a friend of the same gang", "UPDATE users SET gang = 901 WHERE userid IN (2, 3)", "UPDATE users SET gang = 0 WHERE userid IN (2, 3)"),
                ("somebody of the same household", "UPDATE users SET lastip_login = '10.1.0.9' WHERE userid IN (2, 3)", "UPDATE users SET lastip_login = CONCAT('10.1.0.', userid) WHERE userid IN (2, 3)"),
                ("somebody three times their size", "UPDATE users SET level = 60 WHERE userid = 3", "UPDATE users SET level = 20 WHERE userid = 3"),
                ("somebody in hospital", "UPDATE users SET hospital = 50 WHERE userid = 3", "UPDATE users SET hospital = 0 WHERE userid = 3")):
            sql(setup)
            post(p2, wait)
            if num("SELECT COUNT(*) FROM v4_convoy_waits"):
                nobody.append(what)
                sql("DELETE FROM v4_convoy_waits")
            sql(undo)
        post(p1, wait)
        for d in ({"road": "nowhere"}, {"trick": "magic"}, {"cut": 7}, {"end": ""}):
            post(p2, dict(wait, **d))
        check(not nobody and num("SELECT COUNT(*) FROM v4_convoy_waits") == 0, "not for a gang mate, a flat mate, a small one or oneself, nor with a plan that is none", nobody)
        keys = [(p, token(page(p, "?see=yard"))) for p in (p2, *more[3])]
        together([lambda p=p, k=k: post(p, wait, k) for p, k in keys])
        check(num("SELECT COUNT(*) FROM v4_convoy_waits") == 1 and num("SELECT brave FROM users WHERE userid = 3") == 80, "three browsers lie down behind one hedge, once")
        said = words(post(p3, wait))
        check("behind that hedge already" in said and num("SELECT COUNT(*) FROM v4_convoy_waits") == 1, "and somebody else has to find another", said)
        check("player2" not in page(p1) and "waiting" not in re.sub(r"<[^>]+>", " ", page(p1)).lower().split("tonight's loads")[0], "the sender is not told that anybody is there")
        post(p2, {"do": "waitplan", "r": r, **PARTY, "read": "ask"})
        check('"read":"ask"' in (one("SELECT plan FROM v4_convoy_waits") or ""), "a plan can be thought over")

        # ---- the hold-up, both there
        gone(r, 1, 499, 100000, -1)
        due()
        page(p3)
        check(one(f"SELECT state FROM v4_convoy_runs WHERE id = {r}") == "hold" and num("SELECT COUNT(*) FROM events WHERE evUSER IN (2, 3) AND evTEXT LIKE '%convoy.php%'") >= 2, "they meet at Bette's, and both are told")
        a, b = page(p1), page(p2)
        check("name='move'" in a and "name='move'" in b and ">stones</text>" in a and ">stones</text>" not in b and "100%" not in re.search(r"<svg class='cv-hold-art.*?</svg>", b, re.S).group(0), "each is asked, and only the sender sees what is in what")
        check("name='move'" not in page(p3, f"?r={r}"), "nobody else is")
        post(p3, {"do": "press", "r": r, "turn": 0, "move": "cut1"})
        post(p2, {"do": "press", "r": r, "turn": 5, "move": "cut1"})
        post(p2, {"do": "press", "r": r, "turn": 0, "move": "gun"})
        check(one(f"SELECT CONCAT(c_move, r_move) FROM v4_convoy_runs WHERE id = {r}") == "", "not strangers, not another moment, not the other side's words")
        post(p2, {"do": "press", "r": r, "turn": 0, "move": "cut1"})
        a = page(p1)
        check(one(f"SELECT r_move FROM v4_convoy_runs WHERE id = {r}") == "cut1" and "first" not in re.sub(r"<[^>]+>", " ", re.search(r"cv-hold-head.*?cv-moves", a, re.S).group(0)).lower(), "what one has said is kept from the other")
        post(p2, {"do": "press", "r": r, "turn": 0, "move": "leave"})
        check(one(f"SELECT r_move FROM v4_convoy_runs WHERE id = {r}") == "cut1", "and cannot be unsaid")
        keys = [(p, token(page(p))) for p in (p1, *more[2])]
        together([lambda p=p, k=k: post(p, {"do": "press", "r": r, "turn": 0, "move": "brake"}, k) for p, k in keys])
        s = json.loads(one(f"SELECT fight FROM v4_convoy_runs WHERE id = {r}"))
        check(s["turn"] == 1, "then it goes on, by one moment", s["turn"])
        moves = 0
        while one(f"SELECT state FROM v4_convoy_runs WHERE id = {r}") == "hold" and moves < 20:
            s = json.loads(one(f"SELECT fight FROM v4_convoy_runs WHERE id = {r}"))
            c, x = ("calm", "open2") if s["k"] == "look" else (("sit", "bag") if s["k"] == "take" else ("brake", "cut1"))
            if x not in page(p2):
                x = re.search(r"name='move' value='(\w+)'", page(p2)).group(1)
            post(p1, {"do": "press", "r": r, "turn": s["turn"], "move": c})
            post(p2, {"do": "press", "r": r, "turn": s["turn"], "move": x})
            moves += 1
        w = sql(f"SELECT state, result FROM v4_convoy_waits WHERE run = {r}")[0]
        got = json.loads(w[1])
        put = num(f"SELECT put FROM v4_convoy_crew WHERE run = {r} AND userid = 2")
        kept = sum(c["load"] for c in json.loads(one(f"SELECT plan FROM v4_convoy_runs WHERE id = {r}"))["cars"].values())
        check(w[0] == "done" and got["pct"] > 0 and kept == 100 - got["pct"], "the party has some of it, and the lorries have the rest", (got, kept))
        paid = num(f"SELECT paid FROM v4_convoy_crew WHERE run = {r} AND userid = 3")
        check(0 < paid <= put * got["pct"] // 200 and num("SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE userid = 3 AND note LIKE 'something off a lorry%'") == paid, "worth no more than half of what the sender has lost", (paid, put, got))
        check("% of it, worth" in page(p2, f"?r={r}") and "cv-log" in page(p2, f"?r={r}"), "and can read how it was")
        sql("UPDATE v4_convoy_players SET free_at = 0")
        said = words(post(p3, dict(wait, road="bridge")))
        check(num("SELECT COUNT(*) FROM v4_convoy_waits") == 1, "one run is stopped once in a night", said)
        gone(r, 1, 999, 100000, -1, 1)
        due()
        page(p1)
        x = json.loads(one(f"SELECT result FROM v4_convoy_runs WHERE id = {r}"))
        check(x["kept"] == kept and num("SELECT quiet_until > UNIX_TIMESTAMP() FROM v4_convoy_players WHERE userid = 2") == 1 and x["players"]["2"]["won"] >= -put - put // 5, "the rest comes in, and its sender is left alone for two days", x)

        # ---- nobody there, the gang's lorries, and people who vanish
        clean()
        sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangMONEY, gangCRYSTALS, gangAMENT) VALUES (901, 'The Test Carriers', '', 100, 2, 2, 5, 500000, 0, '')")
        sql("UPDATE users SET gang = 901 WHERE userid IN (2, 4)")
        lorries, drivers = yard(901, 0)
        check(len(lorries) == 2 and "Your gang" in page(p1, "?see=yard"), "a gang has two in its yard")
        sql("INSERT INTO v4_convoy_players (userid, runs, known) VALUES (2, 3, ''), (4, 3, '')")
        gangs = load([(lorries[0], drivers[0], "goods"), (lorries[1], drivers[1], "goods")], yard="gang", share="gang", ask=None)
        post(p1, gangs)
        r = run()
        listed = []
        for new in ("runs = 0", "runs = 3, quiet_until = UNIX_TIMESTAMP() + 9999"):
            sql(f"UPDATE v4_convoy_players SET {new} WHERE userid = 4")
            for act in ("join", "unload"):
                post(p3, {"do": act, "r": r})
                listed.append((num(f"SELECT COUNT(*) FROM v4_convoy_crew WHERE run = {r}"), num(f"SELECT listed FROM v4_convoy_runs WHERE id = {r}")))
        sql("UPDATE v4_convoy_players SET runs = 3, quiet_until = 0 WHERE userid = 4")
        check(listed == [(2, 0), (1, 1)] * 2, "somebody new, or robbed lately, keeps it off the board for as long as their money is on it, and no longer", listed)
        sql("DELETE FROM events")
        post(p2, {"do": "wait", "r": r, "road": "cafe", **PARTY})
        there = num("SELECT wait FROM v4_convoy_players WHERE userid = 3")
        post(p1, {"do": "unload", "r": r})
        free = sql("SELECT wait, free_at > UNIX_TIMESTAMP() FROM v4_convoy_players WHERE userid = 3")[0]
        check(there > 0 and list(free) == ["0", "0"] and one(f"SELECT state FROM v4_convoy_waits WHERE id = {there}") == "off" and num(f"SELECT COUNT(*) FROM v4_convoy_crew WHERE run = {r}") == 0, "called off, and whoever lay in wait for it is free again", (there, free))
        check(num("SELECT brave FROM users WHERE userid = 3") == 90 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%called off%'") == 1, "told so, once, with half of the brave back", num("SELECT brave FROM users WHERE userid = 3"))
        sql("DELETE FROM v4_convoy_waits")
        post(p1, gangs)
        r = run()
        check("Put money on it" in page(p3), "the gang sees it on the board")
        post(p2, {"do": "join", "r": r})
        check(num(f"SELECT COUNT(*) FROM v4_convoy_crew WHERE run = {r}") == 1, "strangers cannot put money on it")
        post(p3, {"do": "join", "r": r})
        check(num(f"SELECT COUNT(*) FROM v4_convoy_crew WHERE run = {r}") == 2 and "The Test Carriers" in page(p2), "a member can, and the board names the gang")
        post(p2, {"do": "wait", "r": r, "road": "cafe", **PARTY})
        check(num("SELECT COUNT(*) FROM v4_convoy_waits") == 1, "and somebody is waiting")
        gone(r, 1, 499, 100000, -1)
        due()
        page(p3)
        sql(f"UPDATE v4_convoy_runs SET due = UNIX_TIMESTAMP() - 1 WHERE id = {r}")
        for _ in range(9):
            due()
            page(p3)
            sql(f"UPDATE v4_convoy_runs SET due = LEAST(due, UNIX_TIMESTAMP() - 1) WHERE id = {r} AND state = 'hold'")
        check(one("SELECT state FROM v4_convoy_waits") == "done", "with nobody at the wheel it goes as both had planned", one(f"SELECT state FROM v4_convoy_runs WHERE id = {r}"))
        vault = num("SELECT gangMONEY FROM gangs WHERE gangID = 901")
        sql(f"UPDATE v4_convoy_runs SET plan = REPLACE(plan, '\"load\":0', '\"load\":50'), margin = 40 WHERE id = {r}")
        sql(f"DELETE FROM v4_convoy_crew WHERE run = {r} AND userid = 2")          # whoever led it is no longer there
        gone(r, 1, 999, 100000, -1, 1)
        due()
        page(p3)
        won = num(f"SELECT paid FROM v4_convoy_crew WHERE run = {r} AND userid = 4")
        up = num("SELECT gangMONEY FROM gangs WHERE gangID = 901") - vault
        check(one(f"SELECT state FROM v4_convoy_runs WHERE id = {r}") == "done" and (won <= 0 or up > 0) and num("SELECT SUM(run) FROM v4_convoy_lorries") == 0, "it comes in without its leader, the vault has its tenth, and the lorries are free again", (won, up))

        # ---- a haulier, waited for by many at once
        sql("UPDATE v4_convoy_players SET free_at = 0, wait = 0, run = 0")
        slot = num("SELECT 0") or int(php("echo convoy_slot() + 2;"))
        road = php(f"echo convoy_haulage({slot})['plan']['way'][0];")
        look = page(p2, f"?r=h{slot}")
        q = re.search(r"(\d+) queries", look)
        check("run by the game" in look and num(f"SELECT COUNT(*) FROM v4_convoy_runs WHERE slot = {slot}") == 0, "a haulier's run is there before anybody has touched it")
        wait = {"do": "wait", "r": f"h{slot}", "road": road, **PARTY}
        keys = [(p, token(page(p, "?see=yard"))) for p in (p2, p3)]
        together([lambda p=p, k=k: post(p, wait, k) for p, k in keys])
        check(num(f"SELECT COUNT(*) FROM v4_convoy_runs WHERE slot = {slot}") == 1 and num("SELECT COUNT(*) FROM v4_convoy_waits WHERE state = 'wait'") == 1, "two run for the same hedge, and one is there first")
        who = num("SELECT leader FROM v4_convoy_waits WHERE state = 'wait'")
        rid = num(f"SELECT id FROM v4_convoy_runs WHERE slot = {slot}")
        gone(rid, 0, 499, 100000, -1)
        for _ in range(14):
            due()
            page(p1)
            sql(f"UPDATE v4_convoy_runs SET due = LEAST(due, UNIX_TIMESTAMP() - 1) WHERE id = {rid} AND state = 'hold'")
        w = sql(f"SELECT state, result FROM v4_convoy_waits WHERE run = {rid}")[0]
        most = int(php("echo convoy_haul(20);"))
        check(w[0] == "done" and 0 <= num(f"SELECT paid FROM v4_convoy_crew WHERE run = {rid} AND userid = {who}") <= most, "and is paid no more than a whole load, out of the game's pocket", w)

        # ---- the yard
        before = money(2)
        post(p1, {"do": "buy", "yard": "own", "sort": "van"})
        yard()
        for _ in range(4):
            post(p1, {"do": "buy", "yard": "own", "sort": "lorry"})
            post(p1, {"do": "hire", "yard": "own", "which": 1})
        check(num("SELECT COUNT(*) FROM v4_convoy_lorries WHERE owner = 2") <= 3 and num("SELECT COUNT(*) FROM v4_convoy_drivers WHERE owner = 2") <= 3 and money(2) < before, "a yard holds what it holds")
        vault = num("SELECT gangMONEY FROM gangs WHERE gangID = 901")
        post(p3, {"do": "buy", "yard": "gang", "sort": "heavy"})
        check(num("SELECT gangMONEY FROM gangs WHERE gangID = 901") == vault, "nobody buys out of the vault without the rank for it")
        post(p1, {"do": "buy", "yard": "gang", "sort": "van"})
        check(num("SELECT gangMONEY FROM gangs WHERE gangID = 901") == vault - 9000 and num("SELECT COUNT(*) FROM v4_convoy_lorries WHERE gang = 901") == 3, "and the president does", num("SELECT gangMONEY FROM gangs WHERE gangID = 901") - vault)

        pages = [page(p1), page(p2), page(p1, "?see=yard"), page(p1, "?see=send&from=2&to=4&good=drink"), look, page(p2, f"?r={r}")]
        many = [int(m.group(1)) for m in (re.search(r"(\d+) queries", x) for x in pages) if m]
        check(all(k <= 24 for k in many), "every view takes 24 queries or fewer", many)
        check(max(len(gzip.compress(x.encode("latin-1", "replace"))) for x in pages) <= 24000 and all(len(gzip.compress(open(os.path.join(ROOT, f), "rb").read())) <= 9000 for f in ("css/page/convoy.css", "js/page/convoy.js")), "and 24 KB or less, its own style and script 9 KB or less each")
        clean()
    log = open(os.path.join(ROOT, ".smoke-server.log")).read()
    check(not re.search(r"PHP (Fatal|Warning|Notice|Deprecated)|LMCodes (fault|notice)", log) and not broke, "and PHP had nothing to complain about", "\n".join([str(broke[:2])] + re.findall(r"(?:PHP (?:Fatal|Warning|Notice|Deprecated)|LMCodes (?:fault|notice)).*", log)[:4]))
    print("\nEverything passed." if not failed else f"\n{failed} FAILED")
    return 1 if failed else 0


sys.exit(main())
