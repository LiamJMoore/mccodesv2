<?php
// Residents stand for Don and vote (engine/mods/ResidentHall.php), and the Dons form a government (engine/mods/HallTable.php).
// An election with a poster or a vote in it already is finished by the rules it began with: residents come in with the first that has none.
$monday = (int)strtotime('next monday', (int)strtotime(date('Y-m-d'))) + 43200;
$next = date('o-\WW', $monday);
$after = date('o-\WW', $monday + 7 * 86400);
return [
    // the party a poster is for, '' for somebody on their own
    "ALTER TABLE `v4_hall_candidates` ADD COLUMN `party` VARCHAR(8) NOT NULL DEFAULT ''",
    'ALTER TABLE `v4_hall_candidates` ADD KEY `who` (`userid`, `settled`)',
    // stance: what a Don says to the others: back, chair, out, or '' for nothing yet. polled: the residents who voted for them, of `polls` who voted at all
    "ALTER TABLE `v4_hall_terms` ADD COLUMN `party` VARCHAR(8) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_hall_terms` ADD COLUMN `stance` VARCHAR(8) NOT NULL DEFAULT ''",
    'ALTER TABLE `v4_hall_terms` ADD COLUMN `stance_at` INT UNSIGNED NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_hall_terms` ADD COLUMN `polled` INT NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_hall_terms` ADD COLUMN `polls` INT NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_hall_terms` ADD KEY `who` (`userid`, `closed`)',
    // how the residents of a city would vote, counted for all of them at once: a line for each name, not for each voter. candidate below zero: one of the city's own (their number in engine/hall/folk.php); 0: none of them
    'CREATE TABLE IF NOT EXISTS `v4_hall_polls` (
        `week` CHAR(8) NOT NULL,
        `city` INT NOT NULL,
        `candidate` INT NOT NULL,
        `votes` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`week`, `city`, `candidate`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // state: 0 they are still talking, 1 it governs, 2 it is over. sour: pairs of parties that will not sit together again this week
    "CREATE TABLE IF NOT EXISTS `v4_hall_gov` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `week` CHAR(8) NOT NULL,
        `state` TINYINT NOT NULL DEFAULT 0,
        `kind` VARCHAR(10) NOT NULL DEFAULT '',
        `party` VARCHAR(8) NOT NULL DEFAULT '',
        `partners` VARCHAR(60) NOT NULL DEFAULT '',
        `head` INT NOT NULL DEFAULT 0,
        `seats` INT NOT NULL DEFAULT 0,
        `outof` INT NOT NULL DEFAULT 0,
        `began` INT UNSIGNED NOT NULL,
        `formed` INT UNSIGNED NOT NULL DEFAULT 0,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        `rounds` INT NOT NULL DEFAULT 0,
        `next` INT UNSIGNED NOT NULL DEFAULT 0,
        `sour` VARCHAR(120) NOT NULL DEFAULT '',
        `line` VARCHAR(255) NOT NULL DEFAULT '',
        KEY `by_week` (`week`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_hall_residents', IF(EXISTS (SELECT 1 FROM `v4_hall_candidates` WHERE `week` = '{$next}') OR EXISTS (SELECT 1 FROM `v4_hall_votes` WHERE `week` = '{$next}'), '{$after}', '{$next}'), 'string' FROM DUAL
     WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hall_residents')",
    // whoever is at the head of the government, so a page elsewhere need not ask
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_hall_head', '0', 'string' FROM DUAL
     WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hall_head')",
];
