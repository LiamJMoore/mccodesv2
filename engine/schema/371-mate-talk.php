<?php
// What was said (engine/mods/Mate.php). v4_mate_says: the last of the talk, for the player alone; `a` is HTML the game wrote. v4_mate_told: what they told it
// to keep. v4_mate_often: how often they have asked for each kind of thing, so that it is offered first
return [
    "CREATE TABLE IF NOT EXISTS `v4_mate_says` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `q` VARCHAR(700) NOT NULL,
        `a` TEXT NOT NULL,
        `go` VARCHAR(700) NOT NULL DEFAULT '',
        `ask` VARCHAR(12) NOT NULL DEFAULT '',
        `mood` VARCHAR(6) NOT NULL DEFAULT '',
        KEY `mine` (`userid`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_mate_told` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        `said` VARCHAR(500) NOT NULL,
        `n` BIGINT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        KEY `mine` (`userid`, `kind`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_mate_often` (
        `userid` INT NOT NULL,
        `ask` VARCHAR(12) NOT NULL,
        `n` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `ask`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
