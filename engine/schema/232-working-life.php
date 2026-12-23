<?php
// A working life (engine/mods/CareerFolk.php): the direction somebody took at the middle of a trade, what they have been through, and the people they work with.
return [
    // '' until they choose; a trade that divides into two gives each its own shifts and a small perk. `told` holds the last scenes they had, so that none comes back too soon
    "ALTER TABLE `v4_career` ADD COLUMN `way` CHAR(1) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_career` ADD COLUMN `told` VARCHAR(700) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_career` ADD INDEX `together` (`job`, `seen`)",
    // one row for each firm somebody has worked at. It stays when they leave, so the people there remember them. `folk` is what each of the five makes of them;
    // `shifts` and `since` are of this time there; `piece` and `quality` what they are making to show; `good` and `bad` what the boss remembers; days count from 1970
    "CREATE TABLE IF NOT EXISTS `v4_career_life` (
        `userid` INT NOT NULL,
        `job` INT NOT NULL,
        `folk` VARCHAR(120) NOT NULL DEFAULT '',
        `since` INT UNSIGNED NOT NULL DEFAULT 0,
        `shifts` INT UNSIGNED NOT NULL DEFAULT 0,
        `piece` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `quality` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `good` VARCHAR(90) NOT NULL DEFAULT '',
        `bad` VARCHAR(90) NOT NULL DEFAULT '',
        `covered` INT UNSIGNED NOT NULL DEFAULT 0,
        `poach` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `job`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
