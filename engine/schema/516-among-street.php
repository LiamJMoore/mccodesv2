<?php
// Which players have their rooms in a street, for the ones who live there too (engine/mods/AmongBlock.php)
return [
'ALTER TABLE `v4_among_me` ADD KEY `on_street` (`city`, `lot`)',
];
