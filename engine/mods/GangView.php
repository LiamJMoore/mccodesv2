<?php
declare(strict_types=1);

/**
 * The rooms of yourgang.php that came with the headquarters: home, the building, the armoury, war, the ladder, ranks and
 * the emblem. The page itself has the frame, the orders and the older rooms, and yg_form(), which these use.
 *
 * $y is what the page has read already, so that no room asks again: 'gang', 'role', 'powers', 'members', 'wars',
 * 'board' (gang_board() for this week) and 'level' (gang_level()).
 */

/** A bar, with its figures in words for anybody who cannot see it. */
function yg_bar(int $have, int $of, string $label): string
{
    $v = $of > 0 ? min(100, (int)floor(100 * $have / $of)) : 0;
    return "<span class='bar' role='img' aria-label='" . $label . "'><i style='--v:{$v}%'></i></span>";
}

function yg_plural(int $n, string $one, string $many): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : $many);
}

/* ---- home ---- */

function yg_home(array $y): void
{
    global $db, $userid;
    [$g, $members, $wars] = [$y['gang'], $y['members'], $y['wars']];
    $gid = (int)$g['gangID'];
    $rooms = hq_rooms($gid);
    $works = $g['room'] !== null ? $g : null;
    $here = array_map(fn (array $m): int => (int)$m['userid'], array_values(array_filter($members, 'yg_is_here')));
    $built = count(array_filter($rooms));
    echo yh_strip($y) . "<div class='yg-front'><figure class='yg-house'>" . hq_building($g, $rooms, $works, $here, 'yourgang.php?action=building&amp;room=') . '</figure><div>';
    $roll = gang_roll($gid);
    if ($roll !== null && $roll['count'] > 0) {
        echo yg_roll($roll);
    }
    $goal = gang_goal($g, count($members), $y['board']);
    echo "<section class='yg-goal'><h4>This week</h4><p>" . $goal['text'] . '. ' . number_format($goal['have']) . ' so far.</p>' . yg_bar($goal['have'], (int)$goal['target'], number_format($goal['have']) . ' of ' . number_format((int)$goal['target']))
        . '<p class="quiet">' . ((int)$goal['paid'] === 1 ? money_formatter((int)$goal['money']) . ' is in the vault for it. A new one on Monday.' : money_formatter((int)$goal['money']) . ' to the vault when it is done.') . '</p></section>';
    $mine = $y['board'][$userid] ?? ['points' => 0, 'did' => []];
    $did = [];
    foreach (array_slice($mine['did'], 0, 3, true) as $stat => $n) {
        $did[] = $n === 1 ? '1 ' . MCC_GANG_DEEDS[$stat][2] : yg_plural($n, MCC_GANG_DEEDS[$stat][2], MCC_GANG_DEEDS[$stat][3]);
    }
    echo "<section><h4>What you have brought</h4><p><b class='yg-big'>{$mine['points']}</b> of the gang's " . number_format(array_sum(array_column($y['board'], 'points'))) . ' points this week' . ($did ? ': ' . implode(', ', $did) : '. Crimes, missions, the gym, fights: it all counts') . ".</p><p><a href='yourgang.php?action=members'>Who did what</a></p></section>";
    if ($works !== null) {
        echo '<section><h4>The builders are in</h4>' . yg_works($works) . '</section>';
    } elseif ($built === 0) {
        echo '<section><h4>An empty house</h4><p>Eight rooms and room for ' . hq_space($y['level'][0]) . ' levels between them. ' . (gang_can($y['powers'], 'build') ? 'Which comes first is up to you.' : 'Somebody with the say has to pick the first.') . "</p><p><a class='btn' href='yourgang.php?action=building'>Look at the rooms</a></p></section>";
    }
    echo '</div></div>';
    $words = gang_text($g['gangAMENT']);
    echo "<div class='yg-home'><div><section class='yg-note'><h4>On the wall</h4><p>" . ($words !== '' ? $words : "<span class='quiet'>Nobody has pinned anything up.</span>") . '</p></section>
<h4>Lately</h4>' . yg_events(gang_events($gid, 10)) . "<p><a href='yourgang.php?action=log'>The whole log</a></p></div><aside><h4>In charge</h4><ul class='yg-boss'>";
    $by_id = array_column($members, null, 'userid');
    foreach (['gangPRESIDENT' => 'President', 'gangVICEPRES' => 'Vice-president'] as $column => $word) {
        $who = $column === 'gangVICEPRES' && (int)$g[$column] === (int)$g['gangPRESIDENT'] ? null : ($by_id[(int)$g[$column]] ?? null);
        echo '<li>' . ($who !== null ? art_face_img((int)$who['userid'], 44) . '<span>' . gang_player_link((int)$who['userid'], $who['username']) . "<small>{$word}</small></span>" : "<span>Nobody<small>{$word}</small></span>") . '</li>';
    }
    echo '</ul><h4>War</h4>';
    foreach (array_slice($wars, 0, 4) as $w) {
        echo "<p class='yg-line'>" . gang_crest((int)$w['them']['gangID'], gang_plain($w['them']['gangNAME']), '', 28) . '<span>With ' . gang_link($w['them']) . ", {$w['score']} to {$w['against']}</span></p>";
    }
    echo $wars ? "<p><a href='yourgang.php?action=warview'>The war room</a></p>" : "<p class='quiet'>None. Enjoy it.</p>";
    echo '<h4>The next operation</h4>' . yg_op_line($g);
    $held = array_map(fn (array $c): string => e($c['cityname']), $db->all('SELECT `c`.`cityname` FROM `v3_turf` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE `t`.`week` = ? AND `t`.`gang` = ? AND `t`.`points` >= ?
        AND NOT EXISTS (SELECT 1 FROM `v3_turf` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`week` = `t`.`week` AND `x`.`city` = `t`.`city` AND (`x`.`points` > `t`.`points` OR `x`.`points` = `t`.`points` AND `x`.`gang` < `t`.`gang`)) ORDER BY `c`.`cityminlevel`', [turf_week(), $gid, MCC_TURF_MIN_POINTS]));
    echo '<h4>Cities you hold</h4><p>' . ($held ? implode(', ', $held) : "<span class='quiet'>None this week.</span>") . " <a href='turf.php'>Territory</a></p></aside></div>";
}

/** The roll that is on, with its clock. */
function yg_roll(array $r, bool $more = true): string
{
    return "<section class='yg-roll'><h4>On a roll</h4><p><b class='yg-big'>{$r['count']}</b> in a row. " . gang_clock($r['until']) . ' to make it ' . ($r['count'] + 1) . '.</p>'
        . ($r['next'] !== null ? '<p>At ' . $r['next'] . ', everybody who took part gets ' . gang_sum(...$r['pays']) . '.' : '<p>Past every milestone there is.') . ($r['respect_each'] > 0 ? " Each win is +{$r['respect_each']} respect." : '') . '</p>' . ($more ? "<p><a href='yourgang.php?action=ladder'>Rolls and the ladder</a></p>" : '') . '</section>';
}

/* ---- the building ---- */

/** What the builders are doing, what they still want, and how to give it. $goods_too brings the form for giving goods as well. */
function yg_works(array $w, bool $goods_too = false): string
{
    global $db, $ir, $userid;
    [$hands, $goods] = [(int)$w['shifts_need'] - (int)$w['shifts'], (int)$w['goods_need'] - (int)$w['goods']];
    $o = '<p>' . MCC_HQ_ROOMS[$w['room']][0] . ", level {$w['level']}: " . lcfirst(hq_gives($w['room'], (int)$w['level'])) . ".</p><dl class='yg-need'><div><dt>Shifts</dt><dd>{$w['shifts']} of {$w['shifts_need']}</dd>" . yg_bar((int)$w['shifts'], (int)$w['shifts_need'], "{$w['shifts']} of {$w['shifts_need']} shifts") . '</div>
<div><dt>Goods</dt><dd>' . money_formatter((int)$w['goods']) . ' of ' . money_formatter((int)$w['goods_need']) . '</dd>' . yg_bar((int)$w['goods'], (int)$w['goods_need'], 'goods worth ' . money_formatter((int)$w['goods']) . ' of ' . money_formatter((int)$w['goods_need'])) . '</div></dl>';
    if ($hands > 0) {
        $can = min($hands, hq_shifts_left($userid), intdiv((int)$ir['energy'], MCC_HQ_SHIFT_ENERGY));
        $o .= $can > 0 ? yg_form('shift', "<label for='shift-n'>Shifts</label><input type='number' id='shift-n' name='n' value='{$can}' min='1' max='{$can}' /><button>Pitch in</button><small>" . MCC_HQ_SHIFT_ENERGY . ' energy each</small>', [], 'yg-row yg-pitch')
            : "<p class='quiet'>" . (hq_shifts_left($userid) === 0 ? 'You have done your ' . MCC_HQ_SHIFTS_DAY . ' shifts for today.' : 'A shift takes ' . MCC_HQ_SHIFT_ENERGY . ' energy. Rest first.') . '</p>';
    }
    if ($goods > 0 && !$goods_too) {
        $o .= "<p><a href='yourgang.php?action=building'>Give them goods</a></p>";
    } elseif ($goods > 0) {
        $list = '';
        foreach ($db->all('SELECT `i`.`itmid`, `i`.`itmname`, `i`.`itmsellprice`, SUM(`v`.`inv_qty`) AS `qty` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? AND `i`.`itmsellprice` > 0 GROUP BY `i`.`itmid`, `i`.`itmname`, `i`.`itmsellprice` ORDER BY `i`.`itmsellprice` LIMIT 60', [$userid]) as $i) {
            $list .= "<option value='{$i['itmid']}'>" . e(gang_plain($i['itmname'])) . " ({$i['qty']}), " . money_formatter((int)$i['itmsellprice']) . '</option>';
        }
        $o .= $list !== '' ? yg_form('goods', "<label for='goods-item'>Give them</label><select id='goods-item' name='item'>{$list}</select><label class='yg-hide' for='goods-n'>How many</label><input type='number' id='goods-n' name='n' value='1' min='1' max='9999' /><button class='ghost'>Hand it over</button>", [], 'yg-row yg-pitch') : "<p class='quiet'>They also want goods: anything a shop would buy. You have nothing on you.</p>";
    }
    return $o;
}

function yg_building(array $y, string $pick): void
{
    $g = $y['gang'];
    $gid = (int)$g['gangID'];
    $rooms = hq_rooms($gid);
    $works = $g['room'] !== null ? $g : null;
    $can = gang_can($y['powers'], 'build');
    $used = array_sum($rooms) + ($works !== null ? 1 : 0);
    $space = hq_space($y['level'][0]);
    echo "<p class='lede'>" . "{$used} of {$space} floor spaces taken. Each gang level brings one more, up to " . MCC_HQ_SPACE_MAX . ', and eight rooms would fill 40. Choose.</p>';
    if ($works !== null) {
        echo "<section class='yg-plan'><h4>The builders are in</h4>" . yg_works($works, true) . ($can ? "<details class='yg-give'><summary>Call it off</summary><p>" . money_formatter((int)$works['cost']) . ' goes back in the vault. The shifts and goods are lost.</p>' . yg_form('works_stop', "<button class='danger'>Send them home</button>") . '</details>' : '') . '</section>';
    }
    echo "<ul class='yg-rooms'>";
    foreach (MCC_HQ_ROOMS as $key => [$name, , $about]) {
        $level = $rooms[$key];
        $pips = '';
        for ($i = 1; $i <= count(MCC_HQ_LEVELS); $i++) {
            $pips .= "<i" . ($i <= $level ? " class='on'" : '') . '></i>';
        }
        $next = MCC_HQ_LEVELS[$level + 1] ?? null;
        echo "<li id='room-{$key}'" . ($pick === $key ? " class='picked'" : '') . "><div><h4>{$name}</h4><span class='yg-pips' role='img' aria-label='Level {$level} of 5'>{$pips}</span><p>{$about}</p></div><div><p><b>Now</b> " . hq_gives($key, $level) . '</p>';
        if (($works['room'] ?? '') === $key) {
            echo "<p><span class='tag gold'>Being built</span></p>";
        } elseif ($next !== null) {
            echo "<p><b>Level " . ($level + 1) . '</b> ' . hq_gives($key, $level + 1) . ".</p><p class='quiet'>" . money_formatter($next[0]) . " from the vault, {$next[1]} shifts, " . money_formatter($next[2]) . ' in goods.</p>';
        } else {
            echo "<p class='quiet'>As good as it gets.</p>";
        }
        if ($can && $next !== null && $works === null && $used < $space) {
            echo yg_form('works_start', "<button" . ((int)$g['gangMONEY'] < $next[0] ? ' disabled' : '') . ">Build it<span class='vh'>: {$name}, level " . ($level + 1) . '</span></button>' . ((int)$g['gangMONEY'] < $next[0] ? '<small>The vault is short.</small>' : ''), ['room' => $key], 'yg-row');
        }
        if ($can && $level > 0 && ($works['room'] ?? '') !== $key) {
            echo "<details class='yg-give' id='knock-{$key}'><summary>Knock a level down</summary><p>Frees one floor space. Nothing comes back.</p>" . yg_form('knock', "<button class='danger'>Knock it down</button>", ['room' => $key, 'from' => $level]) . '</details>';
        }
        echo '</div></li>';
    }
    echo '</ul>';
}

/* ---- the armoury ---- */

function yg_armoury(array $y): void
{
    global $db, $userid;
    $gid = (int)$y['gang']['gangID'];
    $rooms = hq_rooms($gid);
    if ($rooms['armoury'] === 0) {
        echo "<p class='yg-peace'>" . ui_icon('lock', 28) . "<span>There is no armoury yet. <a href='yourgang.php?action=building&amp;room=armoury'>Build one</a>, and members can lend each other weapons, armour and medicine.</span></p>";
        return;
    }
    $runs = gang_can($y['powers'], 'armoury');
    $now = time();
    $names = array_column($y['members'], 'username', 'userid');
    // a loan that has run out is off the page at once, and off the books the next time anybody does anything here
    $loans = array_filter(armoury_loans($gid), fn (array $l): bool => (int)$l['until'] > $now && isset($names[$l['userid']]));
    $stock = armoury_stock($gid);
    $out = array_count_values(array_column($loans, 'item'));
    $held = array_sum(array_column($stock, 'qty'));
    $waits = [];                                       // item => who is waiting for it, or has it kept for them
    foreach ($db->all('SELECT `item`, `userid`, `held` FROM `v4_gang_wants` WHERE `gang` = ? ORDER BY `at`', [$gid]) as $w) {
        if ((int)$w['held'] === 0 || (int)$w['held'] >= $now) {
            $waits[(int)$w['item']][(int)$w['userid']] = (int)$w['held'];
        }
    }
    $crewed = $runs ? array_map('intval', array_column($db->all('SELECT `c`.`userid` FROM `v4_op_crew` AS `c` INNER JOIN `v4_gang_ops` AS `o` ON `o`.`id` = `c`.`op` WHERE `o`.`gang` = ? AND `c`.`live` = 1', [$gid]), 'userid')) : [];
    $whys = ($y['wars'] ? ['war' => MCC_ARMOURY_KIT['war']] : []) + ($crewed ? ['op' => MCC_ARMOURY_KIT['op']] : []);
    $why = implode('', array_map(fn (string $k): string => "<option value='{$k}'>" . ucfirst($whys[$k]) . '</option>', array_keys($whys)));
    $mine = array_column(array_filter($loans, fn (array $l): bool => (int)$l['userid'] === $userid), null, 'kind');
    echo "<p class='lede'>{$held} of " . armoury_room($rooms['armoury']) . ' places taken. What is lent stays the gang\'s: it is in your hands for a fight, and it cannot be sold, sent or lost.</p>';
    $clock = fn (int $until): string => $until - $now > 3600 ? yg_plural((int)round(($until - $now) / 3600), 'hour', 'hours') : yg_plural(max(1, (int)round(($until - $now) / 60)), 'minute', 'minutes');
    if ($loans) {
        echo "<h4>Out on loan</h4><ul class='yg-people yg-loans'>";
        foreach ($loans as $l) {
            $own = (int)$l['userid'] === $userid;
            echo '<li>' . art_face_img((int)$l['userid'], 48) . "<div class='yg-who'><b>" . e(gang_plain($l['itmname'])) . '</b><small>' . ($own ? 'You have it' : 'With ' . gang_player_link((int)$l['userid'], $l['username'])) . ', ' . ($l['why'] !== null ? MCC_ARMOURY_KIT[$l['why']] ?? '' : $clock((int)$l['until']) . ' left') . (($n = count(array_filter($waits[(int)$l['item']] ?? [], fn (int $h): bool => $h === 0))) > 0 ? '. ' . yg_plural($n, 'person is', 'people are') . ' waiting for it' : '') . '</small></div>'
                . ($own || $runs ? yg_form('loan_end', "<button class='ghost'>" . ($own ? 'Bring it back' : 'Call it back') . "<span class='vh'>: " . e(gang_plain($l['itmname'])) . '</span></button>', ['loan' => (int)$l['id']]) : '') . '</li>';
        }
        echo '</ul>';
    }
    $most = armoury_hours($rooms['armoury']);
    $hours = '';
    foreach (array_unique([1, 4, 12, 24, 48, $most]) as $h) {
        $hours .= $h <= $most ? "<option value='{$h}'" . ($h === $most ? ' selected' : '') . ">{$h} " . ($h === 1 ? 'hour' : 'hours') . '</option>' : '';
    }
    $people = '';
    foreach ($names as $id => $n) {
        $people .= "<option value='{$id}'>" . e($n) . '</option>';
    }
    $doses = armoury_doses($rooms['infirmary']);
    foreach (MCC_ARMOURY_KINDS as $kind => $title) {
        $rows = '';
        foreach ($stock as $id => $i) {
            if ($i['kind'] !== $kind) {
                continue;
            }
            $free = (int)$i['qty'] - ($out[$id] ?? 0);
            $what = $kind === 'weapon' ? "{$i['weapon']} power" : ($kind === 'armour' ? "{$i['armor']} protection" : yg_heals($i));
            $act = $kind === 'medical' ? ($doses > 0 && $free > 0 ? yg_form('dose', "<button class='ghost'>Take one<span class='vh'>: " . e(gang_plain($i['itmname'])) . '</span></button>', ['item' => $id]) : '')
                : (isset($waits[$id][$userid]) && $waits[$id][$userid] === 0 ? yg_form('arm_unwant', "<button class='ghost'>Stop waiting<span class='vh'>: " . e(gang_plain($i['itmname'])) . '</span></button>', ['item' => $id])
                : ($free - count(array_filter($waits[$id] ?? [], fn (int $h, int $u): bool => $h > 0 && $u !== $userid, ARRAY_FILTER_USE_BOTH)) < 1 ? yg_form('arm_want', "<button class='ghost'>Ask for it<span class='vh'>: " . e(gang_plain($i['itmname'])) . '</span></button>', ['item' => $id])
                : (isset($mine[$kind]) ? '' : yg_form('borrow', "<label class='yg-hide' for='for-{$id}'>For how long</label><select id='for-{$id}' name='hours'>{$hours}</select><button class='ghost'>Borrow<span class='vh'>: " . e(gang_plain($i['itmname'])) . '</span></button>', ['item' => $id], 'yg-row'))));
            $rows .= "<li><div class='yg-who'><b>" . e(gang_plain($i['itmname'])) . "</b><small>{$what}</small></div><span class='yg-count'>{$free} on the shelf" . ($free < (int)$i['qty'] ? ", " . ((int)$i['qty'] - $free) . ' out' : '') . (($waits[$id][$userid] ?? 0) > 0 ? '. One is kept for you' : '') . "</span>{$act}"
                . ($runs && $free > 0 ? "<div class='yg-acts'>" : '') . ($runs && $free > 0 && $why !== '' && $kind !== 'medical' ? "<details class='yg-give' id='issue-{$id}'><summary>Issue it</summary>" . yg_form('arm_issue', "<label class='yg-hide' for='is-{$id}'>To</label><select id='is-{$id}' name='who'>{$people}</select><label class='yg-hide' for='why-{$id}'>For</label><select id='why-{$id}' name='why'>{$why}</select><button>Issue it</button>", ['item' => $id], 'yg-row') . '</details>' : '')
                . ($runs && $free > 0 ? "<details class='yg-give' id='give-{$id}'><summary>Give away</summary>" . yg_form('arm_give', "<label class='yg-hide' for='to-{$id}'>To</label><select id='to-{$id}' name='who'>{$people}</select><button class='danger'>For good</button>", ['item' => $id], 'yg-row') . '</details></div>' : '') . '</li>';
        }
        if ($rows !== '') {
            echo "<h4>{$title}</h4>" . ($kind === 'medical' ? "<p class='quiet'>" . ($doses > 0 ? 'Used on the spot. ' . yg_plural($doses, 'dose', 'doses') . ' a day for each of you.' : 'Nobody here to give it: that takes an infirmary.') . '</p>' : (isset($mine[$kind]) ? "<p class='quiet'>You have one of these out already. Bring it back to borrow another.</p>" : '')) . "<ul class='yg-shelf'>{$rows}</ul>";
        }
    }
    if (!$stock) {
        echo "<p class='yg-peace'>" . ui_icon('crate', 28) . '<span>The racks are empty. Somebody has to go first.</span></p>';
    }
    $list = '';
    foreach ($db->all('SELECT ' . MCC_ARMOURY_ITEM . ', SUM(`v`.`inv_qty`) AS `qty` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? GROUP BY `i`.`itmid` ORDER BY `i`.`itmname` LIMIT 200', [$userid]) as $i) {
        $list .= armoury_kind($i) !== '' ? "<option value='{$i['itmid']}'>" . e(gang_plain($i['itmname'])) . " ({$i['qty']})</option>" : '';
    }
    echo '<h4>Put something in</h4>' . ($list !== '' ? '<p>It belongs to the gang from then on. If the gang ever closes, what is left comes back to you.</p>' . yg_form('arm_put', "<label class='yg-hide' for='put-item'>What</label><select id='put-item' name='item'>{$list}</select><label class='yg-hide' for='put-n'>How many</label><input type='number' id='put-n' name='n' value='1' min='1' max='99' /><button>Put it in</button>", [], 'yg-row yg-pitch')
        : "<p class='quiet'>You have no weapons, armour or medicine on you. Something you are wearing has to come off first.</p>");
    $book = armoury_book($gid, 25);
    if ($book) {
        echo "<h4>The book</h4><ul class='yg-log'>";
        foreach ($book as $m) {
            $who = (int)$m['userid'] === 0 ? 'The crew' : ($m['username'] === null ? 'Somebody who is gone' : gang_player_link((int)$m['userid'], $m['username']));
            echo "<li><span>{$who} " . MCC_ARMOURY_MOVES[$m['what']] . ' ' . ((int)$m['qty'] > 1 ? "{$m['qty']} x " : '') . e(gang_plain($m['itmname'] ?? 'something')) . ($m['what'] === 'called' ? ' back' : '') . ((int)$m['other'] > 0 && $m['other_name'] !== null ? ', by ' . gang_player_link((int)$m['other'], $m['other_name']) : '') . '</span><small>' . yg_when((int)$m['at']) . '</small></li>';
        }
        echo '</ul>';
    }
}

/** What a medicine does, in words. */
function yg_heals(array $item): string
{
    $out = [];
    foreach (armoury_medicine($item) ?? [] as [$what, $n, $percent]) {
        $n = rtrim(rtrim(number_format($n, 1), '0'), '.') . ($percent ? '%' : '');
        $out[] = $what === 'hp' ? "+{$n} health" : '&minus;' . $n . ($percent ? ' of your time in hospital' : ' minutes in hospital');
    }
    return ucfirst(implode(', ', $out));
}

/* ---- war ---- */

function yg_war(array $y): void
{
    global $db;
    [$g, $wars] = [$y['gang'], $y['wars']];
    $gid = (int)$g['gangID'];
    $may = gang_can($y['powers'], 'war');
    $mine = (int)$g['gangRESPECT'];
    $cities = $wars ? array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityminlevel`, `cityid`'), 'cityname', 'cityid') : [];
    if (!$wars) {
        echo "<p class='yg-peace'>" . ui_icon('flag', 28) . '<span>You are at war with nobody.</span></p>';
    }
    // the whole story of two at most: a gang at war with ten others has other worries
    $told = array_slice($wars, 0, 2);
    $hits = gang_war_hits(array_column($told, 'id'));
    $stories = [];
    $ids = [];
    foreach ($told as $w) {
        $stories[$w['id']] = $s = gang_war_story($hits[$w['id']] ?? [], $w['ours']);
        array_push($ids, ...array_slice(array_keys($s['people']), 0, 6), ...array_map(fn (array $d): int => (int)$d['best'][0], array_values($s['days'])));
    }
    $names = $ids ? array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', array_map('intval', array_unique($ids))) . ')'), 'username', 'userid') : [];
    foreach ($wars as $w) {
        $them = $w['them'];
        $name = gang_plain($them['gangNAME']);
        [$us, $theirs] = [$w['score'], $w['against']];
        $share = $us + $theirs > 0 ? (int)round(100 * $us / ($us + $theirs)) : 50;
        $pot = $w['stake'] * ($w['met'] ? 2 : 1);
        echo "<section class='yg-battle'><div class='yg-sides'><span>" . gang_crest($gid, gang_plain($g['gangNAME']), gang_plain($g['gangPREF']), 52) . '<b>' . number_format($us) . '<small>' . number_format($mine) . ' respect</small></b></span><h4>' . gang_link($them)
            . '<small>' . ($w['ours'] ? 'You declared it' : 'They declared it') . ', ' . date('j M Y', $w['since']) . '</small></h4><span><b>' . number_format($theirs) . '<small>' . number_format((int)$them['gangRESPECT']) . ' respect</small></b>' . gang_crest((int)$them['gangID'], $name, '', 52) . "</span></div>
<span class='bar' role='img' aria-label='{$us} points to {$theirs}'><i style='--v:{$share}%'></i></span><p>"
            . ($w['ends'] > 0 ? ($us === $theirs ? 'Level' : ($us > $theirs ? 'You lead' : 'They lead')) . ', and it ends ' . date('l j M, H:i', $w['ends']) . '. ' : 'An old war, with no end set: it lasts until one side gives in or breaks. ')
            . ($pot > 0 ? money_formatter($pot) . ' goes to the winner.' : 'Nothing is staked on it.') . '</p>';
        if ($w['stake'] > 0 && !$w['met'] && !$w['ours'] && $w['since'] > time() - MCC_WAR_MEET_HOURS * 3600) {
            echo $may ? '<p>They put ' . money_formatter($w['stake']) . ' on it. Match it and the winner takes both. Leave it, and theirs is still yours if you win.</p>' . yg_form('meet', '<button>Match ' . money_formatter($w['stake']) . '</button>', ['war' => $w['id']]) : "<p class='quiet'>They put " . money_formatter($w['stake']) . ' on it. Yours has a day to match it.</p>';
        }
        if ($w['offered'] !== null) {
            $words = gang_text($w['offered']['surMSG']);
            echo "<p class='yg-offer'><b>They want to surrender.</b>" . ($words !== '' ? " &ldquo;{$words}&rdquo;" : '') . '</p>';
            echo $may ? yg_form('viewsurrenders', "<button name='what' value='accept'>Accept, and win the war</button><button class='ghost' name='what' value='refuse'>Fight on</button>", ['sur' => (int)$w['offered']['surID']], 'yg-row') : "<p class='quiet'>The president has to answer.</p>";
        }
        if (isset($stories[$w['id']])) {
            echo yg_war_story($stories[$w['id']], $cities, $names);
        }
        if ($w['sent']) {
            echo "<p class='quiet'>You have offered to surrender. It is up to them.</p>";
        } elseif ($may) {
            echo "<details class='yg-give' id='give-in-{$w['id']}'><summary>Offer to surrender</summary>" . yg_form('surrender', "<label for='msg-{$w['id']}'>A word with it</label><input type='text' id='msg-{$w['id']}' name='msg' maxlength='200' /><button class='danger'>Offer to surrender</button>", ['war' => $w['id']], 'yg-fields') . '</details>';
        }
        echo '</section>';
    }
    if ($may) {
        $list = '';
        foreach (gang_rivals($gid) as $r) {
            $list .= "<option value='{$r['gangID']}'>" . e(gang_plain($r['gangNAME'])) . ' (' . number_format((int)$r['gangRESPECT']) . ' respect)</option>';
        }
        echo '<h4>Declare war</h4>' . ($list !== '' ? yg_form('declare', "<label for='war-on'>On</label><select id='war-on' name='gang'>{$list}</select><label for='war-stake'>Stake</label><input type='text' inputmode='numeric' id='war-stake' name='stake' placeholder='0' autocomplete='off' /><button class='danger'>Declare war</button>", [], 'yg-fields')
            . "<p class='quiet yg-small'>A stake leaves the vault now and goes to whoever wins. They have a day to match it.</p>" : "<p class='quiet'>There is nobody left to declare it on.</p>");
    }
    echo "<details class='yg-give' id='war-rules'><summary>How a war is won</summary><ul class='yg-rules'><li>" . MCC_WAR_DAYS . ' days, and the better score takes it. Level is a draw, and stakes go back.</li><li>Beat one of theirs: ' . MCC_FIGHT_RESPECT['mug'] . ' points for a mugging, ' . MCC_FIGHT_RESPECT['hospitalise'] . ' for the hospital, ' . MCC_FIGHT_RESPECT['leave'] . ' for walking away. Beat off one of their attacks: ' . MCC_WAR_HELD
        . '.</li><li>The same one of you beating the same one of them scores ' . MCC_WAR_SAME . ' times a day at most.</li><li>Each fight moves respect too. A gang with none left is finished, there and then.</li><li>If they accept your surrender, they have won.</li></ul></details>';
    echo "<p class='yg-line'><a href='pacts.php'>Treaties</a> <a href='spy.php'>Double agents</a></p>";
    $past = gang_old_wars($gid);
    if ($past) {
        echo "<h4>Wars before</h4><ul class='yg-log'>";
        foreach ($past as $p) {
            echo "<li><span><span class='tag " . ($p['won'] === null ? '' : ($p['won'] ? 'good' : 'bad')) . "'>" . ($p['won'] === null ? ($p['how'] === 'off' ? 'Called off' : 'Draw') : ($p['won'] ? 'Won' : 'Lost')) . '</span> ' . e(gang_plain($p['them'])) . ", {$p['score']} to {$p['against']}" . ($p['how'] === 'surrender' ? ', by surrender' : ($p['how'] === 'broken' ? ', to the end' : '')) . ($p['pot'] > 0 && $p['won'] !== null ? ', for ' . money_formatter($p['pot']) : '') . '</span><small>' . yg_when($p['ended']) . '</small></li>';
        }
        echo '</ul>';
    }
    echo "<p><a href='gangwars.php'>Every war in the city</a> &middot; <a href='yourgang.php?action=atklogs'>Your gang's fights</a></p>";
}

/** The map, the days, and who is doing the fighting. */
function yg_war_story(array $s, array $cities, array $names): string
{
    if (!$s['days']) {
        return "<p class='quiet'>Nobody has drawn blood yet.</p>";
    }
    $who = fn (int $id): string => isset($names[$id]) ? gang_player_link($id, $names[$id]) : 'somebody who is gone';
    [$side, $run] = $s['streak'];
    $o = '<p>' . ($run > 1 ? ($side === 'us' ? "Your side has won the last {$run} fights." : "They have won the last {$run} fights.") : ($side === 'us' ? 'Your side won the last fight.' : 'They won the last fight.')) . "</p><div class='yg-mapbox'>" . gang_war_map($cities, $s['cities']) . "</div><p class='quiet yg-small'>Yours first, then theirs. Gold where you are ahead.</p>";
    $o .= "<div class='yg-war-cols'><div><h4>Day by day</h4><ol class='yg-days'>";
    $top = max(1, ...array_map(fn (array $d): int => max($d['us'], $d['them']), array_values($s['days'])));
    foreach (array_slice(array_reverse($s['days'], true), 0, 7, true) as $date => $d) {
        $o .= '<li><span>' . date('D j', strtotime($date)) . "</span><span class='yg-pair'><b>{$d['us']}</b><i style='--v:" . round(100 * $d['us'] / $top) . "%'></i><i class='them' style='--v:" . round(100 * $d['them'] / $top) . "%'></i><b>{$d['them']}</b></span><small>Best: " . $who((int)$d['best'][0]) . ", {$d['best'][1]}</small></li>";
    }
    $o .= "</ol></div><div><h4>Who is fighting</h4><ol class='yg-fighters'>";
    foreach (array_slice($s['people'], 0, 6, true) as $id => $p) {
        $o .= '<li><span>' . $who($id) . '<small>' . ($p['ours'] ? 'Yours' : 'Theirs') . ', ' . yg_plural($p['wins'], 'win', 'wins') . ($p['run'] > 1 ? ", {$p['run']} without losing" : '') . "</small></span><b>{$p['points']}</b></li>";
    }
    return $o . '</ol></div></div>';
}

/* ---- the ladder, and rolls ---- */

function yg_ladder(array $y): void
{
    $g = $y['gang'];
    $gid = (int)$g['gangID'];
    [$division, $step] = ladder_name((int)$g['rung']);
    $m = ladder_match($gid);
    $score = ladder_score($y['board']);
    echo "<section class='yg-battle'><h4>{$division}, rung {$step} of " . MCC_LADDER_RUNGS . '</h4>';
    if ($m === null) {
        echo "<p>You are not on the card this week. It is drawn every Monday among gangs with somebody about, and it takes two.</p>";
    } else {
        $rival = $m['gangID'] !== null ? gang_link($m) : ((int)$m['rival'] > 0 ? 'a gang that is no more' : 'your own last week');
        $all = max(1, $score + $m['theirs']);
        echo "<div class='yg-sides'><span>" . gang_crest($gid, gang_plain($g['gangNAME']), gang_plain($g['gangPREF']), 52) . '<b>' . number_format($score) . "<small>your points</small></b></span><h4>{$rival}<small>until Sunday midnight</small></h4><span><b>" . number_format($m['theirs']) . '<small>to beat</small></b>' . ($m['gangID'] !== null ? gang_crest((int)$m['gangID'], gang_plain($m['gangNAME']), gang_plain($m['gangPREF']), 52) : '') . '</span></div>' . yg_bar($score, $all, "{$score} points to {$m['theirs']}")
            . '<p>The points of your best ten this week count. Win and you go up a rung, with ' . gang_sum(MCC_LADDER_PAY + intdiv(MCC_LADDER_PAY, 2) * intdiv((int)$m['rung'], MCC_LADDER_RUNGS), MCC_LADDER_CRYSTALS) . ' for the vault. Lose and you go down one.</p>';
    }
    echo '</section>';
    $table = ladder_table(30);
    echo "<div class='yg-war-cols'><div><h4>The ladder</h4><ol class='yg-ladder'>";
    $last = '';
    foreach ($table as $t) {
        [$div, $rung] = ladder_name((int)$t['rung']);
        echo ($div !== $last ? "<li class='div'>{$div}</li>" : '') . '<li' . ((int)$t['gangID'] === $gid ? " class='us' aria-current='true'" : '') . '>' . gang_crest((int)$t['gangID'], gang_plain($t['gangNAME']), gang_plain($t['gangPREF']), 28) . '<span>' . gang_link($t) . "</span><small>Rung {$rung}</small></li>";
        $last = $div;
    }
    echo '</ol></div><div>';
    $roll = gang_roll($gid);
    if ($roll !== null && $roll['count'] > 0) {
        echo yg_roll($roll, false);
        $part = [];
        foreach (gang_roll_people($roll['id']) as $id => $p) {
            $part[] = gang_player_link((int)$id, $p['username']);
        }
        echo '<p>In on it: ' . implode(', ', $part) . '.</p>';
    } else {
        echo '<h4>Rolls</h4><p>Win a fight against somebody outside the gang, and there are ' . MCC_ROLL_HOURS . ' hours for any of you to win the next. Everybody who takes part is paid the same.</p>';
    }
    $book = gang_roll_records($gid);
    foreach (['gang' => 'Your best', 'city' => 'The city\'s best'] as $whose => $title) {
        $rows = $book[$whose];
        echo "<h4>{$title}</h4>" . ($rows ? "<ol class='yg-log yg-records'>" : "<p class='quiet'>Nothing in the book yet.</p>");
        foreach ($rows as $r) {
            echo '<li><span><b>' . intdiv((int)$r['quarters'], MCC_ROLL_FULL) . '</b> ' . ($whose === 'city' ? gang_link($r) . ', ' : '') . 'by ' . yg_plural((int)$r['people'], 'person', 'people') . '</span><small>' . yg_when((int)$r['last']) . '</small></li>';
        }
        echo $rows ? '</ol>' : '';
    }
    $pays = '';
    foreach (MCC_ROLL_PAYS as $n => [$money, $crystals]) {
        $pays .= "<tr><th scope='row'>{$n}</th><td>" . gang_sum($money, $crystals) . '</td></tr>';
    }
    echo "<details class='yg-give' id='roll-rules'><summary>What counts in a roll</summary><table class='yg-pays'><tr><th>At</th><th>Each of you gets</th></tr>{$pays}</table><ul class='yg-rules'><li>One person counts once in a roll.</li><li>Nobody below level " . MCC_ROLL_LEVEL . ' counts at all.</li><li>A quarter, and the clock does not start again: anybody a third of your level or less, not seen for a week, beaten by your gang within the day, or lately one of you.</li><li>From 5 in a row each full win brings respect, and more of it at 25, 50 and 100.</li></ul></details></div></div>';
}

/* ---- members ---- */

/** What each member brought this week, in a few words. */
function yg_brought(array $board, int $id): string
{
    $mine = $board[$id] ?? null;
    if ($mine === null || $mine['points'] === 0) {
        return '';
    }
    $stat = array_key_first($mine['did']);
    $best = array_filter($board, fn (array $b): bool => ($b['did'][$stat] ?? 0) > $mine['did'][$stat]) === [];
    return "{$mine['points']} points, " . ($best && count($board) > 1 ? 'most ' . MCC_GANG_DEEDS[$stat][3] . ' of anybody: ' . number_format($mine['did'][$stat]) : 'mostly ' . yg_plural($mine['did'][$stat], MCC_GANG_DEEDS[$stat][2], MCC_GANG_DEEDS[$stat][3]));
}

/** The ranks: who holds what, and for the president, how to change it. */
function yg_ranks(array $y): string
{
    $ranks = gang_ranks((int)$y['gang']['gangID']);
    $boxes = function (string $id, array $can): string {
        $o = '';
        foreach (MCC_GANG_CAN as $key => [$label, $about]) {
            $o .= "<label class='yg-tick'><input type='checkbox' name='can[]' value='{$key}'" . (in_array($key, $can, true) ? ' checked' : '') . " /><span>{$label}<small>{$about}</small></span></label>";
        }
        return $o;
    };
    $form = fn (int $id, string $name, array $can, int $money, int $crystals, string $button): string => yg_form('rank_save', "<label for='rank-{$id}'>Name</label><input type='text' id='rank-{$id}' name='name' value='" . e($name) . "' maxlength='" . MCC_GANG_RANK_NAME . "' required />
<fieldset><legend>May</legend>" . $boxes("r{$id}", $can) . "</fieldset><label for='rank-m-{$id}'>Paid or lent, a day</label><input type='text' inputmode='numeric' id='rank-m-{$id}' name='money' value='" . ($money ?: '') . "' placeholder='0' autocomplete='off' />
<label for='rank-c-{$id}'>Gold, a day</label><input type='text' inputmode='numeric' id='rank-c-{$id}' name='crystals' value='" . ($crystals ?: '') . "' placeholder='0' autocomplete='off' /><button" . ($id > 0 ? " class='ghost'" : '') . ">{$button}</button>", ['rank' => $id], 'yg-fields');
    $o = '';
    foreach ($ranks as $id => $r) {
        $can = array_filter(explode(',', $r['can']));
        $words = implode(', ', array_map(fn (string $k): string => lcfirst(MCC_GANG_CAN[$k][0] ?? $k), $can));
        $o .= "<details class='yg-rank' id='rank-{$id}-box'><summary><b>" . e($r['name']) . '</b> <small>' . ((int)$r['held'] === 0 ? 'nobody' : yg_plural((int)$r['held'], 'member', 'members')) . '. ' . ($words !== '' ? ucfirst($words) . '.' : 'Just a title.') . '</small></summary>' . $form((int)$id, $r['name'], $can, (int)$r['money'], (int)$r['crystals'], 'Save') . yg_form('rank_drop', "<button class='danger'>Do away with it</button>", ['rank' => $id]) . '</details>';
    }
    $others = '';
    foreach ($y['members'] as $m) {
        $others .= gang_role($y['gang'], (int)$m['userid']) === 'member' ? "<option value='{$m['userid']}'>" . e($m['username']) . ($m['rank'] !== null ? ' (' . e($m['rank_name']) . ')' : '') . '</option>' : '';
    }
    if ($ranks && $others !== '') {
        $list = implode('', array_map(fn (array $r): string => "<option value='{$r['id']}'>" . e($r['name']) . '</option>', $ranks));
        $o .= yg_form('rank_give', "<label class='yg-hide' for='rank-who'>Member</label><select id='rank-who' name='who'>{$others}</select><label class='yg-hide' for='rank-what'>Rank</label><select id='rank-what' name='rank'>{$list}<option value='0'>No rank</option></select><button>Give it</button>", [], 'yg-row');
    }
    return "<div>{$o}" . (count($ranks) < MCC_GANG_RANKS_MAX ? "<details class='yg-rank' id='rank-new'><summary>A new rank</summary>" . $form(0, '', [], 0, 0, 'Make the rank') . '</details>' : '') . '</div>';
}

/** The emblem editor. Every choice is a plain radio button; js/page/yourgang.js redraws the crest as they change. */
function yg_emblem(array $g): string
{
    $gid = (int)$g['gangID'];
    [$name, $tag] = [gang_plain($g['gangNAME']), gang_plain($g['gangPREF'])];
    [$field, $mark, $p] = gang_colours($gid);
    $p ??= ['shield', 'slate', 'brass', 'letters'];
    $radio = fn (string $group, string $key, string $label, string $picture, bool $on): string => "<label title='{$label}'><input type='radio' name='{$group}' value='{$key}'" . ($on ? ' checked' : '') . " /><span>{$picture}<span class='vh'>{$label}</span></span></label>";
    $svg = fn (string $inner): string => "<svg viewBox='0 0 64 72' width='32' height='36' aria-hidden='true'>{$inner}</svg>";
    $o = '';
    foreach ([['shape', 'Shape', MCC_EMBLEM_SHAPES, $p[0]], ['field', 'Behind', MCC_EMBLEM_FIELDS, $p[1]], ['mark', 'In front', MCC_EMBLEM_MARKS, $p[2]], ['charge', 'On it', MCC_EMBLEM_CHARGES, $p[3]]] as [$group, $title, $all, $on]) {
        $o .= "<fieldset class='yg-pick'><legend>{$title}</legend>";
        foreach ($all as $key => [$label, $d]) {
            $picture = match (true) {
                $group === 'shape' => $svg("<path d='{$d}' fill='#5C5956'/>"),
                $group !== 'charge' => "<i class='sw' style='background:{$d}'></i>",
                $d === '' => $svg("<text x='32' y='45' text-anchor='middle' font-weight='900' font-size='30' fill='currentColor'>" . gang_letters($name, $tag) . '</text>'),
                default => $svg("<path d='{$d}' fill='currentColor' fill-rule='evenodd'/>"),
            };
            $o .= $radio($group, $key, $label, $picture, $key === $on);
        }
        $o .= '</fieldset>';
    }
    return yg_form('emblem', "<div class='yg-emblem-now' data-crest>" . gang_crest($gid, $name, $tag, 96, true) . "</div><div>{$o}<button>Hang it up</button></div>", [], 'yg-emblem');
}
