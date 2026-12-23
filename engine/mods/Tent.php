<?php
declare(strict_types=1);

/**
 * LMCodes: the Battle Tent's fighters (battletent.php). Each has a habit, which leans on what they do in the ring as orders do for a
 * player (orders_lean() in FightOrders.php), only harder: the point of a habit is that you can learn it. The tent tells you what is
 * said about somebody before you have beaten them, and what is true afterwards.
 *
 * Every week some of those you have beaten ask for a return match. For that one fight they are made to your measure: your own
 * figures in their shape, and a little over. That lives in the fight's kit (kit.d.again) and nowhere else, so the fighter's own row is never
 * touched and others can fight them meanwhile. A return match costs the same half of your energy as any fight, can be had once, and
 * pays MCC_TENT_SHARE percent of a day's work and no experience. All of a week's together are under two parts in a
 * hundred of a week's money. Win it and there is a mark beside their name for good.
 *
 * What a habit is worth to the fighter is played in tests/v4/orders_odds.php: no more than a hair, and most of them are a gift to whoever has noticed.
 */
const MCC_TENT_RETURNS = 3;                // return matches a week
const MCC_TENT_LEVEL = 5;                  // before this there is enough to do in here for the first time
const MCC_TENT_SHARE = 3;                  // percent of a day's work for winning one
const MCC_TENT_OVER = 1.06;                // how much better than you they have made themselves, in each figure
const MCC_TENT_SHAPE = [0.9, 1.12];        // how far their own build may pull a figure from yours

/** The habits: what is said of somebody who has it, what it is, what to do about it, and an icon. How each leans is in tent_lean(). */
const MCC_TENT_HABITS = [
    'turtle' => ['name' => 'Covers up when hurt', 'icon' => 'shield', 'rumour' => 'Hard to finish, they say. Nobody says why.', 'answer' => 'Once they are under two fifths, go for the weak spot. A guard does not stop that.'],
    'swinger' => ['name' => 'Always winding up', 'icon' => 'hammer', 'rumour' => 'The canvas behind them has been patched a good deal.', 'answer' => 'Cover up when the big one comes, and hit back into the gap.'],
    'picker' => ['name' => 'Always looking for the gap', 'icon' => 'crosshair', 'rumour' => 'Looks at people for a long time before they do anything.', 'answer' => 'Plain strikes. Each one that lands spoils the next look.'],
    'opener' => ['name' => 'Spends it all in three rounds', 'icon' => 'bolt', 'rumour' => 'Nobody has ever arrived late and seen much.', 'answer' => 'Sit behind your guard for three rounds. After that it is somebody else entirely.'],
    'cornered' => ['name' => 'Swings hardest when hurt', 'icon' => 'alert', 'rumour' => 'Three people thought they had won. They were mistaken.', 'answer' => 'When they are nearly done, keep your guard up. That is when the big ones come.'],
    'patient' => ['name' => 'Waits, then swings', 'icon' => 'clock', 'rumour' => 'Does nothing at all, for as long as it takes.', 'answer' => 'After they have covered up, expect a heavy one, and be behind your guard for it.'],
    'closer' => ['name' => 'Goes for the gap when you are hurt', 'icon' => 'eye', 'rumour' => 'Very polite until about half way.', 'answer' => 'Once you are hurt, strike and keep striking. It is the only thing that puts them off.'],
    'third' => ['name' => 'Every third round is a big one', 'icon' => 'list', 'rumour' => 'You can hear them counting, if it is quiet.', 'answer' => 'Count with them. On three, cover up.'],
];
/** Whose habit is which, by name. Anybody else in the tent has one by their number, unless staff have picked it. */
const MCC_TENT_WHO = [
    'Dusty Pete' => 'swinger', 'Tuppence' => 'opener', 'Nell the Knuckle' => 'third', 'Mackerel Joan' => 'turtle', 'Stoker Bill' => 'swinger', 'Father Quill' => 'patient', 'The Quiet Twin' => 'picker', 'The Upholsterer' => 'turtle',
    'Foreman Grice' => 'third', 'Big Dot Slater' => 'cornered', 'Madame Orsini' => 'closer', 'The Croquet Captain' => 'patient', 'Captain Ravensworth' => 'opener', 'Keeper Voss' => 'turtle', 'Nine Count Rossi' => 'third',
    'The Champion of Port Meridian' => 'swinger', 'Proctor Lune' => 'picker', 'Auntie Furnace' => 'opener', 'The Convalescent' => 'cornered', 'The Undersecretary' => 'closer', 'Commodore Tarn' => 'patient', 'Maestro Valcourt' => 'third',
    'The Auctioneer' => 'closer', 'Nobody in Particular' => 'picker',
];

