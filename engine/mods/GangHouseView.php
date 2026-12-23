<?php
declare(strict_types=1);

/**
 * LMCodes: the house, as yourgang.php shows it: the table, orders, being made, the black book and the past, and the strip on the front page.
 * What it all does is in GangHouse.php, GangTable.php, GangOrders.php and GangMade.php; the drawing is in GangHouseArt.php.
 */
const YH_ROOMS = ['table' => ['table', 'The table'], 'orders' => ['orders', 'Orders'], 'made' => ['made', 'Being made'], 'black' => ['black', 'Black book'], 'past' => ['past', 'The past']];
const YH_PAST_PAGE = 40;

function yh_nav(string $on, array $h): string
{
    $n = ['table' => $h['t_id'] !== null && $h['my_way'] === null ? 1 : 0, 'orders' => (int)$h['open'], 'made' => (int)$h['asking'] + (int)$h['called'] + ($h['m_state'] === 'call' ? 1 : 0)];
    $o = "<nav class='yg-switch yh-nav' aria-label='The house'>";
    foreach (YH_ROOMS as $key => [$action, $word]) {
        $o .= "<a href='yourgang.php?action={$action}'" . ($key === $on ? " aria-current='page'" : '') . ">{$word}" . (($n[$key] ?? 0) > 0 ? " ({$n[$key]})" : '') . '</a>';
    }
    return $o . '</nav>';
}

/** Something one of the two says, beside their face. $line is HTML. */
function yh_says(array $h, string $job, string $line, string $more = ''): string
{
    $name = $job === 'bar' ? $h['barman'] : $h['bookkeeper'];
    return "<div class='yh-says'>" . house_face($job, (int)$h['gang'], (int)$h[$job], 56) . "<div><b>{$name}</b><small>" . ($job === 'bar' ? 'behind the bar' : 'keeps the book') . "</small><p>{$line}</p>{$more}</div></div>";
}

function yh_ago(int $at): string
{
    return $at > time() - 60 ? 'just now' : notify_ago($at) . ' ago';
}

/* ---- on the front page ---- */

/** What is going on in the house, for the front page: a word from the bar, the slate, and anything that waits for this member. */
function yh_strip(array $y): string
{
    global $userid;
    $h = $y['house'];
    $gid = (int)$y['gang']['gangID'];
    $me = array_column($y['members'], null, 'userid')[$userid] ?? null;
    $list = [];
    if ($h['t_id'] !== null && ($m = table_book()[$h['t_matter']] ?? null) !== null) {
        $title = table_text($m[0], (int)$h['t_seed'], $h);
        $list[] = ['table', 'megaphone', $h['my_way'] === null ? "<b>{$title}.</b> It is on the table, and nobody has heard from you." : "<b>{$title}.</b> You have said your piece. It is settled " . date('l, H:i', (int)$h['t_until']) . '.', $h['my_way'] === null];
    }
    if ((int)$h['called'] > 0) {
        $list[] = ['made', 'users', '<b>Somebody is to be made.</b> Come and stand in the room.', true];
    }
    if ((int)$h['asking'] > 0) {
        $list[] = ['made', 'users', '<b>' . yg_plural((int)$h['asking'], 'member asks', 'members ask') . ' you to stand up for them.</b>', true];
    }
    if ((int)$h['open'] > 0) {
        $list[] = ['orders', 'target', '<b>' . yg_plural((int)$h['open'], 'order', 'orders') . '</b> with your name on, or everybody&#039;s.', false];
    }
    $path = ['ask' => 'You have asked to be made, and are waiting for a word.', 'path' => 'You are on your way to being made.', 'call' => '<b>Everybody has been called in for you.</b> Go and see who has come.'][(string)$h['m_state']] ?? '';
    if ($h['m_state'] === null) {
        $path = 'You are in the gang. You are not yet <b>made</b>. Somebody has to stand up for you.';
    }
    if ($path !== '') {
        $list[] = ['made', 'key', $path, $h['m_state'] === 'call'];
    }
    $items = '';
    foreach ($list as [$to, $icon, $text, $hot]) {
        $items .= "<li><a href='yourgang.php?action={$to}'" . ($hot ? " class='hot'" : '') . '>' . ui_icon($icon, 20) . "<span>{$text}</span></a></li>";
    }
    return "<section class='yh-strip'>" . yh_says($h, 'bar', house_talk($y, $userid, 'bar'), "<p class='yh-more'><a href='yourgang.php?action=table#talk'>Ask something</a></p>") . yh_slate(slate_today($gid, $userid, (int)($me['level'] ?? 1), $h)) . ($items !== '' ? "<ul class='yh-list'>{$items}</ul>" : '') . '</section>';
}

/** Today's line on the slate. */
function yh_slate(array $s): string
{
    $marks = '';
    for ($i = 0; $i < 5; $i++) {
        $on = $i < min(5, $s['marks']);
        $marks .= $i === 4 ? "<path d='M2 24L42 6' stroke-opacity='" . ($on ? '1' : '.2') . "'/>" : "<path d='M" . (7 + $i * 10) . " 4L" . (6 + $i * 10) . " 26' stroke-opacity='" . ($on ? '1' : '.2') . "'/>";
    }
    return "<div class='yh-slate'><div class='yh-chalk'><b>Your line on the slate</b><svg viewBox='0 0 44 30' width='44' height='30' role='img' aria-label='{$s['marks']} this week'><g stroke='#EFE9DA' stroke-width='2.500' stroke-linecap='round'>{$marks}</g></svg></div>
<p" . ($s['done'] ? " class='done'" : '') . ">{$s['text']}</p>" . ($s['done'] ? '<p class="yh-foot">Rubbed off. ' . ($s['marks'] >= 5 ? 'Five this week: that goes in the black book.' : 'There will be another tomorrow.') . '</p>'
        : "<p class='yh-foot'><span>{$s['have']} of {$s['target']}. " . money_formatter($s['pay']) . ' to the vault.</span>' . ($s['have'] >= $s['target'] ? yg_form('slate', '<button>Rub it off</button>') : '') . '</p>') . '</div>';
}

/* ---- the table ---- */

