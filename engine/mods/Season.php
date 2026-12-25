<?php
declare(strict_types=1);

/**
 * The Season Pass. Each calendar month is a season. Everything a player does earns season points; points unlock
 * tiers; each tier has a free reward for everyone and a premium reward for players who bought that season's pass
 * with gold. A new season starts by itself on the first of the month.
 *
 * It is fair by design: the premium track is bought with gold (which players can also earn in the game), every
 * reward is shown before anything is bought, nothing is random, and a pass bought late still gives every premium
 * reward for the tiers already reached.
 *
 * Nothing reached is thrown away at midnight on the last: rewards can be collected for MCC_SEASON_LATE after a month ends. The pass
 * itself is for the month, and cannot be bought afterwards. Each month's line has a name of its own (MCC_SEASON_LINES), and whoever
 * reaches the last stop keeps that month's enamel badge, with the date on it. It pays nothing and does nothing.
 */
require_once __DIR__ . '/Payday.php';
const MCC_SEASON_TIERS = 30;
const MCC_SEASON_POINTS_PER_TIER = 400;
const MCC_SEASON_PREMIUM_PRICE = 150;      // gold
/** Season points for one of each thing (counters from engine/Progress.php). A steady day of the old staples is worth about 500. */
const MCC_SEASON_POINTS = ['crimes' => 5, 'gym' => 1, 'shop_buy' => 2, 'fights_won' => 30, 'daily' => 40, 'missions' => 60, 'bounties' => 60, 'crafted' => 10, 'heists' => 60, 'bosses' => 80, 'courses' => 60,
    'story' => 60, 'cases' => 40, 'cars_stolen' => 15, 'races_won' => 15, 'errands' => 8, 'barrels' => 8, 'relics' => 8, 'votes_cast' => 30,
    // the longer work: about what the hour and the energy would have made in crimes and the gym
    'prowls' => 50, 'hunts' => 50, 'nights' => 60, 'roads' => 45, 'sprung' => 120, 'sittings' => 15, 'cons' => 80, 'lessons' => 15, 'insides' => 20, 'inside_jobs' => 120];
const MCC_SEASON_LATE = 7 * 86400;         // how long after a month its rewards can still be collected
/** Each month's line, and the ground and the figure of its badge. */
const MCC_SEASON_LINES = [1 => ['The Coal Line', '#27313A', '#C9D2D8'], ['The Fog Line', '#5A6670', '#EEF1F2'], ['The Gale Line', '#1F5A63', '#D5ECE8'], ['The Umbrella Line', '#2F4B7C', '#F0C84B'],
    ['The Blossom Line', '#7A3B57', '#F6D3DE'], ['The Harbour Line', '#17608A', '#F2EAD6'], ['The Sunstroke Line', '#B5502A', '#FBDD8A'], ['The Carnival Line', '#6B2F7E', '#F3C64A'], ['The Harvest Line', '#8A6418', '#FBEBC0'],
    ['The Lamplight Line', '#26344F', '#F6C35B'], ['The Ash Line', '#4A3230', '#E8B9A0'], ['The Tinsel Line', '#1E5B41', '#F3E3A2']];
const MCC_SEASON_GYM_DAILY_CAP = 300;      // gym points count up to this many a day, so the pass is not just a gym grind

/** The time the line goes by. The tests set it, to stand at the end of a month whatever day it is. */
function season_now(): int
{
    return (int)($GLOBALS['mcc_season_now'] ?? time());
}

function season_id(?int $now = null): string
{
    return date('Y-m', $now ?? season_now());
}

/** Seconds until the season ends. */
function season_left(?int $now = null): int
{
    $now ??= season_now();
    return max(0, (int)strtotime(date('Y-m-01 00:00:00', strtotime('+1 month', strtotime(date('Y-m-01', $now))))) - $now);
}

/** The month before the one it is, while what was reached in it can still be collected, or null. */
function season_late(?int $now = null): ?string
{
    $now ??= season_now();
    $first = (int)strtotime(date('Y-m-01', $now));
    return $now < $first + MCC_SEASON_LATE ? date('Y-m', $first - 43200) : null;
}

/** Whether rewards from a season can be collected now: this month's, and last month's for a week. */
function season_payable(string $season, ?int $now = null): bool
{
    $now ??= season_now();
    return $season === season_id($now) || $season === season_late($now);
}

