<?php
// The gyms of the city: who has joined which, where they train now, and how much they have done there (engine/mods/Gym.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_gym_members` (
    `userid` INT NOT NULL,
    `gym` VARCHAR(12) NOT NULL,
    `joined` INT UNSIGNED NOT NULL DEFAULT 0,
    `here` TINYINT NOT NULL DEFAULT 0,
    `sessions` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `gym`),
    KEY `board` (`gym`, `sessions`),
    KEY `about` (`here`, `gym`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
