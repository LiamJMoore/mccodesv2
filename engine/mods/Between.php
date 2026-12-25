<?php
declare(strict_types=1);

/**
 * LMCodes: what there is between two people, on a profile: whether they are friends, what has passed between them, and a week's peace.
 *
 * It says only what both of them have been told already: fights and what was taken in them, money, gold and things sent, goods bought on
 * the market, crews they were both in. Never a burglary, a bounty, a hired killer or a picture, whose whole point is that one of the two
 * does not know. Nobody else sees any of it.
 *
 * Peace is offered by one and is on when the other has said yes, for MCC_PEACE_DAYS: neither can start a fight with the other
 * (fight_refusal() asks peace_holds()). It gives way to a war between their gangs, and to a price that somebody else has put on the
 * one who is attacked. An offer that was refused looks to whoever made it like one that was not answered. A fight already begun when
 * they shake hands is finished.
 */
const MCC_PEACE_DAYS = 7;
const MCC_PEACE_OFFER_DAYS = 3;            // how long an offer stands, and how soon it can be made again
const MCC_PEACE_AFTER = 30;                // days since the two last fought: past that there is nothing to make peace about
const MCC_PEACE_OFFERS_DAY = 5;            // offers one player may make in a day
const MCC_RIVAL_DAYS = 30;                 // what counts as recent between rivals...
const MCC_RIVAL_LAST = 14;                 // ...with the last of it no longer ago than this...
const MCC_RIVAL_WINS = 2;                  // ...and at least this many to each side, the lesser with half of the greater

// ---- peace

/** Until when there is peace between two players, or 0. One query. */
function peace_until(int $one, int $other): int
{
    global $db;
    return (int)$db->value("SELECT `until` FROM `v4_peace` WHERE `a` = ? AND `b` = ? AND `state` = 'on' AND `until` > ?", [min($one, $other), max($one, $other), time()], 0);
}

/** Until when peace stops $me from starting on $them, or 0 where there is none, or something comes before it. Both are rows with userid, user_level and gang. */
function peace_holds(array $me, array $them): int
{
    global $db;
    if ((int)$me['user_level'] === 0 || (int)$them['user_level'] === 0) {
        return 0;
    }
    $until = peace_until((int)$me['userid'], (int)$them['userid']);
    return $until > 0 && !fight_at_war((int)$me['gang'], (int)$them['gang'])
        && $db->value("SELECT 1 FROM `v3_bounties` WHERE `target` = ? AND `status` = 'open' AND `placer` <> ? LIMIT 1", [(int)$them['userid'], (int)$me['userid']]) === null ? $until : 0;
}

