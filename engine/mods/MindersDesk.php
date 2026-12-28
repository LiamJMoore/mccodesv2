<?php
declare(strict_types=1);

/**
 * What a player can do about their guards: ask, hire, post, pay, talk, mend, teach, let go; and what an enemy can try. Each returns an
 * array when it was done, or a sentence saying why not. Each locks the player's own row first, then their staff, so of two requests at
 * once the second sees what the first did. The rules are in Minders.php.
 */

/** Today's hall: ['day', 'level', 'asked' => [place => [question, ...]]]. The level is kept, so that the faces stay when you go up one. */
function minder_hall(int $userid, int $level, ?int $now = null, bool $lock = false): array
{
    global $db;
    $day = intdiv($now ?? time(), 86400);
    $r = $db->row('SELECT `day`, `level`, `asked` FROM `v4_guard_halls` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($r === null || (int)$r['day'] !== $day) {
        $db->exec("INSERT INTO `v4_guard_halls` (`userid`, `day`, `level`, `asked`) VALUES (?, ?, ?, '') ON DUPLICATE KEY UPDATE `level` = IF(`day` = ?, `level`, ?), `asked` = IF(`day` = ?, `asked`, ''), `day` = ?",
            [$userid, $day, $level, $day, $level, $day, $day]);
        $r = $db->row('SELECT `day`, `level`, `asked` FROM `v4_guard_halls` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    }
    $asked = [];
    foreach (array_filter(explode(',', $r['asked'])) as $a) {
        [$place, $what] = explode(':', $a);
        $asked[(int)$place][] = $what;
    }
    return ['day' => (int)$r['day'], 'level' => (int)$r['level'], 'asked' => $asked];
}

/** Everybody in it, by place, with 'taken' on the ones already hired. */
function minder_queue(int $userid, array $hall): array
{
    global $db;
    $taken = array_map('intval', array_column($db->all('SELECT `born` FROM `v4_guard_men` WHERE `userid` = ? AND `born` BETWEEN ? AND ?', [$userid, $hall['day'] * 10, $hall['day'] * 10 + 9]), 'born'));
    $out = [];
    for ($i = 0; $i < MCC_MINDER_HALL; $i++) {
        $p = minder_person($userid, $hall['day'], $i, $hall['level']);
        $out[$i] = $p + ['taken' => in_array($p['born'], $taken, true), 'asked' => $hall['asked'][$i] ?? []];
    }
    return $out;
}

/** Do something with the player's row locked, and one of their people if $id is given. $do gets that person's row. */
function minder_with_lock(int $userid, ?int $id, callable $do): array|string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id, $do): array|string {
        $u = $db->row('SELECT `userid`, `level`, `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $staff = minder_staff($userid, true);
        if ($id === null) {
            return $do($u, $staff);
        }
        foreach ($staff as $m) {
            if ((int)$m['id'] === $id) {
                return $do($m, $staff);
            }
        }
        return 'They do not work for you.';
    });
}

function minder_ask(int $userid, int $level, int $place, string $what): array|string
{
    global $db;
    if (!isset(MCC_MINDER_ASKS[$what]) || $place < 0 || $place >= MCC_MINDER_HALL) {
        return 'They did not follow the question.';
    }
    return $db->transaction(function () use ($db, $userid, $level, $place, $what): array|string {
        $hall = minder_hall($userid, $level, null, true);
        $had = $hall['asked'][$place] ?? [];
        if (count($had) >= MCC_MINDER_ASK && !in_array($what, $had, true)) {
            return 'They have somewhere else to be. Two questions is what you get.';
        }
        if (!in_array($what, $had, true)) {
            $db->exec("UPDATE `v4_guard_halls` SET `asked` = CONCAT(`asked`, IF(`asked` = '', '', ','), ?) WHERE `userid` = ?", ["{$place}:{$what}", $userid]);
        }
        return ['person' => minder_person($userid, $hall['day'], $place, $hall['level'])];
    });
}

