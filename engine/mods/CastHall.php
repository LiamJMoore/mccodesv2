<?php
declare(strict_types=1);

/**
 * LMCodes: the Twelve and City Hall. Some of them want to be Don, and the rest would sooner know one.
 *
 * They stand by the players' rules: the same level, the same days in town, the same deposit, the same crowds to win over. Four things are theirs alone:
 *   (once, the owner had Old Man Harrow give them cities to run without a vote: CastFortune.php)
 *   one stands only where no player does, and only one of them in a city;
 *   when a player puts up a poster there, theirs comes down in the same moment, with the deposit, and whoever voted for them has their vote back;
 *   they never vote and never sign against a Don, so nothing players decide is decided by them;
 *   at the count they are no player: residents weigh what they weigh where nobody stands, and a tie with a player is the player's (hall_count()).
 * In the office they do what any Don does (cityhall.php), and take no gold for it on Monday.
 */
/** Who wants what. wants: 'desk' to be Don, 'ear' to have one. policy: what they would run (MCC_HALL_POLICIES). why: said to the one who plays them, after "You want to be Don:" or "You would sooner own a Don than be one:". */
const MCC_CAST_HALL = [
    'dutch' => ['wants' => 'desk', 'policy' => 'wage', 'why' => 'a city is a crew, and a crew gets paid'],
    'nina' => ['wants' => 'desk', 'policy' => 'school', 'why' => 'you cannot mend this city from outside'],
    'mags' => ['wants' => 'desk', 'policy' => 'amnesty', 'why' => 'every cell that opens early is a favour owed to you'],
    'jonah' => ['wants' => 'desk', 'policy' => 'port', 'why' => 'the rules were written by people who never built anything'],
    'cleo' => ['wants' => 'desk', 'policy' => 'fights', 'why' => 'there is no better stage than that balcony'],
    'rook' => ['wants' => 'desk', 'policy' => 'curfew', 'why' => 'somebody has to be in charge, and nobody works harder'],
    'silas' => ['wants' => 'desk', 'policy' => 'blind', 'why' => 'everything is easier when the man who looks away is you'],
    'vera' => ['wants' => 'ear', 'policy' => 'port', 'why' => 'the office pays nothing, and the one who holds it can be useful'],
    'bram' => ['wants' => 'ear', 'policy' => 'wage', 'why' => 'speeches waste a morning, and a sensible Don saves you one'],
    'odette' => ['wants' => 'ear', 'policy' => 'season', 'why' => 'whoever runs the city tells you things first'],
    'walt' => ['wants' => 'ear', 'policy' => 'fights', 'why' => 'you like to have a horse in the race'],
    'ivy' => ['wants' => 'ear', 'policy' => 'curfew', 'why' => 'the best chair is the one behind the chair'],
];

