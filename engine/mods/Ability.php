<?php
declare(strict_types=1);

/**
 * LMCodes: what a player is known for. At the end of each skill line stand two abilities, and a player who has reached the last
 * station of a line may have one of them. One at a time out of all six, changed once a week at most, and shown on their profile.
 *
 * An ability is something to do, once a day, at a moment the player picks: walk out of a cell, leave by the kitchen when the police come,
 * get up from the blow that finished you, waste somebody's best punch, send in a bill for a job that went wrong, or wait for a better
 * buyer. None of them adds to a percentage. The two of a line are meant to be worth the same (tools/dev/ability_sim.php plays them).
 *
 * Every ability has three ways of doing it. The first comes with it, and the other two cost MCC_ABILITY_WAY_POINTS skill points each,
 * for good. They trade one thing for another and are not better, so points keep a use once every skill is bought.
 *
 * WHERE IT IS KEPT. The one in use is a row of v4_skills ('do_talk', its ranks being the way), and so is each way learned
 * ('way_talk2'). Every page that asks for a bonus has read those rows already, so knowing it costs no query, and a reset, an heir and an undone
 * retirement treat them as they treat skills. When it was last changed is in v4_abilities, which none of those touch: gold cannot hurry it.
 *
 * What a crime or a chase leaves open is one offer in v4_abilities, taken with a button (ability_use()). The two for fights are part of the
 * fighter's kit (ability_arm()) and are claimed in the turn they happen.
 */
const MCC_ABILITY_WEEK = 7 * 86400;        // before what you are known for can change
const MCC_ABILITY_WAY_POINTS = 5;          // skill points for another way of doing it: twelve of them, so 60 points after the 57 the skills cost
const MCC_ABILITY_OFFER = 900;             // seconds that a crime can still be billed for, or its take left with a buyer
const MCC_ABILITY_TALK = ['heat' => 20, 'bail' => 1, 'stay' => 3];                   // heat for a word; the envelope, in times your own bail; a wrong name, and one part in so many of the stay
const MCC_ABILITY_COAT = 1.0;              // what the doorman wants, in the prices of a chase (chase_price())
const MCC_ABILITY_QUIET = 4 * 3600;        // and how much longer than usual nobody starts another chase
const MCC_ABILITY_RISE = [1 => 10, 2 => 6, 3 => 15];          // percent of full health you get up with
const MCC_ABILITY_BILL = 30;               // percent of what the job would have paid
const MCC_ABILITY_WAIT = [1 => [20, 30], 2 => [68, 70], 3 => [4, 12]];              // hours the buyer takes, and percent he puts on top
const MCC_ABILITY_CAP = 2.0;               // and neither is ever worth more than this share of a day's work, in percent
const MCC_ABILITY_NERVE = MCC_ABILITY_CAP * 8 / 100;           // the same share in brave: a day's work is eight bars of it
/** key => its line, its name, its picture, what people say of you, what it does, when the button is there, and the three ways of doing it. Never change a key or the number of a way once live. */
const MCC_ABILITIES = [
    'talk' => ['line' => 'shadow', 'name' => 'Silver Tongue', 'icon' => 'chat', 'known' => 'Has talked their way out of a locked cell', 'text' => 'Everybody has a mother. Ask after her.',
        'does' => 'When a crime puts you in a cell, talk your way out of it.', 'when' => 'After an arrest for a crime, for as long as you are inside.',
        'ways' => [1 => ['A quiet word', 'You are out at once. They remember your face: 20 points of heat.'], 2 => ['An envelope', 'You are out at once, and nobody remembers a thing. It costs what your bail would.'], 3 => ['Somebody else&rsquo;s name', 'It costs nothing and adds no heat, but you sit out a third of the time first.']]],
    'side' => ['line' => 'shadow', 'name' => 'The Side Door', 'icon' => 'key', 'known' => 'Was here a minute ago', 'text' => 'Every kitchen has a second way out. Tip the cook.',
        'does' => 'When the police come for you, be gone before the chase begins.', 'when' => 'While a chase is waiting, before the first turning. Not when others are in the car with you.',
        'ways' => [1 => ['Through the kitchen', 'They lose you, and the trail goes cold: 40 points of heat off, as for a clean escape.'], 2 => ['Up the back stairs', 'They lose you, and your heat stays as it is, with what it adds to a crime.'], 3 => ['A coat from the doorman', 'You buy his coat and hat. Your heat stays, and nobody starts another chase for six hours.']]],
    'rise' => ['line' => 'muscle', 'name' => 'Up Again', 'icon' => 'trophy', 'known' => 'Does not stay down', 'text' => 'The count is only a suggestion.',
        'does' => 'The first blow of the day that should finish you does not.', 'when' => 'By itself, in a fight you start or one that finds you. Whoever is about to fight you is told.',
        'ways' => [1 => ['On your feet', 'You get up with 10% of your health. Getting up is all you do that turn.'], 2 => ['Up swinging', 'You get up with 6%, and an edge on your next hit.'], 3 => ['On your own doorstep', 'You get up with 15%, but only when somebody else picked the fight.']]],
    'feint' => ['line' => 'muscle', 'name' => 'The Feint', 'icon' => 'swords', 'known' => 'Watch the other hand', 'text' => 'They hit exactly where you were going to be.',
        'does' => 'In one turn of a fight you start, make their move go wrong.', 'when' => 'In a fight you started, on the turn you choose. It goes with whatever you do that turn.',
        'ways' => [1 => ['The empty coat', 'Whatever they were about to do hits nothing, and a guard is no guard.'], 2 => ['Close work', 'What they throw does half as much, and you have a big edge on your next hit.'], 3 => ['Nowhere to go', 'Your own blow lands 97 times in 100. They do what they were going to do.']]],
    'bill' => ['line' => 'money', 'name' => 'Send the Bill', 'icon' => 'tag', 'known' => 'Gets paid either way', 'text' => 'Hours worked, materials, one window.',
        'does' => 'When a crime comes to nothing, somebody pays you for your trouble.', 'when' => 'For a quarter of an hour after a crime that paid you nothing. You can write it in a cell.',
        'ways' => [1 => ['In money', '30% of what the job would have paid.'], 2 => ['In lessons', '30% of the experience it would have taught, and no money.'], 3 => ['In nerve', '30% of the brave it cost you comes back, up to a sixth of your bar, and no money.']]],
    'wait' => ['line' => 'money', 'name' => 'The Better Buyer', 'icon' => 'clock', 'known' => 'Never takes the first offer', 'text' => 'He will ring. They always ring.',
        'does' => 'Leave what a crime paid you with a man who can do better for it.', 'when' => 'For a quarter of an hour after a crime that paid. He takes one thing at a time.',
        'ways' => [1 => ['Tomorrow', 'He has it for 20 hours and brings back 30% more.'], 2 => ['When the boat comes in', 'He has it for 68 hours and brings back 70% more.'], 3 => ['Before supper', 'He has it for 4 hours and brings back 12% more.']]],
];

