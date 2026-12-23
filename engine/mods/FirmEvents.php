<?php
declare(strict_types=1);

/**
 * What comes up at a company: one or two things a week that somebody has to decide. Each waits a few days; if nobody
 * answers, the last choice listed is taken, which is always the dull one. No choice is right every time.
 *
 * An effect: ['till', percent of an ordinary day's takings], ['rep' | 'cond' | 'morale' | 'heat', points out of 1000
 * (morale out of 100)], ['trade', percent, days], or ['odds', percent, effects if it comes off, effects if not]. Those that are done to
 * people hired by name are in hand_effect(). What runs for days between those people is in FirmThreads.php.
 */
const MCC_FIRM_EVENT_CHANCE = 27;          // percent of days on which something comes up, once a day has passed since the last
const MCC_FIRM_EVENT_DAYS = 4;             // how long it waits for an answer
const MCC_FIRM_EVENT_CROWD = ['raise', 'party', 'inspector'];     // questions from a crew without names. Where they have names, FirmThreads.php asks them better
const MCC_FIRM_EVENTS = [
    'inspector' => ['who' => 'An inspector', 'text' => 'He has found eleven things wrong and has put his notebook on the table, open, face down.', 'picks' => [
        ['Put the eleven things right', [['till', -45], ['cond', 110], ['rep', 15]]], ['Slip something under the notebook', [['till', -18], ['odds', 78, [], [['heat', 220], ['rep', -30]]]]], ['Pay the fine and argue later', [['till', -30], ['rep', -10]]]]],
    'raise' => ['who' => 'The crew', 'text' => 'They have elected somebody to speak for them. They want a bonus, and have been practising the word "or".', 'picks' => [
        ['Pay the bonus', [['till', -35], ['morale', 18]]], ['Give them Sunday instead', [['trade', -12, 2], ['morale', 10]]], ['Say no, politely', [['morale', -12]]]]],
    'reporter' => ['who' => 'A reporter', 'text' => 'The Courier wants a day inside for a piece about honest business. They have noticed you qualify, more or less.', 'picks' => [
        ['Let them in', [['odds', 68, [['rep', 65], ['trade', 10, 4]], [['rep', -45]]]]], ['Buy an advertisement instead', [['till', -22], ['trade', 9, 4]]], ['Not today', []]]],
    'copper' => ['who' => 'A sergeant', 'text' => 'He mentions that things happen to businesses, that fewer things happen to friends, and that his daughter is getting married.', 'picks' => [
        ['Send a very good present', [['till', -28], ['heat', -180]]], ['Send flowers', [['till', -5]]], ['Wish her well', [['heat', 50]]]]],
    'cousin' => ['who' => 'Somebody&#39;s cousin', 'text' => 'He is starting Monday, apparently. He has big hands and no references.', 'picks' => [
        ['Try him for a week', [['odds', 52, [['trade', 12, 5], ['morale', 6]], [['cond', -60], ['till', -12]]]]], ['Pay him to be somebody else&#39;s cousin', [['till', -8]]], ['There is no Monday', [['morale', -4]]]]],
    'storm' => ['who' => 'The roof', 'text' => 'It has started talking at night. A man on a ladder says a little now or a lot later.', 'picks' => [
        ['Mend it properly', [['till', -40], ['cond', 160]]], ['Patch it', [['till', -12], ['odds', 60, [['cond', 40]], [['cond', -90]]]]], ['Buckets', [['cond', -60]]]]],
    'bulk' => ['who' => 'A traveller in a good suit', 'text' => 'He has a lorry load of what you need, half price, tonight only, and would rather not say from where.', 'goods' => true, 'picks' => [
        ['Take the lot', [['till', -20], ['stock', 5], ['heat', 110]]], ['Ask to see the papers', [['odds', 35, [['till', -14], ['stock', 3]], []]]], ['Show him the door', [['rep', 6]]]]],
    'charity' => ['who' => 'The orphanage', 'text' => 'They would like a donation. Eleven children have come to ask for it, in a row, by height.', 'picks' => [
        ['Be generous', [['till', -30], ['rep', 55], ['morale', 5]]], ['Something small', [['till', -7], ['rep', 10]]], ['Hide until they leave', [['rep', -12]]]]],
    'rival' => ['who' => 'A rival', 'text' => 'They have cut their prices and are telling everyone that you are finished.', 'picks' => [
        ['Match them for a week', [['trade', -9, 6], ['rep', 40]]], ['Spend it on noise', [['till', -26], ['trade', 8, 6]]], ['Let them bleed', [['odds', 55, [['trade', 7, 6]], [['trade', -10, 6]]]]]]],
    'party' => ['who' => 'The calendar', 'text' => 'It has been some time since anybody here had a night off with music in it.', 'picks' => [
        ['Throw a proper party', [['till', -32], ['morale', 20], ['odds', 80, [], [['cond', -50]]]]], ['Sandwiches at noon', [['till', -6], ['morale', 5]]], ['Say nothing', [['morale', -3]]]]],
    'machine' => ['who' => 'A salesman', 'text' => 'He has a machine that does the work of three men. He has brought the three men, to show how sad they look.', 'picks' => [
        ['Buy it', [['till', -60], ['odds', 70, [['trade', 14, 10], ['cond', 30]], [['cond', -40]]]]], ['Rent it for a week', [['till', -20], ['trade', 9, 6]]], ['Keep the men', [['morale', 6]]]]],
    // each trade's own
    'scoop' => ['kinds' => ['stand', 'press'], 'who' => 'A boy with ink on him', 'text' => 'Tomorrow&#39;s front page is a judge, a hotel and a parrot. He will sell you the early edition.', 'picks' => [
        ['Buy it', [['till', -20], ['trade', 24, 2]]], ['Buy it and shout it early', [['till', -20], ['odds', 62, [['trade', 42, 2]], [['rep', -50], ['heat', 60]]]]], ['Wait for it like everybody else', []]]],
    'contest' => ['kinds' => ['cart'], 'who' => 'A very large sailor', 'text' => 'He bets he can eat forty. There is a crowd already.', 'picks' => [
        ['Take the bet', [['odds', 58, [['till', 45], ['trade', 12, 3]], [['till', -35], ['trade', 15, 3]]]]], ['Sell to the crowd', [['trade', 10, 2]]], ['Move along', []]]],
    'getaway' => ['kinds' => ['garage', 'trucks'], 'who' => 'A man who will not take his hat off', 'text' => 'He needs something fast, with different plates, by midnight. He has not asked the price.', 'picks' => [
        ['Do it', [['till', 85], ['heat', 190]]], ['Do it slowly and make a telephone call', [['heat', -150], ['rep', 20], ['odds', 70, [], [['cond', -90]]]]], ['The garage is closed', []]]],
    'coat' => ['kinds' => ['laundry'], 'who' => 'A bundle nobody collected', 'text' => 'There is a pistol in the lining, and the name on the ticket belongs to an alderman.', 'picks' => [
        ['Return it, pressed, to the alderman', [['odds', 66, [['till', 55], ['heat', -100]], [['heat', 120]]]]], ['Hand it in', [['rep', 30], ['heat', -60]]], ['It was never here', []]]],
    'hops' => ['kinds' => ['brewery'], 'who' => 'The head brewer', 'text' => 'There is an old recipe. It wants honey, a week, and faith.', 'picks' => [
        ['Brew it', [['till', -30], ['odds', 60, [['rep', 60], ['trade', 14, 8]], [['rep', -15]]]]], ['A small batch', [['till', -10], ['rep', 15]]], ['Stick to ale', []]]],
    'diva' => ['kinds' => ['club', 'studio'], 'who' => 'The star', 'text' => 'The dressing room is the wrong green. Nothing will happen until it is the right green.', 'picks' => [
        ['Paint it. Twice', [['till', -25], ['trade', 12, 5]]], ['Send the understudy on', [['odds', 40, [['trade', 20, 5], ['rep', 25]], [['trade', -14, 4]]]]], ['Wait', [['trade', -8, 3], ['morale', 3]]]]],
    'raid' => ['kinds' => ['club', 'casino'], 'who' => 'A friend at the station', 'text' => 'There is a raid tonight. He thought you would like to know, and has thought about what it is worth.', 'picks' => [
        ['Pay him and clear the back room', [['till', -30], ['heat', -160]]], ['Close for the night', [['trade', -60, 1], ['heat', -60]]], ['Let them come', [['odds', 55, [['rep', 25]], [['heat', 180], ['till', -40]]]]]]],
    'stowaway' => ['kinds' => ['ships', 'airline'], 'who' => 'A stowaway', 'text' => 'Well dressed, very calm, and offering to pay ten times the fare not to be mentioned.', 'picks' => [
        ['Take the money', [['till', 60], ['heat', 170]]], ['Hand them to the harbour police', [['rep', 25], ['heat', -60]]], ['Give them a mop', [['cond', 25]]]]],
    'canary' => ['kinds' => ['mine'], 'who' => 'The canary', 'text' => 'It has stopped singing. It may be sulking.', 'picks' => [
        ['Everybody out for two days', [['trade', -40, 2], ['morale', 14]]], ['Send for new fans', [['till', -45], ['cond', 90]]], ['Buy another canary', [['odds', 72, [], [['morale', -20], ['cond', -120]]]]]]],
    'whale' => ['kinds' => ['casino'], 'who' => 'A guest with three bodyguards', 'text' => 'He would like the limit raised for one night. Only for him. Only for as long as he likes.', 'picks' => [
        ['Raise it', [['odds', 57, [['till', 190], ['rep', 30]], [['till', -170], ['rep', 30]]]]], ['Raise it a little', [['odds', 56, [['till', 70]], [['till', -55]]]]], ['Offer him dinner', [['till', -6], ['rep', 8]]]]],
    'spill' => ['kinds' => ['rig'], 'who' => 'The morning boat', 'text' => 'There is a slick four miles long and it is pointing at you like a finger.', 'picks' => [
        ['Clean it up and say so', [['till', -55], ['rep', 60]]], ['Clean it up quietly', [['till', -30], ['odds', 65, [], [['rep', -60]]]]], ['It must be a ship&#39;s', [['rep', -30], ['heat', 60]]]]],
    'diver' => ['kinds' => ['rig'], 'who' => 'The diver', 'text' => 'One of the legs has a crack in it. He says it is a small crack. He has asked to be paid in advance.', 'picks' => [
        ['Bring in the welders', [['till', -50], ['cond', 180]]], ['A clamp and a prayer', [['till', -12], ['odds', 62, [['cond', 40]], [['cond', -170]]]]], ['Watch it', [['cond', -70]]]]],
    'record' => ['kinds' => ['airline'], 'who' => 'A pilot', 'text' => 'They want to try for the ocean record, with your name on the tail and a newsreel man in the back.', 'picks' => [
        ['Let them go', [['till', -45], ['odds', 58, [['rep', 110], ['trade', 14, 8]], [['rep', -40], ['cond', -60]]]]], ['Paint the name on and stay home', [['till', -10], ['rep', 12]]], ['Ground them', [['morale', -6]]]]],
];

