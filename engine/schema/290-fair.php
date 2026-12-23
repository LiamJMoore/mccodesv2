<?php
// Fair fights (engine/mods/Fair.php). One row for a player who has been beaten or has started on somebody: `broke` is the moment they first
// did, `rest_from` to `rest_to` when nobody may start on them, `beats` how many rests have followed one another, `beaten` the last beating,
// and `dare_to` until when they have asked for it (engine/mods/Bounties.php)
return [
    'CREATE TABLE IF NOT EXISTS `v4_fair` (
        `userid` INT NOT NULL PRIMARY KEY,
        `broke` INT UNSIGNED NOT NULL DEFAULT 0,
        `rest_from` INT UNSIGNED NOT NULL DEFAULT 0,
        `rest_to` INT UNSIGNED NOT NULL DEFAULT 0,
        `beats` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `beaten` INT UNSIGNED NOT NULL DEFAULT 0,
        `dare_to` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // who has beaten whom lately is asked before each fight
    'ALTER TABLE `attacklogs` ADD KEY `v4_pair` (`attacker`, `attacked`, `time`)',
];
