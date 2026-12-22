<?php
// LMCodes: night work (engine/mods/Nightwork.php): working names, the jobs done under them, what each left behind, and who said whose name.
return [
    // `lineup` is JSON: two dozen people as they were on the day the name was first heard. One of them wears it: `userid`, which no page shows while `state` is 'on'
    "CREATE TABLE IF NOT EXISTS `v4_nw_names` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `resident` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `name` VARCHAR(40) NOT NULL,
        `card` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `mark` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `rep` INT NOT NULL DEFAULT 0,
        `jobs` INT UNSIGNED NOT NULL DEFAULT 0,
        `made` INT UNSIGNED NOT NULL,
        `state` VARCHAR(4) NOT NULL DEFAULT 'on',
        `out_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `out_by` INT NOT NULL DEFAULT 0,
        `next_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `lineup` TEXT NOT NULL,
        UNIQUE KEY `name` (`name`),
        KEY `wearer` (`userid`, `state`),
        KEY `working` (`state`, `resident`, `next_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one row for each player who has been near it: their name now, and the times things may happen again
    "CREATE TABLE IF NOT EXISTS `v4_nw_players` (
        `userid` INT NOT NULL PRIMARY KEY,
        `name_id` INT UNSIGNED NOT NULL DEFAULT 0,
        `name_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `work_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `say_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `hit_at` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `client` and `target` are 0 for the city's own work, which is about figure number `figure`. `price` is what the job pays, `held` what is in the envelope.
    // state: open, work, bout, choose, done, spared, lost, off. `day` and `slot` are NULL for work a player ordered
    "CREATE TABLE IF NOT EXISTS `v4_nw_jobs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `name_id` INT UNSIGNED NOT NULL DEFAULT 0,
        `killer` INT NOT NULL DEFAULT 0,
        `client` INT NOT NULL DEFAULT 0,
        `target` INT NOT NULL DEFAULT 0,
        `figure` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `city` INT NOT NULL,
        `day` DATE NULL,
        `slot` TINYINT UNSIGNED NULL,
        `price` INT UNSIGNED NOT NULL,
        `held` INT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(8) NOT NULL,
        `truth` VARCHAR(200) NOT NULL DEFAULT '{}',
        `study` TEXT NOT NULL,
        `bout` MEDIUMTEXT NULL,
        `made` INT UNSIGNED NOT NULL,
        `ready_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `until` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `daily` (`killer`, `day`, `slot`),
        KEY `by_name` (`name_id`, `ended`),
        KEY `by_killer` (`killer`, `state`),
        KEY `by_target` (`target`, `state`),
        KEY `by_client` (`client`, `state`),
        KEY `due` (`state`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_nw_clues` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `name_id` INT UNSIGNED NOT NULL,
        `job` INT UNSIGNED NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        `val` VARCHAR(12) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `gone` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `by_name` (`name_id`, `id`),
        KEY `by_job` (`job`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_nw_found` (
        `clue` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`clue`, `userid`),
        KEY `by_player` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_nw_said` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `name_id` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `who` INT NOT NULL,
        `right` TINYINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        KEY `by_name` (`name_id`, `id`),
        KEY `by_player` (`userid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_nightwork_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_nightwork_due')",
];
