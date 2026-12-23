<?php
// Who is on each train and on which side, what each player is to the railway, and the settings that say what is on without a query.
$setting = fn (string $name, string $value, string $type): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', '{$type}' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
    "CREATE TABLE IF NOT EXISTS `v4_rail_crew` (
        `train` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `side` ENUM('g','r') NOT NULL,
        `band` INT UNSIGNED NOT NULL DEFAULT 0,
        `level` SMALLINT UNSIGNED NOT NULL,
        `bond` INT UNSIGNED NOT NULL DEFAULT 0,
        `there` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `joined` INT UNSIGNED NOT NULL,
        `paid` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`train`, `userid`),
        KEY `mine` (`userid`, `train`),
        KEY `of_band` (`band`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_rail_players` (
        `userid` INT NOT NULL PRIMARY KEY,
        `train` INT UNSIGNED NOT NULL DEFAULT 0,
        `free_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `safe` INT UNSIGNED NOT NULL DEFAULT 0,
        `robbed` INT UNSIGNED NOT NULL DEFAULT 0,
        `unseen` INT UNSIGNED NOT NULL DEFAULT 0,
        `wall_until` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    $setting('engine_rail_due', '0', 'int'),              // when something next has to happen on the line
    $setting('engine_rail_rev', '0', 'int'),              // goes up whenever something has: pages that are watching ask for this (live.php)
    $setting('engine_rail_now', '', 'string'),            // until|what the skyline says, while a train is being robbed
];
