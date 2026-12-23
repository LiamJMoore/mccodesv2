<?php
// Which of a city's own people a player has dealt with in its streets (engine/mods/Streets.php): one row for each, once.
return [
    "CREATE TABLE IF NOT EXISTS `v4_street_faces` (
        `userid` INT NOT NULL,
        `city` INT NOT NULL,
        `face` VARCHAR(10) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `city`, `face`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
