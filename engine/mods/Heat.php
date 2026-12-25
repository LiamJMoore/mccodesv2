<?php
declare(strict_types=1);

/**
 * Heat: how much the law wants a player. Nought to five, shown beside the wallet on every page.
 *
 * Anything that should draw attention calls one function, once, after it has happened:
 *
 *     heat_add($userid, 6, 'picked a pocket');       // the words finish the sentence "You ..."
 *
 * Points run from 0 to 100 and the marks below turn them into a level. As a yardstick, a full bar of brave spent on
 * crimes is worth MCC_HEAT_BAR points, a fight about 8, a heist about 30, a rude word to a constable about 4.
 *
 * Heat is a thing to play with, not a tax. While it is up, crimes and the streets pay more (bonus_provide). The price
 * is that from level two of it, something risky you do yourself can start a chase: see engine/mods/Chase.php. It
 * cools by the hour, and faster by lying low, changing plates, paying Sergeant Quill, or leaving for another city.
 *
 * The shell needs three things about the player on every page: the heat, whether a chase is waiting, and what is
 * unread on the phone. heat_facts() gets them all in one query and keeps the answer until something changes it.
 */
const MCC_HEAT_LEVELS = [1 => 10, 2 => 28, 3 => 46, 4 => 64, 5 => 82];       // points at which each level starts
const MCC_HEAT_NAMES = ['Nobody is looking', 'A name in a notebook', 'They are asking around', 'Your description is out', 'There are cars on your street', 'Every lamp in the city'];
const MCC_HEAT_PAY = [0, 3, 6, 10, 15, 20];          // percent more from crimes and the streets, by level
const MCC_HEAT_BAR = 30;                             // points for a full bar of brave spent on crimes
const MCC_HEAT_FADE = 12;                            // points lost in an hour...
const MCC_HEAT_LOW_TIMES = 4;                        // ...this many times as fast while lying low
const MCC_HEAT_LOW_HOURS = 3;                        // which lasts this long, or until you do anything that adds heat
const MCC_HEAT_PLATES = [18, 4];                     // points off for new plates, and the hours before it works again
const MCC_HEAT_PAYOFF = [35, 8];                     // the same for paying the sergeant
const MCC_HEAT_LEAVE = [40, 2];                      // percent of it left behind by arriving in another city, and the hours between
const MCC_HEAT_JAIL = 10;                            // points off when a crime ends in a cell: they have you, so they stop looking
const MCC_HEAT_FIGHTS = ['mug' => 10, 'hospitalise' => 12, 'leave' => 6];
const MCC_HEAT_HEISTS = ['won' => 32, 'busted' => 24, 'bailed' => 14];

function heat_level(float $points): int
{
    return count(array_filter(MCC_HEAT_LEVELS, fn (int $from): bool => $points >= $from));
}

/** What a row's points have cooled to by $now. */
function heat_at(array $row, int $now): float
{
    $at = (int)$row['at'];
    $city = (int)($row['city'] ?? 0);                // where they were all that time: rain washes heat away, snow keeps it (engine/mods/Weather.php)
    $low = weather_fade($city, $at, min($now, (int)$row['low_until']));
    $rest = weather_fade($city, max($at, min($now, (int)$row['low_until'])), $now);
    return max(0.0, (int)$row['points'] / 100 - ($low * MCC_HEAT_LOW_TIMES + $rest) * MCC_HEAT_FADE / 3600);
}

/** What the shell shows: ['points', 'level', 'low' => until or 0, 'boons' => [key => until], 'chase' => row or null, 'law' => how they stand with it (Law.php), 'unread', 'row']. One query, kept. */
function heat_facts(int $userid): array
{
    if (!isset($GLOBALS['mcc_heat'][$userid])) {
        beside_row('heat', $userid);
    }
    return $GLOBALS['mcc_heat'][$userid];
}
beside('heat', "`hx`.*, `hc`.`id` AS `chase`, `hc`.`touched`, `hc`.`why`, (SELECT COUNT(*) FROM `v4_phone_msgs` AS `hm` WHERE `hm`.`userid` = `w`.`who` AND `hm`.`seen` = 0 AND `hm`.`at` <= {now}) AS `unread`,
    EXISTS (SELECT 1 FROM `v4_phone_contacts` AS `hp` WHERE `hp`.`userid` = `w`.`who`) AS `known`, `hl`.`state` AS `law_state`, `hl`.`next` AS `law_next`, `hl`.`seen` AS `law_seen`, `hl`.`rap`, `hl`.`terms`, `hl`.`terms_until`, `hl`.`grass_until`, `hl`.`retained_until`",
    "LEFT JOIN `v4_law` AS `hl` ON `hl`.`userid` = `w`.`who` LEFT JOIN `v4_heat` AS `hx` ON `hx`.`userid` = `w`.`who` LEFT JOIN `v4_chases` AS `hc` ON `hc`.`userid` = `w`.`who` AND `hc`.`state` = 'on'", function (int $id, array $r): void {
        $GLOBALS['mcc_heat'][$id] ??= heat_told($r, time());
    });

