<?php
declare(strict_types=1);

/**
 * The guide: short pages by topic (the words are in engine/guide/topics.php), and the first hour, a checklist for new
 * players that ticks itself off.
 *
 * A step of the first hour is a counter from engine/Progress.php and how far it has to get, so nothing has to report to
 * this file. Steps pay when the player presses Collect. Each payment has a row of its own in v4_guide as its receipt, so
 * it is made once. The story (engine/mods/Story.php) is a separate thing and pays separately.
 *
 * To add a step, add a line. Never change a key once live.
 */
const MCC_GUIDE_STEPS = [
    'crime' => ['stat' => 'crimes', 'need' => 3, 'pay' => 250, 'text' => 'Get away with three crimes', 'why' => 'Start at the top of the list. The easy ones come off.', 'href' => 'criminal.php', 'icon' => 'mask'],
    'gym' => ['stat' => 'gym', 'need' => 10, 'pay' => 250, 'text' => 'Train ten times in the gym', 'why' => 'Any stat. Strength hits harder, agility lands more, guard hurts less.', 'href' => 'gym.php', 'icon' => 'dumbbell'],
    'shop' => ['stat' => 'shop_buy', 'need' => 1, 'pay' => 250, 'text' => 'Buy something in a shop', 'why' => 'A weapon, for choice. Then put it on in your inventory.', 'href' => 'shops.php', 'icon' => 'bag'],
    'daily' => ['stat' => 'daily', 'need' => 1, 'pay' => 250, 'text' => 'Take the day&#39;s envelope', 'why' => 'It gets fatter every day in a row you come.', 'href' => 'daily.php', 'icon' => 'gift'],
    'fight' => ['stat' => 'fights_won', 'need' => 1, 'pay' => 500, 'text' => 'Win a fight', 'why' => 'The regulars in the battle tent are there to be hit.', 'href' => 'battletent.php', 'icon' => 'fist'],
    'mission' => ['stat' => 'missions', 'need' => 1, 'pay' => 500, 'text' => 'Finish a mission', 'why' => 'Three a day, picked for what you can do.', 'href' => 'missions.php', 'icon' => 'target'],
    'story' => ['stat' => 'story', 'need' => 1, 'pay' => 500, 'text' => 'Finish the first chapter of the story', 'why' => 'Somebody met your train. Find out why.', 'href' => 'story.php', 'icon' => 'book'],
    'level' => ['stat' => 'level', 'need' => 3, 'pay' => 500, 'text' => 'Reach level 3', 'why' => 'Crimes and fights do it. Each level is a bigger bar of everything, and a skill point.', 'href' => 'skills.php', 'icon' => 'star'],
];
const MCC_GUIDE_CRYSTALS = 5;             // for the whole list
const MCC_GUIDE_LEVEL = 10;               // above this the card is not shown on the home page

/** Every topic in the guide whose page this game has: key => ['title', 'icon', 'group', 'text', 'go']. */
function guide_topics(): array
{
    static $all = null;
    $all ??= require dirname(__DIR__) . '/guide/topics.php';
    return array_filter($all, fn (array $t): bool => !isset($t['page']) || is_file(dirname(__DIR__, 2) . '/' . $t['page']));
}

