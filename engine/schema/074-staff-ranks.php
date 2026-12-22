<?php
// staff: what each role looks like and how far it reaches, and what the game remembers about the people who hold one.
// A role without a row here works as it always did: no limits, and a place worked out from its permissions (engine/mods/StaffRanks.php).
// For the three limits and the two daily sums, NULL is "no limit" and 0 is "always ask somebody higher".
return ['CREATE TABLE IF NOT EXISTS `v4_staff_ranks` (
    `role` INT NOT NULL PRIMARY KEY,
    `seniority` SMALLINT NOT NULL DEFAULT 10,
    `tag` VARCHAR(16) NOT NULL DEFAULT \'\',
    `emblem` VARCHAR(12) NOT NULL DEFAULT \'shield\',
    `colour` CHAR(7) NOT NULL DEFAULT \'#6C9BFF\',
    `colour2` CHAR(7) NOT NULL DEFAULT \'#B8C4D6\',
    `effect` VARCHAR(8) NOT NULL DEFAULT \'plain\',
    `about` VARCHAR(160) NOT NULL DEFAULT \'\',
    `max_mute` INT NULL,
    `max_ban` INT NULL,
    `max_jail` INT NULL,
    `day_money` BIGINT NULL,
    `day_crystals` INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_people` (
    `userid` INT NOT NULL PRIMARY KEY,
    `motto` VARCHAR(120) NOT NULL DEFAULT \'\',
    `hidden` TINYINT NOT NULL DEFAULT 0,
    `duty` INT NOT NULL DEFAULT 0,
    `seen` INT NOT NULL DEFAULT 0,
    `since` INT NOT NULL DEFAULT 0,
    `trial` INT NOT NULL DEFAULT 0,
    `former` INT NOT NULL DEFAULT 0,
    `was` VARCHAR(60) NOT NULL DEFAULT \'\'
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
