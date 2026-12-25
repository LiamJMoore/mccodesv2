<?php
// Who answers to Old Man Harrow by name (engine/mods/Harrow.php): residents with money put by ('man'), and gangs of theirs ('gang'). Never a player, and never a gang with one in it.
// `loyal` 0 to 100, `favour` what he has done for or to them lately, `due` what they are behind with, `seen` a gang's kitty when it was last looked at. state: pays, behind, hides, refuses, plots
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow_payers` (
    `kind` VARCHAR(4) NOT NULL,
    `id` INT NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `loyal` TINYINT UNSIGNED NOT NULL DEFAULT 50,
    `favour` SMALLINT NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL DEFAULT \'pays\',
    `due` BIGINT NOT NULL DEFAULT 0,
    `last` BIGINT NOT NULL DEFAULT 0,
    `paid` BIGINT NOT NULL DEFAULT 0,
    `seen` BIGINT NOT NULL DEFAULT -1,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`kind`, `id`),
    KEY `next` (`kind`, `next`),
    KEY `state` (`kind`, `state`, `loyal`),
    KEY `owes` (`kind`, `due`),
    KEY `last` (`kind`, `last`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
