<?php
declare(strict_types=1);
/**
 * The Tip: six heaps everybody digs in, and a place to throw things. The work is in engine/mods/Tip.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$city = (int)$ir['location'];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('tip', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (isset($_POST['throw'])) {
        $said = tip_throw((int)$userid, $city, in_int('throw', 0, $_POST), in_int('qty', 0, $_POST));
    } else {
        $r = tip_dig((int)$userid, $city, in_int('heap', -1, $_POST), in_int('seen', -1, $_POST));
        player_refresh();
        if (is_string($r)) {
            $said = play_outcome('info', 'You put the spade down', $r);
        } else {
            $gains = ['energy' => -MCC_TIP_ENERGY] + ($r['money'] > 0 ? ['money' => $r['money']] : []) + ($r['hurt'] > 0 ? ['hp' => -$r['hurt']] : []);
            $nail = $r['hurt'] > 0 ? ' There was a nail in it.' : '';
            $said = match (true) {
                $r['item'] !== null => play_outcome('win', e($r['item']['itmname']), "<span class='tip-got'>" . item_art($r['item'], 72) . '</span>' . ($r['by'] > 0 ? 'Somebody threw this away. More fool them.' : 'It only wants a wipe.') . $nail, $gains),
                $r['money'] > 0 => play_outcome('win', 'Down the back of something', 'Notes, damp but willing.' . $nail, $gains),
                default => play_outcome($r['hurt'] > 0 ? 'lose' : 'info', 'Nothing', ['Peelings.', 'A great deal of string.', 'Another, smaller tip.', 'A shoe. You look for the other one longer than you should.'][random_int(0, 3)] . $nail, $gains),
            };
        }
    }
}
$left = tip_left((int)$userid);
$token = request_csrf_code('tip');
$tired = (int)$ir['energy'] < MCC_TIP_ENERGY;
echo '<h3>The Tip</h3><p class="lede">Everything ' . e(city_name($city)) . " is finished with. Everybody digs in the same six heaps: the deeper it has been dug, the better the finds, and the rustier the nails. Every heap has a thing or two of its own that no shop sells.</p>{$said}
<p class='tip-day'><b>{$left}</b> " . ($left === 1 ? 'spadeful' : 'spadefuls') . ' left today, ' . MCC_TIP_ENERGY . " energy each</p><ul class='heaps'>";
foreach (tip_heaps($city) as $heap => $digs) {
    $depth = tip_depth($digs);
    $o = tip_odds($depth);
    echo '<li>' . tip_svg($heap, $depth) . '<div><h4>' . MCC_TIP_HEAPS[$heap][0] . '</h4><p>' . MCC_TIP_HEAPS[$heap][1] . "</p><span class='tip-deep' role='img' aria-label='Dug " . ($depth - 1) . ' of ' . MCC_TIP_DEEP . "'>";
    for ($i = 1; $i <= MCC_TIP_DEEP; $i++) {
        echo '<i' . ($i < $depth ? " class='on'" : ($i === $depth ? " class='next'" : '')) . '></i>';
    }
    echo "</span><small>{$o['find']}% to find something, {$o['cut']}% to find a nail</small></div>"
        . play_form('tip.php', 'tip', '<button' . ($depth === MCC_TIP_DEEP ? '' : " class='ghost'") . ($left < 1 || $tired ? ' disabled' : '') . '>Dig</button>', ['heap' => $heap, 'seen' => $digs], '', $token) . '</li>';
}
echo '</ul>' . ($left < 1 ? "<p class='quiet'>That is your lot until midnight.</p>" : ($tired ? "<p class='quiet'>You need " . MCC_TIP_ENERGY . ' energy to lift the spade.</p>' : ''));
$stacks = $db->all('SELECT iv.`inv_id`, iv.`inv_qty`, i.`itmname` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid` WHERE iv.`inv_userid` = ? AND iv.`inv_qty` > 0 ORDER BY i.`itmsellprice`, i.`itmname` LIMIT 200', [$userid]);
$there = (int)$db->value('SELECT COUNT(*) FROM `v4_tip` WHERE `city` = ?', [$city]);
echo "<section class='tip-throw'><h4>Throw something away</h4><p>" . ($there > 0 ? 'There ' . ($there === 1 ? 'is one thing' : "are {$there} things") . ' in there that somebody threw away.' : 'Nobody has thrown anything away here lately.')
    . ' You get nothing for it, and you cannot dig up your own.</p>';
if ($stacks) {
    $list = '';
    foreach ($stacks as $s) {
        $list .= "<option value='{$s['inv_id']}'>" . e($s['itmname']) . ($s['inv_qty'] > 1 ? ' &times;' . number_format((int)$s['inv_qty']) : '') . '</option>';
    }
    echo play_form('tip.php?do=throw', 'tip', "<label>What<select name='throw'>{$list}</select></label><label>How many<input type='number' name='qty' value='1' min='1' max='" . MCC_ITEM_MOST . "' inputmode='numeric' required /></label><button class='danger'>Throw it</button>", [], '', $token);
} else {
    echo "<p class='quiet'>Your bag is empty.</p>";
}
echo '</section>';
$h->endpage();
