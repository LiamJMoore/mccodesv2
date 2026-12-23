<?php
// The casino floor (engine/mods/Casino.php): the last round a player has had on each machine and at the wheel. The number of
// the round is what makes a press count once; the rest is so that the page can show it again without playing it again.
return [
    "CREATE TABLE IF NOT EXISTS `v4_floor_rounds` (
    `userid` INT NOT NULL,
    `game` VARCHAR(8) NOT NULL,
    `round` INT UNSIGNED NOT NULL DEFAULT 1,
    `came` VARCHAR(16) NOT NULL DEFAULT '',
    `bets` VARCHAR(1200) NOT NULL DEFAULT '',
    `staked` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `paid` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `past` VARCHAR(60) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `game`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
