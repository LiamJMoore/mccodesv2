<?php
declare(strict_types=1);

/**
 * LMCodes: what the stats of the gym are good for, and the training diary.
 *
 * A stat helps by how it compares with what is usual at your level, and three rules say how: the crimes' (caper_stats(), two stats to a trade), the
 * streets' (streets_skill(), for everything in MCC_GYM_BY_STREET) and a fight's (against whoever is in front of you). What the page says is worked out
 * with those same functions and lists, so it cannot come to disagree with them; tests/v4/up_build.py holds MCC_GYM_BY_STREET against the books.
 *
 * The diary is a row for each week in which somebody trained (v4_gym_weeks), written in the transaction that trains. Weeks begin on Monday.
 */
/** Where streets_skill() is asked about each stat, in words. */
const MCC_GYM_BY_STREET = [
    'strength' => ['walks in the streets', 'police chases', 'the port', 'rare weather', 'cab fares', 'leaning on a witness', 'the boxing ring'],
    'agility' => ['walks in the streets', 'police chases', 'the port', 'rare weather', 'cab fares', 'laying a false trail', 'the boxing ring'],
    'guard' => ['walks in the streets', 'police chases', 'the port', 'rare weather', 'cornering somebody on the run', 'the boxing ring'],
    'labour' => ['walks in the streets', 'police chases', 'the port', 'lasting the rounds in the ring'],
];
const MCC_GYM_IN_A_FIGHT = ['strength' => 'How hard you hit.', 'agility' => 'How often you hit, and how often they do not.', 'guard' => 'How little it hurts when they do.', 'labour' => 'Nothing at all.'];
/** From this many times the usual on: what to call it, and whether that is good (1), bad (-1) or neither. */
const MCC_GYM_STANDS = [['0', 'Far behind', -1], ['0.4', 'Behind', -1], ['0.8', 'About usual', 0], ['1.25', 'Ahead', 1], ['2.5', 'Far ahead', 1]];
const MCC_GYM_DIARY = 12;                  // weeks on the page

/** How a stat compares with what players of that level usually have, as the crimes measure it: ['times', 'word', 'good', 'at' => 0 to 100 along a line whose middle is the usual]. */
function stat_stands(string $stat, float $has, int $level): array
{
    $times = $has / caper_usual($stat, $level);
    $is = MCC_GYM_STANDS[0];
    foreach (MCC_GYM_STANDS as $s) {
        $is = $times >= (float)$s[0] ? $s : $is;
    }
    return ['times' => $times, 'word' => $is[1], 'good' => $is[2], 'at' => (int)round(max(3, min(97, 50 + 47 * log10(max(.001, $times)))))];
}

/** What a stat has to come to before $points says more than it does now, or null at the top of the scale. $usual is what the rule compares it with. */
function stat_next(float $has, float $usual, callable $points): ?float
{
    $now = $points($has);
    $step = (int)round(12 * log10(max(1.0, $has) / $usual));
    for ($p = max(-8, $step); $p < 12; $p++) {
        $need = $usual * 10 ** (($p + 0.5) / 12) * 1.000001;
        if ($need > $has && $points($need) > $now) {
            return $need;
        }
    }
    return null;
}

/**
 * Everything one stat does for a player now: ['crimes' => [[trade, points, the other stat], ...], 'streets' => points, 'next' => [[what for, stat needed], ...] nearest first].
 * $me has the five stats and level.
 */
function stat_does(string $stat, array $me): array
{
    $level = (int)$me['level'];
    $has = (float)$me[$stat];
    $out = ['crimes' => [], 'streets' => streets_skill($has, $level), 'next' => []];
    foreach (MCC_CAPER_TRADES as $key => $t) {
        if ($t['lead'] !== $stat && $t['and'] !== $stat) {
            continue;
        }
        $out['crimes'][] = [$t['name'], caper_stats($key, $me), $t['lead'] === $stat ? $t['and'] : $t['lead']];
        $need = stat_next($has, caper_usual($stat, $level), fn (float $n): int => caper_stats($key, [$stat => $n] + $me));
        if ($need !== null) {
            $out['next'][] = [lcfirst($t['name']), $need];
        }
    }
    $need = stat_next($has, 10 * max(1, $level) ** 1.5, fn (float $n): int => streets_skill($n, $level));
    if ($need !== null) {
        $out['next'][] = ['street work', $need];
    }
    usort($out['next'], fn (array $a, array $b): int => $a[1] <=> $b[1]);
    return $out;
}