/** "The Tinsel Line", for a season like 2026-12. */
function season_name(string $season): string
{
    return MCC_SEASON_LINES[(int)substr($season, 5, 2)][0] ?? 'The Line';
}

/** "December 2026". */
function season_month(string $season): string
{
    return date('F Y', (int)strtotime($season . '-01'));
}

const MCC_SEASON_SHARE = 0.54;             // percent of a day's work for each stop on the line: the free side comes to two and a half days in a month

/** What a tier pays on each track to a player of this level: ['free' => ['money' => , 'crystals' => ], 'premium' => [...]]. */
function season_reward(int $tier, int $level): array
{
    $big = $tier % 5 === 0;
    $last = $tier === MCC_SEASON_TIERS;
    return [
        'free' => ['money' => days_share(MCC_SEASON_SHARE * $tier, $level), 'crystals' => $big ? 2 : 0],
        'premium' => ['money' => days_share(2 * MCC_SEASON_SHARE * $tier, $level), 'crystals' => $last ? 50 : ($big ? 15 : 3)],
    ];
}

/**
 * ['season', 'xp', 'tier' (reached), 'premium', 'into' (points into the next tier), 'claimed' => ['free' => [tiers], 'premium' => [tiers]], 'late' => null].
 * Asked for the season it is now, during the first week of a month, 'late' is the same for last month if there is something left to collect in it.
 */
