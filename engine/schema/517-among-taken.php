<?php
// taken: when a player first opened block.php, and so took their rooms. Until then nobody is told that they live there (engine/mods/AmongBlock.php).
// over: for clearing troubles away that ended long ago (among_round)
return [
'ALTER TABLE `v4_among_me` ADD COLUMN `taken` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `moved`',
'ALTER TABLE `v4_among_trouble` ADD KEY `over` (`ended`)',
];
