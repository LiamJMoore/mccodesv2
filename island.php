<?php
declare(strict_types=1);
/**
 * Private islands: the owner's, a friend's, or the one a player could have. The rules are in engine/mods/Island.php,
 * the drawing in engine/mods/IslandView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$owner = in_int('u', 0, $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['deed', 'build', 'in', 'out', 'store', 'take', 'rest', 'pay', 'name', 'ask', 'drop', 'swim', 'hire', 'fire', 'wages', 'door'], '', $_POST);
    $no = fn (?string $why, string $title = 'Not done'): string => play_outcome('lose', $title, e((string)$why));
    $bars = fn (string $bar, int $n): string => $n > 0 ? play_outcome('win', 'That was worth the trip', '', [$bar => $n]) : play_outcome('info', 'Very nice', 'You were full already.');
    if (!verify_csrf_code('island', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'deed') {
        $why = island_buy($userid, in_str('name', 60, '', $_POST));
        $said = $why === null ? play_outcome('jackpot', 'It is yours', 'Sand, trees and nobody&rsquo;s opinion. Build a jetty first: everything else has to be landed.', ['money' => -MCC_ISLAND_PRICE]) : $no($why, 'No deed');
    } elseif ($do === 'hire' || $do === 'fire') {
        $who = in_str('who', 10, '', $_POST);
        $why = $do === 'hire' ? island_hire($userid, $who) : (island_dismiss($userid, $who) ? null : 'They do not work here.');
        $said = $why !== null ? $no($why) : ($do === 'hire' ? play_outcome('win', MCC_ISLAND_STAFF[$who][0] . ' has started', e(MCC_ISLAND_STAFF[$who][4]), ['money' => -MCC_ISLAND_STAFF[$who][2]]) : play_outcome('info', 'Gone on the evening boat', 'What they have been paid is theirs.'));
    } elseif ($do === 'wages') {
        $said = island_wages($userid) && (int)$db->value('SELECT `unpaid_since` FROM `v4_islands` WHERE `userid` = ? AND `wages_until` > UNIX_TIMESTAMP()', [$userid], 1) === 0 ? play_outcome('win', 'Paid', 'Everybody is back at work.') : $no('There is not enough in the vault or in your pocket, or they have been paid.', 'Not paid');
    } elseif ($do === 'door') {
        $shut = in_int('shut', 0, $_POST) === 1;
        $db->exec('UPDATE `v4_islands` SET `closed` = ? WHERE `userid` = ?', [$shut ? 1 : 0, $userid]);
        $said = play_outcome('info', $shut ? 'Nobody rows past now' : 'Let them look', $shut ? 'Only the friends on your list can see it.' : 'Anybody can see it from the water. They cannot land.');
    } elseif ($do === 'build') {
        $part = in_str('part', 12, '', $_POST);
        $from = in_int('from', -1, $_POST);
        $why = island_build($userid, $part, $from);
        $said = $why === null ? play_outcome('jackpot', ($all = MCC_ISLAND_PARTS + MCC_ISLAND_LUXURIES)[$part][0] . ' built', e($all[$part][2][$from][2]), ['money' => -$all[$part][2][$from][0]]) : $no($why, 'Not built');
    } elseif ($do === 'in' || $do === 'out') {
        $n = max(0, in_int('amount', 0, $_POST));
        $why = island_money($userid, $do === 'in' ? $n : -$n);
        $said = $why === null ? play_outcome('win', $do === 'in' ? 'Locked away' : 'Counted out', money_formatter($n) . ($do === 'in' ? ' into the vault. Nobody but you can touch it.' : ' out of the vault, and in your pocket where people can see it.')) : $no($why);
    } elseif ($do === 'store' || $do === 'take') {
        $good = in_str('good', 20, '', $_POST);
        $n = max(0, in_int('qty', 0, $_POST));
        $why = island_move($userid, $good, $do === 'store' ? $n : -$n);
        $said = $why === null ? play_outcome('info', $do === 'store' ? 'In the warehouse' : 'Loaded', "{$n} of " . e(strtolower(MCC_TRADE_GOODS[$good][0])) . '.') : $no($why, 'Not moved');
    } elseif ($do === 'rest') {
        $r = island_rest($userid, in_str('which', 10, '', $_POST));
        $said = is_string($r) ? $no($r) : ($r['brave'] > 0 ? play_outcome('win', 'That was worth the trip', '', array_filter([$r['bar'] => $r['n'], 'brave' => $r['brave']])) : $bars($r['bar'], $r['n']));
    } elseif ($do === 'pay') {
        $said = island_settle($userid) ? play_outcome('win', 'Paid', 'Everybody is back at work for a week.') : $no('There is not enough in the vault or in your pocket, or it has been paid.', 'Not paid');
    } elseif ($do === 'name') {
        $why = island_rename($userid, in_str('name', 60, '', $_POST));
        $said = $why === null ? play_outcome('info', 'The charts have been corrected') : $no($why);
    } elseif ($do === 'ask') {
        $why = island_invite($userid, in_str('who', 40, '', $_POST));
        $said = $why === null ? play_outcome('info', 'Asked', 'They have been told, and can call whenever they like.') : $no($why, 'Not asked');
    } elseif ($do === 'drop') {
        $said = island_uninvite($userid, in_int('who', 0, $_POST)) ? play_outcome('info', 'Off the list') : $no('They were not on it.');
    } else {
        $r = island_guest_swim($userid, $owner);
        $said = is_string($r) ? $no($r, 'Not today') : $bars('will', $r);
    }
    player_refresh();
}
$token = request_csrf_code('island');
$phase = art_phase();
$stage = fn (string $art): string => "<div class='stage' id='stage'>{$art}</div>";

$pips = function (int $at, int $of): string {
    $o = '';
    for ($i = 0; $i < $of; $i++) {
        $o .= '<i' . ($i < $at ? " class='on'" : '') . '></i>';
    }
    return "<span class='pips' role='img' aria-label='{$at} of {$of} built'>{$o}</span>";
};
/** The ones worth a detour. */
$row_past = function (int $here) use ($userid): string {
    $top = island_grandest();
    $o = '';
    foreach ($top as $i => $t) {
        $id = (int)$t['userid'];
        $o .= '<li' . ($id === $here ? " class='on'" : '') . '><span><i>' . ($i + 1) . "</i><a href='island.php" . ($id === $userid ? '' : "?u={$id}") . "'>" . e($t['name']) . '</a></span><small>' . plate_name($id, (string)$t['username']) . ', ' . money_formatter((int)$t['shown']) . '</small></li>';
    }
    return $o === '' ? '' : "<h4 id='grandest'>Worth rowing past</h4><p class='quiet'>By what can be seen from the water.</p><ol class='calls'>{$o}</ol>";
};

