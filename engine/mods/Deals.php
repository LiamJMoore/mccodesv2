<?php
declare(strict_types=1);

/**
 * LMCodes: a deal between two players, with neither having to trust the other (deal.php).
 *
 * Each has a side of the table. Either may put their own things, cash or gold on their side, and may write on the other's side what they
 * would like from it. When both have said yes to the same thing, everything changes hands at the same moment, or none of it does.
 *
 * NOTHING IS HELD. What is on the table stays in its owner's bag and pocket until the moment both agree, so nothing can be lost in a deal
 * that is forgotten, runs out, or belongs to somebody who is jailed or deleted; and a deal is no place to hide money from a mugger.
 *
 * YES IS TO A VERSION. Every change, however small, puts the deal's `ver` up by one and takes back both answers. A yes carries the version
 * that was on the page, and one that is out of date is refused. So nobody can swap a thing the moment before the other presses.
 *
 * LOCKS, always in this order: the two players by number (players_lock), then the deal, then what they give. The same as sending.
 *
 * WHAT MAY BE PUT IN is what may be sent: nothing starred, worn, lent by a gang or a legend with papers, and no gold where the owner has
 * turned sending it off. Both sides must give something: a present goes by the Send pages. Each thing that moves is written in the same
 * logs as a sent one, with both addresses, so accounts that feed each other look the same to staff here as there (engine/mods/Accounts.php).
 */
const MCC_DEAL_LIFE = 86400;               // seconds without a change before a deal runs out
const MCC_DEAL_OUT = 10;                   // deals one player may have started and not finished
const MCC_DEAL_LINES = 12;                 // different things on one side
const MCC_DEAL_RING = 600;                 // seconds between two bells for the same player from the same other
const MCC_DEAL_KEEP = 365 * 86400;         // how long staff can look up a finished one; one that came to nothing goes after a month
const MCC_DEAL_PURSE = 2147483647;         // what the money column holds

