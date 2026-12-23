<?php
// Residents who live in players' houses, and who has asked to: one row for a house (engine/mods/EstateLodgers.php). A resident lives in one house at a time.
// `asks` is who has asked, as JSON; `owes` what they have not paid; `last` and `last_habit` who lived there before and might come back
return [
"CREATE TABLE IF NOT EXISTS `v4_lodgings` (
    `deed` INT UNSIGNED NOT NULL PRIMARY KEY,
    `owner` INT NOT NULL,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `asked` INT UNSIGNED NOT NULL DEFAULT 0,
    `asks` VARCHAR(600) NOT NULL DEFAULT '',
    `resident` INT NULL DEFAULT NULL,
    `habit` VARCHAR(12) NOT NULL DEFAULT '',
    `rent` BIGINT NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL DEFAULT 0,
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `ends` INT UNSIGNED NOT NULL DEFAULT 0,
    `owes` BIGINT NOT NULL DEFAULT 0,
    `calm` TINYINT NOT NULL DEFAULT 0,
    `matter` VARCHAR(12) NOT NULL DEFAULT '',
    `matter_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `matters` VARCHAR(60) NOT NULL DEFAULT '',
    `earned` BIGINT NOT NULL DEFAULT 0,
    `last` INT NOT NULL DEFAULT 0,
    `last_habit` VARCHAR(12) NOT NULL DEFAULT '',
    UNIQUE KEY `resident` (`resident`),
    KEY `owner` (`owner`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
