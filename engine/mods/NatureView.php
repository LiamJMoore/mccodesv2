<?php
declare(strict_types=1);

/**
 * LMCodes: how somebody's nature looks: nature.php, the card on a profile and the line on a result. The rules are in Nature.php, the
 * shadows in NatureArt.php, the looks in css/nature.css (everywhere) and css/page/nature.css (the page).
 */

/** How sure the city is, from a scale of a hundred each way. */
function nature_sure(float $v): string
{
    $x = abs($v);
    return match (true) { $x < 6 => 'could go either way', $x < MCC_NATURE_FROM => 'a touch', $x < 32 => 'more often than not', $x < 52 => 'plainly', $x < 72 => 'beyond any doubt', default => 'and people have stopped asking' };
}

/** The line on a result, for whoever is like that. The shadow leads to the page. */
function nature_line_html(string $key): string
{
    $line = nature_line($key);
    $pole = explode('.', $key)[0];
    return $line === '' ? '' : "<link href='" . ui_file('css/nature.css') . "' rel='stylesheet' /><p class='mo-line mo-nature'><a href='nature.php' aria-label='What the city makes of you'>" . ($pole === 'habit' ? ui_icon(nature_words('habits')[explode('.', $key)[1]][1], 26) : nature_animal($pole, 38)) . "</a><span>{$line}</span></p>";
}

/** On the wall, in the light: the shadow, and with $id the person who casts it. */
function nature_wall(string $lead, int $id = 0, string $name = '', string $says = ''): string
{
    return "<div class='na-wall'><i class='na-lamp'></i>" . nature_animal($lead, 330, 'big') . ($id > 0 ? "<img class='na-self' src='" . str_replace('k=face', 'k=figure&amp;bare=1', art_face_url($id)) . "' width='200' height='320' alt='" . e($name) . " at full length' />" : '')
        . ($says !== '' ? "<q class='na-say'>{$says}</q>" : '') . '</div>';
}

/** Their motto, on its ribbon. */
function nature_ribbon(string $key): string
{
    $m = nature_words('said')['motto'][$key] ?? null;
    return $m === null ? '' : "<p class='na-motto'><b lang='la'>{$m[1]}</b><span>{$m[2]}</span></p>";
}

const MCC_NATURE_CARD = ['lead', 'beside', 'alias', 'catch', 'win', 'lose', 'walk', 'motto', 'habits', 'met', 'hidden'];

function nature_card_join(string $as, string $users): string
{
    return "LEFT JOIN `v4_nature` AS `{$as}` ON `{$as}`.`userid` = `{$users}`.`userid`";
}

/** What nature_card() needs, for a page that reads the player anyway: columns na_lead and so on, of v4_nature joined with nature_card_join(). */
function nature_card_sql(string $as): string
{
    return implode(', ', array_map(fn (string $c): string => "`{$as}`.`{$c}` AS `na_{$c}`", MCC_NATURE_CARD));
}

/**
 * The card on a profile: what the city takes them for, what they say, how they come in, and their habits. One read, or none for somebody
 * computer-run. $mine: it is their own profile, where there is something to say even while there is nothing to show.
 */
