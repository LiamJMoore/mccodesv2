<?php
declare(strict_types=1);

/**
 * Companies: owning one, running one, working in one. This file is the database, the money and the people; the kinds
 * and their numbers are in FirmKinds.php and what a day does is in FirmDay.php.
 *
 * Four rules hold everything together:
 *   - A company's row is locked before anything about it is read for a change (firm_change()), and its version goes up
 *     with every change. A form carries the version its page was drawn from, so the same press sent twice, or from two
 *     logins, happens once.
 *   - Days are closed one at a time, in order, each in its own transaction, by whoever opens a page first
 *     (firm_settle()). `day` is the last one closed, so no day can be closed twice.
 *   - Locks are always taken in the same order: companies by id, then their rows, then players.
 *   - People are paid before the owner. A wage the till could not cover is owed (v4_firm_owed) and is paid from the
 *     next money in, whoever puts it there; until then the owner can take nothing out.
 *
 * Nothing needs anybody to log in. A company left alone trades a little less each day, and after
 * MCC_FIRM_SHUTTERS days closes its shutters: it earns nothing, costs nothing and loses nothing until its owner is back.
 *
 * What an owner makes a day at size 1, from tools/dev/firms.php (alone in the trade; with eight rivals it is about half):
 *   a newsstand $1,200 left alone, $2,200 run normally, $3,600 run very well; a garage $4,200, $7,700 and $16,000;
 *   a nightclub $15,000, $40,000 and $83,000; an airline $47,000, $212,000 and $395,000; a rig $56,000, $181,000 and $416,000.
 */
const MCC_FIRM_STEPS = 8;                  // days closed for one company in one page
const MCC_FIRM_SWEEP = 3;                  // other companies seen to in one page, the furthest behind first
const MCC_FIRM_WAGE_MAX = 400;             // percent of a hired hand's wage that can be agreed with a player
const MCC_FIRM_ASKS = 5;                   // posts a player can be waiting to hear from
const MCC_FIRM_MANAGER = ['dials', 'plan', 'stock', 'mend', 'answer', 'staff', 'sea'];      // what a manager may do. Money out, building, crime, selling and other companies are the owner's
const MCC_FIRM_MANAGER_WAGE = 125;         // percent of a hired hand's wage a manager may agree to
const MCC_FIRM_SAVE = ['owner', 'name', 'state', 'till', 'day', 'tended', 'size', 'wa', 'wb', 'price', 'ads', 'upkeep', 'train', 'cover', 'wash', 'rough', 'rep', 'cond', 'morale', 'heat', 'stars', 'pull', 'manager', 'hiring', 'ask'];
const MCC_FIRM_LINES = ['sales', 'other', 'goods', 'wages', 'hands', 'running', 'fees', 'upkeep', 'losses', 'built', 'put', 'drawn'];
const MCC_FIRM_STALE = 'Something has changed at the company since this page was drawn. Look again, then decide.';

/* ---- reading and writing ---- */

/** What a company keeps in `st`, as JSON. The game's text is ISO-8859-1 and JSON's is not: a name a player typed has to come back as it was. */
function firm_pack(array $st): string
{
    array_walk_recursive($st, function (mixed &$v): void {
        if (is_string($v) && preg_match('/[\x80-\xff]/', $v) === 1) {
            $v = mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1');
        }
    });
    return json_encode($st, JSON_THROW_ON_ERROR);
}

function firm_unpack_st(string $text): array
{
    $st = json_decode($text, true) ?: [];
    if (str_contains($text, '\u')) {
        array_walk_recursive($st, function (mixed &$v): void {
            $v = is_string($v) ? mb_convert_encoding($v, 'ISO-8859-1', 'UTF-8') : $v;
        });
    }
    return $st;
}

/** A row as the rules want it: numbers as numbers, `st` unpacked, a machine for every place. */
function firm_unpack(array $f): array
{
    foreach ($f as $k => $v) {
        if (is_string($v) && $k !== 'name' && $k !== 'st' && $k !== 'hiring' && is_numeric($v)) {
            $f[$k] = (int)$v;
        }
    }
    $f['st'] = $f['st'] !== '' ? firm_unpack_st($f['st']) : [];
    if (!isset($f['st']['units'])) {
        $f['st'] += firm_state_new($f['kind'], $f['size']);
    }
    for ($i = count($f['st']['units']); $i < firm_units($f['kind'], $f['size']); $i++) {
        $f['st']['units'][] = firm_unit_new($f['kind'], $i);
    }
    return $f;
}

