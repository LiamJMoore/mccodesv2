<?php
declare(strict_types=1);

/**
 * LMCodes: the card rooms. Poker for six, played live by players and by the house's regulars, behind the Back Room.
 *
 * WHO KNOWS WHAT. A table's row holds `state` (what everybody may see) and `secret` (the deck, the hands, the regulars'
 * tempers). Nothing ever sends `secret` anywhere: tables_mine() takes one player's own two cards out of it, and tables_html()
 * is given those and the state. The rules of a hand are in TablesHand.php, the regulars in TablesRegulars.php.
 *
 * TIME. Nothing runs in the background. `due` is the moment something should happen next (a regular moves, a clock runs out, a
 * card is turned). Whoever asks for the table after that moment makes it happen, one request at a time under the row's lock;
 * the one-minute jobs do it for tables nobody is watching. So a player who closes the page is folded, then stood up and
 * paid, without coming back.
 *
 * MONEY. Chips are dollars. Sitting down is a stake under the Back Room's rules (backroom_stake): the same daily loss limit, the
 * player's own lower one included, the same book, and money on the table counts as lost until it comes back. The house keeps
 * MCC_TABLE_RAKE of pots that see a flop. Regulars bring money of their own, so a player can win from them, but only
 * MCC_TABLE_BEAT a level in a day: after that they get up when that player sits down. By tools/dev/tables_sim.php a careful
 * player makes about 10 to 20 big blinds in 100 hands, two hours' play: at most $1,500 a day at level 5 (the cap, a tenth of
 * a day's earnings), $6,000 at level 20, $15,000 at level 50. Most people lose. The Nightly and Sunday pay out 95 percent of
 * what goes in.
 *
 * BETWEEN PLAYERS. Money cannot be handed over here for long. No hand is dealt to fewer than three; two accounts from the
 * same device or address never share a table (accounts_shared); what one player may lose to another in a day is capped, and
 * at the cap they are kept apart until tomorrow; and staff see every pair whose money runs one way (staff_tables.php).
 *
 * LOCKS are always taken in this order: the table, then players' rows in v4_backroom_players by number, then the rest.
 */
/** The rooms: the blinds, the most that can be brought to the table (the least is 40 big blinds), and the level that gets you in. */
const MCC_TABLE_ROOMS = [
    'k' => ['name' => 'The Kitchen', 'sb' => 5, 'bb' => 10, 'max' => 1000, 'level' => 2, 'text' => 'A scrubbed table between the stove and the sink. Everybody starts here.'],
    'b' => ['name' => 'The Boiler Room', 'sb' => 25, 'bb' => 50, 'max' => 5000, 'level' => 10, 'text' => 'Down the iron stair. Hot, loud, and nobody hears you swear.'],
    'm' => ['name' => 'The Mezzanine', 'sb' => 100, 'bb' => 200, 'max' => 20000, 'level' => 20, 'text' => 'Over the dance floor, behind the curtain. The band plays through the bad beats.'],
    'v' => ['name' => 'The Vault', 'sb' => 250, 'bb' => 500, 'max' => 50000, 'level' => 35, 'text' => 'It was a bank. The door still works. They close it.'],
];
const MCC_TABLE_LEAST = 40;                // big blinds you must bring
const MCC_TABLE_RAKE = [2, 2];             // percent of a pot that saw a flop, and the most it can be, in big blinds
const MCC_TABLE_BEAT = 300;                // dollars a day a player may be up on the regulars, for each level
const MCC_TABLE_PAIR = 40;                 // percent of the lower of two players' house limits: the most one may be up on the other in a day
const MCC_TABLE_DEAL = 3;                  // no hand for fewer than this at a cash table
const MCC_TABLE_HEAT = 4;                  // the doorman stops anybody hotter than this...
const MCC_TABLE_SIDE = 100;                // ...unless they have this much of a name
const MCC_TABLE_CLOCK = [30000, 90000];    // milliseconds to act when others are waiting, and when only the house is
const MCC_TABLE_GRACE = 1500;              // added for a slow line, and not shown
const MCC_TABLE_AWAY = 2;                  // clocks missed before you are dealt round...
const MCC_TABLE_GONE = 180;                // ...and seconds of that before your chair is given up
const MCC_TABLE_STEPS = 80;                // things one request will catch up on
const MCC_TABLE_MARKER = 20;               // big blinds a broke regular asks for...
const MCC_TABLE_INTEREST = 15;             // ...and the percent they bring on top. Those who pay short bring back 30 to 70 percent; it comes to about even
const MCC_TABLE_KEEP = 30;                 // days staff can look back

/** Tournaments. Chips there are not money. 'levels' are [small, big] blinds and each lasts 'every' seconds. */
const MCC_TABLE_CHIPS = 1500;
const MCC_TABLE_LEVELS = [[10, 20], [15, 30], [25, 50], [50, 100], [75, 150], [100, 200], [150, 300], [200, 400], [300, 600], [500, 1000], [1000, 2000]];
const MCC_TABLE_EVERY = 150;
const MCC_TABLE_NIGHT = ['fee' => 1000, 'pay' => [65, 35], 'wait' => 45];          // the Nightly: dollars in, percent of the pot by place, seconds the door is held
const MCC_TABLE_WEEK = ['fee' => 2000, 'tries' => 2, 'pay' => [50, 25, 15, 10], 'day' => 'sunday', 'hour' => 20, 'shut' => 19];      // heats all week, the final on Sunday
const MCC_TABLE_HOUSE = 5;                 // percent the house keeps of a tournament's money
const MCC_TABLE_CUPS = ['night' => 'The Nightly', 'heat' => 'A Sunday heat', 'final' => 'The Sunday Final', 'call' => 'A called game'];

const MCC_TABLE_TITLES = [0 => 'New face', 25 => 'Known at the door', 100 => 'Regular', 300 => 'Player', 800 => 'Shark', 2000 => 'Name on the wall'];
const MCC_TABLE_REP_DAY = 12;              // the most a day's hands add to your name; tournaments are on top
/** What a player can say, by the press of a button. The needle works on people with a temper. */
const MCC_TABLE_SAYS = ['nice' => 'Nice hand.', 'luck' => 'You got there on the last card.', 'needle' => 'You played that like you were asleep.', 'show' => 'Show me one time.', 'slow' => 'Any day now.', 'thanks' => 'Pleasure doing business.', 'drink' => 'Get that player a drink.', 'broke' => 'There goes the rent.'];

// ---- reading ---------------------------------------------------------------------------------------------------------

function tables_ms(): int
{
    return (int)floor(microtime(true) * 1000);
}

/** Names are kept in the game's own alphabet, ISO-8859-1; JSON is always UTF-8. These two go between. */
function tables_pack(array $a): string
{
    array_walk_recursive($a, function (&$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1') : $v;
    });
    return json_encode($a, JSON_THROW_ON_ERROR);
}

function tables_unpack(string $json): array
{
    $a = json_decode($json, true) ?: [];
    array_walk_recursive($a, function (&$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'ISO-8859-1', 'UTF-8') : $v;
    });
    return $a;
}

/** What a room or tournament is called. */
function tables_title(string $room): string
{
    return MCC_TABLE_ROOMS[$room]['name'] ?? MCC_TABLE_CUPS[$room] ?? 'A table';
}

/** A table, with its state read. $lock inside a transaction only. The secret stays in 'secret', read by those who need it. */
function tables_get(int $id, bool $lock = false): ?array
{
    global $db;
    $t = $db->row('SELECT * FROM `v4_tables` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    if ($t === null) {
        return null;
    }
    $t['s'] = tables_unpack($t['state']);
    $t['x'] = tables_unpack($t['secret']);
    unset($t['state'], $t['secret']);
    return ['id' => (int)$t['id'], 'step' => (int)$t['step'], 'due' => (int)$t['due'], 'people' => (int)$t['people']] + $t;
}

