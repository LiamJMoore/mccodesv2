<?php
declare(strict_types=1);

/**
 * LMCodes: what track.php prints. Each function returns HTML and asks the database only for what it shows; nothing here changes
 * anything. The page itself does the acting.
 */

/** Meetings from the one that is on or next: [['slot', 'city', 'starts', 'ground', 'state', 'races' => [...]], ...]. Two queries. */
function track_board(int $now): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_track_meetings` WHERE `starts` > ? ORDER BY `starts` LIMIT 9', [$now - MCC_TRACK_RACES * MCC_TRACK_GAP - 300]) as $m) {
        $out[(int)$m['slot']] = $m + ['races' => []];
    }
    if ($out) {
        foreach ($db->all('SELECT `r`.*, (SELECT COUNT(*) FROM `v4_track_runners` AS `x` WHERE `x`.`race` = `r`.`id`) AS `field` FROM `v4_track_races` AS `r` WHERE `r`.`slot` IN (' . implode(', ', array_fill(0, count($out), '?')) . ') ORDER BY `r`.`off`', array_keys($out)) as $r) {
            $out[(int)$r['slot']]['races'][(int)$r['no']] = $r;
        }
    }
    return array_filter($out, fn (array $m): bool => (bool)$m['races']);
}

/** The next race to go off, or the one that is running. */
function track_next(array $board, int $now): ?array
{
    foreach ($board as $m) {
        foreach ($m['races'] as $r) {
            if ((int)$r['off'] + MCC_TRACK_PAY > $now && $r['state'] !== 'paid') {
                return $r;
            }
        }
    }
    return null;
}

function track_dist_name(int $f): string
{
    return $f === 8 ? 'a mile' : ($f > 8 ? '1 mile ' . ($f - 8) . 'f' : "{$f} furlongs");
}

function track_kind_name(array $r): string
{
    return match ($r['kind']) { 'handicap' => MCC_TRACK_CLASSES[(int)$r['class']][2] . ' handicap', 'plate' => MCC_TRACK_CLASSES[(int)$r['class']][2] . ', level weights', 'maiden' => 'For horses that have never won', 'juvenile' => 'Two-year-olds', default => 'Level weights, three and up' };
}

/** Last places, oldest first, as the paper prints them: 0 for tenth or worse. */
function track_figures(array $form): string
{
    return $form ? implode('', array_map(fn (array $f): string => $f[5] === 1 ? '<b>1</b>' : (string)($f[5] > 9 ? 0 : $f[5]), array_reverse($form))) : '<span>new</span>';
}

/** What the paper has worked out about a horse, once it has run enough: safe HTML. */
function track_likes(array $h): string
{
    if ($h['runs'] < MCC_TRACK_KNOWN) {
        return 'Not seen enough of it to say. ' . track_words()['lines'][$h['line']][1];
    }
    $g = (int)round($h['ground']);
    return 'Best at about ' . track_dist_name((int)round($h['trip'])) . '. ' . ['Wants it rattling firm.', 'Likes good ground.', 'Likes some give in the ground.', 'Likes it soft.', 'The heavier the better.'][$g]
        . ($h['temper'] >= 75 ? ' Has to be blindfolded at the gate.' : ($h['temper'] >= 58 ? ' Gets worked up in a crowd.' : ($h['temper'] <= 22 ? ' Nothing bothers it.' : '')));
}

/** How a horse looks to somebody standing next to it. */
function track_looks(float $fit, float $tired, int $temper): string
{
    return ($fit >= 93 ? 'Fit to burst' : ($fit >= 84 ? 'Fit' : ($fit >= 77 ? 'A bit round' : 'Carrying a winter coat'))) . ', ' . ($tired >= 60 ? 'and dead on its feet' : ($tired >= 32 ? 'and has had a hard week' : ($tired >= 14 ? 'fresh enough' : 'fresh'))) . ($temper >= 70 ? '. Sweating.' : '.');
}

function track_trainer(int $i): array
{
    return track_words()['trainers'][$i];
}

/** Runs and wins in the last few days, by trainer and by jockey, for the paper: [[trainer => [runs, wins]], [jockey => ...]]. One query. */
function track_strikes(int $now): array
{
    global $db;
    $out = [[], []];
    foreach ($db->all("SELECT 0 AS `k`, `x`.`trainer` AS `who`, COUNT(*) AS `n`, SUM(`x`.`official` = 1) AS `w` FROM `v4_track_runners` AS `x` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `x`.`race` WHERE `r`.`state` = 'paid' AND `r`.`off` > ? GROUP BY `x`.`trainer`
                       UNION ALL SELECT 1, `x`.`jockey`, COUNT(*), SUM(`x`.`official` = 1) FROM `v4_track_runners` AS `x` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `x`.`race` WHERE `r`.`state` = 'paid' AND `r`.`off` > ? GROUP BY `x`.`jockey`", [$now - 3 * 86400, $now - 7 * 86400]) as $r) {
        $out[(int)$r['k']][(int)$r['who']] = [(int)$r['n'], (int)$r['w']];
    }
    return $out;
}

function track_strike(array $s, int $i): string
{
    [$n, $w] = $s[$i] ?? [0, 0];
    return $n < 3 ? '' : " <small>{$w} from {$n}</small>";
}

/** The runners of a race with everything the paper needs: [horse => row], in order of number. One query. */
function track_field(int $race): array
{
    global $db;
    $out = $seen = [];
    foreach ($db->all('SELECT `x`.*, `h`.`name`, `h`.`sex`, `h`.`foaled`, `h`.`coat`, `h`.`looks`, `h`.`form`, `h`.`line`, `h`.`mark`, `h`.`runs`, `h`.`wins`, `h`.`trip`, `h`.`ground`, `h`.`temper`, `h`.`style`, `u`.`username`, `p`.`silks` FROM `v4_track_runners` AS `x` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `x`.`horse`
                       LEFT JOIN `users` AS `u` ON `u`.`userid` = `x`.`owner` AND `x`.`owner` > 0 LEFT JOIN `v4_track_people` AS `p` ON `p`.`userid` = `x`.`owner` WHERE `x`.`race` = ? ORDER BY `x`.`no`', [$race]) as $x) {
        $x['form'] = json_decode((string)$x['form'], true) ?: [];
        $x['silk'] = (int)$x['owner'] > 0 ? track_silks((int)$x['owner'], (string)$x['silks']) : track_trainer((int)$x['trainer'])[4];
        foreach (['runs', 'line', 'temper', 'mark'] as $k) {
            $x[$k] = (int)$x[$k];
        }
        // two from one yard wear the same coat and different caps
        $twin = implode(',', $x['silk']);
        $seen[$twin] = ($seen[$twin] ?? -1) + 1;
        $x['silk'][3] = $seen[$twin] === 0 ? $x['silk'][1] : ['#B8413B', '#F1EDE2', '#4C9BC7'][($seen[$twin] - 1) % 3];
        $x['trip'] = (int)$x['trip'] / 10;
        $x['ground'] = (int)$x['ground'] / 10;
        $out[(int)$x['horse']] = $x;
    }
    return $out;
}

/** The last races of a horse, for its page and for the paper. */
function track_form_html(array $form): string
{
    if (!$form) {
        return "<p class='quiet'>It has not run yet. Nobody knows anything, whatever they tell you.</p>";
    }
    $out = "<table class='tk-form'><tr><th>When</th><th>Where</th><th>Trip</th><th>Ground</th><th>Class</th><th>Came</th><th><abbr title='How well it ran, whatever the weight: the higher the better'>Figure</abbr></th></tr>";
    foreach ($form as [$at, $city, $dist, $ground, $class, $pos, $n, $fig, $jockey]) {
        $out .= "<tr><td>" . date('j M', $at) . '</td><td>' . e(track_cities()[$city] ?? 'Elsewhere') . "</td><td>{$dist}f</td><td>" . MCC_TRACK_GOING[$ground] . '</td><td>' . ($class === 0 ? 'Classic' : $class) . '</td><td>' . ($pos === 1 ? '<b>won</b>' : track_nth($pos)) . " of {$n}</td><td><b>{$fig}</b></td></tr>";
    }
    return $out . '</table>';
}

/** One line about a horse: 'Four-year-old bay mare'. */
function track_describe(array $h): string
{
    $n = ['Foal', 'Yearling', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven'];
    return ($h['age'] < 2 ? $n[$h['age']] . ', ' : (isset($n[$h['age']]) ? $n[$h['age']] . '-year-old ' : 'Old ')) . strtolower(MCC_TRACK_COATS[$h['coat']]) . ' ' . ($h['age'] < 2 ? ($h['sex'] === 'f' ? 'filly' : 'colt') : track_sex($h));
}

/** A clock face of what a horse feels like, for its owner. */
function track_bars(array $h): string
{
    return "<div class='tk-bars'><p><span>Fitness</span><span class='bar'><i style='--v:" . (int)$h['fit'] . "%'></i></span><b>" . (int)$h['fit'] . "</b></p><p><span>Tiredness</span><span class='bar'><i style='--v:" . (int)$h['tired'] . '%;--c:' . ($h['tired'] > 55 ? 'var(--bad)' : '#8A8577') . "'></i></span><b>" . (int)$h['tired'] . '</b></p></div>';
}

/** What the trainer says about how much a young horse has left to give. */
function track_more(float $left): string
{
    return $left >= 8 ? 'There is a lot more to come. Gallop it.' : ($left >= 4 ? 'More to come, with work.' : ($left >= 1.5 ? 'Nearly the finished article.' : 'What you see is what there is.'));
}
