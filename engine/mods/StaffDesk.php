<?php
declare(strict_types=1);

/**
 * The staff desk: what a member of staff may do to a player, what waits to be done, and what was done.
 *
 *   staff_do()      every act against or for a player goes through here: permission, rank, limit, reason. Beyond the limit
 *                   it is not refused but asked: a line in v4_staff_asks that somebody higher approves.
 *   staff_carry()   carries an act out, in one transaction with its line in v4_staff_acts and in the staff log.
 *   staff_undo()    takes one back, where that is safe.
 *   staff_cases()   what waits on this member of staff: reports, tickets, people who are locked out, things to approve, appeals, applications, failed jobs.
 *
 * A player can read every act against them on decisions.php, with the reason, and appeal once. Somebody else hears it.
 */
const MCC_STAFF_HOLD = 1800;               // seconds somebody keeps a case they have taken without doing anything
const MCC_STAFF_REPEAT = 90;               // days within which an earlier punishment makes this "the second time"
const MCC_STAFF_REASON = 200;              // letters in a reason

/**
 * What staff can do to a player: kind => [permissions (any), limit it is held to, form words, "You ...", unit, can it be undone].
 * "Against" kinds are the ones a player sees and can appeal.
 */
const MCC_STAFF_ACTS = [
    'warn' => [['manage_punishments', 'manage_player_reports'], '', 'Warn', 'were warned', '', true],
    'mute' => [['manage_punishments'], 'max_mute', 'Mute in chat', 'were muted in chat', 'minutes', true],
    'mail' => [['manage_punishments'], 'max_ban', 'Ban from mail', 'were banned from mail', 'days', true],
    'forum' => [['manage_punishments'], 'max_ban', 'Ban from the forums', 'were banned from the forums', 'days', true],
    'fed' => [['manage_punishments'], 'max_jail', 'Federal jail', 'were put in federal jail', 'days', true],
    'money' => [['credit_user'], 'day_money', 'Give money', 'were given money', 'dollars', true],
    'crystals' => [['credit_user'], 'day_crystals', 'Give gold', 'were given gold', 'gold', true],
];
const MCC_STAFF_AGAINST = ['warn', 'mute', 'mail', 'forum', 'fed'];
/** The words for an act in lists: the past, then the amount. */
const MCC_STAFF_DID = ['warn' => 'Warned', 'mute' => 'Muted', 'mail' => 'Banned from mail', 'forum' => 'Banned from the forums', 'fed' => 'Federal jail', 'money' => 'Gave money', 'crystals' => 'Gave gold', 'item' => 'Gave things',
    'prizes' => 'Put up prizes', 'goldprizes' => 'Put up gold',
    'setting' => 'Changed a setting', 'switch' => 'Used the switchboard'];

/** Why somebody whose rank has a daily limit cannot do this, or '' for those without one. Paying everybody at once, or editing money by hand, would be a way round it. */
function staff_limited(): string
{
    return staff_limit('day_money') === null && staff_limit('day_crystals') === null ? '' : 'Your rank has a limit on what it gives in a day, and this would go round it. Ask somebody higher.';
}

/** What is left today of a limit on giving. Things given and contest prizes count with their price, and so does what somebody asked for and you approved. Null when there is no limit. */
function staff_left_today(string $wallet): ?int
{
    global $db, $userid;
    $most = staff_limit('day_' . $wallet);
    return $most === null ? null : max(0, $most - (int)$db->value('SELECT COALESCE(SUM(`amount`), 0) FROM `v4_staff_acts` WHERE ((`by` = ? AND `ok` = 0) OR `ok` = ?) AND `kind` IN (?, ?, ?) AND `at` >= ?',
        [$userid, $userid, ...($wallet === 'money' ? ['money', 'item', 'prizes'] : [$wallet, $wallet, 'goldprizes']), strtotime('today')]));
}

/** Whether a price does not say what a thing is worth: it has none, or using it gives money, gold or days of membership. $item is a row of items. */
function staff_priceless(array $item): bool
{
    foreach ([1, 2, 3] as $n) {
        $fx = (int)$item["effect{$n}_on"] === 1 ? @unserialize((string)$item["effect{$n}"], ['allowed_classes' => false]) : null;
        if (is_array($fx) && ($fx['dir'] ?? '') === 'pos' && in_array($fx['stat'] ?? '', [...MCC_WALLETS, 'donatordays'], true)) {
            return true;
        }
    }
    return max((int)$item['itmbuyprice'], (int)$item['itmsellprice']) < 1;
}

/**
 * Set up a contest whose prizes somebody chose, out of what their rank has left to give today. $c needs kind, prizes, mark_prize and
 * mark_cap; $make sets it up and returns its number, or why not. Returns the same.
 */
function staff_prizes(array $c, callable $make): int|string
{
    global $db, $userid;
    $made = '';
    return staff_alone(function () use ($db, $userid, $c, $make, &$made): ?string {
        $left = array_filter(['money' => staff_left_today('money'), 'crystals' => staff_left_today('crystals')], fn (?int $n): bool => $n !== null);
        $cost = contest_cost($c);
        $times = $c['kind'] === 'band' ? count(MCC_CONTEST_BANDS) : 1;
        foreach ($left ? [...array_map(fn (array $p): array => [$p, $times], array_values($c['prizes'])), [$c['mark_prize'], (int)$c['mark_cap']]] : [] as [$p, $n]) {
            $item = (int)($p['item'] ?? 0) > 0 ? $db->row('SELECT * FROM `items` WHERE `itmid` = ?', [(int)$p['item']]) : null;
            if ($item !== null && staff_priceless($item)) {
                return 'The price of one of those things does not say what it is worth, and your rank has a limit on what it gives in a day. Ask somebody higher.';
            }
            $cost['money'] += $item === null ? 0 : max((int)$item['itmbuyprice'], (int)$item['itmsellprice']) * (int)$p['qty'] * $n;
        }
        foreach ($left as $w => $n) {
            if ($cost[$w] > $n) {
                return 'The prizes come to ' . staff_amount($w, $cost[$w]) . ' in all, more than your rank has left to give today. Make them smaller, start a ready one, or ask somebody higher.';
            }
        }
        $made = $make();
        foreach (is_int($made) ? $left : [] as $w => $n) {
            if ($cost[$w] > 0) {
                $db->insert('v4_staff_acts', ['by' => (int)$userid, 'kind' => $w === 'money' ? 'prizes' : 'goldprizes', 'amount' => $cost[$w], 'reason' => "Contest {$made}", 'at' => time()]);
            }
        }
        return null;
    }) ?? $made;
}

/** An act's size in words: "2 days", "$500", or ''. */
function staff_amount(string $kind, int $n): string
{
    return match ($kind) {
        'mute' => staff_minutes($n),
        'mail', 'forum', 'fed' => staff_count($n, 'day'),
        'money', 'item', 'prizes' => money_formatter($n),
        'crystals', 'goldprizes' => number_format($n) . ' gold',
        default => '',
    };
}

/* ---- doing something to a player ---- */

/**
 * Do something to a player as the member of staff logged in now. Null when it is done, otherwise why not. When it is more than their
 * rank allows, it is written down for somebody higher and the answer says so (staff_error() then shows it as sent, not as refused).
 */
function staff_do(string $kind, ?array $target, int $amount, string $reason, string $evidence = ''): ?string
{
    global $db, $userid;
    [$needs, $limit, , , $unit] = MCC_STAFF_ACTS[$kind];
    if (!check_access($needs)) {
        return 'Your role does not cover that.';
    }
    if ($target === null) {
        return 'There is no such player.';
    }
    $id = (int)$target['userid'];
    $give = $kind === 'money' || $kind === 'crystals';
    $reason = text_cut(text_clean(strip_tags($reason)), MCC_STAFF_REASON);
    if ($kind === 'warn') {
        $amount = 0;
    } elseif ($amount < 1 || $amount > ($give ? 2147483647 : ($kind === 'mute' ? 43200 : MCC_PUNISH_MAX_DAYS))) {
        return $give ? 'Give an amount.' : ($unit === 'days' ? 'Give a number of days and a reason.' : 'Pick how long for.');
    }
    if ($reason === '') {
        return $unit === 'days' ? 'Give a number of days and a reason.' : 'Give a reason. ' . ($give ? 'It goes in the staff log.' : 'The player sees it.');
    }
    if ($id === (int)$userid && !($give && check_access('administrator'))) {
        return 'You cannot do that to yourself.';
    }
    if ((!$give && check_access('administrator', $id)) || !staff_may_touch($id)) {
        return 'That player holds a staff role above yours, or is an administrator. Take the role away first.';
    }
    if (($why = staff_undercut($kind, $id, $amount)) !== '') {
        return $why;
    }
    if ($limit === '' || ($most = staff_limit($limit)) === null) {
        return staff_carry($kind, $target, $amount, $reason, (int)$userid);
    }
    // the day's giving is added up and the act done under one lock, so two windows cannot both have the last of it
    return staff_alone(fn (): ?string => $amount <= ($give ? staff_left_today($kind) : $most) ? staff_carry($kind, $target, $amount, $reason, (int)$userid) : staff_ask($kind, $target, $amount, $reason, $evidence));
}

/**
 * One thing at a time for whoever is on duty, however many windows they have open. Somebody who calls staff_do() inside a transaction takes this first,
 * outside it: the next window may not add up the day before this one's gift is written down. It can be taken again by whoever has it.
 */
function staff_alone(callable $work): ?string
{
    global $db, $userid;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT(?, '_', LEFT(MD5(DATABASE()), 16)), 10)", ["mcc_staff_{$userid}"]) !== 1) {
        return 'The game is busy. Try again.';
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT(?, '_', LEFT(MD5(DATABASE()), 16)))", ["mcc_staff_{$userid}"]);
    }
}

/** Ask somebody higher for something beyond your limit. Returns what to tell the person who asked. */
function staff_ask(string $kind, array $target, int $amount, string $reason, string $evidence = ''): string
{
    global $db, $userid;
    $id = (int)$target['userid'];
    $what = staff_amount($kind, $amount);
    if ($db->value("SELECT 1 FROM `v4_staff_asks` WHERE `state` = 'waiting' AND `kind` = ? AND `target` = ? AND `by` = ? LIMIT 1", [$kind, $id, $userid]) !== null) {
        return 'You have already asked for that. Somebody higher still has to look at it.';
    }
    $GLOBALS['mcc_staff_ask'] = $db->insert('v4_staff_asks', ['by' => (int)$userid, 'target' => $id, 'kind' => $kind, 'amount' => $amount, 'reason' => $reason, 'data' => $evidence === '' ? null : text_cut($evidence, 1500), 'at' => time()]);
    staff_log("Asked for {$target['username']} [{$id}]: " . strtolower(MCC_STAFF_ACTS[$kind][2]) . ", {$what}, reason: {$reason}");
    return $GLOBALS['mcc_staff_asked'] = "That is more than your rank can do alone, so it has gone to somebody higher: {$what} for {$target['username']}. Nothing has happened to them yet.";
}