/** Offer peace. 'offered', 'peace' when the other had offered first, or ['why' => words]. */
function peace_offer(int $me, int $who): string|array
{
    global $db;
    return $db->transaction(function () use ($db, $me, $who): string|array {
        $now = time();
        $two = friend_lock($me, $who);
        if ($me === $who || !isset($two[$me], $two[$who]) || (int)$two[$who]['user_level'] === 0) {
            return ['why' => 'There is nobody there to shake hands with.'];
        }
        [$a, $b, $mine] = [min($me, $who), max($me, $who), $me < $who ? 'a' : 'b'];
        $theirs = $mine === 'a' ? 'b' : 'a';
        $p = $db->row('SELECT * FROM `v4_peace` WHERE `a` = ? AND `b` = ?', [$a, $b]);
        if ($p !== null && $p['state'] === 'on' && (int)$p['until'] > $now) {
            return ['why' => 'There is peace between you already.'];
        }
        $stands = $p !== null && $p['state'] !== 'on' && (int)$p['at'] > $now - MCC_PEACE_OFFER_DAYS * 86400;
        if ($stands && $p['state'] === 'ask' && (int)$p['by'] === $who) {
            peace_shake($two, $me, $who);
            return 'peace';
        }
        if ($stands && (int)$p['by'] === $me) {
            return ['why' => 'You have offered. It is up to them now.'];
        }
        if ($db->value('SELECT 1 FROM `attacklogs` WHERE ((`attacker` = ? AND `attacked` = ?) OR (`attacker` = ? AND `attacked` = ?)) AND `time` > ? LIMIT 1', [$me, $who, $who, $me, $now - MCC_PEACE_AFTER * 86400]) === null) {
            return ['why' => 'You two have not fought lately. There is nothing to make peace about.'];
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_peace` WHERE `by` = ? AND `at` > ?', [$me, $now - 86400]) >= MCC_PEACE_OFFERS_DAY) {
            return ['why' => 'You have made ' . MCC_PEACE_OFFERS_DAY . ' offers today. Any more and people will think that you are frightened.'];
        }
        $quiet = talk_ignores($who, $me);              // they will not hear from this player, who is not told so
        $tell = !$quiet && (int)($p["{$theirs}_told"] ?? 0) <= $now - MCC_PEACE_OFFER_DAYS * 86400;
        $told = [$mine => (int)($p["{$mine}_told"] ?? 0), $theirs => $tell ? $now : (int)($p["{$theirs}_told"] ?? 0)];
        $db->run('REPLACE INTO `v4_peace` (`a`, `b`, `state`, `by`, `at`, `until`, `a_told`, `b_told`) VALUES (?, ?, ?, ?, ?, 0, ?, ?)', [$a, $b, $quiet ? 'no' : 'ask', $me, $now, $told['a'], $told['b']]);
        if ($tell) {
            event_add($who, "<a href='viewuser.php?u={$me}#between'>" . e((string)$two[$me]['username']) . '</a> offers you ' . MCC_PEACE_DAYS . " days of peace: neither of you starts a fight with the other. <a href='viewuser.php?u={$me}#between'>Yes or no</a>. The offer stands for " . MCC_PEACE_OFFER_DAYS . ' days.');
        }
        return 'offered';
    });
}

/** Both have said yes. $two from friend_lock(); $offered is who hears about it. */
function peace_shake(array $two, int $me, int $offered): void
{
    global $db;
    $until = time() + MCC_PEACE_DAYS * 86400;
    $db->exec("UPDATE `v4_peace` SET `state` = 'on', `until` = ? WHERE `a` = ? AND `b` = ?", [$until, min($me, $offered), max($me, $offered)]);
    event_add($offered, "<a href='viewuser.php?u={$me}#between'>" . e((string)$two[$me]['username']) . '</a> shook on it. There is peace between you until ' . date('l j F, g:i a', $until) . '.');
}

/** Answer an offer. Null when done, or why not. */
function peace_answer(int $me, int $who, bool $yes): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $me, $who, $yes): ?string {
        $two = friend_lock($me, $who);
        $p = $db->row("SELECT * FROM `v4_peace` WHERE `a` = ? AND `b` = ? AND `state` = 'ask' AND `by` = ? AND `at` > ?", [min($me, $who), max($me, $who), $who, time() - MCC_PEACE_OFFER_DAYS * 86400]);
        if ($p === null || !isset($two[$me], $two[$who])) {
            return peace_until($me, $who) > 0 ? 'There is peace between you already.' : 'That offer is not there any more.';
        }
        $yes ? peace_shake($two, $me, $who) : $db->exec("UPDATE `v4_peace` SET `state` = 'no' WHERE `a` = ? AND `b` = ?", [$p['a'], $p['b']]);
        return null;
    });
}

// ---- what has passed between them

/**
 * Where the two stand now, friends, asks and peace, from three rows of between_record()'s query: each has four numbers, 0 for whatever there is none of.
 * The first is since when they are friends, whether the other is in my album, and when each has asked; the second whether the other takes asks; the third the peace.
 */
function between_stand(array $rows, int $me, int $who): array
{
    [$since, $listed, $sent, $asked] = $rows['ties'] ?? [0, 0, 0, 0];
    [$at, $until, $by, $state] = $rows['peace'] ?? [0, 0, 0, 0];              // state: 1 offered, 2 on, 3 refused
    $live = ($state === 1 || $state === 3) && $at > time() - MCC_PEACE_OFFER_DAYS * 86400;
    return ['friends' => $since, 'listed' => $listed === 1, 'sent' => $sent, 'asked' => $asked, 'takes' => ($rows['takes'][0] ?? 1) === 1,
        'peace' => $state === 2 && $until > time() ? $until : 0,
        'offered' => $live && $by === $me ? $at + MCC_PEACE_OFFER_DAYS * 86400 : 0,        // refused or not: it looks the same
        'offers' => $state === 1 && $live && $by === $who];
}

/**
 * The record between two players, from where each thing is written down when it happens. [kind => ['me' => [n, sum, last, lately], 'them' => [...]]], the side
 * being whoever did it. won and lost are attacks by that side; `took` is money taken in them. With it, how the two stand (between_stand()).
 * [record, standing]. One query, each part of it by a key on the pair: a profile has none to spare.
 */
function between_record(int $me, int $who): array
{
    global $db;
    $lately = time() - MCC_RIVAL_DAYS * 86400;
    $sql = $with = [];
    $add = function (string $kind, string $from, string $n, string $sum, string $last, array $values) use (&$sql, &$with, $me, $who): void {
        foreach ([['me', $me, $who], ['them', $who, $me]] as [$side, $x, $y]) {
            $sql[] = "SELECT '{$kind}' AS `kind`, '{$side}' AS `side`, {$n} AS `n`, {$sum} AS `sum`, {$last} AS `last`, " . (str_contains($from, 'attacklogs') ? "SUM(`time` > {$values[0]})" : '0') . " AS `lately` FROM {$from}";
            array_push($with, $x, $y);
        }
    };
    foreach (['won', 'lost'] as $k) {
        $add($k, "`attacklogs` WHERE `attacker` = ? AND `attacked` = ? AND `result` = '{$k}'", 'COUNT(*)', '0', 'MAX(`time`)', [$lately]);
    }
    $add('took', '`attacklogs` WHERE `attacker` = ? AND `attacked` = ? AND `stole` > 0', 'COUNT(*)', 'SUM(`stole`)', 'MAX(`time`)', [$lately]);
    $add('cash', '`cashxferlogs` WHERE `cxFROM` = ? AND `cxTO` = ?', 'COUNT(*)', 'SUM(`cxAMOUNT`)', 'MAX(`cxTIME`)', []);
    $add('bank', '`bankxferlogs` WHERE `cxFROM` = ? AND `cxTO` = ?', 'COUNT(*)', 'SUM(`cxAMOUNT`)', 'MAX(`cxTIME`)', []);
    $add('gold', '`crystalxferlogs` WHERE `cxFROM` = ? AND `cxTO` = ?', 'COUNT(*)', 'SUM(`cxAMOUNT`)', 'MAX(`cxTIME`)', []);
    $add('things', '`itemxferlogs` WHERE `ixFROM` = ? AND `ixTO` = ?', 'COUNT(*)', 'SUM(`ixQTY`)', 'MAX(`ixTIME`)', []);
    $add('sold', '`imbuylogs` WHERE `imbADDER` = ? AND `imbBUYER` = ?', 'COUNT(*)', '0', 'MAX(`imbTIME`)', []);
    $sql[] = "SELECT 'crew', 'me', COUNT(*), SUM(`h`.`state` = 'won'), MAX(`h`.`ended`), 0 FROM `v4_heist_crew` AS `x` INNER JOIN `v4_heist_crew` AS `y` ON `y`.`heist` = `x`.`heist` AND `y`.`userid` = ?
        INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `x`.`heist` AND `h`.`ended` > 0 AND `h`.`state` <> 'lobby' WHERE `x`.`userid` = ?";
    array_push($with, $who, $me);
    $ask = time() - MCC_FRIEND_ASK_DAYS * 86400;
    [$a, $b] = [min($me, $who), max($me, $who)];
    $sql[] = "SELECT 'stand', 'ties', COALESCE((SELECT `at` FROM `v4_friends` WHERE `a` = ? AND `b` = ?), 0), EXISTS (SELECT 1 FROM `friendslist` WHERE `fl_ADDER` = ? AND `fl_ADDED` = ?),
        COALESCE((SELECT `at` FROM `v4_friend_asks` WHERE `asker` = ? AND `target` = ? AND `shown` = 1 AND `at` > ?), 0), COALESCE((SELECT `at` FROM `v4_friend_asks` WHERE `asker` = ? AND `target` = ? AND `state` = 'open' AND `at` > ?), 0)";
    $sql[] = "SELECT 'stand', 'takes', `asks`, 0, 0, 0 FROM `v4_friend_prefs` WHERE `userid` = ?";
    $sql[] = "SELECT 'stand', 'peace', `at`, `until`, `by`, CASE `state` WHEN 'ask' THEN 1 WHEN 'on' THEN 2 ELSE 3 END FROM `v4_peace` WHERE `a` = ? AND `b` = ?";
    array_push($with, $a, $b, $me, $who, $me, $who, $ask, $who, $me, $ask, $who, $a, $b);
    $out = $stand = [];
    foreach ($db->all(implode(' UNION ALL ', $sql), $with) as $r) {
        if ($r['kind'] === 'stand') {
            $stand[$r['side']] = array_map('intval', [$r['n'], $r['sum'], $r['last'], $r['lately']]);
        } elseif ((int)$r['n'] > 0) {
            $out[$r['kind']][$r['side']] = array_map('intval', [$r['n'], $r['sum'], $r['last'], $r['lately']]);
        }
    }
    return [$out, between_stand($stand, $me, $who)];
}

/** The fights in a record: ['me' => fights I came out on top of, 'them' => theirs, 'last' => when, 'rivals' => bool]. Seeing somebody off counts for whoever was attacked. */
function between_score(array $rec): array
{
    $of = fn (string $k, string $side, int $what): int => $rec[$k][$side][$what] ?? 0;
    $me = $of('won', 'me', 0) + $of('lost', 'them', 0);
    $them = $of('won', 'them', 0) + $of('lost', 'me', 0);
    $last = max($of('won', 'me', 2), $of('lost', 'me', 2), $of('won', 'them', 2), $of('lost', 'them', 2));
    $near = [$of('won', 'me', 3) + $of('lost', 'them', 3), $of('won', 'them', 3) + $of('lost', 'me', 3)];
    return ['me' => $me, 'them' => $them, 'last' => $last, 'rivals' => $last > time() - MCC_RIVAL_LAST * 86400 && min($near) >= MCC_RIVAL_WINS && min($near) * 2 >= max($near)];
}

// ---- on the profile

/** One of the section's forms was sent. The card that says what came of it, or ''. $r: the row of whoever's profile it is. */
function between_act(int $userid, array $r): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['between'])) {
        return '';
    }
    $who = (int)$r['userid'];
    $name = e((string)$r['username']);
    if (!verify_csrf_code('between', in_str('verf', 64, '', $_POST))) {
        return play_expired();
    }
    $no = fn (?string $why, string $title, string $words = ''): string => $why === null ? play_outcome('info', $title, $words) : play_outcome('info', 'Not done', e($why));
    switch (in_choice('between', ['ask', 'yes', 'no', 'back', 'offer', 'shake', 'refuse'], '', $_POST)) {
        case 'ask':
            return friend_ask_said(friend_ask($userid, $who), $name);
        case 'yes':
            return $no(friend_answer($userid, $who, true), 'You are friends', "Each of you is in the other's album. <a href='friendslist.php'>Yours</a>");
        case 'no':
            return $no(friend_answer($userid, $who, false), 'No, then', "{$name} is not told.");
        case 'back':
            return friend_take_back($userid, $who) ? play_outcome('info', 'Taken back', 'You are not asking any more.') : play_outcome('info', 'Not done', 'You had not asked.');
        case 'offer':
            $got = peace_offer($userid, $who);
            return is_array($got) ? $no($got['why'], '') : ($got === 'peace' ? play_outcome('win', 'You shake on it', 'They had offered too. ' . MCC_PEACE_DAYS . ' days, starting now.') : play_outcome('info', 'Offered', "{$name} has " . MCC_PEACE_OFFER_DAYS . ' days to say yes. Until they do, nothing has changed.'));
        case 'shake':
            return $no(peace_answer($userid, $who, true), 'You shake on it', MCC_PEACE_DAYS . ' days, starting now. Neither of you starts a fight with the other.');
        case 'refuse':
            return $no(peace_answer($userid, $who, false), 'No peace', "{$name} is not told. The offer will run out by itself.");
    }
    return '';
}

/** A count in chalk: gates of five, up to twenty-five, and the number after that. */
function between_tally(int $n): string
{
    $show = min(25, $n);
    $out = '';
    for ($i = 0; $i < $show; $i++) {
        $gate = intdiv($i, 5) * 46;
        $lean = [1, -2, 2, -1][$i % 4];                // nobody chalks a straight line
        $out .= $i % 5 === 4 ? '<path d="M' . ($gate - 1) . ' 27L' . ($gate + 35) . ' 7"/>' : '<path d="M' . ($gate + 4 + $i % 5 * 8) . ' 4L' . ($gate + 4 + $i % 5 * 8 + $lean) . ' 30"/>';
    }
    $w = max(24, intdiv($show + 4, 5) * 46);
    return $show === 0 ? '' : "<svg class='bt-tally' viewBox='-4 0 {$w} 34' width='{$w}' height='34' aria-hidden='true'>{$out}</svg>";
}

/** The lines under the score, the latest first. $name is safe HTML. */
function between_lines(array $rec, string $name): array
{
    $lines = [];
    foreach (['me' => ['You', 'them'], 'them' => [$name, 'you']] as $side => [$did, $to]) {
        if (isset($rec['took'][$side])) {
            [$n, $sum, $last] = $rec['took'][$side];
            $lines[] = [$last, 'mask', "{$did} took <b>" . money_formatter($sum) . "</b> off {$to}" . ($n > 1 ? ", in {$n} muggings" : '')];
        }
        $things = $rec['things'][$side][1] ?? 0;
        $sent = array_values(array_filter([isset($rec['cash'][$side]) || isset($rec['bank'][$side]) ? '<b>' . money_formatter(($rec['cash'][$side][1] ?? 0) + ($rec['bank'][$side][1] ?? 0)) . '</b>' : '',
            isset($rec['gold'][$side]) ? '<b>' . number_format($rec['gold'][$side][1]) . '</b> gold' : '', $things > 0 ? '<b>' . number_format($things) . '</b> ' . ($things === 1 ? 'thing' : 'things') : '']));
        if ($sent) {
            $lines[] = [max($rec['cash'][$side][2] ?? 0, $rec['bank'][$side][2] ?? 0, $rec['gold'][$side][2] ?? 0, $rec['things'][$side][2] ?? 0), 'gift', "{$did} sent {$to} " . (count($sent) > 1 ? implode(', ', array_slice($sent, 0, -1)) . ' and ' . end($sent) : $sent[0])];
        }
        if (isset($rec['sold'][$side])) {
            [$n, , $last] = $rec['sold'][$side];
            $lines[] = [$last, 'cart', ($side === 'me' ? "{$name} bought from you" : "You bought from {$name}") . ' on the market' . ($n > 1 ? ', ' . number_format($n) . ' times' : '')];
        }
    }
    if (isset($rec['crew'])) {
        [$n, $won, $last] = $rec['crew']['me'];
        $lines[] = [$last, 'users', 'You were in ' . ($n === 1 ? 'a crew' : number_format($n) . ' crews') . ' together, and ' . ($won === 0 ? 'nothing came of it' : ($won === $n ? ($n === 1 ? 'it came off' : 'they all came off') : number_format($won) . ' came off'))];
    }
    usort($lines, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    return $lines;
}

/** Between the reader and whoever's profile this is. $said is what a form of its own has just done. One query. */
function between_section(array $ir, array $r, string $said): string
{
    [$me, $who, $name] = [(int)$ir['userid'], (int)$r['userid'], e((string)$r['username'])];
    [$rec, $s] = between_record($me, $who);
    $score = between_score($rec);
    $token = request_csrf_code('between');
    $form = fn (string $do, string $words, bool $plain = false): string => play_form("viewuser.php?u={$who}#between", 'between', '<button' . ($plain ? " class='ghost'" : '') . ">{$words}</button>", ['between' => $do], '', $token);
    $fought = $score['me'] + $score['them'] > 0;
    $tag = match (true) { $score['rivals'] => 'Rivals', $s['friends'] > 0 => 'Friends', default => '' };
    $out = "<section class='between' id='between'>{$said}<header><h4>Between you two</h4>" . ($tag !== '' ? "<b class='bt-tag" . ($score['rivals'] ? ' hot' : '') . "'>{$tag}</b>" : '') . '</header>';
    if ($fought) {
        $side = fn (string $who, int $n): string => "<div><span>{$who}</span><b>" . number_format($n) . '</b>' . between_tally($n) . '</div>';
        $out .= "<div class='bt-slate'>" . $side('You came out on top', $score['me']) . $side("{$name} did", $score['them'])
            . '<p>' . ($score['rivals'] ? 'Neither of you can leave it alone. ' : '') . 'You last fought ' . talk_when($score['last']) . '.</p></div>';
    }
    $lines = between_lines($rec, $name);
    if ($lines) {
        $out .= "<ul class='bt-lines'>" . implode('', array_map(fn (array $l): string => '<li>' . ui_icon($l[1], 20) . "<span>{$l[2]}.</span><small>" . talk_when($l[0]) . '</small></li>', $lines)) . '</ul>';
    } elseif (!$fought) {
        $out .= "<p class='quiet'>Nothing yet. You have never fought, traded or worked together.</p>";
    }
    if ((int)$r['user_level'] === 0 || cast_is($who)) {
        return $fought || $lines ? $out . '</section>' : '';     // computer-run, or one of the Twelve: nobody to ask, and nobody to shake hands with
    }
    // friends, and peace
    $out .= "<div class='bt-do'>";
    $out .= '<div>' . match (true) {
        $s['friends'] > 0 => "<p>Friends since " . date('j F Y', $s['friends']) . ".</p><a class='btn ghost' href='friendslist.php'>Your album</a>",
        $s['asked'] > 0 => "<p><b>{$name} would like to be friends.</b> They are not told if you say no.</p><div class='bt-two'>" . $form('yes', 'Yes') . $form('no', 'No', true) . '</div>',
        $s['sent'] > 0 => '<p>You asked to be friends ' . talk_when($s['sent']) . '. It is up to them.</p>' . $form('back', 'Take it back', true),
        !$s['takes'] => '<p>' . ($s['listed'] ? "In your album, from before anybody was asked. {$name} is" : "{$name} is") . ' not taking asks to be friends at the moment.</p>',
        default => '<p>' . ($s['listed'] ? 'In your album, from before anybody was asked. If they say yes, you are in theirs too.' : 'If they say yes, each of you is in the other\'s album.') . '</p>' . $form('ask', 'Ask to be friends', true),
    } . '</div>';
    $war = (int)$ir['gang'] > 0 && (int)$ir['gang'] === (int)$r['gang'];
    $out .= match (true) {
        $s['peace'] > 0 => "<div class='on'><p><b>Peace until " . date('l, g:i a', $s['peace']) . '.</b> Neither of you can start a fight with the other. A war between your gangs, or a price on a head, comes before it.</p></div>',
        $war => '',
        $s['offers'] => "<div class='on'><p><b>{$name} offers " . MCC_PEACE_DAYS . ' days of peace.</b> Neither of you starts a fight with the other, unless your gangs go to war or there is a price on a head.</p><div class=\'bt-two\'>' . $form('shake', 'Shake on it') . $form('refuse', 'No', true) . '</div></div>',
        $s['offered'] > 0 => '<div><p>You have offered ' . MCC_PEACE_DAYS . ' days of peace. The offer stands until ' . date('l, g:i a', $s['offered']) . '.</p></div>',
        $fought && $score['last'] > time() - MCC_PEACE_AFTER * 86400 => '<div><p>Enough, for now? ' . MCC_PEACE_DAYS . ' days in which neither of you starts on the other. They have to say yes.</p>' . $form('offer', 'Offer peace', true) . '</div>',
        default => '',
    };
    return $out . '</div></section>';
}
