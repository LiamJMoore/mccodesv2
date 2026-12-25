<?php
// What players have said and done for and against residents. It is on its way (`state` 0) until `lands`; then 1, or 2 when it came to nothing, or 3 when an endorsement has been looked at again.
// `heard` is whether it was the first that day, `moved` what it did to their clout. `story` is the line of v4_resident_news that was passed on: each is told once. `v4_king_heard` is why the city hears a resident spoken for, or against, once a day however many do it
return [
'CREATE TABLE IF NOT EXISTS `v4_king_acts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `resident` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `day` DATE NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `lands` INT UNSIGNED NOT NULL,
    `state` TINYINT NOT NULL DEFAULT 0,
    `push` TINYINT NOT NULL DEFAULT 0,
    `heard` TINYINT NOT NULL DEFAULT 0,
    `moved` TINYINT NOT NULL DEFAULT 0,
    `traced` TINYINT NOT NULL DEFAULT 0,
    `story` INT UNSIGNED NULL,
    `seat` VARCHAR(24) NOT NULL DEFAULT "",
    `before` INT NOT NULL DEFAULT 0,
    `after` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `once` (`userid`, `resident`, `day`),
    UNIQUE KEY `told` (`story`),
    KEY `due` (`state`, `lands`),
    KEY `spoken` (`kind`, `state`, `lands`),
    KEY `about` (`resident`, `state`, `lands`),
    KEY `today` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_king_heard` (
    `day` DATE NOT NULL,
    `resident` INT NOT NULL,
    `way` TINYINT NOT NULL,
    PRIMARY KEY (`day`, `resident`, `way`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