/**
 * Carry an act out. Checks nobody's rights: staff_do() and staff_ask_answer() have. $ok is whoever approved it, 0 when nobody had to.
 * Null when it is done, or why not.
 */
function staff_carry(string $kind, array $target, int $amount, string $reason, int $by, int $ok = 0): ?string
{
    global $db;
    $id = (int)$target['userid'];
    $name = (string)$target['username'];
    $took = (int)($GLOBALS['mcc_staff_took'] ?? 0);             // seconds the case had waited, when it came from the desk
    return $db->transaction(function () use ($db, $kind, $id, $name, $amount, $reason, $by, $ok, $took): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        // asked again now that nobody else can act on this player: a longer one may have been given in the meantime
        if (($why = staff_undercut($kind, $id, $amount, true)) !== '') {
            return $why;
        }
        $why = match ($kind) {
            'fed' => staff_carry_jail($id, $name, $amount, $reason, $by),
            'mail', 'forum' => staff_carry_ban($kind, $id, $name, $amount, $reason),
            'mute' => staff_carry_mute($id, $name, $amount, $reason, $by),
            'warn' => staff_carry_warn($id, $name, $reason),
            'money', 'crystals' => staff_carry_gift($kind, $id, $name, $amount, $reason),
        };
        if ($why === null) {
            $line = (int)$db->value('SELECT LAST_INSERT_ID()');
            $act = $GLOBALS['mcc_staff_act'] = $db->insert('v4_staff_acts', ['by' => $by, 'ok' => $ok, 'target' => $id, 'kind' => $kind, 'amount' => $amount, 'reason' => $reason, 'at' => time(), 'took' => $took, 'log' => $line]);
            if (in_array($kind, MCC_STAFF_AGAINST, true)) {
                event_add($id, 'Staff made a decision about you. You ' . MCC_STAFF_ACTS[$kind][3] . ($amount > 0 ? ' for ' . staff_amount($kind, $amount) : '') . '. Reason: ' . text_show($reason) . ". <a href='decisions.php?id={$act}'>Read it, or appeal</a>");
            }
        }
        return $why;
    });
}

// each of these writes its line in the staff log last, which is how staff_carry() knows which line is the act's

function staff_carry_jail(int $id, string $name, int $days, string $reason, int $by): ?string
{
    global $db;
    if ($db->exec('UPDATE `users` SET `fedjail` = 1 WHERE `userid` = ? AND `fedjail` = 0', [$id]) !== 1) {
        return 'That player is already in federal jail. Edit the sentence instead.';
    }
    $db->run('DELETE FROM `fedjail` WHERE `fed_userid` = ?', [$id]);
    $db->insert('fedjail', ['fed_userid' => $id, 'fed_days' => $days, 'fed_jailedby' => $by, 'fed_reason' => $reason]);
    tale_unname($name, $id);                                                     // whoever is shut away is not named in the news either
    $db->insert('jaillogs', ['jaJAILER' => $by, 'jaJAILED' => $id, 'jaDAYS' => $days, 'jaREASON' => $reason, 'jaTIME' => time()]);
    staff_log("Fedded {$name} [{$id}] for {$days} days, reason: {$reason}");
    return null;
}

function staff_carry_ban(string $kind, int $id, string $name, int $days, string $reason): ?string
{
    global $db;
    [$col, $why] = $kind === 'mail' ? ['mailban', 'mb_reason'] : ['forumban', 'fb_reason'];
    if ($db->exec("UPDATE `users` SET `{$col}` = ?, `{$why}` = ? WHERE `userid` = ? AND NOT (`{$col}` = ? AND `{$why}` = ?)", [$days, $reason, $id, $days, $reason]) !== 1) {
        return 'That player already has exactly that ban.';
    }
    staff_log(($kind === 'mail' ? 'Mail' : 'Forum') . " banned {$name} [{$id}] for {$days} days, reason: {$reason}");
    return null;
}

function staff_carry_mute(int $id, string $name, int $minutes, string $reason, int $by): ?string
{
    global $db;
    if ((int)$db->value('SELECT COUNT(*) FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0', [$id]) > 0) {
        return 'Staff cannot be muted.';
    }
    $db->exec('INSERT INTO `v4_chat_mutes` (`userid`, `until`, `by`, `reason`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `until` = VALUES(`until`), `by` = VALUES(`by`), `reason` = VALUES(`reason`)', [$id, time() + $minutes * 60, $by, text_cut($reason, 120)]);
    staff_log("Muted {$name} [{$id}] in chat for " . staff_minutes($minutes) . ": {$reason}");
    return null;
}

function staff_carry_warn(int $id, string $name, string $reason): ?string
{
    if (!staff_once("warn:{$id}:{$reason}", 60)) {
        return 'They have just been warned about that.';
    }
    staff_log("Warned {$name} [{$id}]: {$reason}");
    return null;
}

function staff_carry_gift(string $wallet, int $id, string $name, int $amount, string $reason): ?string
{
    global $db;
    if (!staff_once("gift:{$id}:{$wallet}:{$amount}", 20)) {
        return 'That player was given exactly this a moment ago. Wait 20 seconds if you mean to do it twice.';
    }
    wallet_give($id, $wallet, $amount);
    event_add($id, 'Staff gave you ' . staff_amount($wallet, $amount) . '.');
    staff_log("Credited {$name} [{$id}] " . staff_amount($wallet, $amount) . ", reason: {$reason}");
    return null;
}

/* ---- taking one back ---- */

/**
 * Why this punishment is not theirs to change: only its giver, and ranks above the giver, may. '' when it is. Punishments from before the record have
 * no giver to ask. Several of one kind may be running, each given over the one before: whoever changes them must stand above everybody else
 * who gave one, or signed one off. With $act, the newest of them, only those before it are asked about, and not those by whoever decided $act:
 * a judge of one decision of theirs may judge the others. With $now it reads what is true at this moment, which takes the player's row locked first.
 */
function pardon_wrong(string $kind, int $id, int $act = 0, bool $now = false): string
{
    global $db, $userid;
    if (check_access('administrator')) {
        return '';
    }
    $lock = $now ? ' LOCK IN SHARE MODE' : '';
    $last = $db->row("SELECT `id`, `by`, `ok` FROM `v4_staff_acts` WHERE `target` = ? AND `kind` = ? AND `undone` = 0 ORDER BY `id` DESC LIMIT 1{$lock}", [$id, $kind]);
    if ($last === null || ($act > 0 && (int)$last['id'] !== $act)) {
        return '';                                     // with a later one in its place, nothing would change
    }
    // everybody who gave or signed off one that runs, however many there are: the newest counts whatever its days say. A day is over at midnight, whenever it began
    $here = (int)date('Z');
    $rows = $db->all("SELECT DISTINCT `by`, `ok` FROM `v4_staff_acts` WHERE `target` = ? AND `kind` = ? AND `undone` = 0 AND `id` <> ? AND (`id` = ? OR (`at` + ?) DIV ? + `amount` * ? > ?){$lock}",
        [$id, $kind, $act, $last['id'], ...($kind === 'mute' ? [0, 1, 60, time()] : [$here, 86400, 1, intdiv(time() + $here, 86400)])]);
    $who = array_unique(array_map('intval', [...array_column($rows, 'by'), ...array_column($rows, 'ok')]));
    foreach (array_diff($who, [0, (int)$userid], $act > 0 ? [(int)$last['by'], (int)$last['ok']] : []) as $by) {
        if (staff_place($by) >= staff_place((int)$userid)) {
            return 'Somebody of your rank or higher decided that. It is theirs to change, or an appeal\'s.';
        }
    }
    return '';
}

/** Why a new ban or mute may not take the place of the one that is running: it would be shorter, and that one is not theirs to change. '' when it may. $now is pardon_wrong()'s. */
function staff_undercut(string $kind, int $id, int $amount, bool $now = false): string
{
    global $db;
    $lock = $now ? ' FOR UPDATE' : '';
    $left = match ($kind) {
        'mail' => (int)$db->value("SELECT `mailban` FROM `users` WHERE `userid` = ?{$lock}", [$id], 0),
        'forum' => (int)$db->value("SELECT `forumban` FROM `users` WHERE `userid` = ?{$lock}", [$id], 0),
        'mute' => (int)ceil(((int)$db->value("SELECT `until` FROM `v4_chat_mutes` WHERE `userid` = ?{$lock}", [$id], 0) - time()) / 60),
        default => 0,
    };
    return $amount < $left ? pardon_wrong($kind, $id, 0, $now) : '';
}

/** Whether an act still holds and may be taken back by you: your own, or one by somebody below you. */
function staff_may_undo(array $act): bool
{
    global $userid;
    if ((int)$act['undone'] > 0 || !(isset(MCC_STAFF_ACTS[$act['kind']]) || $act['data'] !== null)) {
        return false;
    }
    if (staff_can('administrator')) {
        return true;
    }
    return isset(MCC_STAFF_ACTS[$act['kind']]) && staff_can(MCC_STAFF_ACTS[$act['kind']][0]) && (int)$act['target'] !== (int)$userid
        && ((int)$act['by'] === (int)$userid || staff_place((int)$act['by']) < staff_place((int)$userid)) && ((int)$act['ok'] === 0 || (int)$act['ok'] === (int)$userid)
        && (!in_array($act['kind'], ['mute', 'mail', 'forum', 'fed'], true) || pardon_wrong((string)$act['kind'], (int)$act['target'], (int)$act['id']) === '');
}

/** Take an act back. $by is who takes it back; $why is shown to the player. Null when done, or why not. Checks nobody's rights. */
function staff_undo(int $id, int $by, string $why = ''): ?string
{
    global $db;
    $no = null;
    $db->attempt(function () use ($db, $id, $by, $why, &$no): bool {
        $a = $db->row('SELECT `a`.*, `u`.`username` FROM `v4_staff_acts` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`target` WHERE `a`.`id` = ? FOR UPDATE', [$id]);
        if ($a === null || (int)$a['undone'] > 0) {
            $no = $a === null ? 'There is no such decision.' : 'That has already been taken back.';
            return false;
        }
        $who = (int)$a['target'];
        $later = $who > 0 && in_array($a['kind'], ['mute', 'mail', 'forum', 'fed'], true)
            && $db->value('SELECT 1 FROM `v4_staff_acts` WHERE `target` = ? AND `kind` = ? AND `id` > ? AND `undone` = 0 LIMIT 1', [$who, $a['kind'], $id]) !== null;
        // a later decision of the same kind stands in its place: only the record of this one changes
        $no = $later ? null : match ($a['kind']) {
            'fed', 'mail', 'forum', 'mute' => staff_lift($a['kind'], $who, $by),
            'warn' => null,
            'money', 'crystals' => wallet_take($who, $a['kind'], (int)$a['amount']) ? null : 'They have spent some of it, so it cannot be taken back.',
            'setting', 'switch' => staff_undo_settings((string)$a['data']),
            default => 'That cannot be taken back.',
        };
        if ($no !== null) {
            return false;
        }
        $db->exec('UPDATE `v4_staff_acts` SET `undone` = ?, `undone_by` = ? WHERE `id` = ?', [time(), $by, $id]);
        if (in_array($a['kind'], MCC_STAFF_AGAINST, true)) {
            event_add($who, 'Staff have taken back a decision about you: you ' . MCC_STAFF_ACTS[$a['kind']][3] . ' on ' . date('j F', (int)$a['at']) . '. It no longer counts.' . ($why !== '' ? ' ' . text_show($why) : ''));
        }
        staff_log('Took back: ' . MCC_STAFF_DID[$a['kind']] . ($who > 0 ? " for {$a['username']} [{$who}]" : '') . ((int)$a['amount'] > 0 ? ', ' . staff_amount($a['kind'], (int)$a['amount']) : ''));
        return true;
    });
    return $no;
}

