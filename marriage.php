<?php
declare(strict_types=1);
/**
 * LMCodes: marriage. The proposal, the wedding, and the paperwork.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$wedding = false;
marriage_tidy($userid);
$plain = fn (string $why): string => e(html_entity_decode($why, ENT_QUOTES, 'ISO-8859-1'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['propose', 'withdraw', 'accept', 'decline', 'deposit', 'draw', 'movein', 'moveout', 'divorce'], '', $_POST);
    if (!verify_csrf_code('marriage', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } else {
        $who = in_int('who', 0, $_POST);
        $amount = in_int('amount', 0, $_POST);
        $no = null;                       // why not, if it did not happen
        [$tone, $title, $text, $gains] = match ($do) {
            'propose' => ($no = marriage_propose($userid, $who)) === null ? ['win', 'You asked', 'You have proposed. Now you wait.', ['money' => -MCC_RING_PRICE]] : null,
            'withdraw' => marriage_unpropose($userid, $userid) ? ['info', 'Never mind', 'Proposal withdrawn. The ring went back, and so did the money.', ['money' => MCC_RING_PRICE]] : ['info', 'Nothing to withdraw', 'You have no proposal out.', []],
            'decline' => marriage_unpropose($userid, $who) ? ['info', 'You said no', 'They have their ring money back. It is not much comfort.', []] : ['info', 'Too late', 'That proposal is no longer open.', []],
            'accept' => ($no = marriage_accept($userid, $who)) === null ? ['jackpot', 'You are married!', 'Two witnesses, one of them paid. Nobody ran.', []] : null,
            'deposit' => marriage_deposit($userid, $amount) ? ['win', 'Paid in', 'Paid into the joint account.', ['money' => -$amount]] : ['info', 'Not paid in', 'You do not have that much in your pocket.', []],
            'draw' => marriage_withdraw($userid, $amount) ? ['win', 'Taken out', 'Taken from the joint account.', ['money' => $amount]] : ['info', 'Not taken out', 'The joint account does not hold that much.', []],
            'movein' => ($no = marriage_move_in($userid)) === null ? ['win', 'You have moved in', 'Half the wardrobe is yours. The small half.', []] : null,
            'moveout' => marriage_move_out($userid) ? ['info', 'Back at your own place', 'It is quieter.', []] : ['info', 'Nothing to move', 'You were not living with your spouse.', []],
            'divorce' => empty($_POST['sure']) ? ['info', 'Not filed', 'Tick the box to confirm.', []] : (($no = marriage_divorce($userid)) === null ? ['lose', 'You are divorced', 'You each got half of the joint account and all of the blame.', ['money' => -MCC_DIVORCE_PRICE]] : null),
        } ?? ['info', 'Not this time', $plain((string)$no), []];
        $said = play_outcome($tone, $title, $text, $gains);
        $wedding = $do === 'accept' && $no === null;
    }
}
$token = request_csrf_code('marriage');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('marriage.php', 'marriage', $inner, ['do' => $do] + $more, $class, $token);
$sp = marriage_spouse($userid);
if ($sp !== null) {
    $spouse = (int)$sp['spouse'];
    $me = $db->row('SELECT `money`, `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
    $guest = $sp['own_will'] !== null;
    $hosting = marriage_is_guest($spouse);
    $days = intdiv(time() - (int)$sp['since'], 86400);
    // the photograph over the mantelpiece: a chapel window, the two of them, and rice on the day itself
    $rice = '';
    if ($wedding || time() - (int)$sp['since'] < 600) {
        for ($i = 0; $i < 34; $i++) {
            $rice .= "<i style='left:" . mt_rand(2, 97) . '%;--d:' . mt_rand(0, 22) / 10 . 's;--s:' . mt_rand(16, 30) / 10 . "s'></i>";
        }
    }
    $panes = '';
    foreach (['#A3322C', '#E3B53A', '#23486B', '#1F6B45', '#7C5A8C', '#C9793A'] as $i => $c) {
        $panes .= "<path d='M" . (50 + $i * 17) . " 150V" . [70, 44, 32, 32, 44, 70][$i] . "l17 " . [-26, -12, 0, 12, 26, 26][$i] . "V150z' fill='{$c}'/>";
    }
    echo "<h3 class='vh'>Marriage</h3><section class='chapel" . ($wedding ? ' today' : '') . "'><svg class='window' viewBox='0 0 200 160' aria-hidden='true'><path d='M46 152V74Q50 24 101 20Q152 24 156 74V152z' fill='#0B0908'/><clipPath id='arch'><path d='M50 148V74Q54 28 101 24Q148 28 152 74V148z'/></clipPath><g clip-path='url(#arch)'>{$panes}<path d='M50 100h102M50 124h102M101 24v124M67 40v110M84 24v124M118 24v124M135 40v110' stroke='#0B0908' stroke-width='3'/><circle cx='101' cy='66' r='19' fill='#E9DDBF' stroke='#0B0908' stroke-width='3'/><path d='M101 78l-10 -11q-3 -7 3 -9q5 -1 7 4q2 -5 7 -4q6 2 3 9z' fill='#A3322C'/></g></svg>
<div class='pair'><figure>" . art_face_img($userid, 148) . '<figcaption>' . perk_name($userid, (string)$ir['username']) . "</figcaption></figure><svg class='rings' viewBox='0 0 60 40' width='66' height='44' aria-hidden='true' fill='none' stroke-width='5'><circle cx='22' cy='20' r='14' stroke='#E3B53A'/><circle cx='38' cy='20' r='14' stroke='#C9CDD2'/><path d='M22 6a14 14 0 0 1 14 14' stroke='#E3B53A'/></svg><figure>" . art_face_img($spouse, 148) . "<figcaption><a href='viewuser.php?u={$spouse}'>" . perk_name($spouse, (string)$sp['username']) . '</a></figcaption></figure></div>'
        . ($rice !== '' ? "<div class='rice' aria-hidden='true'>{$rice}</div>" : '') . "<p class='plaque'>Married " . date('j F Y', (int)$sp['since']) . '. ' . ($days === 0 ? 'Today.' : ($days % 365 === 0 ? 'It is your anniversary. ' . intdiv($days, 365) . (intdiv($days, 365) === 1 ? ' year.' : ' years.') : ($days === 1 ? 'One day so far.' : number_format($days) . ' days so far.'))) . "</p></section>{$said}";
    $joint = marriage_joint($userid, $spouse);
    echo "<div class='two'><section><h4>Joint account</h4><p class='sum'>" . money_formatter($joint) . "</p><p class='sub'>Either of you can pay in or take out. It cannot be mugged. You have " . money_formatter((int)$me['money']) . ' on you.</p>'
        . $form('deposit', "<label for='payin'>Pay in</label><input type='text' inputmode='numeric' id='payin' name='amount' placeholder='$' autocomplete='off' /><button class='ghost'>Pay in</button>", [], 'cash')
        . ($joint > 0 ? $form('draw', "<label for='takeout'>Take out</label><input type='text' inputmode='numeric' id='takeout' name='amount' value='{$joint}' autocomplete='off' /><button class='ghost'>Take out</button>", [], 'cash') : '') . '</section><section><h4>Living together</h4>';
    $mine = $guest ? (int)$sp['own_will'] : (int)$me['maxwill'];
    $home = fn (int $will, string $whose, bool $lit): string => "<div class='home" . ($lit ? ' lit' : '') . "'><svg viewBox='0 0 80 62' aria-hidden='true'><path d='M6 30L40 6l34 24v30H6z' fill='#2B2B31'/><path d='M2 32L40 4l38 28' fill='none' stroke='#55555C' stroke-width='4'/><path d='M16 36h14v13H16zM50 36h14v13H50z' fill='" . ($lit ? '#E9B44C' : '#17171A') . "'/><path d='M34 40h12v20H34z' fill='#141416'/></svg><b>{$whose}</b><small>Will bar " . number_format($will) . '</small></div>';
    echo "<div class='homes'>" . $home($mine, 'Yours', !$guest) . $home($guest ? (int)$me['maxwill'] : (int)$sp['maxwill'], 'Theirs', $guest || !$hosting) . '</div>';
    if ($guest) {
        echo '<p class="sub">You live at theirs. Your own place is waiting; you cannot use the estate agent until you move back.</p>' . $form('moveout', "<button class='ghost'>Move back to my own place</button>");
    } elseif ($hosting) {
        echo '<p class="sub">They live with you. If you change house, theirs changes with it.</p>';
    } elseif ((int)$sp['maxwill'] > (int)$me['maxwill']) {
        echo '<p class="sub">Theirs is the better house. Move in and you take on its will bar. You keep your own and can go back whenever you like.</p>' . $form('movein', '<button>Move in with them</button>');
    } else {
        echo '<p class="sub">' . ((int)$sp['maxwill'] === (int)$me['maxwill'] ? 'Neither house is better than the other. Two addresses, then.' : 'Yours is the better house. They can move in with you from their own Marriage page.') . '</p>';
    }
    echo "</section></div><details class='end' id='divorce'><summary>It is not working out</summary><p>Filing costs " . money_formatter(MCC_DIVORCE_PRICE) . '. The joint account is split evenly, and anyone living with their spouse moves back to their own place.</p>'
        . $form('divorce', "<label class='sure'><input type='checkbox' name='sure' value='1' /> I am sure</label><button class='danger'>File for divorce</button>", [], 'file') . '</details>';
} else {
    $out = $db->row('SELECT `p`.`target`, `p`.`at`, `u`.`username` FROM `v3_proposals` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`target` WHERE `p`.`proposer` = ?', [$userid]);
    $in = $db->all('SELECT `p`.`proposer`, `p`.`at`, `u`.`username`, `u`.`level` FROM `v3_proposals` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`proposer` WHERE `p`.`target` = ? ORDER BY `p`.`at`', [$userid]);
    echo "<h3>Marriage</h3><p class='lede'>Somebody to split the bills with. You get a joint account nobody can mug, your names on each other&#39;s profiles, and the better of your two houses.</p>{$said}";
    foreach ($in as $p) {
        $them = ['who' => (int)$p['proposer']];
        echo "<section class='letter'>" . art_face_img((int)$p['proposer'], 104) . "<div><p class='said'>Will you marry me?</p><p><a href='viewuser.php?u={$p['proposer']}'>" . perk_name((int)$p['proposer'], (string)$p['username']) . "</a>, level {$p['level']}, has proposed to you.</p><div class='answer'>"
            . $form('accept', "<button class='big'>Say yes</button>", $them) . $form('decline', "<button class='ghost'>Say no</button>", $them) . '</div></div></section>';
    }
    // the box is open while there is a ring in it, shut once the ring is out with somebody
    $box = "<svg viewBox='0 0 200 150' aria-hidden='true'>" . ($out === null
        ? "<path d='M30 20h140l10 62H20z' fill='#4A1D20'/><path d='M42 28h116l8 48H34z' fill='#E9DDBF'/><path d='M20 82h160v50q0 8 -8 8H28q-8 0 -8 -8z' fill='#6E2D30'/><path d='M30 82h140v14H30z' fill='#D3C5A2'/><path d='M96 82h8v14h-8z' fill='#8A7C5C'/><circle cx='100' cy='70' r='23' fill='none' stroke='#E3B53A' stroke-width='7'/><path d='M88 38l6 -10h12l6 10l-12 14z' fill='#CFE6F2'/><path d='M94 28l6 10l6 -10M88 38h24M100 38v14' stroke='#7FA9BF' stroke-width='1.5' fill='none'/>"
        : "<path d='M24 60h152v72q0 8 -8 8H32q-8 0 -8 -8z' fill='#6E2D30'/><path d='M24 60q0 -14 14 -14h124q14 0 14 14v24H24z' fill='#4A1D20'/><path d='M92 78h16v14H92z' fill='#E3B53A'/>") . '</svg>';
    echo "<section class='jeweller'>{$box}<div>";
    if ($out !== null) {
        echo "<h4>The ring is out</h4><div class='waiting'>" . art_face_img((int)$out['target'], 56) . "<p>You asked <a href='viewuser.php?u={$out['target']}'>" . e((string)$out['username']) . '</a> ' . talk_ago((int)$out['at']) . '. They have not answered.</p></div>' . $form('withdraw', "<button class='ghost'>Withdraw the proposal</button>");
    } else {
        $to = in_int('to', 0, $_GET);
        echo '<h4>Propose</h4><p>A ring costs ' . money_formatter(MCC_RING_PRICE) . '. If they say no, or you lose your nerve first, you get it back.</p>'
            . $form('propose', "<label for='who'>Their player ID</label><input type='text' inputmode='numeric' id='who' name='who' value='" . ($to ?: '') . "' required autocomplete='off' /><button>Buy the ring and ask</button>", [], 'cash');
    }
    echo '</div></section>';
    if (!$in && $out === null) {
        echo "<p class='quiet'>Their ID is on their profile, after their name. <a href='usersonline.php'>Who is about</a></p>";
    }
}
$h->endpage();
