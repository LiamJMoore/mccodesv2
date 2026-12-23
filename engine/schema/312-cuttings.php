<?php
// Being in the paper (engine/mods/Cuttings.php): the front pages a player was on, and what they said when the night desk rang
return [
    // `slot` is the story: 0 the lead, 1 to 3 the ones beside it. The words are not copied: they are read from the edition
    "CREATE TABLE IF NOT EXISTS `v4_courier_cuts` (
        `userid` INT NOT NULL,
        `day` DATE NOT NULL,
        `slot` TINYINT NOT NULL DEFAULT 0,
        `told` TINYINT NOT NULL DEFAULT 0,
        `pinned` TINYINT NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `day` is the edition it is for, `text` the line of the Wire that made them ring, `said` which of three answers, or '' for none yet
    "CREATE TABLE IF NOT EXISTS `v4_courier_calls` (
        `userid` INT NOT NULL,
        `day` DATE NOT NULL,
        `kind` VARCHAR(12) NOT NULL,
        `weight` SMALLINT NOT NULL DEFAULT 0,
        `text` VARCHAR(200) NOT NULL,
        `at` INT NOT NULL,
        `said` VARCHAR(5) NOT NULL DEFAULT '',
        PRIMARY KEY (`userid`, `day`),
        KEY `for_the_day` (`day`, `said`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
