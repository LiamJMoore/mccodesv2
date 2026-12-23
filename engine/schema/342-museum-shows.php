<?php
// The museum: spares lent to the week's visiting show, one for each finished set (engine/mods/MuseumBoard.php), and the weeks
// in which residents have already put something on the swap board. The board itself needs no table: it is the offers in
// v4_museum_offers that name nobody (`receiver` 0).
return ["CREATE TABLE IF NOT EXISTS `v4_museum_loans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `setkey` VARCHAR(12) NOT NULL,
    `week` INT NOT NULL,
    `relic` VARCHAR(12) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    UNIQUE KEY `once` (`userid`, `setkey`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_museum_weeks` (
    `week` INT NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
