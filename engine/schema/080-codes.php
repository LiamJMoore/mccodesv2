<?php
// Discount codes and gift codes (engine/mods/Codes.php)
return ["CREATE TABLE IF NOT EXISTS `v4_codes` (
    `code` VARCHAR(24) NOT NULL PRIMARY KEY,
    `kind` ENUM('off','gift') NOT NULL,
    `percent` INT NOT NULL DEFAULT 0,
    `title` VARCHAR(60) NOT NULL DEFAULT '',
    `contents` TEXT NULL,
    `uses_max` INT NOT NULL DEFAULT 1,
    `uses` INT NOT NULL DEFAULT 0,
    `until_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `live` TINYINT NOT NULL DEFAULT 1,
    `made_by` INT NOT NULL,
    `order_id` INT NOT NULL DEFAULT 0,
    `created` INT UNSIGNED NOT NULL,
    KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_code_uses` (
    `code` VARCHAR(24) NOT NULL,
    `userid` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `given` TEXT NULL,
    PRIMARY KEY (`code`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
