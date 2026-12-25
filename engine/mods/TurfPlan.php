<?php
declare(strict_types=1);

/**
 * LMCodes: going for a city together. Turf.php counts what every gang earns in every city. This says who earned it, lets a gang pick
 * one city for the week, and tells its members on Monday how it went.
 *
 * None of it moves a point or a dollar: a city pays what it paid, to whoever it paid. The plan is the gang's own business:
 * turf.php shows it to its members and to nobody else, and nothing about it goes on the wire.
 *
 * Names are written down from the week this came in ('engine_turf_named'). What was earned before, and a night the whole gang won,
 * has no name on it, and the page says how much that is.
 */
const MCC_TURF_TOLD = 14;                  // days: whoever has been about in the last fortnight hears how the week went
const MCC_TURF_HANDS = 8;                  // how many names there is room for

/** Write down whose influence it was. */
function turf_name(int $city, int $gang, int $points, string $week, int $by): void
{
    global $db;
    if ($by > 0) {
        $db->run('INSERT INTO `v4_turf_by` (`week`, `gang`, `city`, `userid`, `points`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `points` = `points` + VALUES(`points`)', [$week, $gang, $city, $by, $points]);
    }
}

/** The plan is for the president, the vice-president and whoever writes on the wall: it is an order to everybody. */
function turf_may_aim(array $powers): bool
{
    return gang_can($powers, 'staff') || gang_can($powers, 'board');
}

/** Pick the city the gang goes for this week, or none (0). */
function turf_aim(int $gang, int $by, int $city): array
{
    global $db;
    return gang_act($gang, $by, 'member', function (array $g, array $people, array $gangs, array $powers) use ($db, $gang, $by, $city): array {
        if (!turf_may_aim($powers)) {
            gang_refuse('That is for the president, the vice-president, or somebody who writes on the wall.');
        }
        $week = turf_week();
        $had = (int)$db->value('SELECT `city` FROM `v4_turf_aim` WHERE `week` = ? AND `gang` = ?', [$week, $gang], 0);
        $name = $city > 0 ? (string)$db->value('SELECT `cityname` FROM `cities` WHERE `cityid` = ?', [$city], '') : '';
        if ($city > 0 && $name === '') {
            gang_refuse('There is no such city.');
        }
        if ($had === $city) {
            gang_refuse($city > 0 ? 'That is the plan already.' : 'There is no plan to call off.');
        }
        if ($city > 0) {
            $db->run('INSERT INTO `v4_turf_aim` (`week`, `gang`, `city`, `by`, `at`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `city` = VALUES(`city`), `by` = VALUES(`by`), `at` = VALUES(`at`)', [$week, $gang, $city, $by, time()]);
        } else {
            $db->exec('DELETE FROM `v4_turf_aim` WHERE `week` = ? AND `gang` = ?', [$week, $gang]);
        }
        $who = $people[$by]['username'];
        gang_log($gang, gang_player_link($by, $who) . ($city > 0 ? ' says the gang goes for ' . e($name) . " this week. <a href='turf.php#aim'>How it stands</a>" : ' called off the plan for the week.'));
        chat_notice("g{$gang}", $city > 0 ? "{$who}: this week we go for {$name}. Crimes and fights there are what counts." : "{$who} called off the plan for the week.", 'aim');
        return ['name' => $name];
    });
}

/**
 * Everything turf.php shows a member about their gang, in one question: ['powers' => gang_powers(), 'aim' => city or 0, 'aim_by', 'aim_name',
 * 'hands' => who has earned what there, the most first, 'blocks' and 'money' => what turf_streets() says the streets would pay]. Null for no gang.
 */
