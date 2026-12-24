<?php
declare(strict_types=1);

/**
 * The year: a dozen or so events that come round on the same dates every year, worked out from the calendar alone.
 *
 * Nobody has to start one, end one or remember one. While an event is on, two kinds of work count towards it; any mix of the
 * two will do, and nothing has to be bought. Whoever does enough collects something towards the rent, and a keepsake with the
 * year on it, for up to MCC_YEAR_LATE after it ends. A keepsake is only ever earned: there is no way to sell one, and no
 * way to buy one. Missing an event costs nothing, and it is back next year. What there is to do at an event that cannot be done
 * in any other week is in YearActs.php: a day of it counts towards the keepsake as well.
 *
 * To add one, add a line. 'on' is month-day and must leave room for its days before 31 December. 'goals' are counters from
 * engine/Progress.php with how many alone would be enough. 'bonus' uses the kinds in engine/Bonus.php and is kept small.
 *
 * The setting engine_year is '' for the calendar, 'off' for none, or 'key:until' to run one now, as engine_happening is.
 * Each player also has a day of their own: the date they first came to town.
 */
const MCC_YEAR_LATE = 7 * 86400;           // how long after an event what you earned can still be collected
const MCC_YEAR_PAY = 1500;                 // money for doing enough, times your level (counted up to MCC_YEAR_LEVEL)
const MCC_YEAR_LEVEL = 50;
const MCC_YEAR_CRYSTALS = 3;
const MCC_ANNIVERSARY_PAY = 2000;          // the same for your own day, times your level
const MCC_ANNIVERSARY_CRYSTALS = 5;        // for every year you have been in town...
const MCC_ANNIVERSARY_CRYSTALS_MOST = 25;  // ...up to this many
const MCC_YEAR = [
    'firstlight' => ['name' => 'First Light', 'on' => '01-01', 'days' => 4, 'sky' => 'sparks', 'text' => 'The debts of last year are discussed, loudly, on every corner. Then somebody lights a fuse.',
        'goals' => ['crimes' => 20, 'gym' => 80], 'bonus' => ['exp_gain' => 10], 'rule' => 'EXP: +10%', 'keep' => 'A spent rocket'],
    'longfrost' => ['name' => 'The Long Frost', 'on' => '01-24', 'days' => 5, 'sky' => 'snow', 'text' => 'The river is hard enough to walk on and the police cars will not start.',
        'goals' => ['gym' => 120, 'missions' => 5], 'bonus' => ['jail_time' => 10], 'rule' => 'Jail sentences 10% shorter', 'keep' => 'A snow globe'],
    'alibi' => ['name' => 'Alibi Nights', 'on' => '02-12', 'days' => 4, 'sky' => 'beams', 'text' => 'Every theatre sells two tickets a head this week: one to use and one to show the detective.',
        'goals' => ['crimes' => 25, 'missions' => 4], 'bonus' => ['crime_pay' => 10], 'rule' => 'Crimes pay 10% more', 'keep' => 'Half a ticket'],
    'highwater' => ['name' => 'High Water', 'on' => '03-14', 'days' => 5, 'sky' => 'rain', 'text' => 'The river comes up through the drains. Cellars empty themselves, and not always back to their owners.',
        'goals' => ['crimes' => 30, 'shop_buy' => 10], 'bonus' => ['crime_pay' => 10], 'rule' => 'Crimes pay 10% more', 'keep' => 'A paper boat'],
    'fools' => ['name' => 'Reign of Fools', 'on' => '04-01', 'days' => 2, 'sky' => 'flags', 'text' => 'For two days the city takes its orders from whoever has the silliest hat. Few can tell the difference.',
        'goals' => ['crimes' => 12, 'gym' => 40], 'bonus' => ['exp_gain' => 10], 'rule' => 'EXP: +10%', 'keep' => 'A borrowed crown'],
    'whistle' => ['name' => 'The Foundry Whistle', 'on' => '04-30', 'days' => 4, 'sky' => 'smoke', 'text' => 'The whistle blows at noon and nobody goes back in. The whole works is out on the street with its sleeves rolled.',
        'goals' => ['gym' => 100, 'crafted' => 6], 'bonus' => ['job_pay' => 10], 'rule' => 'Jobs pay 10% more', 'keep' => 'The foreman&#39;s whistle'],
    'nightraces' => ['name' => 'The Night Races', 'on' => '06-05', 'days' => 4, 'sky' => 'checks', 'text' => 'The ring road closes at midnight. Officially, for repairs.',
        'goals' => ['crimes' => 25, 'races_won' => 4], 'bonus' => ['exp_gain' => 10], 'rule' => 'EXP: +10%', 'keep' => 'A starting flag'],
    'shortnight' => ['name' => 'The Short Night', 'on' => '06-20', 'days' => 3, 'sky' => 'sun', 'text' => 'Five hours of dark is not much to work with. Everybody hurries.',
        'goals' => ['crimes' => 20, 'fights_won' => 6], 'bonus' => ['crime_success' => 3], 'rule' => 'Crimes: +3 points on your chance', 'keep' => 'Smoked glasses'],
    'dogdays' => ['name' => 'Dog Days', 'on' => '07-25', 'days' => 6, 'sky' => 'sun', 'text' => 'Too hot to sleep, too hot to argue. The gym has the only fan in the street.',
        'goals' => ['gym' => 150, 'shop_buy' => 12], 'bonus' => ['gym_gain' => 8], 'rule' => 'Gym gains: +8%', 'keep' => 'A bottle, still cold'],
    'lanterns' => ['name' => 'Lantern Week', 'on' => '09-12', 'days' => 7, 'sky' => 'lanterns', 'text' => 'One lantern in the window for everybody who is not coming home. Some streets are very bright.',
        'goals' => ['missions' => 8, 'crimes' => 40], 'bonus' => ['hospital_time' => 10], 'rule' => 'Hospital stays 10% shorter', 'keep' => 'A paper lantern'],
    'masks' => ['name' => 'Night of Masks', 'on' => '10-29', 'days' => 4, 'sky' => 'moon', 'text' => 'For once, everybody else is wearing one too.',
        'goals' => ['crimes' => 25, 'fights_won' => 8], 'bonus' => ['crime_success' => 3], 'rule' => 'Crimes: +3 points on your chance', 'keep' => 'A white mask'],
    'longtable' => ['name' => 'The Long Table', 'on' => '11-26', 'days' => 4, 'sky' => 'bulbs', 'text' => 'One table down the middle of the main street. You may sit next to whoever you robbed.',
        'goals' => ['missions' => 5, 'gym' => 100], 'bonus' => ['hospital_time' => 10], 'rule' => 'Hospital stays 10% shorter', 'keep' => 'A candle end'],
    'midwinter' => ['name' => 'Midwinter Amnesty', 'on' => '12-19', 'days' => 7, 'sky' => 'bulbs', 'text' => 'The judge has gone to the coast and left the cells to a clerk with a soft heart.',
        'goals' => ['crimes' => 35, 'missions' => 6], 'bonus' => ['jail_time' => 10], 'rule' => 'Jail sentences 10% shorter', 'keep' => 'A cell key'],
];
/** What a counter is called when it counts towards something, and where the work is done. */
const MCC_YEAR_WORK = ['crimes' => ['crimes that come off', 'criminal.php'], 'gym' => ['sessions in the gym', 'gym.php'], 'missions' => ['missions finished', 'missions.php'], 'shop_buy' => ['things bought in shops', 'shops.php'],
    'crafted' => ['things made', 'craft.php'], 'races_won' => ['street races won', 'motors.php'], 'fights_won' => ['fights won', 'usersonline.php']];

