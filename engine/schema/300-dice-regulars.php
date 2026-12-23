<?php
// Dice against a regular of the card rooms, for nothing: which of them it is, and the last thing they said (engine/mods/BackroomDice.php)
return [
"ALTER TABLE `v4_backroom_duels` ADD COLUMN `regular` SMALLINT UNSIGNED NOT NULL DEFAULT 0",
"ALTER TABLE `v4_backroom_duels` ADD COLUMN `said` VARCHAR(160) NOT NULL DEFAULT ''",
];