/** The skill a line ends in. */
function ability_end(string $line): string
{
    return ['shadow' => 'ghost', 'muscle' => 'standing', 'money' => 'house'][$line];
}

/** What a player is known for: ['key' => 'talk', 'way' => 1], or null. No query of its own on a page that has asked for a bonus. */
function ability_of(int $userid): ?array
{
    return ability_read((string)(outfit_beside($userid)['skills'] ?? ''));
}

/** The same from 'ghost:1,do_talk:2'. */
function ability_read(string $skills): ?array
{
    $rows = [];
    foreach (array_filter(explode(',', $skills)) as $x) {
        [$k, $n] = explode(':', $x);
        $rows[$k] = (int)$n;
    }
    return ability_in($rows);
}

/** The same from a list of [skill => ranks]. The last station has to be theirs: whoever has given their points back is known for nothing. */
function ability_in(array $rows): ?array
{
    foreach (MCC_ABILITIES as $key => $a) {
        if (($rows["do_{$key}"] ?? 0) > 0 && ($rows[ability_end($a['line'])] ?? 0) > 0) {
            return ['key' => $key, 'way' => isset($a['ways'][$rows["do_{$key}"]]) ? $rows["do_{$key}"] : 1];
        }
    }
    return null;
}

/** Every row a player has in the skill tree, the abilities' own among them: [skill => ranks]. */
function ability_rows(int $userid): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `skill`, `ranks` FROM `v4_skills` WHERE `userid` = ?', [$userid]), 'ranks', 'skill'));
}

/** The ways learned, of all abilities: ['talk' => [1, 3], ...]. The first way of each is everybody's. */
function ability_ways(array $rows): array
{
    $out = [];
    foreach (MCC_ABILITIES as $key => $a) {
        $out[$key] = array_values(array_filter(array_keys($a['ways']), fn (int $w): bool => $w === 1 || isset($rows["way_{$key}{$w}"])));
    }
    return $out;
}

/** The skill points in all of it: ranks, and ways of using an ability. What a player has left is their level less this. */
function skill_spent(array $rows): int
{
    return array_sum(array_intersect_key($rows, MCC_SKILLS)) + MCC_ABILITY_WAY_POINTS * array_sum(array_map(fn (array $w): int => count($w) - 1, ability_ways($rows)));
}

/** Whether there is anything a point could still buy. */
function skill_all(array $rows): bool
{
    return skill_spent($rows) >= array_sum(array_column(MCC_SKILLS, 'ranks')) + MCC_ABILITY_WAY_POINTS * (array_sum(array_map(fn (array $a): int => count($a['ways']), MCC_ABILITIES)) - count(MCC_ABILITIES));
}

/** A player's row, with 'used' => whether today's has gone. $lock: call in a transaction with the player locked. */
function ability_row(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run('INSERT INTO `v4_abilities` (`userid`) VALUES (?) ON DUPLICATE KEY UPDATE `userid` = `userid`', [$userid]);
    }
    $r = $db->row('SELECT `a`.*, COALESCE((SELECT `uses` FROM `v3_perk_uses` WHERE `userid` = `me`.`id` AND `day` = ? AND `perk` = \'ability\'), 0) AS `used`
                   FROM (SELECT ? AS `id`) AS `me` LEFT JOIN `v4_abilities` AS `a` ON `a`.`userid` = `me`.`id`' . ($lock ? ' FOR UPDATE' : ''), [date('Y-m-d'), $userid]) ?? [];
    $out = ['known' => (string)($r['known'] ?? ''), 'offer' => (string)($r['offer'] ?? '')];
    foreach (['changed', 'offer_ref', 'offer_until', 'kept', 'kept_more', 'kept_at', 'used'] as $k) {
        $out[$k] = (int)($r[$k] ?? 0);
    }
    return $out;
}

