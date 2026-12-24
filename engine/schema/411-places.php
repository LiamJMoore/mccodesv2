<?php
// The menu's pinned places (engine/mods/Places.php): `pins` is a list of pages with a line between them, '-' for none.
// engine_places_old is the last player who was here before the city opened a little at a time: they and everybody before them keep all of it.
return [
"CREATE TABLE IF NOT EXISTS `v4_pins` (
    `userid` INT NOT NULL PRIMARY KEY,
    `pins` VARCHAR(400) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_places_old', (SELECT COALESCE(MAX(`userid`), 0) FROM `users`), 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_places_old')",
];
