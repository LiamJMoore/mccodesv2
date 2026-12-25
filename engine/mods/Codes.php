<?php
declare(strict_types=1);

/**
 * LMCodes: codes. A discount code takes a percentage off an order; a gift code holds a pack and gives it to whoever types it
 * in first. The owner makes both on staff_store.php, and a player can buy a gift code instead of naming who a gift is for.
 */
const MCC_CODE_LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';     // none that look alike
const MCC_CODE_TRIES = 10;                // wrong codes a player may type in a day
const MCC_CODE_ENOUGH = 'Too many wrong codes today. Try again tomorrow.';

function code_clean(string $code): string
{
    return substr((string)preg_replace('/[^A-Z0-9]/', '', strtoupper($code)), 0, 24);
}

/** A new code nobody could guess: 16 letters, about 80 bits. */
function code_new(): string
{
    $c = '';
    for ($i = 0; $i < 16; $i++) {
        $c .= MCC_CODE_LETTERS[random_int(0, strlen(MCC_CODE_LETTERS) - 1)];
    }
    return $c;
}

/** ABCD-EFGH-... for reading aloud. Codes the owner words themselves are left as they are. */
function code_show(string $code): string
{
    return strlen($code) === 16 ? implode('-', str_split($code, 4)) : $code;
}

function code_make_gift(int $by, string $title, array $contents, int $uses, int $until, int $order = 0): string
{
    global $db;
    $code = code_new();
    $db->insert('v4_codes', ['code' => $code, 'kind' => 'gift', 'title' => substr($title, 0, 60), 'contents' => json_encode($contents), 'uses_max' => $uses, 'until_at' => $until, 'made_by' => $by, 'order_id' => $order, 'created' => time()]);
    return $code;
}

/** Make a discount code. Null when made, or why not. */
function code_make_off(int $by, string $code, int $percent, int $uses, int $until): ?string
{
    global $db;
    $code = code_clean($code);
    if (strlen($code) < 4) {
        return 'A code needs at least four letters or numbers.';
    }
    if ($percent < 1 || $percent > 75) {
        return 'Take off between 1 and 75 percent.';
    }
    return $db->exec('INSERT IGNORE INTO `v4_codes` (`code`, `kind`, `percent`, `uses_max`, `until_at`, `made_by`, `created`) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$code, 'off', $percent, max(1, $uses), $until, $by, time()]) === 1 ? null : 'There is a code like that already.';
}

/** A discount code for an order being made: its row, or why it cannot be used. Ask code_try() before, and tell it after. Its row stays locked until the order is. */
function code_for_order(int $userid, string $code): array|string
{
    global $db;
    // locked before anything else is read: what is read after that has in it every order that got there first
    $c = $db->row("SELECT * FROM `v4_codes` WHERE `code` = ? AND `kind` = 'off' FOR UPDATE", [code_clean($code)]);
    if ($c === null || (int)$c['live'] !== 1 || ((int)$c['until_at'] > 0 && (int)$c['until_at'] < time())) {
        return 'That code is not one of ours, or it has ended.';
    }
    [$n, $mine] = code_counted($c['code'], $userid);
    return $mine > 0 ? 'You have used that code.' : ($n >= (int)$c['uses_max'] ? 'That code has been used up.' : $c);
}

/** The orders a discount code is on, paid or waiting to be paid for, but for the order $but: [all of them, this player's]. */
function code_counted(string $code, int $userid, int $but = 0): array
{
    global $db;
    $r = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`buyer` = ?), 0) AS `mine` FROM `v4_orders` WHERE `code` = ? AND `id` <> ? AND (`state` = 'paid' OR (`state` = 'new' AND `created` >= ?))", [$userid, $code, $but, time() - MCC_STORE_OPEN_FOR]);
    return [(int)$r['n'], (int)$r['mine']];
}

/**
 * Take one of the day's tries before a code is looked at, so that any number of them at the same moment have no more than there
 * are. False when none is left. A page that asks about the same wrong code twice takes one. Afterwards $said is what came of it:
 * unless the code was a wrong one, the try is given back.
 */
function code_try(int $userid, string $code, ?string $said = null): bool
{
    global $db;
    static $taken = [];
    $key = $userid . ':' . code_clean($code);
    if ($said === null) {
        $today = date('Y-m-d');
        if (!isset($taken[$key]) && perk_use($userid, 'code_try', MCC_CODE_TRIES, $today)) {
            $taken[$key] = $today;
        }
        return isset($taken[$key]);
    }
    if (isset($taken[$key]) && !str_contains($said, 'not one of ours')) {
        $db->run("UPDATE `v3_perk_uses` SET `uses` = `uses` - 1 WHERE `userid` = ? AND `day` = ? AND `perk` = 'code_try' AND `uses` > 0", [$userid, $taken[$key]]);
        unset($taken[$key]);
    }
    return true;
}

/** Only to show the price with a code before the order is made. */
function code_peek(int $userid, string $code): array|string
{
    global $db;
    if (!code_try($userid, $code)) {
        return MCC_CODE_ENOUGH;
    }
    $r = $db->transaction(fn (): array|string => code_for_order($userid, $code));
    code_try($userid, $code, is_string($r) ? $r : '');
    return $r;
}

/** Type in a gift code. Returns what was given (as store_give) with its 'title', or why not. */
function code_redeem(int $userid, string $code): array|string
{
    global $db;
    $code = code_clean($code);
    if (!code_try($userid, $code)) {
        return MCC_CODE_ENOUGH;
    }
    $why = '';
    $got = [];
    pass_item();
    $ok = $db->attempt(function () use ($db, $userid, $code, &$why, &$got): bool {
        $c = $db->row("SELECT * FROM `v4_codes` WHERE `code` = ? AND `kind` = 'gift' FOR UPDATE", [$code]);
        if ($c === null || (int)$c['live'] !== 1 || ((int)$c['until_at'] > 0 && (int)$c['until_at'] < time())) {
            $why = 'That code is not one of ours, or it has ended.';
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_code_uses` (`code`, `userid`, `at`) VALUES (?, ?, ?)', [$code, $userid, time()]) !== 1) {
            $why = 'You have used that code.';
            return false;
        }
        if ($db->exec('UPDATE `v4_codes` SET `uses` = `uses` + 1 WHERE `code` = ? AND `uses` < `uses_max`', [$code]) !== 1) {
            $why = 'Somebody got there first. That code is used up.';
            return false;
        }
        players_lock($userid);
        $got = store_give($userid, store_contents($c['contents']), $c['title']) + ['title' => $c['title']];
        $db->run('UPDATE `v4_code_uses` SET `given` = ? WHERE `code` = ? AND `userid` = ?', [json_encode($got), $code, $userid]);
        if ((int)$c['order_id'] > 0) {
            store_log((int)$c['order_id'], "The gift code was used by player {$userid}.");
        }
        return true;
    });
    code_try($userid, $code, $ok ? '' : $why);
    return $ok ? $got : $why;
}
