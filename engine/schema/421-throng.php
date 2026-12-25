<?php
// Ten thousand residents where there were to be a thousand or more (engine/mods/Residents.php). A game whose staff chose fewer keeps them. Past a thousand they come only while the host's timer runs and keeps up (resident_may_come)
return ["UPDATE `settings` SET `conf_value` = '10000' WHERE `conf_name` = 'resident_target' AND CAST(`conf_value` AS UNSIGNED) BETWEEN 1000 AND 9999"];
