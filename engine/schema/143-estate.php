<?php
// The house itself: its vault, what keeps people out of it, and the nights it did not (engine/mods/Estate.php, EstateBreak.php).
return [
    // `cash` is in the vault. Nobody breaks into a house before `quiet_until`
    "CREATE TABLE IF NOT EXISTS `v4_estate` (
        `userid` INT NOT NULL PRIMARY KEY,
        `vault` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `cash` BIGINT NOT NULL DEFAULT 0,
        `locks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `alarm` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `camera` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `dog` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `lights` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `panic` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `quiet_until` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `cash` (`cash`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `owner` is 0 for one of the city's own houses. `state`: case, in, hot (the money is being kept out of sight), done, back (its owner took it back), away, seen, jail
    "CREATE TABLE IF NOT EXISTS `v4_breakins` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `burglar` INT NOT NULL,
        `owner` INT NOT NULL DEFAULT 0,
        `state` VARCHAR(5) NOT NULL,
        `scene` TEXT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        `take` BIGINT NOT NULL DEFAULT 0,
        `traces` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `asked` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `burglar` (`burglar`, `at`),
        KEY `owner` (`owner`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