// ---- the rules: no database below this line until "having them"

/** What a habit does to each move just now. $f is the fight as it stands before the round whose move is being picked. */
function tent_lean(string $habit, array $f): array
{
    $hurt = $f['d_hp'] < MCC_ORDER_LOW * $f['d_max'];
    $winds = ['strike' => 0.5, 'heavy' => 4, 'aim' => 0.3, 'guard' => 0.4];
    return match ($habit) {
        'turtle' => $hurt ? ['strike' => 0.6, 'heavy' => 0.4, 'aim' => 0.6, 'guard' => 3] : [],
        'swinger' => ['strike' => 0.7, 'heavy' => 2.4, 'aim' => 0.5, 'guard' => 0.7],
        'picker' => ['strike' => 0.5, 'heavy' => 0.6, 'aim' => 3.5, 'guard' => 0.8],
        'opener' => ($f['turn'] ?? 0) < 3 ? $winds : ['heavy' => 0.4, 'guard' => 1.3],
        'cornered' => $hurt ? $winds : [],
        'patient' => $f['d_edge'] > 0 ? $winds : ['heavy' => 0.3, 'guard' => 2.2],
        'closer' => $f['a_hp'] < MCC_ORDER_LOW * $f['a_max'] ? ['strike' => 0.4, 'heavy' => 0.4, 'aim' => 5, 'guard' => 0.5] : [],
        'third' => (($f['turn'] ?? 0) + 1) % 3 === 0 ? ['strike' => 0.1, 'heavy' => 12, 'aim' => 0.1, 'guard' => 0] : ['heavy' => 0.3],
        default => [],
    };
}

/** A fighter's habit: what staff picked, or the one that goes with the name, or one by their number. */
function tent_habit(int $id, string $name, ?string $picked = null): string
{
    return isset(MCC_TENT_HABITS[$picked ?? '']) ? (string)$picked : (MCC_TENT_WHO[$name] ?? array_keys(MCC_TENT_HABITS)[$id * 5 % count(MCC_TENT_HABITS)]);
}

/** The week, as one number that only goes up. It turns on Monday. */
function tent_week(?int $now = null): int
{
    return (int)date('oW', $now ?? time());
}

/** What a return match pays at a level. */
function tent_prize(int $level): int
{
    return days_share(MCC_TENT_SHARE, $level);
}

/**
 * The kit a house fighter brings to a return match: the other's own figures, pulled a little towards the fighter's build, and
 * MCC_TENT_OVER on top. What they hold and wear is their own to look at, and as good as what the other has.
 */
function tent_measure(array $mine, array $theirs): array
{
    $stats = ['strength', 'agility', 'guard'];
    $mean = max(0.01, array_product(array_map(fn (string $s): float => max(0.01, (float)$theirs[$s]), $stats)) ** (1 / 3));
    $pull = array_map(fn (string $s): float => max(MCC_TENT_SHAPE[0], min(MCC_TENT_SHAPE[1], $theirs[$s] / $mean)), $stats);
    $even = array_product($pull) ** (1 / 3);
    foreach ($stats as $i => $s) {
        $theirs[$s] = round(max(1, $mine[$s]) * $pull[$i] / $even * MCC_TENT_OVER, 2);
    }
    $slot = (string)array_key_first($theirs['weapons']);
    $theirs['weapons'] = [$slot => [$theirs['weapons'][$slot][0], max(array_map(fn (array $w): float => (float)$w[1], $mine['weapons']))]];
    return ['level' => $mine['level'], 'max' => $mine['max'], 'armour' => $mine['armour'], 'damage_bonus' => 0, 'guard_bonus' => 0, 'again' => 1] + $theirs;
}

