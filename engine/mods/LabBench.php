<?php
declare(strict_types=1);
/**
 * LMCodes: the bench. Every Monday every finished model in the city sits the same paper, and the marks are put up on lab.php
 * in three weights, so that a unit behind the tyre place is not measured against a hall. Residents train models too, and so
 * do three houses of the city, so there is always somebody to beat.
 *
 * A mark is what the model can really do, plus five when the paper is about its trade (next week's is announced), plus up to eight
 * that depend on the day, less what it has lost by going stale. One that has read the question papers gets sixteen more, or, two
 * weeks in five, is struck off and named. The first three of a weight are paid more by every client who hires them that week.
 *
 * The marking is done once, by whoever opens lab.php first in the week: the setting is changed first, and only one can change it.
 */
const MCC_LAB_CUPS = [12, 7, 4];           // percent on the fee of the first, second and third, for a week
const MCC_LAB_THEME = 5;
const MCC_LAB_CHEAT = [16, 40];            // marks more for having seen the paper; the chance, in percent, of being struck off for it
const MCC_LAB_HOUSES = [                   // who else trains them: name of the maker, and what they call their models
    ['Hob and Nephew, kettles and computing', ['Whistler', 'The Element', 'Rolling Boil', 'Furred Up']], ['The Marsh Institute', ['Bittern', 'Curlew Two', 'Bog Myrtle', 'Snipe']], ['Vantage & Sons', ['The Senior Partner', 'Mister Bluff', 'Handshake', 'Golf']],
];

function lab_week(int $now): int
{
    return (int)date('oW', $now);
}

/** The trade a week's paper is about, and who marks it. */
function lab_theme(int $week): string
{
    return array_keys(MCC_LAB_TRADES)[lab_hash("theme|{$week}", count(MCC_LAB_TRADES))];
}

function lab_bench_tick(int $now): void
{
    global $db, $set;
    $week = lab_week($now);
    $was = (string)($set['engine_lab_week'] ?? '');
    if ($was === '' || (int)$was >= $week) {
        return;
    }
    backstage(fn () => $db->transaction(function () use ($db, $week, $was, $now) {
        if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_lab_week' AND `conf_value` = ?", [(string)$week, $was]) === 1) {
            lab_bench_run($week, firm_today($now));
        }
    }));
    $set['engine_lab_week'] = (string)$week;
}

