<?php
// Evenings at home (engine/mods/LoftEvening.php).
return [
    // `list` is who may come: friends, latch or names (those with a key); `told` is set once, when it has been added up
    "CREATE TABLE IF NOT EXISTS `v4_loft_parties` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `host` INT NOT NULL,
        `starts` INT UNSIGNED NOT NULL,
        `ends` INT UNSIGNED NOT NULL,
        `list` VARCHAR(8) NOT NULL,
        `pour` VARCHAR(8) NOT NULL,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `mood` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `came` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `host` (`host`, `starts`),
        KEY `soon` (`ends`, `list`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `votes` 1: hands that are not the host's, so it counts. `day` is the guest's one evening a day
    "CREATE TABLE IF NOT EXISTS `v4_loft_guests` (
        `party` INT UNSIGNED NOT NULL,
        `guest` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `act` VARCHAR(8) NOT NULL DEFAULT '',
        `votes` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `day` DATE NULL,
        PRIMARY KEY (`party`, `guest`),
        UNIQUE KEY `one_a_day` (`guest`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