/** The chair a player has at a table, or -1. */
function tables_chair_of(array $s, int $userid): int
{
    foreach ($s['seats'] as $n => $p) {
        if ($p !== null && $p['k'] === 'u' && $p['id'] === $userid && !$p['gone']) {
            return $n;
        }
    }
    return -1;
}

/** One player's own two cards, or null: the only way anything leaves the secret for a browser. */
function tables_mine(array $t, int $seat): ?array
{
    return $seat >= 0 && ($t['s']['seats'][$seat]['in'] ?? 0) === 1 && isset($t['x']['hole'][$seat]) ? $t['x']['hole'][$seat] : null;
}

/** Where a player is sitting: ['cash' => row, 'cup' => row, 'final' => row], as many as there are. */
function tables_seats_of(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `c`.*, `t`.`room`, `t`.`status`, `t`.`people` FROM `v4_table_chairs` AS `c` INNER JOIN `v4_tables` AS `t` ON `t`.`id` = `c`.`table_id` WHERE `c`.`userid` = ?', [$userid]), null, 'spot');
}

/** A player's name in the rooms: their row, or an empty one. */
function tables_person(int $userid): array
{
    global $db;
    return $db->row('SELECT * FROM `v4_table_people` WHERE `userid` = ?', [$userid])
        ?? ['userid' => $userid, 'rep' => 0, 'rep_day' => null, 'rep_today' => 0, 'hands' => 0, 'entered' => 0, 'faced' => 0, 'gave' => 0, 'pots' => 0, 'biggest' => 0, 'walked' => 0, 'nights' => 0, 'cups' => 0, 'called' => 0, 'up_at' => 0, 'up_net' => 0, 'up_got' => 0, 'up_why' => ''];
}

function tables_rep_title(int $rep): string
{
    $is = 'New face';
    foreach (MCC_TABLE_TITLES as $from => $title) {
        $is = $rep >= $from ? $title : $is;
    }
    return $is;
}

/** How somebody plays, in percent: [gives up to a bet, enters a hand]. Before thirty hands they get the benefit of the doubt. */
function tables_read(array $p): array
{
    return (int)$p['hands'] < 30 ? [50, 30] : [(int)round(100 * $p['gave'] / max(1, $p['faced'])), (int)round(100 * $p['entered'] / max(1, $p['hands']))];
}

/** What the room says about how somebody plays. */
function tables_style(array $p): string
{
    if ((int)$p['hands'] < 30) {
        return 'Nobody has the measure of you yet.';
    }
    [$gives, $enters] = tables_read($p);
    return $enters < 18 ? 'They call you the Rock. When you bet, chairs scrape.'
        : ($enters > 55 ? ($gives > 50 ? 'You like to see a flop and hate to pay for the next one. They have noticed.' : 'You are in everything and out of nothing. They look forward to you.')
        : ($gives > 62 ? 'Lean on you and you fold. Somebody has written it on the wall in pencil.' : ($gives < 30 ? 'You cannot be moved off a hand. They have stopped trying to bluff you.' : 'You pick your spots. Nobody is comfortable about it.')));
}

/** The week's tournament: ['cup' => '2026W52', 'starts' => time, 'shuts' => time, 'open' => heats are being dealt]. */
function tables_week(?int $now = null): array
{
    $now ??= time();
    $day = (int)strtotime(MCC_TABLE_WEEK['day'] . ' this week', $now);
    $at = fn (int $h): int => (int)strtotime(date('Y-m-d', $day) . sprintf(' %02d:00:00', $h));
    return ['cup' => date('o\WW', $now), 'starts' => $at(MCC_TABLE_WEEK['hour']), 'shuts' => $at(MCC_TABLE_WEEK['shut']), 'open' => $now < $at(MCC_TABLE_WEEK['shut'])];
}

// ---- small tools -----------------------------------------------------------------------------------------------------

/** Something to do once the table is safely written: news, counters, messages. */
function tables_later(callable $do): void
{
    $GLOBALS['mcc_tables_later'][] = $do;
}

/** Work on one table under its lock. $work gets the table by reference and what it returns comes back. */
function tables_with(int $id, callable $work): mixed
{
    global $db;
    $GLOBALS['mcc_tables_later'] = [];
    $out = $db->transaction(function () use ($id, $work) {
        $t = tables_get($id, true);
        if ($t === null) {
            return 'There is no such table.';
        }
        $was = $t;
        $out = $work($t);
        if ($t != $was) {
            tables_save($t, $was);
        }
        return $out;
    });
    $later = $GLOBALS['mcc_tables_later'];
    $GLOBALS['mcc_tables_later'] = [];
    foreach ($later as $do) {
        $do();
    }
    return $out;
}

function tables_save(array $t, array $was): void
{
    global $db;
    $s = $t['s'];
    if ($s['step'] <= $was['s']['step']) {
        $s['step'] = $was['s']['step'] + 1;                    // anything that shows has a number of its own, so a browser knows it is behind
    }
    $people = count(array_filter($s['seats'], fn ($p): bool => $p !== null && $p['k'] === 'u' && !$p['gone']));
    $db->exec('UPDATE `v4_tables` SET `status` = ?, `step` = ?, `due` = ?, `people` = ?, `state` = ?, `secret` = ? WHERE `id` = ?',
        [$t['status'], $s['step'], max(0, $t['due']), $people, tables_pack($s), tables_pack($t['x']), $t['id']]);
}

/** Somebody says something: over their chair, and in the talk beside the table. */
function tables_say(array &$t, int $seat, string $text): void
{
    if ($text === '' || $t['s']['seats'][$seat] === null) {
        return;
    }
    $t['s']['step']++;
    $t['s']['seats'][$seat]['say'] = $text;
    $t['s']['seats'][$seat]['say_at'] = $t['s']['step'];
    tables_note($t, $t['s']['seats'][$seat]['name'], $text);
}

/** A line in the talk. With no name it is something that happened. */
function tables_note(array &$t, string $name, string $text): void
{
    $t['s']['talk'] = array_slice([...($t['s']['talk'] ?? []), [$name, $text, $t['s']['step']]], -8);
}

/** Chips to a player's pocket, with a line in the ledger that says where from. */
function tables_pay(int $userid, int $amount, string $note, string $day): void
{
    global $db;
    if ($amount <= 0) {
        return;
    }
    $db->row('SELECT `userid` FROM `v4_backroom_players` WHERE `userid` = ? FOR UPDATE', [$userid]);
    if (wallet_give($userid, 'money', $amount)) {
        $db->exec("UPDATE `v3_ledger` SET `note` = ?, `page` = 'cardroom.php' WHERE `id` = ? AND `userid` = ?", [substr($note, 0, 80), (int)$db->prepared_insert_id, $userid]);
        backroom_count($userid, $day, 'hold', 0, 0, $amount);
    }
}