/** The things that can come up for a kind. */
function firm_event_pool(string $kind): array
{
    return array_keys(array_filter(MCC_FIRM_EVENTS, fn (array $e): bool => (!isset($e['kinds']) || in_array($kind, $e['kinds'], true)) && (empty($e['goods']) || MCC_FIRMS[$kind]['uses'] !== null)));
}

/** At midnight: an old question answers itself, and a new one may come up. A company nobody visits is left in peace. */
function firm_event_turn(array &$f, int $day, array &$notes): void
{
    if (!empty($f['st']['thread'])) {                            // one matter at a time
        firm_thread_night($f, $day, $notes);
        return;
    }
    $ev = $f['st']['event'] ?? null;
    if ($ev !== null && $day >= $ev['until']) {
        $picks = MCC_FIRM_EVENTS[$ev['key']]['picks'] ?? [];
        if ($picks) {
            $notes[] = 'Nobody answered ' . lcfirst(MCC_FIRM_EVENTS[$ev['key']]['who']) . '. ' . firm_event_apply($f, end($picks)[1]);
        }
        $f['st']['event'] = null;
        $f['st']['event_day'] = $day;
        return;
    }
    if ($ev === null && $day - (int)$f['tended'] < 8 && $day > (int)($f['st']['event_day'] ?? 0) + 1 && firm_chance(MCC_FIRM_EVENT_CHANCE)) {
        $people = !empty($f['st']['hands']);
        if ($people && (isset($f['st']['next']) || random_int(1, 100) <= MCC_THREAD_SHARE) && firm_thread_start($f, $day)) {
            return;                                              // where people have names, most of what comes up is about them
        }
        $pool = array_values(array_diff(firm_event_pool($f['kind']), $f['st']['had'] ?? [], $people ? MCC_FIRM_EVENT_CROWD : []));
        $own = array_values(array_filter($pool, fn (string $e): bool => isset(MCC_FIRM_EVENTS[$e]['kinds'])));
        $from = $own && random_int(1, 100) <= 35 ? $own : $pool;
        $key = $from[random_int(0, count($from) - 1)];
        $f['st']['event'] = ['key' => $key, 'until' => $day + MCC_FIRM_EVENT_DAYS];
        $f['st']['had'] = array_slice([$key, ...($f['st']['had'] ?? [])], 0, 5);
    }
}

