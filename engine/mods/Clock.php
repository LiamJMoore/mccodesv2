<?php
declare(strict_types=1);

/**
 * LMCodes: what moves by itself, and who winds it.
 *
 * Three things can wind the city's clock, and any of them together do no harm, because every job is claimed in the
 * database by the one who does it:
 *
 *   clock.php       one line in the host's cron page, once a minute. It does everything, with nobody in the game.
 *   a page          the first one opened after something is due (engine/boot.php). The residents' round waits until the page has been sent.
 *   live.php        the question every open tab asks. For hosts where PHP cannot send a page and go on working.
 *
 * While clock.php runs, the other two leave it a little time to come before they do its work (clock_grace()): whoever opened a page
 * in the first second of a minute would otherwise wait for the whole city's, every time.
 *
 * THE RESIDENTS' ROUND (resident_round) has a clock of its own, engine_resident_due: once a minute, and every ten
 * seconds while some of them are overdue. It is bounded, and nothing is replayed: after a quiet night each of them has
 * one turn due, not eight, so there is no flood of listings, fights or money.
 */
const MCC_ROUND_EVERY = 60;                // seconds between one round and the next...
const MCC_ROUND_AGAIN = 10;                // ...or this many, when there were more turns due than it had time for
const MCC_ROUND_PAGE = [150.0, 25];        // milliseconds and turns, when the page has been sent and nobody is waiting...
const MCC_ROUND_LIVE = [80.0, 8];          // ...before the answer to an open tab, where PHP cannot send that first...
const MCC_ROUND_RIDE = [3.0, 1];           // ...inside a page, on a host where it can do neither...
const MCC_ROUND_TIMER = [1000.0, 80];      // ...and from the timer. It stops as soon as nobody is due, which takes a fifth of this on most minutes...
const MCC_ROUND_THRONG = [4000.0, 160];    // ...or this, when there are more than two thousand of them
const MCC_ROUND_TIMES = 5;                 // a timer that has not been for a while gets as many minutes' worth at once, up to this many: some hosts allow one only every five minutes
const MCC_CLOCK_SEEN = 360;                // seconds after which clock.php counts as not running: more than five minutes, or a host's five-minute timer would seem to stop now and then
const MCC_CLOCK_GRACE = 20;                // seconds a page leaves what is due to a clock.php that runs. When it has stopped, pages are this late until MCC_CLOCK_SEEN is over, and then not at all
const MCC_STEP_SHARE = 0.05;               // the house steps of a round beyond the first three of each minute are done while they have all taken less than this share of its time...
const MCC_STEP_MOST = 6;                   // ...and never more than so many times three
const MCC_CLOCK_WAIT = 3;                  // seconds clock.php waits for a page that is just giving the residents their round
const MCC_CLOCK_CROWD = 250;               // more residents than this want the timer
const MCC_LOGS_KEEP = 14 * 86400;          // fights between two residents are forgotten after this long. Those with a player in them are kept
const MCC_LOGS_SLICE = 1000;               // fights looked at in one go, every ten minutes: many times what residents have in them

/** The clocks the skyline asks on a logged-in page (mcc_scene_notes, ui_scene) that are about the city and not about whoever is looking. A new one belongs here too. */
const MCC_SKYLINE_CLOCKS = ['works_clock', 'convoy_watch', 'syn_watch', 'track_clock', 'rail_watch', 'port_watch', 'grid_clock', 'war_watch', 'siege_clock', 'spies_clock', 'house_watch', 'racket_clock', 'bounty_clock', 'dirt_tick', 'crisis_clock', 'blackout_clock', 'hunt_tick',
    'insider_clock', 'operator_clock', 'arms_clock', 'courier_tick', 'paper_tick', 'cinema_tick', 'chronicle_clock', 'feed_clock', 'hall_tick', 'year_tick', 'living_tick', 'souls_scene_note', 'ladder_week_tick', 'yard_clock', 'nw_scene_note', 'chair_watch'];

