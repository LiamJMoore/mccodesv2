<?php
declare(strict_types=1);

/**
 * LMCodes: what comes up at a post, as it is seen: today's matter for whoever works there, their time card, and the rack of cards for the owner.
 * The rules are in FirmTurn.php. The words are plain text and are escaped here.
 */

/** A time card: seven days, a hole where something was seen to, a star where the owner said thank you. $rows of one person. */
function firm_turn_card(array $rows, string $name, string $post, int $today): string
{
    $by = array_column($rows, null, 'day');
    $o = '';
    $did = $stars = 0;
    for ($i = 0; $i < 7; $i++) {
        $d = $today - 6 + $i;
        $x = 26 + $i * 44;
        $r = $by[$d] ?? null;
        $o .= "<text x='{$x}' y='70' class='d'>" . firm_date($d, 'D') . "</text><path d='M" . ($x - 22) . " 52V128' class='ln'/>";
        if ($r !== null) {
            $did++;
            $o .= "<rect x='" . ($x - 8) . "' y='80' width='16' height='30' rx='3' class='hole'/>";
            if ((int)$r['thanks'] > 0) {
                $stars++;
                $o .= "<path transform='translate(" . ($x - 12) . " 104)' class='st' d='M12 2l2.900 6.300 6.900.8-5.100 4.700 1.400 6.800L12 17.200 5.900 20.600l1.400-6.800-5.100-4.700 6.900-.8z'/>";
            }
        } else {
            $o .= "<rect x='" . ($x - 8) . "' y='80' width='16' height='30' rx='3' class='slot" . ($d === $today ? ' now' : '') . "'/>";
        }
    }
    $say = ($did === 0 ? 'nothing seen to in the last seven days' : ($did === 1 ? 'something seen to on one day of the last seven' : "something seen to on {$did} of the last seven days")) . ($stars > 0 ? ', and thanked ' . ($stars === 1 ? 'once' : "{$stars} times") : '');
    return "<svg class='time-card' viewBox='0 0 316 140' role='img' aria-label='" . e("{$name}: {$say}") . "'><path class='pp' d='M14 0H316V140H0V14Z'/><text x='18' y='33' class='nm'>" . e(strtoupper(substr($name, 0, 17))) . "</text><text x='300' y='32' class='po'>" . e(substr($post, 0, 18)) . "</text><path class='ln' d='M4 52H312M4 128H312'/>{$o}</svg>";
}

/** What something does, as short marks: up or down, and the words. */
function firm_turn_chips(array $words): string
{
    $o = '';
    foreach ($words as [$good, $text]) {
        $o .= "<span class='" . ($good ? 'up' : 'down') . "'>" . ($good ? '' : "<span class='sr'>Against: </span>") . e(ucfirst($text)) . '</span> ';
    }
    return "<span class='does'>{$o}</span>";
}

/** What somebody chose on a day: [the button's words, how it went]. */
function firm_turn_told(array $r, string $boss, string $firm): array
{
    $t = isset(MCC_FIRMS[$r['kind']]) ? firm_turn_find($r['kind'], $r['post'], $r['what']) : null;
    $c = $t[3 + (int)$r['pick']] ?? null;
    if ($c === null) {
        return ['Saw to something', ''];
    }
    $say = is_int($c[2]) ? $c[(int)$r['won'] === 1 ? 5 : 6] : $c[3];
    return [firm_turn_text($c[0], $r['kind'], (string)$r['mate'], $boss, $firm), firm_turn_text($say, $r['kind'], (string)$r['mate'], $boss, $firm)];
}

/** What a choice made of the company, in words, once the books are closed. $shut is the last day that they are closed for. */
function firm_turn_books(array $r, int $shut): string
{
    $house = array_filter(firm_turn_parts($r['does']), fn (array $x): bool => isset(MCC_TURN_POINT[strtoupper($x[0])]));
    if ((int)$r['closed'] === 0) {                               // shut by order, or everybody gone, before the night came
        return $house && (int)$r['day'] <= $shut ? 'The place did not trade that night, so it was never counted' : '';
    }
    if ($r['counted'] !== '') {
        return ucfirst(implode(', ', array_map(fn (array $x): string => str_replace(' tonight', '', $x[1]), firm_turn_words($r['counted']))));
    }
    return $house ? 'It made no difference to the books' : '';
}

