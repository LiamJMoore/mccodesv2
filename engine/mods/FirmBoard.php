<?php
declare(strict_types=1);
/**
 * The trades of the city, for firms.php?t=trades: every kind of company, what one costs and what it teaches, the places
 * free in it tonight, and who has made the most of it in the last week.
 *
 * What is published about somebody's company: what it made over the last seven closed days, rounded down to two figures,
 * and only if it made anything. Not the till, not a loss, not a single day: a rival who reads this learns that the place
 * does well, which the queue at the door told them already. Profit and not sales, because two friends can pass the same
 * barrels to and fro all week and sell a fortune without making a penny. Money put in or drawn out never counts (firm_net()).
 */
const MCC_FIRM_RICH_PAGE = 15;
const MCC_FIRM_RICH_DAYS = 7;

/** For every trade: ['open' => players' companies, 'hiring' => with a card in the window, 'free' => places a player could have, 'npc' => residents' companies]. Three queries. */
function firm_trades(): array
{
    global $db;
    $out = array_fill_keys(array_keys(MCC_FIRMS), ['open' => 0, 'hiring' => 0, 'free' => 0, 'npc' => 0]);
    foreach ($db->all("SELECT `kind`, `size`, COUNT(*) AS `n`, SUM(`hiring` <> '') AS `h` FROM `v4_firms` WHERE `state` = 'open' AND `npc` = 0 GROUP BY `kind`, `size`") as $r) {
        if (isset($out[$r['kind']])) {
            $out[$r['kind']]['open'] += (int)$r['n'];
            $out[$r['kind']]['hiring'] += (int)$r['h'];
            $out[$r['kind']]['free'] += (int)$r['n'] * array_sum(firm_places($r['kind'], (int)$r['size']));
        }
    }
    foreach ($db->all("SELECT `f`.`kind`, COUNT(*) AS `n` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` AND `f`.`state` = 'open' AND `f`.`npc` = 0 GROUP BY `f`.`kind`") as $r) {
        if (isset($out[$r['kind']])) {
            $out[$r['kind']]['free'] = max(0, $out[$r['kind']]['free'] - (int)$r['n']);
        }
    }
    foreach (resident_firm_places() as $kind => $all) {
        $out[$kind]['npc'] = count($all);
        $out[$kind]['free'] += array_sum(array_column($all, 'free'));
    }
    return $out;
}

/** The places at each post of a trade that no player holds, in every open company of it: post => how many. */
function firm_trade_free(string $kind): array
{
    global $db;
    $free = array_fill_keys(array_keys(MCC_FIRMS[$kind]['posts']), 0);
    foreach ($db->all("SELECT `size`, COUNT(*) AS `n` FROM `v4_firms` WHERE `kind` = ? AND `state` = 'open' AND `npc` = 0 GROUP BY `size`", [$kind]) as $r) {
        foreach (firm_places($kind, (int)$r['size']) as $post => $n) {
            $free[$post] += $n * (int)$r['n'];
        }
    }
    foreach ($db->all("SELECT `s`.`post`, COUNT(*) AS `n` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `f`.`kind` = ? AND `f`.`state` = 'open' AND `f`.`npc` = 0 GROUP BY `s`.`post`", [$kind]) as $r) {
        if (isset($free[$r['post']])) {
            $free[$r['post']] = max(0, $free[$r['post']] - (int)$r['n']);
        }
    }
    foreach (resident_firm_places($kind)[$kind] ?? [] as $firm) {
        foreach ($firm['posts'] as $post => $n) {
            $free[$post] += $n;
        }
    }
    return $free;
}

/** A sum as the city hears of it: rounded down to two figures. */
function firm_heard(int $n): int
{
    $step = 10 ** max(0, strlen((string)max(0, $n)) - 2);
    return intdiv(max(0, $n), $step) * $step;
}

/**
 * The companies of a trade that made something over the last week, best first: [rows, how many there are]. Each row has
 * 'made' (rounded, see firm_heard()), 'staff', and the company's own columns.
 */
