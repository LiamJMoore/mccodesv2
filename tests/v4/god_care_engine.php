<?php
/**
 * LMCodes: what The Hand leaves alone (engine/mods/God*.php): the ways round by which something done to a resident could reach a player, without a browser. On a game of its own, from an empty one:
 *
 *   sh tests/setup_game.sh && php tests/v4/god_care_engine.php
 *
 * What matters: no war a player could be called to, by treaty or by somebody's family; no fight in one; no votes against a player; and a story ends with the one it is about, whoever is left to see it.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$start = time();
$db->exec('UPDATE `v4_residents` SET `rival` = 0, `temper` = ?, `due` = ?', ['cold', $start + 90 * 86400]);
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('DELETE FROM `v4_great_ties`');
$db->exec('UPDATE `v4_lives` SET `house` = 0');
$rival = fn (int $id): int => $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$id]);
$clout = fn (int $id): int => $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$id]);
$hates = fn (int $id, int $whom): int => $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$whom, $id]);
$beats = fn (int $act): array => array_column($db->all('SELECT `kind` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id`', [$act]), 'kind');
$pact = fn (int $a, int $b, string $state = 'on'): int => $db->insert('v4_pacts', ['a' => $a, 'b' => $b, 'a_name' => 'x', 'b_name' => 'y', 'by_a' => 1, 'by_b' => 1, 'state' => $state, 'terms' => '{"arms":1}', 'length' => 14, 'offered' => $start, 'signed' => $start, 'ends' => $start + 14 * 86400]);
$knock = fn (int $gang): int => $db->insert('applications', ['appUSER' => 2, 'appGANG' => $gang, 'appTEXT' => 'x']);
$poster = fn (int $id, string $week, int $settled = 0): mixed => $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`, `settled`) VALUES (?, ?, 1, 'xxxxx', 'blind', 25000, 1, ?)", [$week, $id, $settled]);
$price = fn (int $id): int => $db->insert('v3_bounties', ['target' => $id, 'placer' => 2, 'amount' => 50000, 'anonymous' => 0, 'placed' => $start, 'status' => 'open']);

echo "# somebody of the loser's gang\n";
/** Who of the Birch Boys takes up the quarrel of $ids[9] with $ids[3], when a player has something on with these. */
$mate = fn (array $kept): array => $undone(function () use ($db, $ids, $kept, $price, $beats, $rival, $start): array {
    [$a, $b] = [$ids[3], $ids[9]];
    $act = god_do('against', $a, 1, $b)['id'];
    array_map($price, $kept);
    $db->exec('UPDATE `v4_resident_ties` SET `won_a` = 2, `won_b` = 0, `run` = 2 WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]);
    $x = god_get($act);
    $x['st']['kin'] = 1;
    $x['st']['s'] = [0, 0];
    god_foes_look($x, god_pair_two($a, $b, $start), $start);
    return [array_keys(array_filter(array_combine(range(8, 15), array_map($rival, array_slice($ids, 8, 8))), fn (int $n): bool => $n === $a)), in_array('mate', $beats($act), true)];
});
$got = [$mate([]), $mate([$ids[8]]), $mate([$ids[8], $ids[10]]), $mate(array_slice($ids, 10, 6)), $mate(array_slice($ids, 8, 8)), $mate([$ids[3]])];
check($got[0] === [[8, 9], true] && $got[1] === [[9, 10], true] && $got[2] === [[9, 11], true] && $got[3] === [[8, 9], true], 'the quarrel is taken up by one with whom no player has anything on', $got);
check($got[4] === [[9], false] && $got[5] === [[9], false], 'and by nobody when they all have, or whoever it would be with has', $got);
$led = $undone(function () use ($db, $ids, $A, $B, $ours, $pact, $mate): array {
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[3], $A]);
    $free = $mate([]);
    $pact($B, $ours);
    return [$free, $mate([])];
});
check($led[0] === [[8, 9], true] && $led[1] === [[9, 10], true], 'nor by a president, when the two gangs could come to a war with players in it', $led);

