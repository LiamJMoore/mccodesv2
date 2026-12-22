<?php
return [
    // a game of Crosstown (engine/mods/Crosstown.php). `asked` is who it was offered to, 0 for anybody; `regular` is set, and `b` 0, when the game plays the other side
    "CREATE TABLE IF NOT EXISTS `v4_crosstown` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `a` INT NOT NULL,
    `b` INT NOT NULL DEFAULT 0,
    `asked` INT NOT NULL DEFAULT 0,
    `regular` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `stake` INT UNSIGNED NOT NULL DEFAULT 0,
    `a_day` DATE NOT NULL,
    `b_day` DATE NULL DEFAULT NULL,
    `status` VARCHAR(5) NOT NULL DEFAULT 'offer',
    `turn` INT NOT NULL DEFAULT 0,
    `step` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `until` INT UNSIGNED NOT NULL,
    `winner` INT NOT NULL DEFAULT 0,
    `how` VARCHAR(6) NOT NULL DEFAULT '',
    `state` TEXT NOT NULL,
    `secret` TEXT NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    KEY `a` (`a`, `status`),
    KEY `b` (`b`, `status`),
    KEY `asked` (`status`, `asked`, `id`),
    KEY `due` (`status`, `until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
