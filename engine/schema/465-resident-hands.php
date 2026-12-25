<?php
// The ordinary hands residents' companies have on the payroll beyond the posts players can have (engine/mods/ResidentHands.php). Residents only, each with one company at most.
// `wage` is a day of it; what they have put by out of it is in v4_resident_means, where no player can reach it, with `next` at the end of time: they are not looking for a company
return ['CREATE TABLE IF NOT EXISTS `v4_resident_hands` (
    `userid` INT NOT NULL PRIMARY KEY,
    `firm` INT UNSIGNED NOT NULL,
    `wage` INT UNSIGNED NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `crew` (`firm`, `wage`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
