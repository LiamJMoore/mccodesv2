<?php
declare(strict_types=1);
/**
 * LMCodes: your house. The front of it, the vault (?at=vault) and what keeps people out (?at=guard). The rules are in engine/mods/Estate.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$at = in_choice('at', ['front', 'vault', 'guard'], 'front', $_GET);
$said = '';
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['vault', 'install', 'money'], '', $_POST);
    $from = in_int('from', 0, $_POST);
    if (!verify_csrf_code('house', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'vault') {
        $why = estate_buy_vault($userid, $from);
        $said = $why === null ? play_outcome('win', MCC_VAULTS[$from + 1][3] . ': in', MCC_VAULTS[$from + 1][4], ['money' => -estate_vault_price($from)]) : play_outcome('info', 'No vault today', e($why));
    } elseif ($do === 'install') {
        $what = in_choice('what', array_keys(MCC_ESTATE_GUARD), 'locks', $_POST);
        $why = estate_install($userid, $what, $from);
        $said = $why === null ? play_outcome('win', e(MCC_ESTATE_GUARD[$what][3][$from][1]), e(MCC_ESTATE_GUARD[$what][3][$from][2]), ['money' => -MCC_ESTATE_GUARD[$what][3][$from][0]]) : play_outcome('info', 'Nothing done', e($why));
    } elseif ($do === 'money') {
        $in = in_choice('way', ['in', 'out'], 'in', $_POST) === 'in';
        $sum = in_int('amount', 0, $_POST);
        $why = estate_money($userid, $sum, $in);
        $said = $why === null ? play_outcome('win', $in ? 'The door swings shut' : 'Counted, twice', '', ['money' => $in ? -$sum : $sum]) : play_outcome('info', 'Nothing moved', e($why));
    }
}
$p = hide_place($userid);
$e = estate_of($userid);
$guards = estate_guards($userid);
$door = $p['fittings']['door']['works'] ?? 0;
$rating = estate_rating($e, $guards, $door);
$cash = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]);
$now = time();
$tk = request_csrf_code('house');
$here = 'house.php' . ($at !== 'front' ? "?at={$at}" : '');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($here, 'house', $inner, ['do' => $do] + $more, $class, $tk);
$rank = max(0, (int)$db->value('SELECT COUNT(*) FROM `houses` WHERE `hWILL` < ?', [$p['will']]));
$on = $e;
$on['guards'] = count(array_filter($guards, fn (array $g): bool => (bool)$g['awake']));
$holds = MCC_VAULTS[$e['vault']][0] ?? 0;
$fits = $e['vault'] < 1 || $p['will'] >= MCC_VAULTS[$e['vault']][2];
$price = fn (int $n, string $word): string => '<button' . ($cash < $n ? ' disabled' : '') . ">{$word}, " . money_formatter($n) . '</button>' . ($cash < $n ? '<small>' . money_formatter($n - $cash) . ' short</small>' : '');

echo '<h3>Your house</h3>' . estate_tabs($here) . $said;
if ($at === 'vault') {
    echo "<section class='hs-vault'>" . estate_vault_art($e['vault'], $holds > 0 ? $e['cash'] / $holds : 0) . '<div>';
    if ($e['vault'] < 1) {
        echo '<h4>A hole in the cellar wall</h4><p>The last owner had something in here. What you carry can be mugged off you, and the wall safe upstairs only holds so much.</p>';
    } else {
        echo '<small>' . e(MCC_VAULTS[$e['vault']][3]) . '</small><h4>' . money_formatter($e['cash']) . "</h4><span class='bar'><i style='--v:" . min(100, round($e['cash'] * 100 / $holds)) . "%'></i></span><p>Holds " . money_formatter($holds) . '. ' . e(MCC_VAULTS[$e['vault']][4]) . '</p>'
            . (!$fits ? "<p class='hs-warn'>It does not fit this house, so it stands in the yard. You can empty it, not fill it.</p>" : '');
    }
    echo '</div></section>';
    if ($e['vault'] > 0) {
        $room = max(0, min($cash, $holds - $e['cash']));
        echo "<div class='hs-pair'>" . ($fits ? $form('money', amount_field('amount', $room, 'Put in', ['Half' => intdiv($room, 2), 'All of it' => $room], '$', 'in') . "<input type='hidden' name='way' value='in' /><button" . ($room < 1 ? ' disabled' : '') . '>Put it in</button>') : '')
            . $form('money', amount_field('amount', $e['cash'], 'Take out', ['Half' => intdiv($e['cash'], 2), 'All of it' => $e['cash']], '$', 'out') . "<input type='hidden' name='way' value='out' /><button class='ghost'" . ($e['cash'] < 1 ? ' disabled' : '') . '>Take it out</button>') . '</div>';
    }
    echo "<ol class='hs-list'>";
    foreach (MCC_VAULTS as $n => [$h_, $full, $need, $name, $line]) {
        echo '<li' . ($n === $e['vault'] ? " class='on'" : '') . ">" . estate_vault_art($n) . '<div><b>' . e($name) . '</b><span>Holds ' . money_formatter($h_) . '. ' . e($line) . '</span></div><div class="hs-do">'
            . ($n === $e['vault'] ? '<em>Yours</em>' : ($n < $e['vault'] ? '' : ($n > $e['vault'] + 1 ? '<small>' . money_formatter($full) . '</small>' : ($p['will'] < $need ? '<small>' . money_formatter(estate_vault_price($e['vault'])) . '. Needs a will bar of ' . number_format($need) . '</small>' : $form('vault', $price(estate_vault_price($e['vault']), 'Put it in'), ['from' => $e['vault']]))))) . '</div></li>';
    }
    echo '</ol>';
    $most = break_most(max($e['cash'], 1), (int)$ir['level'], (int)$ir['level'], $e['panic'] > 0);
    echo "<section class='hs-terms'><div><h5>Vault or bank</h5><p>Nobody can rob the bank. It takes a fee each time you put money in. This takes none, and a loan shark's men have no key to it, but it is in your house, and houses can be broken into.</p></div>
<div><h5>If somebody gets in</h5><p>They can carry off " . MCC_BREAK_SHARE . '% of what is in here at the very most, half that with a panic room, and never more than a day&rsquo;s earnings. With what is in it now: ' . money_formatter($e['cash'] > 0 ? $most : 0) . '. Then nobody comes for five days. The furniture, the fittings and the wall safe are never touched.</p></div>
<div><h5>If you want no trouble</h5><p>Keep it empty. Nobody breaks into a house for an empty vault, and nobody at all does in your first ' . MCC_BREAK_NEW_DAYS . ' days or below level ' . MCC_BREAK_LEVEL . '.</p></div></section>';
} elseif ($at === 'guard') {
    echo "<section class='hs-front'>" . estate_picture($p['house'], $rank, $on, art_phase()) . "<div class='hs-over'><small>Security</small><h4>{$rating}<i>of 100</i></h4><p>" . e(estate_word($rating)) . '.</p></div></section>';
    $parts = '';
    foreach (MCC_ESTATE_GUARD as $k => [$name, $icon, $each, $grades]) {
        $have = $e[$k];
        $next = $grades[$have] ?? null;
        $need = $next !== null ? estate_needs($k, $have + 1) : 0;
        $parts .= "<li class='" . ($have > 0 ? 'on' : '') . "'>" . ui_icon($icon, 26) . "<div><b>{$name}</b><span class='lvl' role='img' aria-label='" . $have . ' of ' . count($grades) . "'>" . implode('', array_map(fn (int $i): string => '<i' . ($i <= $have ? " class='on'" : '') . '></i>', range(1, count($grades)))) . '</span><p>'
            . ($have > 0 ? '<strong>' . e($grades[$have - 1][1]) . '.</strong> ' . e($grades[$have - 1][2]) : 'Nothing yet.') . '</p>' . ($next !== null ? "<p class='quiet'>Next: " . e($next[1]) . '. ' . $each . ' more points.</p>' : '') . "</div><div class='hs-do'>"
            . ($next === null ? '<em>The best there is</em>' : ($p['will'] < $need ? '<small>' . money_formatter($next[0]) . '. Needs a will bar of ' . number_format($need) . '</small>' : $form('install', $price($next[0], $have > 0 ? 'Improve' : 'Install'), ['what' => $k, 'from' => $have]))) . '</div></li>';
    }
    echo "<ul class='hs-kit'>{$parts}</ul><section class='hs-terms'><div><h5>On the door</h5>";
    if ($guards) {
        echo '<ul class="hs-men">';
        foreach ($guards as $g) {
            echo '<li><b>' . e((string)$g['name']) . '</b> <small>' . ($g['awake'] ? 'On watch' : 'Asleep') . ', grade ' . (int)$g['grade'] . '</small></li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Nobody. A lock does not wake up and ask who is there.</p>';
    }
    echo "</div><div><h5>What stops what</h5><p>Locks stop the front door, a dog the back window, an alarm the roof, and a guard the man about the gas. A burglar tries the weakest of the four.</p></div><div><h5>Cameras</h5><p>They stop nobody. They tell you who it was, and then it is your turn." . ($door > 0 ? " Your steel door upstairs counts for {$door} points." : '') . '</p></div></section>';
} else {
    $loft = $db->row('SELECT `name`, `shape`, (SELECT COUNT(*) FROM `v4_loft_things` WHERE `userid` = `l`.`userid`) AS `things` FROM `v4_lofts` AS `l` WHERE `userid` = ?', [$userid]);
    $lease = deed_lease($userid);
    $fitted = count(array_filter($p['fittings'], fn ($f) => $f['room'] > 0));
    echo "<section class='hs-front'>" . estate_picture($p['house'], $rank, $on, art_phase()) . showroom_outside($userid) . "<div class='hs-over'><small>" . ($p['guest_of'] > 0 ? 'Yours, while you live with your spouse' : ($lease !== null ? 'You rent, for another ' . time_left(max(60, $lease['ends'] - $now)) : 'You live in')) . '</small><h4>' . e($p['house']) . '</h4><p>Will bar ' . number_format($p['will']) . '. ' . e(estate_word($rating)) . '.</p></div></section>';
    $tile = fn (string $to, string $icon, string $name, string $big, string $line): string => "<li><a href='{$to}'>" . ui_icon($icon, 26) . "<small>{$name}</small><b>{$big}</b><span>{$line}</span></a></li>";
    echo "<ul class='hs-tiles'>" . $tile('home.php', 'key', 'Rooms', "{$fitted} of {$p['rooms']}", $fitted < $p['rooms'] ? 'There is a room with nothing in it.' : 'Every room is doing something.')
        . $tile('loft.php', 'lamp', 'Furniture', $loft === null ? 'Bare boards' : (int)$loft['things'] . ' things', $loft === null ? 'Go up and open the door.' : ($loft['name'] !== '' ? e((string)$loft['name']) : e(MCC_LOFT_SHAPES[$loft['shape']]['name'] ?? '')))
        . $tile('house.php?at=vault', 'vault', 'Vault', $e['vault'] > 0 ? money_formatter($e['cash']) : 'None', $e['vault'] > 0 ? e(MCC_VAULTS[$e['vault']][3]) . ', holds ' . money_formatter($holds) : 'There is a hole in the cellar wall for one.')
        . $tile('house.php?at=guard', 'shield', 'Security', "{$rating} of 100", $guards ? count($guards) . (count($guards) === 1 ? ' guard' : ' guards') . ' on the door' : 'Nobody on the door.')
        . $tile('deeds.php', 'book', 'Deeds', $lease !== null ? 'A lease' : (($n = deed_count($userid)) > 0 ? $n + 1 . ' houses' : 'None yet'), 'Houses you own and do not live in.')
        . $tile('breakin.php', 'moon', 'Other people&rsquo;s houses', 'After dark', 'Three doors a night, and whoever has a vault.') . '</ul>';
    $seen = $db->all("SELECT `id`, `state`, `take`, `ended` FROM `v4_breakins` WHERE `owner` = ? AND `ended` > ? AND `state` <> 'off' ORDER BY `id` DESC LIMIT 5", [$userid, $now - 14 * 86400]);
    if ($seen) {
        echo "<h4>Callers at night</h4><ul class='hs-log'>";
        foreach ($seen as $b) {
            echo '<li><b>' . ((int)$b['take'] > 0 ? ($b['state'] === 'back' ? 'You had it back: ' : 'Gone: ') . money_formatter((int)$b['take']) : ($b['state'] === 'jail' ? 'Caught in the act' : 'Got nothing')) . '</b><small>' . talk_when((int)$b['ended']) . "</small><a href='breakin.php?r={$b['id']}'>What they left behind</a></li>";
        }
        echo '</ul>';
    }
}
$h->endpage();
