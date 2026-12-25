<?php
declare(strict_types=1);

/**
 * LMCodes: a day at the races, without anybody having to be there. The sums are in engine/mods/Track.php.
 *
 * track_tick() does whatever has fallen due and books the moment of the next thing in the setting engine_track_due, which every
 * page has already read, so a page with nothing to do asks the database nothing. In turn: a meeting is published (the races and
 * their conditions), its entries close and the runners are named and priced, each race is run after its off, and it is paid when
 * the players watching have seen it. Every one of those is a change of state on a locked row, so however many pages arrive
 * at once each is done once; and each bet is paid in a step of its own, so a page that is cut short leaves the rest to the next.
 *
 * After days with no visitors it carries on from now: meetings nobody had entered are struck out, not run for an empty stand.
 *
 * Locks are always taken in this order: the player, the meeting or race, the horse, the shares.
 */
const MCC_TRACK_TICK = 8;                  // races run by one page, so nobody waits long for the rest of the city

// ---- horses out of nowhere -------------------------------------------------------------------------------------------

/** A name nobody has. */
function track_new_name(): string
{
    global $db;
    static $taken = null;
    $taken ??= array_fill_keys(array_map('strtolower', array_column($db->all('SELECT `name` FROM `v4_track_horses`'), 'name')), true);
    $w = track_words();
    for ($i = 0; ; $i++) {
        $n = random_int(1, 9) === 1 ? $w['whole'][random_int(0, count($w['whole']) - 1)] : $w['first'][random_int(0, count($w['first']) - 1)] . ' ' . $w['second'][random_int(0, count($w['second']) - 1)];
        $n = strlen($n) > 21 ? substr($n, 0, 21) : $n;
        $n .= $i > 60 ? ' ' . random_int(2, 99) : '';
        if (!isset($taken[strtolower($n)])) {
            $taken[strtolower($n)] = true;
            return $n;
        }
    }
}

function track_clamp(float $n, float $lo, float $hi): float
{
    return max($lo, min($hi, $n));
}

/** A foal's nature from its parents: more like them than not, and never a copy. $dam may be null for a mare nobody wrote down. */
function track_nature(array $sire, ?array $dam): array
{
    $line = track_words()['lines'][$sire['line']];
    $mid = fn (string $k, float $usual): float => $dam === null ? ($sire[$k] + $usual) / 2 : ($sire[$k] + $dam[$k]) / 2;
    $near = $dam !== null && ($dam['sire'] === $sire['id'] || ($sire['sire'] > 0 && $sire['sire'] === $dam['sire']) || $dam['id'] === $sire['dam']);      // too close: it shows
    $pot = track_clamp(62 + 0.65 * ($mid('speed', 62) - 62) + $line[5] * 0.6 + track_bell(6.0) - ($near ? 9 : 0), 38, 99);
    $sex = random_int(0, 1) === 0 ? 'f' : (random_int(0, 2) === 0 ? 'g' : 'm');
    $x = random_int(1, 100);
    $coats = array_keys(MCC_TRACK_COATS);
    return ['sex' => $sex, 'line' => $sire['line'], 'sire' => $sire['id'], 'dam' => $dam['id'] ?? 0, 'dam_name' => $dam['name'] ?? '',
        'coat' => $x <= 45 ? $sire['coat'] : ($x <= 88 && $dam !== null ? $dam['coat'] : $coats[random_int(0, 7 + (int)($x > 97) * 2)]), 'looks' => random_int(1, 2000000000),
        'pot' => $pot, 'speed' => max(34, $pot - random_int(50, 110) / 10),
        'trip' => track_clamp($mid('trip', 8.5 + $line[2]) + track_bell(1.2), 5, 14), 'ground' => track_clamp($mid('ground', 1.6 + $line[3]) + track_bell(0.6), 0, 4),
        'temper' => (int)round(track_clamp($mid('temper', 45 + $line[4]) + track_bell(12), 2, 98)), 'style' => ['f', 's', 's', 'h', $sire['style'], $dam['style'] ?? 's'][random_int(0, 5)]];
}

/** A row ready for the table: tenths where the table has tenths. */
function track_store(array $h): array
{
    foreach (['speed', 'pot', 'trip', 'ground', 'fit', 'tired'] as $k) {
        if (isset($h[$k])) {
            $h[$k] = (int)round($h[$k] * 10);
        }
    }
    if (isset($h['form']) && is_array($h['form'])) {
        $h['form'] = json_encode($h['form']);
    }
    unset($h['age'], $h['id']);
    return $h;
}

/** Two stallions to a family, long since finished racing: what the first horses in the city go back to. */
function track_first_studs(int $now): void
{
    global $db;
    foreach (track_words()['lines'] as $i => $l) {
        foreach ([0, 1] as $n) {
            $speed = random_int(800, 930) / 10;
            $runs = random_int(24, 40);
            $db->insert('v4_track_horses', track_store(['name' => $n === 0 ? $l[0] : track_new_name(), 'sex' => 'm', 'line' => $i, 'foaled' => $now - (MCC_TRACK_BREAK + MCC_TRACK_YEAR * random_int(7, 10)) * 86400 - 5, 'trainer' => random_int(0, 11), 'coat' => array_keys(MCC_TRACK_COATS)[random_int(0, 7)],
                'looks' => random_int(1, 2000000000), 'speed' => $speed, 'pot' => $speed, 'trip' => track_clamp(8.5 + $l[2] * 1.3 + track_bell(0.6), 5, 14), 'ground' => track_clamp(1.6 + $l[3] * 1.2 + track_bell(0.3), 0, 4), 'temper' => (int)track_clamp(45 + $l[4] + track_bell(6), 2, 98),
                'style' => ['f', 's', 'h'][random_int(0, 2)], 'at' => $now, 'mark' => (int)round($speed + 4), 'runs' => $runs, 'wins' => random_int(9, 16), 'places' => random_int(5, 8), 'won' => random_int(280, 900) * 1000, 'form' => [], 'state' => 'stud']));
        }
    }
}

