<?php
// Finding a gang: what a gang wants written on its door, when an application came in, what came of it, and who is looking
return [
// `open`: 0 nothing said, 1 ask first, 2 walk in, -1 shut
'ALTER TABLE `v4_gang` ADD COLUMN `want_level` SMALLINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN `want_hours` VARCHAR(6) NOT NULL DEFAULT \'\', ADD COLUMN `want_lang` VARCHAR(4) NOT NULL DEFAULT \'\',
    ADD COLUMN `card_by` INT NOT NULL DEFAULT 0, ADD COLUMN `card_at` INT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `applications` ADD COLUMN `appTIME` INT UNSIGNED NOT NULL DEFAULT 0',
// one line for each application sent, invitation made and open door walked through; the application itself stays in `applications` until it is answered.
// `gang` goes to 0 when the gang closes: the player still has the name and the answer
'CREATE TABLE IF NOT EXISTS `v4_gang_letters` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `gang` INT NOT NULL,
    `gang_name` VARCHAR(255) NOT NULL DEFAULT \'\',
    `kind` ENUM(\'ask\', \'bid\', \'walk\') NOT NULL,
    `app` INT NOT NULL DEFAULT 0,
    `by` INT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `state` ENUM(\'open\', \'yes\', \'no\', \'back\', \'gone\') NOT NULL DEFAULT \'open\',
    `why` VARCHAR(8) NOT NULL DEFAULT \'\',
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `of_player` (`userid`, `at`),
    KEY `of_gang` (`gang`, `kind`, `at`),
    KEY `of_app` (`app`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_seekers` (
    `userid` INT NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `after` VARCHAR(8) NOT NULL DEFAULT \'\',
    `hours` VARCHAR(6) NOT NULL DEFAULT \'\',
    `lang` VARCHAR(4) NOT NULL DEFAULT \'\',
    KEY `up` (`until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
