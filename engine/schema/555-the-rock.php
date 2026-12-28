<?php
// Whoever has the keys to Blackfin Rock (engine/mods/Rock.php), or 0. The house has no row in `houses` until somebody has them.
return [
"ALTER TABLE `v4_harrow` ADD COLUMN `rock` INT NOT NULL DEFAULT 0",
];
