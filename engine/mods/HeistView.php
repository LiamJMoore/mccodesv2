<?php
declare(strict_types=1);

/**
 * LMCodes: what heist.php shows of the people in a crew (HeistCrew.php), and the held breath.
 *
 * THE HELD BREATH. When a choice has been made, whoever looks at the page for the first time is given the few seconds in between: the crew
 * walks into the room, the heat creeps up, nobody says anything, and then they know. The server has rolled and saved before any of it, and
 * the page arrives with everything on it. heist_breath() adds one hidden section; js/page/heist.js shows it and keeps the rest back until it is
 * over or somebody taps. With less motion asked for, or no JavaScript, it is never shown.
 */

/** A clock that runs down on the page (js/play.js), and loads it again at nought if it is asked to. */
function heist_clock(int $left, bool $reload = false): string
{
    $left = max(0, $left);
    return "<time data-left='{$left}'" . ($reload ? ' data-reload' : '') . '>' . ($left >= 3600 ? intdiv($left, 3600) . ':' . sprintf('%02d', intdiv($left % 3600, 60)) : intdiv($left, 60)) . ':' . sprintf('%02d', $left % 60) . '</time>';
}

/** What is said while they wait, by whose part it is. */
const MCC_HEIST_HUSH = [
    'mastermind' => ['Nobody says a word. That was the plan.', 'Somebody looks at a watch. Then at another watch.', 'It worked on paper. The paper is in the river.', 'You count to ten. You have never counted so slowly.', 'A telephone rings twice, and stops.'],
    'muscle' => ['Something gives. It might be the door.', 'Four people hold one breath.', 'A dog barks, two streets off. Then it does not.', 'That was louder in here than it was in your head.', 'Somebody\'s knee cracks. Nobody laughs.'],
    'safecracker' => ['One click. There should be three.', 'A drop of sweat, and it is allowed to fall.', 'Everybody looks at the same pair of hands.', 'The dial goes round once more, on its own time.', 'You can hear the building thinking.'],
    'driver' => ['The key turns. The engine considers it.', 'A pair of headlamps comes round the corner. They are only headlamps, so far.', 'Everybody in. One door does not want to shut.', 'The light at the corner is red. It has been red for a year.', 'Do not run. Do not walk like somebody who is not running.'],
];

/** The section that is played, or '' when there is nothing to play. $c is the crew after the roll. */
function heist_breath(array $c): string
{
    global $userid;
    $l = $c['log'] ? $c['log'][count($c['log']) - 1] : null;
    $job = MCC_HEIST_JOBS[$c['job']];
    $phase = $l === null ? null : ($job['phases'][$l['phase']] ?? null);
    if ($phase === null || $c['state'] === 'bailed' || !isset($phase['ways'][$l['way']])) {
        return '';
    }
    $hot = $c['state'] === 'busted' && $l['ok'];                                   // it worked, and the heat ended it
    $ok = $l['ok'] && !$hot;
    $p = $l['phase'];
    $won = $c['state'] === 'won';
    $from = max(0, $c['heat'] - $l['heat']);
    $before = array_column(array_filter(array_slice($c['log'], 0, -1), fn (array $x): bool => !$x['ok']), 'phase');
    $stops = heist_drawing($c['job'])['stops'];
    [$x, $y] = $stops[$p];
    [$fx, $fy] = $p > 0 ? $stops[$p - 1] : [$x < 320 ? -30 : 670, $y + 30];
    $walk = '';
    $n = count($c['crew']);
    $i = 0;
    foreach ($c['crew'] as $m) {
        $at = $x + (int)round(($i - ($n - 1) / 2) * 27);
        $walk .= "<g class='hb-man" . ($m['userid'] === (int)$userid ? ' you' : ($m['userid'] === 0 ? ' hand' : '')) . "' style='--x:" . ($fx - $x) . 'px;--y:' . ($fy - $y) . "px;--n:{$i}'><path d='M" . ($at - 10) . ' ' . ($y + 46) . "v-17q0-10 10-10t10 10v17z'/><circle cx='{$at}' cy='" . ($y + 11) . "' r='7'/><path d='M" . ($at - 11) . ' ' . ($y + 7) . "h22M" . ($at - 6) . ' ' . ($y + 6) . "v-6h12v6' class='hat'/></g>";
        $i++;
    }
    $mark = "<g class='hb-ring'><circle cx='{$x}' cy='{$y}' r='26' pathLength='100'/></g><g class='hb-end " . ($ok ? 'ok' : 'bad') . "'><circle cx='{$x}' cy='{$y}' r='26'/><path d='" . ($ok ? 'M' . ($x - 11) . " {$y}l8 9 14-17" : 'M' . ($x - 9) . ' ' . ($y - 9) . 'l18 18m0-18l-18 18') . "'/></g>";
    $plan = str_replace('</svg>', $walk . $mark . '</svg>', heist_plan($c['job'], $p, $before));
    $hush = MCC_HEIST_HUSH[$phase['role']];
    $end = $hot ? 'It works, and it is far too loud.' : ($ok ? ($won ? 'You are through.' : 'It works.') : ($c['state'] === 'busted' ? 'Lights. All of them.' : 'It goes wrong.'));
    $ran = array_values(array_filter(heist_players($c), fn (array $m): bool => $m['did'] === 'ran'));
    $count = !$won ? '' : "<div class='hb-count'><span class='hb-bags'>" . str_repeat('<i>' . heist_bag() . '</i>', $n) . '</span><b data-count>' . money_formatter($c['take']) . '</b></div>'
        . ($ran ? "<p class='hb-gone'>" . (count($ran) > 1 ? 'Then you count the people.' : ($ran[0]['userid'] === (int)$userid ? 'Nobody has noticed that you are not there.' : 'Then you count the people. ' . e($ran[0]['name']) . ' is not there.')) . '</p>' : '');
    return "<section class='h-breath' hidden data-from='{$from}' data-to='{$c['heat']}' data-low='" . ($p === count($job['phases']) - 1 ? $from : min(99, $from + min($phase['ways'][$l['way']][3], $phase['ways'][$l['way']][4]))) . "' data-tone='" . ($ok ? 'card' : 'hit') . "'>"
        . "<div class='hb-scene'>{$plan}</div><div class='h-gauges'><div class='h-heat' style='--v:{$from}%'><span>Heat</span><i></i></div><button type='button' class='ghost hb-skip'>Skip</button></div>"
        . "<div class='hb-say'><h4>{$phase['ways'][$l['way']][0]}</h4><p class='hb-hush'>" . $hush[($c['id'] + $p * 3) % count($hush)] . "</p><p class='hb-told " . ($ok ? 'ok' : 'bad') . "'>{$end}</p>{$count}</div></section>";
}

