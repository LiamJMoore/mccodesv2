<?php
declare(strict_types=1);
/**
 * LMCodes: the Lock-up. Take cars off the street, sell or strip them, or fit one out and race it.
 * The rules and the numbers are in engine/mods/Motors.php, the drawings in engine/mods/MotorsArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
motors_settle();                       // last week's board, if it has not been paid
$paid_back = motors_expire() > 0;      // stakes nobody answered
page_needs_freedom();

/** Radio buttons for the cars that can start, each with its five figures; the ones the course asks for are marked. */
function motors_car_choice(array $cars, array $asks, int $picked, bool $fees): string
{
    $out = "<fieldset class='pick-car'><legend>Your car</legend>";
    foreach ($cars as $c) {
        [$name, $class] = MCC_MOTORS_MODELS[$c['model']];
        $why = (int)$c['duel'] > 0 ? 'Entered in a challenge' : ((int)$c['cond'] < MCC_MOTORS_MIN_COND ? 'Needs mending first' : '');
        $out .= "<label class='car-opt" . ($why !== '' ? ' off' : '') . "'><input type='radio' name='car' value='{$c['id']}' required" . ($why !== '' ? ' disabled' : ((int)$c['id'] === $picked ? ' checked' : '')) . ' />'
            . motors_car_svg($c) . '<span><b>' . e($name) . '</b><small>' . ($why !== '' ? $why : motors_cond_word((int)$c['cond']) . ', ' . $c['cond'] . '%' . ($fees ? '. Entry ' . money_formatter(MCC_MOTORS_FEE[$class]) : '')) . "</small></span><dl class='figs'>";
        foreach (motors_stats($c)['stats'] as $k => $n) {
            $x = $asks[$k] ?? 0;
            $out .= "<div class='" . ($x ? 'asked' : '') . "'><dt>" . MCC_MOTORS_STATS[$k] . "</dt><dd>{$n}" . ($x > 1 ? "<i>&times;{$x}</i>" : '') . "</dd></div>";
        }
        $out .= '</dl></label>';
    }
    return $out . '</fieldset>';
}

function motors_plan_choice(string $picked): string
{
    $out = "<fieldset class='pick-plan'><legend>Your plan</legend>";
    foreach (MCC_MOTORS_PLANS as $k => [$name, $line]) {
        $out .= "<label><input type='radio' name='plan' value='{$k}' required" . ($k === $picked ? ' checked' : '') . " /><span><b>{$name}</b><small>{$line}</small></span></label>";
    }
    return $out . '</fieldset>';
}

/** The players' runs waiting on the start line: one line for each class of car they could turn up in, with whose place it is. */
function motors_line_up(array $course, array $real, array $cars): string
{
    $out = '';
    foreach ($real as $class => $r) {
        $mine = array_values(array_filter($cars, fn (array $c): bool => MCC_MOTORS_MODELS[$c['model']][1] === $class));
        $out .= '<li>' . motors_car_svg($r['run'][5]) . '<p>' . art_face_img($r['userid'], 40) . "<span><b><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a></b><small>in a ' . e(motors_note($r['run'][5])) . '. On the line if you bring ' . (count($mine) > 1 ? 'a class ' . $class . ' car' : 'the ' . e(motors_note($mine[0])))
            . ', in place of ' . e($course['rivals'][$r['spot']][0]) . ".</small></span></p><strong>" . motors_time($r['total']) . '</strong></li>';
    }
    return $out === '' ? '' : "<h5>Ran it today, and waiting</h5><ul class='waits'>{$out}</ul>";
}

/** The best time today in each class, and the player's own beside it. */
function motors_clock_board(array $course, array $best, ?array $mine, int $userid, bool $hush, string $token): string
{
    $out = "<section class='clock'><header><h5>Best times today, in the " . ($course['rain'] ? 'wet' : 'dry') . '</h5>'
        . play_form("motors.php?v=race&no={$course['no']}", 'motors', "<button class='ghost'>" . ($hush ? 'Tell me when mine is beaten' : 'Do not tell me when mine is beaten') . '</button>', ['do' => 'hush', 'hush' => $hush ? 0 : 1], '', $token) . '</header>';
    if (!$best) {
        $out .= "<p class='quiet'>Nobody has a time here yet. The first one up is the one to beat.</p>";
    } else {
        $out .= '<ol>';
        foreach ($best as $class => $r) {
            $out .= '<li' . ($r['userid'] === $userid ? " class='me'" : '') . "><i>Class {$class}</i>" . motors_car_svg($r['run'][5]) . "<span><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a><small>' . e(motors_note($r['run'][5])) . '</small></span><strong>' . motors_time($r['total']) . '</strong></li>';
        }
        $out .= '</ol>';
    }
    if ($mine !== null && (int)$mine['class'] > 0) {
        $met = (int)$mine['met'];
        $out .= '<p><b>Yours: ' . motors_time((int)$mine['total']) . "</b>, class {$mine['class']}" . ((int)$mine['rain'] !== (int)$course['rain'] ? ', in the ' . ((int)$mine['rain'] ? 'wet' : 'dry') : '') . '. '
            . ($met === 0 ? 'Nobody has lined up against it yet.' : 'It has been on ' . ($met === 1 ? 'one start line' : "{$met} start lines") . ' since, and finished in front ' . ([0 => 'not once', 1 => 'once', 2 => 'twice'][(int)$mine['held']] ?? "{$mine['held']} times") . '.') . '</p>';
    }
    return $out . '</section>';
}

/** What a driver should know about a course before picking a car and a plan. */
function motors_briefing(array $course): string
{
    [, $stat, $line] = MCC_MOTORS_CUTS[$course['cut']];
    $road = strtolower(MCC_MOTORS_ROADS[$course['roads'][$course['cut_at']]][0]);
    $out = "<ol class='roads'>";
    foreach ($course['roads'] as $r) {
        $out .= "<li><b>" . MCC_MOTORS_ROADS[$r][0] . '</b><small>' . MCC_MOTORS_STATS[MCC_MOTORS_ROADS[$r][1]] . '</small></li>';
    }
    return $out . "</ol><dl class='brief'><div><dt>Surface</dt><dd>" . [1 => 'Easy on tyres.', 'Ordinary wear on tyres.', 'Eats tyres.'][$course['grit']] . ' ' . ($course['rain'] ? 'Slick: go gently in the bends and hairpins.' : 'Dry.')
        . '</dd></div><div><dt>Shortcut</dt><dd>' . $line . " Cuts section " . ($course['cut_at'] + 1) . " ({$road})." . ($stat !== null ? ' Needs ' . strtolower(MCC_MOTORS_STATS[$stat]) . '.' : '') . '</dd></div></dl>';
}

