<?php
// What residents make of one of their own whom The Hand has touched (engine/mods/GodRipples.php): who follows them, who envies them, and what a family has not forgotten
return [
'CREATE TABLE IF NOT EXISTS `v4_god_hearts` (
    `who` INT NOT NULL,
    `heart` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `warmth` SMALLINT NOT NULL DEFAULT 1,
    `act` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`who`, `heart`),
    KEY `heart` (`heart`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
