<?php
// The Most Wanted: each target the city has hunted, and what every player did to it.
return ["CREATE TABLE IF NOT EXISTS `v4_wanted` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `villain` VARCHAR(20) NOT NULL,
    `city` INT NOT NULL,
    `health` BIGINT NOT NULL,
    `maxhealth` BIGINT NOT NULL,
    `factor` FLOAT NOT NULL DEFAULT 1,
    `players` INT NOT NULL,
    `pot` BIGINT NOT NULL,
    `status` ENUM('open', 'fallen', 'escaped') NOT NULL DEFAULT 'open',
    `began` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_hit` INT NOT NULL DEFAULT 0,
    `half` TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_wanted_hits` (
    `boss` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `damage` BIGINT NOT NULL DEFAULT 0,
    `hits` INT NOT NULL DEFAULT 0,
    `day` DATE NOT NULL,
    `today` INT NOT NULL DEFAULT 0,
    `last_way` VARCHAR(10) NOT NULL DEFAULT '',
    `last_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `crystals` INT NOT NULL DEFAULT 0,
    `paid` TINYINT NOT NULL DEFAULT 0,
    `counted` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`boss`, `userid`),
    KEY `board` (`boss`, `damage`),
    KEY `lately` (`boss`, `last_at`),
    KEY `unpaid` (`boss`, `paid`, `userid`),
    KEY `uncounted` (`userid`, `counted`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_city_due', '0', 'int' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_city_due')"];
