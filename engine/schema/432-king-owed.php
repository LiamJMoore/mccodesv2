<?php
// Favours a resident owes a player, and how each time a player stood behind one of them ended: rose, forgot, fell, sold, left, gone
return [
'CREATE TABLE IF NOT EXISTS `v4_king_owed` (
    `userid` INT NOT NULL,
    `resident` INT NOT NULL,
    `owed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `resident`),
    KEY `who` (`resident`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_king_past` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `resident` INT NOT NULL,
    `how` VARCHAR(8) NOT NULL,
    `seat` VARCHAR(80) NOT NULL DEFAULT "",
    `at` INT UNSIGNED NOT NULL,
    KEY `theirs` (`userid`, `at`),
    KEY `about` (`resident`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
