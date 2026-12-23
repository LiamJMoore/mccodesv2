<?php
declare(strict_types=1);
/**
 * LMCodes: what staff have decided about you, why, and one appeal against each. Open from federal jail too (header.php).
 */
global $db, $h, $ir, $userid;
require_once('globals.php');

$said = '';
if (staff_sent('appeal', $said)) {
    $why = staff_appeal(in_int('act', 0, $_POST), (int)$userid, in_str('text', 8000, '', $_POST));
    $said = $why === null ? play_outcome('win', 'Your appeal is in', 'Somebody other than whoever decided will read it. You will get an event either way.') : play_outcome('info', 'Not sent', e($why));
}
$list = staff_record_of((int)$userid);
$proof = proof_of('prACT', array_column($list, 'id'));
$one = in_int('id', 0, $_GET);
echo "<h3>Decisions about you</h3><p class='lede'>Everything staff have done to this account, and why. You can appeal each once, and somebody else hears it.</p>{$said}";
if (!$list) {
    echo talk_empty('check', 'A clean record', 'Staff have never had a word with you.');
} else {
    $token = request_csrf_code('appeal');
    echo "<ol class='dec'>";
    foreach ($list as $a) {
        $id = (int)$a['id'];
        $gone = (int)$a['undone'] > 0;
        echo "<li id='d{$id}'" . ($gone ? " class='gone'" : '') . '><b>You ' . MCC_STAFF_ACTS[$a['kind']][3] . ((int)$a['amount'] > 0 ? ' for ' . staff_amount($a['kind'], (int)$a['amount']) : '') . '</b> <time>' . date('j F Y, H:i', (int)$a['at']) . '</time><p>' . text_show((string)$a['reason']) . '</p>' . proof_own($proof[$id] ?? [], (int)$userid);
        if ($a['appeal'] !== null) {
            echo "<div class='dec-ap'><p><b>You appealed.</b> " . text_show((string)$a['appeal_text']) . '</p><p><b>' . ['waiting' => 'Waiting to be heard.', 'won' => 'Upheld: the decision was taken back.', 'stands' => 'Heard: the decision stands.'][$a['appeal']] . '</b> ' . text_show((string)$a['answer']) . '</p></div>';
        } elseif ($gone) {
            echo "<p class='quiet'>Staff took this back. It no longer counts.</p>";
        } else {
            echo "<details" . ($one === $id ? ' open' : '') . "><summary>Appeal</summary><form action='decisions.php?id={$id}' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><input type='hidden' name='act' value='{$id}' /><label for='ap{$id}'>What did they get wrong? You have one go, so say all of it.</label><textarea id='ap{$id}' name='text' rows='5' maxlength='1500'>"
                . (in_int('act', 0, $_POST) === $id ? e(in_str('text', 8000, '', $_POST)) : '') . '</textarea><button>Send the appeal</button></form></details>';
        }
        echo '</li>';
    }
    echo "</ol><p class='quiet'>What was reported is kept with a decision for a year, so that whoever hears an appeal can read it, and is then deleted. Who reported it is never said.</p>";
}
$h->endpage();
