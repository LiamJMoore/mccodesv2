<?php
// The people companies hire who are not players (engine/mods/FirmCrew.php). While somebody works for a company they live in that company's own row, in `st`;
// this is where they are when they do not. `firm` is who they work for, 0 for nobody; `promised` is a company that has written to them; `was` is where they worked last;
// `at` is when they can be seen again. `data` is the person, as JSON
return [
"CREATE TABLE IF NOT EXISTS `v4_firm_people` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `firm` INT UNSIGNED NOT NULL DEFAULT 0,
    `kind` VARCHAR(10) NOT NULL,
    `post` VARCHAR(10) NOT NULL,
    `name` VARCHAR(50) NOT NULL,
    `promised` INT UNSIGNED NOT NULL DEFAULT 0,
    `wage` INT UNSIGNED NOT NULL DEFAULT 0,
    `was` VARCHAR(40) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `data` TEXT NOT NULL,
    KEY `kind_firm` (`kind`, `firm`, `at`),
    KEY `promised` (`promised`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// who worked there and what was on sale when an offer for a company was made, as JSON. NULL: the offer is older than this
'ALTER TABLE `v4_firm_offers` ADD COLUMN `crew` TEXT NULL',
];
