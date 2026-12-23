<?php
// Houses owned and not lived in, who has them to rent, and what is owed to the bank for them (engine/mods/EstateDeeds.php, EstateMortgage.php).
// The house somebody lives in is not here: that is users.maxwill, as it has always been, and it is their first deed. Nothing of anybody's has to be moved.
return [
    // `rent` a day for `days`, on the board if `listed`. While `tenant` is there: `own_will` is the house they go back to, `held` what they have paid ahead,
    // `paid` the time the rent is paid up to, `ends` the end of it, `late` since when they have owed
    "CREATE TABLE IF NOT EXISTS `v4_deeds` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `owner` INT NOT NULL,
        `will` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `rent` BIGINT NOT NULL DEFAULT 0,
        `days` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `listed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `tenant` INT NULL,
        `own_will` INT NOT NULL DEFAULT 100,
        `held` BIGINT NOT NULL DEFAULT 0,
        `began` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `ends` INT UNSIGNED NOT NULL DEFAULT 0,
        `late` INT UNSIGNED NOT NULL DEFAULT 0,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `earned` BIGINT NOT NULL DEFAULT 0,
        UNIQUE KEY `tenant` (`tenant`),
        KEY `owner` (`owner`),
        KEY `board` (`listed`, `will`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `deed` is 0 for the house they live in. `state`: on, paid, taken (the bank has the house)
    "CREATE TABLE IF NOT EXISTS `v4_mortgages` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `deed` INT UNSIGNED NOT NULL DEFAULT 0,
        `borrowed` BIGINT NOT NULL,
        `owed` BIGINT NOT NULL,
        `since` INT UNSIGNED NOT NULL,
        `due` INT UNSIGNED NOT NULL,
        `missed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(5) NOT NULL DEFAULT 'on',
        `at` INT UNSIGNED NOT NULL,
        KEY `userid` (`userid`, `state`),
        KEY `due` (`state`, `due`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
