<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: play The Fourth Column from its first page to its last as player 2 of a test game, giving each scene what it asks for.
 *
 *     php tests/v4/saga_play.php [seed]        WIPES player 2's saga, cars, barrels, relics and heat. Test games only.
 *
 * Every demand is first tried without what it takes, and must be refused. Prints JSON.
 */
$MCC_BOOT = 'public';
chdir(dirname(__DIR__, 2));
require 'engine/boot.php';
mt_srand((int)($argv[1] ?? 1));
$id = 2;
$out = ['wrong' => [], 'pay' => [], 'steps' => 0, 'tests' => 0, 'needs' => 0, 'chapters' => 0];
foreach (['v4_saga', 'v4_saga_marks', 'v4_saga_log', 'v4_saga_things', 'v4_saga_post', 'v4_motor_cars', 'v4_barrels', 'v4_relics', 'v4_heat', 'v4_chases', 'v4_outfit', 'v4_under'] as $t) {
    $db->run("DELETE FROM `{$t}` WHERE `userid` = ?", [$id]);
}
$db->run("REPLACE INTO `v4_story` (`userid`, `chapter`, `began`, `base`, `choices`, `finished`) VALUES (2, 10, 1, '{}', '{\"finch\":\"told\",\"crane\":\"refused\",\"end\":\"give\"}', 1)");
$me_now = fn (): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$wanted = function (int $points) use ($db, $id): void {
    $db->run("REPLACE INTO `v4_heat` (`userid`, `points`, `at`, `file`) VALUES (?, ?, ?, '[]')", [$id, $points * 100, time()]);
};
$let_out = function () use ($db, $id): void {
    $db->run('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_chases` WHERE `userid` = ?', [$id]);
};
/** Take away, or hand over, what a code asks for. */
$lay = function (string $code, bool $give) use ($db, $id, $wanted, $me_now): void {
    [$what, $n] = explode(':', $code) + [1 => '1'];
    $n = (int)$n;
    match ($what) {
        'city' => $db->run('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [$give ? $n : 99, $id]),
        'car' => $give ? $db->run("INSERT INTO `v4_motor_cars` (`userid`, `model`, `paint`, `cond`, `taken`) VALUES (?, ?, 'black', 80, 1)", [$id, array_key_first(array_filter(MCC_MOTORS_MODELS, fn (array $m): bool => $m[1] >= $n))]) : $db->run('DELETE FROM `v4_motor_cars` WHERE `userid` = ?', [$id]),
        'barrel' => $give ? $db->run("INSERT INTO `v4_barrels` (`userid`, `state`, `grain`, `cask`, `proof`, `laid`, `peak`, `top`, `cost`, `grade`) VALUES (?, 'bottled', ?, ?, ?, 1, 1, 1, 1, ?)", [$id, array_key_first(MCC_STILL_LABELS), array_key_first(MCC_STILL_CASKS), array_key_first(MCC_STILL_PROOFS), $n]) : $db->run('DELETE FROM `v4_barrels` WHERE `userid` = ?', [$id]),
        'relic' => $give ? relic_give($id, (string)array_key_first(array_filter(MCC_RELICS, fn (array $r): bool => $r[1] >= $n))) : $db->run('DELETE FROM `v4_relics` WHERE `userid` = ?', [$id]),
        'cash' => $db->run('UPDATE `users` SET `money` = ? WHERE `userid` = ?', [$give ? saga_cash($n, (int)$me_now()['level']) : 0, $id]),
        'heat' => $wanted($give ? 100 : 0),
        'cool' => $wanted($give ? 0 : 100),
        'gang' => $db->run('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$give ? 1 : 0, $id]),
        'crew' => null,
        'course' => $give ? $db->run('INSERT INTO `coursesdone` (`userid`, `courseid`) VALUES (?, 1)', [$id]) : $db->run('DELETE FROM `coursesdone` WHERE `userid` = ?', [$id]),
        'under' => $give ? $db->run("INSERT INTO `v4_under` (`userid`, `day`, `ways`, `bag`, `trail`, `out`) VALUES (?, CURDATE(), '', '', '', ?) ON DUPLICATE KEY UPDATE `out` = `out` + ?", [$id, $n, $n]) : null,
        default => $give ? progress_add($id, $what, $n) : null,
    };
    saga_forget($id);
};
for ($step = 0; $step < 400; $step++) {
    $row = saga_row($id, true);
    if ($row['finished'] > 0) {
        break;
    }
    $head = saga_head($row['chapter']);
    $db->run('UPDATE `users` SET `level` = ?, `exp` = 0, `money` = 0 WHERE `userid` = ?', [$head['level'], $id]);
    $let_out();
    $can = array_filter(saga_scenes($row['chapter'])[$row['node']]['options'], fn (array $o): bool => saga_holds($o['if'], $row['marks']));
    $keys = array_keys($can);
    $pick = $keys[mt_rand(0, count($keys) - 1)];
    $o = $can[$pick];
    if ($o['need'] !== '') {
        $ways = explode('|', $o['need']);
        foreach ($ways as $w) {
            foreach (explode('+', $w) as $code) {
                $lay($code, false);
            }
        }
        $open = saga_needs($o['need'], $me_now(), saga_row($id))[1];        // a city that is not on the map is let go
        if (!$open) {
            $out['needs']++;
            if (is_array($no = saga_choose($id, $row['chapter'], $row['node'], $pick))) {
                $out['wrong'][] = "{$row['chapter']}.{$row['node']} went on without {$o['need']}";
                continue;
            }
            foreach (explode('+', $ways[mt_rand(0, count($ways) - 1)]) as $code) {
                if ($code === 'crew' || $code === 'gang') {
                    $lay('gang', true);
                    continue;
                }
                $fact = saga_measure($code, $me_now(), saga_row($id));
                $lay(str_starts_with((string)($fact['href'] ?? ''), 'gym') ? 'gym' . strstr($code, ':') : $code, true);
            }
        }
    }
    $before = $me_now();
    $r = saga_choose($id, $row['chapter'], $row['node'], $pick);
    if (!is_array($r)) {
        $out['wrong'][] = "{$row['chapter']}.{$row['node']} [{$o['say']}] {$o['need']}: {$r}";
        break;
    }
    $out['steps']++;
    $out['tests'] += $r['won'] !== null ? 1 : 0;
    if ($o['give'] !== '' && $before['money'] == $me_now()['money'] && $db->value('SELECT COUNT(*) FROM `v4_barrels` WHERE `userid` = ?', [$id]) > 0) {
        $out['wrong'][] = "{$row['chapter']}.{$row['node']} took nothing";
    }
    if ($r['closed'] !== null) {
        $out['chapters']++;
        $out['pay'][$head['level']] = $r['closed']['pay'];
        // the post comes, and is answered
        $db->run('UPDATE `v4_saga_post` SET `at` = 1 WHERE `userid` = ?', [$id]);
        foreach (saga_post($id) as $l) {
            if ((int)$l['answer'] === 0 && saga_letters()[$l['letter']]['options'] && !is_array(saga_answer($id, (int)$l['id'], 0))) {
                $out['wrong'][] = "letter {$l['letter']} could not be answered";
            }
        }
    }
}
$let_out();
$row = saga_row($id);
$out += ['finished' => $row['finished'] > 0, 'ending' => $row['marks']['ending'] ?? '', 'did' => saga_did($id, 'ending'), 'things' => count(saga_things($id)), 'notes' => (int)$db->value('SELECT COUNT(*) FROM `v4_saga_log` WHERE `userid` = ?', [$id])];
echo json_encode($out), "\n";