/** Where a player is in the first hour: ['steps' => [key => [..., 'have', 'done', 'paid']], 'hidden' => , 'finished' => , 'due' => money to collect]. */
function guide_status(array $ir): array
{
    global $db;
    $id = (int)$ir['userid'];
    // the counters and the steps in one query, and the counters left where story_home() finds them: the home page is a busy one
    $counters = array_fill_keys(array_keys(MCC_PROGRESS), 0);
    $rows = [];
    foreach ($db->all('SELECT 0 AS `guide`, `stat`, `amount` FROM `v3_progress` WHERE `userid` = ? UNION ALL SELECT 1, `step`, `at` FROM `v4_guide` WHERE `userid` = ?', [$id, $id]) as $r) {
        if ((int)$r['guide'] === 1) {
            $rows[$r['stat']] = true;
        } else {
            $counters[$r['stat']] = (int)$r['amount'];
        }
    }
    once('progress_home', fn (): array => $counters);
    $out = ['steps' => [], 'hidden' => isset($rows['hidden']), 'finished' => isset($rows['all']), 'due' => 0];
    if ($out['finished']) {
        return $out;
    }
    $counters['level'] = max($counters['level'] ?? 0, (int)$ir['level']);
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        $have = min($s['need'], (int)($counters[$s['stat']] ?? 0));
        $s += ['have' => $have, 'done' => isset($rows[$key]) || $have >= $s['need'], 'paid' => isset($rows[$key])];
        $out['steps'][$key] = $s;
        $out['due'] += $s['done'] && !$s['paid'] ? $s['pay'] : 0;
    }
    return $out;
}

