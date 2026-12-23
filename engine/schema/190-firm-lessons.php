<?php
// What a post has taught the player who holds it: last night's lesson, the day it was for, and all of it since they took the post (engine/mods/FirmLearn.php)
return [
"ALTER TABLE `v4_firm_staff` ADD COLUMN `lesson` DOUBLE NOT NULL DEFAULT 0, ADD COLUMN `lesson_day` INT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `taught` DOUBLE NOT NULL DEFAULT 0",
];
