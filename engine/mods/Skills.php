<?php
declare(strict_types=1);

/**
 * The skill tree. Every level is worth one point, and players from before v4 have a point for each level they hold.
 * Points buy ranks in three lines: Shadow, Muscle and Money. What a rank does is a bonus handed to engine/Bonus.php,
 * so the pages that pay out never mention skills.
 *
 * As with merits, nothing is kept as a balance: points to spend are the player's level less the ranks they own, so
 * the two cannot drift apart.
 *
 * Balance: a whole line comes to between a quarter and a half of the caps in engine/Bonus.php, which leaves room for
 * mastery and events on top. A line costs 19 points, so level 19 completes one and level 57 the lot: until then
 * choosing one thing means not having another. What stands at the end of a line, and what points buy after that, is in Ability.php.
 */
const MCC_SKILL_RESET_STEP = 10;           // crystals: the first reset is free, then 10, 20, 30...
const MCC_SKILL_RESET_CAP = 50;            // ...and never more than this
const MCC_SKILL_LINES = [
    'shadow' => ['name' => 'Shadow', 'icon' => 'mask', 'text' => 'In, out, and home by one.'],
    'muscle' => ['name' => 'Muscle', 'icon' => 'fist', 'text' => 'Hit harder. Get up sooner.'],
    'money' => ['name' => 'Money', 'icon' => 'bank', 'text' => 'The same work, better paid.'],
];
/**
 * key => name, line, where it stands on the line's map ('at' => [percent across, row]), most ranks, what it needs
 * (skill => ranks) and what ONE rank gives (a kind from MCC_BONUS_KINDS => how much). Never change a key once live.
 */
