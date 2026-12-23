<?php
/**
 * Where new players stop (engine/mods/Newcomers.php): when each step of the first hour was finished, and 'back' for a player who was
 * about on the day after they came. The setting says since when both are written down.
 */
return [
    'CREATE TABLE IF NOT EXISTS `v4_newcomer_steps` (
        `userid` INT NOT NULL,
        `step` VARCHAR(20) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `step`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_newcomers_from', UNIX_TIMESTAMP(), 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_newcomers_from')",
    // accounts the owner has said are only for trying things out: their numbers, with commas
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_newcomers_out', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_newcomers_out')",
];
