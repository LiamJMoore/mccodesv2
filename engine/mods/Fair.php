<?php
declare(strict_types=1);

/**
 * LMCodes: fights that stay fair. Who may not be started on just now, for how long, and what beating the same person again is worth.
 * fight_refusal() (Fight.php) asks fair_refusal(); fight_win() (engine/Combat.php) asks fair_share() and calls fair_beaten().
 *
 * NEW IN TOWN. For MCC_FAIR_NEW_DAYS days, and only below MCC_FAIR_NEW_LEVEL, no player can start on somebody or put a price on them. It is over for
 * good the moment they start on another player or put a price on one. It covers a person and not a wallet: with more than MCC_FAIR_NEW_PURSE in
 * their pocket they are fair game, so a second account is no safe. A war between gangs does not lift it.
 *
 * REST. A player who has been beaten has a while on their feet, counted from when they are out of hospital (fair_up()), when nobody can start on them: longer each
 * time while the beatings keep coming (MCC_FAIR_REST). It ends at once when they start on another player, go to take a block from one, or dare the hunters. It is not
 * given for a beating by somebody who shares a device, an address or a household. A third of it is all there is against somebody they are at war with,
 * somebody they have beaten since that person last beat them, or anybody while there is a real price on their head (fair_price()).
 *
 * THE SAME PERSON AGAIN. Each win over one player within MCC_FAIR_DAYS days is worth less than the last: experience, what is lifted from the pocket,
 * and the time they spend in bed (MCC_FAIR_SHARE). After MCC_FAIR_SAME wins they are left alone until the first of those is that old.
 * At war, or with a real price on them, only the last day counts. Somebody who has come for you since is always open to an answer.
 *
 * GOODS TAKEN FROM A HOUSE. The owner who has the name may start on the burglar once, whatever is written above (EstateBreak.php).
 *
 * None of it covers residents or the fighters in the tent, none of it is sold, and nothing in the store changes it.
 */
const MCC_FAIR_NEW_DAYS = 5;
const MCC_FAIR_NEW_LEVEL = 8;
const MCC_FAIR_NEW_PURSE = 100000;
const MCC_FAIR_REST = [30, 60, 120, 240];  // minutes, for the first beating, the second, and so on
const MCC_FAIR_REST_AGAIN = 86400;         // a beating this soon after the last is one more in the same run
const MCC_FAIR_SHORT = 3;                  // one part in this many of a rest is left in a war, under a price, or when there is a score to settle
const MCC_FAIR_SAME = 3;
const MCC_FAIR_DAYS = 3;
const MCC_FAIR_SHARE = [1.0, 0.5, 0.25, 0.1];
const MCC_FAIR_WEAK = [0.5, 5, 0.5];       // under this share of your level, and at least so many below it: worth this much
const MCC_FAIR_STAY = 5;                   // however little a win is worth, nobody is out of bed sooner than this many minutes
const MCC_FAIR_PRICE = 1000;               // a price counts as a real one from this much for each level of whoever it is on

/** What has to be on somebody's head before it shortens anything. */
function fair_price(int $level): int
{
    return max(1, $level) * MCC_FAIR_PRICE;
}

/** "2 days and 4 hours", "1 hour and 20 minutes", "23 minutes". Never less than a minute. */
function fair_left(int $seconds): string
{
    $m = max(1, (int)ceil($seconds / 60));
    $say = fn (int $n, string $what): string => "{$n} {$what}" . ($n === 1 ? '' : 's');
    [$a, $b] = $m >= 1440 ? [$say(intdiv($m, 1440), 'day'), intdiv($m % 1440, 60) > 0 ? $say(intdiv($m % 1440, 60), 'hour') : ''] : ($m >= 60 ? [$say(intdiv($m, 60), 'hour'), $m % 60 > 0 ? $say($m % 60, 'minute') : ''] : [$say($m, 'minute'), '']);
    return $a . ($b !== '' ? " and {$b}" : '');
}

/** Until when somebody is new in town, or 0. $u: signedup, level, money, user_level; $broke from their row of v4_fair. */
function fair_new_until(array $u, int $broke, int $now): int
{
    $until = (int)$u['signedup'] + MCC_FAIR_NEW_DAYS * 86400;
    return (int)$u['user_level'] === 1 && $broke === 0 && (int)$u['level'] < MCC_FAIR_NEW_LEVEL && (int)$u['money'] <= MCC_FAIR_NEW_PURSE && $until > $now ? $until : 0;
}

