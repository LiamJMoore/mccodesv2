<?php
// What people go out and do while something is over the city (engine/mods/Tonight.php): one row before it turns and one after, for each player.
return [
    'CREATE TABLE IF NOT EXISTS `v4_tonight` (
        `mark` VARCHAR(24) NOT NULL,
        `userid` INT NOT NULL,
        `part` TINYINT NOT NULL,
        `way` TINYINT NOT NULL,
        `ok` TINYINT NOT NULL DEFAULT 0,
        `line` TINYINT NOT NULL DEFAULT 0,
        `turn` TINYINT NOT NULL DEFAULT 0,
        `money` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`mark`, `userid`, `part`),
        KEY `lately` (`mark`, `at`),
        KEY `old` (`at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // "mark:turn:by:opened" of the one that is on. No query is needed to read it, as every page has the settings
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_tonight', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_tonight')",
];
