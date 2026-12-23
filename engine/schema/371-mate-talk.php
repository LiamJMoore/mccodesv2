<?php
// What was said (engine/mods/Mate.php). v4_mate_says: the last forty things, for the player alone, each written over the one forty before it (`slot`); `n` counts
// them and `a` is HTML the game wrote. v4_mate_told: what they told it to keep
return [
    "CREATE TABLE IF NOT EXISTS `v4_mate_says` (
        `userid` INT NOT NULL,
        `slot` TINYINT UNSIGNED NOT NULL,
        `n` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `q` VARCHAR(700) NOT NULL,
        `a` TEXT NOT NULL,
        `go` VARCHAR(700) NOT NULL DEFAULT '',
        `ask` VARCHAR(12) NOT NULL DEFAULT '',
        `mood` VARCHAR(8) NOT NULL DEFAULT '',
        PRIMARY KEY (`userid`, `slot`)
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
];
