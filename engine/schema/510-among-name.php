<?php
// A name in each city (engine/mods/Among.php): what a player has done there, and what it has made of them
return [
// trust and fear: 0 to 1000, as they were at `at`; they fade, and among_faded() says what is left. day, today: what has counted today, {"crimes": 3}
"CREATE TABLE IF NOT EXISTS `v4_among_name` (
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `trust` DOUBLE NOT NULL DEFAULT 0,
    `fear` DOUBLE NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `day` DATE NOT NULL DEFAULT '2000-01-01',
    `today` TEXT NOT NULL,
    PRIMARY KEY (`userid`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what for: how often, when last, and what or whom it was about (a company, a street; never another player)
"CREATE TABLE IF NOT EXISTS `v4_among_deeds` (
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `deed` VARCHAR(12) NOT NULL,
    `n` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `about` VARCHAR(80) NOT NULL DEFAULT '',
    PRIMARY KEY (`userid`, `city`, `deed`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what a name has opened. kind: table, tip, job, warning. ref: the company, the resident who is coming, the ask. state: open, used, gone
"CREATE TABLE IF NOT EXISTS `v4_among_doors` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `resident` INT NOT NULL,
    `ref` INT NOT NULL DEFAULT 0,
    `facts` TEXT NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'open',
    `made` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    KEY `theirs` (`userid`, `state`, `ends`),
    KEY `whose` (`resident`, `state`),
    KEY `over` (`state`, `ends`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
