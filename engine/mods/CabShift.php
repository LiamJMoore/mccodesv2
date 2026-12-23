<?php
declare(strict_types=1);

/**
 * LMCodes: a shift at the wheel of a cab (taxi.php). Two and a half hours of the city's clock, played in a few minutes.
 *
 * Somebody at the kerb puts a hand out. You see what they look like and where they want to go, and take them, ask for the
 * money first, or drive on. Then there are two ways across town: the districts stand where they stand on the map of the
 * city, each has its busy hours (MCC_CABSHIFT_BUSY, which the page prints), and one is dug up for the day. Then they say
 * something, and what you do about it is most of the tip. Some of them have no money.
 *
 * Who is waiting, where they are going and whether they can pay is settled when the shift begins and kept on the server.
 * Nothing about it is in the page, so there is nothing to find by looking, or by loading it again.
 *
 * MONEY. tests/v4/cabs_engine.php drives a few thousand shifts. Somebody who chooses well makes about 1.1% of an
 * ordinary day in a shift, somebody who presses anything about 0.6%, and MCC_CABSHIFT_MOST is the most there can be. It costs
 * a tenth of a bar of energy, which would have gone to the gym or the streets.
 */
const MCC_CABSHIFT_DAY = 2;                    // shifts in a day
const MCC_CABSHIFT_ENERGY = 10;                // percent of a full bar for each
const MCC_CABSHIFT_LENGTH = 150;               // minutes of the city's clock
const MCC_CABSHIFT_FARES = 7;                  // the most there is time for, however quick
const MCC_CABSHIFT_FARE = [0.02, 0.035];       // percent of an ordinary day: to get in, and for each district crossed
const MCC_CABSHIFT_MOST = 2.0;                 // percent of an ordinary day, for a whole shift
const MCC_CABSHIFT_BLOCK = 5;                  // minutes to cross a district, and more when it is busy or dug up
const MCC_CABSHIFT_JAM = 10;
const MCC_CABSHIFT_QUICK = 20;                 // percent on the tip for going the quicker way
const MCC_CABSHIFT_FIRST = 15;                 // percent off it for asking somebody honest to pay before they get in
/** When each district is slow: [from, to) by the clock. */
const MCC_CABSHIFT_BUSY = ['docks' => [[6, 9], [14, 16]], 'downtown' => [[8, 10], [16, 19]], 'strip' => [[20, 24], [0, 3]], 'yard' => [[5, 7], [17, 19]], 'market' => [[9, 14]], 'back' => [[22, 24], [0, 5]], 'old' => [[11, 14], [18, 21]], 'square' => [[9, 11], [14, 17]], 'fields' => [[12, 17]]];
/** What to do when somebody is out of the door and running: words, stat, odds, what they say if it works and if it does not. */
const MCC_CABSHIFT_BOLT = [
    'a' => ['Go after them', 'agility', 62, 'They are quick, but they had not looked at where they were going, and it was a fishmonger. They pay. They pay all of it, and something for the fish.', 'You have them by the coat. Then you have the coat. It is not a very good one, and you have skinned both your knees.'],
    'b' => ['Lean on the horn, and shout for a policeman', 'IQ', 55, 'There is no policeman. They do not know that. The money comes back in at the window, on its own.', 'There is a policeman. He is a long way off, and he waves.'],
    'c' => ['Let them go', '', 100, 'You watch them get smaller. Everybody has to run for it once.', ''],
];

/** The shift a player is on, or has just come off, in the city they are in. */
function cab_shift(array $c, int $city): ?array
{
    return $c['shift'] && ($c['shift']['city'] ?? 0) === $city && !isset($c['shift']['over']) ? $c['shift'] : null;
}

/** The hour it is in a shift, by the city's clock. */
function cabshift_hour(array $s): int
{
    return (int)date('G', $s['from'] + $s['clock'] * 60);
}

function cabshift_busy(string $district, int $hour): bool
{
    foreach (MCC_CABSHIFT_BUSY[$district] as [$from, $to]) {
        if ($hour >= $from && $hour < $to) {
            return true;
        }
    }
    return false;
}

/**
 * The two ways from one district to another: ['a' => ['by' => districts gone through, 'minutes'], 'b' => ...]. One goes
 * across and then up or down, the other the other way about, so for two that are not in a line they never share one.
 */
