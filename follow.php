<?php
declare(strict_types=1);
/**
 * LMCodes: follow the money. Who pays whom, and who is afraid of whom, among the residents' gangs, the residents' companies and the Hall of one city; how trade stands
 * there and why; and the robberies people are talking about, in which a player can take a side (engine/mods/BigMoney.php and the BigMoney files beside it).
 */
global $db, $ir, $userid, $h;
$pressed = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_once('globals.php');
if (isset($_POST['do'])) {                               // done first and shown after, by a page of its own: neither asks for more than a page may
    if (!verify_csrf_code('follow', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $side = in_choice('do', ['crew', 'law'], '', $_POST);
        $why = big_side_take($userid, in_int('job', 0, $_POST), $side);
        $said = $why !== null ? play_outcome('info', 'Not today', e($why)) : ($side === 'crew' ? play_outcome('win', 'You know nothing, from the doorway opposite', 'If they come out with it, a share finds its way to you. You will hear.') : play_outcome('win', 'You had a word', 'They thanked you, wrote nothing down, and moved a heavy cupboard. You will hear.'));
    }
    $_SESSION['follow_said'] = [$userid, time(), $said];
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    ob_start();
    echo $said;                                          // nobody sees this one: it is what engine/mods/Press.php keeps, for a player whose signal goes just now
    header('Location: follow.php?city=' . in_int('city', (int)$ir['location'], $_GET), true, 303);
    exit;
}
// what was said, to whoever it was said to, while it is news. A press that arrived twice ($pressed, with nothing left in it) has been shown its card above
[$to, $at, $said] = $_SESSION['follow_said'] ?? [0, 0, ''];
$said = $to === $userid && $at > time() - 120 && !$pressed ? $said : '';
unset($_SESSION['follow_said']);
$token = request_csrf_code('follow');
$halls = hall_state();
$with = array_values(array_unique([...array_keys(big_pulses()), ...big_cities()]));
$with = array_values(array_filter(array_keys($halls), fn (int $c): bool => in_array($c, $with, true)));      // in the order the cities have everywhere
$city = in_int('city', (int)$ir['location'], $_GET);
$city = isset($halls[$city]) ? $city : (int)$ir['location'];
if (!isset($_GET['city']) && !in_array($city, $with, true)) {
    $city = $with[0] ?? $city;                           // where there is something to see
}
$name = (string)($halls[$city]['name'] ?? '');
echo "<h3>Follow the Money</h3><p class='lede'>The residents have gangs, companies and a friend at the Hall, and they all pay somebody. This is who, and why the other one smiles. None of it is ever a player's money.</p>{$said}";
if (count($with) > 1) {
    echo "<nav class='tabs' aria-label='City'>";
    foreach ($with as $c) {
        $times = big_pulse($c)['state'];
        echo "<a href='follow.php?city={$c}'" . ($c === $city ? " class='on' aria-current='page'" : '') . '>' . text_show($halls[$c]['name']) . ($times === 'even' ? '' : " <small class='t-{$times}'>{$times}</small>") . '</a>';
    }
    echo '</nav>';
}
if (!in_array($city, $with, true)) {
    echo talk_empty('briefcase', 'Nobody to rob', 'No resident keeps a company in ' . text_show($name) . ', so there is nobody to frighten and nobody to pay.' . ($with ? " Try <a href='follow.php?city={$with[0]}'>" . text_show($halls[$with[0]]['name']) . '</a>.' : ''));
    $h->endpage();
    exit;
}
$now = time();
$hall = big_hall($city);
$pulse = big_pulse($city);
echo big_trade_html($pulse, $name);
$web = big_web(big_week($city));
$don = big_don_gang($city);
$theirs = $don > 0 ? e(big_name($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$don]))) : '';
$runs = e($hall['policy']) . (big_told($city) ? ' for residents' : '');          // players go by the one the Don chose
echo "<section><h4>The last seven days</h4><p class='quiet'>" . match ($don > 0 && $hall['lean'] !== 'hard' ? 'theirs' : $hall['lean']) {
    'theirs' => "The Hall runs on {$runs}.",
    'soft' => "The Hall runs on {$runs}" . ', and its clerks have friends. Work goes to whoever the friends speak for.',
    'hard' => "The Hall runs on {$runs}" . '. Work is given out straight, and the police go round.',
    default => "The Hall runs on {$runs}" . ', and takes no side. The clerks give work to the best of those who ask.',
} . ($don > 0 ? " Whoever holds the office is one of {$theirs}. " . ($hall['lean'] === 'hard' ? 'When the police go round, they cannot find that address.' : 'Work goes to companies that pay them.') : '') . ($pulse['crack'] > $now ? ' <b>They are round now</b>, for another ' . fair_left($pulse['crack'] - $now) . ', and no envelope is collected.' : '') . '</p>'
    . ($web['nodes'] ? big_drawing($web, $name) . big_in_words($web) : "<p class='quiet'>Nothing has changed hands yet. Two men have been seen looking at windows.</p>") . '</section>';

$jobs = $db->all("SELECT * FROM `v4_big_jobs` WHERE `state` = 'plan' AND `city` = ? AND `due` > ? AND `gang` IN (SELECT `gang` FROM `v4_resident_gangs`) ORDER BY `due` LIMIT 5", [$city, $now]);
// a night lies up to a day ahead, so a side may be yesterday's
$sides = $db->all('SELECT `job`, `day`, `side` FROM `v4_big_sides` WHERE `userid` = ? AND `day` >= ?', [$userid, date('Y-m-d', $now - 3 * 86400)]);
$mine = array_column($sides, null, 'day')[date('Y-m-d')] ?? null;
$post = $jobs ? (int)$db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [$userid], 0) : 0;
echo "<section><h4>What people are saying will happen</h4><p class='quiet'>Take a side in one a day, for " . MCC_BIG_SIDE_ENERGY . ' energy. What you are paid comes out of what residents pay anybody in a day. Three times in ten a company that can spare it pays them to stay at home. Then nobody is robbed, and either side has the smaller sum.</p>'
    . big_jobs_html($jobs, $ir, $mine, array_column($sides, 'side', 'job'), $post, $token) . '</section>';

$covers = $db->all('SELECT `c`.*, `f`.`name` AS `shop`, `g`.`gangNAME` FROM `v4_big_covers` AS `c` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `c`.`firm` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `c`.`gang` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `c`.`gang` WHERE `c`.`city` = ? ORDER BY `c`.`paid` DESC LIMIT 8', [$city]);
$work = $db->all('SELECT * FROM `v4_big_contracts` WHERE `city` = ? ORDER BY `at` DESC LIMIT 5', [$city]);
echo "<div class='two'><section><h4>To keep the windows in</h4>" . big_covers_html($covers) . '</section><section><h4>Work from the Hall</h4>' . big_contracts_html($work) . '</section></div>';
$lines = $db->all('SELECT `at`, `text`, `money`, `kind` FROM `v4_big_flows` WHERE `city` = ? ORDER BY `at` DESC, `id` DESC LIMIT 14', [$city]);
if ($lines) {
    echo "<section><h4>Lately</h4><ul class='lately'>";
    foreach ($lines as $l) {
        echo "<li class='k-" . e($l['kind']) . "'><span>" . e($l['text']) . '</span><small>' . talk_ago((int)$l['at']) . '</small></li>';
    }
    echo '</ul></section>';
}
$h->endpage();