/** One year's run of an event: its line from MCC_YEAR with 'key', 'id' (key and year), 'from' and 'to'. */
function year_event(string $key, int $year): array
{
    $from = (int)strtotime("{$year}-" . MCC_YEAR[$key]['on'] . ' 00:00:00');
    return ['key' => $key, 'id' => "{$key}-{$year}", 'year' => $year, 'from' => $from, 'to' => (int)strtotime('+' . MCC_YEAR[$key]['days'] . ' days', $from)] + MCC_YEAR[$key];
}

/** What is on now, or null. No query. */
function year_now(?int $now = null): ?array
{
    global $set;
    $now ??= time();
    $switch = (string)($set['engine_year'] ?? '');
    if ($switch !== '') {                                  // staff have stopped them, or are running one themselves
        [$key, $to] = explode(':', $switch . ':0');
        if (!isset(MCC_YEAR[$key]) || (int)$to <= $now) {
            return null;
        }
        return ['from' => (int)$to - MCC_YEAR[$key]['days'] * 86400, 'to' => (int)$to] + year_event($key, (int)date('Y', (int)$to));
    }
    foreach (MCC_YEAR as $key => $e) {
        $e = year_event($key, (int)date('Y', $now));
        if ($e['from'] <= $now && $now < $e['to']) {
            return $e;
        }
    }
    return null;
}

