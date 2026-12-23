<?php
// The kind of person a player's character is (engine/mods/Nature.php). A row is made the first time the city has something to say about somebody
return [
"CREATE TABLE IF NOT EXISTS `v4_nature` (
    `userid` INT NOT NULL PRIMARY KEY,
    `made` INT NOT NULL DEFAULT 0,
    `settled` INT NOT NULL DEFAULT 0,
    `met` INT NOT NULL DEFAULT 0,
    `lead` VARCHAR(8) NOT NULL DEFAULT '',
    `beside` VARCHAR(8) NOT NULL DEFAULT '',
    `turned` INT NOT NULL DEFAULT 0,
    `state` TEXT NULL,
    `habits` VARCHAR(1000) NOT NULL DEFAULT '',
    `named` VARCHAR(4000) NOT NULL DEFAULT '',
    `offer` VARCHAR(16) NOT NULL DEFAULT '',
    `offered` INT NOT NULL DEFAULT 0,
    `alias` VARCHAR(16) NOT NULL DEFAULT '',
    `walk` VARCHAR(16) NOT NULL DEFAULT '',
    `motto` VARCHAR(16) NOT NULL DEFAULT '',
    `catch` VARCHAR(700) NOT NULL DEFAULT '',
    `win` VARCHAR(700) NOT NULL DEFAULT '',
    `lose` VARCHAR(700) NOT NULL DEFAULT '',
    `hidden` TINYINT NOT NULL DEFAULT 0,
    `wrote_day` INT NOT NULL DEFAULT 0,
    `wrote` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `said_at` INT NOT NULL DEFAULT 0,
    `said` VARCHAR(4000) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
