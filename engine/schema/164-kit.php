<?php
// The things a player has put a star on, so that they are not sold, sent or listed by mistake (engine/mods/Kit.php). By item, not by stack.
return [
"CREATE TABLE IF NOT EXISTS `v4_kit_stars` (
    `userid` INT NOT NULL,
    `item` INT NOT NULL,
    PRIMARY KEY (`userid`, `item`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