/** Sit down with somebody: the number of the deal you two have open, a new one if there is none, or why not. */
function deal_open(int $me, string $who): int|string
{
    global $db;
    $them = player_find($who);
    if ($them === null || resident_named((string)$them['username'])) {
        return $them === null ? 'There is no such player.' : 'They only deal over a counter.';
    }
    $to = (int)$them['userid'];
    if ($to === $me) {
        return 'You would agree with every word of it.';
    }
    $out = 'That did not go through.';
    $db->attempt(function () use ($db, $me, $to, &$out): bool {
        players_lock($me, $to);
        if (talk_ignores($me, $to)) {
            $out = 'They are on your black list. Take them off it first.';
            return false;
        }
        if (($no = talk_blocks($me, $to)) !== null) {
            $out = $no;
            return false;
        }
        $since = time() - MCC_DEAL_LIFE;
        $has = (int)$db->value("SELECT `id` FROM `v4_deals` WHERE ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)) AND `state` = 'open' AND `touched` > ? ORDER BY `id` DESC LIMIT 1", [$me, $to, $to, $me, $since], 0);
        if ($has > 0) {
            $out = $has;
            return true;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_deals` WHERE `a` = ? AND `state` = 'open' AND `touched` > ?", [$me, $since]) >= MCC_DEAL_OUT) {
            $out = 'You have started ' . MCC_DEAL_OUT . ' deals and finished none of them. Call one off first.';
            return false;
        }
        $out = $db->insert('v4_deals', ['a' => $me, 'b' => $to, 'made' => time(), 'touched' => time()]);
        return true;
    });
    return $out;
}

/** Do something to an open deal with both players and the deal locked. $work gets the deal and returns null, or why not. */
function deal_on(int $me, int $id, callable $work): ?string
{
    global $db;
    $two = $db->row('SELECT `a`, `b` FROM `v4_deals` WHERE `id` = ? AND (`a` = ? OR `b` = ?)', [$id, $me, $me]);
    if ($two === null) {
        return 'There is no such deal.';
    }
    $why = 'That did not go through. Nothing has changed hands.';
    $db->attempt(function () use ($db, $id, $two, $work, &$why): bool {
        players_lock((int)$two['a'], (int)$two['b']);
        $d = $db->row('SELECT * FROM `v4_deals` WHERE `id` = ? FOR UPDATE', [$id]);
        $people = array_column($db->all('SELECT `userid`, `username`, `lastip`, `money`, `crystals` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [(int)$two['a'], (int)$two['b']]), null, 'userid');
        $said = match (true) {
            $d === null || $d['state'] !== 'open' => 'That deal is over.',
            (int)$d['touched'] <= time() - MCC_DEAL_LIFE => 'That deal ran out. Start another.',
            count($people) !== 2 => 'They have left the city.',
            default => false,
        };
        $said = $said === false ? $work($d, $people) : $said;          // it throws when things were half way across, and all of it is undone
        $why = $said;
        return true;
    });
    return $why;
}

/** The lines of some deals: [deal => [userid => [line, ...]]], money first. Each has the item it is, and a piece its papers. */
function deal_lines(array $deals): array
{
    global $db;
    $deals = array_filter(array_map('intval', $deals));
    $out = [];
    foreach ($deals ? $db->all("SELECT `l`.*, `i`.*, `p`.`name` AS `called`, `p`.`quality`, `p`.`cond`, `p`.`owner`, `p`.`place`, `p`.`legend` FROM `v4_deal_lines` AS `l` LEFT JOIN `v4_arms` AS `p` ON `l`.`kind` = 'piece' AND `p`.`id` = `l`.`ref`
            LEFT JOIN `items` AS `i` ON (`l`.`kind` = 'item' AND `i`.`itmid` = `l`.`ref`) OR (`l`.`kind` = 'piece' AND `i`.`itmid` = `p`.`item`)
            WHERE `l`.`deal` IN (" . implode(',', $deals) . ") ORDER BY FIELD(`l`.`kind`, 'money', 'crystals', 'piece', 'item'), `i`.`itmname`, `l`.`ref`") : [] as $l) {
        $out[(int)$l['deal']][(int)$l['side']][] = $l;
    }
    return $out;
}

/** One line in plain words, for the log, an event or the button. Not safe to print. */
function deal_said(array $l): string
{
    return match ($l['kind']) {
        'money' => money_formatter((int)$l['qty']),
        'crystals' => number_format((int)$l['qty']) . ' gold',
        'piece' => ($l['itmname'] ?? 'something') . ' with papers',
        default => number_format((int)$l['qty']) . ' x ' . ($l['itmname'] ?? 'something'),
    };
}

/** A whole side in words: "$5,000, 3 gold and 1 x Knife". */
function deal_side_said(array $lines): string
{
    $all = array_map(deal_said(...), $lines);
    $last = array_pop($all);
    return $all ? implode(', ', $all) . ' and ' . $last : (string)($last ?? 'nothing');
}

/** Why this player cannot give what is on their side now, or null. Said to them. */
function deal_short(int $who, array $lines, array $person): ?string
{
    global $db, $set;
    unset($GLOBALS['mcc_kit_stars'][$who]);                     // as it is now, under the lock
    foreach ($lines as $l) {
        $qty = (int)$l['qty'];
        $what = $l['kind'] === 'money' || $l['kind'] === 'crystals' ? '' : (string)($l['itmname'] ?? '');
        if ($l['kind'] === 'crystals' && (int)($set['sendcrys_on'] ?? 0) !== 1) {
            return 'Gold cannot be sent between players here.';
        }
        if ($what === '' && ($l['kind'] === 'item' || $l['kind'] === 'piece')) {
            return 'Something on your side is no more.';
        }
        if ($what !== '' && ($star = kit_starred($who, (int)$l['itmid'])) !== null) {
            return e($what) . ': ' . $star;
        }
        $has = match ($l['kind']) {
            'money', 'crystals' => (int)$person[$l['kind']] >= $qty,
            'item' => (int)$db->value('SELECT MAX(`inv_qty`) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$who, (int)$l['ref']], 0) >= $qty,
            'piece' => (int)$l['owner'] === $who && $l['place'] === 'bag' && $l['legend'] === null,
            default => false,
        };
        if (!$has) {
            return $what === '' ? 'You do not have ' . deal_said($l) . ' on you.' : ($l['kind'] === 'piece' ? 'That ' . e($what) . ' is not yours to give, or it is not in your bag.' : 'You do not have ' . e(deal_said($l)) . ' in your bag.');
        }
    }
    return null;
}

/**
 * Say how much of something is on a side: 0 takes it off. On your own side it has to be yours; on theirs it is only what you ask for.
 * $kind is 'money', 'crystals', 'item' ($ref its number) or 'piece' ($ref the number on its papers). Null when it is so, or why not.
 */
function deal_put(int $me, int $id, int $side, string $kind, int $ref, int $qty): ?string
{
    global $db;
    if (!in_array($kind, ['money', 'crystals', 'item', 'piece'], true) || $qty < 0 || $qty > ($kind === 'item' ? MCC_ITEM_MOST : ($kind === 'piece' ? 1 : MCC_DEAL_PURSE))) {
        return $qty > 0 ? 'That is more than changes hands at one table.' : 'Say how much.';
    }
    $ref = $kind === 'money' || $kind === 'crystals' ? 0 : $ref;
    return deal_on($me, $id, function (array $d, array $people) use ($db, $me, $side, $kind, $ref, $qty): ?string {
        if (!isset($people[$side])) {
            return 'There are only two sides to a table.';
        }
        $id = (int)$d['id'];
        $was = null;
        $lines = deal_lines([$id])[$id][$side] ?? [];
        foreach ($lines as $l) {
            $was = $l['kind'] === $kind && (int)$l['ref'] === $ref ? $l : $was;
        }
        if ((int)($was['qty'] ?? 0) === $qty) {
            return null;                                    // nothing has changed, so nobody's answer has either
        }
        $new = $was;
        if ($qty > 0) {
            if ($was === null && count($lines) >= MCC_DEAL_LINES) {
                return 'There is room for ' . MCC_DEAL_LINES . ' different things on one side.';
            }
            if ($kind === 'piece' && $side !== $me) {
                return 'Ask them to put it in themselves. There is only one of it.';
            }
            $new = ['kind' => $kind, 'ref' => $ref, 'qty' => $qty] + ($kind === 'item' ? $db->row('SELECT * FROM `items` WHERE `itmid` = ?', [$ref]) ?? []
                : ($kind === 'piece' ? $db->row('SELECT `i`.*, `p`.`owner`, `p`.`place`, `p`.`legend` FROM `v4_arms` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`id` = ?', [$ref]) ?? [] : []));
            if ($side === $me && ($no = deal_short($me, [$new], $people[$me])) !== null) {
                return $no;
            }
            if ($kind === 'item' && !isset($new['itmid'])) {
                return 'There is no such thing.';
            }
            if ($kind === 'crystals' && $side !== $me && (int)($GLOBALS['set']['sendcrys_on'] ?? 0) !== 1) {
                return 'Gold cannot be sent between players here.';
            }
            $db->run('INSERT INTO `v4_deal_lines` (`deal`, `side`, `kind`, `ref`, `qty`, `asked`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `qty` = VALUES(`qty`), `asked` = VALUES(`asked`)', [$id, $side, $kind, $ref, $qty, $side === $me ? 0 : $me]);
        } else {
            $db->run('DELETE FROM `v4_deal_lines` WHERE `deal` = ? AND `side` = ? AND `kind` = ? AND `ref` = ?', [$id, $side, $kind, $ref]);
        }
        $last = $qty === 0 ? ($side === $me ? 'took back ' : 'stopped asking for ') . deal_said($was) : ($side === $me ? 'put in ' : 'asked for ') . deal_said($new) . ($was !== null ? ', where it was ' . deal_said($was) : '');
        $db->exec('UPDATE `v4_deals` SET `ver` = `ver` + 1, `yes_a` = 0, `yes_b` = 0, `touched` = ?, `last_by` = ?, `last` = ? WHERE `id` = ?', [time(), $me, substr($last, 0, 255), $id]);
        return null;
    });
}

/** Say yes to the version that was on the page. When the other has said yes to it too, it all changes hands here. $done comes back true then. */
function deal_yes(int $me, int $id, int $ver, bool &$done = false): ?string
{
    global $db;
    $done = false;
    $why = deal_on($me, $id, function (array $d, array $people) use ($db, $me, $ver, &$done): ?string {
        $done = false;
        $id = (int)$d['id'];
        $my = (int)$d['a'] === $me ? 'a' : 'b';
        $their = $my === 'a' ? 'b' : 'a';
        $them = (int)$d[$their];
        if ((int)$d['ver'] !== $ver) {
            return 'It changed while you were reading. Look at both sides again before you answer.';
        }
        $sides = deal_lines([$id])[$id] ?? [];
        if (empty($sides[$me]) || empty($sides[$them])) {
            return "Both sides need something on them. If it is a present, <a href='viewuser.php?u={$them}'>send it</a>.";
        }
        if (($no = deal_short($me, $sides[$me], $people[$me])) !== null) {
            return $no;
        }
        if ((int)$d["yes_{$their}"] !== 1) {
            if ((int)$d["yes_{$my}"] !== 1) {
                $db->exec("UPDATE `v4_deals` SET `yes_{$my}` = 1, `touched` = ? WHERE `id` = ?", [time(), $id]);
                deal_ring($d, $me, $them, (string)$people[$me]['username']);
            }
            return null;
        }
        $no = null;
        if (deal_short($them, $sides[$them], $people[$them]) !== null) {
            $no = 'They no longer have what is on their side, so nothing has changed hands. Both answers are taken back.';
        }
        foreach ([$me => $them, $them => $me] as $from => $to) {
            foreach (['money', 'crystals'] as $purse) {
                $in = array_sum(array_map(fn (array $l): int => $l['kind'] === $purse ? (int)$l['qty'] : 0, $sides[$from]));
                $no ??= $in > 0 && (int)$people[$to][$purse] + $in > MCC_DEAL_PURSE ? 'Nobody can carry that much. Nothing has changed hands.' : null;
            }
            $papers = count(array_filter($sides[$from], fn (array $l): bool => $l['kind'] === 'piece'));
            $no ??= $papers > 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_arms` WHERE `owner` = ?', [$to]) + $papers > MCC_ARMS_MOST ? 'One of you has papers for as many things as Grist will write for. Nothing has changed hands.' : null;
        }
        if ($no !== null) {
            $db->exec("UPDATE `v4_deals` SET `ver` = `ver` + 1, `yes_a` = 0, `yes_b` = 0, `touched` = ?, `last_by` = 0, `last` = '' WHERE `id` = ?", [time(), $id]);
            return $no;
        }
        foreach ([$me => $them, $them => $me] as $from => $to) {
            deal_move($from, $to, $sides[$from], $people, $sides[$to]);
        }
        $db->exec("UPDATE `v4_deals` SET `state` = 'done', `yes_a` = 1, `yes_b` = 1, `touched` = ?, `ip_a` = ?, `ip_b` = ? WHERE `id` = ?", [time(), $people[(int)$d['a']]['lastip'], $people[(int)$d['b']]['lastip'], $id]);
        event_add($them, "<a href='viewuser.php?u={$me}'>" . e((string)$people[$me]['username']) . "</a> said yes. You gave " . e(deal_side_said($sides[$them])) . ' and got ' . e(deal_side_said($sides[$me])) . ". <a href='deal.php?id={$id}'>The deal</a>");
        $done = true;
        return null;
    });
    if ($done) {
        foreach ($db->row('SELECT `a`, `b` FROM `v4_deals` WHERE `id` = ?', [$id]) ?? [] as $who) {
            arms_forget((int)$who);
        }
    }
    return $why;
}