/* ---- the city ---- */

/** Seconds this request leaves what is due to somebody else: none for the timer itself, nor for anybody where it does not run. Costs no query. */
function clock_grace(): int
{
    global $set;
    return !resident_timed() && (int)($set['engine_clock_at'] ?? 0) > time() - MCC_CLOCK_SEEN ? MCC_CLOCK_GRACE : 0;
}

/** What the first page after a certain moment does for everybody. $set has typed values. Each costs nothing until it is due. */
function city_wound(): void
{
    global $db, $set;
    $now = time() - clock_grace();
    // neither today's nor, in the first seconds of a day, yesterday's: clock.php may have been already, or be about to
    $over = fn (string $name, callable $of): bool => !in_array($set[$name] ?? '', [$of(time()), $of($now)], true);
    $day = fn (int $at): string => date('Y-m-d', $at);
    if ($over('engine_turf_week', turf_week(...))) {
        backstage(turf_settle(...));             // a new week: pay the gangs that held each city last week
    }
    if ($over('engine_lotto_day', $day)) {
        backstage(lotto_settle(...));            // a new day: draw yesterday's lottery
    }
    if ($over('engine_snapshot_day', $day)) {
        backstage(dash_snapshot(...));           // once a day the game's totals are recorded for the staff dashboard
    }
    if ($now >= (int)($set['engine_city_due'] ?? 0)) {
        backstage(city_tick(...));               // the Most Wanted and the city's happenings: whatever is due
    }
    if ((int)($set['engine_stock_tick'] ?? 0) < intdiv($now, MCC_STOCK_TICK)) {
        backstage(stocks_clock(...));            // a quarter of an hour has gone: prices move on the exchange (engine/mods/Stocks.php)
    }
    if ($now >= (int)($set['engine_coin_due'] ?? PHP_INT_MAX)) {
        backstage(fn () => ledger_as('crypto.php', coins_tick(...)));              // the coins move every five minutes, and whoever was waiting for a price gets it (engine/mods/Coins.php)
    }
    if ($now >= (int)($set['engine_contest_due'] ?? PHP_INT_MAX)) {
        backstage(contest_tick(...));            // a contest is due to start or to be settled (engine/mods/Contests.php)
    }
    if ($over('engine_staff_week', staff_week(...)) || $over('engine_staff_month', fn (int $at): string => date('Y-m', $at))) {
        backstage(staff_settle(...));            // a new week or month: staff wages, and the member of the month (engine/mods/StaffCareer.php)
    }
    backstage(owed_again(...));                  // money owed for a week that is over, if paying it broke half way (engine/mods/Owed.php)
    if ($now >= (int)($set['engine_auction_due'] ?? PHP_INT_MAX)) {
        backstage(function () use ($db): void {  // once a minute: lots whose time is up change hands, whether or not anybody looks in (engine/mods/Auction.php)
            if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_auction_due' AND CAST(`conf_value` AS UNSIGNED) <= ?", [(string)(time() + 60), time()]) === 1) {
                ledger_as('auction.php', fn () => auction_settle());
            }
        });
    }
}

/**
 * The clocks that otherwise wait for a logged-in page: those the skyline asks (ui_scene), and a few that wait for one
 * page in particular. Named here one by one, because the skyline also asks about the player looking at it, and there is
 * nobody here. Each looks at its own due time first and claims its work, so running beside a page does nothing twice.
 */
function city_scene_clocks(): void
{
    $nobody = ['userid' => 0, 'username' => '', 'user_level' => 0, 'level' => 0, 'gang' => 0, 'laston' => 0, 'location' => 1, 'jail' => 0, 'hospital' => 0];
    foreach (MCC_SKYLINE_CLOCKS as $clock) {
        if (function_exists($clock)) {
            backstage(fn () => $clock($nobody));
        }
    }
    // held stakes, crews that broke up, tenders, companies' days: seen to when their own page is opened, and here
    foreach (['firms.php' => ['firm_sweep', 'tenders_sweep'], 'motors.php' => ['motors_expire'], 'heist.php' => ['heist_sweep'], 'corner.php' => ['corner_tick']] as $page => $clocks) {
        foreach (city_shut_page($page) === '' ? $clocks : [] as $clock) {
            if (function_exists($clock)) {
                backstage(fn () => ledger_as($page, fn () => $clock()));
            }
        }
    }
}

