<?php
declare(strict_types=1);

/**
 * Bodyguards (bodyguards.php). People with a trade, a temper and something wrong with them, who for a weekly wage stand
 * beside you in the street or sit up in your hall. Money goes out here and never comes back.
 *
 *   The hall     five people a day, worked out from the day and whose hall it is (MindersPeople.php). Two questions each.
 *   Posts        one with you by day and one by night, three at the house. Nobody is awake all day, so half cover is what
 *                one wage buys. Some will not share a post with others.
 *   In a fight   only when somebody comes for you: a guard never joins a fight you start. They can put an attacker off before it
 *                begins, take some of a few blows, and now and then get you out of the door. Then they are winded for an hour,
 *                so the second attacker finds you alone. Everything a guard is worth is in minder_worth(), under caps that no
 *                wage goes past; tests/v4/minders_odds.php plays thousands of fights and fails if they are worth more.
 *   Loyalty      goes up with money on time, talk and a bonus; down with late money and wounds nobody looked at. Badly
 *                kept, they step aside more, can be bought by an enemy, and in the end walk out.
 *
 * What a guard did is written on the blow itself in the fight's log ('man' => what they took), so the page, the staff's log
 * and the film all have it from one place. The fight's kit carries who they are: $f['kit']['d']['man'].
 *
 * For other parts of the game: minders_with(), minders_at_house(), minders_house_hit(), minder_figure().
 */
const MCC_MINDER_GRADES = 5;
const MCC_MINDER_LEVEL = 5;                 // before this nobody here takes you seriously
/** A week's wage by grade, before the person's own few percent. About 4% of a week's ordinary income for the first, a fifth for the last. */
const MCC_MINDER_WAGES = [1 => 6000, 18000, 55000, 140000, 320000];
const MCC_MINDER_WEEK = 7 * 86400;
const MCC_MINDER_STAFF = 5;                 // the most anybody can keep
const MCC_MINDER_HOUSE = 3;                 // of them at the house
const MCC_MINDER_HALL = 5;
const MCC_MINDER_ASK = 2;                   // questions for each person in the hall
/** Chance in 100 of getting in the way of a blow that lands; the most blows in one fight; and of getting you out when you would go down. */
const MCC_MINDER_BLOCK = [1 => 10, 14, 18, 21, 24];
const MCC_MINDER_BLOWS = [1 => 1, 1, 2, 2, 3];
const MCC_MINDER_AWAY = [1 => 2, 3, 4, 6, 8];
const MCC_MINDER_STARE = [1 => 1, 2, 3, 4, 5];
/** Whatever the trade and the temper add, never more than this: block, away, stare. */
const MCC_MINDER_CAPS = ['block' => 27, 'away' => 9, 'stare' => 7];
const MCC_MINDER_TAKES = .45;               // of a blow they get in the way of
const MCC_MINDER_WINDED = 3600;
const MCC_MINDER_HURT = 12;                 // chance in 100 for each blow taken
const MCC_MINDER_GRACE = 86400;             // a day late is a day late; after that they stop turning up
const MCC_MINDER_QUIT = 7 * 86400;          // and after this they are gone
const MCC_MINDER_TALK = 20 * 3600;
const MCC_MINDER_BRIBE = 2;                 // weeks' wages

// ---------------------------------------------------------------- hours

/** The shift it is now: [a number that goes up by one every twelve hours, 'day' or 'night', seconds into it]. Days are from eight to eight. */
function minder_shift(int $now): array
{
    $s = $now + (int)date('Z', $now) - 8 * 3600;
    $n = intdiv($s, 43200);
    return [$n, $n % 2 === 0 ? 'day' : 'night', $s % 43200];
}

/** A number from 0 to 99 that is always the same for the same words: a matter settled by who and when, and not by asking again. */
function minder_lot(string $of): int
{
    return hexdec(substr(md5($of), 0, 7)) % 100;
}

