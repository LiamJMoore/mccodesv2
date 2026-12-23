<?php
declare(strict_types=1);
/**
 * LMCodes: merits. Four people in this city who owe you, and how much.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
/** Who does the favour, a face for them (any number art_face() takes), and what they say at each level from none to five. */
const MERIT_PEOPLE = [
    'daily' => ['Mr. Osk, night porter', 900210, ['I leave what I am told to leave.', 'I may have dropped something extra in yours.', 'You are never late. I notice that.', 'Mornings are better for seeing you.', 'I weigh the envelopes. Yours wins.', 'Take it. Ask nothing.']],
    'missions' => ['Dell Farrow, dispatcher', 900214, ['Three jobs, three prices.', 'You came back. Most do not.', 'I put your name nearer the top.', 'The good tickets go in your drawer.', 'Clients ask for you now.', 'Name it. Within reason.']],
    'auction' => ['Victor Lisle, auctioneer', 900223, ['The house takes its cut. Always has.', 'Call it a clerical error.', 'The house likes your things.', 'We might forget the last page of the bill.', 'You bring us better class of trouble.', 'Half the usual. Tell nobody.']],
    'loan' => ['Tomas Grieve, lender', 900249, ['Everybody pays the same.', 'You pay on time. It upsets my staff.', 'I tell people about you. As an example.', 'I sleep fine when you owe me.', 'Take your time. Not too much time.', 'For you, half. For my mother, more.']],
];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('merits', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $perk = in_str('perk', 20, '', $_POST);
        $why = merit_buy($userid, $perk);
        $said = $why === null ? play_outcome('win', 'Upgraded: ' . e(MCC_MERITS[$perk]['name']), e(MCC_MERITS[$perk]['does']) . ': ' . $db->value('SELECT `level` FROM `v3_merits` WHERE `userid` = ? AND `perk` = ?', [$userid, $perk]) * MCC_MERITS[$perk]['step'] . e(MCC_MERITS[$perk]['unit']) . ', for good.')
            : play_outcome('info', 'Not upgraded', e($why));
    }
}
$levels = merit_levels($userid);
$earned = merit_earned($userid);
$free = $earned - merit_spent($levels);
$token = request_csrf_code('merits');
echo "<header class='mer-top'><div><h3>Merits</h3><p class='lede'>Most <a href='achievements.php'>medals</a> earn you a merit; each says if it does. Spend them on people who remember a favour. What you buy here lasts for good.</p></div>
<p class='have' aria-label='{$free} merits to spend'><b>{$free}</b> to spend<small>{$earned} earned, " . merit_spent($levels) . " spent</small></p></header>{$said}<ul class='owed'>";
foreach (MCC_MERITS as $key => $m) {
    $lv = $levels[$key] ?? 0;
    [$person, $face, $lines] = MERIT_PEOPLE[$key] ?? ['A friend', 900300, []];
    $say = fn (int $n): string => $m['step'] * $n . e($m['unit']);
    $cost = $lv + 1;
    echo '<li>' . art_face_img($face, 108) . '<div class="who"><small>' . $person . '</small><h4>' . e($m['name']) . '</h4><q>' . ($lines[$lv] ?? $lines[0] ?? '') . "</q></div><div class='does'><p>" . e($m['does']) . '</p><b>' . ($lv ? $say($lv) : 'No change yet')
        . "</b><span class='notches' role='img' aria-label='Level {$lv} of " . MCC_MERIT_MAX_LEVEL . "'>" . str_repeat("<i class='on'></i>", $lv) . str_repeat('<i></i>', MCC_MERIT_MAX_LEVEL - $lv) . "</span></div><div class='buy'>";
    if ($lv >= MCC_MERIT_MAX_LEVEL) {
        echo "<span class='tag good'>At its highest</span>";
    } else {
        echo '<small>Next: ' . $say($cost) . '</small>' . ($free >= $cost
            ? play_form('merits.php', 'merits', '<button>Upgrade for ' . $cost . ($cost === 1 ? ' merit' : ' merits') . '</button>', ['perk' => $key], '', $token)
            : "<span class='needs'>Needs {$cost} merit" . ($cost === 1 ? '' : 's') . '</span>');
    }
    echo '</div></li>';
}
echo "</ul><p class='quiet'>Longer memories: <a href='family.php'>your family</a> and <a href='mastery.php'>the book of masters</a>.</p>";
if ($earned === 0) {
    echo "<p class='quiet'>The first medal takes ten crimes, or one fight won. <a href='achievements.php'>See them all</a></p>";
}
$h->endpage();
