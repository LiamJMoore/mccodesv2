<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the darkroom (engine/mods/Dirt.php): every photograph anybody holds of anybody, every demand, and the means to take
 * either away. And who has a press, and how much false money is about. ?ask=<number> finds the demand a report is about.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('administrator');
$said = '';
if (staff_sent('staff_dirt', $said)) {
    $do = in_choice('do', ['void', 'press', 'city'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    if ($do === 'void') {
        $done = dirt_void($id);
        $said = $done ? staff_done('Taken away. Nobody pays, and nothing is printed.') : staff_error('That one is over already.');
        $done && staff_log("Took away photograph {$id} in the darkroom");
    } elseif ($do === 'press') {
        $n = $db->exec("UPDATE `v4_funny` SET `quality` = 0, `hand` = '', `notes` = 0, `paper` = 0, `run_n` = 0, `run_due` = 0, `told` = 1, `strays` = '[]' WHERE `userid` = ?", [$id]);
        $said = $n === 1 ? staff_done('The plate, the paper and the notes are gone.') : staff_error('They have nothing.');
        $n === 1 && staff_log("Took away the press and the false notes of player {$id}");
    } elseif ($do === 'city') {
        $db->exec('UPDATE `v4_funny_city` SET `about` = 0, `at` = ? WHERE `city` = ?', [time(), $id]);
        staff_log("Cleared the false notes about in city {$id}");
        $said = staff_done('Cleared.');
    }
}
$token = request_csrf_code('staff_dirt');
$ask = in_int('ask', 0, $_GET);
$who = fn (int $u, ?string $n): string => $u > 0 ? "<a href='staff_player.php?u={$u}'>" . e($n ?? "Player {$u}") . '</a>' : 'Computer-run';
$rows = [];
foreach ($db->all("SELECT `d`.*, `t`.`username` AS `t_name`, `h`.`username` AS `h_name`, `a`.`id` AS `ask`, `a`.`want`, `a`.`sum`, `a`.`state` AS `a_state` FROM `v4_dirt` AS `d` LEFT JOIN `users` AS `t` ON `t`.`userid` = `d`.`target` LEFT JOIN `users` AS `h` ON `h`.`userid` = `d`.`holder`
        LEFT JOIN `v4_dirt_asks` AS `a` ON `a`.`dirt` = `d`.`id` WHERE " . ($ask > 0 ? '`a`.`id` = ?' : '? = 0 AND (`d`.`target` > 0 OR `d`.`state` = \'out\')') . ' ORDER BY `d`.`id` DESC LIMIT 60', [$ask]) as $r) {
    $live = in_array($r['state'], ['held', 'out', 'sale'], true);
    $rows[] = [(int)$r['id'], $who((int)$r['holder'], $r['h_name']), ((int)$r['target'] > 0 ? $who((int)$r['target'], $r['t_name']) : e(dirt_npc($r['who'])['name'])) . '<br /><small>' . e(dirt_caption($r)) . '</small>',
        $r['ask'] === null ? 'Nothing' : "{$r['ask']}: " . e(DIRT_WANTS[$r['want']]) . ((int)$r['sum'] > 0 ? ', ' . money_formatter((int)$r['sum']) : '') . ', ' . e($r['a_state']), e($r['state']), $live ? staff_button('staff_dirt.php', 'staff_dirt', 'Take it away', ['do' => 'void', 'id' => (int)$r['id']], 'danger', $token) : ''];
}
$presses = array_map(fn (array $r): array => [$who((int)$r['userid'], $r['username']), (int)$r['quality'], e(city_name((int)$r['city'])), (int)$r['notes'], (int)$r['passed'] . ' for ' . money_formatter((int)$r['made']), (int)$r['caught'], staff_button('staff_dirt.php', 'staff_dirt', 'Take it all away', ['do' => 'press', 'id' => (int)$r['userid']], 'danger', $token)],
    $db->all('SELECT `f`.*, `u`.`username` FROM `v4_funny` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`quality` > 0 OR `f`.`notes` > 0 ORDER BY `f`.`made` DESC LIMIT 40'));
$cities = array_map(fn (array $r): array => [e(city_name((int)$r['city'])), (int)round(funny_left((int)$r['about'] / 100, time() - (int)$r['at'])), funny_others((int)$r['city'], time()), staff_button('staff_dirt.php', 'staff_dirt', 'Clear', ['do' => 'city', 'id' => (int)$r['city']], 'ghost', $token)], $db->all('SELECT * FROM `v4_funny_city` ORDER BY `about` DESC LIMIT 20'));
echo staff_page_head('The darkroom and funny money', 'Everything anybody holds on a player here. Demands are made of lines we wrote, so there are no words of theirs to read. The switch for all of it is on the Today page.') . $said
    . '<h4>Photographs' . ($ask > 0 ? ", demand {$ask}" : '') . '</h4>' . staff_table(['No.', 'Held by', 'Of', 'Demand', 'State', ''], $rows, 'Nobody has anything on anybody.')
    . '<h4>Presses</h4>' . staff_table(['Player', 'Plate', 'City', 'Notes', 'Passed', 'Caught', ''], $presses, 'No presses.') . '<h4>False notes about</h4>' . staff_table(['City', 'By players', 'By nobody in particular', ''], $cities, 'None passed yet.');
$h->endpage();