function season_status(int $userid, ?string $season = null): array
{
    global $db;
    $now = season_now();
    $late = $season === null ? season_late($now) : null;
    $season ??= season_id($now);
    // one row for each claim, or a single row with no claim in it; nothing can be claimed before there is a v3_season row
    $rows = [$season => []];
    foreach ($db->all('SELECT `s`.`season`, `s`.`xp`, `s`.`premium`, `c`.`tier`, `c`.`track` FROM `v3_season` AS `s`
                      LEFT JOIN `v3_season_claims` AS `c` ON `c`.`userid` = `s`.`userid` AND `c`.`season` = `s`.`season`
                      WHERE `s`.`userid` = ? AND `s`.`season` IN (?, ?)', [$userid, $season, $late ?? $season]) as $r) {
        $rows[$r['season']][] = $r;
    }
    $st = season_read($season, $rows[$season]);
    $last = $late === null || !isset($rows[$late]) ? null : season_read($late, $rows[$late]);
    $st['late'] = $last !== null && season_waiting(0, $last) > 0 ? $last : null;
    return $st;
}

/** What the rows of one season come to. */
function season_read(string $season, array $rows): array
{
    $r = $rows[0] ?? null;
    $xp = (int)($r['xp'] ?? 0);
    $claimed = ['free' => [], 'premium' => []];
    foreach ($rows as $c) {
        if ($c['tier'] !== null) {
            $claimed[$c['track']][] = (int)$c['tier'];
        }
    }
    $tier = min(MCC_SEASON_TIERS, intdiv($xp, MCC_SEASON_POINTS_PER_TIER));
    return ['season' => $season, 'xp' => $xp, 'tier' => $tier, 'premium' => (int)($r['premium'] ?? 0) === 1,
            'into' => $tier >= MCC_SEASON_TIERS ? 0 : $xp % MCC_SEASON_POINTS_PER_TIER, 'claimed' => $claimed, 'late' => null];
}

/** Part of an UPDATE: the moment the last stop is reached is written down once. It comes after `xp`, whose new value it reads (MySQL sets left to right). */
const MCC_SEASON_DONE = '`done` = IF(`done` = 0 AND `xp` >= ' . MCC_SEASON_TIERS * MCC_SEASON_POINTS_PER_TIER . ', UNIX_TIMESTAMP(), `done`)';

function season_add(int $userid, int $points, ?string $season = null): void
{
    global $db;
    if ($points > 0) {
        $db->run('INSERT INTO `v3_season` (`userid`, `season`, `xp`, `premium`, `done`) VALUES (?, ?, ?, 0, ?) ON DUPLICATE KEY UPDATE `xp` = `xp` + VALUES(`xp`), ' . MCC_SEASON_DONE,
            [$userid, $season ?? season_id(), $points, $points >= MCC_SEASON_TIERS * MCC_SEASON_POINTS_PER_TIER ? time() : 0]);
    }
}

/** A counter moved: turn it into season points, for as much of it as counts today (MCC_PROGRESS_DAY). */
function season_progress(int $userid, string $stat, int $added, int $total, ?int $counts = null): void
{
    global $db;
    $added = $counts ?? $added;
    if (!isset(MCC_SEASON_POINTS[$stat]) || $added <= 0) {
        return;
    }
    $points = MCC_SEASON_POINTS[$stat] * $added;
    if ($stat === 'gym') {
        // the day's gym points are kept beside the season row, and topped up only as far as the cap
        [$today, $season] = explode(' ', date('Y-m-d Y-m', season_now()));               // read once, so that midnight cannot fall in between
        $db->run('INSERT INTO `v3_season` (`userid`, `season`, `xp`, `premium`, `gym_day`, `gym_points`) VALUES (?, ?, 0, 0, ?, 0) ON DUPLICATE KEY UPDATE `gym_points` = IF(`gym_day` = VALUES(`gym_day`), `gym_points`, 0), `gym_day` = VALUES(`gym_day`)',
            [$userid, $season, $today]);
        $db->exec('UPDATE `v3_season` SET `xp` = `xp` + LEAST(?, GREATEST(0, ? - `gym_points`)), ' . MCC_SEASON_DONE . ', `gym_points` = LEAST(?, `gym_points` + ?) WHERE `userid` = ? AND `season` = ?',
            [$points, MCC_SEASON_GYM_DAILY_CAP, MCC_SEASON_GYM_DAILY_CAP, $points, $userid, $season]);
        return;
    }
    season_add($userid, $points);
}

/** Buy this season's premium track. Null when bought, or why not. $season is the one the page was showing: a pass is never bought for another month than that, nor for one that is over. */
function season_buy(int $userid, ?string $season = null): ?string
{
    global $db;
    $season ??= season_id();
    if ($season !== season_id()) {
        return 'That month is over, and its pass with it. Nothing was taken.';
    }
    $db->run('INSERT IGNORE INTO `v3_season` (`userid`, `season`, `xp`, `premium`) VALUES (?, ?, 0, 0)', [$userid, $season]);
    $why = null;
    $bought = $db->attempt(function () use ($db, $userid, $season, &$why) {
        // not-premium -> premium can happen once, so the pass is paid for once
        if ($db->exec('UPDATE `v3_season` SET `premium` = 1 WHERE `userid` = ? AND `season` = ? AND `premium` = 0', [$userid, $season]) !== 1) {
            $why = 'You already have this season\'s pass.';
            return false;
        }
        if (!wallet_take($userid, 'crystals', MCC_SEASON_PREMIUM_PRICE)) {
            $why = 'The pass costs ' . MCC_SEASON_PREMIUM_PRICE . ' gold, and you do not have that many.';
            return false;
        }
        return true;
    });
    return $bought ? null : $why;
}

/**
 * Collect every reward the player has reached and not yet taken. Returns ['tiers' => how many rewards, 'money' => ,
 * 'crystals' => ]. Each reward has a row of its own as its receipt, so it is paid once. Last month's can be collected for
 * MCC_SEASON_LATE after it ends, at the player's level now, and anything older not at all.
 */
function season_claim_all(int $userid, ?string $season = null): array
{
    global $db;
    $season ??= season_id();
    $got = ['tiers' => 0, 'money' => 0, 'crystals' => 0];
    if (!season_payable($season)) {
        return $got;
    }
    $st = season_status($userid, $season);
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]);
    foreach ($st['premium'] ? ['free', 'premium'] : ['free'] as $track) {
        for ($tier = 1; $tier <= $st['tier']; $tier++) {
            if (in_array($tier, $st['claimed'][$track], true)) {
                continue;
            }
            $reward = season_reward($tier, $level)[$track];
            $paid = $db->attempt(function () use ($db, $userid, $season, $tier, $track, $reward) {
                if ($db->exec('INSERT IGNORE INTO `v3_season_claims` (`userid`, `season`, `tier`, `track`) VALUES (?, ?, ?, ?)', [$userid, $season, $tier, $track]) !== 1) {
                    return false;
                }
                wallet_give($userid, 'money', $reward['money']);
                if ($reward['crystals'] > 0) {
                    wallet_give($userid, 'crystals', $reward['crystals']);
                }
                return true;
            });
            if ($paid) {
                $got['tiers']++;
                $got['money'] += $reward['money'];
                $got['crystals'] += $reward['crystals'];
            }
        }
    }
    return $got;
}