/* ---- the residents' round ---- */

/**
 * One round for the residents, by whoever moves its due time on. $timer: this is the host's timer, which need not wait
 * for the due time; anybody else leaves it to one that runs (clock_grace()). $most: turns at most. $steps: house steps it may do whatever they take (MCC_STEP_SHARE has the rest). Returns how many were taken.
 */
function resident_round(float $ms, int $most, bool $timer = false, int $steps = 3): int
{
    global $db;
    $now = time();
    // the next one is booked before this one starts, and also when it finds nothing to do: otherwise every page would come back to look
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_resident_due' AND (CAST(`conf_value` AS UNSIGNED) <= ? OR ? = 1)", [(string)($now + MCC_ROUND_EVERY), $now - ($timer ? 0 : clock_grace()), (int)$timer]) !== 1 && !$timer) {
        return 0;
    }
    $more = false;
    $turns = resident_run($ms, $most, $more, $steps);
    if ($more) {
        resident_set('engine_resident_due', (string)(time() + MCC_ROUND_AGAIN));
    }
    return $turns;
}

/** Milliseconds and turns for the timer, when it last ran at $last and there are $here of them, $late of whom are ten minutes late. When that is too many for more to come (resident_may_come()) a slow host gets longer for as many turns. */
function resident_timer(int $last, int $now, int $here = 0, int $late = 0): array
{
    $most = $here > 2000 ? MCC_ROUND_THRONG : [$late * MCC_RESIDENT_LATE > $here ? MCC_ROUND_THRONG[0] : MCC_ROUND_TIMER[0], MCC_ROUND_TIMER[1]];
    $times = resident_times($last, $now);
    return [$most[0] * $times, $most[1] * $times];
}

/** How many minutes the timer has to make up for. */
function resident_times(int $last, int $now): int
{
    return max(1, min(MCC_ROUND_TIMES, (int)round(($now - $last) / 60)));
}

/** A round without the claim, for tests and tools. */
function resident_tick(?float $ms = null): int
{
    return resident_run($ms ?? MCC_ROUND_RIDE[0], 60);
}

/**
 * The round itself. One request at a time does it; it never waits for a player's row (a turn that would is given up and
 * comes round again), and a turn that goes wrong is undone and noted, not shown to anybody. Each turn is a transaction
 * of its own. The time is looked at before every piece of work: on MySQL, where a held row costs a whole second, the
 * first one ends the round. $more: whether anybody is still waiting.
 */
