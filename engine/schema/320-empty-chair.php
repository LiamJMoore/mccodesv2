<?php
// The empty chair: who minds a gang whose president has stopped coming, what they were told, and what the others said about it (engine/mods/GangChair.php)
return [
"ALTER TABLE `gangs` ADD COLUMN `gangACTING` INT NOT NULL DEFAULT 0",
"CREATE TABLE IF NOT EXISTS `v4_gang_chair` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `state` VARCHAR(8) NOT NULL DEFAULT 'told',
    `boss` INT NOT NULL,
    `boss_name` VARCHAR(60) NOT NULL DEFAULT '',
    `since` INT NOT NULL,
    `told` INT NOT NULL,
    `before` INT NOT NULL DEFAULT 0,
    `acting` INT NOT NULL DEFAULT 0,
    `acting_name` VARCHAR(60) NOT NULL DEFAULT '',
    `sat` INT NOT NULL DEFAULT 0,
    `seated` INT NOT NULL DEFAULT 0,
    `next_at` INT NOT NULL DEFAULT 0,
    `due` INT NOT NULL DEFAULT 0,
    `money_was` BIGINT NULL,
    `gold_was` BIGINT NULL,
    `rung` VARCHAR(8) NOT NULL DEFAULT '',
    `refused` VARCHAR(200) NOT NULL DEFAULT '',
    `yes` SMALLINT NOT NULL DEFAULT 0,
    `no` SMALLINT NOT NULL DEFAULT 0,
    `of` SMALLINT NOT NULL DEFAULT 0,
    `counted` INT NOT NULL DEFAULT 0,
    `ended` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `one_each` (`gang`, `live`),
    KEY `due` (`live`, `due`),
    KEY `boss` (`boss`, `ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_gang_chair_says` (
    `chair` INT NOT NULL,
    `userid` INT NOT NULL,
    `gang` INT NOT NULL,
    `yes` TINYINT NOT NULL,
    `at` INT NOT NULL,
    PRIMARY KEY (`chair`, `userid`),
    KEY `gang` (`gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// when anything next happens to anybody's chair
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_chair_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_chair_due')",
];
