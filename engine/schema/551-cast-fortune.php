<?php
// The Twelve come into money (engine/mods/CastFortune.php): once, and only in a city where they are already switched on. 1: to be done on their next round, 2: done
return [
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'cast_fortune', IF((SELECT MAX(`o`.`conf_value`) FROM `settings` AS `o` WHERE `o`.`conf_name` = 'cast_on') = '1', '1', '0'), 'string' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM (SELECT `conf_name` FROM `settings`) AS `s` WHERE `s`.`conf_name` = 'cast_fortune')",
];