function nature_card(int $userid, bool $mine, array $row): string
{
    $css = "<link href='" . ui_file('css/nature.css') . "' rel='stylesheet' />";
    $r = $row['na_met'] === null ? null : array_combine(MCC_NATURE_CARD, array_map(fn (string $c): mixed => $row["na_{$c}"], MCC_NATURE_CARD));
    if ($r === null || (int)$r['met'] === 0 || (int)$r['hidden'] === 1) {
        if (!$mine) {                                           // what they say in a fight is still heard, so it can still be reported
            return $r !== null && nature_heard($r) ? "{$css}<p class='na-hint'>" . nature_animal('', 34) . "<span>They have things to say in a fight. <a href='nature.php?u={$userid}'>Report what they say</a>.</span></p>" : '';
        }
        return "{$css}<p class='na-hint'>" . nature_animal('', 34) . '<span>' . ($r !== null && (int)$r['hidden'] === 1 ? "What the city makes of you is not on your profile. <a href='nature.php#show'>Hang it up again</a>." : "The city has been watching you, and has come to a view. <a href='nature.php'>Go and hear it</a>.") . '</span></p>';
    }
    $said = nature_words('said');
    $own = nature_own($r);
    $catch = nature_said('catch', $r['catch']);
    $r = nature_open($r);
    $habits = '';
    foreach ($r['habits'] as $k => $since) {
        [$sort, $icon, , , $name, $seen] = nature_words('habits')[$k];
        $habits .= "<li class='{$sort}' title='" . e(strip_tags($seen)) . "'>" . ui_icon($icon, 17) . $name . '</li>';
    }
    $alias = $said['names'][$r['alias']][0] ?? '';
    $walk = $said['walk'][$r['walk']][1] ?? '';
    return "{$css}<section class='na-card' id='nature'>" . nature_wall($r['lead']) . "<div class='na-is'><p class='na-over'>" . ($r['lead'] === '' ? 'So far, they are' : 'The city takes them for ' . explode(' ', nature_a($r['lead'], $r['beside']))[0]) . '</p><h4>' . nature_title($r['lead'], $r['beside'])
        . "</h4>" . ($alias !== '' ? "<p class='na-alias'>Known as <b>{$alias}</b></p>" : '') . ($catch !== '' ? "<p class='na-catch'>&ldquo;{$catch}&rdquo;</p>" : '') . ($walk !== '' ? "<p class='na-walk'>{$walk}</p>" : '')
        . ($habits !== '' ? "<ul class='na-has' aria-label='Habits'>{$habits}</ul>" : '') . nature_ribbon($r['motto'])
        . ($mine ? "<p class='na-more'><a href='nature.php'>What gave it away</a></p>" : ($own ? "<p class='na-more'><a href='nature.php?u={$userid}'>Report what they say</a></p>" : '')) . '</div></section>';
}

/** One of the seven scales, with what lies on each side. $all is nature_all(). */
function nature_scale(string $axis, array $s, array $all): string
{
    $k = nature_words('kinds')['poles'];
    [$a, $b] = MCC_NATURE_AXES[$axis];
    $v = (float)$s['v'][$axis];
    $was = isset($s['was'][2][$axis]) ? (float)$s['was'][2][$axis] : null;
    $for = [[], []];
    foreach (MCC_NATURE_SIGNS as $what => [$weights, , $one, $many]) {
        if (isset($weights[$axis]) && ($all[$what] ?? 0) > 0) {
            $for[$weights[$axis] > 0 ? 0 : 1][$what] = abs($weights[$axis]) * $all[$what];
        }
    }
    $side = function (int $i) use ($for, $all): string {
        arsort($for[$i]);
        $out = '';
        foreach (array_slice(array_keys($for[$i]), 0, 2) as $what) {
            $n = $all[$what];
            $out .= '<li><b>' . number_format($n) . '</b> ' . MCC_NATURE_SIGNS[$what][$n === 1 ? 2 : 3] . '</li>';
        }
        return $out === '' ? '<li>Nothing seen</li>' : $out;
    };
    $at = fn (float $x): string => number_format(50 - $x / 2, 1, '.', '');
    $pole = $v >= 0 ? $a : $b;
    return "<li class='na-scale" . (abs($v) < MCC_NATURE_FROM ? ' faint' : '') . "'><div class='na-end" . ($pole === $a ? ' on' : '') . "'>" . nature_animal($a, 74) . "<b>{$k[$a][1]}</b><ul>" . $side(0) . "</ul></div><div class='na-end r" . ($pole === $b ? ' on' : '') . "'>" . nature_animal($b, 74) . "<b>{$k[$b][1]}</b><ul>" . $side(1)
        . "</ul></div><div class='na-beam'>" . ($was !== null && abs($was - $v) >= 4 ? "<i class='was' style='left:{$at($was)}%'></i>" : '') . "<i class='now' style='left:{$at($v)}%'></i></div><p>" . (abs($v) < 6 ? 'Could go either way' : "{$k[$pole][1]}, " . nature_sure($v)) . '</p></li>';
}

/** The pegs: what hangs there, and what has been taken down. $before: when they last looked. */
function nature_pegs(array $r, int $before): string
{
    $words = nature_words('habits');
    $out = '';
    $have = $r['habits'];
    arsort($have);
    foreach ($have as $k => $since) {
        [$sort, $icon, , , $name, $seen, $got] = $words[$k];
        $new = (int)$since > $before || (int)$since > time() - 86400;
        $out .= "<li class='{$sort}'><i></i><div>" . ui_icon($icon, 26) . "<b>{$name}</b><p>" . ($new ? $got : $seen) . '</p><small>' . ['good' => 'A good habit', 'bad' => 'A bad habit', 'odd' => 'Neither good nor bad'][$sort] . ($new ? ', and new' : ', since ' . date('j F', (int)$since)) . '</small></div></li>';
    }
    foreach (array_intersect_key($r['state']['off'], $words) as $k => $at) {
        $out .= "<li class='gone'><i></i><div>" . ui_icon($words[$k][1], 26) . "<b><s>{$words[$k][4]}</s></b><p>{$words[$k][7]}</p><small>Dropped on " . date('j F', (int)$at) . '</small></div></li>';
    }
    return $out;
}

