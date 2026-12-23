<?php
// What a job lets somebody know, and the job they do on their own firm (engine/mods/Insider.php).
return [
    // `eye` is where at work they look; `shifts` and `days` the shifts (v4_career.total) and company days already counted; `points` go towards the next thing noticed, at 100.
    // `talk` is what people at work say about them; `folk` how often each buyer has bought; `seen` the pieces turned up lately; `plan` the big job, as JSON, or ''
    "CREATE TABLE IF NOT EXISTS `v4_insider` (
        `userid` INT NOT NULL PRIMARY KEY,
        `eye` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `shifts` INT UNSIGNED NOT NULL DEFAULT 0,
        `days` INT UNSIGNED NOT NULL DEFAULT 0,
        `points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `talk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `rest` INT UNSIGNED NOT NULL DEFAULT 0,
        `seq` INT UNSIGNED NOT NULL DEFAULT 0,
        `folk` VARCHAR(120) NOT NULL DEFAULT '',
        `seen` VARCHAR(600) NOT NULL DEFAULT '',
        `plan` TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a piece of knowledge, with one owner. `what` is its place in engine/insider/. `mark` is what it was used on, and is unique: one for a case, an operation, a crew member's heist
    "CREATE TABLE IF NOT EXISTS `v4_insider_know` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `what` VARCHAR(20) NOT NULL,
        `got` INT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        `state` ENUM('held','used') NOT NULL DEFAULT 'held',
        `how` VARCHAR(8) NOT NULL DEFAULT '',
        `ref` INT UNSIGNED NOT NULL DEFAULT 0,
        `used` INT UNSIGNED NOT NULL DEFAULT 0,
        `bought` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `mark` VARCHAR(32) NULL,
        UNIQUE KEY `mark` (`mark`),
        KEY `mine` (`userid`, `state`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