function ability_forget(int $userid): void
{
    unset($GLOBALS['mcc_skill_cache'][$userid], $GLOBALS['mcc_beside'][$userid]);
}

// ---- choosing

/** Why a player may not be known for this now, or null. $rows from ability_rows(), $row from ability_row(). */
function ability_blocked(string $key, array $rows, array $row, int $now): ?string
{
    $line = MCC_ABILITIES[$key]['line'];
    if (($rows[ability_end($line)] ?? 0) < 1) {
        return 'Get to the end of the ' . MCC_SKILL_LINES[$line]['name'] . ' line first.';
    }
    $is = ability_in($rows);
    if ($is !== null && $is['key'] === $key) {
        return 'You are known for this.';
    }
    $free = $row['changed'] + MCC_ABILITY_WEEK;
    return $row['known'] !== '' && $row['known'] !== $key && $free > $now ? 'People need a week to forget. You can change on ' . date('l', $free) . ' at ' . date('H:i', $free) . '.' : null;
}

/** Be known for something. The first time is at once, and after that once a week. Null when done, or why not. */
function ability_choose(int $userid, string $key, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_ABILITIES[$key])) {
        return 'Nobody is known for that.';
    }
    $why = $db->transaction(function () use ($db, $userid, $key, $now): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row = ability_row($userid, true);
        $why = ability_blocked($key, ability_rows($userid), $row, $now);
        if ($why !== null) {
            return $why;
        }
        $all = array_map(fn (string $k): string => "do_{$k}", array_keys(MCC_ABILITIES));
        $db->exec('DELETE FROM `v4_skills` WHERE `userid` = ? AND `skill` IN (' . implode(',', array_fill(0, count($all), '?')) . ')', [$userid, ...$all]);
        $db->insert('v4_skills', ['userid' => $userid, 'skill' => "do_{$key}", 'ranks' => 1]);
        // taking up the same one again, after giving every point back, is no change and does not start the week again
        $db->exec('UPDATE `v4_abilities` SET `changed` = ?, `known` = ?, `offer` = \'\' WHERE `userid` = ?', [$row['known'] === $key ? $row['changed'] : $now, $key, $userid]);
        return null;
    });
    ability_forget($userid);
    return $why;
}

/** Why another way cannot be learned now, or null. */
function ability_way_blocked(string $key, int $way, array $rows, int $level): ?string
{
    $line = MCC_ABILITIES[$key]['line'];
    $left = max(0, $level - skill_spent($rows));
    return match (true) {
        in_array($way, ability_ways($rows)[$key], true) => 'You know this one.',
        ($rows[ability_end($line)] ?? 0) < 1 => 'Get to the end of the ' . MCC_SKILL_LINES[$line]['name'] . ' line first.',
        $left < MCC_ABILITY_WAY_POINTS => 'It takes ' . MCC_ABILITY_WAY_POINTS . " points, and you have {$left}.",
        default => null,
    };
}

/** Learn another way of doing one, for good. Null when learned, or why not. */
function ability_learn(int $userid, string $key, int $way): ?string
{
    global $db;
    if (!isset(MCC_ABILITIES[$key]['ways'][$way])) {
        return 'There is no such way.';
    }
    $why = $db->transaction(function () use ($db, $userid, $key, $way): ?string {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $why = ability_way_blocked($key, $way, ability_rows($userid), $level);
        if ($why === null) {
            $db->insert('v4_skills', ['userid' => $userid, 'skill' => "way_{$key}{$way}", 'ranks' => 1]);
        }
        return $why;
    });
    ability_forget($userid);
    return $why;
}

/** Do it another way from now on. As often as you like: today's is used once however it is done. */
function ability_turn(int $userid, int $way): ?string
{
    global $db;
    $why = $db->transaction(function () use ($db, $userid, $way): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $rows = ability_rows($userid);
        $is = ability_in($rows);
        if ($is === null || !in_array($way, ability_ways($rows)[$is['key']], true)) {
            return 'You do not know how.';
        }
        $db->exec('UPDATE `v4_skills` SET `ranks` = ? WHERE `userid` = ? AND `skill` = ?', [$way, $userid, "do_{$is['key']}"]);
        return null;
    });
    ability_forget($userid);
    return $why;
}

// ---- what a crime or a chase leaves open

/** What the bill comes to, or the better buyer's extra. */
function ability_sum(int $of, int $percent, int $level): int
{
    // the longest wait is worth two and a third of an ordinary one, and may be, so the ceiling goes with it
    return (int)round(min($of * $percent / 100, days_share(MCC_ABILITY_CAP, $level) * max(1, $percent / MCC_ABILITY_BILL)));
}

