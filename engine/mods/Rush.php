<?php
declare(strict_types=1);

/**
 * LMCodes: finish now. Any clock in the game can be cut short for gold, up to a number of hours a day that the owner
 * sets. The last couple of minutes are always free. Never hospital, jail or cells: those are not for sale here.
 *
 * A clock kept as "a column that says when" is one line, at the foot of its mod:
 *
 *     rush_column('flight', 'Your flight', 'v4_flights', 'lands', 'flights.php');         // table, column, page it is on
 *
 * and one line where the page shows the clock:
 *
 *     echo rush_button('flight', $id, $seconds_left);          // $id 0 when a player has only one
 *
 * rush_column() expects a `userid` column, and an `id` column when there can be several. Anything else gives
 * rush_timer() two functions instead: how long is left, and how to take seconds off. Both run inside a transaction with
 * the player's row locked, so the same press from several places happens once.
 */
const MCC_RUSH_FREE = 120;                // with this many seconds left, or fewer, it costs nothing
const MCC_RUSH_PRICE = 3;                 // gold for one hour
const MCC_RUSH_BEND = 0.72;               // and longer waits cost less by the hour: 8 hours are 14 gold, 24 are 30
const MCC_RUSH_COURSE_DAY = 43200;        // a day at school counts as twelve hours: they are not open all night

/** The price in gold of so many seconds: smooth, never less than one, nothing at the very end. */
function rush_price(int $seconds): int
{
    return $seconds <= MCC_RUSH_FREE ? 0 : max(1, (int)ceil(MCC_RUSH_PRICE * ($seconds / 3600) ** MCC_RUSH_BEND));
}

/**
 * Tell the game about a clock. 'left' gets (userid, id) and returns the seconds left, or 0 when there is nothing running;
 * 'cut' gets (userid, id, seconds) and returns true when it took them off. 'whole' is for clocks that move in steps:
 * the number of seconds in one step.
 */
function rush_timer(string $kind, string $name, string $page, callable $left, callable $cut, int $whole = 0): void
{
    $GLOBALS['mcc_rush'][$kind] = ['name' => $name, 'page' => $page, 'left' => $left, 'cut' => $cut, 'whole' => $whole];
}

/** The usual clock: a table with a column that says when it is over. */
function rush_column(string $kind, string $name, string $table, string $column, string $page): void
{
    $where = fn (int $id): string => '`userid` = ?' . ($id > 0 ? ' AND `id` = ' . $id : '');
    rush_timer($kind, $name, $page,
        function (int $uid, int $id) use ($table, $column, $where): int {
            global $db;
            return max(0, (int)$db->value("SELECT `{$column}` FROM `{$table}` WHERE " . $where($id) . ' LIMIT 1 FOR UPDATE', [$uid], 0) - time());
        },
        function (int $uid, int $id, int $s) use ($table, $column, $where): bool {
            global $db;
            return $db->exec("UPDATE `{$table}` SET `{$column}` = `{$column}` - ? WHERE " . $where($id) . " AND `{$column}` > ? LIMIT 1", [$s, $uid, time()]) === 1;
        });
}

/** Seconds of finishing now a player still has today. */
function rush_left_today(int $userid): int
{
    return max(0, patron_limits()['hours'] * 3600 - perk_used_today($userid, 'rush'));
}

/** What so many seconds take: hours in hand first, and gold for the rest. [hours, gold] */
function rush_split(int $n, int $hand): array
{
    $hours = rush_price($n) > 0 ? min(max(0, $hand), (int)ceil($n / 3600)) : 0;
    return [$hours, rush_price(max(0, $n - $hours * 3600))];
}

/** How much of a wait can come off now: all of it, or what is left of today. */
function rush_reach(int $left, int $today, int $whole = 0): int
{
    if ($left <= MCC_RUSH_FREE) {
        return $left;
    }
    $n = min($left, $today);
    return $whole > 0 ? $n - $n % $whole : $n;
}

