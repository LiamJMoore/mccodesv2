<?php
declare(strict_types=1);

/**
 * LMCodes: night work. Hired hands who go by a name that is not theirs. In this city nobody dies of it: a job done puts
 * somebody in hospital for a while, as a lost fight does, and that is all it does.
 *
 * A player puts on a working name, with a card and a thing they leave behind, and takes contracts under it: the city's own
 * (three a day, made up from the calendar), or one that another player has put money on. A contract is planning first: where
 * the target is to be found and when, who and what is with them, and which way to go about it. Then comes a short fight by the
 * rules of Fight.php, and every job leaves something behind for whoever wants to know who wears the name (NightworkWall.php).
 *
 * WHO CANNOT BE A TARGET: newcomers, anybody away for more than a few days, staff, anybody already on somebody's list or hit
 * within the week, anybody who may share a household or a device with the client or the killer. A target is always told, at
 * least MCC_NW_NOTICE before anything can happen. What they stand to lose is MCC_NW_STAY minutes in hospital: no money.
 *
 * NOTHING SHOWS ON WHOEVER WEARS THE NAME. A killer who loses is not in the hospital or the jail, where anybody could read the list: they pay a doctor
 * who keeps no books, and rest longer. Their health, heat, record, medals and the news do not move either. All a job leaves is the clues. The pay for a
 * player's contract is a few percent short of the price, by chance, because cash in hand is on a public list and the price is known to whoever put it up.
 *
 * MONEY, in percent of an ordinary day at the level in question (phone_day()). The city's work pays 2, 3 or 4, up to a fifth
 * more for a name with a reputation, and a name works once in MCC_NW_REST. By simulation (tools/dev/nightwork_sim.php) somebody who
 * plans gets 9 jobs in 10 done, 2.8% of a day; somebody who does not, half of them and 1.5%. Unmasking somebody pays 4 at most once in three days.
 * All in, about $180 a day at level 5 (who can only unmask), $3,500 at level 20 and $11,500 at level 50. A player's contract moves
 * money between players and burns 35 of every 115 paid in: a fee of 15 on top, and the broker's 20 out of the price.
 */
const MCC_NW_LEVEL = 10;                   // to wear a name, to hire one, and to be a target
const MCC_NW_NEW_DAYS = 14;                // nobody who signed up more recently can be a target
const MCC_NW_AWAY = 3 * 86400;             // or who has not been seen for this long
const MCC_NW_AGAIN = 7 * 86400;            // the same person again, at the soonest
const MCC_NW_CLIENT_AGAIN = 30 * 86400;    // the same person again for the same client
const MCC_NW_REST = 20 * 3600;             // between two jobs for one name
const MCC_NW_NOTICE = 8 * 3600;            // from the first warning to the first moment anything can happen to a player
const MCC_NW_OPEN = 12 * 3600;             // a player's contract nobody takes goes to a name that a resident wears
const MCC_NW_UNTIL = 3 * 86400;            // a contract is over after this, done or not
const MCC_NW_PAY = [2, 3, 4];              // percent of a day, for the three on the board
const MCC_NW_RANK_PAY = 5;                 // percent more for each rank
const MCC_NW_PRICES = ['plain' => ['A quiet word', 4], 'firm' => ['A proper job', 7], 'loud' => ['Whoever it takes', 10]];      // percent of the target's day
const MCC_NW_FEE = 15;                     // percent on top of the price, burned
const MCC_NW_BROKER = 20;                  // percent out of the price, burned
const MCC_NW_BUYBACK = 130;                // percent of the price that it costs the target to have it called off, burned
const MCC_NW_STAY = 45;                    // minutes in hospital for the target
const MCC_NW_REST_LOST = 36 * 3600;        // before a killer who lost can work again, and what they pay a doctor who keeps no books, in percent of a day
const MCC_NW_DOCTOR = 1;
const MCC_NW_START = .95;                  // share of their health a target has when you know nothing; 15 points less for the place, for the hour, and 8 for a way that suits
const MCC_NW_ROUNDS = 6;                   // and then somebody has called a constable
const MCC_NW_WATCHES = 6;                  // for one contract
const MCC_NW_WATCH_ENERGY = 8;             // percent of the energy bar for each
const MCC_NW_STRIKE_ENERGY = 25;           // and for the job itself
const MCC_NW_NEW_NAME = 3 * 86400;         // after being unmasked, before the next name
const MCC_NW_RIVALS = 4;                   // names worn by residents, at any time
const MCC_NW_RANKS = [[0, 'Nobody yet'], [15, 'Heard of'], [50, 'Asked for'], [120, 'Paid in advance'], [240, 'Not said aloud']];
const MCC_NW_SPOTS = ['docks' => 'the docks', 'market' => 'the market', 'downtown' => 'downtown', 'strip' => 'the Strip', 'back' => 'the back streets', 'yard' => 'the freight yard'];
const MCC_NW_SHUT_IN = 'Not from where you are.';
const MCC_NW_HOURS = ['morning', 'afternoon', 'evening', 'small hours'];
/** Ways of going about it: name, line, what it is good against and bad against, what gets noticed most, in clue kinds. */
const MCC_NW_WAYS = [
    'close' => ['Up close', 'A doorway, a wet collar, two steps.', '', 'guard', ['face', 'tint']],
    'roof' => ['From above', 'A fire escape, and patience.', 'dog', 'car', ['hat', 'letter']],
    'friend' => ['As somebody they expect', 'The man about the gas. A niece from out of town.', 'guard', 'dog', ['letter', 'half', 'gang']],
    'road' => ['By road', 'Your own car, lights off, at the kerb as they step out.', 'car', 'walks', ['band', 'hat']],
];
const MCC_NW_FACTS = ['guard' => ['A man with a neck goes everywhere with them.', 'Nobody walks with them.'], 'dog' => ['A dog, and it does not like strangers.', 'No dog.'], 'car' => ['They go by car, door to door.', 'They walk.']];
/** The people the city wants put out of circulation: who, what they do, and what somebody has against them. */
const MCC_NW_FIGURES = [
    ['Corwin Speck', 'weighs coal', 'His scales have been wrong for nine years, always the same way.'], ['Lottie Brand', 'lends money', 'She breaks fingers on Fridays. The client plays the piano.'],
    ['Alderman Tew', 'sits on committees', 'He sold one bridge to three companies.'], ['Moss Kettering', 'runs a laundry', 'What goes in as linen comes out as evidence.'],
    ['Ina Farrow', 'keeps a rooming house', 'Two lodgers left without their trunks. Nobody has seen the lodgers.'], ['Dr. Pell', 'signs certificates', 'Everybody he examines turns out to have fallen down the stairs.'],
    ['Bram Oster', 'drives for a firm', 'He told the firm\'s business to a barmaid. The barmaid was a policeman.'], ['Hettie Cole', 'deals cards', 'Five aces. The client counted afterwards.'],
    ['Silas Wren', 'buys paintings', 'He paid for a real one with money that was not.'], ['Gideon Marsh', 'guards a warehouse', 'He was asleep. He says. The warehouse is empty.'],
    ['Maud Tilling', 'writes a column', 'She printed the client\'s real age.'], ['Joss Verrall', 'collects for the widows', 'The widows would like to know where it went.'],
    ['Captain Rudge', 'has no ship', 'He sold passage on it to forty people.'], ['Enoch Strand', 'repairs clocks', 'One of them was not a clock.'],
    ['Vera Lisle', 'answers telephones', 'She listens. Then she telephones.'], ['Tobias Crane', 'plays the horses', 'He plays them in the stable, the night before.'],
    ['Nettie Shaw', 'cooks', 'Four guests, one soup. They pulled through and they are cross.'], ['Lucius Bell', 'sings', 'To the wrong people, and in the wrong key.'],
];
const MCC_NW_FIRST = ['Doctor', 'Miss', 'Mister', 'Old', 'Saint', 'Captain', 'Sister', 'Uncle', 'Little', 'Quiet', 'Blind', 'Lady'];
const MCC_NW_LAST = ['Lattice', 'Tallow', 'November', 'Pewter', 'Hush', 'Ember', 'Sexton', 'Larkspur', 'Ash', 'Linnet', 'Quill', 'Winter', 'Marrow', 'Sable', 'Thimble', 'Halfpenny', 'Tuesday', 'Candle', 'Fathom', 'Gallows', 'Ink', 'Moth', 'Rook', 'Solace', 'Tenpenny', 'Umber', 'Wick', 'Yarrow'];

