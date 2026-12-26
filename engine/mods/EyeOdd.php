<?php
declare(strict_types=1);

/**
 * LMCodes: what is worth looking at in an hour (Eye.php). A number is worth it by how far it is from what it usually is in that city at that time of day, and not by how
 * big it is: forty fights in a city that always has forty are nobody's news. Beside the numbers stand the lines of the public record (v4_power_log) of the last half day,
 * which are worth less the older they are, and which take the place of a number they explain.
 *
 * It is worked out once, when the hour is counted, and kept with it.
 */
const MCC_EYE_FEED = 10;                   // things in the list
const MCC_EYE_BACK = 14;                   // days a number is compared with, at the same hour of each
const MCC_EYE_ODD = 30;                    // a number less unusual than this is not mentioned
/**
 * The numbers looked at: [weight, the least difference that counts for one step, how it compares: 'n' (the number of the hour) or 'day' (what it has changed by in a day),
 * whether everybody may read it, what is said when it is high, when it is low ('' for nothing)]. {n} the number, {usual} what it mostly is, {by} what it changed by, {city}.
 */
const MCC_EYE_MEASURES = [
    'fights' => [1.0, 5, 'n', true, '{n} fights in {city} in one hour. At this time of day it is mostly {usual}.', 'Fights in {city}: only {n}, where {usual} would be usual. Somebody is saving it up.'],
    'hits' => [1.3, 3, 'n', true, 'The wars came to {city}: {n} blows in an hour, and mostly there are {usual}.', ''],
    'moved' => [0.9, 0, 'n', true, '{n} changed hands behind doors in {city}. The usual is {usual}.', ''],
    'opened' => [1.0, 3, 'n', true, '{n} companies opened in {city} within the hour. Mostly it is {usual}.', ''],
    'closed' => [1.2, 2, 'n', true, '{n} companies shut in {city} within the hour. Mostly it is {usual}.', ''],
    'arrived' => [0.9, 5, 'n', true, '{n} people got off in {city}, where {usual} is usual. Nobody says what for.', 'Hardly anybody is going to {city}: {n} got off, and mostly {usual} do.'],
    'folk' => [1.0, 15, 'day', true, '{city} has {by} more people in it than this time yesterday.', '{by} people have gone from {city} since this time yesterday.'],
    'ward' => [1.0, 6, 'day', true, 'The hospital in {city} has {by} more in its beds than this time yesterday: {n}.', 'The hospital in {city} has emptied: {by} fewer than yesterday.'],
    'cells' => [1.0, 6, 'day', true, 'There are {by} more in the cells of {city} than this time yesterday: {n}.', '{by} fewer in the cells of {city} than yesterday. Somebody lost a key.'],
    'sick' => [1.3, 5, 'day', false, '{n} are carrying it in {city}, {by} more than yesterday.', 'It is letting go of {city}: {by} fewer are carrying it than yesterday.'],
    'mood' => [0.8, 12, 'day', true, 'Trade in {city} has picked up a good deal since yesterday.', 'Trade in {city} has gone sour since yesterday.'],
];
const MCC_EYE_ICONS = ['fights' => 'swords', 'hits' => 'flag', 'moved' => 'gold', 'opened' => 'briefcase', 'closed' => 'briefcase', 'arrived' => 'plane', 'folk' => 'users', 'ward' => 'heart', 'cells' => 'lock', 'sick' => 'heart', 'mood' => 'chart', 'hall' => 'hall', 'gang' => 'users', 'firm' => 'briefcase', 'city' => 'map'];

/** The one in the middle. */
function eye_middle(array $n): float
{
    sort($n);
    $k = count($n);
    return $k === 0 ? 0.0 : ($k % 2 ? (float)$n[intdiv($k, 2)] : ($n[intdiv($k, 2) - 1] + $n[intdiv($k, 2)]) / 2);
}