function resident_run(float $ms, int $most, ?bool &$more = null, int $steps = 3): int
{
    global $db;
    $began = hrtime(true);
    $left = fn (float $part = 1.0): float => $ms * $part - (hrtime(true) - $began) / 1e6;
    $more = false;
    $s = resident_settings();
    if (!$s['ready'] || $s['paused'] || ($s['target'] === 0 && $db->value('SELECT 1 FROM `v4_residents` WHERE `state` = 1 LIMIT 1') === null) || (int)$db->value("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), ?)", [defined('MCC_CITY_CLOCK') ? MCC_CLOCK_WAIT : 0]) !== 1) {
        return 0;
    }
    resident_here_new();                                                // and so is the number of them
    $s = resident_settings();                                           // again, now that nobody else writes the marks: a round that has only just ended would be forgotten
    $GLOBALS['mcc_resident_crowd'] = $s['target'] > MCC_RESIDENT_CROWD[0] ? max(MCC_RESIDENT_CROWD[0] + 1, resident_here_count()) : 0;
    $GLOBALS['mcc_resident_ganged'] = (int)($s['marks']['ganged'] ?? 0);
    $GLOBALS['mcc_resident_pace'] = resident_timed() || (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_clock_at'", [], 0) > time() - MCC_CLOCK_SEEN ? (float)($s['marks']['pace'] ?? 1) : 1.0;       // what the timer can carry, pages cannot
    // whoever's page this follows has no part in it
    $page = [];
    foreach (['ir', 'userid', 'mcc_ledger_page', 'mcc_loan_share'] as $k) {
        if (array_key_exists($k, $GLOBALS)) {
            $page[$k] = $GLOBALS[$k];
            unset($GLOBALS[$k]);
        }
    }
    $turns = 0;
    try {
        resident_quietly(resident_bedtime(...));
        if ($left() > 0) {
            resident_quietly(fn () => resident_housekeeping($s, fn (): float => $left(0.3)));      // a third of the time at most goes on people arriving: the rest have business too
        }
        // their gangs, companies and the rest, only in the first half of the time: three for each minute, and more while they are quick. Most take a few milliseconds, so it is
        // the time that has to be shared out and not the places: with a fixed number of them everybody waits longer for each piece of work that is added
        $from = hrtime(true);
        for ($n = 0; $n < $steps * MCC_STEP_MOST && $left(0.5) > 0 && ($n < $steps || (hrtime(true) - $from) / 1e6 < $ms * MCC_STEP_SHARE) && resident_steps() !== ''; $n++);
        $due = array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `due` <= ? ORDER BY `due` LIMIT ' . ($most + 1), [time()]), 'userid');
        $more = count($due) > $most;
        $first = hrtime(true);
        $due && resident_quietly(function () use ($due, $most, $left, &$turns, &$more): void {          // round all of them, so that the database is told once and not twice a turn
            foreach (array_slice($due, 0, $most) as $id) {
                if ($turns > 0 && $left() <= 0) {                       // one at least, however long the rest took: nobody is to be put off for ever
                    $more = true;
                    break;
                }
                resident_quietly(fn () => resident_turn((int)$id));
                $turns++;
            }
        });
        $m = resident_settings()['marks'];                              // read again: housekeeping and the others have written in them
        $part = intdiv(time(), 600);
        $m['round_at'] = time();
        $m['round_ms'] = (int)round((hrtime(true) - $began) / 1e6);
        $m['round_turns'] = $turns;
        if (resident_timed()) {
            resident_pace_note($m, (hrtime(true) - $began) / 1e6, (hrtime(true) - $first) / 1e6, $turns, $more);
        }
        $m['round_tens'] = array_filter([$part => ($m['round_tens'][$part] ?? 0) + $turns] + ($m['round_tens'] ?? []), fn (int $k): bool => $k > $part - 6, ARRAY_FILTER_USE_KEY);
        // how many get up at each hour of the day, for the pages that count them (ResidentLists.php): read again when somebody has come or gone, and once an hour
        if (array_sum($m['starts'] ?? []) !== resident_here_count() || ($m['starts_at'] ?? 0) !== intdiv(time(), 3600)) {
            $m['starts'] = array_map('intval', array_column($db->all('SELECT `starts`, COUNT(*) AS `n` FROM `v4_residents` WHERE `state` = 1 GROUP BY `starts`'), 'n', 'starts'));
            $m['starts_at'] = intdiv(time(), 3600);
        }
        resident_marks_keep($m);
    } finally {
        foreach ($page as $k => $v) {
            $GLOBALS[$k] = $v;
        }
        resident_here_new();
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)))");
    }
    return $turns;
}

/**
 * Those whose hours are over go to bed together, until they are up again: one write a night in place of half a dozen
 * turns each. Whoever is on a train or has heard something since their last turn has a turn first.
 */