// ---------------------------------------------------------------- names

function nw_rank(int $rep): int
{
    return count(array_filter(MCC_NW_RANKS, fn (array $r): bool => $rep >= $r[0])) - 1;
}

/** This player's row, with their living name in 'name' (or null). One query. */
function nw_me(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->exec('INSERT IGNORE INTO `v4_nw_players` (`userid`) VALUES (?)', [$userid]);
    }
    $r = $db->row('SELECT * FROM `v4_nw_players` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? [];
    $r = array_map('intval', $r) + ['userid' => $userid, 'name_id' => 0, 'name_at' => 0, 'work_at' => 0, 'say_at' => 0, 'paid_at' => 0, 'hit_at' => 0];
    $r['name'] = $r['name_id'] > 0 ? nw_name($r['name_id']) : null;
    return $r;
}

function nw_name(int $id, bool $lock = false): ?array
{
    global $db;
    $n = $db->row('SELECT * FROM `v4_nw_names` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    if ($n === null) {
        return null;
    }
    foreach (['id', 'userid', 'resident', 'card', 'mark', 'rep', 'jobs', 'made', 'out_at', 'out_by', 'next_at'] as $k) {
        $n[$k] = (int)$n[$k];
    }
    $n['lineup'] = json_decode($n['lineup'], true) ?: [];
    return $n;
}

/** Three names to choose from, none of them taken. $deal is how many times they have asked for others. */
function nw_deal(int $userid, int $deal): array
{
    global $db;
    $r = motors_random('nw|name|' . $userid . '|' . $deal . '|' . date('Y-m-d'));
    $all = [];
    while (count($all) < 9) {
        $all[MCC_NW_FIRST[$r(0, count(MCC_NW_FIRST) - 1)] . ' ' . MCC_NW_LAST[$r(0, count(MCC_NW_LAST) - 1)]] = true;
    }
    $all = array_keys($all);
    $gone = array_column($db->all('SELECT `name` FROM `v4_nw_names` WHERE `name` IN (?, ?, ?, ?, ?, ?, ?, ?, ?)', $all), 'name');
    return array_slice(array_values(array_diff($all, $gone)), 0, 3);
}

/** Put a name on. Null, or why not. */
function nw_put_on(int $userid, string $name, int $card, int $mark, int $deal): ?string
{
    global $db, $ir;
    if ((int)$ir['level'] < MCC_NW_LEVEL) {
        return 'Come back at level ' . MCC_NW_LEVEL . '.';
    }
    if (!in_array($name, nw_deal($userid, $deal), true) || !isset(MCC_NW_CARDS[$card], MCC_NW_MARKS[$mark])) {
        return 'Somebody else goes by that already. Pick again.';
    }
    if (nw_staff($userid)) {
        return 'Not with your other job. Whoever looks after the city cannot also hide in it.';
    }
    $lineup = nw_lineup($userid);
    if (count($lineup) < MCC_NW_WALL_MIN) {
        return 'There are too few people in this city to hide among. Come back when more have moved in.';
    }
    return $db->transaction(function () use ($db, $userid, $name, $card, $mark, $lineup): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $me = nw_me($userid, true);
        if ($me['name'] !== null) {
            return 'One name at a time.';
        }
        if ($me['name_at'] > time()) {
            return 'Too many people know your face this week.';
        }
        if ($db->value('SELECT 1 FROM `v4_nw_names` WHERE `name` = ?', [$name]) !== null) {
            return 'Somebody else goes by that already. Pick again.';
        }
        $id = $db->insert('v4_nw_names', ['userid' => $userid, 'name' => $name, 'card' => $card, 'mark' => $mark, 'made' => time(), 'lineup' => json_encode($lineup)]);
        $db->exec('UPDATE `v4_nw_players` SET `name_id` = ? WHERE `userid` = ?', [$id, $userid]);
        return null;
    });
}

// ---------------------------------------------------------------- contracts

function nw_job(?array $j): ?array
{
    if ($j === null) {
        return null;
    }
    foreach (['id', 'name_id', 'killer', 'client', 'target', 'figure', 'city', 'price', 'held', 'made', 'ready_at', 'until', 'ended'] as $k) {
        $j[$k] = (int)$j[$k];
    }
    $j['truth'] = json_decode($j['truth'], true) ?: [];
    $j['study'] = (json_decode($j['study'], true) ?: []) + ['w' => [], 'facts' => false, 'seen' => 0, 'safe' => [], 'way' => '', 'sent' => 0];
    $j['bout'] = $j['bout'] === null ? null : json_decode($j['bout'], true);
    return $j;
}

/** What this player is working on, or null. */
function nw_working(int $userid, bool $lock = false): ?array
{
    global $db;
    $j = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `killer` = ? AND `state` IN ('work', 'bout', 'choose') ORDER BY `id` LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$userid]));
    if ($j !== null && $j['target'] > 0) {
        $j['city'] = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$j['target']], $j['city']);         // people move about
    }
    return $j;
}

function nw_save(int $id, array $set): void
{
    global $db;
    foreach (['truth', 'study', 'bout'] as $k) {
        if (isset($set[$k])) {
            $set[$k] = json_encode($set[$k]);
        }
    }
    $db->run('UPDATE `v4_nw_jobs` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ?', [...array_values($set), $id]);
}

function nw_price(int $level, float $percent, int $rank = 0): int
{
    return max(50, (int)round(phone_day($level) * $percent / 100 * (100 + $rank * MCC_NW_RANK_PAY) / 100 / 10) * 10);
}

/** Today's three from the city: [slot => [figure, percent, grade]]. The same all day for one player. */
function nw_board(int $userid, ?string $day = null): array
{
    $r = motors_random('nw|board|' . $userid . '|' . ($day ?? date('Y-m-d')));
    $out = [];
    $used = [];
    foreach (MCC_NW_PAY as $slot => $percent) {
        do {
            $f = $r(0, count(MCC_NW_FIGURES) - 1);
        } while (in_array($f, $used, true));
        $used[] = $f;
        $out[$slot] = ['figure' => $f, 'percent' => $percent, 'grade' => $slot];
    }
    return $out;
}

/** Where somebody made up is to be found, and what is with them. */
function nw_truth_city(int $grade): array
{
    return ['spot' => random_int(0, 5), 'hour' => random_int(0, 3), 'guard' => (int)(random_int(1, 100) <= [15, 40, 65][$grade]), 'dog' => (int)(random_int(1, 100) <= 40), 'car' => (int)(random_int(1, 100) <= 50), 'grade' => $grade];
}

