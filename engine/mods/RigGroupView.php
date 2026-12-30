<?php
declare(strict_types=1);

/** LMCodes: the group (RigGroup.php) as a page: the picture, what tomorrow brings, the board, what there is to build. group_tab() is a tab of business.php; the rest is for other pages. */

/** Money in few letters: $143m, $1.02bn. */
function group_short(int $n): string
{
    $a = abs($n);
    return ($n < 0 ? '&minus;' : '') . ($a >= 999500000 ? '$' . rtrim(rtrim(number_format($a / 1000000000, 2), '0'), '.') . 'bn' : ($a >= 1000000 ? '$' . rtrim(rtrim(number_format($a / 1000000, $a < 20000000 ? 1 : 0), '0'), '.') . 'm' : money_formatter($a)));
}

function group_stars_html(array $g): string
{
    $n = group_stars($g);
    $o = '';
    for ($i = 1; $i <= count(MCC_GROUP_STARS); $i++) {
        $o .= "<path class='" . ($i <= $n ? 'on' : 'off') . "' transform='translate(" . ($i * 22 - 11) . " 11)' d='M0 -9L2.6 -3L9 -2.6L4 1.500L5.700 8L0 4.500L-5.700 8L-4 1.500L-9 -2.6L-2.6 -3z'/>";
    }
    return "<svg class='g-stars' viewBox='0 0 220 22' role='img' aria-label='{$n} stars of " . count(MCC_GROUP_STARS) . "'>{$o}</svg>";
}

/** A line about it for whoever looks at the company or its owner. Plain text; '' for a company that is not one. */
function group_line(array $f): string
{
    $g = group_of($f);
    return $g === null ? '' : group_stars($g) . '-star company, ' . $g['n'] . ((int)$g['n'] === 1 ? ' platform, ' : ' platforms, ') . number_format(group_crew($g) + count(array_filter($g['seats'], fn (array $s): bool => (int)$s['id'] > 0))) . ' people';
}

