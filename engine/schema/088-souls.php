<?php
// The people of the fourteen cities: how each is, what they think of each other, and what they remember of each player.
$people = $ties = [];
foreach (['harrow', 'harrow2', 'coast', 'line', 'end'] as $file) {
    preg_match_all('/^@ (\w+) \|.*?^ties: ([^\n]*)/ms', require dirname(__DIR__) . "/souls/{$file}.php", $found, PREG_SET_ORDER);
    foreach ($found as [, $who, $of]) {
        $people[] = "('{$who}')";
        preg_match_all('/(\w+)([+-]\d+)/', $of, $each, PREG_SET_ORDER);
        foreach ($each as [, $other, $val]) {
            $ties[] = "('{$who}', '{$other}', " . (int)$val . ')';
        }
    }
}
return [
    // `city` is 0 at home. `state`: '', hurt or away, until `until`. `spouse` and `ex` since `since`
    "CREATE TABLE IF NOT EXISTS `v4_souls` (
        `who` VARCHAR(10) NOT NULL PRIMARY KEY,
        `city` INT NOT NULL DEFAULT 0,
        `state` VARCHAR(5) NOT NULL DEFAULT '',
        `until` INT UNSIGNED NOT NULL DEFAULT 0,
        `spouse` VARCHAR(10) NOT NULL DEFAULT '',
        `ex` VARCHAR(10) NOT NULL DEFAULT '',
        `since` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what `a` thinks of `b`, from -100 to 100
    "CREATE TABLE IF NOT EXISTS `v4_souls_ties` (
        `a` VARCHAR(10) NOT NULL,
        `b` VARCHAR(10) NOT NULL,
        `val` SMALLINT NOT NULL DEFAULT 0,
        PRIMARY KEY (`a`, `b`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_souls_news` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `at` INT UNSIGNED NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        `a` VARCHAR(10) NOT NULL,
        `b` VARCHAR(10) NOT NULL DEFAULT '',
        `text` VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one player as one of them knows them. `mem` is what they remember, `gifts` how many of each item they have been given
    "CREATE TABLE IF NOT EXISTS `v4_souls_known` (
        `userid` INT NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `met` INT UNSIGNED NOT NULL,
        `seen` INT UNSIGNED NOT NULL DEFAULT 0,
        `warm` SMALLINT NOT NULL DEFAULT 0,
        `trust` SMALLINT NOT NULL DEFAULT 0,
        `grudge` SMALLINT NOT NULL DEFAULT 0,
        `cooled` INT UNSIGNED NOT NULL DEFAULT 0,
        `secret` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `talk_day` DATE NOT NULL DEFAULT '2000-01-01',
        `gift_day` DATE NOT NULL DEFAULT '2000-01-01',
        `tell_day` DATE NOT NULL DEFAULT '2000-01-01',
        `story_day` DATE NOT NULL DEFAULT '2000-01-01',
        `door_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `gifts` TEXT NOT NULL,
        `mem` TEXT NOT NULL,
        PRIMARY KEY (`userid`, `who`),
        KEY `fond` (`who`, `warm`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `now` is the scene in front of the player, '' for none; `seq` goes up with each, so an answer counts once. `heard` is when each scene was last played
    "CREATE TABLE IF NOT EXISTS `v4_souls_me` (
        `userid` INT NOT NULL PRIMARY KEY,
        `day` DATE NOT NULL DEFAULT '2000-01-01',
        `talks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `paid` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `door_day` DATE NOT NULL DEFAULT '2000-01-01',
        `seq` INT UNSIGNED NOT NULL DEFAULT 0,
        `now` TEXT NOT NULL,
        `heard` MEDIUMTEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what a player was seen to do on a day, and where. `told` once the people of that city have made up their minds about it
    "CREATE TABLE IF NOT EXISTS `v4_souls_deeds` (
        `userid` INT NOT NULL,
        `day` DATE NOT NULL,
        `deed` VARCHAR(8) NOT NULL,
        `city` INT NOT NULL DEFAULT 0,
        `n` INT UNSIGNED NOT NULL DEFAULT 1,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `day`, `deed`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what will come of something later: words that reach the person they were about
    "CREATE TABLE IF NOT EXISTS `v4_souls_due` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        KEY `mine` (`userid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // small jobs: bring a thing, carry a thing to somebody, or do something so many times (`base` is where the counter stood)
    "CREATE TABLE IF NOT EXISTS `v4_souls_asks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `day` DATE NOT NULL,
        `kind` VARCHAR(10) NOT NULL,
        `want` VARCHAR(10) NOT NULL DEFAULT '',
        `target` INT UNSIGNED NOT NULL DEFAULT 1,
        `base` INT UNSIGNED NOT NULL DEFAULT 0,
        `pay` INT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(4) NOT NULL DEFAULT 'open',
        `until` INT UNSIGNED NOT NULL,
        UNIQUE KEY `once` (`userid`, `who`, `day`),
        KEY `mine` (`userid`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    'INSERT IGNORE INTO `v4_souls` (`who`) VALUES ' . implode(', ', $people),
    'INSERT IGNORE INTO `v4_souls_ties` (`a`, `b`, `val`) VALUES ' . implode(', ', $ties),
    // room for the favours of these people beside those of the telephone
    "ALTER TABLE `v4_heat` MODIFY `boons` VARCHAR(600) NOT NULL DEFAULT ''",
    // the last day the lives of these people were moved on
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_souls_day', CURDATE(), 'string' FROM (SELECT 1 AS `x`) AS `one` WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_souls_day')",
];
