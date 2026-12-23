<?php
// A war with a gang that is too young or too small to be declared on: it is asked, and says yes or no (engine/mods/GangWarFair.php).
return [
    "CREATE TABLE IF NOT EXISTS `v4_war_asks` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `gang` INT NOT NULL,
        `on_gang` INT NOT NULL,
        `by_user` INT NOT NULL,
        `at` INT NOT NULL,
        `until` INT NOT NULL,
        `state` VARCHAR(5) NOT NULL DEFAULT 'open',
        `answered` INT NOT NULL DEFAULT 0,
        KEY `asked` (`on_gang`, `state`),
        KEY `asking` (`gang`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