/** Take somebody on. $day is the hall the player was looking at. The first week is paid now. */
function minder_hire(int $userid, int $place, int $day): array|string
{
    return minder_with_lock($userid, null, function (array $u, array $staff) use ($userid, $place, $day): array|string {
        global $db;
        if ((int)$u['level'] < MCC_MINDER_LEVEL) {
            return 'They look at you kindly. Come back at level ' . MCC_MINDER_LEVEL . '.';
        }
        $hall = minder_hall($userid, (int)$u['level'], null, true);
        if ($place < 0 || $place >= MCC_MINDER_HALL || $hall['day'] !== $day) {
            return 'That one has gone home. There are new faces in the hall.';
        }
        if (count($staff) >= MCC_MINDER_STAFF) {
            return 'You keep ' . MCC_MINDER_STAFF . ' already. Any more and it is an army.';
        }
        $p = minder_person($userid, $day, $place, $hall['level']);
        if ($db->value('SELECT 1 FROM `v4_guard_men` WHERE `userid` = ? AND `born` = ?', [$userid, $p['born']]) !== null) {
            return e($p['name']) . ' has already had your offer.';
        }
        if (!wallet_take($userid, 'money', $p['wage'])) {
            return e($p['name']) . ' wants the first week now, which is ' . money_formatter($p['wage']) . '.';
        }
        $now = time();
        // what they told you, you know
        $told = array_filter($hall['asked'][$place] ?? [], fn (string $a): bool => in_array($p['flaw'], MCC_MINDER_ASKS[$a][1], true)) !== [];
        $id = $db->insert('v4_guard_men', $p + ['hired' => $now, 'paid_until' => $now + minder_week($p), 'settled' => intdiv($now, 86400), 'flaw_seen' => (int)$told]);
        return ['id' => $id, 'name' => $p['name'], 'money' => -$p['wage']];
    });
}

/** Why these two cannot have the same post, or null. */
function minder_clash(array $a, array $b): ?string
{
    foreach ([[$a, $b], [$b, $a]] as [$x, $y]) {
        if ($x['flaw'] === 'alone') {
            return e($x['name']) . ' works alone. Not with ' . e($y['name']) . ', not with anybody.';
        }
        if ($x['against'] === $y['trade']) {
            return e($x['name']) . ' will not stand beside ' . e($y['name']) . '. &ldquo;' . e(MCC_MINDER_AGAINST[$y['trade']]) . '&rdquo;';
        }
    }
    return null;
}

/** Give somebody a post: 'street', 'house' or '', and the hours. */
function minder_post(int $userid, int $id, string $post, string $shift): array|string
{
    if (!in_array($post, ['', 'street', 'house'], true) || !in_array($shift, ['day', 'night'], true)) {
        return 'There is no such post.';
    }
    return minder_with_lock($userid, $id, function (array $m, array $staff) use ($post, $shift): array|string {
        global $db;
        $others = array_filter($staff, fn (array $x): bool => (int)$x['id'] !== (int)$m['id'] && $x['post'] === $post && $post !== '');
        if ($post === 'street' && ($at = array_filter($others, fn (array $x): bool => $x['shift'] === $shift))) {
            return e(reset($at)['name']) . ' already walks with you by ' . $shift . '. Two of them would look like a parade.';
        }
        if ($post === 'house' && count($others) >= MCC_MINDER_HOUSE) {
            return 'The house has ' . MCC_MINDER_HOUSE . ' already, and one kettle.';
        }
        foreach ($others as $x) {
            if (($no = minder_clash($m, $x)) !== null) {
                return $no;
            }
        }
        $db->exec('UPDATE `v4_guard_men` SET `post` = ?, `shift` = ? WHERE `id` = ?', [$post, $shift, $m['id']]);
        return ['name' => $m['name']];
    });
}

/** A week's money, from the day the last ran out: what was owed is in it. Never more than a week ahead. */
function minder_pay(int $userid, int $id): array|string
{
    return minder_with_lock($userid, $id, function (array $m) use ($userid): array|string {
        global $db;
        if ((int)$m['paid_until'] > time() + 2 * 86400) {
            return e($m['name']) . ' is paid until ' . date('D j M', (int)$m['paid_until']) . '. They would only wonder what you wanted.';
        }
        if (!wallet_take($userid, 'money', (int)$m['wage'])) {
            return 'You do not have ' . money_formatter((int)$m['wage']) . ' on you.';
        }
        $until = (int)$m['paid_until'] + minder_week($m);
        $db->exec('UPDATE `v4_guard_men` SET `paid_until` = ?, `loyal` = LEAST(100, `loyal` + ?) WHERE `id` = ?', [$until, (int)$m['paid_until'] > time() ? 2 : 0, $m['id']]);
        return ['name' => $m['name'], 'money' => -(int)$m['wage'], 'until' => $until];
    });
}

/** Have the wage taken from the pocket by itself, or stop that. */
function minder_auto(int $userid, int $id, bool $on): array|string
{
    return minder_with_lock($userid, $id, function (array $m) use ($on): array {
        global $db;
        $db->exec('UPDATE `v4_guard_men` SET `auto` = ? WHERE `id` = ?', [(int)$on, $m['id']]);
        return ['name' => $m['name']];
    });
}

