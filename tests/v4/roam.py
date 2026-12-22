#!/usr/bin/env python3
"""Heat, the chase, the streets and the phone, through the real pages; and every encounter, turning and job in the books.

    python3 tests/v4/roam.py        (needs a fresh game from tools/dev/setup.php)
"""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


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


def token(page, action):
    m = re.search(rf"<form action='{re.escape(action)}'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def level(page):
    m = re.search(r"aria-label='Heat: (\d) of 5", page)
    return int(m.group(1)) if m else -1


def fit(lv=10):
    sql(f"UPDATE users SET level = {lv}, exp = 0, money = 100000, energy = 100, maxenergy = 100, brave = 100, maxbrave = 100, hp = 100, maxhp = 100, jail = 0, hospital = 0, location = 1 WHERE userid = 2")


def heat(points, who=2):
    sql(f"INSERT INTO v4_heat (userid, points, at, file) VALUES ({who}, {points * 100}, UNIX_TIMESTAMP(), '') ON DUPLICATE KEY UPDATE points = {points * 100}, at = UNIX_TIMESTAMP(), chase_at = 0, low_until = 0, plates_at = 0, paid_at = 0, left_at = 0")


def clear_chases():
    sql("DELETE FROM v4_chases")


BOOKS = r"""
$bad = [];
foreach (streets_book() as $id => $e) {
    $free = false;
    if (count($e['ways']) < 2 || count($e['ways']) > 4 || $e['text'] === '' || !isset($e['at'])) { $bad[] = "$id: shape"; }
    if (($e['fig'] ?? 'nobody') !== 'nobody' && street_figure($e['fig']) === '') { $bad[] = "$id: no drawing of {$e['fig']}"; }
    foreach ($e['ways'] as $k => $w) {
        if ($w['win'] === '' || ($w['odds'] < 100 && $w['lose'] === '')) { $bad[] = "$id$k: no words"; }
        $free = $free || (!$w['need'] && !$w['cost']);
        foreach ([$w['f2'], $w['f3']] as $f) {
            $f = streets_effects($f);
            foreach ($f['go'] as $g) { if (!isset(MCC_STREETS_GO[$g])) { $bad[] = "$id$k: $g"; } }
            if (isset($f['c']) && !isset(phone_book()[$f['c']])) { $bad[] = "$id$k: {$f['c']}"; }
        }
    }
    if (!$free) { $bad[] = "$id: a player with nothing is stuck"; }
}
foreach (chase_turns() as $id => $t) {
    if (street_figure(['market' => 'cart', 'docks' => 'crate', 'crowd' => 'crowd', 'door' => 'door'][$t['set']] ?? $t['set']) === '' || count(array_filter($t['ways'], fn ($w) => !$w['cost'])) < 2) { $bad[] = $id; }
}
foreach (phone_book() as $who => $p) {
    if (count($p['jobs']) !== 6 || count($p['day']) !== 3 || !isset(phone_book()[$p['rival']]) || phone_book()[$p['rival']]['rival'] !== $who) { $bad[] = $who; }
    foreach ([...$p['jobs'], ...$p['day'], $p['week']] as $j) {
        foreach (($j['ways'] ?? []) ?: [$j] as $x) {
            if (!isset(MCC_PHONE_COUNTS[$x['stat']]) || $x['target'] < 1 || !(isset(MCC_PROGRESS[$x['stat']]) || isset(MCC_STREETS_DISTRICTS[substr($x['stat'], 5)])) || !city_page_exists(MCC_PHONE_COUNTS[$x['stat']][2])) { $bad[] = "$who: {$x['stat']}"; }
        }
    }
}
echo count(streets_book()), ' ', $bad ? implode(', ', $bad) : 'fine';
"""

EVERY = r"""
$n = 0;
foreach (streets_book() as $id => $e) {
    foreach ($e['ways'] as $k => $w) {
        // the real thing once, with everything a choice might ask for...
        $db->run('UPDATE users SET money = 1000000, energy = 50, hp = 60, jail = 0, hospital = 0, level = 20, exp = 0, gang = 1, equip_primary = 1, equip_armor = 1 WHERE userid = 2');
        $db->run('DELETE FROM v4_streets');
        $db->run("INSERT INTO v4_streets (userid, district, enc, city, seq, steps, seen, memory) VALUES (2, 'market', ?, 1, 5, 9, '[]', '{}')", [$id]);
        $me = streets_player(2);
        $s = streets_state(2);
        $about = streets_about($me, $s);
        $odds = streets_odds($w, $me, $about);
        if ($odds['why'] !== '') { echo "$id$k shut: {$odds['why']}\n"; continue; }
        if ($odds['chance'] < 10 || $odds['chance'] > 100) { echo "$id$k odds {$odds['chance']}\n"; }
        $r = streets_choose(2, 5, $k);
        if ($r['why'] !== '') { echo "$id$k: {$r['why']}\n"; continue; }
        if (streets_choose(2, 5, $k)['why'] === '') { echo "$id$k: answered twice\n"; }
        // ...and then both ends of it
        foreach ([[$w['f2'], true], [$w['f3'], false]] as [$f, $ok]) {
            if ($ok || $w['odds'] < 100) { play_outcome('win', 'x', '', $db->transaction(fn () => streets_happen(streets_player(2, true), streets_state(2, true), streets_effects($f), $ok, $e['title']))['gains']); }
        }
        $u = $db->row('SELECT money, hp, maxhp, energy, maxenergy, brave, maxbrave FROM users WHERE userid = 2');
        if ($u['money'] < 0 || $u['hp'] < 1 || $u['hp'] > $u['maxhp'] || $u['energy'] > $u['maxenergy'] || $u['brave'] > $u['maxbrave']) { echo "$id$k: ", json_encode($u), "\n"; }
        $n++;
    }
}
echo $n;
"""

CHAINS = r"""
$db->run('DELETE FROM v4_phone_contacts'); $db->run('DELETE FROM v4_phone_msgs'); $db->run('DELETE FROM v4_phone_jobs');
$db->run('UPDATE users SET level = 20, jail = 0, hospital = 0 WHERE userid = 2');
foreach (phone_book() as $who => $p) { phone_meet(2, $who); }
$i = 0;
foreach (phone_book() as $who => $p) {
    $way = $i++ % 2 ? 'b' : 'a';
    for ($step = 1; $step <= 6; $step++) {
        $db->run("UPDATE v4_phone_jobs SET rings = 1 WHERE userid = 2 AND slot = ?", ["$who-$step"]);
        $id = (int)$db->value("SELECT id FROM v4_phone_jobs WHERE userid = 2 AND slot = ?", ["$who-$step"]);
        if (phone_collect(2, $id)['why'] === null) { echo "$who $step paid before it was done\n"; }
        if ($step === 4 && phone_take(2, $id) === null) { echo "$who: no choice was made\n"; }
        if (($why = phone_take(2, $id, $way)) !== null) { echo "$who $step: $why\n"; }
        $j = $db->row('SELECT stat, target FROM v4_phone_jobs WHERE id = ?', [$id]);
        for ($k = 0; $k < $j['target']; $k++) { isset(MCC_PROGRESS[$j['stat']]) ? progress_add(2, $j['stat']) : phone_count(2, $j['stat'], 1); }
        $r = phone_collect(2, $id);
        if ($r['why'] !== null || $r['money'] < 1 || $r['exp'] < 1) { echo "$who $step: ", json_encode($r), "\n"; }
        if ($step === 6 && $r['text'] !== $p['jobs'][6]['done'][$way]) { echo "$who: the wrong ending\n"; }
    }
}
echo $db->value("SELECT COUNT(*) FROM v4_phone_jobs WHERE userid = 2 AND kind = 'chain' AND state = 'paid'"), ' ', $db->value("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'phone_jobs'");
"""

FAVOURS = r"""
foreach (phone_book() as $who => $p) {
    $db->run('UPDATE v4_phone_contacts SET trust = 5 WHERE userid = 2');
    $db->run('UPDATE users SET hp = 5, hospital = 9, jail = 9 WHERE userid = 2');
    heat_change(2, fn () => ['points' => 90, 'boons' => '']);
    $r = phone_favour(2, $who);
    $u = $db->row('SELECT hp, maxhp, hospital, jail FROM users WHERE userid = 2');
    $ok = $r['why'] === null && match ($who) {
        'quill' => heat_facts(2)['level'] === 0 && (int)$u['jail'] === 0, 'doc' => $u['hp'] === $u['maxhp'] && (int)$u['hospital'] === 0, 'vesper' => $r['item'] !== '',
        'nib' => heat_boon(2, 'nib') && heat_bonus(2, 'exp_gain') === MCC_PHONE_NIB, 'pym' => heat_bonus(2, 'crime_success') === MCC_PHONE_PYM, 'hob' => heat_boon(2, 'hob') && chase_ride(2) === 'car', default => heat_boon(2, $who) };
    if (!$ok) { echo "$who: ", json_encode([$r, $u]), "\n"; }
    if ((int)$db->value('SELECT trust FROM v4_phone_contacts WHERE userid = 2 AND who = ?', [$who]) !== 2 || phone_favour(2, $who)['why'] === null) { echo "$who: trust was not spent\n"; }
}
heat_change(2, fn () => ['points' => 90, 'boons' => '']);
$db->run('UPDATE users SET hp = maxhp, hospital = 0, jail = 0 WHERE userid = 2');
echo 'done';
"""

RULES = r"""
$_SERVER['REQUEST_METHOD'] = 'POST';
$try = function (int $points, string $sql = '', int $times = 60, int $who = 2) use ($db) {
    $db->run('DELETE FROM v4_chases');
    $db->run('UPDATE users SET level = 10, jail = 0, hospital = 0 WHERE userid = 2');
    if ($sql !== '') { $db->run($sql); }
    for ($i = 0; $i < $times; $i++) {
        heat_change(2, fn ($r) => ['points' => $points, 'boons' => $GLOBALS['boons'] ?? ''] + (($GLOBALS['rest'] ?? false) ? [] : ['chase_at' => 0]));
        heat_add($who, 1, 'coughed');
    }
    return (int)$db->value('SELECT COUNT(*) FROM v4_chases');
};
$out = ['hot' => $try(90) > 1, 'cool' => $try(15) === 0, 'level 2' => $try(90, 'UPDATE users SET level = 2 WHERE userid = 2') === 0, 'in jail' => $try(90, 'UPDATE users SET jail = 5 WHERE userid = 2') === 0, 'somebody else' => $try(90, '', 60, 3) === 0];
$_SERVER['REQUEST_METHOD'] = 'GET';
$out['reading'] = $try(90) === 0;
$_SERVER['REQUEST_METHOD'] = 'POST';
$boons = json_encode(['dot' => time() + 999]);
$out['Dot'] = $try(90) === 0;
$boons = ''; $rest = true;
heat_change(2, fn () => ['chase_at' => 0]);
$out['once in a while'] = $try(90, '', 120) === 1;
$rest = false;
heat_change(2, fn () => ['points' => 99]); heat_add(2, 500, 'overdid it'); $out['bounded'] = heat_facts(2)['points'] <= 100.0;
heat_cool(2, 900); $out['never under nothing'] = heat_facts(2)['points'] === 0.0;
$db->run('DELETE FROM v4_chases');
echo implode(', ', array_keys(array_filter($out, fn ($ok) => !$ok))) ?: 'fine';
"""


def streets_and_heat(base, s):
    fit()
    page = s.get("/streets.php")[2]
    check("Go for a walk" in page and level(page) == 0, "the streets are open and nobody is looking for a new player")
    verf = token(page, "streets.php")
    walk = {"verf": verf, "do": "walk", "at": "docks"}
    more = [s]
    for _ in range(5):
        x = Session(base)
        x.login("player1", "playerpass1")
        more.append(x)
    jobs = [lambda x=x, d=dict(walk, verf=token(x.get("/streets.php")[2], "streets.php")): x.get("/streets.php", d)[2] for x in more]
    pages = together(jobs)
    enc = one("SELECT enc FROM v4_streets WHERE userid = 2")
    check(num("SELECT energy FROM users WHERE userid = 2") == 91 and num("SELECT steps FROM v4_streets WHERE userid = 2") == 1, "one walk from six logins at once costs one walk", one("SELECT energy FROM users WHERE userid = 2"))
    titles = {re.search(r"data-now>(.*?)</h4>", p).group(1) for p in pages if "data-now" in p}
    for _ in range(3):
        titles.add(re.search(r"data-now>(.*?)</h4>", s.get("/streets.php")[2]).group(1))
    check(len(titles) == 1 and one("SELECT enc FROM v4_streets WHERE userid = 2") == enc, "what turned up stays put when the page is loaded again", titles)

    sql("UPDATE v4_streets SET enc = 'an_wallet', seq = 40 WHERE userid = 2")
    before = num("SELECT money FROM users WHERE userid = 2")
    jobs = [lambda x=x, d={"verf": token(x.get("/streets.php")[2], "streets.php"), "do": "choose", "seq": 40, "way": "a"}: x.get("/streets.php", d)[2] for x in more]
    pages = together(jobs)
    won, paid = sum("o-win" in p for p in pages), num("SELECT money FROM users WHERE userid = 2") - before
    check(won == 1 and num("SELECT took FROM v4_streets WHERE userid = 2") == paid > 0 and num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'encounters'") == 1, "a choice sent by six logins at once is paid once", (won, paid))
    check(all("Fatal" not in p and "Warning" not in p for p in pages), "no errors on the way")

    # the day has a ceiling
    cap = int(php("echo (int)(streets_unit(10) * MCC_STREETS_DAY);"))
    sql(f"UPDATE v4_streets SET enc = 'an_wallet', seq = 41, took = {cap}, day = CURDATE() WHERE userid = 2")
    before = num("SELECT money FROM users WHERE userid = 2")
    page = s.get("/streets.php", {"verf": token(s.get("/streets.php")[2], "streets.php"), "do": "choose", "seq": 41, "way": "a"})[2]
    check(num("SELECT money FROM users WHERE userid = 2") == before and "all the money these streets have" in page, "past the day's ceiling a walk is only a walk")
    sql("UPDATE users SET energy = 2 WHERE userid = 2")
    page = s.get("/streets.php", {"verf": token(s.get("/streets.php")[2], "streets.php"), "do": "walk", "at": "docks"})[2] if token(s.get("/streets.php")[2], "streets.php") else s.get("/streets.php")[2]
    check("Your feet have had enough" in page and num("SELECT energy FROM users WHERE userid = 2") == 2, "no walk without the energy for it")

    # crimes and fights warm it, time and trouble cool it
    fit(2)
    heat(0)
    page = s.get("/criminal.php")[2]
    crime = re.search(r"name='c' value='(\d+)'", page)
    page = s.get("/criminal.php", {"verf": token(page, "criminal.php"), "c": crime.group(1)})[2]
    check(num("SELECT points FROM v4_heat WHERE userid = 2") > 0 and num("SELECT COUNT(*) FROM v4_heat WHERE userid = 2 AND file LIKE '%this: %'") == 1, "a crime adds heat, and the file says which")
    heat(27.5)          # not 27: a crime that takes it to exactly 28 has cooled below the line a second later
    page = s.get("/criminal.php")[2]
    low = level(page)
    page = s.get("/criminal.php", {"verf": token(page, "criminal.php"), "c": crime.group(1)})[2]
    now = num("SELECT points FROM v4_heat WHERE userid = 2")
    check(low == 1 and level(page) == (2 if now >= 2800 else 1), "the mark in the menu is right on the page that changed it", (low, now, level(page)))
    heat(80)
    sql("UPDATE v4_heat SET at = UNIX_TIMESTAMP() - 7200 WHERE userid = 2")
    check(level(s.get("/index.php")[2]) == 3, "two hours take 24 points off")
    page = s.get("/heat.php")[2]
    page = s.get("/heat.php", {"verf": token(page, "heat.php"), "do": "low"})[2]
    sql("UPDATE v4_heat SET at = at - 3600, low_until = low_until - 3600 WHERE userid = 2")
    check(level(s.get("/index.php")[2]) == 0, "an hour lying low takes four hours' worth off", one("SELECT points FROM v4_heat WHERE userid = 2"))
    heat(90)
    sql("DELETE FROM v4_phone_contacts WHERE userid = 2")
    page = s.get("/heat.php")[2]
    page = s.get("/heat.php", {"verf": token(page, "heat.php"), "do": "pay"})[2]
    check("do not know anybody at the precinct" in page and level(page) == 5, "nobody can pay a sergeant they have not met")
    sql("INSERT INTO v4_phone_contacts (userid, who, met) VALUES (2, 'quill', 1)")
    sql("INSERT INTO v3_vehicles (userid, vehicle, bought) VALUES (2, 'car', 1)")
    before = num("SELECT money FROM users WHERE userid = 2")
    jobs = [lambda x=x, d={"verf": token(x.get("/heat.php")[2], "heat.php"), "do": "pay"}: x.get("/heat.php", d)[2] for x in more]
    together(jobs)
    cost = before - num("SELECT money FROM users WHERE userid = 2")
    check(cost == (200 + 70 * 2) * 5 and 5400 <= num("SELECT points FROM v4_heat WHERE userid = 2") <= 5500, "six payments at once: he is paid once and loses one file", cost)
    page = s.get("/heat.php")[2]
    page = s.get("/heat.php", {"verf": token(page, "heat.php"), "do": "plates"})[2]
    check(before - cost - num("SELECT money FROM users WHERE userid = 2") == 230 and level(page) == 2, "new plates cost what they say and work")
    heat(50)
    sql("INSERT INTO v3_travel (userid, dest, left_at, arrives) VALUES (2, 2, 1, 2)")
    s.get("/index.php")
    check(2900 <= num("SELECT points FROM v4_heat WHERE userid = 2") <= 3000 and num("SELECT location FROM users WHERE userid = 2") == 2, "arriving in another city leaves two fifths of it behind", one("SELECT points FROM v4_heat WHERE userid = 2"))
    sql("DELETE FROM v3_vehicles WHERE userid = 2")
    return more


def chases(s, more):
    fit()
    clear_chases()
    heat(90)
    check(php("echo chase_start(2, 5, 'did it') ? 'yes' : 'no', chase_start(2, 5, 'did it') ? 'yes' : 'no';") == "yesno", "a second chase does not start on top of the first")
    page = s.get("/criminal.php")[2]
    check("They are on to you" in page and "chase.php" in page and "data-now" not in page, "a chase waits, and says so, on every page")
    first = s.get("/chase.php")[2]
    again = s.get("/chase.php")[2]
    odds = re.findall(r"value='([abc])'.*?<em>(\d+%|Sure)", first, re.S)
    check(odds == re.findall(r"value='([abc])'.*?<em>(\d+%|Sure)", again, re.S) and len(odds) == 3, "loading it again changes nothing", odds)
    cid = num("SELECT id FROM v4_chases")
    jobs = [lambda x=x, d={"verf": token(x.get("/chase.php")[2], "chase.php"), "chase": cid, "step": 0, "way": odds[0][0]}: x.get("/chase.php", d)[2] for x in more]
    together(jobs)
    check(num("SELECT step FROM v4_chases") == 1, "a turning taken from six logins at once is taken once", one("SELECT log FROM v4_chases"))
    seen = {"clean": 0, "scrape": 0, "caught": 0}
    problems = []
    for i in range(14):
        ride = ["", "car", "bike", "sports"][i % 4]
        sql("DELETE FROM v3_vehicles WHERE userid = 2")
        if ride:
            sql(f"INSERT INTO v3_vehicles (userid, vehicle, bought) VALUES (2, '{ride}', 1)")
        clear_chases()
        fit()
        heat(95)
        php("chase_start(2, 5, 'did it');")
        cid, page = num("SELECT id FROM v4_chases"), s.get("/chase.php")[2]
        if i in (0, 1):
            sql("UPDATE v4_chases SET step = 2, gap = %d" % (8 if i else 1))
            page = s.get("/chase.php")[2]
        money, steps = num("SELECT money FROM users WHERE userid = 2"), 0
        while "name='way'" in page and steps < 8:
            step = num("SELECT step FROM v4_chases")
            way = "abc"[(i + step) % 3]
            if re.search(rf"value='{way}' disabled", page):
                way = "a"
            page = s.get("/chase.php", {"verf": token(page, "chase.php"), "chase": cid, "step": step, "way": way})[2]
            steps += 1
            if "Fatal" in page or "Warning:" in page:
                problems.append(page[-300:])
        state, took = sql("SELECT state, step FROM v4_chases")[0]
        seen[state] = seen.get(state, 0) + 1
        jail, points = num("SELECT jail FROM users WHERE userid = 2"), num("SELECT points FROM v4_heat WHERE userid = 2")
        if not 3 <= int(took) <= 6 or (state == "caught") != (jail > 0) or points > (800 if state == "caught" else 7500) or (state == "caught" and jail > 25):
            problems.append((state, took, jail, points))
    check(not problems and "on" not in seen, "fourteen chases, on wheels and on foot, each end in three to six turnings with what is due", problems or seen)
    clear_chases()
    fit()
    heat(95)
    php("chase_start(2, 5, 'did it');")
    sql("UPDATE v4_chases SET touched = touched - 1801")
    together([lambda x=x: x.get("/index.php")[2] for x in more])
    check(one("SELECT state FROM v4_chases") == "scrape" and 100000 - num("SELECT money FROM users WHERE userid = 2") == 700 and num("SELECT hp FROM users WHERE userid = 2") == 100 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%kept your head down%'") == 1,
          "a chase nobody came back for is settled once, as a scrape", sql("SELECT money, hp, jail FROM users WHERE userid = 2"))
    r = php(RULES)
    check(r == "fine", "chases keep to their rules: heat, level, jail, your own hand, never from reading, not under Dot's care, not twice in a while; heat stays between 0 and 100", r)


def phone(s, more):
    sql("DELETE FROM v4_phone_contacts")
    sql("DELETE FROM v4_phone_msgs")
    sql("DELETE FROM v4_phone_jobs")
    sql("DELETE FROM v4_chases")
    fit()
    page = s.get("/index.php")[2]
    check(re.search(r"phone\.php' class='nav-a hot'.*?nav-badge'>1<", page) is not None, "the phone is ringing for somebody who has never picked it up")
    together([lambda x=x: x.get("/phone.php")[2] for x in more])
    kinds = {k: int(n) for k, n in sql("SELECT kind, COUNT(*) FROM v4_phone_jobs WHERE userid = 2 GROUP BY kind")}
    check(kinds == {"chain": 1, "day": 2, "week": 1} and num("SELECT COUNT(*) FROM v4_phone_contacts WHERE userid = 2") == 1, "six logins pick up at once: one Dot, one job today, one tomorrow, one this week", kinds)
    page = s.get("/phone.php?who=dot")[2]
    check(num("SELECT COUNT(*) FROM v4_phone_msgs WHERE userid = 2 AND seen = 0 AND at <= UNIX_TIMESTAMP()") == 0 and "Night operator" in page, "reading marks it read")
    job = num("SELECT id FROM v4_phone_jobs WHERE slot = 'dot-1'")
    page = s.get("/phone.php", {"verf": token(page, "phone.php"), "do": "take", "job": job})[2]
    check(one(f"SELECT state FROM v4_phone_jobs WHERE id = {job}") == "offer" and "has gone" in page, "a job cannot be taken before they have rung about it")
    sql(f"UPDATE v4_phone_jobs SET rings = 1 WHERE id = {job}")
    page = s.get("/phone.php?who=dot")[2]
    s.get("/phone.php", {"verf": token(page, "phone.php"), "do": "take", "job": job, "who": "dot"})
    sql("UPDATE v4_streets SET seen = '[]', enc = '' WHERE userid = 2")
    for _ in range(3):
        page = s.get("/streets.php")[2]
        page = s.get("/streets.php", {"verf": token(page, "streets.php"), "do": "walk", "at": "market"})[2]
        way = re.search(r"name='way' value='(\w)'>", page)
        s.get("/streets.php", {"verf": token(page, "streets.php"), "do": "choose", "seq": re.search(r"name='seq' value='(\d+)'", page).group(1), "way": way.group(1)})
        fit()
    check(sql(f"SELECT state, progress FROM v4_phone_jobs WHERE id = {job}")[0] == ["done", "3"], "three encounters finish Dot's first job", sql(f"SELECT state, progress FROM v4_phone_jobs WHERE id = {job}"))
    before = num("SELECT money FROM users WHERE userid = 2")
    together([lambda x=x, d={"verf": token(x.get("/phone.php?who=dot")[2], "phone.php"), "do": "done", "job": job, "who": "dot"}: x.get("/phone.php", d)[2] for x in more])
    paid = num("SELECT money FROM users WHERE userid = 2") - before
    check(paid == num(f"SELECT pay FROM v4_phone_jobs WHERE id = {job}") > 0 and num("SELECT COUNT(*) FROM v4_phone_jobs WHERE slot = 'dot-2'") == 1 and num("SELECT trust FROM v4_phone_contacts WHERE userid = 2 AND who = 'dot'") == 3, "telling her six times at once is paid once, and lines up the next", (paid, sql(f"SELECT pay, state FROM v4_phone_jobs WHERE id = {job}"), sql("SELECT slot, state FROM v4_phone_jobs WHERE userid = 2"), sql("SELECT who, trust FROM v4_phone_contacts")))
    sql("UPDATE v4_phone_jobs SET rings = 1, state = 'open' WHERE slot = 'dot-2'")
    r = php("$id = (int)$db->value(\"SELECT id FROM v4_phone_jobs WHERE slot = 'dot-2'\"); var_export(phone_swap(2, $id)); var_export(phone_swap(3, $id)); echo phone_swap(2, $id) === null ? 'twice' : 'once';")
    check(r == "NULL'There is no other way of doing that one.'once" and sql("SELECT stat, target FROM v4_phone_jobs WHERE slot = 'dot-2'")[0] == ["encounters", "8"], "a job can be done another way, once, by its owner", r)
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("Dot Pellew" in s.get("/phone.php")[2], "the phone works from a cell")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8828))) as server:
        s = Session(server.base)
        ok, detail = s.login("player1", "playerpass1")
        check(ok, "log in", detail)
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        r = php(BOOKS)
        check(r.endswith(" fine") and int(r.split()[0]) >= 90, "every encounter, turning and job in the books is whole, and nothing in them is missing", r)
        more = streets_and_heat(server.base, s)
        chases(s, more)
        phone(s, more)
        r = php("foreach (phone_book() as $w => $p) { phone_meet(2, $w); $db->run('UPDATE v4_phone_contacts SET trust = 9 WHERE userid = 2'); } heat_change(2, fn () => ['boons' => json_encode(['hob' => time() + 9999])]);"
                " $f = $db->value(\"SELECT i.itmid FROM items i JOIN itemtypes t ON t.itmtypeid = i.itmtype WHERE t.itmtypename LIKE '%food%' AND i.effect1_on = 1 LIMIT 1\"); item_add(2, (int)$f, 200);")
        r += php(EVERY)
        check(r.isdigit() and int(r) >= 250, "every choice in every encounter can be made, once, and does what it says", r)
        r = php(CHAINS)
        check(re.fullmatch(r"48 (48|49|50)", r) is not None, "all eight chains can be finished, by either road, with the right ending", r)
        r = php(FAVOURS)
        check(r == "done", "each favour does what it says and uses up trust", r)
        sql("DELETE FROM v4_chases")
        fit()
        sql("DELETE FROM v4_phone_jobs WHERE kind <> 'chain'")
        for page in ("phone.php", "streets.php", "heat.php", "phone.php", "phone.php?who=hob", "index.php", "explore.php"):
            body = s.get("/" + page)[2]
            q = int(re.search(r"(\d+) queries", body).group(1))
            check("Fatal" not in body and "Warning:" not in body and (q <= 24 or page in ("index.php", "explore.php")), f"{page} in {q} queries")
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
