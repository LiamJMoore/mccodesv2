<?php
declare(strict_types=1);

/**
 * LMCodes: requests for something only an insider can bring, the people who took the blame, and the clock for both. The rules are at the head of engine/mods/Insider.php.
 */

/** Open requests that somebody else has posted, those for this trade first. Nobody is named. */
function insider_board(int $userid, string $trade, int $limit = 8): array
{
    global $db;
    return $db->all("SELECT `id`, `trade`, `form`, `pay`, `made` FROM `v4_insider_asks` WHERE `state` = 'open' AND `userid` <> ? ORDER BY `trade` = ? DESC, `made` LIMIT " . max(1, min(30, $limit)), [$userid, $trade]);
}

/** Their own: open ones, and the last few that were answered. The name is there only if it was given. */
function insider_asked(int $userid): array
{
    global $db;
    return $db->all("SELECT `a`.*, IF(`a`.`shown` = 1, `u`.`username`, NULL) AS `name` FROM `v4_insider_asks` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`who` AND `a`.`shown` = 1
        WHERE `a`.`userid` = ? AND (`a`.`state` = 'open' OR (`a`.`state` = 'done' AND `a`.`got` > ?)) ORDER BY `a`.`id` DESC LIMIT 5", [$userid, time() - 14 * 86400]);
}

/** Those they answered, for saying who they are if they like. */
function insider_answered(int $userid): array
{
    global $db;
    return $db->all("SELECT `id`, `trade`, `form`, `got`, `shown` FROM `v4_insider_asks` WHERE `who` = ? AND `got` > ? ORDER BY `got` DESC LIMIT 4", [$userid, time() - 14 * 86400]);
}

/** Post one. $pay is 0 to 2, out of MCC_INSIDER_ASK_PAYS. The money is taken now and held. */
function insider_ask(int $userid, string $trade, string $form, int $pay): array|string
{
    return insider_do($userid, null, function (array &$me, array &$later) use ($userid, $trade, $form, $pay): array|string {
        global $db;
        if (!isset(insider_book()[$trade], MCC_INSIDER_ASK_PAYS[$pay]) || !in_array($form, insider_forms_of($trade), true)) {
            return 'Nobody in that trade could bring you one.';
        }
        if ($me['level'] < MCC_INSIDER_ASK_LEVEL) {
            return 'Nobody would know who was asking. Come back at level ' . MCC_INSIDER_ASK_LEVEL . '.';
        }
        if ($me['employed'] && $me['trade'] === $trade) {
            return 'You work there. Keep your own eyes open.';
        }
        $n = (int)$db->value("SELECT (SELECT COUNT(*) FROM `v4_insider_asks` WHERE `userid` = ? AND `state` = 'open') + (SELECT COUNT(*) FROM `v4_insider_know` WHERE `userid` = ? AND `state` = 'held' AND `bought` = 1 AND `until` > ?)", [$userid, $userid, time()], 0);
        if ($n >= MCC_INSIDER_ASK_OPEN) {
            return 'Two at a time, counting what you have been brought and not used. More than that, and people start to talk about you.';
        }
        $sum = days_share(MCC_INSIDER_ASK_PAYS[$pay], $me['level']);
        if (!heist_money($userid, -$sum, 'held for somebody on the inside')) {
            return 'It has to be paid in advance, and you do not have ' . money_formatter($sum) . ' on you.';
        }
        $db->insert('v4_insider_asks', ['userid' => $userid, 'trade' => $trade, 'form' => $form, 'pay' => $sum, 'made' => time()]);
        $later[] = fn () => insider_due(time() + MCC_INSIDER_NPC_AFTER);
        return ['pay' => $sum];
    });
}

/** Take one back, with the money. */
function insider_unask(int $userid, int $id): array|string
{
    return insider_do($userid, null, function () use ($userid, $id): array|string {
        global $db;
        $pay = (int)$db->value("SELECT `pay` FROM `v4_insider_asks` WHERE `id` = ? AND `userid` = ? AND `state` = 'open' FOR UPDATE", [$id, $userid], 0);
        if ($pay === 0) {
            return 'Somebody has answered it, or you took it back already.';
        }
        $db->exec("UPDATE `v4_insider_asks` SET `state` = 'back' WHERE `id` = ?", [$id]);
        heist_money($userid, $pay, 'request withdrawn');
        return ['pay' => $pay];
    });
}

/** What an answer would put in this player's hand: at most a share of their own day, less what the envelope costs. ['gets', 'back' => to whoever asked] */
function insider_fetches(int $pay, int $level): array
{
    $paid = min($pay, days_share(MCC_INSIDER_PAY_MOST, $level));
    return ['paid' => $paid, 'gets' => intdiv($paid * (100 - MCC_INSIDER_PAY_CUT), 100), 'back' => $pay - $paid];
}

/** Answer one with a piece of one's own. Neither side is told who the other is. */
function insider_answer(int $userid, int $ask, int $piece): array|string
{
    global $db;
    $by = (int)$db->value("SELECT `userid` FROM `v4_insider_asks` WHERE `id` = ? AND `state` = 'open'", [$ask], 0);
    if ($by === 0) {
        return 'Somebody was there before you, or it was taken back.';
    }
    if ($by === $userid) {
        return 'That one is your own.';
    }
    if (accounts_shared([$userid, $by])) {
        return 'This one is not for you. There are others.';
    }
    return insider_do($userid, null, function (array &$me, array &$later) use ($db, $userid, $ask, $piece, $by): array|string {
        $a = $db->row("SELECT * FROM `v4_insider_asks` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$ask]);
        $k = insider_take($userid, $piece);
        if ($a === null || $k === null) {
            return $a === null ? 'Somebody was there before you, or it was taken back.' : 'You do not have that any more.';
        }
        if ($k['bought'] || $k['trade'] !== $a['trade'] || $k['form'] !== $a['form']) {
            return 'That is not what they are looking for.';
        }
        $since = time() - MCC_INSIDER_PAIR;
        if ($db->value("SELECT 1 FROM `v4_insider_asks` WHERE (`userid` = ? AND `who` = ? AND `got` > ?) OR (`userid` = ? AND `who` = ? AND `got` > ?) LIMIT 1", [$by, $userid, $since, $userid, $by, $since]) !== null) {
            return 'You have dealt with this one lately, without knowing it. Give it a week.';
        }
        $sum = insider_fetches((int)$a['pay'], $me['level']);
        // it changes hands: the same piece, with less time left on it, that can only be used
        if ($db->exec("UPDATE `v4_insider_know` SET `userid` = ?, `bought` = 1, `until` = LEAST(`until`, ?) WHERE `id` = ? AND `state` = 'held'", [$by, time() + MCC_INSIDER_BOUGHT_KEEPS * 86400, $piece]) !== 1) {
            return 'You do not have that any more.';
        }
        $db->exec("UPDATE `v4_insider_asks` SET `state` = 'done', `who` = ?, `got` = ?, `paid` = ? WHERE `id` = ?", [$userid, time(), $sum['gets'], $ask]);
        heist_money($userid, $sum['gets'], 'an envelope, no name on it');
        heist_money($by, $sum['back'], 'change from an envelope');
        event_add($by, 'Somebody on the inside has answered you. They have left ' . e(lcfirst($k['name'])) . " in your locker, and no name. <a href='insider.php'>Look at it</a>");
        $me['talk'] += 2;
        return ['gets' => $sum['gets'], 'name' => $k['name']];
    }, [$by]);
}

/** Say who you were. */
function insider_unmask(int $userid, int $id): array|string
{
    return insider_do($userid, null, function (array &$me) use ($userid, $id): array|string {
        global $db;
        $to = (int)$db->value('SELECT `userid` FROM `v4_insider_asks` WHERE `id` = ? AND `who` = ? AND `shown` = 0 FOR UPDATE', [$id, $userid], 0);
        if ($to === 0) {
            return 'They know already.';
        }
        $db->exec('UPDATE `v4_insider_asks` SET `shown` = 1 WHERE `id` = ?', [$id]);
        event_add($to, "It was <a href='viewuser.php?u={$userid}'>" . e($me['username']) . '</a> who answered your request from the inside. They wanted you to know.');
        return ['told' => $to];
    });
}

// ---- those who took the blame

/** Whoever is at the door, or null: ['id', 'name', 'face', 'line', 'say']. */
function insider_door(int $userid): ?array
{
    global $db;
    $r = $db->row("SELECT * FROM `v4_insider_blamed` WHERE `userid` = ? AND `state` = 'door' ORDER BY `at` LIMIT 1", [$userid]);
    $m = $r === null ? null : (insider_folk('men')[(int)$r['man']] ?? null);
    $say = insider_folk('back');
    return $m === null ? null : ['id' => (int)$r['id'], 'name' => $m[0], 'face' => $m[1], 'line' => $m[2], 'say' => str_replace('{who}', $m[0], $say[(int)$r['id'] % count($say)])];
}

function insider_door_price(int $level): int
{
    return days_share(5, $level);
}

/** Face them: 'pay', 'place' (a word with your boss) or 'shut'. */
function insider_face(int $userid, int $id, string $how): array|string
{
    return insider_do($userid, null, function (array &$me, array &$later) use ($userid, $id, $how): array|string {
        global $db;
        $r = $db->row("SELECT * FROM `v4_insider_blamed` WHERE `id` = ? AND `userid` = ? AND `state` = 'door' FOR UPDATE", [$id, $userid]);
        if ($r === null || !in_array($how, ['pay', 'place', 'shut'], true)) {
            return 'There is nobody there now.';
        }
        $name = insider_folk('men')[(int)$r['man']][0];
        if ($how === 'pay' && !heist_money($userid, -insider_door_price($me['level']), 'for ' . $name)) {
            return 'You go through your pockets, and it is not there.';
        }
        if ($how === 'place') {
            if (!$me['employed'] || $me['standing'] < 15) {
                return 'Nobody at work would take your word for anybody just now.';
            }
            $db->exec('UPDATE `v4_career` SET `standing` = `standing` - 15 WHERE `userid` = ? AND `job` = ? AND `standing` >= 15', [$userid, $me['j']]);
            $me['talk'] = 0;
        }
        if ($how === 'shut') {
            $later[] = fn () => heat_add($userid, 12, 'were named by ' . $name . ', who has nothing left to lose');
        }
        $db->exec("UPDATE `v4_insider_blamed` SET `state` = 'done', `how` = ? WHERE `id` = ?", [$how, $id]);
        return ['how' => $how, 'name' => $name];
    });
}

// ---- the clock

/** Something will be due at this moment. */
function insider_due(int $at): void
{
    global $db, $set;
    if ($at < (int)($set['engine_insider_due'] ?? 0)) {
        $set['engine_insider_due'] = (string)$at;
    }
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_insider_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
}

/** Runs as each page draws its skyline: one comparison, except when something is due. On job.php it leaves the way in here. */
function insider_clock(array $ir): string
{
    global $set;
    if ((int)($set['engine_insider_due'] ?? PHP_INT_MAX) <= time()) {
        insider_tick();
    }
    return '';
}

function insider_sign(array $ir): string
{
    return ui_here() === 'job.php' && (int)$ir['job'] > 0 && !isset(city_shut()['insider']) ? "<a href='insider.php'>What do you know about this place that nobody else does?</a>" : '';
}

/** Answer what nobody has answered, and send whoever is due to the door. One request takes the job. */
function insider_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = (string)($set['engine_insider_due'] ?? '');
    if ($due === '' || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_insider_due' AND `conf_value` = ?", [(string)($now + 300), $due]) !== 1) {
        return false;
    }
    foreach ($db->all("SELECT `id`, `userid`, `trade`, `form` FROM `v4_insider_asks` WHERE `state` = 'open' AND `made` <= ? ORDER BY `made` LIMIT 20", [$now - MCC_INSIDER_NPC_AFTER]) as $a) {
        backstage(fn () => $db->transaction(function () use ($db, $a, $now): void {
            $all = [];
            foreach (insider_book()[$a['trade']]['spots'] ?? [] as $s => $spot) {
                foreach ($spot[2] as $i => $p) {
                    if ($p[0] === $a['form']) {
                        $all[] = "{$a['trade']}.{$s}.{$i}";
                    }
                }
            }
            $here = $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$a['userid']]) !== null;
            if ($db->exec("UPDATE `v4_insider_asks` SET `state` = 'done', `got` = ? WHERE `id` = ? AND `state` = 'open'", [$now, $a['id']]) !== 1 || !$here || !$all) {
                return;
            }
            $what = $all[random_int(0, count($all) - 1)];
            insider_give((int)$a['userid'], $what, 1, $now + MCC_INSIDER_BOUGHT_KEEPS * 86400);
            event_add((int)$a['userid'], 'Somebody on the inside has answered you: a computer-run somebody, as nobody else had. They have left ' . e(lcfirst(insider_piece($what)['name'])) . " in your locker. <a href='insider.php'>Look at it</a>");
        }));
    }
    foreach ($db->all("SELECT `id`, `userid`, `man` FROM `v4_insider_blamed` WHERE `state` = 'gone' AND `at` <= ? ORDER BY `at` LIMIT 20", [$now]) as $b) {
        backstage(fn () => $db->transaction(function () use ($db, $b): void {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$b['userid']]);
            if ($db->exec("UPDATE `v4_insider_blamed` SET `state` = 'door' WHERE `id` = ? AND `state` = 'gone'", [$b['id']]) === 1) {
                event_add((int)$b['userid'], e(insider_folk('men')[(int)$b['man']][0] ?? 'Somebody') . " is out, and is at your door. <a href='insider.php'>Go down</a>");
            }
        }));
    }
    $next = (int)$db->value("SELECT LEAST(COALESCE((SELECT MIN(`made`) + ? FROM `v4_insider_asks` WHERE `state` = 'open'), ?), COALESCE((SELECT MIN(`at`) FROM `v4_insider_blamed` WHERE `state` = 'gone'), ?))",
        [MCC_INSIDER_NPC_AFTER, $now + 86400, $now + 86400]);
    $next = max($now + 60, $next);
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_insider_due'", [(string)$next]);
    $set['engine_insider_due'] = (string)$next;
    return true;
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'insider_clock');
$GLOBALS['mcc_scene_notes'][] = 'insider_sign';
