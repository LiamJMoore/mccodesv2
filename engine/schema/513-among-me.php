<?php
// What a life among them keeps for each player (engine/mods/Among.php)
return [
// next: when they are looked after again, 0 while they are away. city, lot, wide: their block, from lot to lot + wide - 1. seen: who lived there when they last looked, and `at` when that was
"CREATE TABLE IF NOT EXISTS `v4_among_me` (
    `userid` INT NOT NULL PRIMARY KEY,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `lot` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `wide` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `moved` INT UNSIGNED NOT NULL DEFAULT 0,
    `seen` TEXT NOT NULL,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `turn` (`next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what one pair of hands has had today, whichever account it was
"CREATE TABLE IF NOT EXISTS `v4_among_hand` (
    `day` DATE NOT NULL,
    `what` VARCHAR(12) NOT NULL,
    `userid` INT NOT NULL,
    PRIMARY KEY (`day`, `what`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// who does not leave the city, because a player is in the middle of something with them (MCC_RESIDENT_FREE_SQL)
"CREATE TABLE IF NOT EXISTS `v4_among_kept` (
    `resident` INT NOT NULL,
    `userid` INT NOT NULL,
    `why` VARCHAR(12) NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`resident`, `userid`, `why`),
    KEY `theirs` (`userid`, `why`),
    KEY `over` (`until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the three somebody new is met by. part: neighbour, work, trouble. met: when the player first spoke to them
"CREATE TABLE IF NOT EXISTS `v4_among_first` (
    `userid` INT NOT NULL,
    `resident` INT NOT NULL,
    `part` VARCHAR(12) NOT NULL,
    `facts` TEXT NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    `met` INT UNSIGNED NOT NULL DEFAULT 0,
    `stage` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `resident`),
    KEY `whose` (`resident`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what has happened on a player's block. kind: came, went, wed, born, cell, and so on. text is plain, and names residents only
"CREATE TABLE IF NOT EXISTS `v4_among_news` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `resident` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `text` VARCHAR(200) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    KEY `theirs` (`userid`, `at`),
    KEY `old` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
