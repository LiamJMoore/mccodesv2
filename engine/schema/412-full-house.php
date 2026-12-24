<?php
// A thousand residents, at every level (engine/mods/Residents.php). A game whose staff sent them all away (0) is left as it is; `filled` lets the new ones arrive a few at a time until it is full.
return [
"UPDATE `settings` SET `conf_value` = '1000' WHERE `conf_name` = 'resident_target' AND CAST(`conf_value` AS UNSIGNED) BETWEEN 1 AND 999",
"UPDATE `settings` SET `conf_value` = REPLACE(`conf_value`, '\"filled\":1', '\"filled\":0') WHERE `conf_name` = 'resident_marks'",
];
