<?php
// The eight legends, who holds each, the trails towards them and the claims on them
return ["CREATE TABLE IF NOT EXISTS `v4_arms_legends` (
    `legend` VARCHAR(12) NOT NULL PRIMARY KEY,
    `piece` INT UNSIGNED NOT NULL DEFAULT 0,
    `holder` INT NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `safe` INT UNSIGNED NOT NULL DEFAULT 0,
    `hand` VARCHAR(5) NOT NULL DEFAULT '',
    KEY `holder` (`holder`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_arms_legends` (`legend`) VALUES ('word'), ('spoon'), ('tuesday'), ('organ'), ('curate'), ('needle'), ('coat'), ('bell')",
// one trail for each player at a time. `debt` is what the choice half way will bring back, and `debt_at` when
"CREATE TABLE IF NOT EXISTS `v4_arms_trails` (
    `userid` INT NOT NULL PRIMARY KEY,
    `legend` VARCHAR(12) NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'on',
    `step` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `stat` VARCHAR(16) NOT NULL DEFAULT '',
    `target` INT UNSIGNED NOT NULL DEFAULT 0,
    `progress` INT UNSIGNED NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `way` VARCHAR(1) NOT NULL DEFAULT '',
    `opens` INT UNSIGNED NOT NULL DEFAULT 0,
    `told` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `debt` VARCHAR(1) NOT NULL DEFAULT '',
    `debt_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `rest` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `opening` (`told`, `opens`),
    KEY `owing` (`debt`, `debt_at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_arms_claims` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `legend` VARCHAR(12) NOT NULL,
    `userid` INT NOT NULL,
    `holder` INT NOT NULL,
    `hand` CHAR(5) NOT NULL,
    `answer` VARCHAR(5) NOT NULL DEFAULT '',
    `state` VARCHAR(8) NOT NULL DEFAULT 'open',
    `made` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    KEY `by_legend` (`legend`, `state`),
    KEY `by_state` (`state`, `due`),
    KEY `by_player` (`userid`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_arms_due', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_arms_due')"];
