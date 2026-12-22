<?php
// Chat rooms, who has read what, mutes, the bell limit for @names, and one row per ballot in a poll.
return [
    // kind 0 is a message; kind 1 says "message `ref` was removed", so a page that is already open hears about it by the same poll
    'CREATE TABLE IF NOT EXISTS `v4_chat` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `room` VARCHAR(12) NOT NULL,
        `kind` TINYINT NOT NULL DEFAULT 0,
        `ref` INT UNSIGNED NOT NULL DEFAULT 0,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `gone` TINYINT NOT NULL DEFAULT 0,
        `nonce` VARCHAR(32) DEFAULT NULL,
        `tags` VARCHAR(160) NOT NULL DEFAULT \'\',
        `text` VARCHAR(3000) NOT NULL DEFAULT \'\',
        KEY `in_room` (`room`, `id`),
        KEY `latest` (`room`, `kind`, `id`),
        KEY `by_player` (`userid`, `id`),
        UNIQUE KEY `once` (`userid`, `nonce`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_chat_seen` (
        `userid` INT NOT NULL,
        `room` VARCHAR(12) NOT NULL,
        `last_id` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `room`),
        KEY `here` (`room`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_chat_mutes` (
        `userid` INT NOT NULL PRIMARY KEY,
        `until` INT UNSIGNED NOT NULL,
        `by` INT NOT NULL,
        `reason` VARCHAR(1200) NOT NULL DEFAULT \'\'
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_chat_rings` (
        `userid` INT NOT NULL PRIMARY KEY,
        `at` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_talk_reports` (
        `kind` VARCHAR(8) NOT NULL,
        `ref` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`kind`, `ref`, `userid`),
        KEY `recent` (`kind`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_poll_votes` (
        `poll` INT NOT NULL,
        `userid` INT NOT NULL,
        `choice` TINYINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`poll`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
