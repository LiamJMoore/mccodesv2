<?php
// Residents' lives (engine/mods/ResidentLives.php) and the great houses (engine/mods/ResidentHouses.php). Written only by whoever holds the residents' lock.
// v4_lives: one row for each resident. `sweet` is whom they are walking out with and `spouse` whom they married; `warmth` is how that is going and `met` when they last sat down together.
//     `heir` is whom they have picked to come after them. `house`, `kin` and `parent` are their place in a family tree; `gone` is when they hung up their coat
// v4_life_lines: what has happened to them, a line each, newest last. Never written except when it happened
// v4_great: a house. `standing` is counted afresh on its turn; `fame` is what it has won and lost, and fades: `worn` is when it last did
// v4_great_ties: two houses, `a` the lower number: 'kin' by a marriage, or a 'feud'. `x` of house `a` and `y` of house `b` are how it began
return [
"CREATE TABLE IF NOT EXISTS `v4_lives` (
    `userid` INT NOT NULL PRIMARY KEY,
    `last` VARCHAR(24) NOT NULL DEFAULT '',
    `sweet` INT NOT NULL DEFAULT 0,
    `spouse` INT NOT NULL DEFAULT 0,
    `warmth` TINYINT NOT NULL DEFAULT 0,
    `met` INT UNSIGNED NOT NULL DEFAULT 0,
    `wed` INT UNSIGNED NOT NULL DEFAULT 0,
    `heir` INT NOT NULL DEFAULT 0,
    `house` INT NOT NULL DEFAULT 0,
    `kin` VARCHAR(8) NOT NULL DEFAULT '',
    `parent` INT NOT NULL DEFAULT 0,
    `gone` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `last` (`last`, `house`),
    KEY `house` (`house`),
    KEY `heir` (`heir`),
    KEY `sweet` (`sweet`),
    KEY `spouse` (`spouse`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_life_lines` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `big` TINYINT NOT NULL DEFAULT 1,
    `other` INT NOT NULL DEFAULT 0,
    `house` INT NOT NULL DEFAULT 0,
    `text` VARCHAR(200) NOT NULL,
    KEY `theirs` (`userid`, `id`),
    KEY `house` (`house`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_great` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(24) NOT NULL,
    `crest` VARCHAR(60) NOT NULL,
    `motto` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `founder` INT NOT NULL,
    `head` INT NOT NULL,
    `city` INT NOT NULL DEFAULT 1,
    `fame` SMALLINT NOT NULL DEFAULT 0,
    `standing` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `size` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `known` VARCHAR(8) NOT NULL DEFAULT '',
    `made` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `worn` INT UNSIGNED NOT NULL DEFAULT 0,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `turn` (`ended`, `due`),
    KEY `rank` (`ended`, `standing`),
    KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_great_ties` (
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `why` VARCHAR(8) NOT NULL DEFAULT '',
    `x` INT NOT NULL DEFAULT 0,
    `y` INT NOT NULL DEFAULT 0,
    `won_a` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `won_b` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`a`, `b`),
    KEY `b` (`b`),
    KEY `kind` (`kind`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
