<?php
// What the store sells on the first day, and its settings. The owner changes all of it on staff_store.php.
$goods = [
    // id, kind, name, words, contents, limit, sort, [gbp, usd, eur]
    [1, 'crystals', 'A twist of paper', 'Enough to try the place.', ['crystals' => 50], 0, 10, [199, 249, 249]],
    [2, 'crystals', 'A matchbox', 'It rattles.', ['crystals' => 135], 0, 11, [499, 649, 599]],
    [3, 'crystals', 'A cigar tin', 'Nobody asks what is in a cigar tin.', ['crystals' => 290], 0, 12, [999, 1299, 1199]],
    [4, 'crystals', 'A hat box', 'Carry it by the ribbon and look bored.', ['crystals' => 620], 0, 13, [1999, 2599, 2399]],
    [5, 'crystals', 'A strongbox', 'Two hands. Bend your knees.', ['crystals' => 1700], 0, 14, [4999, 6499, 5999]],
    [10, 'member', 'Regular', 'They know your face at the door.', ['tier' => 1, 'days' => 30], 0, 20, [299, 399, 349]],
    [11, 'member', 'Insider', 'They know your drink.', ['tier' => 2, 'days' => 30, 'crystals' => 50], 0, 21, [599, 799, 699]],
    [12, 'member', 'High Table', 'They clear the table when you walk in.', ['tier' => 3, 'days' => 30, 'crystals' => 150, 'hours' => 10], 0, 22, [1199, 1599, 1399]],
    [20, 'pass', 'Membership pass', 'Thirty days as a Regular, on a card with no name on it. Use it, or sell it to another player for game money.', ['pass' => 1], 0, 30, [349, 449, 399]],
    [30, 'kit', 'New in town', 'For the first week, when everything takes too long.', ['crystals' => 100, 'tier' => 1, 'days' => 14, 'refills' => 5], 1, 40, [499, 649, 599]],
    [31, 'kit', 'Back on your feet', 'For the morning after. Fill the bars, clear the clock.', ['crystals' => 40, 'refills' => 14, 'hours' => 12], 0, 41, [499, 649, 599]],
    [32, 'kit', 'The mover', 'For a house that is starting to look like one.', ['crystals' => 100, 'tier' => 1, 'days' => 14, 'hours' => 24, 'up' => ['safe']], 1, 42, [799, 999, 899]],
    [33, 'kit', 'The mechanic', 'One more bay, and nobody asking where it came from.', ['crystals' => 60, 'refills' => 6, 'hours' => 30, 'up' => ['bay']], 1, 43, [799, 999, 899]],
    [34, 'kit', 'Dressed for the part', 'Your name in colour, and four pins to wear beside it.', ['colour' => 1, 'pins' => ['highroller', 'shark', 'ghost', 'kingpin']], 1, 44, [999, 1299, 1199]],
    [35, 'kit', 'The boss', 'One more on the payroll, a bigger storeroom, and somebody to fetch the takings.', ['tier' => 2, 'days' => 30, 'up' => ['place', 'till', 'collect']], 1, 45, [1699, 2199, 1999]],
    [36, 'kit', 'The works', 'Every lasting upgrade there is, and something to spend.', ['crystals' => 200, 'up' => ['stall', 'swap', 'safe', 'bay', 'till', 'collect', 'place']], 1, 46, [2499, 3199, 2999]],
];
$out = [];
foreach ($goods as [$id, $kind, $name, $words, $contents, $limit, $sort, $prices]) {
    $out[] = "INSERT IGNORE INTO `v4_goods` (`id`, `kind`, `name`, `words`, `contents`, `per_player`, `sort`) VALUES ({$id}, '{$kind}', '{$name}', '{$words}', '" . json_encode($contents) . "', {$limit}, {$sort})";
    foreach (['gbp', 'usd', 'eur'] as $i => $c) {
        $out[] = "INSERT IGNORE INTO `v4_goods_prices` (`good`, `currency`, `pence`) VALUES ({$id}, '{$c}', {$prices[$i]})";
    }
}
foreach (['store_currencies' => 'gbp', 'store_paypal' => '0', 'store_ceiling' => '10000', 'store_first_bonus' => '30', 'store_terms' => '', 'store_pass_item' => '0',
    'store_a_day_brave' => '2', 'store_a_day_energy' => '2', 'store_a_day_will' => '2', 'store_a_day_hp' => '3', 'store_a_day_hours' => '12', 'store_a_day_temple' => '25',
    'store_goal' => '0', 'store_goal_kind' => 'crime_pay', 'store_goal_percent' => '10', 'store_goal_hours' => '72', 'store_goal_met' => '', 'store_goal_until' => '0', 'store_goal_now' => ''] as $name => $value) {
    $out[] = "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
}
// Crystals can be bought with money, and stats are not for sale: the temple stops trading crystals for IQ.
$out[] = "UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'ct_iqpercrys'";
return $out;
