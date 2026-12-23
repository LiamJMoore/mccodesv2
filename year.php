<?php
declare(strict_types=1);
/**
 * LMCodes: the year. What is on and what there is to do at it (engine/mods/YearActs.php), what is coming, the day you came to town, and what you have kept.
 */
global $h, $ir, $userid;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['collect', 'mine', 'act'], '', $_POST);
    if ($do === '' || !link_token_ok()) {
        $said = play_expired();
    } elseif ($do === 'act') {
        $said = year_act($ir, $_POST);
    } elseif ($do === 'collect') {
        $r = year_collect($userid, (int)$ir['level']);
        $said = $r === null ? play_outcome('info', 'Nothing to collect', 'Either it is not done yet, or you already have it.')
            : play_outcome('jackpot', keepsake_name($r['event']['key']), "To remember {$r['event']['name']} by. It is on your shelf.", ['money' => $r['money'], 'crystals' => $r['crystals']]);
    } else {
        $r = anniversary_collect($ir);
        $said = $r === null ? play_outcome('info', 'Nothing to collect', 'You already have it, or the day has not come.')
            : play_outcome('jackpot', $r['years'] === 1 ? 'A year in this town' : "{$r['years']} years in this town", 'A pocket watch, and it even goes.', ['money' => $r['money'], 'crystals' => $r['crystals']]);
    }
}
$now = time();
$e = year_mine($userid, $now);
$here = year_now($now);                        // the one that is on, which is not the one above when something older is waiting to be collected
$board = $here === null ? '' : year_board($here, $ir, $now);
$ahead = year_ahead(count(MCC_YEAR), $now);
$coming = array_values(array_filter($ahead, fn (array $x): bool => !$x['on']));
$dates = function (array $x): string {
    $last = $x['to'] - 1;
    return date('n', $x['from']) === date('n', $last) ? date('j', $x['from']) . ' to ' . date('j F', $last) : date('j F', $x['from']) . ' to ' . date('j F', $last);
};
[$money, $crystals] = year_pay((int)$ir['level']);
$away = fn (int $at): string => ($d = (int)ceil(($at - $now) / 86400)) <= 1 ? 'tomorrow' : 'in ' . ($d < 21 ? "{$d} days" : kin_span($d * 86400));

echo "<h3>The year</h3>{$said}";
if ($e !== null) {
    [$ga, $gb] = array_keys($e['goals']);
    echo "<section class='now'><div class='now-sky'>" . year_sky($e['sky']) . "<h4>{$e['name']}</h4><p>{$dates($e)}</p></div><div class='now-in'><div><p class='tale'>{$e['text']}</p><p class='rule'>" . ($e['on'] ? $e['rule'] . ' while it lasts.' : 'It is over for this year.') . "</p><h5>To earn the keepsake</h5><p>" . ($board !== '' && $e['on'] ? "Do all of one, or some of each. A day of taking part is " . year_act_share((int)$e['days']) . '% of it by itself.' : 'Do all of one, or some of each. It adds up.') . "</p><ul class='goals'>";
    foreach ([[$ga, $e['a']], [$gb, $e['b']]] as [$stat, $have]) {
        $want = $e['goals'][$stat];
        [$words, $page] = MCC_YEAR_WORK[$stat];
        echo "<li><a href='{$page}'>" . ucfirst($words) . '</a> <b>' . number_format($have) . ' of ' . number_format($want) . "</b><i class='bar'><i style='--v:" . (int)min(100, $have / $want * 100) . "%'></i></i></li>";
    }
    if ($e['acts'] > 0 || $e['on']) {
        echo "<li><a href='#today'>Days you took part</a> <b>" . min($e['acts'], (int)$e['days']) . " of {$e['days']}</b><i class='bar'><i style='--v:" . (int)min(100, $e['acts'] / $e['days'] * 100) . "%'></i></i></li>";
    }
    echo "</ul></div><div class='prize'>" . keepsake_svg($e['key'], 132) . "<h5>{$e['keep']}</h5><p>" . gang_sum($money, $crystals) . '</p>'
        . ($e['taken'] ? '<p class="have">' . ui_icon('check', 18) . ' On your shelf</p>' : ($e['due'] ? talk_form('year.php', '<button class="big">Collect</button>', ['do' => 'collect']) : "<p class='share'><b>{$e['share']}%</b> of the way</p>"))
        . '<small>' . ($e['taken'] ? 'It comes back every year.' : 'You can collect until ' . date('j F', $e['to'] + MCC_YEAR_LATE - 1) . '. If you miss it, it comes back every year.') . '</small></div></div></section>';
}

echo $board;
foreach (year_open($now) as $id => $x) {
    if ($id !== ($here['id'] ?? '')) {
        echo year_past($x, $userid, $now);
    }
}

// ---- a day of your own
$a = anniversary_last((int)$ir['signedup'], $now);
$kept = keepsakes($userid);
$has = false;
foreach ($kept as $k) {
    $has = $has || ($a !== null && $k['kind'] === 'anniversary' && (int)$k['year'] === $a['year']);
}
echo "<section class='yours' id='yours'>" . keepsake_svg('anniversary', 72) . '<div><h4>The day you got off the train</h4>';
if ($a !== null && !$has) {
    [$m, $c] = anniversary_pay((int)$ir['level'], $a['years']);
    echo '<p>' . date('j F Y', (int)$ir['signedup']) . '. That makes ' . ($a['years'] === 1 ? 'a year' : "{$a['years']} years") . '. Somebody left you a watch and ' . gang_sum($m, $c) . '.</p></div>' . talk_form('year.php', '<button>Collect</button>', ['do' => 'mine']);
} else {
    $next = (int)strtotime(date('Y-', $now) . date('m-d', (int)$ir['signedup']));
    $next = $next > $now ? $next : (int)strtotime((date('Y', $now) + 1) . date('-m-d', (int)$ir['signedup']));
    echo '<p>' . date('j F Y', (int)$ir['signedup']) . ". It comes round {$away($next)}, and there will be something waiting. It keeps until the year after.</p></div>";
}
echo '</section>';

// ---- what is coming
if ($coming) {
    echo "<section><h4>What is coming</h4><ol class='cal'>";
    foreach ($coming as $x) {
        echo "<li><time datetime='" . date('Y-m-d', $x['from']) . "'><b>" . date('j', $x['from']) . '</b>' . date('M', $x['from']) . '</time>' . keepsake_svg($x['key'], 44) . "<div><h5>{$x['name']}</h5><p>{$x['text']}</p></div><small>{$x['days']} days, {$away($x['from'])}<br />{$x['rule']}</small></li>";
    }
    echo '</ol><p class="quiet">Every one of them comes back on the same date every year.</p></section>';
} elseif ($e === null) {
    echo '<section>' . talk_empty('clock', 'Nothing on the calendar', 'Staff have stopped the events for now.') . '</section>';
}
echo "<section><h4>Your shelf</h4>" . keepsakes_html($userid, "<p class='quiet'>Empty. Everything that goes here has to be earned: none of it is for sale, for any money.</p>") . '</section>';
$h->endpage();
