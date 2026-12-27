<?php
// What Old Man Harrow has paid for that touches many at once (engine/mods/HarrowPlans.php). One that goes from door to door has its money set aside in `pot` when it is ordered; `last` is the last door, and what is left of the pot goes back.
// `slot` is held while one is on: two clicks make one
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(12) DEFAULT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `each` INT UNSIGNED NOT NULL DEFAULT 0,
    `heads` INT UNSIGNED NOT NULL DEFAULT 0,
    `pot` BIGINT NOT NULL DEFAULT 0,
    `paid` BIGINT NOT NULL DEFAULT 0,
    `n` INT UNSIGNED NOT NULL DEFAULT 0,
    `last` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `slot` (`slot`),
    KEY `kind` (`kind`, `at`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
