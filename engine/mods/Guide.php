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
 * While somebody is at the very start the home page leads with the first step they can do now (guide_begin()), and a line under
 * the skyline of every other page says what it is (guide_strip()). That line costs no query: where the player stands is
 * kept in the session when the home page has worked it out, and guide_counted() moves it on as the counters move.
 *
 * To add a step, add a line, in the order they are best done. Never change a key once live.
 */
const MCC_GUIDE_STEPS = [
    'crime' => ['stat' => 'crimes', 'need' => 3, 'pay' => 250, 'text' => 'Get away with three crimes', 'why' => 'Each one costs a little brave and pays on the spot. Start with the smallest.', 'do' => 'Find a crime', 'href' => 'criminal.php', 'icon' => 'mask'],
    'story' => ['stat' => 'story', 'need' => 1, 'pay' => 500, 'text' => 'Finish the first chapter of the story', 'why' => 'Mags at the Lantern wants her rent. Your first three crimes cover it.', 'do' => 'Go to the Lantern', 'href' => 'story.php', 'icon' => 'book'],
    'shop' => ['stat' => 'shop_buy', 'need' => 1, 'pay' => 250, 'text' => 'Buy something in a shop', 'why' => 'A weapon, for choice. Pike and Daughter has blades and clubs. Then put it on.', 'do' => 'See the shops', 'href' => 'shops.php', 'icon' => 'bag'],
    'fight' => ['stat' => 'fights_won', 'need' => 1, 'pay' => 500, 'text' => 'Win a fight', 'why' => 'The regulars in the battle tent are there to be hit. It takes half your energy.', 'do' => 'Go to the tent', 'href' => 'battletent.php', 'icon' => 'fist'],
    'gym' => ['stat' => 'gym', 'need' => 5, 'pay' => 250, 'text' => 'Train five times in the gym', 'why' => 'One energy each. Strength hits harder, agility lands more, guard hurts less.', 'do' => 'Go and train', 'href' => 'gym.php', 'icon' => 'dumbbell'],
    'daily' => ['stat' => 'daily', 'need' => 1, 'pay' => 250, 'text' => 'Take the day&#39;s envelope', 'why' => 'It gets fatter every day in a row you come.', 'do' => 'Take it', 'href' => 'daily.php', 'icon' => 'gift'],
    'mission' => ['stat' => 'missions', 'need' => 1, 'pay' => 500, 'text' => 'Finish a mission', 'why' => 'Three a day, picked for what you can do. Collect when one is done.', 'do' => 'See the missions', 'href' => 'missions.php', 'icon' => 'target'],
    'level' => ['stat' => 'level', 'need' => 3, 'pay' => 500, 'text' => 'Reach level 3', 'why' => 'Crimes and fights do it. Each level is a bigger bar of everything, and a skill point.', 'do' => 'Find a crime', 'href' => 'criminal.php', 'icon' => 'star'],
];
const MCC_GUIDE_CRYSTALS = 5;             // for the whole list
const MCC_GUIDE_AGAIN = 7 * 86400;        // one of the same hand (accounts_others()) paid for the same step this lately: a tenth of the money, and no gold
const MCC_GUIDE_LEVEL = 10;               // above this the card is not shown on the home page
const MCC_GUIDE_BEGIN = 3;                // up to this level the home page is kept to the list and little else, until it is done or put away

/** Every topic in the guide whose page this game has: key => ['title', 'icon', 'group', 'text', 'go']. */
function guide_topics(): array
{
    static $all = null;
    $all ??= require dirname(__DIR__) . '/guide/topics.php';
    return array_filter($all, fn (array $t): bool => !isset($t['page']) || is_file(dirname(__DIR__, 2) . '/' . $t['page']));
}

/** Which topic explains a page ('gym.php'), or ''. $see is what a page with several faces was asked for (engine/guide/pages.php). */
function guide_key(string $page, string $see = ''): string
{
    static $by = null;
    if ($by === null) {
        $by = [];
        foreach (require dirname(__DIR__) . '/guide/pages.php' as $topic => $pages) {
            $by += array_fill_keys($pages, $topic);
        }
    }
    $page = basename($page, '.php');
    $key = $by["{$page}?see={$see}"] ?? $by[$page] ?? '';
    return isset(guide_topics()[$key]) ? $key : '';
}

