<?php
// Whoever trained before there was a ladder has every gym on it that their training had already earned, with nothing to pay,
// and starts in the best of them. All they did was done in the cellar. The numbers are those of MCC_GYMS on the day it was made.
return (function (): array {                 // in a function: the names in here must not land on those of whoever asks for the step
    $steps = [];
    $ladder = ['cellar' => 1, 'boiler' => 250, 'church' => 900, 'dockers' => 2500, 'canvas' => 5500, 'baths' => 10000, 'chain' => 18000, 'ormolu' => 32000];
    $from = array_values($ladder);
    foreach (array_keys($ladder) as $i => $gym) {
        $here = isset($from[$i + 1]) ? "`p`.`amount` < {$from[$i + 1]}" : '1';
        $did = $gym === 'cellar' ? '`p`.`amount`' : '0';
        $steps[] = "INSERT IGNORE INTO `v4_gym_members` (`userid`, `gym`, `joined`, `here`, `sessions`)
            SELECT `p`.`userid`, '{$gym}', UNIX_TIMESTAMP(), IF({$here}, 1, 0), LEAST({$did}, 4000000000) FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
            WHERE `p`.`stat` = 'gym' AND `p`.`amount` >= {$from[$i]}";
    }
    return $steps;
})();
