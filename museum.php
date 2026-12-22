<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: the museum. What the tunnels gave up, who finished which set first, and a desk for trading.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$tab = in_choice('t', ['trade'], 'cases', $_GET);
$here = $tab === 'trade' ? 'museum.php?t=trade' : 'museum.php';
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['show', 'sell', 'gild', 'offer', 'accept', 'decline', 'withdraw'], '', $_POST);
    $key = in_str('relic', 12, '', $_POST);
    if (!verify_csrf_code('museum', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'show') {
        $r = museum_show($userid, $key);
        if (is_string($r)) {
            $said = play_outcome('info', 'Nothing to hand over', $r);
        } elseif ($r['set'] === '') {
            $said = play_outcome('win', 'On display', relic_name($key) . ' is behind glass now, with a small card that says who brought it in. It says you.');
        } else {
            $said = play_outcome('jackpot', MCC_RELIC_SETS[$r['set']][0] . ': complete', ($r['first'] ? 'Nobody has done that before. Your name goes on the wall, at the top.' : 'Five out of five. There is a plaque with your name on it.') . ' The curator has a fund for this, and does not say where it comes from.', ['money' => $r['money'], 'crystals' => $r['crystals']]);
        }
    } elseif ($do === 'sell') {
        $r = museum_sell($userid, $key);
        $said = is_string($r) ? play_outcome('info', 'No sale', $r) : play_outcome('win', 'Sold to the desk', relic_name($key) . ' goes in a drawer marked ALSO.', ['money' => $r]);
    } elseif ($do === 'gild') {
        $why = museum_gild($userid, in_str('set', 12, '', $_POST));
        $said = $why === null ? play_outcome('win', 'Gilded', 'It catches the light now. That is all it does.', ['crystals' => -MCC_MUSEUM_GILT]) : play_outcome('info', 'Left as it is', $why);
    } elseif ($do === 'offer') {
        $why = museum_offer($userid, in_str('to', 60, '', $_POST), $key, in_str('want', 12, '', $_POST), in_int('price', 0, $_POST));
        $said = $why === null ? play_outcome('info', 'Offer sent', 'They have ' . MCC_MUSEUM_OFFER_DAYS . ' days to answer. Nothing changes hands until they do.') : play_outcome('info', 'Not sent', $why);
    } else {
        $why = museum_answer($userid, in_int('offer', 0, $_POST), $do);
        $said = $why !== null ? play_outcome('info', 'Nothing changed hands', $why)
            : ($do === 'accept' ? play_outcome('win', 'Done', 'Both halves crossed the counter at the same moment, which is how the desk likes it.') : play_outcome('info', $do === 'decline' ? 'Declined' : 'Withdrawn', 'Everybody keeps what they had.'));
    }
    if (function_exists('player_refresh')) {
        player_refresh();
    }
}
$mine = relics_of($userid);
$offers = museum_offers($userid);
$token = request_csrf_code('museum');
$shown = count(array_filter($mine, fn ($r) => $r['shown']));
$waiting = count(array_filter($offers, fn ($o) => (int)$o['receiver'] === $userid));
$sold = perk_used_today($userid, 'museum_sale');
echo "<h3>The Museum</h3>{$said}<p class='lede'>Everything here came out of <a href='under.php'>the tunnels</a> in somebody&#039;s bag. The museum prefers not to ask whose.</p>
<nav class='tabs' aria-label='Museum'><a href='museum.php'" . ($tab === 'cases' ? " class='on' aria-current='page'" : '') . ">The cases</a><a href='museum.php?t=trade'" . ($tab === 'trade' ? " class='on' aria-current='page'" : '') . '>The trading desk' . ($waiting > 0 ? " <span class='tag gold'>{$waiting}</span>" : '') . '</a></nav>';

