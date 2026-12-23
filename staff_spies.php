<?php
declare(strict_types=1);
/**
 * LMCodes: staff, double agents and treaties (engine/mods/Spies.php and Pacts.php): who is in whose gang for whom and since when,
 * the hearings that are on, and every treaty with what the city holds for it. Either can be undone, and the money goes back where it
 * came from. Nothing here is shown to anybody's gang.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('administrator');
$said = '';
if (staff_sent('staff_spies', $said)) {
    $do = in_choice('do', ['end', 'void'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    if ($do === 'end') {
        $r = spy_void($id);
        $said = is_string($r) ? staff_error($r) : staff_done('Over. Nobody is paid' . ((int)$r['purse'] > 0 ? ', and ' . money_formatter((int)$r['purse']) . ' is back in the vault it came from' : '') . '.');
        is_string($r) || staff_log("Ended the stay of player {$id} in " . gang_plain($r['target_name']) . ", for " . ((int)$r['home'] > 0 ? gang_plain($r['home_name']) : 'the stationer'));
    } elseif ($do === 'void') {
        $p = pact_void($id);
        $said = $p === null ? staff_error('That one is over already.') : staff_done('Set aside. ' . money_formatter((int)$p['held_a'] + (int)$p['held_b'] + (int)$p['held_d']) . ' has gone back to the two vaults.');
        $p !== null && staff_log("Set aside treaty {$id} between " . gang_plain($p['a_name']) . ' and ' . gang_plain($p['b_name']));
    }
}
$token = request_csrf_code('staff_spies');
$who = fn (int $u, ?string $n): string => "<a href='staff_player.php?u={$u}'>" . e($n ?? "Player {$u}") . '</a>';
$gang = fn (int $g, string $n): string => $g > 0 ? "<a href='gangs.php?action=view&amp;ID={$g}'>" . e(gang_plain($n)) . '</a>' : 'The stationer';
$agents = array_map(fn (array $s): array => [$who((int)$s['userid'], $s['username']), $gang((int)$s['home'], $s['home_name']), $gang((int)$s['target'], $s['target_name']),
    match ($s['state']) { 'asked' => 'Asked ', 'out' => 'On the doorstep since ', default => 'Inside since ' } . date('j M, H:i', (int)$s[['asked' => 'asked', 'out' => 'went'][$s['state']] ?? 'joined']),
    (int)$s['points'], (int)$s['purse'] > 0 ? money_formatter((int)$s['purse']) : 'None', staff_button('staff_spies.php', 'staff_spies', 'End it', ['do' => 'end', 'id' => (int)$s['userid']], 'danger', $token)],
    $db->all("SELECT `s`.*, `u`.`username` FROM `v4_spies` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`live` = 1 AND `s`.`role` = 'spy' ORDER BY `s`.`home` = 0, `s`.`id` DESC LIMIT 60"));
$hearings = array_map(fn (array $r): array => [$gang((int)$r['gang'], (string)($r['gangNAME'] ?? 'Gone')), $who((int)$r['accused'], $r['name']), $who((int)$r['caller'], $r['caller_name']), "{$r['yes']} to {$r['no']}",
    (int)$r['live'] === 1 ? 'Until ' . date('j M, H:i', (int)$r['ends']) : ['guilty' => 'It was them', 'wrong' => 'It was not them', 'clear' => 'Cleared', 'ran' => 'Did not wait'][$r['state']] . ', ' . date('j M', (int)$r['ends'])],
    $db->all('SELECT `h`.*, `g`.`gangNAME` FROM `v4_spy_hearings` AS `h` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` ORDER BY `h`.`live` = 1 DESC, `h`.`id` DESC LIMIT 20'));
$pacts = array_map(function (array $p) use ($gang, $token): array {
    $held = (int)$p['held_a'] + (int)$p['held_b'] + (int)$p['held_d'];
    return [$gang((int)$p['a'], $p['a_name']) . '<br />' . $gang((int)$p['b'], $p['b_name']), e(ucfirst(implode(', ', pact_short($p)))) . ((int)$p['hidden'] === 1 ? '<br /><small>A quiet one</small>' : ''),
        $p['state'] === 'offer' ? 'Offered ' . date('j M', (int)$p['offered']) : ($p['notice'] !== '' ? 'Notice given, until ' : 'Until ') . date('j M, H:i', (int)$p['ends']),
        $held > 0 ? money_formatter($held) . '<br /><small>' . money_formatter((int)$p['held_a']) . ' and ' . money_formatter((int)$p['held_b']) . ' in bonds' . ((int)$p['held_d'] > 0 ? ', ' . money_formatter((int)$p['held_d']) . ' in dowry' : '') . '</small>' : 'Nothing',
        $p['state'] === 'on' ? staff_button('staff_spies.php', 'staff_spies', 'Set it aside', ['do' => 'void', 'id' => (int)$p['id']], 'danger', $token) : ''];
}, $db->all("SELECT * FROM `v4_pacts` WHERE `state` IN ('on', 'offer') ORDER BY `state` = 'on' DESC, `id` DESC LIMIT 60"));
echo staff_page_head('Spies and treaties', 'Who is in whose gang for whom, and what the gangs have signed. Ending a stay sends them home and the purse back, unpaid; setting a treaty aside gives each side back what it put up. No gang is told that it had a spy.') . $said
    . '<h4>Double agents</h4>' . staff_table(['Who', 'For', 'In', 'Since', 'Points', 'Purse', ''], $agents, 'Everybody is who they say they are.')
    . '<h4>Hearings</h4>' . staff_table(['Gang', 'In the chair', 'Called by', 'Votes', 'How it stands'], $hearings, 'The chairs are where they belong.')
    . '<h4>Treaties</h4>' . staff_table(['Between', 'Terms', 'Stands', 'Held by the city', ''], $pacts, 'Nobody has signed anything.');
$h->endpage();
