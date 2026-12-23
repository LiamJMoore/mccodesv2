<?php
// The city's book (engine/mods/Chronicle.php): a line for each thing worth remembering, kept for ever
return [
    // `once` is what makes a line the only one of its kind; `sort` the chapter, `big` how heavily it is written (1 to 3); `who` the person it is
    // about, or 0; `data` what the words in engine/history/words.php are filled in with. `yr` and `md` (month * 100 + day) are the day by the
    // city's own clock. `struck` is the member of staff who inked it out
    "CREATE TABLE IF NOT EXISTS `v4_chronicle` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `once` VARCHAR(60) NOT NULL,
        `kind` VARCHAR(12) NOT NULL,
        `sort` VARCHAR(8) NOT NULL,
        `big` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `who` INT NOT NULL DEFAULT 0,
        `data` VARCHAR(1000) NOT NULL DEFAULT '',
        `at` INT UNSIGNED NOT NULL,
        `yr` SMALLINT UNSIGNED NOT NULL,
        `md` SMALLINT UNSIGNED NOT NULL,
        `struck` INT NOT NULL DEFAULT 0,
        UNIQUE KEY `one_each` (`once`),
        KEY `leaf` (`yr`, `at`, `id`),
        KEY `chapter` (`yr`, `sort`, `at`, `id`),
        KEY `this_day` (`md`, `yr`),
        KEY `of_kind` (`kind`, `at`),
        KEY `theirs` (`who`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the mark to beat, and whose it is
    "CREATE TABLE IF NOT EXISTS `v4_chronicle_best` (
        `board` VARCHAR(12) NOT NULL PRIMARY KEY,
        `value` BIGINT NOT NULL,
        `who` INT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how far each part of the game has been read
    "CREATE TABLE IF NOT EXISTS `v4_chronicle_read` (
        `source` VARCHAR(12) NOT NULL PRIMARY KEY,
        `upto` BIGINT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_history_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_history_due')",
];