/** One side across the table. Anything that will not go undoes all of it. */
function deal_move(int $from, int $to, array $lines, array $people, array $back = []): void
{
    global $db;
    $now = time();
    $ips = [$people[$from]['lastip'], $people[$to]['lastip']];
    $price = count($lines) === 1 && count($back) === 1 && $back[array_key_first($back)]['kind'] === 'money' ? (int)$back[array_key_first($back)]['qty'] : 0;      // one thing for cash, so everybody can say what it went for
    foreach ($lines as $l) {
        $qty = (int)$l['qty'];
        $ref = (int)$l['ref'];
        $ok = match ($l['kind']) {
            'money', 'crystals' => wallet_send($from, $to, $l['kind'], $qty),
            'item' => item_take($from, $ref, $qty),
            'piece' => $db->exec("UPDATE `v4_arms` SET `owner` = ?, `owners` = `owners` + 1, `best` = GREATEST(`best`, ?) WHERE `id` = ? AND `owner` = ? AND `place` = 'bag' AND `legend` IS NULL", [$to, $price, $ref, $from]) === 1,
            default => false,
        };
        if (!$ok) {
            throw new DomainException('the deal did not hold');
        }
        if ($l['kind'] === 'item') {
            item_add($to, $ref, $qty);
        } elseif ($l['kind'] === 'piece') {
            arms_past($ref, 'given', $from, $to, $price > 0 ? (string)$price : 'deal');
        }
        if ($l['kind'] === 'money' || $l['kind'] === 'crystals') {
            trade_log($l['kind'] === 'money' ? 'cashxferlogs' : 'crystalxferlogs', [$from, $to, $qty, $now, ...$ips]);
        } else {
            trade_log('itemxferlogs', [$from, $to, (int)$l['itmid'], $qty, $now, ...$ips]);
        }
    }
}