/** End a punishment that is still running. One that has already run out is no reason to stop. */
function staff_lift(string $kind, int $who, int $by): ?string
{
    global $db;
    if ($kind === 'mute') {
        $db->exec('DELETE FROM `v4_chat_mutes` WHERE `userid` = ?', [$who]);
    } elseif ($kind === 'fed') {
        if ($db->exec('UPDATE `users` SET `fedjail` = 0 WHERE `userid` = ? AND `fedjail` > 0', [$who]) === 1) {
            $db->run('DELETE FROM `fedjail` WHERE `fed_userid` = ?', [$who]);
            $db->insert('unjaillogs', ['ujaJAILER' => $by, 'ujaJAILED' => $who, 'ujaTIME' => time()]);
        }
    } else {
        $db->exec('UPDATE `users` SET `' . ($kind === 'mail' ? 'mailban' : 'forumban') . '` = 0 WHERE `userid` = ?', [$who]);
    }
    return null;
}

/** Put settings back to what they were, if nobody has changed them again since. $data is {"name": ["before", "after"]}. */
function staff_undo_settings(string $data): ?string
{
    global $db;
    $was = json_decode($data, true);
    if (!is_array($was) || !$was) {
        return 'There is nothing to put back.';
    }
    foreach ($was as $name => [$before, $after]) {
        if ((string)$db->value('SELECT `conf_value` FROM `settings` WHERE `conf_name` = ? FOR UPDATE', [$name], '') !== utf8_back($after)) {
            return 'It has been changed again since. Change it by hand.';
        }
    }
    foreach ($was as $name => [$before, $after]) {
        setting_put((string)$name, utf8_back($before));
    }
    return null;
}

/** json_encode() wants UTF-8; the game's text is Windows-1252. These go there and back. */
function utf8_there(string $s): string
{
    return mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
}

function utf8_back(string $s): string
{
    return mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
}

/** Change settings, with a line in the staff log and what is needed to undo it. $new is name => value; only real changes count. False if nothing changed. */
function staff_settings(array $new, string $log, string $kind = 'setting', bool $undo = true): bool
{
    global $db, $userid;
    return $db->transaction(function () use ($db, $new, $log, $kind, $undo, $userid): bool {
        $was = [];
        foreach ($new as $name => $value) {
            $old = (string)$db->value('SELECT `conf_value` FROM `settings` WHERE `conf_name` = ? FOR UPDATE', [$name], '');
            if ($old !== (string)$value) {
                setting_put($name, (string)$value);
                $was[$name] = [utf8_there($old), utf8_there((string)$value)];
            }
        }
        if (!$was) {
            return false;
        }
        staff_log($log);
        $line = (int)$db->value('SELECT LAST_INSERT_ID()');
        $db->insert('v4_staff_acts', ['by' => (int)$userid, 'kind' => $kind, 'reason' => text_cut($log, 250), 'data' => $undo ? json_encode($was) : null, 'at' => time(), 'log' => $line]);
        return true;
    });
}

/* ---- asking and answering ---- */

/** Whether you may answer what somebody asked for: not your own, your rank covers it, and you stand above whoever asked. */
function staff_ask_mine(array $a): bool
{
    global $userid;
    if ((int)$a['by'] === (int)$userid || !staff_can(MCC_STAFF_ACTS[$a['kind']][0])) {
        return false;
    }
    $most = staff_limit(MCC_STAFF_ACTS[$a['kind']][1]);
    return staff_can('administrator') || (($most === null || $most >= (int)$a['amount']) && staff_place((int)$userid) > staff_place((int)$a['by']));
}

/** Approve what was asked, for $amount at most, or refuse it with 0. Null when done, or why not. */
function staff_ask_answer(int $id, int $amount): ?string
{
    // what is approved comes out of the day of whoever approves it, so it is added up and done under one lock
    return staff_alone(fn (): ?string => staff_ask_decide($id, $amount));
}

function staff_ask_decide(int $id, int $amount): ?string
{
    global $db, $userid;
    $no = 'Somebody has answered that already.';
    $db->attempt(function () use ($db, $id, $amount, $userid, &$no): bool {
        $a = $db->row("SELECT `s`.*, `u`.`username` FROM `v4_staff_asks` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`target` WHERE `s`.`id` = ? AND `s`.`state` = 'waiting' FOR UPDATE", [$id]);
        if ($a === null) {
            return false;
        }
        if (!staff_ask_mine($a)) {
            $no = (int)$a['by'] === (int)$userid ? 'You asked for it. Somebody else has to answer.' : 'That is not yours to answer.';
            return false;
        }
        if ($amount > (int)$a['amount']) {
            $no = 'You can give what was asked, or less.';
            return false;
        }
        $target = ['userid' => (int)$a['target'], 'username' => (string)$a['username']];
        if ($amount > 0) {
            if ($a['username'] === null || !staff_may_touch((int)$a['target']) || (!in_array($a['kind'], ['money', 'crystals'], true) && check_access('administrator', (int)$a['target']))) {
                $no = 'That player cannot be acted on any more.';
                return false;
            }
            $left = in_array($a['kind'], ['money', 'crystals'], true) ? staff_left_today($a['kind']) : null;
            if ($left !== null && $amount > $left) {
                $no = 'That is more than your rank has left to give today. It waits here for somebody higher.';
                return false;
            }
            if (($no = staff_carry($a['kind'], $target, $amount, (string)$a['reason'], (int)$a['by'], (int)$userid)) !== null) {
                return false;
            }
            $upto = (int)$db->value("SELECT MAX(`prID`) FROM `preports` WHERE `prASK` = ? AND `prREPORTED` = ? AND `prSTATE` = 'open'", [$id, (int)$a['target']], 0);
            if ($upto > 0) {
                proof_close((int)$a['target'], $upto, 'acted', (int)$GLOBALS['mcc_staff_act']);      // the reports it was asked for
            }
        } else {
            $db->exec('UPDATE `preports` SET `prASK` = 0 WHERE `prASK` = ?', [$id]);
            staff_log("Refused what [{$a['by']}] asked for {$target['username']} [{$target['userid']}]: " . staff_amount($a['kind'], (int)$a['amount']));
        }
        $db->exec('UPDATE `v4_staff_asks` SET `state` = ?, `decided_by` = ?, `decided` = ?, `given` = ? WHERE `id` = ?', [$amount > 0 ? 'given' : 'refused', $userid, time(), $amount, $id]);
        event_add((int)$a['by'], ($amount === 0 ? 'What you asked for was refused: ' : ($amount < (int)$a['amount'] ? 'You got part of what you asked for: ' : 'What you asked for was approved: ')) . e(MCC_STAFF_ACTS[$a['kind']][2]) . ', '
            . staff_amount($a['kind'], $amount > 0 ? $amount : (int)$a['amount']) . ', for ' . e((string)$a['username']) . '.');
        $no = null;
        return true;
    });
    return $no;
}

/* ---- appeals ---- */

/** Appeal against a decision. Null when it is in, or why not. */
function staff_appeal(int $act, int $userid, string $text): ?string
{
    global $db;
    $text = text_clean($text, true);
    if ($text === '' || text_length($text) > 1500) {
        return 'Say why, in 1 to 1,500 characters.';
    }
    $a = $db->row('SELECT * FROM `v4_staff_acts` WHERE `id` = ? AND `target` = ?', [$act, $userid]);
    if ($a === null || !in_array($a['kind'], MCC_STAFF_AGAINST, true)) {
        return 'There is no such decision.';
    }
    if ((int)$a['undone'] > 0) {
        return 'That decision has already been taken back.';
    }
    return $db->exec('INSERT IGNORE INTO `v4_staff_appeals` (`act`, `userid`, `text`, `at`) VALUES (?, ?, ?, ?)', [$act, $userid, $text, time()]) === 1 ? null : 'You have already appealed that one. Each decision can be appealed once.';
}

/**
 * Whether you may hear an appeal: never whoever made or approved the decision. The one exception is said on the case itself: in a
 * game where nobody else could ever hear it, an administrator may look at their own again.
 */
function staff_appeal_mine(array $a): bool
{
    global $userid;
    if (!staff_can('manage_punishments') || (int)$a['target'] === (int)$userid) {
        return false;
    }
    if (!in_array((int)$userid, [(int)$a['by'], (int)$a['ok']], true)) {
        return staff_can('administrator') || staff_place((int)$userid) >= max(staff_place((int)$a['by']), staff_place((int)$a['ok']));
    }
    return staff_can('administrator') && staff_hearers([(int)$a['by'], (int)$a['ok'], (int)$a['target']]) === 0;
}