function firm_get(int $id, bool $lock = false): ?array
{
    global $db;
    $f = $db->row('SELECT * FROM `v4_firms` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $f === null || !isset(MCC_FIRMS[$f['kind']]) ? null : firm_unpack($f);
}

function firm_save(array $f): void
{
    global $db;
    $f = empty($f['st']['gone']) && empty($f['st']['tell']) ? $f : firm_people_pass($f);          // who has left, and what the city hears of it
    $set = $values = [];
    foreach (MCC_FIRM_SAVE as $col) {
        $set[] = "`{$col}` = ?";
        $values[] = $f[$col];
    }
    $db->run('UPDATE `v4_firms` SET ' . implode(', ', $set) . ', `st` = ?, `ver` = `ver` + 1 WHERE `id` = ?', [...$values, firm_pack($f['st']), $f['id']]);
}

/** The companies a player owns or manages, their own first. */
function firm_mine(int $userid): array
{
    global $db;
    return array_map('firm_unpack', $db->all("SELECT * FROM `v4_firms` WHERE `owner` = ? UNION SELECT * FROM `v4_firms` WHERE `manager` = ? AND `state` <> 'closed' ORDER BY (`owner` = ?) DESC, `class`, `id`", [$userid, $userid, $userid]));
}

/**
 * Change a company. $work gets it locked, by reference, and returns an array when it is done or a sentence saying why
 * not, in which case nothing it did is kept. $may names the right it takes; the owner has them all. $ver is the
 * version the player was looking at.
 */
function firm_change(int $id, int $who, string $may, int $ver, callable $work): array|string
{
    global $db;
    $out = 'That company is not yours to run.';
    $db->attempt(function () use ($id, $who, $may, $ver, $work, &$out) {
        $f = firm_get($id, true);
        if ($f === null || $f['state'] === 'closed' || ($f['owner'] !== $who && !($f['manager'] === $who && in_array($may, MCC_FIRM_MANAGER, true)))) {
            $out = $f !== null && $f['manager'] === $who ? 'That is for the owner to decide.' : $out;
            return false;
        }
        if ($ver !== $f['ver']) {
            $out = MCC_FIRM_STALE;
            return false;
        }
        $minded = $f['tended'];                    // a model may have the chair for days to come (lab_mind()): looking in does not send it home
        $f['tended'] = firm_today();
        $out = $work($f);
        if (is_string($out)) {
            return false;
        }
        $f['tended'] = max($minded, $f['tended']);
        firm_save($f);
        return true;
    });
    return $out;
}

/** Add to a day's books. */
function firm_book(int $firm, array $lines, ?int $day = null): void
{
    global $db;
    $lines = array_filter(array_intersect_key($lines, array_flip(MCC_FIRM_LINES)));
    if (!$lines) {
        return;
    }
    $cols = array_keys($lines);
    $db->run('INSERT INTO `v4_firm_books` (`firm`, `day`, `' . implode('`, `', $cols) . '`) VALUES (?, ?' . str_repeat(', ?', count($cols)) . ') ON DUPLICATE KEY UPDATE '
        . implode(', ', array_map(fn (string $c): string => "`{$c}` = `{$c}` + VALUES(`{$c}`)", $cols)), [$firm, $day ?? firm_today(), ...array_values($lines)]);
}

/** Lines for the company's diary. Plain text. */
function firm_note(int $firm, array $notes, ?int $at = null): void
{
    global $db;
    if ($notes) {
        $db->run('INSERT INTO `v4_firm_log` (`firm`, `at`, `text`) VALUES ' . implode(', ', array_fill(0, count($notes), '(?, ?, ?)')),
            array_merge(...array_map(fn (string $n): array => [$firm, $at ?? time(), substr(html_entity_decode($n, ENT_QUOTES, 'ISO-8859-1'), 0, 255)], array_values($notes))));
    }
}

/** Today's shared facts and the days around it. Asked once a page, outside any lock. */
function firm_world(): array
{
    return once('firm_world', fn () => firm_days(firm_today() - 30, firm_today() + MCC_FIRM_FORECAST));
}

function firm_prices(): array
{
    $w = firm_world();
    return $w[firm_today()]['price'] ?? firm_prices_next([]);
}

/** What the profit was on a line of the books. */
function firm_net(array $b): int
{
    return (int)$b['sales'] + (int)$b['other'] - (int)$b['goods'] - (int)$b['wages'] - (int)$b['hands'] - (int)$b['running'] - (int)$b['fees'] - (int)$b['upkeep'] - (int)$b['losses'];
}

/* ---- opening, building, closing ---- */

/** A name a player typed, as plain text, or null if there is not enough of it. */
function firm_name(string $name): ?string
{
    $name = trim((string)preg_replace('/\s+/', ' ', (string)preg_replace('/[\x00-\x1f\x7f]/', '', strip_tags($name))));
    return strlen($name) < 3 || resident_marked($name) || cast_marked($name) || staff_name_harrow($name) ? null : substr($name, 0, 30);
}

/** Why firm_name() would not have it. */
function firm_name_wrong(string $name): string
{
    return resident_marked($name) ? 'Only residents carry that mark.' : (cast_marked($name) ? 'Only characters played by an AI carry that mark.' : (staff_name_harrow($name) ? 'That name is somebody else\'s. Choose another.' : 'It needs a name of at least three letters.'));
}

/** The company itself, as it stands on its first day, for a player ($npc 0) or a resident. Returns its number, or 0 for somebody who has one of the class: one company and one giant to an owner, and the key refuses a second. The caller sees to the price. */
function firm_begin(int $owner, string $kind, string $name, int $city, int $npc = 0): int
{
    global $db;
    $k = MCC_FIRMS[$kind];
    $today = firm_today();
    $float = intdiv($k['price'] * $k['float'], 100);
    if ($db->exec('INSERT IGNORE INTO `v4_firms` (`owner`, `class`, `kind`, `name`, `city`, `opened`, `till`, `day`, `tended`, `st`, `npc`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$owner, $k['class'], $kind, $name, $city, time(), $float, $today - 1, $today, json_encode(firm_state_new($kind)), $npc]) !== 1) {
        return 0;
    }
    $id = (int)$db->prepared_insert_id;
    firm_book($id, ['put' => $float]);
    firm_note($id, ['The doors opened for the first time.']);
    return $id;
}

function firm_open(int $userid, string $kind, string $name): array|string
{
    global $db;
    $k = firm_kind($kind);
    $typed = $name;
    $name = firm_name($name);
    if ($k === null) {
        return 'Nobody trades in that.';
    }
    if ($name === null) {
        return firm_name_wrong($typed);
    }
    firm_world();
    $out = "You need \${$k['price']} in your pocket.";
    $db->attempt(function () use ($db, $userid, $kind, $k, $name, &$out) {
        $me = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        if ((int)$me['level'] < $k['level']) {
            $out = "Nobody will sign the papers before you are level {$k['level']}.";
            return false;
        }
        $id = firm_begin($userid, $kind, $name, (int)$me['location']);
        if ($id === 0) {
            $out = $k['class'] === 2 ? 'You already run a giant. One is enough for anybody.' : 'You already run a company. Sell it or close it first; a giant can be run beside it.';
            return false;
        }
        if (!wallet_take($userid, 'money', $k['price'])) {
            $out = 'You need ' . money_formatter($k['price']) . ' in your pocket.';
            return false;
        }
        $a = strtolower($k['name']);                             // a small one in the words residents have for theirs (resident_firm_found())
        wire_post('money', $userid, "opened {$name}, " . (['mine' => 'a mining company', 'airline' => 'an airline', 'casino' => 'a casino', 'rig' => 'an oil rig'][$kind]
            ?? (in_array($a[0], ['a', 'o'], true) ? 'an ' : 'a ') . $a . ', and is looking for people'));
        $out = ['id' => $id, 'money' => -$k['price'], 'name' => $name];
        return true;
    });
    if (is_array($out)) {
        progress_add($userid, 'firms');
    }
    return $out;
}

/** What the next size or the next step of an improvement costs, or null if there is none. $what is size, wa or wb. */
function firm_build_price(array $f, string $what): ?int
{
    $p = $what === 'size' ? (MCC_FIRM_SIZE_COST[$f['size'] + 1] ?? null) : (MCC_FIRM_WORK_COST[$f[$what] + 1] ?? null);
    return $p === null ? null : intdiv(MCC_FIRMS[$f['kind']]['price'] * $p, 100);
}

/** Build: a size or an improvement, from the till. */
function firm_build(array &$f, string $what): array|string
{
    if (!in_array($what, ['size', 'wa', 'wb'], true)) {
        return 'Nobody knows how to build that.';
    }
    $price = firm_build_price($f, $what);
    if ($price === null) {
        return 'There is nothing left to add.';
    }
    if ($f['till'] < $price) {
        return 'The till holds ' . money_formatter($f['till']) . ' and the builders want ' . money_formatter($price) . '. You can put money in.';
    }
    $f['till'] -= $price;
    $f[$what]++;
    for ($i = count($f['st']['units']); $what === 'size' && $i < firm_units($f['kind'], $f['size']); $i++) {
        $f['st']['units'][] = firm_unit_new($f['kind'], $i);
    }
    firm_book($f['id'], ['built' => $price]);
    $name = $what === 'size' ? MCC_FIRMS[$f['kind']]['size'] : MCC_FIRMS[$f['kind']]['works'][$what[1]][0];
    firm_note($f['id'], ["Built: {$name}."]);
    return ['name' => $name, 'cost' => $price];
}

/** What an owner would get for closing the doors for good: half of what went into building, and something for the store. */
function firm_close_value(array $f): int
{
    $sum = intdiv(firm_worth($f) * MCC_FIRM_CLOSE_PERCENT, 100);
    $price = firm_prices();
    foreach ($f['st']['stock'] ?? [] as $good => $n) {
        $sum += (int)($n * min($price[$good] ?? 0, MCC_FIRM_GOODS[$good]['base'] ?? 0) * MCC_FIRM_STOCK_BACK / 100);          // never above the ordinary price: closing is not a way to play the market
    }
    return $sum;
}

/** Close a company for good: everybody is paid, everything held is given back, and the owner gets the till and half of what was built. */
function firm_close(int $id, int $userid, int $ver): array|string
{
    return firm_change($id, $userid, 'close', $ver, function (array &$f) use ($userid): array|string {
        global $db;
        firm_clear_out($f, "{$f['name']} has closed down");
        firm_hands_out($f);
        $back = firm_close_value($f);
        $owed = firm_owed_total($f['id']);
        $total = $f['till'] + $back;
        if ($owed > 0) {                                          // the till was short: wages come out of the sale
            $pay = min($owed, $total);
            $f['till'] = $total;
            firm_pay_owed($f);
            $total = $f['till'];
        }
        $rent = min((int)($f['st']['arrears'] ?? 0), $total);     // then the rent that is behind, as when money is drawn
        if ($rent > 0) {
            $total -= $rent;
            firm_book($f['id'], ['fees' => $rent]);
        }
        $f['st']['arrears'] = 0;
        unset($f['st']['group']);
        $db->exec('DELETE FROM `v4_resident_hands` WHERE `firm` = ?', [$f['id']]);          // a group's board and crews: they look for something else
        firm_book($f['id'], ['drawn' => $total]);
        firm_note($f['id'], ['The doors closed for the last time.']);
        $f['till'] = 0;
        $f['state'] = 'closed';
        $f['owner'] = null;
        $f['manager'] = 0;
        $f['st']['stock'] = [];
        if (!wallet_give($userid, 'money', $total)) {
            return 'The money had nowhere to go.';
        }
        return ['money' => $total];
    });
}

/** Everybody goes, with their pay to the hour, and everything held for or by others goes back. The company is locked. */
function firm_clear_out(array &$f, string $why): void
{
    global $db;
    foreach ($db->all('SELECT * FROM `v4_firm_staff` WHERE `firm` = ? ORDER BY `userid` FOR UPDATE', [$f['id']]) as $s) {
        firm_part($f, $s);
        event_add((int)$s['userid'], e($why) . ', and your post with it. You were paid to the hour.');
    }
    $db->exec('DELETE FROM `v4_firm_asks` WHERE `firm` = ?', [$f['id']]);
    firm_deals_drop($f);
    firm_offers_return($f['id']);
    if ($f['kind'] === 'rig') {
        foreach ($db->all("SELECT `b`.`plot`, `b`.`amount` FROM `v4_firm_bids` AS `b` INNER JOIN `v4_firm_plots` AS `p` ON `p`.`id` = `b`.`plot` WHERE `b`.`firm` = ? AND `p`.`state` = 'open' FOR UPDATE", [$f['id']]) as $b) {
            $f['till'] += (int)$b['amount'];
        }
        $db->exec('DELETE FROM `v4_firm_bids` WHERE `firm` = ?', [$f['id']]);
        $db->exec("UPDATE `v4_firm_plots` SET `state` = 'drilled' WHERE `firm` = ? AND `state` = 'leased'", [$f['id']]);
    }
}

/* ---- the till ---- */

function firm_owed_total(int $firm): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(SUM(`amount`), 0) FROM `v4_firm_owed` WHERE `firm` = ?', [$firm], 0);
}

/** Whether this is a resident in a company residents run. */
function firm_wage_resident(array $f, int $who): bool
{
    global $db;
    return $f['npc'] && (int)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [$who], 1) === 0;
}