/** Add to a player's name in the rooms. $hands counts towards the day's most; the rest does not. Never below nought. */
function tables_rep(int $userid, int $points, bool $hands = false): void
{
    global $db;
    $today = date('Y-m-d');
    if ($hands) {
        $most = MCC_TABLE_REP_DAY;
        $db->run("INSERT INTO `v4_table_people` (`userid`, `rep`, `rep_day`, `rep_today`) VALUES (?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `rep` = `rep` + IF(`rep_day` = VALUES(`rep_day`), LEAST(VALUES(`rep`), GREATEST(0, {$most} - `rep_today`)), VALUES(`rep`)),
                  `rep_today` = IF(`rep_day` = VALUES(`rep_day`), LEAST({$most}, `rep_today` + VALUES(`rep_today`)), VALUES(`rep_today`)), `rep_day` = VALUES(`rep_day`)", [$userid, $points, $today, $points]);
        return;
    }
    $db->run('INSERT INTO `v4_table_people` (`userid`, `rep`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `rep` = GREATEST(0, `rep` + ?)', [$userid, max(0, $points), $points]);
}

/**
 * What crossed between these players and the regulars today: ["3-17" => what 17 is up on 3, "0-3" => what 3 is up on the regulars, ...].
 * Both directions are there, one the negative of the other.
 */
function tables_between(array $ids): array
{
    global $db;
    $ids = array_values(array_unique([0, ...$ids]));
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    $out = [];
    foreach ($db->all("SELECT `a`, `b`, `amount` FROM `v4_table_flow` WHERE `day` = ? AND `a` IN ({$marks}) AND `b` IN ({$marks})", [date('Y-m-d'), ...$ids, ...$ids]) as $r) {
        $out["{$r['a']}-{$r['b']}"] = ($out["{$r['a']}-{$r['b']}"] ?? 0) + (int)$r['amount'];
        $out["{$r['b']}-{$r['a']}"] = ($out["{$r['b']}-{$r['a']}"] ?? 0) - (int)$r['amount'];
    }
    return $out;
}

/** Money that went from one player to another over a table, for the limits and for staff. Used by Crosstown too. */
function tables_flow(int $from, int $to, int $amount, int $hands = 1, int $odd = 0): void
{
    global $db;
    $db->run('INSERT INTO `v4_table_flow` (`day`, `a`, `b`, `amount`, `hands`, `odd`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + VALUES(`amount`), `hands` = `hands` + VALUES(`hands`), `odd` = `odd` + VALUES(`odd`)',
        [date('Y-m-d'), $from, $to, $amount, $hands, $odd]);
}

/** The most one of these two may be up on the other in a day. */
function tables_pair_limit(int $level_a, int $level_b): int
{
    return intdiv(backroom_level(min($level_a, $level_b)) * MCC_BACK_LOSS_PER_LEVEL * MCC_TABLE_PAIR, 100);
}

/** Whether these players may sit together: null, or why the first may not join the rest. $levels is [userid => level]. */
function tables_apart(int $userid, array $others, array $levels): ?string
{
    if (!$others) {
        return null;
    }
    foreach (accounts_shared([$userid, ...$others]) as $pair => $what) {
        if (in_array((string)$userid, explode('-', (string)$pair), true)) {
            return $what === 'device' ? 'Somebody at that table has played from the same device as you. The house does not deal you both in.' : 'Somebody at that table plays from the same address as you. The house does not deal you both in.';
        }
    }
    $net = tables_between([$userid, ...$others]);
    foreach ($others as $id) {
        if (abs($net["{$id}-{$userid}"] ?? 0) >= tables_pair_limit($levels[$userid] ?? 1, $levels[$id] ?? 1)) {
            return 'Enough money has gone between you and somebody at that table today. The house will seat you together again tomorrow.';
        }
    }
    return null;
}

// ---- sitting down and getting up -------------------------------------------------------------------------------------

/** The chairs an account can hold at once: one, and a seat in the Sunday final besides. Call under backroom_lock(). */
function tables_seated(int $userid): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` <> 'final' LIMIT 1", [$userid]) !== null;
}

/** What the doorman says to a player before any money changes hands: null, or why not. */
function tables_door(array $ir): ?string
{
    if ((int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0) {
        return 'Not until you are out.';
    }
    if (heat_facts((int)$ir['userid'])['level'] >= MCC_TABLE_HEAT && (int)tables_person((int)$ir['userid'])['rep'] < MCC_TABLE_SIDE) {
        return 'The doorman looks past you at the street. &quot;Not with that behind you.&quot; Come back when fewer people want you, or when you have enough of a name here for the side door.';
    }
    return null;
}

/** A new chair for a player, with what the table shows of them. */
function tables_seat_for(int $userid, int $chips): array
{
    global $db;
    $u = $db->row('SELECT `u`.`username`, `u`.`level`, `g`.`gangNAME` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$userid]);
    $p = tables_person($userid);
    return ['crew' => (string)($u['gangNAME'] ?? ''), 'read' => tables_read($p), 'title' => tables_rep_title((int)$p['rep']), 'level' => (int)$u['level']] + tables_chair('u', $userid, (string)$u['username'], $chips);
}

/** Sit down in a room with $buy dollars. ['table' => id] or ['why' => sentence]. */
function tables_sit(array $ir, string $room, int $buy): array
{
    global $db;
    $userid = (int)$ir['userid'];
    $r = MCC_TABLE_ROOMS[$room] ?? null;
    $why = $r === null ? 'There is no such room.' : ((int)$ir['level'] < $r['level'] ? "{$r['name']} is for level {$r['level']} and up." : tables_door($ir));
    if ($why === null && ($buy < $r['bb'] * MCC_TABLE_LEAST || $buy > $r['max'])) {
        $why = 'Bring between ' . money_formatter($r['bb'] * MCC_TABLE_LEAST) . ' and ' . money_formatter($r['max']) . ' to this table.';
    }
    if ($why !== null) {
        return ['why' => $why];
    }
    // the fullest table first, so people meet; a new one only if none will do
    $ids = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_tables` WHERE `room` = ? AND `status` = 'open' ORDER BY `people` = 6, `people` DESC, `id` LIMIT 8", [$room]), 'id'));
    $no = null;
    foreach ([...$ids, 0] as $id) {
        if ($id === 0) {
            if (count($ids) >= 8) {
                break;
            }
            $id = tables_open($room, 'open', tables_blank($r['sb'], $r['bb']));
        }
        $got = tables_with($id, function (array &$t) use ($userid, $ir, $room, $r, $buy, $db): array {
            $level = (int)$ir['level'];
            $p = backroom_lock($userid, $level);
            if (tables_seated($userid)) {
                return ['stop' => 'You already have a chair. Get up from it first.'];
            }
            if ($t['status'] !== 'open') {
                return ['why' => 'That table has closed.'];
            }
            $free = array_keys($t['s']['seats'], null, true);
            $here = $levels = [];
            foreach ($t['s']['seats'] as $q) {
                if ($q !== null && $q['k'] === 'u' && !$q['gone']) {
                    $here[] = $q['id'];
                    $levels[$q['id']] = $q['level'];
                }
            }
            if (!$free) {
                return ['why' => 'Every chair is taken until this hand is over. Try again in a moment.'];
            }
            $apart = tables_apart($userid, $here, $levels + [$userid => $level]);
            if ($apart !== null) {
                return ['why' => $apart];
            }
            if (count($here) < MCC_TABLE_DEAL - 1 && (tables_between([$userid])["0-{$userid}"] ?? 0) >= tables_beat($level)) {
                return ['why' => 'You have had all you are going to get out of the regulars today. They would rather go home than sit down with you. They will be back tomorrow, and so can you.'];
            }
            $why = backroom_stake($p, 'hold', $buy, $r['max']);
            if ($why !== null) {
                return ['stop' => $why];
            }
            $n = $free[random_int(0, count($free) - 1)];
            $db->insert('v4_table_chairs', ['userid' => $userid, 'spot' => 'cash', 'table_id' => $t['id'], 'day' => $p['day'], 'paid' => $buy, 'at' => time()]);
            $db->run("INSERT INTO `v4_table_people` (`userid`) VALUES (?) ON DUPLICATE KEY UPDATE `up_why` = ''", [$userid]);
            $t['s']['step']++;
            $t['s']['seats'][$n] = ['since' => time(), 'bought' => $buy] + tables_seat_for($userid, $buy);
            tables_note($t, '', $t['s']['seats'][$n]['name'] . ' sits down.');
            $now = tables_ms();
            if (!$here && !in_array($t['s']['next'], ['act', 'street', 'show'], true)) {        // regulars who are still in a hand finish it first
                tables_fill($t, $now);
                $t['s']['next'] = 'deal';
                $t['due'] = $now + 2500;
            }
            tables_greet($t, $userid);
            return ['table' => $t['id']];
        });
        if (isset($got['table'])) {
            return $got;
        }
        if (isset($got['stop'])) {
            return ['why' => $got['stop']];
        }
        $no = $got['why'] ?? $no;
        if (count($ids) === 0 || $id === 0) {
            break;
        }
    }
    return ['why' => $no ?? 'Every table in there is full. Try another room.'];
}

function tables_beat(int $level): int
{
    return backroom_level($level) * MCC_TABLE_BEAT;
}

