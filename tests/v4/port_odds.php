<?php
/**
 * LMCodes: what the Port is worth, played out with the real functions:  php tests/v4/port_odds.php [jobs]
 * Prints one line of JSON. Run by tests/v4/port.py on a test game; it uses player 2 and puts nothing back.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
chdir(dirname(__DIR__, 2));
$MCC_BOOT = 'public';
require 'engine/boot.php';
ob_end_flush();
$jobs = (int)($argv[1] ?? 60);
$userid = 2;
$level = 20;
$db->run('UPDATE `users` SET `level` = ?, `location` = ? WHERE `userid` = 2', [$level, array_key_first(port_cities())]);
$usual = 10 * $level ** 1.5 * 1.5;                 // somebody who has trained a bit
$db->run('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ?, `labour` = ?, `IQ` = ? WHERE `userid` = 2', array_fill(0, 5, $usual));
$db->run('DELETE FROM `v4_port_jobs`');
$db->run("DELETE FROM `v4_port_boats` WHERE `userid` = 2");
$db->run("INSERT INTO `v4_port_boats` (`userid`, `type`, `name`, `bought`) VALUES (2, 'launch', 'Test', 0)");
$db->run("INSERT INTO `v4_port_wrecks` (`box`, `city`, `ship`, `what`, `loads`, `until`) VALUES (4000000000, ?, 1, 'silk', 12, ?) ON DUPLICATE KEY UPDATE `loads` = 12, `until` = VALUES(`until`)", [array_key_first(port_cities()), time() + 9999]);
$wreck = (int)$db->value('SELECT `id` FROM `v4_port_wrecks` WHERE `box` = 4000000000');
$box = (int)$db->value("SELECT `b`.`id` FROM `v4_port_boxes` AS `b` INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `b`.`call_id` WHERE `c`.`state` = 'in' AND `c`.`leaves` > ? AND `b`.`state` = 'aboard' LIMIT 1", [time() + 600]);
$out = [];
foreach (['lift', 'run', 'dive'] as $kind) {
    $r = ['away' => 0, 'caught' => 0, 'left' => 0, 'loads' => 0];
    for ($i = 0; $i < $jobs; $i++) {
        $by = ['lift' => ['fence', 'gate', 'water'], 'run' => ['shore', 'traffic', 'open'], 'dive' => ['']][$kind];
        $by = $by[$i % count($by)];
        $scenes = [];
        foreach (MCC_PORT_STAGES[$kind] as $stage) {
            $fits = array_keys(array_filter(port_scenes(), fn ($s) => $s['set'] === $stage && (!isset($s['by']) || in_array($stage === 'out' ? ['foot', 'car', 'boat'][$i % 3] : $by, $s['by'], true))));
            $scenes[] = $stage === '*' ? '*' : $fits[random_int(0, count($fits) - 1)];
        }
        $db->run("REPLACE INTO `v4_port_jobs` (`userid`, `serial`, `kind`, `ref`, `city`, `loads`, `room`, `edge`, `cargo`, `scenes`, `log`, `touched`) VALUES (2, 1, ?, ?, ?, ?, ?, ?, '[[\"rum\",4,4000]]', ?, '[]', ?)",
            [$kind, $kind === 'dive' ? $wreck : ($kind === 'lift' ? $box : (int)array_key_last(port_cities())), array_key_first(port_cities()), $kind === 'run' ? 4 : 0, $kind === 'lift' ? 4 : 5, 4 + MCC_PORT_HARD[$kind], json_encode($scenes), time()]);
        $db->run("UPDATE `users` SET `jail` = 0, `hospital` = 0, `money` = 1000000 WHERE `userid` = 2");
        $db->run("UPDATE `v4_port_boxes` SET `loads` = 12, `state` = 'aboard' WHERE `id` = ?", [$box]);
        $db->run('UPDATE `v4_port_wrecks` SET `loads` = 12 WHERE `id` = ?', [$wreck]);
        $db->run('UPDATE `v4_port_boats` SET `hull` = 100');
        $db->run('DELETE FROM `v4_heat` WHERE `userid` = 2');
        $db->run('DELETE FROM `v4_port_shed` WHERE `userid` = 2');
        while (($j = port_job(2)) !== null && $j['state'] === 'on') {
            $me = streets_player(2);
            if (MCC_PORT_STAGES[$kind][$j['step']] === '*') {          // take three, a fourth if it is quiet
                $key = $j['loads'] >= ($j['noise'] <= 1 ? 4 : ($j['noise'] <= 3 ? 3 : 2)) ? 'go' : '1';
            } elseif ($j['noise'] >= 5 && $j['loads'] === 0) {
                $key = 'leave';
            } else {
                $best = -99;
                foreach (port_scenes()[$j['scenes'][$j['step']]]['ways'] as $k => $w) {
                    $o = port_odds($j, $w, $me, true);
                    [$won, $lost] = array_map('intval', explode(' ', $w['f2']));
                    $tags = port_tags($w['f3']);
                    $cost = $won * $o['chance'] + ($lost + 0.7 * ($tags['drop'] ?? 0)) * (100 - $o['chance']);
                    if ($o['why'] === '' && -$cost > $best) {
                        [$best, $key] = [-$cost, $k];
                    }
                }
            }
            if (port_choose(2, $j['serial'], count($j['log']), (string)$key) !== null) {
                break;
            }
        }
        $j = port_job(2);
        $r[$j['state']] = ($r[$j['state']] ?? 0) + 1;
        $r['loads'] += $j['state'] === 'away' ? $j['loads'] : 0;
    }
    $out[$kind] = ['away' => round($r['away'] / $jobs, 2), 'caught' => round($r['caught'] / $jobs, 2), 'loads' => round($r['loads'] / $jobs, 2)];
}
// shares: bought blind, and by somebody who reads the signs, asks the clerk, and looks at what the next harbour is short of
[$blind, $wise, $n, $m] = [0, 0, 0, 0];
$day = date('Y-m-d');
$city = (int)array_key_last(port_cities());
for ($i = 0; $i < 4000; $i++) {
    $ship = random_int(1, count(MCC_PORT_SHIPS));
    foreach (port_fill($ship) as $slot => $b) {
        $b += ['id' => $i * 6 + $slot, 'slot' => $slot, 'state' => 'aboard', 'shares' => random_int(0, 6), 'loads' => max(0, 12 - max(0, random_int(-4, 3))), 'sign_a' => $b['a'], 'sign_b' => $b['b'], 'bits' => 3];
        if ($b['kind'] === 'contra' && random_int(1, 100) <= 40) {
            $b['state'] = 'seized';                      // about as often as customs open the right one before she sails
        }
        $pays = port_share_pays($b, $city, $day);
        $blind += $pays;
        $n++;
        $b['state'] = 'aboard';
        if (port_guess($b, $ship, 2)['goods'] >= 88 && ($b['paper'] === port_wants($city, $day) || $b['shares'] === 0)) {
            $wise += $pays;
            $m++;
        }
    }
}
$out['shares'] = ['blind' => round($blind / $n, 1), 'wise' => round($wise / max(1, $m), 1), 'found' => round($m / 4000, 2)];
$kinds = [];
foreach ([MCC_PORT_CONTRA, MCC_PORT_ODD] as $list) {
    $kinds[] = array_sum(array_column($list, 1)) / count($list);
}
$worth = 0.6 * 80 + 0.24 * $kinds[0] + 0.16 * $kinds[1];                  // of an average load, in percent: the mix the tempers give
$out['load'] = round($worth);
// a day: two lifts and a run that sells what they brought, six shares bought wisely, a tip on every other day, and the bribes
$day_loads = 2 * $out['lift']['loads'] * $worth / 100 * (0.6 * MCC_PORT_FENCE / 100 + 0.4 * $out['run']['away']) + 6 * MCC_PORT_SHARE * ($out['shares']['wise'] - 100) / 100 + 0.5 * MCC_PORT_TIP_PAYS + MCC_PORT_PILOT[0] - 2 * MCC_PORT_CLERK[0];
$out['day_loads'] = round($day_loads, 2);
$out['day_percent'] = round($day_loads * MCC_PORT_LOAD, 1);
foreach ([5, 20, 50] as $l) {
    $out['money'][$l] = (int)round($day_loads * port_load($l), -2);
}
echo json_encode($out), "\n";
