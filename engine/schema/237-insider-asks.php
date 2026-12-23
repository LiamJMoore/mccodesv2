<?php
// Requests for something only an insider can bring, people who took the blame, and how jobs on one's own firm ended (engine/mods/Insider.php).
return [
    // `pay` has been taken from whoever asks and is held here. `who` answered: 0 with state 'done' is somebody computer-run. `shown`: they have given their name
    "CREATE TABLE IF NOT EXISTS `v4_insider_asks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `trade` VARCHAR(8) NOT NULL,
        `form` VARCHAR(5) NOT NULL,
        `pay` INT UNSIGNED NOT NULL,
        `state` ENUM('open','done','back') NOT NULL DEFAULT 'open',
        `made` INT UNSIGNED NOT NULL,
        `who` INT NOT NULL DEFAULT 0,
        `got` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `shown` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `board` (`state`, `trade`, `made`),
        KEY `mine` (`userid`, `state`),
        KEY `theirs` (`who`, `got`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a colleague who was let take the blame, and the day they come to talk about it
    "CREATE TABLE IF NOT EXISTS `v4_insider_blamed` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `man` TINYINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `state` ENUM('gone','door','done') NOT NULL DEFAULT 'gone',
        `how` VARCHAR(5) NOT NULL DEFAULT '',
        KEY `due` (`state`, `at`),
        KEY `mine` (`userid`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_insider_jobs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `job` INT NOT NULL,
        `trade` VARCHAR(8) NOT NULL,
        `how` VARCHAR(5) NOT NULL,
        `took` BIGINT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        KEY `mine` (`userid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the moment the next thing falls due: a request for the computer-run side to answer, or somebody at the door
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_insider_due', '0', 'int' FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_insider_due')",
];
