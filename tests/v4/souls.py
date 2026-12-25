#!/usr/bin/env python3
"""LMCodes: the people a player comes to know, through the real pages; the days going by; and everything in their books.

    python3 tests/v4/souls.py        (needs a fresh game from tools/dev/setup.php)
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


def token(page):
    m = re.search(r"<form action='souls.php'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def told(page):
    m = re.search(r"class='outcome o-(\w+)'.*?</section>", page, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else ""


BOOKS = r"""
$bad = []; $n = 0;
$b = souls_books();
$tags = ['first', 'once', 't', 'after', 'secret', 'by', 'wx', 'deed', 'like', 'hate', 'mood', 'state', 'grudge', 'heat', 'lv', 'gang', 'cash', 'hurt', 'gone', 'did'];
$scene = function (string $k, array $s, array $p) use (&$bad, &$n, $tags, $b): void {
    $n++;
    if ($s['text'] === '' || $s['title'] === '' || count($s['ways']) < 2 || count($s['ways']) > 3 || array_diff(array_keys($s['tags']), $tags)) { $bad[] = "$k: shape"; }
    foreach ($s['ways'] as $w) {
        if (count($w) !== 3 || $w[2] === '') { $bad[] = "$k: an answer with nothing to it"; continue; }
        $f = souls_effects($w[1]);
        foreach ($f['msg'] as $m => $h) { if (!isset($p['msg'][$m])) { $bad[] = "$k: no message $m"; } }
        foreach ($f['tie'] as $t => $v) { if ($t !== 'ex' && !isset($b['people'][$t])) { $bad[] = "$k: nobody called $t"; } }
    }
    $said = $s['title'] . $s['text'] . implode('', array_map(fn ($w) => $w[0] . $w[2], $s['ways']));
    if (preg_match('/[^\x20-\x7e]/', $said) || strpbrk(souls_text($said, souls_whole($p, []), ['b' => 'x']), '{}') !== false) { $bad[] = "$k: something left in the words"; }
};
foreach ($b['people'] as $who => $p) {
    if (!isset(MCC_SOULS_DOORS[explode(':', $p['door'])[0]], MCC_SOULS_TEMPERS[$p['temper']]) || $p['secret'] === '' || $p['stranger'] === '' || count($p['of']) < 3 || count($p['loves']) < 4 || strlen($who) > 10) { $bad[] = "$who: something is missing"; }
    foreach ([...array_keys($p['ties']), ...array_keys($p['of'])] as $o) { if (!isset($b['people'][$o]) || $o === $who) { $bad[] = "$who: nobody called $o"; } }
    foreach (array_keys($p['taste']) as $t) { if (!isset(MCC_SOULS_DEEDS[$t])) { $bad[] = "$who: no such deed as $t"; } }
    $first = $secret = 0;
    foreach ($p['scenes'] as $k => $s) { $scene("$who:$k", $s, $p); $first += isset($s['tags']['first']); $secret += isset($s['tags']['secret']); if (isset($s['tags']['after']) && !isset($p['scenes'][$s['tags']['after']])) { $bad[] = "$who:$k: after what"; } }
    if ($first !== 1 || $secret !== 1) { $bad[] = "$who: $first first meetings and $secret secrets"; }
    for ($d = 0; $d < 7; $d++) {
        foreach (['clear', 'rain', 'fog', 'cold'] as $sky) {
            $out = 0;
            for ($hour = 0; $hour < 24; $hour++) {
                $w = souls_where(souls_whole($p, []), mktime($hour, 30, 0, 6, 1 + $d, 2026), $sky);
                if ($w['at'] !== '-') { $out++; if (!isset(MCC_STREETS_DISTRICTS[$w['at']])) { $bad[] = "$who: where is {$w['at']}"; } }
            }
            if ($out < 11 || $out > 20) { $bad[] = "$who can be seen for $out hours on day $d in $sky"; }
        }
    }
    if (!str_contains(souls_face($who, 96, 'sore'), '</svg>')) { $bad[] = "$who has no face"; }
}
$any = $b['people']['mags'];
foreach ($b['shared'] as $k => $s) { $scene("shared:$k", $s, $any); }
foreach (MCC_SOULS_DOORS as $k => $d) { foreach ($d['gives'] ?? [] as $kind => $v) { if (!isset(MCC_BONUS_KINDS[$kind])) { $bad[] = "$k gives $kind"; } } }
$moods = array_map(fn ($w) => souls_where(souls_people()['mags'], mktime(12, 0, 0, 6, 1, 2026), $w)['place'], ['clear', 'rain', 'fog', 'cold']);
echo implode("\n", array_slice($bad, 0, 12)), count($b['people']), ' people, ', $n, ' scenes', $bad ? '' : ' fine';
"""

# a month of talking to two people, a day at a time, with everything moved back a day in between
MONTH = r"""
$db->exec('DELETE FROM v4_souls_known WHERE userid = 2'); $db->exec('DELETE FROM v4_souls_me WHERE userid = 2');
$db->exec("UPDATE v4_souls SET city = 0, state = '', until = 0");
$two = array_slice(array_keys(souls_here(1)), 0, 2);
$last = []; $again = $talks = 0;
for ($d = 1; $d <= 34; $d++) {
    foreach ($two as $who) {
        souls_forget(2);
        if (souls_talk(2, $who) !== null) { continue; }
        $key = souls_me(2)['now']['key'];
        if (isset($last[$key]) && $d - $last[$key] < 30) { $again++; echo "$key came round in ", $d - $last[$key], " days\n"; }
        $last[$key] = $d; $talks++;
        $o = souls_open(2, $who);
        if ($o === null || strpbrk($o['text'] . $o['hello'] . $o['title'], '{}') !== false) { echo "$key cannot be shown\n"; }
        $r = souls_answer(2, $who, $o['seq'], $d % count($o['ways']));
        if ($r['why'] !== null) { souls_answer(2, $who, $o['seq'], 0); }
        if (souls_answer(2, $who, $o['seq'], 0)['why'] === null) { echo "$key was answered twice\n"; }
    }
    $db->exec('UPDATE v4_souls_known SET seen = seen - 86400, cooled = cooled - 86400, talk_day = talk_day - INTERVAL 1 DAY, story_day = story_day - INTERVAL 1 DAY WHERE userid = 2');
    $h = json_decode($db->value('SELECT heard FROM v4_souls_me WHERE userid = 2'), true) ?: [];
    $db->exec('UPDATE v4_souls_me SET day = day - INTERVAL 1 DAY, heard = ? WHERE userid = 2', [json_encode(array_map(fn ($t) => $t - 86400, $h))]);
}
echo $again === 0 && $talks > 40 ? 'fine' : "again $again, talks $talks";
"""

DOORS = r"""
$who = array_key_first(souls_here(1));
$db->exec('DELETE FROM v4_souls_known WHERE userid = 2');
foreach (MCC_SOULS_DOORS as $key => $d) {
    $all = array_filter(souls_people(), fn ($p) => explode(':', $p['door'])[0] === $key);
    if (!$all) { echo "nobody has $key\n"; continue; }
    $who = array_key_first($all);
    $db->exec("UPDATE v4_souls_me SET door_day = '2000-01-01' WHERE userid = 2");
    $db->exec("UPDATE v4_souls SET state = '', city = 0");
    $db->exec('UPDATE users SET level = 20, hp = 10, maxhp = 100, will = 10, maxwill = 100, hospital = 40, jail = 60, money = 1000000 WHERE userid = 2');
    heat_change(2, fn () => ['points' => 50, 'boons' => '', 'low_until' => 0]);
    souls_nudge(2, $who, 1, 1); 
    if (souls_door(2, $who)['why'] === null) { echo "$key opened to somebody they hardly know\n"; }
    $db->exec('UPDATE v4_souls_known SET warm = 40, trust = 40, seen = 1 WHERE userid = 2 AND who = ?', [$who]); souls_forget(2);
    $r = souls_door(2, $who);
    $u = $db->row('SELECT hp, will, hospital, jail, money FROM users WHERE userid = 2');
    $f = heat_facts(2);
    $ok = match ($key) {
        'patch' => $u['hp'] == 100 && $u['hospital'] == 20, 'table' => $u['hp'] == 40 && $u['will'] == 35, 'alibi' => $u['jail'] == 30,
        'raid' => $f['points'] < 36, 'press' => $f['points'] < 31, 'room' => $f['low'] > time() + 7 * 3600 && $f['points'] < 39,
        'counter' => $r['why'] === 'There is nothing under the counter today.' || ($r['item'] !== '' && $u['money'] == 1000000 - $r['cost'] && $r['cost'] > 0),
        'car' => heat_boon(2, 's_car'), default => array_filter($d['gives'], fn ($n, $kind) => souls_bonus(2, $kind) !== $n, ARRAY_FILTER_USE_BOTH) === [] };
    if (!$ok || ($r['why'] !== null && $key !== 'counter')) { echo "$key: ", json_encode([$r, $u, $f['boons'], $f['points']]), "\n"; }
    if ($r['why'] === null) {
        $db->exec("UPDATE v4_souls_me SET door_day = '2000-01-01' WHERE userid = 2"); souls_forget(2);
        if (souls_door(2, $who)['why'] === null || souls_known(2)[$who]['trust'] !== 40 - MCC_SOULS_DOOR_TRUST) { echo "$key opened twice\n"; }
    }
}
$db->exec('UPDATE users SET hospital = 0, jail = 0, hp = maxhp WHERE userid = 2');
heat_change(2, fn () => ['points' => 0, 'boons' => '', 'low_until' => 0]);
echo 'done';
"""

DAYS = r"""
$db->exec("UPDATE v4_souls SET city = 0, state = '', until = 0, spouse = '', ex = '', since = 0"); $db->exec('DELETE FROM v4_souls_news');
$db->exec("INSERT IGNORE INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES (902, 'Elsewhere', '', 1)");
$GLOBALS['mcc_souls'] = null; unset($GLOBALS['mcc_souls']);
$msgs = fn () => (int)$db->value('SELECT COUNT(*) FROM v4_phone_msgs WHERE userid = 2');
foreach (array_keys(souls_books()['people']) as $who) { souls_nudge(2, $who, 40, 10); }
$db->exec('UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid = 2');
$was = $msgs();
if (souls_day('hurt') !== 'hurt') { echo "nobody was hurt\n"; }
$x = $db->row("SELECT who, until FROM v4_souls WHERE state = 'hurt'");
if (souls_where(souls_people()[$x['who']])['place'] !== 'The infirmary' || $x['until'] < time() + 2 * 86400) { echo "not in the infirmary\n"; }
if ($msgs() <= $was) { echo "a friend was not told\n"; }
if ($db->value("SELECT text FROM v4_wire WHERE kind = 'event' ORDER BY id DESC LIMIT 1") !== $db->value('SELECT text FROM v4_souls_news ORDER BY id DESC LIMIT 1')) { echo "the Wire was not told\n"; }
$db->exec("UPDATE v4_souls SET until = 1 WHERE state = 'hurt'");
souls_day('odd');
if ((int)$db->value("SELECT COUNT(*) FROM v4_souls WHERE state = 'hurt'") !== 0) { echo "still hurt\n"; }
if (souls_day('move') !== 'move' || (int)$db->value("SELECT COUNT(*) FROM v4_souls WHERE state = 'away' AND city > 0") !== 1) { echo "nobody moved\n"; }
$db->exec("UPDATE v4_souls SET until = 1 WHERE state = 'away'");
souls_day('odd');
if ((int)$db->value('SELECT COUNT(*) FROM v4_souls WHERE city > 0') !== 0) { echo "nobody came home\n"; }
$db->exec("UPDATE v4_souls_ties SET val = 90 WHERE (a = 'con' AND b = 'perpetua') OR (a = 'perpetua' AND b = 'con')");
if (souls_day('wed') !== 'wed' || $db->value("SELECT spouse FROM v4_souls WHERE who = 'con'") !== 'perpetua' || $db->value("SELECT spouse FROM v4_souls WHERE who = 'perpetua'") !== 'con') { echo "no wedding\n"; }
if ((int)$db->value('SELECT MAX(ABS(val)) FROM v4_souls_ties') > 100) { echo "a tie past its end\n"; }
foreach (['quarrel', 'makeup'] as $k) { if (!in_array(souls_day($k), [$k, 'split'], true)) { echo "no $k\n"; } }
if (strpbrk(implode('', array_column(souls_latest(50), 'text')), '{}') !== false) { echo "words left in the news\n"; }
$db->exec("UPDATE v4_souls SET city = 0, state = '', until = 0, spouse = '', ex = '', since = 0"); $db->exec('DELETE FROM cities WHERE cityid = 902'); $db->exec('DELETE FROM v4_souls_known WHERE userid = 2');
echo 'done';
"""


def ready():
    """player1 in the first city with everything, and nothing done today"""
    sql("UPDATE users SET level = 10, money = 500000, jail = 0, hospital = 0, hp = maxhp, location = (SELECT MIN(cityid) FROM cities) WHERE userid IN (2, 3)")
    for t in ("known", "me", "deeds", "due", "asks"):
        sql(f"DELETE FROM v4_souls_{t} WHERE userid IN (2, 3)")
    sql("DELETE FROM v4_phone_msgs WHERE userid = 2")


def talking(base, s):
    ready()
    page = s.get("/souls.php")[2]
    links = re.findall(r"<li><a href='souls.php\?who=(\w+)'>", page)
    check(len(links) >= 3 and "A stranger" in page, "there are people about, and none of them known yet", links)
    a, b = links[0], links[1]
    page = s.get(f"/souls.php?who={a}")[2]
    name = php(f"echo souls_e(souls_person('{a}')['name']);")       # as the page writes it: one of them has a name in quotes
    check("Say something" in page and name not in page, "a stranger has no name")
    out = s.get("/souls.php", {"do": "talk", "who": a})[2]
    check("expired" in told(out) and num("SELECT COUNT(*) FROM v4_souls_known WHERE userid = 2") == 0, "nothing happens without a token", told(out))
    page = s.get("/souls.php", {"do": "talk", "who": a, "verf": token(s.get(f"/souls.php?who={a}")[2])})[2]
    seq = re.search(r"name='seq' value='(\d+)'", page)
    check(seq is not None and page.count("name='way'") >= 2, "saying something begins a conversation, with a choice of answers")
    check(one("SELECT now FROM v4_souls_me WHERE userid = 2").find(f"{a}:first") > 0, "the first meeting comes first")
    again = s.get(f"/souls.php?who={a}")[2]
    check(f"value='{seq.group(1)}'" in again, "it is still there when the page is opened again")
    form = {"do": "say", "who": a, "seq": seq.group(1), "way": "0"}
    for what, bad in (("an answer that was not offered", {"way": "7"}), ("an old number", {"seq": "999"}), ("somebody else's conversation", {"who": b}), ("nobody", {"who": "zzz"})):
        r = s.get("/souls.php", {**form, **bad, "verf": token(s.get(f'/souls.php?who={a}')[2])})[2]
        check("o-info" in r and num("SELECT MAX(warm) FROM v4_souls_known WHERE userid = 2") == 0, f"refused: {what}", told(r))
    # the same answer from several windows at once
    windows = [s]
    for _ in range(3):
        w = Session(base)
        w.login("player1", "playerpass1")
        windows.append(w)
    tokens = [token(w.get(f"/souls.php?who={a}")[2]) for w in windows]
    out = together([lambda w=w, t=t: w.get("/souls.php", {**form, "verf": t})[2] for w, t in zip(windows, tokens)])
    mem = one(f"SELECT mem FROM v4_souls_known WHERE userid = 2 AND who = '{a}'")
    check(sum("o-win" in p for p in out) == 1 and num(f"SELECT warm FROM v4_souls_known WHERE userid = 2 AND who = '{a}'") in range(2, 9), "one answer, however many times it is sent at once", [told(p) for p in out])
    check(name in s.get(f"/souls.php?who={a}")[2] and "remembers" in s.get(f"/souls.php?who={a}")[2], "now they have a name, and they remember", mem)
    tokens = [token(w.get(f"/souls.php?who={b}")[2]) for w in windows]
    together([lambda w=w, t=t: w.get("/souls.php", {"do": "talk", "who": b, "verf": t})[2] for w, t in zip(windows, tokens)])
    check(num("SELECT talks FROM v4_souls_me WHERE userid = 2") == 2 and num("SELECT seq FROM v4_souls_me WHERE userid = 2") == 2, "sitting down four times at once is one conversation")
    t = token(s.get("/souls.php?who=" + b)[2])
    r = s.get("/souls.php", {"do": "talk", "who": a, "verf": t})[2]
    check("today" in told(r) and num("SELECT talks FROM v4_souls_me WHERE userid = 2") == 2, "one conversation a day with each of them", told(r))
    sql("UPDATE v4_souls_me SET talks = 3 WHERE userid = 2")
    r = s.get("/souls.php", {"do": "talk", "who": links[2], "verf": token(s.get("/souls.php?who=" + b)[2])})[2]
    check("hoarse" in told(r), "three in a day in all", told(r))
    return a, b, windows


def presents(s, a, windows):
    item = num("SELECT MIN(itmid) FROM items")
    sql("DELETE FROM inventory WHERE inv_userid = 2")
    php(f"item_add(2, {item}, 3);")
    have = lambda: num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid = {item}")
    warm = num(f"SELECT warm FROM v4_souls_known WHERE userid = 2 AND who = '{a}'")
    t = token(s.get(f"/souls.php?who={a}")[2])
    r = s.get("/souls.php", {"do": "gift", "who": a, "item": "99999", "verf": t})[2]
    check("not got that" in told(r), "you cannot give what you have not got", told(r))
    tokens = [token(w.get(f"/souls.php?who={a}")[2]) for w in windows]
    together([lambda w=w, t=t: w.get("/souls.php", {"do": "gift", "who": a, "item": item, "verf": t})[2] for w, t in zip(windows, tokens)])
    check(have() == 2 and num(f"SELECT warm FROM v4_souls_known WHERE userid = 2 AND who = '{a}'") != warm, "a present leaves the bag once, and is one a day", have())
    check(num(f"SELECT COUNT(*) FROM v4_souls_known WHERE userid = 2 AND who = '{a}' AND mem LIKE '%gift%'") == 1, "and it is remembered")


def tales(s, a, b):
    sql(f"UPDATE v4_souls_known SET seen = 1, warm = 30, trust = 30 WHERE userid = 2")
    t = lambda: token(s.get(f"/souls.php?who={a}")[2])
    r = s.get("/souls.php", {"do": "tell", "who": a, "about": b, "what": "secret", "verf": t()})[2]
    check("do not know anything" in told(r), "a secret has to be known before it can be told", told(r))
    r = s.get("/souls.php", {"do": "tell", "who": a, "about": a, "what": "ill", "verf": t()})[2]
    check("think better" in told(r), "nobody is told about themselves", told(r))
    php(f"souls_nudge(2, '{b}', 0, 0, 0, [], ['secret' => 1]);")
    tie = num(f"SELECT COALESCE(MAX(val), 0) FROM v4_souls_ties WHERE a = '{a}' AND b = '{b}'")
    r = s.get("/souls.php", {"do": "tell", "who": a, "about": b, "what": "secret", "verf": t()})[2]
    check("Between the two of you" in r and num(f"SELECT val FROM v4_souls_ties WHERE a = '{a}' AND b = '{b}'") < tie or tie == 0, "telling it moves the two of them apart", told(r))
    check(num("SELECT COUNT(*) FROM v4_souls_news WHERE kind = 'talk'") >= 1, "and the city hears that there is talk")
    sql(f"INSERT INTO v4_souls_due (userid, who, at, kind) VALUES (2, '{b}', 1, 'secret')")
    s.get("/souls.php")
    g = num(f"SELECT grudge FROM v4_souls_known WHERE userid = 2 AND who = '{b}'")
    check(g == 45 and num("SELECT COUNT(*) FROM v4_souls_due WHERE userid = 2 AND at <= UNIX_TIMESTAMP()") == 0, "days later it gets back to them, and they mind", g)
    page = s.get(f"/souls.php?who={b}")[2]
    check("Not speaking to you" in page and "Put things right" in page, "and they turn their chair round")
    check(php(f"echo souls_like(2, '{b}') < 0 ? 'cold' : 'warm', souls_friend(2, '{b}') ? 1 : 0, souls_like(3, '{b}'), souls_like(2, 'nobody');") == "cold000", "souls_like() says so to anybody who asks")
    sql(f"UPDATE v4_souls_known SET cooled = cooled - 5 * 86400 WHERE userid = 2 AND who = '{b}'")
    check(php(f"echo souls_known(2)['{b}']['grudge'];") == "35", "a grudge wears off by the day")


def asks(s, a, b, windows):
    sql("DELETE FROM v4_souls_asks WHERE userid = 2")
    sql("UPDATE v4_souls_known SET grudge = 0, warm = 30 WHERE userid = 2")
    sql(f"INSERT INTO v4_souls_asks (userid, who, day, kind, want, target, base, pay, until) VALUES (2, '{a}', CURDATE(), 'carry', '{b}', 1, 0, 500, UNIX_TIMESTAMP() + 9999)")
    n = one("SELECT id FROM v4_souls_asks WHERE userid = 2")
    r = s.get("/souls.php", {"do": "done", "who": a, "ask": n, "verf": token(s.get(f"/souls.php?who={a}")[2])})[2]
    check("nothing of that kind" in told(r), "a parcel cannot be handed to the one who sent it", told(r))
    cash = num("SELECT money FROM users WHERE userid = 2")
    tokens = [token(w.get(f"/souls.php?who={b}")[2]) for w in windows]
    together([lambda w=w, t=t: w.get("/souls.php", {"do": "done", "who": b, "ask": n, "verf": t})[2] for w, t in zip(windows, tokens)])
    check(num("SELECT money FROM users WHERE userid = 2") == cash + 500, "it is paid for once, however often it is handed over at once", num("SELECT money FROM users WHERE userid = 2") - cash)
    check(num(f"SELECT COUNT(*) FROM v4_souls_known WHERE userid = 2 AND who = '{a}' AND mem LIKE '%favour%'") == 1, "and it is not forgotten")
    r = php(rf"""
        $n = 0; $kinds = [];
        for ($u = 1; $u < 60; $u++) {{ foreach (souls_people() as $p) {{ $a = souls_wants($p, ['warm' => 50, 'grudge' => 0, 'userid' => $u], 20); if ($a) {{ $kinds[$a['kind']] = 1; $n++; if ($a['pay'] > phone_day(20) * 0.045 || strpbrk($a['words'] . $a['short'], '{{}}') !== false) {{ echo json_encode($a); }} }} }} if ($u === 8) {{ break; }} }}
        $db->exec("UPDATE v4_souls_me SET paid = 2, day = CURDATE() WHERE userid = 2");
        $db->exec("DELETE FROM v4_souls_asks WHERE userid = 2"); $db->exec("INSERT INTO v4_souls_asks (userid, who, day, kind, target, base, pay, until) VALUES (2, '{a}', CURDATE(), 'gym', 3, ?, 500, UNIX_TIMESTAMP() + 9999)", [progress_get(2, 'gym')]);
        $id = (int)$db->value('SELECT id FROM v4_souls_asks WHERE userid = 2');
        $x = souls_done(2, '{a}', $id)['why'] === null ? 'early' : 'waits';
        progress_add(2, 'gym', 3); souls_forget(2); $y = souls_done(2, '{a}', $id);
        echo $n > 40 && count($kinds) >= 4 ? 'plenty ' : json_encode($kinds), $x, ' ', json_encode([$y['why'], $y['money'] ?? null]);""")
    check(r == "plenty waits [null,0]", "what they want is fair, is counted from when you said yes, and is paid for twice a day at most", r)


def elsewhere(s, a):
    sql("DELETE FROM v4_souls_deeds WHERE userid = 2")
    r = php("$q = count($db->queries ?? []); progress_add(2, 'crimes'); progress_add(2, 'crimes'); foreach ($GLOBALS['mcc_fight_listeners'] as $f) { $f(['userid' => 2] + $db->row('SELECT * FROM users WHERE userid = 2'), $db->row('SELECT * FROM users WHERE userid = 3'), 'mug', ['bot_money' => 0, 'stole' => 0, 'exp' => 0, 'hospital' => 0, 'respect' => 0, 'notes' => []]); }"
            " echo $db->value(\"SELECT GROUP_CONCAT(deed, n ORDER BY deed) FROM v4_souls_deeds WHERE userid = 2\");")
    check(r.endswith("crimes2,mug1"), "crimes and muggings are seen", r)
    sql("UPDATE v4_souls_known SET warm = 50 WHERE userid = 2")
    s.get("/souls.php")
    was = one("SELECT GROUP_CONCAT(warm ORDER BY who) FROM v4_souls_known WHERE userid = 2")
    s.get("/souls.php")
    check(was != one("SELECT GROUP_CONCAT(50 ORDER BY who) FROM v4_souls_known WHERE userid = 2") and was == one("SELECT GROUP_CONCAT(warm ORDER BY who) FROM v4_souls_known WHERE userid = 2"), "people make up their minds about it, once", was)
    php(f"phone_say(2, 'con', 'It is only <me>.'); phone_say(2, 'con', 'Later on.', time() + 9999);")
    page = s.get("/phone.php")[2]
    check("phone.php?who=con" in page and "Con Rafferty" in page, "somebody who rings is on the telephone")
    page = s.get("/phone.php?who=con")[2]
    check("It is only &lt;me&gt;." in page and "Later on" not in page and num("SELECT COUNT(*) FROM v4_phone_msgs WHERE userid = 2 AND seen = 0 AND who = 'con'") == 1, "and can be read, and what is not sent yet cannot")
    at = php(f"echo souls_where(souls_people()['{a}'])['at'];")
    page = s.get(f"/streets.php?at={at}")[2]
    check(f"souls.php?who={a}" in page, "the streets say who is there")
    sql("UPDATE users SET jail = 30 WHERE userid = 2")
    page = s.get(f"/souls.php?who={a}")[2]
    r = s.get("/souls.php", {"do": "gift", "who": a, "item": "1", "verf": token(page)})[2] if token(page) else ""
    check("You are in a cell" in page and (r == "" or "bars" in told(r)), "from a cell you can ring, and that is all", told(r))
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def main():
    port = int(os.environ.get("MCC_TEST_PORT", "8841"))
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(port) as server:
        s = Session(server.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        r = php(BOOKS)
        check(r.endswith(" fine") and int(r.split()[0]) >= 30, "everybody in the books is whole: a day, a face, a secret, a door, and scenes that can be played", r)
        a, b, windows = talking(server.base, s)
        presents(s, a, windows)
        tales(s, a, b)
        asks(s, a, b, windows)
        elsewhere(s, a)
        r = php(MONTH)
        check(r == "fine", "no scene comes round twice in a month", r)
        r = php(DOORS)
        check(r == "done", "each door does what it says, for a friend, and then stays shut a while", r)
        r = php(DAYS)
        check(r == "done", "people are hurt and mend, move and come home, marry and fall out, and the city hears of it", r)
        sql("UPDATE settings SET conf_value = CURDATE() - INTERVAL 1 DAY WHERE conf_name = 'engine_souls_day'")
        sql("UPDATE v4_souls SET state = '', until = 0, city = 0")          # nobody is due to mend or come home today: that would be news of its own
        news = num("SELECT COUNT(*) FROM v4_souls_news")
        together([lambda w=w: w.get("/index.php") for w in windows])
        check(one("SELECT conf_value = CURDATE() FROM settings WHERE conf_name = 'engine_souls_day'") == "1" and num("SELECT COUNT(*) FROM v4_souls_news") - news <= 1, "the day goes by once, whoever opens the first page")
        ready()
        php(f"foreach (array_keys(souls_people()) as $w) {{ souls_nudge(2, $w, 60, 60, 0, ['said', 'So it goes.'], ['seen' => 5, 'secret' => 1]); }}")
        for page in ("souls.php", f"souls.php?who={a}", "phone.php", "streets.php"):
            body = s.get("/" + page)[2]
            q = int(re.search(r"(\d+) queries", body).group(1))
            check("Fatal" not in body and "Warning:" not in body and "Something broke" not in body and q <= 24, f"{page} in {q} queries")
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
