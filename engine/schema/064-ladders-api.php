<?php
// The week's ladder: one line a player a week, in the band of levels they started the week in. And API keys: several to a player,
// each with a name and a list of what it may read. Keys made before keep working, and may read what they could read before.
return [
    'CREATE TABLE IF NOT EXISTS `v4_week_ladder` (
        `week` CHAR(8) NOT NULL,
        `userid` INT NOT NULL,
        `band` TINYINT UNSIGNED NOT NULL,
        `points` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`week`, `userid`),
        KEY `best` (`week`, `points`),
        KEY `best_band` (`week`, `band`, `points`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_api_keys` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `name` VARCHAR(400) NOT NULL,
        `key_hash` CHAR(64) NOT NULL,
        `scopes` VARCHAR(200) NOT NULL,
        `created` INT UNSIGNED NOT NULL,
        `last_used` INT UNSIGNED NOT NULL DEFAULT 0,
        `calls` BIGINT NOT NULL DEFAULT 0,
        `window_start` INT UNSIGNED NOT NULL DEFAULT 0,
        `window_calls` INT NOT NULL DEFAULT 0,
        UNIQUE KEY `by_key` (`key_hash`),
        KEY `mine` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    "INSERT IGNORE INTO `v4_api_keys` (`userid`, `name`, `key_hash`, `scopes`, `created`, `last_used`, `calls`)
        SELECT `userid`, 'My key', `key_hash`, 'profile,bars,stats,money,items,gang', `created`, `last_used`, `calls` FROM `v3_api_keys`",
    // callers without a key are counted by a fingerprint of their address, kept for minutes
    'CREATE TABLE IF NOT EXISTS `v4_api_guests` (
        `who` CHAR(32) NOT NULL PRIMARY KEY,
        `minute` INT UNSIGNED NOT NULL,
        `calls` INT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
