<?php
// Pets differ now (engine/mods/Pets.php): `swap` is 1 for every pet from before that, whose owner may change the animal once;
// `way` is how it ran last, and `form` where it came in its last eight races
return [
    "ALTER TABLE `v3_pets` ADD `swap` TINYINT UNSIGNED NOT NULL DEFAULT 1, ADD `way` VARCHAR(6) NOT NULL DEFAULT '', ADD `form` VARCHAR(8) NOT NULL DEFAULT ''",
];