/** What somebody is doing: 'hurt', 'training', 'unpaid', 'idle' (no post), 'asleep', 'late', 'drunk', 'winded' or 'on'. */
function minder_state(array $m, int $now): string
{
    [$n, $which, $in] = minder_shift($now);
    return match (true) {
        (int)$m['hurt_until'] > $now => 'hurt',
        (int)$m['train_until'] > $now => 'training',
        (int)$m['paid_until'] + MCC_MINDER_GRACE <= $now => 'unpaid',
        $m['post'] === '' => 'idle',
        $m['shift'] !== $which => 'asleep',
        $m['flaw'] === 'late' && $in < 7200 => 'late',
        $m['flaw'] === 'drink' && minder_lot("{$m['id']}|{$n}") < 25 => 'drunk',
        (int)$m['busy_until'] > $now => 'winded',
        default => 'on',
    };
}

/** The days they have been with you, counting the first. */
function minder_days(array $m, int $now): int
{
    return 1 + max(0, intdiv($now - (int)$m['hired'], 86400));
}

/** Whether what is wrong with them is known by now: they said so, or you have had time to see it. */
function minder_known(array $m, int $now): bool
{
    return (int)$m['flaw_seen'] === 1 || minder_days($m, $now) > 5;
}

/** How long a week's money lasts them. */
function minder_week(array $m): int
{
    return $m['flaw'] === 'cards' ? 5 * 86400 : MCC_MINDER_WEEK;
}

/** What they are worth in a fight, in chances out of a hundred: ['block', 'most' blows, 'away', 'stare', 'hurt']. */
function minder_worth(array $m): array
{
    $g = max(1, min(MCC_MINDER_GRADES, (int)$m['grade']));
    $heart = .6 + .4 * min(100, (int)$m['loyal']) / 100;                                   // somebody who does not care is a step slower
    $block = (MCC_MINDER_BLOCK[$g] + ($m['trade'] === 'boxer' ? 3 : 0) + ($m['temper'] === 'hot' ? 2 : 0) - ($m['flaw'] === 'vain' ? 5 : 0)) * $heart;
    $away = (MCC_MINDER_AWAY[$g] + ($m['trade'] === 'driver' ? 3 : 0)) * $heart;
    $hurt = MCC_MINDER_HURT * ($m['trade'] === 'soldier' ? .6 : 1) * ($m['flaw'] === 'scrap' ? 1.8 : 1) * ($m['temper'] === 'hot' ? 1.2 : 1);
    return ['block' => round(min(MCC_MINDER_CAPS['block'], $block), 1), 'most' => MCC_MINDER_BLOWS[$g], 'away' => round(min(MCC_MINDER_CAPS['away'], $away), 1),
        'stare' => min(MCC_MINDER_CAPS['stare'], MCC_MINDER_STARE[$g] + ($m['trade'] === 'door' ? 3 : 0)), 'hurt' => round($hurt, 1)];
}

/** What loyalty looks like from outside: [words, tone]. */
function minder_heart(int $loyal): array
{
    return match (true) {
        $loyal < 20 => ['One foot out of the door', 'bad'],
        $loyal < 40 => ['Here for the money', 'bad'],
        $loyal < 60 => ['Does the job', 'even'],
        $loyal < 80 => ['Likes you, and says so rarely', 'good'],
        default => ['Would do it for nothing. Do not test that', 'good'],
    };
}

// ---------------------------------------------------------------- who works for whom

