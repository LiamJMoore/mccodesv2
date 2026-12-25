<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the Battle Tent, where the game's own fighters take on all comers. Each pays its prize the first
 * time a player beats it (fight_win() in engine/Combat.php does the paying). They have habits, and every week some of those
 * already beaten ask for a return match: engine/mods/Tent.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const MCC_TENT_SHOWN = 8;
$bots = $db->all('SELECT `cb`.`cb_npcid` AS `id`, MAX(`cb`.`cb_money`) AS `prize`, COALESCE(MAX(`b`.`beaten`), 0) AS `beaten`, COALESCE(MAX(`b`.`mine`), 0) AS `mine`, MAX(`h`.`habit`) AS `habit`, MAX(`r`.`won`) AS `won`, MAX(`r`.`state`) AS `state`, MAX(`r`.`paid`) AS `paid`, ' . MCC_ECHOES_RING . '
                  FROM `challengebots` AS `cb` LEFT JOIN `v4_tent_habits` AS `h` ON `h`.`npcid` = `cb`.`cb_npcid` LEFT JOIN (' . MCC_TENT_BOOK . ') AS `r` ON `r`.`npcid` = `cb`.`cb_npcid`
                  LEFT JOIN (SELECT `npcid`, COUNT(*) AS `beaten`, SUM(`userid` = ?) AS `mine` FROM `challengesbeaten` GROUP BY `npcid`) AS `b` ON `b`.`npcid` = `cb`.`cb_npcid`
                  INNER JOIN `users` AS `u` ON `u`.`userid` = `cb`.`cb_npcid` GROUP BY `cb`.`cb_npcid`, `u`.`level` ORDER BY `u`.`level`, `prize`, `id`', [$userid, $userid, ...tent_book_for($userid), $userid]);
$past = $bots ? echoes_ring($bots[0]) : [];
$house = array_values(array_diff(array_map('intval', array_column($bots, 'id')), [$userid]));
$who = fight_fighters([$userid, ...$house], false, $house);          // the house's own fighters own nothing that could help them, so nobody asks
$me = $who[$userid];
$bots = array_values(array_filter($bots, fn ($b) => isset($who[(int)$b['id']])));
if (!$bots) {
    page_stop('The tent is empty', "No fighters have signed up. Come back another day, or see <a href='targets.php#near'>who is in reach</a> outside.", 'swords', 'explore.php', 'Explore');
}
// those in this city first, then nearest to the player's own level; those already beaten last. For a first fight the weakest stands at the front
$first = array_sum(array_column($bots, 'mine')) === 0;
$gap = fn (array $b): int => $first ? (int)$who[(int)$b['id']]['level'] : abs((int)$who[(int)$b['id']]['level'] - (int)$ir['level']);
usort($bots, fn ($a, $b) => [(int)$a['mine'] > 0, (int)$who[(int)$a['id']]['location'] !== (int)$ir['location'], $gap($a)] <=> [(int)$b['mine'] > 0, (int)$who[(int)$b['id']]['location'] !== (int)$ir['location'], $gap($b)]);
$won = array_filter($bots, fn ($b) => (int)$b['mine'] > 0);
$city = fn (array $b): int => (int)$who[(int)$b['id']]['location'];
$asked = tent_returns($userid, (int)$ir['level'], array_column(array_filter($bots, fn (array $b): bool => $b['state'] !== null), null, 'id'), array_combine(array_column($won, 'id'), array_map($city, $won)), (int)$ir['location']);
$left = array_sum(array_column($bots, 'prize')) - array_sum(array_column($won, 'prize'));
echo "<h3>Battle Tent</h3><p class='lede'>House fighters, no questions asked. Beat one for the first time and the tent pays the prize. Everybody in here has a habit, and beating them is how you learn it. For somebody outside, see <a href='targets.php#near'>who is in reach</a>.</p>
<dl class='facts'><div><dt>Beaten by you</dt><dd>" . count($won) . ' of ' . count($bots) . '</dd></div><div><dt>Prizes still to win</dt><dd>' . money_formatter($left) . '</dd></div><div><dt>A fight costs</dt><dd>' . number_format(fight_cost($me)) . ' energy</dd></div></dl>';
echo echoes('ring', $userid, $past);
if ($asked) {
    $prize = money_formatter(tent_prize((int)$ir['level']));
    $cards = '';
    foreach ($bots as $b) {
        $id = (int)$b['id'];
        $r = $asked[$id] ?? null;
        if ($r === null) {
            continue;
        }
        $bot = $who[$id];
        $habit = MCC_TENT_HABITS[tent_habit($id, (string)$bot['username'], $b['habit'])];
        $why = tent_state($me, ['hospital' => 0, 'jail' => 0, 'hp' => 5] + $bot);
        $cards .= "<li class='rm-{$r['state']}'>" . art_face_img($id, 64) . '<div><h5>' . e($bot['username']) . "</h5><p>{$habit['name']}. {$habit['answer']}</p></div><div class='rm-go'>" . match ($r['state']) {
            'won' => "<b class='t-good'>" . ui_icon('check', 18) . ' Won</b><small>' . money_formatter((int)$r['paid']) . ' paid</small>',
            'lost' => "<b>Theirs</b><small>Until another week</small>",
            'on' => "<a class='btn' href='attack.php?ID={$id}'>Back to it</a>",
            default => $why !== null ? "<span class='tag'>{$why}</span>" : "<a class='btn ghost' href='attack.php?ID={$id}&amp;again=1'>Give them one</a>",
        } . '</div></li>';
    }
    $n = count($asked);
    echo "<section class='returns'><header><h4>" . ($n === 1 ? 'One of them wants' : ucfirst([2 => 'two', 3 => 'three'][$n] ?? (string)$n) . ' of them want') . " another go</h4><p>They have trained for you: whatever your level, they come in a shade better than you are. {$prize} for each one you win, one go at each, and they stop asking on Monday.</p></header><ul>{$cards}</ul></section>";
}
$next = true;                  // the first one standing gets the gold button; the rest can be challenged too
$bill = [];
foreach ($bots as $b) {
    $id = (int)$b['id'];
    $bot = $who[$id];
    $beaten = (int)$b['mine'] > 0;
    $why = tent_state($me, $bot);
    [$words, $tone] = fight_read($me['kit'], $bot['kit'], max(1, (int)$me['hp']), $bot['kit']['max']);
    $times = (int)$b['beaten'];
    $habit = MCC_TENT_HABITS[tent_habit($id, (string)$bot['username'], $b['habit'])];
    $mark = (int)$b['won'];
    $bill[] = "<li class='" . ($beaten ? 'beaten' : 'standing') . "'><a class='bot-face' href='viewuser.php?u={$id}'>" . art_face_img($id, 84) . "</a>
<div class='bot-who'><h4>" . e($bot['username']) . ($mark > 0 ? " <span class='marks' title='Return matches won'>" . str_repeat('<i></i>', min(5, $mark)) . "<span>{$mark} return " . ($mark === 1 ? 'match' : 'matches') . ' won</span></span>' : '') . '</h4><p>Level ' . (int)$bot['level'] . ', ' . e(city_name((int)$bot['location'])) . '. Fights with ' . implode(' and ', array_map(fn ($s) => $s === 'fists' ? 'bare fists' : fight_weapon($bot['kit'], $s), array_keys($bot['kit']['weapons'])))
        . ".</p><p><b class='t-{$tone}'>{$words}.</b> " . ($times === 0 ? 'Nobody has beaten them yet.' : 'Beaten by ' . number_format($times) . ' player' . ($times === 1 ? '' : 's') . '.') . "</p><p class='habit'>" . ($beaten ? ui_icon($habit['icon'], 18) . " <b>{$habit['name']}.</b> {$habit['answer']}" : ui_icon('help', 18) . " {$habit['rumour']}") . "</p></div>
<div class='bot-prize'><small>" . ($beaten ? 'You won' : 'Prize') . '</small><b>' . money_formatter((int)$b['prize']) . '</b></div>
<div class="bot-go">' . ($why !== null ? "<span class='tag" . ($beaten ? '' : ' bad') . "'>{$why}</span>" : "<a class='btn" . ($beaten || !$next ? ' ghost' : '') . "' href='attack.php?ID={$id}'>" . ($beaten ? 'Fight again' : 'Challenge') . '</a>')
        . ($beaten ? "<span class='done'>" . ui_icon('check', 16) . ' Beaten</span>' : '') . '</div></li>';
    $next = $next && ($beaten || $why !== null);
}
echo "<ol class='bill'>" . implode('', array_slice($bill, 0, MCC_TENT_SHOWN)) . '</ol>';
if (count($bill) > MCC_TENT_SHOWN) {
    echo "<details class='rest'><summary>The other " . (count($bill) - MCC_TENT_SHOWN) . " fighters</summary><ol class='bill'>" . implode('', array_slice($bill, MCC_TENT_SHOWN)) . '</ol></details>';
}
$h->endpage();

/** Why a fighter cannot be taken on right now, in a word or two, or null. Travel and energy are said on the fight's own page. */
function tent_state(array $me, array $bot): ?string
{
    return match (true) {
        (int)$me['hospital'] > 0 => 'You are in hospital',
        (int)$me['jail'] > 0 => 'You are in jail',
        (int)$bot['hospital'] > 0 => "In hospital for {$bot['hospital']} min",
        (int)$bot['jail'] > 0 => "In jail for {$bot['jail']} min",
        (int)$bot['hp'] < 5 => 'Out cold',
        (int)$bot['location'] !== (int)$me['location'] => 'In ' . e(city_name((int)$bot['location'])),
        default => null,
    };
}