function tables_open(string $room, string $status, array $s, string $cup = '', int $due = 0): int
{
    global $db;
    return $db->insert('v4_tables', ['room' => $room, 'status' => $status, 'cup' => $cup, 'due' => $due, 'state' => tables_pack($s), 'secret' => '[]', 'made' => time()]);
}

/** Somebody at the table who knows the player says so. */
function tables_greet(array &$t, int $userid): void
{
    global $db;
    $chairs = array_filter($t['s']['seats'], fn ($p): bool => $p !== null && $p['k'] === 'r' && $p['id'] < MCC_REG_EXTRA);
    if (!$chairs) {
        return;
    }
    $ties = [];
    $ids = array_values(array_column($chairs, 'id'));
    foreach ($db->all('SELECT * FROM `v4_table_ties` WHERE `userid` = ? AND `regular` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', [$userid, ...$ids]) as $r) {
        $ties[(int)$r['regular']] = $r;
    }
    // whoever has the most to say to them
    uasort($chairs, fn (array $a, array $b): int => abs((int)($ties[$b['id']]['net'] ?? 0)) <=> abs((int)($ties[$a['id']]['net'] ?? 0)));
    $n = array_key_first($chairs);
    $tie = $ties[$chairs[$n]['id']] ?? null;
    $much = 5 * $t['s']['bb'];
    tables_say($t, $n, regular_line($chairs[$n]['id'], $tie === null || (int)$tie['hands'] < 3 ? 'hello' : ((int)$tie['net'] > $much ? 'behind' : ((int)$tie['net'] < -$much ? 'ahead' : 'chat'))));
}

/**
 * Get up. Mid-hand, a hand that can still act is folded; one that has nothing left to decide plays to the end and the chips follow.
 * Null when done, or why not.
 */
function tables_leave(int $userid, int $id): ?string
{
    return tables_with($id, function (array &$t) use ($userid): ?string {
        tables_catch_up($t, tables_ms());
        $n = tables_chair_of($t['s'], $userid);
        if ($n < 0) {
            return 'You are not at that table.';
        }
        if ($t['status'] === 'wait') {
            return tables_cup_leave($t, $n);
        }
        if (isset($t['s']['cup'])) {
            return 'Your entry is paid and your chips are in play. If you go, you are folded round until they are gone.';
        }
        tables_stand($t, $n, 'left');
        return null;
    });
}

/** Take a player out of their chair at a cash table and pay them. */
function tables_stand(array &$t, int $n, string $why): void
{
    global $db;
    $s = &$t['s'];
    $p = $s['seats'][$n];
    $hand = $p['in'] && in_array($s['next'], ['act', 'street', 'show'], true);        // dealt into a hand that is not over
    $playing = $hand && !$p['fold'];
    if ($playing && (($p['chips'] === 0 && $p['put'] > 0) || $s['run'] || $s['next'] === 'show')) {
        $s['seats'][$n]['leaving'] = $why;                     // no more betting: the hand is theirs until it ends, and so is a pot everybody else has folded to them
        $s['step']++;
        return;
    }
    if ($playing) {
        $was = $s['turn'];
        tables_quit($s, $n);
        if ($s['turn'] !== $was) {
            tables_when($t, max($t['now'] ?? 0, tables_ms()));
        }
        if ($p['put'] > 0 && $why === 'left') {
            tables_later(function () use ($db, $p): void {
                $db->exec('UPDATE `v4_table_people` SET `walked` = `walked` + 1 WHERE `userid` = ?', [$p['id']]);
                tables_rep($p['id'], -3);
            });
        }
    }
    $chips = $s['seats'][$n]['chips'];                         // read again: folding may have given back a bet nobody matched
    $chair = $db->row("SELECT * FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cash' AND `table_id` = ?", [$p['id'], $t['id']]);
    if ($chair === null || $db->exec("DELETE FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cash' AND `table_id` = ?", [$p['id'], $t['id']]) !== 1) {
        return;
    }
    tables_pay($p['id'], $chips, tables_title($t['room']) . ', got up from the table', $chair['day']);
    $db->exec('UPDATE `v4_table_people` SET `up_at` = ?, `up_net` = ?, `up_got` = ?, `up_why` = ? WHERE `userid` = ?', [time(), $chips - (int)$chair['paid'], $chips, $why, $p['id']]);
    $s['step']++;
    tables_note($t, '', $p['name'] . ' gets up.');
    if (($p['in'] && $p['put'] > 0) || $hand) {                // the chair is empty, but it is theirs until the hand is over: so is what they put in, and their place in the record of it
        $s['seats'][$n]['chips'] = 0;
        $s['seats'][$n]['gone'] = 1;
        $s['seats'][$n]['paid_out'] = $chips;
    } else {
        $s['seats'][$n] = null;
    }
}

/** More chips from the pocket, up to the room's most, while not in a hand. */
function tables_topup(array $ir, int $id, int $amount): ?string
{
    return tables_with($id, function (array &$t) use ($ir, $amount): ?string {
        global $db;
        $userid = (int)$ir['userid'];
        $p = backroom_lock($userid, (int)$ir['level']);
        $n = tables_chair_of($t['s'], $userid);
        $r = MCC_TABLE_ROOMS[$t['room']] ?? null;
        if ($n < 0 || $r === null) {
            return 'You are not at a table where that can be done.';
        }
        $q = $t['s']['seats'][$n];
        if ($q['in'] && !$q['fold'] && $t['s']['next'] !== 'deal') {
            return 'Not in the middle of a hand. Fold it, or wait for it to end.';
        }
        if ($q['chips'] + $amount > $r['max']) {
            return 'Nobody may have brought themselves to more than ' . money_formatter($r['max']) . ' here.';
        }
        $chair = $db->row("SELECT * FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cash'", [$userid]);
        if ($chair['day'] !== $p['day']) {
            return 'It is past midnight. Get up and sit down again, and the new day&#39;s limit is yours.';
        }
        $why = backroom_stake($p, 'hold', $amount, $r['max'], 0);
        if ($why !== null) {
            return $why;
        }
        $db->exec("UPDATE `v4_table_chairs` SET `paid` = `paid` + ? WHERE `userid` = ? AND `spot` = 'cash'", [$amount, $userid]);
        $t['s']['seats'][$n]['chips'] += $amount;
        return null;
    });
}

/** Be dealt round, or back in. */
function tables_away(int $userid, int $id, bool $away): ?string
{
    return tables_with($id, function (array &$t) use ($userid, $away): ?string {
        $n = tables_chair_of($t['s'], $userid);
        if ($n < 0) {
            return 'You are not at that table.';
        }
        $p = &$t['s']['seats'][$n];
        if ((bool)$p['away'] !== $away) {
            $p['away'] = $away ? 1 : 0;
            $p['away_at'] = tables_ms();
            $p['late'] = 0;
            if (!$away && !isset($t['s']['cup'])) {
                $p['owes'] = 1;
            }
            unset($p);
            if ($t['s']['turn'] === $n) {
                tables_when($t, tables_ms());
            }
        }
        return null;
    });
}

/** Say one of the things a player can say. */
function tables_talk(int $userid, int $id, string $what): ?string
{
    return tables_with($id, function (array &$t) use ($userid, $what): ?string {
        $n = tables_chair_of($t['s'], $userid);
        $now = tables_ms();
        if ($n < 0 || !isset(MCC_TABLE_SAYS[$what])) {
            return 'You are not at that table.';
        }
        if (($t['s']['seats'][$n]['said'] ?? 0) > $now - 4000) {
            return 'Let somebody else get a word in.';
        }
        tables_say($t, $n, MCC_TABLE_SAYS[$what]);
        $t['s']['seats'][$n]['said'] = $now;
        // one of the regulars may take it to heart, once a hand
        if (in_array($what, ['needle', 'nice', 'drink', 'slow'], true) && ($t['x']['heard'] ?? 0) !== $t['s']['hand']) {
            $t['x']['heard'] = $t['s']['hand'];
            $who = array_keys(array_filter($t['s']['seats'], fn ($p): bool => $p !== null && $p['k'] === 'r' && $p['id'] < MCC_REG_EXTRA));
            if ($who) {
                $m = $who[random_int(0, count($who) - 1)];
                $r = $t['s']['seats'][$m]['id'];
                if ($what === 'needle' || $what === 'slow') {
                    $t['x']['tilt'][$m] = min(100, ($t['x']['tilt'][$m] ?? 0) + intdiv(regular($r)['temper'], 5));
                    if (regular_chance(regular($r)['temper'] * .6)) {
                        tables_say($t, $m, regular_line($r, 'tilt'));
                    }
                }
                tables_later(fn () => tables_mood($userid, $r, $what === 'nice' || $what === 'drink' ? 1 : -1));
            }
        }
        return null;
    });
}

