<?php
// The daily reward (engine/mods/Daily.php): spare days in hand. NULL is "never counted", and is worked out from the run somebody is on when they next claim,
// so a run that was long already has earned its spares, and nobody's row has to be written to now
return ["ALTER TABLE `v3_daily` ADD COLUMN `spares` TINYINT UNSIGNED NULL DEFAULT NULL"];
