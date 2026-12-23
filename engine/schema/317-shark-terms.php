<?php
// The loan shark's terms (engine/mods/Loan.php): what an arrangement added and what favours took off; the one more week; the share of
// what somebody makes, when it was agreed (his interest stops there), the last line of their ledger he has had his part of, and what
// he has had since he last called; and the favour in hand
return [
"ALTER TABLE `v3_loans`
    ADD COLUMN `extra` BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN `off` BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN `week` TINYINT NOT NULL DEFAULT 0,
    ADD COLUMN `share` INT NOT NULL DEFAULT 0,
    ADD COLUMN `stops` INT NOT NULL DEFAULT 0,
    ADD COLUMN `seen` BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN `since` BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN `favour` VARCHAR(12) NOT NULL DEFAULT '',
    ADD COLUMN `fav_base` BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN `fav_done` TINYINT NOT NULL DEFAULT 0,
    ADD COLUMN `fav_last` INT NOT NULL DEFAULT 0",
];
