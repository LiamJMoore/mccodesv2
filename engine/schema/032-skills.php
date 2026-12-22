<?php
// the skill tree: ranks bought (points are never stored: they are the player's level less the ranks), and resets taken
return ['CREATE TABLE IF NOT EXISTS `v4_skills` (
    `userid` INT NOT NULL,
    `skill` VARCHAR(20) NOT NULL,
    `ranks` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `skill`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_skill_resets` (
    `userid` INT NOT NULL PRIMARY KEY,
    `resets` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