/** Pay that has left the till of $f: to a player in the hand, to a resident among what they have put by, where nobody can get at it (resident_purses()). */
function firm_wage_give(array $f, int $who, int $n): void
{
    firm_wage_resident($f, $who) ? resident_purses([$who => $n], econ_living((int)$f['city'])) : wallet_give($who, 'money', $n);
}

/** Pay what is owed in wages, as far as the till goes. The company is locked; $f['till'] is changed. Returns what was paid. */
function firm_pay_owed(array &$f): int
{
    global $db;
    $paid = 0;
    foreach ($db->all('SELECT `userid`, `amount` FROM `v4_firm_owed` WHERE `firm` = ? ORDER BY `userid` FOR UPDATE', [$f['id']]) as $o) {
        $n = min((int)$o['amount'], $f['till']);
        if ($n <= 0) {
            break;
        }
        $f['till'] -= $n;
        $paid += $n;
        firm_wage_give($f, (int)$o['userid'], $n);
        $n === (int)$o['amount'] ? $db->exec('DELETE FROM `v4_firm_owed` WHERE `firm` = ? AND `userid` = ?', [$f['id'], $o['userid']])
            : $db->exec('UPDATE `v4_firm_owed` SET `amount` = `amount` - ? WHERE `firm` = ? AND `userid` = ?', [$n, $f['id'], $o['userid']]);
        event_add((int)$o['userid'], e($f['name']) . ' paid you ' . money_formatter($n) . ' it owed you in wages.');
    }
    if ($paid > 0) {
        firm_book($f['id'], ['wages' => $paid]);
    }
    return $paid;
}

function firm_put(array &$f, int $userid, int $amount): array|string
{
    if ($amount < 1) {
        return 'Say how much.';
    }
    if (!wallet_take($userid, 'money', $amount)) {
        return 'You are not carrying that much.';
    }
    $f['till'] += $amount;
    firm_book($f['id'], ['put' => $amount]);
    $owed = firm_pay_owed($f);
    firm_note($f['id'], ['The owner put in $' . number_format($amount) . '.']);
    return ['money' => -$amount, 'owed' => $owed];
}

/** What must stay in the till: a day's wages for the people who work there. */
function firm_reserve(int $firm): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(SUM(`wage`), 0) FROM `v4_firm_staff` WHERE `firm` = ?', [$firm], 0);
}