/**
 * "How this works", in the corner of the skyline of every page. A plain link to the page's topic; with JavaScript it opens where the
 * player is (js/shell/palette.js). A page the guide says nothing about gets the front page, and nothing gives away why. No query. (css/feel.css)
 */
function guide_button(): string
{
    $page = ui_here();
    if ($page === 'helptutorial.php') {
        return '';
    }
    $key = guide_key($page, in_str('see', 12, '', $_GET));
    return "<a class='gd-how'" . ($key !== '' ? " data-guide href='helptutorial.php?t={$key}'" : " href='helptutorial.php'") . '>' . ui_icon('help', 20) . '<span>' . ($key !== '' ? 'How this works' : 'The guide') . '</span></a>';
}

/** One topic's words and figures, for its own page and for the box over another page. */
function guide_words(array $x): string
{
    $out = '';
    foreach ($x['text'] as $i => $p) {
        $out .= $i === 0 ? "<p class='first'>{$p}</p>" : "<p>{$p}</p>";
    }
    if (!empty($x['facts'])) {
        $out .= "<dl class='gd-facts'>";
        foreach ($x['facts'] as $what => $n) {
            $out .= "<div><dt>{$what}</dt><dd>{$n}</dd></div>";
        }
        $out .= '</dl>';
    }
    return $out;
}

/** The buttons under a topic, without one that leads to $here. */
function guide_doors(array $x, string $here = ''): string
{
    $out = '';
    foreach ($x['go'] as $href => $label) {
        if ($href !== $here && is_file(dirname(__DIR__, 2) . '/' . strtok($href, '?'))) {
            $out .= "<a class='btn" . ($out === '' ? '' : ' ghost') . "' href='{$href}'>{$label}</a>";
        }
    }
    return $out;
}

/** A topic by itself, to be put in a box over the page somebody is on. */
function guide_box(string $key, string $here = ''): string
{
    $x = guide_topics()[$key];
    return '<style>' . MCC_GUIDE_BOX . "</style><div class='how-top'>" . ui_icon($x['icon'], 26) . "<h2 id='how-h'>{$x['title']}</h2><button type='button' class='ghost'>Close</button></div><div class='how-in' tabindex='-1'>" . guide_words($x)
        . "<p class='gd-go'>" . guide_doors($x, $here) . "<a class='all' href='helptutorial.php?t={$key}'>In the guide</a></p></div>";
}
const MCC_GUIDE_BOX = '.how-top{display:flex;align-items:center;gap:12px;padding:12px 8px 12px 20px;border-bottom:1px solid var(--line)}.how-top .ic{flex:none;color:var(--acc)}.how-top h2{flex:1;margin:0;font:900 28px/1.05 var(--disp)}.how-top button{min-height:44px}'
    . '.how-in{padding:16px 20px 20px;overflow-y:auto;overscroll-behavior:contain;outline:0}.how-in p{margin:0 0 12px;font-size:16px;line-height:1.6}.how-in .first{font-size:18px;line-height:1.5}'
    . '.how-in .gd-facts{margin:16px 0;border-top:1px solid var(--line)}.how-in dl div{display:flex;justify-content:space-between;gap:20px;padding:9px 0;border-bottom:1px solid var(--line)}.how-in dt{color:var(--mute)}.how-in dd{margin:0;text-align:right;font-weight:600}'
    . '.how-in .gd-go{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin:0}.how-in .all{display:flex;align-items:center;min-height:44px}.goto:has(.how-in){max-height:min(640px,84dvh);margin-top:8vh}';

/**
 * What the guide has on a word: [['key' => topic, 'name' => the word it was found by, 'say' => the answer in a line], ...], plain text.
 * The index (engine/guide/words.php) first, then titles; $deep looks through the topics' own words as well.
 */
