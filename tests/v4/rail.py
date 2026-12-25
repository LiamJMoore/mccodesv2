#!/usr/bin/env python3
"""The Night Mail, through its real pages: the timetable, both sides' plans, a robbery played by two players while a third
watches, one played by nobody at all, and above all that it pays once, and never pays to be on both sides.

    python3 tests/v4/rail.py        (needs a fresh game from tools/dev/setup.php)
"""
import gzip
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
OOPS = re.compile(r"(Fatal error|Warning|Notice|Deprecated|Parse error)</b>:|Uncaught|class='stop'>.*SQL", re.S)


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
    """run a few lines inside the game, as player 2, and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def token(page):
    m = re.search(r"<form action='train\.php.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def text(page):
    m = re.search(r"data-outcome.*?</section>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else ""


def clean():
    """nobody has any business with any train; everybody is well, rich and level 20"""
    for t in ("trains", "bands", "crew", "players"):
        sql(f"DELETE FROM v4_rail_{t}")
    for t in ("v4_chases", "v4_heat", "v4_marks"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO v4_rail_trains (n, plan, result, fate) SELECT FLOOR((UNIX_TIMESTAMP() - 1767225600) / 7200) + k, '', '', 1 FROM (SELECT 0 AS k UNION SELECT 1) AS x")      # residents leave tonight's alone
    sql("DELETE FROM v4_wire WHERE text LIKE '%has been stopped at%'")
    sql("DELETE FROM v4_score_loot WHERE job = 'rail'")
    sql("UPDATE users SET level = 20, exp = 0, money = 1000000, energy = 500, maxenergy = 500, brave = 100, maxbrave = 100, hp = maxhp, jail = 0, hospital = 0, gang = 0 WHERE userid IN (2, 3, 4)")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_rail_now'")


def due():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_rail_due'")


def now_on(n, to, ago=0):
    """the train everybody has planned for is one that left a while ago, and its robbers have just stopped it"""
    sql(f"DELETE FROM v4_rail_trains WHERE n = {to}")
    for t, c in (("trains", "n"), ("bands", "train"), ("crew", "train"), ("players", "train")):
        sql(f"UPDATE v4_rail_{t} SET {c} = {to} WHERE {c} = {n}")
    sql(f"UPDATE v4_rail_bands SET starts = UNIX_TIMESTAMP() - {ago} WHERE train = {to}")
    due()


GUARDS = {"men[e]": 1, "men[r]": 0, "men[1]": 1, "men[2]": 1, "men[3]": 2, "men[4]": 1, "men[5]": 0, "real": 3, "strong": 4, "story": 4, "alarm": "gather", "look": 1}
KIT = [("kit[]", "tele"), ("kit[]", "chains")]

BOOK = r"""
$bad = [];
$code = file_get_contents('engine/mods/RailRun.php');
preg_match_all('/rail_(?:say|alarm)\(\$s, \x27([a-z_]+)\x27/', $code, $m);
$log = rail_words()['log'];
foreach (array_merge($m[1], array_map(fn ($h) => "stop_$h", array_keys(MCC_RAIL_HOWS)), ['got_wages', 'got_bullion', 'got_painting', 'got_prisoner', 'found_wages', 'found_bullion', 'found_painting', 'found_prisoner', 'silent_two', 'leave_quiet', 'leave_loud']) as $k) {
    if (!isset($log[$k]) && $k !== 'blown' && !str_ends_with($k, '_')) { $bad[] = "no words for $k"; }
}
array_walk_recursive($log, function ($v, $k) use (&$bad) { if ($v === '' || preg_match('/[^\x20-\x7e]/', $v)) { $bad[] = "odd: $v"; } });
foreach ($log as $k => $sides) { foreach ($sides as $side => $lines) { if (!$lines) { $bad[] = "empty $k $side"; } } }
foreach (['empty', 'back', 'talked', 'silent', 'silent_two', 'heard_yes', 'heard_no', 'nothing', 'found_wages', 'locked'] as $k) { if (isset($log[$k]['p']) || isset($log[$k]['g'])) { $bad[] = "$k tells"; } }
foreach (['shift', 'look_none'] as $k) { if (isset($log[$k]['p']) || isset($log[$k]['r'])) { $bad[] = "$k tells"; } }
$n = rail_slot();
$cities = count(rail_cities());
for ($i = $n; $i < $n + 60; $i++) {
    $a = rail_times($i); $b = rail_times($i + 1);
    if ($a['to'] !== $b['from'] || $a['from'] === $a['to']) { $bad[] = "leg $i"; }
    if ($a['arr'] >= $b['dep']) { $bad[] = "late $i"; }
    $was = $a['dep'];
    foreach ($a['spots'] as $s) { if ($s['at'] <= $was || $s['at'] >= $a['arr']) { $bad[] = "spots $i"; } $was = $s['at']; }
    if (abs(rail_part($a, $a['arr']) - 1) > .001 || rail_part($a, $a['dep']) > .001) { $bad[] = "part $i"; }
    foreach ([rail_company_plan($i)] as $p) { if (($w = rail_plan_wrong($p, 1, 2)) !== null) { $bad[] = "captain $i: $w"; } }
    $f = rail_fate($i, true);
    if ($f !== null && ($w = rail_band_wrong(rail_residents_plan($i, $f, rail_company_plan($i)))) !== null) { $bad[] = "crew $i: $w"; }
}
echo implode(', ', array_slice($bad, 0, 5)) ?: 'fine';
"""

LEAK = r"""
$bad = [];
for ($i = 0; $i < 300; $i++) {
    $g = rail_company_plan(8000 + $i);
    $b = ['place' => 'junction', 'how' => 'points', 'door' => $i % 5 + 1, 'kit' => ['uniforms', 'torch'], 'aims' => [$i % 5 + 1], 'style' => $i % 2 ? 'quiet' : 'quick', 'spare' => 1];
    $s = rail_run($g, $b, ['cargo' => ['wages', 'bullion', 'painting', 'prisoner'][$i % 4], 'left' => 100, 'hands' => 4, 'down' => 0, 'fog' => false]);
    for ($k = 0; $k < 40 && $s['over'] === ''; $k++) {
        $p = rail_see($s, 'p'); $r = rail_see($s, 'r'); $q = rail_see($s, 'g');
        if ($p['real'] !== null || $r['real'] !== null || isset($p['hands']) || isset($q['hands'])) { $bad[] = 'what'; }
        if (!$s['alarm'] && ($p['at'] || $q['at'] || $q['left'] !== null || $p['clock'] !== null)) { $bad[] = 'where'; }
        foreach ($r['cars'] as $c => $car) { if ($car['men'] !== null && $c !== $s['at'] && !isset($s['heard'][$c])) { $bad[] = 'who'; } }
        if ($s['left'] + $s['bag'] !== 100 || $s['hands'] < 1) { $bad[] = 'sum'; }
        rail_minute($s, rail_think_robber($s, $b), rail_think_guard($s, $g));
    }
    if ($s['over'] === '') { $bad[] = 'endless'; }
    if ($s['over'] === 'away' && $s['left'] + $s['bag'] !== 100) { $bad[] = 'lost'; }
}
echo implode(', ', array_unique($bad)) ?: 'fine';
"""


GONE = r"""
// four more players: 901 and 902 guard, 903 and 904 rob. At each stage somebody is deleted, and then the night goes on.
$set['engine_rail_due'] = '0';
$bad = []; $tried = 0;
$tick = function (int $now) use ($db, &$set): void {
    $set['engine_rail_due'] = '0';
    $db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'engine_rail_due'");
    rail_tick($now);
};
$wipe = function () use ($db): void {
    foreach (['v4_rail_trains', 'v4_rail_bands', 'v4_rail_crew', 'v4_rail_players', 'v4_chases', 'v4_heat'] as $x) { $db->exec("DELETE FROM `$x`"); }
    foreach (['users', 'userstats', 'v3_ledger'] as $x) { $db->exec("DELETE FROM `$x` WHERE `userid` BETWEEN 901 AND 904"); }
    $db->exec('DELETE FROM `gangs` WHERE `gangID` IN (901, 903)');
};
$user = $db->row('SELECT * FROM `users` WHERE `userid` = 2'); $stats = $db->row('SELECT * FROM `userstats` WHERE `userid` = 2');
$gang = ['gangNAME' => 'Rail test', 'gangDESC' => '', 'gangPRESIDENT' => 901, 'gangVICEPRES' => 901];
$who = ['the only robber' => [903], 'both robbers' => [903, 904], 'the leader' => [903], 'the other robber' => [904], 'the captain' => [901], 'the other guard' => [902], 'both guards' => [901, 902], 'the only guard' => [901], 'everybody' => [901, 902, 903, 904], 'the gangs' => []];
foreach ($who as $name => $gone) {
    foreach (['plan', 'waiting', 'run', 'away'] as $stage) {
        $tried++;
        $wipe();
        foreach ([901, 902, 903, 904] as $id) {
            $db->insert('users', ['userid' => $id, 'username' => "gone$id", 'login_name' => "gone$id", 'email' => "gone$id@example.invalid", 'gang' => $id < 903 ? 901 : 903, 'lastip' => '', 'lastip_login' => ''] + $user);
            $db->insert('userstats', ['userid' => $id] + $stats);
        }
        foreach ([901, 903] as $g) { $db->insert('gangs', ['gangID' => $g] + $gang); }
        $n = rail_slot() + 2; $t = rail_times($n); $band = 0;
        $alone = str_contains($name, 'only');
        $said = [rail_guard(901, $n, 'gang'), $alone ? null : rail_guard(902, $n, 'gang'), rail_band(903, $n, 'junction', 'points', 'gang', $band), $alone ? null : rail_band_join(904, $n, $band)];
        if (array_filter($said)) { $bad[] = "$name, $stage: " . implode(' ', array_filter($said)); continue; }
        $db->exec('UPDATE `v4_rail_trains` SET `fate` = 1 WHERE `n` = ?', [$n]);
        $at = $t['spots']['junction']['at'];
        if ($stage === 'waiting') { $tick($t['dep'] + 1); }
        if ($stage === 'run' || $stage === 'away') {
            $tick($at);
            $run = rail_trains([$n])[$n]['bands'][$band]['run'];
            $run = ['bag' => 60, 'left' => 40, 'alarm' => 1, 'clock' => 3, 'hands' => 4, 'over' => ''] + $run;
            $db->exec('UPDATE `v4_rail_bands` SET `run` = ? WHERE `id` = ?', [json_encode($run), $band]);
        }
        if ($stage === 'away') {
            $db->exec("UPDATE `v4_rail_bands` SET `g_move` = 'hold' WHERE `id` = ?", [$band]);      // so that the word to leave is the last one
            rail_do(903, $n, $band, $run['beat'], 'leave');
            if ($db->value('SELECT CONCAT(`state`, `chase` > 0) FROM `v4_rail_bands` WHERE `id` = ?', [$band]) !== 'away1') { $bad[] = "$name: no chase"; }
        }
        foreach ($gone as $id) { $db->exec('DELETE FROM `users` WHERE `userid` = ?', [$id]); $db->exec('DELETE FROM `userstats` WHERE `userid` = ?', [$id]); }
        if ($name === 'the gangs') { $db->exec('DELETE FROM `gangs` WHERE `gangID` IN (901, 903)'); }
        foreach ([901, 902, 903, 904, 4] as $id) { $tt = rail_trains([$n]); rail_live_html($tt[$n], $id, 'x', 0); rail_board_html($tt, $n, rail_me($id)); }
        for ($i = 0; $i < 3; $i++) { $tick($t['arr'] + 7200 + 3600 * $i); }
        $tt = rail_trains([$n])[$n];
        rail_live_html($tt, 4, 'x', 0);
        foreach ($tt['bands'] as $b) { rail_report_html($tt, $b, 4, true); }
        if (!$tt['done'] || $db->value("SELECT 1 FROM `v4_rail_bands` WHERE `state` NOT IN ('done', 'off')") !== null) { $bad[] = "$name, $stage: never settled"; }
        if ($db->value('SELECT 1 FROM `v4_rail_players` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`train` > 0') !== null) { $bad[] = "$name, $stage: somebody is still on it"; }
        foreach ($tt['guards'] as $id => $c) {
            $back = (int)$db->value("SELECT COALESCE(SUM(`delta`), 0) FROM `v3_ledger` WHERE `userid` = ? AND `note` LIKE 'bond returned%'", [$id]);
            $whole = !array_diff($alone ? [903] : [903, 904], $gone);           // nobody left to have robbed it
            if ($back < 1 || $back > $c['bond'] || ($whole && $back !== $c['bond'])) { $bad[] = "$name, $stage: $back back of {$c['bond']}"; }
        }
    }
}
$wipe();
echo $bad ? implode("\n", $bad) : "fine, $tried";
"""


def main():
    check(php(BOOK) == "fine", "the words, the timetable, the captains and the residents' crews are all in order", php(BOOK))
    check(php(LEAK) == "fine", "300 robberies: each ends, adds up, and shows each side only what it knows", php(LEAK))
    odds = subprocess.run(["php", os.path.join(ROOT, "tools", "dev", "rail_odds.php"), "--n=600"], capture_output=True, text=True)
    rows = {m.group(1).strip(): int(m.group(2)) for m in re.finditer(r"^(\S.{23}) +(\d+) +\d+ +\d+ +\d+ +\d+", odds.stdout, re.M)}
    check(odds.returncode == 0 and "It never pays more" in odds.stdout, "guarding a train for a friend to rob gains two accounts nothing, whoever and however many they are", odds.stdout[-900:] + odds.stderr)
    check(rows.get("has not looked", 99) * 3 < rows.get("yard and porter", 0) < rows.get("told everything", 0), "looking first is worth several times more than luck", rows)
    port = int(os.environ.get("MCC_TEST_PORT", "8931"))
    with Server(port) as server:
        p1, p2, p3 = Session(server.base), Session(server.base), Session(server.base)
        check(p1.login("player1", "playerpass1")[0] and p2.login("player2", "playerpass2")[0] and p3.login("player3", "playerpass3")[0], "three players log in")
        many = {2: [], 3: [], 4: []}                    # the same players again in other browsers: requests of one session wait for each other
        for who in (2, 3, 4):
            for _ in range(2):
                many[who].append(Session(server.base))
                many[who][-1].login(f"player{who - 1}", f"playerpass{who - 1}")
        for p in (p1, p2, p3, *many[2], *many[3], *many[4]):
            p.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        clean()
        left = 7200 - (int(time.time()) - 1767225600) % 7200
        time.sleep(left + 1 if left < 30 else 0)       # not across the change of trains
        clean()
        slot = num("SELECT FLOOR((UNIX_TIMESTAMP() - 1767225600) / 7200)")
        n, was = slot + 2, slot - 1

        broke = []

        def post(p, data, at=None):
            page = p.get(f"/train.php?n={at or n}")[2]
            tok = token(page)
            for other in (n, n + 1, n + 2):             # the page offers no form for what it would refuse: take the token from another
                tok = tok or token(p.get(f"/train.php?n={other}")[2])
            pairs = [(k, v) for k, v in (data.items() if isinstance(data, dict) else data)]
            code, _, body = p.get("/train.php", pairs + [("verf", tok)])
            if code != 200:
                broke.append((code, pairs[0]))
            return body

        p1.get("/train.php")
        code, _, page = p1.get("/train.php")
        check(code == 200 and "id='rl'" in page and "Departures" in page and not OOPS.search(page), "the page shows the train and the board", page[-400:])
        q = re.search(r"(\d+) queries", page)
        check(q is None or int(q.group(1)) <= 24, "in 24 queries or fewer", q and q.group(0))
        check(p1.get("/train.php?n=1")[0] == 200 and p1.get("/train.php?n[]=1&band[]=2")[0] == 200 and "Nothing on paper" in p1.get("/train.php?band=999999")[2], "addresses made up by hand are answered politely")

        # ---- the guards
        page = p1.get("/train.php", {"do": "guard", "n": n, "share": "open"})[2]
        check(num("SELECT COUNT(*) FROM v4_rail_crew") == 0, "nothing is signed without a token")
        post(p1, {"do": "guard", "n": n + 50, "share": "open"})
        check(num("SELECT COUNT(*) FROM v4_rail_crew") == 0, "nor for a train that is not on the board")
        toks = [(p, token(p.get(f"/train.php?n={n}")[2])) for p in [p1] + many[2]]
        together([lambda p=p, t=t: p.get("/train.php", {"do": "guard", "n": n, "share": "open", "verf": t}) for p, t in toks])
        check(all(t for _, t in toks) and len({t for _, t in toks}) == 3, "three browsers of one player, each with its own token", [t for _, t in toks])
        bond = num("SELECT bond FROM v4_rail_crew WHERE userid = 2")
        check(bond > 0 and num("SELECT money FROM users WHERE userid = 2") == 1000000 - bond and num("SELECT energy FROM users WHERE userid = 2") == 400, "the contract, asked for from three browsers at once, takes one bond and one night's energy", (bond, sql("SELECT money, energy FROM users WHERE userid = 2")))
        said = text(post(p1, {"do": "guard", "n": n + 1, "share": "none"}, n + 1))
        check("a train already" in said, "one train at a time", said)
        before = one(f"SELECT plan FROM v4_rail_trains WHERE n = {n}")
        for why, change in (("too few men", {"men[3]": 1}), ("four to a post", {"men[3]": 4, "men[1]": 0, "men[2]": 0, "men[e]": 1}), ("a carriage that is not there", {"real": 9}), ("fewer than none", {"men[3]": -1}), ("an order nobody knows", {"alarm": "dance"})):
            post(p1, list({"do": "plan", "n": n, **GUARDS, **change}.items()) + KIT)
            check(one(f"SELECT plan FROM v4_rail_trains WHERE n = {n}") == before, f"orders with {why} are refused")
        post(p1, list({"do": "plan", "n": n, **GUARDS}.items()) + KIT + [("kit[]", "wire")])
        check(one(f"SELECT plan FROM v4_rail_trains WHERE n = {n}") == before, "so is a third thing to bring")
        post(p2, list({"do": "plan", "n": n, **GUARDS}.items()) + KIT)
        check(one(f"SELECT plan FROM v4_rail_trains WHERE n = {n}") == before, "and orders from somebody else")
        page = post(p1, list({"do": "plan", "n": n, **GUARDS}.items()) + KIT)
        check("Done" in text(page) and '"real":3' in one(f"SELECT plan FROM v4_rail_trains WHERE n = {n}"), "good ones are kept", text(page))

        # ---- the robbers
        sql("UPDATE users SET level = 4 WHERE userid = 3")
        band = {"do": "band", "n": n, "place": "junction", "share": "open"}
        check("before level 5" in post(p2, band) or num("SELECT COUNT(*) FROM v4_rail_bands") == 0, "newcomers can only watch")
        sql("UPDATE users SET level = 20, gang = 77 WHERE userid = 3")
        sql("UPDATE users SET gang = 77 WHERE userid = 2")
        said = text(post(p2, band))
        check("an interest in that train" in said and num("SELECT COUNT(*) FROM v4_rail_bands") == 0, "nobody robs a train their own gang guards", said)
        sql("UPDATE users SET gang = 0 WHERE userid IN (2, 3)")
        sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('railtest', 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()), ('railtest', 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
        said = text(post(p2, band))
        check(num("SELECT COUNT(*) FROM v4_rail_bands") == 0 and "Not that train" in said and not re.search(r"device|address|account|browser", said), "nor one guarded from the same machine, and it does not say why", said)
        sql("DELETE FROM v4_marks WHERE mark = 'railtest'")
        ready = [(p, token(p.get(f"/train.php?n={n}")[2])) for p in (p2, p3)]
        together([lambda p=p, t=t: p.get("/train.php", dict(band, verf=t)) for p, t in ready])
        check(num("SELECT COUNT(*) FROM v4_rail_bands WHERE spot = 'junction'") == 1, "two bands reach for one place at the same moment, and one has it")
        lead = num("SELECT leader FROM v4_rail_bands")
        rob, other, watch = (p2, 3, p3) if lead == 3 else (p3, 4, p2)
        check(num(f"SELECT brave FROM users WHERE userid = {lead}") == 70 and num(f"SELECT brave FROM users WHERE userid = {7 - lead}") == 100, "and only they paid for it")
        page = watch.get(f"/train.php?n={n}")[2] + p1.get(f"/train.php?n={n}")[2]
        check("junction, at" not in page and "means to be at" not in page, "nobody else is told that anybody is waiting")
        for what in ("yard", "porter", "box"):
            post(rob, {"do": "look", "n": n, "what": what})
        check(num("SELECT JSON_LENGTH(looks) FROM v4_rail_bands") == 2, "two looks, and not three")
        page = rob.get(f"/train.php?n={n}")[2]
        check("Right 60 times in 100" in page or "Right 80 times in 100" in page, "it says how often a scout is right")
        plan = one("SELECT plan FROM v4_rail_bands")
        post(rob, {"do": "bandplan", "n": n, "how": "wait", "door": 3, "aim[]": 3, "style": "quiet", "spare": 1, "kit[]": "uniforms"})
        check(one("SELECT plan FROM v4_rail_bands") == plan, "a plan that cannot be done there is refused")
        post(rob, [("do", "bandplan"), ("n", n), ("how", "points"), ("door", 3), ("aim[]", 3), ("aim[]", 4), ("style", "quiet"), ("spare", 1), ("kit[]", "uniforms"), ("kit[]", "torch")])
        check('"aims":[3,4]' in one("SELECT plan FROM v4_rail_bands"), "a good one is kept")

        # ---- it is stopped, and played by both sides while somebody watches
        now_on(n, was)
        live = watch.get("/live.php?s=x&k=rail&r=-1")
        rev = num("SELECT conf_value FROM settings WHERE conf_name = 'engine_rail_rev'")
        together([lambda p=p: p.get("/train.php") for p in (p1, rob, watch, watch)])
        bid = num("SELECT id FROM v4_rail_bands")
        check(one("SELECT state FROM v4_rail_bands") == "run" and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%has been stopped at%' AND at > UNIX_TIMESTAMP() - 60") == 1, "it is stopped once, however many are looking", sql("SELECT state FROM v4_rail_bands"))
        check(num("SELECT conf_value FROM settings WHERE conf_name = 'engine_rail_rev'") > rev and '"' in live[2], "and pages that follow it are told")
        sig = re.search(r'"sig":"(\w+)"', watch.get("/live.php?s=x")[2]).group(1)
        said = watch.get(f"/live.php?s={sig}&k=rail&r=-1")[2]
        check('"rev":' in said, "the live channel says that something has moved", said)
        check('"rev"' not in watch.get(f"/live.php?s={sig}&k=rail'%20OR%201&r=1")[2], "and will not be asked for anything else")
        pr, pg, pw = rob.get("/train.php")[2], p1.get("/train.php")[2], watch.get("/train.php")[2]
        many_q = [int(m.group(1)) for m in (re.search(r"(\d+) queries", x) for x in (pr, pg, pw)) if m]
        check(all(k <= 24 for k in many_q), "and each of the three views takes 24 queries or fewer", many_q)
        check(max(len(gzip.compress(x.encode("latin-1", "replace"))) for x in (pr, pg, pw)) <= 24 * 1024 and all(len(gzip.compress(open(os.path.join(ROOT, f), "rb").read())) <= 9 * 1024 for f in ("css/page/train.css", "js/page/train.js")), "and 24 KB or less, its own style and script 9 KB or less each")
        check("You are on it" in pr and "rl-moves" in pr, "the robbers can say what to do")
        check("Your train" in pg and "rl-moves" in pg and "In the bags" not in pg, "so can the guards, who are not told what is in the bags")
        check("from the road" in pw and "rl-moves" not in pw and "In the bags" not in pw and "rl-r" not in pw, "whoever watches sees the outside of it")
        check(any("has been stopped at" in p.get("/index.php")[2] for p in (watch,)), "the skyline says so while it lasts")
        beat = {"do": "move", "n": was, "band": bid, "beat": 0}
        t3 = token(p3.get(f"/train.php?n={n}")[2]) or token(p3.get("/train.php")[2])
        watch.get("/train.php", dict(beat, key="open", verf=token(watch.get(f"/train.php?n={n + 1}")[2])))
        rob.get("/train.php", dict(beat, key="load", verf=token(pr)))
        rob.get("/train.php", dict(beat, key="open", beat=7, verf=token(rob.get("/train.php")[2])))
        check(one("SELECT CONCAT(r_move, g_move) FROM v4_rail_bands") == "", "a stranger, a thing that cannot be done, and a minute that is not now: nothing comes of any of them", one("SELECT CONCAT(r_move, g_move) FROM v4_rail_bands"))
        toks = [(p, token(p.get("/train.php")[2])) for p in [rob] + many[lead]]
        together([lambda p=p, t=t, k=k: p.get("/train.php", dict(beat, key=k, verf=t)) for (p, t), k in zip(toks, ("listen", "go2", "go4"))])
        check(num("SELECT JSON_EXTRACT(run, '$.beat') FROM v4_rail_bands") == 0 and one("SELECT r_move FROM v4_rail_bands") != "", "three orders at once: one is given, and the minute waits for the other side")
        check("They are doing it" in rob.get("/train.php")[2] and "The word has been given" not in p1.get("/train.php")[2], "the guards are not told that it has been")
        p1.get("/train.php", dict(beat, key="hold", verf=token(p1.get("/train.php")[2])))
        check(num("SELECT JSON_EXTRACT(run, '$.beat') FROM v4_rail_bands") == 1, "when both have spoken the minute is over")
        # leave with whatever there is: make it a loud night with 60 percent in the bags, and then off
        sql("UPDATE v4_rail_bands SET run = JSON_SET(run, '$.bag', 60, '$.left', 40, '$.alarm', 0, '$.at', 3, '$.hands', 4, '$.clock', 5, '$.lost', 0, '$.cargo', 'bullion')")
        paid = lambda u: num(f"SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE userid = {u} AND wallet = 'money' AND page = 'train.php' AND note <> ''")      # an achievement's own reward has no note
        cash = {u: paid(u) for u in (2, lead)}
        cargo = php(f"echo rail_times({was})['cargo'];")
        move = dict(beat, beat=1)
        p1.get("/train.php", dict(move, key="hold", verf=token(p1.get("/train.php")[2])))
        toks = [(p, token(p.get("/train.php")[2])) for p in [rob] + many[lead]]
        together([lambda p=p, t=t: p.get("/train.php", dict(move, key="leave", verf=t)) for p, t in toks])
        due()
        together([lambda p=p: p.get("/train.php") for p in (p1, rob, watch, watch)])
        took = num(f"SELECT paid FROM v4_rail_crew WHERE userid = {lead}")
        got = paid(lead) - cash[lead]
        bags = num(f"SELECT COALESCE(SUM(worth), 0) FROM v4_score_loot WHERE userid = {lead} AND job = 'rail'")
        check(one("SELECT state FROM v4_rail_bands") == "done" and took > 0 and got + bags == took and (bags > 0) == (cargo in ("bullion", "painting")), f"off with 60 percent of the {cargo}: paid once", (one("SELECT state FROM v4_rail_bands"), took, got, bags))
        whole = int(php("echo rail_fee(20);"))
        back = paid(2) - cash[2]
        fee = num("SELECT paid FROM v4_rail_crew WHERE userid = 2")
        check(one(f"SELECT state FROM v4_rail_trains WHERE n = {was}") == "done" and back == bond * 40 // 100 + whole * 40 // 100 and fee == back - bond, "the guard gets 40 percent of the bond and of the fee, once", (bond, back, fee))
        check(took + (back - bond) <= whole, "between them the two have no more than the fee for bringing it in", (took, back, bond, whole))
        check(num("SELECT COUNT(*) FROM v4_rail_players WHERE train > 0") == 0 and num("SELECT COUNT(*) FROM v4_rail_players WHERE free_at > UNIX_TIMESTAMP()") == 2, "both are free, and have had their train for today")
        report = watch.get(f"/train.php?band={bid}")[2]
        name = {3: "player2", 4: "player3"}[lead]
        check("Minute by minute" in report and "Persons unknown" in report and name not in report.split("rl-story")[1], "the report is there for everybody, and does not name who was never named", report[:200])
        check("Nobody has your name" in rob.get(f"/train.php?band={bid}")[2], "they are told that it does not")
        check("train for today" in post(rob, {"do": "band", "n": n, "place": "water", "share": "none"}) or num("SELECT COUNT(*) FROM v4_rail_bands") == 1, "nobody robs two in a day")
        php(f"$db->insert('v4_score_loot', ['userid' => {lead}, 'once' => 'rail:test', 'job' => 'rail', 'name' => 'Bars, filed smooth', 'sort' => 'metal', 'worth' => 1000, 'got' => time()]);")
        page = rob.get("/score.php?see=take")[2]
        check("The Night Mail" in page and "Bars, filed smooth" in page and not OOPS.search(page), "the fence knows where gold comes from")

        # ---- nobody there at all
        clean()
        post(p1, {"do": "guard", "n": n, "share": "none"})
        post(p2, {"do": "band", "n": n, "place": "water", "share": "none"})
        now_on(n, was, 1500)
        together([lambda p=p: p.get("/index.php") for p in (p1, p2, p3)])
        r = sql("SELECT state, JSON_EXTRACT(run, '$.over'), chase FROM v4_rail_bands")
        check(r and r[0][0] == "done" and num(f"SELECT COUNT(*) FROM v4_rail_trains WHERE n = {was} AND state = 'done'") == 1, "with nobody there it plays itself out by what they ordered, from any page", r)
        check(num("SELECT chase FROM v4_rail_bands") == 0, "and nobody who is away is put behind a wheel")
        check(1000000 - num("SELECT bond FROM v4_rail_crew WHERE userid = 2") <= num("SELECT money FROM users WHERE userid = 2"), "the guard loses the bond at the most")

        # ---- the chase
        clean()
        php(f"$db->insert('v4_rail_trains', ['n' => {was}, 'captain' => 0, 'plan' => '', 'result' => '', 'fate' => 1]);"
            "$s = rail_run(rail_company_plan(%d), $p = ['place' => 'junction', 'how' => 'points', 'door' => 1, 'kit' => ['uniforms', 'torch'], 'aims' => [1], 'style' => 'quiet', 'spare' => 1], ['cargo' => 'wages', 'left' => 100, 'hands' => 4, 'down' => 0, 'fog' => false]);" % was +
            "$s = ['bag' => 100, 'left' => 0, 'alarm' => 1, 'clock' => 3, 'over' => '', 'hands' => 4, 'at' => 1, 'beat' => 2] + $s;"
            f"$b = $db->insert('v4_rail_bands', ['train' => {was}, 'spot' => 'junction', 'place' => 'junction', 'leader' => 3, 'plan' => json_encode($p), 'looks' => '[]', 'state' => 'run', 'run' => json_encode($s), 'result' => '', 'starts' => time() - 60, 'since' => time(), 'due' => time() + 45]);"
            f"$db->insert('v4_rail_crew', ['train' => {was}, 'userid' => 3, 'side' => 'r', 'band' => $b, 'level' => 20, 'joined' => 1]); $db->insert('v4_rail_players', ['userid' => 3, 'train' => {was}]); echo rail_do(3, {was}, $b, 2, 'leave');")
        ch = num("SELECT chase FROM v4_rail_bands")
        check(ch > 0 and one("SELECT state FROM v4_rail_bands") == "away" and "They are behind you" in p2.get("/train.php")[2], "leave with the whistle going, and they are behind you", sql("SELECT state, chase FROM v4_rail_bands"))
        check(num("SELECT COUNT(*) FROM v4_rail_crew WHERE paid > 0") == 0, "nothing is shared out on the road")
        sql(f"UPDATE v4_chases SET state = 'scrape' WHERE id = {ch}")
        due()
        together([lambda p=p: p.get("/train.php") for p in (p1, p2, p3)])
        full = num(f"SELECT paid FROM v4_rail_crew WHERE userid = 3")
        cargo = php(f"echo rail_times({was})['cargo'];")
        check(one("SELECT state FROM v4_rail_bands") == "done" and num("SELECT lose FROM v4_rail_bands") == 20 and full == int(php(f"echo rail_take(20, '{cargo}', 100, 20, 0, 1, 0, false);")), "a scrape costs a fifth of it, and it is shared out once", (full, sql("SELECT state, lose FROM v4_rail_bands")))

        # ---- residents, by themselves
        clean()
        k = int(php(f"for ($i = {was - 1}; $i > 1; $i--) {{ if (rail_fate($i, false) !== null) {{ echo $i; break; }} }}"))
        sql(f"INSERT INTO v4_rail_trains (n, plan, result) VALUES ({k}, '', '')")
        due()
        p3.get("/train.php")
        r = sql(f"SELECT state, name, leader FROM v4_rail_bands WHERE train = {k}")
        check(r and r[0][0] == "done" and "(residents)" in r[0][1] and r[0][2] == "0", "residents rob the company's trains by themselves, and are called what they are", r)

        # ---- one gang, or one machine, and the four places
        clean()
        sql("UPDATE users SET gang = 77 WHERE userid IN (3, 4)")
        post(p2, {"do": "band", "n": n, "place": "junction", "share": "none"})
        said = text(post(p3, {"do": "band", "n": n, "place": "water", "share": "none"}))
        check(num("SELECT COUNT(*) FROM v4_rail_bands") == 1 and "Somebody of yours" in said, "one gang waits at one place, and leaves the others to others", said)
        sql("UPDATE users SET gang = 0 WHERE userid IN (3, 4)")
        sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('railtest', 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()), ('railtest', 4, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())")
        said = text(post(p3, {"do": "band", "n": n, "place": "water", "share": "none"}))
        check(num("SELECT COUNT(*) FROM v4_rail_bands") == 1 and "Not that train" in said, "so does whoever plays from one machine", said)
        sql("DELETE FROM v4_marks WHERE mark = 'railtest'")
        post(p3, {"do": "band", "n": n, "place": "water", "share": "none"})
        check(num("SELECT COUNT(*) FROM v4_rail_bands") == 2, "and two who have nothing to do with each other can wait for one train")

        # ---- people who are deleted, and a train that will not go
        clean()
        said = php(GONE)
        check(said == "fine, 40", "anybody deleted, at any stage: the night ends, everybody is free, and the bonds go back", said)
        clean()
        sql(f"INSERT INTO v4_rail_trains (n, plan, result) VALUES ({k}, '', '')")
        sql(f"INSERT INTO v4_rail_trains (n, plan, result, fate) VALUES ({k + 1}, '', '', 1)")
        for place in ("bridge", "tunnel", "water", "junction"):      # places that were never given back: whoever comes next cannot be written down
            sql(f"INSERT INTO v4_rail_bands (train, spot, place, plan, looks, state, run, result, starts) VALUES ({k}, '{place}', '{place}', '', '', 'off', '', '', 1)")
        due()
        code, _, page = p3.get("/train.php")
        wait = num("SELECT conf_value - UNIX_TIMESTAMP() FROM settings WHERE conf_name = 'engine_rail_due'")
        # the line looks again when a train leaves or comes in, if that is sooner: every two hours, thirty-five minutes past and five to
        leaves = num("SELECT conf_value FROM settings WHERE conf_name = 'engine_rail_due'") % 7200 in (2100, 6900)
        check(code == 200 and "Departures" in page and one(f"SELECT state FROM v4_rail_trains WHERE n = {k}") == "open" and one(f"SELECT state FROM v4_rail_trains WHERE n = {k + 1}") == "done", "one train that will not go stops neither the page nor the next train", (code, sql("SELECT n, state FROM v4_rail_trains")))
        check((wait > 60 or leaves) and one(f"SELECT COUNT(*) FROM v4_faults WHERE what LIKE 'The Night Mail, train {k}: 1062%'") == "1", "staff can read what is wrong with it, and it is left alone for a while", wait)
        clean()

        # ---- the page on its own, and shut
        sql("UPDATE users SET fedjail = 1 WHERE userid = 4")
        codes = p3.get("/train.php")[0], p3.get(f"/train_live.php?n={slot}&rev=-1")[0]
        sql("UPDATE users SET fedjail = 0 WHERE userid = 4")
        check(codes == (403, 403), "nobody watches trains from federal jail, on either page", codes)
        rev = num("SELECT conf_value FROM settings WHERE conf_name = 'engine_rail_rev'")
        sql("UPDATE settings SET conf_value = UNIX_TIMESTAMP() + 900 WHERE conf_name = 'engine_rail_due'")
        code, _, body = p3.get(f"/train_live.php?n={slot}&rev={rev}")
        check(code == 204 and body == "", "nothing has happened, and it says nothing", (code, body[:100]))
        code, _, body = p3.get(f"/train_live.php?n={slot}&rev=-1")
        check(code == 200 and body.startswith("<section id='rl'") and "<html" not in body and not OOPS.search(body), "something has, and it sends the train and no more", body[:200])
        check(Session(server.base).get(f"/train_live.php?n={slot}")[0] == 401 and p3.get("/train_live.php?n=5")[0] == 404, "not to strangers, and not every train there ever was")
        had = one("SELECT conf_value FROM settings WHERE conf_name = 'city_off'")
        sql("DELETE FROM settings WHERE conf_name = 'city_off'")
        sql("INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('city_off', 'train', 'string')")
        check("id='rl'" not in p3.get("/train.php")[2] and p3.get(f"/train_live.php?n={slot}&rev=-1")[0] == 403, "the staff can shut the line, and then it is shut everywhere")
        sql("DELETE FROM settings WHERE conf_name = 'city_off'")
        if had is not None:
            sql(f"INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('city_off', '{had}', 'string')")
        clean()
    sql("DELETE FROM v4_faults WHERE what LIKE 'The Night Mail, train %: 1062%'")         # the one broken on purpose above
    log = re.sub(r"LMCodes fault \w+ on \S+ The Night Mail, train \d+: 1062", "", open(os.path.join(ROOT, ".smoke-server.log")).read())
    check(not re.search(r"PHP (Fatal|Warning|Notice|Deprecated)|LMCodes (fault|notice)", log) and not broke, "and PHP had nothing to complain about", "\n".join([str(broke)] + re.findall(r"(?:PHP (?:Fatal|Warning|Notice|Deprecated)|LMCodes (?:fault|notice)).*", log)[:4]))
    print("\nEverything passed." if not failed else f"\n{failed} FAILED")
    return 1 if failed else 0


sys.exit(main())