function firm_draw(array &$f, int $userid, int $amount): array|string
{
    if ($amount < 1) {
        return 'Say how much.';
    }
    if (firm_owed_total($f['id']) > 0) {
        return 'You owe wages. They are paid before you are.';
    }
    if ((int)($f['st']['arrears'] ?? 0) > 0) {
        return 'The rent is behind. It is paid before you are.';
    }
    $keep = firm_reserve($f['id']);
    if ($f['till'] - $keep < $amount) {
        return $keep > 0 ? 'A day&#39;s wages (' . money_formatter($keep) . ') stay in the till. You can take up to ' . money_formatter(max(0, $f['till'] - $keep)) . '.' : 'There is not that much in the till.';
    }
    $f['till'] -= $amount;
    firm_book($f['id'], ['drawn' => $amount]);
    firm_note($f['id'], ['The owner took out $' . number_format($amount) . '.']);
    return wallet_give($userid, 'money', $amount) ? ['money' => $amount] : 'The money had nowhere to go.';
}

/** Order goods ahead at the day's price, which is less than sending somebody out for them. */
function firm_buy_goods(array &$f, int $qty): array|string
{
    $good = MCC_FIRMS[$f['kind']]['uses'][0] ?? null;
    if ($good === null || $qty < 1) {
        return $good === null ? 'There is nothing to order.' : 'Say how many.';
    }
    $room = firm_store_room($f) - (int)($f['st']['stock'][$good] ?? 0);
    if ($qty > $room) {
        return $room > 0 ? 'There is room for ' . number_format($room) . ' more.' : 'The store is full.';
    }
    $cost = (int)ceil($qty * firm_prices()[$good] * MCC_FIRM_WHOLESALE);
    if ($cost > $f['till']) {
        return 'That comes to ' . money_formatter($cost) . '. The till holds ' . money_formatter($f['till']) . '.';
    }
    $f['till'] -= $cost;
    $f['st']['stock'][$good] = (int)($f['st']['stock'][$good] ?? 0) + $qty;
    firm_book($f['id'], ['goods' => $cost]);
    return ['cost' => $cost, 'qty' => $qty, 'good' => $good];
}

/** Sell what a maker has in store to the city, now, at today's price. */
function firm_sell_now(array &$f): array|string
{
    $good = MCC_FIRMS[$f['kind']]['makes'];
    if ($good === null) {
        return 'You do not make anything to sell.';
    }
    if ($good === 'oil' && (firm_world()[firm_today()]['sky'] ?? '') === 'storm') {
        return 'No tanker will come alongside in this.';
    }
    $n = (int)($f['st']['stock'][$good] ?? 0) - (int)($f['st']['floor'] ?? 0);
    if ($n < 1) {
        return 'There is nothing in the store that you are not keeping back.';
    }
    $got = (int)floor($n * firm_prices()[$good] * MCC_FIRM_CITY_PAYS);
    $f['st']['stock'][$good] -= $n;
    firm_hand_sold($f, $n);
    $f['till'] += $got;
    firm_book($f['id'], ['sales' => $got]);
    return ['got' => $got, 'qty' => $n, 'good' => $good];
}

/** What an overhaul costs now: more the worse the place is. 0 when there is nothing worth doing. */
function firm_mend_price(array $f): int
{
    return $f['cond'] >= 930 ? 0 : (int)round(firm_gross($f) * (950 - $f['cond']) / 1000 * 1.6);
}

function firm_mend(array &$f): array|string
{
    $cost = firm_mend_price($f);
    if ($cost === 0) {
        return 'There is nothing that needs doing.';
    }
    if ($f['till'] < $cost) {
        return 'The till cannot pay for it.';
    }
    $f['till'] -= $cost;
    $f['cond'] = 950;
    firm_book($f['id'], ['upkeep' => $cost]);
    firm_note($f['id'], ['The place was overhauled from top to bottom.']);
    return ['cost' => $cost];
}

/** Open again after the shutters came down. The rent that was behind has to be there. */
function firm_wake(array &$f): array|string
{
    if ($f['state'] !== 'quiet') {
        return 'It is open already.';
    }
    $due = (int)($f['st']['arrears'] ?? 0);
    if ($due > $f['till']) {
        return 'The rent is ' . money_formatter($due) . ' behind and the till holds ' . money_formatter($f['till']) . '. Put money in first.';
    }
    $f['till'] -= $due;
    $f['st']['arrears'] = 0;
    $f['st']['short'] = 0;
    $f['state'] = 'open';
    firm_hands_wait($f, true);
    $f['day'] = max($f['day'], firm_today() - 1);
    firm_book($f['id'], ['fees' => $due]);
    firm_note($f['id'], ['The shutters went up again.']);
    return ['due' => $due];
}

/* ---- closing the day ---- */