const MCC_SKILLS = [
    'fingers' => ['line' => 'shadow', 'name' => 'Light Fingers', 'icon' => 'mask', 'at' => [50, 0], 'ranks' => 3, 'needs' => [], 'gives' => ['crime_success' => 1], 'text' => 'Practise on coats hung on a bell. When the bell stops ringing, try a street.'],
    'shoes' => ['line' => 'shadow', 'name' => 'Soft Shoes', 'icon' => 'bars', 'at' => [24, 1], 'ranks' => 3, 'needs' => ['fingers' => 1], 'gives' => ['jail_time' => 6], 'text' => 'Rubber soles, no change in your pockets, and a poor memory for names.'],
    'eye' => ['line' => 'shadow', 'name' => 'Patient Eye', 'icon' => 'target', 'at' => [76, 1], 'ranks' => 3, 'needs' => ['fingers' => 2], 'gives' => ['crime_success' => 1], 'text' => 'Watch a door for an hour and it will tell you everything.'],
    'lawyer' => ['line' => 'shadow', 'name' => 'A Good Lawyer', 'icon' => 'briefcase', 'at' => [24, 2], 'ranks' => 3, 'needs' => ['shoes' => 2], 'gives' => ['jail_time' => 4], 'text' => 'He has never lost a case. He has mislaid several.'],
    'blueprints' => ['line' => 'shadow', 'name' => 'Blueprints', 'icon' => 'map', 'at' => [76, 2], 'ranks' => 3, 'needs' => ['eye' => 1], 'gives' => ['heist_success' => 2], 'text' => 'Somebody drew the building. Somebody can be talked into drawing it again.'],
    'inside' => ['line' => 'shadow', 'name' => 'Inside Job', 'icon' => 'key', 'at' => [76, 3], 'ranks' => 3, 'needs' => ['blueprints' => 2], 'gives' => ['heist_pay' => 8], 'text' => 'The night porter knows which vault is worth the drilling.'],
    'ghost' => ['line' => 'shadow', 'name' => 'Ghost', 'icon' => 'star', 'at' => [50, 4], 'ranks' => 1, 'needs' => ['lawyer' => 1, 'inside' => 1], 'gives' => ['crime_success' => 2, 'heist_success' => 2, 'heist_pay' => 6], 'text' => 'Nobody saw you. Several people will swear to it.'],

    'road' => ['line' => 'muscle', 'name' => 'Road Work', 'icon' => 'dumbbell', 'at' => [50, 0], 'ranks' => 3, 'needs' => [], 'gives' => ['gym_gain' => 4], 'text' => 'Five miles before breakfast. No breakfast.'],
    'skin' => ['line' => 'muscle', 'name' => 'Thick Skin', 'icon' => 'shield', 'at' => [24, 1], 'ranks' => 3, 'needs' => ['road' => 1], 'gives' => ['fight_guard' => 3], 'text' => 'You stop flinching first. The rest follows.'],
    'hands' => ['line' => 'muscle', 'name' => 'Heavy Hands', 'icon' => 'fist', 'at' => [76, 1], 'ranks' => 3, 'needs' => ['road' => 1], 'gives' => ['fight_damage' => 3], 'text' => 'Hit through the man, not at him.'],
    'mend' => ['line' => 'muscle', 'name' => 'Quick to Mend', 'icon' => 'cross', 'at' => [24, 2], 'ranks' => 3, 'needs' => ['skin' => 1], 'gives' => ['hospital_time' => 8], 'text' => 'The nurses stopped learning your name. You are never in long enough.'],
    'wind' => ['line' => 'muscle', 'name' => 'Second Wind', 'icon' => 'bolt', 'at' => [50, 3], 'ranks' => 3, 'needs' => ['road' => 3], 'gives' => ['gym_gain' => 4], 'text' => 'There is another half hour behind the one you thought was the last.'],
    'dirty' => ['line' => 'muscle', 'name' => 'Dirty Tricks', 'icon' => 'swords', 'at' => [76, 2], 'ranks' => 3, 'needs' => ['hands' => 2], 'gives' => ['fight_damage' => 1], 'text' => 'Sand, thumbs, a chair. The rules were written by somebody taller.'],
    'standing' => ['line' => 'muscle', 'name' => 'Last One Standing', 'icon' => 'trophy', 'at' => [50, 4], 'ranks' => 1, 'needs' => ['mend' => 1, 'dirty' => 1], 'gives' => ['fight_damage' => 3, 'fight_guard' => 3, 'hospital_time' => 4], 'text' => 'They count to ten for other people.'],

    'clock' => ['line' => 'money', 'name' => 'Clock In', 'icon' => 'clock', 'at' => [50, 0], 'ranks' => 3, 'needs' => [], 'gives' => ['job_pay' => 5], 'text' => 'Arrive early once and they will believe it forever.'],
    'study' => ['line' => 'money', 'name' => 'Quick Study', 'icon' => 'cap', 'at' => [24, 1], 'ranks' => 3, 'needs' => ['clock' => 1], 'gives' => ['exp_gain' => 4], 'text' => 'You only make a mistake twice.'],
    'fence' => ['line' => 'money', 'name' => 'A Better Fence', 'icon' => 'crate', 'at' => [76, 1], 'ranks' => 3, 'needs' => ['clock' => 1], 'gives' => ['crime_pay' => 5], 'text' => 'This one weighs it in front of you.'],
    'ladder' => ['line' => 'money', 'name' => 'Up the Ladder', 'icon' => 'chart', 'at' => [24, 2], 'ranks' => 3, 'needs' => ['study' => 1], 'gives' => ['job_pay' => 3], 'text' => 'Know where the last manager put the bodies. Mention it at review.'],
    'pockets' => ['line' => 'money', 'name' => 'Turn Out the Pockets', 'icon' => 'bag', 'at' => [76, 2], 'ranks' => 3, 'needs' => ['fence' => 1], 'gives' => ['mug_pay' => 6], 'text' => 'Hatband, left shoe, inside the watch. In that order.'],
    'books' => ['line' => 'money', 'name' => 'Two Sets of Books', 'icon' => 'book', 'at' => [24, 3], 'ranks' => 3, 'needs' => ['ladder' => 1], 'gives' => ['exp_gain' => 4], 'text' => 'One for the taxman. One you learn from.'],
    'house' => ['line' => 'money', 'name' => 'The House Wins', 'icon' => 'vault', 'at' => [50, 4], 'ranks' => 1, 'needs' => ['books' => 1, 'pockets' => 2], 'gives' => ['crime_pay' => 10, 'mug_pay' => 6, 'exp_gain' => 6], 'text' => 'Everybody in this town works for somebody. Lately, for you.'],
];
/** What each bonus is called on the page: [before the figure, after it]. */
const MCC_SKILL_WORDS = [
    'crime_success' => ['+', ' points on the chance of any crime'], 'crime_pay' => ['+', '% cash from crimes'], 'exp_gain' => ['+', '% experience'], 'gym_gain' => ['+', '% gym gains'], 'job_pay' => ['+', '% wages'],
    'heist_pay' => ['+', '% from heists'], 'heist_success' => ['+', ' points on the chance of a heist'], 'fight_damage' => ['+', '% damage in fights'], 'fight_guard' => ['+', '% guard in fights'],
    'mug_pay' => ['+', '% from muggings'], 'jail_time' => ['&minus;', '% time in jail'], 'hospital_time' => ['&minus;', '% time in hospital'],
];
/** Bonuses worked out in this request: [player id => [kind => percent]]. Emptied for a player when their ranks change. */
$GLOBALS['mcc_skill_cache'] ??= [];

/** ['fingers' => 2, ...]: the ranks a player owns. */
function skill_ranks(int $userid): array
{
    global $db;
    return skill_known($db->all('SELECT `skill`, `ranks` FROM `v4_skills` WHERE `userid` = ?', [$userid]));
}