/** A finished race: the course, a marker for each driver, and the times. js/page/motors.js plays it; without it the result just stands. */
function motors_show(array $run, string $outcome, array $names = []): string
{
    $course = motors_courses($run['day'])[$run['no']];
    $track = motors_track($course);
    $dots = '';
    $rows = $run['rows'];
    foreach ($rows as $i => $d) {
        $rows[$i]['name'] = mb_convert_encoding((string)$d[0], 'ISO-8859-1', 'UTF-8');
        $rows[$i]['total'] = array_sum($d[1]);
        $rows[$i]['key'] = $names[$i]['key'] ?? ($d[4] ? 'You' : implode('', array_map(fn ($w) => $w[0], explode(' ', $rows[$i]['name']))));
        $rows[$i]['i'] = $i;
        $rows[$i]['me'] = $names ? $names[$i]['me'] : (bool)$d[4];
        $rows[$i]['user'] = (int)($d[6] ?? 0);
    }
    foreach (array_reverse($rows) as $d) {
        [$x, $y] = $track['ends'][5];
        $dots .= sprintf("<g class='driver d%d%s' data-driver='%d' transform='translate(%.1f %.1f)'><circle r='%d'/><text y='5' text-anchor='middle'>%s</text></g>", $d['i'], $d['me'] ? ' me' : '', $d['i'], $x, $y + $d['i'] * 3, $d['me'] ? 17 : 13, e($d['key']));
    }
    usort($rows, fn ($a, $b) => $a['total'] <=> $b['total']);
    $data = ['share' => $track['share'], 'times' => array_column($run['rows'], 1)];
    $out = "<section class='run' data-run='" . e((string)json_encode($data)) . "'><header><h4>" . e($course['name']) . "</h4><button type='button' class='ghost' data-run-again hidden>Watch again</button></header>" . motors_track_svg($course, true, $dots) . "<ol class='times'>";
    foreach ($rows as $place => $d) {
        $out .= "<li class='d{$d['i']}" . ($d['me'] ? ' me' : '') . "' data-row='{$d['i']}'><b class='key'>" . e($d['key']) . "</b><span class='name'>" . ($d['user'] > 0 ? "<a href='viewuser.php?u={$d['user']}'>" . e($d['name']) . '</a>' : e($d['name'])) . '<small>' . ($d['user'] > 0 ? 'Ran it earlier today. ' : '') . ['hard' => 'Started hard', 'save' => 'Saved the tyres', 'cut' => 'Took the shortcut'][$d[3]]
            . ($d[2] === 'made' ? ', and it opened up' : ($d[2] === 'missed' ? ', and lost by it' : '')) . "</small></span><span class='secs'>";
        foreach ($d[1] as $k => $t) {
            $best = $t === min(array_map(fn ($r) => $r[1][$k], $rows));
            $out .= "<i data-sec='{$k}'" . ($best ? " class='best' title='Fastest here'" : '') . '>' . number_format($t / 100, 1) . ($best ? '*' : '') . '</i>';
        }
        $gap = $d['total'] - $rows[0]['total'];
        $out .= "</span><strong data-total>" . ($place === 0 ? intdiv($d['total'], 6000) . ':' . sprintf('%05.2f', ($d['total'] % 6000) / 100) : '+' . number_format($gap / 100, 2)) . '</strong></li>';
    }
    // the outcome waits until the race has been watched: the script brings it in, so it is not marked for js/play.js
    return $out . "</ol><p class='quiet'>Seconds for each section. * marks the fastest.</p><div class='run-end'>" . str_replace('data-outcome=', 'data-late=', $outcome) . '</div></section>';
}

function motors_race_card(array $r): string
{
    $c = $r['course'];
    $chips = ['money' => $r['paid'] - $r['fee'], 'exp' => $r['exp']];
    $mine = $r['ran'][0]['total'];
    $about = $r['real'] === null ? '' : ($r['real']['total'] > $mine ? 'You beat ' . e($r['real']['username']) . ' by ' . number_format(($r['real']['total'] - $mine) / 100, 2) . ' seconds. ' : ($r['real']['total'] < $mine ? e($r['real']['username']) . ' was ' . number_format(($mine - $r['real']['total']) / 100, 2) . ' seconds too good. ' : 'You and ' . e($r['real']['username']) . ' could not be separated. '));
    $about .= $r['best'] === null || $r['best']['total'] > $mine ? "That is the best time in class {$r['class']} today. " : '';
    $tail = $about . ($r['points'] > 0 ? "{$r['points']} point" . ($r['points'] === 1 ? '' : 's') . " on this week's board. " : '') . 'Rating ' . ($r['rate'] >= 0 ? '+' : '&minus;') . abs($r['rate']) . ". The car lost {$r['wear']}% of its condition.";
    return match ($r['place']) {
        1 => play_outcome($c['grade'] === 3 ? 'jackpot' : 'win', 'You won', 'The purse was ' . money_formatter($r['paid']) . ', less ' . money_formatter($r['fee']) . " to enter. {$tail}", $chips),
        2 => play_outcome('win', 'Second', 'Second takes twice the entry. ' . $tail, $chips),
        default => play_outcome('lose', $r['place'] === 3 ? 'Third' : 'Last', "Nothing for that but the fuel bill. {$tail}", $chips),
    };
}