echo "\n# who would be called to a war\n";
$undone(function () use ($db, $ids, $A, $B, $C, $E, $ours, $pact, $knock): void {
    [$a, $b] = [$ids[0], $ids[8]];
    $risk = fn (): array => [god_war_risk($a, $b), god_war_risk($b, $a), god_war_risk($a, $b, true)];
    $none = [false, false, false];
    $all = [true, true, true];
    check($risk() === $none, 'two gangs of residents without friends may quarrel');
    $p = $pact($A, $ours, 'offered');
    check($risk() === $none, 'an offer is not a treaty');
    $db->exec("UPDATE `v4_pacts` SET `state` = 'on' WHERE `id` = ?", [$p]);
    check($risk() === $all && !god_may_quarrel($a, $b), 'a treaty with a gang of players is another thing', $risk());
    $no = god_do('against', $a, 1, $b);
    check(!$no['ok'] && str_contains($no['why'], 'come to a war'), 'and those two are not set against each other', $no);
    $db->exec('UPDATE `v4_pacts` SET `a` = ?, `b` = ? WHERE `id` = ?', [$C, $B, $p]);
    check($risk() === $none, 'one with residents alone does no harm');
    $q = $pact($E, $C);
    $k = $knock($E);
    check($risk() === $all, 'unless a player is at the door of a friend of a friend', $risk());
    $db->exec('DELETE FROM `applications` WHERE `appID` = ?', [$k]);
    $db->exec('UPDATE `v4_pacts` SET `a` = ? WHERE `id` = ?', [$ours, $q]);
    check($risk() === $all, 'or among the friends of one');
    $db->exec('DELETE FROM `v4_pacts` WHERE `id` = ?', [$q]);
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$b]);
    check($risk() === $all, 'or behind one of the presidents');
});

