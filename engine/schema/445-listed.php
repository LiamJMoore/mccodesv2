<?php
// When a thing was put up for sale, on the market and on a stall: so that players have first pick of it for some hours (resident_first_pick, engine/mods/ResidentTrade.php), and the newest can stand first
return [
    'ALTER TABLE `itemmarket` ADD COLUMN `imTIME` INT UNSIGNED NOT NULL DEFAULT 0',
    'ALTER TABLE `v3_stall_stock` ADD COLUMN `since` INT UNSIGNED NOT NULL DEFAULT 0',
];