/** A house horse of an age, with a past: what it did before anybody was looking, made by the same sums as everything after. */
function track_house_horse(array $studs, int $now, ?int $age = null): array
{
    $age ??= [2, 2, 3, 3, 4, 4, 5, 5, 6, 7][random_int(0, 9)];
    $h = track_nature($studs[array_rand($studs)], null);
    // the trainers have already thrown out the hopeless ones, and the classes need their horses: spread them evenly
    $h['speed'] = track_clamp(random_int(420, 940) / 10 + ($h['pot'] - 62) * 0.25, 40, 97);
    $h['pot'] = min(99, $h['speed'] + ([2 => random_int(30, 110), 3 => random_int(15, 75), 4 => random_int(0, 35)][$age] ?? 0) / 10);
    $h += ['name' => track_new_name(), 'dam_name' => ''];
    $h['dam_name'] = track_words()['first'][random_int(0, 59)] . ' ' . ['Rose', 'Lady', 'Duchess', 'Nurse', 'Bride', 'Actress', 'Sister', 'Queen', 'Typist', 'Contessa'][random_int(0, 9)];
    $h += ['foaled' => $now - (MCC_TRACK_BREAK + MCC_TRACK_YEAR * ($age - 2)) * 86400 - random_int(3600, (MCC_TRACK_YEAR - 1) * 86400), 'trainer' => random_int(0, 11), 'at' => $now, 'fit' => 88, 'tired' => 0, 'mark' => (int)round($h['speed'] - 4 + track_bell(2.5)), 'age' => $age, 'form' => []];
    if ($age === 2 && random_int(0, 1) === 0) {
        return $h;                                  // not out yet
    }
    $cities = array_keys(track_cities());
    $lines = random_int(3, 6);
    $old = $age === 2 ? 0 : random_int(2, 6) * ($age - 2);
    $h['runs'] = $lines + $old;
    $h['wins'] = (int)floor($old * random_int(3, 20) / 100);
    $h['places'] = (int)floor($old * random_int(10, 30) / 100);
    for ($i = $lines; $i > 0; $i--) {
        $r = ['dist' => (int)track_clamp(round($h['trip'] + track_bell(1.6)), 5, 14), 'ground' => [0, 1, 1, 2, 2, 3, 4][random_int(0, 6)], 'class' => track_class_of($h['mark']), 'off' => $now - $i * 86400 - random_int(0, 40000), 'city' => $cities[random_int(0, count($cities) - 1)], 'field' => 8, 'leaders' => random_int(1, 3)];
        $r['dist'] = $r['dist'] > 10 ? ($r['dist'] >= 13 ? 14 : 12) : ($r['dist'] === 9 ? 10 : $r['dist']);
        $j = random_int(0, 13);
        $parts = track_parts($h, $r, $j, $h['style'], 112);
        $fig = array_sum($parts) + MCC_TRACK_LUCK * (-log(-log(track_luck())) - 0.577);
        $place = 1;
        for ($k = 0; $k < 7; $k++) {
            $place += $h['mark'] - 5 + track_bell(4) + MCC_TRACK_LUCK * (-log(-log(track_luck())) - 0.577) > $fig ? 1 : 0;
        }
        $h['wins'] += $place === 1 ? 1 : 0;
        $h['places'] += $place === 2 || $place === 3 ? 1 : 0;
        $h['form'] = track_form($h['form'], [$r['off'], $r['city'], $r['dist'], $r['ground'], $r['class'], $place, 8, (int)round($fig), $j]);
    }
    $h['won'] = (int)(MCC_TRACK_CLASSES[track_class_of($h['mark'])][1] * (0.6 * $h['wins'] + 0.2 * $h['places']));
    $h['last_run'] = $h['form'][0][0];
    return $h;
}

function track_class_of(int $mark): int
{
    foreach ([5, 4, 3, 2] as $c) {
        if ($mark <= MCC_TRACK_CLASSES[$c][0]) {
            return $c;
        }
    }
    return 1;
}