if ($owner > 0 && $owner !== $userid) {
    $isle = island_seen($owner, $userid);
    if ($isle === null) {
        page_stop('Private', 'There is no island there that you may look at.', 'anchor', 'island.php', 'Islands');
    }
    $guest = $isle['guest'];
    foreach ($guest ? [] : MCC_ISLAND_HIDDEN as $part) {           // from the water nobody can tell
        $isle[$part] = 0;
    }
    echo "{$said}<div class='head'><h3>" . e($isle['name']) . "</h3><p><a href='viewuser.php?u={$owner}'>" . e($isle['username']) . '</a>&rsquo;s island. ' . ($guest ? ($isle['on'] ? 'They are here.' : 'They are not here, but you are welcome.') : 'This is as near as you get without being asked.') . '</p></div>' . $stage(island_scene($isle, $phase, $guest && $isle['on'] && $isle['airstrip'] > 0 ? 'charter' : ''));
    if ($guest) {
        $done = perk_used_today($userid, 'island_swim') > 0;
        echo "<section class='today'><div><h4>Go for a swim</h4><p>Their launch fetches you and brings you back. It puts back " . island_swim($isle['pool']) . '% of your will, once a day, whichever friend you call on.</p></div>'
            . play_form("island.php?u={$owner}", 'island', '<button' . ($done ? ' disabled' : '') . '>' . ($done ? 'Back tomorrow' : 'Swim') . '</button>', ['do' => 'swim'], '', $token) . '</section>';
    }
    echo "<dl class='facts'><div><dt>What you can see cost</dt><dd>" . money_formatter($isle['shown']) . '</dd></div><div><dt>Theirs since</dt><dd>' . date('j M Y', $isle['bought']) . '</dd></div><div><dt>People working there</dt><dd>' . count($isle['crew']) . '</dd></div></dl>';
    $stands = '';
    foreach (MCC_ISLAND_PARTS + MCC_ISLAND_LUXURIES as $key => [$name, $icon, $steps]) {
        if ($isle[$key] > 0 && !in_array($key, MCC_ISLAND_HIDDEN, true)) {
            $stands .= '<li>' . ui_icon($icon, 26) . "<div><b>{$name}</b>" . $pips($isle[$key], count($steps)) . '</div></li>';
        }
    }
    echo $stands !== '' ? "<h4>What stands on it</h4><ul class='stands'>{$stands}</ul>" : "<p class='quiet'>Sand and trees so far.</p>";
    echo "<p class='quiet'>What is in the vault and the warehouse, and who guards them, is nobody&rsquo;s business but theirs.</p>" . $row_past($owner) . "<p><a href='island.php'>Your island</a></p>";
    $h->endpage();
    exit;
}

