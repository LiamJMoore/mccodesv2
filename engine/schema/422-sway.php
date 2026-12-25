<?php
// Who counts for something among the residents, and what they did with it (engine/mods/ResidentSway.php)
return ['CREATE TABLE IF NOT EXISTS `v4_resident_sway` (
    `userid` INT NOT NULL PRIMARY KEY,
    `clout` INT NOT NULL DEFAULT 0,
    `peak` INT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `most` (`clout`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_power_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `field` VARCHAR(8) NOT NULL,
    `kind` VARCHAR(16) NOT NULL,
    `weight` TINYINT NOT NULL DEFAULT 1,
    `city` INT NOT NULL DEFAULT 0,
    `who` INT NOT NULL DEFAULT 0,
    `other` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `firm` INT NOT NULL DEFAULT 0,
    `amount` BIGINT NOT NULL DEFAULT 0,
    `line` VARCHAR(255) NOT NULL,
    KEY `lately` (`at`),
    KEY `by_field` (`field`, `at`),
    KEY `by_who` (`who`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