function heist_bag(): string
{
    return "<svg viewBox='0 0 24 24' width='30' height='30' aria-hidden='true'><path d='M8 3h8l-2 4h-4z'/><path d='M10 7h4c5 4 7 8 6 12q-1 2-3 2H7q-2 0-3-2C3 15 5 11 10 7z'/></svg>";
}

/** What no promises means. $short leaves out the small print. */
function heist_terms(): string
{
    $pc = min(MCC_HEIST_RUN) . ' to ' . max(MCC_HEIST_RUN) . '%';
    return "<ul class='h-small'><li>At the last door each player chooses, in private: share, keep an eye on the others, or run with the bags. If the getaway fails, or you all walk away before it, nobody ever hears what anybody chose.</li>"
        . "<li>Somebody who runs, and gets clear, has {$pc} of every other share. It is the same money: nobody is paid more than the job was worth.</li>"
        . '<li>One watcher catches a runner ' . MCC_HEIST_CATCH[1] . ' times in 100, and more of them do better. It costs the runner ' . MCC_HEIST_CAUGHT_FINE . '% of their share, paid to whoever was watching. Watching costs ' . MCC_HEIST_WATCH . '% of your own.</li>'
        . '<li>What a runner takes is buried for ' . intdiv(MCC_HEIST_BURIED, 86400) . ' days. Beat them in a fight before then and your part of it is yours again.</li>'
        . '<li>Say nothing, and you share. Shares and runs are counted beside your name, for the next crew to read.</li></ul>';
}

/** The warning that stands wherever somebody could join such a crew. */
function heist_warning(): string
{
    return "<div class='h-warn'>" . ui_icon('alert', 20) . '<div><b>No promises.</b> Anybody in this crew may run with the bags at the end, and up to ' . max(MCC_HEIST_RUN) . '% of your share with them.<details><summary>How it works</summary>' . heist_terms() . '</details></div></div>';
}

