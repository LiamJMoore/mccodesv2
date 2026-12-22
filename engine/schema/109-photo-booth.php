<?php
// The photo booth, the pictures on people's walls, and the Society Page (engine/mods/Booth.php).
return [
    // `people` is empty until the picture is taken; then it holds everybody in it as they looked that day
    "CREATE TABLE IF NOT EXISTS `v4_photos` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `maker` INT NOT NULL,
        `place` VARCHAR(10) NOT NULL,
        `print` VARCHAR(6) NOT NULL DEFAULT 'colour',
        `caption` VARCHAR(255) NOT NULL DEFAULT '',
        `along` TEXT NOT NULL,
        `people` MEDIUMTEXT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `taken` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `open` (`maker`, `taken`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_photo_people` (
        `photo` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `state` VARCHAR(5) NOT NULL DEFAULT 'asked',
        `hung` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`photo`, `userid`),
        KEY `mine` (`userid`, `state`, `hung`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_society` (
        `week` CHAR(8) NOT NULL,
        `userid` INT NOT NULL,
        `look` TEXT NOT NULL,
        `pose` VARCHAR(10) NOT NULL,
        `place` VARCHAR(10) NOT NULL,
        `score` TINYINT UNSIGNED NOT NULL,
        `nods` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`week`, `userid`),
        KEY `best` (`week`, `score`, `nods`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_society_nods` (
        `week` CHAR(8) NOT NULL,
        `userid` INT NOT NULL,
        `for_user` INT NOT NULL,
        PRIMARY KEY (`week`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
