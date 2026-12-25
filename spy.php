<?php
declare(strict_types=1);
/**
 * LMCodes: double agents. What this page shows depends on who is looking: somebody who has been asked, somebody who is inside, whoever
 * sent them, whoever is looking for them, or a member with a vote. The rules are in engine/mods/Spies.php and SpiesDesk.php, the
 * looks in SpiesView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();

$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['yes', 'no', 'out', 'stay', 'home', 'report', 'told', 'ask', 'recall', 'hire', 'expose', 'plant', 'accuse', 'vote', 'answer'], '', $_POST);
    $gang = (int)$ir['gang'];
    $no = fn (string $title, string $why): string => play_outcome('info', $title, e($why));
    if (!verify_csrf_code('spy', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'yes' || $do === 'no') {
        $r = spy_answer($userid, $do === 'yes');
        $said = is_string($r) ? $no('Not like that', $r) : ($r['yes'] ? play_outcome('win', 'You slam the door', 'Hard enough for the neighbours. You are nobody\'s now, as far as anybody knows. Next stop: ' . e($r['target']) . '.') : play_outcome('info', 'You burn the note', 'Nobody asks you about it again.'));
    } elseif ($do === 'out') {
        $r = spy_exit($userid);
        if (is_string($r)) {
            $said = $no('Not yet', $r);
        } else {
            $home = $r['home'] ? ' Your chair at ' . e($r['name']) . ' is as you left it, and somebody has put a cushion on it.' : '';
            $said = match ($r['how']) {
                'home' => play_outcome($r['pay'] > 0 ? 'jackpot' : 'win', 'You are out', 'Coat, hat, back stairs. By the time they lay the table for one too many, you are across the river.' . $home, ['money' => $r['pay']]),
                'ran' => play_outcome('win', 'Out by the window', 'You could hear them moving the chairs. You are paid half, because everybody will know by morning.' . $home, ['money' => $r['pay']]),
                default => play_outcome('info', 'You give it up', 'They never did open the door.' . $home),
            };
        }
    } elseif ($do === 'home') {
        $r = spy_go_home($userid);
        $said = is_string($r) ? $no('Not tonight', $r) : play_outcome('win', 'Home', 'Everybody at ' . e($r['name']) . ' pretends that they are not pleased.');
    } elseif ($do === 'stay') {
        $r = spy_stay($userid);
        $said = is_string($r) ? $no('Not like that', $r) : play_outcome('win', 'You stay', 'You put the good pen away. ' . e($r['name']) . ' will never know what they nearly had, and you will not tell them.');
    } elseif ($do === 'report') {
        $kind = in_choice('kind', array_keys(MCC_SPY_KINDS), '', $_POST);
        $r = spy_report($userid, $kind, $kind === 'block' ? in_int('ref', 0, $_POST) : 0, in_int('careful', 0, $_POST) === 1);
        if (is_string($r)) {
            $said = $no('Not sent', $r);
        } else {
            $n = count($r['traces']);
            $said = play_outcome('win', 'Posted', '<i>' . e($r['text']) . '</i><br />' . $r['points'] . ($r['points'] === 1 ? ' point. ' : ' points. ') . ($n === 0 ? 'You left nothing behind.' : ($n === 1 ? 'You left a trace.' : "You left {$n} traces.")), ['energy' => -$r['energy']]);
        }
    } elseif ($do === 'told') {
        $r = spy_told_do($userid, in_int('id', 0, $_POST), in_choice('way', ['send', 'ask', 'leave'], '', $_POST));
        $said = is_string($r) ? $no('Too late', $r) : match ($r['do']) {
            'send' => play_outcome('win', 'Passed on', "{$r['points']} points. If it was only talk, that is the end of it."),
            'ask' => $r['same'] ? play_outcome('win', 'It is only talk', 'Three people have heard it, and they all tell it the same way. It is safe to send.', ['energy' => -$r['energy']]) : play_outcome('lose', 'It is a story', 'Three people have heard it, and no two of them quite the same. Yours has your name on it.', ['energy' => -$r['energy']]),
            default => play_outcome('info', 'You forget it', 'It was probably nothing.'),
        };
    } elseif ($do === 'ask') {
        $r = spy_ask($gang, $userid, in_int('who', 0, $_POST), in_int('target', 0, $_POST), gang_amount(in_str('purse', 20, '', $_POST)));
        $said = $r['ok'] ? play_outcome('win', 'You have a quiet word', e($r['name']) . ' says they will think about ' . e($r['target']) . '. If they do it, you will know: it will be loud.') : $no('You think better of it', $r['why']);
    } elseif ($do === 'recall') {
        $r = spy_recall($gang, $userid, in_int('id', 0, $_POST));
        $said = !$r['ok'] ? $no('Nobody to call', $r['why']) : ($r['how'] === 'off' ? play_outcome('info', 'Taken back', 'You never said a word, and neither did they.')
            : play_outcome('win', 'Called home', e($r['name']) . ($r['how'] === 'ran' ? ' comes out by the window, with the chairs already out.' : ' puts down their cup, says goodnight, and does not go back.') . ($r['pay'] > 0 ? ' They are paid ' . money_formatter($r['pay']) . ' out of the purse.' : '') . ($r['home'] ? '' : ' There is no room here for them until somebody makes some.')));
    } elseif ($do === 'hire') {
        $r = spy_hire($userid, in_int('target', 0, $_POST));
        $said = is_string($r) ? $no('Mrs Ambler shakes her head', $r) : play_outcome('win', 'Two dozen envelopes, please', 'She wraps them herself, and writes an address inside the lid. Now get yourself into ' . e($r['target']) . '.');
    } elseif ($do === 'expose') {
        $r = pact_expose($gang, $userid, in_int('report', 0, $_POST));
        $said = $r['ok'] ? play_outcome('win', 'It is in the paper', 'Everybody in the city now knows what ' . e($r['a']) . ' and ' . e($r['b']) . ' signed.') : $no('Not printed', $r['why']);
    } elseif ($do === 'plant') {
        $who = is_array($_POST['who'] ?? null) ? array_filter(array_slice($_POST['who'], 0, 200, true), 'is_string') : [];
        $r = spy_plant($gang, $userid, in_choice('bait', array_keys(MCC_SPY_BAITS), '', $_POST), array_map('intval', $who));
        $said = $r['ok'] ? play_outcome('win', 'Told', "{$r['count']} people have heard it, and each thinks they are the only one who listens. It cost the vault " . money_formatter($r['cost']) . '.') : $no('You change the subject', $r['why']);
    } elseif ($do === 'accuse') {
        $r = spy_accuse($gang, $userid, in_int('who', 0, $_POST), in_choice('sentence', array_keys(MCC_SPY_SENTENCES), '', $_POST));
        $said = $r['ok'] ? play_outcome('info', 'The chairs are out', 'Everybody has been told, ' . e($r['name']) . ' among them. It is not up to you any more.') : $no('You keep the name to yourself', $r['why']);
    } elseif ($do === 'vote') {
        $r = spy_vote($userid, in_int('id', 0, $_POST), in_int('guilty', 0, $_POST) === 1);
        $end = is_array($r) ? ($r['end'] ?? '') : '';
        $said = is_string($r) ? $no('No vote', $r) : match ($end) {
            'guilty' => play_outcome('win', 'It was them', 'Yours was the last vote. The letters were in the lining of the coat.'),
            'wrong' => play_outcome('lose', 'It was not them', 'Yours was the last vote. They turned out the pockets, and there was only a birthday card, signed by everybody in the room.'),
            'clear' => play_outcome('info', 'Let off', 'Yours was the last vote. Somebody puts the kettle on.'),
            default => play_outcome('info', 'You put your hand up', $r['guilty'] ? 'For.' : 'Against.'),
        };
    } elseif ($do === 'answer') {
        $r = spy_hearing_answer($userid, in_int('id', 0, $_POST), in_choice('answer', array_keys(MCC_SPY_ANSWERS), '', $_POST));
        $said = is_string($r) ? $no('Nobody is listening', $r) : play_outcome('info', 'You say your piece', 'It goes very quiet.');
    }
    player_refresh();
}

$gang = (int)$ir['gang'];
$m = spy_live($userid);
$g = $gang > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]) : null;
if ($m !== null && !($m['state'] === 'in' && (int)$m['target'] === $gang && $g !== null && (int)$g['gangPRESIDENT'] !== $userid)) {
    $m = spy_try(fn () => spy_sync($m, $now));                                         // not where they were when it was written down
}
$powers = $g !== null ? gang_powers($g, $userid) : ['can' => [], 'role' => ''];
$spying = $m !== null && $m['state'] === 'in';
$desk = !$spying && $g !== null && gang_can($powers, 'kick');
$office = !$spying && $g !== null && gang_can($powers, 'war');
$read = fn (): array => $g !== null ? $db->all('SELECT * FROM `v4_spy_hearings` WHERE `gang` = ? ORDER BY `live` IS NULL, `id` DESC LIMIT ' . ($desk ? 7 : 1), [$gang]) : [];
$heard = $read();                                                     // the one that is on, if there is one, and the last few for the desk
$hearing = (int)($heard[0]['live'] ?? 0) === 1 ? $heard[0] : null;
if ($hearing !== null && (int)$hearing['ends'] <= $now) {
    spy_try(fn () => spy_hearing_settle((int)$hearing['id'], $now));
    $hearing = null;
    $heard = $read();
}
$members = $g !== null && ($desk || $spying || $office) ? spy_members($gang) : [];
$traces = $g !== null && ($desk || ($hearing !== null && !$spying)) ? spy_gang_traces($gang, $now) : [];

echo "<div class='spy'><h3>Double agents</h3><p class='lede'>" . ($spying ? 'Smile. Pass the salt. Remember what you see.' : 'Somebody leaves one gang, is taken in by another, and writes home.') . '</p>' . $said;
if ($m !== null && $m['state'] === 'asked') {
    echo spy_view_asked($m, $now);
} elseif ($m !== null && $m['state'] === 'out') {
    echo spy_view_out($m, $db->value('SELECT 1 FROM `applications` WHERE `appUSER` = ? AND `appGANG` = ? LIMIT 1', [$userid, (int)$m['target']]) !== null, $now);
} elseif ($gang === 0 && ($kept = spy_kept($userid)) !== null) {
    echo "<section class='brief'><h4>Your chair is still there</h4><p><b>" . e(gang_plain($kept['home_name'])) . '</b> have kept it, with your days and your rank, until ' . date('l j F', (int)$kept['ended'] + MCC_SPY_KEPT_DAYS * 86400) . '.</p>' . spy_form('home', "<button class='big'>Go home</button>") . '</section>';
}
if ($hearing !== null) {
    $vote = $db->value('SELECT `guilty` FROM `v4_spy_votes` WHERE `hearing` = ? AND `userid` = ?', [(int)$hearing['id'], $userid]);
    echo spy_view_hearing($hearing, $desk || $spying ? null : $traces, $vote === null ? null : (int)$vote, $ir);
}
if ($spying) {
    echo spy_view_in($m, ['members' => $members, 'traces' => spy_own_traces((int)$m['id'], $now), 'reports' => $db->all('SELECT * FROM `v4_spy_reports` WHERE `spy` = ? ORDER BY `id` DESC LIMIT 30', [(int)$m['id']]), 'told' => spy_told((int)$m['id'], $now),
        'hot' => $hearing !== null && (int)$hearing['accused'] === $userid, 'blocks' => spy_blocks($gang, $userid)], $now);
}
if ($desk) {
    echo spy_view_desk(['gang' => $gang, 'members' => $members, 'traces' => $traces, 'stories' => spy_stories($gang, $now), 'hearing' => $hearing, 'past' => array_slice(array_filter($heard, fn (array $h): bool => $h['live'] === null), 0, 6)], $now);
}
$targets = $office || (!$spying && $gang === 0) ? $db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangCAPACITY`, `x`.`charter`, COUNT(*) AS `size` FROM `gangs` AS `g` INNER JOIN `users` AS `u` ON `u`.`gang` = `g`.`gangID` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID`
    WHERE `g`.`gangID` <> ? GROUP BY `g`.`gangID`, `g`.`gangNAME`, `g`.`gangCAPACITY`, `x`.`charter` HAVING `size` >= ? ORDER BY `x`.`charter` IS NOT NULL, `size` DESC, `g`.`gangID` LIMIT 200', [$gang, MCC_SPY_SIZE]) : [];
if ($office) {
    $agents = $db->all("SELECT `s`.*, COALESCE(`u`.`username`, 'Somebody who is gone') AS `username`, (SELECT MAX(`p`.`signed`) FROM `v4_pacts` AS `p` WHERE `p`.`state` = 'on' AND ((`p`.`a` = `s`.`home` AND `p`.`b` = `s`.`target`) OR (`p`.`b` = `s`.`home` AND `p`.`a` = `s`.`target`)) AND `p`.`terms` LIKE '%\"spies\"%') AS `promised` FROM `v4_spies` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`home` = ? AND `s`.`role` <> 'plain' AND `s`.`handler` > 0 AND (`s`.`live` = 1 OR `s`.`state` = 'asked' OR `s`.`ended` > ?) ORDER BY `s`.`id` DESC LIMIT 6", [$gang, $now - 14 * 86400]);
    $letters = [];
    if ($agents) {
        foreach ($db->all("SELECT `r`.*, (`r`.`kind` = 'pact' AND `p`.`state` = 'on' AND `p`.`hidden` = 1) AS `quiet` FROM `v4_spy_reports` AS `r` LEFT JOIN `v4_pacts` AS `p` ON `r`.`kind` = 'pact' AND `p`.`id` = `r`.`ref` WHERE `r`.`spy` IN (" . implode(', ', array_map(fn (array $a): int => (int)$a['id'], $agents)) . ') ORDER BY `r`.`id` DESC LIMIT 40') as $r) {
            $letters[(int)$r['spy']][] = $r;
        }
    }
    foreach ($members as &$x) {
        $x['vice'] = (int)$x['userid'] === (int)$g['gangVICEPRES'];
    }
    unset($x);
    echo spy_view_office(['me' => $userid, 'agents' => $agents, 'letters' => $letters, 'members' => $members, 'targets' => $targets, 'powers' => $powers], $now);
}
if ($m === null && !$office) {
    echo spy_view_ambler($targets, $ir, $gang === 0 && spy_busy($userid));
}
if ($gang > 0 && !$desk && !$spying && $hearing === null) {
    echo "<p class='quiet'>Whoever may throw people out of your gang looks for spies here. If it comes to a hearing, you have a vote.</p>";
}
echo spy_view_faces($db->all("SELECT `h`.`accused`, `h`.`name`, `h`.`ends`, `h`.`sent_by`, COALESCE(`g`.`gangNAME`, 'a gang that is no more') AS `gangNAME` FROM `v4_spy_hearings` AS `h` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`accused` WHERE `h`.`state` = 'guilty' AND `h`.`ends` > ? ORDER BY `h`.`ends` DESC LIMIT 6", [$now - 60 * 86400]));
echo "<p class='spy-more'><a href='pacts.php'>Treaties</a> say whether two gangs may spy on each other at all.</p></div>";
$h->endpage();
