<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: the Case File. One case a day, the same for everybody; uncover what you need and accuse once.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$today = date('Y-m-d');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['walk', 'pay', 'accuse'], '', $_POST);
    if (!verify_csrf_code('cases', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif (in_str('day', 10, '', $_POST) !== $today) {
        $said = play_outcome('info', 'Yesterday&#039;s news', 'It is past midnight and there is a new case on the board. Nothing was charged.');
    } elseif ($do === 'accuse') {
        $r = case_accuse($userid, $today, in_int('suspect', 99, $_POST));
        if (is_string($r)) {
            $said = play_outcome('info', 'No accusation', $r);
        } else {
            $streak = $r['streak'] > 1 ? " That is {$r['streak']} days running." : '';
            $said = match ($r['status']) {
                MCC_CASE_PROVED => play_outcome($r['crystals'] > 0 ? 'jackpot' : 'win', 'Case closed', 'The right one, and you could prove it. They came quietly, apart from the last part.' . $streak, ['money' => $r['money'], 'exp' => $r['exp'], 'crystals' => $r['crystals']]),
                MCC_CASE_GUESSED => play_outcome('win', 'Right, on a hunch', 'It was them. The clues you had would have fitted somebody else as well, and the District Attorney pays accordingly.' . $streak, ['money' => $r['money'], 'crystals' => $r['crystals']]),
                default => play_outcome('lose', 'The wrong one', 'They have a lawyer, and now they have a grievance. The real one sent flowers. Your streak ends here.'),
            };
        }
    } else {
        $n = in_int('clue', 99, $_POST);
        $why = case_uncover($userid, $today, $n, $do);
        if ($why !== null) {
            $said = play_outcome('info', 'Nothing new', $why);
        } else {
            $got = case_view(case_of($today), case_file($userid, $today)['clues'])['clues'][$n];
            $said = play_outcome('info', e($got['title']), e($got['text']));
        }
    }
    if (function_exists('player_refresh')) {
        player_refresh();
    }
}

/** The way a finished case went, one clue at a time. */
function cases_explained(array $case): string
{
    $o = "<ol class='steps'>";
    foreach (case_solution($case) as $s) {
        $o .= '<li><b>' . e($s['title']) . '</b><q>' . e($s['text']) . '</q><p>' . e($s['why']) . '</p><p class=\'sum\'>' . ($s['out'] !== '' ? 'Out: <s>' . e($s['out']) . '</s>. ' : '') . 'Left: <strong>' . e($s['left']) . '</strong>.</p></li>';
    }
    return $o . '</ol>';
}

function cases_height(int $inches): string
{
    return intdiv($inches, 12) . '&#039;' . ($inches % 12) . '&quot;';
}

$full = case_of($today);
$file = case_file($userid, $today);
$closed = $file['status'] !== MCC_CASE_OPEN;
$case = case_view($full, $file['clues']);              // from here on, only what the player may see
$answer = $closed ? $full['culprit'] : null;
$steps = $closed ? cases_explained($full) : '';
unset($full);
$run = case_streak($userid);
$level = (int)$ir['level'];
$used = count($file['clues']);
$token = request_csrf_code('cases');
$bribe = money_formatter(MCC_CASE_BRIBE * case_level($level));

echo "<h3>The Case File</h3>{$said}
<dl class='facts'><div><dt>Clues used, par {$case['par']}</dt><dd>{$used}</dd></div>"
    . ($closed ? "<div><dt>Paid</dt><dd>" . money_formatter($file['paid']) . '</dd></div>' : "<div><dt>A proof now pays</dt><dd>" . money_formatter(case_pay($used, $case['par'], $level)) . '</dd></div>')
    . "<div><dt>Days running</dt><dd>{$run['streak']}</dd></div><div><dt>Cases closed</dt><dd>" . number_format($run['closed']) . '</dd></div></dl>';

// ---- the board
echo "<div class='board' data-day='{$today}'><svg class='strings' aria-hidden='true'></svg>
<section class='card brief'><i class='pin' data-pin='brief'></i><h4>" . e($case['title']) . "</h4><p class='where'>" . ucfirst(e($case['place'])) . ', ' . e($case['time']) . '</p><p>' . e($case['story']) . "</p>
<div class='rule'><b>What is certain</b> <span>At " . e($case['time']) . ' each of the five was in one of four places: ' . e(implode(', ', array_slice(array_column($case['rooms'], 0), 0, 3)) . ' or ' . $case['rooms'][3][0]) . '. One of them is the ' . e($case['who'])
    . ', and acted alone. <strong>The innocent always tell the truth. The guilty one always lies,</strong> starting with where they were.</span></div></section>';
echo "<ul class='lineup' aria-label='Suspects'>";
foreach ($case['people'] as $i => $p) {
    $rows = '';
    foreach ($case['traits'] as $t => $v) {
        $rows .= '<div><dt>' . MCC_CASE_TRAITS[$t]['name'] . '</dt><dd>' . e(MCC_CASE_TRAITS[$t]['values'][$v[$i]][0]) . '</dd></div>';
    }
    $mark = $closed ? ($i === $answer ? ' guilty' : ' clear') : '';
    echo "<li class='card suspect{$mark}' data-suspect='{$i}'><i class='pin' data-pin='s{$i}'></i><div class='photo'>" . case_face((int)$p['face'], $case['traits']['hat'][$i], $case['traits']['coat'][$i]) . "</div><div class='id'><h5>" . e($p['first']) . ' <b>' . e($p['last']) . '</b></h5><p class=\'job\'>' . e($p['job']) . '. ' . e($p['about'])
        . "</p></div><dl>{$rows}<div><dt>Height</dt><dd>" . cases_height($case['height'][$i]) . "</dd></div></dl><p class='claim'>&ldquo;" . e($p['claim']) . '&rdquo;</p>'
        . ($closed ? '<p class=\'stamp\'>' . ($i === $answer ? 'Guilty' : 'Cleared') . ($i === $file['accused'] ? ' <small>your pick</small>' : '') . '</p>' : "<button type='button' class='ghost strike' id='strike{$i}' aria-pressed='false' hidden>Rule out<span class='sr'> " . e($p['last']) . '</span></button>') . '</li>';
}
echo "</ul><ul class='clues' aria-label='Clues'>";
foreach ($case['clues'] as $i => $c) {
    if ($c['open']) {
        echo "<li class='card clue open' id='clue{$i}' data-to='" . implode(' ', array_map(fn ($n) => "s{$n}", $c['names'])) . "'><i class='pin' data-pin='c{$i}'></i><h5>" . e($c['title']) . "<small>No. " . ((int)array_search($i, $file['clues'], true) + 1) . '</small></h5><p>' . e($c['text']) . '</p></li>';
    } else {
        echo "<li class='card clue shut' id='clue{$i}'><i class='pin' data-pin='c{$i}'></i><h5>" . e($c['title']) . '</h5><p>' . ucfirst(e($c['about'])) . '.</p>'
            . ($closed ? "<p class='never'>You never asked.</p>" : play_form('cases.php', 'cases', "<button name='do' value='walk' id='walk{$i}'>Go: " . MCC_CASE_LEGWORK . " energy</button><button name='do' value='pay' class='ghost' id='pay{$i}'>Pay {$bribe}</button>", ['clue' => $i, 'day' => $today], 'get', $token)) . '</li>';
    }
}
echo '</ul></div>';

if ($closed) {
    echo "<section class='solved'><h4>It was " . e($case['people'][$answer]['first'] . ' ' . $case['people'][$answer]['last']) . "</h4><p class='quiet'>One way to get there in {$case['par']}. There may be others. Please do not tell the bar.</p>{$steps}</section>";
} else {
    $pick = '';
    foreach ($case['people'] as $i => $p) {
        $pick .= "<label data-pick='{$i}'><input type='radio' name='suspect' value='{$i}' required />" . case_face((int)$p['face'], $case['traits']['hat'][$i], $case['traits']['coat'][$i]) . '<span>' . e($p['last']) . '</span></label>';
    }
    echo "<section class='accuse'><h4>Name them</h4><p>You get one accusation. If your clues leave nobody else it could be, that is a proof, and it pays in full. If you are right but could not have known, it pays " . money_formatter(MCC_CASE_HUNCH * case_level($level)) . '.</p>'
        . play_form('cases.php', 'cases', "<fieldset><legend class='sr'>Who did it?</legend>{$pick}</fieldset><button class='big' name='do' value='accuse' id='accuse'>Accuse</button>", ['day' => $today], 'pointing', $token) . '</section>';
}

// ---- the board of solvers, and yesterday
$board = case_board($today);
$tally = case_tally($today);
$right = ($tally[MCC_CASE_PROVED] ?? 0) + ($tally[MCC_CASE_GUESSED] ?? 0);
$wrong = $tally[MCC_CASE_WRONG] ?? 0;
echo "<div class='after'><section><h4>Sharpest today</h4>";
if ($board) {
    echo "<table class='table'><tr><th></th><th>Solver</th><th>Clues</th><th>Closed at</th></tr>";
    foreach ($board as $n => $b) {
        $me = (int)$b['userid'] === $userid;
        echo '<tr' . ($me ? " class='me'" : '') . '><td>' . ($n + 1) . "</td><td><a href='viewuser.php?u={$b['userid']}'>" . e($b['username']) . '</a>' . ($me ? ' (you)' : '') . "</td><td>{$b['used']}</td><td>" . date('H:i', (int)$b['at']) . '</td></tr>';
    }
    echo '</table>';
} else {
    echo "<p class='quiet'>Nobody has proved it yet. The first name on the board is going spare.</p>";
}
echo ($right + $wrong > 0 ? "<p class='quiet'>{$right} named the right one today, {$wrong} named somebody else.</p>" : '') . "<p class='quiet'>Fewest clues first, then whoever got there first. Every " . MCC_CASE_STREAK_DAYS . ' days running pays ' . MCC_CASE_STREAK_CRYSTALS . ' crystals. Your best run is ' . $run['best'] . '. The next case goes up at midnight.</p></section>';
$old = case_of(date('Y-m-d', strtotime('-1 day')));
echo "<section><h4>Yesterday&#039;s case</h4><details id='yesterday'><summary>" . e($old['title']) . ': who did it, and how you could tell</summary><p>' . e($old['story']) . "</p><div class='culprit'>" . case_face((int)$old['people'][$old['culprit']]['face'], $old['world']['traits']['hat'][$old['culprit']], $old['world']['traits']['coat'][$old['culprit']])
    . '<p>It was <b>' . e($old['people'][$old['culprit']]['first'] . ' ' . $old['people'][$old['culprit']]['last']) . '</b>, who said: &ldquo;' . e($old['people'][$old['culprit']]['claim']) . '&rdquo; They were ' . e($old['rooms'][$old['real']][1]) . '.</p></div>' . cases_explained($old) . '</details></section></div>';
$h->endpage();
