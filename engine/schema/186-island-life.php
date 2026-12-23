<?php
// The island: people on wages, things that are only there to be enjoyed, and strangers rowing past for a look.
return [
    "ALTER TABLE `v4_islands`
        ADD COLUMN `doctor` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `pilot` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `cook` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `keeper` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `keeper_since` INT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `wages_until` INT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `unpaid_since` INT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `pool` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `bar` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `shoot` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `yacht` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `closed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `shown` BIGINT NOT NULL DEFAULT 0,
        ADD KEY `grandest` (`closed`, `shown`)",
    // what can be seen from the water, at the prices of the day this was written; from here on it is kept as things are built
    "UPDATE `v4_islands` SET `shown` = 350000 + ELT(`jetty` + 1, 0, 60000, 460000) + ELT(`airstrip` + 1, 0, 500000, 2500000)
        + ELT(`ground` + 1, 0, 120000, 620000, 2120000, 6120000) + ELT(`house` + 1, 0, 150000, 750000, 2750000) + ELT(`garden` + 1, 0, 50000, 250000, 850000)",
];