/** Tell the other that there is something to answer, once in MCC_DEAL_RING however many deals the two start. */
function deal_ring(array $d, int $me, int $them, string $name): void
{
    global $db;
    $last = (int)$db->value('SELECT MAX(IF(`a` = ?, `rung_a`, `rung_b`)) FROM `v4_deals` WHERE (`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)', [$them, $me, $them, $them, $me], 0);
    if ($last > time() - MCC_DEAL_RING) {
        return;
    }
    $db->exec('UPDATE `v4_deals` SET `rung_' . ((int)$d['a'] === $them ? 'a' : 'b') . '` = ? WHERE `id` = ?', [time(), (int)$d['id']]);
    event_add($them, "<a href='viewuser.php?u={$me}'>" . e($name) . "</a> has a deal for you, and has said yes to it. <a href='deal.php?id={$d['id']}'>See both sides</a>");
}

/** Take back a yes that is still waiting for the other's. */
function deal_unsay(int $me, int $id): ?string
{
    global $db;
    return deal_on($me, $id, function (array $d) use ($db, $me): ?string {
        $db->exec('UPDATE `v4_deals` SET `yes_' . ((int)$d['a'] === $me ? 'a' : 'b') . '` = 0 WHERE `id` = ?', [(int)$d['id']]);
        return null;
    });
}

