<?php
// Homes in the round (engine/mods/Loft.php): the place, what stands in it, who comes, and what the characters say.
return [
    // `best` is the biggest shape paid for; `score`, `stars` and `votes` are what other players make of it; `called` is when the next caller is due
    "CREATE TABLE IF NOT EXISTS `v4_lofts` (
        `userid` INT NOT NULL PRIMARY KEY,
        `city` INT NOT NULL,
        `shape` VARCHAR(8) NOT NULL DEFAULT 'rented',
        `best` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `wall` VARCHAR(8) NOT NULL DEFAULT '',
        `floor` VARCHAR(8) NOT NULL DEFAULT '',
        `name` VARCHAR(40) NOT NULL DEFAULT '',
        `door` VARCHAR(8) NOT NULL DEFAULT 'friends',
        `undo` TEXT NOT NULL,
        `stars` INT UNSIGNED NOT NULL DEFAULT 0,
        `votes` INT UNSIGNED NOT NULL DEFAULT 0,
        `score` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `called` INT UNSIGNED NOT NULL DEFAULT 0,
        `wish` VARCHAR(40) NOT NULL DEFAULT '',
        `seen` INT UNSIGNED NOT NULL,
        `opened` INT UNSIGNED NOT NULL,
        KEY `front` (`door`, `score`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `placed` 0 is in boxes; `how` is new, first, won or gift; `by_id` and `by_who` say who gave it
    "CREATE TABLE IF NOT EXISTS `v4_loft_things` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(12) NOT NULL,
        `col` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `placed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `x` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `y` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `turn` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `how` VARCHAR(5) NOT NULL DEFAULT 'new',
        `by_id` INT NOT NULL DEFAULT 0,
        `by_who` VARCHAR(14) NOT NULL DEFAULT '',
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `got` INT UNSIGNED NOT NULL,
        KEY `owner` (`userid`, `placed`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `at` is the last time somebody was in; `votes` 0 is a mark that does not count (the same hands as the owner)
    "CREATE TABLE IF NOT EXISTS `v4_loft_visits` (
        `home` INT NOT NULL,
        `visitor` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `times` INT UNSIGNED NOT NULL DEFAULT 1,
        `stars` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `votes` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`home`, `visitor`),
        KEY `lately` (`home`, `at`),
        KEY `been` (`visitor`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_loft_gifts` (
        `home` INT NOT NULL,
        `giver` INT NOT NULL,
        `day` DATE NOT NULL,
        PRIMARY KEY (`home`, `giver`, `day`),
        KEY `by_giver` (`giver`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_loft_keys` (
        `home` INT NOT NULL,
        `guest` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`home`, `guest`),
        KEY `guest` (`guest`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // who is a character's name in engine/souls/, or r and the number of a resident; answer is '' until the player says something
    "CREATE TABLE IF NOT EXISTS `v4_loft_calls` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `who` VARCHAR(14) NOT NULL,
        `name` VARCHAR(60) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `about` VARCHAR(12) NOT NULL DEFAULT '',
        `gift` VARCHAR(12) NOT NULL DEFAULT '',
        `granted` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `answer` VARCHAR(8) NOT NULL DEFAULT '',
        `wants` VARCHAR(12) NOT NULL DEFAULT '',
        KEY `owner` (`userid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
