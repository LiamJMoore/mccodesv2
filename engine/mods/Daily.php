<?php
declare(strict_types=1);

/**
 * The daily reward. Claim once a day; claim on consecutive days and the reward grows.
 *
 * Day 1 to 6 of a week pay cash that rises each day. Every 7th day in a row pays cash and gold. Every 30th day
 * in a row pays a large bonus on top. "A day" is the server's date.
 *
 * Spare days. Every 30 days in a row earn one, and MCC_DAILY_SPARES can be held. Each day that is missed uses one up by itself
 * and the run goes on; the missed day is not counted and pays nothing. Miss more days than there are spares and the run
 * starts again at day 1, and the spares stay where they are. They are earned and nothing else: never sold, given or won.
 *
 * One envelope to a person. A second account that looks like the player's own (accounts_others()) and claims on the same day has one part in
 * MCC_DAILY_THIN of the cash and no gold. Its run goes on, but no medal is given for that day of it. An address that a crowd uses says nothing about
 * somebody of level MCC_DAILY_KNOWN; below that it does, or twenty new accounts would be safer than two.
 *
 * The cash is a share of a day's work (engine/mods/Payday.php): a quarter of one, averaged over a week, and a third
 * with the monthly bonus spread out. It is there to be glad of, not to live on.
 */
const MCC_DAILY_SHARE = [1 => 10, 2 => 14, 3 => 18, 4 => 22, 5 => 28, 6 => 34, 7 => 49];     // percent of a day's work
const MCC_DAILY_WEEK_CRYSTALS = 5;       // on every 7th day in a row
const MCC_DAILY_MONTH_SHARE = 200;       // extra, on every 30th day in a row: two days' work
const MCC_DAILY_MONTH_CRYSTALS = 25;
const MCC_DAILY_SPARE_EVERY = 30;        // days in a row that earn a spare day
const MCC_DAILY_SPARES = 2;              // held at most
const MCC_DAILY_THIN = 10;
const MCC_DAILY_KNOWN = 5;               // the level from which a crowd's address says nothing about anybody

/** What day $streak of a streak pays: ['money' => , 'crystals' => ]. */
function daily_reward(int $streak, int $level = 1): array
{
    $pos = (($streak - 1) % 7) + 1;
    $money = days_share(MCC_DAILY_SHARE[$pos], $level);
    $crystals = $pos === 7 ? MCC_DAILY_WEEK_CRYSTALS : 0;
    if ($streak % 30 === 0) {
        $money += days_share(MCC_DAILY_MONTH_SHARE, $level);
        $crystals += MCC_DAILY_MONTH_CRYSTALS;
    }
    return ['money' => $money, 'crystals' => $crystals];
}

/**
 * What the days since the last claim come to: ['alive' => is there a run to carry on, 'missed' => days it was not claimed, that spares stand in for,
 * 'spares' => held once those are used]. $r is a v3_daily row.
 */
function daily_run(array $r, string $today): array
{
    $gap = max(0, (int)round((strtotime($today . ' 12:00') - strtotime($r['last_claim'] . ' 12:00')) / 86400) - 1);      // from noon to noon: a night the clocks change is still one night
    $known = $r['spares'] ?? null;
    $held = min(MCC_DAILY_SPARES, $known !== null ? (int)$known : intdiv((int)$r['streak'], MCC_DAILY_SPARE_EVERY));        // a run from before there were spares has earned them
    $alive = (int)$r['streak'] > 0 && $gap <= $held;
    return ['alive' => $alive, 'missed' => $alive ? $gap : 0, 'spares' => $alive ? $held - $gap : ($known === null ? 0 : $held)];
}

/**
 * Where the player stands today:
 * ['claimed' => claimed today?, 'streak' => their streak as it counts today, 'next' => the day number a claim now
 *  would be, 'best' => longest ever, 'claims' => total, 'reward' => what claiming now pays,
 *  'spares' => spare days left, 'missed' => days just missed that a spare has stood in for]
 * $row: their v3_daily row, or null for none, if it has been read already.
 */
function daily_status(int $userid, int $level = 1, ?string $today = null, array|null|false $row = false): array
{
    global $db;
    $today ??= date('Y-m-d');
    $r = $row !== false ? $row : $db->row('SELECT `last_claim`, `streak`, `best`, `claims`, `spares` FROM `v3_daily` WHERE `userid` = ?', [$userid]);
    $claimed = $r !== null && $r['last_claim'] === $today;
    $run = $r === null ? ['alive' => false, 'missed' => 0, 'spares' => 0] : daily_run($r, $today);
    $streak = $run['alive'] ? (int)$r['streak'] : 0;
    $next = $claimed ? $streak : $streak + 1;
    return ['claimed' => $claimed, 'streak' => $streak, 'next' => $next, 'best' => (int)($r['best'] ?? 0), 'claims' => (int)($r['claims'] ?? 0),
            'reward' => daily_reward($claimed ? $streak + 1 : $next, $level), 'spares' => $run['spares'], 'missed' => $run['missed']];
}