$isle = island_of($userid);
$me = travel_me($userid);
$invites = island_invites($userid);
$calls = '';
if ($invites) {
    $calls = "<h4>You have been asked to</h4><ul class='calls'>";
    foreach ($invites as $v) {
        $calls .= "<li><a href='island.php?u={$v['userid']}'>" . e($v['name']) . '</a><small>' . e($v['username']) . '</small></li>';
    }
    $calls .= '</ul>';
}
if ($isle === null) {
    $bare = ['seed' => $userid] + array_fill_keys(array_keys(MCC_ISLAND_PARTS), 0);
    $short = MCC_ISLAND_PRICE - $me['money'];
    $low = $me['level'] < MCC_ISLAND_LEVEL;
    echo "{$said}<div class='head'><h3>An island, unnamed</h3><p>Off the edge of the chart, and for sale. This is the one you would get.</p></div>" . $stage(island_scene($bare, $phase))
        . "<div class='deed'><div><p>Train there and the work goes in deeper. Keep money in a vault that no mugger can reach, and goods in a warehouse until the price is right. Sleep in. Ask friends over.</p>
        <p>You start with sand and trees, and build: a jetty, then a training ground, a house, a vault, a warehouse, an airstrip, guards, a garden. Each has its price. None of it can be sold again, and there is a week&rsquo;s upkeep to pay, " . money_formatter(MCC_ISLAND_UPKEEP) . ' to begin with. If you miss it the work stops until you pay. You never lose the island, or what is in the vault.</p></div>'
        . "<div class='buy'><b>" . money_formatter(MCC_ISLAND_PRICE) . '</b>' . play_form('island.php', 'island', "<label>What will you call it?<input type='text' name='name' maxlength='24' required" . ($low ? ' disabled' : '') . ' /></label><button class="big"' . ($low || $short > 0 ? ' disabled' : '') . '>Buy the deed</button>', ['do' => 'deed'], '', $token)
        . ($low ? '<small>Opens at level ' . MCC_ISLAND_LEVEL . '. You are level ' . $me['level'] . '.</small>' : ($short > 0 ? '<small>You are ' . money_formatter($short) . ' short.</small>' : '')) . '</div></div>' . $calls . $row_past(0);
    $h->endpage();
    exit;
}
$on = $isle['on'];
$clock = fn (int $s): string => intdiv($s, 60) . ':' . str_pad((string)($s % 60), 2, '0', STR_PAD_LEFT);
$plane = $on && vehicle_flies($me['vehicle']) && $isle['airstrip'] >= MCC_VEHICLES[$me['vehicle']]['strip'] ? $me['vehicle'] : '';
echo "{$said}<div class='head'><h3>" . e($isle['name']) . '</h3><p>' . ($on ? 'You are here. The launch goes back to ' . e(city_name($me['location'])) . " in <time data-left='{$isle['left']}' data-reload>" . $clock($isle['left']) . '</time>.' : ($me['trip'] ? 'You are on the move.' : 'You are in ' . e(city_name($me['location'])) . ', ' . number_format(travel_miles($me['place'], $me['isle']['place'])) . ' miles away.')) . '</p>'
    . "<div class='does'>" . ($on ? "<a class='btn' href='gym.php'>Train here</a><a class='btn ghost' href='monorail.php'>Leave</a>" : ($me['trip'] ? "<a class='btn ghost' href='monorail.php'>See the journey</a>" : "<a class='btn' href='monorail.php?to=0#go'>Go there</a>")) . '</div></div>'
    . $stage(island_scene($isle, $phase, $plane, true));
