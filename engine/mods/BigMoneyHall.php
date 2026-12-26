<?php
declare(strict_types=1);

/**
 * LMCodes: what the Hall does about the residents' big money (BigMoney.php). Whoever holds the office, it is the policy that decides: a friendly one gives work to whoever has the
 * right friends, a hard one gives it straight and sends the police round now and then. Under a caretaker the work is straight and nobody is sent anywhere.
 *
 * When a resident holds the office and is in one of the residents' gangs, that gang is the friend: work goes to companies that pay it, whatever the policy but a hard one, and when the
 * police go round they do not find its address.
 *
 * The Don may be a player. Nothing here is put down to them by name, nothing comes out of the city fund, and nothing asks them for anything: it is the clerks, who have been
 * there longer than any Don. Players' companies bid for the city's real tenders (FirmTender.php), which have nothing to do with this.
 *
 * SOMEBODY MAY HAVE ASKED FOR IT: the police by a string (Strings.php), or the policy by an order to the Don (HarrowOrders.php). Then it is a residents' affair. A gang with a player in it goes on collecting
 * and is not fined, a company with a player in it is spared the bad days, and a robbery or a piece of work that has a player on either side of it goes by the policy the Don chose.
 */
const MCC_BIG_LEAN = ['blind' => 'soft', 'amnesty' => 'soft', 'port' => 'soft', 'season' => 'soft', 'curfew' => 'hard', 'wage' => 'hard', 'school' => 'hard'];
const MCC_BIG_WORK_REST = 4 * 86400;       // from one contract in a city to the next; and in a big one, that much less for each MCC_BIG_WORK_EACH companies (half with as many, a third with twice as many, and so on)
const MCC_BIG_WORK_EACH = 30;
const MCC_BIG_WORK_WAIT = [28800, 57600];  // seconds the papers lie on the desk
const MCC_BIG_WORK_PRICE = [90, 105];      // percent of an ordinary day's takings that a straight one pays...
const MCC_BIG_WORK_BENT = [140, 170];      // ...and a bent one...
const MCC_BIG_WORK_CUT = 20;               // ...of which this many percent goes to the friends
const MCC_BIG_CRACK = 36 * 3600;           // how long the police stay
const MCC_BIG_CRACK_REST = 7 * 86400;
const MCC_BIG_CRACK_FINE = 20;             // percent of what a gang's vault holds over the players' part
/** [the work, what became of it when it was bent]. */
const MCC_BIG_WORKS = [
    ['Painting the railings round the Hall', 'The railings are very handsome from the one side that was painted.'],
    ['Two hundred new street lamps', 'A hundred and ten were delivered. The rest are said to be resting.'],
    ['A new roof for the baths', 'It keeps out most weathers that come from above.'],
    ['Printing the by-laws', 'Several pages are the same page.'],
    ['Carting away the old tram rails', 'They were carted away twice, by the invoice.'],
    ['Benches for the park', 'They are benches, in that nobody has proved otherwise.'],
    ['Clearing the drains on the low road', 'The drains have been spoken to.'],
    ['A clock for the market', 'It is right twice a day, which is what was agreed.'],
    ['Feeding the night shift at the pumping station', 'The night shift would like to know what it was.'],
    ['Counting the city\'s pigeons', 'The report says many.'],
];

/** The office as this part sees it: ['lean' => soft, hard or even, 'policy' => its name]. */
function big_hall(int $city): array
{
    $h = hall_state()[$city] ?? null;
    $key = (string)($h['policy'] ?? 'steady');
    return ['lean' => MCC_BIG_LEAN[$key] ?? 'even', 'policy' => hall_policy($key)['name']];
}

/** Whether the policy there is not the one the Don chose for the city: somebody had them change it, and players go by the old one. */
function big_told(int $city): bool
{
    $h = hall_state()[$city] ?? null;
    return $h !== null && $h['policy'] !== $h['own_policy'];
}

