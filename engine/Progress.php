<?php
declare(strict_types=1);
require_once __DIR__ . '/ResidentHooks.php';

/**
 * What players have done, counted. The game's pages report things as they happen:
 *
 *     progress_add($userid, 'crimes');            // one more successful crime
 *     progress_add($userid, 'gym', 25);           // twenty-five more gym sessions
 *     progress_max($userid, 'level', 12);         // has reached level 12
 *
 * and anything that rewards players for doing things (achievements, missions) listens here, so a page never has to
 * know which rewards exist. Adding a counter is one line in the page where the thing happens, and its name below.
 */
const MCC_PROGRESS = [
    'crimes' => 'Successful crimes',
    'crime_money' => 'Money made from crimes',
    'capers' => 'Crimes done properly',
    'gym' => 'Gym sessions',
    'shop_buy' => 'Items bought in shops',
    'fights_won' => 'Fights won',
    'daily' => 'Daily rewards claimed',
    'streak' => 'Longest daily streak',
    'level' => 'Level reached',
    'missions' => 'Missions completed',
    'bounties' => 'Bounties collected',
    'crafted' => 'Items crafted',
    'trade_profit' => 'Profit from trading',
    'runs' => 'Trading runs',
    'run_profit' => 'Profit from runs, after the fare',
    'heists' => 'Heists pulled off',
    'heist_money' => 'Money made from heists',
    'boss_damage' => 'Damage to the Most Wanted',
    'bosses' => 'Most Wanted taken down',
    'courses' => 'Courses finished',
    'story' => 'Story chapters finished',
    'chat' => 'Things said in chat',
    'cars_stolen' => 'Cars stolen',
    'races_won' => 'Street races won',
    'barrels' => 'Barrels sold',
    'errands' => 'Errands run by your outfit',
    'relics' => 'Relics found',
    'cases' => 'Cases cracked',
    'votes_cast' => 'Elections voted in',
    'encounters' => 'Encounters on the streets',
    'chases' => 'Chases won',
    'horses_won' => 'Races won by your horses',
    'phone_jobs' => 'Jobs done for people on the phone',
    'bouts' => 'Bouts won from your corner',
    'travel' => 'Trips to another city',
    'forecasts' => 'Days of weather called right',
    'wonders' => 'Rare weather gone out in',
    'relief' => 'Turns done when a city needed them',
    'club_nights' => 'Nights at your own club',
    'pots' => 'Pots won at the card rooms',
    'tourneys' => 'Card tournaments won',
    'secrets' => 'Secrets found',
    'hunts' => 'Fugitives brought in',
    'firms' => 'Companies opened',
    'shifts' => 'Days worked in a company',
    'firm_tens' => 'Weeks a company stood at ten',
    'contracts' => 'Contracts settled',
    'wells' => 'Wells that struck oil',
    'jobs_beaten' => 'Jobs beaten in the Drafting Room',
    'jobs_drawn' => 'Jobs of your own put up',
    'unmasked' => 'Working names unmasked',
    'landmarks' => 'Landmarks used, one in each city',
    'prowls' => 'Houses done, and nobody woken',
    'nights' => 'Nights stood for a gang',
    'cons' => 'Long cons brought off',
    'sprung' => 'People got out of Blackmoor',
    'roads' => 'Loads brought in by the night roads',
    'sittings' => 'Meetings held as somebody else',
    'lessons' => 'Lessons sat through at the school',
    'insides' => 'Things from work put to use',
    'inside_jobs' => 'Inside jobs walked away from',
];

/**
 * Counters that go up by as many as somebody pays for, and how many of a day's go towards medals, the season and the week's ladder. The
 * counter itself, and missions, take all of them. What medals go by is kept beside the counter, under its name with MCC_PROGRESS_KEPT after it;
 * what was done before that was kept counts in full.
 */
const MCC_PROGRESS_DAY = ['shop_buy' => 25, 'crafted' => 10];
const MCC_PROGRESS_KEPT = ':counts';

/** Things to call whenever a counter moves: fn(int $userid, string $stat, int $added, int $total, int $counts). $counts is $added, or the part of it that is inside MCC_PROGRESS_DAY. */
$GLOBALS['mcc_progress_listeners'] ??= [];

