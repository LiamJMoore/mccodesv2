<?php
// City Hall: the city's own people stand for Don, and the crowds of a city lean to whoever did something for them (engine/mods/HallCampaign.php).
// An election that has posters up already is finished by the rules it began with: the new ones start with the first that has none.
$monday = (int)strtotime('next monday', (int)strtotime(date('Y-m-d'))) + 43200;
$next = date('o-\WW', $monday);
$after = date('o-\WW', $monday + 7 * 86400);
return [
    // soul: a character in the office (then userid is 0); score of outof: the count, players and crowds together; backed: the crowds behind the winner
    "ALTER TABLE `v4_hall_terms` ADD COLUMN `soul` VARCHAR(12) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_hall_terms` ADD COLUMN `score` INT NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_hall_terms` ADD COLUMN `outof` INT NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_hall_terms` ADD COLUMN `backed` VARCHAR(80) NOT NULL DEFAULT ''",
    // what a player has done for a crowd in a city, in the week before the election of `week`; `today` is how much of it on `day`
    "CREATE TABLE IF NOT EXISTS `v4_hall_favour` (
        `week` CHAR(8) NOT NULL,
        `city` INT NOT NULL,
        `crowd` VARCHAR(8) NOT NULL,
        `userid` INT NOT NULL,
        `pts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `today` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `day` DATE NOT NULL,
        PRIMARY KEY (`week`, `city`, `crowd`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_hall_new', IF(EXISTS (SELECT 1 FROM `v4_hall_candidates` WHERE `week` = '{$next}'), '{$after}', '{$next}'), 'string' FROM DUAL
     WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hall_new')",
];
