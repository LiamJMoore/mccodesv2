<?php
declare(strict_types=1);

/**
 * LMCodes: a player's own bests. The size of a win is measured against what the same player has done before, and nothing else.
 *
 *     best_try($userid, 'crime', 4200);      // counts one try, keeps the best, and says so on the result if it was beaten
 *
 * It pays nothing and helps with nothing. It is said only after a few tries, so a beginner is not told it with every press, and
 * only when the old best is beaten by a tenth, so it stays worth hearing. The slot machines are measured in times the stake,
 * never in money: betting more does not make a better pull. The list is on the player's own record.php, and nobody else sees it.
 */
/** what => [on the record page, tries before it is said, the line on the result; {n} is the new best, {was} the old one] */
const MCC_BESTS = [
    'crime' => ['One crime', 10, '<b>The best crime on your record.</b> It was {was}.'],
    'clean' => ['Clean crimes in a row', 10, '<b>{n} clean ones before that, the longest run on your record.</b> It was {was}.'],
    'mug' => ['One pair of pockets', 10, '<b>The best pockets on your record.</b> It was {was}.'],
    'heist' => ['Your cut of one heist', 5, '<b>The best cut on your record.</b> It was {was}.'],
    'prowl' => ['Cash from one house at night', 5, '<b>The best house on your record.</b> It was {was}.'],
    'pull' => ['One pull of a machine', 10, '<b>The best pull on your record, {n}.</b> It was {was}.'],
];
const MCC_BEST_BY = 10;                    // percent it has to be beaten by before anybody says so

/** A best as it is read: money, times the stake, or a plain number. */
function best_show(string $what, int $n): string
{
    return match ($what) { 'clean' => number_format($n), 'pull' => number_format($n) . ' times the stake', default => money_formatter($n) };
}

/** What the books already know of somebody the first time they are asked: the best crime the ledger still has, and the best mugging. */
function best_before(int $userid, string $what): int
{
    global $db;
    return match ($what) {
        'crime' => (int)$db->value("SELECT MAX(`l`.`delta`) FROM `v3_ledger` AS `l` WHERE `l`.`userid` = ? AND `l`.`wallet` = 'money' AND `l`.`page` IN ('criminal.php', 'docrime.php') AND `l`.`note` IN (SELECT LEFT(`crimeNAME`, 80) FROM `crimes`)", [$userid], 0),
        'mug' => (int)$db->value("SELECT MAX(`stole`) FROM `attacklogs` WHERE `attacker` = ? AND `result` = 'won'", [$userid], 0),
        default => 0,
    };
}

/**
 * One more try at something, and what it came to. Of several at once each is counted, and an old best is beaten once.
 * With $later the news is kept until best_tell() asks for it: for a crew, where only one of them is at the keyboard.
 * Returns whether it was a best worth saying.
 */
function best_try(int $userid, string $what, int $n, bool $later = false): bool
{
    global $db;
    if ($db->exec('UPDATE `v4_bests` SET `tries` = `tries` + 1 WHERE `userid` = ? AND `what` = ?', [$userid, $what]) < 1) {
        // the first one. It is in the books by now, so they are asked for the best of the past only to know where to begin
        $db->exec('INSERT INTO `v4_bests` (`userid`, `what`, `best`, `tries`, `at`) VALUES (?, ?, ?, 1, ?) ON DUPLICATE KEY UPDATE `tries` = `tries` + 1', [$userid, $what, max($n, best_before($userid, $what)), time()]);
        return false;
    }
    if ($n < 1) {
        return false;
    }
    for ($i = 0; $i < 5; $i++) {
        $r = $db->row('SELECT `best`, `tries` FROM `v4_bests` WHERE `userid` = ? AND `what` = ?', [$userid, $what]);
        $was = (int)($r['best'] ?? 0);
        if ($r === null || $n <= $was) {
            return false;
        }
        $say = $was > 0 && (int)$r['tries'] > MCC_BESTS[$what][1] && $n * 100 >= $was * (100 + MCC_BEST_BY);
        if ($db->exec('UPDATE `v4_bests` SET `best` = ?, `was` = ?, `at` = ?, `told` = ? WHERE `userid` = ? AND `what` = ? AND `best` = ?', [$n, $was, time(), $say && $later ? 0 : 1, $userid, $what, $was]) === 1) {
            $say && !$later ? moment_note($userid, 'best', $what, [$n, $was]) : null;
            return $say;
        }
    }
    return false;
}

/** Say now what best_try() kept for later, once. */
function best_tell(int $userid, string $what): void
{
    global $db;
    $r = $db->row('SELECT `best`, `was` FROM `v4_bests` WHERE `userid` = ? AND `what` = ? AND `told` = 0', [$userid, $what]);
    if ($r !== null && $db->exec('UPDATE `v4_bests` SET `told` = 1 WHERE `userid` = ? AND `what` = ? AND `told` = 0', [$userid, $what]) === 1) {
        moment_note($userid, 'best', $what, [(int)$r['best'], (int)$r['was']]);
    }
}

/** The line on a result. */
function best_line(string $what, int $n, int $was): string
{
    return "<p class='mo-line mo-best'>" . ui_icon('trophy', 22) . '<span>' . strtr(MCC_BESTS[$what][2], ['{n}' => best_show($what, $n), '{was}' => best_show($what, $was)]) . '</span></p>';
}

/** The list on the player's own record: a section of the charge sheet, or '' while there is nothing in it. One query. */
function bests_sheet(int $userid): string
{
    global $db;
    $have = array_column($db->all('SELECT `what`, `best`, `at` FROM `v4_bests` WHERE `userid` = ? AND `best` > 0', [$userid]), null, 'what');
    $out = '';
    foreach (array_intersect_key(MCC_BESTS, $have) as $what => [$name]) {
        $at = (int)$have[$what]['at'];
        $out .= "<li><span>{$name}</span><b>" . best_show($what, (int)$have[$what]['best']) . '</b><small>' . ($at > 0 ? "<time datetime='" . date('Y-m-d', $at) . "'>" . date('j M', $at) . '</time>' : '') . '</small></li>';
    }
    return $out === '' ? '' : "<section class='bests' id='bests'><h4>Your best so far</h4><ul>{$out}</ul></section>";
}

fight_listen(function (array $winner, array $loser, string $how, array $result): ?string {
    if ($how === 'mug') {
        best_try((int)$winner['userid'], 'mug', (int)$result['stole']);
    }
    return null;
});