function guide_find(string $q, int $most = 4, bool $deep = false): array
{
    $q = trim(preg_replace('/\s+/', ' ', strtolower($q)) ?? '');
    if (strlen($q) < 2) {
        return [];
    }
    static $words = null;
    $words ??= require dirname(__DIR__) . '/guide/words.php';
    $topics = guide_topics();
    $plain = fn (string $s): string => html_entity_decode(strip_tags($s), ENT_QUOTES, 'ISO-8859-1');
    $how = function (string $name) use ($q): int {               // 4 the word itself, 3 it begins with it, 2 a word in it does, 0 not at all
        $name = strtolower($name);
        return $name === $q ? 4 : (str_starts_with($name, $q) ? 3 : (str_contains(' ' . $name, ' ' . $q) ? 2 : 0));
    };
    $hits = [];
    foreach ($words as [$names, $key, $say]) {
        $best = [0, ''];
        foreach (explode('|', $names) as $name) {
            $best = max($best, [$how($name), $name]);
        }
        if ($best[0] > 0 && isset($topics[$key])) {
            $hits[] = [$best[0] * 10 + 1, count($hits), ['key' => $key, 'name' => ucfirst($best[1]), 'say' => $plain($say)]];
        }
    }
    foreach ($topics as $key => $x) {
        $n = $how($plain($x['title']));
        if ($n === 0 && $deep && preg_match('/\b' . preg_quote($q, '/') . '/i', $plain(implode(' ', $x['text']) . ' ' . implode(' ', array_keys($x['facts'] ?? []))))) {
            $n = 1;
        }
        if ($n > 0) {
            $first = $plain($x['text'][0]);
            $hits[] = [$n * 10, count($hits), ['key' => $key, 'name' => $plain($x['title']), 'say' => preg_match('/^.{12,110}?[.!?](?=\s|$)/', $first, $s) ? $s[0] : 'In the guide']];
        }
    }
    usort($hits, fn (array $a, array $b): int => $b[0] <=> $a[0] ?: $a[1] <=> $b[1]);
    $out = [];
    foreach ($hits as [, , $hit]) {
        $out[$hit['key']] ??= $hit;                  // the best answer from each topic
    }
    return array_slice(array_values($out), 0, $most);
}

/** What somebody of the same hand has been paid for in the last MCC_GUIDE_AGAIN, so that this player has a tenth of it: [step => true], and 'all' is the gold. $others: accounts_others(). */
function guide_thin(array $others): array
{
    global $db;
    return $others ? array_fill_keys(array_column($db->all('SELECT DISTINCT `step` FROM `v4_guide` WHERE `userid` IN (' . implode(', ', array_fill(0, count($others), '?')) . ') AND `at` > ?', [...$others, time() - MCC_GUIDE_AGAIN]), 'step'), true) : [];
}

/**
 * Where a player is in the first hour: ['steps' => [key => [..., 'have', 'done', 'paid']], 'hidden' => , 'finished' => , 'due' => money to collect, 'thin' => guide_thin(), of that].
 * 'pay' of a step that waits to be collected is what it will really bring, and 'thin' is asked for only when there is one, or only the gold is left.
 */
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
    $out = ['steps' => [], 'hidden' => isset($rows['hidden']), 'finished' => isset($rows['all']), 'due' => 0, 'thin' => []];
    if ($out['finished']) {
        unset($_SESSION['first_hour']);
        return $out;
    }
    $counters['level'] = max($counters['level'] ?? 0, (int)$ir['level']);
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        $have = min($s['need'], (int)($counters[$s['stat']] ?? 0));
        $s += ['have' => $have, 'done' => isset($rows[$key]) || $have >= $s['need'], 'paid' => isset($rows[$key])];
        $out['steps'][$key] = $s;
    }
    $wait = array_filter($out['steps'], fn (array $s): bool => $s['done'] && !$s['paid']);
    $all = !array_filter($out['steps'], fn (array $s): bool => !$s['done']);
    if ($wait || $all) {
        $out['thin'] = array_intersect_key(guide_thin(accounts_others($id, (int)$ir['level'] < MCC_DAILY_KNOWN)), $wait + ($all ? ['all' => true] : []));
        foreach ($wait as $key => $s) {
            $out['steps'][$key]['pay'] = isset($out['thin'][$key]) ? intdiv($s['pay'], 10) : $s['pay'];
            $out['due'] += $out['steps'][$key]['pay'];
        }
    }
    if ($out['hidden'] || (int)$ir['level'] > MCC_GUIDE_LEVEL) {
        unset($_SESSION['first_hour']);
    } else {
        $_SESSION['first_hour'] = array_map(fn (array $s): array => [$s['have'], $s['paid'], $s['pay']], $out['steps']) + ['bare' => $_SESSION['first_hour']['bare'] ?? false];
    }
    return $out;
}

