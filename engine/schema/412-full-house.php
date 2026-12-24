<?php
// 250 residents, at every level (engine/mods/Residents.php). A game whose staff sent them all away (0) is left as it is; `filled` lets the new ones arrive ten a minute.
return [
"UPDATE `settings` SET `conf_value` = '250' WHERE `conf_name` = 'resident_target' AND CAST(`conf_value` AS UNSIGNED) BETWEEN 1 AND 249",
"UPDATE `settings` SET `conf_value` = REPLACE(`conf_value`, '\"filled\":1', '\"filled\":0') WHERE `conf_name` = 'resident_marks'",
];
