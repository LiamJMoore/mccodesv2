<?php
// Life inside a gang: the house and its two old hands, and being made
return [
// founded: 0 when nobody wrote it down (gangs from before this). bar and books: which one it is, one up each time somebody new takes the job.
// next: when something may turn up on the table. rolled: the last week whose deeds are in v4_gang_tally. oath: four numbers, empty for the house's own
"CREATE TABLE IF NOT EXISTS `v4_gang_house` (
    `gang` INT NOT NULL PRIMARY KEY,
    `founded` INT UNSIGNED NOT NULL DEFAULT 0,
    `begun` INT UNSIGNED NOT NULL,
    `bar` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `books` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `bar_mood` TINYINT NOT NULL DEFAULT 0,
    `books_mood` TINYINT NOT NULL DEFAULT 0,
    `oath` VARCHAR(16) NOT NULL DEFAULT '',
    `next` INT UNSIGNED NOT NULL,
    `rolled` CHAR(8) NOT NULL DEFAULT '',
    KEY `next` (`next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// state: ask (waiting for the sponsor), path, call (the room is ready), made. sponsor 0 is whoever is behind the bar. A row that is 'made' stays when they leave
"CREATE TABLE IF NOT EXISTS `v4_gang_made` (
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `state` VARCHAR(4) NOT NULL DEFAULT 'ask',
    `sponsor` INT NOT NULL DEFAULT 0,
    `asked` INT UNSIGNED NOT NULL,
    `ask1` VARCHAR(12) NOT NULL DEFAULT '',
    `base1` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `ask2` VARCHAR(12) NOT NULL DEFAULT '',
    `base2` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `test` VARCHAR(12) NOT NULL DEFAULT '',
    `answer` CHAR(1) NOT NULL DEFAULT '',
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL DEFAULT 0,
    `oath` VARCHAR(16) NOT NULL DEFAULT '',
    PRIMARY KEY (`gang`, `userid`),
    KEY `sponsor` (`gang`, `sponsor`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// who stood in the room for whom
"CREATE TABLE IF NOT EXISTS `v4_gang_stood` (
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `witness` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`gang`, `userid`, `witness`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