$view = in_choice('v', ['street', 'garage', 'race', 'classics', 'board'], 'street', $_GET);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['lift', 'sell', 'strip', 'fit', 'paint', 'repair', 'bay', 'race', 'challenge', 'accept', 'decline', 'getaway', 'hush', 'dress', 'place'], '', $_POST);
    $car = in_int('car', 0, $_POST);
    $plan = in_choice('plan', array_keys(MCC_MOTORS_PLANS), '', $_POST);
    if (!verify_csrf_code('motors', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'lift') {
        $r = motors_lift($userid, in_str('slot', 20, '', $_POST), in_int('city', 0, $_POST), in_int('spot', 0, $_POST), in_str('model', 16, '', $_POST), in_choice('how', ['quiet', 'quick'], '', $_POST));
        if (is_array($r)) {
            $name = e(MCC_MOTORS_MODELS[$r['parked']['model']][0]);
            if ($r['won']) {
                $said = play_outcome('win', "The {$name} is yours", motors_said('won', $r['how'], $r['parked']['model'])
                    . " It is in your lock-up at {$r['cond']}% condition, and hot for " . MCC_MOTORS_HOT_HOURS . " hours. <a href='motors.php?v=garage&amp;car={$r['car']}'>Look it over</a>", ['item' => MCC_MOTORS_MODELS[$r['parked']['model']][0], 'exp' => $r['exp']]);
            } elseif ($r['jail'] > 0) {
                $said = play_outcome('lose', 'A hand on your collar', motors_said('cell', $r['how'], $r['parked']['model']) . ' The car stays where it is. You do not.', ['jail' => $r['jail']]);
            } else {
                $said = play_outcome('lose', 'No car', motors_said('no', $r['how'], $r['parked']['model']));
            }
            if ($r['jail'] > 0) {
                echo "<h3>The Lock-up</h3>{$said}<section class='stop'>" . ui_icon('bars', 44) . "<h3>You are in jail</h3><p>{$r['jail']} minutes, unless somebody busts you or pays your bail.</p><a class='btn' href='jail.php'>The cells</a></section>";
                $h->endpage();
                exit;
            }
        } else {
            $said = play_outcome('info', 'Not that one', e($r));
        }
    } elseif ($do === 'sell') {
        $r = motors_sell($userid, $car, in_int('price', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', 'Sold', (int)$r['car']['papers'] > 0 ? 'He read the papers on the ' . e(motors_note($r['car'])) . ' twice. He does not see many, and he wanted to enjoy it.' : (motors_modern($r['car']['model']) ? 'The fence pulled a wire out of the ' . e(motors_note($r['car'])) . ', and it stopped telling people where it was.' : 'The fence drove the ' . e(motors_note($r['car'])) . ' out the back way. It never existed.'), ['money' => $r['price']]) : play_outcome('info', 'Not sold', e($r));
    } elseif ($do === 'strip') {
        $r = motors_strip($userid, $car);
        $said = is_array($r) ? play_outcome('win', 'Stripped to the axles', "The " . e(motors_note($r['car'])) . " gave up {$r['parts']} parts. The rest went in the river.", ['item' => "{$r['parts']} parts"]) : play_outcome('info', 'Still in one piece', e($r));
    } elseif ($do === 'fit') {
        $part = in_choice('part', array_keys(MCC_MOTORS_FITTINGS), '', $_POST);
        $option = in_str('option', 8, '', $_POST);
        $r = motors_fit($userid, $car, $part, $option);
        $said = is_array($r) ? play_outcome('win', e(motors_fittings($r['car']['model'])[$part]['options'][$option][0]) . ' fitted', $r['parts'] > 0 ? "{$r['parts']} parts and an afternoon under the car." : 'Back to how it was built.', ['money' => -$r['money']]) : play_outcome('info', 'Not fitted', e($r));
    } elseif ($do === 'paint') {
        $r = motors_paint($userid, $car, in_str('paint', 12, '', $_POST), in_str('trim', 8, '', $_POST));
        $said = is_array($r) ? play_outcome('win', 'Fresh paint', $r['cooled'] ? 'Nobody is looking for a car that colour. It is not hot any more.' : 'It smells of thinners and looks like another car.', ['money' => -$r['money']]) : play_outcome('info', 'Not painted', e($r));
    } elseif ($do === 'dress') {
        $r = motors_dress($userid, $car, array_map(fn (string $k): string => in_str($k, 8, '', $_POST), array_combine(array_keys(MCC_MOTORS_LOOKS), array_keys(MCC_MOTORS_LOOKS))));
        $said = is_array($r) ? play_outcome('win', 'Very you', e(implode(' ', array_map(fn (string $k, string $o): string => $k === 'rims' ? MCC_MOTORS_RIMS[$o][1] : ($k === 'tint' ? MCC_MOTORS_TINTS[$o][3] : MCC_MOTORS_GLOWS[$o][4]), array_keys($r['new']), $r['new']))), ['money' => -$r['money']]) : play_outcome('info', 'Not done', e($r));
    } elseif ($do === 'place') {
        $r = motors_place_with($userid, $car, in_choice('who', array_keys(MCC_COLLECT), '', $_POST), in_int('price', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', 'It has a good home', e($r['took']), ['money' => $r['price']]) : play_outcome('info', 'Not sold', e($r));
    } elseif ($do === 'repair') {
        $r = motors_repair($userid, $car);
        $said = is_array($r) ? play_outcome('win', 'Mended', "Back to {$r['cond']}%, which is as good as this one gets now.", ['money' => -$r['money']]) : play_outcome('info', 'Not mended', e($r));
    } elseif ($do === 'bay') {
        $r = motors_bay($userid, in_int('have', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', 'Another bay', "You have {$r['bays']} now. The landlord did not ask what for.", ['money' => -$r['money']]) : play_outcome('info', 'No new bay', e($r));
    } elseif ($do === 'getaway') {
        $r = motors_getaway($userid, in_int('car', 0, $_POST) * in_int('keep', 0, $_POST));
        $said = is_string($r) ? play_outcome('info', 'Not that one', e($r)) : ($r['car'] === null ? play_outcome('info', 'Back in its bay', 'If it comes to running, you will take whatever is nearest.')
            : play_outcome('info', 'The ' . e(motors_note($r['car'])) . ' stands by the door', 'If they come after you, this is what you are in. What it is good at will help you, what it is bad at will not, and it will have the dents to show for it.'));
    } elseif ($do === 'hush') {
        $r = motors_hush($userid, in_int('hush', 0, $_POST) === 1);
        $said = is_string($r) ? play_outcome('info', 'Nothing changed', e($r)) : play_outcome('info', $r['hush'] ? 'Not a word' : 'You will hear', $r['hush'] ? 'Nobody will tell you when a time of yours is beaten. It is on the page, if you look.' : 'Once for each time you set, when somebody beats it.');
    } elseif ($do === 'race') {
        $r = motors_race($userid, in_str('day', 10, '', $_POST), in_int('no', 0, $_POST), $car, $plan);
        unset($_GET['no']);            // after a race the next course that has not been run comes up
        $said = is_array($r) ? motors_show(json_decode(motors_keep($r['course'], $r['ran'], 0), true), motors_race_card($r)) : play_outcome('info', 'You did not start', e($r));
    } elseif ($do === 'challenge') {
        $name = trim(in_str('name', 40, '', $_POST));
        $any = in_int('any', 0, $_POST) === 1;
        $r = $name === '' && !$any ? 'Say who, or put it up for anybody.' : motors_challenge($userid, $any ? '' : $name, in_str('day', 10, '', $_POST), in_int('no', 0, $_POST), $car, $plan, in_int('stake', 0, $_POST));
        $said = is_array($r) ? play_outcome('info', $any ? 'It is up on the wall' : 'Challenge sent', 'Your stake is held until ' . ($any ? 'somebody takes it. If nobody does for ' : e($r['to']) . ' answers. If they refuse, or say nothing for ') . MCC_MOTORS_DUEL_HOURS . ' hours, you get it all back.', ['money' => -$r['stake']]) : play_outcome('info', 'No challenge', e($r));
    } elseif ($do === 'accept') {
        $id = in_int('duel', 0, $_POST);
        $r = motors_accept($userid, $id, $car, $plan);
        if (is_array($r)) {
            $won = $r['winner'] === $userid;
            $card = $r['winner'] === 0 ? play_outcome('info', 'A dead heat', 'Both stakes go back where they came from.')
                : play_outcome($won ? 'win' : 'lose', $won ? 'You won' : e($r['them']) . ' won', ($won ? 'The pot, less ' . MCC_MOTORS_CUT_PERCENT . '% to the man who held it.' : 'You hand over the money and say nothing.')
                    . ' ' . ($r['rate'] === 0 ? 'You two have raced for rating already today.' : 'Rating ' . ($r['rate'] > 0 ? '+' : '&minus;') . abs($r['rate']) . '.') . " The car lost {$r['wear']}% of its condition.", ['money' => $won ? $r['paid'] - $r['stake'] : -$r['stake']]);
            $said = motors_show(json_decode(motors_keep($r['course'], $r['ran'], 0), true), $card, [['key' => 'You', 'me' => true], ['key' => strtoupper(substr($r['them'], 0, 1)), 'me' => false]]);
        } else {
            $said = play_outcome('info', 'No race', e($r));
        }
    } else {
        $r = motors_decline($userid, in_int('duel', 0, $_POST));
        $said = is_array($r) ? play_outcome('info', $r['mine'] ? 'Called off' : 'Refused', $r['mine'] ? 'Your stake is back in your pocket.' : 'They get their stake back. Word gets about, but only a little.', $r['mine'] ? ['money' => $r['stake']] : []) : play_outcome('info', 'Nothing to answer', e($r));
    }
}

$now = time();
$garage = motors_garage($userid);
$cars = motors_cars($userid);
if ((int)$ir['donatordays'] <= 0) {
    $GLOBALS['mcc_tier'][$userid] ??= 0;          // no member: the header has read that, and patron_has() need not ask again
}
$bays = (int)$garage['bays'] + patron_extra($userid, 'bay');
$me = $_SERVER['REQUEST_METHOD'] !== 'POST' && !$paid_back ? $ir : $db->row('SELECT `money`, `brave`, `level`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
$token = request_csrf_code('motors');
$duels = $db->all("SELECT `d`.*, `a`.`username` AS `from_name`, `b`.`username` AS `to_name` FROM `v4_motor_duels` AS `d` LEFT JOIN `users` AS `a` ON `a`.`userid` = `d`.`from_user` LEFT JOIN `users` AS `b` ON `b`.`userid` = `d`.`to_user`
    WHERE (`d`.`to_user` = ? OR `d`.`from_user` = ?) AND `d`.`status` = 'open' ORDER BY `d`.`id` LIMIT 20", [$userid, $userid]);
$waiting = count(array_filter($duels, fn ($d) => (int)$d['to_user'] === $userid));
$tab = fn (string $v, string $words) => "<a href='motors.php?v={$v}'" . ($v === $view ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
echo "<div class='motors'><h3>The Lock-up</h3><nav class='tabs' aria-label='The Lock-up'>" . $tab('street', 'The street') . $tab('garage', 'Bays <span class="tag">' . count($cars) . " of {$bays}</span>")
    . $tab('race', 'Race' . ($waiting ? " <span class='tag gold'>{$waiting} new</span>" : '')) . $tab('classics', 'Classics') . $tab('board', 'Drivers') . '</nav>' . $said;

if ($view === 'street') {
    $slot = motors_slot($now);
    $city = (int)$me['location'];
    $tried = $db->all('SELECT `slot`, `city`, `spot`, `won` FROM `v4_motor_jobs` WHERE `userid` = ? AND (`day` = ? OR `slot` = ?)', [$userid, date('Y-m-d', $now), $slot['key']]);
    $here = [];
    foreach ($tried as $t) {
        if ($t['slot'] === $slot['key'] && (int)$t['city'] === $city) {
            $here[(int)$t['spot']] = (int)$t['won'];
        }
    }
    $left = max(0, MCC_MOTORS_JOBS_A_DAY - (int)$db->value('SELECT COUNT(*) FROM `v4_motor_jobs` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d', $now)]));
    $full = count($cars) >= $bays;
    echo '<p class="lede">Look at the car, then at the street around it. A <b>quiet</b> job takes time and does no harm; a <b>quick</b> one is over in a minute and leaves marks.</p>'
        . "<dl class='facts'><div><dt>new cars in</dt><dd><time data-left='" . ($slot['ends'] - $now) . "' data-reload>" . motors_clock($slot['ends'] - $now) . "</time></dd></div><div><dt>jobs left today</dt><dd>{$left} of " . MCC_MOTORS_JOBS_A_DAY . "</dd></div><div><dt>your brave</dt><dd>{$me['brave']}</dd></div></dl>";
    if ($full) {
        echo "<p class='note'>Your bays are full, so there is nowhere to put another. <a href='motors.php?v=garage'>Make room</a></p>";
    } elseif ($left === 0) {
        echo "<p class='note'>You have been seen around too many cars today. Leave it until tomorrow.</p>";
    }
    echo "<ul class='kerb p-" . art_phase($now) . "'>";
    foreach (motors_street($userid, $city, (int)$me['level'], $slot['key']) as $spot => $p) {
        [$name, $class, $body, $book] = MCC_MOTORS_MODELS[$p['model']];
        $gone = $here[$spot] ?? null;
        echo "<li><div class='plot'>" . motors_wall_svg(crc32($slot['key'] . $city . $spot), $p['owner'], art_phase($now)) . ($gone === 1 ? '' : motors_car_svg($p)) . "</div><div class='plot-text'>";
        if ($gone !== null) {
            echo '<h4>' . ($gone === 1 ? 'An empty space' : e($name)) . '</h4><p>' . ($gone === 1 ? 'There was a ' . e($name) . ' here. You know where it went.' : 'You have tried this one. Walk on.') . '</p></li>';
            continue;
        }
        $new = MCC_MODERN_CARS[$p['model']][4] ?? 0;
        echo '<h4>' . e($name) . '</h4><p class="sub">' . motors_cond_word($p['cond']) . '. ' . ($new > 0 ? money_formatter($new) . ' new, and ' . money_formatter($book) . ' to a man with no questions' : 'A classic. Books at ' . money_formatter($book)) . ".</p><p class='tell'>" . e($p['line']) . '</p>'
            . (school_knows($userid, 'engines') ? "<p class='sub'>You listen to it cool. Condition {$p['cond']} of 100: " . money_formatter(motors_price($p + ['hot_until' => PHP_INT_MAX])) . ' to the fence tonight, or ' . motors_strip_parts($p + array_fill_keys(array_keys(MCC_MOTORS_FITTINGS), 'stock')) . ' parts.</p>' : '');
        $off = $full || $left === 0;
        echo "<div class='two'>";
        foreach (['quiet' => 'Go quietly', 'quick' => 'Be quick'] as $how => $words) {
            $cost = MCC_MOTORS_BRAVE[$how][$class];
            echo play_form('motors.php?v=street', 'motors', "<button class='ghost'" . ($off || (int)$me['brave'] < $cost ? ' disabled' : '') . ">{$words}<small>{$cost} brave</small></button>",
                ['do' => 'lift', 'how' => $how, 'spot' => $spot, 'model' => $p['model'], 'slot' => $slot['key'], 'city' => $city], '', $token);
        }
        echo '</div></div></li>';
    }
    echo '</ul>';
}

if ($view === 'garage') {
    $wants = motors_wants();
    $pick = in_int('car', 0, $_GET);
    $on = $cars[$pick] ?? ($cars ? end($cars) : null);
    echo "<div class='fence'>" . ui_icon('eye', 26) . '<p><b>The fence is after ' . implode(', ', array_map(fn (string $b): string => MCC_MOTORS_BODIES[$b], array_slice($wants, 0, 3))) . ' and ' . MCC_MOTORS_BODIES[$wants[3]] . ' this week.</b> He pays ' . MCC_MOTORS_WANT_PERCENT . "% over for those. His other prices move every day. A car is hot for " . MCC_MOTORS_HOT_HOURS . ' hours, and hot cars go for ' . MCC_MOTORS_HOT_PERCENT . "% less.</p><span class='parts'><b>{$garage['parts']}</b> parts</span></div>";
    echo "<ul class='bays'>";
    for ($i = 0, $list = array_values($cars); $i < max($bays, count($list)); $i++) {
        $c = $list[$i] ?? null;
        if ($c === null) {
            echo "<li class='bay empty'><a href='motors.php?v=street'><span>Empty</span><small>Find something to put in it</small></a></li>";
            continue;
        }
        echo "<li class='bay" . ($on !== null && $on['id'] === $c['id'] ? ' on' : '') . "'><a href='motors.php?v=garage&amp;car={$c['id']}#bench'" . ($on !== null && $on['id'] === $c['id'] ? " aria-current='true'" : '') . '>' . ((int)$garage['getaway'] === (int)$c['id'] ? "<em class='tag gold'>Getaway car</em>" : '') . motors_car_svg($c) . '<span>' . e(motors_note($c)) . "</span><small>{$c['cond']}%" . ((int)$c['duel'] > 0 ? ', entered in a race' : ((int)$c['hot_until'] > $now ? ', hot' : '')) . '</small></a></li>';
    }
    $next = (int)$garage['bays'] + 1;
    if (isset(MCC_MOTORS_BAY_PRICE[$next])) {
        echo "<li class='bay shut'>" . play_form('motors.php?v=garage', 'motors', '<button class="ghost"' . ((int)$me['money'] < MCC_MOTORS_BAY_PRICE[$next] ? ' disabled' : '') . '>Rent bay ' . $next . '<small>' . money_formatter(MCC_MOTORS_BAY_PRICE[$next]) . ', once</small></button>', ['do' => 'bay', 'have' => $garage['bays']], '', $token) . '</li>';
    }
    echo '</ul>';
    if ($on !== null) {
        [$name, $class, $body, $book] = MCC_MOTORS_MODELS[$on['model']];
        $id = (int)$on['id'];
        $here = "motors.php?v=garage&car={$id}";
        $locked = (int)$on['duel'] > 0;
        $price = motors_price($on, $now);
        $market = motors_market($body);
        $s = motors_stats($on);
        $form = fn (string $inner, array $hidden, bool $off = false, string $cls = '') => play_form($here, 'motors', $inner, $hidden + ['car' => $id], $cls, $token);
        $modern = motors_modern($on['model']);
        echo "<section class='bench' id='bench'><div class='bench-car'>" . motors_car_svg($on) . '</div><div class="bench-side"><h4>' . e($name) . '</h4><p class="sub">Class ' . $class . ' ' . motors_body($body) . ($modern ? ((int)$on['papers'] > 0 ? ', with its papers' : ', and no papers, so nobody honest will touch it') : ', and a classic') . '. ' . motors_cond_word((int)$on['cond']) . ".</p><span class='bar' style='--v:{$on['cond']}%;--c:" . ((int)$on['cond'] >= 60 ? 'var(--good)' : ((int)$on['cond'] >= 40 ? 'var(--warn)' : 'var(--bad)')) . "'><i></i></span><p class='sub'>Condition {$on['cond']}%. It can be mended to {$on['ceiling']}%, a little less after every race.</p>";
        if ($locked) {
            echo "<p class='note'>This car is entered in a race. It stays as it is until the race is run or <a href='motors.php?v=race'>called off</a>.</p></div>";
        } else {
            $fix = motors_repair_cost($on);
            $fitted = array_filter(array_keys(MCC_MOTORS_FITTINGS), fn ($part) => $on[$part] !== 'stock');
            $go = $form('<button' . ($fitted ? ' class="ghost"' : '') . '>Sell for ' . money_formatter($price) . '</button>', ['do' => 'sell', 'price' => $price]) . $form('<button class="ghost">Strip for ' . motors_strip_parts($on) . ' parts</button>', ['do' => 'strip']);
            // a car somebody has built up takes one more press to let go of
            echo "<div class='acts'>" . ($fitted ? "<details class='letgo'><summary>Let it go</summary><p class='sub'>The fence pays nothing for fittings. Stripping it gets half of them back.</p><div class='acts'>{$go}</div></details>" : $go)
                . ($fix > 0 ? $form('<button class="ghost"' . ((int)$me['money'] < $fix ? ' disabled' : '') . '>Mend for ' . money_formatter($fix) . '</button>', ['do' => 'repair']) : '') . '</div>';
            $why = [in_array($body, $wants, true) ? 'He wants one this week' : '', (int)$on['hot_until'] > $now ? 'Hot for another ' . motors_ago((int)$on['hot_until'] - $now) : '', $market >= 105 ? 'A good day for ' . MCC_MOTORS_BODIES[$body] : ($market <= 95 ? 'A poor day for ' . MCC_MOTORS_BODIES[$body] : '')];
            echo (($why = array_filter($why)) ? '<p class="sub">' . implode('. ', $why) . '.</p>' : '') . rush_button('car', (int)$on['id'], (int)$on['hot_until'] - $now, "motors.php?v=garage&car={$on['id']}") . '</div>';
        }
        if ($modern) {
            [$motor, $horses, $sixty, $kilos, $drive] = MCC_MODERN_SPECS[$on['model']];
            echo "<div class='brochure'><p>" . e(MCC_MODERN_CARS[$on['model']][5]) . "</p><dl><div><dt>engine</dt><dd>{$motor}</dd></div><div><dt>horses</dt><dd>" . number_format($horses) . "</dd></div><div><dt>to sixty</dt><dd>" . number_format($sixty, 1) . " s</dd></div><div><dt>weighs</dt><dd>" . number_format($kilos) . " kg</dd></div><div><dt>drives</dt><dd>{$drive}</dd></div><div><dt>new</dt><dd>" . money_formatter(MCC_MODERN_CARS[$on['model']][4]) . '</dd></div></dl></div>';
        }
        $cost = motors_fit_cost($on);
        $flight = chase_points($on);
        $stock = motors_stats(['engine' => 'stock', 'tyres' => 'stock', 'brakes' => 'stock', 'frame' => 'stock'] + $on)['stats'];
        echo "<dl class='gauges'>";
        foreach ($s['stats'] as $k => $n) {
            $d = $n - $stock[$k];
            $road = array_search($k, array_column(MCC_MOTORS_ROADS, 1), true);
            echo '<div><dt>' . MCC_MOTORS_STATS[$k] . "<small>" . strtolower(array_values(MCC_MOTORS_ROADS)[$road][0]) . "</small></dt><dd><span class='bar' style='--v:" . max(2, min(100, $n)) . "%'><i></i></span><b>{$n}</b><small>" . ($d === 0 ? '' : ($d > 0 ? "+{$d}" : "&minus;" . abs($d))) . '</small></dd></div>';
        }
        echo '</dl></section>';
        $kept = (int)$garage['getaway'] === $id;
        $bought = MCC_CHASE_RIDES[vehicle_of($userid) ?? ''] ?? 0;
        echo "<section class='flee" . ($kept ? ' on' : '') . "'><div><h4>With the law behind you</h4><p>" . ($kept
            ? ((int)$on['cond'] < MCC_MOTORS_MIN_COND ? 'This is your getaway car, and it will not start. Until it is mended you take whatever is nearest.' : ($locked ? 'This is your getaway car, and it is entered in a race. Until that is run you take whatever is nearest.' : 'This is your getaway car. When they come after you, you are in it.'))
            : ($garage['getaway'] > 0 && isset($cars[(int)$garage['getaway']]) ? 'You keep the ' . e(motors_note($cars[(int)$garage['getaway']])) . ' for running in. This one would do it like this.' : 'You have not picked out a car to run in, so you take whatever is nearest: no better, no worse, and no dents. This one would do it like this.'))
            . ' Every turning that goes wrong costs it a few points of condition.' . (!$kept && $bought > 0 ? " Your own ride gives +{$bought} on agility, and would stay at home." : '') . "</p></div><dl>";
        foreach ($flight as $k => $n) {
            echo "<div class='" . ($n > 0 ? 'up' : ($n < 0 ? 'dn' : '')) . "'><dt>" . MCC_MOTORS_STATS[$k] . '</dt><dd>' . ($n < 0 ? '&minus;' : ($n > 0 ? '+' : '')) . abs($n) . '</dd></div>';
        }
        echo '</dl>' . $form("<button class='ghost'>" . ($kept ? 'Leave it at home' : 'Make it your getaway car') . '</button>', ['do' => 'getaway', 'keep' => $kept ? 0 : 1]) . '</section>';
        if (!$locked) {
            echo '<h4>Fit it out</h4><p class="lede">Every fitting gives to one kind of road and takes from another. Each takes <b>' . $cost['parts'] . ' parts</b> and <b>' . money_formatter($cost['money']) . '</b> on this car. Putting it back as built is free.</p>';
            $short = (int)$me['money'] < $cost['money'] || (int)$garage['parts'] < $cost['parts'];
            echo "<div class='fits'>";
            foreach (motors_fittings($on['model']) as $part => $def) {
                echo "<section><h5>{$def['label']}</h5><ul>";
                foreach ($def['options'] as $o => [$oname, $delta, $wear, $line]) {
                    $is = $on[$part] === $o;
                    $marks = '';
                    foreach (array_keys(MCC_MOTORS_STATS) as $i => $k) {
                        $marks .= $delta[$i] === 0 ? '' : "<span class='" . ($delta[$i] > 0 ? 'up' : 'dn') . "'>" . ($delta[$i] > 0 ? '+' : '&minus;') . abs($delta[$i]) . ' ' . strtolower(MCC_MOTORS_STATS[$k]) . '</span> ';
                    }
                    echo "<li" . ($is ? " class='on'" : '') . "><div><b>{$oname}</b><small>{$line}</small>" . ($marks !== '' ? "<p>{$marks}</p>" : '') . '</div>'
                        . ($is ? "<span class='tag gold'>Fitted</span>" : $form('<button class="ghost"' . ($o !== 'stock' && $short ? ' disabled' : '') . " aria-label='Fit: {$oname}'>Fit</button>", ['do' => 'fit', 'part' => $part, 'option' => $o])) . '</li>';
                }
                echo '</ul></section>';
            }
            echo '</div>';
            if ($modern) {
                $looks = '';
                foreach (MCC_MOTORS_LOOKS as $what => [$label]) {
                    $costs = motors_look_cost($on, $what);
                    $looks .= "<fieldset class='looks'><legend>{$label} <small>" . money_formatter($costs) . '</small></legend>';
                    foreach (motors_look_card($what) as $k => $o) {
                        $looks .= "<label title='" . e($what === 'rims' ? $o[1] : ($what === 'tint' ? $o[3] : $o[4])) . "'><input type='radio' name='{$what}' value='{$k}'" . ($on[$what] === $k ? ' checked' : '') . ' />' . motors_look_svg($what, $k, $on) . "<span>{$o[0]}</span></label>";
                    }
                    $looks .= '</fieldset>';
                }
                echo '<h4>Dress it up</h4><p class="lede">None of this makes it a second quicker. You pay for what you change, and going back to how it came is free.</p>' . $form($looks . "<button class='ghost'>Have it done</button>", ['do' => 'dress'], false, 'dress');
            }
            echo '<h4>Paint</h4>';
            $swatches = "<fieldset class='swatches'><legend>Colour</legend>";
            foreach (MCC_MOTORS_PAINTS as $k => [$pname, $hex]) {
                $swatches .= "<label title='{$pname}'><input type='radio' name='paint' value='{$k}'" . ($on['paint'] === $k ? ' checked' : '') . " /><i style='background:{$hex}'></i><span>{$pname}</span></label>";
            }
            $swatches .= "</fieldset><label class='trim'>Finish <select name='trim'>";
            foreach (motors_trims($on['model']) as $k => $tname) {
                $swatches .= "<option value='{$k}'" . ($on['trim'] === $k ? ' selected' : '') . ">{$tname}</option>";
            }
            $paint = motors_paint_cost($on);
            echo $form($swatches . '</select></label><button class="ghost"' . ((int)$me['money'] < $paint || (int)$garage['parts'] < MCC_MOTORS_PAINT_PARTS ? ' disabled' : '') . '>Respray for ' . money_formatter($paint) . ' and ' . MCC_MOTORS_PAINT_PARTS . ' part</button>', ['do' => 'paint'], false, 'paint')
                . "<p class='quiet'>A car in a new colour is not hot any more.</p>";
        }
        if (!$modern && !$locked) {
            $brief = array_filter(motors_briefs($userid, (int)$me['level']), fn (array $b): bool => $b['model'] === $on['model']);
            echo $brief && motors_placed($userid) === null ? "<p class='note'>" . e(MCC_COLLECT[array_key_first($brief)]['name']) . " is looking for one of these this week. <a href='motors.php?v=classics'>What it has to be like</a></p>" : '';
        }
    } else {
        echo "<p class='quiet'>Nothing here but an oil stain. <a href='motors.php?v=street'>See what is parked outside</a>.</p>";
    }
}

if ($view === 'race') {
    $day = date('Y-m-d', $now);
    $courses = array_map(fn (array $c): array => weather_course($c, (int)$ir['location']), motors_courses($day));
    $duel = null;
    $did = in_int('duel', 0, $_GET);
    if ($did > 0) {
        $duel = $db->row('SELECT `d`.*, `a`.`username` AS `from_name`, `b`.`username` AS `to_name` FROM `v4_motor_duels` AS `d` LEFT JOIN `users` AS `a` ON `a`.`userid` = `d`.`from_user` LEFT JOIN `users` AS `b` ON `b`.`userid` = `d`.`to_user`
            WHERE `d`.`id` = ? AND (`d`.`to_user` = ? OR `d`.`from_user` = ? OR (`d`.`to_user` = 0 AND `d`.`status` = \'open\'))', [$did, $userid, $userid]);
    }
    if ($duel !== null && $duel['status'] === 'done' && !isset($_POST['do'])) {
        // the rows are kept with the one who accepted first
        $mine = (int)$duel['to_user'] === $userid;
        $win = (int)$duel['winner'];
        $pot = 2 * (int)$duel['stake'] - intdiv(2 * (int)$duel['stake'] * MCC_MOTORS_CUT_PERCENT, 100);
        $card = $win === 0 ? play_outcome('info', 'A dead heat', 'Both stakes went back.') : ($win === $userid ? play_outcome('win', 'You won', 'You took ' . money_formatter($pot) . ' home.') : play_outcome('lose', e($win === (int)$duel['to_user'] ? $duel['to_name'] : $duel['from_name']) . ' won', 'It cost you ' . money_formatter((int)$duel['stake']) . '.'));
        echo motors_show(json_decode((string)$duel['run'], true), $card, [['key' => $mine ? 'You' : strtoupper(substr((string)$duel['to_name'], 0, 1)), 'me' => $mine], ['key' => $mine ? strtoupper(substr((string)$duel['from_name'], 0, 1)) : 'You', 'me' => !$mine]]);
        echo '<p>' . replay_link('duel', $did) . '</p>';
    }
    $answer = $duel !== null && $duel['status'] === 'open' && ((int)$duel['to_user'] === $userid || ((int)$duel['to_user'] === 0 && (int)$duel['from_user'] !== $userid)) ? $duel : null;
    if ($duel !== null && $answer === null && $duel['status'] !== 'done' && $duel['status'] !== 'open' && $said === '') {
        echo "<p class='note'>That challenge is over: it was " . ($duel['status'] === 'expired' ? 'not answered in time' : ($duel['status'] === 'refused' ? 'refused' : 'called off')) . '.</p>';
    }
    if ($duels) {
        echo "<ul class='duels'>";
        foreach ($duels as $d) {
            $in = (int)$d['to_user'] === $userid;
            $where = e(motors_courses($d['day'])[(int)$d['course']]['name']);
            $any = !$in && (int)$d['to_user'] === 0;
            echo '<li' . ($answer !== null && $answer['id'] === $d['id'] ? " class='on'" : '') . '>' . art_face_img($any ? $userid : ($in ? (int)$d['from_user'] : (int)$d['to_user']), 44) . '<p>' . ($any ? "You will race <b>anybody</b> at {$where}" : ($in ? '<b>' . e((string)$d['from_name']) . '</b> wants to race you at ' . $where : 'You challenged <b>' . e((string)$d['to_name']) . "</b> at {$where}"))
                . ' for <b>' . money_formatter((int)$d['stake']) . "</b>.<small>Runs out in <time data-left='" . max(0, (int)$d['expires'] - $now) . "'>" . motors_clock((int)$d['expires'] - $now) . "</time></small></p><div class='two'>"
                . ($in && ($answer === null || $answer['id'] !== $d['id']) ? "<a class='btn' href='motors.php?v=race&amp;duel={$d['id']}'>Look at it</a>" : '')
                . play_form('motors.php?v=race', 'motors', "<button class='ghost'>" . ($in ? 'Refuse' : 'Call it off') . '</button>', ['do' => 'decline', 'duel' => $d['id']], '', $token) . '</div></li>';
        }
        echo '</ul>';
    }
    $runs = array_column($db->all('SELECT * FROM `v4_motor_races` WHERE `userid` = ? AND `day` = ?', [$userid, $day]), null, 'course');
    $ran = array_map(fn (array $x): int => (int)$x['place'], $runs);
    $no = in_int('no', 0, $_GET);
    if (!isset($courses[$no])) {
        $no = (int)(array_values(array_diff(array_keys(array_filter($courses, fn (array $c): bool => weather_course_shut($c, (int)$ir['location']) === '')), array_keys($ran)))[0] ?? 1);
    }
    $course = $answer !== null ? weather_course(motors_courses($answer['day'])[(int)$answer['course']], (int)$ir['location']) : $courses[$no];
    if ($answer === null) {
        echo "<nav class='courses' aria-label='Courses today'>";
        foreach ($courses as $n => $c) {
            echo "<a href='motors.php?v=race&amp;no={$n}'" . ($n === $no ? " class='on' aria-current='true'" : '') . '>' . motors_track_svg($c) . '<b>' . e($c['name']) . '</b><small>' . (isset($ran[$n]) ? 'You came ' . motors_nth((int)$ran[$n]) : (($late = weather_course_shut($c, (int)$ir['location'])) !== '' ? $late . ', pays ' : 'Pays ') . MCC_MOTORS_PURSE[$c['grade']] . ' to 1') . '</small></a>';
        }
        echo '</nav>';
        $open = motors_open($userid, (int)$me['level']);
        $lately = resident_races_said();
        if ($open || $lately !== '') {
            echo "<section class='wall-of'>" . ($open ? "<h5>Will race anybody</h5><ul class='duels'>" : '');
            foreach ($open as $d) {
                echo '<li' . ((int)$d['resident'] === 1 ? " class='npc'" : '') . '>' . art_face_img((int)$d['from_user'], 44) . "<p><b><a href='viewuser.php?u={$d['from_user']}'>" . e($d['from_name']) . '</a></b>, level ' . $d['level'] . ', at ' . e(motors_courses($d['day'])[(int)$d['course']]['name']) . ', for <b>' . money_formatter((int)$d['stake']) . "</b>.<small>Up for another <time data-left='" . max(0, (int)$d['expires'] - $now) . "'>" . motors_clock((int)$d['expires'] - $now) . "</time></small></p><a class='btn ghost' href='motors.php?v=race&amp;duel={$d['id']}'>Look at it</a></li>";
            }
            echo ($open ? '</ul>' : '') . (array_sum(array_column($open, 'resident')) > 0 ? "<p class='quiet'>One race a day with a resident.</p>" : '') . $lately . '</section>';
        }
    }
    $asks = [];
    foreach ($course['roads'] as $r) {
        $asks[MCC_MOTORS_ROADS[$r][1]] = ($asks[MCC_MOTORS_ROADS[$r][1]] ?? 0) + 1;
    }
    echo "<section class='course'><header><h4>" . e($course['name']) . '</h4><p class="sub">' . ($answer !== null ? 'You against ' . e((string)$answer['from_name']) . ', ' . money_formatter((int)$answer['stake']) . ' each.' : [1 => 'A back street race. The regulars are nothing much.', 'A proper race. The regulars know the road.', 'The one people come to see. The regulars are quick.'][$course['grade']]) . '</p></header>' . motors_track_svg($course, true) . motors_briefing($course) . '</section>';
    $able = array_filter($cars, fn ($c) => (int)$c['duel'] === 0 && (int)$c['cond'] >= MCC_MOTORS_MIN_COND);
    $picked = 0;
    foreach ($able as $c) {                  // the car in the best order, until another is chosen
        $picked = $picked === 0 || (int)$c['cond'] > (int)$able[$picked]['cond'] ? (int)$c['id'] : $picked;
    }
    $picked = isset($able[in_int('car', 0, $_POST)]) ? in_int('car', 0, $_POST) : $picked;
    if ($answer !== null) {
        echo $able ? play_form("motors.php?v=race&duel={$answer['id']}", 'motors', motors_car_choice($cars, $asks, $picked, false) . motors_plan_choice('') . "<button class='big'" . ((int)$me['money'] < (int)$answer['stake'] ? ' disabled' : '') . '>Race for ' . money_formatter((int)$answer['stake']) . '</button>'
            . ((int)$me['money'] < (int)$answer['stake'] ? "<p class='quiet'>You do not have the money on you to match it.</p>" : ''), ['do' => 'accept', 'duel' => $answer['id']], 'entry', $token) : "<p class='note'>You have no car fit to race. <a href='motors.php?v=garage'>Your bays</a></p>";
    } else {
        $who = [];
        foreach ($course['rivals'] as [$rname, $rplan, $good]) {
            $who[] = '<li><b>' . e($rname) . '</b><small>' . ['hard' => 'Starts hard', 'save' => 'Saves the tyres', 'cut' => 'Takes shortcuts'][$rplan] . '. Good ' . ['speed' => 'on the straights', 'pull' => 'on a climb', 'corner' => 'in the bends', 'stop' => 'at the hairpins', 'tough' => 'over cobbles'][$good] . '.</small></li>';
        }
        echo isset($ran[$no]) ? '' : "<div class='against'><h5>Against you</h5><ul>" . implode('', $who) . '</ul></div>';
        $mine = $runs[$no] ?? null;
        $clock = motors_clock_board($course, motors_best($course), $mine, $userid, (int)$garage['hush'] === 1, $token);
        if ($mine === null && $able && weather_course_shut($course, (int)$ir['location']) === '') {
            echo motors_line_up($course, motors_real($userid, $course, array_values(array_unique(array_map(fn (array $c): int => MCC_MOTORS_MODELS[$c['model']][1], $able)))), $able);
        }
        if (isset($ran[$no])) {
            if ($said === '') {
                echo motors_show(json_decode($mine['run'], true), play_outcome((int)$mine['place'] <= 2 ? 'win' : 'lose', 'You came ' . motors_nth((int)$mine['place']), (int)$mine['paid'] > 0 ? 'It paid ' . money_formatter((int)$mine['paid']) . '.' : 'It paid nothing.'));
            }
            echo '<p>' . replay_link('race', (int)$mine['id']) . "</p><p class='note'>You have had your start here today. New courses go up at midnight.</p>";
        } elseif (($late = weather_course_shut($course, (int)$ir['location'])) !== '') {
            echo "<p class='note'>" . ($late === 'After dark' ? 'They only run this one after dark, from 17:00 to 05:00, or when the weather makes it dark enough.' : 'They only run this one by daylight, from 05:00 to 17:00.') . '</p>';
        } elseif ($able) {
            echo play_form("motors.php?v=race&no={$no}", 'motors', motors_car_choice($cars, $asks, $picked, true) . motors_plan_choice('') . "<button class='big'>To the start line</button><p class='quiet'>Winning pays " . MCC_MOTORS_PURSE[$course['grade']] . ' times the entry, second place twice. The class of your car sets the entry and how quick the regulars are.</p>', ['do' => 'race', 'day' => $day, 'no' => $no], 'entry', $token);
        }
        if (!$able) {
            echo "<p class='note'>You have no car fit to race. <a href='motors.php?v=" . ($cars ? "garage'>Your bays" : "street'>See what is parked outside") . '</a></p>' . $clock;
        } else {
            echo $clock;
            $opts = '';
            foreach ($able as $c) {
                $opts .= "<option value='{$c['id']}'>" . e(motors_note($c)) . ", {$c['cond']}%</option>";
            }
            $plans = '';
            foreach (MCC_MOTORS_PLANS as $k => [$pname]) {
                $plans .= "<option value='{$k}'>{$pname}</option>";
            }
            $top = motors_stake_max((int)$me['level'], PHP_INT_MAX);
            echo "<details class='dare' id='dare'><summary>Challenge a driver on this course</summary><p class='sub'>You both put up the same stake. It is held until they answer. They see the course and the stake, not your car or your plan. Leave the name out and tick the box, and whoever comes along may take it. The winner takes the pot, less " . MCC_MOTORS_CUT_PERCENT . '%.</p>'
                . play_form("motors.php?v=race&no={$no}", 'motors', "<div class='whom'><label>Driver<input type='text' name='name' maxlength='40' autocomplete='off' /></label><label class='any'><input type='checkbox' name='any' value='1' /> Anybody who dares</label></div><label>Stake, up to " . money_formatter($top) . "<input type='number' name='stake' min='" . MCC_MOTORS_STAKE_MIN . "' max='{$top}' required inputmode='numeric' /></label><label>Car<select name='car'>{$opts}</select></label><label>Plan<select name='plan'>{$plans}</select></label><button>Send the challenge</button>", ['do' => 'challenge', 'day' => $day, 'no' => $no], '', $token) . '</details>';
        }
    }
}

if ($view === 'classics') {
    $placed = motors_placed($userid);
    $homes = (int)$db->value('SELECT COUNT(*) FROM `v4_motor_placed` WHERE `userid` = ?', [$userid]);
    echo '<p class="lede">Everything built before cars had opinions is a classic now, and there are three people left who want them properly. They pay well over the fence for the right one in the right state. They also talk to each other, so you sell to <b>one of them a week</b>.</p>'
        . "<dl class='facts'><div><dt>new list in</dt><dd>" . motors_ago(turf_week_left($now)) . '</dd></div><div><dt>homes found</dt><dd>' . $homes . '</dd></div></dl>'
        . ($placed !== null ? "<p class='note'>This week's went to " . e(MCC_COLLECT[$placed['who']]['name'] ?? 'somebody') . ': a ' . e(MCC_MOTORS_MODELS[$placed['model']][0] ?? 'car') . ', for ' . money_formatter((int)$placed['paid']) . '. The others have heard.</p>' : '') . "<ol class='hunt'>";
    echo (int)$me['level'] < MCC_COLLECT_LEVEL ? "<p class='note'>They have not heard of you yet. They will have by level " . MCC_COLLECT_LEVEL . '.</p>' : '';
    foreach (motors_briefs($userid, (int)$me['level'], turf_week($now)) as $who => $b) {
        $c = MCC_COLLECT[$who];
        [$name, , , $book] = MCC_MOTORS_MODELS[$b['model']];
        $needs = array_filter(["At {$b['cond']}% or better", isset($b['paint']) ? MCC_MOTORS_PAINTS[$b['paint']][0] . ', ' . strtolower(MCC_MOTORS_TRIMS[$b['trim']]) : '', isset($b['engine']) ? 'With the ' . strtolower(MCC_MOTORS_FITTINGS['engine']['options'][$b['engine']][0]) . ' fitted' : '', $who === 'quillam' ? 'Every part as built' : '', 'Not hot']);
        echo "<li><div class='sheet'>" . motors_car_svg(['model' => $b['model'], 'paint' => $b['paint'] ?? 'dove', 'trim' => $b['trim'] ?? 'plain', 'cond' => 100]) . '<b>' . money_formatter($b['pays']) . '</b></div><div><h4>' . e($c['name']) . '</h4><p class="sub">' . e($c['is']) . '</p><p>Wants a <b>' . e($name) . '</b>. ' . e($b['asks']) . '</p><ul class="needs"><li>' . implode('</li><li>', $needs) . '</li></ul>';
        $have = array_filter(array_map(fn (array $x): ?array => motors_brief_lacks($who, $b, $x, $now), $cars), fn (?array $x): bool => $x !== null);
        uasort($have, fn (array $x, array $y): int => count($x) <=> count($y));
        $id = array_key_first($have);
        if ($placed !== null) {
            echo '';
        } elseif ($id === null) {
            echo "<p class='quiet'>You have not got one. They turn up at the kerb, more often by day.</p>";
        } elseif ($have[$id]) {
            echo "<p>You have one. Now " . e(implode(', and ', $have[$id])) . ". <a href='motors.php?v=garage&amp;car={$id}'>To its bay</a></p>";
        } else {
            echo play_form('motors.php?v=classics', 'motors', '<button>Sell yours for ' . money_formatter($b['pays']) . '</button><small>The fence says ' . money_formatter(motors_price($cars[$id], $now)) . '.</small>', ['do' => 'place', 'who' => $who, 'car' => $id, 'price' => $b['pays']], 'sale', $token);
        }
        echo '</div></li>';
    }
    echo '</ol>';
}

if ($view === 'board') {
    $week = turf_week($now);
    $board = motors_board($week);
    $mine = $db->row('SELECT COALESCE(SUM(`points`), 0) AS `points`, COUNT(*) AS `races` FROM `v4_motor_races` WHERE `week` = ? AND `userid` = ?', [$week, $userid]);
    echo "<dl class='facts'><div><dt>your rating</dt><dd>{$garage['rating']}</dd></div><div><dt>races</dt><dd>{$garage['races']}</dd></div><div><dt>won</dt><dd>{$garage['wins']}</dd></div><div><dt>points this week</dt><dd>{$mine['points']}</dd></div></dl>";
    $left = turf_week_left($now);
    echo '<h4>This week</h4><p class="lede">A win is worth ' . MCC_MOTORS_POINTS[1] . ' points and up to 3 more on a harder course; second ' . MCC_MOTORS_POINTS[2] . ', third ' . MCC_MOTORS_POINTS[3] . '. Challenges do not count here. Paid out on Monday, in ' . intdiv($left, 86400) . ' days ' . intdiv($left % 86400, 3600) . ' hours.</p>';
    echo "<ol class='board'>";
    for ($i = 0; $i < max(3, count($board)); $i++) {
        $d = $board[$i] ?? null;
        $prize = isset(MCC_MOTORS_PRIZES[$i + 1]) ? money_formatter(MCC_MOTORS_PRIZES[$i + 1][0]) . ' and ' . MCC_MOTORS_PRIZES[$i + 1][1] . ' gold' : '';
        echo '<li' . ($d !== null && (int)$d['userid'] === $userid ? " class='me'" : '') . '><b>' . ($i + 1) . '</b>' . ($d === null ? "<span class='open'></span><span class='quiet'>Nobody yet</span>" : art_face_img((int)$d['userid'], 40) . "<span><a href='viewuser.php?u={$d['userid']}'>" . e($d['username']) . "</a><small>{$d['wins']} won of {$d['races']}</small></span>")
            . "<small class='prize'>{$prize}</small><strong>" . ($d === null ? '' : $d['points']) . '</strong></li>';
    }
    echo "</ol><p class='quiet'>It takes " . MCC_MOTORS_PRIZE_MIN . ' points to be paid.</p>';
    $rated = $db->all('SELECT `g`.`userid`, `g`.`rating`, `g`.`races`, `g`.`wins`, `u`.`username` FROM `v4_motor_garage` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid` WHERE `g`.`races` >= 5 AND `u`.`user_level` <> 0' . cast_not_sql() . ' ORDER BY `g`.`rating` DESC, `g`.`userid` LIMIT 10');
    if ($rated) {
        echo "<h4>Best rated</h4><p class='lede'>Everyone starts at 1,000. It moves with every race, more for beating somebody better.</p><ol class='board'>";
        foreach ($rated as $i => $d) {
            echo '<li' . ((int)$d['userid'] === $userid ? " class='me'" : '') . '><b>' . ($i + 1) . '</b>' . art_face_img((int)$d['userid'], 40) . "<span><a href='viewuser.php?u={$d['userid']}'>" . e($d['username']) . "</a><small>{$d['wins']} won of {$d['races']}</small></span><small class='prize'></small><strong>" . number_format((int)$d['rating']) . '</strong></li>';
        }
        echo '</ol>';
    }
    $last = $db->all('SELECT `w`.*, `u`.`username` FROM `v4_motor_weeks` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`place` = 1 ORDER BY `w`.`week` DESC LIMIT 5');
    if ($last) {
        echo '<h4>Past winners</h4><ul class="past">';
        foreach ($last as $w) {
            echo '<li>' . e($w['week']) . " <a href='viewuser.php?u={$w['userid']}'>" . e($w['username']) . "</a>, {$w['points']} points</li>";
        }
        echo '</ul>';
    }
}
echo '</div>';
$h->endpage();
