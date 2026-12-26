<?php
declare(strict_types=1);
/**
 * LMCodes: who runs the place. Every resident began with the same nothing, and this is what became of them: the government, the gangs, the companies,
 * the ten who count for most, and the record of what changed hands. Worked out in engine/mods/ResidentPower.php and drawn in PowerView.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$field = in_choice('f', array_keys(MCC_POWER_FIELDS), '', $_GET);
$all = in_int('all', 0, $_GET) === 1;
$page = max(1, in_int('p', 1, $_GET));
echo '<h3>The Pecking Order</h3>';
if ($page === 1) {
    $count = power_counted();
    $people = power_people();
    echo "<p class='lede'>" . ($count['here'] > 0 ? number_format($count['here']) . ' residents got off the same train with the same nothing. Nobody told them what to do about it. This is what became of them.' : 'Nobody lives here but players, so nobody else is in charge. Enjoy it.') . '</p>'
        . power_government_html(power_government()) . power_split_html($count)
        . '<section><h4>Whose word counts</h4>' . "<p class='quiet'>Clout comes from what they do, and a tenth of it wears off every week. The arrows are since Monday.</p>" . power_steps_html($people) . '</section>' . power_you_html($ir)
        . "<div class='pw-two'><section><h4>The biggest gangs</h4>" . power_gangs_html(power_gangs()) . '<p><a href="underworld.php">Who holds what in the underworld, and who pays them</a></p></section><section><h4>The biggest companies</h4>' . power_firms_html(power_firms()) . '</section></div>'
        . power_feuds_html(power_feuds(array_column($people, 'userid')));
    if ($count['money'] > 0 && $count['rich']) {
        [$id, $name, $has] = $count['rich'][0];
        echo "<p class='pw-rich'><b>" . round($count['ten'] * 100 / max(1, $count['all'] ?? $count['money']), 1) . "%</b> of all their money is with ten of them. <a href='viewuser.php?u=" . (int)$id . "'>" . e((string)$name) . '</a> has the most: ' . money_formatter((int)$has) . ', by the last count.</p>';
    }
}
echo power_record_html($field, $all, $page);
$h->endpage();
