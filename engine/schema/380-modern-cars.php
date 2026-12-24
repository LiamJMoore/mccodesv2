<?php
// The Lock-up: what a modern car can have done to its looks, and whether it was bought with papers (engine/mods/Motors.php).
// Every car from before this keeps its paint and its fittings, has clear glass and the wheels it came on, and has no papers: it was never bought.
return [
    "ALTER TABLE `v4_motor_cars` ADD COLUMN `tint` VARCHAR(8) NOT NULL DEFAULT 'clear', ADD COLUMN `rims` VARCHAR(8) NOT NULL DEFAULT 'stock', ADD COLUMN `glow` VARCHAR(8) NOT NULL DEFAULT 'stock',
        ADD COLUMN `papers` TINYINT UNSIGNED NOT NULL DEFAULT 0",
];