/** Where a player is to be found: the part of town and the part of the day their business has mostly been in, over two weeks, told roughly. */
function nw_truth_player(int $target): array
{
    global $db;
    $where = ['docks' => ['job.php', 'port.php', 'smugglers.php', 'warehouse.php', 'monorail.php', 'cargo.php'], 'market' => ['itemmarket.php', 'shops.php', 'itembuy.php', 'cmarket.php', 'auction.php', 'inventory.php', 'itemsell.php'], 'downtown' => ['bank.php', 'cyberbank.php', 'invest.php', 'estate.php', 'education.php', 'home.php'],
        'strip' => ['slotsmachine.php', 'roulette.php', 'lucky.php', 'lottery.php', 'backroom.php', 'club.php', 'tables.php', 'track.php'], 'back' => ['criminal.php', 'attack.php', 'corner.php', 'rackets.php', 'still.php', 'score.php', 'heist.php', 'gym.php'], 'yard' => ['motors.php', 'hunter.php', 'hospital.php', 'jail.php', 'bounties.php']];
    $spot = array_fill(0, 6, 0);
    $hour = array_fill(0, 4, 0);
    foreach ($db->all('SELECT `page`, FLOOR(HOUR(FROM_UNIXTIME(`at`)) / 6) AS `h`, COUNT(*) AS `n` FROM `v3_ledger` WHERE `userid` = ? AND `at` > ? GROUP BY `page`, `h`', [$target, time() - 14 * 86400]) as $r) {
        foreach (array_values($where) as $i => $pages) {
            $spot[$i] += in_array($r['page'], $pages, true) ? (int)$r['n'] : 0;
        }
        $hour[[3, 0, 1, 2][min(3, max(0, (int)$r['h']))]] += (int)$r['n'];
    }
    $r = motors_random("nw|habits|{$target}|" . date('Y-W'));                 // for somebody who has left no trace: a guess that holds for the week
    return ['spot' => max($spot) > 0 ? (int)array_search(max($spot), $spot, true) : $r(0, 5), 'hour' => max($hour) > 0 ? (int)array_search(max($hour), $hour, true) : $r(0, 3), 'guard' => 0, 'dog' => (int)($r(1, 100) <= 40),
        'car' => (int)((int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ?', [$target]) > 0), 'grade' => 1];
}

/** May these two have anything to do with each other through this? A shared address, mailbox, household or device says no. */
function nw_strangers(int $a, int $b): bool
{
    global $db;
    if ($a === $b || kin_same_hand($a, $b)) {
        return false;
    }
    if ($db->value('SELECT 1 FROM `v4_marks` AS `x` INNER JOIN `v4_marks` AS `y` ON `y`.`mark` = `x`.`mark` WHERE `x`.`userid` = ? AND `y`.`userid` = ? LIMIT 1', [$a, $b]) !== null) {
        return false;
    }
    return $db->value('SELECT 1 FROM `v4_household_members` AS `x` INNER JOIN `v4_household_members` AS `y` ON `y`.`house` = `x`.`house` WHERE `x`.`userid` = ? AND `y`.`userid` = ? LIMIT 1', [$a, $b]) === null;
}

/** Why this person cannot be a target now, in words that say nothing private, or null. $u is their row of `users`. */
function nw_staff(int $userid): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0 LIMIT 1', [$userid]) !== null;
}

function nw_out_of_reach(array $u, int $now): ?string
{
    global $db;
    $id = (int)$u['userid'];
    $resident = (int)$u['user_level'] === 0;
    if (rock_safe($id)) {
        return rock_no();
    }
    if ($resident && $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$id]) === null) {
        return 'Nobody will take that one on.';
    }
    if ((int)$u['level'] < MCC_NW_LEVEL || (!$resident && ((int)$u['signedup'] > $now - MCC_NW_NEW_DAYS * 86400))) {
        return 'They are new in town. Nobody will take that.';
    }
    if (!$resident && ((int)$u['laston'] < $now - MCC_NW_AWAY || nw_staff($id))) {
        return 'Nobody will take that one on.';
    }
    if ($db->value("SELECT 1 FROM `v4_nw_jobs` WHERE `target` = ? AND (`state` IN ('open', 'work', 'bout') OR (`state` IN ('done', 'lost', 'off') AND `ended` > ?)) LIMIT 1", [$id, $now - MCC_NW_AGAIN]) !== null) {
        return 'Somebody has been to see them lately. Leave it a week.';
    }
    return null;
}

