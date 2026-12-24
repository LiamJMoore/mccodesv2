<?php
declare(strict_types=1);
/**
 * LMCodes: standing orders, and the fights somebody else started with you while you were not there, seen from your side.
 * The rules and the review are in engine/mods/FightOrders.php, the words in FightText.php, the ring in FightView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (isset($_POST['do'])) {
    $do = in_choice('do', ['leave', 'none'], '', $_POST);
    $plans = [];
    foreach (array_keys(MCC_ORDER_MOMENTS) as $m) {
        $plans[$m] = $do === 'none' ? 'mixed' : in_str($m, 10, '', $_POST);
    }
    if (!verify_csrf_code('stance', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === '' || !orders_leave($userid, $plans)) {
        $said = play_outcome('info', 'Nobody followed that', 'Those are not orders you can leave. What you had still stands.');
    } elseif (array_unique(array_values($plans)) === ['mixed']) {
        $said = play_outcome('info', 'No orders', 'You will do what comes naturally, a bit of everything.');
    } else {
        $said = play_outcome('win', 'Understood', 'That is how you will fight from the next one on. A fight that has begun already goes by what you had said before it.');
    }
}
$orders = orders_of($userid);
$now = $orders ?? array_fill_keys(array_keys(MCC_ORDER_MOMENTS), 'mixed');
$id = in_int('fight', 0, $_GET);
$f = $id > 0 ? orders_fight($userid, $id) : null;
echo "<link href='" . ui_file('css/page/attack.css') . "' rel='stylesheet' /><h3>" . ($f === null ? 'Standing Orders' : 'The Fight You Missed') . "</h3>{$said}";
if ($id > 0 && $f === null) {
    echo "<p class='quiet'>That fight is not in the book. They are kept for a week, and only for whoever was in them.</p>";
}
if ($f !== null) {
    $r = orders_review($f);
    $f = orders_seen($f);
    $them = fight_name($f['attacker']);
    [$words, $tone] = orders_ended($f['state'], $f['ending']);
    echo "<section class='tale'><p class='tale-top'><b class='t-{$tone}'>{$words}.</b> <a href='viewuser.php?u={$f['attacker']}'>" . e($them) . '</a> came for you in ' . e(city_name($f['city'])) . ', ' . talk_when($f['ended']) . '. ' . ($r['rounds'] === 1 ? 'One round' : "{$r['rounds']} rounds") . ($r['cost'] > 0 ? ", and it cost them {$r['cost']}% of their health." : ', and you never touched them.') . "</p>
<div class='film-of'>" . fight_ring($f, $them, (string)$ir['username'], ['a' => $f['kit']['from'][0], 'd' => $f['kit']['from'][1]]) . "<button type='button' id='watch' class='ghost' hidden>Watch it from the start</button></div>
<div class='held'><table><caption>How your orders held</caption><thead><tr><th scope='col'>The moment</th><th scope='col'>Rounds</th><th scope='col'>You did</th><th scope='col'>They did</th></tr></thead><tbody>";
    foreach ($r['by'] as $m => [$plan, $rounds, $did, $took]) {
        echo "<tr><th scope='row'>" . MCC_ORDER_MOMENTS[$m][0] . '<small>' . MCC_ORDER_PLANS[$plan]['name'] . '</small></th><td>' . $rounds . '</td><td>' . number_format($did) . "</td><td" . ($took > $did ? " class='worse'" : '') . '>' . number_format($took) . '</td></tr>';
    }
    echo "</tbody></table><ul class='why'>";
    foreach ($r['said'] as [$is, $line]) {
        echo "<li class='w-{$is}'>" . ui_icon($is === 'good' ? 'check' : 'alert', 20) . "<span>{$line}</span></li>";
    }
    echo ($r['said'] ? '' : "<li><span>Blow for blow, and nothing to learn from it. It was who hit harder.</span></li>") . '</ul></div>' . fight_rounds($f, 'you', e($them), true) . '</section><h3>Standing Orders</h3>';
}
echo "<p class='lede'>How you fight when somebody comes for you and you are not there. Orders lean the odds and no more: whoever it is still sees each move coming, and the right answer to it still beats it.</p>";
$kit = fight_fighters([$userid], false, [$userid])[$userid]['kit'];
$slot = (string)array_key_first($kit['weapons']);
$form = '';
foreach (MCC_ORDER_MOMENTS as $m => [$title, $line]) {
    $picks = '';
    foreach (MCC_ORDER_PLANS as $k => $p) {
        $picks .= "<label><input type='radio' name='{$m}' value='{$k}'" . ($now[$m] === $k ? ' checked' : '') . ' /><span>' . ui_icon($p['icon'], 20) . "{$p['name']}</span></label>";
    }
    $form .= "<fieldset class='when when-{$m}'><legend>{$title}</legend><p>{$line}</p><div class='when-fig'>" . fight_figure($userid, $kit, $slot, '') . "</div><div class='picks'>{$picks}</div></fieldset>";
}
echo play_form('stance.php' . ($f !== null ? "?fight={$id}" : ''), 'stance', "<div class='whens'>{$form}</div><div class='give'><button type='submit' name='do' value='leave'>Leave these orders</button>" . ($orders !== null ? " <button type='submit' name='do' value='none' class='ghost'>Take them all back</button>" : '') . '<small>' . ($orders !== null ? 'You have orders standing.' : 'You have left none, which is the same as keeping it mixed throughout.') . '</small></div>', [], 'orders');
echo "<section class='means'><h4>What each one means</h4><p>Every ten moves you make against somebody your own size, and who it suits.</p><ul>";
$quick = 2 * (float)$ir['agility'] > 1.15 * ((float)$ir['strength'] + (float)$ir['guard']);
foreach (MCC_ORDER_PLANS as $k => $p) {
    $mix = orders_mix($k);
    $bar = $say = '';
    foreach (['strike' => 'plain strikes', 'heavy' => 'heavy', 'aim' => 'weak spot', 'guard' => 'guard'] as $move => $is) {
        $bar .= "<i class='m-{$move}' style='flex:" . number_format($mix[$move], 1, '.', '') . "'></i>";
        $say .= '<span><i class=\'m-' . $move . "'></i>" . number_format($mix[$move] / 10, 1) . " {$is}</span>";
    }
    echo '<li><h5>' . ui_icon($p['icon'], 22) . "{$p['name']}</h5><div class='mix'><div class='bar' aria-hidden='true'>{$bar}</div><p>{$say}</p></div><p class='suits'>" . ($k === 'mixed' ? 'What everybody does who has left no orders. A little more guard once you are hurt.' : "<b>Good against</b> {$p['good']} <b>Poor against</b> {$p['poor']}") . '</p></li>';
}
echo '</ul><p class="quick">' . ($quick ? 'You are quicker than you are strong or solid, which is what the weak spot asks for.' : 'You are no quicker than you are strong or solid, so the weak spot will pay you less than it pays some.') . ' You use whichever of your weapons does more to them. Your orders hold for every fight somebody else starts with you, whether it is a player or one of the city\'s residents.</p></section>';
$list = orders_fights($userid);
echo "<section class='came'><h4>Who came for you this week</h4>";
if (!$list) {
    echo "<p class='quiet'>Nobody, in seven days. Either they respect you or they have not heard of you.</p>";
} else {
    people_prime(array_column($list, 'attacker'));
    looks_prime(array_map('intval', array_column($list, 'attacker')));
    echo '<ol>';
    foreach ($list as $r) {
        [$words, $tone] = orders_ended((string)$r['state'], (string)$r['ending']);
        echo '<li' . ((int)$r['id'] === $id ? " class='on'" : '') . '>' . art_face_img((int)$r['attacker'], 44) . "<div><a href='viewuser.php?u={$r['attacker']}'>" . plate_name((int)$r['attacker'], (string)($r['username'] ?? 'someone')) . "</a><small><b class='t-{$tone}'>{$words}</b>, " . ((int)$r['turn'] === 1 ? 'one round' : "{$r['turn']} rounds") . ', ' . talk_when((int)$r['ended']) . "</small></div>"
            . ((int)$r['id'] === $id ? "<span class='tag'>On the screen</span>" : "<a class='btn ghost' href='stance.php?fight={$r['id']}'>See it</a>") . '</li>';
    }
    echo '</ol>';
}
echo '</section>';
if ($f !== null) {
    echo "<script src='" . ui_file('js/page/attack.js') . "' defer></script>";
}
$h->endpage();
