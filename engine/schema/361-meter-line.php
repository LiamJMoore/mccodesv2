<?php
// Cable lifted from the railway, the streets that went dark for it, and who carried flasks for the men mending them (engine/mods/MeterLine.php).
// `slot` is only set for what nobody playing did: one in so many days, so it can only be written once
return [
"CREATE TABLE IF NOT EXISTS `v4_meter_streets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` INT UNSIGNED NULL,
    `street` SMALLINT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `hands` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `slot` (`slot`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_meter_hands` (
    `street` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    PRIMARY KEY (`street`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