if (!$isle['paid']) {
    echo "<section class='owed'><div><h4>The upkeep has not been paid</h4><p>There was not " . money_formatter($isle['upkeep']) . ' in the vault or in your pocket. Until there is, the gym bonus, the guards, the day&rsquo;s rest and building are stopped. The vault and the warehouse still open.</p></div>' . play_form('island.php', 'island', '<button>Pay ' . money_formatter($isle['upkeep']) . '</button>', ['do' => 'pay'], '', $token) . '</section>';
}
echo "<dl class='facts'><div><dt>Gym gains, anywhere</dt><dd>+" . island_gym($isle, false) . '%</dd></div><div><dt>Gym gains, on the island</dt><dd>+' . island_gym($isle, true) . '%</dd></div><div><dt>In the vault</dt><dd>' . money_formatter($isle['vault']) . '</dd></div><div><dt>Upkeep, ' . ($isle['paid'] ? 'next on ' . date('j M', $isle['paid_until']) : 'owed') . '</dt><dd>' . money_formatter($isle['upkeep']) . '</dd></div></dl>';

// today
$rested = $isle['rested'] === date('Y-m-d');
echo "<section class='today'><div><h4>Today</h4><p>" . ($rested ? 'You have had your rest. There will be another tomorrow.' : ($on ? 'One rest a day. Pick one.' : 'There is a rest waiting for you, one a day, when you get there.')) . '</p></div>';
foreach ($rested ? [] : island_rests($isle) as $k => $r) {
    echo play_form('island.php', 'island', "<button class='ghost'" . (!$on || !$isle['paid'] ? ' disabled' : '') . ">{$r['name']}, +{$r['percent']}% {$r['bar']}</button><small>{$r['line']}</small>", ['do' => 'rest', 'which' => $k], '', $token);
}
echo '</section>';

// the people
$days = $isle['unpaid_since'] > 0 ? max(1, (int)ceil(($isle['unpaid_since'] + MCC_ISLAND_NOTICE - time()) / 86400)) : 0;
echo "<section id='crew'><h4>Who works here</h4><p class='quiet'>" . ($isle['crew'] ? count($isle['crew']) . ' on the books, ' . money_formatter(island_wage($isle['crew'])) . ' a day' . ($isle['working'] ? ', next on ' . date('D H:i', $isle['wages_until']) : '') . '. ' : '') . 'Wages come out of the vault, or your pocket if it is short, and only on days you are about.</p>';
if ($isle['unpaid_since'] > 0) {
    echo "<div class='owed'><div><h4>Nobody has been paid</h4><p>So nobody is working. In " . ($days === 1 ? 'a day' : "{$days} days") . ' they go home.</p></div>' . play_form('island.php', 'island', '<button>Pay ' . money_formatter(island_wage($isle['crew'])) . '</button>', ['do' => 'wages'], '', $token) . '</div>';
}
echo "<ul class='parts crew'>";
$saves = island_upkeep($isle['spent']) - island_upkeep($isle['spent'], true);
foreach (MCC_ISLAND_STAFF as $key => [$name, $icon, $wage, [$part, $level], $line]) {
    $here = $isle[$key] > 0;
    $why = $isle[$part] < $level ? island_needs($key) . '.' : (!$isle['paid'] ? 'Pay the upkeep first.' : ($isle['unpaid_since'] > 0 ? 'Pay the others first.' : ($me['money'] < $wage ? 'You are ' . money_formatter($wage - $me['money']) . ' short.' : null)));
    echo '<li' . ($here ? " class='here'" : '') . '>' . ui_icon($icon, 26) . "<div><b>{$name}</b><p>" . e($line) . ($key === 'keeper' ? ' Today that is ' . money_formatter($saves) . ' a week, and she costs ' . money_formatter(7 * $wage) . '.' : '') . "</p></div><div class='ask'>"
        . ($here ? play_form('island.php', 'island', "<button class='ghost'>Let them go</button>", ['do' => 'fire', 'who' => $key], '', $token) . '<small>' . ($isle['working'] ? 'Working, ' . money_formatter($wage) . ' a day' : 'Not working') . '</small>'
            : play_form('island.php', 'island', '<button' . ($why !== null ? ' disabled' : '') . '>Hire, ' . money_formatter($wage) . ' a day</button>', ['do' => 'hire', 'who' => $key], '', $token) . '<small>' . ($why ?? 'The first day is paid now.') . '</small>') . '</div></li>';
}
echo '</ul></section>';

