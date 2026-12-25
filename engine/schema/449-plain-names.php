<?php
// A name may hold plain spaces only (MCC_NAME_RULE in engine/mods/Signin.php). One that was given a tab or a new line looks like somebody
// else's, so each of those becomes a space; an underscore if that name is taken; and the player's number is added if that is taken too.
// The login name is another column and stays as it is.
return (function (): array {                 // in a function: the names in here must not land on those of whoever asks for the step
    $plain = function (string $in): string {
        $out = '`b`.`username`';
        foreach ([...range(1, 31), 127] as $n) {
            $out = "REPLACE({$out}, CHAR({$n} USING ascii), '{$in}')";
        }
        return $out;
    };
    $steps = [];
    foreach ([$plain(' '), $plain('_'), "CONCAT(LEFT({$plain('_')}, 20), '_', `b`.`userid`)"] as $name) {
        // of two who would come out the same, the older account goes first and the other is left for the next line
        $steps[] = "UPDATE `users` AS `u`
            INNER JOIN (SELECT MIN(`b`.`userid`) AS `id`, {$name} AS `fresh` FROM `users` AS `b` WHERE BINARY `b`.`username` <> BINARY {$plain(' ')} GROUP BY `fresh`) AS `w` ON `w`.`id` = `u`.`userid`
            LEFT JOIN `users` AS `o` ON `o`.`username` = `w`.`fresh` AND `o`.`userid` <> `u`.`userid`
            SET `u`.`username` = `w`.`fresh` WHERE `o`.`userid` IS NULL";
    }
    return $steps;
})();
