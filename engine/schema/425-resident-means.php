<?php
// What residents who want a company have put by, and the companies of theirs that are for sale (engine/mods/ResidentFirms.php). None of it is money a player can reach.
// `worth` is all they own, `at` when `saved` was last brought up to date, `next` when they look round again; `opened` and `failed` count their companies.
// Whoever runs one already gets a row, and a purse that fills from today
return ['CREATE TABLE IF NOT EXISTS `v4_resident_means` (
    `userid` INT NOT NULL PRIMARY KEY,
    `saved` BIGINT NOT NULL DEFAULT 0,
    `worth` BIGINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `opened` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `failed` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    KEY `due` (`next`),
    KEY `most` (`worth`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_firm_sales` (
    `firm` INT UNSIGNED NOT NULL PRIMARY KEY,
    `kind` VARCHAR(10) NOT NULL,
    `class` TINYINT UNSIGNED NOT NULL,
    `price` BIGINT NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    KEY `cheap` (`price`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'ALTER TABLE `v4_firms` ADD KEY `theirs` (`npc`, `state`, `day`)',
"INSERT IGNORE INTO `v4_resident_means` (`userid`, `at`, `opened`) SELECT DISTINCT `owner`, UNIX_TIMESTAMP(), 1 FROM `v4_firms` WHERE `npc` = 1 AND `state` <> 'closed' AND `owner` IS NOT NULL"];