/** How many steps out of the ordinary $x is beside those before it: 0 with too few of them to say. $floor: the least that is a step. Money is compared by how many times as much it is. */
function eye_steps(float $x, array $before, float $floor, bool $money = false): float
{
    if (count($before) < 5) {
        return 0.0;
    }
    if ($money) {
        // and from ten thousand up: in a city where nothing ever moves, a hundred is still a hundred
        [$x, $before, $floor] = [log(1e4 + $x), array_map(fn (int|float $n): float => log(1e4 + $n), $before), 0.5];
    }
    $mid = eye_middle($before);
    $each = eye_middle(array_map(fn (int|float $n): float => abs($n - $mid), $before));
    return ($x - $mid) / max(1.4826 * $each, $money ? 0.0 : sqrt(abs($mid) + 1), $floor);
}

/** What is out of the ordinary in the numbers of an hour: [['kind', 'city', 'odd', 'say', 'open'], ...], and by city how odd the oddest of them is written down. Three queries. */
function eye_odd_numbers(int $hour): array
{
    global $db;
    $rows = [];
    $at = [$hour];
    for ($d = 1; $d <= MCC_EYE_BACK + 1; $d++) {
        $at[] = $hour - 24 * $d;
    }
    $cols = implode('`, `', array_keys(MCC_EYE_MEASURES));
    foreach ($db->all("SELECT `hour`, `city`, `{$cols}` FROM `v4_eye_city` WHERE `hour` IN (" . implode(', ', $at) . ')') as $r) {
        $rows[(int)$r['city']][intdiv($hour - (int)$r['hour'], 24)] = array_map(intval(...), $r);
    }
    if (max([0, ...array_map(count(...), $rows)]) < 6) {                  // a map a few days old has only the last hours to go by
        foreach ($rows as $city => $days) {
            $rows[$city] = [0 => $days[0] ?? null, 'day' => $days[1] ?? null];
        }
        foreach ($db->all("SELECT `hour`, `city`, `{$cols}` FROM `v4_eye_city` WHERE `hour` BETWEEN ? AND ?", [$hour - 24, $hour - 1]) as $r) {
            $rows[(int)$r['city']]['hours'][] = array_map(intval(...), $r);
        }
    }
    $names = city_names();
    $out = $most = [];
    foreach ($rows as $city => $r) {
        $now = $r[0] ?? null;
        if ($now === null || !isset($names[$city])) {
            continue;
        }
        foreach (MCC_EYE_MEASURES as $k => [$weight, $floor, $how, $open, $high, $low]) {
            $x = $now[$k];
            if ($how === 'day') {
                $yesterday = $r[1] ?? $r['day'] ?? null;
                if ($yesterday === null) {
                    continue;
                }
                $by = $x - $yesterday[$k];
                $before = [];
                for ($d = 1; $d <= MCC_EYE_BACK; $d++) {
                    if (isset($r[$d], $r[$d + 1])) {
                        $before[] = $r[$d][$k] - $r[$d + 1][$k];
                    }
                }
                $before = count($before) < 5 ? array_fill(0, 5, 0) : $before;                 // a day ago is known and the days before are not: then no change is what is usual
                $steps = eye_steps((float)$by, $before, max($floor, $k === 'folk' ? $x / 50 : 0));
                $say = $by > 0 ? $high : $low;
                $usual = 0;
                $steps = ($by <=> 0) === ($steps <=> 0) ? $steps : 0.0;                        // that it fell by less than on other days is not something anybody can see
            } else {
                $before = array_column(isset($r['hours']) ? (count($r['hours']) >= 12 ? $r['hours'] : []) : array_slice($r, 1, null, true), $k);
                $steps = eye_steps((float)$x, $before, (float)$floor, $k === 'moved');
                $by = 0;
                $usual = (int)round(eye_middle($before));
                $say = $steps > 0 ? $high : $low;
                $say = isset($r['hours']) ? str_replace('At this time of day it is mostly', 'Over the last day it was mostly', $say) : $say;
            }
            $odd = (int)min(999, round(10 * abs($steps) * $weight));
            if ($odd < MCC_EYE_ODD || $say === '') {
                continue;
            }
            $most[$city] = max($most[$city] ?? 0, $odd);
            $n = fn (int $n): string => $k === 'moved' ? worth_short($n) : number_format(abs($n));
            $out[] = ['kind' => $k, 'city' => $city, 'odd' => $odd, 'open' => $open, 'at' => ($hour + 1) * 3600, 'say' => strtr($say, ['{n}' => $n($x), '{usual}' => $usual === 0 ? 'none' : $n($usual), '{by}' => $n($by), '{city}' => $names[$city]])];
        }
    }
    if ($most) {
        eye_put($hour, array_map(fn (int $odd): array => ['odd' => $odd], $most));
    }
    return $out;
}

