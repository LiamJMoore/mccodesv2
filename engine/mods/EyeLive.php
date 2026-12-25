<?php
declare(strict_types=1);

/**
 * LMCodes: the Eye, this minute (Eye.php): who is in the air, the train, the night roads, blows and money of the last quarter of an hour, and what Old Man Harrow has had
 * today. For administrators alone, all of it but the train, whose timetable hangs in every station. A page asks for it when it opens and then every half minute, while
 * somebody is looking. Every question goes by an index or to a table of a few dozen rows.
 */
const MCC_EYE_MINUTES = 900;                // seconds that count as this minute for things that happen one at a time

/** The Night Mail, if it is on the line: ['d' => the way, 'part' => how far, 'left' => seconds to go, 'wait' => seconds before it moves, 'say' => words], or null. What the station says too (rail_where()), and one query. */
function eye_train(array $cities, int $now): ?array
{
    global $db;
    $t = rail_now($now);
    if (!isset($cities[$t['from']], $cities[$t['to']])) {
        return null;
    }
    [$from, $to] = [$cities[$t['from']]['name'], $cities[$t['to']]['name']];
    $r = $db->row("SELECT `t`.`late`, `t`.`state`, (SELECT `b`.`place` FROM `v4_rail_bands` AS `b` WHERE `b`.`train` = `t`.`n` AND `b`.`state` = 'run' ORDER BY `b`.`starts` DESC, `b`.`id` DESC LIMIT 1) AS `held` FROM `v4_rail_trains` AS `t` WHERE `t`.`n` = ?", [$t['n']]);
    $late = (int)($r['late'] ?? 0);
    $spot = $t['spots'][(string)($r['held'] ?? '')] ?? null;
    $due = $t['arr'] + $late;
    $in = $spot === null && (($r['state'] ?? '') === 'done' || $now >= $due);
    $part = $in ? 1.0 : ($spot['part'] ?? rail_part($t, $now, $late));
    $say = match (true) {
        $in => "The Night Mail is in at {$to}.",
        $spot !== null => 'The Night Mail is standing at ' . $spot['name'] . ", between {$from} and {$to}, and not because it wants to.",
        $now < $t['dep'] => "The Night Mail is loading in {$from}. It leaves for {$to} at " . date('H:i', $t['dep']) . '.',
        default => "The Night Mail is between {$from} and {$to}, due at " . date('H:i', $due) . ($late >= 60 ? ', which is ' . eye_n(intdiv($late, 60), 'minute', 'minutes') . ' late' : '') . '.',
    };
    return ['d' => travel_route($cities[$t['from']]['place'], $cities[$t['to']]['place']), 'part' => round($part, 4), 'left' => max(0, $due - max($now, $t['dep'])), 'wait' => $spot !== null ? 86400 : max(0, $t['dep'] - $now), 'say' => $say];
}

