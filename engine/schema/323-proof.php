<?php
// A report stays after it is answered (engine/mods/Proof.php): how it ended, who answered it and when, the decision it led to, the request to
// somebody higher that it waits on, what kind of thing was reported, and the lines that stood around it. What is waiting now stays waiting
return [
"ALTER TABLE `preports` ADD COLUMN `prSTATE` VARCHAR(6) NOT NULL DEFAULT 'open'",
"ALTER TABLE `preports` ADD COLUMN `prDONE` INT NOT NULL DEFAULT 0",
"ALTER TABLE `preports` ADD COLUMN `prBY` INT NOT NULL DEFAULT 0",
"ALTER TABLE `preports` ADD COLUMN `prACT` INT NOT NULL DEFAULT 0",
"ALTER TABLE `preports` ADD COLUMN `prASK` INT NOT NULL DEFAULT 0",
"ALTER TABLE `preports` ADD COLUMN `prKIND` VARCHAR(12) NOT NULL DEFAULT ''",
"ALTER TABLE `preports` ADD COLUMN `prAROUND` TEXT NULL",
"ALTER TABLE `preports` ADD INDEX `v4_state` (`prSTATE`, `prDONE`)",
"ALTER TABLE `preports` ADD INDEX `v4_act` (`prACT`)",
"ALTER TABLE `preports` ADD INDEX `v4_sent` (`prREPORTER`)",
];
