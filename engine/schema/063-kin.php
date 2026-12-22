<?php
// Newcomers, mentors and people coming back. `live` holds the newcomer's number while the arrangement stands and NULL after,
// so the unique key allows any number of finished ones and only one that is running.
$setting = fn (string $name, string $value = '', string $type = 'string'): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', '{$type}' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
    'CREATE TABLE IF NOT EXISTS `v4_mentors` (
        `userid` INT NOT NULL PRIMARY KEY,
        `words` VARCHAR(1500) NOT NULL DEFAULT \'\',
        `places` TINYINT UNSIGNED NOT NULL DEFAULT 2,
        `open` TINYINT NOT NULL DEFAULT 1,
        `barred` TINYINT NOT NULL DEFAULT 0,
        `since` INT UNSIGNED NOT NULL,
        KEY `open` (`open`, `barred`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_mentoring` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `mentor` INT NOT NULL,
        `newcomer` INT NOT NULL,
        `live` INT NULL,
        `began` INT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one_mentor` (`live`),
        KEY `mine` (`mentor`, `live`),
        KEY `theirs` (`newcomer`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // one line for each milestone a newcomer has reached, whoever was beside them. paid: 0 not yet, 1 the mentor was paid, 2 no pay is due
    'CREATE TABLE IF NOT EXISTS `v4_mentor_steps` (
        `newcomer` INT NOT NULL,
        `step` VARCHAR(12) NOT NULL,
        `mentor` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `paid` TINYINT NOT NULL DEFAULT 0,
        PRIMARY KEY (`newcomer`, `step`),
        KEY `due` (`mentor`, `paid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // a prompt a player has put away for good, or been given once
    'CREATE TABLE IF NOT EXISTS `v4_prompts` (
        `userid` INT NOT NULL,
        `prompt` VARCHAR(16) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `prompt`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_away` (
        `userid` INT NOT NULL PRIMARY KEY,
        `left_at` INT UNSIGNED NOT NULL,
        `back_at` INT UNSIGNED NOT NULL,
        `closed` TINYINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'ALTER TABLE `users` ADD INDEX IF NOT EXISTS `v4_joined` (`signedup`)',
    $setting('engine_middle'),             // the level and stats of the middle active player, and when it was worked out
    $setting('engine_ladder_week', date('o-\WW')),
    $setting('engine_paper_week', date('o-\WW')),     // the first edition is next Monday's
    $setting('engine_year'),               // '' follows the calendar, 'off' stops it, 'lanterns:1790000000' runs one until that moment
    $setting('engine_year_said'),
];
