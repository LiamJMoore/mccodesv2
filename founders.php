<?php
declare(strict_types=1);
/**
 * LMCodes: the founders' wall. A hundred stones, who is on them, and how the ones that are left are had. The rule is in engine/mods/Founders.php.
 */
global $h, $ir, $userid, $set;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $on = in_choice('do', ['wear', 'off'], '', $_POST);
    if ($on === '' || !link_token_ok()) {
        $said = play_expired();
    } else {
        $said = founder_wear((int)$userid, $on === 'wear') ? play_outcome('info', $on === 'wear' ? 'It is beside your name' : 'Only the wall says so now', $on === 'wear' ? 'Everywhere your name is.' : 'The stone stays where it is, and stays yours.')
            : play_outcome('info', 'Nothing changed', 'It was like that already.');
    }
}
$now = time();
$s = founders_state($now);
$all = founders_all();
$mine = null;
foreach ($all as $n => $r) {
    $mine = (int)$r['userid'] === (int)$userid ? $r : $mine;
}
$left = MCC_FOUNDERS - count($all);
$until = date('j F Y', $s['until']);
$level = (int)$ir['level'];
people_prime(array_column($all, 'userid'));

echo "<h3>The founders' wall</h3>{$said}<div class='fw'><div class='fw-top'><p class='fw-say'>";
if ($s['from'] === 0) {
    echo 'The mason has not started. The first hundred people here to reach level ' . MCC_FOUNDER_LEVEL . ' will have a stone each.';
} elseif ($s['open']) {
    echo '<b>' . $left . '</b> ' . ($left === 1 ? 'stone is' : 'stones are') . " left, until <b>{$until}</b>. After that the mason goes home, and no more are cut. Ever.";
} else {
    echo 'The wall was closed on ' . date('j F Y', $left > 0 ? $s['until'] : (int)end($all)['at']) . ' with <b>' . count($all) . '</b> ' . (count($all) === 1 ? 'name' : 'names') . ' in it. There will not be another.';
}
echo "</p><svg class='fw-mason' viewBox='0 0 240 96' aria-hidden='true'>" . ($s['open'] || $s['from'] === 0
    ? "<g fill='none' stroke='#6D6353' stroke-width='4' stroke-linecap='round'><path d='M150 96L172 4M176 96L198 4M154 78h26M159 60h26M163 42h26M168 24h26'/></g><path d='M30 96V74h70v22zM22 74h86v-7H22z' fill='#4B4438'/><path d='M44 67V48h36l5 19z' fill='#B9AE96'/><path d='M44 48l5-5h35l-4 5z' fill='#D8CDB4'/><g><path d='M88 56l26-14 3 5-26 14z' fill='#8A5A32'/><path d='M109 34l12 4-4 16-12-4z' fill='#5E6167'/></g><path d='M60 43l3-17h4l-1 17z' fill='#7C8188'/><path d='M128 96V84h10v12zM129 84c0-9 8-9 8 0z' fill='#E3B53A'/><path d='M126 96h14' stroke='#2E2A22' stroke-width='3'/>"
    : "<path d='M96 96V62h48v34z' fill='#4B4438'/><path d='M112 62c-6-14 2-22 8-34 6 12 14 20 8 34z' fill='#E3B53A'/><path d='M117 62c-2-7 1-11 3-16 3 5 5 9 3 16z' fill='#FFF3CF'/><path d='M90 96h60v-6H90z' fill='#6D6353'/>") . '</svg></div>';