function firm_rich(string $kind, int $page = 1): array
{
    global $db;
    $net = implode(' - ', ['SUM(`b`.`sales`) + SUM(`b`.`other`)', ...array_map(fn (string $c): string => "SUM(`b`.`{$c}`)", ['goods', 'wages', 'hands', 'running', 'fees', 'upkeep', 'losses'])]);      // firm_net(), in SQL
    $today = firm_today();
    $from = "FROM `v4_firms` AS `f` INNER JOIN `v4_firm_books` AS `b` ON `b`.`firm` = `f`.`id` AND `b`.`day` BETWEEN ? AND ? WHERE `f`.`kind` = ? AND `f`.`state` = 'open' AND `f`.`npc` = 0 AND `f`.`owner` IS NOT NULL GROUP BY `f`.`id` HAVING {$net} > 0";
    $with = [$today - MCC_FIRM_RICH_DAYS, $today - 1, $kind];
    $n = (int)$db->value("SELECT COUNT(*) FROM (SELECT `f`.`id` {$from}) AS `x`", $with, 0);
    // two steps and not one: MariaDB 10.11 can turn the ranked list into a lateral join inside a bigger query, and then forgets its LIMIT
    $made = $n === 0 ? [] : array_column($db->all("SELECT `f`.`id`, {$net} AS `made` {$from} ORDER BY `made` DESC, `f`.`id` LIMIT " . MCC_FIRM_RICH_PAGE . ' OFFSET ' . (max(1, $page) - 1) * MCC_FIRM_RICH_PAGE, $with), 'made', 'id');
    if (!$made) {
        return [[], $n];
    }
    $them = array_column($db->all('SELECT `f`.`id`, `f`.`name`, `f`.`size`, `f`.`stars`, `f`.`hiring`, `f`.`owner`, `f`.`city`, `u`.`username`, (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) AS `staff`
        FROM `v4_firms` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` WHERE `f`.`id` IN (' . implode(', ', array_map('intval', array_keys($made))) . ')'), null, 'id');
    $rows = [];
    foreach ($made as $id => $sum) {
        if (isset($them[$id])) {
            $rows[] = $them[$id] + ['made' => $sum];
        }
    }
    foreach ($rows as &$r) {
        $r['made'] = firm_heard((int)$r['made']);
        $r['free'] = max(0, array_sum(firm_places($kind, (int)$r['size'])) - (int)$r['staff']);
    }
    return [$rows, $n];
}

/** What a trade buys and makes, in a sentence. */
function firm_trade_goods(string $kind): string
{
    $k = MCC_FIRMS[$kind];
    $good = fn (string $g): string => strtolower(MCC_FIRM_GOODS[$g]['name']);
    $o = $k['uses'] !== null ? 'Buys ' . $good($k['uses'][0]) . ', about $' . round($k['uses'][1] * 100) . ' of it for every $100 of trade.' : 'Buys nothing in.';
    return $o . ($k['makes'] !== null ? ' Makes ' . $good($k['makes']) . ', for the city or for other companies.' : '');
}

/** Every trade there is. */
function firm_trades_html(array $me): string
{
    $all = firm_trades();
    $o = '<p>There are ' . count(MCC_FIRMS) . ' ways to make a living here, from a box on a corner to a platform out at sea. See what each one teaches before you ask for a post, and what it costs before you open your own.</p>';
    foreach ([1 => 'Companies', 2 => 'Giants'] as $class => $title) {
        $o .= "<h4>{$title}</h4><ul class='trades'>";
        foreach (MCC_FIRMS as $key => $k) {
            if ($k['class'] !== $class) {
                continue;
            }
            $n = $all[$key];
            $stats = array_unique(array_map(fn (array $p): string => firm_stat_name($p[1]), array_values($k['posts'])));
            $o .= "<li><a href='firms.php?t=trades&amp;k={$key}'><span class='tr-n'><b>{$k['name']}</b><small>Teaches " . implode(', ', $stats) . "</small></span><span class='tr-c'>" . money_formatter($k['price']) . '<small>' . ((int)$me['level'] >= $k['level'] ? 'to open' : "level {$k['level']}") . "</small></span><span class='tr-p" . ($n['free'] ? '' : ' nil') . "'>" . number_format($n['free']) . '<small>'
                . ($n['free'] === 1 ? 'place' : 'places') . " free</small></span><span class='tr-w'>" . number_format($n['open']) . '<small>open' . ($n['hiring'] ? ', ' . number_format($n['hiring']) . ' hiring' : '') . ($n['npc'] ? '<br />' . number_format($n['npc']) . ' (residents)' : '') . '</small></span></a></li>';
        }
        $o .= '</ul>';
    }
    return $o;
}

/** One trade, up close. $me: the reader's row, with their stats. */
function firm_trade_html(string $kind, array $me, int $page): string
{
    global $db;
    $k = MCC_FIRMS[$kind];
    $id = (int)$me['userid'];
    $skill = (int)$db->value('SELECT `skill` FROM `v4_firm_skill` WHERE `userid` = ? AND `kind` = ?', [$id, $kind], 0);
    $free = firm_trade_free($kind);
    [$rich, $many] = firm_rich($kind, $page);
    $sky = firm_world()[firm_today()]['sky'];
    $draw = ['id' => 0, 'kind' => $kind, 'name' => $k['name'], 'size' => 3, 'wa' => 1, 'wb' => 1, 'state' => 'open', 'pull' => 150, 'wash' => 0, 'st' => firm_state_new($kind, 3)];
    $own = (int)$me['level'] >= $k['level'];
    $o = "<div class='co-scene'>" . firm_scene($draw, $sky, art_phase()) . "</div><div class='co-title'><h4>{$k['name']}</h4><p>{$k['line']}</p></div>
<dl class='facts'><div><dt>to open</dt><dd>" . money_formatter($k['price']) . "</dd></div><div><dt>needs</dt><dd>Level {$k['level']}</dd></div><div><dt>an ordinary day&#39;s sales</dt><dd>" . money_formatter($k['gross']) . '</dd></div></dl>'
        . '<p>' . firm_trade_goods($kind) . ' ' . ($k['class'] === 2 ? 'It is a giant: you can own one, beside an ordinary company.' : 'You can own one company, and a giant beside it.') . "</p><p class='tr-do'><a class='btn" . ($own ? '' : ' ghost') . "' href='business.php?new&amp;k={$kind}'>" . ($own ? 'Open one' : 'What opening one takes') . "</a><a class='btn ghost' href='firms.php?t=hiring&amp;k={$kind}'>Who is hiring</a></p>";
    $o .= "<section class='tr-posts'><h4>What the work does for you</h4><p>Hold a post for a whole day, midnight to midnight, and you learn from it when the books close. A day here is worth <b>" . firm_lesson_percent($kind, $skill) . '%</b> of what a full bar of energy would do for you in the gym' . (firm_lesson_percent($kind, $skill) < firm_lesson_percent($kind, 100) ? ', and ' . firm_lesson_percent($kind, 100) . '% once you know the trade' : '') . '. It costs you no energy. Stay away for ' . MCC_FIRM_LESSON_AWAY . " days and it stops until you are back.</p><ul class='lessons'>";
    foreach ($k['posts'] as $key => $p) {
        $q = firm_quality((float)$me[$p[1]], $p[2], $skill, 0, false);
        $o .= "<li><div><b>{$p[0]}</b><small>" . firm_stat_name($p[1]) . ' suits it, and ' . number_format($p[2]) . " is plenty. You have " . number_format((float)$me[$p[1]]) . ", so you would be worth " . fv_quality($q) . ".</small></div><div class='l-gain'><strong>" . firm_lesson_words(firm_lesson_for($me, $kind, $key, $skill), $p[1]) . '</strong><small>a day, to you</small></div><div><strong>' . money_formatter($p[4]) . '</strong><small>hired hand&#39;s wage. Ask for up to ' . money_formatter(intdiv($p[4] * MCC_FIRM_WAGE_MAX, 100)) . "</small></div><div class='l-free" . ($free[$key] ? '' : ' nil') . "'><strong>" . number_format($free[$key]) . '</strong><small>' . ($free[$key] === 1 ? 'place' : 'places') . ' free</small></div></li>';
    }
    $o .= '</ul><p>While you hold a post you also get ' . firm_perk($kind, $skill) . '% ' . MCC_FIRM_PERKS[$k['perk'][0]] . (firm_perk($kind, $skill) < $k['perk'][1] ? ", growing to {$k['perk'][1]}%" : '') . '. ' . ($skill > 0 ? "You know {$skill}% of this trade already, and that never leaves you." : 'What you learn of the trade stays with you when you go.') . '</p></section>';
    $o .= "<section class='tr-rich' id='rich'><h4>Who made the most of it</h4><p class='quiet'>Profit over the last " . MCC_FIRM_RICH_DAYS . ' days, rounded down. The city hears that a place did well, never what is in its till. Anybody who lost money is not on the list.</p>';
    if (!$rich && $many > 0) {
        return $o . "<p>The list ends before that. <a href='firms.php?t=trades&amp;k={$kind}#rich'>Back to the top of it</a>.</p></section>";
    }
    if (!$rich) {
        return $o . "<p>Nobody made anything out of this last week. " . ($own ? "<a href='business.php?new&amp;k={$kind}'>There is room at the top</a>." : 'There is room at the top.') . '</p></section>';
    }
    $top = max(1, (int)$rich[0]['made']);
    $o .= "<ol class='rich'>";
    foreach ($rich as $i => $f) {
        $at = ($page - 1) * MCC_FIRM_RICH_PAGE + $i + 1;
        $o .= '<li' . ($at === 1 ? " class='first'" : '') . ((int)$f['owner'] === $id ? " aria-label='Yours'" : '') . "><b class='r-at'>{$at}</b><div class='r-who'><a href='firms.php?f={$f['id']}'>" . e($f['name']) . '</a><small>' . plate_name((int)$f['owner'], $f['username']) . ((int)$f['owner'] === $id ? ' (you)' : '') . ', ' . e(city_name((int)$f['city'])) . "</small></div><div class='r-made'><strong>" . money_formatter($f['made']) . "</strong><i style='--v:" . max(2, (int)round($f['made'] * 100 / $top)) . "%'></i></div><div class='r-st'><strong>{$f['stars']}</strong><small>of 10</small></div><div class='r-free'>"
            . ($f['hiring'] !== '' && $f['free'] ? "<span class='tag gold'>Hiring</span>" : '') . '<small>' . ($f['free'] ? $f['free'] . ($f['free'] === 1 ? ' place free' : ' places free') : 'Full of players') . '</small></div></li>';
    }
    return $o . '</ol>' . talk_pager($page, (int)ceil($many / MCC_FIRM_RICH_PAGE), fn (int $n): string => "firms.php?t=trades&k={$kind}&p={$n}#rich") . '</section>';
}

/** Last night's lesson and all of them, for the post somebody holds. $p is firm_post_of() with the reader's stats beside it. */
function firm_lesson_html(array $p, array $me): string
{
    $stat = MCC_FIRMS[$p['kind']]['posts'][$p['post']][1];
    $day = (int)$p['lesson_day'];
    $next = firm_lesson_words(firm_lesson_for($me, $p['kind'], $p['post'], (int)$p['skill']), $stat);
    if ($day === 0 || (float)$p['taught'] <= 0) {
        return "<section class='l-night'><h4>What it teaches you</h4><p>Your first lesson comes when you have been here a whole day, midnight to midnight: about <b>{$next}</b>, and as much again every night after.</p></section>";
    }
    $last = $day >= firm_today() - 1 ? 'last night' : 'on ' . firm_date($day, 'l j F');
    return "<section class='l-night'><h4>What it teaches you</h4><p><strong>" . firm_lesson_words((float)$p['lesson'], $stat) . "</strong> {$last}, and " . firm_lesson_words((float)$p['taught'], $stat) . ' since you took the post. ' . ($day >= firm_today() - 1 ? "Tonight, about {$next}." : 'Nothing since: the doors were shut, or you were away for more than ' . MCC_FIRM_LESSON_AWAY . ' days.') . '</p></section>';
}