/** What heat_facts() says, from the row it reads. */
function heat_told(array $r, int $now): array
{
    $points = $r['at'] === null ? 0.0 : heat_at($r, $now);
    return ['points' => $points, 'level' => heat_level($points), 'low' => (int)$r['low_until'] > $now ? (int)$r['low_until'] : 0,
        'boons' => array_filter(json_decode((string)$r['boons'], true) ?: [], fn ($until): bool => $until > $now),
        'chase' => $r['chase'] === null ? null : ['id' => (int)$r['chase'], 'touched' => (int)$r['touched'], 'why' => (string)$r['why']],
        'law' => ['state' => (string)$r['law_state'], 'next' => (int)$r['law_next'], 'seen' => $r['law_state'] === null || (int)$r['law_seen'] === 1, 'rap' => json_decode((string)$r['rap'], true) ?: [], 'terms' => json_decode((string)$r['terms'], true) ?: [],
            'terms_until' => (int)$r['terms_until'], 'grass_until' => (int)$r['grass_until'], 'retained_until' => (int)$r['retained_until']],
        'unread' => (int)$r['unread'] + ((int)$r['known'] === 0 ? 1 : 0), 'row' => $r];      // somebody with no contacts yet has Dot waiting on the line
}

/** Whether a favour from the phone is still working: 'dot', 'hob', 'nib', 'pym' or 'kestrel'. */
function heat_boon(int $userid, string $who): bool
{
    return isset(heat_facts($userid)['boons'][$who]);
}

function heat_forget(int $userid): void
{
    unset($GLOBALS['mcc_heat'][$userid]);
}

/**
 * Change a player's heat. The row is locked and cooled to this moment first; $work gets it with 'points' as a plain
 * number and returns the columns to write, or a string saying why not. Everything that changes heat goes through here.
 */
