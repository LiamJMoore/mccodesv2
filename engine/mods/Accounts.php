<?php
declare(strict_types=1);

/**
 * Accounts that look as if one person plays them. It gathers what the game already knows and says so in plain words;
 * it never punishes, limits or marks anybody by itself. Staff read it on staff_accounts.php and decide.
 *
 * What counts, for each pair of accounts:
 *   - the same device. Once a day a player's browser is known by a random number in a cookie. The game keeps only a
 *     fingerprint of that number, nothing about the browser, and forgets it MCC_ACCT_DAYS after it was last seen;
 *   - the same address (the three the game has always kept for each account);
 *   - gifts that only ever go one way.
 * What counts against it: being in the same gang, or married in the game, where giving is ordinary.
 *
 * People in one home share an address, and often a device. Staff who are satisfied of that mark them as a household,
 * and those accounts are not put together again on each other's account. A new one joining them still is.
 */
const MCC_ACCT_DAYS = 90;                  // how far back anything here looks, and how long a device mark is kept
const MCC_ACCT_CROWD = 12;                 // an address or device used by more accounts than this says nothing about any of them
const MCC_ACCT_BUSY = 5;                   // ...and by more than this, it counts for half
const MCC_ACCT_GIFTS = 5;                  // gifts one way before they are worth a mention
const MCC_ACCT_BACK = 10;                  // ...of which at most one in this many came back
const MCC_ACCT_SHOWN = 30;                 // groups on the page, strongest first
const MCC_ACCT_POINTS = ['device' => 5, 'address' => 2, 'signup' => 1, 'gifts' => 3, 'gift_address' => 1];
const MCC_ACCT_STRONG = 7;                 // a device and an address, or a device and gifts
const MCC_ACCT_FAIR = 4;
const MCC_ACCT_NOT_ADDRESSES = ['', '127.0.0.1', '::1', '0.0.0.0'];      // what an account made by staff, or a game behind a proxy, has