// ---- having them

/** The habits staff have picked, [fighter => habit]. */
function tent_picked(): array
{
    global $db;
    return array_column($db->all('SELECT `npcid`, `habit` FROM `v4_tent_habits` LIMIT 500'), 'habit', 'npcid');
}

/** The habit of somebody who may or may not be one of the tent's: a row of fight_fighters(). Null for anybody else. */
function tent_habit_of(array $who): ?string
{
    global $db;
    if ((int)$who['user_level'] !== 0 || resident_named($who['username'])) {
        return null;
    }
    $r = $db->row('SELECT `h`.`habit` FROM `challengebots` AS `b` LEFT JOIN `v4_tent_habits` AS `h` ON `h`.`npcid` = `b`.`cb_npcid` WHERE `b`.`cb_npcid` = ? LIMIT 1', [(int)$who['userid']]);
    return $r === null ? null : tent_habit((int)$who['userid'], (string)$who['username'], $r['habit']);
}

/** What tent_book_for() goes into: everything between a player and those who have asked them for a return match, by fighter: `won` times ever, and this week's `state` (null if they have not asked) and `paid`. */
const MCC_TENT_BOOK = "SELECT `npcid`, SUM(`state` = 'won') AS `won`, MAX(CASE WHEN `week` = ? THEN `state` END) AS `state`, MAX(CASE WHEN `week` = ? THEN `paid` ELSE 0 END) AS `paid` FROM `v4_tent_returns` WHERE `userid` = ? GROUP BY `npcid`";

function tent_book_for(int $userid): array
{
    return [tent_week(), tent_week(), $userid];
}

/**
 * This week's return matches: [fighter => ['state', 'paid']]. The first look of the week settles who has asked, under a lock on the
 * player's row, so ten looks at once settle it once. Two of them at most are in the city the player is in, as long as there are others.
 * $have is those of MCC_TENT_BOOK that belong to this week, and $beaten [fighter => city] of those the player has beaten and who are still in the tent.
 */
function tent_returns(int $userid, int $level, array $have, array $beaten, int $city, ?int $now = null): array
{
    global $db;
    if ($level < MCC_TENT_LEVEL || !$beaten) {
        return [];
    }
    $week = tent_week($now);
    $read = fn (string $lock = ''): array => array_column($db->all("SELECT `npcid`, `state`, `paid` FROM `v4_tent_returns` WHERE `userid` = ? AND `week` = ? ORDER BY `npcid`{$lock}", [$userid, $week]), null, 'npcid');
    if (count($have) >= min(MCC_TENT_RETURNS, count($beaten + $have))) {
        return $have;
    }
    $db->transaction(function () use ($db, $userid, $week, $beaten, $city, $read): void {
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $have = $read(' FOR UPDATE');
        $can = array_diff_key($beaten, $have);
        uksort($can, fn (int $a, int $b): int => [crc32("{$userid}|{$week}|{$a}"), $a] <=> [crc32("{$userid}|{$week}|{$b}"), $b]);
        $near = array_slice(array_filter($can, fn (int $c): bool => $c === $city), 0, max(0, 2 - count(array_filter(array_intersect_key($beaten, $have), fn (int $c): bool => $c === $city))), true);
        $far = array_filter($can, fn (int $c): bool => $c !== $city);
        foreach (array_slice(array_keys($near + $far + $can), 0, max(0, MCC_TENT_RETURNS - count($have))) as $id) {
            $db->run("INSERT INTO `v4_tent_returns` (`userid`, `week`, `npcid`, `state`) VALUES (?, ?, ?, 'asked')", [$userid, $week, $id]);
        }
    });
    return $read();
}

