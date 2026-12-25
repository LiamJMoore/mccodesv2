<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/** What tests/v4/blackout.py needs done inside the game: the clock moved, a crowd made, and turns taken by many at once. Prints JSON. */
$MCC_BOOT = 'public';
$_SERVER['SCRIPT_NAME'] = '/blackout_engine.php';
require dirname(__DIR__, 2) . '/engine/boot.php';
global $db, $set;
[, $do] = $argv;
$n = fn (int $i): int => (int)($argv[$i] ?? 0);
$one = fn (string $sql, array $v = []): int => (int)$db->value($sql, $v, 0);
$ok = [];
$is = function (bool $good, string $what, mixed $detail = '') use (&$ok): void {
    $ok[] = [$good, $what, is_string($detail) ? $detail : json_encode($detail)];
};
switch ($do) {
    case 'rules':
        // ---- the hours
        $people = [];
        for ($i = 0; $i < 60; $i++) {
            $people[$i] = $i < 40 ? [19, 20, 21] : [6, 7];
        }
        [$a, $b] = blackout_hours($people);
        $is(in_array($a, range(17, 21), true) && in_array($b, range(4, 7), true), 'the first night is when most people play, and the second when the others do', [$a, $b]);
        $is(blackout_hours([]) === [20, 8], 'and with nobody to go by it is eight in the evening, and eight in the morning', blackout_hours([]));
        // ---- the bells
        $is(blackout_bell(1000, 999) === 0 && blackout_bell(1000, 1000) === 1 && blackout_bell(1000, 1180) === 2 && blackout_bell(1000, 99999) === 49, 'bells are counted from one');
        $is(blackout_act(15) === 1 && blackout_act(16) === 2 && blackout_act(33) === 2 && blackout_act(34) === 3 && array_sum(MCC_BO_ACTS) === MCC_BO_BELLS, 'the acts change where they should');
        // ---- the book
        $bad = [];
        foreach (MCC_BO_PLACES as $p => $x) {
            foreach (['lit' => 80.0, 'dim' => 50.0, 'dark' => 10.0] as $l) {
                for ($i = 1; $i < 9; $i++) {
                    [$k, $s] = blackout_there(3, $i, $p, $l);
                    if (count($s) !== 5 || count($s[3]) !== 3 || count($s[4]) !== 3) {
                        $bad[] = [$p, $k];
                    }
                }
            }
        }
        $is(count(blackout_book()) === 9 && $bad === [], 'every district has something going on, lit or dark, for either side', $bad);
        // ---- one bell
        $s = blackout_open(5);
        $is(count($s['l']) === 9 && abs(array_sum($s['l']) - 450) < 1, 'a night begins half and half', $s['l']);
        $two = blackout_open(5, [4 => [6, 0]]);
        $is($two['l'][4] === $s['l'][4] + MCC_BO_POSTS, 'and a little lighter where the Lamps are waiting');
        $move = function (array $hands) use ($s): float {
            $sum = 0;
            for ($i = 0; $i < 60; $i++) {
                $sum += blackout_ring(['l' => array_fill(0, 9, 50)] + $s, 5, 4, $hands)['l'][4] - 50;
            }
            return $sum / 60;
        };
        $put = fn (int $n, int $power, int $guard = 0): array => ['n' => $n, 'power' => $power, 'bold' => 0, 'guard' => $guard, 'water' => 0];
        [$one1, $crowd, $met] = [$move([4 => [0 => $put(1, 20)]]), $move([4 => [0 => $put(100, 2000)], 1 => [1 => $put(100, 800)]]), $move([4 => [0 => $put(1, 20), 1 => $put(1, 0, 20)]])];
        $is($one1 > 5 && $crowd > 15 && $met < $one1 - 4, 'one alone moves the map, a hundred move it further, and a guard takes it off again', [$one1, $crowd, $met]);
        // ---- the middle, all four ways
        $was = [];
        foreach ([[70, 10, 90], [70, 90, 10], [20, 10, 90], [20, 90, 10]] as [$light, $care, $nerve]) {
            $m = blackout_middle(['l' => array_fill(0, 9, $light), 'st' => [[$care, $nerve], [$care, $nerve]]] + $s, random_int(...));
            $was[] = $m['m'];
        }
        $is($was === ['surge', 'march', 'fire', 'sale'], 'what people did in the first act decides which of four things the second is', $was);
        $f = ['l' => array_fill(0, 9, 30), 'm' => 'fire', 'f' => [2, 100]] + $s;
        $wet = $put(20, 0);
        $wet['water'] = 240;
        $out = $f;
        for ($i = 16; $i <= 33; $i++) {
            $out = blackout_ring($out, 5, $i, $i < 22 ? [2 => [0 => $wet]] : []);
        }
        $is($out['f'] === null && $out['b'] === -1 && $out['x'] >= 0, 'a fire that enough people go to is put out', [$out['f'], $out['b']]);
        $f['f'][1] = 5000;
        for ($i = 16; $i <= 33; $i++) {
            $f = blackout_ring($f, 5, $i, []);
            $f['f'] = $f['f'] === null ? null : [2, 100];
        }
        $is($f['b'] === 2 && $f['x'] !== 2 && array_sum(blackout_count($f)) === 10, 'one that is not takes the district with it', [$f['b'], blackout_count($f)]);
        // ---- what is given
        $a = blackout_share(16, 20);
        $is($a['money'] > 0 && blackout_share(60, 20) === $a && blackout_share(0, 20)['money'] === 0 && abs(blackout_share(8, 20)['money'] * 2 - $a['money']) <= 20, 'the share is for turns, up to sixteen', $a);
        $part = array_map(fn (int $l): float => blackout_share(16, $l)['money'] / ordinary_day($l), [3, 60]);
        $is(abs($part[0] - $part[1]) < 0.01 && $part[0] < 0.25, 'and the same part of a day at level 3 and at level 60', $part);
        $c = fn (int $side): int => blackout_chance(['l' => array_fill(0, 9, 90), 'h' => array_fill(0, 9, [0, 0])] + $s, 5, 1, 2, ['side' => $side, 'gang' => true, 'post' => true])['chance'];
        $is($c(0) <= 85 && $c(1) >= 20 && $c(0) > $c(1), 'chances stay between twenty and eighty-five', [$c(0), $c(1)]);
        break;

    case 'plan':
        // from nothing: it is planned, told about a day ahead, put off if nobody was there to be told, and off is off
        blackout_put('engine_happening', '');
        $now = time();
        blackout_put('engine_blackout_due', 0);
        blackout_tick($now);
        $next = array_map(intval(...), explode(':', $set['engine_blackout_next']));
        $is(count($next) === 2 && $next[0] >= $now + 86400 && $next[1] > $next[0] + 5 * 3600 && $next[1] < $next[0] + 48 * 3600, 'two nights are planned, a day apart', $next);
        $is($one('SELECT COUNT(*) FROM v4_blackouts') === 0, 'and nobody is told yet');
        $late = $next[0] - 3 * 3600;
        blackout_put('engine_blackout_due', 0);
        blackout_tick($late);
        $all = $db->all('SELECT * FROM v4_blackouts ORDER BY id');
        $is(count($all) === 2 && (int)$all[0]['starts'] - $late >= MCC_BO_TOLD_LEAST && (int)$all[1]['starts'] > (int)$all[0]['ends'], 'told too late, it is put off to another day', $all);
        $is($one("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'The power will go%'") === 1, 'and it is on the wire once');
        $is(blackout_next()['state'] === 'told' && str_contains(blackout_scene([]), 'blackout.php'), 'it stands under the skyline');
        $t = courier_tell((string)$db->value("SELECT text FROM v4_wire WHERE text LIKE 'The power will go%'"));
        $is(($t['t'] ?? '') === 'dusk' && ($t['f']['what'] ?? '') !== '', 'and the paper knows what to make of it', $t);
        $is(blackout_move(time() + 7200) === null && blackout_next()['starts'] === time() + 7200 || abs(blackout_next()['starts'] - time() - 7200) < 3, 'staff can move it');
        $is(is_string(blackout_call(3600)), 'but not call a second one on top of it');
        $is(blackout_stop() === null && blackout_next() === null && $one("SELECT COUNT(*) FROM v4_blackouts WHERE state = 'off'") === 2, 'and call it off, both nights');
        // whoever got ready for either of them
        $first = blackout_tell([time() + 7200, time() + 90000]);
        $db->exec('UPDATE users SET money = 100000, energy = maxenergy WHERE userid IN (2, 3)');
        $cash = fn (int $who): int => $one('SELECT money FROM users WHERE userid = ?', [$who]);
        $paid = [];
        foreach ([[2, $first], [2, $first + 1], [3, $first + 1]] as [$who, $night]) {
            blackout_ready($who, $night, 'name', 0, 3);
            $paid[] = blackout_ready($who, $night, 'oil')['cost'] ?? 0;
        }
        $left = [$cash(2), $cash(3)];
        blackout_stop();
        blackout_stop();
        $is(min($paid) > 0 && $left === [100000 - $paid[0] - $paid[1], 100000 - $paid[2]] && $cash(2) === 100000 && $cash(3) === 100000, 'oil bought for a night that is called off is paid back, once', [$paid, $left, $cash(2), $cash(3)]);
        $is($one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%back for your can of oil%'") === 2, 'and they are told');
        $first = blackout_tell([time() - 60, time() + 90000]);
        blackout_settle($first, time(), 3);
        blackout_ready(3, $first + 1, 'name', 0, 3);
        blackout_ready(3, $first + 1, 'oil');
        $mid = $cash(3);
        blackout_stop();
        $is($mid < 100000 && $cash(3) === 100000, 'also when the first night had begun and only the second is called off', [$mid, $cash(3)]);
        $db->exec("DELETE FROM events WHERE evTEXT LIKE '%can of oil%'");
        $db->exec("DELETE FROM v3_ledger WHERE page = 'blackout.php'");
        $gang = $db->insert('gangs', ['gangNAME' => 'Tom &amp; Jerry&#039;s', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => 2, 'gangVICEPRES' => 2, 'gangCAPACITY' => 5, 'gangAMENT' => '']);
        $html = blackout_story_html(['say' => ["[[g:{$gang}]] came."]]);
        $is(!str_contains($html, '&amp;amp;') && html_entity_decode(strip_tags($html), ENT_QUOTES, 'ISO-8859-1') === "Tom & Jerry's came.", 'a gang is called what it is called in the story', $html);
        $db->exec('DELETE FROM gangs WHERE gangID = ?', [$gang]);
        blackout_put('engine_happening', 'off');
        blackout_put('engine_blackout_due', 0);
        $is(!blackout_tick() && is_string(blackout_call(0)) && blackout_levers() === [], 'with the happenings off there is no such thing');
        blackout_put('engine_happening', '');
        break;

    case 'shut':
        // the night $n(2) told, and the page closed on the switchboard
        $set['city_off'] = 'blackout';
        $has = fn (): array => [$db->value('SELECT state FROM v4_blackouts WHERE id = ?', [$n(2)]), $one('SELECT COUNT(*) FROM v4_blackout_bells WHERE night = ?', [$n(2)])];
        $left = $set['engine_blackout_left'] ?? '';
        $starts = $one('SELECT starts FROM v4_blackouts WHERE id = ?', [$n(2)]);
        blackout_put('engine_blackout_due', 0);
        blackout_tick($starts + 600);
        $is($has() === ['told', 0], 'while it is shut no night begins', $has());
        blackout_put('engine_blackout_due', 0);
        blackout_tick($starts + 86400);
        $is($has() === ['off', 0] && blackout_next() === null && ($set['engine_blackout_left'] ?? '') === $left, 'one that has gone by meanwhile has no ending, and leaves nothing behind', $has());
        blackout_put('engine_blackout_due', 0);
        break;

    case 'crowd':
        // $n(2) players who exist only here, half of them on each side of the night $n(3)
        $have = $one('SELECT MAX(userid) FROM users');
        $cols = array_diff(array_column($db->all('SHOW COLUMNS FROM users'), 'Field'), ['userid', 'username', 'login_name', 'email', 'level', 'user_level']);
        $list = '`' . implode('`, `', $cols) . '`';
        for ($i = 1; $i <= $n(2); $i++) {
            $id = $have + $i;
            $db->exec("INSERT INTO users (userid, username, login_name, email, level, user_level, {$list}) SELECT ?, ?, ?, ?, ?, 1, {$list} FROM users WHERE userid = 2", [$id, "crowd{$id}", "crowd{$id}", "crowd{$id}@example.test", $i % 2 ? 3 : 60]);
            blackout_join($id, $n(3), $i % 2);
        }
        echo json_encode([$have + 1, $have + $n(2)]);
        exit;

    case 'turns':
        // turns.. first last night bell: each takes one, all of them from here, one after another; many of these run side by side
        $out = ['ok' => 0, 'no' => [], 'ms' => []];
        for ($id = $n(2); $id <= $n(3); $id++) {
            $from = hrtime(true);
            $r = blackout_turn($id, $n(4), $n(5), $id % 9, $id % 3 === 0 ? 'bold' : 'careful', false);
            $out['ms'][] = round((hrtime(true) - $from) / 1e6, 1);
            if ($r['error'] === '') {
                $out['ok']++;
            } else {
                $out['no'][] = $r['error'];
            }
        }
        echo json_encode($out);
        exit;

    case 'settle':
        $from = hrtime(true);
        $r = blackout_settle($n(2), time(), 3);
        echo json_encode([(int)$r['bell'], $r['state'], round((hrtime(true) - $from) / 1e6, 1)]);
        exit;

    case 'pay':
        while (!blackout_pay($n(2))) {
        }
        echo '1';
        exit;

    case 'set':
        blackout_put($argv[2], $argv[3]);
        exit;

    case 'at':
        // the night $n(2) as if it were in the middle of bell $n(3)
        $at = time() - ($n(3) - 1) * MCC_BO_BELL - 20;
        $db->exec('UPDATE v4_blackouts SET starts = ?, ends = ? WHERE id = ?', [$at, $at + MCC_BO_BELLS * MCC_BO_BELL, $n(2)]);
        blackout_mark();
        blackout_put('engine_blackout_due', 0);
        exit;

    case 'fire':
        // the night $n(2) after its bell $n(3): one district on fire, another burnt out
        $s = blackout_after($n(2), $n(3));
        [$s['m'], $s['f'], $s['b']] = ['fire', [8, 80], 5];
        $db->exec('UPDATE v4_blackout_bells SET data = ? WHERE night = ? AND bell = ?', [json_encode($s), $n(2), $n(3)]);
        exit;

    case 'tell':
        echo blackout_tell([time() + $n(2), time() + $n(2) + 86400]);
        blackout_put('engine_blackout_due', time() + $n(2));
        exit;

    case 'bonus':
        echo json_encode([blackout_left(), array_sum(array_map(fn (string $k): int => blackout_bonus(2, $k), array_keys(MCC_BONUS_KINDS)))]);
        exit;
}
echo json_encode($ok);
