<?php
// The outfit's days (engine/mods/OutfitDay.php): what somebody did last (`was`, for so many hours), so that it can be asked for again; the
// job of the day they are out on (`job`), and what it, or an answer, does to the money (percent) and to the risk (points); and the
// question they have sent word about (`ask`), when it reaches the player and what was answered
return [
    "ALTER TABLE `v4_outfit` ADD `was` VARCHAR(8) NOT NULL DEFAULT '', ADD `was_hours` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD `job` VARCHAR(16) NOT NULL DEFAULT '', ADD `job_pay` SMALLINT NOT NULL DEFAULT 0, ADD `job_risk` SMALLINT NOT NULL DEFAULT 0,
        ADD `ask` VARCHAR(16) NOT NULL DEFAULT '', ADD `ask_at` INT UNSIGNED NOT NULL DEFAULT 0, ADD `answer` TINYINT UNSIGNED NOT NULL DEFAULT 0",
];