/** The next $count events that have not finished, the one that is on first. Each has 'on' as true or false. */
function year_ahead(int $count = 3, ?int $now = null): array
{
    global $set;
    $now ??= time();
    if (($set['engine_year'] ?? '') === 'off') {
        return [];
    }
    $out = [];
    $on = year_now($now);
    if ($on !== null) {
        $out[] = ['on' => true] + $on;
    }
    foreach ([0, 1] as $next) {
        foreach (array_keys(MCC_YEAR) as $key) {
            $e = year_event($key, (int)date('Y', $now) + $next);
            if ($e['from'] > $now && $e['id'] !== ($on['id'] ?? '')) {
                $out[] = ['on' => false] + $e;
            }
        }
    }
    return array_slice($out, 0, $count);
}

function year_bonus(int $userid, string $kind): int
{
    global $set;
    return ($set['engine_happening'] ?? '') === 'off' ? 0 : (year_now()['bonus'][$kind] ?? 0);        // one switch stops everything that bends the rules
}

/** A counter moved: count it towards the event that is on. */
function year_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    $e = $added > 0 ? year_now() : null;
    $i = $e === null ? false : array_search($stat, array_keys($e['goals']), true);
    if ($i === false) {
        return;
    }
    $c = $i === 0 ? 'a' : 'b';
    $db->run("INSERT INTO `v4_year` (`event`, `userid`, `{$c}`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `{$c}` = `{$c}` + VALUES(`{$c}`)", [$e['id'], $userid, $added]);
}

/** How far along somebody is, in percent up to 100: the two kinds of work, and the days on which they took part, added together. */
function year_share(array $event, int $a, int $b, int $acts = 0): int
{
    [$x, $y] = array_values($event['goals']);
    return (int)min(100, floor(100 * ($a / $x + $b / $y) + $acts * year_act_share((int)$event['days']) + 1e-9));
}

/** The events a player could be working on or collecting for: [id => event], the one that is on first. No query. */
function year_open(?int $now = null): array
{
    $now ??= time();
    $on = year_now($now);
    $ids = $on === null ? [] : [$on['id'] => $on];
    foreach (array_keys(MCC_YEAR) as $key) {
        foreach ([0, 1] as $back) {
            $e = year_event($key, (int)date('Y', $now) - $back);
            if ($e['to'] <= $now && $e['to'] > $now - MCC_YEAR_LATE) {
                $ids[$e['id']] ??= $e;
            }
        }
    }
    return $ids;
}

/**
 * The event to show a player: the one that is on, or one just over with something left to collect. With 'a', 'b', 'acts', 'acted', 'share', 'taken',
 * 'due' and 'on'. One query, or none if $rows ([id => ['a', 'b', 'taken', 'acts', 'acted']]) has been read already.
 */
function year_mine(int $userid, ?int $now = null, ?array $rows = null): ?array
{
    global $db;
    $ids = year_open($now);
    if (!$ids) {
        return null;
    }
    $on = year_now($now);
    $rows ??= array_column($db->all('SELECT `event`, `a`, `b`, `taken`, `acts`, `acted` FROM `v4_year` WHERE `userid` = ? AND `event` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', [$userid, ...array_keys($ids)]), null, 'event');
    $show = null;
    foreach ($ids as $id => $e) {
        $r = ($rows[$id] ?? []) + ['a' => 0, 'b' => 0, 'taken' => 0, 'acts' => 0, 'acted' => 0];
        $e += ['a' => (int)$r['a'], 'b' => (int)$r['b'], 'taken' => (int)$r['taken'] > 0, 'acts' => (int)$r['acts'], 'acted' => (int)$r['acted'], 'share' => year_share($e, (int)$r['a'], (int)$r['b'], (int)$r['acts']), 'on' => false];
        $e['on'] = $on !== null && $id === $on['id'];
        $e['due'] = $e['share'] >= 100 && !$e['taken'];
        if ($show === null ? ($e['on'] || $e['due']) : ($e['due'] && !$show['due'])) {         // something to collect goes before anything else
            $show = $e;
        }
    }
    return $show;
}