/** Today at the post. $p is firm_post_of(), $f the company, $me the player's own row, $form as in firms.php. */
function firm_turn_html(array $p, array $f, array $me, callable $form): string
{
    $uid = (int)$p['userid'];
    $day = firm_today();
    $rows = firm_turns_of($uid);
    $here = array_values(array_filter($rows, fn (array $r): bool => (int)$r['firm'] === $f['id']));
    $boss = (string)($p['boss'] ?? '');
    $kind = $f['kind'];
    $now = firm_turn_now($uid, $p, $f, $rows, $day);
    $post = MCC_FIRMS[$kind]['posts'][$p['post']][0];
    $card = "<div class='turn-card'>" . firm_turn_card($here, (string)$me['username'], $post, $day) . '<p>' . (($n = count(array_filter($here, fn (array $r): bool => (int)$r['thanks'] > 0))) > 0 ? 'Thanked ' . ($n === 1 ? 'once' : "{$n} times") . ' this month. An owner you ask for a post can see that.' : 'A hole for each day you saw to something. A star when the owner says thank you.') . '</p></div>';
    $o = "<section class='turn' id='today'><div class='turn-main'>";
    if ($now['why'] === 'done') {
        $r = $now['row'];
        [$did, $said] = (int)$r['firm'] === $f['id'] ? firm_turn_told($r, $boss, $f['name']) : ['You saw to something today', 'It was at another company. There will be something here tomorrow.'];
        $o .= "<p class='turn-when'>Seen to today</p><h4>" . e($did) . '</h4><p class=\'turn-text\'>' . e($said) . '</p>' . ($r['learned'] !== '' ? '<p>You have <b>' . e($r['learned']) . '</b> from it.</p>' : '');
        $house = implode(' ', array_map(fn (array $x): string => $x[0] . $x[1], array_filter(firm_turn_parts($r['does']), fn (array $x): bool => isset(MCC_TURN_POINT[strtoupper($x[0])]))));
        $o .= $house !== '' && firm_turn_shut($f, 0) !== '' ? "<p>The doors have closed since. If they are still closed at midnight, this will not be in the books.</p>" : '';
        $o .= $house !== '' ? "<div class='turn-tonight'><span>In the books at midnight</span>" . firm_turn_chips(firm_turn_words($house)) . '</div>' : '';
        $o .= "<p class='quiet'>Something else tomorrow.</p>";
    } elseif ($now['why'] !== '') {
        $o .= "<p class='turn-when'>Today</p><p>{$now['why']}</p>";
    } else {
        [$who, $text, $tip] = $now['turn'];
        $mate = (string)$now['mate']['n'];
        $say = fn (string $line): string => e(firm_turn_text($line, $kind, $mate, $boss, $f['name']));
        $sky = firm_world()[$day]['sky'] ?? 'clear';
        $q = firm_turn_quality($p, $me + ['skill' => $p['skill']], $kind);
        $lesson = (int)$p['skill'] >= 100 || str_contains(json_encode($now['turn']), 'L') ? firm_lesson_words(MCC_TURN_LESSON * firm_lesson_for($me, $kind, $p['post'], (int)$p['skill']), MCC_FIRMS[$kind]['posts'][$p['post']][1]) : '';
        $words = fn (string $does): string => firm_turn_chips(firm_turn_words($does, (int)$p['skill'] >= 100 ? $lesson : '1% of the trade', $lesson));
        $face = $who === '{hand}' ? "<svg class='hand-face' viewBox='4 6 72 72' aria-hidden='true'><g>" . hand_bust($now['mate']) . '</g></svg>' : '';
        $o .= "<p class='turn-when'>" . firm_date($day, 'l') . ', at your post</p><div class=\'turn-who\'>' . $face . '<h4>' . $say($who) . "</h4></div><p class='turn-text'>" . $say($text) . "</p><div class='ways'>";
        $why = [];
        for ($i = 0; isset($now['turn'][3 + $i]); $i++) {
            $c = $now['turn'][3 + $i];
            $odds = '';
            if (is_int($c[2])) {
                [$chance, $why] = firm_turn_chance($c[2], $q, $tip, $f, $sky);
                $odds = "<span class='way-odds'><b>{$chance}%</b> comes off</span>";
                $what = $words($c[3]) . "<span class='if-not'>If not: " . ($c[4] === '' ? 'nothing happens' : $words($c[4])) . '</span>';
            } else {
                $what = $words($c[2]);
            }
            $o .= $form("<button class='way'><b>" . $say($c[0]) . '</b>' . $odds . "<span class='way-why'>" . $say($c[1]) . "</span>{$what}</button>", ['do' => 'turn', 'k' => $now['key'], 'n' => $i, 'x' => $day], 'way-form');
        }
        $o .= '</div>';
        if (!firm_hands($f) && str_contains($o, 'They like you')) {
            $o .= "<p class='quiet'>Nobody here is hired by name, so who likes whom is forgotten by the morning.</p>";
        }
        if ($why) {
            $o .= "<p class='quiet'>In that chance: " . implode('; ', array_map(fn (array $x): string => e($x[1]) . ', ' . ($x[0] > 0 ? '+' : '&minus;') . abs($x[0]), $why)) . '.</p>';
        }
        $o .= "<p class='quiet'>One a day, if you like. If you leave it, somebody else deals with it and nobody minds.</p>";
    }
    $o .= '</div>' . $card . '</section>';
    $past = array_slice(array_values(array_filter($here, fn (array $r): bool => (int)$r['day'] < $day)), 0, 6);
    if ($past) {
        $o .= "<section class='turn-past'><h4>What you have seen to</h4><ul>";
        foreach ($past as $r) {
            [$did, $said] = firm_turn_told($r, $boss, $f['name']);
            $books = firm_turn_books($r, (int)$f['day']);
            $o .= '<li><time>' . firm_date((int)$r['day'], 'D j M') . '</time><div><b>' . e($did) . '</b><p>' . e($said) . '</p>' . ($books !== '' ? '<small>' . e($books) . '</small>' : '') . ((int)$r['thanks'] > 0 ? "<small class='star'>" . ui_icon('star', 16) . ' The owner thanked you' . ((int)$r['purse'] > 0 ? ', with ' . money_formatter((int)$r['purse']) : '') . '</small>' : '') . '</div></li>';
        }
        $o .= '</ul></section>';
    }
    return $o;
}

