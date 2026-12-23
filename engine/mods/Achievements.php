<?php
declare(strict_types=1);

/**
 * Achievements: permanent badges for reaching a total, each paying a one-off reward.
 *
 * To add one, add a line. The key (left) is stored against players, so never change a key once the game is live;
 * everything else can be edited freely. 'stat' is a counter from engine/Progress.php. 'page' names a page that has to be
 * installed for the medal to be shown to somebody who does not have it.
 */
const MCC_ACHIEVEMENTS = [
    'crimes_10' => ['name' => 'Petty Thief', 'stat' => 'crimes', 'target' => 10, 'money' => 1000, 'crystals' => 0],
    'crimes_100' => ['name' => 'Career Criminal', 'stat' => 'crimes', 'target' => 100, 'money' => 10000, 'crystals' => 5],
    'crimes_1000' => ['name' => 'Crime Lord', 'stat' => 'crimes', 'target' => 1000, 'money' => 100000, 'crystals' => 25],
    'crimes_10000' => ['name' => 'Public Enemy', 'stat' => 'crimes', 'target' => 10000, 'money' => 1000000, 'crystals' => 100],
    'capers_10' => ['name' => 'Took Your Time', 'stat' => 'capers', 'target' => 10, 'money' => 3000, 'crystals' => 2],
    'capers_250' => ['name' => 'Craftsmanship', 'stat' => 'capers', 'target' => 250, 'money' => 60000, 'crystals' => 15],
    'crime_money_100k' => ['name' => 'Ill-Gotten Gains', 'stat' => 'crime_money', 'target' => 100000, 'money' => 10000, 'crystals' => 5],
    'crime_money_10m' => ['name' => 'Crime Pays', 'stat' => 'crime_money', 'target' => 10000000, 'money' => 500000, 'crystals' => 50],
    'gym_100' => ['name' => 'Gym Member', 'stat' => 'gym', 'target' => 100, 'money' => 1000, 'crystals' => 0],
    'gym_1000' => ['name' => 'Gym Rat', 'stat' => 'gym', 'target' => 1000, 'money' => 10000, 'crystals' => 5],
    'gym_10000' => ['name' => 'Iron Body', 'stat' => 'gym', 'target' => 10000, 'money' => 100000, 'crystals' => 25],
    'gym_100000' => ['name' => 'Living Weapon', 'stat' => 'gym', 'target' => 100000, 'money' => 1000000, 'crystals' => 100],
    'fights_1' => ['name' => 'First Blood', 'stat' => 'fights_won', 'target' => 1, 'money' => 500, 'crystals' => 1],
    'fights_25' => ['name' => 'Brawler', 'stat' => 'fights_won', 'target' => 25, 'money' => 10000, 'crystals' => 5],
    'fights_250' => ['name' => 'Enforcer', 'stat' => 'fights_won', 'target' => 250, 'money' => 100000, 'crystals' => 25],
    'fights_2500' => ['name' => 'Warlord', 'stat' => 'fights_won', 'target' => 2500, 'money' => 1000000, 'crystals' => 100],
    'shop_10' => ['name' => 'Window Shopper', 'stat' => 'shop_buy', 'target' => 10, 'money' => 500, 'crystals' => 0],
    'shop_500' => ['name' => 'Big Spender', 'stat' => 'shop_buy', 'target' => 500, 'money' => 25000, 'crystals' => 10],
    'daily_7' => ['name' => 'Regular', 'stat' => 'streak', 'target' => 7, 'money' => 5000, 'crystals' => 5],
    'daily_30' => ['name' => 'Devoted', 'stat' => 'streak', 'target' => 30, 'money' => 50000, 'crystals' => 25],
    'daily_100' => ['name' => 'Never Misses', 'stat' => 'streak', 'target' => 100, 'money' => 250000, 'crystals' => 100],
    'level_5' => ['name' => 'Finding Your Feet', 'stat' => 'level', 'target' => 5, 'money' => 2500, 'crystals' => 2],
    'level_10' => ['name' => 'Made', 'stat' => 'level', 'target' => 10, 'money' => 10000, 'crystals' => 5],
    'level_25' => ['name' => 'Respected', 'stat' => 'level', 'target' => 25, 'money' => 100000, 'crystals' => 20],
    'level_50' => ['name' => 'Feared', 'stat' => 'level', 'target' => 50, 'money' => 500000, 'crystals' => 50],
    'level_100' => ['name' => 'Legend', 'stat' => 'level', 'target' => 100, 'money' => 2500000, 'crystals' => 150],
    'missions_10' => ['name' => 'Reliable', 'stat' => 'missions', 'target' => 10, 'money' => 5000, 'crystals' => 3],
    'missions_100' => ['name' => 'Professional', 'stat' => 'missions', 'target' => 100, 'money' => 100000, 'crystals' => 30],
    'bounties_1' => ['name' => 'Bounty Hunter', 'stat' => 'bounties', 'target' => 1, 'money' => 1000, 'crystals' => 1],
    'bounties_50' => ['name' => 'Manhunter', 'stat' => 'bounties', 'target' => 50, 'money' => 100000, 'crystals' => 25],
    'crafted_1' => ['name' => 'Tinkerer', 'stat' => 'crafted', 'target' => 1, 'money' => 500, 'crystals' => 1],
    'crafted_100' => ['name' => 'Master Craftsman', 'stat' => 'crafted', 'target' => 100, 'money' => 100000, 'crystals' => 25],
    // the new counters of engine v4
    'heists_1' => ['name' => 'Inside Job', 'stat' => 'heists', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'heist.php'],
    'heists_25' => ['name' => 'Safe Pair of Hands', 'stat' => 'heists', 'target' => 25, 'money' => 50000, 'crystals' => 15, 'page' => 'heist.php'],
    'heists_150' => ['name' => 'Nothing Left to Steal', 'stat' => 'heists', 'target' => 150, 'money' => 500000, 'crystals' => 60, 'page' => 'heist.php'],
    'heist_money_1m' => ['name' => 'The Million', 'stat' => 'heist_money', 'target' => 1000000, 'money' => 100000, 'crystals' => 20, 'page' => 'heist.php'],
    'bosses_1' => ['name' => 'Part of the Mob', 'stat' => 'bosses', 'target' => 1, 'money' => 2500, 'crystals' => 2, 'page' => 'wanted.php'],
    'bosses_10' => ['name' => 'Usual Suspect', 'stat' => 'bosses', 'target' => 10, 'money' => 40000, 'crystals' => 15, 'page' => 'wanted.php'],
    'bosses_50' => ['name' => 'Last Face They Saw', 'stat' => 'bosses', 'target' => 50, 'money' => 400000, 'crystals' => 60, 'page' => 'wanted.php'],
    'boss_damage_100k' => ['name' => 'Heavy Hand', 'stat' => 'boss_damage', 'target' => 100000, 'money' => 75000, 'crystals' => 15, 'page' => 'wanted.php'],
    'story_1' => ['name' => 'Off the Train', 'stat' => 'story', 'target' => 1, 'money' => 500, 'crystals' => 1, 'page' => 'story.php'],
    'story_10' => ['name' => 'The Whole of It', 'stat' => 'story', 'target' => 10, 'money' => 50000, 'crystals' => 20, 'page' => 'story.php'],
    'courses_1' => ['name' => 'Took Notes', 'stat' => 'courses', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'education.php'],
    'courses_10' => ['name' => 'Too Clever by Half', 'stat' => 'courses', 'target' => 10, 'money' => 75000, 'crystals' => 20, 'page' => 'education.php'],
    'trade_100k' => ['name' => 'Nothing to Declare', 'stat' => 'trade_profit', 'target' => 100000, 'money' => 15000, 'crystals' => 5, 'page' => 'trade.php'],
    'trade_5m' => ['name' => 'Owns the Docks', 'stat' => 'trade_profit', 'target' => 5000000, 'money' => 400000, 'crystals' => 50, 'page' => 'trade.php'],
    'barrels_5' => ['name' => 'Bathtub Vintage', 'stat' => 'barrels', 'target' => 5, 'money' => 4000, 'crystals' => 2, 'page' => 'still.php'],
    'barrels_100' => ['name' => 'House Reserve', 'stat' => 'barrels', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'page' => 'still.php'],
    'forecasts_5' => ['name' => 'Wet Finger', 'stat' => 'forecasts', 'target' => 5, 'money' => 2500, 'crystals' => 2, 'page' => 'weather.php'],
    'forecasts_60' => ['name' => 'Weather Eye', 'stat' => 'forecasts', 'target' => 60, 'money' => 60000, 'crystals' => 20, 'page' => 'weather.php'],
    'wonders_1' => ['name' => 'Went Out in It', 'stat' => 'wonders', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'weather.php'],
    'wonders_25' => ['name' => 'Storm Chaser', 'stat' => 'wonders', 'target' => 25, 'money' => 90000, 'crystals' => 25, 'page' => 'weather.php'],
    'errands_10' => ['name' => 'Somebody\'s Boss', 'stat' => 'errands', 'target' => 10, 'money' => 3000, 'crystals' => 2, 'page' => 'outfit.php'],
    'errands_300' => ['name' => 'Never Seen Doing It', 'stat' => 'errands', 'target' => 300, 'money' => 100000, 'crystals' => 25, 'page' => 'outfit.php'],
    'cars_5' => ['name' => 'Left It Running', 'stat' => 'cars_stolen', 'target' => 5, 'money' => 4000, 'crystals' => 2, 'page' => 'motors.php'],
    'cars_100' => ['name' => 'Every Make and Model', 'stat' => 'cars_stolen', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'page' => 'motors.php'],
    'races_5' => ['name' => 'Clean Pair of Heels', 'stat' => 'races_won', 'target' => 5, 'money' => 5000, 'crystals' => 3, 'page' => 'motors.php'],
    'races_100' => ['name' => 'No Brakes', 'stat' => 'races_won', 'target' => 100, 'money' => 150000, 'crystals' => 30, 'page' => 'motors.php'],
    'relics_5' => ['name' => 'Dirt Under the Nails', 'stat' => 'relics', 'target' => 5, 'money' => 3000, 'crystals' => 2, 'page' => 'under.php'],
    'relics_100' => ['name' => 'Curator', 'stat' => 'relics', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'page' => 'under.php'],
    'cases_1' => ['name' => 'Elementary', 'stat' => 'cases', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'cases.php'],
    'cases_30' => ['name' => 'Nobody Lies to You', 'stat' => 'cases', 'target' => 30, 'money' => 100000, 'crystals' => 25, 'page' => 'cases.php'],
    'votes_1' => ['name' => 'Upstanding Citizen', 'stat' => 'votes_cast', 'target' => 1, 'money' => 1000, 'crystals' => 1, 'page' => 'cityhall.php'],
    'landmarks_3' => ['name' => 'Seen the Sights', 'stat' => 'landmarks', 'target' => 3, 'money' => 2500, 'crystals' => 2, 'page' => 'landmark.php'],
    'landmarks_14' => ['name' => 'End of the Line', 'stat' => 'landmarks', 'target' => 14, 'money' => 100000, 'crystals' => 25, 'page' => 'landmark.php'],
    'votes_10' => ['name' => 'Kingmaker', 'stat' => 'votes_cast', 'target' => 10, 'money' => 25000, 'crystals' => 10, 'page' => 'cityhall.php'],
];