/** Something in an envelope: a quarter of the wage, once a week. */
function minder_bonus(int $userid, int $id): array|string
{
    return minder_with_lock($userid, $id, function (array $m) use ($userid): array|string {
        global $db;
        $cost = intdiv((int)$m['wage'], 4);
        if ((int)$m['bonus'] > time() - MCC_MINDER_WEEK) {
            return 'They have had one this week. Twice is not a bonus, it is a rise.';
        }
        if ((int)$m['paid_until'] <= time()) {
            return 'They would rather have the wages.';
        }
        if (!wallet_take($userid, 'money', $cost)) {
            return 'You do not have ' . money_formatter($cost) . ' on you.';
        }
        $db->exec('UPDATE `v4_guard_men` SET `bonus` = ?, `loyal` = LEAST(100, `loyal` + ?) WHERE `id` = ?', [time(), $m['temper'] === 'proud' ? 12 : ($m['temper'] === 'dry' ? 6 : 8), $m['id']]);
        return ['name' => $m['name'], 'money' => -$cost];
    });
}

/** A conversation, once in twenty hours, about 'past', 'work' or 'nothing'. Returns what was said. */
function minder_talk(int $userid, int $id, string $about): array|string
{
    if (!in_array($about, ['past', 'work', 'nothing'], true)) {
        return 'You both look at the wall.';
    }
    return minder_with_lock($userid, $id, function (array $m) use ($about): array|string {
        global $db;
        $now = time();
        if ((int)$m['talked'] > $now - MCC_MINDER_TALK) {
            return 'You talked not long ago. They are working.';
        }
        $know = (int)$m['know'];
        $gain = ['warm' => 6, 'dry' => 2][$m['temper']] ?? 4;
        $seen = (int)$m['flaw_seen'];
        if ($about === 'past') {
            $said = e(MCC_MINDER_PAST[$m['trade']][$know] ?? MCC_MINDER_QUIET[(intdiv($now, 86400) + (int)$m['id']) % count(MCC_MINDER_QUIET)]);
            $know = min(4, $know + 1);
        } elseif ($about === 'work') {
            $seen = 1;
            $said = $m['flaw'] === 'alone' ? 'They walk you round the block once, showing you doorways. They do it all without once saying &ldquo;we&rdquo;.'
                : 'They walk you round the block once, showing you doorways. On the way back you notice something. <b>' . e(MCC_MINDER_FLAWS[$m['flaw']][0]) . '.</b> ' . e(MCC_MINDER_FLAWS[$m['flaw']][1]);
        } elseif ($m['flaw'] === 'drink') {
            $seen = 1;
            $gain = -2;
            $said = 'One drink. Then they have yours. By the time you leave they are explaining the war to a coat stand.';
        } else {
            $gain += 3;
            $said = 'One drink, somewhere with no view. Neither of you mentions work. It is the best hour of the day.';
        }
        $db->exec('UPDATE `v4_guard_men` SET `talked` = ?, `know` = ?, `flaw_seen` = ?, `loyal` = LEAST(100, GREATEST(0, CAST(`loyal` AS SIGNED) + ?)) WHERE `id` = ?', [$now, $know, $seen, $gain, $m['id']]);
        return ['name' => $m['name'], 'said' => $said];
    });
}

/** What a doctor asks. */
function minder_doctor_fee(array $m): int
{
    return (int)round((int)$m['wage'] * .15, -2);
}

/** A proper doctor: what is left of it takes a third of the time, and it is remembered. Once for each wound. */
function minder_doctor(int $userid, int $id): array|string
{
    return minder_with_lock($userid, $id, function (array $m) use ($userid): array|string {
        global $db;
        $now = time();
        if ((int)$m['hurt_until'] <= $now || (int)$m['doctor'] === 1) {
            return (int)$m['doctor'] === 1 && (int)$m['hurt_until'] > $now ? 'The doctor has been. Now it is a matter of lying still.' : 'There is nothing wrong with them that a doctor could find.';
        }
        if (!wallet_take($userid, 'money', minder_doctor_fee($m))) {
            return 'The doctor wants ' . money_formatter(minder_doctor_fee($m)) . ', and wants it first.';
        }
        $until = $now + intdiv((int)$m['hurt_until'] - $now, 3);
        $db->exec('UPDATE `v4_guard_men` SET `hurt_until` = ?, `doctor` = 1, `loyal` = LEAST(100, `loyal` + 8) WHERE `id` = ?', [$until, $m['id']]);
        return ['name' => $m['name'], 'money' => -minder_doctor_fee($m), 'until' => $until];
    });
}

/** What the next grade costs to teach, how many days they are away for it, and the wage after: [money, days, wage]. */
function minder_lesson(array $m): array
{
    $g = (int)$m['grade'];
    $wage = (int)round((int)$m['wage'] * (MCC_MINDER_WAGES[$g + 1] ?? MCC_MINDER_WAGES[$g]) / MCC_MINDER_WAGES[$g], -2);
    return [$wage * 2, $g, $wage];
}