/** Get up from the table. The other hears of it if they had been called to it, or had started it. */
function deal_end(int $me, int $id): ?string
{
    global $db;
    return deal_on($me, $id, function (array $d, array $people) use ($db, $me): ?string {
        $them = (int)$d['a'] === $me ? 'b' : 'a';
        $db->exec("UPDATE `v4_deals` SET `state` = 'off', `last_by` = ?, `touched` = ? WHERE `id` = ?", [$me, time(), (int)$d['id']]);
        if ($them === 'a' || (int)$d['rung_b'] > 0) {
            event_add((int)$d[$them], "<a href='viewuser.php?u={$me}'>" . e((string)$people[$me]['username']) . '</a> has called off your deal. You still have everything you had.');
        }
        return null;
    });
}

/** One has blocked the other: whatever they had open is off, and nobody is told why. */
function deal_block(int $me, int $them): void
{
    global $db;
    $db->exec("UPDATE `v4_deals` SET `state` = 'off', `last_by` = 0 WHERE ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)) AND `state` = 'open'", [$me, $them, $them, $me]);
}

/** A deal as one of the two sees it, with 'them', 'name' and whether it has run out; or null. */
function deal_get(int $me, int $id): ?array
{
    global $db;
    $d = $db->row('SELECT `d`.*, `u`.`username`, `u`.`level`, `u`.`laston` FROM `v4_deals` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = IF(`d`.`a` = ?, `d`.`b`, `d`.`a`) WHERE `d`.`id` = ? AND (`d`.`a` = ? OR `d`.`b` = ?)', [$me, $id, $me, $me]);
    return $d === null ? null : deal_seen($d, $me);
}

function deal_seen(array $d, int $me): array
{
    [$my, $their] = (int)$d['a'] === $me ? ['a', 'b'] : ['b', 'a'];
    $d['state'] = $d['state'] === 'open' && (int)$d['touched'] <= time() - MCC_DEAL_LIFE ? 'old' : $d['state'];
    return ['them' => (int)$d[$their], 'name' => (string)($d['username'] ?? 'Somebody who has left'), 'mine' => (int)$d["yes_{$my}"] === 1, 'theirs' => (int)$d["yes_{$their}"] === 1] + $d;
}

/** The deals a player has open, theirs to answer first, and the last few that were done. */
function deal_mine(int $me): array
{
    global $db;
    $sql = 'SELECT `d`.*, `u`.`username`, `u`.`level`, `u`.`laston` FROM `v4_deals` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = IF(`d`.`a` = ?, `d`.`b`, `d`.`a`) WHERE (`d`.`a` = ? OR `d`.`b` = ?) AND ';
    $see = fn (array $rows): array => array_map(fn (array $d): array => deal_seen($d, $me), $rows);
    $open = $see($db->all($sql . "`d`.`state` = 'open' AND `d`.`touched` > ? ORDER BY `d`.`touched` DESC LIMIT 40", [$me, $me, $me, time() - MCC_DEAL_LIFE]));
    usort($open, fn (array $a, array $b): int => ($b['theirs'] && !$b['mine']) <=> ($a['theirs'] && !$a['mine']));
    return ['open' => $open, 'done' => $see($db->all($sql . "`d`.`state` = 'done' ORDER BY `d`.`touched` DESC LIMIT 10", [$me, $me, $me]))];
}

