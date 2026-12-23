<?php
declare(strict_types=1);
/**
 * LMCodes: homes in the round. Your rooms at loft.php, somebody else's at loft.php?u=ID, a show home at loft.php?show=mags, and the
 * homes to look at. The rules are in engine/mods/Loft*.php and the room itself in js/loft/. Every one of these pages works without it.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$me = (int)$userid;
$show = in_str('show', 14, '', $_GET);
$whose = in_int('u', $me, $_GET);
$mine = $show === '' && $whose === $me;
$see = in_choice('see', ['room', 'things', 'book', 'address', 'people', 'evening', 'homes', 'shows'], $mine ? 'room' : '', $_GET);
$group = in_choice('g', array_keys(array_diff_key(MCC_LOFT_GROUPS, ['yours' => 1])), 'seats', $_GET);
$said = '';
$no = fn (?string $why): string => play_outcome('info', 'Nothing done', e((string)$why));
$home = null;
$things = [];
$resident = null;
$party = null;
$why = null;
$utf = fn (string $s): string => mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');

// ---- whose door it is
if ($show !== '') {
    $home = loft_show($show) ?? page_stop('Nobody lives there', 'The street has no such number.', 'home', 'loft.php?see=shows', 'Homes to look at');
    $p = souls_person($show);
    if ((souls_known($me)[$show]['grudge'] ?? 0) >= MCC_SOULS_COLD) {
        page_stop('The curtain moved', souls_e($p['short']) . ' is in, and is not going to be in for you.', 'lock', 'loft.php?see=shows', 'Homes to look at');
    }
    $things = loft_parse(loft_shows()[$show][5]);
} elseif ($mine) {
    $home = party_home($me)[0] ?? loft_open($me);
} else {
    $u = $db->row('SELECT `userid`, `username`, `location`, `user_level` FROM `users` WHERE `userid` = ?', [$whose]) ?? page_stop('Nobody lives there', 'The street has no such number.', 'home', 'loft.php', 'Your rooms');
    $name = e($u['username']);
    if (resident_named($u['username'])) {
        [$home, $things] = loft_resident($u);
        $resident = $u;
    } else {
        $home = party_home($whose)[0] ?? page_stop('Nobody has been up there', "{$name} has rooms somewhere, and has never opened the door of them.", 'home', 'viewuser.php?u=' . $whose, $name);
        $party = party_next(party_home($whose)[1]);
        $why = loft_may_enter($home, $me, $party !== null && $party['on'] ? $party : null);
        if ($why !== null) {
            page_stop("{$name}&rsquo;s door", e($why), 'lock', 'viewuser.php?u=' . $whose, $name);
        }
    }
}

// ---- something was done
$do = in_str('do', 10, '', $_POST);
$quiet = isset($_POST['quiet']);
$thing = in_int('thing', in_int('thing', 0, $_GET), $_POST);
if ($do !== '') {
    $lasting = in_array($do, ['put', 'step', 'box', 'undo', 'report', 'unkey', 'unsign'], true);         // these cost nothing, and a room sits open for hours
    $ok = $lasting ? link_token_ok() : verify_csrf_code('loft', in_str('verf', 64, '', $_POST));
    $paid = 0;
    $kind = in_str('kind', 12, '', $_POST);
    $col = in_int('col', 0, $_POST);
    if (!$ok) {
        $why = 'The page had expired, so nothing happened. Try again.';
        $said = play_expired();
    } elseif ($mine) {
        switch ($do) {
            case 'put':
                $why = loft_put($me, $thing, isset($_POST['across']) ? in_int('across', 99, $_POST) - 1 : in_int('x', 99, $_POST), isset($_POST['down']) ? in_int('down', 99, $_POST) - 1 : in_int('y', 99, $_POST), in_int('turn', 0, $_POST) % 4);
                $said = $why === null ? play_outcome('info', 'Moved') : $no($why);
                break;
            case 'step':
                $t = loft_things($me)[$thing] ?? null;
                $way = in_choice('way', ['l', 'r', 'b', 'f', 't', 'auto'], 'auto', $_POST);
                if ($t === null) {
                    $why = 'That is not yours to move.';
                } elseif ($way === 'auto' || $t['placed'] === 0) {
                    $why = loft_put($me, $thing);
                } else {
                    $x = $t['x'] + (['l' => -1, 'r' => 1][$way] ?? 0);
                    $y = $t['y'] + (['b' => -1, 'f' => 1][$way] ?? 0);
                    $why = loft_put($me, $thing, max(0, $x), max(0, $y), ($t['turn'] + ($way === 't' ? 1 : 0)) % 4);
                    $why = $x < 0 || $y < 0 ? 'That is through the wall.' : $why;
                }
                $said = $why === null ? play_outcome('info', $way === 'auto' ? 'In its place' : 'Moved') : $no($why);
                break;
            case 'box':
                $why = loft_box($me, $thing, isset($_POST['all']));
                $said = $why === null ? play_outcome('info', 'In a box', 'It is by the door, and it is still yours.') : $no($why);
                break;
            case 'undo':
                $why = loft_undo($me);
                $said = $why === null ? play_outcome('info', 'As it was') : $no($why);
                break;
            case 'buy':
                $got = null;
                $why = loft_buy($me, $kind, $col, $got);
                $said = $why === null ? play_outcome('win', e(loft_name($kind)), $got['placed'] ? 'Two men carried it up, and it is standing in the room. Move it as you like.' : 'It is in a box by the door: there was nowhere it would go.', ['money' => -$got['paid']]) : $no($why);
                break;
            case 'sell':
                $what = loft_things($me)[$thing]['kind'] ?? '';
                $why = loft_sell($me, $thing, $paid);
                $said = $why === null ? play_outcome('info', e(loft_name($what)) . ($paid > 0 ? ': sold' : ': gone'), $paid > 0 ? 'They gave you less than you hoped and more than they meant to.' : 'It went down with the ashes.', ['money' => $paid]) : $no($why);
                $thing = 0;
                break;
            case 'paint':
                $why = loft_recolour($me, $thing, $col, $paid);
                $said = $why === null ? play_outcome('win', 'Done over', '', ['money' => -$paid]) : $no($why);
                break;
            case 'move':
                $shape = in_str('shape', 8, '', $_POST);
                $boxed = 0;
                $why = loft_move($me, $shape, $paid, $boxed);
                $said = $why === null ? play_outcome($paid > 0 ? 'jackpot' : 'win', MCC_LOFT_SHAPES[$shape]['name'], MCC_LOFT_SHAPES[$shape]['line'] . ($boxed > 0 ? " {$boxed} of your things did not fit where they were, and are in boxes." : ''), ['money' => -$paid]) : $no($why);
                break;
            case 'finish':
                [$what, $key] = explode(':', in_str('finish', 20, ':', $_POST) . ':');
                $why = loft_finish($me, $what, $key, $paid);
                $said = $why === null ? play_outcome('win', $what === 'wall' ? MCC_LOFT_WALLS[$key][0] : MCC_LOFT_FLOORS[$key][0], 'It will smell of paste until Thursday.', ['money' => -$paid]) : $no($why);
                break;
            case 'carry':
                $why = loft_carry($me, $paid);
                $said = $why === null ? play_outcome('win', 'All of it, by van', 'Your windows look out on ' . e(city_name((int)$ir['location'])) . ' now.', ['money' => -$paid]) : $no($why);
                break;
            case 'plate':
                $why = loft_plate($me, in_str('name', MCC_LOFT_NAME, '', $_POST), in_str('door', 8, '', $_POST));
                $said = $why === null ? play_outcome('info', 'On the door', MCC_LOFT_DOORS[in_str('door', 8, '', $_POST)][1] . '.') : $no($why);
                break;
            case 'claim':
                $why = loft_claim($me, $kind);
                $said = $why === null ? play_outcome('jackpot', e(loft_name($kind)), e(loft_book()[$kind]['line'])) : $no($why);
                break;
            case 'key':
                $why = loft_key($me, in_str('name', 40, '', $_POST));
                $said = $why === null ? play_outcome('win', 'A key', 'They can come up whenever they like, and they know it.') : $no($why);
                break;
            case 'unkey':
                $why = loft_unkey($me, in_int('guest', 0, $_POST));
                $said = $why === null ? play_outcome('info', 'You had it back') : $no($why);
                break;
            case 'unsign':
                $why = hide_unsign($me, in_int('line', 0, $_POST)) ? null : 'That line is not in your book.';
                $said = $why === null ? play_outcome('info', 'Torn out', 'That line is gone.') : $no($why);
                break;
            case 'answer':
                $words = '';
                $why = loft_answer($me, in_int('call', 0, $_POST), in_str('answer', 8, '', $_POST), $words, $paid);
                $said = $why === null ? play_outcome('info', MCC_LOFT_ANSWERS[in_str('answer', 8, '', $_POST)][0], souls_e($words), ['money' => -$paid]) : $no($why);
                break;
            case 'evening':
                $why = party_call($me, in_int('in', 0, $_POST), in_str('list', 8, '', $_POST), in_str('pour', 8, '', $_POST), $paid);
                $said = $why === null ? play_outcome('win', 'It is arranged', 'The cards have gone out.', ['money' => -$paid]) : $no($why);
                break;
            default:
                $said = $no('You cannot do that here.');
        }
        $home = loft_of($me);
    } elseif ($resident === null && $show === '') {
        switch ($do) {
            case 'rate':
                $counted = false;
                $why = loft_rate($me, $whose, in_int('stars', 0, $_POST), $counted);
                $said = $why === null ? play_outcome('info', 'You gave it ' . in_int('stars', 0, $_POST) . ' out of five', $counted ? '' : 'It is noted. It does not move the place up or down: you are new, or you two share a roof.') : $no($why);
                break;
            case 'leave':
                $why = loft_leave($me, $whose, $kind, $col);
                $said = $why === null ? play_outcome('win', 'You left it on the table', e(loft_name($kind)) . '. They will find it.', ['money' => -loft_gifts()[$kind]]) : $no($why);
                break;
            case 'sign':
                $why = hide_sign($me, $whose, in_str('text', MCC_BOOK_LENGTH, '', $_POST));
                $said = $why === null ? play_outcome('win', 'You signed the book', 'They will know you were here.') : $no($why);
                break;
            case 'come':
                $will = 0;
                $why = $party === null || !$party['on'] ? 'There is nothing on.' : party_join($party, $me, $will);
                $said = $why === null ? play_outcome('win', 'In you go', 'Somebody takes your coat. Somebody else puts a glass where the coat was.', ['will' => $will]) : $no($why);
                break;
            case 'act':
                $why = $party === null ? 'There is nothing on.' : party_act($party, $me, in_str('act', 8, '', $_POST));
                $said = $why === null ? play_outcome('info', 'Everybody turned to look') : $no($why);
                break;
            case 'report':
                $line = in_int('line', 0, $_POST);
                $b = $line > 0 ? $db->row('SELECT `author`, `text` FROM `v4_home_book` WHERE `id` = ? AND `home` = ? AND `gone` = 0', [$line, $whose]) : null;
                $about = $b === null ? $whose : (int)$b['author'];
                $text = $b === null ? ($home['name'] === '' ? '' : 'The name on the door of a home: ' . $home['name']) : 'A line in the guest book of player ' . $whose . ': ' . $b['text'];
                $why = $text === '' || $about === $me ? 'There is nothing there to report.' : (talk_report($b === null ? 'loftname' : 'loftbook', $b === null ? $whose : $line, $me, $about, $text) ? null : 'You have reported that already.');
                $said = $why === null ? play_outcome('info', 'Staff have it', 'Somebody will read it.') : $no($why);
                break;
            default:
                $said = $no('You cannot do that here.');
        }
        $home = party_home($whose, true)[0] ?? $home;
    }
}

// ---- what has happened since, and what there is
$now = time();
if ($mine) {
    if (!$quiet) {
        party_settle($home, party_home($me)[1]);
        loft_calls_settle($home);
        if ($home['seen'] < $now - 3600) {
            $db->exec('UPDATE `v4_lofts` SET `seen` = ? WHERE `userid` = ?', [$now, $me]);
        }
    }
    $things = loft_things($me);
}
if ($quiet) {                                    // the room asked, and is told how its things stand
    echo "<script type='application/json' id='loft-word'>" . json_encode(['ok' => $why === null, 'why' => $utf((string)$why), 'things' => array_values(array_map(fn (array $t): array => [$t['id'], $t['kind'], $t['col'], $t['placed'], $t['x'], $t['y'], $t['turn']], $things))], JSON_HEX_TAG) . '</script>';
    $h->endpage();
    exit;
}
if (!$mine && $resident === null && $show === '') {
    if ($do === '') {
        party_settle($home, party_home($whose)[1]);
    }
    loft_visit($whose, $me);
    $things = loft_things($whose);
}
$out = loft_out($things);
$boxed = array_diff_key($things, $out);
$tk = request_csrf_code('loft');
$here = $show !== '' ? 'loft.php?show=' . $show : ($mine ? 'loft.php' : 'loft.php?u=' . $whose);
$to = $mine && $see !== 'room' ? "loft.php?see={$see}" . ($see === 'book' ? "&g={$group}" : '') . ($see === 'things' && $thing > 0 ? "&thing={$thing}" : '') : $here;
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($to, 'loft', $inner, ['do' => $do] + $more, $class, $tk);
$free = fn (string $do, string $inner, array $more = [], string $class = ''): string => talk_form($to, $inner, ['do' => $do] + $more, 'play ' . $class);
$shape = MCC_LOFT_SHAPES[$home['shape']];
$city = e(city_name($home['city']));

// ---- who is in
$people = [];
$calls = [];
$guests = [];
$visitors = [];
$souls = [];
if ($mine) {
    $party = party_next(party_home($me)[1]);
    $calls = $see === 'room' ? loft_calls($me) : [];
}
if ($show === '' && $resident === null && (!$mine || in_array($see, ['room', 'people', 'evening'], true))) {
    $visitors = array_filter(loft_visitors($home['userid']), fn (array $v): bool => $v['userid'] !== $home['userid']);
    if ($party !== null && $party['on']) {
        $guests = party_guests($party['id']);
        $souls = party_souls($home);
    }
}
$present = array_filter($visitors, fn (array $v): bool => $v['here']);
looks_prime([...array_column($visitors, 'userid'), ...array_map(fn (array $c): int => loft_soul($c['who']) ? 0 : (int)substr($c['who'], 1), $calls), $me, $home['userid']]);
$face = fn (string $who, int $size = 44): string => loft_soul($who) ? souls_face($who, $size) : art_face_img((int)substr($who, 1), $size);
$stand = function (string $who, string $label, string $place) use (&$people, $utf): void {
    if (!isset($people[$who]) && count($people) < 14) {
        $people[$who] = [$who, $utf($label), loft_dress(loft_soul($who) ? $who : (int)substr($who, 1)), $place];
    }
};
if ($show !== '') {
    $stand($show, souls_person($show)['short'], 'host');
    $stand('r' . $me, (string)$ir['username'], 'guest');
} else {
    $stand('r' . $home['userid'], $mine ? (string)$ir['username'] : (string)($u['username'] ?? ''), 'host');
    if (!$mine) {
        $stand('r' . $me, (string)$ir['username'], 'guest');
    }
}
foreach ($calls as $c) {
    if ($c['here']) {
        $stand($c['who'], $c['name'], 'guest');
    }
}
foreach ($souls as $s) {
    $stand($s, souls_person($s)['short'], 'guest');
}
foreach ($present as $v) {
    $stand('r' . $v['userid'], $v['name'], 'guest');
}

// ---- the page
$title = $mine ? ($home['name'] !== '' ? e($home['name']) : 'Your rooms') : ($show !== '' ? souls_e($home['name']) : ($home['name'] !== '' ? e($home['name']) : e($u['username']) . '&rsquo;s rooms'));
$tab = fn (string $k, string $t): string => "<a href='loft.php" . ($k === 'room' ? '' : "?see={$k}") . "' data-in" . ($see === $k ? " class='on' aria-current='page'" : '') . ">{$t}</a>";
echo "<div class='loft'><h3>{$title}</h3>";
$mark = $home['votes'] > 0 ? number_format($home['stars'] / $home['votes'], 1) . ' out of five, from ' . number_format($home['votes']) . ($home['votes'] === 1 ? ' visitor' : ' visitors') : '';
echo "<p class='lede'>" . ($mine ? $shape['name'] . ", {$shape['up']} metres over {$city}. <a href='house.php'>Down to the house</a>" : ($show !== '' ? souls_e(souls_person($show)['name']) . '. ' . souls_e(souls_person($show)['trade']) . ". {$shape['name']}, {$city}." : ($resident !== null ? 'A resident of ' . $city . ", played by the game. {$shape['name']}." : "<a href='viewuser.php?u={$whose}'>" . e($u['username']) . "</a>. {$shape['name']}, {$city}.")))
    . ($mark !== '' ? " {$mark}." : '') . '</p>';
echo "<nav class='tabs' aria-label='Homes'>" . $tab('room', 'The room') . $tab('book', 'Furniture') . $tab('things', 'What you have' . ($mine && $boxed ? ' <small>' . count($boxed) . ' in boxes</small>' : '')) . $tab('address', 'Address') . $tab('people', 'People') . $tab('evening', 'Evenings') . $tab('homes', 'Homes to look at') . '</nav>' . $said;

$stage = $mine ? in_array($see, ['room', 'things', 'book', 'address'], true) : true;
if ($stage) {
    $on = $party !== null && $party['on'];
    $scene = loft_scene($home, $things, $show !== '' ? ['faceSvg' => $utf(souls_face($show, 256))] : ($resident !== null ? ['face' => html_entity_decode(art_face_url($whose))] : loft_deeds($home['userid'])), array_values($people), $on);
    foreach (['club' => 0, 'pet' => 1] as $k => $i) {
        if (isset($scene['deeds']->$k)) {
            $scene['deeds']->$k[$i] = $utf($scene['deeds']->$k[$i]);
        }
    }
    $w = weather_at($home['city']);
    echo "<section class='loft-stage' data-loft='" . e(implode(' ', array_map(fn (string $f): string => ui_file("js/loft/{$f}.js"), ['glass', 'shape', 'things', 'room']))) . "' data-to='" . e($here) . "' data-tk='" . link_token() . "'" . ($mine ? ' data-mine' : '') . ($see !== 'room' && $mine ? ' data-low' : '') . '>'
        . "<div class='loft-view' tabindex='-1'>" . loft_draw($home, $out, $shape['name'] . ', drawn: ' . loft_words($out) . '. Outside it is ' . MCC_LOFT_HOURS[$scene['hour']] . ', ' . e(lcfirst((string)($w['name'] ?? $w['as']))) . '.') . '</div>'
        . "<script type='application/json' class='loft-json'>" . json_encode($scene, JSON_HEX_TAG | JSON_THROW_ON_ERROR) . "</script><div class='loft-bar' hidden></div><p class='sr' aria-live='polite' data-loft-says></p></section>";
}
$look = function () use ($people, $face, $home): string {
    $o = '';
    foreach ($people as [$who, $label, , $place]) {
        $o .= "<li data-person='{$who}'>" . $face($who, 40) . '<span>' . (loft_soul($who) ? "<a href='souls.php?who={$who}'>" : "<a href='viewuser.php?u=" . substr($who, 1) . "'>") . e(mb_convert_encoding($label, 'ISO-8859-1', 'UTF-8')) . '</a>' . ($place === 'host' ? '<small>lives here</small>' : '') . '</span></li>';
    }
    return "<section class='loft-in'><h4>In the room</h4><ul class='loft-people'>{$o}</ul></section>";
};
$booklines = function () use ($db, $home, $mine, $me, $free): string {
    $o = '';
    foreach ($db->all('SELECT `b`.`id`, `b`.`author`, `b`.`text`, `b`.`at`, `u`.`username` FROM `v4_home_book` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`author` WHERE `b`.`home` = ? AND `b`.`gone` = 0 ORDER BY `b`.`id` DESC LIMIT 20', [$home['userid']]) as $b) {
        $o .= '<li><p>' . e($b['text']) . "</p><small><a href='viewuser.php?u={$b['author']}'>" . e($b['username']) . '</a>, ' . date('j M', (int)$b['at']) . '</small>'
            . ($mine ? $free('unsign', "<button class='ghost small'>Tear out</button>", ['line' => (int)$b['id']]) : ((int)$b['author'] !== $me ? $free('report', "<button class='ghost small'>Report</button>", ['line' => (int)$b['id']]) : '')) . '</li>';
    }
    return $o === '' ? "<p class='quiet'>The first page is still blank.</p>" : "<ol class='loft-book'>{$o}</ol>";
};

if (!$mine) {
    // ---- somebody else's
    echo $look();
    if ($show !== '') {
        $sum = 0;
        $rows = '';
        $count = [];
        foreach ($out as $t) {
            $count[$t['kind'] . ':' . $t['col']] = ($count[$t['kind'] . ':' . $t['col']] ?? 0) + 1;
            $sum += loft_book()[$t['kind']]['price'];
        }
        foreach ($count as $k => $n) {
            [$kind, $col] = explode(':', $k);
            $b = loft_book()[$kind];
            $rows .= "<li>" . loft_draw_piece($kind, (int)$col, 56) . '<span><b>' . e($b['name']) . ($n > 1 ? " &times;{$n}" : '') . '</b><small>' . e(ucfirst($b['cols'][(int)$col] ?? '')) . '</small></span>'
                . ($b['price'] > 0 ? "<a href='loft.php?see=book&amp;g={$b['group']}#p-{$kind}'>" . money_formatter($b['price']) . '</a>' : '') . '</li>';
        }
        echo "<section><p class='loft-quote'>&ldquo;" . souls_e($home['line']) . '&rdquo;</p><h4>What stands here</h4><p class=\'quiet\'>' . money_formatter($sum) . " for all of it, without the walls. The prices go to the furniture book.</p><ul class='loft-small'>{$rows}</ul></section>";
    } elseif ($resident !== null) {
        echo "<p class='loft-quote'>&ldquo;" . e((require 'engine/loft/words.php')['first']['plain'][$whose % 4]) . " Mind the cat.&rdquo;</p><p class='quiet'>Residents keep their doors open, and their own counsel.</p>";
    } else {
        if ($party !== null) {
            $in = array_filter($guests, fn (array $g): bool => (int)$g['guest'] === $me);
            echo "<section class='loft-eve'><h4>" . ($party['on'] ? 'There is an evening on' : 'An evening is planned') . '</h4>';
            if (!$party['on']) {
                echo '<p>' . date('l, g:i a', $party['starts']) . '. ' . ($party['list'] === 'latch' ? 'Anybody may come.' : 'By invitation.') . '</p>';
            } elseif (!$in) {
                echo '<p>Until ' . date('g:i a', $party['ends']) . '. ' . MCC_PARTY_POURS[$party['pour']][0] . '. Coming in puts ' . MCC_PARTY_GUEST . '% on your will, once a day.</p>' . $form('come', '<button>Come in</button>');
            } else {
                $did = current($in)['act'];
                $b = '';
                foreach (MCC_PARTY_ACTS as $k => $label) {
                    $b .= "<button class='ghost' name='act' value='{$k}'>{$label}</button>";
                }
                echo '<p>The mood is ' . party_mood($party, $guests, $out, count($souls)) . ' out of 100, and it ends at ' . date('g:i a', $party['ends']) . '.</p>' . ($did === '' ? $form('act', $b, [], 'loft-row') : '');
            }
            $acts = (require 'engine/loft/words.php')['acts'];
            foreach ($guests as $g) {
                echo isset($acts[$g['act']]) ? '<p class=\'quiet\'><b>' . e($g['username']) . '</b> ' . $acts[$g['act']][(int)$g['guest'] % 2] . '.</p>' : '';
            }
            echo '</section>';
        }
        $given = (int)(array_values(array_filter($visitors, fn (array $v): bool => $v['userid'] === $me))[0]['stars'] ?? 0);
        $stars = '';
        for ($i = 1; $i <= 5; $i++) {
            $stars .= "<button class='ghost" . ($i === $given ? ' on' : '') . "' name='stars' value='{$i}'" . ($i === $given ? " aria-pressed='true'" : '') . " aria-label='{$i} out of five'>{$i}</button>";
        }
        $gifts = '';
        foreach (loft_gifts() as $k => $price) {
            $gifts .= "<option value='{$k}'>" . e(loft_name($k)) . ', ' . money_formatter($price) . '</option>';
        }
        echo "<div class='loft-two'><section><h4>What do you make of it?</h4>" . $form('rate', $stars, [], 'loft-row') . "<h4>Leave something</h4>" . $form('leave', "<label class='sr' for='gift'>What to leave</label><span class='row'><select id='gift' name='kind'>{$gifts}</select><button>Leave it</button></span>")
            . "<p class='quiet'>One a day here, " . MCC_LOFT_GIFTS_A_DAY . ' in all. They can keep it, not sell it.</p>' . ($home['name'] !== '' ? $free('report', "<button class='ghost small'>Report the name of this place</button>") : '') . '</section>'
            . '<section><h4>Guest book</h4>' . $form('sign', "<label class='sr' for='line'>Leave a line</label><span class='row'><input type='text' id='line' name='text' maxlength='" . MCC_BOOK_LENGTH . "' autocomplete='off' placeholder='Leave a line' required /><button>Sign</button></span>") . $booklines() . '</section></div>';
    }
} elseif ($see === 'room') {
    // ---- your own: who has been
    $c = $calls[0] ?? null;
    if ($c !== null) {
        $soul = loft_soul($c['who']);
        $line = loft_remark($c['about'], $c['who']);
        echo "<section class='loft-call'>" . $face($c['who'], 72) . '<div><h4>' . ($soul ? "<a href='souls.php?who={$c['who']}'>" . souls_e($c['name']) . '</a>' : "<a href='viewuser.php?u=" . substr($c['who'], 1) . "'>" . e($c['name']) . '</a>') . ($c['here'] ? ' is here' : ($c['answer'] !== '' ? ' came by ' . notify_ago($c['at']) . ' ago' : ' called ' . notify_ago($c['at']) . ' ago, and left a card')) . '</h4>'
            . ($c['granted'] ? '<p>You did as they said. ' . e(ucfirst(loft_the($c['about']))) . ' is what they came to see.</p>' : '') . "<p class='loft-quote'>&ldquo;" . souls_e($line) . '&rdquo;</p>'
            . ($c['gift'] !== '' ? '<p>They brought something: ' . e(lcfirst(loft_name($c['gift']))) . '.</p>' : '');
        if ($c['here']) {
            $b = '';
            foreach (MCC_LOFT_ANSWERS as $k => $a) {
                $b .= "<button class='" . ($k === 'door' ? 'ghost danger' : 'ghost') . "' name='answer' value='{$k}'>{$a[0]}" . ($k === 'drink' ? ' <small>' . money_formatter(days_share(MCC_LOFT_DRINK, (int)$ir['level'])) . '</small>' : '') . '</button>';
            }
            echo $form('answer', $b, ['call' => $c['id']], 'loft-row');
        }
        echo '</div></section>';
    }
    $wish = explode(':', $home['wish']);
    if (isset(loft_book()[$wish[1] ?? '']) && (int)$wish[2] > $now) {
        $b = loft_book()[$wish[1]];
        echo "<p class='note'>" . ui_icon('eye', 18) . ' <span>' . e(array_column($calls, 'name', 'who')[$wish[0]] ?? $db->value('SELECT `name` FROM `v4_loft_calls` WHERE `userid` = ? AND `who` = ? ORDER BY `id` DESC LIMIT 1', [$me, $wish[0]], 'Somebody')) . ' would like to see ' . e(preg_replace('/^the /', 'a ', loft_the($wish[1]))) . " here. <a href='loft.php?see=book&amp;g={$b['group']}#p-{$wish[1]}'>" . money_formatter($b['price']) . '</a>, and they will be back to look before ' . date('l', (int)$wish[2]) . '.</span></p>';
    }
    echo $look();
    if (!$c) {
        echo "<p class='quiet'>Nobody has called yet. They will have seen the lamp.</p>";
    }
    if (count($calls) > 1) {
        echo "<section><h4>Who has been</h4><ul class='loft-been'>";
        foreach (array_slice($calls, 1) as $c) {
            echo '<li>' . $face($c['who'], 36) . '<p><b>' . (loft_soul($c['who']) ? souls_e($c['name']) : e($c['name'])) . '</b> <small>' . notify_ago($c['at']) . ' ago</small><br>&ldquo;' . souls_e(loft_remark($c['about'], $c['who'])) . '&rdquo;</p></li>';
        }
        echo '</ul></section>';
    }
    echo "<p class='quiet'>The house itself, and what it does for you, is <a href='home.php'>Your Place</a>. Nothing that stands up here has any effect but on people.</p>";
} elseif ($see === 'things') {
    // ---- everything you have, without the room
    $undo = count(json_decode($home['undo'], true) ?: []);
    echo "<div class='loft-row'>" . $free('undo', "<button class='ghost'" . ($undo ? '' : ' disabled') . '>Undo the last move</button>') . ($out ? $free('box', "<button class='ghost'>Box everything</button>", ['all' => 1]) : '') . '</div>';
    $where = function (array $t) use ($home, $things): string {
        if ($t['placed'] === 0) {
            return 'In a box';
        }
        $b = loft_book()[$t['kind']];
        $r = loft_rect($t['kind'], $t['x'], $t['y'], $t['turn']);
        $wall = loft_against($home['shape'], $r, $t['turn']);
        $s = ['facing the front', 'facing right', 'facing the windows', 'facing left'][$t['turn']];
        return ($b['layer'] === 'top' && loft_lift($t, $things) > 0 ? 'On a surface, ' : ($b['layer'] === 'ceil' ? 'Hanging, ' : ($wall !== '' ? "Against the {$wall} wall, " : ''))) . ($t['x'] + 1) . ' across, ' . ($t['y'] + 1) . " down, {$s}";
    };
    $t = $things[$thing] ?? null;
    if ($t !== null) {
        $b = loft_book()[$t['kind']];
        $steps = '';
        foreach ($t['placed'] ? ['l' => 'Left', 'r' => 'Right', 'b' => 'Toward the windows', 'f' => 'Toward the front', 't' => 'Turn', 'auto' => 'Find it a place'] : ['auto' => 'Put it out'] as $k => $label) {
            $steps .= "<button class='ghost' name='way' value='{$k}'>{$label}</button>";
        }
        $cols = '';
        foreach ($b['cols'] as $i => $c) {
            $cols .= $i === $t['col'] ? '' : "<button class='ghost' name='col' value='{$i}'><i class='swatch' style='background:" . MCC_LOFT_COLOURS[$c] . "'></i>" . ucfirst($c) . '</button>';
        }
        $turns = '';
        foreach (['The front', 'The right', 'The windows', 'The left'] as $i => $label) {
            $turns .= "<option value='{$i}'" . ($t['turn'] === $i ? ' selected' : '') . ">{$label}</option>";
        }
        $back = loft_resale($t);
        echo "<section class='loft-one' id='one'><span class='loft-pic' data-piece='{$t['kind']}' data-col='{$t['col']}' data-layer='{$b['layer']}' data-cols='" . implode(' ', array_map(fn (string $c): string => MCC_LOFT_COLOURS[$c], $b['cols'])) . "'>" . loft_draw_piece($t['kind'], $t['col'], 132) . '</span><div><h4>' . e($b['name']) . '</h4><p>' . e($b['line']) . "</p><p class='quiet'>" . $where($t) . '.' . ($t['how'] === 'gift' ? ' ' . ($t['by_who'] !== '' ? souls_e(souls_person($t['by_who'])['short'] ?? 'Somebody') : e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$t['by_id']], 'Somebody'))) . ' brought it, ' . date('j F', $t['got']) . '.' : '') . '</p>'
            . $free('step', $steps, ['thing' => $t['id']], 'loft-row')
            . $free('put', "<label>Across <input type='number' name='across' min='1' max='{$shape['w']}' value='" . ($t['x'] + 1) . "' /></label><label>Down <input type='number' name='down' min='1' max='{$shape['d']}' value='" . ($t['y'] + 1) . "' /></label><label>Facing <select name='turn'>{$turns}</select></label><button>Put it there</button>", ['thing' => $t['id']], 'loft-put')
            . "<p class='quiet'>Both count from the left end of the windows.</p>" . ($cols !== '' ? '<h5>Done over in ' . ($b['price'] >= 10 ? 'another colour, ' . money_formatter(intdiv($b['price'], 10)) : 'another colour, for nothing') . '</h5>' . $form('paint', $cols, ['thing' => $t['id']], 'loft-row') : '')
            . "<div class='loft-row'>" . ($t['placed'] ? $free('box', "<button class='ghost'>Put it in a box</button>", ['thing' => $t['id']]) : '') . ($b['yours'] || $t['how'] === 'won' ? '' : $form('sell', "<button class='ghost danger'>" . ($back > 0 ? 'Sell it for ' . money_formatter($back) : 'Throw it out') . '</button>', ['thing' => $t['id']])) . '</div></div></section>';
    }
    foreach (['In the room' => $out, 'In boxes' => $boxed] as $label => $list) {
        echo "<h4>{$label} <small>" . count($list) . '</small></h4>' . ($list ? "<ul class='loft-list'>" : "<p class='quiet'>Nothing.</p>");
        uasort($list, fn (array $a, array $b): int => strcmp(loft_name($a['kind']), loft_name($b['kind'])) ?: $a['id'] <=> $b['id']);
        foreach ($list as $t) {
            echo "<li><a href='loft.php?see=things&amp;thing={$t['id']}#one' data-in" . ($t['id'] === $thing ? " aria-current='true'" : '') . '><b>' . e(loft_name($t['kind'])) . '</b><small>' . $where($t) . '</small></a></li>';
        }
        echo $list ? '</ul>' : '';
    }
    echo "<p class='quiet'>" . count($things) . ' of ' . MCC_LOFT_MOST . ' things, and ' . count($out) . ' of ' . MCC_LOFT_OUT . ' standing about.</p>';
} elseif ($see === 'book') {
    // ---- the furniture book
    $have = array_count_values(array_column($things, 'kind'));
    echo "<nav class='loft-groups' aria-label='Kinds of furniture'>";
    foreach (array_diff_key(MCC_LOFT_GROUPS, ['yours' => 1]) as $k => $label) {
        echo "<a href='loft.php?see=book&amp;g={$k}' data-in" . ($k === $group ? " class='on' aria-current='true'" : '') . ">{$label}</a>";
    }
    echo '</nav>' . ($group === 'won' ? "<p class='quiet'>Nobody can buy these. Each is kept for whoever has done a thing often enough.</p>" : '') . "<ul class='loft-shop'>";
    $counts = $group === 'won' ? progress_all($me) : [];
    $deeds = ['gym' => 'times in the gym', 'bosses' => 'Most Wanted beaten', 'races_won' => 'races won', 'relics' => 'relics found', 'barrels' => 'barrels run', 'heists' => 'heists done'];
    foreach (loft_book() as $k => $b) {
        if ($b['group'] !== $group) {
            continue;
        }
        $n = $have[$k] ?? 0;
        $cols = '';
        foreach ($b['cols'] as $i => $c) {
            $cols .= "<label title='" . ucfirst($c) . "'><input type='radio' name='col' value='{$i}'" . ($i === 0 ? ' checked' : '') . " /><i class='swatch' style='background:" . MCC_LOFT_COLOURS[$c] . "'></i><span class='sr'>" . ucfirst($c) . '</span></label>';
        }
        echo "<li id='p-{$k}'><span class='loft-pic' data-piece='{$k}' data-layer='{$b['layer']}' data-cols='" . implode(' ', array_map(fn (string $c): string => MCC_LOFT_COLOURS[$c], $b['cols'])) . "'>" . loft_draw_piece($k, 0, 120) . '</span><h5>' . e($b['name']) . ($n ? " <span class='tag'>you have " . ($n > 1 ? $n : 'one') . '</span>' : '') . '</h5><p>' . e($b['line']) . '</p>';
        if ($b['won'] !== null) {
            $got = min($b['won'][1], (int)($counts[$b['won'][0]] ?? 0));
            echo '<p class=\'quiet\'>' . number_format($got) . ' of ' . number_format($b['won'][1]) . ' ' . $deeds[$b['won'][0]] . "</p><span class='bar'><i style='--v:" . round(100 * $got / $b['won'][1]) . "%'></i></span>" . (!$n && $got >= $b['won'][1] ? $form('claim', '<button>Have it carried up</button>', ['kind' => $k]) : '');
        } else {
            echo '<small>' . MCC_LOFT_STYLES[$b['style']] . ', ' . $b['w'] / 2 . ' by ' . $b['d'] / 2 . ' m</small>' . $form('buy', (count($b['cols']) > 1 ? "<fieldset class='loft-cols'><legend class='sr'>Colour</legend>{$cols}</fieldset>" : '') . '<button' . ((int)$ir['money'] < $b['price'] ? " class='ghost'" : '') . '>' . money_formatter($b['price']) . '</button>', ['kind' => $k]);
        }
        echo '</li>';
    }
    echo "</ul><p class='quiet'>A piece sells back for " . MCC_LOFT_RESALE . '% of what you paid.</p>';
} elseif ($see === 'address') {
    // ---- the shape of it
    echo "<h4>The door</h4>" . $form('plate', "<label for='plate'>What the place is called</label><input type='text' id='plate' name='name' maxlength='" . MCC_LOFT_NAME . "' value='" . e($home['name']) . "' placeholder='Your rooms' autocomplete='off' /><fieldset class='loft-door'><legend>Who may come up</legend>"
        . implode('', array_map(fn (string $k, array $d): string => "<label><input type='radio' name='door' value='{$k}'" . ($home['door'] === $k ? ' checked' : '') . " /><span><b>{$d[0]}</b><small>{$d[1]}.</small></span></label>", array_keys(MCC_LOFT_DOORS), MCC_LOFT_DOORS)) . '</fieldset><button>Put it on the door</button>', [], 'loft-plate');
    echo "<h4>Shape</h4><ul class='loft-shapes'>";
    foreach (MCC_LOFT_SHAPES as $k => $s) {
        $n = loft_shape_no($k);
        $price = $n > $home['best'] ? loft_shape_price($k, $home['best']) : 0;
        $bare = ['shape' => $k, 'wall' => $s['wall'], 'floor' => $s['floor']] + $home;
        echo '<li' . ($k === $home['shape'] ? " class='on'" : '') . '>' . loft_draw($bare, []) . "<div><h5>{$s['name']}</h5><p>{$s['line']}</p><small>" . $s['w'] / 2 . ' by ' . $s['d'] / 2 . " m, {$s['up']} m up</small></div>"
            . ($k === $home['shape'] ? "<span class='tag gold'>You live here</span>" : $form('move', '<button' . ((int)$ir['money'] < $price ? " class='ghost'" : '') . '>' . ($price > 0 ? money_formatter($price) : 'Move back') . '</button>', ['shape' => $k])) . '</li>';
    }
    echo "</ul><p class='quiet'>You pay the difference from the best place you have had, once. What does not fit goes into boxes.</p>";
    foreach (['wall' => ['Walls', MCC_LOFT_WALLS], 'floor' => ['Floor', MCC_LOFT_FLOORS]] as $what => [$label, $all]) {
        $b = '';
        foreach ($all as $k => [$n, $price, $c]) {
            $price = $shape[$what] === $k ? 0 : $price;
            $b .= $home[$what] === $k ? "<span class='on'><i class='swatch' style='background:{$c}'></i>{$n}<small>now</small></span>" : "<button class='ghost' name='finish' value='{$what}:{$k}'><i class='swatch' style='background:{$c}'></i>{$n}<small>" . ($price > 0 ? money_formatter($price) : 'free') . '</small></button>';
        }
        echo "<h4>{$label}</h4>" . $form('finish', $b, [], 'loft-row loft-finish');
    }
    if ((int)$ir['location'] !== $home['city']) {
        echo "<h4>The view</h4><p>Your windows look out on {$city}, whatever you are doing in " . e(city_name((int)$ir['location'])) . '. Two men with a van will take the lot across.</p>' . $form('carry', '<button>Move it here, ' . money_formatter(days_share(MCC_LOFT_REMOVALS, (int)$ir['level'])) . '</button>');
    }
} elseif ($see === 'people') {
    echo '<p>' . MCC_LOFT_DOORS[$home['door']][0] . ': ' . lcfirst(MCC_LOFT_DOORS[$home['door']][1]) . ". <a href='loft.php?see=address' data-in>Change the door</a></p><div class='loft-two'><section><h4>Keys</h4>"
        . $form('key', "<label class='sr' for='key'>Name</label><span class='row'><input type='text' id='key' name='name' maxlength='32' placeholder='A player&rsquo;s name' autocomplete='off' required /><button>Give a key</button></span>") . "<ul class='loft-people'>";
    foreach (loft_keys($me) as $k) {
        echo "<li><span><a href='viewuser.php?u={$k['guest']}'>" . e($k['username']) . '</a></span>' . $free('unkey', "<button class='ghost small'>Take it back</button>", ['guest' => (int)$k['guest']]) . '</li>';
    }
    echo "</ul><p class='quiet'>A key opens the door whatever it says. Nobody on your <a href='blacklist.php'>black list</a> comes in, key or not.</p><h4>Who has been up</h4>" . ($visitors ? "<ul class='loft-people'>" : "<p class='quiet'>Nobody yet. They find you at loft.php?u={$me}.</p>");
    foreach ($visitors as $v) {
        echo '<li>' . art_face_img($v['userid'], 40) . "<span><a href='viewuser.php?u={$v['userid']}'>" . e($v['name']) . '</a><small>' . ($v['here'] ? 'here now' : notify_ago($v['at']) . ' ago') . ($v['times'] > 1 ? ", {$v['times']} times" : '') . '</small></span></li>';
    }
    echo ($visitors ? '</ul>' : '') . '</section><section><h4>Guest book</h4>' . $booklines() . '</section></div>';
} elseif ($see === 'evening') {
    [$room, $has] = party_room($out);
    if ($party !== null) {
        echo "<section class='loft-eve'><h4>" . ($party['on'] ? 'It is on now' : date('l, g:i a', $party['starts'])) . '</h4><p>' . MCC_PARTY_POURS[$party['pour']][0] . '. ' . ['friends' => 'Friends and gang', 'latch' => 'Anybody', 'shut' => 'Only those with a key'][$party['list']] . '. Until ' . date('g:i a', $party['ends']) . '.</p>';
        if ($party['on']) {
            $acts = (require 'engine/loft/words.php')['acts'];
            echo '<p>The mood is <b>' . party_mood($party, $guests, $out, count($souls)) . '</b> out of 100. ' . ($souls ? souls_e(implode(' and ', array_map(fn (string $s): string => souls_person($s)['short'], $souls))) . ' looked in.' : '') . '</p>';
            foreach ($guests as $g) {
                echo '<p><b>' . e($g['username']) . '</b> ' . (isset($acts[$g['act']]) ? $acts[$g['act']][(int)$g['guest'] % 2] : 'is by the drink') . '.</p>';
            }
        }
        echo '</section>';
    } else {
        $last = $db->row('SELECT * FROM `v4_loft_parties` WHERE `host` = ? ORDER BY `id` DESC LIMIT 1', [$me]);
        if ($last !== null) {
            echo '<p>The last one was on ' . date('l j F', (int)$last['starts']) . ". {$last['came']} came. " . party_word((int)$last['mood']) . '</p>';
        }
        $next = $last === null ? $now : max($now, (int)$last['starts'] + MCC_PARTY_GAP);
        $whens = '';
        foreach ([0, 1, 2, 3, 4, 6, 8, 12, 18, 24, 30, 36, 48] as $in) {
            $whens .= $now + $in * 3600 < $next ? '' : "<option value='{$in}'>" . ($in === 0 ? 'Now' : date('l, g:i a', $now + $in * 3600)) . '</option>';
        }
        if ($whens === '') {
            echo "<p class='note'>" . ui_icon('clock', 18) . ' <span>Three days between evenings. The next can start ' . date('l, g:i a', $next) . '.</span></p>';
        } else {
            $pours = '';
            foreach (MCC_PARTY_POURS as $k => [$n, $part, $mood]) {
                $pours .= "<label><input type='radio' name='pour' value='{$k}'" . ($k === 'bottles' ? ' checked' : '') . " /><span><b>{$n}</b><small>" . money_formatter(days_share($part, (int)$ir['level'])) . ", mood +{$mood}</small></span></label>";
            }
            echo "<section class='loft-eve'><h4>Have people round</h4>" . $form('evening', "<label for='in'>When</label><select id='in' name='in'>{$whens}</select><label for='list'>Who</label><select id='list' name='list'><option value='friends'>Friends, gang and keys</option><option value='latch'>Anybody at all</option><option value='shut'>Only those with a key</option></select><fieldset class='loft-door'><legend>What is poured</legend>{$pours}</fieldset><button class='big'>Send the cards</button>", [], 'loft-plate') . '</section>';
        }
    }
    echo "<div class='loft-two'><section><h4>What the room does</h4><p><b>+{$room}</b> to the mood" . ($has ? ': ' . implode(', ', $has) : '') . '.</p>' . (count($has) < count(MCC_PARTY_MOOD) ? "<p class='quiet'>Missing: " . implode(', ', array_diff(array_keys(MCC_PARTY_MOOD), $has)) . '.</p>' : '') . "</section><section><h4>What it is worth</h4><p>Two hours. Each guest gets " . MCC_PARTY_GUEST . '% of their will when they come in, once a day. When it is over you get ' . MCC_PARTY_EACH . '% of yours for every guest, up to ' . MCC_PARTY_HOST . "%, and all of that if the mood is high.</p><p class='quiet'>New accounts, and those who share a device or an address with you, are welcome and count for nothing.</p></section></div>";
} else {
    // ---- homes to look at
    $sub = $see === 'shows' ? 'shows' : 'homes';
    echo "<nav class='loft-groups' aria-label='Whose'><a href='loft.php?see=homes' data-in" . ($sub === 'homes' ? " class='on' aria-current='true'" : '') . ">Players</a><a href='loft.php?see=shows' data-in" . ($sub === 'shows' ? " class='on' aria-current='true'" : '') . '>People of the city</a></nav>';
    if ($sub === 'shows') {
        echo "<p>They all like to be asked. Look at how they have done it, and what it cost.</p><ul class='loft-front'>";
        foreach (loft_shows() as $who => $s) {
            $p = souls_person($who);
            $list = loft_parse($s[5]);
            $cost = array_sum(array_map(fn (array $t): int => loft_book()[$t['kind']]['price'], $list));
            echo "<li><a href='loft.php?show={$who}'>" . loft_draw(loft_show($who), $list, '', true) . '<b>' . souls_e($s[3]) . '</b><span>' . souls_e($p['name']) . '</span><small>' . MCC_LOFT_SHAPES[$s[0]]['name'] . ', ' . e(city_name((int)$p['city'])) . '. ' . money_formatter($cost) . '</small></a></li>';
        }
        echo '</ul>';
    } else {
        $open = party_open();
        if ($open) {
            echo "<h4>Evenings you can walk in on</h4><ul class='loft-people'>";
            foreach ($open as $p) {
                echo "<li><span><a href='loft.php?u={$p['host']}'>" . e($p['name'] !== '' ? $p['name'] : $p['username'] . "'s rooms") . '</a><small>' . e($p['username']) . ', ' . e(city_name((int)$p['city'])) . '. ' . ($p['on'] ? 'On now, until ' . date('g:i a', $p['ends']) : date('l, g:i a', $p['starts'])) . '</small></span></li>';
            }
            echo '</ul>';
        }
        $page = max(1, min(50, in_int('p', 1, $_GET)));
        $front = loft_front(9, ($page - 1) * 8);
        $more = count($front) > 8;
        $front = array_slice($front, 0, 8);
        $all = [];
        if ($front) {
            foreach ($db->all('SELECT * FROM `v4_loft_things` WHERE `placed` = 1 AND `userid` IN (' . implode(',', array_column($front, 'userid')) . ')') as $t) {
                if (isset(loft_book()[$t['kind']])) {
                    $all[$t['userid']][] = array_map('intval', array_intersect_key($t, ['x' => 1, 'y' => 1, 'turn' => 1, 'col' => 1])) + $t;
                }
            }
        }
        echo '<h4>The best kept homes</h4>' . ($front ? "<ul class='loft-front'>" : "<p class='quiet'>Nobody has left a door on the latch. <a href='loft.php?see=address' data-in>You could be the first</a>, or look at <a href='loft.php?see=shows' data-in>the people of the city</a>.</p>");
        foreach ($front as $i => $f) {
            echo "<li><a href='loft.php?u={$f['userid']}'>" . loft_draw($f, $all[$f['userid']] ?? [], '', true) . '<b>' . e($f['name'] !== '' ? $f['name'] : $f['username'] . "'s rooms") . '</b><span>' . e($f['username']) . '</span><small>' . MCC_LOFT_SHAPES[$f['shape']]['name'] . '. ' . ($f['votes'] > 0 ? number_format($f['stars'] / $f['votes'], 1) . ' out of five, from ' . $f['votes'] : 'Nobody has marked it yet') . '</small></a></li>';
        }
        echo ($front ? '</ul>' : '') . ($page > 1 || $more ? "<nav class='pager' aria-label='Pages'>" . ($page > 1 ? "<a class='btn ghost' href='loft.php?see=homes&amp;p=" . ($page - 1) . "'>Better</a>" : '') . ($more ? "<a class='btn ghost' href='loft.php?see=homes&amp;p=" . ($page + 1) . "'>Further down</a>" : '') . '</nav>' : '');
        $near = $db->all('SELECT `u`.`userid`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`location` = ? ORDER BY `u`.`userid` LIMIT 6', [(int)$ir['location']]);
        if ($near) {
            looks_prime(array_column($near, 'userid'));
            echo "<h4>Neighbours</h4><ul class='loft-people'>";
            foreach ($near as $n) {
                echo '<li>' . art_face_img((int)$n['userid'], 40) . "<span><a href='loft.php?u={$n['userid']}'>" . e($n['username']) . '</a><small>played by the game</small></span></li>';
            }
            echo '</ul>';
        }
    }
}
echo '</div>';
if ($said !== '') {
    echo "<span hidden data-live-now='" . e((string)json_encode(array_diff_key((array)api_live($me), ['notifications' => 1]))) . "'></span>";
}
$h->endpage();