/** Pay for every step that is done and not yet paid, and the gold with the last. ['money' => , 'crystals' => ], and 'thin' when somebody of the same hand had some of it just before. */
function guide_collect(array $ir): array
{
    global $db;
    $id = (int)$ir['userid'];
    $got = ['money' => 0, 'crystals' => 0];
    $steps = guide_status($ir)['steps'];
    $others = accounts_others($id, (int)$ir['level'] < MCC_DAILY_KNOWN);
    // everybody of the same hand is locked before anything is written, in the one order, so that of any number who collect together each sees those before
    foreach ($steps as $key => $s) {
        if (!$s['done'] || $s['paid']) {
            continue;
        }
        $paid = $db->attempt(function () use ($db, $id, $key, &$s, $others, &$got) {
            players_lock($id, ...$others);
            // the row is the receipt: it goes in once, however many requests arrive together
            if ($db->exec('INSERT IGNORE INTO `v4_guide` (`userid`, `step`, `at`) VALUES (?, ?, ?)', [$id, $key, time()]) !== 1) {
                return false;
            }
            $thin = isset(guide_thin($others)[$key]);
            $s['pay'] = $thin ? intdiv(MCC_GUIDE_STEPS[$key]['pay'], 10) : MCC_GUIDE_STEPS[$key]['pay'];
            $thin && $got['thin'] = true;
            wallet_give($id, 'money', $s['pay']);
            return true;
        });
        $got['money'] += $paid ? $s['pay'] : 0;
    }
    $keys = array_keys(MCC_GUIDE_STEPS);
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_guide` WHERE `userid` = ? AND `step` IN (' . implode(',', array_fill(0, count($keys), '?')) . ')', [$id, ...$keys]) === count($keys)) {
        $db->attempt(function () use ($db, $id, $others, &$got) {
            players_lock($id, ...$others);
            if ($db->exec("INSERT IGNORE INTO `v4_guide` (`userid`, `step`, `at`) VALUES (?, 'all', ?)", [$id, time()]) !== 1) {
                return false;
            }
            if (isset(guide_thin($others)['all'])) {
                $got['thin'] = true;
                return true;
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
    if ($got['money'] === 0 && $got['crystals'] === 0 && !isset($got['thin'])) {
        return play_outcome('info', 'Nothing to collect', 'Do one more thing on the list first.');
    }
    return $got['crystals'] > 0 ? play_outcome('jackpot', 'You know your way around', 'That is the first hour done. The city is yours to find out about now.', ['money' => $got['money'], 'crystals' => $got['crystals']]) : play_outcome('win', 'Getting the hang of it', isset($got['thin']) ? 'Somebody at your address was paid for this only days ago, so there is less of it.' : '', ['money' => $got['money']]);
}

/** The button that pays for what is done, with what it pays. */
function guide_press(array $st): string
{
    return '<button>' . ($st['due'] > 0 ? 'Collect ' . money_formatter($st['due']) : (isset($st['thin']['all']) ? 'Finish the list' : 'Collect ' . MCC_GUIDE_CRYSTALS . ' gold')) . '</button>';
}

/** Why there is less of it than the list says. */
function guide_why(array $st): string
{
    return "Somebody at your address was paid for this in the last week, " . ($st['due'] > 0 ? 'so there is less of it' . (isset($st['thin']['all']) ? ', and no gold' : '') : 'so there is no gold') . ". If you are two people, <a href='tickets.php'>tell staff</a>: they can write you down as a household.";
}

/** One token for the list's forms: a second one asked for on the same page would spoil the first. */
function guide_token(): string
{
    return once('guide_token', fn (): string => request_csrf_code('guide'));
}

/** The checklist. $page is the page it is on, which its form comes back to. $brief shows only what is next. */
function guide_card(array $ir, string $page, bool $brief, ?array $st = null): string
{
    $st ??= guide_status($ir);
    if ($st['finished']) {
        return '';
    }
    $done = count(array_filter($st['steps'], fn (array $s): bool => $s['done']));
    $token = guide_token();
    $rows = '';
    $shown = 0;
    $led = $brief ? guide_begin($ir)['step'] : '';              // what leads the page is not said twice
    foreach ($st['steps'] as $key => $s) {
        if ($brief && ($s['done'] || $shown >= 3 || $key === $led || !guide_reach($key, $ir, $st['steps']['crime']['done']))) {
            continue;
        }
        $shown++;
        $line = $s['done'] ? "<span class='gd-ic'>" . ui_icon('check', 20) . "</span><span><b>{$s['text']}</b></span><small>" . ($s['paid'] ? 'Paid' : money_formatter($s['pay'])) . '</small>'
            : "<span class='gd-ic'>" . ui_icon($s['icon'], 20) . "</span><span><b>{$s['text']}</b><small>{$s['why']}</small></span><small>" . ($s['need'] > 1 && $s['have'] > 0 ? "{$s['have']} of {$s['need']}" : money_formatter($s['pay'])) . '</small>';
        $rows .= $s['done'] ? "<li class='done'><div>{$line}</div></li>" : "<li><a href='{$s['href']}'>{$line}</a></li>";
    }
    return "<section class='guide-card'><style>" . MCC_GUIDE_CSS . "</style><header><h4>Your first hour</h4><span>{$done} of " . count(MCC_GUIDE_STEPS) . "</span></header><i class='bar'><i style='--v:" . (int)round($done / count(MCC_GUIDE_STEPS) * 100) . "%'></i></i>"
        . ($rows !== '' ? "<ul>{$rows}</ul>" : '') . "<footer>" . ($led !== 'collect' && ($st['due'] > 0 || $done === count(MCC_GUIDE_STEPS)) ? play_form($page, 'guide', guide_press($st), ['guide' => 'collect'], '', $token) : '')
        . '<p>' . (isset($st['thin']['all']) ? '' : MCC_GUIDE_CRYSTALS . ' gold when the whole list is done.') . ($st['thin'] ? ' ' . guide_why($st) : '') . ($brief ? " <a href='helptutorial.php'>All of it, and the guide</a>" : '') . '</p>'
        . ($brief ? play_form($page, 'guide', "<button class='gd-off'>Put this away</button>", ['guide' => 'hide'], '', $token) : '') . '</footer></section>';
}

/** Carried with the card, because it is shown on pages that have styles of their own. */
const MCC_GUIDE_CSS = '.guide-card{margin:0 0 20px;padding:18px 20px;background:var(--card2);border:1px solid var(--line);border-radius:var(--r)}.guide-card header{display:flex;justify-content:space-between;align-items:baseline}.guide-card h4{margin:0 0 8px;font-size:26px}.guide-card header span{color:var(--mute)}'
    . '.guide-card ul{list-style:none;margin:10px 0 0;padding:0}.guide-card li>*{display:grid;grid-template-columns:26px minmax(0,1fr) auto;gap:12px;align-items:center;min-height:44px;padding:7px 0;border-bottom:1px solid var(--line);color:var(--ink)}.guide-card a:hover b{text-decoration:underline}'
    . '.guide-card li b{display:block;font-weight:600;color:inherit}.guide-card li small{color:var(--mute);font-size:14px;line-height:1.35}.gd-ic{color:var(--acc)}.guide-card .done{color:var(--mute)}.guide-card .done>*{color:inherit}.guide-card .done .gd-ic{color:var(--good)}'
    . '.guide-card footer{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;margin-top:14px}.guide-card footer p{flex:1;min-width:200px;margin:0;color:var(--mute);font-size:14.5px}.gd-out{margin:12px 0 0!important;color:var(--mute)}.guide-card .gd-off{padding-inline:4px;background:none;color:var(--mute)!important;font-weight:500;text-decoration:underline;text-underline-offset:3px}';

/**
 * What the home page needs to know before it draws anything, its own form handled first:
 * ['said' => HTML, 'st' => guide_status() or null, 'begin' => keep the page short, 'step' => the key of what leads ('collect', or ''), 'lead' => as home_suggestions(), or null].
 */
function guide_begin(array $ir): array
{
    return once('guide_begin', function () use ($ir): array {
        $out = ['said' => '', 'st' => null, 'begin' => false, 'step' => '', 'lead' => null];
        if ((int)$ir['level'] > MCC_GUIDE_LEVEL) {
            return $out;
        }
        $out['said'] = guide_act($ir);
        $out['st'] = $st = guide_status($ir);
        if ($st['hidden'] || $st['finished'] || (int)$ir['level'] > MCC_GUIDE_BEGIN || !kin_is_new($ir)) {
            return $out;
        }
        $out['begin'] = true;
        if ((int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0 || (int)$ir['hp'] < (int)$ir['maxhp'] / 3 || ($GLOBALS['MCC_TRIP'] ?? null) !== null) {
            return $out;                   // that comes first, and home_suggestions() says so
        }
        $fight = (int)($ir['attacking'] ?? 0) > 0 ? fight_open((int)$ir['userid']) : null;
        if ($fight !== null) {             // it is not won until they have chosen, and nobody lies there for ever
            $name = e(fight_name($fight['defender']));
            $out['step'] = 'fight';
            $out['lead'] = ['icon' => 'fist', 'href' => "attack.php?ID={$fight['defender']}", 'do' => 'Go back'] + ($fight['state'] === 'won' ? ['title' => "{$name} is down", 'text' => 'It counts once you have chosen what happens to them. They will not lie there for ever.'] : ['title' => "{$name} is still standing", 'text' => 'You are in the middle of a fight. Leave it too long and it counts as walking away.']);
            return $out;
        }
        $done = array_filter($st['steps'], fn (array $s): bool => $s['done'] && !$s['paid']);
        if ($st['due'] > 0) {
            $out['step'] = 'collect';
            $what = array_map(fn (array $s): string => $s['text'], $done);
            $out['lead'] = ['icon' => 'check', 'title' => count($what) === 1 ? 'That is one done' : count($what) . ' things done', 'text' => implode('. ', $what) . '.' . ($st['thin'] ? ' ' . guide_why($st) : ''),
                'form' => play_form('index.php', 'guide', "<button class='btn big'>Collect " . money_formatter($st['due']) . '</button>', ['guide' => 'collect'], '', guide_token())];
            return $out;
        }
        foreach ($st['steps'] as $key => $s) {
            if (!$s['done'] && guide_ready($key, $ir)) {
                $out['step'] = $key;
                $out['lead'] = guide_door($key, $s, $ir) + ['title' => $s['text'], 'text' => $s['why'] . ($s['have'] > 0 && $s['need'] > 1 ? " You are at {$s['have']} of {$s['need']}." : '')];
                return $out;
            }
        }
        return $out;                       // nothing on the list can be done this minute: what else is worth doing leads instead
    });
}

/** What of the list can be done by somebody who is held: the gym only from a cell, and the story only once the crimes that pay for it are done ($crimes). */
function guide_reach(string $key, array $ir, bool $crimes = true): bool
{
    $cell = (int)$ir['jail'] > 0;
    $bed = (int)$ir['hospital'] > 0;
    return !$cell && !$bed || in_array($key, ['shop', 'daily'], true) || $key === 'story' && $crimes || $key === 'gym' && !$bed;
}

/** Has the player what a step costs at this moment? */
function guide_ready(string $key, array $ir): bool
{
    return match ($key) {
        'crime', 'level' => (int)$ir['brave'] > 0,
        'gym' => (int)$ir['energy'] > 0,
        'fight' => $ir['energy'] >= $ir['maxenergy'] * MCC_FIGHT_ENERGY && (int)$ir['hp'] > (int)$ir['maxhp'] / 3,
        default => true,
    };
}

/** Where a step begins: ['icon', 'href', 'do'], and new words where there is something better to say. Asks the database once at most. */
function guide_door(string $key, array $s, array $ir): array
{
    global $db;
    $door = ['icon' => $s['icon'], 'href' => $s['href'], 'do' => $s['do']];
    if ($key === 'crime') {
        $c = $db->row('SELECT `crimeID`, `crimeNAME` FROM `crimes` WHERE `crimeBRAVE` > 0 ORDER BY `crimeBRAVE`, `crimeID` LIMIT 1');
        return $c === null ? $door : ['href' => 'criminal.php?c=' . (int)$c['crimeID'] . '#crime-' . (int)$c['crimeID']] + $door;
    }
    if ($key === 'fight' && (int)$ir['equip_primary'] === 0 && (int)$ir['equip_secondary'] === 0) {
        $has = $db->value('SELECT 1 FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? AND `i`.`weapon` > 0 LIMIT 1', [(int)$ir['userid']]) !== null;
        $_SESSION['first_hour']['bare'] = $has;
        return $has ? ['icon' => 'bag', 'href' => 'inventory.php', 'do' => 'Open your bag', 'title' => 'Put your weapon on', 'text' => 'It does nothing in your bag. After that, win a fight.'] + $door : $door;
    }
    return $door;
}

/** A counter moved (engine/Progress.php): keep what the session knows of the list in step. */
function guide_counted(int $userid, string $stat, int $added, int $total): void
{
    if (!isset($_SESSION['first_hour']) || (int)($_SESSION['userid'] ?? 0) !== $userid) {
        return;
    }
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        if ($s['stat'] === $stat && isset($_SESSION['first_hour'][$key])) {
            $_SESSION['first_hour'][$key][0] = min($s['need'], $total);
        }
    }
}

/** One line for the top of every page but home while somebody is at the start: the step they are on, or what there is to collect. No query. */
function guide_strip(array $ir): string
{
    $at = $_SESSION['first_hour'] ?? null;
    if (!is_array($at) || (int)$ir['level'] > MCC_GUIDE_BEGIN || in_array(ui_here(), ['index.php', 'loggedin.php', 'helptutorial.php', 'attack.php'], true)) {
        return '';
    }
    $cell = (int)$ir['jail'] > 0;
    $held = $cell || (int)$ir['hospital'] > 0;
    if ($held && ui_here() === ((int)$ir['hospital'] > 0 ? 'hospital.php' : 'inside.php') && in_array(in_str('t', 6, '', $_GET), ['', 'now'], true)) {
        return '';                         // the list itself is on that page: guide_held()
    }
    $later = '';
    $say = '';
    $due = 0;
    foreach (MCC_GUIDE_STEPS as $key => $s) {
        [$have, $paid, $pay] = ($at[$key] ?? [0, true]) + [2 => $s['pay']];
        $have = $key === 'level' ? min($s['need'], max($have, (int)$ir['level'])) : $have;
        if ($paid) {
            continue;
        }
        if ($have >= $s['need']) {
            $due += $pay;
        } elseif (!guide_reach($key, $ir, ($at['crime'][0] ?? 0) >= MCC_GUIDE_STEPS['crime']['need'])) {
            $later = $later !== '' ? $later : "Next, when you are out: <b>{$s['text']}</b>" . ($s['need'] > 1 ? ", {$have} of {$s['need']}" : '');
        } elseif ($say === '' && guide_ready($key, $ir)) {
            $arm = $key === 'fight' && !empty($at['bare']) && (int)$ir['equip_primary'] === 0 && (int)$ir['equip_secondary'] === 0;
            [$href, $text] = $arm ? ['inventory.php', 'Put your weapon on'] : [$s['href'], $s['text']];
            $say = ($held ? 'From here: ' : 'Next: ') . (ui_here() === $href ? "<b>{$text}</b>" : "<a href='{$href}'>{$text}</a>") . ($s['need'] > 1 ? ", {$have} of {$s['need']}" : '');
        }
    }
    if ($due > 0) {
        $say = "Done. <a href='" . ($held ? ($cell && (int)$ir['hospital'] <= 0 ? 'inside.php' : 'hospital.php') : 'index.php') . "'>Collect " . money_formatter($due) . '</a>' . ($held ? '.' : ' at home.');
    }
    $say = $say !== '' ? $say : $later;
    return $say === '' ? '' : '<style>' . MCC_GUIDE_STRIP . "</style><div class='notice n-first" . ($due > 0 ? ' due' : '') . "' role='status'>{$say}</div>";
}

/** For inside.php and hospital.php: what is next on the list, what of it can be done from there, and the button that pays for what is done. '' when there is no list. */
function guide_held(array $ir, string $page): string
{
    if ((int)$ir['level'] > MCC_GUIDE_LEVEL) {
        return '';
    }
    $st = guide_status($ir);
    if ($st['finished'] || $st['hidden']) {
        return '';
    }
    $crimes = $st['steps']['crime']['done'];
    $here = $out = '';
    foreach ($st['steps'] as $key => $s) {
        if ($s['done']) {
            continue;
        }
        if (guide_reach($key, $ir, $crimes) && guide_ready($key, $ir)) {
            $here .= "<li><a href='{$s['href']}'><span class='gd-ic'>" . ui_icon($s['icon'], 20) . "</span><span><b>{$s['text']}</b><small>{$s['why']}</small></span><small>" . ($s['need'] > 1 && $s['have'] > 0 ? "{$s['have']} of {$s['need']}" : money_formatter($s['pay'])) . '</small></a></li>';
        } elseif ($out === '') {
            $out = $s['text'] . ($s['need'] > 1 && $s['have'] > 0 ? ", {$s['have']} of {$s['need']}" : '');
        }
    }
    $done = count(array_filter($st['steps'], fn (array $s): bool => $s['done']));
    $all = $done === count(MCC_GUIDE_STEPS);
    return "<section class='guide-card'><style>" . MCC_GUIDE_CSS . "</style><header><h4>Your first hour</h4><span>{$done} of " . count(MCC_GUIDE_STEPS) . '</span></header>'
        . ($st['due'] > 0 || $all ? play_form($page, 'guide', guide_press($st), ['guide' => 'collect'], '', guide_token()) . ($st['thin'] ? "<p class='gd-out'>" . guide_why($st) . '</p>' : '') : '')
        . ($here !== '' ? "<ul>{$here}</ul>" : '') . ($out !== '' ? "<p class='gd-out'>" . ($here !== '' ? 'Then, when you are out: ' : 'Next, when you are out: ') . "<b>{$out}</b>.</p>" : '') . '</section>';
}

/** The page so far, drawn before the player acted, with the line brought up to date. */
function guide_into(string $page, array $ir): string
{
    if (!str_contains($page, MCC_GUIDE_MARK[0])) {
        return $page;
    }
    [$before, $rest] = explode(MCC_GUIDE_MARK[0], $page, 2);
    return $before . MCC_GUIDE_MARK[0] . guide_strip($ir) . MCC_GUIDE_MARK[1] . (explode(MCC_GUIDE_MARK[1], $rest, 2)[1] ?? '');
}

/** The line with its marks, for the header. Somebody who is not at the start gets neither. */
function guide_notice(array $ir): string
{
    return isset($_SESSION['first_hour']) && (int)$ir['level'] <= MCC_GUIDE_BEGIN ? MCC_GUIDE_MARK[0] . guide_strip($ir) . MCC_GUIDE_MARK[1] : '';
}
/** What there is to collect stays in sight however far down the page they are. The line is on every page, so its look comes with it. */
const MCC_GUIDE_STRIP = '.n-first{font-size:15px!important}.n-first a{display:inline-block;padding:4px 0;font-weight:600}.notices:has(.n-first.due){position:sticky;top:8px;z-index:30}.notices:has(.n-first) .n-donate{display:none}.n-first.due{border-color:var(--acc);background:#2A2110!important}@media (max-width:900px){.notices:has(.n-first.due){top:88px}}';
const MCC_GUIDE_MARK = ['<!--first-->', '<!--/first-->'];

/** What the three bars are for, beside where they stand. For the first few visits home. */
function guide_bars(array $ir): string
{
    $out = '';
    foreach (['energy' => ['Energy', 'for the gym and for fights'], 'brave' => ['Brave', 'for crimes'], 'will' => ['Will', 'makes each session in the gym worth more']] as $k => [$name, $what]) {
        $out .= "<li class='m-{$k}'><i class='bar'><i style='--v:" . (int)min(100, $ir[$k] / max(1, $ir["max{$k}"]) * 100) . "%'></i></i><span><b>{$name}</b> " . number_format((int)$ir[$k]) . ' of ' . number_format((int)$ir["max{$k}"]) . "<small>{$what}</small></span></li>";
    }
    return "<section class='bars' aria-label='Your bars'><ul>{$out}</ul><p>They fill up again by themselves, a little every five minutes. <a href='helptutorial.php?t=bars'>More about them</a></p></section>";
}

/** For the home page: the checklist while a new player is at it, and '' once it is finished, put away, or outgrown. index.php says what its form did. */
function guide_home(array $ir): string
{
    $st = guide_begin($ir)['st'];
    return $st === null || $st['hidden'] || $st['finished'] ? '' : guide_card($ir, 'index.php', true, $st);
}

$GLOBALS['mcc_progress_listeners'][] = 'guide_counted';       // as progress_listen()
