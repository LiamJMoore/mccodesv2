<?php
declare(strict_types=1);

/**
 * Percentage bonuses, from wherever they come (skills, crime mastery, an event running in the city).
 *
 * A system that grants bonuses registers once:      bonus_provide(fn (int $userid, string $kind): int => ...);
 * A page that pays something out asks for the sum:   $pay = bonus_apply($pay, $userid, 'crime_pay');
 *
 * so neither needs to know the other exists. The total for each kind is capped, whatever is added later. A provider
 * may also answer with a negative number (a city policy with a downside); the total never falls below the floor.
 */
const MCC_BONUS_FLOOR = -25;
const MCC_BONUS_KINDS = [                  // kind => the most it can ever add up to, in percent
    'crime_success' => 20,                 // added to the chance itself, in points
    'crime_pay' => 100, 'exp_gain' => 100, 'gym_gain' => 75, 'job_pay' => 50, 'heist_pay' => 75,
    'heist_success' => 20,                 // points, as crime_success
    'fight_damage' => 30, 'fight_guard' => 30, 'mug_pay' => 50, 'jail_time' => 60, 'hospital_time' => 60,   // the last two shorten the stay
];
$GLOBALS['mcc_bonus_providers'] ??= [];
$GLOBALS['mcc_bonus_from'] ??= [];             // beside it: [what the player calls it, the page to go to]

/** $from is what a player would call it, and $page where they can see to it: both for edge.php, which lists where every bonus comes from. */
function bonus_provide(callable $provider, string $from = 'Something else', string $page = ''): void
{
    $GLOBALS['mcc_bonus_providers'][] = $provider;
    $GLOBALS['mcc_bonus_from'][array_key_last($GLOBALS['mcc_bonus_providers'])] = [$from, $page];
}

/**
 * What a source reads about one player, in the words it needs for everybody's to be asked together. A fight wants every source for both sides, and one after
 * another that was some thirty questions. A source says what it reads, once, here; it asks for itself alone with beside_row(), and bonus_prime() asks for all of them at once.
 *
 *     beside('family', '`fa`.*, ...', 'LEFT JOIN `v4_families` AS `fa` ON `fa`.`userid` = `w`.`who`', function (int $id, array $r): void { ... });
 *
 * `w`.`who` is the player and `u` their row of users. Every join is a LEFT JOIN on a key, one row at most is used, and no other source has its aliases. {now} is the time.
 * $keep puts the answer (empty columns when there is nothing) where the source looks before it asks. It leaves alone what is known already.
 */
function beside(string $name, string $columns, string $joins, callable $keep): void
{
    $GLOBALS['mcc_beside_sources'][$name] = [$columns, $joins, $keep];
}

/** These sources for these players, read in one query and kept. Returns [userid => [source => row]]. */
function beside_read(array $ids, array $names): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $from = array_intersect_key($GLOBALS['mcc_beside_sources'] ?? [], array_flip($names));
    if (!$ids || !$from) {
        return [];
    }
    $cols = $joins = '';
    foreach ($from as $name => [$c, $j]) {
        $cols .= ", '' AS `:{$name}`, {$c}";          // where the columns of the next one begin: two tables may both have a `level`
        $joins .= " {$j}";
    }
    $r = $db->run(strtr("SELECT `w`.`who`{$cols} FROM (" . implode(' UNION ALL ', array_fill(0, count($ids), 'SELECT ? AS `who`')) . ") AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`who`{$joins}", ['{now}' => (string)time()]), $ids);
    $fields = array_column(mysqli_fetch_fields($r), 'name');
    $out = [];
    foreach (mysqli_fetch_all($r, MYSQLI_NUM) as $row) {
        $id = (int)$row[0];
        if (isset($out[$id])) {
            continue;
        }
        $name = '';
        foreach ($fields as $i => $field) {
            if ($field[0] === ':') {
                $name = substr($field, 1);
            } elseif ($i > 0) {
                $out[$id][$name][$field] = $row[$i];
            }
        }
        foreach ($out[$id] as $name => $got) {
            $from[$name][2]($id, $got);
        }
    }
    mysqli_free_result($r);
    return $out;
}

/** One source for one player, for the source itself. */
function beside_row(string $name, int $userid): array
{
    return beside_read([$userid], [$name])[$userid][$name];
}

/** Before asking for several bonuses, or for those of several players: everything the sources read about each of them, in two queries instead of a dozen for each. */
function bonus_prime(array $ids): void
{
    if ($ids) {
        beside_read($ids, array_keys($GLOBALS['mcc_beside_sources'] ?? []));
        perks_of(0, $ids);                            // the landmarks' are kept there
    }
}

/** Where a bonus comes from: [[what, page, percent], ...], the largest first. Those that give nothing are left out. */
function bonus_parts(int $userid, string $kind): array
{
    $out = [];
    foreach ($GLOBALS['mcc_bonus_providers'] as $i => $p) {
        if (($n = (int)$p($userid, $kind)) !== 0) {
            $out[] = [...($GLOBALS['mcc_bonus_from'][$i] ?? ['Something else', '']), $n];
        }
    }
    usort($out, fn (array $a, array $b): int => $b[2] <=> $a[2]);
    return $out;
}

function bonus_percent(int $userid, string $kind): int
{
    if (!isset(MCC_BONUS_KINDS[$kind])) {
        throw new InvalidArgumentException("Not a kind of bonus: {$kind}");
    }
    $sum = 0;
    foreach ($GLOBALS['mcc_bonus_providers'] as $p) {
        $sum += (int)$p($userid, $kind);
    }
    return max(MCC_BONUS_FLOOR, min(MCC_BONUS_KINDS[$kind], $sum));
}

/** $amount with the player's bonus of that kind added (or, for jail and hospital time, taken off). */
function bonus_apply(int|float $amount, int $userid, string $kind): int|float
{
    $p = bonus_percent($userid, $kind);
    $r = in_array($kind, ['jail_time', 'hospital_time'], true) ? $amount * (100 - $p) / 100 : $amount * (100 + $p) / 100;
    $r = is_int($amount) ? (int)round($r) : $r;
    return $kind === 'exp_gain' && function_exists('pace_apply') ? pace_apply($r, $userid) : $r;       // and what a day can teach (engine/mods/Pace.php)
}
