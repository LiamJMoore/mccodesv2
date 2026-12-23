<?php
// The day somebody last saw to something at their post, beside the post itself, so whoever reads the post knows whether there is anything waiting (engine/mods/FirmTurn.php)
return [
"ALTER TABLE `v4_firm_staff` ADD COLUMN `turn_day` INT UNSIGNED NOT NULL DEFAULT 0",
];
