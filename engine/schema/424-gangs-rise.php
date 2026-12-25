<?php
// Residents found gangs, take them from one another and run them on their own money (engine/mods/ResidentRise.php). Each gang of theirs has a kitty no player can
// reach, a count of its people that is brought up to date by the hour, and a memory of who has wronged it. The gangs there are keep their charters
return [
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `kitty` BIGINT NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `members` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `near` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `form` SMALLINT NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `broke` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `rent_at` INT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `chair_at` INT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `foe` INT NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `foe_why` VARCHAR(8) NOT NULL DEFAULT \'\'',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `war` INT NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `fame` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
// wars that were over before anybody kept count are nobody's news; one still on is, when it ends
'UPDATE `v4_resident_gangs` SET `war` = COALESCE((SELECT MIN(`w`.`id`) - 1 FROM `v4_wars` AS `w` WHERE `w`.`state` = \'on\' AND (`w`.`a` = `v4_resident_gangs`.`gang` OR `w`.`b` = `v4_resident_gangs`.`gang`)), (SELECT MAX(`o`.`id`) FROM `v4_wars` AS `o` WHERE `o`.`state` <> \'on\'), 0) WHERE `war` = 0',
// what one of them has put by towards a gang, what they have paid into the one they are in, the one they left last, and when they may next try for a chair
'CREATE TABLE IF NOT EXISTS `v4_resident_club` (
    `userid` INT NOT NULL PRIMARY KEY,
    `saved` INT UNSIGNED NOT NULL DEFAULT 0,
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `was` INT NOT NULL DEFAULT 0,
    `rest` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// a name a gang of theirs has had is not given to another
'CREATE TABLE IF NOT EXISTS `v4_resident_names` (
    `name` VARCHAR(60) NOT NULL PRIMARY KEY,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
