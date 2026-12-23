#!/usr/bin/env python3
"""The daily pages, the pages about players, and the guide, end to end over HTTP, checked against the database."""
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
PAGES = ("daily", "missions", "season", "achievements", "merits", "fame", "record", "pet", "marriage", "lottery", "contactlist", "friendslist", "blacklist", "tickets", "apidocs", "gamerules", "helptutorial")
QUERIES = 24


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def purse(uid=2):
    return tuple(int(x) for x in sql(f"SELECT money, crystals FROM users WHERE userid = {uid}")[0])


def token(s, page):
    m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
    return m.group(1) if m else ""


def php(code):
    """run a line in the engine itself, and read back what it prints as JSON"""
    r = subprocess.run(["php", "-r", BOOT + code], cwd=ROOT, capture_output=True, text=True, timeout=60)
    try:
        return json.loads(r.stdout[r.stdout.index("@@") + 2:])
    except ValueError:
        raise SystemExit("FAIL  php: " + r.stdout[-400:] + r.stderr[-400:])


BOOT = """const MONO_ON = 1; require 'lib/basic_error_handler.php';
foreach (['version', 'helpers', 'Ui', 'Art', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) { require "engine/$f.php"; }
foreach (glob('engine/mods/*.php') as $f) { require_once $f; }
require 'global_func.php'; $set = []; include 'config.php'; require 'class/class_db_mysqli.php';
$db = new database(); $db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']); $db->connect(); """


