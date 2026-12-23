<?php
// A machine of your own (engine/mods/Mate.php). v4_mate: one a player. `used` is how far down each list of lines it has got, `ctx` what the talk was about
// last, `days` on how many days they have talked, `sore` how badly it has taken what was said to it, and `day`, `line`, `line_go` and `line_key` the one
// thing it noticed today, with the last few things it noticed in `seen`
return [
    "CREATE TABLE IF NOT EXISTS `v4_mate` (
        `userid` INT NOT NULL PRIMARY KEY,
        `name` VARCHAR(20) NOT NULL,
        `temper` VARCHAR(8) NOT NULL,
        `shell` VARCHAR(8) NOT NULL,
        `colour` VARCHAR(8) NOT NULL,
        `made` INT UNSIGNED NOT NULL DEFAULT 0,
        `asks` INT UNSIGNED NOT NULL DEFAULT 0,
        `days` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `last_day` INT UNSIGNED NOT NULL DEFAULT 0,
        `sore` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `story` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `ctx` VARCHAR(400) NOT NULL DEFAULT '',
        `used` TEXT NOT NULL,
        `day` INT UNSIGNED NOT NULL DEFAULT 0,
        `line` VARCHAR(700) NOT NULL DEFAULT '',
        `line_go` VARCHAR(160) NOT NULL DEFAULT '',
        `line_key` VARCHAR(16) NOT NULL DEFAULT '',
        `seen` VARCHAR(160) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