/** Whether the police are there now because somebody asked for it: by a string, or by a policy the Don would not have had. No query but strings_on(), except in the first days of a week. */
function big_told_police(int $city): bool
{
    global $db;
    if (!big_cracked($city)) {
        return false;
    }
    if (array_filter(strings_on(), fn (array $s): bool => $s['kind'] === 'crack' && $s['city'] === $city) || nation_police($city)) {
        return true;
    }
    $week = turf_week(big_pulse($city)['crack'] - MCC_BIG_CRACK);        // they may have been sent before Monday, by an office that has changed hands since
    $own = $week === turf_week() ? (big_told($city) ? hall_state()[$city]['own_policy'] : null) : $db->value('SELECT `own` FROM `v4_harrow_policy` WHERE `city` = ? AND `week` = ?', [$city, $week]);
    return $own !== null && (MCC_BIG_LEAN[$own] ?? 'even') !== 'hard';
}

/** The residents' gang that the holder of the office is in, when the holder is a resident too; or 0. */
function big_don_gang(int $city): int
{
    global $db;
    $don = (int)(hall_state()[$city]['don'] ?? 0);
    return $don <= 0 ? 0 : (int)$db->value('SELECT `x`.`gang` FROM `users` AS `u` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `u`.`gang` WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$don], 0);
}

/** Put a piece of work on the desk. In a transaction. */
function big_contract_new(int $city): bool
{
    global $db;
    $now = time();
    if ($db->value('SELECT 1 FROM `v4_big_contracts` WHERE `city` = ? AND `at` > ? LIMIT 1', [$city, $now - intdiv(MCC_BIG_WORK_REST, 1 + intdiv(big_towns()[$city] ?? 0, MCC_BIG_WORK_EACH))]) !== null) {
        return false;
    }
    $work = random_int(0, count(MCC_BIG_WORKS) - 1);
    $db->insert('v4_big_contracts', ['city' => $city, 'work' => $work, 'at' => $now, 'due' => $now + random_int(...MCC_BIG_WORK_WAIT)]);
    return true;
}

/** Give it to somebody. The policy that counts is the one in force on the day. In a transaction. */
function big_contract_end(int $id): void
{
    global $db;
    $c = $db->row("SELECT * FROM `v4_big_contracts` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$id]);
    if ($c === null) {
        return;
    }
    $city = (int)$c['city'];
    $all = $db->all("SELECT `f`.`id`, `f`.`name`, `f`.`stars`, `c`.`gang` FROM `v4_firms` AS `f` LEFT JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `f`.`id` AND `c`.`gang` IN (SELECT `gang` FROM `v4_resident_gangs`) WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? ORDER BY `f`.`stars` DESC, `f`.`id`", [$city]);
    $don = big_don_gang($city);
    // straight, it goes to the best of them; and of several as good, to one who did not have the last
    $last = (int)$db->value("SELECT `firm` FROM `v4_big_contracts` WHERE `city` = ? AND `state` = 'done' ORDER BY `at` DESC LIMIT 1", [$city], 0);
    $best = array_values(array_filter($all, fn (array $f): bool => $f['stars'] === $all[0]['stars']));
    $best = array_values(array_filter($best, fn (array $f): bool => (int)$f['id'] !== $last)) ?: $best;
    $pick = function (string $lean) use ($all, $best, $don): array {
        $friends = $don > 0 && $lean !== 'hard' ? array_values(array_filter($all, fn (array $f): bool => (int)$f['gang'] === $don)) : [];       // the Don's own friends first, then anybody's
        $friends = $friends || $lean !== 'soft' ? $friends : array_values(array_filter($all, fn (array $f): bool => $f['gang'] !== null));
        return [$friends, $friends ? $friends[random_int(0, count($friends) - 1)] : ($best ? $best[random_int(0, count($best) - 1)] : null)];
    };
    [$friends, $won] = $pick(big_told($city) ? MCC_BIG_LEAN[hall_state()[$city]['own_policy']] ?? 'even' : big_hall($city)['lean']);
    if (big_told($city) && ($won === null || string_firm_free((int)$won['id']))) {
        [$friends, $won] = $pick(big_hall($city)['lean']);         // no player loses the work by a policy somebody had the Don change to
    }
    $f = $won === null ? null : big_firm((int)$won['id']);
    if ($f === null) {
        $db->exec("UPDATE `v4_big_contracts` SET `state` = 'off' WHERE `id` = ?", [$id]);
        return;
    }
    $gang = $friends ? (int)$won['gang'] : 0;
    $g = $gang > 0 ? (big_gangs($gang)[$gang] ?? null) : null;
    $bent = $g !== null;
    $price = (int)round(firm_gross($f) * random_int(...($bent ? MCC_BIG_WORK_BENT : MCC_BIG_WORK_PRICE)) / 100, -1);
    $cut = $bent ? intdiv($price * MCC_BIG_WORK_CUT, 100) : 0;
    $loser = '';
    foreach ($all as $o) {
        if ((int)$o['id'] !== $f['id'] && (int)$o['gang'] !== $gang) {
            $loser = big_name($o['name']);               // the best of those who had nobody to speak for them
            break;
        }
    }
    $f['till'] += $price - $cut;
    firm_book($f['id'], ['other' => $price, 'running' => $cut]);
    [$shop, $work] = [big_name($f['name']), MCC_BIG_WORKS[(int)$c['work']][0] ?? 'A piece of work'];
    firm_note($f['id'], ["The Hall has given us its work: {$work}, for $" . number_format($price) . '.']);
    firm_save($f);
    resident_book('contracts', $price);
    $db->exec("UPDATE `v4_big_contracts` SET `state` = 'done', `bent` = ?, `firm` = ?, `name` = ?, `loser` = ?, `gang` = ?, `gang_name` = ?, `price` = ?, `cut` = ? WHERE `id` = ?",
        [(int)$bent, $f['id'], substr($shop, 0, 80), $bent ? substr($loser, 0, 80) : '', $bent ? $gang : 0, $bent ? substr(big_name($g['gangNAME']), 0, 80) : '', $price, $cut, $id]);
    big_flow($city, $bent ? 'bent' : 'work', ['hall', 0, 'The Hall'], ['firm', $f['id'], $shop], $price, 0, "{$work} went to {$shop} for " . money_formatter($price) . ($bent ? ($loser !== '' ? ". {$loser} had asked for less." : '. Nobody else was told.') : ', the best of those who asked.'));
    if ($bent) {
        big_vault_in($g, $cut, 'cover');
        big_flow($city, 'cut', ['firm', $f['id'], $shop], ['gang', $gang, big_name($g['gangNAME'])], $cut, 10, big_name($g['gangNAME']) . ' were thanked for an introduction, with ' . money_formatter($cut) . '.');
        big_note('hall', 'contract', "{$work} went to {$shop}, who have friends.", ['city' => $city, 'weight' => 2, 'gang' => $gang, 'firm' => $f['id'], 'amount' => $price]);
    }
    if ($f['owner'] > 0) {
        resident_news('contract', $f['owner'], ($bent ? 'was given the city\'s work without anybody else being asked twice: ' : 'has won the city\'s work: ') . lcfirst($work) . ', for ' . money_formatter($price), $city, $bent ? 2 : 1);
    }
}

/** Whether the police are in the city's doorways now. */
function big_cracked(int $city): bool
{
    return big_pulse($city)['crack'] > time();
}

/**
 * The police go round: under a hard policy, once a week at most, where there is something to go round for. In a transaction. $ordered: from above (Strings.php), whatever the policy. Then, and under a policy the Don was told to have, never to a gang with a player in it.
 * $did: whom they went through, as ['fined' => [[gang, money], ...], 'cell' => a name or ''].
 */
function big_crackdown(int $city, bool $ordered = false, ?array &$did = null): bool
{
    global $db;
    $now = time();
    if (!$ordered && big_hall($city)['lean'] !== 'hard') {
        return false;
    }
    $ordered && $db->exec("INSERT IGNORE INTO `v4_big_pulse` (`city`, `since`, `at`, `why`) VALUES (?, ?, 0, '[]')", [$city, $now]);
    $p = $db->row('SELECT * FROM `v4_big_pulse` WHERE `city` = ? FOR UPDATE', [$city]);
    $gangs = array_map('intval', array_column($db->all('SELECT `gang`, COUNT(*) AS `n` FROM `v4_big_covers` AS `c` WHERE `city` = ? AND `gang` <> ? AND EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `c`.`gang`) GROUP BY `gang` ORDER BY `n` DESC, `gang` LIMIT 3', [$city, big_don_gang($city)]), 'gang'));
    $told = $ordered || big_told($city);
    $told && $gangs = array_values(array_filter($gangs, fn (int $g): bool => !string_players_in([$g], true)));
    if ($p === null || (int)$p['crack'] > ($ordered ? $now : $now - MCC_BIG_CRACK_REST + MCC_BIG_CRACK) || !$gangs) {
        return false;
    }
    $lead = big_leader($gangs[0]);
    $lead = $told && $lead !== null && !string_free([(int)$lead['userid']]) ? null : $lead;       // somebody a player is counting on is asked another day
    if ($lead !== null) {
        $lead = $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ? AND `user_level` = 0 AND `jail` = 0 AND `hospital` = 0 FOR UPDATE', [(int)$lead['userid']]);
    }
    $did = ['fined' => [], 'cell' => ''];
    foreach (big_gangs(...$gangs) as $id => $g) {
        $fine = intdiv(big_spare($g) * MCC_BIG_CRACK_FINE, 100);
        if ($fine > 0) {
            vault_why('fine');
            $fine = vault_take((int)$id, $fine) ? $fine : 0;
            resident_book('fines', -$fine);
        }
        $name = big_name($g['gangNAME']);
        $did['fined'][] = [$name, $fine];
        $fine > 0 ? big_flow($city, 'fine', ['gang', (int)$id, $name], ['hall', 0, 'The Hall'], $fine, 60, "The police went through {$name} and left with " . money_formatter($fine) . ', counted twice.')
            : big_flow($city, 'crack', ['hall', 0, 'The Hall'], ['gang', (int)$id, $name], 0, 60, "The police went through {$name} and left with a sofa.");
    }
    if ($lead !== null && !resident_held((int)$lead['userid'])) {
        resident_jailed((int)$lead['userid'], random_int(...MCC_BIG_CELL), 'Asked to explain several envelopes');
        $did['cell'] = (string)$lead['username'];
        resident_news('jail', (int)$lead['userid'], 'was asked to explain several envelopes, and is still explaining', $city, 2, 0, $gangs[0]);
    }
    $db->exec('UPDATE `v4_big_pulse` SET `crack` = ?, `at` = 0 WHERE `city` = ?', [$now + MCC_BIG_CRACK, $city]);       // and how trade stands is worked out again at once
    // one that was sent for leaves the round of a gang with a player in it as it was (string_crack_spares())
    $db->exec('UPDATE `v4_big_covers` AS `c` SET `c`.`fear` = FLOOR(`c`.`fear` / 2) WHERE `c`.`city` = ?' . ($told ? ' AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `c`.`gang` AND `u`.`user_level` <> 0)' : ''), [$city]);
    big_note('hall', 'crackdown', 'The police have gone round the gangs that take envelopes.', ['city' => $city, 'weight' => 2, 'gang' => $gangs[0]]);
    big_pulses(true);
    return true;
}
