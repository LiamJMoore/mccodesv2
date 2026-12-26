#!/usr/bin/env python3
"""The card rooms: the rules are poker's, no chip is made or lost, nobody is sent a card they should not see, and everything happens once."""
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
RANKS = ["Ace", "2", "3", "4", "5", "6", "7", "8", "9", "10", "Jack", "Queen", "King"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def tone(page):
    m = re.search(r"data-outcome='(\w+)'", page)
    return m.group(1) if m else ""


def said(page):
    m = re.search(r"data-outcome='.*?</(?:section|div|article)>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0) if m else page[:300]))


def token(s, path):
    page = s.get(path)[2]
    return (re.search(r"name='verf' value='([^']+)'", page) or re.search(r"data-verf='([^']+)'", page)).group(1)      # the second when there is no form to press just now


def act(s, path, **post):
    return s.get(path, dict(post, verf=token(s, path)))[2]


def together(jobs):
    ready = [(s, p, dict(post, verf=token(s, p))) for s, p, post in jobs]
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p, post):
        gate.wait()
        out[i] = s.get(p, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """run a line of PHP inside the game, as the minute's upkeep would"""
    r = subprocess.run(["php", "-r", "global $db; $MCC_BOOT = 'public'; $_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => 'localhost']; $_SERVER['PHP_SELF'] = '/test.php'; require 'engine/boot.php'; " + code],
                       cwd=ROOT, capture_output=True, text=True)
    return r.stdout + r.stderr


ROOMS, CUPS, CROSS = "/cardroom.php", "/cardroom.php?t=cups", "/crosstown.php"


def table(tid):
    r = sql(f"SELECT status, step, due, HEX(state), HEX(secret), room FROM v4_tables WHERE id = {tid}")[0]
    return {"status": r[0], "step": int(r[1]), "due": int(r[2]), "s": json.loads(bytes.fromhex(r[3])), "x": json.loads(bytes.fromhex(r[4]) or "[]"), "room": r[5]}


def put(tid, t):
    sql(f"UPDATE v4_tables SET state = 0x{json.dumps(t['s']).encode().hex()}, secret = 0x{json.dumps(t['x']).encode().hex()} WHERE id = {tid}")


def chair(t, uid):
    return next((n for n, p in enumerate(t["s"]["seats"]) if p and p["k"] == "u" and p["id"] == uid), -1)


def live(s, tid, step=0, post=None):
    return s.get(f"/cardroom_live.php?table={tid}&step={step}", post)


def hurry(tid):
    """let whatever is due next happen now"""
    sql(f"UPDATE v4_tables SET due = ROUND(UNIX_TIMESTAMP(NOW(3)) * 1000) - 5 WHERE id = {tid} AND due > 0")


def my_turn(s, tid, uid=2, tries=160):
    """play the regulars' moves until it is this player's turn"""
    for _ in range(tries):
        t = table(tid)
        if t["s"]["turn"] >= 0 and t["s"]["turn"] == chair(t, uid):
            return t
        if t["status"] == "closed" or chair(t, uid) < 0:
            return t
        hurry(tid)
        live(s, tid, t["step"])
    return table(tid)


def labels(page):
    return re.findall(r"aria-label='(\w+) of (\w+)'", page)


def label(card):
    return (RANKS[card % 13], ["spades", "hearts", "diamonds", "clubs"][card // 13])


def fresh():
    for t in ("tables", "table_chairs", "table_regulars", "table_ties", "table_people", "table_flow", "table_famous", "table_hands", "table_hand_of", "table_entries", "table_cups", "table_markers", "crosstown",
              "backroom_days", "backroom_players", "backroom_duels", "marks"):
        sql(f"DELETE FROM v4_{t}")
    sql("UPDATE users SET money = 100000, level = 20, jail = 0, hospital = 0, exp = 0, lastip = '127.0.0.1', lastip_login = '127.0.0.1'")
    for medal in ("pots_10", "pots_500", "tourneys_1", "tourneys_10"):       # a medal's money, for whoever happens to win, is not the table's
        sql(f"INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, '{medal}', 1 FROM users")


def rules():
    r = subprocess.run(["php", "-r", r"""
require 'engine/helpers.php'; require 'engine/mods/Backroom.php'; require 'engine/mods/TablesHand.php'; require 'engine/mods/Crosstown.php';
$c = fn (string $s): array => array_map(fn (string $x): int => strpos('A23456789TJQK', $x[0]) + 13 * strpos('shdc', $x[1]), explode(' ', $s));
$no = []; $is = function (bool $ok, string $what) use (&$no): void { if (!$ok) { $no[] = $what; } };
// hands in order, best first; each must beat the next
$order = ['As Ks Qs Js Ts 2h 3d', '9s 8s 7s 6s 5s Ah Ad', '5h 4h 3h 2h Ah Kd Kc', 'As Ah Ad Ac 2s 3s 4s', 'Ks Kh Kd Kc As 2h 2d', 'As Ah Ad Ks Kh 2c 3c', 'Ks Kh Kd As Ah 2c 3c', 'Ah 9h 7h 4h 2h Kd Kc', 'Kh Qh 7h 4h 2h Ad Ac',
  'As Kh Qd Jc Ts 2h 3d', '6s 5h 4d 3c 2s Kh Kd', '5s 4h 3d 2c As Kh Qd', 'As Ah Ad Kc 9s 4h 3d', 'As Ah Kd Kc Qs 4h 3d', 'As Ah Kd Kc Js Jh 3d', 'As Ah 2d 2c Ks 4h 3h', 'As Ah Kd 9c 7s 4h 3d', 'As Ah Qd 9c 7s 4h 3d', 'As Kh Jd 9c 7s 4h 3d', 'As Kh Jd 9c 6s 4h 3d'];
foreach ($order as $i => $h) { if ($i) { $is(tables_rank($c($order[$i - 1])) > tables_rank($c($h)), "{$order[$i - 1]} should beat {$h}"); } }
$is(tables_rank($c('As Kh Qd Jc 9s 2h 3d')) === tables_rank($c('Ah Kd Qc Js 9h 4d 5c')), 'the sixth and seventh cards do not count');
$is(tables_rank($c('2s 2h Ts Jd Qc Kh Ad')) === tables_rank($c('3s 2d Ts Jd Qc Kh Ad')), 'the board plays');

$seat = function (array $chips, array $bets, array $fold = []) : array {        // chips left, chips put in
  $s = tables_blank(5, 10); $s['btn'] = 0; $s['step'] = 5;
  foreach ($chips as $n => $k) { $s['seats'][$n] = ['in' => 1, 'put' => $bets[$n], 'fold' => in_array($n, $fold, true) ? 1 : 0, 'from' => $k + $bets[$n]] + tables_chair('u', $n + 1, "p{$n}", $k); }
  $s['street'] = 3; $s['next'] = 'show'; return $s; };
// three all in for 100, 300, 500, and one who folded 200: main 100*4, first side 200*2+100, second 200
$s = $seat([0, 0, 0, 300], [100, 300, 500, 200], [3]);
$is(array_column(tables_pots($s), 'sum') === [400, 500, 200] && array_column(tables_pots($s), 'who') === [[0, 1, 2], [1, 2], [2]], 'side pots: ' . json_encode(tables_pots($s)));
$s['board'] = $c('2s 7h 9d Jc 3s'); $x = ['deck' => [], 'hole' => [$c('Jh Js'), $c('9h 9s'), $c('Ah Kd'), $c('2h 2d')]];
tables_award($s, $x, [0, 0]);
$is(array_column($s['seats'], 'chips') === [400, 500, 200, 300], 'the short stack takes only the main pot: ' . json_encode(array_column(array_filter($s['seats']), 'chips')));
// an odd chip in a split goes to the first on the button's left
$s = $seat([0, 0, 0], [35, 35, 35]); $s['board'] = $c('As Kh Qd Jc Ts'); tables_award($s, ['hole' => [$c('2h 3d'), $c('2d 3c'), $c('2c 3h')]], [0, 0]);
$is(array_sum(array_column($s['seats'], 'chips')) === 105 && $s['end']['won'] === [1 => 35, 2 => 35, 0 => 35], 'a three-way tie');
$s = $seat([0, 0, 50], [35, 35, 1], [2]); $s['board'] = $c('As Kh Qd Jc Ts'); tables_award($s, ['hole' => [$c('2h 3d'), $c('2d 3c'), $c('2c 3h')]], [0, 0]);
$is($s['seats'][1]['chips'] === 36 && $s['seats'][0]['chips'] === 35, 'the odd chip goes left of the button: ' . json_encode($s['end']['won']));
// the house: 2 percent, no more than two big blinds, nothing before a flop
foreach ([[100, 4], [5000, 20]] as [$bet, $cut]) { $s = $seat([0, 0], [$bet, $bet]); $s['board'] = $c('2s 7h 9d Jc 3s'); tables_award($s, ['hole' => [$c('Ah Ad'), $c('Kh Kd')]], [2, 20]); $is($s['rake'] === $cut && $s['seats'][0]['chips'] === 2 * $bet - $cut, "rake on {$bet}: {$s['rake']}"); }
$s = $seat([0, 0], [100, 100], [1]); tables_award($s, ['hole' => []], [2, 20]); $is($s['rake'] === 0, 'no flop, no rake');

// two to play: the button has the small blind and speaks first, then last
$deck = range(0, 51); $s = tables_blank(5, 10); $x = [];
foreach ([1, 4] as $n) { $s['seats'][$n] = tables_chair('u', $n, 'p', 1000); }
tables_deal($s, $x, [1, 4], $deck);
$b = $s['btn']; $is($s['sbs'] === $b && $s['turn'] === $b && $s['seats'][$b]['put'] === 5, 'heads up blinds');
tables_act($s, $s['turn'], 'call'); $is($s['turn'] === $s['bbs'], 'the big blind has a move left');
$is(tables_act($s, $b, 'check') !== null, 'nobody moves out of turn');
tables_act($s, $s['turn'], 'check'); $is($s['next'] === 'street', 'then the flop'); tables_street($s, $x);
$is(count($s['board']) === 3 && $s['turn'] === $s['bbs'], 'after the flop the big blind speaks first');
// a short all-in does not open the betting again for somebody who has acted
$s = tables_blank(5, 10); $x = [];
foreach ([1000, 1000, 1000, 130] as $n => $k) { $s['seats'][$n] = tables_chair('u', $n + 1, 'p', $k); }
$s['btn'] = 2; $s['sbs'] = 3; $s['bbs'] = 2;           // so that the blinds are 3 and 0
tables_deal($s, $x, [0, 1, 2, 3], $deck);
$who = $s['turn']; tables_act($s, $who, 'raise', 100);
while ($s['turn'] !== 3) { tables_act($s, $s['turn'], $s['turn'] === 0 ? 'call' : 'call'); }
$is(tables_act($s, 3, 'raise', 130) === null, 'all in for less than a raise is allowed');
$l = tables_legal($s, $s['turn']); $is($l['to_call'] > 0, 'they must be able to call the rest');
while ($s['turn'] >= 0 && $s['turn'] !== $who) { tables_act($s, $s['turn'], 'call'); }
$l = tables_legal($s, $who); $is($l['to_call'] === 30 && $l['max'] === 0, 'the first raiser may call 30 more, not raise: ' . json_encode($l));

// a regular is given the public table and two cards; no other card is anywhere in it before it is shown
$s = tables_blank(5, 10); $x = []; foreach ([0, 1, 2] as $n) { $s['seats'][$n] = tables_chair('r', $n + 1, 'p', 1000); }
$one = $s; tables_deal($one, $x, [0, 1, 2], range(0, 51)); $s['btn'] = $one['btn'];
$same = true; $first = null;
for ($i = 0; $i < 20; $i++) { $a = $s; $x = []; $a['bbs'] = $one['btn']; $a['sbs'] = ($one['btn'] + 2) % 3; $d = range(0, 51); shuffle($d); tables_deal($a, $x, [0, 1, 2], $d); $first ??= json_encode($a); $same = $same && json_encode($a) === $first; }
$is($same, 'the public table is the same whatever was dealt');

// Crosstown
$g = fn (int $line, int $n): int => $line * 9 + $n - 1;
foreach ([[[$g(0, 3), $g(0, 5), $g(0, 4)], 9], [[$g(0, 3), $g(1, 5), $g(2, 4)], 4], [[$g(0, 3), $g(1, 3), $g(2, 3)], 6], [[$g(2, 1), $g(2, 9), $g(2, 4)], 3], [[$g(0, 3), $g(1, 3), $g(2, 9)], 1], [[$g(0, 3), $g(1, 4), $g(2, 9)], 0], [[$g(0, 9), $g(1, 1), $g(2, 2)], 0]] as [$cards, $n]) { $is(crosstown_line($cards)[0] === $n, 'crosstown ' . json_encode($cards)); }
[$s, $x] = crosstown_new(); $seen = 0;
while (!$s['over']) { $side = $s['turn']; $m = crosstown_think($s, $x[$side], $side); $is(crosstown_lay($s, $x, $side, ...$m), 'a regular lays a card it holds'); $seen++; }
$is($seen === 18 && $s['done'][0]['street'] === 'a' && $s['done'][1]['street'] === 'b', 'two rounds, and the sides change');
echo $no ? implode("\n", $no) : 'fine';"""], cwd=ROOT, capture_output=True, text=True)
    check(r.stdout == "fine", "hands rank, side pots, ties, odd chips, the house's share, blinds and short all-ins are as they should be; Crosstown scores as printed", r.stdout + r.stderr)
    r = subprocess.run(["php", "tools/dev/tables_sim.php", "600"], cwd=ROOT, capture_output=True, text=True)
    check(r.returncode == 0 and "Fatal" not in r.stdout + r.stderr, "600 hands between regulars: no move refused, no chip made or lost", (r.stdout + r.stderr)[-500:])


def sitting(s, many):
    fresh()
    s.get(ROOMS, {"do": "sit", "room": "k", "buy": 1000})
    s.get(ROOMS, {"do": "sit", "room": "k", "buy": 1000, "verf": "0" * 32})
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_tables") == 0, "no token, no chair")
    for room, buy in (("k", 390), ("k", 1010), ("k", 405), ("k", "abc"), ("v", 20000), ("zz", 1000), ("", 1000), ("night", 1000), ("m", 999999)):
        act(s, ROOMS, do="sit", room=room, buy=buy)
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_table_chairs") == 0, "too little, too much, not in tens, a room above your level and rooms that do not exist are refused")
    sql("UPDATE users SET level = 9 WHERE userid = 2")
    act(s, ROOMS, do="sit", room="b", buy=5000)
    check(money() == 100000, "the Boiler Room is for level 10")
    sql("UPDATE users SET level = 20 WHERE userid = 2")

    out = together([(x, ROOMS, {"do": "sit", "room": "k", "buy": 1000}) for x in many])
    check(money() == 99000 and num("SELECT COUNT(*) FROM v4_table_chairs") == 1 and num("SELECT SUM(staked) FROM v4_backroom_days WHERE game = 'hold'") == 1000, "five logins sitting down at once get one chair and pay once", (money(), sql("SELECT * FROM v4_table_chairs")))
    tid = num("SELECT table_id FROM v4_table_chairs WHERE userid = 2")
    page = s.get(f"/cardroom.php?table={tid}")[2]
    q = [int(re.search(r"(\d+) queries", s.get(p)[2]).group(1)) for p in (f"/cardroom.php?table={tid}", ROOMS, CUPS, "/cardroom.php?t=wall", "/cardroom.php?t=name", CROSS)]
    check(max(q) <= 24, f"no page takes more than 24 queries: {q}")
    check(page.count("class='cpu'>computer") >= 2 and "player1" in page, "the regulars are marked as computer players")
    act(s, ROOMS, do="sit", room="b", buy=5000)
    check(money() == 99000, "one chair at a time")
    check("sits down" in page and any(o[2].count("id='tb'") for o in out), "sitting down shows the table")
    return tid


def secrets(s, s2, tid):
    t = my_turn(s, tid)
    me = chair(t, 2)
    page, frag, other = s.get(f"/cardroom.php?table={tid}")[2], live(s, tid)[2], live(s2, tid)[2]
    mine = {label(c) for c in t["x"]["hole"][str(me)] if True} if isinstance(t["x"]["hole"], dict) else {label(c) for c in t["x"]["hole"][me]}
    board = {label(c) for c in t["s"]["board"]}
    check(set(labels(page)) == mine | board and set(labels(frag)) == mine | board, "you are sent your own two cards and the board, and no others", (labels(page), mine, board))
    check(set(labels(other)) == board and "tb-act" not in other, "somebody watching is sent the board and nothing else", labels(other))
    # change every card the player may not know. What they are sent must not change by one letter
    clean = lambda p: re.sub(r"name='verf' value='\w+'|--gone:-\d+ms|data-wait='\d+'|, up in [\d:]+", "", p)
    before, before2 = clean(live(s, tid)[2]), clean(live(s2, tid)[2])
    holes = t["x"]["hole"]
    keys = list(holes.keys()) if isinstance(holes, dict) else range(len(holes))
    known = set(holes[str(me)] if isinstance(holes, dict) else holes[me]) | set(t["s"]["board"])
    rest = [c for c in range(51, -1, -1) if c not in known]
    was = json.loads(json.dumps(t["x"]))
    for k in keys:
        if int(k) != me and holes[k]:
            holes[k] = [rest.pop(), rest.pop()]
    t["x"]["deck"] = rest
    put(tid, t)
    after, after2 = clean(live(s, tid)[2]), clean(live(s2, tid)[2])
    check(before == after and before2 == after2 and len(before) > 2000, "changing everybody else's cards and the deck changes nothing you are sent")
    t["x"] = was
    put(tid, t)
    raw = page + frag + other + s.get(ROOMS)[2] + s2.get(ROOMS)[2]
    deck = json.dumps(was["deck"][:6])[1:-1].replace(" ", "")
    check('"hole"' not in raw and '"deck"' not in raw and deck not in raw, "nothing in any page looks like the deck")
    check(live(s, tid, t["step"])[0] == 204 and live(s, tid, 1)[0] == 200, "polling is answered with nothing when nothing has happened")
    check(live(Session(s.base), tid)[0] == 401 and live(s, 99999999)[0] == 404, "no login, no table; no such table, nothing")


def moves(s, many, tid):
    t = my_turn(s, tid)
    s_, me = t["s"], chair(t, 2)
    base = {"tn": s_["tn"]}
    live(s, tid, 0, dict(base, do="fold"))
    check(table(tid)["step"] == t["step"], "a move without a token does nothing")
    for bad in ({"tn": s_["tn"] + 1, "do": "fold"}, {"tn": s_["tn"] - 1, "do": "fold"}, dict(base, do="raise", to=1), dict(base, do="raise", to=999999), dict(base, do="win"), {"do": "fold"}, dict(base, do=["fold"])):
        live(s, tid, 0, dict(bad, verf=token(s, f"/cardroom.php?table={tid}")))
    check(table(tid)["step"] == t["step"], "old turns, raises out of range and made-up moves do nothing")
    # five logins call or check at the same moment
    need = s_["to"] > s_["seats"][me]["bet"]
    path = f"/cardroom.php?table={tid}"
    toks = [token(x, path) for x in many]
    gate = threading.Barrier(5)

    def go(x, tok):
        gate.wait()
        live(x, tid, 0, dict(base, do="call" if need else "check", verf=tok))
    th = [threading.Thread(target=go, args=a) for a in zip(many, toks)]
    [x.start() for x in th]
    [x.join() for x in th]
    now = table(tid)["s"]
    mine = [e for e in now["log"] if e[1] == me and e[2] != "blind"]
    before = [e for e in s_["log"] if e[1] == me and e[2] != "blind"]
    check(now["hand"] != s_["hand"] or len(mine) == len(before) + 1, "five logins making one move make it once", (before, mine))

    # the clock: with a bet to them they are folded, never called
    for _ in range(12):
        t = my_turn(s, tid)
        me = chair(t, 2)
        if t["s"]["to"] > t["s"]["seats"][me]["bet"]:
            break
        live(s, tid, 0, {"tn": t["s"]["tn"], "do": "check", "verf": token(s, path)})
    put_in = t["s"]["seats"][me]["put"]
    hurry(tid)
    live(s2_, tid)                                                                   # somebody else's look at the table is enough
    now = table(tid)["s"]
    p = now["seats"][me]
    check(p and (p["fold"] == 1 or now["hand"] != t["s"]["hand"]) and p["put"] == put_in and p["late"] == 1, "out of time with a bet to call: folded, and not a chip more goes in", p)
    # nothing to call: a check. Put the table in that state on purpose
    t = my_turn(s, tid)
    me, st = chair(t, 2), t["s"]
    gap = st["to"] - st["seats"][me]["bet"]
    st["seats"][me]["bet"] += gap
    st["seats"][me]["put"] += gap
    st["seats"][me]["chips"] -= gap
    st["seats"][me]["late"] = 0
    put(tid, t)
    hurry(tid)
    live(s2_, tid)
    now = table(tid)["s"]
    p = now["seats"][me]
    check(p and p["fold"] == 0 and any(e[1] == me and e[2] == "check" for e in now["log"]), "out of time with nothing to call: a check", (gap, p))


def leaving(s, many, tid):
    path = f"/cardroom.php?table={tid}"
    t = my_turn(s, tid)
    me = chair(t, 2)
    chips = t["s"]["seats"][me]["chips"]
    had, gave = money(), sum(p["chips"] + p["put"] for p in t["s"]["seats"] if p)
    out = together([(x, path, {"do": "leave"}) for x in many])
    now = table(tid)
    back = money() - had
    check(back >= chips and back <= chips + t["s"]["seats"][me]["bet"] and num("SELECT COUNT(*) FROM v4_table_chairs") == 0, "leaving in the middle of a hand folds it and pays the chips out once, for five logins at once", (chips, back))
    check(any("You get up" in o[2] for o in out) and num(f"SELECT returned FROM v4_backroom_days WHERE game = 'hold' AND userid = 2") == back, "what came back is in the Back Room's book")
    left = sum(p["chips"] + (p["put"] if p["in"] and now["s"]["street"] != "over" else 0) for p in now["s"]["seats"] if p)
    check(left + back in (gave, gave - now["s"]["rake"]) or now["s"]["hand"] != t["s"]["hand"], "every chip on the table is still somewhere", (gave, left, back, now["s"]["rake"]))
    check(one("SELECT SUM(pc) FROM (SELECT 1 AS pc FROM v3_ledger WHERE userid = 2 AND note LIKE '%got up from the table%' ORDER BY id DESC LIMIT 1) AS x") == "1", "the ledger says what it was")
    # gone without a word: the clock runs out twice, then the chair is given up and the chips come home
    fresh()
    act(s, ROOMS, do="sit", room="k", buy=1000)
    tid = num("SELECT table_id FROM v4_table_chairs WHERE userid = 2")
    for _ in range(14):
        sql(f"UPDATE v4_tables SET due = GREATEST(1, ROUND(UNIX_TIMESTAMP(NOW(3)) * 1000) - 900000) WHERE id = {tid}")
        php("tables_sweep();")
        if num("SELECT COUNT(*) FROM v4_table_chairs") == 0:
            break
    up = sql("SELECT up_why, up_got, up_net FROM v4_table_people WHERE userid = 2")[0]
    check(up[0] in ("away", "broke") and money() == 99000 + int(up[1]) and int(up[2]) == int(up[1]) - 1000, "somebody who walks away from the screen is dealt round, then cashed out, with nobody watching", (up, money()))


def together_at_table(s, s2):
    fresh()
    where = lambda uid: num(f"SELECT table_id FROM v4_table_chairs WHERE userid = {uid}")
    act(s, ROOMS, do="sit", room="k", buy=1000)
    act(s2, ROOMS, do="sit", room="k", buy=1000)
    tid = where(2)
    check(tid == where(3) and tid > 0, "two players in one room are put at one table")
    both = 0
    for _ in range(60):
        t = table(tid)
        holes = t["x"].get("hole") or {}
        holes = holes if isinstance(holes, dict) else {str(i): h for i, h in enumerate(holes)}
        a, b = chair(t, 2), chair(t, 3)
        if str(a) in holes and str(b) in holes and not t["s"]["show"] and t["s"]["street"] in (0, 1, 2, 3):
            both = 1
            break
        hurry(tid)
        live(s, tid)
    pa, pb = labels(live(s, tid)[2]), labels(live(s2, tid)[2])
    t = table(tid)
    check(both and not (set(pa) & {label(c) for c in holes[str(b)]}) and not (set(pb) & {label(c) for c in holes[str(a)]}) and {label(c) for c in holes[str(a)]} <= set(pa) and {label(c) for c in holes[str(b)]} <= set(pb),
          "neither of two players at one table is sent the other's cards", (pa, pb, holes))
    for x, uid in ((s, 2), (s2, 3)):
        act(x, f"/cardroom.php?table={tid}", do="leave")
    # let the hand end, then: the same device
    fresh()
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('test', 2, 1, UNIX_TIMESTAMP()), ('test', 3, 1, UNIX_TIMESTAMP())")
    act(s, ROOMS, do="sit", room="k", buy=1000)
    act(s2, ROOMS, do="sit", room="k", buy=1000)
    check(where(2) > 0 and where(3) > 0 and where(2) != where(3), "two accounts from one device are never put at the same table", (where(2), where(3)))
    fresh()
    sql("INSERT INTO v4_table_flow (day, a, b, amount, hands) VALUES (CURDATE(), 3, 2, 20000, 9)")
    act(s, ROOMS, do="sit", room="k", buy=1000)
    act(s2, ROOMS, do="sit", room="k", buy=1000)
    check(where(2) > 0 and where(3) > 0 and where(2) != where(3), "nor are two players between whom enough money has gone today")


def limits(s):
    fresh()
    sql("INSERT INTO v4_table_flow (day, a, b, amount, hands) VALUES (CURDATE(), 0, 2, 6000, 50)")
    p = act(s, ROOMS, do="sit", room="k", buy=1000)
    check(money() == 100000 and "regulars" in said(p), "up $6,000 on the regulars at level 20: they have had enough for today", said(p))
    fresh()
    act(s, "/backroom.php?t=book", do="limit", limit=500)
    sql("INSERT INTO v4_backroom_players (userid, day, day_limit, own_limit) VALUES (2, CURDATE(), 500, 500) ON DUPLICATE KEY UPDATE day = CURDATE(), day_limit = 500, own_limit = 500")
    act(s, ROOMS, do="sit", room="k", buy=1000)
    check(money() == 100000, "a player's own loss limit holds in the card rooms")
    act(s, ROOMS, do="sit", room="k", buy=500)
    check(money() == 99500, "and what is inside it is allowed")
    tid = num("SELECT table_id FROM v4_table_chairs WHERE userid = 2")
    act(s, f"/cardroom.php?table={tid}", do="topup", amount=500)
    check(money() == 99500, "bringing more is held to it too")
    act(s, CROSS, do="offer", to=0, stake=100)
    check(money() == 99500, "and so is a stake at Crosstown")
    act(s, CUPS, do="enter", room="night")
    check(money() == 99500 and num("SELECT COUNT(*) FROM v4_table_entries WHERE tries > 0") == 0, "and so is a tournament")


def tournaments(s, many, s2):
    fresh()
    together([(x, CUPS, {"do": "enter", "room": "night"}) for x in many])
    check(money() == 99000 and num("SELECT tries FROM v4_table_entries WHERE userid = 2") == 1, "five logins entering the Nightly at once pay one entry", money())
    tid = num("SELECT table_id FROM v4_table_chairs WHERE userid = 2")
    act(s, f"/cardroom.php?table={tid}", do="leave")
    check(money() == 100000 and num("SELECT COALESCE(SUM(tries), 0) FROM v4_table_entries") == 0, "leaving before it starts gives the entry back", money())
    act(s, CUPS, do="enter", room="night")
    tid = num("SELECT table_id FROM v4_table_chairs WHERE userid = 2")
    path, right, older = f"/cardroom.php?table={tid}", True, False
    for turn in range(800):
        t = table(tid)
        if t["status"] == "open" and (not older or turn % 50 == 49):
            older = True                                                             # the blinds go up by the clock, which this test has no time for: start a quarter of an hour in, and go on by as much now and then
            t["s"]["began"] -= 900000
            put(tid, t)
        if t["status"] == "closed" or chair(t, 2) < 0:
            break
        st = t["s"]
        if t["status"] == "open":
            sums = sum(p["chips"] + (p["put"] if p["in"] and st["street"] not in ("over", "idle") else 0) for p in st["seats"] if p)
            right = right and sums == 9000
        if st["turn"] >= 0 and st["turn"] == chair(t, 2):
            tok = re.search(r"name='verf' value='([^']+)'", live(s, tid)[2]).group(1)
            legal = re.search(r"max='(\d+)' step='\d+' value='(\d+)' inputmode", live(s, tid)[2])
            to = legal.group(1) if legal else 0
            live(s, tid, 0, {"tn": st["tn"], "do": "raise" if to else "call", "to": to, "verf": tok})
            if table(tid)["step"] == t["step"]:
                live(s, tid, 0, {"tn": st["tn"], "do": "call", "verf": token(s, path)})
            continue
        hurry(tid)
        live(s2, tid, t["step"])
    e = sql("SELECT place, prize FROM v4_table_entries WHERE userid = 2")[0]
    check(right and 1 <= int(e[0]) <= 6 and int(e[1]) == {1: 3705, 2: 1995}.get(int(e[0]), 0) and money() == 99000 + int(e[1]), "the Nightly is played out: nine thousand chips all the way, one place, the prize for it paid once", (right, e, money()))
    act(s, CUPS, do="enter", room="night")
    check(money() == 99000 + int(e[1]), "one Nightly a day")

    # Sunday: two players through, and the city plays it out by itself
    fresh()
    sql("INSERT INTO v4_table_cups (cup, starts, alive) VALUES ('2020W01', UNIX_TIMESTAMP() - 60, '[]')")
    sql("INSERT INTO v4_table_entries (cup, userid, tries, won, day) VALUES ('2020W01', 2, 1, 1, CURDATE()), ('2020W01', 3, 2, 1, CURDATE()), ('2020W01', 4, 2, 0, CURDATE())")
    a, b = threading.Thread(target=php, args=("tables_cup_tick();",)), threading.Thread(target=php, args=("tables_cup_tick();",))
    [x.start() for x in (a, b)]
    [x.join() for x in (a, b)]
    check(num("SELECT COUNT(*) FROM v4_tables WHERE room = 'final'") == 1 and num("SELECT COUNT(*) FROM v4_table_chairs WHERE spot = 'final'") == 2, "the final is laid once, for those who won a heat", sql("SELECT room, status, cup FROM v4_tables"))
    fid = num("SELECT id FROM v4_tables WHERE room = 'final'")
    f = table(fid)
    f["s"]["began"] -= 20000000                                                      # as if it had started some hours ago, so that the blinds have gone up
    put(fid, f)
    out = php("""for ($i = 0; $i < 90; $i++) { $id = (int)$db->value("SELECT `id` FROM `v4_tables` WHERE `room` = 'final' AND `status` <> 'closed' LIMIT 1"); if (!$id) { break; }
      $db->exec('UPDATE `v4_tables` SET `due` = `due` - 20000000 WHERE `id` = ?', [$id]); tables_tick($id); }""")
    c = sql("SELECT state, winner, prize FROM v4_table_cups")[0]
    got = {int(u): int(p) for u, p in sql("SELECT userid, prize FROM v4_table_entries")}
    check(c[0] == "done" and int(c[2]) == 28200 and got[4] == 0 and money(2) == 100000 + got[2] and money(3) == 100000 + got[3], "it plays to the end with nobody at a screen, and pays its places once", (c, got, money(2), money(3), out[-300:]))
    check(num("SELECT COUNT(*) FROM v4_table_chairs") == 0, "and every chair is given up")


def loans(s, many):
    fresh()
    sql("INSERT INTO v4_table_markers (userid, regular, amount, due) VALUES (2, 1, 200, UNIX_TIMESTAMP() + 600)")
    n = one("SELECT id FROM v4_table_markers")
    check("caught your sleeve" in s.get(ROOMS)[2], "a broke regular asks for a loan")
    together([(x, ROOMS, {"do": "lend", "marker": n}) for x in many])
    check(money() == 99800 and one("SELECT state FROM v4_table_markers") == "owed", "five logins lending at once lend once", money())
    sql("UPDATE v4_table_markers SET due = 1")
    php("tables_markers_due(); tables_markers_due();")
    m = sql("SELECT state, back FROM v4_table_markers")[0]
    check(m[0] in ("paid", "short") and 60 <= int(m[1]) <= 230 and money() == 99800 + int(m[1]), "it comes back once, with a little over or a good part short", (m, money()))


def crosstown(s, many, s2, s3):
    fresh()
    s.get(CROSS, {"do": "offer", "to": 3, "stake": 1000})
    for to, stake in ((2, 100), (999999, 100), (3, 105), (3, 5010), (3, 50)):
        act(s, CROSS, do="offer", to=to, stake=stake)
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_crosstown") == 0, "Crosstown: no token, yourself, nobody, and wrong stakes are refused")
    act(s, CROSS, do="offer", to=3, stake=1000)
    g = num("SELECT id FROM v4_crosstown")
    check(money() == 99000 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%Crosstown%'") > 0, "Crosstown: an offer puts the stake up and tells them")
    act(s3, CROSS, do="take", id=g)
    check(money(4) == 100000, "Crosstown: an offer to one player cannot be taken by another")
    act(s2, CROSS, do="drop", id=g)
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_crosstown") == 0, "Crosstown: said no to, the stake goes back")
    act(s, CROSS, do="offer", to=0, stake=1000)
    g = num("SELECT id FROM v4_crosstown")
    together([(s2, CROSS, {"do": "take", "id": g}), (s3, CROSS, {"do": "take", "id": g})] + [(x, CROSS, {"do": "drop", "id": g}) for x in many[:1]])
    st = sql("SELECT status, b FROM v4_crosstown")
    total = money(2) + money(3) + money(4)
    check((st and st[0][0] == "live" and total == 298000) or (not st and total == 300000), "Crosstown: two take it as it is taken back: one thing happens", (st, total))

    fresh()
    act(s, CROSS, do="offer", to=3, stake=1000)
    g = num("SELECT id FROM v4_crosstown")
    act(s2, CROSS, do="take", id=g)
    path = f"{CROSS}?game={g}"
    x = json.loads(one("SELECT secret FROM v4_crosstown"))
    lines = ["Red line", "Blue line", "Green line"]
    name = lambda c: f"{c % 9 + 1}, {lines[c // 9]}"
    sees = lambda q: set(re.findall(r"aria-label='(\d, \w+ line)'", q.get(path)[2]))
    check(sees(s) == {name(c) for c in x["a"]} and sees(s2) == {name(c) for c in x["b"]} and "No such game" in s3.get(path)[2], "Crosstown: each player is sent their own hand, and a stranger nothing", (sees(s), sees(s2), x))
    act(s, path, do="lay", step=1, card=x["a"][0], at=0)
    act(s2, path, do="lay", step=1, card=x["a"][0], at=0)
    act(s2, path, do="lay", step=1, card=x["b"][0], at=9)
    act(s2, path, do="lay", step=0, card=x["b"][0], at=0)
    check(num("SELECT step FROM v4_crosstown") == 1, "Crosstown: out of turn, a card you do not hold, a corner that is not there and an old page are refused")
    act(s2, path, do="lay", step=1, card=x["b"][0], at=4)
    check(num("SELECT step FROM v4_crosstown") == 2 and s2.get(f"/cardroom_live.php?cross={g}&step=2")[0] == 204 and s2.get(f"/cardroom_live.php?cross={g}&step=1")[0] == 200, "Crosstown: a card is laid, and the other page hears of it")
    # all the way to the end, whoever's turn it is; the last card sent by both at once
    for _ in range(20):
        r = sql("SELECT status, turn, step, state, secret FROM v4_crosstown")[0]
        if r[0] != "live":
            break
        who, side = (s, "a") if r[1] == "2" else (s2, "b")
        card, at = json.loads(r[4])[side][0], json.loads(r[3])["grid"].index(None)
        jobs = [(who, path, {"do": "lay", "step": r[2], "card": card, "at": at})]
        together([(q, path, jobs[0][2]) for q in many[:2]] if r[1] == "2" else jobs)
    r = sql("SELECT status, winner, step, state FROM v4_crosstown")[0]
    done = json.loads(r[3])["done"]
    a, b = sum(d["a"] for d in done), sum(d["b"] for d in done)
    want = {2: 100000, 3: 100000} if a == b else ({2: 100960, 3: 99000} if a > b else {2: 99000, 3: 100960})
    check(r[0] == "done" and len(done) == 2 and int(r[1]) == (0 if a == b else (2 if a > b else 3)) and {2: money(2), 3: money(3)} == want, "Crosstown: eighteen cards, the higher score is paid both stakes less 2%, once", (r[:3], a, b, money(2), money(3)))
    check(a == b or num("SELECT COALESCE(SUM(amount), 0) FROM v4_table_flow WHERE a IN (2, 3) AND b IN (2, 3)") == 1000, "Crosstown: what changed hands counts towards the pair's limit")

    fresh()
    act(s, CROSS, do="offer", to=3, stake=1000)
    g = num("SELECT id FROM v4_crosstown")
    act(s2, CROSS, do="take", id=g)
    sql("UPDATE v4_crosstown SET `until` = 5")
    threads = [threading.Thread(target=php, args=("crosstown_sweep();",)) for _ in range(2)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(money(2) == 100960 and money(3) == 99000, "Crosstown: a day without a move loses the game, once", (money(2), money(3)))
    fresh()
    sql("INSERT INTO v4_marks (mark, userid, first_at, last_at) VALUES ('test', 2, 1, UNIX_TIMESTAMP()), ('test', 3, 1, UNIX_TIMESTAMP())")
    act(s, CROSS, do="offer", to=3, stake=1000)
    act(s, CROSS, do="offer", to=0, stake=1000)
    g = num("SELECT MAX(id) FROM v4_crosstown")
    act(s2, CROSS, do="take", id=g)
    check(num("SELECT COUNT(*) FROM v4_crosstown") == 1 and money(3) == 100000 and one("SELECT status FROM v4_crosstown") == "offer", "Crosstown: one device cannot stake against itself, by name or by the open list")
    act(s, "/backroom.php?t=dice", do="offer", stake=100, to=0)
    p = act(s3, CROSS, do="practice")
    check("computer" in p and money(4) == 100000 and one("SELECT status FROM v4_crosstown WHERE regular > 0") == "live", "Crosstown: a game against a regular costs nothing")


def staff(srv, s):
    fresh()
    sql("INSERT INTO v4_table_flow (day, a, b, amount, hands, odd) VALUES (CURDATE(), 3, 2, 9000, 12, 5), (CURDATE(), 2, 3, 100, 1, 0)")
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    p = boss.get("/staff_tables.php")[2]
    check("Nearly all one way" in p and "Many odd folds" in p and "$8,900" in p, "staff see who has been losing to whom, and why it is worth a look")
    check("Hands between two players" in boss.get("/staff_tables.php?a=2&b=3")[2] and "Money over the card tables" not in s.get("/staff_tables.php")[2], "and players do not")


def main():
    global s2_
    proof = threading.Thread(target=rules)                   # needs no server or database, so it runs beside the rest
    proof.start()
    with Server(int(os.environ.get("MCC_TEST_PORT", 18990))) as srv:
        many = [Session(srv.base) for _ in range(5)]
        check(all(x.login("player1", "playerpass1")[0] for x in many), "player1 logs in")
        many[0].get("/index.php")
        s, s2, s3 = many[0], Session(srv.base), Session(srv.base)
        s2.login("player2", "playerpass2")
        s3.login("player3", "playerpass3")
        s2_ = s2
        [x.get("/index.php") for x in (s2, s3)]
        tid = sitting(s, many)
        secrets(s, s2, tid)
        moves(s, many, tid)
        leaving(s, many, num("SELECT table_id FROM v4_table_chairs WHERE userid = 2") or tid)
        together_at_table(s, s2)
        limits(s)
        tournaments(s, many, s2)
        loans(s, many)
        crosstown(s, many, s2, s3)
        staff(srv, s)
        fresh()
        proof.join()
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
