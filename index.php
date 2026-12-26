<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * Home: what is going on, and the one thing most worth doing next. The skyline above says where the player is and the
 * sidebar what they have, so neither is repeated here. What to suggest is worked out in engine/mods/Home.php.
 *
 * Other systems may add a block by having one of these functions, each returning HTML (or '' for nothing to show):
 * living_home(array $ir), happening_html(), story_home(array $ir), wanted_home(), wire_home(int $limit).
 */

$housequery = 1;
global $db, $ir, $userid, $h;
require_once('globals.php');

$said = '';
if (isset($_POST['pn_update'])) {
    // the raw text is measured, so a note that is too long is refused rather than cut short
    $note = is_string($_POST['pn_update']) ? str_replace("\0", '', $_POST['pn_update']) : '';
    if (!verify_csrf_code('notepad', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (strlen(str_replace("\r\n", "\n", $note)) > 500) {
        $said = play_outcome('info', 'Too long', 'The notepad holds 500 characters. Nothing was changed.');
    } else {
        $db->exec('UPDATE `users` SET `user_notepad` = ? WHERE `userid` = ?', [$note, $userid]);
        $said = play_outcome('info', 'Noted', 'Only you can read it.');
    }
    $ir['user_notepad'] = $note;                         // even when refused, so nothing typed is lost
}

$slot = fn (string $function, array $with = []): string => function_exists($function) ? (string)$function(...$with) : '';
$plural = fn (int $n, string $word): string => number_format($n) . " {$word}" . ($n === 1 ? '' : 's');
$level = (int)$ir['level'];
$start = guide_begin($ir);                              // the first hour: its form, and for somebody at the very start what leads the page
$said .= $start['said'];
$todo = $start['begin'] ? ['lead' => home_suggestions($ir)[0] ?? null, 'now' => [], 'next' => []] : ready_home($ir);        // what is ready and what comes next: engine/mods/Ready.php
if ($start['lead'] !== null && $todo['lead'] !== null) {
    array_unshift($todo['now'], $todo['lead']);         // the guide leads, and what would have led stands first below it
}
$lead = $start['lead'] ?? $todo['lead'] ?? ['href' => 'explore.php', 'icon' => 'compass', 'title' => 'Nothing is waiting on you', 'text' => 'Energy and brave come back on their own. Until then, take a walk.', 'do' => 'See the city'];

// ---- the lead, and what else is ready
echo $said . "<div class='home'>
<section class='lead'>
  <span class='lead-ic'>" . ui_icon($lead['icon'], 60) . "</span>
  <div><h2>{$lead['title']}</h2><p>{$lead['text']}</p></div>
  " . ($lead['form'] ?? "<a class='btn big' href='{$lead['href']}'>{$lead['do']}</a>") . "
</section>";
$tried = $start['begin'] && $start['st']['steps']['crime']['done'];     // they have had their first look round: from here the way to other people stands where the bars were explained
$card = $start['begin'] ? faces_home($ir, $tried) : '';
$three = $start['begin'] ? among_home($ir, true) : '';                // the three they are met by (engine/mods/AmongFirst.php)
echo $start['begin'] ? ($tried ? '' : guide_bars($ir)) . $card . $three . faces_here($ir) : ready_html($todo) . faces_new($ir);
$shown = $card === '' ? 0 : 1;
$later = '';                                          // at the start, everything but the list and the story waits in a fold further down
$told = $start['begin'] && ($start['st']['steps']['story']['done'] ?? false);
$slots = ['guide_home' => [$ir], 'among_home' => [$ir], 'faces_home' => [$ir, false], 'blackout_home' => [$ir], 'crisis_home' => [$ir], 'act_home' => [$ir], 'story_home' => [$ir], 'saga_home' => [$ir], 'living_home' => [$ir], 'operator_home' => [$ir], 'kin_home' => [$ir], 'happening_html' => [], 'wanted_home' => []];
foreach ((home_facts($ir)['back'] ? ['kin_home' => [$ir]] : []) + $slots as $fn => $with) {          // somebody who has been away is told how they stand before anything else
    if ($fn === ($start['begin'] ? 'faces_home' : 'blackout_home')) {
        continue;                           // it is above
    }
    if ($shown === 3) {
        break;                              // three things to look at are plenty; what is left does not even ask the database
    }
    $block = $slot($fn, $with);
    if ($block !== '') {
        $shown++;
        if ($start['begin'] && $fn !== 'guide_home' && !($fn === 'story_home' && $told)) {
            $later .= "<div class='home-slot'>{$block}</div>";
        } else {
            echo "<div class='home-slot'>{$block}</div>";
        }
    }
}

// ---- today
$daily = once('daily', fn () => daily_status($userid, $level));
$season = once('season', fn () => season_status($userid));
$missions = once('missions', fn () => missions_today($userid, $level));
$today = "<section class='today'><h3>Today</h3><ul class='jobs'>";
foreach ($missions as $m) {
    $now = min((int)$m['progress'], (int)$m['target']);
    $state = (int)$m['claimed'] !== 0 ? 'Paid' : ($now >= (int)$m['target'] ? 'Collect' : number_format($now) . ' of ' . number_format((int)$m['target']));
    $today .= "<li" . ($state === 'Paid' ? " class='done'" : '') . "><a href='missions.php'><span>" . ($state === 'Paid' ? ui_icon('check', 16) : '') . mission_text($m) . "</span><b>{$state}</b><i class='bar'><i style='--v:" . (int)floor($now / max(1, (int)$m['target']) * 100) . "%'></i></i></a></li>";
}
$pips = $daily['streak'] === 0 ? 0 : ($daily['streak'] - 1) % 7 + 1;
$today .= "</ul>
<a class='streak' href='daily.php'><span>" . ($daily['streak'] > 0 ? $plural($daily['streak'], 'day') . ' in a row' : 'No streak yet') . "</span><i aria-hidden='true'>";
for ($i = 1; $i <= 7; $i++) {
    $today .= '<i' . ($i <= $pips ? " class='on'" : ($i === $pips % 7 + 1 && !$daily['claimed'] ? " class='due'" : '')) . '></i>';
}
$today .= '</i><b>' . ($daily['claimed'] ? 'Claimed' : 'Not claimed') . "</b></a>
<a class='streak' href='season.php'><span>Season pass, tier {$season['tier']}</span><i class='bar'><i style='--v:" . (int)floor($season['into'] / MCC_SEASON_POINTS_PER_TIER * 100) . "%'></i></i><b>" . number_format($season['xp']) . " points</b></a>
</section>\n";
echo "<div class='home-cols'>" . ($start['begin'] ? '' : $today) . "<div><section class='feed'><header><h3>What happened to you</h3><a href='events.php'>All events</a></header>";
$feed = home_events($userid, 5, $ir);
foreach ($feed as $ev) {
    echo '<div' . ((int)$ev['unread'] ? " class='new'" : '') . '><small>' . ((int)$ev['unread'] ? 'New, ' : '') . notify_ago((int)$ev['time']) . "</small><p>{$ev['text']}</p></div>";
}
echo ($feed ? '' : "<p class='quiet'>Nothing yet. Give it time.</p>") . '</section>';
$wire = $slot('wire_home', [6]);
$tale = $start['begin'] ? '' : $slot('tale_card', []);
echo ($start['begin'] ? '</div><div>' : '') . ($wire !== '' ? "<div class='home-slot'>{$wire}</div>" : '') . ($tale !== '' ? "<div class='home-slot'>{$tale}</div>" : '') . '</div></div>';       // what players did before the story, which is mostly about residents
if ($start['begin']) {
    echo "<details class='later' id='later'><summary>The rest of your desk <small>Missions, your rank, who runs the city, a notepad. It opens out when the list is done.</small></summary><div class='home'>{$later}{$today}";
}

// ---- the player: who they are, and how they measure up
$gang = home_facts($ir)['gang'];
$ranks = home_ranks($ir);
$stats = ['Strength' => 'strength', 'Agility' => 'agility', 'Guard' => 'guard', 'Labour' => 'labour', 'IQ' => 'IQ'];
$values = array_map(fn ($c) => (float)$ir[$c], $stats);
echo "<section class='you'><header><h3>How you measure up</h3><p>" . e(profile_rank($level)) . ', ' . ($gang !== '' ? "running with <a href='yourgang.php'>{$gang}</a>" : 'no gang') . ', living in ' . e((string)($ir['hNAME'] ?? 'no fixed address')) . "</p></header>
<dl class='facts'>
  <div><dt>Net worth</dt><dd>" . money_formatter(home_net_worth($ir)) . "</dd></div>
  <div><dt>In the bank</dt><dd>" . ((int)$ir['bankmoney'] >= 0 ? money_formatter((int)$ir['bankmoney']) : "<a href='bank.php'>No account</a>") . "</dd></div>
  <div><dt>Battle stats, all five</dt><dd>" . number_format(array_sum($values)) . "</dd></div>
  <div><dt>Rank among players</dt><dd>" . number_format($ranks['total']) . ' of ' . number_format($ranks['of']) . "</dd></div>
</dl>
<table class='stats'><tr><th>Stat</th><th>Yours</th><th>For your level</th><th>Rank</th></tr>";
foreach ($stats as $label => $col) {
    echo "<tr><th scope='row'>{$label}</th><td>" . number_format($values[$label]) . "</td><td>" . stat_line($is = stat_stands($col, $values[$label], $level)) . "<small>{$is['word']}</small></td><td>" . number_format($ranks[$col]) . '</td></tr>';
}
echo "</table><p><a href='edge.php'>Everything working in your favour</a>, and where it comes from. The <a href='gym.php#does'>gym</a> says what each stat does for you, and school is where IQ comes from.</p></section>

<section class='notes'><h3><label for='pn'>Notepad</label></h3>"
    . play_form('index.php', 'notepad', "<textarea id='pn' rows='4' name='pn_update' maxlength='500' placeholder='Names, debts, plans. Only you can read it.'>" . e((string)$ir['user_notepad']) . "</textarea><button class='ghost'>Save</button>")
    . '</section></div>' . ($start['begin'] ? '</details></div>' : '');
$h->endpage();
