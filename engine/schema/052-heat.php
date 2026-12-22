<?php
// Heat: how much the law wants each player, and the chases it leads to.
return [
    // `points` is in hundredths and is right as of `at`; it fades from there (heat_at). `boons` holds the favours still working, `file` the last things that added heat.
    "CREATE TABLE IF NOT EXISTS `v4_heat` (
        `userid` INT NOT NULL PRIMARY KEY,
        `points` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        `low_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `plates_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `left_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `chase_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `clean` INT UNSIGNED NOT NULL DEFAULT 0,
        `scrapes` INT UNSIGNED NOT NULL DEFAULT 0,
        `caught` INT UNSIGNED NOT NULL DEFAULT 0,
        `file` TEXT NOT NULL,
        `boons` VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one row for each chase. `turns` is drawn when it starts, so nothing about it changes when the page is loaded again
    "CREATE TABLE IF NOT EXISTS `v4_chases` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `state` VARCHAR(8) NOT NULL DEFAULT 'on',
        `step` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `gap` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `heat` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `ride` VARCHAR(10) NOT NULL DEFAULT '',
        `city` INT NOT NULL DEFAULT 0,
        `why` VARCHAR(120) NOT NULL DEFAULT '',
        `turns` VARCHAR(255) NOT NULL,
        `log` TEXT NOT NULL,
        `result` TEXT NOT NULL,
        `started` INT UNSIGNED NOT NULL,
        `touched` INT UNSIGNED NOT NULL,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `by_player` (`userid`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