echo "\n# who is given a chair\n";
$id = $ids[11];                                                           // of the Birch Boys
$chair = fn (): array => array_map(fn (?string $why): bool => str_contains((string)$why, 'come to a war'), [god_bar('gang', god_args($id, 0, 'chair')), god_bar('gang', god_args($id, 0, 'new')), god_idea_risk(god_args($id, 0, 'chair'), false), god_idea_risk(god_args($id, 0, 'gang'), false)]);
$no = array_fill(0, 4, false);
$yes = array_fill(0, 4, true);
check($chair() === $no && god_bar('gang', god_args($id, 0, 'chair')) === null, 'somebody without an enemy may have one, or be told to want one', $chair());
$undone(function () use ($db, $ids, $id, $F, $E, $ours, $chair, $hates, $pact, $yes, $no): void {
    $hates($id, $ids[24]);
    check($chair() === $yes, 'not when they cannot stand a president with a player in the gang', $chair());
    $hates($id, 0);
    $hates($ids[24], $id);
    check($chair() === $yes, 'nor when that president cannot stand them', $chair());
    $hates($ids[24], 0);
    $hates($ids[25], $id);
    check($chair() === $no, 'what the rest of that gang think starts no war');
    $hates($ids[16], $id);
    check($chair() === $no, 'and an enemy who has only residents round them is fair enough');
    $pact($E, $ours);
    check($chair() === $yes, 'until those have a treaty with a gang of players', $chair());
});
$undone(function () use ($db, $ids, $id, $chair, $yes, $no): void {
    foreach ([[$id, 901], [$ids[24], 902]] as [$n, $h]) {
        life_of($n);
        $db->exec('UPDATE `v4_lives` SET `house` = ? WHERE `userid` = ?', [$h, $n]);
    }
    $db->insert('v4_great_ties', ['a' => 901, 'b' => 902, 'kind' => 'past']);
    check($db->value('SELECT COUNT(*) FROM `v4_lives` WHERE `house` > 900') == 2 && $chair() === $no, 'two families that have made it up');
    $db->exec("UPDATE `v4_great_ties` SET `kind` = 'feud'");
    check($chair() === $yes, 'and two that have not: their gangs would', $chair());
});
$undone(function () use ($db, $id, $B, $C, $ours, $knock, $pact, $chair): void {
    $did = god_do('gang', $id, 1, 0, 'chair');
    $db->exec('UPDATE `users` SET `level` = IF(`userid` = ?, 5, 60) WHERE `gang` = ?', [$id, $B]);
    $a = god_get($did['id']);
    $peace = fn (): int => (int)$db->value('SELECT `chair_at` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]);
    $at = $peace();
    $p = $pact($B, $ours);
    raise_gang_room($a, 'x', time());
    $kept = $peace() === $at;
    $db->exec('DELETE FROM `v4_pacts` WHERE `id` = ?', [$p]);
    raise_gang_room($a, 'x', time());
    check($did['ok'] && $kept && $peace() < $at, 'a new president keeps the peace of the first weeks when a split would reach a player, and loses it otherwise', [$did, $kept]);
});
$undone(function () use ($B, $ours, $pact, $chair): void {
    $pact($B, $ours);
    check($chair() === [true, false, true, false], 'nobody is given a chair, or told to call for a vote, where whoever walks out of it could bring a war on friends with a player among them', $chair());
});
$undone(function () use ($db, $ids, $id, $hates): void {                   // it was said before, and is asked again at the time
    $db->insert('v4_god_ideas', ['userid' => $id, 'act' => 0, 'idea' => 'chair', 'other' => 0, 'city' => 0, 'tries' => 0, 'until' => time() + 9000]);
    $hates($ids[24], $id);
    ['u' => $u, 'r' => $r] = god_one($id, true);
    $did = resident_as($u, fn (): string => god_idea_lead($r, $u, time(), 1));
    check($did === '' && (int)$db->value('SELECT `tries` FROM `v4_god_ideas` WHERE `userid` = ?', [$id]) === 0, 'an idea of a chair waits when it has become a danger since', $did);
});

echo "\n# who marries whom\n";
$week = hall_next_week($start);
$undone(function () use ($db, $ids, $A, $E, $ours, $pact, $poster, $week): void {
    // $ids[0] leads the Alder Boys and has no family; $b is of house 901, which is not speaking to 902
    [$a, $b] = [$ids[0], $ids[150]];
    $in = function (int $who, int $house) use ($db): void {
        life_of($who);
        $db->exec('UPDATE `v4_lives` SET `house` = ? WHERE `userid` = ?', [$house, $who]);
    };
    $in($a, 0);
    $in($b, 901);
    $in($ids[24], 902);
    $db->exec('INSERT IGNORE INTO `v4_great` SET `id` = 901, `name` = ?, `head` = ?, `city` = 1', ['Nettle', $b]);
    $tie = $db->insert('v4_great_ties', ['a' => 901, 'b' => 902, 'kind' => 'feud']);
    $db->exec("UPDATE `users` SET `gender` = IF(`userid` = ?, 'Male', 'Female') WHERE `userid` IN (?, ?)", [$a, $a, $b]);
    $war = fn (?string $why): bool => str_contains((string)$why, 'come to a war');
    $risk = fn (): array => [$war(god_wed_no($a, $b)), $war(god_wed_no($b, $a, true)), str_contains((string)god_idea_risk(god_args($a, $b, 'court'), false), 'come to a war')];
    check($risk() === [true, true, true], 'a president does not marry into a feud with a gang that has a player in it', $risk());
    $db->exec('UPDATE `v4_great_ties` SET `kind` = ?', ['past']);
    check($risk() === [false, false, false], 'and may when that is over');
    $db->exec('UPDATE `v4_great_ties` SET `kind` = ?', ['feud']);
    $in($ids[24], 0);
    $in($ids[16], 902);
    check($risk() === [false, false, false], 'or when it is with residents alone');
    $p = $pact($A, $ours);
    check($risk() === [true, true, true], 'who have nobody to call either');
    $db->exec('DELETE FROM `v4_pacts` WHERE `id` = ?', [$p]);
    $in($a, 902);
    $pact($E, $ours);
    check($risk() === [false, false, false], 'a feud between their own two families ends with the wedding');
    $db->exec('DELETE FROM `v4_great_ties`');
    $in($a, 0);
    $db->insert('v4_resident_ties', ['a' => min($b, $ids[152]), 'b' => max($b, $ids[152]), 'kind' => 'feud', 'at' => 1]);
    $in($ids[152], 903);
    check($risk() === [false, false, false], 'nor does a quarrel of one of them with somebody whose family has no gang matter');
    $in($ids[24], 903);
    check($risk() === [true, true, true], 'one with somebody whose family has one, with a player in it, will be the quarrel of both');
    $db->exec('DELETE FROM `v4_resident_ties`');
    $in($ids[153], 901);
    $poster($ids[153], $week);
    $poster(3, $week);
    $votes = fn (): array => [str_contains((string)god_wed_no($a, $b), 'ballot'), str_contains((string)god_idea_risk(god_args($a, $b, 'court'), false), 'ballot'), god_stands_against([$a, $b])];
    check($votes() === [true, true, false], 'and nobody marries into the family of somebody who stands against a player: it votes for its own', $votes());
    $db->exec('UPDATE `v4_hall_candidates` SET `settled` = 1');
    check($votes() === [false, false, false], 'until that is counted');
});
$groom = current(array_filter(array_slice($ids, 0, 8), life_marries(...)));                                                        // two who would have each other, whoever is in this city
$bride = current(array_filter(array_slice($ids, 140, 60), fn (int $n): bool => life_marries($n) && life_likes($n) === life_likes((int)$groom)));
/** At the altar, with this between the houses of 901 and 902: whom the president is married to and walking out with, where the story is, and whether it was said to be over. */
$altar = fn (string $kind, int $warmth): array => $undone(function () use ($db, $ids, $A, $beats, $start, $kind, $warmth, $groom, $bride): array {
    [$a, $b] = [$groom, $bride];
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$a, $A]);
    $db->exec("UPDATE `users` SET `gender` = IF(`userid` = ? OR ?, 'Male', 'Female'), `money` = 9000000, `location` = 1 WHERE `userid` IN (?, ?)", [$a, (int)life_likes($a), $a, $b]);
    foreach ([$a, $b, $ids[24]] as $n) {
        life_of($n);
    }
    $db->exec('UPDATE `v4_lives` SET `house` = 902 WHERE `userid` = ?', [$ids[24]]);
    $db->exec("UPDATE `v4_lives` SET `last` = CONCAT('Name', `userid`) WHERE `userid` IN (?, ?)", [$a, $b]);
    $db->exec('UPDATE `v4_lives` SET `house` = 901, `sweet` = ?, `warmth` = ?, `met` = 0 WHERE `userid` = ?', [$a, $warmth, $b]);
    $db->exec('UPDATE `v4_lives` SET `house` = 0, `sweet` = ?, `warmth` = ?, `met` = 0 WHERE `userid` = ?', [$b, $warmth, $a]);
    $db->insert('v4_great_ties', ['a' => 901, 'b' => 902, 'kind' => $kind]);
    $act = $db->insert('v4_god_acts', ['power' => 'match', 'slot' => "match:{$a}", 'who' => $a, 'other' => $b, 'began' => $start, 'next' => $start, 'ends' => $start + 86400 * 9, 'st' => firm_pack(['p' => 'court', 'n' => 4, 'met' => 0, 'top' => 5, 'h' => [0, 901]]), 'pic_was' => '', 'pic_now' => '']);
    $x = god_get($act);
    god_match_step($x, $start);
    $l = life_of($a);
    return [(int)$l['spouse'], (int)$l['sweet'], $x['st']['p'], in_array('end', $beats($act), true)];
});
$got = [$altar('past', 9), $altar('feud', 9), $altar('past', 2), $altar('feud', 2)];
check($got === [[$bride, 0, 'wed', false], [0, 0, 'done', true], [0, $bride, 'court', false], [0, 0, 'done', true]], 'a feud that came up since breaks it off, at the altar or on any evening before it', $got);
/** Two who are married, both of house 902 now; $a came from 901. Whether they may be set against each other, and what comes of a cold evening, when these are of these houses, and with $since once it has begun. */
$part = fn (array $of, array $feuds, ?callable $since = null): array => $undone(function () use ($db, $ids, $start, $of, $feuds, $since, $one): array {
    [$a, $b] = [$ids[0], $ids[150]];
    foreach ([$a => 902, $b => 902] + $of as $n => $h) {
        life_of($n);
        $db->exec('UPDATE `v4_lives` SET `house` = ? WHERE `userid` = ?', [$h, $n]);
    }
    $db->exec('UPDATE `v4_lives` SET `spouse` = IF(`userid` = ?, ?, ?), `warmth` = 1, `met` = 0 WHERE `userid` IN (?, ?)', [$a, $b, $a, $a, $b]);
    $db->insert('v4_great_ties', ['a' => 901, 'b' => 902, 'kind' => 'kin', 'x' => $a, 'y' => $b]);
    foreach ($feuds as [$x, $y]) {
        $db->insert('v4_great_ties', ['a' => $x, 'b' => $y, 'kind' => 'feud']);
    }
    $bar = str_contains((string)god_bar('against', god_args($a, $b)), 'come to a war');
    if ($bar) {
        return [true, god_war_risk($b, $a), 0];
    }
    $act = god_do('against', $a, 1, $b)['id'];
    $db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0, `location` = 1 WHERE `userid` IN (?, ?)', [$a, $b]);
    $since === null || $since();
    $x = god_get($act);
    for ($i = 0; $i < 4; $i++) {
        god_foes_step($x, $start + ($i + 1) * MCC_LIFE_MEET * 2);
    }
    return [false, isset($x['st']['spared']), $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$a])];
});
$got = [$part([$ids[16] => 901], []), $part([$ids[24] => 903], []), $part([$ids[24] => 903], [[901, 903]]), $part([$ids[24] => 901], [])];
check($got === [[false, false, 0], [false, false, 0], [true, true, 0], [true, true, 0]], 'two whose wedding made two houses family are not set against each other when a parting could bring a war on a player, by the houses or by who is their enemy', $got);
$got = $part([$ids[16] => 901], [], fn () => $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$E]));
check($got === [false, true, $ids[150]], 'and are left alone when a player has come into it since', $got);