function yh_table(array $y): void
{
    global $db, $userid;
    [$g, $h, $members] = [$y['gang'], $y['house'], $y['members']];
    $gid = (int)$g['gangID'];
    $by_id = array_column($members, null, 'userid');
    $boss = (string)($by_id[(int)$g['gangPRESIDENT']]['username'] ?? '');
    $m = $h['t_id'] !== null ? table_book()[$h['t_matter']] ?? null : null;
    echo yh_nav('table', $h);
    if ($m !== null) {
        $seed = (int)$h['t_seed'];
        $text = fn (string $t): string => table_text($t, $seed, $h, $boss);
        $says = $db->all('SELECT `userid`, `way`, `why`, `at` FROM `v4_gang_says` WHERE `matter` = ? ORDER BY `at`, `userid` LIMIT 100', [(int)$h['t_id']]);
        $said = array_column($says, null, 'userid');
        $about = array_filter($members, fn (array $u): bool => isset($said[$u['userid']]) || (int)$u['laston'] > time() - MCC_GTABLE_TELL * 86400);
        usort($about, fn (array $a, array $b): int => isset($said[$b['userid']]) <=> isset($said[$a['userid']]));
        people_prime(array_column($about, 'userid'));
        $weight = array_fill_keys(array_keys($m[7]), 0);
        foreach ($says as $s) {
            if (isset($by_id[$s['userid']], $weight[$s['way']])) {
                $weight[$s['way']] += table_weight(gang_role($g, (int)$s['userid']), $by_id[$s['userid']]['made'] !== null, count($members));
            }
        }
        $all = max(1, array_sum($weight));
        $quiet = count(array_filter($about, fn (array $u): bool => !isset($said[$u['userid']]) && (int)$u['laston'] > 0));
        echo "<article class='yh-matter'>" . house_scene($h, $m[2], array_map(fn (array $u): array => [(int)$u['userid'], isset($said[$u['userid']])], array_slice($about, 0, 7)), 'The back room, with the matter on the table') . "<h3>{$text($m[0])}</h3><div class='yh-story'>";
        foreach ($m[4] as $p) {
            echo "<p>{$text($p)}</p>";
        }
        echo '</div><div class="yh-two">' . yh_says($h, 'bar', $text($m[5])) . yh_says($h, 'books', $text($m[6])) . '</div></article>';
        $mine = $h['my_way'];
        echo '<h4>' . ($mine === null ? 'What do you say?' : 'What you said') . "</h4><p class='lede'>Settled " . date('l, H:i', (int)$h['t_until']) . ', or as soon as everybody who is about has spoken. ' . ($quiet > 0 ? yg_plural($quiet, 'has not', 'have not') . ' yet.' : '')
            . ($mine !== null ? ' You can change your mind until then.' : '') . '</p>';
        $inner = '';
        foreach ($m[7] as $way => $w) {
            $cost = table_cost($w, (int)$h['t_day'], (int)$g['gangMONEY']);
            $on = $mine === (string)$way;
            $share = (int)round(100 * $weight[$way] / $all);
            $inner .= "<section class='yh-way" . ($on ? ' on' : '') . "'><h4>{$text($w[0])}</h4><p class='yh-cost'>" . ((float)$w[1] > 0 ? money_formatter($cost) . ' from the vault' : 'Costs nothing today') . ($says ? ". {$share}% of the table" : '') . '</p>' . ($says ? yg_bar($weight[$way], $all, "{$share}% of the table") : '');
            foreach ($w[2] as $i => $why) {
                $this_one = $on && (int)$h['my_why'] === $i;
                $inner .= "<button class='yh-say" . ($this_one ? ' on' : '') . "' name='say' value='{$way}{$i}'" . ($this_one ? " aria-pressed='true'" : '') . ">&ldquo;{$text($why)}&rdquo;</button>";
            }
            $inner .= '</section>';
        }
        echo yg_form('say', $inner, ['matter' => (int)$h['t_id']], 'yh-ways');
        if ($says) {
            echo "<h4>So far</h4><ul class='yh-talk'>";
            foreach ($says as $s) {
                $u = $by_id[$s['userid']] ?? null;
                if ($u !== null && isset($m[7][$s['way']][2][(int)$s['why']])) {
                    $role = gang_role($g, (int)$u['userid']);
                    echo '<li>' . art_face_img((int)$u['userid'], 40) . '<div><b>' . gang_player_link((int)$u['userid'], $u['username']) . '</b><small>' . ($role === 'president' ? 'President, ' : ($role === 'vice' ? 'Vice-president, ' : ($u['made'] !== null ? 'Made, ' : ''))) . "for &ldquo;{$text($m[7][$s['way']][0])}&rdquo;</small><p>{$text($m[7][$s['way']][2][(int)$s['why']])}</p></div></li>";
                }
            }
            echo '</ul>';
        }
        echo "<p class='quiet'>The president&#039;s word weighs " . table_weight('president', false, count($members)) . ', the vice-president&#039;s and a made member&#039;s 2, anybody else&#039;s 1.</p>';
    } else {
        $here = array_values(array_filter($members, 'yg_is_here'));
        people_prime(array_column($here, 'userid'));
        $next = (int)$h['next'] - time();
        echo "<article class='yh-matter'>" . house_scene($h, 'glass', array_map(fn (array $u): array => [(int)$u['userid'], true], array_slice($here, 0, 7)), 'The back room on a quiet evening') . "<h3>A quiet evening</h3><div class='yh-story'><p>There is nothing on the table but a bottle. It will not last: "
            . ($next > 2 * 86400 ? 'something turns up in this house every few days.' : ($next > 86400 ? $h['barman'] . ' has a feeling about tomorrow.' : $h['barman'] . ' keeps looking at the door.')) . '</p></div></article>';
    }
    echo yh_talk($y);
    $last = $db->all("SELECT * FROM `v4_gang_past` WHERE `gang` = ? AND `kind` IN ('matter', 'later') ORDER BY `at` DESC, `id` DESC LIMIT 4", [$gid]);
    $owed = (int)$db->value('SELECT COUNT(*) FROM `v4_gang_later` WHERE `gang` = ?', [$gid], 0);
    if ($last) {
        echo "<h4>What the table did</h4><ul class='yh-log'>";
        foreach ($last as $p) {
            echo '<li><p>' . house_line($p) . '</p><small>' . yh_ago((int)$p['at']) . '</small></li>';
        }
        echo '</ul>' . ($owed > 0 ? "<p class='quiet'>{$h['bookkeeper']} has a pencil mark against " . yg_plural($owed, 'thing', 'things') . ' you have not heard the last of.</p>' : '') . "<p><a href='yourgang.php?action=past'>The whole of the past</a></p>";
    }
}