/** A list to choose from: what is open to everybody, what comes with being who they are, and with $own a line for words of their own. */
function nature_pick(string $what, string $label, string $hint, array $r, bool $own = false): string
{
    $list = nature_words('said')[$what];
    $kept = $own ? ltrim($r[$what], '=') : $r[$what];
    $wrote = $own && $r[$what] !== '' && $r[$what][0] !== '=';
    $sets = ['Yours, from being who you are' => '', 'Anybody\'s' => ''];
    foreach ($list as $k => $x) {
        if (nature_open_to($list, $k, $r, $wrote ? '' : $kept)) {
            $text = $what === 'motto' ? "{$x[1]} ({$x[2]})" : $x[1];
            $sets[$x[0] === '' ? 'Anybody\'s' : 'Yours, from being who you are'] .= "<option value='{$k}'" . (!$wrote && $kept === $k ? ' selected' : '') . '>' . strip_tags($text) . '</option>';
        }
    }
    $out = "<div class='na-pick'><label for='na-{$what}'>{$label}</label><small>{$hint}</small><select id='na-{$what}' name='{$what}'><option value=''>Nothing</option>" . ($own ? "<option value='own'" . ($wrote ? ' selected' : '') . '>In your own words</option>' : '');
    foreach ($sets as $name => $options) {
        $out .= $options === '' ? '' : "<optgroup label=\"{$name}\">{$options}</optgroup>";
    }
    return $out . '</select>' . ($own ? "<input type='text' name='own_{$what}' maxlength='" . MCC_NATURE_SAY[1] . "' value='" . ($wrote ? text_show($r[$what]) : '') . "' placeholder='Your own words' aria-label='" . MCC_NATURE_SAYS[$what] . ", in your own words' />" : '') . '</div>';
}

