<?php
declare(strict_types=1);
/**
 * LMCodes: the big scores. One page with as many faces as a job has: the board, the plan on its blueprint, the night,
 * getting away, the count, and how it went. Three more are always there: the take, the people, and the crew sheet. The
 * rules are in engine/mods/Score.php, the night in ScoreNight.php and the drawing in ScoreArt.php.
 *
 * An action sends the player back here with a redirect. score.php?peek=1 answers with the job's revision number, and
 * js/page/score.js asks for it every few seconds, so a crew sees what the others do.
 */
global $db, $ir, $userid, $h;
$nohdr = isset($_GET['peek']);
require_once('globals.php');
$me = score_me($userid);

if ($nohdr) {
    header('Content-Type: application/json');
    echo json_encode(['at' => $me['score'] . ':' . (int)$db->value('SELECT `rev` FROM `v4_scores` WHERE `id` = ?', [$me['score']], 0)]);
    exit;
}

/** The page's token, kept until it is used or ten minutes old, so a page refreshing itself does not spoil a press. */
function score_token(): string
{
    $t = $_SESSION['csrf_score'] ?? null;
    return is_array($t) && $t['issued'] > time() - 600 ? $t['token'] : request_csrf_code('score');
}

function score_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    return play_form('score.php', 'score', $inner, ['do' => $do] + $hidden, $class, score_token());
}

function score_time(int $left, bool $reload = true): string
{
    $left = max(0, $left);
    if ($left >= 86400) {
        return intdiv($left, 86400) . ' days, ' . intdiv($left % 86400, 3600) . ' hours';
    }
    return "<time data-left='{$left}'" . ($reload ? ' data-reload' : '') . '>' . ($left >= 3600 ? intdiv($left, 3600) . ':' . sprintf('%02d', intdiv($left % 3600, 60)) : intdiv($left, 60)) . ':' . sprintf('%02d', $left % 60) . '</time>';
}

function score_said(string $tone, string $title, string $text = '', array $gains = []): void
{
    $_SESSION['score_said'] = play_outcome($tone, $title, $text, $gains);
}

if (isset($_POST['do'])) {
    $id = in_int('score', 0, $_POST);
    $do = in_str('do', 12, '', $_POST);
    $slot = in_int('slot', 0, $_POST);
    $prep = in_str('prep', 10, '', $_POST);
    $to = 'score.php';
    $list = fn (string $k): array => array_values(array_filter(is_array($_POST[$k] ?? null) ? $_POST[$k] : [], 'is_string'));
    if (!verify_csrf_code('score', in_str('verf', 64, '', $_POST))) {
        $_SESSION['score_said'] = play_expired();
    } elseif ($id !== 0 && $id !== $me['score'] && !in_array($do, ['join', 'refuse'], true)) {
        score_said('info', 'Not your job', 'You are not in that crew any more.');
    } else {
        $got = null;
        $treat = is_array($_POST['treat'] ?? null) ? $_POST['treat'] : [];
        $why = match ($do) {
            'open' => score_take_on($userid, in_str('job', 12, '', $_POST), in_str('rule', 8, '', $_POST), in_str('share', 8, 'none', $_POST)),
            'join' => score_join($userid, $id),
            'hire' => score_hire($userid, $id, in_str('who', 10, '', $_POST)),
            'ask' => score_invite($userid, $id, in_int('who', 0, $_POST)),
            'refuse' => crewask_refuse('score', $userid, $id),
            'drop' => score_drop($userid, $id, $slot),
            'share' => score_share($userid, $id, in_str('share', 8, '', $_POST)),
            'leave' => score_leave($userid, $id),
            'look' => score_look($userid, $id, in_str('close', 1, '', $_POST) === '1', $got),
            'prep' => score_prep($userid, $id, $prep, false, in_str('with', 12, '', $_POST)),
            'buy' => score_prep($userid, $id, $prep, true),
            'hand' => score_prep_done($userid, $id, $prep),
            'without' => score_prep_drop($userid, $id, $prep),
            'brief' => score_brief($userid, $id, $slot, in_str('way', 6, '', $_POST), in_str('when', 6, '', $_POST), $list('orders'), in_str('stand', 6, '', $_POST)),
            'go' => score_go($userid, $id),
            'next' => score_next($userid, $id, in_int('beat', -1, $_POST), in_str('far', 1, '', $_POST) === '1'),
            'choose' => score_choose($userid, $id, in_int('no', 0, $_POST), in_str('way', 8, '-', $_POST)),
            'stand' => score_choose($userid, $id, in_int('no', 0, $_POST), ''),
            'whisper' => score_whisper($userid, $id, in_int('beat', -1, $_POST), $slot, in_str('order', 8, '', $_POST)),
            'count' => score_count($userid, $id, $treat),
            'fence' => score_fence($userid, in_int('piece', 0, $_POST), $got),
            'hang', 'fetch' => score_hang($userid, in_int('piece', 0, $_POST), $do === 'hang'),
            'bail' => score_bail($userid, in_str('who', 10, '', $_POST)),
            'close' => $db->exec('UPDATE `v4_score_players` SET `report` = 0 WHERE `userid` = ?', [$userid]) >= 0 ? null : '',
            default => 'That is not something you can do here.',
        };
        $to .= match ($do) {
            'open' => $why !== null && in_array($j = in_str('job', 12, '', $_POST), MCC_SCORE_JOBS, true) ? "?job={$j}" : '',
            'fence', 'hang', 'fetch' => '?see=take',
            'bail' => '?see=people',
            'brief' => "?who={$slot}",
            default => '',
        };
        if ($why !== null) {
            score_said('info', 'No go', e($why));
        } elseif ($do === 'ask') {
            score_said('info', 'Asked', 'They have been told. You will hear when they answer.');
        } elseif ($do === 'refuse') {
            score_said('info', 'No, thank you', 'They have been told.');
        } elseif ($do === 'look') {
            $l = MCC_SCORE_LOOKS[$got['when']];
            $got['ok'] ? score_said('win', $got['new'] ? 'It goes on the plan' : 'Nothing you did not know', $got['new'] ? "{$l[$got['level']]}." . ($got['level'] === 2 ? ' That is all there is to see at this hour.' : '') : '')
                : score_said('lose', 'You were noticed', 'Somebody looked at you for one second too long. They will all be a little more awake now.');
        } elseif ($do === 'fence') {
            score_said('win', 'Sold', 'The fence holds it up to the light, and then puts it under the counter, where there is no light at all.', ['money' => (int)$got]);
        } elseif ($do === 'bail') {
            score_said('win', 'Out', 'Nobody says thank you on the steps. It is not that they are not.');
        }
        $_SESSION['score_moved'] = $why === null && in_array($do, ['next', 'choose', 'stand'], true) ? $do : '';
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $to, true, 303);
    exit;
}

