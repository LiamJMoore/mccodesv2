<?php
// What two prisoners do together (a game for smokes, a job for two), and what comes in from outside (engine/mods/YardTogether.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_yard_tables` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `kind` VARCHAR(6) NOT NULL,
    `state` VARCHAR(6) NOT NULL DEFAULT 'open',
    `made_by` INT NOT NULL,
    `with_id` INT NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `stake` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `what` VARCHAR(8) NOT NULL DEFAULT '',
    `a` VARCHAR(16) NOT NULL DEFAULT '',
    `b` VARCHAR(16) NOT NULL DEFAULT '',
    `result` VARCHAR(8) NOT NULL DEFAULT '',
    KEY `open` (`state`, `until`),
    KEY `made_by` (`made_by`, `state`),
    KEY `with_id` (`with_id`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_yard_parcels` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `from_id` INT NOT NULL,
    `to_id` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `note` VARCHAR(8) NOT NULL DEFAULT '',
    `guard` VARCHAR(10) NOT NULL DEFAULT '',
    `found` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    KEY `to_id` (`to_id`, `id`),
    KEY `from_id` (`from_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
