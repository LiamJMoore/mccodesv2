<?php
// Heists with no promises: how a crew shares ('even' or 'open'), what each player chose at the last door and how that ended, what a runner has buried and
// whose it was, and how often each player has shared and run (engine/mods/HeistCrew.php)
return [
    "ALTER TABLE `v4_heists` ADD COLUMN `deal` VARCHAR(5) NOT NULL DEFAULT 'even'",
    "ALTER TABLE `v4_heist_crew` ADD COLUMN `quiet` VARCHAR(5) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_heist_crew` ADD COLUMN `did` VARCHAR(7) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_heist_players` ADD COLUMN `fair` INT UNSIGNED NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_heist_players` ADD COLUMN `ran` INT UNSIGNED NOT NULL DEFAULT 0",
    // `state`: held, back (won back by whose it was), kept (the time was up). It changes once, and the money moves with it
    "CREATE TABLE IF NOT EXISTS `v4_heist_buried` (
        `heist` INT UNSIGNED NOT NULL,
        `runner` INT NOT NULL,
        `victim` INT NOT NULL,
        `amount` INT UNSIGNED NOT NULL,
        `state` VARCHAR(4) NOT NULL DEFAULT 'held',
        `until` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`heist`, `runner`, `victim`),
        KEY `by_runner` (`runner`, `state`),
        KEY `by_victim` (`victim`, `state`),
        KEY `due` (`state`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
