<?php
// Pace (engine/mods/Pace.php): what a player has learned today.
return [
    // what a player has learned today, in thousandths of a level, and the `exp` it was counted up to
    'ALTER TABLE `users` ADD COLUMN `pace_day` INT NOT NULL DEFAULT 0, ADD COLUMN `pace_had` INT NOT NULL DEFAULT 0, ADD COLUMN `pace_seen` DECIMAL(11,4) NOT NULL DEFAULT 0',
    'UPDATE `users` SET `pace_seen` = `exp`',
];