/** The posters of a city that are up for a week and belong to players, or to the Twelve. For use inside a transaction that holds the city's row. */
function cast_hall_up(string $week, int $city, bool $ours): array
{
    global $db;
    $ids = cast_ids();
    if ($ids === [] && $ours) {
        return [];
    }
    $in = $ids === [] ? '' : ' AND `c`.`userid` ' . ($ours ? '' : 'NOT ') . 'IN (' . implode(',', $ids) . ')';
    return $db->all("SELECT `c`.`userid`, `c`.`deposit`, `u`.`username` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` AND `u`.`user_level` <> 0
        WHERE `c`.`week` = ? AND `c`.`city` = ? AND `c`.`settled` = 0{$in} ORDER BY `c`.`userid` FOR UPDATE", [$week, $city]);
}

/** Why one of the Twelve may not stand here, or null. Inside the transaction that puts the poster up, with the city's row held. */
function cast_hall_no(int $userid, int $city, string $week): ?string
{
    if (cast_hall_up($week, $city, false) !== []) {
        return 'A player is standing here, and the Twelve do not stand against players.';
    }
    $other = array_values(array_filter(cast_hall_up($week, $city, true), fn (array $r): bool => (int)$r['userid'] !== $userid))[0] ?? null;
    return $other === null ? null : $other['username'] . ' is standing here. One of the Twelve to a city.';
}

/** Take down the Twelve's posters in a city, or only $only's: the deposit goes back, and so do the votes. Inside a transaction that holds the city's row. Returns their names. */
function cast_hall_aside(string $week, int $city, string $why, int $only = 0): array
{
    global $db;
    $out = [];
    foreach (cast_hall_up($week, $city, true) as $r) {
        $id = (int)$r['userid'];
        if (($only > 0 && $only !== $id) || $db->exec('DELETE FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ? AND `settled` = 0', [$week, $id]) !== 1) {
            continue;
        }
        wallet_give($id, 'money', (int)$r['deposit']);
        event_add($id, "Your poster in " . e(city_name($city)) . " is down: {$why}. Your deposit is back in your pocket.");
        foreach ($db->all('SELECT `voter` FROM `v4_hall_votes` WHERE `week` = ? AND `candidate` = ? ORDER BY `voter` FOR UPDATE', [$week, $id]) as $v) {
            $db->exec("UPDATE `v3_progress` SET `amount` = `amount` - 1 WHERE `userid` = ? AND `stat` = 'votes_cast' AND `amount` > 0", [$v['voter']]);       // it counts when it is cast again
            event_add((int)$v['voter'], e((string)$r['username']) . ' is not standing in ' . e(city_name($city)) . " any more: {$why}. You have your vote back. <a href='cityhall.php?city={$city}'>City Hall</a>");
        }
        $db->exec('DELETE FROM `v4_hall_votes` WHERE `week` = ? AND `candidate` = ?', [$week, $id]);
        $db->exec('DELETE FROM `v4_hall_polls` WHERE `week` = ? AND `candidate` = ?', [$week, $id]);
        $out[] = (string)$r['username'];
    }
    return $out;
}

/** One of them is sent away: whatever they were standing for, they are not. Inside a transaction. */
function cast_hall_leave(int $userid): void
{
    global $db;
    foreach ($db->all('SELECT `week`, `city` FROM `v4_hall_candidates` WHERE `userid` = ? AND `settled` = 0 ORDER BY `week` DESC, `city`', [$userid]) as $r) {        // one called for today ('S...') first: that lock comes before any city's
        if (!hall_held((string)$r['week'])) {
            continue;                                                    // it is being counted, and the count sees to the deposit
        }
        $db->value('SELECT 1 FROM `cities` WHERE `cityid` = ? FOR UPDATE', [$r['city']]);
        cast_hall_aside((string)$r['week'], (int)$r['city'], 'they have left town', $userid);
    }
}

/** Where they hold the office and where they stand: [userid => ['don' => city or 0, 'stands' => city or 0]]. One query beside hall_state(). */
function cast_offices(?int $now = null): array
{
    global $db;
    $ids = cast_ids();
    $out = array_fill_keys($ids, ['don' => 0, 'stands' => 0]);
    if ($ids === []) {
        return [];
    }
    foreach (hall_state() as $city => $c) {
        if (isset($out[$c['don']])) {
            $out[$c['don']]['don'] = $city;
        }
    }
    foreach ($db->all('SELECT `userid`, `city`, `week` FROM `v4_hall_candidates` WHERE `settled` = 0 AND `userid` IN (' . implode(',', $ids) . ')') as $r) {
        if ($r['week'] === hall_ahead((int)$r['city'], $now)) {
            $out[(int)$r['userid']]['stands'] = (int)$r['city'];
        }
    }
    return $out;
}

/** That, in a line for people to read, or ''. $o: one of cast_offices(). In HTML. */
function cast_hall_line(array $o): string
{
    $at = fn (int $city): string => "<a href='cityhall.php?city={$city}'>" . e(city_name($city)) . '</a>';
    return ($o['don'] > 0 ? ' Don of ' . $at($o['don']) . ' this week.' : '') . ($o['stands'] > 0 ? ' Standing for Don of ' . $at($o['stands']) . '.' : '');
}

/** The first city, the one they run ($don) and the one they are in before the others, where one of them could put a poster up now: nobody is in the way and they are of a level to get in. 0: nowhere. */
function cast_hall_free(array $u, int $don, int $now): int
{
    global $db;
    $taken = $mine = [];
    foreach ($db->all('SELECT `c`.`city`, `c`.`week`, `c`.`userid` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` AND `u`.`user_level` <> 0 WHERE `c`.`settled` = 0') as $r) {
        $taken["{$r['week']}/{$r['city']}"] = true;
        if ((int)$r['userid'] === (int)$u['userid']) {
            $mine[$r['week']] = true;                                    // one poster to an election, wherever it hangs
        }
    }
    $here = (int)$u['location'];
    $all = hall_state();
    foreach (array_unique([$don, $here, ...array_keys($all)]) as $city) {
        if (isset($all[$city]) && ($city === $here || $all[$city]['min_level'] <= (int)$u['level']) && hall_posters_open($now, $city) && !isset($taken[hall_ahead($city, $now) . "/{$city}"]) && !isset($mine[hall_ahead($city, $now)])) {
            return $city;
        }
    }
    return 0;
}

/** What other pages want of one of them who is Don of $city, and nobody else can answer: a disaster at home, another city that asks for help, an offer from one. Two or three queries. */
function cast_hall_letters(int $userid, int $city): array
{
    global $db;
    $out = [];
    foreach (acts_on() as $a) {
        if ($a['city'] === $city && $db->value("SELECT 1 FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall' AND `who` = ? AND `at` >= ? LIMIT 1", [$a['id'], $userid, (int)strtotime('today')]) === null) {
            $out[] = "your own city needs relief, and only you can open the Hall's fund for it (disaster.php?a={$a['id']})";
        }
    }
    foreach ($db->all('SELECT `t`.`act`, `a`.`city` FROM `v4_act_towns` AS `t` INNER JOIN `v4_act` AS `a` ON `a`.`id` = `t`.`act` AND `a`.`ended` = 0 WHERE `t`.`city` = ? AND `t`.`player` = 1 AND `a`.`city` <> ? LIMIT 2', [$city, $city]) as $t) {
        $out[] = writer_out(city_name((int)$t['city'])) . " has asked your city for help (disaster.php?a={$t['act']})";
    }
    foreach (nation_deal_all() as $d) {
        if ($d['state'] === 'offer' && $d['waits'] === $userid) {
            $out[] = "another city has made yours an offer: sign it or say no (nations.php?city={$city})";
            break;
        }
    }
    $bill = nation_bill();
    $votes = $bill === null ? [] : nation_law_votes($bill['id']);
    if (isset($votes[$city]) && $votes[$city]['who'] === $userid && $votes[$city]['said'] === 0) {
        $out[] = "the Dons are voting on a law, and you have not said where you stand (nations.php?at=laws)";
    }
    return $out;
}

/** What City Hall is to one of them today: lines for cast_plan(). 'need': cash to have in the pocket for it, so that nobody is told to put it away. */
function cast_hall_plan(array $c, array $u, int $worth, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $w = MCC_CAST_HALL[(string)$c['key']] ?? null;
    $id = (int)$u['userid'];
    $o = cast_offices($now)[$id] ?? ['don' => 0, 'stands' => 0];
    $lines = [];
    if ($o['don'] > 0) {
        $s = hall_state()[$o['don']];
        $t = $s['term'];
        $can = array_filter(MCC_HALL_WORKS, fn (array $x, string $k): bool => $x['cost'] <= $s['fund'] && !in_array($k, $s['works'], true), ARRAY_FILTER_USE_BOTH);
        $do = array_filter([
            $can !== [] && count($s['works']) < MCC_HALL_WORKS_AT_ONCE ? 'the fund holds $' . number_format($s['fund']) . ', and you can sign for ' . strtolower(implode(' or ', array_slice(array_column($can, 'name'), 0, 3))) : '',
            (string)$t['stance'] === '' ? 'tell the other Dons whom you sit with, and whether you want the head of the table' : '',
            (int)$t['tax_at'] === 0 ? 'settle the cut of street crime. High fills the fund and makes enemies' : '',
        ]);
        $gate = string_gate_for($id, $o['don']);
        $build = city_twelve_desk((string)$c['key'], $u, $o['don'], (int)$s['fund'], $now);
        $do = array_merge($build, cast_hall_letters($id, $o['don']), $gate !== null && (int)$gate['gate']['player'] !== 2 ? ['people from another city are at the gate, and it is for you to say whether they come in'] : [], $do);
        $lines[] = 'You are Don of ' . writer_out($s['name']) . " until Monday (cityhall.php?city={$o['don']}). Build it up: be the Don it is remembered for. Look in twice a day. " . ($do ? 'At your desk: ' . implode('; ', $do) . '.' : 'The desk is clear.') . ' You decide for this city as you see fit, and answer for it: works, the cut, the policy (once), laws for all the cities, trade, pacts and borders (nations.php?city=' . $o['don'] . ').';
    }
    if ($o['don'] === 0 && city_ask_bar(city_ask_last($id), $now) === null) {
        $lines[] = 'If you are short for something big of your own, Old Man Harrow has money: ask him, with a figure and a reason (cityhall.php, Ask Old Man Harrow). He may say no.';
    }
    if ($o['stands'] > 0) {
        $lines[] = 'You are standing for Don of ' . writer_out(city_name($o['stands'])) . '. Crowds and residents decide it: cityhall.php says what each crowd notices, and it only counts if you do it in that city.' . ((int)$u['location'] !== $o['stands'] ? ' You are not there now.' : '');
        return ['lines' => $lines, 'need' => 0];
    }
    if ($w === null) {
        return ['lines' => $lines, 'need' => 0];
    }
    if ($w['wants'] === 'ear') {
        if ((int)$u['level'] >= MCC_KING_LEVEL && (int)$db->value('SELECT `climber` FROM `v4_king_patrons` WHERE `userid` = ?', [$id], 0) === 0) {
            $lines[] = "You would sooner own a Don than be one: {$w['why']}. Pick a resident on their way up and get behind them (kingmaker.php).";
        }
        if ((int)$u['level'] < MCC_FORTUNE_LEVEL) {
            return ['lines' => $lines, 'need' => 0];
        }
    }
    $days = (int)ceil(((int)$u['signedup'] + MCC_HALL_STAND_DAYS * 86400 - $now) / 86400);
    $short = array_filter([(int)$u['level'] < MCC_HALL_STAND_LEVEL ? 'level ' . MCC_HALL_STAND_LEVEL : '', $worth < MCC_HALL_DEPOSIT ? '$' . number_format(MCC_HALL_DEPOSIT) . ' for the deposit' : '', $days > 0 ? $days . ($days === 1 ? ' more day' : ' more days') . ' in town' : '']);
    $ask = $w['wants'] === 'ear' ? 'You are too big now to stand behind anybody: take the office yourself. ' : "You want to be Don: {$w['why']}. ";
    if ($short !== []) {
        $lines[] = $ask . 'To stand you still need ' . implode(' and ', $short) . '.';
        return ['lines' => $lines, 'need' => 0];
    }
    $city = cast_hall_free($u, $o['don'], $now);
    if ($city === 0) {
        $lines[] = $ask . 'There is nowhere for you to stand now: the posters are closed, yours is up already, or somebody is in every city you can get into. Look again on Monday.';
        return ['lines' => $lines, 'need' => 0];
    }
    $lines[] = $ask . ($city !== (int)$u['location'] ? ($city === $o['don'] ? 'Nobody has a poster up yet in your own city, ' : 'You cannot stand where you are now, and nobody is up in ') . writer_out(city_name($city)) . ': go there (monorail.php), then stand at cityhall.php' : 'Stand here, at cityhall.php')
        . ', with a pledge of your own in one line. Your policy: ' . MCC_HALL_POLICIES[$w['policy']]['name'] . '.' . ((int)$u['money'] < MCC_HALL_DEPOSIT ? ' Have $' . number_format(MCC_HALL_DEPOSIT) . ' in your pocket first: take it out of where it is (bank.php, invest.php or cyberbank.php).' : '');
    return ['lines' => $lines, 'need' => MCC_HALL_DEPOSIT];
}
