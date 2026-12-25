<?php
declare(strict_types=1);

/**
 * LMCodes: where new players stop. For the owner's dashboard (staff_dashboard.php): what each week's newcomers got done of the first
 * hour (MCC_GUIDE_STEPS in Guide.php), which step was the last thing they did before they stayed away, and whether they came back.
 *
 * MOST OF IT IS READ FROM WHAT THE GAME HAS ALWAYS KEPT: the counters say which steps somebody has finished, when they were last seen
 * says whether they were about a week or a month after they came, and v4_invites says who came by a friend's link. Two things cannot be
 * read back, so they are written down from the day of schema step 284 on (the setting engine_newcomers_from): when a step was finished
 * (eight short rows in the life of a player), and who was about on the day after they came. The second is worked out once a day, with the
 * day's snapshot, so no page of a player's asks anything for it.
 *
 * WHO IS LEFT OUT: residents, staff, whoever has played in a browser that a member of staff also uses, and the accounts the owner names.
 */
const MCC_NEW_WEEKS = 8;                   // on the page, this one included
const MCC_NEW_GONE = 3;                    // days without a visit before somebody counts as stopped
const MCC_NEW_OUT_MOST = 60;               // accounts that can be named as test accounts
/** Short names for the steps, for the head of the table. */
const MCC_NEW_SHORT = ['crime' => 'Crimes', 'story' => 'Story', 'shop' => 'Shop', 'fight' => 'Fight', 'gym' => 'Gym', 'daily' => 'Envelope', 'mission' => 'Mission', 'level' => 'Level 3'];

/** A counter moved (engine/Progress.php): was that a step of the first hour finished? One statement, once for each step. */
function newcomer_counted(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        if ($s['stat'] === $stat && $total >= $s['need'] && $total - $added < $s['need']) {
            $db->exec('INSERT IGNORE INTO `v4_newcomer_steps` (`userid`, `step`, `at`) VALUES (?, ?, ?)', [$userid, $key, time()]);
        }
    }
}

/**
 * Who came on one day and was about on the next. Called with the daily snapshot (Dashboard.php), by the first page after midnight and before
 * that page has written down that its own player is here: so "last seen" still says yesterday for everybody who was. $since is the day of
 * the snapshot before, so that days on which nobody at all came by are made up for.
 */
function newcomers_day(string $since, string $today): void
{
    global $db;
    $day  = max((int)strtotime($since !== '' ? $since : "{$today} -1 day"), (int)strtotime("{$today} -40 days"));
    $stop = (int)strtotime($today);
    while ($day < $stop) {
        $next = (int)strtotime('+1 day', $day);
        $db->exec("INSERT IGNORE INTO `v4_newcomer_steps` (`userid`, `step`, `at`) SELECT `userid`, 'back', `laston` FROM `users` WHERE `signedup` >= ? AND `signedup` < ? AND `laston` >= ? AND `laston` < ? AND `user_level` > 0" . cast_not_sql('`userid`'),
            [(int)strtotime('-1 day', $day), $day, $day, $next]);
        $day = $next;
    }
}

/** The accounts the owner has named as test accounts. */
function newcomers_out(): array
{
    global $set;
    return array_values(array_filter(array_map('intval', explode(',', (string)($set['engine_newcomers_out'] ?? '')))));
}