if ($tab === 'cases') {
    $wall = museum_wall($userid);
    echo "<dl class='facts'><div><dt>On display from you</dt><dd>{$shown} of " . count(MCC_RELICS) . '</dd></div><div><dt>Sets finished</dt><dd>' . count(array_filter($wall, fn ($w) => $w['mine'] !== null)) . ' of ' . count(MCC_RELIC_SETS)
        . '</dd></div><div><dt>Spares the desk will buy today</dt><dd>' . max(0, MCC_MUSEUM_SALES - $sold) . "</dd></div></dl>
<p class='quiet'>What you put on display is the museum&#039;s for good. Finish a set and it pays once. Spares can be sold to the desk, or <a href='museum.php?t=trade'>traded</a>.</p>";
    foreach (MCC_RELIC_SETS as $set => [$name, $line, $money, $crystals]) {
        $w = $wall[$set];
        $first = $w['first'];
        $case = '';
        $done = 0;
        foreach (relics_by_set()[$set] as $key) {
            $m = $mine[$key] ?? ['qty' => 0, 'shown' => false];
            [, $grade, $rname, $rline] = MCC_RELICS[$key];
            $done += $m['shown'] ? 1 : 0;
            $act = '';
            if ($m['qty'] > 0 && !$m['shown']) {
                $act .= play_form('museum.php', 'museum', "<button id='show-{$key}' aria-label='Put on display: {$rname}'>Display</button>", ['do' => 'show', 'relic' => $key], '', $token);
            }
            if ($m['qty'] >= ($m['shown'] ? 1 : 2) && $sold < MCC_MUSEUM_SALES) {
                $act .= play_form('museum.php', 'museum', "<button class='ghost' id='sell-{$key}' aria-label='Sell a spare: {$rname}'>Sell " . money_formatter(MCC_MUSEUM_PRICES[$grade]) . '</button>', ['do' => 'sell', 'relic' => $key], '', $token);
            }
            $state = $m['shown'] ? 'On display' . ($m['qty'] > 0 ? ", {$m['qty']} spare" : '') : ($m['qty'] > 0 ? "You hold {$m['qty']}" : 'Not found');
            $seen = $m['shown'] || $m['qty'] > 0;
            $case .= "<li class='" . ($m['shown'] ? 'in' : ($seen ? 'held' : 'gap')) . "'><div class='plinth'>" . relic_svg($key, 72, $seen) . "</div><b>{$rname}</b>" . relic_grade($grade) . "<small>{$state}</small>" . ($seen ? "<p>{$rline}</p>" : '') . $act . '</li>';
        }
        $record = $first === null ? 'Nobody has finished this one. The wall is bare.'
            : 'First finished by ' . ($first['username'] !== null ? "<a href='viewuser.php?u={$first['userid']}'>" . e($first['username']) . '</a>' : 'somebody who has left town') . ', ' . date('j M Y', (int)$first['at']) . '. ' . ($w['count'] === 1 ? 'Nobody else has yet.' : number_format($w['count']) . ' have finished it.');
        $plaque = '';
        if ($w['mine'] !== null) {
            $gilt = (int)$w['mine']['gilt'] === 1;
            $plaque = "<div class='brass" . ($gilt ? ' gilt' : '') . "'><b>" . e($ir['username']) . '</b><span>' . ((int)$first['userid'] === $userid ? 'First to finish, ' : 'Finished ') . date('j M Y', (int)$w['mine']['at']) . '</span></div>'
                . ($gilt ? '' : play_form('museum.php', 'museum', "<button class='ghost' id='gild-{$set}'>Gild it: " . MCC_MUSEUM_GILT . ' crystals</button>', ['do' => 'gild', 'set' => $set], '', $token));
        }
        echo "<section class='case'><header><div><h4>{$name}</h4><p>{$line}</p></div><div class='prize'>" . ($plaque !== '' ? $plaque : "<b>{$done} of 5</b><span>Pays " . money_formatter($money) . " and {$crystals} crystals</span>") . "</div></header><ul>{$case}</ul><p class='record'>" . ui_icon('trophy', 16) . "<span>{$record}</span></p></section>";
    }
    $h->endpage();
    exit;
}

