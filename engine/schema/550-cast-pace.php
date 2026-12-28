<?php
// The Twelve play five times as much: about five dollars a day. Only where they are already switched on, so a new game starts with the old small limit
return [
"UPDATE `settings` AS `c` INNER JOIN `settings` AS `o` ON `o`.`conf_name` = 'cast_on' AND `o`.`conf_value` = '1' SET `c`.`conf_value` = '155' WHERE `c`.`conf_name` = 'cast_cap' AND CAST(`c`.`conf_value` AS UNSIGNED) BETWEEN 1 AND 154",
];
