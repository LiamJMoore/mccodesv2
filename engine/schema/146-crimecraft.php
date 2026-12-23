<?php
// Pace (engine/mods/Pace.php): what a player has learned today. And the craft of crime (engine/mods/Caper.php).
return [
    // what a player has learned today, in thousandths of a level, and the `exp` it was counted up to
    'ALTER TABLE `users` ADD COLUMN `pace_day` INT NOT NULL DEFAULT 0, ADD COLUMN `pace_had` INT NOT NULL DEFAULT 0, ADD COLUMN `pace_seen` DECIMAL(11,4) NOT NULL DEFAULT 0',
    'UPDATE `users` SET `pace_seen` = `exp`',
    // one row for each player: what they are good at, what is in their pockets, and the job they are in the middle of
    "CREATE TABLE IF NOT EXISTS `v4_craft` (`userid` INT NOT NULL PRIMARY KEY, `skill` VARCHAR(400) NOT NULL, `kit` VARCHAR(300) NOT NULL, `finds` VARCHAR(1000) NOT NULL, `seen` VARCHAR(400) NOT NULL, `job` TEXT NOT NULL, `seq` INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB",
    // which trade a group of crimes belongs to; '' is guessed from its name
    "ALTER TABLE `crimegroups` ADD COLUMN `craft` VARCHAR(12) NOT NULL DEFAULT ''",
];