/** Whether somebody of the same hand has had an envelope today, so that this player's would be a thin one. For the page; daily_claim() looks again. */
function daily_thin(int $userid, int $level, ?string $today = null): bool
{
    global $db;
    $them = accounts_others($userid, $level < MCC_DAILY_KNOWN);
    return $them && $db->value('SELECT 1 FROM `v3_daily` WHERE `last_claim` = ? AND `userid` IN (' . implode(', ', array_fill(0, count($them), '?')) . ') LIMIT 1', [$today ?? date('Y-m-d'), ...$them]) !== null;
}

/** What the envelope will bring now, as a page should say it: ['money' => , 'crystals' => ]. $status: daily_status(). */
function daily_worth(int $userid, int $level, array $status): array
{
    $r = $status['reward'];
    return !$status['claimed'] && once('daily_thin', fn (): bool => daily_thin($userid, $level)) ? ['money' => intdiv($r['money'], MCC_DAILY_THIN), 'crystals' => 0] : $r;
}

/**
 * Claim today's reward. Returns what was paid (['day' => , 'money' => , 'crystals' => ], and when a spare day came or went
 * 'spare' => ['missed' => days they stood in for, 'earned' => a new one?, 'left' => in hand now]) or null if today's was already claimed. The row is locked
 * before it is read, and a second request finds today's date in it, so neither the money nor a spare can go twice. 'thin' is in it when
 * somebody of the same hand had theirs first: their rows are locked with this one, so of two who claim together one is second.
 */
function daily_claim(int $userid, int $level = 1, ?string $today = null): ?array
{
    global $db;
    $today ??= date('Y-m-d');
    $paid = null;
    $them = [$userid, ...accounts_others($userid, $level < MCC_DAILY_KNOWN)];
    $db->attempt(function () use ($db, $userid, $level, $today, $them, &$paid) {
        $paid = null;
        // a first-ever claim creates the row; the primary key lets only one request do that
        $db->run('INSERT IGNORE INTO `v3_daily` (`userid`, `last_claim`, `streak`, `best`, `claims`, `spares`) VALUES (?, ?, 0, 0, 0, 0)', [$userid, '2000-01-01']);
        $rows = array_column($db->all('SELECT `userid`, `last_claim`, `streak`, `spares` FROM `v3_daily` WHERE `userid` IN (' . implode(', ', array_fill(0, count($them), '?')) . ') ORDER BY `userid` FOR UPDATE', $them), null, 'userid');
        $r = $rows[$userid] ?? null;
        $thin = in_array($today, array_column(array_diff_key($rows, [$userid => 1]), 'last_claim'), true);
        if ($r === null || $r['last_claim'] >= $today) {
            return false;
        }
        $run = daily_run($r, $today);
        $day = $run['alive'] ? (int)$r['streak'] + 1 : 1;
        $spares = min(MCC_DAILY_SPARES, $run['spares'] + ($day % MCC_DAILY_SPARE_EVERY === 0 ? 1 : 0));
        if ($db->exec('UPDATE `v3_daily` SET `streak` = ?, `best` = GREATEST(`best`, ?), `claims` = `claims` + 1, `spares` = ?, `last_claim` = ? WHERE `userid` = ? AND `last_claim` < ?', [$day, $day, $spares, $today, $userid, $today]) !== 1) {
            return false;
        }
        $reward = daily_reward($day, $level);
        $reward['money'] = function_exists('merit_boost') ? merit_boost($userid, 'daily', $reward['money']) : $reward['money'];
        $reward = $thin ? ['money' => intdiv($reward['money'], MCC_DAILY_THIN), 'crystals' => 0] : $reward;
        wallet_give($userid, 'money', $reward['money']);
        if ($reward['crystals'] > 0) {
            wallet_give($userid, 'crystals', $reward['crystals']);
        }
        $paid = ['day' => $day] + $reward + ($thin ? ['thin' => true] : []) + ($run['missed'] > 0 || $spares > $run['spares'] ? ['spare' => ['missed' => $run['missed'], 'earned' => $spares > $run['spares'], 'left' => $spares]] : []);
        return true;
    });
    if ($paid !== null && function_exists('progress_add')) {
        progress_add($userid, 'daily');
        isset($paid['thin']) || progress_max($userid, 'streak', $paid['day']);
    }
    return $paid;
}

/** What became of the spare days in a claim, in a line, or ''. $spare is the 'spare' of daily_claim(). */
function daily_spare_line(array $spare): string
{
    $left = ['There are none left', 'There is one left', 'There are two left'][$spare['left']] ?? "There are {$spare['left']} left";
    return trim(($spare['missed'] > 0 ? 'You missed ' . daily_missed($spare['missed']) . ', and ' . ($spare['missed'] === 1 ? 'a spare day' : 'your spare days') . ' stood in for you.' . ($spare['earned'] ? '' : " {$left}.") : '')
        . ($spare['earned'] ? ' Thirty days have earned you a spare one' . ($spare['left'] > 1 ? ', and that makes two.' : '.') : ''));
}

/** The days a spare has just stood in for, as they are said: "yesterday" or "Monday and Tuesday". $today: the day after the last of them. */
function daily_missed(int $missed, ?string $today = null): string
{
    $today ??= date('Y-m-d');
    return $missed === 1 && $today === date('Y-m-d') ? 'yesterday' : implode(' and ', array_map(fn (int $i): string => date('l', (int)strtotime("{$today} 12:00 -{$i} day")), range($missed, 1)));
}
