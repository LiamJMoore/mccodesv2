<?php
// Earwig, what the city posts (engine/mods/Feed.php). A post by a player has `userid`; one by the city has `voice` and names people by [[p:number]].
// `at` can lie ahead: an answer that has not been given yet is not shown. `cast` is which of the city's own have heard it, `heard` how many players.
return [
"CREATE TABLE IF NOT EXISTS `v4_feed_posts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `parent` INT UNSIGNED NOT NULL DEFAULT 0,
    `userid` INT NOT NULL DEFAULT 0,
    `voice` VARCHAR(12) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(12) NOT NULL DEFAULT '',
    `tag` VARCHAR(24) NOT NULL DEFAULT '',
    `text` TEXT NOT NULL,
    `tags` VARCHAR(255) NOT NULL DEFAULT '',
    `piece` VARCHAR(32) NOT NULL DEFAULT '',
    `about` INT NOT NULL DEFAULT 0,
    `heard` INT UNSIGNED NOT NULL DEFAULT 0,
    `cast` VARCHAR(160) NOT NULL DEFAULT '',
    `nonce` VARCHAR(32) DEFAULT NULL,
    `gone` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY `line` (`parent`, `at`, `id`),
    KEY `by` (`userid`, `at`),
    KEY `voiced` (`voice`, `at`),
    KEY `trend` (`tag`, `at`),
    KEY `told` (`about`, `at`),
    UNIQUE KEY `once` (`userid`, `nonce`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_feed_likes` (
    `post` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`post`, `userid`),
    KEY `by` (`userid`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `how`: 1 listens, -1 has covered their ears (the city's own only), 0 did once
"CREATE TABLE IF NOT EXISTS `v4_feed_ears` (
    `userid` INT NOT NULL,
    `target` INT NOT NULL DEFAULT 0,
    `voice` VARCHAR(12) NOT NULL DEFAULT '',
    `how` TINYINT NOT NULL DEFAULT 1,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `target`, `voice`),
    KEY `ears` (`target`, `how`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_feed_used` (
    `piece` VARCHAR(32) NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_feed_rows` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `row` VARCHAR(12) NOT NULL,
    `post` INT UNSIGNED NOT NULL DEFAULT 0,
    `started` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `a` INT UNSIGNED NOT NULL DEFAULT 0,
    `b` INT UNSIGNED NOT NULL DEFAULT 0,
    `result` VARCHAR(4) NOT NULL DEFAULT '',
    KEY `ends` (`ends`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_feed_sides` (
    `row` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `side` CHAR(1) NOT NULL,
    PRIMARY KEY (`row`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `seen` is when they last looked at what is for them, `rung` when they were last rung about it
"CREATE TABLE IF NOT EXISTS `v4_feed_me` (
    `userid` INT NOT NULL PRIMARY KEY,
    `seen` INT UNSIGNED NOT NULL DEFAULT 0,
    `rung` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_feed_state` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `state` MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_feed_state` (`id`, `state`) VALUES (1, '{}')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_feed_due', '1', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_feed_due')",
];