function cabshift_ways(int $city, string $from, string $to, int $hour, string $dug, int $slow = 0): array
{
    $grid = cab_grid($city);
    $at = [];
    foreach ($grid as $id => [$x, $y]) {
        $at["{$x},{$y}"] = $id;
    }
    [$fx, $fy] = $grid[$from];
    [$tx, $ty] = $grid[$to];
    $out = [];
    foreach (['a' => true, 'b' => false] as $key => $across) {
        [$x, $y] = [$fx, $fy];
        $by = [];
        while ([$x, $y] !== [$tx, $ty]) {
            if ($x !== $tx && ($across || $y === $ty)) {
                $x += $tx <=> $x;
            } else {
                $y += $ty <=> $y;
            }
            $by[] = $at["{$x},{$y}"];
        }
        $blocks = count($by);
        array_pop($by);
        $jams = count(array_filter($by, fn (string $d): bool => $d === $dug || cabshift_busy($d, $hour)));
        $out[$key] = ['by' => $by, 'minutes' => (int)round(($blocks * MCC_CABSHIFT_BLOCK + $jams * MCC_CABSHIFT_JAM) * (100 + $slow) / 100)];
    }
    return $out;
}

/** The districts a fare from here may want: those that are not in a line with it, so that there is always a way to choose. */
function cabshift_from(int $city, string $from): array
{
    $grid = cab_grid($city);
    return array_values(array_filter(array_keys($grid), fn (string $d): bool => $grid[$d][0] !== $grid[$from][0] && $grid[$d][1] !== $grid[$from][1]));
}

/** The next person at the kerb. It moves the clock on by the time it took to find them. */
function cabshift_next(array $s): array
{
    $s['n']++;
    $s['clock'] += random_int(5, 9);
    $who = array_shift($s['queue']);
    if ($who === null || $s['fares'] >= MCC_CABSHIFT_FARES || $s['clock'] >= MCC_CABSHIFT_LENGTH) {
        $s['stage'] = 'end';
        return $s;
    }
    $to = cabshift_from($s['city'], $s['at']);
    $to = $to[random_int(0, count($to) - 1)];
    $s['now'] = ['who' => $who, 'to' => $to, 'broke' => random_int(1, 100) <= (cab_road()['fares'][$who]['risk'] ?? 0)];
    $s['stage'] = 'kerb';
    return $s;
}

/** Somebody who wants a cab, by the name they have in a shift: as in cab_road()['fares']. "soul:dinah" is one of the people of the city (engine/mods/Souls.php). */
function cabshift_who(string $who): array
{
    if (!str_starts_with($who, 'soul:')) {
        return cab_road()['fares'][$who];
    }
    $p = souls_person(substr($who, 5));
    return ['risk' => 0, 'look' => null, 'soul' => $p, 'text' => "{$p['name']}. {$p['trade']}. You know that walk. There is a hand up, and then it stops, because it has seen who is driving.", 'says' => souls_text('"So this is what you do," says {Name}. "I did wonder." {They} looks out of the window, and is pleased about something.', $p + ['city' => 1]),
        'ways' => [['"Tell me the news"', '35', souls_text('{Name} tells you all of it, and some of it is even so. There is more on the seat afterwards than was on the clock.', $p + ['city' => 1])], ['Drive as if it were the Lord Mayor', '20', souls_text('{Name} waves to somebody. You take the corners like an undertaker.', $p + ['city' => 1])],
            ['"Put that away. It is on the house"', 'free', souls_text('{Name} looks at the money, and at you, and puts it away. {They} will remember that for longer than the money would have lasted.', $p + ['city' => 1])]]];
}