/** How many on the staff could hear an appeal, leaving out these. */
function staff_hearers(array $not): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(DISTINCT `ur`.`userid`) FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` INNER JOIN `users` AS `u` ON `u`.`userid` = `ur`.`userid`
        WHERE (`r`.`administrator` = 1 OR `r`.`manage_punishments` = 1) AND `ur`.`userid` NOT IN (' . implode(',', array_map('intval', $not)) . ')');
}

/** Decide an appeal. Null when done, or why not. */
function staff_appeal_answer(int $act, bool $overturn, string $answer): ?string
{
    global $db, $userid;
    $answer = text_cut(text_clean($answer), 400);
    if ($answer === '') {
        return 'Tell them why. They have waited for an answer.';
    }
    $no = 'Somebody has answered that already.';
    $db->attempt(function () use ($db, $act, $overturn, $answer, $userid, &$no): bool {
        $a = $db->row("SELECT `p`.*, `a`.`by` AS `who`, `a`.`ok`, `a`.`target`, `a`.`undone`, `a`.`kind`, `u`.`username` FROM `v4_staff_appeals` AS `p` INNER JOIN `v4_staff_acts` AS `a` ON `a`.`id` = `p`.`act` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`target`
            WHERE `p`.`act` = ? AND `p`.`state` = 'waiting' FOR UPDATE", [$act]);
        if ($a === null) {
            return false;
        }
        if (!staff_appeal_mine(['by' => $a['who'], 'ok' => $a['ok'], 'target' => $a['target']])) {
            $no = 'Whoever made a decision does not hear the appeal against it.';
            return false;
        }
        if ($overturn && (int)$a['undone'] === 0 && $a['kind'] !== 'warn' && pardon_wrong((string)$a['kind'], (int)$a['target'], $act) !== '') {
            $no = 'An earlier one, by somebody else of your rank or higher, still runs beneath it. Somebody higher has to hear this.';
            return false;
        }
        if ($overturn && (int)$a['undone'] === 0 && ($no = staff_undo($act, (int)$userid)) !== null) {
            return false;
        }
        $db->exec('UPDATE `v4_staff_appeals` SET `state` = ?, `by` = ?, `answer` = ?, `decided` = ? WHERE `act` = ?', [$overturn ? 'won' : 'stands', $userid, $answer, time(), $act]);
        event_add((int)$a['userid'], ($overturn ? 'Your appeal was upheld.' : 'Your appeal was heard, and the decision stands.') . ' ' . text_show($answer) . " <a href='decisions.php?id={$act}'>Your record</a>");
        staff_log('Heard the appeal of ' . $a['username'] . " [{$a['target']}]: " . ($overturn ? 'overturned' : 'the decision stands') . '. ' . $answer);
        staff_worked('case', "appeal:{$act}");
        $no = null;
        return true;
    });
    return $no;
}

/** Decisions about one player, newest first, with their appeals. */
function staff_record_of(int $userid, int $limit = 50): array
{
    global $db;
    return $db->all("SELECT `a`.*, `p`.`state` AS `appeal`, `p`.`text` AS `appeal_text`, `p`.`answer`, `p`.`at` AS `appealed`, `p`.`decided` FROM `v4_staff_acts` AS `a` LEFT JOIN `v4_staff_appeals` AS `p` ON `p`.`act` = `a`.`id`
        WHERE `a`.`target` = ? AND `a`.`kind` IN ('" . implode("','", MCC_STAFF_AGAINST) . "') ORDER BY `a`.`id` DESC LIMIT {$limit}", [$userid]);
}

/* ---- who is on what, and work done ---- */

/** Take a case, or keep it. False when somebody else has it. */
function staff_claim(string $kind, int $ref, bool $over = false): bool
{
    global $db, $userid;
    $now = time();
    // set from left to right: first whose it is, by the old time, and then the new time if it is theirs
    $db->exec('INSERT INTO `v4_staff_claims` (`kind`, `ref`, `by`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `by` = IF(`at` < ? OR ?, VALUES(`by`), `by`), `at` = IF(`by` = VALUES(`by`), VALUES(`at`), `at`)',
        [$kind, $ref, $userid, $now, $now - MCC_STAFF_HOLD, $over ? 1 : 0]);
    return (int)$db->value('SELECT `by` FROM `v4_staff_claims` WHERE `kind` = ? AND `ref` = ?', [$kind, $ref]) === (int)$userid;
}

function staff_unclaim(string $kind, int $ref): void
{
    global $db;
    $db->exec('DELETE FROM `v4_staff_claims` WHERE `kind` = ? AND `ref` = ?', [$kind, $ref]);
}

/** Every case somebody has in hand: "report:12" => userid. */
function staff_claims(bool $again = false): array
{
    global $db;
    if (!$again && isset($GLOBALS['mcc_staff_claims'])) {
        return $GLOBALS['mcc_staff_claims'];
    }
    $out = [];
    foreach ($db->all('SELECT `kind`, `ref`, `by` FROM `v4_staff_claims` WHERE `at` >= ?', [time() - MCC_STAFF_HOLD]) as $r) {
        $out["{$r['kind']}:{$r['ref']}"] = (int)$r['by'];
    }
    return $GLOBALS['mcc_staff_claims'] = $out;
}

/** Count a piece of work once, whoever does it again. $kind is 'case' or 'ticket'; $what names it. Punishing is never counted: closing a report counts the same whichever way it goes. */
function staff_worked(string $kind, string $what): void
{
    global $db, $userid;
    $db->exec('INSERT IGNORE INTO `v4_staff_work` (`what`, `by`, `kind`, `at`) VALUES (?, ?, ?, ?)', [strlen($what) > 32 ? md5($what) : $what, (int)$userid, $kind, time()]);
}

/* ---- what one member of staff may not read about another ---- */

/** Whether any of these players is staff out of your reach (staff_may_touch()). What is yours as well is never kept from you. */
function staff_private(int ...$ids): bool
{
    global $db, $userid;
    static $staff = null;
    static $far = [];
    if (in_array((int)$userid, $ids, true)) {
        return false;
    }
    $staff ??= array_flip(array_map('intval', array_column($db->all('SELECT DISTINCT `userid` FROM `users_roles` WHERE `staff_role` > 0'), 'userid')));
    foreach ($ids as $id) {
        if (isset($staff[$id]) && ($far[$id] ??= !staff_may_touch($id))) {
            return true;
        }
    }
    return false;
}

/* ---- the cases ---- */

/**
 * What waits on this member of staff, oldest first. Each: kind, ref, tab, at, face (userid), head and text (HTML), from (HTML),
 * stamp, by (whoever has it), more (hidden fields for its form), acts: [do => words], links: [href => words], ask: fields shown with it (HTML).
 */
function staff_cases(int $limit = 40): array
{
    global $db, $userid;
    $out = [];
    $punish = staff_can('manage_punishments');
    $wait = staff_waiting($_SERVER['REQUEST_METHOD'] === 'POST');                       // a kind with nothing waiting is not asked for
    if ($wait['report'] > 0) {
        $since = time() - MCC_STAFF_REPEAT * 86400;
        $open = $db->all("SELECT `r`.`prREPORTED` AS `ref`, COUNT(*) AS `n`, COUNT(DISTINCT `r`.`prREPORTER`) AS `people`, MAX(`r`.`prID`) AS `upto`, UNIX_TIMESTAMP(MIN(`r`.`prAT`)) AS `at`,
                MIN(`r`.`prREPORTER`) AS `reporter`, `u`.`username`, `u`.`level`, `f`.`username` AS `from`, (SELECT COUNT(*) FROM `v4_staff_acts` AS `a` WHERE `a`.`target` = `r`.`prREPORTED` AND `a`.`undone` = 0 AND `a`.`at` > ? AND `a`.`kind` IN ('warn', 'mute', 'mail', 'forum', 'fed')) AS `before`
                FROM `preports` AS `r` LEFT JOIN `users` AS `u` ON `u`.`userid` = `r`.`prREPORTED` LEFT JOIN `users` AS `f` ON `f`.`userid` = `r`.`prREPORTER` WHERE `r`.`prSTATE` = 'open' GROUP BY `r`.`prREPORTED` ORDER BY `upto` LIMIT {$limit}", [$since]);
        // the newest of each with its lines, and what became of the earlier reports by whoever sent it
        $last = $open ? array_column($db->all("SELECT `p`.`prID`, `p`.`prTEXT`, `p`.`prAROUND`, (SELECT COUNT(*) FROM `preports` AS `x` WHERE `x`.`prREPORTER` = `p`.`prREPORTER` AND `x`.`prSTATE` = 'acted') AS `acted`, (SELECT COUNT(*) FROM `preports` AS `x` WHERE `x`.`prREPORTER` = `p`.`prREPORTER` AND `x`.`prSTATE` = 'closed') AS `closed`
                FROM `preports` AS `p` WHERE `p`.`prID` IN (" . implode(',', array_map('intval', array_column($open, 'upto'))) . ')'), null, 'prID') : [];
        $names = proof_names($last);
        foreach ($open as $r) {
            $ref = (int)$r['ref'];
            if ($ref === (int)$userid) {
                continue;                          // nobody judges a report about themselves
            }
            $name = $r['username'] === null ? 'Somebody who has left' : staff_text($r['username']);
            $most = staff_limit('max_mute');
            $mute = $most === null ? 1440 : min(1440, $most);
            $touch = $r['username'] !== null && $punish && staff_member($ref) === null;
            $said = $last[(int)$r['upto']] ?? ['prTEXT' => '', 'acted' => 0, 'closed' => 0];
            $people = (int)$r['people'];
            $out[] = ['kind' => 'report', 'ref' => $ref, 'tab' => 'Report', 'at' => (int)$r['at'], 'face' => $ref,
                'from' => $people === 1 ? 'from ' . staff_text($r['from'] ?? 'somebody who has left') : "from {$people} players",
                'head' => "{$name} was reported" . ((int)$r['n'] > 1 ? ((int)$r['n'] === 2 ? ' twice' : " {$r['n']} times") : ''), 'text' => '', 'proof' => proof_html($said, $names) . ($people === 1 && (int)$said['acted'] + (int)$said['closed'] > 0 ? '<p>' . staff_text($r['from'] ?? 'Whoever sent it') . ' has sent ' . staff_count((int)$said['acted'] + (int)$said['closed'], 'report') . ' before: ' . ((int)$said['acted'] === 0 ? 'nothing came of ' . ((int)$said['closed'] === 1 ? 'it.' : 'any of them.') : (int)$said['acted'] . ' led to something.') . '</p>' : ''),
                'stamp' => (int)$r['before'] > 0 ? ([1 => 'Second time', 2 => 'Third time'][(int)$r['before']] ?? 'Again') : '', 'hidden' => ['upto' => (int)$r['upto']],
                'acts' => ($touch && $mute > 0 ? ["mute{$mute}" => 'Mute for ' . ($mute === 1440 ? 'a day' : ($mute === 60 ? 'an hour' : staff_minutes($mute)))] : []) + ($touch ? ['warn' => 'Warn'] : []) + ['dismiss' => $touch ? 'Dismiss' : 'Close it'],
                'links' => ["staff_player.php?u={$ref}&tab=reports" => $r['n'] > 1 ? 'Read them all' : 'Open the file']];
        }
    }
    foreach ($wait['ticket'] === 0 ? [] : $db->all("SELECT `t`.`id`, `t`.`userid`, `t`.`subject`, `t`.`topic`, `t`.`updated`, `u`.`username`, (SELECT `text` FROM `v3_ticket_posts` WHERE `ticket` = `t`.`id` ORDER BY `id` DESC LIMIT 1) AS `said` FROM `v3_tickets` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid`
            WHERE `t`.`status` = 'waiting' AND `t`.`userid` <> ? ORDER BY `t`.`updated` LIMIT {$limit}", [$userid]) as $r) {
        $out[] = ['kind' => 'ticket', 'ref' => (int)$r['id'], 'tab' => 'Ticket', 'at' => (int)$r['updated'], 'face' => (int)$r['userid'], 'from' => 'from ' . staff_text($r['username'] ?? 'somebody who has left') . ', about ' . lcfirst(e(MCC_TICKET_TOPICS[$r['topic']] ?? 'something')),
            'head' => text_show(typed_back($r['subject'])), 'text' => '&ldquo;' . text_show(text_cut(typed_back((string)$r['said']), 240)) . '&rdquo;', 'stamp' => '', 'hidden' => [], 'write' => ['answer' => 'Your answer'],
            'acts' => ['reply' => 'Send the answer'], 'links' => ["staff_tickets.php?id={$r['id']}" => 'Read it all']];
    }
    if ($wait['ask'] > 0) {
        $asked = $db->all("SELECT `s`.*, `u`.`username`, `b`.`username` AS `from` FROM `v4_staff_asks` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`target` LEFT JOIN `users` AS `b` ON `b`.`userid` = `s`.`by` WHERE `s`.`state` = 'waiting' ORDER BY `s`.`at` LIMIT {$limit}");
        $proof = proof_of('prASK', array_column($asked, 'id'));
        $names = proof_names(array_merge(...array_values($proof)));
        foreach ($asked as $r) {
            if (!staff_ask_mine($r)) {
                continue;
            }
            $who = staff_text($r['from'] ?? 'Somebody');
            $rank = staff_member((int)$r['by']);
            $most = staff_limit(MCC_STAFF_ACTS[$r['kind']][1], (int)$r['by']);
            $name = staff_text($r['username'] ?? 'somebody who has left');
            $size = staff_amount($r['kind'], (int)$r['amount']);
            $less = $most !== null && $most > 0 && !in_array($r['kind'], ['money', 'crystals'], true);
            $out[] = ['kind' => 'ask', 'ref' => (int)$r['id'], 'tab' => 'Needs a decision', 'at' => (int)$r['at'], 'face' => (int)$r['target'], 'from' => "from {$who}" . ($rank ? ', ' . e($rank['name']) : ''),
                'head' => "{$who} wants to " . match ($r['kind']) {
                    'fed' => "jail {$name} for {$size}", 'mute' => "mute {$name} for {$size}", 'mail' => "ban {$name} from mail for {$size}", 'forum' => "ban {$name} from the forums for {$size}", default => "give {$name} {$size}"
                },
                'text' => ($rank ? 'A ' . e($rank['name']) . ' ' . ($most === 0 ? 'cannot do this alone. ' : 'can ' . (in_array($r['kind'], ['money', 'crystals'], true) ? 'give ' : 'go to ') . lcfirst(staff_limit_words(MCC_STAFF_ACTS[$r['kind']][1], $most)) . '. ') : '') . 'The reason given: ' . text_show($r['reason']), 'proof' => isset($proof[(int)$r['id']]) ? proof_folder($proof[(int)$r['id']], $names, true) : '',
                'stamp' => '', 'hidden' => ['amount' => (int)$r['amount'], 'less' => (int)$most], 'acts' => ['approve' => 'Approve'] + ($less ? ['less' => 'Make it ' . staff_amount($r['kind'], (int)$most)] : []) + ['refuse' => 'Refuse'], 'links' => ["staff_player.php?u={$r['target']}" => 'Open the file']];
        }
    }
    if ($wait['appeal'] > 0) {
        $heard = $db->all("SELECT `p`.`act`, `p`.`text`, `p`.`at`, `a`.`by`, `a`.`ok`, `a`.`target`, `a`.`kind`, `a`.`amount`, `a`.`reason`, `a`.`at` AS `done`, `u`.`username`, `b`.`username` AS `from` FROM `v4_staff_appeals` AS `p` INNER JOIN `v4_staff_acts` AS `a` ON `a`.`id` = `p`.`act`
                LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`target` LEFT JOIN `users` AS `b` ON `b`.`userid` = `a`.`by` WHERE `p`.`state` = 'waiting' ORDER BY `p`.`at` LIMIT {$limit}");
        $proof = proof_of('prACT', array_column($heard, 'act'));
        $names = proof_names(array_merge(...array_values($proof)));
        foreach ($heard as $r) {
            if (!staff_appeal_mine($r)) {
                continue;
            }
            $own = in_array((int)$userid, [(int)$r['by'], (int)$r['ok']], true);
            $out[] = ['kind' => 'appeal', 'ref' => (int)$r['act'], 'tab' => 'Appeal', 'at' => (int)$r['at'], 'face' => (int)$r['target'], 'from' => 'from ' . staff_text($r['username'] ?? 'somebody who has left'),
                'head' => staff_text($r['username'] ?? 'Somebody') . ' says it was wrong', 'text' => e(MCC_STAFF_DID[$r['kind']]) . ((int)$r['amount'] > 0 ? ', ' . staff_amount($r['kind'], (int)$r['amount']) : '') . ', by ' . ($own ? 'you' : staff_text($r['from'] ?? 'somebody who has left')) . '. The reason given: ' . text_show($r['reason'])
                    . '<br />&ldquo;' . text_show(text_cut((string)$r['text'], 400)) . '&rdquo;' . ($own ? '<br /><b>You made this decision. Nobody else here could hear it, so look at it as if somebody else had.</b>' : ''), 'proof' => proof_folder($proof[(int)$r['act']] ?? [], $names, true),
                'stamp' => '', 'hidden' => [], 'write' => ['answer' => 'What you tell them'], 'acts' => ['stands' => 'It stands', 'overturn' => 'Overturn it'], 'links' => ["staff_player.php?u={$r['target']}&tab=record" => 'Open the file']];
        }
    }
    if ($wait['apply'] > 0 && staff_can('manage_staff')) {
        foreach (staff_apps_open($limit) as $r) {
            $out[] = ['kind' => 'apply', 'ref' => (int)$r['id'], 'tab' => 'Application', 'at' => (int)$r['at'], 'face' => (int)$r['userid'], 'from' => '', 'head' => staff_text($r['username']) . ' wants to join the staff',
                'text' => "Level {$r['level']}, here for " . staff_since((int)$r['signedup']) . ', ' . ((int)$r['before'] === 0 ? 'never in trouble' : 'punished ' . ((int)$r['before'] === 1 ? 'once' : "{$r['before']} times")) . '. '
                    . ((int)$r['yes'] + (int)$r['no'] === 0 ? 'Your team has not voted yet.' : "Your team voted {$r['yes']} to {$r['no']}."), 'stamp' => '', 'hidden' => [], 'acts' => [], 'links' => ["staff_apply.php?id={$r['id']}" => 'Read the answers and decide']];
        }
    }
    if ($wait['door'] > 0) {
        array_push($out, ...door_cases($limit));
    }
    if ($wait['job'] > 0) {
        $fails = $db->all('SELECT `id`, `cron`, `message`, UNIX_TIMESTAMP(`time_logged`) AS `at` FROM `logs_cron_fails` WHERE `handled` = 0 ORDER BY `id` DESC LIMIT 5');
        if ($fails) {
            $n = $wait['job'];
            $out[] = ['kind' => 'job', 'ref' => (int)$fails[0]['id'], 'tab' => 'Engine room', 'at' => (int)end($fails)['at'], 'face' => 0, 'from' => '', 'head' => $n === 1 ? 'A timed job failed' : "{$n} timed jobs failed", 'text' => 'The last was &ldquo;' . staff_text($fails[0]['cron']) . '&rdquo;: ' . staff_text(text_cut((string)$fails[0]['message'], 160)),
                'stamp' => '', 'hidden' => [], 'acts' => [], 'links' => ['staff_logs.php?action=cron-fails' => 'Read what happened', 'staff_health.php' => 'Health']];
        }
    }
    $held = staff_claims(true);
    foreach ($out as &$c) {
        $c += ['proof' => '', 'write' => [], 'by' => $held["{$c['kind']}:{$c['ref']}"] ?? 0];
    }
    unset($c);
    usort($out, fn (array $a, array $b): int => $a['at'] <=> $b['at']);
    return $out;
}