/** What else asks for a stat, from the lists of the pages that do: lines ready to show. */
function stat_else(string $stat): array
{
    $and = fn (array $x): string => count($x) > 1 ? implode(', ', array_slice($x, 0, -1)) . ' and ' . end($x) : (string)reset($x);
    $work = array_column(array_filter(MCC_CAREERS, fn (array $c): bool => in_array($stat, $c['stats'], true)), 'name');
    $role = array_column(array_filter(MCC_HEIST_ROLES, fn (array $r): bool => $r['stat'] === $stat), 'name');
    $in = array_column(array_filter(MCC_BREAK_WAYS, fn (array $w): bool => $w[2] === $stat), 0);
    return array_filter([
        'In a fight' => MCC_GYM_IN_A_FIGHT[$stat],
        'At work' => ($work ? ucfirst(strtolower($and($work))) . (count($work) > 1 ? ' suit' : ' suits') . ' it.' : '') . (in_array($stat, array_column(MCC_JOB_NEEDS, 0), true) ? ' Better posts ask for a set amount.' : ''),
        'On a heist' => $role ? 'The ' . strtolower($and($role)) . ' needs it.' : '',
        'Breaking in' => $in ? $and($in) . '.' : '',
    ]);
}

/** "+3", "-2" or "0", with a proper minus and a class that says which way it pulls. */
function stat_points(int $n): string
{
    return "<b class='" . ($n > 0 ? 'up' : ($n < 0 ? 'down' : 'none')) . "'>" . ($n > 0 ? "+{$n}" : ($n < 0 ? '&minus;' . abs($n) : '0')) . '</b>';
}

/** The page of the book for one stat. $gain is what a session adds to it now, on average. */
function stat_page(string $stat, array $me, float $gain, int $maxenergy): string
{
    $is = stat_stands($stat, (float)$me[$stat], (int)$me['level']);
    $does = stat_does($stat, $me);
    $list = '';
    foreach ($does['crimes'] as [$name, $points, $other]) {
        $list .= "<li><span>{$name}<small>with " . ($other === 'IQ' ? 'IQ' : $other) . '</small></span>' . stat_points($points) . '</li>';
    }
    $else = '';
    foreach (stat_else($stat) as $where => $what) {
        $else .= "<div><dt>{$where}</dt><dd>{$what}</dd></div>";
    }
    $next = 'It has done all it can for you at this level.';
    if ($does['next']) {
        [$for, $need] = $does['next'][0];
        $n = (int)max(1, ceil(($need - (float)$me[$stat]) / max(.01, $gain)));
        $bars = (int)ceil($n / max(1, $maxenergy));
        $next = 'One more point for <b>' . $for . '</b> at ' . number_format(ceil($need)) . '. That is about ' . number_format($n) . ($n === 1 ? ' session' : ' sessions') . ($bars > 1 ? ', or ' . number_format($bars) . ' full bars of energy,' : '') . ' at what one is worth now.';
    }
    return "<div class='stands'><p><b>{$is['word']}</b> for level {$me['level']}. You have " . stat_text((float)$me[$stat]) . ', and ' . number_format(round(caper_usual($stat, (int)$me['level']))) . " is usual.</p>" . stat_line($is) . '</div>'
        . "<p class='next-point'>{$next}</p><div class='does-two'><div><h5>Crimes</h5><p>Points in 100 on the chance, now.</p><ul>{$list}</ul></div>"
        . '<div><h5>Everything else</h5><ul><li><span>Street work<small>' . implode(', ', MCC_GYM_BY_STREET[$stat]) . '</small></span>' . stat_points($does['streets']) . "</li></ul><dl>{$else}</dl></div></div>";
}

/** A line with the usual in the middle of it and you somewhere along. */
function stat_line(array $is): string
{
    return "<span class='stat-line " . ['down', 'none', 'up'][$is['good'] + 1] . "' style='--at:{$is['at']}%' aria-hidden='true'><i></i></span>";
}

// ---- the diary

/** The number of a week, counted from Mondays, in the server's own time. */
function gym_week(int $now): int
{
    return intdiv(intdiv($now + (int)date('Z', $now), 86400) + 3, 7);
}

/** Its Monday, as "3 November". */
function gym_week_text(int $week): string
{
    return gmdate('j F', ($week * 7 - 3) * 86400);
}