// the trading desk
$in = $out = '';
foreach ($offers as $o) {
    $to_me = (int)$o['receiver'] === $userid;
    $pay = $o['want'] !== '' ? "<div class='half'>" . relic_svg($o['want'], 56) . '<b>' . relic_name($o['want']) . '</b>' . relic_grade(MCC_RELICS[$o['want']][1]) . '</div>' : "<div class='half'><strong>" . money_formatter((int)$o['price']) . '</strong><b>Cash</b></div>';
    $give = "<div class='half'>" . relic_svg($o['give'], 56) . '<b>' . relic_name($o['give']) . '</b>' . relic_grade(MCC_RELICS[$o['give']][1]) . '</div>';
    $who = $to_me ? "<a href='viewuser.php?u={$o['sender']}'>" . e($o['from_name']) . '</a>' : "<a href='viewuser.php?u={$o['receiver']}'>" . e($o['to_name']) . '</a>';
    $can = $o['want'] === '' || ($mine[$o['want']]['qty'] ?? 0) > 0;
    $row = "<li class='swap'><p>" . ($to_me ? "{$who} offers" : "You offered {$who}") . ', ' . notify_ago((int)$o['at']) . "</p><div class='halves'>{$give}<span>for</span>{$pay}</div><div class='answers'>";
    if ($to_me) {
        $row .= ($can ? play_form($here, 'museum', "<button id='yes-{$o['id']}'>Accept</button>", ['do' => 'accept', 'offer' => $o['id']], '', $token) : "<small>You have no loose one to give.</small>")
            . play_form($here, 'museum', "<button class='ghost' id='no-{$o['id']}'>Decline</button>", ['do' => 'decline', 'offer' => $o['id']], '', $token);
        $in .= $row . '</div></li>';
    } else {
        $out .= $row . play_form($here, 'museum', "<button class='ghost' id='back-{$o['id']}'>Withdraw</button>", ['do' => 'withdraw', 'offer' => $o['id']], '', $token) . '</div></li>';
    }
}
echo "<p>One thing for one thing, or for cash. The desk moves both halves at once or neither, so nobody has to go first. Relics on display are not for trading.</p>
<h4>Offers to you</h4>" . ($in !== '' ? "<ul class='swaps'>{$in}</ul>" : "<p class='quiet'>Nobody wants anything of yours just now.</p>");
$have = '';
foreach (MCC_RELICS as $key => $r) {
    $q = $mine[$key]['qty'] ?? 0;
    if ($q > 0) {
        $have .= "<option value='{$key}'>{$r[2]} (" . MCC_RELIC_GRADES[$r[1]] . ($q > 1 ? ", {$q} held" : '') . ')</option>';
    }
}
echo '<h4>Make an offer</h4>';
if ($have === '') {
    echo "<p class='quiet'>You have nothing loose to trade. <a href='under.php'>There is more where that came from</a>.</p>";
} else {
    $want = "<option value=''>Nothing: I want cash</option>";
    foreach (relics_by_set() as $set => $keys) {
        $want .= "<optgroup label='" . MCC_RELIC_SETS[$set][0] . "'>";
        foreach ($keys as $key) {
            $want .= "<option value='{$key}'>" . relic_name($key) . (($mine[$key]['shown'] ?? false) || ($mine[$key]['qty'] ?? 0) > 0 ? '' : ' - you need this') . '</option>';
        }
        $want .= '</optgroup>';
    }
    $to = e(in_str('to', 60, '', $_GET));
    echo play_form($here, 'museum', "<label>Who to<input type='text' name='to' value='{$to}' maxlength='60' required autocomplete='off' /></label><label>You give<select name='relic'>{$have}</select></label><label>You want<select name='want'>{$want}</select></label>
<label>Or cash<input type='number' name='price' min='0' max='" . MCC_MUSEUM_MAX_PRICE . "' value='0' inputmode='numeric' /></label><button id='send'>Send the offer</button>", ['do' => 'offer'], 'bid', $token);
}
echo '<h4>Offers you have out</h4>' . ($out !== '' ? "<ul class='swaps'>{$out}</ul>" : "<p class='quiet'>None. You can have " . MCC_MUSEUM_OFFERS . ' out at a time.</p>');
$h->endpage();