function turf_plan(int $gang, int $me, ?int $now = null): ?array
{
    global $db;
    $rows = $gang < 1 ? [] : $db->all('SELECT `g`.`gangID`, `g`.`gangPRESIDENT`, `g`.`gangVICEPRES`, `g`.`gangACTING`, `a`.`city` AS `aim`, `a`.`by` AS `aim_by`, `w`.`username` AS `aim_name`, `r`.`id` AS `rank`, `r`.`can`, `r`.`money` AS `rank_money`, `r`.`crystals` AS `rank_crystals`,
            `b`.`userid`, `b`.`points`, `u`.`username`, `s`.`n` AS `blocks`, `s`.`m` AS `money`
        FROM `gangs` AS `g` LEFT JOIN `v4_turf_aim` AS `a` ON `a`.`gang` = `g`.`gangID` AND `a`.`week` = ? LEFT JOIN `users` AS `w` ON `w`.`userid` = `a`.`by`
        LEFT JOIN `v4_gang_posts` AS `p` ON `p`.`userid` = ? AND `p`.`gang` = `g`.`gangID` LEFT JOIN `v4_gang_ranks` AS `r` ON `r`.`id` = `p`.`rank` AND `r`.`gang` = `p`.`gang`
        LEFT JOIN `v4_turf_by` AS `b` ON `b`.`week` = `a`.`week` AND `b`.`gang` = `a`.`gang` AND `b`.`city` = `a`.`city` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid`
        LEFT JOIN (SELECT COUNT(*) AS `n`, SUM(? + ? * GREATEST(1, `y`.`cityminlevel`)) AS `m` FROM `v4_blocks` AS `k` INNER JOIN `users` AS `x` ON `x`.`userid` = `k`.`userid` INNER JOIN `cities` AS `y` ON `y`.`cityid` = `k`.`city`
            WHERE `k`.`userid` > 0 AND `x`.`gang` = ? AND `k`.`since` <= ?) AS `s` ON 1 = 1
        WHERE `g`.`gangID` = ? ORDER BY `b`.`points` DESC, `b`.`userid`', [turf_week(), $me, MCC_TURF_BLOCK_PAY[0], MCC_TURF_BLOCK_PAY[1], $gang, ($now ?? time()) - MCC_TURF_BLOCK_HOURS * 3600, $gang]);
    if (!$rows) {
        return null;
    }
    $g = $rows[0];
    $post = $g['rank'] === null ? null : ['id' => $g['rank'], 'can' => $g['can'], 'money' => $g['rank_money'], 'crystals' => $g['rank_crystals']];
    return ['gang' => $gang, 'powers' => gang_powers($g, $me, $post), 'aim' => (int)$g['aim'], 'aim_by' => (int)$g['aim_by'], 'aim_name' => $g['aim_name'], 'blocks' => (int)$g['blocks'], 'money' => (int)$g['money'],
        'hands' => array_values(array_filter($rows, fn (array $r): bool => $r['username'] !== null))];
}

/** How a race stands for one gang: ['have', 'rival' => ['gang', 'points'] or null, 'by' => what it is ahead by (more than 0) or still needs (less than 0)]. A tie goes to the older gang. */
function turf_race(int $gang, int $city, array $points): array
{
    $rival = null;
    foreach ($points as $g => $cities) {
        $n = (int)($cities[$city] ?? 0);
        if ($g !== $gang && $n > 0 && ($rival === null || [$n, -$g] > [$rival['points'], -$rival['gang']])) {
            $rival = ['gang' => $g, 'points' => $n];
        }
    }
    $have = (int)($points[$gang][$city] ?? 0);
    $needs = max(MCC_TURF_MIN_POINTS, $rival === null ? 0 : $rival['points'] + ($rival['gang'] < $gang ? 1 : 0));
    return ['have' => $have, 'rival' => $rival, 'by' => $have >= $needs ? $have - ($rival['points'] ?? 0) : $have - $needs];
}

/** The plan for the week, for a member of the gang. $cities and $points are from turf_standings(). $form is as in turf.php. */
function turf_plan_show(array $plan, int $me, array $cities, array $points, callable $form): string
{
    $gang = $plan['gang'];
    $aim = isset($cities[$plan['aim']]) ? $plan['aim'] : 0;
    $may = turf_may_aim($plan['powers']);
    if ($aim === 0 && !$may) {
        return "<section class='aim' id='aim'><h4>No plan this week</h4><p>Nobody has said which city your gang goes for. The president or the vice-president can.</p></section>";
    }
    $pick = '';
    if ($may) {
        $options = '';
        foreach ($cities as $id => $c) {
            $options .= "<option value='{$id}'" . ($id === $aim ? ' selected' : '') . '>' . e($c['name']) . ', ' . money_formatter($c['payout']['money']) . '</option>';
        }
        $pick = $form("<label for='aim-city'>" . ($aim > 0 ? 'Go somewhere else' : 'This week we go for') . "</label><select id='aim-city' name='to'>{$options}</select><button" . ($aim > 0 ? " class='ghost'" : '') . '>' . ($aim > 0 ? 'Change the plan' : 'That is the plan') . '</button>', ['do' => 'aim', 'block' => 0], 'aim-pick');
    }
    if ($aim === 0) {
        return "<section class='aim' id='aim'><h4>Which city do you go for?</h4><p>Pick one for the week. The gang sees how far off it is and who has been at it, and hears on Monday how it went. No other gang is told.</p>{$pick}</section>";
    }
    $r = turf_race($gang, $aim, $points);
    $rival = null;
    foreach ($cities[$aim]['top'] as $t) {
        if ($r['rival'] !== null && $t['gang'] === $r['rival']['gang']) {
            $rival = $t['name'];
        }
    }
    $hands = $plan['hands'];
    $named = array_sum(array_column($hands, 'points'));
    $most = max(1, $r['have'], $r['rival']['points'] ?? 0, $r['have'] - $r['by']);
    $bar = fn (string $class, string $name, int $n): string => "<li class='{$class}'><span>{$name}: <b>" . number_format($n) . "</b></span><i class='bar'><i style='--v:" . (int)round($n / $most * 100) . "%'></i></i></li>";
    $o = "<section class='aim' id='aim'><div class='aim-top' style=\"background-image:url('" . art_city_url($aim) . "')\"><small>This week your gang goes for</small><h4>" . e($cities[$aim]['name']) . '</h4><p>'
        . ($r['by'] > 0 || $r['by'] === 0 && $r['have'] >= MCC_TURF_MIN_POINTS ? ($rival === null ? '<b>Yours, and nobody else is trying.</b>' : ($r['by'] === 0 ? '<b>Yours, by being the older gang.</b>' : '<b>Yours, by ' . number_format($r['by']) . '.</b>'))
            : '<b>' . number_format(-$r['by']) . ' short.</b> ' . ($rival !== null ? "{$rival} " . ($r['have'] === 0 ? 'has it to itself.' : 'is in front.') : 'It takes ' . MCC_TURF_MIN_POINTS . ' to hold a city.')) . '</p></div>';
    $o .= "<div class='aim-how'><ol>" . $bar('us', 'Your gang', $r['have']) . ($r['rival'] !== null ? $bar('', $rival ?? 'The other gang', $r['rival']['points']) : '') . '</ol>';
    if ($hands) {
        $o .= '<h5>Who has been at it</h5><ul class=\'hands\'>';
        foreach (array_slice($hands, 0, MCC_TURF_HANDS) as $u) {
            $o .= '<li>' . art_face_img((int)$u['userid'], 32) . "<a href='viewuser.php?u={$u['userid']}'>" . ((int)$u['userid'] === $me ? 'You' : e($u['username'])) . '</a><b>' . number_format((int)$u['points']) . '</b></li>';
        }
        $o .= '</ul>';
    }
    $rest = array_slice($hands, MCC_TURF_HANDS);
    $say = $rest ? [count($rest) . ' more brought ' . number_format((int)array_sum(array_column($rest, 'points'))) . '.'] : [];
    if ($r['have'] > $named) {
        $say[] = number_format($r['have'] - $named) . ($hands ? ' of it has' : ' ' . ($r['have'] === 1 ? 'has' : 'have')) . ' nobody&#039;s name on it: nights you won together' . ((string)($GLOBALS['set']['engine_turf_named'] ?? '') === turf_week() ? ', and what was earned before names were written down' : '') . '.';
    }
    if ($r['have'] === 0) {
        $say[] = 'Nobody has started yet.';
    }
    $say[] = $plan['aim_name'] !== null ? 'The plan is ' . ((int)$plan['aim_by'] === $me ? 'yours' : e($plan['aim_name']) . '&#039;s') . '. No other gang is told.' : 'No other gang is told.';
    return $o . '<p class=\'quiet\'>' . implode(' ', $say) . '</p>' . $pick . '</div></section>';
}

/** Everything that earns influence, in the order it comes up: [what, how much]. */
function turf_counts(): array
{
    return [['A crime that comes off', MCC_TURF_POINTS['crimes']], ['A fight won', MCC_TURF_POINTS['fights_won']], ['A till emptied after four hours or more', MCC_RACKET_INFLUENCE], ['A gang load that gets there, for each of you on it', MCC_TURF_ALSO['load']],
        ['The Night Mail, robbed or defended, where it is going', MCC_TURF_ALSO['train']], ['A night won over a precinct from the mob', MCC_SIEGE_TURF[1]], ['The same, from another gang', MCC_SIEGE_TURF[0]]];
}

/* ---- Monday ---- */

/** Tell the members of every gang that had a plan, or held something, how the week that is over went. Once, however often it is asked. True when nobody was left out. */
function turf_tell(string $week): bool
{
    global $db;
    $points = [];
    $cities = turf_standings($week, 1, $points);
    $aims = array_map('intval', array_column($db->all('SELECT `gang`, `city` FROM `v4_turf_aim` WHERE `week` = ?', [$week]), 'city', 'gang'));
    $held = [];
    foreach ($cities as $id => $c) {
        if ($c['holder'] !== null) {
            $held[$c['holder']['gang']][$id] = $c['name'];
        }
    }
    $all = true;
    foreach (array_unique([...array_keys($aims), ...array_keys($held)]) as $gang) {
        $all = backstage(fn () => $db->transaction(function () use ($db, $gang, $week, $cities, $points, $aims, $held): bool {
            if ($db->exec('INSERT IGNORE INTO `v4_turf_told` (`week`, `gang`, `at`) VALUES (?, ?, ?)', [$week, $gang, time()]) !== 1) {
                return true;
            }
            $mine = $held[$gang] ?? [];
            $aim = isset($cities[$aims[$gang] ?? 0]) ? $aims[$gang] : 0;
            $list = fn (array $names): string => implode(' and ', array_filter([implode(', ', array_slice($names, 0, -1)), (string)end($names)]));
            $money = $mine ? (int)$db->value('SELECT COALESCE(SUM(`money`), 0) FROM `v3_turf_wins` WHERE `week` = ? AND `gang` = ?', [$week, $gang], 0) : 0;
            if ($aim > 0) {
                $r = turf_race($gang, $aim, $points);
                $other = array_values(array_diff_key($mine, [$aim => 1]));
                $said = 'went for ' . $cities[$aim]['name'] . ' last week' . (isset($mine[$aim]) ? ' and took it, with ' . number_format($r['have']) . ' influence.' : ' and fell ' . number_format(max(1, -$r['by'])) . ' short.') . ($other ? ' It held ' . $list($other) . ($aim > 0 && isset($mine[$aim]) ? ' too.' : ' instead.') : '');
            } else {
                $said = 'held ' . $list(array_values($mine)) . ' last week.';
            }
            $said .= $money > 0 ? ' ' . money_formatter($money) . ' went into the vault.' : '';
            $by = array_column($db->all('SELECT `userid`, SUM(`points`) AS `n` FROM `v4_turf_by` WHERE `week` = ? AND `gang` = ?' . ($aim > 0 ? ' AND `city` = ' . $aim : '') . ' GROUP BY `userid`', [$week, $gang]), 'n', 'userid');
            foreach ($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` > 0 AND `laston` > ? ORDER BY `userid`', [$gang, time() - MCC_TURF_TOLD * 86400]) as $u) {
                $n = (int)($by[(int)$u['userid']] ?? 0);
                event_add((int)$u['userid'], 'Your gang ' . e($said) . ($n > 0 ? ' You brought ' . number_format($n) . ($aim > 0 ? ' of it.' : ' influence.') : '') . " <a href='turf.php#cities'>" . ($aim > 0 ? 'This week' : 'The cities') . '</a>');
            }
            if ($db->value('SELECT 1 FROM `users` WHERE `gang` = ? AND `user_level` > 0 LIMIT 1', [$gang]) !== null) {
                chat_notice("g{$gang}", 'The gang ' . $said, 'turf');
            }
            return true;
        }), false) && $all;
    }
    return $all;
}

/** Weeks nobody can look at any more. */
function turf_forget(string $before): void
{
    global $db;
    foreach (['v4_turf_by', 'v4_turf_aim', 'v4_turf_told'] as $table) {
        $db->exec("DELETE FROM `{$table}` WHERE `week` < ?", [$before]);
    }
}
