<?php
// How a player has arranged their profile (engine/mods/Showcase.php).
return [
    // `back` is what they stand in front of; `lead` the card that comes first; `hide` the cards nobody else is shown, with commas between;
    // `title` the medal they go by. `ranks` is where they stand in the city, as it was at `ranked`
    "CREATE TABLE IF NOT EXISTS `v4_showcase` (
        `userid` INT NOT NULL PRIMARY KEY,
        `back` VARCHAR(8) NOT NULL DEFAULT '',
        `lead` VARCHAR(8) NOT NULL DEFAULT '',
        `hide` VARCHAR(200) NOT NULL DEFAULT '',
        `title` VARCHAR(40) NOT NULL DEFAULT '',
        `ranks` VARCHAR(2000) NOT NULL DEFAULT '',
        `ranked` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how many people hold a medal
    'ALTER TABLE `v3_achievements` ADD KEY `v4_ach` (`ach`)',
];