/**
 * Do it. $seen is the price the player was shown: a wait only ever gets cheaper, so they never pay more than that.
 * Returns ['took' => seconds, 'left' => seconds, 'crystals' => paid, 'hours' => hours in hand used], or why not.
 */
function rush_finish(int $userid, string $kind, int $id, ?int $seen = null): array|string
{
    global $db;
    $t = $GLOBALS['mcc_rush'][$kind] ?? null;
    if ($t === null) {
        return 'There is nothing like that to hurry.';
    }
    $out = 'There is nothing left to wait for.';
    $db->attempt(function () use ($db, $userid, $id, $t, $seen, &$out): bool {
        players_lock($userid);
        $left = (int)$t['left']($userid, $id);
        if ($left <= 0) {
            return false;
        }
        $n = rush_reach($left, rush_left_today($userid), $t['whole']);
        if ($n <= 0) {
            $out = 'You have hurried all you can today. More tomorrow.';
            return false;
        }
        $price = rush_price($n);
        $spent = 0;
        if ($price > 0) {
            $day = date('Y-m-d');
            $db->run("INSERT INTO `v3_perk_uses` (`userid`, `day`, `perk`, `uses`) VALUES (?, ?, 'rush', ?) ON DUPLICATE KEY UPDATE `uses` = `uses` + VALUES(`uses`)", [$userid, $day, $n]);
            [$spent, $price] = rush_split($n, tokens_of($userid)['hours']);
            if ($spent > 0 && !token_use($userid, 'hours', $spent)) {
                return false;
            }
            if ($seen !== null && $price > $seen) {
                $out = 'The price is not what you were shown. Look again.';
                return false;
            }
            if ($price > 0 && !wallet_take($userid, 'crystals', $price)) {
                $out = "That takes {$price} gold.";
                return false;
            }
        }
        if (!$t['cut']($userid, $id, $n)) {
            return false;
        }
        $out = ['took' => $n, 'left' => $left - $n, 'crystals' => $price, 'hours' => $spent];
        return true;
    });
    return $out;
}

/** 5400 -> "1 h 30 min" */
function rush_span(int $s): string
{
    $m = max(1, (int)ceil($s / 60));
    return $m < 60 ? "{$m} min" : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . $m % 60 . ' min' : '');
}

