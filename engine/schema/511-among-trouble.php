<?php
// Their trouble (engine/mods/AmongTrouble.php): what a resident has asked a player for, how far it has got, and who remembers it
return [
// state: offered, open, done, failed, refused, gone. stage: where in the chain. way: what has been chosen so far, one letter a time. other: the second resident in it, city: where it is
// ref: a company, a gang or whatever the kind has. sum: the money in question. facts: names and figures as they were when it was offered. due: when it goes on by itself, 0 when it waits for the player
"CREATE TABLE IF NOT EXISTS `v4_among_trouble` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `resident` INT NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'offered',
    `stage` VARCHAR(12) NOT NULL DEFAULT '',
    `way` VARCHAR(12) NOT NULL DEFAULT '',
    `city` INT NOT NULL,
    `other` INT NOT NULL DEFAULT 0,
    `ref` INT NOT NULL DEFAULT 0,
    `sum` BIGINT NOT NULL DEFAULT 0,
    `facts` TEXT NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `theirs` (`userid`, `state`, `ends`),
    KEY `past` (`userid`, `ended`),
    KEY `whose` (`resident`, `state`),
    KEY `with` (`other`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// about: whose trouble it was, when a relative is the one who remembers. tone: 1 kindly, -1 not. told: when it was last said to the player. text is said by `resident`
"CREATE TABLE IF NOT EXISTS `v4_among_memory` (
    `resident` INT NOT NULL,
    `userid` INT NOT NULL,
    `trouble` INT NOT NULL DEFAULT 0,
    `kind` VARCHAR(12) NOT NULL,
    `about` INT NOT NULL DEFAULT 0,
    `tone` TINYINT NOT NULL DEFAULT 1,
    `text` VARCHAR(255) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `told` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`resident`, `userid`, `trouble`),
    KEY `latest` (`resident`, `userid`, `at`),
    KEY `theirs` (`userid`, `at`),
    KEY `old` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
