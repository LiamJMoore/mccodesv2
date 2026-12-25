<?php
declare(strict_types=1);

/** LMCodes: what follow.php shows of the residents' big money (BigMoney.php). It only reads. */

const MCC_BIG_TIMES = ['boom' => ['Booming', 'Everybody is buying, and nobody asks what it was last week.'], 'even' => ['Ordinary', 'Shops open, shops shut, and in between somebody buys a hat.'], 'slump' => ['On its knees', 'Half the blinds are down, and the other half are for sale.']];

/** A city's week, added up by who and whom: for big_web(). */
function big_week(int $city): array
{
    global $db;
    return $db->all('SELECT `a`, `a_id`, MAX(`a_name`) AS `a_name`, `b`, `b_id`, MAX(`b_name`) AS `b_name`, SUM(`money`) AS `money`, MAX(`fear`) AS `fear` FROM `v4_big_flows` WHERE `city` = ? AND `at` > ? GROUP BY `a`, `a_id`, `b`, `b_id`, `money` > 0', [$city, time() - 7 * 86400]);
}

/** How trade stands, and the reasons, each with its weight. */
function big_trade_html(array $pulse, string $city): string
{
    [$word, $line] = MCC_BIG_TIMES[$pulse['state']];
    $o = "<section class='trade t-{$pulse['state']}'><div><small>Trade in " . e($city) . "</small><b>{$word}</b><p>{$line}</p>"
        . "<svg viewBox='0 0 300 26' role='img' aria-label='{$pulse['mood']} on a scale from minus 100 to 100'><path class='rail' d='M4 13H296'/><path class='ends' d='M" . (150 - 1.46 * MCC_BIG_TURN[0]) . ' 6v14M' . (150 + 1.46 * MCC_BIG_TURN[0]) . " 6v14'/><circle cx='" . round(150 + 1.46 * $pulse['mood'], 1) . "' cy='13' r='8'/></svg>"
        . '<p class=\'quiet\'>' . ($pulse['state'] === 'boom' ? 'While it lasts a shift at a job here pays ' . MCC_BIG_BOOM_PAY . '% more, and the residents\' companies take ' . MCC_BIG_BOOST . '% more a day.' : ($pulse['state'] === 'slump' ? 'The residents\' companies take ' . MCC_BIG_BOOST . '% less a day. It costs players nothing.' : 'Past either mark the good or the bad times begin.')) . ($pulse['at'] > 0 ? ' Last added up ' . talk_ago((int)$pulse['at']) . '.' : '') . '</p></div>';
    if ($pulse['why']) {
        $o .= "<ul aria-label='Why'>";
        foreach ($pulse['why'] as [$why, $n]) {
            $o .= "<li class='" . ($n > 0 ? 'up' : 'down') . "'><span>" . e((string)$why) . '</span><b>' . ($n > 0 ? '+' : '&minus;') . abs((int)$n) . '</b></li>';
        }
        $o .= '</ul>';
    }
    return $o . '</section>';
}