/** Whether this fighter is waiting for a return match with this player this week. */
function tent_asks(int $userid, int $id, bool $lock = false): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_tent_returns` WHERE `userid` = ? AND `week` = ? AND `npcid` = ? AND `state` = 'asked'" . ($lock ? ' FOR UPDATE' : ''), [$userid, tent_week(), $id]) !== null;
}

/** A fighter's row from fight_fighters() as they are for a return match with $me: fit, at large, and to measure. Nothing is written. */
function tent_fit(array $me, array $them): array
{
    $kit = tent_measure($me['kit'], $them['kit']);
    return ['kit' => $kit, 'hp' => $kit['max'], 'maxhp' => $kit['max'], 'level' => $kit['level'], 'hospital' => 0, 'jail' => 0] + $them;
}

/** The match has been started: its row and the player's are locked. */
function tent_begun(int $userid, int $id, int $fight): void
{
    global $db;
    $db->exec("UPDATE `v4_tent_returns` SET `state` = 'on', `fight` = ? WHERE `userid` = ? AND `week` = ? AND `npcid` = ? AND `state` = 'asked'", [$fight, $userid, tent_week(), $id]);
}

/** A return match is over, whoever won it. Called by fight_close() for a fight with kit.d.again. One that was broken off from outside can be had again. */
function tent_ended(array $f): void
{
    global $db;
    $to = match ($f['state']) { 'done' => 'won', 'void' => 'asked', default => 'lost' };
    $db->exec("UPDATE `v4_tent_returns` SET `state` = ?, `fight` = ?, `paid` = ? WHERE `userid` = ? AND `npcid` = ? AND `fight` = ? AND `state` = 'on'", [$to, $to === 'asked' ? 0 : $f['id'], (int)($f['prize'] ?? 0), $f['attacker'], $f['defender'], $f['id']]);
}

/** The last blow of a return match has landed. The fight's row and the player's are locked by fight_turn(), which plays a turn once. */
function tent_won(array $f, array $me, array $them): array
{
    global $db;
    $f['prize'] = tent_prize((int)$me['level']);
    $f = fight_close($f, 'done', 'return');
    wallet_give($f['attacker'], 'money', $f['prize']);
    $db->insert('attacklogs', ['attacker' => $f['attacker'], 'attacked' => $f['defender'], 'result' => 'won', 'time' => time(), 'stole' => -2, 'attacklog' => fight_log_html($f, $me['username'], $them['username'])]);
    return $f;
}

/** Under the face-off with a house fighter: what is known of how they fight, and what a return match is. */
function tent_note(int $userid, int $id, string $habit, int $prize): string
{
    global $db;
    $h = MCC_TENT_HABITS[$habit];
    $known = $db->value('SELECT 1 FROM `challengesbeaten` WHERE `userid` = ? AND `npcid` = ? LIMIT 1', [$userid, $id]) !== null;
    return "<p class='minder-note'>" . ui_icon($known ? $h['icon'] : 'help', 26) . '<span><b>' . ($known ? $h['name'] : 'What they say') . '.</b> ' . ($known ? $h['answer'] : $h['rumour'] . ' Beat them once and you will know.')
        . ($prize > 0 ? '<br />They have trained for you, and are a shade better than you are, whatever you are. ' . money_formatter($prize) . ' if you win, no experience, and one go at it.' : '') . '</span></p>';
}

/** What the winner of one reads. */
function tent_won_words(array $f, string $name): string
{
    global $db;
    $times = (int)$db->value("SELECT COUNT(*) FROM `v4_tent_returns` WHERE `userid` = ? AND `npcid` = ? AND `state` = 'won'", [$f['attacker'], $f['defender']]);
    return play_outcome('win', 'The return match is yours', "The tent pays you <b>" . money_formatter($f['prize']) . '</b>. ' . ($times === 1 ? "There is a mark beside {$name}'s name now, and you put it there." : "That makes {$times} marks beside {$name}'s name.") . ' No experience in it: you knew how they fight.', ['money' => $f['prize']]);
}