echo "\n# a fight in a war\n";
$undone(function () use ($db, $ids, $A, $B, $one): void {
    [$a, $b] = [$ids[2], $ids[10]];
    $x = god_args($a, $b, 'fight');
    $fights = fn (): int => $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'fight'") + $one('SELECT COUNT(*) FROM `attacklogs`');
    $can = array_key_exists('fight', god_whisperof_options($x));
    $war = $db->insert('gangwars', ['warDECLARER' => $B, 'warDECLARED' => $A, 'warTIME' => time()]);
    $said = god_do('whisperof', $a, 1, $b, 'fight');
    check($can && !array_key_exists('fight', god_whisperof_options($x)) && !$said['ok'], 'nobody is sent at somebody their gang is at war with', $said);
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = `maxhp` WHERE `userid` IN (?, ?)', [$a, $b]);
    [$was, $respect] = [$fights(), $db->all('SELECT `gangID`, `gangRESPECT` FROM `gangs`')];
    $try = fn (): array => resident_as($x['u'], fn (): array => god_idea_try('fight', 'fight', $x, 1, time()));
    $out = $try();
    check($out === ['', false, '', []] && $fights() === $was && $db->all('SELECT `gangID`, `gangRESPECT` FROM `gangs`') === $respect, 'nor by an idea they had before the war', $out);
    $db->exec('DELETE FROM `gangwars` WHERE `warID` = ?', [$war]);
    check($try()[0] === 'street', 'without it they go');
});

