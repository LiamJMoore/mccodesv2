<?php
declare(strict_types=1);
/**
 * LMCodes: the ladders. This week's work, the same among players of about your level, and everybody who came to
 * town when you did; and how far you are from the middle of the city, with what that gives you.
 */
global $h, $ir, $userid;
require_once('globals.php');
$level = (int)$ir['level'];
$me = ladder_place($userid, $level);
$class = ladder_class_place($ir);
$month = date('F Y', (int)$ir['signedup']);
$nth = fn (int $n): string => number_format($n) . match (true) {
    $n % 100 >= 11 && $n % 100 <= 13 => 'th', $n % 10 === 1 => 'st', $n % 10 === 2 => 'nd', $n % 10 === 3 => 'rd', default => 'th',
};
$board = function (array $rows, int $place, callable $right, string $none) use ($userid, $ir, $nth): string {
    if (!$rows) {
        return "<p class='quiet'>{$none}</p>";
    }
    $out = '';
    $seen = false;
    foreach ($rows as $i => $r) {
        $mine = (int)$r['userid'] === $userid;
        $seen = $seen || $mine;
        $out .= people_row($r, 'Level ' . number_format((int)$r['level']), $right($r), "<span class='rung" . ($i < 3 ? ' top' : '') . "'>" . ($i + 1) . '</span>', $mine);
    }
    return "<ol class='people'>{$out}</ol>" . (!$seen && $place > 0 ? "<p class='you-at'>You are {$nth($place)}.</p>" : '');
};
$points = fn (array $r): string => '<b>' . number_format((int)$r['points']) . '</b><small>points</small>';

echo "<h3>Ladders</h3><p class='lede'>The long lists belong to whoever has been here longest. These do not.</p><div class='places'>";
foreach ([['This week', $me['place'], $me['of']], [ladder_band_name($me['band']), $me['band_place'], $me['band_of']], ["Arrived in {$month}", $class['place'], $class['of']]] as [$what, $place, $of]) {
    echo '<div><b>' . ($place > 0 && $of > 0 ? $nth($place) : 'Not yet') . "</b><span>{$what}</span><small>" . ($place > 0 && $of > 0 ? 'of ' . number_format($of) : ($of === 0 ? 'nobody has started' : 'you have no points this week')) . '</small></div>';
}
echo "</div><div class='boards'><section><h4>This week</h4><p>From nothing every Monday. Next in " . kin_span(max(86400, turf_week_left())) . '.</p>' . $board(ladder_week(10), $me['place'], $points, 'Nobody has a point yet. One crime would put you first.')
    . '</section><section><h4>' . ladder_band_name($me['band']) . '</h4><p>The same week, your size. You stay in the band you started it in.</p>' . $board(ladder_week(10, $me['band']), $me['band_place'], $points, 'Empty. One crime would put you first.')
    . "</section><section><h4>Arrived in {$month}</h4><p>Everybody who got off the train the month you did.</p>" . $board(ladder_class((int)$ir['signedup'], 10), $class['place'], fn (array $r): string => '<b>' . number_format((int)$r['level']) . '</b><small>level</small>', 'Only staff arrived that month.') . '</section></div>';

