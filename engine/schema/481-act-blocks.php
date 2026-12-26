<?php
// The blocks of a city that something came over (engine/mods/ActsTown.php), by their cells on its street map. `harm` 0 to 100 is what is broken now and `worst` the most there was; `fire` 1 is burning, 2 has burned.
// `need` and `done` are turns of work to put it right. Nothing here touches who holds a block or what a racket on it makes
return [
'CREATE TABLE IF NOT EXISTS `v4_act_blocks` (
    `act` INT UNSIGNED NOT NULL,
    `cell` TINYINT UNSIGNED NOT NULL,
    `name` VARCHAR(60) NOT NULL DEFAULT \'\',
    `sort` VARCHAR(10) NOT NULL DEFAULT \'\',
    `harm` SMALLINT NOT NULL DEFAULT 0,
    `worst` SMALLINT NOT NULL DEFAULT 0,
    `fire` TINYINT NOT NULL DEFAULT 0,
    `need` INT NOT NULL DEFAULT 0,
    `done` INT NOT NULL DEFAULT 0,
    `firms` INT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`act`, `cell`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
