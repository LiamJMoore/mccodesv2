<?php
// The weekly ladder (engine/mods/Ladders.php): who won each band in each week, for good. `top` is the best week of them all, `kept` when it was written down.
// The weeks the ladder itself still remembers are written in by ladder_keep(), the first time the city's book goes round
return ["CREATE TABLE IF NOT EXISTS `v4_ladder_wins` (
    `week` CHAR(8) NOT NULL,
    `band` TINYINT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `points` INT UNSIGNED NOT NULL,
    `top` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `kept` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`week`, `band`),
    KEY `theirs` (`userid`, `week`),
    KEY `written` (`kept`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