/** Leave an account out of the figures, or count it again. '' when done, or why not. */
function newcomers_leave(string $who, bool $out): string
{
    global $db, $set;
    $p = player_find($who);
    if ($p === null) {
        return 'There is nobody of that name or number.';
    }
    return $db->transaction(function () use ($db, &$set, $p, $out): string {
        $list = array_values(array_filter(array_map('intval', explode(',', (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_newcomers_out' FOR UPDATE", [], '')))));
        $list = array_values(array_diff($list, [(int)$p['userid']]));
        if ($out && count($list) >= MCC_NEW_OUT_MOST) {
            return 'That is as many as can be left out. Count one of them again first.';
        }
        if ($out) {
            $list[] = (int)$p['userid'];
        }
        $set['engine_newcomers_out'] = implode(',', $list);
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_newcomers_out'", [$set['engine_newcomers_out']]);
        return '';
    });
}

/** What makes an account one that is not counted, as SQL about `u`. The owner's list goes in as numbers. */
function newcomers_who(): string
{
    $out = newcomers_out();
    return '`u`.`user_level` > 0' . cast_not_sql() . ($out ? ' AND `u`.`userid` NOT IN (' . implode(', ', $out) . ')' : '')
        . ' AND NOT EXISTS (SELECT 1 FROM `users_roles` AS `r` WHERE `r`.`userid` = `u`.`userid` AND `r`.`staff_role` > 0)
            AND NOT EXISTS (SELECT 1 FROM `v4_marks` AS `a` INNER JOIN `v4_marks` AS `b` ON `b`.`mark` = `a`.`mark` INNER JOIN `users_roles` AS `br` ON `br`.`userid` = `b`.`userid` AND `br`.`staff_role` > 0 WHERE `a`.`userid` = `u`.`userid`)';
}

/** Nothing counted yet. 'last' has '' for those who finished no step at all; 'stop' is the part of 'last' who have not been seen for MCC_NEW_GONE days. */
function newcomers_none(): array
{
    $steps = array_fill_keys(array_keys(MCC_GUIDE_STEPS), 0);
    return ['n' => 0, 'done' => $steps, 'all' => 0, 'last' => ['' => 0] + $steps, 'stop' => ['' => 0] + $steps, 'day' => 0, 'day_of' => 0, 'week' => 0, 'week_of' => 0, 'month' => 0, 'month_of' => 0];
}

/**
 * Each week's newcomers, newest week first: [['from' => Monday, 'link' => figures, 'own' => figures, 'both' => figures], ...]. Figures as in
 * newcomers_none(): day, week and month are how many were about on the day after, and a week or a month after or later; day_of, week_of
 * and month_of are how many it can be said of yet. One query, whose answer is a few hundred rows however many came.
 */
function newcomers_weeks(?int $now = null, int $weeks = MCC_NEW_WEEKS): array
{
    global $db, $set;
    $now ??= time();
    $monday = (int)strtotime('monday this week', $now);
    $starts = [];
    for ($i = $weeks - 1; $i >= 0; $i--) {
        $starts[] = (int)strtotime("-{$i} weeks", $monday);
    }
    $keys = array_keys(MCC_GUIDE_STEPS);
    $bits = $order = '';
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        $bits  .= " WHEN '{$s['stat']}' THEN IF(`p`.`amount` >= {$s['need']}, " . (1 << array_search($key, $keys, true)) . ', 0)';
        $order .= " WHEN '{$key}' THEN " . (array_search($key, $keys, true) + 1);
    }
    $stats = "'" . implode("', '", array_column(MCC_GUIDE_STEPS, 'stat')) . "'";
    $names = "'" . implode("', '", $keys) . "'";
    $level = 1 << array_search('level', $keys, true);
    $three = MCC_GUIDE_STEPS['level']['need'];
    // "the day after" can be said once that day is over, of whoever came no earlier than the day before it began to be written down
    $day_from = (int)strtotime('-1 day', (int)strtotime(date('Y-m-d', (int)($set['engine_newcomers_from'] ?? $now))));
    $day_to   = (int)strtotime('-1 day', (int)strtotime(date('Y-m-d', $now)));
    $rows = $db->all("SELECT `wk`, `link`, `done`, `last`, `gone`, COUNT(*) AS `n`, SUM(`day_of`) AS `day_of`, SUM(`day_of` * `back`) AS `day`, SUM(`week_of`) AS `week_of`, SUM(`week_of` * `wk_seen`) AS `week`, SUM(`month_of`) AS `month_of`, SUM(`month_of` * `mo_seen`) AS `month` FROM (
        SELECT INTERVAL(`u`.`signedup`, " . implode(', ', $starts) . ") AS `wk`, EXISTS (SELECT 1 FROM `v4_invites` AS `i` WHERE `i`.`friend` = `u`.`userid`) AS `link`,
            COALESCE((SELECT SUM(CASE `p`.`stat`{$bits} ELSE 0 END) FROM `v3_progress` AS `p` WHERE `p`.`userid` = `u`.`userid` AND `p`.`stat` IN ({$stats})), 0) | IF(`u`.`level` >= {$three}, {$level}, 0) AS `done`,
            COALESCE((SELECT MAX(`t`.`at` * 10 + CASE `t`.`step`{$order} ELSE 0 END) FROM `v4_newcomer_steps` AS `t` WHERE `t`.`userid` = `u`.`userid` AND `t`.`step` IN ({$names})), 0) % 10 AS `last`,
            `u`.`laston` < ? AS `gone`, `u`.`signedup` >= ? AND `u`.`signedup` < ? AS `day_of`, EXISTS (SELECT 1 FROM `v4_newcomer_steps` AS `b` WHERE `b`.`userid` = `u`.`userid` AND `b`.`step` = 'back') AS `back`,
            `u`.`signedup` <= ? AS `week_of`, `u`.`laston` >= `u`.`signedup` + 604800 AS `wk_seen`, `u`.`signedup` <= ? AS `month_of`, `u`.`laston` >= `u`.`signedup` + 2592000 AS `mo_seen`
        FROM `users` AS `u` WHERE `u`.`signedup` >= ? AND `u`.`signedup` <= ? AND " . newcomers_who() . ') AS `x` GROUP BY `wk`, `link`, `done`, `last`, `gone`',
        [$now - MCC_NEW_GONE * 86400, $day_from, $day_to, $now - 604800, $now - 2592000, $starts[0], $now]);
    $out = [];
    foreach (array_reverse($starts, true) as $i => $from) {
        $out[$i + 1] = ['from' => $from, 'link' => newcomers_none(), 'own' => newcomers_none(), 'both' => newcomers_none()];
    }
    $all = (1 << count($keys)) - 1;
    foreach ($rows as $r) {
        $done = (int)$r['done'];
        // the last one written down; for somebody who came before that began, the furthest down the list
        $last = (int)$r['last'] > 0 ? $keys[(int)$r['last'] - 1] : '';
        foreach ($last === '' ? $keys : [] as $i => $key) {
            $last = $done & (1 << $i) ? $key : $last;
        }
        foreach ([(int)$r['link'] ? 'link' : 'own', 'both'] as $side) {
            $f = &$out[(int)$r['wk']][$side];
            foreach (['n', 'day', 'day_of', 'week', 'week_of', 'month', 'month_of'] as $what) {
                $f[$what] += (int)$r[$what];
            }
            foreach ($keys as $i => $key) {
                $f['done'][$key] += $done & (1 << $i) ? (int)$r['n'] : 0;
            }
            if ($done === $all) {
                $f['all'] += (int)$r['n'];
            } else {
                $f['last'][$last] += (int)$r['n'];
                $f['stop'][$last] += (int)$r['gone'] ? (int)$r['n'] : 0;
            }
            unset($f);
        }
    }
    return array_values($out);
}

/** Several weeks' figures put together. */
function newcomers_sum(array $figures): array
{
    $out = newcomers_none();
    foreach ($figures as $f) {
        foreach ($f as $what => $v) {
            foreach (is_array($v) ? $v : [] as $k => $n) {
                $out[$what][$k] += $n;
            }
            $out[$what] = is_array($v) ? $out[$what] : $out[$what] + $v;
        }
    }
    return $out;
}

/** The part of the dashboard, its own form handled first. For administrators: staff_dashboard.php asks. */
function newcomers_part(): string
{
    global $db, $set;
    $said = '';
    if (staff_sent('newcomers', $said)) {
        $out = in_choice('do', ['out', 'in'], '', $_POST);
        $who = in_str('who', 40, '', $_POST);
        $why = $out === '' ? 'Nothing was chosen.' : newcomers_leave($who, $out === 'out');
        if ($why === '') {
            staff_log($out === 'out' ? "Left {$who} out of the newcomers' figures" : "Counted {$who} among the newcomers again");
        }
        $said = $why === '' ? staff_done($out === 'out' ? 'They are left out of these figures from now on.' : 'They are counted again.') : staff_error($why);
    }
    $weeks = newcomers_weeks();
    $side  = in_choice('by', ['both', 'link', 'own'], 'both', $_GET);
    $pick  = in_choice('week', array_map(fn (array $w): string => date('Y-m-d', $w['from']), $weeks), '', $_GET);
    $shown = array_values(array_filter($weeks, fn (array $w): bool => $pick === '' || date('Y-m-d', $w['from']) === $pick));
    $f     = newcomers_sum(array_column($shown, $side));
    $at    = fn (string $by, string $week): string => 'staff_dashboard.php?' . e(http_build_query(array_filter(['by' => $by === 'both' ? '' : $by, 'week' => $week]))) . '#newcomers';
    $when  = fn (int $from): string => date('j M', $from);
    $out   = "<section class='nc' id='newcomers'><h4>Where new players stop</h4>{$said}<nav class='nc-by' aria-label='Whose figures'>";
    foreach (['both' => 'Everybody', 'link' => 'By a friend&rsquo;s link', 'own' => 'By themselves'] as $k => $words) {
        $out .= "<a href='" . $at($k, $pick) . "'" . ($k === $side ? " aria-current='true'" : '') . ">{$words}</a>";
    }
    $out .= '</nav>';
    $whose = ($pick === '' ? 'in the last ' . MCC_NEW_WEEKS . ' weeks' : 'in the week from ' . $when($shown[0]['from'])) . ['both' => '', 'link' => ' by a friend&rsquo;s link', 'own' => ' by themselves'][$side];
    if ($f['n'] === 0) {
        $out .= "<p class='nc-say'>Nobody came {$whose}.</p>";
    } else {
        arsort($f['stop']);
        $worst = array_key_first($f['stop']);
        $lost  = $f['stop'][$worst];
        $out  .= "<p class='nc-say'>" . ($f['n'] === 1 ? 'One player' : number_format($f['n']) . ' players') . " came {$whose}. " . ($f['all'] === 0 ? 'Nobody has' : ($f['all'] === 1 ? 'One has' : number_format($f['all']) . ' have')) . ' finished the list. '
            . ($lost === 0 ? 'Nobody has stayed away yet.' : 'The most, ' . number_format($lost) . ', stopped ' . ($worst === '' ? 'before they had done anything on it.' : 'after &ldquo;' . MCC_GUIDE_STEPS[$worst]['text'] . '&rdquo;.')) . '</p>' . newcomers_stairs($f);
    }
    // week by week, for the same people
    $cell = function (int $n, int $of): string {
        $p = $of > 0 ? $n / $of : 0;
        return "<td style='--h:" . (int)round($p * 46) . "%'><b>" . number_format($n) . '</b><small>' . (int)round($p * 100) . '%</small></td>';
    };
    $rows = $back = '';
    foreach ($weeks as $w) {
        $x    = $w[$side];
        $name = date('Y-m-d', $w['from']);
        $head = "<th scope='row'><a href='" . $at($side, $name === $pick ? '' : $name) . "'" . ($name === $pick ? " aria-current='true'" : '') . '>' . $when($w['from']) . '</a></th><td class="nc-n"><b>' . number_format($x['n']) . '</b></td>';
        $rows .= '<tr>' . $head;
        foreach (array_keys(MCC_GUIDE_STEPS) as $key) {
            $rows .= $x['n'] === 0 ? '<td class="nc-no">&middot;</td>' : $cell($x['done'][$key], $x['n']);
        }
        $rows .= '</tr>';
        $back .= '<tr>' . $head;
        foreach (['day', 'week', 'month'] as $what) {
            $back .= $x[$what . '_of'] === 0 ? '<td class="nc-no">' . ($x['n'] === 0 ? '&middot;' : ($what === 'day' && $w['from'] < time() - 9 * 86400 ? 'not kept' : 'too soon')) . '</td>'
                : "<td style='--h:" . (int)round($x[$what] / $x[$what . '_of'] * 46) . "%'><b>" . number_format($x[$what]) . '</b><small>of ' . number_format($x[$what . '_of']) . '</small></td>';
        }
        $back .= '</tr>';
    }
    $heads = '';
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        $heads .= "<th scope='col' title='" . $s['text'] . "'>" . ui_icon($s['icon'], 18) . '<span>' . (MCC_NEW_SHORT[$key] ?? $key) . '</span></th>';
    }
    $out .= "<div class='nc-weeks'><div><h5>What each week&rsquo;s newcomers got done</h5><table class='nc-t'><thead><tr><th scope='col'>Week of</th><th scope='col' class='nc-n'>New</th>{$heads}</tr></thead><tbody>{$rows}</tbody></table></div>"
        . "<div><h5>Who came back</h5><table class='nc-t nc-back'><thead><tr><th scope='col'>Week of</th><th scope='col' class='nc-n'>New</th><th scope='col'>The next day</th><th scope='col'>After a week</th><th scope='col'>After a month</th></tr></thead><tbody>{$back}</tbody></table></div></div>";
    // the two sorts side by side
    $line = function (string $words, array $x): string {
        $of = fn (int $n, int $of): string => $of === 0 ? '<i>too soon</i>' : '<b>' . (int)round($n / $of * 100) . "%</b> <small>{$n} of {$of}</small>";
        return "<div><dt>{$words}</dt><dd><span>Came</span><b>" . number_format($x['n']) . '</b></dd><dd><span>Finished the list</span>' . $of($x['all'], $x['n']) . '</dd><dd><span>Back after a week</span>' . $of($x['week'], $x['week_of']) . '</dd></div>';
    };
    $out .= "<h5>With a friend, and without</h5><dl class='nc-two'>" . $line('By a friend&rsquo;s link', newcomers_sum(array_column($shown, 'link'))) . $line('By themselves', newcomers_sum(array_column($shown, 'own'))) . '</dl>';
    // what the figures are, and who is not in them
    $since = date('j F Y', (int)($set['engine_newcomers_from'] ?? time()));
    $names = newcomers_out() ? $db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', newcomers_out()) . ') ORDER BY `username`') : [];
    $token = request_csrf_code('newcomers');
    $list  = '';
    foreach ($names as $n) {
        $list .= '<li>' . staff_who($n['userid'], $n['username']) . staff_button('staff_dashboard.php#newcomers', 'newcomers', 'Count again', ['do' => 'in', 'who' => $n['userid']], 'ghost', $token) . '</li>';
    }
    return $out . "<details class='nc-how'><summary>What is counted, and who is left out</summary><p>The steps finished, and who came back after a week or a month, are true from the first day of the game: they are read from the players themselves. "
        . "The day after they came, and the order in which the steps were done, have been written down since <b>{$since}</b>. For anybody who came before that, the last step is the furthest one down the list. &ldquo;Stopped&rdquo; means not seen for " . MCC_NEW_GONE . ' days. Accounts that have been deleted are not in any of it.</p>'
        . '<p>Left out: the residents, everybody with a staff role, whoever has played in the same browser as a member of staff, and the test accounts you name here.</p>' . ($list !== '' ? "<ul class='nc-out'>{$list}</ul>" : '')
        . staff_form('staff_dashboard.php#newcomers', 'newcomers', staff_user_field('A test account', 'who', 0), 'Leave them out', ['do' => 'out'], '', $token) . '</details></section>';
}

/**
 * The drawing: a flight of stairs down from the platform. A tread is as long as the share of them who got that far, and whoever stopped
 * there is still standing on it.
 */
function newcomers_stairs(array $f): string
{
    $each = max(1, (int)ceil(max($f['stop']) / 10));           // how many players one figure stands for
    $row  = function (string $key, string $icon, string $words, int $n) use ($f, $each): string {
        $stop = $f['stop'][$key];
        $stay = $f['last'][$key] - $stop;
        $men  = $stop > 0 ? (int)ceil($stop / $each) : 0;
        $crowd = '';
        for ($i = 0; $i < $men; $i++) {
            $x = $i * 13 + 1;
            $crowd .= "<path d='M" . ($x + 1) . " 6h9M" . ($x + 3) . " 5.4v-3h5v3' stroke-width='1.8' stroke='currentColor' fill='currentColor'/><circle cx='" . ($x + 5.5) . "' cy='8.6' r='2.5'/><path d='M" . ($x + 1) . " 26l1-12q3.500-2.500 7 0l1 12z'/>";
        }
        $pct = (int)round($n / max(1, $f['n']) * 100);
        return "<li><div class='nc-what'>" . ui_icon($icon, 20) . "<span>{$words}</span></div><div class='nc-stop" . ($stop > 0 ? '' : ' none') . "'>" . ($stop > 0 ? "<svg viewBox='0 0 " . ($men * 13) . " 26' width='" . ($men * 13) . "' height='26' aria-hidden='true'>{$crowd}</svg><span><b>" . number_format($stop) . '</b> stopped here</span>' : '<span>Nobody stopped here</span>')
            . ($stay > 0 ? '<small>' . number_format($stay) . ' still about</small>' : '') . "</div><div class='nc-tread'><i style='--v:{$pct}%'></i><span><b>" . number_format($n) . "</b> <small>{$pct}%</small></span></div></li>";
    };
    $out = $row('', 'user', 'Got off the train', $f['n']);
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        $out .= $row($key, $s['icon'], $s['text'], $f['done'][$key]);
    }
    return "<ol class='nc-stairs'>{$out}</ol>" . ($each > 1 ? "<p class='quiet nc-key'>One figure stands for " . number_format($each) . ' players.</p>' : '');
}

$GLOBALS['mcc_progress_listeners'][] = 'newcomer_counted';       // as progress_listen()
