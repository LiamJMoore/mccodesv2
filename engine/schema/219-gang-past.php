<?php
// The black book of what each member has done for a gang, the wall of those who have gone, and the gang's own past
return [
// n and about say it in full: see house_line() in GangHouse.php. userid 0 is the gang itself. name is what they were called then
"CREATE TABLE IF NOT EXISTS `v4_gang_past` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `name` VARCHAR(60) NOT NULL DEFAULT '',
    `n` INT NOT NULL DEFAULT 0,
    `about` TEXT NULL,
    KEY `gang` (`gang`, `at`),
    KEY `who` (`gang`, `userid`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// everything a member has ever done that counts for the gang, week by week out of v4_gang_deeds, which is only kept for a few
"CREATE TABLE IF NOT EXISTS `v4_gang_tally` (
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `stat` VARCHAR(16) NOT NULL,
    `amount` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `userid`, `stat`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_gang_frames` (
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `name` VARCHAR(60) NOT NULL DEFAULT '',
    `days` INT UNSIGNED NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `how` VARCHAR(6) NOT NULL DEFAULT 'left',
    `turned` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the gangs there are already: a book begun today, and something on the table within the day, not all in the same hour
"INSERT IGNORE INTO `v4_gang_house` (`gang`, `begun`, `next`) SELECT `gangID`, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 3600 * (1 + MOD(`gangID`, 20)) FROM `gangs`",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_house_due', '0', 'string' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_house_due')",
];
