<?php
declare(strict_types=1);
/**
 * The dossier: who runs the city, where the player stands with them, what moved and why. It starts small. A newcomer
 * sees who holds the city they are in and what that means; the other powers, the month's storyline and the prices
 * elsewhere open as they play. The rules are in engine/mods/Living*.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (isset($_POST['do'])) {
    if (!verify_csrf_code('dossier', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $with = in_choice('power', array_keys(MCC_POWERS), '', $_POST);
        $do = in_choice('do', ['answer', 'work', 'amends', 'favour', 'lend'], '', $_POST);
        $said = match (true) {
            $do === 'answer' => folk_answer($userid, in_int('id', 0, $_POST), in_int('pick', 99, $_POST)),
            $do === 'lend' => living_lend($userid, in_choice('side', ['a', 'b'], '', $_POST)),
            $with === '' || $do === '' => play_outcome('info', 'Nothing doing', 'Nobody knows what you meant by that.'),
            $do === 'work' => living_work($userid, $with),
            $do === 'amends' => living_amends($userid, $with),
            default => living_favour($userid, $with),
        };
        $ir = array_replace($ir, $db->row('SELECT `money`, `energy`, `brave`, `jail`, `hospital`, `exp` FROM `users` WHERE `userid` = ?', [$userid]));
    }
}
$s = living_state();
$me = living_me($userid, true);
$level = (int)$ir['level'];
$stage = living_stage($level, $me);
$here = (int)$ir['location'];
$f = in_choice('f', array_keys(MCC_POWERS), '', $_GET + ['f' => in_str('power', 8, '', $_POST)]);
$view = in_choice('v', ['prices', 'people', 'history'], '', $_GET);
$held = !((int)$ir['jail'] <= 0 && (int)$ir['hospital'] <= 0);
$day = $s['day'];

$tabs = ['' => ['dossier.php', 'Tonight'], 'prices' => ['dossier.php?v=prices', 'Prices'], 'people' => ['dossier.php?v=people', 'People you met'], 'history' => ['dossier.php?v=history', 'What the city remembers']];
echo '<div class="lv">' . $said;
$bar = "<nav class='tabs' aria-label='The dossier'>";
foreach ($tabs as $k => [$href, $name]) {
    $on = $f === '' && $view === $k;
    $bar .= "<a href='{$href}'" . ($on ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
$bar .= '</nav>';

// ------------------------------------------------------------------------------------------ one power
if ($f !== '') {
    $p = MCC_POWERS[$f];
    $lead = $s['f'][$f];
    $v = $me['s'][$f] / 100;
    $band = living_band($v);
    $temper = MCC_POWER_TEMPERS[$lead['t']];
    $plan = living_plan($s, $f);
    $cities = living_held($s, $f);
    $next = $day + 1;
    while (living_turn($next) !== $f) {
        $next++;
    }
    echo $bar . "<header class='lv-power'>" . living_portrait($lead['face'], 132) . "<div><h3>{$p['name']}</h3><p class='lede'>" . ucfirst($p['what']) . ". {$p['aim']}</p><p><b>" . e($lead['who']) . "</b> has the chair, and has had it " . ($day - $lead['since']) . " days. <b>{$temper['name']}.</b> {$temper['text']}</p></div></header>
<dl class='facts'><div><dt>Strength</dt><dd>" . round($lead['s']) . '</dd></div><div><dt>Money</dt><dd>' . round($lead['w']) . '</dd></div><div><dt>Holds</dt><dd>' . ($cities ? implode(', ', array_map(fn (int $c): string => e(city_name($c)), array_keys($cities))) : 'Nothing') . "</dd></div></dl>";

    echo "<section class='lv-stand'><h4>You and them</h4><div class='lv-line'>" . living_scale($v) . '</div>';
    [$kind] = array_keys(MCC_STANDING_GIVES[$f]);
    $words = ['One of theirs, from ' . MCC_STANDING_CLOSE, 'A friend, from ' . MCC_STANDING_FRIEND, 'Unwelcome, from &minus;' . MCC_STANDING_FRIEND, 'Marked, from &minus;' . MCC_STANDING_CLOSE];
    $more = [['half as much again for work', 'in a cell or on a ward they get you out, for ' . MCC_STANDING_FAVOUR . ' points'], ['a quarter more for work', 'they tell you what they are about to do', 'they will halve a sentence or a stay, for ' . MCC_STANDING_FAVOUR . ' points'], ['no work from them'], ['no work from them']];
    echo "<ul class='lv-bands'>";
    foreach ($words as $i => $w) {
        echo '<li' . ($band === $i ? " class='on'" : '') . "><b>{$w}</b><span>" . living_effect($kind, MCC_STANDING_GIVES[$f][$kind][$i]) . '; ' . implode('; ', $more[$i]) . '.</span></li>';
    }
    echo "</ul><p class='quiet'>In a city they hold the first of these is doubled, shops there charge you up to " . (int)(MCC_MARKET_STANDING * 100) . '% less or more, and your guard in fights goes up or down. Standing drifts back towards nothing by ' . MCC_STANDING_FADE / 100 . ' points a day.</p>';

    // what can be done about it today
    $job = living_job($s, $f, $v, $level);
    $token = living_token();
    echo "<div class='lv-do'>";
    if ($held && $band !== null && $band <= 1 && !isset($me['today']['favour'])) {
        echo "<div><b>Call in a favour</b><p>" . ($band === 0 ? 'They will have you out tonight.' : 'They can make half of it go away.') . ' It costs ' . MCC_STANDING_FAVOUR . ' points of what they think of you.</p>' . play_form('dossier.php?f=' . $f, 'dossier', '<button>Ask them</button>', ['do' => 'favour', 'power' => $f], '', $token) . '</div>';
    }
    if ($job === null) {
        echo "<div><b>No work for you here</b><p>They will not hire anybody they think of as unwelcome.</p></div>";
    } else {
        echo "<div" . ($job['war'] ? " class='war'" : '') . "><b>" . e($job['name']) . '</b><p>' . e($job['text']) . "</p><p class='terms'>Pays <b>" . money_formatter($job['pay']) . "</b>. Costs {$job['cost']} {$job['bar']}. <b>{$job['odds']}%</b> it goes well. If not: {$job['risk'][1]} min in " . ($job['risk'][0] === 'jail' ? 'jail' : 'hospital') . ". <span class='down'>" . ui_icon('ban', 13) . MCC_POWERS[$job['foe']]['name'] . '</span></p>'
            . (isset($me['today']['job']) ? "<p class='quiet'>You have worked for somebody today. Come back tomorrow.</p>" : ($held ? "<p class='quiet'>Not from in there.</p>" : play_form('dossier.php?f=' . $f, 'dossier', '<button>Do it</button>', ['do' => 'work', 'power' => $f], '', $token))) . '</div>';
    }
    if ($v < 0) {
        $price = living_amends_price($level, $here);
        echo "<div><b>Make amends</b><p>An envelope puts back " . min(MCC_STANDING_AMENDS, (int)ceil(-$v)) . ' points and never makes a friend. Today it takes ' . money_formatter($price) . '. ' . market_note('favours', $here, market_index('favours', $here)) . '</p>'
            . (isset($me['today']['amends']) ? "<p class='quiet'>One envelope a day.</p>" : play_form('dossier.php?f=' . $f, 'dossier', "<button class='ghost'>Send " . money_formatter($price) . '</button>', ['do' => 'amends', 'power' => $f], '', $token)) . '</div>';
    }
    echo '</div></section>';

    // how they decide: the same rules for all six, the one that applies marked
    $rules = ['squeeze' => 'Money under ' . $temper['broke'] . ': squeeze the city they hold firmest. Prices there go up.', 'push' => 'Somebody holds their home, or a mood at ' . str_replace('-', '&minus;', (string)$temper['war']) . ' or worse and the strength to win: a fight over a city.',
        'recruit' => 'Strength under ' . MCC_LIVING_RECRUIT . ': hire.', 'pact' => 'A mood at ' . $temper['pact'] . ' or better, and neither has a partner: shake hands for ' . MCC_LIVING_PACT_DAYS . ' days.', 'craft' => 'Otherwise: business as usual.'];
    echo "<div class='lv-two'><section><h4>What they do next</h4><p>They move on a <b>" . gmdate('l', $next * 86400) . '</b>. ' . (living_hears($me, $f) ? living_plan_words($s, $f, $plan) : 'Their friends would tell you what they have in mind, and so would The Courier\'s. Or work it out: these are their rules, in order.') . "</p><ol class='lv-rules'>";
    foreach ($rules as $act => $r) {
        echo '<li' . (living_hears($me, $f) && $plan['act'] === $act ? " class='on'" : '') . ">{$r}</li>";
    }
    echo "</ol></section><section><h4>What they think of the others</h4><ul class='lv-moods'>";
    foreach (living_moods($s, $f) as $o => $mood) {
        echo "<li><a href='dossier.php?f={$o}'>" . living_portrait($s['f'][$o]['face'], 32) . MCC_POWERS[$o]['name'] . '</a><span>' . (living_ally($s, $f) === $o ? 'Partners' : ($mood <= -50 ? 'Bad blood' : ($mood <= -20 ? 'Cold' : ($mood >= 28 ? 'Friendly' : 'Civil')))) . ' <b>' . living_signed($mood) . '</b></span></li>';
    }
    echo "</ul><p class='quiet'>Please somebody they have bad blood with (&minus;50 or worse), and half of it is held against you here.</p></section></div><h4>What they have done</h4>" . living_log_html(living_log(['power' => $f], 8)) . '</div>';
    $h->endpage();
    exit;
}

// ------------------------------------------------------------------------------------------ prices
if ($view === 'prices') {
    $city = in_int('c', $here, $_GET);
    $city = isset($s['c'][$city]) ? $city : $here;
    $open = in_choice('g', array_keys(MCC_MARKET_GOODS), '', $_GET);
    $now = happening_now()['key'] ?? null;
    $push = market_pushes();
    $index = [];
    foreach (array_keys($s['c']) as $c) {
        foreach (array_keys(MCC_MARKET_GOODS) as $g) {
            $index[$c][$g] = !living_on() ? [] : market_parts_of($s, $g, $c, $day, $push[$c][$g] ?? 0.0, $now);
        }
    }
    $name = e(city_name($city));
    $mine = market_standing($userid, $city);
    $holder = $s['c'][$city]['h'] ?? null;
    echo "<h3>Prices in {$name}</h3>{$bar}<p class='lede'>" . MCC_MARKET_WEATHER[market_weather($city, $day)][0] . ' today. Shops pass on half of what you see here' . ($holder !== null && abs($mine) >= 0.005 ? ', and ' . MCC_POWERS[$holder]['name'] . ' ' . ($mine < 0 ? 'takes ' : 'puts ') . round(abs($mine) * 100) . '% ' . ($mine < 0 ? 'off' : 'on') . ' for you' : '') . ".</p><div class='lv-prices'>";
    uksort($index[$city], fn (string $a, string $b): int => abs(market_sum($index[$city][$b]) - 1) <=> abs(market_sum($index[$city][$a]) - 1));
    foreach ($index[$city] as $g => $parts) {
        $x = market_sum($parts);
        $pc = (int)round(($x - 1) * 100);
        echo "<details" . ($open === $g ? " open id='why'" : " id='g-{$g}'") . "><summary>" . ui_icon(MCC_MARKET_GOODS[$g]['icon'], 20) . '<span><b>' . MCC_MARKET_GOODS[$g]['name'] . '</b><small>' . MCC_MARKET_GOODS[$g]['moves'] . "</small></span><i class='lv-swing' aria-hidden='true'><i class='" . ($pc < 0 ? 'down' : 'up') . "' style='--w:" . min(50, abs($pc) / 60 * 50) . "%'></i></i><em class='" . ($pc < 0 ? 'down' : ($pc > 0 ? 'up' : '')) . "'>" . ($pc === 0 ? 'As usual' : abs($pc) . '% ' . ($pc > 0 ? 'dearer' : 'cheaper')) . '</em></summary>';
        if ($parts) {
            echo "<table class='lv-why'><tr><th scope='row'>The usual price</th><td>100%</td></tr>";
            foreach ($parts as [$a, $why]) {
                echo "<tr><th scope='row'>" . e($why) . "</th><td class='" . ($a > 0 ? 'up' : 'down') . "'>" . living_signed($a * 100, abs($a * 100) < 9.95 ? 1 : 0) . '%</td></tr>';
            }
            echo "<tr class='sum'><th scope='row'>Now</th><td>" . round($x * 100) . '%</td></tr></table>';
        } else {
            echo '<p class="quiet">Nothing is moving it.</p>';
        }
        echo '</details>';
    }
    echo '</div>';
    if ($stage >= 3 && count($s['c']) > 1) {
        echo "<h4>And everywhere else</h4><div class='lv-wide'><table class='lv-map'><tr><td></td>";
        foreach (array_keys($index) as $c) {
            echo "<th scope='col'" . ($c === $here ? " class='here'" : '') . "><a href='dossier.php?v=prices&amp;c={$c}'>" . e(city_name($c)) . '</a></th>';
        }
        echo '</tr>';
        foreach (MCC_MARKET_GOODS as $g => $def) {
            echo "<tr><th scope='row'>{$def['name']}</th>";
            foreach ($index as $c => $goods) {
                $pc = (int)round((market_sum($goods[$g]) - 1) * 100);
                echo "<td class='" . ($pc >= 5 ? 'up' : ($pc <= -5 ? 'down' : '')) . "'><a href='dossier.php?v=prices&amp;c={$c}&amp;g={$g}#why' aria-label='{$def['name']} in " . e(city_name($c)) . "'>" . living_signed($pc) . '</a></td>';
            }
            echo '</tr>';
        }
        echo '</table></div><p class="quiet">Percent over or under the usual price. Tap one for the reasons.</p>';
    } elseif ($stage < 3) {
        echo "<p class='quiet'>Word of what things cost in other cities will reach you once you have been about a bit more.</p>";
    }
    echo '</div>';
    $h->endpage();
    exit;
}

// ------------------------------------------------------------------------------------------ people
if ($view === 'people') {
    echo "<h3>People you met</h3>{$bar}";
    $c = $held ? null : folk_waiting($userid);
    echo $c !== null ? living_caller($c, $ir, $me) : '';
    $past = folk_past($userid);
    if (!$past) {
        echo "<p class='lede'>People you rob, beat, spare or help do not always leave it there. When one of them comes back, they will be at the top of this page, and on it for good afterwards.</p>";
    } else {
        echo "<ol class='lv-past'>";
        foreach ($past as $o) {
            $scene = folk_scenes()[$o['scene']] ?? null;
            $choice = $scene[4][(int)$o['choice']] ?? null;
            if ($choice !== null) {
                echo '<li>' . guest_face($o, 56) . '<div><b>' . e($o['person']) . '</b> <small>' . (str_starts_with((string)$o['who'], 'res:') ? 'Resident. ' : '') . e($scene[2]) . ', ' . date('j M', (int)$o['done_at']) . '</small><p>' . folk_say($choice[0], $o) . '. <span class="quiet">' . folk_say(((int)$o['worked'] === 1 ? $choice[2] : $choice[4]) ?: 'Nothing came of it.', $o) . '</span></p></div></li>';
            }
        }
        echo '</ol>';
    }
    echo '</div>';
    $h->endpage();
    exit;
}

// ------------------------------------------------------------------------------------------ history
if ($view === 'history') {
    echo "<h3>What the city remembers</h3>{$bar}<p class='lede'>Every month something comes to a head. How it ends is up to the powers and everybody who leaned on it, and it leaves something behind.</p>";
    if ($s['laws'] || $s['marks'] || $s['base']) {
        echo "<h4>Still with us</h4><ul class='lv-left'>";
        foreach (array_reverse($s['laws']) as $l) {
            echo '<li>' . ui_icon('hall', 22) . '<div><b>' . e($l['name']) . '</b><span>' . e($l['text']) . '. Law since ' . living_date($l['since'], 'j F Y') . '.</span></div></li>';
        }
        foreach ($s['marks'] as $c => $m) {
            echo '<li>' . ui_icon('map', 22) . '<div><b>' . e($m['text']) . '</b><span>On the skyline of ' . e(city_name((int)$c)) . ' since ' . living_date($m['since'], 'F Y') . '.</span></div></li>';
        }
        foreach ($s['base'] as $k => $b) {
            [$c, $g] = explode('|', (string)$k);
            if (abs($b['a']) >= 0.005) {
                echo '<li>' . ui_icon(MCC_MARKET_GOODS[$g]['icon'], 22) . '<div><b>' . MCC_MARKET_GOODS[$g]['name'] . ' in ' . e(city_name((int)$c)) . ', ' . abs((int)round($b['a'] * 100)) . '% ' . ($b['a'] > 0 ? 'dearer' : 'cheaper') . '</b><span>Since ' . e($b['why']) . '.</span></div></li>';
            }
        }
        echo '</ul>';
    }
    $months = $db->all('SELECT * FROM `v4_living_history` ORDER BY `month` DESC LIMIT 24');
    foreach ($months as $m) {
        $def = living_arcs()[$m['arc']] ?? null;
        if ($def === null) {
            continue;
        }
        $end = $def['ends'][$m['ending']];
        $names = living_unpack((string)$m['names']) ?? [];
        $text = strtr($end['text'], ['{city}' => html_entity_decode(city_name((int)$m['city']), ENT_QUOTES, 'ISO-8859-1'), '{a}' => MCC_POWERS[$m['a']]['name'], '{b}' => MCC_POWERS[$m['b']]['name'], '{leada}' => 'their leader', '{leadb}' => 'their leader']);
        echo "<article class='lv-month'><small>" . gmdate('F Y', (int)strtotime($m['month'] . '-01 00:00:00 UTC')) . '</small><h4>' . e($def['title']) . ': ' . e($end['name']) . '</h4><p>' . e($text) . '</p>';
        foreach (['a', 'b'] as $side) {
            if (!empty($names[$side])) {
                echo '<p class="who">For ' . MCC_POWERS[$m[$side]]['name'] . ': ' . implode(', ', array_map(fn (array $u): string => "<a href='viewuser.php?u=" . (int)$u['id'] . "'>" . e($u['name']) . '</a>', $names[$side])) . '.</p>';
            }
        }
        echo '<p class="quiet">' . MCC_POWERS[$m['a']]['name'] . " {$m['share']}%, " . MCC_POWERS[$m['b']]['name'] . ' ' . (100 - (int)$m['share']) . '%. ' . ((int)$m['people'] === 0 ? 'Nobody lifted a finger.' : number_format((int)$m['people']) . ((int)$m['people'] === 1 ? ' person' : ' people') . ' had a hand in it.') . '</p></article>';
    }
    if (!$months) {
        echo "<p>Nothing has ended yet. The first will be <a href='dossier.php'>" . e(living_arcs()[$s['arc']['key']]['title']) . '</a>, on the first of the month.</p>';
    }
    echo '<h4>Cities that changed hands, chairs that changed people</h4>' . living_log_html(array_values(array_filter(living_log(['big' => 1], 20), fn (array $l): bool => in_array($l['kind'], ['turn', 'face', 'law'], true)))) . '</div>';
    $h->endpage();
    exit;
}

// ------------------------------------------------------------------------------------------ tonight
$holder = $s['c'][$here]['h'] ?? 'law';
$hv = $me['s'][$holder] / 100;
$lead = $s['f'][$holder];
echo "<h3>Who runs this town</h3>{$bar}";
$c = $held ? null : folk_waiting($userid);
echo $c !== null ? living_caller($c, $ir, $me) : '';

// where you are standing
$grip = $s['c'][$here]['g'] ?? 50;
$gives = living_gives($s, $me, $here);
echo "<section class='lv-here'><a href='dossier.php?f={$holder}'>" . living_portrait($lead['face'], 104) . "</a><div><h4><a href='dossier.php?f={$holder}'>" . MCC_POWERS[$holder]['name'] . '</a> holds ' . e(city_name($here)) . ($grip >= 60 ? ', firmly' : ($grip >= 35 ? '' : ', only just')) . '</h4><p>' . ucfirst(MCC_POWERS[$holder]['what']) . ', under ' . e($lead['who']) . ". What they think of you counts double here.</p><div class='lv-line'>" . living_scale($hv) . '</div>';
if ($gives) {
    echo "<details class='lv-gives' id='gives'><summary>What the powers do for you here</summary><ul>";
    foreach ($gives as $kind => $rows) {
        foreach ($rows as [$by, $why]) {
            echo '<li><b>' . living_effect($kind, (int)$by) . '</b> <span>' . e($why) . '</span></li>';
        }
    }
    echo '</ul></details>';
} else {
    echo "<p class='quiet'>Nobody has made their mind up about you. Crimes, fights, work, trade: all of it gets talked about, and nobody here can be pleased without annoying somebody else.</p>";
}
echo '</div></section>';

if ($stage >= 2) {
    echo "<div class='lv-two wide'>" . living_web($s, $me);
    $tomorrow = living_turn($day + 1);
    echo "<section class='lv-news'><h4>What moved</h4>" . living_log_html(living_log([], 4)) . "<p class='lv-next'><b>Tomorrow:</b> " . ($tomorrow === null ? 'Sunday. Nobody moves, but a city can turn on anyone who holds too many.' : MCC_POWERS[$tomorrow]['name'] . '. ' . (living_hears($me, $tomorrow) ? living_plan_words($s, $tomorrow, living_plan($s, $tomorrow)) : "<a href='dossier.php?f={$tomorrow}'>Work out what they will do</a>")) . '</p></section></div>';
    echo living_story($s, $me, $ir);
} else {
    echo '<h4>What moved</h4>' . living_log_html(living_log([], 2));
}

// the three prices furthest from usual
$parts = [];
foreach (array_keys(MCC_MARKET_GOODS) as $g) {
    $parts[$g] = market_parts($g, $here);
}
uasort($parts, fn (array $a, array $b): int => abs(market_sum($b) - 1) <=> abs(market_sum($a) - 1));
echo "<section class='lv-dear'><h4>What it does to prices here</h4><ul>";
foreach (array_slice($parts, 0, 3, true) as $g => $why) {
    $pc = (int)round((market_sum($why) - 1) * 100);
    if ($pc !== 0) {
        echo "<li><a href='dossier.php?v=prices&amp;g={$g}#why'>" . ui_icon(MCC_MARKET_GOODS[$g]['icon'], 20) . '<b>' . MCC_MARKET_GOODS[$g]['name'] . "</b><em class='" . ($pc > 0 ? 'up' : 'down') . "'>" . abs($pc) . '% ' . ($pc > 0 ? 'dearer' : 'cheaper') . '</em><small>' . e($why[0][1]) . '</small></a></li>';
    }
}
echo "</ul><p><a href='dossier.php?v=prices'>Every price, and why</a></p></section>";

if ($me['recent']) {
    echo "<section class='lv-recent'><h4>What has been said about you</h4><ul>";
    foreach (array_slice(array_reverse($me['recent']), 0, 5) as [$at, $why, $moved]) {
        echo '<li><span>' . e($why) . ' <small>' . notify_ago((int)$at) . '</small></span>' . living_moved_html($moved) . '</li>';
    }
    echo '</ul></section>';
}
if ($stage < 3) {
    [$a, $b] = [MCC_LIVING_SEEN[$stage - 1], MCC_LIVING_SEEN_LEVEL[$stage - 1]];
    echo "<p class='lv-opens'>" . ui_icon('lock', 18) . '<span>' . ($stage === 1 ? 'Five more like them share the other cities between them. You will see all six, what is between them and what they are fighting over' : 'You will hear prices from every other city') . " at level {$b}, or once the city has noticed you {$a} times. So far: {$me['deeds']}.</span></p>";
}
echo '</div>';
$h->endpage();