/** Only the numbers, for the menu: kind => how many. One query. */
function staff_waiting(bool $again = false): array
{
    global $db, $userid;
    if (!$again && isset($GLOBALS['mcc_staff_waiting'])) {
        return $GLOBALS['mcc_staff_waiting'];
    }
    return $GLOBALS['mcc_staff_waiting'] = (function () use ($db, $userid): array {
        $r = $db->row("SELECT (SELECT COUNT(DISTINCT `prREPORTED`) FROM `preports` WHERE `prSTATE` = 'open' AND `prREPORTED` <> ?) AS `report`, (SELECT COUNT(*) FROM `v3_tickets` WHERE `status` = 'waiting' AND `userid` <> ?) AS `ticket`,
            (SELECT COUNT(*) FROM `v4_staff_asks` WHERE `state` = 'waiting' AND `by` <> ?) AS `ask`, (SELECT COUNT(*) FROM `v4_staff_appeals` WHERE `state` = 'waiting') AS `appeal`, (SELECT COUNT(*) FROM `v4_staff_apps` WHERE `state` = 'waiting') AS `apply`, (SELECT COUNT(*) FROM `logs_cron_fails` WHERE `handled` = 0) AS `job`, (SELECT COUNT(*) FROM `v4_door_asks` WHERE `state` = 'waiting') AS `door`", [$userid, $userid, $userid]) ?? [];
        $r = array_map('intval', $r);
        $p = staff_can(['manage_punishments', 'credit_user']);
        // counted the way the desk shows them: only what is this person's to answer
        $ours = fn (string $sql, callable $mine): int => count(array_filter($db->all($sql . ' LIMIT 100'), $mine));
        $r['ask'] = $r['ask'] > 0 && $p ? $ours("SELECT * FROM `v4_staff_asks` WHERE `state` = 'waiting'", staff_ask_mine(...)) : 0;
        $r['appeal'] = $r['appeal'] > 0 && staff_can('manage_punishments') ? $ours("SELECT `a`.* FROM `v4_staff_appeals` AS `p` INNER JOIN `v4_staff_acts` AS `a` ON `a`.`id` = `p`.`act` WHERE `p`.`state` = 'waiting'", staff_appeal_mine(...)) : 0;
        return ['report' => staff_can('manage_player_reports') ? $r['report'] : 0, 'ticket' => $r['ticket'], 'ask' => $r['ask'], 'appeal' => $r['appeal'], 'apply' => $r['apply'], 'job' => staff_can('administrator') ? $r['job'] : 0, 'door' => staff_can('manage_users') ? $r['door'] : 0];
    })();
}

/** Do what a button on a case asks. Returns the message to show. The caller has checked the token. */
function staff_case_do(string $kind, int $ref, string $do, array $post): string
{
    global $db, $userid;
    $needs = ['report' => 'manage_player_reports', 'ticket' => '', 'ask' => ['manage_punishments', 'credit_user'], 'appeal' => 'manage_punishments', 'apply' => 'manage_staff'][$kind] ?? null;
    if ($needs === null || $ref < 1 || ($needs !== '' && !check_access($needs))) {
        return staff_error('That is not yours to answer.');
    }
    // nobody holds up a case they could not answer: their own report or ticket, their own asking, an appeal against them
    $yours = match ($kind) {
        'report' => $ref !== (int)$userid,
        'ask' => ($r = $db->row('SELECT * FROM `v4_staff_asks` WHERE `id` = ?', [$ref])) !== null && staff_ask_mine($r),
        'appeal' => ($r = $db->row('SELECT * FROM `v4_staff_acts` WHERE `id` = ?', [$ref])) !== null && staff_appeal_mine($r),
        'ticket' => (int)$db->value('SELECT `userid` FROM `v3_tickets` WHERE `id` = ?', [$ref], 0) !== (int)$userid,
        default => true,
    };
    if (!$yours) {
        return staff_error('That is not yours to answer.');
    }
    if ($do === 'take' || $do === 'over') {
        return staff_claim($kind, $ref, $do === 'over' && check_access('administrator')) ? staff_done('It is yours. Nobody else will answer it while you do.') : staff_error('Somebody else has that one.');
    }
    if ($do === 'drop') {
        $db->exec('DELETE FROM `v4_staff_claims` WHERE `kind` = ? AND `ref` = ? AND `by` = ?', [$kind, $ref, $userid]);
        return staff_done('Back on the pile.');
    }
    $had = (int)$db->value('SELECT `by` FROM `v4_staff_claims` WHERE `kind` = ? AND `ref` = ? AND `at` >= ?', [$kind, $ref, time() - MCC_STAFF_HOLD], 0) === (int)$userid;
    if (!staff_claim($kind, $ref)) {
        return staff_error('Somebody else has that one.');
    }
    $why = 'Pick something to do.';
    $said = '';
    if ($kind === 'report') {
        return staff_report_do($ref, $do, $post);
    }
    if ($kind === 'ticket' && $do === 'reply') {
        $n = (int)$db->value('SELECT COUNT(*) FROM `v3_ticket_posts` WHERE `ticket` = ?', [$ref]);
        $why = (int)$db->value('SELECT `userid` FROM `v3_tickets` WHERE `id` = ?', [$ref], 0) === (int)$userid ? 'That is your own ticket.' : ticket_reply($ref, (int)$userid, true, typed_keep(in_str('answer', 0, '', $post)));
        if ($why === null) {
            staff_worked('ticket', "ticket:{$ref}:{$n}");
            staff_log("Answered ticket #{$ref}");
            $said = 'Your answer is sent.';
        }
    } elseif ($kind === 'ask' && in_array($do, ['approve', 'less', 'refuse'], true)) {
        $asked = $db->row('SELECT * FROM `v4_staff_asks` WHERE `id` = ?', [$ref]);
        $less = $asked === null ? 0 : (int)staff_limit(MCC_STAFF_ACTS[$asked['kind']][1], (int)$asked['by']);
        $give = $asked === null || $do === 'refuse' ? 0 : ($do === 'approve' ? (int)$asked['amount'] : $less);
        $why = $do === 'less' && $less < 1 ? 'They cannot give any less.' : staff_ask_answer($ref, $give);
        $said = $do === 'refuse' ? 'Refused. They have been told.' : 'Done, and they have been told.';
        if ($why === null) {
            staff_worked('case', "ask:{$ref}");
        }
    } elseif ($kind === 'appeal' && in_array($do, ['stands', 'overturn'], true)) {
        $why = staff_appeal_answer($ref, $do === 'overturn', in_str('answer', 2000, '', $post));
        $said = $do === 'overturn' ? 'Overturned. It no longer counts against them.' : 'The decision stands. They have been told why.';
    }
    if ($why === null) {
        staff_unclaim($kind, $ref);
        return staff_done($said);
    }
    // what they cannot give goes back on the pile for somebody higher, and so does an appeal they had not taken in hand before
    if ($kind === 'ask' || ($kind === 'appeal' && !$had)) {
        staff_unclaim($kind, $ref);
    }
    return staff_error($why);
}

/** Answer every report about one player that was on the page, once: a punishment or a dismissal closes them. */
function staff_report_do(int $ref, string $do, array $post): string
{
    global $db, $userid;
    $upto = in_int('upto', 0, $post);
    $minutes = preg_match('/^mute(\d{1,5})$/', $do, $m) ? (int)$m[1] : 0;
    if ($ref === (int)$userid || !($do === 'dismiss' || $do === 'warn' || $minutes > 0)) {
        return staff_error($ref === (int)$userid ? 'Somebody else reads the reports about you.' : 'Pick something to do.');
    }
    $target = $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [$ref]);
    $no = 'Somebody has dealt with that already.';
    $done = $db->attempt(function () use ($db, $ref, $upto, $do, $minutes, $target, $post, &$no): bool {
        $rows = $db->all("SELECT `prID`, UNIX_TIMESTAMP(`prAT`) AS `at` FROM `preports` WHERE `prREPORTED` = ? AND `prSTATE` = 'open' AND `prID` <= ? ORDER BY `prID` FOR UPDATE", [$ref, $upto]);
        if (!$rows) {
            return false;
        }
        $GLOBALS['mcc_staff_took'] = max(0, time() - (int)min(array_column($rows, 'at')));
        if ($do !== 'dismiss') {
            $reason = in_str('reason', 1000, '', $post);
            $no = staff_do($minutes > 0 ? 'mute' : 'warn', $target, $minutes, $reason === '' ? 'Reported by other players' : $reason);
            if ($no !== null) {
                return false;
            }
        }
        proof_close($ref, $upto, $do === 'dismiss' ? 'closed' : 'acted', $do === 'dismiss' ? 0 : (int)$GLOBALS['mcc_staff_act']);       // kept with the decision (engine/mods/Proof.php)
        staff_log(($do === 'dismiss' ? 'Closed ' : 'Acted on ') . staff_count(count($rows), 'report') . ' about ' . ($target['username'] ?? 'a deleted player') . " [{$ref}]");
        staff_worked('case', "report:{$ref}:{$upto}");
        return true;
    });
    unset($GLOBALS['mcc_staff_took']);
    if ($done) {
        staff_unclaim('report', $ref);
    }
    return $done ? staff_done($do === 'dismiss' ? 'Closed. Whoever reported it has been told that nothing was done.' : ($target['username'] ?? '') . ($do === 'warn' ? ' has been warned.' : ' is muted.') . ' The report is closed, and kept with the decision.') : staff_error($no);
}

