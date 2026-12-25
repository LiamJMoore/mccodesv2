<?php
// A pocket, a bank account and a heap of gold could hold 2,147,483,647 and no more, and what went over was lost without a word.
// So could a listing of gold, and the lines that write such sums down. They are BIGINT now, as the joint account, the vault and the ledger were already.
// While `users` is being rebuilt: the home each address stands for (accounts_home() in engine/mods/Accounts.php), so that who else is there can be looked up.
// Residents and anybody who has not been here since have ''. MCC_SCHEMA_THEN has the players' filled in
$sum = fn (string $column, int $default = 0): string => "MODIFY `{$column}` BIGINT NOT NULL DEFAULT {$default}";
return [
    'ALTER TABLE `users` ' . implode(', ', [$sum('money'), $sum('crystals'), $sum('bankmoney'), $sum('cybermoney', -1)])
        . ", ADD COLUMN `lasthome` VARCHAR(45) NOT NULL DEFAULT '', ADD COLUMN `lasthome_login` VARCHAR(45) NOT NULL DEFAULT '', ADD KEY `lasthome` (`lasthome`), ADD KEY `lasthome_login` (`lasthome_login`)",
    'ALTER TABLE `gangs` ' . $sum('gangCRYSTALS'),
    'ALTER TABLE `v4_gang_book` ' . $sum('crystals'),
    'ALTER TABLE `crystalmarket` ' . $sum('cmQTY'),
    'ALTER TABLE `cashxferlogs` ' . $sum('cxAMOUNT'),
    'ALTER TABLE `bankxferlogs` ' . $sum('cxAMOUNT'),
    'ALTER TABLE `crystalxferlogs` ' . $sum('cxAMOUNT'),
    'ALTER TABLE `itembuylogs` ' . $sum('ibTOTALPRICE'),
    'ALTER TABLE `itemselllogs` ' . $sum('isTOTALPRICE'),
    'ALTER TABLE `imbuylogs` ' . $sum('imbPRICE'),
    'ALTER TABLE `attacklogs` ' . $sum('stole'),
];