/** The people in a company, each with how good they are at their post. One query. */
function firm_staff(int $firm, string $kind): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `s`.*, `u`.`username`, `u`.`user_level`, `u`.`laston`, `u`.`maxenergy`, `u`.`maxwill`, `us`.`strength`, `us`.`agility`, `us`.`guard`, `us`.`labour`, `us`.`IQ`, COALESCE(`k`.`skill`, 0) AS `skill`
                       FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` INNER JOIN `userstats` AS `us` ON `us`.`userid` = `s`.`userid`
                       LEFT JOIN `v4_firm_skill` AS `k` ON `k`.`userid` = `s`.`userid` AND `k`.`kind` = ? WHERE `s`.`firm` = ? ORDER BY `s`.`userid`', [$kind, $firm]) as $s) {
        $p = MCC_FIRMS[$kind]['posts'][$s['post']] ?? array_values(MCC_FIRMS[$kind]['posts'])[0];
        $s['q'] = firm_quality((float)$s[$p[1]], $p[2], (int)$s['skill'], (int)$s['courses'], (int)$s['knows'] === 1);
        $s['wage'] = (int)$s['wage'];
        $s['userid'] = (int)$s['userid'];
        $out[] = $s;
    }
    return $out;
}

/**
 * Close every day that has ended and is not closed yet, oldest first, at most $steps of them. Each day is a
 * transaction of its own that starts by locking the company, so however many pages ask at once a day is closed once.
 */
function firm_settle(int $id, int $steps = MCC_FIRM_STEPS): int
{
    global $db;
    $today = firm_today();
    $day = $db->row('SELECT `day`, `state` FROM `v4_firms` WHERE `id` = ?', [$id]);
    if ($day === null || $day['state'] !== 'open' || (int)$day['day'] >= $today - 1) {
        return 0;
    }
    $world = firm_days(max((int)$day['day'] + 1, $today - 45), $today + MCC_FIRM_FORECAST);
    $done = 0;
    $worked = [];
    while ($done < $steps) {
        $more = $db->transaction(function () use ($db, $id, $today, $world, &$worked): bool {
            $f = firm_get($id, true);
            $d = $f === null ? $today : $f['day'] + 1;
            if ($f === null || $f['state'] !== 'open' || $d >= $today) {
                return false;
            }
            $f['tended'] = group_led($f) ? max($f['tended'], $d) : $f['tended'];           // somebody else runs it: RigGroup.php
            if ($d - $f['tended'] >= MCC_FIRM_SHUTTERS || !isset($world[$d])) {      // nobody has been here for a month
                firm_clear_out($f, "{$f['name']} has closed its shutters");
                firm_hands_wait($f);
                $f['state'] = 'quiet';
                $f['day'] = $today - 1;
                firm_note($id, ['Nobody had looked in for a month. The shutters are down. Nothing is owed and nothing is lost.']);
                event_add((int)$f['owner'], 'Nobody has looked in at ' . e($f['name']) . " for a month, so the shutters are down. It costs nothing like this. <a href='business.php?f={$id}'>Open it again</a> when you like.");
                firm_save($f);
                return false;
            }
            $env = $world[$d] + ['day' => $d, 'dow' => firm_dow($d)];
            $env['sky'] = $d === $today - 1 ? firm_sky_now($env['sky'], $f['city']) : $env['sky'];
            $alone = !$f['npc'] || econ_alone($f);                 // no player at a post, owed a wage or asking for one: only then do bad times in the city reach it
            $env = $f['npc'] ? resident_firm_env($f['kind'], $env, (int)$f['city'], $alone) : ['crowd' => firm_market($d, $f['kind'], $env['active'])] + $env;
            $end = firm_midnight($d);
            $staff = firm_not_out($f, firm_staff($id, $f['kind']));
            $staff = $f['npc'] ? resident_firm_hours($staff, $end) : $staff;
            firm_pay_owed($f);
            $notes = $wire = [];
            if ($f['kind'] === 'rig') {
                $was = $f['till'];
                [$notes, $wire] = rig_due_all($f, $end, $env['sky'], firm_crew($f, $staff));
                firm_book($id, $f['till'] < $was ? ['running' => $was - $f['till']] : ['other' => $f['till'] - $was], $d);
            }
            $open = (int)($f['st']['shut'] ?? 0) <= 0;             // nobody learns anything from a locked door
            $seen = $staff && $open && (!$f['npc'] || array_filter($staff, fn (array $s): bool => (int)$s['user_level'] !== 0)) ? firm_turns_night($f, $d) : [];      // what the workers saw to that day: FirmTurn.php
            [$f, $r] = firm_day($f, $staff, $env);
            if ($f['npc']) {                                      // the ordinary hands, whom no player's company has: engine/mods/ResidentHands.php
                resident_hands_day($f, $r, (float)$env['crowd'], $end, $open, $alone ? econ_cost((int)$f['city']) : max(1.0, econ_cost((int)$f['city'])), $alone && econ_striking($f, $d));
            }
            if (group_of($f) !== null) {
                group_day($f, $r, $env, $d);
            }
            firm_event_turn($f, $d, $r['notes']);
            if (!empty($f['moved'])) {                            // an old question answered itself, and it cost something
                firm_book($id, $f['moved'] < 0 ? ['losses' => -$f['moved']] : ['other' => $f['moved']], $d);
                unset($f['moved']);
            }
            $npc = array_flip(array_column(array_filter($staff, fn (array $s): bool => (int)$s['user_level'] === 0), 'userid'));
            if ($npc) {                                            // a resident puts by what a post pays, and has no more in their pocket for it: one write for all of them, and nobody's row is held
                $db->exec('UPDATE `v4_firm_staff` SET `earned` = `earned` + `wage` WHERE `userid` IN (' . implode(', ', array_keys($npc)) . ')');
                resident_purses(array_intersect_key($r['paid'], $npc), econ_living((int)$f['city']));
            }
            if (!$f['npc'] && $r['paid'] && !$r['owed'] && among_wages_real((int)$f['owner'], $r['paid'], $npc)) {
                among_did((int)$f['owner'], 'wages', (int)$f['city'], 1, (string)$f['name']);      // everybody was paid, not only the owner's own other name, and in that city they know it (engine/mods/Among.php)
            }
            foreach (array_diff_key($r['paid'], $npc) as $uid => $n) {
                if ($n > 0) {
                    wallet_give($uid, 'money', $n);
                    $db->exec('UPDATE `v4_firm_staff` SET `earned` = `earned` + ? WHERE `userid` = ?', [$n, $uid]);
                }
                $worked[$uid] = ($worked[$uid] ?? 0) + 1;
            }
            if ($f['npc']) {
                resident_firm_paid(array_diff_key($r['paid'], $npc));
            }
            foreach (array_diff_key($r['owed'], $npc) as $uid => $n) {
                $db->run('INSERT INTO `v4_firm_owed` (`firm`, `userid`, `amount`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + VALUES(`amount`)', [$id, $uid, $n]);
                event_add($uid, e($f['name']) . ' could not pay all of your wage. ' . money_formatter($n) . ' is owed to you and will be paid before the owner takes a penny. You can leave whenever you like and keep the claim.');
            }
            if ($staff) {
                if ($open) {
                    firm_teach($f['kind'], $staff, $d);
                }
                $learn = 1 + ($f['train'] === 2 ? 1 : 0);
                $db->run('INSERT INTO `v4_firm_skill` (`userid`, `kind`, `skill`) SELECT `userid`, ?, ? FROM `v4_firm_staff` WHERE `firm` = ? ON DUPLICATE KEY UPDATE `skill` = LEAST(100, `v4_firm_skill`.`skill` + VALUES(`skill`))', [$f['kind'], $learn, $id]);
            }
            firm_book($id, $r, $d);
            $f['st']['last'] = ['day' => $d, 'net' => firm_net($r), 'used' => $r['used'], 'sold' => $r['sold'], 'up' => $r['up'] ?? 0];
            if ($env['dow'] === 7) {
                firm_week($f, $d, firm_crew($f, $staff), $r['notes']);
                firm_turns_clear($id, $d);
            }
            firm_note($id, array_merge($notes, $seen, $r['notes']), $end - 1);
            foreach ($f['npc'] ? [] : array_merge($wire, $r['wire']) as [$kind, $text]) {          // residents have a story book of their own
                wire_post($kind, (int)$f['owner'], $text, $f['city']);
            }
            $f['day'] = $d;
            firm_save($f);
            return true;
        });
        if (!$more) {
            break;
        }
        $done++;
    }
    foreach ($worked as $uid => $n) {
        progress_add($uid, 'shifts', $n);
    }
    return $done;
}

/** Sunday night: the week's figures and the company's standing. */
function firm_week(array &$f, int $day, float $crew, array &$notes): void
{
    global $db;
    $net = $sales = $black = $days = 0;
    foreach ($db->all('SELECT * FROM `v4_firm_books` WHERE `firm` = ? AND `day` BETWEEN ? AND ?', [$f['id'], $day - 6, $day]) as $b) {
        $n = firm_net($b);
        $net += $n;
        $sales += (int)$b['sales'];
        $black += $n >= 0 ? 1 : 0;
        $days++;
    }
    $was = $f['stars'];
    $f['stars'] = firm_standing($f, $net, $black, $crew, max(1, $days));
    $db->run('INSERT IGNORE INTO `v4_firm_weeks` (`firm`, `week`, `sales`, `net`, `stars`) VALUES (?, ?, ?, ?, ?)', [$f['id'], $day, $sales, $net, $f['stars']]);
    $notes[] = "The week's standing: {$f['stars']} out of 10" . ($f['stars'] === $was ? '.' : ($f['stars'] > $was ? ", up from {$was}." : ", down from {$was}."));
    if ($f['owner'] !== null && $f['stars'] === 10 && !$f['npc']) {
        progress_add((int)$f['owner'], 'firm_tens');
    }
}

/** See to a few companies nobody has opened, and to whatever has run out: offers, contracts, sealed bids. */
function firm_sweep(): void
{
    global $db;
    $now = time();
    $due = $db->row("SELECT (SELECT GROUP_CONCAT(`id`) FROM (SELECT `id` FROM `v4_firms` WHERE `state` = 'open' AND `npc` = 0 AND `day` < ? ORDER BY `day`, `id` LIMIT " . MCC_FIRM_SWEEP . ") AS `x`) AS `firms`,
        (SELECT MIN(`id`) FROM `v4_firm_deals` WHERE `state` = 'open' AND `until` < ?) AS `deal`, (SELECT MIN(`id`) FROM `v4_firm_offers` WHERE `state` = 'open' AND `until` < ?) AS `offer`,
        (SELECT MIN(`id`) FROM `v4_firm_plots` WHERE `state` = 'open' AND `opens` BETWEEN 1 AND ?) AS `plot`", [firm_today() - 1, $now, $now, $now]);
    foreach (array_filter(explode(',', (string)$due['firms'])) as $id) {
        firm_settle((int)$id, 3);
    }
    if ($due['deal'] !== null) {
        firm_deal_end((int)$due['deal']);
    }
    if ($due['offer'] !== null) {
        firm_offer_end((int)$due['offer']);
    }
    if ($due['plot'] !== null) {
        rig_open_bids((int)$due['plot']);
    }
    group_sweep();
}

/* ---- people ---- */

/** What a player's courses are worth at a post: [how many they have finished, whether one of them is about this work]. */
function firm_school(int $userid, string $kind, string $post): array
{
    global $db;
    $done = array_column($db->all('SELECT `c`.`crNAME` FROM `coursesdone` AS `d` INNER JOIN `courses` AS `c` ON `c`.`crID` = `d`.`courseid` WHERE `d`.`userid` = ?', [$userid]), 'crNAME');
    $word = MCC_FIRMS[$kind]['posts'][$post][5];
    return [min(200, count($done)), (bool)array_filter($done, fn (string $n): bool => stripos($n, $word) !== false)];
}

function firm_wage_ok(string $kind, string $post, int $wage, int $most = MCC_FIRM_WAGE_MAX): ?string
{
    $hand = MCC_FIRMS[$kind]['posts'][$post][4];
    return $wage < 1 ? 'Name a wage.' : ($wage > intdiv($hand * $most, 100) ? 'For that post the most is ' . money_formatter(intdiv($hand * $most, 100)) . ' a day.' : null);
}

/** A player as a link, for an event about what they did: that is how it is known for a person's doing (event_rank()). */
function firm_by(int $userid): string
{
    global $db;
    return "<a href='viewuser.php?u={$userid}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid])) . '</a>';
}

/** Ask for a post at a wage. */
function firm_ask(int $userid, int $firm, string $post, int $wage): array|string
{
    global $db;
    $f = firm_get($firm);
    if ($f === null || $f['state'] !== 'open' || !isset(MCC_FIRMS[$f['kind']]['posts'][$post])) {
        return 'There is no such post.';
    }
    if ($f['owner'] === $userid) {
        return 'You own the place. You are already working too hard.';
    }
    if ($f['npc']) {                                          // they pay what they pay: nought asks for just that
        $most = resident_post_wage($f['kind'], $post, (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]));
        $wage = $wage === 0 ? $most : $wage;
        if (($why = $wage > $most ? 'To somebody of your level they pay ' . money_formatter($most) . ' a day for that, and no more.' : resident_firm_full($f, $post)) !== null) {
            return $why;
        }
    }
    if (($why = firm_wage_ok($f['kind'], $post, $wage)) !== null) {
        return $why;
    }
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = ?', [$userid]) > 0) {
        return 'You already have a post. Leave it first; it takes one press.';
    }
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_firm_asks` WHERE `userid` = ? AND `side` = 'asks'", [$userid]) >= MCC_FIRM_ASKS) {
        return 'You are waiting to hear from ' . MCC_FIRM_ASKS . ' companies already.';
    }
    if ($db->exec("INSERT IGNORE INTO `v4_firm_asks` (`firm`, `userid`, `post`, `wage`, `side`, `at`) VALUES (?, ?, ?, ?, 'asks', ?)", [$firm, $userid, $post, $wage, time()]) !== 1) {
        return 'There is something between you and them already. Settle that first.';
    }
    if ($f['npc']) {                                          // answered by resident_firms_step()
        return ['name' => $f['name'], 'post' => MCC_FIRMS[$f['kind']]['posts'][$post][0]];
    }
    event_add($f['owner'], firm_by($userid) . ' wants to work at ' . e($f['name']) . ". <a href='business.php?f={$firm}&amp;t=crew'>See who</a>");
    return ['name' => $f['name'], 'post' => MCC_FIRMS[$f['kind']]['posts'][$post][0]];
}

