<?php
// What a course teaches does something now (MCC_KNOW in engine/mods/School.php): everybody who has finished one knows it from today. The words are those of that list
$like = [
    'locks' => ['Locks and %', '% locks %', '% locks', '%locksmith%', '%lock picking%'], 'law' => ['%contract law%', '%criminal law%', '%common law%'], 'anatomy' => ['%anatomy%', '%rescue%', '%first aid%'],
    'engines' => ['Engine', 'Engines', 'Engine %', 'Engines %', '% engine', '% engines', '% engine %', '% engines %', 'motor%', '% motor%'], 'cards' => ['Card %', 'Cards%', '% card', '% cards', '% card %', '% cards %'],
    'sea' => ['%seamanship%', '%naval%', '%rigging%', '%sailing%'], 'chemistry' => ['%chemistry%', '%distilling%'], 'tunnels' => ['%bricklaying%', '%structural%', '% pit %', 'pit %', '%mining%', '%latin', '%latin %'],
    'figures' => ['%balance sheet%', '%bookkeeping%', '%accounting%'], 'ring' => ['%boxing%', '%heavyweight%', '%judo%', '%fencing%'],
    'quiet' => ['%overlooked%', '%quillon%'], 'letters' => ['%shorthand%', '%typing%'], 'politics' => ['%politics%', '%statecraft%'], 'wind' => ['%lifting%', '%altitude%', '%ballroom%'],
];
$out = [];
foreach ($like as $what => $words) {
    $out[] = "INSERT IGNORE INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) SELECT DISTINCT `d`.`userid`, 'know:{$what}', '1', UNIX_TIMESTAMP() FROM `coursesdone` AS `d` INNER JOIN `courses` AS `c` ON `c`.`crID` = `d`.`courseid` WHERE "
        . implode(' OR ', array_map(fn (string $w): string => "`c`.`crNAME` LIKE '{$w}'", $words));
}
return $out;