/** Put a price on somebody. Null, or why not. */
function nw_hire(int $client, int $target, string $tier): ?string
{
    global $db;
    if (!isset(MCC_NW_PRICES[$tier])) {
        return 'Say how much.';
    }
    if (!nw_strangers($client, $target)) {
        return 'Not that one. Not from you.';
    }
    $why = $db->transaction(function () use ($db, $client, $target, $tier): ?string {
        $now = time();
        $two = array_column($db->all('SELECT `userid`, `username`, `level`, `signedup`, `laston`, `user_level`, `location`, `gang`, `money` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$client, $target]), null, 'userid');
        if (!isset($two[$client], $two[$target])) {
            return 'There is nobody by that name.';
        }
        [$me, $them] = [$two[$client], $two[$target]];
        if ((int)$me['level'] < MCC_NW_LEVEL) {
            return 'Come back at level ' . MCC_NW_LEVEL . '.';
        }
        if ((int)$me['gang'] > 0 && (int)$me['gang'] === (int)$them['gang']) {
            return 'They are in your gang. Talk to them.';
        }
        if (dirt_truce($client, $target) > 0 || peace_until($client, $target) > 0) {
            return 'You have given your word to leave each other alone.';
        }
        if (($why = nw_out_of_reach($them, $now)) !== null) {
            return $why;
        }
        if ($db->value("SELECT 1 FROM `v4_nw_jobs` WHERE `client` = ? AND `state` IN ('open', 'work', 'bout') LIMIT 1", [$client]) !== null) {
            return 'You have one out already. One at a time.';
        }
        if ($db->value('SELECT 1 FROM `v4_nw_jobs` WHERE `client` = ? AND `target` = ? AND `made` > ? LIMIT 1', [$client, $target, $now - MCC_NW_CLIENT_AGAIN]) !== null) {
            return 'You have done that this month. People are starting to see a pattern.';
        }
        $price = nw_price((int)$them['level'], MCC_NW_PRICES[$tier][1]);
        $all = $price + (int)ceil($price * MCC_NW_FEE / 100);
        if (!wallet_take($client, 'money', $all)) {
            return 'It costs ' . money_formatter($all) . ' with the fee. You do not have that on you.';
        }
        $db->insert('v4_nw_jobs', ['client' => $client, 'target' => $target, 'city' => (int)$them['location'], 'price' => $price - intdiv($price * MCC_NW_BROKER, 100), 'held' => $price, 'state' => 'open', 'study' => '{}', 'made' => $now, 'until' => $now + MCC_NW_UNTIL]);
        return null;
    });
    return $why;
}

/** Take a contract: $slot of today's board, or $id of one that a player has put up. Null, or why not. */
function nw_take(int $userid, int $slot, int $id): ?string
{
    global $db;
    $job = $id > 0 ? nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `id` = ? AND `state` = 'open'", [$id])) : null;
    if ($id > 0 && ($job === null || rock_safe($job['target']) || !nw_strangers($userid, $job['client']) || !nw_strangers($userid, $job['target']) || dirt_truce($userid, $job['target']) > 0 || peace_until($userid, $job['target']) > 0)) {
        return 'That one is not for you.';
    }
    $truth = $job !== null ? nw_truth_player($job['target']) : null;
    $target = (int)($job['target'] ?? 0);
    $why = $db->transaction(function () use ($db, $userid, $slot, $id, $truth, $target): ?string {
        $now = time();
        $rows = array_column($db->all('SELECT * FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$userid, $target]), null, 'userid');
        $u = $rows[$userid];
        if ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0) {
            return MCC_NW_SHUT_IN;
        }
        $me = nw_me($userid, true);
        if ($me['name'] === null) {
            return 'They do not deal with people who have no name.';
        }
        if ($me['work_at'] > $now) {
            return 'Lie low a little longer.';
        }
        if (nw_working($userid, true) !== null) {
            return 'One at a time. Finish what you have.';
        }
        $rank = nw_rank($me['name']['rep']);
        if ($id > 0) {
            $them = $rows[$target] ?? null;
            if ($them === null || ((int)$u['gang'] > 0 && (int)$u['gang'] === (int)$them['gang'])) {
                return 'That one is not for you.';
            }
            if ($db->exec("UPDATE `v4_nw_jobs` SET `state` = 'work', `killer` = ?, `name_id` = ?, `truth` = ?, `ready_at` = ?, `until` = ? WHERE `id` = ? AND `state` = 'open'",
                    [$userid, $me['name_id'], json_encode($truth), $now + MCC_NW_NOTICE, $now + MCC_NW_UNTIL, $id]) !== 1) {
                return 'Somebody was quicker.';
            }
            return null;
        }
        $b = nw_board($userid)[$slot] ?? null;
        if ($b === null) {
            return 'There is no such contract.';
        }
        $price = nw_price((int)$u['level'], $b['percent'], $rank);
        if ($db->exec("INSERT IGNORE INTO `v4_nw_jobs` (`name_id`, `killer`, `figure`, `city`, `day`, `slot`, `price`, `state`, `truth`, `study`, `made`, `ready_at`, `until`) VALUES (?, ?, ?, ?, ?, ?, ?, 'work', ?, '{}', ?, ?, ?)",
                [$me['name_id'], $userid, $b['figure'], (int)$u['location'], date('Y-m-d'), $slot, $price, json_encode(nw_truth_city($b['grade'])), $now, $now, $now + MCC_NW_UNTIL]) !== 1) {
            return 'You have had that one.';
        }
        return null;
    });
    if ($why === null && $target > 0) {
        nw_warn($target);
    }
    return $why;
}

/** The first sign, which every player who is a target gets, whatever happens. */
function nw_warn(int $target): void
{
    global $db;
    if ((int)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [$target], 0) > 0) {
        event_add($target, "Somebody has been asking what time you get home. They did not leave a name. <a href='nightwork.php?v=me'>Look over your shoulder</a>");
    }
}

/** Spend an evening watching a corner. Null, or why not. */
function nw_watch(int $userid, int $job, int $spot, int $hour): ?string
{
    global $db;
    $tell = 0;
    $why = $db->transaction(function () use ($db, $userid, $job, $spot, $hour, &$tell): ?string {
        $tell = 0;
        $u = $db->row('SELECT `location`, `maxenergy`, `hospital`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = nw_working($userid, true);
        if ($j === null || $j['id'] !== $job || $j['state'] !== 'work' || !isset(array_keys(MCC_NW_SPOTS)[$spot], MCC_NW_HOURS[$hour])) {
            return 'There is nothing to watch.';
        }
        if ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0) {
            return MCC_NW_SHUT_IN;
        }
        if ((int)$u['location'] !== $j['city']) {
            return 'They are in ' . e(city_name($j['city'])) . '. You are not.';
        }
        foreach ($j['study']['w'] as $w) {
            if ($w[0] === $spot && $w[1] === $hour && $w[3] === ($j['truth']['turn'] ?? 0)) {
                return 'You have stood there already.';
            }
        }
        if (count($j['study']['w']) >= MCC_NW_WATCHES) {
            return 'Any more and they will know your coat.';
        }
        if (!bar_spend($userid, 'energy', max(1, (int)ceil((int)$u['maxenergy'] * MCC_NW_WATCH_ENERGY / 100)))) {
            return 'You are too tired to stand in the rain.';
        }
        $j['study']['w'][] = [$spot, $hour, ($spot === $j['truth']['spot'] ? 1 : 0) + ($hour === $j['truth']['hour'] ? 2 : 0), $j['truth']['turn'] ?? 0];
        $j['study']['seen'] += count($j['study']['w']) > 3 ? 1 : 0;
        if ($j['study']['seen'] >= 1 && $j['target'] > 0 && $j['study']['sent'] === 0) {
            $j['study']['sent'] = 1;
            $tell = $j['target'];
        }
        nw_save($j['id'], ['study' => $j['study']]);
        return null;
    });
    if ($why === null && $tell > 0 && (int)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [$tell], 0) > 0) {
        event_add($tell, "The same collar, turned up, under the same lamp, two nights running. <a href='nightwork.php?v=me'>Look over your shoulder</a>");
    }
    return $why;
}

/** Buy a few drinks and hear what goes about with them. */
function nw_ask(int $userid, int $job): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $job): ?string {
        $u = $db->row('SELECT `level`, `hospital`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = nw_working($userid, true);
        if ($j === null || $j['id'] !== $job || $j['state'] !== 'work' || $j['study']['facts']) {
            return 'There is nothing more to hear.';
        }
        if ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0) {
            return MCC_NW_SHUT_IN;
        }
        if (!wallet_take($userid, 'money', nw_price((int)$u['level'], .3))) {
            return 'Nobody talks for nothing.';
        }
        $j['study']['facts'] = true;
        nw_save($j['id'], ['study' => $j['study']]);
        return null;
    });
}

/** How well this way suits what is with them: -1, 0 or 1. */
function nw_suits(string $way, array $truth): int
{
    [, , $good, $bad] = MCC_NW_WAYS[$way];
    $is = fn (string $k): bool => $k === 'walks' ? !$truth['car'] : ($k !== '' && !empty($truth[$k]));
    return $is($bad) ? -1 : ($is($good) || ($way === 'close' && !$truth['guard'] && !$truth['dog']) ? 1 : 0);
}

/** What the killer has right about where and when: 0, 1 or 2, from the best of their watches since the target last changed habits. */
function nw_known(array $j): int
{
    $best = 0;
    $place = $hour = false;
    foreach ($j['study']['w'] as $w) {
        if ($w[3] === ($j['truth']['turn'] ?? 0)) {
            $place = $place || ($w[2] & 1) > 0;
            $hour = $hour || ($w[2] & 2) > 0;
        }
    }
    return $best + ($place ? 1 : 0) + ($hour ? 1 : 0);
}

/** The bout as it begins. Pure: $a and $d are kits. A made-up target is measured against the killer, so that every level has the same evening. */
function nw_bout(array $a, ?array $d, array $truth, int $known, int $suits, bool $trap): array
{
    if ($d === null) {
        $f = [0.80, 0.92, 1.04][$truth['grade']];
        $d = ['level' => $a['level'], 'strength' => max(5, $a['strength'] * $f), 'agility' => max(5, $a['agility'] * $f), 'guard' => max(5, $a['guard'] * $f), 'max' => $a['max'], 'weapons' => ['primary' => [0, max(MCC_FIGHT_FISTS, (int)round(reset($a['weapons'])[1] * .9))]], 'armour_id' => 0, 'armour' => (int)round($a['armour'] * .8), 'damage_bonus' => 0, 'guard_bonus' => 0];
    }
    if (!empty($truth['guard'])) {
        $d['guard'] *= 1.15;
        $d['guard_bonus'] = ($d['guard_bonus'] ?? 0) + 10;
    }
    $start = $trap ? 1.0 : max(.3, min(1, MCC_NW_START - .15 * $known - .08 * $suits));      // caught off guard is most of it
    $f = ['state' => 'on', 'turn' => 0, 'a_hp' => $a['max'], 'a_max' => $a['max'], 'a_edge' => $trap ? 0 : $known, 'd_hp' => max(2, (int)round($d['max'] * $start)), 'd_max' => $d['max'], 'd_edge' => $trap ? 2 : 0,
        'tell' => '', 'slot' => (string)array_key_first($a['weapons']), 'pace' => fight_pace($a, $d), 'kit' => ['a' => $a, 'd' => $d], 'log' => []];
    $f['tell'] = fight_policy($f);
    return $f;
}