function resident_bedtime(): void
{
    global $db;
    $now = time();
    $hour = (int)date('G', $now);
    $ids = array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `r`.`userid`
        WHERE `r`.`state` = 1 AND `r`.`due` <= ? AND MOD(? + 24 - `r`.`starts`, 24) >= ' . MCC_RESIDENT_AWAKE . ' AND `u`.`new_events` = 0 AND `t`.`userid` IS NULL LIMIT 500', [$now, $hour]), 'userid');
    if ($ids) {
        $db->exec("UPDATE `v4_residents` SET `due` = ? + MOD(`starts` + 24 - ?, 24) * 3600 + FLOOR(RAND() * 2700), `doing` = 'rest', `did_at` = ? WHERE `state` = 1 AND `due` <= ? AND `userid` IN (" . implode(', ', array_map('intval', $ids)) . ')', [$now - (int)date('i', $now) * 60 - (int)date('s', $now), $hour, $now, $now]);
    }
}

/** When one who is asleep gets up: some minutes into their first hour. */
function resident_up_at(int $starts, int $now): int
{
    return $now - (int)date('i', $now) * 60 - (int)date('s', $now) + ($starts + 24 - (int)date('G', $now)) % 24 * 3600 + random_int(0, 2699);
}

/** How long until a resident's next turn. The more of them there are, the longer; for one whose gang is at war with another of theirs ($war) no longer than in a crowd, or nobody would ever meet, unless more than a throng of them are in gangs. */
function resident_gap(bool $war = false): int
{
    if ((int)($GLOBALS['mcc_resident_crowd'] ?? 0) <= MCC_RESIDENT_CROWD[0]) {
        return random_int(...MCC_RESIDENT_TURN);
    }
    return (int)(random_int(...MCC_RESIDENT_CROWD[1]) * max(1, resident_slower($war) / max(1, $GLOBALS['mcc_resident_pace'] ?? 1)));
}

/** How many times as often as in any other throng of this size they have a turn just now: 1 in a smaller city, where nobody waits longer for being one of many. $war: as in resident_gap(). */
function resident_quicker(bool $war = false): float
{
    $slow = resident_slower($war);
    return $slow / max(1, $slow / max(1, $GLOBALS['mcc_resident_pace'] ?? 1));
}

/** How many times as long as in a crowd they wait for a turn at the ordinary pace, for being so many. */
function resident_slower(bool $war): float
{
    return max(1.0, (int)($GLOBALS[$war ? 'mcc_resident_ganged' : 'mcc_resident_crowd'] ?? 0) / MCC_RESIDENT_THRONG);
}

/** Whether somebody's gang is at war with another of theirs, so that they do not wait as long as the rest. */
function resident_at_war(int $gang): bool
{
    return $gang > 0 && isset(resident_gangs_fighting()[$gang]);
}

/** Turns a minute that fall due in a throng at its ordinary pace, whatever its size. */
function resident_pace_rate(): float
{
    return 60 * MCC_RESIDENT_AWAKE / 24 * MCC_RESIDENT_THRONG / (array_sum(MCC_RESIDENT_CROWD[1]) / 2);
}

/** The timer's round, written down for resident_pace_next(), which is asked every ten minutes. $ms: the whole round, $turning: the turns in it. */
function resident_pace_note(array &$m, float $ms, float $turning, int $turns, bool $more): void
{
    global $db;
    $now = time();
    $here = resident_here_count();
    if ($here <= MCC_RESIDENT_THRONG) {
        unset($m['pace'], $m['pace_sum']);
        return;
    }
    $sum = $m['pace_sum'] ?? [$now, 0, 0, 0, 0, 0];
    $sum = [$sum[0], $sum[1] + 1, $sum[2] + (int)round($ms), $sum[3] + (int)round($turning), $sum[4] + $turns, $sum[5] + (int)$more];
    if ($now - $sum[0] >= 600) {
        $late = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `due` <= ?', [$now - 600]);
        $m['pace'] = resident_pace_next((float)($m['pace'] ?? 1), $sum, ($now - $sum[0]) / 60, $here, $late * MCC_RESIDENT_LATE > $here);
        $sum = [$now, 0, 0, 0, 0, 0];
    }
    $m['pace_sum'] = $sum;
}