/** Add to this week's row. In the transaction that trains, after the stats have changed. */
function gym_week_add(int $userid, int $sessions, float $gain, int $now): void
{
    global $db;
    $db->run('INSERT INTO `v4_gym_weeks` (`userid`, `week`, `sessions`, `gain`, `strength`, `agility`, `guard`, `labour`)
              SELECT `userid`, ?, ?, ?, `strength`, `agility`, `guard`, `labour` FROM `userstats` WHERE `userid` = ?
              ON DUPLICATE KEY UPDATE `sessions` = `v4_gym_weeks`.`sessions` + VALUES(`sessions`), `gain` = `v4_gym_weeks`.`gain` + VALUES(`gain`), `strength` = VALUES(`strength`), `agility` = VALUES(`agility`), `guard` = VALUES(`guard`), `labour` = VALUES(`labour`)', [gym_week($now), $sessions, $gain, $userid]);
}

/** The two columns that read the diary, for gym_card(), and what they are asked with: the last twelve weeks, and the best there has been. */
const MCC_GYM_DIARY_SQL = "(SELECT GROUP_CONCAT(`week`, ':', `sessions`, ':', ROUND(`gain`, 1), ':', ROUND(`strength` + `agility` + `guard` + `labour`) ORDER BY `week`) FROM `v4_gym_weeks` WHERE `userid` = ? AND `week` > ?) AS `weeks`,
                          (SELECT CONCAT(`week`, ':', `sessions`, ':', ROUND(`gain`, 1), ':', ROUND(`strength` + `agility` + `guard` + `labour`)) FROM `v4_gym_weeks` WHERE `userid` = ? ORDER BY `gain` DESC, `week` LIMIT 1) AS `best`";

/** From those: ['weeks' => [week => [week, sessions, gain, all four stats at the end of it]], 'best' => one of them, or null]. */
function gym_diary(string $weeks, string $best): array
{
    $read = fn (string $s): array => array_map('floatval', explode(':', $s));
    $out = ['weeks' => [], 'best' => $best === '' ? null : $read($best)];
    foreach (array_filter(explode(',', $weeks)) as $w) {
        $out['weeks'][(int)$w] = $read($w);
    }
    return $out;
}

/** What to call the gain and the sessions of a week. */
function gym_week_say(array $w): string
{
    return '+' . stat_text($w[2]) . ' in ' . number_format($w[1]) . ($w[1] === 1.0 ? ' session' : ' sessions');
}

/** The diary as the page shows it, or '' before the first session in it. */
function gym_diary_html(array $diary, int $now): string
{
    if ($diary['best'] === null) {
        return '';
    }
    $this_week = gym_week($now);
    $w = $diary['weeks'][$this_week] ?? null;
    $best = $diary['best'];
    $say = '<p><b>This week</b> ' . ($w === null ? 'Nothing yet.' : gym_week_say($w) . '.') . ' <span>'
        . ((int)$best[0] === $this_week ? 'It is your best week so far.' : 'Your best was the week of ' . gym_week_text((int)$best[0]) . ': +' . stat_text($best[2]) . '.') . '</span></p>';
    $most = max(1.0, ...array_column($diary['weeks'], 2));
    $bars = '';
    for ($i = $this_week - MCC_GYM_DIARY + 1; $i <= $this_week; $i++) {
        $r = $diary['weeks'][$i] ?? null;
        $text = 'Week of ' . gym_week_text($i) . ': ' . ($r === null ? 'no training' : gym_week_say($r));
        $bars .= '<li' . ($i === $this_week ? " class='now'" : ($i === (int)$best[0] ? " class='best'" : '')) . " style='--h:" . ($r === null ? 0 : max(4, (int)round($r[2] / $most * 100))) . "%' title='{$text}'><span class='sr'>{$text}</span></li>";
    }
    $first = reset($diary['weeks']);
    $last = end($diary['weeks']);
    $grew = $first && $last && $last[3] > $first[3] ? '<small>Strength, agility, guard and labour together: ' . number_format($first[3]) . ' at the end of the week of ' . gym_week_text((int)$first[0]) . ', ' . number_format($last[3]) . ' now.</small>' : '';
    return "<section class='diary' id='diary'><h4>Your training diary</h4>{$say}<ol>{$bars}</ol><div><span>" . gym_week_text($this_week - MCC_GYM_DIARY + 1) . "</span><span>This week</span></div>{$grew}</section>";
}