/** Whoever asked for this player by name. $free: whether they could join now; otherwise it only says who is waiting. */
function heist_asked_html(array $asked, bool $free, callable $form): string
{
    $out = '';
    foreach ($asked as $id => $a) {
        $j = MCC_HEIST_JOBS[$a['job']];
        $open = $a['deal'] === 'open';
        $roles = '';
        foreach ($a['free'] as $r) {
            $roles .= "<button name='role' value='{$r}'>" . ui_icon(MCC_HEIST_ROLES[$r]['icon'], 18) . ($open ? 'No promises: ' : 'Join as ') . strtolower(MCC_HEIST_ROLES[$r]['name']) . '</button>';
        }
        $out .= '<li>' . art_face_img((int)$a['leader'], 64) . '<div><b>' . plate_name((int)$a['leader'], $a['username']) . " wants you for {$j['name']}</b><small>" . money_formatter(heist_stake($a['job'])) . " in the safe, {$j['brave']} brave. They will wait until " . heist_when((int)$a['until']) . '.' . ($open ? ' ' . heist_record((int)$a['fair'], (int)$a['ran']) . '.' : '') . '</small></div>'
            . ($open ? heist_warning() : '')
            . "<div class='h-answer'>" . ($free ? $form('join', $roles, ['crew' => $id, 'deal' => $a['deal']]) : '') . $form('refuse', "<button class='ghost'>No, thank you</button>", ['old' => $id]) . '</div></li>';
    }
    return $out === '' ? '' : "<section class='h-asked' id='asked'><h4>" . (count($asked) === 1 ? 'Somebody is asking for you' : 'People are asking for you') . "</h4><ul>{$out}</ul>" . ($free ? '' : '<p class="quiet">You would have to leave this crew first.</p>') . '</section>';
}

/** A moment, as somebody would say it: the hour today, or the day and the hour. */
function heist_when(int $at): string
{
    return date(date('Y-m-d', $at) === date('Y-m-d') ? 'H:i' : 'l H:i', $at);
}

/** The people a leader could ask, each with a button. $form makes the form round the lot. $deal shows how they behave without promises. */
function crewask_html(array $people, bool $deal, callable $form, string $list = 'h-people'): string
{
    if (!$people) {
        return "<p class='quiet'>Nobody to ask yet. Your friends, your gang and anybody you have done a heist with turn up here, when they have been about this week.</p>";
    }
    $rows = [];
    foreach ($people as $id => $p) {
        $known = $p['jobs'] > 0 ? "{$p['jobs']} job" . ($p['jobs'] === 1 ? '' : 's') . ' together' : 'Not worked together yet';
        $side = match (true) {
            $p['state'] === 'asked' => "<span class='tag gold'>Asked</span>",
            $p['state'] === 'no' => "<span class='tag'>Said no</span>",
            $p['busy'] > 0 => "<span class='tag'>In a crew</span>",
            default => "<button name='who' value='{$id}' class='ghost' aria-label='Ask " . e($p['name']) . "'>Ask</button>",
        };
        $rows[] = '<li>' . art_face_img($id, 40) . '<div><b>' . plate_name($id, $p['name']) . "</b><small>{$known}. Level {$p['level']}, " . (time() - $p['laston'] < 900 ? 'here now' : 'seen ' . notify_ago($p['laston']) . ' ago') . '.' . ($deal && $p['fair'] + $p['ran'] > 0 ? ' ' . heist_record($p['fair'], $p['ran']) . '.' : '') . '</small></div>' . $side . '</li>';
    }
    $more = count($rows) > 6 ? "<details class='h-more'><summary>" . (count($rows) - 6) . " more</summary><ul class='{$list}'>" . implode('', array_slice($rows, 6)) . '</ul></details>' : '';
    return $form('ask', "<ul class='{$list}'>" . implode('', array_slice($rows, 0, 6)) . "</ul>{$more}", [], 'h-asking');
}

/** What is in the ground, yours and other people's. */
function heist_buried_html(int $userid): string
{
    $b = heist_buried($userid);
    $out = '';
    foreach ($b['theirs'] as $r) {
        $out .= '<li>' . art_face_img((int)$r['runner'], 40) . '<div><b>' . plate_name((int)$r['runner'], $r['username']) . ' has ' . money_formatter((int)$r['amount']) . ' of yours</b><small>From ' . (MCC_HEIST_JOBS[$r['job']]['name'] ?? 'an old job') . '. Beat them in a fight before ' . heist_when((int)$r['until']) . " and it is yours again.</small></div><a class='btn' href='viewuser.php?u={$r['runner']}'>Find them</a></li>";
    }
    foreach ($b['mine'] as $r) {
        $out .= '<li><span class="h-spade">' . heist_bag() . '</span><div><b>' . money_formatter((int)$r['amount']) . ' of ' . e((string)$r['username']) . '\'s, in the ground</b><small>From ' . (MCC_HEIST_JOBS[$r['job']]['name'] ?? 'an old job') . '. Yours to dig up ' . heist_when((int)$r['until']) . ', if they have not beaten you in a fight by then.</small></div></li>';
    }
    return $out === '' ? '' : "<section class='h-buried'><h4>In the ground</h4><ul>{$out}</ul></section>";
}