score_tick(null, $userid);
$said = (string)($_SESSION['score_said'] ?? '');
$moved = (string)($_SESSION['score_moved'] ?? '');
unset($_SESSION['score_said'], $_SESSION['score_moved']);
$see = in_choice('see', ['', 'take', 'people', 'sheet'], '', $_GET);
$s = $see === '' ? score_load($me['score']) : null;
if ($s !== null && $s['state'] === 'away') {
    score_lost_them($s['id']);
    $s = score_load($me['score']);
}
$busy = $me['score'] > 0;
echo '<h3>Big Scores</h3>' . $said . "<nav class='tabs s-tabs' aria-label='Big scores'>";
foreach (['' => $busy ? 'The job' : 'The board', 'take' => 'The take', 'people' => 'People', 'sheet' => 'Crew sheet'] as $k => $word) {
    echo "<a href='score.php" . ($k === '' ? '' : "?see={$k}") . "'" . ($see === $k ? " class='on' aria-current='page'" : '') . ">{$word}</a>";
}
echo '</nav>';

$now = time();
$signed = fn (int $n): string => $n >= 0 ? "+{$n}" : '&minus;' . abs($n);
$skills = fn (array $points): string => "<span class='s-skills'>" . implode('', array_map(fn (string $k, int $n): string => "<span class='" . ($n >= 8 ? 'hi' : ($n < 0 ? 'lo' : '')) . "'>{$k} <b>" . $signed($n) . '</b></span>', array_column(MCC_SCORE_SKILLS, 1), $points)) . '</span>';
$face = fn (string $who): string => art_face_img(700000100 + (int)array_search($who, array_keys(score_people()), true) * 37, 48);
$regard = fn (int $r): string => $r >= 6 ? 'Would do it for nothing. Do not say so.' : ($r >= 3 ? 'Likes working with you' : ($r >= 1 ? 'You were fair once' : ($r === 0 ? 'Does not know you' : ($r >= -3 ? 'Counts it twice, with you' : 'Has not forgiven you'))));

// ---- the take: what is under the bed, and what is on the wall
if ($see === 'take') {
    $all = score_loot($userid);
    $heat = heat_facts($userid)['level'];
    $want = score_wanted();
    $words = ['stone' => 'stones', 'picture' => 'pictures', 'paper' => 'papers', 'metal' => 'metal', 'curio' => 'curiosities'];
    echo "<p class='lede'>A thing everybody is looking for is worth " . MCC_SCORE_FENCE[0] . " cents on the dollar the day you take it, and more for each day it is left alone. Today there is a buyer for {$words[$want]}." . ($heat > 0 ? " You are at heat {$heat}, and the fence takes something off for that." : '') . '</p>';
    echo '<h4>Under the bed</h4>';
    if (!$all['bag']) {
        echo "<p class='quiet'>Dust, and one shoe.</p>";
    } else {
        echo "<ul class='s-loot'>";
        foreach ($all['bag'] as $r) {
            $rate = score_fence_rate($r, $heat);
            $days = max(0, (int)ceil((100 - MCC_SCORE_FENCE[0]) / MCC_SCORE_FENCE[1]) - intdiv($now - (int)$r['got'], 86400));
            echo '<li>' . score_picture($r['sort']) . '<div><b>' . e($r['name']) . '</b><small>' . e(score_place($r['job'])['name']) . ", worth " . money_formatter((int)$r['worth']) . ($days > 0 ? ". Cold in {$days} day" . ($days === 1 ? '' : 's') : '. Stone cold') . ($r['sort'] === $want ? ". <span class='tag good'>wanted today</span>" : '') . "</small><span class='bar' aria-hidden='true'><i style='--v:{$rate}%'></i></span></div>"
                . score_form('fence', '<button>Sell for ' . money_formatter(intdiv((int)$r['worth'] * $rate, 100)) . "</button><small>{$rate}% of it</small>", ['piece' => $r['id']]) . score_form('hang', "<button class='ghost'>Hang it at home</button>", ['piece' => $r['id']]) . '</li>';
        }
        echo '</ul>';
    }
    $crowns = array_values(array_filter($all['wall'], fn ($r) => $r['sort'] === 'crown'));
    echo '<h4>On the wall at home</h4>' . ($all['wall'] ? "<ul class='s-hung'>" : "<p class='quiet'>A nail. The famous thing from each place goes here, one of each, and is never for sale. Each makes heists pay one percent more, because people have heard of you.</p>");
    foreach ($all['wall'] as $r) {
        echo "<li class='" . ($r['sort'] === 'crown' ? 'crown' : '') . "'>" . score_picture($r['sort'], $r['job']) . '<b>' . e($r['name']) . '</b><small>' . ($r['sort'] === 'crown' ? e(score_place($r['job'])['trophy'][1]) : e(score_place($r['job'])['name'])) . '</small>'
            . ($r['sort'] === 'crown' ? '' : score_form('fetch', "<button class='ghost'>Take it down</button>", ['piece' => $r['id']])) . '</li>';
    }
    echo $all['wall'] ? "</ul><p class='quiet'>" . count($crowns) . ' of ' . count(MCC_SCORE_JOBS) . " famous things. Heists and big scores pay you " . count($crowns) . "% more for them. Visitors to <a href='home.php'>your place</a> see all of it.</p>" : '';
    $h->endpage();
    exit;
}

// ---- the people
if ($see === 'people') {
    $know = score_memory($userid);
    $week = score_offers((int)$ir['level'], $know);
    echo "<p class='lede'>They work for a cut. Each of them remembers how you treated them: it changes what they ask, how well they work, whether they come, and what they tell the police.</p><ul class='s-people'>";
    foreach (score_people() as $who => $p) {
        $m = $know[$who] ?? null;
        if ($p['from'] > (int)$ir['level'] && $m === null) {
            continue;
        }
        $r = (int)($m['regard'] ?? 0);
        $t = score_terms($who, $r);
        $cell = max(0, (int)($m['cells'] ?? 0) - $now);
        $say = $m === null ? '' : ($p['says'][['more' => 1, 'fair' => 1, 'bail' => 1, 'short' => 2, 'cell' => 3, 'left' => 3][$m['last']] ?? 0] ?? '');
        echo '<li>' . $face($who) . "<div><b>{$p['name']}</b> <span class='quiet'>{$p['trade']}, {$t['cut']}%</span><p>" . e($p['is']) . ' ' . e($p['quirk_text']) . '</p>' . $skills($t['points']) . '<small>' . $regard($r) . ($m === null ? '' : '. ' . (int)$m['jobs'] . ((int)$m['jobs'] === 1 ? ' job' : ' jobs') . ' with you') . '.</small>' . ($say === '' ? '' : '<q>' . e(trim($say, '"')) . '</q>') . "</div><div class='s-do'>"
            . ($cell > 0 ? "<span class='tag bad'>in a cell</span><small>" . score_time($cell, false) . '</small>' . score_form('bail', '<button>Get them out, ' . money_formatter(score_bail_price($who, (int)$ir['level'])) . '</button>', ['who' => $who])
                : "<span class='tag" . (isset($week[$who]) && $t['comes'] ? ' good' : '') . "'>" . (!$t['comes'] ? 'will not come' : (isset($week[$who]) ? 'about this week' : 'away this week')) . '</span>') . '</div></li>';
    }
    echo '</ul>';
    $more = count(array_filter(score_people(), fn ($p) => $p['from'] > (int)$ir['level']));
    echo $more > 0 ? "<p class='quiet'>There are {$more} more who have not heard of you yet.</p>" : '';
    $h->endpage();
    exit;
}