/** The fleet: a platform for each there is, the shore with what has been built on it, ships and a helicopter. */
function group_scene(array $f, string $sky, string $phase): string
{
    $g = group_of($f);
    $r = art_random((int)$f['id'] * 77 + 5);
    $up = fn (string $k): int => (int)($g['up'][$k] ?? 0);
    $lit = $phase !== 'day';
    $o = fa_back($phase, $sky, $r, true);
    // the shore: head office, refinery, wind
    $o .= fa_p('M800 158Q716 150 668 172Q610 186 590 204Q650 214 800 210z', $lit ? '#17191F' : '#4B4638');
    for ($i = 0; $i < $up('power'); $i++) {
        $x = 786 - $i * 19;
        $o .= fa_l("M{$x} 160V112", '#D8D0BC', 2) . fa_l("M{$x} 112l0 -15M{$x} 112l13 8M{$x} 112l-13 8", '#D8D0BC', 2.5);
    }
    $h = 26 + 15 * $up('tower');
    $o .= fa_r(700, 166 - $h, 26, $h, '#2A2F3A') . fa_windows(704, 171 - $h, 3, max(1, intdiv($h, 11)), [4, 5, 7, 10], $r, $lit ? 80 : 30) . fa_r(698, 163 - $h, 30, 3, '#C9A24A');
    for ($i = 0; $i < $up('refine'); $i++) {
        $x = 684 - $i * 15;
        $o .= fa_r($x, 146 - ($i % 2) * 14, 8, 32 + ($i % 2) * 14, '#8F948F') . ($i % 2 ? fa_p('M' . ($x + 4) . ' 131q-7 -9 0 -18q7 9 0 18z', '#F0A63C', " class='flame'") : fa_c($x + 4, 142, 6, '#B7B3A5'));
    }
    if ($up('pipe') > 0) {
        $o .= fa_l('M616 200Q420 236 60 214', '#C9702E', 1 + $up('pipe') * 0.6, " opacity='.8'");
    }
    // the platforms, the far ones first and smaller
    $n = (int)$g['n'];
    for ($i = $n - 1; $i >= 0; $i--) {
        $row = intdiv($i, 7);
        $s = [1.0, 0.72, 0.5][$row];
        $x = [44, 78, 40][$row] + ($i % 7) * [94, 78, 76][$row] + $r(-6, 6);
        $y = [262, 212, 184][$row];
        $o .= "<g transform='translate({$x} {$y}) scale({$s})'>" . fa_l('M-24 -34L-30 14M24 -34L30 14M-8 -34V12M8 -34V12M-27 -10L8 -30M27 -10L-8 -30', '#17191F', 7) . fa_l('M-24 -34L-30 14M24 -34L30 14M-8 -34V12M8 -34V12', '#C9702E', 3.5)
            . fa_r(-36, -42, 72, 9, '#2A2D33') . fa_r(-36, -45, 72, 3, '#C9A24A') . fa_r(-32, -62, 24, 17, $i % 2 ? '#8F948F' : '#B7B3A5') . fa_windows(-29, -58, 3, 1, [4, 5, 7, 9], $r, $lit ? 90 : 20)
            . ($up('quarters') > 0 ? fa_r(-32, -62 - 5 * $up('quarters'), 20, 5 * $up('quarters'), '#D8D0BC') : '') . fa_l('M-2 -45L6 -96L14 -45M1 -62h10M3 -78h6', '#C9702E', 3) . fa_c(6, -98, 2.6, '#EF6A62')
            . fa_l('M36 -42l18 -18', '#5C564C', 3) . fa_p('M54 -60q-7 -9 1 -20q9 9 -1 20z', '#F0A63C', " class='flame'") . fa_r(-34, 12, 68, 2, '#C9D6DA', " opacity='.35'") . '</g>';
    }
    if ($n > 0 && $sky !== 'storm') {
        $o .= "<g transform='translate(" . (520 + $r(0, 90)) . " 288)'>" . fa_p('M0 -18H140L130 4H12z', '#2A2F3A') . fa_r(0, -21, 140, 4, '#8A3A36') . fa_r(14, -42, 26, 21, '#D8D0BC') . fa_r(20, -56, 9, 14, '#8A3A36') . '</g>';
    }
    if ($up('choppers') > 0) {
        for ($i = 0; $i < min(3, $up('choppers')); $i++) {
            $o .= "<g transform='translate(" . (150 + $i * 190) . ' ' . (60 + $i % 2 * 22) . ")'>" . fa_p('M-16 0q2 -10 16 -10q12 0 14 8l22 -3v4l-24 6q-20 6 -28 -5z', '#C9A24A') . fa_l('M-20 -13H20M0 -13v4', '#D8D0BC', 2) . '</g>';
        }
    }
    if ($n === 0) {
        $o .= fa_t(300, 236, 'No platforms yet', 20, '#F2CF6B');
    }
    return "<svg class='firm-scene g-scene' viewBox='0 0 800 300' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($f['name']) . ", {$n} platforms at sea'>{$o}" . fa_weather($sky, $r) . '</svg>';
}

/** What a rig could be, for one that is not a group yet. */
function group_pitch(array $c): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $full = ['n' => MCC_GROUP_MOST, 'up' => array_fill_keys(array_keys(MCC_GROUP_UPS), 5), 'xp' => 620, 'seats' => array_fill_keys(array_keys(MCC_GROUP_SEATS), ['id' => 1, 'skill' => 85, 'wage' => 12000])] + group_new();
    $most = group_sum($full, group_crew($full), 0);
    return "<section class='ask'><h4>Stop running it yourself</h4><p>Turn the rig into a group. A chief executive, a chief operating officer and five directors, all hired from the residents, run everything. You add platforms, up to " . MCC_GROUP_MOST . ', and up to ' . number_format(group_crew($full)) . ' residents work on them. All built and well run it makes about ' . group_short($most['net'] * 7) . ' a week, and it goes to your bank by itself every night.</p>'
        . ($owner ? $form("<button class='big'>Sign the papers, " . money_formatter(MCC_GROUP_PRICE) . '</button>', ['do' => 'g-found']) . '<p>Out of the till first, then your pocket, then your bank.</p>' : '<p>That is for the owner to decide.</p>') . '</section>';
}