function minder_train(int $userid, int $id): array|string
{
    return minder_with_lock($userid, $id, function (array $m) use ($userid): array|string {
        global $db;
        $now = time();
        if ((int)$m['grade'] >= (int)$m['top']) {
            return e($m['name']) . ' is as good as they are going to get. They know it, too.';
        }
        if ((int)$m['train_until'] > $now || (int)$m['hurt_until'] > $now || (int)$m['paid_until'] <= $now) {
            return (int)$m['paid_until'] <= $now ? 'Pay them first.' : 'They are in no position to learn anything today.';
        }
        [$cost, $days, $wage] = minder_lesson($m);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'That is ' . money_formatter($cost) . ', and you do not have it on you.';
        }
        $db->exec('UPDATE `v4_guard_men` SET `grade` = `grade` + 1, `wage` = ?, `train_until` = ?, `loyal` = LEAST(100, `loyal` + 4) WHERE `id` = ?', [$wage, $now + $days * 86400, $m['id']]);
        return ['name' => $m['name'], 'money' => -$cost, 'until' => $now + $days * 86400];
    });
}

function minder_let_go(int $userid, int $id): array|string
{
    return minder_with_lock($userid, $id, function (array $m): array {
        global $db;
        $db->exec("UPDATE `v4_guard_men` SET `gone` = ?, `why` = 'fired', `bought_by` = 0 WHERE `id` = ?", [time(), $m['id']]);
        return ['name' => $m['name']];
    });
}

// ---------------------------------------------------------------- somebody else's

/** The chance in 100 that they take it. */
function minder_price_odds(array $m): float
{
    $bar = 40 + ($m['flaw'] === 'greed' ? 20 : 0);
    return min(50, max(0, ($bar - (int)$m['loyal']) * 1.5)) * ($m['trade'] === 'copper' ? .5 : 1);
}

/** Offer another player's street guard two weeks' wages to be somewhere else for a day. One try each a day. A fifth of it is gone if they say no. */
function minder_bribe(int $userid, int $target): array|string
{
    global $db;
    if ($userid === $target) {
        return 'You already pay them.';
    }
    if (rock_safe($target)) {
        return rock_no($userid);
    }
    return $db->transaction(function () use ($db, $userid, $target): array|string {
        $two = [];
        foreach ($db->all('SELECT `userid`, `username`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$userid, $target]) as $u) {
            $two[(int)$u['userid']] = $u;
        }
        $now = time();
        $m = isset($two[$target]) ? minder_beside($target, $now, true) : null;
        if ($m === null) {
            return 'There is nobody beside them to talk to.';
        }
        if ((int)$two[$userid]['level'] < MCC_MINDER_LEVEL || (int)$two[$userid]['jail'] > 0 || (int)$two[$userid]['hospital'] > 0 || (int)$two[$userid]['location'] !== (int)$two[$target]['location']) {
            return 'You would have to be able to walk up to them.';
        }
        if ((int)$m['bought_until'] > $now && (int)$m['bought_by'] > 0) {
            return (int)$m['bought_by'] === $userid ? 'They have had your money. They nod, slightly.' : 'They say they have made other arrangements today.';
        }
        $day = intdiv($now, 86400);
        if ($db->value('SELECT 1 FROM `v4_guard_words` WHERE `guard` = ? AND `userid` = ? AND `day` = ?', [$m['id'], $userid, $day]) !== null) {
            return 'You have had your answer for today.';
        }
        $price = MCC_MINDER_BRIBE * (int)$m['wage'];
        if ((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0) < $price) {
            return 'It would take ' . money_formatter($price) . ', in your hand, where they can see it.';
        }
        $took = random_int(1, 1000) <= minder_price_odds($m) * 10;
        $cost = $took ? $price : intdiv($price, 5);
        wallet_take($userid, 'money', $cost);
        $db->insert('v4_guard_words', ['guard' => $m['id'], 'userid' => $userid, 'day' => $day, 'took' => (int)$took]);
        if ($took) {
            $db->exec('UPDATE `v4_guard_men` SET `bought_by` = ?, `bought_until` = ?, `loyal` = GREATEST(0, CAST(`loyal` AS SIGNED) - 5) WHERE `id` = ?', [$userid, $now + 86400, $m['id']]);
        } else {
            $db->exec('UPDATE `v4_guard_men` SET `loyal` = LEAST(100, `loyal` + 1) WHERE `id` = ?', [$m['id']]);
            event_add($target, '<b>' . e($m['name']) . "</b> was offered money by <a href='viewuser.php?u={$userid}'>" . e($two[$userid]['username']) . '</a> to be somewhere else. They said no, and thought you should know.');
        }
        return ['took' => $took, 'name' => $m['name'], 'money' => -$cost];
    });
}