/** The number of the item somebody means by a few letters, or a line that says why it is not clear. */
function deal_item(string $typed): int|string
{
    global $db;
    $typed = trim($typed);
    if ($typed === '') {
        return 'Say what you would like.';
    }
    $rows = $db->all('SELECT `itmid`, `itmname` FROM `items` WHERE `itmname` LIKE ? ORDER BY `itmname` = ? DESC, `itmname` LIMIT 5', ['%' . addcslashes($typed, '%_\\') . '%', $typed]);
    $same = array_values(array_filter($rows, fn (array $r): bool => strcasecmp((string)$r['itmname'], $typed) === 0));
    $rows = $same ?: $rows;
    return match (count($rows)) {
        0 => 'Nothing goes by that name.',
        1 => (int)$rows[0]['itmid'],
        default => 'Which do you mean: ' . implode(', ', array_map(fn (array $r): string => e((string)$r['itmname']), array_slice($rows, 0, 4))) . (count($rows) > 4 ? ' or something else' : '') . '?',
    };
}

/** Another thing in the city whose name could be taken for this one, or ''. */
function deal_alike(int $item, string $name): string
{
    global $db;
    static $all = null;
    $all ??= $db->all('SELECT `itmid`, `itmname` FROM `items`');
    $name = strtolower($name);
    foreach (strlen($name) < 4 ? [] : $all as $i) {
        $other = strtolower((string)$i['itmname']);
        if ((int)$i['itmid'] !== $item && ($other === $name || (abs(strlen($other) - strlen($name)) <= 2 && strlen($other) < 200 && levenshtein($name, $other) <= 2))) {
            return (string)$i['itmname'];
        }
    }
    return '';
}

/** Clear away finished deals. Asked once a day for each player who comes (engine/mods/Accounts.php). */
function deals_forget(?int $now = null): void
{
    global $db;
    $now ??= time();
    $db->exec("DELETE `d`, `l` FROM `v4_deals` AS `d` LEFT JOIN `v4_deal_lines` AS `l` ON `l`.`deal` = `d`.`id` WHERE `d`.`touched` < ? AND (`d`.`state` <> 'done' OR `d`.`touched` < ?)", [$now - 30 * 86400, $now - MCC_DEAL_KEEP]);
}

// ---- the table

/** What lies on one side. $can: whether this viewer may take lines off. */
function deal_tray(array $d, int $side, array $lines, bool $can, bool $own): string
{
    $out = '';
    foreach ($lines as $l) {
        $money = $l['kind'] === 'money' || $l['kind'] === 'crystals';
        $name = $money ? deal_said($l) : e((string)($l['itmname'] ?? 'Something that is no more'));
        $under = '';
        if (!$money && isset($l['itmid'])) {
            $alike = deal_alike((int)$l['itmid'], (string)$l['itmname']);
            $under = ($l['kind'] === 'piece' ? 'With papers, in ' . (int)$l['cond'] . '% condition' . ($l['called'] !== '' ? '. Its owner calls it &ldquo;' . text_show((string)$l['called']) . '&rdquo;' : '') : (item_does($l) ?: e((string)($l['itmtypename'] ?? 'It does nothing by itself'))))
                . ((int)$l['itmbuyprice'] > 0 ? '. A shop asks ' . money_formatter((int)$l['itmbuyprice']) : '') . ". <a href='iteminfo.php?" . ($l['kind'] === 'piece' ? "piece={$l['ref']}'>Its history" : "ID={$l['itmid']}'>About it") . '</a>'
                . ($alike !== '' ? "<em>Not the same thing as " . e($alike) . '.</em>' : '');
        }
        $asked = (int)$l['asked'] > 0 && $d['state'] === 'open' ? "<i class='dl-asked'>" . ($own ? e($d['name']) . ' asks for this' : 'You ask for this') . '</i>' : '';
        $out .= "<li><span class='dl-pic'>" . ($money ? deal_coin((string)$l['kind']) : item_icon($l, 52)) . "</span><div><b>{$name}" . ($l['kind'] === 'item' ? ' <span>&times; ' . number_format((int)$l['qty']) . '</span>' : '') . "</b>{$asked}" . ($under !== '' ? "<small>{$under}</small>" : '') . '</div>'
            . ($can ? talk_form("deal.php?id={$d['id']}&do=put", "<button class='dl-off' aria-label='Take " . ($money ? $name : $name) . " off'>Take off</button>", ['side' => $side, 'kind' => $l['kind'], 'ref' => (int)$l['ref'], 'qty' => 0]) : '') . '</li>';
    }
    return $out === '' ? "<p class='dl-bare'>" . ($own ? 'Nothing from you yet.' : 'Nothing from them yet.') . '</p>' : "<ul>{$out}</ul>";
}