/** Everybody who works for somebody, oldest first. */
function minder_staff(int $userid, bool $lock = false): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_guard_men` WHERE `userid` = ? AND `gone` = 0 ORDER BY `id`' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
}

/** Whoever is beside this player at the moment, fit to do something about it, or null. */
function minder_beside(int $userid, int $now, bool $lock = false): ?array
{
    global $db;
    foreach ($db->all("SELECT * FROM `v4_guard_men` WHERE `userid` = ? AND `gone` = 0 AND `post` = 'street' ORDER BY `id`" . ($lock ? ' FOR UPDATE' : ''), [$userid]) as $m) {
        if (minder_state($m, $now) === 'on') {
            return $m;
        }
    }
    return null;
}

/** For a profile: whoever has the street post, the one on shift first. ['id', 'name', 'grade', 'days', 'trade', 'seed', 'on'], or null. */
function minders_with(int $userid): ?array
{
    global $db;
    $now = time();
    $best = null;
    foreach ($db->all("SELECT * FROM `v4_guard_men` WHERE `userid` = ? AND `gone` = 0 AND `post` = 'street' ORDER BY `id`", [$userid]) as $m) {
        $on = minder_state($m, $now) === 'on';
        if ($best === null || ($on && !$best['on'])) {
            $best = ['id' => (int)$m['id'], 'name' => (string)$m['name'], 'grade' => (int)$m['grade'], 'days' => minder_days($m, $now), 'trade' => (string)$m['trade'], 'seed' => (int)$m['seed'], 'on' => $on];
        }
    }
    return $best;
}

/** For the house: who is posted there and able to stand up. [['id', 'name', 'grade' 1-5, 'loyal' 0-100, 'awake' bool], ...] */
function minders_at_house(int $userid): array
{
    global $db;
    $now = time();
    $out = [];
    foreach ($db->all("SELECT * FROM `v4_guard_men` WHERE `userid` = ? AND `gone` = 0 AND `post` = 'house' ORDER BY `id`", [$userid]) as $m) {
        $state = minder_state($m, $now);
        if (!in_array($state, ['hurt', 'training', 'unpaid'], true)) {
            $out[] = ['id' => (int)$m['id'], 'name' => (string)$m['name'], 'grade' => (int)$m['grade'], 'loyal' => (int)$m['loyal'], 'awake' => in_array($state, ['on', 'winded'], true)];
        }
    }
    return $out;
}

/** For the house: these guards met whoever broke in, and $held says whether they kept them out. Some are hurt; all remember it. */
function minders_house_hit(int $userid, array $ids, bool $held): void
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return;
    }
    $db->transaction(function () use ($db, $userid, $ids, $held): void {
        $now = time();
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $staff = minder_staff($userid, true);
        foreach ($staff as $m) {
            if (!in_array((int)$m['id'], $ids, true) || (int)$m['hurt_until'] > $now) {
                continue;
            }
            $hurt = random_int(1, 1000) <= 10 * ($held ? 25 : 60) * minder_worth($m)['hurt'] / MCC_MINDER_HURT;
            $until = $hurt ? minder_heals($m, $staff, $now, random_int(6, 14)) : 0;
            $db->exec('UPDATE `v4_guard_men` SET `loyal` = LEAST(100, GREATEST(0, CAST(`loyal` AS SIGNED) + ?)), `saves` = `saves` + ?, `hurt_until` = GREATEST(`hurt_until`, ?), `doctor` = IF(? = 1, 0, `doctor`) WHERE `id` = ?',
                [($held ? 2 : -2) - ($hurt ? 3 : 0), (int)$held, $until, (int)$hurt, $m['id']]);
            if ($hurt) {
                event_add($userid, '<b>' . e($m['name']) . "</b> was hurt at your house and is off their feet for a while. <a href='bodyguards.php?m={$m['id']}'>See to them</a>");
            }
        }
    });
}

/** When somebody hurt for $hours will be back, with a nurse on the staff or without. */
function minder_heals(array $m, array $staff, int $now, int $hours): int
{
    $care = array_filter($staff, fn (array $x): bool => $x['trade'] === 'nurse' && (int)$x['id'] !== (int)$m['id']) !== [];
    return $now + (int)round($hours * 3600 * ($m['flaw'] === 'glass' ? 2 : 1) * ($care ? .6 : 1));
}

// ---------------------------------------------------------------- in a fight

/**
 * Somebody is about to start on this player: who steps up? Inside fight_start()'s transaction, both players locked. Returns what
 * goes in the kit, null if there is nobody, or a sentence if the attacker thinks better of it.
 */
function minder_claim(int $target, int $attacker, int $now, bool $stare = true): array|string|null
{
    global $db;
    $m = minder_beside($target, $now, true);
    if ($m === null || ((int)$m['bought_by'] === $attacker && (int)$m['bought_until'] > $now)) {
        return null;
    }
    $w = minder_worth($m);
    // settled for two hours by who it is and when, so that asking again does not ask again
    if ($stare && minder_lot("{$m['id']}|{$attacker}|" . intdiv($now, 7200)) < $w['stare']) {
        return e($m['name']) . ' looks at you, and goes on looking. You remember something you had to do. Another time, perhaps: they will not stand like that all night.';
    }
    $db->exec('UPDATE `v4_guard_men` SET `busy_until` = ? WHERE `id` = ?', [$now + 1200, $m['id']]);        // one at a time; set right when the fight is over
    return minder_kit($m);
}

/** A guard as a fight keeps them. */
function minder_kit(array $m): array
{
    return ['id' => (int)$m['id'], 'name' => (string)$m['name'], 'grade' => (int)$m['grade'], 'trade' => (string)$m['trade'], 'seed' => (int)$m['seed']] + minder_worth($m);
}

/** What the guard has done so far in this fight: [blows taken, whether they are hurt, whether they got the player away]. */
function minder_did(array $f): array
{
    $n = 0;
    $hurt = $away = false;
    foreach ($f['log'] as $b) {
        $n += isset($b['man']) ? 1 : 0;
        $hurt = $hurt || isset($b['man_hurt']);
        $away = $away || isset($b['man_away']);
    }
    return [$n, $hurt, $away];
}

/**
 * A blow has landed on somebody with a guard: whether the guard gets in the way of it, and, if it would have put the player
 * down, whether they are out of the door first. Changes the blow's damage and says so on it. $hp is the player's before it.
 */
function minder_step_in(array $f, array $blow, int $hp): array
{
    $man = $f['kit']['d']['man'] ?? null;
    if ($man === null || $blow['side'] !== 'a' || $blow['damage'] < 1) {
        return $blow;
    }
    [$n, $hurt] = minder_did($f);
    if ($hurt) {
        return $blow;
    }
    if ($n < $man['most'] && $blow['damage'] > 1 && random_int(1, 1000) <= $man['block'] * 10) {
        $blow['man'] = max(1, (int)round($blow['damage'] * MCC_MINDER_TAKES));
        $blow['damage'] -= $blow['man'];
        if (random_int(1, 1000) <= $man['hurt'] * 10) {
            $blow['man_hurt'] = 1;
        }
    }
    if ($hp - $blow['damage'] <= 1 && random_int(1, 1000) <= $man['away'] * 10) {
        $blow['man_away'] = 1;
        $blow['damage'] = $hp - min($hp, max(5, (int)round($f['d_max'] * .05)));
    }
    return $blow;
}

/** The fight is over, whoever won it: what it did to the guard. $f is the fight as it ended. Called once for each fight, with its row claimed. */
function minder_after(array $f): void
{
    global $db;
    $man = $f['kit']['d']['man'] ?? null;
    if ($man === null) {
        return;
    }
    $now = time();
    [$n, $hurt, $away] = minder_did($f);
    $m = $db->row('SELECT * FROM `v4_guard_men` WHERE `id` = ? AND `gone` = 0', [$man['id']]);
    if ($m === null) {
        return;
    }
    $until = $hurt ? minder_heals($m, minder_staff($f['defender']), $now, random_int(3, 10)) : 0;
    $db->exec('UPDATE `v4_guard_men` SET `busy_until` = ?, `blows` = `blows` + ?, `saves` = `saves` + ?, `hurt_until` = GREATEST(`hurt_until`, ?), `doctor` = IF(? = 1, 0, `doctor`),
        `loyal` = LEAST(100, GREATEST(0, CAST(`loyal` AS SIGNED) + ?)) WHERE `id` = ?', [$n || $away ? $now + MCC_MINDER_WINDED : $now, $n, (int)$away, $until, (int)$hurt, $hurt ? -3 : ($n || $away ? 1 : 0), $man['id']]);
    if ($n || $away) {
        $from = "<a href='viewuser.php?u={$f['attacker']}'>" . e(fight_name($f['attacker'])) . '</a>';
        event_add($f['defender'], '<b>' . e($man['name']) . '</b> ' . ($away ? "got you away from {$from}" : ($n === 1 ? "took a blow meant for you from {$from}" : "took {$n} blows meant for you from {$from}"))
            . ($hurt ? ", and is hurt. <a href='bodyguards.php?m={$man['id']}'>See to them</a>" : '.'));
    }
}

/** What the guard did about a blow, in words, as HTML: added to the line about the blow itself. $them: the player's name, or 'you'. */
function minder_line(array $b, array $kits, string $them): string
{
    $man = $kits['d']['man'] ?? null;
    if ($man === null) {
        return '';
    }
    $name = '<b>' . e($man['name']) . '</b>';
    return (isset($b['man']) ? " {$name} gets in the way and takes another " . number_format($b['man']) . (isset($b['man_hurt']) ? ', is hurt, and stays down.' : '.') : '')
        . (isset($b['man_away']) ? " Then {$name} has {$them} by the collar, a car door slams, and they are gone." : '');
}

// ---------------------------------------------------------------- the days going by

/**
 * Bring somebody's staff up to today: wages taken from the pocket of those who asked for that, loyalty by the day, and the ones who
 * have had enough. Once a day from the city's clock, and whenever the page is opened. Returns [[name, why], ...] of those who left.
 */
function minder_settle(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $today = intdiv($now, 86400);
    $due = fn (array $m): bool => (int)$m['settled'] < $today || ((int)$m['auto'] === 1 && (int)$m['paid_until'] <= $now) || (int)$m['paid_until'] + MCC_MINDER_QUIT <= $now || ((int)$m['bought_by'] > 0 && (int)$m['bought_until'] <= $now);
    if (array_filter(minder_staff($userid), $due) === []) {
        return [];
    }
    return $db->transaction(function () use ($db, $userid, $now, $today, $due): array {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $left = [];
        foreach (array_filter(minder_staff($userid, true), $due) as $m) {
            if ((int)$m['auto'] === 1 && (int)$m['paid_until'] <= $now && wallet_take($userid, 'money', (int)$m['wage'])) {
                $m['paid_until'] = max((int)$m['paid_until'], $now - MCC_MINDER_GRACE) + minder_week($m);
            }
            $loyal = (int)$m['loyal'];
            $why = (int)$m['paid_until'] + MCC_MINDER_QUIT <= $now ? 'money' : '';
            for ($day = max((int)$m['settled'], $today - 14) + 1; $day <= $today; $day++) {
                $loyal += (int)$m['paid_until'] > $day * 86400 ? ($loyal < 65 ? 1 : 0) : -(['calm' => 3, 'proud' => 9, 'dry' => 4][$m['temper']] ?? 6);
                $loyal = max(0, $loyal);
                if ($why === '' && $loyal < 15 && minder_lot("go|{$m['id']}|{$day}") < 30) {
                    $why = 'enough';
                }
            }
            if ((int)$m['bought_by'] > 0 && (int)$m['bought_until'] <= $now) {
                event_add($userid, '<b>' . e($m['name']) . "</b> was not where they should have been yesterday, and has new shoes. Somebody has been paying them to look the other way. <a href='bodyguards.php?m={$m['id']}'>Talk to them</a>");
                $m['bought_by'] = 0;
            }
            if ($why !== '') {
                $left[] = [(string)$m['name'], $why];
                event_add($userid, '<b>' . e($m['name']) . '</b> has left you. ' . ($why === 'money' ? 'A week without wages was a week too many.' : 'They did not say why. You could make a list.'));
            }
            $db->exec('UPDATE `v4_guard_men` SET `paid_until` = ?, `loyal` = ?, `settled` = ?, `bought_by` = ?, `gone` = ?, `why` = ? WHERE `id` = ?', [$m['paid_until'], min(100, $loyal), $today, $m['bought_by'], $why === '' ? 0 : $now, $why, $m['id']]);
        }
        return $left;
    });
}

/** Everybody's, once a day (crons/classes/CronOneDay.php): players who stay away still pay, or lose them. */
function minders_daily(): void
{
    global $db;
    foreach ($db->all('SELECT DISTINCT `userid` FROM `v4_guard_men` WHERE `gone` = 0') as $r) {
        backstage(fn (): array => minder_settle((int)$r['userid']));
    }
    $db->exec('DELETE FROM `v4_guard_words` WHERE `day` < ?', [intdiv(time(), 86400) - 3]);
}

/* ---- what the player waits for: wages falling due, wounds and lessons ---- */
$GLOBALS['mcc_swift_clocks'][] = function (int $userid, int $now): array {       // swift_clock(), which is loaded after this
    $out = [];
    foreach (minder_staff($userid) as $m) {
        $url = "bodyguards.php?m={$m['id']}";
        $out[] = ['key' => "minder{$m['id']}", 'kind' => 'done', 'at' => max((int)$m['hurt_until'], (int)$m['train_until']), 'text' => e($m['name']) . ' is back at work.', 'url' => $url];
        if ((int)$m['auto'] === 0) {
            $out[] = ['key' => "minderpay{$m['id']}", 'kind' => 'done', 'at' => (int)$m['paid_until'], 'text' => e($m['name']) . ' is owed their wages.', 'url' => $url];
        }
    }
    return $out;
};