/** How many rewards are waiting to be collected (for the menu). */
function season_waiting(int $userid, ?array $st = null): int
{
    $st ??= season_status($userid);
    return max(0, $st['tier'] - count($st['claimed']['free'])) + ($st['premium'] ? max(0, $st['tier'] - count($st['claimed']['premium'])) : 0) + (isset($st['late']) ? season_waiting($userid, $st['late']) : 0);
}

// ---- the badges

/** The months somebody rode to the end, the newest first: [['season', 'done'], ...]. */
function season_badges(int $userid): array
{
    global $db;
    return $db->all('SELECT `season`, `done` FROM `v3_season` WHERE `userid` = ? AND `done` > 0 ORDER BY `season` DESC', [$userid]);
}

/** A month's badge: enamel on brass, a figure for the month, and the date across the foot. $won false draws the empty place for it. */
function season_badge_svg(string $season, int $size = 76, bool $won = true): string
{
    $month = (int)substr($season, 5, 2);
    [, $ground, $ink] = MCC_SEASON_LINES[$month] ?? MCC_SEASON_LINES[1];
    $when = strtoupper(date('M y', (int)strtotime($season . '-01')));
    $s = "stroke='{$ink}' stroke-width='3' stroke-linecap='round' stroke-linejoin='round' fill='none'";
    $figure = [
        1 => "<path d='M22 42l5-13 10-6 11 4 7 9-3 9H26z' fill='{$ink}'/><path d='M27 29l9 5 12-7M36 34l-3 11' stroke='{$ground}' stroke-width='2' fill='none'/>",
        2 => "<path d='M40 20v24' stroke='{$ink}' stroke-width='3'/><path d='M34 18h12l-3-6h-6z' fill='{$ink}'/><path d='M18 27c6-4 8 3 14 0s9 3 14 0 9 3 15 0M20 36c6-4 8 3 14 0s9 3 14 0 6 2 11 0' {$s}/>",
        3 => "<path d='M18 24h28c8 0 8-11 1-11-4 0-6 3-5 6M20 32h36c7 0 7 10 0 10-4 0-5-3-4-5M18 40h22' {$s}/>",
        4 => "<path d='M18 32c1-13 11-19 22-19s21 6 22 19c-4-4-8-4-11 0-3-4-8-4-11 0-3-4-8-4-11 0-3-4-7-4-11 0z' fill='{$ink}'/><path d='M40 11v30c0 6 8 6 8 0' {$s}/>",
        5 => "<path d='M22 46c10-3 20-12 34-30M36 36l-9-3M46 27l2 9' {$s}/><g fill='{$ink}'><circle cx='26' cy='31' r='5'/><circle cx='49' cy='38' r='5'/><circle cx='57' cy='17' r='5'/><circle cx='40' cy='20' r='4'/></g>",
        6 => "<path d='M40 18v28M33 24h14M24 34c2 9 9 12 16 12s14-3 16-12M24 34l-3 6M56 34l3 6' {$s}/><circle cx='40' cy='14' r='4' {$s}/>",
        7 => "<circle cx='40' cy='29' r='9' fill='{$ink}'/><path d='M40 10v5M40 43v5M21 29h5M54 29h5M27 16l3 3M50 39l3 3M53 16l-3 3M27 42l3-3' {$s}/>",
        8 => "<path d='M40 10L18 28h44z' fill='{$ink}'/><path d='M22 30v16h36V30' {$s}/><path d='M40 12l-9 16M40 12l9 16' stroke='{$ground}' stroke-width='2.5'/><path d='M36 46V36h8v10' {$s}/>",
        9 => "<path d='M40 47V16M40 24c-6 0-8-4-8-8 5 0 8 3 8 8zM40 24c6 0 8-4 8-8-5 0-8 3-8 8zM40 34c-7 0-10-4-10-9 6 0 10 4 10 9zM40 34c7 0 10-4 10-9-6 0-10 4-10 9z' stroke='{$ink}' stroke-width='2.5' fill='{$ink}'/>",
        10 => "<path d='M32 20h16l4 18H28zM35 14h10l3 6H32z' fill='{$ink}'/><path d='M40 38v10M33 48h14M40 9v5' {$s}/><path d='M36 24l-2 10M44 24l2 10' stroke='{$ground}' stroke-width='2'/>",
        11 => "<path d='M26 46V26l8-6v26M38 46V16h10v30M22 46h34' {$s}/><path d='M43 12c-4-3 3-5 0-9M30 16c-3-3 3-5 1-8' stroke='{$ink}' stroke-width='2.5' fill='none' stroke-linecap='round'/>",
        12 => "<path d='M40 10l8 11h-4l8 11h-5l7 10H26l7-10h-5l8-11h-4z' fill='{$ink}'/><path d='M40 42v6' {$s}/><path d='M34 30c4 3 8 3 13-1M31 39c6 3 12 3 18-1' stroke='{$ground}' stroke-width='2' fill='none'/>",
    ][$month] ?? '';
    return "<svg class='badge' width='{$size}' height='{$size}' viewBox='0 0 80 80' aria-hidden='true'>" . ($won
        ? "<circle cx='40' cy='37' r='34' fill='#C9A24B'/><circle cx='40' cy='37' r='30.5' fill='{$ground}'/>{$figure}<path d='M5 52h70l-5 8 5 8H5l5-8z' fill='#EBD9A0' stroke='#8C7434' stroke-width='1.5'/><text x='40' y='65' text-anchor='middle' style='font:900 15px var(--disp)' fill='#2A1F0C'>{$when}</text>"
        : "<circle cx='40' cy='37' r='33' fill='none' stroke='#4B5358' stroke-width='2' stroke-dasharray='5 5'/><path d='M5 52h70l-5 8 5 8H5l5-8z' fill='#1A2023' stroke='#4B5358' stroke-width='1.5'/><text x='40' y='65' text-anchor='middle' style='font:900 15px var(--disp)' fill='#8C979D'>{$when}</text>") . '</svg>';
}