/** From crime_after(): a crime is over. Leaves an offer for whoever has a use for how it went. */
function ability_crime(int $userid, array $crime, string $result, array $out): void
{
    global $db;
    $is = ability_of($userid);
    $offer = match ($is['key'] ?? '') {
        'talk' => $result === 'jail' && $out['jail'] > 0 ? [crc32((string)$crime['crimeJREASON']), $out['jail'] * 60] : null,
        'bill' => $result !== 'win' && $out['money'] === 0 && (int)$crime['crimeSUCCESSMUNY'] > 0 ? [(int)$crime['crimeID'], MCC_ABILITY_OFFER] : null,
        'wait' => $out['money'] > 0 ? [$out['money'], MCC_ABILITY_OFFER] : null,
        default => null,
    };
    if ($offer !== null && perk_used_today($userid, 'ability') === 0) {
        $db->run('INSERT INTO `v4_abilities` (`userid`, `offer`, `offer_ref`, `offer_until`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `offer` = VALUES(`offer`), `offer_ref` = VALUES(`offer_ref`), `offer_until` = VALUES(`offer_until`)', [$userid, $is['key'], $offer[0], time() + $offer[1]]);
    }
}

/** Whether a chase belongs to a job done with others, who are in the car and would not thank anybody for leaving it. */
function ability_shared_chase(int $chase): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_scores` WHERE `chase` = ? LIMIT 1', [$chase]) !== null || $db->value('SELECT 1 FROM `v4_rail_bands` WHERE `chase` = ? LIMIT 1', [$chase]) !== null;
}

/** Whether there is something to press now. $row from ability_row(), $me has jail, $chase from chase_get(). */
function ability_offered(array $is, array $row, array $me, ?array $chase, int $now): bool
{
    if ($row['used'] > 0) {
        return false;
    }
    return match ($is['key']) {
        'side' => $chase !== null && $chase['step'] === 0 && $chase['touched'] > $now - MCC_CHASE_WAIT && (int)$me['jail'] === 0 && !ability_shared_chase($chase['id']),
        'talk' => $row['offer'] === 'talk' && $row['offer_until'] > $now && (int)$me['jail'] > 0,
        'bill' => $row['offer'] === 'bill' && $row['offer_until'] > $now,
        'wait' => $row['offer'] === 'wait' && $row['offer_until'] > $now && $row['kept_at'] === 0,
        default => false,
    };
}

/**
 * Do it. Today's use, the offer and what it changes go together or not at all, under the player's own lock, so ten requests do it once.
 * ['tone', 'title', 'text', 'gains'] for play_outcome(), or ['why' => ...].
 */
function ability_use(int $userid, string $key, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $why = '';
    $did = $after = null;
    $done = $db->attempt(function () use ($db, $userid, $key, $now, &$why, &$did, &$after): bool {
        $after = null;
        $me = $db->row('SELECT `level`, `money`, `jail`, `jail_reason`, `brave`, `maxbrave` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $is = ability_in(ability_rows($userid));
        $row = ability_row($userid, true);
        $chase = $key === 'side' ? chase_get($userid, true) : null;
        if ($is === null || $is['key'] !== $key || !ability_offered($is, $row, $me, $chase, $now) || ($key === 'talk' && crc32((string)$me['jail_reason']) !== $row['offer_ref'])) {
            $why = $row['used'] > 0 ? 'You have done that once today. Tomorrow.' : 'The moment for it has gone.';
            return false;
        }
        $level = (int)$me['level'];
        $way = $is['way'];
        $say = MCC_ABILITIES[$key]['ways'][$way][0];
        if ($key === 'talk') {
            $cost = $way === 2 ? $level * MCC_BAIL_PER_LEVEL * MCC_ABILITY_TALK['bail'] : 0;
            if ($cost > (int)$me['money']) {
                $why = 'The envelope would have to have ' . money_formatter($cost) . ' in it.';
                return false;
            }
            $cost > 0 && trade_money($userid, -$cost, 'an envelope for the sergeant');
            $stay = $way === 3 ? (int)ceil((int)$me['jail'] / MCC_ABILITY_TALK['stay']) : 0;
            $db->exec('UPDATE `users` SET `jail` = ? WHERE `userid` = ?', [$stay, $userid]);
            $after = $way === 1 ? fn () => heat_add($userid, MCC_ABILITY_TALK['heat'], 'talked your way out of a cell') : null;
            $did = ['win', $say, [1 => 'You ask how his knee is. By the end of it he is holding the door, and working out where he has seen you before.', 2 => 'He finds it under his tea. He finds the key at about the same time.',
                3 => 'You give them a name, and an address, and a birthday. It checks out. It ought to. You will be gone before he hears of it.'][$way], ['money' => -$cost] + ($stay > 0 ? ['jail' => $stay] : [])];
        } elseif ($key === 'side') {
            $cost = $way === 3 ? chase_price($level, $chase['heat'], MCC_ABILITY_COAT) : 0;
            if ($cost > (int)$me['money']) {
                $why = 'The doorman wants ' . money_formatter($cost) . '.';
                return false;
            }
            $cost > 0 && trade_money($userid, -$cost, 'a doorman and his coat');
            $db->exec("UPDATE `v4_chases` SET `state` = 'scrape', `result` = ?, `touched` = ? WHERE `id` = ?", [json_encode(['money' => -$cost, 'exp' => 0, 'hp' => 0, 'jail' => 0, 'item' => '', 'away' => true, 'side' => $way]), $now, $chase['id']]);
            heat_change($userid, fn (array $r): array => $way === 1 ? ['points' => $r['points'] - MCC_CHASE_COOL['clean']] : ($way === 3 ? ['chase_at' => $now + MCC_ABILITY_QUIET] : []));
            $did = ['win', $say, ability_side_words($way), ['money' => -$cost]];
        } elseif ($key === 'bill') {
            $c = $db->row('SELECT `crimeNAME`, `crimeSUCCESSMUNY`, `crimeBRAVE` FROM `crimes` WHERE `crimeID` = ?', [$row['offer_ref']]);
            if ($c === null) {
                $why = 'Nobody remembers the job.';
                return false;
            }
            $sum = ability_sum((int)$c['crimeSUCCESSMUNY'], MCC_ABILITY_BILL, $level);
            $gains = [];
            if ($way === 1) {
                trade_money($userid, $sum, 'a bill for ' . $c['crimeNAME']);
                $gains['money'] = $sum;
            } elseif ($way === 2) {
                $gains['exp'] = max(1, (int)bonus_apply(intdiv($sum, 8), $userid, 'exp_gain'));             // a crime teaches an eighth of what it pays, as crime_pay() has it
                $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$gains['exp'], $userid]);
            } else {
                $gains['brave'] = min((int)$me['maxbrave'] - (int)$me['brave'], max(1, (int)round(min((int)$c['crimeBRAVE'] * MCC_ABILITY_BILL / 100, (int)$me['maxbrave'] * MCC_ABILITY_NERVE))));
                if ($gains['brave'] < 1) {
                    $why = 'Your brave is full.';
                    return false;
                }
                $db->exec('UPDATE `users` SET `brave` = `brave` + ? WHERE `userid` = ?', [$gains['brave'], $userid]);
            }
            $did = ['win', 'Paid in full', [1 => 'You itemise it. Somebody at the other end reads as far as the total and decides not to argue.', 2 => 'You go back over it with somebody who saw it all from a window. They have notes.', 3 => 'You tell it at the bar as if it had been the plan. By the third telling it was.'][$way], $gains];
        } else {
            [$hours, $percent] = MCC_ABILITY_WAIT[$way];
            if (!trade_money($userid, -$row['offer_ref'], 'left with a buyer')) {
                $why = 'You have spent it.';
                return false;
            }
            $db->exec('UPDATE `v4_abilities` SET `kept` = ?, `kept_more` = ?, `kept_at` = ? WHERE `userid` = ?', [$row['offer_ref'], ability_sum($row['offer_ref'], $percent, $level), $now + $hours * 3600, $userid]);
            $did = ['win', 'He has it under his arm', "He will be back in {$hours} hours, with " . money_formatter($row['offer_ref'] + ability_sum($row['offer_ref'], $percent, $level)) . '. Come for it here, whenever you like after that.', ['money' => -$row['offer_ref']]];
        }
        $db->exec("UPDATE `v4_abilities` SET `offer` = '' WHERE `userid` = ?", [$userid]);
        if (!perk_use($userid, 'ability', 1)) {
            $why = 'You have done that once today. Tomorrow.';
            return false;
        }
        return true;
    });
    if (!$done) {
        return ['why' => $why];
    }
    $after !== null && $after();
    heat_forget($userid);
    return $did;
}

/** How a chase that never began is told, now and on its own page afterwards. */
function ability_side_words(int $way): string
{
    return [1 => 'There is a kitchen, and a cook who does not look up, and a yard, and a street with nobody in it. They are still asking at the front.', 2 => 'Up, across, and down again two houses on. They have the right street, and the wrong night.',
        3 => 'You walk out past them in a coat with brass buttons, and one of them asks you for the time.'][$way] ?? '';
}

/** Fetch what a buyer has had. It waits as long as it has to, whatever the player is known for by then. The amount, or why not. */
function ability_fetch(int $userid, ?int $now = null): int|string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $now): int|string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row = ability_row($userid, true);
        if ($row['kept_at'] === 0) {
            return 'Nobody is holding anything for you.';
        }
        if ($row['kept_at'] > $now) {
            return 'He is not back yet.';
        }
        $db->exec('UPDATE `v4_abilities` SET `kept` = 0, `kept_more` = 0, `kept_at` = 0 WHERE `userid` = ?', [$userid]);
        trade_money($userid, $row['kept'] + $row['kept_more'], 'the better buyer');
        return $row['kept'] + $row['kept_more'];
    });
}

// ---- fights. The kit is written down when a fight starts, and today's use is claimed in the turn it happens: whoever is in two fights at once gets up in one of them.

/** Both kits with what their owners are known for in them. */
function ability_arm(int $attacker, int $defender, array $a, array $d): array
{
    foreach ([[$attacker, &$a, false], [$defender, &$d, true]] as [$id, &$kit, $home]) {
        $is = ability_of($id);
        if ($is !== null && ($is['key'] === 'rise' ? $home || $is['way'] !== 3 : $is['key'] === 'feint' && !$home) && perk_used_today($id, 'ability') === 0) {
            $kit[$is['key']] = $is['way'];
        }
    }
    return [$a, $d];
}

/** The blow that should have finished them: the health they get up with, or 0. Once in a fight and once in a day. A fight without players in it (the sums) has nothing to claim. */
function ability_rise(array &$f, string $side): int
{
    $way = (int)$f['kit'][$side]['rise'];
    unset($f['kit'][$side]['rise']);
    $who = (int)($f[$side === 'a' ? 'attacker' : 'defender'] ?? 0);
    if ($who > 0 && !perk_use($who, 'ability', 1)) {
        return 0;
    }
    if ($side === 'd' && $who > 0) {
        event_add($who, "<a href='viewuser.php?u={$f['attacker']}'>" . e(fight_name((int)$f['attacker'])) . '</a> had you down, and you got up again.');
    }
    $f["{$side}_edge"] = max($f["{$side}_edge"], $way === 2 ? 1 : 0);
    return max(2, (int)ceil($f['kit'][$side]['max'] * (MCC_ABILITY_RISE[$way] ?? 0) / 100));
}

/** Which way the attacker's feint goes this turn, or 0 if they have none left. In the turn's transaction. */
function ability_feint_claim(int $userid, array $f): int
{
    $way = (int)($f['kit']['a']['feint'] ?? 0);
    return $way > 0 && perk_use($userid, 'ability', 1) ? $way : 0;
}

/** A turn with a feint in it: fight_round() for everything else. */
function ability_feint(array $f, string $move, string $slot, int $way): array
{
    unset($f['kit']['a']['feint']);
    $kit = $f['kit']['a'];
    $tell = $f['tell'];
    if ($way === 1 && $tell === 'guard') {
        $f['tell'] = 'strike';                       // they were covering up in the wrong place
    } elseif ($way === 2) {
        $f['kit']['a']['taken'] = array_map(fn (array $m): float => 0.0, MCC_FIGHT_MOVES);
        foreach (array_keys(MCC_FIGHT_MOVES) as $m) {
            $f['kit']['a']['taken'][$m] = fight_taken($kit, $m) / 2;
        }
    } elseif ($way === 3) {
        $f['kit']['a']['step'] = 1000;
    }
    $f['wasted'] = $way === 1;
    $f = fight_round($f, $move, $slot);
    unset($f['wasted']);
    $f['kit']['a'] = array_diff_key($f['kit']['a'], ['taken' => 1, 'step' => 1]) + array_intersect_key($kit, ['taken' => 1, 'step' => 1]);
    $f['a_edge'] = $way === 2 ? 2 : $f['a_edge'];
    foreach ($f['log'] as $i => $b) {
        if ($b['turn'] === $f['turn'] && $b['side'] === 'a') {
            $f['log'][$i]['feint'] = $way;
        }
    }
    return $f;
}

/** For whoever is about to start a fight: what is said of the other side, or ''. */
function ability_warning(int $target, string $name): string
{
    $is = ability_of($target);
    if ($is === null || $is['key'] !== 'rise') {
        return '';
    }
    return ability_css() . "<p class='ab-warn'>" . ui_icon('trophy', 22) . '<span><b>' . $name . ' gets up again.</b> ' . (perk_used_today($target, 'ability') > 0 ? 'Once a day, and today they already have.' : 'Once a day, the blow that should finish them does not. They have not done it yet today.') . '</span></p>';
}

/** The box to tick beside the moves, or ''. */
function ability_feint_box(array $f): string
{
    $way = (int)($f['kit']['a']['feint'] ?? 0);
    return $way === 0 ? '' : ability_css() . "<label class='ab-feint'><input type='checkbox' name='feint' value='1' /><span><b>Feint: " . lcfirst(MCC_ABILITIES['feint']['ways'][$way][0]) . '</b><small>' . MCC_ABILITIES['feint']['ways'][$way][1] . ' Once today, with whichever move you press.</small></span></label>';
}

// ---- what a page shows

/** The button, where there is a use for it now (a crime just done, a cell, a chase), or ''. It asks nothing of the database for a player who is known for nothing. */
function ability_card(int $userid, array $me, ?array $chase = null, string $back = ''): string
{
    $is = ability_of($userid);
    if ($is === null || in_array($is['key'], ['rise', 'feint'], true) || ($is['key'] === 'side') !== ($chase !== null)) {
        return '';
    }
    $row = ability_row($userid);
    if (!ability_offered($is, $row, $me, $chase, time())) {
        return '';
    }
    $a = MCC_ABILITIES[$is['key']];
    $level = (int)$me['level'];
    $more = '';
    if ($is['key'] === 'talk' && $is['way'] === 2) {
        $more = ' That is ' . money_formatter($level * MCC_BAIL_PER_LEVEL * MCC_ABILITY_TALK['bail']) . '.';
    } elseif ($is['key'] === 'side' && $is['way'] === 3) {
        $more = ' He wants ' . money_formatter(chase_price($level, $chase['heat'], MCC_ABILITY_COAT)) . '.';
    } elseif ($is['key'] === 'wait') {
        $more = ' Here that is ' . money_formatter(ability_sum($row['offer_ref'], MCC_ABILITY_WAIT[$is['way']][1], $level)) . ' on top of ' . money_formatter($row['offer_ref']) . '.';
    } elseif ($is['key'] === 'bill' && $is['way'] === 1) {
        global $db;
        $more = ' Here that is ' . money_formatter(ability_sum((int)$db->value('SELECT `crimeSUCCESSMUNY` FROM `crimes` WHERE `crimeID` = ?', [$row['offer_ref']], 0), MCC_ABILITY_BILL, $level)) . '.';
    }
    return ability_css() . "<section class='ab-card l-{$a['line']}'>" . ability_mark($is['key'], 54) . "<div><b>{$a['ways'][$is['way']][0]}</b><p>{$a['ways'][$is['way']][1]}{$more} You can do this once today.</p></div>"
        . str_replace(' data-play', '', play_form('skills.php?do=use', 'ability', '<button>' . ['talk' => 'Talk', 'side' => 'Slip out', 'bill' => 'Send the bill', 'wait' => 'Leave it with him'][$is['key']] . '</button>', ['do' => 'use', 'a' => $is['key'], 'back' => $back])) . '</section>';
}

/** What a player is known for, at the head of the skills page: how it is done, whether today's has gone, and what a buyer has of theirs. */
function ability_now(array $is, array $rows, array $row, string $token, int $now): string
{
    $a = MCC_ABILITIES[$is['key']];
    $mine = ability_ways($rows)[$is['key']];
    $ways = '';
    foreach ($mine as $w) {
        $ways .= "<button name='way' value='{$w}'" . ($w === $is['way'] ? " aria-current='true' disabled" : " class='ghost'") . "><b>{$a['ways'][$w][0]}</b><small>{$a['ways'][$w][1]}</small></button>";
    }
    return "<section class='ab-now l-{$a['line']}' id='known'>" . ability_mark($is['key'], 104) . "<div><p class='ab-is'>You are known for</p><h4>{$a['name']}</h4><p>{$a['does']} <span>{$a['when']}</span></p>"
        . "<p class='ab-day" . ($row['used'] > 0 ? ' gone' : '') . "'>" . ui_icon($row['used'] > 0 ? 'clock' : 'check', 18) . ($row['used'] > 0 ? 'Done for today. It is yours again after midnight.' : 'Not used yet today.') . '</p>'
        . (count($mine) > 1 ? play_form('skills.php?do=turn', 'skills', $ways, ['do' => 'turn'], 'ab-turn', $token) : "<p class='ab-only'><b>{$a['ways'][1][0]}.</b> {$a['ways'][1][1]}</p>") . '</div></section>';
}

/** What a buyer is holding, or ''. It is shown whatever the player is known for by now. */
function ability_kept(array $row, string $token, int $now): string
{
    if ($row['kept_at'] === 0) {
        return '';
    }
    $all = money_formatter($row['kept'] + $row['kept_more']);
    $here = $row['kept_at'] <= $now;
    return "<section class='ab-card l-money'>" . ability_mark('wait', 54) . '<div><b>' . ($here ? 'Your buyer is back' : 'Your buyer has it') . '</b><p>' . ($here ? "He got {$all} for it, as he said he would." : 'He took ' . money_formatter($row['kept']) . " worth, and brings back {$all} in " . time_left($row['kept_at'] - $now) . '.') . '</p></div>'
        . ($here ? play_form('skills.php?do=fetch', 'skills', "<button>Take the {$all}</button>", ['do' => 'fetch'], '', $token) : '') . '</section>';
}

/** The six of them, two at the end of each line, with what each needs. */
function ability_board(array $rows, array $row, int $level, string $token, int $now): string
{
    $is = ability_in($rows);
    $ways = ability_ways($rows);
    $lines = '';
    foreach (MCC_SKILL_LINES as $line => $l) {
        $needs = 0;
        foreach (ability_road($line) as $k => $n) {
            $needs += max(0, $n - ($rows[$k] ?? 0));
        }
        $open = isset($rows[ability_end($line)]);
        $lines .= "<section class='ab-line l-{$line}" . ($open ? ' open' : '') . "'><header>" . ui_icon($open ? 'check' : 'lock', 18) . "<h5>{$l['name']}</h5><span>" . ($open ? 'You are there' : $needs . ($needs === 1 ? ' point' : ' points') . ' from the end') . '</span></header>';
        foreach (array_filter(MCC_ABILITIES, fn (array $a): bool => $a['line'] === $line) as $key => $a) {
            $on = $is !== null && $is['key'] === $key;
            $why = ability_blocked($key, $rows, $row, $now);
            $list = '';
            foreach ($a['ways'] as $w => [$name, $does]) {
                $no = ability_way_blocked($key, $w, $rows, $level);
                $list .= "<li><div><b>{$name}</b><p>{$does}</p></div>" . (in_array($w, $ways[$key], true) ? '<em>' . ui_icon('check', 16) . ($w === 1 ? 'Comes with it' : 'Learned') . '</em>'
                    : ($no === null ? play_form('skills.php?do=way', 'skills', "<button class='ghost'>Learn it for " . MCC_ABILITY_WAY_POINTS . ' points</button>', ['do' => 'way', 'a' => $key, 'way' => $w], '', $token) : '<em>' . MCC_ABILITY_WAY_POINTS . ' points</em>')) . '</li>';
            }
            $lines .= "<details class='ab-one" . ($on ? ' on' : '') . "' id='ab-{$key}'><summary>" . ability_mark($key, 62) . "<span><b>{$a['name']}</b>" . ($on ? '<em>Yours now</em>' : '') . "<small>{$a['does']}</small></span></summary><div><p class='sk-text'>{$a['text']}</p><p>{$a['when']} Once a day.</p><ul>{$list}</ul>"
                . ($why === null ? play_form('skills.php?do=be', 'skills', "<button class='big'>Be known for this</button>", ['do' => 'be', 'a' => $key], '', $token) : "<p class='sk-why'>" . ui_icon($on ? 'check' : 'lock', 18) . $why . '</p>') . '</div></details>';
        }
        $lines .= '</section>';
    }
    return "<section class='ab-end' id='end'><h4>The end of the line</h4><p>Get to the last station of a line and you can be known for one of the two things that wait there. You are known for one thing at a time, out of all six, it is on your profile, and it can change once a week. "
        . 'Each has other ways of doing it, for ' . MCC_ABILITY_WAY_POINTS . " points apiece: different, not better.</p><div class='ab-lines'>{$lines}</div></section>";
}

/** The shortest way to the last skill of a line: [skill => ranks it takes], that one among them. */
function ability_road(string $line): array
{
    $out = [ability_end($line) => 1];
    $look = array_keys($out);
    while ($look) {
        foreach (MCC_SKILLS[array_shift($look)]['needs'] as $need => $n) {
            $out[$need] = max($out[$need] ?? 0, $n);
            $look[] = $need;
        }
    }
    return $out;
}

function ability_css(): string
{
    return "<link href='" . ui_file('css/ability.css') . "' rel='stylesheet' />";
}

/** The enamel badge of an ability: a line's own colour, and one small scene. 64 by 64. */
function ability_mark(string $key, int $size): string
{
    $line = ['shadow' => ['#8F9FE0', '#20253F'], 'muscle' => ['#E07A5F', '#3A1F19'], 'money' => ['#58B98A', '#16302A']][MCC_ABILITIES[$key]['line']];
    $in = [
        // bars, one of them bent aside, and a word going through
        'talk' => "<path d='M20 14v36M44 14v36M52 20v24' stroke='#D9D2BF' stroke-width='3.500'/><path d='M29 14q-6 18 0 36M35 14q6 18 0 36' stroke='#D9D2BF' stroke-width='3.500' fill='none'/><path d='M27 26h10v9h-5l-4 4v-4h-1z' fill='#F2CF6B'/>",
        // a door left open with light in it, and a hat going out of the picture
        'side' => "<path d='M22 13h22v38H22z' fill='#F2CF6B'/><path d='M22 13l13 5v38l-13-5z' fill='#6B4A2B'/><circle cx='31.500' cy='36' r='1.700' fill='#F2CF6B'/><path d='M40 28q5-4 9 0l1 5h-11z' fill='#17120A'/><path d='M36 34q8-3 17 0' stroke='#17120A' stroke-width='3' fill='none'/>",
        // somebody on one knee, under the rope, one arm up
        'rise' => "<path d='M9 24h46M9 32h46' stroke='#D9D2BF' stroke-width='2' opacity='.55'/><path d='M13 51h38' stroke='#D9D2BF' stroke-width='3'/><circle cx='34' cy='21' r='5' fill='#F2CF6B'/><path d='M34 27l-3 12M31 39l9 2 1 9M31 39l-7 5-5 6M33 29l9-4 4-9' fill='none' stroke='#F2CF6B' stroke-width='4.500' stroke-linejoin='round'/>",
        // the fist you see, and the one you do not
        'feint' => "<path d='M12 27h13v10H12z' fill='none' stroke='#D9D2BF' stroke-width='2' stroke-dasharray='3 2.500'/><path d='M25 32h9' stroke='#D9D2BF' stroke-width='2' stroke-dasharray='3 2.500'/><path d='M52 47H38M38 41h-9q-4 0-4 4v3q0 4 4 4h9z' fill='#F2CF6B' stroke='#F2CF6B' stroke-width='3' stroke-linejoin='round'/><path d='M46 14v14M39 21h14' stroke='{$line[0]}' stroke-width='3'/>",
        // a bill on a spike
        'bill' => "<path d='M18 15h26v31l-4-3-5 3-4-3-5 3-4-3-4 3z' fill='#EFE7D2'/><path d='M23 22h16M23 28h16M23 34h9' stroke='#6B6353' stroke-width='2'/><path d='M40 34h5' stroke='#B8413B' stroke-width='3'/><path d='M47 10v42' stroke='#D9D2BF' stroke-width='2.500'/><path d='M40 53h14' stroke='#D9D2BF' stroke-width='4'/>",
        // a parcel, and a clock over it
        'wait' => "<path d='M14 34h28v18H14z' fill='#A9814F'/><path d='M28 34v18M14 42h28' stroke='#5A4430' stroke-width='2.500'/><circle cx='42' cy='23' r='11.500' fill='#EFE7D2' stroke='#17120A' stroke-width='2'/><path d='M42 16v7l5 3' stroke='#17120A' stroke-width='2.500' fill='none'/>",
    ][$key];
    return "<svg class='ab-mark' viewBox='0 0 64 64' width='{$size}' height='{$size}' aria-hidden='true' stroke-linecap='round'><circle cx='32' cy='32' r='30' fill='{$line[1]}' stroke='{$line[0]}' stroke-width='3.500'/>{$in}</svg>";
}
