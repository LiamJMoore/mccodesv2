<?php
// How a player wants to be fought for while they are away: a plan for each moment of a fight (engine/mods/FightOrders.php). No row means no orders
return [
    "CREATE TABLE IF NOT EXISTS `v4_fight_orders` (
        `userid` INT NOT NULL PRIMARY KEY,
        `first` VARCHAR(8) NOT NULL DEFAULT 'mixed',
        `hurt` VARCHAR(8) NOT NULL DEFAULT 'mixed',
        `them` VARCHAR(8) NOT NULL DEFAULT 'mixed',
        `since` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
