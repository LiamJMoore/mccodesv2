<?php
declare(strict_types=1);

/** LMCodes: what criminal.php shows of the craft of crime. The rules are in Caper.php and CaperScene.php. */

/** '+3' or '−2', with a real minus. */
function caper_signed(int $n): string
{
    return ($n < 0 ? '&minus;' : '+') . abs($n);
}

/** The strip over a group of crimes: how good you are at this trade, and everything that moves your chance now. */
function caper_strip(string $trade, array $who, array $row, string $token): string
{
    $t = MCC_CAPER_TRADES[$trade];
    $s = caper_standing($trade, (int)($row['skill'][$trade] ?? 0));
    $p = caper_points($trade, $who, $row);
    $say = ['stats' => $t['lead'] === '' ? '' : ucfirst($t['lead']) . ' and ' . $t['and'], 'skill' => 'Skill', 'kit' => $t['kit'][0], 'hour' => $t['hour'] === 'dark' ? 'After dark' : 'Broad daylight', 'town' => 'A city with ' . $t['why'], 'set' => 'All three finds'];
    $out = '';
    foreach ($p as $k => $n) {
        if ($say[$k] !== '' && ($n !== 0 || $k === 'stats')) {
            $out .= '<li' . ($n < 0 ? " class='down'" : '') . '>' . e($say[$k]) . ' <b>' . caper_signed($n) . '</b></li>';
        }
    }
    $left = (int)ceil(($row['kit'][$trade] ?? 0) / MCC_CAPER_KIT['bars']);
    $price = caper_kit_price((int)$who['level']);
    return "<div class='trade'><p class='trade-how'><b>{$s['name']}</b><span>level {$s['level']}</span><span class='bar' style='--v:{$s['percent']}%'><i></i></span></p>"
        . ($out !== '' ? "<ul class='moves' aria-label='What moves your chance'>{$out}</ul>" : '')
        . ($left > 50 ? "<p class='kit'>" . e($t['kit'][0]) . ", {$left}% left</p>"
            : play_form('criminal.php', 'crime', "<button class='kit-buy'" . ((int)$who['money'] < $price ? ' disabled' : '') . '>' . ($left > 0 ? "Yours is at {$left}%. New " : 'Buy ') . '<span>' . e(lcfirst($t['kit'][0])) . '</span> <b>' . money_formatter($price) . '</b><small>+' . MCC_CAPER_KIT['points'] . ' points</small></button>', ['do' => 'kit', 'trade' => $trade], 'kit', $token))
        . elder_chip($trade, $row) . '</div>';
}