/** The robberies people are talking about. $u: the player's row. $day: their side of today, or null. $took: job => side, whichever day it was. */
function big_jobs_html(array $jobs, array $u, ?array $day, array $took, int $firm, string $token): string
{
    if (!$jobs) {
        return "<p class='quiet'>Nobody is planning anything that anybody has heard of.</p>";
    }
    $covers = [];
    global $db;
    $sides = big_job_sides(array_column($jobs, 'id'));
    foreach ($db->all('SELECT `firm`, `gang` FROM `v4_big_covers` WHERE `firm` IN (' . implode(', ', array_map(fn (array $j): int => (int)$j['target'], $jobs)) . ')') as $c) {
        $covers[(int)$c['firm']] = (int)$c['gang'];
    }
    $o = "<ul class='jobs'>";
    foreach ($jobs as $j) {
        [$id, $city] = [(int)$j['id'], (int)$j['city']];
        ['odds' => $odds, 'why' => $why] = big_job_odds($j, ...big_job_air($j, $covers[(int)$j['target']] ?? 0), covered: $covers[(int)$j['target']] ?? 0, sides: $sides[$id]);
        $o .= '<li><h5>' . e($j['gang_name']) . ' mean to empty the ' . ($j['kind'] === 'till' ? 'till' : 'vault') . ' of ' . e($j['name']) . '</h5>'
            . '<p>' . ucfirst(fair_left(max(60, (int)$j['due'] - time()))) . ' from now. ' . big_odds_words($odds) . "</p><div class='odds' role='img' aria-label='{$odds} in 100 that it goes well for them'><i style='width:{$odds}%'></i><b>{$odds} in 100</b></div>";
        if ($why) {
            $o .= "<ul class='why'>";
            foreach ($why as [$words, $n]) {
                $o .= '<li>' . $words . ' <b>' . ($n > 0 ? '+' : '&minus;') . abs($n) . '</b></li>';
            }
            $o .= '</ul>';
        }
        if (isset($took[$id])) {
            $o .= "<p class='mine'>" . ($took[$id] === 'crew' ? 'You are keeping watch for them.' : 'You have had a word with ' . e($j['name']) . '.') . ' You will hear how it went.</p></li>';
            continue;
        }
        $bar = ['crew' => big_side_bar($u, $j, 'crew', $day, $firm), 'law' => big_side_bar($u, $j, 'law', $day, $firm)];
        if ($bar['law'] !== null) {
            $o .= "<p class='quiet'>" . e($bar['law']) . '</p></li>';
            continue;
        }
        $o .= "<div class='sides'>";
        foreach (['crew' => ['Keep watch for them', 'if it goes well, and a little heat either way'], 'law' => ['Have a word with ' . $j['name'], 'if it does not']] as $side => [$words, $when]) {
            $o .= '<div>' . ($bar[$side] === null ? play_form('follow.php?city=' . $city, 'follow', '<button' . ($side === 'law' ? " class='ghost'" : '') . '>' . e($words) . '</button>', ['do' => $side, 'job' => $id], '', $token) . '<small>' . money_formatter(big_side_worth((int)$u['level'], $side)) . " {$when}</small>" : '<small>' . e($bar[$side]) . '</small>') . '</div>';
        }
        $o .= '</div></li>';
    }
    return $o . '</ul>';
}

function big_odds_words(int $odds): string
{
    return $odds >= 65 ? 'They have every reason to whistle.' : ($odds >= 45 ? 'It could go either way.' : 'Somebody ought to tell them to stay at home.');
}

/** How frightened a company is, in a word. */
function big_fear_word(int $fear): string
{
    return $fear >= 75 ? 'terrified' : ($fear >= 50 ? 'frightened' : ($fear >= 25 ? 'uneasy' : 'used to it'));
}

/** Who pays whom to keep their windows. */
function big_covers_html(array $covers): string
{
    if (!$covers) {
        return "<p class='quiet'>No company here pays anybody. It cannot last.</p>";
    }
    $o = "<ul class='covers'>";
    foreach ($covers as $c) {
        $o .= "<li><span><a href='firms.php?f={$c['firm']}'>" . e(big_name($c['shop'])) . "</a> pays <a href='gangs.php?action=view&amp;ID={$c['gang']}'>" . e(big_name($c['gangNAME'])) . '</a></span><small>' . (int)$c['rate'] . '% of a day, ' . money_formatter((int)$c['paid']) . ' so far. ' . ucfirst(big_fear_word((int)$c['fear'])) . ((int)$c['missed'] > 0 ? ", and behind with it <span class='tag bad'>late</span>" : '') . '</small></li>';
    }
    return $o . '</ul>';
}

/** The Hall's work, lately. */
function big_contracts_html(array $all): string
{
    $o = '';
    foreach ($all as $c) {
        [$work, $after] = MCC_BIG_WORKS[(int)$c['work']] ?? ['A piece of work', ''];
        $o .= '<li>' . match ($c['state']) {
            'open' => '<b>' . e($work) . '</b><small>On the desk. It is given out in ' . fair_left(max(60, (int)$c['due'] - time())) . '.</small>',
            'off' => '<b>' . e($work) . '</b><small>Nobody was fit to do it, so nobody has.</small>',
            default => '<b>' . e($work) . '</b><small>' . e($c['name']) . ', for ' . money_formatter((int)$c['price']) . '. ' . ((int)$c['bent'] === 1 ? e($c['gang_name']) . ' had ' . money_formatter((int)$c['cut']) . ' of it. ' . ($c['loser'] !== '' ? e($c['loser']) . ' had asked for less. ' : '') . e($after) . " <span class='tag bad'>bent</span>" : 'It was the best of those who asked.') . '</small>',
        } . '</li>';
    }
    return $o === '' ? "<p class='quiet'>The desk is empty.</p>" : "<ul class='works'>{$o}</ul>";
}