/** The last door, where nothing was promised: the three things a player can do, or what they have done. */
function heist_quiet_html(array $c, int $userid, callable $form): string
{
    $players = heist_players($c);
    $me = $players[$userid];
    $n = count($players);
    $each = heist_split($c['take'], $c['outlay'], count($c['crew']), $n)['each'];
    $m = fn (int $pc): string => money_formatter(intdiv($each * $pc, 100));
    $left = heist_quiet_left($c);
    $head = "<section class='h-quiet'><h4>Before the last door</h4>";
    if ($me['quiet'] !== '') {
        $wait = array_filter($players, fn (array $p): bool => $p['quiet'] === '');
        return $head . '<p><b>You have made up your mind:</b> ' . ['share' => 'you share', 'watch' => 'you are watching them', 'run' => 'you run'][$me['quiet']] . '. Nobody else can see that, and it cannot be changed.</p><p class="quiet">Waiting for ' . implode(' and ', array_map(fn (array $p): string => e($p['name']), $wait)) . ', for ' . heist_clock($left, true) . ' at most. After that, whoever has said nothing shares.</p></section>';
    }
    $way = fn (string $k, string $icon, string $text): string => "<button name='quiet' value='{$k}' id='q-{$k}'><span class='h-pick'>{$icon}</span><span class='h-way'><b>" . MCC_HEIST_QUIETLY[$k] . "</b><span>{$text}</span></span></button>";
    return $head . '<p><b>Nobody here has promised anything.</b> Choose what you will do when you are through. The others are choosing too, and will only find out if you all get away. You have ' . heist_clock($left, true) . '; say nothing and you share.</p>'
        . $form('quietly', $way('share', heist_bag(), 'If everybody does, each of you has ' . money_formatter($each) . ', less whatever the getaway drops.')
            . $way('watch', ui_icon('eye', 30), 'You leave ' . $m(MCC_HEIST_WATCH) . ' behind. If somebody runs you catch them ' . MCC_HEIST_CATCH[1] . ' times in 100, and ' . $m(MCC_HEIST_CAUGHT_FINE) . ' of theirs goes to whoever was watching.')
            . $way('run', ui_icon('bolt', 30), 'Get clear and you have ' . $m(MCC_HEIST_RUN[$n]) . ($n > 2 ? ' of each other share' : ' of the other share') . ' as well, buried for ' . intdiv(MCC_HEIST_BURIED, 86400) . ' days while they look for you. Get caught and you lose ' . $m(MCC_HEIST_CAUGHT_FINE) . '.'), ['crew' => $c['id'], 'phase' => $c['phase']], 'h-ways h-three')
        . '</section>';
}

/** Afterwards: who did what, where nothing was promised. */
function heist_deeds_html(array $c, int $userid): string
{
    global $db;
    $players = heist_players($c);
    if (!array_filter(array_column($players, 'did'))) {
        return '';
    }
    $took = array_map('intval', array_column($db->all('SELECT `runner`, SUM(`amount`) AS `n` FROM `v4_heist_buried` WHERE `heist` = ? GROUP BY `runner`', [$c['id']]), 'n', 'runner'));
    $out = '';
    foreach ($players as $id => $m) {
        $you = $id === $userid;
        $name = $you ? 'You' : e($m['name']);
        $out .= "<li class='d-{$m['did']}'>" . art_face_img($id, 40) . '<span>' . match ($m['did']) {
            'ran' => "<b>{$name} ran</b>, with " . money_formatter($took[$id] ?? 0) . ' that ' . (count($players) === 2 ? 'was not ' : 'were other people\'s, not ') . ($you ? 'yours' : 'theirs') . '. It is buried until ' . heist_when($c['ended'] + MCC_HEIST_BURIED) . '.',
            'caught' => "<b>{$name} ran, and " . ($you ? 'were' : 'was') . ' caught</b> at the corner. It cost ' . MCC_HEIST_CAUGHT_FINE . '% of ' . ($you ? 'your' : 'their') . ' share.',
            'watched' => "<b>{$name} kept an eye out</b>, and left " . MCC_HEIST_WATCH . '% behind doing it.',
            default => "<b>{$name} shared</b>.",
        } . '</span></li>';
    }
    return "<h4>No promises</h4><ul class='h-deeds'>{$out}</ul>";
}

/** How often this player has been on a finished job with each of these. One query, or none. userid => jobs */
function heist_together(int $userid, array $ids): array
{
    global $db;
    $ids = array_values(array_diff($ids, [$userid]));
    return !$ids ? [] : array_map('intval', array_column($db->all('SELECT `y`.`userid`, COUNT(*) AS `n` FROM `v4_heist_crew` AS `x` INNER JOIN `v4_heist_crew` AS `y` ON `y`.`heist` = `x`.`heist` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `x`.`heist`
        WHERE `x`.`userid` = ? AND `h`.`ended` > 0 AND `y`.`userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') GROUP BY `y`.`userid`', [$userid, ...$ids]), 'n', 'userid'));
}
