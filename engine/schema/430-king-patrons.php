<?php
// Players who stand behind a resident (engine/mods/Kingmaker.php), one row each. `climber` is whom they are behind, or 0; `done` what they have done for them, `called` what they have asked back,
// `seat` where that climber sat when it was last looked at. `word` is what the player's own word is worth, 0 to 100
return [
'CREATE TABLE IF NOT EXISTS `v4_king_patrons` (
    `userid` INT NOT NULL PRIMARY KEY,
    `climber` INT NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `done` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `called` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `seat` VARCHAR(24) NOT NULL DEFAULT "",
    `seat_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `looked` INT UNSIGNED NOT NULL DEFAULT 0,
    `word` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `turned_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `desk_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `point_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `grudge` INT NOT NULL DEFAULT 0,
    `grudge_at` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `behind` (`climber`, `done`),
    KEY `look` (`looked`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
