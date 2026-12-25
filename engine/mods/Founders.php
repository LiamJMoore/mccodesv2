<?php
declare(strict_types=1);

/**
 * LMCodes: the first hundred. A numbered stone in the founders' wall (founders.php) and beside the name.
 *
 * THE RULE, which the page states too. The city opened when its first player signed up. Whoever reaches level MCC_FOUNDER_LEVEL
 * within MCC_FOUNDER_DAYS of that moment (or, in a city that was older than that already when the wall went up, of the day it did), while there are stones left, gets the next number. There are MCC_FOUNDERS. A number is
 * never given twice, not even when its owner goes. Residents and staff get none (somebody who joins the staff later keeps theirs).
 *
 * One person, one number: an account that has been played on the same device as a founder gets none, unless staff have written the
 * two down as a household (staff_accounts.php). It is asked again each half hour, so that is enough to put it right.
 *
 * It is honour and nothing else: no page may ask founder_number() in order to give, sell or allow anything.
 */
const MCC_FOUNDERS = 100;
const MCC_FOUNDER_DAYS = 60;
const MCC_FOUNDER_LEVEL = 5;

/** How it stands, without a query: ['from' the moment the days are counted from or 0, 'until', 'given', 'open']. */
function founders_state(?int $now = null): array
{
    [$from, $given] = array_map('intval', explode(':', (string)($GLOBALS['set']['engine_founders'] ?? '')) + [0, 0]);
    $until = $from > 0 ? $from + MCC_FOUNDER_DAYS * 86400 : 0;
    return ['from' => $from, 'until' => $until, 'given' => $given, 'open' => $from > 0 && ($now ?? time()) < $until && $given < MCC_FOUNDERS];
}

/** Who wears a number: [userid => n]. Kept in a setting, because every name on every page asks. */
function founders_worn(): array
{
    $text = (string)($GLOBALS['set']['engine_founders_worn'] ?? '');
    static $was = null, $out = [];
    if ($was !== $text) {
        $was = $text;
        $out = [];
        foreach ($text === '' ? [] : explode(',', $text) as $pair) {
            [$id, $n] = explode(':', $pair) + ['0', '0'];
            $out[(int)$id] = (int)$n;
        }
    }
    return $out;
}

/** The stone itself: a keystone with its number cut in it. */
function founder_stone(int $n, int $height = 16): string
{
    $w = (int)round($height * 1.375);
    return "<svg class='fm' viewBox='0 0 22 16' width='{$w}' height='{$height}' style='vertical-align:-3px' role='img' aria-label='Founder, number {$n}'><title>Founder, number {$n}</title><path d='M.5.5h21l-2.500 15H3z' fill='#D8CDB4'/><path d='M3 15.500h16l.4-2.300H2.600z' fill='#A3967A'/><text x='11' y='11.300' text-anchor='middle' font-family='Barlow,Arial,sans-serif' font-weight='700' font-size='" . ($n > 99 ? 8.5 : 10) . "' fill='#1B1812'>{$n}</text></svg>";
}

/** What goes after a founder's name, or ''. No query. */
function founder_mark(int $userid): string
{
    $n = founders_worn()[$userid] ?? 0;
    return $n > 0 ? ' ' . founder_stone($n) : '';
}

/** Write down who wears what, and how many are gone, where every page finds it. */
function founders_note(): void
{
    global $db;
    $rows = $db->all('SELECT `n`, `userid`, `worn` FROM `v4_founders` ORDER BY `n`');
    setting_put('engine_founders_worn', implode(',', array_map(fn (array $r): string => "{$r['userid']}:{$r['n']}", array_filter($rows, fn (array $r): bool => (int)$r['worn'] === 1))));
    setting_put('engine_founders', founders_state()['from'] . ':' . count($rows));
}

/** Whether this account is another one of a person who has a number already. */
function founder_twice(int $userid): bool
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `f`.`userid` FROM `v4_marks` AS `a` INNER JOIN `v4_marks` AS `b` ON `b`.`mark` = `a`.`mark` INNER JOIN `v4_founders` AS `f` ON `f`.`userid` = `b`.`userid`
        WHERE `a`.`userid` = ? AND `b`.`userid` <> ? GROUP BY `f`.`userid`', [$userid, $userid]), 'userid'));
    foreach ($ids as $other) {
        if (!household_same([$userid, $other])) {
            return true;
        }
    }
    return false;
}