function deal_coin(string $purse): string
{
    return $purse === 'money' ? "<svg viewBox='0 0 52 52' width='52' height='52' aria-hidden='true'><path fill='#2F5A43' d='M4 17h44v24H4z'/><path fill='#7FB893' d='M4 13h44v24H4z'/><path fill='#2F5A43' d='M8 17h36v16H8z'/><circle cx='26' cy='25' r='6' fill='#7FB893'/><path fill='#D9CFB4' d='M20 13h12v28H20z' opacity='.9'/></svg>"
        : "<svg viewBox='0 0 52 52' width='52' height='52' aria-hidden='true'><path fill='#8A6516' d='M8 40l6-13h24l6 13z'/><path fill='#E3B53A' d='M14 27l3-5h18l3 5z'/><path fill='#B98A22' d='M8 40l6-13h24l6 13z' opacity='.55'/><path fill='#F2CF6B' d='M17 22l3-5h13l2 5z'/></svg>";
}

/** The forms with which one side is filled. */
function deal_forms(array $d, int $side, array $lines, bool $own, array $ir): string
{
    global $set;
    $gold = (int)($set['sendcrys_on'] ?? 0) === 1;
    $has = ['money' => 0, 'crystals' => 0];
    foreach ($lines as $l) {
        $has[$l['kind']] = (int)$l['qty'];
    }
    $url = "deal.php?id={$d['id']}&do=";
    $k = $own ? 'my' : 'their';
    $box = fn (string $purse, string $words): string => "<label for='{$k}-{$purse}'>{$words}<input type='number' id='{$k}-{$purse}' name='{$purse}' min='0' max='" . ($own ? max(0, (int)$ir[$purse]) : MCC_DEAL_PURSE) . "' inputmode='numeric' value='" . ($has[$purse] ?: '') . "' placeholder='0' /></label>";
    $cash = talk_form($url . 'purse', $box('money', 'Cash') . ($gold ? $box('crystals', 'Gold') : '') . "<button class='ghost'>" . ($own ? 'Put in' : 'Ask for it') . '</button>', ['side' => $side]);
    if (!$own) {
        return $cash . talk_form($url . 'ask', "<label for='ask-what' class='wide'>A thing, by its name<input type='text' id='ask-what' name='what' maxlength='80' autocomplete='off' required /></label><label for='ask-n' class='few'>How many<input type='number' id='ask-n' name='qty' min='1' max='" . MCC_ITEM_MOST . "' value='1' inputmode='numeric' required /></label><button class='ghost'>Ask for it</button>");
    }
    $pick = '';
    foreach (array_slice(array_filter(kit_stacks($side), fn (array $i): bool => !$i['star']), 0, 400) as $i) {
        $pick .= "<option value='item-{$i['itmid']}'>" . e((string)$i['itmname']) . ' (' . number_format((int)$i['inv_qty']) . ')</option>';
    }
    $papers = '';
    foreach (arms_list($side, true) as $p) {
        $papers .= $p['place'] === 'bag' && $p['legend'] === null && kit_starred($side, (int)$p['item']) === null ? "<option value='piece-{$p['id']}'>" . e((string)$p['itmname']) . ($p['name'] !== '' ? ', &ldquo;' . text_show((string)$p['name']) . '&rdquo;' : '') . '</option>' : '';
    }
    return ($pick . $papers === '' ? "<p class='quiet'>Your bag has nothing in it that could go on the table.</p>" : talk_form($url . 'mine', "<label for='my-what' class='wide'>From your bag<select id='my-what' name='what' required><option value=''>Pick something</option>{$pick}" . ($papers !== '' ? "<optgroup label='With papers'>{$papers}</optgroup>" : '') . "</select></label><label for='my-n' class='few'>How many<input type='number' id='my-n' name='qty' min='1' max='" . MCC_ITEM_MOST . "' value='1' inputmode='numeric' required /></label><button class='ghost'>Put in</button>")) . $cash
        . "<p class='quiet'>Starred things stay in your bag.</p>";
}

