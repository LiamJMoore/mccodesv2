<?php
// Orders inside a gang, with what they pay put aside from the vault, and the slate behind the bar
return [
// who: 0 for everybody. money is for each, places how many can be paid; what is not earned goes back. live is NULL when it is over
"CREATE TABLE IF NOT EXISTS `v4_gang_orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `by` INT NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `stat` VARCHAR(16) NOT NULL,
    `target` INT UNSIGNED NOT NULL,
    `money` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `places` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `paid` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `words` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `book` (`gang`, `live`, `id`),
    KEY `due` (`live`, `until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// base: what their counter stood at when it was set
"CREATE TABLE IF NOT EXISTS `v4_gang_order_in` (
    `order` INT UNSIGNED NOT NULL,
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `base` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `done` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`order`, `userid`),
    KEY `mine` (`userid`, `done`),
    KEY `gang` (`gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_gang_slate` (
    `userid` INT NOT NULL PRIMARY KEY,
    `gang` INT NOT NULL,
    `day` DATE NOT NULL,
    `ask` VARCHAR(12) NOT NULL,
    `target` SMALLINT UNSIGNED NOT NULL,
    `base` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `done` TINYINT NOT NULL DEFAULT 0,
    `week` CHAR(8) NOT NULL DEFAULT '',
    `marks` TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
