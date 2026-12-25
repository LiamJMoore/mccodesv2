<?php
// Old Man Harrow (engine/mods/Harrow.php): one row, his rate and his vault. The vault is nobody's wallet: no page a player can open spends it, shows it or adds it to anything
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `rate` TINYINT UNSIGNED NOT NULL DEFAULT 10,
    `rate_was` TINYINT UNSIGNED NOT NULL DEFAULT 10,
    `rate_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `heat` SMALLINT NOT NULL DEFAULT 80,
    `heat_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `strike` INT UNSIGNED NOT NULL DEFAULT 0,
    `cap` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `cap_until` INT UNSIGNED NOT NULL DEFAULT 0,
    `vault` BIGINT NOT NULL DEFAULT 0,
    `taken` BIGINT NOT NULL DEFAULT 0,
    `spent` BIGINT NOT NULL DEFAULT 0,
    `lost` BIGINT NOT NULL DEFAULT 0,
    `day` INT NOT NULL DEFAULT 0,
    `day_spent` BIGINT NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `shown` INT UNSIGNED NOT NULL DEFAULT 0,
    `shown_as` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'INSERT IGNORE INTO `v4_harrow` (`id`, `since`) VALUES (1, UNIX_TIMESTAMP())',
];
