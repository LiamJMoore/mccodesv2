<?php
// What a gang is called in the city (`grade`, 0 until it is first worked out; `grade_best` the highest it has been), and the banner over its door
return [
'ALTER TABLE `v4_gang` ADD COLUMN `grade` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `grade_best` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `banner` VARCHAR(24) NOT NULL DEFAULT \'\',
    ADD COLUMN `motto` VARCHAR(160) NOT NULL DEFAULT \'\', ADD COLUMN `motto_by` INT NOT NULL DEFAULT 0, ADD COLUMN `motto_at` INT UNSIGNED NOT NULL DEFAULT 0',
// the gangs there are already have made their names: write them down, with no fuss (the last three also ask for wars won, so those come with the first look at the gang)
'INSERT IGNORE INTO `v4_gang` (`gang`) SELECT `gangID` FROM `gangs`',
'UPDATE `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` SET `h`.`grade` = CASE WHEN `g`.`gangRESPECT` >= 600 THEN 4 WHEN `g`.`gangRESPECT` >= 300 THEN 3 WHEN `g`.`gangRESPECT` >= 150 THEN 2 ELSE 1 END WHERE `h`.`grade` = 0',
'UPDATE `v4_gang` SET `grade_best` = `grade` WHERE `grade_best` < `grade`',
];
