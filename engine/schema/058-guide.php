<?php
declare(strict_types=1);

/** The first hour: which steps a player has been paid for (engine/mods/Guide.php). 'all' is the bonus; 'hidden' means they put the card away. */
return [
    'CREATE TABLE IF NOT EXISTS `v4_guide` (
        `userid` INT NOT NULL,
        `step` VARCHAR(20) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `step`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
