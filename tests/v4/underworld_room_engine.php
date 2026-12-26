<?php
/**
 * LMCodes: a hand in the underworld: every act from the wiretap, every no, what each of them costs whom, and that no player is touched and nobody is told whose hand it was.
 * tests/v4/underworld_room.py runs this against a fresh game:  php tests/v4/underworld_room_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
[$a, $b, $c, $d, $e] = uw_test_city([[1, 16, 900000], [1, 14, 900000], [2, 12, 900000], [3, 11, 900000], [4, 10, 900000]]);
$GLOBALS['mcc_uw_think'] = [];
$now = time();
$value = fn (string $sql, array $with = []): int => (int)$db->value($sql, $with, 0);
$kitty = fn (int $g): int => $value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$g]);
$in = fn (int $g): int => $value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$g]);
$people = fn (int $g): array => array_keys(uw_house_people(uw_gang($g)));
$fines = fn (): int => $value("SELECT COALESCE(SUM(`money`), 0) FROM `v4_resident_book` WHERE `kind` = 'fines'");
$logged = fn (): int => $value("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'The underworld: %'");
$hand = fn (): array => $db->row("SELECT * FROM `v4_uw_log` WHERE `kind` = 'hand' ORDER BY `id` DESC LIMIT 1") ?? ['line' => '', 'gang' => 0, 'other' => 0, 'staff' => 0, 'open' => 0];
$told = fn (): int => $value("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'under'");
$players = function () use ($db): string {
    $all = [];
    foreach (['users' => 'userid', 'userstats' => 'userid', 'inventory' => 'inv_userid', 'events' => 'evUSER'] as $t => $k) {
        $all[] = $db->all("SELECT `t`.* FROM `{$t}` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`{$k}` WHERE `u`.`user_level` <> 0 ORDER BY 1");
    }
    return md5((string)json_encode($all, JSON_PARTIAL_OUTPUT_ON_ERROR));
};
$first = $players();

/** Do it as if nobody had for a while. Whether it was done, was written down once for the staff and once in the book, with whose hand it was, and what the book says. */
$does = function (callable $act, string $what, int $public) use ($db, $logged, $hand, $told): void {
    $db->exec('DELETE FROM `v4_staff_once`');
    [$n, $t, $book] = [$logged(), $told(), (int)$db->value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'hand'")];
    $why = $act();
    $h = $hand();
    check($why === null && $logged() === $n + 1 && (int)$db->value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'hand'") === $book + 1 && (int)$h['staff'] === 1 && (int)$h['open'] === 0 && $told() === $t + $public && str_ends_with((string)$h['line'], '.')
        && html_entity_decode((string)$db->value('SELECT `action` FROM `stafflog` ORDER BY `id` DESC LIMIT 1'), ENT_QUOTES) === substr('The underworld: ' . $h['line'], 0, 250), $what, [$why, $logged() - $n, $h, $told() - $t]);
};
/** And that it is not done, says why, and writes nothing down. $like: what the sentence has in it. */
$not = function (callable $act, string $what, string $like) use ($db, $logged): void {
    $db->exec('DELETE FROM `v4_staff_once`');
    [$n, $book] = [$logged(), (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_uw_log`')];
    $why = $act();
    check(is_string($why) && str_contains($why, $like) && str_ends_with($why, '.') && $logged() === $n && (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_uw_log`') === $book, $what, $why);
};
$clean = function () use ($db): void {
    foreach (['v4_uw_plans', 'v4_uw_ties', 'v4_uw_tables', 'v4_uw_ears', 'v4_uw_cases', 'v4_pacts', 'gangwars', 'v4_wars', 'applications', 'v4_king_patrons'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '', `feud` = 0, `kitty` = 900000, `broke` = 0");
    $db->exec("UPDATE `v4_uw_gangs` SET `arms` = 0, `arms_until` = 0, `grip` = 60, `heir` = 0, `st` = '{}'");
    $db->exec("UPDATE `users` SET `gang` = 0 WHERE `userid` = 3");
    $db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0, `money` = 50000 WHERE `user_level` = 0');
    uw_gangs(true);
};
uw_bureau_found($now);
$clean();

echo "# the law\n";
$not(fn () => uw_hand_warn($a, 1), 'nobody can be warned of a file there is not', 'no file');
$not(fn () => uw_hand_raid($a, 1), 'no judge signs for a raid without a file', 'no file');
$not(fn () => uw_hand_drop($a, 1), 'and nothing can be dropped', 'no file');
$does(fn () => uw_hand_tip($a, 1), 'somebody rings about a gang: there is a file, and the city reads that there is', 1);
$file = uw_case($a);
check($file !== null && count($file['st']['pieces']) === 1 && $file['st']['pieces'][0]['kind'] === 'tip' && $file['evidence'] > 0, 'with what was said on the telephone in it', $file);
check(!preg_match('/call box|no name/', json_encode(uw_case_shown($file, false))), 'which is not for the city to know');
$not(fn () => uw_hand_tip($a, 1), 'two calls in a day are one too many', 'today');
uw_bureau_with($file['id'], time(), function (array &$c): void {
    $c['st']['pieces'][0]['at'] -= 2 * 86400;
});
$does(fn () => uw_hand_tip($a, 1), 'two days after it they answer again', 0);
check(array_column(uw_case($a)['st']['pieces'], 'kind') === ['tip', 'tip'], 'and there are two calls in the file', uw_case($a)['st']['pieces']);
uw_bureau_with($file['id'], time(), function (array &$c): void {
    array_pop($c['st']['pieces']);                      // as it was, for what comes after
});
$db->exec("UPDATE `v4_uw_cases` SET `st` = REPLACE(`st`, '\"tip\"', '\"job\"') WHERE `slot` = ?", [$a]);
$does(fn () => uw_hand_tip($a, 1), 'with a file open it goes in the file, and nobody hears of it', 0);
check(count(uw_case($a)['st']['pieces']) === 2, 'where there are two things now');
$does(fn () => uw_hand_warn($a, 1), 'they are told who is coming, and the best of it is gone', 0);
check(count(array_filter(uw_case($a)['st']['pieces'], fn (array $p): bool => !empty($p['gone']))) === 1 && uw_case($a)['evidence'] < $file['evidence'] + 12, 'one of the two');
uw_case_add($a, 'war', 9, 'Something');
uw_case_add($a, 'cover', 8, 'Something else');
$db->exec("UPDATE `v4_uw_cases` SET `stage` = 'warrant' WHERE `slot` = ?", [$a]);
$does(fn () => uw_hand_warn($a, 1), 'a warrant that was signed is for nothing', 0);
check(uw_case($a)['stage'] === 'build' && count(array_filter(uw_case($a)['st']['pieces'], fn (array $p): bool => empty($p['gone']))) === 1, 'and two more things are gone', uw_case($a));
$db->exec('DELETE FROM `v4_staff_once`');
uw_hand_warn($a, 1);
$not(fn () => uw_hand_warn($a, 1), 'an empty file has nothing to lose', 'nothing in the file');
uw_case_add($a, 'caught', 13, 'Something heavy');
$had = $kitty($a);
$out = $fines();
$does(fn () => uw_hand_raid($a, 1), 'the police go through the door, and the city reads that', 1);
$jail = $value('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `jail` > 0', [$a]);
check($jail >= 2 && $jail <= 4 && $had - $kitty($a) > 0 && $fines() - $out === -($had - $kitty($a)) && uw_case($a)['stage'] === 'raid', 'people in cells, and what came out of the kitty is a fine', [$jail, $had - $kitty($a), $fines() - $out]);
$not(fn () => uw_hand_raid($a, 1), 'not twice', 'only just');
$db->exec("UPDATE `v4_uw_cases` SET `stage` = 'trial' WHERE `slot` = ?", [$a]);
$not(fn () => uw_hand_tip($a, 1), 'a jury does not answer the telephone', 'jury');
$not(fn () => uw_hand_warn($a, 1), 'and it is too late to warn anybody', 'jury');
$not(fn () => uw_hand_raid($a, 1), 'or to raid them', 'judge');
$name = uw_case($a)['name'];
$does(fn () => uw_hand_drop($a, 1), 'but it can always be put away, and the city reads that it came to nothing', 1);
check(uw_case($a) === null && str_contains($hand()['line'], $name), 'by name');

echo "# the bureau\n";
$cops = array_values(uw_cops());
[$chief, $low] = [$cops[0], end($cops)];
$not(fn () => uw_hand_cop($chief['id'], 'up', 0, 1), 'there is nothing above the chief', 'chief');
$not(fn () => uw_hand_cop($low['id'], 'down', 0, 1), 'or under a constable', 'bottom');
$not(fn () => uw_hand_cop(999999, 'up', 0, 1), 'nobody is promoted who is not there', 'nobody of that name');
$not(fn () => uw_hand_cop($low['id'], 'dance', 0, 1), 'and not everything can be done to a detective', 'no such thing');
$does(fn () => uw_hand_cop($low['id'], 'up', 0, 1), 'a constable goes up, and it is news', 1);
check(uw_cop($low['id'])['rank'] === $low['rank'] + 1, 'by one');
$does(fn () => uw_hand_cop($low['id'], 'down', 0, 1), 'and down again, which is not', 0);
$not(fn () => uw_hand_cop($low['id'], 'straight', 0, 1), 'an honest one cannot be made honest', 'honest');
$had = $kitty($b);
$does(fn () => uw_hand_cop($low['id'], 'bend', $b, 1), 'an envelope, and nobody hears of it', 0);
$is = uw_cop($low['id']);
check($is['bent'] === $b && $is['purse'] > 0 && $had - $kitty($b) === $is['purse'] && (int)$hand()['money'] === $is['purse'], 'out of the kitty of whoever they work for now', [$is['purse'], $had - $kitty($b)]);
$not(fn () => uw_hand_cop($low['id'], 'bend', $b, 1), 'not twice', 'already');
$not(fn () => uw_hand_cop($low['id'], 'bend', $c, 1), 'or by two', 'somebody else');
uw_case_open($b, $now, 'A test');
uw_case_add($b, 'job', 12, 'Something');
$db->exec('UPDATE `v4_uw_cases` SET `cop` = ? WHERE `slot` = ?', [$low['id'], $b]);
$had = $kitty($b);
$does(fn () => uw_hand_raid($b, 1), 'a raid led by one of theirs finds a clean floor', 1);
check($kitty($b) === $had && $value('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `jail` > 0', [$b]) === 0, 'and takes nobody and nothing');
$out = $fines();
$does(fn () => uw_hand_cop($low['id'], 'straight', 0, 1), 'they can go straight', 0);
check(uw_cop($low['id'])['bent'] === 0 && uw_cop($low['id'])['purse'] === 0 && $fines() === $out - $is['purse'] && (int)$hand()['gang'] === $b, 'and hand it in');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 1000 WHERE `gang` = ?', [$c]);
$not(fn () => uw_hand_cop($low['id'], 'bend', $c, 1), 'a gang with nothing pays nobody', 'kitty');
$does(fn () => uw_hand_cop($chief['id'], 'out', 0, 1), 'a chief gets a clock, and it is news', 1);
check(uw_cop($chief['id'])['state'] === 'retired', 'and goes home');

echo "# what they want\n";
$clean();
$not(fn () => uw_hand_push($a, true, 1), 'nothing cannot be helped', 'nothing');
$not(fn () => uw_hand_aim($a, 'none', [], 1), 'or let go of', 'nothing');
$not(fn () => uw_hand_aim($a, 'money', [], 1), 'nobody wants what is not a thing to want', 'Nobody wants');
$not(fn () => uw_hand_aim($a, 'revenge', ['target' => $a], 1), 'and not to be even with themselves', 'themselves');
$not(fn () => uw_hand_aim($a, 'city', ['city' => 999], 1), 'or a city there is not', 'no such city');
$does(fn () => uw_hand_aim($a, 'revenge', ['target' => $b], 1), 'they want to be even with somebody, and only you know', 0);
$p = uw_plan($a);
check($p !== null && $p['aim'] === 'revenge' && $p['target'] === $b && $p['stage'] === 0, 'with whom, and from the beginning', $p);
$not(fn () => uw_hand_aim($a, 'revenge', ['target' => $b], 1), 'they cannot be made to want what they want', 'as it is');
$not(fn () => uw_hand_aim($a, 'city', ['city' => 999], 1), 'a city there is not', 'no such city');
check(uw_plan($a)['id'] === $p['id'], 'does not cost them what they had');
$score = uw_plan($a)['score'];
$does(fn () => uw_hand_push($a, true, 1), 'some luck', 0);
check(uw_plan($a)['score'] === $score + MCC_UW_HAND_PUSH, 'is so many points');
$does(fn () => uw_hand_push($a, false, 1), 'and a spoke in it', 0);
check(uw_plan($a)['score'] === $score && !preg_match('/\bstaff\b|admin/i', json_encode(uw_plan($a)['st'])), 'takes them back, and their own story has nobody\'s hand in it');
$db->exec('UPDATE `v4_uw_plans` SET `score` = 100 WHERE `slot` = ?', [$a]);
$not(fn () => uw_hand_push($a, true, 1), 'what goes perfectly cannot be helped', 'better');
$db->exec('UPDATE `v4_uw_plans` SET `score` = 0 WHERE `slot` = ?', [$a]);
$not(fn () => uw_hand_push($a, false, 1), 'nor made worse when it could not be', 'worse');
$does(fn () => uw_hand_aim($a, 'chair', [], 1), 'something else instead', 0);
check(uw_plan($a)['aim'] === 'chair' && $value("SELECT COUNT(*) FROM `v4_uw_plans` WHERE `gang` = ? AND `how` = 'left'", [$a]) === 1, 'and the old one is let go of');
$does(fn () => uw_hand_aim($a, 'none', [], 1), 'or nothing at all', 0);
check(uw_plan($a) === null, 'for a while');

echo "# what with\n";
$owner = $value('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 ORDER BY `r`.`userid` LIMIT 1');
$db->exec('DELETE FROM `v4_firms`');
$not(fn () => uw_hand_arm($a, 'nobody', 1), 'somebody has to pay', 'who is to pay');
$not(fn () => uw_hand_arm($a, (string)$b, 1), 'and somebody has to sell', 'back gate');
$had = $kitty($a);
$does(fn () => uw_hand_arm($a, 'lent', 1), 'what is lent needs neither', 0);
$g = uw_gang($a);
check($g['arms'] === MCC_UW_HAND_ARMS && $kitty($a) === $had && $g['arms_until'] <= time() + MCC_UW_HAND_LENT * 86400 && uw_hand_lent($g) && str_contains($hand()['line'], 'lent') && str_contains($hand()['line'], 'nobody has paid'), 'and says so', [$g['arms'], $hand()['line']]);
$not(fn () => uw_hand_arm($a, 'lent', 1), 'and is not lent twice', 'already');
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1 WHERE `userid` = ?', [$owner]);
firm_world();
$f = firm_open($owner, 'garage', 'The Long Garage');
$db->exec('UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 100000, `opened` = ? WHERE `id` = ?', [$now - 20 * 86400, $f['id']]);
$till = fn (): int => $value('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$f['id']]);
[$ka, $kb] = [$kitty($a), $kitty($b)];
$does(fn () => uw_hand_arm($a, (string)$b, 1), 'another gang pays', 0);
$sum = (int)$hand()['money'];
check($sum > 0 && $kitty($b) === $kb - $sum && $kitty($a) === $ka && $till() === 100000 + $sum && uw_gang($a)['arms'] >= MCC_UW_HAND_ARMS && !uw_hand_lent(uw_gang($a)), 'out of its kitty and into a till, and it is theirs to keep', [$sum, $kb - $kitty($b), $kitty($a) - $ka, $till(), uw_gang($a)['arms']]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ? WHERE `gang` = ?', [$sum, $b]);
$not(fn () => uw_hand_arm($c, (string)$b, 1), 'not with the rent', 'rent');
check($kitty($b) === $sum && uw_gang($c)['arms'] === 0, 'and then nothing has moved');
$not(fn () => uw_hand_arm($a, (string)$a, 1), 'nobody pays for themselves this way', 'different');
harrow();
$db->exec('UPDATE `v4_harrow` SET `vault` = 0');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000 WHERE `gang` = ?', [$e]);
harrow(true);
$not(fn () => uw_hand_arm($e, 'harrow', 1), 'an empty vault pays for nothing', 'vault');
$db->exec('UPDATE `v4_harrow` SET `vault` = 90000000, `taken` = `taken` + 90000000');
harrow(true);
$not(fn () => uw_hand_arm($d, 'harrow', 1), 'nor for a gang that can pay for itself', 'month of rent');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000 WHERE `gang` = ?', [$d]);
[$kd, $t] = [$kitty($d), $till()];
$does(fn () => uw_hand_arm($d, 'harrow', 1), 'a full one does', 0);
$sum = (int)$hand()['money'];
check($sum > 0 && 90000000 - $value('SELECT `vault` FROM `v4_harrow`') === $sum && $kitty($d) === $kd && $till() === $t + $sum && uw_gang($d)['arms'] >= MCC_UW_HAND_ARMS - 1, 'to the dollar', [$sum, $value('SELECT `vault` FROM `v4_harrow`'), $kitty($d) - $kd, $till() - $t]);
$db->exec('UPDATE `v4_uw_gangs` SET `arms` = 98 WHERE `gang` = ?', [$d]);
$not(fn () => uw_hand_arm($d, 'harrow', 1), 'nobody can carry more than all of it', 'carry');

echo "# at home\n";
$clean();
$does(fn () => uw_hand_grip($a, true, 1), 'a good word', 0);
check(uw_gang($a)['grip'] === 60 + MCC_UW_HAND_GRIP, 'is worth so much');
$does(fn () => uw_hand_grip($a, false, 1), 'and the other sort of word', 0);
check(uw_gang($a)['grip'] === 60, 'as much the other way');
$db->exec('UPDATE `v4_uw_gangs` SET `grip` = 100 WHERE `gang` = ?', [$a]);
$not(fn () => uw_hand_grip($a, true, 1), 'nobody sits more firmly than that', 'firmly');
$db->exec('UPDATE `v4_uw_gangs` SET `grip` = 0 WHERE `gang` = ?', [$a]);
$not(fn () => uw_hand_grip($a, false, 1), 'nor less than not at all', 'nothing left');
$db->exec('UPDATE `v4_uw_gangs` SET `grip` = 60 WHERE `gang` = ?', [$a]);
$all = $people($a);
$not(fn () => uw_hand_heir($a, uw_gang($a)['boss'], 1), 'a boss does not come after themselves', 'themselves');
$not(fn () => uw_hand_heir($a, $people($b)[0], 1), 'nor does somebody from next door', 'not one of that gang');
$not(fn () => uw_hand_heir($a, 2, 1), 'or a player', 'not one of that gang');
$does(fn () => uw_hand_heir($a, $all[3], 1), 'somebody is named, and the city reads it', 1);
check(uw_gang($a)['heir'] === $all[3] && $value('SELECT `gangVICEPRES` FROM `gangs` WHERE `gangID` = ?', [$a]) === $all[3] && isset(uw_gang($a)['st']['house']['sore'][$all[0]]), 'with the second chair, and whoever should have been does not forget it', uw_gang($a)['st']);
$not(fn () => uw_hand_heir($a, $all[3], 1), 'not twice', 'as it is');
$old = uw_gang($a)['boss'];
$not(fn () => uw_hand_blow($a, 'coup', $old, 1), 'who has the chair cannot take it', 'already');
$not(fn () => uw_hand_blow($a, 'coup', 2, 1), 'nor can a player', 'not one of that gang');
$not(fn () => uw_hand_blow($a, 'dance', $all[1], 1), 'and there are two ways for it to end', 'not a way');
$does(fn () => uw_hand_blow($a, 'coup', $all[1], 1), 'the chair changes hands, and the city reads it', 1);
check(uw_gang($a)['boss'] === $all[1] && $value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$a]) === $all[1], 'to whom it was meant to');
$n = $in($a);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 6000000 WHERE `gang` = ?', [$a]);
$out = $people($a)[2];
$db->exec('DELETE FROM `v4_staff_once`');
$l = $logged();
$why = uw_hand_blow($a, 'split', $out, 1);
$new = $value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$out]);
check($why === null && $new !== $a && $new > 0 && $in($a) + $in($new) === $n && $in($new) > 1 && $logged() === $l + 1, 'and somebody walks out with whoever would come', [$why, $new, $in($a), $in($new), $n]);
$db->exec('UPDATE `v4_uw_gangs` SET `grip` = 60');
$does(fn () => uw_hand_ear($b, 'law', 1), 'somebody begins to talk to the bureau', 0);
$had = $kitty($c);
$does(fn () => uw_hand_ear($b, (string)$c, 1), 'and somebody to another gang', 0);
$ears = uw_ears($b);
check(count($ears) === 2 && $kitty($c) < $had && $ears[0]['for_name'] !== '' && in_array($c, array_column($ears, 'for'), true), 'which pays for it', [$ears, $had - $kitty($c)]);
$not(fn () => uw_hand_ear($b, 'law', 1), 'two are enough', 'enough talking');
$not(fn () => uw_hand_ear($b, 'wire', 1), 'and they talk to somebody or not at all', 'who is to hear');
$not(fn () => uw_hand_ear($b, (string)$b, 1), 'not to themselves', 'different');

echo "# between them\n";
$clean();
$does(fn () => uw_hand_apart($c, $b, 1), 'two who were nothing to each other do not speak any more, and the city reads that', 1);
check(uw_tie($b, $c)['kind'] === 'foe' && uw_tie($b, $c)['trust'] === MCC_UW_HAND_APART && $value('SELECT COUNT(*) FROM `gangwars`') === 0, 'and nobody is at war', uw_tie($b, $c));
$db->exec('UPDATE `v4_uw_ties` SET `trust` = -95');
$not(fn () => uw_hand_apart($b, $c, 1), 'it cannot be worse than that', 'think less');
$not(fn () => uw_hand_peace($b, $c, 8, 1), 'a peace is for so many days', 'how long');
check(uw_war($b, $c, 'for a test') === null && gang_war_between($b, $c), '(they go to war)');
$does(fn () => uw_hand_peace($c, $b, 14, 1), 'peace, and the city reads that', 1);
check(!gang_war_between($b, $c) && uw_tie($b, $c)['kind'] === 'truce' && abs(uw_tie($b, $c)['until'] - time() - 14 * 86400) < 100, 'the war is over, and they have a paper', uw_tie($b, $c));
$not(fn () => uw_hand_peace($b, $c, 7, 1), 'a shorter one is no use to them', 'longer');
$not(fn () => uw_hand_betray($a, $d, 1), 'only a friend can be betrayed', 'not friends');
$db->exec("INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`) VALUES (?, ?, 'friend', 60, ?)", [min($a, $d), max($a, $d), $now]);
$not(fn () => uw_hand_peace($a, $d, 7, 1), 'and friends need no peace', 'friends');
$does(fn () => uw_hand_betray($d, $a, 1), 'one of two friends means to go back on it, and only you know', 0);
$t = uw_tie($a, $d);
check($t['turn'] === $d && $t['turn_at'] >= time() + 86400 - 5 && $t['turn_at'] <= time() + 2 * 86400, 'in a day or two', $t);
$not(fn () => uw_hand_betray($a, $d, 1), 'one traitor is enough', 'already');
$shown = json_encode(uw_ties_shown(false));
check(!str_contains($shown, 'turn'), 'and nobody else is shown it');
$db->exec('DELETE FROM `v4_uw_ties`');
uw_gangs(true);
$not(fn () => uw_hand_table(0, 1), 'nobody sends for people who have no quarrel', 'quarrel');
$not(fn () => uw_hand_table(999, 1), 'or to a city there is not', 'no such city');
$not(fn () => uw_hand_table_off(1), 'and a table that is not laid is not cleared', 'no table');
$db->exec("INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`) VALUES (?, ?, 'foe', -80, ?)", [$b, $c, $now]);
$does(fn () => uw_hand_table(2, 1), 'somebody old asks them to sit down, and the city reads that', 1);
check(uw_table()['city'] === 2 && count(uw_table()['st']['in']) >= 2, 'where they were told to');
$not(fn () => uw_hand_table(2, 1), 'one table at a time', 'as it is');
$does(fn () => uw_hand_table_off(1), 'and the chairs are put back', 1);
check(uw_table() === null, 'with nobody in them');

echo "# a finger that slips\n";
$db->exec('DELETE FROM `v4_staff_once`');
$l = $logged();
$one = [uw_hand_grip($c, true, 1), uw_hand_grip($c, true, 1), uw_hand_grip($c, false, 1)];
check($one[0] === null && str_contains((string)$one[1], 'a moment ago') && $one[2] === null && $logged() === $l + 2, 'the same thing twice in a moment is done once, and something else is something else', $one);
$db->exec('UPDATE `v4_staff_once` SET `at` = `at` - ?', [MCC_UW_HAND_AGAIN + 1]);
check(uw_hand_grip($c, true, 1) === null, 'and after a moment it can be done again');

echo "# where a player is\n";
$clean();
$db->exec("INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`) VALUES (?, ?, 'friend', 60, ?)", [min($d, $e), max($d, $e), $now]);
uw_plan_start($d, 'chair', [], $now);
uw_case_open($d, $now, 'A test');
uw_case_add($d, 'job', 12, 'Something');
$who = $people($d);
$bent = array_values(uw_cops())[2]['id'];
$same = fn (array $x, array $y): bool => !array_diff($x, $y) && !array_diff($y, $x);
$ways = ['has joined' => ['UPDATE `users` SET `gang` = ? WHERE `userid` = 3', 'UPDATE `users` SET `gang` = 0 WHERE `userid` = 3', [$d]], 'has asked to join' => ["INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (3, ?, 'x')", 'DELETE FROM `applications`', [$d]]];
$snap = fn (): string => md5(json_encode([$db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$d]), $db->row('SELECT * FROM `v4_resident_gangs` WHERE `gang` = ?', [$d]), $db->row('SELECT * FROM `v4_uw_gangs` WHERE `gang` = ?', [$d]), $db->all('SELECT * FROM `v4_uw_ties`'), $db->all('SELECT * FROM `v4_uw_plans`'),
    $db->all('SELECT * FROM `v4_uw_cases`'), $db->all('SELECT * FROM `v4_uw_cops`'), $db->all('SELECT * FROM `v4_uw_ears`'), $db->all('SELECT `userid`, `gang`, `jail`, `money` FROM `users` ORDER BY `userid`')], JSON_PARTIAL_OUTPUT_ON_ERROR));
foreach ($ways as $way => [$do, $undo, $with]) {
    $db->exec($do, $with);
    [$was, $l] = [$snap(), $logged()];
    $bad = [];
    foreach (['tip' => fn () => uw_hand_tip($d, 1), 'warn' => fn () => uw_hand_warn($d, 1), 'raid' => fn () => uw_hand_raid($d, 1), 'arm' => fn () => uw_hand_arm($d, 'lent', 1), 'harrow' => fn () => uw_hand_arm($d, 'harrow', 1), 'pay' => fn () => uw_hand_arm($a, (string)$d, 1), 'aim' => fn () => uw_hand_aim($d, 'name', [], 1),
        'target' => fn () => uw_hand_aim($a, 'revenge', ['target' => $d], 1), 'help' => fn () => uw_hand_push($d, true, 1), 'spoil' => fn () => uw_hand_push($d, false, 1), 'firm' => fn () => uw_hand_grip($d, true, 1), 'loose' => fn () => uw_hand_grip($d, false, 1), 'heir' => fn () => uw_hand_heir($d, $who[1], 1),
        'coup' => fn () => uw_hand_blow($d, 'coup', $who[1], 1), 'split' => fn () => uw_hand_blow($d, 'split', $who[1], 1), 'ear' => fn () => uw_hand_ear($d, 'law', 1), 'hears' => fn () => uw_hand_ear($a, (string)$d, 1), 'peace' => fn () => uw_hand_peace($a, $d, 7, 1), 'apart' => fn () => uw_hand_apart($a, $d, 1),
        'betray' => fn () => uw_hand_betray($d, $e, 1), 'betrayed' => fn () => uw_hand_betray($e, $d, 1), 'bend' => fn () => uw_hand_cop($bent, 'bend', $d, 1)] as $k => $act) {
        $db->exec('DELETE FROM `v4_staff_once`');
        $why = $act();
        if (!is_string($why) || !str_contains(strtolower($why), 'player')) {
            $bad[$k] = $why;
        }
    }
    check(!$bad && $snap() === $was && $logged() === $l, "a player {$way}: every act says no and says why, and nothing has moved", $bad);
    $db->exec('DELETE FROM `v4_staff_once`');
    check($way !== 'has joined' || (uw_hand_drop($d, 1) === null && uw_case($d) === null), 'a file on them may be dropped all the same: nobody loses by that');
    $free = uw_free_of(array_keys(uw_gangs()));
    check($same(array_diff(array_keys(uw_gangs()), array_keys(uw_room_near())), $free) && !in_array($d, $free, true), 'and the board marks whom it is no use asking', [array_keys(uw_room_near()), $free]);
    $db->exec($undo);
}
check(str_contains((string)uw_hand_grip(987654, true, 1), 'not one of the big gangs'), 'a gang there is not is not touched either');
check(uw_room_near() === [], 'nobody is marked when no player is near');
$theirs = $db->insert('gangs', ['gangNAME' => 'Players', 'gangDESC' => '', 'gangPREF' => '', 'gangSUFF' => '', 'gangPRESIDENT' => 3, 'gangVICEPRES' => 0, 'gangCAPACITY' => 5, 'gangCRIME' => 0, 'gangCHOURS' => 0, 'gangAMENT' => '']);
check(str_contains((string)uw_hand_grip($theirs, true, 1), 'not one of the big gangs') && is_string(uw_hand_apart($a, $theirs, 1)) && is_string(uw_hand_aim($a, 'revenge', ['target' => $theirs], 1)), 'and a gang of players is not one of them');

$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$theirs]);
foreach ([[$c, $theirs], [$b, $c]] as [$x, $y]) {
    $db->insert('v4_pacts', ['a' => min($x, $y), 'b' => max($x, $y), 'state' => 'on', 'offered' => $now, 'signed' => $now, 'ends' => $now + 86400 * 30]);
}
$free = uw_free_of(array_keys(uw_gangs()));
$not(fn () => uw_hand_grip($b, true, 1), 'whose friends have a treaty with players is left alone', 'player');
check($same(array_diff(array_keys(uw_gangs()), array_keys(uw_room_near())), $free) && !in_array($b, $free, true) && !in_array($c, $free, true) && in_array($a, $free, true), 'and marked', [$free, uw_room_near()]);
$n = $db->num_queries;
uw_room('board', '', 'x');
check($db->num_queries - $n <= 24, 'which costs the board no more questions however many there are', $db->num_queries - $n);
$db->exec('DELETE FROM `v4_pacts`');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');