/** What an event pays somebody of this level: [money, gold]. */
function year_pay(int $level): array
{
    return [MCC_YEAR_PAY * max(1, min($level, MCC_YEAR_LEVEL)), MCC_YEAR_CRYSTALS];
}

/** Collect for an event. ['money', 'crystals', 'event'], or null when there is nothing to collect. Once, however many ask. */
function year_collect(int $userid, int $level, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $e = year_mine($userid, $now);
    if ($e === null || !$e['due']) {
        return null;
    }
    [$money, $crystals] = year_pay($level);
    $ok = $db->attempt(function () use ($db, $userid, $e, $money, $crystals, $now): bool {
        if ($db->exec('UPDATE `v4_year` SET `taken` = ? WHERE `event` = ? AND `userid` = ? AND `taken` = 0', [$now, $e['id'], $userid]) !== 1) {
            return false;
        }
        $db->exec('INSERT IGNORE INTO `v4_keepsakes` (`userid`, `kind`, `year`, `at`) VALUES (?, ?, ?, ?)', [$userid, $e['key'], $e['year'], $now]);
        wallet_give($userid, 'money', $money);
        wallet_give($userid, 'crystals', $crystals);
        return true;
    });
    return $ok ? ['money' => $money, 'crystals' => $crystals, 'event' => $e] : null;
}

// ---- a day of your own

/** The last time somebody's own day came round: ['years' => , 'at' => , 'year' => ], or null in their first year. 29 February keeps the 28th in short years. */
function anniversary_last(int $joined, ?int $now = null): ?array
{
    $now ??= time();
    for ($year = (int)date('Y', $now); $year > (int)date('Y', $joined); $year--) {
        $day = date('m-d', $joined) === '02-29' && !checkdate(2, 29, $year) ? '02-28' : date('m-d', $joined);
        $at = (int)strtotime("{$year}-{$day}");
        if ($joined > 0 && $at <= $now) {
            return ['years' => $year - (int)date('Y', $joined), 'at' => $at, 'year' => $year];
        }
    }
    return null;
}

/** What a day of your own pays: [money, gold]. */
function anniversary_pay(int $level, int $years): array
{
    return [MCC_ANNIVERSARY_PAY * max(1, min($level, MCC_YEAR_LEVEL)), min(MCC_ANNIVERSARY_CRYSTALS * $years, MCC_ANNIVERSARY_CRYSTALS_MOST)];
}

/** Collect for it: ['years', 'money', 'crystals'], or null if it has been collected or has not come round. It waits until the next one. */
function anniversary_collect(array $ir, ?int $now = null): ?array
{
    global $db;
    $id = (int)$ir['userid'];
    $a = anniversary_last((int)$ir['signedup'], $now);
    if ($a === null) {
        return null;
    }
    [$money, $crystals] = anniversary_pay((int)$ir['level'], $a['years']);
    $ok = $db->attempt(function () use ($db, $id, $a, $money, $crystals, $now): bool {
        if ($db->exec("INSERT IGNORE INTO `v4_keepsakes` (`userid`, `kind`, `year`, `at`) VALUES (?, 'anniversary', ?, ?)", [$id, $a['year'], $now ?? time()]) !== 1) {
            return false;
        }
        wallet_give($id, 'money', $money);
        wallet_give($id, 'crystals', $crystals);
        return true;
    });
    return $ok ? ['years' => $a['years'], 'money' => $money, 'crystals' => $crystals] : null;
}

// ---- keepsakes

/** What a keepsake is called. */
function keepsake_name(string $kind): string
{
    return str_starts_with($kind, 'bo2') ? blackout_keep_name($kind) : ($kind === 'anniversary' ? 'A pocket watch' : (MCC_YEAR[$kind]['keep'] ?? 'Something old'));
}

