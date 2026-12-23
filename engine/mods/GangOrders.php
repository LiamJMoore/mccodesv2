<?php
declare(strict_types=1);

/**
 * LMCodes: orders inside a gang, and the slate behind its bar.
 *
 * AN ORDER is something the game counts already (engine/Progress.php), asked of one member or of everybody, by whoever may pay out of
 * the vault. What it pays is taken from the vault the moment it is set, under the daily limit of the rank that sets it (gang_spend()),
 * so a promise is always good; what nobody earns goes back. Counting starts when it is set: order_in.base is where each one's
 * counter stood. Whoever has done it takes the money themselves; when the time is up, or they are out of the gang, whoever did it and never
 * came is paid anyway.
 *
 * THE SLATE is one small thing a day for each member, chalked up when they first come in. It pays the vault MCC_SLATE_PAY percent of a day's
 * work: about $60 a day at level 5, $370 at level 20, $2,800 at level 50. Nobody has to be a leader, or present, for there to be one.
 */
const MCC_ORDER_LIVE = 6;                  // orders a gang can have out at once
const MCC_ORDER_DAYS = [1, 3, 7];
const MCC_ORDER_PLACES = 10;               // how many can be paid for an order to everybody
/** What can be asked for: counter => [what is said, least, most]. */
const MCC_ORDER_STATS = [
    'crimes' => ['pull off %s crimes', 5, 1000], 'capers' => ['do %s crimes properly', 2, 200], 'heists' => ['pull off %s heists', 1, 30], 'gym' => ['train %s times', 20, 2000], 'missions' => ['finish %s missions', 1, 40],
    'fights_won' => ['win %s fights', 1, 200], 'bounties' => ['collect %s bounties', 1, 30], 'encounters' => ['have %s encounters on the streets', 3, 200], 'chases' => ['win %s chases', 1, 30], 'crafted' => ['make %s things', 1, 100],
    'cars_stolen' => ['steal %s cars', 1, 60], 'barrels' => ['sell %s barrels', 1, 100], 'errands' => ['run %s errands', 1, 60], 'cases' => ['crack %s cases', 1, 20], 'boss_damage' => ['do %s damage to the Most Wanted', 100, 1000000],
    'hunts' => ['bring in %s fugitives', 1, 20], 'daily' => ['collect %s daily rewards', 1, 7],
];
const MCC_ORDER_WORDS = ['Because I asked.', 'I would not ask if it did not matter.', 'You will see why on Friday.', 'Quietly.', 'Loudly. I want them to hear it across the river.', 'And be back for supper.', 'Whoever does it, I will not forget it.', 'Think of it as a favour to the house.'];
const MCC_SLATE_PAY = .7;

/** "pull off 40 crimes", with "1 crime" where it is one. */
function order_text(string $stat, int $n): string
{
    $text = sprintf(MCC_ORDER_STATS[$stat][0] ?? 'do %s of something', number_format($n));
    return $n === 1 ? (string)preg_replace(['/ies$/', '/s$/'], ['y', ''], $text) : $text;
}