// stones of different widths, so that no joint runs down through two courses: five to a course on a phone, ten on anything wider
$cut = [[13, 9, 11, 8, 12], [9, 12, 8, 13, 10], [11, 8, 13, 10, 9], [8, 13, 9, 12, 11]];
echo "<ol class='wall'>";
for ($c = 0; $c < MCC_FOUNDERS / 5; $c++) {
    echo "<li class='course'><ol start='" . ($c * 5 + 1) . "'>";
    for ($i = 0; $i < 5; $i++) {
        $n = $c * 5 + $i + 1;
        $g = $cut[(int)($c / 2 + $c % 2 * 2) % 4][$i];
        $r = $all[$n] ?? null;
        $own = $r !== null && (int)$r['userid'] === (int)$userid;
        if ($r === null) {
            echo "<li class='st" . ($s['open'] ? '' : ' shut') . "' style='--g:{$g}'><small>{$n}</small></li>";
        } elseif ($r['username'] === null || (int)$r['fedjail'] > 0) {
            echo "<li class='st cut' style='--g:{$g}'><small>{$n}</small><span>Somebody</span></li>";
        } else {
            echo "<li class='st cut" . ($own ? ' own' : '') . "' style='--g:{$g};--w:" . max(array_map('strlen', explode(' ', (string)$r['username']))) . "'><a href='viewuser.php?u={$r['userid']}' title='" . e((string)$r['username']) . ', ' . date('j F Y', (int)$r['at']) . "'><small>{$n}</small><span>" . e((string)$r['username']) . '</span></a></li>';
        }
    }
    echo '</ol></li>';
}
echo "</ol><div class='ground'></div></div><div class='fw-under'><section>";
if ($mine !== null) {
    echo "<h4>Number {$mine['n']} is yours</h4><p>" . founder_stone((int)$mine['n'], 40) . ' Cut on ' . date('j F Y', (int)$mine['at']) . '. ' . ((int)$mine['worn'] === 1 ? 'It stands beside your name wherever your name is.' : 'You have it off. The wall still says so.') . '</p>'
        . talk_form('founders.php', "<button class='ghost'>" . ((int)$mine['worn'] === 1 ? 'Take it off my name' : 'Put it beside my name') . '</button>', ['do' => (int)$mine['worn'] === 1 ? 'off' : 'wear']);
} elseif (!$s['open']) {
    echo $s['from'] === 0 ? '<h4>Nobody yet</h4><p>Somebody has to be first.</p>' : "<h4>You came later</h4><p>So will everybody else, from now on. There are other things to be first at, and <a href='history.php?s=firsts'>the city's book</a> keeps the list.</p>";
} elseif ((int)$ir['user_level'] !== 1) {
    echo '<h4>Staff do not take one</h4><p>The hundred are for the people who came to play. You were here before any of them, and the lights prove it.</p>';
} elseif ($level < MCC_FOUNDER_LEVEL) {
    $to = MCC_FOUNDER_LEVEL - $level;
    echo '<h4>' . ($to === 1 ? 'One level' : ['', '', 'Two', 'Three', 'Four'][$to] . ' levels') . " to go</h4><p>You are level {$level}. Reach level " . MCC_FOUNDER_LEVEL . " and the next stone has your name on it. <a href='missions.php'>Missions</a> are the quickest way there.</p>";
} else {
    echo "<h4>Not yours yet</h4><p>You have done enough for a stone, and the mason goes round every half hour. If he passes you by, it is because a person gets one number and no more, on whichever account had it first. If that is a mistake, <a href='tickets.php'>tell the staff</a>.</p>";
}
echo '</section><section><h4>How it is had</h4><ol class="how"><li>' . ($s['from'] > chronicle_opened()[1] && $s['from'] > 0 ? 'The wall went up on ' . date('j F Y', $s['from']) : 'The city opened ' . ($s['from'] > 0 ? 'on ' . date('j F Y', $s['from']) . ', when the first player got off the train' : 'or will, when the first player gets off the train')) . '.</li><li>The first ' . MCC_FOUNDERS . ' people to reach level ' . MCC_FOUNDER_LEVEL . ' get a stone each, in the order they get there. They have ' . MCC_FOUNDER_DAYS . ' days.</li><li>One person, one number. Residents and staff have none.</li><li>A number is never given again, whoever goes.</li><li>It buys nothing, opens nothing and wins nothing. It says you were here.</li></ol></section></div>';
if ($s['open']) {
    echo "<p class='fw-more'>Know somebody who ought to be on it? <a href='invite.php'>Bring them</a>.</p>";
}
$h->endpage();
