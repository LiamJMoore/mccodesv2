<?php
declare(strict_types=1);
/**
 * LMCodes: Your Place. The player's house cut open, room by room, and other players' houses to visit (home.php?u=ID).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$whose = in_int('u', $userid, $_GET);
$mine = $whose === $userid;
$said = '';
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['fit', 'upgrade', 'move', 'store', 'sell', 'stash', 'plant', 'pick', 'pour', 'sign', 'unsign'], '', $_POST);
    $kind = in_str('kind', 12, '', $_POST);
    $name = e(MCC_FITTINGS[$kind]['name'] ?? 'That');
    $no = fn (?string $why): string => play_outcome('info', 'Nothing done', (string)$why);
    if (!verify_csrf_code('home', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'sign') {
        $why = hide_sign($userid, $whose, in_str('text', MCC_BOOK_LENGTH, '', $_POST));
        $said = $why === null ? play_outcome('win', 'You signed the book', 'They will know you were here.') : $no($why);
    } elseif ($do === 'unsign') {
        $said = hide_unsign($userid, in_int('line', 0, $_POST)) ? play_outcome('info', 'Torn out', 'That line is gone.') : $no('That line is not in your book.');
    } elseif (!$mine || $do === '') {
        $said = $no('This is not your place.');
    } elseif ($do === 'fit') {
        $why = hide_fit($userid, $kind, in_int('room', 0, $_POST));
        $said = $why === null ? play_outcome('win', "{$name}: fitted", 'The men have gone and only one glass is missing.') : $no($why);
    } elseif ($do === 'upgrade') {
        $from = in_int('from', 0, $_POST);
        $why = hide_upgrade($userid, $kind, $from);
        $said = $why === null ? play_outcome('win', "{$name}: level " . ($from + 1), '', ['money' => -hide_price($kind, $from + 1)]) : $no($why);
    } elseif ($do === 'move') {
        $why = hide_move($userid, $kind, in_int('room', 0, $_POST));
        $said = $why === null ? play_outcome('info', "{$name}: moved", 'Mind the paintwork.') : $no($why);
    } elseif ($do === 'store') {
        $why = hide_store($userid, $kind);
        $said = $why === null ? play_outcome('info', "{$name}: in storage", 'It keeps its level. The room is free.') : $no($why);
    } elseif ($do === 'sell') {
        $got = 0;
        $why = hide_sell($userid, $kind, $got);
        $said = $why === null ? play_outcome('info', "{$name}: sold", 'Half of what you put in.', ['money' => $got]) : $no($why);
    } elseif ($do === 'stash') {
        $in = in_choice('way', ['in', 'out'], 'in', $_POST) === 'in';
        $amount = in_int('amount', 0, $_POST);
        $why = hide_stash($userid, $amount, $in);
        $said = $why === null ? play_outcome('win', $in ? 'Behind the painting' : 'In your pocket', '', ['money' => $in ? -$amount : $amount]) : $no($why);
    } elseif ($do === 'plant') {
        $crop = in_str('crop', 12, '', $_POST);
        $why = hide_plant($userid, $crop);
        $said = $why === null ? play_outcome('win', e(MCC_HIDE_CROPS[$crop]['name']) . ' is in the ground', 'Ready in ' . MCC_HIDE_CROPS[$crop]['hours'] . ' hours.') : $no($why);
    } elseif ($do === 'pick') {
        $got = null;
        $why = hide_pick($userid, $got);
        $said = $why === null ? play_outcome('win', $got['cash'] > 0 ? 'Picked and sold' : 'Picked and brewed', $got['cash'] > 0 ? 'At today\'s price, ' . hide_market($got['crop']) . '%.' : "You feel {$got['will']}% more yourself.", ['money' => $got['cash']]) : $no($why);
    } elseif ($do === 'pour') {
        $got = null;
        $why = hide_pour($userid, $got);
        $said = $why === null ? play_outcome('win', 'It burns going down', '', $got) : $no($why);
    }
}
$p = hide_place($whose);
if ($p === null) {
    page_stop('Nobody lives there', 'The street has no such number.', 'home', 'home.php', 'Your place');
}
$now = time();
$home = $p['home'];
$tk = request_csrf_code('home');
$to = $mine ? 'home.php' : 'home.php?u=' . $whose;
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($to, 'home', $inner, ['do' => $do] + $more, $class, $tk);
$used = count(array_filter($p['fittings'], fn ($f) => $f['room'] > 0));
$stored = array_filter($p['fittings'], fn ($f) => $f['room'] === 0);
$in = [];
foreach ($p['fittings'] as $k => $f) {
    if ($f['room'] > 0) {
        $in[$f['room']] = $k;
    }
}

echo '<h3>' . ($mine ? 'Your Place' : e($p['name']) . '&rsquo;s place') . '</h3>' . ($mine ? estate_tabs('home.php') : '') . $said;
$sum = [];
foreach ($p['fittings'] as $k => $f) {
    foreach (MCC_FITTINGS[$k]['does'] as $what => $n) {
        $sum[$what] = ($sum[$what] ?? 0) + $n * $f['works'];
    }
}
echo "<div class='deed'><p>" . e($p['house']) . ', ' . $used . ' of ' . $p['rooms'] . ' rooms fitted.' . ($mine ? ' It takes fittings up to level ' . $p['max'] . '.' : '') . '</p>'
    . (array_filter($sum) ? hall_effects_html(array_filter($sum)) : '') . "<p><a href='arms.php?wall={$whose}'>" . ($mine ? 'The wall over the fireplace' : 'Look at the wall over the fireplace') . '</a></p>' . (($up = loft_link($whose, $mine)) !== '' ? "<p>{$up}</p>" : '') . '</div>';
if ($p['guest_of'] > 0) {
    $sp = $p['guest_of'];
    echo "<p class='note'>" . ui_icon('key', 18) . ' <span>' . ($mine ? "You are living at <a href='home.php?u={$sp}'>your spouse's place</a>, so it is their fittings that work for you. Yours are here for when you come back." : e($p['name']) . " is living at <a href='home.php?u={$sp}'>their spouse's place</a> for now.") . '</span></p>';
}
if ($mine && $p['packed']) {
    echo "<p class='note'>" . ui_icon('crate', 18) . ' <span>You moved somewhere smaller. Your fittings are in storage, whole. Pick what goes in.</span></p>';
}

// ---- the garden, the safe and the bar have something to do in them
$inside = function (string $k, array $f) use ($userid, $mine, $home, $p, $now, $form): string {
    if (!$mine) {
        return '';
    }
    if ($k === 'garden') {
        $g = hide_garden($home, $f['works'], $now);
        if ($g['crop'] === '') {
            $out = '';
            foreach (MCC_HIDE_CROPS as $key => $c) {
                $price = hide_market($key, $now);
                $out .= "<button class='ghost' name='crop' value='{$key}'><b>{$c['name']}</b><small>{$c['hours']} h, " . ($c['cash'] > 0 ? money_formatter(intdiv($c['cash'] * $f['works'] * $price, 100)) . ' today' : '+' . $c['will'] * $f['works'] . '% will') . '</small></button>';
            }
            return $form('plant', $out, [], 'crops') . '<small>You are paid the price on the day you pick, 70% to 130% of the usual.</small>';
        }
        $c = MCC_HIDE_CROPS[$g['crop']];
        if ($g['left'] > 0) {
            $h = intdiv($g['left'], 3600);
            return "<p><b>{$c['name']}</b>, ready in <time data-left='{$g['left']}' data-reload>" . ($h > 0 ? $h . ':' : '') . sprintf($h > 0 ? '%02d:%02d' : '%d:%02d', intdiv($g['left'] % 3600, 60), $g['left'] % 60) . '</time></p>' . rush_button('garden', 0, $g['left']);
        }
        return $form('pick', '<button>Pick the ' . strtolower($c['name']) . ($g['cash'] > 0 ? ', ' . money_formatter($g['cash']) : ", +{$g['will']}% will") . '</button>')
            . '<small>' . ($g['wilted'] ? 'It has gone over, and is worth half.' : ($g['cash'] > 0 ? 'Today\'s price is ' . hide_market($g['crop'], $now) . '%. ' : '') . 'It keeps for three days.') . '</small>';
    }
    if ($k === 'bar') {
        $wait = (int)$home['poured'] + MCC_HIDE_POUR_WAIT - $now;
        return $wait > 0 ? "<p>Next drink in " . max(1, (int)ceil($wait / 3600)) . ' h</p>' : $form('pour', '<button>Pour one</button>');
    }
    if ($k === 'safe') {
        $holds = intdiv(MCC_HIDE_SAFE_HOLDS[$f['works']] * (100 + patron_extra($userid, 'safe')), 100);
        return '<p><b>' . money_formatter((int)$home['stash']) . '</b> of ' . money_formatter($holds) . "</p><span class='bar'><i style='--v:" . min(100, round((int)$home['stash'] / $holds * 100)) . "%'></i></span>"
            . $form('stash', "<label class='sr' for='stash'>Amount</label><input type='number' id='stash' name='amount' min='1' inputmode='numeric' placeholder='Amount' required /><button class='ghost' name='way' value='in'>Put in</button><button class='ghost' name='way' value='out'>Take out</button>", [], 'stash');
    }
    return '';
};

// ---- what can go in an empty room
$offer = '';
if ($mine) {
    foreach ($stored as $k => $f) {
        $offer .= "<option value='{$k}'>From storage: " . e(MCC_FITTINGS[$k]['name']) . " level {$f['level']}, " . money_formatter(intdiv(hide_worth($k, $f['level']) * MCC_HIDE_REFIT_PERCENT, 100)) . '</option>';
    }
    foreach (MCC_FITTINGS as $k => $d) {
        $offer .= isset($p['fittings'][$k]) ? '' : "<option value='{$k}'>" . e($d['name']) . ', ' . money_formatter(hide_price($k, 1)) . '</option>';
    }
}

// ---- the house, from the top floor down
$floors = ['Ground floor', 'First floor', 'Second floor', 'Third floor'];
$top = intdiv($p['rooms'] + 1, 2);
$at = fn (int $room): string => $floors[intdiv($room - 1, 2)] . ', ' . ($room % 2 ? 'left' : 'right');
echo "<div class='house'><svg class='roof' viewBox='0 0 1000 110' preserveAspectRatio='none' aria-hidden='true'><path d='M20 110L150 22H850L980 110z' fill='#26262B'/><path d='M20 110L150 22H850L980 110' fill='none' stroke='#3B3A3C' stroke-width='3'/><path d='M120 44h760M92 66h816M58 88h884' stroke='#1B1B1F' stroke-width='3'/><path d='M700 40V2h54v38z' fill='#4A2D26'/><path d='M694 2h66v9h-66z' fill='#5E3A30'/></svg>";
for ($fl = $top; $fl >= 1; $fl--) {
    echo "<section class='floor'><h4 class='sr'>{$floors[$fl - 1]}</h4>";
    foreach ([$fl * 2 - 1, $fl * 2] as $room) {
        if ($room > $p['rooms']) {
            $next = hide_next_house($p['will']);
            echo "<div class='room none'><p>" . ($mine ? 'Not your side of the wall.' . ($next > 0 ? " A house with a will bar of {$next} has one more room. <a href='estate.php'>Estate agent</a>" : '') : 'Next door&rsquo;s.') . '</p></div>';
            continue;
        }
        $k = $in[$room] ?? '';
        $f = $k !== '' ? $p['fittings'][$k] : null;
        $g = $k === 'garden' ? hide_garden($home, max(1, $f['works']), $now) : null;
        echo "<article class='room" . ($k === '' ? ' empty' : '') . "' id='room{$room}'><div class='view'>" . hide_room_art($whose, $room, $k, $f['level'] ?? 0, $g['crop'] ?? '', $g !== null && $g['left'] === 0) . "<span class='where'>{$at($room)}</span></div><div class='card'>";
        if ($f === null) {
            echo "<h5>Empty room</h5>" . ($mine ? $form('fit', "<label class='sr' for='fit{$room}'>What goes in here</label><select id='fit{$room}' name='kind'>{$offer}</select><button>Fit it</button>", ['room' => $room], 'fit') : '<p>Boxes, and a bulb.</p>');
        } else {
            $d = MCC_FITTINGS[$k];
            echo '<header><h5>' . e($d['name']) . "</h5><span class='lvl' role='img' aria-label='Level {$f['level']} of " . MCC_HIDE_MAX_LEVEL . "'>";
            for ($i = 1; $i <= MCC_HIDE_MAX_LEVEL; $i++) {
                echo '<i' . ($i <= $f['level'] ? " class='on'" : '') . '></i>';
            }
            echo '</span></header><p>' . e($d['line']) . '</p>';
            if ($f['works'] > 0) {
                echo "<ul class='fx'>";
                foreach (hide_does($k, $f['works']) as [$good, $text]) {
                    echo "<li class='" . ($good ? 'up' : 'dn') . "'><b aria-hidden='true'>" . ($good ? '&#9650;' : '&#9660;') . "</b><span class='sr'>" . ($good ? 'Gain: ' : 'Cost: ') . "</span>{$text}</li>";
                }
                echo '</ul>';
            }
            if ($f['noisy']) {
                echo "<p class='noisy'>" . ui_icon('sound', 16) . ' <span>The ' . strtolower(MCC_FITTINGS[$in[hide_next_door($room)]]['name']) . ' next door is loud. ' . ($f['works'] > 0 ? "This works as level {$f['works']}." : 'This does nothing.') . '</span></p>';
            }
            echo ($do_here = $inside($k, $f)) !== '' ? "<div class='inside'>{$do_here}</div>" : '';
            if ($mine) {
                $rooms = '';
                for ($i = 1; $i <= $p['rooms']; $i++) {
                    $rooms .= $i === $room ? '' : "<option value='{$i}'>{$at($i)}" . (isset($in[$i]) ? ' (swap)' : '') . '</option>';
                }
                echo "<details id='change-{$k}'><summary>Change</summary><div>"
                    . ($f['level'] >= MCC_HIDE_MAX_LEVEL ? '<p>As good as it gets.</p>' : ($f['level'] >= $p['max'] ? "<p>This house stops at level {$p['max']}. A bigger one goes further.</p>"
                        : $form('upgrade', '<button>Level ' . ($f['level'] + 1) . ', ' . money_formatter(hide_price($k, $f['level'] + 1)) . '</button><small>' . e(implode(', ', array_column(hide_does($k, $f['level'] + 1), 1))) . '</small>', ['kind' => $k, 'from' => $f['level']])))
                    . $form('move', "<label class='sr' for='move-{$k}'>Move to</label><select id='move-{$k}' name='room'>{$rooms}</select><button class='ghost'>Move</button>", ['kind' => $k], 'fit')
                    . "<div class='pair'>" . $form('store', "<button class='ghost'>Put in storage</button>", ['kind' => $k])
                    . $form('sell', "<button class='ghost'>Sell, " . money_formatter(intdiv(hide_worth($k, $f['level']) * MCC_HIDE_RESALE_PERCENT, 100)) . '</button>', ['kind' => $k]) . '</div></div></details>';
            }
        }
        echo '</div></article>';
    }
    echo '</section>';
}
echo "<div class='street' aria-hidden='true'></div></div>";

if ($mine) {
    if ($stored) {
        echo "<section class='storage'><h4>In storage</h4><ul>";
        foreach ($stored as $k => $f) {
            echo '<li>' . ui_icon('crate', 26) . '<div><b>' . e(MCC_FITTINGS[$k]['name']) . "</b><small>Level {$f['level']}. " . money_formatter(intdiv(hide_worth($k, $f['level']) * MCC_HIDE_REFIT_PERCENT, 100)) . ' to fit it again.</small></div>'
                . ($k === 'safe' && (int)$home['stash'] > 0 ? $form('stash', "<button class='ghost' name='way' value='out'>Take out " . money_formatter((int)$home['stash']) . '</button>', ['amount' => (int)$home['stash']])
                    : $form('sell', "<button class='ghost'>Sell, " . money_formatter(intdiv(hide_worth($k, $f['level']) * MCC_HIDE_RESALE_PERCENT, 100)) . '</button>', ['kind' => $k])) . '</li>';
        }
        echo '</ul></section>';
    }
    echo "<details id='catalogue' class='catalogue'><summary>What each fitting does</summary><div class='scroll'><table class='table'><tr><th>Fitting</th><th>Each level</th><th>Noise</th><th>Level 1</th></tr>";
    foreach (MCC_FITTINGS as $k => $d) {
        echo '<tr><td><b>' . e($d['name']) . '</b></td><td>' . match ($k) { 'safe' => 'Holds $25,000, doubling each level', 'garden' => 'One more bed: about $1,250 a crop', 'bar' => '+' . MCC_HIDE_POUR_BRAVE . '% brave from a daily drink, always -' . MCC_HIDE_POUR_WILL . '% will', default => e(implode(', ', array_column(hide_does($k, 1), 1))) }
            . '</td><td>' . ['loud' => 'Loud', 'quiet' => 'Quiet', '' => 'Neither'][$d['noise']] . '</td><td>' . money_formatter(hide_price($k, 1)) . '</td></tr>';
    }
    echo "</table></div></details><section class='rules'><div><h5>Thin walls</h5><p>Two rooms share a floor. Put a quiet fitting beside a loud one and it works a level lower. Moving things around is free.</p></div>
<div><h5>If you move house</h5><p>Somewhere bigger, and everything comes with you. Somewhere smaller, and it all goes into storage: nothing is lost, but it does nothing until you fit it again, for " . MCC_HIDE_REFIT_PERCENT . "% of what you put into it. Money in the safe is yours either way. The house price is refunded by the estate agent; fittings are not part of it.</p></div>
<div><h5>If you live together</h5><p>Fittings work for whoever sleeps there. Move in with your spouse and theirs work for you.</p></div></section>";
}

echo function_exists('score_wall_html') ? score_wall_html($whose, $mine) : '';      // stolen things on the wall (engine/mods/ScoreArt.php)
echo secret_shelf($whose);
echo photos_wall($whose, $mine);

// ---- the guest book
$book = $db->all('SELECT `b`.`id`, `b`.`author`, `b`.`text`, `b`.`at`, `u`.`username` FROM `v4_home_book` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`author` WHERE `b`.`home` = ? AND `b`.`gone` = 0 ORDER BY `b`.`id` DESC LIMIT 30', [$whose]);
echo "<section class='book'><h4>Guest book</h4>";
if (!$mine) {
    echo $form('sign', "<label for='line'>Leave a line</label><span class='row'><input type='text' id='line' name='text' maxlength='" . MCC_BOOK_LENGTH . "' autocomplete='off' required /><button>Sign</button></span>");
}
if ($book) {
    echo '<ol>';
    foreach ($book as $b) {
        echo '<li><p>' . e($b['text']) . "</p><small><a href='viewuser.php?u={$b['author']}'>" . e($b['username']) . '</a>, ' . date('j M', (int)$b['at']) . '</small>'
            . ($mine ? $form('unsign', "<button class='tear' aria-label='Tear out this line'>Tear out</button>", ['line' => (int)$b['id']]) : '') . '</li>';
    }
    echo '</ol>';
} else {
    echo '<p>' . ($mine ? 'Nobody has signed it yet. They find your place at home.php?u=' . $userid . '.' : 'The first page is still blank.') . '</p>';
}
echo '</section>';
if ($said !== '') {
    echo "<span hidden data-live-now='" . e((string)json_encode(array_diff_key((array)api_live($userid), ['notifications' => 1]))) . "'></span>";
}
echo $mine ? "<p class='quiet'>Over the fireplace: <a href='family.php'>the family tree</a>.</p>" : '';
$h->endpage();