/** A keepsake, drawn. */
function keepsake_svg(string $kind, int $size = 64): string
{
    $d = match ($kind) {
        'firstlight' => "<path d='M14 58L44 20' stroke='#8A6A45' stroke-width='3'/><path d='M38 12l12 10-9 11-12-10z' fill='#C5402F'/><path d='M38 12l14-4-2 14z' fill='#E3B53A'/><path d='M33 19l12 10M31 24l10 8' stroke='#F1EDE2' stroke-width='2'/><path d='M10 14l3 6M20 8v7M8 28h7' stroke='#E3B53A' stroke-width='2'/>",
        'longfrost' => "<circle cx='32' cy='27' r='20' fill='#274556'/><path d='M13 33c9-5 29-5 38 0-3 8-10 13-19 13s-16-5-19-13z' fill='#E9EEF0'/><path d='M24 33V20h6v-6h6v19z' fill='#0F1B22'/><path d='M27 24h1M32 18h1M32 25h1' stroke='#E3B53A' stroke-width='2'/><path d='M18 22h1M44 18h1M41 28h1M22 14h1M46 26h1' stroke='#fff' stroke-width='2' stroke-linecap='round'/><path d='M16 46h32l4 12H12z' fill='#7A4B2B'/>",
        'alibi' => "<path d='M8 20h40v5l-4 3 4 3v4l-4 3 4 3v5H8v-5a4 4 0 000-8v-5a4 4 0 000-8z' fill='#D8C9A3'/><path d='M16 27h20M16 33h24M16 39h14' stroke='#5B4A2A' stroke-width='2'/><circle cx='48' cy='14' r='6' fill='#C5402F'/>",
        'highwater' => "<path d='M6 34h52L48 50H16z' fill='#E9E3D2'/><path d='M32 10l16 24H16z' fill='#C9C1AB'/><path d='M32 10v24H16z' fill='#F4EFE1'/><path d='M4 54c6-4 10 4 16 0s10 4 16 0 10 4 16 0 6 2 8 0' stroke='#4C8FB3' stroke-width='3' fill='none'/>",
        'fools' => "<path d='M10 46L8 18l13 13L32 10l11 21 13-13-2 28z' fill='#E3B53A'/><path d='M10 46h44v8H10z' fill='#8E2F2A'/><circle cx='8' cy='17' r='4' fill='#C5402F'/><circle cx='32' cy='9' r='4' fill='#4C8FB3'/><circle cx='56' cy='17' r='4' fill='#4CC38A'/><path d='M22 38h20' stroke='#181204' stroke-width='2' stroke-dasharray='3 3'/>",
        'whistle' => "<path d='M6 22h30a16 16 0 11-14 20H18v-8H6z' fill='#B9BDC1'/><circle cx='36' cy='38' r='8' fill='#33383D'/><circle cx='39' cy='40' r='4' fill='#8A6A45'/><path d='M24 22h8v-6h-8z' fill='#7E858B'/><path d='M50 26c6-6 2-16-8-16' stroke='#C5402F' stroke-width='3' fill='none'/>",
        'nightraces' => "<path d='M14 6v52' stroke='#8A6A45' stroke-width='4'/><path d='M16 8h36v26H16z' fill='#F1EDE2'/><path d='M16 8h9v9h-9zM34 8h9v9h-9zM25 17h9v9h-9zM43 17h9v9h-9zM16 26h9v8h-9zM34 26h9v8h-9z' fill='#17171A'/>",
        'shortnight' => "<path d='M4 24h56' stroke='#B98A22' stroke-width='4'/><path d='M8 24h20v8a10 10 0 01-20 0zM36 24h20v8a10 10 0 01-20 0z' fill='#1E2A33' stroke='#B98A22' stroke-width='3'/><path d='M13 28l6 6M41 28l6 6' stroke='#6E8796' stroke-width='2'/>",
        'dogdays' => "<path d='M27 6h10v12c0 4 7 6 7 14v26H20V32c0-8 7-10 7-14z' fill='#2F6B4F'/><path d='M20 36h24v12H20z' fill='#F1EDE2'/><path d='M25 42h14' stroke='#C5402F' stroke-width='4'/><path d='M26 4h12v5H26z' fill='#E3B53A'/><path d='M50 30v3M54 40v3M12 34v3M15 46v3' stroke='#7FB4CC' stroke-width='3' stroke-linecap='round'/>",
        'lanterns' => "<path d='M32 2v8' stroke='#A39E92' stroke-width='2'/><path d='M22 10h20v4H22zM22 48h20v4H22z' fill='#5B2A1E'/><path d='M22 14h20c10 10 10 24 0 34H22c-10-10-10-24 0-34z' fill='#D4562F'/><path d='M32 14v34M25 14c-6 10-6 24 0 34M39 14c6 10 6 24 0 34' stroke='#F6C66B' stroke-width='2' fill='none'/><path d='M32 52v9' stroke='#E3B53A' stroke-width='3'/>",
        'masks' => "<path d='M10 14c14-6 30-6 44 0 2 22-6 42-22 44C16 56 8 36 10 14z' fill='#EFEAE0'/><path d='M17 27c4-4 9-4 12 1-4 4-9 4-12-1zM35 28c3-5 8-5 12-1-3 5-8 5-12 1z' fill='#17171A'/><path d='M26 46c4-3 8-3 12 0' stroke='#8E2F2A' stroke-width='3' fill='none'/><path d='M32 28l-3 11h5' stroke='#B7AF9E' stroke-width='2' fill='none'/>",
        'longtable' => "<path d='M10 50h44l-6 8H16z' fill='#B98A22'/><path d='M25 28h14v22H25z' fill='#EFE6CF'/><path d='M25 32c-4 2-3 9 0 11M39 30c4 4 2 10 0 13' stroke='#D8CCAC' stroke-width='4' fill='none'/><path d='M32 28v-5' stroke='#17171A' stroke-width='2'/><path d='M32 6c6 7 6 16 0 17-6-1-6-10 0-17z' fill='#E3B53A'/>",
        'midwinter' => "<circle cx='20' cy='20' r='13' fill='none' stroke='#A9ADB1' stroke-width='6'/><path d='M29 29l25 25' stroke='#A9ADB1' stroke-width='6'/><path d='M44 44l-7 7M51 51l-7 7' stroke='#A9ADB1' stroke-width='5'/><path d='M14 33l-6 18 9-4 5 8 2-20z' fill='#C5402F'/>",
        'anniversary' => "<path d='M28 6h8v7h-8z' fill='#B98A22'/><circle cx='32' cy='36' r='23' fill='#E3B53A'/><circle cx='32' cy='36' r='18' fill='#F4EFE1'/><path d='M32 22v14l9 6' stroke='#17171A' stroke-width='3' fill='none'/><path d='M32 20v2M32 50v2M16 36h2M46 36h2' stroke='#17171A' stroke-width='2'/>",
        default => str_starts_with($kind, 'bo2') ? blackout_keep_svg($kind) : "<circle cx='32' cy='32' r='20' fill='#3B3A3C'/>",
    };
    return "<svg class='keep' width='{$size}' height='{$size}' viewBox='0 0 64 64' fill='none' aria-hidden='true'>{$d}</svg>";
}

