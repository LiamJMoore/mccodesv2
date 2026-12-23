<?php
declare(strict_types=1);

/**
 * LMCodes: a part in somebody else's long con (ConSting.php). A friend or somebody from the same gang is asked, says yes, and
 * goes and does their bit: a few minutes alone with the mark, one thing to get right, and one thing to notice for whoever
 * asked them. Played well they are better than anybody who can be hired, and what they notice nobody hired would.
 *
 * What they get comes out of the mark's pocket and not out of the other player's wallet: MCC_CON_SHARE percent of what was
 * taken, never more than MCC_CON_SHARE_CAP percent of their own ordinary day, twice in seven days at most. Two accounts that
 * share a device or an address cannot be in one company (accounts_shared), nor can anybody on either one's black list.
 */
const MCC_CON_SHARE = ['done' => 12, 'in' => 5];     // percent of the take, for playing it, and for only having said yes
const MCC_CON_SHARE_CAP = 6;                         // percent of an ordinary day of their own
const MCC_CON_PAID = [2, 7];                         // shares in so many days
const MCC_CON_ACT = ['right' => 92, 'wrong' => 62, 'in' => 58];         // how good they are in it

/** Who could be asked: friends either way round and people of the same gang, who have been seen this week. [userid => name] */
function con_company(int $userid): array
{
    global $db;
    return array_column($db->all("SELECT `u`.`userid`, `u`.`username` FROM `users` AS `u` INNER JOIN (
            SELECT `fl_ADDED` AS `id` FROM `friendslist` WHERE `fl_ADDER` = ? UNION SELECT `fl_ADDER` FROM `friendslist` WHERE `fl_ADDED` = ?
            UNION SELECT `b`.`userid` FROM `users` AS `a` INNER JOIN `users` AS `b` ON `b`.`gang` = `a`.`gang` WHERE `a`.`userid` = ? AND `a`.`gang` > 0
        ) AS `k` ON `k`.`id` = `u`.`userid`
        WHERE `u`.`userid` <> ? AND `u`.`level` >= ? AND `u`.`laston` > ? AND `u`.`fedjail` = 0
            AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = `u`.`userid` AND `bl_ADDED` = ?) OR (`bl_ADDER` = ? AND `bl_ADDED` = `u`.`userid`))
        ORDER BY `u`.`laston` DESC LIMIT 40", [$userid, $userid, $userid, $userid, MCC_CON_LEVEL, time() - 7 * 86400, $userid, $userid]), 'username', 'userid');
}

/** Ask somebody to take a part. */
function con_ask(int $userid, int $id, int $seq, string $role, int $who): ?string
{
    if (!isset(con_company($userid)[$who])) {
        return 'It has to be a friend, or somebody from your gang, who has been about this week.';
    }
    if (accounts_shared([$userid, $who]) !== []) {
        return 'You two are a little too close. People would say that it was one person in two hats.';
    }
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($role, $who): ?string {
        global $db;
        $why = con_free_part($c, $role);
        if ($why !== null) {
            return $why;
        }
        if ($db->value('SELECT 1 FROM `v4_con_parts` WHERE `con` = ? AND `userid` = ? AND `role` <> ?', [$c['id'], $who, $role]) !== null) {
            return 'You have asked them already.';
        }
        if ((int)($c['data']['asks'] ?? 0) >= 6) {
            return 'You have asked half the city. Somebody will talk.';
        }
        $c['data']['asks'] = (int)($c['data']['asks'] ?? 0) + 1;
        $db->exec("REPLACE INTO `v4_con_parts` (`con`, `role`, `boss`, `userid`, `npc`, `state`, `at`) VALUES (?, ?, ?, ?, '', 'asked', ?)", [$c['id'], $role, $c['userid'], $who, time()]);
        event_add($who, "<a href='viewuser.php?u={$c['userid']}'>" . e((string)$u['username']) . "</a> has a part for you in something. <a href='con.php?part={$c['id']}'>Hear about it</a>");
        return null;
    });
}

