<?php
// Your Club: the premises, the rooms, every night there has been, the week's chart, and who came by.
return [
    // JSON columns are only ever changed with this row locked. `act` is a standing booking; `day` is the last date that has been dealt with
    "CREATE TABLE IF NOT EXISTS `v4_clubs` (
        `userid` INT NOT NULL PRIMARY KEY,
        `name` VARCHAR(28) NOT NULL,
        `name_key` VARCHAR(28) NOT NULL,
        `sign` VARCHAR(255) NOT NULL DEFAULT '',
        `city` INT NOT NULL,
        `tier` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `standing` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `till` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `plan` VARCHAR(255) NOT NULL DEFAULT '',
        `act` VARCHAR(10) NOT NULL DEFAULT '',
        `staff` VARCHAR(255) NOT NULL DEFAULT '',
        `loyal` TEXT NOT NULL,
        `stock` TEXT NOT NULL,
        `recent` TEXT NOT NULL,
        `echoes` TEXT NOT NULL,
        `plot` VARCHAR(255) NOT NULL DEFAULT '',
        `grudge` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `hit_week` CHAR(8) NOT NULL DEFAULT '',
        `lead` VARCHAR(8) NOT NULL DEFAULT '',
        `lead_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `lead_text` VARCHAR(255) NOT NULL DEFAULT '',
        `cooled_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `critic_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `review` TEXT NOT NULL,
        `dark` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `cat` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `nights` INT UNSIGNED NOT NULL DEFAULT 0,
        `best` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `plaques` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `day` DATE NOT NULL,
        `week_done` CHAR(8) NOT NULL DEFAULT '',
        `opened` INT UNSIGNED NOT NULL,
        UNIQUE KEY `one_name` (`name_key`),
        KEY `by_city` (`city`, `standing`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a kind of room once in a club, and one kind in a room. `room` runs from the cellar up, two to a floor
    "CREATE TABLE IF NOT EXISTS `v4_club_rooms` (
        `userid` INT NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        `level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `room` TINYINT UNSIGNED NULL,
        PRIMARY KEY (`userid`, `kind`),
        UNIQUE KEY `one_a_room` (`userid`, `room`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one night a date. `data` holds the plan, the cards that were drawn when the doors opened, and what was decided
    "CREATE TABLE IF NOT EXISTS `v4_club_nights` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `day` DATE NOT NULL,
        `city` INT NOT NULL,
        `state` ENUM('open', 'done') NOT NULL DEFAULT 'open',
        `live` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `step` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `next_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `buzz` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `guests` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `net` INT NOT NULL DEFAULT 0,
        `data` MEDIUMTEXT NOT NULL,
        UNIQUE KEY `one_a_day` (`userid`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_club_weeks` (
        `userid` INT NOT NULL,
        `week` CHAR(8) NOT NULL,
        `city` INT NOT NULL,
        `best` VARCHAR(64) NOT NULL DEFAULT '',
        `points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `place` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `settled` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `week`),
        KEY `chart` (`week`, `city`, `points`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what the players of a city have done to the rival house there in a week
    "CREATE TABLE IF NOT EXISTS `v4_club_rival` (
        `city` INT NOT NULL,
        `week` CHAR(8) NOT NULL,
        `dent` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`city`, `week`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a visitor does one thing a day in a club, and may leave a line with it. `used` once it has counted for a night
    "CREATE TABLE IF NOT EXISTS `v4_club_guests` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `club` INT NOT NULL,
        `visitor` INT NOT NULL,
        `day` DATE NOT NULL,
        `turn` VARCHAR(6) NOT NULL,
        `points` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `note` VARCHAR(140) NOT NULL DEFAULT '',
        `gone` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `used` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        UNIQUE KEY `once_a_day` (`club`, `visitor`, `day`),
        KEY `by_visitor` (`visitor`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
