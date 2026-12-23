<?php
// Whether a player has ever finished a course is asked on every home page (engine/mods/Ready.php), and this table had no index at all
return ["ALTER TABLE `coursesdone` ADD INDEX `who` (`userid`)"];
