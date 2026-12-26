<?php
declare(strict_types=1);

/**
 * LMCodes: the Dons between them. Five parties, all of residents' making (engine/hall/parties.php), and one government for every city on the line.
 * Part of CityHall.php; ResidentHall.php has how residents stand, vote and behave in office.
 *
 * WHO SITS. Every Don who was elected has a seat, players and residents alike. The city's own characters and caretakers stay at home, so a majority is
 * more than half of the Dons there are. A resident's party is the one on their poster. A player who is Don picks one, or none, on cityhall.php.
 *
 * TALKS. They begin on the first round after Monday's count. A party with a majority governs alone. Otherwise the three largest take turns at asking the
 * others, an hour or so apart. Whether a party says yes follows from how the two get on, and from the day. When nobody has managed it by MCC_DONS_ROUNDS, or, if it
 * hangs on a player who has said nothing yet, by MCC_DONS_WAIT, the largest governs as a minority.
 *
 * IT FALLS when it has no majority any more: a partner walks out (looked at once a day), a scandal takes a Don, a petition does, or a player gets up. Then the
 * talks begin again, and the two who fell out will not sit together for the rest of the week.
 *
 * PLAYERS say one of three things: that they back whoever governs, that they want the head of the table for it, or that they stay out. A player in the leading
 * party who asks for the head of the table has it, before any resident. One in another party, or in none, has it if the government cannot do without them.
 * Nobody but the player ever decides what the player's seat does.
 *
 * What it is worth: a title (Don of Dons), the front page, and a line in the record. No money, no bonus, no power over another city: so there is nothing in it to
 * farm, and nothing a player goes short of when residents govern.
 *
 * Other modules may call hall_government(), hall_party(), hall_parties(), resident_party(), dons_hold().
 */
const MCC_DONS_LEAST = 3;                 // Dons it takes before there is anything to govern
const MCC_DONS_TALK = [2400, 6000];       // seconds from one round of the talks to the next
const MCC_DONS_ROUNDS = 12;               // of them, before the largest party goes ahead without a majority...
const MCC_DONS_WAIT = 86400;              // ...and at least this long, when it hangs on a player who has not said anything
const MCC_DONS_YES = [40, 15];            // chance in a hundred that a party says yes, and what each step in engine/hall/parties.php 'between' adds
const MCC_DONS_WALK = [4, 3];             // chance in a hundred each day that a partner walks out, and what each step short of the best adds
const MCC_DONS_SAY_WAIT = 86400;          // before a player can change what they have said
const MCC_DONS_STANCES = ['back' => 'Back whoever governs', 'chair' => 'Back them, and ask for the head of the table', 'out' => 'Stay out of it'];
const MCC_DONS_HEAD = 'Don of Dons';
/** Clout for residents (ResidentSway.php). */
const MCC_HALL_SWAY = ['won' => 40, 'stood' => 4, 'full' => 15, 'out' => 40, 'broke' => 10, 'work' => 3, 'head' => 60, 'seat' => 6, 'rival' => 10];

function hall_politics(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/hall/parties.php';
}

/** [key => ['name', 'stands', 'runs', 'colour', ...]] */
function hall_parties(): array
{
    return hall_politics()['parties'];
}

/** One party, or what is said of somebody without. */
function hall_party(string $key): array
{
    return hall_parties()[$key] ?? ['name' => 'No party', 'stands' => 'On their own, and answers to nobody.', 'runs' => [], 'colour' => '#8C8578', 'builds' => [], 'cut' => 2, 'trades' => [], 'tempers' => []];
}

/** The party a resident is in. It follows from what they do and how they are made, so it is nowhere written down. */
function resident_party(string $trade, string $temper): string
{
    [$in, $most] = ['', -1];
    foreach (hall_parties() as $key => $p) {
        $n = ($p['trades'][$trade] ?? 0) + ($p['tempers'][$temper] ?? 0);
        if ($n > $most) {
            [$in, $most] = [$key, $n];
        }
    }
    return $in;
}

/** How two parties get on, -2 to 2. */
function hall_between(string $a, string $b): int
{
    $of = hall_politics()['between'];
    return $of["{$a}/{$b}"] ?? $of["{$b}/{$a}"] ?? 0;
}