/** Set an order. $who is a member, or 0 for everybody; $money is for each of them. */
function order_set(int $gang, int $by, int $who, string $stat, int $target, int $money, int $places, int $days, int $words): array
{
    global $db;
    $r = gang_act($gang, $by, 'vault', function (array $g, array $people, array $gangs, array $powers) use ($db, $gang, $by, $who, $stat, $target, $money, $places, $days, $words) {
        if (!isset(MCC_ORDER_STATS[$stat]) || !in_array($days, MCC_ORDER_DAYS, true) || !isset(MCC_ORDER_WORDS[$words])) {
            gang_refuse('Say what is to be done, and by when.');
        }
        [, $least, $most] = MCC_ORDER_STATS[$stat];
        if ($target < $least || $target > $most) {
            gang_refuse('Ask for between ' . number_format($least) . ' and ' . number_format($most) . ' of those.');
        }
        if ($money < 0 || $money > MCC_GANG_MAX) {
            gang_refuse('A reward is a plain whole number, or nothing.');
        }
        if ($who > 0 && ((int)($people[$who]['gang'] ?? 0) !== $gang || resident_named($people[$who]['username']))) {
            gang_refuse('They are not somebody you can ask.');
        }
        $places = $who > 0 ? 1 : $places;
        if ($places < 1 || $places > MCC_ORDER_PLACES) {
            gang_refuse('Between 1 and ' . MCC_ORDER_PLACES . ' people can be paid for one order.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_gang_orders` WHERE `gang` = ? AND `live` = 1', [$gang], 0) >= MCC_ORDER_LIVE) {
            gang_refuse(MCC_ORDER_LIVE . ' orders at once are plenty. Wait for one of them, or call it off.');
        }
        $total = $money * $places;
        $what = order_text($stat, $target);
        $to = $who > 0 ? gang_player_link($who, $people[$who]['username']) : 'everybody';
        if ($total > 0) {
            gang_spend($gang, $by, $powers, $total, 0);
            vault_why('order', $by, $who);
            if (!vault_take($gang, $total)) {
                gang_refuse('That is ' . money_formatter($total) . ' put aside, and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '.');
            }
        }
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . " asked {$to} to {$what}" . ($money > 0 ? ', for ' . money_formatter($money) . ($places > 1 ? " each, the first {$places}" : '') : '') . '.');
        $until = time() + $days * 86400;
        $id = $db->insert('v4_gang_orders', ['gang' => $gang, 'by' => $by, 'who' => $who, 'stat' => $stat, 'target' => $target, 'money' => $money, 'places' => $places, 'words' => $words, 'made' => time(), 'until' => $until]);
        $db->run('INSERT INTO `v4_gang_order_in` (`order`, `gang`, `userid`, `base`) SELECT ?, `u`.`gang`, `u`.`userid`, COALESCE(`p`.`amount`, 0) FROM `users` AS `u` LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = `u`.`userid` AND `p`.`stat` = ? WHERE `u`.`gang` = ? AND `u`.`user_level` > 0' . ($who > 0 ? ' AND `u`.`userid` = ?' : ''),
            $who > 0 ? [$id, $stat, $gang, $who] : [$id, $stat, $gang]);
        house_book($until);
        return ['id' => $id, 'what' => $what, 'total' => $total, 'name' => $people[$who]['username'] ?? '', 'by_name' => $people[$by]['username'], 'until' => $until];
    }, $who > 0 ? [$who] : []);
    if ($r['ok']) {
        $line = gang_player_link($by, $r['by_name']) . ' asks you to ' . $r['what'] . ' by ' . date('l, H:i', $r['until']) . ($money > 0 ? ', for ' . money_formatter($money) : '') . ". <a href='yourgang.php?action=orders'>Orders</a>.";
        if ($who > 0) {
            if ($who !== $by) {
                event_add($who, $line);
            }
        } else {
            chat_notice("g{$gang}", 'An order for everybody: ' . $r['what'] . ($money > 0 ? ', for ' . money_formatter($money) . ' each' : '') . '.', 'orders');
        }
    }
    return $r;
}

/** The orders of a gang that are out, with where this member is with each: 'base' and 'done' (null if it is not for them) and 'have'. */
function orders_out(int $gang, int $me): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `o`.*, `i`.`base`, `i`.`done`, COALESCE(`p`.`amount`, 0) AS `now`, `b`.`username` AS `by_name`, `w`.`username` AS `who_name` FROM `v4_gang_orders` AS `o` LEFT JOIN `v4_gang_order_in` AS `i` ON `i`.`order` = `o`.`id` AND `i`.`userid` = ?
            LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = ? AND `p`.`stat` = `o`.`stat` LEFT JOIN `users` AS `b` ON `b`.`userid` = `o`.`by` LEFT JOIN `users` AS `w` ON `w`.`userid` = `o`.`who` AND `o`.`who` > 0 WHERE `o`.`gang` = ? AND `o`.`live` = 1 ORDER BY `o`.`until`', [$me, $me, $gang]) as $o) {
        $out[] = $o + ['have' => $o['base'] === null ? 0 : max(0, min((int)$o['target'], (int)$o['now'] - (int)$o['base']))];
    }
    return $out;
}

/** Who has done which: order => [names]. For the orders in $ids. */
function orders_who(array $ids): array
{
    global $db;
    $out = [];
    if ($ids) {
        foreach ($db->all('SELECT `i`.`order`, `u`.`userid`, `u`.`username` FROM `v4_gang_order_in` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`userid` WHERE `i`.`done` > 0 AND `i`.`order` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') ORDER BY `i`.`done` LIMIT 200', $ids) as $r) {
            $out[(int)$r['order']][] = ['id' => (int)$r['userid'], 'name' => $r['username']];
        }
    }
    return $out;
}