/** Rows of a skill and its ranks, as far as the game still has them. */
function skill_known(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        if (isset(MCC_SKILLS[$r['skill']]) && (int)$r['ranks'] > 0) {
            $out[$r['skill']] = min(MCC_SKILLS[$r['skill']]['ranks'], (int)$r['ranks']);
        }
    }
    return $out;
}

/** What a set of ranks adds up to: ['crime_success' => 5, ...]. */
function skill_sum(array $ranks): array
{
    $sum = [];
    foreach ($ranks as $key => $n) {
        foreach (MCC_SKILLS[$key]['gives'] ?? [] as $kind => $per) {
            $sum[$kind] = ($sum[$kind] ?? 0) + $per * $n;
        }
    }
    return $sum;
}

/** The provider for engine/Bonus.php. outfit_beside() asks, together with what else a player's bonuses are made of. */
function skill_bonus(int $userid, string $kind): int
{
    $kept = &$GLOBALS['mcc_skill_cache'];
    $kept[$userid] ??= skill_sum(skill_known(array_map(fn (string $x): array => array_combine(['skill', 'ranks'], explode(':', $x)), array_filter(explode(',', (string)outfit_beside($userid)['skills'])))));
    return $kept[$userid][$kind] ?? 0;
}

/** The first thing standing between a player and the next rank, in words, or null if nothing is. */
function skill_blocked(string $key, array $ranks, int $points): ?string
{
    $s = MCC_SKILLS[$key];
    if (($ranks[$key] ?? 0) >= $s['ranks']) {
        return 'You have every rank of this.';
    }
    foreach ($s['needs'] as $need => $n) {
        if (($ranks[$need] ?? 0) < $n) {
            return 'Needs ' . MCC_SKILLS[$need]['name'] . ' at rank ' . $n . '.';
        }
    }
    return $points < 1 ? 'You have no points. The next level brings one.' : null;
}

/** Buy one rank. Null when bought, or why not. */
function skill_buy(int $userid, string $key): ?string
{
    global $db;
    if (!isset(MCC_SKILLS[$key])) {
        return 'There is no such skill.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $key, &$why) {
        // the player's own row is the lock: requests that arrive together are answered one after another, each
        // seeing the ranks the last one bought
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $ranks = skill_ranks($userid);
        $why = skill_blocked($key, $ranks, $level - skill_spent(ability_rows($userid)));
        if ($why !== null) {
            return false;
        }
        $db->exec('INSERT INTO `v4_skills` (`userid`, `skill`, `ranks`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `ranks` = `ranks` + 1', [$userid, $key]);
        return true;
    });
    unset($GLOBALS['mcc_skill_cache'][$userid], $GLOBALS['mcc_beside'][$userid]);
    return $why;
}

/** What the next reset costs a player who has already had $resets: 0, 10, 20... gold. */
function skill_reset_price(int $resets): int
{
    return min(MCC_SKILL_RESET_CAP, MCC_SKILL_RESET_STEP * $resets);
}

function skill_resets(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT `resets` FROM `v4_skill_resets` WHERE `userid` = ?', [$userid], 0);
}

/** Hand every point back. $price is what the page showed: if the price has moved since, nothing happens. Null when done, or why not. */
function skill_reset(int $userid, int $price): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $price, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if (!skill_ranks($userid)) {
            $why = 'You have no ranks to give back.';
        } elseif (skill_reset_price(skill_resets($userid)) !== $price) {
            $why = 'The price has changed since you opened the page. Look again.';
        } elseif (!wallet_take($userid, 'crystals', $price)) {
            $why = 'You need ' . $price . ' gold.';
        }
        if ($why !== null) {
            return false;
        }
        $db->exec('DELETE FROM `v4_skills` WHERE `userid` = ?', [$userid]);
        $db->exec('INSERT INTO `v4_skill_resets` (`userid`, `resets`) VALUES (?, 1) ON DUPLICATE KEY UPDATE `resets` = `resets` + 1', [$userid]);
        return true;
    });
    unset($GLOBALS['mcc_skill_cache'][$userid], $GLOBALS['mcc_beside'][$userid]);
    return $why;
}

/** What $n ranks of a skill give, in words and exact figures. */
function skill_words(string $key, int $n): string
{
    $out = [];
    foreach (MCC_SKILLS[$key]['gives'] as $kind => $per) {
        [$sign, $rest] = MCC_SKILL_WORDS[$kind];
        $out[] = '<b>' . $sign . $per * $n . (str_starts_with($rest, '%') ? '%</b>' . substr($rest, 1) : '</b>' . $rest);
    }
    return implode('<br />', $out);
}

bonus_provide('skill_bonus', 'Your skills', 'skills.php');
