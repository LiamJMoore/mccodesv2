<?php
// timed contests over any progress counter (engine/mods/Contests.php), and the permission to run them
return ["CREATE TABLE IF NOT EXISTS `v4_contests` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(60) NOT NULL,
    `words` VARCHAR(300) NOT NULL DEFAULT '',
    `stat` VARCHAR(32) NOT NULL,
    `starts` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `prizes` TEXT NOT NULL,
    `status` ENUM('open', 'paid', 'cancelled') NOT NULL DEFAULT 'open',
    `said` TINYINT NOT NULL DEFAULT 0,
    `made_by` INT NOT NULL,
    `made_at` INT UNSIGNED NOT NULL,
    `closed_at` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `by_status` (`status`, `ends`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// reached: the moment (in milliseconds) the player got to their score, which is what settles a tie
'CREATE TABLE IF NOT EXISTS `v4_contest_scores` (
    `contest` INT NOT NULL,
    `userid` INT NOT NULL,
    `score` BIGINT NOT NULL,
    `reached` BIGINT NOT NULL,
    `barred` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`contest`, `userid`),
    KEY `board` (`contest`, `score`, `reached`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_contest_wins` (
    `contest` INT NOT NULL,
    `place` TINYINT NOT NULL,
    `userid` INT NOT NULL,
    `score` BIGINT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`contest`, `place`),
    KEY `by_player` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// the contests under way or to come, and when the next one starts or ends, so that no page has to ask
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_contests', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_contests')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_contest_due', '4000000000', 'int' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_contest_due')",
'ALTER TABLE `staff_roles` ADD COLUMN `manage_contests` TINYINT(1) NOT NULL DEFAULT 0'];
