<?php
// The Lock-up: the car a player keeps for running in, the car each chase is driven in and what it has cost it, and what is needed to put one
// player's race time beside another's (engine/mods/Motors.php, engine/mods/Chase.php). Races and chases from before this say 0, and are left alone.
return [
    "ALTER TABLE `v4_motor_garage` ADD COLUMN `getaway` INT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `hush` TINYINT UNSIGNED NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_chases` ADD COLUMN `car` INT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `car_of` INT NOT NULL DEFAULT 0, ADD COLUMN `dents` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD KEY `by_car` (`car`, `state`)",
    // `told`: its driver has heard that somebody beat it. `met` and `held`: how often it stood on somebody's start line, and how often it finished in front of them
    "ALTER TABLE `v4_motor_races` ADD COLUMN `class` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `rain` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `total` INT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `told` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `met` INT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `held` INT UNSIGNED NOT NULL DEFAULT 0, ADD KEY `times` (`day`, `course`, `rain`, `class`, `total`)",
];