/** How a regular feels about a player, from -10 to 10. */
function tables_mood(int $userid, int $regular, int $by): void
{
    global $db;
    $db->run('INSERT INTO `v4_table_ties` (`userid`, `regular`, `mood`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `mood` = GREATEST(-10, LEAST(10, `mood` + VALUES(`mood`)))', [$userid, $regular, $by, time()]);
}

/** Make a move. $tn is the turn the player's page was showing, so a move sent twice is made once. Null, or why not. */
function tables_move(int $userid, int $id, int $tn, string $do, int $to): ?string
{
    return tables_with($id, function (array &$t) use ($userid, $tn, $do, $to): ?string {
        $now = tables_ms();
        tables_catch_up($t, $now);
        $n = tables_chair_of($t['s'], $userid);
        if ($n < 0) {
            return 'You are not at that table.';
        }
        if ($t['s']['turn'] !== $n || $t['s']['tn'] !== $tn) {
            return 'That turn has gone.';
        }
        if (!$t['s']['seats'][$n]['in'] || $t['s']['seats'][$n]['fold']) {
            return 'You have no cards in this hand. You are dealt into the next one.';
        }
        $why = tables_act($t['s'], $n, $do, $to);
        if ($why === null) {
            $t['s']['seats'][$n]['late'] = 0;
            $t['s']['seats'][$n]['away'] = 0;
            tables_when($t, $now);
        }
        return $why;
    });
}

/** After winning without a showdown, a player may turn their cards over. */
function tables_show_hand(int $userid, int $id): ?string
{
    return tables_with($id, function (array &$t) use ($userid): ?string {
        $n = tables_chair_of($t['s'], $userid);
        if ($n < 0 || $t['s']['next'] !== 'deal' || $t['s']['end'] === null || !isset($t['x']['hole'][$n]) || isset($t['s']['show'][$n])) {
            return 'There is nothing to show.';
        }
        $t['s']['step']++;
        $t['s']['show'][$n] = $t['x']['hole'][$n];
        tables_note($t, '', $t['s']['seats'][$n]['name'] . ' turns them over.');
        return null;
    });
}

// ---- time ------------------------------------------------------------------------------------------------------------

/** Set when the next thing happens, from what it is. A regular's pause is random and says nothing about their cards. */
function tables_when(array &$t, int $now): void
{
    $s = &$t['s'];
    $s['clock'] = 0;
    if ($s['next'] === 'act') {
        $p = $s['seats'][$s['turn']];
        if ($p['k'] === 'r') {
            $wait = random_int(700, 2400);
        } elseif ($p['away']) {
            $wait = 500;
        } else {
            $people = count(array_filter($s['seats'], fn ($q): bool => $q !== null && $q['k'] === 'u' && !$q['away'] && !$q['gone']));
            $s['clock'] = MCC_TABLE_CLOCK[$people > 1 ? 0 : 1];
            $s['until'] = $now + $s['clock'];
            $wait = $s['clock'] + MCC_TABLE_GRACE;
        }
    } else {
        $wait = ['street' => $s['run'] ? 1900 : 900, 'show' => $s['run'] ? 1500 : 700, 'deal' => ($s['end']['how'] ?? '') === 'show' ? 6500 : 3500][$s['next']] ?? 0;
    }
    $t['due'] = $wait > 0 ? $now + $wait : 0;
}

/** Do whatever is due at one table. Returns whether anything was. */
function tables_tick(int $id): bool
{
    return tables_with($id, fn (array &$t): bool => tables_catch_up($t, tables_ms())) === true;
}

function tables_catch_up(array &$t, int $now): bool
{
    $did = 0;
    while ($t['due'] > 0 && $t['due'] <= $now && $t['status'] !== 'closed' && $did < MCC_TABLE_STEPS) {
        // each thing happens at the moment it was due, so an unwatched table keeps proper time however late anybody looks
        $t['now'] = $t['due'];
        tables_step($t);
        $did++;
    }
    unset($t['now']);
    return $did > 0;
}

function tables_step(array &$t): void
{
    $s = &$t['s'];
    $now = $t['now'];
    if ($t['status'] === 'wait') {
        tables_cup_begin($t);
        return;
    }
    if ($s['next'] === 'act') {
        $n = $s['turn'];
        $p = $s['seats'][$n];
        if ($p['k'] === 'r') {
            tables_regular_acts($t, $n);
        } else {
            if (!$p['away']) {
                $s['seats'][$n]['late']++;
                if ($s['seats'][$n]['late'] >= MCC_TABLE_AWAY) {
                    $s['seats'][$n]['away'] = 1;
                    $s['seats'][$n]['away_at'] = $now;
                }
            }
            tables_act($s, $n, tables_legal($s, $n)['to_call'] > 0 ? 'fold' : 'check');       // the clock never puts a player's money in
        }
    } elseif ($s['next'] === 'street') {
        tables_street($s, $t['x']);
    } elseif ($s['next'] === 'show') {
        $bb = $s['bb'];
        tables_award($s, $t['x'], isset($s['cup']) ? [0, 0] : [MCC_TABLE_RAKE[0], MCC_TABLE_RAKE[1] * $bb]);
        foreach ($s['end']['won'] as $n => $sum) {
            tables_note($t, '', $s['seats'][$n]['name'] . ' takes ' . (isset($s['cup']) ? '' : '$') . number_format($sum) . (isset($s['end']['name'][$n]) ? " with {$s['end']['name'][$n]}." : '.'));
        }
        tables_settle($t);
    } elseif ($s['next'] === 'deal') {
        isset($s['cup']) ? tables_cup_next($t) : tables_next($t);
        return;                                                // these set the time themselves
    } else {
        $t['due'] = 0;
        return;
    }
    tables_when($t, $now);
}

function tables_regular_acts(array &$t, int $n): void
{
    $s = &$t['s'];
    $id = $s['seats'][$n]['id'];
    $who = regular($id);
    $tilt = $t['x']['tilt'][$n] ?? 0;
    $m = tables_think($s, $n, $t['x']['hole'][$n], $who, $tilt);
    if (tables_act($s, $n, $m['do'], $m['to']) !== null && tables_act($s, $n, 'check') !== null) {
        tables_act($s, $n, 'fold');
    }
    $kind = '';
    if ($m['mood'] !== '' && regular_chance(45)) {
        $kind = $m['mood'];                                    // the tell
    } elseif ($m['do'] === 'fold' && regular_chance(7)) {
        $kind = 'fold';
    } elseif ($tilt > 45 && regular_chance(20)) {
        $kind = 'tilt';
    } elseif ($s['street'] === 0 && regular_chance(3)) {
        $kind = 'chat';
    }
    if ($kind !== '') {
        tables_say($t, $n, regular_line($id, $kind));
    }
}

/** Tables nobody is looking at, and the Sunday final when its hour comes. From the one-minute jobs. */
function tables_sweep(): void
{
    global $db;
    foreach ($db->all("SELECT `id` FROM `v4_tables` WHERE `status` IN ('open', 'wait') AND `due` BETWEEN 1 AND ? ORDER BY `due` LIMIT 6", [tables_ms() - 4000]) as $r) {
        tables_tick((int)$r['id']);
    }
    tables_cup_tick();
    tables_call_tick();
    tables_markers_due();
    crosstown_sweep();
    if (random_int(1, 700) === 1) {
        tables_clean();                                        // about twice a day
    }
}