/** The ones that are over, newest first. */
function orders_past(int $gang, int $limit = 12): array
{
    global $db;
    return $db->all('SELECT `o`.*, `b`.`username` AS `by_name`, `w`.`username` AS `who_name` FROM `v4_gang_orders` AS `o` LEFT JOIN `users` AS `b` ON `b`.`userid` = `o`.`by` LEFT JOIN `users` AS `w` ON `w`.`userid` = `o`.`who` AND `o`.`who` > 0 WHERE `o`.`gang` = ? AND `o`.`live` IS NULL ORDER BY `o`.`id` DESC LIMIT ' . $limit, [$gang]);
}

/** Pay one member for an order. Both locked, and the order with them. */
function order_pay(int $gang, array &$o, int $who, string $name): void
{
    global $db;
    $db->exec('UPDATE `v4_gang_order_in` SET `done` = ? WHERE `order` = ? AND `userid` = ? AND `done` = 0', [time(), (int)$o['id'], $who]);
    $db->exec('UPDATE `v4_gang_orders` SET `paid` = `paid` + 1 WHERE `id` = ?', [(int)$o['id']]);
    $o['paid'] = (int)$o['paid'] + 1;
    wallet_give($who, 'money', (int)$o['money']);
    $what = order_text($o['stat'], (int)$o['target']);
    house_note($gang, 'order', $who, $name, (int)$o['money'], $what);
    gang_log($gang, gang_player_link($who, $name) . " did as they were asked: {$what}." . ((int)$o['money'] > 0 ? ' ' . money_formatter((int)$o['money']) . ' of what was put aside is theirs.' : ''));
}

/** It is over: what nobody earned goes back in the vault. */
function order_end(int $gang, array $o): int
{
    global $db;
    $back = (int)$o['money'] * max(0, (int)$o['places'] - (int)$o['paid']);
    $db->exec('UPDATE `v4_gang_orders` SET `live` = NULL, `ended` = ? WHERE `id` = ? AND `live` = 1', [time(), (int)$o['id']]);
    if ($back > 0) {
        vault_why('order', (int)$o['by'], (int)$o['who']);
        vault_give($gang, $back);
    }
    return $back;
}

/** "I have done it." */
function order_done(int $gang, int $me, int $id): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me, $id) {
        $o = $db->row('SELECT * FROM `v4_gang_orders` WHERE `id` = ? AND `gang` = ? AND `live` = 1 FOR UPDATE', [$id, $gang]) ?? gang_refuse('That one is over.');
        $i = $db->row('SELECT * FROM `v4_gang_order_in` WHERE `order` = ? AND `userid` = ? FOR UPDATE', [$id, $me]) ?? gang_refuse('That was not asked of you.');
        if ((int)$i['done'] > 0) {
            gang_refuse('You have done it, and been paid.');
        }
        $have = progress_get($me, $o['stat']) - (int)$i['base'];
        if ($have < (int)$o['target']) {
            gang_refuse('Not yet: ' . number_format(max(0, $have)) . ' of ' . number_format((int)$o['target']) . '.');
        }
        gang_check_room((int)$people[$me]['money'], (int)$o['money'], 'You');
        order_pay($gang, $o, $me, $people[$me]['username']);
        if ((int)$o['paid'] >= (int)$o['places'] || $db->value('SELECT 1 FROM `v4_gang_order_in` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`userid` AND `u`.`gang` = ? WHERE `i`.`order` = ? AND `i`.`done` = 0 LIMIT 1', [$gang, $id]) === null) {
            order_end($gang, $o);
        }
        return ['money' => (int)$o['money'], 'by' => (int)$o['by'], 'name' => $people[$me]['username'], 'what' => order_text($o['stat'], (int)$o['target'])];
    });
    if ($r['ok'] && $r['by'] !== $me) {
        event_add($r['by'], gang_player_link($me, $r['name']) . " did what you asked: {$r['what']}. <a href='yourgang.php?action=orders'>Orders</a>.");
    }
    return $r;
}