/** Go and do it. Null, or why not. */
function nw_strike(int $userid, int $job, string $way): ?string
{
    global $db;
    if (!isset(MCC_NW_WAYS[$way])) {
        return 'Pick a way to go about it.';
    }
    $see = nw_working($userid);
    if ($see === null || $see['id'] !== $job) {
        return 'There is nothing to do.';
    }
    if (rock_safe($see['target'])) {
        return rock_no($userid);
    }
    if ($see['target'] > 0 && travel_of($see['target']) !== null) {
        return 'They are out of town. Wait.';
    }
    return $db->transaction(function () use ($db, $userid, $job, $way, $see): ?string {
        $now = time();
        $two = fight_fighters(array_filter([$userid, $see['target']]), true);
        $j = nw_working($userid, true);
        $me = $two[$userid];
        if ($j === null || $j['id'] !== $job || $j['state'] !== 'work') {
            return 'There is nothing to do.';
        }
        if ($me['hospital'] > 0 || $me['jail'] > 0) {
            return MCC_NW_SHUT_IN;
        }
        if ((int)$me['location'] !== $j['city']) {
            return 'They are in ' . e(city_name($j['city'])) . '. You are not.';
        }
        if ($j['ready_at'] > $now) {
            return 'Too soon. They are still looking over their shoulder.';
        }
        if ($j['target'] > 0) {
            $them = $two[$j['target']] ?? null;
            if ($them === null || $them['hospital'] > 0 || $them['jail'] > 0 || (int)$them['location'] !== $j['city']) {
                return 'They are not where anybody can get at them. Wait.';
            }
            if ((int)$them['user_level'] > 0 && (int)$db->value('SELECT `laston` FROM `users` WHERE `userid` = ?', [$j['target']], 0) < $now - MCC_NW_AWAY) {
                return 'Nobody has seen them for days. Wait.';
            }
        }
        if ($way === 'road' && (int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ? AND `cond` >= ?', [$userid, MCC_MOTORS_MIN_COND]) === 0) {
            return 'You have no car that would start.';
        }
        if (!bar_spend($userid, 'energy', max(1, (int)ceil((int)$me['maxenergy'] * MCC_NW_STRIKE_ENERGY / 100)))) {
            return 'You need a quarter of your energy for that.';
        }
        $safe = $j['study']['safe'];
        $j['truth']['guard'] = (int)($j['truth']['guard'] || !empty($safe['guard']) || ($j['target'] > 0 && minder_beside($j['target'], $now) !== null));        // one of their own counts as one they paid for the night
        $trap = ($safe['trap'] ?? '') === $way;
        $bout = nw_bout($me['kit'], $j['target'] > 0 ? $two[$j['target']]['kit'] : null, $j['truth'], nw_known($j), nw_suits($way, $j['truth']), $trap);
        $j['study']['way'] = $way;
        $j['study']['sprung'] = $trap;
        nw_save($j['id'], ['state' => 'bout', 'study' => $j['study'], 'truth' => $j['truth'], 'bout' => $bout]);
        return null;
    });
}

/** One turn. $turn is the number of turns the player had seen, so that one sent twice is played once. Returns the job, or why not. */
function nw_turn(int $userid, int $job, int $turn, string $move, string $slot): array|string
{
    global $db;
    $news = null;
    $r = $db->transaction(function () use ($db, $userid, $job, $turn, $move, $slot, &$news): array|string {
        $news = null;
        $see = $db->row('SELECT `target` FROM `v4_nw_jobs` WHERE `id` = ? AND `killer` = ?', [$job, $userid]);
        $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$userid, (int)($see['target'] ?? 0)]);
        $j = nw_working($userid, true);
        if ($j === null || $j['id'] !== $job || $j['state'] !== 'bout') {
            return 'It is over.';
        }
        $f = $j['bout'];
        if ($f['turn'] !== $turn) {
            return $j;
        }
        if (!isset(MCC_FIGHT_MOVES[$move], $f['kit']['a']['weapons'][$slot])) {
            return 'Pick a move.';
        }
        $f['slot'] = $slot;
        $f = fight_round($f, $move, $slot);
        $j['bout'] = $f;
        if ($f['state'] === 'on' && $f['turn'] >= MCC_NW_ROUNDS) {
            $j['bout']['state'] = 'late';
        }
        if ($j['bout']['state'] === 'won' && $j['target'] === 0) {
            nw_save($j['id'], ['state' => $j['state'] = 'choose', 'bout' => $j['bout']]);
        } elseif ($j['bout']['state'] !== 'on') {
            $j = nw_close($j, $j['bout']['state'] === 'won' ? 'done' : 'lost');
            $news = $j;
        } else {
            nw_save($j['id'], ['bout' => $j['bout']]);
        }
        return $j;
    });
    if ($news !== null) {
        nw_tell($news);
    }
    return $r;
}

/** Finish it, or let them go. For the city's own work: a player who is a target has no such luck. */
function nw_choose(int $userid, int $job, bool $spare): array|string
{
    global $db;
    $news = null;
    $r = $db->transaction(function () use ($db, $userid, $job, $spare, &$news): array|string {
        $news = null;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = nw_working($userid, true);
        if ($j === null || $j['id'] !== $job || $j['state'] !== 'choose') {
            return 'It is over.';
        }
        return $news = nw_close($j, $spare ? 'spared' : 'done');
    });
    if ($news !== null) {
        nw_tell($news);
    }
    return $r;
}

