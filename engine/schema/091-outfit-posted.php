<?php
// Somebody from the outfit can be posted on a block of yours: `posted` is that block, or 0
return [
    'ALTER TABLE `v4_outfit` ADD `posted` INT UNSIGNED NOT NULL DEFAULT 0, ADD INDEX `v4_posted` (`posted`)',
];