/** nature.php. $ir is the player. */
function nature_page(array $ir): void
{
    global $db;
    $me = (int)$ir['userid'];
    $said = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = in_choice('do', ['name', 'wear', 'words', 'show'], '', $_POST);
        if ($do === '' || !verify_csrf_code("nature_{$do}", in_str('verf', 64, '', $_POST))) {
            $said = play_expired();
        } elseif ($do === 'name') {
            $wear = in_str('answer', 4, '', $_POST) === 'wear';
            $k = in_str('name', 16, '', $_POST);
            $why = nature_answer($me, $k, $wear);
            $said = $why !== null ? play_outcome('info', 'Nothing has changed', $why) : ($wear ? play_outcome('win', nature_words('said')['names'][$k][0] . ', then', 'You turn round when they say it. That is all that there is to it. It is on your profile.')
                : play_outcome('info', 'You tell them to stop', 'They will stop. They will stop when you come in, and start again when you have gone out. The name is on the list below, if it grows on you.'));
        } elseif ($do === 'wear') {
            $k = in_str('name', 16, '', $_POST);
            $why = nature_wear($me, $k);
            $said = $why !== null ? play_outcome('info', 'Nothing has changed', $why) : play_outcome('info', $k === '' ? 'Just your own name, then' : nature_words('said')['names'][$k][0] . ' it is', $k === '' ? 'People will call you what it says on the letters.' : 'The word is put about. It does not take long.');
        } elseif ($do === 'show') {
            nature_hide($me, in_int('hidden', 0, $_POST) === 1);
            $said = play_outcome('info', in_int('hidden', 0, $_POST) === 1 ? 'Taken down' : 'Hung up', in_int('hidden', 0, $_POST) === 1 ? 'Nothing of this is on your profile now. The city goes on thinking it.' : 'It is on your profile, where anybody can read it.');
        } else {
            $keys = $own = [];
            foreach (['walk', 'motto', 'catch', 'win', 'lose'] as $what) {
                $keys[$what] = in_str($what, 16, '', $_POST);
                $own[$what] = in_str("own_{$what}", 700, '', $_POST);
            }
            $why = nature_choose($me, $keys, $own);
            $said = $why !== null ? play_outcome('info', 'Not kept', $why) : play_outcome('win', 'That is you, then', 'You try it in the mirror. The mirror has heard worse. It is on your profile.');
        }
    }
    $r = nature_settle($me);
    $before = (int)$r['met'];
    if ($before < time() - 600) {
        $db->exec('UPDATE `v4_nature` SET `met` = ? WHERE `userid` = ?', [time(), $me]);
    }
    $s = $r['state'];
    $k = nature_words('kinds');
    $w = nature_words('said');
    $past = array_reverse($s['past']);
    $prior = $past[1] ?? null;
    echo "<link href='" . ui_file('css/nature.css') . "' rel='stylesheet' /><h3>What the city makes of you</h3>{$said}<section class='na-hero'>" . nature_wall($r['lead'], $me, (string)$ir['username'], nature_said('catch', $r['catch'])) . "<div class='na-who'><p class='na-over'>"
        . ($r['lead'] === '' ? 'So far, you are' : 'They take you for ' . explode(' ', nature_a($r['lead'], $r['beside']))[0]) . '</p><h4>' . nature_title($r['lead'], $r['beside']) . "</h4><p class='na-says'>" . nature_says($r['lead'], $r['beside']) . '</p>'
        . (isset($w['names'][$r['alias']]) ? "<p class='na-alias'>They call you <b>{$w['names'][$r['alias']][0]}</b></p>" : '') . nature_ribbon($r['motto'])
        . "<p class='na-foot'>" . ($r['lead'] === '' ? $k['blank'][1] : 'Your shadow: ' . $k['poles'][$r['lead']][3] . '.') . ($prior !== null && $r['lead'] !== '' ? ' Until ' . date('j F', (int)$past[0][0]) . ' you were ' . ($prior[1] === '' ? 'hard to read' : nature_a((string)$prior[1], (string)$prior[2])) . '.' : '') . '</p></div></section>';

    if (isset($w['names'][$r['offer']])) {
        [$name, $from, , $why] = $w['names'][$r['offer']];
        echo "<section class='na-offer'><div class='na-plate'><small>They have started to call you</small><b>{$name}</b></div><div><p>" . str_replace('{n}', '<b>' . number_format(max(1, (int)(nature_all($s)[$from] ?? 0))) . '</b>', $why) . '</p>'
            . play_form('nature.php?do=name', 'nature_name', "<button name='answer' value='wear'>Answer to it</button><button class='ghost' name='answer' value='no'>Tell them to stop</button>", ['do' => 'name', 'name' => $r['offer']]) . '</div></section>';
    }

    $all = nature_all($s);
    $axes = $s['v'];
    uasort($axes, fn (float|int $a, float|int $b): int => abs($b) <=> abs($a));
    $none = !array_filter($axes);
    echo "<section class='na-why'><h4>" . ($none ? 'Nothing has given you away yet' : 'What gave it away') . "</h4><p class='na-lede'>Nobody is going to ask you anything. What counts is what you do, and which way it leans. What you did a month ago counts for less than what you did today, so it moves, but not in an evening." . (isset($s['was'][2]) ? ' The empty ring is where you stood a month ago or so.' : '') . "</p><ul>";
    foreach (array_keys($axes) as $i => $axis) {
        echo $i === ($none ? 0 : 4) ? '</ul><details><summary>' . ($none ? 'The seven things they look at' : 'And three that say less about you') . '</summary><ul>' : '';
        echo nature_scale($axis, $s, $all);
    }
    echo '</ul></details></section>';

    $pegs = nature_pegs($r, $before);
    echo "<section class='na-habits'><h4>Habits</h4>" . ($pegs === '' ? "<p class='na-lede'>None that anybody has noticed. You will get one from doing something more often than is quite normal, and lose it by leaving it alone for a week or three.</p>" : "<ul class='na-pegs'>{$pegs}</ul>") . '</section>';

    $limit = MCC_NATURE_SAY[1];
    echo "<section class='na-self-made' id='words'><h4>The part that you decide</h4><p class='na-lede'>It is on your profile. Whoever you beat hears what you say over them, and whoever beats you hears the other thing. Some of these come with being who you are, and stay yours after.</p>"
        . play_form('nature.php?do=words', 'nature_words', nature_pick('walk', 'How you come in', 'What people see when the door opens', $r) . nature_pick('catch', MCC_NATURE_SAYS['catch'], 'Other people have begun to say it with you', $r, true)
            . nature_pick('win', MCC_NATURE_SAYS['win'], 'It goes in the message that they wake up to', $r, true) . nature_pick('lose', MCC_NATURE_SAYS['lose'], 'It is read by whoever put you there', $r, true)
            . nature_pick('motto', 'A motto', 'In Latin, so that nobody can object', $r) . "<div class='na-keep'><button>Keep it so</button><small>Your own words: {$limit} characters at most, and no web addresses. The rules are those of the chat, and anybody can report them.</small></div>", ['do' => 'words'], 'na-form') . '</section>';

    $held = $names = '';
    foreach ($r['named'] as $key => $n) {
        $x = $w['names'][$key];
        $on = $r['alias'] === $key;
        $names .= '<li' . ($on ? " class='on'" : '') . "><div><b>{$x[0]}</b><p>" . str_replace('{n}', '<b>' . number_format(max(1, (int)($n[0] ?? 1))) . '</b>', $x[3]) . '</p></div>'
            . ($on ? "<button class='ghost' name='name' value=''>Take it off</button>" : "<button class='ghost' name='name' value='{$key}'>Wear it</button>") . '</li>';
    }
    if ($names !== '') {
        echo "<section class='na-names'><h4>Names they have for you</h4>" . play_form('nature.php?do=wear', 'nature_wear', "<ul>{$names}</ul>", ['do' => 'wear']) . '</section>';
    }
    if (count($past) > 1) {
        foreach ($past as [$at, $lead, $beside]) {
            $held .= '<li>' . nature_animal((string)$lead, 78) . '<b>' . nature_title((string)$lead, (string)$beside) . '</b><small>From ' . date('j F Y', (int)$at) . '</small></li>';
        }
        echo "<section class='na-past'><h4>Who you have been</h4><ol>{$held}</ol></section>";
    }
    $hidden = (int)$r['hidden'] === 1;
    echo "<section class='na-show' id='show'><p>" . ($hidden ? 'None of this is on your profile.' : "This is on <a href='viewuser.php?u={$me}#nature'>your profile</a>: what they take you for, your habits, and what you have chosen. The reasons are not.") . ' It changes nothing else in the city: no price, no fight, no odds.</p>'
        . play_form('nature.php?do=show', 'nature_show', "<button class='ghost' name='hidden' value='" . ($hidden ? 0 : 1) . "'>" . ($hidden ? 'Hang it on your profile' : 'Take it off your profile') . '</button>', ['do' => 'show']) . '</section>';
}