/** Take the keys. Null, or why not. */
function cabshift_start(int $userid, int $seq): ?string
{
    $r = cab_with($userid, function (array $me, array &$c) use ($userid, $seq): array|string {
        $city = (int)$me['location'];
        if ($c['seq'] !== $seq) {
            return 'Somebody else has taken those keys.';
        }
        $on = cab_ride($c, $city);
        if (cab_shift($c, $city) !== null || ($on !== null && !isset($on['over']))) {
            return 'One cab at a time.';
        }
        if ($c['shifts'] >= MCC_CABSHIFT_DAY) {
            return 'There is no cab for you until tomorrow. Other people have to eat.';
        }
        if (!bar_spend($userid, 'energy', cabshift_energy((int)$me['maxenergy']))) {
            return 'You have not the energy for it. You would be asleep at the first lights.';
        }
        if ($c['shift'] && !isset($c['shift']['over']) && $c['shift']['take'] > 0) {                                      // one left standing in another city: they send on what was in the tin
            wallet_give($userid, 'money', min((int)$c['shift']['take'], cab_money(MCC_CABSHIFT_MOST, (int)$c['shift']['level'])));
        }
        $all = array_keys(cab_road()['fares']);
        $last = $c['memo']['fares'] ?? [];
        shuffle($all);
        usort($all, fn (string $a, string $b): int => in_array($a, $last, true) <=> in_array($b, $last, true));          // new faces first
        $queue = array_slice($all, 0, 10);
        $souls = array_keys(array_diff_key(souls_here($city), array_flip($c['memo']['souls'] ?? [])));
        if ($souls) {
            $one = $souls[random_int(0, count($souls) - 1)];
            $queue[random_int(1, 3)] = 'soul:' . $one;
            $c['memo']['souls'] = array_slice([$one, ...($c['memo']['souls'] ?? [])], 0, 3);
        }
        $places = array_keys(cab_districts());
        $c['memo']['fares'] = array_slice([...array_slice($queue, 0, 6), ...$last], 0, 8);
        $now = time();
        $c['shift'] = cabshift_next(['city' => $city, 'from' => $now - $now % 60, 'clock' => 0, 'n' => 0, 'fares' => 0, 'at' => cab_place($c, $city), 'dug' => $places[random_int(0, count($places) - 1)], 'slow' => (int)weather_at($city)['roads'],
            'level' => (int)$me['level'], 'take' => 0, 'ways' => 0, 'rights' => 0, 'queue' => $queue, 'log' => [], 'stage' => 'kerb', 'now' => []]);
        $c['shifts']++;
        $c['seq']++;
        return [];
    });
    return is_string($r) ? $r : null;
}

function cabshift_energy(int $max): int
{
    return max(1, (int)ceil($max * MCC_CABSHIFT_ENERGY / 100));
}

/** What a fare from where the cab is to where they want to go comes to, before a tip. */
function cabshift_fare(array $s): int
{
    return cab_money(MCC_CABSHIFT_FARE[0] + MCC_CABSHIFT_FARE[1] * cab_far($s['city'], $s['at'], $s['now']['to']), $s['level']);
}

/** What there is to decide: as cab_now(). */
function cabshift_now(array $s, array $me): array
{
    $n = $s['now'];
    $p = cabshift_who($n['who']);
    $names = cab_districts();
    $fare = cabshift_fare($s);
    if ($s['stage'] === 'kerb') {
        return ['title' => $names[$n['to']] . ', for ' . money_formatter($fare), 'text' => $p['text'], 'ways' => [
            'a' => ['label' => 'Take them', 'under' => 'and settle up at the other end'],
            'b' => ['label' => '"Money first"', 'under' => 'Honest people do not care for it, and tip less'],
            'c' => ['label' => 'Drive on', 'under' => 'and find somebody else']]];
    }
    if ($s['stage'] === 'way') {
        $ways = [];
        foreach (cabshift_ways($s['city'], $s['at'], $n['to'], cabshift_hour($s), $s['dug'], $s['slow']) as $key => $w) {
            $ways[$key] = ['label' => 'By way of ' . cab_and(array_map(fn (string $d): string => str_replace('The ', 'the ', $names[$d]), $w['by'])), 'under' => count($w['by']) + 1 . ' districts to cross'];
        }
        return ['title' => 'Which way?', 'text' => 'From ' . str_replace('The ', 'the ', $names[$s['at']]) . ' to ' . str_replace('The ', 'the ', $names[$n['to']]) . '. It is ' . date('H:i', $s['from'] + $s['clock'] * 60) . '. People tip for the quick way, and they always know which one it was.', 'ways' => $ways + [
            'c' => ['label' => '"Which way do you like to go?"', 'under' => 'They like to be asked. They are right about half the time']]];
    }
    if ($s['stage'] === 'talk') {
        return ['title' => 'In the back', 'text' => $p['says'], 'ways' => array_map(fn (array $w): array => ['label' => $w[0]], cab_keys($p['ways']))];
    }
    $ways = [];
    foreach (MCC_CABSHIFT_BOLT as $key => [$label, $stat, $odds]) {
        $ways[$key] = ['label' => $label] + ($stat === '' ? ['under' => 'and the ' . money_formatter($fare) . ' with them'] : ['under' => 'on your ' . $stat . ', for the ' . money_formatter($fare), 'odds' => cab_odds($odds, $stat, $me)]);
    }
    return ['title' => 'The door is open', 'text' => 'You stop at the lights, and there is a draught, and a pair of heels going round the corner. The seat is still warm. There is nothing on it.', 'ways' => $ways];
}

