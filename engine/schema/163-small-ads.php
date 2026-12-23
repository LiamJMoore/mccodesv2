<?php
// LMCodes: small ads: a line in the paper, paid for by the day (engine/mods/SmallAds.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_small_ads` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `text` VARCHAR(600) NOT NULL,
    `paid` INT UNSIGNED NOT NULL,
    `placed` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'on',
    `pulled_by` INT NOT NULL DEFAULT 0,
    KEY `running` (`state`, `ends`),
    KEY `mine` (`userid`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