/** Clear out what is old. */
function tables_clean(): void
{
    global $db;
    $old = time() - MCC_TABLE_KEEP * 86400;
    $db->exec('DELETE FROM `v4_table_hand_of` WHERE `hand` IN (SELECT `id` FROM `v4_table_hands` WHERE `at` < ?)', [$old]);
    $db->exec('DELETE FROM `v4_table_hands` WHERE `at` < ?', [$old]);
    $db->exec('DELETE FROM `v4_table_flow` WHERE `day` < ?', [date('Y-m-d', $old)]);
    $db->exec("DELETE FROM `v4_tables` WHERE `status` = 'closed' AND `made` < ?", [time() - 3 * 86400]);
    $db->exec('DELETE FROM `v4_backroom_duels` WHERE `regular` > 0 AND `until` < ?', [time() - 90 * 86400]);
}

// ---- between hands ---------------------------------------------------------------------------------------------------

/** Take a regular from their chair, and send their chips and their temper home with them. */
function tables_regular_goes(array &$t, int $n, string $say = ''): void
{
    $p = $t['s']['seats'][$n];
    $t['s']['step']++;
    tables_note($t, $p['name'], $say);
    $t['s']['seats'][$n] = null;
    if (!isset($t['s']['cup'])) {
        regular_move($p['id'], $p['chips'], (int)($t['x']['tilt'][$n] ?? 0) - (int)($t['x']['tilt0'][$n] ?? 0), time());
    }
    unset($t['x']['tilt'][$n], $t['x']['tilt0'][$n]);
}

