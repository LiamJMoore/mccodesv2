<?php
declare(strict_types=1);

/**
 * A career on the staff: applying, a trial, promotion, stepping down, and what the game gives back: a wage for work done, a
 * keepsake for each year, and the member of the month.
 *
 * None of it helps in a fight or a ranking. The wage is small on purpose and counts closed cases, answered tickets and hours
 * on duty; nobody earns by punishing, because closing a report pays the same whichever way it goes.
 */
const MCC_STAFF_TRIAL = [7 => '1 week', 14 => '2 weeks', 30 => '1 month'];
const MCC_STAFF_QUESTIONS = 8;
const MCC_STAFF_VOTE_LEVEL = 5;            // players below this level cannot vote for the member of the month

/* ---- roles changing hands ---- */

/** Remember when somebody joined the staff, and that they are not a former one any more. Call it after giving a role. */
function staff_joined(int $userid, int $trial = 0): void
{
    global $db;
    $db->exec('INSERT INTO `v4_staff_people` (`userid`, `since`, `trial`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `since` = IF(`since` = 0 OR `former` > 0, VALUES(`since`), `since`), `former` = 0, `was` = \'\', `trial` = VALUES(`trial`)', [$userid, time(), $trial]);
    staff_people(true);
}

/** After a role was taken away: if it was their last, they become former staff. $thanks: they left of their own accord. */
function staff_left(int $userid, string $was, bool $thanks): void
{
    global $db;
    if ((int)$db->value('SELECT COUNT(*) FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0', [$userid]) === 0) {
        $db->exec('INSERT INTO `v4_staff_people` (`userid`, `former`, `was`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `former` = VALUES(`former`), `was` = VALUES(`was`), `duty` = 0, `hidden` = 0, `trial` = 0', [$userid, $thanks ? time() : 0, substr($was, 0, 60)]);
        $db->exec('DELETE FROM `v4_staff_claims` WHERE `by` = ?', [$userid]);
    }
    staff_people(true);
}

/** Step down: every role at once. Null when done, or why not. The last administrator cannot. */
function staff_step_down(int $userid): ?string
{
    global $db;
    $me = staff_member($userid);
    if ($me === null) {
        return 'You are not on the staff.';
    }
    $why = staff_roles_change(function () use ($db, $userid, $me): ?string {
        if ($db->exec('DELETE FROM `users_roles` WHERE `userid` = ?', [$userid]) === 0) {
            return 'You are not on the staff.';
        }
        staff_log("Stepped down as {$me['name']}");
        staff_left($userid, $me['name'], true);
        event_add($userid, 'You have stepped down from the staff. Thank you for everything you did for this city.');
        return null;
    });
    return $why === 'That would leave the game with no administrator.' ? 'You are the only administrator. Make somebody else one first.' : $why;
}

/**
 * Change roles or who holds them. $work returns why not, or null when it is done. Changes are made one at a time, and
 * one that would leave the game with no administrator is undone.
 */
function staff_roles_change(callable $work): ?string
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $work): ?string {
            $db->all('SELECT `id` FROM `staff_roles` FOR UPDATE');
            $why = $work();
            if ($why !== null) {
                throw new DomainException($why);
            }
            if ((int)$db->value('SELECT COUNT(*) FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` INNER JOIN `users` AS `u` ON `u`.`userid` = `ur`.`userid` WHERE `r`.`administrator` = 1') === 0) {
                throw new DomainException('That would leave the game with no administrator.');
            }
            return null;
        });
    } catch (DomainException $e) {
        staff_people(true);
        return $e->getMessage();
    }
}

/** How old an account has to be before a rank with a daily limit may give it a role that gives things away. */
const MCC_STAFF_GIVER_DAYS = 30;