/** Two columns for the query a profile is read with: `rode` is "how many:the latest months" and `won` is "weeks:over the whole town:the last one". $id is SQL, not something a player sent. */
function season_profile_sql(string $id): string
{
    return "(SELECT CONCAT(COUNT(*), ':', COALESCE(LEFT(GROUP_CONCAT(`season` ORDER BY `season` DESC), 31), '')) FROM `v3_season` WHERE `userid` = {$id} AND `done` > 0) AS `rode`,
        (SELECT CONCAT(COUNT(*), ':', COALESCE(SUM(`top`), 0), ':', COALESCE(MAX(`week`), '')) FROM `v4_ladder_wins` WHERE `userid` = {$id}) AS `won`";
}

/** One line for a profile: the lines somebody has ridden to the end, and the weeks they have won (Ladders.php). '' if there are neither. $r has the columns of season_profile_sql(). */
function season_profile(array $r): string
{
    [$n, $lines] = explode(':', $r['rode'] ?? '0:');
    [$weeks, $tops, $last] = explode(':', $r['won'] ?? '0:0:');
    [$n, $weeks, $tops, $lines] = [(int)$n, (int)$weeks, (int)$tops, explode(',', $lines)];
    $say = [];
    if ($n > 0) {
        $say[] = "Rode <a href='season.php'>the season line</a> to its last stop " . ($n === 1 ? 'in ' . season_month($lines[0]) : ($n === 2 ? 'twice' : number_format($n) . ' times') . ', lately in ' . season_month($lines[0])) . '.';
    }
    if ($weeks > 0) {
        $say[] = "Won <a href='ladders.php'>the week</a> " . ($weeks < 3 ? ['', 'once', 'twice'][$weeks] : number_format($weeks) . ' times') . ($tops > 0 ? ', ' . ($tops === $weeks ? ($tops === 1 ? 'over the whole town' : 'always over the whole town') : ($tops === 1 ? 'once' : ($tops === 2 ? 'twice' : number_format($tops) . ' times')) . ' over the whole town') : '')
            . ', ' . ($weeks === 1 ? 'in' : 'last in') . ' the week of ' . date('j F Y', (int)strtotime($last)) . '.';
    }
    return $say === [] ? '' : "<p class='pf-long'>" . implode('', array_map(fn (string $s): string => season_badge_svg($s, 38), $n > 0 ? $lines : [])) . '<span>' . implode(' ', $say) . '</span></p>';
}

progress_listen('season_progress');