/** Everything a player has kept, the newest first: [['kind', 'year', 'at'], ...]. */
function keepsakes(int $userid): array
{
    global $db;
    return $db->all('SELECT `kind`, `year`, `at` FROM `v4_keepsakes` WHERE `userid` = ? ORDER BY `at` DESC, `kind`', [$userid]);
}

/** The shelf, for this page and for a profile. '' for somebody with nothing on it, unless $empty says what to put there. */
function keepsakes_html(int $userid, string $empty = ''): string
{
    $out = '';
    foreach (keepsakes($userid) as $k) {
        $out .= '<li>' . keepsake_svg($k['kind']) . '<b>' . keepsake_name($k['kind']) . "</b><small>{$k['year']}</small></li>";
    }
    return $out === '' ? $empty : "<ul class='shelf'>{$out}</ul>";
}

// ---- how the city looks

/**
 * What an event hangs over the skyline: a drawing to lay on top of it, or ''. No query. It holds still, and says nothing a
 * screen reader needs. ui_scene() can print it inside .scene; year.php shows it over a street of its own.
 */
function year_sky(?string $sky = null): string
{
    $sky ??= year_now()['sky'] ?? '';
    $r = art_random(crc32($sky) & 0xFFFF);
    $d = '';
    $rope = fn (int $x): int => (int)round(20 + 26 * (1 - (($x % 300 - 150) / 150) ** 2));          // sags between posts 300 apart
    $line = 'M0 20' . implode('', array_map(fn (int $i): string => 'Q' . ($i * 300 + 150) . ' 72 ' . ($i + 1) * 300 . ' 20', range(0, 3)));
    switch ($sky) {
        case 'snow':
            for ($i = 0; $i < 60; $i++) {
                $flakes[$i % 5] = ($flakes[$i % 5] ?? '') . "M{$r(0, 1200)} {$r(0, 185)}h0";
            }
            foreach ($flakes as $i => $at) {                        // a stroke of no length with a round end is a dot, and a dozen of them are one path
                $d .= "<path d='{$at}' stroke='#fff' stroke-linecap='round' stroke-width='" . [2, 2.8, 3.4, 4.2, 5][$i] . "' opacity='." . [8, 5, 7, 6, 9][$i] . "'/>";
            }
            break;
        case 'rain':
            for ($i = 0; $i < 56; $i++) {
                $x = $r(0, 1200);
                $y = $r(0, 160);
                $d .= "M{$x} {$y}l-5 " . $r(14, 26);
            }
            $d = "<path d='{$d}' stroke='#9FC3D6' stroke-width='1.5' opacity='.5'/>";
            break;
        case 'sparks':
            $ray = '';
            for ($i = 0; $i < 16; $i++) {
                $a = $i * M_PI / 8;
                $far = $i % 2 ? 24 : 36;
                $ray .= sprintf('M%d %dL%d %d', round(10 * cos($a)), round(10 * sin($a)), round($far * cos($a)), round($far * sin($a)));
            }
            foreach ([[210, 60, '#E3B53A'], [520, 38, '#EF6A62'], [830, 66, '#8FC7E8'], [1050, 40, '#E3B53A']] as [$x, $y, $c]) {
                $d .= "<path d='{$ray}' transform='translate({$x} {$y})' stroke='{$c}' stroke-width='2.5' stroke-linecap='round'/>";
            }
            break;
        case 'beams':
            $d = "<path d='M330 190L190 0h70zM330 190L430 0h60zM880 190L700 0h64zM880 190L990 0h70z' fill='#F4E7BE' opacity='.16'/>";
            break;
        case 'smoke':
            foreach ([[180, 1], [470, .8], [760, 1.1], [1040, .9]] as [$x, $k]) {
                $d .= "<g transform='translate({$x} 0) scale({$k})' fill='#8C8780' opacity='.45'><circle cx='0' cy='96' r='12'/><circle cx='14' cy='74' r='17'/><circle cx='36' cy='50' r='22'/><circle cx='66' cy='28' r='26'/></g>";
            }
            break;
        case 'sun':
            $d = "<circle cx='880' cy='74' r='44' fill='#F2B23E'/><path d='M836 88h88M842 100h76M852 111h56' stroke='#0B0B0D' stroke-width='4' opacity='.35'/>";
            break;
        case 'moon':
            $d = "<circle cx='880' cy='66' r='46' fill='#EFE6CF'/><path d='M862 40a8 8 0 100 16M898 72a11 11 0 100 22' stroke='#C9BE9F' stroke-width='4'/><path d='M560 60q14-16 26 0 12-16 26 0-14-4-18 8-8-6-16 0-4-12-18-8zM660 34q10-12 19 0 9-12 19 0-10-3-13 6-6-5-12 0-3-9-13-6zM1010 96q12-14 22 0 10-14 22 0-12-3-15 7-7-6-14 0-3-10-15-7z' fill='#0B0B0D'/>";
            break;
        case 'flags':
        case 'checks':
            $d = "<path d='{$line}' stroke='#0B0B0D' stroke-width='2'/>";
            $white = $black = '';
            for ($i = 0, $x = 14; $x < 1190; $x += 32, $i++) {
                $y = $rope($x);
                $d .= $sky === 'flags' ? "<path d='M{$x} {$y}h20l-10 24z' fill='" . ['#C5402F', '#E3B53A', '#4C8FB3', '#F1EDE2'][$i % 4] . "'/>"
                    : '';
                $white .= "M{$x} {$y}h22v22h-22z";
                $black .= "M{$x} {$y}h11v22h11v-11h-22z";
            }
            $d .= $sky === 'checks' ? "<path d='{$white}' fill='#F1EDE2'/><path d='{$black}' fill='#17171A'/>" : '';
            break;
        case 'lanterns':
            $d = "<path d='{$line}' stroke='#0B0B0D' stroke-width='2'/>";
            for ($i = 0, $x = 30; $x < 1190; $x += 60, $i++) {
                $y = $rope($x);
                $c = ['#D4562F', '#E3912F', '#C5402F'][$i % 3];
                $d .= "<path d='M{$x} {$y}v8' stroke='#0B0B0D' stroke-width='2'/><ellipse cx='{$x}' cy='" . ($y + 21) . "' rx='12' ry='14' fill='{$c}'/><path d='M" . ($x - 5) . ' ' . ($y + 8) . 'h10M' . ($x - 5) . ' ' . ($y + 34) . "h10' stroke='#0B0B0D' stroke-width='3'/>";
            }
            break;
        case 'bulbs':
            $d = "<path d='{$line}' stroke='#0B0B0D' stroke-width='2'/>";
            for ($i = 0, $x = 12; $x < 1195; $x += 24, $i++) {
                $lit[['#F2CF6B', '#EF6A62', '#F2CF6B', '#8FE0B5'][$i % 4]][] = "M{$x} " . ($rope($x) + 6) . 'h0';
            }
            foreach ($lit as $c => $at) {
                $d .= "<path d='" . implode('', $at) . "' stroke='{$c}' stroke-width='10' stroke-linecap='round'/>";
            }
            break;
        default:
            return '';
    }
    return "<svg class='year-sky' viewBox='0 0 1200 190' preserveAspectRatio='xMidYMin slice' fill='none' aria-hidden='true' style='position:absolute;inset:0;width:100%;height:100%;pointer-events:none'>{$d}</svg>";
}

