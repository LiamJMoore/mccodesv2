<?php
// staff: every decision with what is needed to undo it, appeals, things that need somebody higher, who is on which case,
// saved replies, notes about players, and when a report was made.
$opt = fn (string $name, string $value = ''): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return ['CREATE TABLE IF NOT EXISTS `v4_staff_acts` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `by` INT NOT NULL,
    `ok` INT NOT NULL DEFAULT 0,
    `target` INT NOT NULL DEFAULT 0,
    `kind` VARCHAR(10) NOT NULL,
    `amount` BIGINT NOT NULL DEFAULT 0,
    `reason` VARCHAR(255) NOT NULL DEFAULT \'\',
    `data` TEXT NULL,
    `at` INT NOT NULL,
    `took` INT NOT NULL DEFAULT 0,
    `log` INT NOT NULL DEFAULT 0,
    `undone` INT NOT NULL DEFAULT 0,
    `undone_by` INT NOT NULL DEFAULT 0,
    KEY `about` (`target`, `id`), KEY `who` (`by`, `at`), KEY `line` (`log`), KEY `what` (`kind`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_appeals` (
    `act` INT NOT NULL PRIMARY KEY,
    `userid` INT NOT NULL,
    `text` TEXT NOT NULL,
    `at` INT NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT \'waiting\',
    `by` INT NOT NULL DEFAULT 0,
    `answer` VARCHAR(500) NOT NULL DEFAULT \'\',
    `decided` INT NOT NULL DEFAULT 0,
    KEY `open` (`state`, `at`), KEY `whose` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_asks` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `by` INT NOT NULL,
    `target` INT NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `amount` BIGINT NOT NULL,
    `reason` VARCHAR(255) NOT NULL DEFAULT \'\',
    `data` TEXT NULL,
    `at` INT NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT \'waiting\',
    `decided_by` INT NOT NULL DEFAULT 0,
    `decided` INT NOT NULL DEFAULT 0,
    `given` BIGINT NOT NULL DEFAULT 0,
    KEY `open` (`state`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_claims` (
    `kind` VARCHAR(10) NOT NULL,
    `ref` INT NOT NULL,
    `by` INT NOT NULL,
    `at` INT NOT NULL,
    PRIMARY KEY (`kind`, `ref`), KEY `mine` (`by`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_replies` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(60) NOT NULL,
    `text` TEXT NOT NULL,
    `by` INT NOT NULL,
    `at` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_notes` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `by` INT NOT NULL,
    `at` INT NOT NULL,
    `text` TEXT NOT NULL,
    KEY `about` (`userid`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'ALTER TABLE `preports` ADD COLUMN `prAT` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
'ALTER TABLE `preports` ADD INDEX `v4_about` (`prREPORTED`)',
$opt('city_closed'), $opt('city_closed_say'), $opt('city_nosignup'), $opt('city_nosignup_say'), $opt('city_bonus'), $opt('city_off'), $opt('engine_money_days')];
