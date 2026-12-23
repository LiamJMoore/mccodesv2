<?php
// What the night roads know of a player. Whoever has never been on them has no row.
$setting = fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
    "CREATE TABLE IF NOT EXISTS `v4_convoy_players` (
        `userid` INT NOT NULL PRIMARY KEY,
        `run` INT UNSIGNED NOT NULL DEFAULT 0,
        `wait` INT UNSIGNED NOT NULL DEFAULT 0,
        `free_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `quiet_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `runs` INT UNSIGNED NOT NULL DEFAULT 0,
        `clean` INT UNSIGNED NOT NULL DEFAULT 0,
        `beat` INT UNSIGNED NOT NULL DEFAULT 0,
        `robbed` INT UNSIGNED NOT NULL DEFAULT 0,
        `known` TEXT NOT NULL,
        `seen` VARCHAR(60) NOT NULL DEFAULT '',
        `hired` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    $setting('engine_convoy_rev', '1'),
    $setting('engine_convoy_due', '0'),
];
