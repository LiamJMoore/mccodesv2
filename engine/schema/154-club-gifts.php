<?php
// The club's keepsakes: one for each calendar month a member came and collected it (engine/mods/ClubRoom.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_club_gifts` (
    `userid` INT NOT NULL,
    `month` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `month`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
