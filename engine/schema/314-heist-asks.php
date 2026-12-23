<?php
// People asked onto a job by name, for heists and for big scores (engine/mods/HeistCrew.php). A crew that has asked somebody waits longer for them: `life` is
// how many seconds a lobby keeps after it was last touched, and `again` the heist it is the same crew as.
return [
    "ALTER TABLE `v4_heists` ADD COLUMN `life` INT UNSIGNED NOT NULL DEFAULT 1800",
    "ALTER TABLE `v4_heists` ADD COLUMN `again` INT UNSIGNED NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_heist_crew` ADD COLUMN `ready_at` INT UNSIGNED NOT NULL DEFAULT 0",
    // one row for each person and crew. `state`: asked, in, no, or out for somebody sent away. `at` is when it last changed
    "CREATE TABLE IF NOT EXISTS `v4_crew_asks` (
        `kind` VARCHAR(5) NOT NULL,
        `crew` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `by` INT NOT NULL,
        `state` VARCHAR(5) NOT NULL DEFAULT 'asked',
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`kind`, `crew`, `userid`),
        KEY `by_player` (`userid`, `kind`, `state`),
        KEY `by_asker` (`by`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