/** Everything that follows from the end of a job, with the money. Inside a transaction that holds the people and the job. */
function nw_close(array $j, string $state): array
{
    global $db;
    $now = time();
    $name = nw_name($j['name_id'], true);
    $f = $j['bout'] ?? ['turn' => 0];
    $rep = ['done' => $j['target'] > 0 ? 14 : 6 + 2 * ($j['truth']['grade'] ?? 0), 'spared' => 4, 'lost' => -4][$state];
    $db->exec('UPDATE `v4_nw_names` SET `rep` = GREATEST(0, `rep` + ?), `jobs` = `jobs` + ? WHERE `id` = ?', [$rep, $state === 'lost' ? 0 : 1, $j['name_id']]);
    $paid = $state === 'done' ? $j['price'] - ($j['target'] > 0 ? random_int(0, intdiv($j['price'], 20)) : 0) : ($state === 'spared' ? intdiv($j['price'] * 6, 10) : 0);
    if ($j['killer'] > 0) {
        $db->exec('INSERT INTO `v4_nw_players` (`userid`, `work_at`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `work_at` = VALUES(`work_at`)', [$j['killer'], $now + ($state === 'lost' ? MCC_NW_REST_LOST : MCC_NW_REST)]);
        $paid > 0 && wallet_give($j['killer'], 'money', $paid);
        if (($f['state'] ?? '') === 'lost') {
            $u = $db->row('SELECT `level`, `money` FROM `users` WHERE `userid` = ?', [$j['killer']]);
            $j['study']['bill'] = $u === null ? 0 : max(0, min((int)$u['money'], nw_price((int)$u['level'], MCC_NW_DOCTOR)));
            $j['study']['bill'] > 0 && wallet_take($j['killer'], 'money', $j['study']['bill']);
        }
    }
    if ($state === 'lost' && $j['held'] > 0 && $j['client'] > 0) {
        wallet_give($j['client'], 'money', $j['held']);
    }
    if ($state === 'done' && $j['target'] > 0 && !rock_safe($j['target'])) {
        $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hp` = GREATEST(1, `maxhp` DIV 4), `hospreason` = ? WHERE `userid` = ?', [MCC_NW_STAY, 'Found at the kerb, holding ' . MCC_NW_MARKS[$name['mark']][0], $j['target']]);
        $db->exec('INSERT INTO `v4_nw_players` (`userid`, `hit_at`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `hit_at` = VALUES(`hit_at`)', [$j['target'], $now]);
    }
    // what is left behind: one thing, and more for a mess
    $n = 1 + ($f['turn'] >= 5 ? 1 : 0) + ($j['study']['seen'] >= 2 ? 1 : 0) + (!empty($j['study']['sprung']) ? 2 : 0) + ($state === 'lost' ? 1 : 0) - ($state !== 'lost' && $f['turn'] <= 2 && nw_known($j) === 2 ? 1 : 0);
    $clues = nw_leave($name, $j['id'], max(0, min(3, $n)), $j['study']['way'], $now);
    if ($j['target'] > 0 && $clues) {
        $db->exec('INSERT IGNORE INTO `v4_nw_found` (`clue`, `userid`, `at`) VALUES (?, ?, ?)', [$clues[0], $j['target'], $now]);
    }
    $j['study']['paid'] = $paid;
    $j['study']['left'] = count($clues);
    $j['study']['talks'] = $state === 'spared' ? (int)(random_int(1, 100) <= 40) : -1;            // whether somebody let go keeps quiet is not known for two days
    $j['state'] = $state;
    $j['ended'] = $now;
    nw_save($j['id'], ['state' => $state, 'ended' => $now, 'held' => 0, 'study' => $j['study'], 'until' => $state === 'spared' ? $now + 2 * 86400 : $j['until']] + (isset($j['bout']) ? ['bout' => $j['bout']] : []));
    return $j;
}

/** Who hears about it, once it is written down. */
function nw_tell(array $j): void
{
    global $db;
    $name = nw_name($j['name_id']);
    $who = e($name['name']);
    $them = $j['target'] > 0 ? $db->row('SELECT `username`, `user_level`, `location` FROM `users` WHERE `userid` = ?', [$j['target']]) : null;
    $real = $them !== null && (int)$them['user_level'] > 0;
    $by = " <a href='nightwork.php?n={$name['id']}'>";
    if ($them !== null && $j['state'] === 'done') {
        $real && event_add($j['target'], 'You wake up in hospital. In your pocket: ' . MCC_NW_MARKS[$name['mark']][0] . ". That is the mark of {$who}.{$by}Find out who that is</a>");
        event_add($j['client'], "It is done. {$who} left " . MCC_NW_MARKS[$name['mark']][0] . ' in the pocket of ' . e($them['username']) . '.');
        wire_post('crime', 0, resident_plain($them['username']) . ' was found at the kerb in ' . city_name($j['city']) . ', holding ' . MCC_NW_MARKS[$name['mark']][0] . ". People say {$name['name']}", $j['city']);
    } elseif ($them !== null && $j['state'] === 'lost') {
        $sprung = !empty($j['study']['sprung']);
        $client = $sprung ? (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$j['client']], 'somebody who has left town') : '';
        $real && event_add($j['target'], ($sprung ? "They walked straight into it. They dropped the envelope as they ran, and it has a name on it: <b>" . e($client) . '</b>.' : "Somebody came for you, and it went badly for them.") . " They go by {$who}.{$by}See what they left behind</a>");
        event_add($j['client'], "It did not come off. {$who} sends your " . money_formatter((int)($j['held'] ?? 0)) . ' back, less the fee.');
    } elseif ($j['target'] === 0 && $j['state'] === 'done') {
        nw_in_print($name, $j['figure'], $j['city']);
    }
    // no heat and no counter for the killer: both can make the news or show on a profile, a minute after the job did
}

/** The city's own work makes the news once a name is known, whoever wears it. */
function nw_in_print(array $name, int $figure, int $city): void
{
    if ($name['rep'] >= MCC_NW_RANKS[2][0]) {
        wire_post('crime', 0, MCC_NW_FIGURES[$figure][0] . ', who ' . MCC_NW_FIGURES[$figure][1] . ', is in hospital. They are saying ' . $name['name'], $city);
    }
}

/** Give it up. The client of a player's contract gets it all back but the fee. */
function nw_drop(int $userid, int $job): ?string
{
    global $db;
    $back = null;
    $why = $db->transaction(function () use ($db, $userid, $job, &$back): ?string {
        $back = null;
        $see = $db->row('SELECT `client` FROM `v4_nw_jobs` WHERE `id` = ? AND `killer` = ?', [$job, $userid]);
        $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$userid, (int)($see['client'] ?? 0)]);
        $j = nw_working($userid, true);
        if ($j === null || $j['id'] !== $job || $j['state'] !== 'work') {
            return 'It is too late for that.';
        }
        nw_off($j);
        $db->exec('UPDATE `v4_nw_names` SET `rep` = GREATEST(0, `rep` - 6) WHERE `id` = ?', [$j['name_id']]);
        $back = $j;
        return null;
    });
    if ($why === null && $back['client'] > 0) {
        event_add($back['client'], 'Whoever took your contract has thought better of it. Your ' . money_formatter($back['held']) . ' is back, less the fee.');
    }
    return $why;
}

/** Call a contract off and give back what is in the envelope. Inside a transaction that holds the client and the job. */
function nw_off(array $j): void
{
    if ($j['held'] > 0 && $j['client'] > 0) {
        wallet_give($j['client'], 'money', $j['held']);
    }
    nw_save($j['id'], ['state' => 'off', 'held' => 0, 'ended' => time()]);
}

// ---------------------------------------------------------------- the target's side

/** The contract on this player, once there is something to notice, or null. They are never told who. */
function nw_danger(int $userid, bool $lock = false): ?array
{
    global $db;
    return nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `target` = ? AND `state` = 'work' ORDER BY `id` LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$userid]));
}

/** Take care: 'route', 'guard', 'trap' (with a way in $way) or 'buy'. Null, or why not. */
function nw_care(int $userid, string $what, string $way = ''): ?string
{
    global $db;
    $off = null;
    $why = $db->transaction(function () use ($db, $userid, $what, $way, &$off): ?string {
        $off = null;
        $see = nw_danger($userid);
        if ($see === null) {
            return 'Nobody is there. Not today.';
        }
        $rows = array_column($db->all('SELECT `userid`, `level`, `maxenergy` FROM `users` WHERE `userid` IN (?, ?, ?) ORDER BY `userid` FOR UPDATE', [$userid, $see['client'], $see['killer']]), null, 'userid');
        $j = nw_danger($userid, true);
        if ($j === null || $j['id'] !== $see['id']) {
            return 'Nobody is there. Not today.';
        }
        $me = $rows[$userid];
        $safe = $j['study']['safe'];
        if ($what !== 'buy' && isset($safe[$what])) {
            return 'You have seen to that.';
        }
        if ($what === 'route') {
            if (!bar_spend($userid, 'energy', max(1, (int)ceil((int)$me['maxenergy'] / 10)))) {
                return 'You are too tired to go the long way round.';
            }
            $j['truth'] = ['spot' => ($j['truth']['spot'] + random_int(1, 5)) % 6, 'hour' => ($j['truth']['hour'] + random_int(1, 3)) % 4, 'turn' => 1] + $j['truth'];
            $safe['route'] = 1;
        } elseif ($what === 'guard') {
            if (!wallet_take($userid, 'money', nw_price((int)$me['level'], 1.5))) {
                return 'A man with a neck costs more than you have on you.';
            }
            $safe['guard'] = 1;
        } elseif ($what === 'trap') {
            if (!isset(MCC_NW_WAYS[$way])) {
                return 'You have to guess how they will come.';
            }
            if (!wallet_take($userid, 'money', nw_price((int)$me['level'], 1))) {
                return 'You cannot afford the bait.';
            }
            $safe['trap'] = $way;
        } elseif ($what === 'buy') {
            if (!wallet_take($userid, 'money', intdiv($j['held'] * MCC_NW_BUYBACK, 100))) {
                return 'It costs ' . money_formatter(intdiv($j['held'] * MCC_NW_BUYBACK, 100)) . ' to have it called off.';
            }
            nw_off($j);
            $off = $j;
            return null;
        } else {
            return 'You think about it.';
        }
        $j['study']['safe'] = $safe;
        nw_save($j['id'], ['study' => $j['study'], 'truth' => $j['truth']]);
        return null;
    });
    if ($off !== null) {
        event_add($off['client'], 'Your contract has been bought out from over you. Your ' . money_formatter($off['held']) . ' is back, less the fee.');
        if ($off['killer'] > 0) {
            event_add($off['killer'], "The job is off. Somebody paid more for nothing to happen. <a href='nightwork.php'>The board</a>");
        }
    }
    return $why;
}

// ---------------------------------------------------------------- what goes on by itself

/** Contracts that ran out, names worn by residents and the work they do, and what became of people who were let go. */
function nw_tick(?int $now = null): void
{
    global $db;
    $now ??= time();
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_nw_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
        return;
    }
    $was = $GLOBALS['mcc_ledger_page'] ?? null;
    $GLOBALS['mcc_ledger_page'] = 'nightwork.php';         // whichever page the clock was riding on
    try {
        setting_put('engine_nightwork_due', (string)($now + 900));
        // time is up
        $lost = "((`j`.`target` > 0 AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`userid` = `j`.`target`)) OR (`j`.`killer` > 0 AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`userid` = `j`.`killer`)))";      // an account that was deleted
        foreach ($db->all("SELECT `j`.`id`, `j`.`client`, {$lost} AS `lost` FROM `v4_nw_jobs` AS `j` WHERE `j`.`state` IN ('open', 'work', 'bout', 'choose') AND (`j`.`until` < ? OR {$lost}) ORDER BY `j`.`id` LIMIT 40", [$now]) as $r) {
            $gone = (int)$r['lost'] === 1;
            $j = $db->transaction(function () use ($db, $r, $now, $gone): ?array {
                $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$r['client']]);
                $j = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `id` = ? AND `state` IN ('open', 'work', 'bout', 'choose') AND `until` < ? FOR UPDATE", [(int)$r['id'], $gone ? 4294967295 : $now]));
                $j !== null && nw_off($j);
                return $j;
            });
            if ($j !== null && $j['client'] > 0) {
                event_add($j['client'], ($gone ? 'It cannot be done any more. Somebody has left town for good. Your ' : 'Three days, and nothing happened. Your ') . money_formatter($j['held']) . ' is back, less the fee.');
            }
            if ($j !== null && $j['killer'] > 0) {
                event_add($j['killer'], ($gone ? 'They have left town for good.' : 'You took too long over it.') . " The job is off. <a href='nightwork.php'>The board</a>");
            }
        }
        // a name nobody wears any more: there is no face left to put to it
        $db->exec("UPDATE `v4_nw_names` AS `n` LEFT JOIN `users` AS `u` ON `u`.`userid` = `n`.`userid` SET `n`.`state` = 'gone', `n`.`out_at` = ? WHERE `n`.`state` = 'on' AND `u`.`userid` IS NULL", [$now]);
        // people who were let go
        foreach ($db->all("SELECT * FROM `v4_nw_jobs` WHERE `state` = 'spared' AND `until` BETWEEN 1 AND ? ORDER BY `id` LIMIT 40", [$now]) as $r) {
            nw_thanks(nw_job($r), $now);
        }
        nw_rivals($now) && setting_put('engine_nightwork_due', (string)($now + 60));
    } finally {
        $GLOBALS['mcc_ledger_page'] = $was;
        $db->value("SELECT RELEASE_LOCK(CONCAT('mcc_nw_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** Two days on, somebody who was let go either sends an envelope or has been talking. */
function nw_thanks(array $j, int $now): void
{
    global $db;
    $who = MCC_NW_FIGURES[$j['figure']][0];
    $talks = (int)($j['study']['talks'] ?? 0) === 1;
    $pay = intdiv($j['price'] * 7, 10);
    $done = $db->transaction(function () use ($db, $j, $talks, $pay, $now): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$j['killer']]);
        if ($db->exec("UPDATE `v4_nw_jobs` SET `until` = 0 WHERE `id` = ? AND `state` = 'spared' AND `until` > 0", [$j['id']]) !== 1) {
            return false;
        }
        if ($talks) {
            $name = nw_name($j['name_id'], true);
            $name !== null && $name['state'] === 'on' && nw_leave($name, $j['id'], 1, $j['study']['way'], $now);
        } elseif ($j['killer'] > 0) {
            wallet_give($j['killer'], 'money', $pay);
        }
        return true;
    });
    if ($done && $j['killer'] > 0) {
        event_add($j['killer'], $talks ? "{$who}, whom you let go, has been telling the story in bars. There is more to find now. <a href='nightwork.php'>Your name</a>" : "An envelope, no note, " . money_formatter($pay) . ". {$who} has left town, and has not forgotten.");
    }
}

/** Keep enough names in the city, and have those that are due do something. One new name at a time, since a player's page waits for it: true when there is another to come. */
function nw_rivals(int $now): bool
{
    global $db;
    $on = $db->all("SELECT `id`, `userid`, `next_at` FROM `v4_nw_names` WHERE `state` = 'on' AND `resident` = 1 ORDER BY `next_at`");
    $lately = (int)$db->value("SELECT COUNT(*) FROM `v4_nw_names` WHERE `state` = 'out' AND `resident` = 1 AND `out_at` > ?", [$now - 2 * 86400]);
    $short = MCC_NW_RIVALS - count($on) - $lately;
    if ($short > 0) {
        $who = resident_some(1, "NOT EXISTS (SELECT 1 FROM `v4_nw_names` AS `n` WHERE `n`.`userid` = `r`.`userid` AND (`n`.`state` = 'on' OR `n`.`out_at` > ?))", [$now - 60 * 86400])[0] ?? 0;
        $names = $who > 0 ? nw_deal($who, random_int(0, 9999)) : [];
        $free = function (string $what, int $all) use ($db): int {              // no two alike, while there is a choice
            $left = array_values(array_diff(range(0, $all - 1), array_map('intval', array_column($db->all("SELECT `{$what}` FROM `v4_nw_names` WHERE `state` = 'on'"), $what)))) ?: range(0, $all - 1);
            return $left[random_int(0, count($left) - 1)];
        };
        $lineup = $names ? nw_lineup($who) : [];
        $old = (int)$db->value('SELECT COUNT(*) FROM `v4_nw_names` WHERE `resident` = 1') < MCC_NW_RIVALS;      // the first of them have been about for a while. Later ones turn up as a player's name does, with one job
        if (count($lineup) >= MCC_NW_WALL_MIN) {
            $id = $db->insert('v4_nw_names', ['userid' => $who, 'resident' => 1, 'name' => $names[0], 'card' => $free('card', count(MCC_NW_CARDS)), 'mark' => $free('mark', count(MCC_NW_MARKS)), 'rep' => $old ? random_int(0, 60) : 0, 'made' => $now - ($old ? 5 * 86400 : random_int(2, 60) * 3600), 'next_at' => $now + random_int(1, 24) * 3600, 'lineup' => json_encode($lineup)]);
            foreach ($old ? [4, 2, 1] : [0] as $days) {                          // nobody has heard of a name that has done nothing
                nw_rival_works($id, $days === 0 ? $now : $now - $days * 86400 + random_int(1, 16) * 3600, true);
            }
        }
    }
    foreach ($on as $r) {
        if ((int)$r['next_at'] > $now) {
            break;
        }
        $db->exec('UPDATE `v4_nw_names` SET `next_at` = ? WHERE `id` = ?', [$now + random_int(20, 44) * 3600, (int)$r['id']]);
        nw_rival_works((int)$r['id'], $now);
    }
    // contracts players put up, and nobody took: a resident takes the oldest, and goes when the warning has been given
    foreach ($db->all("SELECT `id`, `target` FROM `v4_nw_jobs` WHERE `state` = 'open' AND `made` < ? ORDER BY `id` LIMIT 10", [$now - MCC_NW_OPEN]) as $r) {
        $name = (int)$db->value("SELECT `n`.`id` FROM `v4_nw_names` AS `n` WHERE `n`.`state` = 'on' AND `n`.`resident` = 1 AND `n`.`userid` <> ? ORDER BY RAND() LIMIT 1", [(int)$r['target']], 0);
        if ($name > 0 && $db->exec("UPDATE `v4_nw_jobs` SET `state` = 'work', `name_id` = ?, `truth` = ?, `ready_at` = ?, `until` = ? WHERE `id` = ? AND `state` = 'open'", [$name, json_encode(nw_truth_player((int)$r['target'])), $now + MCC_NW_NOTICE, $now + MCC_NW_UNTIL, (int)$r['id']]) === 1) {
            nw_warn((int)$r['target']);
        }
    }
    foreach ($db->all("SELECT `id`, `target`, `client` FROM `v4_nw_jobs` WHERE `state` = 'work' AND `killer` = 0 AND `ready_at` <= ? ORDER BY `id` LIMIT 10", [$now]) as $r) {
        nw_rival_strikes((int)$r['id'], (int)$r['target'], (int)$r['client'], $now);
    }
    return $short > 1;
}

/** A resident does one of the city's jobs, off the page: what matters is what it leaves. */
function nw_rival_works(int $name_id, int $at, bool $first = false): void
{
    global $db;
    $name = nw_name($name_id);
    if ($name === null || $name['state'] !== 'on') {
        return;
    }
    $city = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$name['userid']], 1);
    $way = array_rand(MCC_NW_WAYS);
    $lost = !$first && random_int(1, 6) === 1;                 // it goes wrong for them too, or a name that never fails would be known for a resident's
    $figure = random_int(0, count(MCC_NW_FIGURES) - 1);
    $id = $db->insert('v4_nw_jobs', ['name_id' => $name_id, 'figure' => $figure, 'city' => $city, 'price' => 0, 'state' => $lost ? 'lost' : 'done', 'study' => json_encode(['way' => $way]), 'made' => $at, 'until' => $at, 'ended' => $at]);
    $db->exec('UPDATE `v4_nw_names` SET `rep` = GREATEST(0, `rep` + ?), `jobs` = `jobs` + ? WHERE `id` = ?', [$lost ? -4 : random_int(4, 9), $lost ? 0 : 1, $name_id]);
    nw_leave($name, $id, random_int(1, 2), $way, $at);
    if (!$first && !$lost) {
        nw_in_print(nw_name($name_id), $figure, $city);
    }
}

/** A resident goes after a player who has had their warning. The same bout, with both sides played by the rules' own defender. */
function nw_rival_strikes(int $id, int $target, int $client, int $now): void
{
    global $db;
    if (rock_safe($target) || travel_of($target) !== null) {
        return;
    }
    $j = $db->transaction(function () use ($db, $id, $target, $client, $now): ?array {
        $two = fight_fighters([$target, $client], true);
        $j = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `id` = ? AND `state` = 'work' AND `killer` = 0 FOR UPDATE", [$id]));
        $them = $two[$target] ?? null;
        if ($j === null || $them === null || $them['hospital'] > 0 || $them['jail'] > 0 || ((int)$them['user_level'] > 0 && (int)$db->value('SELECT `laston` FROM `users` WHERE `userid` = ?', [$target], 0) < $now - MCC_NW_AWAY)) {
            return null;                                       // later, or not at all if the three days run out first
        }
        $safe = $j['study']['safe'];
        $j['city'] = (int)$them['location'];
        $j['truth']['guard'] = empty($safe['guard']) && minder_beside($target, $now) === null ? 0 : 1;
        $ways = array_keys(MCC_NW_WAYS);
        shuffle($ways);
        usort($ways, fn (string $a, string $b): int => nw_suits($b, $j['truth']) <=> nw_suits($a, $j['truth']));
        $way = $ways[random_int(1, 100) <= 60 ? 0 : 1];
        $kit = ['weapons' => ['primary' => [0, max(MCC_FIGHT_FISTS, reset($them['kit']['weapons'])[1])]], 'strength' => max(5, $them['kit']['strength'] * .95), 'agility' => max(5, $them['kit']['agility'] * .95), 'guard' => max(5, $them['kit']['guard'] * .95), 'damage_bonus' => 0, 'guard_bonus' => 0] + $them['kit'];
        $j['study']['way'] = $way;
        $j['study']['sprung'] = ($safe['trap'] ?? '') === $way;
        $f = nw_bout($kit, $them['kit'], $j['truth'], empty($safe['route']) ? random_int(1, 2) : random_int(0, 1), nw_suits($way, $j['truth']), $j['study']['sprung']);
        while ($f['state'] === 'on' && $f['turn'] < MCC_NW_ROUNDS) {
            $f = fight_round($f, $f['tell'] === 'heavy' ? 'guard' : ($f['tell'] === 'guard' ? 'aim' : 'strike'), 'primary');
        }
        $j['bout'] = $f;
        return nw_close($j, $f['state'] === 'won' ? 'done' : 'lost');
    });
    if ($j !== null) {
        nw_tell($j);
    }
}

$GLOBALS['mcc_swift_clocks'][] = function (int $userid, int $now): array {       // swift_clock(), which is loaded after this
    $me = nw_me($userid);
    return $me['work_at'] > $now && $me['name'] !== null ? [['key' => 'nightwork', 'kind' => 'done', 'at' => $me['work_at'], 'text' => 'You can take a contract again.', 'url' => 'nightwork.php']] : [];
};
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'nw_scene_note');
function nw_scene_note(array $ir): string
{
    global $set, $db;
    $due = (string)($set['engine_nightwork_due'] ?? '');
    if ($due !== '' && (int)$due <= time() && city_shut_page('nightwork.php') === '' && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_nightwork_due' AND `conf_value` = ?", [(string)(time() + 60), $due]) === 1) {
        nw_tick();
    }
    return '';
}
