<?php
// The crimes page opens where a player left off, and offers the last thing they tried again (criminal.php, engine/mods/CrimeScene.php).
return [
    'ALTER TABLE `v4_craft` ADD COLUMN `last` INT NOT NULL DEFAULT 0',
];
