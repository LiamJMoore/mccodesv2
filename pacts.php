<?php
declare(strict_types=1);
/**
 * LMCodes: treaties between gangs: the table, your own papers, the calls you have to answer, and the book of promises.
 *   pacts.php                 pacts.php?gang=ID   (what became of one gang's promises)
 * The rules are in engine/mods/Pacts.php, the looks in PactsView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$gang = (int)$ir['gang'];

$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['offer', 'sign', 'refuse', 'back', 'notice', 'tear', 'call', 'come'], '', $_POST);
    $pact = in_int('pact', 0, $_POST);
    $no = fn (string $title, array $r): string => play_outcome('info', $title, e($r['why']));
    if (!verify_csrf_code('pacts', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'offer') {
        $in = ['cut' => in_int('cut', 0, $_POST), 'days' => in_int('days', 0, $_POST), 'penalty' => in_int('penalty', 100, $_POST), 'bond' => gang_amount(in_str('bond', 20, '', $_POST)), 'dowry' => gang_amount(in_str('dowry', 20, '', $_POST))];
        foreach (['arms', 'cut_by', 'dowry_by'] as $k) {
            $in[$k] = in_str($k, 4, '', $_POST);
        }
        foreach (['war', 'blocks', 'spies', 'hidden'] as $k) {
            $in[$k] = in_int($k, 0, $_POST) === 1;
        }
        $r = pact_offer($gang, $userid, in_int('to', 0, $_POST), $in);
        $said = !$r['ok'] ? $no('Not sent', $r) : ($r['said'] === '' ? play_outcome('win', 'Sent across', e($r['name']) . ' have ' . MCC_PACT_OFFER_DAYS . ' days to sign it.') : play_outcome($r['signed'] ? 'win' : 'info', $r['signed'] ? 'Signed' : 'Handed back', e($r['said'])));
    } elseif ($do === 'sign') {
        $r = pact_sign($gang, $userid, $pact);
        $said = $r['ok'] ? play_outcome('win', 'Signed', 'You and ' . e($r['name']) . ' have a treaty. The city keeps a copy, and everything it says.', ['money' => 0]) : $no('Not signed', $r);
    } elseif ($do === 'refuse' || $do === 'back') {
        $r = pact_refuse($gang, $userid, $pact, $do === 'back');
        $said = $r['ok'] ? play_outcome('info', $do === 'back' ? 'Taken back' : 'Handed back', $do === 'back' ? 'You never said a word.' : 'Unsigned, and with your thanks.') : $no('Not now', $r);
    } elseif ($do === 'notice') {
        $r = pact_give_notice($gang, $userid, $pact);
        $said = $r['ok'] ? play_outcome('info', 'Notice given', 'Three days, and you shake hands with ' . e($r['name']) . '. Until then every word of it holds.') : $no('Not now', $r);
    } elseif ($do === 'tear') {
        $r = pact_tear($gang, $userid, $pact);
        $said = $r['ok'] ? play_outcome('lose', 'Torn up', 'It makes less noise than you expected. ' . ($r['cost'] > 0 ? money_formatter($r['cost']) . ' of your bond has gone to ' . e($r['name']) . '. ' : '') . 'It is in the book, and the book is never cleared.') : $no('Not now', $r);
    } elseif ($do === 'call') {
        $r = pact_call($gang, $userid, $pact, in_int('war', 0, $_POST));
        $said = $r['ok'] ? ($r['came'] ? play_outcome('win', 'They are coming', e($r['name']) . ' had their coats on before you finished.') : play_outcome('info', 'You have called', e($r['name']) . ' have ' . MCC_PACT_CALL_HOURS . ' hours to be at war with the same people. After that their word is broken.')) : $no('You put the receiver down', $r);
    } elseif ($do === 'come') {
        $r = pact_come($gang, $userid, in_int('call', 0, $_POST));
        $said = $r['ok'] ? play_outcome('win', 'You keep your word', 'You are at war with ' . e($r['name']) . '. It is in the book, on the good side.') : $no('Not now', $r);
    }
    player_refresh();
    $gang = (int)$ir['gang'];
}

// `ours`: where this gang has somebody inside, or on the step. Whoever sends people out is told of it before anything is signed; somebody who is here for another gang never is
$g = $gang > 0 ? $db->row("SELECT `g`.*, (SELECT GROUP_CONCAT(`s`.`target`) FROM `v4_spies` AS `s` WHERE `s`.`home` = `g`.`gangID` AND `s`.`live` = 1 AND `s`.`role` = 'spy' AND `s`.`handler` > 0 AND `s`.`state` IN ('out', 'in')
    AND NOT EXISTS (SELECT 1 FROM `v4_spies` AS `x` WHERE `x`.`userid` = ? AND `x`.`live` = 1 AND `x`.`role` = 'spy' AND `x`.`state` = 'in')) AS `ours` FROM `gangs` AS `g` WHERE `g`.`gangID` = ?", [$userid, $gang]) : null;
$powers = $g !== null ? gang_powers($g, $userid) : ['can' => [], 'role' => ''];
$boss = $powers['role'] === 'president';
$fights = $g !== null && gang_can($powers, 'war');
$mine = $offers = [];
if ($g !== null) {
    foreach ($db->all("SELECT * FROM `v4_pacts` WHERE (`a` = ? OR `b` = ?) AND (`state` = 'on' OR (`state` = 'offer' AND `offered` > ?)) ORDER BY `id` DESC LIMIT 12", [$gang, $gang, $now - MCC_PACT_OFFER_DAYS * 86400]) as $p) {
        $p['state'] === 'on' ? $mine[(int)$p['id']] = $p : $offers[(int)$p['id']] = $p;
    }
}
$ours = $fights ? array_filter(explode(',', (string)$g['ours'])) : [];
$who = in_int('gang', 0, $_GET);
$known = $db->all("SELECT * FROM `v4_pacts` WHERE (`state` = 'on' AND `hidden` = 0) OR (`state` = 'over' AND `how` = 'broken' AND `ended` > ?) ORDER BY `state` = 'on' DESC, `signed` DESC LIMIT 80", [$now - 30 * 86400]);
$open = array_filter($known, fn (array $p): bool => $p['state'] === 'on');
$over = array_filter($known, fn (array $p): bool => $p['state'] === 'over');
// a quiet treaty is known to the two who signed it, and to whoever has read a letter about it
$quiet = $fights ? $db->all("SELECT `p`.* FROM `v4_pacts` AS `p` WHERE `p`.`state` = 'on' AND `p`.`hidden` = 1 AND (`p`.`a` = ? OR `p`.`b` = ? OR `p`.`id` IN (SELECT `r`.`ref` FROM `v4_spy_reports` AS `r` INNER JOIN `v4_spies` AS `s` ON `s`.`id` = `r`.`spy` WHERE `s`.`home` = ? AND `r`.`kind` = 'pact')) LIMIT 20", [$gang, $gang, $gang])
    : array_filter($mine, fn (array $p): bool => (int)$p['hidden'] === 1);
$wars = gang_all_wars();
$lines = [];
foreach ([['broken', $over], ['pact', $open], ['quiet', $quiet]] as [$kind, $rows]) {
    foreach ($rows as $p) {
        $lines[min((int)$p['a'], (int)$p['b']) . '-' . max((int)$p['a'], (int)$p['b'])] = [(int)$p['a'], (int)$p['b'], $kind];
    }
}
foreach ($wars as $w) {
    $lines[min((int)$w['warDECLARER'], (int)$w['warDECLARED']) . '-' . max((int)$w['warDECLARER'], (int)$w['warDECLARED'])] = [(int)$w['warDECLARER'], (int)$w['warDECLARED'], 'war'];
}
$say = array_map('intval', array_slice(array_values(array_unique(array_filter(array_merge([$gang, $who], ...array_map(fn (array $l): array => [$l[0], $l[1]], array_values($lines)))))), 0, MCC_PACT_SEATS));
$marks = $say ? implode(', ', array_fill(0, count($say), '?')) : '0';
$gangs = array_column($db->all("SELECT `gangID`, `gangNAME`, `gangPREF` FROM `gangs` ORDER BY `gangID` = ? DESC, `gangID` IN ({$marks}) DESC, `gangNAME` LIKE '%(residents)', `gangRESPECT` DESC, `gangID` LIMIT 200", [$gang, ...$say]), null, 'gangID');
// at the table: the players' gangs, and whoever has something to do with the reader or with one of theirs. The other residents' are a line under it
$theirs = array_filter($gangs, fn (array $r): bool => resident_named(gang_plain($r['gangNAME'])));
$tied = array_fill_keys([$gang, $who], 1);
foreach ($lines as [$a, $b]) {
    if ($g === null || $a === $gang || $b === $gang || !isset($theirs[$a]) || !isset($theirs[$b])) {
        $tied += [$a => 1, $b => 1];
    }
}
$seats = array_slice(array_filter($gangs, fn (array $r): bool => !isset($theirs[(int)$r['gangID']]) || isset($tied[(int)$r['gangID']])), 0, MCC_PACT_SEATS, true);
$seats = count($seats) > 2 ? $seats : array_slice($seats + $gangs, 0, 8, true);          // two do not make a table, so some residents sit down with them

echo "<div class='pacts'><h3>Treaties</h3><p class='lede'>The city keeps a copy of every promise, and a list of who kept them.</p>{$said}";
if ($g !== null) {
    $calls = array_filter($mine, fn (array $p): bool => isset(pact_terms($p)['arms'])) ? pact_calls($gang) : [];
    if ($calls) {
        echo "<section class='summons' id='calls'><h4>You have been called</h4>";
        foreach ($calls as $c) {
            $cost = intdiv((int)$c['bond'] * (int)$c['penalty'], 100);
            echo '<p><b>' . e(gang_plain($c['caller_name'])) . '</b> are at war with <b>' . e(gang_plain($c['enemy_name'])) . '</b>, and you promised. You have <b>' . city_clock((int)$c['due'] - $now, true) . '</b>. After that the treaty is broken, by you' . ($cost > 0 ? ', and it costs ' . money_formatter($cost) : '') . '.</p>'
                . ($fights ? pact_form('come', "<button class='big'>Go to war beside them</button>", ['call' => (int)$c['id']]) : "<p class='quiet'>Whoever decides on war in your gang has to answer.</p>");
        }
        echo '</section>';
    }
}
echo count($seats) > 1 ? pact_map($seats, array_values($lines), $gang) . pact_others(array_diff_key($theirs, $seats)) : talk_empty('users', 'Nobody at the table', "It takes two gangs to have a treaty. <a href='creategang.php'>Start one of them</a>.");
if ($g !== null && $offers) {
    echo "<section id='offers'><h4>On the table</h4><div class='papers'>";
    foreach ($offers as $id => $p) {
        $in = (int)$p['b'] === $gang;
        $word = $in ? pact_record_line((int)$p['a']) : '';
        $need = pact_stake($p, 'b');
        $need_text = $need > 0 ? '<p>If you sign, ' . money_formatter($need) . ' leaves your vault now.</p>' : '';
        $them = (int)$p[$in ? 'a' : 'b'];
        $spy_text = in_array((string)$them, $ours, true) && isset(pact_terms($p)['spies']) ? "<p class='due'>It says no spies, and <a href='spy.php#agents'>you have somebody in there</a>. Signed, you would have " . intdiv(MCC_PACT_GRACE, 86400) . ' days to call them home. Found out after that, they break it.</p>' : '';
        echo pact_paper($p, $gang, $spy_text . (!$boss ? "<p>The president signs, or does not.</p>" : ($in ? $word . $need_text . "<div class='row'>" . pact_form('sign', '<button>Sign it</button>', ['pact' => $id]) . pact_form('refuse', "<button class='ghost'>Hand it back</button>", ['pact' => $id]) . '</div>' : pact_form('back', "<button class='ghost'>Take it back</button>", ['pact' => $id]))));
    }
    echo '</div></section>';
}
if ($g !== null) {
    echo '<section><h4>Your word</h4>';
    if (!$mine) {
        echo "<p class='quiet'>You have promised nobody anything. It is one way to keep a clean page.</p>";
    } else {
        echo "<div class='papers'>";
        $our_wars = array_values(array_filter($wars, fn (array $w): bool => (int)$w['warDECLARER'] === $gang || (int)$w['warDECLARED'] === $gang));
        foreach ($mine as $id => $p) {
            $side = pact_side($p, $gang);
            $them = gang_plain($p[pact_other($side) . '_name']);
            $under = '';
            $arms = pact_terms($p)['arms'] ?? null;
            foreach ($fights && $arms !== null ? $our_wars : [] as $w) {
                if ($arms === 'any' || (int)$w['warDECLARED'] === $gang) {
                    $enemy = gang_plain((int)$w['warDECLARER'] === $gang ? $w['defender'] : $w['declarer']);
                    $under .= pact_form('call', '<button>Call them to the war with ' . e($enemy) . '</button>', ['pact' => $id, 'war' => (int)$w['warID']]);
                }
            }
            if ($boss) {
                $cost = intdiv((int)$p["held_{$side}"] * (int)$p['penalty'], 100);
                $under .= '<details><summary>End it</summary>' . ($p['notice'] === '' && (int)$p['ends'] > $now + MCC_PACT_NOTICE ? pact_form('notice', "<button class='ghost'>Give three days' notice</button><small>Nobody has broken anything. Bonds come back.</small>", ['pact' => $id]) : '')
                    . pact_form('tear', "<button class='danger'>Tear it up now</button><small>" . ($cost > 0 ? money_formatter($cost) . ' of your bond goes to ' . e($them) . ', and it' : 'It') . ' is in the book for good.</small>', ['pact' => $id]) . '</details>';
            }
            echo pact_paper($p, $gang, $under);
        }
        echo '</div>';
    }
    if ($boss && count($mine) < MCC_PACT_MOST) {
        echo '<details class="write"' . ($who > 0 && $who !== $gang ? ' open' : '') . '><summary>Write a new one</summary>' . ($ours ? "<p class='due'><a href='spy.php#agents'>You have somebody</a> at " . e(implode(' and at ', array_map(fn (string $t): string => gang_plain($gangs[(int)$t]['gangNAME'] ?? 'a gang you can no longer find'), $ours))) . '. If you promise them no spies, call yours home first.</p>' : '') . pact_draft_form(array_diff_key($gangs, [$gang => 0]), (int)$g['gangMONEY'], $who) . '</details>';
    } elseif (!$boss) {
        echo "<p class='quiet'>Only the president signs.</p>";
    }
    echo '</section>';
}
echo "<section id='book'>";
$about = $gangs[$who] ?? null;
if ($who > 0) {
    $rows = $db->all('SELECT * FROM `v4_pact_book` WHERE `gang` = ? ORDER BY `id` DESC LIMIT 60', [$who]);
    $name = $about !== null ? gang_plain($about['gangNAME']) : ($rows ? gang_plain($rows[0]['gang_name']) : '');
    $w = count($rows) < 60 ? ['kept' => count(array_filter($rows, fn (array $r): bool => (int)$r['kept'] === 1)), 'broken' => count(array_filter($rows, fn (array $r): bool => (int)$r['kept'] === 0))] : pact_word($who);
    echo '<h4>The page for ' . ($name !== '' ? e($name) : 'nobody') . '</h4>' . (pact_manner($who) !== '' ? "<p class='manner'><b>" . (MCC_PACT_MANNERS[pact_manner($who)][0] ?? 'Hard to say') . '.</b> ' . e(MCC_PACT_MANNERS[pact_manner($who)][1] ?? '') . ' Residents run this one.</p>' : '');
    echo "<p class='tally'><b>{$w['kept']}</b> kept <b>{$w['broken']}</b> broken</p>" . ($rows ? pact_book_html($rows, false) : "<p class='quiet'>There is nothing on it.</p>") . "<p><a href='pacts.php#book'>The whole book</a></p>";
} else {
    $rows = $db->all('SELECT * FROM `v4_pact_book` ORDER BY `id` DESC LIMIT 12');
    echo '<h4>The book</h4>' . ($rows ? pact_book_html($rows, true) : "<p class='quiet'>Nobody has kept a promise yet, or broken one. The first line is always the most interesting.</p>");
}
// the last two that were broken, as they are now
$torn = array_filter($over, fn (array $p): bool => $who === 0 || pact_side($p, $who) !== '');
usort($torn, fn (array $x, array $y): int => (int)$y['ended'] <=> (int)$x['ended']);
$torn = array_slice($torn, 0, 2);
if ($torn) {
    echo "<h4 class='scraps'>In the wastebasket</h4><div class='papers'>" . implode('', array_map(fn (array $p): string => pact_paper($p, 0), $torn)) . '</div>';
}
echo "</section></div>";
$h->endpage();