/** "the Back Door and the Low Lamp" */
function hall_party_names(array $keys): string
{
    $names = array_map(fn (string $k): string => lcfirst(hall_party($k)['name']), array_values($keys));
    $last = (string)array_pop($names);
    return $names ? implode(', ', $names) . ' and ' . $last : $last;
}

/** Everybody with a seat: [city => ['city' => its name, 'who', 'called', 'resident', 'party', 'stance', 'share' => their part of the count in percent]]. From hall_state(): no query of its own. */
function dons_seats(bool $fresh = false): array
{
    $out = [];
    foreach (hall_state($fresh) as $id => $c) {
        if ($c['don'] > 0 && !(nation_out($id) && resident_named($c['don_name']))) {       // a city that has left the union has no seat (NationUnrest.php). One with a player in the office always has
            $t = $c['term'];
            $out[$id] = ['city' => $c['name'], 'who' => $c['don'], 'called' => $c['don_name'], 'resident' => resident_named($c['don_name']), 'party' => (string)$t['party'], 'stance' => (string)$t['stance'],
                'share' => (int)round((int)$t['score'] * 100 / max(1, (int)$t['outof']))];
        }
    }
    return $out;
}

/** How many of so many Dons are a majority. */
function dons_need(int $seated): int
{
    return intdiv($seated, 2) + 1;
}

/** Whether this seat is behind a government of these parties. */
function dons_with(array $seat, array $parties): bool
{
    return $seat['stance'] !== 'out' && ($seat['party'] === '' ? in_array($seat['stance'], ['back', 'chair'], true) : in_array($seat['party'], $parties, true));
}

/**
 * One round of talks. Nothing is asked of the database, and the same round always goes the same way. $sour: pairs who have fallen out, "door/lamp". $anyhow: the largest goes ahead without a majority.
 * Returns ['party', 'partners', 'kind' => alone, coalition, minority or '' when nothing came of it, 'other' => who else was in the room, 'waits' => the player Dons it hangs on].
 */
function dons_talk(array $seats, string $week, int $round, array $sour = [], bool $anyhow = false): array
{
    $need = dons_need(count($seats));
    $has = [];
    foreach ($seats as $city => $s) {
        if ($s['stance'] !== 'out' && $s['party'] !== '') {
            $has[$s['party']] = ($has[$s['party']] ?? 0) + 1;
        }
    }
    if (!$has) {
        return ['party' => '', 'partners' => [], 'kind' => '', 'other' => '', 'waits' => []];
    }
    uksort($has, fn (string $a, string $b): int => [$has[$b], crc32("{$week}/{$a}")] <=> [$has[$a], crc32("{$week}/{$b}")]);
    $order = array_keys($has);
    $lead = $order[$anyhow || $has[$order[0]] >= $need ? 0 : $round % min(3, count($order))];
    $count = fn (array $parties): int => count(array_filter($seats, fn (array $s): bool => dons_with($s, $parties)));
    $in = [$lead];
    $others = array_values(array_diff($order, [$lead]));
    usort($others, fn (string $a, string $b): int => [hall_between($lead, $b), $has[$b]] <=> [hall_between($lead, $a), $has[$a]]);
    $other = $others[$round % max(1, min(2, count($others)))] ?? '';
    foreach ($others as $p) {
        if ($count($in) >= $need) {
            break;
        }
        $get = min(array_map(fn (string $q): int => hall_between($p, $q), $in));                        // they have to be able to sit with everybody who is there already
        $odds = MCC_DONS_YES[0] + MCC_DONS_YES[1] * $get;
        $cross = array_filter($in, fn (string $q): bool => in_array("{$p}/{$q}", $sour, true) || in_array("{$q}/{$p}", $sour, true));
        if ($get > -2 && !$cross && crc32("talks/{$week}/{$round}/{$lead}/{$p}") % 100 < $odds) {
            $in[] = $p;
        }
    }
    $have = $count($in);
    $partners = array_slice($in, 1);
    $waits = [];
    if ($have < $need) {
        $waits = array_filter($seats, fn (array $s): bool => !$s['resident'] && $s['stance'] === '' && !dons_with($s, $in));
        $waits = $have + count($waits) >= $need ? array_column($waits, 'called', 'who') : [];
    }
    return ['party' => $lead, 'partners' => $partners, 'kind' => $have >= $need ? ($has[$lead] >= $need && !$partners ? 'alone' : 'coalition') : ($anyhow ? 'minority' : ''), 'other' => $other, 'waits' => $waits];
}