/** The two of them, and three things to ask. */
function yh_talk(array $y): string
{
    global $userid;
    [$g, $h, $board, $by_id] = [$y['gang'], $y['house'], $y['board'], array_column($y['members'], null, 'userid')];
    $ask = in_choice('ask', ['carry', 'short', 'old'], '', $_GET);
    $turn = max(0, min(999, in_int('n', 0, $_GET)));
    [$bar, $books] = [house_talk($y, $userid, 'bar', $turn), house_talk($y, $userid, 'books', $turn)];
    if ($ask === 'old') {
        $bar = house_story((int)$g['gangID'], $turn) ?? 'There are no old days yet. These are them. Remember to be interesting.';
    } elseif ($ask === 'carry') {
        $top = [];
        foreach (array_slice($board, 0, 3, true) as $id => $b) {
            if (isset($by_id[$id]) && $b['points'] > 0) {
                $top[] = '<b>' . e($by_id[$id]['username']) . '</b>, ' . yg_plural((int)$b['points'], 'point', 'points');
            }
        }
        $books = $top ? 'This week? ' . implode('. Then ', $top) . '. I have them in that order, and in three colours of ink.' : 'This week, nobody. The page is quite clean. I find that I do not like it.';
    } elseif ($ask === 'short') {
        $want = [];
        if (($g['stat'] ?? null) !== null && isset(MCC_GANG_DEEDS[$g['stat']])) {
            $left = (int)$g['target'] - array_sum(array_map(fn (array $b): int => $b['did'][$g['stat']] ?? 0, $board));
            if ($left > 0) {
                $want[] = yg_plural($left, MCC_GANG_DEEDS[$g['stat']][2], MCC_GANG_DEEDS[$g['stat']][3]) . ' more for the week&#039;s goal';
            }
        }
        if ($g['room'] !== null) {
            $want[] = max(0, (int)$g['shifts_need'] - (int)$g['shifts']) . ' shifts for the builders';
        }
        $quiet = count(array_filter($y['members'], fn (array $m): bool => !isset($board[$m['userid']]) && !resident_named($m['username'])));
        if ($quiet > 0) {
            $want[] = 'anything at all from ' . yg_plural($quiet, 'member', 'members') . ' with a clean line this week';
        }
        $books = $want ? 'I am short of ' . implode(', and ', $want) . '. Otherwise it is only money, and one is always short of money.' : 'Nothing. I have looked twice. I do not know what to do with my hands.';
    }
    $link = fn (string $k, string $w): string => "<a href='yourgang.php?action=table&amp;ask={$k}&amp;n=" . ($turn + 1) . "#talk'" . ($k !== '' && $k === $ask ? " aria-current='true'" : '') . ">{$w}</a>";
    $folk = [];
    $words = ['cat' => 'The auditor, who has four paws and no papers', 'kid' => '{Kid}, on the third stair', 'cousin' => '{Cousin}, somebody&#039;s cousin', 'piano' => 'A piano that plays on Sundays'];
    foreach ($h['folk'] as $who => $f) {
        if (isset($words[$who])) {
            $folk[] = table_text($words[$who], (int)$f[1], $h);
        }
    }
    return "<section id='talk' class='yh-room'><h4>In the room</h4><div class='yh-two'>" . yh_says($h, 'bar', $bar) . yh_says($h, 'books', $books) . "</div><p class='yh-ask'>" . $link('carry', 'Who is carrying us?') . $link('short', 'What are we short of?') . $link('old', 'Tell me about the old days') . '</p>'
        . ($folk ? "<p class='quiet'>Also of this house: " . implode('; ', $folk) . '.</p>' : '') . '</section>';
}

/* ---- orders ---- */