function progress_listen(callable $listener): void
{
    $GLOBALS['mcc_progress_listeners'][] = $listener;
}

function progress_get(int $userid, string $stat): int
{
    global $db;
    return (int)$db->value('SELECT `amount` FROM `v3_progress` WHERE `userid` = ? AND `stat` = ?', [$userid, $stat], 0);
}

/** Every counter for a player: ['crimes' => 12, ...], with 0 for those not started. */
function progress_all(int $userid): array
{
    global $db;
    $out = array_fill_keys(array_keys(MCC_PROGRESS), 0);
    foreach ($db->all('SELECT `stat`, `amount` FROM `v3_progress` WHERE `userid` = ?', [$userid]) as $r) {
        if (!str_ends_with($r['stat'], MCC_PROGRESS_KEPT)) {
            $out[$r['stat']] = (int)$r['amount'];
        }
    }
    return $out;
}

/** progress_all() as medals count: the counters in MCC_PROGRESS_DAY with only so many from each day. */
function progress_for_medals(int $userid, ?array $totals = null): array
{
    $totals ??= progress_all($userid);
    foreach (array_keys(MCC_PROGRESS_DAY) as $stat) {
        if ($totals[$stat] > 0) {
            $totals[$stat] = progress_medal($userid, $stat);
        }
    }
    return $totals;
}

/** The same for one counter. */
function progress_medal(int $userid, string $stat): int
{
    global $db;
    $kept = isset(MCC_PROGRESS_DAY[$stat]) ? $db->value('SELECT `amount` FROM `v3_progress` WHERE `userid` = ? AND `stat` = ?', [$userid, $stat . MCC_PROGRESS_KEPT]) : null;
    return $kept === null ? progress_get($userid, $stat) : (int)$kept;
}

/** Count $amount more of something. Returns the new total. */
function progress_add(int $userid, string $stat, int $amount = 1): int
{
    global $db;
    if (!isset(MCC_PROGRESS[$stat])) {
        throw new InvalidArgumentException("Not a progress counter: {$stat}");
    }
    if ($amount <= 0) {
        return progress_get($userid, $stat);
    }
    $more = 'INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + ?';
    if (isset(MCC_PROGRESS_DAY[$stat])) {
        // the day's row is held until both are written, so two at once cannot take each other's for what was there before
        $counts = $db->transaction(function () use ($db, $userid, $stat, $amount, $more): int {
            $n = perk_use_some($userid, $stat . MCC_PROGRESS_KEPT, MCC_PROGRESS_DAY[$stat], $amount);
            $db->run($more, [$userid, $stat, $amount, $amount]);
            $before = (int)$db->value('SELECT `amount` FROM `v3_progress` WHERE `userid` = ? AND `stat` = ? FOR UPDATE', [$userid, $stat]) - $amount;
            $db->run($more, [$userid, $stat . MCC_PROGRESS_KEPT, $before + $n, $n]);
            return $n;
        });
    } else {
        $db->run($more, [$userid, $stat, $amount, $amount]);
        $counts = $amount;
    }
    $total = progress_get($userid, $stat);
    foreach ($GLOBALS['mcc_progress_listeners'] as $listener) {
        $listener($userid, $stat, $amount, $total, $counts);
    }
    return $total;
}

/** Record a high-water mark (a level reached, a longest streak): the counter only ever goes up to $value. */
function progress_max(int $userid, string $stat, int $value): int
{
    global $db;
    if (!isset(MCC_PROGRESS[$stat])) {
        throw new InvalidArgumentException("Not a progress counter: {$stat}");
    }
    $before = progress_get($userid, $stat);
    if ($value <= $before) {
        return $before;
    }
    $db->run('INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = GREATEST(`amount`, VALUES(`amount`))', [$userid, $stat, $value]);
    $total = progress_get($userid, $stat);
    foreach ($GLOBALS['mcc_progress_listeners'] as $listener) {
        $listener($userid, $stat, $total - $before, $total, $total - $before);
    }
    return $total;
}
