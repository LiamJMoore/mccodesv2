<?php
declare(strict_types=1);

/**
 * The medals, drawn. A medal is a ribbon in the colours of what it is for, a disc whose metal says how hard it was, and
 * a small picture struck into it. Nothing is stored: the drawing follows from the achievement's line in Achievements.php.
 *
 * To give a new counter its own shelf, add a line to MCC_MEDAL_SHELVES. A counter with no shelf goes on 'Odds and ends'.
 */
/** shelf => [what it says on the brass plate, the counters on it, ribbon (edge, middle)] */
const MCC_MEDAL_SHELVES = [
    'crime' => ['Crime', ['crimes', 'capers', 'crime_money', 'encounters', 'sittings', 'cons'], ['#6E1F24', '#D9CDB0']],
    'jobs' => ['Heists', ['heists', 'heist_money', 'jobs_beaten', 'jobs_drawn'], ['#22252B', '#E3B53A']],
    'fists' => ['Fighting', ['fights_won', 'bounties'], ['#8C2B26', '#17171A']],
    'wanted' => ['The hunt', ['bosses', 'boss_damage', 'hunts'], ['#D9CDB0', '#A3322C']],
    'gym' => ['The gym', ['gym'], ['#1F5B47', '#D9CDB0']],
    'rank' => ['Standing', ['level', 'story'], ['#3B2E6B', '#E3B53A']],
    'roads' => ['The road', ['landmarks', 'travel', 'runs', 'run_profit', 'roads', 'chases'], ['#1F5B6B', '#E9D9A8']],
    'habit' => ['Turning up', ['streak', 'missions'], ['#23486B', '#C9D6DE']],
    'motors' => ['Motors', ['cars_stolen', 'races_won'], ['#17171A', '#F1EDE2']],
    'trade' => ['Trade', ['trade_profit', 'barrels', 'errands', 'shop_buy'], ['#6B4A1F', '#E9D9A8']],
    'head' => ['Brains', ['courses', 'lessons', 'cases', 'crafted', 'relics', 'votes_cast'], ['#27555C', '#E0A070']],
    'sky' => ['Weather', ['forecasts', 'wonders'], ['#4A6B82', '#E6E2D6']],
    'friends' => ['Friends in need', ['phone_jobs', 'nights', 'sprung', 'relief'], ['#7A3B5C', '#E9D9A8']],
    'firms' => ['Business', ['firms', 'shifts', 'contracts', 'firm_tens', 'wells'], ['#2E4A2B', '#D9CDB0']],
    'tables' => ['A night out', ['pots', 'tourneys', 'horses_won', 'bouts', 'club_nights'], ['#5B1F4A', '#E3B53A']],
    'quiet' => ['For your eyes only', MCC_QUIET_COUNTERS, ['#17171A', '#5E5B55']],
];
const MCC_MEDAL_ICONS = ['crimes' => 'mask', 'crime_money' => 'bank', 'heists' => 'vault', 'heist_money' => 'gem', 'fights_won' => 'fist', 'bounties' => 'crosshair', 'bosses' => 'target', 'boss_damage' => 'swords', 'gym' => 'dumbbell',
    'level' => 'star', 'story' => 'book', 'streak' => 'clock', 'missions' => 'check', 'cars_stolen' => 'car', 'races_won' => 'flag', 'trade_profit' => 'crate', 'barrels' => 'barrel', 'errands' => 'users', 'shop_buy' => 'bag',
    'courses' => 'cap', 'cases' => 'eye', 'crafted' => 'hammer', 'relics' => 'pick', 'votes_cast' => 'hall', 'landmarks' => 'map',
    'capers' => 'check', 'encounters' => 'eye', 'cons' => 'chat', 'jobs_beaten' => 'key', 'jobs_drawn' => 'list', 'hunts' => 'ticket', 'travel' => 'plane', 'runs' => 'cart', 'run_profit' => 'chart', 'chases' => 'car',
    'forecasts' => 'compass', 'wonders' => 'storm', 'phone_jobs' => 'phone', 'nights' => 'shield', 'sprung' => 'lock', 'firms' => 'briefcase', 'shifts' => 'clock', 'contracts' => 'check', 'firm_tens' => 'trophy', 'wells' => 'barrel',
    'pots' => 'cards', 'tourneys' => 'trophy', 'horses_won' => 'flag', 'bouts' => 'bell', 'club_nights' => 'moon', 'prowls' => 'moon', 'unmasked' => 'user', 'secrets' => 'lamp',
    'roads' => 'crate', 'sittings' => 'cards', 'lessons' => 'book', 'insides' => 'briefcase', 'inside_jobs' => 'vault', 'relief' => 'heart'];