/**
 * How fast a throng of $here should live from now on, 1 being the pace any host can carry. What a turn costs here is known, so this asks what the host
 * could carry and goes towards it, and does not go faster until something breaks: a new pace is only felt when everybody has had a turn, hours later.
 * $sum: since when, rounds, their milliseconds, those of the turns, turns, and rounds that left somebody waiting. $late: too many have waited ten minutes.
 */
function resident_pace_next(float $pace, array $sum, float $minutes, int $here, bool $late): float
{
    [, $rounds, $ms, $turning, $turns, $left] = $sum;
    [$most, $up, $down, $part] = MCC_RESIDENT_PACE;
    $most = max(1.0, min($most, $here / MCC_RESIDENT_THRONG));
    if ($late || $left * 3 > $rounds) {
        $want = 1.0;
    } elseif ($turns < 50) {
        return min($pace, $most);                                        // too few to tell what one costs
    } else {
        $want = (MCC_ROUND_THRONG[0] * $part - ($ms - $turning) / $minutes) / max(0.01, $turning / $turns) / resident_pace_rate();
    }
    return round(max(1.0, min($most, $want, $pace + $up), min($pace, $most) - $down), 2);
}

/**
 * Fights between residents that nobody will read again. $m['logs'] is how far this has got. It goes through MCC_LOGS_SLICE fights at a time, whoever
 * they were between: a game with years of players' fights in the table would otherwise be at it for a minute, holding every one of them.
 */
resident_house_step('logs', 600, function (array &$m): void {
    global $db;
    $old = time() - MCC_LOGS_KEEP;
    $from = (int)($m['logs'] ?? 0);
    $to = (int)$db->value('SELECT `time` FROM `attacklogs` WHERE `time` > ? AND `time` <= ? ORDER BY `time` LIMIT 1 OFFSET ' . MCC_LOGS_SLICE, [$from, $old], $old);
    $ids = array_column($db->all('SELECT STRAIGHT_JOIN `a`.`log_id` FROM `attacklogs` AS `a` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `a`.`attacker` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `a`.`attacked` WHERE `a`.`time` > ? AND `a`.`time` <= ?', [$from, $to]), 'log_id');
    foreach (array_chunk(array_map('intval', $ids), 200) as $some) {
        $db->exec('DELETE FROM `attacklogs` WHERE `log_id` IN (' . implode(', ', $some) . ')');
    }
    $m['logs'] = $to;
});

/* ---- who winds it ---- */

