<?php
// Second wind: the energy that would have been lost while a player's bar stood full (engine/mods/SecondWind.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_second_wind` (
    `userid` INT NOT NULL PRIMARY KEY,
    `kept` DECIMAL(9,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