/** "Commit 100 successful crimes" and so on: what an achievement asks for, in words. */
function achievement_goal(array $a): string
{
    $n = number_format($a['target']);
    return match ($a['stat']) {
        'crimes' => "Commit {$n} successful crimes",
        'capers' => "Do {$n} crimes properly, to the end",
        'crime_money' => 'Make ' . money_formatter($a['target']) . ' from crimes',
        'gym' => "Train {$n} times in the gym",
        'fights_won' => $a['target'] === 1 ? 'Win a fight' : "Win {$n} fights",
        'shop_buy' => "Buy {$n} items from shops",
        'streak' => "Claim the daily reward {$n} days in a row",
        'level' => "Reach level {$n}",
        'missions' => "Complete {$n} missions",
        'bounties' => $a['target'] === 1 ? 'Collect a bounty' : "Collect {$n} bounties",
        'crafted' => $a['target'] === 1 ? 'Craft an item' : "Craft {$n} items",
        'heists' => $a['target'] === 1 ? 'Pull off a heist' : "Pull off {$n} heists",
        'heist_money' => 'Make ' . money_formatter($a['target']) . ' from heists',
        'bosses' => $a['target'] === 1 ? 'Help take down one of the Most Wanted' : "Help take down {$n} of the Most Wanted",
        'boss_damage' => "Do {$n} damage to the Most Wanted",
        'story' => $a['target'] === 1 ? 'Finish a chapter of the story' : "Finish {$n} chapters of the story",
        'courses' => $a['target'] === 1 ? 'Finish a course' : "Finish {$n} courses",
        'trade_profit' => 'Make ' . money_formatter($a['target']) . ' carrying goods',
        'barrels' => "Sell {$n} barrels",
        'errands' => "Have your outfit run {$n} errands",
        'cars_stolen' => "Steal {$n} cars",
        'races_won' => "Win {$n} street races",
        'relics' => "Bring up {$n} relics",
        'cases' => $a['target'] === 1 ? 'Crack a case' : "Crack {$n} cases",
        'votes_cast' => $a['target'] === 1 ? 'Vote in an election' : "Vote in {$n} elections",
        'landmarks' => "Use the landmarks of {$n} cities",
        default => MCC_PROGRESS[$a['stat']] . ": {$n}",
    };
}