// the vault and the warehouse
$holds = MCC_ISLAND_VAULT[$isle['safe']];
echo "<div class='pair'><section id='vault'><h4>Vault</h4>";
if ($holds === 0) {
    echo '<p>Money you carry can be taken off you. Money in here cannot. <a href="#p-safe">Build one</a>.</p>';
} else {
    echo '<b class="sum">' . money_formatter($isle['vault']) . "</b><span class='bar' style='--v:" . min(100, (int)round($isle['vault'] / $holds * 100)) . "%'><i></i></span><p class='quiet'>Room for " . money_formatter($holds) . '. Nobody else can open it, and it earns nothing.</p>';
    if ($on) {
        $fit = max(0, min($me['money'], $holds - $isle['vault']));
        echo play_form('island.php', 'island', "<label for='m-in'>In</label><input type='number' id='m-in' name='amount' min='1' max='" . max(1, $fit) . "' value='" . max(1, $fit) . "' inputmode='numeric' /><button" . ($fit < 1 ? ' disabled' : '') . '>Put in</button>', ['do' => 'in'], 'move', $token)
            . play_form('island.php', 'island', "<label for='m-out'>Out</label><input type='number' id='m-out' name='amount' min='1' max='" . max(1, $isle['vault']) . "' value='" . max(1, $isle['vault']) . "' inputmode='numeric' /><button class='ghost'" . ($isle['vault'] < 1 ? ' disabled' : '') . '>Take out</button>', ['do' => 'out'], 'move', $token);
    } else {
        echo '<p>You have to be on the island to open it.</p>';
    }
}
$goods = island_goods($userid);
$in = array_sum(array_column($goods, 'qty'));
$most = MCC_ISLAND_STORE[$isle['store']];
echo "</section><section id='store'><h4>Warehouse</h4>";
if ($most === 0) {
    echo '<p>Somewhere to keep crates until a price comes round. <a href="#p-store">Build one</a>.</p>';
} else {
    $crates = function (string $good, string $line, int $n, string $do, string $label, string $class) use ($token): string {
        $what = e(strtolower(MCC_TRADE_GOODS[$good][0]));
        return "<div class='crate'><span>" . e(MCC_TRADE_GOODS[$good][0]) . "<small>{$line}</small></span>" . ($do === '' ? '' : play_form('island.php', 'island', "<input type='number' name='qty' min='1' max='" . max(1, $n) . "' value='" . max(1, $n) . "' aria-label='How many {$what} to {$do}' inputmode='numeric' /><button class='{$class}'" . ($n < 1 ? ' disabled' : '') . ">{$label}</button>", ['do' => $do, 'good' => $good], 'move', $token)) . '</div>';
    };
    echo "<b class='sum'>{$in} of {$most} crates</b><span class='bar' style='--v:" . min(100, (int)round($in / $most * 100)) . "%'><i></i></span>";
    foreach ($goods as $good => $c) {
        echo $crates($good, "{$c['qty']} in, " . money_formatter($c['paid']) . ' paid', $c['qty'], $on ? 'take' : '', 'Take', 'ghost');
    }
    $mine = $on ? trade_cargo($userid) : [];
    echo $mine ? '<h5>With you</h5>' : ($goods ? '' : '<p class="quiet">Empty. Bring something with you next time.</p>');
    foreach ($mine as $good => $c) {
        echo $crates($good, "{$c['qty']} with you" . (MCC_TRADE_GOODS[$good][4] === 'hot' ? ', contraband' : ''), max(0, min($c['qty'], $most - $in)), 'store', 'Store', '');
    }
}
echo '</section></div>';