/** Regulars take or give up chairs so that five are filled and one is always free for a player. */
function tables_fill(array &$t, int $now): void
{
    global $db;
    $s = &$t['s'];
    $people = $regs = [];
    foreach ($s['seats'] as $n => $p) {
        if ($p !== null) {
            $p['k'] === 'u' ? $people[$n] = $p['id'] : $regs[$n] = $p['id'];
        }
    }
    $want = $people ? max(0, 5 - count($people)) : 0;
    if ($people && !empty($t['x']['shut'])) {
        $want = 0;                                             // somebody here has had their fill of the regulars today
    }
    while (count($regs) > $want) {
        $n = array_rand($regs);
        tables_regular_goes($t, $n, regular($regs[$n])['key'] === '' ? '' : ($want === 0 && $people ? 'I have had enough of this.' : 'I will leave you people to it.'));
        unset($regs[$n]);
    }
    if (count($regs) >= $want) {
        return;
    }
    $tonight = regulars_tonight($t['room'], intdiv($now, 1000));
    $busy = [];
    foreach ($db->all("SELECT `state` FROM `v4_tables` WHERE `people` > 0 AND `status` = 'open' AND `room` IN ('k', 'b', 'm', 'v') AND `id` <> ? LIMIT 20", [$t['id']]) as $r) {
        foreach (tables_unpack($r['state'])['seats'] as $p) {
            if ($p !== null && $p['k'] === 'r') {
                $busy[] = $p['id'];
            }
        }
    }
    $ids = array_values($people);
    $shy = array_map('intval', array_column($db->all('SELECT DISTINCT `regular` FROM `v4_table_ties` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') AND `shy_until` > ?', [...$ids, time()]), 'regular'));
    $list = array_values(array_diff($tonight, $busy, $regs, $shy, $t['x']['broke'] ?? []));
    $purses = regulars_state($list, intdiv($now, 1000));
    $extra = MCC_REG_EXTRA;
    while (count($regs) < $want) {
        $id = array_shift($list);
        $chips = $s['bb'] * random_int(50, 100);
        if ($id === null) {
            do {
                $extra++;
            } while (in_array($extra, $regs, true));
            $id = $extra;
        } elseif ($purses[$id]['purse'] < $s['bb'] * MCC_TABLE_LEAST) {
            continue;                                          // at home, with an empty purse
        } else {
            $chips = min($chips, intdiv($purses[$id]['purse'], $s['bb']) * $s['bb']);
            regular_move($id, -$chips, 0, intdiv($now, 1000));
            $s['step']++;
        }
        $free = array_keys($s['seats'], null, true);
        $n = $free[random_int(0, count($free) - 1)];
        $s['seats'][$n] = tables_chair('r', $id, regular($id)['name'], $chips);
        $t['x']['tilt'][$n] = $t['x']['tilt0'][$n] = $purses[$id]['tilt'] ?? 0;
        $regs[$n] = $id;
    }
}

/** The next hand at a cash table: who gets up, who sits down, and the deal. */
function tables_next(array &$t): void
{
    global $db;
    $s = &$t['s'];
    $now = $t['now'];
    foreach ($s['seats'] as $n => $p) {
        if ($p === null) {
            continue;
        }
        if ($p['gone']) {
            // got up while it was on
        } elseif (isset($p['leaving']) && $p['chips'] > 0) {
            tables_stand($t, $n, $p['leaving']);
        } elseif ($p['chips'] === 0) {
            if ($p['k'] === 'u') {
                tables_stand($t, $n, 'broke');
            } else {
                $t['x']['broke'][] = $p['id'];
                tables_regular_goes($t, $n, regular_line($p['id'], 'bust'));
            }
        }
        if ($s['seats'][$n]['gone'] ?? 0) {
            $s['seats'][$n] = null;                            // and whoever got up just now: nobody is dealt to because of an empty chair
        }
    }
    $s['end'] = null;
    $s['board'] = $s['board_at'] = $s['show'] = [];
    $s['turn'] = -1;
    $t['x'] = array_diff_key($t['x'], ['deck' => 1, 'hole' => 1]);
    foreach ($s['seats'] as &$q) {
        if ($q !== null) {
            $q = ['in' => 0, 'fold' => 0, 'bet' => 0, 'put' => 0, 'did' => ''] + $q;
        }
    }
    unset($q);
    $people = $levels = [];
    foreach ($s['seats'] as $n => $p) {
        if ($p !== null && $p['k'] === 'u') {
            $people[$n] = $p['id'];
            $levels[$p['id']] = $p['level'];
        }
    }
    if ($people) {
        // whoever has been arrested, hurt or thrown out of the game since the last hand is no longer here
        foreach ($db->all('SELECT `userid`, `jail`, `hospital`, `fedjail` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($people), '?')) . ')', array_values($people)) as $u) {
            if ((int)$u['fedjail'] > 0 || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
                $n = (int)array_search((int)$u['userid'], $people, true);
                tables_stand($t, $n, (int)$u['hospital'] > 0 ? 'hurt' : 'taken');
                unset($people[$n]);
            }
        }
        // two who must not sit together, or have moved enough between them: the later to sit down gets up
        if (count($people) > 1) {
            $bySince = $people;
            uksort($bySince, fn (int $a, int $b): int => [$s['seats'][$a]['since'], $a] <=> [$s['seats'][$b]['since'], $b]);
            $stay = [];
            foreach ($bySince as $n => $id) {
                if (tables_apart($id, $stay, $levels) !== null) {
                    tables_stand($t, $n, 'apart');
                    unset($people[$n]);
                } else {
                    $stay[] = $id;
                }
            }
        }
        // the regulars have a limit too
        $net = $people ? tables_between(array_values($people)) : [];
        $t['x']['shut'] = 0;
        foreach ($people as $n => $id) {
            if (($net["0-{$id}"] ?? 0) >= tables_beat($levels[$id])) {
                if (count($people) < MCC_TABLE_DEAL) {
                    tables_stand($t, $n, 'enough');
                    unset($people[$n]);
                } else {
                    $t['x']['shut'] = 1;
                }
            }
        }
        // chairs nobody is minding
        $here = array_filter($people, fn (int $id, int $n): bool => !$s['seats'][$n]['away'], ARRAY_FILTER_USE_BOTH);
        foreach (array_diff_key($people, $here) as $n => $id) {
            if (!$here || $now - ($s['seats'][$n]['away_at'] ?? 0) > MCC_TABLE_GONE * 1000) {
                tables_stand($t, $n, 'away');
                unset($people[$n]);
            }
        }
    }
    if (!$people) {                                            // nobody left to play for: the regulars go back to their own evening
        foreach ($s['seats'] as $n => $p) {
            if ($p !== null) {
                tables_regular_goes($t, $n);
            }
        }
        $s = ['hand' => $s['hand'], 'step' => $s['step'] + 1] + tables_blank($s['sb'], $s['bb']);
        $t['x'] = [];
        $t['due'] = 0;
        if ($db->value("SELECT `id` FROM `v4_tables` WHERE `room` = ? AND `status` = 'open' AND `id` <> ? LIMIT 1", [$t['room'], $t['id']]) !== null) {
            $t['status'] = 'closed';
        }
        return;
    }
    tables_fill($t, $now);
    $who = array_keys(array_filter($s['seats'], fn ($p): bool => $p !== null && !$p['away'] && $p['chips'] > 0));
    if (count($who) < MCC_TABLE_DEAL) {
        $s['street'] = 'idle';
        $s['next'] = 'deal';
        $s['bbs'] = -1;
        $t['due'] = $now + 10000;                              // look again shortly: somebody may have sat down
        return;
    }
    tables_deal($s, $t['x'], $who, backroom_shuffle(1, 52));
    tables_when($t, $now);
}

/** A hand has ended: count it, remember it, and see what it did to people. Cash tables; a tournament keeps only the talk and the wall. */
function tables_settle(array &$t): void
{
    global $db;
    $s = &$t['s'];
    $end = $s['end'];
    $bb = $s['bb'];
    $cash = !isset($s['cup']);
    $seats = $s['seats'];
    $pot = array_sum(array_column($end['pots'], 'sum'));
    $people = array_filter($seats, fn ($p): bool => $p !== null && $p['in'] && $p['k'] === 'u');
    $regs = array_filter($seats, fn ($p): bool => $p !== null && $p['in'] && $p['k'] === 'r');
    $net = [];
    foreach ($seats as $n => $p) {
        if ($p !== null && $p['in']) {
            $net[$n] = ($end['won'][$n] ?? 0) - $p['put'];
        }
    }
    arsort($net);
    $winner = array_key_first($net);
    $loser = array_key_last($net);

    // somebody has something to say about it
    if ($pot >= 12 * $bb && $regs) {
        if (isset($regs[$loser]) && $net[$loser] <= -20 * $bb) {
            tables_say($t, $loser, regular_line($seats[$loser]['id'], regular_chance(regular($seats[$loser]['id'])['temper'] * .5) ? 'tilt' : 'lose'));
        } elseif (isset($regs[$winner]) && regular_chance(45)) {
            tables_say($t, $winner, regular_line($seats[$winner]['id'], 'win'));
        } elseif (isset($regs[$loser]) && regular_chance(35)) {
            tables_say($t, $loser, regular_line($seats[$loser]['id'], 'lose'));
        }
    }
    foreach ($regs as $n => $p) {
        $by = $net[$n] <= -15 * $bb ? (int)min(60, -$net[$n] / $bb * regular($p['id'])['temper'] / 100) : ($net[$n] > 0 ? -4 : -1);
        $t['x']['tilt'][$n] = max(0, min(100, ($t['x']['tilt'][$n] ?? 0) + $by));
    }
    tables_famous($t, $pot, $winner);
    if ($cash || $t['room'] === 'call') {
        tables_keep_hand($t, $people, $net, $pot);
    }
    if (!$cash) {
        return;
    }

    // whose money went to whom
    $flow = $odd = [];
    foreach ($end['flow'] as [$from, $to, $amount]) {
        if ($amount > 0) {
            $a = $seats[$from]['k'] === 'u' ? $seats[$from]['id'] : 0;
            $b = $seats[$to]['k'] === 'u' ? $seats[$to]['id'] : 0;
            if ($a !== $b) {
                $flow[$a][$b] = ($flow[$a][$b] ?? 0) + $amount;
                // a hand thrown away after half a stack had gone in is worth staff knowing about
                $odd[$a][$b] = $seats[$from]['fold'] && $seats[$from]['put'] * 5 >= $seats[$from]['from'] * 2 ? 1 : 0;
            }
        }
    }
    foreach ($flow as $a => $list) {
        foreach ($list as $b => $amount) {
            tables_flow($a, $b, $amount, 1, $a > 0 && $b > 0 ? $odd[$a][$b] : 0);
        }
    }
    foreach ($people as $n => $p) {
        $faced = $gave = $entered = 0;
        foreach ($s['log'] as [$street, $seat, $what]) {
            if ($seat === $n && $what !== 'blind' && $what !== 'back' && $what !== 'muck') {
                $entered = $entered || ($street === 0 && in_array($what, ['call', 'raise', 'allin'], true)) ? 1 : 0;
                if ($street > 0 && in_array($what, ['fold', 'call', 'raise', 'allin'], true)) {
                    $faced++;
                    $gave += $what === 'fold' ? 1 : 0;
                }
            }
        }
        $got = $end['won'][$n] ?? 0;
        $db->run('INSERT INTO `v4_table_people` (`userid`, `hands`, `entered`, `faced`, `gave`, `pots`, `biggest`) VALUES (?, 1, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `hands` = `hands` + 1, `entered` = `entered` + VALUES(`entered`), `faced` = `faced` + VALUES(`faced`), `gave` = `gave` + VALUES(`gave`), `pots` = `pots` + VALUES(`pots`), `biggest` = GREATEST(`biggest`, VALUES(`biggest`))',
            [$p['id'], $entered, $faced, $gave, $got > 0 ? 1 : 0, $got]);
        $rows = $values = [];
        foreach ($regs as $m => $r) {
            if ($r['id'] < MCC_REG_EXTRA) {
                $mine = 0;
                foreach ($end['flow'] as [$from, $to, $amount]) {
                    $mine += $from === $m && $to === $n ? $amount : ($from === $n && $to === $m ? -$amount : 0);
                }
                $rows[] = '(?, ?, 1, ?, ?, ?)';
                array_push($values, $p['id'], $r['id'], $mine, $mine >= 40 * $bb ? -1 : 0, time());
            }
        }
        if ($rows) {
            $db->run('INSERT INTO `v4_table_ties` (`userid`, `regular`, `hands`, `net`, `mood`, `at`) VALUES ' . implode(', ', $rows)
                . ' ON DUPLICATE KEY UPDATE `hands` = `hands` + 1, `net` = `net` + VALUES(`net`), `mood` = GREATEST(-10, `mood` + VALUES(`mood`)), `at` = VALUES(`at`)', $values);
        }
        $id = $p['id'];
        $hands = $t['x']['count'][$n] = ($t['x']['count'][$n] ?? 0) + 1;
        $loud = $got >= 150 * $bb && $bb >= 200;
        tables_later(function () use ($id, $got, $hands, $loud): void {
            if ($got > 0) {
                progress_add($id, 'pots');
            }
            if ($hands % 10 === 0) {
                tables_rep($id, 1, true);
            }
            if ($loud) {
                heat_add($id, 3, 'walked off with too much money');
            }
        });
    }
    // a regular this player has just cleaned out may ask for something to be going on with
    if (isset($people[$winner]) && !$seats[$winner]['gone'] && isset($regs[$loser]) && $s['seats'][$loser]['chips'] === 0 && $seats[$loser]['id'] < MCC_REG_EXTRA && regular_chance(50)) {
        tables_marker_ask($t, $seats[$winner]['id'], $seats[$loser]['id'], $loser);
    }
}

/** Every card of a hand with two or more players in it, for staff: cash tables and called games. $people is chair => who. */
function tables_keep_hand(array $t, array $people, array $net, int $pot): void
{
    global $db;
    if (count($people) < 2) {
        return;
    }
    $s = $t['s'];
    $seats = $s['seats'];
    $cards = [];
    foreach ($t['x']['hole'] as $n => $c) {
        $cards[] = [$seats[$n]['name'], $seats[$n]['k'] === 'u' ? $seats[$n]['id'] : 0, $c, $seats[$n]['from'], $net[$n] ?? 0];
    }
    $hand = $db->insert('v4_table_hands', ['table_id' => $t['id'], 'room' => $t['room'], 'at' => time(), 'pot' => $pot, 'data' => tables_pack(['board' => $s['board'], 'who' => $cards, 'log' => array_map(fn (array $e): array => [$e[0], $seats[$e[1]]['name'], $e[2], $e[3]], $s['log'])])]);
    foreach ($people as $p) {
        $db->insert('v4_table_hand_of', ['userid' => $p['id'], 'hand' => $hand]);
    }
}

/** The wall: hands people will talk about. Only cards that were shown go on it. */
function tables_famous(array $t, int $pot, int $winner): void
{
    global $db;
    $s = $t['s'];
    $end = $s['end'];
    $ranks = $end['rank'];
    $people = array_filter($s['seats'], fn ($p): bool => $p !== null && $p['in'] && $p['k'] === 'u');
    if (!$ranks || !array_intersect_key($people, $ranks) || !isset($ranks[$winner]) || tables_rank($s['board']) >> 20 >= 6) {
        return;
    }
    arsort($ranks);
    $top = $ranks[$winner];
    $next = 0;
    foreach ($ranks as $n => $r) {
        $next = $n !== $winner ? max($next, $r) : $next;
    }
    $hole = $s['show'][$winner] ?? [];
    $low = array_map(fn (int $c): int => $c % 13, $hole);
    sort($low);
    $kind = $top >= (8 << 20) + (14 << 16) ? 'royal' : ($top >> 20 === 8 ? 'straight' : ($next >> 20 >= 7 ? 'beat' : ($top >> 20 === 7 ? 'four' : ($next >> 20 === 6 && $pot >= 40 * $s['bb'] ? 'beat' : ($low === [1, 6] && $pot >= 20 * $s['bb'] ? 'worst' : '')))));
    if ($kind === '' && !isset($s['cup']) && $pot >= 120 * $s['bb'] && $pot > (int)$db->value("SELECT COALESCE(MAX(`pot`), 0) FROM `v4_table_famous` WHERE `kind` = 'pot' AND `room` = ? AND `at` > ?", [$t['room'], time() - 7 * 86400], 0)) {
        $kind = 'pot';
    }
    if ($kind === '') {
        return;
    }
    $who = [];
    foreach ($s['show'] as $n => $cards) {
        $who[] = [$s['seats'][$n]['name'], $s['seats'][$n]['k'], $s['seats'][$n]['id'], $cards, $end['name'][$n] ?? '', $n === $winner ? 1 : 0];
    }
    $id = $db->insert('v4_table_famous', ['at' => time(), 'room' => $t['room'], 'pot' => $pot, 'kind' => $kind, 'data' => tables_pack(['board' => $s['board'], 'who' => $who, 'cup' => isset($s['cup']) ? 1 : 0])]);
    if ($id % 40 === 0) {
        $db->exec('DELETE FROM `v4_table_famous` WHERE `id` < ?', [$id - 400]);
    }
    if (isset($people[$winner]) && ($kind === 'royal' || $kind === 'straight')) {
        $uid = $s['seats'][$winner]['id'];
        tables_later(fn () => wire_post('money', $uid, 'turned over a ' . ($kind === 'royal' ? 'royal flush' : 'straight flush') . ' in ' . lcfirst(tables_title($t['room']))));
    }
}

// ---- money lent to the regulars ----------------------------------------------------------------------------------------

function tables_marker_ask(array &$t, int $userid, int $regular, int $seat): void
{
    global $db;
    if ($db->value("SELECT 1 FROM `v4_table_markers` WHERE `userid` = ? AND (`state` = 'owed' OR (`state` = 'ask' AND `due` > ?)) LIMIT 1", [$userid, time()]) !== null) {
        return;
    }
    $db->insert('v4_table_markers', ['userid' => $userid, 'regular' => $regular, 'amount' => $t['s']['bb'] * MCC_TABLE_MARKER, 'due' => time() + 900]);
}

/** What a player has been asked for and not answered, and what is owed to them. */
function tables_markers(int $userid): array
{
    global $db;
    return $db->all("SELECT * FROM `v4_table_markers` WHERE `userid` = ? AND (`state` = 'owed' OR (`state` = 'ask' AND `due` > ?)) ORDER BY `id` DESC LIMIT 5", [$userid, time()]);
}

/** Lend it, or do not. Money lent is a stake like any other: it counts against the loss limit until it comes back. */
function tables_marker_answer(array $ir, int $id, bool $yes): ?string
{
    global $db;
    $userid = (int)$ir['userid'];
    return $db->transaction(function () use ($db, $ir, $userid, $id, $yes): ?string {
        $p = backroom_lock($userid, (int)$ir['level']);
        $m = $db->row("SELECT * FROM `v4_table_markers` WHERE `id` = ? AND `userid` = ? AND `state` = 'ask' FOR UPDATE", [$id, $userid]);
        if ($m === null || (int)$m['due'] <= time()) {
            return 'They have gone home.';
        }
        if (!$yes) {
            $db->exec("UPDATE `v4_table_markers` SET `state` = 'no' WHERE `id` = ?", [$id]);
            tables_mood($userid, (int)$m['regular'], -2);
            return null;
        }
        $why = backroom_stake($p, 'hold', (int)$m['amount'], (int)$m['amount'], 0);
        if ($why !== null) {
            return $why;
        }
        $db->exec("UPDATE `v4_table_markers` SET `state` = 'owed', `day` = ?, `due` = ? WHERE `id` = ?", [$p['day'], time() + random_int(18, 66) * 3600, $id]);
        regular_move((int)$m['regular'], (int)$m['amount'], -20, time());
        tables_mood($userid, (int)$m['regular'], 3);
        return null;
    });
}

/** Loans that have come due: most bring the money and a little over, some bring excuses. */
function tables_markers_due(): void
{
    global $db;
    foreach ($db->all("SELECT `id`, `userid` FROM `v4_table_markers` WHERE `state` = 'owed' AND `due` <= ? ORDER BY `due` LIMIT 5", [time()]) as $r) {
        $db->transaction(function () use ($db, $r): void {
            $db->row('SELECT `userid` FROM `v4_backroom_players` WHERE `userid` = ? FOR UPDATE', [(int)$r['userid']]);
            $m = $db->row("SELECT * FROM `v4_table_markers` WHERE `id` = ? AND `state` = 'owed' FOR UPDATE", [(int)$r['id']]);
            if ($m === null) {
                return;
            }
            $who = regular((int)$m['regular']);
            $good = regular_chance($who['honest']);
            $back = intdiv((int)$m['amount'] * ($good ? 100 + MCC_TABLE_INTEREST : random_int(30, 70)), 100);
            $db->exec('UPDATE `v4_table_markers` SET `state` = ?, `back` = ? WHERE `id` = ?', [$good ? 'paid' : 'short', $back, (int)$m['id']]);
            tables_pay((int)$m['userid'], $back, $who['name'] . ($good ? ' paid you back' : ' paid part of a loan'), $m['day']);
            regular_move((int)$m['regular'], -$back, 0, time());
            if (!$good) {                                      // ashamed: they will not sit with you for some days
                $db->exec('UPDATE `v4_table_ties` SET `shy_until` = ?, `mood` = GREATEST(-10, `mood` - 1) WHERE `userid` = ? AND `regular` = ?', [time() + 4 * 86400, (int)$m['userid'], (int)$m['regular']]);
            } else {
                tables_rep((int)$m['userid'], 2);
            }
            event_add((int)$m['userid'], "<a href='cardroom.php?t=name'>" . e($who['name']) . '</a>, ' . ($good ? 'debt paid: ' : 'debt part paid: ') . money_formatter($back) . ' of ' . money_formatter((int)$m['amount']) . '. ' . e($who[$good ? 'paid' : 'short'][0] ?? ''));
        });
    }
}
