<?php
declare(strict_types=1);
/** What the game asks its database in each hour, by who asked (engine/Questions.php). */
return ["CREATE TABLE IF NOT EXISTS `v4_questions` (
    `hour` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `n` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`hour`, `kind`)
) ENGINE=InnoDB"];
