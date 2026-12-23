<?php
// What a player saw to at their post, one a day (engine/mods/FirmTurn.php): what it was, what they chose, how it went, what the night's books made of it, and whether the owner said thank you
return [
"CREATE TABLE IF NOT EXISTS `v4_firm_turns` (
    `userid` INT NOT NULL,
    `day` INT UNSIGNED NOT NULL,
    `firm` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `post` VARCHAR(10) NOT NULL,
    `what` VARCHAR(8) NOT NULL,
    `pick` TINYINT UNSIGNED NOT NULL,
    `won` TINYINT NOT NULL DEFAULT -1,
    `does` VARCHAR(24) NOT NULL DEFAULT '',
    `counted` VARCHAR(24) NOT NULL DEFAULT '',
    `closed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `mate` VARCHAR(40) NOT NULL DEFAULT '',
    `learned` VARCHAR(80) NOT NULL DEFAULT '',
    `thanks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `purse` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `day`),
    KEY `of_firm` (`firm`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
