<?php
// What people look like, what they own to wear, and what life has done to their faces (engine/mods/Looks.php).
return [
    // `changed` is the version of the picture; `wet` is until when changes to a new face are free; `air` is how the clothes are taken
    "CREATE TABLE IF NOT EXISTS `v4_looks` (
        `userid` INT NOT NULL PRIMARY KEY,
        `look` TEXT NOT NULL,
        `wear` TEXT NOT NULL,
        `pose` VARCHAR(10) NOT NULL DEFAULT 'easy',
        `place` VARCHAR(10) NOT NULL DEFAULT 'alley',
        `air` VARCHAR(6) NOT NULL DEFAULT '',
        `made` INT UNSIGNED NOT NULL DEFAULT 0,
        `wet` INT UNSIGNED NOT NULL DEFAULT 0,
        `slipped` INT UNSIGNED NOT NULL DEFAULT 0,
        `changed` INT UNSIGNED NOT NULL,
        KEY `recent` (`changed`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_wardrobe` (
        `userid` INT NOT NULL,
        `piece` VARCHAR(24) NOT NULL,
        `got` INT UNSIGNED NOT NULL,
        `how` VARCHAR(80) NOT NULL DEFAULT '',
        PRIMARY KEY (`userid`, `piece`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_outfits` (
        `userid` INT NOT NULL,
        `n` TINYINT UNSIGNED NOT NULL,
        `name` VARCHAR(160) NOT NULL,
        `wear` TEXT NOT NULL,
        PRIMARY KEY (`userid`, `n`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a mark may be dated ahead (a tan comes after a week): a face is redrawn when one starts and when it ends
    "CREATE TABLE IF NOT EXISTS `v4_look_marks` (
        `userid` INT NOT NULL,
        `mark` VARCHAR(10) NOT NULL,
        `why` VARCHAR(80) NOT NULL DEFAULT '',
        `starts` INT UNSIGNED NOT NULL,
        `ends` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `mark`),
        KEY `recent` (`ends`, `starts`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