/** metal => [its name, face, edge, the mark struck in it] */
const MCC_MEDAL_METALS = [['Bronze', '#B5753F', '#7C4A22', '#3A1F0B'], ['Silver', '#B9BEC4', '#7C828A', '#2B2F35'], ['Gold', '#E3B53A', '#A67A17', '#3B2904'], ['Black', '#2B2B31', '#E3B53A', '#F2CF6B']];

/** The metal of each achievement: by its place among those for the same counter, so the last of a long line is black. */
function medal_metals(): array
{
    static $out = null;
    if ($out === null) {
        $line = [];
        foreach (MCC_ACHIEVEMENTS as $key => $a) {
            $line[$a['stat']][] = $key;
        }
        $by = [1 => [1], [0, 2], [0, 1, 2], [0, 1, 2, 3], [0, 0, 1, 2, 3]];
        foreach ($line as $keys) {
            foreach ($keys as $i => $key) {
                $out[$key] = $by[min(5, count($keys))][min($i, 4)] ?? 3;
            }
        }
    }
    return $out;
}

/** Which shelf a counter's medals stand on. */
function medal_shelf(string $stat): string
{
    foreach (MCC_MEDAL_SHELVES as $k => $s) {
        if (in_array($stat, $s[1], true)) {
            return $k;
        }
    }
    return 'odds';
}

/** One medal, or, not yet earned, the space on the cloth where it will hang. */
function medal_svg(string $key, bool $have = true, int $size = 84): string
{
    $a = MCC_ACHIEVEMENTS[$key];
    $metal = medal_metals()[$key];
    [, $face, $edge, $mark] = MCC_MEDAL_METALS[$metal];
    [$side, $mid] = MCC_MEDAL_SHELVES[medal_shelf($a['stat'])][2] ?? ['#3B3A3C', '#A39E92'];
    $icon = MCC_ICONS[MCC_MEDAL_ICONS[$a['stat']] ?? 'star'];
    // a scalloped rim for silver, a star behind gold, rays for black; bronze is a plain coin
    $rim = '';
    if ($metal > 0) {
        [$points, $out, $in] = [1 => [24, 31, 28.5], [12, 31, 25], [32, 31, 25.5]][$metal];
        for ($i = 0; $i < 2 * $points; $i++) {
            $r = $i % 2 ? $in : $out;
            $rim .= ($i ? 'L' : 'M') . round(40 + $r * sin($i * M_PI / $points), 1) . ' ' . round(72 - $r * cos($i * M_PI / $points), 1);
        }
        $rim = "<path d='{$rim}z' fill='" . ($have ? $edge : 'none') . "'" . ($have ? '' : " stroke='currentColor' stroke-width='1.5'") . '/>';
    }
    $h = (int)round($size * 1.3);
    if (!$have) {
        return "<svg class='medal off' viewBox='0 0 80 104' width='{$size}' height='{$h}' aria-hidden='true' fill='none' stroke='currentColor' stroke-width='1.5'><path d='M24 2h32v28L46 42H34L24 30z' stroke-dasharray='4 4'/>"
            . ($rim !== '' ? $rim : "<circle cx='40' cy='72' r='29'/>") . "<g transform='translate(25.6 57.6) scale(1.2)' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'><path d='{$icon}'/></g></svg>";
    }
    return "<svg class='medal' viewBox='0 0 80 104' width='{$size}' height='{$h}' aria-hidden='true'><path d='M24 2h32v28L46 42H34L24 30z' fill='{$side}'/><path d='M32 2h16v40H34l-2 -2.400z' fill='{$mid}'/><path d='M38.5 2h3v40h-3z' fill='{$side}'/>"
        . "<path d='M24 2h32v4H24z' fill='#000' opacity='.3'/><path d='M35 42h10v5H35z' fill='{$edge}'/>{$rim}<circle cx='40' cy='72' r='" . ($metal > 0 ? 25 : 29) . "' fill='{$edge}'/><circle cx='40' cy='72' r='" . ($metal > 0 ? 22.5 : 26) . "' fill='{$face}'/>"
        . "<path d='M" . ($metal > 0 ? '21 72a19 19 0 0 1 19 -19' : '18 72a22 22 0 0 1 22 -22') . "' fill='none' stroke='#fff' stroke-width='2' opacity='.35' stroke-linecap='round'/>"
        . "<g transform='translate(25.6 57.6) scale(1.2)' fill='none' stroke='{$mark}' stroke-width='2.1' stroke-linecap='round' stroke-linejoin='round'><path d='{$icon}'/></g></svg>";
}

