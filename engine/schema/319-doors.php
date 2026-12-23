<?php
// The pages of the city, and when each was first there: how somebody who has been away is shown what is new (engine/mods/Affairs.php). 0: there from the start
return [
"CREATE TABLE IF NOT EXISTS `v4_doors` (
    `page` VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    `seen` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