echo "\n# a ballot nobody will count\n";
$count = raise_monday($start);
/** A story of somebody on the ballot of that week, looked at after the Monday when no term has been written down. */
$wait = fn (callable $do): array => $undone(function () use ($db, $ids, $week, $count, $poster, $do, $beats): array {
    $id = $ids[140];
    $poster($id, $week);
    $act = $db->insert('v4_god_acts', ['power' => 'ballot', 'slot' => "ballot:{$id}", 'who' => $id, 'began' => $count - 86400, 'next' => $count, 'ends' => $count + 86400, 'st' => firm_pack(['state' => 'up', 'city' => 1, 'week' => $week, 'count' => $count, 'race' => $count]), 'pic_was' => '', 'pic_now' => '']);
    $do();
    $said = [];
    for ($t = $count + 900; $t < $count + 6 * 86400 && god_get($act)['ended'] === 0; $t += 3600) {
        $db->exec('UPDATE `v4_god_acts` SET `next` = 0 WHERE `id` = ?', [$act]);
        god_go_on($act, $t);
    }
    return [array_values(array_diff($beats($act), ['envy', 'rival', 'follow', 'crowd', 'family', 'drift', 'recall'])), (int)round(($t - $count) / 86400), god_get($act)['ended'] > 0];
});
$conf = fn (string $w): int => $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hall_week'", [$w]);
$late = $wait(fn () => $conf(turf_week($start)));
$done = $wait(fn () => $conf($week));
$past = $wait(fn () => $conf(turf_week($count + 8 * 86400)));
$city = $wait(function () use ($db, $conf, $start): void {
    $conf(turf_week($start));
    $db->exec('DELETE FROM `cities` WHERE `cityid` = 1');
});
check($late[0] === [] && !$late[2], 'before anybody has counted, it waits', $late);
check($done === [['gone'], $done[1], true] && $done[1] <= 1 && $past === $done, 'once that week is counted without a word of the city there is nothing to wait for, and it ends', [$done, $past]);
check($city === $done, 'and so it does when there is no such city any more', $city);

