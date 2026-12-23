<?php
// The Battle Tent (engine/mods/Tent.php): the habit staff have picked for a fighter, if they have, and who has asked whom for a return match in which week
return [
    "CREATE TABLE IF NOT EXISTS `v4_tent_habits` (
        `npcid` INT NOT NULL PRIMARY KEY,
        `habit` VARCHAR(12) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `state`: asked, on, won or lost. `fight` is the row in v4_fights while it is being fought. Won ones are the marks beside a name, and stay
    "CREATE TABLE IF NOT EXISTS `v4_tent_returns` (
        `userid` INT NOT NULL,
        `week` INT NOT NULL,
        `npcid` INT NOT NULL,
        `state` VARCHAR(6) NOT NULL DEFAULT 'asked',
        `fight` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `week`, `npcid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