/** nature.php?u=7: somebody else's words, to report them, and for staff to take them out. */
function nature_other(array $ir, int $about): void
{
    global $db;
    $me = (int)$ir['userid'];
    $staff = is_staff() && check_access('manage_punishments');
    $said = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = in_choice('do', ['report', 'strike'], '', $_POST);
        if (!link_token_ok() || $do === '') {
            $said = play_expired();
        } elseif ($do === 'strike') {
            $said = !$staff ? play_outcome('info', 'Not yours to do', 'Only staff can take out what somebody else has written.') : (nature_strike($about) ? play_outcome('info', 'Taken out', 'They have been told, and it is in the staff log.') : play_outcome('info', 'Nothing there', 'There were no words of their own.'));
        } else {
            $said = nature_report($me, $about) ? play_outcome('info', 'Passed to staff', 'They will read it, and you will hear whether something was done. Nobody is told who sent it.') : play_outcome('info', 'Not sent', 'You have reported those words already, or there is nothing there that they wrote themselves.');
        }
    }
    $r = $db->row('SELECT `n`.`catch`, `n`.`win`, `n`.`lose`, `n`.`hidden`, `u`.`username` FROM `users` AS `u` INNER JOIN `v4_nature` AS `n` ON `n`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$about]);
    $own = $r === null ? [] : ($staff ? nature_own($r) : nature_heard($r));
    echo '<h3>In their own words</h3>' . $said;
    if (!$own) {
        echo talk_empty('chat', 'Nothing of their own', "They have written nothing for themselves to say. <a href='viewuser.php?u={$about}'>Back to the profile</a>.");
        return;
    }
    echo "<section class='na-other'><p class='na-lede'>What <a href='viewuser.php?u={$about}'>" . e((string)$r['username']) . '</a> has written for themselves to say. If it breaks the rules, pass it on.</p><dl>';
    foreach ($own as $what => $t) {
        echo '<dt>' . ['catch' => 'What they are always saying', 'win' => 'Over somebody they have beaten', 'lose' => 'From the floor'][$what] . '</dt><dd>&ldquo;' . text_show($t) . '&rdquo;</dd>';
    }
    echo '</dl>' . talk_form("nature.php?u={$about}", "<button class='ghost' name='do' value='report'>Report this to staff</button>" . ($staff ? "<button class='danger' name='do' value='strike'>Take it out</button>" : '')) . '</section>';
}
