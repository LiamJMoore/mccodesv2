<?php
// Funny money: a player's plate, press and false notes, and how many notes each city has about (engine/mods/Funny.php).
return [
    // the notes are a number here and nowhere else: there is no way to hand one to another player. `strays` are the ones that came in change
    "CREATE TABLE IF NOT EXISTS `v4_funny` (
        `userid` INT NOT NULL PRIMARY KEY,
        `hand` VARCHAR(8) NOT NULL DEFAULT '',
        `quality` SMALLINT NOT NULL DEFAULT 0,
        `cut_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `seed` INT UNSIGNED NOT NULL DEFAULT 0,
        `proofed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `city` INT NOT NULL DEFAULT 0,
        `paper` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `run_n` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `run_quality` SMALLINT NOT NULL DEFAULT 0,
        `run_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `run_due` INT UNSIGNED NOT NULL DEFAULT 0,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `notes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `notes_quality` SMALLINT NOT NULL DEFAULT 0,
        `strays` VARCHAR(600) NOT NULL DEFAULT '[]',
        `stray_day` DATE NOT NULL DEFAULT '2000-01-01',
        `day` DATE NOT NULL DEFAULT '2000-01-01',
        `passes` VARCHAR(200) NOT NULL DEFAULT '{}',
        `last_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `last_city` INT NOT NULL DEFAULT 0,
        `passed` INT UNSIGNED NOT NULL DEFAULT 0,
        `made` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `caught` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `wet` (`told`, `run_due`),
        KEY `press` (`city`, `quality`),
        KEY `last` (`last_city`, `last_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // hundredths of a note, as they stood at `at`; half of them are found out in a day
    "CREATE TABLE IF NOT EXISTS `v4_funny_city` (
        `city` INT NOT NULL PRIMARY KEY,
        `about` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