/** The rack by the door: what everybody saw to this week, for the owner or the manager. $c as everywhere in FirmView.php. */
function firm_turn_rack(array $c): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner, 'staff' => $staff] = $c;
    if (!$staff) {
        return '';                                               // hired hands do not clock in
    }
    $day = firm_today();
    $boss = $owner ? (string)$GLOBALS['ir']['username'] : 'the owner';
    $by = [];
    foreach ($staff as $s) {
        $by[$s['userid']] = ['name' => $s['username'], 'post' => $s['post'], 'rows' => []];
    }
    foreach (firm_turns_week($f['id']) as $r) {
        $by[(int)$r['userid']] ??= ['name' => $r['username'], 'post' => $r['post'], 'rows' => [], 'gone' => true];
        $by[(int)$r['userid']]['rows'][] = $r;
    }
    uasort($by, fn (array $a, array $b): int => count($b['rows']) <=> count($a['rows']));
    $can = $owner && (int)($f['st']['thanked'] ?? 0) < $day;
    $o = "<section class='rack' id='week'><h4>Who saw to what</h4><p class='quiet'>Something comes up at every post, once a day, and whoever holds it may deal with it. However many they are, one day of it is worth at most " . MCC_TURN_MOST . '% on the trade, or as much in name, order and mood, and can cost you at most ' . MCC_TURN_LEAST . '%. It never touches the till. '
        . ($owner ? ($can ? 'You can thank one person a day.' : 'You have thanked somebody today.') : 'The owner can thank one person a day.') . "</p><ul>";
    foreach (array_slice($by, 0, 18, true) as $uid => $p) {
        $o .= "<li>" . firm_turn_card($p['rows'], $p['name'], MCC_FIRMS[$f['kind']]['posts'][$p['post']][0] ?? '', $day) . "<div class='rack-did'>";
        if (!$p['rows']) {
            $o .= '<p class=\'quiet\'>Nothing this week. They are paid for the work, and do it. This is on top.</p></div></li>';
            continue;
        }
        $o .= '<ul>';
        $free = null;
        foreach ($p['rows'] as $i => $r) {
            $free ??= (int)$r['thanks'] === 0 ? $r : null;
            if ($i < 3) {
                [$did, $said] = firm_turn_told($r, $boss, $f['name']);
                $books = firm_turn_books($r, (int)$f['day']);
                $o .= '<li><time>' . firm_date((int)$r['day'], 'D') . '</time><div><b>' . e($did) . '</b>' . ((int)$r['thanks'] > 0 ? ' ' . ui_icon('star', 16) . "<span class='sr'>Thanked</span>" : '') . '<small>' . e($said) . ($books !== '' ? ' <i>' . e($books) . '.</i>' : ((int)$r['day'] === $day ? ' <i>In tonight&#39;s books.</i>' : '')) . '</small></div></li>';
            }
        }
        $o .= '</ul>';
        if ($can && $free !== null) {
            $purse = firm_turn_purse($f['kind'], $p['post'], isset($p['gone']) ? null : (int)$free['wage']);
            $hide = ['do' => 'thank', 'n' => $uid, 'x' => $free['day']];
            $o .= "<div class='acts'>" . $form("<button class='ghost'>Thank them for " . firm_date((int)$free['day'], 'l') . '</button>', $hide + ['k' => 'word']) . ($purse > 0 ? $form("<button class='ghost'>With " . money_formatter($purse) . ' from the till</button>', $hide + ['k' => 'purse']) : '') . '</div>';
        }
        $o .= '</div></li>';
    }
    return $o . '</ul></section>';
}