/** The next number for somebody who has earned it. Returns it, or 0. Safe to ask as often as you like. */
function founder_give(int $userid, ?int $now = null): int
{
    global $db;
    $now ??= time();
    $s = founders_state($now);
    if (!$s['open']) {
        return 0;
    }
    $u = $db->row('SELECT `username`, `level`, `user_level`, `fedjail`, `signedup` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null || (int)$u['user_level'] !== 1 || (int)$u['level'] < MCC_FOUNDER_LEVEL || (int)$u['fedjail'] > 0 || resident_named($u['username']) || cast_is($userid) || founder_twice($userid)) {
        return 0;
    }
    for ($try = 0; $try < 8; $try++) {                    // two people at the same moment: the second finds the number taken and asks for the next
        $n = (int)$db->value('SELECT MAX(`n`) FROM `v4_founders`') + 1;
        if ($n > MCC_FOUNDERS || $db->value('SELECT 1 FROM `v4_founders` WHERE `userid` = ?', [$userid]) !== null) {
            return 0;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_founders` (`n`, `userid`, `at`) VALUES (?, ?, ?)', [$n, $userid, $now]) === 1) {
            founders_note();
            event_add($userid, "There is a stone in <a href='founders.php'>the founders' wall</a> with your name on it. It is number <b>{$n}</b>, and there will only ever be " . MCC_FOUNDERS . '.');
            chronicle_add('founder', $userid, ['n' => $n], $now);
            return $n;
        }
    }
    return 0;
}

/** Reaching the level is noticed as it happens; the stone is cut when the page is done. */
function founder_grew(int $userid, string $stat, int $added, int $total): void
{
    if ($stat === 'level' && $total >= MCC_FOUNDER_LEVEL && $total - $added < MCC_FOUNDER_LEVEL && founders_state()['open']) {
        register_shutdown_function(fn () => backstage(fn () => founder_give($userid)));
    }
}
progress_listen('founder_grew');

/** The half-hourly round: sets the day the days are counted from, once; finds whoever was missed; and shuts the wall when it is over. */
function founders_round(int $now): void
{
    global $db;
    $s = founders_state($now);
    if ($s['from'] === 0) {
        [, $from] = chronicle_opened();
        if ($from === 0) {
            return;
        }
        if ($now >= $from + MCC_FOUNDER_DAYS * 86400) {
            $from = $now;                                 // the city is older than its wall: the days begin with the wall, or it would open shut
        }
        setting_put('engine_founders', "{$from}:0");
        $s = founders_state($now);
    }
    if ($s['open']) {
        foreach ($db->all('SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v4_founders` AS `f` ON `f`.`userid` = `u`.`userid` WHERE `u`.`level` >= ? AND `u`.`user_level` = 1 AND `f`.`n` IS NULL' . cast_not_sql() . ' ORDER BY `u`.`signedup`, `u`.`userid` LIMIT 200', [MCC_FOUNDER_LEVEL]) as $r) {
            founder_give((int)$r['userid'], $now);
        }
    } elseif ($s['given'] > 0) {
        chronicle_add('wall', 0, ['n' => $s['given']], min($now, max($s['until'], (int)$db->value('SELECT MAX(`at`) FROM `v4_founders`'))));
    }
}

/** Show it beside the name, or do not. */
function founder_wear(int $userid, bool $on): bool
{
    global $db;
    if ($db->exec('UPDATE `v4_founders` SET `worn` = ? WHERE `userid` = ? AND `worn` = ?', [$on ? 1 : 0, $userid, $on ? 0 : 1]) !== 1) {
        return false;
    }
    founders_note();
    return true;
}

/** Everybody in the wall: [n => row], with the name as it is now, or null for somebody who has gone. */
function founders_all(): array
{
    global $db;
    return array_column($db->all('SELECT `f`.*, `u`.`username`, `u`.`level`, `u`.`fedjail` FROM `v4_founders` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` ORDER BY `f`.`n`'), null, 'n');
}
