<?php
// A gang war for the whole gang (engine/mods/GangWarNews.php, GangWarFair.php): what everybody is told, what scores beside fights, and wars that are asked for.
return [
    // `rules` 1 are wars from before this: fights and nights score, nothing else. `bell` is 1 once the last day has been rung in; `lead` is who everybody was last told is in front, and when
    "ALTER TABLE `v4_wars` ADD COLUMN `rules` TINYINT UNSIGNED NOT NULL DEFAULT 1",
    "ALTER TABLE `v4_wars` ADD COLUMN `bell` TINYINT UNSIGNED NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_wars` ADD COLUMN `lead` CHAR(1) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_wars` ADD COLUMN `lead_at` INT NOT NULL DEFAULT 0",
    // fight, night, lorry or block
    "ALTER TABLE `v4_war_hits` ADD COLUMN `kind` VARCHAR(8) NOT NULL DEFAULT 'fight'",
    // ten points at once were always a night (MCC_SIEGE_WAR): no fight has ever scored more than three
    "UPDATE `v4_war_hits` SET `kind` = 'night' WHERE `points` = 10 AND `kind` = 'fight'",
    // what one gang is still to be told: an event for each member if there is `html`, a line in its chat if there is `text`. `who` names them when the gang itself is gone by then
    "CREATE TABLE IF NOT EXISTS `v4_war_news` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `war` INT NOT NULL,
        `gang` INT NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        `at` INT NOT NULL,
        `html` TEXT NOT NULL,
        `text` VARCHAR(200) NOT NULL DEFAULT '',
        `who` TEXT NULL,
        `done` INT NOT NULL DEFAULT 0,
        KEY `waiting` (`done`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
