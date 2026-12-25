<?php
declare(strict_types=1);

/**
 * LMCodes: tournaments at the card rooms, on top of engine/mods/Tables.php.
 *
 * THE NIGHTLY. One table, once a day for each player, whenever they like. The door is held for a moment in case somebody else
 * comes, then regulars take the empty chairs. The first two are paid.
 *
 * SUNDAY. All week a player may play heats: six sit down, the winner goes to the Sunday final, the second gets their money
 * back. On Sunday evening the winners are drawn into tables of six; the winner of each goes on until one table is left, and
 * that one is paid. Regulars fill it to six. Somebody who does not come is folded round, and may still finish in the money.
 *
 * CALLED GAMES, with a guest list and an hour, are in TablesCalls.php; this file hands them over where they differ.
 *
 * Entries are stakes under the Back Room's rules, like chips. Regulars pay for their own chairs out of their purses.
 * Chips in a tournament are only for keeping score. When the last player is out, the regulars settle the rest among themselves.
 */

/** Take a chair at the Nightly or a Sunday heat. ['table' => id] or ['why' => sentence]. */
function tables_enter(array $ir, string $room): array
{
    global $db;
    $userid = (int)$ir['userid'];
    if (!in_array($room, ['night', 'heat'], true)) {
        return ['why' => 'There is no such game.'];
    }
    $why = (int)$ir['level'] < MCC_BACK_LEVEL_FLOOR ? 'Come back at level ' . MCC_BACK_LEVEL_FLOOR . '.' : tables_door($ir);
    if ($why !== null) {
        return ['why' => $why];
    }
    $week = tables_week();
    if ($room === 'heat' && !$week['open']) {
        return ['why' => 'The heats are over for this week. New ones start on Monday.'];
    }
    $cup = $room === 'night' ? date('Y-m-d') : $week['cup'];
    $rule = $room === 'night' ? MCC_TABLE_NIGHT + ['tries' => 1] : MCC_TABLE_WEEK;
    if ($room === 'heat') {
        // one seat a week for people who share a device or an address, so that they never meet in the final
        $others = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_table_entries` WHERE `cup` = ? AND `userid` <> ? LIMIT 500', [$cup, $userid]), 'userid'));
        foreach ($others ? array_keys(accounts_shared([$userid, ...$others])) : [] as $pair) {
            if (in_array((string)$userid, explode('-', (string)$pair), true)) {
                return ['why' => 'Somebody who plays from the same device or address as you has already entered this week. One seat each house.'];
            }
        }
    }
    $wait = MCC_TABLE_NIGHT['wait'] * 1000;
    $ids = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_tables` WHERE `cup` = ? AND `room` = ? AND `status` = 'wait' AND `people` < 6 AND `due` > ? ORDER BY `id` LIMIT 5", [$cup, $room, tables_ms()]), 'id'));
    foreach ([...$ids, 0] as $id) {
        if ($id === 0) {
            [$sb, $bb] = MCC_TABLE_LEVELS[0];
            $s = tables_blank($sb, $bb);
            $s['cup'] = ['kind' => $room, 'cup' => $cup, 'pot' => 0, 'pay' => [], 'out' => [], 'level' => 0];
            $id = tables_open($room, 'wait', $s, $cup, tables_ms() + $wait);
        }
        $got = tables_with($id, function (array &$t) use ($db, $userid, $ir, $room, $cup, $rule): array {
            $level = (int)$ir['level'];
            $p = backroom_lock($userid, $level);
            if (tables_seated($userid)) {
                return ['stop' => 'You already have a chair. Get up from it first.'];
            }
            $e = $db->row('SELECT * FROM `v4_table_entries` WHERE `cup` = ? AND `userid` = ?', [$cup, $userid]);
            if ($e !== null && ((int)$e['won'] === 1 || (int)$e['tries'] >= $rule['tries'])) {
                return ['stop' => $room === 'night' ? 'You have played tonight&#39;s. There is another tomorrow.' : ((int)$e['won'] === 1 ? 'You already have your seat on Sunday.' : 'You have played your heats for this week.')];
            }
            $free = array_keys($t['s']['seats'], null, true);
            $here = array_column(array_filter($t['s']['seats']), 'id');
            if ($t['status'] !== 'wait' || !$free) {
                return ['why' => 'That table filled up. Try again.'];
            }
            foreach (array_keys(accounts_shared([$userid, ...$here])) as $pair) {
                if (in_array((string)$userid, explode('-', (string)$pair), true)) {
                    return ['next' => true];
                }
            }
            $why = backroom_stake($p, 'hold', $rule['fee'], $rule['fee']);
            if ($why !== null) {
                return ['stop' => $why];
            }
            $db->run('INSERT INTO `v4_table_entries` (`cup`, `userid`, `tries`, `day`) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE `tries` = `tries` + 1, `day` = VALUES(`day`)', [$cup, $userid, $p['day']]);
            $db->insert('v4_table_chairs', ['userid' => $userid, 'spot' => 'cup', 'table_id' => $t['id'], 'day' => $p['day'], 'paid' => $rule['fee'], 'at' => time()]);
            $n = $free[random_int(0, count($free) - 1)];
            $t['s']['seats'][$n] = ['since' => time()] + tables_seat_for($userid, MCC_TABLE_CHIPS);
            tables_note($t, '', $t['s']['seats'][$n]['name'] . ' takes a chair.');
            return ['table' => $t['id']];
        });
        if (isset($got['table'])) {
            return $got;
        }
        if (isset($got['stop'])) {
            return ['why' => $got['stop']];
        }
    }
    return ['why' => $got['why'] ?? 'No chair could be found. Try again.'];
}

/** Get up before the first hand: the entry comes back and the try is not used. */
function tables_cup_leave(array &$t, int $n): ?string
{
    global $db;
    $id = $t['s']['seats'][$n]['id'];
    $chair = $db->row("SELECT * FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cup' AND `table_id` = ?", [$id, $t['id']]);
    if ($chair === null || $db->exec("DELETE FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cup' AND `table_id` = ?", [$id, $t['id']]) !== 1) {
        return 'You are not at that table.';
    }
    tables_pay($id, (int)$chair['paid'], tables_title($t['room']) . ', entry given back', $chair['day']);
    $db->exec('UPDATE `v4_table_entries` SET `tries` = `tries` - 1 WHERE `cup` = ? AND `userid` = ? AND `tries` > 0', [$t['cup'], $id]);
    $t['s']['seats'][$n] = null;
    if ($t['room'] === 'call') {                               // the table stands until its hour, whoever is at it
        $db->exec('UPDATE `v4_table_guests` SET `paid` = 0 WHERE `game` = ? AND `userid` = ?', [$t['s']['cup']['game'], $id]);
        return null;
    }
    if (!array_filter($t['s']['seats'])) {
        $t['status'] = 'closed';
        $t['due'] = 0;
    }
    return null;
}

/** Fill the empty chairs with regulars who can pay, and house players if there are not enough. */
function tables_cup_fill(array &$t, int $fee, int $now, array $not = []): void
{
    $s = &$t['s'];
    $all = array_keys(regulars());
    usort($all, fn (int $a, int $b): int => crc32("{$t['id']}-{$a}") <=> crc32("{$t['id']}-{$b}"));
    $here = [...$not, ...array_column(array_filter($s['seats'], fn ($p): bool => $p !== null && $p['k'] === 'r'), 'id')];
    $purses = regulars_state($all, $now);
    $extra = MCC_REG_EXTRA;
    foreach ($s['seats'] as $n => $p) {
        if ($p !== null) {
            continue;
        }
        do {
            $id = array_shift($all) ?? ++$extra;
        } while (in_array($id, $here, true) || ($id < MCC_REG_EXTRA && $purses[$id]['purse'] < $fee));
        $here[] = $id;
        regular_move($id, -$fee, 0, $now);
        $s['seats'][$n] = tables_chair('r', $id, regular($id)['name'], MCC_TABLE_CHIPS);
        $t['x']['tilt'][$n] = 0;
    }
}

/** The door closes: fill the table and deal the first hand. */
function tables_cup_begin(array &$t): void
{
    if ($t['room'] === 'call') {
        tables_call_begin($t);
        return;
    }
    $s = &$t['s'];
    $now = $t['now'];
    if (!array_filter($s['seats'])) {
        $t['status'] = 'closed';
        $t['due'] = 0;
        return;
    }
    $rule = $t['room'] === 'night' ? MCC_TABLE_NIGHT : MCC_TABLE_WEEK;
    tables_cup_fill($t, $rule['fee'], intdiv($now, 1000));
    $t['status'] = 'open';
    $s['cup']['pot'] = intdiv($rule['fee'] * MCC_TABLE_SEATS * (100 - MCC_TABLE_HOUSE), 100);
    $s['cup']['pay'] = $t['room'] === 'night' ? tables_shares($s['cup']['pot'], $rule['pay']) : [0, $rule['fee']];
    $s['began'] = $now;
    $s['next'] = 'deal';
    foreach ($s['seats'] as $p) {
        if ($p['k'] === 'u') {
            tables_greet($t, $p['id']);
            break;
        }
    }
    $t['due'] = $now + 3000;
}

/** A pot split by percent, whole dollars, the crumbs to the winner. */
function tables_shares(int $pot, array $percent): array
{
    $out = array_map(fn (int $p): int => intdiv($pot * $p, 100), $percent);
    $out[0] += $pot - array_sum($out);
    return $out;
}

/** Between hands in a tournament: who is out, the blinds, the deal, and the end. */
function tables_cup_next(array &$t): void
{
    $s = &$t['s'];
    $now = $t['now'];
    $left = array_filter($s['seats']);
    $bust = array_filter($left, fn (array $p): bool => $p['chips'] === 0);
    uasort($bust, fn (array $a, array $b): int => $a['from'] <=> $b['from']);          // out in the same hand: whoever started it with more finishes higher
    $place = count($left);
    foreach ($bust as $n => $p) {
        if ($place === 1) {
            break;
        }
        if ($p['k'] === 'r') {
            tables_note($t, $p['name'], regular_line($p['id'], 'bust'));
        }
        tables_cup_out($t, $n, $place--);
    }
    $s['end'] = null;
    $s['board'] = $s['board_at'] = $s['show'] = [];
    if ($t['room'] === 'call' && tables_call_over($s)) {
        tables_call_end($t);
        return;
    }
    $people = array_filter($s['seats'], fn ($p): bool => $p !== null && $p['k'] === 'u');
    if ($place > 1 && !$people) {
        // nobody left to watch: the regulars finish it themselves, by the chips in front of them
        while ($place > 1) {
            $rest = array_filter($s['seats']);
            $pick = random_int(1, array_sum(array_map(fn (array $p): int => intdiv(100000, $p['chips'] + 1) + 1, $rest)));
            foreach ($rest as $n => $p) {
                $pick -= intdiv(100000, $p['chips'] + 1) + 1;
                if ($pick <= 0) {
                    tables_cup_out($t, $n, $place--);
                    break;
                }
            }
        }
    }
    if ($place <= 1) {
        $n = array_key_first(array_filter($s['seats']));
        if ($n !== null) {
            tables_cup_out($t, $n, 1);
        }
        $s['next'] = '';
        $s['street'] = 'idle';
        $s['turn'] = -1;
        $s['step']++;
        $t['status'] = 'closed';
        $t['due'] = 0;
        if ($t['room'] === 'final') {
            tables_cup_round($t);
        }
        return;
    }
    $level = max(0, min(count(MCC_TABLE_LEVELS) - 1, intdiv($now - $s['began'], MCC_TABLE_EVERY * 1000)));
    if ($level > $s['cup']['level']) {
        tables_note($t, '', 'The blinds go up to ' . MCC_TABLE_LEVELS[$level][0] . ' and ' . MCC_TABLE_LEVELS[$level][1] . '.');
    }
    $s['cup']['level'] = $level;
    [$s['sb'], $s['bb']] = MCC_TABLE_LEVELS[$level];
    foreach ($s['seats'] as &$p) {
        if ($p !== null) {
            $p['owes'] = 0;                                    // nobody joins a tournament late
        }
    }
    unset($p);
    tables_deal($s, $t['x'], array_keys(array_filter($s['seats'])), backroom_shuffle(1, 52));
    tables_when($t, $now);
}

/** Somebody has finished in $place: pay them, and write it down. */
function tables_cup_out(array &$t, int $n, int $place): void
{
    global $db;
    if ($t['room'] === 'call') {
        tables_call_out($t, $n);
        return;
    }
    $s = &$t['s'];
    $p = $s['seats'][$n];
    $c = $s['cup'];
    $s['seats'][$n] = null;
    $s['step']++;
    unset($t['x']['tilt'][$n]);
    $prize = $c['pay'][$place - 1] ?? 0;
    $s['cup']['out'][] = [$p['name'], $p['k'], $p['id'], $place, $prize];
    if ($place > 1) {
        tables_note($t, '', "{$p['name']} goes out " . [2 => 'second', 3 => 'third', 4 => 'fourth', 5 => 'fifth', 6 => 'sixth'][$place] . '.');
    }
    if ($p['k'] === 'r') {
        regular_move($p['id'], $prize, $place === 1 ? -20 : 5, time());
        return;
    }
    $id = $p['id'];
    $spot = $t['room'] === 'final' ? 'final' : 'cup';
    $chair = $db->row('SELECT * FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = ? AND `table_id` = ?', [$id, $spot, $t['id']]);
    if ($chair === null || $db->exec('DELETE FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = ? AND `table_id` = ?', [$id, $spot, $t['id']]) !== 1) {
        return;
    }
    $title = tables_title($t['room']);
    $words = [1 => 'first', 2 => 'second', 3 => 'third', 4 => 'fourth', 5 => 'fifth', 6 => 'sixth'][$place];
    tables_pay($id, $prize, "{$title}, {$words}", $chair['day']);
    $db->exec('UPDATE `v4_table_entries` SET `won` = GREATEST(`won`, ?), `place` = ?, `prize` = `prize` + ? WHERE `cup` = ? AND `userid` = ?', [$t['room'] === 'heat' && $place === 1 ? 1 : 0, $place, $prize, $t['cup'], $id]);
    if ($t['room'] === 'heat' && $place === 1) {
        $week = tables_week((int)strtotime($chair['day'] . ' 12:00:00'));
        $db->run("INSERT IGNORE INTO `v4_table_cups` (`cup`, `starts`, `alive`) VALUES (?, ?, '[]')", [$t['cup'], $week['starts']]);
        event_add($id, "You won your heat. Your chair in <a href='cardroom.php?t=cups'>the Sunday Final</a> is kept for " . date('l j F, H:i', $week['starts']) . '.');
    } elseif ($t['room'] === 'final' && (int)$s['cup']['last'] === 0) {
        event_add($id, $place === 1 ? 'You won your table in the Sunday Final. The next one is being laid.' : "You went out {$words} at your table in the Sunday Final. Only the last table is paid.");
    } elseif ($t['room'] === 'final') {
        event_add($id, "You finished {$words} in the Sunday Final" . ($prize > 0 ? ' and won ' . money_formatter($prize) : '') . '.');
    }
    $room = $t['room'];
    $last = (int)($s['cup']['last'] ?? 0);
    $gain = $room === 'night' ? [1 => 12, 2 => 5][$place] ?? 1 : ($room === 'heat' ? [1 => 15, 2 => 5][$place] ?? 1 : ($last ? [1 => 80, 2 => 40, 3 => 25][$place] ?? 15 : 10));
    tables_later(function () use ($db, $id, $room, $place, $last, $prize, $gain): void {
        tables_rep($id, $gain);
        if ($place === 1 && ($room === 'night' || $last)) {
            $db->exec('UPDATE `v4_table_people` SET `' . ($room === 'night' ? 'nights' : 'cups') . '` = `' . ($room === 'night' ? 'nights' : 'cups') . '` + 1 WHERE `userid` = ?', [$id]);
            progress_add($id, 'tourneys');
        }
        if ($place === 1 && $last) {
            wire_post('money', $id, 'won the Sunday Final at the card rooms, and ' . money_formatter($prize) . ' with it');
        }
    });
}

// ---- Sunday ----------------------------------------------------------------------------------------------------------

/** Start a final whose hour has come, once every heat still being played is over. */
function tables_cup_tick(?int $now = null): void
{
    global $db;
    $now ??= time();
    $c = $db->row("SELECT `cup` FROM `v4_table_cups` WHERE `state` = 'heats' AND `starts` <= ? ORDER BY `starts` LIMIT 1", [$now]);
    if ($c === null || $db->value("SELECT 1 FROM `v4_tables` WHERE `cup` = ? AND `status` <> 'closed' LIMIT 1", [$c['cup']]) !== null) {
        return;
    }
    $db->transaction(function () use ($db, $c): void {
        if ($db->exec("UPDATE `v4_table_cups` SET `state` = 'final' WHERE `cup` = ? AND `state` = 'heats'", [$c['cup']]) !== 1) {
            return;
        }
        $list = [];
        foreach ($db->all('SELECT `userid`, `day` FROM `v4_table_entries` WHERE `cup` = ? AND `won` = 1 ORDER BY `userid`', [$c['cup']]) as $r) {
            $list[] = ['u', (int)$r['userid'], $r['day']];
        }
        tables_cup_lay($c['cup'], 1, $list);
    });
}

/** Lay the tables for a round of the final: a draw, nobody beside an account they share a device with. $list is [kind, id, day] for each. */
function tables_cup_lay(string $cup, int $round, array $list): void
{
    global $db;
    for ($i = count($list) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
    }
    $shared = accounts_shared(array_column(array_filter($list, fn (array $p): bool => $p[0] === 'u'), 1));
    $tables = array_fill(0, max(1, (int)ceil(count($list) / MCC_TABLE_SEATS)), []);
    foreach ($list as $p) {
        $best = null;
        foreach ($tables as $k => $who) {
            $ok = count($who) < MCC_TABLE_SEATS;
            foreach ($who as $q) {
                $ok = $ok && !($p[0] === 'u' && $q[0] === 'u' && isset($shared[min($p[1], $q[1]) . '-' . max($p[1], $q[1])]));
            }
            if ($ok && ($best === null || count($who) < count($tables[$best]))) {
                $best = $k;
            }
        }
        if ($best === null && $round > 1 && count($list) <= MCC_TABLE_SEATS) {
            // the last table, and somebody there turned out to share a device with them after both had won their seats
            tables_pay($p[1], MCC_TABLE_WEEK['fee'], 'The Sunday Final, entry given back', $p[2]);
            event_add($p[1], 'The house will not deal you in at the last table of the Sunday Final: somebody there plays from the same place as you. Your entry is back in your pocket.');
            continue;
        }
        $best ??= array_push($tables, []) - 1;
        $tables[$best][] = $p;
    }
    $seat = intdiv(MCC_TABLE_WEEK['fee'] * MCC_TABLE_SEATS * (100 - MCC_TABLE_HOUSE), 100) - MCC_TABLE_WEEK['fee'];       // what each heat sends on to the final
    $pot = $round === 1 ? 0 : (int)$db->value('SELECT `prize` FROM `v4_table_cups` WHERE `cup` = ?', [$cup]);
    $now = tables_ms();
    $laid = $used = [];
    foreach ($tables as $who) {
        [$sb, $bb] = MCC_TABLE_LEVELS[0];
        $s = tables_blank($sb, $bb);
        $s['next'] = 'deal';
        $s['began'] = $now + 60000;
        $s['cup'] = ['kind' => 'final', 'cup' => $cup, 'pot' => 0, 'pay' => [], 'out' => [], 'level' => 0, 'last' => count($tables) === 1 ? 1 : 0, 'round' => $round];
        $t = ['id' => tables_open('final', 'open', $s, $cup, $now + 60000), 'step' => 1, 'due' => $now + 60000, 'people' => 0, 'room' => 'final', 'status' => 'open', 'cup' => $cup, 's' => $s, 'x' => []];
        $was = $t;
        foreach ($who as $n => [$k, $id, $day]) {
            $t['s']['seats'][$n] = $k === 'u' ? ['since' => time()] + tables_seat_for($id, MCC_TABLE_CHIPS) : tables_chair('r', $id, regular($id)['name'], MCC_TABLE_CHIPS);
            if ($k === 'u') {
                $db->run("INSERT INTO `v4_table_chairs` (`userid`, `spot`, `table_id`, `day`, `paid`, `at`) VALUES (?, 'final', ?, ?, 0, ?) ON DUPLICATE KEY UPDATE `table_id` = VALUES(`table_id`), `day` = VALUES(`day`)", [$id, $t['id'], $day, time()]);
                event_add($id, ($round === 1 ? 'The Sunday Final is about to be dealt' : 'The next table of the Sunday Final is laid') . ", and your chair is warm. <a href='cardroom.php?table={$t['id']}'>Sit down</a>");
            }
        }
        if ($round === 1) {
            tables_cup_fill($t, 0, time(), $used);
            $used = [...$used, ...array_column(array_filter($t['s']['seats'], fn ($q): bool => $q['k'] === 'r'), 'id')];
            $pot += $seat * MCC_TABLE_SEATS;
        }
        $laid[] = [$t, $was];
    }
    foreach ($laid as [$t, $was]) {
        $t['s']['cup']['pot'] = $pot;
        $t['s']['cup']['pay'] = $t['s']['cup']['last'] ? tables_shares($pot, MCC_TABLE_WEEK['pay']) : [];
        tables_save($t, $was);
    }
    $db->exec("UPDATE `v4_table_cups` SET `round` = ?, `prize` = ?, `alive` = '[]' WHERE `cup` = ?", [$round, $pot, $cup]);
}

/** A table of the final is finished: note its winner, and when it was the last of its round, lay the next or crown somebody. */
function tables_cup_round(array $t): void
{
    global $db;
    $c = $t['s']['cup'];
    $won = array_values(array_filter($c['out'], fn (array $o): bool => $o[3] === 1))[0];
    if ((int)$c['last'] === 1) {
        $db->exec("UPDATE `v4_table_cups` SET `state` = 'done', `winner` = ?, `winner_id` = ?, `prize` = ? WHERE `cup` = ?", [$won[0], $won[1] === 'u' ? $won[2] : -$won[2], $won[4], $t['cup']]);
        if ($won[1] === 'r') {
            tables_later(fn () => wire_post('money', 0, $won[0] . ' won the Sunday Final at the card rooms.'));
        }
        return;
    }
    $row = $db->row('SELECT * FROM `v4_table_cups` WHERE `cup` = ? FOR UPDATE', [$t['cup']]);
    $alive = tables_unpack($row['alive']);
    $day = $won[1] === 'u' ? (string)$db->value('SELECT `day` FROM `v4_table_entries` WHERE `cup` = ? AND `userid` = ?', [$t['cup'], $won[2]]) : '';
    $alive[] = [$won[1], $won[2], $day];
    $db->exec('UPDATE `v4_table_cups` SET `alive` = ? WHERE `cup` = ?', [tables_pack($alive), $t['cup']]);
    // this table is only marked closed when the caller saves it, so it does not count itself. Another that is ending at this moment
    // is waited for: an ordinary look would call it open, it would say the same of us, and nobody would lay the next round
    if ($db->value("SELECT 1 FROM `v4_tables` WHERE `cup` = ? AND `room` = 'final' AND `status` = 'open' AND `id` <> ? LIMIT 1 FOR UPDATE", [$t['cup'], $t['id']]) === null) {
        tables_cup_lay($t['cup'], (int)$row['round'] + 1, $alive);
    }
}