/** Bring the trainers' boxes up to their number. The first visitor to a new game makes the whole racing world, in one go. */
function track_stock(int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $now) {
        $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_track_key' FOR UPDATE");
        $have = (int)$db->value("SELECT COUNT(*) FROM `v4_track_horses` WHERE `owner` = 0 AND `state` = 'in'");
        if ($have >= MCC_TRACK_HOUSE) {
            return;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_track_horses` WHERE `state` = 'stud' AND `owner` = 0") === 0) {
            track_first_studs($now);
        }
        $studs = array_map(fn (array $s): array => track_horse($s, $now), $db->all("SELECT * FROM `v4_track_horses` WHERE `state` = 'stud' AND `owner` = 0"));
        $all = $have === 0;
        $rows = [];
        for ($i = $have; $i < MCC_TRACK_HOUSE; $i++) {
            $h = track_house_horse($studs, $now, $all || random_int(0, 3) === 0 ? null : 2) + ['won' => 0, 'last_run' => 0, 'runs' => 0, 'wins' => 0, 'places' => 0];
            $rows[] = track_store($h);
        }
        foreach (array_chunk($rows, 40) as $some) {
            $cols = array_keys($some[0]);
            $db->run('INSERT INTO `v4_track_horses` (`' . implode('`, `', $cols) . '`) VALUES ' . implode(', ', array_fill(0, count($some), '(' . implode(', ', array_fill(0, count($cols), '?')) . ')')),
                array_merge(...array_map(fn (array $r): array => array_map(fn (string $c) => $r[$c], $cols), $some)));
        }
    });
}

// ---- the card --------------------------------------------------------------------------------------------------------

/** The five races of a meeting: [kind, class, dist, name], worked out from the slot. */
function track_programme(int $slot): array
{
    $w = track_words()['races'];
    $r = art_random($slot * 7 + 3);
    $r(0, 1);
    $name = fn (string $kind, int $n): string => $w[$kind][($slot * 5 + $n * 3 + ($n > 3 ? 1 : 0)) % count($w[$kind])];
    $trips = [5, 6, 6, 7, 8, 8, 10, 10, 12, 14];
    $first = [0 => ['maiden', 5], 3 => ['juvenile', 4]][$slot % 6] ?? ['handicap', $slot % 6 % 2 === 0 ? 5 : 4];
    $feature = [2, 1, 2, 3, 2, 1][($slot + intdiv($slot, 6)) % 6];
    $out = [];
    foreach ([$first, ['handicap', 5], ['handicap', 4], [$slot % 2 ? 'plate' : 'handicap', 3], [$feature === 1 ? 'plate' : ($slot % 4 === 0 ? 'plate' : 'handicap'), $feature]] as $i => [$kind, $class]) {
        $dist = $kind === 'juvenile' ? [5, 6, 7][$r(0, 2)] : $trips[$r(0, 9)];
        $out[$i + 1] = [$kind, $class, $dist, $class === 1 ? $w['top'][($slot + $i) % count($w['top'])] : $name($kind, $i)];
    }
    if (track_slot_starts($slot) + (MCC_TRACK_RACES - 1) * MCC_TRACK_GAP === track_classic_off(track_year(track_slot_starts($slot)))) {
        $out[MCC_TRACK_RACES] = ['classic', 0, MCC_TRACK_CLASSIC_DIST, MCC_TRACK_CLASSIC];
    }
    return $out;
}

/** Publish what is not published yet. */
function track_publish(int $now): void
{
    global $db;
    $from = track_slot_at($now);
    $have = array_map('intval', array_column($db->all('SELECT `slot` FROM `v4_track_meetings` WHERE `slot` >= ?', [$from]), 'slot'));
    for ($s = $from; $s < $from + MCC_TRACK_AHEAD; $s++) {
        $starts = track_slot_starts($s);
        if (in_array($s, $have, true) || $starts <= $now) {
            continue;
        }
        $db->transaction(function () use ($db, $s, $starts) {
            $city = track_slot_city($s);
            if ($db->exec('INSERT IGNORE INTO `v4_track_meetings` (`slot`, `city`, `starts`) VALUES (?, ?, ?)', [$s, $city, $starts]) !== 1) {
                return;
            }
            $all = [];
            foreach (track_programme($s) as $no => [$kind, $class, $dist, $name]) {
                array_push($all, $s, $no, $city, $starts + ($no - 1) * MCC_TRACK_GAP, $kind, $class, $dist, $name, MCC_TRACK_CLASSES[$class][1]);
            }
            $db->run('INSERT INTO `v4_track_races` (`slot`, `no`, `city`, `off`, `kind`, `class`, `dist`, `name`, `purse`) VALUES ' . implode(', ', array_fill(0, intdiv(count($all), 9), '(?, ?, ?, ?, ?, ?, ?, ?, ?)')), $all);
        });
    }
}

/** May this horse run in this race? Null, or why not. $h from track_horse(). */
function track_barred(array $h, array $r): ?string
{
    return match (true) {
        $h['state'] !== 'in' => 'It is not in training.',
        track_age($h['foaled'], (int)$r['off']) >= MCC_TRACK_OLD => 'It is too old to run. ' . MCC_TRACK_OLD . ' is the age to stop.',
        $h['barred'] > (int)$r['off'] => 'The stewards have it off the course until then.',
        $h['mark'] > MCC_TRACK_CLASSES[(int)$r['class']][0] => 'Its mark is ' . $h['mark'] . ', and this is for horses up to ' . MCC_TRACK_CLASSES[(int)$r['class']][0] . '.',
        $r['kind'] === 'maiden' && $h['wins'] > 0 => 'Only for horses that have never won.',
        $r['kind'] === 'juvenile' && track_age($h['foaled'], (int)$r['off']) !== 2 => 'Only for two-year-olds.',
        $r['kind'] === 'classic' && ($h['yr_wins'] < 1 || track_age($h['foaled'], (int)$r['off']) < 3) => 'It takes a win this racing year to get in, and three years of age.',
        default => null,
    };
}

/** What each carries. In a handicap the better horse carries more, a pound a point; otherwise all the same, less four for the fillies. */
function track_weights(string $kind, array $horses): array
{
    if ($kind !== 'handicap') {
        return array_map(fn (array $h): int => $h['sex'] === 'f' ? 122 : 126, $horses);
    }
    $top = max(array_column($horses, 'mark'));
    return array_map(fn (array $h): int => max(112, 140 - ($top - $h['mark'])), $horses);
}

/**
 * Close the entries for a meeting: settle the ground, fill the fields from the trainers' yards, work out what every horse is
 * worth today and chalk up the prices. One change of state, under the meeting's lock.
 */
function track_declare(int $slot, int $now): bool
{
    global $db;
    return (bool)$db->transaction(function () use ($db, $slot, $now): bool {
        $m = $db->row('SELECT * FROM `v4_track_meetings` WHERE `slot` = ? FOR UPDATE', [$slot]);
        if ($m === null || $m['state'] !== 'card') {
            return false;
        }
        $races = $db->all('SELECT * FROM `v4_track_races` WHERE `slot` = ? ORDER BY `no` DESC', [$slot]);          // the best race picks first
        $entries = [];
        foreach ($db->all('SELECT `h`.*, `r`.`race`, `r`.`jockey` AS `rider`, `r`.`orders` FROM `v4_track_runners` AS `r` INNER JOIN `v4_track_races` AS `c` ON `c`.`id` = `r`.`race` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `r`.`horse` WHERE `c`.`slot` = ? ORDER BY `r`.`horse`', [$slot]) as $e) {
            $entries[(int)$e['race']][] = $e;
        }
        if (!$entries && (int)$m['starts'] < $now - MCC_TRACK_SLOT) {
            $db->exec('DELETE FROM `v4_track_races` WHERE `slot` = ?', [$slot]);          // nobody was here and nobody was coming
            $db->exec('DELETE FROM `v4_track_meetings` WHERE `slot` = ?', [$slot]);
            return true;
        }
        $city = (int)$m['city'];
        $ground = track_ground($slot, $city);
        $free = [];
        foreach ($db->all("SELECT * FROM `v4_track_horses` WHERE `owner` = 0 AND `state` = 'in' AND `entered` = 0 AND `lot` = 0 AND `last_run` < ?", [(int)$m['starts'] - 39600]) as $h) {
            $h = track_horse($h, (int)$m['starts']);
            if ($h['age'] < MCC_TRACK_OLD) {
                $h['fit'] = 80 + 20 * track_dice("fit {$h['id']} {$slot}");                      // the trainers do their own work
                $h['tired'] = min($h['tired'], 40.0);
                $free[$h['id']] = $h;
            }
        }
        $rows = $gone = [];
        foreach ($races as $r) {
            $r['ground'] = $ground;
            $field = [];
            foreach ($entries[(int)$r['id']] ?? [] as $e) {
                $field[] = track_horse($e, (int)$r['off']) + ['mine' => true];
            }
            $want = max(MCC_TRACK_FIELD - count($field), 6);
            $cap = MCC_TRACK_CLASSES[(int)$r['class']][0];
            $pick = [];
            foreach ($free as $id => $h) {
                if (track_barred($h, $r) !== null) {
                    continue;
                }
                // a trainer looks for a race the horse can win: its class, its trip, and not the wrong ground if it can be helped
                $low = $r['class'] === 0 ? 0 : max(0, ($cap === 999 ? 98 : $cap) - 9 - $h['mark']);
                $pick[$id] = track_trip_cost($h['trip'], (int)$r['dist']) * 1.3 + track_ground_cost($h['ground'], $ground) * 0.35 + $low * 0.9 - ($r['class'] <= 1 ? $h['mark'] * 0.5 : 0) + 7 * track_luck();
            }
            asort($pick);
            foreach (array_slice(array_keys($pick), 0, $want) as $id) {
                $field[] = $free[$id];
                unset($free[$id]);
                $gone[] = $id;
            }
            if (count($field) < 2) {
                foreach ($field as $h) {                             // nothing to run against: the entry is let go
                    $db->exec('UPDATE `v4_track_horses` SET `entered` = 0 WHERE `id` = ?', [$h['id']]);
                }
                $db->exec('DELETE FROM `v4_track_runners` WHERE `race` = ?', [$r['id']]);
                $db->exec('DELETE FROM `v4_track_races` WHERE `id` = ?', [$r['id']]);
                continue;
            }
            array_push($rows, ...track_line_up($r, $field));
        }
        if ($gone) {
            sort($gone);
            // `entered` for house horses only says that they are busy; the race is found through the runners
            $db->run('UPDATE `v4_track_horses` SET `entered` = 1 WHERE `id` IN (' . implode(', ', array_fill(0, count($gone), '?')) . ')', $gone);
        }
        foreach (array_chunk($rows, 25) as $some) {
            $cols = array_keys($some[0]);
            $db->run('REPLACE INTO `v4_track_runners` (`' . implode('`, `', $cols) . '`) VALUES ' . implode(', ', array_fill(0, count($some), '(' . implode(', ', array_fill(0, count($cols), '?')) . ')')), array_merge(...array_map('array_values', $some)));
        }
        $db->exec("UPDATE `v4_track_races` SET `ground` = ?, `state` = 'open' WHERE `slot` = ?", [$ground, $slot]);
        $db->exec("UPDATE `v4_track_meetings` SET `ground` = ?, `state` = 'open' WHERE `slot` = ?", [$ground, $slot]);
        return true;
    });
}

/** The rows for v4_track_runners of one race: numbers, riders, weights, scores, chances and prices. */
function track_line_up(array $r, array $field): array
{
    $n = count($field);
    $weights = track_weights((string)$r['kind'], $field);
    // the owners' riders are booked; the rest are shared out, the better ones mostly to the better horses
    $riders = array_keys(track_words()['jockeys']);
    foreach ($field as $h) {
        if (isset($h['mine'])) {
            $riders = array_values(array_diff($riders, [(int)$h['rider']]));
        }
    }
    usort($riders, fn (int $a, int $b): int => track_words()['jockeys'][$b][1] <=> track_words()['jockeys'][$a][1]);
    foreach ($riders as $i => $x) {
        $order[$x] = $i + 6 * track_luck();
    }
    asort($order);
    $riders = array_keys($order);
    $by = array_keys($field);
    usort($by, fn (int $a, int $b): int => $field[$b]['mark'] <=> $field[$a]['mark']);
    foreach ($by as $i) {
        $field[$i] += ['rider' => 0, 'orders' => $field[$i]['style']];
        if (!isset($field[$i]['mine'])) {
            $field[$i]['rider'] = array_shift($riders);
        }
    }
    $r['field'] = $n;
    $r['leaders'] = count(array_filter($field, fn (array $h): bool => $h['orders'] === 'f'));
    $score = $say = [];
    foreach ($field as $i => $h) {
        $parts = track_parts($h, $r, (int)$h['rider'], (string)$h['orders'], $weights[$i]);
        $score[$i] = array_sum($parts);
        $say[$i] = track_opinion($parts) + track_bell(MCC_TRACK_VAGUE);
    }
    $p = track_chances($score);
    $q = track_chances($say);
    $k = track_places($n);
    $pp = track_place_chances($p, $k);
    $qp = track_place_chances($q, $k);
    $nos = range(1, $n);
    $draw = array_map(fn (): float => track_luck(), $nos);
    array_multisort($draw, $nos);
    $out = [];
    foreach ($field as $i => $h) {
        $out[] = ['race' => (int)$r['id'], 'horse' => $h['id'], 'no' => $nos[$i], 'owner' => $h['owner'], 'trainer' => $h['trainer'], 'jockey' => (int)$h['rider'], 'orders' => (string)$h['orders'], 'weight' => $weights[$i],
            'score' => (int)round($score[$i] * 1000), 'p' => (int)round($p[$i] * 1e6), 'q' => (int)round($q[$i] * 1e6), 'win' => track_price($p[$i], $q[$i], 'win'), 'place' => track_price($pp[$i], $qp[$i], 'place'),
            'look' => (int)$h['fit'] . ',' . (int)$h['tired'] . ',' . $h['temper']];
    }
    return $out;
}

// ---- the race --------------------------------------------------------------------------------------------------------

/** The order they come home: [horse => performance], best first. The one place where luck comes into it. */
function track_simulate(array $scores): array
{
    foreach ($scores as $id => $s) {
        $scores[$id] = $s - MCC_TRACK_LUCK * log(-log(track_luck()));
    }
    arsort($scores);
    return $scores;
}

/** Run a race whose time has come. Nothing about its result exists before this. */
function track_run(int $id, int $now): bool
{
    global $db;
    return (bool)$db->transaction(function () use ($db, $id, $now): bool {
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($r === null || $r['state'] !== 'open' || (int)$r['off'] > $now) {
            return false;
        }
        $run = $db->all('SELECT * FROM `v4_track_runners` WHERE `race` = ? ORDER BY `horse` FOR UPDATE', [$id]);
        $run = array_column($run, null, 'horse');
        $horses = array_column($db->all('SELECT * FROM `v4_track_horses` WHERE `id` IN (' . implode(', ', array_fill(0, count($run), '?')) . ') ORDER BY `id` FOR UPDATE', array_keys($run)), null, 'id');
        $home = track_simulate(array_map(fn (array $x): float => ((int)$x['score'] + (int)$x['fix']) / 1000, $run));
        $best = reset($home);
        [$out, $note] = track_inquiry($r, $run, array_keys($home));               // [horses disqualified, what is said]
        $n = count($home);
        $year = track_year((int)$r['off']);
        $pos = $official = 0;
        $last = -1;
        foreach (array_keys($home) as $k) {
            $official += in_array($k, $out, true) ? 0 : 1;
            $place[$k] = in_array($k, $out, true) ? 0 : $official;
        }
        foreach ($home as $k => $perf) {
            $pos++;
            $last = $behind = min(65000, max($last + 1, (int)round(($best - $perf) * 4.2 * sqrt((int)$r['dist'] / 8))));       // tenths of a length
            $fig = (int)round($perf - MCC_TRACK_LUCK * 0.577 + 0.42 * ((int)$run[$k]['weight'] - 112));
            $at = $place[$k] === 0 ? $n : $place[$k];
            $db->exec('UPDATE `v4_track_runners` SET `pos` = ?, `official` = ?, `behind` = ?, `fig` = ? WHERE `race` = ? AND `horse` = ?', [$pos, $at, $behind, $fig, $id, $k]);
            $h = track_horse($horses[$k], (int)$r['off']);
            $purse = $at <= 3 && $place[$k] > 0 ? intdiv((int)$r['purse'] * MCC_TRACK_SPLIT[$at - 1], 100) : 0;
            $won = $at === 1 && $place[$k] > 0 ? 1 : 0;
            $mark = (int)track_clamp(round($h['mark'] + track_clamp(($fig - $h['mark']) * 0.2, -3, 4) + $won), 30, 120);
            $form = track_form($h['form'], [(int)$r['off'], (int)$r['city'], (int)$r['dist'], (int)$r['ground'], (int)$r['class'], $at, $n, $fig, (int)$run[$k]['jockey']]);
            $db->exec('UPDATE `v4_track_horses` SET `runs` = `runs` + 1, `wins` = `wins` + ?, `places` = `places` + ?, `won` = `won` + ?, `yr` = ?, `yr_wins` = ?, `yr_won` = ?, `mark` = ?, `form` = ?, `fit` = ?, `tired` = ?, `at` = ?, `last_run` = ? WHERE `id` = ?',
                [$won, $at === 2 || $at === 3 ? 1 : 0, $purse, $year, $h['yr_wins'] + $won, $h['yr_won'] + $purse, $mark, json_encode($form), (int)round(min(100, $h['fit'] + 4) * 10), (int)round(min(100, $h['tired'] + 34) * 10), max((int)$r['off'], $h['at']), (int)$r['off'], $k]);
        }
        $db->exec("UPDATE `v4_track_races` SET `state` = 'run', `note` = ? WHERE `id` = ?", [$note, $id]);
        return true;
    });
}

/** Pay a race's prizes and put its winner in the book, once, when the players have watched it. */
function track_pay(int $id): bool
{
    global $db;
    $tell = [];
    $done = (bool)$db->transaction(function () use ($db, $id, &$tell): bool {
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($r === null || $r['state'] !== 'run') {
            return false;
        }
        $db->exec("UPDATE `v4_track_races` SET `state` = 'paid' WHERE `id` = ?", [$id]);
        $db->exec('UPDATE `v4_track_horses` SET `entered` = 0 WHERE `id` IN (SELECT `horse` FROM `v4_track_runners` WHERE `race` = ?)', [$id]);      // only now can a tenth of it change hands
        $run = $db->all('SELECT `r`.*, `h`.`name`, `h`.`owed`, `h`.`owner` AS `now`, `h`.`wins` FROM `v4_track_runners` AS `r` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `r`.`horse` WHERE `r`.`race` = ? ORDER BY `r`.`horse` FOR UPDATE', [$id]);
        $shares = [];
        foreach ($db->all('SELECT `s`.* FROM `v4_track_shares` AS `s` INNER JOIN `v4_track_runners` AS `r` ON `r`.`horse` = `s`.`horse` WHERE `r`.`race` = ? AND `s`.`n` > 0 ORDER BY `s`.`horse`, `s`.`userid` FOR UPDATE', [$id]) as $s) {
            $shares[(int)$s['horse']][] = $s;
        }
        $won = null;
        foreach ($run as $x) {
            $at = (int)$x['official'];
            $purse = $at <= 3 && track_kept($x) ? intdiv((int)$r['purse'] * MCC_TRACK_SPLIT[$at - 1], 100) : 0;
            if ($at === 1 && track_kept($x)) {
                $won = $x;
            }
            $all = $shares[(int)$x['horse']] ?? [];
            if (!$all) {
                continue;
            }
            // what the horse has cost whoever runs it comes back to them first. A trainer keeps a fifth for feed and straw instead
            $back = (int)$x['now'] > 0 ? min((int)$x['owed'], $purse) : 0;
            $split = (int)$x['now'] > 0 ? $purse - $back : intdiv($purse * (100 - MCC_TRACK_KEEP), 100);
            if ($back > 0) {
                $db->exec('UPDATE `v4_track_horses` SET `owed` = `owed` - ? WHERE `id` = ?', [$back, $x['horse']]);
            }
            foreach ($all as $s) {
                $due = intdiv($split * (int)$s['n'], 10) + ((int)$s['userid'] === (int)$x['now'] ? $back : 0);
                if ($due > 0) {
                    $db->exec('UPDATE `v4_track_shares` SET `due` = `due` + ? WHERE `horse` = ? AND `userid` = ?', [$due, $x['horse'], $s['userid']]);
                }
                $tell[] = [(int)$s['userid'], $x, $due, (int)$s['userid'] === (int)$x['now']];
            }
        }
        if ($won !== null && (int)$r['class'] <= 1) {
            $db->run('INSERT IGNORE INTO `v4_track_cups` (`race`, `horse`, `owner`, `jockey`, `name`, `class`, `city`, `yr`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$id, $won['horse'], $won['now'], $won['jockey'], $r['name'], $r['class'], $r['city'], track_year((int)$r['off']), $r['off']]);
        }
        $tell[] = [0, $won, $r, false];
        return true;
    });
    if (!$done) {
        return false;
    }
    [, $won, $r] = array_pop($tell);
    foreach ($tell as [$user, $x, $due, $runs_it]) {
        $at = (int)$x['official'];
        if ($runs_it || $due > 0) {
            event_add($user, "<a href='track.php?t=race&amp;r={$id}'>" . e($x['name']) . '</a> ' . ($at === 1 ? 'won the ' : 'was ' . track_nth($at) . ' in the ') . $r['name'] . ($due > 0 ? '. Your part of the prize is ' . money_formatter($due) . ', waiting at the stable.' : '.'));
        }
        if ($runs_it && $at === 1) {
            progress_add($user, 'horses_won');
        }
    }
    if ($won !== null) {
        $text = fn (string $s): string => html_entity_decode($s, ENT_QUOTES, 'ISO-8859-1');
        if ((int)$r['class'] === 0) {
            wire_post('event', (int)$won['now'], ((int)$won['now'] > 0 ? 'owns the winner of ' : 'Owned by nobody you know, ') . ((int)$won['now'] > 0 ? MCC_TRACK_CLASSIC . ": {$won['name']}, " . track_words()['jockeys'][(int)$won['jockey']][0] . ' up' : "{$won['name']} has won " . MCC_TRACK_CLASSIC . ' under ' . track_words()['jockeys'][(int)$won['jockey']][0]), (int)$r['city']);
        } elseif ((int)$won['now'] > 0 && (int)$r['class'] <= 2) {
            wire_post('money', (int)$won['now'], 'won the ' . $text($r['name']) . ' at ' . city_name((int)$r['city']) . " with {$won['name']}", (int)$r['city']);
        }
    }
    return true;
}

/** Did the stewards leave this runner its place? A disqualified horse is given the last one, and past the post it was not. */
function track_kept(array $x): bool
{
    return (int)$x['official'] <= (int)$x['pos'];
}

function track_nth(int $n): string
{
    return $n . (['th', 'st', 'nd', 'rd'][$n % 10 > 3 || intdiv($n, 10) === 1 ? 0 : $n % 10]);
}

// ---- once a day ------------------------------------------------------------------------------------------------------

function track_new_day(int $now): void
{
    global $db;
    $today = date('Y-m-d', $now);
    $was = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_track_day'", [], '');
    if ($was === $today || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_track_day' AND `conf_value` = ?", [$today, $was]) !== 1) {
        return;
    }
    // the trainers' old horses go: the great ones to stud, the rest to a field. Anybody with a tenth is paid what it is worth
    $old = $now - (MCC_TRACK_BREAK + (MCC_TRACK_OLD - 2) * MCC_TRACK_YEAR) * 86400;
    foreach ($db->all("SELECT `id`, `sex`, `wins`, `mark` FROM `v4_track_horses` WHERE `owner` = 0 AND `state` = 'in' AND `entered` = 0 AND `foaled` <= ? LIMIT 40", [$old]) as $h) {
        track_pension((int)$h['id'], $h['sex'] === 'm' && (int)$h['wins'] >= 8 && (int)$h['mark'] >= 84 ? 'stud' : 'gone', $now);
    }
    $extra = $db->all("SELECT `id` FROM `v4_track_horses` WHERE `owner` = 0 AND `state` = 'stud' ORDER BY `foaled` DESC LIMIT 100 OFFSET 14");
    foreach ($extra as $h) {
        $db->exec("UPDATE `v4_track_horses` SET `state` = 'gone' WHERE `id` = ?", [$h['id']]);
    }
    track_stock($now);
    track_lots($now);
    // a stable that came to nothing takes no room; one that won something, or left somebody behind, is remembered
    $db->exec("DELETE `h` FROM `v4_track_horses` AS `h` LEFT JOIN `v4_track_cups` AS `c` ON `c`.`horse` = `h`.`id` LEFT JOIN `v4_track_horses` AS `f` ON `f`.`sire` = `h`.`id` OR `f`.`dam` = `h`.`id` LEFT JOIN `v4_track_shares` AS `s` ON `s`.`horse` = `h`.`id` AND `s`.`due` > 0
               WHERE `h`.`state` = 'gone' AND `h`.`last_run` < ? AND `c`.`id` IS NULL AND `f`.`id` IS NULL AND `s`.`horse` IS NULL", [$now - 21 * 86400]);
    $cut = $now - 21 * 86400;
    $db->exec("DELETE `x` FROM `v4_track_runners` AS `x` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `x`.`race` WHERE `r`.`state` = 'paid' AND `r`.`off` < ?", [$cut]);
    $db->exec("DELETE FROM `v4_track_races` WHERE `state` = 'paid' AND `off` < ?", [$cut]);
    $db->exec('DELETE FROM `v4_track_meetings` WHERE `starts` < ?', [$cut]);
    $db->exec("DELETE FROM `v4_track_bets` WHERE `state` <> 'open' AND `at` < ?", [$cut]);
    $db->exec("DELETE FROM `v4_track_plots` WHERE `at` < ?", [$cut - MCC_TRACK_YEAR * 86400]);
}

/** Put down in the sales ring what is for sale today: eight of the trainers' own, across the classes. */
function track_lots(int $now): void
{
    global $db;
    $day = (int)date('Ymd', $now);
    $db->transaction(function () use ($db, $day, $now) {
        $db->exec("UPDATE `v4_track_horses` SET `lot` = 0 WHERE `lot` > 0 AND `lot` <> ? AND `owner` = 0", [$day]);
        $all = $db->all("SELECT `h`.`id`, `h`.`mark` FROM `v4_track_horses` AS `h` WHERE `h`.`owner` = 0 AND `h`.`state` = 'in' AND `h`.`entered` = 0 AND `h`.`lot` = 0 AND `h`.`foaled` > ? AND NOT EXISTS (SELECT 1 FROM `v4_track_shares` AS `s` WHERE `s`.`horse` = `h`.`id` AND `s`.`n` > 0) ORDER BY `h`.`id`",
            [$now - (MCC_TRACK_BREAK + 4 * MCC_TRACK_YEAR) * 86400]);
        shuffle($all);
        $room = [5 => 3, 4 => 2, 3 => 1, 2 => 1, 1 => 1];
        foreach ($all as $h) {
            $c = track_class_of((int)$h['mark']);
            if ($room[$c]-- > 0) {
                $db->exec('UPDATE `v4_track_horses` SET `lot` = ? WHERE `id` = ? AND `owner` = 0 AND `entered` = 0', [$day, $h['id']]);
            }
        }
    });
}

// ---- the clock -------------------------------------------------------------------------------------------------------

/**
 * Whatever is due. One page takes the job, by moving the time in the setting, and books another try a minute on in case it is
 * cut short. The setting stays at 0 until somebody opens the races for the
 * first time; that visit makes the horses.
 */
function track_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_track_due'", [], '');
    if ($due === '' || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_track_due' AND `conf_value` = ?", [(string)($now + 60), $due]) !== 1) {
        return false;
    }
    if ((int)$due === 0) {
        track_stock($now);
    }
    track_new_day($now);
    track_publish($now);
    foreach ($db->all("SELECT `slot` FROM `v4_track_meetings` WHERE `state` = 'card' AND `starts` <= ? ORDER BY `starts` LIMIT 6", [$now + MCC_TRACK_OPEN]) as $m) {
        track_declare((int)$m['slot'], $now);
    }
    foreach ($db->all("SELECT `id` FROM `v4_track_races` WHERE `state` = 'open' AND `off` <= ? ORDER BY `off` LIMIT " . MCC_TRACK_TICK, [$now]) as $r) {
        track_run((int)$r['id'], $now);
    }
    foreach ($db->all("SELECT `id` FROM `v4_track_races` WHERE `state` = 'run' AND `off` <= ? ORDER BY `off` LIMIT 40", [$now - MCC_TRACK_PAY]) as $r) {
        track_pay((int)$r['id']);
    }
    track_settle_bets();
    track_punish();
    track_foals($now);
    track_talk($now);
    $next = $db->row("SELECT (SELECT MIN(`starts`) - ? FROM `v4_track_meetings` WHERE `state` = 'card') AS `a`, (SELECT MIN(`off`) FROM `v4_track_races` WHERE `state` = 'open') AS `b`, (SELECT MIN(`off`) + ? FROM `v4_track_races` WHERE `state` = 'run') AS `c`", [MCC_TRACK_OPEN, MCC_TRACK_PAY]);
    $next = max($now + 1, min([strtotime('tomorrow', $now), ...array_values(array_map('intval', array_filter($next, fn ($v): bool => $v !== null)))]));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_track_due'", [(string)$next]);
    $set['engine_track_due'] = (string)$next;
    return true;
}

/** The Classic, as the city hears of it: a week before, the day before, and when the runners are known. Each once. */
function track_talk(int $now): void
{
    global $db;
    $off = track_classic_off(track_year($now));
    $left = $off - $now;
    $n = track_year_name(track_year($now));
    $say = match (true) {
        $left <= 0 || $left > 7 * 86400 => null,
        $left <= MCC_TRACK_OPEN => ['c', 'The field is set for the ' . $n . ' ' . MCC_TRACK_CLASSIC . '. Off at ' . date('H:i', $off) . ', and the whole city has an opinion.'],
        $left <= 86400 => ['b', 'Tomorrow, or sooner: the ' . $n . ' ' . MCC_TRACK_CLASSIC . '. Barbers are taking bets on it.'],
        default => ['a', 'A week to the ' . $n . ' ' . MCC_TRACK_CLASSIC . '. Any horse of three or more with a win this racing year can enter.'],
    };
    if ($say === null) {
        return;
    }
    $mark = track_year($now) . $say[0];
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_track_said' AND `conf_value` <> ?", [$mark, $mark]) >= 1) {
        wire_post('event', 0, $say[1]);
    }
}

/** Hangs on the skyline's list, which every page asks: nearly always one comparison. It never says anything, so nothing behind it is kept waiting. */
function track_clock(array $ir): string
{
    global $set;
    $due = (int)($set['engine_track_due'] ?? 0);
    if ($due > 0 && time() >= $due && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'track.php') {
        track_tick();
    }
    return '';
}

/** In the last hours before the Classic the skyline says so. */
function track_scene(array $ir): string
{
    global $set;
    $left = track_classic_off(track_year()) - time();
    return (int)($set['engine_track_due'] ?? 0) > 0 && $left > 0 && $left <= MCC_TRACK_OPEN ? "<a href='track.php'>" . MCC_TRACK_CLASSIC . '</a> is run at ' . date('H:i', time() + $left) : '';
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'track_clock');
$GLOBALS['mcc_scene_notes'][] = 'track_scene';
