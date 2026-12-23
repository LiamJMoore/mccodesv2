<?php
// A medal is a moment (engine/mods/Moments.php): `told` is 0 from the winning of it until its card has been shown. Those won before today have been told already
return [
    'ALTER TABLE `v3_achievements` ADD COLUMN `told` TINYINT NOT NULL DEFAULT 1',
];