/** Pay for every step that is done and not yet paid, and the crystals with the last. ['money' => , 'crystals' => ]. */
function guide_collect(array $ir): array
{
    global $db;
    $id = (int)$ir['userid'];
    $got = ['money' => 0, 'crystals' => 0];
    foreach (guide_status($ir)['steps'] as $key => $s) {
        if (!$s['done'] || $s['paid']) {
            continue;
        }
        $paid = $db->attempt(function () use ($db, $id, $key, $s) {
            // the row is the receipt: it goes in once, however many requests arrive together
            if ($db->exec('INSERT IGNORE INTO `v4_guide` (`userid`, `step`, `at`) VALUES (?, ?, ?)', [$id, $key, time()]) !== 1) {
                return false;
            }
            wallet_give($id, 'money', $s['pay']);
            return true;
        });
        $got['money'] += $paid ? $s['pay'] : 0;
    }
    $keys = array_keys(MCC_GUIDE_STEPS);
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_guide` WHERE `userid` = ? AND `step` IN (' . implode(',', array_fill(0, count($keys), '?')) . ')', [$id, ...$keys]) === count($keys)) {
        $db->attempt(function () use ($db, $id, &$got) {
            if ($db->exec("INSERT IGNORE INTO `v4_guide` (`userid`, `step`, `at`) VALUES (?, 'all', ?)", [$id, time()]) !== 1) {
                return false;
            }
            wallet_give($id, 'crystals', MCC_GUIDE_CRYSTALS);
            $got['crystals'] = MCC_GUIDE_CRYSTALS;
            return true;
        });
    }
    return $got;
}

/** Handle the checklist's own form, on whichever page it was shown. Returns the outcome as HTML, or ''. */
function guide_act(array $ir): string
{
    global $db;
    $do = $_SERVER['REQUEST_METHOD'] === 'POST' ? in_choice('guide', ['collect', 'hide'], '', $_POST) : '';
    if ($do === '') {
        return '';
    }
    if (!verify_csrf_code('guide', in_str('verf', 64, '', $_POST))) {
        return play_expired();
    }
    if ($do === 'hide') {
        $db->exec("INSERT IGNORE INTO `v4_guide` (`userid`, `step`, `at`) VALUES (?, 'hidden', ?)", [(int)$ir['userid'], time()]);
            return play_outcome('info', 'Put away', "The list is in <a href='helptutorial.php'>the guide</a> if you want it.");
    }
    $got = guide_collect($ir);
    if ($got['money'] === 0 && $got['crystals'] === 0) {
        return play_outcome('info', 'Nothing to collect', 'Do one more thing on the list first.');
    }
    return $got['crystals'] > 0 ? play_outcome('jackpot', 'You know your way around', 'That is the first hour done. The city is yours to find out about now.', $got) : play_outcome('win', 'Getting the hang of it', '', $got);
}

/** The checklist. $page is the page it is on, which its form comes back to. $brief shows only what is next. */
function guide_card(array $ir, string $page, bool $brief, ?array $st = null): string
{
    $st ??= guide_status($ir);
    if ($st['finished']) {
        return '';
    }
    $done = count(array_filter($st['steps'], fn (array $s): bool => $s['done']));
    $token = request_csrf_code('guide');
    $rows = '';
    $shown = 0;
    foreach ($st['steps'] as $s) {
        if ($brief && ($s['done'] || $shown >= 3)) {
            continue;
        }
        $shown++;
        $line = $s['done'] ? "<span class='gd-ic'>" . ui_icon('check', 20) . "</span><span><b>{$s['text']}</b></span><small>" . ($s['paid'] ? 'Paid' : money_formatter($s['pay'])) . '</small>'
            : "<span class='gd-ic'>" . ui_icon($s['icon'], 20) . "</span><span><b>{$s['text']}</b><small>{$s['why']}</small></span><small>" . ($s['need'] > 1 && $s['have'] > 0 ? "{$s['have']} of {$s['need']}" : money_formatter($s['pay'])) . '</small>';
        $rows .= $s['done'] ? "<li class='done'><div>{$line}</div></li>" : "<li><a href='{$s['href']}'>{$line}</a></li>";
    }
    return "<section class='guide-card'><style>" . MCC_GUIDE_CSS . "</style><header><h4>Your first hour</h4><span>{$done} of " . count(MCC_GUIDE_STEPS) . "</span></header><i class='bar'><i style='--v:" . (int)round($done / count(MCC_GUIDE_STEPS) * 100) . "%'></i></i>"
        . ($rows !== '' ? "<ul>{$rows}</ul>" : '') . "<footer>" . ($st['due'] > 0 || $done === count(MCC_GUIDE_STEPS) ? play_form($page, 'guide', '<button>Collect ' . ($st['due'] > 0 ? money_formatter($st['due']) : MCC_GUIDE_CRYSTALS . ' crystals') . '</button>', ['guide' => 'collect'], '', $token) : '')
        . '<p>' . MCC_GUIDE_CRYSTALS . ' crystals when the whole list is done.' . ($brief ? " <a href='helptutorial.php'>All of it, and the guide</a>" : '') . '</p>'
        . ($brief ? play_form($page, 'guide', "<button class='gd-off'>Put this away</button>", ['guide' => 'hide'], '', $token) : '') . '</footer></section>';
}

/** Carried with the card, because it is shown on pages that have styles of their own. */
const MCC_GUIDE_CSS = '.guide-card{margin:0 0 20px;padding:18px 20px;background:var(--card2);border:1px solid var(--line);border-radius:var(--r)}.guide-card header{display:flex;justify-content:space-between;align-items:baseline}.guide-card h4{margin:0 0 8px;font-size:26px}.guide-card header span{color:var(--mute)}'
    . '.guide-card ul{list-style:none;margin:10px 0 0;padding:0}.guide-card li>*{display:grid;grid-template-columns:26px minmax(0,1fr) auto;gap:12px;align-items:center;min-height:44px;padding:7px 0;border-bottom:1px solid var(--line);color:var(--ink)}.guide-card a:hover b{text-decoration:underline}'
    . '.guide-card li b{display:block;font-weight:600;color:inherit}.guide-card li small{color:var(--mute);font-size:14px;line-height:1.35}.gd-ic{color:var(--acc)}.guide-card .done{color:var(--mute)}.guide-card .done>*{color:inherit}.guide-card .done .gd-ic{color:var(--good)}'
    . '.guide-card footer{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;margin-top:14px}.guide-card footer p{flex:1;min-width:200px;margin:0;color:var(--mute);font-size:14.5px}.guide-card .gd-off{padding-inline:4px;background:none;color:var(--mute)!important;font-weight:500;text-decoration:underline;text-underline-offset:3px}';

/** For the home page: the checklist while a new player is at it, and '' once it is finished, put away, or outgrown. Handles its own form. */
function guide_home(array $ir): string
{
    if ((int)$ir['level'] > MCC_GUIDE_LEVEL) {
        return '';
    }
    $said = guide_act($ir);
    $st = guide_status($ir);
    return $said . ($st['hidden'] || $st['finished'] ? '' : guide_card($ir, 'index.php', true, $st));
}
