<?php
// Harrow City Central Intelligence (engine/mods/HarrowHcci.php): one row. `day` and `jobs`: how much of today's work is done
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow_hcci` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `grade` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `day` INT NOT NULL DEFAULT 0,
    `jobs` INT UNSIGNED NOT NULL DEFAULT 0,
    `named` INT UNSIGNED NOT NULL DEFAULT 0,
    `held` INT UNSIGNED NOT NULL DEFAULT 0,
    `lost` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'INSERT IGNORE INTO `v4_harrow_hcci` (`id`) VALUES (1)',
];