/** Until when a rest runs, or 0. $f: rest_from, rest_to, dare_to. $short: for somebody it holds back less. */
function fair_rest_until(array $f, bool $short, int $now): int
{
    $until = $short ? (int)$f['rest_from'] + intdiv(max(0, (int)$f['rest_to'] - (int)$f['rest_from']), MCC_FAIR_SHORT) : (int)$f['rest_to'];
    return (int)$f['dare_to'] > $now || $until <= $now ? 0 : $until;
}

/**
 * Whoever is out of bed before their time (pills, a doctor, a favour) has the same rest as anybody, from now: being mended buys no more of it. $f has their
 * rest_from and rest_to. With $keep it is written down, so that it runs from the first time anybody looks.
 */
function fair_up(array $f, int $userid, int $hospital, int $now, bool $keep = true): array
{
    global $db;
    [$from, $to] = [(int)$f['rest_from'], (int)$f['rest_to']];
    if ($hospital > 0 || $from <= $now || $to <= $from) {
        return $f;
    }
    if ($keep) {
        $db->exec('UPDATE `v4_fair` SET `rest_to` = ? + (`rest_to` - `rest_from`), `rest_from` = ? WHERE `userid` = ? AND `rest_from` > ? AND `rest_to` > `rest_from`', [$now, $now, $userid, $now]);
    }
    return ['rest_from' => $now, 'rest_to' => $now + $to - $from] + $f;
}

/** The row of v4_fair, or one that says nothing. */
function fair_row(int $userid): array
{
    global $db;
    return array_map('intval', $db->row('SELECT * FROM `v4_fair` WHERE `userid` = ?', [$userid]) ?? ['userid' => $userid, 'broke' => 0, 'rest_from' => 0, 'rest_to' => 0, 'beats' => 0, 'beaten' => 0, 'dare_to' => 0]);
}

/** SQL: the columns fair_check() reads about somebody, for a query that has their row of `users` as `$u` and their row of `v4_fair`, if any, as `$f`. $id is whoever means to start on them. */
function fair_sql(string $u, string $f, int $id, int $now): string
{
    $since = $now - MCC_FAIR_DAYS * 86400;
    return "COALESCE(`{$f}`.`broke`, 0) AS `broke`, COALESCE(`{$f}`.`rest_from`, 0) AS `rest_from`, COALESCE(`{$f}`.`rest_to`, 0) AS `rest_to`, COALESCE(`{$f}`.`dare_to`, 0) AS `dare_to`,
            (SELECT COALESCE(SUM(`fb`.`amount`), 0) FROM `v3_bounties` AS `fb` WHERE `fb`.`target` = `{$u}`.`userid` AND `fb`.`status` = 'open' AND `fb`.`placer` <> {$id}) AS `price`,
            (SELECT GROUP_CONCAT(`fa`.`time` ORDER BY `fa`.`time` DESC) FROM `attacklogs` AS `fa` WHERE `fa`.`attacker` = {$id} AND `fa`.`attacked` = `{$u}`.`userid` AND `fa`.`result` = 'won' AND `fa`.`time` > {$since}) AS `mine`,
            (SELECT MAX(`fa`.`time`) FROM `attacklogs` AS `fa` WHERE `fa`.`attacker` = `{$u}`.`userid` AND `fa`.`attacked` = {$id} AND `fa`.`result` = 'won' AND `fa`.`time` > {$since}) AS `theirs`";
}

/**
 * How things stand between somebody and the player they mean to start on. Null when nothing here says no, else ['kind' => 'new', 'rest' or 'same',
 * 'until' => when it is over, 'why' => 'war', 'price', 'score' or '': what has already made it shorter]. One query, and one more when it matters
 * whether their gangs are at war. $me: userid, gang, user_level. $f is their row if it has been read already, with the columns of fair_sql().
 */
