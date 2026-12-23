#!/usr/bin/env python3
"""A street life for each city, and what is on in every city today: engine/streets/city-*.php, v4_street_faces, engine/mods/CityToday.php.

    MCC_TEST_PORT=8871 python3 tests/v4/up_streets.py        (needs a fresh game from tools/dev/setup.php)

The clock is given to whatever is asked about time, and an encounter is put in front of the player, so nothing here depends on the day or on luck.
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

# the cities the game comes with; a fresh game without --world has only some of them
CITIES = ["Harrow Cross", "Saltgate", "Vesper", "Cinderford", "Highmere", "Port Meridian", "Skerrin", "Saint Orrin", "Slagworth", "Aldervane", "Carrow", "Halcyon Sound", "Quillon", "Zero Halt"]
LEVELS = [1, 3, 8, 14, 22, 35, 28, 42, 50, 58, 67, 76, 86, 97]
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"))
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(float(r[0][0] or 0)) if r else 0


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
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, encoding="latin-1", cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def token(page):
    m = re.search(r"<form action='streets.php'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def queries(page):
    m = re.search(r"(\d+) queries", page)
    return int(m.group(1)) if m else 999


def before(enc, city, district="market", memory="{}", steps=20, took=0):
    """put an encounter (or nobody) in front of the player"""
    sql(f"UPDATE users SET level = 60, money = 100000, energy = 100, maxenergy = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, location = {city} WHERE userid = 2")
    sql("DELETE FROM v4_streets WHERE userid = 2")
    sql(f"INSERT INTO v4_streets (userid, district, enc, city, seq, day, took, steps, seen, memory) VALUES (2, '{district}', '{enc}', {city}, 5, CURDATE(), {took}, {steps}, '[]', '{memory}')")


BOOK = r"""
const NAMES = '%s';
$bad = [];
$names = array_map('trim', explode('|', NAMES));
$lines = [];
for ($c = 1; $c <= MCC_STREETS_CITIES; $c++) {
    $t = streets_town($c);
    $own = array_filter(streets_book(), fn ($e) => isset($e['face']) && $e['city'] === (string)$c);
    $covered = $told = [];
    if (count($own) < 8 || count($t['faces']) !== 5 || array_keys($t['places']) !== array_keys(MCC_STREETS_DISTRICTS)) { $bad[] = "$c: shape"; }
    foreach ($t['places'] as $k => $p) {
        if ($p === MCC_STREETS_DISTRICTS[$k] || in_array($p, $lines, true)) { $bad[] = "$c $k: not its own words"; }
        $lines[] = $p;
    }
    foreach ($t['faces'] as $k => $f) {
        if (!$f['at'] || strlen($k) > 10 || street_figure($f['fig']) === '' || $f['is'] === '') { $bad[] = "$c: $k"; }
        if (isset(MCC_STREET_FACES[$c][$k]) && !isset(MCC_STREET_PROPS[MCC_STREET_FACES[$c][$k][2]])) { $bad[] = "$c: $k carries nothing"; }
    }
    foreach ($own as $id => $e) {
        if (strlen($id) > 16 || !str_starts_with($id, "c{$c}_") || !isset($t['faces'][$e['face']])) { $bad[] = $id; }
        if (!isset($e['mem'])) { foreach ($e['at'] as $d) { $covered[$d] = true; } }
        foreach (isset($e['mem']) ? [strtok($e['mem'], ':')] : [] as $m) { $told[$m] = true; }
        $all = $e['title'] . ' ' . $e['text'];
        foreach ($e['ways'] as $w) { $all .= ' ' . $w['label'] . ' ' . $w['win'] . ' ' . $w['lose']; }
        foreach ($names as $n) { if (str_contains($all, $n)) { $bad[] = "$id names $n"; } }
        if (preg_match('/[^\x20-\x7E]|--|!!/', $all)) { $bad[] = "$id: characters"; }
        // what is remembered is the city's own, and everything that waits for a memory can come about
        foreach ($e['ways'] as $w) { foreach ([$w['f2'], $w['f3']] as $f) { if (isset(streets_effects($f)['f']) && !str_starts_with(streets_effects($f)['f'][0], "c$c")) { $bad[] = "$id: memory"; } } }
        if (isset($e['mem'])) {
            [$m, $v] = explode(':', $e['mem']);
            $made = false;
            foreach ($own as $o) { foreach ($o['ways'] as $w) { foreach ([$w['f2'], $w['f3']] as $f) { $made = $made || (streets_effects($f)['f'] ?? []) === [$m, $v]; } } }
            if (!$made) { $bad[] = "$id: nobody can get there"; }
        }
    }
    if (count($covered) !== 6) { $bad[] = "$c: nobody of its own in " . implode(', ', array_diff(array_keys(MCC_STREETS_DISTRICTS), array_keys($covered))); }
}
echo $bad ? implode("\n", $bad) : 'fine';
""".replace("%s", "|".join(CITIES))

# what a walk is worth: the best way open to anybody, each encounter as likely as it is drawn, with a city's own people and without
MONEY = r"""
$out = [];
$worth = function (array $e): float {
    $top = null;
    foreach ($e['ways'] as $w) {
        if (!$w['need']) { $x = streets_worth($w); if ($top === null || $x['all'] > $top['all']) { $top = $x; } }
    }
    return $top['money'];
};
for ($c = 1; $c <= MCC_STREETS_CITIES; $c++) {
    $sum = [[0, 0], [0, 0]];
    foreach (array_keys(MCC_STREETS_DISTRICTS) as $d) {
        $about = ['level' => 20, 'heat' => 1, 'wx' => [], 'phase' => 'day', 'city' => [...streets_traits($c), (string)$c], 'memory' => [], 'steps' => 0, 'contacts' => [], 'has' => array_fill_keys(['car', 'weapon', 'armour', 'gang', 'food', 'cash'], true)];
        foreach (streets_book() as $e) {
            if (streets_fits($e, $d, $about)) {
                foreach (isset($e['face']) ? [0] : [0, 1] as $i) { $sum[$i][0] += streets_weight($e) * $worth($e); $sum[$i][1] += streets_weight($e); }
            }
        }
    }
    $own = array_map($worth, array_filter(streets_book(), fn ($e) => isset($e['face']) && $e['city'] === (string)$c));
    $out[] = [$c, round($sum[0][0] / $sum[0][1], 3), round($sum[1][0] / $sum[1][1], 3), round(array_sum($own) / count($own), 3)];
}
echo json_encode($out);
"""

WHERE = r"""
$about = fn (int $city, array $memory, int $steps = 20): array => ['level' => 60, 'heat' => 0, 'wx' => [], 'phase' => 'night', 'city' => [...streets_traits($city), (string)$city], 'memory' => $memory, 'steps' => $steps, 'contacts' => [], 'has' => array_fill_keys(['car', 'weapon', 'armour', 'gang', 'food', 'cash'], true)];
$b = streets_book();
$bad = [];
foreach ($b as $id => $e) {
    if (!isset($e['face'])) { continue; }
    $m = isset($e['mem']) ? explode(':', $e['mem']) : null;
    foreach ([1, 2, 5, 9, 14, 15, 99] as $c) {
        $d = $e['at'][0] === 'any' ? 'docks' : $e['at'][0];
        $a = $about($c, $m ? [$m[0] => [$m[1], 1, (int)$e['city']]] : []);
        $a['phase'] = $e['by'][0] ?? 'night';
        if (streets_fits($e, $d, $a) !== ((string)$c === $e['city'])) { $bad[] = "$id in $c"; }
    }
}
$old = array_key_first(array_filter($b, fn ($e) => isset($e['mem']) && !isset($e['face']) && !isset($e['by']) && !isset($e['wx']) && !isset($e['heat']) && !isset($e['city']) && !isset($e['need'])));
[$m, $v] = explode(':', $b[$old]['mem']);
$d = $b[$old]['at'][0] === 'any' ? 'docks' : $b[$old]['at'][0];
$f = fn (int $city, array $kept): string => streets_fits($b[$old], $d, $about($city, [$m => $kept])) ? 'y' : 'n';
echo $bad ? implode(', ', $bad) : 'fine', ' ', $f(1, [$v, 1]), $f(9, [$v, 1]), $f(9, [$v, 1, 9]), $f(1, [$v, 1, 9]), $f(9, [$v, 19, 9]);
"""


def streets(base, s):
    print("A street life for each city")
    r = php(BOOK)
    check(r == "fine", "fourteen cities have six districts in their own words, five faces and eight encounters or more, in every district, and no line names a city", r)
    r = php(MONEY)
    rows = json.loads(r) if r.startswith("[") else []
    check(len(rows) == 14 and all(abs(a - b) <= 0.05 for _, a, b, _ in rows) and all(0.8 <= own <= 1.0 for *_, own in rows), "a walk is worth what it was: within a twentieth of a unit in every city", r)
    r = php(WHERE)
    check(r == "fine yyynn", "a city's own are met there and nowhere else; what was done before cities were kept still counts anywhere, and what is done now counts where it was done", r)
    r = php("$n = 0; for ($i = 0; $i < 60; $i++) { foreach (['yard', 'strip'] as $d) { $id = streets_draw($d, streets_about(['location' => 15] + streets_player(2), streets_state(2)), []); $n += isset(streets_book()[$id]['face']) ? 1 : 0; } }"
            " echo $n, streets_town(15) === ['places' => MCC_STREETS_DISTRICTS, 'faces' => []] ? ' same' : ' changed';")
    check(r == "0 same", "a city the owner has added keeps the words and the encounters it had", r)

    r = php(GONE)
    check(r == "yny all []", "business left in a city that is gone can be finished anywhere, everybody who is waiting is found, and a damaged memory is nobody", r)

    # one of them, with the page open eight times
    crowd = [Session(base) for _ in range(8)]
    [c.login("player1", "playerpass1") for c in crowd]
    sql("DELETE FROM v4_street_faces")
    before("c9_shaft", 9, "yard")
    page = s.get("/streets.php")[2]
    check("The Pit Top" in page and "The Yard</small>" in page and "Down since Monday" in page, "the plate has the city's own name for the district, and the usual one under it")
    ways = [("c", c, token(c.get("/streets.php")[2])) for c in crowd]
    money = num("SELECT money FROM users WHERE userid = 2")
    out = together([lambda w=w: w[1].get("/streets.php", {"verf": w[2], "do": "choose", "seq": 5, "way": w[0]})[2] for w in ways])
    told = [p for p in out if "You know Eleven-Foot Mott now." in p]
    got = num("SELECT money FROM users WHERE userid = 2") - money
    took = num("SELECT took FROM v4_streets WHERE userid = 2")
    check(len(told) == 1 and num("SELECT COUNT(*) FROM v4_street_faces WHERE userid = 2 AND city = 9 AND face = 'shaft'") == 1, "eight answers at once: one is heard, and you know him once", len(told))
    check(took > 0 and took <= got <= took * 2, "and one is paid", (took, got))
    before("c9_shaft", 9, "yard", took=1000)
    page = s.get("/streets.php", {"verf": token(s.get("/streets.php")[2]), "do": "choose", "seq": 5, "way": "c"})[2]
    check("You know Eleven-Foot Mott now" not in page and "You know 1 of 5." in page and num("SELECT COUNT(*) FROM v4_street_faces") == 1, "meeting him again is not meeting him for the first time")
    row = page.split("<section class='faces'>")[1].split("</section>")[0]
    check(row.count("<li class='met'>") == 1 and row.count("<li class='not'>") == 4 and "Eleven-Foot Mott" in row and "Dilys Pugh" not in row and "Mr Crabbe" not in row, "the page shows who you know, and does not name who you do not")

    # the cap on a day holds here too
    cap = int(php("echo (int)(streets_unit(60) * MCC_STREETS_DAY);"))
    before("c9_shaft", 9, "yard", took=cap)
    money = num("SELECT money FROM users WHERE userid = 2")
    page = s.get("/streets.php", {"verf": token(s.get("/streets.php")[2]), "do": "choose", "seq": 5, "way": "c"})[2]
    check(num("SELECT money FROM users WHERE userid = 2") == money and "all the money these streets have for you today" in page, "nobody pays more than the streets have in a day")

    # what is remembered, and where
    before("c9_ferret", 9, "back")
    s.get("/streets.php", {"verf": token(s.get("/streets.php")[2]), "do": "choose", "seq": 5, "way": "a"})
    kept = json.loads(sql("SELECT memory FROM v4_streets WHERE userid = 2")[0][0])
    check(kept == {"c9ferret": ["bag", 20, 9]}, "what you did is kept with the city you did it in", kept)
    check("Has more to say to you" in s.get("/streets.php")[2], "and the page says that she has not finished with you")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    page = s.get("/streets.php?at=docks")[2]
    check("Cold Wharf" in page and "Has more to say to you" not in page and "Nan Tully" not in page and "Nobody out here knows you yet" in page, "in another city there are other streets, and she is not in them")

    # two walks at once
    before("", 9, "yard")
    toks = [(c, token(c.get("/streets.php")[2])) for c in crowd]
    together([lambda c=c, t=t: c.get("/streets.php", {"verf": t, "do": "walk", "at": "yard"})[0] for c, t in toks])
    check(num("SELECT seq FROM v4_streets WHERE userid = 2") == 6 and num("SELECT steps FROM v4_streets WHERE userid = 2") == 21 and num("SELECT energy FROM users WHERE userid = 2") >= 91, "eight walks at once are one walk")

    # memory that is damaged, and a page that asks for little
    before("", 9, "yard", memory='{"news":["knew",3],"c9ferret":["bag",3,9]}')
    page = s.get("/streets.php")[2]
    check("Fatal" not in page and "Warning:" not in page and queries(page) <= 24, "the page is drawn in 24 queries or fewer, old memories and all", queries(page))


GATHER = r"""
// a week and a day, every three hours: what is said is so, and nothing is said about something that is over
$bad = [];
$seen = [];
$from = strtotime('2027-03-05 01:30:00 UTC');
for ($now = $from; $now < $from + 8 * 86400; $now += 10800) {
    $news = today_gather($now);
    foreach ($news as $l) {
        if ($l['until'] <= $now || !isset(city_names()[$l['c']]) || !city_page_exists($l['h']) || preg_match('/[^\x20-\x7E]/', $l['t']) || strlen(html_entity_decode($l['t'])) > 90) { $bad[] = "$now: " . json_encode($l); }
        if ($l['from'] <= $now) { $seen[preg_replace('/(Racing from|Racing now|A big night|Boxing|The best price|due in|trading post).*|.*?(due in|trading post).*/', '$1$2', $l['t'])] = true; }
    }
    $slot = track_slot_at($now);
    $on = $now < track_slot_starts($slot) + (MCC_TRACK_RACES - 1) * MCC_TRACK_GAP;
    $said = array_values(array_filter($news, fn ($l) => $l['from'] <= $now && str_starts_with($l['t'], 'Racing now')));
    // what is on the shelves of a city is not said to be coming in there as well
    $open = array_filter($news, fn ($l) => str_contains($l['t'], ' at the trading post until '));
    foreach ($open as $l) { foreach ($news as $o) { if ($o['c'] === $l['c'] && str_starts_with($o['t'], strstr($l['t'], ' at the trading post until ', true) . ' due in')) { $bad[] = "$now: twice, " . $o['t']; } } }
    if (count($said) !== (int)$on || ($on && $said[0]['c'] !== track_slot_city($slot))) { $bad[] = "$now: the races"; }
    foreach (corner_ahead(1, $now) as $c) {
        if ($c['opens'] > $now && $c['opens'] - $now < 3600 && !array_filter($news, fn ($l) => $l['c'] === $c['city'] && $l['h'] === 'corner.php?do=nights' && $l['from'] <= $now)) { $bad[] = "$now: the boxing"; }
    }
}
ksort($seen);
echo $bad ? implode("\n", array_slice($bad, 0, 4)) : 'fine', ' ', count(array_intersect(['A big night', 'Boxing', 'Racing from', 'Racing now', 'The best price', 'due in', 'trading post'], array_keys($seen)));
"""

GANGS = r"""
$now = strtotime('2027-03-05 12:00:00 UTC');
$db->run('DELETE FROM v4_sieges'); $db->run('DELETE FROM v3_turf'); $db->run('DELETE FROM v4_wanted');
$week = turf_week($now);
$db->run("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (71, 'Reds &amp; Co', '', 100, 2, 2, 5, ''), (72, 'Bl\xFCes', '', 100, 3, 3, 5, '')");
$db->run('INSERT INTO v3_turf (city, gang, week, points) VALUES (2, 72, ?, 40), (2, 71, ?, 40), (2, 73, ?, 90), (3, 71, ?, 9), (4, 72, ?, 11)', [$week, $week, $week, $week, turf_week($now - 7 * 86400)]);
$s = fn (int $id, int $city, string $state, int $at, string $b) => $db->insert('v4_sieges', ['id' => $id, 'precinct' => $city * 10, 'city' => $city, 'a' => 71, 'a_name' => 'Reds &amp; Co', 'b_name' => $b, 'called' => $now, 'starts' => $at, 'state' => $state, 'next_at' => $at, 'seed' => 1, 'a_plan' => '', 'b_plan' => '', 'night' => '']);
$s(901, 5, 'on', $now - 60, "Bl\xFCes"); $s(902, 6, 'called', $now + 7200, ''); $s(903, 7, 'called', $now + 3 * 86400, ''); $s(904, 8, 'over', $now - 60, '');
$db->run("INSERT INTO v4_wanted (id, villain, city, health, maxhealth, status, began, ends) VALUES (901, ?, 9, 1, 1, 'fallen', 1, ?), (902, ?, 10, 1, 1, 'open', 1, ?)", [array_key_first(MCC_WANTED), $now + 999, array_key_first(MCC_WANTED), $now + 999]);
$asked = $db->num_queries;
$out = [];
foreach (today_gather($now) as $l) { if (in_array(strtok($l['h'], '?'), ['siege.php', 'turf.php', 'wanted.php'], true)) { $out[$l['c']][] = $l['t']; } }
ksort($out);
echo json_encode($out), ' ', $db->num_queries - $asked;
"""

FRIEND = r"""
$db->run('DELETE FROM friendslist'); $db->run('DELETE FROM blacklist'); $db->run('DELETE FROM v3_bounties'); $db->run('DELETE FROM v4_heat'); $db->run('DELETE FROM v4_covers'); $db->run('DELETE FROM v3_travel'); $db->run('DELETE FROM v4_islands');
$db->run("UPDATE v4_streets SET memory = '{}'");
$now = time();
$db->run('UPDATE users SET location = 4, laston = ? WHERE userid IN (3, 4)', [$now]);
$said = function () use ($now): string { return implode('; ', array_column(array_filter(today_mine(2, $now), fn ($l) => $l['c'] === 4), 't')) ?: '-'; };
$one = fn (int $a, int $b) => $db->run("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (?, ?, '')", [$a, $b]);
$out = [$said()];
$one(2, 3); $out[] = $said();                                   // only on one list
$one(3, 2); $out[] = $said();                                   // on both
foreach ([["INSERT INTO v3_bounties (target, placer, amount, status, placed) VALUES (3, 1, 5, 'open', 1)", 'DELETE FROM v3_bounties'],
    ["INSERT INTO v4_heat (userid, points, at, file, low_until) VALUES (3, 0, 0, '', " . ($now + 500) . ')', 'DELETE FROM v4_heat'],
    ['INSERT INTO v4_covers (userid, trail_until) VALUES (3, ' . ($now + 500) . ')', 'DELETE FROM v4_covers'],
    ['INSERT INTO v4_covers (userid, double_until) VALUES (3, ' . ($now + 500) . ')', 'DELETE FROM v4_covers'],
    ['INSERT INTO v3_travel (userid, dest, arrives) VALUES (3, 4, ' . ($now + 500) . ')', 'DELETE FROM v3_travel'],
    ["INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (3, 2, '')", 'DELETE FROM blacklist'],
    ["INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (2, 3, '')", 'DELETE FROM blacklist'],
    ['UPDATE users SET laston = 1 WHERE userid = 3', "UPDATE users SET laston = $now WHERE userid = 3"]] as [$do, $undo]) {
    $db->run($do); $out[] = $said(); $db->run($undo);
}
$out[] = $said();
$one(2, 4); $one(4, 2); $db->run('UPDATE users SET laston = ? WHERE userid = 3', [$now + 1]); $out[] = $said();
// somebody who has said that friends are not to be told when they are about
$ours = !function_exists('friend_prefs');
if ($ours) { eval('function friend_prefs() {}'); $db->run('CREATE TABLE IF NOT EXISTS v4_friend_prefs (userid INT NOT NULL PRIMARY KEY, about TINYINT NOT NULL DEFAULT 1)'); }
$db->run('INSERT INTO v4_friend_prefs (userid, about) VALUES (3, 0), (4, 1) ON DUPLICATE KEY UPDATE about = VALUES(about)'); $out[] = $said();
$db->run($ours ? 'DROP TABLE v4_friend_prefs' : 'DELETE FROM v4_friend_prefs');
echo implode('|', $out);
"""

# names that somebody has made as long and as nasty as they can
NASTY = r"""
$now = strtotime('2027-03-05 12:00:00 UTC');
$db->run('DELETE FROM v4_sieges');
$bad = "<b onclick='x'>&lt;script&gt;alert(1)&lt;/script&gt;\xE9\x80" . str_repeat('W', 180);
$db->insert('v4_sieges', ['id' => 911, 'precinct' => 90, 'city' => 9, 'a' => 71, 'a_name' => $bad, 'b_name' => $bad, 'called' => $now, 'starts' => $now, 'state' => 'on', 'next_at' => $now, 'seed' => 1, 'a_plan' => '', 'b_plan' => '', 'night' => '']);
$t = array_values(array_filter(today_gather($now), fn ($l) => $l['c'] === 9 && $l['w'] === 100))[0]['t'];
echo preg_match('/[<>\'\x80-\xFF]/', $t) ? "raw: $t" : (json_encode([$t]) !== false && str_contains($t, '&lt;script&gt;') ? 'fine' : $t);
$db->run('DELETE FROM v4_sieges');
"""

# old business in a city that the owner has since taken away, and what a page that only asks who is waiting has to read
GONE = r"""
$old = array_key_first(array_filter(streets_book(), fn ($e) => isset($e['mem']) && !isset($e['face']) && !isset($e['by']) && !isset($e['wx']) && !isset($e['heat']) && !isset($e['city']) && !isset($e['need'])));
$e = streets_book()[$old];
[$m, $v] = explode(':', $e['mem']);
$fits = fn (int $city): string => streets_fits($e, $e['at'][0] === 'any' ? 'docks' : $e['at'][0], ['level' => 60, 'heat' => 0, 'wx' => [], 'phase' => 'night', 'city' => ['1'], 'memory' => [$m => [$v, 1, $city]], 'steps' => 20, 'contacts' => [], 'has' => array_fill_keys(['car', 'weapon', 'armour', 'gang', 'food', 'cash'], true)]) ? 'y' : 'n';
echo $fits(1), $fits(9), $fits(9999), ' ';
$slow = [];
foreach (streets_book() as $e) { if (isset($e['mem'], $e['face'])) { [$m, $v] = explode(':', $e['mem']); if (($v !== 'friend') !== (streets_waiting([$m => [$v, 1, (int)$e['city']]]) === [(int)$e['city'] => [$e['face']]])) { $slow[] = $m; } } }
echo $slow ? implode(',', $slow) : 'all', ' ', json_encode(streets_waiting(['c99ferret' => ['bag', 1], 'c9ferret' => 'bag', 'c9' => [], 'news' => ['knew', 3], 7 => ['x']]));
"""


def today(base, s):
    print("What is on in each city")
    r = php(GATHER)
    check(r == "fine 7", "a week of news, every three hours: what is said is so, is not over, has a page to go to, and every kind comes round", r)
    r = php(GANGS)
    want = {"2": ["Reds &amp; Co hold it this week"], "5": ["A siege: Reds &amp; Co against Bl&uuml;es"], "6": None, "10": None}
    body, _, asked = r.rpartition(" ")
    got = json.loads(body) if body.startswith("{") else {}
    check(set(got) == set(want) and got["2"] == want["2"] and got["5"] == want["5"] and re.fullmatch(r"A siege at \d\d:\d\d: Reds &amp; Co against the mob", got["6"][0]) and got["10"][0].endswith(", wanted, is hiding here"),
          "sieges that are on or a day off, whoever is wanted now, and who holds a city: the older gang in a tie, nobody with nine points or last week's", r)
    check(asked.isdigit() and int(asked) <= 6, "with one question for each kind of news", asked)
    r = php(FRIEND).split("|")
    name = "player2 is in town"
    check(r[:3] == ["-", "-", name] and r[11] == name, "a friend in town is named when each has the other on their list", r)
    check(r[3:11] == ["-"] * 8, "and never with a price on their head, lying low, on a false trail, with a double about, on the road, when one has blocked the other, or when they have not been seen for days", r)
    check(r[12] == "player2 and another friend are in town", "two friends are one line", r)
    check(r[13] == "player3 is in town", "and one who does not let friends see when they are about is not in it", r)
    r = php(NASTY)
    check(r == "fine", "a gang's name is text, whatever is in it", r)

    # the pages, with news that is ours
    def news(*lines):
        rows = [{"c": c, "w": w, "t": t, "h": h, "from": 0, "until": until, "lv": lv} for c, w, t, h, until, lv in lines]
        sql("REPLACE INTO v4_city_today (id, at, news) VALUES (1, UNIX_TIMESTAMP(), '%s')" % json.dumps(rows))
    late = 4000000000
    before("", 9, "yard", memory='{"c9ferret":["bag",3,9]}')
    sql("DELETE FROM friendslist")
    news((9, 40, "Third thing", "track.php", late, 1), (9, 90, "First thing", "wanted.php", late, 1), (9, 95, "Over and done", "track.php", 1000, 1), (9, 99, "Too grand", "trade.php", late, 70), (2, 10, "Reds hold it this week", "turf.php", late, 1), (14, 99, "Far away", "track.php", late, 1))
    page = s.get("/monorail.php")[2]
    stops = {re.search(r"<h4>(.*?)</h4>", li).group(1): re.findall(r"<li>(.*?)</li>", li) for li in page.split("<ol class='line'>")[1].split("<div class='stop-what'>")[1:]}
    check(stops["Slagworth"] == ["First thing", "Nan Tully has more to say to you"], "Departures has the two that matter most, and nothing that is over or beyond you", stops)
    check(stops["Saltgate"] == ["Reds hold it this week"] and stops["Zero Halt"] == [] and stops["Vesper"] == [] and page.count("class='on-today'") == 2, "a city you cannot get to, and one with nothing on, say nothing", stops)
    check(queries(page) <= 24 and "Fatal" not in page and "Warning:" not in page, "in 24 queries or fewer", queries(page))
    page = s.get("/explore.php")[2]
    box = page.split("<section class='today'")[1].split("</section>")[0]
    check(re.findall(r"<a href='(.*?)'>(.*?)</a>", box) == [("wanted.php", "First thing"), ("streets.php", "Nan Tully has more to say to you"), ("track.php", "Third thing")], "the city map has the list for the city you are in, with the doors", box)
    check(queries(page) <= 25, "and the map is still drawn in 25 queries or fewer", queries(page))
    sql("UPDATE v4_streets SET memory = '{}'")
    sql("UPDATE users SET location = 3 WHERE userid = 2")
    check("<section class='today'" not in s.get("/explore.php")[2], "a city with nothing on has no list")

    # gathered once, by one of them, and no page falls over without the row
    crowd = [Session(base) for _ in range(6)]
    [c.login("player1", "playerpass1") for c in crowd]
    for state in ("UPDATE v4_city_today SET at = 0, news = 'broken' WHERE id = 1", "DELETE FROM v4_city_today"):
        sql(state)
        out = together([lambda c=c: c.get("/monorail.php") for c in crowd])
        kept = sql("SELECT COUNT(*), MAX(at > UNIX_TIMESTAMP() - 60), MAX(news) FROM v4_city_today")[0]
        check(all(o[0] == 200 and "Fatal" not in o[2] and "Every stop" in o[2] for o in out) and kept[:2] == ["1", "1"] and len(json.loads(kept[2])) > 5, "six at once with old news, or none: every page is drawn, and the news is kept again", (kept[:2], [o[0] for o in out]))
    r = php("$db->run('UPDATE v4_city_today SET at = ?', [time() - 9999]); $a = $db->num_queries; today_news(); $first = $db->num_queries - $a; $a = $db->num_queries; today_news(time() + 1); echo $first > 2 ? 'gathered ' : 'not ', $db->num_queries - $a;")
    check(r == "gathered 1", "after that it is one query until the news is two minutes old", r)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8871))) as server:
        s = Session(server.base)
        ok, detail = s.login("player1", "playerpass1")
        check(ok, "log in", detail)
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE users SET signedup = signedup - 40 * 86400 WHERE userid = 2")
        for i, (name, level) in enumerate(zip(CITIES, LEVELS), 1):
            sql(f"INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES ({i}, '{name}', '', {level}) ON DUPLICATE KEY UPDATE cityname = VALUES(cityname), cityminlevel = VALUES(cityminlevel)")
        streets(server.base, s)
        today(server.base, s)
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