function cab_and(array $list): string
{
    $last = array_pop($list);
    return $list ? implode(', ', $list) . ' and ' . $last : (string)$last;
}

/** Answer. $seq and $step are where the page had got to. $key "keys" hands them in. Null, or why not. */
function cabshift_answer(int $userid, int $seq, int $step, string $key): ?string
{
    $r = cab_with($userid, function (array $me, array &$c) use ($userid, $seq, $step, $key): array|string {
        $s = cab_shift($c, (int)$me['location']);
        if ($s === null || $c['seq'] !== $seq || count($s['log']) !== $step) {
            return 'That moment has passed.';
        }
        [$s, $did] = cabshift_play($s, $key, $me);
        if ($did === null) {
            return 'You cannot do that at the wheel.';
        }
        if (($did['hurt'] ?? 0) > 0) {
            global $db;
            $did['hurt'] = min(max(0, (int)$me['hp'] - 1), (int)ceil((int)$me['maxhp'] * $did['hurt'] / 100));
            $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$did['hurt'], $userid]);
        }
        $s['log'][] = $did;
        if (($did['way'] ?? null) !== null) {
            $c['ways']++;
            $c['rights'] += $did['way'] ? 1 : 0;
        }
        if ($s['stage'] === 'end') {
            $s['take'] = min($s['take'], cab_money(MCC_CABSHIFT_MOST, $s['level']));
            wallet_give($userid, 'money', $s['take']);
            $s['over'] = time();
            $s['bested'] = $s['take'] > $c['best'];
            $c['drives']++;
            $c['best'] = max($c['best'], $s['take']);
            $c['city'] = $s['city'];
            $c['place'] = $s['at'];
        }
        $c['shift'] = $s;
        return $did;
    });
    if (is_string($r)) {
        return $r;
    }
    if (isset($r['soul'])) {
        souls_nudge($userid, $r['soul'][0], $r['soul'][1], 0, 0, ['cab', 'You drove them across town' . ($r['soul'][1] > 3 ? ' and would not take the money' : '')]);
    }
    return null;
}

