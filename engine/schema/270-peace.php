<?php
// A week's peace between two players (engine/mods/Between.php): offered by one, and on once the other has said yes
return [
// `a` is the smaller number of the two; `state` is ask, on or no; `by` offered it, at `at`; `until` is when it ends; `a_told` when a last had a message about an offer
"CREATE TABLE IF NOT EXISTS `v4_peace` (
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `state` VARCHAR(3) NOT NULL,
    `by` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `a_told` INT UNSIGNED NOT NULL DEFAULT 0,
    `b_told` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`a`, `b`),
    KEY `offered` (`by`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
