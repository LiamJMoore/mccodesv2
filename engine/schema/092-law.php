<?php
// The law: where each player stands with it, and every case there has been.
return [
    // one row a player. `state` is '' or how far their case has got: open, called, trial, guilty, run, door. `next` is when something
    // is next due to happen by itself; the shell reads it with the heat, so waiting costs no query. `seq` goes up with everything done
    "CREATE TABLE IF NOT EXISTS `v4_law` (
        `userid` INT NOT NULL PRIMARY KEY,
        `seq` INT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(8) NOT NULL DEFAULT '',
        `case_id` INT UNSIGNED NOT NULL DEFAULT 0,
        `next` INT UNSIGNED NOT NULL DEFAULT 0,
        `seen` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `retained` VARCHAR(12) NOT NULL DEFAULT '',
        `retained_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `pike` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `terms_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `grass_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `closed_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `stood_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `cases` INT UNSIGNED NOT NULL DEFAULT 0,
        `walked` INT UNSIGNED NOT NULL DEFAULT 0,
        `guilty` INT UNSIGNED NOT NULL DEFAULT 0,
        `skipped` INT UNSIGNED NOT NULL DEFAULT 0,
        `rap` VARCHAR(1000) NOT NULL DEFAULT '[]',
        `terms` VARCHAR(500) NOT NULL DEFAULT '[]',
        `habits` VARCHAR(500) NOT NULL DEFAULT '[]',
        `owed` VARCHAR(500) NOT NULL DEFAULT '[]'
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_law_cases` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `state` VARCHAR(8) NOT NULL DEFAULT 'open',
        `level` INT NOT NULL,
        `heat` TINYINT UNSIGNED NOT NULL,
        `city` INT NOT NULL,
        `headline` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `judge` VARCHAR(12) NOT NULL,
        `prosecutor` VARCHAR(12) NOT NULL,
        `lawyer` VARCHAR(12) NOT NULL DEFAULT 'pike',
        `opened` INT UNSIGNED NOT NULL,
        `trial_at` INT UNSIGNED NOT NULL,
        `closed` INT UNSIGNED NOT NULL DEFAULT 0,
        `verdict` VARCHAR(10) NOT NULL DEFAULT '',
        `evidence` TEXT NOT NULL,
        `prep` TEXT NOT NULL,
        `court` TEXT NOT NULL,
        `result` TEXT NOT NULL,
        KEY `by_player` (`userid`, `id`),
        KEY `listed` (`state`, `trial_at`),
        KEY `over` (`state`, `closed`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