/** One press of a button at the wheel: [the shift after it, what happened: 'text', 'money', 'minutes', 'way' => whether it was the quicker one...], or [shift, null]. Nothing is stored here. */
function cabshift_play(array $s, string $key, array $me): array
{
    $n = $s['now'];
    if ($key === 'keys') {
        if ($s['stage'] !== 'kerb') {
            return [$s, null];
        }
        $s['stage'] = 'end';
        return [$s, ['text' => 'You put the keys on the hook. The man at the desk does not look up from his paper.']];
    }
    $now = cabshift_now($s, $me);
    if (!isset($now['ways'][$key])) {
        return [$s, null];
    }
    $p = cabshift_who($n['who']);
    $fare = cabshift_fare($s);
    $did = ['at' => $s['stage'], 'said' => $now['ways'][$key]['label']];
    if ($s['stage'] === 'kerb') {
        if ($key === 'c') {
            $did['text'] = $n['broke'] ? 'In the mirror you see them try the next cab. They look up the street, and down it, first.' : 'In the mirror the hand comes down.';
            return [cabshift_next($s), $did];
        }
        $s['now']['first'] = $key === 'b';
        if ($key === 'b' && $n['broke'] && random_int(0, 1) === 0) {
            $did['text'] = '"First?" There is some patting of pockets. There is a story about a brother. Then there is nobody at the kerb at all.';
            return [cabshift_next($s), $did];
        }
        $did['text'] = $key === 'b' ? ($n['broke'] ? 'It takes a long time to find, and it comes out of a sock, but there it is: ' . money_formatter($fare) . '.' : 'There is a look. There is a purse, or a wallet, and it is shut again with a snap. But it is in your hand.') : 'The door shuts. The springs say something.';
        if ($key === 'b') {
            $s['now']['broke'] = false;
            $s['now']['skint'] = $n['broke'];                            // that was all there was
        }
        $s['stage'] = 'way';
        return [$s, $did];
    }
    if ($s['stage'] === 'way') {
        $ways = cabshift_ways($s['city'], $s['at'], $n['to'], cabshift_hour($s), $s['dug'], $s['slow']);
        $least = min($ways['a']['minutes'], $ways['b']['minutes']);
        $asked = $key === 'c';
        $took = $ways[$asked ? 'ab'[random_int(0, 1)] : $key];
        $quick = $took['minutes'] === $least;
        $s['clock'] += $took['minutes'];
        $s['now']['tip'] = ($quick ? MCC_CABSHIFT_QUICK : 0) + ($asked ? 5 : 0);
        $s['ways'] += $asked ? 0 : 1;
        $s['rights'] += !$asked && $quick ? 1 : 0;
        $names = cab_districts();
        $jam = array_values(array_filter($took['by'], fn (string $d): bool => $d === $s['dug'] || cabshift_busy($d, (int)date('G', $s['from'] + ($s['clock'] - $took['minutes']) * 60))));
        $did['text'] = ($asked ? 'By way of ' . cab_and(array_map(fn (string $d): string => str_replace('The ', 'the ', $names[$d]), $took['by'])) . ', they say. ' : '')
            . ($jam ? $names[$jam[0]] . ' is solid from wall to wall. ' : 'It is clear the whole way. ') . ($quick ? "{$took['minutes']} minutes. It could not have been done quicker." : "{$took['minutes']} minutes. The other way would have been {$least}.");
        $did['minutes'] = $took['minutes'];
        if (!$asked) {
            $did['way'] = $quick;
        }
        $s['stage'] = 'talk';
        return [$s, $did];
    }
    if ($s['stage'] === 'talk') {
        [, $tip, $did['text']] = cab_keys($p['ways'])[$key];
        $soul = $p['soul']['id'] ?? null;
        if ($soul !== null) {
            $did['soul'] = [$soul, $tip === 'free' ? 5 : 2];
        }
        if ($tip === 'free') {
            $s['at'] = $n['to'];
            $s['fares']++;
            $did += ['who' => $n['who'], 'fare' => 0, 'tip' => 0];
            return [cabshift_next($s), $did];
        }
        $tip = (int)$tip;
        if ($n['broke'] && random_int(1, 100) > max(0, $tip)) {              // good company finds the money that a bad driver would not have seen
            $did['text'] = $tip > 0 ? '' : $did['text'];
            $s['stage'] = 'bolt';
            return [$s, $did];
        }
        $tip = !empty($n['skint']) ? 0 : max(-20, $tip + $n['tip'] - (!empty($n['first']) ? MCC_CABSHIFT_FIRST : 0));
        $extra = (int)round($fare * $tip / 100);
        $s['take'] += $fare + $extra;
        $s['at'] = $n['to'];
        $s['fares']++;
        $did += ['who' => $n['who'], 'fare' => $fare, 'tip' => $extra];
        if ($n['broke']) {
            $did['text'] .= ' You had not thought that you would see it.';
        }
        return [cabshift_next($s), $did];
    }
    [, $stat, , $won, $lost] = MCC_CABSHIFT_BOLT[$key];
    $ok = $stat === '' || random_int(1, 100) <= $now['ways'][$key]['odds'];
    $did['text'] = $ok ? $won : $lost;
    $got = $ok && $stat !== '' ? $fare : 0;
    $s['clock'] += $key === 'a' ? 6 : ($key === 'b' ? 3 : 0);
    if (!$ok && $key === 'a') {
        $did['hurt'] = 5;
    }
    $s['take'] += $got;
    $s['at'] = $n['to'];
    $s['fares']++;
    $did += ['who' => $n['who'], 'fare' => $got, 'tip' => 0, 'ran' => true, 'ok' => $got > 0];
    return [cabshift_next($s), $did];
}
