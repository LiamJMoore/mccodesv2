<?php
declare(strict_types=1);
/**
 * LMCodes: housebreaking. The street; a door in it (?d=1 to 12), with the notebook and the plan for a night; the night itself while there is one; and Mr. Orle, who buys things (?at=orle).
 * The rules are in engine/mods/Prowl.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$said = '';
$ended = 0;
$city = (int)$ir['location'];
$door = in_int('d', 0, $_GET) - 1;
$at = in_choice('at', ['orle'], '', $_GET);
$pick = ['hour' => in_int('hour', -1, $_POST), 'tools' => array_values(array_filter((array)($_POST['tools'] ?? []), 'is_string'))];
if (isset($_POST['verf']) && (int)$ir['jail'] === 0 && (int)$ir['hospital'] === 0) {
    $do = in_choice('do', ['watch', 'knock', 'ask', 'start', 'press', 'sell', 'back', 'ask_money', 'keep', 'collect'], '', $_POST);
    $no = fn (string $why): string => play_outcome('info', 'Nothing done', e($why));
    $seen = in_int('used', -1, $_POST);
    if (!verify_csrf_code('prowl', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'watch') {
        $spot = in_int('spot', -1, $_POST);
        $q = in_int('q', -1, $_POST);
        $got = prowl_watch($userid, $seen, $spot, $q);
        $said = is_array($got) ? prowl_lines_html(MCC_PROWL_SPOTS[$spot] . ', ' . lcfirst((string)preg_replace('/^The /', '', MCC_PROWL_QUARTERS[$q])), [[0, prowl_pick(prowl_words()['watch'], "stood|{$userid}|{$seen}|" . date('Ymd'))], ...$got]) : $no($got);
    } elseif ($do === 'knock' || $do === 'ask') {
        $got = $do === 'knock' ? prowl_knock($userid, $seen, $door) : prowl_ask($userid, $seen, $door, in_str('who', 8, '', $_POST));
        $said = is_array($got) ? prowl_lines_html($do === 'knock' ? 'You knock' : 'You ask', $got) : $no($got);
    } elseif ($do === 'start') {
        $got = prowl_start($userid, $door, $pick['hour'], $pick['tools']);
        $said = is_int($got) ? '' : $no($got);
    } elseif ($do === 'press') {
        $id = in_int('job', 0, $_POST);
        $why = prowl_press($userid, $id, in_int('step', -1, $_POST), in_str('act', 8, '', $_POST), in_str('what', 12, '', $_POST));
        $said = $why === null ? '' : $no($why);
        $ended = $id;
    } elseif ($do !== '') {
        $got = prowl_part($userid, in_int('id', 0, $_POST), $do === 'ask_money' ? 'ask' : $do);
        $said = is_array($got) ? play_outcome($got['tone'], e($got['title']), e($got['text']), ['money' => $got['money']]) : $no($got);
    }
}
$last = $ended > 0 ? prowl_last($userid, $ended) : null;                     // the night that this press ended
if ($last === null) {
    page_needs_freedom();
}
$tk = request_csrf_code('prowl');
$me = prowl_me($userid);
$here = 'prowl.php' . ($door >= 0 && $door < MCC_PROWL_DOORS ? '?d=' . ($door + 1) : ($at === 'orle' ? '?at=orle' : ''));
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($here, 'prowl', $inner, ['do' => $do, 'used' => $me['used']] + $more, $class, $tk);
$name = prowl_street($city);

// ---- the night itself
$j = $last === null ? prowl_open($userid, $now) : null;
if ($j !== null) {
    $x = $j['scene'];
    $press = fn (string $do, string $what, string $inner, string $class = '', string $style = ''): string => str_replace("class='play ", ($style === '' ? '' : "style='{$style}' ") . "class='play " . (str_starts_with($class, 'rm') ? $class . ' ' : ''),
        play_form('prowl.php', 'prowl', "<button class='" . (str_starts_with($class, 'rm') ? '' : $class) . "'>{$inner}</button>", ['do' => 'press', 'job' => $j['id'], 'step' => $x['step'], 'act' => $do, 'what' => $what], '', $tk));
    $home = prowl_home($j['city'], $j['door'], $x['at']);
    $t = $x['at'] + $x['m'] * 60;
    echo prowl_marks() . '<h3>No. ' . ($j['door'] + 1) . ', ' . prowl_street($j['city']) . "</h3>{$said}<div class='pw-night s-{$x['stage']}'>";
    if ($x['stage'] === 'step') {
        $sky = ['fog' => 'Fog, thick enough to lean on.', 'rain' => 'Rain on every roof, which is as good as a cough.', 'storm' => 'A storm. Nobody will hear anything they can put a name to.', 'snow' => 'Snow. You will leave a very clear account of yourself.'][$x['sky']] ?? 'A dry night, and every sound in it carries.';
        echo "<div class='pw-face'>" . prowl_front_art($home, $t, ['lamp' => true, 'bobby' => prowl_copper($x) === 0]) . '</div><div>' . prowl_dash_html($x) . prowl_log_html($x, 2) . '<p>' . $sky . ' ' . e(ucfirst($home['title'])) . ': ' . e(prowl_from_road($home, $t)) . '.</p>' . prowl_step_html($x, $press) . '</div>';
    } else {
        echo '<div>' . prowl_rooms_html($x, $press) . prowl_dash_html($x) . prowl_log_html($x) . '</div><div>' . ($x['stage'] === 'in' ? prowl_inside_html($x, $press) : prowl_caught_html($x, $press)) . '</div>';
    }
    echo '</div>';
    $h->endpage();
    exit;
}
if ($last !== null) {
    $said = prowl_after_html($last);
}
if ($last !== null && $last['state'] === 'jail') {
    echo "<h3>{$name}</h3>{$said}<p><a class='btn' href='jail.php'>The cells</a></p>";
    $h->endpage();
    exit;
}
$level = (int)$ir['level'];
$rest = prowl_rest($me, $now);
$legs = MCC_PROWL_LEGS - $me['used'];

// ---- Mr. Orle
if ($at === 'orle') {
    echo $said . prowl_orle_html(prowl_hoard($userid), $me, $city, $now, fn (string $do, string $inner, array $more = [], string $class = ''): string => $form($do === 'ask' ? 'ask_money' : $do, $inner, $more, $class)) . "<p><a href='prowl.php'>Back to {$name}</a></p>";
    $h->endpage();
    exit;
}

$notes = prowl_notes($userid, $city, $now);
$recent = prowl_recent($city, $userid, $now);

// ---- one door
if ($door >= 0 && $door < MCC_PROWL_DOORS) {
    $o = prowl_home($city, $door, $now);
    $n = $notes[$door];
    $more = ['lamp' => $door % 4 === 0];
    $was = array_values(array_filter($recent, fn (array $r): bool => $r['door'] === $door));
    if ($was) {
        $more['wall'] = 1;
    }
    $sign = prowl_sign($o);
    $nav = "<nav class='pw-nav'>" . ($door > 0 ? "<a href='prowl.php?d={$door}'>No. {$door}</a>" : '<span></span>') . "<a href='prowl.php'>{$name}</a>" . ($door < MCC_PROWL_DOORS - 1 ? "<a href='prowl.php?d=" . ($door + 2) . "'>No. " . ($door + 2) . '</a>' : '<span></span>') . '</nav>';
    $lost = $db->row("SELECT `id` FROM `v4_prowl_things` WHERE `userid` = ? AND `city` = ? AND `door` = ? AND `stay` = ? AND `thing` = ? AND `state` IN ('held', 'kept') LIMIT 1", [$userid, $city, $door, $o['stay'], $o['dear']['id']]);
    echo prowl_marks() . $nav . $said . "<div class='pw-door'><div class='pw-face'>" . prowl_front_art($o, $now, $more) . '</div><div><h3>' . e($o['title']) . '</h3><p>' . e($o['line']) . '</p>'
        . ($sign ? '<p><b>' . $sign[0] . '.</b> ' . e($sign[1]) . '</p>' : '') . ($was ? '<p>' . ($was[0]['by'] === 'you' ? 'They have a new lock, and you know why.' : 'They were broken into ' . talk_when($was[0]['at']) . ', and there is a new lock.') . '</p>' : '')
        . ($lost !== null ? '<blockquote>' . e($o['dear']['card']) . "<cite>A card in the window</cite></blockquote><p><a class='btn' href='prowl.php?at=orle'>You know where it is</a></p>" : '');
    if ($o['event'] !== 'let' && $n['face'] > 0) {
        echo '<p>They have seen your face. They will not open the door to it.</p>';
    }
    echo '</div>';
    if ($o['event'] === 'let') {
        echo "</div>";
        $h->endpage();
        exit;
    }
    echo prowl_notebook_html($o, $n, $recent, $now) . "<section class='pw-legs'><h4>Find out more</h4><p>" . ($legs > 0 ? "You can do {$legs} more of these today, watching included. Each takes " . MCC_PROWL_TIRED . '% of your energy.' : 'You have done enough of this for one day.') . '</p>';
    if ($legs > 0) {
        echo $n['face'] > 0 ? '' : $form('knock', '<button class="pw-do"><b>Knock at the door</b><small>With a tray of bootlaces. The locks and the dog, and whatever else there is to see.</small></button>');
        foreach (MCC_PROWL_ASKERS as $k => [$who, $what]) {
            echo $form('ask', "<button class='pw-do'><b>{$who}</b><small>{$what} " . money_formatter(prowl_drink($level)) . ' for a drink.</small></button>', ['who' => $k]);
        }
    }
    echo '</section></div><section class="pw-plan-it"><h4>The night</h4>';
    $wait = $n['last'] + MCC_PROWL_AGAIN - $now;
    if ($level < MCC_PROWL_LEVEL) {
        echo '<p>Come back at level ' . MCC_PROWL_LEVEL . '. You still walk like somebody with nothing to hide.</p>';
    } elseif ($wait > 0) {
        echo '<p>They sit up with a poker. Give them ' . time_left($wait) . '.</p>';
    } elseif ($rest > 0) {
        echo '<p>You have been out already. One house a day: ' . time_left($rest) . ' yet.</p>';
    } else {
        $beat = ($me['memo']['beat'][$city] ?? 0) === prowl_week($now) ? 'After dark the constable goes by at ' . prowl_list(array_map(fn (int $m): string => sprintf('%02d', $m), prowl_beat($city, $now, prowl_wary($recent, $notes)))) . ' past the hour.' : 'You do not know when the constable goes by. Watch an evening.';
        $nosy = prowl_nosy($city);
        $eye = isset($me['memo']['nosy'][$city]) && (int)$me['memo']['nosy'][$city] === prowl_home($city, $nosy, $now)['stay'] ? ' No. ' . ($nosy + 1) . ' watches front doors.' . (prowl_in_view($city, $door) ? ' This is one of them.' : ' Not this one.') : '';
        echo play_form($here, 'prowl', '<p>' . $beat . $eye . '</p><h5>When</h5><p>What your notes say of the next day. A question mark is a guess, from another weekday.</p>' . prowl_hours_html($o, $n, $city, $now, max(0, $pick['hour'])) . '<h5>Two tools</h5>' . prowl_tools_html($pick['tools'])
            . "<div class='pw-off'><button>Go out</button><small>" . MCC_PROWL_ENERGY . '% of your energy and ' . MCC_PROWL_BRAVE . '% of your brave</small></div>', ['do' => 'start'], '', $tk);
    }
    echo '</section>';
    $h->endpage();
    exit;
}

// ---- the street
$homes = array_map(fn (int $d): array => prowl_home($city, $d, $now), range(0, MCC_PROWL_DOORS - 1));
$hoard = prowl_hoard($userid);
$missed = count(array_filter($hoard, fn (array $t): bool => $t['what']['dear'] && $t['state'] !== 'kept'));
echo prowl_marks() . "<h3>{$name}</h3>{$said}<p class='pw-lead'>Twelve doors, and people behind them who do the same things every week. Watch until you know when a house is empty, and then go in. " . ($level < MCC_PROWL_LEVEL ? 'From level ' . MCC_PROWL_LEVEL . ' you may.' : ($rest > 0 ? 'You have been out already: ' . time_left($rest) . ' until you can go again.' : 'You can do one house today.')) . "</p><div class='pw-street'>" . prowl_street_html($homes, $notes, $recent, $city, $now, $legs > 0 && $level >= MCC_PROWL_LEVEL, $form, $level < MCC_PROWL_LEVEL) . "</div><div class='pw-two'><section><h4>Said on the steps</h4>" . prowl_talk_html($recent, $city, $now)
    . "</section><section><h4>Mr. Orle</h4><p>" . ($hoard ? 'You have ' . count($hoard) . (count($hoard) === 1 ? ' thing' : ' things') . ' under the floorboards' . ($missed > 0 ? ', and somebody is missing ' . ($missed === 1 ? 'one of them' : "{$missed} of them") : '') . '.' : 'He mends clocks, and buys things from people who come in by the side door.') . "</p><p><a class='btn" . ($hoard ? '' : ' ghost') . "' href='prowl.php?at=orle'>The side door</a></p>"
    . ($me['jobs'] > 0 ? "<p class='quiet'>{$me['jobs']} " . ($me['jobs'] === 1 ? 'house' : 'houses') . ", {$me['clean']} without waking anybody, {$me['given']} " . ($me['given'] === 1 ? 'thing' : 'things') . ' given back.</p>' : '') . ($legs > 0 && $level >= MCC_PROWL_LEVEL ? "<p class='quiet'>{$legs} more pieces of legwork today, at " . MCC_PROWL_TIRED . '% of your energy each.</p>' : '') . '</section></div>';
$h->endpage();
