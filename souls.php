<?php
declare(strict_types=1);
/**
 * LMCodes: the people you know. Who is about in the city now, and one of them across a table. The work is in engine/mods/Souls.php and its neighbours.
 */
$macropage = 'souls.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$city = (int)$ir['location'];
$all = souls_people();
$who = in_choice('who', array_keys($all), '', isset($_POST['who']) ? $_POST : null);
$said = '';
if (isset($_POST['do'])) {
    if (!verify_csrf_code('souls', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($who === '') {
        $said = play_outcome('info', 'Not now', 'Nobody here goes by that name.');
    } else {
        $short = souls_e($all[$who]['short']);
        $why = null;
        switch (in_str('do', 12, '', $_POST)) {
            case 'talk':
                $why = souls_talk($id, $who);
                break;
            case 'say':
                $r = souls_answer($id, $who, in_int('seq', 0, $_POST), in_int('way', -1, $_POST));
                $why = $r['why'];
                if ($why === null) {
                    $said = play_outcome($r['g'] > 0 || $r['w'] < 0 ? 'lose' : 'win', souls_e($r['title']), '<em>' . souls_e($r['label']) . '</em> ' . souls_e($r['text']) . ($r['secret'] ? " <b>You know something about {$short} now that you did not.</b>" : ''), $r['cost'] > 0 ? ['money' => -$r['cost']] : []);
                }
                break;
            case 'gift':
                $r = souls_gift($id, $who, in_int('item', 0, $_POST));
                $why = $r['why'];
                if ($why === null) {
                    $said = play_outcome($r['took'] === 'hate' ? 'lose' : ($r['took'] === 'love' ? 'jackpot' : 'win'), souls_e($r['item']), souls_e($r['text']));
                }
                break;
            case 'tell':
                $r = souls_tell($id, $who, in_str('about', 10, '', $_POST), in_str('what', 6, '', $_POST));
                $why = $r['why'];
                $said = $why === null ? play_outcome('info', 'Between the two of you', souls_e($r['text'])) : '';
                break;
            case 'door':
                $r = souls_door($id, $who);
                $why = $r['why'];
                if ($why === null) {
                    $said = play_outcome('win', souls_e(souls_door_of($all[$who])['name']), souls_e($r['text']), ($r['cost'] > 0 ? ['money' => -$r['cost']] : []) + ($r['item'] !== '' ? ['item' => $r['item']] : []));
                }
                break;
            case 'take':
                $why = souls_take($id, $who);
                $said = $why === null ? play_outcome('info', 'You said you would', "{$short} looks as if a weight had come off a shelf.") : '';
                break;
            case 'done':
                $r = souls_done($id, $who, in_int('ask', 0, $_POST));
                $why = $r['why'];
                if ($why === null) {
                    $said = play_outcome('win', 'Done, as you said', souls_e($r['text']) . ($r['money'] === 0 ? ' There is no money in it today. There is a cup of tea.' : ''), ['money' => $r['money']]);
                }
                break;
            default:
                $why = 'You think better of it.';
        }
        if ($why !== null) {
            $said = play_outcome('info', 'Not now', souls_e($why));
        }
        player_refresh();
    }
} else {
    souls_settle($id);
}
$all = souls_people();
$known = souls_known($id);
$me = souls_me($id);
$asks = souls_asks($id);
$token = request_csrf_code('souls');
$inside = (int)$ir['jail'] > 0 ? 'bars' : ((int)$ir['hospital'] > 0 ? 'cross' : '');
$post = fn (string $inner, string $on, array $more, string $class = ''): string => play_form('souls.php', 'souls', $inner, ['who' => $on] + $more, $class, $token);
$face = fn (array $p, int $size): string => souls_face($p['id'], $size, $p['state'] === 'hurt' ? 'hurt' : ((($known[$p['id']]['grudge'] ?? 0) >= MCC_SOULS_COLD) ? 'sore' : souls_mood($p)));
$left = max(0, MCC_SOULS_TALKS - $me['talks']);

/** "until 5 in the afternoon" */
function souls_until(int $h): string
{
    return $h < 0 ? '' : ' until ' . ($h === 0 ? 'midnight' : ($h === 12 ? 'noon' : ($h < 12 ? "{$h} in the morning" : ($h - 12) . ($h < 18 ? ' in the afternoon' : ' at night'))));
}

function souls_ask_row(array $a, string $button = ''): string
{
    $from = souls_people()[$a['who']];
    $to = $a['kind'] === 'carry' ? souls_people()[$a['want']] : $from;
    $what = match ($a['kind']) {
        'bring' => 'Bring ' . $from['short'] . ' the ' . (string)$GLOBALS['db']->value('SELECT `itmname` FROM `items` WHERE `itmid` = ?', [(int)$a['want']], 'thing'),
        'carry' => "Carry something from {$from['short']} to {$to['name']}, in " . city_name($to['city']),
        'crimes' => "{$a['target']} crimes, for {$from['short']}", 'gym' => "{$a['target']} rounds at the gym, for {$from['short']}", 'encounters' => "{$a['target']} encounters on the streets, for {$from['short']}",
        'chases' => "Lose the law in a chase, for {$from['short']}", default => "Win a fight, for {$from['short']}",
    };
    $days = max(1, (int)ceil(($a['until'] - time()) / 86400));
    return '<li><div><b>' . souls_e($what) . '</b><small>' . ($a['target'] > 1 ? "{$a['progress']} of {$a['target']}. " : '') . money_formatter($a['pay']) . ', and thanks. ' . ($days === 1 ? 'Last day' : "{$days} days left") . '.</small></div>' . ($button !== '' ? $button : "<a class='go-to' href='souls.php?who={$to['id']}'>" . ($a['ready'] ? 'Tell ' . souls_e($from['short']) : 'See ' . souls_e($to['short'])) . '</a>') . '</li>';
}

// ---- one of them

if ($who !== '') {
    $p = $all[$who];
    $k = $known[$who] ?? null;
    $met = $k !== null && $k['seen'] > 0;
    $where = souls_where($p);
    $here = $p['city'] === $city;
    $about = $here && $where['at'] !== '-';
    $story = $k === null && echoes_known($id, $who);                        // somebody out of the story, not sat down with yet
    if ($k === null && !$about && !$story) {
        page_stop('Nobody you know', 'You have not met anybody who answers to that. People turn up where they turn up.', 'user', 'souls.php', 'See who is about');
    }
    $open = $inside === '' && $about ? souls_open($id, $who) : null;
    $name = $k !== null || $story ? souls_e($p['name']) : 'Somebody';
    $district = MCC_STREETS_DISTRICTS[$where['at']][0] ?? '';
    echo "<p class='back-to'><a href='souls.php'>Everybody</a></p><div class='soul'><aside class='soul-who'>" . $face($p, 300) . "<h3>{$name}</h3>";
    if ($k === null) {
        echo '<p>' . souls_e($story ? $p['trade'] . '. ' . $p['is'] : $p['stranger'] . '.') . '</p>';
    } else {
        echo '<p class="trade">' . souls_e($p['trade']) . '. ' . souls_e($p['is']) . '</p>';
        $mood = $p['state'] === 'hurt' ? 'In the infirmary' : MCC_SOULS_MOODS[souls_mood($p)];
        echo "<dl class='stands'><div><dt>" . souls_e(souls_terms($k)) . "</dt><dd><span class='meter-line' role='img' aria-label='Warmth {$k['warm']} of 100'><i style='--v:" . max(0, $k['warm']) . "%'></i></span>Warmth {$k['warm']}</dd></div><div><dt>" . ($k['trust'] >= 60 ? 'Would lie for you' : ($k['trust'] >= 20 ? 'Tells you things' : 'Counts the spoons')) . "</dt><dd><span class='meter-line' role='img' aria-label='Trust {$k['trust']} of 100'><i style='--v:{$k['trust']}%'></i></span>Trust {$k['trust']}</dd></div>"
            . ($k['grudge'] > 0 ? "<div class='cross'><dt>" . ($k['grudge'] >= MCC_SOULS_COLD ? 'Has not forgiven you' : 'Still a bit cross') . "</dt><dd>Grudge {$k['grudge']}. It wears off by " . MCC_SOULS_GRUDGE_FADE . ' a day, and faster with a present.</dd></div>' : '') . '</dl>';
        echo '<p class="mood">' . $mood . '.' . ($p['spouse'] !== '' ? ' Married to ' . souls_e($all[$p['spouse']]['short']) . '.' : '') . '</p>';
    }
    echo "</aside><div class='soul-talk'>";
    echo "<p class='at'><b>" . souls_e($where['place']) . '</b>' . ($district !== '' && strcasecmp($district, $where['place']) !== 0 ? ', ' . souls_e($district) : '') . ($here ? '' : ', ' . souls_e(city_name($p['city']))) . '. ' . souls_e(ucfirst($where['doing'])) . ($k !== null ? souls_until($where['to']) : '') . '.</p>';
    echo $said;
    if ($open !== null) {
        echo "<section class='scene-now'>" . ($open['hello'] !== '' ? "<p class='hello'>" . souls_e($open['hello']) . '</p>' : '') . "<h4 tabindex='-1' data-now>" . souls_e($open['title']) . '</h4>';
        foreach (explode("\n", $open['text']) as $para) {
            echo '<p>' . souls_e($para) . '</p>';
        }
        $ways = '';
        foreach ($open['ways'] as $i => [$label, $line]) {
            $cost = souls_price(souls_effects($line)['cost'], (int)$ir['level']);
            $ways .= "<button name='way' value='{$i}'><span>" . souls_e($label) . '</span>' . ($cost > 0 ? '<small>' . money_formatter($cost) . '</small>' : '') . '</button>';
        }
        echo $post($ways, $who, ['do' => 'say', 'seq' => $open['seq']], 'answers') . '</section>';
    } elseif ($inside !== '') {
        echo "<p class='still'>" . ($inside === 'bars' ? 'You are in a cell. You can ring a friend from here, and that is all.' : 'You are in a hospital bed. You can ring a friend from here, and that is all.') . '</p>';
    } elseif (!$about) {
        echo "<p class='still'>" . ($here ? souls_e($p['short']) . ' is not to be disturbed. Try again later.' : 'That is in ' . souls_e(city_name($p['city'])) . ". <a href='monorail.php'>The station</a> is where it always was.") . '</p>';
    } elseif ($k !== null && $k['talk_day'] === date('Y-m-d')) {
        echo $said === '' ? "<p class='still'>You have talked today. " . souls_e($p['short']) . ' has gone back to what ' . ($p['they'] === 'she' ? 'she' : 'he') . ' was doing.</p>' : '';
    } elseif ($left === 0) {
        echo "<p class='still'>You have talked to three people today, and listened to one. That will do until tomorrow.</p>";
    } else {
        echo $post("<button class='gold'>" . ($k === null && !$story ? 'Say something' : ($p['state'] === 'hurt' ? 'Sit by the bed' : 'Sit down')) . '</button>', $who, ['do' => 'talk'], 'sit') . "<p class='still'>" . ($left === MCC_SOULS_TALKS ? 'You have three conversations in you today, one to a person.' : ($left === 1 ? 'One conversation left in you today.' : 'Two conversations left in you today.')) . '</p>';
    }

    $rows = '';
    foreach ($asks as $a) {
        if (($a['kind'] === 'carry' ? $a['want'] : $a['who']) === $who && ($a['ready'] || $a['kind'] === 'carry') && $about && $inside === '') {
            $rows .= souls_ask_row($a, $post("<button class='gold small'>" . ($a['kind'] === 'bring' ? 'Hand it over' : ($a['kind'] === 'carry' ? 'Give it to ' . ($p['they'] === 'she' ? 'her' : 'him') : 'Say that it is done')) . '</button>', $who, ['do' => 'done', 'ask' => $a['id']]));
        } elseif ($a['who'] === $who) {
            $rows .= souls_ask_row($a, "<span class='go-to'>In hand</span>");
        }
    }
    $want = $met && $about && $inside === '' && !souls_promised($id, $who) ? souls_wants($p, $k, (int)$ir['level']) : null;
    if ($rows !== '' || $want !== null) {
        echo "<section class='part'><h4>" . ($want !== null ? 'There is something ' . ($p['they'] === 'she' ? 'she' : 'he') . ' wants' : 'What you said you would do') . '</h4>' . ($rows !== '' ? "<ul class='promises'>{$rows}</ul>" : '');
        if ($want !== null) {
            echo '<p>' . souls_e($want['words']) . "</p><div class='offer'><p>" . souls_e($want['short']) . '. ' . money_formatter($want['pay']) . ', within ' . MCC_SOULS_ASK_DAYS . ' days.</p>' . $post('<button>Say you will</button>', $who, ['do' => 'take']) . '</div>';
        }
        echo '</section>';
    }

    if ($met) {
        $d = souls_door_of($p);
        $shut = souls_door_shut($p, $k, $me);
        $boon = (int)(heat_facts($id)['boons']["s_{$d['key']}"] ?? 0);
        $under = $d['key'] === 'counter' && souls_friend($id, $who) ? souls_under($p, (int)$ir['level']) : null;
        echo "<section class='part'><h4>" . souls_e($d['name']) . '</h4><p>' . souls_e($d['does']) . ($under !== null ? ' Today it is the ' . souls_e($under['name']) . ', for ' . money_formatter($under['price']) . '. The shops want ' . money_formatter($under['was']) . '.' : '') . '</p>'
            . ($boon > time() ? "<p class='works'>Working until " . date(date('Y-m-d', $boon) === date('Y-m-d') ? 'H:i' : 'l, H:i', $boon) . '.</p>' : '')
            . ($shut === null ? $post('<button>Ask for it<small>uses ' . MCC_SOULS_DOOR_TRUST . ' trust</small></button>', $who, ['do' => 'door']) : "<p class='still'>" . souls_e($shut) . '</p>') . '</section>';
        if ($about && $inside === '') {
            echo "<section class='part'><h4>Give " . ($p['they'] === 'she' ? 'her' : 'him') . ' something</h4>';
            $things = $k['gift_day'] === date('Y-m-d') ? [] : souls_presents($id);
            if ($k['gift_day'] === date('Y-m-d')) {
                echo "<p class='still'>One present a day. Any more, and people talk.</p>";
            } elseif (!$things) {
                echo "<p class='still'>You have nothing on you. <a href='shops.php'>The shops</a> have.</p>";
            } else {
                $options = '';
                foreach ($things as $i) {
                    $options .= "<option value='" . (int)$i['itmid'] . "'>" . souls_e($i['itmname']) . ($i['n'] > 1 ? ' (' . (int)$i['n'] . ')' : '') . '</option>';
                }
                echo $post("<label for='gift-item'>From your pockets</label><div class='row'><select id='gift-item' name='item'>{$options}</select><button>Give it</button></div>", $who, ['do' => 'gift']);
                $hint = $k['trust'] >= 12 ? $p['loves'][crc32($id . $who) % count($p['loves'])] : '';
                echo $hint !== '' ? "<p class='still'>" . ($p['they'] === 'she' ? 'She' : 'He') . ' once stopped at a window with one of these in it: ' . souls_e($hint) . '.</p>' : '';
            }
            echo '</section>';
            $others = array_filter($known, fn (array $o): bool => $o['seen'] > 0 && $o['who'] !== $who);
            if ($others && $k['tell_day'] !== date('Y-m-d') && $k['grudge'] < MCC_SOULS_COLD) {
                $options = '';
                foreach ($others as $o) {
                    $options .= "<option value='{$o['who']}'>" . souls_e($all[$o['who']]['short']) . '</option>';
                }
                $secret = array_filter($others, fn (array $o): bool => (bool)$o['secret']);
                echo "<section class='part'><h4>Talk about somebody else</h4>" . $post("<label for='tell-who'>Who</label><div class='row'><select id='tell-who' name='about'>{$options}</select><button name='what' value='well'>Speak well of them</button><button name='what' value='ill'>Speak ill</button>" . ($secret ? "<button name='what' value='secret'>Give away what you know</button>" : '') . '</div>', $who, ['do' => 'tell'])
                    . "<p class='still'>It may get back to them. It takes a day or three.</p></section>";
            }
        }
        // what there is to know about them, as far as they have let the player in
        echo "<section class='part known'><h4>What you know</h4><ul>";
        if ($k['trust'] >= 6) {
            $lines = [];
            foreach ($p['day'] as $d) {                                     // the last line for a place is the plainest, so it stands for the others
                if ($d['at'] !== '-') {
                    unset($lines[$d['place']]);
                    $lines[$d['place']] = $d;
                }
            }
            foreach (array_slice($lines, 0, $k['trust'] >= 18 ? 9 : 2) as $d) {
                [$from, $to] = $d['hours'];
                $when = ($from === 0 && $to === 24 ? ($d['wx'] === '*' ? 'Otherwise' : 'Any time') : sprintf('%02d to %02d', $from, $to)) . (['1-5' => ', weekdays', '1-6' => ', but Sunday', '67' => ', weekends', '6' => ', Saturdays', '7' => ', Sundays', '1' => ', Mondays', '5' => ', Fridays'][$d['days']] ?? '') . ($d['wx'] === '*' ? '' : ['rain' => ', in the rain', 'fog' => ', in fog', 'cold' => ', in the cold', 'clear' => ', on a clear day'][$d['wx']]);
                echo '<li><b>' . souls_e($when) . '</b> ' . souls_e($d['place']) . '</li>';
            }
        }
        if ($k['trust'] >= 12) {
            $ties = souls_ties($who);
            $like = array_slice(array_keys(array_filter($ties, fn (int $v): bool => $v >= 15)), 0, 4);
            $not = array_slice(array_keys(array_filter($ties, fn (int $v): bool => $v <= -10)), 0, 4);
            $names = fn (array $ids): string => souls_e(implode(', ', array_map(fn (string $o): string => $all[$o]['short'] ?? $o, $ids)));
            echo ($like ? '<li><b>Thinks well of</b> ' . $names($like) . '</li>' : '') . ($not ? '<li><b>Would cross the road from</b> ' . $names($not) . '</li>' : '');
        }
        if ($k['trust'] >= 8) {
            $yes = array_map(fn (string $d): string => MCC_SOULS_DEEDS[$d][1], array_keys(array_filter($p['taste'], fn (int $v): bool => $v >= 2)));
            $no = array_map(fn (string $d): string => MCC_SOULS_DEEDS[$d][1], array_keys(array_filter($p['taste'], fn (int $v): bool => $v < 0)));
            echo ($yes ? '<li><b>Likes to hear of</b> ' . souls_e(implode(', ', $yes)) . '</li>' : '') . ($no ? '<li><b>Does not hold with</b> ' . souls_e(implode(', ', $no)) . '</li>' : '');
        }
        if ($k['secret']) {
            echo '<li><b>And this</b> ' . souls_e($p['secret']) . '. Nobody has told anybody.</li>';
        }
        echo ($k['trust'] < 6 ? '<li>Not much, so far.</li>' : '') . '</ul></section>';
        if ($k['mem']) {
            $she = $p['they'] === 'she';
            echo "<section class='part known'><h4>What " . ($she ? 'she' : 'he') . ' remembers</h4><ul>';
            foreach (array_reverse($k['mem']) as [$kind, $at, $words]) {
                $words = souls_e(souls_text($words, $p));
                $line = match ($kind) {
                    'said' => "You said, &ldquo;{$words}&rdquo;", 'cross' => "You said, &ldquo;{$words}&rdquo;. That one stayed", 'gift' => "You gave " . ($she ? 'her' : 'him') . " a present: {$words}", 'favour' => "A favour. {$words}", 'visit' => 'You came to the infirmary',
                    'door' => "You asked for something: {$words}", 'heard' => ['well' => 'Something kind that you said got back', 'ill' => 'Something that you said got back', 'secret' => 'You were told something, and you told it'][$words] ?? 'Something got back', default => $words,
                };
                echo "<li><b>" . date('j M', $at) . "</b> {$line}" . (preg_match('/([.?!]|&rdquo;)$/', $line) ? '' : '.') . '</li>';
            }
            echo '</ul></section>';
        }
        $news = souls_latest(3, [$who]);
        if ($news) {
            echo "<section class='part known'><h4>What people say</h4><ul>";
            foreach ($news as $n) {
                echo '<li><b>' . date('j M', (int)$n['at']) . '</b> ' . souls_e($n['text']) . '</li>';
            }
            echo '</ul></section>';
        }
    }
    echo '</div></div>';
    $h->endpage();
    exit;
}

// ---- everybody

echo '<h3>People You Know</h3>' . $said . "<div class='souls'>";
$here = array_filter($all, fn (array $p): bool => $p['city'] === $city);
$sky = souls_sky($city);
$out = array_filter($here, fn (array $p): bool => souls_where($p)['at'] !== '-');
$sleeping = array_filter(array_diff_key($here, $out), fn (array $p): bool => isset($known[$p['id']]));
echo "<section class='about'><h4>" . ($out ? 'About now in ' . souls_e(city_name($city)) : 'Nobody about in ' . souls_e(city_name($city))) . "</h4><p class='still'>" . ['clear' => 'Dry', 'rain' => 'Raining', 'fog' => 'Fog', 'cold' => 'Bitterly cold'][$sky] . ', ' . date('H:i') . '. ' . ($out ? ($left === 0 ? 'You have no talk left in you today.' : ['', 'One conversation', 'Two conversations', 'Three conversations'][min(3, $left)] . ' left in you today.') : 'It is late, or it is early. They keep hours.') . '</p>';
echo $inside !== '' ? "<p class='still'>You are not going anywhere just now, but a friend can be rung from here.</p>" : '';
echo '<ul class="tables">';
uasort($out, fn (array $a, array $b): int => ($known[$b['id']]['warm'] ?? -200) <=> ($known[$a['id']]['warm'] ?? -200));
foreach ($out as $p) {
    $w = souls_where($p);
    $k = $known[$p['id']] ?? null;
    $done = $k !== null && $k['talk_day'] === date('Y-m-d');
    echo "<li><a href='souls.php?who={$p['id']}'>" . $face($p, 116) . '<span><b>' . ($k !== null || echoes_known($id, $p['id']) ? souls_e($p['name']) : souls_e($p['stranger'])) . '</b><span>' . souls_e($w['place']) . (strcasecmp($w['place'], MCC_STREETS_DISTRICTS[$w['at']][0] ?? '') === 0 ? '' : ', ' . souls_e(strtolower(MCC_STREETS_DISTRICTS[$w['at']][0] ?? ''))) . ($k !== null ? '. ' . souls_e(ucfirst($w['doing'])) : '') . '.</span><small>' . ($k === null && echoes_known($id, $p['id']) ? 'You have not sat down together' : souls_e(souls_terms($k))) . ($done ? '. You have talked today' : '') . '</small></span></a></li>';
}
foreach ($sleeping as $p) {
    echo "<li class='off'><a href='souls.php?who={$p['id']}'>" . $face($p, 56) . '<span><b>' . souls_e($p['name']) . '</b><small>' . souls_e(souls_where($p)['place']) . ', ' . souls_e(souls_where($p)['doing']) . '</small></span></a></li>';
}
echo '</ul></section><div class="aside">';
if ($asks) {
    echo '<section><h4>What you said you would do</h4><ul class="promises">';
    foreach ($asks as $a) {
        echo souls_ask_row($a);
    }
    echo '</ul></section>';
}
$far = array_filter($known, fn (array $k): bool => isset($all[$k['who']]) && $all[$k['who']]['city'] !== $city);
if ($far) {
    echo '<section><h4>Elsewhere on the line</h4><ul class="far">';
    foreach ($far as $k) {
        $p = $all[$k['who']];
        echo "<li><a href='souls.php?who={$p['id']}'>" . $face($p, 48) . '<span><b>' . souls_e($p['short']) . '</b><small>' . souls_e(city_name($p['city'])) . ($p['state'] === 'hurt' ? ', in the infirmary' : ($p['state'] === 'away' ? ', away from home' : '')) . '. ' . souls_e(souls_terms($k)) . '</small></span></a></li>';
    }
    echo '</ul></section>';
}
$news = souls_latest(8);
echo '<section><h4>What is being said</h4>';
if ($news) {
    echo '<ul class="said">';
    foreach ($news as $n) {
        echo '<li><p>' . souls_e($n['text']) . '</p><small>' . (date('Y-m-d', (int)$n['at']) === date('Y-m-d') ? 'Today' : date('l, j M', (int)$n['at'])) . '</small></li>';
    }
    echo '</ul>';
} else {
    echo "<p class='still'>Nothing yet. It is a quiet week, and people are uneasy about it.</p>";
}
echo '</section>';
$met = count(array_filter($known, fn (array $k): bool => $k['seen'] > 0));
echo "<p class='still'>You have met {$met} of the " . count($all) . ' worth knowing. The rest are in the other cities, minding their own business.</p></div></div>';
$h->endpage();
