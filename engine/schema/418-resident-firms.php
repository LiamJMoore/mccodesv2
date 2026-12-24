<?php
// A company a resident runs (engine/mods/ResidentFirms.php): 1 in `npc`. It is left out of everything that measures players' companies against each other
return ['ALTER TABLE `v4_firms` ADD COLUMN `npc` TINYINT UNSIGNED NOT NULL DEFAULT 0'];