/** One deal, whole. */
function deal_table(array $d, array $ir): string
{
    $me = (int)$ir['userid'];
    $id = (int)$d['id'];
    $sides = deal_lines([$id])[$id] ?? [];
    $mine = $sides[$me] ?? [];
    $theirs = $sides[$d['them']] ?? [];
    $open = $d['state'] === 'open';
    $name = e($d['name']);
    $lamp = fn (bool $yes, string $who): string => "<span class='lamp" . ($yes ? ' lit' : '') . "'><i></i>{$who}" . ($yes ? 'yes' : 'not yet') . '</span>';
    $say = match (true) {
        $d['state'] === 'done' => "<p class='dl-end good'><b>Done.</b> It all changed hands " . talk_when((int)$d['touched']) . '.</p>',
        $d['state'] === 'off' => "<p class='dl-end'><b>Called off.</b> Nothing changed hands.</p>",
        !$open => "<p class='dl-end'><b>It ran out.</b> A deal lies on the table for a day. Nothing changed hands.</p>",
        !$mine || !$theirs => "<p class='dl-end'><b>Both sides need something.</b> " . (!$mine ? 'Put in what you would give' : "Ask for what you want, or leave it to {$name} to put something in") . '.</p>',
        default => "<p class='dl-give'>You give <b>" . e(deal_side_said($mine)) . "</b>. You get <b>" . e(deal_side_said($theirs)) . '</b>.</p>'
            . ($d['mine'] ? "<p>You said yes. It happens the moment {$name} does.</p>" . talk_form("deal.php?id={$id}&do=unsay", "<button class='ghost'>Take it back</button>")
                : talk_form("deal.php?id={$id}&do=yes", '<button>Yes, to exactly this</button>', ['ver' => (int)$d['ver']], 'dl-yes') . "<p class='quiet'>" . ($d['theirs'] ? "{$name} has said yes to exactly this. It happens when you do, and there is no way to call it back." : "{$name} still has to say yes to it too. Any change takes both answers back.") . '</p>'),
    };
    $half = fn (int $side, array $lines, bool $own): string => "<section class='dl-side" . ($own ? ' own' : '') . ($open && $d[$own ? 'mine' : 'theirs'] ? ' agreed' : '') . "'><header>" . art_face_img($side, 56) . '<div><h4>' . ($own ? 'You give' : "{$name} gives") . '</h4>' . ($open ? $lamp($d[$own ? 'mine' : 'theirs'], $own ? 'You: ' : 'Them: ') : '') . '</div></header>'
        . deal_tray($d, $side, $lines, $open, $own) . ($open ? "<details class='dl-put'" . ($lines ? '' : ' open') . " id='put-" . ($own ? 'me' : 'them') . "'><summary>" . ($own ? 'Put something in' : 'Ask for something') . '</summary>' . deal_forms($d, $side, $lines, $own, $ir) . '</details>' : '') . '</section>';
    $last = $open && (int)$d['last_by'] > 0 && $d['last'] !== '' ? "<p class='dl-last'>Last change, " . talk_when((int)$d['touched']) . ': ' . ((int)$d['last_by'] === $me ? 'you' : $name) . ' ' . e((string)$d['last']) . '.</p>' : '';
    return "<div class='dl-table' data-deal='{$id}' data-ver='{$d['ver']}' data-state='" . deal_state($d) . "'><div class='dl-news' role='status' hidden><b>Something on the table has changed.</b> <a class='btn' href='deal.php?id={$id}'>Look again</a></div>" . $half($me, $mine, true) . "<div class='dl-mid'>" . deal_hands($d['state'] === 'done') . '</div>' . $half($d['them'], $theirs, false) . "</div><section class='dl-say'>{$say}{$last}</section>"
        . ($open ? "<div class='dl-foot'>" . talk_form("deal.php?id={$id}&do=off", "<button class='ghost'>Call it off</button>") . "<p class='quiet'>Everything stays in your bag and your pocket until you have both said yes, so check that a thing is what you think it is. It is off the table a day after the last change.</p></div>" : "<p><a class='btn ghost' href='deal.php'>Your deals</a></p>");
}

/** What a page that is open compares with. */
function deal_state(array $d): string
{
    return "{$d['ver']}-" . (int)$d['mine'] . (int)$d['theirs'] . "-{$d['state']}";
}

/** Two cuffs over the table: reaching while it is open, and closed on each other when it is done. */
function deal_hands(bool $met): string
{
    $x = $met ? 9 : 0;
    return "<svg viewBox='0 0 120 60' width='120' height='60' aria-hidden='true'><g transform='translate({$x} 0)'><path fill='#2B2B33' d='M0 18h26v26H0z'/><path fill='#EDE6D4' d='M26 20h7v22h-7z'/><path fill='#C98F68' d='M33 24h14l9 5c2 1 1 4-1 4l-9-1v6l-4 3H33z'/></g><g transform='translate(-{$x} 0)'><path fill='#5A3A2A' d='M94 18h26v26H94z'/><path fill='#EDE6D4' d='M87 20h7v22h-7z'/><path fill='#8A5A3C' d='M87 24H73l-9 5c-2 1-1 4 1 4l9-1v6l4 3h9z'/></g></svg>";
}