function heat_change(int $userid, callable $work, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = $db->transaction(function () use ($db, $userid, $work, $now): ?string {
        $city = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0);          // the player first, as everywhere: two requests making the row at once would block each other
        $db->run("INSERT IGNORE INTO `v4_heat` (`userid`, `at`, `file`) VALUES (?, ?, '')", [$userid, $now]);
        $row = $db->row('SELECT * FROM `v4_heat` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row['points'] = heat_at($row, $now);
        $set = $work($row);
        if (!is_array($set)) {
            return $set;
        }
        $set = ['points' => (int)round(100 * max(0, min(100, $set['points'] ?? $row['points']))), 'at' => $now, 'city' => $city] + $set;
        $db->exec('UPDATE `v4_heat` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
        return null;
    });
    heat_forget($userid);
    return $why;
}

/**
 * The player has done something the law would like a word about. $why finishes the sentence "You ...", in plain text.
 * Returns the level it leaves them at. If it was the player themselves who just pressed the button, it may also be
 * what starts a chase; a page needs to do nothing about that, since the shell tells them and takes them there.
 */
function heat_add(int $userid, int $points, string $why): int
{
    if ($points <= 0) {
        return heat_facts($userid)['level'];
    }
    global $ir;
    if ((int)($ir['userid'] ?? 0) === $userid) {
        $points = max(1, (int)round($points * living_police((int)$ir['location'], $userid)));      // how closely this city is being watched
    }
    $before = $after = 0.0;
    heat_change($userid, function (array $row) use ($points, $why, &$before, &$after): array {
        $before = $row['points'];
        $after = min(100, $before + $points);
        $file = array_slice(json_decode((string)$row['file'], true) ?: [], 0, 5);
        array_unshift($file, [time(), $points, substr($why, 0, 90)]);
        return ['points' => $after, 'low_until' => 0, 'file' => json_encode($file)];
    });
    if (heat_level($after) === 5 && heat_level($before) < 5) {
        $said = 'is wanted on every street in the city';
        (int)($ir['userid'] ?? 0) === $userid && resident_named($ir['username'] ?? null) ? resident_news('hot', $userid, $said, 0, 2) : wire_post('crime', $userid, $said);
    }
    law_heat($userid, heat_level($after), $points, $why);
    chase_maybe($userid, heat_level($after), $why);
    return heat_level($after);
}

function heat_cool(int $userid, int $points): void
{
    if ($points > 0) {
        heat_change($userid, fn (array $row): array => ['points' => $row['points'] - $points]);
    }
}

/** A crime has been tried. What it adds is its share of a full bar of brave, so a sofa is a sofa at any level. */
function heat_crime(int $userid, array $crime, string $result): void
{
    global $db;
    if ($result === 'jail') {
        law_arrest($userid, heat_facts($userid)['level'], 'were caught at it: ' . $crime['crimeNAME'], false);
        heat_cool($userid, MCC_HEAT_JAIL);
    } elseif ($result === 'win' || $result === 'fail') {
        $full = max(1, (int)$db->value('SELECT `maxbrave` FROM `users` WHERE `userid` = ?', [$userid], 1));
        heat_add($userid, (int)max(1, round(MCC_HEAT_BAR * min(1, (int)$crime['crimeBRAVE'] / $full))), ($result === 'win' ? 'got away with this: ' : 'made a mess of this: ') . $crime['crimeNAME']);
    }
}

// ---- cooling off on purpose. Each returns null, or why not.

function heat_lie_low(int $userid): ?string
{
    return heat_change($userid, function (array $row): array|string {
        if ($row['points'] < 1) {
            return 'Nobody is looking for you. You would only be sitting in the dark.';
        }
        return (int)$row['low_until'] > time() ? 'You are lying low already.' : ['low_until' => time() + MCC_HEAT_LOW_HOURS * 3600];
    });
}

function heat_plates_price(int $level): int
{
    return 150 + 40 * $level;
}

function heat_payoff_price(int $level, int $heat): int
{
    return (200 + 70 * $level) * max(1, $heat);
}

/** Pay for something that cools the player down, once in so many hours. */
function heat_pay(int $userid, string $column, array $rule, callable $price, string $soon): ?string
{
    global $db;
    [$points, $hours] = $rule;
    $why = null;
    $db->attempt(function () use ($db, $userid, $column, $points, $hours, $price, $soon, &$why): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $why = heat_change($userid, function (array $row) use ($userid, $level, $column, $points, $hours, $price, $soon): array|string {
            if ($row['points'] < 1) {
                return 'Nobody is looking for you. Keep your money.';
            }
            if ((int)$row[$column] > time() - $hours * 3600) {
                return $soon;
            }
            $cost = $price($level, heat_level($row['points']));
            if (!wallet_take($userid, 'money', $cost)) {
                return 'You need ' . money_formatter($cost) . ' on you.';
            }
            return ['points' => $row['points'] - $points, $column => time()];
        });
        return $why === null;
    });
    heat_forget($userid);
    return $why;
}

function heat_plates(int $userid): ?string
{
    return chase_ride($userid) === '' ? 'You need something with plates on it first.'
        : heat_pay($userid, 'plates_at', MCC_HEAT_PLATES, fn (int $level): int => heat_plates_price($level), 'Those plates are still wet. Give it a few hours.');
}

function heat_payoff(int $userid): ?string
{
    return !phone_knows($userid, 'quill') ? 'You do not know anybody at the precinct yet. Walk about with some heat on you, and somebody will introduce himself.'
        : heat_pay($userid, 'paid_at', MCC_HEAT_PAYOFF, fn (int $level, int $heat): int => heat_payoff_price($level, $heat), 'Quill cannot lose two files in one shift. Try him later.');
}

/** A new city has not heard of you yet, or not all of it. */
function heat_travelled(int $userid, string $stat, int $added, int $total): void
{
    if ($stat === 'travel' && heat_facts($userid)['points'] > 0) {
        heat_change($userid, fn (array $row): array => (int)$row['left_at'] > time() - MCC_HEAT_LEAVE[1] * 3600 ? [] : ['points' => $row['points'] * (100 - MCC_HEAT_LEAVE[0]) / 100, 'left_at' => time()]);
    }
}