function fair_check(array $me, int $target, ?int $now = null, ?array $f = null): ?array
{
    global $db;
    $now ??= time();
    $id = (int)$me['userid'];
    $f ??= $db->row('SELECT `u`.`signedup`, `u`.`level`, `u`.`money`, `u`.`user_level`, `u`.`gang`, `u`.`hospital`, ' . fair_sql('u', 'f', $id, $now) . ' FROM `users` AS `u` LEFT JOIN `v4_fair` AS `f` ON `f`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$target]);
    if ($f === null || (int)$f['user_level'] === 0) {
        return null;                             // a resident, or somebody who fights in the tent
    }
    $until = fair_new_until($f, (int)$f['broke'], $now);
    if ($until > 0) {
        return ['kind' => 'new', 'until' => $until, 'why' => ''];
    }
    $f = fair_up($f, $target, (int)$f['hospital'], $now);
    $mine = array_map('intval', array_filter(explode(',', (string)$f['mine'])));
    $rest = fair_rest_until($f, false, $now);
    if ($rest === 0 && count($mine) < MCC_FAIR_SAME) {
        return null;
    }
    $score = (int)$f['theirs'] > ($mine[0] ?? 0);
    $why = $score ? 'score' : ((int)$f['price'] >= fair_price((int)$f['level']) ? 'price' : (fight_at_war((int)$me['gang'], (int)$f['gang']) ? 'war' : ''));
    $rest = $rest > 0 ? fair_rest_until($f, $why !== '', $now) : 0;
    $same = 0;
    if (!$score && (int)$me['user_level'] !== 0) {
        $span = ($why === '' ? MCC_FAIR_DAYS : 1) * 86400;
        $mine = array_values(array_filter($mine, fn (int $t): bool => $t > $now - $span));
        $same = isset($mine[MCC_FAIR_SAME - 1]) ? $mine[MCC_FAIR_SAME - 1] + $span : 0;
    }
    if (max($rest, $same) <= $now || fair_robbed($id, $target, $now)) {
        return null;
    }
    return ['kind' => $rest >= $same ? 'rest' : 'same', 'until' => max($rest, $same), 'why' => $why];
}

/** Whether this burglar has something out of this player's house, the player has the name, and they have not settled it yet. */
function fair_robbed(int $owner, int $burglar, int $now): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_breakins` AS `j` WHERE `j`.`owner` = ? AND `j`.`burglar` = ? AND `j`.`state` = 'hot' AND `j`.`ended` > ? AND `j`.`traces` >= ?
        AND NOT EXISTS (SELECT 1 FROM `attacklogs` AS `a` WHERE `a`.`attacker` = `j`.`owner` AND `a`.`attacked` = `j`.`burglar` AND `a`.`result` = 'won' AND `a`.`time` >= `j`.`ended`) LIMIT 1", [$owner, $burglar, $now - MCC_BREAK_HOT, MCC_BREAK_NAME]) !== null;
}

/** That answer in words. $name is safe HTML. */
function fair_words(array $c, string $name, int $now): string
{
    $left = fair_left($c['until'] - $now);
    $why = ['war' => ' It would be longer if your gangs were not at war.', 'price' => ' It would be longer without that price on their head.', 'score' => ' It would be longer if they had not come for you first.'][$c['why']] ?? '';
    return match ($c['kind']) {
        'new' => "{$name} is new in town. Nobody can start on them for another {$left}, unless they start on somebody first or reach level " . MCC_FAIR_NEW_LEVEL . '.',
        'rest' => "{$name} was beaten not long ago, and is getting back on their feet. Nobody can start on them for another {$left}, unless they start on somebody first.{$why}",
        default => "You have beaten {$name} " . MCC_FAIR_SAME . ' times' . ($c['why'] === '' ? ' in ' . MCC_FAIR_DAYS . ' days' : ' in a day') . ". Leave them alone for another {$left}, unless they beat you.",
    };
}

/** For fight_refusal(): why $me may not start on $them, or null. Both are rows from fight_fighters(). */
function fair_refusal(array $me, array $them): ?string
{
    if ((int)$them['user_level'] === 0) {
        return null;
    }
    $now = time();
    $c = fair_check($me, (int)$them['userid'], $now);
    return $c === null ? null : fair_words($c, e($them['username']), $now);
}

/** Somebody has started on another player: whatever kept others off them is over. With $rest false only what covered them as new in town is. Their row of `users` is locked by the caller. */
function fair_broke(int $userid, bool $rest = true): void
{
    global $db;
    $db->run('INSERT INTO `v4_fair` (`userid`, `broke`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `broke` = IF(`broke` = 0, VALUES(`broke`), `broke`)' . ($rest ? ', `rest_to` = 0' : ''), [$userid, time()]);
}

/** What one more win over somebody is worth, 0 to 1. $me: userid, gang, level, user_level; $them the same. Residents and the tent have rules of their own. */
function fair_share(array $me, array $them): float
{
    global $db;
    if ((int)$them['user_level'] === 0 || (int)$me['user_level'] === 0) {
        return 1.0;
    }
    $now = time();
    $n = $db->row("SELECT COUNT(*) AS `days`, COALESCE(SUM(`time` > ?), 0) AS `day`, (SELECT COALESCE(SUM(`amount`), 0) FROM `v3_bounties` WHERE `target` = ? AND `status` = 'open' AND `placer` <> ?) AS `price`
        FROM `attacklogs` WHERE `attacker` = ? AND `attacked` = ? AND `result` = 'won' AND `time` > ?", [$now - 86400, (int)$them['userid'], (int)$me['userid'], (int)$me['userid'], (int)$them['userid'], $now - MCC_FAIR_DAYS * 86400]);
    $past = (int)$n['days'];
    if ($past > (int)$n['day'] && ((int)$n['price'] >= fair_price((int)$them['level']) || fight_at_war((int)$me['gang'], (int)$them['gang']))) {
        $past = (int)$n['day'];
    }
    return MCC_FAIR_SHARE[min($past, count(MCC_FAIR_SHARE) - 1)] * (fair_weak((int)$me['level'], (int)$them['level']) ? MCC_FAIR_WEAK[2] : 1);
}

/** Whether somebody of this level is far below the other. */
function fair_weak(int $mine, int $theirs): bool
{
    return $theirs < $mine * MCC_FAIR_WEAK[0] && $mine - $theirs >= MCC_FAIR_WEAK[1];
}

/** Minutes in bed after a share has been taken. */
function fair_stay(int $minutes, float $share): int
{
    return $share >= 1 ? $minutes : max(min($minutes, MCC_FAIR_STAY), (int)round($minutes * $share));
}

/** What to tell a winner who is about to get less than the whole of it, or ''. */
function fair_share_words(float $share, string $name, int $mine, int $theirs): string
{
    if ($share >= 1) {
        return '';
    }
    $weak = fair_weak($mine, $theirs);
    $past = $share / ($weak ? MCC_FAIR_WEAK[2] : 1);
    $worth = $share >= .5 ? 'half as much' : ($share >= .25 ? 'a quarter as much' : 'next to nothing');
    return ($weak ? "{$name} is a long way below you" . ($past < 1 ? ', and this is not the first time' : '') : "You have beaten {$name} already") . ". It is worth {$worth}, and they mend sooner.";
}

/**
 * A player has been beaten: see to their rest. Inside the transaction that ends the fight, both players locked. $hospital is the minutes they will be in
 * bed, 0 if they were left where they fell. Returns the minutes of rest after that, 0 for none.
 */
function fair_beaten(array $winner, array $loser, int $hospital): int
{
    global $db;
    $id = (int)$loser['userid'];
    if ((int)$loser['user_level'] === 0 || ((int)($winner['user_level'] ?? 1) !== 0 && !nw_strangers((int)$winner['userid'], $id))) {
        return 0;
    }
    $now = time();
    $f = fair_row($id);
    $beats = $f['beaten'] > $now - MCC_FAIR_REST_AGAIN ? $f['beats'] + 1 : 1;
    $rest = MCC_FAIR_REST[min($beats, count(MCC_FAIR_REST)) - 1];
    $from = $now + $hospital * 60;
    $db->run('INSERT INTO `v4_fair` (`userid`, `rest_from`, `rest_to`, `beats`, `beaten`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `rest_from` = VALUES(`rest_from`), `rest_to` = VALUES(`rest_to`), `beats` = VALUES(`beats`), `beaten` = VALUES(`beaten`), `dare_to` = 0',
        [$id, $from, $from + $rest * 60, min(1000, $beats), $now]);
    return $rest;
}

/** Whether somebody has been beaten since a moment: a fight that began before that is over. */
function fair_beaten_since(int $userid, int $then): bool
{
    global $db;
    return (int)$db->value('SELECT `beaten` FROM `v4_fair` WHERE `userid` = ?', [$userid], 0) > $then;
}

/** What a player who is covered is told about it, as HTML, or ''. One query, and one more while they rest. $ir is their own row. */
function fair_own(array $ir): string
{
    $now = time();
    $f = fair_row((int)$ir['userid']);
    $f = fair_up($f, $f['userid'], (int)$ir['hospital'], $now);
    $end = "<small>It is over at once if you start on another player. A war, a real price on your head, or a score to settle cuts it to a third.</small>";
    $new = fair_new_until($ir, $f['broke'], $now);
    $rest = fair_rest_until($f, false, $now);
    $price = $rest > 0 && bounty_on((int)$ir['userid']) >= fair_price((int)$ir['level']);
    $rest = $price ? fair_rest_until($f, true, $now) : $rest;
    $end = $price ? "<small>With that price on your head it is a third of what it would be. It is over at once if you start on another player.</small>" : $end;
    if ($rest > $now && $rest > $new) {
        $bed = max(0, $f['rest_from'] - $now);
        return "<div class='fair'>" . ui_icon('shield', 26) . '<div><b>' . ($bed > 0 && (int)$ir['hospital'] > 0 ? 'Then you have ' . fair_left($rest - $f['rest_from']) . ' to yourself' : 'Nobody can start on you for ' . fair_left($rest - $now)) . '</b>'
            . ($bed > 0 && (int)$ir['hospital'] > 0 ? '<p>When you are out of here, nobody can start on you until ' . date('H:i', $rest) . '. Long enough to get to the bank.</p>' : '<p>Until ' . date('H:i', $rest) . '. You were beaten, and that buys you a while.</p>') . $end . '</div></div>';
    }
    if ($new > 0) {
        return "<div class='fair'>" . ui_icon('shield', 26) . '<div><b>You are new in town</b><p>Nobody can start on you, or put a price on you, for ' . fair_left($new - $now) . ', or until level ' . MCC_FAIR_NEW_LEVEL . '.</p><small>It is over for good if you start on another player or put a price on one. It does not cover more than ' . money_formatter(MCC_FAIR_NEW_PURSE) . ' in your pocket.</small></div></div>';
    }
    return '';
}

/** On somebody else's profile: why you could not start on them now, or ''. $r is their row of `users` with the columns of fair_sql(), so it is no query, or one when it matters whether there is a war. */
function fair_note(array $ir, array $r): string
{
    if ((int)$r['user_level'] === 0) {
        return '';
    }
    $now = time();
    $c = fair_check($ir, (int)$r['userid'], $now, $r);
    return $c === null ? '' : "<p class='pf-fair'>" . ui_icon('shield', 18) . '<span>' . fair_words($c, e((string)$r['username']), $now) . '</span></p>';
}

/** Before a fight is started: what starting it would cost somebody who is covered, or ''. $me and $them are rows from fight_fighters(). */
function fair_warning(array $me, array $them): string
{
    global $ir;
    if ((int)$them['user_level'] === 0) {
        return '';
    }
    $now = time();
    $f = fair_row((int)$me['userid']);
    $f = fair_up($f, $f['userid'], (int)$me['hospital'], $now);
    $new = fair_new_until($ir, $f['broke'], $now);
    $rest = fair_rest_until($f, false, $now);
    return $new > 0 ? '<p><b>You are new in town, and nobody can start on you for ' . fair_left($new - $now) . '. Start this and that is over for good.</b></p>'
        : ($rest > 0 ? '<p><b>Nobody can start on you for ' . fair_left($rest - $now) . '. Start this and that is over.</b></p>' : '');
}

/** Which of these players cannot be started on, for a list: [userid => words]. One query. $rows: userid => ['price' => what is on their head]. Says nothing of what lies between two people. */
function fair_many(array $rows): array
{
    global $db;
    $out = [];
    $now = time();
    if ($rows) {
        foreach ($db->all('SELECT `u`.`userid`, `u`.`signedup`, `u`.`level`, `u`.`money`, `u`.`user_level`, `u`.`hospital`, COALESCE(`f`.`broke`, 0) AS `broke`, COALESCE(`f`.`rest_from`, 0) AS `rest_from`, COALESCE(`f`.`rest_to`, 0) AS `rest_to`, COALESCE(`f`.`dare_to`, 0) AS `dare_to`
                FROM `users` AS `u` LEFT JOIN `v4_fair` AS `f` ON `f`.`userid` = `u`.`userid` WHERE `u`.`user_level` <> 0 AND `u`.`userid` IN (' . implode(', ', array_map('intval', array_keys($rows))) . ')') as $r) {
            $new = fair_new_until($r, (int)$r['broke'], $now);
            $rest = fair_rest_until(fair_up($r, (int)$r['userid'], (int)$r['hospital'], $now, false), $rows[(int)$r['userid']]['price'] >= fair_price((int)$r['level']), $now);
            $out[(int)$r['userid']] = ['dare' => (int)$r['dare_to'] > $now ? (int)$r['dare_to'] : 0, 'say' => $new > 0 ? 'New in town: ' . fair_left($new - $now) : ($rest > 0 ? 'Resting: ' . fair_left($rest - $now) : '')];
        }
    }
    return $out;
}