echo "\n# whoever leaves takes their story along\n";
$undone(function () use ($db, $ids, $beats, $turn, $start, $one): void {
    $acts = [];
    resident_means_keep(['saved' => 900000, 'worth' => 900000] + resident_means($ids[124], 45));
    foreach (['bless' => [120], 'rich' => [121], 'talent' => [122, 0, 'learner'], 'curse' => [123], 'poor' => [124, 0, 'half'], 'ill' => [125, 0, 'cough'], 'arrest' => [126, 0, '60'], 'match' => [127, 128], 'against' => [129, 130], 'gang' => [131, 0, 'new'], 'firm' => [132, 0, 'cart'], 'whisper' => [133, 0, 'work'], 'whisperof' => [134, 135, 'fight']] as $key => $x) {
        $did = god_do($key, $ids[$x[0]], 1, isset($x[1]) && $x[1] > 0 ? $ids[$x[1]] : 0, $x[2] ?? '', $key === 'rich' ? 500000 : 0);
        check($did['ok'], "{$key}: a story", $did);
        $acts[$key] = [$did['id'] ?? 0, $ids[$x[0]]];
    }
    $acts['ballot'] = [$db->insert('v4_god_acts', ['power' => 'ballot', 'slot' => "ballot:{$ids[136]}", 'who' => $ids[136], 'began' => $start, 'next' => $start, 'ends' => $start + 86400, 'st' => firm_pack(['state' => 'wait', 'city' => 1, 'week' => hall_next_week($start), 'count' => raise_monday($start), 'race' => $start]), 'pic_was' => '', 'pic_now' => '']), $ids[136]];
    $wrong = $more = $back = [];
    foreach ($acts as $key => [$act, $id]) {
        $said = count($beats($act));
        $db->exec('UPDATE `v4_god_acts` SET `ends` = ? WHERE `id` = ?', [time() - 1, $act]);       // its time is up as well, and it is still not a story that ended well
        resident_depart($id);
        $a = god_get($act);
        $a['how'] === 'gone' && $a['ended'] > 0 && $one('SELECT COUNT(*) FROM `v4_god_acts` WHERE `id` = ? AND `slot` IS NOT NULL', [$act]) === 0 || $wrong[] = $key;
        count($beats($act)) === $said || $more[] = $key;
    }
    check(count($acts) === count(god_powers()) && $wrong === [], 'every one of them ends in the hour they leave, with nobody to look', $wrong);
    check($more === [], 'and says nothing of somebody who is not there', $more);
    $db->exec('UPDATE `v4_residents` SET `state` = 1 WHERE `state` = 0');
    $was = $one('SELECT COUNT(*) FROM `v4_god_beats`');
    $turn($start + 86400);
    check($one('SELECT COUNT(*) FROM `v4_god_beats`') === $was && $one('SELECT COUNT(*) FROM `v4_god_acts` WHERE `ended` = 0') === 0, 'it does not go on when they are back');
});