/** What the player's heat and the favours owed to them add up to, for engine/Bonus.php. */
function heat_bonus(int $userid, string $kind): int
{
    return match ($kind) {
        'crime_pay' => MCC_HEAT_PAY[heat_facts($userid)['level']],
        'exp_gain' => heat_boon($userid, 'nib') ? MCC_PHONE_NIB : 0,
        'crime_success' => heat_boon($userid, 'pym') ? MCC_PHONE_PYM : 0,
        default => 0,
    };
}

// ---- the shell

/** The lamp off the roof of a police car, with a ray lit for each level. */
function heat_lamp(int $level, int $size = 30): string
{
    $rays = '';
    foreach (['M6 21L1.500 19.500', 'M9 12.500L5 8.500', 'M18 9V3.500', 'M27 12.500L31 8.500', 'M30 21L34.500 19.500'] as $i => $d) {
        $rays .= "<path class='" . ($i < $level ? 'lit' : 'out') . "' d='{$d}'/>";
    }
    return "<svg class='lamp l{$level}' viewBox='0 0 36 32' width='{$size}' height='" . (int)round($size * 32 / 36) . "' aria-hidden='true' focusable='false'><g class='rays'>{$rays}</g><path class='dome' d='M10.500 25v-4.500a7.500 7.500 0 0115 0V25z'/><path class='foot' d='M8 25.500h20v3.500H8z'/></svg>";
}

/** The mark beside the wallet. The markers let heat_into() bring it up to date after an action. */
function heat_mark(array $f): string
{
    $n = $f['level'];
    return "<!--heat--><a class='heat h{$n}' href='heat.php' title='" . MCC_HEAT_NAMES[$n] . "' aria-label='Heat: {$n} of 5. " . MCC_HEAT_NAMES[$n] . ($f['low'] ? ', and you are lying low' : '') . "'><small>Heat</small><span>" . heat_lamp($n) . "<b>{$n}</b></span></a><!--/heat-->";
}

/** The call to run, on every page while a chase is waiting. Nothing on the chase itself. A chase left too long is settled here first. */
function heat_call(int $userid): string
{
    $f = heat_facts($userid);
    if ($f['chase'] !== null && $f['chase']['touched'] <= time() - MCC_CHASE_WAIT) {
        if (chase_lapse($userid)) {
            player_refresh();                        // the wallet above was drawn before
        }
        $f = heat_facts($userid);
    }
    static $ticked = false;
    if (!$ticked && $f['law']['next'] > 0 && $f['law']['next'] <= time()) {
        $ticked = true;
        law_tick($userid, (int)($GLOBALS['ir']['laston'] ?? 0));       // something in a case, or after one, has come due
        player_refresh();
        $f = heat_facts($userid);
    }
    $out = law_call($f['law']);
    if ($f['chase'] !== null && ui_here() !== 'chase.php') {
        $left = max(1, (int)ceil(($f['chase']['touched'] + MCC_CHASE_WAIT - time()) / 60));
        $out .= "<div class='chase-call' role='status'>" . heat_lamp(5, 40) . "<p><b>They are on to you</b><span>Somebody saw. They will be here in " . $left . ($left === 1 ? ' minute' : ' minutes') . ".</span></p><a class='btn' href='chase.php'>Run for it</a></div>";
    }
    return "<!--chase-->{$out}<!--/chase-->";
}

/** The page so far, with the heat mark and the call to run as they are now. Called from player_refresh(). */
function heat_into(string $page, int $userid): string
{
    if (!str_contains($page, '<!--heat-->')) {
        return $page;
    }
    $put = fn (string $page, string $what, string $html): string => preg_replace_callback("~<!--{$what}-->.*?<!--/{$what}-->~s", fn (): string => $html, $page, 1) ?? $page;
    return $put($put($page, 'heat', heat_mark(heat_facts($userid))), 'chase', heat_call($userid));
}

bonus_provide('heat_bonus', 'Your heat, and favours owed', 'heat.php');
$GLOBALS['mcc_progress_listeners'][] = 'heat_travelled';       // as progress_listen()