/** Ask a player to come and work at a post, or to agree to new terms at the one they hold. The company is locked. */
function firm_invite(array $f, int $who, string $username, string $post, int $wage): array|string
{
    global $db;
    if (!isset(MCC_FIRMS[$f['kind']]['posts'][$post])) {
        return 'There is no such post.';
    }
    if (($why = firm_wage_ok($f['kind'], $post, $wage, $who === $f['owner'] ? MCC_FIRM_WAGE_MAX : MCC_FIRM_MANAGER_WAGE)) !== null) {
        return $why;
    }
    $u = $db->row('SELECT `userid`, `username` FROM `users` WHERE `username` = ? AND `user_level` <> 0', [$username]);
    if ($u === null || (int)$u['userid'] === $f['owner']) {
        return 'Nobody by that name is looking for work.';
    }
    $at = $db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [(int)$u['userid']]);
    if ($at === null && firm_free($f, $post) < 1) {
        return 'Every place at that post is taken by a player.';
    }
    $db->run("INSERT INTO `v4_firm_asks` (`firm`, `userid`, `post`, `wage`, `side`, `at`) VALUES (?, ?, ?, ?, 'invited', ?) ON DUPLICATE KEY UPDATE `post` = VALUES(`post`), `wage` = VALUES(`wage`), `side` = 'invited', `at` = VALUES(`at`)",
        [$f['id'], (int)$u['userid'], $post, $wage, time()]);
    event_add((int)$u['userid'], firm_by($who) . ' offers you ' . money_formatter($wage) . ' a day as ' . strtolower(MCC_FIRMS[$f['kind']]['posts'][$post][0]) . ' at ' . e($f['name']) . ". <a href='firms.php?t=post'>Answer them</a>");
    return ['name' => $u['username']];
}