function yh_orders(array $y): void
{
    global $userid;
    [$g, $h, $powers] = [$y['gang'], $y['house'], $y['powers']];
    $gid = (int)$g['gangID'];
    $me = array_column($y['members'], null, 'userid')[$userid] ?? null;
    echo yh_nav('orders', $h) . "<div class='yh-slates'>" . yh_slate(slate_today($gid, $userid, (int)($me['level'] ?? 1), $h)) . "<p class='quiet'>{$h['barman']} chalks up one small thing for each of you every day. Do it, rub it off, and the vault is a little better for it. Five in a week goes in the black book.</p></div>";
    $orders = orders_out($gid, $userid);
    $done = orders_who(array_column($orders, 'id'));
    people_prime(array_column(array_merge(...array_values($done ?: [[]])), 'id'));
    echo '<h4>What has been asked</h4>' . ($orders ? '' : "<p class='quiet'>Nothing. " . (gang_can($powers, 'vault') ? 'You can ask for something below.' : 'Whoever runs the vault can ask one of you, or all of you, to do something, and pay for it.') . '</p>');
    if ($orders) {
        echo "<ul class='yh-orders'>";
    }
    foreach ($orders as $o) {
        [$id, $money, $of] = [(int)$o['id'], (int)$o['money'], (int)$o['target']];
        $names = array_map(fn (array $p): string => gang_player_link($p['id'], $p['name']), $done[$id] ?? []);
        $mine = $o['base'] !== null;
        $by = $o['by_name'] !== null ? gang_player_link((int)$o['by'], $o['by_name']) : 'Somebody';
        echo '<li><p><b>' . ucfirst(order_text($o['stat'], $of)) . "</b></p><p class='yh-by'>{$by} asks " . ((int)$o['who'] > 0 ? ((int)$o['who'] === $userid ? 'you' : gang_player_link((int)$o['who'], $o['who_name'])) : 'everybody') . '. &ldquo;' . (MCC_ORDER_WORDS[(int)$o['words']] ?? '') . '&rdquo;</p><p>'
            . ($money > 0 ? money_formatter($money) . ((int)$o['who'] > 0 ? '' : ' each, ' . yg_plural((int)$o['places'] - (int)$o['paid'], 'place', 'places') . ' left') . ', put aside already. ' : 'For nothing but the asking. ') . 'Until ' . date('l, H:i', (int)$o['until']) . '.</p>';
        if ($mine) {
            echo yg_bar((int)$o['have'], $of, "{$o['have']} of {$of}") . "<p class='yh-foot'><span>" . number_format((int)$o['have']) . ' of ' . number_format($of) . '</span>' . ((int)$o['done'] > 0 ? "<span class='tag good'>You did it</span>" : ((int)$o['have'] >= $of ? yg_form('order_done', '<button>' . ($money > 0 ? 'It is done. Pay me' : 'It is done') . '</button>', ['order' => $id]) : '')) . '</p>';
        }
        echo ($names ? "<p class='quiet'>Done by " . implode(', ', $names) . '.</p>' : '');
        if ((int)$o['by'] === $userid || $y['role'] !== 'member') {
            echo "<details class='yh-off'><summary>Call it off</summary>" . yg_form('order_drop', '<p>Whoever has done it already is paid. The rest goes back in the vault.</p><button class="ghost">Call it off</button>', ['order' => $id]) . '</details>';
        }
        echo '</li>';
    }
    echo $orders ? '</ul>' : '';
    if (gang_can($powers, 'vault')) {
        $who = "<option value='0'>Everybody</option>";
        foreach ($y['members'] as $m) {
            $who .= resident_named($m['username']) ? '' : "<option value='{$m['userid']}'>" . e($m['username']) . '</option>';
        }
        $stats = $words = $days = '';
        foreach (MCC_ORDER_STATS as $k => [$text, $least, $most]) {
            $stats .= "<option value='{$k}'>" . ucfirst(sprintf($text, '&hellip;')) . '</option>';
        }
        foreach (MCC_ORDER_WORDS as $i => $w) {
            $words .= "<option value='{$i}'>{$w}</option>";
        }
        foreach (MCC_ORDER_DAYS as $d) {
            $days .= "<option value='{$d}'" . ($d === 3 ? ' selected' : '') . '>' . yg_plural($d, 'day', 'days') . '</option>';
        }
        echo '<section class="yh-set"><h4>Ask for something</h4><p>What it pays is put aside from the vault now, inside your daily limit, so nobody has to take your word for it. What nobody earns goes back.</p>' . yg_form('order_set',
            "<label for='o-who'>Who</label><select id='o-who' name='who'>{$who}</select><label for='o-stat'>To do</label><select id='o-stat' name='stat'>{$stats}</select><label for='o-n'>How many</label><input type='text' inputmode='numeric' id='o-n' name='target' value='10' autocomplete='off' />
<label for='o-m'>Pays each</label><input type='text' inputmode='numeric' id='o-m' name='money' placeholder='0' autocomplete='off' /><label for='o-p'>People paid</label><input type='number' id='o-p' name='places' value='3' min='1' max='" . MCC_ORDER_PLACES . "' /><label for='o-d'>Time</label><select id='o-d' name='days'>{$days}</select>
<label for='o-w'>You say</label><select id='o-w' name='words'>{$words}</select><button>Ask</button>", [], 'yg-fields') . '</section>';
    }
    $past = orders_past($gid);
    if ($past) {
        echo "<h4>Over</h4><ul class='yh-log'>";
        foreach ($past as $o) {
            echo '<li><p>' . ucfirst(order_text($o['stat'], (int)$o['target'])) . ', asked of ' . ((int)$o['who'] > 0 ? e($o['who_name'] ?? 'somebody') : 'everybody') . '. ' . ((int)$o['paid'] > 0 ? yg_plural((int)$o['paid'], 'did it', 'did it') . '.' : 'Nobody did.') . '</p><small>' . yh_ago((int)$o['ended']) . '</small></li>';
        }
        echo '</ul>';
    }
}

/* ---- being made ---- */

function yh_oath(array $pick): string
{
    $o = "<blockquote class='yh-oath'>";
    foreach (house_words('oath')['oath'] as $k => [, $lines]) {
        $o .= '<p' . ($k === 'hand' ? " class='how'" : '') . ">{$lines[$pick[$k]]}</p>";
    }
    return $o . '</blockquote>';
}

/** Faces round a room, and empty places for those who are not there yet. */
function yh_ring(int $who, array $stood, int $need): string
{
    $o = "<div class='yh-ring'>" . art_face_img($who, 72);
    foreach (array_slice($stood, 0, 12) as $s) {
        $o .= art_face_img((int)$s['id'], 44);
    }
    return $o . str_repeat("<i></i>", max(0, $need - count($stood))) . '</div>';
}

/** What a sponsor picks from. */
function yh_asks(string $id): string
{
    $o = "<label for='{$id}'>What do you want to see?</label><select id='{$id}' name='ask'>";
    foreach (MCC_MADE_ASKS as $k => [, , $words]) {
        $o .= "<option value='{$k}'>{$words}</option>";
    }
    return $o . '</select>';
}

function yh_made(array $y): void
{
    global $userid;
    [$g, $h, $members] = [$y['gang'], $y['house'], $y['members']];
    $gid = (int)$g['gangID'];
    $by_id = array_column($members, null, 'userid');
    $me = $by_id[$userid] ?? ['daysingang' => 0, 'username' => '', 'made' => null];
    $others = made_others($gid);
    $row = $others[$userid] ?? null;
    unset($others[$userid]);
    $made = array_filter($members, fn (array $m): bool => $m['made'] !== null);
    $may = $me['made'] !== null || $y['role'] !== 'member';
    $oath = made_oath((string)$h['oath'], $gid);
    people_prime(array_column($members, 'userid'));
    $needs = min(MCC_MADE_STAND, count(array_filter($members, fn (array $m): bool => (int)$m['userid'] !== $userid && !resident_named($m['username']) && (int)$m['laston'] > time() - MCC_GTABLE_TELL * 86400)));
    echo yh_nav('made', $h);

    // your own way in
    if ($me['made'] !== null) {
        echo "<section class='yh-self'>" . ui_icon('key', 34) . '<div><h3>You are made</h3><p>Since ' . date('j F Y', (int)$me['made']) . '. It is on your profile. Your word at the table counts double, and you can stand up for somebody else. It is not taken away, and it is there if you ever come back.</p></div></section>';
    } elseif ($row === null || $row['state'] === 'ask') {
        $ask = made_sponsors($g, $members, $userid);
        usort($ask, fn (array $a, array $b): int => (int)$b['laston'] <=> (int)$a['laston']);
        $list = '';
        foreach (array_slice($ask, 0, 12) as $m) {
            $id = (int)$m['userid'];
            $asked = $row !== null && (int)$row['sponsor'] === $id;
            $list .= '<li>' . art_face_img($id, 44) . '<div><b>' . gang_player_link($id, $m['username']) . '</b><small>' . ($m['made'] !== null ? 'Made' : 'In office') . '. ' . strip_tags(yg_seen((int)$m['laston'])) . '.</small></div>' . ($asked ? "<span class='tag'>Asked</span>" : yg_form('made_ask', '<button class="ghost">Ask them</button>', ['who' => $id])) . '</li>';
        }
        $bar = made_bar_may($g, $members, $userid, $row);
        echo "<section class='yh-self'>" . ui_icon('key', 34) . "<div><h3>You are in it. You are not made.</h3><p>Anybody can be let in. To be <b>made</b>, somebody has to stand up for you. There are three things to do, and then an evening when everybody stands in one room and you say the words. After that it is on your profile, and your word at the table counts double.</p></div></section><h4>Ask somebody to stand up for you</h4>"
            . ($list !== '' ? "<ul class='yh-folk'>{$list}</ul>" : '') . ($bar ? yh_says($h, 'bar', $row !== null ? 'They are thinking about it. They have been thinking about it for two days. I will do it.' : ($y['role'] !== 'member' ? 'You run the place, so everybody is a little shy of being asked. I am not. I have stood up for worse.' : 'There is nobody else about to ask, so ask me. I have stood up for worse.'), yg_form('made_ask', '<button>Ask ' . $h['barman'] . '</button>', ['who' => 0])) : "<p class='quiet'>If nobody answers in two days, {$h['barman']} will do it.</p>");
    } elseif ($row['state'] === 'path') {
        $days = (int)$me['daysingang'];
        $p = made_path($row, $userid, $days);
        $by = (int)$row['sponsor'] > 0 && $row['sponsor_name'] !== null ? gang_player_link((int)$row['sponsor'], $row['sponsor_name']) : $h['barman'];
        echo "<h3>Three things</h3><p class='lede'>{$by} stood up for you.</p><ol class='yh-three'>";
        foreach ($p['asks'] as $i => [$words, $have, $of]) {
            echo '<li' . ($have >= $of ? " class='done'" : '') . "><small>" . ($i === 0 ? "{$by} says" : 'And from the house') . "</small><p>{$words}</p>" . yg_bar($have, $of, "{$have} of {$of}") . "<small>{$have} of {$of}</small></li>";
        }
        $test = house_words('oath')['tests'][$row['test']] ?? null;
        if ($test !== null) {
            $names = fn (string $t): string => table_text($t, $userid * 31 + (int)$row['asked'], $h);
            if ($row['answer'] !== '') {
                echo "<li class='done'><small>{$names($test[0])}</small><p>{$names($test[2][$row['answer']][1])}</p></li>";
            } else {
                $buttons = '';
                foreach ($test[2] as $k => $t) {
                    $buttons .= "<button class='yh-say' name='way' value='{$k}'>{$names($t[0])}</button>";
                }
                echo "<li><small>{$names($test[0])}</small><p>{$names($test[1])}</p>" . yg_form('made_answer', $buttons, [], 'yh-test') . "<small>There is no right answer. There is only what they will say about you.</small></li>";
            }
        }
        echo '</ol>' . ($p['ready'] ? yg_form('made_call', '<button>I am ready. Call them in</button>', ['who' => $userid]) : ($days < MCC_MADE_DAYS ? "<p class='quiet'>And " . yg_plural(MCC_MADE_DAYS - $days, 'more day', 'more days') . ' in the gang. Nobody is made in a hurry.</p>' : ''));
    } else {
        $enough = count($row['stood']) >= $needs || (int)$row['until'] <= time();
        echo "<section class='yh-call'>" . yh_ring($userid, $row['stood'], $needs) . '<h3>' . ($enough ? 'It has gone quiet' : 'They have been told') . '</h3><p>' . ($enough ? ($row['stood'] ? 'They are standing round the table and nobody is making a joke. You know the words.' : "{$h['barman']} has put the cloth down, and {$h['bookkeeper']} has taken her spectacles off. Two is enough. You know the words.") : 'The lamp is lit. ' . yg_plural(count($row['stood']), 'is', 'are') . " here of the {$needs} it takes. If they are not here by " . date('l, H:i', (int)$row['until']) . ', the house will stand for them.') . '</p>' . yh_oath($oath)
            . ($enough ? yg_form('made_swear', '<button>Say it</button>') : '') . '</section>';
    }

    // everybody else's
    $called = array_filter($others, fn (array $m): bool => $m['state'] === 'call');
    foreach ($called as $id => $m) {
        $in = in_array($userid, array_column($m['stood'], 'id'), true);
        echo "<section class='yh-call'>" . yh_ring($id, $m['stood'], MCC_MADE_STAND) . '<h3>' . gang_player_link($id, $m['username']) . ' is to be made</h3><p>' . ($m['sponsor_name'] !== null ? gang_player_link((int)$m['sponsor'], $m['sponsor_name']) : $h['barman']) . ' stood up for them. ' . yh_remark($m, $h) . '</p>' . ($in ? "<p class='quiet'>You are in the room.</p>" : yg_form('made_stand', '<button>Come and stand in the room</button>', ['who' => $id])) . '</section>';
    }
    $asking = array_filter($others, fn (array $m): bool => $m['state'] === 'ask' && (int)$m['sponsor'] === $userid);
    if ($asking) {
        echo "<h4>Asking you</h4><ul class='yh-folk'>";
        foreach ($asking as $id => $m) {
            echo '<li class="tall">' . art_face_img($id, 44) . '<div><b>' . gang_player_link($id, $m['username']) . '</b><small>' . yg_plural((int)$m['daysingang'], 'day', 'days') . ' in the gang</small>' . yg_form('made_vouch', yh_asks("ask-{$id}") . '<button>Stand up for them</button>', ['who' => $id], 'yh-vouch') . yg_form('made_no', '<button class="ghost">Not yet</button>', ['who' => $id]) . '</div></li>';
        }
        echo '</ul>';
    }
    $walking = array_filter($others, fn (array $m): bool => $m['state'] === 'path');
    if ($walking) {
        echo "<h4>On their way</h4><ul class='yh-folk'>";
        foreach ($walking as $id => $m) {
            echo '<li>' . art_face_img($id, 44) . '<div><b>' . gang_player_link($id, $m['username']) . '</b><small>' . ((int)$m['sponsor'] === $userid ? 'You stood up for them' : ($m['sponsor_name'] !== null ? e($m['sponsor_name']) : $h['barman']) . ' stood up for them') . '. ' . yh_remark($m, $h) . '</small></div></li>';
        }
        echo '</ul>';
    }
    if ($may) {
        $list = '';
        foreach ($members as $m) {
            $id = (int)$m['userid'];
            if ($id !== $userid && $m['made'] === null && !isset($others[$id]) && !resident_named($m['username'])) {
                $list .= "<option value='{$id}'>" . e($m['username']) . '</option>';
            }
        }
        if ($list !== '') {
            echo "<details class='yh-more-form'><summary>Stand up for somebody who has not asked</summary>" . yg_form('made_vouch', "<label for='v-who'>Who</label><select id='v-who' name='who'>{$list}</select>" . yh_asks('v-ask') . '<button>Stand up for them</button>', [], 'yh-vouch') . '</details>';
        }
    }
    echo '<h4>' . ($made ? 'Made here' : 'Nobody has been made yet') . '</h4>';
    if ($made) {
        usort($made, fn (array $a, array $b): int => (int)$a['made'] <=> (int)$b['made']);
        echo "<ul class='yh-folk'>";
        foreach ($made as $m) {
            echo '<li>' . art_face_img((int)$m['userid'], 44) . '<div><b>' . gang_player_link((int)$m['userid'], $m['username']) . '</b><small>' . date('j F Y', (int)$m['made']) . "</small></div><a href='yourgang.php?action=black&amp;who={$m['userid']}'>Their page</a></li>";
        }
        echo '</ul>';
    } else {
        echo "<p class='quiet'>Somebody has to be the first.</p>";
    }
    if ($row === null || $row['state'] !== 'call') {
        echo '<h4>What is said</h4>' . yh_oath($oath);
    }
    if ($y['role'] === 'president') {
        $inner = '';
        foreach (house_words('oath')['oath'] as $k => [$label, $lines]) {
            $inner .= "<label for='oa-{$k}'>{$label}</label><select id='oa-{$k}' name='{$k}'>";
            foreach ($lines as $i => $line) {
                $inner .= "<option value='{$i}'" . ($oath[$k] === $i ? ' selected' : '') . ">{$line}</option>";
            }
            $inner .= '</select>';
        }
        echo "<details class='yh-more-form'><summary>Change the words</summary>" . yg_form('oath', $inner . '<button>These are the words</button>', [], 'yh-vouch') . '</details>';
    }
}

/** What is said about somebody by whoever stood up for them, once they have been in their scene. */
function yh_remark(array $m, array $h): string
{
    $t = house_words('oath')['tests'][$m['test']][2][$m['answer']] ?? null;
    return $t === null ? '' : '&ldquo;' . strtr(table_text($t[3], (int)$m['userid'] * 31 + (int)$m['asked'], $h), ['{who}' => e($m['username'])]) . '&rdquo;';
}

/* ---- the black book ---- */

function yh_black(array $y): void
{
    global $db, $userid;
    $h = $y['house'];
    $gid = (int)$y['gang']['gangID'];
    $by_id = array_column($y['members'], null, 'userid');
    $who = in_int('who', $userid, $_GET);
    $m = $by_id[$who] ?? null;
    $row = house_page($gid, $who);
    $frame = $m === null && ($row['f_name'] ?? null) !== null;
    echo yh_nav('black', $h);
    if ($m === null && !$frame) {
        [$who, $m] = [$userid, $by_id[$userid] ?? null];
        echo "<p class='quiet'>There is no page for them. This is yours.</p>";
        $row = house_page($gid, $who);
    }
    $name = $m['username'] ?? $row['f_name'] ?? '';
    $deeds = house_deeds($gid, $who);
    $nights = house_nights($gid, $who);
    $past = $db->all('SELECT * FROM `v4_gang_past` WHERE `gang` = ? AND `userid` = ? ORDER BY `at` DESC, `id` DESC LIMIT 60', [$gid, $who]);
    $list = '';
    foreach ($y['members'] as $o) {
        $list .= resident_named($o['username']) ? '' : "<option value='{$o['userid']}'" . ((int)$o['userid'] === $who ? ' selected' : '') . '>' . e($o['username']) . '</option>';
    }
    echo "<form class='yg-row yh-who' method='get' action='yourgang.php'><input type='hidden' name='action' value='black' /><label for='bb'>Whose page</label><select id='bb' name='who'>" . ($m === null ? "<option value='{$who}' selected>" . e($name) . '</option>' : '') . "{$list}</select><button class='ghost'>Turn to it</button></form>
<article class='yh-page'><header>" . art_face_img($who, 84) . '<div><h3>' . ($m !== null ? gang_player_link($who, $name) : e($name)) . '</h3><p>';
    if ($m !== null) {
        echo (int)$m['daysingang'] === 0 ? 'Came up the stairs today' : yg_plural((int)$m['daysingang'], 'day', 'days') . ' in the gang';
    } else {
        echo ((string)$row['f_how'] === 'kicked' ? 'Shown the door' : 'Left') . ' on ' . date('j F Y', (int)$row['f_at']) . ', after ' . yg_plural((int)$row['f_days'], 'day', 'days');
    }
    echo '. ' . (($row['state'] ?? '') === 'made' ? 'Made ' . date('j F Y', (int)$row['made']) . '.' : 'Not made.') . '</p>' . ((string)($row['answer'] ?? '') !== '' ? '<p class="yh-word">' . yh_remark(['username' => $name] + $row, $h) . '</p>' : '') . '</div></header>';
    if ($deeds) {
        echo "<h4>For the house</h4><dl class='yh-tally'>";
        foreach (array_slice($deeds, 0, 14, true) as $stat => $n) {
            echo '<div><dt>' . ($n === 1 ? MCC_GANG_DEEDS[$stat][2] : MCC_GANG_DEEDS[$stat][3]) . '</dt><dd>' . number_format($n) . '</dd></div>';
        }
        echo '</dl>';
    } else {
        echo "<p>A clean page. {$h['bookkeeper']} has written the name at the top, and left room.</p>";
    }
    if ((int)($row['w_wins'] ?? 0) > 0) {
        echo '<p>Fought in ' . yg_plural((int)$row['w_wars'], 'war', 'wars') . ' for us, and won ' . yg_plural((int)$row['w_wins'], 'time', 'times') . ', for ' . yg_plural((int)$row['w_points'], 'point', 'points') . '.</p>';
    }
    if ($nights) {
        echo "<h4>Nights out</h4><ul class='yh-log'>";
        foreach ($nights as $o) {
            echo '<li><p>' . e($o['name']) . '. ' . (MCC_SYN_ENDS[$o['state']][0] ?? '') . '</p><small>' . date('j F Y', (int)$o['ended']) . '</small></li>';
        }
        echo '</ul>';
    }
    if ($past) {
        echo "<h4>Lines</h4><ul class='yh-log'>";
        foreach ($past as $p) {
            echo '<li><p>' . strtr(house_line($p, true), ['They was' => 'They were']) . '</p><small>' . date('j F Y', (int)$p['at']) . '</small></li>';
        }
        echo '</ul>';
    }
    echo "</article><p class='quiet'>Counted from " . date('j F Y', (int)$h['begun']) . ", when {$h['bookkeeper']} opened the book" . ((int)$h['founded'] > 0 ? '' : ', and the few weeks before it') . '. A page stays when somebody goes.</p>';
}

/* ---- the past ---- */

function yh_past(array $y): void
{
    global $db;
    $h = $y['house'];
    $gid = (int)$y['gang']['gangID'];
    $page = max(1, min(200, in_int('page', 1, $_GET)));
    $rows = $db->all("SELECT * FROM `v4_gang_past` WHERE `gang` = ? AND `kind` NOT IN ('order', 'slate', 'test', 'vouch') ORDER BY `at` DESC, `id` DESC LIMIT " . (YH_PAST_PAGE + 1) . ' OFFSET ' . ($page - 1) * YH_PAST_PAGE, [$gid]);
    $more = count($rows) > YH_PAST_PAGE;
    $rows = array_slice($rows, 0, YH_PAST_PAGE);
    if ($page === 1) {
        foreach ($db->all("SELECT `a`, `a_name`, `b_name`, `state`, `ended` FROM `v4_wars` WHERE (`a` = ? OR `b` = ?) AND `state` <> 'on' AND `ended` > 0 ORDER BY `ended` DESC LIMIT 20", [$gid, $gid]) as $w) {
            $ours = (int)$w['a'] === $gid;
            $other = $ours ? $w['b_name'] : $w['a_name'];
            if (!$more || (int)$w['ended'] >= (int)end($rows)['at']) {
                $rows[] = ['at' => $w['ended'], 'kind' => 'war', 'userid' => 0, 'name' => '', 'n' => 0, 'about' => 'The war with ' . gang_show($other) . ($w['state'] === 'draw' ? ' ended with nobody the better for it.' : (($w['state'] === 'a') === $ours ? ' was won.' : ' was lost.'))];
            }
        }
        usort($rows, fn (array $a, array $b): int => (int)$b['at'] <=> (int)$a['at']);
    }
    echo yh_nav('past', $h) . '<p class="lede">' . ((int)$h['founded'] > 0 ? 'Founded ' . date('j F Y', (int)$h['founded']) . '.' : 'The book was begun on ' . date('j F Y', (int)$h['begun']) . '. What came before that is only talk.') . '</p>';
    $frames = $page === 1 ? house_frames($gid) : [];
    if ($frames) {
        echo "<h4>The wall</h4><ul class='yh-wall'>";
        $can = $y['role'] === 'president';
        foreach ($frames as $f) {
            $turned = (int)$f['turned'] === 1;
            echo "<li><a href='yourgang.php?action=black&amp;who={$f['userid']}'" . ($turned ? " class='turned'" : '') . '>' . ($turned ? "<svg viewBox='0 0 84 84' width='84' height='84' aria-hidden='true'><path d='M0 0H84V84H0Z' fill='#6B4A2C'/><path d='M8 8H76V76H8Z' fill='#5A3D24'/><path d='M20 30Q42 16 64 30' stroke='#B9AE92' stroke-width='2' fill='none'/><path d='M18 28h5v5h-5ZM61 28h5v5h-5Z' fill='#C2CBD0'/></svg>" : art_face_img((int)$f['userid'], 84))
                . '<b>' . e($f['name']) . '</b></a><small>' . yg_plural((int)$f['days'], 'day', 'days') . ((int)$f['made'] > 0 ? ', made' : '') . '</small>' . ($can ? yg_form('frame', "<button class='ghost'>" . ($turned ? 'Turn it back' : 'Turn it round') . '</button>', ['who' => (int)$f['userid'], 'turned' => $turned ? 0 : 1]) : '') . '</li>';
        }
        echo '</ul>';
    }
    if (!$rows) {
        echo "<p>Nothing yet. {$h['bookkeeper']} has ruled the lines.</p>";
    }
    $month = '';
    foreach ($rows as $p) {
        $of = date('F Y', (int)$p['at']);
        if ($of !== $month) {
            echo ($month !== '' ? '</ul>' : '') . "<h4>{$of}</h4><ul class='yh-years'>";
            $month = $of;
        }
        $big = in_array($p['kind'], ['founded', 'war', 'boss', 'made', 'grade'], true);
        echo '<li' . ($big ? " class='big'" : '') . '><small>' . date('j', (int)$p['at']) . '</small><p>' . house_line($p) . '</p></li>';
    }
    echo ($month !== '' ? '</ul>' : '') . ($page > 1 || $more ? "<p class='yg-row'>" . ($page > 1 ? "<a class='btn ghost' href='yourgang.php?action=past&amp;page=" . ($page - 1) . "'>Later</a>" : '') . ($more ? "<a class='btn ghost' href='yourgang.php?action=past&amp;page=" . ($page + 1) . "'>Further back</a>" : '') . '</p>' : '');
}

/* ---- what the forms do ---- */

function yh_do_say(int $gang, int $me): string
{
    $say = in_str('say', 4, '', $_POST);
    $r = table_say($gang, $me, in_int('matter', 0, $_POST), substr($say, 0, 1), preg_match('/^[a-c]([0-2])$/', $say, $m) ? (int)$m[1] : -1);
    if (!$r['ok']) {
        return yg_said($r, '', '');
    }
    $c = $r['closed'] ?? null;
    if ($c === null) {
        return play_outcome('info', 'You have said it', '&ldquo;' . table_text($r['words'], $r['seed'], table_house($gang)) . '&rdquo; ' . ($r['left'] > 0 ? yg_plural($r['left'], 'other has', 'others have') . ' yet to speak.' : ''));
    }
    return play_outcome('win', "Settled: {$c['label']}", "<p>{$c['now']}</p>" . ($c['cost'] > 0 ? '<p>' . money_formatter($c['cost']) . ' left the vault.</p>' : '') . (($came = table_came($c['did'])) !== '' ? "<p>{$came}</p>" : '') . ($c['did']['staff'] !== '' ? "<p>{$c['did']['staff']}</p>" : '')
        . ($c['how'] === 'boss' ? '<p>It was level, and the president&#039;s word settled it.</p>' : ''));
}

function yh_do_slate(int $gang, int $me): string
{
    $r = slate_done($gang, $me);
    return yg_said($r, 'Rubbed off', money_formatter($r['pay'] ?? 0) . ' went into the vault with your name on it. ' . yg_plural($r['marks'] ?? 0, 'mark', 'marks') . ' this week.');
}

function yh_do_order(int $gang, int $me): string
{
    $money = trim(in_str('money', 20, '', $_POST));
    $who = in_int('who', 0, $_POST);
    $r = $who < 0 ? ['ok' => false, 'why' => 'Say who.'] : order_set($gang, $me, $who, in_str('stat', 20, '', $_POST), gang_amount(in_str('target', 12, '', $_POST)), $money === '' ? 0 : gang_amount($money), in_int('places', 1, $_POST), in_int('days', 0, $_POST), in_int('words', 0, $_POST));
    return yg_said($r, 'Asked', ($who > 0 ? e($r['name'] ?? '') . ' has' : 'Everybody has') . ' been asked to ' . ($r['what'] ?? '') . '. ' . (($r['total'] ?? 0) > 0 ? money_formatter($r['total']) . ' is put aside for it.' : ''));
}

function yh_do_order_done(int $gang, int $me): string
{
    $r = order_done($gang, $me, in_int('order', 0, $_POST));
    return yg_said($r, 'Done as asked', 'You were asked to ' . ($r['what'] ?? '') . ', and you did. It is in the book.', 'win', ['money' => $r['money'] ?? 0]);
}

function yh_do_order_drop(int $gang, int $me): string
{
    $r = order_drop($gang, $me, in_int('order', 0, $_POST));
    return yg_said($r, 'Called off', (($r['back'] ?? 0) > 0 ? money_formatter($r['back']) . ' went back in the vault. ' : '') . (($n = count($r['paid'] ?? [])) > 0 ? yg_plural($n, 'member', 'members') . ' had done it and been too polite to say, and got what was theirs.' : ''), 'info');
}

function yh_do_ask(int $gang, int $me): string
{
    $who = in_int('who', -1, $_POST);
    $r = $who < 0 ? ['ok' => false, 'why' => 'Ask somebody.'] : made_ask($gang, $me, $who);
    return yg_said($r, $who > 0 ? 'You have asked' : 'Good', $who > 0 ? e($r['name'] ?? '') . ' has been told. If there is no answer in two days, somebody else will stand up.' : 'You have somebody. There are three things to do, and they are below.');
}

function yh_do_vouch(int $gang, int $me): string
{
    $r = made_vouch($gang, $me, in_int('who', 0, $_POST), in_str('ask', 12, '', $_POST));
    return yg_said($r, 'You stood up', 'For ' . e($r['name'] ?? '') . '. It is your name on them now.');
}

function yh_do_no(int $gang, int $me): string
{
    $r = made_no($gang, $me, in_int('who', 0, $_POST));
    return yg_said($r, 'Not yet', e($r['name'] ?? '') . ' has been told, kindly.', 'info');
}

function yh_do_answer(int $gang, int $me): string
{
    $r = made_answer($gang, $me, in_str('way', 1, '', $_POST));
    if (!$r['ok']) {
        return yg_said($r, '', '');
    }
    $t = house_words('oath')['tests'][$r['test']];
    $row = made_row($gang, $me);
    return play_outcome('info', $t[0], table_text($t[2][$r['way']][1], $me * 31 + (int)($row['asked'] ?? 0), table_house($gang)));
}

function yh_do_call(int $gang, int $me): string
{
    return yg_said(made_call($gang, $me, in_int('who', 0, $_POST)), 'Everybody has been told', 'Now they have to come.');
}

function yh_do_stand(int $gang, int $me): string
{
    $r = made_stand($gang, $me, in_int('who', 0, $_POST));
    return yg_said($r, 'You are in the room', 'You stand where ' . e($r['name'] ?? '') . ' can see you. ' . yg_plural($r['n'] ?? 0, 'is', 'are') . ' here.');
}

function yh_do_swear(int $gang, int $me): string
{
    $r = made_swear($gang, $me);
    if (!$r['ok']) {
        return yg_said($r, '', '');
    }
    $row = ['test' => $r['test'], 'answer' => $r['answer'], 'userid' => $me, 'username' => $r['name'], 'asked' => (int)(made_row($gang, $me)['asked'] ?? 0)];
    $there = array_map(fn (array $s): string => e($s['username']), $r['stood']);
    return play_outcome('jackpot', 'You are made', yh_ring($me, array_map(fn (array $s): array => ['id' => (int)$s['witness']], $r['stood']), 0) . yh_oath($r['oath']) . '<p>' . ($r['sponsor_id'] > 0 ? e($r['sponsor']) : $r['sponsor']) . ' says: ' . (yh_remark($row, $r['house']) ?: '&ldquo;Well. That is that.&rdquo;') . '</p><p>'
        . ($there ? implode(', ', $there) . ' heard it.' : 'Two people who have heard a good many of these heard it, and one of them had to look out of the window.') . ' There is a hook on the wall with nothing on it. It is yours.</p>');
}

function yh_do_oath(int $gang, int $me): string
{
    $pick = [];
    foreach (array_keys(house_words('oath')['oath']) as $k) {
        $pick[$k] = in_int($k, -1, $_POST);
    }
    return yg_said(made_set_oath($gang, $me, $pick), 'Those are the words', 'They will be said from now on. What was said before stays said.');
}

function yh_do_frame(int $gang, int $me): string
{
    $turned = in_int('turned', 0, $_POST) === 1;
    $r = house_turn_frame($gang, $me, in_int('who', 0, $_POST), $turned);
    return yg_said($r, $turned ? 'Turned to the wall' : 'Facing the room', e($r['name'] ?? ''), 'info');
}