function group_tab(array $c): string
{
    global $db;
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $g = group_of($f);
    if ($g === null) {
        return group_pitch($c);
    }
    $id = $f['id'];
    $crew = group_crew($g);
    $own = min($crew, group_hands($f));
    $day = group_sum($g, $own, $crew - $own);
    $led = group_led($f);
    $stars = group_stars($g);
    $next = MCC_GROUP_STARS[$stars] ?? null;
    $means = $owner ? group_means($f) : 0;
    $left = group_left($g);
    $board = array_filter($g['seats'], fn (array $s): bool => (int)$s['id'] > 0);
    $empty = count(MCC_GROUP_SEATS) - count($board);
    $o = "<div class='g-top'><div><b>{$stars}-star company</b>" . group_stars_html($g) . '<small>' . ($next === null ? 'As good as they come.' : 'Next star: ' . number_format($next - (int)$g['xp']) . ' more points. One for every ' . group_short(MCC_GROUP_POINT) . ' put in or made.') . ' Each star is ' . MCC_GROUP_STAR . "% more of everything.</small></div></div>
<dl class='facts g-facts'><div><dt>a week, as it stands</dt><dd>" . group_short($day['net'] * 7) . '</dd></div><div><dt>a day</dt><dd>' . group_short($day['net']) . '</dd></div><div><dt>platforms</dt><dd>' . $g['n'] . '<small> of ' . MCC_GROUP_MOST . '</small></dd></div><div><dt>people</dt><dd>' . number_format($crew + count($board)) . '</dd></div>' . ((int)$g['life'] !== 0 ? '<div><dt>made so far</dt><dd>' . group_short((int)$g['life']) . '</dd></div>' : '') . '</dl>';
    if ((int)$g['n'] > 0 && $day['net'] > 0) {                            // the day is paid whole when it ends: this is how much of it has gone by
        $ends = firm_midnight(firm_today());
        $o .= "<div class='g-day'><b>" . group_short((int)($day['net'] * max(0, min(1, 1 - ($ends - time()) / 86400)))) . '</b> earned today so far, about. ' . ((int)$g['split'] > 0 ? 'Paid into your bank' : 'Counted') . ' at midnight, in ' . clock_left($ends - time()) . ".<span class='g-bar'><i style='width:" . (int)(100 * max(0, min(1, 1 - ($ends - time()) / 86400))) . "%'></i></span></div>";
    }
    // the one thing to do next
    if (!$led) {
        $o .= "<section class='ask'><h4>Nobody is in charge</h4><p>Without a chief executive it makes half of what it could, and the old rig waits for you.</p>" . ($owner ? $form("<button class='big'>Hire the whole board for me</button>", ['do' => 'g-board']) . '<p>The best residents who are free today. Or choose them one by one below.</p>' : '') . '</section>';
    } else {
        $l = $g['last'];
        $o .= "<div class='g-ceo'>" . art_face_img((int)$g['seats']['ceo']['id'], 56) . '<p><b>' . e($g['seats']['ceo']['name']) . '</b>, chief executive: &ldquo;' . ($l === null ? 'I have the keys. Your first money comes at midnight, and every midnight after it.' : 'We made ' . group_short((int)$l['net']) . ' on ' . firm_date((int)$l['day'], 'l') . '. ' . ($l['paid'] > 0 ? group_short((int)$l['paid']) . ' of it is in ' . (!$owner ? 'the owner&#39;s hands' : (($l['bank'] ?? true) ? "<a href='bank.php'>your bank</a>" : 'your pocket')) . '.' : 'It is all in the company.')
            . ($l['bad'] > 0 ? ' Something broke, and it is mended.' : '') . ($l['grew'] ? ' We built ' . e(implode(', ', $l['grew'])) . '.' : '')) . ((int)$g['n'] === 0 ? ' I could do with a platform.' : '') . ' You need not do anything.&rdquo;</p></div>';
    }
    if ($owner && $left > 0) {
        $o .= "<section class='g-buy'><h4>Build</h4><p class='quiet'>You can spend " . group_short($means) . ': the till, then your pocket, then your bank.</p>';
        $p = group_rig_price((int)$g['n']);
        $o .= "<div class='row'><div><b>" . ($means >= $left ? 'All of it, now' : 'As much as the money goes round for') . '</b><small>Every platform and every upgrade that is left: ' . money_formatter($left) . '.</small></div>' . $form("<button class='big'>" . ($means >= $left ? 'Build it all' : 'Build what I can') . '</button>', ['do' => 'g-all']) . '</div>';
        if ($p !== null) {
            $o .= "<div class='row'><div><b>Another platform</b><small>" . money_formatter($p) . ', and ' . group_short(MCC_GROUP_RIG[1]) . ' more for each after it. ' . intdiv($crew ?: MCC_GROUP_CREW[0], max(1, (int)$g['n'])) . " people work on each.</small></div><div class='acts'>" . $form('<button>One</button>', ['do' => 'g-rigs', 'n' => 1]) . ((int)$g['n'] <= MCC_GROUP_MOST - 5 ? $form("<button class='ghost'>Five</button>", ['do' => 'g-rigs', 'n' => 5]) : '') . '</div></div>';
        }
        $o .= '</section>';
    }
    // upgrades
    $o .= "<section><h4>Upgrades</h4><ul class='g-ups'>";
    foreach (MCC_GROUP_UPS as $key => [$name, $what, $per, $of]) {
        $at = (int)($g['up'][$key] ?? 0);
        $cost = group_up_price($g, $key);
        $does = ['made' => "{$per}% more made", 'storm' => "{$per}% less lost to storms", 'wage' => "{$per}% off the crews&#39; wages", 'run' => "{$per}% off running costs", 'bad' => "{$per}% off what goes wrong", 'board' => "{$per}% more from the board"][$of];
        $o .= "<li><div><b>{$name}</b><small>{$what}. {$does} a level.</small><span class='g-lv' role='img' aria-label='Level {$at} of 5'>" . str_repeat('<i class="on"></i>', $at) . str_repeat('<i></i>', 5 - $at) . '</span></div>'
            . ($cost === null ? "<span class='tag good'>Finished</span>" : ($owner ? "<div class='acts'>" . $form("<button class='" . ($means >= $cost ? '' : 'ghost') . "'>" . group_short($cost) . '</button>', ['do' => 'g-up', 'k' => $key, 'n' => 1]) . ($at < 4 ? $form("<button class='ghost'>To the top, " . group_short(array_sum(array_slice(MCC_GROUP_STEPS, $at))) . '</button>', ['do' => 'g-up', 'k' => $key, 'n' => 5]) : '') . '</div>' : '<span></span>')) . '</li>';
    }
    $o .= '</ul></section>';
    // the board
    $see = in_choice('seat', array_keys(MCC_GROUP_SEATS), '', $_GET);
    $o .= "<section id='board'><h4>The board</h4>" . ($owner && $led && $empty > 0 ? "<div class='row'><div><b>" . ($empty === 1 ? 'One empty chair' : "{$empty} empty chairs") . '</b><small>Filled with the best who are free today.</small></div>' . $form('<button>Fill them</button>', ['do' => 'g-board']) . '</div>' : '') . "<ul class='g-board'>";
    foreach (MCC_GROUP_SEATS as $seat => [$title, $what, , $worth]) {
        $s = $board[$seat] ?? null;
        $o .= "<li id='s-{$seat}'>" . ($s === null ? "<span class='g-none'>" . ui_icon('user', 26) . '</span>' : art_face_img((int)$s['id'], 48)) . "<div><b>{$title}</b><small>" . ($s === null ? "{$what}. Nobody yet." : "<a href='viewuser.php?u={$s['id']}'>" . e($s['name']) . "</a>, {$s['skill']} of 100. " . money_formatter((int)$s['wage']) . ' a day.') . '</small></div>'
            . ($owner && $see !== $seat ? "<div class='acts'><a class='btn ghost' href='business.php?f={$id}&amp;t=group&amp;seat={$seat}#s-{$seat}'>" . ($s === null ? 'See who' : 'Change') . '</a></div>' : '<span></span>');
        if ($owner && $see === $seat) {
            $o .= "<ul class='g-people'>";
            foreach (group_people($g, $seat) as $p) {
                $o .= '<li>' . art_face_img($p['id'], 40) . "<div><a href='viewuser.php?u={$p['id']}'><b>" . e(resident_plain($p['name'])) . "</b></a><small>Level {$p['level']}. {$p['skill']} of 100 at this. " . money_formatter($p['wage']) . ' a day</small></div>' . $form('<button>Hire for ' . group_short($p['fee']) . '</button>', ['do' => 'g-hire', 'k' => $seat, 'n' => $p['id'], 'x' => $p['fee']]) . '</li>';
            }
            $o .= '</ul>' . ($s !== null ? $form("<button class='danger'>Show " . e($s['name']) . ' out</button>', ['do' => 'g-fire', 'k' => $seat]) : '');
        }
        $o .= '</li>';
    }
    $o .= "</ul><p class='quiet'>They are residents of Harrow Cross, and the money you pay is theirs. Anybody who leaves is replaced the same night. Others are free tomorrow.</p></section>";
    // the crews
    $faces = $db->all('SELECT `h`.`userid`, `u`.`username` FROM `v4_resident_hands` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`firm` = ? AND `h`.`wage` = ? ORDER BY `h`.`userid` LIMIT 12', [$id, MCC_GROUP_WAGE]);
    $o .= '<section><h4>The crews</h4><p>' . number_format($own) . ' residents work on your platforms' . ($crew > $own ? ', and an agency sends ' . number_format($crew - $own) . ' more at twice the wage until others are free' : '') . '. They are taken on by themselves when you build.</p>';
    if ($faces) {
        $o .= "<p class='g-faces'>";
        foreach ($faces as $u) {
            $o .= "<a href='viewuser.php?u={$u['userid']}' title='" . e(resident_plain((string)$u['username'])) . "'>" . art_face_img((int)$u['userid'], 40) . '</a>';
        }
        $o .= ($own > count($faces) ? '<span>and ' . number_format($own - count($faces)) . ' more</span>' : '') . '</p>';
    }
    $o .= '</section>';
    // where it goes
    $opts = array_map(fn (int $n): array => [$n, ['100' => 'All of it to my bank', '0' => 'All of it into growing'][$n] ?? "{$n}% to my bank, the rest into growing", false], MCC_GROUP_SPLIT);
    $o .= "<section><h4>The profit</h4><p class='quiet'>Every night, by itself." . ((int)$g['kit'] > 0 && (int)$g['split'] < 100 ? ' The board has ' . group_short((int)$g['kit']) . ' put by to build with.' : '') . '</p>' . ($owner ? $form('<label>Where it goes ' . fv_select('n', $opts, (int)$g['split'], 'Where the profit goes') . "</label><button class='ghost'>Save</button>", ['do' => 'g-split'], 'inline') : '');
    $line = fn (string $t, int $n): string => "<tr><td>{$t}</td><td>" . ($n < 0 ? '&minus;' : '') . money_formatter(abs($n)) . '</td></tr>';
    return $o . "<div class='scroll'><table class='table ledger'><tr><th>An ordinary day, as it stands</th><th></th></tr>" . $line('Oil and petrol sold', $day['sales']) . $line('Wages', -$day['hands']) . $line('Running it', -$day['running']) . $line('Rent and licences', -$day['fees']) . $line('Upkeep', -$day['upkeep']) . str_replace('<tr>', "<tr class='sum'>", $line('Profit', $day['net'])) . '</table></div></section>';
}
