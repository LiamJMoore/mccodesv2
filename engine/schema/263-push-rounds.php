<?php
// Notifications: the things that come round (engine/mods/Ready.php) which a player wants to hear about. `kinds` keeps the older ones, as it was
return ["ALTER TABLE `v4_push` ADD COLUMN `rounds` VARCHAR(400) NOT NULL DEFAULT ''"];