/** The medals worth showing: every one the player has, and those that can be earned in this copy of the game, a hidden one only when it has been begun. shelf => [key, ...] */
function medal_case(array $earned, array $totals = []): array
{
    $out = array_fill_keys([...array_keys(MCC_MEDAL_SHELVES), 'odds'], []);
    foreach (MCC_ACHIEVEMENTS as $key => $a) {
        if (isset($earned[$key]) || ((empty($a['hidden']) || ($totals[$a['stat']] ?? 0) > 0) && (!isset($a['page']) || is_file(dirname(__DIR__, 2) . '/' . $a['page'])))) {
            $out[medal_shelf($a['stat'])][] = $key;
        }
    }
    return array_filter($out);
}

/** The level at which somebody can begin to move a counter: 1 unless the part of the game it belongs to says otherwise. */
function counter_level(string $stat): int
{
    return ['prowls' => MCC_PROWL_LEVEL, 'hunts' => MCC_HUNT_LEVEL, 'roads' => MCC_CONVOY_LEVEL, 'sprung' => MCC_SPRING_LEVEL, 'sittings' => MCC_CON_LEVEL, 'cons' => MCC_CON_LEVEL, 'inside_jobs' => MCC_INSIDER_BIG['level']][$stat] ?? 1;
}

/** The medal somebody has chosen to be known by: its key, '' for their rarest, or 'none' (engine/mods/Showcase.php). */
function medal_worn(int $userid): string
{
    global $db;
    return (string)$db->value('SELECT `title` FROM `v4_showcase` WHERE `userid` = ?', [$userid], '');
}

/** Be known by a medal, and leave the rest of the profile as it is. Null when it is done, or why not. */
function medal_wear(int $userid, string $key): ?string
{
    global $db;
    if (!isset(achievements_public(achievements_earned($userid))[$key])) {
        return 'That is not a medal you can show people.';
    }
    $db->run('INSERT INTO `v4_showcase` (`userid`, `title`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `title` = VALUES(`title`)', [$userid, $key]);
    return null;
}

/** Whether a counter can move in this copy of the game: the page it comes from is installed. */
function counter_here(string $stat): bool
{
    foreach (MCC_ACHIEVEMENTS as $a) {
        if ($a['stat'] === $stat && isset($a['page'])) {
            return is_file(dirname(__DIR__, 2) . '/' . $a['page']);
        }
    }
    return $stat !== 'chat';
}
