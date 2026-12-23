<?php
// The books: what a player is worth, one line a day, and the sums they have passed (engine/mods/Worth.php)
return [
    // `day` is days since 1970 by the city's own clock. `total` is home_net_worth() when the day was opened, `parts` what it was made of, `aside`
    // coins in a wallet of their own (never part of the total), and `line` the last line of v3_ledger there was by then
    "CREATE TABLE IF NOT EXISTS `v4_worth_days` (
        `userid` INT NOT NULL,
        `day` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `line` BIGINT NOT NULL DEFAULT 0,
        `total` BIGINT NOT NULL,
        `aside` BIGINT NOT NULL DEFAULT 0,
        `parts` TEXT NOT NULL,
        PRIMARY KEY (`userid`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `kind` is a sum of MCC_WORTH_MARKS, or 'best' for the best day. A `day` of 0: they had it before the books were opened
    "CREATE TABLE IF NOT EXISTS `v4_worth_marks` (
        `userid` INT NOT NULL,
        `kind` VARCHAR(16) NOT NULL,
        `day` INT NOT NULL,
        `amount` BIGINT NOT NULL,
        PRIMARY KEY (`userid`, `kind`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