/** The most a choice can take out of the till, at the worst the dice can do. Below nought: it brings money in. */
function firm_event_most(array $effects, int $gross): int
{
    $most = 0;
    foreach ($effects as $x) {
        $most += match ($x[0]) { 'till' => -(int)round($gross * $x[1] / 100), 'odds' => max(firm_event_most($x[2], $gross), firm_event_most($x[3], $gross)), default => 0 };
    }
    return $most;
}

/** Carry out effects on a company. What the till cannot pay is let off, which is for the night; somebody who chooses is asked firm_event_most() first. Returns what happened in words; money moved is added up in $f['moved']. */
function firm_event_apply(array &$f, array $effects): string
{
    $gross = firm_gross($f);
    $said = [];
    foreach ($effects as $x) {
        if ($x[0] === 'odds') {
            $won = firm_chance($x[1]);
            $said[] = $won ? 'It came off.' : 'It went wrong.';
            $said[] = firm_event_apply($f, $won ? $x[2] : $x[3]);
        } elseif ($x[0] === 'till') {
            $n = (int)round($gross * $x[1] / 100);
            $n = $n < 0 ? -min((int)$f['till'], -$n) : $n;
            $f['till'] = (int)$f['till'] + $n;
            $f['moved'] = (int)($f['moved'] ?? 0) + $n;
            $said[] = ($n < 0 ? 'Cost: $' : 'Into the till: $') . number_format(abs($n)) . '.';
        } elseif ($x[0] === 'trade') {
            $f['st']['boost'][] = [$x[1], $x[2]];
            $said[] = 'Trade ' . ($x[1] > 0 ? 'up' : 'down') . ' ' . abs($x[1]) . '% for ' . $x[2] . ($x[2] === 1 ? ' day.' : ' days.');
        } elseif ($x[0] === 'stock') {
            $good = MCC_FIRMS[$f['kind']]['uses'][0];
            $n = min(max(0, firm_store_room($f) - (int)($f['st']['stock'][$good] ?? 0)), firm_goods_for($good, $gross * MCC_FIRMS[$f['kind']]['uses'][1] * $x[1]));
            $f['st']['stock'][$good] = (int)($f['st']['stock'][$good] ?? 0) + $n;
            $said[] = number_format($n) . ' ' . MCC_FIRM_GOODS[$good]['units'] . ' in the store.';
        } elseif (!in_array($x[0], ['rep', 'cond', 'morale', 'heat'], true)) {              // done to people: FirmThreads.php
            $said[] = hand_effect($f, $x) ?? '';
        } else {
            $top = $x[0] === 'morale' ? 100 : 1000;
            $f[$x[0]] = max(0, min($top, (int)$f[$x[0]] + $x[1]));
            $said[] = ['rep' => ['Your name is better for it.', 'Your name is worse for it.'], 'cond' => ['The place is in better shape.', 'The place is in worse shape.'], 'morale' => ['The crew are happier.', 'The crew are not happy.'],
                'heat' => ['The law is a little more interested in you.', 'The law is a little less interested in you.']][$x[0]][$x[1] > 0 ? 0 : 1];
        }
    }
    return implode(' ', array_filter($said)) ?: 'Nothing came of it.';
}