/** Places at a post not held by a player. */
function firm_free(array $f, string $post): int
{
    global $db;
    return (firm_places($f['kind'], $f['size'])[$post] ?? 0) - (int)$db->value('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `firm` = ? AND `post` = ?', [$f['id'], $post]);
}

/** Two sides have agreed: take somebody on at the terms written down. The company is locked. */
function firm_hire(array $f, array $ask): array|string
{
    global $db;
    $uid = (int)$ask['userid'];
    if ($uid === (int)$f['owner']) {                           // they asked, or were asked, before it was theirs
        return 'You own the place. You are already working too hard.';
    }
    if ($db->exec('DELETE FROM `v4_firm_asks` WHERE `id` = ?', [$ask['id']]) !== 1) {
        return 'That has been settled already.';
    }
    $has = $db->row('SELECT `firm`, `post` FROM `v4_firm_staff` WHERE `userid` = ? FOR UPDATE', [$uid]);
    if ($has !== null && ((int)$has['firm'] !== $f['id'])) {
        return 'They have a post somewhere else. They would have to leave it first.';
    }
    if (($has === null || $has['post'] !== $ask['post']) && firm_free($f, $ask['post']) < 1) {
        return 'Every place at that post is taken.';
    }
    [$courses, $knows] = firm_school($uid, $f['kind'], $ask['post']);
    if ($has !== null) {
        $db->exec('UPDATE `v4_firm_staff` SET `taught` = IF(`post` = ?, `taught`, 0), `lesson` = IF(`post` = ?, `lesson`, 0), `post` = ?, `wage` = ?, `courses` = ?, `knows` = ? WHERE `userid` = ?', [$ask['post'], $ask['post'], $ask['post'], (int)$ask['wage'], $courses, (int)$knows, $uid]);
    } else {
        $db->run('INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`, `courses`, `knows`, `turn_day`) VALUES (?, ?, ?, ?, ?, ?, ?, COALESCE((SELECT MAX(`day`) FROM `v4_firm_turns` WHERE `userid` = ?), 0))', [$uid, $f['id'], $ask['post'], (int)$ask['wage'], time(), $courses, (int)$knows, $uid]);
    }
    $db->exec("DELETE FROM `v4_firm_asks` WHERE `userid` = ? AND `side` = 'asks'", [$uid]);
    return ['userid' => $uid, 'post' => MCC_FIRMS[$f['kind']]['posts'][$ask['post']][0], 'wage' => (int)$ask['wage'], 'name' => $f['name']];
}

/** The company says yes to somebody who asked. $wage is the wage it was shown. */
function firm_take_on(array $f, int $who, int $ask, int $wage): array|string
{
    global $db;
    $a = $db->row("SELECT * FROM `v4_firm_asks` WHERE `id` = ? AND `firm` = ? AND `side` = 'asks'", [$ask, $f['id']]);
    if ($a === null || (int)$a['wage'] !== $wage) {
        return 'They are not asking any more.';
    }
    if ($who !== $f['owner'] && ($why = firm_wage_ok($f['kind'], $a['post'], $wage, MCC_FIRM_MANAGER_WAGE)) !== null) {
        return $why . ' The owner can agree to more.';
    }
    $out = firm_hire($f, $a);
    if (is_array($out)) {
        event_add($out['userid'], ($f['npc'] ? 'You start at ' : firm_by($who) . ' took you on at ') . e($f['name']) . ' as ' . strtolower($out['post']) . ', at ' . money_formatter($out['wage']) . " a day. <a href='firms.php?t=post'>Your post</a>");
    }
    return $out;
}

/** A player says yes to a company. */
function firm_accept(int $userid, int $ask, int $wage): array|string
{
    global $db;
    $out = 'They are not offering that any more.';
    $firm = (int)$db->value("SELECT `firm` FROM `v4_firm_asks` WHERE `id` = ? AND `userid` = ? AND `side` = 'invited'", [$ask, $userid], 0);
    $db->attempt(function () use ($db, $userid, $ask, $wage, $firm, &$out) {
        $f = $firm > 0 ? firm_get($firm, true) : null;
        $a = $f === null ? null : $db->row("SELECT * FROM `v4_firm_asks` WHERE `id` = ? AND `userid` = ? AND `side` = 'invited' FOR UPDATE", [$ask, $userid]);
        if ($a === null || $f['state'] !== 'open' || (int)$a['wage'] !== $wage) {
            return false;
        }
        $out = firm_hire($f, $a);
        return is_array($out);
    });
    if (is_array($out)) {
        $db->run('UPDATE `v4_firms` SET `ver` = `ver` + 1 WHERE `id` = ?', [$firm]);
    }
    return $out;
}

/** Drop an ask or an invitation, from either side. */
function firm_ask_drop(int $id, int $userid, int $firm = 0): bool
{
    global $db;
    return $firm > 0 ? $db->exec('DELETE FROM `v4_firm_asks` WHERE `id` = ? AND `firm` = ?', [$id, $firm]) === 1 : $db->exec('DELETE FROM `v4_firm_asks` WHERE `id` = ? AND `userid` = ?', [$id, $userid]) === 1;
}

/** Somebody goes, by their own choice or not: paid for the hours of today they worked. The company is locked. */
function firm_part(array &$f, array $s): int
{
    global $db;
    if ($db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$s['userid'], $f['id']]) !== 1) {
        return 0;
    }
    $last = min(firm_today() - 1, max($f['day'], firm_today() - MCC_FIRM_SHUTTERS));      // the days since the last one that was closed: a company of residents can shut before yesterday has been
    $from = max((int)$s['since'], firm_midnight($last));
    $due = $f['state'] === 'open' ? (int)floor((int)$s['wage'] * max(0, time() - $from) / 86400) : 0;
    $paid = min($due, $f['till']);
    if ($paid > 0) {
        $f['till'] -= $paid;
        firm_wage_give($f, (int)$s['userid'], $paid);
        firm_book($f['id'], ['wages' => $paid]);
    }
    if ($due > $paid && !firm_wage_resident($f, (int)$s['userid'])) {       // residents have what there is, and nothing is owed to them: firm_settle()
        $db->run('INSERT INTO `v4_firm_owed` (`firm`, `userid`, `amount`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + VALUES(`amount`)', [$f['id'], $s['userid'], $due - $paid]);
    }
    if ($f['manager'] === (int)$s['userid']) {
        $f['manager'] = 0;
    }
    return $paid;
}