/** Remember which device this account was used from. engine/boot.php calls it on every page; it does something once a day. */
function accounts_mark(int $userid): void
{
    global $db;
    $today = date('Y-m-d');
    if (($_SESSION['mcc_marked'] ?? '') === $today || headers_sent()) {
        return;
    }
    $_SESSION['mcc_marked'] = $today;
    $number = $_COOKIE['mccdevice'] ?? '';
    if (!is_string($number) || !preg_match('/^[0-9a-f]{32}$/', $number)) {
        $number = bin2hex(random_bytes(16));
    }
    setcookie('mccdevice', $number, ['expires' => time() + MCC_ACCT_DAYS * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
    $now = time();
    $db->run('INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `last_at` = VALUES(`last_at`)',
        [accounts_device($number), $userid, $now, $now]);
    $asked = $db->num_queries;
    accounts_forget($now);
    proof_forget($now);
    deals_forget($now);
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;          // tidying up after everybody, not this player's page
}

/** The fingerprint of a device's number, or '' when it is not one. */
function accounts_device(string $number): string
{
    global $_CONFIG;
    return preg_match('/^[0-9a-f]{32}$/D', $number) === 1 ? substr(hash_hmac('sha256', $number, 'device' . ($_CONFIG['code'] ?? '')), 0, 32) : '';
}

/** Clear the marks nobody has used for 90 days. */
function accounts_forget(?int $now = null): int
{
    global $db;
    return $db->exec('DELETE FROM `v4_marks` WHERE `last_at` < ?', [($now ?? time()) - MCC_ACCT_DAYS * 86400]);
}

/** Every pair of accounts with something in common: "3-17" => ['score' => 7, 'why' => ['Same device...', ...]]. */
function accounts_pairs(int $now): array
{
    global $db;
    $since = $now - MCC_ACCT_DAYS * 86400;
    $crowd = MCC_ACCT_CROWD;
    $pairs = [];
    $add = function (int $a, int $b, int $points, string $why) use (&$pairs): void {
        $key = min($a, $b) . '-' . max($a, $b);
        $pairs[$key] ??= ['score' => 0, 'why' => []];
        $pairs[$key]['score'] += $points;
        $pairs[$key]['why'][] = $why;
    };
    /** Give points to each pair in a list of accounts that share something. */
    $all = function (string $who, int $points, callable $words) use ($add): void {
        $ids  = array_map('intval', explode(',', $who));
        $busy = count($ids) > MCC_ACCT_BUSY;
        foreach ($ids as $i => $a) {
            foreach (array_slice($ids, $i + 1) as $b) {
                $add($a, $b, $busy ? intdiv($points + 1, 2) : $points, $words() . ($busy ? ', along with ' . (count($ids) - 2) . ' other accounts' : ''));
            }
        }
    };
    foreach ($db->all("SELECT GROUP_CONCAT(`m`.`userid` ORDER BY `m`.`userid`) AS `who`, MAX(`m`.`last_at`) AS `last` FROM `v4_marks` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid`
            WHERE `m`.`last_at` > ? GROUP BY `m`.`mark` HAVING COUNT(*) BETWEEN 2 AND {$crowd} ORDER BY `last` DESC LIMIT 2000", [$since]) as $r) {
        $words = fn (): string => 'Played on the same device, last on ' . date('j F', (int)$r['last']);
        $ids   = array_map('intval', explode(',', $r['who']));
        // two people may share several devices: only the first found counts
        foreach ($ids as $i => $a) {
            foreach (array_slice($ids, $i + 1) as $b) {
                if (!str_starts_with($pairs[min($a, $b) . '-' . max($a, $b)]['why'][0] ?? '', 'Played on')) {
                    $all("{$a},{$b}", count($ids) > MCC_ACCT_BUSY ? 3 : MCC_ACCT_POINTS['device'], $words);
                }
            }
        }
    }
    $not = "'" . implode("', '", MCC_ACCT_NOT_ADDRESSES) . "'";
    foreach ($db->all("SELECT `ip`, GROUP_CONCAT(DISTINCT `userid` ORDER BY `userid`) AS `who` FROM (
                SELECT `userid`, `lastip` AS `ip` FROM `users` WHERE `user_level` > 0 AND `laston` > ? UNION ALL
                SELECT `userid`, `lastip_login` FROM `users` WHERE `user_level` > 0 AND `laston` > ? UNION ALL
                SELECT `userid`, `lastip_signup` FROM `users` WHERE `user_level` > 0 AND `laston` > ?) AS `x`
            WHERE `ip` NOT IN ({$not}) GROUP BY `ip` HAVING COUNT(DISTINCT `userid`) BETWEEN 2 AND {$crowd} LIMIT 2000", [$since, $since, $since]) as $r) {
        $all($r['who'], MCC_ACCT_POINTS['address'], fn (): string => 'Played from the same address, ' . $r['ip']);
    }
    foreach ($db->all("SELECT `lastip_signup` AS `ip`, GROUP_CONCAT(`userid` ORDER BY `userid`) AS `who` FROM `users` WHERE `user_level` > 0 AND `laston` > ? AND `lastip_signup` NOT IN ({$not})
            GROUP BY `lastip_signup` HAVING COUNT(*) BETWEEN 2 AND " . MCC_ACCT_BUSY . ' LIMIT 2000', [$since]) as $r) {
        $all($r['who'], MCC_ACCT_POINTS['signup'], fn (): string => 'Both signed up from ' . $r['ip']);
    }
    foreach (accounts_gifts($since) as $g) {
        $sent = [];
        foreach (['money' => fn ($n) => money_formatter($n), 'crystals' => fn ($n) => number_format($n) . ' gold', 'items' => fn ($n) => number_format($n) . ($n === 1 ? ' item' : ' items')] as $what => $say) {
            if ($g[$what] > 0) {
                $sent[] = $say($g[$what]);
            }
        }
        $add($g['from'], $g['to'], MCC_ACCT_POINTS['gifts'], "{$g['n']} gifts one way, from [{$g['from']}] to [{$g['to']}]: " . implode(', ', $sent) . '. ' . ($g['back'] === 0 ? 'Nothing came back' : ($g['back'] === 1 ? 'One came back' : "{$g['back']} came back")));
        if ($g['same'] > 0) {
            $add($g['from'], $g['to'], MCC_ACCT_POINTS['gift_address'], $g['same'] === 1 ? 'One of those gifts was sent while both were at the same address' : "{$g['same']} of those gifts were sent while both were at the same address");
        }
    }
    return $pairs;
}

/** Gifts that run one way between two players since a time: from, to, n, money, gold, items, same (address), back. */
function accounts_gifts(int $since): array
{
    global $db;
    $not   = "'" . implode("', '", MCC_ACCT_NOT_ADDRESSES) . "'";
    $gifts = "SELECT `cxFROM` AS `f`, `cxTO` AS `t`, `cxAMOUNT` AS `m`, 0 AS `c`, 0 AS `i`, (`cxFROMIP` = `cxTOIP` AND `cxFROMIP` NOT IN ({$not})) AS `s` FROM `cashxferlogs` WHERE `cxTIME` > ?
        UNION ALL SELECT `cxFROM`, `cxTO`, `cxAMOUNT`, 0, 0, (`cxFROMIP` = `cxTOIP` AND `cxFROMIP` NOT IN ({$not})) FROM `bankxferlogs` WHERE `cxTIME` > ?
        UNION ALL SELECT `cxFROM`, `cxTO`, 0, `cxAMOUNT`, 0, (`cxFROMIP` = `cxTOIP` AND `cxFROMIP` NOT IN ({$not})) FROM `crystalxferlogs` WHERE `cxTIME` > ?
        UNION ALL SELECT `ixFROM`, `ixTO`, 0, 0, `ixQTY`, (`ixFROMIP` = `ixTOIP` AND `ixFROMIP` NOT IN ({$not})) FROM `itemxferlogs` WHERE `ixTIME` > ?";
    $since4 = [$since, $since, $since, $since];
    $many   = $db->all("SELECT `f`, `t`, COUNT(*) AS `n`, SUM(`m`) AS `money`, SUM(`c`) AS `crystals`, SUM(`i`) AS `items`, SUM(`s`) AS `same` FROM ({$gifts}) AS `g`
        INNER JOIN `users` AS `a` ON `a`.`userid` = `g`.`f` INNER JOIN `users` AS `b` ON `b`.`userid` = `g`.`t` WHERE `f` <> `t` GROUP BY `f`, `t` HAVING COUNT(*) >= ? ORDER BY `n` DESC LIMIT 500", [...$since4, MCC_ACCT_GIFTS]);
    if (!$many) {
        return [];
    }
    $marks = implode(', ', array_fill(0, count($many), '(?, ?)'));
    $back  = [];
    foreach ($db->all("SELECT `f`, `t`, COUNT(*) AS `n` FROM ({$gifts}) AS `g` WHERE (`f`, `t`) IN ({$marks}) GROUP BY `f`, `t`", [...$since4, ...array_merge(...array_map(fn ($r) => [(int)$r['t'], (int)$r['f']], $many))]) as $r) {
        $back["{$r['t']}-{$r['f']}"] = (int)$r['n'];
    }
    $out = [];
    foreach ($many as $r) {
        $came = $back["{$r['f']}-{$r['t']}"] ?? 0;
        if ($came * MCC_ACCT_BACK <= (int)$r['n']) {
            $out[] = ['from' => (int)$r['f'], 'to' => (int)$r['t'], 'n' => (int)$r['n'], 'money' => (int)$r['money'], 'crystals' => (int)$r['crystals'], 'items' => (int)$r['items'], 'same' => (int)$r['same'], 'back' => $came];
        }
    }
    return $out;
}

/**
 * The groups staff may want to look at, strongest first:
 * ['who' => [userid => row], 'score', 'strength' => 'Strong', 'Fair' or 'Weak', 'pairs' => ["3-17" => [score, why, but]], 'notes', 'houses'].
 */
function accounts_groups(?int $now = null): array
{
    global $db;
    $now ??= time();
    $pairs = accounts_pairs($now);
    if (!$pairs) {
        return [];
    }
    $houses = [];
    foreach ($db->all('SELECT `userid`, `house` FROM `v4_household_members`') as $r) {
        $houses[(int)$r['userid']][(int)$r['house']] = true;
    }
    foreach (array_keys($pairs) as $key) {
        [$a, $b] = array_map('intval', explode('-', $key));
        if (array_intersect_key($houses[$a] ?? [], $houses[$b] ?? [])) {
            unset($pairs[$key]);                   // known to share a home
        }
    }
    $ids = [];
    foreach (array_keys($pairs) as $key) {
        foreach (explode('-', $key) as $id) {
            $ids[(int)$id] = true;
        }
    }
    if (!$ids) {
        return [];
    }
    $who = $married = [];
    foreach (array_chunk(array_keys($ids), 1000) as $some) {
        $marks = implode(', ', array_fill(0, count($some), '?'));
        foreach ($db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`signedup`, `u`.`gang`, `u`.`fedjail`, `g`.`gangNAME` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` IN ({$marks})", $some) as $r) {
            $who[(int)$r['userid']] = $r;
        }
        foreach ($db->all("SELECT `userid`, `spouse` FROM `v3_spouses` WHERE `userid` IN ({$marks})", $some) as $r) {
            $married[(int)$r['userid']] = (int)$r['spouse'];
        }
    }
    // what speaks against it, then join up the pairs that are left
    $head = [];
    $root = function (int $id) use (&$head): int {
        while (($head[$id] ?? $id) !== $id) {
            $id = $head[$id];
        }
        return $id;
    };
    foreach ($pairs as $key => &$p) {
        [$a, $b] = array_map('intval', explode('-', $key));
        $p['but'] = [];
        if (!isset($who[$a], $who[$b])) {
            $p['score'] = 0;
            continue;
        }
        if ((int)$who[$a]['gang'] > 0 && (int)$who[$a]['gang'] === (int)$who[$b]['gang']) {
            $p['but'][] = 'They are in the same gang, where giving is ordinary';
            $p['score']--;
        }
        if (($married[$a] ?? 0) === $b) {
            $p['but'][] = 'They are married in the game, where giving is ordinary';
            $p['score']--;
        }
        if ($p['score'] >= 2) {
            $head[$root($a)] = $root($b);
        }
    }
    unset($p);
    $groups = [];
    foreach ($pairs as $key => $p) {
        if ($p['score'] < 2) {
            continue;
        }
        [$a, $b] = array_map('intval', explode('-', $key));
        $g = $root($a);
        $groups[$g] ??= ['who' => [], 'score' => 0, 'pairs' => []];
        $groups[$g]['who'][$a] = $who[$a];
        $groups[$g]['who'][$b] = $who[$b];
        $groups[$g]['pairs'][$key] = $p;
        $groups[$g]['score'] = max($groups[$g]['score'], $p['score']);
    }
    usort($groups, fn (array $x, array $y): int => [$y['score'], count($y['who']), array_key_first($y['who'])] <=> [$x['score'], count($x['who']), array_key_first($x['who'])]);
    foreach ($groups as &$g) {
        ksort($g['who']);
        uasort($g['pairs'], fn (array $x, array $y): int => $y['score'] <=> $x['score']);
        $g['strength'] = $g['score'] >= MCC_ACCT_STRONG ? 'Strong' : ($g['score'] >= MCC_ACCT_FAIR ? 'Fair' : 'Weak');
        $g['houses'] = array_intersect_key($houses, $g['who']);
    }
    return $groups;
}

/** The notes staff have left on any of these accounts, oldest first. */
function accounts_notes(array $ids): array
{
    global $db;
    if (!$ids) {
        return [];
    }
    return $db->all('SELECT DISTINCT `n`.`id`, `n`.`author`, `n`.`at`, `n`.`text`, `u`.`username`, `o`.`userid` AS `on` FROM `v4_account_note_on` AS `o` INNER JOIN `v4_account_notes` AS `n` ON `n`.`id` = `o`.`note`
        LEFT JOIN `users` AS `u` ON `u`.`userid` = `n`.`author` WHERE `o`.`userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') ORDER BY `n`.`id`', array_values($ids));
}

/** The accounts a form names, as "3,17,20": two or more real ones, in order, or [] if it is anything else. */
function accounts_named(string $list): array
{
    global $db;
    if (!preg_match('/^\d{1,10}(,\d{1,10}){1,39}$/', $list)) {
        return [];
    }
    $ids = array_values(array_unique(array_map('intval', explode(',', $list))));
    sort($ids);
    $real = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids);
    return count($ids) > 1 && $real === count($ids) ? $ids : [];
}

/** Leave a note on every account in a group. Null when done, or why not. */
function accounts_note(array $ids, int $author, string $typed): ?string
{
    global $db;
    $text = typed_keep($typed);
    if (count($ids) < 2) {
        return 'Those accounts do not exist any more.';
    }
    if ($text === '' || strlen($text) > 1000) {
        return 'A note is 1 to 1,000 characters.';
    }
    return $db->transaction(function () use ($db, $ids, $author, $text): ?string {
        if (!staff_once('acctnote:' . implode(',', $ids) . ':' . $text, 300)) {
            return 'That note is already there.';
        }
        $note = $db->insert('v4_account_notes', ['author' => $author, 'at' => time(), 'text' => $text]);
        foreach ($ids as $id) {
            $db->insert('v4_account_note_on', ['userid' => $id, 'note' => $note]);
        }
        return null;
    });
}

/** Mark accounts as people who share a home. Null when done, or why not. */
function household_make(array $ids, int $by, string $typed): ?string
{
    global $db;
    $why = typed_keep($typed);
    if (count($ids) < 2) {
        return 'Those accounts do not exist any more.';
    }
    if ($why === '' || strlen($why) > 400) {
        return 'Say how you know, in up to 400 characters.';
    }
    return $db->transaction(function () use ($db, $ids, $by, $why): ?string {
        if (!staff_once('household:' . implode(',', $ids), 5) || household_same($ids)) {
            return 'Those accounts are already marked as a household.';
        }
        $house = $db->insert('v4_households', ['why' => $why, 'made_by' => $by, 'at' => time()]);
        foreach ($ids as $id) {
            $db->insert('v4_household_members', ['userid' => $id, 'house' => $house]);
        }
        return null;
    });
}

/** Whether one household already holds all of these. */
function household_same(array $ids): bool
{
    global $db;
    return $db->value('SELECT `house` FROM `v4_household_members` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') GROUP BY `house` HAVING COUNT(*) = ?', [...$ids, count($ids)]) !== null;
}

function household_end(int $house): ?array
{
    global $db;
    return $db->transaction(function () use ($db, $house): ?array {
        $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_household_members` WHERE `house` = ? ORDER BY `userid` FOR UPDATE', [$house]), 'userid'));
        if ($db->exec('DELETE FROM `v4_households` WHERE `id` = ?', [$house]) !== 1) {
            return null;
        }
        $db->exec('DELETE FROM `v4_household_members` WHERE `house` = ?', [$house]);
        return $ids;
    });
}

/** Every household, newest first, with its members. */
function households(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `h`.*, `u`.`username` FROM `v4_households` AS `h` LEFT JOIN `users` AS `u` ON `u`.`userid` = `h`.`made_by` ORDER BY `h`.`id` DESC LIMIT 200') as $h) {
        $out[(int)$h['id']] = $h + ['who' => []];
    }
    if ($out) {
        foreach ($db->all('SELECT `m`.`house`, `m`.`userid`, `u`.`username` FROM `v4_household_members` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` ORDER BY `m`.`userid`') as $m) {
            if (isset($out[(int)$m['house']])) {
                $out[(int)$m['house']]['who'][(int)$m['userid']] = $m['username'];
            }
        }
    }
    return $out;
}

/**
 * Whether this account shares a device or an address with any of the others, by the rules of accounts_shared() below, which weighs every pair of them.
 * One query however many there are, and one more when an address is shared.
 */
function accounts_shares(int $userid, array $others): bool
{
    global $db;
    $others = array_values(array_diff(array_unique(array_map('intval', $others)), [$userid]));
    if (!$others) {
        return false;
    }
    [$in, $since] = [implode(', ', $others), time() - MCC_ACCT_DAYS * 86400];
    $rows = $db->all("SELECT `userid`, `lastip`, `lastip_login`, `userid` <> ? AND EXISTS (SELECT 1 FROM `v4_marks` AS `a` INNER JOIN `v4_marks` AS `b` ON `b`.`mark` = `a`.`mark` WHERE `a`.`userid` = ? AND `b`.`userid` = `users`.`userid` AND `a`.`last_at` > ? AND `b`.`last_at` > ?) AS `device`
        FROM `users` WHERE `userid` IN ({$in}, ?)", [$userid, $userid, $since, $since, $userid]);
    $at = fn (array $r): array => array_diff(array_unique([(string)$r['lastip'], (string)$r['lastip_login']]), MCC_ACCT_NOT_ADDRESSES);
    $mine = array_merge([], ...array_map($at, array_filter($rows, fn (array $r): bool => (int)$r['userid'] === $userid)));
    $near = [];
    foreach ($rows as $r) {
        if ((int)$r['device'] === 1) {
            return true;
        }
        if ((int)$r['userid'] !== $userid) {
            foreach (array_intersect($at($r), $mine) as $ip) {
                $near[$ip][] = (int)$r['userid'];
            }
        }
    }
    if (!$near) {
        return false;
    }
    $ask = $with = [];
    foreach (array_keys($near) as $ip) {
        $ask[] = "SELECT 'at' AS `what`, ? AS `ip`, COUNT(*) AS `n` FROM `users` WHERE `lastip` = ? OR `lastip_login` = ?";
        array_push($with, (string)$ip, (string)$ip, (string)$ip);
    }
    $ask[] = "SELECT 'home', '', `b`.`userid` FROM `v4_household_members` AS `a` INNER JOIN `v4_household_members` AS `b` ON `b`.`house` = `a`.`house` WHERE `a`.`userid` = ? AND `b`.`userid` IN ({$in})";
    $home = $crowd = [];
    foreach ($db->all(implode(' UNION ALL ', $ask), [...$with, $userid]) as $r) {
        if ($r['what'] === 'home') {
            $home[] = (int)$r['n'];
        } elseif ((int)$r['n'] > MCC_ACCT_CROWD) {
            $crowd[(string)$r['ip']] = true;
        }
    }
    foreach ($near as $ip => $who) {
        if (!isset($crowd[$ip]) && array_diff($who, $home)) {
            return true;
        }
    }
    return false;
}

/**
 * Which of these accounts should not sit across a table from each other: ["3-17" => 'device' or 'address', ...], smaller number first.
 * A device counts whoever uses it, since one screen would see both hands. An address counts unless it is a crowd's, or staff
 * have marked the two as a household. One or two queries; a third only when an address is shared.
 */
function accounts_shared(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (count($ids) < 2) {
        return [];
    }
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    $by = $found = [];
    foreach ($db->all("SELECT `mark`, `userid` FROM `v4_marks` WHERE `userid` IN ({$marks}) AND `last_at` > ?", [...$ids, time() - MCC_ACCT_DAYS * 86400]) as $r) {
        $by['device'][$r['mark']][] = (int)$r['userid'];
    }
    foreach ($db->all("SELECT `userid`, `lastip`, `lastip_login` FROM `users` WHERE `userid` IN ({$marks})", $ids) as $r) {
        foreach (array_unique([$r['lastip'], $r['lastip_login']]) as $ip) {
            if (!in_array((string)$ip, MCC_ACCT_NOT_ADDRESSES, true)) {
                $by['address'][$ip][] = (int)$r['userid'];
            }
        }
    }
    foreach (['device', 'address'] as $what) {
        foreach ($by[$what] ?? [] as $key => $who) {
            if (count($who) < 2 || ($what === 'address' && (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `lastip` = ? OR `lastip_login` = ?', [(string)$key, (string)$key]) > MCC_ACCT_CROWD)) {
                continue;
            }
            sort($who);
            foreach ($who as $i => $a) {
                foreach (array_slice($who, $i + 1) as $b) {
                    if ($what === 'device' || (!isset($found["{$a}-{$b}"]) && !household_same([$a, $b]))) {
                        $found["{$a}-{$b}"] ??= $what;
                    }
                }
            }
        }
    }
    return $found;
}

/**
 * The other accounts that look like this player's own: the same device, or the same address. Staff's households are let off, and so is an
 * address that a crowd uses, unless $crowds. Nobody who has not been seen for MCC_ACCT_DAYS is among them. At most five queries.
 */
function accounts_others(int $userid, bool $crowds = false): array
{
    global $db;
    $since = time() - MCC_ACCT_DAYS * 86400;
    $out = array_column($db->all('SELECT DISTINCT `y`.`userid` FROM `v4_marks` AS `x` INNER JOIN `v4_marks` AS `y` ON `y`.`mark` = `x`.`mark` AND `y`.`userid` <> `x`.`userid` WHERE `x`.`userid` = ? AND `x`.`last_at` > ? AND `y`.`last_at` > ?', [$userid, $since, $since]), 'userid', 'userid');
    $me = $db->row('SELECT `lastip`, `lastip_login` FROM `users` WHERE `userid` = ?', [$userid]) ?? [];
    foreach (array_diff(array_unique($me), MCC_ACCT_NOT_ADDRESSES) as $ip) {
        $here = array_column($db->all('SELECT `userid`, `laston` FROM `users` WHERE (`lastip` = ? OR `lastip_login` = ?) AND `userid` <> ?', [$ip, $ip, $userid]), 'laston', 'userid');
        $seen = array_keys(array_filter($here, fn (int|string $at): bool => (int)$at > $since));
        $out += $crowds || count($here) < MCC_ACCT_CROWD ? array_combine($seen, $seen) : [];
    }
    if ($out) {
        $home = array_column($db->all('SELECT `y`.`userid` FROM `v4_household_members` AS `x` INNER JOIN `v4_household_members` AS `y` ON `y`.`house` = `x`.`house` WHERE `x`.`userid` = ?', [$userid]), 'userid');
        $out = array_diff($out, $home);
    }
    return array_values(array_map('intval', $out));
}

/**
 * How many people these accounts are: [account => the account that stands for whoever it is], so count(array_unique()) is the number.
 * Two that share a device or an address are one, unless staff have marked them as a household. An address that a crowd uses says
 * nothing about any two of them, but it is never more than MCC_ACCT_BUSY people here. Three queries, and one for each address that is shared.
 */
function accounts_hands(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    sort($ids);
    if (count($ids) < 2) {
        return array_combine($ids, $ids);
    }
    $in = implode(', ', array_fill(0, count($ids), '?'));
    $keys = $home = $used = $crowd = $seen = $out = [];
    foreach ($db->all("SELECT `mark`, `userid` FROM `v4_marks` WHERE `userid` IN ({$in}) AND `last_at` > ?", [...$ids, time() - MCC_ACCT_DAYS * 86400]) as $r) {
        $keys[(int)$r['userid']][] = 'd ' . $r['mark'];
    }
    foreach ($db->all("SELECT `userid`, `lastip`, `lastip_login` FROM `users` WHERE `userid` IN ({$in})", $ids) as $r) {
        foreach (array_diff(array_unique([$r['lastip'], $r['lastip_login']]), MCC_ACCT_NOT_ADDRESSES) as $ip) {
            $keys[(int)$r['userid']][] = 'a ' . $ip;
            $used[$ip] = ($used[$ip] ?? 0) + 1;
        }
    }
    foreach ($db->all("SELECT `userid`, `house` FROM `v4_household_members` WHERE `userid` IN ({$in})", $ids) as $r) {
        $home[(int)$r['userid']][] = (int)$r['house'];
    }
    foreach (array_filter($used, fn (int $n): bool => $n > 1) as $ip => $n) {
        $crowd["a {$ip}"] = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `lastip` = ? OR `lastip_login` = ?', [(string)$ip, (string)$ip]) > MCC_ACCT_CROWD;
    }
    foreach ($ids as $id) {
        $hand = $id;
        foreach ($keys[$id] ?? [] as $key) {
            foreach ($crowd[$key] ?? false ? (count($seen[$key] ?? []) < MCC_ACCT_BUSY ? [] : array_slice($seen[$key], 0, 1)) : $seen[$key] ?? [] as $who) {
                if (!array_intersect($home[$id] ?? [], $home[$who] ?? [])) {
                    $hand = $who;
                    break 2;
                }
            }
        }
        foreach ($keys[$id] ?? [] as $key) {
            $seen[$key][$hand] = $hand;
        }
        $out[$id] = $hand;
    }
    return $out;
}

/**
 * Which of $others look like the same person's accounts as this one: accounts_shared() for one against many, in one query, or two when an address may be a crowd's.
 * It differs in one thing. At a crowd's address, somebody who also signed up from the same address as this player, within a week of them, still counts:
 * otherwise a thirteenth account would hide the other twelve. It is for sharing out what one person may do in a day, where being wrongly matched costs little; it accuses nobody.
 */
function accounts_kin(int $player, array $others): array
{
    global $db;
    $others = array_values(array_diff(array_unique(array_map('intval', $others)), [$player]));
    if (!$others) {
        return [];
    }
    $not = implode(', ', array_fill(0, count(MCC_ACCT_NOT_ADDRESSES), '?'));
    $from = time() - MCC_ACCT_DAYS * 86400;
    $rows = $db->all("SELECT * FROM (SELECT `o`.`userid`, `m`.`lastip` AS `here`, `m`.`lastip_login` AS `there`,
            `m`.`lastip` NOT IN ({$not}) AND `m`.`lastip` IN (`o`.`lastip`, `o`.`lastip_login`) AS `at_here`, `m`.`lastip_login` NOT IN ({$not}) AND `m`.`lastip_login` IN (`o`.`lastip`, `o`.`lastip_login`) AS `at_there`,
            `m`.`lastip_signup` = `o`.`lastip_signup` AND `m`.`lastip_signup` NOT IN ({$not}) AND ABS(CAST(`m`.`signedup` AS SIGNED) - CAST(`o`.`signedup` AS SIGNED)) < 604800 AS `signup`,
            EXISTS (SELECT 1 FROM `v4_marks` AS `x` INNER JOIN `v4_marks` AS `y` ON `y`.`mark` = `x`.`mark` WHERE `x`.`userid` = `m`.`userid` AND `y`.`userid` = `o`.`userid` AND `x`.`last_at` > ? AND `y`.`last_at` > ?) AS `device`,
            EXISTS (SELECT 1 FROM `v4_household_members` AS `x` INNER JOIN `v4_household_members` AS `y` ON `y`.`house` = `x`.`house` WHERE `x`.`userid` = `m`.`userid` AND `y`.`userid` = `o`.`userid`) AS `house`
        FROM `users` AS `m` INNER JOIN `users` AS `o` ON `o`.`userid` IN (" . implode(', ', array_fill(0, count($others), '?')) . ") WHERE `m`.`userid` = ?) AS `k`
        WHERE `device` = 1 OR (`house` = 0 AND (`at_here` = 1 OR `at_there` = 1))", [...MCC_ACCT_NOT_ADDRESSES, ...MCC_ACCT_NOT_ADDRESSES, ...MCC_ACCT_NOT_ADDRESSES, $from, $from, ...$others, $player]);
    $out = [];
    $crowd = null;
    foreach ($rows as $r) {
        if ((int)$r['device'] !== 1 && (int)$r['signup'] !== 1) {
            $crowd ??= $db->row('SELECT SUM(? IN (`lastip`, `lastip_login`)) AS `at_here`, SUM(? IN (`lastip`, `lastip_login`)) AS `at_there` FROM `users` WHERE `lastip` IN (?, ?) OR `lastip_login` IN (?, ?)', [$r['here'], $r['there'], $r['here'], $r['there'], $r['here'], $r['there']]);
            if (!((int)$r['at_here'] === 1 && (int)$crowd['at_here'] <= MCC_ACCT_CROWD) && !((int)$r['at_there'] === 1 && (int)$crowd['at_there'] <= MCC_ACCT_CROWD)) {
                continue;
            }
        }
        $out[] = (int)$r['userid'];
    }
    return $out;
}