/** The scene somebody is in the middle of. $said is the card about the last choice. */
function caper_stage(int $userid, array $who, array $row, string $said, string $token): string
{
    global $db;
    $job = $row['job'];
    $c = caper_crime((int)$job['crime']);
    $ways = $c === null ? [] : caper_ways($job);
    $button = fn (string $key, string $inner, string $class = '', bool $off = false): string => "<button name='way' value='{$key}'" . ($class !== '' ? " class='{$class}'" : '') . ($off ? ' disabled' : '') . ">{$inner}</button>";
    $hidden = ['do' => 'choose', 'seq' => $row['seq']];
    if (!$ways && !isset($job['done']) && !isset($job['snag'])) {
        return $said . play_form('criminal.php', 'crime', $button('leave', 'The job fell through. Go home', 'btn'), $hidden, '', $token);
    }
    $done = (int)$db->value('SELECT `done` FROM `v4_crime_mastery` WHERE `userid` = ? AND `crime` = ?', [$userid, $job['crime']], 0);
    $extra = crime_extra(bonus_percent($userid, 'crime_pay') + (weather_crime_hours($c) !== '' ? MCC_WEATHER_HOURS_PAY : 0), bonus_percent($userid, 'crime_success'), $done, crime_streak($userid)['streak']);
    $chance = caper_press_chance($c, $who, $row, $extra['chance']) ?? 0;
    $base = caper_step_chance($chance, $job['base'] ?? $job['steps']);
    $heat = heat_facts($userid)['level'];
    $money = fn (int $percent): string => money_formatter((int)round((int)round((int)$c['crimeSUCCESSMUNY'] * (100 + $extra['pay']) / 100) * $percent / 100));
    $first = $job['step'] === 0 && !isset($job['snag']);                       // the way in can go wrong as well, and then there is no going home
    $m = $first ? ['title' => (string)$c['crimeNAME'], 'text' => 'You have all the time you want. How do you go in?', 'fig' => ''] : caper_moment($job['ahead'][$job['step'] - 1] ?? '');
    $m ??= ['title' => 'Nearly out', 'text' => '', 'fig' => ''];
    $snag = isset($job['snag']);
    if ($snag || isset($job['done'])) {
        $m = $snag ? ['title' => $job['snag'] === 'jail' ? 'They have you' : 'It is coming apart', 'text' => 'It has gone wrong, and in a moment it will be over. There is still one thing you could do.', 'fig' => $m['fig']]
            : ['title' => 'It is done', 'text' => 'The rest of them would be on the tram by now. You have been taught better, or worse.', 'fig' => ''];
        $ways = [];
    }
    $cost = (int)$c['crimeBRAVE'];
    $look = max(1, (int)round($cost * MCC_SCENE_LOOK['cost'] / 100));
    $level = caper_level((int)($row['skill'][$job['trade']] ?? 0));

    $light = crime_light((int)$who['location']);
    $place = crime_place((string)$c['cgNAME'], $job['trade']);
    $art = crime_scene($place, $light, crime_tier($level), $first ? 'walk' : '', $m['fig']);
    $pips = '';
    for ($i = 0; $i < $job['steps']; $i++) {
        $pips .= '<i' . ($i < $job['step'] ? " class='on'" : ($i === $job['step'] ? " class='now'" : '')) . '></i>';
    }
    $out = "<div class='caper' style='{$light['style']}'><div class='street-view'>{$art}<p class='street-name'>" . e($first ? (string)($c['cgNAME'] ?? 'Odd jobs') : (string)$c['crimeNAME']) . "</p></div>
<p class='caper-at'><span class='steps' aria-hidden='true'>{$pips}</span><span>Decision " . min($job['steps'], $job['step'] + 1) . " of {$job['steps']}</span><span class='hand'>" . ($first ? 'Up to <b>' . $money(100) . '</b>, and more if you are bold' : 'In your hands <b>' . $money(caper_hand($job)) . '</b> of ' . $money((int)$job['pot'])) . '</span></p>'
        . $said . "<section class='happens'><h4 tabindex='-1' data-now>" . e($m['title']) . '</h4><p>' . e($m['text']) . '</p></section>';
    $list = '';
    $techs = elder_known($row);
    foreach ($ways + elder_ways($row, $job) as $k => $w) {
        $o = caper_way_odds($w, $base, $job, $who, $heat);
        $by = isset($w['tech']) ? $techs[$w['tech']] : null;
        $list .= $button((string)$k, '<span><b>' . e($w['label']) . '</b><small>' . ($by !== null ? ($by['kind'] === 'note' ? 'You notice it, thanks to ' : 'From ') . e(MCC_ELDERS[$by['trade']]['short']) . '. ' : '') . ($w['stat'] === 'IQ' ? 'IQ' : ucfirst($w['stat'])) . ($o['stat'] !== 0 ? ' ' . caper_signed($o['stat']) : '') . ', '
            . ($w['pay'] > 0 ? "pays {$w['pay']}% more, " : '') . ['drop' => 'may cost you the bag', 'seen' => 'may be seen', 'hurt' => 'may hurt'][$w['risk']] . "</small></span><em>{$o['chance']}%<i style='--v:{$o['chance']}%'></i></em>",
            isset($w['tech']) ? 'taught' : '', $first && (int)$who['brave'] < $cost);
    }
    foreach ($first ? [] : ($snag ? elder_open($row, $job, ['slip']) : (isset($job['done']) ? elder_last($row, $job) : elder_open($row, $job, ['dodge']))) as $k => $t) {
        $list .= $button($k, '<span><b>' . e(elder_words($t['trade'])['learn'][$t['n']]['label']) . '</b><small>From ' . e(MCC_ELDERS[$t['trade']]['short']) . '. ' . ($t['kind'] === 'more' ? 'One more decision, and ' . elder_figure($t, 'pay', $job['trade']) . '% more if it goes well'
            : ($t['kind'] === 'tidy' ? 'No heat, and nothing comes of it. Costs ' . elder_figure($t, 'pot', $job['trade']) . '% of the take' : elder_price($t, $job, $who, $cost))) . '</small></span><em>' . ($t['kind'] === 'more' ? '' : 'Sure') . '</em>', 'taught');
    }
    if ($snag) {
        $list .= $button('take', '<span><b>' . ($job['snag'] === 'jail' ? 'Hold out your hands' : 'Run, with nothing') . '</b><small>' . ($job['snag'] === 'jail' ? 'It is a cell' : 'It is over, and you are not in a cell') . '</small></span><em>Sure</em>', 'leave');
    } elseif (isset($job['done'])) {
        $list .= $button('home', '<span><b>Go home with it</b><small>' . $money((int)$job['pot']) . '</small></span><em>Sure</em>', 'leave');
    } elseif (!$first && $level >= 25 && !$job['passed']) {
        $list .= $button('pass', '<span><b>Let this one pass</b><small>Once a job. Something else comes instead</small></span><em>Sure</em>');
    }
    if (!$first && !$snag && !isset($job['done'])) {
        $list .= $button('leave', '<span><b>Leave with what you have</b><small>' . $money(caper_hand($job)) . ', and your streak is left as it is</small></span><em>Sure</em>', 'leave');
    }
    $out .= play_form('criminal.php', 'crime', $list, $hidden, 'ways', $token);
    if ($first) {
        $out .= "<div class='before'>" . play_form('criminal.php', 'crime', ($job['look'] ? '' : $button('look', "Look it over first <small>{$look} brave, +" . MCC_SCENE_LOOK['points'] . ' points on every choice</small>', 'ghost', (int)$who['brave'] < $cost + $look))
            . $button('leave', 'Not tonight', 'ghost'), $hidden, '', $token) . '</div>';
        if ($job['look']) {
            $ahead = array_filter(array_map('caper_moment', array_slice($job['ahead'], 0, $job['steps'] - 1)));
            $out .= "<p class='seen-it'>You have looked it over. Be ready for: <b>" . implode('</b>, then <b>', array_map(fn (array $a): string => e(lcfirst($a['title'])), $ahead)) . '</b>.</p>';
        }
    }
    $minutes = (int)$c['crimeJAILTIME'] > 0 ? max(1, (int)round((int)$c['crimeJAILTIME'] * (100 - bonus_percent($userid, 'jail_time')) / 100)) : 0;
    $notes = array_filter([$first ? "It costs {$cost} brave once you go in" : '', $job['look'] && !$first ? 'You looked it over: +' . MCC_SCENE_LOOK['points'] : '', $job['marks'] > 0 ? 'You have been seen or hurt: &minus;' . MCC_SCENE_MARK * $job['marks'] : '',
        $heat > 2 ? 'The law is looking for you: &minus;' . MCC_SCENE_HEAT * ($heat - 2) : '']);
    return $out . "<p class='fine'>" . ($notes ? implode('. ', $notes) . '. ' : '') . ($snag || isset($job['done']) ? '' : 'When a choice goes wrong, half the time it only costs you something. Otherwise it is over: even odds that you run with nothing, or get ' . ($minutes > 0 ? "{$minutes} min in jail" : 'caught') . '.') . '</p></div>';
}