// building
$built = array_sum(array_map(fn ($k) => $isle[$k], array_keys(MCC_ISLAND_PARTS)));
$all = array_sum(array_map(fn ($p) => count($p[2]), MCC_ISLAND_PARTS));
echo '<h4>' . ($built === $all ? 'Finished' : 'Build') . '</h4><p class="quiet">' . ($built === $all ? 'All of it, and paid for: ' . money_formatter($isle['spent']) . '.' : "{$built} of {$all} built. Paid up front from your pocket, and half of one percent is added to the week&rsquo;s upkeep. None of it can be sold again.") . "</p><ul class='parts'>";
foreach (MCC_ISLAND_PARTS + MCC_ISLAND_LUXURIES as $key => [$name, $icon, $steps]) {
    if ($key === 'pool') {
        echo "</ul><h4 id='pleasure'>For pleasure</h4><p class='quiet'>Nobody needs any of this. Everybody who rows past will see it.</p><ul class='parts'>";
    }
    $at = $isle[$key];
    $next = $steps[$at] ?? null;
    $why = island_blocked($isle, $key, $me['level']) ?? (!$isle['paid'] ? 'Pay the upkeep first.' : ($me['money'] < $next[0] ? 'You are ' . money_formatter($next[0] - $me['money']) . ' short.' : null));
    $gives = match ($key) {
        'ground' => ' Gym gains go up 3 points, 5 on the island.',
        'house' => ' The day&rsquo;s rest gives ' . ($at + 1) * MCC_ISLAND_REST . '% of your will.',
        'garden' => ' The day&rsquo;s rest gives ' . ($at + 1) * MCC_ISLAND_REST . '% of your energy.',
        default => '',
    };
    echo "<li id='p-{$key}'>" . ui_icon($icon, 26) . "<div><b>{$name}</b>" . $pips($at, count($steps)) . ($at > 0 ? '<p>' . e($steps[$at - 1][2]) . '</p>' : '') . ($next !== null ? '<p class="next">' . ($at > 0 ? 'Next: ' : '') . e($next[2]) . $gives . '</p>' : '') . '</div>'
        . ($next === null ? "<span class='done'>" . ui_icon('check', 18) . 'Done</span>' : "<div class='ask'>" . play_form('island.php', 'island', '<button' . ($why !== null ? ' disabled' : '') . '>Build, ' . money_formatter($next[0]) . '</button>', ['do' => 'build', 'part' => $key, 'from' => $at], '', $token) . ($why !== null ? "<small>{$why}</small>" : '') . '</div>') . '</li>';
}
echo '</ul>';

// guests
echo "<h4>Guests</h4><p class='quiet'>A friend on the list can see the place and swim once a day, which puts back " . island_swim($isle['pool']) . '% of their will. They cannot open anything. The list takes ' . island_list($isle) . '.</p>'
    . play_form('island.php', 'island', "<label>Name or number<input type='text' name='who' maxlength='40' required /></label><button class='ghost'>Ask them over</button>", ['do' => 'ask'], 'row', $token);
$guests = island_guests($userid);
if ($guests) {
    echo "<ul class='calls'>";
    foreach ($guests as $g) {
        echo "<li><a href='viewuser.php?u={$g['userid']}'>" . e($g['username']) . '</a>' . play_form('island.php', 'island', "<button class='ghost'>Take off the list</button>", ['do' => 'drop', 'who' => $g['userid']], '', $token) . '</li>';
    }
    echo '</ul>';
}
echo "<section class='today door'><div><h4>Rowing past</h4><p>" . ($isle['closed'] ? 'Closed. Only the friends on your list can see it.' : 'Anybody can look at it from the water, and it is on your profile. They are not told what is in the vault or the warehouse, who guards them, or whether you are here.') . '</p></div>'
    . play_form('island.php', 'island', "<button class='ghost'>" . ($isle['closed'] ? 'Let people look' : 'Close it to strangers') . '</button>', ['do' => 'door', 'shut' => $isle['closed'] ? 0 : 1], '', $token) . '</section>' . $row_past($userid);
echo $calls . "<details class='rename' id='rename'><summary>Rename the island</summary>" . play_form('island.php', 'island', "<label>New name<input type='text' name='name' maxlength='24' value='" . e($isle['name']) . "' required /></label><button class='ghost'>Rename</button>", ['do' => 'name'], 'row', $token) . '</details>';
$h->endpage();