/** The first page drawn after an event starts puts it on the Wire. Almost always one comparison. */
function year_tick(array $ir): string
{
    global $db, $set;
    $e = year_now();
    $said = $set['engine_year_said'] ?? null;
    if ($e !== null && $said !== null && $said !== $e['id'] && ($set['engine_happening'] ?? '') === ''
        && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_year_said' AND `conf_value` = ?", [$e['id'], $said]) === 1) {
        wire_post('event', 0, "{$e['name']} has begun. " . rtrim(html_entity_decode($e['text'], ENT_QUOTES, 'ISO-8859-1'), '.'));
    }
    return '';
}

/** The card for the home page: an event you could collect for or are part of, or your own day. kin_home() has read what it needs: $rows for year_mine(), and the last year whose watch was collected. */
function year_home(array $ir, array $rows, int $watch): string
{
    $a = anniversary_last((int)$ir['signedup']);
    if ($a !== null && $a['at'] > time() - 14 * 86400 && $watch < $a['year']) {
        return "<section class='kin-card'>" . keepsake_svg('anniversary', 40) . '<div><h4>' . ($a['years'] === 1 ? 'A year' : "{$a['years']} years") . " in this town</h4><p>Somebody has left something for you.</p><p class='kin-do'><a class='btn ghost' href='year.php#yours'>See what</a></p></div>"
            . prompt_close('year-off') . '</section>';
    }
    $e = year_mine((int)$ir['userid'], null, $rows);
    if ($e === null || $e['taken']) {
        return '';
    }
    $act = $e['on'] && $e['acted'] !== year_day(time()) ? year_act_of($e['key']) : null;                 // today's thing is still to do
    return "<section class='kin-card'>" . keepsake_svg($e['key'], 40) . "<div><h4>{$e['name']}</h4><p>" . ($e['due'] ? 'You have done enough. Come and collect.' : ($act !== null ? e($act['short']) . ' ' : '') . "{$e['rule']}. On until " . date('j F', $e['to'] - 1) . '.'
        . ($e['share'] > 0 ? " You are {$e['share']}% of the way to a keepsake." : ' There is a keepsake in it.')) . "</p><p class='kin-do'><a class='btn ghost' href='year.php" . ($e['due'] || $act === null ? '' : '#today') . "'>" . ($e['due'] ? 'Collect' : ($act !== null ? 'Go and do it' : 'What to do')) . '</a></p></div>' . prompt_close('year-off') . '</section>';
}

bonus_provide('year_bonus', 'The time of year', 'year.php');
progress_listen('year_progress');
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'year_tick');
