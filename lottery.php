<?php
declare(strict_types=1);
/**
 * LMCodes: the daily lottery. A book of tickets, a pot, and everybody who got lucky.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('lottery', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $n = in_int('tickets', 0, $_POST);
        $why = lotto_buy($userid, $n);
        $said = $why === null ? play_outcome('win', 'Bought ' . $n . ' ticket' . ($n === 1 ? '' : 's'), 'Do not lose ' . ($n === 1 ? 'it' : 'them') . '.', ['money' => -$n * MCC_LOTTO_TICKET]) : play_outcome('info', 'Not bought', e(html_entity_decode($why, ENT_QUOTES, 'ISO-8859-1')));
    }
}
$t = lotto_today($userid);
$left = (int)strtotime('tomorrow') - time();
$can = MCC_LOTTO_MAX_A_DAY - $t['mine'];
$odds = $t['mine'] > 0 && $t['tickets'] > 0 ? $t['mine'] / $t['tickets'] * 100 : 0;
echo "<h3>Lottery</h3><p class='lede'>One ticket is drawn at midnight. Whoever holds it takes the pot.</p>{$said}<section class='stall'><div class='pot'><p>Tonight&#39;s pot</p><b>" . money_formatter($t['pot']) . "</b><p>Drawn in <time data-left='{$left}' data-reload>" . gmdate('G:i:s', $left) . '</time>. ' . ($t['tickets'] === 0 ? 'Nobody has bought in yet.' : number_format($t['tickets']) . ' ticket' . ($t['tickets'] === 1 ? '' : 's') . ' sold to ' . number_format($t['players']) . ($t['players'] === 1 ? ' player.' : ' players.')) . ($t['people'] < 2 ? ' The house adds ' . money_formatter(MCC_LOTTO_HOUSE_ADDS) . ' as soon as two strangers are in.' : '') . "</p></div>
<div class='book'><p><b>{$t['mine']}</b> of " . MCC_LOTTO_MAX_A_DAY . ' tickets are yours' . ($t['mine'] ? ', a ' . ($odds >= 1 ? rtrim(rtrim(number_format($odds, 1), '0'), '.') : 'under 1') . '% chance as it stands.' : '.') . "</p><div class='leaves' role='img' aria-label='{$t['mine']} of " . MCC_LOTTO_MAX_A_DAY . " tickets bought'>" . str_repeat("<i class='on'></i>", min(MCC_LOTTO_MAX_A_DAY, $t['mine'])) . str_repeat('<i></i>', max(0, $can)) . '</div>';
if ($can > 0) {
    $token = request_csrf_code('lottery');
    $buy = '';
    foreach (array_unique([1, min(5, $can), $can]) as $n) {
        $buy .= "<button name='tickets' value='{$n}'" . ($n === 1 ? '' : " class='ghost'") . '>' . ($n === $can && $n > 1 ? "All {$n}" : $n) . '<small>' . money_formatter($n * MCC_LOTTO_TICKET) . '</small></button>';
    }
    echo play_form('lottery.php', 'lottery', $buy, [], 'buy', $token)
        . play_form('lottery.php', 'lottery', "<label for='some'>Or some other number</label><input type='number' id='some' name='tickets' min='1' max='{$can}' required /><button class='ghost'>Buy</button>", [], 'other', $token);
} else {
    echo '<p class="full">That is the whole book. Nothing to do now but wait.</p>';
}
echo "</div></section><p class='quiet'>" . MCC_LOTTO_POT_PERCENT . '% of ticket money goes into the pot and the house puts in ' . money_formatter(MCC_LOTTO_HOUSE_ADDS) . ' when at least two of the players in it are strangers to each other. Alone, or with nobody but your own household, you win back less than was paid. The rest is how the house stays a house.</p><h4>Recent draws</h4>';
$draws = $db->all('SELECT `d`.`day`, `d`.`tickets`, `d`.`players`, `d`.`pot`, `d`.`winner`, `u`.`userid`, `u`.`username` FROM `v3_lotto_draws` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`winner` ORDER BY `d`.`day` DESC LIMIT 10');
people_prime(array_column($draws, 'winner'));
if ($draws) {
    echo "<ol class='people'>";
    foreach ($draws as $d) {
        $day = strtotime($d['day']);
        echo people_row(['userid' => (int)$d['winner'], 'username' => $d['username']], number_format((int)$d['tickets']) . ' tickets in the drum, from ' . number_format((int)$d['players']) . ((int)$d['players'] === 1 ? ' player' : ' players'), '<b>' . money_formatter((int)$d['pot']) . '</b>',
            "<span class='day'><b>" . date('j', $day) . '</b>' . date('M', $day) . '</span>', (int)$d['winner'] === $userid);
    }
    echo '</ol>';
} else {
    echo talk_empty('ticket', 'No draws yet', 'The first one is at midnight, if anybody buys a ticket.');
}
$h->endpage();
