<?php
// The Underground: bags that stayed below with somebody's name on them, and what people have chalked on the walls (engine/mods/Lost.php).
// A bag keeps one thing: money, or a relic. `cut` is how much of the money its finder came across.
// `state`: lying, carried (in a finder's bag), held (carried out, and not yet decided on), kept, back.
return ["CREATE TABLE IF NOT EXISTS `v4_under_bags` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `owner` INT NOT NULL,
    `city` INT NOT NULL,
    `depth` TINYINT UNSIGNED NOT NULL,
    `money` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `relic` VARCHAR(12) NOT NULL DEFAULT '',
    `cut` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL DEFAULT 'lying',
    `finder` INT NOT NULL DEFAULT 0,
    `thanked` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `below` (`city`, `state`, `at`),
    KEY `theirs` (`owner`, `at`),
    KEY `found` (`finder`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_under_chalk` (
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `depth` TINYINT UNSIGNED NOT NULL,
    `mark` VARCHAR(8) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `city`),
    KEY `wall` (`city`, `depth`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