/** Close an order, by the clock or by somebody's word: whoever has done it and not said so is paid first. Everybody in it is locked before the gang. */
function order_settle(int $gang, int $id, ?callable $may): array
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_gang_order_in` WHERE `order` = ? AND `done` = 0', [$id]), 'userid'));
    return $db->transaction(function () use ($db, $gang, $id, $may, $ids): array {
        $people = gang_lock('SELECT `userid`, `username`, `gang`, `money` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $ids ?: [0]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $o = $db->row('SELECT * FROM `v4_gang_orders` WHERE `id` = ? AND `gang` = ? AND `live` = 1 FOR UPDATE', [$id, $gang]);
        if ($g === null || $o === null) {
            throw new DomainException('That one is over.');
        }
        if ($may !== null) {
            $may($g, $o);
        }
        $paid = [];
        foreach ($db->all('SELECT `i`.`userid`, `i`.`base`, COALESCE(`p`.`amount`, 0) AS `now` FROM `v4_gang_order_in` AS `i` LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = `i`.`userid` AND `p`.`stat` = ? WHERE `i`.`order` = ? AND `i`.`done` = 0 ORDER BY `i`.`userid`', [$o['stat'], $id]) as $i) {
            $u = $people[(int)$i['userid']] ?? null;
            if ($u !== null && (int)$u['gang'] === $gang && (int)$i['now'] - (int)$i['base'] >= (int)$o['target'] && (int)$o['paid'] < (int)$o['places'] && (int)$u['money'] + (int)$o['money'] <= MCC_GANG_MAX) {
                order_pay($gang, $o, (int)$u['userid'], $u['username']);
                $paid[] = (int)$u['userid'];
            }
        }
        $back = order_end($gang, $o);
        if ($back > 0) {
            gang_log($gang, 'An order is over (' . order_text($o['stat'], (int)$o['target']) . '). ' . money_formatter($back) . ' that nobody earned went back in the vault.');
        }
        return ['ok' => true, 'back' => $back, 'paid' => $paid, 'money' => (int)$o['money'], 'what' => order_text($o['stat'], (int)$o['target'])];
    });
}

/** Somebody is on their way out of the gang: what they have done and not said so is paid first. Called by house_left(), with them and the gang locked. */
function orders_left(int $gang, int $who): void
{
    global $db;
    $u = $db->row('SELECT `username`, `money` FROM `users` WHERE `userid` = ?', [$who]);
    foreach ($db->all('SELECT `o`.* FROM `v4_gang_orders` AS `o` INNER JOIN `v4_gang_order_in` AS `i` ON `i`.`order` = `o`.`id` AND `i`.`userid` = ? AND `i`.`done` = 0 INNER JOIN `v3_progress` AS `p` ON `p`.`userid` = `i`.`userid` AND `p`.`stat` = `o`.`stat`
            WHERE `o`.`gang` = ? AND `o`.`live` = 1 AND `o`.`paid` < `o`.`places` AND `p`.`amount` >= `i`.`base` + `o`.`target` ORDER BY `o`.`id`', [$who, $gang]) as $o) {
        if ((int)$u['money'] + (int)$o['money'] > MCC_GANG_MAX) {
            continue;
        }
        order_pay($gang, $o, $who, $u['username']);
        $u['money'] = (int)$u['money'] + (int)$o['money'];
        if ((int)$o['paid'] >= (int)$o['places']) {
            order_end($gang, $o);
        }
        order_told($who, order_text($o['stat'], (int)$o['target']), (int)$o['money']);
    }
}

/** Paid without having asked. */
function order_told(int $who, string $what, int $money): void
{
    event_add($who, 'You had done what your gang asked (' . $what . ') and never said so.' . ($money > 0 ? ' You were paid ' . money_formatter($money) . ' all the same.' : ''));
}

function order_due(int $gang, int $id): bool
{
    try {
        $r = order_settle($gang, $id, function (array $g, array $o): void {
            if ((int)$o['until'] > time()) {
                throw new DomainException('Not yet.');
            }
        });
    } catch (DomainException) {
        return false;
    }
    foreach ($r['paid'] as $who) {
        order_told($who, $r['what'], $r['money']);
    }
    return true;
}

/** Call an order off: whoever set it, or either office. */
function order_drop(int $gang, int $by, int $id): array
{
    global $db;
    try {
        return order_settle($gang, $id, function (array $g, array $o) use ($db, $gang, $by): void {
            if ((int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$by], 0) !== $gang || (int)$o['by'] !== $by && !gang_may(gang_role($g, $by), 'staff')) {
                throw new DomainException('That one is for whoever set it, or the president, to call off.');
            }
        });
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    }
}

/* ---- the slate ---- */

/** Today's line for a member, chalked up if there is none yet: ['ask', 'target', 'have', 'done', 'marks', 'pay', 'text']. $h is from house_glance(). */
function slate_today(int $gang, int $me, int $level, array $h): array
{
    global $db;
    if ($h['s_ask'] === null || !isset(house_words('talk')['slate'][$h['s_ask']])) {
        $all = house_words('talk')['slate'];
        $keys = array_values(array_diff(array_keys($all), $level < 3 ? ['fights_won'] : []));
        $ask = $keys[(intdiv(time() + (int)date('Z'), 86400) + $me * 3) % count($keys)];       // each in turn, so it is never yesterday's
        [$n, $more, $most] = $all[$ask];
        $target = min($most, $n + intdiv($level, 10) * $more);
        $h = ['s_ask' => $ask, 's_target' => $target, 's_base' => 0, 's_now' => 0, 's_done' => 0] + $h;
        // chalked by two pages at once it is chalked once; and somebody who changes gangs has had their line for today if they have had it
        if ($db->exec("INSERT INTO `v4_gang_slate` (`userid`, `gang`, `day`, `ask`, `target`, `base`, `done`) SELECT `me`.`id`, `me`.`gang`, `me`.`day`, `me`.`ask`, `me`.`target`, COALESCE(`p`.`amount`, 0), 0
                FROM (SELECT ? AS `id`, ? AS `gang`, ? AS `day`, ? AS `ask`, ? AS `target`) AS `me` LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = `me`.`id` AND `p`.`stat` = `me`.`ask`
            ON DUPLICATE KEY UPDATE `marks` = IF(`v4_gang_slate`.`gang` = VALUES(`gang`), `v4_gang_slate`.`marks`, 0), `target` = IF(`v4_gang_slate`.`day` = VALUES(`day`) AND `v4_gang_slate`.`gang` = VALUES(`gang`), `v4_gang_slate`.`target`, VALUES(`target`)),
                `base` = IF(`v4_gang_slate`.`day` = VALUES(`day`) AND `v4_gang_slate`.`gang` = VALUES(`gang`), `v4_gang_slate`.`base`, VALUES(`base`)), `done` = IF(`v4_gang_slate`.`day` = VALUES(`day`), `v4_gang_slate`.`done`, 0), `ask` = VALUES(`ask`), `gang` = VALUES(`gang`), `day` = VALUES(`day`)",
            [$me, $gang, date('Y-m-d'), $ask, $target]) !== 1) {
            $r = $db->row('SELECT * FROM `v4_gang_slate` WHERE `userid` = ?', [$me]) ?? [];
            foreach (['ask', 'target', 'base', 'done', 'marks', 'week'] as $k) {
                $h["s_{$k}"] = $r[$k] ?? $h["s_{$k}"] ?? 0;
            }
            $h['s_now'] = $h['s_base'];
        }
    }
    $ask = (string)$h['s_ask'];
    $list = house_words('talk')['slate'][$ask][3];
    $have = (int)$h['s_done'] === 1 ? (int)$h['s_target'] : max(0, min((int)$h['s_target'], (int)$h['s_now'] - (int)$h['s_base']));
    return ['ask' => $ask, 'target' => (int)$h['s_target'], 'have' => $have, 'done' => (int)$h['s_done'] === 1, 'marks' => $h['s_week'] === turf_week() ? (int)$h['s_marks'] : 0, 'pay' => days_share(MCC_SLATE_PAY, $level),
        'text' => strtr($list[(intdiv(time(), 86400) + $me) % count($list)], ['{n}' => (int)$h['s_target'], '{barman}' => $h['barman'], '{books}' => $h['bookkeeper']])];
}

/** Rub it off. */
function slate_done(int $gang, int $me): array
{
    global $db;
    return gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me) {
        $s = $db->row('SELECT * FROM `v4_gang_slate` WHERE `userid` = ? FOR UPDATE', [$me]);
        if ($s === null || (int)$s['gang'] !== $gang || $s['day'] !== date('Y-m-d')) {
            gang_refuse('That was yesterday\'s. There is a new one up.');
        }
        if ((int)$s['done'] === 1) {
            gang_refuse('Yours is rubbed off. There will be another tomorrow.');
        }
        if (progress_get($me, $s['ask']) - (int)$s['base'] < (int)$s['target']) {
            gang_refuse('It is not done yet.');
        }
        $pay = days_share(MCC_SLATE_PAY, (int)$people[$me]['level']);
        gang_check_room((int)$g['gangMONEY'], $pay, 'The vault');
        $week = turf_week();
        $marks = $s['week'] === $week ? (int)$s['marks'] + 1 : 1;
        $db->exec('UPDATE `v4_gang_slate` SET `done` = 1, `week` = ?, `marks` = ? WHERE `userid` = ?', [$week, $marks, $me]);
        vault_why('slate', $me);
        vault_give($gang, $pay);
        if ($marks === 5) {
            house_note($gang, 'slate', $me, $people[$me]['username']);
        }
        return ['pay' => $pay, 'marks' => $marks];
    });
}