/** The button for a clock with $left seconds on it, with what it costs and what that is in money. $back is the page to return to, when it is not the one named by the clock. */
function rush_button(string $kind, int $id, int $left, string $back = ''): string
{
    global $db, $userid;
    $t = $GLOBALS['mcc_rush'][$kind] ?? null;
    if ($t === null || $left <= 0) {
        return '';
    }
    $back = $back !== '' ? $back : $t['page'];
    $today = once('rush_today', fn (): int => rush_left_today((int)$userid));
    $n = rush_reach($left, $today, $t['whole']);
    if ($n <= 0) {
        return "<p class='rush quiet'>You have hurried all you can today.</p>";
    }
    $price = rush_price($n);
    $part = $n < $left;
    $words = $part ? ($t['whole'] > 0 ? 'Skip ' . ($n === $t['whole'] ? 'a day' : intdiv($n, $t['whole']) . ' days') : 'Take off ' . rush_span($n)) : 'Finish now';
    if ($price === 0) {
        $inner = "<button class='ghost'>{$words}</button><small>Free: it is nearly done</small>";
    } elseif (([$h, $price] = rush_split($n, $hand = once('rush_hours', fn (): int => tokens_of((int)$userid)['hours'])))[1] === 0) {
        $inner = "<button class='ghost'>{$words}</button><small>{$h} of the {$hand} hours you have in hand</small>";
    } else {
        $have = once('rush_crystals', fn (): int => (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = ?', [(int)$userid], 0));
        $about = store_about($price);
        $inner = "<button class='ghost'" . ($have < $price ? ' disabled' : '') . ">{$words} " . ui_icon('gold', 15) . " {$price}<span class='sr'> gold</span></button><small>" . ($h > 0 ? 'And ' . ($h === 1 ? 'the hour' : "the {$h} hours") . ' you have in hand. ' : '') . ($about !== '' ? ucfirst($about) . '. ' : '') . rush_span($today) . ' left today</small>';
        if ($have < $price) {
            return "<div class='rush'><div class='play'>{$inner}</div>" . store_short($price, $have, $back) . '</div>';
        }
    }
    return play_form('rush.php', 'rush', $inner, ['do' => 'finish', 'kind' => $kind, 'id' => $id, 'seen' => $price, 'back' => $back], 'rush', once('rush_token', fn (): string => request_csrf_code('rush')));
}

// ---- the clocks of the pages that had one before this did

rush_timer('course', 'Your course', 'education.php',
    fn (int $uid, int $id): int => (int)$GLOBALS['db']->value('SELECT `cdays` FROM `users` WHERE `userid` = ? AND `course` > 0', [$uid], 0) * MCC_RUSH_COURSE_DAY,
    function (int $uid, int $id, int $s): bool {
        global $db;
        if ($db->exec('UPDATE `users` SET `cdays` = `cdays` - ? WHERE `userid` = ? AND `course` > 0', [intdiv($s, MCC_RUSH_COURSE_DAY), $uid]) !== 1) {
            return false;
        }
        course_finish_due();
        return true;
    }, MCC_RUSH_COURSE_DAY);
rush_column('travel', 'Your journey', 'v3_travel', 'arrives', 'monorail.php');
rush_column('car', 'A hot car', 'v4_motor_cars', 'hot_until', 'motors.php?v=garage');
rush_timer('errand', 'An errand', 'outfit.php',
    fn (int $uid, int $id): int => max(0, (int)$GLOBALS['db']->value("SELECT `ends` FROM `v4_outfit` WHERE `userid` = ? AND `id` = ? AND `errand` <> ''", [$uid, $id], 0) - time()),
    fn (int $uid, int $id, int $s): bool => $GLOBALS['db']->exec("UPDATE `v4_outfit` SET `ends` = `ends` - ? WHERE `userid` = ? AND `id` = ? AND `errand` <> ''", [$s, $uid, $id]) === 1);
rush_timer('garden', 'The garden', 'home.php',
    function (int $uid, int $id): int {
        $h = $GLOBALS['db']->row('SELECT `crop`, `planted` FROM `v4_home` WHERE `userid` = ?', [$uid]);
        return $h === null || !isset(MCC_HIDE_CROPS[$h['crop']]) ? 0 : max(0, (int)$h['planted'] + MCC_HIDE_CROPS[$h['crop']]['hours'] * 3600 - time());
    },
    fn (int $uid, int $id, int $s): bool => $GLOBALS['db']->exec("UPDATE `v4_home` SET `planted` = `planted` - ? WHERE `userid` = ? AND `crop` <> ''", [$s, $uid]) === 1);
// A barrel is hurried by the hours its cask promises; its own best moment stays a secret. Hurried all the way, it is at its best.
rush_timer('barrel', 'A barrel', 'still.php', 'rush_barrel_left',
    function (int $uid, int $id, int $s): bool {
        global $db;
        return $s >= rush_barrel_left($uid, $id) ? $db->exec("UPDATE `v4_barrels` SET `laid` = ? - `peak` WHERE `userid` = ? AND `id` = ? AND `state` = 'ageing'", [time(), $uid, $id]) === 1
            : $db->exec("UPDATE `v4_barrels` SET `laid` = `laid` - ? WHERE `userid` = ? AND `id` = ? AND `state` = 'ageing'", [$s, $uid, $id]) === 1;
    });

function rush_barrel_left(int $userid, int $id): int
{
    global $db;
    $b = $db->row("SELECT `laid`, `cask` FROM `v4_barrels` WHERE `userid` = ? AND `id` = ? AND `state` = 'ageing'", [$userid, $id]);
    return $b === null ? 0 : max(0, (int)$b['laid'] + MCC_STILL_CASKS[$b['cask']]['peak'] * 3600 - time());
}
