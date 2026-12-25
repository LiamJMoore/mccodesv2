<?php
// The news of power (engine/mods/Tales.php): each story as it was told, with [[p:number]] where a person stands, and what it was made from
// (`src`, `ref`: a row of a book, told once). `v4_tale_used` keeps which sentences have been printed, so that none comes round again within the week
return [
'CREATE TABLE IF NOT EXISTS `v4_tales` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `src` CHAR(1) NOT NULL,
    `ref` INT UNSIGNED NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `them` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `firm` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `weight` SMALLINT NOT NULL DEFAULT 0,
    `gangn` VARCHAR(80) NOT NULL DEFAULT \'\',
    `firmn` VARCHAR(80) NOT NULL DEFAULT \'\',
    `line` VARCHAR(255) NOT NULL DEFAULT \'\',
    `head` VARCHAR(200) NOT NULL,
    `body` TEXT NOT NULL,
    `watch` VARCHAR(400) NOT NULL DEFAULT \'\',
    UNIQUE KEY `once` (`src`, `ref`),
    KEY `at` (`at`),
    KEY `kind` (`kind`, `at`),
    KEY `who` (`who`, `at`),
    KEY `them` (`them`, `at`),
    KEY `gang` (`gang`, `at`),
    KEY `firm` (`firm`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_tale_used` (
    `piece` CHAR(10) NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// what the residents' book calls news, without reading past ten thousand scuffles
'ALTER TABLE `v4_resident_news` ADD KEY `news` (`big`, `at`, `kind`)',
];
