<?php
// Secrets one character has on another, and what is asked for them (engine/mods/Dirt.php).
return [
    // one row, one print: `one` makes sure that a deed can be caught once and never copied. `target` 0 is a character, named in `who`.
    // `holder` 0 is somebody computer-run, named in `npc` (a character's id, or r and a resident's number).
    // state: held, out (being asked about), sale, and then for good: used, given, burnt, paper, back, square, stale, void
    "CREATE TABLE IF NOT EXISTS `v4_dirt` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `deed` VARCHAR(8) NOT NULL,
        `ref` INT UNSIGNED NOT NULL,
        `target` INT NOT NULL DEFAULT 0,
        `who` VARCHAR(10) NOT NULL DEFAULT '',
        `city` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `got` INT UNSIGNED NOT NULL,
        `holder` INT NOT NULL DEFAULT 0,
        `npc` VARCHAR(12) NOT NULL DEFAULT '',
        `sharp` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `seed` INT UNSIGNED NOT NULL,
        `state` VARCHAR(8) NOT NULL DEFAULT 'held',
        `stale` INT UNSIGNED NOT NULL,
        `price` INT UNSIGNED NOT NULL DEFAULT 0,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one` (`deed`, `ref`, `target`, `who`),
        KEY `holder` (`holder`, `state`, `id`),
        KEY `target` (`target`, `state`),
        KEY `state` (`state`, `stale`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a demand. `line` is a number in a list the game wrote: nothing anybody typed is kept here, because nobody can type anything
    // state: open, doing (a favour in hand), wait (a character is thinking), and then paid, done, refused, taken, square, lapsed, void
    "CREATE TABLE IF NOT EXISTS `v4_dirt_asks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `dirt` INT UNSIGNED NOT NULL,
        `holder` INT NOT NULL DEFAULT 0,
        `npc` VARCHAR(12) NOT NULL DEFAULT '',
        `target` INT NOT NULL DEFAULT 0,
        `want` VARCHAR(6) NOT NULL,
        `step` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `sum` INT UNSIGNED NOT NULL DEFAULT 0,
        `line` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `hide` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `clues` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `known` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `asked` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `tried` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `from_n` INT UNSIGNED NOT NULL DEFAULT 0,
        `need` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(8) NOT NULL DEFAULT 'open',
        `sent` INT UNSIGNED NOT NULL,
        `seen` INT UNSIGNED NOT NULL DEFAULT 0,
        `due` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `target` (`target`, `state`),
        KEY `holder` (`holder`, `id`),
        KEY `due` (`state`, `due`),
        KEY `dirt` (`dirt`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a player's own side of it: what is left of today, the lookout they are on, when they were last squeezed, and whom they are after
    "CREATE TABLE IF NOT EXISTS `v4_dirt_people` (
        `userid` INT NOT NULL PRIMARY KEY,
        `day` DATE NOT NULL DEFAULT '2000-01-01',
        `looks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `asks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `papers` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `prints` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `blanks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `squeezed` INT UNSIGNED NOT NULL DEFAULT 0,
        `after` INT NOT NULL DEFAULT 0,
        `after_to` INT UNSIGNED NOT NULL DEFAULT 0,
        `serial` INT UNSIGNED NOT NULL DEFAULT 0,
        `watch` VARCHAR(400) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `a` is the smaller number of the two
    "CREATE TABLE IF NOT EXISTS `v4_dirt_truces` (
        `a` INT NOT NULL,
        `b` INT NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`a`, `b`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_dirt_due', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_dirt_due')",
    "INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_dirt_hour', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_dirt_hour')",
];
