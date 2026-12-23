<?php
// The meter (engine/mods/Meter.php). A row of v4_meter is made when a player signs for their own supply, and nobody is billed without one.
// `mark` is the midnight the meter has been read up to, `since` the midnight this bill began; `acc` is what has been used between them. `due` is the one
// bill that can be waiting. `fixed` is in tenths of a cent for a kWh. `lag_kwh` is the size of house the insulation was bought for
return [
"CREATE TABLE IF NOT EXISTS `v4_meter` (
    `userid` INT NOT NULL PRIMARY KEY,
    `signed` INT UNSIGNED NOT NULL DEFAULT 0,
    `tariff` VARCHAR(6) NOT NULL DEFAULT 'board',
    `tariff_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `fixed` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `fixed_to` INT UNSIGNED NOT NULL DEFAULT 0,
    `habit` VARCHAR(6) NOT NULL DEFAULT 'any',
    `habit_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `lamps` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `lag` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `lag_kwh` INT UNSIGNED NOT NULL DEFAULT 0,
    `panels` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `battery` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `mark` INT UNSIGNED NOT NULL DEFAULT 0,
    `acc` TEXT NULL,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `due_sum` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `due_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `trust` SMALLINT NOT NULL DEFAULT 0,
    `book` TEXT NULL,
    `knock` INT UNSIGNED NOT NULL DEFAULT 0,
    `line_at` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_meter_bills` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `from_at` INT UNSIGNED NOT NULL,
    `drawn` INT UNSIGNED NOT NULL,
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `sum` BIGINT UNSIGNED NOT NULL,
    `kwh` INT UNSIGNED NOT NULL DEFAULT 0,
    `data` TEXT NOT NULL,
    KEY `mine` (`userid`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what other parts of the game put on somebody's bill with meter_use(), until the bill is drawn. A hundredth of a dollar, a thousandth of a MWh
"CREATE TABLE IF NOT EXISTS `v4_meter_use` (
    `userid` INT NOT NULL,
    `what` VARCHAR(12) NOT NULL,
    `kwh` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `cents` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `what`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what a MWh went for in a half hour, as the grid had it when somebody first looked. Written once and never changed: bills are made of it
"CREATE TABLE IF NOT EXISTS `v4_meter_prices` (
    `slot` INT UNSIGNED NOT NULL PRIMARY KEY,
    `price` SMALLINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