/** Every trade, what it leans on, and what has turned up: for the foot of the page. */
function caper_shelf(array $row): string
{
    $out = $finds = '';
    foreach (MCC_CAPER_TRADES as $key => $t) {
        $s = caper_standing($key, (int)($row['skill'][$key] ?? 0));
        $next = array_filter(array_keys(MCC_CAPER_MARKS), fn (int $l): bool => $l > $s['level']);
        $out .= "<li><b>{$t['name']}</b><span class='lv'>{$s['level']}</span><span class='bar' style='--v:{$s['percent']}%'><i></i></span><small>" . ($t['lead'] === '' ? 'Leans on nothing in particular' : ucfirst($t['lead']) . ', then ' . $t['and'])
            . ($next ? '. At ' . reset($next) . ': ' . lcfirst(MCC_CAPER_MARKS[reset($next)]) : '') . '</small></li>';
        foreach (array_intersect_key(MCC_CAPER_FINDS[$key], $row['finds']) as [$name, $words]) {
            $finds .= '<li><b>' . e($name) . '</b><small>' . e($words) . '</small></li>';
        }
    }
    $all = array_sum(array_map('count', MCC_CAPER_FINDS));
    $n = count(array_intersect_key($row['finds'], array_merge(...array_values(MCC_CAPER_FINDS))));
    return "<details class='how shelf' id='trades'><summary>Your trades" . ($n > 0 ? " and finds, {$n} of {$all}" : '') . "</summary><p><a href='criminal.php?see=name'>What they call you, and the old hands who teach</a></p><ul class='trades'>{$out}</ul>" . ($finds !== '' ? "<h4>Things that turned up</h4><ul class='finds'>{$finds}</ul>" : "<p>Now and then a clean job turns up something nobody was looking for. You keep it. There are three in each trade, and all three are worth a point.</p>") . '</details>';
}
