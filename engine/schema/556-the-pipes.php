<?php
// The pipes under Blackfin Rock (engine/mods/RockPipes.php): what each one draws on, how far it is open, how far down the list this round has got and when it began, and what has come through it.
// `cavern` is where it all ends up.
return ["CREATE TABLE IF NOT EXISTS `v4_rock_pipes` (
    `kind` VARCHAR(8) NOT NULL PRIMARY KEY,
    `open` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `down` INT NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL DEFAULT 0,
    `day` INT NOT NULL DEFAULT 0,
    `today` BIGINT NOT NULL DEFAULT 0,
    `total` BIGINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_rock_pipes` (`kind`) VALUES ('vault'), ('people'), ('gangs'), ('halls')",
"ALTER TABLE `v4_harrow` ADD COLUMN `cavern` BIGINT NOT NULL DEFAULT 0",
];