def at_once(srv, page, n, **post):
    """n logins of player1 send the same thing at the same moment"""
    ready, out = [], []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, token(s, page)))
    gate = threading.Barrier(n)

    def go(s, t):
        gate.wait()
        out.append(s.get(page, dict(post, verf=t))[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def balance():
    levels = (5, 10, 15, 20, 30, 40, 50, 75, 100)
    got = php("""$o = []; foreach ([%s] as $l) { $d = 0; for ($i = 1; $i <= 210; $i++) { $d += daily_reward($i, $l)['money']; }
        $o[$l] = [($d / 210 + 0.6 * array_sum(array_map(fn ($s) => mission_pay($s, $l), [0, 1, 2]))) / days_work($l), ($d / 210 + array_sum(array_map(fn ($s) => mission_pay($s, $l), [0, 1, 2]))) / days_work($l)]; }
        echo '@@' . json_encode($o);""" % ",".join(map(str, levels)))
    check(all(0.6 <= got[str(x)][0] <= 0.9 and got[str(x)][1] <= 0.95 for x in levels), "at levels 5 to 100 the daily reward and three missions in five come to 60-90% of a day's crime, and every mission to no more than 95%", got)
    r = php("""$bad = []; $seen = [];
        foreach ([1, 3, 5, 12, 40, 100] as $l) { foreach ([0, 1] as $some) {
            $f = ['level' => $l, 'rivals' => 3 * $some, 'boss' => 99 * $some, 'shops' => 99, 'bounties' => $some, 'recipes' => 99 * $some, 'elsewhere' => 3 * $some, 'outfit' => 3 * $some, 'barrels' => $some, 'chapter' => $some,
                'prowl' => $some, 'hunts' => 2 * $some, 'night' => $some, 'road' => $some, 'spring' => $some, 'marks' => 2 * $some, 'lesson' => $some, 'inside' => $some];
            for ($i = 0; $i < 60; $i++) {
                $d = missions_deal([0, 1, 2], $f, [], fn ($n) => random_int(0, $n - 1));
                $k = array_column($d, 'mission');
                if (count($d) !== 3 || count(array_unique($k)) !== 3) { $bad[] = [$l, $some, $k]; }
                foreach ($d as $m) { $def = MCC_MISSIONS[$m['mission']]; $seen[$m['mission']] = 1;
                    if (isset($def['retired']) || $l < max($def['level'] ?? 1, counter_level($def['stat'])) || $m['target'] < 1 || (isset($def['needs']) && $f[$def['needs']] < 1)) { $bad[] = [$l, $some, $m]; } }
            } } }
        echo '@@' . json_encode([$bad, array_keys($seen), array_keys(missions_pool()), trade_capacity(100)]);""")
    check(r[0] == [] and set(r[1]) == set(r[2]), "every deal is three different missions the player can do at that level and with what there is, and every kind turns up", (r[0][:3], set(r[2]) - set(r[1])))


def missions(srv):
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    sql("DELETE FROM v3_missions WHERE userid = 2; DELETE FROM v3_perk_uses WHERE userid = 2")
    s.get("/missions.php")
    before = sql("SELECT slot, mission, reward FROM v3_missions WHERE userid = 2 ORDER BY slot")
    check(len(before) == 3, "opening the page deals three")
    s.get("/missions.php", {"do": "swap", "slot": "1"})
    s.get("/missions.php", {"do": "swap", "slot": "1", "verf": "wrong"})
    check(sql("SELECT slot, mission, reward FROM v3_missions WHERE userid = 2 ORDER BY slot") == before, "a swap without the form's token changes nothing")
    s.get("/missions.php", {"do": "swap", "slot": "9", "verf": token(s, "/missions.php")})
    s.get("/missions.php", {"do": "swap", "slot": "0", "verf": token(s, "/missions.php")})
    now = sql("SELECT slot, mission, reward FROM v3_missions WHERE userid = 2 ORDER BY slot")
    check(now == before and one("SELECT COUNT(*) FROM v3_perk_uses WHERE userid = 2") == "0", "a slot that is not there cannot be swapped, and costs nothing to try", (before, now, sql("SELECT perk, uses FROM v3_perk_uses WHERE userid = 2")))
    at_once(srv, "/missions.php", 6, do="swap", slot="1")
    after = sql("SELECT slot, mission, reward FROM v3_missions WHERE userid = 2 ORDER BY slot")
    check(after[0][1] != before[0][1] and after[1:] == before[1:] and after[0][2] == before[0][2] and one("SELECT COALESCE(SUM(uses), 0) FROM v3_perk_uses WHERE userid = 2") == "1", "six swaps at once: one is made, for the same pay", (before, after))
    sql("DELETE FROM v3_perk_uses WHERE userid = 2; UPDATE v3_missions SET progress = target WHERE userid = 2 AND slot = 2")
    s.get("/missions.php", {"do": "swap", "slot": "2", "verf": token(s, "/missions.php")})
    check(one("SELECT mission FROM v3_missions WHERE userid = 2 AND slot = 2") == after[1][1], "a finished mission cannot be swapped away")
    # one dealt before the retune keeps the pay it was dealt with
    sql("UPDATE v3_missions SET mission = 'daily', stat = 'daily', target = 1, progress = 1, reward = 123456, claimed = 0 WHERE userid = 2 AND slot = 2")
    was = purse()[0]
    s.get("/missions.php", {"slot": "2", "verf": token(s, "/missions.php")})
    check(purse()[0] - was == 123456, "a mission dealt before the retune still pays what it promised", purse()[0] - was)


def guide(srv):
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    sql("DELETE FROM v4_guide WHERE userid = 2; DELETE FROM v3_progress WHERE userid = 2; DELETE FROM v3_perk_uses; UPDATE users SET level = 1, money = 0, crystals = 0 WHERE userid = 2")
    body = s.get("/index.php")[2]
    check("Your first hour" in body and "0 of 8" in body and "Get away with three crimes" in body, "a new player finds the first hour on the home page")
    s.get("/index.php", {"guide": "collect", "verf": token(s, "/helptutorial.php")})
    check(purse() == (0, 0), "nothing done, nothing paid")
    sql("INSERT INTO v3_progress VALUES (2, 'crimes', 3), (2, 'gym', 4), (2, 'shop_buy', 1)")
    body = s.get("/helptutorial.php")[2]
    check("2 of 8" in body and "4 of 5" in body and "Collect $500" in body, "it ticks itself off from the counters")
    s.get("/helptutorial.php", {"guide": "collect"})
    s.get("/helptutorial.php", {"guide": "collect", "verf": "wrong"})
    check(purse() == (0, 0) and one("SELECT COUNT(*) FROM v4_guide WHERE userid = 2") == "0", "collecting without the form's token pays nothing")
    s.get("/helptutorial.php", {"guide": "everything", "step": "level", "verf": token(s, "/helptutorial.php")})
    check(purse() == (0, 0), "nor does a made-up action")
    at_once(srv, "/helptutorial.php", 8, guide="collect")
    check(purse() == (500, 0) and one("SELECT COUNT(*) FROM v4_guide WHERE userid = 2") == "2", "eight logins collecting at once: two steps, paid once", purse())
    sql("REPLACE INTO v3_progress VALUES (2, 'gym', 10), (2, 'daily', 1), (2, 'fights_won', 1), (2, 'missions', 1), (2, 'story', 1), (2, 'level', 3)")
    at_once(srv, "/index.php", 8, guide="collect")
    check(purse() == (3000, 5), "the rest, eight at once from the home page: paid once, with the crystals once", purse())
    check("Your first hour" not in s.get("/index.php")[2] and "Your first hour" not in s.get("/helptutorial.php")[2], "finished, it is gone")
    sql("DELETE FROM v4_guide WHERE userid = 2")
    s.get("/index.php", {"guide": "hide"})
    check("Your first hour" in s.get("/index.php")[2], "putting it away needs the token too")
    s.get("/index.php", {"guide": "hide", "verf": token(s, "/helptutorial.php")})
    check("Your first hour" not in s.get("/index.php")[2] and "Your first hour" in s.get("/helptutorial.php")[2], "put away, it leaves the home page and stays in the guide")
    sql("DELETE FROM v4_guide WHERE userid = 2; UPDATE users SET level = 11 WHERE userid = 2")
    check("Your first hour" not in s.get("/index.php")[2], "somebody well past it is not shown it")
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    index = s.get("/helptutorial.php")[2]
    topics = sorted(set(re.findall(r"helptutorial\.php\?t=(\w+)", index)))
    dead, links = [], set()
    for t in topics:
        code, _, page = s.get(f"/helptutorial.php?t={t}")
        art = page[page.index("<article>"):page.index("</article>")] if "<article>" in page else ""
        if code != 200 or not art or "<b>Warning" in page:
            dead.append(t)
        links |= set(re.findall(r"href='([a-z]+\.php)", art))
    check(len(topics) >= 25 and not dead, f"all {len(topics)} topics open", dead)
    gone = [x for x in links if not os.path.exists(os.path.join(ROOT, x))]
    check(links and not gone, "every link in the guide goes to a page that exists", gone)
    check("walk away from a fight" in s.get("/helptutorial.php?t=fights")[2] and "cannot stop" not in index, "the guide knows a fight can be walked away from")
    for bad in ("nope", "../config", "<script>alert(1)</script>"):
        code, _, page = s.get("/helptutorial.php?t=" + __import__("urllib.parse").parse.quote(bad))
        check(code == 200 and "The guide" in page and "<script>alert(1)" not in page, f"an unknown topic ({bad[:9]}) is the contents page")


def pages(srv):
    for who, word in (("player1", "playerpass1"), ("admin", "adminpass1")):
        s = Session(srv.base)
        s.login(who, word)
        most, wrong = {}, []
        for p in PAGES + ("index",):
            s.get(f"/{p}.php")
            code, _, body = s.get(f"/{p}.php")
            n = re.search(r"([\d,]+) quer(?:y|ies)", body)
            most[p] = int(n.group(1)) if n else 0
            if code != 200 or re.search(r"Critical Error|<b>(Warning|Notice|Deprecated|Fatal error)</b>", body):
                wrong.append(p)
        over = {p: n for p, n in most.items() if n > QUERIES}
        check(not wrong and all(most.values()), f"{who}: every page loads clean", (wrong, most))
        check(not over, f"{who}: none takes more than {QUERIES} queries (most: {max(most.values())})", over)


def ranks():
    r = php("""$bad = []; foreach ([1, 2, 3, 4] as $u) { $all = api_ranks($u); foreach ($all as $k => $n) { if ((int)$n !== (int)api_rank($u, $k)) { $bad[] = [$u, $k, $n]; } } } echo '@@' . json_encode($bad);""")
    check(r == [], "the ranks read in one query are the ranks read one at a time", r)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8823))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        for part, args in ((balance, ()), (missions, (srv,)), (guide, (srv,)), (pages, (srv,)), (ranks, ())):
            try:
                part(*args)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
