<?php
// How trade stands in each city, and why (engine/mods/BigMoneyCity.php). The setting is the short of it, for the bonus: read with all the others, so it costs no page a query
return [
'CREATE TABLE IF NOT EXISTS `v4_big_pulse` (
    `city` INT NOT NULL PRIMARY KEY,
    `mood` SMALLINT NOT NULL DEFAULT 0,
    `state` ENUM(\'slump\',\'even\',\'boom\') NOT NULL DEFAULT \'even\',
    `since` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `fed` INT UNSIGNED NOT NULL DEFAULT 0,
    `upto` INT UNSIGNED NOT NULL DEFAULT 0,
    `crack` INT UNSIGNED NOT NULL DEFAULT 0,
    `why` TEXT NOT NULL,
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_big_pulse', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_big_pulse')",
];