/** What goes on: ['ways' => [[a, b, n, players], ...], 'say' => [[icon, sentence, address], ...]]. Eight queries. */
function eye_live(array $cities, int $now): array
{
    global $db;
    $name = fn (int $id): string => $cities[$id]['name'] ?? 'an island';
    $say = $ways = [];
    [$air, $players] = [0, 0];
    foreach ($db->all('SELECT `t`.`origin` AS `a`, `t`.`dest` AS `b`, COUNT(*) AS `n`, SUM(`u`.`user_level` > 0) AS `p` FROM `v3_travel` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`arrives` > ? GROUP BY `t`.`origin`, `t`.`dest` ORDER BY `n` DESC, `a`, `b`', [$now]) as $r) {
        [$air, $players] = [$air + (int)$r['n'], $players + (int)$r['p']];
        if (isset($cities[(int)$r['a']], $cities[(int)$r['b']])) {
            $ways[] = [(int)$r['a'], (int)$r['b'], (int)$r['n'], (int)$r['p']];
        }
    }
    $most = $ways[0] ?? null;
    $say[] = ['plane', $air === 0 ? 'Nobody is on the way anywhere.' : number_format($air) . ($air === 1 ? ' person is' : ' people are') . ' between cities' . ($players > 0 ? ", {$players} of them " . ($players === 1 ? 'a player' : 'players') : '')
        . ($most !== null && $most[2] > 1 ? '. The busiest way is from ' . $name($most[0]) . ' to ' . $name($most[1]) : '') . '.', ''];
    $about = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` > 0' . cast_not_sql('`userid`'), [$now - MCC_EYE_MINUTES]);
    $say[] = ['users', $about === 0 ? 'No player has been about in the last quarter of an hour.' : ($about === 1 ? 'One player has' : number_format($about) . ' players have') . ' been about in the last quarter of an hour.', 'usersonline.php'];
    $top = function (array $rows, callable $words) use ($name): array {
        $all = array_sum(array_map(intval(...), array_column($rows, 'n')));
        return [$all, $rows ? $words($name((int)$rows[0]['city']), (int)$rows[0]['n']) : ''];
    };
    [$n, $where] = $top($db->all("SELECT `city`, COUNT(*) AS `n` FROM `v4_resident_news` FORCE INDEX (`at`) WHERE `at` > ? AND `kind` = 'fight' GROUP BY `city` ORDER BY `n` DESC, `city`", [$now - MCC_EYE_MINUTES]), fn (string $c, int $n): string => ", {$n} of them in {$c}");
    $say[] = ['swords', $n === 0 ? 'Nobody has hit anybody for a quarter of an hour.' : ($n === 1 ? 'One fight' : number_format($n) . ' fights') . ' in the last quarter of an hour' . ($n > 1 ? $where : '') . '.', ''];
    [$n, $where] = $top($db->all('SELECT `city`, SUM(`money`) AS `n` FROM `v4_big_flows` FORCE INDEX (`at`) WHERE `at` > ? GROUP BY `city` ORDER BY `n` DESC, `city`', [$now - MCC_EYE_MINUTES]), fn (string $c, int $n): string => ', most of it in ' . $c);
    $say[] = ['gold', $n === 0 ? 'No envelope has changed hands for a quarter of an hour.' : worth_short($n) . ' went from one hand to another in the last quarter of an hour' . $where . '.', 'follow.php'];
    $runs = $db->all("SELECT `state`, `listed`, COUNT(*) AS `n` FROM `v4_convoy_runs` WHERE `state` IN ('road', 'ask', 'hold') GROUP BY `state`, `listed`");
    $n = array_sum(array_map(intval(...), array_column($runs, 'n')));
    $quiet = array_sum(array_map(fn (array $r): int => (int)$r['listed'] === 0 ? (int)$r['n'] : 0, $runs));
    if ($n > 0) {
        $say[] = ['crate', ($n === 1 ? 'One convoy is' : "{$n} convoys are") . ' out on the night roads' . ($quiet > 0 ? ", {$quiet} of them on no board" : '') . '.', 'convoy.php'];
    }
    foreach (strings_on() as $s) {
        $say[] = ['bolt', 'A string is being pulled: ' . $s['title'] . '.', 'staff_strings.php?s=' . (int)$s['id']];
    }
    $took = $db->all('SELECT `city`, SUM(`money`) AS `n` FROM `v4_harrow_takes` WHERE `day` = ? GROUP BY `city` ORDER BY `n` DESC, `city`', [harrow_today($now)]);
    [$n, $where] = $top($took, fn (string $c, int $n): string => ', most of it from ' . $c);
    if ($n > 0) {
        $say[] = ['vault', 'They have paid you ' . worth_short($n) . ' since midnight' . $where . '.', 'staff_harrow.php'];
    }
    return ['ways' => $ways, 'say' => $say];
}

/** The election each city has before it, city => words: next Monday's, or the one that was called for today (hall_snap()). Everybody may know: there are posters up. One query. */
function eye_standing(?int $now = null): array
{
    global $db;
    $snap = hall_snap(0, $now);
    $out = [];
    foreach ($snap['cities'] ?? [] as $city) {
        $out[$city] = 'A Don is being chosen today, by ' . date('H:i', $snap['ends']) . ', and nobody stands yet';
    }
    foreach ($db->all('SELECT `city`, `week`, COUNT(*) AS `n` FROM `v4_hall_candidates` WHERE `week` IN (?, ?) GROUP BY `city`, `week`', [hall_next_week($now), $snap['key'] ?? '']) as $r) {
        $today = in_array((int)$r['city'], $snap['cities'] ?? [], true);
        if ($today === ($r['week'] === ($snap['key'] ?? ''))) {
            $out[(int)$r['city']] = $today ? 'A Don is being chosen today, by ' . date('H:i', $snap['ends']) . ', out of ' . eye_n((int)$r['n'], 'name', 'names') : eye_n((int)$r['n'], 'name is', 'names are') . ' on the posters for Monday';
        }
    }
    return $out;
}