/** "8 months", "3 days": how long since a moment. */
function staff_since(int $at): string
{
    $days = max(0, intdiv(time() - $at, 86400));
    return $days < 1 ? 'less than a day' : ($days < 60 ? staff_count($days, 'day') : ($days < 730 ? staff_count(intdiv($days, 30), 'month') : staff_count(intdiv($days, 365), 'year')));
}

/* ---- the case file: the way a case looks ---- */

/** One case as a folder on the desk. $page is where its form goes; $token one token shared by every form on the page. */
function staff_case_html(array $c, string $page, string $token, int $n = 0, array $replies = []): string
{
    global $userid;
    $names = staff_people();
    $other = $c['by'] !== 0 && $c['by'] !== (int)$userid;
    $id = "case-{$c['kind']}-{$c['ref']}";
    $act = '';
    foreach ($other ? [] : $c['acts'] as $do => $words) {
        $act .= "<button name='do' value='{$do}'" . ($act === '' ? " class='ink'" : '') . '>' . e($words) . '</button>';
    }
    foreach ($c['links'] as $href => $words) {
        $act .= "<a href='" . e($href) . "'" . ($act === '' ? " class='ink'" : '') . '>' . e($words) . '</a>';
    }
    $write = '';
    foreach ($other ? [] : $c['write'] as $name => $label) {
        $write .= "<label for='{$id}-w'>" . e($label) . '</label>' . ($replies ? "<select data-reply-to='{$id}-w' aria-label='Use a saved reply' hidden><option value=''>Use a saved reply</option>" . implode('', array_map(fn (array $r): string => "<option value='" . text_show(typed_back($r['text'])) . "'>" . text_show(typed_back($r['title'])) . '</option>', $replies)) . '</select>' : '')
            . "<textarea id='{$id}-w' name='{$name}' rows='3' maxlength='2000'>" . (in_str('case', 12, '', $_POST) === $c['kind'] && in_int('ref', 0, $_POST) === $c['ref'] && is_string($_POST[$name] ?? null) ? e($_POST[$name]) : '') . '</textarea>';
    }
    if (!$other && $c['kind'] === 'report' && count($c['acts']) > 1) {
        $write .= "<label for='{$id}-w'>What you tell them, if you act</label><input type='text' id='{$id}-w' name='reason' maxlength='" . MCC_STAFF_REASON . "' placeholder='Reported by other players' />";
    }
    $hold = !isset(['job' => 1, 'apply' => 1, 'door' => 1][$c['kind']]) ? ($other ? "<p class='case-by'>" . ui_icon('lock', 16) . '<span>' . e($names[$c['by']]['username'] ?? 'Somebody') . ' has this one.</span>' . (staff_can('administrator') ? "<button name='do' value='over' class='line'>Take it over</button>" : '') . '</p>'
        : "<p class='case-by'>" . ($c['by'] === 0 ? "<button name='do' value='take' class='line'>I have this one</button>" : "<span>You have this one.</span><button name='do' value='drop' class='line'>Put it back</button>") . '</p>') : '';
    $hidden = "<input type='hidden' name='verf' value='{$token}' /><input type='hidden' name='case' value='{$c['kind']}' /><input type='hidden' name='ref' value='{$c['ref']}' />";
    foreach ($c['hidden'] as $k => $v) {
        $hidden .= "<input type='hidden' name='{$k}' value='" . e((string)$v) . "' />";
    }
    return "<article class='case t" . ($n % 3) . ($other ? ' held' : '') . "' id='{$id}'><i class='case-tab'>" . e($c['tab']) . "</i><div class='case-pic'>" . ($c['face'] > 0 ? art_face_img($c['face'], 98) : ui_icon('gear', 60)) . "</div><form class='case-file' action='{$page}' method='post' data-play>{$hidden}<small>"
        . ($c['at'] > 0 ? talk_when($c['at']) : 'Some time ago') . ($c['from'] !== '' ? ", {$c['from']}" : '') . "</small><h4>{$c['head']}</h4>" . ($c['text'] !== '' ? "<p>{$c['text']}</p>" : '') . $c['proof'] . ($write !== '' ? "<div class='case-write'>{$write}</div>" : '') . "<div class='case-go'>{$act}</div>{$hold}</form>"
        . ($c['stamp'] !== '' ? "<span class='stamp'>" . e($c['stamp']) . '</span>' : '') . '</article>';
}

