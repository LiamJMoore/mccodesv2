<?php
declare(strict_types=1);

/**
 * A level is a moment. check_level() notes it, and the next page the player sees opens with it: the lift going up a floor,
 * what came with it and what is new. It is shown once and asks for nothing.
 */
/** From check_level(), before the numbers change. Several levels in a row are shown as one, from the first. */
function levelup_note(int $level, int $maxbrave): void
{
    $_SESSION['levelled'] ??= [$level, $maxbrave];
}

/** The top of the page after a level, or ''. header.php prints it. */
function levelup_show(array $ir): string
{
    global $db;
    if (function_exists('swift_is_ahead') && swift_is_ahead()) {
        return '';                         // a page fetched before anybody asked for it: it would be told to nobody
    }
    $was = $_SESSION['levelled'] ?? null;
    unset($_SESSION['levelled']);
    $now = (int)$ir['level'];
    if (!is_array($was) || $now <= (int)$was[0]) {
        return '';
    }
    [$from, $brave] = array_map('intval', $was);
    $n = $now - $from;
    $gain = fn (int $much, string $what): string => "<li><b>+{$much}</b><span>{$what}</span></li>";
    $new = [];
    if (($rank = profile_rank($now)) !== profile_rank($from)) {
        $new[] = 'They call you <b>' . e($rank) . '</b> now.';
    }
    $crimes = array_column($db->all('SELECT `crimeNAME` FROM `crimes` WHERE `crimeBRAVE` > ? AND `crimeBRAVE` <= ? ORDER BY `crimeBRAVE`, `crimeID` LIMIT 4', [$brave, (int)$ir['maxbrave']]), 'crimeNAME');
    if ($crimes) {
        $new[] = 'You have the nerve for ' . implode(', ', array_map(fn (string $c): string => '<b>' . e($c) . '</b>', array_slice($crimes, 0, 3))) . (count($crimes) > 3 ? ' and more' : '') . ". <a href='criminal.php'>Crimes</a>";
    }
    foreach (MCC_PLATES as $p) {
        if (str_starts_with($p[1], 'level:') && ($at = (int)substr($p[1], 6)) > $from && $at <= $now) {
            $new[] = "A nameplate is yours: <b>{$p[0]}</b>. <a href='plates.php'>Put it up</a>";
        }
    }
    $next = '';
    foreach (MCC_RANKS as $at => $name) {
        $next = $next === '' && $at > $now ? e($name) . ' at level ' . $at : $next;
    }
    return "<link href='" . ui_file('css/levelup.css') . "' rel='stylesheet' /><section class='lvup' role='status'><div class='lvup-lift'>" . levelup_dial($from, $now) . "</div><div class='lvup-say'><p class='lvup-up'>Going up</p><h3>Level {$now}</h3><ul>"
        . $gain(2 * $n, 'energy') . $gain(2 * $n, 'brave') . $gain(50 * $n, 'health') . $gain($n, $n === 1 ? 'skill point' : 'skill points') . '</ul>'
        . ($new ? '<p>' . implode('<br>', $new) . '</p>' : ($next !== '' ? "<p>Next they will call you {$next}.</p>" : '')) . "<p class='lvup-do'><a class='btn' href='skills.php'>Spend " . ($n === 1 ? 'the point' : 'the points') . '</a></p></div></section>';
}

/** The brass half-dial over a lift door, its hand swinging from one floor to the next, and the number in the door. 280 by 210. */
function levelup_dial(int $from, int $to): string
{
    $o = '';
    for ($i = -2; $i <= 2; $i++) {
        $a = deg2rad($i * 32);
        $x = 140 + 92 * sin($a);
        $y = 112 - 92 * cos($a);
        $n = $to + $i;
        if ($n > 0) {
            $o .= "<text x='" . round($x, 1) . "' y='" . round($y + 6, 1) . "' text-anchor='middle' font-size='" . ($i === 0 ? 22 : 16) . "' fill='" . ($i === 0 ? '#FFF3CF' : '#B79A55') . "' font-weight='900'>{$n}</text>";
        }
    }
    $turn = max(-64, ($from - $to) * 32);
    return "<svg viewBox='0 0 280 210' aria-hidden='true' font-family='var(--disp)'><path d='M20 118a120 118 0 01240 0z' fill='#2A2110' stroke='#C79A3A' stroke-width='5'/><path d='M36 116a104 102 0 01208 0' fill='none' stroke='#7E6126' stroke-width='2'/>{$o}
<g class='lvup-hand' style='--from:{$turn}deg'><path d='M136 114L140 44l4 70z' fill='#F2CF6B'/></g><circle cx='140' cy='114' r='10' fill='#C79A3A'/>
<path d='M58 124h164v86H58z' fill='#17120A' stroke='#C79A3A' stroke-width='4'/><path d='M62 128h156v82H62z' fill='#F7E3A6'/><path d='M62 128h156v82H62z' fill='#E3B33C' opacity='.45'/><text x='140' y='197' text-anchor='middle' font-size='72' font-weight='900' fill='#17120A'>{$to}</text>
<path class='lvup-door' d='M62 128h78v82H62z' fill='#8A6A2C'/><path class='lvup-door r' d='M140 128h78v82h-78z' fill='#7E6126'/></svg>";
}