/** Give somebody a role, with a trial if $days is not 0, and take their other ones away if $instead. Null when done, or why not. Rights are checked here. */
function staff_give_role(array $target, int $role, int $days = 0, bool $instead = false): ?string
{
    global $db, $userid;
    $id = (int)$target['userid'];
    $ranks = staff_ranks();
    $rank = $ranks[$role] ?? null;
    if ($rank === null) {
        return 'There is no such role.';
    }
    if ($id === (int)$userid && !check_access('administrator')) {
        return 'You cannot change your own roles.';
    }
    if (!staff_role_reach(array_fill_keys($rank['may'], 1), $rank['seniority'], $rank)) {
        return 'You can only grant roles that stand below yours and hold nothing you do not hold yourself.';
    }
    if (!staff_may_touch($id)) {
        return 'That player stands level with you or higher.';
    }
    // a daily limit counts for one person, so a rank that has one does not hand another day's worth to an account made for it
    if (staff_limited() !== '' && staff_role_gives(array_fill_keys($rank['may'], 1), $rank) && (int)$db->value('SELECT `signedup` FROM `users` WHERE `userid` = ?', [$id], 0) > time() - MCC_STAFF_GIVER_DAYS * 86400) {
        return 'That account is younger than ' . MCC_STAFF_GIVER_DAYS . ' days, and this role can give things away. Choose another role, or ask an administrator.';
    }
    $why = staff_roles_change(function () use ($db, $id, $target, $role, $rank, $ranks, $days, $instead, $userid): ?string {
        $has = array_map(intval(...), array_column($db->all('SELECT `staff_role` FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0', [$id]), 'staff_role'));
        if (in_array($role, $has, true)) {
            return "{$target['username']} already has the {$rank['name']} role.";
        }
        $before = $has ? max(array_map(fn (int $r): int => $ranks[$r]['seniority'] ?? 0, $has)) : 0;
        if ($instead) {
            $db->run('DELETE FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0', [$id]);
        }
        $db->insert('users_roles', ['userid' => $id, 'staff_role' => $role]);
        $until = isset(MCC_STAFF_TRIAL[$days]) ? time() + $days * 86400 : 0;
        staff_joined($id, $until);
        staff_log("Granted staff role {$rank['name']} to {$target['username']} [{$id}]" . ($until ? ', on trial for ' . MCC_STAFF_TRIAL[$days] : ''));
        event_add($id, ($before === 0 ? 'You have joined the staff as ' : ($rank['seniority'] > $before ? 'You have been promoted to ' : 'Your place on the staff has changed to ')) . '<b>' . e($rank['name']) . '</b>'
            . ($until ? ', on trial for ' . MCC_STAFF_TRIAL[$days] : '') . ". <a href='staff.php'>Your desk</a>");
        return null;
    });
    return $why;
}

/* ---- applying ---- */

/** The questions, as a list. */
function staff_questions(): array
{
    return array_slice(array_values(array_filter(array_map('trim', explode("\n", (string)staff_opt('staff_apply_ask'))), fn (string $q): bool => $q !== '')), 0, MCC_STAFF_QUESTIONS);
}

/** What is asked of an applicant and whether this player meets it: [[words, met], ...]. */
function staff_apply_needs(array $u): array
{
    global $db;
    $clean = staff_opt('staff_apply_clean');
    $out = [];
    if (($n = staff_opt('staff_apply_level')) > 1) {
        $out[] = ["Level {$n} or higher", (int)$u['level'] >= $n];
    }
    if (($n = staff_opt('staff_apply_days')) > 0) {
        $out[] = ['Here for ' . staff_count($n, 'day') . ' or more', (int)$u['signedup'] <= time() - $n * 86400];
    }
    if ($clean > 0) {
        $out[] = ['No punishment in the last ' . staff_count($clean, 'day'), (int)$u['mailban'] === 0 && (int)$u['forumban'] === 0 && (int)$u['fedjail'] === 0
            && (int)$db->value("SELECT COUNT(*) FROM `v4_staff_acts` WHERE `target` = ? AND `undone` = 0 AND `at` > ? AND `kind` IN ('warn', 'mute', 'mail', 'forum', 'fed')", [(int)$u['userid'], time() - $clean * 86400]) === 0];
    }
    return $out;
}

/** Send an application. Null when it is in, or why not. */
function staff_apply(array $u, array $answers): ?string
{
    global $db;
    $id = (int)$u['userid'];
    $asks = staff_questions();
    if (!staff_opt('staff_apply_open')) {
        return 'Applications are closed.';
    }
    if (staff_member($id) !== null) {
        return 'You are on the staff already.';
    }
    foreach (staff_apply_needs($u) as [$words, $met]) {
        if (!$met) {
            return "You need: {$words}.";
        }
    }
    $said = [];
    foreach ($asks as $n => $q) {
        $a = text_clean(is_string($answers[$n] ?? null) ? substr($answers[$n], 0, 8000) : '', true);
        if ($a === '' || text_length($a) > 1500) {
            return $a === '' ? 'Answer every question.' : 'Keep each answer under 1,500 characters.';
        }
        $said[] = [utf8_there($q), utf8_there($a)];
    }
    $why = null;
    $db->attempt(function () use ($db, $id, $said, &$why): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        $last = $db->row('SELECT `state`, `decided` FROM `v4_staff_apps` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1', [$id]);
        $wait = staff_opt('staff_apply_wait') * 86400;
        if ($last !== null && $last['state'] === 'waiting') {
            $why = 'You have applied already. You will hear either way.';
        } elseif ($last !== null && $last['state'] === 'no' && (int)$last['decided'] > time() - $wait) {
            $why = 'You can apply again on ' . date('j F', (int)$last['decided'] + $wait) . '.';
        }
        if ($why !== null) {
            return false;
        }
        $db->insert('v4_staff_apps', ['userid' => $id, 'at' => time(), 'answers' => json_encode($said)]);
        return true;
    });
    return $why;
}