/** The desk with nothing on it, which in a small game is most evenings. */
function staff_desk_clear(string $words): string
{
    return "<div class='desk-clear'><svg viewBox='0 0 420 170' width='420' height='170' aria-hidden='true'><path class='dk' d='M0 138h420v6H0z'/><path class='lt' d='M100 70L52 138h144L148 70z'/><path class='mt' d='M56 131h56v7H56zM82 72l7-3v62h-7zM80 74l-4-6 42-34 5 7z'/><path class='sh' d='M112 36h24l16 34H96z'/>
        <path class='mn' d='M196 124h118v14H196zM206 116h44l6 8h-50z'/><path class='pp' d='M202 120h106v5H202z'/><path class='mt' d='M344 112h28v20a6 6 0 01-6 6h-16a6 6 0 01-6-6zM372 116h6a6 6 0 010 14h-6v-4h5a2 2 0 000-6h-5z'/><path class='st' d='M352 104c-5-8 5-10 0-18M363 104c-5-8 5-10 0-18'/></svg><p>{$words}</p></div>";
}

/* ---- saved replies and notes ---- */

function staff_replies(): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_staff_replies` ORDER BY `title`, `id` LIMIT 60');
}

function staff_notes(int $about, int $limit = 40): array
{
    global $db;
    return $db->all("SELECT `n`.*, `u`.`username` FROM `v4_staff_notes` AS `n` LEFT JOIN `users` AS `u` ON `u`.`userid` = `n`.`by` WHERE `n`.`userid` = ? ORDER BY `n`.`id` DESC LIMIT {$limit}", [$about]);
}

/* ---- one search box ---- */

/**
 * Players, pages, settings, items, shops and crimes that match a few letters, only what this member of staff may open.
 * Returns [[kind, words, note, href, userid or 0], ...].
 */
function staff_find(string $q, int $each = 6): array
{
    global $db;
    $q = trim($q);
    if ($q === '') {
        return [];
    }
    $out = [];
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $first = addcslashes($q, '%_\\') . '%';
    $id = ctype_digit($q) && strlen($q) < 11 ? (int)$q : 0;
    foreach ($db->all("SELECT `userid`, `username`, `level`, `laston` FROM `users` WHERE `userid` = ? OR `username` LIKE ? ORDER BY `userid` = ? DESC, `username` LIKE ? DESC, `laston` DESC LIMIT {$each}", [$id, $like, $id, $first]) as $r) {
        $out[] = ['Player', (string)$r['username'], "Level {$r['level']}, #{$r['userid']}", "staff_player.php?u={$r['userid']}", (int)$r['userid']];
    }
    $has = fn (string $words): bool => stripos($words, $q) !== false;
    foreach (MCC_STAFF_MENU as $area => [, $links]) {
        foreach ($links as $l) {
            if (($l[2] === '' || staff_can($l[2])) && ($has($l[1]) || $has($area) || $has($l[3] ?? ''))) {
                $out[] = ['Page', $l[1], $area, $l[0], 0];
            }
        }
    }
    if (staff_can('administrator')) {
        foreach (staff_settings_all() as $name => $s) {
            if ($has($s[0]) || $has($s[4] ?? '') || $has($name)) {
                $out[] = ['Setting', $s[0], $s[3], $s['page'] . '#set-' . $name, 0];
            }
        }
    }
    foreach ([['manage_items', 'Item', 'items', 'itmid', 'itmname', 'staff_items.php?action=edititem&ID='], ['manage_shops', 'Shop', 'shops', 'shopID', 'shopNAME', 'staff_shops.php?action=editshop&ID='], ['manage_crimes', 'Crime', 'crimes', 'crimeID', 'crimeNAME', 'staff_crimes.php?action=editcrime&ID='],
        ['manage_gangs', 'Gang', 'gangs', 'gangID', 'gangNAME', 'staff_gangs.php?action=gedit&gang=']] as [$perm, $kind, $table, $key, $col, $href]) {
        if (staff_can($perm)) {
            foreach ($db->all("SELECT `{$key}` AS `k`, `{$col}` AS `n` FROM `{$table}` WHERE `{$col}` LIKE ? ORDER BY `{$col}` LIKE ? DESC, `{$col}` LIMIT {$each}", [$like, $first]) as $r) {
                $out[] = [$kind, typed_back($r['n']), '', $href . $r['k'], 0];
            }
        }
    }
    return array_slice($out, 0, 40);
}

/* ---- the switchboard ---- */

const MCC_CITY_BONUS_HOURS = [1 => '1 hour', 3 => '3 hours', 12 => '12 hours', 24 => '1 day', 48 => '2 days'];
/** Bonuses the owner can hand the whole city: name => [words, what it does, kind in engine/Bonus.php, percent]. */
const MCC_CITY_BONUSES = ['exp' => ['Double EXP', 'For everybody, everywhere', 'exp_gain', 100], 'crime' => ['Crimes pay half as much again', 'Every crime, in every city', 'crime_pay', 50], 'gym' => ['Gym gains up by half', 'Strength, agility, guard and labour', 'gym_gain', 50], 'job' => ['Jobs pay half as much again', 'Every job', 'job_pay', 50]];
/** Features that can be shut on their own: name => [words, the pages it covers]. */
const MCC_CITY_FEATURES = ['casino' => ['The casino', ['casino.php', 'slotsmachine.php', 'roulette.php', 'lucky.php', 'lottery.php', 'backroom.php']], 'chat' => ['Chat', ['chat.php']], 'blackout' => ['The Big Blackout', ['blackout.php']], 'forums' => ['Forums', ['forums.php']], 'market' => ['Item market', ['itemmarket.php', 'imadd.php']], 'cmarket' => ['Gold market', ['cmarket.php']],
    'auction' => ['Auction house', ['auction.php']], 'attack' => ['Attacking', ['attack.php']], 'bounties' => ['Bounties', ['bounties.php']], 'heist' => ['Heists', ['heist.php']], 'sending' => ['Sending money and gold', ['sendcash.php', 'sendcrys.php', 'sendbank.php', 'sendcyber.php', 'deal.php']], 'polls' => ['Polls', ['polling.php']], 'travel' => ['Travel', ['monorail.php', 'motors.php']], 'dirt' => ['The darkroom and funny money', ['dirt.php', 'funny.php']], 'spies' => ['Spies and treaties', ['spy.php', 'pacts.php']], 'siege' => ['Nights between gangs', ['siege.php']], 'drafts' => ['The Drafting Room', ['vaults.php', 'dare.php']], 'train' => ['The Night Mail', ['train.php']], 'nightwork' => ['Night work', ['nightwork.php']], 'films' => ['Films behind a link', ['replay.php', 'films.php']], 'loft' => ['Homes in the round', ['loft.php']], 'con' => ['The long con', ['con.php']],
    'prowl' => ['Housebreaking', ['prowl.php']], 'convoy' => ['The Night Roads', ['convoy.php']], 'insider' => ['The insider', ['insider.php']], 'tenders' => ['Tenders', ['tenders.php']], 'grid' => ['The Grid', ['grid.php']], 'control' => ['Grid Control', ['control.php']], 'lab' => ['The machine halls', ['lab.php']],
    'operator' => ['Margin', ['operator.php']], 'mate' => ['Your Machine', ['mate.php']], 'showroom' => ['The showroom', ['showroom.php']], 'meter' => ['The meter', ['meter.php']], 'nature' => ['Your nature', ['nature.php']], 'feed' => ['Earwig', ['feed.php']], 'bigmoney' => ['Follow the Money', ['follow.php']]];

/** The city's bonuses that have not run out: name => moment they end. */
function city_bonuses(?int $now = null): array
{
    global $set;
    $all = json_decode((string)($set['city_bonus'] ?? ''), true);
    $now ??= time();
    return is_array($all) ? array_filter(array_map('intval', array_intersect_key($all, MCC_CITY_BONUSES)), fn (int $until): bool => $until > $now) : [];
}

function city_bonus(int $userid, string $kind): int
{
    $sum = 0;
    foreach (city_bonuses() as $name => $_) {
        $sum += MCC_CITY_BONUSES[$name][2] === $kind ? MCC_CITY_BONUSES[$name][3] : 0;
    }
    return $sum;
}
bonus_provide('city_bonus', 'A city-wide bonus');

/** What is shut: feature => true. */
function city_shut(): array
{
    global $set;
    return array_intersect_key(array_fill_keys(array_filter(explode(',', (string)($set['city_off'] ?? ''))), true), MCC_CITY_FEATURES);
}

/** The feature that covers this page, if the owner has shut it: its words, or ''. */
function city_shut_page(string $page): string
{
    foreach (city_shut() as $name => $_) {
        if (in_array($page, MCC_CITY_FEATURES[$name][1], true)) {
            return MCC_CITY_FEATURES[$name][0];
        }
    }
    return '';
}

/** The levers for the page: [key, name, what it does, on, seconds left or 0, needs asking first, choose hours]. */
function city_levers(): array
{
    global $set;
    $now = time();
    $out = [];
    $on = city_bonuses($now);
    foreach (MCC_CITY_BONUSES as $k => [$name, $text]) {
        $out[] = ['key' => "bonus:{$k}", 'name' => $name, 'text' => $text, 'on' => isset($on[$k]), 'left' => isset($on[$k]) ? $on[$k] - $now : 0, 'sure' => '', 'hours' => true, 'top' => $k === 'exp' || isset($on[$k])];
    }
    $run = happening_now($now);
    foreach (MCC_HAPPENINGS as $k => $h) {
        $is = $run !== null && $run['key'] === $k;
        $out[] = ['key' => "event:{$k}", 'name' => $h['name'], 'text' => implode('. ', $h['rules']) . ($is ? '' : ', for ' . MCC_HAPPENING_HOURS . ' hours'), 'on' => $is, 'left' => $is ? $run['to'] - $now : 0, 'sure' => '', 'hours' => false, 'top' => $is || $k === 'blackout' || $k === 'docks'];
    }
    $out = array_merge($out, blackout_levers());
    $door = (string)($set['city_nosignup'] ?? '') !== '1';
    $shut = (string)($set['city_closed'] ?? '') === '1';
    $out[] = ['key' => 'signups', 'name' => 'New sign-ups', 'text' => $door ? 'The door is open' : 'Nobody new can come in', 'on' => $door, 'left' => 0, 'sure' => $door ? 'Close the door to new players?' : '', 'hours' => false, 'top' => true];
    $out[] = ['key' => 'closed', 'name' => 'Maintenance', 'text' => $shut ? 'Only staff can come in' : 'Shuts the game to everybody but staff', 'on' => $shut, 'left' => 0, 'sure' => $shut ? '' : 'Shut the game to everybody but staff?', 'hours' => false, 'top' => true];
    $out[] = ['key' => 'doormail', 'name' => 'Password links by email', 'text' => door_mail_words(), 'on' => door_mail_on(), 'left' => 0, 'sure' => '', 'hours' => false, 'top' => door_mail_on()];
    $off = city_shut();
    foreach (MCC_CITY_FEATURES as $k => [$name]) {
        $out[] = ['key' => "page:{$k}", 'name' => $name, 'text' => isset($off[$k]) ? 'Closed to players' : 'Open', 'on' => !isset($off[$k]), 'left' => 0, 'sure' => '', 'hours' => false, 'top' => isset($off[$k])];
    }
    return $out;
}

/** Pull a lever. $want is 'on' or 'off', so a form sent twice does it once. Returns the message to show. Administrators only: the caller checks. */
function city_lever(string $key, string $want, array $post): string
{
    global $set;
    [$kind, $what] = explode(':', $key . ':');
    $on = $want === 'on';
    $now = time();
    $said = 'Nothing to change.';
    $new = [];
    if ($kind === 'bonus' && isset(MCC_CITY_BONUSES[$what])) {
        $all = city_bonuses($now);
        $hours = in_int('hours', 1, $post);
        $hours = isset(MCC_CITY_BONUS_HOURS[$hours]) ? $hours : 1;
        if ($on === isset($all[$what])) {
            return staff_error('It is already ' . ($on ? 'on.' : 'off.'));
        }
        unset($all[$what]);
        $new['city_bonus'] = json_encode($on ? $all + [$what => $now + $hours * 3600] : $all);
        $said = MCC_CITY_BONUSES[$what][0] . ($on ? ' is on for ' . MCC_CITY_BONUS_HOURS[$hours] . '.' : ' is off.');
    } elseif ($kind === 'event' && isset(MCC_HAPPENINGS[$what])) {
        $run = happening_now($now);
        if ($on === ($run !== null && $run['key'] === $what)) {
            return staff_error('It is already ' . ($on ? 'on.' : 'off.'));
        }
        // staff_run ones end by themselves and the timetable takes over again; stopping one early keeps the city quiet until it would have ended
        $new['engine_happening'] = $on ? "{$what}:" . ($now + MCC_HAPPENING_HOURS * 3600) : 'none:' . $run['to'];
        $new['engine_city_due'] = '0';
        $said = MCC_HAPPENINGS[$what]['name'] . ($on ? ' has started. It lasts ' . MCC_HAPPENING_HOURS . ' hours.' : ' is over.');
    } elseif ($kind === 'night') {
        $hours = in_int('hours', 1, $post);
        [$done, $said] = blackout_lever($what, $on, isset(MCC_CITY_BONUS_HOURS[$hours]) ? $hours : 1, (int)($GLOBALS['ir']['userid'] ?? 0));
        $done && staff_log('Switchboard: ' . $said);
        return $done ? staff_done($said) : staff_error($said);
    } elseif ($kind === 'doormail') {
        [$done, $said] = door_mail_lever($on);
        return $done ? staff_done($said) : staff_error($said);
    } elseif ($kind === 'signups') {
        $new['city_nosignup'] = $on ? '' : '1';
        $said = $on ? 'The door is open. New players can sign up.' : 'The door is closed. Nobody new can sign up.';
    } elseif ($kind === 'closed') {
        $new['city_closed'] = $on ? '1' : '';
        if ($on) {
            $new['city_closed_say'] = typed_keep(text_cut(in_str('say', 2000, '', $post), 300));
        }
        $said = $on ? 'The game is shut. Staff can still come in, and you can open it again here.' : 'The game is open again.';
    } elseif ($kind === 'page' && isset(MCC_CITY_FEATURES[$what])) {
        $off = city_shut();
        unset($off[$what]);
        $off += $on ? [] : [$what => true];
        ksort($off);
        $new['city_off'] = implode(',', array_keys($off));
        $said = MCC_CITY_FEATURES[$what][0] . ($on ? ': open again.' : ': closed to players.');
    }
    // a happening moves the city's own clock as well, which is nothing to undo
    return $new && staff_settings($new, 'Switchboard: ' . $said, 'switch', $kind === 'signups' || $kind === 'page' || $kind === 'closed') ? staff_done($said) : staff_error('It is already that way.');
}

/* ---- the state of the city ---- */

/**
 * Whether a page's lines in the ledger make money or spend it for good, day by day: ['2026-12-22' => ['made' => , 'spent' => ], ...]. Players' money
 * only: what residents earn and spend is not in it, and what they pay a player is. Finished days are kept in a setting, so only today is added up.
 */
function city_money(int $days = 14, ?int $now = null): array
{
    global $db, $set;
    $now ??= time();
    $kept = json_decode((string)($set['engine_money_players'] ?? ''), true);
    $kept = is_array($kept) ? $kept : [];
    $want = [];                                  // the days not worked out yet, and today: one query for all of them
    for ($i = $days - 1; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} days", $now));
        if ($i === 0 || !isset($kept[$day])) {
            $want[$day] = ['made' => 0, 'spent' => 0];
        }
    }
    $list = array_keys($want);
    $from = array_map(strtotime(...), $list);
    // between two players, or between a pocket and a bank, a page's lines add up to nothing; what is left over was made or is gone
    foreach ($db->all('SELECT INTERVAL(`l`.`at`, ' . implode(', ', $from) . ") - 1 AS `d`, MAX(`l`.`at`) AS `last`, `l`.`page`, SUM(`l`.`delta`) AS `n` FROM `v3_ledger` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid`
            WHERE `l`.`at` >= ? AND `l`.`at` <= ? AND `l`.`wallet` <> 'crystals' AND COALESCE(`u`.`user_level`, 1) <> 0 GROUP BY `d`, `l`.`page`", [$from[0], $now]) as $x) {
        $day = $list[(int)$x['d']];
        if ((int)$x['last'] < strtotime("{$day} +1 day")) {             // the days between two that are wanted are kept already
            $want[$day][$x['n'] > 0 ? 'made' : 'spent'] += abs((int)$x['n']);
        }
    }
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} days", $now));
        $out[$day] = $want[$day] ?? $kept[$day];
    }
    $new = count($want) > 1;
    unset($want[$list[count($list) - 1]]);
    $kept += $want;
    if ($new) {
        setting_put('engine_money_players', (string)json_encode(array_slice(array_intersect_key($kept, $out), -$days, null, true)));
        $db->exec("DELETE FROM `settings` WHERE `conf_name` = 'engine_money_days'");      // the same days with residents' own money in them
    }
    return $out;
}