/** The lines of the public record up to the end of an hour, as things to look at. One query. */
function eye_odd_lines(int $hour): array
{
    global $db;
    $until = ($hour + 1) * 3600;
    $out = [];
    foreach ($db->all('SELECT `at`, `field`, `kind`, `weight`, `city`, `line` FROM `v4_power_log` FORCE INDEX (`lately`) WHERE `at` >= ? AND `at` < ? AND `weight` >= 2 ORDER BY `at` DESC, `id` DESC LIMIT 200', [$until - 43200, $until]) as $r) {
        $worth = (int)$r['weight'] >= 3 ? 90 : 50;
        $out[] = ['kind' => $r['field'], 'word' => $r['kind'], 'city' => (int)$r['city'], 'odd' => (int)round($worth * 0.5 ** (($until - (int)$r['at']) / 14400)), 'open' => true, 'at' => (int)$r['at'], 'say' => rtrim(str_replace([' ,', ' .'], [',', '.'], (string)preg_replace('/ {2,}/', ' ', resident_plain((string)$r['line']))), '. ') . '.'];
    }
    return $out;
}

/** The numbers a line of the record accounts for. */
const MCC_EYE_WHY = ['war' => ['fights', 'hits', 'ward'], 'won' => ['fights', 'hits'], 'sick' => ['sick', 'ward'], 'flood' => ['folk', 'arrived', 'ward', 'mood'], 'boom' => ['mood', 'opened'], 'slump' => ['mood', 'closed'], 'raid' => ['cells'], 'act' => ['folk', 'arrived', 'ward', 'cells', 'mood', 'fights']];

/** The list, the most unusual first: twice as many as are shown, because everybody sees fewer of them. No more than three of one city and three of one kind. Utf-8, as JSON wants it. */
function eye_odd(int $hour): array
{
    $lines = eye_odd_lines($hour);
    $told = [];
    foreach ($lines as $l) {
        foreach ($l['at'] >= ($hour - 2) * 3600 ? MCC_EYE_WHY[$l['word']] ?? [] : [] as $k) {
            $told[$l['city']][$k] = true;
        }
    }
    $all = array_merge(array_filter(eye_odd_numbers($hour), fn (array $f): bool => !isset($told[$f['city']][$f['kind']])), $lines);
    usort($all, fn (array $a, array $b): int => $b['odd'] <=> $a['odd'] ?: $b['at'] <=> $a['at']);
    $out = $cities = $kinds = [];
    foreach ($all as $f) {
        $kind = $f['kind'] . '/' . ($f['word'] ?? '');
        if (count($out) >= 2 * MCC_EYE_FEED || ($f['city'] > 0 && ($cities[$f['city']] ?? 0) >= 3) || ($kinds[$kind] ?? 0) >= 3 || $f['odd'] < 5) {
            continue;
        }
        $cities[$f['city']] = ($cities[$f['city']] ?? 0) + 1;
        $kinds[$kind] = ($kinds[$kind] ?? 0) + 1;
        $out[] = ['say' => mb_convert_encoding($f['say'], 'UTF-8', 'Windows-1252')] + $f;
    }
    return $out;
}