/** Whether PHP can send the page here and go on working. */
function clock_can_finish(): bool
{
    return !defined('MCC_CAST_DOOR') && (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'));          // cast_door.php has something to say last of all
}

/** Send what there is. The session goes first: while it is held, the same player's next page would wait for this one. */
function clock_finish(): void
{
    ignore_user_abort(true);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (!clock_can_finish()) {
        return;
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }
}

/** At the end of every page (header.php): if the residents' round is due and nobody has to wait for it, it is done when the page has gone. */
function resident_maybe(): void
{
    global $set;
    if (!empty($set['use_timestamps_over_crons']) && time() - clock_grace() >= (int)($set['engine_resident_due'] ?? PHP_INT_MAX) && clock_can_finish()) {
        register_shutdown_function('resident_after');
    }
}

function resident_after(): void
{
    clock_finish();
    backstage(fn () => resident_round(...MCC_ROUND_PAGE));
}

/** From the one-minute job. clock.php and live.php see to the residents themselves, last of all; a page does it once it has been sent, if PHP can do that here. */
function resident_ride(): void
{
    if (defined('MCC_CITY_CLOCK') || defined('MCC_ROUND_HERE')) {
        return;
    }
    if (PHP_SAPI === 'cli') {
        resident_round(MCC_ROUND_TIMER[0], MCC_ROUND_TIMER[1], true);
    } elseif (!clock_can_finish()) {
        resident_round(...MCC_ROUND_RIDE);
    }
}

/** How the clock is doing, for staff: when clock.php last ran, and whether the residents keep up. */
function clock_state(): array
{
    global $db;
    $now = time();
    $at = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_clock_at'", [], 0);
    $n = $db->row('SELECT COUNT(*) AS `here`, COALESCE(SUM(`due` <= ?), 0) AS `due`, COALESCE(SUM(`due` <= ?), 0) AS `late` FROM `v4_residents` WHERE `state` = 1', [$now, $now - 600]);
    $s = resident_settings();
    $m = $s['marks'];
    $part = intdiv($now, 600);
    $runs = $at > $now - MCC_CLOCK_SEEN;
    return ['at' => $at, 'runs' => $runs, 'here' => (int)$n['here'], 'due' => (int)$n['due'], 'late' => (int)$n['late'], 'behind' => !$s['paused'] && (int)$n['late'] * 4 > (int)$n['here'], 'hour' => (int)array_sum(array_filter($m['round_tens'] ?? [], fn (int $k): bool => $k > $part - 6, ARRAY_FILTER_USE_KEY)),
        'ms' => (int)($m['round_ms'] ?? 0), 'turns' => (int)($m['round_turns'] ?? 0), 'pace' => $runs && (int)$n['here'] > MCC_RESIDENT_THRONG ? max(1.0, (float)($m['pace'] ?? 1)) : 1.0, 'round' => (int)($m['round_at'] ?? 0)];
}

/**
 * The most residents the staff page will set now. With the host's timer two thousand have their turns on time whoever is about; without it that hangs on
 * how many pages are opened, which is enough for a thousand. When the timer stops nobody is sent away for it: the number there is can stay, or come down.
 */
function resident_most(int $target, bool $runs): int
{
    return $runs ? MCC_RESIDENT_MOST : max(MCC_RESIDENT_MOST_ALONE, min($target, MCC_RESIDENT_MOST));
}

/**
 * What to paste into the host's cron page: a command, and an address for hosts that only fetch one. The game's secret
 * code is in both: for administrators' eyes, and never for a log.
 */
function clock_lines(): array
{
    global $_CONFIG;
    $code = (string)$_CONFIG['code'];
    $php = @is_executable(PHP_BINDIR . '/php') ? PHP_BINDIR . '/php' : 'php';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $url = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/clock.php?code=' . rawurlencode($code);
    return ['php' => '* * * * * ' . escapeshellarg($php) . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/clock.php') . ' ' . escapeshellarg("code={$code}") . ' >/dev/null 2>&1', 'url' => '* * * * * wget -q -O /dev/null ' . escapeshellarg($url)];
}

/** For the health page: [state, what, says, do]. */
function clock_health(): array
{
    $c = clock_state();
    $do = 'Add the one line given on the Residents page to your host\'s Cron Jobs.';
    if ($c['runs']) {
        return $c['behind'] ? ['warn', 'The city\'s clock', "clock.php runs, but {$c['late']} of {$c['here']} residents are more than ten minutes late for their turn.", 'The host is slow, or its timer runs less than once a minute. Ask it to run every minute, or have fewer residents.']
            : ['ok', 'The city\'s clock', 'clock.php last ran ' . health_ago(time() - $c['at']) . '. The city goes on with nobody in it.', ''];
    }
    return $c['at'] > 0 ? ['warn', 'The city\'s clock', 'clock.php has stopped: it last ran ' . health_ago(time() - $c['at']) . '.', 'Look at the line in your host\'s Cron Jobs. The Residents page has it as it should be.']
        : [$c['behind'] || $c['here'] > MCC_CLOCK_CROWD ? 'warn' : 'unknown', 'The city\'s clock', 'Only visitors wind it. With nobody in the game shares, auctions, wars and residents stand still.', $do];
}
