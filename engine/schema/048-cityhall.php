<?php
// City Hall: a Don for each city for each week, the election for the next one, the city's fund and what it has built
return ['CREATE TABLE IF NOT EXISTS `v4_hall_terms` (
    `city` INT NOT NULL,
    `week` CHAR(8) NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `promise` VARCHAR(12) NOT NULL DEFAULT \'steady\',
    `policy` VARCHAR(12) NOT NULL DEFAULT \'steady\',
    `tax` TINYINT NOT NULL DEFAULT 0,
    `tax_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `votes` INT NOT NULL DEFAULT 0,
    `turnout` INT NOT NULL DEFAULT 0,
    `raised` BIGINT NOT NULL DEFAULT 0,
    `spent` BIGINT NOT NULL DEFAULT 0,
    `works` INT NOT NULL DEFAULT 0,
    `ousted` INT UNSIGNED NOT NULL DEFAULT 0,
    `closed` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`city`, `week`),
    KEY `open_terms` (`closed`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_hall_candidates` (
    `week` CHAR(8) NOT NULL,
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `pledge` VARCHAR(120) NOT NULL,
    `policy` VARCHAR(12) NOT NULL,
    `deposit` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `settled` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `userid`),
    KEY `by_city` (`week`, `city`),
    KEY `unsettled` (`settled`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_hall_votes` (
    `week` CHAR(8) NOT NULL,
    `voter` INT NOT NULL,
    `city` INT NOT NULL,
    `candidate` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`week`, `voter`),
    KEY `tally` (`week`, `city`, `candidate`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_hall_recall` (
    `week` CHAR(8) NOT NULL,
    `voter` INT NOT NULL,
    `city` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`week`, `voter`),
    KEY `by_city` (`week`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// taxed, gifts, spent and works are this week\'s running totals; they are written to the term when it ends
'CREATE TABLE IF NOT EXISTS `v4_hall_fund` (
    `city` INT NOT NULL PRIMARY KEY,
    `balance` BIGINT NOT NULL DEFAULT 0,
    `taxed` BIGINT NOT NULL DEFAULT 0,
    `gifts` BIGINT NOT NULL DEFAULT 0,
    `spent` BIGINT NOT NULL DEFAULT 0,
    `works` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_hall_gifts` (
    `week` CHAR(8) NOT NULL,
    `city` INT NOT NULL,
    `userid` INT NOT NULL,
    `amount` BIGINT NOT NULL,
    PRIMARY KEY (`week`, `city`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_hall_works` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `work` VARCHAR(12) NOT NULL,
    `userid` INT NOT NULL,
    `cost` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    KEY `running` (`city`, `until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_hall_week', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hall_week')",
// the cities that elected a Don this week, so a page elsewhere need not ask
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_hall_dons', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hall_dons')"];
