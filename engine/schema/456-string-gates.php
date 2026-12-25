<?php
// What each city says to people from one that is under water, and what came of it (engine/mods/StringsFlood.php). `player`: 1 the Don is a player and is asked nothing, 2 and has said something all the same
return [
'CREATE TABLE IF NOT EXISTS `v4_string_gates` (
    `string` INT UNSIGNED NOT NULL,
    `city` INT NOT NULL,
    `answer` VARCHAR(8) NOT NULL DEFAULT \'\',
    `score` SMALLINT NOT NULL DEFAULT 0,
    `why` VARCHAR(1500) NOT NULL DEFAULT \'[]\',
    `said` VARCHAR(255) NOT NULL DEFAULT \'\',
    `past` VARCHAR(600) NOT NULL DEFAULT \'[]\',
    `don` INT NOT NULL DEFAULT 0,
    `player` TINYINT NOT NULL DEFAULT 0,
    `cap` INT NOT NULL DEFAULT 0,
    `quota` INT NOT NULL DEFAULT 0,
    `let` INT NOT NULL DEFAULT 0,
    `smuggled` INT NOT NULL DEFAULT 0,
    `turned` INT NOT NULL DEFAULT 0,
    `hurt` INT NOT NULL DEFAULT 0,
    `jailed` INT NOT NULL DEFAULT 0,
    `climbed` INT NOT NULL DEFAULT 0,
    `back` INT NOT NULL DEFAULT 0,
    `stayed` INT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `fees` BIGINT NOT NULL DEFAULT 0,
    `clout` SMALLINT NOT NULL DEFAULT 0,
    `changes` TINYINT NOT NULL DEFAULT 0,
    `asked` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`string`, `city`),
    KEY `due` (`string`, `next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