/** The keys of the achievements a player has, with when: ['crimes_10' => unix time]. */
function achievements_earned(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `ach`, `earned` FROM `v3_achievements` WHERE `userid` = ?', [$userid]) as $r) {
        $out[$r['ach']] = (int)$r['earned'];
    }
    return $out;
}

/**
 * Award anything the player's total now qualifies for. Called whenever a counter moves. The row is the receipt:
 * its primary key means each achievement is awarded, and paid, once, whatever arrives at the same moment.
 */
function achievements_check(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    $due = [];
    foreach (MCC_ACHIEVEMENTS as $key => $a) {
        // only those this change could have reached: the total was below the target before, or close to it
        if ($a['stat'] === $stat && $total >= $a['target']) {
            $due[$key] = $a;
        }
    }
    if (!$due) {
        return;
    }
    $have = achievements_earned($userid);
    foreach (array_diff_key($due, $have) as $key => $a) {
        $won = $db->attempt(function () use ($db, $userid, $key, $a) {
            if ($db->exec('INSERT IGNORE INTO `v3_achievements` (`userid`, `ach`, `earned`, `told`) VALUES (?, ?, ?, 0)', [$userid, $key, time()]) !== 1) {
                return false;
            }
            if ($a['money'] > 0) {
                wallet_give($userid, 'money', $a['money']);
            }
            if ($a['crystals'] > 0) {
                wallet_give($userid, 'crystals', $a['crystals']);
            }
            event_add($userid, "Achievement unlocked: <b>" . e($a['name']) . '</b> (' . e(achievement_goal($a)) . '). Reward: ' . money_formatter($a['money'])
                . ($a['crystals'] ? " and {$a['crystals']} gold" : '') . ". <a href='achievements.php'>See your achievements</a>");
            return true;
        });
        $won ? moment_note($userid, 'medal', $key) : null;       // it is pinned on under the result (engine/mods/Moments.php)
    }
}

progress_listen('achievements_check');