/** Leave. Nobody can say no. */
function firm_leave(int $userid): array|string
{
    global $db;
    $firm = (int)$db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [$userid], 0);
    if ($firm === 0) {
        return 'You do not work anywhere.';
    }
    firm_settle($firm, 31);
    $out = 'You do not work there any more.';
    $db->attempt(function () use ($db, $userid, $firm, &$out) {
        $f = firm_get($firm, true);
        $s = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ? FOR UPDATE', [$userid, $firm]);
        if ($f === null || $s === null) {
            return false;
        }
        $out = ['money' => firm_part($f, $s), 'name' => $f['name']];
        $db->exec("DELETE FROM `v4_firm_asks` WHERE `userid` = ? AND `firm` = ?", [$userid, $firm]);
        firm_save($f);
        if ($f['owner'] !== null) {
            event_add($f['owner'], '<a href=\'viewuser.php?u=' . $userid . '\'>' . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid])) . '</a> has left ' . e($f['name']) . '.');
        }
        return true;
    });
    return $out;
}

/** The owner's side of the crew: let somebody go, raise a wage at once, or make somebody manager. The company is locked. */
function firm_crew_change(array &$f, string $what, int $uid, int $wage = 0): array|string
{
    global $db;
    if ($what === 'manager' && $uid === 0) {
        $f['manager'] = 0;
        return ['name' => ''];
    }
    $s = $db->row('SELECT `s`.*, `u`.`username` FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`userid` = ? AND `s`.`firm` = ? FOR UPDATE', [$uid, $f['id']]);
    if ($s === null) {
        return 'They do not work here.';
    }
    if ($what === 'fire') {
        $paid = firm_part($f, $s);
        event_add($uid, 'You no longer work at ' . e($f['name']) . '. You were paid ' . money_formatter($paid) . ' for today.');
        return ['name' => $s['username'], 'paid' => $paid];
    }
    if ($what === 'manager') {
        $f['manager'] = $uid;
        event_add($uid, firm_by((int)$f['owner']) . ' has made you the manager of ' . e($f['name']) . ". <a href='business.php?f={$f['id']}'>To work</a>");
        return ['name' => $s['username']];
    }
    if (($why = firm_wage_ok($f['kind'], $s['post'], $wage)) !== null) {
        return $why;
    }
    if ($wage <= (int)$s['wage']) {
        return 'A wage goes up on your word alone. To bring it down, send them new terms and let them answer.';
    }
    $db->exec('UPDATE `v4_firm_staff` SET `wage` = ? WHERE `userid` = ?', [$wage, $uid]);
    event_add($uid, firm_by((int)$f['owner']) . ' raised your wage at ' . e($f['name']) . ' to ' . money_formatter($wage) . ' a day.');
    return ['name' => $s['username'], 'wage' => $wage];
}

/** The post a player holds, with the company, what they know and what they are owed, or null. One query. */
function firm_post_of(int $userid): ?array
{
    return once("firm_post_{$userid}", fn () => firm_post_told(beside_row('post', $userid)));
}
beside('post', "`ps`.*, `pf`.`name`, `pf`.`kind`, `pf`.`size`, `pf`.`owner`, `pf`.`manager`, `pf`.`state`, `pf`.`stars`, `pf`.`st` REGEXP '\"shut\": *[1-9]' AS `barred`, COALESCE(`pk`.`skill`, 0) AS `skill`, COALESCE(`po`.`amount`, 0) AS `owed`, (SELECT `pb`.`username` FROM `users` AS `pb` WHERE `pb`.`userid` = `pf`.`owner`) AS `boss`",
    'LEFT JOIN `v4_firm_staff` AS `ps` ON `ps`.`userid` = `w`.`who` LEFT JOIN `v4_firms` AS `pf` ON `pf`.`id` = `ps`.`firm` LEFT JOIN `v4_firm_skill` AS `pk` ON `pk`.`userid` = `ps`.`userid` AND `pk`.`kind` = `pf`.`kind`
        LEFT JOIN `v4_firm_owed` AS `po` ON `po`.`firm` = `ps`.`firm` AND `po`.`userid` = `ps`.`userid`', fn (int $id, array $r) => once("firm_post_{$id}", fn () => firm_post_told($r)));

/** Nobody has a post in a company that is not there. */
function firm_post_told(array $r): ?array
{
    return $r['userid'] === null || $r['name'] === null ? null : $r;
}

/** What a trade has taught somebody: a third of its perk on the first day, all of it at 60 out of 100. */
function firm_perk(string $kind, int $skill): int
{
    return (int)ceil(MCC_FIRMS[$kind]['perk'][1] * min(1, 0.34 + $skill / 90));
}

/** Small and useful, while you hold the post: what serving in each kind of company does for the rest of your life. */
function firm_bonus(int $userid, string $kind): int
{
    $p = firm_post_of($userid);
    return $p === null || $p['state'] !== 'open' || !isset(MCC_FIRMS[$p['kind']]) || MCC_FIRMS[$p['kind']]['perk'][0] !== $kind || (int)$p['since'] > time() - 86400 ? 0 : firm_perk($p['kind'], (int)$p['skill']);
}
bonus_provide('firm_bonus', 'Your companies', 'firms.php');

/** What wants its owner's or manager's attention, for the dashboard: ['firm' => id, 'title', 'text', 'urgent'], or null. One query. */
function firm_waiting(int $userid): ?array
{
    $best = null;
    foreach (firm_mine($userid) as $f) {
        $say = null;
        if ($f['state'] === 'quiet') {
            $say = ['weight' => 62, 'title' => e($f['name']) . ' has its shutters down', 'text' => 'It costs nothing like that, and earns nothing.', 'do' => 'Open up'];
        } elseif (array_filter($f['st']['units'], fn (array $u): bool => ($u['s'] ?? '') === 'kick')) {
            $say = ['weight' => 97, 'title' => 'A well is kicking', 'text' => 'Somebody at ' . e($f['name']) . ' has to decide.', 'do' => 'Decide'];
        } elseif (!empty($f['st']['event'])) {
            $say = ['weight' => 82, 'title' => MCC_FIRM_EVENTS[$f['st']['event']['key']]['who'] . ' is waiting at ' . e($f['name']), 'text' => 'It wants a decision before ' . firm_date($f['st']['event']['until'], 'l') . '.', 'do' => 'Decide'];
        } elseif (($matter = firm_thread_view($f)) !== null && $matter['picks'] && empty($f['st']['thread']['done'])) {
            $say = ['weight' => 81, 'title' => e($matter['title']) . ', at ' . e($f['name']), 'text' => $f['st']['thread']['key'] === 'strike' ? 'Nothing moves until it is settled.' : 'It wants you before ' . firm_date($f['st']['thread']['until'], 'l') . '.', 'do' => 'See to it'];
        } elseif ($f['tended'] < firm_today()) {
            $say = ['weight' => 58, 'title' => 'The books are in at ' . e($f['name']), 'text' => money_formatter($f['till']) . ' in the till.', 'do' => 'Look in'];
        }
        if ($say !== null && ($best === null || $say['weight'] > $best['weight'])) {
            $best = $say + ['firm' => $f['id']];
        }
    }
    return $best;
}
