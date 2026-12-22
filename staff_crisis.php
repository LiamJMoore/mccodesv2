<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the great events (engine/mods/Crisis.php). Start one, tune the one that is on, stop it, and say
 * whether they come by themselves, which is next and how hard they are.
 */
global $db, $userid, $set, $h;
require_once('sglobals.php');
staff_need('manage_crises');

$said = '';
$names = array_map(fn (array $c): string => $c['name'], crisis_book());
if (staff_sent('staff_crisis', $said)) {
    $do = in_choice('do', ['start', 'tune', 'stop', 'plan'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    $what = in_choice('what', array_keys($names), '', $_POST);
    if ($do === 'start') {
        $made = $what === '' ? 'Choose which one.' : (empty($_POST['sure']) ? 'Tick the box to say you mean it.' : crisis_start($what, (int)$userid));
        if (is_int($made)) {
            staff_log("Started the crisis {$names[$what]}");
        }
        $said = is_int($made) ? play_outcome('win', "{$names[$what]} has begun", "It is on the Wire. <a href='crisis.php'>The control room</a>") : staff_error($made);
    } elseif ($do === 'tune') {
        [$hours, $percent] = [in_int('hours', -1, $_POST), in_int('percent', 0, $_POST)];
        $why = crisis_tune($id, $hours, $percent);
        if ($why === null) {
            staff_log("Tuned the crisis {$id}: {$hours} hours left of the phase, open fronts at {$percent}%");
        }
        $said = $why === null ? staff_done('The open fronts and the clock are changed.') : staff_error($why);
    } elseif ($do === 'stop') {
        $why = empty($_POST['sure']) ? 'Tick the box to say you mean it.' : crisis_stop($id);
        if ($why === null) {
            staff_log("Stopped the crisis {$id}");
        }
        $said = $why === null ? staff_done('It is called off. Whoever helped is paid for what they did within a minute.') : staff_error($why);
    } elseif ($do === 'plan') {
        $auto = !empty($_POST['auto']);
        $scale = in_int('scale', 0, $_POST);
        $typed = in_str('at', 20, '', $_POST);
        $date = $typed === '' ? null : DateTime::createFromFormat('!Y-m-d\TH:i', substr($typed, 0, 16));
        $at = $date === null || $date === false ? 0 : $date->getTimestamp();
        $next = crisis_coming();
        $clash = $at > 0 ? crisis_clash($at, $at + crisis_length()) : '';
        $why = match (true) {
            $scale < 25 || $scale > 400 => 'How hard they are is from 25 to 400 percent.',
            $typed !== '' && ($at < time() || $at > time() + 120 * 86400) => 'That is not a time in the next four months.',
            $clash !== '' => "Not then: {$clash}. Choose another day, or leave it empty and the city will.",
            default => '',
        };
        if ($why === '') {
            crisis_setting('engine_crisis_auto', $auto ? 1 : 0);
            crisis_setting('engine_crisis_scale', $scale);
            if ($auto && crisis_on() === null) {
                if ($at === 0 || $next === null || $at !== $next['at'] || ($what !== '' && $what !== $next['what'])) {
                    if ($at > 0) {
                        crisis_setting('engine_crisis_next', ($what ?: ($next['what'] ?? crisis_pick($at))) . ":{$at}:0");
                    } else {
                        crisis_plan(time() + 3 * 86400, $what ?: null);
                    }
                }
            } elseif (!$auto) {
                crisis_setting('engine_crisis_next', '');
            }
            if (crisis_on() === null) {
                crisis_setting('engine_crisis_due', time());
            }
            staff_log('Crises: ' . ($auto ? 'by themselves' : 'only by hand') . ", at {$scale}%" . (($next = crisis_coming()) ? ", next {$names[$next['what']]} on " . date('j M, H:i', $next['at']) : ''));
        }
        $said = $why === '' ? staff_done('Kept.') : staff_error($why);
    }
}

$now = time();
$token = request_csrf_code('staff_crisis');
echo staff_page_head('Great events', 'Every couple of weeks the whole city faces something together. It chooses its own week, clear of contests, the calendar and the turns of the month\'s storyline.') . $said;

$c = $db->row("SELECT * FROM `v4_crises` WHERE `status` = 'on' LIMIT 1");
if ($c !== null) {
    $book = crisis_book()[$c['what']];
    [$title, , $defs] = crisis_phase($c['what'], (int)$c['phase'], $c['branch']);
    $gone = crisis_gone($c, $now);
    $rows = [];
    foreach (crisis_fronts((int)$c['id'], (int)$c['phase']) as $n => $f) {
        $rows[] = [e($defs[$n - 1][0]), number_format($f['done']), number_format($f['need']), crisis_percent($f) . '%', crisis_stand($f, $gone)[1]];
    }
    $left = max(0, (int)$c['phase_ends'] - $now);
    echo '<h4>On now: ' . e($book['name']) . '</h4><p>' . e($title) . ', act ' . $c['phase'] . ' of 3. ' . wanted_span($left) . ' left. Sized for ' . number_format((int)$c['players']) . ' active player' . ((int)$c['players'] === 1 ? '' : 's') . ', with a learned factor of ' . round((float)$c['factor'], 2) . ". <a href='crisis.php'>The control room</a></p>"
        . staff_table(['Front', 'Done', 'Needed', 'Share', 'Stands'], $rows)
        . staff_form('staff_crisis.php', 'staff_crisis', staff_field('Hours left of this act', 'hours', (int)ceil($left / 3600), 'number', '0 moves the story on within the minute, with whatever is held by then.')
            . staff_field('What open fronts need, in percent of now', 'percent', 100, 'number', 'From 25 to 400. Work already done is kept.'), 'Change it', ['do' => 'tune', 'id' => $c['id']], '', $token)
        . '<details><summary>Stop it</summary>' . staff_form('staff_crisis.php', 'staff_crisis', staff_field('It ends with nothing decided. Helpers are paid for what they did. I mean it.', 'sure', false, 'checkbox'), 'Stop it', ['do' => 'stop', 'id' => $c['id']], 'danger', $token) . '</details>';
} else {
    echo '<h4>Start one now</h4>' . staff_form('staff_crisis.php', 'staff_crisis', staff_select('Which', 'what', ['' => 'Choose'] + $names, '') . staff_field('It takes about five days. ' . (($clash = crisis_clash($now, $now + crisis_length())) === '' ? 'Nothing else is on in that time.' : "Mind: {$clash}.") . ' Start it.', 'sure', false, 'checkbox'), 'Start it', ['do' => 'start'], '', $token);
}

$next = crisis_coming();
echo '<h4>By themselves</h4><p>' . ((int)$set['engine_crisis_auto'] !== 1 ? 'They only begin when you start one.' : ($c !== null ? 'The next is chosen when this one is over.' : ($next === null ? 'The next is about to be chosen.' : 'Next: <b>' . e($names[$next['what']]) . '</b>, ' . date('l j F, H:i', $next['at']) . '. Players hear a rumour a day and a half before.'))) . '</p>'
    . staff_form('staff_crisis.php', 'staff_crisis', staff_field('They begin by themselves', 'auto', (int)$set['engine_crisis_auto'] === 1, 'checkbox')
        . staff_select('Which is next', 'what', ['' => 'Let the city choose'] + $names, $next['what'] ?? '') . staff_field('When', 'at', $next === null ? '' : date('Y-m-d\TH:i', $next['at']), 'datetime-local', 'Leave it empty and the city finds a free week.')
        . staff_field('How hard they are, in percent', 'scale', (int)$set['engine_crisis_scale'], 'number', '100 is right for a city where most people help a little. It applies from the next act.'), 'Keep this', ['do' => 'plan'], '', $token);

$past = [];
foreach ($db->all("SELECT `c`.*, COUNT(`h`.`userid`) AS `n`, COALESCE(SUM(`h`.`effort` >= ?), 0) AS `real`, COALESCE(SUM(`h`.`money`), 0) AS `money`, `u`.`username` FROM `v4_crises` AS `c` LEFT JOIN `v4_crisis_help` AS `h` ON `h`.`crisis` = `c`.`id` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`made_by`
        WHERE `c`.`status` <> 'on' GROUP BY `c`.`id` ORDER BY `c`.`id` DESC LIMIT 15", [MCC_CRISIS_REAL]) as $r) {
    $past[] = [e($names[$r['what']] ?? $r['what']), $r['status'] === 'stopped' ? 'Stopped by staff' : e(crisis_book()[$r['what']]['ends'][$r['ending']][0] ?? ''), number_format((int)$r['n']) . ', ' . number_format((int)$r['real']) . ' in earnest', money_formatter((int)$r['money']), round((float)$r['factor'], 2), (int)$r['made_by'] > 0 ? staff_who($r['made_by'], $r['username']) : 'Itself', date('j M Y', (int)$r['closed_at'])];
}
echo '<h4>Over</h4>' . staff_table(['Which', 'How it ended', 'Helped', 'Paid out', 'Factor', 'Started by', 'Closed'], $past, 'There has not been one yet.');
$h->endpage();