/** Who has the head of the table: the city of their seat, or 0. $clout: [who => n] for the residents. */
function dons_head(array $seats, string $party, array $partners, array $clout): int
{
    $in = array_filter($seats, fn (array $s): bool => dons_with($s, [$party, ...$partners]));
    $close = count($in) <= dons_need(count($seats));                          // it cannot do without anybody
    $best = 0;
    $most = [];
    foreach ($in as $city => $s) {
        $own = $s['party'] === $party;
        if (!$own && ($s['resident'] || $s['stance'] !== 'chair' || !$close)) {
            continue;
        }
        $rank = [!$s['resident'] && $s['stance'] === 'chair' ? (cast_named($s['called']) ? 1 : 2) : 0, $own ? 1 : 0, $s['resident'] ? 1 : 0, $clout[$s['who']] ?? 0, $s['share'], -$city];
        if ($best === 0 || $rank > $most) {
            [$best, $most] = [$city, $rank];
        }
    }
    return $best;
}

/** The government of this week or the talks about one, locked, or null. For use inside a transaction. */
function dons_row(string $week): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_hall_gov` WHERE `week` = ? AND `state` < 2 ORDER BY `id` DESC LIMIT 1 FOR UPDATE', [$week]);
}

function dons_partners(array $g): array
{
    return array_values(array_filter(explode(',', (string)$g['partners'])));
}

/** Tell the city something about whoever is or was at the head of it. */
function dons_told(array $seat, int $city, string $text): void
{
    $seat['resident'] ? resident_news('hall', $seat['who'], $text, $city, 3) : wire_post('event', $seat['who'], $text, $city);
}

/** It governs from now on. Inside a transaction that holds the row. */
function dons_form(array $g, array $deal, array $seats, int $now): void
{
    global $db;
    $all = [$deal['party'], ...$deal['partners']];
    $in = array_filter($seats, fn (array $s): bool => dons_with($s, $all));
    $theirs = array_column(array_filter($in, fn (array $s): bool => $s['resident']), 'who');
    $clout = $theirs ? array_column($db->all('SELECT `userid`, `clout` FROM `v4_resident_sway` WHERE `userid` IN (' . implode(', ', array_fill(0, count($theirs), '?')) . ')', $theirs), 'clout', 'userid') : [];
    $city = dons_head($seats, $deal['party'], $deal['partners'], $clout);
    if ($city === 0) {
        return;
    }
    $head = $seats[$city];
    $who = hall_party_names($all);
    $line = match ($deal['kind']) {
        'alone' => ucfirst($who) . ' governs alone.',
        'minority' => ucfirst($who) . (count($all) > 1 ? ' govern' : ' governs') . ' without a majority, since nobody else would.',
        default => ucfirst($who) . ' govern together.',
    };
    $db->exec('UPDATE `v4_hall_gov` SET `state` = 1, `kind` = ?, `party` = ?, `partners` = ?, `head` = ?, `seats` = ?, `outof` = ?, `formed` = ?, `next` = ?, `line` = ? WHERE `id` = ?',
        [$deal['kind'], $deal['party'], implode(',', $deal['partners']), $head['who'], count($in), count($seats), $now, $now + random_int(72000, 100000), $line, (int)$g['id']]);
    power_note('hall', 'government', "{$head['called']} is " . MCC_DONS_HEAD . ". {$line} " . count($in) . ' of ' . count($seats) . ' Dons are behind them.', ['weight' => 3, 'city' => $city, 'who' => $head['who'], 'amount' => count($in)]);
    dons_told($head, $city, 'is ' . MCC_DONS_HEAD . " now, with {$who} behind them");
    foreach ($theirs as $id) {
        sway_give($id, $id === $head['who'] ? MCC_HALL_SWAY['head'] : MCC_HALL_SWAY['seat']);
    }
    dons_crown($head['who']);
    if (!$head['resident']) {
        event_add($head['who'], 'You are ' . MCC_DONS_HEAD . ", with {$who} behind you. It pays nothing, and everybody knows your name. <a href='cityhall.php#dons'>The government</a>");
    }
}

/** Keep who it is where any page can see it without asking. */
function dons_crown(int $who): void
{
    global $set;
    $set['engine_hall_head'] = $who;
    resident_set('engine_hall_head', (string)$who);
}

/** It is over, and the talks begin again. Inside a transaction that holds the row. $sour: a pair who will not sit together again this week. */
function dons_fall(array $g, string $why, array $seats, int $now, string $sour = ''): void
{
    global $db;
    $was = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$g['head']]);
    $db->exec('UPDATE `v4_hall_gov` SET `state` = 2, `ended` = ?, `line` = ? WHERE `id` = ?', [$now, substr($why, 0, 255), (int)$g['id']]);
    $db->insert('v4_hall_gov', ['week' => $g['week'], 'began' => $now, 'next' => $now + random_int(...MCC_DONS_TALK), 'line' => 'The chairs are still warm.',
        'sour' => substr(implode(',', array_unique(array_filter([...explode(',', (string)$g['sour']), $sour]))), 0, 120)]);
    $city = (int)array_search((int)$g['head'], array_map(fn (array $s): int => $s['who'], $seats), true);
    power_note('hall', 'fell', 'The government of ' . ($was ?? 'somebody who has gone') . " has fallen. {$why}", ['weight' => 3, 'who' => (int)$g['head']]);
    if ($was !== null) {
        dons_told(['who' => (int)$g['head'], 'resident' => resident_named($was)], $city, 'is ' . MCC_DONS_HEAD . " no longer. " . (preg_match('/^.+?\.(?= |$)/', $why, $m) ? $m[0] : $why));
    }
    dons_crown(0);
}

/** Whether the government still stands, after something has changed. It falls here if it does not, and finds another head if it has lost the one it had. $why: what happened, in a sentence. */
function dons_hold(string $why = '', ?int $now = null, string $sour = ''): bool
{
    global $db;
    $now ??= time();
    return (bool)$db->transaction(function () use ($db, $why, $now, $sour): bool {
        $g = dons_row(turf_week($now));
        if ($g === null || (int)$g['state'] !== 1) {
            return false;
        }
        $seats = dons_seats(true);
        $all = [(string)$g['party'], ...dons_partners($g)];
        $in = array_filter($seats, fn (array $s): bool => dons_with($s, $all));
        $need = dons_need(count($seats));
        $lead = array_filter($in, fn (array $s): bool => $s['party'] === $g['party']);
        if (!$lead || ($g['kind'] !== 'minority' && count($in) < $need)) {
            dons_fall($g, trim($why . ' ' . ($lead ? 'That leaves ' . hall_party_names($all) . ' with ' . count($in) . ' of ' . count($seats) . ' seats.' : ucfirst(hall_party_names([$g['party']])) . ' have nobody left at the table.')), $seats, $now, $sour);
            return false;
        }
        $more = [];
        if (!in_array((int)$g['head'], array_column($in, 'who'), true)) {
            $city = dons_head($seats, (string)$g['party'], dons_partners($g), []);
            $new = $seats[$city];
            $more = ['head' => $new['who']];
            power_note('hall', 'head', "{$new['called']} is " . MCC_DONS_HEAD . ' from today. The government stands, and the chair has been wiped.', ['weight' => 3, 'city' => $city, 'who' => $new['who'], 'other' => (int)$g['head']]);
            dons_told($new, $city, 'is ' . MCC_DONS_HEAD . ' now, with ' . hall_party_names($all) . ' behind them');
            dons_crown($new['who']);
            $new['resident'] ? sway_give($new['who'], intdiv(MCC_HALL_SWAY['head'], 2)) : event_add($new['who'], 'The head of the table was empty, and it is yours. You are ' . MCC_DONS_HEAD . ". <a href='cityhall.php#dons'>The government</a>");
        }
        $db->exec('UPDATE `v4_hall_gov` SET `seats` = ?, `outof` = ?, `head` = ? WHERE `id` = ?', [count($in), count($seats), $more['head'] ?? (int)$g['head'], (int)$g['id']]);
        return true;
    });
}

/** One look at the government: begin the talks, hold a round of them, or see whether everybody is still in their chair. Bounded: one row, and the Dons. */
function dons_step(?int $now = null): void
{
    global $db;
    $now ??= time();
    $week = turf_week($now);
    $walks = $db->transaction(function () use ($db, $week, $now): array {
        if ($db->exec("UPDATE `v4_hall_gov` SET `ended` = IF(`state` = 1, ?, `ended`), `line` = IF(`state` = 1, 'It saw the week out.', 'They never did agree.'), `state` = 2 WHERE `state` < 2 AND `week` <> ?", [$now, $week]) > 0) {
            dons_crown(0);
        }
        $seats = dons_seats(true);
        $g = dons_row($week);
        if ($g === null) {
            if (count($seats) >= MCC_DONS_LEAST) {
                dons_open($week, $seats, $now);
            }
            return [];
        }
        if ((int)$g['next'] > $now) {
            return [];
        }
        if ((int)$g['state'] === 0) {
            dons_round($g, $seats, $now);
            return [];
        }
        $db->exec('UPDATE `v4_hall_gov` SET `next` = ? WHERE `id` = ?', [$now + random_int(72000, 100000), (int)$g['id']]);
        foreach (dons_partners($g) as $p) {
            $theirs = array_filter($seats, fn (array $s): bool => $s['party'] === $p && $s['resident']);       // players get up themselves
            if ($theirs && random_int(1, 100) <= MCC_DONS_WALK[0] + MCC_DONS_WALK[1] * (2 - hall_between((string)$g['party'], $p))) {
                return [$g, $p, $theirs];
            }
        }
        return [];
    });
    if ($walks) {
        dons_walk(...[...$walks, $now]);
    } else {
        dons_hold('', $now);
    }
}

/** The Dons sit down. Players among them are told, once. */
function dons_open(string $week, array $seats, int $now): void
{
    global $db;
    foreach ($seats as $city => $s) {
        if ($s['resident'] && $s['party'] === '' && $s['stance'] === '' && crc32("alone/{$week}/{$s['who']}") % 100 < 60) {
            $db->exec("UPDATE `v4_hall_terms` SET `stance` = 'back' WHERE `city` = ? AND `week` = ?", [$city, $week]);
        }
    }
    $most = max([0, ...array_count_values(array_filter(array_column($seats, 'party')))]);
    $db->insert('v4_hall_gov', ['week' => $week, 'began' => $now, 'outof' => count($seats), 'next' => $most >= dons_need(count($seats)) ? $now : $now + random_int(3600, 10800), 'line' => count($seats) . ' Dons, one table, and nobody has sat down yet.']);
    foreach (array_filter($seats, fn (array $s): bool => !$s['resident']) as $city => $s) {
        event_add($s['who'], "The Dons are choosing a government between them, and you have a seat. Say which way you lean at <a href='cityhall.php?city={$city}#dons'>City Hall</a>. It can hang on one chair.");
    }
}

function dons_round(array $g, array $seats, int $now): void
{
    global $db;
    $n = (int)$g['rounds'];
    $sour = array_filter(explode(',', (string)$g['sour']));
    if (count($seats) < MCC_DONS_LEAST) {
        return;
    }
    $deal = dons_talk($seats, (string)$g['week'], $n, $sour);
    if ($deal['kind'] === '' && $n >= MCC_DONS_ROUNDS && (!$deal['waits'] || (int)$g['began'] <= $now - MCC_DONS_WAIT)) {
        $deal = dons_talk($seats, (string)$g['week'], $n, $sour, true);
    }
    if ($deal['kind'] !== '') {
        dons_form($g, $deal, $seats, $now);
        return;
    }
    $lines = (require dirname(__DIR__) . '/hall/stump.php')['talks'];
    $lines = array_values(array_filter($lines, fn (string $l): bool => $deal['other'] !== '' || !str_contains($l, '{b}')));
    $line = $deal['waits'] ? ucfirst(hall_party_names([$deal['party'], ...$deal['partners']])) . ' are short of a majority, and ' . implode(' and ', array_slice($deal['waits'], 0, 2)) . (count($deal['waits']) > 1 ? ' have' : ' has') . ' not said anything yet.'
        : ucfirst(strtr($lines[crc32("line/{$g['id']}/{$n}") % count($lines)], ['{a}' => hall_party_names([$deal['party']]), '{b}' => hall_party_names([$deal['other']])]));
    $db->exec('UPDATE `v4_hall_gov` SET `rounds` = `rounds` + 1, `party` = ?, `next` = ?, `line` = ? WHERE `id` = ?', [$deal['party'], $now + random_int(...MCC_DONS_TALK), substr($line, 0, 255), (int)$g['id']]);
}

/** A partner gets up. The government falls if it needed them, and goes on without them if not. $theirs: that party's residents at the table. */
function dons_walk(array $g, string $party, array $theirs, int $now): void
{
    global $db;
    $lines = (require dirname(__DIR__) . '/hall/stump.php')['walks'];
    $why = ucfirst(strtr($lines[random_int(0, count($lines) - 1)], ['{a}' => hall_party_names([$party]), '{b}' => hall_party_names([$g['party']]), '{city}' => reset($theirs)['city']]));
    $why = (string)preg_replace_callback('/(?<=\. )[a-z]/', fn (array $m): string => strtoupper($m[0]), $why);
    $left = $db->exec('UPDATE `v4_hall_gov` SET `partners` = ? WHERE `id` = ? AND `state` = 1 AND `partners` = ?', [implode(',', array_diff(dons_partners($g), [$party])), (int)$g['id'], $g['partners']]);
    if ($left === 1) {
        power_note('hall', 'walkout', $why, ['weight' => 2, 'who' => reset($theirs)['who'], 'other' => (int)$g['head']]);
        dons_hold($why, $now, "{$g['party']}/{$party}");
    }
}

/** A player who is Don says which party they are with, '' for none, and what they will do. Null when it is written down, or why not. */
function dons_say(int $userid, int $city, string $party, string $stance, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (($party !== '' && !isset(hall_parties()[$party])) || !isset(MCC_DONS_STANCES[$stance])) {
        return 'Pick a party or none, and say what you will do.';
    }
    $why = 'Only a Don has a seat.';
    $was = '';
    $ok = $db->attempt(function () use ($db, $userid, $city, $party, $stance, $now, &$why, &$was) {
        $t = hall_office($userid, $city);
        if ($t === null) {
            return false;
        }
        if ($t['party'] === $party && $t['stance'] === $stance) {
            $why = 'That is what you said already.';
            return false;
        }
        if ((int)$t['stance_at'] > $now - MCC_DONS_SAY_WAIT) {
            $why = 'You have said something once today. The others are still writing it down.';
            return false;
        }
        $was = (string)$t['stance'];
        return $db->exec('UPDATE `v4_hall_terms` SET `party` = ?, `stance` = ?, `stance_at` = ? WHERE `city` = ? AND `week` = ?', [$party, $stance, $now, $city, turf_week()]) === 1;
    });
    if (!$ok) {
        return $why;
    }
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '');
    power_note('hall', 'says', "{$name}, Don of " . city_name($city) . ($party !== '' ? ', sits with ' . lcfirst(hall_party($party)['name']) : ', sits with nobody') . ['back' => ' and will back a government.', 'chair' => ' and wants the head of the table.', 'out' => ' and is staying out of it.'][$stance], ['weight' => 1, 'city' => $city, 'who' => $userid]);
    dons_hold($was !== '' && $stance === 'out' ? "{$name} got up from the table." : "{$name} has changed chairs.", $now);
    return null;
}

/**
 * The government as it is, for any page: ['state' => 'none' (no Dons to speak of), 'talks' or 'sits', 'title', 'head' => userid or 0, 'head_name', 'party' => key, 'party_name', 'kind' => alone, coalition or minority,
 * 'coalition' => [key => name], the head's party first, 'seats' => [city => ['city', 'who', 'called', 'resident', 'party', 'party_name', 'in']], 'have', 'of', 'need', 'since', 'line', 'past' => the last few that are over, as hall_governments_past()]. Text is plain. One query beside hall_state().
 */
function hall_government(): array
{
    global $db;
    $seats = dons_seats();
    $last = $db->all('SELECT `g`.*, `u`.`username` FROM `v4_hall_gov` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`head` ORDER BY `g`.`id` DESC LIMIT 6');
    $g = array_values(array_filter($last, fn (array $r): bool => (int)$r['state'] < 2 && $r['week'] === turf_week()))[0] ?? null;
    $sits = $g !== null && (int)$g['state'] === 1;
    $all = $sits ? [(string)$g['party'], ...dons_partners($g)] : [];
    foreach ($seats as &$s) {
        $s['in'] = $sits && dons_with($s, $all);
        $s['party_name'] = $s['party'] === '' ? 'No party' : hall_party($s['party'])['name'];
    }
    unset($s);
    return ['state' => $g === null ? 'none' : ($sits ? 'sits' : 'talks'), 'title' => MCC_DONS_HEAD, 'head' => $sits ? (int)$g['head'] : 0, 'head_name' => $sits ? (string)$g['username'] : '', 'party' => $sits ? (string)$g['party'] : '', 'party_name' => $sits ? hall_party((string)$g['party'])['name'] : '',
        'kind' => $sits ? (string)$g['kind'] : '', 'coalition' => $all ? array_combine($all, array_map(fn (string $k): string => hall_party($k)['name'], $all)) : [], 'seats' => $seats, 'have' => count(array_filter($seats, fn (array $s): bool => $s['in'])), 'of' => count($seats), 'need' => dons_need(count($seats)),
        'since' => $g === null ? 0 : (int)($sits ? $g['formed'] : $g['began']), 'line' => (string)($g['line'] ?? ''),
        'past' => array_slice(array_values(array_filter($last, fn (array $r): bool => (int)$r['state'] === 2 && (int)$r['formed'] > 0)), 0, 4)];
}

/** The government on cityhall.php: who leads it, every seat by party with the majority marked, what each party stands for, and the last few that are over. $say: a player Don's form, or ''. */
function hall_government_html(array $g, int $city, string $say = ''): string
{
    if ($g['of'] < MCC_DONS_LEAST) {
        return '';
    }
    $head = $g['head'] > 0 ? art_face_img($g['head'], 72) . '<div><p>' . e($g['title']) . "</p><h4><a href='viewuser.php?u={$g['head']}'>" . e($g['head_name']) . '</a></h4>' : "<span class='no-don'>" . ui_icon('users', 34) . '</span><div><p>The Dons between them</p><h4>No government yet</h4>';
    $order = array_unique([...array_keys($g['coalition']), ...array_keys(hall_parties()), '']);
    $rows = $strip = '';
    foreach ($order as $key) {
        $theirs = array_filter($g['seats'], fn (array $s): bool => $s['party'] === $key);
        $p = hall_party($key);
        $in = isset($g['coalition'][$key]);
        $dons = [];
        foreach ($theirs as $id => $s) {
            $strip .= "<i style='--p:{$p['colour']}'" . ($s['in'] ? " class='in'" : '') . '></i>';
            $dons[] = "<a href='cityhall.php?city={$id}'" . ($id === $city ? " class='on'" : '') . '>' . e($s['city']) . '</a> ' . e($s['called']);
        }
        if ($key !== '' || $theirs) {
            $rows .= "<li style='--p:{$p['colour']}'><div><b>" . e($p['name']) . '</b>' . ($in ? "<span class='tag good'>Governs</span>" : '') . '<p>' . e($p['stands']) . '</p></div><p>' . ($dons ? implode('<br>', $dons) : "<span class='quiet'>No seat this week.</span>") . '</p></li>';
        }
    }
    $past = '';
    foreach ($g['past'] as $o) {
        $past .= '<li><b>' . ($o['username'] !== null ? e($o['username']) : 'Somebody who has gone') . '</b>, ' . e(hall_party_names([$o['party'], ...dons_partners($o)])) . ', week ' . (int)substr((string)$o['week'], 6) . '. ' . e((string)$o['line']) . '</li>';
    }
    return "<section class='upper' id='dons'><div class='who-runs'>{$head}<p>" . e($g['line']) . ($g['state'] === 'sits' ? " {$g['have']} of {$g['of']} Dons are behind them, since " . date('l', $g['since']) . '.' : '') . "</p></div></div>
<div class='seats' role='img' aria-label='{$g['have']} of {$g['of']} Dons are behind the government. A majority is {$g['need']}.'>{$strip}</div><p class='quiet'>{$g['of']} Dons, one from each city that elected somebody. A majority is {$g['need']}. The post pays nothing and changes no rule.</p>{$say}
<details class='policies'" . ($say !== '' ? ' open' : '') . "><summary>The parties, and who sits for them</summary><ul class='parties'>{$rows}</ul></details>" . ($past !== '' ? "<details class='policies'><summary>Governments that are over</summary><ul class='over'>{$past}</ul></details>" : '') . '</section>';
}

/** The last governments that are over, newest first: head, username, party, partners, kind, seats, outof, formed, ended, week, line. */
function hall_governments_past(int $n = 6): array
{
    global $db;
    return $db->all('SELECT `g`.*, `u`.`username` FROM `v4_hall_gov` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`head` WHERE `g`.`state` = 2 AND `g`.`formed` > 0 ORDER BY `g`.`id` DESC LIMIT ' . max(1, min(50, $n)));
}

resident_house_step('hallgov', 900, function (array &$m): void {
    dons_step();
});