echo "\n# on a ballot against a player\n";
$undone(function () use ($db, $ids, $week, $poster, $clout, $beats): void {
    $id = $ids[144];
    $firm = fn (): array => array_map(fn (?string $why): bool => str_contains((string)$why, 'ballot'), [god_bar('gang', god_args($id, 0, 'new')), god_bar('firm', god_args($id, 0, 'cart')), god_idea_risk(god_args($id, 0, 'gang'), false), god_idea_risk(god_args($id, 0, 'firm'), false)]);
    $bars = fn (int $id): array => array_keys(array_filter(['bless' => [0, ''], 'rich' => [0, ''], 'talent' => [0, 'tongue'], 'match' => [$ids[145], ''], 'against' => [$ids[145], ''], 'curse' => [0, '']], fn (array $x, string $k): bool => str_contains((string)god_bar($k, god_args($id, $x[0], $x[1], $k === 'rich' ? 500000 : 0)), 'ballot'), ARRAY_FILTER_USE_BOTH));
    $all = ['bless', 'rich', 'talent', 'match', 'against'];
    $poster($id, $week);
    $poster($ids[143], $week);
    check($bars($id) === [] && !god_stands_against([$id]) && $firm() === [false, false, false, false], 'whoever stands against residents may have what they are given');
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$ids[143]]);
    check($bars($id) === $all, 'not against one a player stands behind', $bars($id));
    $db->exec('DELETE FROM `v4_king_patrons` WHERE `climber` = ?', [$ids[143]]);
    $act = god_do('bless', $id, 1)['id'];
    $db->run("UPDATE `v4_hall_candidates` SET `userid` = 3 WHERE `userid` = ?", [$ids[143]]);
    check($bars($id) === array_slice($all, 1) && !god_do('match', $ids[145], 1, $id)['ok'], 'nor against a player, from either side', $bars($id));
    check($firm() === [true, true, true, true], 'and is not given a gang or a company, or told to want one: there is clout in those', $firm());
    [$n, $a] = [$clout($id), god_get($act)];
    resident_means_keep(['saved' => 20000000, 'worth' => 20000000, 'next' => 2000000000] + resident_means($id, 45));
    $rich = $a;
    gifts_looks($rich, gifts_life($id), time());
    check((int)$db->value('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) === 2000000000, 'nor does money that came before the ballot send them out to look for one');
    $s = $a['st']['rip'] ?? [];
    $s = ['sway' => 0, 'lost' => 0, 'sum' => 0, 'fame' => 0, 'm' => ''];
    $x = god_ripple_of($id, 0);
    god_ripple_counts($a, $s, $x, 'good', 'city', 'follow', [1, 2]);
    check($clout($id) === $n && $s['sway'] === 0 && god_clout($id, 5) === 0 && $clout($id) === $n, 'and a story that was on already brings them no clout', [$n, $clout($id), $s]);
    ['u' => $u] = god_one($id);
    $st = ['id' => $a['id'], 'who' => $id, 'st' => ['n' => 90, 'did' => 0, 'left' => 100000, 'had' => [], 'seen' => []]];
    $db->exec("UPDATE `v4_residents` SET `temper` = 'hot' WHERE `userid` = ?", [$id]);
    for ($i = 0; $i < 20; $i++) {                                          // a cell makes a name for one, or not, and here it makes none
        $cell = $st;
        god_trial_arrest_turn($cell, god_one($id), time());
        $db->exec('UPDATE `v4_resident_sway` SET `clout` = ? WHERE `userid` = ?', [$n, $id]);
        $names = ($names ?? 0) + ($cell['st']['came'] === 'name' ? 1 : 0);
    }
    check(gifts_use($u, ['talent' => 'tongue', 'day' => '', 'got' => 0, 'all' => 0, 'userid' => $id], time()) === 0 && $clout($id) === $n && $names > 0 && $db->value("SELECT 1 FROM `v4_god_beats` WHERE `act` = ? AND `line` LIKE '%lout up by%'", [$a['id']]) === null, 'nor does a silver tongue, or a name made in a cell, and nobody says that it did', [$clout($id), $n, $names]);
    $db->exec("UPDATE `v4_hall_candidates` SET `settled` = 1");
    god_ripple_counts($a, $s, $x, 'good', 'city', 'follow', [1, 2]);
    check($bars($id) === [] && $clout($id) === $n + 2 && $s['sway'] === 2, 'once it is counted, it does', [$bars($id), $clout($id), $s]);
});

echo "\n# all in all\n";
$same('at the end');
check($told($start) === [], 'nothing the city can read gives it away', $told($start));
check(trim((string)file_get_contents($errors)) === '', 'nothing in the error log', file_get_contents($errors));
unlink($errors);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