echo "# standing still\n";
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
$not(fn () => uw_hand_grip($a, true, 1), 'with the residents paused nothing is done', 'standing still');
$not(fn () => uw_hand_table(0, 1), 'at all', 'standing still');
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");

echo "# who knows of it\n";
check($players() === $first, 'no player has gained or lost a thing by any of it, or had a letter about it');
$public = [...array_column($db->all('SELECT `line` FROM `v4_power_log`'), 'line'), ...array_column($db->all('SELECT `text` FROM `v4_wire`'), 'text'), ...array_column($db->all('SELECT `line` FROM `v4_uw_log` WHERE `open` > 0'), 'line'), ...array_column($db->all('SELECT `gevTEXT` FROM `gangevents`'), 'gevTEXT')];
$bad = preg_grep('/\b(staff|admin\w*|the owner|call box|wiretap|lent)\b|\{\w+\}/i', $public);
check(count($public) > 12 && !$bad, 'nothing the city can read says that anybody had a hand in it', array_values($bad));
check($value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'hand' AND (`open` <> 0 OR `staff` <> 1)") === 0, 'and in the book it is marked as what it is');
$words = json_encode(array_map(fn (array $g): array => [uw_house_shown($g)['history'], array_column(uw_plans(), 'st')], uw_gangs()));
check(!preg_match('/\bstaff|admin/i', $words), 'nor do they tell each other');
$src = file_get_contents('engine/mods/UnderworldHand.php') . file_get_contents('engine/mods/UnderworldRoom.php');
check(!preg_match('/[^\x00-\x7F]/', $src) && !str_contains($src, 'proc_open'), 'plain letters');
$most = [];
foreach ([['board', 0], ['board', $b], ['ties', 0], ['law', 0], ['book', $b]] as [$at, $g]) {
    $_GET = $g ? ['g' => (string)$g] : [];
    $n = $db->num_queries;
    uw_room($at, '', 'x');
    $most["{$at} {$g}"] = $db->num_queries - $n;
}
$_GET = [];
check(max($most) <= 24, 'no part of the room asks the database for more than two dozen things', $most);
$door = $GLOBALS['mcc_god_doors']['under'] ?? [];
$n = $db->num_queries;
$says = $door ? ($door['now'])() : '';
check(is_file($door['page'] ?? '-') && isset(MCC_ICONS[$door['icon'] ?? '']) && str_ends_with($says, '.') && strlen($says) < 140 && $db->num_queries - $n <= 2, 'the door says in one line how it is down there', [$says, $db->num_queries - $n]);

echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