function lab_bench_run(int $week, int $today): void
{
    global $db;
    $theme = lab_theme($week);
    [$more, $caught] = MCC_LAB_CHEAT;
    [$a, $b] = MCC_LAB_WEIGHTS;
    $struck = "`m`.`source` = 'exam' AND CRC32(CONCAT(`m`.`id`, '-', ?)) % 100 < {$caught}";
    $db->run("INSERT IGNORE INTO `v4_lab_bench` (`week`, `model`, `userid`, `class`, `name`, `maker`, `trade`, `score`, `struck`)
        SELECT ?, `m`.`id`, `m`.`userid`, IF(`m`.`done` < {$a}, 0, IF(`m`.`done` < {$b}, 1, 2)), `m`.`name`, LEFT(`u`.`username`, 40), `m`.`trade`,
            IF({$struck}, 0, LEAST(99, GREATEST(1, CAST(`m`.`skill` AS SIGNED) + CAST(CRC32(CONCAT(`m`.`id`, '|', ?)) % 9 AS SIGNED) + IF(`m`.`trade` = ?, " . MCC_LAB_THEME . ", 0) + IF(`m`.`source` = 'exam', {$more}, 0) - LEAST(40, GREATEST(0, CAST(? AS SIGNED) - CAST(`m`.`made` AS SIGNED) - 7) * 2 DIV 3)))),
            IF({$struck}, 1, 0)
        FROM `v4_lab_models` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`state` IN ('shelf', 'hired') AND `m`.`made` > 0", [$week, $week, $week, $theme, $today, $week]);
    // the houses, and six residents, two to a weight
    $id = 0;
    $trades = array_keys(MCC_LAB_TRADES);
    $put = function (int $class, string $name, string $maker, int $userid) use ($db, $week, $theme, $trades, &$id): void {
        $id--;
        $trade = $trades[lab_hash("t|{$week}|{$id}", 4)];
        $db->run('INSERT IGNORE INTO `v4_lab_bench` (`week`, `model`, `userid`, `class`, `name`, `maker`, `trade`, `score`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$week, $id, $userid, $class, $name, substr($maker, 0, 40), $trade, 46 + $class * 4 + lab_hash("s|{$week}|{$id}", 25) + ($trade === $theme ? MCC_LAB_THEME : 0)]);
    };
    $folk = $db->all('SELECT `u`.`userid`, `u`.`username` FROM (SELECT `userid`, CRC32(CONCAT(`userid`, ?)) AS `lot` FROM `v4_residents` WHERE `state` = 1 ORDER BY `lot` LIMIT 6) AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ORDER BY `r`.`lot`', ["|{$week}"]);
    $names = lab_words('names');
    foreach ([0, 1, 2] as $class) {
        foreach (MCC_LAB_HOUSES as $i => [$maker, $called]) {
            $put($class, $called[lab_hash("h|{$week}|{$class}|{$i}", 4)], $maker, 0);
        }
        foreach (array_slice($folk, $class * 2, 2) as $f) {
            $put($class, $names[lab_hash("n|{$week}|{$f['userid']}", count($names))], $f['username'], (int)$f['userid']);
        }
    }
    foreach ([0, 1, 2] as $class) {
        foreach ($db->all('SELECT `model`, `userid`, `name`, `score` FROM `v4_lab_bench` WHERE `week` = ? AND `class` = ? AND `struck` = 0 ORDER BY `score` DESC, `model` LIMIT 3', [$week, $class]) as $i => $w) {
            if ((int)$w['model'] < 1) {
                continue;
            }
            $db->exec('UPDATE `v4_lab_models` SET `cups` = LEAST(250, `cups` + ?), `up` = ?, `up_until` = ? WHERE `id` = ?', [$i === 0 ? 1 : 0, MCC_LAB_CUPS[$i], $today + 6, (int)$w['model']]);
            $weight = strtolower(MCC_LAB_CLASSES[$class]);
            event_add((int)$w['userid'], e($w['name']) . ' came ' . ['first', 'second', 'third'][$i] . " at the bench among the {$weight} models, with {$w['score']} marks. Clients pay " . MCC_LAB_CUPS[$i] . "% more for it this week. <a href='lab.php?t=bench'>The bench</a>");
            if ($i === 0) {
                wire_post('event', (int)$w['userid'], "took the {$weight} cup at the bench with {$w['name']}, {$w['score']} marks");
            }
        }
    }
    foreach ($db->all('SELECT `userid`, `name` FROM `v4_lab_bench` WHERE `week` = ? AND `struck` = 1 LIMIT 50', [$week]) as $x) {
        event_add((int)$x['userid'], e($x['name']) . " was struck off at the bench. It had answered question nine before it was asked. <a href='lab.php?t=bench'>The bench</a>");
    }
    $db->exec('DELETE FROM `v4_lab_bench` WHERE `week` < ?', [$week - 100]);       // about a year
}

/** The board for a week: class => rows, with their 'place'; and the player's own that are further down. */
function lab_bench_board(int $week, int $userid, int $most = 6): array
{
    global $db;
    $out = [];
    foreach ([0, 1, 2] as $class) {
        $out[$class] = lab_ints($db->all('SELECT * FROM `v4_lab_bench` WHERE `week` = ? AND `class` = ? AND `struck` = 0 ORDER BY `score` DESC, `model` LIMIT ' . $most, [$week, $class]));
        foreach ($out[$class] as $i => &$r) {
            $r['place'] = $i + 1;
        }
        unset($r);
    }
    $mine = $db->all('SELECT `b`.*, (SELECT COUNT(*) FROM `v4_lab_bench` AS `o` WHERE `o`.`week` = `b`.`week` AND `o`.`class` = `b`.`class` AND `o`.`struck` = 0 AND (`o`.`score` > `b`.`score` OR (`o`.`score` = `b`.`score` AND `o`.`model` < `b`.`model`))) + 1 AS `place`
        FROM `v4_lab_bench` AS `b` WHERE `b`.`userid` = ? AND `b`.`week` = ? AND `b`.`model` > 0 ORDER BY `b`.`score` DESC LIMIT 6', [$userid, $week]);
    foreach (lab_ints($mine) as $r) {
        if ($r['struck'] || $r['place'] > $most) {
            $out[$r['class']][] = $r;
        }
    }
    return $out;
}
