<?php
// LMCodes: films of things players did, for anybody with the link (engine/mods/Replay.php), who is in each, and who allows what.
return [
    // `data` is JSON: a copy of what the maker saw, with people as {0}, {1}... and never a name. `down` is who took it off: '', maker, them or staff
    "CREATE TABLE IF NOT EXISTS `v4_replays` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `code` CHAR(24) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
        `kind` VARCHAR(12) NOT NULL,
        `ref` INT UNSIGNED NOT NULL,
        `maker` INT NOT NULL,
        `title` VARCHAR(120) NOT NULL,
        `data` MEDIUMTEXT NOT NULL,
        `named` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `listed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `made` INT UNSIGNED NOT NULL,
        `seen` INT UNSIGNED NOT NULL DEFAULT 0,
        `down` VARCHAR(8) NOT NULL DEFAULT '',
        `down_at` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `code` (`code`),
        UNIQUE KEY `once` (`maker`, `kind`, `ref`),
        KEY `newest` (`made`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_replay_people` (
        `replay` INT UNSIGNED NOT NULL,
        `n` TINYINT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        PRIMARY KEY (`replay`, `n`),
        KEY `who` (`userid`, `replay`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how a player is shown in films other people make: 'name', or 'none' for not at all. No row: a stand-in
    "CREATE TABLE IF NOT EXISTS `v4_replay_faces` (
        `userid` INT NOT NULL PRIMARY KEY,
        `shown` VARCHAR(8) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the picture for link previews, drawn once and again when what it shows has changed (`look`)
    "CREATE TABLE IF NOT EXISTS `v4_replay_posters` (
        `replay` INT UNSIGNED NOT NULL PRIMARY KEY,
        `look` CHAR(32) NOT NULL,
        `img` MEDIUMBLOB NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