/**
 * Whatever this player has been asked to be in, and is not over: rows with the con's play and mark, and who asked. Somebody who has not
 * been to see the mark for MCC_CON_STAY days has lost them, whether or not they ever look at the page again (con_tidy), and an afternoon
 * is over the day after it.
 */
function con_asked(int $userid): array
{
    global $db;
    return $db->all("SELECT `p`.*, `c`.`play`, `c`.`mark`, `c`.`hat`, `c`.`persona`, `c`.`state` AS `con_state`, `c`.`data`, `u`.`username` AS `boss_name` FROM `v4_con_parts` AS `p` INNER JOIN `v4_con` AS `c` ON `c`.`id` = `p`.`con` AND ((`c`.`state` = 'on' AND `c`.`last_day` > ?) OR (`c`.`state` = 'sting' AND `c`.`last_day` >= ?))
        INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`boss` WHERE `p`.`userid` = ? AND `p`.`state` IN ('asked', 'in', 'done') ORDER BY `p`.`at` DESC LIMIT 10", [date('Y-m-d', time() - MCC_CON_STAY * 86400), date('Y-m-d', time() - 86400), $userid]);
}

/** How many shares somebody has had lately. */
function con_paid_lately(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_con_parts` WHERE `userid` = ? AND `paid` > 0 AND `paid_at` > ?', [$userid, time() - MCC_CON_PAID[1] * 86400], 0);
}

/** The scene that goes with a part: the same one however often the page is looked at. ['tells' => [...], 'ways' => [[line, kind], ...]] */
function con_part_scene(array $p): array
{
    $d = courier_unpack((string)$p['data']);
    $m = con_mark($p['mark'], (int)$p['hat'] === 1);
    $r = souls_dice("part|{$p['con']}|{$p['role']}");
    $v = $d['facts']['v'];
    $tells = $lines = [];
    foreach (con_book('tells')['v']['subs'] as $s) {
        if ($s['mark'] === '~' && in_array($v, explode(' ', $s['key']), true) || $s['key'] === $v) {
            $tells[] = con_text($s['text'][$r(0, count($s['text']) - 1)], $m);
        }
        if ($s['mark'] === '=') {
            $lines[$s['key']] = con_text($s['f'][1], $m);
        }
    }
    $keys = array_values(array_diff(array_keys($lines), [$v]));
    $a = $r(0, count($keys) - 1);
    $list = [$v, $keys[$a], $keys[($a + 1 + $r(0, count($keys) - 2)) % count($keys)]];
    $turn = $r(0, 2);
    $list = [...array_slice($list, $turn), ...array_slice($list, 0, $turn)];
    return ['tells' => $tells, 'ways' => array_map(fn (string $k): array => [$lines[$k], $k], $list)];
}

/** Answer whoever asked: yes, no, or go and do it. $way and $look are for doing it: what to say, and which of the other things to keep an eye on. */
function con_part(int $userid, int $con, string $do, int $way = -1, string $look = ''): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $con, $do, $way, $look, &$why): bool {
        $why = null;
        $u = $db->row('SELECT `username`, `level`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $p = null;
        foreach (con_asked($userid) as $a) {
            $p = (int)$a['con'] === $con ? $a : $p;
        }
        $have = $p === null ? null : $db->row('SELECT * FROM `v4_con_parts` WHERE `con` = ? AND `role` = ? AND `userid` = ? FOR UPDATE', [$con, $p['role'], $userid]);
        if ($have === null || $p['con_state'] !== 'on') {
            $why = 'That is over, or they have found somebody else.';
            return false;
        }
        $boss = (int)$p['boss'];
        $tell = function (string $text) use ($boss, $userid, $u, $con): void {
            event_add($boss, "<a href='viewuser.php?u={$userid}'>" . e((string)$u['username']) . "</a> {$text} <a href='con.php?m={$con}'>See</a>");
        };
        if ($do === 'no' && in_array($have['state'], ['asked', 'in'], true)) {
            $db->exec("UPDATE `v4_con_parts` SET `state` = 'no' WHERE `con` = ? AND `role` = ?", [$con, $p['role']]);
            $tell('would rather not be in it.');
            return true;
        }
        if ($do === 'yes' && $have['state'] === 'asked') {
            foreach (con_asked($userid) as $a) {
                if ($a['state'] !== 'asked' && (int)$a['at'] > time() - MCC_CON_STAY * 86400) {          // nobody is held to one for ever
                    $why = 'You are in something else already. One face at a time.';
                    return false;
                }
            }
            $db->exec("UPDATE `v4_con_parts` SET `state` = 'in', `quality` = ? WHERE `con` = ? AND `role` = ?", [MCC_CON_ACT['in'], $con, $p['role']]);
            $tell('is in.');
            return true;
        }
        if ($do === 'play' && $have['state'] === 'in') {
            if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
                $why = 'You are in no state to be anybody else.';
                return false;
            }
            $s = con_part_scene($p);
            $w = $s['ways'][$way] ?? null;
            if ($w === null || !in_array($look, ['g', 'f', 't', 'h'], true)) {
                $why = 'You have to say something, and look at something.';
                return false;
            }
            $facts = courier_unpack((string)$p['data'])['facts'];
            $ok = $w[1] === $facts['v'];
            $said = '';
            foreach (con_book('tells')[$look]['subs'] as $t) {
                if ($t['mark'] === '=' && $t['key'] === $facts[$look]) {
                    $said = con_text($t['text'][random_int(0, count($t['text']) - 1)], con_mark($p['mark'], (int)$p['hat'] === 1));
                }
            }
            $db->exec("UPDATE `v4_con_parts` SET `state` = 'done', `quality` = ?, `look` = ?, `said` = ? WHERE `con` = ? AND `role` = ?", [MCC_CON_ACT[$ok ? 'right' : 'wrong'], $look, substr($said, 0, 500), $con, $p['role']]);
            $db->exec("INSERT INTO `v4_con_me` (`userid`, `parts`, `cast`) VALUES (?, 1, '') ON DUPLICATE KEY UPDATE `parts` = `parts` + 1", [$userid]);
            $tell('has been to see them, and noticed something.');
            return true;
        }
        $why = 'You have done that.';
        return false;
    });
    return $why;
}

/** What each player in the company is owed: [userid => sum]. */
function con_shares(array $c, int $take): array
{
    $out = [];
    foreach (con_parts($c['id']) as $p) {
        $who = (int)$p['userid'];
        if ($who > 0 && isset(MCC_CON_SHARE[$p['state']]) && con_paid_lately($who) < MCC_CON_PAID[0]) {
            $out[$who] = min(intdiv($take * MCC_CON_SHARE[$p['state']], 100), con_sum(MCC_CON_SHARE_CAP, (int)$p['level']));
        }
    }
    ksort($out);
    return array_filter($out);
}

/** Pay them, and tell them how it came out. Players in order of their number, after the one whose con it is. */
function con_pay_parts(array $c, array $shares, array $m, string $end): void
{
    global $db;
    $parts = array_filter(con_parts($c['id']), fn (array $p): bool => (int)$p['userid'] > 0 && in_array($p['state'], ['asked', 'in', 'done'], true));
    usort($parts, fn (array $a, array $b): int => (int)$a['userid'] <=> (int)$b['userid']);
    foreach ($parts as $p) {
        $who = (int)$p['userid'];
        $sum = $p['state'] === 'asked' ? 0 : ($shares[$who] ?? 0);
        if ($sum > 0) {
            wallet_give($who, 'money', $sum);
            con_note($who, 'a part in something');
        }
        $db->exec("UPDATE `v4_con_parts` SET `state` = 'over', `paid` = ?, `paid_at` = ? WHERE `con` = ? AND `role` = ?", [$sum, time(), $c['id'], $p['role']]);
        if ($p['state'] !== 'asked') {
            event_add($who, 'It is over with ' . e($m['short']) . '. ' . e(MCC_CON_ENDS[$end]) . '. ' . ($sum > 0 ? 'Your end of it is ' . money_formatter($sum) . '.' : 'There was nothing in it for anybody this time.'));
        }
    }
}
