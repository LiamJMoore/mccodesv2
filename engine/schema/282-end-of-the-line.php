<?php
// The season pass (engine/mods/Season.php): when somebody reached the last stop of a month. 0 is not yet, 1 is that they did, before anybody wrote down the day
return ["ALTER TABLE `v3_season` ADD COLUMN `done` INT UNSIGNED NOT NULL DEFAULT 0",
    'UPDATE `v3_season` SET `done` = 1 WHERE `done` = 0 AND `xp` >= 12000'];