/** A choice's effects in a few words, for the button's label underneath. $gross turns percentages into money. */
function firm_event_hint(array $effects, int $gross): string
{
    $out = [];
    foreach ($effects as $x) {
        if (function_exists('hand_hint') && ($people = hand_hint($x)) !== null) {
            $out[] = $people;
            continue;
        }
        $out[] = match ($x[0]) {
            'odds' => $x[1] . '% chance: ' . (firm_event_hint($x[2], $gross) ?: 'nothing happens') . '; if not, ' . (firm_event_hint($x[3], $gross) ?: 'nothing happens'),
            'till' => ($x[1] < 0 ? 'costs ' : 'brings ') . money_formatter(abs((int)round($gross * $x[1] / 100))),
            'trade' => 'trade ' . ($x[1] > 0 ? '+' : '&minus;') . abs($x[1]) . '% for ' . $x[2] . ($x[2] === 1 ? ' day' : ' days'),
            'stock' => "goods for {$x[1]} days",
            'rep' => $x[1] > 0 ? 'better name' : 'worse name', 'cond' => $x[1] > 0 ? 'better upkeep' : 'wear and damage',
            'morale' => $x[1] > 0 ? 'happier crew' : 'unhappy crew', default => $x[1] > 0 ? 'more attention from the law' : 'less attention from the law',
        };
    }
    return implode(', ', $out);
}