// ---- the roll: every week that has been won, and who won it
$page = in_int('weeks', 1, $_GET);
$page = max(1, min(500, $page));
$roll = ladder_roll(9, ($page - 1) * 8);                                   // one more than is shown says whether there are older ones
$older = count($roll) > 8;
$roll = array_slice($roll, 0, 8, true);
if ($roll !== [] || $page > 1) {
    $most = ladder_most(5);
    $who = fn (array $r): string => $r['username'] === null ? 'Somebody who has left' : "<a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . '</a>';
    echo "<section class='roll' id='roll'><h4>The roll</h4><p>Points are rubbed out. Whoever won a week is written down, and nothing takes them off again. The brass one had the best week in town.</p><div class='roll-in'><ol class='weeks'>";
    foreach ($roll as $week => $bands) {
        $from = ladder_week_ends((string)$week)[0];
        echo "<li><time datetime='{$week}'>" . date('j M', $from) . '<small>' . date('Y', $from) . '</small></time><ul>';
        foreach ($bands as $band => $r) {
            echo '<li' . ((int)$r['top'] ? " class='top'" : '') . '><span>' . ladder_band_name($band) . '</span><b>' . $who($r) . ((int)$r['userid'] === $userid ? ' (you)' : '') . '</b><small>' . number_format((int)$r['points']) . ((int)$r['top'] ? "<span class='vh'> points, best in town</span>" : "<span class='vh'> points</span>") . '</small></li>';
        }
        echo '</ul></li>';
    }
    echo ($roll === [] ? '<li class="quiet">Nothing was written down before that.</li>' : '') . '</ol>';
    if ($most !== []) {
        echo "<aside><h5>Most weeks won</h5><ol>";
        foreach ($most as $r) {
            echo '<li><b>' . number_format((int)$r['weeks']) . '</b> ' . $who($r) . ((int)$r['tops'] > 0 ? '<small>' . number_format((int)$r['tops']) . ' over the whole town</small>' : '') . '</li>';
        }
        echo '</ol></aside>';
    }
    echo '</div>' . ($older || $page > 1 ? "<p class='turn'>" . ($page > 1 ? "<a class='btn ghost' href='ladders.php?weeks=" . ($page - 1) . "#roll'>Newer weeks</a>" : '') . ($older ? "<a class='btn ghost' href='ladders.php?weeks=" . ($page + 1) . "#roll'>Older weeks</a>" : '') . '</p>' : '') . '</section>';
}

// ---- catching up
$stats = (float)$ir['strength'] + (float)$ir['agility'] + (float)$ir['guard'] + (float)$ir['labour'] + (float)$ir['IQ'];
$c = catchup_for($level, $stats);
$m = $c['middle'];
echo "<section class='catch'><h4>Catching up</h4>";
if ($m['n'] < MCC_CATCH_PLAYERS || $m['level'] < MCC_CATCH_FROM) {
    echo '<p>The city is young: half of it is under level ' . max(MCC_CATCH_FROM, $m['level'] + 1) . '. Nobody is far enough ahead to need catching.</p>';
} else {
    $road = function (string $name, float $mine, float $middle, int $now, int $most, string $what): string {
        $at = (int)round(min(1, $mine / max(1, $middle)) * 100);
        return "<div class='road'><p><b>{$name}</b> " . number_format($mine) . ', and the middle of the city is ' . number_format($middle) . ".</p><div class='track' role='img' aria-label='{$at}% of the way to the middle'><i style='width:{$at}%'></i><em style='left:" . (int)(MCC_CATCH_NONE * 100) . "%'></em></div><p class='gets'>"
            . ($now > 0 ? "<b>+{$now}%</b> {$what}" : "No boost: you are close enough, or past it.") . "<small>up to {$most}%, and none from the mark on</small></p></div>";
    };
    echo '<p>Players well short of the middle get along faster until they are near it. Nobody else loses anything by it.</p>' . $road('Your level is', $level, $m['level'], $c['exp'], MCC_CATCH_EXP, 'EXP') . $road('Your battle stats are', $stats, $m['stats'], $c['gym'], MCC_CATCH_GYM, 'from the gym')
        . '<p class="quiet">The middle is the player with as many above as below, among the ' . number_format($m['n']) . ' who were here in the last two weeks.</p>';
}
echo "</section><details id='l-points'><summary>What earns points</summary><ul class='worth'>";
foreach (MCC_LADDER_POINTS as $stat => $n) {
    echo '<li><b>' . $n . '</b> ' . e(MCC_PROGRESS[$stat]) . (isset(MCC_PROGRESS_DAY[$stat]) ? ', up to ' . $n * MCC_PROGRESS_DAY[$stat] . ' a day' : '') . (counter_level($stat) > $level ? ' <small>from level ' . counter_level($stat) . '</small>' : '') . '</li>';
}
echo '</ul><p class="quiet">For each one. A place is worth nothing but the place, and the week, if you win it, your name on the roll.</p></details>';
$h->endpage();