// ---- the crew sheet
if ($see === 'sheet') {
    $sheet = score_sheet($userid);
    $first = array_column($db->all('SELECT `f`.`job`, `f`.`userid`, `u`.`username` FROM `v4_score_first` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid`'), null, 'job');
    echo "<p class='lede'>What you have done, and how well. Do a place at least \"Loud\" and you can do it again a harder way, for 15% more. A place done all five ways is finished.</p><div class='s-scroll'><table class='s-sheet'><thead><tr><th scope='col'>The place</th><th scope='col'>As it is</th>";
    foreach (MCC_SCORE_RULES as $r) {
        echo "<th scope='col'>{$r[0]}</th>";
    }
    echo "<th scope='col'>Best</th></tr></thead><tbody>";
    foreach (MCC_SCORE_JOBS as $job) {
        $p = score_place($job);
        $mine = $sheet[$job] ?? [];
        echo "<tr><th scope='row'><a href='score.php?job={$job}'>{$p['name']}</a><small>" . (isset($first[$job]) ? e($p['trophy'][0]) . ' was first taken by ' . e((string)($first[$job]['username'] ?? 'somebody')) : e($p['trophy'][0]) . ' has never been taken') . '</small></th>';
        foreach (['', ...array_keys(MCC_SCORE_RULES)] as $rule) {
            $g = $mine[$rule] ?? null;
            echo '<td' . ($g !== null && $g['grade'] >= 3 ? " class='g{$g['grade']}'" : '') . '>' . ($g === null ? "<span class='sr'>not yet</span>&middot;" : MCC_SCORE_GRADES[$g['grade']] . ($g['times'] > 1 ? " <small>{$g['times']} times</small>" : '')) . '</td>';
        }
        echo '<td>' . ($mine ? money_formatter(max(array_column($mine, 'best'))) : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
    $past = $db->all("SELECT `s`.`id`, `s`.`job`, `s`.`rule`, `s`.`result`, `s`.`ended` FROM `v4_score_crew` AS `c` INNER JOIN `v4_scores` AS `s` ON `s`.`id` = `c`.`score` AND `s`.`state` = 'done' WHERE `c`.`userid` = ? ORDER BY `s`.`id` DESC LIMIT 10", [$userid]);
    if ($past) {
        echo "<h4>The last ones</h4><ul class='s-past'>";
        foreach ($past as $r) {
            $x = json_decode($r['result'], true);
            echo "<li><a href='score.php?view={$r['id']}'>" . score_place($r['job'])['name'] . '</a><span>' . MCC_SCORE_GRADES[$x['grade']] . ($r['rule'] !== '' ? ', ' . strtolower(MCC_SCORE_RULES[$r['rule']][0]) : '') . '</span><b>' . money_formatter($x['players'][$userid]['cash'] ?? 0) . '</b><small>' . date('j M', (int)$r['ended']) . '</small></li>';
        }
        echo '</ul>';
    }
    $h->endpage();
    exit;
}

/** The story of a night, the newest beat first while it is going on. */
$story = function (array $n, bool $newest): string {
    $by = [];
    foreach ($n['log'] as $l) {
        $by[$l[0]][] = $l;
    }
    $out = '';
    foreach ($newest ? array_reverse($by, true) : $by as $beat => $lines) {
        $out .= "<li><time>" . score_clock(['beat' => $beat] + $n) . '</time><div>';
        foreach ($lines as $l) {
            $out .= "<p class='t-{$l[2]}'>" . (isset($l[3]) ? '<b>' . e($l[3]) . ':</b> ' . lcfirst(e($l[4])) . ($l[5] < 100 ? " <span class='tag " . ($l[2] === 'good' ? 'good' : 'bad') . "'>{$l[5]}%, " . ($l[2] === 'good' ? 'came off' : 'did not') . '</span> ' : '. ') : '') . e($l[1]) . '</p>';
        }
        $out .= '</div></li>';
    }
    return "<ol class='s-log'>{$out}</ol>";
};
$men = fn (array $n): array => array_map(fn (array $m): array => ['at' => $m['at'], 'from' => $m['from'], 'st' => $m['st'], 'you' => $m['u'] === (int)$userid], $n['men']);
$looks = fn (array $n, bool $slide): array => ['men' => $men($n), 'guards' => $n['guards'], 'open' => $n['open'], 'left' => $n['left'], 'crown' => $n['crown'] === 'there' || $n['crown'] === 'left', 'cams' => $n['cams'] && $n['beat'] >= $n['blind'], 'vault' => min(1, $n['vault'] / score_place($n['job'])['vault']['work']), 'moved' => $slide];

// ---- how it went
$view = $s === null ? (in_int('view', 0, $_GET) ?: $me['report']) : 0;
$done = $view > 0 ? score_load($view) : null;
if ($done !== null && $done['state'] === 'done' && isset(score_players($done)[$userid])) {
    $p = score_place($done['job']);
    $n = $done['night'];
    $r = $done['result'];
    $x = $r['players'][$userid];
    $line = ['caught' => 'They have your fingerprints, your hat, and you.', 'other' => ''][$x['st'] === 'caught' ? 'caught' : 'other'];
    $words = [1 => 'You went in with a plan and came out without one. It happens to everybody, once.', 2 => 'It was not pretty. But you are out here, and some of it is out here with you.', 3 => 'They will be talking about the bells for a week. They will not be talking about you, much.', 4 => 'In and out. One or two people heard something. Nobody can say what.', 5 => 'It will be Tuesday before anybody opens that door. They will think that they have gone mad.'];
    echo play_outcome($r['grade'] === 5 ? 'jackpot' : ($r['grade'] >= 3 ? 'win' : ($r['grade'] === 2 ? 'info' : 'lose')), MCC_SCORE_GRADES[$r['grade']], $words[$r['grade']] . ($line === '' ? '' : " {$line}"), ['money' => $x['cash'], 'exp' => $x['exp'], 'jail' => $x['jail'], 'hospital' => $x['hospital']]);
    if ($x['crown']) {
        echo "<section class='s-prize'>" . score_picture('crown', $done['job']) . '<div><h4>' . e($p['trophy'][0]) . '</h4><p>' . e($p['trophy'][1]) . '</p><p>' . ($r['first'] ? 'Nobody has ever had it out of the building before. ' : '') . "It is on your wall. <a href='score.php?see=take'>Look at it</a></p></div></section>";
    }
    if ($x['pieces'] > 0) {
        echo "<p class='s-note'>" . ui_icon('crate', 18) . " <span>{$x['pieces']} piece" . ($x['pieces'] === 1 ? '' : 's') . " of it went under your bed. Leave them to cool, and the fence pays more. <a href='score.php?see=take'>The take</a></span></p>";
    }
    echo "<div class='s-two'><div>" . score_blueprint($done['job'], $looks($n, false)) . score_legend() . "</div><div><h4>Who got what</h4><ul class='s-paid'>";
    foreach (score_players($done) as $uid => $m) {
        echo '<li><b>' . e($m['name']) . '</b><span>' . money_formatter($r['players'][$uid]['cash']) . ($r['players'][$uid]['pieces'] > 0 ? ' and ' . $r['players'][$uid]['pieces'] . ' to sell' : '') . '</span></li>';
    }
    foreach ($r['people'] as $c) {
        echo '<li><b>' . ($c['who'] === '' ? 'The one inside' : score_people()[$c['who']]['name']) . '</b><span>' . ($c['how'] === 'cell' ? 'in a cell' : money_formatter($c['paid']) . ['more' => ', and more than was agreed', 'fair' => '', 'short' => ', which is half'][$c['how']]) . '</span></li>';
    }
    echo '</ul>' . ($r['dropped'] > 0 ? "<p class='quiet'>{$r['dropped']} bag" . ($r['dropped'] === 1 ? '' : 's') . ' did not make it home.</p>' : '') . '</div></div><h4>The night, as it was</h4>' . $story($n, false);
    echo empty($n['film']) ? '' : "<p class='s-end'>" . replay_link('score', $done['id']) . '</p>';
    echo $me['report'] === $done['id'] ? score_form('close', '<button>Back to the board</button>', [], 's-end') : "<p class='s-end'><a class='btn ghost' href='score.php?see=sheet'>Back to the sheet</a></p>";
    $h->endpage();
    exit;
}

// ---- the board
if ($s === null) {
    $sheet = score_sheet($userid);
    $level = (int)$ir['level'];
    $open = array_values(array_filter(MCC_SCORE_JOBS, fn (string $j): bool => score_place($j)['level'] <= $level));
    $pick = in_choice('job', MCC_SCORE_JOBS, $open ? end($open) : MCC_SCORE_JOBS[0], $_GET);
    $p = score_place($pick);
    $rest = $me['free_at'] - $now;
    echo "<p class='lede'>One place, one night, and days of getting ready for it. Look it over, get what you need, tell everybody where to stand. Then go in, and find out what you forgot.</p>";
    if ($asked = score_asked($userid)) {
        echo "<h4 id='asked'>Somebody is asking for you</h4><ul class='s-crews s-asked'>";
        foreach ($asked as $c) {
            echo '<li>' . art_face_img((int)$c['leader'], 48) . '<div><b>' . e($c['username']) . ' wants you for ' . e(score_place($c['job'])['name']) . "</b><small>{$c['n']} of " . MCC_SCORE_CREW . ' so far' . ($c['rule'] !== '' ? '. ' . MCC_SCORE_RULES[$c['rule']][0] : '') . '. Days of planning, one night, equal shares for the players.</small></div>'
                . score_form('join', '<button>Join them</button>', ['score' => $c['id']]) . score_form('refuse', "<button class='ghost'>No, thank you</button>", ['score' => $c['id']]) . '</li>';
        }
        echo '</ul>';
    }
    echo "<div class='s-board'><section class='s-file'>" . score_blueprint($pick, ['known' => score_known($pick, [])]) . "<div><h4>{$p['name']}</h4><p class='s-seat'>" . e($p['seat']) . '.</p><p>' . e($p['text']) . '</p>';
    echo "<dl class='s-facts'><div><dt>In it, for one player</dt><dd>up to " . money_formatter(score_stake($pick)) . '</dd></div><div><dt>For four, each</dt><dd>up to ' . money_formatter(intdiv(score_stake($pick, 4), 4)) . '</dd></div><div><dt>Guards</dt><dd>' . count($p['guards']) . "</dd></div></dl><div class='s-prize'>" . score_picture('crown', $pick) . '<div><b>' . e($p['trophy'][0]) . '</b><p>' . e($p['trophy'][1]) . '</p></div></div>';
    if ($p['level'] > $level) {
        echo "<p class='s-note'>" . ui_icon('lock', 18) . " <span>Nobody will talk to you about this one before level {$p['level']}.</span></p>";
    } else {
        $rules = '';
        if (($sheet[$pick]['']['grade'] ?? 0) >= 3) {
            $rules = "<label for='s-rule'>How</label><select id='s-rule' name='rule'><option value=''>As it is</option>";
            foreach (MCC_SCORE_RULES as $k => $r) {
                $rules .= "<option value='{$k}'>{$r[0]}: " . lcfirst($r[1]) . ' +15%</option>';
            }
            $rules .= '</select>';
        }
        echo score_form('open', $rules . "<label for='s-share'>Who may join</label><select id='s-share' name='share'><option value='none'>Nobody. You and hired hands</option><option value='city'>Anybody in " . e(city_name((int)$ir['location'])) . '</option>' . ((int)$ir['gang'] > 0 ? "<option value='gang'>Your gang</option>" : '') . "</select><button>Start planning</button>", ['job' => $pick], 's-take');
    }
    echo $rest > 0 ? "<p class='quiet'>You are lying low after the last one. You can plan now, and go in " . score_time($rest) . '.</p>' : '';
    echo "</div></section><nav class='s-jobs' aria-label='Places'>";
    foreach (MCC_SCORE_JOBS as $j) {
        $q = score_place($j);
        $g = $sheet[$j]['']['grade'] ?? 0;
        echo "<a href='score.php?job={$j}'" . ($j === $pick ? " class='on' aria-current='true'" : '') . "><b>{$q['name']}</b>" . ($q['level'] > $level ? '<span>' . ui_icon('lock', 14) . " level {$q['level']}</span>" : '<span>' . ($g > 0 ? MCC_SCORE_GRADES[$g] : 'Not done') . '</span>') . '</a>';
    }
    echo '</nav></div>';
    $crews = score_crews($userid, (int)$ir['location'], (int)$ir['gang']);
    if ($crews) {
        echo "<h4>Crews that want somebody</h4><ul class='s-crews'>";
        foreach ($crews as $c) {
            $q = score_place($c['job']);
            echo '<li>' . art_face_img((int)$c['leader'], 48) . "<div><b>{$q['name']}</b><small>" . e($c['username']) . " leads, {$c['n']} of " . MCC_SCORE_CREW . ($c['share'] === 'gang' ? ', your gang' : '') . ($c['rule'] !== '' ? '. ' . MCC_SCORE_RULES[$c['rule']][0] : '') . '</small></div>' . ($q['level'] > $level ? "<span class='quiet'>level {$q['level']}</span>" : score_form('join', '<button>Join them</button>', ['score' => $c['id']])) . '</li>';
        }
        echo '</ul>';
    }
    echo "<p class='quiet'>Something smaller, for tonight? <a href='heist.php'>Heists</a></p>";
    $h->endpage();
    exit;
}

$p = score_place($s['job']);
$leads = $s['leader'] === (int)$userid;
$players = score_players($s);
$hid = ['score' => $s['id']];
echo "<div data-score-live='{$s['id']}:{$s['rev']}'>";
$end = function () use ($h): never {
    echo '</div>';
    $h->endpage();
    exit;
};

// ---- the plan
if ($s['state'] === 'plan') {
    $known = score_known($s['job'], $s['looks']);
    $ready = score_ready($s);
    $plans = score_plans($s);
    $n = score_set_out($s, array_keys($s['prep']));
    $f = score_forecast($n, $known['guards'], $known['cams']);
    $phase = art_phase();
    $here = (int)$ir['location'] === $s['city'];
    $seen = array_sum(array_intersect_key($s['looks'], MCC_SCORE_LOOKS));
    echo "<div class='s-head'><h4>{$p['name']}</h4><p>" . e($p['text']) . ($s['rule'] !== '' ? ' <b>' . MCC_SCORE_RULES[$s['rule']][0] . '.</b> ' . MCC_SCORE_RULES[$s['rule']][1] : '') . '</p></div>';
    // the blueprint, and a run of the plan over it
    $rows = $spots = [];
    foreach ($f['rows'] as $i => $r) {
        $rows["m{$i}"] = $r;
    }
    foreach ($f['guards'] as $k => $r) {
        $rows["g{$k}"] = $r;
    }
    $first = [];
    foreach ($s['crew'] as $i => $m) {
        $first[$i] = ['at' => $p['ways'][$plans[$i]['way']]['room'], 'from' => '', 'st' => $plans[$i]['orders'] === ['van'] ? 'van' : 'in', 'you' => $m['userid'] === (int)$userid];
    }
    echo "<div class='s-paper' data-run='" . e((string)json_encode($rows)) . "'>" . score_blueprint($s['job'], ['known' => $known, 'men' => $first, 'guards' => array_intersect_key($n['guards'], array_flip($known['guards'])), 'rounds' => $known['guards']]) . "<div class='s-run' hidden><button type='button' class='ghost' data-play-run>Run it through</button><input type='range' min='1' max='{$f['beats']}' value='1' aria-label='Time of night' /><output>23:15</output></div>" . score_legend() . '</div>';
    $gaps = [];
    if (!$known['guards']) {
        $gaps[] = 'You do not know where the guards walk';
    }
    if (!$known['cams']) {
        $gaps[] = 'or where the cameras are';
    }
    // who is where, beat by beat
    echo "<h4>If nothing goes wrong</h4><p>" . ($f['late'] ? '<b>There is not enough night for this.</b> Somebody is still inside at ' . score_clock(['beat' => $n['end']]) . '. ' : 'Everybody is out by ' . score_clock(['beat' => $f['beats']]) . ', with ' . $f['bags'] . ' of ' . array_sum(array_column($p['loot'], 'bags')) . ' bags. ')
        . ($f['clash'] ? '<b>' . count($f['clash']) . ' time' . (count($f['clash']) === 1 ? '' : 's') . '</b> somebody walks into something you already know about. ' : 'Nobody meets anything that you know about. ') . ($gaps ? implode(', ', $gaps) . '.' : '') . '</p>';
    $clash = [];
    foreach ($f['clash'] as $c) {
        $clash[$c['man']][$c['beat']] = $c['guard'] < 0 ? 'camera' : $p['guards'][$c['guard']]['name'] ?? 'the extra man';
    }
    echo "<div class='s-scroll'><table class='s-when'><thead><tr><th scope='col'><span class='sr'>Who</span></th>";
    for ($b = 1; $b <= $f['beats']; $b++) {
        echo "<th scope='col'>" . ($b % 4 === 0 ? substr(score_clock(['beat' => $b]), 0, -3) : "<span class='sr'>" . score_clock(['beat' => $b]) . '</span>') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($s['crew'] as $i => $m) {
        echo "<tr><th scope='row'><i class='s-no'>{$i}</i> " . e($m['name']) . '</th>';
        for ($b = 1; $b <= $f['beats']; $b++) {
            $r = $f['rows'][$i][$b];
            $hit = $clash[$i][$b] ?? '';
            echo "<td class='" . (strlen($r) === 1 ? 'in' : 'no') . ($hit !== '' ? ' hit' : '') . "'" . ($hit !== '' ? " title='" . e($hit) . "'" : '') . '>' . (strlen($r) === 1 ? $r . ($hit !== '' ? "<span class='sr'> meets " . e($hit) . '</span>' : '') : "<span class='sr'>" . ['wait' => 'waiting', 'out' => 'out', 'van' => 'at the wheel'][$r] . '</span>') . '</td>';
        }
        echo '</tr>';
    }
    foreach ($known['guards'] as $k) {
        echo "<tr class='g'><th scope='row'><i class='s-no g'>" . chr(65 + $k) . '</i> ' . e($p['guards'][$k]['name']) . '</th>';
        for ($b = 1; $b <= $f['beats']; $b++) {
            echo '<td>' . ($f['guards'][$k][$b] ?: '') . '</td>';
        }
        echo '</tr>';
    }
    echo "</tbody></table></div><p class='quiet'>Letters are rooms. A ringed one is where somebody walks into a guard, or a camera.</p>";

    // the crew and their orders
    $which = in_int('who', 0, $_GET);
    $orders = score_orders($s['job'], $known['rooms']);
    $ways = score_ways_in(array_keys($s['prep']));
    echo '<h4>The crew</h4><div class=\'s-crew\'>';
    foreach ($s['crew'] as $i => $m) {
        $is = $m['userid'] === 0 ? score_people()[$m['who']] : null;
        $may = $leads || $m['userid'] === (int)$userid;
        $o = $plans[$i];
        echo "<details class='s-man'" . ($which === $i ? ' open' : '') . "><summary><i class='s-no'>{$i}</i>" . ($is === null ? art_face_img($m['userid'], 48) : $face($m['who'])) . '<span><b>' . e($m['name']) . ($m['userid'] === (int)$userid ? ' (you)' : '') . '</b><small>' . ($is === null ? ($m['userid'] === $s['leader'] ? 'Leads' : 'Player') : "{$is['trade']}, {$m['cut']}% of it") . ($m['jail'] > 0 ? ', in jail' : ($m['hospital'] > 0 ? ', in hospital' : '')) . "</small></span><span class='s-told'>" . e($orders[$o['orders'][0]] ?? 'No orders') . ($o['set'] ? '' : ' <small>(their own idea)</small>') . '</span></summary><div>';
        echo $skills($m['points']) . ($is === null ? '' : '<p>' . e($is['quirk_text']) . '</p>');
        if ($may) {
            $opt = fn (array $all, string $on): string => implode('', array_map(fn ($k, $v): string => "<option value='{$k}'" . ((string)$k === $on ? ' selected' : '') . '>' . e($v) . '</option>', array_keys($all), $all));
            $wayin = [];
            foreach ($ways as $w) {
                $wayin[$w] = $p['ways'][$w]['name'];
            }
            $in = "<div class='s-set'><label>In by<select name='way'>" . $opt($wayin, $o['way']) . '</select></label><label>Goes in<select name=\'when\'>' . $opt(['0' => 'at 23:15, first', '1' => 'at 23:30', '2' => 'at 23:45', '3' => 'at 0:00', '4' => 'at 0:15', '6' => 'at 0:45', '8' => 'at 1:15', '10' => 'at 1:45', 'cams' => 'when the cameras are off', 'vault' => 'when the vault is open'], $o['when'])
                . '</select></label><label>If they meet a guard and you are not there<select name=\'stand\'>' . $opt(($m['quirk'] === 'proud' ? [] : ['hide' => 'Hide']) + ['talk' => 'Talk', 'back' => 'Back out'] + ($m['quirk'] === 'gentle' ? [] : ['hit' => 'Put them down']), $m['stand']) . '</select></label></div><ol class=\'s-orders\'>';
            $can = isset($s['prep']['van']) ? $orders : array_diff_key($orders, ['van' => 0]);
            for ($k = 0; $k < MCC_SCORE_ORDERS; $k++) {
                $in .= "<li><select name='orders[]' aria-label='Order " . ($k + 1) . "'><option value=''>" . ($k === 0 ? 'Nothing' : 'Then nothing more') . '</option>' . $opt($can, $o['orders'][$k] ?? '') . '</select></li>';
            }
            echo score_form('brief', $in . '</ol><button>' . ($o['set'] ? 'Change their orders' : 'Give these orders') . '</button>', $hid + ['slot' => $i]);
        } else {
            echo '<ol>' . implode('', array_map(fn ($x) => '<li>' . e($orders[$x] ?? '') . '</li>', $o['orders'])) . '</ol>';
        }
        echo ($leads && $m['userid'] !== (int)$userid ? score_form('drop', "<button class='ghost'>Send " . e($m['name']) . ' away</button>', $hid + ['slot' => $i]) : '') . '</div></details>';
    }
    echo '</div>';
    if ($leads && count($s['crew']) < MCC_SCORE_CREW) {
        $people = array_diff_key(crewask_company($userid, 'score', $s['id'], $p['level']), score_players($s));
        echo "<details class='s-hire'><summary>Ask a player by name</summary>" . crewask_html($people, false, fn (string $do, string $in): string => score_form($do, $in, $hid), 's-crews s-ask') . '</details>';
        $offers = array_diff_key(score_offers((int)$ir['level'], score_memory($userid)), array_flip(array_column($s['crew'], 'who')));
        echo "<details class='s-hire'" . (count($s['crew']) === 1 ? ' open' : '') . '><summary>Hire somebody (' . (MCC_SCORE_CREW - count($s['crew'])) . " free)</summary><ul class='s-people'>";
        foreach ($offers as $who => $o) {
            $is = score_people()[$who];
            echo '<li>' . $face($who) . "<div><b>{$is['name']}</b> <span class='quiet'>{$is['trade']}</span><p>" . e($is['quirk_text']) . '</p>' . $skills($o['points']) . '<small>' . $regard($o['regard']) . ".</small></div><div class='s-do'>"
                . ($o['cells'] > 0 ? "<span class='tag bad'>in a cell</span><a href='score.php?see=people'>Get them out</a>" : (!$o['comes'] ? "<span class='tag bad'>will not come</span>" : score_form('hire', "<button>Hire for {$o['cut']}%</button>", $hid + ['who' => $who]))) . '</div></li>';
        }
        echo '</ul>' . score_form('share', "<label for='s-share'>Players who may join</label><select id='s-share' name='share'>" . implode('', array_map(fn ($k, $v) => "<option value='{$k}'" . ($s['share'] === $k ? ' selected' : '') . ">{$v}</option>", array_keys($x = ['none' => 'Nobody', 'city' => 'Anybody in ' . e(city_name($s['city']))] + ((int)$ir['gang'] > 0 ? ['gang' => 'Your gang'] : [])), $x)) . "</select><button class='ghost'>Set</button>", $hid, 's-take') . '</details>';
    }

    // looking it over
    echo '<h4>Look it over</h4>';
    if ($s['rule'] === 'blind') {
        echo "<p class='quiet'>Not this time. That was the point.</p>";
    } else {
        $can = score_look_chance($players[$userid], heat_facts($userid)['level']);
        echo "<p>Each hour of the day shows a different part of it. You can go once at each.</p><ul class='s-looks'>";
        foreach (MCC_SCORE_LOOKS as $k => [$name, $a, $b]) {
            $l = (int)($s['looks'][$k] ?? 0);
            echo "<li class='" . ($k === $phase ? 'now' : '') . "'><b>{$name}</b><span>" . ui_icon($l >= 1 ? 'check' : 'eye', 16) . " {$a}</span><span>" . ui_icon($l >= 2 ? 'check' : 'eye', 16) . " {$b}</span><small>" . ($l >= 2 ? 'Nothing more to see' : ($k === $phase ? 'It is that time now' : ['dawn' => '5:00 to 8:00', 'day' => '8:00 to 17:00', 'dusk' => '17:00 to 21:00', 'night' => '21:00 to 5:00'][$k])) . '</small>';
            if ($k === $phase && $l < 2) {
                echo $here ? score_form('look', "<button name='close' value='1'>From close to, {$can}%</button><button class='ghost' name='close' value='0'>From over the road</button>", $hid) : "<small>It is in " . e(city_name($s['city'])) . ", and you are not. <a href='monorail.php'>Travel</a></small>";
            }
            echo '</li>';
        }
        echo "</ul><p class='quiet'>Over the road is safe, and shows one line at a time. Close to shows both, or gets you noticed." . ($s['wary'] > 0 ? " You have been noticed {$s['wary']} time" . ($s['wary'] === 1 ? '' : 's') . '. The alarm starts at ' . $s['wary'] * 6 . '.' : '') . '</p>';
    }

    // getting ready
    echo '<h4>Get ready</h4><p>' . count($s['prep']) . ' of ' . MCC_SCORE_PREPS . ' things in hand. Do them yourself, or pay, and wait ' . intdiv(MCC_SCORE_ERRAND, 3600) . " hours.</p><ul class='s-preps'>";
    $all = progress_all($userid);
    $cars = isset($s['prep']['van']) ? [] : motors_cars($userid);
    $friends = isset($s['prep']['insider']) ? [] : array_filter(phone_contacts($userid), fn (array $c): bool => $c['trust'] >= MCC_PHONE_FAVOUR[0]);
    foreach (MCC_SCORE_PREP as $k => [$name, $icon, $does, $_, $self, $how]) {
        $x = $s['prep'][$k] ?? null;
        $price = score_prep_price($s['job'], $k);
        $one = $hid + ['prep' => $k];
        $have = $x !== null && ($x['done'] ?? 0) > 0 && $x['done'] <= $now;
        echo "<li class='" . ($have ? 'has' : ($x !== null ? 'on' : '')) . "'>" . ui_icon($have ? 'check' : $icon, 22) . "<div><b>{$name}" . (isset($x['name']) ? ': ' . e($x['name']) : '') . "</b><p>{$does}</p>";
        $act = '';
        if ($have) {
            echo '<small>Ready' . (count($players) > 1 ? ', by ' . e($players[$x['by']]['name'] ?? 'somebody') : '') . '.</small>';
        } elseif ($x !== null && ($x['done'] ?? 0) > 0) {
            echo '<small>On its way. ' . score_time($x['done'] - $now) . '.</small>';
        } elseif ($x !== null) {
            $did = max(0, min($self[1], (int)$x['by'] === (int)$userid ? ($all[$self[0]] ?? 0) - $x['base'] : 0));
            echo "<small>{$self[3]}: " . ((int)$x['by'] === (int)$userid ? "{$did} of {$self[1]}. <a href='{$self[2]}'>Go and do it</a>" : e($players[$x['by']]['name'] ?? 'Somebody') . ' is on it') . "</small><span class='bar' aria-hidden='true'><i style='--v:" . intdiv($did * 100, $self[1]) . "%'></i></span>";
            $act .= $did >= $self[1] ? score_form('hand', '<button>It is done</button>', $one) : '';
        } else {
            echo "<small>{$how}</small>";
        }
        if ($x === null && count($s['prep']) < MCC_SCORE_PREPS) {
            if ($k === 'van') {
                $act .= $cars ? score_form('prep', "<select name='with' aria-label='Which car'>" . implode('', array_map(fn ($c) => "<option value='{$c['id']}'>" . e(MCC_MOTORS_MODELS[$c['model']][0] ?? 'A car') . ', ' . (MCC_SCORE_CARS[MCC_MOTORS_MODELS[$c['model']][2] ?? ''] ?? 6) . ' bags, ' . $c['cond'] . '%' . (($run = motors_run_words($c)) !== '' ? ', ' . $run : '') . '</option>', $cars)) . '</select><button class="ghost">Use it</button>', $one) : "<a href='motors.php'>Your lock-up is empty</a>";
            } elseif ($k === 'insider') {
                $act .= $friends ? score_form('prep', "<select name='with' aria-label='Whose cousin'>" . implode('', array_map(fn ($w) => "<option value='{$w}'>" . e(phone_book()[$w]['name']) . '</option>', array_keys($friends))) . '</select><button class="ghost">Ask</button>', $one) : "<a href='phone.php'>Nobody owes you one yet</a>";
            } else {
                $act .= score_form('prep', "<button class='ghost'>Do it yourself</button>", $one);
            }
        }
        if (!$have && ($x['done'] ?? 0) === 0 && ($x !== null || count($s['prep']) < MCC_SCORE_PREPS)) {
            $act .= score_form('buy', "<button class='ghost'>Pay " . money_formatter($price) . '</button>', $one);
        }
        if ($x !== null && ($leads || (int)$x['by'] === (int)$userid)) {
            $act .= score_form('without', "<button class='ghost' aria-label='Do without: {$name}'>Do without</button>", $one);
        }
        echo "</div><div class='s-do'>{$act}</div></li>";
    }
    echo '</ul>';
    // and go
    $rest = $me['free_at'] - $now;
    echo "<div class='s-go'><div><h4>Tonight</h4><p>" . count($ready) . ' thing' . (count($ready) === 1 ? '' : 's') . ' ready, ' . count($s['prep']) - count($ready) . ' not. What is not ready stays behind. The night waits for each of you in turn, so nobody has to be here all at once. After it, you lie low for six days.</p></div>'
        . ($rest > 0 ? '<p>You are lying low for ' . score_time($rest) . '.</p>' : ($leads ? score_form('go', "<button class='big'" . ($here ? '' : ' disabled') . '>Go in</button>', $hid) : '<p>' . e($players[$s['leader']]['name']) . ' says when.</p>'))
        . score_form('leave', "<button class='ghost'>" . (count($players) === 1 ? 'Burn the plan' : 'Leave the crew') . '</button>', $hid) . '</div>';
    $end();
}

$n = $s['night'];

// ---- the night
if ($s['state'] === 'night') {
    $known = score_known($s['job'], $s['looks']);
    $ask = $n['asks'][0] ?? null;
    $need = $p['vault']['work'];
    $bags = array_sum(array_map(fn ($m) => count($m['bags']), $n['men']));
    echo "<div class='s-status'><div><small>{$p['name']}</small><b class='s-clock'>" . score_clock($n) . '</b><small>' . ($n['bells'] ? '<b>Street full in ' . max(0, $n['bells'] - $n['beat']) . '</b>' : 'light at ' . score_clock(['beat' => $n['end']])) . "</small></div><div class='s-alarm" . ($n['alarm'] >= MCC_SCORE_LOOKING ? ' hot' : '') . "'><small>Alarm" . ($n['bells'] ? ': the bells are going' : ($n['alarm'] >= MCC_SCORE_LOOKING ? ': they are looking for you' : ($n['alarm'] >= 20 ? ': somebody heard something' : ': quiet'))) . "</small><span class='bar' role='img' aria-label='Alarm {$n['alarm']} of 100'><i style='--v:{$n['alarm']}%'></i><em style='left:" . MCC_SCORE_LOOKING . "%'></em></span><b>{$n['alarm']}</b></div><div><small>Vault</small><b>" . (score_open($n) ? 'open' : "{$n['vault']}/{$need}") . "</b></div><div><small>Bags</small><b>{$bags}</b></div></div>";
    // who has been found out about: guards in sight, and those whose rounds are known
    $see = [];
    $rooms = array_column(array_filter($n['men'], fn ($m) => $m['st'] === 'in'), 'at');
    foreach ($n['guards'] as $k => $g) {
        if (in_array($k, $known['guards'], true) || $g['down'] !== '' || in_array($g['at'], $rooms, true)) {
            $see[$k] = $g;
        }
    }
    echo "<div class='s-paper s-live'>" . score_blueprint($s['job'], ['known' => $known, 'seen' => $n['seen'], 'guards' => $see] + $looks($n, $moved === 'next')) . score_legend() . '</div>';
    if ($ask !== null) {
        $m = $n['men'][$ask['man']];
        $may = score_may($s, (int)$userid);
        $where = $p['rooms'][$m['at']]['name'] ?? '';
        $e = $ask['kind'] === 'event' ? score_event($n, $ask['about']) : null;
        $g = $ask['kind'] === 'meet' ? $n['guards'][(int)$ask['about']] : null;
        $is = $g === null ? '' : ($p['guards'][(int)$ask['about']]['is'] ?? 'Hired this week.');
        [$title, $text] = match ($ask['kind']) {
            'event' => [$e['title'], $e['text']],
            'meet' => [$g['name'], "{$where}. {$is}"],
            'door' => ['The door will not have it', $p['rooms'][$ask['about'][0]]['name'] . ' to ' . $p['rooms'][$ask['about'][1]]['name'] . '. ' . ($p['doors'][$ask['about']] === 's' ? 'Steel, and a lock with a name on it.' : 'An ordinary lock, having an extraordinary night.')],
            'cam' => ['A small red light', "{$where}. There is a camera up in the corner, and it is looking at everything, one thing at a time."],
            'crown' => [$p['trophy'][0], $p['trophy'][1]],
            'bells' => ['The bells', 'Every bell in the building, and one across the street that has nothing to do with you. Somebody has to say something, and they are all looking at you.'],
            default => ['No way left', "{$where}. The street is full of lamps. There are boots on the stairs, and a voice that has done this before says that there is no hurry."],
        };
        echo "<section class='s-ask k-{$ask['kind']}'><h4 tabindex='-1' data-now>" . e($title) . "</h4><p class='s-whose'><i class='s-no'>{$ask['man']}</i> " . ($m['u'] === (int)$userid ? 'You' : e($m['name'])) . ($where !== '' ? ', ' . e(lcfirst($where)) : '') . (count($n['asks']) > 1 ? '. And there ' . (count($n['asks']) === 2 ? 'is 1 more' : 'are ' . (count($n['asks']) - 1) . ' more') . ' after this' : '') . '</p><p>' . e($text) . '</p>';
        if ($may === 'choose') {
            $out = '';
            foreach (score_choices($n, $ask) as $k => $c) {
                $out .= "<button name='way' value='{$k}'><b>" . e($c['label']) . '</b><span>' . ($c['chance'] >= 100 ? 'certain' : "{$c['chance']}%" . (($sk = array_search($c['skill'], array_keys(MCC_SCORE_SKILLS), true)) === false ? '' : ", {$c['skill']} " . $signed($m['skill'][$sk]))) . '</span>' . ($c['hint'] !== '' ? '<small>' . e($c['hint']) . '</small>' : '') . '</button>';
            }
            echo score_form('choose', $out, $hid + ['no' => $ask['no']], 's-ways');
        } else {
            $owner = score_owner($s);
            $wait = $s['touched'] + ($may === 'standing' ? MCC_SCORE_WAIT_ALL : MCC_SCORE_WAIT) - $now;
            echo '<p>It is for <b>' . e($players[$owner]['name'] ?? 'the leader') . '</b> to say. ' . ($may === 'standing' ? 'They have not. In ' . score_time($wait) . ' anybody can choose for them.' : 'They have been told. If nothing is heard in ' . score_time($wait) . ', their standing orders can be used.') . '</p>' . ($may === 'standing' ? score_form('stand', '<button>Do as they said they would</button>', $hid + ['no' => $ask['no']]) : '');
        }
        echo '</section>';
    } else {
        echo "<div class='s-next'>" . score_form('next', "<button class='big' name='far' value='1' data-now>Carry on until something happens</button><button class='ghost' name='far' value='0'>A quarter of an hour</button>", $hid + ['beat' => $n['beat']]) . '</div>';
    }
    $orders = score_orders($s['job'], array_values(array_unique([...$known['rooms'], ...$n['seen']])));
    unset($orders['van']);
    echo "<div class='s-two'><div><h4>What has happened</h4>" . $story($n, true) . "</div><div><h4>The crew</h4><ul class='s-now'>";
    foreach ($n['men'] as $i => $m) {
        $what = ['wait' => 'Outside, waiting', 'van' => 'At the wheel', 'out' => 'Out', 'caught' => 'Caught', 'in' => $p['rooms'][$m['at']]['name'] ?? ''][$m['st']];
        $o = $m['orders'][0] ?? 'out';
        echo "<li class='st-{$m['st']}'><i class='s-no'>{$i}</i><div><b>" . e($m['name']) . '</b><small>' . e($what) . ($m['hurt'] ? ', hurt' : '') . (count($m['bags']) ? ', ' . count($m['bags']) . ' bag' . (count($m['bags']) === 1 ? '' : 's') : '') . ($n['crown'] === "m{$i}" ? ', and ' . e($p['trophy'][0]) : '') . '</small>' . (in_array($m['st'], ['in', 'wait'], true) ? '<small>' . e(score_orders($s['job'])[$o]) . '</small>' : '') . '</div>';
        if ($ask === null && !$n['bells'] && in_array($m['st'], ['in', 'wait'], true) && ($leads || $m['u'] === (int)$userid)) {
            echo "<details><summary>Change of plan</summary>" . score_form('whisper', "<select name='order' aria-label='New order for " . e($m['name']) . "'>" . implode('', array_map(fn ($k, $v) => "<option value='{$k}'>" . e($v) . '</option>', array_keys($orders), $orders)) . "</select><button class='ghost'>Tell them</button>", $hid + ['beat' => $n['beat'], 'slot' => $i]) . '</details>';
        }
        echo '</li>';
    }
    echo '</ul></div></div>';
    $end();
}

// ---- on the road
if ($s['state'] === 'away') {
    $mine = $s['driver'] === (int)$userid;
    echo "<section class='stop'>" . ui_icon('car', 44) . '<h3>' . ($mine ? 'They are behind you' : 'They got out') . '</h3><p>' . ($mine ? 'It is all in the car, and so are you. Lose them, and you keep it. If they only nearly catch you, some of it goes out of the window. If they do catch you, most of it does.' : e($players[$s['driver']]['name'] ?? 'Somebody') . ' is driving, with all of it, and with every car in the precinct behind. You will hear.') . '</p>' . ($mine ? "<a class='btn' href='chase.php'>Drive</a>" : '') . '</section>' . $story($n, true);
    $end();
}

// ---- the count
$sum = score_sum($s);
$grade = score_grade($n, $sum['haul'], $s['lose']);
$may = $leads || $now - $s['touched'] >= MCC_SCORE_WAIT_ALL;
echo "<div class='s-head'><h4>The count</h4><p>" . ($sum['total'] > 0 ? 'A table, a lamp, and the curtains shut. It comes to <b>' . money_formatter($sum['total']) . '</b>' . ($sum['kept'] ? ', with 15% more for doing it the hard way' : '') . '.' : 'A table, a lamp, and nothing to put on it.') . ($s['lose'] > 0 && $sum['haul']['dropped'] > 0 ? " {$sum['haul']['dropped']} of the bags did not get this far." : ($sum['haul']['dropped'] > 0 ? " {$sum['haul']['dropped']} of the bags would not go in the car." : '')) . ($sum['haul']['crown'] ? ' And, in the middle of it, ' . e($p['trophy'][0]) . '.' : '') . '</p></div>';
$in = "<ul class='s-count'>";
foreach ($s['crew'] as $i => $m) {
    if ($m['userid'] > 0) {
        $in .= '<li>' . art_face_img($m['userid'], 48) . '<div><b>' . e($m['name']) . '</b><small>' . ($n['men'][$i]['st'] === 'caught' ? 'caught, but still gets a share' : 'an even share of what is left') . '</small></div></li>';
        continue;
    }
    $in .= '<li>' . $face($m['who']) . '<div><b>' . e($m['name']) . '</b><small>' . ($n['men'][$i]['st'] === 'caught' ? 'in a cell. You can <a href="score.php?see=people">pay to get them out</a>, after' : "{$m['cut']}% was agreed: " . money_formatter($sum['cuts'][$i] ?? 0) . ($n['men'][$i]['hurt'] ? '. Hurt, on your account' : '')) . '</small></div>';
    if ($n['men'][$i]['st'] !== 'caught' && $may) {
        $in .= "<fieldset><legend class='sr'>" . e($m['name']) . '</legend>';
        foreach (MCC_SCORE_TREAT as $k => [$pc, $_, $word]) {
            $in .= "<label><input type='radio' name='treat[{$i}]' value='{$k}'" . ($k === 'fair' ? ' checked' : '') . " /><span>{$word}</span></label>";
        }
        $in .= '</fieldset>';
    }
    $in .= '</li>';
}
if (isset($sum['cuts'][0])) {
    $in .= '<li>' . ui_icon('eye', 40) . '<div><b>' . e($s['prep']['insider']['name'] ?? 'The one inside') . '</b><small>' . MCC_SCORE_INSIDE_CUT . '%: ' . money_formatter($sum['cuts'][0]) . '. Goes to work there again tomorrow</small></div>';
    if ($may) {
        $in .= "<fieldset><legend class='sr'>The one inside</legend>";
        foreach (MCC_SCORE_TREAT as $k => [$pc, $_, $word]) {
            $in .= "<label><input type='radio' name='treat[0]' value='{$k}'" . ($k === 'fair' ? ' checked' : '') . " /><span>{$word}</span></label>";
        }
        $in .= '</fieldset>';
    }
    $in .= '</li>';
}
$in .= '</ul>';
echo $may ? score_form('count', $in . "<p>That leaves about <b>" . money_formatter($sum['each']) . '</b> ' . (count($players) > 1 ? 'each' : 'for you') . ', some of it in things that will have to be sold.</p><button class=\'big\'>Share it out</button>', $hid) : $in . '<p>' . e($players[$s['leader']]['name']) . ' does the sharing out. You are watching their hands.</p>';
echo '<h4>The night, as it was</h4>' . $story($n, false);
$end();