/** A plain verdict on today's money, against the days before. */
function city_money_verdict(array $days): string
{
    $past = array_slice(array_filter($days, fn (array $d): bool => $d['made'] + $d['spent'] > 0), 0, -1);
    $made = array_sum(array_column($past, 'made'));
    $spent = array_sum(array_column($past, 'spent'));
    if ($made + $spent === 0) {
        return 'Come back tomorrow. One day says nothing about where the money goes.';
    }
    $r = $spent > 0 ? $made / $spent : INF;
    return match (true) {
        $r > 3 => 'Money is piling up: far more is made than spent. Prices will start to mean nothing. Give players something worth saving for.',
        $r > 1.6 => 'Loose. A good deal more is made than spent. Watch it if it goes on for weeks.',
        $r >= 0.9 => 'Healthy. A little more is made than spent, as it should be while the city grows.',
        default => 'Tight. More is spent than made, so new players will feel poor.',
    };
}

/** What the page's first line says: who is about, who is new, who came back. */
function city_pulse(?int $now = null): array
{
    global $db;
    $now ??= time();
    $day = strtotime('today', $now);
    $r = $db->row('SELECT (SELECT COUNT(*) FROM `users` WHERE `user_level` > 0 AND `laston` > ?' . cast_not_sql('`userid`') . ') AS `online`, (SELECT COUNT(*) FROM `users` WHERE `user_level` > 0 AND `signedup` >= ?' . cast_not_sql('`userid`') . ') AS `new`,
        (SELECT COUNT(*) FROM `users` WHERE `user_level` > 0 AND `laston` >= ?' . cast_not_sql('`userid`') . ') AS `today`', [$now - MCC_ONLINE_SECONDS, $day, $day]);
    $busy = $db->row('SELECT `c`.`cityname`, COUNT(*) AS `n` FROM `users` AS `u` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `u`.`user_level` > 0 AND `u`.`laston` > ?' . cast_not_sql() . ' GROUP BY `c`.`cityid`, `c`.`cityname` ORDER BY `n` DESC LIMIT 1', [$now - MCC_ONLINE_SECONDS]);
    return ['online' => (int)$r['online'], 'new' => (int)$r['new'], 'today' => (int)$r['today'], 'busy' => $busy === null ? '' : (string)$busy['cityname'], 'busy_n' => (int)($busy['n'] ?? 0)];
}

/** Players back today after a week or more away: their last page before today was long ago. Noted by city_came_back(). */
function city_back(): array
{
    global $db;
    return $db->all("SELECT `u`.`userid`, `u`.`username`, `w`.`at` FROM `v4_staff_work` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`by` WHERE `w`.`kind` = 'back' AND `w`.`at` >= ? ORDER BY `w`.`at` DESC LIMIT 12", [strtotime('today')]);
}

/** Where players have been spending their time today, from the ledger: [[words, players], ...]. */
function city_busy(int $limit = 5): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `page`, COUNT(DISTINCT `userid`) AS `n` FROM `v3_ledger` WHERE `at` >= ? AND `page` NOT LIKE 'staff%' AND `page` NOT IN ('cli', '', 'residents') GROUP BY `page` ORDER BY `n` DESC, `page` LIMIT {$limit}", [strtotime('today')]) as $r) {
        $out[] = [ledger_label((string)$r['page'], ''), (int)$r['n']];
    }
    return $out;
}

/** The ages and numbers of a team: userid => [cases, tickets, seconds on duty] since a moment. */
function staff_tally(int $from, ?int $to = null): array
{
    global $db;
    $to ??= time() + 1;
    $out = [];
    foreach ($db->all("SELECT `by`, SUM(`kind` = 'case') AS `cases`, SUM(`kind` = 'ticket') AS `tickets` FROM `v4_staff_work` WHERE `at` >= ? AND `at` < ? AND `kind` IN ('case', 'ticket') GROUP BY `by`", [$from, $to]) as $r) {
        $out[(int)$r['by']] = ['cases' => (int)$r['cases'], 'tickets' => (int)$r['tickets'], 'seconds' => 0];
    }
    foreach ($db->all('SELECT `userid`, SUM(`seconds`) AS `s` FROM `v4_staff_hours` WHERE `day` >= ? AND `day` < ? GROUP BY `userid`', [date('Y-m-d', $from), date('Y-m-d', $to + 86399)]) as $r) {
        $out[(int)$r['userid']] = ($out[(int)$r['userid']] ?? ['cases' => 0, 'tickets' => 0]) + ['seconds' => 0];
        $out[(int)$r['userid']]['seconds'] = (int)$r['s'];
    }
    return $out;
}
