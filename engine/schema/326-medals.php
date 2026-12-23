<?php
/**
 * LMCodes: medals for everything there is a counter for (engine/mods/Achievements.php). Whoever had already done enough gets theirs
 * here, all at once: `past` 1 is a medal whose money waits on the medals page, taken once and in one sum (achievements_past_take).
 * One message each says so, to those who have been here this month. Every statement can be run again without doing anything twice.
 */
$medals = [
    'encounters_25' => ['encounters', 25],
    'encounters_1000' => ['encounters', 1000],
    'cons_3' => ['cons', 3],
    'cons_20' => ['cons', 20],
    'chases_3' => ['chases', 3],
    'chases_100' => ['chases', 100],
    'runs_10' => ['runs', 10],
    'runs_300' => ['runs', 300],
    'run_profit_250k' => ['run_profit', 250000],
    'travel_10' => ['travel', 10],
    'travel_250' => ['travel', 250],
    'hunts_5' => ['hunts', 5],
    'hunts_50' => ['hunts', 50],
    'phone_jobs_5' => ['phone_jobs', 5],
    'phone_jobs_150' => ['phone_jobs', 150],
    'nights_3' => ['nights', 3],
    'nights_20' => ['nights', 20],
    'sprung_1' => ['sprung', 1],
    'sprung_10' => ['sprung', 10],
    'jobs_beaten_5' => ['jobs_beaten', 5],
    'jobs_beaten_100' => ['jobs_beaten', 100],
    'jobs_drawn_1' => ['jobs_drawn', 1],
    'jobs_drawn_10' => ['jobs_drawn', 10],
    'pots_10' => ['pots', 10],
    'pots_500' => ['pots', 500],
    'tourneys_1' => ['tourneys', 1],
    'tourneys_10' => ['tourneys', 10],
    'horses_won_1' => ['horses_won', 1],
    'horses_won_25' => ['horses_won', 25],
    'bouts_5' => ['bouts', 5],
    'bouts_40' => ['bouts', 40],
    'club_nights_5' => ['club_nights', 5],
    'club_nights_150' => ['club_nights', 150],
    'firms_3' => ['firms', 3],
    'shifts_10' => ['shifts', 10],
    'shifts_150' => ['shifts', 150],
    'contracts_5' => ['contracts', 5],
    'contracts_100' => ['contracts', 100],
    'firm_tens_1' => ['firm_tens', 1],
    'firm_tens_15' => ['firm_tens', 15],
    'wells_1' => ['wells', 1],
    'prowls_3' => ['prowls', 3],
    'prowls_50' => ['prowls', 50],
    'unmasked_1' => ['unmasked', 1],
    'unmasked_10' => ['unmasked', 10],
    'secrets_3' => ['secrets', 3],
    'secrets_60' => ['secrets', 60],
    'roads_5' => ['roads', 5],
    'roads_60' => ['roads', 60],
    'sittings_5' => ['sittings', 5],
    'sittings_100' => ['sittings', 100],
    'lessons_10' => ['lessons', 10],
    'lessons_150' => ['lessons', 150],
    'insides_10' => ['insides', 10],
    'insides_100' => ['insides', 100],
    'inside_jobs_1' => ['inside_jobs', 1],
    'inside_jobs_10' => ['inside_jobs', 10],
];
$note = "Medals are given for everything now, and what you had already done counts. Yours are on the wall, with a little money waiting. Fame counts all of it too, so places on that board have moved. <a href=\\'achievements.php\\'>See your medals</a>";
$out = ['ALTER TABLE `v3_achievements` ADD COLUMN `past` TINYINT NOT NULL DEFAULT 0', 'ALTER TABLE `v3_achievements` ADD KEY `by_ach` (`ach`)'];
foreach ($medals as $key => [$stat, $target]) {
    $out[] = "INSERT IGNORE INTO `v3_achievements` (`userid`, `ach`, `earned`, `past`) SELECT `p`.`userid`, '{$key}', UNIX_TIMESTAMP(), 1 FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`stat` = '{$stat}' AND `p`.`amount` >= {$target}";
}
$out[] = "INSERT INTO `events` (`evUSER`, `evTIME`, `evREAD`, `evTEXT`) SELECT `u`.`userid`, UNIX_TIMESTAMP(), 0, '{$note}' FROM `users` AS `u` WHERE `u`.`user_level` <> 0 AND `u`.`laston` > UNIX_TIMESTAMP() - 2592000
    AND EXISTS (SELECT 1 FROM `v3_achievements` AS `a` WHERE `a`.`userid` = `u`.`userid` AND `a`.`past` = 1) AND NOT EXISTS (SELECT 1 FROM `events` AS `e` WHERE `e`.`evUSER` = `u`.`userid` AND `e`.`evTEXT` = '{$note}')";
$out[] = "UPDATE `users` AS `u` SET `u`.`new_events` = (SELECT COUNT(*) FROM `events` AS `e` WHERE `e`.`evUSER` = `u`.`userid` AND `e`.`evREAD` = 0) WHERE EXISTS (SELECT 1 FROM `events` AS `n` WHERE `n`.`evUSER` = `u`.`userid` AND `n`.`evTEXT` = '{$note}')";
return $out;