/** An application's answers as [[question, answer], ...]. */
function staff_app_answers(array $app): array
{
    $all = json_decode((string)$app['answers'], true);
    return is_array($all) ? array_map(fn (array $x): array => [utf8_back((string)$x[0]), utf8_back((string)$x[1])], $all) : [];
}

function staff_apps_open(int $limit = 40): array
{
    global $db;
    return $db->all("SELECT `a`.`id`, `a`.`userid`, `a`.`at`, `u`.`username`, `u`.`level`, `u`.`signedup`, (SELECT COUNT(*) FROM `v4_staff_acts` AS `x` WHERE `x`.`target` = `a`.`userid` AND `x`.`undone` = 0 AND `x`.`kind` IN ('warn', 'mute', 'mail', 'forum', 'fed')) AS `before`,
        (SELECT COUNT(*) FROM `v4_staff_app_votes` AS `v` WHERE `v`.`app` = `a`.`id` AND `v`.`vote` = 1) AS `yes`, (SELECT COUNT(*) FROM `v4_staff_app_votes` AS `v` WHERE `v`.`app` = `a`.`id` AND `v`.`vote` = 0) AS `no`
        FROM `v4_staff_apps` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`state` = 'waiting' ORDER BY `a`.`at` LIMIT {$limit}");
}

/** Take an applicant on, on trial ($role > 0), or turn them down. $reply is what they are told. Null when done, or why not. */
function staff_app_answer(int $id, int $role, int $days, string $reply): ?string
{
    global $db, $userid;
    $reply = text_cut(text_clean($reply), 400);
    $why = 'Somebody has answered that already.';
    $db->attempt(function () use ($db, $id, $role, $days, $reply, $userid, &$why): bool {
        $a = $db->row("SELECT `a`.*, `u`.`username` FROM `v4_staff_apps` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`id` = ? AND `a`.`state` = 'waiting' FOR UPDATE", [$id]);
        if ($a === null) {
            return false;
        }
        if ($role > 0 && ($why = staff_give_role($a, $role, $days)) !== null) {
            return false;
        }
        $db->exec('UPDATE `v4_staff_apps` SET `state` = ?, `by` = ?, `decided` = ?, `reply` = ? WHERE `id` = ?', [$role > 0 ? 'yes' : 'no', $userid, time(), $reply, $id]);
        event_add((int)$a['userid'], $role > 0 ? 'Your application was accepted. Welcome to the staff.' . ($reply !== '' ? ' ' . text_show($reply) : '')
            : 'Thank you for applying to join the staff. Not this time. ' . ($reply !== '' ? text_show($reply) : 'It was read with care, and there are only so many places.') . " <a href='apply.php'>Your application</a>");
        staff_log(($role > 0 ? 'Accepted' : 'Turned down') . " the application of {$a['username']} [{$a['userid']}]");
        staff_worked('case', "apply:{$id}");
        $why = null;
        return true;
    });
    return $why;
}

/* ---- wage, votes, years ---- */

/** What a week's work is worth under the owner's rates. $w: cases, tickets, seconds. */
function staff_wage_for(array $w): int
{
    return min(staff_opt('staff_wage_cap'), $w['cases'] * staff_opt('staff_wage_case') + $w['tickets'] * staff_opt('staff_wage_ticket') + intdiv($w['seconds'], 3600) * staff_opt('staff_wage_hour'));
}

/** The Monday a moment belongs to. */
function staff_week(?int $now = null): string
{
    return date('Y-m-d', strtotime('monday this week', $now ?? time()));
}

/**
 * Pay last week's wages and settle last month's vote, when they are due. engine/boot.php calls it when the week or month in
 * the settings has gone by. One request does it, and one row a person a week means nobody is paid twice.
 */
function staff_settle(?int $now = null): void
{
    global $db, $set;
    $now ??= time();
    $week = staff_week($now);
    $month = date('Y-m', $now);
    $had = (string)($set['engine_staff_week'] ?? '');
    if ($had !== $week) {
        $owed = $had !== '' && staff_opt('staff_wage');
        if (owed_close('engine_staff_week', $had, $week, 'staff', $owed ? $week : null) && $owed) {
            owed_pay('staff', $week);
        }
        $set['engine_staff_week'] = $week;
    }
    if (($set['engine_staff_month'] ?? '') !== $month && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_staff_month' AND `conf_value` <> ?", [$month, $month]) === 1) {
        $was = date('Y-m', strtotime("{$month}-01 -1 day"));
        $set['engine_staff_month'] = $month;
        $best = $db->row('SELECT `v`.`userid`, COUNT(*) AS `n` FROM `v4_staff_votes` AS `v` INNER JOIN `users_roles` AS `ur` ON `ur`.`userid` = `v`.`userid` AND `ur`.`staff_role` > 0 WHERE `v`.`month` = ? GROUP BY `v`.`userid` ORDER BY COUNT(DISTINCT `v`.`voter`) DESC, `v`.`userid` LIMIT 1', [$was]);
        if ($best !== null && staff_opt('staff_month') && $db->exec('INSERT IGNORE INTO `v4_staff_awards` (`month`, `userid`, `votes`) VALUES (?, ?, ?)', [$was, (int)$best['userid'], (int)$best['n']]) === 1) {
            event_add((int)$best['userid'], 'The players chose you as staff member of the month for ' . date('F', strtotime("{$was}-01")) . ". <a href='stafflist.php'>Take a bow</a>.");
        }
    }
}

/** Pay the wages of the week before the Monday $week to whoever has no receipt for it. True when nobody is left out (engine/mods/Owed.php). */
function staff_pay(string $week): bool
{
    global $db;
    $from = strtotime("{$week} -7 days");
    $all = true;
    foreach (staff_tally($from, strtotime($week)) as $id => $w) {
        $pay = staff_member($id) === null ? 0 : staff_wage_for($w);
        if ($pay <= 0) {
            continue;
        }
        $all = backstage(fn () => $db->transaction(function () use ($db, $id, $w, $pay, $from): bool {
            if ($db->exec('INSERT IGNORE INTO `v4_staff_wages` (`week`, `userid`, `amount`, `work`) VALUES (?, ?, ?, ?)', [date('Y-m-d', $from), $id, $pay,
                staff_count($w['cases'], 'case') . ', ' . staff_count($w['tickets'], 'ticket') . ', ' . staff_count(intdiv($w['seconds'], 3600), 'hour')]) !== 1) {
                return true;                     // there is a receipt: they have been paid
            }
            event_add($id, 'Your staff wage for last week: <b>' . money_formatter($pay) . '</b>. Thank you.');
            return wallet_give($id, 'money', $pay) ?: throw new RuntimeException("The staff wage of {$id} could not be paid");
        }), false) && $all;
    }
    if ($all) {
        $db->exec('DELETE FROM `v4_staff_claims` WHERE `at` < ?', [$from]);
    }
    return $all;
}

/** The month's member: the award for last month, or null. */
function staff_of_month(): ?array
{
    global $db;
    return once('staff_of_month', fn () => staff_opt('staff_month') ? $db->row('SELECT * FROM `v4_staff_awards` WHERE `month` = ?', [date('Y-m', strtotime(date('Y-m-01') . ' -1 day'))]) : null);
}

/** What somebody has been given to keep: [[emblem, title, words], ...]. */
function staff_keepsakes(array $p): array
{
    global $db;
    $out = [];
    $years = $p['since'] > 0 && staff_opt('staff_keeps') ? intdiv(time() - $p['since'], 31557600) : 0;
    foreach ([1 => ['key', 'A key to the back door', 'One year'], 2 => ['lantern', 'A brass lantern', 'Two years'], 3 => ['eye', 'A glass eye, origin unknown', 'Three years'], 5 => ['scales', 'The old courthouse scales', 'Five years'], 10 => ['crown', 'The keys to the city', 'Ten years']] as $n => $k) {
        if ($years >= $n) {
            $out[] = [$k[0], $k[1], $k[2] . ' of service'];
        }
    }
    if (staff_opt('staff_month')) {
        foreach ($db->all('SELECT `month` FROM `v4_staff_awards` WHERE `userid` = ? ORDER BY `month` DESC LIMIT 6', [$p['id']]) as $r) {
            $out[] = ['star', 'Member of the month', date('F Y', strtotime("{$r['month']}-01"))];
        }
    }
    return $out;
}
